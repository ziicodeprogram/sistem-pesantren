<?php

namespace common\models\saas;

use Yii;
use yii\db\ActiveRecord;

/**
 * Model SaasPlan
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $category
 * @property string $tagline
 * @property string $badge
 * @property string $description
 * @property float $price_monthly
 * @property float $price_yearly
 * @property int $max_units
 * @property int $max_students
 * @property int $max_users
 * @property int $storage_limit_mb
 * @property string $features
 * @property bool $is_active
 * @property int $sort_order
 * @property string $created_at
 * @property string $updated_at
 */
class SaasPlan extends SaasBaseModel
{
    const CATEGORY_SEKOLAH = 'sekolah';
    const CATEGORY_PESANTREN = 'pesantren';
    const CATEGORY_YAYASAN = 'yayasan';

    public static function tableName()
    {
        return '{{%saas_plan}}';
    }

    public function rules()
    {
        return [
            [['name', 'slug'], 'required'],
            [['description', 'features'], 'string'],
            [['category', 'tagline', 'badge'], 'string', 'max' => 255],
            [['category'], 'default', 'value' => self::CATEGORY_YAYASAN],
            [['category'], 'in', 'range' => [self::CATEGORY_SEKOLAH, self::CATEGORY_PESANTREN, self::CATEGORY_YAYASAN]],
            [['price_monthly', 'price_yearly'], 'number'],
            [['max_units', 'max_students', 'max_users', 'storage_limit_mb', 'sort_order'], 'integer'],
            [['is_active'], 'boolean'],
            [['name'], 'string', 'max' => 100],
            [['slug'], 'string', 'max' => 50],
            [['slug'], 'unique'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Nama Paket',
            'slug' => 'Slug Paket',
            'category' => 'Kategori Layanan',
            'tagline' => 'Tagline / Sorotan',
            'badge' => 'Badge Promosi',
            'description' => 'Deskripsi',
            'price_monthly' => 'Harga Bulanan (Rp)',
            'price_yearly' => 'Harga Tahunan (Rp)',
            'max_units' => 'Batas Unit Pendidikan',
            'max_students' => 'Batas Santri/Siswa',
            'max_users' => 'Batas Pengguna',
            'storage_limit_mb' => 'Kapasitas Penyimpanan (MB)',
            'features' => 'Fitur-Fitur',
            'is_active' => 'Status Aktif',
            'sort_order' => 'Urutan Tampil',
        ];
    }

    /**
     * Daftar pilihan kategori paket
     *
     * @return array
     */
    public static function getCategoryList()
    {
        return [
            self::CATEGORY_YAYASAN => 'Yayasan Terpadu (Sekolah + Pesantren)',
            self::CATEGORY_SEKOLAH => 'Khusus Sekolah Saja (SIAKAD Sekolah / Madrasah)',
            self::CATEGORY_PESANTREN => 'Khusus Pesantren Saja (SIM Asrama & Kamtib)',
        ];
    }

    /**
     * Mengembalikan label kategori saat ini
     *
     * @return string
     */
    public function getCategoryLabel()
    {
        $list = self::getCategoryList();
        return $list[$this->category] ?? 'Yayasan Terpadu';
    }

    /**
     * Mengembalikan ikon FontAwesome untuk kategori ini
     *
     * @return string
     */
    public function getCategoryIcon()
    {
        switch ($this->category) {
            case self::CATEGORY_SEKOLAH:
                return 'fas fa-graduation-cap';
            case self::CATEGORY_PESANTREN:
                return 'fas fa-mosque';
            case self::CATEGORY_YAYASAN:
            default:
                return 'fas fa-building-columns';
        }
    }

    /**
     * Badge visual HTML untuk kategori
     *
     * @return string
     */
    public function getCategoryBadgeHtml()
    {
        switch ($this->category) {
            case self::CATEGORY_SEKOLAH:
                return '<span class="badge bg-primary text-white"><i class="fas fa-graduation-cap me-1"></i> Sekolah Saja</span>';
            case self::CATEGORY_PESANTREN:
                return '<span class="badge bg-success text-white"><i class="fas fa-mosque me-1"></i> Pesantren Saja</span>';
            case self::CATEGORY_YAYASAN:
            default:
                return '<span class="badge bg-warning text-dark"><i class="fas fa-building-columns me-1"></i> Yayasan Terpadu</span>';
        }
    }

    public function isSekolah()
    {
        return $this->category === self::CATEGORY_SEKOLAH;
    }

    public function isPesantren()
    {
        return $this->category === self::CATEGORY_PESANTREN;
    }

    public function isYayasan()
    {
        return $this->category === self::CATEGORY_YAYASAN;
    }

    /**
     * Decode features to PHP array
     *
     * @return array
     */
    public function getFeaturesList()
    {
        if (empty($this->features)) {
            return [];
        }
        $decoded = json_decode($this->features, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Check if plan has a specific feature
     *
     * @param string $feature
     * @return bool
     */
    public function hasFeature($feature)
    {
        return in_array($feature, $this->getFeaturesList(), true);
    }

    /**
     * Daftar seluruh modul Cendekia SaaS dikelompokkan berdasarkan kategori
     *
     * @return array
     */
    public static function getAllModulesGrouped()
    {
        return [
            'Modul Sekolah & Akademik Formal' => [
                'akademik' => 'Akademik Kesiswaan & Guru',
                'jadwal' => 'Jadwal Pelajaran & KBM',
                'absensi_gps' => 'Presensi GPS Radar Geolocation',
                'rapor' => 'Manajemen Rapor (K13 & Kurikulum Merdeka)',
                'ujian_cbt' => 'Bank Soal & Ujian CBT',
                'penggajian' => 'Slip Gaji & Payroll Staf/Guru',
            ],
            'Modul Pesantren, Asrama & Kamtib' => [
                'asrama' => 'Manajemen Kamar & Komplek Asrama',
                'santri_pulang' => 'Perizinan Santri Pulang (QR Code)',
                'penjengukan_santri' => 'Buku Tamu Sambangan & Scanner Wali',
                'kamtib_takzir' => 'Pelanggaran & Takzir Kedisiplinan',
                'santri_udzur' => 'Izin Haid Putri & Catat Sakit Asrama',
                'absensi_pondok' => 'Presensi Makan, Jamaah & Liburan Santri',
                'kantin' => 'E-Money Kantin & POS Cashless',
                'bank_mini' => 'Bank Mini Santri (Tarik Tunai Terkontrol)',
                'dapur' => 'Pengelolaan Dapur & Jatah Makan Santri',
            ],
            'Modul Yayasan & Infrastruktur Cloud' => [
                'keuangan' => 'Laporan Kas Konsolidasi Yayasan',
                'tagihan' => 'Tagihan SPP / Syahriah & Biaya Masuk',
                'pembayaran_midtrans' => 'Payment Gateway Online (Midtrans)',
                'ppdb' => 'PPDB Online Siswa/Santri Baru',
                'portal_wali' => 'Portal Wali Santri / Murid',
                'custom_domain' => 'Dukungan Custom Domain (.sch.id / .ponpes.id)',
                'ai_assistant' => 'Asisten Cerdas AI Gemini Flash',
                'dedicated_support' => 'Prioritas Dukungan Teknis 24/7 & Backup',
            ],
        ];
    }
}
