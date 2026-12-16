<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "riwayat_uang_saku".
 *
 * @property int $id
 * @property int $santri_id
 * @property int|null $kantin_id
 * @property string $jenis_transaksi
 * @property int $nominal
 * @property string $keterangan
 * @property string $created_at
 *
 * @property Santri $santri
 * @property Kantin $kantin
 */
class RiwayatUangSaku extends \yii\db\ActiveRecord
{
    /**
     * ENUM field values
     */
    const JENIS_TRANSAKSI_MASUK = 'Masuk';
    const JENIS_TRANSAKSI_KELUAR = 'Keluar';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'riwayat_uang_saku';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['santri_id', 'jenis_transaksi', 'nominal', 'keterangan', 'created_at'], 'required'],
            [['santri_id', 'kantin_id'], 'integer'],
            [['nominal'], 'integer', 'min' => 1],
            [['jenis_transaksi'], 'string'],
            [['created_at'], 'safe'],
            [['keterangan'], 'string', 'max' => 255],
            ['jenis_transaksi', 'in', 'range' => array_keys(self::optsJenisTransaksi())],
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
            'kantin_id' => 'Kantin',
            'jenis_transaksi' => 'Jenis Transaksi',
            'nominal' => 'Nominal',
            'keterangan' => 'Keterangan',
            'created_at' => 'Waktu Transaksi',
        ];
    }

    /**
     * Relasi ke data Santri
     * @return \yii\db\ActiveQuery
     */
    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    /**
     * Relasi ke data Kantin
     * @return \yii\db\ActiveQuery
     */
    public function getKantin()
    {
        return $this->hasOne(Kantin::class, ['id' => 'kantin_id']);
    }

    /**
     * column jenis_transaksi ENUM value labels
     * @return string[]
     */
    public static function optsJenisTransaksi()
    {
        return [
            self::JENIS_TRANSAKSI_MASUK => 'Masuk',
            self::JENIS_TRANSAKSI_KELUAR => 'Keluar',
        ];
    }

    /**
     * @return string
     */
    public function displayJenisTransaksi()
    {
        return self::optsJenisTransaksi()[$this->jenis_transaksi] ?? $this->jenis_transaksi;
    }

    /**
     * @return bool
     */
    public function isJenisTransaksiMasuk()
    {
        return $this->jenis_transaksi === self::JENIS_TRANSAKSI_MASUK;
    }

    public function setJenisTransaksiToMasuk()
    {
        $this->jenis_transaksi = self::JENIS_TRANSAKSI_MASUK;
    }

    /**
     * @return bool
     */
    public function isJenisTransaksiKeluar()
    {
        return $this->jenis_transaksi === self::JENIS_TRANSAKSI_KELUAR;
    }

    public function setJenisTransaksiToKeluar()
    {
        $this->jenis_transaksi = self::JENIS_TRANSAKSI_KELUAR;
    }
}
