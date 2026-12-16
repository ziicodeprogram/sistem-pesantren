<?php

namespace common\models\saas;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Connection;

/**
 * Model SaasTenant (Penyewa / Yayasan / Pesantren)
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $email
 * @property string $phone
 * @property string $subdomain
 * @property string $custom_domain
 * @property string $custom_domain_status
 * @property string $db_name
 * @property string $db_host
 * @property int $db_port
 * @property string $db_username
 * @property string $db_password_encrypted
 * @property int $plan_id
 * @property string $status
 * @property int $onboarding_step
 * @property string $provisioned_at
 * @property string $suspended_at
 * @property string $suspension_reason
 * @property string $created_at
 * @property string $updated_at
 *
 * @property SaasPlan $plan
 * @property SaasSubscription[] $subscriptions
 * @property SaasDomain[] $domains
 */
class SaasTenant extends SaasBaseModel
{
    const STATUS_PROVISIONING = 'provisioning';
    const STATUS_ACTIVE = 'active';
    const STATUS_TRIAL = 'trial';
    const STATUS_SUSPENDED = 'suspended';
    const STATUS_EXPIRED = 'expired';
    const STATUS_FAILED = 'failed';
    const STATUS_TERMINATED = 'terminated';

    const SCENARIO_INTERNAL = 'internal';

    public static function tableName()
    {
        return '{{%saas_tenant}}';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $defaultAttrs = $scenarios[self::SCENARIO_DEFAULT] ?? [];
        $scenarios[self::SCENARIO_INTERNAL] = $defaultAttrs;
        // MED-01: Mark internal credentials/status/infrastructure fields unsafe for default mass-assignment
        $internalOnly = [
            'db_password_encrypted',
            'custom_domain_status',
            'status',
            'db_name',
            'db_host',
            'db_port',
            'db_username',
            'provisioned_at',
            'suspended_at',
            'suspension_reason',
        ];
        $scenarios[self::SCENARIO_DEFAULT] = array_map(function ($attr) use ($internalOnly) {
            return in_array($attr, $internalOnly, true) ? '!' . $attr : $attr;
        }, $defaultAttrs);
        return $scenarios;
    }

    public function rules()
    {
        return [
            [['code', 'name', 'email', 'subdomain', 'db_name'], 'required'],
            [['plan_id', 'db_port', 'onboarding_step'], 'integer'],
            [['db_password_encrypted', 'suspension_reason', 'landing_config', 'custom_features'], 'string'],
            [['provisioned_at', 'suspended_at', 'created_at', 'updated_at'], 'safe'],
            [['code', 'phone', 'landing_template'], 'string', 'max' => 50],
            [['name', 'custom_domain'], 'string', 'max' => 255],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 150],
            [['subdomain'], 'string', 'max' => 100],
            [['custom_domain_status', 'status'], 'string', 'max' => 30],
            [['db_name', 'db_host', 'db_username'], 'string', 'max' => 100],
            [['code'], 'unique'],
            [['subdomain'], 'unique'],
            [['db_name'], 'unique'],
            [['custom_domain'], 'unique'],
            [['plan_id'], 'exist', 'skipOnError' => true, 'targetClass' => SaasPlan::class, 'targetAttribute' => ['plan_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID Tenant',
            'code' => 'Kode / Slug Yayasan',
            'name' => 'Nama Yayasan / Pesantren',
            'email' => 'Email Kontak Resmi',
            'phone' => 'No. Telepon / WhatsApp',
            'subdomain' => 'Subdomain Platform',
            'custom_domain' => 'Custom Domain',
            'custom_domain_status' => 'Status Custom Domain',
            'db_name' => 'Nama Database Tenant',
            'db_host' => 'Host Database',
            'db_port' => 'Port Database',
            'db_username' => 'User Database',
            'plan_id' => 'Paket Berlangganan',
            'status' => 'Status Tenant',
            'onboarding_step' => 'Tahap Onboarding',
            'landing_template' => 'Template Desain Landing Page',
            'landing_config' => 'Konfigurasi Konten Landing Page',
            'provisioned_at' => 'Waktu Provisioning Selesai',
            'suspended_at' => 'Waktu Penangguhan',
            'suspension_reason' => 'Alasan Penangguhan',
            'created_at' => 'Terdaftar Sejak',
        ];
    }

    public function getPlan()
    {
        return $this->hasOne(SaasPlan::class, ['id' => 'plan_id']);
    }

    public function getSubscriptions()
    {
        return $this->hasMany(SaasSubscription::class, ['tenant_id' => 'id']);
    }

    public function getDomains()
    {
        return $this->hasMany(SaasDomain::class, ['tenant_id' => 'id']);
    }

    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isSuspended()
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    /**
     * Mengambil kunci enkripsi kredensial DB tenant dari konfigurasi / environment (fail-closed jika kosong).
     */
    private function resolveSecretKey(): string
    {
        $key = Yii::$app->params['tenant_secret_key'] ?? getenv('TENANT_SECRET_KEY') ?: '';
        return trim((string)$key);
    }

    /**
     * Mengambil password database yang telah didekripsi dengan aman
     *
     * @return string
     */
    public function getDecryptedPassword()
    {
        if (empty($this->db_password_encrypted)) {
            $envPass = getenv('DB_PASS');
            if ($envPass !== false && $envPass !== '') {
                return (string)$envPass;
            }
            return Yii::$app->has('db') ? (string)Yii::$app->db->password : '';
        }

        $secretKey = $this->resolveSecretKey();
        if ($secretKey === '') {
            Yii::error('TENANT_SECRET_KEY belum dikonfigurasi untuk mendekripsi kredensial DB tenant.', __METHOD__);
            throw new \RuntimeException('Konfigurasi kunci enkripsi tenant (TENANT_SECRET_KEY) belum diatur.');
        }

        try {
            $raw = base64_decode($this->db_password_encrypted, true);
            if ($raw === false) {
                return '';
            }
            $decrypted = Yii::$app->security->decryptByPassword($raw, $secretKey);
            return $decrypted !== false ? $decrypted : '';
        } catch (\Throwable $e) {
            Yii::error('Gagal mendekripsi password DB tenant: ' . $e->getMessage(), __METHOD__);
            return '';
        }
    }

    /**
     * Mengenkripsi password database sebelum disimpan
     *
     * @param string $plainPassword
     */
    public function setEncryptedPassword($plainPassword)
    {
        if (empty($plainPassword)) {
            $this->db_password_encrypted = null;
            return;
        }
        $secretKey = $this->resolveSecretKey();
        if ($secretKey === '') {
            throw new \RuntimeException('Konfigurasi kunci enkripsi tenant (TENANT_SECRET_KEY) wajib diisi sebelum mengenkripsi kredensial.');
        }
        $encrypted = Yii::$app->security->encryptByPassword($plainPassword, $secretKey);
        $this->db_password_encrypted = base64_encode($encrypted);
    }

    /**
     * Membuat objek koneksi terisolasi ke database tenant ini
     *
     * @return Connection
     */
    public function createDbConnection()
    {
        return new Connection([
            'dsn' => sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $this->db_host ?: (getenv('DB_HOST') ?: '127.0.0.1'),
                (int)($this->db_port ?: (getenv('DB_PORT') ?: 5432)),
                $this->db_name
            ),
            'username' => $this->db_username ?: (getenv('DB_USER') ?: 'postgres'),
            'password' => $this->getDecryptedPassword(),
            'charset' => 'utf8',
            'attributes' => [
                \PDO::ATTR_TIMEOUT => 3,
            ],
        ]);
    }

