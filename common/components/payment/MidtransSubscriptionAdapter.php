<?php

namespace common\components\payment;

use Yii;
use common\models\saas\SaasInvoice;

/**
 * MidtransSubscriptionAdapter - Implementasi Payment Gateway Midtrans untuk Langganan SaaS
 */
class MidtransSubscriptionAdapter implements PaymentGatewayInterface
{
    public $serverKey;
    public $clientKey;
    public $isProduction = false;

    public function __construct()
    {
        $this->serverKey = Yii::$app->params['midtrans_saas_server_key']
            ?? Yii::$app->params['midtrans_server_key']
            ?? (getenv('MIDTRANS_SAAS_SERVER_KEY') ?: (getenv('MIDTRANS_SERVER_KEY') ?: ''));
        $this->clientKey = Yii::$app->params['midtrans_saas_client_key']
            ?? Yii::$app->params['midtrans_client_key']
            ?? (getenv('MIDTRANS_SAAS_CLIENT_KEY') ?: (getenv('MIDTRANS_CLIENT_KEY') ?: ''));
        $envProd = getenv('MIDTRANS_IS_PRODUCTION');
        $this->isProduction = isset(Yii::$app->params['midtrans_is_production'])
            ? (bool)Yii::$app->params['midtrans_is_production']
            : ($envProd !== false ? filter_var($envProd, FILTER_VALIDATE_BOOLEAN) : false);

        if (class_exists('\Midtrans\Config')) {
            \Midtrans\Config::$serverKey = $this->serverKey;
            \Midtrans\Config::$isProduction = $this->isProduction;
            \Midtrans\Config::$isSanitized = true;
            \Midtrans\Config::$is3ds = true;
        }
    }

    public function createInvoiceSession(SaasInvoice $invoice)
    {
        if (empty($this->serverKey)) {
            return ['success' => false, 'error' => 'Midtrans Server Key belum dikonfigurasi.'];
        }

        $tenant = $invoice->tenant;
        $plan = $invoice->subscription ? $invoice->subscription->plan : null;

        $params = [
            'transaction_details' => [
                'order_id' => $invoice->invoice_number,
                'gross_amount' => (int)$invoice->amount,
            ],
            'customer_details' => [
                'first_name' => $tenant ? $tenant->name : 'Yayasan Customer',
                'email' => $tenant ? $tenant->email : 'billing@cendekia.id',
                'phone' => $tenant ? $tenant->phone : '',
            ],
            'item_details' => [
                [
                    'id' => 'SUB-' . ($plan ? $plan->slug : 'custom'),
                    'price' => (int)$invoice->amount,
                    'quantity' => 1,
                    'name' => 'Langganan Cendekia ' . ($plan ? $plan->name : ''),
                ],
            ],
        ];

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);
            $invoice->snap_token = $snapToken;
            $invoice->save(false);

            $baseUrl = $this->isProduction
                ? 'https://app.midtrans.com/snap/v2/vtweb/'
                : 'https://app.sandbox.midtrans.com/snap/v2/vtweb/';

            return [
                'success' => true,
                'snap_token' => $snapToken,
                'redirect_url' => $baseUrl . rawurlencode((string)$snapToken),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function verifyWebhook(array $payload)
    {
        if (empty($this->serverKey)) {
            return ['valid' => false, 'error' => 'Midtrans Server Key belum dikonfigurasi.'];
        }

        $orderId = (string)($payload['order_id'] ?? '');
        $statusCode = (string)($payload['status_code'] ?? '');
        $grossAmount = (string)($payload['gross_amount'] ?? '');
        $signatureKey = (string)($payload['signature_key'] ?? '');
        $transactionStatus = (string)($payload['transaction_status'] ?? '');
        $fraudStatus = (string)($payload['fraud_status'] ?? 'accept');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return ['valid' => false, 'error' => 'Payload webhook tidak lengkap.'];
        }

        // Validasi Hash Signature (timing-safe): SHA512(order_id + status_code + gross_amount + serverKey)
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);
        if (!hash_equals($expectedSignature, $signatureKey)) {
            return ['valid' => false, 'error' => 'Invalid signature key.'];
        }

        $normalizedStatus = 'unpaid';
        if ($transactionStatus === 'capture') {
            $normalizedStatus = ($fraudStatus === 'accept') ? 'paid' : 'unpaid';
        } elseif ($transactionStatus === 'settlement') {
            $normalizedStatus = 'paid';
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
            $normalizedStatus = 'cancelled';
        } elseif ($transactionStatus === 'pending') {
            $normalizedStatus = 'unpaid';
        }

        return [
            'valid' => true,
            'invoice_number' => $orderId,
            'gross_amount' => $grossAmount,
            'status' => $normalizedStatus,
            'raw_status' => $transactionStatus,
            'payment_type' => $payload['payment_type'] ?? 'midtrans',
        ];
    }

    public function checkStatus($orderId)
    {
        if (empty($this->serverKey)) {
            return 'unpaid';
        }
        try {
            $status = \Midtrans\Transaction::status($orderId);
            $txStatus = is_object($status) ? ($status->transaction_status ?? '') : ($status['transaction_status'] ?? '');
            $fraudStatus = is_object($status) ? ($status->fraud_status ?? 'accept') : ($status['fraud_status'] ?? 'accept');
            if ($txStatus === 'settlement') {
                return 'paid';
            } elseif ($txStatus === 'capture') {
                return ($fraudStatus === 'accept') ? 'paid' : 'unpaid';
            } elseif (in_array($txStatus, ['cancel', 'deny', 'expire'], true)) {
                return 'cancelled';
            }
            return 'unpaid';
        } catch (\Throwable $e) {
            return 'unpaid';
        }
    }
}
