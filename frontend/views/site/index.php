<?php
use yii\helpers\Html;
use yii\helpers\Url;

// Defensive fallback definitions
$tenant = $tenant ?? (Yii::$app->has('tenantManager') ? Yii::$app->tenantManager->getActiveTenant() : null);
$config = $config ?? ($tenant ? $tenant->getLandingConfigData() : []);
$acfData = $acfData ?? [];
$beritaTerbaru = $beritaTerbaru ?? [];
$units = $units ?? [];
$template = $template ?? ($tenant->landing_template ?? 'pesantren');

$tenantName = $tenant ? $tenant->name : 'Pondok Pesantren Darul Hikmah Kyai Abdan';
$isDarulHikmah = ($tenant && $tenant->code === 'darulhikmah');
$tenantParam = ($tenant && $tenant->code !== 'darulhikmah') ? $tenant->code : null;

$tenantUrl = function($route, $params = []) use ($tenantParam) {
    if ($tenantParam && !isset($params['tenant'])) {
        $params['tenant'] = $tenantParam;
    }
    return Url::to(array_merge([$route], $params));
};

// =============================================================================
// 🌟 ROBUST MULTI-TENANT CONFIG, ACF & WORDPRESS DATA PARSER 🌟
// =============================================================================
$getVal = function($key, $default = '') use ($config, $acfData, $isDarulHikmah) {
    // 1. If Darul Hikmah and ACF field has a valid value, prioritize ACF
    if ($isDarulHikmah && isset($acfData[$key])) {
        $val = $acfData[$key];
        if (is_string($val) && trim($val) !== '') {
            return $val;
        }
        if (!is_string($val) && !empty($val)) {
            return $val;
        }
    }
    // 2. Read from $config (from saas_tenant.landing_config or smart defaults)
    if (isset($config[$key])) {
        $val = $config[$key];
        if (is_string($val) && trim($val) !== '') {
            return $val;
        }
        if (!is_string($val) && !empty($val)) {
            return $val;
        }
    }
    // 3. Fallback to ACF if any
    if (isset($acfData[$key])) {
        $val = $acfData[$key];
        if (is_string($val) && trim($val) !== '') {
            return $val;
        }
        if (!is_string($val) && !empty($val)) {
            return $val;
        }
    }
    return $default;
};

$getImg = function($key, $default = '') use ($config, $acfData, $isDarulHikmah) {
    if ($isDarulHikmah && isset($acfData[$key])) {
        $raw = $acfData[$key];
        if (is_array($raw) && !empty($raw['url'])) {
            return $raw['url'];
        }
        if (is_string($raw) && strlen(trim($raw)) > 10 && !is_numeric($raw)) {
            return $raw;
        }
    }
    if (isset($config[$key])) {
        $raw = $config[$key];
        if (is_array($raw) && !empty($raw['url'])) {
            return $raw['url'];
        }
        if (is_string($raw) && strlen(trim($raw)) > 10 && !is_numeric($raw)) {
            return $raw;
        }
    }
    if (isset($acfData[$key])) {
        $raw = $acfData[$key];
        if (is_array($raw) && !empty($raw['url'])) {
            return $raw['url'];
        }
        if (is_string($raw) && strlen(trim($raw)) > 10 && !is_numeric($raw)) {
            return $raw;
        }
    }
    return $default;
};

$defaultTagline = $isDarulHikmah 
    ? 'Pondok Pesantren Darul Hikmah Kyai Abdan - Berilmu, Berakhlak & Berdaya Saing' 
    : ($tenantName . ' - Menumbuhkan Generasi Berkarakter, Unggul & Berdaya Saing');
$this->title = $getVal('tagline', $defaultTagline);

// -----------------------------------------------------------------------------
// 1. DATA HERO SECTION
// -----------------------------------------------------------------------------
$judulHero = $getVal('judul_utama_hero', 'Mencetak Generasi <span class="text-gradient-gold">Berilmu, Beradab,</span> dan Berdaya Saing Global');
$subjudulHero = $getVal('subjudul_hero', $isDarulHikmah 
    ? 'Pondok Pesantren Darul Hikmah Kyai Abdan menghadirkan integrasi holistik antara penguasaan kitab kuning, tahfidzul qur\'an, dan keunggulan akademik sains modern dari usia dini hingga perguruan tinggi.'
    : ($tenantName . ' menghadirkan integrasi holistik antara penanaman adab akhlak mulia, penguasaan ilmu pengetahuan terpadu, dan keunggulan teknologi di era digital.'));
$bgHero = $getImg('gambar_background_hero', 'https://images.unsplash.com/photo-1541829070764-84a7d30dd3f3?auto=format&fit=crop&q=80&w=1920');
$heroBadge = $getVal('hero_badge_teks', $isDarulHikmah ? 'Pondok Pesantren & Pendidikan Terpadu' : 'Lembaga Pendidikan Unggulan Terpadu');
$heroCtaDaftar = $getVal('hero_cta_daftar_teks', 'Daftar PPDB Online');
$heroCtaJelajah = $getVal('hero_cta_jelajah_teks', 'Jelajahi Jenjang Pendidikan');

$heroStatTahun = $getVal('hero_stat_tahun', $getVal('tentang_tahun', $isDarulHikmah ? '19+' : '15+'));
$heroStatJenjang = $getVal('hero_stat_jenjang', $getVal('tentang_jenjang', $isDarulHikmah ? '6+' : '4+'));
$heroStatSantri = $getVal('hero_stat_santri', $isDarulHikmah ? '1000+' : '500+');
$heroStatAkreditasi = $getVal('hero_stat_akreditasi', 'A');

$heroGambarVisual = $getImg('hero_gambar_visual', 'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&q=80&w=900');
$heroFloat1Judul = $getVal('hero_floating_1_judul', $isDarulHikmah ? 'Tahfidz & Kitab Kuning' : 'Kurikulum Holistik Terpadu');
$heroFloat1Sub = $getVal('hero_floating_1_sub', $isDarulHikmah ? 'Sanad Muttashil' : 'Karakter & Sains Modern');
$heroFloat2Judul = $getVal('hero_floating_2_judul', $isDarulHikmah ? 'Beasiswa Prestasi & Yatim' : 'PPDB TP 2026/2027 Dibuka');
$heroFloat2Sub = $getVal('hero_floating_2_sub', $isDarulHikmah ? 'Kuota Terbatas TP 2026/2027' : 'Pendaftaran Gelombang 1');

// -----------------------------------------------------------------------------
// 2. DATA USP BAR (4 PILAR UTAMA)
// -----------------------------------------------------------------------------
$uspItems = [
    [
        'icon' => 'fas fa-layer-group',
        'judul' => $getVal('usp_1_judul', 'Kurikulum Terpadu'),
        'desc' => $getVal('usp_1_desc', 'Integrasi kurikulum terpadu dan penguatan karakter luhur.')
    ],
    [
        'icon' => 'fas fa-book-reader',
        'judul' => $getVal('usp_2_judul', 'Tahfidzul Qur\'an & Ibadah'),
        'desc' => $getVal('usp_2_desc', 'Metode hafalan mutqin, tahsin talaqqi & pembiasaan ibadah.')
    ],
    [
        'icon' => 'fas fa-globe-asia',
        'judul' => $getVal('usp_3_judul', 'Bilingual & Digital'),
        'desc' => $getVal('usp_3_desc', 'Kecakapan Bahasa, Literasi Teknologi & SIAKAD Terpadu.')
    ],
    [
        'icon' => 'fas fa-home',
        'judul' => $getVal('usp_4_judul', 'Lingkungan Belajar Asri'),
        'desc' => $getVal('usp_4_desc', 'Pembentukan akhlakul karimah, disiplin & mandiri.')
    ],
];

// -----------------------------------------------------------------------------
// 3. DATA TENTANG KAMI
// -----------------------------------------------------------------------------
$tentangSubjudul = $getVal('tentang_subjudul', 'Tentang Lembaga');
$tentangJudul = $getVal('tentang_judul', $isDarulHikmah 
    ? 'Pusat Peradaban & Pendidikan Islam Terpadu di Magelang'
    : ('Membangun Generasi Cendekia yang Berakhlakul Karimah di ' . $tenantName));
$tentangDeskripsi = $getVal('tentang_deskripsi', $isDarulHikmah 
    ? 'Didirikan oleh Kyai Abdan, Pondok Pesantren Darul Hikmah menggabungkan keluhuran sanad keilmuan pesantren salaf dengan sistem persekolahan modern. Kami membimbing setiap santri agar tidak hanya cerdas secara intelektual, namun kokoh dalam aqidah, mulia dalam akhlak, dan terampil menghadapi era digital.'
    : ($tenantName . ' berkomitmen menyelenggarakan pendidikan bermutu tinggi yang memadukan kedalaman spiritual, kecerdasan intelektual, serta keterampilan hidup untuk menjawab tantangan masa depan.'));
