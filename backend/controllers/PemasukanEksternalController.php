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

class PemasukanEksternalController extends Controller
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
            return ['isPusat' => true, 'unitAktif' => null];
        }
        $unitId = $user->getMappedUnitId();
        $pesantrenId = User::resolvePesantrenUnitId();
        $role = $user->getRoleLower();

        if ($unitId === $pesantrenId || strpos($role, 'madin') !== false || strpos($role, 'pondok') !== false) {
            return ['isPusat' => false, 'unitAktif' => 'Madin'];
        }
        if ($unitId > 0) {
            $u = \common\models\UnitPendidikan::findOne($unitId);
            if ($u && !empty($u->nama_unit)) {
                $nama = trim((string)$u->nama_unit);
                $upper = strtoupper($nama);
                if (strpos($upper, 'MADIN') !== false || strpos($upper, 'DINIYAH') !== false || strpos($upper, 'PONDOK') !== false || strpos($upper, 'PESANTREN') !== false) {
                    return ['isPusat' => false, 'unitAktif' => 'Madin'];
                }
                if (preg_match('/\bMTS\b/i', $nama)) {
                    return ['isPusat' => false, 'unitAktif' => 'MTs'];
                }
                if (preg_match('/\bMA\b/i', $nama)) {
                    return ['isPusat' => false, 'unitAktif' => 'MA'];
                }
                return ['isPusat' => false, 'unitAktif' => $nama];
            }
        }
        throw new ForbiddenHttpException('Akses ditolak: Unit Anda tidak terdefinisi.');
    }

    public function actionIndex()
    {
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitAktif = $scope['unitAktif'];

        $startDate = Yii::$app->request->get('start_date', date('Y-m-01'));
        $endDate   = Yii::$app->request->get('end_date', date('Y-m-t'));

        $query = (new \yii\db\Query())
            ->from('pemasukan_eksternal')
            ->where(['between', 'tanggal', $startDate, $endDate])
            ->orderBy(['tanggal' => SORT_DESC, 'id' => SORT_DESC]);

        if (!$isPusat) {
            $query->andWhere(['kategori_unit' => $unitAktif]);
        }

        $totalMasuk = (float)((clone $query)->orderBy(null)->sum('nominal') ?: 0);
        $data = $query->all();

        $dataProvider = new ArrayDataProvider([
            'allModels' => $data,
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalMasuk' => $totalMasuk,
            'isPusat' => $isPusat,
            'unitAktif' => $unitAktif,
        ]);
    }

    public function actionCreate()
    {
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitAktif = $isPusat ? 'Yayasan / Pusat' : $scope['unitAktif'];

        if (Yii::$app->request->isPost) {
            $nominal = (float)str_replace(['Rp', '.', ' ', ','], '', (string)Yii::$app->request->post('nominal', '0'));
            $tanggal = trim((string)Yii::$app->request->post('tanggal', ''));
            $sumber = trim((string)Yii::$app->request->post('sumber', ''));
            $keterangan = trim((string)Yii::$app->request->post('keterangan', ''));
            $kategoriUnit = $isPusat ? trim((string)Yii::$app->request->post('kategori_unit', 'Yayasan / Pusat')) : $unitAktif;

            if ($nominal <= 0) {
                Yii::$app->session->setFlash('error', '❌ Nominal pemasukan harus lebih besar dari Rp 0.');
                return $this->render('create', ['isPusat' => $isPusat, 'unitAktif' => $unitAktif]);
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $sumber === '') {
                Yii::$app->session->setFlash('error', '❌ Sumber pemasukan dan tanggal (YYYY-MM-DD) wajib diisi dengan valid.');
                return $this->render('create', ['isPusat' => $isPusat, 'unitAktif' => $unitAktif]);
            }

            try {
                Yii::$app->db->createCommand()->insert('pemasukan_eksternal', [
                    'kategori_unit' => $kategoriUnit,
                    'sumber' => $sumber,
                    'nominal' => $nominal,
                    'tanggal' => $tanggal,
                    'keterangan' => $keterangan,
                    'created_by' => Yii::$app->user->identity->username,
                ])->execute();

                Yii::$app->session->setFlash('success', '✅ Pemasukan Eksternal berhasil dicatat untuk ' . Html::encode($kategoriUnit) . '!');
                return $this->redirect(['index']);
            } catch (\Throwable $e) {
                Yii::error('Gagal mencatat pemasukan eksternal: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', '❌ Gagal menyimpan data pemasukan eksternal.');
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
        $unitAktif = $scope['unitAktif'];

        try {
            $item = (new \yii\db\Query())->from('pemasukan_eksternal')->where(['id' => (int)$id])->one();
            if (!$item) {
                Yii::$app->session->setFlash('error', '❌ Data pemasukan tidak ditemukan.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }
            if (!$isPusat && ($item['kategori_unit'] ?? '') !== $unitAktif) {
                Yii::$app->session->setFlash('error', '❌ Anda tidak memiliki wewenang menghapus pemasukan unit lain.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }

            Yii::$app->db->createCommand()->delete('pemasukan_eksternal', ['id' => (int)$id])->execute();
            Yii::$app->session->setFlash('success', '✅ Data pemasukan eksternal berhasil dihapus.');
        } catch (\Throwable $e) {
            Yii::error('Gagal menghapus pemasukan eksternal #' . $id . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', '❌ Gagal menghapus data pemasukan. Silakan periksa log sistem.');
        }
        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }
}