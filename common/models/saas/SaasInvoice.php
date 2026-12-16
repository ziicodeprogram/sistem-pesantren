<?php

namespace common\models\saas;

use yii\db\ActiveRecord;

/**
 * Model SaasInvoice
 *
 * @property int $id
 * @property string $invoice_number
 * @property int $tenant_id
 * @property int $subscription_id
 * @property float $amount
 * @property string $status
 * @property string $payment_method
 * @property string $payment_reference
 * @property string $paid_at
 * @property string $due_date
 * @property string $snap_token
 * @property string $metadata
 * @property string $created_at
 * @property string $updated_at
 *
 * @property SaasTenant $tenant
 * @property SaasSubscription $subscription
 */
class SaasInvoice extends SaasBaseModel
{
    const STATUS_UNPAID = 'unpaid';
    const STATUS_PAID = 'paid';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REFUNDED = 'refunded';

    public static function tableName()
    {
        return '{{%saas_invoice}}';
    }

    public function rules()
    {
        return [
            [['invoice_number', 'tenant_id', 'amount', 'due_date'], 'required'],
            [['tenant_id', 'subscription_id'], 'integer'],
            [['amount'], 'number'],
            [['metadata'], 'string'],
            [['paid_at', 'created_at', 'updated_at'], 'safe'],
            [['invoice_number', 'status', 'payment_method'], 'string', 'max' => 50],
            [['payment_reference'], 'string', 'max' => 100],
            [['snap_token'], 'string', 'max' => 255],
            [['invoice_number'], 'unique'],
        ];
    }

    public function getTenant()
    {
        return $this->hasOne(SaasTenant::class, ['id' => 'tenant_id']);
    }

    public function getSubscription()
    {
        return $this->hasOne(SaasSubscription::class, ['id' => 'subscription_id']);
    }
}
