<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "siswa".
 *
 * @property int $id
 * @property string $nis
 * @property string $nama_siswa
 * @property string $kelas
 */
class Siswa extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'siswa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nis', 'nama_siswa', 'kelas'], 'required'],
            [['nis'], 'string', 'max' => 20],
            [['nama_siswa'], 'string', 'max' => 150],
            [['kelas'], 'string', 'max' => 50],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nis' => 'Nis',
            'nama_siswa' => 'Nama Siswa',
            'kelas' => 'Kelas',
        ];
    }

}
