<?php

namespace common\components;

use Yii;
use common\models\AbsensiGerbang;
use common\models\Dapur;
use common\models\Pengampu;
use common\models\PeriodeLibur;
use common\models\Presensi;
use common\models\Santri;
use common\models\SantriHaid;
use common\models\SantriPulang;
use common\models\SantriSakit;
use common\models\SesiAbsensi;
use common\models\AbsenMengajar;
use common\models\User;

/**
 * PortalAbsensiService
 *
 * Layanan terpadu untuk:
 * 1. Mengelola jadwal otomatis Absensi Makan (Pagi, Siang, Sore) dan Jamaah (5 Sholat Wajib)
 *    yang tersimpan di tabel `app_setting` dan bisa disesuaikan sewaktu-waktu.
 * 2. Sinkronisasi otomatis sesi ke tabel `sesi_absensi` (terintegrasi penuh dengan rekap & monitoring).
 * 3. Resolusi cerdas scan barcode/NIS santri untuk 4 pilar:
 *    - sekolah (KBM Formal, aktif setelah guru klik Mulai Kelas)
 *    - madin   (Ngaji Madin, aktif setelah guru klik Mulai Kelas)
 *    - makan   (Otomatis sesuai jadwal + validasi ketat Dapur santri)
 *    - jamaah  (Otomatis sesuai jadwal 5 waktu + validasi ketat Komplek santri)
 *    - auto    (Deteksi pintar lintas 4 pilar)
 */
class PortalAbsensiService
{
    const SETTING_KEY_JADWAL = 'portal_absensi_jadwal_rutin';

    /**
     * Default jadwal Makan (3x) dan Jamaah (5 sholat wajib)
     *
     * @return array
     */
    public static function getDefaultJadwal(): array
    {
        return [
            'makan' => [
                'makan_pagi'  => ['label' => 'Makan Pagi',  'mulai' => '06:00', 'selesai' => '07:30', 'aktif' => 1],
                'makan_siang' => ['label' => 'Makan Siang', 'mulai' => '12:30', 'selesai' => '14:00', 'aktif' => 1],
                'makan_sore'  => ['label' => 'Makan Sore',  'mulai' => '17:00', 'selesai' => '18:30', 'aktif' => 1],
            ],
            'jamaah' => [
                'sholat_subuh'   => ['label' => 'Jamaah Sholat Subuh',   'mulai' => '04:15', 'selesai' => '05:30', 'aktif' => 1],
                'sholat_dzuhur'  => ['label' => 'Jamaah Sholat Dzuhur',  'mulai' => '11:45', 'selesai' => '13:00', 'aktif' => 1],
                'sholat_ashar'   => ['label' => 'Jamaah Sholat Ashar',   'mulai' => '15:00', 'selesai' => '16:15', 'aktif' => 1],
                'sholat_maghrib' => ['label' => 'Jamaah Sholat Maghrib', 'mulai' => '17:45', 'selesai' => '19:00', 'aktif' => 1],
                'sholat_isya'    => ['label' => 'Jamaah Sholat Isya',    'mulai' => '19:00', 'selesai' => '20:30', 'aktif' => 1],
            ],
        ];
    }

