<?php

namespace backend\controllers;

use common\components\SecurityHelper;
use common\models\RiwayatUangSaku;
use common\models\RiwayatUangSakuSearch;
use common\models\Santri;
use common\models\User;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use Yii;

/**
 * RiwayatUangSakuController implements the CRUD actions for RiwayatUangSaku model.
 */
class RiwayatUangSakuController extends Controller
{
    /**
     * Verifikasi PIN santri secara ketat berbasis bcrypt melalui Santri::verifyPin() (MED-02).
     */
    private function verifySantriPin(Santri $santri, string $pinInput): bool
    {
        return $santri->verifyPin($pinInput);
    }

    public function behaviors()
    {
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    // 🛡️ RULE 1: KASIR & PENGELOLA PESANTREN/YAYASAN
                    [
                        'actions' => ['create', 'dashboard'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!($user instanceof User)) return false;

                            $tenantManager = Yii::$app->tenantManager ?? null;
                            if ($tenantManager && !$tenantManager->hasFeature('kantin')) {
                                return false;
                            }

                            if ($user->isKasir() || $user->isSuperAdmin() || $user->isPengasuh() || $user->isBendaharaPusat()) {
                                return true;
                            }

                            $role = $user->getRoleLower();
                            $pesantrenId = User::resolvePesantrenUnitId();
                            $allowedPesantren = [
                                'bendahara_3', 'admin_3',
                                'bendahara_' . $pesantrenId, 'admin_' . $pesantrenId,
                                'bendahara_pondok', 'admin_pondok',
                                'bendahara_madin', 'admin_madin',
                            ];
                            return in_array($role, $allowedPesantren, true);
                        }
                    ],

                    // 🛡️ RULE 2: HALAMAN PENGELOLAAN UANG (Index, Top-Up, Cari Santri, View, Update, Delete)
                    [
                        'actions' => ['index', 'view', 'update', 'delete', 'top-up', 'cari-santri'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!($user instanceof User)) return false;

                            $tenantManager = Yii::$app->tenantManager ?? null;
                            if ($tenantManager && !$tenantManager->hasFeature('kantin') && !$tenantManager->hasFeature('bank_mini')) {
                                return false;
                            }

                            if ($user->isSuperAdmin() || $user->isPengasuh() || $user->isBendaharaPusat()) {
                                return true;
                            }

                            $role = $user->getRoleLower();
                            $pesantrenId = User::resolvePesantrenUnitId();
                            $allowedPesantren = [
                                'bendahara_3', 'admin_3',
                                'bendahara_' . $pesantrenId, 'admin_' . $pesantrenId,
                                'bendahara_pondok', 'admin_pondok',
                                'bendahara_madin', 'admin_madin',
                            ];
                            return in_array($role, $allowedPesantren, true);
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
     * Lists all RiwayatUangSaku models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new RiwayatUangSakuSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);
        $dataProvider->sort->defaultOrder = ['id' => SORT_DESC];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single RiwayatUangSaku model.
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

    public function actionDashboard()
    {
        $tenantManager = Yii::$app->tenantManager ?? null;
        if ($tenantManager && !$tenantManager->hasFeature('kantin')) {
            throw new \yii\web\ForbiddenHttpException('Fitur Dashboard & Laporan Kantin tidak aktif pada paket langganan Anda.');
        }

        $user = Yii::$app->user->identity;
        if ($user) {
            $role = strtolower(trim((string)$user->role));
            if (in_array($role, ['admin_1', 'admin_2', 'bendahara_1', 'bendahara_2', 'guru'], true)) {
                throw new \yii\web\ForbiddenHttpException('Akses Ditolak: Anda berstatus Administrator / Bendahara Sekolah Formal dan tidak memiliki izin mengakses Laporan Kantin.');
            }
        }

        return $this->render('dashboard');
    }