$tentangGambar = $getImg('tentang_gambar', 'https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?auto=format&fit=crop&q=80&w=800');
$tentangBadgeTahun = $getVal('tentang_badge_tahun', $isDarulHikmah ? 'Sejak 2005' : 'Berpengalaman');
$tentangBadgeSub = $getVal('tentang_badge_sub', $isDarulHikmah ? 'Mencetak Kader Ulama & Cendekia' : 'Membina Generasi Unggul');

$tentangPoin = [
    [
        'judul' => $getVal('tentang_poin_1_judul', $isDarulHikmah ? 'Sanad Keilmuan Otentik' : 'Standar Mutu Terakreditasi'),
        'desc' => $getVal('tentang_poin_1_desc', $isDarulHikmah ? 'Kajian berkesinambungan bersambung hingga para muallif kitab.' : 'Pengelolaan kurikulum dan manajemen pendidikan berstandar unggul.')
    ],
    [
        'judul' => $getVal('tentang_poin_2_judul', $isDarulHikmah ? 'Pendidikan Berkesinambungan' : 'Tenaga Pendidik Berdedikasi'),
        'desc' => $getVal('tentang_poin_2_desc', $isDarulHikmah ? 'Dari PAUD hingga Program Magister S2 di satu naungan.' : 'Guru dan ustadz yang kompeten, amanah, dan penuh perhatian.')
    ],
    [
        'judul' => $getVal('tentang_poin_3_judul', $isDarulHikmah ? 'Suasana Pegunungan Asri' : 'Fasilitas Belajar Representatif'),
        'desc' => $getVal('tentang_poin_3_desc', $isDarulHikmah ? 'Terletak di Pakis, Magelang yang sejuk, tenang, dan kondusif untuk belajar.' : 'Sarana kelas modern, laboratorium, perpustakaan, dan lingkungan asri.')
    ],
    [
        'judul' => $getVal('tentang_poin_4_judul', $isDarulHikmah ? 'Pembinaan Karakter 24 Jam' : 'Pemantauan Akademik Real-Time'),
        'desc' => $getVal('tentang_poin_4_desc', $isDarulHikmah ? 'Pendampingan ustadz dan ustadzah dalam setiap sendi kehidupan asrama.' : 'Orang tua dapat memantau presensi dan hasil belajar secara online.')
    ],
];

// -----------------------------------------------------------------------------
// 4. DATA EKOSISTEM PENDIDIKAN
// -----------------------------------------------------------------------------
$ekoSubjudul = $getVal('ekosistem_subjudul', 'Ekosistem Pendidikan Berkelanjutan');
$ekoJudul = $getVal('ekosistem_judul', $isDarulHikmah 
    ? 'Satu Kompleks Pesantren, Enam Jenjang Pendidikan' 
    : ('Layanan Pendidikan Terpadu di ' . $tenantName));
$ekoDeskripsi = $getVal('ekosistem_deskripsi', 'Menyediakan jalur pendidikan berjenjang dan komprehensif mulai dari pendidikan anak usia dini, madrasah dasar & menengah, hingga jenjang lanjutan.');

// Smart dynamic unit population
$unitData = [];
if (!empty($config['units']) && is_array($config['units'])) {
    $uIdx = 1;
    foreach ($config['units'] as $cu) {
        $unitData[$uIdx] = [
            'nama' => $cu['nama'] ?? ('Unit ' . $uIdx),
            'badge' => $cu['badge'] ?? 'Jenjang Pendidikan',
            'kategori' => $cu['kategori'] ?? 'dasar',
            'deskripsi' => $cu['deskripsi'] ?? 'Program pendidikan unggulan terintegrasi.',
            'logo' => $cu['logo'] ?? '',
            'icon' => $cu['icon'] ?? 'fas fa-graduation-cap',
            'slug' => $cu['slug'] ?? ('unit-' . $uIdx),
            'tag' => $cu['tag'] ?? 'Program Unggulan',
        ];
        $uIdx++;
    }
} elseif (!$isDarulHikmah) {
    // Non-Darul Hikmah dynamic units
    $unitData = [
        1 => [
            'nama' => $getVal('unit_1_nama', 'PAUD / RA Terpadu ' . $tenantName),
            'badge' => $getVal('unit_1_badge', 'Pendidikan Anak Usia Dini'),
            'kategori' => 'dasar',
            'deskripsi' => $getVal('unit_1_deskripsi', 'Membangun pondasi aqidah, pembiasaan akhlakul karimah, dan stimulasi kecerdasan motorik sejak usia dini.'),
            'logo' => $getImg('unit_1_logo'),
            'icon' => 'fas fa-shapes',
            'slug' => 'paud',
            'tag' => $getVal('unit_1_tag', 'Usia 3 - 6 Tahun')
        ],
        2 => [
            'nama' => $getVal('unit_2_nama', 'Madrasah Ibtidaiyah / SD Terpadu'),
            'badge' => $getVal('unit_2_badge', 'Pendidikan Dasar'),
            'kategori' => 'dasar',
            'deskripsi' => $getVal('unit_2_deskripsi', 'Kurikulum nasional terintegrasi nilai keislaman, penguatan literasi numerasi, dan bimbingan tahsin-tahfidz juz amma.'),
            'logo' => $getImg('unit_2_logo'),
            'icon' => 'fas fa-book-open',
            'slug' => 'mi',
            'tag' => $getVal('unit_2_tag', 'Akreditasi Unggul • Fullday')
        ],
        3 => [
            'nama' => $getVal('unit_3_nama', 'MTs / SMP Islam Unggulan'),
            'badge' => $getVal('unit_3_badge', 'Pendidikan Menengah Pertama'),
            'kategori' => 'menengah',
            'deskripsi' => $getVal('unit_3_deskripsi', 'Keseimbangan sains teknologi, kemahiran bahasa Arab & Inggris, tahfidzul qur\'an, dan pembiasaan asrama mandiri.'),
            'logo' => $getImg('unit_3_logo'),
            'icon' => 'fas fa-microscope',
            'slug' => 'mts',
            'tag' => $getVal('unit_3_tag', 'Asrama / Fullday')
        ],
        4 => [
            'nama' => $getVal('unit_4_nama', 'MA / SMA Islam Terpadu'),
            'badge' => $getVal('unit_4_badge', 'Pendidikan Menengah Atas'),
            'kategori' => 'menengah',
            'deskripsi' => $getVal('unit_4_deskripsi', 'Fokus bimbingan tembus PTN favorit, kedinasan, beasiswa luar negeri, dan penguatan riset karya ilmiah santri.'),
            'logo' => $getImg('unit_4_logo'),
            'icon' => 'fas fa-graduation-cap',
            'slug' => 'ma',
            'tag' => $getVal('unit_4_tag', 'Peminatan IPA, IPS & Keagamaan')
        ],
        5 => [
            'nama' => $getVal('unit_5_nama', 'Madrasah Diniyah & Tahfidz'),
            'badge' => $getVal('unit_5_badge', 'Kepesantrenan'),
            'kategori' => 'tinggi',
            'deskripsi' => $getVal('unit_5_deskripsi', 'Kajian kitab turats ahlussunnah wal jama\'ah, halaqah tahfidz bersanad, dan pembinaan kepribadian islami 24 jam.'),
            'logo' => $getImg('unit_5_logo'),
            'icon' => 'fas fa-quran',
            'slug' => 'diniyah',
            'tag' => $getVal('unit_5_tag', 'Program Santri Mukim')
        ],
        6 => [
            'nama' => $getVal('unit_6_nama', 'Program Vokasi & Keterampilan'),
            'badge' => $getVal('unit_6_badge', 'Pendidikan Vokasi'),
            'kategori' => 'tinggi',
            'deskripsi' => $getVal('unit_6_deskripsi', 'Penguatan literasi digital, desain grafis, kewirausahaan, dan kepemimpinan agar lulusan siap berkarya nyata.'),
            'logo' => $getImg('unit_6_logo'),
            'icon' => 'fas fa-user-graduate',
            'slug' => 'vokasi',
            'tag' => $getVal('unit_6_tag', 'Digital & Wirausaha')
        ]
    ];
} else {
    // Darul Hikmah default units
    $unitData = [
        1 => [
            'nama' => $getVal('unit_1_nama', 'PAUD Qu ABC Elrahma'),
            'badge' => $getVal('unit_1_badge', 'Pendidikan Anak Usia Dini'),
            'kategori' => 'dasar',
            'deskripsi' => $getVal('unit_1_deskripsi', 'Membangun fondasi karakter, kecintaan pada Al-Qur\'an, dan stimulasi motorik anak melalui metode bermain yang Islami.'),
            'logo' => $getImg('unit_1_logo'),
            'icon' => 'fas fa-shapes',
            'slug' => 'paud',
            'tag' => $getVal('unit_1_tag', 'Usia 3 - 6 Tahun')
        ],
        2 => [
            'nama' => $getVal('unit_2_nama', 'MI Al-Qur\'an'),
            'badge' => $getVal('unit_2_badge', 'Madrasah Ibtidaiyah'),
            'kategori' => 'dasar',
            'deskripsi' => $getVal('unit_2_deskripsi', 'Pendidikan dasar unggulan dengan integrasi Kurikulum Merdeka Kemenag, hafalan juz 30 mutqin, dan adab harian.'),
            'logo' => $getImg('unit_2_logo'),
            'icon' => 'fas fa-book-open',
            'slug' => 'mi',
            'tag' => $getVal('unit_2_tag', 'Akreditasi A • Fullday')
        ],
        3 => [
            'nama' => $getVal('unit_3_nama', 'MTs YASPI Pakis'),
            'badge' => $getVal('unit_3_badge', 'Madrasah Tsanawiyah'),
            'kategori' => 'menengah',
            'deskripsi' => $getVal('unit_3_deskripsi', 'Pendidikan tingkat menengah dengan keseimbangan sains, literasi bahasa, bimbingan tahfidz, dan pembiasaan asrama.'),
            'logo' => $getImg('unit_3_logo'),
            'icon' => 'fas fa-microscope',
            'slug' => 'mts',
            'tag' => $getVal('unit_3_tag', 'Akreditasi A • Asrama / Reguler')
        ],
        4 => [
            'nama' => $getVal('unit_4_nama', 'MA Progresif'),
            'badge' => $getVal('unit_4_badge', 'Madrasah Aliyah'),
            'kategori' => 'menengah',
            'deskripsi' => $getVal('unit_4_deskripsi', 'Persiapan matang menuju Perguruan Tinggi Negeri (PTN) & Timur Tengah dengan pembinaan riset, tahfidz, dan kitab kuning.'),
            'logo' => $getImg('unit_4_logo'),
            'icon' => 'fas fa-graduation-cap',
            'slug' => 'ma',
            'tag' => $getVal('unit_4_tag', 'Jurusan IPA, IPS & Agama')
        ],
        5 => [
            'nama' => $getVal('unit_5_nama', 'S1 FAI UNDARIS'),
            'badge' => $getVal('unit_5_badge', 'Perguruan Tinggi (S1)'),
            'kategori' => 'tinggi',
            'deskripsi' => $getVal('unit_5_deskripsi', 'Program Sarjana Fakultas Agama Islam untuk mencetak sarjana cendekia muslim yang profesional, berwawasan luas, dan berintegritas.'),
            'logo' => $getImg('unit_5_logo'),
            'icon' => 'fas fa-university',
            'slug' => 's1',
            'tag' => $getVal('unit_5_tag', 'Gelar S.Pd & S.Ag')
        ],
        6 => [
            'nama' => $getVal('unit_6_nama', 'S2 FAI UNDARIS'),
            'badge' => $getVal('unit_6_badge', 'Pascasarjana (S2)'),
            'kategori' => 'tinggi',
            'deskripsi' => $getVal('unit_6_deskripsi', 'Program Magister Pendidikan Agama Islam untuk penguatan riset akademik, kepemimpinan pendidikan, dan keahlian metodologi Islam.'),
            'logo' => $getImg('unit_6_logo'),
            'icon' => 'fas fa-user-graduate',
            'slug' => 's2',
            'tag' => $getVal('unit_6_tag', 'Gelar Magister (M.Pd)')
        ]
    ];
}

