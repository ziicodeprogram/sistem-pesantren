<?php

namespace common\components\tenant;

use Yii;
use yii\base\Component;
use yii\base\BootstrapInterface;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\ServiceUnavailableHttpException;
use common\models\saas\SaasTenant;
use common\models\saas\SaasPlan;

/**
 * TenantManager - Inti Arsitektur Multi-Tenant Cendekia
 * 
 * Bertanggung jawab atas:
 * 1. Resolusi Tenant di sisi server berdasarkan HTTP Host (subdomain / custom domain)
 * 2. Konfigurasi koneksi database dinamis per-tenant
 * 3. Enforcing kuota paket (Unit, Santri, Akun Pengguna) & Entitlement Fitur
 * 4. Isolasi direktori media & upload berkas per-tenant
 */
class TenantManager extends Component implements BootstrapInterface
{
    /**
     * @var string Domain utama platform SaaS Cendekia
     */
    public $mainDomain = 'cendekia.id';

    /**
     * @var string Kode tenant fallback default saat diakses di localhost/dev
     */
    public $defaultTenantCode = 'darulhikmah';

    /**
     * @var string Nama database pusat SaaS (tempat tabel saas_* disimpan)
     */
    public $centralDbName = 'sistem_pesantren';

    /**
     * @var \yii\db\Connection|null
     */
    private $_centralDb = null;

    /**
     * @var bool Apakah mengaktifkan auto-switch koneksi DB saat bootstrap
     */
    public $autoSwitchConnection = true;

    /**
     * @var SaasTenant|null Tenant yang sedang aktif untuk request ini
     */
    private $_activeTenant = null;

    /**
     * @var bool Apakah request ini ditujukan ke host platform (bukan tenant)
     */
    private $_isPlatformHost = false;

    /**
     * Mendapatkan koneksi ke database pusat SaaS secara konsisten
     *
     * @return \yii\db\Connection
     */
    public function getCentralDb()
    {
        if (Yii::$app->has('saasDb')) {
            return Yii::$app->get('saasDb');
        }

        if ($this->_centralDb === null) {
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $port = (int)(getenv('DB_PORT') ?: 5432);
            $dbName = getenv('DB_NAME') ?: $this->centralDbName;
            $username = getenv('DB_USER') ?: (Yii::$app->has('db') ? Yii::$app->db->username : 'postgres');
            $password = getenv('DB_PASS');
            if ($password === false || $password === '') {
                $password = Yii::$app->has('db') ? (string)Yii::$app->db->password : '';
            }

            $sslMode = getenv('DB_SSLMODE') ?: '';
            $this->_centralDb = new \yii\db\Connection([
                'dsn' => sprintf('pgsql:host=%s;port=%d;dbname=%s%s', $host, $port, $dbName, $sslMode !== '' ? ';sslmode=' . $sslMode : ''),
                'username' => $username,
                'password' => (string)$password,
                'charset' => 'utf8',
                'attributes' => [
                    \PDO::ATTR_TIMEOUT => 10,
                ],
            ]);
            $this->_centralDb->open();
        }

        return $this->_centralDb;
    }

    /**
     * Bootstraping TenantManager saat aplikasi dimulai
     *
     * @param \yii\base\Application $app
     */
    public function bootstrap($app)
    {
        // Hanya jalankan resolusi pada Web Application
        if ($app instanceof \yii\web\Application) {
            $this->resolveTenant($app->request);
        }
    }

