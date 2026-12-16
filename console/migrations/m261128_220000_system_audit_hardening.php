<?php

use yii\db\Migration;

/**
 * Hardening skema database hasil Comprehensive System Audit:
 * 1. Unique indexes anti-duplikasi (presensi harian, pembayaran order+tagihan, absen_harian, tahun_akademik)
 * 2. Konversi FK master berbahaya dari ON DELETE CASCADE -> ON DELETE RESTRICT
 * 3. Perbaikan data historis riwayat_uang_saku.kantin_id (user_id -> kantin.id)
 * 4. Tabel immutable audit_log + pendaftaran_ppdb.token_expires_at + optimistic lock_version
 * 5. Penambahan index performa pada kolom finansial, presensi, dan FK panas
 * 6. Keselarasan kolom dapur & tingkatan_quran untuk DB hasil migrasi baru
 */
class m261128_220000_system_audit_hardening extends Migration
{
    public function safeUp()
    {
        $db = $this->db;
        $driver = $db->driverName;

        // 1. Tabel audit_log (immutable operational audit trail)
        if ($db->getTableSchema('{{%audit_log}}', true) === null) {
            $this->createTable('{{%audit_log}}', [
                'id' => $this->primaryKey(),
                'user_id' => $this->integer()->null(),
                'username' => $this->string(100)->null(),
                'role' => $this->string(50)->null(),
                'action' => $this->string(100)->notNull(),
                'model_class' => $this->string(120)->notNull(),
                'model_id' => $this->string(64)->null(),
                'old_values' => $this->text()->null(),
                'new_values' => $this->text()->null(),
                'ip_address' => $this->string(45)->null(),
                'created_at' => $this->integer()->notNull(),
            ]);
            $this->createIndex('idx_audit_log_model', '{{%audit_log}}', ['model_class', 'model_id']);
            $this->createIndex('idx_audit_log_user', '{{%audit_log}}', ['user_id', 'created_at']);
            $this->createIndex('idx_audit_log_created', '{{%audit_log}}', ['created_at']);
        }

        // 2. Kolom pendaftaran_ppdb.token_expires_at & optimistic lock_version
        $ppdbSchema = $db->getTableSchema('{{%pendaftaran_ppdb}}', true);
        if ($ppdbSchema !== null && !isset($ppdbSchema->columns['token_expires_at'])) {
            $this->addColumn('{{%pendaftaran_ppdb}}', 'token_expires_at', $this->dateTime()->null());
        }
        foreach (['santri', 'tagihan', 'pendaftaran_ppdb'] as $tbl) {
            $sch = $db->getTableSchema("{{%{$tbl}}}", true);
            if ($sch !== null && !isset($sch->columns['lock_version'])) {
                $this->addColumn("{{%{$tbl}}}", 'lock_version', $this->integer()->notNull()->defaultValue(0));
            }
        }

        // 3. Keselarasan kolom dapur & tingkatan_quran untuk DB migrasi baru
        $dapurSchema = $db->getTableSchema('{{%dapur}}', true);
        if ($dapurSchema !== null) {
            if (!isset($dapurSchema->columns['kapasitas_porsi'])) {
                $this->addColumn('{{%dapur}}', 'kapasitas_porsi', $this->integer()->defaultValue(0));
            }
            if (!isset($dapurSchema->columns['telepon'])) {
                $this->addColumn('{{%dapur}}', 'telepon', $this->string(30)->null());
            }
            if (!isset($dapurSchema->columns['komplek_santri'])) {
                $this->addColumn('{{%dapur}}', 'komplek_santri', $this->string(100)->null());
            }
        }
        $tqSchema = $db->getTableSchema('{{%tingkatan_quran}}', true);
        if ($tqSchema !== null && !isset($tqSchema->columns['warna_badge'])) {
            $this->addColumn('{{%tingkatan_quran}}', 'warna_badge', $this->string(30)->defaultValue('success'));
        }

        // 4. Perbaikan data historis riwayat_uang_saku.kantin_id (user_id -> kantin.id)
        if ($db->getTableSchema('{{%riwayat_uang_saku}}', true) !== null && $db->getTableSchema('{{%kantin}}', true) !== null) {
            if ($driver === 'pgsql') {
                $this->execute("
                    UPDATE {{%riwayat_uang_saku}} r
                    SET kantin_id = k.id
                    FROM {{%kantin}} k
                    WHERE r.kantin_id = k.user_id
                      AND NOT EXISTS (SELECT 1 FROM {{%kantin}} k2 WHERE k2.id = r.kantin_id)
                ");
            }
        }

        // 5. Unique indexes anti-duplikasi (PostgreSQL-safe)
        if ($driver === 'pgsql') {
            // Presensi: maksimal 1 baris per (sesi_id, santri_id, tanggal)
            $this->execute("
                CREATE UNIQUE INDEX IF NOT EXISTS uq_presensi_sesi_santri_hari
                ON {{%presensi}} (sesi_id, santri_id, (CAST(waktu_scan AS DATE)))
                WHERE waktu_scan IS NOT NULL
            ");
            // Pembayaran: 1 order_id + tagihan_id unik (tetap mendukung multi-bill checkout INV-MULT-*)
            $this->execute("
                CREATE UNIQUE INDEX IF NOT EXISTS uq_pembayaran_order_tagihan
                ON {{%pembayaran}} (order_id, tagihan_id)
                WHERE order_id IS NOT NULL AND order_id <> ''
            ");
            // Absen Harian Guru: 1 baris per (guru_id, tanggal)
            $this->execute("
                CREATE UNIQUE INDEX IF NOT EXISTS uq_absen_harian_guru_tanggal
                ON {{%absen_harian}} (guru_id, tanggal)
                WHERE guru_id IS NOT NULL AND tanggal IS NOT NULL
            ");
            // Tahun Akademik: 1 baris unik per (unit_id, nama_tahun, semester)
            $this->execute("
                CREATE UNIQUE INDEX IF NOT EXISTS uq_tahun_akademik_unit_tahun_sem
                ON {{%tahun_akademik}} (COALESCE(unit_id, 0), nama_tahun, semester)
            ");

            // 6. Konversi FK master berbahaya dari ON DELETE CASCADE -> ON DELETE RESTRICT
            $cascadeToRestrict = [
                ['santri', 'unit_id', 'unit_pendidikan', 'id'],
                ['guru', 'unit_id', 'unit_pendidikan', 'id'],
                ['kelas', 'guru_id', 'guru', 'id'],
                ['kelas', 'tahun_akademik_id', 'tahun_akademik', 'id'],
                ['kelas', 'unit_id', 'unit_pendidikan', 'id'],
                ['mata_pelajaran', 'unit_id', 'unit_pendidikan', 'id'],
                ['tahun_akademik', 'unit_id', 'unit_pendidikan', 'id'],
                ['pembayaran', 'tagihan_id', 'tagihan', 'id'],
                ['pengampu', 'guru_id', 'guru', 'id'],
                ['pengampu', 'kelas_id', 'kelas', 'id'],
                ['pengampu', 'mata_pelajaran_id', 'mata_pelajaran', 'id'],
                ['pengampu', 'tahun_akademik_id', 'tahun_akademik', 'id'],
                ['pengampu', 'unit_id', 'unit_pendidikan', 'id'],
            ];

            foreach ($cascadeToRestrict as [$table, $col, $refTable, $refCol]) {
                $fkName = $db->createCommand("
                    SELECT tc.constraint_name
                    FROM information_schema.table_constraints tc
                    JOIN information_schema.key_column_usage kcu
                      ON tc.constraint_name = kcu.constraint_name AND tc.table_schema = kcu.table_schema
                    JOIN information_schema.referential_constraints rc
                      ON rc.constraint_name = tc.constraint_name AND rc.constraint_schema = tc.table_schema
                    WHERE tc.constraint_type = 'FOREIGN KEY'
                      AND tc.table_schema = 'public'
                      AND tc.table_name = :tbl
                      AND kcu.column_name = :col
                      AND rc.delete_rule = 'CASCADE'
                    LIMIT 1
                ", [':tbl' => $table, ':col' => $col])->queryScalar();

                if ($fkName) {
                    $safeFk = str_replace('"', '', (string)$fkName);
                    $this->execute("ALTER TABLE \"{$table}\" DROP CONSTRAINT \"{$safeFk}\"");
                    $this->execute("ALTER TABLE \"{$table}\" ADD CONSTRAINT \"{$safeFk}\" FOREIGN KEY (\"{$col}\") REFERENCES \"{$refTable}\" (\"{$refCol}\") ON DELETE RESTRICT ON UPDATE CASCADE");
                }
            }
        }

        // 7. Index performa untuk skala 500+ santri & ribuan transaksi
        $indexes = [
            ['idx_pembayaran_tagihan_status', 'pembayaran', ['tagihan_id', 'status_transaksi']],
            ['idx_pembayaran_status_waktu', 'pembayaran', ['status_transaksi', 'waktu_bayar']],
            ['idx_riwayat_saku_santri_jenis_tgl', 'riwayat_uang_saku', ['santri_id', 'jenis_transaksi', 'created_at']],
            ['idx_riwayat_saku_jenis_tgl', 'riwayat_uang_saku', ['jenis_transaksi', 'created_at']],
            ['idx_tagihan_status_tempo', 'tagihan', ['status_tagihan', 'jatuh_tempo']],
            ['idx_tagihan_created', 'tagihan', ['created_at']],
            ['idx_pengeluaran_tgl_unit', 'pengeluaran_kas', ['tanggal', 'kategori_unit']],
            ['idx_pemasukan_eks_tgl_unit', 'pemasukan_eksternal', ['tanggal', 'kategori_unit']],
            ['idx_distribusi_tgl_unit', 'distribusi_dana', ['tanggal', 'kategori_unit']],
            ['idx_penggajian_bulan_unit', 'penggajian', ['bulan_gaji', 'kategori_unit']],
            ['idx_penggajian_guru', 'penggajian', ['guru_id']],
            ['idx_santri_dapur', 'santri', ['dapur_id']],
            ['idx_santri_kamar', 'santri', ['kamar_id']],
            ['idx_santri_kelas_madin', 'santri', ['kelas_madin_id']],
            ['idx_pelanggaran_santri_id', 'pelanggaran_santri', ['santri_id']],
            ['idx_santri_pulang_unit', 'santri_pulang', ['unit_id']],
            ['idx_santri_pulang_kelas', 'santri_pulang', ['kelas_id']],
            ['idx_ppdb_santri_id', 'pendaftaran_ppdb', ['santri_id']],
            ['idx_absen_harian_guru', 'absen_harian', ['guru_id']],
            ['idx_absen_mengajar_guru', 'absen_mengajar', ['guru_id']],
            ['idx_sesi_absensi_dapur', 'sesi_absensi', ['dapur_id']],
            ['idx_guru_user_id', 'guru', ['user_id']],
            ['idx_user_guru_id', 'user', ['guru_id']],
            ['idx_nilai_ekstra_santri', 'nilai_ekstra', ['santri_id']],
            ['idx_prestasi_siswa_santri', 'prestasi_siswa', ['santri_id']],
        ];

        foreach ($indexes as [$idxName, $table, $cols]) {
            $sch = $db->getTableSchema("{{%{$table}}}", true);
            if ($sch === null) {
                continue;
            }
            $allExist = true;
            foreach ($cols as $c) {
                if (!isset($sch->columns[$c])) {
                    $allExist = false;
                    break;
                }
            }
            if (!$allExist) {
                continue;
            }
            if ($driver === 'pgsql') {
                $colSql = implode(', ', array_map(fn($c) => "\"{$c}\"", $cols));
                $this->execute("CREATE INDEX IF NOT EXISTS \"{$idxName}\" ON \"{$table}\" ({$colSql})");
            } else {
                try {
                    $this->createIndex($idxName, "{{%{$table}}}", $cols);
                } catch (\Throwable $e) {
                }
            }
        }
    }

    public function safeDown()
    {
        $db = $this->db;
        if ($db->driverName === 'pgsql') {
            $this->execute("DROP INDEX IF EXISTS uq_presensi_sesi_santri_hari");
            $this->execute("DROP INDEX IF EXISTS uq_pembayaran_order_tagihan");
            $this->execute("DROP INDEX IF EXISTS uq_absen_harian_guru_tanggal");
            $this->execute("DROP INDEX IF EXISTS uq_tahun_akademik_unit_tahun_sem");
        }
        if ($db->getTableSchema('{{%audit_log}}', true) !== null) {
            $this->dropTable('{{%audit_log}}');
        }
    }
}
