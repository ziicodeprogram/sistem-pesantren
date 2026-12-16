<?php

namespace common\models;

use Yii;
use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * User model
 *
 * @property integer $id
 * @property string $username
 * @property string $password_hash
 * @property string $password_reset_token
 * @property string $verification_token
 * @property string $email
 * @property string $foto
 * @property string $auth_key
 * @property integer $status
 * @property integer $created_at
 * @property integer $updated_at
 * @property string $role
 * @property integer $unit_id
 * @property integer $guru_id
 */
class User extends ActiveRecord implements IdentityInterface
{
    public $new_password;

    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 9;
    const STATUS_ACTIVE = 10;

    const SCENARIO_CREATE = 'create';
    const SCENARIO_ADMIN_UPDATE = 'admin_update';
    const SCENARIO_PROFILE = 'profile';

    /**
     * Explicit list of valid roles in the system (prevents arbitrary role injection).
     */
    public static function allowedRoles(): array
    {
        return [
            '1', 'superadmin', 'admin', 'pengasuh',
            'admin_1', 'admin_2', 'admin_3', 'admin_4', 'admin_5', 'admin_6', 'admin_pondok', 'admin_madin',
            'bendahara_pusat', 'bendahara', 'bendahara_1', 'bendahara_2', 'bendahara_3', 'bendahara_4', 'bendahara_5', 'bendahara_6', 'bendahara_madin', 'bendahara_pondok',
            'kepala', 'kepala_madrasah', 'kepala_unit',
            'guru', 'kasir', 'editor_web',
            'keamanan', 'petugas_keamanan', 'kamtib',
            'petugas_asrama', 'petugas_komplek', 'dapur', 'piket_asrama', 'uks', 'kesehatan',
            'walisantri', 'wali', 'santri', '2',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%user}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     * Strict scenario isolation:
     * - SCENARIO_PROFILE only allows editing email & new_password (NEVER role, status, unit_id, guru_id, foto)
     * - Default scenario excludes privileged attributes from accidental mass-assignment
     * - SCENARIO_CREATE / SCENARIO_ADMIN_UPDATE allow authorized admin user management
     */
    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $scenarios[self::SCENARIO_PROFILE] = ['email', 'new_password'];
        $scenarios[self::SCENARIO_CREATE] = ['username', 'email', 'role', 'unit_id', 'guru_id', 'status', 'new_password'];
        $scenarios[self::SCENARIO_ADMIN_UPDATE] = ['username', 'email', 'role', 'unit_id', 'guru_id', 'status', 'new_password'];
        $scenarios[self::SCENARIO_DEFAULT] = ['username', 'email', 'new_password'];
        return $scenarios;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            ['status', 'default', 'value' => self::STATUS_ACTIVE, 'on' => [self::SCENARIO_CREATE, self::SCENARIO_ADMIN_UPDATE]],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED], 'on' => [self::SCENARIO_CREATE, self::SCENARIO_ADMIN_UPDATE]],

            [['username'], 'required', 'message' => 'Username tidak boleh kosong!'],
            [['username'], 'string', 'max' => 255],
            [['username'], 'unique', 'message' => 'Username ini sudah dipakai orang lain.'],

            [['email'], 'trim'],
            [['email'], 'email', 'message' => 'Format email tidak valid.'],
            [['email'], 'string', 'max' => 255],
            [['email'], 'unique', 'message' => 'Email ini sudah terdaftar.'],

            // Role, unit_id, guru_id ONLY assignable in admin create/update scenarios
            [['role'], 'string', 'max' => 50, 'on' => [self::SCENARIO_CREATE, self::SCENARIO_ADMIN_UPDATE]],
            [['role'], 'validateRoleValue', 'on' => [self::SCENARIO_CREATE, self::SCENARIO_ADMIN_UPDATE]],
            [['guru_id', 'unit_id'], 'integer', 'on' => [self::SCENARIO_CREATE, self::SCENARIO_ADMIN_UPDATE]],

            // Password validation (minimum 8 chars for new passwords)
            [['new_password'], 'string', 'min' => 8, 'tooShort' => 'Password baru minimal 8 karakter.'],
            [['new_password'], 'required', 'on' => self::SCENARIO_CREATE],
        ];
    }

    /**
     * Validates role against known patterns (explicit roles or admin_<id>/bendahara_<id>).
     */
    public function validateRoleValue($attribute): void
    {
        $val = strtolower(trim((string)$this->$attribute));
        if ($val === '') {
            return;
        }
        if (in_array($val, self::allowedRoles(), true)) {
            return;
        }
        if (preg_match('/^(admin|bendahara)_[0-9]+$/', $val)) {
            return;
        }
        $this->addError($attribute, 'Role pengguna tidak valid.');
    }

    // ==========================================================
    // CENTRALIZED ROLE & AUTHORIZATION HELPERS
    // ==========================================================

    public function getRoleLower(): string
    {
        return strtolower(trim((string)$this->role));
    }

    /**
     * Returns true for institution-level SuperAdmin / Admin ('1', 'admin', 'superadmin').
     */
    public function isSuperAdmin(): bool
    {
        $r = $this->getRoleLower();
        return in_array($r, ['1', 'admin', 'superadmin'], true);
    }

    /**
     * Static helper for current logged-in web user.
     */
    public static function currentIsSuperAdmin(): bool
    {
        if (!Yii::$app->has('user') || Yii::$app->user->isGuest) {
            return false;
        }
        $identity = Yii::$app->user->identity;
        return ($identity instanceof self) && $identity->isSuperAdmin();
    }

    public function isPengasuh(): bool
    {
        return $this->getRoleLower() === 'pengasuh';
    }

    public function isUnitAdmin(): bool
    {
        $r = $this->getRoleLower();
        return strpos($r, 'admin_') === 0;
    }

    public function isBendaharaPusat(): bool
    {
        $r = $this->getRoleLower();
        return in_array($r, ['bendahara_pusat', 'bendahara'], true);
    }

    public function isBendaharaUnit(): bool
    {
        $r = $this->getRoleLower();
        return strpos($r, 'bendahara_') === 0 && !$this->isBendaharaPusat();
    }

    public function isBendahara(): bool
    {
        return $this->isBendaharaPusat() || $this->isBendaharaUnit();
    }

    public function isPusatFinance(): bool
    {
        return $this->isSuperAdmin() || $this->isBendaharaPusat();
    }

    public function isGuru(): bool
    {
        return $this->getRoleLower() === 'guru';
    }

    public function isKasir(): bool
    {
        return $this->getRoleLower() === 'kasir';
    }

    public function isEditorWeb(): bool
    {
        return $this->getRoleLower() === 'editor_web';
    }

    public function isKeamanan(): bool
    {
        return in_array($this->getRoleLower(), ['keamanan', 'petugas_keamanan', 'kamtib'], true);
    }

    public function isPetugasAsrama(): bool
    {
        return in_array($this->getRoleLower(), ['petugas_asrama', 'piket_asrama', 'petugas_komplek'], true);
    }

    public function isDapur(): bool
    {
        return $this->getRoleLower() === 'dapur';
    }

    public function isUks(): bool
    {
        return in_array($this->getRoleLower(), ['uks', 'kesehatan'], true);
    }

    public function isKepala(): bool
    {
        return in_array($this->getRoleLower(), ['kepala', 'kepala_madrasah', 'kepala_unit'], true);
    }

    public function isWali(): bool
    {
        $r = $this->getRoleLower();
        if (in_array($r, ['', '2', 'wali', 'walisantri', 'santri'], true)) {
            return true;
        }
        return !$this->isSuperAdmin()
            && !$this->isPengasuh()
            && !$this->isUnitAdmin()
            && !$this->isBendahara()
            && !$this->isKepala()
            && !$this->isGuru()
            && !$this->isKasir()
            && !$this->isEditorWeb()
            && !$this->isKeamanan()
            && !$this->isPetugasAsrama()
            && !$this->isDapur()
            && !$this->isUks();
    }

    /**
     * Returns true when the account is a student-only ('santri') account
     * rather than a parent/guardian ('walisantri'/'wali').
     */
    public function isSantriOnly(): bool
    {
        return $this->getRoleLower() === 'santri';
    }

    /**
     * Checks if user has any of the listed roles (case-insensitive, supports 'superadmin' matching '1'/'admin').
     */
    public function hasAnyRole(array $roles): bool
    {
        $r = $this->getRoleLower();
        foreach ($roles as $allowed) {
            $a = strtolower(trim((string)$allowed));
            if ($a === 'superadmin' && $this->isSuperAdmin()) {
                return true;
            }
            if ($a === 'admin_*' && $this->isUnitAdmin()) {
                return true;
            }
            if ($a === 'bendahara_*' && $this->isBendaharaUnit()) {
                return true;
            }
            if ($r === $a) {
                return true;
            }
        }
        return false;
    }

    /**
     * Resolves Unit Pendidikan ID for Pesantren/Madin dynamically instead of assuming ID=3 on all tenants.
     */
    public static function resolvePesantrenUnitId(): int
    {
        static $cache = [];
        $dbKey = Yii::$app->has('db') ? (string)Yii::$app->db->dsn : 'default';
        if (isset($cache[$dbKey])) {
            return $cache[$dbKey];
        }
        try {
            $id = (new \yii\db\Query())
                ->select('id')
                ->from('{{%unit_pendidikan}}')
                ->where(['or', ['ilike', 'nama_unit', 'madin'], ['ilike', 'nama_unit', 'diniyah'], ['ilike', 'nama_unit', 'pondok'], ['ilike', 'nama_unit', 'pesantren']])
                ->orderBy(['id' => SORT_ASC])
                ->scalar();
            if ($id) {
                return $cache[$dbKey] = (int)$id;
            }
        } catch (\Throwable $e) {
        }
        return $cache[$dbKey] = 3;
    }

    // ==========================================================
    // RELASI
    // ==========================================================

    public function getGuru()
    {
        return $this->hasOne(Guru::class, ['id' => 'guru_id']);
    }

    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    // ==========================================================
    // IDENTITY INTERFACE & AUTHENTICATION
    // ==========================================================

    public static function findIdentity($id)
    {
        // Multi-tenant session identity lock (izinkan restorasi auto-login cookie saat sesi PHP baru/kosong;
        // TenantAccessGuard akan memverifikasi auth_key di DB tenant aktif sebelum memulihkan __auth_tenant_code)
        if (Yii::$app->has('tenantManager')) {
            $activeTenant = Yii::$app->tenantManager->getActiveTenant();
            if ($activeTenant) {
                $sessionTenant = Yii::$app->has('session') ? Yii::$app->session->get('__auth_tenant_code') : null;
                if (!empty($sessionTenant) && $sessionTenant !== $activeTenant->code) {
                    return null;
                }
            }
        }

        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        throw new NotSupportedException('"findIdentityByAccessToken" is not implemented.');
    }

    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username, 'status' => self::STATUS_ACTIVE]);
    }

    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }
        return static::findOne([
            'password_reset_token' => $token,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    public static function findByVerificationToken($token)
    {
        return static::findOne([
            'verification_token' => $token,
            'status' => self::STATUS_INACTIVE,
        ]);
    }

    public static function isPasswordResetTokenValid($token): bool
    {
        if (empty($token)) {
            return false;
        }
        $timestamp = (int)substr($token, strrpos($token, '_') + 1);
        $expire = Yii::$app->params['user.passwordResetTokenExpire'] ?? 3600;
        return $timestamp + $expire >= time();
    }

    public function getId()
    {
        return $this->getPrimaryKey();
    }

    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * Timing-safe auth_key validation rejecting empty/null keys (CWE-208).
     */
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

    public function generatePasswordResetToken()
    {
        $this->password_reset_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    public function removePasswordResetToken()
    {
        $this->password_reset_token = null;
    }

    /**
     * Generates email verification token (fixes SignupForm crash BUG-11).
     */
    public function generateEmailVerificationToken()
    {
        $this->verification_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Automatically detects Unit ID mapped to user's role.
     * - Returns null ONLY for SuperAdmin, Pengasuh, Bendahara Pusat, and Kasir (global read/scan roles)
     * - Returns positive int (> 0) for unit-scoped admins/treasurers/pesantren staff
     * - Returns -1 for non-unit-admin roles (guru, walisantri, santri, editor_web)
     */
    public function getMappedUnitId()
    {
        $roleLower = $this->getRoleLower();

        if ($this->isSuperAdmin() || $this->isPengasuh() || $this->isKasir() || $this->isBendaharaPusat()) {
            return null;
        }

        // Petugas Asrama / Dapur / Keamanan / Madin / Pondok -> Pesantren/Madin unit
        if (in_array($roleLower, ['petugas_asrama', 'dapur', 'keamanan', 'petugas_keamanan', 'kamtib', 'piket_asrama', 'uks', 'kesehatan', 'admin_pondok', 'admin_madin', 'bendahara_madin', 'bendahara_pondok'], true)) {
            return !empty($this->unit_id) ? (int)$this->unit_id : self::resolvePesantrenUnitId();
        }

        if (preg_match('/^admin_([0-9]+)$/', $roleLower, $m)) {
            return (int)$m[1];
        }

        if (preg_match('/^bendahara_([0-9]+)$/', $roleLower, $m)) {
            return (int)$m[1];
        }

        if (!empty($this->unit_id)) {
            return (int)$this->unit_id;
        }

        return -1;
    }

    /**
     * Mengambil URL Logo Pesantren aktif (cached per-request & per-tenant).
     */
    public static function getPesantrenLogoUrl()
    {
        static $reqCache = [];
        $tenantKey = (Yii::$app->has('tenantManager') && Yii::$app->tenantManager->getActiveTenant())
            ? Yii::$app->tenantManager->getActiveTenant()->code
            : 'default';
        if (array_key_exists($tenantKey, $reqCache)) {
            return $reqCache[$tenantKey];
        }

        // 1. Prioritas: Logo dari konfigurasi tenant SaaS jika ada
        try {
            if (Yii::$app->has('tenantManager')) {
                $tenant = Yii::$app->tenantManager->getActiveTenant();
                if ($tenant && !empty($tenant->logo_url)) {
                    return $reqCache[$tenantKey] = $tenant->logo_url;
                }
            }
        } catch (\Throwable $e) {
        }

        // 2. Fallback: wp_postmeta (jika tabel tersedia)
        try {
            $db = Yii::$app->db;
            $metaLogo = (new \yii\db\Query())
                ->select(['pm.meta_value'])
                ->from('wp_postmeta pm')
                ->innerJoin('wp_posts p', 'pm.post_id = p.id')
                ->where(['pm.meta_key' => 'logo_pesantren'])
                ->andWhere(['p.post_name' => ['pengaturan-landing-page', 'pengaturan-profil']])
                ->andWhere(['!=', 'pm.meta_value', ''])
                ->orderBy(['pm.meta_id' => SORT_DESC])
                ->scalar($db);

            if (!empty($metaLogo) && trim($metaLogo) !== '') {
                $metaLogo = trim($metaLogo);
                if (preg_match('#^https?://#i', $metaLogo)) {
                    return $reqCache[$tenantKey] = $metaLogo;
                }
                $localUrl = static::resolveLocalLogoUrl($metaLogo);
                if ($localUrl) {
                    return $reqCache[$tenantKey] = $localUrl;
                }
            }
        } catch (\Throwable $e) {
        }

        // 3. Fallback: foto profil SuperAdmin
        try {
            $admin = static::find()
                ->where(['role' => ['superadmin', 'admin', '1']])
                ->andWhere(['and', ['IS NOT', 'foto', null], ['!=', 'foto', '']])
                ->orderBy(['id' => SORT_ASC])
                ->one();

            if ($admin && !empty($admin->foto)) {
                $localUrl = static::resolveLocalLogoUrl($admin->foto);
                if ($localUrl) {
                    return $reqCache[$tenantKey] = $localUrl;
                }
            }
        } catch (\Throwable $e) {
        }

        return $reqCache[$tenantKey] = null;
    }

    /**
     * Resolusi URL lokal untuk file logo dengan sanitasi basename() (SEC-43).
     */
    public static function resolveLocalLogoUrl($filename)
    {
        if (empty($filename)) {
            return null;
        }
        $filename = basename(str_replace('\\', '/', (string)$filename));
        if ($filename === '' || $filename === '.' || $filename === '..') {
            return null;
        }

        $baseUrl = (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request)
            ? (string)Yii::$app->request->baseUrl
            : '';

        $baseDir = dirname(dirname(__DIR__));
        $frontendCmsPath = $baseDir . '/frontend/web/uploads/cms/' . $filename;
        $frontendProfilePath = $baseDir . '/frontend/web/uploads/profile/' . $filename;
        $backendProfilePath = $baseDir . '/backend/web/uploads/profile/' . $filename;

        $isBackend = (strpos($baseUrl, 'backend') !== false || Yii::$app->id === 'app-backend');

        if ($isBackend) {
            if (is_file($backendProfilePath)) {
                return $baseUrl . '/uploads/profile/' . rawurlencode($filename);
            }
            if (is_file($frontendCmsPath)) {
                $fUrl = str_replace('/backend/web', '/frontend/web', $baseUrl);
                return $fUrl . '/uploads/cms/' . rawurlencode($filename);
            }
            if (is_file($frontendProfilePath)) {
                $fUrl = str_replace('/backend/web', '/frontend/web', $baseUrl);
                return $fUrl . '/uploads/profile/' . rawurlencode($filename);
            }
            return null;
        } else {
            if (is_file($frontendCmsPath)) {
                return $baseUrl . '/uploads/cms/' . rawurlencode($filename);
            }
            if (is_file($frontendProfilePath)) {
                return $baseUrl . '/uploads/profile/' . rawurlencode($filename);
            }
            if (is_file($backendProfilePath)) {
                $bUrl = str_replace('/frontend/web', '/backend/web', $baseUrl);
                return $bUrl . '/uploads/profile/' . rawurlencode($filename);
            }
            return null;
        }
    }

    /**
     * Mengambil Nama & Subnama Pesantren untuk Brand Header (cached per-request & per-tenant).
     */
    public static function getPesantrenBrand()
    {
        static $reqCache = [];
        $tenantKey = (Yii::$app->has('tenantManager') && Yii::$app->tenantManager->getActiveTenant())
            ? Yii::$app->tenantManager->getActiveTenant()->code
            : 'default';
        if (isset($reqCache[$tenantKey])) {
            return $reqCache[$tenantKey];
        }

        $default = [
            'nama' => 'DARUL HIKMAH KYAI ABDAN',
            'subnama' => 'PONDOK PESANTREN • MAGELANG',
            'full' => 'Pondok Pesantren Darul Hikmah Kyai Abdan',
        ];

        try {
            if (Yii::$app->has('tenantManager')) {
                $tenant = Yii::$app->tenantManager->getActiveTenant();
                if ($tenant && !empty($tenant->name)) {
                    if ($tenant->code === 'darulhikmah') {
                        $cleanFull = trim(preg_replace('/\s*\/\s*yaspi\s*pakis/i', '', (string)$tenant->name));
                        $default['full'] = $cleanFull ?: 'Pondok Pesantren Darul Hikmah Kyai Abdan';
                    } else {
                        $default['nama'] = strtoupper($tenant->name);
                        $sub = !empty($tenant->subdomain) ? strtoupper($tenant->subdomain) : strtoupper($tenant->code ?? 'SIAKAD');
                        $default['subnama'] = $sub . ' • SISTEM PESANTREN';
                        $default['full'] = $tenant->name;
                        return $reqCache[$tenantKey] = $default;
                    }
                }
            }

            $db = Yii::$app->db;
            $rows = (new \yii\db\Query())
                ->select(['pm.meta_key', 'pm.meta_value'])
                ->from('wp_postmeta pm')
                ->innerJoin('wp_posts p', 'pm.post_id = p.id')
                ->where(['pm.meta_key' => ['brand_nama_pesantren', 'brand_subnama_pesantren']])
                ->andWhere(['p.post_name' => 'pengaturan-landing-page'])
                ->all($db);

            foreach ($rows as $r) {
                if ($r['meta_key'] === 'brand_nama_pesantren' && !empty($r['meta_value'])) {
                    $default['nama'] = strtoupper(trim($r['meta_value']));
                }
                if ($r['meta_key'] === 'brand_subnama_pesantren' && !empty($r['meta_value'])) {
                    $default['subnama'] = strtoupper(trim($r['meta_value']));
                }
            }
            if (!empty($rows)) {
                $default['full'] = ucwords(strtolower($default['nama'])) . ' ' . ucwords(strtolower(explode('•', $default['subnama'])[0]));
            }
        } catch (\Throwable $e) {
        }

        return $reqCache[$tenantKey] = $default;
    }
}
