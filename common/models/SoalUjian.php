<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * Model class untuk tabel "soal_ujian"
 * Pengumpulan dan monitoring naskah soal UTS / UAS guru
 *
 * @property int $id
 * @property int|null $tahun_akademik_id
 * @property string|null $semester
 * @property string $jenis_ujian
 * @property int $unit_id
 * @property int $mata_pelajaran_id
 * @property int $guru_id
 * @property int|null $kelas_id
 * @property string|null $tingkat
 * @property string $judul
 * @property string|null $tipe_soal
 * @property int|null $jumlah_soal
 * @property string|null $file_soal
 * @property string|null $file_kunci
 * @property string|null $file_nama_asli
 * @property int|null $file_ukuran
 * @property string|null $link_eksternal
 * @property string|null $catatan
 * @property string|null $status_verifikasi
 * @property string|null $catatan_revisi
 * @property int|null $diverifikasi_oleh
 * @property string|null $diverifikasi_pada
 * @property string|null $waktu_unggah
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Guru $guru
 * @property UnitPendidikan $unit
 * @property MataPelajaran $mataPelajaran
 * @property Kelas $kelas
 * @property TahunAkademik $tahunAkademik
 * @property User $verifikator
 */
class SoalUjian extends \yii\db\ActiveRecord
{
    /**
     * @var \yii\web\UploadedFile
     */
    public $uploaded_file_soal;

    /**
     * @var \yii\web\UploadedFile
     */
    public $uploaded_file_kunci;

    const JENIS_UTS = 'UTS';
    const JENIS_UAS = 'UAS';
    const JENIS_ASESMEN = 'Asesmen';

    const STATUS_MENUNGGU = 'Menunggu';
    const STATUS_DISETUJUI = 'Disetujui';
    const STATUS_REVISI = 'Perlu Revisi';

