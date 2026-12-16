<?php
namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Html;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use common\models\LokasiAbsen;
use common\models\AbsenHarian;
use common\models\Guru;
use common\models\Pengampu;
use common\models\UnitPendidikan;
use common\models\PeriodeLibur;
use common\models\User;

class AbsensiController extends Controller
{
    public function beforeAction($action)
    {
        date_default_timezone_set('Asia/Jakarta');
        return parent::beforeAction($action);
    }

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['index', 'rekap', 'export-rekap', 'toggle-status', 'generate-alpa'],
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isKepala()
                                || $user->isUnitAdmin();
                        },
                    ],
                    [
                        'allow' => true,
                        'actions' => ['check-in', 'check-out', 'ajukan-izin', 'detail'],
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            return $user->isGuru()
                                || $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isKepala()
                                || $user->isUnitAdmin();
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'toggle-status' => ['POST'],
                    'generate-alpa' => ['POST'],
                    'ajukan-izin' => ['POST'],
                    'check-out' => ['POST'],
                ],
            ],
        ];
    }

    protected function isGlobalAdmin(): bool
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            return false;
        }
        return $user->isSuperAdmin()
            || $user->isPengasuh()
            || ($user->isKepala() && empty($user->unit_id));
    }

    protected function getAdminUnitId(): ?int
    {
        if ($this->isGlobalAdmin()) {
            return null;
        }
        $user = Yii::$app->user->identity;
        if (!$user) {
            return -1;
        }
        $mapped = $user->getMappedUnitId();
        if ($mapped !== null && $mapped > 0) {
            return (int)$mapped;
        }
        if (!empty($user->unit_id)) {
            return (int)$user->unit_id;
        }
        return -1;
    }

    protected function getCurrentGuru(): ?Guru
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            return null;
        }
        $guru = Guru::findOne(['user_id' => $user->id]);
        if (!$guru && !empty($user->guru_id)) {
            $guru = Guru::findOne($user->guru_id);
        }
        if (!$guru) {
            $guru = Guru::findOne(['nip' => $user->username]);
        }
        return $guru;
    }

    /**
     * Reads per-unit GPS toggle state from app_setting table (with safe legacy fallback).
     */
    protected function getUnitGpsStatus(int $unitId): string
    {
        if ($unitId <= 0) {
            return 'ON';
        }
        $key = 'gps_status_unit_' . $unitId;
        try {
            $val = (new \yii\db\Query())
                ->select('setting_value')
                ->from('{{%app_setting}}')
                ->where(['setting_key' => $key])
                ->scalar();
            if ($val !== false && $val !== null) {
                return strtoupper(trim((string)$val)) === 'OFF' ? 'OFF' : 'ON';
            }
        } catch (\Throwable $e) {
            Yii::warning('Gagal membaca app_setting GPS: ' . $e->getMessage(), __METHOD__);
        }

        // Legacy fallback read-only (integer-sanitized unitId)
        $legacyPath = Yii::getAlias('@backend/runtime/status_gps_unit_' . $unitId . '.txt');
        if (is_file($legacyPath)) {
            return strtoupper(trim((string)@file_get_contents($legacyPath))) === 'OFF' ? 'OFF' : 'ON';
        }
        return 'ON';
    }

    /**
     * Persists per-unit GPS toggle state strictly in app_setting DB table (prevents Path Traversal).
     */
    protected function setUnitGpsStatus(int $unitId, string $status): void
    {
        if ($unitId <= 0) {
            return;
        }
        $cleanStatus = (strtoupper(trim($status)) === 'OFF') ? 'OFF' : 'ON';
        $key = 'gps_status_unit_' . $unitId;
        Yii::$app->db->createCommand(
            'INSERT INTO {{%app_setting}} (setting_key, setting_value, updated_at)
             VALUES (:k, :v, :t)
             ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = EXCLUDED.updated_at',
            [':k' => $key, ':v' => $cleanStatus, ':t' => time()]
        )->execute();
    }

    /**
     * Daftar varian penulisan hari di tabel `pengampu` yang cocok dengan hari ini
     * (mendukung Madin Malam: Malam Sabtu, Jum'at, Ahad, Setiap Hari, Senin - Jumat, Sabtu - Minggu).
     */
    public static function getMatchingHariVariants(string $namaHari): array
    {
        $h = strtolower(trim($namaHari));
        $variants = [$h, 'setiap hari'];

        if (in_array($h, ['senin', 'selasa', 'rabu', 'kamis', 'jumat'], true)) {
            $variants[] = 'senin - jumat';
        }
        if (in_array($h, ['sabtu', 'minggu'], true)) {
            $variants[] = 'sabtu - minggu';
        }

        $extra = [
            'senin'  => ['1', 'monday', 'malam selasa', 'malam senin'],
            'selasa' => ['2', 'tuesday', 'malam rabu', 'malam selasa'],
            'rabu'   => ['3', 'wednesday', 'malam kamis', 'malam rabu'],
            'kamis'  => ['4', 'thursday', 'malam jumat', "malam jum'at", 'malam kamis'],
            'jumat'  => ['5', 'friday', "jum'at", 'jum`at', 'malam sabtu', 'malam jumat', "malam jum'at"],
            'sabtu'  => ['6', 'saturday', 'malam ahad', 'malam minggu', 'malam sabtu'],
            'minggu' => ['7', 'sunday', 'ahad', 'malam senin', 'malam ahad'],
        ];

        if (isset($extra[$h])) {
            $variants = array_merge($variants, $extra[$h]);
        }

        return array_values(array_unique($variants));
    }

    /**
     * Validasi koordinat GPS (lat/lng bounds & optional accuracy <= 250m) lalu cari lokasi terdekat dalam radius.
     */
    protected function validateGpsAndFindLocation($latRaw, $lngRaw, $accuracyRaw = null): array
    {
        if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
            return [
                'ok' => false,
                'message' => 'Kordinat GPS tidak terdeteksi atau tidak valid. Pastikan GPS HP Anda aktif dan izin akses lokasi telah diaktifkan.',
            ];
        }

        $lat = (float)$latRaw;
        $lng = (float)$lngRaw;

        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            return [
                'ok' => false,
                'message' => 'Koordinat GPS di luar jangkauan valid (-90..90 / -180..180).',
            ];
        }

        if ($accuracyRaw !== null && $accuracyRaw !== '') {
            if (!is_numeric($accuracyRaw) || (float)$accuracyRaw < 0) {
                return [
                    'ok' => false,
                    'message' => 'Nilai akurasi GPS tidak valid.',
                ];
            }
            if ((float)$accuracyRaw > 250.0) {
                $accRound = round((float)$accuracyRaw);
                return [
                    'ok' => false,
                    'message' => "Sinyal GPS terlalu lemah / tidak akurat (akurasi {$accRound}m, batas maksimal 250m). Silakan pindah ke area terbuka lalu coba lagi.",
                ];
            }
        }

        $daftarLokasi = LokasiAbsen::find()->all();
        if (empty($daftarLokasi)) {
            return [
                'ok' => false,
                'message' => 'Sistem belum memiliki data kordinat lokasi pesantren. Hubungi Administrator.',
            ];
        }

        foreach ($daftarLokasi as $lokasi) {
            $jarak = $this->hitungJarakMeter($lat, $lng, (float)$lokasi->latitude, (float)$lokasi->longitude);
            if ($jarak <= (float)$lokasi->radius_meter) {
                return [
                    'ok' => true,
                    'lat' => $lat,
                    'lng' => $lng,
                    'lokasi' => $lokasi,
                    'jarak' => (int)round($jarak),
                ];
            }
        }

        return [
            'ok' => false,
            'message' => 'Absen Ditolak! Anda berada di luar radius pesantren. Silakan merapat ke area sekolah terlebih dahulu.',
        ];
    }

    // =========================================================================
    // 🌟 RUMUS SAKTI HAVERSINE: Hitung jarak 2 Kordinat (Output: Meter)
    // =========================================================================
    private function hitungJarakMeter($lat1, $lon1, $lat2, $lon2)
    {
        $earth_radius = 6371000; // Radius bumi dalam meter
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        $a = min(1.0, max(0.0, $a));
        $c = 2 * asin(sqrt($a));
        return $earth_radius * $c;
    }

    // =========================================================================
    // 🌟 HALAMAN PORTAL ABSENSI GURU (CHECK-IN GPS)
    // =========================================================================
    public function actionCheckIn()
    {
        date_default_timezone_set('Asia/Jakarta');
        $user_id = Yii::$app->user->id;
        $user = Yii::$app->user->identity;

        // 1. CEK IDENTITAS GURU
        $guru = $this->getCurrentGuru();

        if (!$guru) {
            if (Yii::$app->request->isAjax) {
                return $this->asJson([
                    'status' => 'error', 
                    'message' => 'Akses Ditolak! Akun Anda tidak terhubung dengan profil data Guru di sistem.'
                ]);
            }
            Yii::$app->session->setFlash('warning', 'Halaman ini khusus untuk Akun Guru.');
            return $this->redirect(['/site/index']);
        }
        
        $guru_id = $guru->id;
        $tanggal_hari_ini = date('Y-m-d');
        $hariMap = [
            'Sunday' => 'Minggu', 
            'Monday' => 'Senin', 
            'Tuesday' => 'Selasa', 
            'Wednesday' => 'Rabu', 
            'Thursday' => 'Kamis', 
            'Friday' => 'Jumat', 
            'Saturday' => 'Sabtu'
        ];
        $namaHariIni = $hariMap[date('l')] ?? 'Senin';
        $hariVariants = self::getMatchingHariVariants($namaHariIni);

        // 🌟 2. CARI JADWAL MENGAJAR GURU HARI INI (MENDUKUNG MADIN MALAM, JUM'AT, AHAD, SETIAP HARI) 🌟
        $jadwalHariIni = Pengampu::find()
            ->with(['unit', 'kelas', 'mataPelajaran'])
            ->where(['guru_id' => $guru_id])
            ->andWhere(['in', new \yii\db\Expression('LOWER(TRIM(hari))'), $hariVariants])
            ->orderBy(['waktu_mulai' => SORT_ASC])
            ->all();

        $hasJadwal = !empty($jadwalHariIni);

        // 🌟 3. CEK SAKLAR GPS MULTI-UNIT (DARI JADWAL HARI INI & UNIT GURU) 🌟
        $unitJadwalIds = [];
        foreach ($jadwalHariIni as $jdw) {
            if (!empty($jdw->unit_id)) {
                $unitJadwalIds[$jdw->unit_id] = $jdw->unit ? $jdw->unit->nama_unit : "Unit {$jdw->unit_id}";
            }
        }

        if (empty($unitJadwalIds) && !empty($guru->unit_id)) {
            $unitModel = $guru->unit ?: UnitPendidikan::findOne($guru->unit_id);
            $unitJadwalIds[$guru->unit_id] = $unitModel ? $unitModel->nama_unit : "Unit {$guru->unit_id}";
        }

        $isGpsAktif = false;
        $unitAktifList = [];
        $unitNonaktifList = [];

        foreach ($unitJadwalIds as $uId => $namaUnit) {
            $statusUnit = $this->getUnitGpsStatus((int)$uId);
            if ($statusUnit === 'ON') {
                $isGpsAktif = true;
                $unitAktifList[$uId] = $namaUnit;
            } else {
                $unitNonaktifList[$uId] = $namaUnit;
            }
        }

        if (empty($unitJadwalIds)) {
            $isGpsAktif = true;
        }

        // 4. CEK APAKAH SUDAH ABSEN HARI INI?
        $cekAbsen = AbsenHarian::find()
            ->with(['lokasiMasuk'])
            ->where(['guru_id' => $guru_id, 'tanggal' => $tanggal_hari_ini])
            ->one();

        // 🌟 TANGKAP REQUEST AJAX DARI HP GURU (SUBMIT ABSENSI GPS) 🌟
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            if (!$hasJadwal) {
                return $this->asJson([
                    'status' => 'error',
                    'message' => "Absen Ditolak! Anda tidak memiliki jadwal mengajar pada hari {$namaHariIni}. Absensi GPS hanya berlaku bagi guru yang memiliki jadwal pelajaran di hari tersebut."
                ]);
            }

            if (!$isGpsAktif) {
                $namaOff = implode(', ', $unitNonaktifList);
                return $this->asJson([
                    'status' => 'error', 
                    'message' => "Sistem Absensi GPS untuk unit sekolah jadwal Anda ({$namaOff}) saat ini sedang DINONAKTIFKAN oleh Admin."
                ]);
            }

            if ($cekAbsen && $cekAbsen->jam_masuk !== null) {
                return $this->asJson([
                    'status' => 'warning', 
                    'message' => "Anda sudah melakukan Absen ({$cekAbsen->status}) hari ini pada pukul {$cekAbsen->jam_masuk} WIB!"
                ]);
            }

            $gpsCheck = $this->validateGpsAndFindLocation(
                Yii::$app->request->post('lat'),
                Yii::$app->request->post('lng'),
                Yii::$app->request->post('accuracy')
            );
            if (!$gpsCheck['ok']) {
                return $this->asJson([
                    'status' => 'error',
                    'message' => $gpsCheck['message']
                ]);
            }

            $lokasi_terdeteksi = $gpsCheck['lokasi'];
            $jarak_asli = $gpsCheck['jarak'];
            $jamSekarang = date('H:i:s');

            // Deteksi Terlambat terhadap jadwal mengajar paling awal hari ini (+15 menit toleransi)
            $earliestMulai = null;
            foreach ($jadwalHariIni as $jdw) {
                if (!empty($jdw->waktu_mulai) && $jdw->waktu_mulai !== '00:00:00') {
                    if ($earliestMulai === null || $jdw->waktu_mulai < $earliestMulai) {
                        $earliestMulai = $jdw->waktu_mulai;
                    }
                }
            }
            $isTerlambat = false;
            if ($earliestMulai !== null) {
                $batasTerlambat = date('H:i:s', strtotime('+15 minutes', strtotime($earliestMulai)));
                if ($jamSekarang > $batasTerlambat) {
                    $isTerlambat = true;
                }
            }

            // Jika sudah ada baris absen_harian dengan jam_masuk NULL (mis. Alpa otomatis), perbarui baris tersebut agar tidak duplikat!
            $absenBaru = ($cekAbsen && $cekAbsen->jam_masuk === null) ? $cekAbsen : new AbsenHarian();
            $absenBaru->guru_id = $guru_id;
            $absenBaru->tanggal = $tanggal_hari_ini;
            $absenBaru->jam_masuk = $jamSekarang;
            $absenBaru->lat_masuk = (string)$gpsCheck['lat'];
            $absenBaru->long_masuk = (string)$gpsCheck['lng'];
            $absenBaru->lokasi_masuk_id = $lokasi_terdeteksi->id;
            $absenBaru->status = $isTerlambat ? 'Terlambat' : 'Hadir';
            if ($isTerlambat) {
                $absenBaru->keterangan_izin = 'Check-In GPS terlambat (>15 menit dari jadwal awal ' . substr((string)$earliestMulai, 0, 5) . ' WIB)';
            }

            try {
                if ($absenBaru->save(false)) {
                    $labelStatus = $isTerlambat ? 'Terlambat' : 'Hadir';
                    return $this->asJson([
                        'status' => 'success', 
                        'message' => "Absen Masuk ({$labelStatus}) Berhasil! Anda terdeteksi di {$lokasi_terdeteksi->nama_lokasi} (Jarak: {$jarak_asli} Meter)."
                    ]);
                }
            } catch (\yii\db\IntegrityException $e) {
                return $this->asJson([
                    'status' => 'warning',
                    'message' => 'Anda sudah tercatat absen untuk hari ini.'
                ]);
            }

            return $this->asJson([
                'status' => 'error', 
                'message' => 'Terjadi kesalahan sistem saat menyimpan data absensi.'
            ]);
        }

        // Ambil jadwal mingguan guru untuk referensi jadwal lengkap
        $jadwalMingguan = Pengampu::find()
            ->with(['unit', 'kelas', 'mataPelajaran'])
            ->where(['guru_id' => $guru_id])
            ->orderBy([new \yii\db\Expression("CASE 
                WHEN LOWER(hari) = 'senin' THEN 1
                WHEN LOWER(hari) = 'selasa' THEN 2
                WHEN LOWER(hari) = 'rabu' THEN 3
                WHEN LOWER(hari) = 'kamis' THEN 4
                WHEN LOWER(hari) = 'jumat' THEN 5
                WHEN LOWER(hari) = 'sabtu' THEN 6
                WHEN LOWER(hari) = 'minggu' THEN 7
                ELSE 8 END"), 'waktu_mulai' => SORT_ASC])
            ->all();

        return $this->render('check-in', [
            'guru' => $guru,
            'namaHariIni' => $namaHariIni,
            'tanggalHariIni' => $tanggal_hari_ini,
            'jadwalHariIni' => $jadwalHariIni,
            'hasJadwal' => $hasJadwal,
            'isGpsAktif' => $isGpsAktif,
            'unitJadwalIds' => $unitJadwalIds,
            'unitAktifList' => $unitAktifList,
            'unitNonaktifList' => $unitNonaktifList,
            'cekAbsen' => $cekAbsen,
            'jadwalMingguan' => $jadwalMingguan,
        ]);
    }

    // =========================================================================
    // 🌟 ENDPOINT ABSEN PULANG (CHECK-OUT GPS GURU)
    // =========================================================================
    public function actionCheckOut()
    {
        date_default_timezone_set('Asia/Jakarta');
        $guru = $this->getCurrentGuru();
        if (!$guru) {
            return $this->asJson([
                'status' => 'error',
                'message' => 'Akses Ditolak! Akun Anda tidak terhubung dengan profil data Guru di sistem.'
            ]);
        }

        $tanggal_hari_ini = date('Y-m-d');
        $cekAbsen = AbsenHarian::find()
            ->where(['guru_id' => $guru->id, 'tanggal' => $tanggal_hari_ini])
            ->one();

        if (!$cekAbsen || $cekAbsen->jam_masuk === null || !in_array($cekAbsen->status, ['Hadir', 'Terlambat'], true)) {
            return $this->asJson([
                'status' => 'error',
                'message' => 'Anda belum melakukan Check-In (Absen Masuk) hari ini.'
            ]);
        }

        if (!empty($cekAbsen->jam_pulang)) {
            return $this->asJson([
                'status' => 'warning',
                'message' => "Anda sudah melakukan Absen Pulang hari ini pada pukul {$cekAbsen->jam_pulang} WIB."
            ]);
        }

        $gpsCheck = $this->validateGpsAndFindLocation(
            Yii::$app->request->post('lat'),
            Yii::$app->request->post('lng'),
            Yii::$app->request->post('accuracy')
        );
        if (!$gpsCheck['ok']) {
            return $this->asJson([
                'status' => 'error',
                'message' => $gpsCheck['message']
            ]);
        }

        $cekAbsen->jam_pulang = date('H:i:s');
        $cekAbsen->lat_pulang = (string)$gpsCheck['lat'];
        $cekAbsen->long_pulang = (string)$gpsCheck['lng'];

        if ($cekAbsen->save(false)) {
            return $this->asJson([
                'status' => 'success',
                'message' => "Absen Pulang Berhasil dicatat pada pukul {$cekAbsen->jam_pulang} WIB di {$gpsCheck['lokasi']->nama_lokasi} (Jarak: {$gpsCheck['jarak']} Meter)."
            ]);
        }

        return $this->asJson([
            'status' => 'error',
            'message' => 'Gagal menyimpan data Absen Pulang.'
        ]);
    }

    // =========================================================================
    // 🌟 HALAMAN MONITORING ABSENSI GURU (UNTUK ADMIN)
    // =========================================================================
    public function actionIndex()
    {
        date_default_timezone_set('Asia/Jakarta');
        $rawTanggal = (string)Yii::$app->request->get('tanggal', date('Y-m-d'));
        $tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTanggal) ? $rawTanggal : date('Y-m-d');

        $isSuperAdmin = $this->isGlobalAdmin();
        $userUnitId = $this->getAdminUnitId();

        // Cari tahu hari apa tanggal yang dipilih
        $hariMap = [
            'Sunday' => 'Minggu', 
            'Monday' => 'Senin', 
            'Tuesday' => 'Selasa', 
            'Wednesday' => 'Rabu', 
            'Thursday' => 'Kamis', 
            'Friday' => 'Jumat', 
            'Saturday' => 'Sabtu'
        ];
        $namaHariTanggal = $hariMap[date('l', strtotime($tanggal))] ?? 'Senin';

        $query = (new \yii\db\Query())
            ->select([
                'g.id as guru_id',
                'g.nip', 
                'g.nama_lengkap as nama_guru', 
                'a.jam_masuk', 
                'l.nama_lokasi', 
                'a.status',
                'a.keterangan_izin'
            ])
            ->from('guru g')
            ->leftJoin('absen_harian a', "g.id = a.guru_id AND a.tanggal = :tgl", [':tgl' => $tanggal])
            ->leftJoin('lokasi_absen l', 'a.lokasi_masuk_id = l.id')
            ->where(['g.status_aktif' => 1]);

        // 🌟 "dan juga guru yang absen pada hari itu adalah guru yang punya jadwal di hari itu (jadwal pelajaran )"
        // Filter daftar guru yang wajib absen: Hanya guru yang memiliki jadwal mengajar pada hari tersebut (mendukung Madin Malam)!
        $hariVariantsTanggal = self::getMatchingHariVariants($namaHariTanggal);
        $subQueryJadwal = (new \yii\db\Query())
            ->select('p.guru_id')
            ->from('pengampu p')
            ->where(['in', new \yii\db\Expression('LOWER(TRIM(p.hari))'), $hariVariantsTanggal]);

        $selectedUnitId = Yii::$app->request->get('unit_id');
        if (!$isSuperAdmin) {
            if ($userUnitId !== null) {
                $subQueryJadwal->andWhere(['p.unit_id' => $userUnitId]);
            }
        } else {
            if (!empty($selectedUnitId)) {
                $subQueryJadwal->andWhere(['p.unit_id' => (int)$selectedUnitId]);
            }
        }

        $query->andWhere(['IN', 'g.id', $subQueryJadwal]);

        $dataAbsen = $query->orderBy(['a.jam_masuk' => SORT_DESC, 'g.nama_lengkap' => SORT_ASC])->all();

        // Hitung Statistik Harian
        $totalGuru = count($dataAbsen);
        $totalHadir = 0;
        $totalIzinSakit = 0;
        
        foreach ($dataAbsen as $row) {
            if (in_array($row['status'], ['Hadir', 'Terlambat'], true)) {
                $totalHadir++;
            } elseif ($row['status'] == 'Izin' || $row['status'] == 'Sakit') {
                $totalIzinSakit++;
            }
        }
        $belumAbsen = $totalGuru - $totalHadir - $totalIzinSakit;

        // Ambil status GPS seluruh unit untuk Superadmin / Admin Unit
        $allUnits = UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
        $statusGpsUnits = [];
        foreach ($allUnits as $u) {
            $statusGpsUnits[$u->id] = $this->getUnitGpsStatus((int)$u->id);
        }

        return $this->render('index', [
            'dataAbsen' => $dataAbsen,
            'tanggal' => $tanggal,
            'namaHariTanggal' => $namaHariTanggal,
            'totalGuru' => $totalGuru,
            'totalHadir' => $totalHadir,
            'totalIzinSakit' => $totalIzinSakit, 
            'belumAbsen' => $belumAbsen,
            'userUnitId' => $userUnitId,
            'isSuperAdmin' => $isSuperAdmin,
            'allUnits' => $allUnits,
            'statusGpsUnits' => $statusGpsUnits,
            'selectedUnitId' => $selectedUnitId,
        ]);
    }

    // =========================================================================
    // 🌟 HALAMAN REKAPITULASI ABSENSI BULANAN (UNTUK ADMIN)
    // =========================================================================
    public function actionRekap()
    {
        $bulanInt = max(1, min(12, (int)Yii::$app->request->get('bulan', date('m'))));
        $tahun = max(2000, min(2100, (int)Yii::$app->request->get('tahun', date('Y'))));
        $unit_id = Yii::$app->request->get('unit_id', '');
        $q = trim((string) Yii::$app->request->get('q', ''));
        $status_filter = Yii::$app->request->get('status_filter', 'all');

        $bulan = str_pad((string)$bulanInt, 2, '0', STR_PAD_LEFT);

        $isSuperAdmin = $this->isGlobalAdmin();
        $userUnitId = $this->getAdminUnitId();

        $allUnits = UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
        $selectedUnitId = $isSuperAdmin ? ($unit_id !== '' && $unit_id !== 'all' ? (int) $unit_id : null) : $userUnitId;

        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate = date('Y-m-t', strtotime($startDate));

        $query = (new \yii\db\Query())
            ->select([
                'g.id', 
                'g.nip', 
                'g.nama_lengkap as nama_guru',
                'g.unit_id',
                'g.no_telepon',
                'g.foto',
                'u.nama_unit',
                new \yii\db\Expression("SUM(CASE WHEN a.status IN ('Hadir', 'Terlambat') THEN 1 ELSE 0 END) as total_hadir"),
                new \yii\db\Expression("SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) as total_izin"),
                new \yii\db\Expression("SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) as total_sakit"),
                new \yii\db\Expression("SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) as total_alpa")
            ])
            ->from('guru g')
            ->leftJoin('unit_pendidikan u', 'g.unit_id = u.id')
            ->leftJoin('absen_harian a', "g.id = a.guru_id AND a.tanggal >= :startDate AND a.tanggal <= :endDate", [
                ':startDate' => $startDate,
                ':endDate' => $endDate
            ])
            ->where(['g.status_aktif' => 1])
            ->groupBy(['g.id', 'g.nip', 'g.nama_lengkap', 'g.unit_id', 'g.no_telepon', 'g.foto', 'u.nama_unit'])
            ->orderBy(['g.nama_lengkap' => SORT_ASC]);

        if ($selectedUnitId !== null) {
            $query->andWhere([
                'or',
                ['g.unit_id' => $selectedUnitId],
                ['in', 'g.id', (new \yii\db\Query())->select('guru_id')->from('pengampu')->where(['unit_id' => $selectedUnitId])]
            ]);
        }

        if ($q !== '') {
            $isPgsql = Yii::$app->db->driverName === 'pgsql';
            $likeOp = $isPgsql ? 'ilike' : 'like';
            $query->andWhere(['or', [$likeOp, 'g.nama_lengkap', $q], [$likeOp, 'g.nip', $q]]);
        }

        $rawRekap = $query->all();

        $totalGuru = count($rawRekap);
        $totalHadirKumulatif = 0;
        $totalIzinKumulatif = 0;
        $totalSakitKumulatif = 0;
        $totalAlpaKumulatif = 0;
        $guruDisiplinTinggi = 0; // >= 90%
        $guruPerluPerhatian = 0; // has alpa or < 50%

        $dataRekap = [];
        foreach ($rawRekap as $row) {
            $row['total_hadir'] = (int)($row['total_hadir'] ?? 0);
            $row['total_izin'] = (int)($row['total_izin'] ?? 0);
            $row['total_sakit'] = (int)($row['total_sakit'] ?? 0);
            $row['total_alpa'] = (int)($row['total_alpa'] ?? 0);
            $row['total_rekam'] = $row['total_hadir'] + $row['total_izin'] + $row['total_sakit'] + $row['total_alpa'];
            
            $row['persentase'] = $row['total_rekam'] > 0 
                ? round(($row['total_hadir'] / $row['total_rekam']) * 100, 1) 
                : 0;

            $totalHadirKumulatif += $row['total_hadir'];
            $totalIzinKumulatif += $row['total_izin'];
            $totalSakitKumulatif += $row['total_sakit'];
            $totalAlpaKumulatif += $row['total_alpa'];

            if ($row['total_rekam'] > 0 && $row['persentase'] >= 90) {
                $guruDisiplinTinggi++;
            }
            if ($row['total_alpa'] > 0 || ($row['total_rekam'] > 0 && $row['persentase'] < 50)) {
                $guruPerluPerhatian++;
            }

            // Status filter check if applied
            if ($status_filter === 'disiplin' && ($row['total_rekam'] == 0 || $row['persentase'] < 90)) {
                continue;
            } elseif ($status_filter === 'cukup' && ($row['total_rekam'] == 0 || $row['persentase'] < 50 || $row['persentase'] >= 90)) {
                continue;
            } elseif ($status_filter === 'kurang' && ($row['total_rekam'] == 0 || $row['persentase'] >= 50)) {
                continue;
            } elseif ($status_filter === 'alpa' && $row['total_alpa'] == 0) {
                continue;
            }

            $dataRekap[] = $row;
        }

        $totalAktivitas = $totalHadirKumulatif + $totalIzinKumulatif + $totalSakitKumulatif + $totalAlpaKumulatif;
        $rataRataKehadiran = $totalAktivitas > 0 ? round(($totalHadirKumulatif / $totalAktivitas) * 100, 1) : 0;

        return $this->render('rekap', [
            'dataRekap' => $dataRekap,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'allUnits' => $allUnits,
            'selectedUnitId' => $selectedUnitId,
            'isSuperAdmin' => $isSuperAdmin,
            'q' => $q,
            'status_filter' => $status_filter,
            'totalGuru' => $totalGuru,
            'totalHadirKumulatif' => $totalHadirKumulatif,
            'totalIzinKumulatif' => $totalIzinKumulatif,
            'totalSakitKumulatif' => $totalSakitKumulatif,
            'totalAlpaKumulatif' => $totalAlpaKumulatif,
            'rataRataKehadiran' => $rataRataKehadiran,
            'guruDisiplinTinggi' => $guruDisiplinTinggi,
            'guruPerluPerhatian' => $guruPerluPerhatian,
        ]);
    }

    // =========================================================================
    // 🌟 EXPORT REKAPITULASI ABSENSI GURU (EXCEL / CSV)
    // =========================================================================
    public function actionExportRekap()
    {
        $bulanInt = max(1, min(12, (int)Yii::$app->request->get('bulan', date('m'))));
        $tahun = max(2000, min(2100, (int)Yii::$app->request->get('tahun', date('Y'))));
        $unit_id = Yii::$app->request->get('unit_id', '');
        $q = trim((string) Yii::$app->request->get('q', ''));
        $format = strtolower(trim((string) Yii::$app->request->get('format', 'excel')));
        $bulan = str_pad((string)$bulanInt, 2, '0', STR_PAD_LEFT);

        $bulanList = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $namaBulan = $bulanList[$bulan] ?? $bulan;

        $isSuperAdmin = $this->isGlobalAdmin();
        $userUnitId = $this->getAdminUnitId();

        $selectedUnitId = $isSuperAdmin ? ($unit_id !== '' && $unit_id !== 'all' ? (int) $unit_id : null) : $userUnitId;

        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate = date('Y-m-t', strtotime($startDate));

        $query = (new \yii\db\Query())
            ->select([
                'g.id', 
                'g.nip', 
                'g.nama_lengkap as nama_guru',
                'g.unit_id',
                'g.no_telepon',
                'u.nama_unit',
                new \yii\db\Expression("SUM(CASE WHEN a.status IN ('Hadir', 'Terlambat') THEN 1 ELSE 0 END) as total_hadir"),
                new \yii\db\Expression("SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) as total_izin"),
                new \yii\db\Expression("SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) as total_sakit"),
                new \yii\db\Expression("SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) as total_alpa")
            ])
            ->from('guru g')
            ->leftJoin('unit_pendidikan u', 'g.unit_id = u.id')
            ->leftJoin('absen_harian a', "g.id = a.guru_id AND a.tanggal >= :startDate AND a.tanggal <= :endDate", [
                ':startDate' => $startDate,
                ':endDate' => $endDate
            ])
            ->where(['g.status_aktif' => 1])
            ->groupBy(['g.id', 'g.nip', 'g.nama_lengkap', 'g.unit_id', 'g.no_telepon', 'u.nama_unit'])
            ->orderBy(['g.nama_lengkap' => SORT_ASC]);

        if ($selectedUnitId !== null) {
            $query->andWhere([
                'or',
                ['g.unit_id' => $selectedUnitId],
                ['in', 'g.id', (new \yii\db\Query())->select('guru_id')->from('pengampu')->where(['unit_id' => $selectedUnitId])]
            ]);
        }

        if ($q !== '') {
            $isPgsql = Yii::$app->db->driverName === 'pgsql';
            $likeOp = $isPgsql ? 'ilike' : 'like';
            $query->andWhere(['or', [$likeOp, 'g.nama_lengkap', $q], [$likeOp, 'g.nip', $q]]);
        }

        $dataRekap = $query->all();

        $namaUnitSelected = 'Semua Unit Pendidikan';
        if ($selectedUnitId !== null) {
            $uModel = UnitPendidikan::findOne($selectedUnitId);
            if ($uModel) {
                $namaUnitSelected = $uModel->nama_unit;
            }
        }

        if ($format === 'csv') {
            $filename = SecurityHelper::sanitizeDownloadFilename('Rekap_Absensi_Guru_' . $namaBulan . '_' . $tahun . '.csv', 'Rekap_Absensi_Guru.csv');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('X-Content-Type-Options: nosniff');
            
            $brand = User::getPesantrenBrand();
            $brandHeader = strtoupper((string)($brand['full'] ?? $brand['nama'] ?? 'PONDOK PESANTREN'));
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF");
            fputcsv($output, ['REKAPITULASI ABSENSI GPS GURU - ' . $brandHeader]);
            fputcsv($output, ['Periode: ' . $namaBulan . ' ' . $tahun, 'Unit: ' . SecurityHelper::sanitizeExcelCell($namaUnitSelected), 'Dicetak: ' . date('d-m-Y H:i') . ' WIB']);
            fputcsv($output, []);
            fputcsv($output, ['No', 'NIP', 'Nama Guru', 'Unit Pendidikan', 'Hadir (Hari)', 'Izin (Hari)', 'Sakit (Hari)', 'Alpa (Hari)', 'Total Rekam', 'Kehadiran (%)', 'Status Disiplin']);

            $no = 1;
            foreach ($dataRekap as $r) {
                $h = (int)($r['total_hadir'] ?? 0);
                $i = (int)($r['total_izin'] ?? 0);
                $s = (int)($r['total_sakit'] ?? 0);
                $a = (int)($r['total_alpa'] ?? 0);
                $tot = $h + $i + $s + $a;
                $pct = $tot > 0 ? round(($h / $tot) * 100, 1) : 0;
                $statusTxt = $tot == 0 ? 'Belum Ada Data' : ($pct >= 90 ? 'Sangat Baik' : ($pct >= 75 ? 'Baik' : ($pct >= 50 ? 'Cukup' : 'Perlu Evaluasi')));

                fputcsv($output, [
                    $no++,
                    SecurityHelper::sanitizeExcelCell($r['nip'] ?: '-'),
                    SecurityHelper::sanitizeExcelCell($r['nama_guru'] ?? ''),
                    SecurityHelper::sanitizeExcelCell($r['nama_unit'] ?: 'Pusat / Umum'),
                    $h,
                    $i,
                    $s,
                    $a,
                    $tot,
                    $pct . '%',
                    $statusTxt
                ]);
            }
            fclose($output);
            exit();
        } else {
            $filename = SecurityHelper::sanitizeDownloadFilename('Rekap_Absensi_Guru_' . $namaBulan . '_' . $tahun . '.xls', 'Rekap_Absensi_Guru.xls');
            header("Content-Type: application/vnd.ms-excel; charset=utf-8");
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header("Cache-Control: max-age=0");
            header("X-Content-Type-Options: nosniff");

            return $this->renderPartial('export_excel', [
                'dataRekap' => $dataRekap,
                'namaBulan' => $namaBulan,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'namaUnitSelected' => $namaUnitSelected,
            ]);
        }
    }

    // =========================================================================
    // 🌟 FUNGSI PENGAJUAN IZIN / SAKIT GURU VIA HP
    // =========================================================================
    public function actionAjukanIzin()
    {
        if (Yii::$app->request->isPost) {
            date_default_timezone_set('Asia/Jakarta');
            $guru = $this->getCurrentGuru();
            
            if (!$guru) {
                return $this->asJson(['status' => 'error', 'message' => 'Akun Anda tidak valid.']);
            }
            
            $guru_id = $guru->id;
            $tanggal_hari_ini = date('Y-m-d');
            $hariMap = [
                'Sunday' => 'Minggu', 
                'Monday' => 'Senin', 
                'Tuesday' => 'Selasa', 
                'Wednesday' => 'Rabu', 
                'Thursday' => 'Kamis', 
                'Friday' => 'Jumat', 
                'Saturday' => 'Sabtu'
            ];
            $namaHariIni = $hariMap[date('l')] ?? 'Senin';

            // Validasi apakah guru memiliki jadwal mengajar hari ini (mendukung Madin Malam)
            $hariVariants = self::getMatchingHariVariants($namaHariIni);
            $hasJadwal = Pengampu::find()
                ->where(['guru_id' => $guru_id])
                ->andWhere(['in', new \yii\db\Expression('LOWER(TRIM(hari))'), $hariVariants])
                ->exists();

            if (!$hasJadwal) {
                return $this->asJson([
                    'status' => 'error', 
                    'message' => "Pengajuan izin hanya dapat diajukan pada hari di mana Anda memiliki jadwal mengajar ({$namaHariIni} tidak ada jadwal mengajar)."
                ]);
            }

            $cekAbsen = AbsenHarian::find()->where(['guru_id' => $guru_id, 'tanggal' => $tanggal_hari_ini])->one();
            if ($cekAbsen) {
                return $this->asJson(['status' => 'warning', 'message' => 'Anda sudah merekam kehadiran atau pengajuan izin hari ini!']);
            }

            // SEC-14: Strict whitelist prevents forging 'Hadir' status via actionAjukanIzin (GPS bypass)
            $status_izin = trim((string)Yii::$app->request->post('status_izin', ''));
            if (!in_array($status_izin, ['Izin', 'Sakit'], true)) {
                return $this->asJson(['status' => 'error', 'message' => 'Status pengajuan tidak valid. Pilih Izin atau Sakit.']);
            }
            $keterangan = trim((string)Yii::$app->request->post('keterangan', ''));

            $absenBaru = new AbsenHarian();
            $absenBaru->guru_id = $guru_id;
            $absenBaru->tanggal = $tanggal_hari_ini;
            $absenBaru->jam_masuk = date('H:i:s'); 
            $absenBaru->status = $status_izin;
            $absenBaru->keterangan_izin = $keterangan;
            
            if ($absenBaru->save(false)) {
                return $this->asJson([
                    'status' => 'success', 
                    'message' => 'Pengajuan ' . $status_izin . ' berhasil dicatat oleh sistem.'
                ]);
            } else {
                return $this->asJson(['status' => 'error', 'message' => 'Gagal menyimpan data pengajuan.']);
            }
        }
        return $this->asJson(['status' => 'error', 'message' => 'Metode permintaan tidak valid.']);
    }

    // =========================================================================
    // 🌟 HALAMAN DETAIL RIWAYAT ABSEN PER GURU
    // =========================================================================
    public function actionDetail($id, $bulan = null, $tahun = null)
    {
        $id = (int)$id;
        $bulanInt = max(1, min(12, (int)($bulan ?: Yii::$app->request->get('bulan', date('m')))));
        $tahun = max(2000, min(2100, (int)($tahun ?: Yii::$app->request->get('tahun', date('Y')))));
        $bulan = str_pad((string)$bulanInt, 2, '0', STR_PAD_LEFT);

        $guru = Guru::findOne($id);
        if (!$guru) {
            throw new NotFoundHttpException("Data Guru tidak ditemukan.");
        }

        $user = Yii::$app->user->identity;
        $isSuperAdmin = $this->isGlobalAdmin();

        // SEC-14 / SEC-20: Strict ownership & unit check
        if (!$isSuperAdmin) {
            if ($user->isUnitAdmin() || $user->isKepala()) {
                $userUnitId = $this->getAdminUnitId();
                $teachesInUnit = Pengampu::find()->where(['guru_id' => $id, 'unit_id' => $userUnitId])->exists();
                if ($userUnitId <= 0 || ((int)$guru->unit_id !== $userUnitId && !$teachesInUnit)) {
                    throw new ForbiddenHttpException("Akses ditolak. Anda hanya dapat melihat riwayat absensi guru pada unit pendidikan Anda.");
                }
            } else {
                $myGuru = $this->getCurrentGuru();
                if (!$myGuru || (int)$myGuru->id !== $id) {
                    throw new ForbiddenHttpException("Anda hanya diperbolehkan melihat riwayat absensi Anda sendiri.");
                }
            }
        }

        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate = date('Y-m-t', strtotime($startDate));

        $dataHarian = (new \yii\db\Query())
            ->select([
                'a.id',
                'a.tanggal',
                'a.jam_masuk',
                'a.jam_pulang',
                'a.lat_masuk',
                'a.long_masuk',
                'a.lat_pulang',
                'a.long_pulang',
                'a.status',
                'a.keterangan_izin',
                'l.nama_lokasi',
                'l.radius_meter'
            ])
            ->from('absen_harian a')
            ->leftJoin('lokasi_absen l', 'a.lokasi_masuk_id = l.id')
            ->where(['a.guru_id' => $id])
            ->andWhere(['between', 'a.tanggal', $startDate, $endDate])
            ->orderBy(['a.tanggal' => SORT_DESC])
            ->all();

        // Hitung statistik bulanan guru ini
        $statHadir = 0;
        $statIzin = 0;
        $statSakit = 0;
        $statAlpa = 0;
        foreach ($dataHarian as $dh) {
            $st = $dh['status'] ?? '';
            if (in_array($st, ['Hadir', 'Terlambat'], true)) $statHadir++;
            elseif ($st === 'Izin') $statIzin++;
            elseif ($st === 'Sakit') $statSakit++;
            elseif ($st === 'Alpa') $statAlpa++;
        }
        $statTotal = $statHadir + $statIzin + $statSakit + $statAlpa;
        $persenHadir = $statTotal > 0 ? round(($statHadir / $statTotal) * 100, 1) : 0;

        // Jadwal Mengajar Guru
        $jadwalMengajar = Pengampu::find()
            ->with(['unit', 'kelas', 'mataPelajaran'])
            ->where(['guru_id' => $id])
            ->orderBy([new \yii\db\Expression("CASE 
                WHEN LOWER(hari) = 'senin' THEN 1
                WHEN LOWER(hari) = 'selasa' THEN 2
                WHEN LOWER(hari) = 'rabu' THEN 3
                WHEN LOWER(hari) = 'kamis' THEN 4
                WHEN LOWER(hari) = 'jumat' THEN 5
                WHEN LOWER(hari) = 'sabtu' THEN 6
                WHEN LOWER(hari) = 'minggu' THEN 7
                ELSE 8 END"), 'waktu_mulai' => SORT_ASC])
            ->all();

        return $this->render('detail', [
            'guru' => $guru,
            'dataHarian' => $dataHarian,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'statHadir' => $statHadir,
            'statIzin' => $statIzin,
            'statSakit' => $statSakit,
            'statAlpa' => $statAlpa,
            'statTotal' => $statTotal,
            'persenHadir' => $persenHadir,
            'jadwalMengajar' => $jadwalMengajar,
        ]);
    }

    // =========================================================================
    // 🌟 FUNGSI SAKLAR ON/OFF SISTEM ABSENSI GPS PER UNIT / MASSAL
    // =========================================================================
    public function actionToggleStatus($unit_id = null, $action = null)
    {
        $isSuperAdmin = $this->isGlobalAdmin();
        $unit_id = $unit_id ?? Yii::$app->request->post('unit_id');
        $action = strtolower(trim((string)($action ?? Yii::$app->request->post('action', ''))));

        $allUnits = UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();

        // 🌟 1. SUPERADMIN: MENGHIDUPKAN ATAU MEMATIKAN SELURUH UNIT SEKALIGUS
        if ($isSuperAdmin && $unit_id === 'all') {
            if ($action === 'on') {
                $targetStatus = 'ON';
            } elseif ($action === 'off') {
                $targetStatus = 'OFF';
            } else {
                // Default toggle: Cek jika ada yang masih ON, maka matikan semua. Jika semua OFF, hidupkan semua.
                $hasOn = false;
                foreach ($allUnits as $u) {
                    if ($this->getUnitGpsStatus((int)$u->id) === 'ON') {
                        $hasOn = true;
                        break;
                    }
                }
                $targetStatus = $hasOn ? 'OFF' : 'ON';
            }

            foreach ($allUnits as $u) {
                $this->setUnitGpsStatus((int)$u->id, $targetStatus);
            }

            $pesan = ($targetStatus === 'ON') 
                ? "✅ Berhasil <b>MENGAKTIFKAN / MEMBUKA</b> seluruh sistem Absensi GPS untuk SEMUA unit sekolah!" 
                : "🛑 Berhasil <b>MENONAKTIFKAN / MENUTUP</b> seluruh sistem Absensi GPS untuk SEMUA unit sekolah!";

            if (Yii::$app->request->isAjax) {
                return $this->asJson(['status' => 'success', 'message' => strip_tags($pesan), 'targetStatus' => $targetStatus]);
            }

            Yii::$app->session->setFlash($targetStatus === 'ON' ? 'success' : 'warning', $pesan);
            return $this->redirect(SecurityHelper::safeRedirectBack(['/absensi/index']));
        }

        // 🌟 2. JIKA BUKAN SUPERADMIN, KUNCI HANYA UNTUK UNIT ADMIN ITU SENDIRI
        if (!$isSuperAdmin) {
            $unitIdInt = (int)$this->getAdminUnitId();
        } else {
            $unitIdInt = (int)$unit_id;
            if ($unitIdInt <= 0) {
                $unitIdInt = 1;
            }
        }

        if ($unitIdInt <= 0) {
            Yii::$app->session->setFlash('error', 'Gagal mengubah status: Parameter Unit ID tidak valid!');
            return $this->redirect(SecurityHelper::safeRedirectBack(['/absensi/index']));
        }

        // Simpan saklar di tabel app_setting (aman dari Path Traversal)
        $statusSaatIni = $this->getUnitGpsStatus($unitIdInt);
        if ($action === 'on') {
            $statusBaru = 'ON';
        } elseif ($action === 'off') {
            $statusBaru = 'OFF';
        } else {
            $statusBaru = ($statusSaatIni === 'ON') ? 'OFF' : 'ON';
        }

        $this->setUnitGpsStatus($unitIdInt, $statusBaru);

        $unit = UnitPendidikan::findOne($unitIdInt);
        $namaUnit = Html::encode($unit ? $unit->nama_unit : "Unit {$unitIdInt}");

        $pesan = ($statusBaru === 'ON') 
            ? "✅ Sistem Absensi GPS untuk <b>{$namaUnit}</b> berhasil DIAKTIFKAN / DIBUKA!" 
            : "🛑 Sistem Absensi GPS untuk <b>{$namaUnit}</b> berhasil DINONAKTIFKAN / DITUTUP!";
            
        if (Yii::$app->request->isAjax) {
            return $this->asJson(['status' => 'success', 'message' => strip_tags($pesan), 'statusBaru' => $statusBaru, 'unit_id' => $unitIdInt]);
        }

        Yii::$app->session->setFlash($statusBaru === 'ON' ? 'success' : 'warning', $pesan);
        return $this->redirect(SecurityHelper::safeRedirectBack(['/absensi/index']));
    }

    // =========================================================================
    // 🌟 THE MASTERPIECE: MESIN GENERATE "SMART ALPA" BERDASARKAN JADWAL 🌟
    // =========================================================================
    public function actionGenerateAlpa()
    {
        date_default_timezone_set('Asia/Jakarta');
        $tanggalHariIni = date('Y-m-d');
        
        // 1. Cari tau hari ini tuh hari apa?
        $hariMap = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $hariIniNama = $hariMap[date('l')];

        // 2. Filter Lintas Unit untuk Admin yang Mengeksekusi
        $isSuperAdmin = $this->isGlobalAdmin();
        $userUnitId = $this->getAdminUnitId();

        // 3. SMART FILTER: Cari Guru AKTIF yang PUNYA JADWAL NGAJAR HARI INI (mendukung Madin Malam)
        $hariVariants = self::getMatchingHariVariants($hariIniNama);
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        $queryJadwal = Pengampu::find()
            ->alias('p')
            ->innerJoin('guru g', 'g.id = p.guru_id')
            ->with(['kelas'])
            ->where(['g.status_aktif' => 1])
            ->andWhere(['in', new \yii\db\Expression('LOWER(TRIM(p.hari))'), $hariVariants]);
            
        if (!$isSuperAdmin) {
            if ($userUnitId === null || $userUnitId <= 0) {
                throw new ForbiddenHttpException('Unit pendidikan akun Anda tidak valid.');
            }
            $queryJadwal->andWhere(['p.unit_id' => $userUnitId]);
        }
        
        $semuaJadwalHariIni = $queryJadwal->all();
        $guruWajibIds = [];
        foreach ($semuaJadwalHariIni as $jdw) {
            // Jangan tandai guru Alpa jika seluruh jadwalnya sedang dalam PeriodeLibur aktif
            $katLibur = ((int)$jdw->unit_id === $pesantrenUnitId)
                ? PeriodeLibur::KATEGORI_MADIN_PONDOK
                : PeriodeLibur::KATEGORI_SEKOLAH;
            $tingkat = $jdw->kelas ? $jdw->kelas->getTingkat() : null;
            if (PeriodeLibur::getLiburAktif($tanggalHariIni, $katLibur, $jdw->unit_id, $jdw->kelas_id, $tingkat) !== null) {
                continue;
            }
            $guruWajibIds[(int)$jdw->guru_id] = true;
        }

        $jumlahGuruDihukum = 0;

        foreach (array_keys($guruWajibIds) as $id_guru) {
            // 4. Cek apakah Guru ini SUDAH ABSEN (Hadir/Terlambat/Izin/Sakit/Alpa) hari ini?
            $sudahAbsen = AbsenHarian::find()
                ->where(['guru_id' => $id_guru, 'tanggal' => $tanggalHariIni])
                ->exists();

            // 5. JIKA BELUM ABSEN -> TEMBAK ALPA (jam_masuk dibiarkan NULL)!
            if (!$sudahAbsen) {
                $absenAlpa = new AbsenHarian();
                $absenAlpa->guru_id = $id_guru;
                $absenAlpa->tanggal = $tanggalHariIni;
                $absenAlpa->jam_masuk = null;
                $absenAlpa->status = 'Alpa';
                $absenAlpa->keterangan_izin = 'Ditutup Otomatis (Tidak Check-In GPS di Hari Mengajar)';
                $absenAlpa->save(false);

                $jumlahGuruDihukum++;
            }
        }

        if ($jumlahGuruDihukum > 0) {
            Yii::$app->session->setFlash('success', "Proses Selesai! Sebanyak <b>{$jumlahGuruDihukum} Guru</b> yang memiliki jadwal mengajar hari ini namun tidak Check-In, telah ditandai ALPA.");
        } else {
            Yii::$app->session->setFlash('info', "Aman! Semua guru yang memiliki jadwal mengajar hari ini sudah melakukan Check-In / Izin / Sakit.");
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }
}