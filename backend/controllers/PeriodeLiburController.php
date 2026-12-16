<?php

namespace backend\controllers;

use Yii;
use common\models\PeriodeLibur;
use common\models\AbsensiLiburSantri;
use common\models\Santri;
use common\models\Kelas;
use common\models\User;
use common\components\SecurityHelper;
use backend\models\PeriodeLiburSearch;
use backend\models\AbsensiLiburSantriSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Response;
use yii\helpers\Html;

/**
 * PeriodeLiburController implements the CRUD actions and vacation attendance for PeriodeLibur model.
 */
class PeriodeLiburController extends Controller
{
    public function beforeAction($action)
    {
        date_default_timezone_set('Asia/Jakarta');
        return parent::beforeAction($action);
    }

    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            'allow' => true,
                            'actions' => ['delete'],
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $user = Yii::$app->user->identity;
                                if (!$user) return false;
                                return $user->isSuperAdmin()
                                    || $user->isPengasuh()
                                    || $user->isUnitAdmin();
                            },
                        ],
                        [
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                if ($action->id === 'delete') {
                                    return false;
                                }
                                $user = Yii::$app->user->identity;
                                if (!$user) return false;
                                return $user->isSuperAdmin()
                                    || $user->isPengasuh()
                                    || $user->isUnitAdmin()
                                    || $user->isKeamanan()
                                    || $user->isPetugasAsrama();
                            },
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                        'toggle-status' => ['POST'],
                        'sync' => ['POST'],
                        'proses-scan-pulang' => ['POST'],
                        'proses-scan-kembali' => ['POST'],
                        'pulang-massal' => ['POST'],
                        'kembali-massal' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all PeriodeLibur models.
     */
    public function actionIndex()
    {
        $searchModel = new PeriodeLiburSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        $today = date('Y-m-d');
        $liburAktifSekolah = PeriodeLibur::getLiburAktif($today, PeriodeLibur::KATEGORI_SEKOLAH);
        $liburAktifPondok  = PeriodeLibur::getLiburAktif($today, PeriodeLibur::KATEGORI_MADIN_PONDOK);

        $user = Yii::$app->user->identity;
        $isGlobalViewer = $user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isPetugasAsrama() || $user->isKeamanan());
        $userUnitId = $user ? $user->getMappedUnitId() : null;
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        $queryLibur = PeriodeLibur::find();
        if (!$isGlobalViewer) {
            if ($userUnitId !== null && $userUnitId > 0) {
                if ((int)$userUnitId === $pesantrenUnitId) {
                    $queryLibur->andWhere([
                        'or',
                        ['unit_id' => $pesantrenUnitId],
                        ['is', 'unit_id', null],
                        ['kategori' => [PeriodeLibur::KATEGORI_MADIN_PONDOK, PeriodeLibur::KATEGORI_SEMUA]],
                    ]);
                } else {
                    $queryLibur->andWhere(['or', ['unit_id' => $userUnitId], ['is', 'unit_id', null], ['kategori' => PeriodeLibur::KATEGORI_SEMUA]]);
                }
            } else {
                $queryLibur->where('0=1');
            }
        }

        // KPI Counts
        $kpiStats = [
            'total' => (int)(clone $queryLibur)->count(),
            'berlangsung' => (int)(clone $queryLibur)
                ->andWhere(['status_aktif' => 1])
                ->andWhere(['<=', 'tanggal_mulai', $today])
                ->andWhere(['>=', 'tanggal_selesai', $today])
                ->count(),
            'mendatang' => (int)(clone $queryLibur)
                ->andWhere(['status_aktif' => 1])
                ->andWhere(['>', 'tanggal_mulai', $today])
                ->count(),
            'selesai' => (int)(clone $queryLibur)
                ->andWhere(['<', 'tanggal_selesai', $today])
                ->count(),
        ];

        // Format events for FullCalendar
        $allLibur = (clone $queryLibur)->orderBy(['tanggal_mulai' => SORT_ASC])->all();
        $calendarEvents = [];
        foreach ($allLibur as $item) {
            $isBerlangsung = ($today >= $item->tanggal_mulai && $today <= $item->tanggal_selesai);
            $isMendatang = ($today < $item->tanggal_mulai);
            $statusText = $isBerlangsung ? 'Sedang Berlangsung' : ($isMendatang ? 'Akan Datang' : 'Selesai');

            if ($item->kategori === PeriodeLibur::KATEGORI_SEKOLAH) {
                $colorBg = '#0284c7'; // Biru KBM Sekolah
                $colorBorder = '#0369a1';
            } elseif ($item->kategori === PeriodeLibur::KATEGORI_MADIN_PONDOK) {
                $colorBg = '#059669'; // Hijau Pesantren & Madin
                $colorBorder = '#047857';
            } else {
                $colorBg = '#6366f1'; // Indigo Semua Sistem
                $colorBorder = '#4f46e5';
            }

            if ($item->status_aktif != 1) {
                $colorBg = '#94a3b8';
                $colorBorder = '#64748b';
            }

            $endPlusOne = date('Y-m-d', strtotime($item->tanggal_selesai . ' +1 day'));
            $stats = $item->getStats();

            $calendarEvents[] = [
                'id' => (string)$item->id,
                'title' => $item->nama_libur,
                'start' => $item->tanggal_mulai,
                'end' => $endPlusOne,
                'backgroundColor' => $colorBg,
                'borderColor' => $colorBorder,
                'textColor' => '#ffffff',
                'allDay' => true,
                'extendedProps' => [
                    'id' => $item->id,
                    'nama' => $item->nama_libur,
                    'kategori' => $item->kategori,
                    'kategoriLabel' => $item->getKategoriLabel(),
                    'tglMulai' => date('d M Y', strtotime($item->tanggal_mulai)),
                    'tglSelesai' => date('d M Y', strtotime($item->tanggal_selesai)),
                    'durasiHari' => (int)((strtotime($item->tanggal_selesai) - strtotime($item->tanggal_mulai)) / 86400) + 1,
                    'keterangan' => $item->keterangan ?: 'Tidak ada catatan khusus.',
                    'statusText' => $statusText,
                    'statusAktif' => $item->status_aktif == 1,
                    'urlAbsensi' => \yii\helpers\Url::to(['absensi', 'id' => $item->id]),
                    'urlUpdate' => \yii\helpers\Url::to(['update', 'id' => $item->id]),
                    'stats' => $stats,
                ]
            ];
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'liburAktifSekolah' => $liburAktifSekolah,
            'liburAktifPondok' => $liburAktifPondok,
            'kpiStats' => $kpiStats,
            'calendarEvents' => $calendarEvents,
        ]);
    }

    /**
     * Displays a single PeriodeLibur model.
     */
    public function actionView($id)
    {
        return $this->redirect(['absensi', 'id' => $id]);
    }

    /**
     * Creates a new PeriodeLibur model.
     */
    public function actionCreate()
    {
        $model = new PeriodeLibur();
        $model->status_aktif = 1;
        $model->tanggal_mulai = date('Y-m-d', strtotime('+1 day'));
        $model->tanggal_selesai = date('Y-m-d', strtotime('+14 days'));

        $user = Yii::$app->user->identity;
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isPengasuh());
        $userUnitId = $user ? $user->getMappedUnitId() : null;
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        if (!$isSuperAdmin) {
            if ($userUnitId !== null && $userUnitId > 0) {
                $model->unit_id = $userUnitId;
                $model->kategori = ((int)$userUnitId === $pesantrenUnitId) ? PeriodeLibur::KATEGORI_MADIN_PONDOK : PeriodeLibur::KATEGORI_SEKOLAH;
            } else {
                throw new \yii\web\ForbiddenHttpException('Anda tidak memiliki hak akses untuk membuat agenda libur.');
            }
        } else {
            $model->kategori = PeriodeLibur::KATEGORI_SEMUA;
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                if (!$isSuperAdmin && $userUnitId !== null && $userUnitId > 0) {
                    $model->unit_id = $userUnitId;
                    $model->kategori = ((int)$userUnitId === $pesantrenUnitId) ? PeriodeLibur::KATEGORI_MADIN_PONDOK : PeriodeLibur::KATEGORI_SEKOLAH;
                }
                if ($model->save()) {
                    // Otomatis sinkronisasi daftar santri aktif
                    $model->syncSantri();
                    Yii::$app->session->setFlash('success', 'Jadwal Periode Libur berhasil dibuat dan daftar santri telah disinkronkan.');
                    return $this->redirect(['absensi', 'id' => $model->id]);
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing PeriodeLibur model.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $user = Yii::$app->user->identity;
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isPengasuh());
        $userUnitId = $user ? $user->getMappedUnitId() : null;
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        if ($this->request->isPost && $model->load($this->request->post())) {
            if (!$isSuperAdmin) {
                if ($userUnitId !== null && $userUnitId > 0) {
                    $model->unit_id = $userUnitId;
                    $model->kategori = ((int)$userUnitId === $pesantrenUnitId) ? PeriodeLibur::KATEGORI_MADIN_PONDOK : PeriodeLibur::KATEGORI_SEKOLAH;
                } else {
                    throw new \yii\web\ForbiddenHttpException('Anda tidak memiliki hak akses untuk memperbarui agenda libur.');
                }
            }
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Perubahan jadwal libur berhasil disimpan.');
                return $this->redirect(['absensi', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing PeriodeLibur model.
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();
        Yii::$app->session->setFlash('success', 'Data agenda libur berhasil dihapus.');

        return $this->redirect(['index']);
    }

    /**
     * Mengaktifkan / Menonaktifkan status periode libur
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $model->status_aktif = $model->status_aktif == 1 ? 0 : 1;
        $model->save(false);

        $statusStr = $model->status_aktif == 1 ? 'diaktifkan' : 'dinonaktifkan';
        Yii::$app->session->setFlash('info', "Periode libur '" . Html::encode($model->nama_libur) . "' berhasil {$statusStr}.");

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    /**
     * Sinkronisasi data santri baru ke periode libur ini
     */
    public function actionSync($id)
    {
        $model = $this->findModel($id);
        $model->syncSantri();
        Yii::$app->session->setFlash('success', 'Data santri berhasil disinkronkan ulang ke agenda liburan ini.');

        return $this->redirect(['absensi', 'id' => $id]);
    }

    /**
     * Halaman Utama Presensi & Monitoring Kepulangan / Kedatangan Liburan Santri
     */
    public function actionAbsensi($id)
    {
        $model = $this->findModel($id);
        // Sinkronisasi awal hanya jika belum ada data absensi santri pada periode libur ini
        if ((int)AbsensiLiburSantri::find()->where(['periode_libur_id' => $id])->count() === 0) {
            $model->syncSantri();
        }

        $searchModel = new AbsensiLiburSantriSearch();
        $dataProvider = $searchModel->search($this->request->queryParams, $id);

        $stats = $model->getStats();
        $currentTab = $this->request->get('AbsensiLiburSantriSearch')['filter_tab'] ?? 'semua';

        // Daftar komplek & kelas untuk filter
        $komplekList = Santri::find()
            ->select('komplek')
            ->where(['status_aktif' => 1])
            ->andWhere(['is not', 'komplek', null])
            ->andWhere(['!=', 'komplek', ''])
            ->distinct()
            ->column();

        $user = Yii::$app->user->identity;
        $isGlobalViewer = $user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isPetugasAsrama() || $user->isKeamanan());
        $userUnitId = $user ? $user->getMappedUnitId() : null;

        $queryKelas = Kelas::find()->orderBy(['nama_kelas' => SORT_ASC]);
        if (!$isGlobalViewer) {
            if ($userUnitId !== null && $userUnitId > 0) {
                $queryKelas->where(['unit_id' => $userUnitId]);
            } else {
                $queryKelas->where('0=1');
            }
        }
        $kelasList = $queryKelas->all();

        return $this->render('absensi', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'stats' => $stats,
            'currentTab' => $currentTab,
            'komplekList' => $komplekList,
            'kelasList' => $kelasList,
        ]);
    }

    /**
     * Halaman Scanner Cepat Kepulangan Liburan (Check-Out)
     */
    public function actionScanPulang($id)
    {
        $model = $this->findModel($id);
        $this->layout = 'main-login';

        return $this->render('scan-pulang', [
            'model' => $model,
        ]);
    }

    /**
     * AJAX endpoint pemrosesan barcode scanner kepulangan liburan
     */
    public function actionProsesScanPulang()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $barcode = trim((string)Yii::$app->request->post('barcode'));
        $periodeId = (int)Yii::$app->request->post('periode_id');
        $penjemputNama = trim((string)Yii::$app->request->post('penjemput_nama'));
        $penjemputKontak = trim((string)Yii::$app->request->post('penjemput_kontak'));
        $penjemputHubungan = trim((string)Yii::$app->request->post('penjemput_hubungan', 'Orang Tua / Wali'));

        if (empty($barcode) || empty($periodeId)) {
            return [
                'success' => false,
                'message' => 'Barcode atau ID Periode tidak valid!',
                'status_suara' => 'error'
            ];
        }

        try {
            $periode = $this->findModel($periodeId);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Periode libur tidak ditemukan atau akses ditolak!',
                'status_suara' => 'error'
            ];
        }

        $santri = Santri::find()
            ->where(['barcode' => $barcode])
            ->orWhere(['nis' => $barcode])
            ->one();

        if (!$santri) {
            return [
                'success' => false,
                'message' => "Santri dengan Barcode / NIS '{$barcode}' tidak ditemukan.",
                'status_suara' => 'error'
            ];
        }
        if ((int)$santri->status_aktif !== 1 || $santri->status_mukim === 'Non-Mukim') {
            return [
                'success' => false,
                'message' => "Santri {$santri->nama_lengkap} berstatus Non-Aktif atau Non-Mukim (Laju), tidak termasuk peserta kepulangan asrama.",
                'status_suara' => 'error'
            ];
        }

        $absensi = AbsensiLiburSantri::find()
            ->where(['periode_libur_id' => $periodeId, 'santri_id' => $santri->id])
            ->one();

        if (!$absensi) {
            $absensi = new AbsensiLiburSantri();
            $absensi->periode_libur_id = $periodeId;
            $absensi->santri_id = $santri->id;
        }

        if ($absensi->status_pulang === AbsensiLiburSantri::STATUS_PULANG_SUDAH) {
            $waktu = date('d M Y H:i', strtotime($absensi->waktu_pulang));
            return [
                'success' => false,
                'message' => "Santri ini SUDAH CHECK-OUT pada {$waktu} WIB.",
                'status_suara' => 'warning',
                'santri' => $this->formatSantriResponse($santri, $absensi)
            ];
        }

        $absensi->status_pulang = AbsensiLiburSantri::STATUS_PULANG_SUDAH;
        $absensi->waktu_pulang = date('Y-m-d H:i:s');
        $absensi->petugas_pulang_id = Yii::$app->user->id;

        if (!empty($penjemputNama)) {
            $absensi->penjemput_nama = $penjemputNama;
            $absensi->penjemput_kontak = $penjemputKontak;
            $absensi->penjemput_hubungan = $penjemputHubungan;
        } else {
            // Gunakan data bawaan wali santri
            if (empty($absensi->penjemput_nama)) {
                $absensi->penjemput_nama = $santri->nama_ayah ?: ($santri->nama_ibu ?: 'Orang Tua / Wali');
                $absensi->penjemput_kontak = $santri->no_telepon_wali ?: '';
                $absensi->penjemput_hubungan = 'Wali / Orang Tua';
            }
        }

        if ($absensi->save()) {
            return [
                'success' => true,
                'message' => "Check-Out Berhasil! Ananda {$santri->nama_lengkap} dicatat pulang liburan.",
                'status_suara' => 'success',
                'santri' => $this->formatSantriResponse($santri, $absensi),
                'stats' => $periode->getStats(),
            ];
        }

        return [
            'success' => false,
            'message' => 'Gagal menyimpan status kepulangan santri!',
            'status_suara' => 'error'
        ];
    }

    /**
     * Halaman Scanner Cepat Kedatangan Kembali ke Pondok (Check-In)
     */
    public function actionScanKembali($id)
    {
        $model = $this->findModel($id);
        $this->layout = 'main-login';

        return $this->render('scan-kembali', [
            'model' => $model,
        ]);
    }

    /**
     * AJAX endpoint pemrosesan barcode scanner kedatangan kembali santri
     */
    public function actionProsesScanKembali()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $barcode = trim((string)Yii::$app->request->post('barcode'));
        $periodeId = (int)Yii::$app->request->post('periode_id');
        $keterangan = trim((string)Yii::$app->request->post('keterangan'));

        if (empty($barcode) || empty($periodeId)) {
            return [
                'success' => false,
                'message' => 'Barcode atau ID Periode tidak valid!',
                'status_suara' => 'error'
            ];
        }

        try {
            $periode = $this->findModel($periodeId);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Periode libur tidak ditemukan atau akses ditolak!',
                'status_suara' => 'error'
            ];
        }

        $santri = Santri::find()
            ->where(['barcode' => $barcode])
            ->orWhere(['nis' => $barcode])
            ->one();

        if (!$santri) {
            return [
                'success' => false,
                'message' => "Santri dengan Barcode / NIS '{$barcode}' tidak ditemukan.",
                'status_suara' => 'error'
            ];
        }
        if ((int)$santri->status_aktif !== 1 || $santri->status_mukim === 'Non-Mukim') {
            return [
                'success' => false,
                'message' => "Santri {$santri->nama_lengkap} berstatus Non-Aktif atau Non-Mukim (Laju), tidak termasuk peserta kepulangan asrama.",
                'status_suara' => 'error'
            ];
        }

        $absensi = AbsensiLiburSantri::find()
            ->where(['periode_libur_id' => $periodeId, 'santri_id' => $santri->id])
            ->one();

        if (!$absensi) {
            $absensi = new AbsensiLiburSantri();
            $absensi->periode_libur_id = $periodeId;
            $absensi->santri_id = $santri->id;
        }

        if ($absensi->status_kembali === AbsensiLiburSantri::STATUS_KEMBALI_SUDAH) {
            $waktu = date('d M Y H:i', strtotime($absensi->waktu_kembali));
            return [
                'success' => false,
                'message' => "Santri ini SUDAH CHECK-IN kembali ke pondok pada {$waktu} WIB.",
                'status_suara' => 'warning',
                'santri' => $this->formatSantriResponse($santri, $absensi)
            ];
        }

        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');

        $isTerlambat = ($today > $periode->tanggal_selesai);

        $absensi->status_kembali = AbsensiLiburSantri::STATUS_KEMBALI_SUDAH;
        $absensi->waktu_kembali = $now;
        $absensi->status_kedatangan = $isTerlambat ? AbsensiLiburSantri::KEDATANGAN_TERLAMBAT : AbsensiLiburSantri::KEDATANGAN_TEPAT;
        $absensi->petugas_kembali_id = Yii::$app->user->id;

        // Jika sebelumnya belum sempat checkout tapi langsung checkin
        if ($absensi->status_pulang !== AbsensiLiburSantri::STATUS_PULANG_SUDAH) {
            $absensi->status_pulang = AbsensiLiburSantri::STATUS_PULANG_SUDAH;
            $absensi->waktu_pulang = $periode->tanggal_mulai . ' 08:00:00';
        }

        if (!empty($keterangan)) {
            $absensi->keterangan = $keterangan;
        }

        if ($absensi->save()) {
            $statusKetepatanLabel = $isTerlambat ? '⚠️ TERLAMBAT' : '✅ TEPAT WAKTU';
            return [
                'success' => true,
                'message' => "Check-In Berhasil ({$statusKetepatanLabel})! Ananda {$santri->nama_lengkap} telah tiba kembali di pondok.",
                'status_suara' => $isTerlambat ? 'warning' : 'success',
                'santri' => $this->formatSantriResponse($santri, $absensi),
                'stats' => $periode->getStats(),
            ];
        }

        return [
            'success' => false,
            'message' => 'Gagal menyimpan check-in kembali santri!',
            'status_suara' => 'error'
        ];
    }

    /**
     * Check-out massal kepulangan santri per filter komplek atau kelas
     */
    public function actionPulangMassal($id)
    {
        $model = $this->findModel($id);
        $komplek = trim((string)$this->request->post('komplek'));
        $kelasId = (int)$this->request->post('kelas_id');
        $hubungan = trim((string)$this->request->post('penjemput_hubungan', 'Rombongan Liburan'));

        $query = AbsensiLiburSantri::find()
            ->joinWith('santri s')
            ->where(['periode_libur_id' => $id, 'absensi_libur_santri.status_pulang' => 'belum_pulang']);

        if (!empty($komplek)) {
            $query->andWhere(['s.komplek' => $komplek]);
        }
        if (!empty($kelasId)) {
            $query->andWhere(['or', ['s.kelas_id' => $kelasId], ['s.kelas_madin_id' => $kelasId]]);
        }

        $list = $query->all();
        $count = 0;
        $now = date('Y-m-d H:i:s');
        $userId = Yii::$app->user->id;

        foreach ($list as $item) {
            $item->status_pulang = AbsensiLiburSantri::STATUS_PULANG_SUDAH;
            $item->waktu_pulang = $now;
            $item->petugas_pulang_id = $userId;
            $item->penjemput_hubungan = $hubungan;
            if (empty($item->penjemput_nama)) {
                $santriObj = $item->santri;
                $item->penjemput_nama = $santriObj ? ($santriObj->nama_ayah ?: ($santriObj->nama_ibu ?: 'Wali Santri')) : 'Wali Santri';
                $item->penjemput_kontak = $santriObj ? ($santriObj->no_telepon_wali ?: '') : '';
            }
            if ($item->save(false)) {
                $count++;
            }
        }

        Yii::$app->session->setFlash('success', "Alhamdulillah! Sebanyak {$count} santri berhasil di-checkout pulang liburan secara massal.");
        return $this->redirect(['absensi', 'id' => $id]);
    }

    /**
     * Check-in massal kedatangan kembali santri per filter
     */
    public function actionKembaliMassal($id)
    {
        $model = $this->findModel($id);
        $komplek = trim((string)$this->request->post('komplek'));
        $kelasId = (int)$this->request->post('kelas_id');

        $query = AbsensiLiburSantri::find()
            ->joinWith('santri s')
            ->where([
                'periode_libur_id' => $id, 
                'absensi_libur_santri.status_pulang' => 'sudah_pulang',
                'absensi_libur_santri.status_kembali' => 'belum_kembali'
            ]);

        if (!empty($komplek)) {
            $query->andWhere(['s.komplek' => $komplek]);
        }
        if (!empty($kelasId)) {
            $query->andWhere(['or', ['s.kelas_id' => $kelasId], ['s.kelas_madin_id' => $kelasId]]);
        }

        $list = $query->all();
        $count = 0;
        $now = date('Y-m-d H:i:s');
        $userId = Yii::$app->user->id;
        $isTerlambat = (date('Y-m-d') > $model->tanggal_selesai);

        foreach ($list as $item) {
            $item->status_kembali = AbsensiLiburSantri::STATUS_KEMBALI_SUDAH;
            $item->waktu_kembali = $now;
            $item->status_kedatangan = $isTerlambat ? AbsensiLiburSantri::KEDATANGAN_TERLAMBAT : AbsensiLiburSantri::KEDATANGAN_TEPAT;
            $item->petugas_kembali_id = $userId;
            if ($item->save(false)) {
                $count++;
            }
        }

        Yii::$app->session->setFlash('success', "Alhamdulillah! Sebanyak {$count} santri berhasil dicatat tiba kembali di pondok secara massal.");
        return $this->redirect(['absensi', 'id' => $id]);
    }

    /**
     * Cetak Berita Acara & Rekapitulasi Liburan
     */
    public function actionCetakRekap($id)
    {
        $model = $this->findModel($id);
        $this->layout = 'print';

        $dataSemua = AbsensiLiburSantri::find()
            ->joinWith(['santri s'])
            ->where(['periode_libur_id' => $id])
            ->orderBy(['s.nama_lengkap' => SORT_ASC])
            ->all();

        return $this->render('cetak-rekap', [
            'model' => $model,
            'dataSemua' => $dataSemua,
            'stats' => $model->getStats(),
        ]);
    }

    /**
     * Format payload data santri untuk response AJAX scanner
     */
    protected function formatSantriResponse($santri, $absensi)
    {
        $baseUrl = \yii\helpers\Url::base(true);
        $urlFoto = !empty($santri->foto) ? $baseUrl . '/uploads/santri/' . $santri->foto : null;

        return [
            'nama' => $santri->nama_lengkap,
            'nis' => $santri->nis,
            'unit' => $santri->unit ? $santri->unit->nama_unit : '-',
            'kelas' => $santri->kelas ? $santri->kelas->nama_kelas : '-',
            'komplek' => $santri->komplek ?: '-',
            'kamar' => $santri->kamar ?: '-',
            'wali' => $absensi->penjemput_nama ?: ($santri->nama_ayah ?: ($santri->nama_ibu ?: '-')),
            'kontak' => $absensi->penjemput_kontak ?: ($santri->no_telepon_wali ?: '-'),
            'hubungan' => $absensi->penjemput_hubungan ?: 'Orang Tua / Wali',
            'waktu_pulang' => $absensi->waktu_pulang ? date('d M Y H:i', strtotime($absensi->waktu_pulang)) : '-',
            'waktu_kembali' => $absensi->waktu_kembali ? date('d M Y H:i', strtotime($absensi->waktu_kembali)) : '-',
            'status_pulang_badge' => $absensi->getStatusPulangBadge(),
            'status_kembali_badge' => $absensi->getStatusKembaliBadge(),
            'url_wa_pulang' => $absensi->getUrlWaKonfirmasiPulang(),
            'url_wa_kembali' => $absensi->getUrlWaKonfirmasiKembali(),
            'foto' => $urlFoto,
        ];
    }

    /**
     * Finds the PeriodeLibur model based on its primary key value.
     */
    protected function findModel($id)
    {
        if (($model = PeriodeLibur::findOne(['id' => $id])) !== null) {
            $user = Yii::$app->user->identity;
            $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isPengasuh());
            $userUnitId = $user ? $user->getMappedUnitId() : null;
            $pesantrenUnitId = User::resolvePesantrenUnitId();

            if (!$isSuperAdmin) {
                $allowed = false;
                $isGlobalHoliday = (empty($model->unit_id) || $model->kategori === PeriodeLibur::KATEGORI_SEMUA);
                $isPondokRole = $user && (
                    $user->isKeamanan()
                    || $user->isPetugasAsrama()
                    || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)
                    || ($userUnitId !== null && (int)$userUnitId === $pesantrenUnitId)
                );

                if ($isPondokRole) {
                    $allowed = $isGlobalHoliday
                        || (int)$model->unit_id === $pesantrenUnitId
                        || $model->kategori === PeriodeLibur::KATEGORI_MADIN_PONDOK;
                } elseif ($userUnitId !== null && $userUnitId > 0) {
                    $allowed = (!empty($model->unit_id) && (int)$model->unit_id === (int)$userUnitId);
                }

                if (!$allowed) {
                    throw new \yii\web\ForbiddenHttpException('Anda tidak memiliki hak akses untuk mengelola agenda libur unit lain atau agenda global.');
                }
            }

            return $model;
        }

        throw new NotFoundHttpException('Halaman atau data periode libur tidak ditemukan.');
    }
}
