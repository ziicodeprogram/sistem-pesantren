<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "tagihan".
 *
 * @property int $id
 * @property int $santri_id
 * @property string $jenis_tagihan
 * @property float $nominal
 * @property string $jatuh_tempo
 * @property string|null $status_tagihan
 * @property string|null $keterangan
 * @property string $created_at
 *
 * @property Pembayaran[] $pembayarans
 */
class Tagihan extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const STATUS_TAGIHAN_BELUM_BAYAR = 'Belum Bayar';
    const STATUS_TAGIHAN_LUNAS = 'Lunas';
    const STATUS_TAGIHAN_CICILAN = 'Cicilan';

    const SCENARIO_INTERNAL = 'internal';

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $defaultAttrs = $scenarios[self::SCENARIO_DEFAULT] ?? [];
        $scenarios[self::SCENARIO_INTERNAL] = $defaultAttrs;
        // Restrict status_tagihan from default form mass-assignment so POST cannot forge 'Lunas'
        $scenarios[self::SCENARIO_DEFAULT] = array_map(function ($attr) {
            return $attr === 'status_tagihan' ? '!status_tagihan' : $attr;
        }, $defaultAttrs);
        return $scenarios;
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'tagihan';
    }

    /**
     * {@inheritdoc}
     */
    public function optimisticLock()
    {
        return 'lock_version';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['keterangan'], 'default', 'value' => null],
            [['status_tagihan'], 'default', 'value' => 'Belum Bayar'],
            [['lock_version'], 'default', 'value' => 0],
            [['santri_id', 'jenis_tagihan', 'nominal', 'jatuh_tempo'], 'required'],
            [['santri_id', 'lock_version'], 'integer'],
            [['nominal'], 'number', 'min' => 1],
            [['jatuh_tempo', 'created_at'], 'safe'],
            [['status_tagihan', 'keterangan'], 'string'],
            [['jenis_tagihan'], 'string', 'max' => 100],
            ['status_tagihan', 'in', 'range' => array_keys(self::optsStatusTagihan())],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'santri_id' => 'Santri ID',
            'jenis_tagihan' => 'Jenis Tagihan',
            'nominal' => 'Nominal',
            'jatuh_tempo' => 'Jatuh Tempo',
            'status_tagihan' => 'Status Tagihan',
            'keterangan' => 'Keterangan',
            'created_at' => 'Created At',
        ];
    }

    /**
     * Gets query for [[Pembayarans]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPembayarans()
    {
        return $this->hasMany(Pembayaran::class, ['tagihan_id' => 'id']);
    }


    /**
     * column status_tagihan ENUM value labels
     * @return string[]
     */
    public static function optsStatusTagihan()
    {
        return [
            self::STATUS_TAGIHAN_BELUM_BAYAR => 'Belum Bayar',
            self::STATUS_TAGIHAN_LUNAS => 'Lunas',
            self::STATUS_TAGIHAN_CICILAN => 'Cicilan',
        ];
    }

    /**
     * @return string
     */
    public function displayStatusTagihan()
    {
        return self::optsStatusTagihan()[$this->status_tagihan] ?? ($this->status_tagihan ?: '-');
    }

    /**
     * @return bool
     */
    public function isStatusTagihanBelumBayar()
    {
        return $this->status_tagihan === self::STATUS_TAGIHAN_BELUM_BAYAR;
    }

    public function setStatusTagihanToBelumBayar()
    {
        $this->status_tagihan = self::STATUS_TAGIHAN_BELUM_BAYAR;
    }

    /**
     * @return bool
     */
    public function isStatusTagihanLunas()
    {
        return $this->status_tagihan === self::STATUS_TAGIHAN_LUNAS;
    }

    public function setStatusTagihanToLunas()
    {
        $this->status_tagihan = self::STATUS_TAGIHAN_LUNAS;
    }

    /**
     * @return bool
     */
    public function isStatusTagihanCicilan()
    {
        return $this->status_tagihan === self::STATUS_TAGIHAN_CICILAN;
    }

    public function setStatusTagihanToCicilan()
    {
        $this->status_tagihan = self::STATUS_TAGIHAN_CICILAN;
    }

    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    /**
     * Menghitung total uang yang sudah berhasil dibayarkan untuk tagihan ini
     * @return float
     */
    public function getTotalTerbayar()
    {
        return (float) Pembayaran::find()
            ->where([
                'tagihan_id' => $this->id,
                'status_transaksi' => Pembayaran::STATUS_TRANSAKSI_SUCCESS
            ])
            ->sum('nominal_bayar') ?: 0;
    }

    /**
     * Menghitung sisa nominal tagihan yang belum terbayar
     * @return float
     */
    public function getSisaTagihan()
    {
        $sisa = (float) $this->nominal - $this->getTotalTerbayar();
        return max(0, $sisa);
    }

    /**
     * Menghitung persentase pembayaran yang sudah terselesaikan (0 - 100%)
     * @return int
     */
    public function getPersentaseTerbayar()
    {
        $nominal = (float) $this->nominal;
        if ($nominal <= 0) {
            return 100;
        }
        $persen = round(($this->getTotalTerbayar() / $nominal) * 100);
        return min(100, max(0, (int) $persen));
    }

    /**
     * Otomatis mengupdate status_tagihan berdasarkan total pembayaran sukses
     * - Terbayar = 0 -> 'Belum Bayar'
     * - Terbayar >= Nominal -> 'Lunas'
     * - Terbayar > 0 & Terbayar < Nominal -> 'Cicilan'
     * @param bool $save Simpan perubahan ke database
     * @return string
     */
    public function updateStatusBayar($save = true)
    {
        return Yii::$app->db->transaction(function () use ($save) {
            $terbayar = (float) $this->getTotalTerbayar();
            $nominal  = (float) $this->nominal;

            if ($terbayar <= 0) {
                $this->status_tagihan = self::STATUS_TAGIHAN_BELUM_BAYAR;
            } elseif ($terbayar >= $nominal) {
                $this->status_tagihan = self::STATUS_TAGIHAN_LUNAS;
            } else {
                $this->status_tagihan = self::STATUS_TAGIHAN_CICILAN;
            }

            if ($save) {
                $this->save(false);
            }

            return $this->status_tagihan;
        });
    }

    /**
     * Cek konsisten apakah jenis_tagihan merupakan Top-Up / Deposit Uang Saku.
     * @param string|null $jenis
     * @return bool
     */
    public static function isTopUpJenis(?string $jenis): bool
    {
        $j = strtolower(trim((string)$jenis));
        if ($j === '') {
            return false;
        }
        return strpos($j, 'top') !== false
            || strpos($j, 'saku') !== false
            || strpos($j, 'saldo') !== false
            || strpos($j, 'deposit') !== false;
    }

    /**
     * Mengambil seluruh riwayat pembayaran / cicilan yang telah sukses
     * @return Pembayaran[]
     */
    public function getRiwayatCicilan()
    {
        return Pembayaran::find()
            ->where([
                'tagihan_id' => $this->id,
                'status_transaksi' => Pembayaran::STATUS_TRANSAKSI_SUCCESS
            ])
            ->orderBy(['waktu_bayar' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }
}
