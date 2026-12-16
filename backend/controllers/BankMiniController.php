<?php

namespace backend\controllers;

use Yii;
use yii\helpers\Html;
use yii\web\Controller;
use common\components\SecurityHelper;
use common\models\Santri;
use common\models\RiwayatUangSaku;
use common\models\User;

/**
 * BankMiniController - Mengelola Kasir & Penarikan Tunai Santri
 */
class BankMiniController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['index', 'proses-tarik'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!($user instanceof User)) {
                                return false;
                            }
                            // 🌟 1. Super Admin & Bendahara Pusat
                            if ($user->isSuperAdmin() || $user->isBendaharaPusat()) {
                                return true;
                            }
                            // 🌟 2. Admin / Bendahara Pesantren (Madin / Pondok)
                            $role = $user->getRoleLower();
                            $pesantrenId = User::resolvePesantrenUnitId();
                            $allowedPesantren = [
                                'admin_3', 'bendahara_3',
                                'admin_' . $pesantrenId, 'bendahara_' . $pesantrenId,
                                'admin_pondok', 'bendahara_pondok',
                                'admin_madin', 'bendahara_madin',
                            ];
                            return in_array($role, $allowedPesantren, true);
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => \yii\filters\VerbFilter::class,
                'actions' => [
                    'proses-tarik' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Verifikasi PIN santri secara ketat berbasis bcrypt melalui Santri::verifyPin() (MED-02).
     */
    private function verifySantriPin(Santri $santri, string $pinInput): bool
    {
        return $santri->verifyPin($pinInput);
    }

    // =======================================================
    // 1. HALAMAN UTAMA MESIN TELLER
    // =======================================================
    public function actionIndex($q = null)
    {
        $santri = null;
        $qClean = is_string($q) ? trim($q) : '';

        if ($qClean !== '') {
            $santri = Santri::find()
                ->where(['or', ['nis' => $qClean], ['barcode' => $qClean]])
                ->andWhere(['status_aktif' => 1])
                ->one();

            if (!$santri) {
                Yii::$app->session->setFlash('error', '🛑 Santri dengan NIS/Barcode "' . Html::encode($qClean) . '" tidak ditemukan atau tidak aktif!');
            }
        }

        $txToken = Yii::$app->security->generateRandomString(32);
        Yii::$app->session->set('_tx_token_bankmini', $txToken);

        return $this->render('index', [
            'santri' => $santri,
            'q' => $qClean,
            'txToken' => $txToken,
        ]);
    }

    // =======================================================
    // 2. MESIN PEMOTONG SALDO, PENCATAT RIWAYAT & CEK PIN
    // =======================================================
    public function actionProsesTarik()
    {
        if (Yii::$app->request->isPost) {
            // Validasi nonce idempotensi session (_tx_token) untuk mencegah double-click double-withdrawal
            $postedToken = (string)Yii::$app->request->post('_tx_token', '');
            $expectedToken = (string)Yii::$app->session->get('_tx_token_bankmini', '');
            Yii::$app->session->remove('_tx_token_bankmini');
            if ($expectedToken === '' || $postedToken === '' || !hash_equals($expectedToken, $postedToken)) {
                Yii::$app->session->setFlash('warning', '⚠️ Sesi penarikan sudah diproses atau kadaluarsa. Silakan scan ulang kartu santri untuk mencegah penarikan ganda.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }

            $santriId = (int)Yii::$app->request->post('santri_id');
            $nominal = (int)str_replace(['Rp', '.', ' ', ','], '', (string)Yii::$app->request->post('nominal', '0'));
            $keterangan = trim((string)Yii::$app->request->post('keterangan', 'Tarik Tunai Bank Mini')) ?: 'Tarik Tunai Bank Mini';
            $pinInput = (string)Yii::$app->request->post('pin_transaksi', '');

            if ($nominal < 5000) {
                Yii::$app->session->setFlash('warning', 'Minimal penarikan adalah Rp 5.000.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }

            $santri = Santri::findOne(['id' => $santriId, 'status_aktif' => 1]);
            if (!$santri) {
                Yii::$app->session->setFlash('error', '🛑 Data santri tidak ditemukan atau tidak aktif.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }

            // SEC-36: Rate limit percobaan PIN per santri (maks 5x per 5 menit)
            $pinBucket = 'pin:' . $santri->id;
            if (!SecurityHelper::checkRateLimit($pinBucket, 5, 300)) {
                Yii::$app->session->setFlash('error', '🛑 Terlalu banyak percobaan PIN salah untuk santri ini. Silakan tunggu 5 menit sebelum mencoba lagi.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }

            if (!$this->verifySantriPin($santri, $pinInput)) {
                Yii::$app->session->setFlash('error', '🛑 <b>PENARIKAN GAGAL!</b> PIN Transaksi yang dimasukkan SALAH atau belum diatur.');
                return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
            }
            SecurityHelper::clearRateLimit($pinBucket);

            // SEC-15: Transaksi atomik + FOR UPDATE row lock mencegah race condition / saldo negatif
            $db = Yii::$app->db;
            $transaction = $db->beginTransaction();
            try {
                $locked = $db->createCommand(
                    'SELECT id, saldo_uang_saku, limit_harian_uang_saku FROM santri WHERE id = :id FOR UPDATE',
                    [':id' => $santri->id]
                )->queryOne();

                if (!$locked) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', '🛑 Data santri tidak ditemukan.');
                    return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
                }

                $currentSaldo = (int)$locked['saldo_uang_saku'];
                $limitHarian = (int)($locked['limit_harian_uang_saku'] ?? 0);

                // Validasi batas harian di bawah row lock (PostgreSQL-safe range query)
                $todayStart = date('Y-m-d 00:00:00');
                $tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));
                $terpakaiHariIni = (int)$db->createCommand(
                    "SELECT COALESCE(SUM(nominal), 0) FROM riwayat_uang_saku WHERE santri_id = :sid AND jenis_transaksi = 'Keluar' AND created_at >= :s AND created_at < :e",
                    [':sid' => $santri->id, ':s' => $todayStart, ':e' => $tomorrowStart]
                )->queryScalar();

                if ($limitHarian > 0 && ($terpakaiHariIni + $nominal) > $limitHarian) {
                    $transaction->rollBack();
                    $sisaKuota = max(0, $limitHarian - $terpakaiHariIni);
                    Yii::$app->session->setFlash('error', '🛑 <b>TRANSAKSI DITOLAK! Melebihi Batas Harian Uang Saku.</b><br>Batas: <b>Rp ' . number_format($limitHarian, 0, ',', '.') . ' / hari</b> | Terpakai: <b>Rp ' . number_format($terpakaiHariIni, 0, ',', '.') . '</b> | Sisa kuota: <b>Rp ' . number_format($sisaKuota, 0, ',', '.') . '</b>.');
                    return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
                }

                if ($currentSaldo < $nominal) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', '❌ <b>SALDO TIDAK MENCUKUPI!</b> Sisa saldo santri ini hanya Rp ' . number_format($currentSaldo, 0, ',', '.'));
                    return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
                }

                $newSaldo = $currentSaldo - $nominal;
                $db->createCommand()->update('santri', ['saldo_uang_saku' => $newSaldo], ['id' => $santri->id])->execute();

                $riwayat = new RiwayatUangSaku();
                $riwayat->santri_id = $santri->id;
                $riwayat->jenis_transaksi = 'Keluar';
                $riwayat->nominal = $nominal;
                $riwayat->keterangan = mb_substr($keterangan, 0, 255);
                $riwayat->created_at = date('Y-m-d H:i:s');
                if (!$riwayat->save()) {
                    throw new \RuntimeException('Gagal menyimpan mutasi penarikan.');
                }

                $transaction->commit();

                $sisaSetelah = $limitHarian > 0 ? max(0, $limitHarian - ($terpakaiHariIni + $nominal)) : null;
                $infoLimit = ($limitHarian > 0)
                    ? '<br><small class="text-white-50"><i class="fas fa-shield-alt me-1"></i> Batas harian: Rp ' . number_format($limitHarian, 0, ',', '.') . ' | Sisa kuota hari ini: Rp ' . number_format($sisaSetelah, 0, ',', '.') . '</small>'
                    : '';

                Yii::$app->session->setFlash('success', '✅ <b>Penarikan Berhasil!</b> Berikan uang tunai sebesar Rp ' . number_format($nominal, 0, ',', '.') . ' kepada santri. Sisa saldo saat ini: Rp ' . number_format($newSaldo, 0, ',', '.') . $infoLimit);
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error('Gagal memproses penarikan Bank Mini santri #' . $santriId . ': ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', '❌ Terjadi kesalahan sistem saat memproses penarikan tunai.');
            }
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }
}