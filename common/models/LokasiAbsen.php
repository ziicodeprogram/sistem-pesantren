<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "lokasi_absen".
 *
 * @property int $id
 * @property string $nama_lokasi
 * @property string $latitude
 * @property string $longitude
 * @property int $radius_meter
 */
class LokasiAbsen extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'lokasi_absen';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['radius_meter'], 'default', 'value' => 50],
            [['nama_lokasi', 'latitude', 'longitude'], 'required'],
            [['radius_meter'], 'integer', 'min' => 5, 'max' => 50000],
            [['nama_lokasi'], 'string', 'max' => 100],
            [['latitude'], 'number', 'min' => -90, 'max' => 90],
            [['longitude'], 'number', 'min' => -180, 'max' => 180],
            [['latitude', 'longitude'], 'string', 'max' => 50],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nama_lokasi' => 'Nama Lokasi',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'radius_meter' => 'Radius Meter',
        ];
    }

}
