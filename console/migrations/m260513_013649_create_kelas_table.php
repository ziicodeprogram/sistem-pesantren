<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%kelas}}`.
 */
class m260513_013649_create_kelas_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%kelas}}', [
            'id' => $this->primaryKey(),
            'unit_id' => $this->integer()->notNull(),
            'tahun_akademik_id' => $this->integer()->notNull(),
            'guru_id' => $this->integer()->notNull(), // Ini untuk Wali Kelas
            
            'nama_kelas' => $this->string(50)->notNull(), // Contoh: "Kelas 7A", "10 IPA 1"
            'kapasitas' => $this->integer()->defaultValue(30), // Kapasitas maksimal santri di kelas
            
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // 1. Relasi ke Unit Pendidikan
        $this->createIndex('idx-kelas-unit_id', '{{%kelas}}', 'unit_id');
        $this->addForeignKey(
            'fk-kelas-unit_id', '{{%kelas}}', 'unit_id', '{{%unit_pendidikan}}', 'id', 'CASCADE', 'CASCADE'
        );

        // 2. Relasi ke Tahun Akademik
        $this->createIndex('idx-kelas-tahun_akademik_id', '{{%kelas}}', 'tahun_akademik_id');
        $this->addForeignKey(
            'fk-kelas-tahun_akademik_id', '{{%kelas}}', 'tahun_akademik_id', '{{%tahun_akademik}}', 'id', 'CASCADE', 'CASCADE'
        );

        // 3. Relasi ke Guru (Sebagai Wali Kelas)
        $this->createIndex('idx-kelas-guru_id', '{{%kelas}}', 'guru_id');
        $this->addForeignKey(
            'fk-kelas-guru_id', '{{%kelas}}', 'guru_id', '{{%guru}}', 'id', 'CASCADE', 'CASCADE'
        );
    }

    public function safeDown()
    {
        // Hapus relasi Guru
        $this->dropForeignKey('fk-kelas-guru_id', '{{%kelas}}');
        $this->dropIndex('idx-kelas-guru_id', '{{%kelas}}');

        // Hapus relasi Tahun Akademik
        $this->dropForeignKey('fk-kelas-tahun_akademik_id', '{{%kelas}}');
        $this->dropIndex('idx-kelas-tahun_akademik_id', '{{%kelas}}');

        // Hapus relasi Unit Pendidikan
        $this->dropForeignKey('fk-kelas-unit_id', '{{%kelas}}');
        $this->dropIndex('idx-kelas-unit_id', '{{%kelas}}');

        $this->dropTable('{{%kelas}}');
    }
}
