<?php

namespace common\models;

use Yii;
use yii\helpers\Html;

/**
 * This is the model class for table "penjengukan_santri".
 *
 * @property int $id
 * @property string|null $nomor_kunjungan
 * @property int $santri_id
 * @property string $nama_penjenguk
 * @property string $hubungan
 * @property string|null $no_hp
 * @property int $jumlah_pengunjung
 * @property string $waktu_masuk
 * @property string|null $waktu_keluar
 * @property string|null $keperluan
 * @property string|null $barang_titipan
 * @property string|null $catatan
 * @property string $status
 * @property int|null $petugas_id
 * @property string|null $nama_petugas
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Santri $santri
 * @property User $petugas
 */
class PenjengukanSantri extends \yii\db\ActiveRecord
{
    const STATUS_SEDANG_MENJENGUK = 'sedang_menjenguk';
    const STATUS_SELESAI = 'selesai';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'penjengukan_santri';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['santri_id', 'nama_penjenguk'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['santri_id', 'jumlah_pengunjung', 'petugas_id'], 'integer'],
            [['waktu_masuk', 'waktu_keluar', 'created_at', 'updated_at'], 'safe'],
            [['barang_titipan', 'catatan'], 'string'],
            [['nomor_kunjungan', 'hubungan', 'status'], 'string', 'max' => 50],
            [['nama_penjenguk'], 'string', 'max' => 150],
            [['no_hp'], 'string', 'max' => 30],
            [['keperluan'], 'string', 'max' => 255],
            [['nama_petugas'], 'string', 'max' => 100],
            [['nomor_kunjungan'], 'unique'],
            [['jumlah_pengunjung'], 'default', 'value' => 1],
            [['hubungan'], 'default', 'value' => 'Orang Tua'],
            [['status'], 'default', 'value' => self::STATUS_SEDANG_MENJENGUK],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nomor_kunjungan' => 'Nomor Kunjungan',
            'santri_id' => 'Santri',
            'nama_penjenguk' => 'Nama Penjenguk / Wali',
            'hubungan' => 'Hubungan dg Santri',
            'no_hp' => 'Nomor HP / WhatsApp',
            'jumlah_pengunjung' => 'Jumlah Rombongan',
            'waktu_masuk' => 'Waktu Masuk (Check-In)',
            'waktu_keluar' => 'Waktu Pulang (Check-Out)',
            'keperluan' => 'Keperluan / Agenda',
            'barang_titipan' => 'Barang Titipan / Oleh-oleh',
            'catatan' => 'Catatan Tambahan',
            'status' => 'Status Kunjungan',
            'petugas_id' => 'Petugas Keamanan',
            'nama_petugas' => 'Nama Petugas',
            'created_at' => 'Waktu Dibuat',
            'updated_at' => 'Waktu Diperbarui',
        ];
    }

    /**
     * Relasi ke Santri
     */
    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    /**
     * Relasi ke Petugas User
     */
    public function getPetugas()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_id']);
    }

    /**
     * Generate Nomor Kunjungan Unik
     */
    public static function generateNomorKunjungan()
    {
        $prefix = 'JNG-' . date('Ymd') . '-';
        $lastRecord = self::find()
            ->where(['like', 'nomor_kunjungan', $prefix])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if ($lastRecord && preg_match('/-(\d+)$/', $lastRecord->nomor_kunjungan, $matches)) {
            $nextNum = str_pad((int)$matches[1] + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '0001';
        }

        return $prefix . $nextNum;
    }

    /**
     * Badge Status
     */
    public function getStatusBadge()
    {
        if ($this->status === self::STATUS_SEDANG_MENJENGUK) {
            return '<span class="badge badge-success px-2 py-1"><i class="fas fa-walking mr-1"></i> Sedang Menjenguk</span>';
        } elseif ($this->status === self::STATUS_SELESAI) {
            return '<span class="badge badge-secondary px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Selesai (Pulang)</span>';
        }
        return '<span class="badge badge-light px-2 py-1">' . Html::encode($this->status) . '</span>';
    }

    /**
     * Hitung durasi kunjungan
     */
    public function getDurasiKunjungan()
    {
        if (empty($this->waktu_masuk)) {
            return '-';
        }

        $masuk = strtotime($this->waktu_masuk);
        $keluar = !empty($this->waktu_keluar) ? strtotime($this->waktu_keluar) : time();
        $selisih = max(0, $keluar - $masuk);

        $jam = floor($selisih / 3600);
        $menit = floor(($selisih % 3600) / 60);

        if ($jam > 0) {
            return "{$jam} jam {$menit} menit";
        }
        return "{$menit} menit";
    }

    /**
     * Format waktu masuk
     */
    public function getWaktuMasukFormatted()
    {
        return !empty($this->waktu_masuk) ? date('d M Y, H:i', strtotime($this->waktu_masuk)) . ' WIB' : '-';
    }

    /**
     * Format waktu keluar
     */
    public function getWaktuKeluarFormatted()
    {
        return !empty($this->waktu_keluar) ? date('d M Y, H:i', strtotime($this->waktu_keluar)) . ' WIB' : '<span class="text-warning font-italic">Belum Checkout</span>';
    }

    /**
     * Cek apakah santri sedang dalam kunjungan aktif
     */
    public static function getKunjunganAktifBySantri($santriId)
    {
        return self::find()
            ->where(['santri_id' => $santriId, 'status' => self::STATUS_SEDANG_MENJENGUK])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }
}
