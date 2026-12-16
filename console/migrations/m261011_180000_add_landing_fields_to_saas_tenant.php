<?php

use yii\db\Migration;

/**
 * Class m261011_180000_add_landing_fields_to_saas_tenant
 */
class m261011_180000_add_landing_fields_to_saas_tenant extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $tableSchema = $this->db->getTableSchema('{{%saas_tenant}}');
        if ($tableSchema) {
            if (!isset($tableSchema->columns['landing_template'])) {
                $this->addColumn('{{%saas_tenant}}', 'landing_template', $this->string(50)->defaultValue('pesantren'));
            }
            if (!isset($tableSchema->columns['landing_config'])) {
                $this->addColumn('{{%saas_tenant}}', 'landing_config', $this->text());
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $tableSchema = $this->db->getTableSchema('{{%saas_tenant}}');
        if ($tableSchema) {
            if (isset($tableSchema->columns['landing_template'])) {
                $this->dropColumn('{{%saas_tenant}}', 'landing_template');
            }
            if (isset($tableSchema->columns['landing_config'])) {
                $this->dropColumn('{{%saas_tenant}}', 'landing_config');
            }
        }
    }
}
