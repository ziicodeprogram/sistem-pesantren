<?php

namespace backend\controllers;

use Yii;
use common\models\PesanPengaduan;
use common\components\SecurityHelper;
use backend\models\PesanPengaduanSearch;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * PesanPengaduanController implements management for Pesan Masuk / Pengaduan from frontend contact form.
 */
class PesanPengaduanController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['index', 'view', 'tandai-status'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = strtolower(trim((string)$user->role));
                            return (
                                $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isUnitAdmin()
                                || $user->isEditorWeb()
                                || $role === 'superadmin'
                                || $role === 'admin'
                                || $role === '1'
                                || $role === 'pengasuh'
                                || $role === 'editor_web'
                                || strpos($role, 'admin_') === 0
                            );
                        },
                    ],
                    [
                        'actions' => ['delete', 'batch-delete'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = strtolower(trim((string)$user->role));
                            return (
                                $user->isSuperAdmin()
                                || $user->isEditorWeb()
                                || $role === 'superadmin'
                                || $role === 'admin'
                                || $role === '1'
                                || $role === 'editor_web'
                            );
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'batch-delete' => ['POST'],
                    'tandai-status' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        PesanPengaduan::ensureTableSchema();
        return true;
    }

    /**
     * Lists all PesanPengaduan models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new PesanPengaduanSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Ringkasan Statistik
        $totalPesan = (int)PesanPengaduan::find()->count();
        $pesanBaru = (int)PesanPengaduan::find()->where(['status' => PesanPengaduan::STATUS_BARU])->count();
        $pesanDibaca = (int)PesanPengaduan::find()->where(['status' => PesanPengaduan::STATUS_DIBACA])->count();
        $pesanDibalas = (int)PesanPengaduan::find()->where(['status' => PesanPengaduan::STATUS_DIBALAS])->count();
        $pesanHariIni = (int)PesanPengaduan::find()->where(['>=', 'created_at', date('Y-m-d 00:00:00')])->count();

        $activeStatus = Yii::$app->request->get('PesanPengaduanSearch')['status'] ?? Yii::$app->request->get('status', 'Semua');

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalPesan' => $totalPesan,
            'pesanBaru' => $pesanBaru,
            'pesanDibaca' => $pesanDibaca,
            'pesanDibalas' => $pesanDibalas,
            'pesanHariIni' => $pesanHariIni,
            'activeStatus' => $activeStatus,
        ]);
    }

    /**
     * Displays a single PesanPengaduan model.
     *
     * @param int $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        // Otomatis tandai sebagai 'Dibaca' jika sebelumnya 'Baru'
        if ($model->status === PesanPengaduan::STATUS_BARU) {
            $model->status = PesanPengaduan::STATUS_DIBACA;
            $model->save(false);
        }

        // Simpan Catatan Tindak Lanjut / Balasan Petugas
        if ($this->request->isPost) {
            $catatan = trim((string)$this->request->post('catatan_balasan'));
            $tandaiDibalas = $this->request->post('tandai_dibalas', 1);

            $model->catatan_balasan = $catatan;
            if ($tandaiDibalas) {
                $model->status = PesanPengaduan::STATUS_DIBALAS;
            }
            $model->dibalas_oleh = Yii::$app->user->id;
            $model->dibalas_pada = date('Y-m-d H:i:s');

            if ($model->save(false)) {
                Yii::$app->session->setFlash('success', 'Catatan tindak lanjut berhasil disimpan.');
                return $this->refresh();
            }
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Mengubah status pesan (Baru, Dibaca, Dibalas, Arsip)
     *
     * @param int $id
     * @param string $status
     * @return \yii\web\Response
     */
    public function actionTandaiStatus($id, $status)
    {
        $model = $this->findModel($id);
        $validStatuses = [
            PesanPengaduan::STATUS_BARU,
            PesanPengaduan::STATUS_DIBACA,
            PesanPengaduan::STATUS_DIBALAS,
            PesanPengaduan::STATUS_ARSIP,
        ];

        if (in_array($status, $validStatuses, true)) {
            $model->status = $status;
            if ($status === PesanPengaduan::STATUS_DIBALAS && empty($model->dibalas_oleh)) {
                $model->dibalas_oleh = Yii::$app->user->id;
                $model->dibalas_pada = date('Y-m-d H:i:s');
            }
            $model->save(false);
            $safeStatus = Html::encode($status);
            Yii::$app->session->setFlash('success', "Status pesan berhasil diubah menjadi: {$safeStatus}.");
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    /**
     * Deletes an existing PesanPengaduan model.
     *
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $nama = Html::encode($model->nama);
        $model->delete();

        Yii::$app->session->setFlash('success', "Pesan dari \"{$nama}\" berhasil dihapus.");
        return $this->redirect(['index']);
    }

    /**
     * Finds the PesanPengaduan model based on its primary key value.
     *
     * @param int $id
     * @return PesanPengaduan the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PesanPengaduan::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Pesan kontak tidak ditemukan.');
    }
}
