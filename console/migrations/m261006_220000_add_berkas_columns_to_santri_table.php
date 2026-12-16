<?php

use yii\db\Migration;

/**
 * Handles adding berkas columns to table `{{%santri}}`.
 */
class m261006_220000_add_berkas_columns_to_santri_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $table = $this->db->getTableSchema('{{%santri}}', true);
        if ($table !== null) {
            $cols = [
                'berkas_kk' => $this->string(255)->defaultValue(null),
                'berkas_akta' => $this->string(255)->defaultValue(null),
                'berkas_skl' => $this->string(255)->defaultValue(null),
                'berkas_prestasi' => $this->string(255)->defaultValue(null),
                'berkas_rapor' => $this->string(255)->defaultValue(null),
            ];
            foreach ($cols as $colName => $colType) {
                if (!isset($table->columns[$colName])) {
                    $this->addColumn('{{%santri}}', $colName, $colType);
                }
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $cols = ['berkas_kk', 'berkas_akta', 'berkas_skl', 'berkas_prestasi', 'berkas_rapor'];
        foreach ($cols as $colName) {
            try {
                $this->dropColumn('{{%santri}}', $colName);
            } catch (\Throwable $e) {}
        }
    }
}
