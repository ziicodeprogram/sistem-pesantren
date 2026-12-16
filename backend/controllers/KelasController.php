<?php

namespace backend\controllers;

use Yii;
use common\models\Kelas;
use common\models\Santri;
use backend\models\KelasSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\helpers\Html;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * KelasController implements the CRUD actions for Kelas model.
 */
class KelasController extends Controller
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
                    'hapus-anggota' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new KelasSearch();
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

    /**
     * Validasi FK (guru_id & tahun_akademik_id) agar admin unit tidak bisa mengaitkan data milik unit lain.
     */
    protected function validateUnitScopedReferences(Kelas $model, int $unitId): bool
    {
        $valid = true;

        if (!empty($model->guru_id)) {
            $guru = \common\models\Guru::findOne((int)$model->guru_id);
            $guruAllowed = $guru && (
                $guru->unit_id === null
                || (int)$guru->unit_id === $unitId
                || \common\models\GuruUnit::find()->where(['guru_id' => $guru->id, 'unit_id' => $unitId])->exists()
            );
            if (!$guruAllowed) {
                $model->addError('guru_id', 'Wali kelas yang dipilih bukan berasal dari unit pendidikan Anda.');
                $valid = false;
            }
        }

        if (!empty($model->tahun_akademik_id)) {
            $ta = \common\models\TahunAkademik::findOne((int)$model->tahun_akademik_id);
            $taAllowed = $ta && ($ta->unit_id === null || (int)$ta->unit_id === $unitId);
            if (!$taAllowed) {
                $model->addError('tahun_akademik_id', 'Tahun akademik yang dipilih bukan milik unit pendidikan Anda.');
                $valid = false;
            }
        }

        return $valid;
    }

    /**
     * Creates a new Kelas model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new Kelas();

        if ($model->load(Yii::$app->request->post())) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            $fkValid = true;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
                $model->unit_id = $unitId;
                $fkValid = $this->validateUnitScopedReferences($model, (int)$unitId);
            }

            if ($fkValid && $model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Kelas model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post())) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            $fkValid = true;
            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
                $model->unit_id = $unitId;
                $fkValid = $this->validateUnitScopedReferences($model, (int)$unitId);
            }

            if ($fkValid && $model->save()) {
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
            $namaKelas = Html::encode($model->nama_kelas ?? 'Kelas');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Kelas \"{$namaKelas}\" berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\yii\db\IntegrityException $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Kelas tidak dapat dihapus karena masih memiliki santri aktif atau jadwal pengampu mata pelajaran.");
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus kelas karena kendala sistem.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the Kelas model based on its primary key value.
     * If the model is not found or access is denied, a 404/403 HTTP exception will be thrown.
     * @param integer $id
     * @return Kelas the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Kelas::findOne($id)) !== null) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;

            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0 && (int)$model->unit_id !== (int)$unitId) {
                throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data kelas unit lain.');
            }

            return $model;
        }

        throw new NotFoundHttpException('Data kelas yang Anda cari tidak ditemukan.');
    }

    /**
     * Halaman Kelola Anggota Kelas (Rombel)
     */
    public function actionAnggota($id)
    {
        $modelKelas = $this->findModel($id);
        $modelAnggota = new \common\models\KelasSantri();
        $modelAnggota->kelas_id = $modelKelas->id;

        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();

            // 🌟 1. PEMROSESAN MASSAL (BATCH ENROLLMENT VIA CHECKBOX)
            $santriIds = $post['santri_ids'] ?? [];
            if (!empty($santriIds) && is_array($santriIds)) {
                $inserted = 0;
                $failed = 0;
                foreach ($santriIds as $sId) {
                    $santriModel = Santri::findOne((int)$sId);
                    if (!$santriModel) {
                        $failed++;
                        continue;
                    }
                    if ((int)$modelKelas->unit_id !== $pesantrenUnitId && (int)$santriModel->unit_id !== (int)$modelKelas->unit_id) {
                        $failed++;
                        continue;
                    }
                    $ks = new \common\models\KelasSantri();
                    $ks->kelas_id = $modelKelas->id;
                    $ks->santri_id = (int)$sId;
                    $ks->tanggal_masuk = date('Y-m-d');
                    if ($ks->save()) {
                        $inserted++;
                    } else {
                        $failed++;
                    }
                }
                if ($inserted > 0) {
                    Yii::$app->session->setFlash('success', "✅ Berhasil memasukkan {$inserted} santri ke dalam kelas!");
                    return $this->refresh();
                } elseif ($failed > 0) {
                    Yii::$app->session->setFlash('error', "Santri yang dipilih sudah terdaftar di kelas lain atau tidak sesuai dengan unit kelas.");
                }
            }

            // 🌟 2. PEMROSESAN TUNGGAL (VIA DROPDOWN)
            if ($modelAnggota->load($post)) {
                $modelAnggota->kelas_id = $modelKelas->id;
                $santriModel = Santri::findOne((int)$modelAnggota->santri_id);
                if (!$santriModel || ((int)$modelKelas->unit_id !== $pesantrenUnitId && (int)$santriModel->unit_id !== (int)$modelKelas->unit_id)) {
                    Yii::$app->session->setFlash('error', 'Santri yang dipilih tidak berasal dari unit pendidikan kelas ini.');
                } elseif ($modelAnggota->save()) {
                    Yii::$app->session->setFlash('success', '✅ Santri berhasil dimasukkan ke kelas!');
                    return $this->refresh();
                } else {
                    $errs = $modelAnggota->getFirstErrors();
                    Yii::$app->session->setFlash('error', reset($errs) ?: 'Gagal memasukkan santri ke kelas.');
                }
            }
        }

        // Ambil daftar santri yang sudah ada di kelas ini
        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => \common\models\KelasSantri::find()->where(['kelas_id' => $modelKelas->id]),
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('anggota', [
            'modelKelas' => $modelKelas,
            'modelAnggota' => $modelAnggota,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Hapus Santri dari Kelas
     */
    public function actionHapusAnggota($id)
    {
        try {
            $model = \common\models\KelasSantri::findOne($id);
            if ($model) {
                $kelas = $this->findModel($model->kelas_id);
                $kelas_id = $kelas->id;
                $model->delete();
                Yii::$app->session->setFlash('success', '✅ Santri telah dikeluarkan dari kelas.');
                return $this->redirect(['anggota', 'id' => $kelas_id]);
            }
            Yii::$app->session->setFlash('error', '❌ Data santri di rombel ini tidak ditemukan.');
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', '❌ Gagal mengeluarkan santri dari kelas karena kendala sistem.');
        }
        return $this->redirect(['index']);
    }
}