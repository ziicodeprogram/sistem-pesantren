<?php

namespace common\components\tenant;

use Yii;
use yii\base\Component;
use yii\db\Connection;
use common\models\saas\SaasTenant;
use common\models\saas\SaasPlan;
use common\models\saas\SaasSubscription;
use common\models\saas\SaasDomain;
use common\models\saas\SaasAuditLog;

/**
 * TenantProvisioner - Layanan Otomasi Provisioning Database & Tenant Cendekia
 * 
 * Melakukan orkestrasi otomatis & idempotent untuk:
 * 1. Validasi metadata tenant baru
 * 2. Pembuatan fisik database PostgreSQL
 * 3. Penerapan skema lengkap 62 tabel akademik
 * 4. Seeding data awal unit & akun administrator yayasan
 * 5. Aktivasi status tenant & lisensi paket
 */
class TenantProvisioner extends Component
{
    /**
     * @var string|null Lokasi binary psql (diambil dari env PG_PSQL_BIN atau params['pg_psql_bin'])
     */
    public $psqlBinary = null;

    /**
     * @var string Lokasi template DDL skema tenant
     */
    public $schemaTemplatePath = '@common/data/tenant_schema_template.sql';

    /**
     * Mengambil konfigurasi koneksi PostgreSQL secara dinamis dari environment / Yii::$app->db
     */
    protected function resolveDbConfig(): array
    {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = (int)(getenv('DB_PORT') ?: 5432);
        $user = getenv('DB_USER') ?: (Yii::$app->has('db') ? Yii::$app->db->username : 'postgres');
        $pass = getenv('DB_PASS');
        if ($pass === false) {
            $pass = Yii::$app->has('db') ? (string)Yii::$app->db->password : '';
        }
        $maintenanceDb = getenv('DB_MAINTENANCE_DB') ?: 'postgres';

        return [
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => (string)$pass,
            'maintenance_db' => $maintenanceDb,
        ];
    }

    /**
     * Mengambil path binary psql dari environment atau konfigurasi aplikasi.
     */
    protected function resolvePsqlBinary(): string
    {
        $envBin = getenv('PG_PSQL_BIN');
        if (!empty($envBin)) {
            return (string)$envBin;
        }
        if (!empty(Yii::$app->params['pg_psql_bin'])) {
            return (string)Yii::$app->params['pg_psql_bin'];
        }
        if (!empty($this->psqlBinary)) {
            return (string)$this->psqlBinary;
        }
        return 'psql';
    }

    /**
     * Validasi ketat nama database tenant sebelum eksekusi DDL (mencegah SQL Injection pada identifier).
     */
    protected function assertValidTenantDbName(string $dbName): void
    {
        if (!preg_match('/^cendekia_t_[a-z0-9_]{3,50}$/', $dbName)) {
            throw new \InvalidArgumentException("Nama database tenant tidak valid: {$dbName}");
        }
    }

