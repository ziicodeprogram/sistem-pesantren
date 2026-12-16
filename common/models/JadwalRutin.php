<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "jadwal_rutin".
 *
 * @property int $id
 * @property string $nama_kegiatan
 * @property string $kategori
 * @property string|null $komplek_target
 * @property string $jam_mulai
 * @property string $jam_selesai
 * @property int|null $status_aktif
 */
class JadwalRutin extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'jadwal_rutin';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['komplek_target'], 'default', 'value' => null],
            [['status_aktif'], 'default', 'value' => 1],
            [['nama_kegiatan', 'kategori', 'jam_mulai', 'jam_selesai'], 'required'],
            [['jam_mulai', 'jam_selesai'], 'safe'],
            [['status_aktif'], 'integer'],
            [['nama_kegiatan'], 'string', 'max' => 100],
            [['kategori'], 'string', 'max' => 50],
            [['komplek_target'], 'string', 'max' => 10],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nama_kegiatan' => 'Nama Kegiatan',
            'kategori' => 'Kategori',
            'komplek_target' => 'Komplek Target',
            'jam_mulai' => 'Jam Mulai',
            'jam_selesai' => 'Jam Selesai',
            'status_aktif' => 'Status Aktif',
        ];
    }

}
