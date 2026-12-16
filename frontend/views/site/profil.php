<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Profil Pesantren - Darul Hikmah Kyai Abdan';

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

<!-- 🌟 SUBPAGE HERO: PROFIL PESANTREN 🌟 -->
<section class="subpage-hero pattern-islamic-dark">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 m-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::home() ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item text-white-50 active" aria-current="page">Tentang Kami</li>
                <li class="breadcrumb-item text-warning fw-semibold active" aria-current="page">Profil Pesantren</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge-gold-modern mb-3 reveal-up stagger-1">
                    <i class="fas fa-university me-1"></i> <?= Html::encode($getVal('profil_hero_badge', 'Sejarah, Visi Misi & Masyayikh')) ?>
                </span>
                <h1 class="display-5 fw-extrabold text-white mb-3 reveal-up stagger-2" style="line-height: 1.2;">
                    <?= \yii\helpers\HtmlPurifier::process($getVal('profil_hero_judul', 'Jejak Langkah, Spirit Nilai & <span class="text-gradient-gold">Khidmah Umat</span>'), ['HTML.Allowed' => 'span[class],br,strong,em,b,i']) ?>
                </h1>
                <p class="text-white-50 lead mb-4 pe-lg-5 reveal-up stagger-3" style="font-size: 1.1rem; line-height: 1.8;">
                    <?= Html::encode($getVal('profil_hero_desc', 'Menyelami perjalanan panjang Pondok Pesantren Darul Hikmah Kyai Abdan dari sebuah majelis taklim bersahaja hingga menjelma menjadi pusat peradaban pendidikan terpadu di kawasan Magelang.')) ?>
                </p>

                <!-- Quick Subnav -->
                <div class="d-flex flex-wrap gap-2 reveal-up stagger-4">
                    <a href="#sejarah" class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fas fa-history me-1 text-warning"></i> Sejarah & Milestones
                    </a>
                    <a href="#visimisi" class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fas fa-bullseye me-1 text-warning"></i> Visi, Misi & Nilai
                    </a>
                    <a href="#pengasuh" class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fas fa-users-cog me-1 text-warning"></i> Dewan Pengasuh
                    </a>
                    <a href="#legalitas" class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fas fa-shield-alt me-1 text-warning"></i> Legalitas Resmi
                    </a>
                </div>
            </div>

            <div class="col-lg-4 d-none d-lg-block text-end">
                <div class="p-4 rounded-4 shadow-xl border border-white border-opacity-20 d-inline-block text-start reveal-scale stagger-5" 
                     style="background: rgba(255,255,255,0.1); backdrop-filter: blur(16px); max-width: 320px;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fas fa-calendar-check fa-lg"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-white"><?= Html::encode($getVal('profil_stat_tahun', '19+ Tahun Pengabdian')) ?></div>
                            <small class="text-warning"><?= Html::encode($getVal('profil_stat_alumni', '2000+ Alumni')) ?></small>
                        </div>
                    </div>
                    <small class="text-white-50 d-block" style="line-height: 1.6;">
                        <?= Html::encode($getVal('profil_stat_desc', 'Telah melahirkan lebih dari 2.000 alumni yang kini mengabdi di berbagai penjuru nusantara dan mancanegara.')) ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     1. 🌟 SEJARAH & MILESTONES (TIMELINE INTERAKTIF) 🌟
     ========================================================================== -->
