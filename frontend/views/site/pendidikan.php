<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Ekosistem Pendidikan Formal - Darul Hikmah Kyai Abdan';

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

<!-- 🌟 SUBPAGE HERO: PENDIDIKAN FORMAL (MODERN & ELEGAN) 🌟 -->
<section class="subpage-hero pattern-islamic-dark">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 m-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::home() ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item text-white-50 active" aria-current="page">Pendidikan</li>
                <li class="breadcrumb-item text-warning fw-semibold active" aria-current="page">Layanan Pendidikan Formal</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge-gold-modern mb-3">
                    <i class="fas fa-graduation-cap me-1"></i> <?= Html::encode($getVal('pendidikan_hero_badge', 'Integrasi Keilmuan Holistik')) ?>
                </span>
                <h1 class="display-5 fw-extrabold text-white mb-3" style="line-height: 1.2;">
                    <?= \yii\helpers\HtmlPurifier::process($getVal('pendidikan_hero_judul', 'Sinergi Kurikulum Nasional & <span class="text-gradient-gold">Adab Pesantren</span>'), ['HTML.Allowed' => 'span[class],br,strong,em,b,i']) ?>
                </h1>
                <p class="text-white-50 lead mb-4 pe-lg-5" style="font-size: 1.1rem; line-height: 1.8;">
                    <?= Html::encode($getVal('pendidikan_hero_desc', 'Menyelenggarakan pendidikan formal berjenjang dari usia dini hingga perguruan tinggi dengan mengawinkan kurikulum Kemendikbud-Kemenag serta ketajaman sains modern.')) ?>
                </p>

                <!-- Quick Filter Jenjang -->
                <div class="d-flex flex-wrap gap-2">
                    <a href="#paud" class="btn btn-glass-hero btn-sm py-2 px-3">PAUD Qu ABC</a>
                    <a href="#mi" class="btn btn-glass-hero btn-sm py-2 px-3">MI Al-Qur'an</a>
                    <a href="#mts" class="btn btn-glass-hero btn-sm py-2 px-3">MTs YASPI</a>
                    <a href="#ma" class="btn btn-glass-hero btn-sm py-2 px-3">MA Progresif</a>
                    <a href="#kampus" class="btn btn-glass-hero btn-sm py-2 px-3">Perguruan Tinggi S1 & S2</a>
                </div>
            </div>

            <div class="col-lg-4 d-none d-lg-block text-end">
                <div class="p-4 rounded-4 shadow-xl border border-white border-opacity-20 d-inline-block text-start" 
                     style="background: rgba(255,255,255,0.1); backdrop-filter: blur(16px); max-width: 320px;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fas fa-check-double fa-lg"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-white">Akreditasi Unggul</div>
                            <small class="text-white-50">Standar Nasional</small>
                        </div>
                    </div>
                    <small class="text-white-50 d-block" style="line-height: 1.6;">
                        Seluruh satuan pendidikan telah terakreditasi oleh BAN-S/M dan Kemenag dengan fasilitas pembelajaran modern.
                    </small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     1. 🌟 TIGA PILAR INTEGRASI KURIKULUM (FILOSOFI) 🌟
     ========================================================================== -->
<section class="py-5 bg-light border-bottom">
    <div class="container-xl py-lg-3">
        <div class="section-header text-center mb-5">
            <span class="section-tag"><i class="fas fa-book-reader me-1"></i> <?= Html::encode($getVal('filosofi_tag', 'Desain Pembelajaran')) ?></span>
            <h2 class="section-title"><?= Html::encode($getVal('filosofi_judul', 'Tiga Pilar Integrasi Pendidikan Formal')) ?></h2>
            <p class="section-desc"><?= Html::encode($getVal('filosofi_desc', 'Pesantren kami tidak mempertentangkan ilmu agama dan sains modern, melainkan mendudukkan keduanya sebagai manifestasi ayat-ayat kauniyah dan qauliyah Allah SWT.')) ?></p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card-bento h-100 p-4 bg-white border border-start border-4 border-success">
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px;">
                        <i class="fas fa-award fa-lg"></i>
                    </div>
                    <h5 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('kurikulum_1_judul', 'Kurikulum Merdeka Kemenag')) ?></h5>
                    <p class="text-muted small m-0" style="line-height: 1.7;">
                        <?= Html::encode($getVal('kurikulum_1_desc', 'Mengembangkan nalar kritis, kemampuan problem solving, literasi numerasi, dan penguatan karakter Profil Pelajar Rahmatan Lil \'Alamin.')) ?>
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-bento h-100 p-4 bg-white border border-start border-4 border-warning">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px;">
                        <i class="fas fa-laptop-code fa-lg"></i>
                    </div>
                    <h5 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('kurikulum_2_judul', 'Sains & Teknologi Komputasi')) ?></h5>
                    <p class="text-muted small m-0" style="line-height: 1.7;">
                        <?= Html::encode($getVal('kurikulum_2_desc', 'Pembekalan logika algoritma, riset bioteknologi, laboratorium sains terpadu, dan pelatihan multimedia dakwah sejak bangku madrasah.')) ?>
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-bento h-100 p-4 bg-white border border-start border-4 border-info">
                    <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px;">
                        <i class="fas fa-globe-asia fa-lg"></i>
                    </div>
                    <h5 class="fw-bold text-heading mb-2"><?= Html::encode($getVal('kurikulum_3_judul', 'Bilingual Environment')) ?></h5>
                    <p class="text-muted small m-0" style="line-height: 1.7;">
                        <?= Html::encode($getVal('kurikulum_3_desc', 'Pembiasaan percakapan harian Bahasa Arab dan Bahasa Inggris untuk mempersiapkan lulusan bersaing di kancah internasional.')) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. 🌟 EXPLORER JENJANG PENDIDIKAN (BENTO RICH SHOWCASE) 🌟
     ========================================================================== -->
