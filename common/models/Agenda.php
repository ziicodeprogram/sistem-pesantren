<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "agenda".
 *
 * @property int $id
 * @property string $nama_kegiatan
 * @property string $tanggal_mulai
 * @property string $tanggal_selesai
 * @property string|null $kategori
 * @property string|null $warna
 * @property string|null $keterangan
 * @property string $created_at
 * @property int|null $unit_id
 */
class Agenda extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const KATEGORI_LIBUR = 'Libur';
    const KATEGORI_UJIAN = 'Ujian';
    const KATEGORI_KEGIATAN = 'Kegiatan';
    const KATEGORI_RAPAT = 'Rapat';
    const KATEGORI_LAINNYA = 'Lainnya';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'agenda';
    }

    /**
     * Pastikan kolom unit_id dan index otomatis tersedia di PostgreSQL/MySQL
     */
    public static function getTableSchema()
    {
        self::ensureUnitIdColumn();
        return parent::getTableSchema();
    }

    public static function ensureUnitIdColumn()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    /**
     * Pastikan atribut unit_id selalu ada di daftar atribut ActiveRecord
     */
    public function attributes()
    {
        $attributes = parent::attributes();
        if (!in_array('unit_id', $attributes, true)) {
            $attributes[] = 'unit_id';
        }
        return $attributes;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['keterangan'], 'default', 'value' => null],
            [['kategori'], 'default', 'value' => 'Kegiatan'],
            [['warna'], 'default', 'value' => '#007bff'],
            [['unit_id'], 'default', 'value' => null],
            [['unit_id'], 'integer'],
            [['nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai'], 'required'],
            [['tanggal_mulai', 'tanggal_selesai', 'created_at'], 'safe'],
            [['kategori', 'keterangan'], 'string'],
            [['nama_kegiatan'], 'string', 'max' => 255],
            [['warna'], 'string', 'max' => 20],
            ['kategori', 'in', 'range' => array_keys(self::optsKategori())],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'unit_id' => 'Unit Pendidikan',
            'nama_kegiatan' => 'Nama Kegiatan',
            'tanggal_mulai' => 'Tanggal Mulai',
            'tanggal_selesai' => 'Tanggal Selesai',
            'kategori' => 'Kategori',
            'warna' => 'Warna',
            'keterangan' => 'Keterangan',
            'created_at' => 'Dibuat Pada',
        ];
    }

    /**
     * Relasi ke Unit Pendidikan
     * @return \yii\db\ActiveQuery
     */
    public function getUnit()
    {
        return $this->hasOne(\common\models\UnitPendidikan::class, ['id' => 'unit_id']);
    }

    /**
     * Cek apakah agenda bersifat umum untuk semua unit
     * @return bool
     */
    public function isGlobal()
    {
        return empty($this->unit_id);
    }

    /**
     * Label unit kegiatan yang diformat rapi
     * @return string
     */
    public function getNamaUnit()
    {
        return $this->unit ? $this->unit->nama_unit : 'Semua Unit (Umum Pesantren)';
    }


    /**
     * column kategori ENUM value labels
     * @return string[]
     */
    public static function optsKategori()
    {
        return [
            self::KATEGORI_LIBUR => 'Libur',
            self::KATEGORI_UJIAN => 'Ujian',
            self::KATEGORI_KEGIATAN => 'Kegiatan',
            self::KATEGORI_RAPAT => 'Rapat',
            self::KATEGORI_LAINNYA => 'Lainnya',
        ];
    }

    /**
     * @return string
     */
    public function displayKategori()
    {
        return self::optsKategori()[$this->kategori] ?? ($this->kategori ?: '-');
    }

    /**
     * @return bool
     */
    public function isKategoriLibur()
    {
        return $this->kategori === self::KATEGORI_LIBUR;
    }

    public function setKategoriToLibur()
    {
        $this->kategori = self::KATEGORI_LIBUR;
    }

    /**
     * @return bool
     */
    public function isKategoriUjian()
    {
        return $this->kategori === self::KATEGORI_UJIAN;
    }

    public function setKategoriToUjian()
    {
        $this->kategori = self::KATEGORI_UJIAN;
    }

    /**
     * @return bool
     */
    public function isKategoriKegiatan()
    {
        return $this->kategori === self::KATEGORI_KEGIATAN;
    }

    public function setKategoriToKegiatan()
    {
        $this->kategori = self::KATEGORI_KEGIATAN;
    }

    /**
     * @return bool
     */
    public function isKategoriRapat()
    {
        return $this->kategori === self::KATEGORI_RAPAT;
    }

    public function setKategoriToRapat()
    {
        $this->kategori = self::KATEGORI_RAPAT;
    }

    /**
     * @return bool
     */
    public function isKategoriLainnya()
    {
        return $this->kategori === self::KATEGORI_LAINNYA;
    }

    public function setKategoriToLainnya()
    {
        $this->kategori = self::KATEGORI_LAINNYA;
    }
}