<section id="sejarah" class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        <div class="row align-items-center g-5 mb-5">
            <div class="col-lg-6 reveal-left">
                <div class="section-header text-start mb-4">
                    <span class="section-tag"><i class="fas fa-history me-1"></i> <?= Html::encode($getVal('sejarah_tag', 'Napak Tilas')) ?></span>
                    <h2 class="section-title"><?= Html::encode($getVal('sejarah_judul', 'Tumbuh dari Ketulusan Niat Membangun Umat')) ?></h2>
                </div>
                <p class="text-body lead mb-3" style="font-size: 1.05rem; line-height: 1.8;">
                    <?= nl2br(Html::encode($getVal('sejarah_paragraf_1', "Pondok Pesantren Darul Hikmah Kyai Abdan berakar dari pengajian halaqah kitab kuning bersahaja di kediaman Kyai Abdan. Melihat besarnya antusiasme generasi muda untuk mendalami agama sekaligus kebutuhan akan sekolah formal berkualitas, pesantren ini secara bertahap mendirikan jenjang madrasah berkesinambungan."))) ?>
                </p>
                <p class="text-muted mb-4" style="line-height: 1.8;">
                    <?= nl2br(Html::encode($getVal('sejarah_paragraf_2', "Prinsip dasar yang diwariskan adalah: \"Al-Muhafazhotu 'alal qodimis sholih, wal akhdzu bil jadidil ashlah\" — senantiasa memelihara tradisi lama yang baik serta terbuka mengambil hal-hal baru yang lebih maslahat bagi kemajuan peradaban Islam."))) ?>
                </p>
                <div class="row g-3">
                    <div class="col-sm-4">
                        <div class="stat-box-modern card-bento p-3 rounded-3 bg-light border text-center">
                            <h3 class="fw-bold text-success m-0"><?= Html::encode($getVal('ms_1_tahun', '2005')) ?></h3>
                            <small class="text-muted">Awal Pendirian</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="stat-box-modern card-bento p-3 rounded-3 bg-light border text-center">
                            <h3 class="fw-bold text-success m-0">6+</h3>
                            <small class="text-muted">Satuan Lembaga</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="stat-box-modern card-bento p-3 rounded-3 bg-light border text-center">
                            <h3 class="fw-bold text-success m-0"><?= Html::encode($getVal('profil_stat_alumni', '2000+')) ?></h3>
                            <small class="text-muted">Jaringan Alumni</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 reveal-right">
                <div class="position-relative">
                    <div class="img-hover-container rounded-4 shadow-xl border border-white" style="border-radius: 28px;">
                        <img src="<?= Html::encode($getImg('sejarah_foto', 'https://images.unsplash.com/photo-1582650893096-7a7182fb06df?auto=format&fit=crop&q=80&w=800')) ?>" alt="Sejarah Pesantren" class="img-fluid img-hover-zoom w-100 responsive-editorial-img" loading="lazy" decoding="async" style="min-height: 420px; object-fit: cover; border-radius: 28px;">
                    </div>
                </div>
            </div>
        </div>

        <!-- Timeline Milestones Vertikal / Horizontal -->
        <h4 class="fw-bold text-heading text-center mb-4 mt-5 reveal-up"><?= Html::encode($getVal('milestones_judul', 'Tonggak Perjalanan Lembaga (Milestones)')) ?></h4>
        <div class="row g-3">
            <div class="col-lg reveal-up stagger-1">
                <div class="milestone-card p-3 rounded-4 bg-light border h-100 position-relative">
                    <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill mb-2"><?= Html::encode($getVal('ms_1_tahun', '2005')) ?></span>
                    <h6 class="fw-bold text-heading mb-1"><?= Html::encode($getVal('ms_1_judul', 'Peletakan Batu Pertama')) ?></h6>
                    <small class="text-muted d-block" style="line-height: 1.5;"><?= Html::encode($getVal('ms_1_desc', 'Pendirian asrama pertama dan pembukaan halaqah pengajian kitab turats oleh Kyai Abdan.')) ?></small>
                </div>
            </div>
            <div class="col-lg reveal-up stagger-2">
                <div class="milestone-card p-3 rounded-4 bg-light border h-100 position-relative">
                    <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill mb-2"><?= Html::encode($getVal('ms_2_tahun', '2010')) ?></span>
                    <h6 class="fw-bold text-heading mb-1"><?= Html::encode($getVal('ms_2_judul', 'Integrasi PAUD & Madrasah')) ?></h6>
                    <small class="text-muted d-block" style="line-height: 1.5;"><?= Html::encode($getVal('ms_2_desc', 'Pembukaan unit formal PAUD Qu ABC Elrahma dan MI Al-Qur\'an untuk pendidikan usia dini dan dasar.')) ?></small>
                </div>
            </div>
            <div class="col-lg reveal-up stagger-3">
                <div class="milestone-card p-3 rounded-4 bg-light border h-100 position-relative">
                    <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill mb-2"><?= Html::encode($getVal('ms_3_tahun', '2018')) ?></span>
                    <h6 class="fw-bold text-heading mb-1"><?= Html::encode($getVal('ms_3_judul', 'Ekspansi MTs & MA Progresif')) ?></h6>
                    <small class="text-muted d-block" style="line-height: 1.5;"><?= Html::encode($getVal('ms_3_desc', 'Pembangunan kampus terpadu MTs YASPI Pakis dan MA Progresif berbasis riset dan kitab kuning.')) ?></small>
                </div>
            </div>
            <div class="col-lg reveal-up stagger-4">
                <div class="milestone-card p-3 rounded-4 bg-light border h-100 position-relative">
                    <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill mb-2"><?= Html::encode($getVal('ms_4_tahun', '2024 - Sekarang')) ?></span>
                    <h6 class="fw-bold text-heading mb-1"><?= Html::encode($getVal('ms_4_judul', 'Kampus FAI & Menuju SMK Modern')) ?></h6>
                    <small class="text-muted d-block" style="line-height: 1.5;"><?= Html::encode($getVal('ms_4_desc', 'Kemitraan perguruan tinggi program S1-S2 FAI UNDARIS dan persiapan peluncuran SMK Berbasis Industri 4.0.')) ?></small>
                </div>
            </div>
            <div class="col-lg reveal-up stagger-5">
                <div class="milestone-card p-3 rounded-4 bg-light border h-100 position-relative border-warning">
                    <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">2026</span>
                    <h6 class="fw-bold text-heading mb-1">Transformasi Digital</h6>
                    <small class="text-muted d-block" style="line-height: 1.5;">Digitalisasi sistem SIAKAD dan persiapan peluncuran unit kejuruan vokasi SMK.</small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. 🌟 VISI, MISI & SAPTA JIWA SANTRI 🌟
     ========================================================================== -->
