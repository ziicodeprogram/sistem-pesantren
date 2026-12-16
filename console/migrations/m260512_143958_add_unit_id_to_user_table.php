<?php

use yii\db\Migration;

class m260512_143958_add_unit_id_to_user_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Menambahkan kolom role (1 = Superadmin, 2 = Admin Unit)
        $this->addColumn('{{%user}}', 'role', $this->integer(2)->defaultValue(2)->after('email'));
        
        // Menambahkan kolom unit_id untuk mengetahui admin ini ditugaskan di unit mana
        $this->addColumn('{{%user}}', 'unit_id', $this->integer()->null()->after('role'));

        // Membuat index dan relasi (Foreign Key)
        $this->createIndex(
            'idx-user-unit_id',
            '{{%user}}',
            'unit_id'
        );

        $this->addForeignKey(
            'fk-user-unit_id',
            '{{%user}}',
            'unit_id',
            '{{%unit_pendidikan}}',
            'id',
            'SET NULL',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-user-unit_id', '{{%user}}');
        $this->dropIndex('idx-user-unit_id', '{{%user}}');
        $this->dropColumn('{{%user}}', 'unit_id');
        $this->dropColumn('{{%user}}', 'role');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260512_143958_add_unit_id_to_user_table cannot be reverted.\n";

        return false;
    }
    */
}
