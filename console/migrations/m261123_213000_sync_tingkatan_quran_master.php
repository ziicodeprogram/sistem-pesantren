<?php

use yii\db\Migration;

/**
 * Menyelaraskan master data tabel tingkatan_quran dengan opsi resmi di Form Data Santri
 * (Alquran, Jet Tempur, Persiapan, Tahfidz (1 - 10), Tahfidz (10 - 20), Tahfidz (20 - 30))
 * serta menormalisasi nilai lama santri.tingkatan_quran ('Quran' -> 'Alquran').
 */
class m261123_213000_sync_tingkatan_quran_master extends Migration
{
    public function safeUp()
    {
        $officialLevels = [
            [
                'nama_tingkatan' => 'Alquran',
                'urutan' => 1,
                'kategori' => "Al-Qur'an",
                'warna_badge' => 'primary',
                'deskripsi' => "Program mengaji mushaf Al-Qur'an binnadhar secara tartil dan lancar.",
                'status_aktif' => 1,
            ],
            [
                'nama_tingkatan' => 'Jet Tempur',
                'urutan' => 2,
                'kategori' => 'Jet Tempur & Persiapan',
                'warna_badge' => 'info',
                'deskripsi' => "Program intensif percepatan pemantapan bacaan Al-Qur'an.",
                'status_aktif' => 1,
            ],
            [
                'nama_tingkatan' => 'Persiapan',
                'urutan' => 3,
                'kategori' => 'Jet Tempur & Persiapan',
                'warna_badge' => 'warning',
                'deskripsi' => 'Program persiapan dan pembekalan dasar sebelum masuk jenjang Tahfidz.',
                'status_aktif' => 1,
            ],
            [
                'nama_tingkatan' => 'Tahfidz (1 - 10)',
                'urutan' => 4,
                'kategori' => 'Tahfidz',
                'warna_badge' => 'success',
                'deskripsi' => "Program hafalan Al-Qur'an jenjang 1 sampai 10 Juz.",
                'status_aktif' => 1,
            ],
            [
                'nama_tingkatan' => 'Tahfidz (10 - 20)',
                'urutan' => 5,
                'kategori' => 'Tahfidz',
                'warna_badge' => 'success',
                'deskripsi' => "Program hafalan Al-Qur'an jenjang 10 sampai 20 Juz.",
                'status_aktif' => 1,
            ],
            [
                'nama_tingkatan' => 'Tahfidz (20 - 30)',
                'urutan' => 6,
                'kategori' => 'Tahfidz',
                'warna_badge' => 'success',
                'deskripsi' => "Program hafalan Al-Qur'an jenjang 20 sampai 30 Juz.",
                'status_aktif' => 1,
            ],
        ];

        // 1. Normalisasi nilai lama santri.tingkatan_quran ('Quran' / 'Al-Quran' / 'Al-Qur\'an' -> 'Alquran')
        $this->db->createCommand()->update(
            '{{%santri}}',
            ['tingkatan_quran' => 'Alquran'],
            ['in', new \yii\db\Expression('LOWER(TRIM(tingkatan_quran))'), ['quran', 'al-quran', "al-qur'an", 'alquran']]
        )->execute();

        // 2. Kumpulkan nama tingkatan resmi dan yang sedang dipakai oleh santri
        $officialNames = array_column($officialLevels, 'nama_tingkatan');
        $usedBySantri = (new \yii\db\Query())
            ->select('tingkatan_quran')
            ->distinct()
            ->from('{{%santri}}')
            ->where(['not', ['tingkatan_quran' => null]])
            ->andWhere(['<>', 'tingkatan_quran', ''])
            ->column();
        $keepNames = array_values(array_unique(array_merge($officialNames, $usedBySantri)));

        // 3. Hapus baris seed lama yang tidak termasuk resmi dan tidak dipakai santri mana pun
        $this->delete('{{%tingkatan_quran}}', ['not in', 'nama_tingkatan', $keepNames]);

        // 4. Upsert 6 tingkatan resmi
        $now = date('Y-m-d H:i:s');
        foreach ($officialLevels as $lvl) {
            $exists = (new \yii\db\Query())
                ->from('{{%tingkatan_quran}}')
                ->where(['nama_tingkatan' => $lvl['nama_tingkatan']])
                ->one();

            if ($exists) {
                $this->update('{{%tingkatan_quran}}', [
                    'urutan' => $lvl['urutan'],
                    'kategori' => $lvl['kategori'],
                    'warna_badge' => $lvl['warna_badge'],
                    'deskripsi' => $lvl['deskripsi'],
                    'status_aktif' => $lvl['status_aktif'],
                    'updated_at' => $now,
                ], ['id' => $exists['id']]);
            } else {
                $this->insert('{{%tingkatan_quran}}', array_merge($lvl, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function safeDown()
    {
        echo "m261123_213000_sync_tingkatan_quran_master is a data sync migration; skipping destructive down.\n";
        return true;
    }
}