<section id="visimisi" class="py-5" style="background-color: var(--mint-soft);">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center reveal-up">
            <span class="section-tag"><i class="fas fa-bullseye me-1"></i> Cita-Cita Luhur</span>
            <h2 class="section-title">Visi & Misi Pondok Pesantren</h2>
            <p class="section-desc">Arah haluan institusi dalam membimbing santri menggapai kebahagiaan di dunia dan akhirat.</p>
        </div>

        <div class="row g-4 mb-5">
            <!-- Visi Card -->
            <div class="col-lg-5 reveal-left">
                <div class="card-bento h-100 p-4 p-lg-5 border-start border-5 border-success text-white" 
                     style="background: linear-gradient(135deg, #054f2e 0%, #087443 100%);">
                    <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px;">
                        <i class="fas fa-eye fa-lg"></i>
                    </div>
                    <span class="badge-gold-modern mb-2" style="background: rgba(245,158,11,0.2); color: #fbbf24;">Visi Utama</span>
                    <h3 class="fw-bold text-white mb-3" style="font-size: 1.6rem;"><?= Html::encode($getVal('visi_judul', 'Visi Utama Pesantren')) ?></h3>
                    <p class="text-white-50 mb-0" style="font-size: 1.05rem; line-height: 1.8;">
                        "<?= Html::encode($getVal('visi_teks', 'Menjadi pusat peradaban pendidikan Islam terkemuka yang mencetak kader ulama, intelektual muslim, dan cendekiawan berkarakter Qur\'ani, berakhlaqul karimah, serta berdaya saing global.')) ?>"
                    </p>
                </div>
            </div>

            <!-- Misi Card -->
            <div class="col-lg-7 reveal-right">
                <div class="card-bento h-100 p-4 p-lg-5 bg-white">
                    <span class="badge-pill-modern mb-3"><i class="fas fa-tasks me-1"></i> Misi Strategis</span>
                    <h4 class="fw-bold text-heading mb-4"><?= Html::encode($getVal('misi_judul', 'Misi Penyelenggaraan Lembaga')) ?></h4>
                    
                    <div class="d-flex flex-column gap-3">
                        <div class="misi-step-item d-flex align-items-start gap-3 p-3 rounded-3 bg-light border">
                            <span class="rounded-circle bg-success text-white fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">1</span>
                            <div>
                                <strong class="text-heading d-block">Pendidikan Diniyah Salafiyah</strong>
                                <small class="text-muted"><?= Html::encode($getVal('misi_1', 'Menyelenggarakan kajian kitab kuning salafiyah bersanad dengan metode pemahaman yang komprehensif.')) ?></small>
                            </div>
                        </div>
                        <div class="misi-step-item d-flex align-items-start gap-3 p-3 rounded-3 bg-light border">
                            <span class="rounded-circle bg-success text-white fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">2</span>
                            <div>
                                <strong class="text-heading d-block">Tahfidzul Qur'an Mutqin</strong>
                                <small class="text-muted"><?= Html::encode($getVal('misi_2', 'Membimbing program tahfidzul Qur\'an mutqin 30 juz yang berakar pada ketepatan tajwid dan fashahah.')) ?></small>
                            </div>
                        </div>
                        <div class="misi-step-item d-flex align-items-start gap-3 p-3 rounded-3 bg-light border">
                            <span class="rounded-circle bg-success text-white fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">3</span>
                            <div>
                                <strong class="text-heading d-block">Integrasi Sains & Bahasa Asing</strong>
                                <small class="text-muted"><?= Html::encode($getVal('misi_3', 'Mengintegrasikan keunggulan kurikulum sains, matematika, bahasa asing (Arab-Inggris), dan teknologi informasi.')) ?></small>
                            </div>
                        </div>
                        <div class="misi-step-item d-flex align-items-start gap-3 p-3 rounded-3 bg-light border">
                            <span class="rounded-circle bg-success text-white fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">4</span>
                            <div>
                                <strong class="text-heading d-block">Pembinaan Karakter & Kemandirian</strong>
                                <small class="text-muted"><?= Html::encode($getVal('misi_4', 'Membina kemandirian, adab santri, dan kepekaan sosial melalui kehidupan berasrama 24 jam penuh keteladanan.')) ?></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sapta Jiwa Santri (7 Nilai Luhur) -->
        <h4 class="fw-bold text-heading text-center mb-4 pt-3 reveal-up">Sapta Jiwa Santri (Tujuh Nilai Luhur Darul Hikmah)</h4>
        <div class="row g-3 text-center">
            <div class="col-6 col-md-3 col-lg reveal-up stagger-1">
                <div class="value-card card-bento p-3 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-heart text-success fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading m-0">Keikhlasan</h6>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg reveal-up stagger-2">
                <div class="value-card card-bento p-3 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-leaf text-success fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading m-0">Kesederhanaan</h6>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg reveal-up stagger-3">
                <div class="value-card card-bento p-3 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-fist-raised text-success fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading m-0">Kemandirian</h6>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg reveal-up stagger-4">
                <div class="value-card card-bento p-3 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-hands-helping text-success fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading m-0">Ukhuwah</h6>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg reveal-up stagger-1">
                <div class="value-card card-bento p-3 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-clock text-success fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading m-0">Kedisiplinan</h6>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg reveal-up stagger-2">
                <div class="value-card card-bento p-3 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-balance-scale text-success fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading m-0">Kebebasan Berfikir</h6>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg reveal-up stagger-3">
                <div class="value-card card-bento p-3 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-flag text-success fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading m-0">Cinta Tanah Air</h6>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     3. 🌟 DEWAN PENGASUH & MASYAYIKH 🌟
     ========================================================================== -->
