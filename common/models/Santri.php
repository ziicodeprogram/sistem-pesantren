<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "santri".
 *
 * @property int $id
 * @property int $unit_id
 * @property string $nis
 * @property string|null $barcode
 * @property string|null $nisn
 * @property string $nama_lengkap
 * @property string $jenis_kelamin
 * @property string|null $komplek
 * @property string|null $foto
 * @property string $tempat_lahir
 * @property string $tanggal_lahir
 * @property string|null $alamat_lengkap
 * @property string|null $nama_ayah
 * @property string|null $nama_ibu
 * @property string|null $no_telepon_wali
 * @property int|null $status_aktif
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property Nilai[] $nilais
 * @property Presensi[] $presensis
 * @property UnitPendidikan $unit
 */
class Santri extends \yii\db\ActiveRecord
{

    public $file_foto;
    public $file_kk;
    public $file_akta;
    public $file_skl;
    public $file_prestasi;
    public $file_rapor;

    /**
     * Daftar opsi resmi Kode Santri
     * @return array
     */
    public static function getKodeSantriOptions()
    {
        return [
            'CA' => 'CA',
            'CB' => 'CB',
            'A' => 'A',
            'B' => 'B',
        ];
    }

    /**
     * Daftar opsi resmi Komplek Asrama
     * @return array
     */
    public static function getKomplekOptions()
    {
        return [
            'Mahmudah' => 'Mahmudah',
            'Rohmatullah' => 'Rohmatullah',
            'Abdan' => 'Abdan',
        ];
    }

    /**
     * Daftar opsi tahun masuk sekolah (dari tahun depan+1 mundur ke 1995)
     * @return array
     */
    public static function getTahunMasukSekolahOptions(): array
    {
        $maxYear = (int)date('Y') + 2;
        $minYear = 1995;
        $options = [];
        for ($y = $maxYear; $y >= $minYear; $y--) {
            $options[$y] = (string)$y;
        }
        return $options;
    }

    /**
     * Ekstrak tahun masuk (4 digit pertama) dari string tahun ajaran, misal "2026/2027" -> 2026
     * @param string|null $tahunAjaran
     * @param int|null $fallback
     * @return int|null
     */
    public static function extractStartYear(?string $tahunAjaran, ?int $fallback = null): ?int
    {
        if ($tahunAjaran !== null && preg_match('/\b(19\d{2}|20\d{2}|2100)\b/', trim($tahunAjaran), $m)) {
            return (int)$m[1];
        }
        return $fallback;
    }

    /**
     * Resolusi tahun masuk sekolah aktif dari TahunAkademik unit (atau tahun berjalan)
     * @param int|null $unitId
     * @return int
     */
    public static function resolveActiveTahunMasukSekolah(?int $unitId = null): int
    {
        try {
            $q = TahunAkademik::find()->where(['status_aktif' => 1]);
            if ($unitId !== null && $unitId > 0) {
                $taUnit = (clone $q)->andWhere(['unit_id' => $unitId])->orderBy(['id' => SORT_DESC])->one();
                if ($taUnit && !empty($taUnit->nama_tahun)) {
                    $yr = self::extractStartYear((string)$taUnit->nama_tahun);
                    if ($yr !== null) {
                        return $yr;
                    }
                }
            }
            $taGlobal = $q->orderBy(['id' => SORT_DESC])->one();
            if ($taGlobal && !empty($taGlobal->nama_tahun)) {
                $yr = self::extractStartYear((string)$taGlobal->nama_tahun);
                if ($yr !== null) {
                    return $yr;
                }
            }
        } catch (\Throwable $e) {
            // fallback ke tahun berjalan
        }
        return (int)date('Y');
    }

    /**
     * Daftar opsi resmi Tingkatan Mengaji Al-Qur'an (terhubung langsung ke master tabel tingkatan_quran)
     * @return array
     */
    public static function getTingkatanQuranOptions()
    {
        try {
            return TingkatanQuran::getDropdownList();
        } catch (\Throwable $e) {
            return TingkatanQuran::getDefaultDropdownList();
        }
    }

    /**
     * Relasi ke master TingkatanQuran berdasarkan nama_tingkatan
     */
    public function getTingkatanQuranMaster()
    {
        return $this->hasOne(TingkatanQuran::class, ['nama_tingkatan' => 'tingkatan_quran']);
    }

    private static $_berkasColumnsChecked = false;

