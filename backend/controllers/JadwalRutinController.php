<?php

namespace backend\controllers;

use Yii;
use common\models\JadwalRutin;
use backend\models\JadwalRutinSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\helpers\Html;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * JadwalRutinController implements the CRUD actions for JadwalRutin model.
 */
class JadwalRutinController extends Controller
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
                        'actions' => ['index', 'view'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin() || $user->isGuru();
                        },
                    ],
                    [
                        'actions' => ['create', 'update', 'delete'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin();
                        },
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

    /**
     * Lists all JadwalRutin models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new JadwalRutinSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single JadwalRutin model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new JadwalRutin model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new JadwalRutin();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $user = Yii::$app->user->identity;
                $unitId = $user ? $user->getMappedUnitId() : null;
                if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0 && $model->hasAttribute('unit_id')) {
                    $model->unit_id = $unitId;
                }
                if ($model->save()) {
                    return $this->redirect(['view', 'id' => $model->id]);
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
     * Updates an existing JadwalRutin model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0 && $model->hasAttribute('unit_id')) {
                $model->unit_id = $unitId;
            }
            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing JadwalRutin model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $nama = Html::encode($model->nama_kegiatan ?? 'Jadwal Rutin');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Jadwal kegiatan \"{$nama}\" berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\yii\db\IntegrityException $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Jadwal tidak dapat dihapus karena masih terkait dengan data lainnya.");
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus jadwal karena kendala sistem.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the JadwalRutin model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return JadwalRutin the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = JadwalRutin::findOne(['id' => $id])) !== null) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0 && $model->hasAttribute('unit_id')) {
                if (!empty($model->unit_id) && (int)$model->unit_id !== (int)$unitId) {
                    throw new ForbiddenHttpException('Anda tidak memiliki akses ke jadwal rutin unit lain.');
                }
            }
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
