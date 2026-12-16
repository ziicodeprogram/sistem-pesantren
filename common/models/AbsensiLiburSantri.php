<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "absensi_libur_santri".
 *
 * @property int $id
 * @property int $periode_libur_id
 * @property int $santri_id
 * @property string $status_pulang
 * @property string|null $waktu_pulang
 * @property string|null $penjemput_nama
 * @property string|null $penjemput_kontak
 * @property string|null $penjemput_hubungan
 * @property string $status_kembali
 * @property string|null $waktu_kembali
 * @property string|null $status_kedatangan
 * @property string|null $keterangan
 * @property int|null $petugas_pulang_id
 * @property int|null $petugas_kembali_id
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property PeriodeLibur $periodeLibur
 * @property Santri $santri
 * @property User $petugasPulang
 * @property User $petugasKembali
 */
class AbsensiLiburSantri extends \yii\db\ActiveRecord
{
    const STATUS_PULANG_BELUM = 'belum_pulang';
    const STATUS_PULANG_SUDAH = 'sudah_pulang';

    const STATUS_KEMBALI_BELUM = 'belum_kembali';
    const STATUS_KEMBALI_SUDAH = 'sudah_kembali';

    const KEDATANGAN_TEPAT = 'tepat_waktu';
    const KEDATANGAN_TERLAMBAT = 'terlambat';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'absensi_libur_santri';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['periode_libur_id', 'santri_id'], 'required'],
            [['periode_libur_id', 'santri_id', 'petugas_pulang_id', 'petugas_kembali_id'], 'integer'],
            [['waktu_pulang', 'waktu_kembali', 'created_at', 'updated_at'], 'safe'],
            [['keterangan'], 'string'],
            [['status_pulang', 'status_kembali', 'status_kedatangan'], 'string', 'max' => 30],
            [['penjemput_nama'], 'string', 'max' => 100],
            [['penjemput_kontak'], 'string', 'max' => 30],
            [['penjemput_hubungan'], 'string', 'max' => 50],
            ['status_pulang', 'default', 'value' => self::STATUS_PULANG_BELUM],
            ['status_kembali', 'default', 'value' => self::STATUS_KEMBALI_BELUM],
            [['periode_libur_id', 'santri_id'], 'unique', 'targetAttribute' => ['periode_libur_id', 'santri_id'], 'message' => 'Santri sudah terdaftar pada periode liburan ini.'],
            [['periode_libur_id'], 'exist', 'skipOnError' => true, 'targetClass' => PeriodeLibur::class, 'targetAttribute' => ['periode_libur_id' => 'id']],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'periode_libur_id' => 'Periode Libur',
            'santri_id' => 'Santri',
            'status_pulang' => 'Status Kepulangan',
            'waktu_pulang' => 'Waktu Check-Out Pulang',
            'penjemput_nama' => 'Nama Penjemput',
            'penjemput_kontak' => 'No. HP / WA Penjemput',
            'penjemput_hubungan' => 'Hubungan Penjemput',
            'status_kembali' => 'Status Kembali',
            'waktu_kembali' => 'Waktu Check-In Kembali',
            'status_kedatangan' => 'Ketepatan Waktu',
            'keterangan' => 'Catatan Tambahan',
            'petugas_pulang_id' => 'Petugas Check-Out',
            'petugas_kembali_id' => 'Petugas Check-In',
            'created_at' => 'Waktu Input',
            'updated_at' => 'Terakhir Update',
        ];
    }

    public function beforeSave($insert)
    {
        date_default_timezone_set('Asia/Jakarta');
        if (parent::beforeSave($insert)) {
            $now = date('Y-m-d H:i:s');
            if ($insert) {
                $this->created_at = $now;
            }
            $this->updated_at = $now;
            return true;
        }
        return false;
    }

    public function getPeriodeLibur()
    {
        return $this->hasOne(PeriodeLibur::class, ['id' => 'periode_libur_id']);
    }

    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    public function getPetugasPulang()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_pulang_id']);
    }

    public function getPetugasKembali()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_kembali_id']);
    }

    public function getStatusPulangBadge()
    {
        if ($this->status_pulang === self::STATUS_PULANG_SUDAH) {
            $jam = $this->waktu_pulang ? date('d/m/Y H:i', strtotime($this->waktu_pulang)) : '-';
            return '<span class="badge bg-success text-white px-2 py-1"><i class="fas fa-home me-1"></i> Sudah Pulang (' . $jam . ')</span>';
        }
        return '<span class="badge bg-secondary text-white px-2 py-1"><i class="fas fa-hotel me-1"></i> Masih di Pondok</span>';
    }

    public function getStatusKembaliBadge()
    {
        if ($this->status_kembali === self::STATUS_KEMBALI_SUDAH) {
            $jam = $this->waktu_kembali ? date('d/m/Y H:i', strtotime($this->waktu_kembali)) : '-';
            if ($this->status_kedatangan === self::KEDATANGAN_TERLAMBAT) {
                return '<span class="badge bg-danger text-white px-2 py-1"><i class="fas fa-exclamation-triangle me-1"></i> Tiba (Terlambat)</span>';
            }
            return '<span class="badge bg-primary text-white px-2 py-1"><i class="fas fa-check-circle me-1"></i> Tiba Tepat Waktu</span>';
        }

        if ($this->status_pulang === self::STATUS_PULANG_SUDAH) {
            if ($this->isOverdue()) {
                return '<span class="badge bg-danger text-white px-2 py-1 animate-pulse"><i class="fas fa-clock me-1"></i> Terlambat Kembali</span>';
            }
            return '<span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-user-clock me-1"></i> Masih di Rumah</span>';
        }

        return '<span class="badge bg-light text-muted border px-2 py-1">-</span>';
    }

    public function isOverdue()
    {
        date_default_timezone_set('Asia/Jakarta');
        if ($this->status_pulang === self::STATUS_PULANG_SUDAH && $this->status_kembali === self::STATUS_KEMBALI_BELUM) {
            if ($this->periodeLibur && !empty($this->periodeLibur->tanggal_selesai)) {
                return date('Y-m-d') > $this->periodeLibur->tanggal_selesai;
            }
        }
        return false;
    }

    public function getCleanWhatsappNumber()
    {
        $nomor = $this->penjemput_kontak ?: ($this->santri ? ($this->santri->no_telepon_wali ?: '') : '');
        $nomor = preg_replace('/[^0-9]/', '', (string)$nomor);
        if (empty($nomor)) return '';
        if (substr($nomor, 0, 1) === '0') {
            $nomor = '62' . substr($nomor, 1);
        } elseif (substr($nomor, 0, 2) !== '62') {
            $nomor = '62' . $nomor;
        }
        return $nomor;
    }

    public function getUrlWaKonfirmasiPulang()
    {
        $phone = $this->getCleanWhatsappNumber();
        if (empty($phone)) return '#';

        $namaSantri = $this->santri->nama_lengkap ?? '-';
        $nis = $this->santri->nis ?? '-';
        $namaLibur = $this->periodeLibur->nama_libur ?? 'Liburan Pesantren';
        $tglBatas = $this->periodeLibur ? date('d M Y', strtotime($this->periodeLibur->tanggal_selesai)) : '-';
        $waktuOut = $this->waktu_pulang ? date('d M Y H:i', strtotime($this->waktu_pulang)) : date('d M Y H:i');

        $brand = User::getPesantrenBrand();
        $namaPesantren = $brand['full'] ?? $brand['nama'] ?? 'Pondok Pesantren';

        $pesan = "*KONFIRMASI KEPULANGAN LIBURAN SANTRI*\n"
               . "*{$namaPesantren}*\n"
               . "-----------------------------------------\n"
               . "Assalamu'alaikum Wr. Wb.\n"
               . "Yth. Wali Santri dari ananda:\n"
               . "👤 *Nama:* {$namaSantri}\n"
               . "🆔 *NIS:* {$nis}\n"
               . "🌴 *Agenda:* {$namaLibur}\n"
               . "🚪 *Waktu Check-Out:* {$waktuOut} WIB\n"
               . "🚗 *Penjemput:* {$this->penjemput_nama} ({$this->penjemput_hubungan})\n"
               . "-----------------------------------------\n"
               . "📅 *Batas Kembali ke Pondok:* {$tglBatas}\n\n"
               . "Mohon pastikan ananda memanfaatkan waktu liburan dengan baik dan kembali ke pondok tepat waktu sesuai jadwal.\n"
               . "Wassalamu'alaikum Wr. Wb.\n"
               . "_Pos Keamanan & Pengasuhan Pesantren_";

        return 'https://api.whatsapp.com/send?phone=' . $phone . '&text=' . rawurlencode($pesan);
    }

    public function getUrlWaKonfirmasiKembali()
    {
        $phone = $this->getCleanWhatsappNumber();
        if (empty($phone)) return '#';

        $namaSantri = $this->santri->nama_lengkap ?? '-';
        $nis = $this->santri->nis ?? '-';
        $namaLibur = $this->periodeLibur->nama_libur ?? 'Liburan Pesantren';
        $waktuIn = $this->waktu_kembali ? date('d M Y H:i', strtotime($this->waktu_kembali)) : date('d M Y H:i');
        $statusKetepatan = ($this->status_kedatangan === self::KEDATANGAN_TERLAMBAT) ? '⚠️ Terlambat dari Jadwal' : '✅ Tepat Waktu';
        $brand = User::getPesantrenBrand();
        $namaPesantren = $brand['full'] ?? $brand['nama'] ?? 'Pondok Pesantren';

        $pesan = "*KONFIRMASI KEDATANGAN KEMBALI DI PONDOK*\n"
               . "*{$namaPesantren}*\n"
               . "-----------------------------------------\n"
               . "Assalamu'alaikum Wr. Wb.\n"
               . "Alhamdulillah, kami menginformasikan bahwa ananda:\n"
               . "👤 *Nama:* {$namaSantri}\n"
               . "🆔 *NIS:* {$nis}\n"
               . "🌴 *Agenda:* {$namaLibur}\n"
               . "🕌 *Waktu Tiba:* {$waktuIn} WIB\n"
               . "📌 *Status Kedatangan:* {$statusKetepatan}\n"
               . "-----------------------------------------\n"
               . "Telah tiba kembali di pondok pesantren dalam keadaan sehat wal afiat dan telah melapor di pos keamanan pesantren.\n\n"
               . "Terima kasih atas kerja sama Bapak/Ibu wali santri.\n"
               . "Wassalamu'alaikum Wr. Wb.\n"
               . "_Pos Kamtib Pesantren_";

        return 'https://api.whatsapp.com/send?phone=' . $phone . '&text=' . rawurlencode($pesan);
    }
}
