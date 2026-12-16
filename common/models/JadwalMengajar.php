<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "jadwal_mengajar".
 *
 * @property int $id
 * @property int $guru_id
 * @property string $hari
 * @property string $jam_mulai
 * @property string $jam_selesai
 * @property string $mata_pelajaran
 * @property string $nama_kelas
 * @property string|null $status_jadwal
 * @property int|null $guru_pengganti_id Diisi jika status Inval
 */
class JadwalMengajar extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const HARI_SENIN = 'Senin';
    const HARI_SELASA = 'Selasa';
    const HARI_RABU = 'Rabu';
    const HARI_KAMIS = 'Kamis';
    const HARI_JUMAT = 'Jumat';
    const HARI_SABTU = 'Sabtu';
    const HARI_MINGGU = 'Minggu';
    const STATUS_JADWAL_AKTIF = 'Aktif';
    const STATUS_JADWAL_INVAL = 'Inval';
    const STATUS_JADWAL_LIBUR = 'Libur';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'jadwal_mengajar';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['guru_pengganti_id'], 'default', 'value' => null],
            [['status_jadwal'], 'default', 'value' => 'Aktif'],
            [['guru_id', 'hari', 'jam_mulai', 'jam_selesai', 'mata_pelajaran', 'nama_kelas'], 'required'],
            [['guru_id', 'guru_pengganti_id'], 'integer'],
            [['hari', 'status_jadwal'], 'string'],
            [['jam_mulai', 'jam_selesai'], 'safe'],
            [['mata_pelajaran'], 'string', 'max' => 100],
            [['nama_kelas'], 'string', 'max' => 50],
            ['hari', 'in', 'range' => array_keys(self::optsHari())],
            ['status_jadwal', 'in', 'range' => array_keys(self::optsStatusJadwal())],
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
            'hari' => 'Hari',
            'jam_mulai' => 'Jam Mulai',
            'jam_selesai' => 'Jam Selesai',
            'mata_pelajaran' => 'Mata Pelajaran',
            'nama_kelas' => 'Nama Kelas',
            'status_jadwal' => 'Status Jadwal',
            'guru_pengganti_id' => 'Guru Pengganti ID',
        ];
    }


    public function getGuru()
    {
        return $this->hasOne(Guru::class, ['id' => 'guru_id']);
    }

    public function getGuruPengganti()
    {
        return $this->hasOne(Guru::class, ['id' => 'guru_pengganti_id']);
    }

    /**
     * column hari ENUM value labels
     * @return string[]
     */
    public static function optsHari()
    {
        return [
            self::HARI_SENIN => 'Senin',
            self::HARI_SELASA => 'Selasa',
            self::HARI_RABU => 'Rabu',
            self::HARI_KAMIS => 'Kamis',
            self::HARI_JUMAT => 'Jumat',
            self::HARI_SABTU => 'Sabtu',
            self::HARI_MINGGU => 'Minggu',
        ];
    }

    /**
     * column status_jadwal ENUM value labels
     * @return string[]
     */
    public static function optsStatusJadwal()
    {
        return [
            self::STATUS_JADWAL_AKTIF => 'Aktif',
            self::STATUS_JADWAL_INVAL => 'Inval',
            self::STATUS_JADWAL_LIBUR => 'Libur',
        ];
    }

    /**
     * @return string
     */
    public function displayHari()
    {
        return self::optsHari()[$this->hari] ?? ($this->hari ?: '-');
    }

    /**
     * @return bool
     */
    public function isHariSenin()
    {
        return $this->hari === self::HARI_SENIN;
    }

    public function setHariToSenin()
    {
        $this->hari = self::HARI_SENIN;
    }

    /**
     * @return bool
     */
    public function isHariSelasa()
    {
        return $this->hari === self::HARI_SELASA;
    }

    public function setHariToSelasa()
    {
        $this->hari = self::HARI_SELASA;
    }

    /**
     * @return bool
     */
    public function isHariRabu()
    {
        return $this->hari === self::HARI_RABU;
    }

    public function setHariToRabu()
    {
        $this->hari = self::HARI_RABU;
    }

    /**
     * @return bool
     */
    public function isHariKamis()
    {
        return $this->hari === self::HARI_KAMIS;
    }

    public function setHariToKamis()
    {
        $this->hari = self::HARI_KAMIS;
    }

    /**
     * @return bool
     */
    public function isHariJumat()
    {
        return $this->hari === self::HARI_JUMAT;
    }

    public function setHariToJumat()
    {
        $this->hari = self::HARI_JUMAT;
    }

    /**
     * @return bool
     */
    public function isHariSabtu()
    {
        return $this->hari === self::HARI_SABTU;
    }

    public function setHariToSabtu()
    {
        $this->hari = self::HARI_SABTU;
    }

    /**
     * @return bool
     */
    public function isHariMinggu()
    {
        return $this->hari === self::HARI_MINGGU;
    }

    public function setHariToMinggu()
    {
        $this->hari = self::HARI_MINGGU;
    }

    /**
     * @return string
     */
    public function displayStatusJadwal()
    {
        return self::optsStatusJadwal()[$this->status_jadwal] ?? ($this->status_jadwal ?: '-');
    }

    /**
     * @return bool
     */
    public function isStatusJadwalAktif()
    {
        return $this->status_jadwal === self::STATUS_JADWAL_AKTIF;
    }

    public function setStatusJadwalToAktif()
    {
        $this->status_jadwal = self::STATUS_JADWAL_AKTIF;
    }

    /**
     * @return bool
     */
    public function isStatusJadwalInval()
    {
        return $this->status_jadwal === self::STATUS_JADWAL_INVAL;
    }

    public function setStatusJadwalToInval()
    {
        $this->status_jadwal = self::STATUS_JADWAL_INVAL;
    }

    /**
     * @return bool
     */
    public function isStatusJadwalLibur()
    {
        return $this->status_jadwal === self::STATUS_JADWAL_LIBUR;
    }

    public function setStatusJadwalToLibur()
    {
        $this->status_jadwal = self::STATUS_JADWAL_LIBUR;
    }
}
