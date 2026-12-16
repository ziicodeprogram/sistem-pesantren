<?php

use yii\db\Migration;

class m260513_024435_create_modul_absensi_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
   public function safeUp()
    {
        // =======================================================
        // 1. UPDATE TABEL SANTRI (Tambah Komplek, Barcode, Foto)
        // =======================================================
        $this->addColumn('{{%santri}}', 'komplek', $this->string(10)->after('jenis_kelamin')); // cth: '1' atau '2'
        $this->addColumn('{{%santri}}', 'barcode', $this->string(50)->unique()->after('nis')); // Opsional, bisa pakai NIS
        $this->addColumn('{{%santri}}', 'foto', $this->string(255)->after('komplek')); // Nama file foto

        // =======================================================
        // 2. TABEL SESI ABSENSI (Gerbang Scan Barcode)
        // =======================================================
        $this->createTable('{{%sesi_absensi}}', [
            'id' => $this->primaryKey(),
            'unit_id' => $this->integer()->notNull(),
            'nama_sesi' => $this->string(100)->notNull(), // cth: "Makan Siang", "Ngaji Subuh", "Mapel Matematika"
            'kategori' => $this->string(20)->notNull(), // Pilihan: 'Formal', 'Ngaji', 'Jamaah', 'Makan'
            'pengampu_id' => $this->integer(), // Nullable: Wajib diisi JIKA kategori = 'Formal' (Relasi ke Jadwal)
            'komplek_target' => $this->string(10), // Nullable: Wajib diisi JIKA kategori = 'Makan' (Untuk validasi kunci)
            'tanggal' => $this->date()->notNull(),
            'waktu_mulai' => $this->time(),
            'waktu_selesai' => $this->time(),
            'status_aktif' => $this->integer()->defaultValue(1), // 1: Buka/Sedang Berjalan, 0: Tutup
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Relasi Sesi ke Unit & Pengampu (Jadwal)
        $this->createIndex('idx-sesi_absensi-unit_id', '{{%sesi_absensi}}', 'unit_id');
        $this->addForeignKey('fk-sesi_absensi-unit_id', '{{%sesi_absensi}}', 'unit_id', '{{%unit_pendidikan}}', 'id', 'CASCADE', 'CASCADE');
        
        $this->createIndex('idx-sesi_absensi-pengampu_id', '{{%sesi_absensi}}', 'pengampu_id');
        $this->addForeignKey('fk-sesi_absensi-pengampu_id', '{{%sesi_absensi}}', 'pengampu_id', '{{%pengampu}}', 'id', 'CASCADE', 'CASCADE');

        // =======================================================
        // 3. TABEL PRESENSI (Log / Riwayat Scan Santri)
        // =======================================================
        $this->createTable('{{%presensi}}', [
            'id' => $this->primaryKey(),
            'sesi_id' => $this->integer()->notNull(),
            'santri_id' => $this->integer()->notNull(),
            'waktu_scan' => $this->dateTime()->notNull(),
            'status_kehadiran' => $this->string(20)->defaultValue('Hadir'), // Hadir, Izin, Sakit, Alpha
            'keterangan' => $this->string(255),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Relasi Presensi ke Sesi & Santri
        $this->createIndex('idx-presensi-sesi_id', '{{%presensi}}', 'sesi_id');
        $this->addForeignKey('fk-presensi-sesi_id', '{{%presensi}}', 'sesi_id', '{{%sesi_absensi}}', 'id', 'CASCADE', 'CASCADE');

        $this->createIndex('idx-presensi-santri_id', '{{%presensi}}', 'santri_id');
        $this->addForeignKey('fk-presensi-santri_id', '{{%presensi}}', 'santri_id', '{{%santri}}', 'id', 'CASCADE', 'CASCADE');
    }

    public function safeDown()
    {
        // Hapus Tabel Presensi
        $this->dropForeignKey('fk-presensi-santri_id', '{{%presensi}}');
        $this->dropForeignKey('fk-presensi-sesi_id', '{{%presensi}}');
        $this->dropTable('{{%presensi}}');

        // Hapus Tabel Sesi
        $this->dropForeignKey('fk-sesi_absensi-pengampu_id', '{{%sesi_absensi}}');
        $this->dropForeignKey('fk-sesi_absensi-unit_id', '{{%sesi_absensi}}');
        $this->dropTable('{{%sesi_absensi}}');

        // Kembalikan Tabel Santri seperti semula
        $this->dropColumn('{{%santri}}', 'foto');
        $this->dropColumn('{{%santri}}', 'barcode');
        $this->dropColumn('{{%santri}}', 'komplek');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260513_024435_create_modul_absensi_tables cannot be reverted.\n";

        return false;
    }
    */
}
