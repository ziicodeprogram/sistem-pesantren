<?php

namespace backend\controllers;

use Yii;
use common\models\Kamar;
use backend\models\KamarSearch;
use common\models\Santri;
use common\models\Kelas;
use common\models\User;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\Html;

class KamarController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['delete'],
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->allowsPesantrenFeatures()) {
                                return false;
                            }
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            $pesantrenUnitId = User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId);
                        },
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->allowsPesantrenFeatures()) {
                                return false; // Modul Kamar Asrama tidak aktif untuk paket sekolah
                            }
                            if ($action->id === 'delete') {
                                return false;
                            }

                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            $pesantrenUnitId = User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isPetugasAsrama()
                                || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId);
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'hapus-penghuni' => ['POST'],
                    'assign-santri' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all Kamar models with visual metrics & occupancy tracking.
     */
    public function actionIndex()
    {
        Kamar::ensureSchema();
        $searchModel = new KamarSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        $viewMode = $this->request->get('view', 'grid'); // 'grid' atau 'table'

        // Total metrics
        $allKamars = Kamar::find()->where(['status_aktif' => 1])->all();
        $totalKamar = count($allKamars);
        $totalKapasitas = 0;
        foreach ($allKamars as $km) {
            $totalKapasitas += (int)$km->kapasitas;
        }

        $totalSantriTerisi = (int)Santri::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['not', ['kamar_id' => null]], ['not', ['kamar' => null]]])
            ->andWhere(['!=', 'kamar', ''])
            ->count();

        $totalSantriBelumKamar = (int)Santri::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['kamar_id' => null])
            ->andWhere(['or', ['kamar' => null], ['kamar' => '']])
            ->count();

        $totalKosong = max(0, $totalKapasitas - $totalSantriTerisi);

        // List komplek unik untuk quick filter pills (prioritaskan opsi resmi komplek)
        $dbKompleks = Kamar::find()->select('gedung_komplek')->distinct()->column();
        $listKomplek = array_values(array_unique(array_merge(
            array_keys(Santri::getKomplekOptions()),
            array_filter($dbKompleks)
        )));

        // Preload jumlah penghuni aktif per kamar dalam 1 query GROUP BY (eliminasi N+1 di view index)
        $occupantCounts = [];
        $pageKamars = $dataProvider->getModels();
        $pageKamarIds = array_values(array_filter(array_map(function ($k) { return (int)$k->id; }, $pageKamars)));
        if (!empty($pageKamarIds)) {
            $countRows = (new \yii\db\Query())
                ->select(['kamar_id', 'cnt' => 'COUNT(*)'])
                ->from('santri')
                ->where(['status_aktif' => 1, 'kamar_id' => $pageKamarIds])
                ->groupBy(['kamar_id'])
                ->all();
            foreach ($countRows as $cr) {
                $occupantCounts[(int)$cr['kamar_id']] = (int)$cr['cnt'];
            }
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'viewMode' => $viewMode,
            'totalKamar' => $totalKamar,
            'totalKapasitas' => $totalKapasitas,
            'totalSantriTerisi' => $totalSantriTerisi,
            'totalKosong' => $totalKosong,
            'totalSantriBelumKamar' => $totalSantriBelumKamar,
            'listKomplek' => $listKomplek,
            'occupantCounts' => $occupantCounts,
        ]);
    }

    /**
     * Displays a single Kamar model, including its occupants and quick assignment tool.
     */
    public function actionView($id)
    {
        Kamar::ensureSchema();
        $model = $this->findModel($id);

        // Ambil santri yang saat ini menghuni kamar ini
        $penghuni = $model->getSantris()->all();

        // Ambil santri yang tersedia untuk dimasukkan ke kamar ini (hanya santri Mukim, santri Non-Mukim/Laju tidak tinggal di kamar)
        $queryTersedia = Santri::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']]);

        if (!empty($model->jenis_kelamin)) {
            $queryTersedia->andWhere(['jenis_kelamin' => $model->jenis_kelamin]);
        }

        // Kecualikan yang sudah ada di kamar ini
        $idPenghuniSaatIni = \yii\helpers\ArrayHelper::getColumn($penghuni, 'id');
        if (!empty($idPenghuniSaatIni)) {
            $queryTersedia->andWhere(['not in', 'id', $idPenghuniSaatIni]);
        }

        $santriTersedia = $queryTersedia->orderBy(['nama_lengkap' => SORT_ASC])->all();

        return $this->render('view', [
            'model' => $model,
            'penghuni' => $penghuni,
            'santriTersedia' => $santriTersedia,
        ]);
    }

    /**
     * Memasukkan santri secara massal / cepat ke dalam kamar ini
     */
    public function actionAssignSantri($id)
    {
        Kamar::ensureSchema();
        $model = $this->findModel($id);

        $santriIds = $this->request->post('santri_ids', []);
        if (empty($santriIds) && $this->request->post('santri_id')) {
            $santriIds = [$this->request->post('santri_id')];
        }

        if (empty($santriIds)) {
            Yii::$app->session->setFlash('warning', 'Pilih minimal satu santri untuk dimasukkan ke dalam kamar.');
            return $this->redirect(['view', 'id' => $id]);
        }

        $kapasitas = (int)$model->kapasitas;
        $terisiSekarang = (int)Santri::find()
            ->where(['kamar_id' => $model->id, 'status_aktif' => 1])
            ->count();

        $jumlahDimasukkan = 0;
        $ditolakNonAktif = 0;
        $ditolakGender = 0;
        $ditolakPenuh = 0;

        foreach ((array)$santriIds as $sId) {
            $santri = Santri::findOne((int)$sId);
            if (!$santri || (int)$santri->status_aktif !== 1) {
                $ditolakNonAktif++;
                continue;
            }

            // Validasi jenis kelamin kamar (Putra L / Putri P)
            if (!empty($model->jenis_kelamin) && strtoupper((string)$santri->jenis_kelamin) !== strtoupper((string)$model->jenis_kelamin)) {
                $ditolakGender++;
                continue;
            }

            // Jika sudah di kamar ini, skip penghitungan ulang kapasitas
            $sudahDiKamarIni = ((int)$santri->kamar_id === (int)$model->id);
            if (!$sudahDiKamarIni && $kapasitas > 0 && $terisiSekarang >= $kapasitas) {
                $ditolakPenuh++;
                continue;
            }

            $santri->kamar_id = $model->id;
            $santri->kamar = $model->nama_kamar;
            $santri->komplek = $model->gedung_komplek;
            $santri->status_mukim = 'Mukim';
            if ($santri->save(false)) {
                $jumlahDimasukkan++;
                if (!$sudahDiKamarIni) {
                    $terisiSekarang++;
                }
            }
        }

        $peringatan = [];
        if ($ditolakPenuh > 0) $peringatan[] = "{$ditolakPenuh} ditolak karena kapasitas kamar ({$kapasitas}) sudah penuh";
        if ($ditolakGender > 0) $peringatan[] = "{$ditolakGender} ditolak karena jenis kelamin tidak sesuai kamar";
        if ($ditolakNonAktif > 0) $peringatan[] = "{$ditolakNonAktif} ditolak karena santri tidak aktif";

        if ($jumlahDimasukkan > 0 && empty($peringatan)) {
            Yii::$app->session->setFlash('success', "<b>Alhamdulillah!</b> Berhasil menambahkan <b>{$jumlahDimasukkan} santri</b> ke dalam <b>" . Html::encode($model->nama_kamar) . "</b> (" . Html::encode($model->gedung_komplek) . ").");
        } elseif ($jumlahDimasukkan > 0) {
            Yii::$app->session->setFlash('warning', "Berhasil menambahkan <b>{$jumlahDimasukkan} santri</b>, namun sebagian ditolak: " . implode('; ', $peringatan) . '.');
        } else {
            Yii::$app->session->setFlash('error', 'Gagal menambahkan santri ke kamar: ' . implode('; ', $peringatan ?: ['tidak ada santri valid yang dipilih']) . '.');
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Mengeluarkan santri dari kamar ini
     */
    public function actionHapusPenghuni($id, $santri_id)
    {
        $model = $this->findModel($id);
        $santri = Santri::findOne($santri_id);

        if ($santri && (int)$santri->kamar_id === (int)$model->id) {
            $nama = $santri->nama_lengkap;
            $santri->kamar_id = null;
            $santri->kamar = null;
            $santri->save(false);

            Yii::$app->session->setFlash('success', "Santri <b>" . Html::encode($nama) . "</b> berhasil dikeluarkan dari <b>" . Html::encode($model->nama_kamar) . "</b>.");
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Creates a new Kamar model.
     */
    public function actionCreate()
    {
        Kamar::ensureSchema();
        $model = new Kamar();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                Yii::$app->session->setFlash('success', "Data kamar <b>" . Html::encode($model->nama_kamar) . "</b> (" . Html::encode($model->gedung_komplek) . ") berhasil ditambahkan.");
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
     * Updates an existing Kamar model.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldNamaKamar = $model->nama_kamar;

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            // Sinkronkan nama kamar jika nama berubah
            if ($oldNamaKamar !== $model->nama_kamar) {
                Santri::updateAll(['kamar' => $model->nama_kamar], ['kamar_id' => $model->id]);
            }
            Yii::$app->session->setFlash('success', "Data kamar <b>" . Html::encode($model->nama_kamar) . "</b> berhasil diperbarui.");
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Cetak daftar penghuni kamar untuk pintu / papan asrama
     */
    public function actionCetakDaftar($id)
    {
        $this->layout = false;
        $model = $this->findModel($id);
        $penghuni = $model->getSantris()->all();

        return $this->render('cetak-daftar', [
            'model' => $model,
            'penghuni' => $penghuni,
        ]);
    }

    /**
     * Deletes an existing Kamar model.
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $nama = $model->nama_kamar;

        // Kosongkan santri yang terhubung ke kamar ini
        Santri::updateAll(['kamar_id' => null, 'kamar' => null], ['kamar_id' => $model->id]);

        $model->delete();

        Yii::$app->session->setFlash('success', "Kamar <b>" . Html::encode($nama) . "</b> berhasil dihapus dari sistem.");
        return $this->redirect(['index']);
    }

    /**
     * Finds the Kamar model based on its primary key value.
     */
    protected function findModel($id)
    {
        if (($model = Kamar::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Data kamar yang diminta tidak ditemukan.');
    }
}
