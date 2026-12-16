<?php

use yii\db\Migration;

class m260512_132700_create_santri_table extends Migration

{
    public function safeUp()
    {
        $this->createTable('{{%santri}}', [
            'id' => $this->primaryKey(),
            'unit_id' => $this->integer()->notNull(), // Relasi ke unit_pendidikan
            'nis' => $this->string(20)->notNull()->unique(),
            'nisn' => $this->string(20)->unique(),
            'nama_lengkap' => $this->string(100)->notNull(),
            'jenis_kelamin' => $this->string(1)->notNull(), // L atau P
            'tempat_lahir' => $this->string(50)->notNull(),
            'tanggal_lahir' => $this->date()->notNull(),
            'alamat_lengkap' => $this->text(),
            'nama_ayah' => $this->string(100),
            'nama_ibu' => $this->string(100),
            'no_telepon_wali' => $this->string(15),
            'status_aktif' => $this->integer(1)->defaultValue(1), // 1 = Aktif, 0 = Lulus/Pindah
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Membuat index dan relasi (Foreign Key) untuk unit_id
        $this->createIndex(
            'idx-santri-unit_id',
            '{{%santri}}',
            'unit_id'
        );

        $this->addForeignKey(
            'fk-santri-unit_id',
            '{{%santri}}',
            'unit_id',
            '{{%unit_pendidikan}}',
            'id',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-santri-unit_id', '{{%santri}}');
        $this->dropIndex('idx-santri-unit_id', '{{%santri}}');
        $this->dropTable('{{%santri}}');
    }
}