    /**
     * Memastikan kolom berkas ada di tabel santri secara otomatis
     */
    public static function ensureBerkasColumns()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    public static function ensureSchema()
    {
        // Schema changes handled via migrations (PERF-01)
    }

    public static function getTableSchema()
    {
        return parent::getTableSchema();
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'santri';
    }

    /**
     * {@inheritdoc}
     */
    public function optimisticLock()
    {
        return 'lock_version';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            // 1. PASTIKAN unit_id dan kelas_id ADA DI BARIS DEFAULT NULL INI:
            [['barcode', 'nisn', 'komplek', 'kode_santri', 'alamat_lengkap', 'nama_ayah', 'nama_ibu', 'no_telepon_wali', 'created_at', 'updated_at', 'unit_id', 'kelas_id', 'tahun_masuk_sekolah'], 'default', 'value' => null],
            
            [['status_aktif'], 'default', 'value' => 1],
            [['lock_version'], 'default', 'value' => 0],
            [['lock_version'], 'integer'],
            
            // 2. KUNCI UTAMA: unit_id SUDAH DIHAPUS DARI BARIS REQUIRED INI:
            [['nis', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir'], 'required'],
            
            [['unit_id', 'kelas_madin_id', 'kelas_id', 'kamar_id', 'dapur_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['tahun_masuk_sekolah'], 'integer', 'min' => 1990, 'max' => 2100],
            [['tanggal_lahir', 'tanggal_masuk'], 'safe'],
            [['alamat_lengkap','tingkatan_quran'], 'string'],
            [['nis', 'nisn'], 'string', 'max' => 20],
            [['barcode', 'tempat_lahir', 'komplek'], 'string', 'max' => 50],
            [['nama_lengkap', 'nama_ayah', 'nama_ibu'], 'string', 'max' => 100],
            [['jenis_kelamin'], 'string', 'max' => 1],
            [['kode_santri'], 'string', 'max' => 5],
            [['kode_santri'], 'in', 'range' => array_keys(self::getKodeSantriOptions()), 'skipOnEmpty' => true],
            [['no_telepon_wali'], 'string', 'max' => 15],
            [['nis', 'nisn', 'barcode'], 'unique'],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => UnitPendidikan::class, 'targetAttribute' => ['unit_id' => 'id']],
            [['file_foto'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg', 'maxSize' => 1024 * 1024 * 2],
            [['file_kk', 'file_akta', 'file_skl', 'file_prestasi', 'file_rapor'], 'file', 'skipOnEmpty' => true, 'extensions' => 'pdf, jpg, jpeg, png', 'maxSize' => 1024 * 1024 * 5],
            [['kepribadian_adab', 'catatan_madin', 'kepribadian_disiplin', 'kepribadian_rapi', 'kepribadian_bersih', 'nilai_jamaah', 'ket_jamaah'], 'string'],
            // ====================================================================
            // TAMBAHKAN BLOK KODE INI UNTUK MENGIZINKAN DATA BARU TERSIMPAN
            // ====================================================================
            [
                [
                    'no_kk', 'status_santri', 'status_tinggal', 
                    'dusun', 'rt', 'rw', 'desa_kelurahan', 'kecamatan', 
                    'kota_kabupaten', 'provinsi', 'kode_pos', 
                    'asal_sekolah', 'alamat_asal_sekolah',
                    'ayah_nik', 'ayah_tempat_lahir', 'ayah_status_hidup', 
                    'ayah_pendidikan', 'ayah_pekerjaan', 'ayah_penghasilan',
                    'ibu_nik', 'ibu_tempat_lahir', 'ibu_status_hidup', 
                    'ibu_pendidikan', 'ibu_pekerjaan', 'ibu_penghasilan', 'ibu_no_telepon'
                ], 'string'
            ],
            // 🌟 TAMBAHAN IZIN AKSES SIMPAN DATA RAPOR MADIN 🌟
            [['madin_izin', 'madin_sakit', 'madin_alpha', 'madin_adab', 'madin_disiplin', 'madin_rapi', 'madin_bersih', 'madin_catatan', 'nilai_jamaah', 'ket_jamaah'], 'safe'],
            [
                ['anak_ke', 'jumlah_saudara', 'is_tahfidz'], 'integer'
            ],
            [
                ['ayah_tanggal_lahir', 'ibu_tanggal_lahir'], 'safe'
            ],
            [['status_mukim'], 'string'], 
            [['status_mukim'], 'default', 'value' => 'Mukim'],
            [['sakit', 'izin', 'alpa'], 'integer'],
            [['kamar'], 'string', 'max' => 100],
            [['kategori_prestasi', 'prestasi', 'riwayat_penyakit'], 'string', 'max' => 255],
        ];
    }
    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'unit_id' => 'Unit ID',
            'nis' => 'Nis',
            'barcode' => 'Barcode',
            'nisn' => 'Nisn',
            'nama_lengkap' => 'Nama Lengkap',
            'jenis_kelamin' => 'Jenis Kelamin',
            'komplek' => 'Komplek',
            'kode_santri' => 'Kode Santri',
            'foto' => 'Foto',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'alamat_lengkap' => 'Alamat Lengkap',
            'nama_ayah' => 'Nama Ayah',
            'nama_ibu' => 'Nama Ibu',
            'no_telepon_wali' => 'No Telepon Wali',
            'status_aktif' => 'Status Aktif',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'tingkatan_quran' => 'Tingkatan Al-Qur\'an (Madin)',
            'tanggal_masuk' => 'Tanggal Masuk Pondok / Pesantren',
            'tahun_masuk_sekolah' => 'Tahun Masuk Sekolah',
            'status_mukim' => 'Status Asrama',
            'kamar' => 'Kamar / Asrama',
            'dapur_id' => 'Dapur Makan Santri',
            'berkas_kk' => 'Kartu Keluarga (KK)',
            'berkas_akta' => 'Akta Kelahiran',
            'berkas_skl' => 'SKL / Ijazah Terakhir',
            'berkas_prestasi' => 'Sertifikat Piagam / Prestasi',
            'berkas_rapor' => 'Rapor 2 Semester Terakhir',
            'file_kk' => 'Upload Kartu Keluarga (KK)',
            'file_akta' => 'Upload Akta Kelahiran',
            'file_skl' => 'Upload SKL / Ijazah',
            'file_prestasi' => 'Upload Sertifikat Piagam / Prestasi',
            'file_rapor' => 'Upload Rapor 2 Semester Terakhir',
        ];
    }

    /**
     * 🌟 DAFTAR DOKUMEN & BERKAS PERSYARATAN SANTRI
     * @return array
     */
    public function getDaftarBerkas($filterByPlan = true)
    {
        $items = [
            'kk' => [
                'kode' => 'kk',
                'field' => 'berkas_kk',
                'file_field' => 'file_kk',
                'judul' => 'Kartu Keluarga (KK)',
                'ket' => 'Scan / Fotokopi Kartu Keluarga asli santri',
                'file' => $this->berkas_kk,
                'icon' => 'fa-users',
                'color' => 'text-primary',
                'badge' => 'Wajib'
            ],
            'akta' => [
                'kode' => 'akta',
                'field' => 'berkas_akta',
                'file_field' => 'file_akta',
                'judul' => 'Akta Kelahiran',
                'ket' => 'Scan / Fotokopi akta kelahiran santri',
                'file' => $this->berkas_akta,
                'icon' => 'fa-baby',
                'color' => 'text-info',
                'badge' => 'Wajib'
            ],
            'skl' => [
                'kode' => 'skl',
                'field' => 'berkas_skl',
                'file_field' => 'file_skl',
                'judul' => 'SKL / Ijazah',
                'ket' => 'Surat Keterangan Lulus atau Ijazah sekolah asal',
                'file' => $this->berkas_skl,
                'icon' => 'fa-graduation-cap',
                'color' => 'text-success',
                'badge' => 'Penting'
            ],
            'prestasi' => [
                'kode' => 'prestasi',
                'field' => 'berkas_prestasi',
                'file_field' => 'file_prestasi',
                'judul' => 'Sertifikat Piagam / Prestasi',
                'ket' => 'Piagam lomba atau sertifikat prestasi santri (jika punya)',
                'file' => $this->berkas_prestasi,
                'icon' => 'fa-trophy',
                'color' => 'text-warning',
                'badge' => 'Pendukung'
            ],
            'rapor' => [
                'kode' => 'rapor',
                'field' => 'berkas_rapor',
                'file_field' => 'file_rapor',
                'judul' => 'Rapor 2 Semester Terakhir',
                'ket' => 'Nilai & identitas rapor 2 semester terakhir sekolah asal',
                'file' => $this->berkas_rapor,
                'icon' => 'fa-book-reader',
                'color' => 'text-danger',
                'badge' => 'Wajib'
            ],
        ];

        if ($filterByPlan && Yii::$app && Yii::$app->has('tenantManager')) {
            $category = Yii::$app->tenantManager->getPlanCategory();
            if ($category === \common\models\saas\SaasPlan::CATEGORY_PESANTREN) {
                // Paket khusus pesantren hanya butuh data KK, Akta, dan Sertifikat Piagam jika punya
                unset($items['skl'], $items['rapor']);
            }
        }

        return $items;
    }

    /**
     * Relasi ke Master Data Kamar Asrama
     * @return \yii\db\ActiveQuery
     */
    public function getKamarRel()
    {
        return $this->hasOne(\common\models\Kamar::class, ['id' => 'kamar_id']);
    }

    /**
     * 🌟 CARI PATH LOKASI FISIK FILE DI SERVER
     */
    public function getBerkasPath($jenis)
    {
        $field = 'berkas_' . $jenis;
        if (!isset($this->$field) || empty($this->$field)) {
            return null;
        }

        $fileName = basename((string)$this->$field);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return null;
        }

        $resolved = \common\components\SecurityHelper::resolveDocumentFile(
            'berkas_santri',
            $fileName,
            [
                Yii::getAlias('@backend/web/uploads/berkas_santri'),
                Yii::getAlias('@frontend/web/uploads/berkas_santri'),
                Yii::getAlias('@backend/web/uploads/berkas_ppdb'),
                Yii::getAlias('@frontend/web/uploads/berkas_ppdb'),
            ]
        );
        return $resolved;
    }

    /**
     * 🌟 URL WEB UNTUK AKSES BERKAS
     */
    public function getBerkasUrl($jenis)
    {
        $field = 'berkas_' . $jenis;
        if (!isset($this->$field) || empty($this->$field)) {
            return null;
        }

        $fileName = $this->$field;
        if (file_exists(Yii::getAlias('@backend/web/uploads/berkas_santri/') . $fileName)) {
            return Yii::getAlias('@web/uploads/berkas_santri/') . $fileName;
        }
        if (file_exists(Yii::getAlias('@backend/web/uploads/berkas_ppdb/') . $fileName)) {
            return Yii::getAlias('@web/uploads/berkas_ppdb/') . $fileName;
        }
        return Yii::getAlias('@web/uploads/berkas_santri/') . $fileName;
    }

    /**
     * 🌟 HITUNG KELENGKAPAN BERKAS DOKUMEN SANTRI
     */
    public function hitungKelengkapanBerkas()
    {
        $daftar = $this->getDaftarBerkas();
        $total = count($daftar);
        $terisi = 0;
        foreach ($daftar as $d) {
            if (!empty($d['file'])) {
                $terisi++;
            }
        }
        $persen = $total > 0 ? round(($terisi / $total) * 100) : 0;
        return [
            'total' => $total,
            'terisi' => $terisi,
            'persen' => $persen,
            'lengkap' => ($terisi === $total)
        ];
    }

    public function getKelas()
    {
        return $this->hasOne(Kelas::className(), ['id' => 'kelas_id']);
    }
    // =========================================================
    // FITUR KEUANGAN & KESANTRIAN: DETEKSI STATUS MUKIM / LAJU
    // =========================================================
    /**
     * Mendeteksi kategori santri secara akurat ('mukim' vs 'laju')
     * berdasarkan berbagai kolom data (status_mukim, komplek, kamar, status_santri, status_tinggal).
     * @return string 'mukim' | 'laju'
     */
    public function getKategoriMukimLaju()
    {
        // 1. Cek kolom status_mukim jika terisi eksplisit (Enum di DB: 'Mukim', 'Non-Mukim')
        $sm = strtolower(trim((string)$this->status_mukim));
        if (strpos($sm, 'non') !== false || strpos($sm, 'laju') !== false || strpos($sm, 'pulang') !== false || $sm === 'n') {
            return 'laju';
        }
        if ($sm === 'mukim' || $sm === 'mondok' || $sm === 'y' || strpos($sm, 'asrama') !== false) {
            return 'mukim';
        }

        // 2. Cek kolom asrama/gedung (Gedung A, Asrama Utama, dsb.)
        $komplek = strtolower(trim((string)$this->komplek));
        if (!empty($komplek) && $komplek !== '-' && strpos($komplek, 'laju') === false && strpos($komplek, 'non') === false) {
            return 'mukim';
        }

        // 3. Cek kamar asrama
        $kamar = trim((string)$this->kamar);
        if (!empty($kamar) && $kamar !== '-' && strtolower($kamar) !== 'laju') {
            return 'mukim';
        }

        // 4. Cek status_santri & status_tinggal
        $st = strtolower(trim((string)$this->status_tinggal));
        if (strpos($st, 'non') !== false || strpos($st, 'orang tua') !== false || strpos($st, 'rumah') !== false) {
            return 'laju';
        }
        if (strpos($st, 'mukim') !== false || strpos($st, 'mondok') !== false || strpos($st, 'asrama') !== false || strpos($st, 'pesantren') !== false || strpos($st, 'kost') !== false) {
            return 'mukim';
        }

        $ss = strtolower(trim((string)$this->status_santri));
        if (strpos($ss, 'laju') !== false || strpos($ss, 'non') !== false) {
            return 'laju';
        }
        if (strpos($ss, 'mukim') !== false || strpos($ss, 'mondok') !== false) {
            return 'mukim';
        }

        return 'mukim'; // Default santri pondok adalah mukim
    }

    public function getIsLaju()
    {
        return $this->getKategoriMukimLaju() === 'laju';
    }

    public function getIsMukim()
    {
        return $this->getKategoriMukimLaju() === 'mukim';
    }

    public function getLabelMukimLaju()
    {
        return $this->getIsMukim() ? 'Mukim (Mondok)' : 'Laju (Pulang Pergi)';
    }
    /**
     * Gets query for [[Nilais]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getNilais()
    {
        return $this->hasMany(Nilai::class, ['santri_id' => 'id']);
    }

    /**
     * Gets query for [[Presensis]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPresensis()
    {
        return $this->hasMany(Presensi::class, ['santri_id' => 'id']);
    }

    /**
     * Gets query for [[Unit]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::class, ['id' => 'unit_id']);
    }
    // Relasi ke kelas Madin (Malam) - INI YANG BARU
   public function getKelasMadin()
   {
       return $this->hasOne(Kelas::className(), ['id' => 'kelas_madin_id']);
   }

   /**
    * Relasi ke Dapur Makan Santri
    */
   public function getDapur()
   {
       return $this->hasOne(Dapur::class, ['id' => 'dapur_id']);
   }
   /**
     * SINKRONISASI DUA ARAH (TWO-WAY SYNC)
     * Otomatis mengupdate tabel kelas_santri saat data santri diubah/ditambah dari Form Santri
     */
   /**
     * SINKRONISASI DUA ARAH (TWO-WAY SYNC)
     * Otomatis mengupdate tabel kelas_santri saat data santri diubah/ditambah dari Form Santri
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        // ========================================================
        // 1. SINKRONISASI KELAS FORMAL (MI/MTs/MA)
        // ========================================================
        if ($insert || array_key_exists('kelas_id', $changedAttributes)) {
            $oldKelasId = $insert ? null : $changedAttributes['kelas_id'];
            $newKelasId = $this->kelas_id;

            if ($oldKelasId != $newKelasId) {
                // Hapus data lama di tabel kelas_santri (jika sebelumnya punya kelas)
                if ($oldKelasId) {
                    \common\models\KelasSantri::deleteAll(['santri_id' => $this->id, 'kelas_id' => $oldKelasId]);
                }
                
                // Masukkan data baru HANYA jika belum ada di database (Anti-Duplicate Error)
                if ($newKelasId) {
                    $sudahAda = \common\models\KelasSantri::find()
                        ->where(['kelas_id' => $newKelasId, 'santri_id' => $this->id])
                        ->exists();

                    if (!$sudahAda) {
                        $ks = new \common\models\KelasSantri();
                        $ks->kelas_id = $newKelasId;
                        $ks->santri_id = $this->id;
                        $ks->save(false);
                    }
                }
            }
        }

        // ========================================================
        // 2. SINKRONISASI KELAS MADIN
        // ========================================================
        if ($insert || array_key_exists('kelas_madin_id', $changedAttributes)) {
            $oldMadinId = $insert ? null : $changedAttributes['kelas_madin_id'];
            $newMadinId = $this->kelas_madin_id;

            if ($oldMadinId != $newMadinId) {
                // Hapus data lama di tabel kelas_santri
                if ($oldMadinId) {
                    \common\models\KelasSantri::deleteAll(['santri_id' => $this->id, 'kelas_id' => $oldMadinId]);
                }
                
                // Masukkan data baru HANYA jika belum ada di database (Anti-Duplicate Error)
                if ($newMadinId) {
                    $sudahAdaMadin = \common\models\KelasSantri::find()
                        ->where(['kelas_id' => $newMadinId, 'santri_id' => $this->id])
                        ->exists();

                    if (!$sudahAdaMadin) {
                        $ks = new \common\models\KelasSantri();
                        $ks->kelas_id = $newMadinId;
                        $ks->santri_id = $this->id;
                        $ks->save(false);
                    }
                }
            }
        }
    }
    // ========================================================
    // 🌟 SUNTIKAN KEBAL ERROR "ID UNIT TIDAK VALID" UNTUK GURU
    // ========================================================
    public function beforeValidate()
    {
        // 1. Cek apakah yang sedang login adalah Guru dan ini proses Edit (bukan tambah data baru)
        if (\Yii::$app->has('user') && !\Yii::$app->user->isGuest) {
            $user = \Yii::$app->user->identity;
            if (isset($user->role) && $user->role === 'guru' && !$this->isNewRecord) {
                
                // 2. Tarik data asli santri dari database sebagai tameng pelindung
                $dataAsli = static::findOne($this->id);
                
                if ($dataAsli) {
                    // 3. Kembalikan ID Unit ke asalnya! 
                    // Abaikan dan tolak nilai kosong atau -1 yang dikirim paksa oleh sistem/form
                    $this->unit_id = $dataAsli->unit_id;
                    
                    // (Opsional) Amankan juga ID Kelas agar guru tidak tidak sengaja memindahkan kelas anak
                    $this->kelas_id = $dataAsli->kelas_id; 
                }
            }
        }
        
        return parent::beforeValidate();
    }

    public function setPin(string $plainPin): void
    {
        $this->pin_transaksi = Yii::$app->security->generatePasswordHash($plainPin);
    }

    public function verifyPin(string $inputPin): bool
    {
        $stored = (string)($this->pin_transaksi ?? '');
        $inputPin = trim($inputPin);
        if ($stored === '' || $inputPin === '') {
            return false;
        }

        if (strpos($stored, '$2y$') === 0 || strpos($stored, '$2a$') === 0 || strpos($stored, '$2b$') === 0) {
            return Yii::$app->security->validatePassword($inputPin, $stored);
        }

        return false;
    }

    // =========================================================================
    // 🌟 FITUR PEMBATASAN UANG SAKU OLEH WALI SANTRI (LIMIT HARIAN) 🌟
    // =========================================================================

    /**
     * Menghitung total pengeluaran uang saku santri pada hari ini (00:00 - 23:59)
     * Mencakup jajan kantin dan penarikan tunai Bank Mini.
     */
    public function getTotalPengeluaranHariIni()
    {
        $todayStart = date('Y-m-d 00:00:00');
        $todayEnd = date('Y-m-d 23:59:59');

        $total = (int) \common\models\RiwayatUangSaku::find()
            ->where(['santri_id' => $this->id, 'jenis_transaksi' => 'Keluar'])
            ->andWhere(['between', 'created_at', $todayStart, $todayEnd])
            ->sum('nominal');

        return $total;
    }

    /**
     * Mengambil sisa limit harian santri hari ini.
     * Mengembalikan null jika wali santri tidak membatasi (unlimited / 0).
     */
    public function getSisaLimitHariIni()
    {
        $limit = (int) ($this->limit_harian_uang_saku ?? 0);
        if ($limit <= 0) {
            return null; // Bebas / Unlimited
        }

        $terpakai = $this->getTotalPengeluaranHariIni();
        return max(0, $limit - $terpakai);
    }

    /**
     * Memvalidasi apakah transaksi penarikan / jajan baru diperbolehkan berdasarkan limit wali santri
     */
    public function cekBisaTransaksiUangSaku($nominal)
    {
        $nominal = (int) $nominal;
        if ($nominal <= 0) {
            return [
                'allowed' => false,
                'limit' => (int) ($this->limit_harian_uang_saku ?? 0),
                'terpakai' => 0,
                'sisa' => null,
                'message' => 'Nominal transaksi harus lebih dari 0.'
            ];
        }

        $limit = (int) ($this->limit_harian_uang_saku ?? 0);
        $terpakai = $this->getTotalPengeluaranHariIni();

        if ($limit <= 0) {
            return [
                'allowed' => true,
                'limit' => 0,
                'terpakai' => $terpakai,
                'sisa' => null,
                'message' => 'Transaksi diperbolehkan (tanpa batasan limit harian).'
            ];
        }

        $sisa = max(0, $limit - $terpakai);

        if (($terpakai + $nominal) > $limit) {
            $pesan = '🛑 <b>TRANSAKSI DITOLAK! Melebihi Batas Harian Uang Saku.</b><br>' .
                     'Wali santri membatasi pengeluaran maksimal <b>Rp ' . number_format($limit, 0, ',', '.') . ' / hari</b>.<br>' .
                     'Total belanja/penarikan hari ini: <b>Rp ' . number_format($terpakai, 0, ',', '.') . '</b><br>' .
                     'Sisa kuota hari ini: <b>Rp ' . number_format($sisa, 0, ',', '.') . '</b><br>' .
                     '<small class="text-muted">Untuk menaikkan batas belanja, hubungi wali santri melalui Portal SIAKAD.</small>';

            return [
                'allowed' => false,
                'limit' => $limit,
                'terpakai' => $terpakai,
                'sisa' => $sisa,
                'message' => $pesan
            ];
        }

        return [
            'allowed' => true,
            'limit' => $limit,
            'terpakai' => $terpakai,
            'sisa' => $sisa - $nominal,
            'message' => 'Transaksi disetujui.'
        ];
    }

    /**
     * Mengambil daftar tagihan prioritas santri (Lewat jatuh tempo atau tempo <= 7 hari lagi)
     */
    public function getTagihanPrioritas()
    {
        $unpaid = \common\models\Tagihan::find()
            ->where(['santri_id' => $this->id])
            ->andWhere(['!=', 'status_tagihan', 'Lunas'])
            ->orderBy(['jatuh_tempo' => SORT_ASC])
            ->all();

        $now = strtotime(date('Y-m-d'));
        $overdue = [];
        $dueSoon = [];
        $totalNominal = 0;

        foreach ($unpaid as $t) {
            $tempo = strtotime($t->jatuh_tempo);
            $diffDays = (int) ceil(($tempo - $now) / 86400);

            $sisaNominal = (float) $t->getSisaTagihan();
            if ($diffDays < 0) {
                $overdue[] = [
                    'model' => $t,
                    'diffDays' => abs($diffDays),
                    'status' => 'overdue',
                    'label' => 'Lewat ' . abs($diffDays) . ' Hari'
                ];
                $totalNominal += $sisaNominal;
            } elseif ($diffDays <= 7) {
                $dueSoon[] = [
                    'model' => $t,
                    'diffDays' => $diffDays,
                    'status' => 'due_soon',
                    'label' => ($diffDays == 0 ? 'Hari Ini' : ($diffDays == 1 ? 'Besok (H-1)' : "H-{$diffDays}"))
                ];
                $totalNominal += $sisaNominal;
            }
        }

        return [
            'overdue' => $overdue,
            'dueSoon' => $dueSoon,
            'allPriority' => array_merge($overdue, $dueSoon),
            'count' => count($overdue) + count($dueSoon),
            'countOverdue' => count($overdue),
            'overdueCount' => count($overdue),
            'countDueSoon' => count($dueSoon),
            'dueSoonCount' => count($dueSoon),
            'totalNominal' => $totalNominal,
        ];
    }

    /**
     * 🔍 Mengembalikan seluruh data Santri yang berelasi eksplisit dengan akun User (multi-anak).
     *
     * @param \common\models\User|object|int $user
     * @return static[]
     */
    public static function findAllByUser($user): array
    {
        if (!$user) {
            return [];
        }

        $userId = null;
        if (is_object($user)) {
            if (empty($user->id)) {
                return [];
            }
            if (method_exists($user, 'isWali') && !$user->isWali()) {
                return [];
            }
            $userId = (int)$user->id;
        } elseif (is_int($user) || (is_string($user) && ctype_digit(trim($user)))) {
            $userId = (int)$user;
        }

        if ($userId === null || $userId <= 0) {
            return [];
        }

        return self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['id' => SORT_ASC])
            ->all();
    }

