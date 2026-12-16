<?php

use yii\db\Migration;

class m260513_085200_tambah_role_dan_guru_id_pada_user extends Migration
{
    /**
     * {@inheritdoc}
     */
  public function safeUp()
    {
        // Baris pembuatan 'role' dihapus karena ternyata di database sudah ada.
        
        // Kita langsung tambahkan kolom untuk kaitan ke tabel guru saja:
        $this->addColumn('{{%user}}', 'guru_id', $this->integer()->null());
    }

    public function safeDown()
    {
        // Baris penghapusan 'role' juga dihapus:
        $this->dropColumn('{{%user}}', 'guru_id');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260513_085200_tambah_role_dan_guru_id_pada_user cannot be reverted.\n";

        return false;
    }
    */
}
