<?php

namespace common\components\ai;

use Yii;
use common\models\User;
use common\models\UnitPendidikan;
use yii\web\ForbiddenHttpException;

/**
 * AiAccessPolicy
 *
 * Sumber kebenaran tunggal untuk:
 * 1. Kontrol akses SIAKAD AI Assistant berbasis role autentikasi asli (Yii::$app->user->identity).
 * 2. Penegakan isolasi tenant (database-per-tenant + session tenant lock) & unit (`unit_id`).
 * 3. Penegakan kebijakan MUTLAK:
 *    - Modul keuangan bersifat READ-ONLY untuk semua role (termasuk Super Admin & Bendahara).
 *    - Tidak ada perubahan struktur database, tabel user/auth, atau konfigurasi keamanan.
 *    - Guru, Santri, Wali Santri, dan role operasional lainnya dilarang mengakses AI.
 */
class AiAccessPolicy
{
    const CATEGORY_SUPER_ADMIN     = 'super_admin';
    const CATEGORY_UNIT_ADMIN      = 'unit_admin';
    const CATEGORY_BENDAHARA_PUSAT = 'bendahara_pusat';
    const CATEGORY_BENDAHARA_UNIT  = 'bendahara_unit';

    /**
     * Daftar tabel keuangan yang MUTLAK READ-ONLY bagi AI (dilarang diubah oleh role mana pun)
     */
    const FINANCIAL_READONLY_TABLES = [
        'tagihan',
        'pembayaran',
        'pemasukan_eksternal',
        'pengeluaran_kas',
        'penggajian',
        'pengajuan_proposal',
        'distribusi_dana',
        'pencairan_dana',
        'riwayat_uang_saku',
        'kantin',
        'saas_invoice',
        'saas_subscription',
    ];

    /**
     * Daftar tabel yang DILARANG TOTAL diakses (baca maupun tulis) oleh AI
     */
    const FORBIDDEN_TABLES = [
        'user',
        'saas_admin',
        'saas_tenant',
        'saas_domain',
        'saas_plan',
        'saas_invoice',
        'saas_subscription',
        'saas_audit_log',
        'migration',
        'app_setting',
        'wp_users',
        'wp_usermeta',
        'wp_options',
    ];

    /**
     * Daftar tabel operasional non-keuangan yang BOLEH ditambah/diubah terbatas
     * (HANYA untuk Admin melalui mekanisme Approval Two-Phase Commit; DILARANG HAPUS!)
     */
    const WRITABLE_OPERATIONAL_TABLES = [
        'pengampu',
        'santri',
        'guru',
        'kelas',
        'mata_pelajaran',
        'kamar',
        'agenda',
        'periode_libur',
        'sesi_absensi',
        'santri_sakit',
        'santri_pulang',
    ];

    /**
     * Read tools untuk Admin (Super Admin, Pengasuh, Admin Unit)
     */
    const ADMIN_READ_TOOLS = [
        'get_student_data',
        'search_students',
        'get_teacher_data',
        'get_teacher_schedule',
        'get_class_schedule',
        'check_schedule_conflict',
        'get_attendance_data',
        'get_academic_summary',
        'get_room_availability',
        'get_pondok_activities',
        'get_financial_summary',
        'get_payment_data',
        'get_reference_options',
    ];

    /**
     * Write (Proposal-Only) tools — HANYA untuk Admin (tidak pernah untuk Bendahara).
     * CATATAN MUTLAK: TIDAK ADA tool penghapusan (NO DELETE) dan TIDAK ADA tool keuangan.
     */
    const ADMIN_WRITE_TOOLS = [
        'create_operational_data',
        'create_schedule',
        'update_schedule',
        'update_room_assignment',
        'update_operational_data',
    ];

    /**
     * Read tools untuk Bendahara (Pusat & Unit) — fokus analisis keuangan & konteks santri/unit (READ-ONLY penuh)
     */
    const BENDAHARA_READ_TOOLS = [
        'get_financial_summary',
        'get_payment_data',
        'get_student_data',
        'search_students',
        'get_teacher_data',
        'get_reference_options',
    ];

