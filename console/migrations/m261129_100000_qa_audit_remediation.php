<?php

use yii\db\Migration;

/**
 * QA Audit Remediation Migration:
 * 1. Add auto_alpa_processed_at to sesi_absensi
 * 2. Create tahfidz_setoran table (Ziyadah / Deresan / Murojaah)
 * 3. Create nilai_madin_riwayat table (Historical Madin grades per tahun ajaran & semester)
 * 4. Create absensi_gerbang table (School-gate arrival & dismissal attendance)
 */
class m261129_100000_qa_audit_remediation extends Migration
{
    public function safeUp()
    {
        // 1. Track Auto-Alpa processing independently from status_aktif
        $sesiSchema = $this->db->getTableSchema('{{%sesi_absensi}}', true);
        if ($sesiSchema && !isset($sesiSchema->columns['auto_alpa_processed_at'])) {
            $this->addColumn('{{%sesi_absensi}}', 'auto_alpa_processed_at', $this->timestamp()->null());
            $this->createIndex(
                'idx_sesi_absensi_auto_alpa',
                '{{%sesi_absensi}}',
                ['kategori', 'tanggal', 'auto_alpa_processed_at']
            );
        }

        // 2. Modul Tahfidz: Pencatatan Ziyadah, Deresan & Murojaah
        if ($this->db->getTableSchema('{{%tahfidz_setoran}}', true) === null) {
            $this->createTable('{{%tahfidz_setoran}}', [
                'id' => $this->primaryKey(),
                'santri_id' => $this->integer()->notNull(),
                'ustadz_id' => $this->integer()->null(),
                'tanggal' => $this->date()->notNull(),
                'jenis' => $this->string(20)->notNull()->defaultValue('Ziyadah'), // Ziyadah, Deresan, Murojaah
                'juz' => $this->smallInteger()->notNull()->defaultValue(1),
                'surah' => $this->string(100)->notNull(),
                'ayat_mulai' => $this->integer()->null(),
                'ayat_selesai' => $this->integer()->null(),
                'predikat' => $this->string(30)->notNull()->defaultValue('Jayyid'), // Mumtaz, Jayyid Jiddan, Jayyid, Maqbul, Ulang
                'catatan' => $this->text()->null(),
                'created_by' => $this->integer()->null(),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->createIndex('idx_tahfidz_setoran_santri_tgl', '{{%tahfidz_setoran}}', ['santri_id', 'tanggal']);
            $this->createIndex('idx_tahfidz_setoran_tgl_jenis', '{{%tahfidz_setoran}}', ['tanggal', 'jenis']);
            $this->addForeignKey(
                'fk_tahfidz_setoran_santri',
                '{{%tahfidz_setoran}}',
                'santri_id',
                '{{%santri}}',
                'id',
                'CASCADE',
                'CASCADE'
            );
        }

        // 3. Normalisasi Nilai Rapor Madin Historis per Tahun Ajaran & Semester
        if ($this->db->getTableSchema('{{%nilai_madin_riwayat}}', true) === null) {
            $this->createTable('{{%nilai_madin_riwayat}}', [
                'id' => $this->primaryKey(),
                'santri_id' => $this->integer()->notNull(),
                'tahun_ajaran_id' => $this->integer()->notNull(),
                'semester' => $this->string(20)->notNull()->defaultValue('Ganjil'),
                'mapel_key' => $this->string(64)->notNull(),
                'nilai' => $this->integer()->null(),
                'updated_by' => $this->integer()->null(),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->createIndex(
                'uq_nilai_madin_riwayat_unique',
                '{{%nilai_madin_riwayat}}',
                ['santri_id', 'tahun_ajaran_id', 'semester', 'mapel_key'],
                true
            );
            $this->createIndex('idx_nilai_madin_riwayat_santri', '{{%nilai_madin_riwayat}}', ['santri_id', 'tahun_ajaran_id']);
            $this->addForeignKey(
                'fk_nilai_madin_riwayat_santri',
                '{{%nilai_madin_riwayat}}',
                'santri_id',
                '{{%santri}}',
                'id',
                'CASCADE',
                'CASCADE'
            );
        }

        // 4. Absensi Gerbang Sekolah (Masuk & Pulang Harian)
        if ($this->db->getTableSchema('{{%absensi_gerbang}}', true) === null) {
            $this->createTable('{{%absensi_gerbang}}', [
                'id' => $this->primaryKey(),
                'santri_id' => $this->integer()->notNull(),
                'unit_id' => $this->integer()->null(),
                'tanggal' => $this->date()->notNull(),
                'jam_masuk' => $this->time()->null(),
                'status_masuk' => $this->string(20)->null(), // Hadir, Terlambat
                'jam_pulang' => $this->time()->null(),
                'status_pulang' => $this->string(20)->null(), // Pulang, Pulang Awal
                'petugas_id' => $this->integer()->null(),
                'catatan' => $this->string(255)->null(),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->createIndex('uq_absensi_gerbang_santri_tgl', '{{%absensi_gerbang}}', ['santri_id', 'tanggal'], true);
            $this->createIndex('idx_absensi_gerbang_tgl_unit', '{{%absensi_gerbang}}', ['tanggal', 'unit_id']);
            $this->addForeignKey(
                'fk_absensi_gerbang_santri',
                '{{%absensi_gerbang}}',
                'santri_id',
                '{{%santri}}',
                'id',
                'CASCADE',
                'CASCADE'
            );
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('{{%absensi_gerbang}}', true) !== null) {
            $this->dropTable('{{%absensi_gerbang}}');
        }
        if ($this->db->getTableSchema('{{%nilai_madin_riwayat}}', true) !== null) {
            $this->dropTable('{{%nilai_madin_riwayat}}');
        }
        if ($this->db->getTableSchema('{{%tahfidz_setoran}}', true) !== null) {
            $this->dropTable('{{%tahfidz_setoran}}');
        }
        $sesiSchema = $this->db->getTableSchema('{{%sesi_absensi}}', true);
        if ($sesiSchema && isset($sesiSchema->columns['auto_alpa_processed_at'])) {
            $this->dropIndex('idx_sesi_absensi_auto_alpa', '{{%sesi_absensi}}');
            $this->dropColumn('{{%sesi_absensi}}', 'auto_alpa_processed_at');
        }
    }
}
