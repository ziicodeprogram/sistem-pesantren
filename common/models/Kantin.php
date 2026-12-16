<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model class for table "kantin".
 *
 * @property int $id
 * @property string $nama_kantin
 * @property string|null $penanggung_jawab
 * @property string|null $nomor_hp
 * @property string|null $lokasi
 * @property int|null $user_id
 * @property int|null $status_aktif
 * @property string|null $keterangan
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property User|null $user
 */
class Kantin extends \yii\db\ActiveRecord
{
    // Virtual attributes untuk form pembuatan akun kasir baru
    public $create_user_kasir = 1;
    public $kasir_username;
    public $kasir_password;
    public $kasir_email;
    public $reset_password;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'kantin';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * Self-healing: Pastikan schema tabel dan indeks tersedia otomatis di database
     */
    public static function find()
    {
        self::ensureSchema();
        return parent::find();
    }

    public static function getTableSchema()
    {
        self::ensureSchema();
        return parent::getTableSchema();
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
            [['nama_kantin'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['nama_kantin'], 'string', 'max' => 100],
            [['nama_kantin'], 'unique', 'message' => 'Nama kantin sudah digunakan.'],
            [['penanggung_jawab'], 'string', 'max' => 100],
            [['lokasi'], 'string', 'max' => 255],
            [['nomor_hp'], 'string', 'max' => 30],
            [['user_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['status_aktif'], 'default', 'value' => 1],
            [['keterangan'], 'string'],
            
            // Rules untuk virtual attributes form
            [['create_user_kasir'], 'boolean'],
            [['kasir_username'], 'string', 'max' => 50],
            [['kasir_password', 'reset_password'], 'string', 'min' => 8, 'max' => 100],
            [['kasir_email'], 'email'],
            ['kasir_username', 'match', 'pattern' => '/^[a-zA-Z0-9_-]+$/', 'message' => 'Username kasir hanya boleh huruf, angka, underscore, atau strip.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nama_kantin' => 'Nama Kantin',
            'penanggung_jawab' => 'Penanggung Jawab (PJ)',
            'nomor_hp' => 'Nomor HP / WhatsApp',
            'lokasi' => 'Lokasi Kantin',
            'user_id' => 'Akun Kasir',
            'status_aktif' => 'Status Operasional',
            'keterangan' => 'Catatan / Deskripsi',
            'create_user_kasir' => 'Buat Akun Kasir Otomatis',
            'kasir_username' => 'Username Kasir Baru',
            'kasir_password' => 'Password Kasir Baru',
            'kasir_email' => 'Email Kasir',
            'reset_password' => 'Ubah / Reset Password Kasir',
            'created_at' => 'Dibuat Pada',
            'updated_at' => 'Diperbarui Pada',
        ];
    }

    /**
     * Relasi ke Akun User Kasir
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Badge status aktif
     */
    public function getStatusBadge()
    {
        if ($this->status_aktif == 1) {
            return '<span class="badge bg-success text-white px-2 py-1"><i class="fas fa-check-circle me-1"></i> Aktif</span>';
        }
        return '<span class="badge bg-secondary text-white px-2 py-1"><i class="fas fa-pause-circle me-1"></i> Nonaktif</span>';
    }

    /**
     * Preload total omzet & jumlah transaksi untuk sekumpulan kantin dalam 1 query GROUP BY (anti 2N).
     *
     * @param int[] $kantinIds
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array<int, array{omzet: float, trx: int}>
     */
    public static function getStatsMap(array $kantinIds, $startDate = null, $endDate = null): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $kantinIds), static function ($v) {
            return $v > 0;
        })));
        if (empty($ids)) {
            return [];
        }

        $query = (new \yii\db\Query())
            ->select([
                'kantin_id',
                'total_omzet' => new \yii\db\Expression('COALESCE(SUM(nominal), 0)'),
                'total_trx' => new \yii\db\Expression('COUNT(*)'),
            ])
            ->from('riwayat_uang_saku')
            ->where(['jenis_transaksi' => 'Keluar', 'kantin_id' => $ids])
            ->groupBy('kantin_id');

        if ($startDate && $endDate) {
            $query->andWhere(['between', 'created_at', $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        $map = [];
        foreach ($query->all() as $row) {
            $map[(int)$row['kantin_id']] = [
                'omzet' => (float)$row['total_omzet'],
                'trx' => (int)$row['total_trx'],
            ];
        }
        return $map;
    }

    /**
     * Menghitung total omzet pendapatan transaksi belanja santri di kantin ini
     */
    public function getOmzetTotal($startDate = null, $endDate = null)
    {
        $query = (new \yii\db\Query())
            ->from('riwayat_uang_saku')
            ->where(['jenis_transaksi' => 'Keluar', 'kantin_id' => $this->id]);

        if ($startDate && $endDate) {
            $query->andWhere(['between', 'created_at', $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        return (float)($query->sum('nominal') ?: 0);
    }

    /**
     * Menghitung total transaksi santri
     */
    public function getTotalTransaksi($startDate = null, $endDate = null)
    {
        $query = (new \yii\db\Query())
            ->from('riwayat_uang_saku')
            ->where(['jenis_transaksi' => 'Keluar', 'kantin_id' => $this->id]);

        if ($startDate && $endDate) {
            $query->andWhere(['between', 'created_at', $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        return (int)($query->count() ?: 0);
    }

    /**
     * Menghitung total dana yang sudah dicairkan oleh Bendahara untuk kantin ini
     */
    public function getTotalPencairan($startDate = null, $endDate = null)
    {
        try {
            $schema = Yii::$app->db->getTableSchema('pencairan_dana', true);
            if ($schema !== null && isset($schema->columns['kantin_id'])) {
                $query = (new \yii\db\Query())
                    ->from('pencairan_dana')
                    ->where(['kantin_id' => $this->id, 'status' => 'Disetujui']);
                if ($startDate && $endDate) {
                    $col = isset($schema->columns['tanggal']) ? 'tanggal' : 'created_at';
                    $query->andWhere(['between', $col, $startDate, $endDate]);
                }
                return (float)($query->sum('nominal') ?: 0);
            }
        } catch (\Throwable $e) {
            Yii::error('Gagal hitung pencairan_dana kantin: ' . $e->getMessage(), __METHOD__);
        }

        $query = (new \yii\db\Query())
            ->from('distribusi_dana')
            ->where(['kategori_unit' => $this->nama_kantin]);

        if ($startDate && $endDate) {
            $query->andWhere(['between', 'tanggal', $startDate, $endDate]);
        }

        return (float)($query->sum('nominal') ?: 0);
    }

    /**
     * Menghitung sisa saldo yang belum dicairkan oleh Bendahara
     */
    public function getSisaSaldo($startDate = null, $endDate = null)
    {
        return $this->getOmzetTotal($startDate, $endDate) - $this->getTotalPencairan($startDate, $endDate);
    }

    /**
     * Ambil 10 transaksi santri terakhir di kantin ini
     */
    public function getRecentTransactions($limit = 10)
    {
        $query = RiwayatUangSaku::find()
            ->where(['jenis_transaksi' => 'Keluar', 'kantin_id' => $this->id]);

        return $query->orderBy(['id' => SORT_DESC])->limit($limit)->all();
    }
}
