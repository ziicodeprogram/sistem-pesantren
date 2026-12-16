<?php

namespace common\components\ai;

use Yii;
use yii\db\Query;
use yii\web\ForbiddenHttpException;
use common\models\User;
use common\models\Pengampu;
use common\models\Santri;
use common\models\Guru;
use common\models\Kelas;
use common\models\MataPelajaran;
use common\models\Kamar;
use common\models\Agenda;
use common\models\PeriodeLibur;
use common\models\SesiAbsensi;
use common\models\SantriSakit;
use common\models\SantriPulang;
use common\models\Dapur;
use common\models\TahunAkademik;
use common\models\UnitPendidikan;

/**
 * AiApprovalService
 *
 * Menangani alur Two-Phase Commit (Proposal -> Konfirmasi User -> Validasi Ulang -> Eksekusi Transaksi):
 * - Proposal terikat kuat pada (user_id, role, tenant_code, unit_id, payload_hash, expires_at).
 * - Anti-tampering: client hanya mengirim `token`, bukan parameter data.
 * - Anti-replay: penguncian status atomik `UPDATE ... WHERE id = :id AND status = 'pending'`.
 * - Re-validation penuh sebelum commit ke PostgreSQL dalam transaksi database.
 * - Hard-block seluruh tabel keuangan & non-operasional.
 */
class AiApprovalService
{
    const TTL_SECONDS = 900; // Proposal berlaku 15 menit

    /**
     * Hitung HMAC-SHA256 integritas payload proposal
     */
    public static function computeHash(int $userId, string $tenantCode, string $toolName, string $targetTable, ?int $targetId, array $actionPayload): string
    {
        $canonical = json_encode([
            'u' => $userId,
            't' => $tenantCode,
            'f' => $toolName,
            'tbl' => $targetTable,
            'id' => $targetId,
            'p' => $actionPayload,
        ], JSON_UNESCAPED_UNICODE);
        $secretKey = (string)(Yii::$app->params['tenant_secret_key'] ?? '');
        if ($secretKey === '' && Yii::$app->has('request') && isset(Yii::$app->request->cookieValidationKey)) {
            $secretKey = (string)Yii::$app->request->cookieValidationKey;
        }
        if ($secretKey === '') {
            throw new \RuntimeException('Kunci keamanan HMAC (tenant_secret_key / cookieValidationKey) tidak terkonfigurasi.');
        }
        return hash_hmac('sha256', (string)$canonical, $secretKey);
    }

    /**
     * Buat proposal perubahan baru (status = 'pending'), TIDAK langsung mengubah data operasional.
     */
    public static function createProposal(
        array $ctx,
        string $toolName,
        string $targetTable,
        ?int $targetId,
        string $summaryTitle,
        string $summaryDescription,
        array $beforeData,
        array $afterData,
        array $actionPayload
    ): array {
        // Hard-check RBAC & table policy
        if (empty($ctx['can_write_operational']) || !AiAccessPolicy::canCallTool($ctx, $toolName)) {
            AiAuditLogger::record($ctx, [
                'event_type'       => 'tool_denied',
                'tool_name'        => $toolName,
                'target_resource'  => $targetTable,
                'execution_status' => 'denied',
                'failure_reason'   => 'Role tidak memiliki izin mengajukan perubahan data operasional.',
            ]);
            throw new ForbiddenHttpException('Role Anda tidak memiliki izin untuk mengajukan perubahan data.');
        }

        if (AiAccessPolicy::isWriteForbiddenOnTable($targetTable)) {
            AiAuditLogger::record($ctx, [
                'event_type'       => 'tool_denied',
                'tool_name'        => $toolName,
                'target_resource'  => $targetTable,
                'execution_status' => 'denied',
                'failure_reason'   => 'Tabel target dilarang diubah oleh AI (termasuk modul keuangan/struktur/auth).',
            ]);
            throw new ForbiddenHttpException("Perubahan pada tabel '{$targetTable}' dilarang oleh kebijakan keamanan AI.");
        }

        $now = time();
        $expiresAt = $now + self::TTL_SECONDS;
        $token = bin2hex(random_bytes(32));
        $payloadHash = self::computeHash(
            (int)$ctx['user_id'],
            (string)$ctx['tenant_code'],
            $toolName,
            $targetTable,
            $targetId,
            $actionPayload
        );

        $beforeClean = AiAuditLogger::redactSensitive($beforeData);
        $afterClean = AiAuditLogger::redactSensitive($afterData);

        Yii::$app->db->createCommand()->insert('{{%ai_approval_request}}', [
            'token'               => $token,
            'payload_hash'        => $payloadHash,
            'user_id'             => (int)$ctx['user_id'],
            'username'            => (string)$ctx['username'],
            'role'                => (string)$ctx['role'],
            'tenant_code'         => (string)$ctx['tenant_code'],
            'unit_id'             => $ctx['unit_id'] !== null ? (int)$ctx['unit_id'] : null,
            'tool_name'           => $toolName,
            'target_table'        => $targetTable,
            'target_id'           => $targetId,
            'summary_title'       => mb_substr($summaryTitle, 0, 200),
            'summary_description' => $summaryDescription,
            'before_data'         => json_encode($beforeClean, JSON_UNESCAPED_UNICODE),
            'after_data'          => json_encode($afterClean, JSON_UNESCAPED_UNICODE),
            'action_payload'      => json_encode($actionPayload, JSON_UNESCAPED_UNICODE),
            'status'              => 'pending',
            'expires_at'          => $expiresAt,
            'created_at'          => $now,
        ])->execute();

        AiAuditLogger::record($ctx, [
            'event_type'       => 'proposal_created',
            'tool_name'        => $toolName,
            'target_resource'  => $targetTable . ($targetId ? "#{$targetId}" : '#new'),
            'request_summary'  => $summaryTitle,
            'before_data'      => $beforeClean,
            'after_data'       => $afterClean,
            'approval_status'  => 'pending',
            'execution_status' => 'awaiting_approval',
        ]);

        return [
            'token'               => $token,
            'tool_name'           => $toolName,
            'target_table'        => $targetTable,
            'target_id'           => $targetId,
            'summary_title'       => $summaryTitle,
            'summary_description' => $summaryDescription,
            'before_data'         => $beforeClean,
            'after_data'          => $afterClean,
            'status'              => 'pending',
            'expires_at'          => $expiresAt,
            'expires_at_label'    => date('H:i', $expiresAt) . ' WIB',
        ];
    }

