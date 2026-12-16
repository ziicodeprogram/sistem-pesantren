<?php

namespace backend\controllers;

use Yii;
use common\models\Guru;
use common\models\GuruUnit;
use common\components\SecurityHelper;
use backend\models\GuruSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\UploadedFile;
use yii\helpers\Html;
use yii\helpers\FileHelper;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * GuruController implements the CRUD actions for Guru model.
 */
class GuruController extends Controller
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
     * Lists all Guru models.
     * 🌟 DI SINI SUDAH SANGAT BERSIH, HANYA MENGANDALKAN GURUSEARCH 🌟
     */
    public function actionIndex()
    {
        $searchModel = new GuruSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Guru model.
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Guru model.
     */
    public function actionCreate()
    {
        $model = new Guru();
        $user = Yii::$app->user->identity;
        $unitId = $user ? $user->getMappedUnitId() : null;

        if (!$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
            $model->unit_id = $unitId;
        }

        if ($model->load(Yii::$app->request->post())) {
            // MED-01: Kunci atribut sensitif dari POST mass-assignment
            $model->user_id = null;
            $model->foto = null;

            if (!$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
                $model->unit_id = $unitId;
                $model->unit_multi = [$unitId];
            }

            $fileFoto = UploadedFile::getInstance($model, 'file_foto');
            $savedFotoName = null;
            $uploadDir = Yii::getAlias('@backend/web/uploads/guru');
            if ($fileFoto) {
                $res = SecurityHelper::validateUpload($fileFoto, ['jpg', 'jpeg', 'png', 'webp'], SecurityHelper::imageMimes());
                if (empty($res['valid'])) {
                    $model->addError('file_foto', $res['error'] ?? 'Format foto tidak valid.');
                    return $this->render('create', ['model' => $model]);
                }
                FileHelper::createDirectory($uploadDir, 0775, true);
                $safeName = SecurityHelper::generateSafeFileName('guru_', $res['ext']);
                if ($fileFoto->saveAs($uploadDir . DIRECTORY_SEPARATOR . $safeName, false)) {
                    $model->foto = $safeName;
                    $savedFotoName = $safeName;
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Data Guru berhasil ditambahkan.');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            if ($savedFotoName !== null) {
                SecurityHelper::safeUnlink([$uploadDir], $savedFotoName);
                $model->foto = null;
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Guru model.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $user = Yii::$app->user->identity;
        $unitId = $user ? $user->getMappedUnitId() : null;
        $oldUnitId = $model->unit_id;
        $oldUnitMulti = $model->unit_multi;
        $oldUserId = $model->user_id;
        $oldFoto = $model->foto;

        if (!$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0 && (int)$model->unit_id !== (int)$unitId) {
            throw new ForbiddenHttpException('Anda hanya dapat mengubah profil guru dengan homebase unit Anda.');
        }

        if ($model->load(Yii::$app->request->post())) {
            // MED-01: Kunci atribut sensitif agar tidak dapat dimanipulasi via POST
            $model->user_id = $oldUserId;
            $model->foto = $oldFoto;

            if (!$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
                $model->unit_id = $oldUnitId ?: $unitId;
                $model->unit_multi = $oldUnitMulti;
            }

            $fileFoto = UploadedFile::getInstance($model, 'file_foto');
            $savedFotoName = null;
            $uploadDir = Yii::getAlias('@backend/web/uploads/guru');
            if ($fileFoto) {
                $res = SecurityHelper::validateUpload($fileFoto, ['jpg', 'jpeg', 'png', 'webp'], SecurityHelper::imageMimes());
                if (empty($res['valid'])) {
                    $model->addError('file_foto', $res['error'] ?? 'Format foto tidak valid.');
                    return $this->render('update', ['model' => $model]);
                }
                FileHelper::createDirectory($uploadDir, 0775, true);
                $safeName = SecurityHelper::generateSafeFileName('guru_', $res['ext']);
                if ($fileFoto->saveAs($uploadDir . DIRECTORY_SEPARATOR . $safeName, false)) {
                    $model->foto = $safeName;
                    $savedFotoName = $safeName;
                }
            }

            if ($model->save()) {
                if ($savedFotoName !== null && !empty($oldFoto) && $oldFoto !== $savedFotoName) {
                    SecurityHelper::safeUnlink([$uploadDir], $oldFoto);
                }
                Yii::$app->session->setFlash('success', 'Data Guru berhasil diperbarui.');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            if ($savedFotoName !== null) {
                SecurityHelper::safeUnlink([$uploadDir], $savedFotoName);
                $model->foto = $oldFoto;
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Guru model.
     */
    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            if (!$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0 && (int)$model->unit_id !== (int)$unitId) {
                throw new ForbiddenHttpException('Anda hanya dapat menghapus data guru dengan homebase unit Anda.');
            }
            $nama = Html::encode($model->nama_lengkap ?? 'Guru');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Data Guru \"{$nama}\" berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\yii\db\IntegrityException $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Data guru tidak dapat dihapus karena masih ditugaskan sebagai wali kelas, pengampu mata pelajaran, atau evaluasi akademik.");
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus data guru karena kendala sistem.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the Guru model based on its primary key value.
     */
    protected function findModel($id)
    {
        if (($model = Guru::findOne($id)) !== null) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
                $allowed = ((int)$model->unit_id === (int)$unitId)
                    || GuruUnit::find()->where(['guru_id' => $model->id, 'unit_id' => $unitId])->exists();
                if (!$allowed) {
                    throw new ForbiddenHttpException('Anda tidak memiliki akses ke data guru unit lain.');
                }
            }
            return $model;
        }

        throw new NotFoundHttpException('Data yang Anda cari tidak ditemukan.');
    }
}