    /**
     * Creates a new RiwayatUangSaku model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $tenantManager = Yii::$app->tenantManager ?? null;
        if ($tenantManager && !$tenantManager->hasFeature('kantin')) {
            throw new \yii\web\ForbiddenHttpException('Fitur Mesin Kasir Kantin tidak aktif pada paket langganan Anda.');
        }
        $model = new \common\models\RiwayatUangSaku();

        if (Yii::$app->request->isPost) {
            $barcode = trim((string)Yii::$app->request->post('barcode', ''));
            $rawNominal = (string)Yii::$app->request->post('nominal', '0');
            $nominal = (int)str_replace(['Rp', '.', ' ', ','], '', $rawNominal);
            $pin = (string)Yii::$app->request->post('pin', '');

            $santri = Santri::find()->where(['barcode' => $barcode, 'status_aktif' => 1])->one();

            if (!$santri) {
                Yii::$app->session->setFlash('error', '❌ KARTU TIDAK DIKENALI atau santri tidak aktif!');
                return $this->redirect(['create']);
            }

            if ($nominal < 0) {
                Yii::$app->session->setFlash('error', '❌ Nominal belanja tidak valid (tidak boleh negatif).');
                return $this->redirect(['create']);
            }

            // =========================================================
            // 🌟 SKENARIO A: NOMINAL 0 = FITUR CEK SALDO
            // =========================================================
            if ($nominal === 0) {
                $limitHarian = (int)($santri->limit_harian_uang_saku ?? 0);
                $sisaLimit = $santri->getSisaLimitHariIni();
                $infoLimit = ($limitHarian > 0) ? ' | Batas Harian: Rp ' . number_format($limitHarian, 0, ',', '.') . ' (Sisa Kuota: Rp ' . number_format($sisaLimit, 0, ',', '.') . ')' : '';
                Yii::$app->session->setFlash('info', 'ℹ️ <b>CEK SALDO:</b> Uang saku <b>' . Html::encode($santri->nama_lengkap) . '</b> tersisa <b>Rp ' . number_format($santri->saldo_uang_saku, 0, ',', '.') . '</b>' . $infoLimit);
                return $this->redirect(['create']);
            }

            // =========================================================
            // 🌟 SKENARIO B: PRE-CHECK SALDO & LIMIT HARIAN
            // =========================================================
            if ($santri->saldo_uang_saku < $nominal) {
                Yii::$app->session->setFlash('warning', '⚠️ SALDO TIDAK CUKUP! Sisa saldo Rp ' . number_format($santri->saldo_uang_saku, 0, ',', '.'));
                return $this->redirect(['create']);
            }

            $cekLimit = $santri->cekBisaTransaksiUangSaku($nominal);
            if (!$cekLimit['allowed']) {
                Yii::$app->session->setFlash('error', $cekLimit['message']);
                return $this->redirect(['create']);
            }

            // =========================================================
            // 🌟 SKENARIO C: MINTA PIN (LEMPAR KE HALAMAN CHECKOUT)
            // =========================================================
            if ($pin === '') {
                $txToken = Yii::$app->security->generateRandomString(32);
                Yii::$app->session->set('_tx_token_checkout', $txToken);
                return $this->render('checkout', [
                    'santri' => $santri,
                    'nominal' => $nominal,
                    'txToken' => $txToken,
                ]);
            }

            // =========================================================
            // 🌟 VALIDASI NONCE IDEMPOTENSI (ANTI DOUBLE-CLICK / DOUBLE-CHARGE)
            // =========================================================
            $postedToken = (string)Yii::$app->request->post('_tx_token', '');
            $expectedToken = (string)Yii::$app->session->get('_tx_token_checkout', '');
            Yii::$app->session->remove('_tx_token_checkout');
            if ($expectedToken === '' || $postedToken === '' || !hash_equals($expectedToken, $postedToken)) {
                Yii::$app->session->setFlash('warning', '⚠️ Sesi konfirmasi transaksi sudah diproses atau kadaluarsa. Silakan ulangi scan kartu untuk mencegah pemotongan ganda.');
                return $this->redirect(['create']);
            }

            // =========================================================
            // 🌟 SKENARIO D: VERIFIKASI PIN DENGAN RATE LIMIT (SEC-36)
            // =========================================================
            $pinBucket = 'pin:' . $santri->id;
            if (!SecurityHelper::checkRateLimit($pinBucket, 5, 300)) {
                Yii::$app->session->setFlash('error', '🛑 Terlalu banyak percobaan PIN salah. Silakan tunggu 5 menit.');
                return $this->redirect(['create']);
            }

            if (!$this->verifySantriPin($santri, $pin)) {
                Yii::$app->session->setFlash('error', '❌ PIN SALAH atau belum diatur! Transaksi dibatalkan otomatis demi keamanan.');
                return $this->redirect(['create']);
            }
            SecurityHelper::clearRateLimit($pinBucket);

            // =========================================================
            // 🌟 SKENARIO E: POTONG SALDO ATOMIK DENGAN ROW LOCK (SEC-15)
            // =========================================================
            $db = Yii::$app->db;
            $transaction = $db->beginTransaction();
            try {
                $locked = $db->createCommand(
                    'SELECT id, saldo_uang_saku, limit_harian_uang_saku FROM santri WHERE id = :id FOR UPDATE',
                    [':id' => $santri->id]
                )->queryOne();

                if (!$locked) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', '❌ Data santri tidak ditemukan.');
                    return $this->redirect(['create']);
                }

                $currentSaldo = (int)$locked['saldo_uang_saku'];
                $limitHarian = (int)($locked['limit_harian_uang_saku'] ?? 0);

                $todayStart = date('Y-m-d 00:00:00');
                $tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));
                $terpakaiHariIni = (int)$db->createCommand(
                    "SELECT COALESCE(SUM(nominal), 0) FROM riwayat_uang_saku WHERE santri_id = :sid AND jenis_transaksi = 'Keluar' AND created_at >= :s AND created_at < :e",
                    [':sid' => $santri->id, ':s' => $todayStart, ':e' => $tomorrowStart]
                )->queryScalar();

                if ($limitHarian > 0 && ($terpakaiHariIni + $nominal) > $limitHarian) {
                    $transaction->rollBack();
                    $sisaKuota = max(0, $limitHarian - $terpakaiHariIni);
                    Yii::$app->session->setFlash('error', '🛑 <b>TRANSAKSI DITOLAK!</b> Melebihi batas harian uang saku (Sisa kuota hari ini: Rp ' . number_format($sisaKuota, 0, ',', '.') . ').');
                    return $this->redirect(['create']);
                }

                if ($currentSaldo < $nominal) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('warning', '⚠️ SALDO TIDAK CUKUP! Sisa saldo Rp ' . number_format($currentSaldo, 0, ',', '.'));
                    return $this->redirect(['create']);
                }

                $newSaldo = $currentSaldo - $nominal;
                $db->createCommand()->update('santri', ['saldo_uang_saku' => $newSaldo], ['id' => $santri->id])->execute();

                // Deteksi Otomatis Unit Kantin Dari Database
                $userLogin = Yii::$app->user->identity->username ?? 'admin';
                $kantinModel = \common\models\Kantin::find()->where(['user_id' => Yii::$app->user->id])->one();
                if ($kantinModel) {
                    $namaKantin = 'Jajan di ' . $kantinModel->nama_kantin;
                } elseif (preg_match('/kantin[_\s]?([0-9]+)/i', $userLogin, $matches)) {
                    $namaKantin = 'Jajan di Kantin ' . $matches[1];
                } else {
                    $namaKantin = 'Jajan Kantin (' . $userLogin . ')';
                }

                $model->santri_id = $santri->id;
                $model->jenis_transaksi = 'Keluar';
                $model->nominal = $nominal;
                $model->keterangan = mb_substr($namaKantin, 0, 255);
                $model->created_at = date('Y-m-d H:i:s');
                $model->kantin_id = $kantinModel ? (int)$kantinModel->id : null;
                if (!$model->save()) {
                    throw new \RuntimeException('Gagal mencatat transaksi jajan kantin.');
                }

                $transaction->commit();

                Yii::$app->session->setFlash('pembayaran_sukses', [
                    'nama' => $santri->nama_lengkap,
                    'nis' => $santri->nis,
                    'foto' => $santri->foto,
                    'nominal' => $nominal,
                    'sisa_saldo' => $newSaldo,
                    'waktu' => date('H:i:s') . ' WIB',
                ]);
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error('Gagal memproses transaksi kantin: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Terjadi kesalahan sistem saat memproses transaksi.');
            }

            return $this->redirect(['create']);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * SEC-30: Mutasi uang saku bersifat immutable demi integritas audit.
     */
    public function actionUpdate($id)
    {
        throw new ForbiddenHttpException('Mutasi uang saku bersifat immutable demi integritas audit. Gunakan transaksi koreksi.');
    }

