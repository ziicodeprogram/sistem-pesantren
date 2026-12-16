<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Model class for table "internal_chat"
 *
 * @property int $id
 * @property int $sender_id
 * @property int|null $receiver_id
 * @property string $pesan
 * @property string|null $lampiran
 * @property int $is_read
 * @property string|null $read_at
 * @property string $created_at
 *
 * @property User $sender
 * @property User $receiver
 */
class InternalChat extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'internal_chat';
    }

    /**
     * {@inheritdoc}
     */
    public static function find()
    {
        self::ensureTableSchema();
        return parent::find();
    }

    /**
     * Self-healing: Pastikan tabel internal_chat dan indeks tersedia otomatis
     */
    public static function getTableSchema()
    {
        self::ensureTableSchema();
        return parent::getTableSchema();
    }

    public static function ensureTableSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['sender_id', 'pesan'], 'required'],
            [['sender_id', 'receiver_id', 'is_read'], 'integer'],
            [['pesan'], 'string'],
            [['read_at', 'created_at'], 'safe'],
            [['lampiran'], 'string', 'max' => 255],
            ['is_read', 'default', 'value' => 0],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'sender_id' => 'Pengirim',
            'receiver_id' => 'Penerima',
            'pesan' => 'Isi Pesan',
            'lampiran' => 'Lampiran',
            'is_read' => 'Sudah Dibaca',
            'read_at' => 'Waktu Dibaca',
            'created_at' => 'Waktu Kirim',
        ];
    }

    public function getSender()
    {
        return $this->hasOne(User::class, ['id' => 'sender_id']);
    }

    public function getReceiver()
    {
        return $this->hasOne(User::class, ['id' => 'receiver_id']);
    }

    /**
     * Menghitung total pesan belum dibaca untuk user tertentu
     */
    public static function getUnreadCountForUser($userId)
    {
        try {
            return (int)self::find()
                ->where(['receiver_id' => $userId, 'is_read' => 0])
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Menghitung pesan belum dibaca dari kontak tertentu
     */
    public static function getUnreadCountFromContact($userId, $contactId)
    {
        try {
            return (int)self::find()
                ->where(['sender_id' => $contactId, 'receiver_id' => $userId, 'is_read' => 0])
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Format waktu pesan yang ramah pengguna
     */
    public function getFormattedTime()
    {
        $time = strtotime($this->created_at);
        $today = strtotime(date('Y-m-d'));
        $msgDate = strtotime(date('Y-m-d', $time));

        if ($msgDate === $today) {
            return date('H:i', $time);
        } elseif ($msgDate === ($today - 86400)) {
            return 'Kemarin ' . date('H:i', $time);
        } else {
            return date('d/m/y H:i', $time);
        }
    }
}
