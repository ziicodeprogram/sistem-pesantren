<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Model SantriRiwayatPendidikan
 * Menyimpan riwayat enrollment / jejak pendidikan santri lintas unit & tahun ajaran
 * tanpa pernah menggandakan identitas santri maupun menghapus riwayat lama.
 *
 * @property int $id
 * @property int $santri_id
 * @property int|null $unit_id
 * @property int|null $kelas_id
 * @property int|null $tahun_akademik_id
 * @property string $tahun_ajaran
 * @property string|null $jenjang
 * @property string|null $nama_kelas_snapshot
 * @property string $status
 * @property string $sumber
 * @property string|null $tanggal_mulai
 * @property string|null $tanggal_selesai
 * @property int|null $tahun_masuk_sekolah
 * @property string|null $catatan
 * @property int|null $created_by
 * @property int $created_at
 * @property int $updated_at
 */
class SantriRiwayatPendidikan extends ActiveRecord
{
    const STATUS_AKTIF       = 'aktif';
    const STATUS_LULUS       = 'lulus';
    const STATUS_MELANJUTKAN = 'melanjutkan';
    const STATUS_ALUMNI      = 'alumni';
    const STATUS_PINDAH_LUAR = 'pindah_luar';

    public static function tableName()
    {
        return '{{%santri_riwayat_pendidikan}}';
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
            [['santri_id', 'tahun_ajaran'], 'required'],
            [['santri_id', 'unit_id', 'kelas_id', 'tahun_akademik_id', 'created_by', 'created_at', 'updated_at'], 'integer'],
            [['tahun_masuk_sekolah'], 'default', 'value' => null],
            [['tahun_masuk_sekolah'], 'integer', 'min' => 1990, 'max' => 2100],
            [['tanggal_mulai', 'tanggal_selesai'], 'safe'],
            [['catatan'], 'string'],
            [['tahun_ajaran', 'status', 'sumber'], 'string', 'max' => 30],
            [['jenjang'], 'string', 'max' => 50],
            [['nama_kelas_snapshot'], 'string', 'max' => 100],
            [['status'], 'in', 'range' => [
                self::STATUS_AKTIF,
                self::STATUS_LULUS,
                self::STATUS_MELANJUTKAN,
                self::STATUS_ALUMNI,
                self::STATUS_PINDAH_LUAR,
            ]],
        ];
    }

    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    public function getKelas()
    {
        return $this->hasOne(Kelas::class, ['id' => 'kelas_id']);
    }

    public function getTahunAkademik()
    {
        return $this->hasOne(TahunAkademik::class, ['id' => 'tahun_akademik_id']);
    }

    public static function getStatusLabels(): array
    {
        return [
            self::STATUS_AKTIF       => 'Aktif',
            self::STATUS_LULUS       => 'Lulus (Melanjutkan)',
            self::STATUS_MELANJUTKAN => 'Melanjutkan',
            self::STATUS_ALUMNI      => 'Lulus / Alumni',
            self::STATUS_PINDAH_LUAR => 'Lulus / Pindah Luar Yayasan',
        ];
    }

    public function getStatusLabel(): string
    {
        return self::getStatusLabels()[$this->status] ?? ucfirst((string)$this->status);
    }
}
