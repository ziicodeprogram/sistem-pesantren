<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%pelanggaran_santri}}`.
 */
class m261004_100000_create_pelanggaran_santri_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        if ($this->db->getTableSchema('{{%pelanggaran_santri}}', true) === null) {
            $this->createTable('{{%pelanggaran_santri}}', [
                'id' => $this->primaryKey(),
                'nomor_pelanggaran' => $this->string(50)->unique(),
                'santri_id' => $this->integer()->notNull(),
                'tanggal_pelanggaran' => $this->date()->notNull(),
                'waktu_pelanggaran' => $this->string(10),
                'kategori_pelanggaran' => $this->string(100)->notNull(),
                'tingkat_pelanggaran' => $this->string(30)->notNull()->defaultValue('Ringan'),
                'poin' => $this->integer()->notNull()->defaultValue(5),
                'judul_pelanggaran' => $this->string(255)->notNull(),
                'keterangan' => $this->text(),
                'tindakan_hukuman' => $this->text(),
                'status_penyelesaian' => $this->string(50)->notNull()->defaultValue('Dalam Proses'),
                'komplek' => $this->string(100),
                'kamar' => $this->string(100),
                'petugas_id' => $this->integer(),
                'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
                'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            ]);

            $this->addForeignKey('fk-pelanggaran_santri-santri_id', '{{%pelanggaran_santri}}', 'santri_id', '{{%santri}}', 'id', 'CASCADE');
            $this->addForeignKey('fk-pelanggaran_santri-petugas_id', '{{%pelanggaran_santri}}', 'petugas_id', '{{%user}}', 'id', 'SET NULL');
            $this->createIndex('idx-pelanggaran_santri-tanggal', '{{%pelanggaran_santri}}', 'tanggal_pelanggaran');
            $this->createIndex('idx-pelanggaran_santri-status', '{{%pelanggaran_santri}}', 'status_penyelesaian');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%pelanggaran_santri}}');
    }
}
