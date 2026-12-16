<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Model class for table "pesan_pengaduan"
 *
 * @property int $id
 * @property string $nama
 * @property string $email
 * @property string|null $whatsapp
 * @property string $subjek
 * @property string $pesan
 * @property string $status
 * @property string|null $catatan_balasan
 * @property int|null $dibalas_oleh
 * @property string|null $dibalas_pada
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string $created_at
 *
 * @property User $petugasBalas
 */
class PesanPengaduan extends ActiveRecord
{
    const STATUS_BARU = 'Baru';
    const STATUS_DIBACA = 'Dibaca';
    const STATUS_DIBALAS = 'Dibalas';
    const STATUS_ARSIP = 'Arsip';

    public static function tableName()
    {
        return 'pesan_pengaduan';
    }

    /**
     * {@inheritdoc}
     */
    public static function find()
    {
        self::ensureTableSchema();
        return parent::find();
    }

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

    public function rules()
    {
        return [
            [['nama', 'email', 'subjek', 'pesan'], 'required'],
            [['email'], 'email'],
            [['pesan'], 'string'],
            [['created_at'], 'safe'],
            [['nama', 'email', 'subjek'], 'string', 'max' => 255],
            [['whatsapp'], 'string', 'max' => 50],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nama' => 'Nama Pengirim',
            'email' => 'Alamat Email',
            'whatsapp' => 'Nomor WhatsApp / HP',
            'subjek' => 'Subjek / Perihal',
            'pesan' => 'Isi Pesan / Pertanyaan',
            'status' => 'Status Pesan',
            'catatan_balasan' => 'Catatan Tindak Lanjut / Balasan',
            'dibalas_oleh' => 'Dibalas Oleh',
            'dibalas_pada' => 'Waktu Dibalas',
            'ip_address' => 'Alamat IP',
            'user_agent' => 'Perangkat / Browser',
            'created_at' => 'Waktu Masuk',
        ];
    }

    public function getPetugasBalas()
    {
        return $this->hasOne(User::class, ['id' => 'dibalas_oleh']);
    }

    public function getStatusBadge()
    {
        switch ($this->status) {
            case self::STATUS_BARU:
                return '<span class="badge badge-warning text-dark px-2.5 py-1.5 rounded-pill font-weight-bold shadow-sm"><i class="fas fa-envelope mr-1"></i> Baru</span>';
            case self::STATUS_DIBACA:
                return '<span class="badge badge-info px-2.5 py-1.5 rounded-pill font-weight-bold shadow-sm"><i class="fas fa-envelope-open mr-1"></i> Dibaca</span>';
            case self::STATUS_DIBALAS:
                return '<span class="badge badge-success px-2.5 py-1.5 rounded-pill font-weight-bold shadow-sm"><i class="fas fa-reply mr-1"></i> Dibalas</span>';
            case self::STATUS_ARSIP:
                return '<span class="badge badge-secondary px-2.5 py-1.5 rounded-pill font-weight-bold"><i class="fas fa-archive mr-1"></i> Arsip</span>';
            default:
                return '<span class="badge badge-light border px-2 py-1 rounded-pill">' . htmlspecialchars($this->status) . '</span>';
        }
    }

    public function getWhatsappUrl()
    {
        if (empty($this->whatsapp)) {
            return null;
        }
        $clean = \common\components\WhatsappHelper::normalizePhone((string)$this->whatsapp);
        if (!$clean) {
            return null;
        }

        $nama = trim($this->nama);
        $subjek = trim($this->subjek);
        $brandFull = User::getPesantrenBrand()['full'] ?? 'Pondok Pesantren Darul Hikmah Kyai Abdan';
        $text = "Assalamu'alaikum Wr. Wb. Yth. Bpk/Ibu *{$nama}*,\n\n"
              . "Kami dari Sekretariat {$brandFull}, menanggapi pesan/pertanyaan Anda di website perihal *\"{$subjek}\"*:\n\n";

        return 'https://wa.me/' . $clean . '?text=' . rawurlencode($text);
    }

    public static function getUnreadCount()
    {
        try {
            return (int)self::find()->where(['status' => self::STATUS_BARU])->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