    /**
     * Menjalankan alur provisioning tenant baru secara lengkap dan aman
     *
     * @param array $data Data pendaftaran tenant
     * @return array ['success' => bool, 'tenant' => SaasTenant|null, 'error' => string|null]
     */
    public function provision(array $data)
    {
        $code = strtolower(preg_replace('/[^a-z0-9]/', '', $data['code'] ?? ''));
        $subdomain = strtolower(preg_replace('/[^a-z0-9\-]/', '', $data['subdomain'] ?? $code));
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $planId = (int)($data['plan_id'] ?? 1);
        $adminUsername = trim($data['admin_username'] ?? 'admin_' . $code);
        $adminPassword = $data['admin_password'] ?? Yii::$app->security->generateRandomString(10);
        $initialUnitName = trim($data['initial_unit_name'] ?? 'Pondok Pesantren & Madrasah Utama');

        // 1. Validasi Input Dasar
        if (empty($code) || strlen($code) < 3) {
            return ['success' => false, 'error' => 'Kode tenant minimal 3 karakter alfanumerik.'];
        }
        if (empty($subdomain)) {
            return ['success' => false, 'error' => 'Subdomain tidak boleh kosong.'];
        }
        if (empty($name) || empty($email)) {
            return ['success' => false, 'error' => 'Nama yayasan dan email wajib diisi.'];
        }

        // 2. Cek Keunikan Code, Subdomain, & DB Name
        $dbName = 'cendekia_t_' . $code;
        if (SaasTenant::find()->where(['code' => $code])->exists()) {
            return ['success' => false, 'error' => "Kode tenant '{$code}' sudah digunakan."];
        }
        if (SaasTenant::find()->where(['subdomain' => $subdomain])->exists()) {
            return ['success' => false, 'error' => "Subdomain '{$subdomain}' sudah digunakan."];
        }
        if (SaasTenant::find()->where(['db_name' => $dbName])->exists()) {
            return ['success' => false, 'error' => "Database tenant '{$dbName}' sudah terdaftar."];
        }

        $plan = SaasPlan::findOne($planId);
        if (!$plan) {
            $plan = SaasPlan::find()->orderBy(['id' => SORT_ASC])->one();
            $planId = $plan ? $plan->id : 1;
        }

        // 3. Simpan Record Tenant Sementara (status: provisioning)
        $dbCfg = $this->resolveDbConfig();
        $tenant = new SaasTenant();
        $tenant->code = $code;
        $tenant->name = $name;
        $tenant->email = $email;
        $tenant->phone = $phone;
        $tenant->subdomain = $subdomain;
        $tenant->db_name = $dbName;
        $tenant->db_host = $dbCfg['host'];
        $tenant->db_port = $dbCfg['port'];
        $tenant->db_username = $dbCfg['user'];
        $tenant->setEncryptedPassword($dbCfg['pass']);
        $tenant->plan_id = $planId;
        $tenant->status = SaasTenant::STATUS_PROVISIONING;
        $tenant->onboarding_step = 1;

        if (!$tenant->save()) {
            $errors = implode(', ', $tenant->getFirstErrors());
            return ['success' => false, 'error' => "Gagal membuat record tenant: {$errors}"];
        }

        // 4. Buat Fisik Database di PostgreSQL
        $dbCreated = false;
        try {
            $this->createPostgresDatabase($dbName);
            $dbCreated = true;
        } catch (\Throwable $e) {
            $tenant->status = SaasTenant::STATUS_FAILED;
            $tenant->suspension_reason = 'Gagal membuat database PostgreSQL: ' . $e->getMessage();
            $tenant->save(false);
            return ['success' => false, 'error' => 'Gagal membuat database PostgreSQL: ' . $e->getMessage()];
        }

        // 5. Terapkan Skema Template DDL + Sinkronisasi Kolom/Tabel Migrasi Terbaru
        try {
            $this->applySchemaTemplate($dbName);
            $this->applyPostTemplateHardening($dbName);
        } catch (\Throwable $e) {
            if ($dbCreated) {
                $this->dropPostgresDatabase($dbName);
            }
            $tenant->status = SaasTenant::STATUS_FAILED;
            $tenant->suspension_reason = 'Gagal menerapkan skema template: ' . $e->getMessage();
            $tenant->save(false);
            return ['success' => false, 'error' => 'Gagal menerapkan skema database: ' . $e->getMessage()];
        }

        // 6. Hubungkan ke DB Baru & Seed Data Awal
        try {
            $this->seedInitialTenantData($tenant, $initialUnitName, $adminUsername, $adminPassword, $email);
        } catch (\Throwable $e) {
            if ($dbCreated) {
                $this->dropPostgresDatabase($dbName);
            }
            $tenant->status = SaasTenant::STATUS_FAILED;
            $tenant->suspension_reason = 'Gagal seed data awal: ' . $e->getMessage();
            $tenant->save(false);
            return ['success' => false, 'error' => 'Gagal seed data awal: ' . $e->getMessage()];
        }

        // 7. Buat Subscription & Subdomain Resmi
        $sub = new SaasSubscription();
        $sub->tenant_id = $tenant->id;
        $sub->plan_id = $planId;
        $sub->billing_cycle = 'monthly';
        $sub->amount = $plan ? $plan->price_monthly : 250000;
        $sub->status = SaasSubscription::STATUS_ACTIVE;
        $sub->start_date = date('Y-m-d');
        $sub->end_date = date('Y-m-d', strtotime('+30 days'));
        $sub->save(false);

        $domain = new SaasDomain();
        $domain->tenant_id = $tenant->id;
        $domain->domain_name = $subdomain . '.' . (Yii::$app->tenantManager->mainDomain ?? 'cendekia.id');
        $domain->domain_type = 'subdomain';
        $domain->is_verified = true;
        $domain->verified_at = date('Y-m-d H:i:s');
        $domain->is_ssl_active = true;
        $domain->dns_check_status = 'active';
        $domain->save(false);

        // 8. Tandai Tenant Aktif Penuh
        $tenant->status = SaasTenant::STATUS_ACTIVE;
        $tenant->onboarding_step = 2;
        $tenant->provisioned_at = date('Y-m-d H:i:s');
        $tenant->save(false);

        // 9. Catat di SaaS Audit Log
        SaasAuditLog::log(
            'TENANT_PROVISIONED',
            "Tenant baru '{$name}' [{$code}] berhasil di-provisioning dengan database '{$dbName}'.",
            $tenant->id,
            ['plan_id' => $planId, 'subdomain' => $subdomain, 'admin_username' => $adminUsername]
        );

        return [
            'success' => true,
            'tenant' => $tenant,
            'admin_username' => $adminUsername,
            'admin_password' => $adminPassword,
        ];
    }

