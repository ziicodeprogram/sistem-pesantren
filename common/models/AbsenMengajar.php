<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "absen_mengajar".
 *
 * @property int $id
 * @property int $jadwal_id
 * @property int $guru_id Bisa guru asli atau guru pengganti
 * @property string $tanggal
 * @property string $jam_absen
 * @property string|null $materi_diajarkan
 * @property string|null $status
 */
class AbsenMengajar extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const STATUS_HADIR = 'Hadir';
    const STATUS_DIGANTIKAN = 'Digantikan';
    const STATUS_KOSONG = 'Kosong';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'absen_mengajar';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['materi_diajarkan'], 'default', 'value' => null],
            [['status'], 'default', 'value' => 'Hadir'],
            [['jadwal_id', 'guru_id', 'tanggal', 'jam_absen'], 'required'],
            [['jadwal_id', 'guru_id'], 'integer'],
            [['tanggal', 'jam_absen'], 'safe'],
            [['materi_diajarkan', 'status'], 'string'],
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
            'jadwal_id' => 'Jadwal ID',
            'guru_id' => 'Guru ID',
            'tanggal' => 'Tanggal',
            'jam_absen' => 'Jam Absen',
            'materi_diajarkan' => 'Materi Diajarkan',
            'status' => 'Status',
        ];
    }


    public function getJadwal()
    {
        return $this->hasOne(JadwalMengajar::class, ['id' => 'jadwal_id']);
    }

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
            self::STATUS_DIGANTIKAN => 'Digantikan',
            self::STATUS_KOSONG => 'Kosong',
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
    public function isStatusDigantikan()
    {
        return $this->status === self::STATUS_DIGANTIKAN;
    }

    public function setStatusToDigantikan()
    {
        $this->status = self::STATUS_DIGANTIKAN;
    }

    /**
     * @return bool
     */
    public function isStatusKosong()
    {
        return $this->status === self::STATUS_KOSONG;
    }

    public function setStatusToKosong()
    {
        $this->status = self::STATUS_KOSONG;
    }
}
