<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "pengumuman".
 *
 * @property int $id
 * @property string $judul
 * @property string|null $deskripsi
 * @property string $file_pdf
 * @property string|null $target_role
 * @property int|null $unit_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 */
class Pengumuman extends \yii\db\ActiveRecord
{
    public $pdf_file; // Variable penampung file upload

    public static function tableName()
    {
        return 'pengumuman';
    }

    public function rules()
    {
        return [
            [['judul'], 'required'],
            [['deskripsi'], 'string'],
            [['unit_id'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['judul'], 'string', 'max' => 255],
            [['target_role'], 'string', 'max' => 50],
            [['pdf_file'], 'file', 'skipOnEmpty' => !$this->isNewRecord, 'extensions' => 'pdf', 'maxSize' => 10 * 1024 * 1024], // Max 10MB PDF
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'judul' => 'Judul Pengumuman',
            'deskripsi' => 'Ringkasan / Catatan',
            'file_pdf' => 'File PDF',
            'pdf_file' => 'Upload File PDF',
            'target_role' => 'Target Penerima',
            'unit_id' => 'Unit Pendidikan',
            'created_at' => 'Dibuat Pada',
            'created_by' => 'Pembuat',
        ];
    }

    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        if ($insert && empty($this->created_at)) {
            $this->created_at = $now;
        }
        $this->updated_at = $now;
        return true;
    }
}