<section class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        
        <!-- ================= UNIT 1: PAUD ================= -->
        <div id="paud" class="card-bento p-4 p-lg-5 mb-5 border-start border-5 border-warning shadow-sm">
            <div class="row align-items-center g-4">
                <div class="col-lg-5">
                    <div class="position-relative">
                        <div class="img-hover-container rounded-4 overflow-hidden shadow-md">
                            <img src="<?= Html::encode($getImg('pend_paud_img', 'https://images.unsplash.com/photo-1587691592099-24045742c181?auto=format&fit=crop&q=80&w=800')) ?>" alt="PAUD Qu ABC Elrahma" class="img-fluid img-hover-zoom w-100" style="height: 320px; object-fit: cover;">
                        </div>
                        <span class="position-absolute bg-warning text-dark fw-bold px-3 py-1 rounded-pill small shadow-sm" style="top: 15px; left: 15px;">
                            Usia 3 - 6 Tahun
                        </span>
                    </div>
                </div>
                <div class="col-lg-7 ps-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge-gold-modern"><i class="fas fa-shapes me-1"></i> PAUD Qu ABC Elrahma</span>
                        <span class="badge bg-light text-muted border">Pendidikan Anak Usia Dini</span>
                    </div>
                    <h3 class="fw-bold text-heading mb-3"><?= Html::encode($getVal('pend_paud_judul', 'Fondasi Karakter, Kreativitas & Cinta Al-Qur\'an Sejak Dini')) ?></h3>
                    <p class="text-muted mb-4" style="line-height: 1.8;">
                        <?= Html::encode($getVal('pend_paud_desc', 'Masa keemasan (golden age) adalah periode paling krusial dalam pembentukan fitrah anak. Melalui pendekatan learning by playing yang bernafaskan nilai-nilai Qur\'ani, anak-anak diajak bersosialisasi, melatih motorik, dan terbiasa dengan lantunan ayat suci.')) ?>
                    </p>
                    <div class="row g-2 mb-4">
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-warning"></i> Sentra Bermain Peran & Balok</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-warning"></i> Hafalan Surat Pendek & Doa Harian</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-warning"></i> Stimulasi Sensorik & Kebugaran</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-warning"></i> Pengenalan Huruf Hijaiyah Ceria</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= Url::to(['/site/unit', 'slug' => 'paud']) ?>" class="btn btn-outline-custom">
                            Detail Kurikulum PAUD <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom">
                            Daftar PAUD Online
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= UNIT 2: MI AL-QUR'AN ================= -->
        <div id="mi" class="card-bento p-4 p-lg-5 mb-5 border-start border-5 border-success shadow-sm" style="background: linear-gradient(180deg, #ffffff 0%, #f4fbf7 100%);">
            <div class="row align-items-center g-4 flex-lg-row-reverse">
                <div class="col-lg-5">
                    <div class="position-relative">
                        <div class="img-hover-container rounded-4 overflow-hidden shadow-md">
                            <img src="<?= Html::encode($getImg('pend_mi_img', 'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&q=80&w=800')) ?>" alt="MI Al-Qur'an Darul Hikmah" class="img-fluid img-hover-zoom w-100" style="height: 320px; object-fit: cover;">
                        </div>
                        <span class="position-absolute bg-success text-white fw-bold px-3 py-1 rounded-pill small shadow-sm" style="top: 15px; right: 15px;">
                            Kelas 1 - 6
                        </span>
                    </div>
                </div>
                <div class="col-lg-7 pe-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge-pill-modern"><i class="fas fa-book-reader me-1"></i> MI Al-Qur'an</span>
                        <span class="badge bg-light text-muted border">Madrasah Ibtidaiyah</span>
                    </div>
                    <h3 class="fw-bold text-heading mb-3"><?= Html::encode($getVal('pend_mi_judul', 'Integrasi Kurikulum Madrasah & Tahfidz Mutqin Dasar')) ?></h3>
                    <p class="text-muted mb-4" style="line-height: 1.8;">
                        <?= Html::encode($getVal('pend_mi_desc', 'Pendidikan dasar yang kokoh adalah penentu kecerdasan anak di masa depan. MI Al-Qur\'an memadukan standar sains dan matematika nasional dengan penempaan membaca Al-Qur\'an tartil metode Ummi dan hafalan Juz 30.')) ?>
                    </p>
                    <div class="row g-2 mb-4">
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-success"></i> Target Lulus Hafal Juz 30 & Hadits</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-success"></i> Pendampingan Shalat Dhuha & Dzuhur</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-success"></i> Penguatan Literasi Sains & Numerasi</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-success"></i> Bahasa Arab & Inggris Percakapan Dasar</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= Url::to(['/site/unit', 'slug' => 'mi']) ?>" class="btn btn-outline-custom">
                            Detail Kurikulum MI <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom">
                            Daftar MI Online
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= UNIT 3: MTS YASPI ================= -->
        <div id="mts" class="card-bento p-4 p-lg-5 mb-5 border-start border-5 border-info shadow-sm">
            <div class="row align-items-center g-4">
                <div class="col-lg-5">
                    <div class="position-relative">
                        <div class="img-hover-container rounded-4 overflow-hidden shadow-md">
                            <img src="<?= Html::encode($getImg('pend_mts_img', 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&q=80&w=800')) ?>" alt="MTs YASPI Pakis" class="img-fluid img-hover-zoom w-100" style="height: 320px; object-fit: cover;">
                        </div>
                        <span class="position-absolute bg-info text-dark fw-bold px-3 py-1 rounded-pill small shadow-sm" style="top: 15px; left: 15px;">
                            Kelas 7 - 9 (Asrama / Non-Asrama)
                        </span>
                    </div>
                </div>
                <div class="col-lg-7 ps-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge fw-bold px-3 py-1 rounded-pill small shadow-sm" style="background-color: #e0f2fe; color: #0369a1; border: 1.5px solid #7dd3fc; font-size: 0.85rem;"><i class="fas fa-school me-1 text-primary"></i> MTs YASPI Pakis</span>
                        <span class="badge bg-light text-muted border">Madrasah Tsanawiyah</span>
                    </div>
                    <h3 class="fw-bold text-heading mb-3"><?= Html::encode($getVal('pend_mts_judul', 'Menempa Kemandirian Remaja, Sains & Karakter Santri')) ?></h3>
                    <p class="text-muted mb-4" style="line-height: 1.8;">
                        <?= Html::encode($getVal('pend_mts_desc', 'Fase remaja awal adalah momentum emas menanamkan kedisiplinan dan kemandirian. Di MTs YASPI Pakis, santri diarahkan untuk menguasai ilmu pengetahuan umum, riset pemula, serta dasar-dasar kitab kuning Nahwu Shorof secara intensif.')) ?>
                    </p>
                    <div class="row g-2 mb-4">
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle" style="color: #0284c7;"></i> Pembiasaan Asrama 24 Jam Penuh Adab</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle" style="color: #0284c7;"></i> Ekstrakurikuler Robotika, Pramuka & Silat</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle" style="color: #0284c7;"></i> Kelas Peminatan Tahfidz Al-Qur'an</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle" style="color: #0284c7;"></i> Laboratorium Komputer & IPA Terpadu</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= Url::to(['/site/unit', 'slug' => 'mts']) ?>" class="btn btn-outline-custom">
                            Detail Kurikulum MTs <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom">
                            Daftar MTs Online
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= UNIT 4: MA PROGRESIF ================= -->
        <div id="ma" class="card-bento p-4 p-lg-5 mb-5 border-start border-5 border-primary shadow-sm" style="background: linear-gradient(180deg, #ffffff 0%, #f0f7ff 100%);">
            <div class="row align-items-center g-4 flex-lg-row-reverse">
                <div class="col-lg-5">
                    <div class="position-relative">
                        <div class="img-hover-container rounded-4 overflow-hidden shadow-md">
                            <img src="<?= Html::encode($getImg('pend_ma_img', 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=800')) ?>" alt="MA Progresif Darul Hikmah" class="img-fluid img-hover-zoom w-100" style="height: 320px; object-fit: cover;">
                        </div>
                        <span class="position-absolute bg-primary text-white fw-bold px-3 py-1 rounded-pill small shadow-sm" style="top: 15px; right: 15px;">
                            Kelas 10 - 12 (Boarding School)
                        </span>
                    </div>
                </div>
                <div class="col-lg-7 pe-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge fw-bold px-3 py-1 rounded-pill small shadow-sm" style="background-color: #dbeafe; color: #1e40af; border: 1.5px solid #93c5fd; font-size: 0.85rem;"><i class="fas fa-university me-1 text-primary"></i> MA Progresif</span>
                        <span class="badge bg-light text-muted border">Madrasah Aliyah</span>
                    </div>
                    <h3 class="fw-bold text-heading mb-3"><?= Html::encode($getVal('pend_ma_judul', 'Gerbang Menuju Perguruan Tinggi Favorit & Kampus Global')) ?></h3>
                    <p class="text-muted mb-4" style="line-height: 1.8;">
                        <?= Html::encode($getVal('pend_ma_desc', 'MA Progresif dirancang bagi santri yang siap menjadi cendekiawan muslim masa depan. Kurikulum didesain komprehensif mengintegrasikan persiapan SNBT/UTBK, olimpiade sains, penguasaan kitab kuning tingkat lanjut, serta TOEFL/IELTS preparation.')) ?>
                    </p>
                    <div class="row g-2 mb-4">
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-primary"></i> Bimbingan Intensif Tembus PTN & Timur Tengah</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-primary"></i> Program Riset Karya Tulis Ilmiah Santri</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-primary"></i> Bahasa Arab & Inggris Aktif Harian</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center gap-2 small text-dark"><i class="fas fa-check-circle text-primary"></i> Sertifikasi IT, Desain Grafis & Digital Marketing</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= Url::to(['/site/unit', 'slug' => 'ma']) ?>" class="btn btn-outline-custom">
                            Detail Kurikulum MA <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom">
                            Daftar MA Online
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= UNIT 5 & 6: S1 & S2 KAMPUS FAI ================= -->
        <div id="kampus" class="card-bento p-4 p-lg-5 border-start border-5 border-warning shadow-md" 
             style="background: linear-gradient(135deg, #053b20 0%, #064e2b 60%, #0b663a 100%); color: #ffffff;">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge-gold-modern mb-3" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24;">
                        <i class="fas fa-user-graduate me-1"></i> Program Sarjana & Pascasarjana
                    </span>
                    <h3 class="fw-bold text-white mb-3">S1 & S2 Fakultas Agama Islam (FAI UNDARIS Kampus Mitra)</h3>
                    <p class="text-white-50 mb-4" style="line-height: 1.8;">
                        Melanjutkan pendidikan tinggi tanpa meninggalkan atmosfer kepesantrenan. Kerjasama strategis antara Yayasan Darul Hikmah dengan UNDARIS menyediakan perkuliahan Strata 1 dan Magister Strata 2 dengan jadwal fleksibel, biaya terjangkau, dan dosen berkualifikasi doktor.
                    </p>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-10">
                                <h6 class="fw-bold text-warning mb-1">Program S1 Pendidikan Agama Islam</h6>
                                <small class="text-white-50">Mencetak pendidik profesional, konsultan pendidikan, dan da'i yang berintegritas tinggi (Gelar S.Pd).</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-10">
                                <h6 class="fw-bold text-warning mb-1">Program S2 Magister PAI</h6>
                                <small class="text-white-50">Penguatan riset ilmiah, kebijakan kurikulum, dan kepemimpinan pendidikan Islam (Gelar M.Pd).</small>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= Url::to(['/site/unit', 'slug' => 's1']) ?>" class="btn btn-gold-custom">
                            Program Sarjana S1
                        </a>
                        <a href="<?= Url::to(['/site/unit', 'slug' => 's2']) ?>" class="btn btn-glass-hero">
                            Program Magister S2
                        </a>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block">
                    <div class="img-hover-container rounded-4 shadow-xl border border-white border-opacity-25">
                        <img src="https://images.unsplash.com/photo-1541829070764-84a7d30dd3f3?auto=format&fit=crop&q=80&w=800" alt="Kampus FAI UNDARIS" class="img-fluid img-hover-zoom w-100" style="height: 350px; object-fit: cover;">
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- ==========================================================================
     3. 🌟 JALUR PENDIDIKAN BERKESINAMBUNGAN (PATHWAY) 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--mint-soft);">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center">
            <span class="section-tag"><i class="fas fa-route me-1"></i> Road to Excellence</span>
            <h2 class="section-title">Alur Pendidikan Berkelanjutan</h2>
            <p class="section-desc">Satu ekosistem terpadu yang menjamin keberlanjutan kurikulum, akidah, dan tarbiyah santri tanpa harus berpindah-pindah institusi.</p>
        </div>

        <div class="row g-4 text-center">
            <div class="col-md-4 col-lg-2">
                <div class="p-3 rounded-4 bg-white shadow-sm h-100 border">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 48px; height: 48px;">
                        <span class="fw-bold">1</span>
                    </div>
                    <h6 class="fw-bold text-heading m-0">PAUD Qu</h6>
                    <small class="text-muted d-block mt-1">Usia Emas Karakter</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="p-3 rounded-4 bg-white shadow-sm h-100 border">
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 48px; height: 48px;">
                        <span class="fw-bold">2</span>
                    </div>
                    <h6 class="fw-bold text-heading m-0">MI Al-Qur'an</h6>
                    <small class="text-muted d-block mt-1">Tahfidz & Adab Dasar</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="p-3 rounded-4 bg-white shadow-sm h-100 border">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 48px; height: 48px; background-color: #e0f2fe; color: #0369a1; border: 1.5px solid #bae6fd;">
                        <span class="fw-bold">3</span>
                    </div>
                    <h6 class="fw-bold text-heading m-0">MTs YASPI</h6>
                    <small class="text-muted d-block mt-1">Sains & Asrama Awal</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="p-3 rounded-4 bg-white shadow-sm h-100 border">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 48px; height: 48px; background-color: #dbeafe; color: #1e40af; border: 1.5px solid #bfdbfe;">
                        <span class="fw-bold">4</span>
                    </div>
                    <h6 class="fw-bold text-heading m-0">MA Progresif</h6>
                    <small class="text-muted d-block mt-1">Persiapan PTN & Luar Negeri</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="p-3 rounded-4 bg-white shadow-sm h-100 border">
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 48px; height: 48px;">
                        <span class="fw-bold">5</span>
                    </div>
                    <h6 class="fw-bold text-heading m-0">S1 FAI</h6>
                    <small class="text-muted d-block mt-1">Sarjana Cendekia</small>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="p-3 rounded-4 bg-white shadow-sm h-100 border">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 48px; height: 48px;">
                        <span class="fw-bold">6</span>
                    </div>
                    <h6 class="fw-bold text-heading m-0">S2 Magister</h6>
                    <small class="text-muted d-block mt-1">Riset & Kepemimpinan</small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     4. 🌟 CTA PENDAFTARAN JENJANG 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--bg-body);">
    <div class="container-xl py-lg-3">
        <div class="cta-ppdb-card text-center text-lg-start">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge-gold-modern mb-3" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4);">
                        <i class="fas fa-id-card me-1"></i> Informasi Penerimaan Siswa Baru
                    </span>
                    <h2 class="display-6 fw-extrabold text-white mb-2">
                        Pilih Jenjang Masa Depan untuk Buah Hati Anda
                    </h2>
                    <p class="text-white-50 lead mb-0" style="font-size: 1.05rem;">
                        Pendaftaran terbuka untuk semua jenjang. Tim konsultan akademik kami siap membantu menjawab pertanyaan Anda seputar kurikulum dan biaya.
                    </p>
                </div>
                <div class="col-lg-4 text-center text-lg-end">
                    <div class="d-flex flex-column gap-2 justify-content-center align-items-lg-end">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-gold-custom w-100" style="max-width: 280px;">
                            <i class="fas fa-edit me-1"></i> Form PPDB Online
                        </a>
                        <a href="https://wa.me/6285727221118?text=Assalamu'alaikum%20Admin,%20saya%20ingin%20konsultasi%20jenjang%20pendidikan%20di%20Darul%20Hikmah" 
                           target="_blank" 
                           class="btn btn-glass-hero w-100" 
                           style="max-width: 280px;">
                            <i class="fab fa-whatsapp me-1 text-success"></i> Tanya Panitia PPDB
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>