$smkBadge = $getVal('smk_badge', 'Segera Hadir');
$smkJudul = $getVal('smk_judul', $isDarulHikmah 
    ? 'Pengembangan Unit Baru: SMK Darul Hikmah Kyai Abdan' 
    : ('Pengembangan Unit Baru & Program Kejuruan ' . $tenantName));
$smkDeskripsi = $getVal('smk_deskripsi', 'Sekolah Kejuruan modern berbasis vokasi industri 4.0, teknologi digital, rekayasa perangkat lunak, dan kewirausahaan santri dengan landasan moral yang kokoh.');

// -----------------------------------------------------------------------------
// 5. DATA PENDIDIKAN DINIYAH SALAFIYAH & TAHFIDZ
// -----------------------------------------------------------------------------
$dinSubjudul = $getVal('diniyah_subjudul', $isDarulHikmah ? 'Jantung Kepesantrenan' : 'Program Unggulan & Karakter');
$dinJudul = $getVal('diniyah_judul', $isDarulHikmah ? 'Pendidikan Diniyah Salafiyah & Tahfidzul Qur\'an' : 'Penguatan Adab, Tahfidz & Keilmuan Terpadu');
$dinDeskripsi = $getVal('diniyah_deskripsi', $isDarulHikmah 
    ? 'Menjaga kemurnian tradisi pesantren salaf melalui metode Sorogan, Bandongan, dan Wetonan dalam mengkaji kitab-kitab muktabarah para ulama Ahlussunnah wal Jama\'ah an-Nahdliyyah.'
    : 'Menanamkan nilai-nilai luhur dan aqidah yang kokoh melalui pembiasaan harian, tadarus Al-Qur\'an, kajian tematik, serta bimbingan ibadah praktis.');
