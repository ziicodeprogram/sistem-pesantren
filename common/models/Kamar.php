<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model Kamar Asrama Santri
 *
 * @property int $id
 * @property string $nama_kamar
 * @property string $gedung_komplek
 * @property int $kapasitas
 * @property string $jenis_kelamin
 * @property string|null $wali_kamar
 * @property string|null $lantai
 * @property string|null $keterangan
 * @property int $status_aktif
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 */
class Kamar extends \yii\db\ActiveRecord
{
    public function init()
    {
        parent::init();
        self::ensureSchema();
    }

    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'kamar';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nama_kamar', 'gedung_komplek'], 'required', 'message' => '{attribute} tidak boleh kosong.'],
            [['kapasitas', 'status_aktif', 'created_by'], 'integer'],
            [['kapasitas'], 'default', 'value' => 10],
            [['kapasitas'], 'compare', 'compareValue' => 1, 'operator' => '>=', 'message' => 'Kapasitas minimal 1 santri.'],
            [['keterangan'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['nama_kamar', 'gedung_komplek', 'wali_kamar'], 'string', 'max' => 100],
            [['lantai'], 'string', 'max' => 50],
            [['jenis_kelamin'], 'string', 'max' => 1],
            ['jenis_kelamin', 'in', 'range' => ['L', 'P']],
            ['status_aktif', 'default', 'value' => 1],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nama_kamar' => 'Nama / Nomor Kamar',
            'gedung_komplek' => 'Gedung / Komplek Asrama',
            'kapasitas' => 'Kapasitas Ranjang (Santri)',
            'jenis_kelamin' => 'Penghuni (Putra / Putri)',
            'wali_kamar' => 'Wali Kamar / Pembina Asrama',
            'lantai' => 'Lantai / Blok',
            'keterangan' => 'Fasilitas & Catatan Kamar',
            'status_aktif' => 'Status Kamar',
            'created_at' => 'Waktu Dibuat',
            'updated_at' => 'Terakhir Diubah',
            'created_by' => 'Dibuat Oleh',
        ];
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $now = date('Y-m-d H:i:s');
            if ($insert) {
                $this->created_at = $now;
                if (empty($this->created_by) && Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest) {
                    $this->created_by = Yii::$app->user->id;
                }
            }
            $this->updated_at = $now;
            return true;
        }
        return false;
    }

    /**
     * Relasi ke santri penghuni kamar ini
     */
    public function getSantris()
    {
        return $this->hasMany(Santri::class, ['kamar_id' => 'id'])
            ->andOnCondition(['status_aktif' => 1])
            ->orderBy(['nama_lengkap' => SORT_ASC]);
    }

    public function getJumlahTerisi()
    {
        return (int)Santri::find()
            ->where(['status_aktif' => 1])
            ->andWhere([
                'or',
                ['kamar_id' => $this->id],
                ['and', ['kamar_id' => null], ['kamar' => $this->nama_kamar], ['komplek' => $this->gedung_komplek]]
            ])
            ->count();
    }

    public function getSisaKapasitas()
    {
        $sisa = (int)$this->kapasitas - $this->getJumlahTerisi();
        return $sisa > 0 ? $sisa : 0;
    }

    public function getPersentaseTerisi()
    {
        $kapasitas = (int)$this->kapasitas;
        if ($kapasitas <= 0) return 0;
        return round(($this->getJumlahTerisi() / $kapasitas) * 100);
    }

    public function getGenderBadge()
    {
        if ($this->jenis_kelamin === 'P') {
            return '<span class="badge text-white px-2 py-1" style="background:#ec4899 !important;"><i class="fas fa-female me-1"></i> Putri (Akhwat)</span>';
        }
        return '<span class="badge bg-primary text-white px-2 py-1"><i class="fas fa-male me-1"></i> Putra (Ikhwan)</span>';
    }

    public function getKapasitasBadge()
    {
        $terisi = $this->getJumlahTerisi();
        $kapasitas = (int)$this->kapasitas;

        if ($terisi >= $kapasitas) {
            return '<span class="badge bg-danger text-white px-2 py-1"><i class="fas fa-bed me-1"></i> Penuh (' . $terisi . '/' . $kapasitas . ')</span>';
        } elseif ($terisi >= (0.8 * $kapasitas)) {
            return '<span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-bed me-1"></i> Hampir Penuh (' . $terisi . '/' . $kapasitas . ')</span>';
        }
        return '<span class="badge bg-success text-white px-2 py-1"><i class="fas fa-bed me-1"></i> ' . ($kapasitas - $terisi) . ' Bed Kosong (' . $terisi . '/' . $kapasitas . ')</span>';
    }

    public function getProgressBarHtml()
    {
        $persen = $this->getPersentaseTerisi();
        $bg = 'bg-success';
        if ($persen >= 100) $bg = 'bg-danger';
        elseif ($persen >= 80) $bg = 'bg-warning';

        return '
            <div class="progress" style="height: 8px; border-radius: 6px; background-color: #e2e8f0;">
                <div class="progress-bar ' . $bg . '" role="progressbar" style="width: ' . min(100, $persen) . '%;" aria-valuenow="' . $persen . '" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
        ';
    }

    /**
     * Mengembalikan daftar dropdown kamar terstruktur
     * @return array [id => 'Kamar 101 (Gedung A - Putra)']
     */
    public static function getDropdownList()
    {
        self::ensureSchema();
        $kamars = self::find()->where(['status_aktif' => 1])->orderBy(['gedung_komplek' => SORT_ASC, 'nama_kamar' => SORT_ASC])->all();
        $list = [];
        foreach ($kamars as $k) {
            $gender = ($k->jenis_kelamin === 'P') ? 'Putri' : 'Putra';
            $list[$k->id] = $k->nama_kamar . ' (' . $k->gedung_komplek . ' - ' . $gender . ')';
        }
        return $list;
    }

    /**
     * Mengembalikan peta detail kamar untuk sinkronisasi otomatis JS
     * @return array [id => ['nama' => 'Kamar 101', 'komplek' => 'Gedung A', 'gender' => 'L']]
     */
    public static function getDropdownMap()
    {
        self::ensureSchema();
        $kamars = self::find()->where(['status_aktif' => 1])->orderBy(['gedung_komplek' => SORT_ASC, 'nama_kamar' => SORT_ASC])->all();
        $map = [];
        foreach ($kamars as $k) {
            $map[$k->id] = [
                'nama' => $k->nama_kamar,
                'komplek' => $k->gedung_komplek,
                'gender' => $k->jenis_kelamin,
            ];
        }
        return $map;
    }
}
