<?php

namespace backend\controllers;

use Yii;
use common\models\Nilai;
use common\models\Guru;
use common\models\Pengampu;
use common\models\Santri;
use common\models\User;
use backend\models\NilaiSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * NilaiController implements the CRUD actions for Nilai model.
 */
class NilaiController extends Controller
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

    public function actionIndex()
    {
        $searchModel = new NilaiSearch();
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
        $model = new Nilai();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $this->validatePengampuOwnership($model->pengampu_id);
                if ($this->validateSantriAndScores($model) && $model->save()) {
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
            $this->validatePengampuOwnership($model->pengampu_id);
            if ($this->validateSantriAndScores($model) && $model->save()) {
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
            Yii::$app->session->setFlash('success', "✅ Data nilai santri berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\yii\db\IntegrityException $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Nilai tidak dapat dihapus karena masih terkait dengan data lainnya.");
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus nilai karena kendala sistem.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Verifikasi santri_id benar-benar anggota kelas pengampu (kelas_id Formal / kelas_madin_id Madin)
     * serta pastikan nilai Tugas, UTS, UAS berada dalam rentang 0..100.
     */
    protected function validateSantriAndScores(Nilai $model): bool
    {
        $ok = true;
        foreach (['nilai_tugas', 'nilai_uts', 'nilai_uas'] as $attr) {
            $val = $model->$attr;
            if ($val !== null && $val !== '') {
                if (!is_numeric($val) || (float)$val < 0 || (float)$val > 100) {
                    $model->addError($attr, 'Nilai harus berupa angka antara 0 sampai 100.');
                    $ok = false;
                }
            }
        }

        $pengampu = Pengampu::findOne((int)$model->pengampu_id);
        $santri = Santri::findOne((int)$model->santri_id);
        if (!$pengampu) {
            $model->addError('pengampu_id', 'Jadwal pengampu tidak ditemukan.');
            return false;
        }
        if (!$santri || (int)$santri->status_aktif !== 1) {
            $model->addError('santri_id', 'Santri tidak ditemukan atau sudah tidak aktif.');
            return false;
        }

        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $isMadin = ((int)$pengampu->unit_id === $pesantrenUnitId);
        $kelasSantri = $isMadin ? (int)$santri->kelas_madin_id : (int)$santri->kelas_id;
        if ($kelasSantri !== (int)$pengampu->kelas_id) {
            $model->addError('santri_id', 'Santri tersebut bukan anggota kelas yang diampu pada jadwal ini.');
            $ok = false;
        }

        return $ok;
    }

    protected function validatePengampuOwnership($pengampuId)
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            throw new ForbiddenHttpException('Anda tidak memiliki akses.');
        }
        if ($user->isSuperAdmin() || $user->isPengasuh()) {
            return;
        }
        $pengampu = Pengampu::findOne((int)$pengampuId);
        if (!$pengampu) {
            throw new ForbiddenHttpException('Data pengampu tidak valid.');
        }
        if ($user->isGuru()) {
            $myGuru = Guru::find()->where(['or', ['user_id' => $user->id], ['id' => (int)$user->guru_id]])->one();
            if (!$myGuru || (int)$pengampu->guru_id !== (int)$myGuru->id) {
                throw new ForbiddenHttpException('Anda hanya berhak mengelola nilai pada mata pelajaran yang Anda ampu.');
            }
        } elseif ($user->isUnitAdmin() && ($unitId = $user->getMappedUnitId()) !== null && $unitId > 0) {
            if ((int)$pengampu->unit_id !== (int)$unitId) {
                throw new ForbiddenHttpException('Anda tidak berhak menginput nilai untuk pengampu unit pendidikan lain.');
            }
        } else {
            throw new ForbiddenHttpException('Anda tidak memiliki akses.');
        }
    }

    protected function findModel($id)
    {
        if (($model = Nilai::findOne(['id' => $id])) !== null) {
            $user = Yii::$app->user->identity;
            if (!$user) {
                throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data nilai ini.');
            }
            if (!$user->isSuperAdmin() && !$user->isPengasuh()) {
                if ($user->isGuru()) {
                    $myGuru = Guru::find()->where(['or', ['user_id' => $user->id], ['id' => (int)$user->guru_id]])->one();
                    if (!$myGuru || !$model->pengampu || (int)$model->pengampu->guru_id !== (int)$myGuru->id) {
                        throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk data nilai guru lain.');
                    }
                } elseif ($user->isUnitAdmin() && ($unitId = $user->getMappedUnitId()) !== null && $unitId > 0) {
                    if (!$model->pengampu || (int)$model->pengampu->unit_id !== (int)$unitId) {
                        throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk data nilai unit lain.');
                    }
                } else {
                    throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data nilai ini.');
                }
            }

            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}