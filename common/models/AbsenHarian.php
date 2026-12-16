<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "absen_harian".
 *
 * @property int $id
 * @property int $guru_id
 * @property string $tanggal
 * @property string|null $jam_masuk
 * @property string|null $jam_pulang
 * @property string|null $lat_masuk
 * @property string|null $long_masuk
 * @property int|null $lokasi_masuk_id Absen di komplek mana
 * @property string|null $lat_pulang
 * @property string|null $long_pulang
 * @property string|null $status
 * @property string|null $keterangan_izin
 */
class AbsenHarian extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const STATUS_HADIR = 'Hadir';
    const STATUS_IZIN = 'Izin';
    const STATUS_SAKIT = 'Sakit';
    const STATUS_ALPA = 'Alpa';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'absen_harian';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['jam_masuk', 'jam_pulang', 'lat_masuk', 'long_masuk', 'lokasi_masuk_id', 'lat_pulang', 'long_pulang', 'keterangan_izin'], 'default', 'value' => null],
            [['status'], 'default', 'value' => 'Alpa'],
            [['guru_id', 'tanggal'], 'required'],
            [['guru_id', 'lokasi_masuk_id'], 'integer'],
            [['tanggal', 'jam_masuk', 'jam_pulang'], 'safe'],
            [['status', 'keterangan_izin'], 'string'],
            [['lat_masuk', 'long_masuk', 'lat_pulang', 'long_pulang'], 'string', 'max' => 50],
            ['status', 'in', 'range' => array_keys(self::optsStatus())],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'guru_id' => 'Guru ID',
            'tanggal' => 'Tanggal',
            'jam_masuk' => 'Jam Masuk',
            'jam_pulang' => 'Jam Pulang',
            'lat_masuk' => 'Lat Masuk',
            'long_masuk' => 'Long Masuk',
            'lokasi_masuk_id' => 'Lokasi Masuk ID',
            'lat_pulang' => 'Lat Pulang',
            'long_pulang' => 'Long Pulang',
            'status' => 'Status',
            'keterangan_izin' => 'Keterangan Izin',
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLokasiMasuk()
    {
        return $this->hasOne(LokasiAbsen::class, ['id' => 'lokasi_masuk_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getGuru()
    {
        return $this->hasOne(Guru::class, ['id' => 'guru_id']);
    }


    /**
     * column status ENUM value labels
     * @return string[]
     */
    public static function optsStatus()
    {
        return [
            self::STATUS_HADIR => 'Hadir',
            self::STATUS_IZIN => 'Izin',
            self::STATUS_SAKIT => 'Sakit',
            self::STATUS_ALPA => 'Alpa',
        ];
    }

    /**
     * @return string
     */
    public function displayStatus()
    {
        return self::optsStatus()[$this->status] ?? ($this->status ?: '-');
    }

    /**
     * @return bool
     */
    public function isStatusHadir()
    {
        return $this->status === self::STATUS_HADIR;
    }

    public function setStatusToHadir()
    {
        $this->status = self::STATUS_HADIR;
    }

    /**
     * @return bool
     */
    public function isStatusIzin()
    {
        return $this->status === self::STATUS_IZIN;
    }

    public function setStatusToIzin()
    {
        $this->status = self::STATUS_IZIN;
    }

    /**
     * @return bool
     */
    public function isStatusSakit()
    {
        return $this->status === self::STATUS_SAKIT;
    }

    public function setStatusToSakit()
    {
        $this->status = self::STATUS_SAKIT;
    }

    /**
     * @return bool
     */
    public function isStatusAlpa()
    {
        return $this->status === self::STATUS_ALPA;
    }

    public function setStatusToAlpa()
    {
        $this->status = self::STATUS_ALPA;
    }
}