    /**
     * Validasi batas santri/siswa terhadap paket (fail-closed jika plan tidak valid)
     *
     * @param int $currentStudentsCount
     * @return bool
     */
    public function canAddStudent($currentStudentsCount)
    {
        if (!$this->plan) {
            return false;
        }
        return $currentStudentsCount < $this->plan->max_students;
    }

    /**
     * Validasi batas unit pendidikan terhadap paket (fail-closed jika plan tidak valid)
     *
     * @param int $currentUnitsCount
     * @return bool
     */
    public function canAddUnit($currentUnitsCount)
    {
        if (!$this->plan) {
            return false;
        }
        return $currentUnitsCount < $this->plan->max_units;
    }

    /**
     * Validasi batas pengguna terhadap paket (fail-closed jika plan tidak valid)
     *
     * @param int $currentUsersCount
     * @return bool
     */
    public function canAddUser($currentUsersCount)
    {
        if (!$this->plan) {
            return false;
        }
        return $currentUsersCount < $this->plan->max_users;
    }

    /**
     * Memeriksa apakah tenant memiliki hak akses ke modul tertentu (fail-closed jika plan tidak valid)
     *
     * @param string $feature
     * @return bool
     */
    public function hasFeature($feature)
    {
        if (!$this->plan) {
            return false;
        }
        return $this->plan->hasFeature($feature);
    }

    /**
     * Mengambil kategori paket langganan tenant ('sekolah', 'pesantren', 'yayasan')
     *
     * @return string
     */
    public function getCategory()
    {
        return $this->plan ? ($this->plan->category ?? SaasPlan::CATEGORY_YAYASAN) : SaasPlan::CATEGORY_YAYASAN;
    }

    public function isSekolahOnly()
    {
        return $this->getCategory() === SaasPlan::CATEGORY_SEKOLAH;
    }

    public function isPesantrenOnly()
    {
        return $this->getCategory() === SaasPlan::CATEGORY_PESANTREN;
    }

    public function isYayasan()
    {
        return $this->getCategory() === SaasPlan::CATEGORY_YAYASAN;
    }

    const TEMPLATE_PESANTREN = 'pesantren';
    const TEMPLATE_MODERN_SCHOOL = 'modern_school';
    const TEMPLATE_CORPORATE_ACADEMIC = 'corporate_academic';

    public static function getTemplateList()
    {
        return [
            self::TEMPLATE_PESANTREN => 'Pesantren & Diniyah (Royal Islamic Emerald & Gold)',
            self::TEMPLATE_MODERN_SCHOOL => 'Sekolah Modern / Unggulan (Cyber Indigo & Cyan)',
            self::TEMPLATE_CORPORATE_ACADEMIC => 'Yayasan Terpadu / Kampus (Teal & Amber Modern)',
        ];
    }

    public function isPesantren()
    {
        $name = strtolower($this->name);
        return (strpos($name, 'sekolah') === false && strpos($name, 'madrasah') === false) || strpos($name, 'pesantren') !== false || strpos($name, 'ponpes') !== false;
    }

    public function getCategoryLabel()
    {
        $name = strtolower($this->name);
        if (strpos($name, 'sekolah') !== false || strpos($name, 'smp') !== false || strpos($name, 'sma') !== false || strpos($name, 'sd') !== false) {
            return 'Sekolah Unggulan';
        }
        if (strpos($name, 'yayasan') !== false) {
            return 'Yayasan Pendidikan Terpadu';
        }
        return 'Pondok Pesantren';
    }

