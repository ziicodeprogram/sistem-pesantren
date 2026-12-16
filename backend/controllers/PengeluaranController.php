<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use common\models\User;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ArrayDataProvider;

class PengeluaranController extends Controller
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
                            return ($user instanceof User) && ($user->isSuperAdmin() || $user->isUnitAdmin() || $user->isBendahara());
                        }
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
     * Resolves actor finance unit fail-closed (SEC-21, BUG-09).
     */
    private function resolveScope(): array
    {
        $user = Yii::$app->user->identity;
        if (!($user instanceof User)) {
            throw new ForbiddenHttpException('Akses ditolak.');
        }
        if ($user->isPusatFinance()) {
            return ['isPusat' => true, 'unitFilter' => null];
        }
        $unitId = $user->getMappedUnitId();
        $pesantrenId = User::resolvePesantrenUnitId();
        $role = $user->getRoleLower();

        if ($unitId === $pesantrenId || strpos($role, 'madin') !== false || strpos($role, 'pondok') !== false) {
            return ['isPusat' => false, 'unitFilter' => 'Madin'];
        }
        if ($unitId > 0) {
            $u = \common\models\UnitPendidikan::findOne($unitId);
            if ($u && !empty($u->nama_unit)) {
                $nama = trim((string)$u->nama_unit);
                $upper = strtoupper($nama);
                if (strpos($upper, 'MADIN') !== false || strpos($upper, 'DINIYAH') !== false || strpos($upper, 'PONDOK') !== false || strpos($upper, 'PESANTREN') !== false) {
                    return ['isPusat' => false, 'unitFilter' => 'Madin'];
                }
                if (preg_match('/\bMTS\b/i', $nama)) {
                    return ['isPusat' => false, 'unitFilter' => 'MTs'];
                }
                if (preg_match('/\bMA\b/i', $nama)) {
                    return ['isPusat' => false, 'unitFilter' => 'MA'];
                }
                return ['isPusat' => false, 'unitFilter' => $nama];
            }
        }
        throw new ForbiddenHttpException('Akses ditolak: Unit Anda tidak terdefinisi.');
    }

    public function actionIndex()
    {
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitFilter = $scope['unitFilter'];

        $startDate = Yii::$app->request->get('start_date', date('Y-m-01'));
        $endDate   = Yii::$app->request->get('end_date', date('Y-m-t'));

        $query = (new \yii\db\Query())
            ->from('pengeluaran_kas')
            ->where(['between', 'tanggal', $startDate, $endDate])
            ->orderBy(['tanggal' => SORT_DESC, 'id' => SORT_DESC]);

        if (!$isPusat) {
            $query->andWhere(['kategori_unit' => $unitFilter]);
        }

        $data = $query->all();

        $totalPengeluaran = 0;
        $totalGajiGuru = 0;

        foreach ($data as $row) {
            $totalPengeluaran += $row['nominal'];
            $jenis = strtolower((string)($row['jenis_pengeluaran'] ?? ''));
            if (strpos($jenis, 'gaji') !== false || strpos($jenis, 'tunjangan') !== false) {
                $totalGajiGuru += $row['nominal'];
            }
        }

        $dataProvider = new ArrayDataProvider([
            'allModels' => $data,
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalPengeluaran' => $totalPengeluaran,
            'totalGajiGuru' => $totalGajiGuru,
            'isPusat' => $isPusat,
            'unitFilter' => $unitFilter,
        ]);
    }

    public function actionCreate()
    {
        $request = Yii::$app->request;
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitAktif = $scope['unitFilter'] ?? '';

        if ($request->isPost) {
            $kategoriUnit = $isPusat ? trim((string)$request->post('kategori_unit', '')) : $unitAktif;
            $jenisPengeluaran = trim((string)$request->post('jenis_pengeluaran', ''));
            $nominal = (float)str_replace(['Rp', '.', ' ', ','], '', (string)$request->post('nominal', '0'));
            $tanggal = trim((string)$request->post('tanggal', ''));
            $keterangan = trim((string)$request->post('keterangan', ''));

            if ($nominal <= 0) {
                Yii::$app->session->setFlash('error', '❌ Nominal pengeluaran harus lebih besar dari Rp 0.');
                return $this->render('create', ['isPusat' => $isPusat, 'unitAktif' => $unitAktif]);
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $jenisPengeluaran === '' || $kategoriUnit === '') {
                Yii::$app->session->setFlash('error', '❌ Jenis pengeluaran, unit, dan tanggal (YYYY-MM-DD) wajib diisi dengan valid.');
                return $this->render('create', ['isPusat' => $isPusat, 'unitAktif' => $unitAktif]);
            }

            try {
                Yii::$app->db->createCommand()->insert('pengeluaran_kas', [
                    'kategori_unit' => $kategoriUnit,
                    'jenis_pengeluaran' => $jenisPengeluaran,
                    'nominal' => $nominal,
                    'tanggal' => $tanggal,
                    'keterangan' => $keterangan,
                    'created_by' => Yii::$app->user->identity->username,
                ])->execute();

                Yii::$app->session->setFlash('success', '✅ Berhasil mencatat pengeluaran: ' . Html::encode($jenisPengeluaran));
                return $this->redirect(['index']);
            } catch (\Throwable $e) {
                Yii::error('Gagal mencatat pengeluaran kas: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Gagal menyimpan data pengeluaran kas.');
            }
        }

        return $this->render('create', [
            'isPusat' => $isPusat,
            'unitAktif' => $unitAktif,
        ]);
    }

    public function actionDelete($id)
    {
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitAktif = $scope['unitFilter'];

        try {
            $item = (new \yii\db\Query())->from('pengeluaran_kas')->where(['id' => (int)$id])->one();
            if (!$item) {
                Yii::$app->session->setFlash('error', '❌ Data pengeluaran kas tidak ditemukan.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }
            if (!$isPusat && ($item['kategori_unit'] ?? '') !== $unitAktif) {
                Yii::$app->session->setFlash('error', '❌ Anda tidak memiliki wewenang menghapus pengeluaran unit lain.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }

            // Cegah penghapusan langsung catatan Penggajian Guru agar tabel penggajian & pengeluaran_kas tetap sinkron
            if (
                strcasecmp(trim((string)($item['jenis_pengeluaran'] ?? '')), 'Penggajian Guru') === 0
                || stripos((string)($item['keterangan'] ?? ''), '(Reff: PAY-') !== false
            ) {
                Yii::$app->session->setFlash('warning', '⚠️ Catatan pengeluaran "Penggajian Guru" terhubung dengan Data Slip Gaji. Silakan hapus melalui menu <b>Slip Gaji / Penggajian</b> agar kedua tabel tetap sinkron.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }

            Yii::$app->db->createCommand()->delete('pengeluaran_kas', ['id' => (int)$id])->execute();
            Yii::$app->session->setFlash('success', '✅ Data pengeluaran kas berhasil dihapus.');
        } catch (\Throwable $e) {
            Yii::error('Gagal menghapus pengeluaran kas #' . $id . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', '❌ Gagal menghapus data pengeluaran. Silakan periksa log sistem.');
        }
        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }
}