    /**
     * Ambil konfigurasi jadwal Makan & Jamaah dari app_setting (fallback ke default)
     *
     * @return array
     */
    public static function getJadwalConfig(): array
    {
        $defaults = self::getDefaultJadwal();
        try {
            $raw = (new \yii\db\Query())
                ->select('setting_value')
                ->from('{{%app_setting}}')
                ->where(['setting_key' => self::SETTING_KEY_JADWAL])
                ->scalar();
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    foreach (['makan', 'jamaah'] as $group) {
                        if (!empty($decoded[$group]) && is_array($decoded[$group])) {
                            foreach ($defaults[$group] as $key => $defSlot) {
                                if (isset($decoded[$group][$key]) && is_array($decoded[$group][$key])) {
                                    $slot = $decoded[$group][$key];
                                    if (!empty($slot['mulai']) && preg_match('/^\d{2}:\d{2}$/', $slot['mulai'])) {
                                        $defaults[$group][$key]['mulai'] = $slot['mulai'];
                                    }
                                    if (!empty($slot['selesai']) && preg_match('/^\d{2}:\d{2}$/', $slot['selesai'])) {
                                        $defaults[$group][$key]['selesai'] = $slot['selesai'];
                                    }
                                    if (isset($slot['aktif'])) {
                                        $defaults[$group][$key]['aktif'] = (int)$slot['aktif'] ? 1 : 0;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Yii::warning('Gagal membaca jadwal portal absensi: ' . $e->getMessage(), __METHOD__);
        }

        return $defaults;
    }

    /**
     * Simpan konfigurasi jadwal Makan & Jamaah ke tabel app_setting dan sinkronkan ke sesi_absensi
     *
     * @param array $input
     * @return array
     */
    public static function saveJadwalConfig(array $input): array
    {
        $config = self::getJadwalConfig();
        foreach (['makan', 'jamaah'] as $group) {
            if (!isset($input[$group]) || !is_array($input[$group])) {
                continue;
            }
            foreach ($config[$group] as $key => $slot) {
                if (!isset($input[$group][$key]) || !is_array($input[$group][$key])) {
                    continue;
                }
                $mulai = trim((string)($input[$group][$key]['mulai'] ?? $slot['mulai']));
                $selesai = trim((string)($input[$group][$key]['selesai'] ?? $slot['selesai']));
                if (preg_match('/^\d{2}:\d{2}$/', $mulai)) {
                    $config[$group][$key]['mulai'] = $mulai;
                }
                if (preg_match('/^\d{2}:\d{2}$/', $selesai)) {
                    $config[$group][$key]['selesai'] = $selesai;
                }
                $config[$group][$key]['aktif'] = !empty($input[$group][$key]['aktif']) ? 1 : 0;
            }
        }

        $json = json_encode($config, JSON_UNESCAPED_UNICODE);
        Yii::$app->db->createCommand(
            'INSERT INTO {{%app_setting}} (setting_key, setting_value, updated_at)
             VALUES (:k, :v, :t)
             ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = EXCLUDED.updated_at',
            [':k' => self::SETTING_KEY_JADWAL, ':v' => $json, ':t' => time()]
        )->execute();

        // Langsung sinkronkan ke tabel sesi_absensi (bypass throttle karena jadwal baru saja diubah)
        self::syncSesiOtomatis(true);

        return $config;
    }

    /**
     * Cek apakah jam sekarang berada dalam rentang [mulai, selesai] (mendukung lintas tengah malam)
     */
    public static function isTimeInRange(string $nowTime, string $mulai, string $selesai): bool
    {
        $now = strlen($nowTime) === 5 ? $nowTime . ':00' : $nowTime;
        $start = strlen($mulai) === 5 ? $mulai . ':00' : $mulai;
        $end = strlen($selesai) === 5 ? $selesai . ':00' : $selesai;

        if ($end < $start) {
            return ($now >= $start || $now <= $end);
        }
        return ($now >= $start && $now <= $end);
    }

    /**
     * Mengembalikan slot Makan / Jamaah yang sedang aktif pada jam sekarang
     *
     * @param string $group 'makan' | 'jamaah'
     * @param string|null $nowTime
     * @return array|null ['key' => ..., 'label' => ..., 'mulai' => ..., 'selesai' => ...]
     */
    public static function getActiveSlot(string $group, ?string $nowTime = null): ?array
    {
        date_default_timezone_set('Asia/Jakarta');
        $now = $nowTime ?: date('H:i:s');
        $config = self::getJadwalConfig();
        if (empty($config[$group])) {
            return null;
        }
        foreach ($config[$group] as $key => $slot) {
            if (empty($slot['aktif'])) {
                continue;
            }
            if (self::isTimeInRange($now, $slot['mulai'], $slot['selesai'])) {
                return array_merge(['key' => $key], $slot);
            }
        }
        return null;
    }

    /**
     * Sinkronisasi otomatis sesi Makan (per Dapur) dan Jamaah (per Komplek) ke tabel `sesi_absensi`.
     * Otomatis membuka sesi jika sudah masuk waktunya dan menutup jika di luar waktunya / sedang libur pondok.
     * Di-throttle 60 detik via Yii::$app->cache agar tidak membebani DB di setiap scan.
     */
    public static function syncSesiOtomatis(bool $force = false): void
    {
        date_default_timezone_set('Asia/Jakarta');

        $cache = Yii::$app->has('cache') ? Yii::$app->cache : null;
        $dsnKey = Yii::$app->has('db') ? md5((string)Yii::$app->db->dsn) : 'default';
        $cacheKey = 'portal_absensi_sync_sesi_v1_' . $dsnKey;
        if (!$force && $cache && $cache->get($cacheKey) !== false) {
            return;
        }
        if ($cache) {
            $cache->set($cacheKey, time(), 60);
        }

        $nowTime = date('H:i:s');
        $today = date('Y-m-d');
        $config = self::getJadwalConfig();
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        $isLiburPondok = PeriodeLibur::getLiburAktif($today, PeriodeLibur::KATEGORI_MADIN_PONDOK, $pesantrenUnitId) !== null;

        // 1. Sinkronisasi Sesi Makan (3x sehari x setiap Dapur aktif)
        $dapurs = Dapur::find()->where(['status_aktif' => Dapur::STATUS_AKTIF])->orderBy(['id' => SORT_ASC])->all();
        foreach ($config['makan'] as $slot) {
            $waktuMulai = $slot['mulai'] . ':00';
            $waktuSelesai = $slot['selesai'] . ':00';
            $shouldBeActive = (!$isLiburPondok && !empty($slot['aktif']) && self::isTimeInRange($nowTime, $waktuMulai, $waktuSelesai)) ? 1 : 0;

            foreach ($dapurs as $dapur) {
                $namaSesi = $slot['label'] . ' - ' . $dapur->nama_dapur;
                $sesi = SesiAbsensi::find()
                    ->where(['kategori' => 'Makan', 'dapur_id' => $dapur->id, 'nama_sesi' => $namaSesi])
                    ->andWhere(['is', 'tanggal', null])
                    ->one();

                if (!$sesi) {
                    $sesi = new SesiAbsensi();
                    $sesi->unit_id = $pesantrenUnitId;
                    $sesi->kategori = 'Makan';
                    $sesi->dapur_id = $dapur->id;
                    $sesi->komplek_target = $dapur->nama_dapur;
                    $sesi->nama_sesi = $namaSesi;
                    $sesi->tanggal = null;
                    $sesi->hari_rutinan = 'Setiap Hari';
                    $sesi->waktu_mulai = $waktuMulai;
                    $sesi->waktu_selesai = $waktuSelesai;
                    $sesi->status_aktif = $shouldBeActive;
                    $sesi->save(false);
                } else {
                    $changed = false;
                    if ($sesi->waktu_mulai !== $waktuMulai) {
                        $sesi->waktu_mulai = $waktuMulai;
                        $changed = true;
                    }
                    if ($sesi->waktu_selesai !== $waktuSelesai) {
                        $sesi->waktu_selesai = $waktuSelesai;
                        $changed = true;
                    }
                    if ($sesi->komplek_target !== $dapur->nama_dapur) {
                        $sesi->komplek_target = $dapur->nama_dapur;
                        $changed = true;
                    }
                    if ((int)$sesi->status_aktif !== $shouldBeActive) {
                        $sesi->status_aktif = $shouldBeActive;
                        $changed = true;
                    }
                    if ($changed) {
                        $sesi->save(false);
                    }
                }
            }
        }

        // 2. Sinkronisasi Sesi Jamaah (5 sholat wajib x setiap Komplek resmi)
        $kompleks = array_keys(Santri::getKomplekOptions());
        foreach ($config['jamaah'] as $slot) {
            $waktuMulai = $slot['mulai'] . ':00';
            $waktuSelesai = $slot['selesai'] . ':00';
            $shouldBeActive = (!$isLiburPondok && !empty($slot['aktif']) && self::isTimeInRange($nowTime, $waktuMulai, $waktuSelesai)) ? 1 : 0;

            foreach ($kompleks as $komplek) {
                $namaSesi = $slot['label'] . ' - Komplek ' . $komplek;
                $sesi = SesiAbsensi::find()
                    ->where(['kategori' => 'Jamaah', 'komplek_target' => $komplek, 'nama_sesi' => $namaSesi])
                    ->andWhere(['is', 'tanggal', null])
                    ->one();

                if (!$sesi) {
                    $sesi = new SesiAbsensi();
                    $sesi->unit_id = $pesantrenUnitId;
                    $sesi->kategori = 'Jamaah';
                    $sesi->komplek_target = $komplek;
                    $sesi->nama_sesi = $namaSesi;
                    $sesi->tanggal = null;
                    $sesi->hari_rutinan = 'Setiap Hari';
                    $sesi->waktu_mulai = $waktuMulai;
                    $sesi->waktu_selesai = $waktuSelesai;
                    $sesi->status_aktif = $shouldBeActive;
                    $sesi->save(false);
                } else {
                    $changed = false;
                    if ($sesi->waktu_mulai !== $waktuMulai) {
                        $sesi->waktu_mulai = $waktuMulai;
                        $changed = true;
                    }
                    if ($sesi->waktu_selesai !== $waktuSelesai) {
                        $sesi->waktu_selesai = $waktuSelesai;
                        $changed = true;
                    }
                    if ((int)$sesi->status_aktif !== $shouldBeActive) {
                        $sesi->status_aktif = $shouldBeActive;
                        $changed = true;
                    }
                    if ($changed) {
                        $sesi->save(false);
                    }
                }
            }
        }
    }

    /**
     * Ambil daftar sesi KBM aktif saat ini yang sudah dimulai guru di Portal Guru
     *
     * @param string $tipe 'sekolah' | 'madin'
     * @return SesiAbsensi[]
     */
    public static function getActiveKbmSessions(string $tipe): array
    {
        date_default_timezone_set('Asia/Jakarta');
        $today = date('Y-m-d');
        $kategori = ($tipe === 'madin') ? 'Pesantren' : 'Akademik';

        $sessions = SesiAbsensi::find()
            ->with(['pengampu.mataPelajaran', 'pengampu.kelas', 'pengampu.guru', 'unit'])
            ->where(['status_aktif' => 1, 'kategori' => $kategori])
            ->andWhere(['is not', 'pengampu_id', null])
            ->andWhere(['or', ['tanggal' => $today], ['is', 'tanggal', null]])
            ->orderBy(['updated_at' => SORT_DESC])
            ->all();

        $valid = [];
        foreach ($sessions as $s) {
            if (!$s->pengampu) {
                continue;
            }
            // Pastikan guru memang sudah memulai kelas hari ini (tercatat di absen_mengajar hari ini)
            $guruMulaiHariIni = AbsenMengajar::find()
                ->where([
                    'jadwal_id' => $s->pengampu_id,
                    'tanggal' => $today,
                    'status' => AbsenMengajar::STATUS_HADIR,
                ])
                ->exists();
            if ($guruMulaiHariIni) {
                $valid[] = $s;
            }
        }
        return $valid;
    }

    /**
     * Format data santri ringkas untuk respons JSON scanner
     */
    public static function formatSantriPayload(Santri $santri): array
    {
        $baseUrl = (Yii::$app instanceof \yii\web\Application) ? \yii\helpers\Url::base(true) : '';
        $urlFoto = !empty($santri->foto) ? $baseUrl . '/uploads/santri/' . $santri->foto : null;

        return [
            'id' => $santri->id,
            'nama' => $santri->nama_lengkap,
            'nis' => $santri->nis,
            'kode_santri' => $santri->kode_santri ?: '-',
            'unit' => $santri->unit ? $santri->unit->nama_unit : 'Hanya Mondok',
            'kelas_formal' => $santri->kelas ? $santri->kelas->nama_kelas : '-',
            'kelas_madin' => $santri->kelasMadin ? $santri->kelasMadin->nama_kelas : '-',
            'komplek' => $santri->komplek ?: '-',
            'dapur' => $santri->dapur ? $santri->dapur->nama_dapur : 'Belum Diatur',
            'status_mukim' => $santri->getIsLaju() ? 'Laju (Non-Mukim)' : 'Mukim',
            'foto' => $urlFoto,
        ];
    }

    /**
     * Cari jadwal Pengampu hari ini pada jam sekarang untuk kelas tertentu (untuk pesan informatif jika guru belum mulai kelas)
     */
    protected static function findScheduledPengampuNow(?int $kelasId, bool $isMadin): ?Pengampu
    {
        if (empty($kelasId)) {
            return null;
        }
        date_default_timezone_set('Asia/Jakarta');
        $nowTime = date('H:i:s');
        $hariMap = [1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu', 7 => 'minggu'];
        $hariIni = $hariMap[(int)date('N')] ?? 'senin';

        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $q = Pengampu::find()
            ->with(['mataPelajaran', 'guru', 'kelas'])
            ->where(['kelas_id' => $kelasId]);
        if ($isMadin) {
            $q->andWhere(['unit_id' => $pesantrenUnitId]);
        } else {
            $q->andWhere(['!=', 'unit_id', $pesantrenUnitId]);
        }

        foreach ($q->all() as $p) {
            if (!\backend\controllers\SesiAbsensiController::cekKesesuaianHari($p->hari, $hariIni)) {
                continue;
            }
            if (!empty($p->waktu_mulai) && !empty($p->waktu_selesai)) {
                $tolMulai = date('H:i:s', strtotime('-10 minutes', strtotime($p->waktu_mulai)));
                if (self::isTimeInRange($nowTime, $tolMulai, $p->waktu_selesai)) {
                    return $p;
                }
            }
        }
        return null;
    }

    /**
     * Validasi dan resolusi timestamp scan (mendukung antrean offline di hari yang sama).
     *
     * @param string|null $scannedAt Format Y-m-d H:i:s
     * @param string $today          Tanggal hari ini Y-m-d
     * @return string                Timestamp valid Y-m-d H:i:s
     */
    protected static function resolveEffectiveScanAt(?string $scannedAt, string $today): string
    {
        $nowStr = date('Y-m-d H:i:s');
        if ($scannedAt === null || trim($scannedAt) === '') {
            return $nowStr;
        }
        $clean = trim($scannedAt);
        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $clean);
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $clean) {
            return $nowStr;
        }
        if ($dt->format('Y-m-d') !== $today) {
            return $nowStr;
        }
        // Jangan izinkan timestamp jauh di masa depan (toleransi 2 menit)
        if ($dt->getTimestamp() > (time() + 120)) {
            return $nowStr;
        }
        return $clean;
    }

    /**
     * Proses scan santri pada Portal Absensi Terpadu
     *
     * @param string $barcode      Barcode atau NIS santri
     * @param string $mode         'auto' | 'sekolah' | 'madin' | 'makan' | 'jamaah' | 'gerbang_masuk' | 'gerbang_pulang'
     * @param int|null $dapurId    ID Dapur lokasi terminal scanner (wajib untuk mode 'makan')
     * @param string|null $komplek Komplek lokasi terminal scanner (wajib untuk mode 'jamaah')
     * @param string|null $scannedAt Timestamp opsional (Y-m-d H:i:s) untuk scan antrean offline di hari yang sama
     * @return array
     */
    public static function prosesScan(string $barcode, string $mode = 'auto', ?int $dapurId = null, ?string $komplek = null, ?string $scannedAt = null): array
    {
        date_default_timezone_set('Asia/Jakarta');
        $barcode = trim($barcode);
        $mode = strtolower(trim($mode));
        if (!in_array($mode, ['auto', 'sekolah', 'madin', 'makan', 'jamaah', 'gerbang_masuk', 'gerbang_pulang'], true)) {
            $mode = 'auto';
        }

        if ($barcode === '') {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Input Kosong',
                'message' => 'Silakan scan kartu barcode/QR atau ketik NIS santri.',
            ];
        }

        // Pastikan sesi otomatis Makan & Jamaah up-to-date dengan jam sekarang
        self::syncSesiOtomatis();

        // Cari santri berdasarkan barcode atau NIS (case-insensitive)
        $santri = Santri::find()
            ->with(['unit', 'kelas', 'kelasMadin', 'dapur'])
            ->where(['or', ['barcode' => $barcode], ['nis' => $barcode]])
            ->one();

        if (!$santri) {
            $santri = Santri::find()
                ->with(['unit', 'kelas', 'kelasMadin', 'dapur'])
                ->where(['or', ['ilike', 'barcode', $barcode], ['ilike', 'nis', $barcode]])
                ->one();
        }

        if (!$santri) {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Santri Tidak Ditemukan',
                'message' => "Kartu / NIS \"{$barcode}\" tidak terdaftar dalam data induk santri.",
            ];
        }

        if ((int)$santri->status_aktif !== 1) {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Santri Tidak Aktif',
                'message' => "Santri {$santri->nama_lengkap} berstatus Non-Aktif / Lulus.",
                'santri' => self::formatSantriPayload($santri),
            ];
        }

        $today = date('Y-m-d');
        $effectiveScanAt = self::resolveEffectiveScanAt($scannedAt, $today);
        $santriPayload = self::formatSantriPayload($santri);

        // Cek apakah santri sedang izin pulang resmi (termasuk izin pulang yang sudah Terlambat / melewati tanggal kembali rencana)
        $izinPulang = SantriPulang::find()
            ->where(['santri_id' => $santri->id])
            ->andWhere(['in', 'status', [SantriPulang::STATUS_SEDANG_PULANG, 'Terlambat']])
            ->andWhere(['<=', 'tanggal_pulang', $today])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if ($izinPulang) {
            return [
                'success' => false,
                'status_type' => 'warning',
                'status_suara' => 'warning',
                'title' => 'Santri Sedang Izin Pulang',
                'message' => "{$santri->nama_lengkap} masih tercatat berstatus {$izinPulang->status} (No. {$izinPulang->nomor_surat}). Harap lapor kembali ke Pos Kamtib terlebih dahulu.",
                'santri' => $santriPayload,
            ];
        }

        // Dispatch sesuai mode yang dipilih
        if ($mode === 'gerbang_masuk') {
            return self::handleGerbangScan($santri, $santriPayload, 'masuk', $effectiveScanAt);
        }
        if ($mode === 'gerbang_pulang') {
            return self::handleGerbangScan($santri, $santriPayload, 'pulang', $effectiveScanAt);
        }
        if ($mode === 'sekolah') {
            return self::handleKbmScan($santri, $santriPayload, false, false, $effectiveScanAt);
        }
        if ($mode === 'madin') {
            return self::handleKbmScan($santri, $santriPayload, true, false, $effectiveScanAt);
        }
        if ($mode === 'makan') {
            if (empty($dapurId)) {
                return [
                    'success' => false,
                    'status_type' => 'warning',
                    'status_suara' => 'warning',
                    'title' => 'Pilih Pos Dapur Terlebih Dahulu',
                    'message' => 'Silakan pilih lokasi Dapur pada bilah pengaturan pos di atas agar sistem dapat memvalidasi jatah makan sesuai dapur santri.',
                    'santri' => $santriPayload,
                ];
            }
            return self::handleMakanScan($santri, $santriPayload, $dapurId, $effectiveScanAt);
        }
        if ($mode === 'jamaah') {
            if (trim((string)$komplek) === '') {
                return [
                    'success' => false,
                    'status_type' => 'warning',
                    'status_suara' => 'warning',
                    'title' => 'Pilih Pos Komplek Terlebih Dahulu',
                    'message' => 'Silakan pilih lokasi Komplek (Mahmudah / Rohmatullah / Abdan) pada bilah pengaturan pos agar sistem memvalidasi jamaah sesuai komplek santri.',
                    'santri' => $santriPayload,
                ];
            }
            return self::handleJamaahScan($santri, $santriPayload, $komplek, $effectiveScanAt);
        }

        // =========================================================================
        // MODE PINTAR ('auto'): Deteksi otomatis kegiatan aktif santri saat ini!
        // Prioritas: 1. Kelas Sekolah Aktif -> 2. Ngaji Madin Aktif -> 3. Makan -> 4. Jamaah
        // =========================================================================
        $resSekolah = self::handleKbmScan($santri, $santriPayload, false, true, $effectiveScanAt);
        if ($resSekolah !== null) {
            return $resSekolah;
        }

        $resMadin = self::handleKbmScan($santri, $santriPayload, true, true, $effectiveScanAt);
        if ($resMadin !== null) {
            return $resMadin;
        }

        $activeMakan = self::getActiveSlot('makan');
        if ($activeMakan !== null) {
            if (empty($dapurId)) {
                return [
                    'success' => false,
                    'status_type' => 'warning',
                    'status_suara' => 'warning',
                    'title' => 'Pilih Pos Dapur Terlebih Dahulu',
                    'message' => "Saat ini masuk jam {$activeMakan['label']}. Silakan pilih lokasi Pos Dapur terlebih dahulu agar sistem memvalidasi dapur santri secara ketat.",
                    'santri' => $santriPayload,
                ];
            }
            return self::handleMakanScan($santri, $santriPayload, $dapurId, $effectiveScanAt);
        }

        $activeJamaah = self::getActiveSlot('jamaah');
        if ($activeJamaah !== null) {
            return self::handleJamaahScan($santri, $santriPayload, $komplek, $effectiveScanAt);
        }

        // Cek apakah sebenarnya ada jadwal mapel/madin di jam ini tapi guru belum klik "Mulai Kelas"
        $pendingInfo = self::buildNoActivityHint($santri);

        return [
            'success' => false,
            'status_type' => 'no_schedule',
            'status_suara' => 'warning',
            'title' => 'Tidak Ada Jadwal / Kegiatan Aktif',
            'message' => "{$santri->nama_lengkap} tidak memiliki jadwal atau kegiatan aktif pada jam sekarang (" . date('H:i') . " WIB)." . ($pendingInfo ? " {$pendingInfo}" : ''),
            'santri' => $santriPayload,
        ];
    }

    /**
     * Penjelasan tambahan saat santri tidak memiliki sesi aktif sekarang
     */
    protected static function buildNoActivityHint(Santri $santri): string
    {
        $pSekolah = self::findScheduledPengampuNow($santri->kelas_id ? (int)$santri->kelas_id : null, false);
        if ($pSekolah) {
            $mapel = $pSekolah->mataPelajaran ? $pSekolah->mataPelajaran->nama_mapel : 'Mapel';
            $guru = $pSekolah->guru ? $pSekolah->guru->nama_lengkap : 'Guru Pengampu';
            return "Catatan: Jadwal Sekolah {$mapel} ({$guru}) belum dimulai di Portal Guru.";
        }
        $pMadin = self::findScheduledPengampuNow($santri->kelas_madin_id ? (int)$santri->kelas_madin_id : null, true);
        if ($pMadin) {
            $mapel = $pMadin->mataPelajaran ? $pMadin->mataPelajaran->nama_mapel : 'Kitab/Ngaji';
            $guru = $pMadin->guru ? $pMadin->guru->nama_lengkap : 'Ustadz Pengampu';
            return "Catatan: Jadwal Ngaji Madin {$mapel} ({$guru}) belum dimulai di Portal Guru.";
        }
        return '';
    }

    /**
     * Deteksi keterlambatan (> 15 menit dari waktu_mulai sesi/slot).
     */
    protected static function isTerlambat(?string $waktuMulai, ?string $waktuSelesai, string $today): bool
    {
        if (empty($waktuMulai)) {
            return false;
        }
        $mulai = strlen($waktuMulai) === 5 ? $waktuMulai . ':00' : $waktuMulai;
        $startTs = strtotime($today . ' ' . $mulai);
        if ($startTs === false) {
            return false;
        }
        $nowTs = time();
        if (!empty($waktuSelesai)) {
            $selesai = strlen($waktuSelesai) === 5 ? $waktuSelesai . ':00' : $waktuSelesai;
            if ($selesai < $mulai && date('H:i:s', $nowTs) <= $selesai) {
                $startTs = strtotime('-1 day', $startTs);
            }
        }
        return ($nowTs > ($startTs + 15 * 60));
    }

    /**
     * Handle scan untuk Absensi Sekolah Formal & Ngaji Madin
     *
     * @param bool $silentIfNone Jika true (mode auto), return null saat belum ada kelas aktif
     * @return array|null
     */
    protected static function handleKbmScan(Santri $santri, array $santriPayload, bool $isMadin, bool $silentIfNone = false, ?string $effectiveScanAt = null): ?array
    {
        $today = date('Y-m-d');
        $scanAt = $effectiveScanAt ?: date('Y-m-d H:i:s');
        $kelasSantriId = $isMadin ? $santri->kelas_madin_id : $santri->kelas_id;
        $labelJenis = $isMadin ? 'Ngaji Madin' : 'Sekolah Formal';

        if (empty($kelasSantriId)) {
            if ($silentIfNone) {
                return null;
            }
            return [
                'success' => false,
                'status_type' => 'no_schedule',
                'status_suara' => 'warning',
                'title' => 'Tidak Memiliki Kelas ' . $labelJenis,
                'message' => "{$santri->nama_lengkap} belum terdaftar pada kelas {$labelJenis}, sehingga tidak memiliki jadwal kegiatan {$labelJenis} saat ini.",
                'santri' => $santriPayload,
            ];
        }

        // Cari sesi KBM aktif yang sudah dibuka oleh guru pengampu untuk kelas santri ini
        $activeSessions = self::getActiveKbmSessions($isMadin ? 'madin' : 'sekolah');
        $matchedSesi = null;
        foreach ($activeSessions as $sesi) {
            if ($sesi->pengampu && (int)$sesi->pengampu->kelas_id === (int)$kelasSantriId) {
                $matchedSesi = $sesi;
                break;
            }
        }

        if (!$matchedSesi) {
            if ($silentIfNone) {
                return null;
            }
            $scheduled = self::findScheduledPengampuNow((int)$kelasSantriId, $isMadin);
            if ($scheduled) {
                $mapel = $scheduled->mataPelajaran ? $scheduled->mataPelajaran->nama_mapel : 'Pelajaran';
                $guru = $scheduled->guru ? $scheduled->guru->nama_lengkap : 'Guru Pengampu';
                $jam = substr((string)$scheduled->waktu_mulai, 0, 5) . ' - ' . substr((string)$scheduled->waktu_selesai, 0, 5);
                return [
                    'success' => false,
                    'status_type' => 'no_schedule',
                    'status_suara' => 'warning',
                    'title' => 'Kelas Belum Dimulai oleh Guru',
                    'message' => "Jadwal {$labelJenis}: {$mapel} ({$jam} WIB) bersama {$guru} belum dinyalakan (Mulai Kelas) di Portal Guru.",
                    'santri' => $santriPayload,
                ];
            }

            return [
                'success' => false,
                'status_type' => 'no_schedule',
                'status_suara' => 'warning',
                'title' => 'Tidak Ada Jadwal ' . $labelJenis . ' Aktif',
                'message' => "{$santri->nama_lengkap} tidak memiliki jadwal atau kegiatan {$labelJenis} yang sedang aktif pada jam sekarang (" . date('H:i') . " WIB).",
                'santri' => $santriPayload,
            ];
        }

        // Cek libur untuk sesi ini
        if ($matchedSesi->isLibur($today)) {
            return [
                'success' => false,
                'status_type' => 'warning',
                'status_suara' => 'warning',
                'title' => 'Agenda Sedang Libur',
                'message' => "Kegiatan {$matchedSesi->nama_sesi} sedang dalam masa libur akademik/pondok.",
                'santri' => $santriPayload,
            ];
        }

        $mapelNama = ($matchedSesi->pengampu && $matchedSesi->pengampu->mataPelajaran)
            ? $matchedSesi->pengampu->mataPelajaran->nama_mapel
            : $matchedSesi->nama_sesi;
        $kelasNama = ($matchedSesi->pengampu && $matchedSesi->pengampu->kelas)
            ? $matchedSesi->pengampu->kelas->nama_kelas
            : ($isMadin ? $santriPayload['kelas_madin'] : $santriPayload['kelas_formal']);
        $guruNama = ($matchedSesi->pengampu && $matchedSesi->pengampu->guru)
            ? $matchedSesi->pengampu->guru->nama_lengkap
            : '-';

        // Transaksi atomik: cek duplikat + insert (anti double-scan race condition)
        $tx = Yii::$app->db->beginTransaction();
        try {
            $existing = Presensi::find()
                ->where(['sesi_id' => $matchedSesi->id, 'santri_id' => $santri->id])
                ->andWhere(['between', 'waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
                ->one();

            if ($existing) {
                $tx->rollBack();
                $jamLalu = date('H:i', strtotime($existing->waktu_scan));
                $statusLabelMap = ['Hadir' => 'Hadir', 'H' => 'Hadir', 'Terlambat' => 'Terlambat', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alfa', 'Pulang' => 'Izin Pulang'];
                $statusTeks = $statusLabelMap[$existing->status_kehadiran] ?? $existing->status_kehadiran;
                $judulDup = in_array($existing->status_kehadiran, ['S', 'I'], true)
                    ? "Sudah Tercatat {$statusTeks} oleh Guru"
                    : 'Sudah Tercatat Hadir';
                return [
                    'success' => false,
                    'status_type' => 'duplicate',
                    'status_suara' => 'warning',
                    'title' => $judulDup,
                    'message' => "{$santri->nama_lengkap} sudah tercatat {$statusTeks} pada {$mapelNama} ({$kelasNama}) pukul {$jamLalu} WIB.",
                    'santri' => $santriPayload,
                    'sesi' => [
                        'id' => $matchedSesi->id,
                        'nama' => $matchedSesi->nama_sesi,
                        'kategori' => $isMadin ? 'Ngaji Madin' : 'Sekolah Formal',
                        'detail' => "{$mapelNama} • {$kelasNama} • {$guruNama}",
                    ],
                ];
            }

            $terlambat = self::isTerlambat($matchedSesi->waktu_mulai, $matchedSesi->waktu_selesai, $today);
            $presensi = new Presensi();
            $presensi->sesi_id = $matchedSesi->id;
            $presensi->santri_id = $santri->id;
            $presensi->waktu_scan = $scanAt;
            $presensi->status_kehadiran = $terlambat ? 'Terlambat' : 'Hadir';
            $presensi->keterangan = 'Portal Absensi Terpadu (' . $labelJenis . ($terlambat ? ' - Terlambat' : '') . ')';

            if ($presensi->save()) {
                $tx->commit();
                return [
                    'success' => true,
                    'status_type' => $terlambat ? 'warning' : 'success',
                    'status_suara' => $terlambat ? 'warning' : 'success',
                    'title' => ($terlambat ? 'Terlambat Masuk: ' : 'Tercatat Masuk: ') . $mapelNama,
                    'message' => "{$santri->nama_lengkap} ({$kelasNama}) otomatis tercatat " . ($terlambat ? 'TERLAMBAT' : 'HADIR') . " pada {$labelJenis}: {$mapelNama} ({$guruNama}).",
                    'santri' => $santriPayload,
                    'sesi' => [
                        'id' => $matchedSesi->id,
                        'nama' => $matchedSesi->nama_sesi,
                        'kategori' => $labelJenis,
                        'detail' => "{$mapelNama} • {$kelasNama} • {$guruNama}",
                        'waktu' => substr($scanAt, 11, 8) . ' WIB',
                    ],
                ];
            }
            $tx->rollBack();
        } catch (\yii\db\IntegrityException $e) {
            $tx->rollBack();
            return [
                'success' => false,
                'status_type' => 'duplicate',
                'status_suara' => 'warning',
                'title' => 'Sudah Tercatat Hadir',
                'message' => "{$santri->nama_lengkap} sudah tercatat pada {$mapelNama} ({$kelasNama}) hari ini.",
                'santri' => $santriPayload,
                'sesi' => [
                    'id' => $matchedSesi->id,
                    'nama' => $matchedSesi->nama_sesi,
                    'kategori' => $isMadin ? 'Ngaji Madin' : 'Sekolah Formal',
                    'detail' => "{$mapelNama} • {$kelasNama} • {$guruNama}",
                ],
            ];
        } catch (\Throwable $e) {
            $tx->rollBack();
            Yii::error('PortalAbsensiService::handleKbmScan failed: ' . $e->getMessage(), __METHOD__);
        }

        return [
            'success' => false,
            'status_type' => 'error',
            'status_suara' => 'error',
            'title' => 'Gagal Menyimpan',
            'message' => 'Terjadi kesalahan saat menyimpan data absensi ke database.',
            'santri' => $santriPayload,
        ];
    }

    /**
     * Handle scan Absensi Makan (Full Otomatis + Validasi Ketat Dapur Santri)
     */
    protected static function handleMakanScan(Santri $santri, array $santriPayload, ?int $stationDapurId = null, ?string $effectiveScanAt = null): array
    {
        $today = date('Y-m-d');
        $scanAt = $effectiveScanAt ?: date('Y-m-d H:i:s');
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        // 1. Cek libur pondok
        if (PeriodeLibur::getLiburAktif($today, PeriodeLibur::KATEGORI_MADIN_PONDOK, $pesantrenUnitId) !== null) {
            return [
                'success' => false,
                'status_type' => 'warning',
                'status_suara' => 'warning',
                'title' => 'Sedang Masa Libur Pondok',
                'message' => 'Absensi makan asrama sedang diistirahatkan karena masa libur pondok.',
                'santri' => $santriPayload,
            ];
        }

        // 2. Cek apakah saat ini masuk jam makan (Pagi / Siang / Sore)
        $activeSlot = self::getActiveSlot('makan');
        if (!$activeSlot) {
            return [
                'success' => false,
                'status_type' => 'no_schedule',
                'status_suara' => 'warning',
                'title' => 'Di Luar Jam Makan',
                'message' => "Tidak ada jadwal makan aktif pada jam sekarang (" . date('H:i') . " WIB). Santri tidak memiliki jadwal makan saat ini.",
                'santri' => $santriPayload,
            ];
        }

        // 3. Wajib memilih Pos Dapur secara eksplisit agar tidak melewati validasi dapur
        if (empty($stationDapurId)) {
            return [
                'success' => false,
                'status_type' => 'warning',
                'status_suara' => 'warning',
                'title' => 'Pilih Pos Dapur Terlebih Dahulu',
                'message' => 'Silakan pilih lokasi Dapur pada bilah pengaturan pos agar sistem memvalidasi dapur santri.',
                'santri' => $santriPayload,
            ];
        }

        // 4. Siswa laju tidak berhak jatah makan pondok
        if ($santri->getIsLaju() || $santri->status_mukim === 'Non-Mukim') {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Ditolak — Santri Non-Mukim (Laju)',
                'message' => "{$santri->nama_lengkap} berstatus Laju (Non-Mukim) dan tidak terdaftar pada jatah makan dapur asrama.",
                'santri' => $santriPayload,
            ];
        }

        // 5. Wajib punya jatah dapur pada data santri
        if (empty($santri->dapur_id)) {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Dapur Santri Belum Diatur',
                'message' => "Data Dapur Makan untuk {$santri->nama_lengkap} belum ditentukan di Data Santri. Harap lengkapi terlebih dahulu.",
                'santri' => $santriPayload,
            ];
        }

        // 6. Validasi ketat: Santri HANYA boleh makan di dapurnya sendiri!
        $targetDapurId = (int)$stationDapurId;
        if ((int)$santri->dapur_id !== $targetDapurId) {
            $dapurTerminal = Dapur::findOne($stationDapurId);
            $namaTerminal = $dapurTerminal ? $dapurTerminal->nama_dapur : "Dapur #{$stationDapurId}";
            $namaDapurSantri = $santri->dapur ? $santri->dapur->nama_dapur : "Dapur #{$santri->dapur_id}";
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'DITOLAK! Salah Dapur Makan',
                'message' => "{$santri->nama_lengkap} terdaftar makan di {$namaDapurSantri}! Dilarang mengambil jatah {$activeSlot['label']} di {$namaTerminal}.",
                'santri' => $santriPayload,
            ];
        }

        $dapurObj = Dapur::findOne($targetDapurId);
        if (!$dapurObj) {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Dapur Tidak Ditemukan',
                'message' => 'Data master Dapur tidak valid atau belum aktif.',
                'santri' => $santriPayload,
            ];
        }

        // 7. Ambil sesi makan aktif yang sudah tersinkronisasi di sesi_absensi
        $namaSesi = $activeSlot['label'] . ' - ' . $dapurObj->nama_dapur;
        $sesi = SesiAbsensi::find()
            ->where(['kategori' => 'Makan', 'dapur_id' => $dapurObj->id, 'nama_sesi' => $namaSesi])
            ->andWhere(['is', 'tanggal', null])
            ->one();

        if (!$sesi) {
            self::syncSesiOtomatis(true);
            $sesi = SesiAbsensi::find()
                ->where(['kategori' => 'Makan', 'dapur_id' => $dapurObj->id, 'nama_sesi' => $namaSesi])
                ->andWhere(['is', 'tanggal', null])
                ->one();
        }

        if (!$sesi) {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Sesi Makan Tidak Tersedia',
                'message' => "Sesi {$namaSesi} gagal diinisialisasi.",
                'santri' => $santriPayload,
            ];
        }

