<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "kelas_santri".
 */
class KelasSantri extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'kelas_santri';
    }

    public function rules()
    {
        return [
            [['kelas_id', 'santri_id'], 'required'],
            [['kelas_id', 'santri_id'], 'integer'],
            [['tanggal_masuk'], 'safe'],
            [['kelas_id', 'santri_id'], 'unique', 'targetAttribute' => ['kelas_id', 'santri_id'], 'message' => 'Santri ini sudah terdaftar di kelas ini!']
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'kelas_id' => 'Kelas',
            'santri_id' => 'Nama Santri',
            'tanggal_masuk' => 'Tanggal Masuk',
        ];
    }

    public function getKelas()
    {
        return $this->hasOne(Kelas::className(), ['id' => 'kelas_id']);
    }

    public function getSantri()
    {
        return $this->hasOne(Santri::className(), ['id' => 'santri_id']);
    }

    /**
     * GERBANG VALIDASI: Mencegah tabrakan dan salah kamar unit
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            $santri = Santri::findOne($this->santri_id);
            $kelas = Kelas::findOne($this->kelas_id);
            
            if ($santri && $kelas) {
                $pesantrenUnitId = User::resolvePesantrenUnitId();
                if ((int)$kelas->unit_id === $pesantrenUnitId) {
                    // JIKA KELAS MADIN: Bebas lintas unit, tapi tidak boleh double kelas Madin lain
                    $cekMadin = Self::find()
                        ->joinWith('kelas')
                        ->where(['santri_id' => $this->santri_id, 'kelas.unit_id' => $pesantrenUnitId])
                        ->andWhere(['!=', 'kelas_id', $this->kelas_id])
                        ->exists();
                        
                    if ($cekMadin) {
                        $this->addError('santri_id', 'Santri ini sudah terdaftar di Kelas Madin yang lain!');
                        return false;
                    }
                } else {
                    // JIKA KELAS FORMAL (MTs, MA, MI, dll):
                    // 1. Wajib hukumnya Unit Santri COCOK dengan Unit Kelas
                    if ($santri->unit_id != $kelas->unit_id) {
                        $this->addError('santri_id', 'Gagal! Santri ini berasal dari unit pendidikan yang berbeda dengan kelas ini.');
                        return false;
                    }
                    
                    // 2. Tidak boleh terdaftar di dua kelas formal secara bersamaan
                    $cekFormal = Self::find()
                        ->joinWith('kelas')
                        ->where(['santri_id' => $this->santri_id])
                        ->andWhere(['!=', 'kelas.unit_id', $pesantrenUnitId])
                        ->andWhere(['!=', 'kelas_id', $this->kelas_id])
                        ->exists();
                        
                    if ($cekFormal) {
                        $this->addError('santri_id', 'Santri ini sudah memiliki kelas formal utama!');
                        return false;
                    }
                }
            }
            return true;
        }
        return false;
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($insert && empty($this->tanggal_masuk)) {
                $this->tanggal_masuk = date('Y-m-d');
            }
            return true;
        }
        return false;
    }

    /**
     * SINKRONISASI OTOMATIS: Update ke tabel Santri setelah data berhasil disimpan
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        
        $santri = Santri::findOne($this->santri_id);
        $kelas = $this->kelas;
        
        if ($santri && $kelas) {
            $pesantrenUnitId = User::resolvePesantrenUnitId();
            if ((int)$kelas->unit_id === $pesantrenUnitId) {
                // Jika kelas Madin, isi kolom kelas_madin_id di tabel santri
                $santri->kelas_madin_id = $this->kelas_id;
            } else {
                // Jika kelas formal (MTs/MA), isi kolom kelas_id di tabel santri
                $santri->kelas_id = $this->kelas_id;
            }
            $santri->save(false); // Tembuskan tanpa validasi ulang karena data sudah steril
        }
    }

    /**
     * SINKRONISASI OTOMATIS SAAT DIHAPUS: Kembalikan nilai di tabel santri menjadi NULL
     */
    public function afterDelete()
    {
        parent::afterDelete();
        
        $santri = Santri::findOne($this->santri_id);
        $kelas = $this->kelas;
        
        if ($santri && $kelas) {
            $changed = false;
            $pesantrenUnitId = User::resolvePesantrenUnitId();
            if ((int)$kelas->unit_id === $pesantrenUnitId) {
                if ((int)$santri->kelas_madin_id === (int)$this->kelas_id) {
                    $santri->kelas_madin_id = null;
                    $changed = true;
                }
            } else {
                if ((int)$santri->kelas_id === (int)$this->kelas_id) {
                    $santri->kelas_id = null;
                    $changed = true;
                }
            }
            if ($changed) {
                $santri->save(false);
            }
        }
    }
}