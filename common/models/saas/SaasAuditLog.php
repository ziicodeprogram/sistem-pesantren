<?php

namespace common\models\saas;

use Yii;
use yii\db\ActiveRecord;

/**
 * Model SaasAuditLog untuk mencatat seluruh aktivitas administratif platform SaaS
 *
 * @property int $id
 * @property int $admin_id
 * @property int $tenant_id
 * @property string $action
 * @property string $description
 * @property string $ip_address
 * @property string $user_agent
 * @property string $payload
 * @property string $created_at
 *
 * @property SaasAdmin $admin
 * @property SaasTenant $tenant
 */
class SaasAuditLog extends SaasBaseModel
{
    // Action Constants
    const ACTION_TENANT_CREATE   = 'TENANT_CREATE';
    const ACTION_TENANT_UPDATE   = 'TENANT_UPDATE';
    const ACTION_TENANT_SUSPEND  = 'TENANT_SUSPEND';
    const ACTION_TENANT_ACTIVATE = 'TENANT_ACTIVATE';
    const ACTION_PLAN_UPDATE     = 'PLAN_UPDATE';
    const ACTION_ADMIN_LOGIN     = 'ADMIN_LOGIN';
    const ACTION_ADMIN_LOGOUT    = 'ADMIN_LOGOUT';

    public static function tableName()
    {
        return '{{%saas_audit_log}}';
    }

    public function rules()
    {
        return [
            [['action'], 'required'],
            [['admin_id', 'tenant_id'], 'integer'],
            [['description', 'user_agent', 'payload'], 'string'],
            [['created_at'], 'safe'],
            [['action'], 'string', 'max' => 100],
            [['ip_address'], 'string', 'max' => 50],
        ];
    }

    public function getAdmin()
    {
        return $this->hasOne(SaasAdmin::class, ['id' => 'admin_id']);
    }

    public function getTenant()
    {
        return $this->hasOne(SaasTenant::class, ['id' => 'tenant_id']);
    }

    /**
     * Helper static untuk mencatat log audit secara instan
     */
    public static function log($action, $description = '', $tenantId = null, $payload = null, $adminId = null)
    {
        try {
            $log = new self();
            $log->action = (string)$action;
            $log->description = (string)$description;
            $log->tenant_id = $tenantId ? (int)$tenantId : null;

            // 1. Tentukan admin_id secara aman (HANYA dari sesi SaasAdmin asli, jangan cocokkan username tenant!)
            if ($adminId !== null && (int)$adminId > 0) {
                $log->admin_id = (int)$adminId;
            } elseif (Yii::$app && Yii::$app->has('saasAdmin') && !Yii::$app->saasAdmin->isGuest && ($admin = Yii::$app->saasAdmin->identity)) {
                $log->admin_id = (int)$admin->getId();
            } elseif (Yii::$app && Yii::$app->has('user') && !Yii::$app->user->isGuest && ($identity = Yii::$app->user->identity) && ($identity instanceof SaasAdmin)) {
                $log->admin_id = (int)$identity->getId();
            } else {
                $log->admin_id = null;
            }

            // 2. Deteksi Request (Web vs Console)
            if (Yii::$app && Yii::$app->has('request') && !Yii::$app->request->isConsoleRequest) {
                $log->ip_address = Yii::$app->request->userIP ?? '127.0.0.1';
                $log->user_agent = substr((string)(Yii::$app->request->userAgent ?? ''), 0, 500);
            } else {
                $log->ip_address = '127.0.0.1';
                $log->user_agent = 'CLI / System Process';
            }

            if ($payload !== null) {
                $log->payload = is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE);
            }

            $log->save(false);
            return $log;
        } catch (\Throwable $e) {
            Yii::error('Gagal mencatat SaaS Audit Log: ' . $e->getMessage(), __METHOD__);
            return null;
        }
    }

    /**
     * Alias method record() agar pemanggilan SaasAuditLog::record(...) berfungsi 100%
     */
    public static function record($action, $description = '', $tenantId = null, $payload = null, $adminId = null)
    {
        return static::log($action, $description, $tenantId, $payload, $adminId);
    }
}
