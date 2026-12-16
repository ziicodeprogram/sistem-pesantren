<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%pengampu}}`.
 */
class m260513_020055_create_pengampu_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%pengampu}}', [
            'id' => $this->primaryKey(),
            'unit_id' => $this->integer()->notNull(),
            'tahun_akademik_id' => $this->integer()->notNull(),
            'kelas_id' => $this->integer()->notNull(),
            'mata_pelajaran_id' => $this->integer()->notNull(),
            'guru_id' => $this->integer()->notNull(),
            
            // Kolom Jadwal
            'hari' => $this->string(20), // Contoh: Senin, Selasa
            'waktu_mulai' => $this->time(), // Contoh: 07:00:00
            'waktu_selesai' => $this->time(), // Contoh: 08:30:00
            
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // 1. Relasi ke Unit Pendidikan
        $this->createIndex('idx-pengampu-unit_id', '{{%pengampu}}', 'unit_id');
        $this->addForeignKey('fk-pengampu-unit_id', '{{%pengampu}}', 'unit_id', '{{%unit_pendidikan}}', 'id', 'CASCADE', 'CASCADE');

        // 2. Relasi ke Tahun Akademik
        $this->createIndex('idx-pengampu-tahun_akademik_id', '{{%pengampu}}', 'tahun_akademik_id');
        $this->addForeignKey('fk-pengampu-tahun_akademik_id', '{{%pengampu}}', 'tahun_akademik_id', '{{%tahun_akademik}}', 'id', 'CASCADE', 'CASCADE');

        // 3. Relasi ke Kelas
        $this->createIndex('idx-pengampu-kelas_id', '{{%pengampu}}', 'kelas_id');
        $this->addForeignKey('fk-pengampu-kelas_id', '{{%pengampu}}', 'kelas_id', '{{%kelas}}', 'id', 'CASCADE', 'CASCADE');

        // 4. Relasi ke Mata Pelajaran
        $this->createIndex('idx-pengampu-mata_pelajaran_id', '{{%pengampu}}', 'mata_pelajaran_id');
        $this->addForeignKey('fk-pengampu-mata_pelajaran_id', '{{%pengampu}}', 'mata_pelajaran_id', '{{%mata_pelajaran}}', 'id', 'CASCADE', 'CASCADE');

        // 5. Relasi ke Guru
        $this->createIndex('idx-pengampu-guru_id', '{{%pengampu}}', 'guru_id');
        $this->addForeignKey('fk-pengampu-guru_id', '{{%pengampu}}', 'guru_id', '{{%guru}}', 'id', 'CASCADE', 'CASCADE');
    }

    public function safeDown()
    {
        // Menghapus semua relasi saat di-rollback (urutannya dari bawah ke atas)
        $this->dropForeignKey('fk-pengampu-guru_id', '{{%pengampu}}');
        $this->dropIndex('idx-pengampu-guru_id', '{{%pengampu}}');

        $this->dropForeignKey('fk-pengampu-mata_pelajaran_id', '{{%pengampu}}');
        $this->dropIndex('idx-pengampu-mata_pelajaran_id', '{{%pengampu}}');

        $this->dropForeignKey('fk-pengampu-kelas_id', '{{%pengampu}}');
        $this->dropIndex('idx-pengampu-kelas_id', '{{%pengampu}}');

        $this->dropForeignKey('fk-pengampu-tahun_akademik_id', '{{%pengampu}}');
        $this->dropIndex('idx-pengampu-tahun_akademik_id', '{{%pengampu}}');

        $this->dropForeignKey('fk-pengampu-unit_id', '{{%pengampu}}');
        $this->dropIndex('idx-pengampu-unit_id', '{{%pengampu}}');

        $this->dropTable('{{%pengampu}}');
    }
}
