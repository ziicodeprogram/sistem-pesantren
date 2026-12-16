<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Immutable operational audit log for sensitive mutations
 * (manual attendance edits, grade overrides, PIN resets, billing voids/edits).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $username
 * @property string|null $role
 * @property string $action
 * @property string $model_class
 * @property string|null $model_id
 * @property string|null $old_values
 * @property string|null $new_values
 * @property string|null $ip_address
 * @property int $created_at
 */
class AuditLog extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%audit_log}}';
    }

    public function rules()
    {
        return [
            [['action', 'model_class', 'created_at'], 'required'],
            [['user_id', 'created_at'], 'integer'],
            [['old_values', 'new_values'], 'string'],
            [['username', 'action'], 'string', 'max' => 100],
            [['role'], 'string', 'max' => 50],
            [['model_class'], 'string', 'max' => 120],
            [['model_id'], 'string', 'max' => 64],
            [['ip_address'], 'string', 'max' => 45],
        ];
    }

    /**
     * Catat aksi audit operasional secara aman (tidak memutus alur utama jika gagal).
     */
    public static function record(string $action, string $modelClass, $modelId = null, $oldValues = null, $newValues = null): void
    {
        try {
            if (Yii::$app->db->getTableSchema(static::tableName()) === null) {
                return;
            }
            $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
            $ip = (Yii::$app->has('request') && method_exists(Yii::$app->request, 'getUserIP')) ? Yii::$app->request->getUserIP() : 'cli';

            $log = new static();
            $log->user_id = $user ? (int)$user->id : null;
            $log->username = $user ? (string)$user->username : 'system';
            $log->role = $user ? (string)($user->role ?? '') : 'cli';
            $log->action = mb_substr($action, 0, 100);
            $log->model_class = mb_substr($modelClass, 0, 120);
            $log->model_id = $modelId !== null ? mb_substr((string)$modelId, 0, 64) : null;
            $log->old_values = $oldValues !== null ? (is_string($oldValues) ? $oldValues : json_encode($oldValues, JSON_UNESCAPED_UNICODE)) : null;
            $log->new_values = $newValues !== null ? (is_string($newValues) ? $newValues : json_encode($newValues, JSON_UNESCAPED_UNICODE)) : null;
            $log->ip_address = $ip ? mb_substr((string)$ip, 0, 45) : null;
            $log->created_at = time();
            $log->save(false);
        } catch (\Throwable $e) {
            Yii::warning('AuditLog::record failed: ' . $e->getMessage(), __METHOD__);
        }
    }
}
