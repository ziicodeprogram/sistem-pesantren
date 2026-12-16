<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Pendidikan Pesantren & Diniyah - Darul Hikmah Kyai Abdan';

$acfData = $acfData ?? [];
$getVal = function($key, $default = '') use ($acfData) {
    if (!empty($acfData[$key])) {
        $val = $acfData[$key];
        if (is_string($val)) {
            $val = trim($val);
            if ($val !== '') return $val;
        } elseif (!empty($val)) {
            return $val;
        }
    }
    return $default;
};

$getImg = function($key, $default = '') use ($acfData) {
    if (!empty($acfData[$key])) {
        $val = $acfData[$key];
        if (is_array($val) && !empty($val['url'])) {
            return $val['url'];
        }
        if (is_string($val) && trim($val) !== '') {
            return trim($val);
        }
    }
    return $default;
};
?>

<!-- 🌟 SUBPAGE HERO: PESANTREN & DINIYAH (ELEGAN & MODERN) 🌟 -->
<section class="subpage-hero pattern-islamic-dark">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 m-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::home() ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item text-white-50 active" aria-current="page">Kepesantrenan</li>
                <li class="breadcrumb-item text-warning fw-semibold active" aria-current="page">Pendidikan Diniyah</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge-gold-modern mb-3 reveal-up stagger-1">
                    <i class="fas fa-mosque me-1"></i> <?= Html::encode($getVal('pesantren_hero_badge', 'Lembaga Diniyah & Kepengasuhan 24 Jam')) ?>
                </span>
                <h1 class="display-5 fw-extrabold text-white mb-3 reveal-up stagger-2" style="line-height: 1.2;">
                    <?= \yii\helpers\HtmlPurifier::process($getVal('pesantren_hero_judul', 'Merawat Tradisi Salaf, Menempa Generasi <span class="text-gradient-gold">Rabbani</span>'), ['HTML.Allowed' => 'span[class],br,strong,em,b,i']) ?>
                </h1>
                <p class="text-white-50 lead mb-4 pe-lg-5 reveal-up stagger-3" style="font-size: 1.1rem; line-height: 1.8;">
                    <?= Html::encode($getVal('pesantren_hero_desc', 'Pondok Pesantren Darul Hikmah Kyai Abdan menyatukan kemurnian sanad keilmuan Ahlussunnah wal Jama\'ah, bimbingan tahfidzul qur\'an mutqin, serta tarbiyah karakter dalam ekosistem asrama yang penuh keberkahan.')) ?>
                </p>

                <!-- Sub-nav Quick Jump Pills -->
                <div class="d-flex flex-wrap gap-2 reveal-up stagger-4">
                    <a href="#metode" class="btn btn-glass-hero btn-jump-pill btn-sm py-2 px-3">
                        <i class="fas fa-chalkboard-teacher me-1 text-warning"></i> Metode Salaf
                    </a>
                    <a href="#kitab" class="btn btn-glass-hero btn-jump-pill btn-sm py-2 px-3">
                        <i class="fas fa-book-open me-1 text-warning"></i> Kajian Kitab Kuning
                    </a>
                    <a href="#tahfidz" class="btn btn-glass-hero btn-jump-pill btn-sm py-2 px-3">
                        <i class="fas fa-quran me-1 text-warning"></i> Tahfidzul Qur'an
                    </a>
                    <a href="#jadwal" class="btn btn-glass-hero btn-jump-pill btn-sm py-2 px-3">
                        <i class="fas fa-clock me-1 text-warning"></i> 24 Jam Santri
                    </a>
                    <a href="#asrama" class="btn btn-glass-hero btn-jump-pill btn-sm py-2 px-3">
                        <i class="fas fa-campground me-1 text-warning"></i> Kehidupan Asrama
                    </a>
                </div>
            </div>

            <div class="col-lg-4 text-center text-lg-end d-none d-lg-block">
                <div class="hero-glass-card floating-hero-box p-4 rounded-4 shadow-xl border border-white border-opacity-20 d-inline-block text-start reveal-scale stagger-5" 
                     style="background: rgba(255,255,255,0.1); backdrop-filter: blur(16px); max-width: 320px;">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                            <i class="fas fa-award fa-lg"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-white"><?= Html::encode($getVal('pesantren_sanad_badge', 'Sanad Keilmuan')) ?></div>
                            <small class="text-warning fw-semibold"><?= Html::encode($getVal('pesantren_sanad_judul', 'Bersambung ke Ulama Salaf')) ?></small>
                        </div>
                    </div>
                    <p class="text-white-50 small m-0" style="line-height: 1.6;">
                        <?= Html::encode($getVal('pesantren_sanad_desc', 'Kajian kitab kuning menggunakan metode makna gandul tradisional pegon yang menjaga orisinalitas pemahaman para muallif kitab.')) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     1. 🌟 3 METODE PEMBELAJARAN PESANTREN KLASIK 🌟
     ========================================================================== -->
