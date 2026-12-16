<?php

namespace backend\controllers;

use Yii;
use common\models\LokasiAbsen;
use common\models\LokasiAbsenSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * LokasiAbsenController implements the CRUD actions for LokasiAbsen model.
 */
class LokasiAbsenController extends Controller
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
     * Lists all LokasiAbsen models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new LokasiAbsenSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single LokasiAbsen model.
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
     * Creates a new LokasiAbsen model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new LokasiAbsen();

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
     * Updates an existing LokasiAbsen model.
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
     * Deletes an existing LokasiAbsen model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $nama = \yii\helpers\Html::encode($model->nama_lokasi ?? 'Lokasi Absen');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Titik lokasi absen \"{$nama}\" berhasil dihapus.");
        } catch (\yii\db\IntegrityException $e) {
            Yii::$app->session->setFlash('error', "❌ Lokasi absen tidak dapat dihapus karena masih terkait dengan data lainnya.");
        } catch (\Exception $e) {
            Yii::error("Gagal menghapus lokasi absen #{$id}: " . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus lokasi absen. Silakan coba lagi atau hubungi administrator.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the LokasiAbsen model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return LokasiAbsen the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = LokasiAbsen::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
