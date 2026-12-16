<?php

namespace common\models\saas;

use yii\db\ActiveRecord;

/**
 * Model SaasDomain
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $domain_name
 * @property string $domain_type
 * @property string $verification_token
 * @property bool $is_verified
 * @property string $verified_at
 * @property bool $is_ssl_active
 * @property string $dns_check_status
 * @property string $created_at
 *
 * @property SaasTenant $tenant
 */
class SaasDomain extends SaasBaseModel
{
    const SCENARIO_INTERNAL = 'internal';

    public static function tableName()
    {
        return '{{%saas_domain}}';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $defaultAttrs = $scenarios[self::SCENARIO_DEFAULT] ?? [];
        $scenarios[self::SCENARIO_INTERNAL] = $defaultAttrs;
        // MED-01: Mark verification/SSL state fields unsafe for default mass-assignment
        $internalOnly = [
            'verification_token',
            'is_verified',
            'verified_at',
            'is_ssl_active',
            'dns_check_status',
        ];
        $scenarios[self::SCENARIO_DEFAULT] = array_map(function ($attr) use ($internalOnly) {
            return in_array($attr, $internalOnly, true) ? '!' . $attr : $attr;
        }, $defaultAttrs);
        return $scenarios;
    }

    public function rules()
    {
        return [
            [['tenant_id', 'domain_name'], 'required'],
            [['tenant_id'], 'integer'],
            [['is_verified', 'is_ssl_active'], 'boolean'],
            [['verified_at', 'created_at'], 'safe'],
            [['domain_name'], 'string', 'max' => 255],
            [['domain_type', 'dns_check_status'], 'string', 'max' => 50],
            [['verification_token'], 'string', 'max' => 100],
            [['domain_name'], 'unique'],
        ];
    }

    public function getTenant()
    {
        return $this->hasOne(SaasTenant::class, ['id' => 'tenant_id']);
    }
}