    /**
     * Cek apakah user yang diberikan (atau user login saat ini) diizinkan mengakses AI Assistant.
     * HANYA: Super Admin, Admin, Pengasuh, Admin Unit (admin_*), Bendahara Pusat, dan seluruh Bendahara Unit (bendahara_*).
     */
    public static function canAccessAi(?User $user = null): bool
    {
        if ($user === null) {
            if (!Yii::$app->has('user') || Yii::$app->user->isGuest) {
                return false;
            }
            $identity = Yii::$app->user->identity;
            $user = ($identity instanceof User) ? $identity : null;
        }

        if (!$user || (int)$user->status !== User::STATUS_ACTIVE) {
            return false;
        }

        // Explicitly deny disallowed roles (defense-in-depth)
        if (
            $user->isGuru()
            || $user->isWali()
            || $user->isKasir()
            || $user->isKeamanan()
            || $user->isPetugasAsrama()
            || $user->isDapur()
            || $user->isUks()
            || $user->isEditorWeb()
        ) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->isPengasuh()
            || $user->isUnitAdmin()
            || $user->isBendahara();
    }

    /**
     * Resolusi konteks keamanan & cakupan akses dari identitas sesi terautentikasi (server-side only).
     *
     * @throws ForbiddenHttpException
     */
    public static function resolveContext(?User $user = null): array
    {
        if ($user === null) {
            if (!Yii::$app->has('user') || Yii::$app->user->isGuest) {
                throw new ForbiddenHttpException('Autentikasi diperlukan untuk menggunakan SIAKAD AI Assistant.');
            }
            $identity = Yii::$app->user->identity;
            $user = ($identity instanceof User) ? $identity : null;
        }

        if (!$user || !self::canAccessAi($user)) {
            throw new ForbiddenHttpException('Akses Ditolak: Fitur SIAKAD AI Assistant hanya diperuntukkan bagi Administrator dan Bendahara.');
        }

        // Tenant resolution dari server-side TenantManager (tidak pernah dari prompt/input user)
        $tenantCode = 'default';
        $tenantId = null;
        if (Yii::$app->has('tenantManager')) {
            $activeTenant = Yii::$app->tenantManager->getActiveTenant();
            if ($activeTenant) {
                $tenantCode = (string)$activeTenant->code;
                $tenantId = (int)$activeTenant->id;

                // Verifikasi session tenant lock di web request
                if (Yii::$app->has('session') && Yii::$app->session->getIsActive()) {
                    $sessionTenant = Yii::$app->session->get('__auth_tenant_code');
                    if (!empty($sessionTenant) && $sessionTenant !== $tenantCode) {
                        throw new ForbiddenHttpException('Pelanggaran isolasi tenant terdeteksi pada sesi pengguna.');
                    }
                }
            }
        }

        $roleRaw = $user->getRoleLower();
        $mappedUnit = $user->getMappedUnitId();
        $unitId = ($mappedUnit !== null && (int)$mappedUnit > 0) ? (int)$mappedUnit : null;

        $unitName = 'Seluruh Unit';
        if ($unitId !== null) {
            $unitObj = UnitPendidikan::findOne($unitId);
            $unitName = $unitObj ? (string)$unitObj->nama_unit : ('Unit #' . $unitId);
        }

        if ($user->isSuperAdmin()) {
            $category = self::CATEGORY_SUPER_ADMIN;
            $roleLabel = 'Super Administrator';
            $canWrite = true;
            $allowedTools = array_merge(self::ADMIN_READ_TOOLS, self::ADMIN_WRITE_TOOLS);
            $unitId = null;
            $unitName = 'Seluruh Unit';
        } elseif ($user->isPengasuh()) {
            // Sesuai PengasuhAccessFilter: Pengasuh bersifat READ-ONLY di seluruh modul
            $category = self::CATEGORY_SUPER_ADMIN;
            $roleLabel = 'Pengasuh / Pimpinan (Read-Only)';
            $canWrite = false;
            $allowedTools = self::ADMIN_READ_TOOLS;
            $unitId = null;
            $unitName = 'Seluruh Unit';
        } elseif ($user->isUnitAdmin()) {
            $category = self::CATEGORY_UNIT_ADMIN;
            if ($unitId === null) {
                throw new ForbiddenHttpException('Akun Admin Unit tidak memiliki pemetaan unit yang valid.');
            }
            $roleLabel = 'Admin ' . $unitName;
            $canWrite = true;
            $allowedTools = array_merge(self::ADMIN_READ_TOOLS, self::ADMIN_WRITE_TOOLS);
        } elseif ($user->isBendaharaPusat()) {
            $category = self::CATEGORY_BENDAHARA_PUSAT;
            $roleLabel = 'Bendahara Pusat (Keuangan Read-Only)';
            $canWrite = false;
            $allowedTools = self::BENDAHARA_READ_TOOLS;
            $unitId = null;
            $unitName = 'Seluruh Unit';
        } else {
            // Bendahara Unit (bendahara_1, bendahara_3, bendahara_madin, dll.)
            $category = self::CATEGORY_BENDAHARA_UNIT;
            if ($unitId === null) {
                throw new ForbiddenHttpException('Akun Bendahara Unit tidak memiliki pemetaan unit yang valid.');
            }
            $roleLabel = 'Bendahara ' . $unitName . ' (Keuangan Read-Only)';
            $canWrite = false;
            $allowedTools = self::BENDAHARA_READ_TOOLS;
        }

        return [
            'user_id'               => (int)$user->id,
            'username'              => (string)$user->username,
            'role'                  => $roleRaw,
            'role_category'         => $category,
            'role_label'            => $roleLabel,
            'tenant_code'           => $tenantCode,
            'tenant_id'             => $tenantId,
            'unit_id'               => $unitId,
            'unit_name'             => $unitName,
            'is_unit_scoped'        => ($unitId !== null),
            'is_super_admin'        => $user->isSuperAdmin() || $user->isPengasuh(),
            'is_bendahara'          => $user->isBendahara(),
            'can_write_operational' => $canWrite,
            'finance_read_only'     => true, // MUTLAK untuk semua role
            'allowed_tools'         => $allowedTools,
        ];
    }

