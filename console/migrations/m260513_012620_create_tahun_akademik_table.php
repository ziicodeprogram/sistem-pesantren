<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%tahun_akademik}}`.
 */
class m260513_012620_create_tahun_akademik_table extends Migration
{
    /**
     * {@inheritdoc}
     */
public function safeUp()
    {
        $this->createTable('{{%tahun_akademik}}', [
            'id' => $this->primaryKey(),
            'unit_id' => $this->integer()->notNull(),
            
            // Kolom untuk nama tahun, contoh: "2026/2027"
            'nama_tahun' => $this->string(20)->notNull(), 
            
            // Kolom untuk semester, contoh: "Ganjil" atau "Genap"
            'semester' => $this->string(10)->notNull(), 
            
            // Status untuk menandai semester mana yang sedang berjalan saat ini
            'status_aktif' => $this->boolean()->defaultValue(0), 
            
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Membuat index dan relasi ke tabel Unit Pendidikan
        $this->createIndex(
            'idx-tahun_akademik-unit_id',
            '{{%tahun_akademik}}',
            'unit_id'
        );

        $this->addForeignKey(
            'fk-tahun_akademik-unit_id',
            '{{%tahun_akademik}}',
            'unit_id',
            '{{%unit_pendidikan}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-tahun_akademik-unit_id', '{{%tahun_akademik}}');
        $this->dropIndex('idx-tahun_akademik-unit_id', '{{%tahun_akademik}}');
        $this->dropTable('{{%tahun_akademik}}');
    }
}