<section id="metode" class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center reveal-up">
            <span class="section-tag"><i class="fas fa-landmark me-1"></i> <?= Html::encode($getVal('metode_tag', 'Tradisi Turats')) ?></span>
            <h2 class="section-title"><?= Html::encode($getVal('metode_judul', 'Metode Pembelajaran Kitab Salaf')) ?></h2>
            <p class="section-desc"><?= Html::encode($getVal('metode_desc', 'Kombinasi metode sorogan, bandongan, dan musyawarah bahtsul masail untuk menjamin pemahaman teks kitab secara mendalam dan presisi.')) ?></p>
        </div>

        <div class="row g-4">
            <!-- Metode 1: Sorogan -->
            <div class="col-lg-4 reveal-left stagger-1">
                <div class="card-bento h-100 p-4 p-lg-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                <i class="fas fa-user-graduate fa-2x"></i>
                            </div>
                            <span class="badge-pill-modern" style="font-size: 0.75rem;">One-on-One</span>
                        </div>
                        <h4 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('metode_1_judul', 'Metode Sorogan')) ?></h4>
                        <p class="text-muted small mb-4" style="line-height: 1.7;">
                            <?= Html::encode($getVal('metode_1_desc', 'Santri membaca teks kitab kuning kata per kata langsung di hadapan Kiai atau Ustadz pengampu. Metode ini menguji penguasaan nahwu, shorof, serta pemaknaan secara individual dan teliti.')) ?>
                        </p>
                    </div>
                    <div class="p-3 rounded-3 bg-light border-start border-4 border-success">
                        <small class="fw-semibold text-dark d-block">Fokus Capaian:</small>
                        <small class="text-muted"><?= Html::encode($getVal('metode_1_capaian', 'Akurasi harakat, tarkib i\'rab, dan fashahah teks Arab gundul.')) ?></small>
                    </div>
                </div>
            </div>

            <!-- Metode 2: Bandongan / Wetonan -->
            <div class="col-lg-4 reveal-up stagger-2">
                <div class="card-bento h-100 p-4 p-lg-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                            <span class="badge-gold-modern" style="font-size: 0.75rem;">Halaqah Massal</span>
                        </div>
                        <h4 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('metode_2_judul', 'Metode Bandongan (Weton)')) ?></h4>
                        <p class="text-muted small mb-4" style="line-height: 1.7;">
                            <?= Html::encode($getVal('metode_2_desc', 'Kiai membacakan, menerjemahkan, dan menerangkan isi kitab dalam halaqah besar. Santri menyimak dengan seksama dan mencatat makna gandul (makna pegon) di sela-sela baris kitab masing-masing.')) ?>
                        </p>
                    </div>
                    <div class="p-3 rounded-3 bg-light border-start border-4 border-warning">
                        <small class="fw-semibold text-dark d-block">Fokus Capaian:</small>
                        <small class="text-muted"><?= Html::encode($getVal('metode_2_capaian', 'Khatam kitab muktabarah dan wawasan fiqih lintas madzhab.')) ?></small>
                    </div>
                </div>
            </div>

            <!-- Metode 3: Bahtsul Masail -->
            <div class="col-lg-4 reveal-right stagger-3">
                <div class="card-bento h-100 p-4 p-lg-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                <i class="fas fa-balance-scale fa-2x"></i>
                            </div>
                            <span class="badge-pill-modern" style="font-size: 0.75rem;">Dialektika Fiqih</span>
                        </div>
                        <h4 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('metode_3_judul', 'Musyawarah & Bahtsul Masail')) ?></h4>
                        <p class="text-muted small mb-4" style="line-height: 1.7;">
                            <?= Html::encode($getVal('metode_3_desc', 'Forum diskusi ilmiah antarsantri untuk membedah permasalahan ibadah dan muamalah kontemporer dengan merujuk maraji\' kitab-kitab muktabarah para fuqaha madzhab Syafi\'i.')) ?>
                        </p>
                    </div>
                    <div class="p-3 rounded-3 bg-light border-start border-4 border-info">
                        <small class="fw-semibold text-dark d-block">Fokus Capaian:</small>
                        <small class="text-muted"><?= Html::encode($getVal('metode_3_capaian', 'Daya nalar kritis, keterbukaan argumen, dan ketepatan ibarat turats.')) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. 🌟 KAJIAN KITAB KUNING MULTI-DISIPLIN (BENTO GRID) 🌟
     ========================================================================== -->
