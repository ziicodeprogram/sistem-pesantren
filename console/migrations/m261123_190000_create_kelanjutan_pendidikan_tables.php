<?php

use yii\db\Migration;

/**
 * Menambahkan tabel riwayat pendidikan santri (`santri_riwayat_pendidikan`) dan
 * tabel pengelolaan kelanjutan pendidikan (`kelanjutan_pendidikan`) tanpa mengubah
 * atau menghapus tabel maupun data historis yang sudah ada.
 */
class m261123_190000_create_kelanjutan_pendidikan_tables extends Migration
{
    public function safeUp()
    {
        // 1. Tabel santri_riwayat_pendidikan (Enrollment & Jejak Pendidikan Santri)
        if ($this->db->getTableSchema('{{%santri_riwayat_pendidikan}}', true) === null) {
            $this->createTable('{{%santri_riwayat_pendidikan}}', [
                'id'                  => $this->primaryKey(),
                'santri_id'           => $this->integer()->notNull(),
                'unit_id'             => $this->integer()->null(),
                'kelas_id'            => $this->integer()->null(),
                'tahun_akademik_id'   => $this->integer()->null(),
                'tahun_ajaran'        => $this->string(30)->notNull(),
                'jenjang'             => $this->string(50)->null(),
                'nama_kelas_snapshot' => $this->string(100)->null(),
                'status'              => $this->string(30)->notNull()->defaultValue('aktif'),
                'sumber'              => $this->string(30)->notNull()->defaultValue('kelanjutan'),
                'tanggal_mulai'       => $this->date()->null(),
                'tanggal_selesai'     => $this->date()->null(),
                'catatan'             => $this->text()->null(),
                'created_by'          => $this->integer()->null(),
                'created_at'          => $this->integer()->notNull(),
                'updated_at'          => $this->integer()->notNull(),
            ]);

            $this->addForeignKey(
                'fk_srp_santri',
                '{{%santri_riwayat_pendidikan}}',
                'santri_id',
                '{{%santri}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_srp_unit',
                '{{%santri_riwayat_pendidikan}}',
                'unit_id',
                '{{%unit_pendidikan}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_srp_kelas',
                '{{%santri_riwayat_pendidikan}}',
                'kelas_id',
                '{{%kelas}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_srp_tahun_akademik',
                '{{%santri_riwayat_pendidikan}}',
                'tahun_akademik_id',
                '{{%tahun_akademik}}',
                'id',
                'SET NULL',
                'CASCADE'
            );

            $this->createIndex('idx_srp_santri_status', '{{%santri_riwayat_pendidikan}}', ['santri_id', 'status']);
            $this->createIndex('idx_srp_unit_tahun', '{{%santri_riwayat_pendidikan}}', ['unit_id', 'tahun_ajaran']);

            // Partial unique index PostgreSQL: mencegah duplikasi enrollment aktif di unit tujuan yang sama
            if ($this->db->driverName === 'pgsql') {
                $this->execute(
                    "CREATE UNIQUE INDEX uq_santri_riwayat_aktif_unit "
                    . "ON santri_riwayat_pendidikan (santri_id, unit_id) "
                    . "WHERE status = 'aktif' AND unit_id IS NOT NULL"
                );
            }
        }

        // 2. Tabel kelanjutan_pendidikan (Proses & Jejak Kelanjutan Pendidikan per Tahun Ajaran)
        if ($this->db->getTableSchema('{{%kelanjutan_pendidikan}}', true) === null) {
            $this->createTable('{{%kelanjutan_pendidikan}}', [
                'id'                       => $this->primaryKey(),
                'santri_id'                => $this->integer()->notNull(),
                'unit_asal_id'             => $this->integer()->null(),
                'kelas_asal_id'            => $this->integer()->null(),
                'jenjang_asal'             => $this->string(50)->null(),
                'nama_kelas_asal'          => $this->string(100)->null(),
                'tahun_akademik_asal_id'   => $this->integer()->null(),
                'tahun_ajaran_asal'        => $this->string(30)->notNull(),
                'status_kelanjutan'        => $this->string(40)->notNull()->defaultValue('belum_diproses'),
                'unit_tujuan_id'           => $this->integer()->null(),
                'tahun_akademik_tujuan_id' => $this->integer()->null(),
                'tahun_ajaran_tujuan'      => $this->string(30)->null(),
                'jenjang_tujuan'           => $this->string(50)->null(),
                'kelas_tujuan_id'          => $this->integer()->null(),
                'sekolah_tujuan_luar'      => $this->string(150)->null(),
                'alasan_keterangan'        => $this->text()->null(),
                'ppdb_id'                  => $this->integer()->null(),
                'riwayat_aktivitas'        => $this->text()->null(),
                'diproses_oleh'            => $this->integer()->null(),
                'diproses_pada'            => $this->integer()->null(),
                'created_at'               => $this->integer()->notNull(),
                'updated_at'               => $this->integer()->notNull(),
            ]);

            $this->addForeignKey(
                'fk_kp_santri',
                '{{%kelanjutan_pendidikan}}',
                'santri_id',
                '{{%santri}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_kp_unit_asal',
                '{{%kelanjutan_pendidikan}}',
                'unit_asal_id',
                '{{%unit_pendidikan}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_kp_unit_tujuan',
                '{{%kelanjutan_pendidikan}}',
                'unit_tujuan_id',
                '{{%unit_pendidikan}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_kp_kelas_asal',
                '{{%kelanjutan_pendidikan}}',
                'kelas_asal_id',
                '{{%kelas}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_kp_kelas_tujuan',
                '{{%kelanjutan_pendidikan}}',
                'kelas_tujuan_id',
                '{{%kelas}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_kp_ta_asal',
                '{{%kelanjutan_pendidikan}}',
                'tahun_akademik_asal_id',
                '{{%tahun_akademik}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_kp_ta_tujuan',
                '{{%kelanjutan_pendidikan}}',
                'tahun_akademik_tujuan_id',
                '{{%tahun_akademik}}',
                'id',
                'SET NULL',
                'CASCADE'
            );
            $this->addForeignKey(
                'fk_kp_ppdb',
                '{{%kelanjutan_pendidikan}}',
                'ppdb_id',
                '{{%pendaftaran_ppdb}}',
                'id',
                'SET NULL',
                'CASCADE'
            );

            // Proteksi anti-proses ganda untuk santri dan tahun ajaran asal yang sama
            $this->createIndex(
                'uq_kp_santri_tahun_asal',
                '{{%kelanjutan_pendidikan}}',
                ['santri_id', 'tahun_ajaran_asal'],
                true
            );
            $this->createIndex('idx_kp_status_tahun', '{{%kelanjutan_pendidikan}}', ['status_kelanjutan', 'tahun_ajaran_asal']);
            $this->createIndex('idx_kp_unit_asal', '{{%kelanjutan_pendidikan}}', ['unit_asal_id', 'status_kelanjutan']);
            $this->createIndex('idx_kp_unit_tujuan', '{{%kelanjutan_pendidikan}}', ['unit_tujuan_id', 'status_kelanjutan']);
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('{{%kelanjutan_pendidikan}}', true) !== null) {
            $this->dropTable('{{%kelanjutan_pendidikan}}');
        }
        if ($this->db->getTableSchema('{{%santri_riwayat_pendidikan}}', true) !== null) {
            $this->dropTable('{{%santri_riwayat_pendidikan}}');
        }
    }
}
