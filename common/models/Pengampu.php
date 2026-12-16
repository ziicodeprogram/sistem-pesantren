<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model Pengampu & Jadwal Pelajaran
 */
class Pengampu extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'pengampu';
    }   

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules()
    {
        return [
            [['unit_id', 'tahun_akademik_id', 'kelas_id', 'mata_pelajaran_id', 'guru_id'], 'required'],
            [['unit_id', 'tahun_akademik_id', 'kelas_id', 'mata_pelajaran_id', 'guru_id', 'created_at', 'updated_at'], 'integer'],
            [['waktu_mulai', 'waktu_selesai'], 'safe'],
            [['hari', 'semester'], 'string', 'max' => 20],
            [['guru_id'], 'exist', 'skipOnError' => true, 'targetClass' => Guru::class, 'targetAttribute' => ['guru_id' => 'id']],
            [['kelas_id'], 'exist', 'skipOnError' => true, 'targetClass' => Kelas::class, 'targetAttribute' => ['kelas_id' => 'id']],
            [['mata_pelajaran_id'], 'exist', 'skipOnError' => true, 'targetClass' => MataPelajaran::class, 'targetAttribute' => ['mata_pelajaran_id' => 'id']],
            [['tahun_akademik_id'], 'exist', 'skipOnError' => true, 'targetClass' => TahunAkademik::class, 'targetAttribute' => ['tahun_akademik_id' => 'id']],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'unit_id' => 'Unit Pendidikan',
            'tahun_akademik_id' => 'Tahun Akademik',
            'kelas_id' => 'Kelas / Rombel',
            'mata_pelajaran_id' => 'Mata Pelajaran',
            'guru_id' => 'Guru Pengampu',
            'hari' => 'Hari',
            'waktu_mulai' => 'Jam Mulai',
            'waktu_selesai' => 'Jam Selesai',
        ];
    }

    // ==========================================
    // DEKLARASI RELASI ANTAR TABEL
    // ==========================================
    public function getUnit() {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    public function getTahunAkademik() {
        return $this->hasOne(TahunAkademik::class, ['id' => 'tahun_akademik_id']);
    }

    public function getKelas() {
        return $this->hasOne(Kelas::class, ['id' => 'kelas_id']);
    }

    public function getMataPelajaran() {
        return $this->hasOne(MataPelajaran::class, ['id' => 'mata_pelajaran_id']);
    }

    public function getGuru() {
        return $this->hasOne(Guru::class, ['id' => 'guru_id']);
    }
}