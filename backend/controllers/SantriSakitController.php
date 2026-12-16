<?php

namespace backend\controllers;

use Yii;
use common\models\SantriSakit;
use common\models\Santri;
use common\models\User;
use common\components\SecurityHelper;
use backend\models\SantriSakitSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\UploadedFile;
use yii\web\Response;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\Html;

/**
 * SantriSakitController implements the CRUD actions for SantriSakit model.
 * Akses khusus untuk Petugas Asrama, UKS, dan Administrator Pesantren.
 */
class SantriSakitController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['delete'],
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->allowsPesantrenFeatures()) {
                                return false;
                            }
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            $pesantrenUnitId = User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId);
                        },
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->allowsPesantrenFeatures()) {
                                return false; // Modul Sakit Santri Asrama tidak aktif untuk paket sekolah
                            }
                            if ($action->id === 'delete') {
                                return false;
                            }

                            $user = Yii::$app->user->identity;
                            if (!$user) return false;

                            $pesantrenUnitId = User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isUks()
                                || $user->isPetugasAsrama()
                                || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId);
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'tandai-sembuh' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        SantriSakit::ensureSchema();
        return true;
    }

    /**
     * Dashboard & Daftar Rekam Santri Sakit
     */
    public function actionIndex()
    {
        $searchModel = new SantriSakitSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $today = date('Y-m-d');
        $awalBulan = date('Y-m-01');

        // Statistik Ringkasan Kesehatan
        $totalSedangSakit = SantriSakit::find()
            ->where(['!=', 'status', SantriSakit::STATUS_SEMBUH])
            ->andWhere(['or', ['tanggal_selesai' => null], ['>=', 'tanggal_selesai', $today]])
            ->count();

        $totalDiAsrama = SantriSakit::find()
            ->where(['status' => SantriSakit::STATUS_ASRAMA])
            ->andWhere(['or', ['tanggal_selesai' => null], ['>=', 'tanggal_selesai', $today]])
            ->count();

        $totalDiUksRs = SantriSakit::find()
            ->where(['in', 'status', [SantriSakit::STATUS_UKS, SantriSakit::STATUS_RS]])
            ->andWhere(['or', ['tanggal_selesai' => null], ['>=', 'tanggal_selesai', $today]])
            ->count();

        $totalSembuhBulanIni = SantriSakit::find()
            ->where(['status' => SantriSakit::STATUS_SEMBUH])
            ->andWhere(['>=', 'tanggal_selesai', $awalBulan])
            ->count();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalSedangSakit' => $totalSedangSakit,
            'totalDiAsrama' => $totalDiAsrama,
            'totalDiUksRs' => $totalDiUksRs,
            'totalSembuhBulanIni' => $totalSembuhBulanIni,
        ]);
    }

    /**
     * Detail Rekam Medis Santri Sakit
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Catat Santri Sakit Baru
     */
    public function actionCreate($santri_id = null)
    {
        $model = new SantriSakit();
        $model->tanggal_mulai = date('Y-m-d');
        $model->status = SantriSakit::STATUS_ASRAMA;

        if ($santri_id) {
            $model->santri_id = (int)$santri_id;
        }

        if ($model->load(Yii::$app->request->post())) {
            // Cegah duplikasi catatan sakit aktif untuk santri yang sama
            if ($model->santri_id && $model->status !== SantriSakit::STATUS_SEMBUH) {
                $existingAktif = SantriSakit::find()
                    ->where(['santri_id' => $model->santri_id])
                    ->andWhere(['!=', 'status', SantriSakit::STATUS_SEMBUH])
                    ->one();
                if ($existingAktif) {
                    $model->addError('santri_id', 'Santri ini masih memiliki catatan sakit aktif (belum ditandai Sembuh). Perbarui catatan yang ada terlebih dahulu.');
                    Yii::$app->session->setFlash('warning', 'Santri tersebut masih tercatat sedang sakit aktif. Silakan perbarui rekam medis yang sudah ada.');
                    return $this->render('create', ['model' => $model]);
                }
            }

            $model->file_surat = UploadedFile::getInstance($model, 'file_surat');
            if ($model->file_surat) {
                $check = SecurityHelper::validateUpload(
                    $model->file_surat,
                    ['pdf', 'jpg', 'jpeg', 'png'],
                    SecurityHelper::documentMimes(),
                    5 * 1024 * 1024
                );
                if (!$check['valid']) {
                    Yii::$app->session->setFlash('error', $check['error'] ?: 'Format surat dokter tidak diizinkan.');
                    return $this->render('create', [
                        'model' => $model,
                    ]);
                }
                $dir = SecurityHelper::getPrivateStorageDir('surat_dokter');
                $fileName = SecurityHelper::generateSafeFileName('surat', $check['ext']);
                if ($model->file_surat->saveAs($dir . DIRECTORY_SEPARATOR . $fileName)) {
                    $model->surat_dokter = $fileName;
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', "Data santri sakit berhasil dicatat dan otomatis disinkronkan ke seluruh sesi absensi.");
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Perbarui Catatan Sakit
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldFile = $model->surat_dokter;

        if ($model->load(Yii::$app->request->post())) {
            // Cegah duplikasi catatan sakit aktif lain untuk santri yang sama
            if ($model->santri_id && $model->status !== SantriSakit::STATUS_SEMBUH) {
                $existingAktif = SantriSakit::find()
                    ->where(['santri_id' => $model->santri_id])
                    ->andWhere(['!=', 'status', SantriSakit::STATUS_SEMBUH])
                    ->andWhere(['!=', 'id', $model->id])
                    ->one();
                if ($existingAktif) {
                    $model->addError('santri_id', 'Santri ini masih memiliki catatan sakit aktif lainnya (belum ditandai Sembuh).');
                    Yii::$app->session->setFlash('warning', 'Santri tersebut masih memiliki catatan sakit aktif lainnya.');
                    return $this->render('update', ['model' => $model]);
                }
            }

            $model->file_surat = UploadedFile::getInstance($model, 'file_surat');
            if ($model->file_surat) {
                $check = SecurityHelper::validateUpload(
                    $model->file_surat,
                    ['pdf', 'jpg', 'jpeg', 'png'],
                    SecurityHelper::documentMimes(),
                    5 * 1024 * 1024
                );
                if (!$check['valid']) {
                    Yii::$app->session->setFlash('error', $check['error'] ?: 'Format surat dokter tidak diizinkan.');
                    return $this->render('update', [
                        'model' => $model,
                    ]);
                }
                $dir = SecurityHelper::getPrivateStorageDir('surat_dokter');
                $fileName = SecurityHelper::generateSafeFileName('surat', $check['ext']);
                if ($model->file_surat->saveAs($dir . DIRECTORY_SEPARATOR . $fileName)) {
                    if ($oldFile) {
                        SecurityHelper::safeUnlink([
                            SecurityHelper::getPrivateStorageDir('surat_dokter', false),
                            Yii::getAlias('@backend/web/uploads/santri-sakit'),
                            Yii::getAlias('@backend/web/uploads/surat_dokter'),
                        ], $oldFile);
                    }
                    $model->surat_dokter = $fileName;
                }
            } else {
                $model->surat_dokter = $oldFile;
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', "Catatan kesehatan santri berhasil diperbarui.");
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Tandai Cepat Santri Sembuh
     */
    public function actionTandaiSembuh($id)
    {
        $model = $this->findModel($id);
        $model->status = SantriSakit::STATUS_SEMBUH;
        if (empty($model->tanggal_selesai)) {
            $model->tanggal_selesai = date('Y-m-d');
        }

        if ($model->save(false)) {
            $nama = Html::encode($model->santri ? $model->santri->nama_lengkap : 'Santri');
            Yii::$app->session->setFlash('success', "Alhamdulillah, ananda <b>{$nama}</b> telah ditandai sembuh dan dapat kembali beraktivitas normal.");
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    /**
     * Hapus Catatan Sakit
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        if (!empty($model->surat_dokter)) {
            SecurityHelper::safeUnlink([
                SecurityHelper::getPrivateStorageDir('surat_dokter', false),
                Yii::getAlias('@backend/web/uploads/santri-sakit'),
                Yii::getAlias('@backend/web/uploads/surat_dokter'),
            ], $model->surat_dokter);
        }
        $model->delete();

        Yii::$app->session->setFlash('success', 'Catatan kesehatan santri berhasil dihapus.');
        return $this->redirect(['index']);
    }

    /**
     * Download / View Surat Dokter secara terautentikasi
     */
    public function actionDownloadSurat($id)
    {
        $model = $this->findModel($id);
        if (empty($model->surat_dokter)) {
            throw new NotFoundHttpException('Berkas surat dokter tidak ditemukan.');
        }

        $filePath = SecurityHelper::resolveDocumentFile(
            'surat_dokter',
            $model->surat_dokter,
            [
                Yii::getAlias('@backend/web/uploads/santri-sakit'),
                Yii::getAlias('@backend/web/uploads/surat_dokter'),
            ]
        );
        if ($filePath === null) {
            throw new NotFoundHttpException('File surat dokter tidak ditemukan di penyimpanan.');
        }

        $downloadName = SecurityHelper::sanitizeDownloadFilename($model->surat_dokter, 'surat_dokter.pdf');
        return Yii::$app->response->sendFile($filePath, $downloadName);
    }

    /**
     * AJAX Live Search Santri untuk Autocomplete Form
     */
    public function actionCariSantri($q = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $q = trim((string)$q);
        $query = Santri::find()
            ->with(['kelas', 'unit'])
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']]);

        if (!empty($q)) {
            $query->andWhere(['or',
                ['ilike', 'nama_lengkap', $q],
                ['ilike', 'nis', $q],
                ['ilike', 'komplek', $q],
                ['ilike', 'kamar', $q],
            ]);
        }

        $santris = $query->orderBy(['nama_lengkap' => SORT_ASC])
            ->limit(50)
            ->all();

        $results = [];
        foreach ($santris as $s) {
            $kamar = !empty($s->kamar) ? $s->kamar : (!empty($s->komplek) ? $s->komplek : 'Komplek Asrama');
            $kelas = $s->kelas ? $s->kelas->nama_kelas : ($s->unit ? $s->unit->nama_unit : '-');
            $wali = $s->nama_ayah ?: ($s->nama_ibu ?: 'Wali');
            $telp = $s->no_telepon_wali ?: ($s->ibu_no_telepon ?: '-');

            $results[] = [
                'id' => $s->id,
                'text' => "{$s->nama_lengkap} (NIS: {$s->nis}) - {$kelas} [{$kamar}]",
                'nama' => $s->nama_lengkap,
                'nis' => $s->nis,
                'kelas' => $kelas,
                'kamar' => $kamar,
                'wali' => $wali,
                'telp' => $telp,
                'gender' => $s->jenis_kelamin,
            ];
        }

        return ['results' => $results];
    }

    protected function findModel($id)
    {
        if (($model = SantriSakit::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Data rekam santri sakit tidak ditemukan.');
    }
}
