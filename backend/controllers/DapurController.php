<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use common\models\Dapur;
use common\models\Santri;
use common\models\Presensi;
use common\models\SesiAbsensi;
use common\models\User;
use yii\helpers\Html;

/**
 * DapurController - Pengelolaan Dapur Pesantren & Alokasi Jatah Makan Santri
 */
class DapurController extends Controller
{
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
                                return false; // Paket Sekolah Tidak Memiliki Fitur Dapur Asrama Pondok
                            }
                            if ($action->id === 'delete') {
                                return false;
                            }

                            $user = Yii::$app->user->identity;
                            if (!$user) return false;

                            $pesantrenUnitId = User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isDapur()
                                || $user->isPetugasAsrama()
                                || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId);
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'toggle-status' => ['post'],
                    'hapus-santri-dapur' => ['post'],
                    'atur-santri-bulk' => ['post'],
                    'atur-santri-individual' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Halaman Dashboard & Daftar Dapur
     */
    public function actionIndex()
    {
        Dapur::ensureSchema();

        $query = Dapur::find()->orderBy(['status_aktif' => SORT_DESC, 'nama_dapur' => SORT_ASC]);
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $totalDapur = (int)Dapur::find()->count();
        $totalSantriMapped = (int)Santri::find()->where(['status_aktif' => 1])->andWhere(['not', ['dapur_id' => null]])->count();
        $totalSantriBelumMapped = (int)Santri::find()->where(['status_aktif' => 1, 'dapur_id' => null])->count();
        $totalKapasitas = (int)(Dapur::find()->where(['status_aktif' => Dapur::STATUS_AKTIF])->sum('kapasitas_porsi') ?: 0);

        // Hitung santri yang sudah makan hari ini di seluruh dapur
        $today = date('Y-m-d');
        $totalSudahMakanHariIni = 0;
        try {
            $totalSudahMakanHariIni = (int)(new \yii\db\Query())
                ->from(['p' => 'presensi'])
                ->innerJoin(['s' => 'sesi_absensi'], 'p.sesi_id = s.id')
                ->where(['s.kategori' => 'Makan'])
                ->andWhere(['in', 'p.status_kehadiran', ['H', 'Hadir']])
                ->andWhere(['between', 'p.waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
                ->count('DISTINCT p.santri_id');
        } catch (\Throwable $e) {}

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'totalDapur' => $totalDapur,
            'totalSantriMapped' => $totalSantriMapped,
            'totalSantriBelumMapped' => $totalSantriBelumMapped,
            'totalKapasitas' => $totalKapasitas,
            'totalSudahMakanHariIni' => $totalSudahMakanHariIni,
        ]);
    }

    /**
     * Tambah Dapur Baru
     */
    public function actionCreate()
    {
        Dapur::ensureSchema();
        $model = new Dapur();
        $model->status_aktif = Dapur::STATUS_AKTIF;
        $model->kapasitas_porsi = 250;

        // Auto generate kode dapur unik tanpa bentrok saat ada data dihapus
        $nextId = ((int)Dapur::find()->max('id')) + 1;
        $model->kode_dapur = 'DPR-' . sprintf('%02d', $nextId);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', "Dapur '" . Html::encode($model->nama_dapur) . "' berhasil ditambahkan.");
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Edit Dapur
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', "Informasi Dapur '" . Html::encode($model->nama_dapur) . "' berhasil diperbarui.");
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Detail Dapur & Daftar Santri Terdaftar
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        // Data santri yang terdaftar makan di dapur ini
        $santriQuery = Santri::find()
            ->where(['dapur_id' => $model->id, 'status_aktif' => 1])
            ->orderBy(['nama_lengkap' => SORT_ASC]);

        // Filter pencarian santri jika ada
        $q = Yii::$app->request->get('q');
        if (!empty($q)) {
            $santriQuery->andWhere(['or',
                ['like', 'nama_lengkap', $q],
                ['like', 'nis', $q],
                ['like', 'kamar', $q],
                ['like', 'komplek', $q],
            ]);
        }

        $santriProvider = new ActiveDataProvider([
            'query' => $santriQuery,
            'pagination' => [
                'pageSize' => 25,
            ],
        ]);

        $today = date('Y-m-d');
        $sudahMakanHariIni = $model->getSantriSudahMakanHariIni($today);
        $totalSantri = $model->getTotalSantri();
        $belumMakanHariIni = max(0, $totalSantri - $sudahMakanHariIni);

        return $this->render('view', [
            'model' => $model,
            'santriProvider' => $santriProvider,
            'sudahMakanHariIni' => $sudahMakanHariIni,
            'totalSantri' => $totalSantri,
            'belumMakanHariIni' => $belumMakanHariIni,
            'q' => $q,
        ]);
    }

    /**
     * Alokasi Santri ke Dapur (Form Filter & Bulk Assign)
     */
    public function actionAturSantri($id)
    {
        $model = $this->findModel($id);

        // Ambil daftar kamar, komplek, dan kelas unik
        $komplekList = (new \yii\db\Query())
            ->from('santri')
            ->select(['komplek'])
            ->where(['status_aktif' => 1])
            ->andWhere(['not', ['komplek' => null]])
            ->andWhere(['!=', 'komplek', ''])
            ->distinct()
            ->orderBy(['komplek' => SORT_ASC])
            ->column();

        $kamarList = (new \yii\db\Query())
            ->from('santri')
            ->select(['kamar'])
            ->where(['status_aktif' => 1])
            ->andWhere(['not', ['kamar' => null]])
            ->andWhere(['!=', 'kamar', ''])
            ->distinct()
            ->orderBy(['kamar' => SORT_ASC])
            ->column();

        $santriMukimList = Santri::find()
            ->with(['dapur', 'kelas'])
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['status_mukim' => null], ['!=', 'status_mukim', 'Non-Mukim']])
            ->orderBy(['nama_lengkap' => SORT_ASC])
            ->all();

        return $this->render('atur-santri', [
            'model' => $model,
            'komplekList' => array_combine($komplekList, $komplekList),
            'kamarList' => array_combine($kamarList, $kamarList),
            'santriMukimList' => $santriMukimList,
        ]);
    }

    /**
     * Proses Simpan Alokasi Santri Individual (Pilih Langsung / Pindah Dapur)
     */
    public function actionAturSantriIndividual($id)
    {
        $model = $this->findModel($id);
        $santriIds = Yii::$app->request->post('santri_ids', []);

        if (!is_array($santriIds) || empty($santriIds)) {
            Yii::$app->session->setFlash('warning', 'Pilih minimal satu santri untuk dimasukkan ke dapur ini.');
            return $this->redirect(['atur-santri', 'id' => $model->id]);
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $santriIds))));
        if (empty($cleanIds)) {
            Yii::$app->session->setFlash('warning', 'Tidak ada santri valid yang dipilih.');
            return $this->redirect(['atur-santri', 'id' => $model->id]);
        }

        // Hanya izinkan santri AKTIF (status_aktif = 1) dan MUKIM (bukan Non-Mukim / Laju)
        $eligibleSantris = Santri::find()
            ->where(['id' => $cleanIds, 'status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']])
            ->all();

        $kapasitas = (int)$model->kapasitas_porsi;
        $terisiSekarang = $model->getTotalSantri();

        $toAssignIds = [];
        $ditolakLaju = count($cleanIds) - count($eligibleSantris);
        $ditolakPenuh = 0;

        foreach ($eligibleSantris as $st) {
            if ($st->getIsLaju()) {
                $ditolakLaju++;
                continue;
            }
            $sudahDiDapurIni = ((int)$st->dapur_id === (int)$model->id);
            if (!$sudahDiDapurIni && $kapasitas > 0 && $terisiSekarang >= $kapasitas) {
                $ditolakPenuh++;
                continue;
            }
            $toAssignIds[] = (int)$st->id;
            if (!$sudahDiDapurIni) {
                $terisiSekarang++;
            }
        }

        $updated = 0;
        if (!empty($toAssignIds)) {
            $updated = Santri::updateAll(['dapur_id' => $model->id], ['id' => $toAssignIds]);
        }

        $peringatan = [];
        if ($ditolakPenuh > 0) $peringatan[] = "{$ditolakPenuh} ditolak karena kapasitas porsi dapur ({$kapasitas}) sudah penuh";
        if ($ditolakLaju > 0) $peringatan[] = "{$ditolakLaju} ditolak karena santri tidak aktif / berstatus Non-Mukim (Laju)";

        if ($updated > 0 && empty($peringatan)) {
            Yii::$app->session->setFlash('success', "Berhasil! Sebanyak {$updated} santri kini terdaftar makan di " . Html::encode($model->nama_dapur) . ".");
        } elseif ($updated > 0) {
            Yii::$app->session->setFlash('warning', "Berhasil mendaftarkan {$updated} santri ke " . Html::encode($model->nama_dapur) . ", namun sebagian ditolak: " . implode('; ', $peringatan) . '.');
        } else {
            Yii::$app->session->setFlash('error', 'Gagal mendaftarkan santri ke dapur: ' . implode('; ', $peringatan ?: ['tidak ada santri yang memenuhi syarat']) . '.');
        }
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Proses Simpan Alokasi Santri Massal ke Dapur
     */
    public function actionAturSantriBulk($id)
    {
        $model = $this->findModel($id);
        $post = Yii::$app->request->post();

        $tipeAlokasi = $post['tipe_alokasi'] ?? '';
        $nilaiFilter = $post['nilai_filter'] ?? '';
        $gender = $post['filter_gender'] ?? '';

        $query = Santri::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']]);

        if (!empty($gender) && in_array($gender, ['L', 'P'])) {
            $query->andWhere(['jenis_kelamin' => $gender]);
        }

        $kondisiDitemukan = false;

        if ($tipeAlokasi === 'komplek' && !empty($nilaiFilter)) {
            $query->andWhere(['komplek' => $nilaiFilter]);
            $kondisiDitemukan = true;
        } elseif ($tipeAlokasi === 'kamar' && !empty($nilaiFilter)) {
            $query->andWhere(['kamar' => $nilaiFilter]);
            $kondisiDitemukan = true;
        } elseif ($tipeAlokasi === 'belum_ada_dapur') {
            $query->andWhere(['dapur_id' => null]);
            $kondisiDitemukan = true;
        } elseif ($tipeAlokasi === 'semua_mukim') {
            $query->andWhere(['or', ['status_mukim' => 'Mukim'], ['like', 'status_mukim', 'mukim']]);
            $kondisiDitemukan = true;
        }

        if (!$kondisiDitemukan) {
            Yii::$app->session->setFlash('warning', 'Pilih kriteria alokasi santri terlebih dahulu.');
            return $this->redirect(['atur-santri', 'id' => $model->id]);
        }

        $santriIds = $query->select('id')->column();
        $totalAlokasi = count($santriIds);

        if ($totalAlokasi > 0) {
            Santri::updateAll(['dapur_id' => $model->id], ['id' => $santriIds]);
            Yii::$app->session->setFlash('success', "Alhamdulillah! Sebanyak {$totalAlokasi} santri berhasil dialokasikan makan ke " . Html::encode($model->nama_dapur) . ".");
        } else {
            Yii::$app->session->setFlash('info', 'Tidak ada data santri yang memenuhi kriteria yang dipilih.');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Lepas Santri dari Dapur Ini
     */
    public function actionHapusSantriDapur($id, $santri_id)
    {
        $model = $this->findModel($id);
        $santri = Santri::findOne($santri_id);

        if ($santri && $santri->dapur_id == $model->id) {
            $santri->dapur_id = null;
            $santri->save(false);
            Yii::$app->session->setFlash('info', "Santri " . Html::encode($santri->nama_lengkap) . " telah dilepas dari " . Html::encode($model->nama_dapur) . ".");
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Toggle Aktif / Nonaktif Dapur
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $model->status_aktif = ($model->status_aktif == Dapur::STATUS_AKTIF) ? Dapur::STATUS_NONAKTIF : Dapur::STATUS_AKTIF;
        $model->save(false);

        $statusText = ($model->status_aktif == Dapur::STATUS_AKTIF) ? 'diaktifkan' : 'dinonaktifkan';
        Yii::$app->session->setFlash('success', "Dapur '" . Html::encode($model->nama_dapur) . "' berhasil {$statusText}.");

        return $this->redirect(['index']);
    }

    /**
     * Hapus Dapur
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        // Cek apakah ada santri yang terhubung
        $santriCount = (int)$model->getSantris()->count();
        if ($santriCount > 0) {
            // Lepas relasi santri terlebih dahulu
            Santri::updateAll(['dapur_id' => null], ['dapur_id' => $model->id]);
        }

        // Lepas relasi sesi_absensi jika ada
        SesiAbsensi::updateAll(['dapur_id' => null], ['dapur_id' => $model->id]);

        $nama = $model->nama_dapur;
        $model->delete();

        Yii::$app->session->setFlash('success', "Dapur '" . Html::encode($nama) . "' berhasil dihapus dari sistem.");
        return $this->redirect(['index']);
    }

    /**
     * Monitoring Presensi & Kehadiran Makan Santri di Dapur Ini Hari Ini
     */
    public function actionPresensiMakan($id)
    {
        $model = $this->findModel($id);
        $today = date('Y-m-d');

        // Sesi makan hari ini
        $sesiMakanList = SesiAbsensi::find()
            ->where(['kategori' => 'Makan', 'status_aktif' => 1])
            ->andWhere(['or', ['dapur_id' => $model->id], ['dapur_id' => null]])
            ->orderBy(['waktu_mulai' => SORT_ASC])
            ->all();

        // Riwayat scan presensi makan hari ini di dapur ini
        $riwayatScan = (new \yii\db\Query())
            ->select(['p.id', 'p.santri_id', 'p.waktu_scan', 'p.status_kehadiran', 's.nama_lengkap', 's.nis', 's.kamar', 's.komplek', 'sa.nama_sesi'])
            ->from(['p' => 'presensi'])
            ->innerJoin(['s' => 'santri'], 'p.santri_id = s.id')
            ->innerJoin(['sa' => 'sesi_absensi'], 'p.sesi_id = sa.id')
            ->where(['sa.kategori' => 'Makan'])
            ->andWhere(['sa.dapur_id' => $model->id])
            ->andWhere(['in', 'p.status_kehadiran', ['H', 'Hadir']])
            ->andWhere(['between', 'p.waktu_scan', $today . ' 00:00:00', $today . ' 23:59:59'])
            ->andWhere(['s.dapur_id' => $model->id])
            ->orderBy(['p.waktu_scan' => SORT_DESC])
            ->all();

        return $this->render('presensi-makan', [
            'model' => $model,
            'today' => $today,
            'sesiMakanList' => $sesiMakanList,
            'riwayatScan' => $riwayatScan,
        ]);
    }

    /**
     * Cari model Dapur berdasarkan primary key
     */
    protected function findModel($id)
    {
        if (($model = Dapur::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('Data Dapur yang diminta tidak ditemukan.');
    }
}