    /**
     * Melakukan resolusi tenant berdasarkan request
     *
     * @param \yii\web\Request $request
     * @return SaasTenant|null
     */
    public function resolveTenant($request)
    {
        $host = '';
        try {
            $host = strtolower(trim((string)$request->getHostName()));
        } catch (\Throwable $e) {
            $host = 'localhost';
        }

        // Port stripping jika ada (misal: localhost:8080 -> localhost)
        if (strpos($host, ':') !== false) {
            $host = explode(':', $host)[0];
        }

        // 1. Cek Custom Domain Terdaftar & Aktif
        $tenantByCustom = SaasTenant::find()
            ->where(['custom_domain' => $host, 'custom_domain_status' => 'active'])
            ->andWhere(['!=', 'status', SaasTenant::STATUS_TERMINATED])
            ->one();

        if ($tenantByCustom) {
            $this->assertTenantOperational($tenantByCustom);
            $this->setActiveTenant($tenantByCustom);
            return $tenantByCustom;
        }

        // 2. Cek Subdomain Cendekia (misal: darulhikmah.cendekia.id atau darulhikmah.localhost)
        $subdomain = $this->extractSubdomain($host);
        if ($subdomain && !in_array($subdomain, ['www', 'app', 'saas', 'api', 'admin'], true)) {
            $tenantBySubdomain = SaasTenant::find()
                ->where(['subdomain' => $subdomain])
                ->andWhere(['!=', 'status', SaasTenant::STATUS_TERMINATED])
                ->one();

            if ($tenantBySubdomain) {
                $this->assertTenantOperational($tenantBySubdomain);
                $this->setActiveTenant($tenantBySubdomain);
                return $tenantBySubdomain;
            }
        }

        // 3 & 4. Header / Query / Session Override HANYA diizinkan pada lingkungan development lokal
        $allowLocalOverride = (defined('YII_ENV_DEV') && YII_ENV_DEV) && $this->isLocalEnvironment($host);
        if ($allowLocalOverride) {
            $headerTenant = $request->headers->get('X-Tenant-Code');
            if (!empty($headerTenant) && is_string($headerTenant)) {
                $tenantByHeader = SaasTenant::find()
                    ->where(['code' => strtolower(trim($headerTenant))])
                    ->andWhere(['!=', 'status', SaasTenant::STATUS_TERMINATED])
                    ->one();
                if ($tenantByHeader) {
                    $this->assertTenantOperational($tenantByHeader);
                    $this->setActiveTenant($tenantByHeader);
                    return $tenantByHeader;
                }
            }

            $paramTenant = $request->get('tenant') ?? $request->get('__tenant') ?? $request->get('tenant_code');
            if (!empty($paramTenant) && is_string($paramTenant)) {
                $tenantByParam = SaasTenant::find()
                    ->where(['code' => strtolower(trim($paramTenant))])
                    ->andWhere(['!=', 'status', SaasTenant::STATUS_TERMINATED])
                    ->one();
                if ($tenantByParam) {
                    $this->assertTenantOperational($tenantByParam);
                    $this->setActiveTenant($tenantByParam);
                    if (Yii::$app->has('session')) {
                        Yii::$app->session->set('__active_tenant_code', $tenantByParam->code);
                    }
                    return $tenantByParam;
                }
            } elseif (Yii::$app->has('session') && Yii::$app->session->has('__active_tenant_code')) {
                $sessionCode = Yii::$app->session->get('__active_tenant_code');
                if (!empty($sessionCode) && is_string($sessionCode)) {
                    $tenantBySession = SaasTenant::find()
                        ->where(['code' => strtolower(trim($sessionCode))])
                        ->andWhere(['!=', 'status', SaasTenant::STATUS_TERMINATED])
                        ->one();
                    if ($tenantBySession) {
                        $this->assertTenantOperational($tenantBySession);
                        $this->setActiveTenant($tenantBySession);
                        return $tenantBySession;
                    }
                }
            }
        }

        // 5. Cek Domain Utama Platform (cendekia.id, app.cendekia.id)
        if ($host === $this->mainDomain || $host === 'app.' . $this->mainDomain) {
            $this->_isPlatformHost = true;
            return null;
        }

        // 6. Fallback Default untuk Lingkungan Development Lokal (localhost / 127.0.0.1)
        if ($this->isLocalEnvironment($host)) {
            $defaultTenant = SaasTenant::find()
                ->where(['code' => $this->defaultTenantCode])
                ->andWhere(['in', 'status', [SaasTenant::STATUS_ACTIVE, SaasTenant::STATUS_TRIAL]])
                ->one();

            if ($defaultTenant) {
                $this->setActiveTenant($defaultTenant);
                return $defaultTenant;
            }
        }

        return null;
    }

