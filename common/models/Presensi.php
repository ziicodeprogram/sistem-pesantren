<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "presensi".
 *
 * @property int $id
 * @property int $sesi_id
 * @property int $santri_id
 * @property string $waktu_scan
 * @property string|null $status_kehadiran
 * @property string|null $keterangan
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property Santri $santri
 * @property SesiAbsensi $sesi
 */
class Presensi extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'presensi';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['keterangan', 'created_at', 'updated_at'], 'default', 'value' => null],
            [['status_kehadiran'], 'default', 'value' => 'Hadir'],
            [['sesi_id', 'santri_id', 'waktu_scan'], 'required'],
            [['sesi_id', 'santri_id', 'created_at', 'updated_at'], 'integer'],
            [['waktu_scan'], 'safe'],
            [['status_kehadiran'], 'string', 'max' => 20],
            [['status_kehadiran'], 'in', 'range' => ['Hadir', 'H', 'Terlambat', 'Sakit', 'S', 'Izin', 'I', 'Alpa', 'Alfa', 'A', 'Pulang'], 'message' => 'Status kehadiran tidak valid.'],
            [['keterangan'], 'string', 'max' => 255],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
            [['sesi_id'], 'exist', 'skipOnError' => true, 'targetClass' => SesiAbsensi::class, 'targetAttribute' => ['sesi_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'sesi_id' => 'Sesi ID',
            'santri_id' => 'Santri ID',
            'waktu_scan' => 'Waktu Scan',
            'status_kehadiran' => 'Status Kehadiran',
            'keterangan' => 'Keterangan',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[Santri]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    /**
     * Gets query for [[Sesi]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSesi()
    {
        return $this->hasOne(SesiAbsensi::class, ['id' => 'sesi_id']);
    }

}