    public function getLandingConfigData()
    {
        $isDarulHikmah = ($this->code === 'darulhikmah');
        $tenantName = $this->name;
        $tenantPhone = $this->phone ?: '0812-3456-7890';
        $cleanPhone = preg_replace('/[^0-9]/', '', $tenantPhone);
        if (substr($cleanPhone, 0, 1) === '0') {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }
        $tenantEmail = $this->email ?: ('info@' . $this->code . '.sch.id');
        $tenantAddress = ($this->hasAttribute('address') && !empty($this->address)) ? $this->address : 'Jl. Pendidikan Terpadu No. 1, Indonesia';

        if ($isDarulHikmah) {
            $default = [
                'tagline' => 'Pondok Pesantren Darul Hikmah Kyai Abdan - Berilmu, Berakhlak & Berdaya Saing',
                // Hero
                'judul_utama_hero' => 'Mencetak Generasi <span class="text-gradient-gold">Berilmu, Beradab,</span> dan Berdaya Saing Global',
                'subjudul_hero' => 'Pondok Pesantren Darul Hikmah Kyai Abdan menghadirkan integrasi holistik antara penguasaan kitab kuning, tahfidzul qur\'an, dan keunggulan akademik sains modern dari usia dini hingga perguruan tinggi.',
                'gambar_background_hero' => 'https://images.unsplash.com/photo-1541829070764-84a7d30dd3f3?auto=format&fit=crop&q=80&w=1920',
                'hero_badge_teks' => 'Pondok Pesantren & Pendidikan Terpadu',
                'hero_cta_daftar_teks' => 'Daftar PPDB Online',
                'hero_cta_jelajah_teks' => 'Jelajahi Jenjang Pendidikan',
                'hero_stat_tahun' => '19+',
                'hero_stat_jenjang' => '6+',
                'hero_stat_santri' => '1000+',
                'hero_stat_akreditasi' => 'A Unggul',
                'hero_gambar_visual' => 'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&q=80&w=900',
                'hero_floating_1_judul' => 'Tahfidz & Kitab Kuning',
                'hero_floating_1_sub' => 'Sanad Muttashil',
                'hero_floating_2_judul' => 'Beasiswa Prestasi & Yatim',
                'hero_floating_2_sub' => 'Kuota Terbatas TP 2026/2027',
                // USP
                'usp_1_judul' => 'Kurikulum Terpadu',
                'usp_1_desc' => 'Integrasi Kemenag, Kemendikbud & Kitab Turats.',
                'usp_2_judul' => 'Tahfidzul Qur\'an',
                'usp_2_desc' => 'Metode hafalan mutqin & bimbingan tahsin talaqqi.',
                'usp_3_judul' => 'Bilingual & Digital',
                'usp_3_desc' => 'Kecakapan Bahasa Arab, Inggris & Literasi TI.',
                'usp_4_judul' => 'Lingkungan Asrama 24 Jam',
                'usp_4_desc' => 'Pembentukan akhlakul karimah, disiplin & mandiri.',
                // Tentang
                'tentang_subjudul' => 'Tentang Pesantren',
                'tentang_judul' => 'Pusat Peradaban & Pendidikan Islam Terpadu di Magelang',
                'tentang_deskripsi' => 'Didirikan oleh Kyai Abdan, Pondok Pesantren Darul Hikmah menggabungkan keluhuran sanad keilmuan pesantren salaf dengan sistem persekolahan modern. Kami membimbing setiap santri agar tidak hanya cerdas secara intelektual, namun kokoh dalam aqidah, mulia dalam akhlak, dan terampil menghadapi era digital.',
                'tentang_gambar' => 'https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?auto=format&fit=crop&q=80&w=800',
                'tentang_badge_tahun' => 'Sejak 2005',
                'tentang_badge_sub' => 'Mencetak Kader Ulama & Cendekia',
                'tentang_poin_1_judul' => 'Sanad Keilmuan Otentik',
                'tentang_poin_1_desc' => 'Kajian berkesinambungan bersambung hingga para muallif kitab.',
                'tentang_poin_2_judul' => 'Pendidikan Berkesinambungan',
                'tentang_poin_2_desc' => 'Dari PAUD hingga Program Magister S2 di satu naungan.',
                'tentang_poin_3_judul' => 'Suasana Pegunungan Asri',
                'tentang_poin_3_desc' => 'Terletak di Pakis, Magelang yang sejuk, tenang, dan kondusif untuk belajar.',
                'tentang_poin_4_judul' => 'Pembinaan Karakter 24 Jam',
                'tentang_poin_4_desc' => 'Pendampingan ustadz dan ustadzah dalam setiap sendi kehidupan asrama.',
                // Ekosistem
                'ekosistem_subjudul' => 'Ekosistem Pendidikan Berkelanjutan',
                'ekosistem_judul' => 'Satu Kompleks Pesantren, Enam Jenjang Pendidikan',
                'ekosistem_deskripsi' => 'Menyediakan jalur pendidikan berjenjang dan komprehensif mulai dari pendidikan anak usia dini, madrasah dasar & menengah, hingga jenjang magister perguruan tinggi.',
                'smk_badge' => 'Segera Hadir',
                'smk_judul' => 'Pengembangan Unit Baru: SMK Darul Hikmah Kyai Abdan',
                'smk_deskripsi' => 'Sekolah Menengah Kejuruan modern berbasis vokasi industri 4.0, teknologi digital, rekayasa perangkat lunak, dan kewirausahaan santri dengan landasan moral pesantren yang kokoh.',
                // Diniyah
                'diniyah_subjudul' => 'Jantung Kepesantrenan',
                'diniyah_judul' => 'Pendidikan Diniyah Salafiyah & Tahfidzul Qur\'an',
                'diniyah_deskripsi' => 'Menjaga kemurnian tradisi pesantren salaf melalui metode Sorogan, Bandongan, dan Wetonan dalam mengkaji kitab-kitab muktabarah para ulama Ahlussunnah wal Jama\'ah an-Nahdliyyah.',
                'diniyah_gambar' => 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&q=80&w=800',
                'diniyah_jadwal_jam' => 'Pukul 03.30 - 22.00 WIB',
                'diniyah_jadwal_desc' => 'Dari Qiyamul Lail, Diniyah Pagi, Sekolah Formal, hingga Halaqah Ba\'da Isya.',
                'diniyah_mapel_1' => 'Al-Qur\'an & Tajwid', 'diniyah_mapel_1_desc' => 'Tahsinul Qiro\'ah, Makhorijul Huruf, dan Sanad Qira\'ah',
                'diniyah_mapel_2' => 'Fiqih Syafi\'iyyah', 'diniyah_mapel_2_desc' => 'Safinatun Najah, Fathul Qorib, Fathul Mu\'in',
                'diniyah_mapel_3' => 'Kajian Hadits', 'diniyah_mapel_3_desc' => 'Arba\'in Nawawiyyah & Riyadhus Shalihin',
                'diniyah_mapel_4' => 'Bahasa Arab Aktif', 'diniyah_mapel_4_desc' => 'Muhadatsah, Muthola\'ah, Insya\', dan Mufrodat',
                'diniyah_mapel_5' => 'Nahwu & Shorof', 'diniyah_mapel_5_desc' => 'Al-Jurumiyah, Imrithi, hingga Alfiyah Ibnu Malik',
                'diniyah_mapel_6' => 'Akhlak & Tasawuf', 'diniyah_mapel_6_desc' => 'Ta\'limul Muta\'allim & Bidayatul Hidayah',
                // Nilai
                'nilai_subjudul' => 'Nilai & Karakter Santri',
                'nilai_judul' => 'Empat Pilar Pembentukan Generasi Rabbani',
                'nilai_deskripsi' => 'Mempersiapkan santri yang tangguh memegang teguh aqidah Islam, berakhlak mulia, dan siap bersaing di kancah nasional maupun internasional.',
                'nilai_1_judul' => 'Kedalaman Spiritual', 'nilai_1_desc' => 'Pembiasaan ibadah fardhu berjama\'ah, shalat dhuha, tahajud, dan wirid rotib as-salafush sholih.',
                'nilai_2_judul' => 'Keunggulan Akademik', 'nilai_2_desc' => 'Kurikulum sains, matematika, dan literasi modern yang menstimulasi daya kritis dan analisis ilmiah.',
                'nilai_3_judul' => 'Kemandirian & Adab', 'nilai_3_desc' => 'Kehidupan asrama melatih empati, kepemimpinan (qiyadah), kebersihan, dan tanggung jawab sosial.',
                'nilai_4_judul' => 'Kecakapan Digital', 'nilai_4_desc' => 'Pengenalan teknologi komputasi, desain, dan media dakwah digital yang santun dan produktif.',
                // Testimoni
                'testi_subjudul' => 'Suara Keluarga Darul Hikmah',
                'testi_judul' => 'Pengalaman Nyata Santri & Wali Murid',
                'testi_deskripsi' => 'Kepercayaan orang tua adalah amanah terbesar bagi kami dalam membimbing putra-putri tercinta.',
                'testi_1_nama' => 'Bpk. H. Abdullah Siregar', 'testi_1_role' => 'Wali Santri MTs YASPI Pakis', 'testi_1_badge' => 'Wali Santri Terverifikasi', 'testi_1_teks' => 'Alhamdulillah, sejak mondok di Darul Hikmah, putra kami tidak hanya meraih nilai akademik memuaskan di MTs, tapi hafalan Qur\'annya bertambah pesat dan akhlaknya kepada orang tua sangat santun.', 'testi_1_foto' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150',
                'testi_2_nama' => 'Siti Nurhaliza, S.Ag', 'testi_2_role' => 'Mahasiswi Berprestasi & Alumni', 'testi_2_badge' => 'Alumni MA Progresif', 'testi_2_teks' => 'Integrasi keilmuan di sini luar biasa. Di kelas formal kami dibimbing tembus PTN favorit, dan di malam hari kami mengaji kitab turats bersama para kiai. Fondasi adab ini menjadi bekal berharga di kampus.', 'testi_2_foto' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150',
                'testi_3_nama' => 'Ibu dr. Rahmawati', 'testi_3_role' => 'Wali Murid MI Al-Qur\'an', 'testi_3_badge' => 'Wali Murid MI', 'testi_3_teks' => 'Sebagai orang tua bekerja, menitipkan ananda di MI Al-Qur\'an adalah keputusan paling menenangkan. Lingkungan guru sangat perhatian, anak bahagia, dan hafalan doa harian langsung dipraktekkan di rumah.', 'testi_3_foto' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=150',
                // FAQ
                'faq_subjudul' => 'Tanya Jawab',
                'faq_judul' => 'Pertanyaan yang Sering Diajukan',
                'faq_deskripsi' => 'Informasi praktis seputar pendaftaran santri baru, sistem asrama, dan kurikulum pesantren.',
                'faq_1_tanya' => 'Bagaimana alur pendaftaran santri baru (PPDB) di Darul Hikmah?',
                'faq_1_jawab' => 'Pendaftaran dapat dilakukan secara online melalui menu <strong>Daftar PPDB</strong> di website ini atau datang langsung ke sekretariat pesantren. Setelah mengisi formulir dan mengunggah berkas, calon santri akan dijadwalkan untuk tes kemampuan membaca Al-Qur\'an, tes akademik dasar, dan wawancara peminatan bersama wali santri.',
                'faq_2_tanya' => 'Apakah santri jenjang MTs dan MA wajib bermukim di asrama?',
                'faq_2_jawab' => 'Untuk jenjang MTs dan MA tersedia program <strong>Asrama Penuh (Boarding)</strong> dan <strong>Program Non-Asrama (Fullday)</strong> bagi warga sekitar. Namun, kami sangat menyarankan program asrama agar santri mendapatkan pembinaan diniyah, tahfidz, dan bahasa secara optimal 24 jam.',
                'faq_3_tanya' => 'Bagaimana penyelarasan antara kurikulum sekolah dan pesantren?',
                'faq_3_jawab' => 'Jadwal harian telah dirancang terintegrasi dan proporsional. Pagi hari (07.00 - 13.30) difokuskan pada kegiatan sekolah formal nasional, sore hari untuk kajian sorogan kitab dan muhadatsah bahasa, serta malam hari untuk halaqah tahfidzul qur\'an dan tadarus bersama pengasuh asrama.',
                'faq_4_tanya' => 'Apakah tersedia program beasiswa bagi santri berprestasi atau yatim/dhuafa?',
                'faq_4_jawab' => 'Ya, Yayasan Pondok Pesantren Darul Hikmah menyediakan beasiswa prestasi bagi calon santri penghafal Al-Qur\'an minimal 5 juz, beasiswa juara olimpiade sains/seni, serta beasiswa khusus santri yatim dan keluarga prasejahtera melalui seleksi berkas dan survei tim sosial.',
                // Kontak
                'kontak_kampus_nama' => 'Kampus Pusat Kyai Abdan',
                'kontak_subnama' => 'Pondok Pesantren & Madrasah Terpadu',
                'kontak_alamat' => 'Jl. Balak. 03km Kembangkuning, Kembang Kuning, Rejosari, Kec. Pakis, Kabupaten Magelang, Jawa Tengah 56266',
                'kontak_whatsapp' => '+62 857-2722-1118',
                'kontak_email' => 'ponpeskyaiabdan@gmail.com',
                'kontak_jam_pelayanan' => 'Senin - Sabtu: 07.30 - 16.00 WIB',
                'kontak_maps_link' => 'https://maps.app.goo.gl/CPz63UW6NWooJAHY9',
                'kontak_maps_url' => 'https://maps.google.com/maps?q=-7.4540617,110.3111716+(Pondok+Pesantren+Darul+Hikmah+Kyai+Abdan)&t=&z=16&ie=UTF8&iwloc=&output=embed',
                // CTA
                'cta_badge' => 'PPDB Tahun Pelajaran 2026/2027',
                'cta_judul' => 'Mari Bergabung Bersama Keluarga Besar Darul Hikmah Kyai Abdan',
                'cta_deskripsi' => 'Wujudkan impian putra-putri Anda menjadi generasi berilmu, bertauhid kokoh, dan berakhlakul karimah. Dapatkan konsultasi gratis dan panduan pendaftaran santri baru bersama tim sekretariat kami.',
                'cta_wa_nomor' => '6285727221118',
                'cta_wa_teks' => "Assalamu'alaikum Admin PPDB Darul Hikmah, mohon info brosur dan biaya pendaftaran",
            ];
        } else {
            // Default smart personalized configuration untuk tenant selain Darul Hikmah
            $catLabel = $this->getCategoryLabel();
            $default = [
                'tagline' => $tenantName . ' — Menumbuhkan Generasi Berkarakter, Unggul, dan Berdaya Saing',
                // Hero
                'judul_utama_hero' => 'Mencetak Generasi <span class="text-gradient-gold">Berilmu, Beradab,</span> dan Berdaya Saing Global',
                'subjudul_hero' => $tenantName . ' menghadirkan integrasi holistik antara penanaman adab akhlak mulia, penguasaan ilmu pengetahuan terpadu, dan keunggulan teknologi di era digital.',
                'gambar_background_hero' => 'https://images.unsplash.com/photo-1541829070764-84a7d30dd3f3?auto=format&fit=crop&q=80&w=1920',
                'hero_badge_teks' => $catLabel . ' Terpadu',
                'hero_cta_daftar_teks' => 'Daftar PPDB Online',
                'hero_cta_jelajah_teks' => 'Jelajahi Jenjang Pendidikan',
                'hero_stat_tahun' => '15+',
                'hero_stat_jenjang' => '4+',
                'hero_stat_santri' => '500+',
                'hero_stat_akreditasi' => 'A Unggul',
                'hero_gambar_visual' => 'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&q=80&w=900',
                'hero_floating_1_judul' => 'Kurikulum Holistik Terpadu',
                'hero_floating_1_sub' => 'Karakter & Sains Modern',
                'hero_floating_2_judul' => 'PPDB TP 2026/2027 Dibuka',
                'hero_floating_2_sub' => 'Pendaftaran Gelombang 1',
                // USP
                'usp_1_judul' => 'Kurikulum Terpadu & Unggul',
                'usp_1_desc' => 'Integrasi kurikulum nasional dan penguatan karakter luhur.',
                'usp_2_judul' => 'Pembinaan Karakter & Ibadah',
                'usp_2_desc' => 'Pembiasaan ibadah harian, adab santun, dan tahfidz.',
                'usp_3_judul' => 'Teknologi & SIAKAD Cloud',
                'usp_3_desc' => 'Layanan akademik digital terintegrasi untuk guru & wali santri.',
                'usp_4_judul' => 'Lingkungan Belajar Asri & Kondusif',
                'usp_4_desc' => 'Didukung sarana prasarana lengkap dan pendampingan 24 jam.',
                // Tentang
                'tentang_subjudul' => 'Tentang Lembaga',
                'tentang_judul' => 'Membangun Generasi Cendekia yang Berakhlakul Karimah',
                'tentang_deskripsi' => $tenantName . ' berkomitmen menyelenggarakan pendidikan bermutu tinggi yang memadukan kedalaman spiritual, kecerdasan intelektual, serta keterampilan hidup untuk menjawab tantangan masa depan.',
                'tentang_gambar' => 'https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?auto=format&fit=crop&q=80&w=800',
                'tentang_badge_tahun' => 'Berpengalaman',
                'tentang_badge_sub' => 'Membina Generasi Unggul',
                'tentang_poin_1_judul' => 'Standar Mutu Terakreditasi',
                'tentang_poin_1_desc' => 'Pengelolaan kurikulum dan manajemen pendidikan berstandar unggul.',
                'tentang_poin_2_judul' => 'Tenaga Pendidik Berdedikasi',
                'tentang_poin_2_desc' => 'Guru dan ustadz yang kompeten, amanah, dan penuh perhatian.',
                'tentang_poin_3_judul' => 'Fasilitas Belajar Representatif',
                'tentang_poin_3_desc' => 'Ruang kelas multimedia, laboratorium komputer, dan perpustakaan.',
                'tentang_poin_4_judul' => 'Pemantauan Akademik Real-Time',
                'tentang_poin_4_desc' => 'Orang tua dapat memantau presensi dan hasil belajar secara online.',
                // Ekosistem
                'ekosistem_subjudul' => 'Jenjang & Program Pendidikan',
                'ekosistem_judul' => 'Layanan Pendidikan Terpadu di ' . $tenantName,
                'ekosistem_deskripsi' => 'Menyediakan jenjang pendidikan komprehensif yang dirancang untuk mendukung tumbuh kembang potensi setiap anak secara maksimal.',
                'smk_badge' => 'Program Unggulan',
                'smk_judul' => 'Pengembangan Minat, Bakat & Keterampilan Santri',
                'smk_deskripsi' => 'Penguatan literasi digital, wirausaha, riset, serta penguasaan bahasa asing guna mempersiapkan lulusan yang mandiri dan berdaya saing global.',
                // Diniyah / Program Khas
                'diniyah_subjudul' => 'Program Unggulan & Karakter',
                'diniyah_judul' => 'Penguatan Adab, Tahfidz & Keilmuan Terpadu',
                'diniyah_deskripsi' => 'Menanamkan nilai-nilai luhur dan aqidah yang kokoh melalui pembiasaan harian, tadarus Al-Qur\'an, kajian tematik, serta bimbingan ibadah praktis.',
                'diniyah_gambar' => 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&q=80&w=800',
                'diniyah_jadwal_jam' => 'Jadwal Terbimbing & Disiplin',
                'diniyah_jadwal_desc' => 'Dari kegiatan belajar pagi, pembiasaan ibadah berjamaah, hingga bimbingan malam.',
                'diniyah_mapel_1' => 'Tahsin & Tahfidz Al-Qur\'an', 'diniyah_mapel_1_desc' => 'Bimbingan tartil, tajwid mutqin, dan setoran hafalan',
                'diniyah_mapel_2' => 'Fiqih Ibadah Praktis', 'diniyah_mapel_2_desc' => 'Tuntunan thoharoh, shalat fardhu & sunnah berjamaah',
                'diniyah_mapel_3' => 'Pendidikan Akhlak & Adab', 'diniyah_mapel_3_desc' => 'Penanaman sopan santun, bakti orang tua, dan kejujuran',
                'diniyah_mapel_4' => 'Bahasa Arab & Inggris', 'diniyah_mapel_4_desc' => 'Percakapan harian aktif dan penguasaan kosa kata praktis',
                'diniyah_mapel_5' => 'Penguatan Literasi Sains', 'diniyah_mapel_5_desc' => 'Eksperimen sains, matematika terapan, dan logika bernalar',
                'diniyah_mapel_6' => 'Teknologi & Komputasi', 'diniyah_mapel_6_desc' => 'Pengenalan komputer, desain dasar, dan literasi digital',
                // Nilai
                'nilai_subjudul' => 'Nilai Inti & Budaya Belajar',
                'nilai_judul' => 'Empat Pilar Pembentukan Karakter Siswa',
                'nilai_deskripsi' => 'Mempersiapkan siswa dan santri yang beriman kokoh, berintegritas tinggi, mandiri, dan berwawasan luas.',
                'nilai_1_judul' => 'Kedalaman Spiritual', 'nilai_1_desc' => 'Pembiasaan shalat berjamaah, doa harian, dan keteladanan moral.',
                'nilai_2_judul' => 'Prestasi Akademik', 'nilai_2_desc' => 'Kurikulum bermutu yang menstimulasi daya kritis dan kreativitas.',
                'nilai_3_judul' => 'Kemandirian & Adab', 'nilai_3_desc' => 'Menumbuhkan rasa tanggung jawab, kepedulian sosial, dan empati.',
                'nilai_4_judul' => 'Kecakapan Abad 21', 'nilai_4_desc' => 'Kesiapan menghadapi transformasi digital dengan akhlak yang santun.',
                // Testimoni
                'testi_subjudul' => 'Suara Orang Tua & Alumni',
                'testi_judul' => 'Pengalaman Nyata Keluarga ' . $tenantName,
                'testi_deskripsi' => 'Kepercayaan orang tua adalah motivasi terbesar kami untuk terus berinovasi dan memberikan pelayanan terbaik.',
                'testi_1_nama' => 'Bpk. H. Rahmat Hidayat', 'testi_1_role' => 'Wali Murid', 'testi_1_badge' => 'Wali Murid Terverifikasi', 'testi_1_teks' => 'Alhamdulillah, perkembangan anak kami sangat membanggakan sejak belajar di ' . $tenantName . '. Disiplin ibadahnya meningkat dan prestasinya terus bertumbuh.', 'testi_1_foto' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150',
                'testi_2_nama' => 'Ibu Hj. Siti Maryam', 'testi_2_role' => 'Wali Santri', 'testi_2_badge' => 'Wali Santri Berprestasi', 'testi_2_teks' => 'Guru-guru dan ustadz sangat sabar membimbing. Lingkungan belajar sangat aman dan nyaman, membuat anak senang belajar setiap hari.', 'testi_2_foto' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150',
                'testi_3_nama' => 'Ahmad Fauzi, S.Kom', 'testi_3_role' => 'Alumni Berprestasi', 'testi_3_badge' => 'Alumni', 'testi_3_teks' => 'Fondasi kedisiplinan dan adab yang ditanamkan selama di sini menjadi modal penting bagi saya dalam menempuh perkuliahan dan berkarir.', 'testi_3_foto' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=150',
                // FAQ
                'faq_subjudul' => 'Tanya Jawab',
                'faq_judul' => 'Pertanyaan yang Sering Diajukan',
                'faq_deskripsi' => 'Informasi penting seputar pendaftaran santri baru, kurikulum, dan fasilitas pendidikan di ' . $tenantName . '.',
                'faq_1_tanya' => 'Bagaimana alur pendaftaran siswa/santri baru (PPDB) di ' . $tenantName . '?',
                'faq_1_jawab' => 'Pendaftaran dapat dilakukan secara online melalui tombol <strong>Daftar PPDB</strong> di website ini atau hadir langsung ke sekretariat. Tim kami akan memandu proses administrasi, observasi peminatan, hingga pengumuman.',
                'faq_2_tanya' => 'Program apa saja yang tersedia bagi calon peserta didik?',
                'faq_2_jawab' => 'Tersedia berbagai pilihan jenjang unit pendidikan terintegrasi yang disesuaikan dengan usia dan minat bakat putra-putri Anda, didukung kurikulum modern dan penanaman karakter.',
                'faq_3_tanya' => 'Bagaimana orang tua memantau perkembangan belajar putra-putri?',
                'faq_3_jawab' => 'Melalui portal sistem informasi akademik (SIAKAD) terpadu, orang tua dapat memantau presensi harian, nilai evaluasi berkala, serta informasi kegiatan langsung dari ponsel.',
                'faq_4_tanya' => 'Apakah tersedia program keringanan biaya atau beasiswa prestasi?',
                'faq_4_jawab' => 'Ya, kami menyediakan beasiswa prestasi bagi calon siswa/santri berprestasi akademik maupun tahfidz, serta program keringanan biaya sesuai ketentuan yayasan.',
                // Kontak
                'kontak_kampus_nama' => 'Kampus ' . $tenantName,
                'kontak_subnama' => $catLabel . ' Terpadu',
                'kontak_alamat' => $tenantAddress,
                'kontak_whatsapp' => $tenantPhone,
                'kontak_email' => $tenantEmail,
                'kontak_jam_pelayanan' => 'Senin - Sabtu: 08.00 - 16.00 WIB',
                'kontak_maps_link' => 'https://maps.google.com/?q=' . urlencode($tenantName . ' ' . $tenantAddress),
                'kontak_maps_url' => 'https://maps.google.com/maps?q=' . urlencode($tenantName . ' ' . $tenantAddress) . '&t=&z=15&ie=UTF8&iwloc=&output=embed',
                // CTA
                'cta_badge' => 'PPDB Tahun Pelajaran 2026/2027 Dibuka',
                'cta_judul' => 'Mari Bergabung Bersama Keluarga Besar ' . $tenantName,
                'cta_deskripsi' => 'Wujudkan masa depan gemilang putra-putri Anda dengan pendidikan berkualitas dan berkarakter luhur. Hubungi panitia pendaftaran kami untuk informasi selengkapnya.',
                'cta_wa_nomor' => $cleanPhone,
                'cta_wa_teks' => "Assalamu'alaikum Admin PPDB " . $tenantName . ", mohon info brosur dan pendaftaran santri baru",
            ];
        }

        // Backward compatibility standard keys
        $default['hero_title'] = $default['judul_utama_hero'];
        $default['hero_subtitle'] = $default['subjudul_hero'];
        $default['about'] = $default['tentang_deskripsi'];
        $default['phone'] = $default['kontak_whatsapp'];
        $default['email'] = $default['kontak_email'];
        $default['address'] = $default['kontak_alamat'];
        $default['hero_image'] = $default['gambar_background_hero'];

        if (empty($this->landing_config)) {
            return $default;
        }

        $decoded = @json_decode($this->landing_config, true);
        if (is_array($decoded)) {
            return array_merge($default, $decoded);
        }

        return $default;
    }