    /**
     * Cek apakah context pengguna boleh memanggil tool tertentu
     */
    public static function canCallTool(array $ctx, string $toolName): bool
    {
        return in_array($toolName, $ctx['allowed_tools'] ?? [], true);
    }

    /**
     * Cek apakah suatu tool merupakan write tool
     */
    public static function isWriteTool(string $toolName): bool
    {
        return in_array($toolName, self::ADMIN_WRITE_TOOLS, true);
    }

    /**
     * Pastikan target unit_id berada di dalam cakupan pengguna (mencegah akses lintas unit)
     *
     * @throws ForbiddenHttpException
     */
    public static function assertUnitScope(array $ctx, ?int $targetUnitId): void
    {
        if (empty($ctx['is_unit_scoped'])) {
            return;
        }
        $userUnit = (int)$ctx['unit_id'];
        if ($targetUnitId === null || $targetUnitId !== $userUnit) {
            throw new ForbiddenHttpException("Akses ditolak: Anda hanya berwenang pada cakupan {$ctx['unit_name']} (Unit ID {$userUnit}).");
        }
    }

    /**
     * Cek apakah suatu tabel bersifat terlarang atau keuangan read-only untuk operasi tulis
     */
    public static function isWriteForbiddenOnTable(string $table): bool
    {
        $clean = strtolower(trim(str_replace(['{{%', '}}', '"', '`'], '', $table)));
        if (in_array($clean, self::FINANCIAL_READONLY_TABLES, true)) {
            return true;
        }
        if (in_array($clean, self::FORBIDDEN_TABLES, true) || strpos($clean, 'saas_') === 0 || strpos($clean, 'wp_') === 0) {
            return true;
        }
        return !in_array($clean, self::WRITABLE_OPERATIONAL_TABLES, true);
    }

    /**
     * Membangun daftar nilai `kategori_unit` yang diizinkan pada tabel keuangan
     * (`pemasukan_eksternal`, `pengeluaran_kas`, `penggajian`, `distribusi_dana`) untuk user unit-scoped.
     */
    public static function getAllowedFinanceKategoriKeywords(array $ctx): ?array
    {
        if (empty($ctx['is_unit_scoped'])) {
            return null; // Global: semua kategori_unit
        }
        $unitName = trim((string)($ctx['unit_name'] ?? ''));
        $unitId = (int)$ctx['unit_id'];
        $keywords = [];
        if ($unitName !== '') {
            $keywords[] = $unitName;
            // Tambahkan variasi umum dengan pencocokan batas kata (\b) agar "MA" tidak cocok dengan "Madin"
            foreach (['SD', 'MI', 'SMP', 'MTs', 'SMA', 'MA', 'SMK', 'Madin', 'Diniyah', 'Pondok', 'Pesantren'] as $tok) {
                if (preg_match('/\b' . preg_quote($tok, '/') . '\b/i', $unitName)) {
                    $keywords[] = $tok;
                }
            }
        }
        if ($unitId === User::resolvePesantrenUnitId()) {
            $keywords[] = 'Pondok';
            $keywords[] = 'Pesantren';
            $keywords[] = 'Madin';
        }
        return array_values(array_unique($keywords));
    }
}