    /**
     * 🔍 Menemukan data Santri yang berelasi secara eksplisit dengan User akun (Wali Santri / Santri)
     * Hanya mencocokkan berdasarkan relasi eksplisit santri.user_id untuk mencegah account takeover
     * via tabrakan/normalisasi username vs NIS/NISN (CRIT-02).
     * Mendukung multi-anak via $preferredSantriId atau session 'wali_active_santri_id'.
     *
     * @param \common\models\User|object|int $user
     * @param int|null $preferredSantriId
     * @return static|null
     */
    public static function findByUser($user, ?int $preferredSantriId = null)
    {
        if (!$user) {
            return null;
        }

        $userId = null;
        if (is_object($user)) {
            if (empty($user->id)) {
                return null;
            }
            if (method_exists($user, 'isWali') && !$user->isWali()) {
                return null;
            }
            $userId = (int)$user->id;
        } elseif (is_int($user) || (is_string($user) && ctype_digit(trim($user)))) {
            $userId = (int)$user;
        }

        if ($userId === null || $userId <= 0) {
            return null;
        }

        $targetId = $preferredSantriId;
        if (($targetId === null || $targetId <= 0) && Yii::$app && Yii::$app->has('session')) {
            $sessionSantriId = (int)Yii::$app->session->get('wali_active_santri_id', 0);
            if ($sessionSantriId > 0) {
                $targetId = $sessionSantriId;
            }
        }

        if ($targetId !== null && $targetId > 0) {
            $preferred = self::find()
                ->where(['id' => $targetId, 'user_id' => $userId])
                ->one();
            if ($preferred !== null) {
                return $preferred;
            }
        }

        return self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['id' => SORT_ASC])
            ->one();
    }

    /**
     * Generate NIS resmi baru untuk santri baru (Format: SNT + 2 digit tahun + 4 digit urut, e.g. SNT260095)
     * @return string
     */
    public static function generateNextNis()
    {
        $db = Yii::$app->db;
        $isPgsql = ($db->driverName === 'pgsql');
        $inTransaction = ($db->getTransaction() !== null);
        $sessionLockAcquired = false;

        if ($isPgsql) {
            if ($inTransaction) {
                $db->createCommand("SELECT pg_advisory_xact_lock(hashtext('santri_generate_next_nis'))")->execute();
            } else {
                $db->createCommand("SELECT pg_advisory_lock(hashtext('santri_generate_next_nis'))")->execute();
                $sessionLockAcquired = true;
            }
        }

        try {
            $yearPrefix = 'SNT' . date('y');
            $rows = (new \yii\db\Query())
                ->select(['nis'])
                ->from('santri')
                ->where(['like', 'nis', $yearPrefix . '%', false])
                ->all($db);

            $maxNum = 0;
            foreach ($rows as $row) {
                $val = trim($row['nis'] ?? '');
                if (preg_match('/^SNT\d{2}(\d{4})$/i', $val, $matches)) {
                    $num = (int)$matches[1];
                    if ($num > $maxNum) {
                        $maxNum = $num;
                    }
                }
            }
            $nextNum = $maxNum + 1;
            return $yearPrefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        } finally {
            if ($sessionLockAcquired) {
                try {
                    $db->createCommand("SELECT pg_advisory_unlock(hashtext('santri_generate_next_nis'))")->execute();
                } catch (\Throwable $e) {
                    Yii::warning('Gagal melepas advisory lock santri_generate_next_nis: ' . $e->getMessage(), __METHOD__);
                }
            }
        }
    }

    /**
     * Helper getter nama wali / orang tua
     */
    public function getNama_wali()
    {
        return $this->nama_ayah ?: ($this->nama_ibu ?: 'Orang Tua / Wali');
    }

    /**
     * Helper getter nomor telepon wali
     */
    public function getNo_hp_wali()
    {
        return $this->no_telepon_wali ?: '';
    }

    /**
     * Otomatisasi penyesuaian status_mukim dan fasilitas asrama/dapur berdasarkan paket langganan
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if (\Yii::$app->has('tenantManager')) {
            $tm = \Yii::$app->tenantManager;
            if ($tm->isPesantrenOnly()) {
                // Seluruh santri pondok wajib Mukim
                $this->status_mukim = 'Mukim';
            } elseif ($tm->isSekolahOnly()) {
                // Seluruh siswa sekolah wajib Laju (Non-Mukim), bersihkan asrama & dapur
                $this->status_mukim = 'Non-Mukim';
                $this->komplek = null;
                $this->kamar = null;
                $this->kamar_id = null;
                $this->dapur_id = null;
                $this->kelas_madin_id = null;
            } elseif ($tm->isYayasan()) {
                // Jika Yayasan memilih Non-Mukim (Laju), bersihkan data asrama & dapur
                if ($this->status_mukim === 'Non-Mukim') {
                    $this->komplek = null;
                    $this->kamar = null;
                    $this->kamar_id = null;
                    $this->dapur_id = null;
                }
            }
        }

        return true;
    }

}