        // 8. Transaksi atomik: cek duplikat lintas dapur + insert presensi makan
        $tx = Yii::$app->db->beginTransaction();
        try {
            $existing = Presensi::find()
                ->alias('p')
                ->innerJoin('sesi_absensi s', 's.id = p.sesi_id')
                ->where(['p.santri_id' => $santri->id, 's.kategori' => 'Makan'])
                ->andWhere(['like', 's.nama_sesi', $activeSlot['label'] . '%', false])
                ->andWhere(['between', 'p.waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
                ->one();

            if ($existing) {
                $tx->rollBack();
                $jamLalu = date('H:i', strtotime($existing->waktu_scan));
                return [
                    'success' => false,
                    'status_type' => 'duplicate',
                    'status_suara' => 'error',
                    'title' => 'Jatah Makan Sudah Diambil!',
                    'message' => "{$santri->nama_lengkap} sudah mengambil jatah {$activeSlot['label']} hari ini pukul {$jamLalu} WIB. Dilarang mengambil porsi ganda!",
                    'santri' => $santriPayload,
                    'sesi' => [
                        'id' => $sesi->id,
                        'nama' => $sesi->nama_sesi,
                        'kategori' => 'Makan',
                        'detail' => "{$activeSlot['label']} • {$dapurObj->nama_dapur}",
                    ],
                ];
            }

            $presensi = new Presensi();
            $presensi->sesi_id = $sesi->id;
            $presensi->santri_id = $santri->id;
            $presensi->waktu_scan = $scanAt;
            $presensi->status_kehadiran = 'Hadir';
            $presensi->keterangan = "Portal Absensi Terpadu ({$activeSlot['label']} - {$dapurObj->nama_dapur})";

            if ($presensi->save()) {
                $tx->commit();
                return [
                    'success' => true,
                    'status_type' => 'success',
                    'status_suara' => 'success',
                    'title' => 'Jatah ' . $activeSlot['label'] . ' Disetujui',
                    'message' => "Porsi {$activeSlot['label']} untuk {$santri->nama_lengkap} di {$dapurObj->nama_dapur} berhasil dicatat.",
                    'santri' => $santriPayload,
                    'sesi' => [
                        'id' => $sesi->id,
                        'nama' => $sesi->nama_sesi,
                        'kategori' => 'Makan',
                        'detail' => "{$activeSlot['label']} • {$dapurObj->nama_dapur}",
                        'waktu' => substr($scanAt, 11, 8) . ' WIB',
                    ],
                ];
            }
            $tx->rollBack();
        } catch (\yii\db\IntegrityException $e) {
            $tx->rollBack();
            return [
                'success' => false,
                'status_type' => 'duplicate',
                'status_suara' => 'error',
                'title' => 'Jatah Makan Sudah Diambil!',
                'message' => "{$santri->nama_lengkap} sudah tercatat mengambil jatah {$activeSlot['label']} hari ini. Dilarang mengambil porsi ganda!",
                'santri' => $santriPayload,
                'sesi' => [
                    'id' => $sesi->id,
                    'nama' => $sesi->nama_sesi,
                    'kategori' => 'Makan',
                    'detail' => "{$activeSlot['label']} • {$dapurObj->nama_dapur}",
                ],
            ];
        } catch (\Throwable $e) {
            $tx->rollBack();
            Yii::error('PortalAbsensiService::handleMakanScan failed: ' . $e->getMessage(), __METHOD__);
        }

        return [
            'success' => false,
            'status_type' => 'error',
            'status_suara' => 'error',
            'title' => 'Gagal Menyimpan',
            'message' => 'Gagal mencatat absensi makan ke server.',
            'santri' => $santriPayload,
        ];
    }

    /**
     * Handle scan Absensi Jamaah 5 Waktu (Full Otomatis + Validasi Ketat Komplek Santri)
     */
    protected static function handleJamaahScan(Santri $santri, array $santriPayload, ?string $stationKomplek = null, ?string $effectiveScanAt = null): array
    {
        $today = date('Y-m-d');
        $scanAt = $effectiveScanAt ?: date('Y-m-d H:i:s');
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        // 1. Cek libur pondok
        if (PeriodeLibur::getLiburAktif($today, PeriodeLibur::KATEGORI_MADIN_PONDOK, $pesantrenUnitId) !== null) {
            return [
                'success' => false,
                'status_type' => 'warning',
                'status_suara' => 'warning',
                'title' => 'Sedang Masa Libur Pondok',
                'message' => 'Absensi sholat berjamaah sedang diistirahatkan karena masa libur pondok.',
                'santri' => $santriPayload,
            ];
        }

        // 2. Cek apakah saat ini masuk salah satu jadwal 5 sholat wajib
        $activeSlot = self::getActiveSlot('jamaah');
        if (!$activeSlot) {
            return [
                'success' => false,
                'status_type' => 'no_schedule',
                'status_suara' => 'warning',
                'title' => 'Di Luar Jadwal Sholat Jamaah',
                'message' => "Tidak ada jadwal sholat berjamaah aktif pada jam sekarang (" . date('H:i') . " WIB). Santri tidak memiliki jadwal jamaah saat ini.",
                'santri' => $santriPayload,
            ];
        }

        // 3. Wajib memiliki data Komplek pada profil santri
        $komplekSantri = trim((string)$santri->komplek);
        if ($komplekSantri === '') {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Komplek Santri Belum Diatur',
                'message' => "Data Komplek untuk {$santri->nama_lengkap} belum diisi pada Data Santri. Harap atur Komplek (Mahmudah / Rohmatullah / Abdan) terlebih dahulu.",
                'santri' => $santriPayload,
            ];
        }

        // 4. Validasi ketat Komplek: Santri HANYA boleh absen jamaah di kompleknya sendiri!
        $stationKomplekClean = trim((string)$stationKomplek);
        if ($stationKomplekClean !== '' && strcasecmp($komplekSantri, $stationKomplekClean) !== 0) {
            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'DITOLAK! Salah Komplek Jamaah',
                'message' => "{$santri->nama_lengkap} terdaftar di Komplek {$komplekSantri}! Tidak diperkenankan absen {$activeSlot['label']} di Komplek {$stationKomplekClean}.",
                'santri' => $santriPayload,
            ];
        }

