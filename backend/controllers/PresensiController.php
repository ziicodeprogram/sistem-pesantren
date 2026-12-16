<?php

namespace backend\controllers;

use Yii;
use common\models\Presensi;
use common\models\Guru;
use common\models\SesiAbsensi;
use common\models\Santri;
use common\models\User;
use backend\models\PresensiSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * PresensiController implements the CRUD actions for Presensi model.
 */
class PresensiController extends Controller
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
                        'actions' => ['delete'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin();
                        },
                    ],
                    [
                        'actions' => ['index', 'view', 'create', 'update'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin() || $user->isGuru() || $user->isPetugasAsrama();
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
     * Lists all Presensi models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new PresensiSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Presensi model.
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
     * Creates a new Presensi model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Presensi();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $this->validatePresensiScope($model->sesi_id, $model->santri_id);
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
     * Updates an existing Presensi model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->validatePresensiScope($model->sesi_id, $model->santri_id);
            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Presensi model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $user = Yii::$app->user->identity;
        if (!$user || (!$user->isSuperAdmin() && !$user->isPengasuh() && !$user->isUnitAdmin())) {
            throw new ForbiddenHttpException('Hanya Administrator yang dapat menghapus catatan presensi.');
        }

        try {
            $model = $this->findModel($id);
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Catatan presensi berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus presensi karena kendala sistem.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Validasi cakupan akses (unit / guru / asrama) terhadap target SesiAbsensi dan Santri sebelum menyimpan Presensi.
     * @throws ForbiddenHttpException
     */
    protected function validatePresensiScope($sesiId, $santriId)
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk mengelola data presensi.');
        }
        if ($user->isSuperAdmin() || $user->isPengasuh()) {
            return;
        }

        $sesi = SesiAbsensi::findOne((int)$sesiId);
        $santri = Santri::findOne((int)$santriId);
        if (!$sesi || !$santri) {
            throw new ForbiddenHttpException('Data sesi absensi atau santri target tidak valid.');
        }

        $kategoriPondok = ['makan', 'jamaah', 'pesantren', 'kajian'];
        $isSesiPondok = in_array(strtolower((string)$sesi->kategori), $kategoriPondok, true);
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        if ($user->isGuru()) {
            $myGuru = Guru::find()->where(['or', ['user_id' => $user->id], ['id' => (int)$user->guru_id]])->one();
            if (!$myGuru || !$sesi->pengampu || (int)$sesi->pengampu->guru_id !== (int)$myGuru->id) {
                throw new ForbiddenHttpException('Anda hanya berhak mengelola presensi pada sesi mengajar Anda sendiri.');
            }
            $pengampuKelasId = (int)$sesi->pengampu->kelas_id;
            if ($pengampuKelasId > 0) {
                if ((int)$santri->kelas_id !== $pengampuKelasId && (int)$santri->kelas_madin_id !== $pengampuKelasId) {
                    throw new ForbiddenHttpException('Santri yang dipilih bukan anggota kelas pada sesi mengajar Anda.');
                }
            } elseif ((int)$santri->unit_id !== (int)$sesi->pengampu->unit_id) {
                throw new ForbiddenHttpException('Santri yang dipilih berada di luar unit sesi mengajar Anda.');
            }
        } elseif ($user->isPetugasAsrama()) {
            if (!$isSesiPondok && (int)$sesi->unit_id !== $pesantrenUnitId) {
                throw new ForbiddenHttpException('Petugas asrama hanya berhak mengelola presensi untuk sesi kegiatan Pesantren/Asrama.');
            }
        } elseif ($user->isUnitAdmin() && ($unitId = $user->getMappedUnitId()) !== null && $unitId > 0) {
            if ((int)$unitId === $pesantrenUnitId) {
                if ((int)$sesi->unit_id !== $pesantrenUnitId && !$isSesiPondok) {
                    throw new ForbiddenHttpException('Anda tidak berhak mengelola presensi untuk sesi unit pendidikan lain.');
                }
                if (!$isSesiPondok && (int)$santri->unit_id !== $pesantrenUnitId && empty($santri->kelas_madin_id)) {
                    throw new ForbiddenHttpException('Santri yang dipilih berada di luar cakupan unit Pesantren/Madin.');
                }
            } else {
                if ((int)$sesi->unit_id !== (int)$unitId) {
                    throw new ForbiddenHttpException('Anda tidak berhak mengelola presensi untuk sesi unit pendidikan lain.');
                }
                if ((int)$santri->unit_id !== (int)$unitId) {
                    throw new ForbiddenHttpException('Anda tidak berhak mengelola presensi untuk santri unit pendidikan lain.');
                }
            }
        } else {
            throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk mengelola data presensi ini.');
        }
    }

    /**
     * Finds the Presensi model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Presensi the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Presensi::findOne(['id' => $id])) !== null) {
            $user = Yii::$app->user->identity;
            if (!$user) {
                throw new ForbiddenHttpException('Anda tidak memiliki akses ke catatan presensi ini.');
            }
            if (!$user->isSuperAdmin() && !$user->isPengasuh()) {
                $kategoriPondok = ['makan', 'jamaah', 'pesantren', 'kajian'];
                $isSesiPondok = $model->sesi && in_array(strtolower((string)$model->sesi->kategori), $kategoriPondok, true);
                $pesantrenUnitId = User::resolvePesantrenUnitId();

                if ($user->isGuru()) {
                    $myGuru = Guru::find()->where(['or', ['user_id' => $user->id], ['id' => (int)$user->guru_id]])->one();
                    if (!$myGuru || !$model->sesi || !$model->sesi->pengampu || (int)$model->sesi->pengampu->guru_id !== (int)$myGuru->id) {
                        throw new ForbiddenHttpException('Anda hanya memiliki akses ke catatan presensi sesi mengajar Anda.');
                    }
                } elseif ($user->isPetugasAsrama()) {
                    $sesiUnit = $model->sesi ? (int)$model->sesi->unit_id : 0;
                    if (!$isSesiPondok && $sesiUnit !== $pesantrenUnitId) {
                        throw new ForbiddenHttpException('Petugas asrama hanya memiliki akses ke catatan presensi sesi Pesantren/Asrama.');
                    }
                } elseif ($user->isUnitAdmin() && ($unitId = $user->getMappedUnitId()) !== null && $unitId > 0) {
                    $sesiUnit = $model->sesi ? (int)$model->sesi->unit_id : 0;
                    $santriUnit = $model->santri ? (int)$model->santri->unit_id : 0;
                    if ((int)$unitId === $pesantrenUnitId) {
                        if ($sesiUnit !== $pesantrenUnitId && !$isSesiPondok) {
                            throw new ForbiddenHttpException('Anda tidak memiliki akses ke catatan presensi unit lain.');
                        }
                    } else {
                        if ($sesiUnit !== (int)$unitId || ($santriUnit > 0 && $santriUnit !== (int)$unitId)) {
                            throw new ForbiddenHttpException('Anda tidak memiliki akses ke catatan presensi unit lain.');
                        }
                    }
                } else {
                    throw new ForbiddenHttpException('Anda tidak memiliki akses ke catatan presensi ini.');
                }
            }
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
