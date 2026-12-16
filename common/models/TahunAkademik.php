<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "tahun_akademik".
 *
 * @property int $id
 * @property int $unit_id
 * @property string $nama_tahun
 * @property string $semester
 * @property int|null $status_aktif
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property UnitPendidikan $unit
 */
class TahunAkademik extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'tahun_akademik';
    }

    /**
     * Mengaktifkan pengisian otomatis created_at dan updated_at
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['unit_id', 'nama_tahun', 'semester'], 'required'],
            [['nama_tahun', 'semester'], 'trim'],
            [['unit_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['nama_tahun'], 'string', 'max' => 20],
            [['semester'], 'string', 'max' => 10],
            [
                ['unit_id', 'nama_tahun', 'semester'],
                'unique',
                'targetAttribute' => ['unit_id', 'nama_tahun', 'semester'],
                'message' => 'Tahun akademik dengan kombinasi Unit, Tahun Ajaran, dan Semester tersebut sudah terdaftar.',
            ],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
        ];
    }

    /**
     * Otomatis nonaktifkan TahunAkademik aktif lain pada unit_id yang sama ketika status_aktif = 1 disimpan.
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ((int)$this->status_aktif === 1) {
            $condition = ['and', ['!=', 'id', $this->id], ['status_aktif' => 1]];
            if ($this->unit_id === null) {
                $condition[] = ['unit_id' => null];
            } else {
                $condition[] = ['unit_id' => (int)$this->unit_id];
            }
            static::updateAll(['status_aktif' => 0], $condition);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'unit_id' => 'Unit Pendidikan',
            'nama_tahun' => 'Tahun Ajaran',
            'semester' => 'Semester',
            'status_aktif' => 'Status Aktif',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[Unit]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }
}