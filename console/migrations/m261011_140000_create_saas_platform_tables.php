<?php

use yii\db\Migration;

/**
 * Migration untuk tabel-tabel Central SaaS Platform Cendekia:
 * - saas_plan
 * - saas_tenant
 * - saas_subscription
 * - saas_invoice
 * - saas_domain
 * - saas_admin
 * - saas_audit_log
 */
class m261011_140000_create_saas_platform_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // 1. TABEL SAAS_PLAN
        if ($this->db->getTableSchema('{{%saas_plan}}', true) === null) {
            $this->createTable('{{%saas_plan}}', [
                'id' => $this->primaryKey(),
                'name' => $this->string(100)->notNull(),
                'slug' => $this->string(50)->notNull()->unique(),
                'description' => $this->text(),
                'price_monthly' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'price_yearly' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'max_units' => $this->integer()->notNull()->defaultValue(2),
                'max_students' => $this->integer()->notNull()->defaultValue(250),
                'max_users' => $this->integer()->notNull()->defaultValue(20),
                'storage_limit_mb' => $this->integer()->notNull()->defaultValue(2048),
                'features' => $this->text()->notNull()->defaultValue('[]'), // Disimpan sebagai JSON string
                'is_active' => $this->boolean()->notNull()->defaultValue(true),
                'sort_order' => $this->integer()->notNull()->defaultValue(0),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);
        }

        // 2. TABEL SAAS_TENANT
        if ($this->db->getTableSchema('{{%saas_tenant}}', true) === null) {
            $this->createTable('{{%saas_tenant}}', [
                'id' => $this->primaryKey(),
                'code' => $this->string(50)->notNull()->unique(),
                'name' => $this->string(255)->notNull(),
                'email' => $this->string(150)->notNull(),
                'phone' => $this->string(50),
                'subdomain' => $this->string(100)->notNull()->unique(),
                'custom_domain' => $this->string(255)->unique(),
                'custom_domain_status' => $this->string(30)->defaultValue('none'), // none, pending, verified, active, failed
                'db_name' => $this->string(100)->notNull()->unique(),
                'db_host' => $this->string(100)->defaultValue('127.0.0.1'),
                'db_port' => $this->integer()->defaultValue(5432),
                'db_username' => $this->string(100)->defaultValue('postgres'),
                'db_password_encrypted' => $this->text(),
                'plan_id' => $this->integer(),
                'status' => $this->string(30)->notNull()->defaultValue('provisioning'), // provisioning, active, suspended, expired, terminated
                'onboarding_step' => $this->integer()->defaultValue(1),
                'provisioned_at' => $this->timestamp(),
                'suspended_at' => $this->timestamp(),
                'suspension_reason' => $this->text(),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->addForeignKey('fk-saas_tenant-plan_id', '{{%saas_tenant}}', 'plan_id', '{{%saas_plan}}', 'id', 'SET NULL');
            $this->createIndex('idx-saas_tenant-status', '{{%saas_tenant}}', 'status');
            $this->createIndex('idx-saas_tenant-subdomain', '{{%saas_tenant}}', 'subdomain');
        }

        // 3. TABEL SAAS_SUBSCRIPTION
        if ($this->db->getTableSchema('{{%saas_subscription}}', true) === null) {
            $this->createTable('{{%saas_subscription}}', [
                'id' => $this->primaryKey(),
                'tenant_id' => $this->integer()->notNull(),
                'plan_id' => $this->integer()->notNull(),
                'billing_cycle' => $this->string(20)->notNull()->defaultValue('monthly'),
                'amount' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'status' => $this->string(30)->notNull()->defaultValue('active'), // active, past_due, cancelled, expired, trial
                'start_date' => $this->date()->notNull(),
                'end_date' => $this->date()->notNull(),
                'trial_ends_at' => $this->date(),
                'auto_renew' => $this->boolean()->defaultValue(true),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->addForeignKey('fk-saas_sub-tenant_id', '{{%saas_subscription}}', 'tenant_id', '{{%saas_tenant}}', 'id', 'CASCADE');
            $this->addForeignKey('fk-saas_sub-plan_id', '{{%saas_subscription}}', 'plan_id', '{{%saas_plan}}', 'id', 'RESTRICT');
        }

        // 4. TABEL SAAS_INVOICE
        if ($this->db->getTableSchema('{{%saas_invoice}}', true) === null) {
            $this->createTable('{{%saas_invoice}}', [
                'id' => $this->primaryKey(),
                'invoice_number' => $this->string(50)->notNull()->unique(),
                'tenant_id' => $this->integer()->notNull(),
                'subscription_id' => $this->integer(),
                'amount' => $this->decimal(12, 2)->notNull(),
                'status' => $this->string(30)->notNull()->defaultValue('unpaid'), // unpaid, paid, cancelled, refunded
                'payment_method' => $this->string(50),
                'payment_reference' => $this->string(100),
                'paid_at' => $this->timestamp(),
                'due_date' => $this->date()->notNull(),
                'snap_token' => $this->string(255),
                'metadata' => $this->text(),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->addForeignKey('fk-saas_inv-tenant_id', '{{%saas_invoice}}', 'tenant_id', '{{%saas_tenant}}', 'id', 'CASCADE');
            $this->addForeignKey('fk-saas_inv-subscription_id', '{{%saas_invoice}}', 'subscription_id', '{{%saas_subscription}}', 'id', 'SET NULL');
        }

        // 5. TABEL SAAS_DOMAIN
        if ($this->db->getTableSchema('{{%saas_domain}}', true) === null) {
            $this->createTable('{{%saas_domain}}', [
                'id' => $this->primaryKey(),
                'tenant_id' => $this->integer()->notNull(),
                'domain_name' => $this->string(255)->notNull()->unique(),
                'domain_type' => $this->string(30)->notNull()->defaultValue('subdomain'),
                'verification_token' => $this->string(100),
                'is_verified' => $this->boolean()->defaultValue(false),
                'verified_at' => $this->timestamp(),
                'is_ssl_active' => $this->boolean()->defaultValue(false),
                'dns_check_status' => $this->string(50)->defaultValue('pending'),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->addForeignKey('fk-saas_domain-tenant_id', '{{%saas_domain}}', 'tenant_id', '{{%saas_tenant}}', 'id', 'CASCADE');
        }

        // 6. TABEL SAAS_ADMIN
        if ($this->db->getTableSchema('{{%saas_admin}}', true) === null) {
            $this->createTable('{{%saas_admin}}', [
                'id' => $this->primaryKey(),
                'username' => $this->string(100)->notNull()->unique(),
                'email' => $this->string(150)->notNull()->unique(),
                'password_hash' => $this->string(255)->notNull(),
                'auth_key' => $this->string(64)->notNull(),
                'role' => $this->string(30)->notNull()->defaultValue('superadmin'),
                'status' => $this->smallInteger()->notNull()->defaultValue(10),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);
        }

        // 7. TABEL SAAS_AUDIT_LOG
        if ($this->db->getTableSchema('{{%saas_audit_log}}', true) === null) {
            $this->createTable('{{%saas_audit_log}}', [
                'id' => $this->primaryKey(),
                'admin_id' => $this->integer(),
                'tenant_id' => $this->integer(),
                'action' => $this->string(100)->notNull(),
                'description' => $this->text(),
                'ip_address' => $this->string(50),
                'user_agent' => $this->text(),
                'payload' => $this->text(),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->addForeignKey('fk-saas_log-admin_id', '{{%saas_audit_log}}', 'admin_id', '{{%saas_admin}}', 'id', 'SET NULL');
            $this->addForeignKey('fk-saas_log-tenant_id', '{{%saas_audit_log}}', 'tenant_id', '{{%saas_tenant}}', 'id', 'SET NULL');
        }

        // ====================================================================
        // SEEDING DATA AWAL (PLANS, TENANT #1, SUPER ADMIN SAAS)
        // ====================================================================
        $this->seedInitialPlans();
        $this->seedTenantPertama();
        $this->seedSuperAdmin();
    }

    private function seedInitialPlans()
    {
        $featuresStarter = json_encode([
            'akademik', 'jadwal', 'absensi_dasar', 'ppdb'
        ]);

        $featuresPro = json_encode([
            'akademik', 'jadwal', 'absensi_dasar', 'absensi_gps', 'keuangan', 
            'tagihan', 'pembayaran_midtrans', 'ppdb', 'rapor', 'asrama', 'custom_domain'
        ]);

        $featuresEnterprise = json_encode([
            'akademik', 'jadwal', 'absensi_dasar', 'absensi_gps', 'keuangan', 
            'tagihan', 'pembayaran_midtrans', 'ppdb', 'rapor', 'asrama', 
            'santri_pulang', 'penjengukan_santri', 'kantin', 'bank_mini', 
            'custom_domain', 'ai_assistant', 'ujian_cbt', 'penggajian'
        ]);

        $this->batchInsert('{{%saas_plan}}', [
            'name', 'slug', 'description', 'price_monthly', 'price_yearly', 
            'max_units', 'max_students', 'max_users', 'storage_limit_mb', 'features', 'sort_order'
        ], [
            [
                'Starter', 
                'starter', 
                'Cocok untuk madrasah atau pesantren mandiri dengan skala santri pemula.', 
                250000, 
                2500000, 
                2, 
                250, 
                20, 
                2048, 
                $featuresStarter, 
                1
            ],
            [
                'Professional', 
                'professional', 
                'Solusi terlengkap untuk yayasan dengan multi-unit sekolah dan pesantren terpadu.', 
                650000, 
                6500000, 
                5, 
                1000, 
                75, 
                10240, 
                $featuresPro, 
                2
            ],
            [
                'Enterprise', 
                'enterprise', 
                'Kapasitas tanpa batas dengan integrasi AI, Pos Kamtib, POS Kantin & Dedicated Hosting support.', 
                1500000, 
                15000000, 
                99, 
                10000, 
                500, 
                51200, 
                $featuresEnterprise, 
                3
            ],
        ]);
    }

    private function seedTenantPertama()
    {
        $planEnterpriseId = (new \yii\db\Query())
            ->select('id')
            ->from('{{%saas_plan}}')
            ->where(['slug' => 'enterprise'])
            ->scalar($this->db);

        $now = date('Y-m-d H:i:s');

        $this->insert('{{%saas_tenant}}', [
            'code' => 'darulhikmah',
            'name' => 'Pondok Pesantren Darul Hikmah Kyai Abdan / Yaspi Pakis',
            'email' => 'ponpeskyaiabdan@gmail.com',
            'phone' => '081234567890',
            'subdomain' => 'darulhikmah',
            'custom_domain' => null,
            'custom_domain_status' => 'none',
            'db_name' => 'pesantren_baru',
            'db_host' => '127.0.0.1',
            'db_port' => 5432,
            'db_username' => 'postgres',
            'db_password_encrypted' => null, // Password lokal dibaca dari config aman
            'plan_id' => $planEnterpriseId ?: 3,
            'status' => 'active',
            'onboarding_step' => 3,
            'provisioned_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tenantId = (new \yii\db\Query())
            ->select('id')
            ->from('{{%saas_tenant}}')
            ->where(['code' => 'darulhikmah'])
            ->scalar($this->db);

        if ($tenantId) {
            // Subscription aktif 1 tahun
            $this->insert('{{%saas_subscription}}', [
                'tenant_id' => $tenantId,
                'plan_id' => $planEnterpriseId ?: 3,
                'billing_cycle' => 'yearly',
                'amount' => 15000000,
                'status' => 'active',
                'start_date' => date('Y-m-d'),
                'end_date' => date('Y-m-d', strtotime('+1 year')),
                'auto_renew' => true,
            ]);

            // Subdomain resmi
            $this->insert('{{%saas_domain}}', [
                'tenant_id' => $tenantId,
                'domain_name' => 'darulhikmah.cendekia.id',
                'domain_type' => 'subdomain',
                'is_verified' => true,
                'verified_at' => $now,
                'is_ssl_active' => true,
                'dns_check_status' => 'active',
            ]);
        }
    }

    private function seedSuperAdmin()
    {
        $initialPassword = getenv('SAAS_INITIAL_ADMIN_PASSWORD');
        if (empty($initialPassword)) {
            $initialPassword = Yii::$app->security->generateRandomString(16);
            echo "    > Generated random initial SaaS SuperAdmin password (store securely): {$initialPassword}\n";
        }
        $passwordHash = Yii::$app->security->generatePasswordHash($initialPassword);
        $authKey = Yii::$app->security->generateRandomString();

        $this->insert('{{%saas_admin}}', [
            'username' => 'superadmin_cendekia',
            'email' => 'admin@cendekia.id',
            'password_hash' => $passwordHash,
            'auth_key' => $authKey,
            'role' => 'superadmin',
            'status' => 10,
        ]);

        $adminId = (new \yii\db\Query())
            ->select('id')
            ->from('{{%saas_admin}}')
            ->where(['username' => 'superadmin_cendekia'])
            ->scalar($this->db);

        $this->insert('{{%saas_audit_log}}', [
            'admin_id' => $adminId ?: null,
            'action' => 'PLATFORM_INITIALIZATION',
            'description' => 'Inisialisasi skema Central SaaS Cendekia dan pendaftaran Tenant #1 (Darul Hikmah).',
            'ip_address' => '127.0.0.1',
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%saas_audit_log}}');
        $this->dropTable('{{%saas_admin}}');
        $this->dropTable('{{%saas_domain}}');
        $this->dropTable('{{%saas_invoice}}');
        $this->dropTable('{{%saas_subscription}}');
        $this->dropTable('{{%saas_tenant}}');
        $this->dropTable('{{%saas_plan}}');
    }
}