    /**
     * Ambil daftar proposal pending milik user saat ini pada tenant aktif
     */
    public static function getPendingProposalsForUser(array $ctx): array
    {
        if (Yii::$app->db->getTableSchema('{{%ai_approval_request}}', true) === null) {
            return [];
        }
        $rows = (new Query())
            ->from('{{%ai_approval_request}}')
            ->where([
                'user_id'     => (int)$ctx['user_id'],
                'tenant_code' => (string)$ctx['tenant_code'],
                'status'      => 'pending',
            ])
            ->andWhere(['>=', 'expires_at', time()])
            ->orderBy(['id' => SORT_DESC])
            ->limit(10)
            ->all();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'token'               => $r['token'],
                'tool_name'           => $r['tool_name'],
                'target_table'        => $r['target_table'],
                'target_id'           => $r['target_id'] ? (int)$r['target_id'] : null,
                'summary_title'       => $r['summary_title'],
                'summary_description' => $r['summary_description'],
                'before_data'         => json_decode((string)$r['before_data'], true) ?: [],
                'after_data'          => json_decode((string)$r['after_data'], true) ?: [],
                'status'              => $r['status'],
                'expires_at'          => (int)$r['expires_at'],
                'expires_at_label'    => date('H:i', (int)$r['expires_at']) . ' WIB',
            ];
        }
        return $out;
    }

    /**
     * Setujui & eksekusi proposal secara atomik setelah validasi ulang penuh.
     */
    public static function approveAndExecute(User $user, string $token): array
    {
        $ctx = AiAccessPolicy::resolveContext($user);
        $token = trim($token);

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return ['success' => false, 'message' => 'Token persetujuan tidak valid.'];
        }

        if (empty($ctx['can_write_operational'])) {
            AiAuditLogger::record($ctx, [
                'event_type'       => 'proposal_denied',
                'target_resource'  => 'approval:' . substr($token, 0, 12),
                'approval_status'  => 'denied',
                'execution_status' => 'denied',
                'failure_reason'   => 'Role tidak memiliki izin eksekusi perubahan data.',
            ]);
            return ['success' => false, 'message' => 'Role Anda tidak diizinkan mengeksekusi perubahan data.'];
        }

        $row = (new Query())
            ->from('{{%ai_approval_request}}')
            ->where(['token' => $token])
            ->one();

        if (!$row) {
            return ['success' => false, 'message' => 'Permintaan persetujuan tidak ditemukan.'];
        }

        // Validasi kepemilikan user & isolasi tenant
        if ((int)$row['user_id'] !== (int)$ctx['user_id'] || (string)$row['tenant_code'] !== (string)$ctx['tenant_code']) {
            AiAuditLogger::record($ctx, [
                'event_type'       => 'proposal_denied',
                'tool_name'        => $row['tool_name'],
                'target_resource'  => $row['target_table'],
                'approval_status'  => 'denied',
                'execution_status' => 'denied',
                'failure_reason'   => 'Percobaan persetujuan lintas pengguna atau lintas tenant.',
            ]);
            return ['success' => false, 'message' => 'Akses ditolak: Anda hanya dapat menyetujui usulan yang dibuat pada sesi & tenant Anda sendiri.'];
        }

        if ((string)$row['status'] !== 'pending') {
            return ['success' => false, 'message' => "Usulan ini sudah berstatus '{$row['status']}' dan tidak dapat diproses ulang (proteksi anti-replay)."];
        }

        if ((int)$row['expires_at'] < time()) {
            Yii::$app->db->createCommand()->update(
                '{{%ai_approval_request}}',
                ['status' => 'expired'],
                ['id' => (int)$row['id'], 'status' => 'pending']
            )->execute();
            return ['success' => false, 'message' => 'Usulan perubahan sudah kedaluwarsa (lebih dari 15 menit). Silakan minta AI menyusun usulan baru.'];
        }

        // Validasi ulang kebijakan tabel & tool
        if (!AiAccessPolicy::canCallTool($ctx, (string)$row['tool_name']) || AiAccessPolicy::isWriteForbiddenOnTable((string)$row['target_table'])) {
            return ['success' => false, 'message' => 'Operasi ditolak oleh kebijakan keamanan backend.'];
        }

        $actionPayload = json_decode((string)$row['action_payload'], true);
        if (!is_array($actionPayload)) {
            return ['success' => false, 'message' => 'Payload perubahan rusak dan tidak dapat dieksekusi.'];
        }

        // Verifikasi integritas hash (anti-tampering)
        $expectedHash = self::computeHash(
            (int)$row['user_id'],
            (string)$row['tenant_code'],
            (string)$row['tool_name'],
            (string)$row['target_table'],
            $row['target_id'] !== null ? (int)$row['target_id'] : null,
            $actionPayload
        );
        if (!hash_equals((string)$row['payload_hash'], $expectedHash)) {
            AiAuditLogger::record($ctx, [
                'event_type'       => 'proposal_failed',
                'tool_name'        => $row['tool_name'],
                'target_resource'  => $row['target_table'],
                'approval_status'  => 'tampered',
                'execution_status' => 'failed',
                'failure_reason'   => 'Hash integritas payload proposal tidak cocok.',
            ]);
            return ['success' => false, 'message' => 'Integritas data persetujuan gagal diverifikasi.'];
        }

        // Kunci atomik anti-replay: hanya 1 eksekusi yang bisa menang mengubah pending -> executing
        $now = time();
        $locked = Yii::$app->db->createCommand()->update(
            '{{%ai_approval_request}}',
            [
                'status'      => 'executing',
                'approved_by' => (int)$ctx['user_id'],
                'approved_at' => $now,
            ],
            [
                'id'     => (int)$row['id'],
                'status' => 'pending',
            ]
        )->execute();

        if ($locked !== 1) {
            return ['success' => false, 'message' => 'Usulan ini sedang atau sudah diproses sebelumnya (anti-replay).'];
        }

        $beforeData = json_decode((string)$row['before_data'], true) ?: [];
        $afterData  = json_decode((string)$row['after_data'], true) ?: [];

        $tx = Yii::$app->db->beginTransaction();
        try {
            $execResult = self::executeApprovedAction($ctx, (string)$row['tool_name'], $actionPayload);

            Yii::$app->db->createCommand()->update(
                '{{%ai_approval_request}}',
                [
                    'status'           => 'executed',
                    'executed_at'      => time(),
                    'execution_result' => json_encode($execResult, JSON_UNESCAPED_UNICODE),
                ],
                ['id' => (int)$row['id']]
            )->execute();

            $tx->commit();

            AiAuditLogger::record($ctx, [
                'event_type'       => 'proposal_executed',
                'tool_name'        => $row['tool_name'],
                'target_resource'  => $row['target_table'] . ($row['target_id'] ? '#' . $row['target_id'] : ''),
                'request_summary'  => $row['summary_title'],
                'before_data'      => $beforeData,
                'after_data'       => $execResult['after'] ?? $afterData,
                'approval_status'  => 'approved',
                'execution_status' => 'executed',
            ]);

            return [
                'success' => true,
                'status'  => 'executed',
                'message' => $execResult['message'] ?? 'Perubahan data berhasil disimpan.',
                'data'    => $execResult,
            ];
        } catch (\Throwable $e) {
            $tx->rollBack();

            $errMsg = $e->getMessage();
            Yii::$app->db->createCommand()->update(
                '{{%ai_approval_request}}',
                [
                    'status'         => 'failed',
                    'failure_reason' => mb_substr($errMsg, 0, 500),
                ],
                ['id' => (int)$row['id']]
            )->execute();

            AiAuditLogger::record($ctx, [
                'event_type'       => 'proposal_failed',
                'tool_name'        => $row['tool_name'],
                'target_resource'  => $row['target_table'] . ($row['target_id'] ? '#' . $row['target_id'] : ''),
                'request_summary'  => $row['summary_title'],
                'before_data'      => $beforeData,
                'after_data'       => $afterData,
                'approval_status'  => 'approved',
                'execution_status' => 'failed',
                'failure_reason'   => $errMsg,
            ]);

            return [
                'success' => false,
                'status'  => 'failed',
                'message' => 'Gagal mengeksekusi perubahan: ' . $errMsg,
            ];
        }
    }

    /**
     * Batalkan proposal perubahan yang masih pending
     */
    public static function rejectProposal(User $user, string $token): array
    {
        $ctx = AiAccessPolicy::resolveContext($user);
        $token = trim($token);

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return ['success' => false, 'message' => 'Token persetujuan tidak valid.'];
        }

        $row = (new Query())
            ->from('{{%ai_approval_request}}')
            ->where([
                'token'       => $token,
                'user_id'     => (int)$ctx['user_id'],
                'tenant_code' => (string)$ctx['tenant_code'],
            ])
            ->one();

        if (!$row) {
            return ['success' => false, 'message' => 'Usulan persetujuan tidak ditemukan.'];
        }

        if ((string)$row['status'] !== 'pending') {
            return ['success' => false, 'message' => "Usulan sudah berstatus '{$row['status']}'."];
        }

        Yii::$app->db->createCommand()->update(
            '{{%ai_approval_request}}',
            ['status' => 'rejected', 'approved_by' => (int)$ctx['user_id'], 'approved_at' => time()],
            ['id' => (int)$row['id'], 'status' => 'pending']
        )->execute();

        AiAuditLogger::record($ctx, [
            'event_type'       => 'proposal_rejected',
            'tool_name'        => $row['tool_name'],
            'target_resource'  => $row['target_table'] . ($row['target_id'] ? '#' . $row['target_id'] : ''),
            'request_summary'  => $row['summary_title'],
            'approval_status'  => 'rejected',
            'execution_status' => 'cancelled',
        ]);

        return [
            'success' => true,
            'status'  => 'rejected',
            'message' => 'Usulan perubahan telah dibatalkan. Tidak ada data yang diubah.',
        ];
    }

    /**
     * Eksekutor transaksi database tervalidasi untuk fungsi tambah/ubah operasional (NO DELETE, NO FINANCE)
     */
    protected static function executeApprovedAction(array $ctx, string $toolName, array $payload): array
    {
        switch ($toolName) {
            case 'create_operational_data':
                return self::execCreateOperationalData($ctx, $payload);
            case 'create_schedule':
                return self::execCreateSchedule($ctx, $payload);
            case 'update_schedule':
                return self::execUpdateSchedule($ctx, $payload);
            case 'update_room_assignment':
                return self::execUpdateRoomAssignment($ctx, $payload);
            case 'update_operational_data':
                return self::execUpdateOperationalData($ctx, $payload);
            default:
                throw new \RuntimeException("Fungsi eksekusi '{$toolName}' tidak dikenali atau dilarang.");
        }
    }

    /**
     * Validasi bentrok jadwal guru / kelas pada `pengampu`
     */
    public static function detectPengampuConflicts(
        string $hari,
        string $waktuMulai,
        string $waktuSelesai,
        int $guruId,
        int $kelasId,
        ?int $excludeId = null,
        ?int $unitId = null
    ): array {
        $conflicts = [];

        $baseQuery = Pengampu::find()
            ->with(['guru', 'kelas', 'mataPelajaran'])
            ->where(['ilike', 'hari', $hari])
            ->andWhere(['<', 'waktu_mulai', $waktuSelesai])
            ->andWhere(['>', 'waktu_selesai', $waktuMulai]);

        if ($excludeId !== null) {
            $baseQuery->andWhere(['!=', 'id', $excludeId]);
        }
        if ($unitId !== null && $unitId > 0) {
            $baseQuery->andWhere(['unit_id' => $unitId]);
        }

        // Cek bentrok Guru
        $guruMatches = (clone $baseQuery)->andWhere(['guru_id' => $guruId])->all();
        foreach ($guruMatches as $m) {
            $conflicts[] = [
                'tipe'        => 'Bentrok Guru',
                'pengampu_id' => (int)$m->id,
                'guru'        => $m->guru ? $m->guru->nama_lengkap : ('Guru #' . $m->guru_id),
                'kelas'       => $m->kelas ? $m->kelas->nama_kelas : ('Kelas #' . $m->kelas_id),
                'mapel'       => $m->mataPelajaran ? $m->mataPelajaran->nama_mapel : ('Mapel #' . $m->mata_pelajaran_id),
                'hari'        => $m->hari,
                'jam'         => substr((string)$m->waktu_mulai, 0, 5) . '-' . substr((string)$m->waktu_selesai, 0, 5),
            ];
        }

        // Cek bentrok Kelas
        $kelasMatches = (clone $baseQuery)->andWhere(['kelas_id' => $kelasId])->all();
        foreach ($kelasMatches as $m) {
            $conflicts[] = [
                'tipe'        => 'Bentrok Kelas',
                'pengampu_id' => (int)$m->id,
                'guru'        => $m->guru ? $m->guru->nama_lengkap : ('Guru #' . $m->guru_id),
                'kelas'       => $m->kelas ? $m->kelas->nama_kelas : ('Kelas #' . $m->kelas_id),
                'mapel'       => $m->mataPelajaran ? $m->mataPelajaran->nama_mapel : ('Mapel #' . $m->mata_pelajaran_id),
                'hari'        => $m->hari,
                'jam'         => substr((string)$m->waktu_mulai, 0, 5) . '-' . substr((string)$m->waktu_selesai, 0, 5),
            ];
        }

        return $conflicts;
    }

    protected static function execCreateSchedule(array $ctx, array $p): array
    {
        $unitId = (int)($p['unit_id'] ?? 0);
        AiAccessPolicy::assertUnitScope($ctx, $unitId);

        $scopeUnitId = !empty($ctx['is_unit_scoped']) ? (int)$ctx['unit_id'] : null;
        $conflicts = self::detectPengampuConflicts(
            (string)$p['hari'],
            (string)$p['waktu_mulai'],
            (string)$p['waktu_selesai'],
            (int)$p['guru_id'],
            (int)$p['kelas_id'],
            null,
            $scopeUnitId
        );
        if (!empty($conflicts)) {
            $first = $conflicts[0];
            throw new \RuntimeException("Jadwal bentrok ({$first['tipe']}): {$first['mapel']} kelas {$first['kelas']} pukul {$first['jam']}.");
        }

        $model = new Pengampu();
        $model->unit_id = $unitId;
        $model->tahun_akademik_id = (int)$p['tahun_akademik_id'];
        $model->kelas_id = (int)$p['kelas_id'];
        $model->mata_pelajaran_id = (int)$p['mata_pelajaran_id'];
        $model->guru_id = (int)$p['guru_id'];
        $model->semester = (string)($p['semester'] ?? 'Ganjil');
        $model->hari = (string)$p['hari'];
        $model->waktu_mulai = (string)$p['waktu_mulai'];
        $model->waktu_selesai = (string)$p['waktu_selesai'];

        if (!$model->save()) {
            throw new \RuntimeException('Validasi model Pengampu gagal: ' . implode('; ', $model->getFirstErrors()));
        }

        return [
            'message'     => "Jadwal pelajaran baru (ID #{$model->id}) berhasil dibuat untuk hari {$model->hari}, pukul " . substr($model->waktu_mulai, 0, 5) . "–" . substr($model->waktu_selesai, 0, 5) . " WIB.",
            'pengampu_id' => (int)$model->id,
            'after'       => [
                'id'            => (int)$model->id,
                'hari'          => $model->hari,
                'waktu_mulai'   => $model->waktu_mulai,
                'waktu_selesai' => $model->waktu_selesai,
            ],
        ];
    }

    protected static function execUpdateSchedule(array $ctx, array $p): array
    {
        $id = (int)($p['pengampu_id'] ?? 0);
        $model = Pengampu::findOne($id);
        if (!$model) {
            throw new \RuntimeException("Jadwal pengampu ID #{$id} tidak ditemukan lagi di database.");
        }

        AiAccessPolicy::assertUnitScope($ctx, (int)$model->unit_id);

        $newHari    = (string)($p['hari'] ?? $model->hari);
        $newMulai   = (string)($p['waktu_mulai'] ?? $model->waktu_mulai);
        $newSelesai = (string)($p['waktu_selesai'] ?? $model->waktu_selesai);
        $newGuruId  = isset($p['guru_id']) ? (int)$p['guru_id'] : (int)$model->guru_id;
        $newKelasId = isset($p['kelas_id']) ? (int)$p['kelas_id'] : (int)$model->kelas_id;

        if (!empty($ctx['is_unit_scoped'])) {
            $targetGuru = Guru::findOne($newGuruId);
            if (!$targetGuru) {
                throw new \RuntimeException('Guru tujuan tidak ditemukan.');
            }
            AiAccessPolicy::assertUnitScope($ctx, $targetGuru->unit_id ? (int)$targetGuru->unit_id : null);
            $targetKelas = Kelas::findOne($newKelasId);
            if (!$targetKelas) {
                throw new \RuntimeException('Kelas tujuan tidak ditemukan.');
            }
            AiAccessPolicy::assertUnitScope($ctx, (int)$targetKelas->unit_id);
        }

        $scopeUnitId = !empty($ctx['is_unit_scoped']) ? (int)$ctx['unit_id'] : null;
        $conflicts = self::detectPengampuConflicts($newHari, $newMulai, $newSelesai, $newGuruId, $newKelasId, (int)$model->id, $scopeUnitId);
        if (!empty($conflicts)) {
            $first = $conflicts[0];
            throw new \RuntimeException("Slot tujuan sudah bentrok ({$first['tipe']}): {$first['mapel']} kelas {$first['kelas']} pukul {$first['jam']}.");
        }

        $model->hari = $newHari;
        $model->waktu_mulai = $newMulai;
        $model->waktu_selesai = $newSelesai;
        $model->guru_id = $newGuruId;
        $model->kelas_id = $newKelasId;

        if (!$model->save()) {
            throw new \RuntimeException('Gagal memperbarui jadwal: ' . implode('; ', $model->getFirstErrors()));
        }

        // Sinkronkan juga jam di sesi_absensi yang terhubung ke pengampu ini (jika ada)
        SesiAbsensi::updateAll(
            [
                'hari_rutinan'  => $newHari,
                'waktu_mulai'   => $newMulai,
                'waktu_selesai' => $newSelesai,
            ],
            ['pengampu_id' => (int)$model->id]
        );

        return [
            'message'     => "Jadwal pelajaran #{$model->id} berhasil diperbarui menjadi {$model->hari}, " . substr($model->waktu_mulai, 0, 5) . "–" . substr($model->waktu_selesai, 0, 5) . " WIB.",
            'pengampu_id' => (int)$model->id,
            'after'       => [
                'hari'          => $model->hari,
                'waktu_mulai'   => $model->waktu_mulai,
                'waktu_selesai' => $model->waktu_selesai,
                'guru_id'       => (int)$model->guru_id,
                'kelas_id'      => (int)$model->kelas_id,
            ],
        ];
    }

    protected static function execUpdateRoomAssignment(array $ctx, array $p): array
    {
        $santri = Santri::findOne((int)($p['santri_id'] ?? 0));
        if (!$santri || (int)$santri->status_aktif !== 1) {
            throw new \RuntimeException('Data santri tidak ditemukan atau sudah tidak aktif.');
        }

        AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);

        $kamar = Kamar::findOne((int)($p['kamar_id'] ?? 0));
        if (!$kamar || (int)$kamar->status_aktif !== 1) {
            throw new \RuntimeException('Kamar tujuan tidak ditemukan atau tidak aktif.');
        }

        // Validasi gender kamar vs santri
        $jkSantri = strtoupper(trim((string)$santri->jenis_kelamin));
        $jkKamar  = strtoupper(trim((string)$kamar->jenis_kelamin));
        if ($jkKamar !== '' && $jkSantri !== '' && $jkKamar !== 'CAMPURAN' && $jkKamar !== $jkSantri) {
            $kamarMatch = ($jkKamar === 'PUTRA' && $jkSantri === 'L') || ($jkKamar === 'PUTRI' && $jkSantri === 'P');
            if (!$kamarMatch) {
                throw new \RuntimeException("Jenis kelamin santri ({$jkSantri}) tidak sesuai dengan peruntukan kamar ({$kamar->jenis_kelamin}).");
            }
        }

        // Validasi ulang kapasitas kamar secara real-time
        $terisi = (int)Santri::find()
            ->where(['kamar_id' => $kamar->id, 'status_aktif' => 1])
            ->andWhere(['!=', 'id', $santri->id])
            ->count();
        if ((int)$kamar->kapasitas > 0 && $terisi >= (int)$kamar->kapasitas) {
            throw new \RuntimeException("Kamar {$kamar->nama_kamar} saat ini sudah penuh ({$terisi}/{$kamar->kapasitas}).");
        }

        $santri->kamar_id = (int)$kamar->id;
        $santri->kamar = (string)$kamar->nama_kamar;
        if (!empty($kamar->gedung_komplek)) {
            $santri->komplek = (string)$kamar->gedung_komplek;
        }
        if (!$santri->save(false, ['kamar_id', 'kamar', 'komplek', 'updated_at'])) {
            throw new \RuntimeException('Gagal memperbarui penempatan kamar santri.');
        }

        return [
            'message' => "Penempatan kamar untuk {$santri->nama_lengkap} berhasil diperbarui ke {$kamar->nama_kamar}" . ($santri->komplek ? " (Komplek {$santri->komplek})" : '') . '.',
            'after'   => [
                'kamar_id' => (int)$santri->kamar_id,
                'kamar'    => $santri->kamar,
                'komplek'  => $santri->komplek,
            ],
        ];
    }

    protected static function execUpdateOperationalData(array $ctx, array $p): array
    {
        $entity = strtolower(trim((string)($p['entity'] ?? '')));
        $action = strtolower(trim((string)($p['action'] ?? 'update')));
        $fields = is_array($p['fields'] ?? null) ? $p['fields'] : [];

        if ($entity === 'agenda') {
            if ($action === 'create') {
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                }
                $validKategori = array_keys(Agenda::optsKategori());
                $rawKat = trim((string)($fields['kategori'] ?? Agenda::KATEGORI_KEGIATAN));
                $matchedKat = Agenda::KATEGORI_KEGIATAN;
                foreach ($validKategori as $vk) {
                    if (strcasecmp($vk, $rawKat) === 0) {
                        $matchedKat = $vk;
                        break;
                    }
                }
                $ag = new Agenda();
                $ag->nama_kegiatan   = (string)$fields['nama_kegiatan'];
                $ag->tanggal_mulai   = (string)$fields['tanggal_mulai'];
                $ag->tanggal_selesai = (string)($fields['tanggal_selesai'] ?? $fields['tanggal_mulai']);
                $ag->kategori        = $matchedKat;
                $ag->warna           = (string)($fields['warna'] ?? '#047857');
                $ag->keterangan      = (string)($fields['keterangan'] ?? '');
                $ag->unit_id         = $unitId;
                if (!$ag->save()) {
                    throw new \RuntimeException('Validasi Agenda gagal: ' . implode('; ', $ag->getFirstErrors()));
                }
                return [
                    'message' => "Agenda baru '{$ag->nama_kegiatan}' ({$ag->tanggal_mulai}) berhasil dibuat.",
                    'after'   => $ag->getAttributes(['id', 'nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'kategori', 'unit_id']),
                ];
            } else {
                $ag = Agenda::findOne((int)($p['record_id'] ?? 0));
                if (!$ag) {
                    throw new \RuntimeException('Data agenda tidak ditemukan.');
                }
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $ag->unit_id ? (int)$ag->unit_id : null);
                }
                foreach (['nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'kategori', 'keterangan'] as $col) {
                    if (array_key_exists($col, $fields) && $fields[$col] !== null) {
                        $ag->$col = (string)$fields[$col];
                    }
                }
                if (!$ag->save()) {
                    throw new \RuntimeException('Gagal memperbarui agenda: ' . implode('; ', $ag->getFirstErrors()));
                }
                return [
                    'message' => "Agenda '{$ag->nama_kegiatan}' berhasil diperbarui.",
                    'after'   => $ag->getAttributes(['id', 'nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'kategori', 'keterangan']),
                ];
            }
        }

        if ($entity === 'sesi_absensi') {
            $sesi = SesiAbsensi::findOne((int)($p['record_id'] ?? 0));
            if (!$sesi) {
                throw new \RuntimeException('Sesi absensi tidak ditemukan.');
            }
            if (!empty($ctx['is_unit_scoped'])) {
                AiAccessPolicy::assertUnitScope($ctx, $sesi->unit_id ? (int)$sesi->unit_id : null);
            }
            foreach (['nama_sesi', 'hari_rutinan', 'waktu_mulai', 'waktu_selesai', 'komplek_target'] as $col) {
                if (array_key_exists($col, $fields) && $fields[$col] !== null) {
                    $sesi->$col = (string)$fields[$col];
                }
            }
            if (!$sesi->save(false)) {
                throw new \RuntimeException('Gagal memperbarui sesi absensi.');
            }
            return [
                'message' => "Sesi absensi '{$sesi->nama_sesi}' berhasil diperbarui.",
                'after'   => $sesi->getAttributes(['id', 'nama_sesi', 'hari_rutinan', 'waktu_mulai', 'waktu_selesai', 'komplek_target']),
            ];
        }

        if ($entity === 'santri_operational') {
            $santri = Santri::findOne((int)($p['record_id'] ?? 0));
            if (!$santri || (int)$santri->status_aktif !== 1) {
                throw new \RuntimeException('Data santri tidak ditemukan atau tidak aktif.');
            }
            if (!empty($ctx['is_unit_scoped'])) {
                AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);
            }
            // Whitelist ketat HANYA kolom operasional non-keuangan & non-auth
            $safeCols = ['komplek', 'kode_santri', 'status_mukim', 'dapur_id', 'tingkatan_quran'];
            $updatedCols = [];
            foreach ($safeCols as $col) {
                if (!array_key_exists($col, $fields) || $fields[$col] === null) {
                    continue;
                }
                if ($col === 'komplek' && !array_key_exists($fields[$col], Santri::getKomplekOptions())) {
                    throw new \RuntimeException("Komplek '{$fields[$col]}' tidak valid.");
                }
                if ($col === 'kode_santri' && !array_key_exists($fields[$col], Santri::getKodeSantriOptions())) {
                    throw new \RuntimeException("Kode santri '{$fields[$col]}' tidak valid.");
                }
                if ($col === 'status_mukim' && !in_array($fields[$col], ['Mukim', 'Non-Mukim'], true)) {
                    throw new \RuntimeException("Status mukim harus 'Mukim' atau 'Non-Mukim'.");
                }
                if ($col === 'dapur_id') {
                    $d = Dapur::findOne((int)$fields[$col]);
                    if (!$d) {
                        throw new \RuntimeException('Dapur tujuan tidak ditemukan.');
                    }
                    $santri->dapur_id = (int)$d->id;
                } else {
                    $santri->$col = (string)$fields[$col];
                }
                $updatedCols[] = $col;
            }
            if (empty($updatedCols)) {
                throw new \RuntimeException('Tidak ada kolom operasional valid yang diubah.');
            }
            $updatedCols[] = 'updated_at';
            $santri->save(false, $updatedCols);

            return [
                'message' => "Data operasional santri {$santri->nama_lengkap} berhasil diperbarui.",
                'after'   => $santri->getAttributes($safeCols),
            ];
        }

        throw new \RuntimeException("Entitas '{$entity}' tidak diizinkan untuk diubah melalui AI.");
    }

    /**
     * Eksekutor INSERT/CREATE tervalidasi untuk 10 entitas operasional non-keuangan (NO DELETE, NO FINANCE)
     */
    protected static function execCreateOperationalData(array $ctx, array $p): array
    {
        $entity = strtolower(trim((string)($p['entity'] ?? '')));
        $fields = is_array($p['fields'] ?? null) ? $p['fields'] : [];

        switch ($entity) {
            case 'santri':
                if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->canAddStudent()) {
                    throw new \RuntimeException('Batas kuota santri aktif pada paket langganan lembaga Anda telah tercapai.');
                }
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== null && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                }
                if (Santri::find()->where(['nis' => (string)$fields['nis']])->exists()) {
                    throw new \RuntimeException("NIS '{$fields['nis']}' sudah digunakan santri lain.");
                }
                $m = new Santri();
                $m->nis             = (string)$fields['nis'];
                $m->nama_lengkap    = (string)$fields['nama_lengkap'];
                $m->jenis_kelamin   = strtoupper((string)$fields['jenis_kelamin']);
                $m->tempat_lahir    = (string)$fields['tempat_lahir'];
                $m->tanggal_lahir   = (string)$fields['tanggal_lahir'];
                $m->unit_id         = $unitId;
                $m->kelas_id        = !empty($fields['kelas_id']) ? (int)$fields['kelas_id'] : null;
                if ($m->kelas_id !== null) {
                    $kls = Kelas::findOne($m->kelas_id);
                    if (!$kls) {
                        throw new \RuntimeException('Kelas tujuan tidak ditemukan.');
                    }
                    if ($unitId !== null && (int)$kls->unit_id !== (int)$unitId) {
                        throw new \RuntimeException("Kelas '{$kls->nama_kelas}' tidak termasuk dalam unit pendidikan tujuan.");
                    }
                }
                $m->kamar_id        = !empty($fields['kamar_id']) ? (int)$fields['kamar_id'] : null;
                $m->komplek         = !empty($fields['komplek']) ? (string)$fields['komplek'] : null;
                $m->kode_santri     = !empty($fields['kode_santri']) ? (string)$fields['kode_santri'] : null;
                $m->status_mukim    = !empty($fields['status_mukim']) ? (string)$fields['status_mukim'] : 'Mukim';
                $m->alamat_lengkap  = $fields['alamat_lengkap'] ?? null;
                $m->nama_ayah       = $fields['nama_ayah'] ?? null;
                $m->nama_ibu        = $fields['nama_ibu'] ?? null;
                $m->no_telepon_wali = $fields['no_telepon_wali'] ?? null;
                $m->tingkatan_quran = $fields['tingkatan_quran'] ?? null;
                $m->status_aktif    = 1;
                $m->created_at      = time();
                $m->updated_at      = time();
                if ($m->kamar_id) {
                    $kmr = Kamar::findOne($m->kamar_id);
                    if (!$kmr || (int)$kmr->status_aktif !== 1) {
                        throw new \RuntimeException('Kamar tujuan tidak ditemukan atau tidak aktif.');
                    }
                    // Validasi kesesuaian jenis kelamin kamar
                    $jkSantri = strtoupper(trim((string)$m->jenis_kelamin));
                    $jkKamar  = strtoupper(trim((string)$kmr->jenis_kelamin));
                    if ($jkKamar !== '' && $jkSantri !== '' && $jkKamar !== 'CAMPURAN' && $jkKamar !== $jkSantri) {
                        $kamarMatch = ($jkKamar === 'PUTRA' && $jkSantri === 'L') || ($jkKamar === 'PUTRI' && $jkSantri === 'P');
                        if (!$kamarMatch) {
                            throw new \RuntimeException("Jenis kelamin santri ({$jkSantri}) tidak sesuai dengan peruntukan kamar ({$kmr->jenis_kelamin}).");
                        }
                    }
                    // Validasi kapasitas kamar secara real-time
                    $terisi = (int)Santri::find()->where(['kamar_id' => $kmr->id, 'status_aktif' => 1])->count();
                    if ((int)$kmr->kapasitas > 0 && $terisi >= (int)$kmr->kapasitas) {
                        throw new \RuntimeException("Kamar {$kmr->nama_kamar} saat ini sudah penuh ({$terisi}/{$kmr->kapasitas}).");
                    }
                    $m->kamar = (string)$kmr->nama_kamar;
                    if (empty($m->komplek) && !empty($kmr->gedung_komplek)) {
                        $m->komplek = (string)$kmr->gedung_komplek;
                    }
                }
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Santri gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Data santri baru '{$m->nama_lengkap}' (NIS {$m->nis}, ID #{$m->id}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'nis', 'nama_lengkap', 'jenis_kelamin', 'unit_id', 'komplek', 'kode_santri', 'kamar', 'status_mukim']),
                ];

            case 'guru':
                $unitId = (int)($fields['unit_id'] ?? $ctx['unit_id'] ?? 0);
                AiAccessPolicy::assertUnitScope($ctx, $unitId);
                $m = new Guru();
                $m->unit_id             = $unitId;
                $m->nama_lengkap        = (string)$fields['nama_lengkap'];
                $m->jenis_kelamin       = strtoupper((string)$fields['jenis_kelamin']);
                $m->nip                 = !empty($fields['nip']) ? (string)$fields['nip'] : null;
                $m->pendidikan_terakhir = $fields['pendidikan_terakhir'] ?? null;
                $m->no_telepon          = $fields['no_telepon'] ?? null;
                $m->alamat              = $fields['alamat'] ?? null;
                $m->status_aktif        = 1;
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Guru gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Data guru baru '{$m->nama_lengkap}' (ID #{$m->id}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'nip', 'nama_lengkap', 'jenis_kelamin', 'unit_id', 'pendidikan_terakhir']),
                ];

            case 'kelas':
                $unitId = (int)($fields['unit_id'] ?? $ctx['unit_id'] ?? 0);
                AiAccessPolicy::assertUnitScope($ctx, $unitId);
                if (!empty($ctx['is_unit_scoped'])) {
                    $waliObj = Guru::findOne((int)$fields['guru_id']);
                    if (!$waliObj) {
                        throw new \RuntimeException('Guru Wali Kelas tidak ditemukan.');
                    }
                    AiAccessPolicy::assertUnitScope($ctx, $waliObj->unit_id ? (int)$waliObj->unit_id : null);
                }
                $m = new Kelas();
                $m->unit_id           = $unitId;
                $m->tahun_akademik_id = (int)$fields['tahun_akademik_id'];
                $m->guru_id           = (int)$fields['guru_id'];
                $m->nama_kelas        = (string)$fields['nama_kelas'];
                $m->kapasitas         = (int)($fields['kapasitas'] ?? 30);
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Kelas gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Kelas baru '{$m->nama_kelas}' (ID #{$m->id}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'nama_kelas', 'unit_id', 'guru_id', 'kapasitas']),
                ];

            case 'mata_pelajaran':
                $unitId = (int)($fields['unit_id'] ?? $ctx['unit_id'] ?? 0);
                AiAccessPolicy::assertUnitScope($ctx, $unitId);
                $m = new MataPelajaran();
                $m->unit_id      = $unitId;
                $m->kode_mapel   = (string)$fields['kode_mapel'];
                $m->nama_mapel   = (string)$fields['nama_mapel'];
                $m->kelompok     = $fields['kelompok'] ?? null;
                $m->nama_kitab   = $fields['nama_kitab'] ?? null;
                $m->kategori     = $fields['kategori'] ?? null;
                $m->status_aktif = 1;
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Mata Pelajaran gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Mata pelajaran baru '{$m->nama_mapel}' ({$m->kode_mapel}, ID #{$m->id}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'kode_mapel', 'nama_mapel', 'unit_id', 'kelompok']),
                ];

            case 'kamar':
                if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->hasFeature('asrama')) {
                    throw new ForbiddenHttpException('Fitur Asrama / Kamar tidak tersedia pada paket langganan lembaga Anda.');
                }
                $pesantrenUnitId = User::resolvePesantrenUnitId();
                $isPesantrenUnitAdmin = !empty($ctx['unit_id']) && (int)$ctx['unit_id'] === $pesantrenUnitId;
                if (empty($ctx['is_super_admin']) && !$isPesantrenUnitAdmin) {
                    throw new ForbiddenHttpException('Akses ditolak: Hanya Super Admin, Pengasuh, atau Admin Unit Pesantren/Madin yang berwenang menambah data kamar asrama.');
                }
                $m = new Kamar();
                $m->nama_kamar     = (string)$fields['nama_kamar'];
                $m->gedung_komplek = (string)$fields['gedung_komplek'];
                $m->jenis_kelamin  = strtoupper((string)$fields['jenis_kelamin']);
                $m->kapasitas      = (int)($fields['kapasitas'] ?? 10);
                $m->wali_kamar     = $fields['wali_kamar'] ?? null;
                $m->lantai         = $fields['lantai'] ?? null;
                $m->keterangan     = $fields['keterangan'] ?? null;
                $m->status_aktif   = 1;
                $m->created_by     = (int)$ctx['user_id'];
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Kamar gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Kamar baru '{$m->nama_kamar}' di Komplek {$m->gedung_komplek} (ID #{$m->id}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'nama_kamar', 'gedung_komplek', 'jenis_kelamin', 'kapasitas', 'wali_kamar']),
                ];

            case 'agenda':
                return self::execUpdateOperationalData($ctx, ['entity' => 'agenda', 'action' => 'create', 'fields' => $fields]);

            case 'periode_libur':
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== null && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                }
                $m = new PeriodeLibur();
                $m->nama_libur      = (string)$fields['nama_libur'];
                $m->kategori        = (string)($fields['kategori'] ?? PeriodeLibur::KATEGORI_SEMUA);
                $m->jenis_agenda    = (string)($fields['jenis_agenda'] ?? PeriodeLibur::JENIS_LIBUR);
                $m->tanggal_mulai   = (string)$fields['tanggal_mulai'];
                $m->tanggal_selesai = (string)$fields['tanggal_selesai'];
                $m->keterangan      = $fields['keterangan'] ?? null;
                $m->unit_id         = $unitId;
                $m->status_aktif    = 1;
                $m->created_by      = (int)$ctx['user_id'];
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Periode Libur gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Periode libur '{$m->nama_libur}' ({$m->tanggal_mulai} s/d {$m->tanggal_selesai}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'nama_libur', 'kategori', 'tanggal_mulai', 'tanggal_selesai', 'unit_id']),
                ];

            case 'sesi_absensi':
                $unitId = isset($fields['unit_id']) && $fields['unit_id'] !== null && $fields['unit_id'] !== '' ? (int)$fields['unit_id'] : $ctx['unit_id'];
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $unitId);
                }
                $m = new SesiAbsensi();
                $m->nama_sesi      = (string)$fields['nama_sesi'];
                $m->kategori       = (string)$fields['kategori'];
                $m->waktu_mulai    = (string)$fields['waktu_mulai'];
                $m->waktu_selesai  = (string)$fields['waktu_selesai'];
                $m->hari_rutinan   = (string)($fields['hari_rutinan'] ?? 'Setiap Hari');
                $m->komplek_target = $fields['komplek_target'] ?? null;
                $m->dapur_id       = !empty($fields['dapur_id']) ? (int)$fields['dapur_id'] : null;
                $m->unit_id        = $unitId;
                $m->status_aktif   = 1;
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Sesi Absensi gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Sesi absensi baru '{$m->nama_sesi}' (ID #{$m->id}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'nama_sesi', 'kategori', 'waktu_mulai', 'waktu_selesai', 'hari_rutinan', 'komplek_target']),
                ];

            case 'santri_sakit':
                $santri = Santri::findOne((int)($fields['santri_id'] ?? 0));
                if (!$santri || (int)$santri->status_aktif !== 1) {
                    throw new \RuntimeException('Santri aktif tidak ditemukan.');
                }
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);
                }
                $m = new SantriSakit();
                $m->santri_id     = (int)$santri->id;
                $m->tanggal_mulai = (string)($fields['tanggal_mulai'] ?? date('Y-m-d'));
                $m->keluhan       = (string)$fields['keluhan'];
                $m->status        = (string)($fields['status'] ?? SantriSakit::STATUS_ASRAMA);
                $m->diagnosa      = $fields['diagnosa'] ?? null;
                $m->suhu_tubuh    = $fields['suhu_tubuh'] ?? null;
                $m->obat_tindakan = $fields['obat_tindakan'] ?? null;
                $m->keterangan    = $fields['keterangan'] ?? null;
                $m->petugas_id    = (int)$ctx['user_id'];
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Catatan Sakit gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Catatan sakit untuk {$santri->nama_lengkap} (ID #{$m->id}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'santri_id', 'tanggal_mulai', 'keluhan', 'status']),
                ];

            case 'santri_pulang':
                $santri = Santri::findOne((int)($fields['santri_id'] ?? 0));
                if (!$santri || (int)$santri->status_aktif !== 1) {
                    throw new \RuntimeException('Santri aktif tidak ditemukan.');
                }
                if (!empty($ctx['is_unit_scoped'])) {
                    AiAccessPolicy::assertUnitScope($ctx, $santri->unit_id ? (int)$santri->unit_id : null);
                }
                $m = new SantriPulang();
                $m->nomor_surat             = 'IZN-AI-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
                $m->santri_id               = (int)$santri->id;
                $m->unit_id                 = $santri->unit_id;
                $m->kelas_id                = $santri->kelas_id;
                $m->komplek                 = $santri->komplek;
                $m->kamar                   = $santri->kamar;
                $m->tanggal_pulang          = (string)$fields['tanggal_pulang'];
                $m->jam_pulang              = (string)($fields['jam_pulang'] ?? date('H:i'));
                $m->tanggal_kembali_rencana = (string)$fields['tanggal_kembali_rencana'];
                $m->jam_kembali_rencana     = (string)($fields['jam_kembali_rencana'] ?? '17:00');
                $m->alasan                  = (string)$fields['alasan'];
                $m->nama_penjemput          = $fields['nama_penjemput'] ?? null;
                $m->hubungan_penjemput      = $fields['hubungan_penjemput'] ?? null;
                $m->no_telp_penjemput       = $fields['no_telp_penjemput'] ?? null;
                $m->keterangan              = $fields['keterangan'] ?? null;
                $m->status                  = SantriPulang::STATUS_SEDANG_PULANG;
                $m->petugas_id              = (int)$ctx['user_id'];
                $m->created_at              = date('Y-m-d H:i:s');
                $m->updated_at              = date('Y-m-d H:i:s');
                if (!$m->save()) {
                    throw new \RuntimeException('Validasi Izin Pulang gagal: ' . implode('; ', $m->getFirstErrors()));
                }
                return [
                    'message' => "Catatan izin pulang untuk {$santri->nama_lengkap} (No. {$m->nomor_surat}) berhasil ditambahkan.",
                    'after'   => $m->getAttributes(['id', 'nomor_surat', 'santri_id', 'tanggal_pulang', 'tanggal_kembali_rencana', 'alasan', 'status']),
                ];

            default:
                throw new \RuntimeException("Entitas '{$entity}' tidak diizinkan untuk ditambahkan melalui AI.");
        }
    }
}