<section id="pengasuh" class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center reveal-up">
            <span class="section-tag"><i class="fas fa-users-cog me-1"></i> Keteladanan & Sanad</span>
            <h2 class="section-title"><?= Html::encode($getVal('pengasuh_judul', 'Dewan Pengasuh & Masyayikh')) ?></h2>
            <p class="section-desc"><?= Html::encode($getVal('pengasuh_desc', 'Para kiai dan ustadz yang dengan penuh keikhlasan membimbing, mengayomi, dan mentarbiyah santri lahir dan batin.')) ?></p>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- Tokoh 1 -->
            <div class="col-lg-5 col-md-6 reveal-left">
                <div class="card-bento h-100 p-4 p-lg-5 text-center border-top border-4 border-success shadow-sm">
                    <img src="<?= Html::encode($getImg('tokoh_1_foto', 'https://images.unsplash.com/photo-1544717305-2782549b5136?auto=format&fit=crop&q=80&w=400')) ?>" 
                         alt="<?= Html::encode($getVal('tokoh_1_nama', 'KH. Abdan Syakur')) ?>" 
                         class="rounded-circle shadow-md mb-3 mx-auto" 
                         style="width: 140px; height: 140px; object-fit: cover; border: 4px solid var(--emerald-200);">
                    <h4 class="fw-bold text-heading mb-1"><?= Html::encode($getVal('tokoh_1_nama', 'KH. Abdan Syakur')) ?></h4>
                    <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded-pill mb-3"><?= Html::encode($getVal('tokoh_1_peran', 'Pendiri & Pengasuh Utama')) ?></span>
                    <p class="text-muted small fst-italic mb-0" style="line-height: 1.8; font-size: 0.95rem;">
                        <?= Html::encode($getVal('tokoh_1_pesan', '"Ikhlaslah dalam menuntut ilmu. Ilmu yang berkah bukan sekadar yang dihafal di lisan, melainkan yang meresap ke dalam dada dan mewujud dalam akhlak mulia kepada sesama."')) ?>
                    </p>
                </div>
            </div>

            <!-- Tokoh 2 -->
            <div class="col-lg-5 col-md-6 reveal-right">
                <div class="card-bento h-100 p-4 p-lg-5 text-center border-top border-4 border-warning shadow-sm">
                    <img src="<?= Html::encode($getImg('tokoh_2_foto', 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=400')) ?>" 
                         alt="<?= Html::encode($getVal('tokoh_2_nama', 'Nyai Hj. Siti Khadijah')) ?>" 
                         class="rounded-circle shadow-md mb-3 mx-auto" 
                         style="width: 140px; height: 140px; object-fit: cover; border: 4px solid var(--gold-300);">
                    <h4 class="fw-bold text-heading mb-1"><?= Html::encode($getVal('tokoh_2_nama', 'Nyai Hj. Siti Khadijah')) ?></h4>
                    <span class="badge bg-warning bg-opacity-15 text-warning fw-bold px-3 py-1 rounded-pill mb-3"><?= Html::encode($getVal('tokoh_2_peran', 'Pengasuh Asrama Putri & Tahfidz')) ?></span>
                    <p class="text-muted small fst-italic mb-0" style="line-height: 1.8; font-size: 0.95rem;">
                        <?= Html::encode($getVal('tokoh_2_pesan', '"Menghafal Al-Qur\'an adalah menjaga titipan Allah di dalam kalbu. Rawatlah dengan muraja\'ah istiqomah dan kesucian hati setiap detik."')) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     4. 🌟 LEGALITAS RESMI & AKREDITASI 🌟
     ========================================================================== -->
