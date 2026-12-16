<?php

namespace common\models\saas;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * Model SaasAdmin untuk Super Admin Pengelola Platform Cendekia
 *
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $password_hash
 * @property string $auth_key
 * @property string $role
 * @property int $status
 * @property string $created_at
 * @property string $updated_at
 */
class SaasAdmin extends SaasBaseModel implements IdentityInterface
{
    const STATUS_ACTIVE = 10;
    const STATUS_INACTIVE = 9;

    const SCENARIO_INTERNAL = 'internal';

    public static function tableName()
    {
        return '{{%saas_admin}}';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $defaultAttrs = $scenarios[self::SCENARIO_DEFAULT] ?? [];
        $scenarios[self::SCENARIO_INTERNAL] = $defaultAttrs;
        // MED-01: Mark privilege/status fields unsafe for default mass-assignment
        $internalOnly = ['role', 'status'];
        $scenarios[self::SCENARIO_DEFAULT] = array_map(function ($attr) use ($internalOnly) {
            return in_array($attr, $internalOnly, true) ? '!' . $attr : $attr;
        }, $defaultAttrs);
        return $scenarios;
    }

    public function rules()
    {
        return [
            [['username', 'email'], 'required'],
            [['status'], 'integer'],
            [['username'], 'string', 'max' => 100],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 150],
            [['role'], 'string', 'max' => 30],
            [['username'], 'unique'],
            [['email'], 'unique'],
        ];
    }

    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return null;
    }

    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username, 'status' => self::STATUS_ACTIVE]);
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey()
    {
        return $this->auth_key;
    }

    public function validateAuthKey($authKey)
    {
        $stored = (string)$this->getAuthKey();
        if ($stored === '' || !is_string($authKey) || $authKey === '') {
            return false;
        }
        return Yii::$app->security->compareString($stored, $authKey);
    }

    public function validatePassword($password)
    {
        if (empty($this->password_hash) || !is_string($password)) {
            return false;
        }
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }
}
