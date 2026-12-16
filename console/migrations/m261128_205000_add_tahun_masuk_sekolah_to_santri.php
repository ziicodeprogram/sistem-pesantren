<?php

use yii\db\Migration;

/**
 * Menambahkan kolom `tahun_masuk_sekolah` pada tabel `santri`,
 * `santri_riwayat_pendidikan`, dan `pendaftaran_ppdb` untuk memisahkan
 * data tahun masuk sekolah formal dari tanggal masuk pondok (`santri.tanggal_masuk`).
 */
class m261128_205000_add_tahun_masuk_sekolah_to_santri extends Migration
{
    public function safeUp()
    {
        $db = $this->db;
        $driver = $db->driverName;

        // Resolve unit pesantren/madin ID (default 3)
        $pesantrenUnitId = 3;
        try {
            $found = $db->createCommand(
                "SELECT id FROM {{%unit_pendidikan}} WHERE LOWER(nama_unit) LIKE :m1 OR LOWER(nama_unit) LIKE :m2 OR LOWER(nama_unit) LIKE :m3 OR LOWER(nama_unit) LIKE :m4 ORDER BY id ASC LIMIT 1",
                [':m1' => '%madin%', ':m2' => '%diniyah%', ':m3' => '%pondok%', ':m4' => '%pesantren%']
            )->queryScalar();
            if ($found) {
                $pesantrenUnitId = (int)$found;
            }
        } catch (\Throwable $e) {
            $pesantrenUnitId = 3;
        }

        // 1. santri.tahun_masuk_sekolah
        $santriSchema = $db->getTableSchema('{{%santri}}', true);
        if ($santriSchema !== null && !isset($santriSchema->columns['tahun_masuk_sekolah'])) {
            $this->addColumn('{{%santri}}', 'tahun_masuk_sekolah', $this->smallInteger()->null());
            $this->createIndex('idx_santri_unit_tahun_masuk_sekolah', '{{%santri}}', ['unit_id', 'tahun_masuk_sekolah']);
        }

        // 2. santri_riwayat_pendidikan.tahun_masuk_sekolah
        $riwayatSchema = $db->getTableSchema('{{%santri_riwayat_pendidikan}}', true);
        if ($riwayatSchema !== null && !isset($riwayatSchema->columns['tahun_masuk_sekolah'])) {
            $this->addColumn('{{%santri_riwayat_pendidikan}}', 'tahun_masuk_sekolah', $this->smallInteger()->null());
            $this->createIndex('idx_srp_unit_tahun_masuk_sekolah', '{{%santri_riwayat_pendidikan}}', ['unit_id', 'tahun_masuk_sekolah']);
        }

        // 3. pendaftaran_ppdb.tahun_masuk_sekolah
        $ppdbSchema = $db->getTableSchema('{{%pendaftaran_ppdb}}', true);
        if ($ppdbSchema !== null && !isset($ppdbSchema->columns['tahun_masuk_sekolah'])) {
            $this->addColumn('{{%pendaftaran_ppdb}}', 'tahun_masuk_sekolah', $this->smallInteger()->null());
            $this->createIndex('idx_ppdb_unit_tahun_masuk_sekolah', '{{%pendaftaran_ppdb}}', ['pilihan_unit_id', 'tahun_masuk_sekolah']);
        }

        // 4. Safe Backfill:
        //    - Santri yang terdaftar di unit sekolah formal (unit_id IS NOT NULL AND unit_id != pesantren)
        //      dan sudah memiliki tanggal_masuk, isi tahun_masuk_sekolah awal dari tahun tanggal_masuk.
        if ($driver === 'pgsql') {
            $this->execute("
                UPDATE {{%santri}}
                SET tahun_masuk_sekolah = EXTRACT(YEAR FROM tanggal_masuk)::SMALLINT
                WHERE unit_id IS NOT NULL
                  AND unit_id <> :pesantrenId
                  AND tahun_masuk_sekolah IS NULL
                  AND tanggal_masuk IS NOT NULL
            ", [':pesantrenId' => $pesantrenUnitId]);

            if ($riwayatSchema !== null) {
                $this->execute("
                    UPDATE {{%santri_riwayat_pendidikan}}
                    SET tahun_masuk_sekolah = COALESCE(
                        CASE WHEN tanggal_mulai IS NOT NULL THEN EXTRACT(YEAR FROM tanggal_mulai)::SMALLINT ELSE NULL END,
                        CASE WHEN tahun_ajaran ~ '^[0-9]{4}' THEN SUBSTRING(tahun_ajaran FROM 1 FOR 4)::SMALLINT ELSE NULL END
                    )
                    WHERE unit_id IS NOT NULL
                      AND unit_id <> :pesantrenId
                      AND tahun_masuk_sekolah IS NULL
                ", [':pesantrenId' => $pesantrenUnitId]);
            }

            if ($ppdbSchema !== null) {
                $this->execute("
                    UPDATE {{%pendaftaran_ppdb}}
                    SET tahun_masuk_sekolah = EXTRACT(YEAR FROM tanggal_daftar)::SMALLINT
                    WHERE pilihan_unit_id IS NOT NULL
                      AND pilihan_unit_id > 0
                      AND pilihan_unit_id <> :pesantrenId
                      AND (jenis_pendaftaran IS NULL OR LOWER(TRIM(jenis_pendaftaran)) <> 'hanya mondok')
                      AND tahun_masuk_sekolah IS NULL
                      AND tanggal_daftar IS NOT NULL
                ", [':pesantrenId' => $pesantrenUnitId]);
            }
        } else {
            $this->execute("
                UPDATE {{%santri}}
                SET tahun_masuk_sekolah = YEAR(tanggal_masuk)
                WHERE unit_id IS NOT NULL
                  AND unit_id <> :pesantrenId
                  AND tahun_masuk_sekolah IS NULL
                  AND tanggal_masuk IS NOT NULL
            ", [':pesantrenId' => $pesantrenUnitId]);

            if ($riwayatSchema !== null) {
                $this->execute("
                    UPDATE {{%santri_riwayat_pendidikan}}
                    SET tahun_masuk_sekolah = COALESCE(
                        YEAR(tanggal_mulai),
                        CAST(LEFT(tahun_ajaran, 4) AS UNSIGNED)
                    )
                    WHERE unit_id IS NOT NULL
                      AND unit_id <> :pesantrenId
                      AND tahun_masuk_sekolah IS NULL
                ", [':pesantrenId' => $pesantrenUnitId]);
            }

            if ($ppdbSchema !== null) {
                $this->execute("
                    UPDATE {{%pendaftaran_ppdb}}
                    SET tahun_masuk_sekolah = YEAR(tanggal_daftar)
                    WHERE pilihan_unit_id IS NOT NULL
                      AND pilihan_unit_id > 0
                      AND pilihan_unit_id <> :pesantrenId
                      AND (jenis_pendaftaran IS NULL OR LOWER(TRIM(jenis_pendaftaran)) <> 'hanya mondok')
                      AND tahun_masuk_sekolah IS NULL
                      AND tanggal_daftar IS NOT NULL
                ", [':pesantrenId' => $pesantrenUnitId]);
            }
        }
    }

    public function safeDown()
    {
        $db = $this->db;

        $ppdbSchema = $db->getTableSchema('{{%pendaftaran_ppdb}}', true);
        if ($ppdbSchema !== null && isset($ppdbSchema->columns['tahun_masuk_sekolah'])) {
            $this->dropIndex('idx_ppdb_unit_tahun_masuk_sekolah', '{{%pendaftaran_ppdb}}');
            $this->dropColumn('{{%pendaftaran_ppdb}}', 'tahun_masuk_sekolah');
        }

        $riwayatSchema = $db->getTableSchema('{{%santri_riwayat_pendidikan}}', true);
        if ($riwayatSchema !== null && isset($riwayatSchema->columns['tahun_masuk_sekolah'])) {
            $this->dropIndex('idx_srp_unit_tahun_masuk_sekolah', '{{%santri_riwayat_pendidikan}}');
            $this->dropColumn('{{%santri_riwayat_pendidikan}}', 'tahun_masuk_sekolah');
        }

        $santriSchema = $db->getTableSchema('{{%santri}}', true);
        if ($santriSchema !== null && isset($santriSchema->columns['tahun_masuk_sekolah'])) {
            $this->dropIndex('idx_santri_unit_tahun_masuk_sekolah', '{{%santri}}');
            $this->dropColumn('{{%santri}}', 'tahun_masuk_sekolah');
        }
    }
}
