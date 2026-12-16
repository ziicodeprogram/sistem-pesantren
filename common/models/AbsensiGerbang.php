<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Model untuk tabel `absensi_gerbang` (Absensi Gerbang Sekolah: Masuk & Pulang Harian).
 *
 * @property int $id
 * @property int $santri_id
 * @property int|null $unit_id
 * @property string $tanggal
 * @property string|null $jam_masuk
 * @property string|null $status_masuk
 * @property string|null $jam_pulang
 * @property string|null $status_pulang
 * @property int|null $petugas_id
 * @property string|null $catatan
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Santri $santri
 * @property UnitPendidikan $unit
 * @property User $petugas
 */
class AbsensiGerbang extends ActiveRecord
{
    const STATUS_HADIR = 'Hadir';
    const STATUS_TERLAMBAT = 'Terlambat';
    const STATUS_PULANG = 'Pulang';
    const STATUS_PULANG_AWAL = 'Pulang Awal';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%absensi_gerbang}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['santri_id', 'tanggal'], 'required'],
            [['santri_id', 'unit_id', 'petugas_id'], 'integer'],
            [['tanggal'], 'date', 'format' => 'php:Y-m-d'],
            [['jam_masuk', 'jam_pulang', 'created_at', 'updated_at'], 'safe'],
            [['status_masuk'], 'in', 'range' => [self::STATUS_HADIR, self::STATUS_TERLAMBAT], 'skipOnEmpty' => true],
            [['status_pulang'], 'in', 'range' => [self::STATUS_PULANG, self::STATUS_PULANG_AWAL], 'skipOnEmpty' => true],
            [['catatan'], 'string', 'max' => 255],
            [
                ['santri_id', 'tanggal'],
                'unique',
                'targetAttribute' => ['santri_id', 'tanggal'],
                'message' => 'Absensi gerbang santri untuk tanggal tersebut sudah tercatat.',
            ],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'santri_id' => 'Santri',
            'unit_id' => 'Unit Pendidikan',
            'tanggal' => 'Tanggal',
            'jam_masuk' => 'Jam Masuk',
            'status_masuk' => 'Status Masuk',
            'jam_pulang' => 'Jam Pulang',
            'status_pulang' => 'Status Pulang',
            'petugas_id' => 'Petugas',
            'catatan' => 'Catatan',
            'created_at' => 'Dibuat Pada',
            'updated_at' => 'Diperbarui Pada',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        date_default_timezone_set('Asia/Jakarta');
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        if ($insert) {
            $this->created_at = $now;
        }
        $this->updated_at = $now;
        return true;
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPetugas()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_id']);
    }
}
