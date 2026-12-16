<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%agenda}}`.
 */
class m261007_000000_add_unit_id_to_agenda_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // 1. Tambah kolom unit_id ke tabel agenda jika belum ada
        $table = $this->db->getTableSchema('{{%agenda}}');
        if ($table && !isset($table->columns['unit_id'])) {
            $this->addColumn('{{%agenda}}', 'unit_id', $this->integer()->defaultValue(null));
            $this->createIndex('idx_agenda_unit_id', '{{%agenda}}', 'unit_id');
        }

        // 2. Backfill otomatis data lama berdasarkan nama kegiatan
        try {
            $this->execute("
                UPDATE agenda SET unit_id = 1 WHERE unit_id IS NULL AND (nama_kegiatan ILIKE '%Mts%' OR nama_kegiatan ILIKE '%Yaspi%');
                UPDATE agenda SET unit_id = 2 WHERE unit_id IS NULL AND (nama_kegiatan ILIKE '%MA %' OR nama_kegiatan ILIKE '%Aliyah%' OR nama_kegiatan ILIKE '%Darul Hikmah%');
                UPDATE agenda SET unit_id = 3 WHERE unit_id IS NULL AND (nama_kegiatan ILIKE '%Madin%' OR nama_kegiatan ILIKE '%Diniyah%');
                UPDATE agenda SET unit_id = 4 WHERE unit_id IS NULL AND (nama_kegiatan ILIKE '%Paud%');
                UPDATE agenda SET unit_id = 5 WHERE unit_id IS NULL AND (nama_kegiatan ILIKE '%MI %' OR nama_kegiatan ILIKE '%Ibtidaiyah%');
                UPDATE agenda SET unit_id = 6 WHERE unit_id IS NULL AND (nama_kegiatan ILIKE '%Kuliah%');
            ");
        } catch (\Exception $e) {
            // Ignore if execution not supported in some driver
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $table = $this->db->getTableSchema('{{%agenda}}');
        if ($table && isset($table->columns['unit_id'])) {
            $this->dropIndex('idx_agenda_unit_id', '{{%agenda}}');
            $this->dropColumn('{{%agenda}}', 'unit_id');
        }
    }
}
