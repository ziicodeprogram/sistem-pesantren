<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%pesan_pengaduan}}`.
 */
class m261004_110000_create_pesan_pengaduan_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        if ($this->db->getTableSchema('{{%pesan_pengaduan}}', true) === null) {
            $this->createTable('{{%pesan_pengaduan}}', [
                'id' => $this->primaryKey(),
                'nama' => $this->string(255)->notNull(),
                'email' => $this->string(255)->notNull(),
                'whatsapp' => $this->string(50)->null(),
                'subjek' => $this->string(255)->notNull(),
                'pesan' => $this->text()->notNull(),
                'status' => $this->string(50)->defaultValue('Baru'),
                'ip_address' => $this->string(50)->null(),
                'user_agent' => $this->text()->null(),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->createIndex(
                '{{%idx-pesan_pengaduan-status}}',
                '{{%pesan_pengaduan}}',
                'status'
            );

            $this->createIndex(
                '{{%idx-pesan_pengaduan-created_at}}',
                '{{%pesan_pengaduan}}',
                'created_at'
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%pesan_pengaduan}}');
    }
}