<section id="legalitas" class="py-5" style="background-color: var(--mint-soft);">
    <div class="container-xl py-lg-4 text-center reveal-up">
        <span class="section-tag mb-2"><i class="fas fa-shield-alt me-1"></i> Kepercayaan & Regulasi</span>
        <h3 class="fw-bold text-heading mb-4">Legalitas Hukum & Akreditasi Resmi</h3>
        
        <div class="row g-3 justify-content-center">
            <div class="col-md-3 reveal-up stagger-1">
                <div class="legal-card card-bento p-4 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-landmark text-success fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading">Kementerian Agama RI</h6>
                    <small class="text-muted d-block"><?= Html::encode($getVal('legal_nspp_nomor', 'NSPP: 510033080123')) ?></small>
                    <small class="text-muted d-block"><?= Html::encode($getVal('legal_kemenag_nomor', 'Kd.11.08/5/PP.00.7/1420/2005')) ?></small>
                </div>
            </div>
            <div class="col-md-3 reveal-up stagger-2">
                <div class="legal-card card-bento p-4 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-certificate text-warning fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading">Badan Akreditasi Nasional</h6>
                    <small class="text-muted d-block"><?= Html::encode($getVal('legal_status_nomor', 'Terakreditasi "A" Unggul BAN-SM / Kemenag RI')) ?></small>
                </div>
            </div>
            <div class="col-md-3 reveal-up stagger-3">
                <div class="legal-card card-bento p-4 rounded-4 bg-white shadow-sm border h-100">
                    <i class="fas fa-file-contract text-info fa-2x mb-2"></i>
                    <h6 class="fw-bold text-heading">SK Kemenkumham RI</h6>
                    <small class="text-muted d-block"><?= Html::encode($getVal('legal_akta_nomor', 'AHU-0012345.AH.01.04.Tahun 2005')) ?></small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     5. 🌟 CTA PROFIL 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--bg-body);">
    <div class="container-xl py-lg-3">
        <div class="cta-ppdb-card text-center text-lg-start reveal-scale">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge-gold-modern mb-3" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4);">
                        <i class="fas fa-compass me-1"></i> Ingin Bersilaturahmi?
                    </span>
                    <h2 class="display-6 fw-extrabold text-white mb-2">
                        Kunjungi Kampus Pondok Pesantren Darul Hikmah
                    </h2>
                    <p class="text-white-50 lead mb-0" style="font-size: 1.05rem;">
                        Kami menyambut hangat kedatangan para calon wali santri dan tamu untuk melihat langsung suasana asrama, sarana pendidikan, dan berkonsultasi dengan pengasuh.
                    </p>
                </div>
                <div class="col-lg-4 text-center text-lg-end">
                    <div class="d-flex flex-column gap-2 justify-content-center align-items-lg-end">
                        <a href="<?= Url::to(['/site/contact']) ?>" class="btn btn-gold-custom w-100" style="max-width: 280px;">
                            <i class="fas fa-map-marked-alt me-1"></i> Jadwalkan Kunjungan
                        </a>
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-glass-hero w-100" style="max-width: 280px;">
                            <i class="fas fa-user-plus me-1"></i> Daftar Santri Baru
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>