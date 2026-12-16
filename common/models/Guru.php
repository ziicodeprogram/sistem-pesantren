<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "guru".
 *
 * @property int $id
 * @property int $unit_id
 * @property string|null $nip
 * @property string $nama_lengkap
 * @property string $jenis_kelamin
 * @property string|null $pendidikan_terakhir
 * @property string|null $no_telepon
 * @property int|null $status_aktif
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property UnitPendidikan $unit
 */
class Guru extends \yii\db\ActiveRecord
{
    const SCENARIO_SYSTEM = 'system';

    public $file_foto;
    public $unit_multi;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'guru';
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
            [['unit_multi'], 'safe'],
            [['unit_id', 'nama_lengkap', 'jenis_kelamin'], 'required'],
            [['unit_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['nip'], 'string', 'max' => 30],
            [['nama_lengkap'], 'string', 'max' => 100],
            [['jenis_kelamin'], 'string', 'max' => 1],
            [['pendidikan_terakhir'], 'string', 'max' => 50],
            [['no_telepon'], 'string', 'max' => 15],
            [['nip'], 'unique'],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
            [['!foto'], 'string', 'max' => 255, 'except' => self::SCENARIO_SYSTEM],
            [['foto'], 'string', 'max' => 255, 'on' => self::SCENARIO_SYSTEM],
            [['file_foto'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg, webp'],
            [['alamat'], 'string'],
            [['!user_id'], 'integer', 'except' => self::SCENARIO_SYSTEM],
            [['user_id'], 'integer', 'on' => self::SCENARIO_SYSTEM],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'unit_id' => 'Unit Pendidikan',
            'nip' => 'NIP',
            'nama_lengkap' => 'Nama Lengkap',
            'jenis_kelamin' => 'Jenis Kelamin',
            'pendidikan_terakhir' => 'Pendidikan Terakhir',
            'no_telepon' => 'No Telepon',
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

    public function getGuruUnits()
    {
        return $this->hasMany(GuruUnit::class, ['guru_id' => 'id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Lazy load atau ambil daftar unit mengajar guru
     */
    public function getUnitMultiList()
    {
        if ($this->unit_multi === null && !$this->isNewRecord) {
            if ($this->isRelationPopulated('guruUnits')) {
                $this->unit_multi = array_map(function ($gu) {
                    return $gu->unit_id;
                }, $this->guruUnits);
            } else {
                $this->unit_multi = GuruUnit::find()
                    ->select('unit_id')
                    ->where(['guru_id' => $this->id])
                    ->column();
            }
        }
        return is_array($this->unit_multi) ? $this->unit_multi : [];
    }

    /**
     * Saat tombol simpan ditekan, sebarkan datanya ke tabel jembatan
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert && !is_array($this->unit_multi) && $this->unit_id) {
            $this->unit_multi = [$this->unit_id];
        }

        if (!is_array($this->unit_multi)) {
            return;
        }

        Yii::$app->db->transaction(function () {
            // Bersihkan data lama agar tidak bentrok
            \common\models\GuruUnit::deleteAll(['guru_id' => $this->id]);

            // Ambil array unit yang dicentang
            $unitYangDicontreng = array_unique(array_filter($this->unit_multi));

            // Pastikan "Unit Induk (Homebase)" wajib masuk ke dalam daftar mengajar
            if ($this->unit_id && !in_array($this->unit_id, $unitYangDicontreng)) {
                $unitYangDicontreng[] = $this->unit_id;
            }

            // Simpan satu per satu ke tabel jembatan
            foreach ($unitYangDicontreng as $uid) {
                $gu = new \common\models\GuruUnit();
                $gu->guru_id = $this->id;
                $gu->unit_id = (int)$uid;
                $gu->save(false);
            }
        });
    }
}