    /**
     * SEC-30: Mutasi uang saku bersifat immutable demi integritas audit.
     */
    public function actionDelete($id)
    {
        throw new ForbiddenHttpException('Mutasi uang saku bersifat immutable demi integritas audit. Gunakan transaksi koreksi.');
    }

    protected function findModel($id)
    {
        if (($model = RiwayatUangSaku::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * Endpoint pencarian santri aktif secara real-time (AJAX) untuk form Top-Up Saldo Uang Saku.
     * Mencari berdasarkan Nama Lengkap, NIS, NISN, atau Barcode.
     *
     * @param string $q
     * @return array
     */
    public function actionCariSantri($q = '')
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $q = trim((string)$q);
        $query = Santri::find()
            ->with(['kelas', 'unit'])
            ->where(['status_aktif' => 1])
            ->orderBy(['nama_lengkap' => SORT_ASC]);

        if ($q !== '') {
            $query->andWhere([
                'or',
                ['ilike', 'nama_lengkap', $q],
                ['ilike', 'nis', $q],
                ['ilike', 'nisn', $q],
                ['ilike', 'barcode', $q],
            ]);
        }

        $santris = $query->limit(25)->all();
        $items = [];
        foreach ($santris as $s) {
            $kelasNama = $s->kelas ? $s->kelas->nama_kelas : '';
            $unitNama  = $s->unit ? $s->unit->nama_unit : '';
            $infoKelas = trim($kelasNama . ($unitNama !== '' ? ($kelasNama !== '' ? ' • ' : '') . $unitNama : ''));
            $items[] = [
                'id' => (int)$s->id,
                'nama_lengkap' => (string)$s->nama_lengkap,
                'nis' => (string)($s->nis ?: '-'),
                'komplek' => (string)($s->komplek ?: ''),
                'kelas_info' => $infoKelas,
                'saldo_uang_saku' => (int)($s->saldo_uang_saku ?? 0),
            ];
        }

        return [
            'status' => 'success',
            'count' => count($items),
            'items' => $items,
        ];
    }

    // =========================================================================
    // 💰 FITUR TOP-UP SALDO UANG SAKU (OLEH BENDAHARA)
    // =========================================================================
    public function actionTopUp()
    {
        $model = new RiwayatUangSaku();

        if (Yii::$app->request->isPost) {
            $santriId = (int)Yii::$app->request->post('santri_id');
            $rawNominal = (string)Yii::$app->request->post('nominal', '0');
            $nominal = (int)str_replace(['Rp', '.', ' ', ','], '', $rawNominal);
            $keterangan = trim((string)Yii::$app->request->post('keterangan', 'Top-Up Tunai via Kasir')) ?: 'Top-Up Tunai via Kasir';

            // Validasi nonce idempotensi session (_tx_token) + fallback anti double-submit
            $postedToken = Yii::$app->request->post('_tx_token');
            $expectedToken = (string)Yii::$app->session->get('_tx_token_topup', '');
            Yii::$app->session->remove('_tx_token_topup');
            if ($postedToken !== null) {
                if ($expectedToken === '' || !hash_equals($expectedToken, (string)$postedToken)) {
                    Yii::$app->session->setFlash('warning', '⚠️ Permintaan top-up duplikat terdeteksi atau sesi sudah kadaluarsa. Silakan periksa riwayat mutasi sebelum mencoba lagi.');
                    return $this->redirect(['top-up']);
                }
            } else {
                // Fallback jika form tidak menyertakan _tx_token: tolak submit identik dalam jendela 5 detik
                $dedupKey = (int)Yii::$app->user->id . ':' . $santriId . ':' . $nominal . ':' . $keterangan;
                $lastSubmit = Yii::$app->session->get('_last_topup_submit');
                if (is_array($lastSubmit) && ($lastSubmit['key'] ?? '') === $dedupKey && (time() - (int)($lastSubmit['ts'] ?? 0)) < 5) {
                    Yii::$app->session->setFlash('warning', '⚠️ Permintaan top-up ganda terdeteksi. Transaksi sebelumnya sudah diproses.');
                    return $this->redirect(['top-up']);
                }
                Yii::$app->session->set('_last_topup_submit', ['key' => $dedupKey, 'ts' => time()]);
            }

            if ($nominal < 1) {
                Yii::$app->session->setFlash('error', '❌ Nominal top-up harus lebih besar dari Rp 0.');
                return $this->redirect(['top-up']);
            }

            $db = Yii::$app->db;
            $transaction = $db->beginTransaction();
            try {
                // SEC-15: Lock baris santri sebelum menambah saldo & pastikan santri aktif
                $locked = $db->createCommand(
                    'SELECT id, nama_lengkap, saldo_uang_saku, status_aktif FROM santri WHERE id = :id FOR UPDATE',
                    [':id' => $santriId]
                )->queryOne();

                if (!$locked) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', '❌ Data santri tidak ditemukan!');
                    return $this->redirect(['top-up']);
                }

                if ((int)($locked['status_aktif'] ?? 0) !== 1) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', '❌ Top-Up ditolak: Santri "' . Html::encode($locked['nama_lengkap']) . '" berstatus tidak aktif / alumni.');
                    return $this->redirect(['top-up']);
                }

                $newSaldo = (int)$locked['saldo_uang_saku'] + $nominal;
                $db->createCommand()->update('santri', ['saldo_uang_saku' => $newSaldo], ['id' => (int)$locked['id']])->execute();

                $model->santri_id = (int)$locked['id'];
                $model->jenis_transaksi = 'Masuk';
                $model->nominal = $nominal;
                $model->keterangan = mb_substr($keterangan, 0, 255);
                $model->created_at = date('Y-m-d H:i:s');
                if (!$model->save()) {
                    throw new \RuntimeException('Gagal menyimpan catatan mutasi top-up.');
                }

                $transaction->commit();

                Yii::$app->session->setFlash('success', '✅ TOP-UP BERHASIL! Saldo <b>' . Html::encode($locked['nama_lengkap']) . '</b> bertambah Rp ' . number_format($nominal, 0, ',', '.') . '. Total Saldo sekarang: <b>Rp ' . number_format($newSaldo, 0, ',', '.') . '</b>');
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error('Gagal memproses top-up uang saku santri #' . $santriId . ': ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Terjadi kesalahan sistem saat menyimpan data top-up.');
            }

            return $this->redirect(['top-up']);
        }

        $txToken = Yii::$app->security->generateRandomString(32);
        Yii::$app->session->set('_tx_token_topup', $txToken);

        return $this->render('top-up', [
            'model' => $model,
            'txToken' => $txToken,
        ]);
    }
}
