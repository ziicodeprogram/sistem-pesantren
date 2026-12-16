<?php

namespace common\services;

use Yii;
use yii\web\ForbiddenHttpException;
use common\models\User;
use common\models\Santri;
use common\models\UnitPendidikan;
use common\models\Kelas;
use common\models\KelasSantri;
use common\models\TahunAkademik;
use common\models\PendaftaranPpdb;
use common\models\SantriRiwayatPendidikan;
use common\models\KelanjutanPendidikan;

/**
 * KelanjutanPendidikanService
 *
 * Mengelola seluruh proses bisnis Kelanjutan Pendidikan Santri dalam transaksi atomik PostgreSQL:
 * - Identitas santri tunggal (TIDAK PERNAH menggandakan baris `santri`).
 * - Riwayat unit/kelas asal diabadikan di `santri_riwayat_pendidikan`.
 * - Mencegah proses ganda per `(santri_id, tahun_ajaran_asal)` & mencegah duplikasi enrollment aktif di unit tujuan.
 * - Integrasi opsional PPDB jalur 'Kelanjutan Internal' yang terhubung ke `santri_id` yang sama.
 */
class KelanjutanPendidikanService
{
    /**
     * Cek hak akses pengelolaan fitur Kelanjutan Pendidikan mengikuti RBAC SIAKAD saat ini.
     */
    public static function canManage(?User $user = null): bool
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
        if (
            $user->isGuru()
            || $user->isWali()
            || $user->isKasir()
            || $user->isBendahara()
            || $user->isKeamanan()
            || $user->isPetugasAsrama()
            || $user->isDapur()
            || $user->isUks()
            || $user->isEditorWeb()
            || $user->isPengasuh()
        ) {
            return false;
        }
        return $user->isSuperAdmin() || $user->isUnitAdmin() || $user->isKepala();
    }

    /**
     * Resolusi cakupan unit pengguna (null = Super Admin akses seluruh unit).
     */
    public static function resolveUserUnitScope(User $user): ?int
    {
        if ($user->isSuperAdmin()) {
            return null;
        }
        $mapped = $user->getMappedUnitId();
        if ($mapped === null || (int)$mapped <= 0) {
            throw new ForbiddenHttpException('Akun Anda belum terpetakan ke unit pendidikan yang valid.');
        }
        return (int)$mapped;
    }

    /**
     * Normalisasi penulisan tahun ajaran (mis. "2026 /2027" -> "2026/2027").
     */
    public static function normalizeTahunAjaran(?string $raw): string
    {
        $clean = preg_replace('/\s*\/\s*/', '/', trim((string)$raw));
        return $clean !== '' ? $clean : (date('Y') . '/' . (date('Y') + 1));
    }

    /**
     * Ambil daftar unik tahun ajaran dari tabel `tahun_akademik` + `kelanjutan_pendidikan` (tanpa data dummy).
     */
    public static function getAvailableTahunAjaranList(): array
    {
        $list = [];
        $rows = TahunAkademik::find()
            ->select(['nama_tahun', 'status_aktif'])
            ->orderBy(['status_aktif' => SORT_DESC, 'id' => SORT_DESC])
            ->asArray()
            ->all();
        foreach ($rows as $r) {
            $norm = self::normalizeTahunAjaran($r['nama_tahun'] ?? '');
            if ($norm !== '') {
                $list[$norm] = $norm;
            }
        }
        if (Yii::$app->db->getTableSchema('{{%kelanjutan_pendidikan}}', true) !== null) {
            $kpYears = (new \yii\db\Query())
                ->select(['tahun_ajaran_asal'])
                ->distinct()
                ->from('{{%kelanjutan_pendidikan}}')
                ->column();
            foreach ($kpYears as $y) {
                $norm = self::normalizeTahunAjaran($y);
                if ($norm !== '') {
                    $list[$norm] = $norm;
                }
            }
        }
        if (empty($list)) {
            $fallback = date('Y') . '/' . (date('Y') + 1);
            $list[$fallback] = $fallback;
        }
        return $list;
    }

    /**
     * Tahun ajaran aktif default dari database.
     */
    public static function getDefaultTahunAjaran(): string
    {
        $ta = TahunAkademik::find()->where(['status_aktif' => 1])->orderBy(['id' => SORT_DESC])->one()
            ?: TahunAkademik::find()->orderBy(['id' => SORT_DESC])->one();
        return self::normalizeTahunAjaran($ta ? $ta->nama_tahun : null);
    }

    /**
     * Klasifikasi jenjang dari nama unit pendidikan.
     */
    public static function detectJenjangFromUnit(?UnitPendidikan $unit): string
    {
        if (!$unit) {
            return 'Pesantren';
        }
        $n = strtolower((string)$unit->nama_unit);
        if (preg_match('/paud|tk|ra\b/i', $n)) return 'PAUD / TK';
        if (preg_match('/\bmi\b|\bsd\b|ibtidaiyah/i', $n)) return 'MI / SD';
        if (preg_match('/mts|smp|tsanawiyah/i', $n)) return 'MTs / SMP';
        if (preg_match('/\bma\b|\bsma\b|\bsmk\b|aliyah/i', $n)) return 'MA / SMA';
        if (preg_match('/madin|diniyah|pondok|pesantren/i', $n)) return 'Madin';
        if (preg_match('/kuliah|universitas|stai|mahad\s+aly|pt/i', $n)) return 'Perguruan Tinggi';
        return trim((string)$unit->nama_unit);
    }

    /**
     * Deteksi apakah kelas santri saat ini termasuk tingkat akhir jenjangnya.
     */
    public static function isTingkatAkhir(?UnitPendidikan $unit, ?Kelas $kelas): bool
    {
        if (!$unit || !$kelas) {
            return false;
        }
        $jenjang = self::detectJenjangFromUnit($unit);
        $namaKelas = strtoupper(trim((string)$kelas->nama_kelas));
        $tingkat = $kelas->getTingkat();

        switch ($jenjang) {
            case 'PAUD / TK':
                return (bool)preg_match('/\b(B|B1|B2|TK\s*B|KELOMPOK\s*B)\b/i', $namaKelas);
            case 'MI / SD':
                return $tingkat === '6' || (bool)preg_match('/\b(6|VI)\b/i', $namaKelas);
            case 'MTs / SMP':
                return $tingkat === '9' || (bool)preg_match('/\b(9|IX)\b/i', $namaKelas);
            case 'MA / SMA':
                return $tingkat === '12' || (bool)preg_match('/\b(12|XII)\b/i', $namaKelas);
            case 'Madin':
                return $tingkat === '3' || (bool)preg_match('/\b(3|III|ULYA|TAMAT)\b/i', $namaKelas);
            case 'Perguruan Tinggi':
                return (bool)preg_match('/\b(SEM\s*8|SMT\s*8|TINGKAT\s*4|AKHIR|SKRIPSI)\b/i', $namaKelas);
            default:
                return false;
        }
    }

    /**
     * Ambil daftar opsi jenjang resmi yang ada pada unit-unit di yayasan.
     */
    public static function getJenjangFilterOptions(): array
    {
        $units = UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
        $out = [];
        foreach ($units as $u) {
            $j = self::detectJenjangFromUnit($u);
            $out[$j] = $j;
        }
        return $out;
    }

    /**
     * Proses kelanjutan pendidikan untuk 1 santri (transaksi atomik + anti-duplikasi).
     *
     * @param User  $actor
     * @param int   $santriId
     * @param array $input
     * @return KelanjutanPendidikan
     * @throws \InvalidArgumentException|ForbiddenHttpException
     */
    public static function prosesKelanjutan(User $actor, int $santriId, array $input): KelanjutanPendidikan
    {
        if (!self::canManage($actor)) {
            throw new ForbiddenHttpException('Anda tidak memiliki kewenangan memproses kelanjutan pendidikan.');
        }

        $santri = Santri::find()->with(['unit', 'kelas', 'kelasMadin'])->where(['id' => $santriId])->one();
        if (!$santri) {
            throw new \InvalidArgumentException('Data santri tidak ditemukan.');
        }

        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $actorUnitScope = self::resolveUserUnitScope($actor);
        $isActorMadin = ($actorUnitScope !== null && (int)$actorUnitScope === $pesantrenUnitId);
        if ($actorUnitScope !== null) {
            $allowedOrigin = ((int)$santri->unit_id === $actorUnitScope)
                || ($isActorMadin && !empty($santri->kelas_madin_id));
            if (!$allowedOrigin) {
                throw new ForbiddenHttpException('Akses ditolak: Anda hanya berwenang memproses santri dari unit pendidikan Anda.');
            }
        }

        $pilihan = trim((string)($input['pilihan'] ?? ''));
        $allowedChoices = [
            KelanjutanPendidikan::STATUS_MELANJUTKAN_DALAM,
            KelanjutanPendidikan::STATUS_MELANJUTKAN_LUAR,
            KelanjutanPendidikan::STATUS_TIDAK_MELANJUTKAN_ALUMNI,
        ];
        if (!in_array($pilihan, $allowedChoices, true)) {
            throw new \InvalidArgumentException('Pilihan proses kelanjutan pendidikan tidak valid.');
        }

        $tahunAjaranAsal = self::normalizeTahunAjaran($input['tahun_ajaran_asal'] ?? self::getDefaultTahunAjaran());
        if ($tahunAjaranAsal === '') {
            throw new \InvalidArgumentException('Tahun ajaran asal wajib ditentukan.');
        }

        if ($isActorMadin && $santri->kelasMadin) {
            $unitAsal = UnitPendidikan::findOne($pesantrenUnitId) ?: $santri->unit;
            $kelasAsal = $santri->kelasMadin;
        } else {
            $unitAsal = $santri->unit;
            $kelasAsal = $santri->kelas;
        }
        $jenjangAsal = self::detectJenjangFromUnit($unitAsal);
        $taAsal = ($kelasAsal && $kelasAsal->tahun_akademik_id)
            ? TahunAkademik::findOne((int)$kelasAsal->tahun_akademik_id)
            : TahunAkademik::find()->where(['unit_id' => $unitAsal ? $unitAsal->id : $santri->unit_id, 'status_aktif' => 1])->orderBy(['id' => SORT_DESC])->one();

        return Yii::$app->db->transaction(function () use (
            $actor, $actorUnitScope, $santri, $pilihan, $input,
            $tahunAjaranAsal, $unitAsal, $kelasAsal, $jenjangAsal, $taAsal
        ) {
            // Proteksi anti-proses ganda di DALAM transaksi agar bebas race condition
            $existing = KelanjutanPendidikan::find()
                ->where(['santri_id' => (int)$santri->id, 'tahun_ajaran_asal' => $tahunAjaranAsal])
                ->one();

            if ($existing && $existing->status_kelanjutan !== KelanjutanPendidikan::STATUS_BELUM_DIPROSES) {
                throw new \InvalidArgumentException(
                    "Santri {$santri->nama_lengkap} sudah memiliki proses kelanjutan pada tahun ajaran {$tahunAjaranAsal} "
                    . "dengan status '{$existing->getStatusLabel()}'. Proses ganda dicegah."
                );
            }

            $kp = $existing ?: new KelanjutanPendidikan();
            $kp->santri_id              = (int)$santri->id;
            $kp->unit_asal_id           = $unitAsal ? (int)$unitAsal->id : ($santri->unit_id ? (int)$santri->unit_id : null);
            $kp->kelas_asal_id          = $kelasAsal ? (int)$kelasAsal->id : ($santri->kelas_id ? (int)$santri->kelas_id : null);
            $kp->jenjang_asal           = $jenjangAsal;
            $kp->nama_kelas_asal        = $kelasAsal ? (string)$kelasAsal->nama_kelas : null;
            $kp->tahun_akademik_asal_id = $taAsal ? (int)$taAsal->id : null;
            $kp->tahun_ajaran_asal      = $tahunAjaranAsal;
            $kp->diproses_oleh          = (int)$actor->id;
            $kp->diproses_pada          = time();

            if ($pilihan === KelanjutanPendidikan::STATUS_MELANJUTKAN_DALAM) {
                $unitTujuanId = (int)($input['unit_tujuan_id'] ?? 0);
                $unitTujuan = UnitPendidikan::findOne($unitTujuanId);
                if (!$unitTujuan) {
                    throw new \InvalidArgumentException('Unit pendidikan tujuan wajib dipilih.');
                }
                if ($santri->unit_id && (int)$santri->unit_id === (int)$unitTujuan->id) {
                    throw new \InvalidArgumentException('Unit tujuan harus berbeda dengan unit pendidikan asal (untuk naik kelas dalam unit yang sama gunakan Kenaikan Kelas).');
                }

                // Cek duplikasi enrollment aktif di unit tujuan
                $sudahAktifDiTujuan = SantriRiwayatPendidikan::find()
                    ->where([
                        'santri_id' => (int)$santri->id,
                        'unit_id'   => (int)$unitTujuan->id,
                        'status'    => SantriRiwayatPendidikan::STATUS_AKTIF,
                    ])
                    ->exists();
                if ($sudahAktifDiTujuan) {
                    throw new \InvalidArgumentException("Santri {$santri->nama_lengkap} sudah memiliki enrollment aktif di unit {$unitTujuan->nama_unit}.");
                }

                $taTujuanId = !empty($input['tahun_akademik_tujuan_id']) ? (int)$input['tahun_akademik_tujuan_id'] : null;
                $taTujuan = $taTujuanId ? TahunAkademik::findOne($taTujuanId) : null;
                $tahunAjaranTujuan = !empty($input['tahun_ajaran_tujuan'])
                    ? self::normalizeTahunAjaran((string)$input['tahun_ajaran_tujuan'])
                    : ($taTujuan ? self::normalizeTahunAjaran($taTujuan->nama_tahun) : $tahunAjaranAsal);

                $kelasTujuanId = !empty($input['kelas_tujuan_id']) ? (int)$input['kelas_tujuan_id'] : null;
                $kelasTujuan = null;
                if ($kelasTujuanId) {
                    $kelasTujuan = Kelas::findOne($kelasTujuanId);
                    if (!$kelasTujuan || (int)$kelasTujuan->unit_id !== (int)$unitTujuan->id) {
                        throw new \InvalidArgumentException("Kelas tujuan tidak sesuai dengan unit {$unitTujuan->nama_unit}.");
                    }
                }

                $butuhKonfirmasi = !empty($input['butuh_verifikasi']);
                // HIGH-06: Unit-scoped actors MUST NEVER unilaterally finalize a cross-unit transfer
                if ($actorUnitScope !== null && (int)$unitTujuan->id !== $actorUnitScope) {
                    $butuhKonfirmasi = true;
                }
                if (!$butuhKonfirmasi && !$kelasTujuan) {
                    throw new \InvalidArgumentException('Kelas tujuan wajib dipilih jika kelanjutan langsung diaktifkan.');
                }

                $jenjangTujuan = trim((string)($input['jenjang_tujuan'] ?? ''));
                if ($jenjangTujuan === '') {
                    $jenjangTujuan = self::detectJenjangFromUnit($unitTujuan) . ($kelasTujuan ? ' - ' . $kelasTujuan->nama_kelas : '');
                }

                $kp->unit_tujuan_id           = (int)$unitTujuan->id;
                $kp->tahun_akademik_tujuan_id = $taTujuan ? (int)$taTujuan->id : null;
                $kp->tahun_ajaran_tujuan      = $tahunAjaranTujuan;
                $kp->jenjang_tujuan           = mb_substr($jenjangTujuan, 0, 50);
                $kp->kelas_tujuan_id          = $kelasTujuan ? (int)$kelasTujuan->id : null;
                $kp->alasan_keterangan        = trim((string)($input['alasan_keterangan'] ?? '')) ?: null;

                // Integrasi PPDB Internal (opsional / saat butuh verifikasi unit tujuan — TANPA membuat santri baru)
                $pesantrenUnitIdTmp = User::resolvePesantrenUnitId();
                $tahunMasukTujuan = ((int)$unitTujuan->id !== $pesantrenUnitIdTmp)
                    ? Santri::extractStartYear($tahunAjaranTujuan, (int)date('Y'))
                    : null;
                $catatPpdb = $butuhKonfirmasi || !empty($input['integrasi_ppdb']);
                if ($catatPpdb) {
                    $ppdb = self::upsertInternalPpdbRecord(
                        $santri,
                        $unitAsal,
                        $unitTujuan,
                        $butuhKonfirmasi ? 'Menunggu Konfirmasi' : 'Diterima',
                        $actor,
                        $tahunMasukTujuan
                    );
                    $kp->ppdb_id = (int)$ppdb->id;
                }

                if ($butuhKonfirmasi) {
                    $kp->status_kelanjutan = KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI;
                    $kp->appendActivityLog(
                        $actor,
                        'Ajukan Kelanjutan (Menunggu Konfirmasi)',
                        "Diajukan melanjutkan dari " . ($unitAsal ? $unitAsal->nama_unit : '-') . " ke {$unitTujuan->nama_unit} (TA {$tahunAjaranTujuan}); menunggu konfirmasi unit tujuan."
                    );
                    if (!$kp->save()) {
                        throw new \RuntimeException('Gagal menyimpan kelanjutan: ' . implode('; ', $kp->getFirstErrors()));
                    }
                } else {
                    $kp->status_kelanjutan = KelanjutanPendidikan::STATUS_MELANJUTKAN_DALAM;
                    $kp->appendActivityLog(
                        $actor,
                        'Melanjutkan Dalam Yayasan',
                        "Berhasil melanjutkan dari " . ($unitAsal ? $unitAsal->nama_unit : '-')
                        . ($kelasAsal ? " ({$kelasAsal->nama_kelas})" : '')
                        . " ke {$unitTujuan->nama_unit} ({$kelasTujuan->nama_kelas}) pada TA {$tahunAjaranTujuan} dengan identitas santri tunggal (#{$santri->id})."
                    );
                    if (!$kp->save()) {
                        throw new \RuntimeException('Gagal menyimpan kelanjutan: ' . implode('; ', $kp->getFirstErrors()));
                    }

                    self::finalizeInternalTransfer($actor, $santri, $kp, $unitAsal, $kelasAsal, $unitTujuan, $kelasTujuan, $taAsal, $taTujuan);
                }
            } elseif ($pilihan === KelanjutanPendidikan::STATUS_MELANJUTKAN_LUAR) {
                $sekolahLuar = trim((string)($input['sekolah_tujuan_luar'] ?? ''));
                $ket = trim((string)($input['alasan_keterangan'] ?? ''));

                $kp->status_kelanjutan   = KelanjutanPendidikan::STATUS_MELANJUTKAN_LUAR;
                $kp->sekolah_tujuan_luar = $sekolahLuar !== '' ? mb_substr($sekolahLuar, 0, 150) : null;
                $kp->alasan_keterangan   = $ket !== '' ? $ket : null;
                $kp->appendActivityLog(
                    $actor,
                    'Melanjutkan Ke Luar Yayasan',
                    "Santri lulus dari " . ($unitAsal ? $unitAsal->nama_unit : '-')
                    . " dan melanjutkan ke luar yayasan" . ($sekolahLuar !== '' ? " ({$sekolahLuar})" : '') . "."
                );
                if (!$kp->save()) {
                    throw new \RuntimeException('Gagal menyimpan kelanjutan luar yayasan: ' . implode('; ', $kp->getFirstErrors()));
                }

                self::archiveOriginEducation($actor, $santri, $unitAsal, $kelasAsal, $taAsal, $tahunAjaranAsal, SantriRiwayatPendidikan::STATUS_PINDAH_LUAR, trim("Lanjut ke luar yayasan: {$sekolahLuar}. {$ket}"));
                self::markSantriAsGraduatedAlumni($santri, $kelasAsal, KelanjutanPendidikan::STATUS_MELANJUTKAN_LUAR);
            } else {
                // TIDAK MELANJUTKAN / ALUMNI
                $alasan = trim((string)($input['alasan_keterangan'] ?? ''));

                $kp->status_kelanjutan = KelanjutanPendidikan::STATUS_TIDAK_MELANJUTKAN_ALUMNI;
                $kp->alasan_keterangan = $alasan !== '' ? $alasan : null;
                $kp->appendActivityLog(
                    $actor,
                    'Tidak Melanjutkan / Alumni',
                    "Santri lulus dari " . ($unitAsal ? $unitAsal->nama_unit : '-') . " dan dicatat sebagai Alumni / tidak melanjutkan." . ($alasan !== '' ? " Alasan: {$alasan}" : '')
                );
                if (!$kp->save()) {
                    throw new \RuntimeException('Gagal menyimpan status alumni: ' . implode('; ', $kp->getFirstErrors()));
                }

                self::archiveOriginEducation($actor, $santri, $unitAsal, $kelasAsal, $taAsal, $tahunAjaranAsal, SantriRiwayatPendidikan::STATUS_ALUMNI, $alasan ?: 'Lulus / Alumni (tidak melanjutkan dalam yayasan)');
                self::markSantriAsGraduatedAlumni($santri, $kelasAsal, KelanjutanPendidikan::STATUS_TIDAK_MELANJUTKAN_ALUMNI);
            }

            return $kp;
        });
    }

    /**
     * Konfirmasi dan aktifkan proses kelanjutan yang berstatus 'menunggu_konfirmasi'
     * (oleh Super Admin atau Admin Unit Tujuan).
     */
    public static function konfirmasiKelanjutan(User $actor, int $kelanjutanId, array $input): KelanjutanPendidikan
    {
        if (!self::canManage($actor)) {
            throw new ForbiddenHttpException('Anda tidak memiliki kewenangan mengonfirmasi kelanjutan pendidikan.');
        }

        $actorUnitScope = self::resolveUserUnitScope($actor);

        return Yii::$app->db->transaction(function () use ($actor, $actorUnitScope, $kelanjutanId, $input) {
            // Baca ulang status di DALAM transaksi untuk mencegah konfirmasi ganda / race condition
            $kp = KelanjutanPendidikan::find()->with(['santri', 'unitAsal', 'kelasAsal', 'unitTujuan'])->where(['id' => $kelanjutanId])->one();
            if (!$kp) {
                throw new \InvalidArgumentException('Catatan kelanjutan pendidikan tidak ditemukan.');
            }
            if ($kp->status_kelanjutan !== KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI) {
                throw new \InvalidArgumentException("Catatan kelanjutan ini sudah berstatus '{$kp->getStatusLabel()}' dan tidak dapat dikonfirmasi ulang.");
            }

            if ($actorUnitScope !== null && (int)$kp->unit_tujuan_id !== $actorUnitScope) {
                throw new ForbiddenHttpException('Akses ditolak: Hanya Super Admin atau Admin Unit Tujuan yang dapat mengonfirmasi pendaftaran kelanjutan ini.');
            }

            $santri = $kp->santri;
            $unitTujuan = $kp->unitTujuan;
            if (!$santri || !$unitTujuan) {
                throw new \InvalidArgumentException('Data santri atau unit tujuan tidak valid.');
            }

            $kelasTujuanId = !empty($input['kelas_tujuan_id']) ? (int)$input['kelas_tujuan_id'] : (int)$kp->kelas_tujuan_id;
            $kelasTujuan = Kelas::findOne($kelasTujuanId);
            if (!$kelasTujuan || (int)$kelasTujuan->unit_id !== (int)$unitTujuan->id) {
                throw new \InvalidArgumentException("Kelas tujuan di unit {$unitTujuan->nama_unit} wajib dipilih saat konfirmasi.");
            }

            $taTujuanId = !empty($input['tahun_akademik_tujuan_id']) ? (int)$input['tahun_akademik_tujuan_id'] : $kp->tahun_akademik_tujuan_id;
            $taTujuan = $taTujuanId ? TahunAkademik::findOne((int)$taTujuanId) : null;

            // Cek ulang duplikasi enrollment aktif di unit tujuan
            $dup = SantriRiwayatPendidikan::find()
                ->where([
                    'santri_id' => (int)$santri->id,
                    'unit_id'   => (int)$unitTujuan->id,
                    'status'    => SantriRiwayatPendidikan::STATUS_AKTIF,
                ])
                ->exists();
            if ($dup) {
                throw new \InvalidArgumentException("Santri {$santri->nama_lengkap} sudah memiliki enrollment aktif di {$unitTujuan->nama_unit}.");
            }

            $kp->kelas_tujuan_id          = (int)$kelasTujuan->id;
            $kp->tahun_akademik_tujuan_id = $taTujuan ? (int)$taTujuan->id : $kp->tahun_akademik_tujuan_id;
            $kp->jenjang_tujuan           = mb_substr(self::detectJenjangFromUnit($unitTujuan) . ' - ' . $kelasTujuan->nama_kelas, 0, 50);
            $kp->status_kelanjutan        = KelanjutanPendidikan::STATUS_MELANJUTKAN_DALAM;
            $kp->diproses_oleh            = (int)$actor->id;
            $kp->diproses_pada            = time();
            if (!empty($input['alasan_keterangan'])) {
                $kp->alasan_keterangan = trim((string)$input['alasan_keterangan']);
            }
            $kp->appendActivityLog(
                $actor,
                'Konfirmasi & Aktivasi Unit Tujuan',
                "Dikonfirmasi masuk ke {$unitTujuan->nama_unit} kelas {$kelasTujuan->nama_kelas} pada TA {$kp->tahun_ajaran_tujuan}."
            );
            if (!$kp->save()) {
                throw new \RuntimeException('Gagal menyimpan konfirmasi: ' . implode('; ', $kp->getFirstErrors()));
            }

            // Sinkronkan status PPDB internal jika tertaut (tanpa membuat santri baru)
            if ($kp->ppdb_id) {
                $ppdb = PendaftaranPpdb::findOne((int)$kp->ppdb_id);
                if ($ppdb) {
                    $ppdb->status_pendaftaran = 'Diterima';
                    $ppdb->santri_id = (int)$santri->id;
                    $pesantrenUnitIdConf = User::resolvePesantrenUnitId();
                    if ((int)$unitTujuan->id !== $pesantrenUnitIdConf) {
                        $ppdb->tahun_masuk_sekolah = Santri::extractStartYear(
                            $kp->tahun_ajaran_tujuan ?: ($taTujuan ? $taTujuan->nama_tahun : null),
                            (int)date('Y')
                        );
                    }
                    $ppdb->save(false);
                }
            }

            self::finalizeInternalTransfer(
                $actor,
                $santri,
                $kp,
                $kp->unitAsal,
                $kp->kelasAsal,
                $unitTujuan,
                $kelasTujuan,
                $kp->tahunAkademikAsal,
                $taTujuan
            );

            return $kp;
        });
    }

    /**
     * Eksekusi finalisasi perpindahan jenjang dalam yayasan pada identitas santri tunggal.
     */
    protected static function finalizeInternalTransfer(
        User $actor,
        Santri $santri,
        KelanjutanPendidikan $kp,
        ?UnitPendidikan $unitAsal,
        ?Kelas $kelasAsal,
        UnitPendidikan $unitTujuan,
        Kelas $kelasTujuan,
        ?TahunAkademik $taAsal,
        ?TahunAkademik $taTujuan
    ): void {
        // 1. Abadikan riwayat pendidikan di unit asal (TIDAK dihapus)
        self::archiveOriginEducation(
            $actor,
            $santri,
            $unitAsal,
            $kelasAsal,
            $taAsal,
            $kp->tahun_ajaran_asal,
            SantriRiwayatPendidikan::STATUS_LULUS,
            "Lulus & melanjutkan ke {$unitTujuan->nama_unit} ({$kelasTujuan->nama_kelas})"
        );

        // 2. Buat enrollment aktif baru pada unit tujuan yang terhubung ke santri_id yang SAMA
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $tahunAjaranBaru = $kp->tahun_ajaran_tujuan ?: ($taTujuan ? self::normalizeTahunAjaran($taTujuan->nama_tahun) : $kp->tahun_ajaran_asal);
        $tahunMasukBaru = ((int)$unitTujuan->id !== $pesantrenUnitId)
            ? Santri::extractStartYear($tahunAjaranBaru, (int)date('Y'))
            : null;

        $newHist = new SantriRiwayatPendidikan();
        $newHist->santri_id           = (int)$santri->id;
        $newHist->unit_id             = (int)$unitTujuan->id;
        $newHist->kelas_id            = (int)$kelasTujuan->id;
        $newHist->tahun_akademik_id   = $taTujuan ? (int)$taTujuan->id : ($kelasTujuan->tahun_akademik_id ?: null);
        $newHist->tahun_ajaran        = $tahunAjaranBaru;
        $newHist->tahun_masuk_sekolah = $tahunMasukBaru;
        $newHist->jenjang             = self::detectJenjangFromUnit($unitTujuan);
        $newHist->nama_kelas_snapshot = (string)$kelasTujuan->nama_kelas;
        $newHist->status              = SantriRiwayatPendidikan::STATUS_AKTIF;
        $newHist->sumber              = $kp->ppdb_id ? 'ppdb' : 'kelanjutan';
        $newHist->tanggal_mulai       = date('Y-m-d');
        $newHist->catatan             = "Melanjutkan dari " . ($unitAsal ? $unitAsal->nama_unit : 'Unit Sebelumnya');
        $newHist->created_by          = (int)$actor->id;
        if (!$newHist->save()) {
            throw new \RuntimeException('Gagal menyimpan enrollment baru: ' . implode('; ', $newHist->getFirstErrors()));
        }

        // 3. Perbarui penempatan aktif pada identitas santri YANG SAMA (tidak membuat santri baru!)
        //    Biarkan tanggal_masuk (masuk pondok), kelas_madin_id, kamar_id, komplek, dapur_id, nilai, presensi, tagihan, pembayaran UTUH!
        $updatedCols = ['unit_id', 'kelas_id', 'kelas_madin_id', 'tahun_masuk_sekolah', 'status_aktif', 'status_santri', 'updated_at'];
        if ((int)$unitTujuan->id === $pesantrenUnitId) {
            $santri->kelas_madin_id = (int)$kelasTujuan->id;
            if (empty($santri->tanggal_masuk)) {
                $santri->tanggal_masuk = date('Y-m-d');
                $updatedCols[] = 'tanggal_masuk';
            }
        } else {
            $santri->unit_id = (int)$unitTujuan->id;
            $santri->kelas_id = (int)$kelasTujuan->id;
            $santri->tahun_masuk_sekolah = $tahunMasukBaru;
        }
        $santri->status_aktif = 1;
        if (empty($santri->status_santri) || strcasecmp((string)$santri->status_santri, 'Alumni') === 0) {
            $santri->status_santri = 'Santri';
        }
        $santri->updated_at = time();
        $santri->save(false, $updatedCols);

        // 4. Sinkronkan keanggotaan kelas aktif `kelas_santri` (formal maupun Madin)
        if ((int)$unitTujuan->id === $pesantrenUnitId) {
            // Hapus keanggotaan rombel Madin lama sebelum mendaftarkan rombel Madin baru
            $oldMadinKelasIds = Kelas::find()->select('id')->where(['unit_id' => $pesantrenUnitId])->column();
            if (!empty($oldMadinKelasIds)) {
                KelasSantri::deleteAll(['santri_id' => (int)$santri->id, 'kelas_id' => $oldMadinKelasIds]);
            }
        } else {
            // Hapus keanggotaan rombel formal lama dari tabel rombel aktif (riwayat permanen sudah aman di santri_riwayat_pendidikan)
            $oldFormalKelasIds = Kelas::find()->select('id')->where(['!=', 'unit_id', $pesantrenUnitId])->column();
            if (!empty($oldFormalKelasIds)) {
                KelasSantri::deleteAll(['santri_id' => (int)$santri->id, 'kelas_id' => $oldFormalKelasIds]);
            }
        }
        $existsKs = KelasSantri::find()->where(['santri_id' => (int)$santri->id, 'kelas_id' => (int)$kelasTujuan->id])->exists();
        if (!$existsKs) {
            $ks = new KelasSantri();
            $ks->santri_id     = (int)$santri->id;
            $ks->kelas_id      = (int)$kelasTujuan->id;
            $ks->tanggal_masuk = date('Y-m-d');
            $ks->save(false);
        }
    }

    /**
     * Abadikan / tutup riwayat pendidikan unit asal pada `santri_riwayat_pendidikan`.
     */
    protected static function archiveOriginEducation(
        User $actor,
        Santri $santri,
        ?UnitPendidikan $unitAsal,
        ?Kelas $kelasAsal,
        ?TahunAkademik $taAsal,
        string $tahunAjaranAsal,
        string $closingStatus,
        string $catatan
    ): void {
        $existingActive = SantriRiwayatPendidikan::find()
            ->where([
                'santri_id' => (int)$santri->id,
                'unit_id'   => $unitAsal ? (int)$unitAsal->id : null,
                'status'    => SantriRiwayatPendidikan::STATUS_AKTIF,
            ])
            ->one();

        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $hist = $existingActive ?: new SantriRiwayatPendidikan();
        if ($hist->isNewRecord) {
            $hist->santri_id           = (int)$santri->id;
            $hist->unit_id             = $unitAsal ? (int)$unitAsal->id : null;
            $hist->kelas_id            = $kelasAsal ? (int)$kelasAsal->id : null;
            $hist->tahun_akademik_id   = $taAsal ? (int)$taAsal->id : null;
            $hist->tahun_ajaran        = $tahunAjaranAsal;
            $hist->jenjang             = self::detectJenjangFromUnit($unitAsal);
            $hist->nama_kelas_snapshot = $kelasAsal ? (string)$kelasAsal->nama_kelas : null;
            $hist->sumber              = 'awal';
            $hist->tanggal_mulai       = $santri->tanggal_masuk ?: null;
            $hist->created_by          = (int)$actor->id;
        }

        // Pastikan tahun_masuk_sekolah unit asal tersimpan permanen agar analitik unit asal tetap akurat
        if ($unitAsal && (int)$unitAsal->id !== $pesantrenUnitId && empty($hist->tahun_masuk_sekolah)) {
            $hist->tahun_masuk_sekolah = $santri->tahun_masuk_sekolah
                ?: ($santri->tanggal_masuk ? (int)date('Y', strtotime($santri->tanggal_masuk)) : null)
                ?: Santri::extractStartYear($tahunAjaranAsal);
        }

        $hist->status          = $closingStatus;
        $hist->tanggal_selesai = date('Y-m-d');
        $hist->catatan         = $catatan;
        if (!$hist->save()) {
            throw new \RuntimeException('Gagal mengarsipkan riwayat pendidikan asal: ' . implode('; ', $hist->getFirstErrors()));
        }
    }

    /**
     * Tandai santri sebagai lulus / alumni tanpa menghapus riwayat kelas/nilai/absensi/pembayaran.
     * - Jika pilihan = STATUS_MELANJUTKAN_LUAR dan santri masih Mukim dengan kelas_madin_id aktif
     *   (sekolah di luar yayasan tapi tetap mondok), pertahankan status_aktif = 1 dan hanya kosongkan unit_id & kelas_id formal.
     * - Jika pilihan = STATUS_TIDAK_MELANJUTKAN_ALUMNI (atau tidak mondok), nonaktifkan santri dan kosongkan kelas_id, kelas_madin_id, serta kamar_id.
     */
    protected static function markSantriAsGraduatedAlumni(
        Santri $santri,
        ?Kelas $kelasAsal,
        string $pilihan = KelanjutanPendidikan::STATUS_TIDAK_MELANJUTKAN_ALUMNI
    ): void {
        $isMukim = empty($santri->status_mukim) || strcasecmp(trim((string)$santri->status_mukim), 'Non-Mukim') !== 0;

        if (
            $pilihan === KelanjutanPendidikan::STATUS_MELANJUTKAN_LUAR
            && $isMukim
            && !empty($santri->kelas_madin_id)
        ) {
            // Tetap aktif sebagai santri pondok/Madin; hanya lepaskan sekolah formalnya
            $santri->unit_id    = null;
            $santri->kelas_id   = null;
            $santri->status_aktif = 1;
            $santri->updated_at = time();
            $santri->save(false, ['unit_id', 'kelas_id', 'status_aktif', 'updated_at']);

            if ($kelasAsal) {
                KelasSantri::deleteAll([
                    'santri_id' => (int)$santri->id,
                    'kelas_id'  => (int)$kelasAsal->id,
                ]);
            }
            return;
        }

        $oldMadinKelasId = $santri->kelas_madin_id ? (int)$santri->kelas_madin_id : null;
        $santri->status_santri  = 'Alumni';
        $santri->status_aktif   = 0;
        $santri->kelas_id       = null;
        $santri->kelas_madin_id = null;
        $santri->updated_at     = time();
        $cols = ['status_santri', 'status_aktif', 'kelas_id', 'kelas_madin_id', 'updated_at'];
        if ($santri->hasAttribute('kamar_id')) {
            $santri->kamar_id = null;
            $cols[] = 'kamar_id';
        }
        if ($santri->hasAttribute('kamar')) {
            $santri->kamar = null;
            $cols[] = 'kamar';
        }
        $santri->save(false, $cols);

        $kelasToRemove = [];
        if ($kelasAsal) {
            $kelasToRemove[] = (int)$kelasAsal->id;
        }
        if ($oldMadinKelasId) {
            $kelasToRemove[] = $oldMadinKelasId;
        }
        if (!empty($kelasToRemove)) {
            KelasSantri::deleteAll([
                'santri_id' => (int)$santri->id,
                'kelas_id'  => array_values(array_unique($kelasToRemove)),
            ]);
        }
    }

    /**
     * Integrasi PPDB Jalur Kelanjutan Internal:
     * Menghubungkan ke `santri_id` yang sudah ada (TIDAK PERNAH menggandakan santri).
     */
    protected static function upsertInternalPpdbRecord(
        Santri $santri,
        ?UnitPendidikan $unitAsal,
        UnitPendidikan $unitTujuan,
        string $statusPpdb,
        User $actor,
        ?int $tahunMasukSekolah = null
    ): PendaftaranPpdb {
        $existing = PendaftaranPpdb::find()
            ->where([
                'santri_id'       => (int)$santri->id,
                'pilihan_unit_id' => (int)$unitTujuan->id,
                'jalur_pendaftaran' => 'Kelanjutan Internal',
            ])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if ($existing) {
            $existing->status_pendaftaran = $statusPpdb;
            if ($tahunMasukSekolah !== null) {
                $existing->tahun_masuk_sekolah = $tahunMasukSekolah;
            }
            $existing->save(false);
            return $existing;
        }

        $ppdb = new PendaftaranPpdb();
        $ppdb->no_pendaftaran     = 'KLJ-' . date('Ymd') . '-' . str_pad((string)$santri->id, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(bin2hex(random_bytes(2)));
        $ppdb->tanggal_daftar     = date('Y-m-d');
        $ppdb->jalur_pendaftaran  = 'Kelanjutan Internal';
        $ppdb->pilihan_unit_id    = (int)$unitTujuan->id;
        $ppdb->tahun_masuk_sekolah = $tahunMasukSekolah;
        $ppdb->santri_id          = (int)$santri->id;
        $ppdb->nama_lengkap       = (string)$santri->nama_lengkap;
        $ppdb->nisn               = $santri->nisn ?: null;
        $ppdb->jenis_kelamin      = (string)($santri->jenis_kelamin ?: 'L');
        $ppdb->tempat_lahir       = (string)($santri->tempat_lahir ?: '-');
        $ppdb->tanggal_lahir      = (string)($santri->tanggal_lahir ?: date('Y-m-d'));
        $ppdb->desa_kelurahan     = (string)($santri->desa_kelurahan ?: '-');
        $ppdb->kecamatan          = (string)($santri->kecamatan ?: '-');
        $ppdb->kota_kabupaten     = (string)($santri->kota_kabupaten ?: '-');
        $ppdb->provinsi           = (string)($santri->provinsi ?: '-');
        $ppdb->alamat_lengkap     = (string)($santri->alamat_lengkap ?: '-');
        $ppdb->asal_sekolah       = $unitAsal ? (string)$unitAsal->nama_unit : 'Internal Yayasan';
        $ppdb->no_hp_ortu         = (string)($santri->no_telepon_wali ?: '-');
        $ppdb->nama_ayah          = $santri->nama_ayah ?: null;
        $ppdb->nama_ibu           = $santri->nama_ibu ?: null;
        $ppdb->jenis_pendaftaran  = ($santri->status_mukim === 'Non-Mukim') ? 'Laju' : 'Mukim';
        $ppdb->status_pendaftaran = $statusPpdb;
        $ppdb->catatan_panitia    = 'Jalur Kelanjutan Pendidikan Internal Yayasan (ID Santri #' . $santri->id . ', tanpa duplikasi identitas).';
        $ppdb->created_by         = (string)$actor->username;
        $ppdb->created_at         = date('Y-m-d H:i:s');
        $ppdb->save(false);

        return $ppdb;
    }
}
