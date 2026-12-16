<?php

namespace backend\controllers;

use Yii;
use common\models\PenjengukanSantri;
use common\models\Santri;
use common\models\User;
use common\components\SecurityHelper;
use backend\models\PenjengukanSantriSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Response;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * PenjengukanSantriController mengelola alur kunjungan / sambangan wali santri di pos keamanan
 */
class PenjengukanSantriController extends Controller
{
    public function beforeAction($action)
    {
        date_default_timezone_set('Asia/Jakarta');
        return parent::beforeAction($action);
    }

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
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->allowsPesantrenFeatures()) {
                                return false; // Modul Penjengukan / Sambangan Asrama tidak aktif untuk paket sekolah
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
                    'check-out' => ['POST'],
                    'simpan-kunjungan' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Daftar Buku Tamu & Riwayat Penjengukan Santri
     */
    public function actionIndex()
    {
        $searchModel = new PenjengukanSantriSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $today = date('Y-m-d');
        $totalHariIni = (int)PenjengukanSantri::find()
            ->where(['>=', 'waktu_masuk', $today . ' 00:00:00'])
            ->andWhere(['<=', 'waktu_masuk', $today . ' 23:59:59'])
            ->count();

        $sedangMenjenguk = (int)PenjengukanSantri::find()
            ->where(['status' => PenjengukanSantri::STATUS_SEDANG_MENJENGUK])
            ->count();

        $selesaiHariIni = (int)PenjengukanSantri::find()
            ->where(['>=', 'waktu_masuk', $today . ' 00:00:00'])
            ->andWhere(['<=', 'waktu_masuk', $today . ' 23:59:59'])
            ->andWhere(['status' => PenjengukanSantri::STATUS_SELESAI])
            ->count();

        $totalPengunjungHariIni = (int)PenjengukanSantri::find()
            ->where(['>=', 'waktu_masuk', $today . ' 00:00:00'])
            ->andWhere(['<=', 'waktu_masuk', $today . ' 23:59:59'])
            ->sum('jumlah_pengunjung');

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalHariIni' => $totalHariIni,
            'sedangMenjenguk' => $sedangMenjenguk,
            'selesaiHariIni' => $selesaiHariIni,
            'totalPengunjungHariIni' => $totalPengunjungHariIni,
        ]);
    }

    /**
     * Scanner Pos Keamanan untuk Check-In & Check-Out Penjengukan Wali Santri
     */
    public function actionScanner()
    {
        $initialBarcode = Yii::$app->request->get('barcode', '');

        // Ambil daftar yang sedang menjenguk saat ini
        $sedangMenjengukList = PenjengukanSantri::find()
            ->with(['santri', 'santri.unit', 'santri.kelas'])
            ->where(['status' => PenjengukanSantri::STATUS_SEDANG_MENJENGUK])
            ->orderBy(['waktu_masuk' => SORT_DESC])
            ->limit(20)
            ->all();

        return $this->render('scanner', [
            'initialBarcode' => $initialBarcode,
            'sedangMenjengukList' => $sedangMenjengukList,
        ]);
    }

    /**
     * AJAX: Cari santri berdasarkan barcode/NIS untuk penjengukan
     */
    public function actionCariSantri()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $barcode = trim((string)Yii::$app->request->post('barcode', ''));
        if (empty($barcode)) {
            $barcode = trim((string)Yii::$app->request->get('barcode', ''));
        }

        if (empty($barcode)) {
            return [
                'success' => false,
                'message' => 'Barcode atau NIS tidak boleh kosong!',
                'status_suara' => 'error'
            ];
        }

        $santri = Santri::find()
            ->where(['barcode' => $barcode])
            ->orWhere(['nis' => $barcode])
            ->orWhere(['nisn' => $barcode])
            ->one();

        if (!$santri) {
            return [
                'success' => false,
                'message' => 'Santri dengan barcode / NIS "' . Html::encode($barcode) . '" tidak ditemukan!',
                'status_suara' => 'error'
            ];
        }

        if ($santri->status_mukim === 'Non-Mukim') {
            return [
                'success' => false,
                'message' => 'Santri ' . Html::encode($santri->nama_lengkap) . ' berstatus Laju (Non-Mukim / Tidak Tinggal di Asrama) sehingga tidak memiliki jadwal penjengukan asrama.',
                'status_suara' => 'warning'
            ];
        }

        // Cek apakah santri sedang dalam kunjungan aktif
        $kunjunganAktif = PenjengukanSantri::find()
            ->where(['santri_id' => $santri->id, 'status' => PenjengukanSantri::STATUS_SEDANG_MENJENGUK])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        $infoKunjunganAktif = null;
        if ($kunjunganAktif) {
            $infoKunjunganAktif = [
                'id' => $kunjunganAktif->id,
                'nomor_kunjungan' => $kunjunganAktif->nomor_kunjungan,
                'nama_penjenguk' => $kunjunganAktif->nama_penjenguk,
                'hubungan' => $kunjunganAktif->hubungan,
                'no_hp' => $kunjunganAktif->no_hp,
                'jumlah_pengunjung' => $kunjunganAktif->jumlah_pengunjung,
                'waktu_masuk' => date('d M Y, H:i', strtotime($kunjunganAktif->waktu_masuk)) . ' WIB',
                'durasi' => $kunjunganAktif->getDurasiKunjungan(),
                'keperluan' => $kunjunganAktif->keperluan,
                'barang_titipan' => $kunjunganAktif->barang_titipan,
            ];
        }

        // Foto santri (normalisasi path /uploads/santri/)
        $fotoUrl = 'https://ui-avatars.com/api/?name=' . urlencode($santri->nama_lengkap) . '&background=087443&color=ffffff&size=256&bold=true';
        if (!empty($santri->foto)) {
            $fotoStr = trim((string)$santri->foto);
            if (preg_match('#^https?://#i', $fotoStr)) {
                $fotoUrl = $fotoStr;
            } elseif (strpos($fotoStr, 'uploads/santri/') !== false) {
                $fotoUrl = Yii::getAlias('@web') . '/' . ltrim($fotoStr, '/');
            } else {
                $fotoUrl = Yii::getAlias('@web') . '/uploads/santri/' . rawurlencode(basename($fotoStr));
            }
        }

        return [
            'success' => true,
            'message' => 'Data santri ditemukan!',
            'status_suara' => 'success',
            'santri' => [
                'id' => $santri->id,
                'nama' => $santri->nama_lengkap,
                'nis' => $santri->nis,
                'barcode' => $santri->barcode ?: $santri->nis,
                'unit' => $santri->unit ? $santri->unit->nama_unit : '-',
                'kelas' => $santri->kelas ? $santri->kelas->nama_kelas : '-',
                'komplek' => $santri->komplek ?: 'Komplek Utama',
                'kamar' => $santri->kamar ?: '-',
                'foto' => $fotoUrl,
                'nama_ayah' => $santri->nama_ayah ?: '',
                'nama_ibu' => $santri->nama_ibu ?: '',
                'no_telepon_wali' => $santri->no_telepon_wali ?: '',
                'alamat' => $santri->alamat_lengkap ?: '',
                'kunjungan_aktif' => $infoKunjunganAktif,
            ]
        ];
    }

    /**
     * AJAX: Simpan data Check-In Penjengukan Baru
     */
    public function actionSimpanKunjungan()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $santriId = Yii::$app->request->post('santri_id');
        $namaPenjenguk = trim((string)Yii::$app->request->post('nama_penjenguk', ''));
        $hubungan = trim((string)Yii::$app->request->post('hubungan', 'Orang Tua'));
        $noHp = trim((string)Yii::$app->request->post('no_hp', ''));
        $jumlah = (int)Yii::$app->request->post('jumlah_pengunjung', 1);
        $keperluan = trim((string)Yii::$app->request->post('keperluan', 'Sambangan / Kunjungan Rutin'));
        $barang = trim((string)Yii::$app->request->post('barang_titipan', ''));
        $catatan = trim((string)Yii::$app->request->post('catatan', ''));

        if (empty($santriId) || empty($namaPenjenguk)) {
            return [
                'success' => false,
                'message' => 'Santri dan Nama Penjenguk wajib diisi!',
                'status_suara' => 'error'
            ];
        }

        $santri = Santri::findOne((int)$santriId);
        if (!$santri || (int)$santri->status_aktif !== 1) {
            return [
                'success' => false,
                'message' => 'Santri tidak ditemukan atau sudah tidak aktif!',
                'status_suara' => 'error'
            ];
        }

        // Cegah duplikasi kunjungan aktif untuk santri yang sama
        $existingAktif = PenjengukanSantri::find()
            ->where(['santri_id' => $santri->id, 'status' => PenjengukanSantri::STATUS_SEDANG_MENJENGUK])
            ->one();
        if ($existingAktif) {
            return [
                'success' => false,
                'message' => "Santri {$santri->nama_lengkap} masih memiliki kunjungan aktif oleh {$existingAktif->nama_penjenguk} (No. {$existingAktif->nomor_kunjungan}). Selesaikan (Check-Out) kunjungan sebelumnya terlebih dahulu.",
                'status_suara' => 'warning'
            ];
        }

        $model = new PenjengukanSantri();
        $model->nomor_kunjungan = PenjengukanSantri::generateNomorKunjungan();
        $model->santri_id = $santri->id;
        $model->nama_penjenguk = $namaPenjenguk;
        $model->hubungan = $hubungan;
        $model->no_hp = $noHp;
        $model->jumlah_pengunjung = max(1, $jumlah);
        $model->keperluan = $keperluan;
        $model->barang_titipan = $barang;
        $model->catatan = $catatan;
        $model->waktu_masuk = date('Y-m-d H:i:s');
        $model->status = PenjengukanSantri::STATUS_SEDANG_MENJENGUK;
        $model->petugas_id = Yii::$app->user->id ?? null;
        $model->nama_petugas = Yii::$app->user->identity->username ?? 'Petugas Keamanan';

        if ($model->save()) {
            return [
                'success' => true,
                'message' => "Alhamdulillah! Penjengukan oleh {$namaPenjenguk} untuk santri {$santri->nama_lengkap} berhasil dicatat (Check-In).",
                'status_suara' => 'success',
                'data' => [
                    'id' => $model->id,
                    'nomor_kunjungan' => $model->nomor_kunjungan,
                    'nama_santri' => $santri->nama_lengkap,
                    'nama_penjenguk' => $model->nama_penjenguk,
                    'waktu_masuk' => date('H:i', strtotime($model->waktu_masuk)) . ' WIB',
                ]
            ];
        }

        return [
            'success' => false,
            'message' => 'Gagal menyimpan data kunjungan: ' . implode(', ', $model->getFirstErrors()),
            'status_suara' => 'error'
        ];
    }

    /**
     * Check-Out / Selesai Kunjungan
     */
    public function actionCheckOut($id = null)
    {
        if ($id === null) {
            $id = Yii::$app->request->post('id');
        }

        $model = PenjengukanSantri::findOne((int)$id);
        if (!$model) {
            if (Yii::$app->request->isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
                return ['success' => false, 'message' => 'Data kunjungan tidak ditemukan!', 'status_suara' => 'error'];
            }
            throw new NotFoundHttpException('Data kunjungan tidak ditemukan.');
        }

        if ($model->status !== PenjengukanSantri::STATUS_SEDANG_MENJENGUK) {
            $msgDup = 'Kunjungan ini sudah berstatus Selesai (telah di-Check-Out sebelumnya).';
            if (Yii::$app->request->isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
                return ['success' => false, 'message' => $msgDup, 'status_suara' => 'warning'];
            }
            Yii::$app->session->setFlash('warning', $msgDup);
            return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
        }

        $model->waktu_keluar = date('Y-m-d H:i:s');
        $model->status = PenjengukanSantri::STATUS_SELESAI;
        $model->updated_at = date('Y-m-d H:i:s');

        if ($model->save(false)) {
            $durasi = $model->getDurasiKunjungan();
            $namaPenjenguk = Html::encode($model->nama_penjenguk);
            $msg = "Wali santri ({$namaPenjenguk}) telah check-out (selesai menjenguk). Total durasi kunjungan: {$durasi}.";

            if (Yii::$app->request->isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
                return [
                    'success' => true,
                    'message' => $msg,
                    'status_suara' => 'success',
                    'durasi' => $durasi,
                ];
            }

            Yii::$app->session->setFlash('success', "✅ {$msg}");
            return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['success' => false, 'message' => 'Gagal memperbarui status check-out.', 'status_suara' => 'error'];
        }

        Yii::$app->session->setFlash('error', '❌ Gagal melakukan check-out.');
        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    /**
     * Detail Kunjungan Santri
     */
    public function actionView($id)
    {
        $model = PenjengukanSantri::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Data kunjungan tidak ditemukan.');
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Hapus Data Kunjungan (Khusus Admin / Superadmin)
     */
    public function actionDelete($id)
    {
        $user = Yii::$app->user->identity;
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $isAllowedAdmin = $user && (
            $user->isSuperAdmin()
            || $user->isPengasuh()
            || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)
            || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId)
        );
        if (!$isAllowedAdmin) {
            throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk menghapus riwayat kunjungan.');
        }

        $model = PenjengukanSantri::findOne($id);
        if ($model) {
            $model->delete();
            Yii::$app->session->setFlash('success', '✅ Data kunjungan berhasil dihapus.');
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    /**
     * Cetak Rekap Kunjungan Tamu / Penjengukan
     */
    public function actionCetak()
    {
        $this->layout = false;
        $rawMulai = trim((string)Yii::$app->request->get('tanggal_mulai', date('Y-m-d')));
        $rawSelesai = trim((string)Yii::$app->request->get('tanggal_selesai', date('Y-m-d')));
        $tanggalMulai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawMulai) ? $rawMulai : date('Y-m-d');
        $tanggalSelesai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawSelesai) ? $rawSelesai : date('Y-m-d');
        if ($tanggalSelesai < $tanggalMulai) {
            $tanggalSelesai = $tanggalMulai;
        }

        $models = PenjengukanSantri::find()
            ->with(['santri', 'santri.unit', 'santri.kelas'])
            ->where(['>=', 'waktu_masuk', $tanggalMulai . ' 00:00:00'])
            ->andWhere(['<=', 'waktu_masuk', $tanggalSelesai . ' 23:59:59'])
            ->orderBy(['waktu_masuk' => SORT_ASC])
            ->all();

        return $this->render('cetak', [
            'models' => $models,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
        ]);
    }
}