    /**
     * Memastikan tenant berada pada status operasional yang diizinkan (active atau trial).
     *
     * @param SaasTenant $tenant
     * @throws ForbiddenHttpException|ServiceUnavailableHttpException
     */
    protected function assertTenantOperational(SaasTenant $tenant): void
    {
        if (in_array($tenant->status, [SaasTenant::STATUS_ACTIVE, SaasTenant::STATUS_TRIAL], true)) {
            return;
        }
        if ($tenant->status === SaasTenant::STATUS_PROVISIONING) {
            throw new ServiceUnavailableHttpException('Layanan tenant sedang dalam proses aktivasi. Silakan coba beberapa saat lagi.');
        }
        throw new ForbiddenHttpException('Akses tenant tidak aktif, kedaluwarsa, atau sedang ditangguhkan.');
    }

    /**
     * Menetapkan tenant aktif dan menghubungkan database operasional
     *
     * @param SaasTenant $tenant
     */
    public function setActiveTenant(SaasTenant $tenant)
    {
        // PERLINDUNGAN SESI MULTI-TENANT: Putus sesi login SEBELUM mengubah _activeTenant
        if (Yii::$app->has('session') && Yii::$app->session->has('__auth_tenant_code')) {
            $prevTenant = Yii::$app->session->get('__auth_tenant_code');
            if ($prevTenant !== $tenant->code) {
                if (Yii::$app->has('user') && !Yii::$app->user->isGuest) {
                    Yii::$app->user->logout(true);
                }
                if (Yii::$app->session->getIsActive()) {
                    Yii::$app->session->remove('__auth_tenant_code');
                    Yii::$app->session->remove('__auth_tenant_id');
                }
            }
        }

        $this->_activeTenant = $tenant;
        Yii::$app->params['activeTenant'] = $tenant;

        // Atur alias upload path terisolasi per tenant
        $safeCode = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$tenant->code);
        $tenantUploadPath = Yii::getAlias('@backend/web/uploads/tenants/' . $safeCode);
        if (!is_dir($tenantUploadPath)) {
            FileHelper::createDirectory($tenantUploadPath, 0755, true);
        }
        Yii::setAlias('@tenantUploads', $tenantUploadPath);

