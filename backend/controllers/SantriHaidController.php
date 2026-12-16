<?php

namespace backend\controllers;

use Yii;
use common\models\SantriHaid;
use common\models\Santri;
use common\models\User;
use common\components\SecurityHelper;
use backend\models\SantriHaidSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\Html;

/**
 * SantriHaidController manages records of female students on menstrual period
 * for automatic prayer attendance exemption (sholat berjamaah).
 */
class SantriHaidController extends Controller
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
                                return false; // Modul Haid / Udzur Jamaah Asrama tidak aktif untuk paket sekolah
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
                    'tandai-selesai' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        SantriHaid::ensureSchema();
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        SantriHaid::ensureSchema();

        $searchModel = new SantriHaidSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        $today = date('Y-m-d');
        $weekAgo = date('Y-m-d', strtotime('-7 days'));

        $kpi = [
            'aktif_hari_ini' => (int)SantriHaid::find()
                ->where(['status' => SantriHaid::STATUS_AKTIF])
                ->andWhere(['<=', 'tanggal_mulai', $today])
                ->andWhere(['>=', 'tanggal_selesai', $today])
                ->count(),
            'baru_hari_ini' => (int)SantriHaid::find()
                ->where(['tanggal_mulai' => $today])
                ->count(),
            'suci_pekan_ini' => (int)SantriHaid::find()
                ->where(['status' => SantriHaid::STATUS_SELESAI])
                ->andWhere(['>=', 'tanggal_selesai', $weekAgo])
                ->count(),
            'total_riwayat' => (int)SantriHaid::find()->count(),
        ];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'kpi' => $kpi,
            'currentTab' => $this->request->get('SantriHaidSearch')['filter_tab'] ?? 'semua',
        ]);
    }

    public function actionCreate($santri_id = null)
    {
        SantriHaid::ensureSchema();

        $model = new SantriHaid();
        $model->tanggal_mulai = date('Y-m-d');
        // Default siklus normal 7 hari
        $model->tanggal_selesai = date('Y-m-d', strtotime('+7 days'));
        $model->status = SantriHaid::STATUS_AKTIF;

        if ($santri_id) {
            $santri = Santri::findOne(['id' => $santri_id, 'jenis_kelamin' => 'P']);
            if ($santri) {
                $model->santri_id = $santri->id;
            }
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                // Sinkronisasi ke jadwal sholat berjamaah sudah otomatis dijalankan di SantriHaid::afterSave()
                $namaSantri = Html::encode($model->santri ? $model->santri->nama_lengkap : 'Santriwati');
                Yii::$app->session->setFlash('success', "🌸 Izin Udzur Syar'i (Haid) untuk <b>{$namaSantri}</b> berhasil dicatat. Seluruh sesi Sholat Berjamaah Putri otomatis tercatat Izin.");
                return $this->redirect(['index']);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Data izin haid berhasil diperbarui.');
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();

        Yii::$app->session->setFlash('success', 'Data pencatatan izin haid berhasil dihapus.');
        return $this->redirect(['index']);
    }

    /**
     * Tombol cepat tandai santriwati sudah selesai masa haid (sudah suci)
     */
    public function actionTandaiSelesai($id)
    {
        date_default_timezone_set('Asia/Jakarta');
        $model = $this->findModel($id);
        $model->status = SantriHaid::STATUS_SELESAI;
        $today = date('Y-m-d');
        $model->tanggal_selesai = ($model->tanggal_mulai && $today < $model->tanggal_mulai) ? $model->tanggal_mulai : $today;

        if ($model->save()) {
            $namaSantri = Html::encode($model->santri ? $model->santri->nama_lengkap : 'Santriwati');
            Yii::$app->session->setFlash('success', "✨ Alhamdulillah, masa udzur untuk <b>{$namaSantri}</b> telah ditandai Selesai (Sudah Suci). Kewajiban sholat berjamaah kembali aktif normal.");
        } else {
            Yii::$app->session->setFlash('error', 'Gagal menandai selesai: ' . Html::encode(implode('; ', $model->getFirstErrors())));
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    protected function findModel($id)
    {
        SantriHaid::ensureSchema();
        if (($model = SantriHaid::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Data pencatatan haid santri tidak ditemukan.');
    }
}
