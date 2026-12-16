<?php

use yii\db\Migration;

class m260512_132645_create_unit_pendidikan_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%unit_pendidikan}}', [
            'id' => $this->primaryKey(),
            'nama_unit' => $this->string(50)->notNull(), // Contoh: Pesantren, PAUD, MI, MTs, MA
            'keterangan' => $this->text(),
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('{{%unit_pendidikan}}');
    }
}