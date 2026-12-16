<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%guru}}`.
 */
class m260512_154243_create_guru_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%guru}}', [
            'id' => $this->primaryKey(),
            'unit_id' => $this->integer()->notNull(),
            'nip' => $this->string(30)->unique(),
            'nama_lengkap' => $this->string(100)->notNull(),
            'jenis_kelamin' => $this->string(1)->notNull(),
            'pendidikan_terakhir' => $this->string(50),
            'no_telepon' => $this->string(15),
            'status_aktif' => $this->boolean()->defaultValue(1), // 1 = Aktif, 0 = Non-aktif
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Membuat relasi (Foreign Key) agar terhubung dengan Unit Pendidikan
        $this->createIndex(
            'idx-guru-unit_id',
            '{{%guru}}',
            'unit_id'
        );

        $this->addForeignKey(
            'fk-guru-unit_id',
            '{{%guru}}',
            'unit_id',
            '{{%unit_pendidikan}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-guru-unit_id', '{{%guru}}');
        $this->dropIndex('idx-guru-unit_id', '{{%guru}}');
        $this->dropTable('{{%guru}}');
    }
}