    /**
     * Memastikan tabel & kolom dari migrasi terbaru (kelanjutan_pendidikan, santri_riwayat_pendidikan,
     * tahun_masuk_sekolah, audit_log, token_expires_at, lock_version) tersedia pada DB tenant baru.
     */
    protected function applyPostTemplateHardening(string $dbName): void
    {
        $this->assertValidTenantDbName($dbName);
        $cfg = $this->resolveDbConfig();
        $conn = new Connection([
            'dsn' => sprintf('pgsql:host=%s;port=%d;dbname=%s', $cfg['host'], $cfg['port'], $dbName),
            'username' => $cfg['user'],
            'password' => $cfg['pass'],
            'charset' => 'utf8',
        ]);
        $conn->open();
        try {
            $sqlStatements = [
                "ALTER TABLE IF EXISTS santri ADD COLUMN IF NOT EXISTS tahun_masuk_sekolah SMALLINT NULL",
                "ALTER TABLE IF EXISTS santri ADD COLUMN IF NOT EXISTS lock_version INTEGER NOT NULL DEFAULT 0",
                "ALTER TABLE IF EXISTS tagihan ADD COLUMN IF NOT EXISTS lock_version INTEGER NOT NULL DEFAULT 0",
                "ALTER TABLE IF EXISTS pendaftaran_ppdb ADD COLUMN IF NOT EXISTS tahun_masuk_sekolah SMALLINT NULL",
                "ALTER TABLE IF EXISTS pendaftaran_ppdb ADD COLUMN IF NOT EXISTS token_expires_at TIMESTAMP NULL",
                "ALTER TABLE IF EXISTS pendaftaran_ppdb ADD COLUMN IF NOT EXISTS lock_version INTEGER NOT NULL DEFAULT 0",
                "CREATE TABLE IF NOT EXISTS santri_riwayat_pendidikan (
                    id SERIAL PRIMARY KEY,
                    santri_id INTEGER NOT NULL REFERENCES santri(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                    unit_id INTEGER NULL REFERENCES unit_pendidikan(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    kelas_id INTEGER NULL REFERENCES kelas(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    tahun_akademik_id INTEGER NULL REFERENCES tahun_akademik(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    tahun_ajaran VARCHAR(30) NOT NULL,
                    tahun_masuk_sekolah SMALLINT NULL,
                    jenjang VARCHAR(50) NULL,
                    nama_kelas_snapshot VARCHAR(100) NULL,
                    status VARCHAR(30) NOT NULL DEFAULT 'aktif',
                    sumber VARCHAR(30) NOT NULL DEFAULT 'awal',
                    tanggal_mulai DATE NULL,
                    tanggal_selesai DATE NULL,
                    catatan TEXT NULL,
                    created_by INTEGER NULL,
                    created_at INTEGER NOT NULL DEFAULT 0,
                    updated_at INTEGER NOT NULL DEFAULT 0
                )",
                "CREATE TABLE IF NOT EXISTS kelanjutan_pendidikan (
                    id SERIAL PRIMARY KEY,
                    santri_id INTEGER NOT NULL REFERENCES santri(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                    unit_asal_id INTEGER NULL REFERENCES unit_pendidikan(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    kelas_asal_id INTEGER NULL REFERENCES kelas(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    jenjang_asal VARCHAR(50) NULL,
                    nama_kelas_asal VARCHAR(100) NULL,
                    tahun_akademik_asal_id INTEGER NULL REFERENCES tahun_akademik(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    tahun_ajaran_asal VARCHAR(30) NOT NULL,
                    status_kelanjutan VARCHAR(40) NOT NULL DEFAULT 'belum_ditentukan',
                    unit_tujuan_id INTEGER NULL REFERENCES unit_pendidikan(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    kelas_tujuan_id INTEGER NULL REFERENCES kelas(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    tahun_akademik_tujuan_id INTEGER NULL REFERENCES tahun_akademik(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    tahun_ajaran_tujuan VARCHAR(30) NULL,
                    jenjang_tujuan VARCHAR(50) NULL,
                    sekolah_tujuan_luar VARCHAR(150) NULL,
                    ppdb_id INTEGER NULL REFERENCES pendaftaran_ppdb(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    alasan_keterangan TEXT NULL,
                    activity_log TEXT NULL,
                    diproses_oleh INTEGER NULL,
                    diproses_pada INTEGER NULL,
                    created_at INTEGER NOT NULL DEFAULT 0,
                    updated_at INTEGER NOT NULL DEFAULT 0
                )",
                "CREATE UNIQUE INDEX IF NOT EXISTS uq_kp_santri_tahun_asal ON kelanjutan_pendidikan (santri_id, tahun_ajaran_asal)",
                "CREATE UNIQUE INDEX IF NOT EXISTS uq_santri_riwayat_aktif_unit ON santri_riwayat_pendidikan (santri_id, unit_id) WHERE status = 'aktif' AND unit_id IS NOT NULL",
                "CREATE TABLE IF NOT EXISTS audit_log (
                    id SERIAL PRIMARY KEY,
                    user_id INTEGER NULL,
                    username VARCHAR(100) NULL,
                    role VARCHAR(50) NULL,
                    action VARCHAR(100) NOT NULL,
                    model_class VARCHAR(120) NOT NULL,
                    model_id VARCHAR(64) NULL,
                    old_values TEXT NULL,
                    new_values TEXT NULL,
                    ip_address VARCHAR(45) NULL,
                    created_at INTEGER NOT NULL
                )",
            ];
            foreach ($sqlStatements as $sql) {
                $conn->createCommand($sql)->execute();
            }
        } finally {
            $conn->close();
        }
    }

    /**
     * Membuat database baru di PostgreSQL engine
     *
     * @param string $dbName
     */
    protected function createPostgresDatabase($dbName)
    {
        $dbName = (string)$dbName;
        $this->assertValidTenantDbName($dbName);

        $cfg = $this->resolveDbConfig();
        $conn = new Connection([
            'dsn' => sprintf('pgsql:host=%s;port=%d;dbname=%s', $cfg['host'], $cfg['port'], $cfg['maintenance_db']),
            'username' => $cfg['user'],
            'password' => $cfg['pass'],
            'charset' => 'utf8',
        ]);
        $conn->open();

        // Cek apakah database sudah ada
        $exists = $conn->createCommand("SELECT 1 FROM pg_database WHERE datname = :d", [':d' => $dbName])->queryScalar();
        if (!$exists) {
            $conn->createCommand("CREATE DATABASE \"{$dbName}\" ENCODING 'UTF8'")->execute();
        }
        $conn->close();
    }

    /**
     * Menghapus database PostgreSQL jika terjadi kegagalan (Rollback)
     *
     * @param string $dbName
     */
    public function dropPostgresDatabase($dbName)
    {
        $dbName = (string)$dbName;
        $this->assertValidTenantDbName($dbName);

        try {
            $cfg = $this->resolveDbConfig();
            $conn = new Connection([
                'dsn' => sprintf('pgsql:host=%s;port=%d;dbname=%s', $cfg['host'], $cfg['port'], $cfg['maintenance_db']),
                'username' => $cfg['user'],
                'password' => $cfg['pass'],
                'charset' => 'utf8',
            ]);
            $conn->open();
            // Putus koneksi aktif lain jika ada
            $conn->createCommand("
                SELECT pg_terminate_backend(pid) 
                FROM pg_stat_activity 
                WHERE datname = :d AND pid <> pg_backend_pid()
            ", [':d' => $dbName])->execute();

            $conn->createCommand("DROP DATABASE IF EXISTS \"{$dbName}\"")->execute();
            $conn->close();
        } catch (\Throwable $e) {
            Yii::error("Gagal drop database {$dbName}: " . $e->getMessage(), __METHOD__);
        }
    }

    /**
     * Menerapkan skema DDL template ke database tenant baru
     *
     * @param string $dbName
     */
    protected function applySchemaTemplate($dbName)
    {
        $dbName = (string)$dbName;
        $this->assertValidTenantDbName($dbName);

        $templateFile = Yii::getAlias($this->schemaTemplatePath);
        if (!file_exists($templateFile)) {
            throw new \Exception("File template skema tidak ditemukan di {$templateFile}");
        }

        $cfg = $this->resolveDbConfig();
        $psqlBin = $this->resolvePsqlBinary();

        // Jika psql binary tersedia, gunakan eksekusi native dengan ON_ERROR_STOP=1
        if (is_file($psqlBin) || $psqlBin === 'psql') {
            $cmd = [
                $psqlBin,
                '-v', 'ON_ERROR_STOP=1',
                '-U', $cfg['user'],
                '-h', $cfg['host'],
                '-p', (string)$cfg['port'],
                '-d', $dbName,
                '-q',
                '-f', $templateFile,
            ];

            $descriptor = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $env = array_merge($_ENV, getenv());
            $env['PGPASSWORD'] = $cfg['pass'];

            $process = @proc_open($cmd, $descriptor, $pipes, null, $env);
            if (is_resource($process)) {
                fclose($pipes[0]);
                $stdout = stream_get_contents($pipes[1]);
                $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $returnCode = proc_close($process);

                if ($returnCode === 0) {
                    return;
                }
                // Jika binary psql tidak ditemukan di PATH (127 Linux / 9009 Windows), lanjut fallback PDO
                if ($psqlBin !== 'psql' || !in_array($returnCode, [127, 9009], true)) {
                    throw new \Exception("psql error (exit {$returnCode}): " . trim((string)$stderr));
                }
            }
        }

        // Fallback: Eksekusi via PDO Connection
        $tenantDb = new Connection([
            'dsn' => sprintf('pgsql:host=%s;port=%d;dbname=%s', $cfg['host'], $cfg['port'], $dbName),
            'username' => $cfg['user'],
            'password' => $cfg['pass'],
            'charset' => 'utf8',
        ]);
        $tenantDb->open();
        $sql = file_get_contents($templateFile);
        $tenantDb->createCommand($sql)->execute();
        $tenantDb->close();
    }

    /**
     * Menanam data awal: Unit Pendidikan, Admin Awal, dan Tahun Akademik
     *
     * @param SaasTenant $tenant
     * @param string $initialUnitName
     * @param string $adminUsername
     * @param string $adminPassword
     * @param string $email
     */
    protected function seedInitialTenantData(SaasTenant $tenant, $initialUnitName, $adminUsername, $adminPassword, $email)
    {
        $tenantDb = $tenant->createDbConnection();
        $tenantDb->open();

        // 1. Seed Unit Pendidikan Pertama
        $tenantDb->createCommand()->insert('unit_pendidikan', [
            'nama_unit' => $initialUnitName,
            'keterangan' => 'Unit pendidikan default yang dibuat saat pendaftaran yayasan.',
        ])->execute();
        $unitId = (int)$tenantDb->getLastInsertID('unit_pendidikan_id_seq');
        if ($unitId <= 0) {
            $unitId = (int)$tenantDb->createCommand('SELECT id FROM unit_pendidikan ORDER BY id ASC LIMIT 1')->queryScalar();
        }
        if ($unitId <= 0) {
            $tenantDb->close();
            throw new \RuntimeException('Gagal menyelesaikan ID unit pendidikan awal tenant.');
        }

        // 2. Seed Tahun Akademik Berjalan
        $tahunSekarang = (int)date('Y');
        $tahunAjaran = $tahunSekarang . '/' . ($tahunSekarang + 1);
        $tenantDb->createCommand()->insert('tahun_akademik', [
            'nama_tahun' => $tahunAjaran,
            'semester' => 'Ganjil',
            'status_aktif' => 1,
            'unit_id' => $unitId,
            'created_at' => time(),
            'updated_at' => time(),
        ])->execute();

        // 3. Seed Akun Administrator Awal Tenant
        $passwordHash = Yii::$app->security->generatePasswordHash($adminPassword);
        $authKey = Yii::$app->security->generateRandomString();
        $now = time();

        $tenantDb->createCommand()->insert('{{%user}}', [
            'username' => $adminUsername,
            'email' => $email,
            'password_hash' => $passwordHash,
            'auth_key' => $authKey,
            'role' => 'admin', // Superadmin yayasan tingkat tenant
            'status' => 10,
            'unit_id' => null, // Mengakses seluruh unit
            'created_at' => $now,
            'updated_at' => $now,
        ])->execute();

        $tenantDb->close();
    }
}