$dinGambar = $getImg('diniyah_gambar', 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&q=80&w=800');
$dinJadwalJam = $getVal('diniyah_jadwal_jam', $isDarulHikmah ? 'Pukul 03.30 - 22.00 WIB' : 'Jadwal Terbimbing & Disiplin');
$dinJadwalDesc = $getVal('diniyah_jadwal_desc', $isDarulHikmah ? 'Dari Qiyamul Lail, Diniyah Pagi, Sekolah Formal, hingga Halaqah Ba\'da Isya.' : 'Dari kegiatan belajar pagi, pembiasaan ibadah berjamaah, hingga bimbingan malam.');

$dinMapel = [
    ['nama' => $getVal('diniyah_mapel_1', 'Al-Qur\'an & Tajwid'), 'icon' => 'fas fa-quran', 'desc' => $getVal('diniyah_mapel_1_desc', 'Tahsinul Qiro\'ah, Makhorijul Huruf, dan Sanad Qira\'ah')],
    ['nama' => $getVal('diniyah_mapel_2', 'Fiqih Ibadah'), 'icon' => 'fas fa-praying-hands', 'desc' => $getVal('diniyah_mapel_2_desc', 'Tuntunan thoharoh, shalat fardhu & amalan sunnah')],
    ['nama' => $getVal('diniyah_mapel_3', 'Kajian Hadits & Sirah'), 'icon' => 'fas fa-book-reader', 'desc' => $getVal('diniyah_mapel_3_desc', 'Hadits pilihan, budi pekerti & sejarah rasulullah')],
    ['nama' => $getVal('diniyah_mapel_4', 'Bahasa Arab & Asing'), 'icon' => 'fas fa-comments', 'desc' => $getVal('diniyah_mapel_4_desc', 'Muhadatsah, kosa kata tematik & percakapan aktif')],
    ['nama' => $getVal('diniyah_mapel_5', 'Nahwu, Shorof & Kaidah'), 'icon' => 'fas fa-spell-check', 'desc' => $getVal('diniyah_mapel_5_desc', 'Kaidah dasar pemahaman teks bahasa arab & literasi')],
    ['nama' => $getVal('diniyah_mapel_6', 'Akhlak & Karakter'), 'icon' => 'fas fa-heart', 'desc' => $getVal('diniyah_mapel_6_desc', 'Adab pergaulan, bakti orang tua, dan pembinaan nurani')],
];

// -----------------------------------------------------------------------------
// 6. DATA NILAI UTAMA & KARAKTER SANTRI
// -----------------------------------------------------------------------------
$nilaiSubjudul = $getVal('nilai_subjudul', 'Nilai & Karakter');
$nilaiJudul = $getVal('nilai_judul', 'Empat Pilar Pembentukan Generasi Unggul');
$nilaiDeskripsi = $getVal('nilai_deskripsi', 'Mempersiapkan generasi yang tangguh memegang teguh aqidah, berakhlak mulia, dan siap bersaing di kancah nasional maupun global.');

$nilaiPilar = [
    [
        'icon' => 'fas fa-kaaba',
        'judul' => $getVal('nilai_1_judul', 'Kedalaman Spiritual'),
        'desc' => $getVal('nilai_1_desc', 'Pembiasaan ibadah fardhu berjama\'ah, shalat dhuha, tahajud, dan doa harian.')
    ],
    [
        'icon' => 'fas fa-brain',
        'judul' => $getVal('nilai_2_judul', 'Keunggulan Akademik'),
        'desc' => $getVal('nilai_2_desc', 'Kurikulum bermutu, sains, matematika, dan literasi yang menstimulasi daya kritis.')
    ],
    [
        'icon' => 'fas fa-users-cog',
        'judul' => $getVal('nilai_3_judul', 'Kemandirian & Adab'),
        'desc' => $getVal('nilai_3_desc', 'Melatih empati, kepemimpinan (qiyadah), kebersihan, dan tanggung jawab sosial.')
    ],
    [
        'icon' => 'fas fa-laptop-code',
        'judul' => $getVal('nilai_4_judul', 'Kecakapan Digital'),
        'desc' => $getVal('nilai_4_desc', 'Pengenalan teknologi komputasi, desain, dan media digital yang santun dan produktif.')
    ],
];

// -----------------------------------------------------------------------------
// 7. DATA TESTIMONIAL
// -----------------------------------------------------------------------------
$testiSubjudul = $getVal('testi_subjudul', 'Suara Keluarga ' . $tenantName);
$testiJudul = $getVal('testi_judul', 'Pengalaman Nyata Santri & Wali Murid');
$testiDeskripsi = $getVal('testi_deskripsi', 'Kepercayaan orang tua adalah amanah terbesar bagi kami dalam membimbing putra-putri tercinta.');

$testiItems = [
    [
        'nama' => $getVal('testi_1_nama', 'Bpk. H. Abdullah Siregar'),
        'role' => $getVal('testi_1_role', 'Wali Santri'),
        'badge' => $getVal('testi_1_badge', 'Wali Santri Terverifikasi'),
        'teks' => $getVal('testi_1_teks', $isDarulHikmah 
            ? 'Alhamdulillah, sejak mondok di Darul Hikmah, putra kami tidak hanya meraih nilai akademik memuaskan di MTs, tapi hafalan Qur\'annya bertambah pesat dan akhlaknya kepada orang tua sangat santun.'
            : ('Alhamdulillah, sejak belajar di ' . $tenantName . ', putra kami menunjukkan perubahan karakter yang luar biasa, disiplin ibadahnya meningkat dan prestasinya memuaskan.')),
        'foto' => $getImg('testi_1_foto', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150'),
    ],
    [
        'nama' => $getVal('testi_2_nama', 'Siti Nurhaliza, S.Ag'),
        'role' => $getVal('testi_2_role', 'Alumni Berprestasi'),
        'badge' => $getVal('testi_2_badge', 'Alumni'),
        'teks' => $getVal('testi_2_teks', 'Integrasi keilmuan di sini luar biasa. Di kelas formal kami dibimbing meraih prestasi terbaik, dan bimbingan adab dari guru menjadi bekal paling berharga dalam kehidupan bermasyarakat.'),
        'foto' => $getImg('testi_2_foto', 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150'),
    ],
    [
        'nama' => $getVal('testi_3_nama', 'Ibu dr. Rahmawati'),
        'role' => $getVal('testi_3_role', 'Wali Murid'),
        'badge' => $getVal('testi_3_badge', 'Wali Murid Terverifikasi'),
        'teks' => $getVal('testi_3_teks', 'Lingkungan belajar sangat suportif, guru-guru dan ustadz sangat penuh perhatian. Anak merasa nyaman, bahagia, dan selalu bersemangat masuk sekolah setiap hari.'),
        'foto' => $getImg('testi_3_foto', 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=150'),
    ],
];

// -----------------------------------------------------------------------------
// 8. DATA FAQ (TANYA JAWAB)
// -----------------------------------------------------------------------------
$faqSubjudul = $getVal('faq_subjudul', 'Tanya Jawab');
$faqJudul = $getVal('faq_judul', 'Pertanyaan yang Sering Diajukan');
$faqDeskripsi = $getVal('faq_deskripsi', 'Informasi praktis seputar pendaftaran santri baru, fasilitas, dan kurikulum pendidikan di ' . $tenantName . '.');

$faqItems = [
    [
        'tanya' => $getVal('faq_1_tanya', 'Bagaimana alur pendaftaran santri/siswa baru (PPDB) di ' . $tenantName . '?'),
        'jawab' => $getVal('faq_1_jawab', 'Pendaftaran dapat dilakukan secara online melalui menu <strong>Daftar PPDB</strong> di website ini atau datang langsung ke sekretariat. Setelah mengisi formulir dan mengunggah berkas, calon peserta didik akan dijadwalkan untuk proses observasi dan verifikasi berkas.')
    ],
    [
        'tanya' => $getVal('faq_2_tanya', 'Apakah tersedia program asrama (boarding) maupun reguler (fullday)?'),
        'jawab' => $getVal('faq_2_jawab', 'Ya, kami menyediakan opsi program asrama penuh (boarding) bagi santri mukim dan program reguler/fullday sesuai dengan jenjang unit pendidikan yang dipilih.')
    ],
    [
        'tanya' => $getVal('faq_3_tanya', 'Bagaimana penyelarasan antara kurikulum nasional dan penguatan karakter/diniyah?'),
        'jawab' => $getVal('faq_3_jawab', 'Jadwal harian telah dirancang terintegrasi dan proporsional. Pagi hari difokuskan pada kegiatan kurikulum akademik formal, diselingi pembiasaan ibadah, dan dilanjutkan penguatan tahfidz serta kajian keagamaan.')
    ],
    [
        'tanya' => $getVal('faq_4_tanya', 'Apakah tersedia program beasiswa prestasi atau keringanan biaya?'),
        'jawab' => $getVal('faq_4_jawab', 'Ya, tersedia beasiswa prestasi bagi siswa berprestasi akademik, tahfidzul qur\'an, serta program beasiswa peduli bagi keluarga prasejahtera melalui seleksi berkas.')
    ],
];

// -----------------------------------------------------------------------------
// 9. DATA LOKASI & KONTAK
// -----------------------------------------------------------------------------
$lokasiSubjudul = $getVal('lokasi_subjudul', 'Lokasi & Akses Kampus');
$lokasiJudul = $getVal('lokasi_judul', 'Kunjungi Kampus ' . $tenantName);
$lokasiDesc = $getVal('lokasi_desc', $isDarulHikmah 
    ? 'Kawasan asri nan tenang di lereng pegunungan Pakis, Magelang, sangat kondusif untuk menimba ilmu dan menghafal Al-Qur\'an.' 
    : 'Lingkungan belajar yang asri, nyaman, dan kondusif untuk menimba ilmu, menumbuhkan karakter, dan mencetak generasi berprestasi.');

$kontakKampusNama = $getVal('kontak_kampus_nama', $isDarulHikmah ? 'Kampus Pusat Kyai Abdan' : ('Kampus ' . $tenantName));
$kontakSubnama = $getVal('kontak_subnama', $isDarulHikmah ? 'Pondok Pesantren & Madrasah Terpadu' : 'Pusat Layanan Pendidikan Terpadu');
$kontakAlamat = $getVal('kontak_alamat', ($tenant && $tenant->hasAttribute('address') && !empty($tenant->address)) ? $tenant->address : 'Jl. Balak. 03km Kembangkuning, Kembang Kuning, Rejosari, Kec. Pakis, Kabupaten Magelang, Jawa Tengah 56266');
$kontakWhatsapp = $getVal('kontak_whatsapp', ($tenant && !empty($tenant->phone)) ? $tenant->phone : '+62 857-2722-1118');
$cleanKontakWa = preg_replace('/[^0-9]/', '', $kontakWhatsapp);
if (strpos($cleanKontakWa, '0') === 0) {
    $cleanKontakWa = '62' . substr($cleanKontakWa, 1);
}
$kontakEmail = $getVal('kontak_email', ($tenant && $tenant->email) ? $tenant->email : 'ponpeskyaiabdan@gmail.com');
$kontakJam = $getVal('kontak_jam_pelayanan', 'Senin - Sabtu: 07.30 - 16.00 WIB');
$kontakMapsLink = $getVal('kontak_maps_link', (!$isDarulHikmah) ? ('https://maps.google.com/?q=' . urlencode($tenantName . ' ' . $kontakAlamat)) : 'https://maps.app.goo.gl/CPz63UW6NWooJAHY9');

$defaultEmbedIndex = $isDarulHikmah 
    ? 'https://maps.google.com/maps?q=-7.4540617,110.3111716+(Pondok+Pesantren+Darul+Hikmah+Kyai+Abdan)&t=&z=16&ie=UTF8&iwloc=&output=embed'
    : 'https://maps.google.com/maps?q=' . urlencode($tenantName . ' ' . $kontakAlamat) . '&t=&z=15&ie=UTF8&iwloc=&output=embed';
$rawEmbedIndex = trim($getVal('kontak_maps_url', $defaultEmbedIndex), "'\" ");
$mapsEmbedIndex = (!empty($rawEmbedIndex) && $rawEmbedIndex !== '$defaultEmbed' && strpos($rawEmbedIndex, 'http') === 0) 
    ? $rawEmbedIndex 
    : $defaultEmbedIndex;

// -----------------------------------------------------------------------------
// 10. DATA CTA PPDB (CALL TO ACTION)
// -----------------------------------------------------------------------------
$ctaBadge = $getVal('cta_badge', 'PPDB Tahun Pelajaran 2026/2027 Dibuka');
$ctaJudul = $getVal('cta_judul', 'Mari Bergabung Bersama Keluarga Besar ' . $tenantName);
$ctaDeskripsi = $getVal('cta_deskripsi', 'Wujudkan impian putra-putri Anda menjadi generasi berilmu, bertauhid kokoh, dan berakhlakul karimah. Dapatkan konsultasi gratis dan panduan pendaftaran santri baru bersama tim sekretariat kami.');
$ctaWaNomor = $getVal('cta_wa_nomor', ($tenant && $tenant->phone) ? $tenant->phone : '6285727221118');
$ctaWaNomorClean = preg_replace('/[^0-9]/', '', $ctaWaNomor);
if (strpos($ctaWaNomorClean, '0') === 0) {
    $ctaWaNomorClean = '62' . substr($ctaWaNomorClean, 1);
}
$ctaWaTeks = $getVal('cta_wa_teks', "Assalamu'alaikum Admin PPDB " . $tenantName . ", mohon info brosur dan biaya pendaftaran");

// -----------------------------------------------------------------------------
// 11. DATA BERITA & WARTA TERBARU
// -----------------------------------------------------------------------------
$beritaFallback = [
    [
        'title' => ['rendered' => 'Santri Berprestasi ' . $tenantName . ' Raih Juara 1 Tingkat Provinsi'],
        'slug' => 'santri-berprestasi-juara-1',
        'date' => '2026-08-15',
        'category' => 'Prestasi',
        'img' => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600',
        'excerpt' => ['rendered' => 'Prestasi membanggakan kembali ditorehkan oleh santri ' . $tenantName . ' dalam ajang kompetisi ilmiah dan keagamaan tingkat provinsi tahun ini...']
    ],
    [
        'title' => ['rendered' => 'Pelepasan Kafilah Da\'i Santri Mengabdi ke Masyarakat'],
        'slug' => 'santri-mengabdi-masyarakat-2026',
        'date' => '2026-08-08',
        'category' => 'Khidmah Santri',
        'img' => 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&q=80&w=600',
        'excerpt' => ['rendered' => 'Sebanyak puluhan santri senior diberangkatkan untuk melaksanakan program pengabdian masyarakat, mengajar ngaji dan pembinaan keagamaan...']
    ],
    [
        'title' => ['rendered' => 'Penerimaan Peserta Didik Baru (PPDB) TP 2026/2027 Resmi Dibuka'],
        'slug' => 'ppdb-resmi-dibuka-2026-2027',
        'date' => '2026-08-01',
        'category' => 'Pengumuman',
        'img' => 'https://images.unsplash.com/photo-1576267423445-b2e0074d68a4?auto=format&fit=crop&q=80&w=600',
        'excerpt' => ['rendered' => 'Pendaftaran santri baru untuk seluruh jenjang unit pendidikan terpadu di ' . $tenantName . ' telah dibuka secara serentak melalui portal online...']
    ]
];

$daftarBerita = (!empty($beritaTerbaru) && is_array($beritaTerbaru)) ? $beritaTerbaru : $beritaFallback;
?>



<!-- ==========================================================================
     1. 🌟 HERO SECTION BENTO SPLIT MODERN 🌟
     ========================================================================== -->
<section class="hero-section" style="background-image: url('<?= Html::encode($bgHero) ?>');">
    <div class="hero-overlay"></div>
    
    <div class="container hero-content py-4">
        <div class="row align-items-center g-5">
            <!-- Kolom Teks Hero -->
            <div class="col-lg-7 text-center text-lg-start">
                <div class="badge-glass-hero mb-3">
                    <span class="status-dot"></span>
                    <span><?= Html::encode($heroBadge) ?></span>
                </div>

                <h1 class="display-4 fw-extrabold text-white mb-3 hero-main-title" style="line-height: 1.15; font-size: clamp(1.75rem, 1rem + 3.2vw, 3.4rem);">
                    <?= \yii\helpers\HtmlPurifier::process($judulHero) ?>
                </h1>

                <p class="text-white-50 lead mb-4 pe-lg-4 hero-main-lead" style="font-size: clamp(0.95rem, 0.85rem + 0.45vw, 1.125rem); line-height: 1.75;">
                    <?= Html::encode($subjudulHero) ?>
                </p>

                <!-- Tombol CTA -->
                <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-2 gap-sm-3 mb-4 mb-md-5 hero-cta-wrap">
                    <a href="<?= $tenantUrl('/site/ppdb') ?>" class="btn btn-gold-custom">
                        <i class="fas fa-user-plus" aria-hidden="true"></i> <?= Html::encode($heroCtaDaftar) ?>
                    </a>
                    <a href="#ekosistem" class="btn btn-glass-hero">
                        <i class="fas fa-compass" aria-hidden="true"></i> <?= Html::encode($heroCtaJelajah) ?>
                    </a>
                </div>

                <!-- Trust Metrics / Stats Counter Bar -->
                <div class="row g-2 g-sm-3 pt-2 text-start hero-stats-row">
                    <div class="col-6 col-sm-3">
                        <div class="border-start border-warning ps-2 ps-sm-3 hero-stat-box">
                            <h3 class="fw-bold text-white m-0 stat-counter" data-count="<?= Html::encode($heroStatTahun) ?>" style="font-size: clamp(1.35rem, 1rem + 1.2vw, 1.8rem);"><?= Html::encode($heroStatTahun) ?></h3>
                            <small class="text-white-50" style="font-size: 0.75rem;">Tahun Pengabdian</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="border-start border-success ps-2 ps-sm-3 hero-stat-box">
                            <h3 class="fw-bold text-white m-0 stat-counter" data-count="<?= Html::encode($heroStatJenjang) ?>" style="font-size: clamp(1.35rem, 1rem + 1.2vw, 1.8rem);"><?= Html::encode($heroStatJenjang) ?></h3>
                            <small class="text-white-50" style="font-size: 0.75rem;">Jenjang Lembaga</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="border-start border-info ps-2 ps-sm-3 hero-stat-box">
                            <h3 class="fw-bold text-white m-0 stat-counter" data-count="<?= Html::encode($heroStatSantri) ?>" style="font-size: clamp(1.35rem, 1rem + 1.2vw, 1.8rem);"><?= Html::encode($heroStatSantri) ?></h3>
                            <small class="text-white-50" style="font-size: 0.75rem;">Santri &amp; Alumni</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="border-start border-warning ps-2 ps-sm-3 hero-stat-box">
                            <h3 class="fw-bold text-warning m-0" style="font-size: clamp(1.35rem, 1rem + 1.2vw, 1.8rem);"><?= Html::encode($heroStatAkreditasi) ?></h3>
                            <small class="text-white-50" style="font-size: 0.75rem;">Akreditasi Unggul</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Visual Showcase Hero -->
            <div class="col-lg-5 d-none d-lg-block">
                <div class="position-relative">
                    <!-- Layer Foto Utama -->
                    <div class="rounded-4 overflow-hidden shadow-2xl border border-white border-opacity-25" style="border-radius: 28px; box-shadow: 0 25px 60px rgba(0,0,0,0.5);">
                        <img src="<?= Html::encode($heroGambarVisual) ?>" 
                             alt="Santri Belajar <?= Html::encode($tenantName) ?>" 
                             class="img-fluid w-100" 
                             style="height: 480px; object-fit: cover;">
                    </div>

                    <!-- Floating Card 1: Tahfidz -->
                    <div class="hero-glass-card floating-element position-absolute" style="top: -20px; right: -25px;">
                        <div class="rounded-circle bg-warning d-flex align-items-center justify-content-center text-dark" style="width: 44px; height: 44px;">
                            <i class="fas fa-quran fa-lg"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-white small"><?= Html::encode($heroFloat1Judul) ?></div>
                            <div class="text-warning small" style="font-size: 0.75rem;"><i class="fas fa-check-circle me-1"></i> <?= Html::encode($heroFloat1Sub) ?></div>
                        </div>
                    </div>

                    <!-- Floating Card 2: PPDB Aktif -->
                    <div class="hero-glass-card floating-element-delay position-absolute" style="bottom: 30px; left: -30px;">
                        <div class="rounded-circle bg-success d-flex align-items-center justify-content-center text-white" style="width: 44px; height: 44px;">
                            <i class="fas fa-award fa-lg"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-white small"><?= Html::encode($heroFloat2Judul) ?></div>
                            <div class="text-white-50 small" style="font-size: 0.75rem;"><?= Html::encode($heroFloat2Sub) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🌟 Hero Scroll Down Indicator 🌟 -->
        <div class="hero-scroll-indicator text-center">
            <a href="#usp-bar" class="scroll-down-btn">
                <span class="scroll-mouse">
                    <span class="scroll-wheel"></span>
                </span>
                <span class="scroll-text d-block mt-2 small fw-semibold">Gulir Ke Bawah <i class="fas fa-chevron-down ms-1 animated-bounce"></i></span>
            </a>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. 🌟 USP BAR / 4 PILAR UTAMA (MENGAMBANG ELEGAN) 🌟
     ========================================================================== -->
<div class="container usp-bar" id="usp-bar">
    <div class="usp-card reveal-up">
        <div class="row g-3">
            <?php foreach ($uspItems as $uIdx => $usp): 
                $uStagger = 'stagger-' . ($uIdx + 1);
                $uAnim = ($uIdx == 0) ? 'reveal-left' : (($uIdx == 3) ? 'reveal-right' : 'reveal-up');
            ?>
                <div class="col-md-6 col-lg-3">
                    <div class="usp-item <?= $uAnim ?> <?= $uStagger ?>">
                        <div class="usp-icon-wrap">
                            <i class="<?= $usp['icon'] ?>"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1 text-heading" style="font-size: 0.95rem;"><?= Html::encode($usp['judul']) ?></h6>
                            <small class="text-muted" style="font-size: 0.8rem;"><?= Html::encode($usp['desc']) ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ==========================================================================
     3. 🌟 TENTANG KAMI (EDITORIAL PRESENTATION) 🌟
     ========================================================================== -->
<section class="py-5 my-4">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <!-- Visual Collage Kolom Kiri -->
            <div class="col-lg-5 reveal-left about-image-wrapper">
                <div class="position-relative">
                    <div class="img-hover-container rounded-4 shadow-xl border border-white" style="border-radius: 28px;">
                        <img src="<?= Html::encode($tentangGambar) ?>" 
                             alt="<?= Html::encode($tentangJudul) ?>" 
                             class="img-fluid img-hover-zoom w-100 responsive-editorial-img" 
                             loading="lazy" decoding="async"
                             style="min-height: 420px; object-fit: cover; border-radius: 28px;">
                    </div>
                    <!-- Badge Pengalaman Mengambang -->
                    <div class="position-absolute bg-white rounded-4 p-3 shadow-lg border d-flex align-items-center gap-3 reveal-scale stagger-2 floating-corner-badge" 
                         style="bottom: -25px; right: -15px; border-radius: 20px; border-color: rgba(8, 116, 67, 0.2) !important;">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                            <i class="fas fa-certificate fa-lg" aria-hidden="true"></i>
                        </div>
                        <div>
                            <div class="fw-extrabold text-heading" style="font-size: 1.25rem; line-height: 1;"><?= Html::encode($tentangBadgeTahun) ?></div>
                            <small class="text-muted" style="font-size: 0.75rem;"><?= Html::encode($tentangBadgeSub) ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Teks Deskripsi Kolom Kanan -->
            <div class="col-lg-7 ps-lg-4 reveal-right about-content-box">
                <div class="section-header text-start mb-4 reveal-up stagger-1">
                    <span class="section-tag"><i class="fas fa-mosque me-1" aria-hidden="true"></i> <?= Html::encode($tentangSubjudul) ?></span>
                    <h2 class="section-title"><?= Html::encode($tentangJudul) ?></h2>
                </div>

                <p class="text-body mb-4 reveal-up stagger-2" style="font-size: 1.05rem; line-height: 1.8;">
                    <?= Html::encode($tentangDeskripsi) ?>
                </p>

                <!-- 4 Poin Keunggulan Utama -->
                <div class="row g-3 mb-4">
                    <?php foreach ($tentangPoin as $pIdx => $poin): 
                        $pStagger = 'stagger-' . ($pIdx + 1);
                    ?>
                        <div class="col-sm-6 reveal-up <?= $pStagger ?>">
                            <div class="d-flex align-items-start gap-2">
                                <i class="fas fa-check-circle text-success mt-1 flex-shrink-0" aria-hidden="true"></i>
                                <div>
                                    <strong class="text-heading d-block"><?= Html::encode($poin['judul']) ?></strong>
                                    <small class="text-muted"><?= Html::encode($poin['desc']) ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 reveal-up stagger-5 mobile-stack-btns">
                    <a href="<?= $tenantUrl('/site/profil') ?>" class="btn btn-primary-custom">
                        Selengkapnya Tentang Lembaga <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                    <a href="<?= $tenantUrl('/site/galeri') ?>" class="btn btn-outline-custom">
                        <i class="fas fa-images me-1" aria-hidden="true"></i> Galeri Momen
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     4. 🌟 EKOSISTEM PENDIDIKAN BENTO GRID (DINAMIS ACF) 🌟
     ========================================================================== -->
<section id="ekosistem" class="py-5 bg-white border-top border-bottom">
    <div class="container py-lg-4">
        <!-- Section Heading -->
        <div class="section-header text-center reveal-scale">
            <span class="section-tag"><i class="fas fa-graduation-cap me-1"></i> <?= Html::encode($ekoSubjudul) ?></span>
            <h2 class="section-title"><?= Html::encode($ekoJudul) ?></h2>
            <p class="section-desc"><?= Html::encode($ekoDeskripsi) ?></p>
        </div>

        <!-- 6 Kartu Unit Jenjang Pendidikan -->
        <div class="row g-4">
            <?php foreach ($unitData as $i => $unit): 
                $isHigherEd = ($i == 5 || $i == 6);
                $staggerClass = 'stagger-' . ((($i - 1) % 3) + 1);
            ?>
                <div class="col-lg-4 col-md-6 reveal-up <?= $staggerClass ?>">
                    <div class="unit-card <?= $isHigherEd ? 'is-higher-ed' : '' ?>">
                        <div>
                            <!-- Header Kartu: Ikon & Badge -->
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="unit-icon-box">
                                    <?php if (!empty($unit['logo'])): ?>
                                        <img src="<?= Html::encode($unit['logo']) ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit;" alt="Logo <?= Html::encode($unit['nama']) ?>" loading="lazy" decoding="async">
                                    <?php else: ?>
                                        <i class="<?= $unit['icon'] ?>"></i>
                                    <?php endif; ?>
                                </div>
                                <span class="badge-pill-modern" style="font-size: 0.75rem;">
                                    <?= Html::encode($unit['badge']) ?>
                                </span>
                            </div>

                            <!-- Judul & Tag -->
                            <h4 class="fw-bold text-heading mb-1" style="font-size: 1.25rem;">
                                <?= Html::encode($unit['nama']) ?>
                            </h4>
                            <div class="text-success small fw-semibold mb-3">
                                <i class="fas fa-tag me-1"></i> <?= Html::encode($unit['tag'] ?? 'Program Unggulan') ?>
                            </div>

                            <!-- Deskripsi -->
                            <p class="text-muted small mb-4" style="line-height: 1.7;">
                                <?= Html::encode($unit['deskripsi']) ?>
                            </p>
                        </div>

                        <!-- Footer Kartu -->
                        <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                            <a href="<?= $tenantUrl('/site/unit', ['slug' => $unit['slug']]) ?>" class="fw-bold text-success text-decoration-none small stretched-link">
                                Detail Kurikulum & Pendaftaran <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                            <span class="text-muted small"><i class="fas fa-info-circle"></i></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Kartu SMK Coming Soon (Banner Modern Vokasi) -->
            <div class="col-12 mt-4 reveal-scale stagger-2">
                <div class="smk-banner p-4 p-md-5">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <span class="badge-gold-modern mb-3" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4);">
                                <i class="fas fa-rocket me-1"></i> <?= Html::encode($smkBadge) ?>
                            </span>
                            <h3 class="fw-bold text-white mb-2" style="font-size: 1.75rem;">
                                <?= Html::encode($smkJudul) ?>
                            </h3>
                            <p class="text-white-50 mb-4 mb-lg-0" style="font-size: 1.05rem; line-height: 1.7; max-width: 90%;">
                                <?= Html::encode($smkDeskripsi) ?>
                            </p>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <a href="<?= $tenantUrl('/site/contact') ?>" class="btn btn-gold-custom">
                                <i class="fas fa-envelope-open-text me-1"></i> Dapatkan Info Peluncuran
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     5. 🌟 PENDIDIKAN DINIYAH SALAFIYAH & TAHFIDZ 🌟
     ========================================================================== -->
<section class="diniyah-section py-5 pattern-islamic-dark">
    <div class="container py-lg-5">
        <div class="row align-items-center g-5">
            <!-- Kolom Teks & Mata Pelajaran -->
            <div class="col-lg-7 reveal-left diniyah-lead-box">
                <span class="badge-gold-modern mb-3">
                    <i class="fas fa-star me-1"></i> <?= Html::encode($dinSubjudul) ?>
                </span>
                <h2 class="display-6 fw-extrabold text-white mb-3" style="line-height: 1.25;">
                    <?= Html::encode($dinJudul) ?>
                </h2>
                <p class="text-white-50 lead mb-4" style="font-size: 1.05rem; line-height: 1.8;">
                    <?= Html::encode($dinDeskripsi) ?>
                </p>

                <!-- Grid 6 Kotak Mata Pelajaran Kitab Kuning -->
                <div class="row g-3 mt-2">
                    <?php foreach ($dinMapel as $idx => $mapel): 
                        $mapelStagger = 'stagger-' . (($idx % 3) + 1);
                    ?>
                        <div class="col-md-4 col-6 reveal-scale <?= $mapelStagger ?>">
                            <div class="diniyah-mapel-card h-100">
                                <i class="<?= $mapel['icon'] ?> fa-2x text-warning mb-2"></i>
                                <h6 class="fw-bold text-white mb-1" style="font-size: 0.95rem;">
                                    <?= Html::encode($mapel['nama']) ?>
                                </h6>
                                <small class="text-white-50" style="font-size: 0.75rem;">
                                    <?= Html::encode($mapel['desc'] ?? 'Kajian Kitab Turats') ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 pt-2 reveal-up stagger-3">
                    <a href="<?= $tenantUrl('/site/pesantren') ?>" class="btn btn-gold-custom">
                        <i class="fas fa-book-open me-1"></i> Kurikulum Diniyah Lengkap
                    </a>
                </div>
            </div>

            <!-- Kolom Visual Diniyah -->
            <div class="col-lg-5 reveal-right diniyah-img-wrapper">
                <div class="position-relative">
                    <div class="rounded-4 overflow-hidden shadow-2xl border border-white border-opacity-25" style="border-radius: 28px;">
                        <img src="<?= Html::encode($dinGambar) ?>" 
                             alt="<?= Html::encode($dinJudul) ?>" 
                             class="img-fluid w-100 responsive-editorial-img" 
                             loading="lazy" decoding="async"
                             style="min-height: 460px; object-fit: cover;">
                    </div>

                    <!-- Highlight Rutinitas Santri -->
                    <div class="position-absolute bg-white rounded-4 p-3 p-sm-4 shadow-xl text-dark reveal-scale stagger-2 floating-corner-badge-left" 
                         style="bottom: -25px; left: -20px; max-width: 320px; border-radius: 20px; border: 2px solid var(--emerald-200);">
                        <div class="d-flex align-items-center gap-2 text-success fw-bold small mb-1">
                            <i class="fas fa-clock" aria-hidden="true"></i> Jadwal Harian Terbimbing
                        </div>
                        <h6 class="fw-bold m-0 text-heading"><?= Html::encode($dinJadwalJam) ?></h6>
                        <small class="text-muted" style="font-size: 0.775rem;"><?= Html::encode($dinJadwalDesc) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     6. 🌟 NILAI UTAMA & PROGRAM UNGGULAN 🌟
     ========================================================================== -->
<section class="py-5 bg-light">
    <div class="container py-lg-4">
        <div class="section-header text-center reveal-scale">
            <span class="section-tag"><i class="fas fa-compass me-1"></i> <?= Html::encode($nilaiSubjudul) ?></span>
            <h2 class="section-title"><?= Html::encode($nilaiJudul) ?></h2>
            <p class="section-desc"><?= Html::encode($nilaiDeskripsi) ?></p>
        </div>

        <div class="row g-4">
            <?php foreach ($nilaiPilar as $npIdx => $pilar): 
                $npStagger = 'stagger-' . ($npIdx + 1);
            ?>
                <div class="col-lg-3 col-md-6 reveal-up <?= $npStagger ?>">
                    <div class="feature-card">
                        <div class="feature-icon-circle">
                            <i class="<?= $pilar['icon'] ?>"></i>
                        </div>
                        <h5 class="fw-bold text-heading mb-2"><?= Html::encode($pilar['judul']) ?></h5>
                        <p class="text-muted small mb-0"><?= Html::encode($pilar['desc']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==========================================================================
     7. 🌟 KABAR & BERITA TERBARU (TERHUBUNG KE WP / FALLBACK) 🌟
     ========================================================================== -->
<section class="py-5 bg-white">
    <div class="container py-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 reveal-up news-header-box">
            <div>
                <span class="badge-pill-modern mb-2"><i class="fas fa-newspaper me-1"></i> Jendela Berita</span>
                <h2 class="section-title m-0">Kabar & Publikasi <?= Html::encode($isDarulHikmah ? 'Pesantren' : $tenantName) ?></h2>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="<?= $tenantUrl('/site/semua-berita') ?>" class="btn btn-outline-custom">
                    Lihat Semua Berita <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach (array_slice($daftarBerita, 0, 3) as $bIdx => $berita): 
                $slug = $berita['slug'] ?? 'detail-berita';
                $judul = $berita['title']['rendered'] ?? 'Tanpa Judul';
                $tanggal = isset($berita['date']) ? date('d M Y', strtotime($berita['date'])) : date('d M Y');
                $ringkasan = strip_tags($berita['excerpt']['rendered'] ?? '');
                
                $gambar = isset($berita['_embedded']['wp:featuredmedia'][0]['source_url']) 
                          ? $berita['_embedded']['wp:featuredmedia'][0]['source_url'] 
                          : ($berita['img'] ?? 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600');
                
                $kategori = isset($berita['_embedded']['wp:term'][0][0]['name']) 
                            ? $berita['_embedded']['wp:term'][0][0]['name'] 
                            : ($berita['category'] ?? 'Warta');
                $bStagger = 'stagger-' . ($bIdx + 1);
            ?>
                <div class="col-lg-4 col-md-6 reveal-up <?= $bStagger ?>">
                    <div class="news-card-modern">
                        <div class="news-thumb-wrapper">
                            <img src="<?= Html::encode($gambar) ?>" class="news-thumb" alt="<?= Html::encode($judul) ?>" loading="lazy" decoding="async">
                            <span class="news-badge"><?= Html::encode($kategori) ?></span>
                        </div>
                        <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                            <div>
                                <small class="text-muted d-block mb-2">
                                    <i class="far fa-calendar-alt text-success me-1"></i> <?= $tanggal ?>
                                </small>
                                <h5 class="fw-bold text-heading mb-3" style="font-size: 1.15rem; line-height: 1.4;">
                                    <a href="<?= $tenantUrl('/site/berita', ['slug' => $slug]) ?>" class="text-heading text-decoration-none">
                                        <?= Html::encode($judul) ?>
                                    </a>
                                </h5>
                                <p class="text-muted small mb-4" style="line-height: 1.7;">
                                    <?= Html::encode(mb_strimwidth($ringkasan, 0, 115, '...')) ?>
                                </p>
                            </div>
                            <div>
                                <a href="<?= $tenantUrl('/site/berita', ['slug' => $slug]) ?>" class="fw-bold text-success small text-decoration-none">
                                    Baca Selengkapnya <i class="fas fa-chevron-right ms-1 small"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==========================================================================
     8. 🌟 TESTIMONIAL WALI SANTRI & ALUMNI 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--mint-soft);">
    <div class="container py-lg-4">
        <div class="section-header text-center reveal-scale">
            <span class="section-tag"><i class="fas fa-quote-right me-1"></i> <?= Html::encode($testiSubjudul) ?></span>
            <h2 class="section-title"><?= Html::encode($testiJudul) ?></h2>
            <p class="section-desc"><?= Html::encode($testiDeskripsi) ?></p>
        </div>

        <div class="row g-4">
            <?php foreach ($testiItems as $tIdx => $t): 
                $tStagger = 'stagger-' . ($tIdx + 1);
            ?>
                <div class="col-lg-4 col-md-6 reveal-up <?= $tStagger ?>">
                    <div class="testimonial-card-modern h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="text-warning">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                </div>
                                <span class="badge bg-success bg-opacity-10 text-success small py-1 px-2 rounded-pill"><?= Html::encode($t['badge']) ?></span>
                            </div>
                            <p class="text-body fst-italic mb-4" style="font-size: 0.95rem; line-height: 1.7;">
                                "<?= Html::encode($t['teks']) ?>"
                            </p>
                        </div>
                        <div class="d-flex align-items-center gap-3 pt-3 border-top">
                            <img src="<?= Html::encode($t['foto']) ?>" class="testimonial-avatar" alt="<?= Html::encode($t['nama']) ?>" loading="lazy" decoding="async">
                            <div>
                                <h6 class="fw-bold text-heading m-0" style="font-size: 0.95rem;"><?= Html::encode($t['nama']) ?></h6>
                                <small class="text-muted" style="font-size: 0.775rem;"><?= Html::encode($t['role']) ?></small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==========================================================================
     9. 🌟 FAQ (PERTANYAAN SEPUTAR PPDB & PESANTREN) 🌟
     ========================================================================== -->
<section class="py-5 bg-white">
    <div class="container py-lg-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="section-header text-center mb-4 reveal-scale">
                    <span class="section-tag"><i class="fas fa-question-circle me-1"></i> <?= Html::encode($faqSubjudul) ?></span>
                    <h2 class="section-title"><?= Html::encode($faqJudul) ?></h2>
                    <p class="section-desc"><?= Html::encode($faqDeskripsi) ?></p>
                </div>

                <div class="accordion accordion-modern" id="faqAccordion">
                    <?php foreach ($faqItems as $fIdx => $faq): 
                        $fNum = $fIdx + 1;
                        $isOpen = ($fIdx === 0);
                        $fStagger = 'stagger-' . $fNum;
                    ?>
                        <div class="accordion-item reveal-up <?= $fStagger ?>">
                            <h2 class="accordion-header" id="faqHeading<?= $fNum ?>">
                                <button class="accordion-button <?= $isOpen ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse<?= $fNum ?>" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" aria-controls="faqCollapse<?= $fNum ?>">
                                    <?= Html::encode($faq['tanya']) ?>
                                </button>
                            </h2>
                            <div id="faqCollapse<?= $fNum ?>" class="accordion-collapse collapse <?= $isOpen ? 'show' : '' ?>" aria-labelledby="faqHeading<?= $fNum ?>" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <?= \yii\helpers\HtmlPurifier::process($faq['jawab']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     10. 🌟 LOKASI KAMPUS & PETA GOOGLE MAPS 🌟
     ========================================================================== -->
<section class="py-5 bg-light border-top">
    <div class="container py-lg-4">
        <div class="section-header text-center mb-5 reveal-scale">
            <span class="section-tag"><i class="fas fa-map-marked-alt me-1"></i> <?= Html::encode($lokasiSubjudul) ?></span>
            <h2 class="section-title"><?= Html::encode($lokasiJudul) ?></h2>
            <p class="section-desc"><?= Html::encode($lokasiDesc) ?></p>
        </div>

        <div class="row g-4 align-items-stretch">
            <!-- Kolom Detail Kontak & Alamat -->
            <div class="col-lg-5 reveal-left">
                <div class="card border-0 rounded-4 shadow-sm bg-white p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                            <div class="rounded-circle bg-forest text-white d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; min-width: 50px;">
                                <i class="fas fa-mosque fa-lg"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark m-0"><?= Html::encode($kontakKampusNama) ?></h5>
                                <small class="text-muted"><?= Html::encode($kontakSubnama) ?></small>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-3 mb-4">
                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-light text-forest d-flex align-items-center justify-content-center border" style="width: 38px; height: 38px; min-width: 38px;">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div>
                                    <strong class="text-dark small d-block">Alamat Lengkap:</strong>
                                    <span class="text-muted small" style="line-height: 1.6;"><?= Html::encode($kontakAlamat) ?></span>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-light text-success d-flex align-items-center justify-content-center border" style="width: 38px; height: 38px; min-width: 38px;">
                                    <i class="fab fa-whatsapp"></i>
                                </div>
                                <div>
                                    <strong class="text-dark small d-block">WhatsApp / Hotline:</strong>
                                    <a href="https://wa.me/<?= Html::encode($cleanKontakWa) ?>" target="_blank" rel="noopener noreferrer" class="text-success small fw-semibold text-decoration-none">
                                        <?= Html::encode($kontakWhatsapp) ?> (Chat Langsung)
                                    </a>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-light text-warning d-flex align-items-center justify-content-center border" style="width: 38px; height: 38px; min-width: 38px;">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div>
                                    <strong class="text-dark small d-block">Email Resmi:</strong>
                                    <a href="mailto:<?= Html::encode($kontakEmail) ?>" class="text-muted small text-decoration-none">
                                        <?= Html::encode($kontakEmail) ?>
                                    </a>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-light text-primary d-flex align-items-center justify-content-center border" style="width: 38px; height: 38px; min-width: 38px;">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div>
                                    <strong class="text-dark small d-block">Jam Pelayanan Kantor:</strong>
                                    <span class="text-muted small"><?= Html::encode($kontakJam) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-top d-flex flex-wrap gap-2">
                        <a href="<?= Html::encode($kontakMapsLink) ?>" 
                           target="_blank" rel="noopener noreferrer" 
                           class="btn btn-forest rounded-pill px-4 py-2 small fw-bold shadow-sm">
                            <i class="fas fa-directions me-1 text-gold"></i> Petunjuk Arah Google Maps
                        </a>
                        <a href="<?= $tenantUrl('/site/contact') ?>" class="btn btn-outline-secondary rounded-pill px-3 py-2 small fw-bold">
                            <i class="fas fa-headset me-1"></i> Kontak Lengkap
                        </a>
                    </div>
                </div>
            </div>

            <!-- Kolom Embed Google Maps -->
            <div class="col-lg-7 reveal-right">
                <div class="card border-0 rounded-4 overflow-hidden shadow-sm bg-white h-100 responsive-map-wrap" style="min-height: 380px;">
                    <iframe 
                        src="<?= Html::encode($mapsEmbedIndex) ?>" 
                        title="Peta Lokasi <?= Html::encode($kontakKampusNama) ?>"
                        width="100%" 
                        height="100%" 
                        style="border:0; min-height: 380px;" 
                        allowfullscreen="" 
                        loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     11. 🌟 CALL TO ACTION (CTA) PPDB ELEGAN 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--bg-body);">
    <div class="container py-lg-4">
        <div class="cta-ppdb-card text-center text-lg-start reveal-scale">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge-gold-modern mb-3" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4);">
                        <i class="fas fa-bell me-1" aria-hidden="true"></i> <?= Html::encode($ctaBadge) ?>
                    </span>
                    <h2 class="display-6 fw-extrabold text-white mb-3">
                        <?= Html::encode($ctaJudul) ?>
                    </h2>
                    <p class="text-white-50 lead mb-0" style="font-size: 1.05rem; line-height: 1.7; max-width: 90%;">
                        <?= Html::encode($ctaDeskripsi) ?>
                    </p>
                </div>
                <div class="col-lg-4 text-center text-lg-end">
                    <div class="d-flex flex-column gap-2 justify-content-center align-items-center align-items-lg-end">
                        <a href="<?= $tenantUrl('/site/ppdb') ?>" class="btn btn-gold-custom w-100" style="max-width: 280px;">
                            <i class="fas fa-edit me-1"></i> Formulir Pendaftaran PPDB
                        </a>
                        <a href="https://wa.me/<?= Html::encode($ctaWaNomorClean) ?>?text=<?= rawurlencode($ctaWaTeks) ?>" 
                           target="_blank" rel="noopener noreferrer" 
                           class="btn btn-glass-hero w-100" 
                           style="max-width: 280px;">
                            <i class="fab fa-whatsapp me-1 text-success"></i> Konsultasi via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>