    public function setLandingConfigData(array $data)
    {
        $this->landing_config = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Stub kompatibilitas — perubahan skema dikelola secara terpusat melalui migrasi console.
     */
    public static function ensureSchema()
    {
        // No-op: runtime DDL dinonaktifkan demi keamanan dan performa (PERF-01).
    }

    /**
     * Mengambil array konfigurasi fitur khusus per tenant
     *
     * @return array
     */
    public function getCustomFeatures(): array
    {
        if (empty($this->custom_features)) {
            return [];
        }
        $data = @json_decode($this->custom_features, true);
        return is_array($data) ? $data : [];
    }

    /**
     * Cek apakah tenant mengaktifkan fitur khusus tertentu
     *
     * @param string $key
     * @param bool $default
     * @return bool
     */
    public function hasCustomFeature(string $key, bool $default = false): bool
    {
        $features = $this->getCustomFeatures();
        if (isset($features[$key])) {
            return (bool)$features[$key];
        }
        return $default;
    }

    /**
     * Set nilai fitur khusus tenant
     *
     * @param string $key
     * @param mixed $value
     */
    public function setCustomFeature(string $key, $value): void
    {
        $features = $this->getCustomFeatures();
        $features[$key] = $value;
        $this->custom_features = json_encode($features, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Daftar katalog fitur khusus yang dapat diaktifkan / dinonaktifkan oleh Super Admin SaaS
     *
     * @return array
     */
    public static function getAvailableCustomFeatures(): array
    {
        return [
            'enable_kode_santri' => [
                'name' => 'Format & Input Kode Khusus Santri',
                'description' => 'Mengaktifkan input kode santri khusus bagi pesantren yang memerlukan penomoran ID unik lembaga.',
                'icon' => 'fas fa-id-badge',
                'badge' => 'Pesantren Khusus',
            ],
            'enable_tingkatan_quran' => [
                'name' => 'Manajemen Tingkatan Al-Qur\'an (Jilid / Tahfidz)',
                'description' => 'Mengaktifkan modul pengelolaan jenjang mengaji Al-Qur\'an santri beserta card visual statistik.',
                'icon' => 'fas fa-quran',
                'badge' => 'Tahfidz & Quran',
            ],
            'enable_kamar_manajemen' => [
                'name' => 'Koneksi Sistem Manajemen Kamar & Asrama',
                'description' => 'Menghubungkan form input santri secara langsung dengan master data Kamar & Komplek Asrama.',
                'icon' => 'fas fa-bed',
                'badge' => 'Asrama',
            ],
            'enable_lokasi_gps_guru' => [
                'name' => 'Presensi Berbasis Lokasi GPS Guru / Pegawai',
                'description' => 'Fitur presensi radius GPS koordinat instansi untuk guru dan staf.',
                'icon' => 'fas fa-map-marker-alt',
                'badge' => 'Pesantren Digital & E-Money',
            ],
        ];
    }

    /**
     * Mendapatkan URL dasar (base URL) frontend aplikasi
     *
     * @return string
     */
    public function getFrontendBaseUrl()
    {
        if (!empty($this->custom_domain) && $this->custom_domain_status === 'active') {
            return 'https://' . $this->custom_domain;
        }

        $hostInfo = Yii::$app->request->hostInfo ?? 'http://localhost';
        $baseUrl = Yii::$app->request->baseUrl ?? '';

        if (strpos($hostInfo, ':8089') !== false) {
            return str_replace(':8089', ':8088', $hostInfo);
        } elseif (strpos($hostInfo, ':8088') !== false) {
            return $hostInfo;
        }

        $fbUrl = $baseUrl;
        if (strpos($fbUrl, 'backend/web') !== false) {
            $fbUrl = str_replace('backend/web', 'frontend/web', $fbUrl);
        } elseif (strpos($fbUrl, 'frontend/web') === false) {
            $fbUrl = rtrim($fbUrl, '/') . '/frontend/web';
        }

        return rtrim($hostInfo, '/') . $fbUrl;
    }

    /**
     * Mendapatkan URL dasar (base URL) backend aplikasi
     *
     * @return string
     */
    public function getBackendBaseUrl()
    {
        $hostInfo = Yii::$app->request->hostInfo ?? 'http://localhost';
        $baseUrl = Yii::$app->request->baseUrl ?? '';

        if (strpos($hostInfo, ':8088') !== false) {
            return str_replace(':8088', ':8089', $hostInfo);
        } elseif (strpos($hostInfo, ':8089') !== false) {
            return $hostInfo;
        }

        $bbUrl = $baseUrl;
        if (strpos($bbUrl, 'frontend/web') !== false) {
            $bbUrl = str_replace('frontend/web', 'backend/web', $bbUrl);
        } elseif (strpos($bbUrl, 'backend/web') === false) {
            $bbUrl = rtrim($bbUrl, '/') . '/backend/web';
        }

        return rtrim($hostInfo, '/') . $bbUrl;
    }

    /**
     * Mendapatkan URL landing page khusus / mandiri untuk tenant ini
     *
     * @return string
     */
    public function getLandingUrl()
    {
        if (!empty($this->custom_domain) && $this->custom_domain_status === 'active') {
            return 'https://' . $this->custom_domain;
        }

        $base = $this->getFrontendBaseUrl();
        $query = 'tenant=' . urlencode($this->code);
        return $base . (strpos($base, 'index.php') !== false ? '?' . $query : '/index.php?' . $query);
    }

    /**
     * Mendapatkan URL root backend untuk tenant ini
     *
     * @return string
     */
    public function getBackendUrl()
    {
        $base = $this->getBackendBaseUrl();
        $query = 'tenant=' . urlencode($this->code);
        return $base . (strpos($base, 'index.php') !== false ? '?' . $query : '/index.php?' . $query);
    }

    /**
     * Mendapatkan URL langsung ke halaman login SIAKAD tenant ini
     *
     * @return string
     */
    public function getBackendLoginUrl()
    {
        $base = $this->getBackendBaseUrl();
        $query = 'tenant=' . urlencode($this->code) . '&r=site/login';
        return $base . (strpos($base, 'index.php') !== false ? '?' . $query : '/index.php?' . $query);
    }
}