        // Normalisasi nama komplek resmi jika cocok
        $targetKomplek = $stationKomplekClean !== '' ? $stationKomplekClean : $komplekSantri;
        foreach (array_keys(Santri::getKomplekOptions()) as $optK) {
            if (strcasecmp($targetKomplek, $optK) === 0) {
                $targetKomplek = $optK;
                break;
            }
        }

        // 5. Ambil atau buat sesi jamaah untuk komplek ini di sesi_absensi
        $namaSesi = $activeSlot['label'] . ' - Komplek ' . $targetKomplek;
        $sesi = SesiAbsensi::find()
            ->where(['kategori' => 'Jamaah', 'komplek_target' => $targetKomplek, 'nama_sesi' => $namaSesi])
            ->andWhere(['is', 'tanggal', null])
            ->one();

        if (!$sesi) {
            $sesi = new SesiAbsensi();
            $sesi->unit_id = $pesantrenUnitId;
            $sesi->kategori = 'Jamaah';
            $sesi->komplek_target = $targetKomplek;
            $sesi->nama_sesi = $namaSesi;
            $sesi->tanggal = null;
            $sesi->hari_rutinan = 'Setiap Hari';
            $sesi->waktu_mulai = $activeSlot['mulai'] . ':00';
            $sesi->waktu_selesai = $activeSlot['selesai'] . ':00';
            $sesi->status_aktif = 1;
            $sesi->save(false);
        }