<section id="kitab" class="py-5" style="background-color: var(--mint-soft);">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center reveal-up">
            <span class="section-tag"><i class="fas fa-book me-1"></i> <?= Html::encode($getVal('pesantren_kitab_tag', 'Kurikulum Diniyah Berjenjang')) ?></span>
            <h2 class="section-title"><?= Html::encode($getVal('pesantren_kitab_judul', 'Kitab-Kitab Turats yang Dipelajari')) ?></h2>
            <p class="section-desc"><?= Html::encode($getVal('pesantren_kitab_desc', 'Disusun bertahap dari tingkat Ibtidaiyah (Dasar), Wustho (Menengah), hingga Ulya (Tinggi) berpedoman pada kurikulum madrasah salafiyah.')) ?></p>
        </div>

        <div class="row g-4">
            <!-- Kitab 1: Al-Qur'an & Tajwid -->
            <div class="col-lg-4 col-md-6 reveal-up stagger-1">
                <div class="card-bento h-100 p-4 border-start border-4 border-success">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="unit-icon-box m-0" style="width: 50px; height: 50px; font-size: 1.3rem;">
                            <i class="fas fa-quran"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-heading m-0"><?= Html::encode($getVal('kitab_1_judul', 'Al-Qur\'an & Tajwid')) ?></h5>
                            <small class="text-success fw-semibold"><?= Html::encode($getVal('kitab_1_sub', 'Disiplin Fashohah')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        <?= Html::encode($getVal('kitab_1_desc', 'Pembinaan tahsinul qira\'ah talaqqi, makhorijul huruf, dan pemahaman kaidah tajwid bersanad.')) ?>
                    </p>
                    <div class="border-top pt-3">
                        <?php foreach (explode(',', $getVal('kitab_1_buku', 'Tuhfatul Athfal, Al-Jazariyyah, Gharib Al-Qur\'an')) as $buku): ?>
                            <?php if (trim($buku) !== ''): ?>
                                <span class="badge bg-light text-dark border me-1 mb-1"><?= Html::encode(trim($buku)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Kitab 2: Fiqih Syafi'iyyah -->
            <div class="col-lg-4 col-md-6 reveal-up stagger-2">
                <div class="card-bento h-100 p-4 border-start border-4 border-warning">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="unit-icon-box m-0 bg-warning bg-opacity-10 text-warning" style="width: 50px; height: 50px; font-size: 1.3rem;">
                            <i class="fas fa-praying-hands"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-heading m-0"><?= Html::encode($getVal('kitab_2_judul', 'Fiqih & Ushul Fiqih')) ?></h5>
                            <small class="text-warning fw-semibold"><?= Html::encode($getVal('kitab_2_sub', 'Pedoman Amaliyah')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        <?= Html::encode($getVal('kitab_2_desc', 'Pengkajian hukum ibadah, muamalah, munakahat, dan faraidh madzhab Syafi\'iyyah dari dasar hingga kajian perbandingan.')) ?>
                    </p>
                    <div class="border-top pt-3">
                        <?php foreach (explode(',', $getVal('kitab_2_buku', 'Safinatun Naja, Fathul Qorib, Fathul Mu\'in')) as $buku): ?>
                            <?php if (trim($buku) !== ''): ?>
                                <span class="badge bg-light text-dark border me-1 mb-1"><?= Html::encode(trim($buku)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Kitab 3: Aqidah & Akhlak -->
            <div class="col-lg-4 col-md-6 reveal-up stagger-3">
                <div class="card-bento h-100 p-4 border-start border-4 border-info">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="unit-icon-box m-0 bg-info bg-opacity-10 text-info" style="width: 50px; height: 50px; font-size: 1.3rem;">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-heading m-0"><?= Html::encode($getVal('kitab_3_judul', 'Aqidah & Akhlak')) ?></h5>
                            <small class="text-info fw-semibold"><?= Html::encode($getVal('kitab_3_sub', 'Ahlussunnah wal Jama\'ah')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        <?= Html::encode($getVal('kitab_3_desc', 'Penanaman aqidah Asy\'ariyah dan Maturidiyah serta tazkiyatun nafs berdasarkan tuntunan tasawuf Imam Al-Ghazali.')) ?>
                    </p>
                    <div class="border-top pt-3">
                        <?php foreach (explode(',', $getVal('kitab_3_buku', '\'Aqidatul Awam, Taisirul Khalaq, Bidayatul Hidayah')) as $buku): ?>
                            <?php if (trim($buku) !== ''): ?>
                                <span class="badge bg-light text-dark border me-1 mb-1"><?= Html::encode(trim($buku)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Kitab 4: Nahwu & Shorof -->
            <div class="col-lg-4 col-md-6 reveal-up stagger-1">
                <div class="card-bento h-100 p-4 border-start border-4 border-primary">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="unit-icon-box m-0 bg-primary bg-opacity-10 text-primary" style="width: 50px; height: 50px; font-size: 1.3rem;">
                            <i class="fas fa-spell-check"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-heading m-0"><?= Html::encode($getVal('kitab_4_judul', 'Nahwu & Shorof')) ?></h5>
                            <small class="text-primary fw-semibold"><?= Html::encode($getVal('kitab_4_sub', 'Kunci Membaca Kitab')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        <?= Html::encode($getVal('kitab_4_desc', 'Penguasaan tata bahasa dan morfologi Arab secara sistematis dengan hafalan nadzom dan praktik i\'rab harian.')) ?>
                    </p>
                    <div class="border-top pt-3">
                        <?php foreach (explode(',', $getVal('kitab_4_buku', 'Al-Jurumiyah, Al-Amtsilah At-Tashrifiyah, Alfiyah Ibnu Malik')) as $buku): ?>
                            <?php if (trim($buku) !== ''): ?>
                                <span class="badge bg-light text-dark border me-1 mb-1"><?= Html::encode(trim($buku)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Kitab 5: Hadits & Mushtholah -->
            <div class="col-lg-4 col-md-6 reveal-up stagger-2">
                <div class="card-bento h-100 p-4 border-start border-4 border-success">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="unit-icon-box m-0 style="width: 50px; height: 50px; font-size: 1.3rem;">
                            <i class="fas fa-scroll"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-heading m-0"><?= Html::encode($getVal('kitab_5_judul', 'Hadits & Mushtholah')) ?></h5>
                            <small class="text-success fw-semibold"><?= Html::encode($getVal('kitab_5_sub', 'Sabda Nabawi')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        <?= Html::encode($getVal('kitab_5_desc', 'Kajian matan hadits hukum dan etika serta pengenalan kaidah keshahihan sanad para perawi hadits.')) ?>
                    </p>
                    <div class="border-top pt-3">
                        <?php foreach (explode(',', $getVal('kitab_5_buku', 'Arba\'in Nawawiyah, Bulughul Maram, Shahih Al-Bukhari')) as $buku): ?>
                            <?php if (trim($buku) !== ''): ?>
                                <span class="badge bg-light text-dark border me-1 mb-1"><?= Html::encode(trim($buku)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Kitab 6: Tarikh & Dakwah -->
            <div class="col-lg-4 col-md-6 reveal-up stagger-3">
                <div class="card-bento h-100 p-4 border-start border-4 border-secondary">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="unit-icon-box m-0 bg-secondary bg-opacity-10 text-secondary" style="width: 50px; height: 50px; font-size: 1.3rem;">
                            <i class="fas fa-landmark"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-heading m-0"><?= Html::encode($getVal('kitab_6_judul', 'Tarikh & Dakwah')) ?></h5>
                            <small class="text-secondary fw-semibold"><?= Html::encode($getVal('kitab_6_sub', 'Sirah Peradaban')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        <?= Html::encode($getVal('kitab_6_desc', 'Meneladani sirah Rasulullah SAW, sahabat, para ulama nusantara, serta latihan retorika khitobah dakwah santri.')) ?>
                    </p>
                    <div class="border-top pt-3">
                        <?php foreach (explode(',', $getVal('kitab_6_buku', 'Khulashoh Nurul Yaqin, Tarikh Khulafa, Public Speaking')) as $buku): ?>
                            <?php if (trim($buku) !== ''): ?>
                                <span class="badge bg-light text-dark border me-1 mb-1"><?= Html::encode(trim($buku)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     3. 🌟 PROGRAM TAHFIDZUL QUR'AN BERSANAD 🌟
     ========================================================================== -->
<section id="tahfidz" class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 reveal-left">
                <span class="badge-pill-modern mb-2"><i class="fas fa-star me-1"></i> Mahkota Kemuliaan</span>
                <h2 class="section-title mb-4"><?= Html::encode($getVal('tahfidz_judul', 'Lembaga Tahfidzul Qur\'an Terpadu')) ?></h2>
                <p class="text-body lead mb-4" style="font-size: 1.05rem; line-height: 1.8;">
                    <?= Html::encode($getVal('tahfidz_desc', 'Program tahfidz dirancang fleksibel menyesuaikan potensi santri dengan sistem talaqqi bersanad.')) ?>
                </p>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div class="tahfidz-feature-item d-flex align-items-start gap-3 p-3 rounded-3 bg-light border">
                        <i class="fas fa-check-circle text-success fs-5 mt-1"></i>
                        <div>
                            <strong class="text-heading d-block"><?= Html::encode($getVal('tahfidz_1_judul', 'Tahsin & Makharijul Huruf')) ?></strong>
                            <small class="text-muted"><?= Html::encode($getVal('tahfidz_1_desc', 'Matrikulasi perbaikan bacaan sesuai kaidah Jazariyah dan Tuhfatul Athfal sebelum masuk ziyadah hafalan.')) ?></small>
                        </div>
                    </div>
                    <div class="tahfidz-feature-item d-flex align-items-start gap-3 p-3 rounded-3 bg-light border">
                        <i class="fas fa-check-circle text-success fs-5 mt-1"></i>
                        <div>
                            <strong class="text-heading d-block"><?= Html::encode($getVal('tahfidz_2_judul', 'Ziyadah Hafalan Baru')) ?></strong>
                            <small class="text-muted"><?= Html::encode($getVal('tahfidz_2_desc', 'Setoran hafalan baru setiap ba\'da shubuh dan ashar dengan target terukur minimal 1 juz per semester.')) ?></small>
                        </div>
                    </div>
                    <div class="tahfidz-feature-item d-flex align-items-start gap-3 p-3 rounded-3 bg-light border">
                        <i class="fas fa-check-circle text-success fs-5 mt-1"></i>
                        <div>
                            <strong class="text-heading d-block"><?= Html::encode($getVal('tahfidz_3_judul', 'Takrir / Muraja\'ah Terjadwal')) ?></strong>
                            <small class="text-muted"><?= Html::encode($getVal('tahfidz_3_desc', 'Mengulang hafalan yang telah disetor agar mutqin dan melekat kuat di luar kepala.')) ?></small>
                        </div>
                    </div>
                    <div class="tahfidz-feature-item d-flex align-items-start gap-3 p-3 rounded-3 bg-light border">
                        <i class="fas fa-check-circle text-success fs-5 mt-1"></i>
                        <div>
                            <strong class="text-heading d-block"><?= Html::encode($getVal('tahfidz_4_judul', 'Tasmi\' Akbar & Sanad Muttashil')) ?></strong>
                            <small class="text-muted"><?= Html::encode($getVal('tahfidz_4_desc', 'Ujian tasmi\' sekali duduk bagi santri tingkat akhir untuk pengambilan sanad qira\'ah Hafs \'an Ashim.')) ?></small>
                        </div>
                    </div>
                </div>

                <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom">
                    <i class="fas fa-user-plus me-1"></i> Daftar Jalur Beasiswa Tahfidz
                </a>
            </div>

            <div class="col-lg-6 reveal-right">
                <div class="position-relative">
                    <div class="img-hover-container rounded-4 shadow-xl border border-white" style="border-radius: 28px;">
                        <img src="https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&q=80&w=800" 
                             alt="Tahfidz Al-Qur'an Darul Hikmah" 
                             class="img-fluid img-hover-zoom w-100 responsive-editorial-img" 
                             loading="lazy" decoding="async"
                             style="min-height: 420px; object-fit: cover; border-radius: 28px;">
                    </div>
                    <div class="position-absolute bg-white rounded-4 p-3 shadow-lg border floating-sanad-badge floating-corner-badge-left" 
                         style="bottom: -20px; left: -20px; border-radius: 20px; border-color: rgba(8, 116, 67, 0.2) !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 46px; height: 46px;">
                                <i class="fas fa-certificate fa-lg" aria-hidden="true"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-heading">Sanad Al-Qur'an</div>
                                <small class="text-muted">Talaqqi Musyafahah</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     4. 🌟 JADWAL 24 JAM DINAMIKA SANTRI (TIMELINE INTERAKTIF) 🌟
     ========================================================================== -->
<section id="jadwal" class="py-5 pattern-islamic-dark" style="background-color: var(--emerald-950); color: #ffffff;">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center reveal-up">
            <span class="badge-gold-modern mb-2"><i class="fas fa-hourglass-half me-1"></i> Disiplin & Barakah</span>
            <h2 class="display-6 fw-extrabold text-white">24 Jam Ritme Kehidupan Santri</h2>
            <p class="text-white-50" style="max-width: 650px; margin: 10px auto 0 auto;">Pola pembiasaan harian yang menyeimbangkan antara ibadah fardhu & sunnah, kegiatan sekolah formal, kajian kitab, olahraga, dan istirahat.</p>
        </div>

        <div class="row g-4 mt-2">
            <!-- Timeline Item 1 -->
            <div class="col-md-6 col-lg-3 reveal-up stagger-1">
                <div class="schedule-card p-4 rounded-4 h-100 border border-white border-opacity-10 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill"><?= Html::encode($getVal('ritme_1_waktu', '03.30 - 05.00')) ?></span>
                            <i class="fas fa-moon text-warning fa-lg"></i>
                        </div>
                        <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('ritme_1_judul', 'Qiyamul Lail & Subuh')) ?></h5>
                        <p class="text-white-50 small m-0" style="line-height: 1.6;">
                            <?= Html::encode($getVal('ritme_1_desc', 'Bangun malam, Shalat Tahajud, istighfar, Shalat Subuh berjama\'ah dilanjutkan wirid Ratib al-Attas.')) ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Timeline Item 2 -->
            <div class="col-md-6 col-lg-3 reveal-up stagger-2">
                <div class="schedule-card p-4 rounded-4 h-100 border border-white border-opacity-10 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill"><?= Html::encode($getVal('ritme_2_waktu', '05.00 - 06.30')) ?></span>
                            <i class="fas fa-book-open text-success fa-lg"></i>
                        </div>
                        <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('ritme_2_judul', 'Halaqah Diniyah Pagi')) ?></h5>
                        <p class="text-white-50 small m-0" style="line-height: 1.6;">
                            <?= Html::encode($getVal('ritme_2_desc', 'Setoran tahfidz Al-Qur\'an, sorogan kitab kuning pagi, dilanjutkan sarapan bersama dan piket asrama.')) ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Timeline Item 3 -->
            <div class="col-md-6 col-lg-3 reveal-up stagger-3">
                <div class="schedule-card p-4 rounded-4 h-100 border border-white border-opacity-10 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-info text-dark fw-bold px-3 py-1 rounded-pill"><?= Html::encode($getVal('ritme_3_waktu', '07.00 - 13.30')) ?></span>
                            <i class="fas fa-school text-info fa-lg"></i>
                        </div>
                        <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('ritme_3_judul', 'Pendidikan Formal')) ?></h5>
                        <p class="text-white-50 small m-0" style="line-height: 1.6;">
                            <?= Html::encode($getVal('ritme_3_desc', 'Kegiatan belajar mengajar kurikulum nasional di gedung sekolah (MI, MTs, MA, atau perkuliahan S1/S2).')) ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Timeline Item 4 -->
            <div class="col-md-6 col-lg-3 reveal-up stagger-4">
                <div class="schedule-card p-4 rounded-4 h-100 border border-white border-opacity-10 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill"><?= Html::encode($getVal('ritme_4_waktu', '15.30 - 17.00')) ?></span>
                            <i class="fas fa-sun text-warning fa-lg"></i>
                        </div>
                        <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('ritme_4_judul', 'Diniyah Sore & Olahraga')) ?></h5>
                        <p class="text-white-50 small m-0" style="line-height: 1.6;">
                            <?= Html::encode($getVal('ritme_4_desc', 'Kajian kitab fiqih sore, latihan olahraga santri, pencak silat pagar nusa, dan ekstrakurikuler.')) ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Timeline Item 5 -->
            <div class="col-md-6 col-lg-4 reveal-up stagger-1">
                <div class="schedule-card p-4 rounded-4 h-100 border border-white border-opacity-10">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill"><?= Html::encode($getVal('ritme_5_waktu', '18.00 - 19.30')) ?></span>
                        <i class="fas fa-kaaba text-warning fa-lg"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('ritme_5_judul', 'Maghrib, Ratib & Wetonan Kiai')) ?></h5>
                    <p class="text-white-50 small m-0" style="line-height: 1.6;">
                        <?= Html::encode($getVal('ritme_5_desc', 'Shalat Maghrib berjamaah, pembacaan Ratibul Haddad, dan pengajian kitab besar yang diampu langsung oleh Pengasuh Pesantren.')) ?>
                    </p>
                </div>
            </div>

            <!-- Timeline Item 6 -->
            <div class="col-md-6 col-lg-4 reveal-up stagger-2">
                <div class="schedule-card p-4 rounded-4 h-100 border border-white border-opacity-10">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-info text-dark fw-bold px-3 py-1 rounded-pill"><?= Html::encode($getVal('ritme_6_waktu', '20.00 - 21.30')) ?></span>
                        <i class="fas fa-comments text-info fa-lg"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('ritme_6_judul', 'Belajar Mandiri & Bahasa')) ?></h5>
                    <p class="text-white-50 small m-0" style="line-height: 1.6;">
                        <?= Html::encode($getVal('ritme_6_desc', 'Muthola\'ah pelajaran sekolah esok hari, hafalan kosakata (mufradat/vocabulary), dan persiapan musyawarah.')) ?>
                    </p>
                </div>
            </div>

            <!-- Timeline Item 7 -->
            <div class="col-md-12 col-lg-4 reveal-up stagger-3">
                <div class="schedule-card p-4 rounded-4 h-100 border border-white border-opacity-10">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-secondary text-white fw-bold px-3 py-1 rounded-pill"><?= Html::encode($getVal('ritme_7_waktu', '22.00 WIB')) ?></span>
                        <i class="fas fa-bed text-white fa-lg"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('ritme_7_judul', 'Istirahat & Jam Malam')) ?></h5>
                    <p class="text-white-50 small m-0" style="line-height: 1.6;">
                        <?= Html::encode($getVal('ritme_7_desc', 'Semua santri memasuki kamar masing-masing untuk istirahat malam demi menjaga kebugaran tubuh menghadapi qiyamul lail.')) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     5. 🌟 FASILITAS ASRAMA & KEHIDUPAN PONDOK 🌟
     ========================================================================== -->
<section id="asrama" class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center reveal-up">
            <span class="section-tag"><i class="fas fa-home me-1"></i> <?= Html::encode($getVal('pesantren_asrama_tag', 'Asrama & Fasilitas')) ?></span>
            <h2 class="section-title"><?= Html::encode($getVal('pesantren_asrama_judul', 'Kenyamanan & Keamanan Lingkungan Santri')) ?></h2>
            <p class="section-desc"><?= Html::encode($getVal('pesantren_asrama_desc', 'Fasilitas penunjang asrama yang bersih, representatif, dan aman dengan penjagaan ustadz/ustadzah pendamping 24 jam.')) ?></p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3 reveal-up stagger-1">
                <div class="card-bento h-100 p-4 text-center">
                    <div class="unit-icon-box mx-auto mb-3" style="width: 60px; height: 60px;">
                        <i class="fas fa-building"></i>
                    </div>
                    <h6 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('asrama_1_judul', 'Asrama Putra & Putri Terpisah')) ?></h6>
                    <small class="text-muted"><?= Html::encode($getVal('asrama_1_desc', 'Kompleks asrama terpisah dengan pengawasan ketat, kamar berventilasi baik, dan ranjang representatif.')) ?></small>
                </div>
            </div>

            <div class="col-md-6 col-lg-3 reveal-up stagger-2">
                <div class="card-bento h-100 p-4 text-center">
                    <div class="unit-icon-box mx-auto mb-3" style="width: 60px; height: 60px;">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <h6 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('asrama_2_judul', 'Dapur Santri Higienis')) ?></h6>
                    <small class="text-muted"><?= Html::encode($getVal('asrama_2_desc', 'Penyediaan menu makan 3 kali sehari yang terjaga kebersihan, gizi seimbang, dan kehalalan bahan makanan.')) ?></small>
                </div>
            </div>

            <div class="col-md-6 col-lg-3 reveal-up stagger-3">
                <div class="card-bento h-100 p-4 text-center">
                    <div class="unit-icon-box mx-auto mb-3" style="width: 60px; height: 60px;">
                        <i class="fas fa-clinic-medical"></i>
                    </div>
                    <h6 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('asrama_3_judul', 'Poskestren Terpadu')) ?></h6>
                    <small class="text-muted"><?= Html::encode($getVal('asrama_3_desc', 'Pos Kesehatan Pesantren yang siap melayani santri sakit dengan tenaga medis dan obat-obatan esensial.')) ?></small>
                </div>
            </div>

            <div class="col-md-6 col-lg-3 reveal-up stagger-4">
                <div class="card-bento h-100 p-4 text-center">
                    <div class="unit-icon-box mx-auto mb-3" style="width: 60px; height: 60px;">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h6 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('asrama_4_judul', 'Keamanan & CCTV 24 Jam')) ?></h6>
                    <small class="text-muted"><?= Html::encode($getVal('asrama_4_desc', 'Sistem keamanan gerbang tertutup, pengawasan CCTV terpadu, dan aturan izin keluar yang sangat ketat.')) ?></small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     6. 🌟 CTA DAFTAR SANTRI BARU 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--bg-body);">
    <div class="container-xl py-lg-3">
        <div class="cta-ppdb-card text-center text-lg-start reveal-scale">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge-gold-modern mb-3" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4);">
                        <i class="fas fa-door-open me-1"></i> Penerimaan Santri Mukim Baru
                    </span>
                    <h2 class="display-6 fw-extrabold text-white mb-2">
                        Siap Memondokkan Putra-Putri Anda di Darul Hikmah?
                    </h2>
                    <p class="text-white-50 lead mb-0" style="font-size: 1.05rem;">
                        Konsultasikan kebutuhan pendidikan dan peminatan asrama santri bersama tim pengasuhan kami sekarang juga.
                    </p>
                </div>
                <div class="col-lg-4 text-center text-lg-end">
                    <div class="d-flex flex-column gap-2 justify-content-center align-items-lg-end">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-gold-custom w-100" style="max-width: 280px;">
                            <i class="fas fa-user-plus me-1"></i> Daftar Santri Baru
                        </a>
                        <a href="https://wa.me/6285727221118?text=Assalamu'alaikum%20Admin,%20saya%20ingin%20konsultasi%20pendidikan%20pesantren%20Darul%20Hikmah" 
                           target="_blank" 
                           class="btn btn-glass-hero w-100" 
                           style="max-width: 280px;">
                            <i class="fab fa-whatsapp me-1 text-success"></i> Tanya Pengurus Pondok
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>