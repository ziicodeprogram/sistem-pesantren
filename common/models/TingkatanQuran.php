<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Model TingkatanQuran untuk manajemen master jenjang / tingkatan mengaji Al-Qur'an
 *
 * @property int $id
 * @property string $nama_tingkatan
 * @property int $urutan
 * @property string $kategori
 * @property string $deskripsi
 * @property int $status_aktif
 * @property string $created_at
 * @property string $updated_at
 */
class TingkatanQuran extends ActiveRecord
{
    const STATUS_AKTIF = 1;
    const STATUS_NONAKTIF = 0;

    /** @var string|null Fallback virtual property jika kolom warna_badge belum ada pada DB fresh */
    private $_warnaBadge;

    public static function tableName()
    {
        return '{{%tingkatan_quran}}';
    }

    public static function find()
    {
        static::ensureSchema();
        return parent::find();
    }

    public static function getTableSchema()
    {
        static::ensureSchema();
        return parent::getTableSchema();
    }

    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    public function rules()
    {
        return [
            [['nama_tingkatan'], 'required'],
            [['nama_tingkatan'], 'trim'],
            [['nama_tingkatan'], 'unique', 'message' => 'Nama tingkatan Al-Qur\'an ini sudah terdaftar.'],
            [['urutan', 'status_aktif'], 'integer'],
            [['deskripsi'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['nama_tingkatan'], 'string', 'max' => 100],
            [['kategori', 'warna_badge'], 'string', 'max' => 50],
            [['warna_badge'], 'default', 'value' => 'info'],
            [['status_aktif'], 'default', 'value' => self::STATUS_AKTIF],
            [['urutan'], 'default', 'value' => 0],
        ];
    }

    /**
     * Relasi ke data santri yang berada pada tingkatan ini
     */
    public function getSantris()
    {
        return $this->hasMany(Santri::class, ['tingkatan_quran' => 'nama_tingkatan']);
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nama_tingkatan' => 'Nama Tingkatan / Jenjang',
            'urutan' => 'Nomor Urut',
            'kategori' => 'Kategori / Jalur',
            'deskripsi' => 'Deskripsi / Target Capaian',
            'status_aktif' => 'Status Aktif',
            'created_at' => 'Dibuat Pada',
            'updated_at' => 'Diperbarui Pada',
        ];
    }

    public static function getKategoriList()
    {
        return [
            'Al-Qur\'an' => 'Al-Qur\'an (Binnadhar)',
            'Jet Tempur & Persiapan' => 'Jet Tempur & Persiapan',
            'Tahfidz' => 'Tahfidz (Hafalan)',
            'Iqro / Yanbu\'a' => 'Iqro / Yanbu\'a (Opsional)',
        ];
    }

    /**
     * Daftar fallback tingkatan resmi jika tabel master kosong
     *
     * @return array
     */
    public static function getDefaultDropdownList(): array
    {
        return [
            'Alquran' => 'Alquran',
            'Jet Tempur' => 'Jet Tempur',
            'Persiapan' => 'Persiapan',
            'Tahfidz (1 - 10)' => 'Tahfidz (1 - 10)',
            'Tahfidz (10 - 20)' => 'Tahfidz (10 - 20)',
            'Tahfidz (20 - 30)' => 'Tahfidz (20 - 30)',
        ];
    }

    /**
     * Mengambil daftar tingkatan aktif dari master tabel tingkatan_quran
     * untuk dropdown Form Data Santri dan Filter Santri
     *
     * @return array
     */
    public static function getDropdownList(): array
    {
        static::ensureSchema();
        $models = static::find()
            ->where(['status_aktif' => self::STATUS_AKTIF])
            ->orderBy(['urutan' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $list = [];
        foreach ($models as $m) {
            $nama = trim((string)$m->nama_tingkatan);
            if ($nama !== '') {
                $list[$nama] = $nama;
            }
        }

        if (empty($list)) {
            return static::getDefaultDropdownList();
        }

        return $list;
    }

    public function getwarna_badge(): string
    {
        return $this->getWarnaBadge();
    }

    public function setwarna_badge($value): void
    {
        $this->setWarnaBadge($value);
    }

    public function setWarnaBadge($value): void
    {
        $clean = trim((string)$value);
        if ($this->hasAttribute('warna_badge')) {
            $this->setAttribute('warna_badge', $clean !== '' ? $clean : 'info');
        } else {
            $this->_warnaBadge = $clean !== '' ? $clean : 'info';
        }
    }

    /**
     * Mengembalikan warna badge Bootstrap berdasarkan kategori tingkatan Al-Qur'an
     *
     * @return string
     */
    public function getWarnaBadge(): string
    {
        if ($this->hasAttribute('warna_badge') && !empty($this->getAttribute('warna_badge'))) {
            return (string)$this->getAttribute('warna_badge');
        }
        if (!empty($this->_warnaBadge)) {
            return (string)$this->_warnaBadge;
        }
        switch ($this->kategori) {
            case 'Tahfidz':
                return 'success';
            case 'Al-Qur\'an':
            case 'Al-Quran':
                return 'primary';
            case 'Jet Tempur & Persiapan':
            case 'Tajwid & Fashahah':
                return 'warning';
            case 'Iqro / Yanbu\'a':
            default:
                return 'info';
        }
    }
}