        // 6. Cek udzur haid santriwati
        if (strtoupper((string)$santri->jenis_kelamin) === 'P' && class_exists(SantriHaid::class) && SantriHaid::isHaidAktif($santri->id, $today)) {
            $txHaid = Yii::$app->db->beginTransaction();
            try {
                $existingHaid = Presensi::find()
                    ->where(['sesi_id' => $sesi->id, 'santri_id' => $santri->id])
                    ->andWhere(['between', 'waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
                    ->one();
                if (!$existingHaid) {
                    $pr = new Presensi();
                    $pr->sesi_id = $sesi->id;
                    $pr->santri_id = $santri->id;
                    $pr->waktu_scan = date('Y-m-d H:i:s');
                    $pr->status_kehadiran = 'I';
                    $pr->keterangan = "Udzur Syar'i / Izin Haid (Portal Absensi Terpadu)";
                    $pr->save();
                }
                $txHaid->commit();
            } catch (\Throwable $e) {
                $txHaid->rollBack();
            }
            return [
                'success' => true,
                'status_type' => 'warning',
                'status_suara' => 'warning',
                'title' => 'Santriwati Udzur Syar\'i (Haid)',
                'message' => "{$santri->nama_lengkap} sedang masa udzur haid. Otomatis tercatat IZIN untuk {$activeSlot['label']} (Komplek {$targetKomplek}).",
                'santri' => $santriPayload,
                'sesi' => [
                    'id' => $sesi->id,
                    'nama' => $sesi->nama_sesi,
                    'kategori' => 'Jamaah',
                    'detail' => "{$activeSlot['label']} • Komplek {$targetKomplek} (Izin Haid)",
                    'waktu' => date('H:i:s') . ' WIB',
                ],
            ];
        }

        // 7. Transaksi atomik: cek duplikat sholat ini + insert presensi Jamaah (dengan deteksi Terlambat)
        $tx = Yii::$app->db->beginTransaction();
        try {
            $existing = Presensi::find()
                ->alias('p')
                ->innerJoin('sesi_absensi s', 's.id = p.sesi_id')
                ->where(['p.santri_id' => $santri->id, 's.kategori' => 'Jamaah'])
                ->andWhere(['like', 's.nama_sesi', $activeSlot['label'] . '%', false])
                ->andWhere(['between', 'p.waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
                ->one();

            if ($existing) {
                $tx->rollBack();
                $jamLalu = date('H:i', strtotime($existing->waktu_scan));
                return [
                    'success' => false,
                    'status_type' => 'duplicate',
                    'status_suara' => 'warning',
                    'title' => 'Sudah Absen Jamaah',
                    'message' => "{$santri->nama_lengkap} sudah tercatat hadir {$activeSlot['label']} hari ini pukul {$jamLalu} WIB.",
                    'santri' => $santriPayload,
                    'sesi' => [
                        'id' => $sesi->id,
                        'nama' => $sesi->nama_sesi,
                        'kategori' => 'Jamaah',
                        'detail' => "{$activeSlot['label']} • Komplek {$targetKomplek}",
                    ],
                ];
            }

            $terlambat = self::isTerlambat($sesi->waktu_mulai ?: ($activeSlot['mulai'] . ':00'), $sesi->waktu_selesai ?: ($activeSlot['selesai'] . ':00'), $today);
            $presensi = new Presensi();
            $presensi->sesi_id = $sesi->id;
            $presensi->santri_id = $santri->id;
            $presensi->waktu_scan = $scanAt;
            $presensi->status_kehadiran = $terlambat ? 'Terlambat' : 'Hadir';
            $presensi->keterangan = "Portal Absensi Terpadu ({$activeSlot['label']} - Komplek {$targetKomplek}" . ($terlambat ? ' - Terlambat' : '') . ")";

            if ($presensi->save()) {
                $tx->commit();
                return [
                    'success' => true,
                    'status_type' => $terlambat ? 'warning' : 'success',
                    'status_suara' => $terlambat ? 'warning' : 'success',
                    'title' => ($terlambat ? 'Terlambat: ' : 'Hadir: ') . $activeSlot['label'],
                    'message' => "{$santri->nama_lengkap} tercatat " . ($terlambat ? 'TERLAMBAT' : 'HADIR') . " {$activeSlot['label']} di Komplek {$targetKomplek}.",
                    'santri' => $santriPayload,
                    'sesi' => [
                        'id' => $sesi->id,
                        'nama' => $sesi->nama_sesi,
                        'kategori' => 'Jamaah',
                        'detail' => "{$activeSlot['label']} • Komplek {$targetKomplek}",
                        'waktu' => substr($scanAt, 11, 8) . ' WIB',
                    ],
                ];
            }
            $tx->rollBack();
        } catch (\yii\db\IntegrityException $e) {
            $tx->rollBack();
            return [
                'success' => false,
                'status_type' => 'duplicate',
                'status_suara' => 'warning',
                'title' => 'Sudah Absen Jamaah',
                'message' => "{$santri->nama_lengkap} sudah tercatat hadir {$activeSlot['label']} hari ini.",
                'santri' => $santriPayload,
                'sesi' => [
                    'id' => $sesi->id,
                    'nama' => $sesi->nama_sesi,
                    'kategori' => 'Jamaah',
                    'detail' => "{$activeSlot['label']} • Komplek {$targetKomplek}",
                ],
            ];
        } catch (\Throwable $e) {
            $tx->rollBack();
            Yii::error('PortalAbsensiService::handleJamaahScan failed: ' . $e->getMessage(), __METHOD__);
        }

        return [
            'success' => false,
            'status_type' => 'error',
            'status_suara' => 'error',
            'title' => 'Gagal Menyimpan',
            'message' => 'Gagal mencatat absensi jamaah ke server.',
            'santri' => $santriPayload,
        ];
    }

    /**
     * Handle scan Absensi Gerbang Sekolah (Masuk & Pulang Harian)
     *
     * @param Santri $santri
     * @param array $santriPayload
     * @param string $tipe 'masuk' | 'pulang'
     * @param string $effectiveScanAt Format Y-m-d H:i:s
     * @return array
     */
    protected static function handleGerbangScan(Santri $santri, array $santriPayload, string $tipe, string $effectiveScanAt): array
    {
        date_default_timezone_set('Asia/Jakarta');
        $today = date('Y-m-d');
        $scanTime = substr($effectiveScanAt, 11, 8);
        $petugasId = (Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest) ? Yii::$app->user->id : null;

        if ($tipe === 'masuk') {
            $isLiburSekolah = method_exists(PeriodeLibur::class, 'isHariLibur')
                ? PeriodeLibur::isHariLibur($today, PeriodeLibur::KATEGORI_SEKOLAH)
                : PeriodeLibur::isLiburSekolah($today, $santri->unit_id);

            if ($isLiburSekolah) {
                return [
                    'success' => false,
                    'status_type' => 'warning',
                    'status_suara' => 'warning',
                    'title' => 'Sekolah Sedang Libur',
                    'message' => 'Absensi gerbang masuk sekolah tidak aktif karena hari ini tercatat sebagai hari libur sekolah.',
                    'santri' => $santriPayload,
                ];
            }

            $tx = Yii::$app->db->beginTransaction();
            try {
                $record = AbsensiGerbang::find()
                    ->where(['santri_id' => $santri->id, 'tanggal' => $today])
                    ->one();

                if ($record && !empty($record->jam_masuk)) {
                    $tx->rollBack();
                    $jamLalu = substr((string)$record->jam_masuk, 0, 5);
                    return [
                        'success' => false,
                        'status_type' => 'duplicate',
                        'status_suara' => 'warning',
                        'title' => 'Sudah Absen Gerbang Masuk',
                        'message' => "{$santri->nama_lengkap} sudah tercatat masuk gerbang hari ini pukul {$jamLalu} WIB ({$record->status_masuk}).",
                        'santri' => $santriPayload,
                        'sesi' => [
                            'id' => $record->id,
                            'nama' => 'Absensi Gerbang Masuk',
                            'kategori' => 'Gerbang Masuk',
                            'detail' => ($santriPayload['unit'] ?? '-') . ' • ' . ($santriPayload['kelas_formal'] ?? '-'),
                            'waktu' => $jamLalu . ' WIB',
                        ],
                    ];
                }

                $statusMasuk = ($scanTime > '07:00:00')
                    ? AbsensiGerbang::STATUS_TERLAMBAT
                    : AbsensiGerbang::STATUS_HADIR;

                if (!$record) {
                    $record = new AbsensiGerbang();
                    $record->santri_id = $santri->id;
                    $record->unit_id = $santri->unit_id ?: null;
                    $record->tanggal = $today;
                }
                $record->jam_masuk = $scanTime;
                $record->status_masuk = $statusMasuk;
                $record->petugas_id = $petugasId;

                if ($record->save()) {
                    $tx->commit();
                    $isTerlambat = ($statusMasuk === AbsensiGerbang::STATUS_TERLAMBAT);
                    return [
                        'success' => true,
                        'status_type' => $isTerlambat ? 'warning' : 'success',
                        'status_suara' => $isTerlambat ? 'warning' : 'success',
                        'title' => $isTerlambat ? 'Gerbang Masuk: Terlambat' : 'Gerbang Masuk: Hadir',
                        'message' => "{$santri->nama_lengkap} tercatat {$statusMasuk} di gerbang sekolah pada pukul {$scanTime} WIB.",
                        'santri' => $santriPayload,
                        'sesi' => [
                            'id' => $record->id,
                            'nama' => 'Absensi Gerbang Masuk',
                            'kategori' => 'Gerbang Masuk',
                            'detail' => ($santriPayload['unit'] ?? '-') . ' • ' . ($santriPayload['kelas_formal'] ?? '-'),
                            'waktu' => $scanTime . ' WIB',
                        ],
                    ];
                }
                $tx->rollBack();
            } catch (\yii\db\IntegrityException $e) {
                $tx->rollBack();
                return [
                    'success' => false,
                    'status_type' => 'duplicate',
                    'status_suara' => 'warning',
                    'title' => 'Sudah Absen Gerbang Masuk',
                    'message' => "{$santri->nama_lengkap} sudah tercatat masuk gerbang hari ini.",
                    'santri' => $santriPayload,
                ];
            } catch (\Throwable $e) {
                $tx->rollBack();
                Yii::error('PortalAbsensiService::handleGerbangScan (masuk) failed: ' . $e->getMessage(), __METHOD__);
            }

            return [
                'success' => false,
                'status_type' => 'error',
                'status_suara' => 'error',
                'title' => 'Gagal Menyimpan',
                'message' => 'Gagal mencatat absensi gerbang masuk ke server.',
                'santri' => $santriPayload,
            ];
        }

        // Mode gerbang_pulang
        $tx = Yii::$app->db->beginTransaction();
        try {
            $record = AbsensiGerbang::find()
                ->where(['santri_id' => $santri->id, 'tanggal' => $today])
                ->one();

            if ($record && !empty($record->jam_pulang)) {
                $tx->rollBack();
                $jamLalu = substr((string)$record->jam_pulang, 0, 5);
                return [
                    'success' => false,
                    'status_type' => 'duplicate',
                    'status_suara' => 'warning',
                    'title' => 'Sudah Absen Gerbang Pulang',
                    'message' => "{$santri->nama_lengkap} sudah tercatat pulang gerbang hari ini pukul {$jamLalu} WIB ({$record->status_pulang}).",
                    'santri' => $santriPayload,
                    'sesi' => [
                        'id' => $record->id,
                        'nama' => 'Absensi Gerbang Pulang',
                        'kategori' => 'Gerbang Pulang',
                        'detail' => ($santriPayload['unit'] ?? '-') . ' • ' . ($santriPayload['kelas_formal'] ?? '-'),
                        'waktu' => $jamLalu . ' WIB',
                    ],
                ];
            }

            $statusPulang = ($scanTime < '12:00:00')
                ? AbsensiGerbang::STATUS_PULANG_AWAL
                : AbsensiGerbang::STATUS_PULANG;

            if (!$record) {
                $record = new AbsensiGerbang();
                $record->santri_id = $santri->id;
                $record->unit_id = $santri->unit_id ?: null;
                $record->tanggal = $today;
                $record->catatan = 'Tap-out tanpa tap-in masuk pagi';
            }
            $record->jam_pulang = $scanTime;
            $record->status_pulang = $statusPulang;
            $record->petugas_id = $petugasId;

            if ($record->save()) {
                $tx->commit();
                $isPulangAwal = ($statusPulang === AbsensiGerbang::STATUS_PULANG_AWAL);
                return [
                    'success' => true,
                    'status_type' => $isPulangAwal ? 'warning' : 'success',
                    'status_suara' => $isPulangAwal ? 'warning' : 'success',
                    'title' => $isPulangAwal ? 'Gerbang Pulang: Pulang Awal' : 'Gerbang Pulang: Tercatat',
                    'message' => "{$santri->nama_lengkap} tercatat {$statusPulang} di gerbang sekolah pada pukul {$scanTime} WIB.",
                    'santri' => $santriPayload,
                    'sesi' => [
                        'id' => $record->id,
                        'nama' => 'Absensi Gerbang Pulang',
                        'kategori' => 'Gerbang Pulang',
                        'detail' => ($santriPayload['unit'] ?? '-') . ' • ' . ($santriPayload['kelas_formal'] ?? '-'),
                        'waktu' => $scanTime . ' WIB',
                    ],
                ];
            }
            $tx->rollBack();
        } catch (\yii\db\IntegrityException $e) {
            $tx->rollBack();
            return [
                'success' => false,
                'status_type' => 'duplicate',
                'status_suara' => 'warning',
                'title' => 'Sudah Absen Gerbang Pulang',
                'message' => "{$santri->nama_lengkap} sudah tercatat pulang gerbang hari ini.",
                'santri' => $santriPayload,
            ];
        } catch (\Throwable $e) {
            $tx->rollBack();
            Yii::error('PortalAbsensiService::handleGerbangScan (pulang) failed: ' . $e->getMessage(), __METHOD__);
        }

        return [
            'success' => false,
            'status_type' => 'error',
            'status_suara' => 'error',
            'title' => 'Gagal Menyimpan',
            'message' => 'Gagal mencatat absensi gerbang pulang ke server.',
            'santri' => $santriPayload,
        ];
    }

    /**
     * Ringkasan status real-time untuk halaman Portal Absensi Terpadu
     */
    public static function getLiveStatusSummary(): array
    {
        date_default_timezone_set('Asia/Jakarta');
        self::syncSesiOtomatis();
        $today = date('Y-m-d');

        $sesiSekolah = self::getActiveKbmSessions('sekolah');
        $sesiMadin   = self::getActiveKbmSessions('madin');
        $slotMakan   = self::getActiveSlot('makan');
        $slotJamaah  = self::getActiveSlot('jamaah');

        $formatKbmList = function (array $list) use ($today) {
            $out = [];
            foreach ($list as $s) {
                $hadirCount = (int)Presensi::find()
                    ->where(['sesi_id' => $s->id])
                    ->andWhere(['in', 'status_kehadiran', ['Hadir', 'H', 'Terlambat']])
                    ->andWhere(['between', 'waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
                    ->count();
                $out[] = [
                    'sesi_id' => $s->id,
                    'nama_sesi' => $s->nama_sesi,
                    'mapel' => ($s->pengampu && $s->pengampu->mataPelajaran) ? $s->pengampu->mataPelajaran->nama_mapel : $s->nama_sesi,
                    'kelas' => ($s->pengampu && $s->pengampu->kelas) ? $s->pengampu->kelas->nama_kelas : '-',
                    'guru' => ($s->pengampu && $s->pengampu->guru) ? $s->pengampu->guru->nama_lengkap : '-',
                    'jam' => substr((string)$s->waktu_mulai, 0, 5) . ' - ' . substr((string)$s->waktu_selesai, 0, 5),
                    'hadir' => $hadirCount,
                ];
            }
            return $out;
        };

        // 15 scan terbaru hari ini
        $recentLogs = [];
        $recentModels = Presensi::find()
            ->with(['santri', 'sesi'])
            ->where(['between', 'waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
            ->orderBy(['waktu_scan' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(15)
            ->all();

        foreach ($recentModels as $p) {
            $recentLogs[] = [
                'waktu' => date('H:i:s', strtotime($p->waktu_scan)),
                'nama_santri' => $p->santri ? $p->santri->nama_lengkap : '-',
                'nis' => $p->santri ? $p->santri->nis : '-',
                'komplek' => ($p->santri && $p->santri->komplek) ? $p->santri->komplek : '-',
                'kegiatan' => $p->sesi ? $p->sesi->nama_sesi : '-',
                'kategori' => $p->sesi ? $p->sesi->kategori : '-',
                'status' => $p->status_kehadiran,
            ];
        }

        // Statistik scan hadir hari ini per pilar
        $countByKategori = function (array $kats) use ($today) {
            return (int)Presensi::find()
                ->alias('p')
                ->innerJoin('sesi_absensi s', 's.id = p.sesi_id')
                ->where(['s.kategori' => $kats])
                ->andWhere(['in', 'p.status_kehadiran', ['Hadir', 'H', 'Terlambat']])
                ->andWhere(['between', 'p.waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
                ->count();
        };

        return [
            'server_time' => date('H:i:s'),
            'server_date' => date('d M Y'),
            'sekolah_aktif' => $formatKbmList($sesiSekolah),
            'madin_aktif' => $formatKbmList($sesiMadin),
            'makan_aktif' => $slotMakan,
            'jamaah_aktif' => $slotJamaah,
            'counts_today' => [
                'sekolah' => $countByKategori(['Akademik']),
                'madin' => $countByKategori(['Pesantren']),
                'makan' => $countByKategori(['Makan']),
                'jamaah' => $countByKategori(['Jamaah']),
            ],
            'recent_logs' => $recentLogs,
        ];
    }
}
