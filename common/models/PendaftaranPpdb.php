<?php
namespace common\models;

use Yii;

class PendaftaranPpdb extends \yii\db\ActiveRecord
{
    const SCENARIO_PUBLIC_REGISTER = 'public_register';

    public static function tableName()
    {
        return 'pendaftaran_ppdb';
    }

    /**
     * {@inheritdoc}
     */
    public function optimisticLock()
    {
        return 'lock_version';
    }

    public static function getTableSchema()
    {
        try {
            return parent::getTableSchema();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public $file_kk;
    public $file_akta;
    public $file_rapor;
    public $file_foto;
    public $file_ijazah;
    public $file_prestasi;

    /** @var string|null Password awal akun Wali Santri (hanya untuk notifikasi satu kali saat diterima) */
    public $initialWaliPassword = null;

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $forbiddenInPublic = [
            'santri_id', 'token_daftar_ulang', 'token_expires_at', 'status_pendaftaran', 'status_daftar_ulang',
            'catatan_panitia', 'berkas_kk', 'berkas_akta', 'berkas_rapor', 'berkas_foto',
            'berkas_ijazah', 'berkas_prestasi', 'pesan_wa_terkirim', 'waktu_wa_terkirim',
            'tanggal_daftar_ulang', 'created_by', 'no_pendaftaran',
        ];
        $defaultAttrs = $scenarios[self::SCENARIO_DEFAULT] ?? [];
        $scenarios[self::SCENARIO_PUBLIC_REGISTER] = array_values(array_diff($defaultAttrs, $forbiddenInPublic));
        // Mark internal linkage/token fields unsafe for mass-assignment in default form scenario
        $unsafeInForm = ['santri_id', 'token_daftar_ulang', 'token_expires_at'];
        $scenarios[self::SCENARIO_DEFAULT] = array_map(function ($attr) use ($unsafeInForm) {
            return in_array($attr, $unsafeInForm, true) ? '!' . $attr : $attr;
        }, $defaultAttrs);
        return $scenarios;
    }

    public function attributes()
    {
        try {
            $schema = static::getTableSchema();
            if ($schema !== null) {
                return array_keys($schema->columns);
            }
        } catch (\Throwable $e) {}

        return [
            'id', 'no_pendaftaran', 'tanggal_daftar', 'nama_lengkap', 'nik', 'nisn',
            'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'pilihan_unit_id',
            'jalur_pendaftaran', 'jenis_pendaftaran', 'alamat_lengkap', 'desa_kelurahan',
            'kecamatan', 'kota_kabupaten', 'provinsi', 'asal_sekolah', 'npsn_sekolah_asal',
            'status_sekolah_asal', 'alamat_sekolah_asal', 'nama_ayah', 'pekerjaan_ayah',
            'pendidikan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'pendidikan_ibu', 'no_hp_ortu',
            'anak_ke', 'jumlah_saudara', 'prestasi', 'sumber_informasi', 'catatan_panitia',
            'status_pendaftaran', 'created_at', 'created_by',
            'berkas_kk', 'berkas_akta', 'berkas_rapor', 'berkas_foto', 'berkas_ijazah', 'berkas_prestasi',
            'token_daftar_ulang', 'status_daftar_ulang', 'tanggal_daftar_ulang', 'santri_id',
            'pesan_wa_terkirim', 'waktu_wa_terkirim', 'tahun_masuk_sekolah', 'lock_version'
        ];
    }

    public function rules()
    {
        return [
            [['nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'desa_kelurahan', 'kecamatan', 'kota_kabupaten', 'provinsi', 'alamat_lengkap', 'asal_sekolah', 'no_hp_ortu'], 'required'],
            [['tanggal_daftar', 'tanggal_lahir', 'created_at', 'tanggal_daftar_ulang', 'waktu_wa_terkirim'], 'safe'],
            [['pilihan_unit_id', 'anak_ke', 'jumlah_saudara', 'santri_id', 'pesan_wa_terkirim', 'lock_version'], 'integer'],
            [['lock_version'], 'default', 'value' => 0],
            [['tahun_masuk_sekolah'], 'default', 'value' => null],
            [['tahun_masuk_sekolah'], 'integer', 'min' => 1990, 'max' => 2100],
            [['alamat_lengkap', 'alamat_sekolah_asal', 'catatan_panitia', 'status_pendaftaran', 'prestasi', 'status_daftar_ulang'], 'string'],
            [['no_pendaftaran', 'jalur_pendaftaran', 'status_sekolah_asal', 'pendidikan_ayah', 'pendidikan_ibu', 'created_by'], 'string', 'max' => 50],
            [['nik', 'nisn'], 'trim'],
            [['nik', 'nisn'], 'default', 'value' => null],
            [['nik', 'nisn', 'npsn_sekolah_asal', 'no_hp_ortu'], 'string', 'max' => 20],
            [['nik'], 'match', 'pattern' => '/^\d{16}$/', 'skipOnEmpty' => true, 'message' => 'NIK harus terdiri dari tepat 16 digit angka.'],
            [['nisn'], 'match', 'pattern' => '/^\d{10}$/', 'skipOnEmpty' => true, 'message' => 'NISN harus terdiri dari tepat 10 digit angka.'],
            [['nik'], 'unique', 'skipOnEmpty' => true, 'message' => 'NIK ini sudah terdaftar pada data pendaftaran PPDB.'],
            [['nisn'], 'unique', 'skipOnEmpty' => true, 'message' => 'NISN ini sudah terdaftar pada data pendaftaran PPDB.'],
            [['nama_lengkap', 'asal_sekolah'], 'string', 'max' => 150],
            [['jenis_kelamin'], 'string', 'max' => 1],
            [['tempat_lahir', 'desa_kelurahan', 'kecamatan', 'kota_kabupaten', 'provinsi', 'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu'], 'string', 'max' => 100],
            [['no_pendaftaran'], 'unique'],
            [['sumber_informasi'], 'string', 'max' => 100],
            [['token_daftar_ulang'], 'string', 'max' => 64],
            [['jenis_pendaftaran'], 'required'],
            [['jenis_pendaftaran'], 'string'],
            ['jenis_pendaftaran', 'validasiWajibMondokMA'],
            [['file_kk', 'file_akta', 'file_rapor', 'file_ijazah', 'file_prestasi'], 'file', 'skipOnEmpty' => true, 'extensions' => 'pdf, jpg, jpeg, png', 'maxSize' => 1024 * 1024 * 5],
            [['file_foto'], 'file', 'skipOnEmpty' => true, 'extensions' => 'jpg, jpeg, png', 'maxSize' => 1024 * 1024 * 3],
        ];
    }

    public function attributeLabels()
    {
        return [
            'no_pendaftaran' => 'No. Pendaftaran',
            'nama_lengkap' => 'Nama Lengkap Calon Santri',
            'asal_sekolah' => 'Asal Sekolah',
            'kota_kabupaten' => 'Kota / Kabupaten',
            'no_hp_ortu' => 'No. WhatsApp Ortu',
            'status_pendaftaran' => 'Status Pendaftaran',
            'prestasi' => 'Prestasi yang Pernah Diraih',
            'nisn' => 'NISN',
            'tanggal_daftar' => 'Tanggal Pendaftaran',
            'sumber_informasi' => 'Sumber Informasi PPDB',
            'berkas_kk' => 'Fotokopi Kartu Keluarga (KK) 2 lembar',
            'berkas_akta' => 'Fotokopi Akta Kelahiran',
            'berkas_rapor' => 'Fotokopi Rapor 2 semester terakhir',
            'berkas_foto' => 'Pas foto 3x4 berwarna (4 lembar)',
            'berkas_ijazah' => 'Surat Keterangan Lulus / Ijazah',
            'berkas_prestasi' => 'Sertifikat/Piagam Prestasi (Jalur Prestasi)',
            'status_daftar_ulang' => 'Status Daftar Ulang',
            'tanggal_daftar_ulang' => 'Waktu Daftar Ulang',
            'santri_id' => 'Santri Terhubung',
            'pesan_wa_terkirim' => 'Status WA',
            'waktu_wa_terkirim' => 'Waktu WA Terkirim',
            'tahun_masuk_sekolah' => 'Tahun Masuk Sekolah',
        ];
    }

    public function validasiWajibMondokMA($attribute, $params)
    {
        // Jika tenant berlangganan paket khusus sekolah, tidak ada kewajiban mondok
        if (\Yii::$app->has('tenantManager') && !\Yii::$app->tenantManager->allowsPesantrenFeatures()) {
            return;
        }

        try {
            $unit = \common\models\UnitPendidikan::findOne($this->pilihan_unit_id);
            if ($unit) {
                $namaUnit = strtolower($unit->nama_unit);
                if (preg_match('/\bma\b|madrasah\s+aliyah/i', $namaUnit)) {
                    if ($this->jenis_pendaftaran !== 'Sekolah & Mondok') {
                        $this->addError($attribute, '🛑 KHUSUS JENJANG MA: Calon santri WAJIB memilih "Sekolah & Mondok". Tidak menerima status laju.');
                    }
                }
            }
        } catch (\Throwable $e) {}
    }

    /**
     * Otomatisasi jenis pendaftaran berlandaskan paket langganan tenant
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if (\Yii::$app->has('tenantManager')) {
            $tm = \Yii::$app->tenantManager;
            if ($tm->isPesantrenOnly()) {
                if ($this->jenis_pendaftaran === 'Hanya Sekolah') {
                    $this->jenis_pendaftaran = 'Hanya Mondok';
                }
            } elseif ($tm->isSekolahOnly()) {
                $this->jenis_pendaftaran = 'Hanya Sekolah';
            }
        }

        // Otomatisasi tahun_masuk_sekolah bila mendaftar ke unit sekolah formal
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $jenisLower = strtolower(trim((string)$this->jenis_pendaftaran));
        $isSekolahFormal = ($this->pilihan_unit_id && (int)$this->pilihan_unit_id > 0 && (int)$this->pilihan_unit_id !== $pesantrenUnitId && $jenisLower !== 'hanya mondok');
        if ($isSekolahFormal) {
            if (empty($this->tahun_masuk_sekolah)) {
                $this->tahun_masuk_sekolah = Santri::resolveActiveTahunMasukSekolah((int)$this->pilihan_unit_id);
            }
        } else {
            $this->tahun_masuk_sekolah = null;
        }

        return true;
    }

    /**
     * Relasi ke Data Santri
     */
    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    /**
     * Pastikan token pendaftaran ulang sudah ada & memiliki masa berlaku 30 hari
     */
    public function ensureToken()
    {
        $needsNew = empty($this->token_daftar_ulang);
        if (!$needsNew && $this->hasAttribute('token_expires_at') && !empty($this->token_expires_at)) {
            $expTs = strtotime((string)$this->token_expires_at);
            if ($expTs !== false && $expTs < time()) {
                $needsNew = true;
            }
        }
        if ($needsNew) {
            $this->token_daftar_ulang = bin2hex(random_bytes(24));
            if ($this->hasAttribute('token_expires_at')) {
                $this->token_expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
            }
        } elseif ($this->hasAttribute('token_expires_at') && empty($this->token_expires_at)) {
            $this->token_expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
        }
        return $this->token_daftar_ulang;
    }

    /**
     * Mendapatkan URL lengkap formulir pendaftaran ulang
     */
    public function getDaftarUlangUrl()
    {
        $token = $this->ensureToken();
        return \common\components\SecurityHelper::getFrontendBaseUrl() . '/index.php?r=site/daftar-ulang&token=' . urlencode((string)$token);
    }

    /**
     * Ambil nama unit pendidikan pilihan
     */
    public function getUnitName()
    {
        if ($this->pilihan_unit_id === 0 || $this->pilihan_unit_id === '0') {
            return 'Hanya Mondok / Pesantren Salaf';
        }
        $unit = \common\models\UnitPendidikan::findOne($this->pilihan_unit_id);
        return $unit ? $unit->nama_unit : 'Pesantren Terpadu';
    }

    /**
     * 🌟 SALIN FILE FISIK BERKAS DARI PRIVATE STORAGE PPDB KE PRIVATE STORAGE SANTRI
     */
    public function salinBerkasKeSantri($fileName)
    {
        if (empty($fileName)) {
            return;
        }
        $cleanName = basename(str_replace('\\', '/', (string)$fileName));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') {
            return;
        }

        $srcPath = \common\components\SecurityHelper::resolveDocumentFile('berkas_ppdb', $cleanName, [
            Yii::getAlias('@backend/web/uploads/berkas_ppdb'),
            Yii::getAlias('@frontend/web/uploads/berkas_ppdb'),
        ]);
        if ($srcPath === null) {
            return;
        }

        $dstPrivateDir = \common\components\SecurityHelper::getPrivateStorageDir('berkas_santri');
        @copy($srcPath, $dstPrivateDir . DIRECTORY_SEPARATOR . $cleanName);
    }

    /**
     * 🌟 SALIN PAS FOTO DARI PRIVATE STORAGE PPDB KE FOLDER FOTO PROFIL SANTRI
     */
    public function salinFotoKeSantri($fileName)
    {
        if (empty($fileName)) {
            return;
        }
        $cleanName = basename(str_replace('\\', '/', (string)$fileName));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') {
            return;
        }

        $srcPath = \common\components\SecurityHelper::resolveDocumentFile('berkas_ppdb', $cleanName, [
            Yii::getAlias('@backend/web/uploads/berkas_ppdb'),
            Yii::getAlias('@frontend/web/uploads/berkas_ppdb'),
        ]);
        if ($srcPath === null) {
            return;
        }

        $dstFotoDir = Yii::getAlias('@backend/web/uploads/santri');
        if (!is_dir($dstFotoDir)) {
            \yii\helpers\FileHelper::createDirectory($dstFotoDir, 0755, true);
        }
        @copy($srcPath, $dstFotoDir . DIRECTORY_SEPARATOR . $cleanName);
    }

    /**
     * 🌟 OTOMATIS MEMASUKKAN DATA CALON SANTRI KE DATABASE SANTRI
     * @return Santri
     */
    public function masukkanKeDatabaseSantri()
    {
        return Yii::$app->db->transaction(function () {
            // 1. Cek apakah sudah pernah dimasukkan ke tabel santri
            if ($this->santri_id) {
                $santri = Santri::findOne($this->santri_id);
                if ($santri) {
                    $updated = false;
                    // Perbarui jika ada kelengkapan baru dari PPDB
                    if (!empty($this->berkas_foto) && empty($santri->foto)) {
                        $santri->foto = $this->berkas_foto;
                        $this->salinFotoKeSantri($this->berkas_foto);
                        $updated = true;
                    }
                    if (!empty($this->berkas_kk) && empty($santri->berkas_kk)) {
                        $santri->berkas_kk = $this->berkas_kk;
                        $this->salinBerkasKeSantri($this->berkas_kk);
                        $updated = true;
                    }
                    if (!empty($this->berkas_akta) && empty($santri->berkas_akta)) {
                        $santri->berkas_akta = $this->berkas_akta;
                        $this->salinBerkasKeSantri($this->berkas_akta);
                        $updated = true;
                    }
                    if (!empty($this->berkas_rapor) && empty($santri->berkas_rapor)) {
                        $santri->berkas_rapor = $this->berkas_rapor;
                        $this->salinBerkasKeSantri($this->berkas_rapor);
                        $updated = true;
                    }
                    if (!empty($this->berkas_ijazah) && empty($santri->berkas_skl)) {
                        $santri->berkas_skl = $this->berkas_ijazah;
                        $this->salinBerkasKeSantri($this->berkas_ijazah);
                        $updated = true;
                    }
                    if (!empty($this->berkas_prestasi) && empty($santri->berkas_prestasi)) {
                        $santri->berkas_prestasi = $this->berkas_prestasi;
                        $this->salinBerkasKeSantri($this->berkas_prestasi);
                        $updated = true;
                    }

                    // Sinkronkan tahun_masuk_sekolah & tanggal_masuk pondok tanpa menimpa tanggal masuk pondok yang sudah ada
                    $pesantrenUnitId = User::resolvePesantrenUnitId();
                    $jenisLower = strtolower(trim((string)$this->jenis_pendaftaran));
                    $isMondok = !in_array($jenisLower, ['hanya sekolah', 'laju', 'non-mukim'], true);
                    $isSekolahFormal = ($this->pilihan_unit_id && (int)$this->pilihan_unit_id > 0 && (int)$this->pilihan_unit_id !== $pesantrenUnitId && $jenisLower !== 'hanya mondok');
                    if ($isMondok && empty($santri->tanggal_masuk)) {
                        $santri->tanggal_masuk = $this->tanggal_daftar ?: date('Y-m-d');
                        $updated = true;
                    }
                    if ($isSekolahFormal && empty($santri->tahun_masuk_sekolah)) {
                        $santri->tahun_masuk_sekolah = (int)$this->tahun_masuk_sekolah ?: Santri::resolveActiveTahunMasukSekolah((int)$this->pilihan_unit_id);
                        $updated = true;
                    }
                    if ($updated) {
                        $santri->save(false);
                    }
                    return $santri;
                }
            }

            // Cek berdasarkan NISN jika ada
            if (!empty($this->nisn)) {
                $santri = Santri::find()->where(['nisn' => $this->nisn])->one();
                if ($santri) {
                    $pesantrenUnitId = User::resolvePesantrenUnitId();
                    $jenisLower = strtolower(trim((string)$this->jenis_pendaftaran));
                    $isMondok = !in_array($jenisLower, ['hanya sekolah', 'laju', 'non-mukim'], true);
                    $isSekolahFormal = ($this->pilihan_unit_id && (int)$this->pilihan_unit_id > 0 && (int)$this->pilihan_unit_id !== $pesantrenUnitId && $jenisLower !== 'hanya mondok');
                    $updatedExisting = false;
                    if (!empty($this->berkas_foto) && empty($santri->foto)) {
                        $santri->foto = $this->berkas_foto;
                        $this->salinFotoKeSantri($this->berkas_foto);
                        $updatedExisting = true;
                    }
                    if ($isMondok && empty($santri->tanggal_masuk)) {
                        $santri->tanggal_masuk = $this->tanggal_daftar ?: date('Y-m-d');
                        $updatedExisting = true;
                    }
                    if ($isSekolahFormal && empty($santri->tahun_masuk_sekolah)) {
                        $santri->tahun_masuk_sekolah = (int)$this->tahun_masuk_sekolah ?: Santri::resolveActiveTahunMasukSekolah((int)$this->pilihan_unit_id);
                        $updatedExisting = true;
                    }
                    if ($updatedExisting) {
                        $santri->save(false);
                    }
                    $this->santri_id = $santri->id;
                    $this->save(false);
                    return $santri;
                }
            }

            // 2. Buat data Santri Baru Resmi
            $pesantrenUnitId = User::resolvePesantrenUnitId();
            $jenisLower = strtolower(trim((string)$this->jenis_pendaftaran));
            $isMondok = !in_array($jenisLower, ['hanya sekolah', 'laju', 'non-mukim'], true);
            $isSekolahFormal = ($this->pilihan_unit_id && (int)$this->pilihan_unit_id > 0 && (int)$this->pilihan_unit_id !== $pesantrenUnitId && $jenisLower !== 'hanya mondok');
            $tahunMasukSekolah = $isSekolahFormal
                ? ((int)$this->tahun_masuk_sekolah ?: Santri::resolveActiveTahunMasukSekolah((int)$this->pilihan_unit_id))
                : null;

            $santri = new Santri();
            $santri->nis = Santri::generateNextNis();
            $santri->barcode = $santri->nis;
            $santri->nama_lengkap = mb_substr((string)$this->nama_lengkap, 0, 100);
            $santri->jenis_kelamin = $this->jenis_kelamin;
            $santri->tempat_lahir = mb_substr((string)$this->tempat_lahir, 0, 50);
            $santri->tanggal_lahir = $this->tanggal_lahir;
            $santri->nisn = $this->nisn ?: null;
            $santri->no_kk = null;
            $santri->anak_ke = $this->anak_ke ?: null;
            $santri->jumlah_saudara = $this->jumlah_saudara ?: null;
            $santri->alamat_lengkap = $this->alamat_lengkap;
            $santri->desa_kelurahan = $this->desa_kelurahan;
            $santri->kecamatan = $this->kecamatan;
            $santri->kota_kabupaten = $this->kota_kabupaten;
            $santri->provinsi = $this->provinsi;
            $santri->asal_sekolah = $this->asal_sekolah;
            $santri->alamat_asal_sekolah = $this->alamat_sekolah_asal ?: null;
            $santri->nama_ayah = $this->nama_ayah ?: null;
            $santri->ayah_pekerjaan = $this->pekerjaan_ayah ?: null;
            $santri->ayah_pendidikan = $this->pendidikan_ayah ?: null;
            $santri->nama_ibu = $this->nama_ibu ?: null;
            $santri->ibu_pekerjaan = $this->pekerjaan_ibu ?: null;
            $santri->ibu_pendidikan = $this->pendidikan_ibu ?: null;
            $santri->no_telepon_wali = $this->no_hp_ortu ?: null;
            $santri->unit_id = $isSekolahFormal ? (int)$this->pilihan_unit_id : null;
            $santri->status_mukim = $isMondok ? 'Mukim' : 'Non-Mukim';
            $santri->status_aktif = 1;
            $santri->status_santri = 'Aktif';
            $santri->tanggal_masuk = $isMondok ? ($this->tanggal_daftar ?: date('Y-m-d')) : null;
            $santri->tahun_masuk_sekolah = $tahunMasukSekolah;
            if (!empty($this->prestasi)) {
                $santri->prestasi = $this->prestasi;
            }

            // 🌟 OTOMATIS INPUT BERKAS & DOKUMEN DARI PPDB KE DATA SANTRI 🌟
            if (!empty($this->berkas_foto)) {
                $santri->foto = $this->berkas_foto;
                $this->salinFotoKeSantri($this->berkas_foto);
            }
            if (!empty($this->berkas_kk)) {
                $santri->berkas_kk = $this->berkas_kk;
                $this->salinBerkasKeSantri($this->berkas_kk);
            }
            if (!empty($this->berkas_akta)) {
                $santri->berkas_akta = $this->berkas_akta;
                $this->salinBerkasKeSantri($this->berkas_akta);
            }
            if (!empty($this->berkas_rapor)) {
                $santri->berkas_rapor = $this->berkas_rapor;
                $this->salinBerkasKeSantri($this->berkas_rapor);
            }
            if (!empty($this->berkas_ijazah)) {
                $santri->berkas_skl = $this->berkas_ijazah;
                $this->salinBerkasKeSantri($this->berkas_ijazah);
            }
            if (!empty($this->berkas_prestasi)) {
                $santri->berkas_prestasi = $this->berkas_prestasi;
                $this->salinBerkasKeSantri($this->berkas_prestasi);
            }

            if ($santri->save(false)) {
                $this->santri_id = $santri->id;
                $this->save(false);

                // Catat jejak awal pendidikan sekolah formal pada santri_riwayat_pendidikan
                if ($isSekolahFormal && $tahunMasukSekolah !== null) {
                    try {
                        $existsRiwayat = SantriRiwayatPendidikan::find()->where([
                            'santri_id' => (int)$santri->id,
                            'unit_id' => (int)$santri->unit_id,
                            'status' => SantriRiwayatPendidikan::STATUS_AKTIF,
                        ])->exists();
                        if (!$existsRiwayat) {
                            $unitModel = UnitPendidikan::findOne((int)$santri->unit_id);
                            $hist = new SantriRiwayatPendidikan();
                            $hist->santri_id = (int)$santri->id;
                            $hist->unit_id = (int)$santri->unit_id;
                            $hist->tahun_ajaran = $tahunMasukSekolah . '/' . ($tahunMasukSekolah + 1);
                            $hist->tahun_masuk_sekolah = (int)$tahunMasukSekolah;
                            $hist->jenjang = $unitModel ? \common\services\KelanjutanPendidikanService::detectJenjangFromUnit($unitModel) : null;
                            $hist->status = SantriRiwayatPendidikan::STATUS_AKTIF;
                            $hist->sumber = 'ppdb';
                            $hist->tanggal_mulai = $this->tanggal_daftar ?: date('Y-m-d');
                            $hist->catatan = 'Diterima melalui PPDB (' . ($this->no_pendaftaran ?: 'PPDB') . ')';
                            $hist->save(false);
                        }
                    } catch (\Throwable $e) {
                        Yii::warning('Gagal membuat riwayat awal PPDB: ' . $e->getMessage(), __METHOD__);
                    }
                }

                // 3. Buatkan akun login Siakad untuk Santri / Wali Santri
                $existingUser = User::find()->where(['username' => $santri->nis])->one();
                if (!$existingUser) {
                    $randomPassword = Yii::$app->security->generateRandomString(10);
                    $newUser = new User();
                    $newUser->username = $santri->nis;
                    $newUser->email = strtolower($santri->nis) . '@santri.pesantren.local';
                    $newUser->setPassword($randomPassword);
                    $newUser->generateAuthKey();
                    $newUser->role = 'walisantri';
                    $newUser->status = 10;
                    $newUser->unit_id = $santri->unit_id;
                    if ($newUser->save(false)) {
                        $this->initialWaliPassword = $randomPassword;
                        $santri->user_id = $newUser->id;
                        $santri->save(false, ['user_id']);
                    }
                } else {
                    $santri->user_id = $existingUser->id;
                    $santri->save(false, ['user_id']);
                }
            }

            return $santri;
        });
    }

    /**
     * 🌟 KIRIM NOTIFIKASI KELULUSAN / PENERIMAAN OTOMATIS LEWAT WHATSAPP (FONNTE)
     * @param string|null $initialPassword Password awal akun Wali Santri (dikirim satu kali saat penerimaan)
     * @return array
     */
    public function kirimNotifikasiWaPenerimaan(?string $initialPassword = null)
    {
        $this->ensureToken();
        $this->save(false);

        $santri = $this->santri_id ? Santri::findOne($this->santri_id) : null;
        $nis = $santri ? $santri->nis : '-';
        $unitName = $this->getUnitName();
        $linkDaftarUlang = $this->getDaftarUlangUrl();

        $brand = User::getPesantrenBrand();
        $brandFull = !empty($brand['full']) ? (string)$brand['full'] : 'Pondok Pesantren';
        $brandShort = !empty($brand['nama']) ? ucwords(strtolower((string)$brand['nama'])) : $brandFull;

        $tahunAjaranLabel = null;
        if (!empty($this->tahun_masuk_sekolah)) {
            $yr = (int)$this->tahun_masuk_sekolah;
            $tahunAjaranLabel = $yr . '/' . ($yr + 1);
        } else {
            $activeTa = TahunAkademik::find()->where(['status_aktif' => 1])->orderBy(['id' => SORT_DESC])->one();
            $tahunAjaranLabel = ($activeTa && !empty($activeTa->nama_tahun))
                ? trim((string)$activeTa->nama_tahun)
                : (date('Y') . '/' . ((int)date('Y') + 1));
        }

        $passToSend = $initialPassword ?: $this->initialWaliPassword;

        $pesan = "📢 *PENGUMUMAN KELULUSAN & PENERIMAAN SANTRI BARU*\n";
        $pesan .= "*{$brandFull}*\n";
        $pesan .= "Tahun Ajaran {$tahunAjaranLabel}\n";
        $pesan .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $pesan .= "Assalamu'alaikum Warahmatullahi Wabarakatuh,\n";
        $pesan .= "Yth. Bapak/Ibu Orang Tua/Wali dari Ananda:\n\n";
        $pesan .= "👤 *Nama Lengkap:* *" . trim($this->nama_lengkap) . "*\n";
        $pesan .= "🎫 *No. Pendaftaran:* *{$this->no_pendaftaran}*\n";
        $pesan .= "🏫 *Unit Pendidikan:* *{$unitName}*\n";
        $pesan .= "📋 *Jalur:* *{$this->jalur_pendaftaran}* ({$this->jenis_pendaftaran})\n";
        if ($nis !== '-') {
            $pesan .= "🆔 *NIS Resmi Santri:* *{$nis}*\n";
        }
        if ($nis !== '-' && !empty($passToSend)) {
            $pesan .= "\n🔐 *Akun Portal Wali Santri (Kredensial Awal):*\n";
            $pesan .= "• Username: *{$nis}*\n";
            $pesan .= "• Password Sementara: *{$passToSend}*\n";
            $pesan .= "_(Demi keamanan, harap segera ganti password setelah login pertama)_\n";
        }
        $pesan .= "\nAlhamdulillahirobbil'alamin, berdasarkan keputusan rapat seleksi panitia PPDB, Ananda dinyatakan:\n\n";
        $pesan .= "🎉 *D I T E R I M A* 🎉\n\n";
        $pesan .= "Sebagai Santri Baru di {$brandFull}.\n\n";
        $pesan .= "━━━━━━━━━━━━━━━━━━━━\n";
        $pesan .= "📝 *LANGKAH WAJIB BERIKUTNYA - DAFTAR ULANG:*\n";
        $pesan .= "Mohon segera melengkapi berkas pendaftaran ulang secara online melalui tautan resmi di bawah ini:\n\n";
        $pesan .= "👉 " . $linkDaftarUlang . "\n\n";
        $pesan .= "📂 *Berkas yang Perlu Diunggah:*\n";
        $pesan .= "1. Fotokopi Kartu Keluarga (KK) 2 lembar\n";
        $pesan .= "2. Fotokopi Akta Kelahiran\n";
        $pesan .= "3. Fotokopi Rapor 2 Semester Terakhir\n";
        $pesan .= "4. Pas Foto 3x4 Berwarna (4 lembar)\n";
        $pesan .= "5. Surat Keterangan Lulus / Ijazah (jika ada)\n";
        $pesan .= "6. Sertifikat/Piagam Prestasi (Jalur Prestasi)\n\n";
        $pesan .= "Apabila Bapak/Ibu memerlukan bantuan teknis pendaftaran ulang, silakan menghubungi Sekretariat Panitia PPDB.\n\n";
        $pesan .= "Wassalamu'alaikum Warahmatullahi Wabarakatuh.\n";
        $pesan .= "— *Panitia PPDB {$brandShort}* —";

        // Hapus password sementara dari memori model setelah dipakai sekali
        $this->initialWaliPassword = null;

        $res = \common\components\WhatsappHelper::sendMessage($this->no_hp_ortu, $pesan);
        if ($res['success']) {
            $this->pesan_wa_terkirim = 1;
            $this->waktu_wa_terkirim = date('Y-m-d H:i:s');
            $this->save(false);
        }
        return $res;
    }

    /**
     * Hitung kelengkapan berkas yang sudah diunggah
     * @return array
     */
    public function hitungKelengkapanBerkas()
    {
        $berkas = [
            'kk' => ['label' => 'Kartu Keluarga (KK)', 'wajib' => true, 'file' => $this->berkas_kk],
            'akta' => ['label' => 'Akta Kelahiran', 'wajib' => true, 'file' => $this->berkas_akta],
            'rapor' => ['label' => 'Rapor 2 Semester Terakhir', 'wajib' => true, 'file' => $this->berkas_rapor],
            'foto' => ['label' => 'Pas Foto 3x4 Berwarna', 'wajib' => true, 'file' => $this->berkas_foto],
            'ijazah' => ['label' => 'SKL / Ijazah', 'wajib' => false, 'file' => $this->berkas_ijazah],
            'prestasi' => ['label' => 'Sertifikat/Piagam Prestasi', 'wajib' => ($this->jalur_pendaftaran === 'Prestasi'), 'file' => $this->berkas_prestasi],
        ];

        $totalWajib = 0;
        $terisiWajib = 0;
        $totalSemua = count($berkas);
        $terisiSemua = 0;

        foreach ($berkas as $key => $b) {
            if ($b['wajib']) {
                $totalWajib++;
                if (!empty($b['file'])) $terisiWajib++;
            }
            if (!empty($b['file'])) $terisiSemua++;
        }

        $persen = ($totalWajib > 0) ? round(($terisiWajib / $totalWajib) * 100) : 0;
        $lengkap = ($terisiWajib >= $totalWajib);

        return [
            'berkas' => $berkas,
            'persen' => $persen,
            'lengkap' => $lengkap,
            'terisiWajib' => $terisiWajib,
            'totalWajib' => $totalWajib,
            'terisiSemua' => $terisiSemua,
            'totalSemua' => $totalSemua,
        ];
    }
}