    public static function tableName()
    {
        return 'soal_ujian';
    }

    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    public function rules()
    {
        return [
            [['judul', 'unit_id', 'mata_pelajaran_id', 'guru_id', 'jenis_ujian'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['tahun_akademik_id', 'unit_id', 'mata_pelajaran_id', 'guru_id', 'kelas_id', 'jumlah_soal'], 'integer'],
            [['catatan'], 'string'],
            [['waktu_unggah', 'created_at', 'updated_at'], 'safe'],
            [['judul'], 'string', 'max' => 255],
            [['semester', 'jenis_ujian', 'tingkat', 'tipe_soal'], 'string', 'max' => 50],
            [['link_eksternal'], 'string', 'max' => 500],
            [['link_eksternal'], 'url', 'defaultScheme' => 'https', 'message' => 'Format link URL tidak valid.'],
            ['semester', 'default', 'value' => 'Ganjil'],
            ['jenis_ujian', 'default', 'value' => self::JENIS_UTS],
            [['uploaded_file_soal'], 'file', 'skipOnEmpty' => true, 'extensions' => 'pdf, doc, docx, rtf, zip, rar', 'maxSize' => 25 * 1024 * 1024, 'tooBig' => 'Ukuran naskah soal maksimal 25 MB.'],
            [['uploaded_file_kunci'], 'file', 'skipOnEmpty' => true, 'extensions' => 'pdf, doc, docx, xls, xlsx, zip, rar', 'maxSize' => 25 * 1024 * 1024, 'tooBig' => 'Ukuran file kunci jawaban maksimal 25 MB.'],
            [['guru_id'], 'exist', 'skipOnError' => true, 'targetClass' => Guru::class, 'targetAttribute' => ['guru_id' => 'id']],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
            [['mata_pelajaran_id'], 'exist', 'skipOnError' => true, 'targetClass' => MataPelajaran::class, 'targetAttribute' => ['mata_pelajaran_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'tahun_akademik_id' => 'Tahun Ajaran',
            'semester' => 'Semester',
            'jenis_ujian' => 'Jenis Ujian (UTS / UAS)',
            'unit_id' => 'Unit Pendidikan',
            'mata_pelajaran_id' => 'Mata Pelajaran',
            'guru_id' => 'Guru Pengampu / Penyusun',
            'kelas_id' => 'Khusus Rombel Spesifik',
            'tingkat' => 'Tingkat Sasaran Kelas',
            'judul' => 'Judul Naskah Soal',
            'tipe_soal' => 'Bentuk / Tipe Soal',
            'jumlah_soal' => 'Jumlah Butir Soal',
            'file_soal' => 'File Naskah Soal',
            'file_kunci' => 'File Kunci Jawaban / Rubrik',
            'uploaded_file_soal' => 'Upload Naskah Soal (Word / PDF)',
            'uploaded_file_kunci' => 'Upload Kunci Jawaban / Rubrik Penilaian (Opsional)',
            'link_eksternal' => 'Link Tambahan (Google Drive / CBT Online / Bank Soal)',
            'catatan' => 'Catatan / Kisi-kisi untuk Kurikulum',
            'status_verifikasi' => 'Status Verifikasi',
            'catatan_revisi' => 'Catatan Revisi dari Kurikulum',
            'diverifikasi_oleh' => 'Verifikator',
            'diverifikasi_pada' => 'Waktu Verifikasi',
            'waktu_unggah' => 'Waktu Pengumpulan',
        ];
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $now = date('Y-m-d H:i:s');
            if ($insert) {
                $this->created_at = $now;
                if (empty($this->waktu_unggah)) {
                    $this->waktu_unggah = $now;
                }
            }
            $this->updated_at = $now;
            return true;
        }
        return false;
    }

    public function getGuru()
    {
        return $this->hasOne(Guru::class, ['id' => 'guru_id']);
    }

    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }

    public function getMataPelajaran()
    {
        return $this->hasOne(MataPelajaran::class, ['id' => 'mata_pelajaran_id']);
    }

    public function getKelas()
    {
        return $this->hasOne(Kelas::class, ['id' => 'kelas_id']);
    }

    public function getTahunAkademik()
    {
        return $this->hasOne(TahunAkademik::class, ['id' => 'tahun_akademik_id']);
    }

    public function getVerifikator()
    {
        return $this->hasOne(User::class, ['id' => 'diverifikasi_oleh']);
    }

    public static function getJenisUjianList()
    {
        return [
            self::JENIS_UTS => 'Ujian Tengah Semester (UTS / PTS)',
            self::JENIS_UAS => 'Ujian Akhir Semester / Tahun (UAS / PAS / PAT)',
            self::JENIS_ASESMEN => 'Asesmen Madrasah / Ujian Sekolah Khusus',
        ];
    }

    public static function getSemesterList()
    {
        return [
            'Ganjil' => 'Semester Ganjil',
            'Genap' => 'Semester Genap',
        ];
    }

    public static function getTipeSoalList()
    {
        return [
            'Pilihan Ganda' => 'Pilihan Ganda (PG Murni)',
            'Essay' => 'Uraian / Essay',
            'Campuran' => 'Campuran (PG + Uraian / Isian)',
            'Praktik' => 'Ujian Praktik / Lisan / Sorogan Kitab',
        ];
    }

    public static function getStatusVerifikasiList()
    {
        return [
            self::STATUS_MENUNGGU => '⏳ Menunggu Verifikasi',
            self::STATUS_DISETUJUI => '✅ Disetujui (Siap Cetak / Ujian)',
            self::STATUS_REVISI => '⚠️ Perlu Revisi / Perbaikan',
        ];
    }

    public function getStatusBadge()
    {
        switch ($this->status_verifikasi) {
            case self::STATUS_DISETUJUI:
                return '<span class="badge bg-success text-white px-2.5 py-1.5 rounded-pill"><i class="fas fa-check-circle me-1"></i> Disetujui</span>';
            case self::STATUS_REVISI:
                return '<span class="badge bg-danger text-white px-2.5 py-1.5 rounded-pill"><i class="fas fa-exclamation-triangle me-1"></i> Perlu Revisi</span>';
            default:
                return '<span class="badge bg-warning text-dark px-2.5 py-1.5 rounded-pill"><i class="fas fa-clock me-1"></i> Menunggu Verifikasi</span>';
        }
    }

    public function getFileExtension()
    {
        if (empty($this->file_soal)) return '';
        return strtolower(pathinfo($this->file_soal, PATHINFO_EXTENSION));
    }

    public function getFileIcon()
    {
        $ext = $this->getFileExtension();
        switch ($ext) {
            case 'pdf':
                return '<i class="fas fa-file-pdf text-danger fa-2x"></i>';
            case 'doc':
            case 'docx':
                return '<i class="fas fa-file-word text-primary fa-2x"></i>';
            case 'xls':
            case 'xlsx':
                return '<i class="fas fa-file-excel text-success fa-2x"></i>';
            case 'zip':
            case 'rar':
                return '<i class="fas fa-file-archive text-secondary fa-2x"></i>';
            default:
                return '<i class="fas fa-file-alt text-info fa-2x"></i>';
        }
    }

    public function getFileSizeFormatted()
    {
        if (empty($this->file_ukuran)) return '-';
        $bytes = (int)$this->file_ukuran;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getTingkatLabel()
    {
        $list = ModulAjar::getTingkatListForUnit($this->unit_id);
        if (isset($list[$this->tingkat]) && !is_array($list[$this->tingkat])) {
            return $list[$this->tingkat];
        }
        foreach ($list as $val) {
            if (is_array($val) && isset($val[$this->tingkat])) {
                return $val[$this->tingkat];
            }
        }
        return $this->tingkat ?: 'Semua Tingkat';
    }
}
