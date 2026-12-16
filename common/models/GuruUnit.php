<?php
namespace common\models;
use Yii;

class GuruUnit extends \yii\db\ActiveRecord
{
    
    public static function tableName()
    {
        return 'guru_unit';
    }

    public function rules()
    {
        return [
            [['guru_id', 'unit_id'], 'required'],
            [['guru_id', 'unit_id'], 'integer'],
            [['guru_id', 'unit_id'], 'unique', 'targetAttribute' => ['guru_id', 'unit_id']],
        ];
    }
}