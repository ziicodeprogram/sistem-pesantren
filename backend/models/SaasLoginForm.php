<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use common\components\SecurityHelper;
use common\models\saas\SaasAdmin;
use common\models\saas\SaasAuditLog;

/**
 * SaasLoginForm - Form Login Khusus Super Admin Platform Cendekia SaaS
 * Terpisah 100% dari form login SIAKAD Darul Hikmah / Tenant
 */
class SaasLoginForm extends Model
{
    public $username;
    public $password;
    public $rememberMe = true;

    private $_saasAdmin;

    public function rules()
    {
        return [
            [['username', 'password'], 'required', 'message' => '{attribute} wajib diisi.'],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'username' => 'Username Super Admin',
            'password' => 'Kata Sandi',
            'rememberMe' => 'Ingat Saya di Perangkat Ini',
        ];
    }

    private function getRateLimitBucket(): string
    {
        $ip = (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request)
            ? (Yii::$app->request->userIP ?: 'unknown')
            : 'cli';
        return 'saas_login:' . $ip . ':' . strtolower(trim((string)$this->username));
    }

    private function getIpRateLimitBucket(): string
    {
        $ip = (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request)
            ? (Yii::$app->request->userIP ?: 'unknown')
            : 'cli';
        return 'saas_login_ip:' . $ip;
    }

    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            if (!SecurityHelper::checkRateLimit($this->getIpRateLimitBucket(), 20, 300)) {
                $this->addError($attribute, 'Terlalu banyak percobaan login dari alamat IP ini. Silakan tunggu 5 menit.');
                return;
            }
            if (!SecurityHelper::checkRateLimit($this->getRateLimitBucket(), 10, 300)) {
                $this->addError($attribute, 'Terlalu banyak percobaan login gagal. Silakan coba lagi dalam 5 menit.');
                return;
            }

            $admin = $this->getSaasAdmin();
            if (!$admin || !$admin->validatePassword($this->password)) {
                $this->addError($attribute, 'Username atau kata sandi Super Admin tidak sesuai.');
            }
        }
    }

    public function login()
    {
        if ($this->validate()) {
            SecurityHelper::clearRateLimit($this->getRateLimitBucket());
            $admin = $this->getSaasAdmin();
            $logged = Yii::$app->saasAdmin->login($admin, $this->rememberMe ? 3600 * 24 * 30 : 0);
            if ($logged) {
                SaasAuditLog::log('SAAS_ADMIN_LOGIN', "Super Admin '{$admin->username}' login ke panel platform SaaS.", null, null, $admin->id);
            }
            return $logged;
        }
        return false;
    }

    protected function getSaasAdmin()
    {
        if ($this->_saasAdmin === null) {
            $this->_saasAdmin = SaasAdmin::findByUsername($this->username);
        }
        return $this->_saasAdmin;
    }
}
