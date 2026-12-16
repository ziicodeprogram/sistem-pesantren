<?php

namespace backend\controllers;

use Yii;
use common\models\SesiAbsensi;
use backend\models\SesiAbsensiSearch;
use common\models\Santri;
use common\models\Presensi;
use common\models\User;
use common\components\SecurityHelper;
use common\components\WhatsappHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\helpers\Html;

class SesiAbsensiController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => [
                            'portal-guru', 'index', 'view', 'create', 'update',
                            'mulai-kelas', 'input-sakit-izin', 'tutup-kelas', 'scan', 'scan-kelas', 'tandai-manual',
                            'view-sesi', 'proses-scan', 'input-nilai', 'catatan-wali',
                            'prestasi', 'hapus-prestasi', 'input-kepribadian', 'ruang-wali',
                            'catatan-madin', 'input-prestasi', 'catatan-wali-madin', 'pusat-cetak',
                            'detail-kegiatan', 'rekap-guru', 'detail-mengajar',
                        ],
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return $user && $user->isGuru();
                        }
                    ],
                    // 🛡️ RULE AKSES KHUSUS BENDAHARA & KEPALA (REKAP KBM GURU & DETAIL MENGAJAR)
                    [
                        'allow' => true,
                        'actions' => ['rekap-guru', 'detail-mengajar'],
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return $user && ($user->isBendahara() || $user->isKepala());
                        }
                    ],
                    // 🛡️ RULE AKSES PETUGAS ASRAMA, DAPUR & KEAMANAN (HANYA SCAN & MONITORING SESI PESANTREN)
                    [
                        'allow' => true,
                        'actions' => [
                            'index', 'view', 'view-sesi', 'create', 'update',
                            'scan', 'scan-kelas', 'proses-scan', 'scan-standby', 'proses-standby',
                            'mulai-kelas', 'tutup-kelas', 'tandai-manual',
                        ],
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return $user && ($user->isPetugasAsrama() || $user->isDapur() || $user->isKeamanan());
                        }
                    ],
                    // 🛡️ RULE AKSES SUPERADMIN, PENGASUH & ADMIN UNIT
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return $user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin());
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => \yii\filters\VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'hapus-prestasi' => ['POST'],
                    'tandai-manual' => ['POST'],
                    'mulai-kelas' => ['POST'],
                    'tutup-kelas' => ['POST'],
                    'proses-scan' => ['POST'],
                    'proses-standby' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        // 🌟 JALANKAN DUA MESIN AUTOPILOT (THROTTLED VIA CACHE & SKIP AJAX) 🌟
        if (!Yii::$app->request->isAjax) {
            $cache = Yii::$app->cache;
            $cacheKey = 'sesi_absensi_autopilot_last_run';
            if (!$cache || $cache->get($cacheKey) === false) {
                if ($cache) {
                    $cache->set($cacheKey, time(), 300);
                }
                $this->autoBukaSesiRutinan();
                $this->autoTutupSesiKadaluarsa();
            }
        }
        return true;
    }

    protected function resolveCurrentGuru()
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            return null;
        }
        $guru = \common\models\Guru::find()->where(['user_id' => $user->id])->one();
        if (!$guru && !empty($user->username)) {
            $guru = \common\models\Guru::find()->where(['nip' => $user->username])->one();
        }
        if (!$guru && isset($user->guru_id) && $user->guru_id) {
            $guru = \common\models\Guru::findOne($user->guru_id);
        }
        return $guru;
    }

    protected function verifyWaliOrUnitSantriAccess(Santri $santri)
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            throw new ForbiddenHttpException('Silakan login terlebih dahulu.');
        }
        if ($user->isSuperAdmin() || $user->isPengasuh()) {
            return true;
        }
        if ($user->isGuru()) {
            $guru = $this->resolveCurrentGuru();
            if (!$guru) {
                throw new ForbiddenHttpException('Akun guru Anda belum terhubung dengan data guru.');
            }
            $kelasQuery = \common\models\Kelas::find();
            if ((new \common\models\Kelas())->hasAttribute('wali_kelas_id')) {
                $kelasQuery->andWhere(['wali_kelas_id' => $guru->id]);
            } elseif ((new \common\models\Kelas())->hasAttribute('guru_id')) {
                $kelasQuery->andWhere(['guru_id' => $guru->id]);
            } else {
                $kelasQuery->andWhere('1=0');
            }
            $kelasIds = array_map('intval', $kelasQuery->select('id')->column());
            if (in_array((int)$santri->kelas_id, $kelasIds, true) || in_array((int)$santri->kelas_madin_id, $kelasIds, true)) {
                return true;
            }
            throw new ForbiddenHttpException('Anda bukan wali kelas dari santri ini.');
        }
        if ($user->isUnitAdmin()) {
            $userUnitId = $user->getMappedUnitId();
            $pesantrenUnitId = User::resolvePesantrenUnitId();
            if ($userUnitId !== null && $userUnitId > 0) {
                if ((int)$userUnitId === $pesantrenUnitId && ((int)$santri->unit_id === $pesantrenUnitId || !empty($santri->kelas_madin_id))) {
                    return true;
                }
                if ((int)$santri->unit_id === (int)$userUnitId) {
                    return true;
                }
            }
        }
        throw new ForbiddenHttpException('Anda tidak memiliki hak akses terhadap data santri ini.');
    }

    public static function cekKesesuaianHari($hariJadwal, $hariIni)
    {
        $hariJadwal = strtolower(trim((string)$hariJadwal));
        $hariIni = strtolower(trim((string)$hariIni));

        if (empty($hariJadwal)) {
            return true;
        }

        if ($hariJadwal === 'setiap hari') {
            return true;
        }

        if ($hariJadwal === 'senin - jumat' && in_array($hariIni, ['senin', 'selasa', 'rabu', 'kamis', 'jumat'])) {
            return true;
        }

        if ($hariJadwal === 'sabtu - minggu' && in_array($hariIni, ['sabtu', 'minggu'])) {
            return true;
        }

        $mapHari = [
            '1' => ['senin'], 'monday' => ['senin'], 'senin' => ['senin'],
            '2' => ['selasa'], 'tuesday' => ['selasa'], 'selasa' => ['selasa'],
            '3' => ['rabu'], 'wednesday' => ['rabu'], 'rabu' => ['rabu'],
            '4' => ['kamis'], 'thursday' => ['kamis'], 'kamis' => ['kamis'],
            '5' => ['jumat'], 'friday' => ['jumat'], 'jumat' => ['jumat'], "jum'at" => ['jumat'], "jum`at" => ['jumat'],
            '6' => ['sabtu'], 'saturday' => ['sabtu'], 'sabtu' => ['sabtu'],
            '7' => ['minggu'], 'sunday' => ['minggu'], 'minggu' => ['minggu'], 'ahad' => ['minggu'],
            // Pesantren / Madin Malam schedules (Fleksibel: Jumat/Sabtu malam dll)
            'malam sabtu' => ['jumat', 'sabtu'],
            'malam ahad' => ['sabtu', 'minggu'],
            'malam senin' => ['minggu', 'senin'],
            'malam selasa' => ['senin', 'selasa'],
            'malam rabu' => ['selasa', 'rabu'],
            'malam kamis' => ['rabu', 'kamis'],
            'malam jumat' => ['kamis', 'jumat'],
            "malam jum'at" => ['kamis', 'jumat'],
        ];

        if (isset($mapHari[$hariJadwal])) {
            return in_array($hariIni, $mapHari[$hariJadwal]);
        }

        return ($hariJadwal === $hariIni);
    }

    // =========================================================================
    // 🌟 JANTUNG 1: BUKA OTOMATIS SESI ABSENSI (KETIKA SUDAH DI WAKTUNYA)
    // =========================================================================
    protected function autoBukaSesiRutinan()
    {
        date_default_timezone_set('Asia/Jakarta');

        // Sinkronisasi otomatis sesi Makan (per Dapur) & Jamaah 5 Waktu (per Komplek)
        // sesuai jadwal yang dapat disesuaikan pada Portal Absensi Terpadu
        if (class_exists('\common\components\PortalAbsensiService')) {
            \common\components\PortalAbsensiService::syncSesiOtomatis();
        }

        $waktuSekarang = date('H:i:s');
        $tanggalSekarang = date('Y-m-d');
        
        $hariMap = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $hariIniNama = $hariMap[date('l')];

        // Tarik semua sesi rutinan non-KBM yang berstatus standby (0).
        // CATATAN PENTING: Sesi KBM Sekolah & Madin (pengampu_id IS NOT NULL)
        // hanya boleh aktif setelah Guru Pengampu menekan "Mulai Kelas" di Portal Guru!
        $sesiStandby = \common\models\SesiAbsensi::find()
            ->where(['status_aktif' => 0])
            ->andWhere(['is', 'pengampu_id', null])
            ->andWhere(['or', ['tanggal' => $tanggalSekarang], ['is', 'tanggal', null]])
            ->all();

        foreach ($sesiStandby as $sesi) {
            if (empty($sesi->waktu_mulai) || empty($sesi->waktu_selesai)) {
                continue;
            }

            // 🛑 SISTEM ISTIRAHAT LIBURAN:
            // Jika hari ini sedang masa libur (sekolah atau madin/pondok sesuai kategori sesi), istirahatkan!
            if ($sesi->isLibur($tanggalSekarang)) {
                continue;
            }

            $hariCocok = false;
            if (!empty($sesi->tanggal)) {
                if ($sesi->tanggal == $tanggalSekarang) {
                    $hariCocok = true;
                }
            } elseif (!empty($sesi->hari_rutinan)) {
                if (self::cekKesesuaianHari($sesi->hari_rutinan, $hariIniNama)) {
                    $hariCocok = true;
                }
            }

            if ($hariCocok) {
                $lintasMalam = ($sesi->waktu_selesai < $sesi->waktu_mulai);
                $diDalamWaktuBuka = false;
                if ($lintasMalam) {
                    if ($waktuSekarang >= $sesi->waktu_mulai || $waktuSekarang <= $sesi->waktu_selesai) {
                        $diDalamWaktuBuka = true;
                    }
                } else {
                    if ($waktuSekarang >= $sesi->waktu_mulai && $waktuSekarang <= $sesi->waktu_selesai) {
                        $diDalamWaktuBuka = true;
                    }
                }

                // Sesi otomatis aktif jika memang sudah tepat di jam pelajarannya/kegiatannya!
                if ($diDalamWaktuBuka) {
                    $sesi->status_aktif = 1;
                    $sesi->save(false);
                }
            }
        }
    }
    public function actionIndex()
    {
        $searchModel = new SesiAbsensiSearch();
        $dataProvider = $searchModel->search(\Yii::$app->request->queryParams);

        $liburAktifSekolah = \common\models\PeriodeLibur::getLiburAktif(null, \common\models\PeriodeLibur::KATEGORI_SEKOLAH);
        $liburAktifPondok  = \common\models\PeriodeLibur::getLiburAktif(null, \common\models\PeriodeLibur::KATEGORI_MADIN_PONDOK);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'liburAktifSekolah' => $liburAktifSekolah,
            'liburAktifPondok' => $liburAktifPondok,
        ]);
    }

    public function actionViewSesi($id)
    {
        try {
            $model = $this->findModel($id);
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', 'Sesi absensi tidak ditemukan atau akses ditolak.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => \common\models\Presensi::find()->where(['sesi_id' => $model->id])->orderBy(['waktu_scan' => SORT_DESC]),
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('view-sesi', [
            'model' => $model,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        $model = $this->findModel($id);
        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => \common\models\Presensi::find()->where(['sesi_id' => $id])->orderBy(['waktu_scan' => SORT_DESC]),
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('view', [
            'model' => $model,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCreate()
    {
        $model = new \common\models\SesiAbsensi(); 
        $model->status_aktif = 1;

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $user = Yii::$app->user->identity;

                if ($user && $user->isGuru()) {
                    $guru = $this->resolveCurrentGuru();
                    if (!$guru) {
                        throw new ForbiddenHttpException('Akun guru Anda belum terhubung dengan data guru.');
                    }
                    $model->kategori = 'Akademik';
                    if (empty($model->pengampu_id)) {
                        throw new ForbiddenHttpException('Guru hanya dapat membuat sesi Akademik dari jadwal mengajar (Pengampu) miliknya sendiri.');
                    }
                    $pengampuGuru = \common\models\Pengampu::findOne($model->pengampu_id);
                    if (!$pengampuGuru || (int)$pengampuGuru->guru_id !== (int)$guru->id) {
                        throw new ForbiddenHttpException('Anda hanya dapat membuat sesi untuk jadwal mengajar Anda sendiri.');
                    }
                    $model->unit_id = $pengampuGuru->unit_id;
                } elseif ($user && !$user->isSuperAdmin() && !$user->isPengasuh()) {
                    $mappedUnitId = $user->getMappedUnitId();
                    if ($mappedUnitId !== null && $mappedUnitId > 0) {
                        $model->unit_id = $mappedUnitId;
                    }
                    if ($user->isPetugasAsrama() || $user->isDapur() || $user->isKeamanan()) {
                        if (!in_array($model->kategori, ['Makan', 'Jamaah', 'Pesantren', 'Kajian'], true)) {
                            $model->kategori = $user->isDapur() ? 'Makan' : 'Jamaah';
                        }
                    }
                }

                // 🌟 JIKA SESI PESANTREN / MAKAN / JAMAAH DAN UNIT_ID KOSONG, TETAPKAN KE UNIT PESANTREN/MADIN 🌟
                if (in_array($model->kategori, ['Makan', 'Jamaah', 'Pesantren', 'Kajian']) && empty($model->unit_id)) {
                    $model->unit_id = User::resolvePesantrenUnitId();
                }

                if ($model->kategori === 'Akademik' && !empty($model->pengampu_id)) {
                    $pengampu = \common\models\Pengampu::findOne($model->pengampu_id);
                    if ($pengampu) {
                        if ($user && $user->isGuru()) {
                            $guru = $this->resolveCurrentGuru();
                            if (!$guru || (int)$pengampu->guru_id !== (int)$guru->id) {
                                throw new ForbiddenHttpException('Anda hanya dapat membuat sesi untuk jadwal mengajar Anda sendiri.');
                            }
                            $model->unit_id = $pengampu->unit_id;
                        } elseif ($user && $user->isUnitAdmin()) {
                            $userUnitId = $user->getMappedUnitId();
                            if ($userUnitId === null || $userUnitId <= 0 || (int)$pengampu->unit_id !== (int)$userUnitId) {
                                throw new ForbiddenHttpException('Anda hanya dapat membuat sesi untuk pengampu di unit Anda.');
                            }
                        }
                        $namaMapel = $pengampu->mataPelajaran->nama_mapel ?? 'Mapel';
                        $namaKelas = $pengampu->kelas->nama_kelas ?? 'Kelas';
                        $model->nama_sesi = "KBM: $namaMapel ($namaKelas)";
                        $model->tanggal = null; 
                        $model->hari_rutinan = $pengampu->hari;
                        $model->waktu_mulai = $pengampu->waktu_mulai;
                        $model->waktu_selesai = $pengampu->waktu_selesai;
                        $model->status_aktif = 1; 
                    }
                } else {
                    if (empty($model->tanggal) && empty($model->hari_rutinan)) {
                        $model->tanggal = date('Y-m-d');
                    }
                }

                // 🌟 JIKA SESI MAKAN, WAJIB PILIH DAPUR & SINKRONKAN LABEL TARGET KE NAMA DAPUR 🌟
                if ($model->kategori === 'Makan') {
                    if (empty($model->dapur_id)) {
                        Yii::$app->session->setFlash('error', '⚠️ Sesi kategori Makan WAJIB memilih Lokasi Dapur Penyelenggara!');
                        return $this->render('create', ['model' => $model]);
                    }
                    $dapur = \common\models\Dapur::findOne($model->dapur_id);
                    if ($dapur) {
                        $model->komplek_target = $dapur->nama_dapur;
                    }
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', 'Ajaib! Sesi Absensi berhasil dibuat.');
                    return $this->redirect(['view', 'id' => $model->id]);
                } else {
                    Yii::$app->session->setFlash('error', '🚨 GAGAL MENYIMPAN ke Database!');
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldUnitId = $model->unit_id;

        if (Yii::$app->request->isPost) {
            if ($model->load(Yii::$app->request->post())) {
                $user = Yii::$app->user->identity;
                if ($user && !$user->isSuperAdmin() && !$user->isPengasuh()) {
                    $mappedUnitId = $user->getMappedUnitId();
                    $model->unit_id = $oldUnitId ?: (($mappedUnitId !== null && $mappedUnitId > 0) ? $mappedUnitId : User::resolvePesantrenUnitId());
                }

                // 🌟 JIKA SESI MAKAN, WAJIB PILIH DAPUR & SINKRONKAN LABEL TARGET KE NAMA DAPUR 🌟
                if ($model->kategori === 'Makan') {
                    if (empty($model->dapur_id)) {
                        Yii::$app->session->setFlash('error', '⚠️ Sesi kategori Makan WAJIB memilih Lokasi Dapur Penyelenggara!');
                        return $this->render('update', ['model' => $model]);
                    }
                    $dapur = \common\models\Dapur::findOne($model->dapur_id);
                    if ($dapur) {
                        $model->komplek_target = $dapur->nama_dapur;
                    }
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', 'Data sesi berhasil diperbarui!');
                    return $this->redirect(['view', 'id' => $model->id]);
                } else {
                    Yii::$app->session->setFlash('error', 'Sistem gagal menyimpan perubahan.');
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        $user = Yii::$app->user->identity;
        if (!$user || $user->isGuru() || $user->isDapur() || $user->isKeamanan() || $user->isPetugasAsrama()) {
            throw new ForbiddenHttpException('Anda tidak memiliki izin untuk menghapus sesi absensi.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $model = $this->findModel($id);
            $judul = Html::encode($model->nama_sesi ?? 'Sesi Absensi');
            // Bersihkan data presensi yang terkait sesi ini terlebih dahulu
            \common\models\Presensi::deleteAll(['sesi_id' => $model->id]);
            $model->delete();
            $transaction->commit();
            Yii::$app->session->setFlash('success', "✅ Sesi absensi \"{$judul}\" dan riwayat presensi terkait berhasil dihapus.");
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Gagal menghapus sesi absensi ID ' . $id . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', '❌ Gagal menghapus sesi absensi.');
        }
        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

   public function actionScan($id)
    {
        return $this->redirect(['scan-kelas', 'id' => $id]);
    }

    /**
     * Validasi target komplek & gender untuk sesi Jamaah.
     * Mengembalikan pesan error string jika tidak cocok, atau null jika lolos.
     */
    protected function validateJamaahKomplekTarget(\common\models\SesiAbsensi $sesi, \common\models\Santri $santri): ?string
    {
        $target = trim((string)$sesi->komplek_target);
        if ($target === '' || stripos($target, 'semua') !== false) {
            return null;
        }

        $isPutra = (strtoupper((string)$santri->jenis_kelamin) === 'L');
        $isPutri = (strtoupper((string)$santri->jenis_kelamin) === 'P');

        // 1. Validasi gender (Putra / Putri)
        $hasPutra = (stripos($target, 'putra') !== false || stripos($target, 'laki') !== false);
        $hasPutri = (stripos($target, 'putri') !== false || stripos($target, 'perempuan') !== false);

        if ($hasPutra && !$hasPutri && !$isPutra) {
            return 'TETOT! Sesi Jamaah ini khusus untuk santri Putra (Laki-laki)!';
        }
        if ($hasPutri && !$hasPutra && !$isPutri) {
            return 'TETOT! Sesi Jamaah ini khusus untuk santri Putri (Perempuan)!';
        }

        // 2. Validasi nama komplek spesifik (mis. Mahmudah, Rohmatullah, Abdan, atau nama komplek selain Putra/Putri)
        $komplekClean = trim((string)preg_replace('/\b(komplek|jamaah|putra|putri|laki-laki|laki|perempuan|khusus|asrama)\b/i', '', $target));
        $komplekClean = trim($komplekClean, " -_/()");
        if ($komplekClean !== '') {
            $santriKomplek = trim((string)$santri->komplek);
            if ($santriKomplek === '') {
                return "TETOT! Data Komplek untuk {$santri->nama_lengkap} belum diatur, sedangkan sesi ini khusus Komplek {$komplekClean}!";
            }
            if (strcasecmp($santriKomplek, $komplekClean) !== 0 && stripos($santriKomplek, $komplekClean) === false && stripos($komplekClean, $santriKomplek) === false) {
                return "TETOT! Santri {$santri->nama_lengkap} terdaftar di Komplek {$santriKomplek}, bukan di Komplek {$komplekClean}!";
            }
        }

        return null;
    }

    /**
     * Deteksi apakah waktu scan melewati batas toleransi keterlambatan (waktu_mulai + 15 menit).
     */
    protected function isScanTerlambat(\common\models\SesiAbsensi $sesi, string $tglSekarang): bool
    {
        if (empty($sesi->waktu_mulai)) {
            return false;
        }
        $kat = strtolower((string)$sesi->kategori);
        if (in_array($kat, ['makan', 'mbg'], true) || stripos((string)$sesi->nama_sesi, 'makan') !== false || stripos((string)$sesi->nama_sesi, 'mbg') !== false) {
            return false;
        }
        $startTs = strtotime($tglSekarang . ' ' . $sesi->waktu_mulai);
        if ($startTs === false) {
            return false;
        }
        $nowTs = time();
        // Jika sesi lintas malam dan sekarang sudah lewat tengah malam (jam lebih kecil dari waktu_mulai),
        // geser startTs ke kemarin agar perbandingan akurat.
        if (!empty($sesi->waktu_selesai) && $sesi->waktu_selesai < $sesi->waktu_mulai && date('H:i:s', $nowTs) <= $sesi->waktu_selesai) {
            $startTs = strtotime('-1 day', $startTs);
        }
        return ($nowTs > ($startTs + 15 * 60));
    }

    /**
     * Cek apakah santri sedang memiliki izin pulang aktif (termasuk yang sudah melewati tanggal kembali rencana / Terlambat).
     */
    protected function findActiveSantriPulang(int $santriId, string $tglSekarang)
    {
        if (!class_exists('\common\models\SantriPulang')) {
            return null;
        }
        return \common\models\SantriPulang::find()
            ->where(['santri_id' => $santriId])
            ->andWhere(['in', 'status', [\common\models\SantriPulang::STATUS_SEDANG_PULANG, 'Terlambat']])
            ->andWhere(['<=', 'tanggal_pulang', $tglSekarang])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }

   public function actionProsesScan()
    {
        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        
        $barcode = \Yii::$app->request->post('barcode');
        $sesi_id = \Yii::$app->request->post('sesi_id');

        if (!$barcode || !$sesi_id) {
            return ['success' => false, 'message' => 'Data barcode atau sesi tidak lengkap!', 'status_suara' => 'error'];
        }

        try {
            $sesi = $this->findModel($sesi_id);
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Akses ditolak atau sesi absensi tidak ditemukan.', 'status_suara' => 'error'];
        }
        
        // 🌟 TAMBAHKAN PROTEKSI STATUS 5
        if (!$sesi || $sesi->status_aktif == 0 || $sesi->status_aktif == 5) {
            return ['success' => false, 'message' => 'TETOT! Jam pelajaran sudah habis & Scanner otomatis dikunci.', 'status_suara' => 'error'];
        }

        $user = Yii::$app->user->identity;
        $isAdmin = ($user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin()));

        date_default_timezone_set('Asia/Jakarta');
        $tglSekarang = date('Y-m-d');
        $jamSekarang = date('H:i:s');
        $waktuScan = date('Y-m-d H:i:s');
        $rawScannedAt = \Yii::$app->request->post('scanned_at');
        if (is_string($rawScannedAt) && trim($rawScannedAt) !== '') {
            $trimmedScannedAt = trim($rawScannedAt);
            $dtScan = \DateTime::createFromFormat('Y-m-d H:i:s', $trimmedScannedAt);
            if ($dtScan && $dtScan->format('Y-m-d H:i:s') === $trimmedScannedAt && $dtScan->format('Y-m-d') === $tglSekarang) {
                $waktuScan = $trimmedScannedAt;
            }
        }
        
        $hariMap = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $hariIniNama = $hariMap[date('l')];

        if (!$isAdmin) {
            if (!empty($sesi->tanggal) && $sesi->tanggal != $tglSekarang) {
                return ['success' => false, 'message' => 'TETOT! Absensi ini khusus untuk tanggal ' . date('d M Y', strtotime($sesi->tanggal)) . '!', 'status_suara' => 'error'];
            }

            if (empty($sesi->tanggal) && !empty($sesi->hari_rutinan)) {
                if (!self::cekKesesuaianHari($sesi->hari_rutinan, $hariIniNama)) {
                    return ['success' => false, 'message' => 'TETOT! Jadwal ini khusus hari ' . $sesi->hari_rutinan . '!', 'status_suara' => 'error'];
                }
            }

            if (!empty($sesi->waktu_mulai) && !empty($sesi->waktu_selesai)) {
                $batasBuka = date('H:i:s', strtotime('-15 minutes', strtotime($sesi->waktu_mulai)));
                if ($jamSekarang < $batasBuka || $jamSekarang > $sesi->waktu_selesai) {
                    return ['success' => false, 'message' => 'TETOT! Di luar jam absensi (' . substr($sesi->waktu_mulai,0,5) . ' - ' . substr($sesi->waktu_selesai,0,5) . ') WIB!', 'status_suara' => 'error'];
                }
            }
        }

        $santri = \common\models\Santri::find()
            ->where(['barcode' => $barcode])
            ->orWhere(['nis' => $barcode])
            ->one();

        if (!$santri) {
            return ['success' => false, 'message' => 'Santri dengan Barcode/NIS tersebut tidak ditemukan.', 'status_suara' => 'error'];
        }

        if ((int)$santri->status_aktif !== 1) {
            return ['success' => false, 'message' => "TETOT! Santri {$santri->nama_lengkap} berstatus Non-Aktif / Lulus / Keluar.", 'status_suara' => 'error'];
        }
        
        $isPutra = (strtoupper((string)$santri->jenis_kelamin) === 'L');
        $isPutri = (strtoupper((string)$santri->jenis_kelamin) === 'P');

        $baseUrl = \yii\helpers\Url::base(true);
        $urlFoto = !empty($santri->foto) ? $baseUrl . '/uploads/santri/' . $santri->foto : null;
        $santriDataResponse = [
            'nama' => $santri->nama_lengkap,
            'nis' => $santri->nis,
            'unit' => $santri->unit ? $santri->unit->nama_unit : '-',
            'kelas' => $santri->kelas ? $santri->kelas->nama_kelas : '-',
            'komplek' => $santri->komplek ?: ($santri->getIsLaju() ? 'Non-Mukim/Laju' : '-'),
            'dapur' => $santri->dapur ? $santri->dapur->nama_dapur : 'Belum Diatur',
            'foto' => $urlFoto
        ];

        // Cek status izin pulang resmi (termasuk Terlambat kembali)
        $izinPulangAktif = $this->findActiveSantriPulang((int)$santri->id, $tglSekarang);
        if ($izinPulangAktif) {
            return [
                'success' => false,
                'message' => "TETOT! {$santri->nama_lengkap} masih berstatus {$izinPulangAktif->status} (Surat No. {$izinPulangAktif->nomor_surat}). Harap lapor kembali ke Pos Kamtib terlebih dahulu.",
                'status_suara' => 'warning',
                'santri' => $santriDataResponse
            ];
        }

        if ($sesi->kategori == 'Akademik' || !empty($sesi->pengampu_id)) {
            $pengampuSesi = !empty($sesi->pengampu_id) ? \common\models\Pengampu::findOne($sesi->pengampu_id) : null;
            if ($pengampuSesi) {
                $pesantrenUnitId = User::resolvePesantrenUnitId();
                $isSesiMadin = ((int)$pengampuSesi->unit_id === $pesantrenUnitId || $sesi->kategori === 'Pesantren');
                $kelasSantri = $isSesiMadin ? (int)$santri->kelas_madin_id : (int)$santri->kelas_id;
                if ($kelasSantri !== (int)$pengampuSesi->kelas_id) {
                    $namaKelasSesi = $pengampuSesi->kelas ? $pengampuSesi->kelas->nama_kelas : 'kelas ini';
                    return [
                        'success' => false,
                        'message' => "TETOT! Akses Ditolak: {$santri->nama_lengkap} bukan anggota {$namaKelasSesi}.",
                        'status_suara' => 'error',
                        'santri' => $santriDataResponse
                    ];
                }
            } elseif ($sesi->kategori == 'Akademik' && !empty($sesi->unit_id) && (int)$santri->unit_id !== (int)$sesi->unit_id) {
                return [
                    'success' => false, 
                    'message' => 'Akses Ditolak: Santri berbeda sekolah.', 
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }
        }

        // 🌟 1. ATURAN KHUSUS SESI MAKAN BERGIZI GRATIS (MBG - FORMAL SEKOLAH) 🌟
        // "kalo makan mbg kan dia ga perlu memandang komplek yang penting dia di unit sekolah mana dan dia uda mengambil atau belum"
        $isSesiMbg = ($sesi->kategori == 'MBG' || stripos((string)$sesi->kategori, 'mbg') !== false || stripos((string)$sesi->nama_sesi, 'mbg') !== false);
        if ($isSesiMbg) {
            // A. Validasi Unit Sekolah Formal (Siswa harus sesuai dengan unit sekolah sesi MBG ini)
            if (!empty($sesi->unit_id) && $santri->unit_id != $sesi->unit_id) {
                $namaUnitSesi = $sesi->unit ? $sesi->unit->nama_unit : 'unit ini';
                $namaUnitSantri = $santri->unit ? $santri->unit->nama_unit : 'unit lain';
                return [
                    'success' => false, 
                    'message' => "Akses Ditolak! Siswa terdaftar di {$namaUnitSantri}, bukan di {$namaUnitSesi}!", 
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            // B. MBG TIDAK MEMANDANG ASRAMA (Santri Mukim maupun Siswa Laju SELURUHNYA BERHAK!)

            // C. Pengecekan Apakah Siswa Sudah Mengambil MBG Hari Ini (Hanya boleh 1 kali per hari)
            $cekMbgHariIni = \common\models\Presensi::find()
                ->alias('p')
                ->innerJoin('sesi_absensi s', 's.id = p.sesi_id')
                ->where(['p.santri_id' => $santri->id])
                ->andWhere(['between', 'p.waktu_scan', $tglSekarang . ' 00:00:00', $tglSekarang . ' 23:59:59'])
                ->andWhere(['or', 
                    ['s.kategori' => 'MBG'],
                    ['like', 's.nama_sesi', 'MBG']
                ])
                ->one();

            if ($cekMbgHariIni) {
                $jamScan = date('H:i', strtotime($cekMbgHariIni->waktu_scan));
                $namaSesiLalu = $cekMbgHariIni->sesi ? $cekMbgHariIni->sesi->nama_sesi : 'MBG';
                return [
                    'success' => false, 
                    'message' => "TETOT! JATAH MBG SUDAH DIAMBIL! Siswa {$santri->nama_lengkap} sudah mengambil jatah MBG hari ini pada pukul {$jamScan} WIB ({$namaSesiLalu}). Jatah MBG hanya 1 kali per hari!",
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }
        }

        // 🌟 2. ATURAN SESI MAKAN PONDOK (VALIDASI DAPUR & SANTRI MUKIM) 🌟
        // Santri hanya boleh mengambil 1 kali per sesi makan di dapur alokasinya masing-masing
        if (!$isSesiMbg && ($sesi->kategori == 'Makan' || stripos((string)$sesi->nama_sesi, 'makan') !== false)) {
            // A. Siswa Laju (Non-Mukim) dilarang mengambil makan pondok
            if ($santri->getIsLaju() || $santri->status_mukim === 'Non-Mukim') {
                return [
                    'success' => false, 
                    'message' => "TETOT! Siswa {$santri->nama_lengkap} berstatus Siswa Laju (Non-Mukim), makan pondok khusus santri asrama/mukim!", 
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            // B. Aturan Dapur Santri (Wajib Makan di Dapurnya Masing-Masing - Menggantikan Komplek)
            if (empty($sesi->dapur_id)) {
                return [
                    'success' => false,
                    'message' => "TETOT! Sesi makan ini belum dihubungkan ke unit Dapur. Silakan edit sesi absensi dan pilih Dapur di menu Manajemen Dapur.",
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            $dapurSesi = \common\models\Dapur::findOne($sesi->dapur_id);
            if (!$dapurSesi) {
                return [
                    'success' => false,
                    'message' => "TETOT! Unit Dapur untuk sesi makan ini tidak ditemukan atau sudah dihapus.",
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            if (empty($santri->dapur_id)) {
                return [
                    'success' => false,
                    'message' => "TETOT! Santri {$santri->nama_lengkap} belum terdaftar di dapur manapun! Silakan daftarkan di menu Manajemen Dapur terlebih dahulu.",
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            if ((int)$santri->dapur_id !== (int)$sesi->dapur_id) {
                $dapurSantri = $santri->dapur ? $santri->dapur->nama_dapur : 'Dapur Lain';
                return [
                    'success' => false,
                    'message' => "TETOT! AKSES MAKAN DITOLAK! Santri {$santri->nama_lengkap} terdaftar makan di {$dapurSantri}, tidak boleh mengambil jatah makan di {$dapurSesi->nama_dapur}!",
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }
        }

        // 🌟 3. ATURAN SESI JAMAAH (VALIDASI GENDER PUTRA/PUTRI DAN KOMPLEK TARGET) 🌟
        if ($sesi->kategori == 'Jamaah' || stripos((string)$sesi->nama_sesi, 'shalat') !== false || stripos((string)$sesi->nama_sesi, 'jamaah') !== false) {
            $jamaahErr = $this->validateJamaahKomplekTarget($sesi, $santri);
            if ($jamaahErr !== null) {
                return [
                    'success' => false,
                    'message' => $jamaahErr,
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            // A. Cek apakah santriwati sedang udzur syar'i (haid)
            if ($isPutri && class_exists('\common\models\SantriHaid') && \common\models\SantriHaid::isHaidAktif($santri->id, $tglSekarang)) {
                $txHaid = Yii::$app->db->beginTransaction();
                try {
                    $cekPresensi = \common\models\Presensi::find()
                        ->where(['sesi_id' => $sesi_id, 'santri_id' => $santri->id])
                        ->andWhere(['between', 'waktu_scan', $tglSekarang . ' 00:00:00', $tglSekarang . ' 23:59:59'])
                        ->one();
                    if (!$cekPresensi) {
                        $pr = new \common\models\Presensi();
                        $pr->sesi_id = $sesi_id;
                        $pr->santri_id = $santri->id;
                        $pr->status_kehadiran = 'I';
                        $pr->keterangan = "Udzur Syar'i / Izin Haid (Pos Keamanan)";
                        $pr->waktu_scan = $waktuScan;
                        $pr->save();
                    }
                    $txHaid->commit();
                } catch (\yii\db\IntegrityException $e) {
                    $txHaid->rollBack();
                } catch (\Throwable $e) {
                    $txHaid->rollBack();
                }
                return [
                    'success' => true,
                    'message' => "🌸 SANTRIWATI BERHALANGAN (HAID): {$santri->nama_lengkap} sedang dalam masa udzur syar'i. Otomatis tercatat IZIN sholat berjamaah.",
                    'status_suara' => 'warning',
                    'santri' => $santriDataResponse
                ];
            }
        }

        // Rutinan Pesantren Umum Lainnya (Jika ada pembatasan target gender)
        if ($sesi->kategori == 'Pesantren') {
            $target = (string)$sesi->komplek_target;
            if (!empty($target) && stripos($target, 'semua') === false) {
                if ((stripos($target, 'putra') !== false || stripos($target, 'laki') !== false) && !$isPutra) {
                    return ['success' => false, 'message' => 'TETOT! Sesi ini khusus untuk santri Putra (Laki-laki)!', 'status_suara' => 'error', 'santri' => $santriDataResponse];
                } elseif ((stripos($target, 'putri') !== false || stripos($target, 'perempuan') !== false) && !$isPutri) {
                    return ['success' => false, 'message' => 'TETOT! Sesi ini khusus untuk santri Putri (Perempuan)!', 'status_suara' => 'error', 'santri' => $santriDataResponse];
                }
            }
        }

        // 🌟 TRANSAKSI ATOMIK: CEK DOBEL + SIMPAN PRESENSI (ANTI RACE CONDITION / DOUBLE-SCAN) 🌟
        $isMakanSesi = (!$isSesiMbg && ($sesi->kategori == 'Makan' || stripos((string)$sesi->nama_sesi, 'makan') !== false));
        $tx = Yii::$app->db->beginTransaction();
        try {
            $cekPresensi = \common\models\Presensi::find()
                ->where(['sesi_id' => $sesi_id, 'santri_id' => $santri->id])
                ->andWhere(['between', 'waktu_scan', $tglSekarang . ' 00:00:00', $tglSekarang . ' 23:59:59'])
                ->one();

            if ($cekPresensi) {
                $tx->rollBack();
                $jamScan = date('H:i', strtotime($cekPresensi->waktu_scan));

                if (in_array($cekPresensi->status_kehadiran, ['S', 'Sakit'])) {
                    $ket = $cekPresensi->keterangan ?: 'Sedang dalam masa perawatan medis';
                    return [
                        'success' => true,
                        'message' => "🏥 SANTRI SEDANG SAKIT: Santri {$santri->nama_lengkap} sudah tercatat izin Sakit ({$ket}). Diberikan dispensasi istirahat.",
                        'status_suara' => 'warning',
                        'santri' => $santriDataResponse
                    ];
                }

                if ($isMakanSesi) {
                    return [
                        'success' => false,
                        'message' => "TETOT! JATAH MAKAN SUDAH DIAMBIL! Santri {$santri->nama_lengkap} sudah mengambil jatah {$sesi->nama_sesi} hari ini pada pukul {$jamScan} WIB. Dilarang mengambil dobel!",
                        'status_suara' => 'error',
                        'santri' => $santriDataResponse
                    ];
                }

                return [
                    'success' => true,
                    'message' => "SUDAH ABSEN! Santri {$santri->nama_lengkap} sudah tercatat hadir pada pukul {$jamScan} WIB.",
                    'status_suara' => 'warning',
                    'santri' => $santriDataResponse
                ];
            }

            // 🌟 PENGECEKAN STATUS SAKIT AKTIF (KHUSUS SESI NON-MAKAN: KBM / JAMAAH / PESANTREN) 🌟
            $sakitAktif = class_exists('\common\models\SantriSakit') ? \common\models\SantriSakit::getSakitAktifRecord($santri->id, $tglSekarang) : null;
            if ($sakitAktif && !$isSesiMbg && !$isMakanSesi) {
                $presensiSakit = new \common\models\Presensi();
                $presensiSakit->sesi_id = $sesi_id;
                $presensiSakit->santri_id = $santri->id;
                $presensiSakit->status_kehadiran = 'S';
                $lokasiRawat = !empty($sakitAktif->status) ? ' (' . $sakitAktif->status . ')' : '';
                $keluhan = !empty($sakitAktif->keluhan) ? ': ' . $sakitAktif->keluhan : '';
                $presensiSakit->keterangan = mb_substr('Sakit' . $lokasiRawat . $keluhan, 0, 255);
                $presensiSakit->waktu_scan = $waktuScan;
                $presensiSakit->save();
                $tx->commit();

                return [
                    'success' => true,
                    'message' => "🏥 SANTRI SEDANG SAKIT: {$santri->nama_lengkap} tercatat Sakit ({$sakitAktif->status}: {$sakitAktif->keluhan}). Otomatis diberikan dispensasi sakit.",
                    'status_suara' => 'warning',
                    'santri' => $santriDataResponse
                ];
            }

            $isTerlambat = $this->isScanTerlambat($sesi, $tglSekarang);
            $presensi = new \common\models\Presensi();
            $presensi->sesi_id = $sesi_id;
            $presensi->santri_id = $santri->id;
            $presensi->waktu_scan = $waktuScan;
            $presensi->status_kehadiran = $isTerlambat ? 'Terlambat' : 'Hadir';
            if ($isTerlambat) {
                $presensi->keterangan = 'Terlambat (>15 menit dari jadwal mulai ' . substr((string)$sesi->waktu_mulai, 0, 5) . ' WIB)';
            }

            if ($presensi->save()) {
                $tx->commit();
                $msgSukses = $isTerlambat
                    ? 'TERLAMBAT! ' . $santri->nama_lengkap . ' tercatat hadir (Terlambat).'
                    : 'BERHASIL! ' . $santri->nama_lengkap . ' tercatat hadir.';
                if ($isSesiMbg) {
                    $msgSukses = 'BERHASIL! Jatah MBG untuk ' . $santri->nama_lengkap . ' (' . ($santri->unit ? $santri->unit->nama_unit : 'Siswa') . ') berhasil diambil.';
                } elseif ($isMakanSesi) {
                    $msgSukses = 'BERHASIL! Porsi makan ' . $sesi->nama_sesi . ' untuk ' . $santri->nama_lengkap . ' berhasil diambil.';
                }
                return [
                    'success' => true,
                    'message' => $msgSukses,
                    'status_suara' => $isTerlambat ? 'warning' : 'success',
                    'santri' => $santriDataResponse
                ];
            }

            $tx->rollBack();
            return ['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan data ke database.', 'status_suara' => 'error'];
        } catch (\yii\db\IntegrityException $e) {
            $tx->rollBack();
            if ($isMakanSesi) {
                return [
                    'success' => false,
                    'message' => "TETOT! JATAH MAKAN SUDAH DIAMBIL! Santri {$santri->nama_lengkap} sudah tercatat mengambil jatah {$sesi->nama_sesi} hari ini. Dilarang mengambil dobel!",
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }
            return [
                'success' => true,
                'message' => "SUDAH ABSEN! Santri {$santri->nama_lengkap} sudah tercatat pada sesi ini hari ini.",
                'status_suara' => 'warning',
                'santri' => $santriDataResponse
            ];
        } catch (\Throwable $e) {
            $tx->rollBack();
            Yii::error('actionProsesScan failed: ' . $e->getMessage(), __METHOD__);
            return ['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan data ke database.', 'status_suara' => 'error'];
        }
    }
    protected function findModel($id)
    {
        if (($model = \common\models\SesiAbsensi::findOne($id)) !== null) {
            $user = Yii::$app->user->identity;
            if (!$user) {
                throw new \yii\web\ForbiddenHttpException('Silakan login terlebih dahulu.');
            }

            // 1. 🌟 SUPERADMIN / PENGASUH MEMILIKI AKSES PENUH 🌟
            if ($user->isSuperAdmin() || $user->isPengasuh()) {
                return $model;
            }

            // 2. 🌟 GURU HANYA BOLEH MENGAKSES SESI PENGAMPU MILIKNYA SENDIRI 🌟
            if ($user->isGuru()) {
                $guru = $this->resolveCurrentGuru();
                if ($guru && !empty($model->pengampu_id)) {
                    $pengampu = \common\models\Pengampu::findOne($model->pengampu_id);
                    if ($pengampu && (int)$pengampu->guru_id === (int)$guru->id) {
                        return $model;
                    }
                }
                throw new \yii\web\ForbiddenHttpException('Anda hanya memiliki hak akses terhadap sesi mengajar (KBM) Anda sendiri.');
            }

            // 3. 🌟 AKSES KHUSUS PETUGAS ASRAMA, DAPUR & KEAMANAN (SESI PESANTREN ONLY) 🌟
            if ($user->isPetugasAsrama() || $user->isDapur() || $user->isKeamanan()) {
                if (in_array(strtolower((string)$model->kategori), ['makan', 'jamaah', 'pesantren', 'kajian'], true)) {
                    return $model;
                }
                throw new \yii\web\ForbiddenHttpException('Anda hanya memiliki hak akses untuk sesi kegiatan Pesantren, Makan, dan Jamaah.');
            }

            // 4. Dapatkan Unit ID user (Admin Unit)
            $roleUser = $user->getRoleLower();
            $userUnitId = $user->getMappedUnitId();
            $pesantrenUnitId = User::resolvePesantrenUnitId();

            // 5. 🌟 SESI PESANTREN (Makan, Jamaah, Pesantren, Kajian) 🌟
            $kategoriPondok = ['makan', 'jamaah', 'pesantren', 'kajian'];
            $isSesiPondok = in_array(strtolower((string)$model->kategori), $kategoriPondok, true);

            if ($isSesiPondok) {
                if (($userUnitId !== null && (int)$userUnitId === $pesantrenUnitId) || in_array($roleUser, ['admin_pondok', 'admin_madin'], true)) {
                    return $model;
                }
                throw new \yii\web\ForbiddenHttpException('Anda tidak memiliki hak akses untuk sesi kepesantrenan ini.');
            }

            // 6. Cek apakah unit_id cocok dengan unit user
            if (!empty($model->unit_id) && $userUnitId !== null && $userUnitId > 0 && (int)$model->unit_id === (int)$userUnitId) {
                return $model;
            }

            throw new \yii\web\ForbiddenHttpException('Anda tidak memiliki hak akses untuk sesi ini.');
        }

        throw new \yii\web\NotFoundHttpException('Sesi absensi tidak ditemukan.');
    }

    public function actionScanStandby($lokasi = 'Terminal Utama')
    {
        date_default_timezone_set('Asia/Jakarta');
        $tglSekarang = date('Y-m-d');

        // Sanitasi parameter lokasi (anti Reflected XSS / karakter kontrol)
        $lokasi = trim((string)$lokasi);
        $lokasi = preg_replace('/[^a-zA-Z0-9\s\-\/\(\)\.]/u', '', $lokasi);
        $lokasi = trim(preg_replace('/\s+/', ' ', (string)$lokasi));
        if (mb_strlen($lokasi) > 80) {
            $lokasi = mb_substr($lokasi, 0, 80);
        }
        if ($lokasi === '') {
            $lokasi = 'Terminal Utama';
        }

        // Cari sesi aktif yang sesuai dengan target lokasi / komplek
        $query = \common\models\SesiAbsensi::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['tanggal' => $tglSekarang], ['is', 'tanggal', null]]);

        if (!empty($lokasi) && $lokasi !== 'Terminal Utama') {
            $query->andWhere(['or',
                ['komplek_target' => $lokasi],
                ['komplek_target' => 'Semua Komplek'],
                ['komplek_target' => ''],
                ['is', 'komplek_target', null]
            ]);
        }

        $sesi = $query->orderBy(['id' => SORT_DESC])->one();

        // Jika tidak ada yang spesifik lokasi, cari sesi aktif pondok apa saja
        if (!$sesi) {
            $sesi = \common\models\SesiAbsensi::find()
                ->where(['status_aktif' => 1])
                ->andWhere(['kategori' => ['Makan', 'Jamaah', 'Pesantren', 'Kajian']])
                ->orderBy(['id' => SORT_DESC])
                ->one();
        }

        // Alihkan langsung ke scanner resmi aplikasi: scan-kelas!
        if ($sesi) {
            return $this->redirect(['scan-kelas', 'id' => $sesi->id]);
        }

        $safeLokasi = Html::encode($lokasi);
        Yii::$app->session->setFlash('warning', "Belum ada sesi absensi aktif untuk {$safeLokasi} saat ini. Silakan buka / buat sesi baru terlebih dahulu.");
        return $this->redirect(['index']);
    }

    public function actionProsesStandby()
    {
        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        date_default_timezone_set('Asia/Jakarta');
        
        $barcode = \Yii::$app->request->post('barcode');
        $lokasi = \Yii::$app->request->post('lokasi'); 

        if (!$barcode || !$lokasi) {
            return ['success' => false, 'message' => 'Data barcode atau lokasi tidak lengkap!', 'status_suara' => 'error'];
        }

        $santri = \common\models\Santri::find()
            ->where(['barcode' => $barcode])
            ->orWhere(['nis' => $barcode])
            ->one();

        if (!$santri) {
            return ['success' => false, 'message' => 'Santri dengan Barcode/NIS tersebut tidak terdaftar.', 'status_suara' => 'error'];
        }

        if ((int)$santri->status_aktif !== 1) {
            return ['success' => false, 'message' => "TETOT! Santri {$santri->nama_lengkap} berstatus Non-Aktif / Lulus / Keluar.", 'status_suara' => 'error'];
        }

        $tglSekarang = date('Y-m-d');

        $sesiAktif = \common\models\SesiAbsensi::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['tanggal' => $tglSekarang], ['is', 'tanggal', null]])
            ->andWhere(['or', 
                ['komplek_target' => $lokasi], 
                ['komplek_target' => 'Semua Komplek'],
                ['komplek_target' => ''],
                ['is', 'komplek_target', null]
            ])
            ->one();

        if (!$sesiAktif) {
            return ['success' => false, 'message' => "Tidak ada jadwal absen aktif untuk $lokasi saat ini. Tunggu jam masuk!", 'status_suara' => 'error'];
        }

        $isPutra = (strtoupper((string)$santri->jenis_kelamin) === 'L');
        $isPutri = (strtoupper((string)$santri->jenis_kelamin) === 'P');

        $baseUrl = \yii\helpers\Url::base(true);
        $urlFoto = !empty($santri->foto) ? $baseUrl . '/uploads/santri/' . $santri->foto : null;
        $santriDataResponse = [
            'nama' => $santri->nama_lengkap,
            'nis' => $santri->nis,
            'unit' => $santri->unit ? $santri->unit->nama_unit : '-',
            'kelas' => $santri->kelas ? $santri->kelas->nama_kelas : '-',
            'komplek' => $santri->komplek ?: ($santri->getIsLaju() ? 'Non-Mukim/Laju' : '-'),
            'dapur' => $santri->dapur ? $santri->dapur->nama_dapur : 'Belum Diatur',
            'foto' => $urlFoto
        ];

        // Cek status izin pulang resmi (termasuk Terlambat kembali)
        $izinPulangAktif = $this->findActiveSantriPulang((int)$santri->id, $tglSekarang);
        if ($izinPulangAktif) {
            return [
                'success' => false,
                'message' => "TETOT! {$santri->nama_lengkap} masih berstatus {$izinPulangAktif->status} (Surat No. {$izinPulangAktif->nomor_surat}). Harap lapor kembali ke Pos Kamtib terlebih dahulu.",
                'status_suara' => 'warning',
                'santri' => $santriDataResponse
            ];
        }

        if ($sesiAktif->kategori == 'Akademik' || !empty($sesiAktif->pengampu_id)) {
            $pengampuSesi = !empty($sesiAktif->pengampu_id) ? \common\models\Pengampu::findOne($sesiAktif->pengampu_id) : null;
            if ($pengampuSesi) {
                $pesantrenUnitId = User::resolvePesantrenUnitId();
                $isSesiMadin = ((int)$pengampuSesi->unit_id === $pesantrenUnitId || $sesiAktif->kategori === 'Pesantren');
                $kelasSantri = $isSesiMadin ? (int)$santri->kelas_madin_id : (int)$santri->kelas_id;
                if ($kelasSantri !== (int)$pengampuSesi->kelas_id) {
                    $namaKelasSesi = $pengampuSesi->kelas ? $pengampuSesi->kelas->nama_kelas : 'kelas ini';
                    return [
                        'success' => false,
                        'message' => "TETOT! Akses Ditolak: {$santri->nama_lengkap} bukan anggota {$namaKelasSesi}.",
                        'status_suara' => 'error',
                        'santri' => $santriDataResponse
                    ];
                }
            } elseif ($sesiAktif->kategori == 'Akademik' && !empty($sesiAktif->unit_id) && (int)$santri->unit_id !== (int)$sesiAktif->unit_id) {
                return [
                    'success' => false,
                    'message' => 'Akses Ditolak: Santri berbeda sekolah.',
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }
        }

        $isSesiMbg = ($sesiAktif->kategori == 'MBG' || stripos((string)$sesiAktif->kategori, 'mbg') !== false || stripos((string)$sesiAktif->nama_sesi, 'mbg') !== false);
        $isMakanSesi = (!$isSesiMbg && ($sesiAktif->kategori == 'Makan' || stripos((string)$sesiAktif->nama_sesi, 'makan') !== false));

        if ($isSesiMbg) {
            if (!empty($sesiAktif->unit_id) && $santri->unit_id != $sesiAktif->unit_id) {
                $namaUnitSesi = $sesiAktif->unit ? $sesiAktif->unit->nama_unit : 'unit ini';
                $namaUnitSantri = $santri->unit ? $santri->unit->nama_unit : 'unit lain';
                return [
                    'success' => false, 
                    'message' => "Akses Ditolak! Siswa terdaftar di {$namaUnitSantri}, bukan di {$namaUnitSesi}!", 
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            $cekMbgHariIni = \common\models\Presensi::find()
                ->alias('p')
                ->innerJoin('sesi_absensi s', 's.id = p.sesi_id')
                ->where(['p.santri_id' => $santri->id])
                ->andWhere(['between', 'p.waktu_scan', $tglSekarang . ' 00:00:00', $tglSekarang . ' 23:59:59'])
                ->andWhere(['or', 
                    ['s.kategori' => 'MBG'],
                    ['like', 's.nama_sesi', 'MBG']
                ])
                ->one();

            if ($cekMbgHariIni) {
                $jamScan = date('H:i', strtotime($cekMbgHariIni->waktu_scan));
                $namaSesiLalu = $cekMbgHariIni->sesi ? $cekMbgHariIni->sesi->nama_sesi : 'MBG';
                return [
                    'success' => false, 
                    'message' => "TETOT! JATAH MBG SUDAH DIAMBIL! Siswa {$santri->nama_lengkap} sudah mengambil jatah MBG hari ini pukul {$jamScan} WIB ({$namaSesiLalu}). Jatah MBG hanya 1 kali per hari!",
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }
        } elseif ($isMakanSesi) {
            if ($santri->getIsLaju() || $santri->status_mukim === 'Non-Mukim') {
                return [
                    'success' => false, 
                    'message' => "TETOT! Siswa {$santri->nama_lengkap} berstatus Siswa Laju (Non-Mukim), makan pondok khusus santri asrama/mukim!", 
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            if (!empty($sesiAktif->dapur_id)) {
                $dapurSesi = \common\models\Dapur::findOne($sesiAktif->dapur_id);
                if (empty($santri->dapur_id)) {
                    return [
                        'success' => false,
                        'message' => "TETOT! Santri {$santri->nama_lengkap} belum terdaftar di dapur manapun!",
                        'status_suara' => 'error',
                        'santri' => $santriDataResponse
                    ];
                }
                if ($dapurSesi && (int)$santri->dapur_id !== (int)$sesiAktif->dapur_id) {
                    $dapurSantri = $santri->dapur ? $santri->dapur->nama_dapur : 'Dapur Lain';
                    return [
                        'success' => false,
                        'message' => "TETOT! Santri {$santri->nama_lengkap} terdaftar makan di {$dapurSantri}! Dilarang mengambil jatah makan di {$dapurSesi->nama_dapur}!",
                        'status_suara' => 'error',
                        'santri' => $santriDataResponse
                    ];
                }
            }
        } elseif ($sesiAktif->kategori == 'Jamaah' || stripos((string)$sesiAktif->nama_sesi, 'shalat') !== false || stripos((string)$sesiAktif->nama_sesi, 'jamaah') !== false) {
            $jamaahErr = $this->validateJamaahKomplekTarget($sesiAktif, $santri);
            if ($jamaahErr !== null) {
                return ['success' => false, 'message' => $jamaahErr, 'status_suara' => 'error', 'santri' => $santriDataResponse];
            }

            if ($isPutri && class_exists('\common\models\SantriHaid') && \common\models\SantriHaid::isHaidAktif($santri->id, $tglSekarang)) {
                $txHaid = Yii::$app->db->beginTransaction();
                try {
                    $cekPresensi = \common\models\Presensi::find()
                        ->where(['sesi_id' => $sesiAktif->id, 'santri_id' => $santri->id])
                        ->andWhere(['between', 'waktu_scan', $tglSekarang . ' 00:00:00', $tglSekarang . ' 23:59:59'])
                        ->one();
                    if (!$cekPresensi) {
                        $pr = new \common\models\Presensi();
                        $pr->sesi_id = $sesiAktif->id;
                        $pr->santri_id = $santri->id;
                        $pr->status_kehadiran = 'I';
                        $pr->keterangan = "Udzur Syar'i / Izin Haid (Pos Keamanan)";
                        $pr->waktu_scan = date('Y-m-d H:i:s');
                        $pr->save();
                    }
                    $txHaid->commit();
                } catch (\Throwable $e) {
                    $txHaid->rollBack();
                }
                return [
                    'success' => true,
                    'message' => "🌸 SANTRIWATI BERHALANGAN (HAID): {$santri->nama_lengkap} sedang masa udzur syar'i. Otomatis tercatat IZIN sholat berjamaah.",
                    'status_suara' => 'warning',
                    'santri' => $santriDataResponse
                ];
            }
        } else {
            $target = (string)$sesiAktif->komplek_target;
            if (!empty($target) && stripos($target, 'semua') === false) {
                if ((stripos($target, 'putra') !== false || stripos($target, 'laki') !== false) && !$isPutra) {
                    return ['success' => false, 'message' => 'TETOT! Sesi ini khusus santri Putra (Laki-laki)!', 'status_suara' => 'error', 'santri' => $santriDataResponse];
                } elseif ((stripos($target, 'putri') !== false || stripos($target, 'perempuan') !== false) && !$isPutri) {
                    return ['success' => false, 'message' => 'TETOT! Sesi ini khusus santri Putri (Perempuan)!', 'status_suara' => 'error', 'santri' => $santriDataResponse];
                }
            }
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            $cekPresensi = \common\models\Presensi::find()
                ->where(['sesi_id' => $sesiAktif->id, 'santri_id' => $santri->id])
                ->andWhere(['between', 'waktu_scan', $tglSekarang . ' 00:00:00', $tglSekarang . ' 23:59:59'])
                ->one();

            if ($cekPresensi) {
                $tx->rollBack();
                $jamScan = date('H:i', strtotime($cekPresensi->waktu_scan));
                return [
                    'success' => false, 
                    'message' => 'TETOT! JATAH SUDAH DIAMBIL! Santri ' . $santri->nama_lengkap . ' sudah tercatat hari ini pukul ' . $jamScan . ' WIB! (Dilarang mengambil dobel)',
                    'status_suara' => 'error',
                    'santri' => $santriDataResponse
                ];
            }

            $isTerlambat = $this->isScanTerlambat($sesiAktif, $tglSekarang);
            $presensi = new \common\models\Presensi();
            $presensi->sesi_id = $sesiAktif->id;
            $presensi->santri_id = $santri->id;
            $presensi->waktu_scan = date('Y-m-d H:i:s');
            $presensi->status_kehadiran = $isTerlambat ? 'Terlambat' : 'Hadir';
            if ($isTerlambat) {
                $presensi->keterangan = 'Terlambat (>15 menit dari jadwal mulai ' . substr((string)$sesiAktif->waktu_mulai, 0, 5) . ' WIB)';
            }

            if ($presensi->save()) {
                $tx->commit();
                $msgSukses = $isTerlambat
                    ? 'TERLAMBAT! ' . $santri->nama_lengkap . ' tercatat hadir (Terlambat).'
                    : 'BERHASIL! ' . $santri->nama_lengkap . ' tercatat hadir.';
                if ($isSesiMbg) {
                    $msgSukses = 'BERHASIL! Jatah MBG untuk ' . $santri->nama_lengkap . ' (' . ($santri->unit ? $santri->unit->nama_unit : 'Siswa') . ') berhasil diambil.';
                } elseif ($isMakanSesi) {
                    $msgSukses = 'BERHASIL! Porsi makan ' . $sesiAktif->nama_sesi . ' untuk ' . $santri->nama_lengkap . ' berhasil diambil.';
                }
                return [
                    'success' => true,
                    'message' => $msgSukses,
                    'status_suara' => $isTerlambat ? 'warning' : 'success',
                    'santri' => $santriDataResponse
                ];
            }

            $tx->rollBack();
            return ['success' => false, 'message' => 'Gagal menyimpan data ke server.', 'status_suara' => 'error'];
        } catch (\yii\db\IntegrityException $e) {
            $tx->rollBack();
            return [
                'success' => false,
                'message' => 'TETOT! Santri ' . $santri->nama_lengkap . ' sudah tercatat pada sesi ini hari ini.',
                'status_suara' => 'error',
                'santri' => $santriDataResponse
            ];
        } catch (\Throwable $e) {
            $tx->rollBack();
            Yii::error('actionProsesStandby failed: ' . $e->getMessage(), __METHOD__);
            return ['success' => false, 'message' => 'Gagal menyimpan data ke server.', 'status_suara' => 'error'];
        }
    }

    public function actionPortalGuru()
    {
        $user = Yii::$app->user->identity;
        $guru = \common\models\Guru::find()->where(['nip' => $user->username])->one();
        
        if (!$guru && isset($user->guru_id)) {
            $guru = \common\models\Guru::findOne($user->guru_id);
        }
        $guruId = $guru ? $guru->id : 0;

        $queryJadwal = \common\models\Pengampu::find()->where(['guru_id' => $guruId]);
        $semuaJadwal = $queryJadwal->all();

        $jadwalSekolah = [];
        $jadwalMadin   = [];

        foreach ($semuaJadwal as $jdwl) {
            $namaUnit = $jdwl->unit ? strtolower($jdwl->unit->nama_unit) : '';
            if (strpos($namaUnit, 'madin') !== false || strpos($namaUnit, 'diniyah') !== false) {
                $jadwalMadin[] = $jdwl;
            } else {
                $jadwalSekolah[] = $jdwl;
            }
        }

        $dpSekolah = new \yii\data\ArrayDataProvider(['allModels' => $jadwalSekolah, 'pagination' => ['pageSize' => 50]]);
        $dpMadin = new \yii\data\ArrayDataProvider(['allModels' => $jadwalMadin, 'pagination' => ['pageSize' => 50]]);

        $santriSekolah = [];
        $santriMadin = [];
        
        if ($guru) {
            $kelasQuery = \common\models\Kelas::find();
            if ((new \common\models\Kelas)->hasAttribute('wali_kelas_id')) {
                $kelasQuery->andWhere(['wali_kelas_id' => $guru->id]);
            } elseif ((new \common\models\Kelas)->hasAttribute('guru_id')) {
                $kelasQuery->andWhere(['guru_id' => $guru->id]);
            } else {
                $kelasQuery->andWhere('1=0'); 
            }
            
            $kelasBinaan = $kelasQuery->all();

            if (!empty($kelasBinaan)) {
                $idKelasArray = \yii\helpers\ArrayHelper::getColumn($kelasBinaan, 'id');
                
                $santriSekolah = \common\models\Santri::find()->where(['in', 'kelas_id', $idKelasArray])->andWhere(['status_aktif' => 1])->orderBy(['nama_lengkap' => SORT_ASC])->all();
                $santriMadin = \common\models\Santri::find()->where(['in', 'kelas_madin_id', $idKelasArray])->andWhere(['status_aktif' => 1])->orderBy(['nama_lengkap' => SORT_ASC])->all();
            }
        }

        return $this->render('portal-guru', [
            'guru' => $guru,
            'dpSekolah' => $dpSekolah,
            'dpMadin' => $dpMadin,
            'santriSekolah' => $santriSekolah,
            'santriMadin' => $santriMadin,
            'jadwalSemua' => $semuaJadwal,
        ]);
    }

    public function actionMulaiKelas($id, $mode = 'manual')
    {
        date_default_timezone_set('Asia/Jakarta');
        $modeMulai = strtolower(trim((string)(Yii::$app->request->post('mode') ?: Yii::$app->request->get('mode', $mode))));
        if (!in_array($modeMulai, ['manual', 'otomatis'], true)) {
            $modeMulai = 'manual';
        }

        $pengampu = \common\models\Pengampu::findOne($id);
        if (!$pengampu) {
            Yii::$app->session->setFlash('error', 'Data kelas pengampu tidak ditemukan.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['portal-guru'])); 
        }

        $user = Yii::$app->user->identity;
        $isAdmin = ($user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin()));

        if ($user && $user->isGuru()) {
            $guru = $this->resolveCurrentGuru();
            if (!$guru || (int)$pengampu->guru_id !== (int)$guru->id) {
                throw new ForbiddenHttpException('Anda hanya dapat memulai kelas mengajar Anda sendiri.');
            }
        } elseif ($user && $user->isUnitAdmin()) {
            $userUnitId = $user->getMappedUnitId();
            if ($userUnitId === null || $userUnitId <= 0 || (int)$pengampu->unit_id !== (int)$userUnitId) {
                throw new ForbiddenHttpException('Anda tidak memiliki izin membuka kelas di luar unit Anda.');
            }
        }

        $hariIniAngka = date('N'); 
        $daftarHariBaku = [1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu', 7 => 'minggu'];
        $hariIniNama = $daftarHariBaku[$hariIniAngka];

        $waktuSekarang = date('H:i:s');
        $jadwalMulai = $pengampu->waktu_mulai; 
        $jadwalSelesai = $pengampu->waktu_selesai; 
        $formatMulai = $jadwalMulai ? substr((string)$jadwalMulai, 0, 5) : '00:00';
        $formatSelesai = $jadwalSelesai ? substr((string)$jadwalSelesai, 0, 5) : '00:00';

        if (!$isAdmin) {
            if (!self::cekKesesuaianHari($pengampu->hari, $hariIniNama)) {
                $hariSekarangLabel = ucfirst($hariIniNama);
                $hariJadwalLabel = Html::encode(ucfirst($pengampu->hari));
                Yii::$app->session->setFlash('danger', "<b>🛑 AKSES DITOLAK (SALAH HARI):</b><br>Hari ini adalah <b>{$hariSekarangLabel}</b>, jadwal kelas ini hari <b>{$hariJadwalLabel}</b>.");
                return $this->redirect(SecurityHelper::safeRedirectBack(['portal-guru'])); 
            }

            if ($jadwalMulai && $jadwalSelesai) {
                // Toleransi buka kelas: 10 menit sebelum jam mulai hingga jam selesai
                $toleransiBuka = date('H:i:s', strtotime('-10 minutes', strtotime($jadwalMulai)));
                $isLintasMalam = ($jadwalSelesai < $jadwalMulai);
                $validBuka = $isLintasMalam ? (($waktuSekarang >= $toleransiBuka) || ($waktuSekarang <= $jadwalSelesai)) : (($waktuSekarang >= $toleransiBuka) && ($waktuSekarang <= $jadwalSelesai));

                if (!$validBuka) {
                    if ($waktuSekarang < $toleransiBuka) {
                        Yii::$app->session->setFlash('danger', "<b>🛑 BELUM WAKTUNYA:</b><br>Jam mengajar <b>{$formatMulai} - {$formatSelesai} WIB</b>. Kelas dapat dimulai maksimal 10 menit sebelum jam pelajaran.");
                    } else {
                        Yii::$app->session->setFlash('danger', "<b>🛑 WAKTU SUDAH HABIS:</b><br>Jam mengajar <b>{$formatMulai} - {$formatSelesai} WIB</b> telah berakhir.");
                    }
                    return $this->redirect(SecurityHelper::safeRedirectBack(['portal-guru'])); 
                }
            }
        }

        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
        $kategoriSesi = ((int)$pengampu->unit_id === $pesantrenUnitId) ? 'Pesantren' : 'Akademik';
        $tanggalSekarang = date('Y-m-d');

        $kelasId = $pengampu->kelas_id;
        $tingkat = $pengampu->kelas ? $pengampu->kelas->getTingkat() : null;

        // 🛑 SISTEM ISTIRAHAT LIBURAN (Sekolah vs Madin/Pondok + Tingkat/Kelas Fleksibel)
        if ((int)$pengampu->unit_id === $pesantrenUnitId) {
            $libur = \common\models\PeriodeLibur::getLiburAktif($tanggalSekarang, \common\models\PeriodeLibur::KATEGORI_MADIN_PONDOK, $pengampu->unit_id, $kelasId, $tingkat);
        } else {
            $libur = \common\models\PeriodeLibur::getLiburAktif($tanggalSekarang, \common\models\PeriodeLibur::KATEGORI_SEKOLAH, $pengampu->unit_id, $kelasId, $tingkat);
        }

        if ($libur) {
            $tglBatas = date('d M Y', strtotime($libur->tanggal_selesai));
            $targetInfo = (!empty($libur->tingkat) && $libur->tingkat !== 'semua') ? " (Khusus Kelas " . Html::encode($libur->tingkat) . ")" : "";
            if (!empty($libur->kelas_id) && $libur->kelas) {
                $targetInfo = " (Khusus Kelas " . Html::encode($libur->kelas->nama_kelas) . ")";
            }
            $jenisLabel = Html::encode($libur->getJenisAgendaLabel());
            $namaLibur = Html::encode($libur->nama_libur);
            Yii::$app->session->setFlash('danger', "<b>🛑 SISTEM KBM SEDANG DIISTIRAHATKAN:</b><br>Hari ini sedang dalam masa agenda <b>{$namaLibur}{$targetInfo}</b> [{$jenisLabel}] (sampai {$tglBatas}). Seluruh kegiatan KBM & absensi untuk sasaran ini dinonaktifkan.");
            return $this->redirect(SecurityHelper::safeRedirectBack(['portal-guru']));
        }
        
        $sesi = \common\models\SesiAbsensi::find()->where([
            'pengampu_id' => $id,
            'kategori' => $kategoriSesi
        ])->andWhere(['or', ['tanggal' => $tanggalSekarang], ['is', 'tanggal', null]])->one();

        if (!$sesi) {
            $namaMapel = isset($pengampu->mataPelajaran) ? $pengampu->mataPelajaran->nama_mapel : 'Mapel ID ' . $pengampu->mata_pelajaran_id;
            $namaKelas = isset($pengampu->kelas) ? $pengampu->kelas->nama_kelas : 'Kelas ID ' . $pengampu->kelas_id;
            
            $sesi = new \common\models\SesiAbsensi();
            $sesi->nama_sesi = 'KBM: ' . $namaMapel . ' (' . $namaKelas . ')';
            $sesi->kategori = $kategoriSesi; 
            $sesi->tanggal = null; 
            $sesi->hari_rutinan = $pengampu->hari;
            $sesi->pengampu_id = $id;
            $sesi->unit_id = $pengampu->unit_id; 
            
            if ($sesi->hasProperty('guru_id')) $sesi->guru_id = $pengampu->guru_id;
            if ($sesi->hasProperty('kelas_id')) $sesi->kelas_id = $pengampu->kelas_id;
            if ($sesi->hasProperty('mata_pelajaran_id')) $sesi->mata_pelajaran_id = $pengampu->mata_pelajaran_id;

            $sesi->waktu_mulai = $pengampu->waktu_mulai; 
            $sesi->waktu_selesai = $pengampu->waktu_selesai;
            $sesi->status_aktif = 1;
            $sesi->save(false); 
        } else {
            $sesi->status_aktif = 1;
            $sesi->save(false);
        }

        // 🌟 SINKRONISASI OTOMATIS SANTRI KELAS INI YANG SEDANG SAKIT 🌟
        if (class_exists('\common\models\SantriSakit')) {
            $santriSakitList = \common\models\SantriSakit::find()
                ->where(['!=', 'status', \common\models\SantriSakit::STATUS_SEMBUH])
                ->andWhere(['<=', 'tanggal_mulai', $tanggalSekarang])
                ->andWhere(['or', ['tanggal_selesai' => null], ['>=', 'tanggal_selesai', $tanggalSekarang]])
                ->all();

            foreach ($santriSakitList as $sk) {
                $santriModel = $sk->santri;
                if ($santriModel) {
                    $isDiKelas = ($kategoriSesi == 'Pesantren')
                        ? ($santriModel->kelas_madin_id == $pengampu->kelas_id)
                        : ($santriModel->kelas_id == $pengampu->kelas_id);

                    if ($isDiKelas) {
                        $cekPres = \common\models\Presensi::find()
                            ->where(['sesi_id' => $sesi->id, 'santri_id' => $sk->santri_id])
                            ->andWhere(['between', 'waktu_scan', $tanggalSekarang . ' 00:00:00', $tanggalSekarang . ' 23:59:59'])
                            ->one();

                        if (!$cekPres) {
                            $prSakit = new \common\models\Presensi();
                            $prSakit->sesi_id = $sesi->id;
                            $prSakit->santri_id = $sk->santri_id;
                            $prSakit->status_kehadiran = 'S';
                            $prSakit->keterangan = "Sakit: " . ($sk->keluhan ?: 'Kondisi Menurun') . " ({$sk->status})";
                            $prSakit->waktu_scan = date('Y-m-d H:i:s');
                            $prSakit->save(false);
                        }
                    }
                }
            }
        }

        // 🌟 BUKTI RESMI GURU HADIR: Catat kehadiran guru di absen_mengajar
        $absen = \common\models\AbsenMengajar::findOne([
            'jadwal_id' => $pengampu->id,
            'tanggal' => $tanggalSekarang
        ]);
        if (!$absen) {
            $absen = new \common\models\AbsenMengajar();
            $absen->jadwal_id = $pengampu->id;
            $absen->guru_id = $pengampu->guru_id;
            $absen->tanggal = $tanggalSekarang;
            $absen->jam_absen = $waktuSekarang;
            $absen->status = \common\models\AbsenMengajar::STATUS_HADIR;
            $absen->save(false);
        } else {
            $absen->status = \common\models\AbsenMengajar::STATUS_HADIR;
            $absen->jam_absen = $waktuSekarang;
            $absen->save(false);
        }

        if ($modeMulai === 'otomatis') {
            $namaMapelLabel = Html::encode($pengampu->mataPelajaran ? $pengampu->mataPelajaran->nama_mapel : 'Mapel');
            $namaKelasLabel = Html::encode($pengampu->kelas ? $pengampu->kelas->nama_kelas : 'Kelas');
            Yii::$app->session->setFlash(
                'success',
                "<b>✅ KELAS DINYALAKAN (MODE OTOMATIS):</b><br>Sesi <b>{$namaMapelLabel} ({$namaKelasLabel})</b> kini <b>AKTIF</b> dan terbaca otomatis oleh <b>Portal Absensi Terpadu</b>. Status Anda saat ini <b>SEDANG MENGAJAR</b>."
            );
            return $this->redirect(['portal-guru']);
        }

        Yii::$app->session->setFlash('success', '<b>🎉 KELAS BERHASIL DIMULAI (MODE MANUAL):</b><br>Scanner absensi kelas aktif. Status Anda saat ini <b>SEDANG MENGAJAR</b>.');
        return $this->redirect(['scan-kelas', 'id' => $sesi->id]); 
    }

    /**
     * Form Input Santri Sakit & Izin sebelum / saat menyalakan Kelas Mode Otomatis
     * (Terintegrasi dengan Portal Absensi Terpadu)
     *
     * @param int $id ID jadwal Pengampu
     */
    public function actionInputSakitIzin($id)
    {
        date_default_timezone_set('Asia/Jakarta');

        $pengampu = \common\models\Pengampu::find()
            ->with(['mataPelajaran', 'kelas', 'guru', 'unit'])
            ->where(['id' => $id])
            ->one();

        if (!$pengampu) {
            Yii::$app->session->setFlash('error', 'Data jadwal pengampu tidak ditemukan.');
            return $this->redirect(['portal-guru']);
        }

        $user = Yii::$app->user->identity;
        $isAdmin = ($user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin()));

        if ($user && $user->isGuru()) {
            $guru = $this->resolveCurrentGuru();
            if (!$guru || (int)$pengampu->guru_id !== (int)$guru->id) {
                throw new ForbiddenHttpException('Anda hanya dapat mengelola kelas mengajar Anda sendiri.');
            }
        } elseif ($user && $user->isUnitAdmin()) {
            $userUnitId = $user->getMappedUnitId();
            if ($userUnitId === null || $userUnitId <= 0 || (int)$pengampu->unit_id !== (int)$userUnitId) {
                throw new ForbiddenHttpException('Anda tidak memiliki izin membuka kelas di luar unit Anda.');
            }
        }

        $hariIniAngka = (int)date('N');
        $daftarHariBaku = [1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu', 7 => 'minggu'];
        $hariIniNama = $daftarHariBaku[$hariIniAngka];

        $waktuSekarang = date('H:i:s');
        $tanggalSekarang = date('Y-m-d');
        $jadwalMulai = $pengampu->waktu_mulai;
        $jadwalSelesai = $pengampu->waktu_selesai;
        $formatMulai = $jadwalMulai ? substr((string)$jadwalMulai, 0, 5) : '00:00';
        $formatSelesai = $jadwalSelesai ? substr((string)$jadwalSelesai, 0, 5) : '00:00';

        if (!$isAdmin) {
            if (!self::cekKesesuaianHari($pengampu->hari, $hariIniNama)) {
                $hariSekarangLabel = ucfirst($hariIniNama);
                $hariJadwalLabel = Html::encode(ucfirst((string)$pengampu->hari));
                Yii::$app->session->setFlash('danger', "<b>🛑 AKSES DITOLAK (SALAH HARI):</b><br>Hari ini adalah <b>{$hariSekarangLabel}</b>, jadwal kelas ini hari <b>{$hariJadwalLabel}</b>.");
                return $this->redirect(['portal-guru']);
            }

            if ($jadwalMulai && $jadwalSelesai) {
                $toleransiBuka = date('H:i:s', strtotime('-10 minutes', strtotime($jadwalMulai)));
                $isLintasMalam = ($jadwalSelesai < $jadwalMulai);
                $validBuka = $isLintasMalam
                    ? (($waktuSekarang >= $toleransiBuka) || ($waktuSekarang <= $jadwalSelesai))
                    : (($waktuSekarang >= $toleransiBuka) && ($waktuSekarang <= $jadwalSelesai));

                if (!$validBuka) {
                    if ($waktuSekarang < $toleransiBuka) {
                        Yii::$app->session->setFlash('danger', "<b>🛑 BELUM WAKTUNYA:</b><br>Jam mengajar <b>{$formatMulai} - {$formatSelesai} WIB</b>. Kelas dapat dimulai maksimal 10 menit sebelum jam pelajaran.");
                    } else {
                        Yii::$app->session->setFlash('danger', "<b>🛑 WAKTU SUDAH HABIS:</b><br>Jam mengajar <b>{$formatMulai} - {$formatSelesai} WIB</b> telah berakhir.");
                    }
                    return $this->redirect(['portal-guru']);
                }
            }
        }

        $isMadin = ((int)$pengampu->unit_id === 3);
        $kategoriSesi = $isMadin ? 'Pesantren' : 'Akademik';
        $kelasId = $pengampu->kelas_id;
        $tingkat = $pengampu->kelas ? $pengampu->kelas->getTingkat() : null;

        // Cek agenda libur aktif
        $libur = $isMadin
            ? \common\models\PeriodeLibur::getLiburAktif($tanggalSekarang, \common\models\PeriodeLibur::KATEGORI_MADIN_PONDOK, $pengampu->unit_id, $kelasId, $tingkat)
            : \common\models\PeriodeLibur::getLiburAktif($tanggalSekarang, \common\models\PeriodeLibur::KATEGORI_SEKOLAH, $pengampu->unit_id, $kelasId, $tingkat);

        if ($libur) {
            $tglBatas = date('d M Y', strtotime($libur->tanggal_selesai));
            $namaLibur = Html::encode($libur->nama_libur);
            Yii::$app->session->setFlash('danger', "<b>🛑 SISTEM KBM SEDANG DIISTIRAHATKAN:</b><br>Hari ini sedang dalam masa agenda <b>{$namaLibur}</b> (sampai {$tglBatas}).");
            return $this->redirect(['portal-guru']);
        }

        // Ambil daftar santri aktif di kelas ini
        $santriQuery = \common\models\Santri::find()
            ->where(['status_aktif' => 1])
            ->orderBy(['nama_lengkap' => SORT_ASC]);
        if ($isMadin) {
            $santriQuery->andWhere(['kelas_madin_id' => $kelasId]);
        } else {
            $santriQuery->andWhere(['kelas_id' => $kelasId]);
        }
        $daftarSantri = $santriQuery->all();
        $validSantriIds = array_map(function ($s) {
            return (int)$s->id;
        }, $daftarSantri);

        // Cek apakah sesi sudah ada / sedang aktif hari ini
        $sesi = \common\models\SesiAbsensi::find()
            ->where(['pengampu_id' => $pengampu->id, 'kategori' => $kategoriSesi])
            ->andWhere(['or', ['tanggal' => $tanggalSekarang], ['is', 'tanggal', null]])
            ->one();

        $absenGuru = \common\models\AbsenMengajar::findOne([
            'jadwal_id' => $pengampu->id,
            'tanggal' => $tanggalSekarang,
        ]);
        $sudahAktif = ($sesi && (int)$sesi->status_aktif === 1 && $absenGuru && $absenGuru->status === \common\models\AbsenMengajar::STATUS_HADIR);

        // Proses SUBMIT form Input Sakit & Izin + Nyalakan Kelas Otomatis
        if (Yii::$app->request->isPost) {
            if (!$sesi) {
                $namaMapel = $pengampu->mataPelajaran ? $pengampu->mataPelajaran->nama_mapel : ('Mapel ID ' . $pengampu->mata_pelajaran_id);
                $namaKelas = $pengampu->kelas ? $pengampu->kelas->nama_kelas : ('Kelas ID ' . $pengampu->kelas_id);

                $sesi = new \common\models\SesiAbsensi();
                $sesi->nama_sesi = 'KBM: ' . $namaMapel . ' (' . $namaKelas . ')';
                $sesi->kategori = $kategoriSesi;
                $sesi->tanggal = null;
                $sesi->hari_rutinan = $pengampu->hari;
                $sesi->pengampu_id = $pengampu->id;
                $sesi->unit_id = $pengampu->unit_id;
                if ($sesi->hasProperty('guru_id')) $sesi->guru_id = $pengampu->guru_id;
                if ($sesi->hasProperty('kelas_id')) $sesi->kelas_id = $pengampu->kelas_id;
                if ($sesi->hasProperty('mata_pelajaran_id')) $sesi->mata_pelajaran_id = $pengampu->mata_pelajaran_id;
                $sesi->waktu_mulai = $pengampu->waktu_mulai;
                $sesi->waktu_selesai = $pengampu->waktu_selesai;
                $sesi->status_aktif = 1;
                $sesi->save(false);
            } else {
                $sesi->status_aktif = 1;
                $sesi->save(false);
            }

            // Catat bukti resmi guru hadir di absen_mengajar
            if (!$absenGuru) {
                $absenGuru = new \common\models\AbsenMengajar();
                $absenGuru->jadwal_id = $pengampu->id;
                $absenGuru->guru_id = $pengampu->guru_id;
                $absenGuru->tanggal = $tanggalSekarang;
            }
            $absenGuru->status = \common\models\AbsenMengajar::STATUS_HADIR;
            $absenGuru->jam_absen = $waktuSekarang;
            $absenGuru->save(false);

            $statusInput = Yii::$app->request->post('status_santri', []);
            $ketInput = Yii::$app->request->post('keterangan_santri', []);
            if (!is_array($statusInput)) $statusInput = [];
            if (!is_array($ketInput)) $ketInput = [];

            $countSakit = 0;
            $countIzin = 0;

            foreach ($validSantriIds as $sid) {
                $chosen = strtoupper(trim((string)($statusInput[$sid] ?? '')));
                $ketRaw = trim((string)($ketInput[$sid] ?? ''));

                $existing = \common\models\Presensi::find()
                    ->where(['sesi_id' => $sesi->id, 'santri_id' => $sid])
                    ->andWhere(['between', 'waktu_scan', $tanggalSekarang . ' 00:00:00', $tanggalSekarang . ' 23:59:59'])
                    ->one();

                // Jangan menimpa santri yang sudah scan Hadir
                if ($existing && in_array($existing->status_kehadiran, ['Hadir', 'H'], true)) {
                    continue;
                }

                if ($chosen === 'S' || $chosen === 'I') {
                    if (!$existing) {
                        $existing = new \common\models\Presensi();
                        $existing->sesi_id = $sesi->id;
                        $existing->santri_id = $sid;
                        $existing->waktu_scan = date('Y-m-d H:i:s');
                    }
                    $existing->status_kehadiran = $chosen;
                    $defaultKet = ($chosen === 'S')
                        ? 'Sakit (Input Guru - Mode Otomatis)'
                        : 'Izin (Input Guru - Mode Otomatis)';
                    $existing->keterangan = ($ketRaw !== '') ? mb_substr($ketRaw, 0, 200) : $defaultKet;
                    $existing->save(false);

                    if ($chosen === 'S') $countSakit++;
                    if ($chosen === 'I') $countIzin++;
                } else {
                    // Jika sebelumnya guru menandai S/I lalu dikembalikan ke Scan Otomatis, hapus tanda S/I-nya
                    if ($existing && in_array($existing->status_kehadiran, ['S', 'I'], true)) {
                        $existing->delete();
                    }
                }
            }

            $namaMapelLabel = Html::encode($pengampu->mataPelajaran ? $pengampu->mataPelajaran->nama_mapel : 'Mapel');
            $namaKelasLabel = Html::encode($pengampu->kelas ? $pengampu->kelas->nama_kelas : 'Kelas');
            $ringkasanSI = ($countSakit > 0 || $countIzin > 0)
                ? "Tercatat <b>{$countSakit} Sakit</b> dan <b>{$countIzin} Izin</b>."
                : "Tidak ada santri yang ditandai Sakit/Izin.";

            $judulFlash = $sudahAktif
                ? '✅ DATA SAKIT & IZIN DIPERBARUI:'
                : '✅ KELAS DINYALAKAN (MODE OTOMATIS):';

            Yii::$app->session->setFlash(
                'success',
                "<b>{$judulFlash}</b><br>Sesi <b>{$namaMapelLabel} ({$namaKelasLabel})</b> kini <b>AKTIF</b> di <b>Portal Absensi Terpadu</b>. {$ringkasanSI} Santri lainnya otomatis tercatat saat melakukan scan kartu."
            );
            return $this->redirect(['portal-guru']);
        }

        // Siapkan data presensi existing hari ini, data SantriSakit aktif, dan SantriPulang aktif
        $presensiMap = [];
        if ($sesi) {
            $presList = \common\models\Presensi::find()
                ->where(['sesi_id' => $sesi->id])
                ->andWhere(['between', 'waktu_scan', $tanggalSekarang . ' 00:00:00', $tanggalSekarang . ' 23:59:59'])
                ->all();
            foreach ($presList as $pr) {
                $presensiMap[(int)$pr->santri_id] = $pr;
            }
        }

        $sakitMap = [];
        if (!empty($validSantriIds) && class_exists('\common\models\SantriSakit')) {
            $sakitRows = \common\models\SantriSakit::find()
                ->where(['santri_id' => $validSantriIds])
                ->andWhere(['!=', 'status', \common\models\SantriSakit::STATUS_SEMBUH])
                ->andWhere(['<=', 'tanggal_mulai', $tanggalSekarang])
                ->andWhere(['or', ['tanggal_selesai' => null], ['>=', 'tanggal_selesai', $tanggalSekarang]])
                ->all();
            foreach ($sakitRows as $sk) {
                $sakitMap[(int)$sk->santri_id] = $sk;
            }
        }

        $pulangMap = [];
        if (!empty($validSantriIds) && class_exists('\common\models\SantriPulang')) {
            $pulangRows = \common\models\SantriPulang::find()
                ->where(['santri_id' => $validSantriIds, 'status' => \common\models\SantriPulang::STATUS_SEDANG_PULANG])
                ->andWhere(['<=', 'tanggal_pulang', $tanggalSekarang])
                ->andWhere(['>=', 'tanggal_kembali_rencana', $tanggalSekarang])
                ->all();
            foreach ($pulangRows as $pl) {
                $pulangMap[(int)$pl->santri_id] = $pl;
            }
        }

        return $this->render('input-sakit-izin', [
            'pengampu'     => $pengampu,
            'isMadin'      => $isMadin,
            'daftarSantri' => $daftarSantri,
            'presensiMap'  => $presensiMap,
            'sakitMap'     => $sakitMap,
            'pulangMap'    => $pulangMap,
            'sudahAktif'   => $sudahAktif,
            'sesi'         => $sesi,
        ]);
    }

    public function actionTutupKelas($id)
    {
        date_default_timezone_set('Asia/Jakarta');

        $sesi = \common\models\SesiAbsensi::findOne($id);
        if (!$sesi) {
            $sesi = \common\models\SesiAbsensi::findOne(['pengampu_id' => $id]);
        }
        
        // 🌟 ANTI PINGPONG: Tentukan tujuan pasti (Admin ke Index, Guru ke Portal)
        $user = Yii::$app->user->identity;
        $isAdmin = ($user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin() || $user->isPetugasAsrama() || $user->isDapur() || $user->isKeamanan()));
        $tujuanAman = $isAdmin ? ['index'] : ['portal-guru'];

        if (!$sesi) {
            Yii::$app->session->setFlash('error', 'Sesi tidak ditemukan.');
            return $this->redirect($tujuanAman); 
        }

        // Verifikasi kepemilikan / hak akses sesi
        $sesi = $this->findModel($sesi->id);

        // Matikan status sesi
        $sesi->status_aktif = 0;
        $sesi->save(false);

        // Jika ini kelas KBM pengampu
        if ($sesi->pengampu_id) {
            $absen = \common\models\AbsenMengajar::findOne([
                'jadwal_id' => $sesi->pengampu_id,
                'tanggal' => date('Y-m-d')
            ]);
            if ($absen) {
                $absen->status = \common\models\AbsenMengajar::STATUS_HADIR;
                $absen->save(false);
            }

            $pengampu = \common\models\Pengampu::findOne($sesi->pengampu_id);
            if ($pengampu) {
                $idKelas = $pengampu->kelas_id;
                $tanggalSekarang = date('Y-m-d');
                
                $daftarSantri = ($sesi->kategori == 'Pesantren') 
                    ? \common\models\Santri::find()->where(['kelas_madin_id' => $idKelas, 'status_aktif' => 1])->all()
                    : \common\models\Santri::find()->where(['kelas_id' => $idKelas, 'status_aktif' => 1])->all();

                $rekapNamaAlfa = []; 

                foreach ($daftarSantri as $santri) {
                    $sudahAbsen = \common\models\Presensi::find()->where([
                        'sesi_id' => $sesi->id,
                        'santri_id' => $santri->id
                    ])
                    ->andWhere(['between', 'waktu_scan', $tanggalSekarang . ' 00:00:00', $tanggalSekarang . ' 23:59:59']) 
                    ->exists();

                    if (!$sudahAbsen) {
                        // 1. Cek apakah santri sedang izin pulang resmi lewat keamanan
                        $izinPulang = \common\models\SantriPulang::find()
                            ->where(['santri_id' => $santri->id, 'status' => \common\models\SantriPulang::STATUS_SEDANG_PULANG])
                            ->andWhere(['<=', 'tanggal_pulang', $tanggalSekarang])
                            ->andWhere(['>=', 'tanggal_kembali_rencana', $tanggalSekarang])
                            ->one();

                        // 2. Cek apakah santriwati sedang udzur haid (khusus sesi sholat berjamaah)
                        $isSesiJamaah = ($sesi->kategori == 'Jamaah' || stripos((string)$sesi->nama_sesi, 'shalat') !== false || stripos((string)$sesi->nama_sesi, 'jamaah') !== false);
                        $isHaid = false;
                        if ($isSesiJamaah && strtoupper((string)$santri->jenis_kelamin) === 'P') {
                            $isHaid = class_exists('\common\models\SantriHaid') && \common\models\SantriHaid::isHaidAktif($santri->id, $tanggalSekarang);
                        }

                        // 3. Cek apakah santri sedang sakit aktif (Asrama, UKS, RS, Rumah)
                        $sakitAktif = class_exists('\common\models\SantriSakit') ? \common\models\SantriSakit::getSakitAktifRecord($santri->id, $tanggalSekarang) : null;

                        if ($izinPulang) {
                            $absenPulang = new \common\models\Presensi();
                            $absenPulang->sesi_id = $sesi->id;
                            $absenPulang->santri_id = $santri->id;
                            $absenPulang->status_kehadiran = 'Pulang';
                            $absenPulang->keterangan = 'Izin Pulang Resmi (No. ' . $izinPulang->nomor_surat . ')';
                            $absenPulang->waktu_scan = date('Y-m-d H:i:s');
                            $absenPulang->save(false);
                        } elseif ($isHaid) {
                            $absenHaid = new \common\models\Presensi();
                            $absenHaid->sesi_id = $sesi->id;
                            $absenHaid->santri_id = $santri->id;
                            $absenHaid->status_kehadiran = 'I';
                            $absenHaid->keterangan = "Udzur Syar'i / Izin Haid (Pos Keamanan)";
                            $absenHaid->waktu_scan = date('Y-m-d H:i:s');
                            $absenHaid->save(false);
                        } elseif ($sakitAktif) {
                            $absenSakit = new \common\models\Presensi();
                            $absenSakit->sesi_id = $sesi->id;
                            $absenSakit->santri_id = $santri->id;
                            $absenSakit->status_kehadiran = 'S';
                            $lokasiRawat = !empty($sakitAktif->status) ? ' (' . $sakitAktif->status . ')' : '';
                            $keluhan = !empty($sakitAktif->keluhan) ? ': ' . $sakitAktif->keluhan : '';
                            $absenSakit->keterangan = 'Sakit' . $lokasiRawat . $keluhan;
                            $absenSakit->waktu_scan = date('Y-m-d H:i:s');
                            $absenSakit->save(false);
                        } else {
                            $absenAlfa = new \common\models\Presensi();
                            $absenAlfa->sesi_id = $sesi->id;
                            $absenAlfa->santri_id = $santri->id;
                            $absenAlfa->status_kehadiran = 'A'; 
                            $absenAlfa->keterangan = 'Tanpa Keterangan (Ditutup manual oleh guru/admin)';
                            $absenAlfa->waktu_scan = date('Y-m-d H:i:s');
                            $absenAlfa->save(false);

                            $rekapNamaAlfa[] = $santri->nama_lengkap;
                        }
                    }
                }

                if (!empty($rekapNamaAlfa)) {
                    $waktuKejadian = date('Y-m-d H:i:s');
                    $this->kirimNotifRekapAlfaWaliKelas($rekapNamaAlfa, $idKelas, $sesi->nama_sesi, $waktuKejadian);
                }
            }
        }

        Yii::$app->session->setFlash('success', 'Sesi kelas berhasil ditutup.');
        return $this->redirect($tujuanAman);
    }

    public function actionTandaiManual($sesi_id, $santri_id, $status)
    {
        date_default_timezone_set('Asia/Jakarta');
        $sesi = $this->findModel($sesi_id);

        $status = trim((string)$status);
        $allowedStatuses = ['Hadir', 'H', 'Terlambat', 'S', 'I', 'A'];
        if (!in_array($status, $allowedStatuses, true)) {
            Yii::$app->session->setFlash('error', 'Status kehadiran tidak valid.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['scan-kelas', 'id' => $sesi->id]));
        }

        $santri = \common\models\Santri::findOne((int)$santri_id);
        if (!$santri || (int)$santri->status_aktif !== 1) {
            Yii::$app->session->setFlash('error', 'Data santri tidak ditemukan atau sudah tidak aktif.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['scan-kelas', 'id' => $sesi->id]));
        }

        // Verifikasi santri benar-benar anggota kelas/unit sesi ini
        if (!empty($sesi->pengampu_id)) {
            $pengampu = \common\models\Pengampu::findOne($sesi->pengampu_id);
            if ($pengampu) {
                $pesantrenUnitId = User::resolvePesantrenUnitId();
                $isSesiMadin = ((int)$pengampu->unit_id === $pesantrenUnitId || $sesi->kategori === 'Pesantren');
                $kelasSantri = $isSesiMadin ? (int)$santri->kelas_madin_id : (int)$santri->kelas_id;
                if ($kelasSantri !== (int)$pengampu->kelas_id) {
                    throw new ForbiddenHttpException('Santri tersebut bukan anggota kelas pada sesi ini.');
                }
            }
        } elseif ($sesi->kategori === 'Akademik' && !empty($sesi->unit_id)) {
            if ((int)$santri->unit_id !== (int)$sesi->unit_id) {
                throw new ForbiddenHttpException('Santri tersebut berasal dari unit pendidikan yang berbeda.');
            }
        }

        $tglSekarang = date('Y-m-d');
        $dataAbsen = \common\models\Presensi::find()
            ->where(['sesi_id' => $sesi->id, 'santri_id' => $santri->id])
            ->andWhere(['>=', 'waktu_scan', $tglSekarang . ' 00:00:00'])
            ->andWhere(['<=', 'waktu_scan', $tglSekarang . ' 23:59:59'])
            ->one();

        $oldStatus = $dataAbsen ? $dataAbsen->status_kehadiran : null;

        if (!$dataAbsen) {
            $dataAbsen = new \common\models\Presensi();
            $dataAbsen->sesi_id = $sesi->id;
            $dataAbsen->santri_id = $santri->id;
        }

        $labelMap = [
            'Hadir' => 'Hadir',
            'H' => 'Hadir',
            'Terlambat' => 'Terlambat',
            'S' => 'Sakit',
            'I' => 'Izin',
            'A' => 'Alpa',
        ];
        $keteranganTxt = $labelMap[$status] ?? $status;

        $dataAbsen->status_kehadiran = $status;
        $dataAbsen->keterangan = 'Diinput manual oleh Guru/Petugas (' . $keteranganTxt . ')';
        $dataAbsen->waktu_scan = date('Y-m-d H:i:s');

        if ($dataAbsen->save()) {
            \common\models\AuditLog::record('tandai_manual', 'Presensi', $dataAbsen->id, $oldStatus, $status);
            Yii::$app->session->setFlash('success', "Santri berhasil ditandai sebagai {$keteranganTxt}.");
        } else {
            Yii::$app->session->setFlash('error', 'Gagal memperbarui status kehadiran.');
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['scan-kelas', 'id' => $sesi->id]));
    }

    public function actionScanKelas($id)
    {
        $user = Yii::$app->user->identity;
        $isAdminOrAsrama = ($user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin() || $user->isPetugasAsrama() || $user->isDapur() || $user->isKeamanan()));
        $tujuanAman = $isAdminOrAsrama ? ['index'] : ['portal-guru'];

        try {
            $model = $this->findModel($id);
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', 'Sesi absensi tidak ditemukan atau Anda tidak memiliki hak akses.');
            return $this->redirect($tujuanAman);
        }

        // 🌟 JIKA MATI (0) ATAU DISEGEL (5), KELUARKAN DARI SCANNER
        if (!$model || $model->status_aktif == 0 || $model->status_aktif == 5) {
            Yii::$app->session->setFlash('warning', 'Sesi absensi ini sudah tidak aktif / ditutup.');
            return $this->redirect($tujuanAman);
        }

        date_default_timezone_set('Asia/Jakarta');
        $tglSekarang = date('Y-m-d');
        $jamSekarang = date('H:i:s');
        
        $hariMap = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $hariIniNama = $hariMap[date('l')];

        // Validasi pembatasan waktu hanya jika user BUKAN admin/petugas asrama DAN sesi adalah Akademik (KBM guru)
        if (!$isAdminOrAsrama && $model->kategori == 'Akademik') {
            if (!empty($model->tanggal) && $model->tanggal != $tglSekarang) {
                Yii::$app->session->setFlash('error', '🛑 Sesi absensi ini khusus untuk tanggal ' . date('d M Y', strtotime($model->tanggal)));
                return $this->redirect($tujuanAman);
            }

            if (empty($model->tanggal) && !empty($model->hari_rutinan)) {
                if (!self::cekKesesuaianHari($model->hari_rutinan, $hariIniNama)) {
                    Yii::$app->session->setFlash('error', '🛑 Sesi ini adalah rutinan khusus hari <b>' . $model->hari_rutinan . '</b>. (Sekarang hari ' . $hariIniNama . ')');
                    return $this->redirect($tujuanAman);
                }
            }

            if (!empty($model->waktu_mulai) && !empty($model->waktu_selesai)) {
                $batasBuka = date('H:i:s', strtotime('-15 minutes', strtotime($model->waktu_mulai)));
                if ($jamSekarang > $model->waktu_selesai) {
                    Yii::$app->session->setFlash('error', '🛑 Jam pelajaran kelas ini sudah habis/berakhir!');
                    return $this->redirect($tujuanAman);
                }
                if ($jamSekarang < $batasBuka) {
                    Yii::$app->session->setFlash('warning', '⏳ Sabar, kelas baru bisa di-Scan 15 menit sebelum jam ' . substr($model->waktu_mulai,0,5) . ' WIB.');
                    return $this->redirect($tujuanAman);
                }
            }
        }

        $this->layout = 'main-login'; 
        return $this->render('scan-kelas', [
            'model' => $model,
        ]);
    }

    public function actionRekap()
    {
        $user = Yii::$app->user->identity;
        $isSuperadmin = ($user->role == 1 || strtolower(trim((string)$user->role)) === 'admin');
        $userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : $user->unit_id;
        $roleUser = strtolower(trim((string)$user->role));

        // Petugas asrama hanya diperuntukkan untuk mengelola sesi absensi makan & jamaah
        if (in_array($roleUser, ['petugas_asrama', 'dapur', 'keamanan', 'piket_asrama'])) {
            return $this->redirect(['index']);
        }

        if (empty($userUnitId) && strpos($roleUser, 'admin_') === 0) {
            $userUnitId = (int)substr($roleUser, 6);
        }

        $tglMulai = Yii::$app->request->get('tgl_mulai', date('Y-m-01'));
        $tglSelesai = Yii::$app->request->get('tgl_selesai', date('Y-m-t'));
        $kelas_id = Yii::$app->request->get('kelas_id');
        $q = Yii::$app->request->get('q');
        $export = Yii::$app->request->get('export');

        $mulaiJam = $tglMulai . ' 00:00:00';
        $selesaiJam = $tglSelesai . ' 23:59:59';

        $selectArray = [
            'id' => 'santri.id',
            'nis' => 'santri.nis',
            'nama_lengkap' => 'santri.nama_lengkap',
            'kelas_id' => 'santri.kelas_id',
            'kelas_madin_id' => 'santri.kelas_madin_id',
            'unit_id' => 'santri.unit_id',
            'kode_santri' => 'santri.kode_santri',
            'komplek' => 'santri.komplek',
            'kegiatan' => 'sesi_absensi.nama_sesi', 
            'count_hadir' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('Hadir', 'H', 'Terlambat') THEN 1 ELSE 0 END), 0)"),
            'count_sakit' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('S', 'Sakit') THEN 1 ELSE 0 END), 0)"),
            'count_izin'  => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('I', 'Izin', 'Pulang', 'P') THEN 1 ELSE 0 END), 0)"),
            'count_alpha' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('A', 'Alfa', 'Alpa') THEN 1 ELSE 0 END), 0)"),
        ];

        $pesantrenUnitId = User::resolvePesantrenUnitId();

        $queryAkademik = (new \yii\db\Query())
            ->select($selectArray)
            ->from('santri')
            ->innerJoin('presensi', 'presensi.santri_id = santri.id')
            ->innerJoin('sesi_absensi', 'presensi.sesi_id = sesi_absensi.id')
            ->where(['santri.status_aktif' => 1])
            ->andWhere(['or', ['sesi_absensi.kategori' => 'Akademik'], ['sesi_absensi.kategori' => null], ['sesi_absensi.kategori' => '']])
            ->andWhere(['between', 'presensi.waktu_scan', $mulaiJam, $selesaiJam])
            ->groupBy(['santri.id', 'sesi_absensi.nama_sesi']);

        if (!$isSuperadmin && $userUnitId && $userUnitId > 0 && (int)$userUnitId !== $pesantrenUnitId) {
            $queryAkademik->andWhere(['santri.unit_id' => $userUnitId]);
        }
        if ($kelas_id) { $queryAkademik->andWhere(['santri.kelas_id' => $kelas_id]); }
        if ($q) { $queryAkademik->andWhere(['or', ['like', 'santri.nama_lengkap', $q], ['like', 'santri.nis', $q]]); }

        $dataProviderAkademik = new \yii\data\ArrayDataProvider([
            'allModels' => $queryAkademik->all(),
            'pagination' => ['pageSize' => 50],
            'sort' => ['attributes' => ['nama_lengkap', 'kegiatan'], 'defaultOrder' => ['nama_lengkap' => SORT_ASC, 'kegiatan' => SORT_ASC]],
        ]);

        $queryPesantren = (new \yii\db\Query())
            ->select($selectArray)
            ->from('santri')
            ->innerJoin('presensi', 'presensi.santri_id = santri.id')
            ->innerJoin('sesi_absensi', 'presensi.sesi_id = sesi_absensi.id')
            ->where(['santri.status_aktif' => 1])
            ->andWhere(['!=', 'sesi_absensi.kategori', 'Akademik'])
            ->andWhere(['is not', 'sesi_absensi.kategori', null])
            ->andWhere(['!=', 'sesi_absensi.kategori', ''])
            ->andWhere(['between', 'presensi.waktu_scan', $mulaiJam, $selesaiJam])
            ->groupBy(['santri.id', 'sesi_absensi.nama_sesi']);

        // Formal unit admins (admin_1/admin_2/dll.) hanya boleh melihat santri unitnya sendiri
        if (!$isSuperadmin && $userUnitId && $userUnitId > 0 && (int)$userUnitId !== $pesantrenUnitId) {
            $queryPesantren->andWhere(['santri.unit_id' => $userUnitId]);
        }
        if ($kelas_id) { $queryPesantren->andWhere(['santri.kelas_madin_id' => $kelas_id]); }
        if ($q) { $queryPesantren->andWhere(['or', ['like', 'santri.nama_lengkap', $q], ['like', 'santri.nis', $q]]); }

        $dataProviderPesantren = new \yii\data\ArrayDataProvider([
            'allModels' => $queryPesantren->all(),
            'pagination' => ['pageSize' => 50],
            'sort' => ['attributes' => ['nama_lengkap', 'kegiatan'], 'defaultOrder' => ['nama_lengkap' => SORT_ASC, 'kegiatan' => SORT_ASC]],
        ]);

        $queryKegiatan = (new \yii\db\Query())
            ->select([
                'kegiatan' => 'sesi_absensi.nama_sesi',
                'kategori' => new \yii\db\Expression("MAX(sesi_absensi.kategori)"), 
                'count_hadir' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('Hadir', 'H', 'Terlambat') THEN 1 ELSE 0 END), 0)"),
                'count_sakit' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('S', 'Sakit') THEN 1 ELSE 0 END), 0)"),
                'count_izin'  => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('I', 'Izin', 'Pulang', 'P') THEN 1 ELSE 0 END), 0)"),
                'count_alpha' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('A', 'Alfa', 'Alpa') THEN 1 ELSE 0 END), 0)"),
            ])
            ->from('sesi_absensi')
            ->leftJoin('presensi', 'presensi.sesi_id = sesi_absensi.id')
            ->where(['between', 'presensi.waktu_scan', $mulaiJam, $selesaiJam])
            ->groupBy('sesi_absensi.nama_sesi');

        $kegiatan = Yii::$app->request->get('kegiatan');
        if (!empty($kegiatan)) {
            $queryKegiatan->andWhere(['sesi_absensi.nama_sesi' => $kegiatan]);
        }

        // 🛡️ BATASI KEGIATAN PER UNIT UNTUK ADMIN UNIT (ANTI BOCOR ROLE/DATA)
        if (!$isSuperadmin && $userUnitId && $userUnitId > 0) {
            if ((int)$userUnitId === $pesantrenUnitId) {
                $queryKegiatan->andWhere(['or', ['sesi_absensi.unit_id' => $pesantrenUnitId], ['!=', 'sesi_absensi.kategori', 'Akademik']]);
            } else {
                $queryKegiatan->andWhere(['sesi_absensi.unit_id' => $userUnitId]);
            }
        }

        $dataProviderKegiatan = new \yii\data\ArrayDataProvider([
            'allModels' => $queryKegiatan->all(),
            'pagination' => ['pageSize' => 50],
            'sort' => ['attributes' => ['kegiatan'], 'defaultOrder' => ['kegiatan' => SORT_ASC]],
        ]);

        $statFormal = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpha' => 0];
        foreach ($dataProviderAkademik->allModels as $row) {
            $statFormal['hadir'] += (int)($row['count_hadir'] ?? 0);
            $statFormal['sakit'] += (int)($row['count_sakit'] ?? 0);
            $statFormal['izin']  += (int)($row['count_izin'] ?? 0);
            $statFormal['alpha'] += (int)($row['count_alpha'] ?? 0);
        }

        $statMadin = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpha' => 0];
        foreach ($dataProviderPesantren->allModels as $row) {
            $statMadin['hadir'] += (int)($row['count_hadir'] ?? 0);
            $statMadin['sakit'] += (int)($row['count_sakit'] ?? 0);
            $statMadin['izin']  += (int)($row['count_izin'] ?? 0);
            $statMadin['alpha'] += (int)($row['count_alpha'] ?? 0);
        }

        if ($export === 'excel') {
            $namaFile = SecurityHelper::sanitizeDownloadFilename(
                "Rekap_Absensi_" . $tglMulai . "_SD_" . $tglSelesai . ".xls",
                'Rekap_Absensi.xls'
            );
            header("Content-type: application/vnd-ms-excel");
            header("Content-Disposition: attachment; filename=\"{$namaFile}\"");
            header("Pragma: no-cache");
            header("Expires: 0");

            return $this->renderPartial('rekap_excel', [
                'periode' => $tglMulai . " s/d " . $tglSelesai,
                'dataAkademik' => $dataProviderAkademik->allModels,
                'dataPesantren' => $dataProviderPesantren->allModels,
            ]);
        }

        return $this->render('rekap', [
            'statFormal' => $statFormal,
            'statMadin' => $statMadin,
            'dataProviderAkademik' => $dataProviderAkademik,
            'dataProviderPesantren' => $dataProviderPesantren,
            'dataProviderKegiatan' => $dataProviderKegiatan,
        ]);
    }

    public function actionDetailKegiatan($kegiatan)
    {
        $tglMulai = Yii::$app->request->get('tgl_mulai');
        $tglSelesai = Yii::$app->request->get('tgl_selesai');
        $q = Yii::$app->request->get('q');

        if (empty($tglMulai)) $tglMulai = '2000-01-01'; 
        if (empty($tglSelesai)) $tglSelesai = date('Y-m-d'); 

        $mulaiJam = $tglMulai . ' 00:00:00';
        $selesaiJam = $tglSelesai . ' 23:59:59';

        $selectArray = [
            'id' => 'santri.id',
            'nis' => 'santri.nis',
            'nama_lengkap' => 'santri.nama_lengkap',
            'kegiatan' => 'sesi_absensi.nama_sesi',
            'count_hadir' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('Hadir', 'H') THEN 1 ELSE 0 END), 0)"),
            'count_sakit' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('S', 'Sakit') THEN 1 ELSE 0 END), 0)"),
            'count_izin'  => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('I', 'Izin', 'Pulang', 'P') THEN 1 ELSE 0 END), 0)"),
            'count_alpha' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN presensi.status_kehadiran IN ('A', 'Alfa') THEN 1 ELSE 0 END), 0)"),
        ];

        $queryDetail = (new \yii\db\Query())
            ->select($selectArray)
            ->from('santri')
            ->innerJoin('presensi', 'presensi.santri_id = santri.id')
            ->innerJoin('sesi_absensi', 'presensi.sesi_id = sesi_absensi.id')
            ->where(['santri.status_aktif' => 1])
            ->andWhere(['sesi_absensi.nama_sesi' => $kegiatan]) 
            ->andWhere(['between', 'presensi.waktu_scan', $mulaiJam, $selesaiJam]) 
            ->groupBy(['santri.id', 'sesi_absensi.nama_sesi']);

        $user = Yii::$app->user->identity;
        $roleUser = strtolower(trim((string)($user->role ?? '')));
        $isSuperadmin = ($user && ($user->isSuperAdmin() || $user->isPengasuh()));
        $userUnitId = ($user && method_exists($user, 'getMappedUnitId')) ? $user->getMappedUnitId() : ($user->unit_id ?? null);
        if ((empty($userUnitId) || $userUnitId <= 0) && strpos($roleUser, 'admin_') === 0) {
            $userUnitId = (int)substr($roleUser, 6);
        }
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        // 🛡️ CEK KEPEMILIKAN KEGIATAN & DATA SANTRI SESUAI UNIT / GURU (ANTI BOCOR ROLE & ANTI unit_id = -1)
        if (!$isSuperadmin) {
            if ($user && $user->isGuru()) {
                $guru = $this->resolveCurrentGuru();
                if ($guru) {
                    $pengampuIds = \common\models\Pengampu::find()->select('id')->where(['guru_id' => $guru->id])->column();
                    if (!empty($pengampuIds)) {
                        $queryDetail->andWhere(['sesi_absensi.pengampu_id' => $pengampuIds]);
                    } else {
                        $queryDetail->andWhere('0=1');
                    }
                } else {
                    $queryDetail->andWhere('0=1');
                }
            } elseif ($userUnitId !== null && (int)$userUnitId > 0) {
                if ((int)$userUnitId === $pesantrenUnitId) {
                    $queryDetail->andWhere([
                        'or',
                        ['sesi_absensi.unit_id' => $pesantrenUnitId],
                        ['!=', 'sesi_absensi.kategori', 'Akademik'],
                        ['not', ['santri.kelas_madin_id' => null]]
                    ]);
                } else {
                    $queryDetail->andWhere([
                        'or',
                        ['sesi_absensi.unit_id' => (int)$userUnitId],
                        ['santri.unit_id' => (int)$userUnitId]
                    ]);
                }
            } else {
                $queryDetail->andWhere('0=1');
            }
        }

        if ($q) {
            $queryDetail->andWhere(['or', ['like', 'santri.nama_lengkap', $q], ['like', 'santri.nis', $q]]);
        }

        $dataProvider = new \yii\data\ArrayDataProvider([
            'allModels' => $queryDetail->all(),
            'pagination' => ['pageSize' => 100], 
            'sort' => ['attributes' => ['nama_lengkap'], 'defaultOrder' => ['nama_lengkap' => SORT_ASC]],
        ]);

        return $this->render('detail-kegiatan', [
            'kegiatan' => $kegiatan,
            'dataProvider' => $dataProvider,
            'tglMulai' => $tglMulai,
            'tglSelesai' => $tglSelesai,
            'q' => $q
        ]);
    }

    public function actionInputNilai($id)
    {
        $pengampu = \common\models\Pengampu::findOne($id);
        if (!$pengampu) {
            Yii::$app->session->setFlash('error', 'Jadwal tidak ditemukan.');
            return $this->redirect(['portal-guru']);
        }

        $user = Yii::$app->user->identity;
        if ($user && $user->isGuru()) {
            $guru = $this->resolveCurrentGuru();
            if (!$guru || (int)$pengampu->guru_id !== (int)$guru->id) {
                throw new ForbiddenHttpException('Anda hanya dapat menginput nilai untuk mata pelajaran yang Anda ampu.');
            }
        } elseif ($user && $user->isUnitAdmin()) {
            $userUnitId = $user->getMappedUnitId();
            if ($userUnitId === null || $userUnitId <= 0 || (int)$pengampu->unit_id !== (int)$userUnitId) {
                throw new ForbiddenHttpException('Anda tidak memiliki izin menginput nilai di luar unit Anda.');
            }
        }

        $unitId = $pengampu->unit_id ?? ($pengampu->kelas->unit_id ?? 0);
        $isMadin = ((int)$unitId === User::resolvePesantrenUnitId());

        if ($isMadin) {
            $daftarSantri = \common\models\Santri::find()->where(['kelas_madin_id' => $pengampu->kelas_id, 'status_aktif' => 1])->orderBy(['nama_lengkap' => SORT_ASC])->all();
        } else {
            $daftarSantri = \common\models\Santri::find()->where(['kelas_id' => $pengampu->kelas_id, 'status_aktif' => 1])->orderBy(['nama_lengkap' => SORT_ASC])->all();
        }

        // Allowlist ID santri resmi kelas ini agar POST tidak bisa memanipulasi nilai santri kelas/unit lain
        $allowedSantriIds = [];
        foreach ($daftarSantri as $santriItem) {
            $allowedSantriIds[(int)$santriItem->id] = true;
        }

        if (Yii::$app->request->isPost) {
            $postData = Yii::$app->request->post('Nilai');
            if (is_array($postData)) {
                $invalidCount = 0;
                $savedCount = 0;
                foreach ($postData as $santri_id => $data) {
                    $santriIdInt = (int)$santri_id;
                    if (!isset($allowedSantriIds[$santriIdInt]) || !is_array($data)) {
                        continue;
                    }

                    $rawTugas = $data['nilai_tugas'] ?? 0;
                    $rawUts   = $data['nilai_uts'] ?? 0;
                    $rawUas   = $data['nilai_uas'] ?? 0;

                    if (
                        ($rawTugas !== '' && !is_numeric($rawTugas)) ||
                        ($rawUts !== '' && !is_numeric($rawUts)) ||
                        ($rawUas !== '' && !is_numeric($rawUas))
                    ) {
                        $invalidCount++;
                        continue;
                    }

                    $nTugas = ($rawTugas === '' ? 0.0 : (float)$rawTugas);
                    $nUts   = ($rawUts === '' ? 0.0 : (float)$rawUts);
                    $nUas   = ($rawUas === '' ? 0.0 : (float)$rawUas);

                    if ($nTugas < 0 || $nTugas > 100 || $nUts < 0 || $nUts > 100 || $nUas < 0 || $nUas > 100) {
                        $invalidCount++;
                        continue;
                    }

                    $nilai = \common\models\Nilai::find()->where(['pengampu_id' => $pengampu->id, 'santri_id' => $santriIdInt])->one();

                    if (!$nilai) {
                        $nilai = new \common\models\Nilai();
                        $nilai->pengampu_id = $pengampu->id;
                        $nilai->santri_id = $santriIdInt;
                    }

                    $nAkhir = round(($nTugas * 0.3) + ($nUts * 0.3) + ($nUas * 0.4), 2);
                    if ($nAkhir >= 90) { $grade = 'A'; } elseif ($nAkhir >= 80) { $grade = 'B'; } elseif ($nAkhir >= 70) { $grade = 'C'; } elseif ($nAkhir >= 60) { $grade = 'D'; } else { $grade = 'E'; }

                    $nilai->nilai_tugas = $nTugas;
                    $nilai->nilai_uts   = $nUts;
                    $nilai->nilai_uas   = $nUas;
                    $nilai->nilai_akhir = $nAkhir;
                    $nilai->grade       = $grade;
                    $nilai->keterangan  = isset($data['keterangan']) ? trim((string)$data['keterangan']) : '';

                    if ($nilai->save()) {
                        $savedCount++;
                    } else {
                        $invalidCount++;
                    }
                }

                if ($invalidCount > 0) {
                    Yii::$app->session->setFlash('warning', "{$savedCount} nilai disimpan, namun {$invalidCount} data ditolak karena nilai harus berupa angka antara 0 sampai 100.");
                } else {
                    Yii::$app->session->setFlash('success', 'NILAI BERHASIL DISIMPAN! Sistem telah menghitung Nilai Akhir dan Grade.');
                }
                return $this->refresh();
            }
        }

        return $this->render('input-nilai', ['pengampu' => $pengampu, 'daftarSantri' => $daftarSantri, 'isMadin' => $isMadin]);
    }

    public function actionRekapNilai()
    {
        $user = Yii::$app->user->identity;
        $isSuperadmin = $user && ($user->isSuperAdmin() || $user->isPengasuh());
        $userUnitId = $user ? $user->getMappedUnitId() : null;
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $roleUser = $user ? $user->getRoleLower() : '';

        $kelas_id = Yii::$app->request->get('kelas_id');
        $q = Yii::$app->request->get('q');

        $query = \common\models\Nilai::find()->joinWith(['santri', 'pengampu']);

        if (!$isSuperadmin) {
            if ($user && $user->isGuru()) {
                $guru = $this->resolveCurrentGuru();
                if ($guru) {
                    $query->andWhere(['pengampu.guru_id' => (int)$guru->id]);
                } else {
                    $query->where('0=1');
                }
            } elseif ($userUnitId !== null && $userUnitId > 0) {
                if ((int)$userUnitId === $pesantrenUnitId) {
                    $query->andWhere(['or', ['santri.unit_id' => $pesantrenUnitId], ['pengampu.unit_id' => $pesantrenUnitId]]);
                } else {
                    $query->andWhere(['santri.unit_id' => (int)$userUnitId]);
                }
            } else {
                $query->where('0=1');
            }
        }

        if ($kelas_id) { $query->andWhere(['pengampu.kelas_id' => $kelas_id]); }
        if ($q) { $query->andWhere(['or', ['like', 'santri.nama_lengkap', $q], ['like', 'santri.nis', $q]]); }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query->orderBy(['nilai_akhir' => SORT_DESC]), 
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('rekap-nilai', ['dataProvider' => $dataProvider, 'kelas_id' => $kelas_id, 'q' => $q, 'isSuperadmin' => $isSuperadmin, 'userUnitId' => $userUnitId, 'roleUser' => $roleUser]);
    }

    public function actionCatatanWali($id)
    {
        $santri = \common\models\Santri::findOne($id);
        if (!$santri) throw new \yii\web\NotFoundHttpException('Data santri tidak ditemukan.');
        $this->verifyWaliOrUnitSantriAccess($santri);

        if (Yii::$app->request->isPost) {
            $rawSakit = Yii::$app->request->post('sakit', 0);
            $rawIzin  = Yii::$app->request->post('izin', 0);
            $rawAlpa  = Yii::$app->request->post('alpa', 0);

            if (!is_numeric($rawSakit) || !is_numeric($rawIzin) || !is_numeric($rawAlpa) || (int)$rawSakit < 0 || (int)$rawIzin < 0 || (int)$rawAlpa < 0) {
                Yii::$app->session->setFlash('error', 'Jumlah Sakit, Izin, dan Alpa harus berupa angka bulat non-negatif (>= 0).');
                return $this->render('catatan-wali', ['santri' => $santri]);
            }

            $attrsToSave = [];
            if ($santri->hasAttribute('catatan_wali')) {
                $santri->catatan_wali = trim((string)Yii::$app->request->post('catatan_wali', ''));
                $attrsToSave[] = 'catatan_wali';
            }
            if ($santri->hasAttribute('is_naik_kelas')) {
                $santri->is_naik_kelas = Yii::$app->request->post('is_naik_kelas');
                $attrsToSave[] = 'is_naik_kelas';
            }
            $santri->sakit = (int)$rawSakit;
            $santri->izin  = (int)$rawIzin;
            $santri->alpa  = (int)$rawAlpa;
            $attrsToSave = array_merge($attrsToSave, ['sakit', 'izin', 'alpa']);

            if ($santri->save(true, $attrsToSave)) {
                Yii::$app->session->setFlash('success', '✅ Mantap! Data Kehadiran & Catatan untuk <b>' . Html::encode($santri->nama_lengkap) . '</b> berhasil disimpan.');
                return $this->refresh();
            } else {
                Yii::$app->session->setFlash('error', 'Gagal menyimpan catatan wali. Pastikan semua data valid.');
            }
        }
        return $this->render('catatan-wali', ['santri' => $santri]);
    }

    public function actionPrestasi($id)
    {
        $santri = \common\models\Santri::findOne($id);
        if (!$santri) throw new \yii\web\NotFoundHttpException('Data santri tidak ditemukan.');
        $this->verifyWaliOrUnitSantriAccess($santri);

        if (Yii::$app->request->isPost) {
            Yii::$app->db->createCommand()->insert('prestasi_siswa', [
                'santri_id' => $santri->id,
                'nama_prestasi' => Yii::$app->request->post('nama_prestasi'),
                'tingkat' => Yii::$app->request->post('tingkat'),
                'keterangan' => Yii::$app->request->post('keterangan')
            ])->execute();

            Yii::$app->session->setFlash('success', 'Prestasi santri berhasil ditambahkan!');
            return $this->refresh();
        }

        $listPrestasi = (new \yii\db\Query())->from('prestasi_siswa')->where(['santri_id' => $santri->id])->all();
        return $this->render('prestasi', ['santri' => $santri, 'listPrestasi' => $listPrestasi]);
    }

    public function actionHapusPrestasi($id, $santri_id)
    {
        $santri = \common\models\Santri::findOne($santri_id);
        if (!$santri) throw new \yii\web\NotFoundHttpException('Data santri tidak ditemukan.');
        $this->verifyWaliOrUnitSantriAccess($santri);

        Yii::$app->db->createCommand()->delete('prestasi_siswa', ['id' => $id, 'santri_id' => $santri->id])->execute();
        Yii::$app->session->setFlash('warning', 'Data prestasi berhasil dihapus.');
        return $this->redirect(['prestasi', 'id' => $santri->id]);
    }

    public function actionPusatCetak()
    {
        $guru = $this->resolveCurrentGuru();
        if (!$guru) {
            Yii::$app->session->setFlash('error', 'Akses ditolak. Anda tidak terdaftar sebagai Wali Kelas.');
            return $this->redirect(['site/index']);
        }

        $kelasWali = \common\models\Kelas::find()->where(['guru_id' => $guru->id])->all();
        $kelasIds = \yii\helpers\ArrayHelper::getColumn($kelasWali, 'id');
        $daftarSantri = !empty($kelasIds)
            ? \common\models\Santri::find()->where(['status_aktif' => 1])->andWhere(['or', ['kelas_id' => $kelasIds], ['kelas_madin_id' => $kelasIds]])->orderBy(['nama_lengkap' => SORT_ASC])->all()
            : [];

        return $this->render('pusat-cetak', ['guru' => $guru, 'kelasWali' => $kelasWali, 'daftarSantri' => $daftarSantri]);
    }

    public function actionInputKepribadian($id)
    {
        $model = \common\models\Santri::findOne($id);
        if (!$model) throw new \yii\web\NotFoundHttpException('Data Santri tidak ditemukan.');
        $this->verifyWaliOrUnitSantriAccess($model);

        if (Yii::$app->request->isPost) {
            $postData = Yii::$app->request->post($model->formName());
            if (!is_array($postData)) {
                $postData = Yii::$app->request->post();
            }

            $allowedAttrs = [
                'kepribadian_adab', 'kepribadian_disiplin', 'kepribadian_rapi', 'kepribadian_bersih',
                'nilai_jamaah', 'ket_jamaah',
                'catatan_madin', 'madin_izin', 'madin_sakit', 'madin_alpha',
                'madin_adab', 'madin_disiplin', 'madin_rapi',
                'sakit', 'izin', 'alpa', 'catatan_wali',
            ];
            $attrsToSave = [];
            foreach ($allowedAttrs as $attr) {
                if (array_key_exists($attr, $postData) && ($model->hasAttribute($attr) || property_exists($model, $attr))) {
                    $model->$attr = $postData[$attr];
                    $attrsToSave[] = $attr;
                }
            }

            if (!empty($attrsToSave) && $model->save(true, $attrsToSave)) {
                Yii::$app->session->setFlash('success', '✅ Data Kepribadian & Jamaah atas nama <b>' . Html::encode($model->nama_lengkap) . '</b> berhasil diperbarui!');
                return $this->redirect(SecurityHelper::safeRedirectBack(['portal-guru'])); 
            }
        }

        return $this->render('input-kepribadian', ['model' => $model]);
    }

    public function actionRuangWali()
    {
        $guru = $this->resolveCurrentGuru();

        $kelasBinaan = [];
        $santriBinaan = [];
        $debugMessage = ""; 

        if (!$guru) {
            $debugMessage = "🚨 <b>DATA GURU PUTUS:</b> Akun login ini belum ditautkan ke tabel data guru.";
        } else {
            $kelasQuery = \common\models\Kelas::find();
            
            if ((new \common\models\Kelas)->hasAttribute('wali_kelas_id')) {
                $kelasQuery->andWhere(['wali_kelas_id' => $guru->id]);
            } elseif ((new \common\models\Kelas)->hasAttribute('guru_id')) {
                $kelasQuery->andWhere(['guru_id' => $guru->id]);
            } else {
                $kelasQuery->andWhere('1=0'); 
            }
            
            $kelasBinaan = $kelasQuery->all();

            if (empty($kelasBinaan)) {
                $debugMessage = "🚨 <b>RELASI KELAS PUTUS:</b> Data Guru ditemukan, tetapi tidak ada satu pun kelas binaan Anda.";
            } else {
                $kelasIds = \yii\helpers\ArrayHelper::getColumn($kelasBinaan, 'id');
                
                $santriBinaan = \common\models\Santri::find()
                    ->where(['status_aktif' => 1]) 
                    ->andWhere(['or', ['kelas_id' => $kelasIds], ['kelas_madin_id' => $kelasIds]])
                    ->orderBy(['nama_lengkap' => SORT_ASC])
                    ->all();
            }
        }

        return $this->render('ruang-wali', ['guru' => $guru, 'kelasBinaan' => $kelasBinaan, 'santriBinaan' => $santriBinaan, 'debugMessage' => $debugMessage]);
    }

    public function actionInputPrestasi($id)
    {
        $santri = \common\models\Santri::findOne($id);
        if (!$santri) throw new \yii\web\NotFoundHttpException('Data Santri tidak ditemukan.');
        $this->verifyWaliOrUnitSantriAccess($santri);

        if (class_exists('\common\models\PrestasiSiswa')) {
            $model = new \common\models\PrestasiSiswa();
            $model->santri_id = $santri->id;

            if ($model->load(Yii::$app->request->post())) {
                $model->santri_id = $santri->id;
                if ($model->save()) {
                    Yii::$app->session->setFlash('success', 'Data prestasi berhasil ditambahkan!');
                    return $this->redirect(SecurityHelper::safeRedirectBack(['prestasi', 'id' => $santri->id]));
                }
            }
        } elseif (Yii::$app->request->isPost) {
            $namaPrestasi = trim((string)Yii::$app->request->post('nama_prestasi', ''));
            $tingkat = trim((string)Yii::$app->request->post('tingkat', 'Internal Pesantren'));
            $keterangan = trim((string)Yii::$app->request->post('keterangan', ''));
            if ($namaPrestasi === '') {
                Yii::$app->session->setFlash('error', 'Nama prestasi tidak boleh kosong.');
            } else {
                Yii::$app->db->createCommand()->insert('prestasi_siswa', [
                    'santri_id' => $santri->id,
                    'nama_prestasi' => mb_substr($namaPrestasi, 0, 255),
                    'tingkat' => mb_substr($tingkat, 0, 100),
                    'keterangan' => mb_substr($keterangan, 0, 500),
                ])->execute();
                Yii::$app->session->setFlash('success', 'Data prestasi berhasil ditambahkan!');
                return $this->redirect(SecurityHelper::safeRedirectBack(['prestasi', 'id' => $santri->id]));
            }
        }

        $listPrestasi = (new \yii\db\Query())->from('prestasi_siswa')->where(['santri_id' => $santri->id])->orderBy(['id' => SORT_DESC])->all();
        return $this->render('prestasi', ['santri' => $santri, 'listPrestasi' => $listPrestasi]);
    }

    public function actionCatatanWaliMadin($id)
    {
        $santri = \common\models\Santri::findOne($id);
        if (!$santri) throw new \yii\web\NotFoundHttpException('Data Santri tidak ditemukan.');
        $this->verifyWaliOrUnitSantriAccess($santri);

        if (Yii::$app->request->isPost) {
            $postSantri = Yii::$app->request->post($santri->formName());
            $catatanInput = null;
            if (is_array($postSantri)) {
                $catatanInput = $postSantri['madin_catatan'] ?? $postSantri['catatan_madin'] ?? null;
            }
            if ($catatanInput === null) {
                $catatanInput = Yii::$app->request->post('madin_catatan', Yii::$app->request->post('catatan_madin', Yii::$app->request->post('catatan', '')));
            }
            $catatanClean = trim((string)$catatanInput);
            if (mb_strlen($catatanClean) > 2000) {
                Yii::$app->session->setFlash('error', 'Catatan wali madin maksimal 2000 karakter.');
            } else {
                $attrsToSave = [];
                if ($santri->hasAttribute('madin_catatan')) {
                    $santri->madin_catatan = $catatanClean;
                    $attrsToSave[] = 'madin_catatan';
                }
                if ($santri->hasAttribute('catatan_madin')) {
                    $santri->catatan_madin = $catatanClean;
                    $attrsToSave[] = 'catatan_madin';
                }
                if (!empty($attrsToSave) && $santri->save(true, $attrsToSave)) {
                    Yii::$app->session->setFlash('success', 'Catatan Wali Madin berhasil disimpan!');
                    return $this->redirect(SecurityHelper::safeRedirectBack(['portal-guru']));
                }
                Yii::$app->session->setFlash('error', 'Gagal menyimpan catatan wali madin.');
            }
        }

        return $this->render('catatan-madin', ['model' => $santri, 'santri' => $santri]);
    }

    public function actionCatatanMadin($id)
    {
        $model = \common\models\Santri::findOne($id);
        if (!$model) throw new \yii\web\NotFoundHttpException('Data Santri tidak ditemukan.');
        $this->verifyWaliOrUnitSantriAccess($model);

        if (Yii::$app->request->isPost) {
            $postData = Yii::$app->request->post($model->formName());
            if (!is_array($postData)) {
                $postData = Yii::$app->request->post();
            }

            $allowedAttrs = [
                'kepribadian_adab', 'kepribadian_disiplin', 'kepribadian_rapi', 'kepribadian_bersih',
                'nilai_jamaah', 'ket_jamaah',
                'catatan_madin', 'madin_izin', 'madin_sakit', 'madin_alpha',
                'madin_adab', 'madin_disiplin', 'madin_rapi',
                'sakit', 'izin', 'alpa', 'catatan_wali',
            ];
            $attrsToSave = [];
            foreach ($allowedAttrs as $attr) {
                if (array_key_exists($attr, $postData) && ($model->hasAttribute($attr) || property_exists($model, $attr))) {
                    $model->$attr = $postData[$attr];
                    $attrsToSave[] = $attr;
                }
            }

            if (!empty($attrsToSave) && $model->save(true, $attrsToSave)) {
                Yii::$app->session->setFlash('success', 'Catatan Madin berhasil disimpan!');
                return $this->redirect(['portal-guru']); 
            }
        }

        return $this->render('catatan-madin', ['model' => $model]);
    }

    public function actionMonitoringGuru($tanggal = null)
    {
        if ($tanggal === null) {
            $tanggal = date('Y-m-d');
        }
        $namaHari = date('l', strtotime($tanggal));
        $mapHari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $hariIndo = $mapHari[$namaHari];

        $user = Yii::$app->user->identity;
        $role = (string)$user->role;
        $userUnitId = null;

        if ($role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
            if (strpos($role, 'admin_') !== false) {
                $angkaUnit = str_replace('admin_', '', $role); 
                if (is_numeric($angkaUnit)) {
                    $userUnitId = (int)$angkaUnit; 
                }
            } elseif (method_exists($user, 'getMappedUnitId')) {
                $userUnitId = $user->getMappedUnitId();
            } else {
                $userUnitId = $user->unit_id;
            }
        }

        $daftarHariQuery = [$hariIndo];
        $mapMalam = [
            'Jumat' => 'Malam Sabtu',
            'Sabtu' => 'Malam Ahad',
            'Minggu' => 'Malam Senin',
            'Senin' => 'Malam Selasa',
            'Selasa' => 'Malam Rabu',
            'Rabu' => 'Malam Kamis',
            'Kamis' => 'Malam Jumat',
        ];
        if (isset($mapMalam[$hariIndo])) {
            $daftarHariQuery[] = $mapMalam[$hariIndo];
        }

        $query = \common\models\Pengampu::find()
            ->joinWith(['guru', 'mataPelajaran', 'kelas'])
            ->where(['in', 'pengampu.hari', $daftarHariQuery]);

        if ($userUnitId !== null) {
            $query->andWhere(['pengampu.unit_id' => $userUnitId]);
        }

        $dataJadwal = $query->orderBy(['waktu_mulai' => SORT_ASC])->all();

        return $this->render('monitoring-guru', ['dataJadwal' => $dataJadwal, 'tanggal' => $tanggal, 'namaHari' => $hariIndo]);
    }

    // =========================================================================
    // 🌟 JANTUNG 2: MENUTUP KELAS KADALUARSA & CATAT TIDAK HADIR / KOSONG
    // =========================================================================
    protected function autoTutupSesiKadaluarsa()
    {
        date_default_timezone_set('Asia/Jakarta');
        $waktuSekarang = date('H:i:s');
        $tanggalSekarang = date('Y-m-d');

        $hariMap = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $hariIniNama = $hariMap[date('l')];
        $waSentCount = 0;
        $waMaxPerTick = 3; // Cap synchronous WA per web request agar PHP worker tidak stall (sisanya ditangani AbsensiCronController)

        // 🌟 BAGIAN A: Menutup Sesi Aktif yang BELUM WAKTUNYA atau SUDAH LEWAT JAMNYA
        $sesiAktifList = \common\models\SesiAbsensi::find()->where(['status_aktif' => 1])->all();

        foreach ($sesiAktifList as $sesi) {
            $harusTutup = false;
            $hariCocok = false;
            
            if (!empty($sesi->tanggal)) {
                if ($sesi->tanggal == $tanggalSekarang) {
                    $hariCocok = true;
                }
            } elseif (!empty($sesi->hari_rutinan)) {
                if (self::cekKesesuaianHari($sesi->hari_rutinan, $hariIniNama)) {
                    $hariCocok = true;
                }
            }

            // 🛑 SISTEM ISTIRAHAT LIBURAN:
            if ($sesi->isLibur($tanggalSekarang)) {
                $harusTutup = true; // Sesi diliburkan / istirahat!
            } elseif (!$hariCocok) {
                $harusTutup = true; // Beda hari, matikan!
            } else {
                if (!empty($sesi->waktu_mulai) && !empty($sesi->waktu_selesai)) {
                    $lintasMalam = ($sesi->waktu_selesai < $sesi->waktu_mulai);
                    $diDalamWaktu = false;
                    if ($lintasMalam) {
                        $diDalamWaktu = ($waktuSekarang >= $sesi->waktu_mulai || $waktuSekarang <= $sesi->waktu_selesai);
                    } else {
                        $diDalamWaktu = ($waktuSekarang >= $sesi->waktu_mulai && $waktuSekarang <= $sesi->waktu_selesai);
                    }
                    if (!$diDalamWaktu) {
                        $harusTutup = true; // Belum masuk jamnya atau sudah lewat jamnya, matikan!
                    }
                }
            }

            if ($harusTutup) {
                $sesi->status_aktif = 0;
                $jamSelesaiRiil = $sesi->waktu_selesai ?: '23:59:59';
                $sesi->save(false);

                // Jika sesi KBM ditutup karena jamnya habis, rekap santri jika guru memang buka kelas
                if ($sesi->pengampu_id && $hariCocok && !$sesi->isLibur($tanggalSekarang) && $waktuSekarang > $sesi->waktu_selesai) {
                    $absenGuru = \common\models\AbsenMengajar::findOne(['jadwal_id' => $sesi->pengampu_id, 'tanggal' => $tanggalSekarang]);
                    if ($absenGuru && $absenGuru->status === \common\models\AbsenMengajar::STATUS_HADIR) {
                        $pengampu = \common\models\Pengampu::findOne($sesi->pengampu_id);
                        if ($pengampu) {
                            $idKelas = $pengampu->kelas_id;
                            $daftarSantri = ($sesi->kategori == 'Pesantren') 
                                ? \common\models\Santri::find()->where(['kelas_madin_id' => $idKelas, 'status_aktif' => 1])->all()
                                : \common\models\Santri::find()->where(['kelas_id' => $idKelas, 'status_aktif' => 1])->all();

                            $rekapNamaAlfa = []; 

                            foreach ($daftarSantri as $santri) {
                                $sudahAbsen = \common\models\Presensi::find()
                                    ->where(['sesi_id' => $sesi->id, 'santri_id' => $santri->id])
                                    ->andWhere(['between', 'waktu_scan', $tanggalSekarang . ' 00:00:00', $tanggalSekarang . ' 23:59:59']) 
                                    ->exists();

                                if (!$sudahAbsen) {
                                    // 1. Cek apakah santri sedang izin pulang resmi lewat keamanan (termasuk Terlambat)
                                    $izinPulang = $this->findActiveSantriPulang((int)$santri->id, $tanggalSekarang);

                                    // 2. Cek apakah santriwati sedang udzur haid (khusus sesi sholat berjamaah)
                                    $isSesiJamaah = ($sesi->kategori == 'Jamaah' || stripos((string)$sesi->nama_sesi, 'shalat') !== false || stripos((string)$sesi->nama_sesi, 'jamaah') !== false);
                                    $isHaid = false;
                                    if ($isSesiJamaah && strtoupper((string)$santri->jenis_kelamin) === 'P') {
                                        $isHaid = class_exists('\common\models\SantriHaid') && \common\models\SantriHaid::isHaidAktif($santri->id, $tanggalSekarang);
                                    }

                                    // 3. Cek apakah santri sedang sakit aktif (Asrama, UKS, RS, Rumah)
                                    $sakitAktif = class_exists('\common\models\SantriSakit') ? \common\models\SantriSakit::getSakitAktifRecord($santri->id, $tanggalSekarang) : null;

                                    if ($izinPulang) {
                                        $absenPulang = new \common\models\Presensi();
                                        $absenPulang->sesi_id = $sesi->id;
                                        $absenPulang->santri_id = $santri->id;
                                        $absenPulang->status_kehadiran = 'Pulang';
                                        $absenPulang->keterangan = 'Izin Pulang Resmi (No. ' . $izinPulang->nomor_surat . ')';
                                        $absenPulang->waktu_scan = $tanggalSekarang . ' ' . $jamSelesaiRiil;
                                        $absenPulang->save(false);
                                    } elseif ($isHaid) {
                                        $absenHaid = new \common\models\Presensi();
                                        $absenHaid->sesi_id = $sesi->id;
                                        $absenHaid->santri_id = $santri->id;
                                        $absenHaid->status_kehadiran = 'I';
                                        $absenHaid->keterangan = "Udzur Syar'i / Izin Haid (Pos Keamanan)";
                                        $absenHaid->waktu_scan = $tanggalSekarang . ' ' . $jamSelesaiRiil;
                                        $absenHaid->save(false);
                                    } elseif ($sakitAktif) {
                                        $absenSakit = new \common\models\Presensi();
                                        $absenSakit->sesi_id = $sesi->id;
                                        $absenSakit->santri_id = $santri->id;
                                        $absenSakit->status_kehadiran = 'S';
                                        $lokasiRawat = !empty($sakitAktif->status) ? ' (' . $sakitAktif->status . ')' : '';
                                        $keluhan = !empty($sakitAktif->keluhan) ? ': ' . $sakitAktif->keluhan : '';
                                        $absenSakit->keterangan = 'Sakit' . $lokasiRawat . $keluhan;
                                        $absenSakit->waktu_scan = $tanggalSekarang . ' ' . $jamSelesaiRiil;
                                        $absenSakit->save(false);
                                    } else {
                                        $absenAlfa = new \common\models\Presensi();
                                        $absenAlfa->sesi_id = $sesi->id;
                                        $absenAlfa->santri_id = $santri->id;
                                        $absenAlfa->status_kehadiran = 'A'; 
                                        $absenAlfa->keterangan = 'Tanpa Keterangan (Ditutup otomatis karena Jam Habis)';
                                        $absenAlfa->waktu_scan = $tanggalSekarang . ' ' . $jamSelesaiRiil;
                                        $absenAlfa->save(false);
                                        $rekapNamaAlfa[] = $santri->nama_lengkap;
                                    }
                                }
                            }
                            if (!empty($rekapNamaAlfa) && $waSentCount < $waMaxPerTick) {
                                $this->kirimNotifRekapAlfaWaliKelas($rekapNamaAlfa, $idKelas, $sesi->nama_sesi, $tanggalSekarang . ' ' . $jamSelesaiRiil);
                                $waSentCount++;
                            }
                        }
                    }
                }
            }
        }

        // 🌟 BAGIAN B: JADWAL KBM LEWAT TANPA GURU MEMULAI KELAS -> REKAP SEBAGAI TIDAK HADIR / KOSONG!
        $daftarHariQuery = [$hariIniNama, ucfirst($hariIniNama), strtolower($hariIniNama)];
        if ($hariIniNama === 'Jumat') {
            $daftarHariQuery = array_merge($daftarHariQuery, ["Jum'at", "jum'at", "Jum`at", "Malam Sabtu", "malam sabtu"]);
        } elseif ($hariIniNama === 'Kamis') {
            $daftarHariQuery = array_merge($daftarHariQuery, ["Malam Jumat", "malam jumat", "Malam Jum'at", "malam jum'at"]);
        } elseif ($hariIniNama === 'Sabtu') {
            $daftarHariQuery = array_merge($daftarHariQuery, ["Malam Ahad", "malam ahad", "Malam Minggu", "malam minggu"]);
        } elseif ($hariIniNama === 'Minggu') {
            $daftarHariQuery = array_merge($daftarHariQuery, ["Malam Senin", "malam senin", "Ahad", "ahad"]);
        } elseif ($hariIniNama === 'Senin') {
            $daftarHariQuery = array_merge($daftarHariQuery, ["Malam Selasa", "malam selasa"]);
        } elseif ($hariIniNama === 'Selasa') {
            $daftarHariQuery = array_merge($daftarHariQuery, ["Malam Rabu", "malam rabu"]);
        } elseif ($hariIniNama === 'Rabu') {
            $daftarHariQuery = array_merge($daftarHariQuery, ["Malam Kamis", "malam kamis"]);
        }
        $daftarHariQuery = array_unique($daftarHariQuery);

        $pesantrenUnitId = User::resolvePesantrenUnitId();

        $jadwalTerlewat = \common\models\Pengampu::find()
            ->with(['kelas'])
            ->where(['in', 'hari', $daftarHariQuery])
            ->andWhere(['!=', 'waktu_selesai', '00:00:00'])
            ->andWhere(['is not', 'waktu_selesai', null])
            ->andWhere(['<', 'waktu_selesai', $waktuSekarang]) // Jam Kelas Sudah Habis
            ->all();

        foreach ($jadwalTerlewat as $jadwal) {
            // Cek apakah sedang masa PeriodeLibur aktif untuk jadwal ini — jangan tandai guru KOSONG saat libur!
            $katLibur = ((int)$jadwal->unit_id === $pesantrenUnitId)
                ? \common\models\PeriodeLibur::KATEGORI_MADIN_PONDOK
                : \common\models\PeriodeLibur::KATEGORI_SEKOLAH;
            $tingkat = $jadwal->kelas ? $jadwal->kelas->getTingkat() : null;
            if (\common\models\PeriodeLibur::getLiburAktif($tanggalSekarang, $katLibur, $jadwal->unit_id, $jadwal->kelas_id, $tingkat) !== null) {
                continue;
            }

            $cekAbsen = \common\models\AbsenMengajar::findOne([
                'jadwal_id' => $jadwal->id,
                'tanggal' => $tanggalSekarang
            ]);

            // Jika KOSONG (Guru tidak pernah menekan mulai kelas) -> Catat Tidak Hadir / Kosong
            if (!$cekAbsen) {
                $absenKosong = new \common\models\AbsenMengajar();
                $absenKosong->jadwal_id = $jadwal->id;
                $absenKosong->guru_id = $jadwal->guru_id;
                $absenKosong->tanggal = $tanggalSekarang;
                $absenKosong->jam_absen = $jadwal->waktu_selesai;
                $absenKosong->status = \common\models\AbsenMengajar::STATUS_KOSONG;
                $absenKosong->materi_diajarkan = 'Guru tidak membuka kelas lewat portal guru';
                $absenKosong->save(false);
            }
        }
    }

    protected function kirimNotifRekapAlfaWaliKelas($arrayNamaSantri, $kelasId, $namaSesi, $waktuScan)
    {
        $kelas = \common\models\Kelas::findOne($kelasId);

        if ($kelas && $kelas->guru_id) {
            $waliKelas = \common\models\Guru::findOne($kelas->guru_id);
            if ($waliKelas && !empty($waliKelas->no_telepon)) {
                $noWa = $waliKelas->no_telepon;

                $listNamaSantri = "";
                $no = 1;
                foreach ($arrayNamaSantri as $nama) {
                    $listNamaSantri .= "{$no}. {$nama}\n";
                    $no++;
                }

                $pesan = "🚨 *REKAP KEDISIPLINAN (ALFA)* 🚨\n\n";
                $pesan .= "Ahlan Wa Sahlan, Ustadz/ah *" . trim($waliKelas->nama_lengkap) . "*,\n\n";
                $pesan .= "Kami menginformasikan bahwa ada *" . count($arrayNamaSantri) . " Santri* dari kelas binaan Anda yang dilaporkan *TIDAK HADIR (ALFA)* pada:\n\n";
                $pesan .= "📚 *Kegiatan:* {$namaSesi}\n";
                $pesan .= "🕒 *Waktu:* " . date('d M Y - H:i', strtotime($waktuScan)) . " WIB\n\n";
                $pesan .= "📋 *Daftar Santri Alfa:*\n" . $listNamaSantri . "\nMohon untuk dapat ditindaklanjuti.\n\n_(Pesan otomatis Sistem Informasi Pesantren)_";

                WhatsappHelper::sendMessage($noWa, $pesan);
            }
        }
    }

    public function actionRekapGuru()
    {
        $bulan = Yii::$app->request->get('bulan', date('m'));
        $tahun = Yii::$app->request->get('tahun', date('Y'));
        $user = Yii::$app->user->identity;
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isKepala() || $user->isBendaharaPusat());

        $tglAwal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $tglAkhir = date('Y-m-t', strtotime($tglAwal));

        $unitFilter = Yii::$app->request->get('unit_id', '');
        $idUnit = null;

        if ($isSuperAdmin) {
            if (!empty($unitFilter)) {
                $idUnit = (int)$unitFilter;
            }
        } elseif ($user) {
            $idUnit = $user->getMappedUnitId();
        }

        $joinPengampuCond = 'p.guru_id = g.id';
        if ($idUnit && $idUnit > 0) {
            $joinPengampuCond .= ' AND p.unit_id = ' . (int)$idUnit;
        }

        $query = (new \yii\db\Query())
            ->select([
                'g.id', 
                'g.nip', 
                'g.nama_lengkap as nama_guru',
                'COUNT(DISTINCT p.id) as total_jadwal_diampu',
                new \yii\db\Expression("COUNT(DISTINCT CASE 
                    WHEN am.status = 'Hadir' THEN CONCAT(p.id, '_', am.tanggal)
                    WHEN am.id IS NULL AND pr.id IS NOT NULL AND s.status_aktif NOT IN (2,3,4) AND (pr.keterangan IS NULL OR pr.keterangan NOT LIKE '%Auto-Fill%') THEN CONCAT(s.id, '_', CAST(pr.waktu_scan AS DATE))
                    ELSE NULL 
                END) as total_tatap_muka")
            ])
            ->from('guru g')
            ->leftJoin('pengampu p', $joinPengampuCond)
            ->leftJoin('sesi_absensi s', 's.pengampu_id = p.id') 
            ->leftJoin('presensi pr', "pr.sesi_id = s.id AND pr.waktu_scan >= :tglAwalDt AND pr.waktu_scan <= :tglAkhirDt", [
                ':tglAwalDt' => $tglAwal . ' 00:00:00', ':tglAkhirDt' => $tglAkhir . ' 23:59:59'
            ])
            ->leftJoin('absen_mengajar am', "am.jadwal_id = p.id AND am.tanggal >= :tglAwal AND am.tanggal <= :tglAkhir", [
                ':tglAwal' => $tglAwal, ':tglAkhir' => $tglAkhir
            ])
            ->where(['g.status_aktif' => 1])
            ->groupBy(['g.id', 'g.nip', 'g.nama_lengkap'])
            ->orderBy(['total_tatap_muka' => SORT_DESC, 'g.nama_lengkap' => SORT_ASC]);

        if ($user && $user->isGuru()) {
            $currentGuru = $this->resolveCurrentGuru();
            $query->andWhere(['g.id' => $currentGuru ? $currentGuru->id : 0]);
        } elseif ($idUnit && $idUnit > 0) {
            $guruTitipanIds = class_exists('\common\models\GuruUnit') ? \common\models\GuruUnit::find()->select('guru_id')->where(['unit_id' => $idUnit])->column() : [];
            $query->andWhere([
                'or',
                ['g.unit_id' => $idUnit],
                ['in', 'g.id', $guruTitipanIds],
                ['p.unit_id' => $idUnit]
            ]);
        }

        $dataRekap = $query->all();

        $unitList = \yii\helpers\ArrayHelper::map(\common\models\UnitPendidikan::find()->all(), 'id', 'nama_unit');
        $namaUnit = '';
        if ($idUnit && isset($unitList[$idUnit])) {
            $namaUnit = $unitList[$idUnit];
        }

        return $this->render('rekap-guru', [
            'dataRekap' => $dataRekap,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'idUnit' => $idUnit,
            'namaUnit' => $namaUnit,
            'isSuperAdmin' => $isSuperAdmin,
            'unitList' => $unitList,
        ]);
    }

    public function actionDetailMengajar($id, $bulan, $tahun)
    {
        $guru = \common\models\Guru::findOne($id);
        if (!$guru) throw new \yii\web\NotFoundHttpException("Data Guru tidak ditemukan.");

        $user = Yii::$app->user->identity;
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isKepala() || $user->isBendaharaPusat());

        if ($user && $user->isGuru()) {
            $currentGuru = $this->resolveCurrentGuru();
            if (!$currentGuru || (int)$currentGuru->id !== (int)$guru->id) {
                throw new \yii\web\ForbiddenHttpException("Anda hanya dapat melihat detail mengajar Anda sendiri.");
            }
        }

        $idUnit = null;
        if (!$isSuperAdmin) {
            $idUnit = $user ? $user->getMappedUnitId() : null;
        } else {
            $unitFilter = Yii::$app->request->get('unit_id', '');
            if (!empty($unitFilter)) {
                $idUnit = (int)$unitFilter;
            }
        }

        if (!$isSuperAdmin && $idUnit && $idUnit > 0) {
            $guruTitipanIds = class_exists('\common\models\GuruUnit') ? \common\models\GuruUnit::find()->select('guru_id')->where(['unit_id' => $idUnit])->column() : [];
            $hasScheduleInUnit = (new \yii\db\Query())->from('pengampu')->where(['guru_id' => $id, 'unit_id' => $idUnit])->exists();
            $belongsToUnit = ($guru->unit_id == $idUnit || in_array($guru->id, $guruTitipanIds) || $hasScheduleInUnit);

            if (!$belongsToUnit) {
                throw new \yii\web\ForbiddenHttpException("Anda tidak memiliki izin untuk melihat detail KBM guru di luar unit sekolah Anda.");
            }
        }

        $tglAwal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $tglAkhir = date('Y-m-t', strtotime($tglAwal));

        $queryPerMapel = (new \yii\db\Query())
            ->select([
                'mp.nama_mapel',
                'k.nama_kelas',
                new \yii\db\Expression("COUNT(DISTINCT CASE 
                    WHEN am.status = 'Hadir' THEN am.tanggal
                    WHEN am.id IS NULL AND pr.id IS NOT NULL AND s.status_aktif NOT IN (2,3,4) AND (pr.keterangan IS NULL OR pr.keterangan NOT LIKE '%Auto-Fill%') THEN CAST(pr.waktu_scan AS DATE)
                    ELSE NULL 
                END) as total_hadir"),
                new \yii\db\Expression("COUNT(DISTINCT CASE WHEN am.status = 'Kosong' THEN am.tanggal ELSE NULL END) as total_bolos"),
            ])
            ->from('pengampu p')
            ->leftJoin('mata_pelajaran mp', 'p.mata_pelajaran_id = mp.id')
            ->leftJoin('kelas k', 'p.kelas_id = k.id')
            ->leftJoin('sesi_absensi s', 's.pengampu_id = p.id')
            ->leftJoin('presensi pr', "pr.sesi_id = s.id AND pr.waktu_scan >= :tglAwalDt AND pr.waktu_scan <= :tglAkhirDt", [
                ':tglAwalDt' => $tglAwal . ' 00:00:00', ':tglAkhirDt' => $tglAkhir . ' 23:59:59'
            ])
            ->leftJoin('absen_mengajar am', "am.jadwal_id = p.id AND am.tanggal >= :tglAwal AND am.tanggal <= :tglAkhir", [
                ':tglAwal' => $tglAwal, ':tglAkhir' => $tglAkhir
            ])
            ->where(['p.guru_id' => $id])
            ->groupBy(['p.id', 'mp.nama_mapel', 'k.nama_kelas'])
            ->orderBy(['mp.nama_mapel' => SORT_ASC]);

        if ($idUnit && $idUnit > 0) {
            $queryPerMapel->andWhere(['p.unit_id' => $idUnit]);
        }

        $rekapPerMapel = $queryPerMapel->all();

        // Data histori mengajar harian (dari absen_mengajar dan sesi aktif)
        $queryMengajar = (new \yii\db\Query())
            ->select([
                'nama_sesi' => new \yii\db\Expression("COALESCE(s.nama_sesi, CONCAT('KBM: ', mp.nama_mapel, ' (', k.nama_kelas, ')'))"),
                'status_guru' => 'am.status',
                'tanggal_mengajar' => 'am.tanggal',
                'jam_buka_kelas' => 'am.jam_absen',
                'jumlah_siswa_diabsen' => new \yii\db\Expression("COUNT(DISTINCT pr.id)")
            ])
            ->from('absen_mengajar am')
            ->innerJoin('pengampu p', 'p.id = am.jadwal_id')
            ->leftJoin('mata_pelajaran mp', 'mp.id = p.mata_pelajaran_id')
            ->leftJoin('kelas k', 'k.id = p.kelas_id')
            ->leftJoin('sesi_absensi s', 's.pengampu_id = p.id')
            ->leftJoin('presensi pr', "pr.sesi_id = s.id AND CAST(pr.waktu_scan AS DATE) = am.tanggal")
            ->where(['am.guru_id' => $id])
            ->andWhere(['between', 'am.tanggal', $tglAwal, $tglAkhir])
            ->groupBy(['am.id', 's.nama_sesi', 'mp.nama_mapel', 'k.nama_kelas', 'am.status', 'am.tanggal', 'am.jam_absen'])
            ->orderBy(['am.tanggal' => SORT_DESC, 'am.jam_absen' => SORT_DESC]);

        if ($idUnit && $idUnit > 0) {
            $queryMengajar->andWhere(['p.unit_id' => $idUnit]);
        }

        $dataMengajar = $queryMengajar->all();

        return $this->render('detail-mengajar', [
            'guru' => $guru,
            'rekapPerMapel' => $rekapPerMapel,
            'dataMengajar' => $dataMengajar,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'idUnit' => $idUnit,
        ]);
    }
}