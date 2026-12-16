<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model untuk tabel Nilai
 */
class Nilai extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'nilai';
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
            [['pengampu_id', 'santri_id'], 'required'],
            [['pengampu_id', 'santri_id', 'created_at', 'updated_at'], 'integer'],
            [['nilai_tugas', 'nilai_uts', 'nilai_uas'], 'default', 'value' => 0],
            [['nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir'], 'number', 'min' => 0, 'max' => 100],
            [['keterangan'], 'string'],
            [['grade'], 'string', 'max' => 2],
            [['pengampu_id', 'santri_id'], 'unique', 'targetAttribute' => ['pengampu_id', 'santri_id'], 'message' => 'Nilai santri untuk jadwal pengampu ini sudah ada.'],
            [['pengampu_id'], 'exist', 'skipOnError' => true, 'targetClass' => Pengampu::class, 'targetAttribute' => ['pengampu_id' => 'id']],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'pengampu_id' => 'Jadwal & Pengampu',
            'santri_id' => 'Nama Santri',
            'nilai_tugas' => 'Nilai Tugas / Harian',
            'nilai_uts' => 'Nilai UTS',
            'nilai_uas' => 'Nilai UAS',
            'nilai_akhir' => 'Nilai Akhir',
            'grade' => 'Grade / Predikat',
            'keterangan' => 'Keterangan Guru',
        ];
    }

    // =========================================================
    // FITUR OTOMATISASI: Hitung Nilai Akhir & Grade sebelum di-save
    // =========================================================
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $this->nilai_tugas = (float)($this->nilai_tugas ?? 0);
            $this->nilai_uts = (float)($this->nilai_uts ?? 0);
            $this->nilai_uas = (float)($this->nilai_uas ?? 0);

            // Rumus: Tugas (30%) + UTS (30%) + UAS (40%)
            $this->nilai_akhir = round(($this->nilai_tugas * 0.3) + ($this->nilai_uts * 0.3) + ($this->nilai_uas * 0.4), 2);

            // Tentukan Grade Otomatis
            if ($this->nilai_akhir >= 90) {
                $this->grade = 'A';
            } elseif ($this->nilai_akhir >= 80) {
                $this->grade = 'B';
            } elseif ($this->nilai_akhir >= 70) {
                $this->grade = 'C';
            } elseif ($this->nilai_akhir >= 60) {
                $this->grade = 'D';
            } else {
                $this->grade = 'E';
            }

            return true;
        }
        return false;
    }

    // ==========================================
    // DEKLARASI RELASI ANTAR TABEL
    // ==========================================
    public function getPengampu()
    {
        return $this->hasOne(Pengampu::class, ['id' => 'pengampu_id']);
    }

    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }
}