<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%mata_pelajaran}}`.
 */
class m260513_014858_create_mata_pelajaran_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%mata_pelajaran}}', [
            'id' => $this->primaryKey(),
            'unit_id' => $this->integer()->notNull(),
            'kode_mapel' => $this->string(20)->notNull(), // Contoh: PAI-01, MAT-01
            'nama_mapel' => $this->string(100)->notNull(), // Contoh: Fikih, Matematika
            
            // Kelompok mapel (misal: Kelompok A Nasional, Kelompok B Muatan Lokal, Kepesantrenan)
            'kelompok' => $this->string(50), 
            
            'status_aktif' => $this->boolean()->defaultValue(1), // 1 = Aktif, 0 = Non-aktif
            
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Membuat relasi ke tabel Unit Pendidikan agar aman dengan Multi-Tenancy
        $this->createIndex(
            'idx-mata_pelajaran-unit_id',
            '{{%mata_pelajaran}}',
            'unit_id'
        );

        $this->addForeignKey(
            'fk-mata_pelajaran-unit_id',
            '{{%mata_pelajaran}}',
            'unit_id',
            '{{%unit_pendidikan}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-mata_pelajaran-unit_id', '{{%mata_pelajaran}}');
        $this->dropIndex('idx-mata_pelajaran-unit_id', '{{%mata_pelajaran}}');
        $this->dropTable('{{%mata_pelajaran}}');
    }
}
