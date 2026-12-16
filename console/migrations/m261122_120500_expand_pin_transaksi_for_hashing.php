<?php

use yii\db\Migration;

/**
 * Widens santri.pin_transaksi to VARCHAR(255) and removes insecure DEFAULT '123456'
 * so transaction PINs can be stored securely as bcrypt hashes (SEC-36).
 */
class m261122_120500_expand_pin_transaksi_for_hashing extends Migration
{
    public function safeUp()
    {
        $santriTable = $this->db->schema->getTableSchema('{{%santri}}', true);
        if ($santriTable !== null && isset($santriTable->columns['pin_transaksi'])) {
            $this->execute("ALTER TABLE santri ALTER COLUMN pin_transaksi TYPE VARCHAR(255)");
            $this->execute("ALTER TABLE santri ALTER COLUMN pin_transaksi DROP DEFAULT");
        }
    }

    public function safeDown()
    {
        return true;
    }
}
