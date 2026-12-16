<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "pembayaran".
 *
 * @property int $id
 * @property int $tagihan_id
 * @property string $order_id
 * @property float $nominal_bayar
 * @property string|null $metode_pembayaran
 * @property string|null $status_transaksi
 * @property string|null $waktu_bayar
 * @property string|null $url_pembayaran
 * @property string $created_at
 *
 * @property Tagihan $tagihan
 */
class Pembayaran extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const STATUS_TRANSAKSI_PENDING = 'Pending';
    const STATUS_TRANSAKSI_SUCCESS = 'Success';
    const STATUS_TRANSAKSI_FAILED = 'Failed';
    const STATUS_TRANSAKSI_EXPIRED = 'Expired';
    const STATUS_TRANSAKSI_CANCELED = 'Canceled';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'pembayaran';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['metode_pembayaran', 'waktu_bayar', 'url_pembayaran'], 'default', 'value' => null],
            [['status_transaksi'], 'default', 'value' => 'Pending'],
            [['tagihan_id', 'order_id', 'nominal_bayar'], 'required'],
            [['tagihan_id'], 'integer'],
            [['nominal_bayar'], 'number', 'min' => 1],
            [['status_transaksi', 'url_pembayaran'], 'string'],
            [['waktu_bayar', 'created_at'], 'safe'],
            [['order_id', 'metode_pembayaran'], 'string', 'max' => 50],
            ['status_transaksi', 'in', 'range' => array_keys(self::optsStatusTransaksi())],
            [['tagihan_id'], 'exist', 'skipOnError' => true, 'targetClass' => Tagihan::class, 'targetAttribute' => ['tagihan_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'tagihan_id' => 'Tagihan ID',
            'order_id' => 'Order ID',
            'nominal_bayar' => 'Nominal Bayar',
            'metode_pembayaran' => 'Metode Pembayaran',
            'status_transaksi' => 'Status Transaksi',
            'waktu_bayar' => 'Waktu Bayar',
            'url_pembayaran' => 'Url Pembayaran',
            'created_at' => 'Created At',
        ];
    }

    /**
     * Gets query for [[Tagihan]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTagihan()
    {
        return $this->hasOne(Tagihan::class, ['id' => 'tagihan_id']);
    }


    /**
     * column status_transaksi ENUM value labels
     * @return string[]
     */
    public static function optsStatusTransaksi()
    {
        return [
            self::STATUS_TRANSAKSI_PENDING => 'Pending',
            self::STATUS_TRANSAKSI_SUCCESS => 'Success',
            self::STATUS_TRANSAKSI_FAILED => 'Failed',
            self::STATUS_TRANSAKSI_EXPIRED => 'Expired',
            self::STATUS_TRANSAKSI_CANCELED => 'Canceled',
        ];
    }

    /**
     * @return string
     */
    public function displayStatusTransaksi()
    {
        return self::optsStatusTransaksi()[$this->status_transaksi] ?? ($this->status_transaksi ?: 'Pending');
    }

    /**
     * @return bool
     */
    public function isStatusTransaksiPending()
    {
        return $this->status_transaksi === self::STATUS_TRANSAKSI_PENDING;
    }

    public function setStatusTransaksiToPending()
    {
        $this->status_transaksi = self::STATUS_TRANSAKSI_PENDING;
    }

    /**
     * @return bool
     */
    public function isStatusTransaksiSuccess()
    {
        return $this->status_transaksi === self::STATUS_TRANSAKSI_SUCCESS;
    }

    public function setStatusTransaksiToSuccess()
    {
        $this->status_transaksi = self::STATUS_TRANSAKSI_SUCCESS;
    }

    /**
     * @return bool
     */
    public function isStatusTransaksiCanceled()
    {
        return $this->status_transaksi === self::STATUS_TRANSAKSI_CANCELED;
    }

    public function setStatusTransaksiToCanceled()
    {
        $this->status_transaksi = self::STATUS_TRANSAKSI_CANCELED;
    }

    public function isStatusTransaksiFailed()
    {
        return $this->status_transaksi === self::STATUS_TRANSAKSI_FAILED;
    }

    public function setStatusTransaksiToFailed()
    {
        $this->status_transaksi = self::STATUS_TRANSAKSI_FAILED;
    }

    /**
     * @return bool
     */
    public function isStatusTransaksiExpired()
    {
        return $this->status_transaksi === self::STATUS_TRANSAKSI_EXPIRED;
    }

    public function setStatusTransaksiToExpired()
    {
        $this->status_transaksi = self::STATUS_TRANSAKSI_EXPIRED;
    }
}
