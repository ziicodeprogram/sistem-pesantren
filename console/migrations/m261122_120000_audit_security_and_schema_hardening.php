<?php

use yii\db\Migration;

/**
 * Audit Remediation Migration:
 * - BUG-02: Adds missing santri.limit_harian_uang_saku column
 * - SEC-12: Adds santri.user_id for exact user-santri ownership mapping
 * - SEC-15: Adds CHECK constraints preventing negative saldo_uang_saku / limit_harian_uang_saku
 * - BUG-15: Ensures dapur, tingkatan_quran, saas_tenant.custom_features, and santri/sesi_absensi.dapur_id exist
 * - SEC-14: Adds app_setting table for GPS toggle state (replaces runtime status_gps_unit_*.txt files)
 * - PERF-03 / BUG-18: Adds composite performance & integrity indexes
 * - BUG-09: Normalizes empty role strings on legacy santri accounts to 'walisantri'
 */
class m261122_120000_audit_security_and_schema_hardening extends Migration
{
    public function safeUp()
    {
        $db = $this->db;
        $schema = $db->schema;

        // 1. santri missing columns + non-negative constraints
        $santriTable = $schema->getTableSchema('{{%santri}}', true);
        if ($santriTable !== null) {
            if (!isset($santriTable->columns['limit_harian_uang_saku'])) {
                $this->addColumn('{{%santri}}', 'limit_harian_uang_saku', $this->integer()->notNull()->defaultValue(0));
            }
            if (!isset($santriTable->columns['user_id'])) {
                $this->addColumn('{{%santri}}', 'user_id', $this->integer()->null());
            }
            if (!isset($santriTable->columns['dapur_id'])) {
                $this->addColumn('{{%santri}}', 'dapur_id', $this->integer()->null());
            }
            // Clamp any legacy negative balances before adding CHECK constraint
            $this->execute("UPDATE {{%santri}} SET saldo_uang_saku = 0 WHERE saldo_uang_saku < 0");
            $this->execute("UPDATE {{%santri}} SET limit_harian_uang_saku = 0 WHERE limit_harian_uang_saku < 0");
            $this->execute("DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_santri_saldo_nonneg') THEN
                    ALTER TABLE santri ADD CONSTRAINT chk_santri_saldo_nonneg CHECK (saldo_uang_saku >= 0);
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_santri_limit_nonneg') THEN
                    ALTER TABLE santri ADD CONSTRAINT chk_santri_limit_nonneg CHECK (limit_harian_uang_saku >= 0);
                END IF;
            END $$;");
        }

        // 2. sesi_absensi.dapur_id
        $sesiTable = $schema->getTableSchema('{{%sesi_absensi}}', true);
        if ($sesiTable !== null && !isset($sesiTable->columns['dapur_id'])) {
            $this->addColumn('{{%sesi_absensi}}', 'dapur_id', $this->integer()->null());
        }

        // 3. saas_tenant.custom_features
        $tenantTable = $schema->getTableSchema('{{%saas_tenant}}', true);
        if ($tenantTable !== null && !isset($tenantTable->columns['custom_features'])) {
            $this->addColumn('{{%saas_tenant}}', 'custom_features', $this->text()->null());
        }

        // 4. Ensure dapur table
        if ($schema->getTableSchema('{{%dapur}}', true) === null) {
            $this->createTable('{{%dapur}}', [
                'id' => $this->primaryKey(),
                'kode_dapur' => $this->string(30)->notNull()->unique(),
                'nama_dapur' => $this->string(120)->notNull(),
                'lokasi' => $this->string(150),
                'jenis_gender' => $this->string(10)->defaultValue('Putra'),
                'penanggung_jawab' => $this->string(100),
                'kapasitas' => $this->integer()->defaultValue(100),
                'status_aktif' => $this->smallInteger()->defaultValue(1),
                'keterangan' => $this->text(),
                'created_at' => $this->integer(),
                'updated_at' => $this->integer(),
            ]);
        }

        // 5. Ensure tingkatan_quran table
        if ($schema->getTableSchema('{{%tingkatan_quran}}', true) === null) {
            $this->createTable('{{%tingkatan_quran}}', [
                'id' => $this->primaryKey(),
                'nama_tingkatan' => $this->string(100)->notNull(),
                'kategori' => $this->string(50)->defaultValue('Al-Quran'),
                'urutan' => $this->integer()->defaultValue(1),
                'deskripsi' => $this->text(),
                'status_aktif' => $this->smallInteger()->defaultValue(1),
                'created_at' => $this->integer(),
                'updated_at' => $this->integer(),
            ]);
        }

        // 6. Key-value app_setting table for GPS status toggles (replaces unsafe runtime .txt writes)
        if ($schema->getTableSchema('{{%app_setting}}', true) === null) {
            $this->createTable('{{%app_setting}}', [
                'setting_key' => $this->string(100)->notNull(),
                'setting_value' => $this->text(),
                'updated_at' => $this->integer(),
                'PRIMARY KEY(setting_key)',
            ]);
        }

        // 7. Normalize empty role strings on legacy santri accounts to 'walisantri'
        $this->execute("UPDATE \"user\" SET role = 'walisantri' WHERE role IS NULL OR TRIM(role) = ''");

        // 8. Backfill santri.user_id by exact case-insensitive NIS match where unambiguous
        $this->execute("
            UPDATE santri s
            SET user_id = u.id
            FROM \"user\" u
            WHERE s.user_id IS NULL
              AND LOWER(u.role) IN ('walisantri', 'wali', 'santri', '2')
              AND LOWER(TRIM(s.nis)) = LOWER(TRIM(u.username))
        ");

        // 9. Performance & Integrity Indexes (idempotent IF NOT EXISTS on PostgreSQL)
        $indexes = [
            "CREATE INDEX IF NOT EXISTS idx_santri_unit_aktif ON santri (unit_id, status_aktif)",
            "CREATE INDEX IF NOT EXISTS idx_santri_user_id ON santri (user_id)",
            "CREATE INDEX IF NOT EXISTS idx_santri_nis ON santri (nis)",
            "CREATE INDEX IF NOT EXISTS idx_presensi_sesi_santri ON presensi (sesi_id, santri_id)",
            "CREATE INDEX IF NOT EXISTS idx_presensi_waktu_scan ON presensi (waktu_scan)",
            "CREATE INDEX IF NOT EXISTS idx_tagihan_santri_status ON tagihan (santri_id, status_tagihan)",
            "CREATE INDEX IF NOT EXISTS idx_pembayaran_order_id ON pembayaran (order_id)",
            "CREATE INDEX IF NOT EXISTS idx_pembayaran_tagihan_id ON pembayaran (tagihan_id)",
            "CREATE INDEX IF NOT EXISTS idx_riwayat_uang_saku_santri_id ON riwayat_uang_saku (santri_id)",
            "CREATE INDEX IF NOT EXISTS idx_riwayat_uang_saku_kantin ON riwayat_uang_saku (kantin_id)",
            "CREATE INDEX IF NOT EXISTS idx_nilai_pengampu_santri ON nilai (pengampu_id, santri_id)",
            "CREATE INDEX IF NOT EXISTS idx_kelas_santri_kelas_santri ON kelas_santri (kelas_id, santri_id)",
        ];
        foreach ($indexes as $sql) {
            $this->execute($sql);
        }
    }

    public function safeDown()
    {
        $this->execute("ALTER TABLE santri DROP CONSTRAINT IF EXISTS chk_santri_saldo_nonneg");
        $this->execute("ALTER TABLE santri DROP CONSTRAINT IF EXISTS chk_santri_limit_nonneg");
        if ($this->db->schema->getTableSchema('{{%app_setting}}', true) !== null) {
            $this->dropTable('{{%app_setting}}');
        }
        return true;
    }
}
