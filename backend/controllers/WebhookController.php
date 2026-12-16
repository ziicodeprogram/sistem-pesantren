<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use common\models\Tagihan;
use common\models\Pembayaran;

class WebhookController extends Controller
{
    // PENTING! Matikan pengecekan CSRF karena ini dipanggil oleh server Midtrans
    public $enableCsrfValidation = false;

    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'notification' => ['POST'],
                ],
            ],
        ];
    }

    // ========================================================
    // 🌟 FUNGSI PENERIMA NOTIFIKASI MIDTRANS (WEBHOOK)
    // ========================================================
    public function actionNotification()
    {
        Yii::$app->request->enableCsrfValidation = false;
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        // SEC-16: Fail closed apabila Midtrans Server Key belum dikonfigurasi
        $serverKey = trim((string)(Yii::$app->params['midtrans_server_key'] ?? ''));
        if ($serverKey === '') {
            Yii::error('Midtrans webhook ditolak: midtrans_server_key kosong / belum dikonfigurasi.', __METHOD__);
            Yii::$app->response->statusCode = 500;
            return ['status' => 'error', 'message' => 'Konfigurasi payment gateway belum lengkap.'];
        }

        $rawBody = Yii::$app->request->getRawBody();
        $payload = json_decode((string)$rawBody, true);
        if (!is_array($payload)) {
            Yii::$app->response->statusCode = 400;
            return ['status' => 'error', 'message' => 'Payload JSON tidak valid.'];
        }

        $orderId = trim((string)($payload['order_id'] ?? ''));
        $statusCode = (string)($payload['status_code'] ?? '');
        $grossAmount = (string)($payload['gross_amount'] ?? '');
        $signatureKey = (string)($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            Yii::$app->response->statusCode = 400;
            return ['status' => 'error', 'message' => 'Parameter notifikasi wajib tidak lengkap.'];
        }

        // 🛡️ SEC-16: Verifikasi signature SHA-512 Midtrans menggunakan hash_equals()
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if (!hash_equals($expectedSignature, $signatureKey)) {
            Yii::warning('Midtrans webhook signature mismatch untuk order_id: ' . $orderId, __METHOD__);
            Yii::$app->response->statusCode = 403;
            return ['status' => 'error', 'message' => 'Akses ditolak: Signature Key tidak valid.'];
        }

        $transactionStatus = strtolower(trim((string)($payload['transaction_status'] ?? '')));
        $type = strtolower(trim((string)($payload['payment_type'] ?? '')));
        $fraudStatus = strtolower(trim((string)($payload['fraud_status'] ?? 'accept')));
        $settlementTime = !empty($payload['settlement_time']) ? (string)$payload['settlement_time'] : date('Y-m-d H:i:s');

        // Ambil SEMUA baris pembayaran untuk order_id (mendukung single & INV-MULT-* multi-invoice)
        $pembayaranList = Pembayaran::findAll(['order_id' => $orderId]);
        if (empty($pembayaranList)) {
            Yii::$app->response->statusCode = 404;
            return ['status' => 'error', 'message' => 'Order ID tidak ditemukan.'];
        }

        // Verifikasi gross_amount sesuai dengan total nominal_bayar di database (toleransi 0.01)
        $expectedTotal = 0.0;
        foreach ($pembayaranList as $p) {
            $expectedTotal += (float)$p->nominal_bayar;
        }
        if (abs((float)$grossAmount - $expectedTotal) > 0.01) {
            Yii::warning("Midtrans gross_amount mismatch untuk {$orderId}: payload={$grossAmount}, expected={$expectedTotal}", __METHOD__);
            Yii::$app->response->statusCode = 400;
            return ['status' => 'error', 'message' => 'Nominal transaksi tidak sesuai dengan tagihan.'];
        }

        // Terjemahkan metode pembayaran
        if ($type === 'bank_transfer' || !empty($payload['va_numbers'])) {
            $metode = 'Transfer Bank / VA';
        } elseif ($type === 'qris') {
            $metode = 'QRIS';
        } elseif ($type === 'echannel') {
            $metode = 'Mandiri Bill';
        } elseif ($type === 'gopay' || $type === 'shopeepay') {
            $metode = 'E-Wallet (' . ucfirst($type) . ')';
        } elseif ($type === 'cstore') {
            $metode = 'Minimarket (Indomaret/Alfamart)';
        } elseif ($type !== '') {
            $metode = strtoupper(str_replace('_', ' ', $type));
        } else {
            $metode = 'Midtrans';
        }

        // Capture hanya valid jika fraud_status === 'accept' (SEC-16)
        $isPaid = ($transactionStatus === 'settlement')
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');
        $isRefund = in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback'], true);

        try {
            $db = Yii::$app->db;
            $db->transaction(function () use ($db, $orderId, $metode, $isPaid, $isRefund, $transactionStatus, $fraudStatus, $settlementTime, $grossAmount) {
                // SEC-15: Lock seluruh baris pembayaran untuk order_id ini guna mencegah race condition double-credit
                $lockedRows = $db->createCommand(
                    'SELECT id, tagihan_id, status_transaksi, nominal_bayar, order_id FROM pembayaran WHERE order_id = :oid ORDER BY id ASC FOR UPDATE',
                    [':oid' => $orderId]
                )->queryAll();

                foreach ($lockedRows as $row) {
                    $pembayaranId = (int)$row['id'];
                    $tagihanId = (int)$row['tagihan_id'];
                    $oldStatus = (string)$row['status_transaksi'];
                    $wasAlreadySuccess = ($oldStatus === 'Success');
                    $nominalBayar = (float)$row['nominal_bayar'];

                    // Lock parent tagihan row BEFORE modifying payment status
                    $lockedTagihan = $db->createCommand(
                        'SELECT id, santri_id, nominal, jenis_tagihan, status_tagihan FROM tagihan WHERE id = :tid FOR UPDATE',
                        [':tid' => $tagihanId]
                    )->queryOne();

                    if ($isPaid) {
                        if (!$lockedTagihan) {
                            Yii::warning("Midtrans webhook: tagihan #{$tagihanId} tidak ditemukan untuk order {$orderId}.", __METHOD__);
                            continue;
                        }

                        if (!$wasAlreadySuccess) {
                            $totalSuccessBefore = (float)$db->createCommand(
                                'SELECT COALESCE(SUM(nominal_bayar), 0) FROM pembayaran WHERE tagihan_id = :tid AND status_transaksi = :st',
                                [':tid' => $tagihanId, ':st' => Pembayaran::STATUS_TRANSAKSI_SUCCESS]
                            )->queryScalar();

                            $alreadyLunas = ($lockedTagihan['status_tagihan'] === Tagihan::STATUS_TAGIHAN_LUNAS)
                                || ($totalSuccessBefore >= ((float)$lockedTagihan['nominal'] - 0.01));
                            $wouldOverpay = (($totalSuccessBefore + $nominalBayar) > ((float)$lockedTagihan['nominal'] + 0.01));

                            if ($alreadyLunas || $wouldOverpay) {
                                $dupStatus = $alreadyLunas ? 'Duplicate' : 'Overpaid';
                                $db->createCommand()->update('pembayaran', [
                                    'status_transaksi' => $dupStatus,
                                    'metode_pembayaran' => $metode,
                                ], ['id' => $pembayaranId])->execute();

                                Yii::warning("Midtrans webhook mendeteksi pembayaran {$dupStatus} untuk tagihan #{$tagihanId} (order={$orderId}, nominal={$nominalBayar}, totalSuccessBefore={$totalSuccessBefore}, tagihanNominal={$lockedTagihan['nominal']}). Saldo tidak dikreditkan ulang.", __METHOD__);
                                \common\models\AuditLog::record(
                                    'midtrans_' . strtolower($dupStatus),
                                    Pembayaran::class,
                                    $pembayaranId,
                                    ['status_transaksi' => $oldStatus],
                                    ['status_transaksi' => $dupStatus, 'order_id' => $orderId, 'tagihan_id' => $tagihanId, 'nominal_bayar' => $nominalBayar]
                                );
                                continue;
                            }

                            $db->createCommand()->update('pembayaran', [
                                'status_transaksi' => 'Success',
                                'waktu_bayar' => $settlementTime,
                                'metode_pembayaran' => $metode,
                            ], ['id' => $pembayaranId])->execute();
                        } else {
                            // Sudah sukses sebelumnya — cukup pastikan metode tercatat
                            $db->createCommand()->update('pembayaran', [
                                'metode_pembayaran' => $metode,
                            ], ['id' => $pembayaranId])->execute();
                        }

                        $tagihan = Tagihan::findOne($tagihanId);
                        if ($tagihan) {
                            $tagihan->updateStatusBayar();

                            // Idempoten di bawah row lock: hanya kredit saldo 1x saat transisi ke Success
                            if (!$wasAlreadySuccess && $nominalBayar > 0 && Tagihan::isTopUpJenis($tagihan->jenis_tagihan)) {
                                $santriRow = $db->createCommand(
                                    'SELECT id, saldo_uang_saku FROM santri WHERE id = :sid FOR UPDATE',
                                    [':sid' => (int)$tagihan->santri_id]
                                )->queryOne();

                                if ($santriRow) {
                                    $newSaldo = (int)$santriRow['saldo_uang_saku'] + (int)round($nominalBayar);
                                    $db->createCommand()->update(
                                        'santri',
                                        ['saldo_uang_saku' => $newSaldo],
                                        ['id' => (int)$santriRow['id']]
                                    )->execute();

                                    $db->createCommand()->insert('riwayat_uang_saku', [
                                        'santri_id' => (int)$santriRow['id'],
                                        'jenis_transaksi' => 'Masuk',
                                        'nominal' => (int)round($nominalBayar),
                                        'keterangan' => 'Top-Up Midtrans (ID: ' . $tagihan->id . ', Resi: ' . $orderId . ')',
                                        'created_at' => date('Y-m-d H:i:s'),
                                    ])->execute();
                                }
                            }
                        }
                    } elseif ($isRefund) {
                        // Tangani notifikasi refund / partial_refund / chargeback dari Midtrans
                        $wasAlreadyRefunded = ($oldStatus === 'Refunded');
                        $wasPreviouslyPaid = in_array($oldStatus, ['Success', 'Sukses', 'Lunas'], true);

                        $db->createCommand()->update('pembayaran', [
                            'status_transaksi' => 'Refunded',
                            'metode_pembayaran' => $metode,
                        ], ['id' => $pembayaranId])->execute();

                        if ($lockedTagihan) {
                            $tagihan = Tagihan::findOne($tagihanId);
                            if ($tagihan) {
                                $tagihan->updateStatusBayar();
                            }
                        }

                        $reversalAudit = [];
                        // Reversal saldo uang saku secara atomik jika sebelumnya pembayaran Top-Up sudah sukses & belum pernah di-refund
                        if (
                            !$wasAlreadyRefunded
                            && $wasPreviouslyPaid
                            && $nominalBayar > 0
                            && $lockedTagihan
                            && Tagihan::isTopUpJenis($lockedTagihan['jenis_tagihan'] ?? null)
                        ) {
                            $santriRow = $db->createCommand(
                                'SELECT id, saldo_uang_saku FROM santri WHERE id = :sid FOR UPDATE',
                                [':sid' => (int)$lockedTagihan['santri_id']]
                            )->queryOne();

                            if ($santriRow) {
                                $deductAmount = (int)round($nominalBayar);
                                $saldoSebelum = (int)$santriRow['saldo_uang_saku'];
                                $saldoSesudah = $saldoSebelum - $deductAmount;

                                $db->createCommand()->update(
                                    'santri',
                                    ['saldo_uang_saku' => $saldoSesudah],
                                    ['id' => (int)$santriRow['id']]
                                )->execute();

                                $db->createCommand()->insert('riwayat_uang_saku', [
                                    'santri_id' => (int)$santriRow['id'],
                                    'jenis_transaksi' => 'Keluar',
                                    'nominal' => $deductAmount,
                                    'keterangan' => 'Reversal ' . strtoupper($transactionStatus) . ' Midtrans (ID: ' . $tagihanId . ', Resi: ' . $orderId . ')',
                                    'created_at' => date('Y-m-d H:i:s'),
                                ])->execute();

                                $reversalAudit = [
                                    'topup_reversed' => true,
                                    'santri_id' => (int)$santriRow['id'],
                                    'reversed_nominal' => $deductAmount,
                                    'saldo_sebelum' => $saldoSebelum,
                                    'saldo_sesudah' => $saldoSesudah,
                                ];
                            }
                        }

                        Yii::warning("Midtrans webhook {$transactionStatus} diterima untuk order {$orderId} (pembayaran #{$pembayaranId}, tagihan #{$tagihanId}).", __METHOD__);
                        \common\models\AuditLog::record(
                            'midtrans_' . $transactionStatus,
                            Pembayaran::class,
                            $pembayaranId,
                            ['status_transaksi' => $oldStatus],
                            array_merge([
                                'status_transaksi' => 'Refunded',
                                'transaction_status' => $transactionStatus,
                                'order_id' => $orderId,
                                'tagihan_id' => $tagihanId,
                                'gross_amount' => $grossAmount,
                            ], $reversalAudit)
                        );
                    } elseif (!$wasAlreadySuccess) {
                        // Jangan downgrade pembayaran yang sudah Success
                        $newStatus = $oldStatus;
                        if ($transactionStatus === 'pending' || ($transactionStatus === 'capture' && $fraudStatus === 'challenge')) {
                            $newStatus = 'Pending';
                        } elseif (in_array($transactionStatus, ['deny', 'expire'], true)) {
                            $newStatus = ($transactionStatus === 'expire') ? 'Expired' : 'Failed';
                        } elseif ($transactionStatus === 'cancel') {
                            $newStatus = 'Canceled';
                        }

                        $db->createCommand()->update('pembayaran', [
                            'status_transaksi' => $newStatus,
                            'metode_pembayaran' => $metode,
                        ], ['id' => $pembayaranId])->execute();
                    }
                }
            });

            return ['status' => 'success', 'message' => 'Notifikasi pembayaran berhasil diproses.'];
        } catch (\Throwable $e) {
            Yii::error('Midtrans webhook processing error untuk order ' . $orderId . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->response->statusCode = 500;
            return ['status' => 'error', 'message' => 'Terjadi kesalahan internal saat memproses notifikasi.'];
        }
    }
}