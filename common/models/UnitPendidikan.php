<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "unit_pendidikan".
 *
 * @property int $id
 * @property string $nama_unit
 * @property string|null $keterangan
 *
 * @property Santri[] $santris
 */
class UnitPendidikan extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'unit_pendidikan';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['keterangan'], 'default', 'value' => null],
            [['nama_unit'], 'required'],
            [['keterangan'], 'string'],
            [['nama_unit'], 'string', 'max' => 50],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nama_unit' => 'Nama Unit',
            'keterangan' => 'Keterangan',
        ];
    }

    /**
     * Gets query for [[Santris]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSantris()
    {
        return $this->hasMany(Santri::class, ['unit_id' => 'id']);
    }

}
