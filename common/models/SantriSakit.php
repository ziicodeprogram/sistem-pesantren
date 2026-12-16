<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\web\UploadedFile;

/**
 * Model class for table "santri_sakit".
 * Pencatatan santri sakit oleh Petugas Asrama & Keamanan serta integrasi otomatis ke seluruh absensi.
 *
 * @property int $id
 * @property int $santri_id
 * @property string $tanggal_mulai
 * @property string|null $tanggal_selesai
 * @property string $status
 * @property string $keluhan
 * @property string|null $diagnosa
 * @property string|null $suhu_tubuh
 * @property string|null $obat_tindakan
 * @property string|null $keterangan
 * @property string|null $surat_dokter
 * @property int|null $petugas_id
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property Santri $santri
 * @property User $petugas
 */
class SantriSakit extends \yii\db\ActiveRecord
{
    const STATUS_ASRAMA = 'Dirawat di Asrama';
    const STATUS_UKS    = 'Dirawat di UKS/Klinik';
    const STATUS_RS     = 'Dirujuk ke RS';
    const STATUS_RUMAH  = 'Istirahat di Rumah';
    const STATUS_SEMBUH = 'Sembuh';

    /**
     * @var UploadedFile
     */
    public $file_surat;

    public static function tableName()
    {
        return 'santri_sakit';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * Self-healing: Pastikan schema tabel dan indeks tersedia otomatis di PostgreSQL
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

    public function rules()
    {
        return [
            [['santri_id', 'tanggal_mulai', 'keluhan'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['santri_id', 'petugas_id', 'created_at', 'updated_at'], 'integer'],
            [['tanggal_mulai', 'tanggal_selesai'], 'date', 'format' => 'php:Y-m-d'],
            [['status'], 'string', 'max' => 50],
            [['status'], 'default', 'value' => self::STATUS_ASRAMA],
            [['status'], 'in', 'range' => array_keys(self::getStatusList())],
            [['diagnosa'], 'string', 'max' => 255],
            [['suhu_tubuh'], 'string', 'max' => 20],
            [['keluhan', 'obat_tindakan', 'keterangan'], 'string'],
            [['file_surat'], 'file', 'extensions' => 'jpg, jpeg, png, pdf', 'maxSize' => 5 * 1024 * 1024, 'skipOnEmpty' => true],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'santri_id' => 'Santri yang Sakit',
            'tanggal_mulai' => 'Tanggal Mulai Sakit',
            'tanggal_selesai' => 'Tanggal Sembuh / Selesai',
            'status' => 'Status & Lokasi Perawatan',
            'keluhan' => 'Keluhan / Gejala Utama',
            'diagnosa' => 'Diagnosa Medis',
            'suhu_tubuh' => 'Suhu Tubuh (°C)',
            'obat_tindakan' => 'Obat & Tindakan Diberikan',
            'keterangan' => 'Catatan Tambahan',
            'surat_dokter' => 'Surat Dokter / Resep',
            'file_surat' => 'Upload Surat Dokter / Resep Obat',
            'petugas_id' => 'Petugas Pencatat',
            'created_at' => 'Waktu Catat',
            'updated_at' => 'Terakhir Diperbarui',
        ];
    }

    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    public function getPetugas()
    {
        return $this->hasOne(User::class, ['id' => 'petugas_id']);
    }

    public static function getStatusList()
    {
        return [
            self::STATUS_ASRAMA => 'Dirawat di Asrama',
            self::STATUS_UKS    => 'Dirawat di UKS / Klinik Pesantren',
            self::STATUS_RS     => 'Dirujuk ke Rumah Sakit (RS)',
            self::STATUS_RUMAH  => 'Istirahat / Pulang ke Rumah',
            self::STATUS_SEMBUH => 'Sembuh (Kembali Beraktivitas)',
        ];
    }

    public function getStatusBadge()
    {
        switch ($this->status) {
            case self::STATUS_ASRAMA:
                return '<span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-bed me-1"></i> Dirawat di Asrama</span>';
            case self::STATUS_UKS:
                return '<span class="badge bg-info text-white px-2 py-1"><i class="fas fa-clinic-medical me-1"></i> UKS / Klinik</span>';
            case self::STATUS_RS:
                return '<span class="badge bg-danger text-white px-2 py-1"><i class="fas fa-hospital me-1"></i> Dirujuk ke RS</span>';
            case self::STATUS_RUMAH:
                return '<span class="badge bg-secondary text-white px-2 py-1"><i class="fas fa-home me-1"></i> Istirahat di Rumah</span>';
            case self::STATUS_SEMBUH:
                return '<span class="badge bg-success text-white px-2 py-1"><i class="fas fa-check-circle me-1"></i> Sembuh</span>';
            default:
                return '<span class="badge bg-secondary text-white px-2 py-1">' . htmlspecialchars((string)$this->status) . '</span>';
        }
    }

    /**
     * Memeriksa apakah santri sedang dalam kondisi sakit aktif pada tanggal tertentu
     * @param int $santriId
     * @param string|null $tanggal format Y-m-d
     * @return bool
     */
    public static function isSakitAktif($santriId, $tanggal = null)
    {
        self::ensureSchema();
        if (empty($tanggal)) {
            $tanggal = date('Y-m-d');
        }

        return self::find()
            ->where(['santri_id' => $santriId])
            ->andWhere(['!=', 'status', self::STATUS_SEMBUH])
            ->andWhere(['<=', 'tanggal_mulai', $tanggal])
            ->andWhere([
                'or',
                ['tanggal_selesai' => null],
                ['>=', 'tanggal_selesai', $tanggal]
            ])
            ->exists();
    }

    /**
     * Mengambil record rekam sakit aktif dari santri
     * @param int $santriId
     * @param string|null $tanggal
     * @return SantriSakit|null
     */
    public static function getSakitAktifRecord($santriId, $tanggal = null)
    {
        self::ensureSchema();
        if (empty($tanggal)) {
            $tanggal = date('Y-m-d');
        }

        return self::find()
            ->where(['santri_id' => $santriId])
            ->andWhere(['!=', 'status', self::STATUS_SEMBUH])
            ->andWhere(['<=', 'tanggal_mulai', $tanggal])
            ->andWhere([
                'or',
                ['tanggal_selesai' => null],
                ['>=', 'tanggal_selesai', $tanggal]
            ])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }

    /**
     * Sinkronisasi otomatis ke seluruh absensi (KBM, Pesantren, Jamaah, Makan)
     * saat santri dicatat sakit atau diperbarui.
     */
    public function sinkronisasiPresensiSakit()
    {
        if (empty($this->santri_id) || $this->status === self::STATUS_SEMBUH) {
            return false;
        }

        $santri = $this->santri ?: Santri::findOne($this->santri_id);
        if (!$santri) {
            return false;
        }

        $tglMulai = $this->tanggal_mulai ?: date('Y-m-d');
        $tglSelesai = $this->tanggal_selesai ?: date('Y-m-d');
        $today = date('Y-m-d');
        $tglAkhirSinkron = ($tglSelesai > $today) ? $tglSelesai : $today;

        $querySesi = SesiAbsensi::find()
            ->leftJoin('pengampu p', 'p.id = sesi_absensi.pengampu_id')
            ->where(['or',
                ['sesi_absensi.tanggal' => null],
                ['between', 'sesi_absensi.tanggal', $tglMulai, $tglAkhirSinkron]
            ]);

        $kelasId = $santri->kelas_id;
        $kelasMadinId = $santri->kelas_madin_id;
        $dapurId = $santri->dapur_id;
        $komplek = $santri->komplek;

        $conditions = ['or'];
        // Sesi umum pesantren/jamaah/kajian tanpa pengampu atau komplek cocok
        $generalCond = [
            'and',
            ['sesi_absensi.kategori' => ['Pesantren', 'Jamaah', 'Kajian']],
            ['sesi_absensi.pengampu_id' => null],
        ];
        if (!empty($komplek)) {
            $generalCond[] = ['or', ['sesi_absensi.komplek_target' => null], ['sesi_absensi.komplek_target' => ''], ['sesi_absensi.komplek_target' => 'Semua Komplek'], ['sesi_absensi.komplek_target' => $komplek]];
        }
        $conditions[] = $generalCond;

        // Sesi Makan sesuai dapur santri
        $makanCond = ['and', ['sesi_absensi.kategori' => 'Makan']];
        if (!empty($dapurId)) {
            $makanCond[] = ['or', ['sesi_absensi.dapur_id' => null], ['sesi_absensi.dapur_id' => $dapurId]];
        }
        $conditions[] = $makanCond;

        if (!empty($kelasId)) {
            $conditions[] = ['and', ['sesi_absensi.kategori' => 'Akademik'], ['p.kelas_id' => $kelasId]];
        }
        if (!empty($kelasMadinId)) {
            $conditions[] = ['and', ['sesi_absensi.kategori' => 'Pesantren'], ['p.kelas_id' => $kelasMadinId]];
        }

        $daftarSesi = $querySesi->andWhere($conditions)->all();

        $keteranganSakit = "Sakit: " . ($this->keluhan ?: 'Kondisi Menurun') . " ({$this->status})";

        foreach ($daftarSesi as $sesi) {
            $presensiList = Presensi::find()
                ->where(['sesi_id' => $sesi->id, 'santri_id' => $this->santri_id])
                ->andWhere(['>=', 'waktu_scan', $tglMulai . ' 00:00:00'])
                ->andWhere(['<=', 'waktu_scan', $tglAkhirSinkron . ' 23:59:59'])
                ->all();

            if (!empty($presensiList)) {
                foreach ($presensiList as $pr) {
                    // Jika tercatat Alfa 'A' atau kosong, otomatis perbarui menjadi Sakit 'S'
                    if (in_array($pr->status_kehadiran, ['A', 'Alfa', ''])) {
                        $pr->status_kehadiran = 'S';
                        $pr->keterangan = $keteranganSakit;
                        $pr->save(false);
                    }
                }
            } else {
                // Jika sesi aktif atau sesi hari ini dan belum ada record, buat record Sakit
                if ($sesi->status_aktif == 1 || $sesi->tanggal == $today) {
                    $presensiBaru = new Presensi();
                    $presensiBaru->sesi_id = $sesi->id;
                    $presensiBaru->santri_id = $this->santri_id;
                    $presensiBaru->status_kehadiran = 'S';
                    $presensiBaru->keterangan = $keteranganSakit;
                    $presensiBaru->waktu_scan = date('Y-m-d H:i:s');
                    $presensiBaru->save(false);
                }
            }
        }

        return true;
    }

    /**
     * Generate Link WhatsApp untuk mengabari wali santri bahwa ananda sedang sakit
     */
    public function getUrlWaNotifikasi()
    {
        $santri = $this->santri;
        if (!$santri) return null;

        $noHp = $santri->no_telepon_wali;
        if (empty($noHp) && !empty($santri->ibu_no_telepon)) {
            $noHp = $santri->ibu_no_telepon;
        }

        if (empty($noHp)) return null;

        // Normalisasi nomor HP ke format internasional 62
        $noHp = preg_replace('/[^0-9]/', '', (string)$noHp);
        if (strpos($noHp, '0') === 0) {
            $noHp = '62' . substr($noHp, 1);
        }

        $namaWali = $santri->nama_ayah ?: ($santri->nama_ibu ?: 'Bapak/Ibu');
        $namaSantri = $santri->nama_lengkap;
        $tglMulai = date('d/m/Y', strtotime($this->tanggal_mulai));
        $keluhan = $this->keluhan ?: 'Kondisi kesehatan menurun';
        $status = $this->status;
        $tindakan = $this->obat_tindakan ?: 'Sedang dalam penanganan dan istirahat';

        $brand = User::getPesantrenBrand();
        $namaPesantren = $brand['full'] ?? $brand['nama'] ?? 'Pondok Pesantren';

        $pesan = "Assalamualaikum Wr. Wb. Yth. {$namaWali},\n\n"
            . "Mengabarkan dari Pos Asrama / UKS {$namaPesantren} bahwa santri:\n"
            . "*Nama:* {$namaSantri}\n"
            . "*NIS:* {$santri->nis}\n"
            . "*Tanggal Mulai Sakit:* {$tglMulai}\n"
            . "*Keluhan:* {$keluhan}\n"
            . "*Status Rawat:* {$status}\n"
            . "*Tindakan/Obat:* {$tindakan}\n\n"
            . "Ananda telah kami catat dalam data kesehatan santri dan otomatis diberikan dispensasi izin sakit pada seluruh kegiatan absensi.\n"
            . "Mohon doa restu dari Bapak/Ibu agar ananda segera diberikan kesembuhan. Terima kasih.\n\n"
            . "_Wassalamu'alaikum Wr. Wb._\n"
            . "*{$namaPesantren}*";

        return 'https://api.whatsapp.com/send?phone=' . $noHp . '&text=' . urlencode($pesan);
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($insert && empty($this->petugas_id) && Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            $this->petugas_id = Yii::$app->user->id;
        }

        // Jika status diubah menjadi sembuh tapi tanggal selesai belum diisi, isi otomatis dengan hari ini
        if ($this->status === self::STATUS_SEMBUH && empty($this->tanggal_selesai)) {
            $this->tanggal_selesai = date('Y-m-d');
        }

        return true;
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($this->status !== self::STATUS_SEMBUH) {
            try {
                $this->sinkronisasiPresensiSakit();
            } catch (\Throwable $e) {
                Yii::warning('sinkronisasiPresensiSakit gagal: ' . $e->getMessage(), __METHOD__);
            }
        }
    }
}
