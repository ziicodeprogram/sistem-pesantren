<?php

use yii\db\Migration;

/**
 * Membuat tabel `ai_audit_log` dan `ai_approval_request` untuk mendukung
 * SIAKAD AI Assistant berbasis role, function calling, approval perubahan data,
 * dan audit trail keamanan.
 */
class m261123_160000_create_ai_audit_and_approval_tables extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('{{%ai_audit_log}}', true) === null) {
            $this->createTable('{{%ai_audit_log}}', [
                'id'               => $this->primaryKey(),
                'user_id'          => $this->integer()->notNull(),
                'username'         => $this->string(100)->notNull(),
                'role'             => $this->string(50)->notNull(),
                'tenant_code'      => $this->string(64)->notNull()->defaultValue('default'),
                'unit_id'          => $this->integer()->null(),
                'event_type'       => $this->string(40)->notNull(),
                'tool_name'        => $this->string(80)->null(),
                'target_resource'  => $this->string(120)->null(),
                'request_summary'  => $this->text()->null(),
                'before_data'      => $this->text()->null(),
                'after_data'       => $this->text()->null(),
                'approval_status'  => $this->string(30)->null(),
                'execution_status' => $this->string(30)->notNull()->defaultValue('ok'),
                'failure_reason'   => $this->text()->null(),
                'ip_address'       => $this->string(50)->null(),
                'user_agent'       => $this->string(255)->null(),
                'created_at'       => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_ai_audit_user', '{{%ai_audit_log}}', ['user_id', 'created_at']);
            $this->createIndex('idx_ai_audit_tenant', '{{%ai_audit_log}}', ['tenant_code', 'created_at']);
            $this->createIndex('idx_ai_audit_event', '{{%ai_audit_log}}', ['event_type', 'tool_name']);
        }

        if ($this->db->getTableSchema('{{%ai_approval_request}}', true) === null) {
            $this->createTable('{{%ai_approval_request}}', [
                'id'                  => $this->primaryKey(),
                'token'               => $this->string(64)->notNull()->unique(),
                'payload_hash'        => $this->string(64)->notNull(),
                'user_id'             => $this->integer()->notNull(),
                'username'            => $this->string(100)->notNull(),
                'role'                => $this->string(50)->notNull(),
                'tenant_code'         => $this->string(64)->notNull()->defaultValue('default'),
                'unit_id'             => $this->integer()->null(),
                'tool_name'           => $this->string(80)->notNull(),
                'target_table'        => $this->string(64)->notNull(),
                'target_id'           => $this->integer()->null(),
                'summary_title'       => $this->string(200)->notNull(),
                'summary_description' => $this->text()->null(),
                'before_data'         => $this->text()->null(),
                'after_data'          => $this->text()->notNull(),
                'action_payload'      => $this->text()->notNull(),
                'status'              => $this->string(24)->notNull()->defaultValue('pending'),
                'approved_by'         => $this->integer()->null(),
                'approved_at'         => $this->integer()->null(),
                'executed_at'         => $this->integer()->null(),
                'execution_result'    => $this->text()->null(),
                'failure_reason'      => $this->text()->null(),
                'expires_at'          => $this->integer()->notNull(),
                'created_at'          => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_ai_approval_user_status', '{{%ai_approval_request}}', ['user_id', 'status']);
            $this->createIndex('idx_ai_approval_tenant', '{{%ai_approval_request}}', ['tenant_code', 'status']);
            $this->createIndex('idx_ai_approval_expires', '{{%ai_approval_request}}', ['expires_at']);
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('{{%ai_approval_request}}', true) !== null) {
            $this->dropTable('{{%ai_approval_request}}');
        }
        if ($this->db->getTableSchema('{{%ai_audit_log}}', true) !== null) {
            $this->dropTable('{{%ai_audit_log}}');
        }
    }
}
