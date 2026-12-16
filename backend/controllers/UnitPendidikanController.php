<?php

namespace backend\controllers;

use Yii;
use common\models\UnitPendidikan;
use backend\models\UnitPendidikanSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * UnitPendidikanController implements the CRUD actions for UnitPendidikan model.
 */
class UnitPendidikanController extends Controller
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
                            $role = strtolower(trim((string)$user->role));
                            return in_array($role, ['superadmin', 'admin', '1'], true);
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
     * Lists all UnitPendidikan models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new UnitPendidikanSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single UnitPendidikan model.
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
     * Creates a new UnitPendidikan model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->canAddUnit()) {
            Yii::$app->session->setFlash('error', 'Batas kuota unit pendidikan untuk paket langganan Anda telah tercapai. Silakan tingkatkan paket langganan Anda.');
            return $this->redirect(['index']);
        }

        $model = new UnitPendidikan();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing UnitPendidikan model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing UnitPendidikan model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $nama = \yii\helpers\Html::encode($model->nama_unit ?? 'Unit Pendidikan');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Unit Pendidikan \"{$nama}\" berhasil dihapus.");
        } catch (\yii\db\IntegrityException $e) {
            Yii::$app->session->setFlash('error', "❌ Unit pendidikan tidak dapat dihapus karena masih digunakan oleh data santri, guru, kelas, atau pengaturan akademik lainnya.");
        } catch (\Exception $e) {
            Yii::error("Gagal menghapus unit pendidikan #{$id}: " . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus unit pendidikan. Silakan coba lagi atau hubungi administrator.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the UnitPendidikan model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return UnitPendidikan the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = UnitPendidikan::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
