<?php

use yii\db\Migration;

/**
 * Mengenkripsi (hash bcrypt) seluruh nilai plaintext pada santri.pin_transaksi
 * agar tidak ada PIN transaksi tersimpan dalam teks biasa di database (MED-02).
 */
class m261125_171000_hash_plaintext_santri_pins extends Migration
{
    public function safeUp()
    {
        $rows = (new \yii\db\Query())
            ->select(['id', 'pin_transaksi'])
            ->from('{{%santri}}')
            ->where(['not', ['pin_transaksi' => null]])
            ->andWhere(['<>', 'pin_transaksi', ''])
            ->all();

        $hashedCount = 0;
        foreach ($rows as $row) {
            $pin = (string)$row['pin_transaksi'];
            if (strpos($pin, '$2y$') === 0 || strpos($pin, '$2a$') === 0 || strpos($pin, '$2b$') === 0) {
                continue;
            }
            $hash = Yii::$app->security->generatePasswordHash($pin);
            $this->update('{{%santri}}', ['pin_transaksi' => $hash], ['id' => (int)$row['id']]);
            $hashedCount++;
        }

        echo "    > Hashed {$hashedCount} plaintext santri PIN(s) to bcrypt.\n";
    }

    public function safeDown()
    {
        echo "m261125_171000_hash_plaintext_santri_pins cannot reverse bcrypt hashes.\n";
        return true;
    }
}
