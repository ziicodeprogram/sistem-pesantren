<?php

namespace common\models;

use Yii;
use yii\helpers\Html;

/**
 * This is the model class for table "pelanggaran_santri".
 *
 * @property int $id
 * @property string|null $nomor_pelanggaran
 * @property int $santri_id
 * @property string $tanggal_pelanggaran
 * @property string|null $waktu_pelanggaran
 * @property string $kategori_pelanggaran
 * @property string $tingkat_pelanggaran
 * @property int $poin
 * @property string $judul_pelanggaran
 * @property string|null $keterangan
 * @property string|null $tindakan_hukuman
 * @property string $status_penyelesaian
 * @property string|null $komplek
 * @property string|null $kamar
 * @property int|null $petugas_id
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Santri $santri
 * @property User $petugas
 */
class PelanggaranSantri extends \yii\db\ActiveRecord
{
    const TINGKAT_RINGAN = 'Ringan';
    const TINGKAT_SEDANG = 'Sedang';
    const TINGKAT_BERAT  = 'Berat';

    const STATUS_DALAM_PROSES = 'Dalam Proses';
    const STATUS_SELESAI = 'Selesai / Dijalani';
    const STATUS_DIPANGGIL_PENGASUH = 'Dipanggil Pengasuh';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'pelanggaran_santri';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['santri_id', 'tanggal_pelanggaran', 'kategori_pelanggaran', 'judul_pelanggaran'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['santri_id', 'petugas_id'], 'integer'],
            [['poin'], 'integer', 'min' => 1, 'max' => 100, 'tooSmall' => 'Bobot poin minimal 1.', 'tooBig' => 'Bobot poin maksimal 100.'],
            [['tanggal_pelanggaran'], 'date', 'format' => 'php:Y-m-d'],
            [['created_at', 'updated_at'], 'safe'],
            [['keterangan', 'tindakan_hukuman'], 'string'],
            [['nomor_pelanggaran', 'tingkat_pelanggaran', 'status_penyelesaian'], 'string', 'max' => 50],
            [['tingkat_pelanggaran'], 'default', 'value' => self::TINGKAT_RINGAN],
            [['tingkat_pelanggaran'], 'in', 'range' => [self::TINGKAT_RINGAN, self::TINGKAT_SEDANG, self::TINGKAT_BERAT], 'message' => 'Tingkat pelanggaran tidak valid.'],
            [['status_penyelesaian'], 'default', 'value' => self::STATUS_DALAM_PROSES],
            [['status_penyelesaian'], 'in', 'range' => [self::STATUS_DALAM_PROSES, self::STATUS_SELESAI, self::STATUS_DIPANGGIL_PENGASUH], 'message' => 'Status penyelesaian tidak valid.'],
            [['waktu_pelanggaran'], 'string', 'max' => 10],
            [['kategori_pelanggaran', 'komplek', 'kamar'], 'string', 'max' => 100],
            [['judul_pelanggaran'], 'string', 'max' => 255],
            [['nomor_pelanggaran'], 'unique'],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
        ];
    }

    /**
     * Hitung total akumulasi poin pelanggaran santri (opsional mengecualikan ID tertentu saat update).
     */
    public static function getTotalPoinSantri(int $santriId, ?int $excludeId = null): int
    {
        $q = self::find()->where(['santri_id' => $santriId]);
        if ($excludeId !== null && $excludeId > 0) {
            $q->andWhere(['!=', 'id', $excludeId]);
        }
        return (int)($q->sum('poin') ?: 0);
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nomor_pelanggaran' => 'No. Register Pelanggaran',
            'santri_id' => 'Santri',
            'tanggal_pelanggaran' => 'Tanggal Kejadian',
            'waktu_pelanggaran' => 'Waktu / Jam',
            'kategori_pelanggaran' => 'Kategori Pelanggaran',
            'tingkat_pelanggaran' => 'Tingkat Pelanggaran',
            'poin' => 'Bobot Poin Pelanggaran',
            'judul_pelanggaran' => 'Bentuk / Judul Pelanggaran',
            'keterangan' => 'Kronologi / Catatan Kejadian',
            'tindakan_hukuman' => 'Sanksi / Takzir yang Diberikan',
            'status_penyelesaian' => 'Status Penyelesaian',
            'komplek' => 'Komplek Asrama',
            'kamar' => 'Kamar',
            'petugas_id' => 'Petugas Keamanan (Pencatat)',
            'created_at' => 'Waktu Input',
            'updated_at' => 'Waktu Update',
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
     * Relasi ke Petugas Pencatat
     */
    public function getPetugas()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_id']);
    }

    /**
     * Auto generate nomor & snapshot
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        // Snapshot data komplek & kamar jika belum ada
        if ($this->santri_id && $this->santri) {
            if (empty($this->komplek)) {
                $this->komplek = $this->santri->komplek ?: 'Komplek Utama';
            }
            if (empty($this->kamar)) {
                $this->kamar = $this->santri->kamar ?: '-';
            }
        }

        // Generate Nomor Register Otomatis
        if (empty($this->nomor_pelanggaran)) {
            $prefix = 'PLG-' . date('Ymd');
            $lastNo = self::find()
                ->select('nomor_pelanggaran')
                ->where(['like', 'nomor_pelanggaran', $prefix . '-%', false])
                ->orderBy(['id' => SORT_DESC])
                ->scalar();
            $nextSeq = 1;
            if ($lastNo && preg_match('/-(\d+)$/', (string)$lastNo, $m)) {
                $nextSeq = (int)$m[1] + 1;
            }
            while (self::find()->where(['nomor_pelanggaran' => $prefix . '-' . sprintf('%03d', $nextSeq)])->exists()) {
                $nextSeq++;
            }
            $this->nomor_pelanggaran = $prefix . '-' . sprintf('%03d', $nextSeq);
        }

        // Waktu default jika kosong
        if (empty($this->waktu_pelanggaran)) {
            $this->waktu_pelanggaran = date('H:i');
        }

        // Poin default jika belum diatur
        if (empty($this->poin) || $this->poin <= 0) {
            if ($this->tingkat_pelanggaran === self::TINGKAT_BERAT) {
                $this->poin = 50;
            } elseif ($this->tingkat_pelanggaran === self::TINGKAT_SEDANG) {
                $this->poin = 15;
            } else {
                $this->poin = 5;
            }
        }

        // Hitung akumulasi poin pelanggaran santri & auto-eskalasi ke Pengasuh jika total >= 50 poin
        if ($this->santri_id && $this->status_penyelesaian !== self::STATUS_SELESAI) {
            $poinSebelumnya = self::getTotalPoinSantri((int)$this->santri_id, $insert ? null : (int)$this->id);
            if (($poinSebelumnya + (int)$this->poin) >= 50) {
                $this->status_penyelesaian = self::STATUS_DIPANGGIL_PENGASUH;
            }
        }

        // Catat user login sebagai petugas
        if ($insert && empty($this->petugas_id) && Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            $this->petugas_id = Yii::$app->user->id;
        }

        if ($insert) {
            $this->created_at = date('Y-m-d H:i:s');
        }
        $this->updated_at = date('Y-m-d H:i:s');

        return true;
    }

    /**
     * Pilihan Kategori Standar Pelanggaran Pondok
     */
    public static function getKategoriList()
    {
        return [
            'Ibadah & Sholat Jamaah' => 'Ibadah & Sholat Jamaah (Terlambat/Masbuq/Bolos)',
            'Pengajian & Madrasah' => 'Pengajian Kitab & Madrasah Diniyah (Ngaji)',
            'Kedisiplinan & Waktu' => 'Kedisiplinan Waktu (Bangun Tidur, Jam Malam, dll.)',
            'Perizinan & Keluar Pondok' => 'Perizinan Keluar (Bolos/Keluar Tanpa Izin/Telat Kembali)',
            'Ketertiban & Kerapian' => 'Ketertiban Asrama & Pakaian (Kamar, Rambut, Lemari)',
            'Etika & Akhlak' => 'Etika, Perilaku & Hubungan Sesama Santri',
            'Pelanggaran Berat' => 'Pelanggaran Berat (Merokok, Gadget Ilegal, Asusila, Kabur)',
        ];
    }

    /**
     * Pilihan Tingkat Pelanggaran
     */
    public static function getTingkatList()
    {
        return [
            self::TINGKAT_RINGAN => 'Ringan (5 Poin)',
            self::TINGKAT_SEDANG => 'Sedang (15 Poin)',
            self::TINGKAT_BERAT  => 'Berat (50 Poin)',
        ];
    }

    /**
     * Pilihan Status Penyelesaian
     */
    public static function getStatusList()
    {
        return [
            self::STATUS_DALAM_PROSES => 'Dalam Proses (Belum Menjalani Takzir)',
            self::STATUS_SELESAI => 'Selesai / Dijalani (Sudah Bersih)',
            self::STATUS_DIPANGGIL_PENGASUH => 'Dipanggil Pengasuh / Dewan Masyayikh',
        ];
    }

    /**
     * Render badge tingkat pelanggaran
     */
    public function getTingkatBadge()
    {
        if ($this->tingkat_pelanggaran === self::TINGKAT_BERAT) {
            return '<span class="badge bg-danger shadow-xs px-2.5 py-1 rounded-pill"><i class="fas fa-radiation me-1"></i> Berat (' . $this->poin . ' Poin)</span>';
        } elseif ($this->tingkat_pelanggaran === self::TINGKAT_SEDANG) {
            return '<span class="badge bg-warning text-dark shadow-xs px-2.5 py-1 rounded-pill"><i class="fas fa-exclamation-triangle me-1"></i> Sedang (' . $this->poin . ' Poin)</span>';
        }
        return '<span class="badge bg-info text-white shadow-xs px-2.5 py-1 rounded-pill"><i class="fas fa-info-circle me-1"></i> Ringan (' . $this->poin . ' Poin)</span>';
    }

    /**
     * Render badge status penyelesaian
     */
    public function getStatusBadge()
    {
        if ($this->status_penyelesaian === self::STATUS_SELESAI) {
            return '<span class="badge bg-success shadow-xs px-2.5 py-1 rounded-pill"><i class="fas fa-check-circle me-1"></i> Selesai Dijalani</span>';
        } elseif ($this->status_penyelesaian === self::STATUS_DIPANGGIL_PENGASUH) {
            return '<span class="badge bg-purple text-white shadow-xs px-2.5 py-1 rounded-pill" style="background: #6d28d9;"><i class="fas fa-user-tie me-1"></i> Panggilan Pengasuh</span>';
        }
        return '<span class="badge bg-warning text-dark shadow-xs px-2.5 py-1 rounded-pill"><i class="fas fa-hourglass-half me-1"></i> Dalam Proses</span>';
    }
}
