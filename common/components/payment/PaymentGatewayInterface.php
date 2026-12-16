<?php

namespace common\components\payment;

use common\models\saas\SaasInvoice;

/**
 * Interface PaymentGatewayInterface untuk Provider Langganan SaaS Cendekia
 */
interface PaymentGatewayInterface
{
    /**
     * Membuat sesi pembayaran/snap token untuk invoice langganan
     *
     * @param SaasInvoice $invoice
     * @return array ['success' => bool, 'snap_token' => string|null, 'redirect_url' => string|null, 'error' => string|null]
     */
    public function createInvoiceSession(SaasInvoice $invoice);

    /**
     * Memverifikasi payload notifikasi webhook dari payment gateway
     *
     * @param array $payload
     * @return array ['valid' => bool, 'invoice_number' => string, 'status' => string, 'raw_status' => string]
     */
    public function verifyWebhook(array $payload);

    /**
     * Mengecek status pembayaran terkini langsung ke payment gateway
     *
     * @param string $orderId
     * @return string Normalized status: 'paid', 'unpaid', 'cancelled', 'pending'
     */
    public function checkStatus($orderId);
}
