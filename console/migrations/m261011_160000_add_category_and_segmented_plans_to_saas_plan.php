<?php

use yii\db\Migration;

/**
 * Migration untuk menambahkan kategori paket langganan (Sekolah, Pesantren, Yayasan)
 * dan men-seed paket-paket modular sesuai segmentasi kebutuhan institusi.
 */
class m261011_160000_add_category_and_segmented_plans_to_saas_plan extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $tableSchema = $this->db->getTableSchema('{{%saas_plan}}', true);

        // 1. Tambah kolom category
        if ($tableSchema && !isset($tableSchema->columns['category'])) {
            $this->addColumn('{{%saas_plan}}', 'category', $this->string(50)->notNull()->defaultValue('yayasan'));
            $this->createIndex('idx-saas_plan-category', '{{%saas_plan}}', 'category');
        }

        // 2. Tambah kolom tagline
        if ($tableSchema && !isset($tableSchema->columns['tagline'])) {
            $this->addColumn('{{%saas_plan}}', 'tagline', $this->string(255));
        }

        // 3. Tambah kolom badge
        if ($tableSchema && !isset($tableSchema->columns['badge'])) {
            $this->addColumn('{{%saas_plan}}', 'badge', $this->string(50));
        }

        // 4. Update data paket yang sudah ada (ID 1, 2, 3) agar tetap kompatibel dengan tenant eksisting
        // ID 1 -> Sekolah Standar
        $this->update('{{%saas_plan}}', [
            'name' => 'Sekolah Standar',
            'slug' => 'sekolah_standar',
            'category' => 'sekolah',
            'tagline' => 'Solusi Lengkap Akademik & Rapor Sekolah / Madrasah',
            'badge' => 'Hemat',
            'description' => 'Dirancang khusus untuk SD/MI, SMP/MTs, SMA/MA non-boarding yang membutuhkan administrasi akademik rapi.',
            'price_monthly' => 299000,
            'price_yearly' => 2990000,
            'max_units' => 1,
            'max_students' => 350,
            'max_users' => 25,
            'storage_limit_mb' => 2048,
            'sort_order' => 10,
            'features' => json_encode([
                'akademik', 'jadwal', 'absensi_dasar', 'absensi_gps', 'rapor', 'tagihan', 'ppdb', 'portal_wali'
            ]),
        ], ['id' => 1]);

        // ID 2 -> Yayasan Terpadu Pro (Digunakan Tenant Al-Azhar)
        $this->update('{{%saas_plan}}', [
            'name' => 'Yayasan Terpadu Pro',
            'slug' => 'professional',
            'category' => 'yayasan',
            'tagline' => 'Terintegrasi Sekolah & Pesantren Multi-Unit',
            'badge' => 'Paling Populer',
            'description' => 'Solusi all-in-one untuk yayasan yang mengelola sekolah formal sekaligus asrama pesantren secara bersamaan.',
            'price_monthly' => 899000,
            'price_yearly' => 8990000,
            'max_units' => 5,
            'max_students' => 1500,
            'max_users' => 100,
            'storage_limit_mb' => 15360,
            'sort_order' => 50,
            'features' => json_encode([
                'akademik', 'jadwal', 'absensi_dasar', 'absensi_gps', 'keuangan', 'tagihan',
                'pembayaran_midtrans', 'ppdb', 'rapor', 'asrama', 'santri_pulang', 'penjengukan_santri',
                'kamtib_takzir', 'santri_udzur', 'absensi_pondok', 'kantin', 'bank_mini', 'penggajian', 'custom_domain'
            ]),
        ], ['id' => 2]);

        // ID 3 -> Yayasan Enterprise (Digunakan Tenant Darul Hikmah)
        $this->update('{{%saas_plan}}', [
            'name' => 'Yayasan Enterprise',
            'slug' => 'enterprise',
            'category' => 'yayasan',
            'tagline' => 'Skala Besar dengan AI Gemini Flash & Custom Domain',
            'badge' => 'Rekomendasi Utama',
            'description' => 'Kapasitas maksimal dengan integrasi penuh AI, seluruh modul sekolah & pesantren, serta server dedicated terisolasi.',
            'price_monthly' => 1500000,
            'price_yearly' => 15000000,
            'max_units' => 99,
            'max_students' => 10000,
            'max_users' => 500,
            'storage_limit_mb' => 51200,
            'sort_order' => 60,
            'features' => json_encode([
                'akademik', 'jadwal', 'absensi_dasar', 'absensi_gps', 'keuangan', 'tagihan',
                'pembayaran_midtrans', 'ppdb', 'rapor', 'asrama', 'santri_pulang', 'penjengukan_santri',
                'kamtib_takzir', 'santri_udzur', 'absensi_pondok', 'kantin', 'bank_mini', 'ujian_cbt',
                'penggajian', 'custom_domain', 'ai_assistant', 'dedicated_support'
            ]),
        ], ['id' => 3]);

        // 5. Tambah paket baru yang belum ada
        $existingSlugs = (new \yii\db\Query())
            ->select('slug')
            ->from('{{%saas_plan}}')
            ->column($this->db);

        $newPlans = [
            [
                'name' => 'Sekolah Pro & CBT',
                'slug' => 'sekolah_pro',
                'category' => 'sekolah',
                'tagline' => 'Untuk Sekolah / Madrasah Menengah dengan Ujian CBT & Payroll',
                'badge' => 'Favorit Sekolah',
                'description' => 'Dilengkapi Computer Based Test (CBT), radar GPS guru, rekap payroll gaji, dan payment gateway SPP online.',
                'price_monthly' => 499000,
                'price_yearly' => 4990000,
                'max_units' => 3,
                'max_students' => 1000,
                'max_users' => 60,
                'storage_limit_mb' => 5120,
                'sort_order' => 20,
                'features' => json_encode([
                    'akademik', 'jadwal', 'absensi_dasar', 'absensi_gps', 'rapor', 'tagihan',
                    'pembayaran_midtrans', 'ppdb', 'ujian_cbt', 'penggajian', 'portal_wali'
                ]),
            ],
            [
                'name' => 'Pesantren Mandiri',
                'slug' => 'pesantren_mandiri',
                'category' => 'pesantren',
                'tagline' => 'Tata Kelola Asrama, Perizinan Santri & Kamtib Terpadu',
                'badge' => 'Pondok Salaf',
                'description' => 'Fokus khusus tata tertib asrama, kamar santri, izin pulang QR code, sambangan wali, dan rekap jamaah.',
                'price_monthly' => 349000,
                'price_yearly' => 3490000,
                'max_units' => 1,
                'max_students' => 350,
                'max_users' => 25,
                'storage_limit_mb' => 3072,
                'sort_order' => 30,
                'features' => json_encode([
                    'asrama', 'santri_pulang', 'penjengukan_santri', 'kamtib_takzir', 'santri_udzur',
                    'absensi_pondok', 'tagihan', 'portal_wali'
                ]),
            ],
            [
                'name' => 'Pesantren Digital & E-Money',
                'slug' => 'pesantren_digital',
                'category' => 'pesantren',
                'tagline' => 'Cashless Kantin, Bank Mini Santri & Pos Kamtib Digital',
                'badge' => 'Paling Lengkap Pesantren',
                'description' => 'Solusi digital pondok modern: e-money kantin santri, tarik tunai bank mini, scanner QR satpam, dan wali santri real-time.',
                'price_monthly' => 599000,
                'price_yearly' => 5990000,
                'max_units' => 3,
                'max_students' => 1000,
                'max_users' => 60,
                'storage_limit_mb' => 8192,
                'sort_order' => 40,
                'features' => json_encode([
                    'asrama', 'santri_pulang', 'penjengukan_santri', 'kamtib_takzir', 'santri_udzur',
                    'absensi_pondok', 'tagihan', 'pembayaran_midtrans', 'kantin', 'bank_mini', 'portal_wali'
                ]),
            ],
        ];

        foreach ($newPlans as $np) {
            if (!in_array($np['slug'], $existingSlugs)) {
                $this->insert('{{%saas_plan}}', array_merge($np, [
                    'is_active' => true,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]));
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%saas_plan}}', ['slug' => ['sekolah_pro', 'pesantren_mandiri', 'pesantren_digital']]);
        $this->dropColumn('{{%saas_plan}}', 'badge');
        $this->dropColumn('{{%saas_plan}}', 'tagline');
        $this->dropColumn('{{%saas_plan}}', 'category');
    }
}
