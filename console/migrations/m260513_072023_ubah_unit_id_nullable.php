<?php

use yii\db\Migration;

class m260513_072023_ubah_unit_id_nullable extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
       {
           // Mengubah kolom unit_id agar boleh kosong (NULL)
           $this->alterColumn('{{%sesi_absensi}}', 'unit_id', $this->integer()->null());
       }

       public function safeDown()
       {
           $this->alterColumn('{{%sesi_absensi}}', 'unit_id', $this->integer()->notNull());
       }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260513_072023_ubah_unit_id_nullable cannot be reverted.\n";

        return false;
    }
    */
}
