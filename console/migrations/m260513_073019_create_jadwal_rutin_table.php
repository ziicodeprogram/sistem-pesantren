<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%jadwal_rutin}}`.
 */
class m260513_073019_create_jadwal_rutin_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%jadwal_rutin}}', [
            'id' => $this->primaryKey(),
            'nama_kegiatan' => $this->string(100)->notNull(), // Contoh: Makan Pagi, Ngaji Kitab
            'kategori' => $this->string(50)->notNull(), // Pilihan: Makan, Ngaji, Jamaah
            'komplek_target' => $this->string(10), // Contoh: 1 atau 2 (Boleh dikosongkan jika gabungan)
            'jam_mulai' => $this->time()->notNull(),
            'jam_selesai' => $this->time()->notNull(),
            'status_aktif' => $this->integer()->defaultValue(1), // 1 = aktif, 0 = nonaktif
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('{{%jadwal_rutin}}');
    }
}
