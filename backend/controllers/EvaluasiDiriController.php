<?php

namespace backend\controllers;

use Yii;
use common\models\EvaluasiDiri;
use common\models\Guru;
use backend\models\EvaluasiDiriSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * EvaluasiDiriController implements the CRUD actions for EvaluasiDiri model.
 */
class EvaluasiDiriController extends Controller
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
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin() || $user->isGuru();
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

    protected function resolveMyGuru($user)
    {
        if (!$user) {
            return null;
        }
        return Guru::find()->where(['or', ['user_id' => $user->id], ['id' => (int)$user->guru_id]])->one();
    }

    public function actionIndex()
    {
        $searchModel = new EvaluasiDiriSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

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
        $model = new EvaluasiDiri();
        $user = Yii::$app->user->identity;

        if ($user && $user->isGuru()) {
            $myGuru = $this->resolveMyGuru($user);
            if ($myGuru) {
                $model->guru_id = $myGuru->id;
            }
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                if ($user && $user->isGuru()) {
                    $myGuru = $this->resolveMyGuru($user);
                    if (!$myGuru) {
                        throw new ForbiddenHttpException('Akun Anda belum terhubung dengan profil Guru.');
                    }
                    $model->guru_id = $myGuru->id;
                } elseif ($user && !$user->isSuperAdmin() && !$user->isPengasuh()) {
                    $unitId = $user->getMappedUnitId();
                    if (!$user->isUnitAdmin() || $unitId === null || $unitId <= 0) {
                        throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk membuat evaluasi diri.');
                    }
                    $targetGuru = Guru::findOne((int)$model->guru_id);
                    if (!$targetGuru || (int)$targetGuru->unit_id !== (int)$unitId) {
                        throw new ForbiddenHttpException('Anda hanya dapat membuat evaluasi diri untuk guru di unit Anda.');
                    }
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
        $originalGuruId = (int)$model->guru_id;
        $user = Yii::$app->user->identity;

        if ($this->request->isPost && $model->load($this->request->post())) {
            if ($user && $user->isGuru()) {
                $myGuru = $this->resolveMyGuru($user);
                if (!$myGuru || $originalGuruId !== (int)$myGuru->id) {
                    throw new ForbiddenHttpException('Anda hanya dapat memperbarui evaluasi diri Anda sendiri.');
                }
                $model->guru_id = $myGuru->id;
            } elseif ($user && !$user->isSuperAdmin() && !$user->isPengasuh()) {
                $unitId = $user->getMappedUnitId();
                if (!$user->isUnitAdmin() || $unitId === null || $unitId <= 0) {
                    throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk memperbarui evaluasi diri.');
                }
                $targetGuru = Guru::findOne((int)$model->guru_id);
                if (!$targetGuru || (int)$targetGuru->unit_id !== (int)$unitId) {
                    throw new ForbiddenHttpException('Anda hanya dapat memperbarui evaluasi diri untuk guru di unit Anda.');
                }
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
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Data evaluasi diri berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus evaluasi diri karena kendala sistem.");
        }

        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = EvaluasiDiri::findOne(['id' => $id])) !== null) {
            $user = Yii::$app->user->identity;
            if (!$user) {
                throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data evaluasi kinerja ini.');
            }
            if (!$user->isSuperAdmin() && !$user->isPengasuh()) {
                if ($user->isGuru()) {
                    $myGuru = $this->resolveMyGuru($user);
                    if (!$myGuru || (int)$model->guru_id !== (int)$myGuru->id) {
                        throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat evaluasi diri guru lain.');
                    }
                } elseif ($user->isUnitAdmin() && ($unitId = $user->getMappedUnitId()) !== null && $unitId > 0) {
                    if (!$model->guru || (int)$model->guru->unit_id !== (int)$unitId) {
                        throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data evaluasi kinerja unit lain.');
                    }
                } else {
                    throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data evaluasi kinerja ini.');
                }
            }

            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}