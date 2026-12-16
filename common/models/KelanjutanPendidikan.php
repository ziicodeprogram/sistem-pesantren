<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Model KelanjutanPendidikan
 * Menyimpan transaksi & status kelanjutan pendidikan santri per tahun ajaran.
 *
 * @property int $id
 * @property int $santri_id
 * @property int|null $unit_asal_id
 * @property int|null $kelas_asal_id
 * @property string|null $jenjang_asal
 * @property string|null $nama_kelas_asal
 * @property int|null $tahun_akademik_asal_id
 * @property string $tahun_ajaran_asal
 * @property string $status_kelanjutan
 * @property int|null $unit_tujuan_id
 * @property int|null $tahun_akademik_tujuan_id
 * @property string|null $tahun_ajaran_tujuan
 * @property string|null $jenjang_tujuan
 * @property int|null $kelas_tujuan_id
 * @property string|null $sekolah_tujuan_luar
 * @property string|null $alasan_keterangan
 * @property int|null $ppdb_id
 * @property string|null $riwayat_aktivitas
 * @property int|null $diproses_oleh
 * @property int|null $diproses_pada
 * @property int $created_at
 * @property int $updated_at
 */
class KelanjutanPendidikan extends ActiveRecord
{
    const STATUS_BELUM_DIPROSES           = 'belum_diproses';
    const STATUS_MENUNGGU_KONFIRMASI      = 'menunggu_konfirmasi';
    const STATUS_MELANJUTKAN_DALAM        = 'melanjutkan_dalam_yayasan';
    const STATUS_MELANJUTKAN_LUAR         = 'melanjutkan_luar_yayasan';
    const STATUS_TIDAK_MELANJUTKAN_ALUMNI = 'tidak_melanjutkan_alumni';

    public static function tableName()
    {
        return '{{%kelanjutan_pendidikan}}';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules()
    {
        return [
            [['santri_id', 'tahun_ajaran_asal', 'status_kelanjutan'], 'required'],
            [[
                'santri_id', 'unit_asal_id', 'kelas_asal_id', 'tahun_akademik_asal_id',
                'unit_tujuan_id', 'tahun_akademik_tujuan_id', 'kelas_tujuan_id',
                'ppdb_id', 'diproses_oleh', 'diproses_pada', 'created_at', 'updated_at',
            ], 'integer'],
            [['alasan_keterangan', 'riwayat_aktivitas'], 'string'],
            [['tahun_ajaran_asal', 'tahun_ajaran_tujuan'], 'string', 'max' => 30],
            [['status_kelanjutan'], 'string', 'max' => 40],
            [['jenjang_asal', 'jenjang_tujuan'], 'string', 'max' => 50],
            [['nama_kelas_asal'], 'string', 'max' => 100],
            [['sekolah_tujuan_luar'], 'string', 'max' => 150],
            [['status_kelanjutan'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['santri_id', 'tahun_ajaran_asal'], 'unique', 'targetAttribute' => ['santri_id', 'tahun_ajaran_asal'], 'message' => 'Santri ini sudah memiliki catatan kelanjutan pendidikan untuk tahun ajaran tersebut.'],
        ];
    }

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_BELUM_DIPROSES           => 'Belum Diproses',
            self::STATUS_MENUNGGU_KONFIRMASI      => 'Menunggu Konfirmasi',
            self::STATUS_MELANJUTKAN_DALAM        => 'Melanjutkan Dalam Yayasan',
            self::STATUS_MELANJUTKAN_LUAR         => 'Melanjutkan Ke Luar Yayasan',
            self::STATUS_TIDAK_MELANJUTKAN_ALUMNI => 'Tidak Melanjutkan / Alumni',
        ];
    }

    public static function getStatusBadgeClass(string $status): string
    {
        switch ($status) {
            case self::STATUS_MELANJUTKAN_DALAM:
                return 'badge-success bg-success text-white';
            case self::STATUS_MENUNGGU_KONFIRMASI:
                return 'badge-warning bg-warning text-dark';
            case self::STATUS_MELANJUTKAN_LUAR:
                return 'badge-info bg-info text-white';
            case self::STATUS_TIDAK_MELANJUTKAN_ALUMNI:
                return 'badge-secondary bg-secondary text-white';
            case self::STATUS_BELUM_DIPROSES:
            default:
                return 'badge-light bg-light text-dark border';
        }
    }

    public function getStatusLabel(): string
    {
        return self::getStatusOptions()[$this->status_kelanjutan] ?? 'Belum Diproses';
    }

    public function isFinalized(): bool
    {
        return in_array($this->status_kelanjutan, [
            self::STATUS_MELANJUTKAN_DALAM,
            self::STATUS_MELANJUTKAN_LUAR,
            self::STATUS_TIDAK_MELANJUTKAN_ALUMNI,
        ], true);
    }

    public function getActivityLogList(): array
    {
        if (empty($this->riwayat_aktivitas)) {
            return [];
        }
        $decoded = json_decode($this->riwayat_aktivitas, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function appendActivityLog(User $actor, string $aksi, string $ringkasan): void
    {
        $list = $this->getActivityLogList();
        $list[] = [
            'waktu'     => date('Y-m-d H:i:s'),
            'user_id'   => (int)$actor->id,
            'username'  => (string)$actor->username,
            'role'      => (string)$actor->role,
            'aksi'      => $aksi,
            'ringkasan' => $ringkasan,
        ];
        $this->riwayat_aktivitas = json_encode($list, JSON_UNESCAPED_UNICODE);
    }

    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    public function getUnitAsal()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_asal_id']);
    }

    public function getUnitTujuan()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_tujuan_id']);
    }

    public function getKelasAsal()
    {
        return $this->hasOne(Kelas::class, ['id' => 'kelas_asal_id']);
    }

    public function getKelasTujuan()
    {
        return $this->hasOne(Kelas::class, ['id' => 'kelas_tujuan_id']);
    }

    public function getTahunAkademikAsal()
    {
        return $this->hasOne(TahunAkademik::class, ['id' => 'tahun_akademik_asal_id']);
    }

    public function getTahunAkademikTujuan()
    {
        return $this->hasOne(TahunAkademik::class, ['id' => 'tahun_akademik_tujuan_id']);
    }

    public function getPpdb()
    {
        return $this->hasOne(PendaftaranPpdb::class, ['id' => 'ppdb_id']);
    }

    public function getProcessor()
    {
        return $this->hasOne(User::class, ['id' => 'diproses_oleh']);
    }
}
