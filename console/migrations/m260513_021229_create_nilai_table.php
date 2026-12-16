<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%nilai}}`.
 */
class m260513_021229_create_nilai_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%nilai}}', [
            'id' => $this->primaryKey(),
            
            // Relasi Utama
            'pengampu_id' => $this->integer()->notNull(), // Menyimpan info Guru, Mapel, Kelas, dan Tahun
            'santri_id' => $this->integer()->notNull(),   // Santri yang dinilai
            
            // Komponen Nilai (Diset default 0, menggunakan desimal agar bisa menampung nilai koma)
            'nilai_tugas' => $this->decimal(5, 2)->defaultValue(0),
            'nilai_uts' => $this->decimal(5, 2)->defaultValue(0),
            'nilai_uas' => $this->decimal(5, 2)->defaultValue(0),
            
            // Hasil Akhir
            'nilai_akhir' => $this->decimal(5, 2)->defaultValue(0),
            'grade' => $this->string(2), // Contoh: A, B, C, D, E
            
            // Catatan tambahan dari guru
            'keterangan' => $this->text(),
            
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // 1. Relasi ke Pengampu (Jadwal/Guru/Mapel)
        $this->createIndex(
            'idx-nilai-pengampu_id',
            '{{%nilai}}',
            'pengampu_id'
        );
        $this->addForeignKey(
            'fk-nilai-pengampu_id',
            '{{%nilai}}',
            'pengampu_id',
            '{{%pengampu}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // 2. Relasi ke Santri
        $this->createIndex(
            'idx-nilai-santri_id',
            '{{%nilai}}',
            'santri_id'
        );
        $this->addForeignKey(
            'fk-nilai-santri_id',
            '{{%nilai}}',
            'santri_id',
            '{{%santri}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        // Hapus relasi Santri
        $this->dropForeignKey('fk-nilai-santri_id', '{{%nilai}}');
        $this->dropIndex('idx-nilai-santri_id', '{{%nilai}}');

        // Hapus relasi Pengampu
        $this->dropForeignKey('fk-nilai-pengampu_id', '{{%nilai}}');
        $this->dropIndex('idx-nilai-pengampu_id', '{{%nilai}}');

        $this->dropTable('{{%nilai}}');
    }
}
