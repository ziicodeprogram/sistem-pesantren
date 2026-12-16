<?php

namespace backend\controllers;

use Yii;
use common\models\MataPelajaran;
use backend\models\MataPelajaranSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\helpers\Html;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * MataPelajaranController implements the CRUD actions for MataPelajaran model.
 */
class MataPelajaranController extends Controller
{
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
        $searchModel = new MataPelajaranSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);
        $user = Yii::$app->user->identity;
        $unitId = $user ? $user->getMappedUnitId() : null;
        if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId !== null) {
            $dataProvider->query->andWhere(['unit_id' => $unitId]);
        }
        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    public function actionCreate()
    {
        $model = new MataPelajaran();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $user = Yii::$app->user->identity;
                $unitId = $user ? $user->getMappedUnitId() : null;
                if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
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

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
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

    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $nama = Html::encode($model->nama_mapel ?? 'Mata Pelajaran');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Mata Pelajaran \"{$nama}\" berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\yii\db\IntegrityException $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Mata pelajaran tidak dapat dihapus karena masih terkait dengan data pengampu atau jadwal pelajaran.");
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus mata pelajaran karena kendala sistem.");
        }
        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = MataPelajaran::findOne(['id' => $id])) !== null) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0 && (int)$model->unit_id !== (int)$unitId) {
                throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk data mata pelajaran unit lain.');
            }
            return $model;
        }

        throw new NotFoundHttpException('Halaman yang diminta tidak ditemukan.');
    }
}