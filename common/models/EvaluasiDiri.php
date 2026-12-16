<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model untuk tabel Evaluasi Diri / Kinerja Guru
 */
class EvaluasiDiri extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'evaluasi_diri';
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
            [['guru_id', 'tahun_akademik_id'], 'required'],
            [['nilai_pedagogik', 'nilai_profesional', 'nilai_kepribadian', 'nilai_sosial'], 'default', 'value' => 0],
            [['guru_id', 'tahun_akademik_id', 'nilai_pedagogik', 'nilai_profesional', 'nilai_kepribadian', 'nilai_sosial', 'created_at', 'updated_at'], 'integer'],
            [['rata_rata'], 'number'],
            [['catatan'], 'string'],
            // Validasi nilai maksimal 100
            [['nilai_pedagogik', 'nilai_profesional', 'nilai_kepribadian', 'nilai_sosial'], 'integer', 'min' => 0, 'max' => 100],
            [['guru_id'], 'exist', 'skipOnError' => true, 'targetClass' => Guru::class, 'targetAttribute' => ['guru_id' => 'id']],
            [['tahun_akademik_id'], 'exist', 'skipOnError' => true, 'targetClass' => TahunAkademik::class, 'targetAttribute' => ['tahun_akademik_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'guru_id' => 'Nama Guru',
            'tahun_akademik_id' => 'Tahun Akademik',
            'nilai_pedagogik' => 'Kompetensi Pedagogik',
            'nilai_profesional' => 'Kompetensi Profesional',
            'nilai_kepribadian' => 'Kompetensi Kepribadian',
            'nilai_sosial' => 'Kompetensi Sosial',
            'rata_rata' => 'Nilai Rata-rata',
            'catatan' => 'Catatan / Tindak Lanjut',
        ];
    }

    // =========================================================
    // FITUR OTOMATISASI: Hitung Rata-rata sebelum di-save
    // =========================================================
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $this->nilai_pedagogik = (int)($this->nilai_pedagogik ?? 0);
            $this->nilai_profesional = (int)($this->nilai_profesional ?? 0);
            $this->nilai_kepribadian = (int)($this->nilai_kepribadian ?? 0);
            $this->nilai_sosial = (int)($this->nilai_sosial ?? 0);

            // Menghitung rata-rata dari 4 kompetensi dasar
            $total = $this->nilai_pedagogik + $this->nilai_profesional + $this->nilai_kepribadian + $this->nilai_sosial;
            $this->rata_rata = round($total / 4, 2);
            
            return true;
        }
        return false;
    }

    // ==========================================
    // DEKLARASI RELASI ANTAR TABEL
    // ==========================================
    public function getGuru()
    {
        return $this->hasOne(Guru::class, ['id' => 'guru_id']);
    }

    public function getTahunAkademik()
    {
        return $this->hasOne(TahunAkademik::class, ['id' => 'tahun_akademik_id']);
    }
}