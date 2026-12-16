<?php

namespace backend\controllers;

use Yii;
use common\models\TahunAkademik;
use backend\models\TahunAkademikSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\helpers\Html;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * TahunAkademikController implements the CRUD actions for TahunAkademik model.
 */
class TahunAkademikController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin();
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new TahunAkademikSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id, false),
        ]);
    }

    /**
     * Creates a new TahunAkademik model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new TahunAkademik();

        if ($this->request->isPost && $model->load($this->request->post())) {
            $user = Yii::$app->user->identity;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh()) {
                $userUnitId = $user->getMappedUnitId();
                $model->unit_id = $userUnitId;
            }

            $saved = Yii::$app->db->transaction(function () use ($model) {
                return $model->save();
            });
            if ($saved) {
                Yii::$app->session->setFlash('success', 'Tahun Akademik / Periode baru berhasil ditambahkan!');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing TahunAkademik model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id, true);
        $oldUnitId = $model->unit_id;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $user = Yii::$app->user->identity;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh()) {
                $userUnitId = $user->getMappedUnitId();
                $model->unit_id = $userUnitId ?: $oldUnitId;
            }

            $saved = Yii::$app->db->transaction(function () use ($model) {
                return $model->save();
            });
            if ($saved) {
                Yii::$app->session->setFlash('success', 'Data Tahun Akademik berhasil diperbarui!');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id, true);
            $nama = Html::encode($model->nama_tahun ?? 'Tahun Akademik');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Tahun Akademik \"{$nama}\" berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\yii\db\IntegrityException $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Tahun akademik tidak dapat dihapus karena masih digunakan oleh kelas atau jadwal pelajaran.");
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus tahun akademik karena kendala sistem.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the TahunAkademik model based on its primary key value.
     * @param integer $id
     * @param bool $forWrite Whether the lookup is for update/delete (blocks global rows for unit admins)
     * @return TahunAkademik the loaded model
     * @throws NotFoundHttpException|ForbiddenHttpException
     */
    protected function findModel($id, $forWrite = true)
    {
        if (($model = TahunAkademik::findOne($id)) !== null) {
            $user = Yii::$app->user->identity;
            $userUnitId = $user ? $user->getMappedUnitId() : null;

            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh()) {
                if ($forWrite) {
                    if (empty($model->unit_id) || (int)$model->unit_id !== (int)$userUnitId) {
                        throw new ForbiddenHttpException('Anda tidak memiliki izin untuk mengubah atau menghapus tahun akademik global atau milik unit lain.');
                    }
                } else {
                    if (!empty($model->unit_id) && (int)$model->unit_id !== (int)$userUnitId) {
                        throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat rincian tahun ajaran milik unit lain.');
                    }
                }
            }

            return $model;
        }

        throw new NotFoundHttpException('Data Tahun Ajaran yang dicari tidak ditemukan.');
    }
}