<?php

namespace common\models\saas;

use yii\db\ActiveRecord;

/**
 * Model SaasSubscription
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $plan_id
 * @property string $billing_cycle
 * @property float $amount
 * @property string $status
 * @property string $start_date
 * @property string $end_date
 * @property string $trial_ends_at
 * @property bool $auto_renew
 * @property string $created_at
 * @property string $updated_at
 *
 * @property SaasTenant $tenant
 * @property SaasPlan $plan
 */
class SaasSubscription extends SaasBaseModel
{
    const STATUS_ACTIVE = 'active';
    const STATUS_PAST_DUE = 'past_due';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_EXPIRED = 'expired';
    const STATUS_TRIAL = 'trial';

    public static function tableName()
    {
        return '{{%saas_subscription}}';
    }

    public function rules()
    {
        return [
            [['tenant_id', 'plan_id', 'amount', 'start_date', 'end_date'], 'required'],
            [['tenant_id', 'plan_id'], 'integer'],
            [['amount'], 'number'],
            [['auto_renew'], 'boolean'],
            [['start_date', 'end_date', 'trial_ends_at'], 'date', 'format' => 'php:Y-m-d'],
            [['billing_cycle', 'status'], 'string', 'max' => 30],
        ];
    }

    public function getTenant()
    {
        return $this->hasOne(SaasTenant::class, ['id' => 'tenant_id']);
    }

    public function getPlan()
    {
        return $this->hasOne(SaasPlan::class, ['id' => 'plan_id']);
    }

    public function isExpired()
    {
        if ($this->status === self::STATUS_EXPIRED) {
            return true;
        }
        return !empty($this->end_date) && date('Y-m-d') > $this->end_date;
    }
}
