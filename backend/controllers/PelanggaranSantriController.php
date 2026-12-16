<?php

namespace backend\controllers;

use Yii;
use common\models\PelanggaranSantri;
use common\models\Santri;
use common\models\User;
use common\components\SecurityHelper;
use backend\models\PelanggaranSantriSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Response;
use yii\helpers\Html;

/**
 * PelanggaranSantriController implements CRUD actions for PelanggaranSantri model.
 */
class PelanggaranSantriController extends Controller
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
                            if ($action->id === 'delete') {
                                return false;
                            }
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            $pesantrenUnitId = User::resolvePesantrenUnitId();

                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isKeamanan()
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
                    'selesaikan' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Daftar Pelanggaran Santri
     */
    public function actionIndex()
    {
        $searchModel = new PelanggaranSantriSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        $today = date('Y-m-d');
        $weekAgo = date('Y-m-d', strtotime('-7 days'));

        $stats = [
            'total' => PelanggaranSantri::find()->count(),
            'dalam_proses' => PelanggaranSantri::find()->where(['status_penyelesaian' => PelanggaranSantri::STATUS_DALAM_PROSES])->count(),
            'selesai' => PelanggaranSantri::find()->where(['status_penyelesaian' => PelanggaranSantri::STATUS_SELESAI])->count(),
            'berat' => PelanggaranSantri::find()->where(['tingkat_pelanggaran' => PelanggaranSantri::TINGKAT_BERAT])->count(),
            'pekan_ini' => PelanggaranSantri::find()->where(['>=', 'tanggal_pelanggaran', $weekAgo])->count(),
            'hari_ini' => PelanggaranSantri::find()->where(['tanggal_pelanggaran' => $today])->count(),
        ];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'stats' => $stats,
        ]);
    }

    /**
     * Detail Pelanggaran
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Catat Pelanggaran Santri Baru
     */
    public function actionCreate($santri_id = null, $kategori = null, $judul = null)
    {
        $model = new PelanggaranSantri();
        $model->tanggal_pelanggaran = date('Y-m-d');
        $model->waktu_pelanggaran = date('H:i');
        $model->tingkat_pelanggaran = PelanggaranSantri::TINGKAT_RINGAN;
        $model->status_penyelesaian = PelanggaranSantri::STATUS_DALAM_PROSES;
        $model->poin = 5;

        if ($santri_id) {
            $santri = Santri::findOne($santri_id);
            if ($santri) {
                $model->santri_id = $santri->id;
                $model->komplek = $santri->komplek;
                $model->kamar = $santri->kamar;
            }
        }

        if ($kategori) {
            $model->kategori_pelanggaran = $kategori;
        }

        if ($judul) {
            $model->judul_pelanggaran = $judul;
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                if ($model->santri) {
                    if (empty($model->komplek)) $model->komplek = $model->santri->komplek;
                    if (empty($model->kamar)) $model->kamar = $model->santri->kamar;
                }

                if ($model->save()) {
                    $namaSantri = Html::encode($model->santri ? $model->santri->nama_lengkap : 'Santri');
                    $nomorReg = Html::encode($model->nomor_pelanggaran);
                    Yii::$app->session->setFlash('success', "✅ Pelanggaran santri <b>{$namaSantri}</b> berhasil dicatat dengan No. Register: <b>{$nomorReg}</b>.");
                    return $this->redirect(['view', 'id' => $model->id]);
                } else {
                    Yii::$app->session->setFlash('error', 'Gagal mencatat pelanggaran. Periksa kembali isian formulir.');
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Ubah Catatan Pelanggaran
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Catatan pelanggaran santri berhasil diperbarui.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Hapus Catatan Pelanggaran
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();
        Yii::$app->session->setFlash('success', 'Catatan pelanggaran santri berhasil dihapus.');
        return $this->redirect(['index']);
    }

    /**
     * Tandai Takzir Selesai Dijalani
     */
    public function actionSelesaikan($id)
    {
        $model = $this->findModel($id);
        $model->status_penyelesaian = PelanggaranSantri::STATUS_SELESAI;
        if ($model->save(false)) {
            $namaSantri = Html::encode($model->santri ? $model->santri->nama_lengkap : 'Santri');
            Yii::$app->session->setFlash('success', "🎉 Alhamdulillah, sanksi/takzir untuk <b>{$namaSantri}</b> telah diselesaikan.");
        } else {
            Yii::$app->session->setFlash('error', 'Gagal memperbarui status penyelesaian.');
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['view', 'id' => $model->id]));
    }

    /**
     * Cetak Berita Acara / Surat Takzir
     */
    public function actionCetak($id)
    {
        $this->layout = false;
        $model = $this->findModel($id);

        return $this->render('cetak', [
            'model' => $model,
        ]);
    }

    /**
     * AJAX endpoint pencarian santri / siswa untuk form pelanggaran tata tertib
     */
    public function actionCariSantri($q = '', $unit_id = null, $komplek = null, $jenis_kelamin = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $query = Santri::find()->where(['status_aktif' => 1]);

        $q = trim((string)$q);
        if (!empty($q)) {
            $query->andWhere([
                'or',
                ['ilike', 'nama_lengkap', $q],
                ['ilike', 'nis', $q],
                ['ilike', 'barcode', $q],
                ['ilike', 'komplek', $q],
                ['ilike', 'kamar', $q],
            ]);
        }

        if (!empty($unit_id)) {
            $query->andWhere(['unit_id' => $unit_id]);
        }

        if (!empty($komplek)) {
            $query->andWhere(['ilike', 'komplek', $komplek]);
        }

        if (!empty($jenis_kelamin)) {
            $query->andWhere(['jenis_kelamin' => $jenis_kelamin]);
        }

        $santris = $query->orderBy(['nama_lengkap' => SORT_ASC])->limit(20)->all();

        $results = [];
        foreach ($santris as $s) {
            $fotoUrl = !empty($s->foto) 
                ? Yii::getAlias('@web/uploads/santri/') . $s->foto 
                : null;

            $results[] = [
                'id' => $s->id,
                'nama_lengkap' => $s->nama_lengkap,
                'nis' => $s->nis,
                'status_mukim' => $s->status_mukim,
                'komplek' => $s->komplek ?: '-',
                'kamar' => $s->kamar ?: '-',
                'unit_id' => $s->unit_id,
                'unit_nama' => $s->unit ? $s->unit->nama_unit : '-',
                'kelas_id' => $s->kelas_id,
                'kelas_nama' => $s->kelas ? $s->kelas->nama_kelas : '-',
                'foto_url' => $fotoUrl,
                'nama_wali' => $s->nama_ayah ?: ($s->nama_ibu ?: 'Wali Santri'),
                'no_telp_wali' => $s->no_telepon_wali ?: ($s->ibu_no_telepon ?: ''),
            ];
        }

        return [
            'success' => true,
            'count' => count($results),
            'data' => $results,
        ];
    }

    /**
     * Finds model
     */
    protected function findModel($id)
    {
        if (($model = PelanggaranSantri::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Data pelanggaran santri yang dicari tidak ditemukan.');
    }
}
