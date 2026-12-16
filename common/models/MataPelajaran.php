<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model Mata Pelajaran
 */
class MataPelajaran extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'mata_pelajaran';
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
            [['unit_id', 'kode_mapel', 'nama_mapel'], 'required'],
            [['unit_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['kode_mapel'], 'string', 'max' => 20],
            [['nama_mapel', 'nama_kitab', 'kategori'], 'string', 'max' => 100],
            [['kelompok'], 'string', 'max' => 50],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'unit_id' => 'Unit Pendidikan',
            'kode_mapel' => 'Kode Mapel',
            'nama_mapel' => 'Nama Mata Pelajaran',
            'kelompok' => 'Kelompok / Kategori',
            'status_aktif' => 'Status Aktif',
        ];
    }

    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }
}