<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * Model ModulAjar untuk penyimpanan materi & modul ajar guru
 *
 * @property int $id
 * @property int $guru_id
 * @property int|null $unit_id
 * @property int|null $mata_pelajaran_id
 * @property int|null $kelas_id
 * @property string|null $tingkat
 * @property string|null $semester
 * @property int|null $tahun_akademik_id
 * @property string $judul
 * @property string|null $deskripsi
 * @property string|null $file_path
 * @property string|null $file_nama_asli
 * @property int|null $file_ukuran
 * @property string|null $link_eksternal
 * @property string $status_publikasi
 * @property int $jumlah_unduh
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 *
 * @property Guru $guru
 * @property UnitPendidikan $unit
 * @property MataPelajaran $mataPelajaran
 * @property Kelas $kelas
 */
class ModulAjar extends \yii\db\ActiveRecord
{
    /**
     * @var \yii\web\UploadedFile
     */
    public $file_dokumen;

    const STATUS_PUBLIK = 'publik';
    const STATUS_DRAFT = 'draft';

    public function init()
    {
        parent::init();
        self::ensureSchema();
    }

    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'modul_ajar';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['judul', 'guru_id'], 'required', 'message' => '{attribute} tidak boleh kosong.'],
            [['guru_id', 'unit_id', 'mata_pelajaran_id', 'kelas_id', 'tahun_akademik_id'], 'integer'],
            [['deskripsi'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['judul'], 'string', 'max' => 255],
            [['tingkat', 'semester', 'status_publikasi'], 'string', 'max' => 50],
            [['link_eksternal'], 'string', 'max' => 500],
            [['link_eksternal'], 'url', 'defaultScheme' => 'https', 'message' => 'Format link URL tidak valid.'],
            ['status_publikasi', 'default', 'value' => self::STATUS_PUBLIK],
            ['status_publikasi', 'in', 'range' => [self::STATUS_PUBLIK, self::STATUS_DRAFT]],
            ['semester', 'default', 'value' => 'Ganjil'],
            ['tingkat', 'default', 'value' => 'semua'],
            [['file_dokumen'], 'file', 'skipOnEmpty' => true, 'extensions' => 'pdf, doc, docx, ppt, pptx, xls, xlsx, zip, rar, epub', 'maxSize' => 30 * 1024 * 1024, 'tooBig' => 'Ukuran file modul maksimal 30 MB.'],
            [['guru_id'], 'exist', 'skipOnError' => true, 'targetClass' => Guru::class, 'targetAttribute' => ['guru_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'guru_id' => 'Guru Pengampu / Pembuat',
            'unit_id' => 'Unit Pendidikan',
            'mata_pelajaran_id' => 'Mata Pelajaran',
            'kelas_id' => 'Kelas / Rombel Spesifik (Opsional)',
            'tingkat' => 'Tingkat Kelas',
            'semester' => 'Semester',
            'tahun_akademik_id' => 'Tahun Ajaran',
            'judul' => 'Judul Modul / Materi Ajar',
            'deskripsi' => 'Deskripsi / Capaian Pembelajaran (CP / TP)',
            'file_dokumen' => 'Upload Berkas Modul (PDF / DOCX / PPTX / ZIP)',
            'file_path' => 'Path File',
            'file_nama_asli' => 'Nama File Asli',
            'file_ukuran' => 'Ukuran File',
            'link_eksternal' => 'Link Sumber Tambahan (Google Drive / Canva / Video)',
            'status_publikasi' => 'Status Berbagi / Publikasi',
            'jumlah_unduh' => 'Total Unduhan',
            'created_at' => 'Waktu Dibuat',
            'updated_at' => 'Terakhir Diubah',
            'created_by' => 'Dibuat Oleh',
        ];
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $now = date('Y-m-d H:i:s');
            if ($insert) {
                $this->created_at = $now;
                if (empty($this->created_by) && Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest) {
                    $this->created_by = Yii::$app->user->id;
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

    public static function getSemesterList()
    {
        return [
            'Ganjil' => 'Semester Ganjil',
            'Genap' => 'Semester Genap',
            'Semua' => 'Semua Semester',
        ];
    }

    public static function getTingkatListForUnit($unitId = null)
    {
        // 1 = MTs Yaspi Pakis (Tingkat 7, 8, 9)
        if ($unitId == 1) {
            return [
                'semua' => 'Semua Tingkat MTs (Kelas 7, 8, 9)',
                '7' => 'Kelas 7 (Tujuh)',
                '8' => 'Kelas 8 (Delapan)',
                '9' => 'Kelas 9 (Sembilan)',
            ];
        }

        // 2 = MA Progresif Darul Hikmah (Tingkat 10, 11, 12)
        if ($unitId == 2) {
            return [
                'semua' => 'Semua Tingkat MA (Kelas 10, 11, 12)',
                '10' => 'Kelas 10 (Sepuluh)',
                '11' => 'Kelas 11 (Sebelas)',
                '12' => 'Kelas 12 (Dua Belas)',
            ];
        }

        // 3 = Madrasah Diniyah (Tingkat 1, 2, 3 Ula/Wustho/Ulya/Tsanawi)
        if ($unitId == 3) {
            return [
                'semua' => 'Semua Tingkat Madin',
                '1' => 'Tingkat 1 (Ula / Awaliyah / 1 Tsanawi)',
                '2' => 'Tingkat 2 (Wustho / 2 Tsanawi)',
                '3' => 'Tingkat 3 (Ulya / 3 Tsanawi)',
            ];
        }

        // 4 = PAUD
        if ($unitId == 4) {
            return [
                'semua' => 'Semua Tingkat PAUD',
                'TK-A' => 'Kelompok A',
                'TK-B' => 'Kelompok B',
            ];
        }

        // 5 = MI Al Quran (Kelas 1 - 6)
        if ($unitId == 5) {
            return [
                'semua' => 'Semua Tingkat MI (Kelas 1 - 6)',
                '1' => 'Kelas 1',
                '2' => 'Kelas 2',
                '3' => 'Kelas 3',
                '4' => 'Kelas 4',
                '5' => 'Kelas 5',
                '6' => 'Kelas 6',
            ];
        }

        // 6 = Kuliah
        if ($unitId == 6) {
            return [
                'semua' => 'Semua Semester / Tingkat',
                '1' => 'Tingkat 1 (Semester 1 - 2)',
                '2' => 'Tingkat 2 (Semester 3 - 4)',
                '3' => 'Tingkat 3 (Semester 5 - 6)',
                '4' => 'Tingkat 4 (Semester 7 - 8)',
            ];
        }

        // Default jika Superadmin / Tanpa filter spesifik unit:
        return [
            'semua' => 'Semua Tingkat / Seluruh Jenjang',
            'MTs / SMP (Tingkat 7, 8, 9)' => [
                '7' => 'Kelas 7 (MTs / SMP)',
                '8' => 'Kelas 8 (MTs / SMP)',
                '9' => 'Kelas 9 (MTs / SMP)',
            ],
            'MA / SMA / SMK (Tingkat 10, 11, 12)' => [
                '10' => 'Kelas 10 (MA / SMA / SMK)',
                '11' => 'Kelas 11 (MA / SMA / SMK)',
                '12' => 'Kelas 12 (MA / SMA / SMK)',
            ],
            'Madrasah Diniyah (Tingkat 1, 2, 3)' => [
                '1' => 'Tingkat 1 (Awaliyah / Ula)',
                '2' => 'Tingkat 2 (Wustho)',
                '3' => 'Tingkat 3 (Ulya)',
            ],
            'MI / SD (Tingkat 1 - 6)' => [
                '1' => 'Kelas 1 (MI / SD)',
                '2' => 'Kelas 2 (MI / SD)',
                '3' => 'Kelas 3 (MI / SD)',
                '4' => 'Kelas 4 (MI / SD)',
                '5' => 'Kelas 5 (MI / SD)',
                '6' => 'Kelas 6 (MI / SD)',
            ],
        ];
    }

    public function getTingkatLabel()
    {
        $list = self::getTingkatListForUnit($this->unit_id);
        if (isset($list[$this->tingkat])) {
            return $list[$this->tingkat];
        }
        foreach ($list as $key => $val) {
            if (is_array($val) && isset($val[$this->tingkat])) {
                return $val[$this->tingkat];
            }
        }
        return $this->tingkat ?: '-';
    }

    public static function getStatusPublikasiList()
    {
        return [
            self::STATUS_PUBLIK => '🌐 Publik (Dapat Diakses Guru & Santri)',
            self::STATUS_DRAFT => '🔒 Privat / Draft (Hanya Saya)',
        ];
    }

    public function getStatusBadge()
    {
        if ($this->status_publikasi === self::STATUS_PUBLIK) {
            return '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-globe me-1"></i> Publik</span>';
        }
        return '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1"><i class="fas fa-lock me-1"></i> Privat / Draft</span>';
    }

    public function getFileExtension()
    {
        if (empty($this->file_path)) return '';
        return strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));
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
            case 'ppt':
            case 'pptx':
                return '<i class="fas fa-file-powerpoint text-warning fa-2x"></i>';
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
}