        // Ganti koneksi database utama ke database tenant jika diizinkan
        if ($this->autoSwitchConnection && !empty($tenant->db_name)) {
            $this->switchDbConnection($tenant);
        }
    }

    /**
     * Mengalihkan komponen Yii::$app->db ke database tenant
     *
     * @param SaasTenant $tenant
     */
    public function switchDbConnection(SaasTenant $tenant)
    {
        $db = Yii::$app->db;
        $targetDbName = (string)$tenant->db_name;

        // Cek exact match nama database pada DSN agar tidak tertipu substring
        $currentDbName = null;
        if (preg_match('/\bdbname=([^;]+)(?:;|$)/', (string)$db->dsn, $matches)) {
            $currentDbName = $matches[1];
        }
        if ($currentDbName === $targetDbName) {
            return;
        }

        if ($db->isActive) {
            $db->close();
        }

        $host = $tenant->db_host ?: (getenv('DB_HOST') ?: '127.0.0.1');
        $port = (int)($tenant->db_port ?: (getenv('DB_PORT') ?: 5432));
        $sslMode = getenv('DB_SSLMODE') ?: '';
        $db->dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s%s', $host, $port, $targetDbName, $sslMode !== '' ? ';sslmode=' . $sslMode : '');
        $db->username = $tenant->db_username ?: (getenv('DB_USER') ?: 'postgres');
        $db->password = $tenant->getDecryptedPassword();
        $db->charset = 'utf8';

        try {
            $db->open();
        } catch (\Throwable $e) {
            Yii::error("Gagal menghubungkan ke database tenant [{$tenant->code}]: " . $e->getMessage(), __METHOD__);
            throw new ServiceUnavailableHttpException('Layanan database tenant sedang tidak tersedia. Silakan coba beberapa saat lagi.');
        }
    }

    /**
     * Mengembalikan tenant yang sedang aktif
     *
     * @return SaasTenant|null
     */
    public function getActiveTenant()
    {
        return $this->_activeTenant;
    }

    /**
     * Memeriksa apakah request ditujukan ke landing page / host platform
     *
     * @return bool
     */
    public function isPlatformHost()
    {
        return $this->_isPlatformHost;
    }

    /**
     * Memeriksa apakah tenant diizinkan menambah unit sekolah baru (Enforcement Limit)
     *
     * @return bool
     */
    public function canAddUnit()
    {
        if (!$this->_activeTenant) {
            if (!$this->_isPlatformHost && (Yii::$app instanceof \yii\web\Application)) {
                return false;
            }
            return true;
        }
        if (!$this->_activeTenant->plan) {
            return false;
        }

        $currentUnits = (int)Yii::$app->db->createCommand("SELECT COUNT(*) FROM unit_pendidikan")->queryScalar();
        return $currentUnits < $this->_activeTenant->plan->max_units;
    }

    /**
     * Memeriksa apakah tenant diizinkan menambah santri baru (Enforcement Limit)
     *
     * @return bool
     */
    public function canAddStudent()
    {
        if (!$this->_activeTenant) {
            if (!$this->_isPlatformHost && (Yii::$app instanceof \yii\web\Application)) {
                return false;
            }
            return true;
        }
        if (!$this->_activeTenant->plan) {
            return false;
        }

        $currentStudents = (int)Yii::$app->db->createCommand("SELECT COUNT(*) FROM santri WHERE status_aktif = 1")->queryScalar();
        return $currentStudents < $this->_activeTenant->plan->max_students;
    }

    /**
     * Memeriksa apakah tenant diizinkan menambah akun user baru (Enforcement Limit)
     *
     * @return bool
     */
    public function canAddUser()
    {
        if (!$this->_activeTenant) {
            if (!$this->_isPlatformHost && (Yii::$app instanceof \yii\web\Application)) {
                return false;
            }
            return true;
        }
        if (!$this->_activeTenant->plan) {
            return false;
        }

        $currentUsers = (int)Yii::$app->db->createCommand("SELECT COUNT(*) FROM \"user\" WHERE status = 10")->queryScalar();
        return $currentUsers < $this->_activeTenant->plan->max_users;
    }

    /**
     * Memeriksa apakah fitur tertentu tersedia di paket tenant aktif
     *
     * @param string $feature
     * @return bool
     */
    public function hasFeature($feature)
    {
        if (!$this->_activeTenant) {
            if (!$this->_isPlatformHost && (Yii::$app instanceof \yii\web\Application)) {
                return false;
            }
            return true;
        }
        if (!$this->_activeTenant->plan) {
            return false;
        }
        return $this->_activeTenant->hasFeature($feature);
    }

    /**
     * Memeriksa apakah fitur khusus tenant tertentu aktif
     *
     * @param string $key
     * @param bool $default
     * @return bool
     */
    public function hasCustomFeature($key, $default = false): bool
    {
        $tenant = $this->getActiveTenant();
        if ($tenant) {
            return $tenant->hasCustomFeature($key, $default);
        }
        return $default;
    }

    /**
     * Mendapatkan kategori paket tenant aktif ('sekolah', 'pesantren', 'yayasan')
     *
     * @return string
     */
    public function getPlanCategory()
    {
        if (!$this->_activeTenant) {
            $host = '';
            if (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request) {
                try {
                    $host = strtolower(trim((string)Yii::$app->request->getHostName()));
                    if (strpos($host, ':') !== false) {
                        $host = explode(':', $host)[0];
                    }
                } catch (\Throwable $e) {
                    $host = '';
                }
            }
            $allowLocalOverride = (defined('YII_ENV_DEV') && YII_ENV_DEV) && $this->isLocalEnvironment($host);
            if ($allowLocalOverride && Yii::$app->has('session') && Yii::$app->session->has('__active_tenant_code')) {
                $code = Yii::$app->session->get('__active_tenant_code');
                if (!empty($code) && is_string($code)) {
                    $tenant = SaasTenant::find()
                        ->where(['code' => strtolower(trim($code))])
                        ->andWhere(['in', 'status', [SaasTenant::STATUS_ACTIVE, SaasTenant::STATUS_TRIAL]])
                        ->one();
                    if ($tenant) {
                        $this->setActiveTenant($tenant);
                        return $tenant->getCategory();
                    }
                }
            }
            return SaasPlan::CATEGORY_YAYASAN;
        }
        return $this->_activeTenant->getCategory();
    }

    /**
     * Apakah tenant khusus paket Sekolah (Hanya Sekolah Formal)
     *
     * @return bool
     */
    public function isSekolahOnly()
    {
        return $this->getPlanCategory() === SaasPlan::CATEGORY_SEKOLAH;
    }

    /**
     * Apakah tenant khusus paket Pesantren (Hanya Pondok Pesantren Berasrama)
     *
     * @return bool
     */
    public function isPesantrenOnly()
    {
        return $this->getPlanCategory() === SaasPlan::CATEGORY_PESANTREN;
    }

    /**
     * Apakah tenant paket Yayasan (Gabungan Sekolah & Pesantren)
     *
     * @return bool
     */
    public function isYayasan()
    {
        return $this->getPlanCategory() === SaasPlan::CATEGORY_YAYASAN;
    }

    /**
     * Menentukan apakah form membutuhkan 2 opsi pemilihan Mukim vs Laju.
     * Hanya berlaku untuk paket Yayasan, karena jika paket Pondok otomatis Mukim semua,
     * dan jika paket Sekolah otomatis Laju semua.
     *
     * @return bool
     */
    public function canHaveMukimAndLaju()
    {
        return $this->isYayasan();
    }

    /**
     * Apakah tenant diizinkan mengakses modul sekolah/akademik formal
     *
     * @return bool
     */
    public function allowsSekolahFeatures()
    {
        $cat = $this->getPlanCategory();
        return in_array($cat, [SaasPlan::CATEGORY_SEKOLAH, SaasPlan::CATEGORY_YAYASAN]);
    }

    /**
     * Apakah tenant diizinkan mengakses modul kepesantrenan, asrama & kamtib
     *
     * @return bool
     */
    public function allowsPesantrenFeatures()
    {
        $cat = $this->getPlanCategory();
        return in_array($cat, [SaasPlan::CATEGORY_PESANTREN, SaasPlan::CATEGORY_YAYASAN]);
    }

    /**
     * Ekstraksi subdomain dari nama host
     *
     * @param string $host
     * @return string|null
     */
    private function extractSubdomain($host)
    {
        // Contoh: darulhikmah.cendekia.id -> darulhikmah
        // Contoh: darulhikmah.localhost -> darulhikmah
        $parts = explode('.', $host);
        if (count($parts) >= 2) {
            if ($parts[count($parts) - 1] === 'localhost' && count($parts) === 2) {
                return $parts[0];
            }
            if (count($parts) >= 3) {
                return $parts[0];
            }
        }
        return null;
    }

    /**
     * Memeriksa apakah host merupakan lingkungan development lokal
     *
     * @param string $host
     * @return bool
     */
    private function isLocalEnvironment($host)
    {
        return in_array($host, ['localhost', '127.0.0.1', '::1']) || strpos($host, '.test') !== false || strpos($host, '.local') !== false;
    }
}
