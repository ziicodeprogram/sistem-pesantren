<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%evaluasi_diri}}`.
 */
class m260513_022319_create_evaluasi_diri_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%evaluasi_diri}}', [
            'id' => $this->primaryKey(),
            
            // Relasi Utama
            'guru_id' => $this->integer()->notNull(),
            'tahun_akademik_id' => $this->integer()->notNull(),
            
            // Komponen Evaluasi (Skala 1-100)
            'nilai_pedagogik' => $this->integer()->defaultValue(0),
            'nilai_profesional' => $this->integer()->defaultValue(0),
            'nilai_kepribadian' => $this->integer()->defaultValue(0),
            'nilai_sosial' => $this->integer()->defaultValue(0),
            
            // Hasil Akhir
            'rata_rata' => $this->decimal(5, 2)->defaultValue(0),
            
            // Catatan Evaluasi
            'catatan' => $this->text(),
            
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // 1. Relasi ke Guru
        $this->createIndex(
            'idx-evaluasi_diri-guru_id',
            '{{%evaluasi_diri}}',
            'guru_id'
        );
        $this->addForeignKey(
            'fk-evaluasi_diri-guru_id',
            '{{%evaluasi_diri}}',
            'guru_id',
            '{{%guru}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // 2. Relasi ke Tahun Akademik
        $this->createIndex(
            'idx-evaluasi_diri-tahun_akademik_id',
            '{{%evaluasi_diri}}',
            'tahun_akademik_id'
        );
        $this->addForeignKey(
            'fk-evaluasi_diri-tahun_akademik_id',
            '{{%evaluasi_diri}}',
            'tahun_akademik_id',
            '{{%tahun_akademik}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-evaluasi_diri-tahun_akademik_id', '{{%evaluasi_diri}}');
        $this->dropIndex('idx-evaluasi_diri-tahun_akademik_id', '{{%evaluasi_diri}}');

        $this->dropForeignKey('fk-evaluasi_diri-guru_id', '{{%evaluasi_diri}}');
        $this->dropIndex('idx-evaluasi_diri-guru_id', '{{%evaluasi_diri}}');

        $this->dropTable('{{%evaluasi_diri}}');
    }
}
