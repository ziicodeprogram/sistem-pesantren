<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use common\models\User;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\data\ArrayDataProvider;

class PenggajianController extends Controller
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
     * Resolves actor finance scope fail-closed (SEC-21, BUG-09).
     * @return array{isPusat: bool, unitFilter: ?string, unitId: ?int}
     */
    private function resolveScope(): array
    {
        $user = Yii::$app->user->identity;
        if (!($user instanceof User)) {
            throw new ForbiddenHttpException('Akses ditolak.');
        }
        if ($user->isPusatFinance()) {
            return ['isPusat' => true, 'unitFilter' => null, 'unitId' => null];
        }

        $unitId = $user->getMappedUnitId();
        $pesantrenId = User::resolvePesantrenUnitId();
        $role = $user->getRoleLower();

        if ($unitId === $pesantrenId || strpos($role, 'madin') !== false || strpos($role, 'pondok') !== false) {
            return ['isPusat' => false, 'unitFilter' => 'Madin', 'unitId' => $pesantrenId];
        }
        if ($unitId > 0) {
            $u = \common\models\UnitPendidikan::findOne($unitId);
            if ($u && !empty($u->nama_unit)) {
                $nama = trim((string)$u->nama_unit);
                $upper = strtoupper($nama);
                if (strpos($upper, 'MADIN') !== false || strpos($upper, 'DINIYAH') !== false || strpos($upper, 'PONDOK') !== false || strpos($upper, 'PESANTREN') !== false) {
                    return ['isPusat' => false, 'unitFilter' => 'Madin', 'unitId' => (int)$u->id];
                }
                if (preg_match('/\bMTS\b/i', $nama)) {
                    return ['isPusat' => false, 'unitFilter' => 'MTs', 'unitId' => (int)$u->id];
                }
                if (preg_match('/\bMA\b/i', $nama)) {
                    return ['isPusat' => false, 'unitFilter' => 'MA', 'unitId' => (int)$u->id];
                }
                return ['isPusat' => false, 'unitFilter' => $nama, 'unitId' => (int)$u->id];
            }
        }
        throw new ForbiddenHttpException('Akses ditolak: Unit penggajian Anda tidak terdefinisi.');
    }

    public function actionIndex()
    {
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitFilter = $scope['unitFilter'];

        $bulanIndo = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $defaultBulan = $bulanIndo[date('m')] . ' ' . date('Y');
        $bulan = Yii::$app->request->get('bulan', $defaultBulan);

        $query = (new \yii\db\Query())
            ->from('penggajian')
            ->where(['bulan_gaji' => $bulan])
            ->orderBy(['id' => SORT_DESC]);

        if (!$isPusat) {
            $query->andWhere(['kategori_unit' => $unitFilter]);
        }

        // Hitung total take home pay sebulan penuh via SQL (bukan hanya halaman aktif)
        $totalBulanIni = (float)((clone $query)->orderBy(null)->sum('total_terima') ?: 0);

        $dataProvider = new ArrayDataProvider([
            'allModels' => $query->all(),
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'bulan' => $bulan,
            'isPusat' => $isPusat,
            'unitFilter' => $unitFilter,
            'totalBulanIni' => $totalBulanIni,
        ]);
    }

    public function actionCreate()
    {
        $scope = $this->resolveScope();
        $isPusat = $scope['isPusat'];
        $unitAktif = $scope['unitFilter'] ?? '';
        $unitIdAdmin = $scope['unitId'];

        $queryGuru = \common\models\Guru::find();
        if (!$isPusat && $unitIdAdmin !== null) {
            $guruTitipanIds = \common\models\GuruUnit::find()
                ->select('guru_id')
                ->where(['unit_id' => $unitIdAdmin])
                ->column();

            $queryGuru->andWhere([
                'or',
                ['unit_id' => $unitIdAdmin],
                ['in', 'id', $guruTitipanIds],
            ]);
        }

        $gurus = $queryGuru->all();
        $guruList = [];
        foreach ($gurus as $g) {
            $nama = isset($g->nama_lengkap) ? $g->nama_lengkap : 'Guru ID ' . $g->id;
            $guruList[$g->id] = $nama;
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            $kategoriUnit = $isPusat ? trim((string)($post['kategori_unit'] ?? '')) : $unitAktif;
            $tanggal = trim((string)($post['tanggal'] ?? ''));
            $bulanGaji = trim((string)($post['bulan_gaji'] ?? ''));
            $guruId = (int)($post['guru_id'] ?? 0);

            // SEC-21: Pastikan guru_id benar-benar termasuk guru di unit petugas
            if ($guruId <= 0 || !array_key_exists($guruId, $guruList)) {
                Yii::$app->session->setFlash('error', '❌ Guru yang dipilih tidak valid atau bukan bagian dari unit Anda.');
                return $this->render('create', ['isPusat' => $isPusat, 'unitAktif' => $unitAktif, 'guruList' => $guruList]);
            }

            if ($kategoriUnit === '' || $bulanGaji === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
                Yii::$app->session->setFlash('error', '❌ Kategori unit, bulan gaji, dan tanggal (YYYY-MM-DD) wajib diisi dengan valid.');
                return $this->render('create', ['isPusat' => $isPusat, 'unitAktif' => $unitAktif, 'guruList' => $guruList]);
            }

            $totalTerima = 0.0;
            $honors = [];
            for ($i = 1; $i <= 5; $i++) {
                $val = (float)str_replace(['Rp', '.', ' ', ','], '', (string)($post["honor_{$i}_nominal"] ?? 0));
                $val = max(0.0, $val);
                $honors[$i] = $val;
                $totalTerima += $val;
            }
            $potongan = max(0.0, (float)str_replace(['Rp', '.', ' ', ','], '', (string)($post['potongan_nominal'] ?? 0)));
            $totalTerima -= $potongan;

            if ($totalTerima <= 0) {
                Yii::$app->session->setFlash('error', '❌ Total gaji yang diterima harus lebih besar dari Rp 0.');
                return $this->render('create', ['isPusat' => $isPusat, 'unitAktif' => $unitAktif, 'guruList' => $guruList]);
            }

            $namaGuru = $guruList[$guruId];
            $db = Yii::$app->db;
            $transaction = $db->beginTransaction();
            try {
                // Advisory lock di dalam transaksi agar no_reff tidak bentrok & slip duplikat (guru_id, bulan_gaji, kategori_unit) tertolak atomik
                if ($db->driverName === 'pgsql') {
                    $db->createCommand(
                        'SELECT pg_advisory_xact_lock(hashtext(:lk))',
                        [':lk' => 'penggajian:' . strtolower($kategoriUnit) . ':' . strtolower($bulanGaji)]
                    )->execute();
                }

                // Cek duplikasi (guru_id, bulan_gaji, kategori_unit)
                $sudahAda = (new \yii\db\Query())
                    ->from('penggajian')
                    ->where(['guru_id' => $guruId, 'kategori_unit' => $kategoriUnit])
                    ->andWhere(['LOWER(TRIM(bulan_gaji))' => mb_strtolower(trim($bulanGaji))])
                    ->exists($db);

                if ($sudahAda) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash(
                        'error',
                        '❌ Slip gaji untuk <b>' . Html::encode($namaGuru) . '</b> pada bulan <b>' . Html::encode($bulanGaji) . '</b> di unit <b>' . Html::encode($kategoriUnit) . '</b> sudah pernah dibuat! Hapus slip lama terlebih dahulu jika ingin merevisi.'
                    );
                    return $this->render('create', ['isPusat' => $isPusat, 'unitAktif' => $unitAktif, 'guruList' => $guruList]);
                }

                $prefixCode = preg_replace('/[^A-Z0-9]/', '', strtoupper($kategoriUnit));
                if ($prefixCode === '') {
                    $prefixCode = 'UNIT';
                }
                $prefix = 'PAY-' . substr($prefixCode, 0, 12) . '-' . date('mY');
                $lastData = (new \yii\db\Query())
                    ->from('penggajian')
                    ->where(['ilike', 'no_reff', $prefix])
                    ->orderBy(['id' => SORT_DESC])
                    ->one($db);
                $urut = $lastData ? ((int)substr((string)$lastData['no_reff'], -3)) + 1 : 1;
                $noReff = $prefix . '-' . str_pad((string)$urut, 3, '0', STR_PAD_LEFT);

                $db->createCommand()->insert('penggajian', [
                    'no_reff' => $noReff,
                    'tanggal' => $tanggal,
                    'bulan_gaji' => $bulanGaji,
                    'kategori_unit' => $kategoriUnit,
                    'guru_id' => $guruId,
                    'nama_guru' => $namaGuru,
                    'jabatan' => trim((string)($post['jabatan'] ?? '')),
                    'honor_1_jenis' => $post['honor_1_jenis'] ?? '', 'honor_1_nominal' => $honors[1],
                    'honor_2_jenis' => $post['honor_2_jenis'] ?? '', 'honor_2_nominal' => $honors[2],
                    'honor_3_jenis' => $post['honor_3_jenis'] ?? '', 'honor_3_nominal' => $honors[3],
                    'honor_4_jenis' => $post['honor_4_jenis'] ?? '', 'honor_4_nominal' => $honors[4],
                    'honor_5_jenis' => $post['honor_5_jenis'] ?? '', 'honor_5_nominal' => $honors[5],
                    'potongan_keterangan' => $post['potongan_keterangan'] ?? '',
                    'potongan_nominal' => $potongan,
                    'total_terima' => $totalTerima,
                    'created_by' => Yii::$app->user->identity->username,
                ])->execute();

                $db->createCommand()->insert('pengeluaran_kas', [
                    'kategori_unit' => $kategoriUnit,
                    'jenis_pengeluaran' => 'Penggajian Guru',
                    'nominal' => $totalTerima,
                    'tanggal' => $tanggal,
                    'keterangan' => "Gaji {$namaGuru} Bln {$bulanGaji} (Reff: {$noReff})",
                    'created_by' => Yii::$app->user->identity->username,
                ])->execute();

                $transaction->commit();
                Yii::$app->session->setFlash('success', "✅ Slip Gaji atas nama " . Html::encode($namaGuru) . " berhasil dibuat & otomatis tercatat di Buku Pengeluaran!");
                return $this->redirect(['index']);
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error('Gagal membuat slip gaji: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', "Gagal menyimpan slip gaji. Silakan periksa input lalu coba lagi.");
            }
        }

        return $this->render('create', [
            'isPusat' => $isPusat,
            'unitAktif' => $unitAktif,
            'guruList' => $guruList,
        ]);
    }

    public function actionCetak($id)
    {
        $scope = $this->resolveScope();
        $data = (new \yii\db\Query())->from('penggajian')->where(['id' => (int)$id])->one();
        if (!$data) {
            throw new NotFoundHttpException('Slip gaji tidak ditemukan.');
        }
        // SEC-21: Unit isolation pada cetak slip gaji
        if (!$scope['isPusat'] && ($data['kategori_unit'] ?? '') !== $scope['unitFilter']) {
            throw new ForbiddenHttpException('Akses ditolak: Anda tidak berhak mencetak slip gaji unit lain.');
        }

        $this->layout = false;
        return $this->render('cetak', ['data' => $data]);
    }

    public function actionDelete($id)
    {
        $scope = $this->resolveScope();
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $slip = (new \yii\db\Query())->from('penggajian')->where(['id' => (int)$id])->one();
            if (!$slip) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', "❌ Data slip gaji tidak ditemukan.");
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }

            // SEC-21: Cegah hapus slip gaji lintas unit
            if (!$scope['isPusat'] && ($slip['kategori_unit'] ?? '') !== $scope['unitFilter']) {
                $transaction->rollBack();
                throw new ForbiddenHttpException('Akses ditolak: Anda tidak berhak menghapus slip gaji unit lain.');
            }

            $noReff = (string)($slip['no_reff'] ?? '');
            $namaGuru = (string)($slip['nama_guru'] ?? 'Guru');

            // BUG-23: Hapus catatan pengeluaran kas berdasarkan referensi exact "(Reff: <no_reff>)"
            if ($noReff !== '') {
                Yii::$app->db->createCommand()
                    ->delete('pengeluaran_kas', [
                        'and',
                        ['jenis_pengeluaran' => 'Penggajian Guru'],
                        ['kategori_unit' => $slip['kategori_unit']],
                        ['like', 'keterangan', '(Reff: ' . $noReff . ')'],
                    ])
                    ->execute();
            }

            Yii::$app->db->createCommand()
                ->delete('penggajian', ['id' => (int)$id])
                ->execute();

            $transaction->commit();
            Yii::$app->session->setFlash('success', "✅ Slip gaji " . Html::encode($namaGuru) . " (" . Html::encode($noReff) . ") berhasil dihapus dan catatan pengeluaran kas telah disinkronkan.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error('Gagal menghapus slip gaji #' . $id . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus slip gaji. Silakan periksa log sistem.");
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }
}