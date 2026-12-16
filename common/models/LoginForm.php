<?php

namespace common\models;

use Yii;
use yii\base\Model;
use common\components\SecurityHelper;

/**
 * Login form
 */
class LoginForm extends Model
{
    public $username;
    public $password;
    public $rememberMe = true;

    private $_user;


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required'],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
        ];
    }

    private function getRateLimitBucket(): string
    {
        $ip = (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request)
            ? (Yii::$app->request->userIP ?: 'unknown')
            : 'cli';
        return 'login:' . $ip . ':' . strtolower(trim((string)$this->username));
    }

    private function getIpRateLimitBucket(): string
    {
        $ip = (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request)
            ? (Yii::$app->request->userIP ?: 'unknown')
            : 'cli';
        return 'login_ip:' . $ip;
    }

    /**
     * Validates the password with server-side brute-force rate limiting.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            if (!SecurityHelper::checkRateLimit($this->getIpRateLimitBucket(), 30, 300)) {
                $this->addError($attribute, 'Terlalu banyak percobaan login dari perangkat ini. Silakan coba lagi dalam 5 menit.');
                return;
            }
            if (!SecurityHelper::checkRateLimit($this->getRateLimitBucket(), 10, 300)) {
                $this->addError($attribute, 'Terlalu banyak percobaan login gagal. Silakan tunggu 5 menit sebelum mencoba lagi.');
                return;
            }

            $user = $this->getUser();
            if (!$user || !$user->validatePassword($this->password)) {
                $this->addError($attribute, 'Incorrect username or password.');
            }
        }
    }

    /**
     * Logs in a user using the provided username and password.
     *
     * @return bool whether the user is logged in successfully
     */
    public function login()
    {
        if ($this->validate()) {
            SecurityHelper::clearRateLimit($this->getRateLimitBucket());
            $user = $this->getUser();
            
            // IKAT SESI LOGIN SECARA KETAT KE TENANT AKTIF (ANTI-KEBOCORAN ROLE SAAS)
            $activeTenant = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager->getActiveTenant() : null;
            $tenantCode = $activeTenant ? $activeTenant->code : 'darulhikmah';
            $tenantId = $activeTenant ? $activeTenant->id : 1;

            if (Yii::$app->has('session')) {
                Yii::$app->session->set('__auth_tenant_code', $tenantCode);
                Yii::$app->session->set('__auth_tenant_id', $tenantId);
            }

            return Yii::$app->user->login($user, $this->rememberMe ? 3600 * 24 * 30 : 0);
        }

        return false;
    }

    /**
     * Finds user by [[username]]
     *
     * @return User|null
     */
    protected function getUser()
    {
        if ($this->_user === null) {
            $this->_user = User::findByUsername($this->username);
        }

        return $this->_user;
    }
}
