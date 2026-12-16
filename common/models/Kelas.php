<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model Kelas / Rombongan Belajar
 */
class Kelas extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'kelas';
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
            [['unit_id', 'tahun_akademik_id', 'guru_id', 'nama_kelas'], 'required'],
            [['unit_id', 'tahun_akademik_id', 'guru_id', 'kapasitas', 'created_at', 'updated_at'], 'integer'],
            [['nama_kelas'], 'string', 'max' => 50],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
            [['guru_id'], 'exist', 'skipOnError' => true, 'targetClass' => Guru::class, 'targetAttribute' => ['guru_id' => 'id']],
            [['tahun_akademik_id'], 'exist', 'skipOnError' => true, 'targetClass' => TahunAkademik::class, 'targetAttribute' => ['tahun_akademik_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'unit_id' => 'Unit Pendidikan',
            'tahun_akademik_id' => 'Tahun Akademik',
            'guru_id' => 'Wali Kelas',
            'nama_kelas' => 'Nama Kelas',
            'kapasitas' => 'Kapasitas (Siswa)',
        ];
    }

    // Relasi ke Unit
    public function getUnit() {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    // Relasi ke Tahun Akademik
    public function getTahunAkademik() {
        return $this->hasOne(TahunAkademik::class, ['id' => 'tahun_akademik_id']);
    }

    // Relasi ke Guru (Wali Kelas)
    public function getGuru() {
        return $this->hasOne(Guru::class, ['id' => 'guru_id']);
    }

    // Relasi ke KelasSantri (Anggota Kelas)
    public function getKelasSantris() {
        return $this->hasMany(KelasSantri::class, ['kelas_id' => 'id']);
    }

    /**
     * Menghitung jumlah santri aktif yang terdaftar di kelas ini
     * @return int
     */
    public function getJumlahSantri()
    {
        return (int) KelasSantri::find()
            ->alias('ks')
            ->innerJoin('santri s', 's.id = ks.santri_id')
            ->where(['ks.kelas_id' => $this->id, 's.status_aktif' => 1])
            ->count();
    }

    /**
     * Mendapatkan tingkat kelas (misal '7', '8', '9', '10', '11', '12', '1', '2', '3')
     */
    public function getTingkat()
    {
        if ($this->hasAttribute('tingkat') && !empty($this->tingkat)) {
            return (string)$this->tingkat;
        }
        $nama = strtoupper(trim((string)$this->nama_kelas));
        if (preg_match('/\b(XII|12)\b/i', $nama)) return '12';
        if (preg_match('/\b(XI|11)\b/i', $nama)) return '11';
        if (preg_match('/\b(X|10)\b/i', $nama)) return '10';
        if (preg_match('/\b(IX|9)\b/i', $nama)) return '9';
        if (preg_match('/\b(VIII|8)\b/i', $nama)) return '8';
        if (preg_match('/\b(VII|7)\b/i', $nama)) return '7';
        if (preg_match('/[^\d]([1-9]|1[0-2])[^\d]/', ' ' . $nama . ' ', $m)) {
            return (string)$m[1];
        }
        return null;
    }
}