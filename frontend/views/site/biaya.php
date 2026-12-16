<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Informasi Biaya Pendidikan & Kepesantrenan - Pondok Pesantren Darul Hikmah Kyai Abdan';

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

<!-- ==========================================================================
     🌟 SUBPAGE HERO: BIAYA PENDIDIKAN & KEPESANTRENAN 🌟
     ========================================================================== -->
<section class="subpage-hero pattern-islamic-dark">
    <div class="container-xl position-relative" style="z-index: 2;">
        <!-- Breadcrumb Navigation -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 m-0 small">
                <li class="breadcrumb-item">
                    <a href="<?= Url::home() ?>" class="text-white-50 text-decoration-none">
                        <i class="fas fa-home me-1"></i> Beranda
                    </a>
                </li>
                <li class="breadcrumb-item text-white-50 active" aria-current="page">Informasi</li>
                <li class="breadcrumb-item text-warning fw-semibold active" aria-current="page">Biaya Pendidikan</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center gap-2 mb-3">
                    <span class="subpage-hero-badge">
                        <i class="fas fa-hand-holding-usd me-1"></i> <?= Html::encode($getVal('biaya_hero_badge', 'Transparansi & Akuntabilitas TA 2026/2027')) ?>
                    </span>
                    <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50 px-3 py-1 rounded-pill small">
                        TA 2026 / 2027
                    </span>
                </div>

                <h1 class="display-5 subpage-hero-title mb-3">
                    <?= \yii\helpers\HtmlPurifier::process($getVal('biaya_hero_judul', 'Investasi Pendidikan & <span class="text-gradient-gold">Kepesantrenan</span>'), ['HTML.Allowed' => 'span[class],br,strong,em,b,i']) ?>
                </h1>

                <p class="text-white-50 lead mb-4 pe-lg-5" style="font-size: 1.075rem; line-height: 1.8;">
                    <?= Html::encode($getVal('biaya_hero_desc', 'Biaya terpadu, rasional, dan transparan tanpa pungutan liar tersembunyi. Kami menyediakan sistem asrama berkualitas, konsumsi makan 3x sehari higienis, serta skema pembayaran bertahap dan beasiswa berprestasi.')) ?>
                </p>

                <!-- Subnav Fast Jump Links -->
                <div class="d-flex flex-wrap gap-2">
                    <a href="#rincian-jenjang" class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fas fa-th-large me-1 text-warning"></i> Rincian per Jenjang
                    </a>
                    <a href="#tabel-komparasi" class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fas fa-table me-1 text-success"></i> Tabel Komparasi
                    </a>
                    <a href="#skema-cicilan" class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fas fa-calendar-check me-1 text-info"></i> Skema Pembayaran
                    </a>
                    <a href="#beasiswa" class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fas fa-graduation-cap me-1 text-warning"></i> Program Beasiswa
                    </a>
                </div>
            </div>

            <!-- Quick Highlight Box -->
            <div class="col-lg-4 d-none d-lg-block text-end">
                <div class="p-4 rounded-4 shadow-xl border border-white border-opacity-20 d-inline-block text-start" 
                     style="background: rgba(255,255,255,0.08); backdrop-filter: blur(16px); max-width: 330px;">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; min-width: 48px;">
                            <i class="fas fa-shield-alt fa-lg"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-white fs-6"><?= Html::encode($getVal('biaya_highlight_judul', 'Jaminan Tanpa Biaya Tersembunyi')) ?></div>
                            <small class="text-warning fw-semibold">Akad Iuran Jelas & Sah</small>
                        </div>
                    </div>
                    <p class="text-white-50 small mb-3" style="line-height: 1.6;">
                        <?= Html::encode($getVal('biaya_highlight_desc', 'Semua komponen seragam, kitab, ujian semester, asrama, dan konsumsi harian telah terhitung tuntas sejak awal pendaftaran.')) ?>
                    </p>
                    <a href="https://wa.me/<?= Html::encode($getVal('biaya_wa_konsultasi', '6285727221118')) ?>?text=Assalamu'alaikum%20Panitia%20Keuangan%20Darul%20Hikmah,%20saya%20ingin%20konsultasi%20rincian%20biaya" 
                       target="_blank" 
                       class="btn btn-sm btn-gold-modern w-100 text-dark fw-bold">
                        <i class="fab fa-whatsapp me-1"></i> Konsultasi Admin Keuangan
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     1. 🌟 TIGA PILAR TRANSPARANSI BIAYA (USP CARDS) 🌟
     ========================================================================== -->
<section class="py-5 bg-light border-bottom">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card-bento h-100 p-4 bg-white border">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="usp-icon-wrap" style="background: #ecfdf5; color: #047857;">
                            <i class="fas fa-file-invoice-dollar"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark m-0" style="font-size: 1.1rem;"><?= Html::encode($getVal('biaya_usp_1_judul', 'Rincian Transparan')) ?></h5>
                            <small class="text-muted"><?= Html::encode($getVal('biaya_usp_1_sub', 'Tidak Ada Pungutan Terselubung')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small m-0" style="line-height: 1.7;">
                        <?= Html::encode($getVal('biaya_usp_1_desc', 'Rincian biaya masuk dan syahriyah dipublikasikan secara terbuka kepada wali santri sejak awal. Tidak ada biaya ujian susulan atau iuran mendadak di tengah semester.')) ?>
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-bento h-100 p-4 bg-white border">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="usp-icon-wrap" style="background: #eff6ff; color: #1d4ed8;">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark m-0" style="font-size: 1.1rem;"><?= Html::encode($getVal('biaya_usp_2_judul', 'All-In Boarding System')) ?></h5>
                            <small class="text-muted"><?= Html::encode($getVal('biaya_usp_2_sub', 'Asrama + Makan 3x Sehari')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small m-0" style="line-height: 1.7;">
                        <?= Html::encode($getVal('biaya_usp_2_desc', 'Iuran bulanan santri mukim telah mencakup tempat tinggal asrama lengkap, sarapan, makan siang, makan malam higienis, fasilitas kesehatan klinik pesantren, dan listrik air.')) ?>
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-bento h-100 p-4 bg-white border">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="usp-icon-wrap" style="background: #fffbeb; color: #b45309;">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark m-0" style="font-size: 1.1rem;"><?= Html::encode($getVal('biaya_usp_3_judul', 'Pembayaran Bertahap')) ?></h5>
                            <small class="text-muted"><?= Html::encode($getVal('biaya_usp_3_sub', 'Cicilan Ringan s/d 3 Tahap')) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small m-0" style="line-height: 1.7;">
                        <?= Html::encode($getVal('biaya_usp_3_desc', 'Kami memahami kebutuhan orang tua. Biaya masuk (Uang Pangkal/Gedung) dapat diangsur secara bertahap hingga 3 kali pembayaran dalam 1 tahun ajaran pertama.')) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. 🌟 BIAYA LENGKAP SEMUA JENJANG & KEPESANTRENAN 🌟
     ========================================================================== -->
<section class="py-5 bg-white" id="rincian-jenjang">
    <div class="container-xl py-3">
        <!-- Section Header -->
        <div class="text-center max-w-700 mx-auto mb-5 section-header">
            <span class="badge-gold-modern mb-2">
                <i class="fas fa-layer-group me-1"></i> Paket Biaya Terpadu 2026/2027
            </span>
            <h2 class="display-6 fw-bold text-heading">
                Rincian Biaya per Jenjang Pendidikan & Pesantren
            </h2>
            <p class="text-muted">
                Pilih jenjang yang Anda minati di bawah ini untuk melihat rincian biaya awal masuk serta iuran bulanan yang berlaku.
            </p>

            <!-- Filter Buttons Navigation -->
            <div class="d-flex flex-wrap justify-content-center gap-2 mt-4 nav-pills-custom">
                <button type="button" class="nav-link active" data-fee-filter="all">Semua Jenjang</button>
                <button type="button" class="nav-link" data-fee-filter="paud">PAUD Qu</button>
                <button type="button" class="nav-link" data-fee-filter="mi">MI Al-Qur'an</button>
                <button type="button" class="nav-link" data-fee-filter="menengah">MTs, MA & SMK</button>
                <button type="button" class="nav-link" data-fee-filter="tinggi">Perguruan Tinggi (S1/S2)</button>
                <button type="button" class="nav-link" data-fee-filter="pesantren">Pesantren Saja</button>
            </div>
        </div>

        <!-- PRICING CARDS GRID -->
        <div class="row g-4" id="fee-cards-container">

            <!-- 1. PAUD Qu ABC Elrahma -->
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card-modern" data-fee-category="paud">
                    <div class="pricing-header">
                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                            <i class="fas fa-shapes me-1"></i> Usia Dini (Non-Asrama)
                        </span>
                        <h4 class="fw-bold text-dark m-0">PAUD Qu ABC Elrahma</h4>
                        <small class="text-muted">Pendidikan Karakter & Hafalan Qur'an Ceria</small>
                        <div class="mt-3">
                            <div class="price-tag"><?= Html::encode($getVal('biaya_paud_spp', 'Rp 250.000')) ?> <span class="price-period">/ bulan</span></div>
                            <small class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i> SPP Full Day School</small>
                        </div>
                    </div>
                    <div class="pricing-body">
                        <div class="p-3 bg-light rounded-3 mb-3 border">
                            <small class="text-muted d-block">Biaya Masuk Awal (Uang Pangkal & Sarpras):</small>
                            <span class="fw-bold text-dark fs-5"><?= Html::encode($getVal('biaya_paud_masuk', 'Rp 2.200.000')) ?></span>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">(Dapat diangsur 2x pembayaran)</small>
                        </div>
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Fasilitas & Komponen Masuk:</h6>
                        <ul class="fee-feature-list">
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Seragam 3 stel (Batik, Olahraga, Muslim)</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Buku panduan belajar & modul bermain</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Alat peraga edukatif & permainan motorik</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Makan siang & snack bergizi harian</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Laporan perkembangan santri cilik (Raport)</span></li>
                        </ul>
                    </div>
                    <div class="pricing-footer">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom w-100 btn-sm py-2">
                            <i class="fas fa-user-plus me-1"></i> Daftar PAUD Sekarang
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2. MI Al-Qur'an Darul Hikmah -->
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card-modern" data-fee-category="mi">
                    <div class="pricing-header">
                        <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                            <i class="fas fa-book-reader me-1"></i> Dasar (Full Day School)
                        </span>
                        <h4 class="fw-bold text-dark m-0">MI Al-Qur'an Darul Hikmah</h4>
                        <small class="text-muted">Kurikulum Kemenag + Tahfidz Terpadu</small>
                        <div class="mt-3">
                            <div class="price-tag"><?= Html::encode($getVal('biaya_mi_spp', 'Rp 350.000')) ?> <span class="price-period">/ bulan</span></div>
                            <small class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i> SPP Termasuk Bimbingan Tahfidz</small>
                        </div>
                    </div>
                    <div class="pricing-body">
                        <div class="p-3 bg-light rounded-3 mb-3 border">
                            <small class="text-muted d-block">Biaya Masuk Awal (Infaq Gedung & Sarpras):</small>
                            <span class="fw-bold text-dark fs-5"><?= Html::encode($getVal('biaya_mi_masuk', 'Rp 4.500.000')) ?></span>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">(Bisa dicicil 3x selama 6 bulan)</small>
                        </div>
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Fasilitas & Komponen Masuk:</h6>
                        <ul class="fee-feature-list">
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Seragam madrasah lengkap 4 stel</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Buku paket pelajaran & kitab 1 tahun</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Masa Ta'aruf Siswa Madrasah (MATSAMA)</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Kegiatan ekstrakurikuler wajib & pilihan</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Bebas biaya ujian semester (PAS & PAT)</span></li>
                        </ul>
                    </div>
                    <div class="pricing-footer">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom w-100 btn-sm py-2">
                            <i class="fas fa-user-plus me-1"></i> Daftar MI Sekarang
                        </a>
                    </div>
                </div>
            </div>

            <!-- 3. MTs YASPI Pakis (Boarding School) -->
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card-modern is-popular" data-fee-category="menengah pesantren">
                    <span class="badge-popular-glow">
                        <i class="fas fa-fire me-1"></i> Terfavorit
                    </span>
                    <div class="pricing-header">
                        <span class="badge bg-warning bg-opacity-25 text-dark fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                            <i class="fas fa-mosque me-1"></i> Boarding School (Mondok)
                        </span>
                        <h4 class="fw-bold text-dark m-0">MTs YASPI Pakis</h4>
                        <small class="text-muted">Jenjang Menengah Pertama Terpadu</small>
                        <div class="mt-3">
                            <div class="price-tag text-success"><?= Html::encode($getVal('biaya_mts_spp', 'Rp 850.000')) ?> <span class="price-period">/ bulan</span></div>
                            <small class="text-dark fw-bold"><i class="fas fa-check-double text-success me-1"></i> Paket All-In (SPP + Asrama + Makan 3x)</small>
                        </div>
                    </div>
                    <div class="pricing-body">
                        <div class="p-3 bg-light rounded-3 mb-3 border border-success border-opacity-30">
                            <small class="text-muted d-block">Biaya Masuk Awal (Uang Pangkal & Sarana):</small>
                            <span class="fw-bold text-success fs-5"><?= Html::encode($getVal('biaya_mts_masuk', 'Rp 6.800.000')) ?></span>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">(Bisa dicicil 3 tahap selama 1 tahun)</small>
                        </div>
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Fasilitas & Komponen Masuk:</h6>
                        <ul class="fee-feature-list">
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Asrama santri + lemari & ranjang pribadi</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Makan 3 kali sehari menu sehat higienis</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Seragam madrasah & jubah santri (4 stel)</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Paket kitab kuning diniyah & Al-Qur'an</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Layanan pos kesehatan santri (Poskestren)</span></li>
                        </ul>
                    </div>
                    <div class="pricing-footer">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-gold-modern text-dark fw-bold w-100 btn-sm py-2">
                            <i class="fas fa-user-plus me-1"></i> Daftar MTs Sekarang
                        </a>
                    </div>
                </div>
            </div>

            <!-- 4. MA Progresif Darul Hikmah -->
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card-modern is-popular" data-fee-category="menengah pesantren">
                    <span class="badge-popular-glow">
                        <i class="fas fa-star me-1"></i> Unggulan
                    </span>
                    <div class="pricing-header">
                        <span class="badge bg-warning bg-opacity-25 text-dark fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                            <i class="fas fa-graduation-cap me-1"></i> Boarding School (Mondok)
                        </span>
                        <h4 class="fw-bold text-dark m-0">MA Progresif Darul Hikmah</h4>
                        <small class="text-muted">Persiapan Menuju PTN & Kampus Global</small>
                        <div class="mt-3">
                            <div class="price-tag text-success"><?= Html::encode($getVal('biaya_ma_spp', 'Rp 950.000')) ?> <span class="price-period">/ bulan</span></div>
                            <small class="text-dark fw-bold"><i class="fas fa-check-double text-success me-1"></i> Paket All-In (SPP + Asrama + Makan 3x)</small>
                        </div>
                    </div>
                    <div class="pricing-body">
                        <div class="p-3 bg-light rounded-3 mb-3 border border-success border-opacity-30">
                            <small class="text-muted d-block">Biaya Masuk Awal (Uang Pangkal & Lab):</small>
                            <span class="fw-bold text-success fs-5"><?= Html::encode($getVal('biaya_ma_masuk', 'Rp 7.500.000')) ?></span>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">(Bisa dicicil 3 tahap selama 1 tahun)</small>
                        </div>
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Fasilitas & Komponen Masuk:</h6>
                        <ul class="fee-feature-list">
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Asrama putra/putri terpisah ber-AC/ventilasi prima</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Makan 3 kali sehari nutrisi lengkap</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Seragam madrasah & jas almamater santri</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Bimbingan intensif sukses UTBK & beasiswa LN</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Kitab madin takhasus tafsir, hadits & fiqih</span></li>
                        </ul>
                    </div>
                    <div class="pricing-footer">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-gold-modern text-dark fw-bold w-100 btn-sm py-2">
                            <i class="fas fa-user-plus me-1"></i> Daftar MA Sekarang
                        </a>
                    </div>
                </div>
            </div>

            <!-- 5. SMK Vokasi & TI Darul Hikmah -->
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card-modern" data-fee-category="menengah pesantren">
                    <div class="pricing-header">
                        <span class="badge fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block shadow-sm" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                            <i class="fas fa-laptop-code me-1 text-primary"></i> Vokasi & TI (Boarding)
                        </span>
                        <h4 class="fw-bold text-dark m-0">SMK Vokasi & TI</h4>
                        <small class="text-muted">Siap Kerja & Berakhlak Qur'ani</small>
                        <div class="mt-3">
                            <div class="price-tag"><?= Html::encode($getVal('biaya_smk_spp', 'Rp 900.000')) ?> <span class="price-period">/ bulan</span></div>
                            <small class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i> SPP + Asrama + Makan 3x Sehari</small>
                        </div>
                    </div>
                    <div class="pricing-body">
                        <div class="p-3 bg-light rounded-3 mb-3 border">
                            <small class="text-muted d-block">Biaya Masuk Awal (Infaq Lab & Gedung):</small>
                            <span class="fw-bold text-dark fs-5"><?= Html::encode($getVal('biaya_smk_masuk', 'Rp 7.200.000')) ?></span>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">(Bisa dicicil 3x tahap pembayaran)</small>
                        </div>
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Fasilitas & Komponen Masuk:</h6>
                        <ul class="fee-feature-list">
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Akses laboratorium komputer & jaringan serat optik</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Seragam praktik bengkel/lab + seragam madrasah</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Asrama santri & makan 3 kali sehari</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Program magang industri & sertifikasi kompetensi</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Pembinaan kepesantrenan malam rutin</span></li>
                        </ul>
                    </div>
                    <div class="pricing-footer">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom w-100 btn-sm py-2">
                            <i class="fas fa-user-plus me-1"></i> Daftar SMK Sekarang
                        </a>
                    </div>
                </div>
            </div>

            <!-- 6. Santri Mukim Murni / Takhasus Saja -->
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card-modern" data-fee-category="pesantren">
                    <div class="pricing-header">
                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                            <i class="fas fa-quran me-1"></i> Takhasus Non-Formal
                        </span>
                        <h4 class="fw-bold text-dark m-0">Santri Mukim Takhasus</h4>
                        <small class="text-muted">Fokus Tahfidzul Qur'an 30 Juz & Kitab Kuning</small>
                        <div class="mt-3">
                            <div class="price-tag"><?= Html::encode($getVal('biaya_santri_spp', 'Rp 700.000')) ?> <span class="price-period">/ bulan</span></div>
                            <small class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i> Syahriyah Asrama + Makan 3x Sehari</small>
                        </div>
                    </div>
                    <div class="pricing-body">
                        <div class="p-3 bg-light rounded-3 mb-3 border">
                            <small class="text-muted d-block">Infaq Masuk Awal Pondok:</small>
                            <span class="fw-bold text-dark fs-5"><?= Html::encode($getVal('biaya_santri_masuk', 'Rp 2.500.000')) ?></span>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">(Infaq sarana & kelengkapan asrama)</small>
                        </div>
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Fasilitas & Komponen Masuk:</h6>
                        <ul class="fee-feature-list">
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Kamar asrama santri + lemari & ranjang</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Makan 3 kali sehari terjamin & higienis</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Setoran tahfidz intensif & talaqqi bersanad</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Kajian kitab kuning sorogan & bandongan</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Layanan pos kesehatan pesantren (Poskestren)</span></li>
                        </ul>
                    </div>
                    <div class="pricing-footer">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-outline-custom w-100 btn-sm py-2">
                            <i class="fas fa-user-plus me-1"></i> Daftar Santri Takhasus
                        </a>
                    </div>
                </div>
            </div>

            <!-- 7. S1 FAI UNDARIS (Mitra Kampus) -->
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card-modern" data-fee-category="tinggi">
                    <div class="pricing-header">
                        <span class="badge bg-secondary bg-opacity-10 text-secondary fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                            <i class="fas fa-university me-1"></i> Pendidikan Tinggi (Strata-1)
                        </span>
                        <h4 class="fw-bold text-dark m-0">S1 FAI UNDARIS</h4>
                        <small class="text-muted">Fakultas Agama Islam Terakreditasi</small>
                        <div class="mt-3">
                            <div class="price-tag"><?= Html::encode($getVal('biaya_kuliah_spp', 'Rp 2.400.000')) ?> <span class="price-period">/ semester</span></div>
                            <small class="text-muted"><i class="fas fa-calculator me-1"></i> Setara ~Rp 400.000 per bulan</small>
                        </div>
                    </div>
                    <div class="pricing-body">
                        <div class="p-3 bg-light rounded-3 mb-3 border">
                            <small class="text-muted d-block">Registrasi Awal & Kemahasiswaan:</small>
                            <span class="fw-bold text-dark fs-5"><?= Html::encode($getVal('biaya_kuliah_masuk', 'Rp 2.000.000')) ?></span>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">(Jas almamater, orientasi & KTM)</small>
                        </div>
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Fasilitas & Layanan Kuliah:</h6>
                        <ul class="fee-feature-list">
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Perkuliahan terpadu berbasis riset & syariah</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Jas almamater resmi & kartu mahasiswa digital</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Akses perpustakaan & jurnal ilmiah bereputasi</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Peluang beasiswa kuliah bagi santri berprestasi</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Opsi mondok di pesantren sambil kuliah</span></li>
                        </ul>
                    </div>
                    <div class="pricing-footer">
                        <a href="<?= Url::to(['/site/unit', 'slug' => 's1']) ?>" class="btn btn-outline-custom w-100 btn-sm py-2">
                            <i class="fas fa-info-circle me-1"></i> Informasi S1 Lengkap
                        </a>
                    </div>
                </div>
            </div>

            <!-- 8. S2 FAI UNDARIS (Pascasarjana Magister) -->
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card-modern" data-fee-category="tinggi">
                    <div class="pricing-header">
                        <span class="badge bg-secondary bg-opacity-10 text-secondary fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                            <i class="fas fa-award me-1"></i> Pascasarjana (Magister)
                        </span>
                        <h4 class="fw-bold text-dark m-0">S2 FAI UNDARIS</h4>
                        <small class="text-muted">Magister Pendidikan Agama Islam</small>
                        <div class="mt-3">
                            <div class="price-tag">Rp 4.500.000 <span class="price-period">/ semester</span></div>
                            <small class="text-muted"><i class="fas fa-clock me-1"></i> Jadwal Kuliah Fleksibel (Weekend/Hybrid)</small>
                        </div>
                    </div>
                    <div class="pricing-body">
                        <div class="p-3 bg-light rounded-3 mb-3 border">
                            <small class="text-muted d-block">Pendaftaran & Matrikulasi Awal:</small>
                            <span class="fw-bold text-dark fs-5">Rp 4.000.000</span>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">(Matrikulasi ilmu kependidikan Islam)</small>
                        </div>
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">Fasilitas & Layanan Magister:</h6>
                        <ul class="fee-feature-list">
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Dosen bergelar Guru Besar (Profesor) & Doktor</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Bimbingan intensif publikasi jurnal Sinta/Scopus</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Fasilitas ruang kuliah pascasarjana representatif</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Akses jaringan riset pendidikan Islam nasional</span></li>
                            <li><i class="fas fa-check-circle fee-feature-icon"></i> <span>Konsultasi tesis terstruktur hingga wisuda</span></li>
                        </ul>
                    </div>
                    <div class="pricing-footer">
                        <a href="<?= Url::to(['/site/unit', 'slug' => 's2']) ?>" class="btn btn-outline-custom w-100 btn-sm py-2">
                            <i class="fas fa-info-circle me-1"></i> Informasi S2 Lengkap
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ==========================================================================
     3. 🌟 TABEL KOMPARASI & TRANSPARANSI LENGKAP 🌟
     ========================================================================== -->
<section class="py-5 bg-light border-top border-bottom" id="tabel-komparasi">
    <div class="container-xl py-2">
        <div class="text-center max-w-700 mx-auto mb-4 section-header">
            <span class="badge-gold-modern mb-2">
                <i class="fas fa-table me-1"></i> Matriks Perbandingan
            </span>
            <h3 class="fw-bold text-heading">Tabel Komparasi Biaya Semua Jenjang</h3>
            <p class="text-muted small">
                Ringkasan komprehensif biaya masuk awal dan kewajiban iuran bulanan untuk seluruh jenjang di bawah naungan Pondok Pesantren Darul Hikmah Kyai Abdan.
            </p>
        </div>

<style>
/* 🌟 TABEL KOMPARASI BIAYA: HIGH CONTRAST & PREMIUM STYLING 🌟 */
.table-fee-modern {
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
    margin-bottom: 0;
    font-size: 0.92rem;
    color: #1e293b !important;
}
.table-fee-modern thead tr {
    background: linear-gradient(135deg, #064e29 0%, #0d5c3a 100%) !important;
}
.table-fee-modern thead th {
    background-color: #064e29 !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 0.88rem !important;
    letter-spacing: 0.3px;
    padding: 16px 14px !important;
    border: none !important;
    vertical-align: middle;
    text-transform: uppercase;
}
.table-fee-modern tbody tr {
    transition: background-color 0.15s ease;
    background-color: #ffffff;
}
.table-fee-modern tbody tr:nth-child(even) {
    background-color: #f8fafc !important;
}
.table-fee-modern tbody tr:hover {
    background-color: #f0fdf4 !important;
}
.table-fee-modern tbody td {
    padding: 14px 14px !important;
    vertical-align: middle !important;
    border-top: 1px solid #e2e8f0 !important;
    border-bottom: none !important;
    color: #334155 !important;
}
.table-fee-modern .row-highlight {
    background-color: #f0fdf4 !important;
    border-left: 4px solid #10b981;
}
.table-fee-modern .cell-fee {
    font-weight: 600;
    color: #0f172a !important;
}
.table-fee-modern .cell-spp {
    font-weight: 700;
    color: #047857 !important;
    font-size: 0.96rem;
}
/* Pill badges with high contrast */
.pill-sistem {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.2px;
}
.pill-sistem-fullday {
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
}
.pill-sistem-boarding {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde68a;
}
.pill-sistem-pesantren {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}
.pill-sistem-kuliah {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
}
.pill-cicilan {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.78rem;
    font-weight: 700;
}
.pill-cicilan-3x {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #86efac;
}
.pill-cicilan-2x {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
}
</style>

        <div class="d-flex d-lg-none align-items-center justify-content-end text-muted small mb-2 px-1">
            <i class="fas fa-arrows-left-right text-success me-1" aria-hidden="true"></i> Geser tabel ke samping untuk melihat seluruh rincian
        </div>
        <div class="table-responsive table-fee-wrap shadow-sm rounded-4 border bg-white" tabindex="0" role="region" aria-label="Tabel Perbandingan Biaya Pendidikan Antar Jenjang">
            <table class="table-fee-modern table m-0">
                <thead>
                    <tr>
                        <th>Jenjang Pendidikan</th>
                        <th>Sistem Belajar</th>
                        <th>Infaq Gedung / Masuk</th>
                        <th>Seragam (4 Stel)</th>
                        <th>Kitab & Buku</th>
                        <th>Iuran Bulanan (SPP + Asrama)</th>
                        <th>Status Cicilan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold text-dark">
                            <i class="fas fa-shapes text-success me-2"></i> PAUD Qu ABC Elrahma
                        </td>
                        <td><span class="pill-sistem pill-sistem-fullday">Full Day</span></td>
                        <td><span class="cell-fee">Rp 1.400.000</span></td>
                        <td><span class="cell-fee">Rp 450.000</span></td>
                        <td><span class="cell-fee">Rp 350.000</span></td>
                        <td><span class="cell-spp">Rp 250.000 / bln</span></td>
                        <td><span class="pill-cicilan pill-cicilan-2x">Bisa 2x</span></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-dark">
                            <i class="fas fa-book-reader text-primary me-2"></i> MI Al-Qur'an
                        </td>
                        <td><span class="pill-sistem pill-sistem-fullday">Full Day</span></td>
                        <td><span class="cell-fee">Rp 2.800.000</span></td>
                        <td><span class="cell-fee">Rp 750.000</span></td>
                        <td><span class="cell-fee">Rp 650.000</span></td>
                        <td><span class="cell-spp">Rp 350.000 / bln</span></td>
                        <td><span class="pill-cicilan pill-cicilan-3x"><i class="fas fa-check-circle me-1"></i> Bisa 3x</span></td>
                    </tr>
                    <tr class="row-highlight">
                        <td class="fw-bold text-dark">
                            <i class="fas fa-mosque text-success me-2"></i> MTs YASPI Pakis
                        </td>
                        <td><span class="pill-sistem pill-sistem-boarding"><i class="fas fa-bed me-1"></i> Boarding (Mondok)</span></td>
                        <td><span class="cell-fee">Rp 4.500.000</span></td>
                        <td><span class="cell-fee">Rp 850.000</span></td>
                        <td><span class="cell-fee">Rp 750.000</span></td>
                        <td><span class="cell-spp">Rp 850.000 / bln*</span></td>
                        <td><span class="pill-cicilan pill-cicilan-3x"><i class="fas fa-check-circle me-1"></i> Bisa 3x Cicilan</span></td>
                    </tr>
                    <tr class="row-highlight">
                        <td class="fw-bold text-dark">
                            <i class="fas fa-graduation-cap text-success me-2"></i> MA Progresif
                        </td>
                        <td><span class="pill-sistem pill-sistem-boarding"><i class="fas fa-bed me-1"></i> Boarding (Mondok)</span></td>
                        <td><span class="cell-fee">Rp 5.000.000</span></td>
                        <td><span class="cell-fee">Rp 950.000</span></td>
                        <td><span class="cell-fee">Rp 850.000</span></td>
                        <td><span class="cell-spp">Rp 950.000 / bln*</span></td>
                        <td><span class="pill-cicilan pill-cicilan-3x"><i class="fas fa-check-circle me-1"></i> Bisa 3x Cicilan</span></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-dark">
                            <i class="fas fa-laptop-code text-info me-2"></i> SMK Vokasi & TI
                        </td>
                        <td><span class="pill-sistem pill-sistem-boarding"><i class="fas fa-bed me-1"></i> Boarding (Mondok)</span></td>
                        <td><span class="cell-fee">Rp 4.800.000</span></td>
                        <td><span class="cell-fee">Rp 950.000</span></td>
                        <td><span class="cell-fee">Rp 750.000</span></td>
                        <td><span class="cell-spp">Rp 900.000 / bln*</span></td>
                        <td><span class="pill-cicilan pill-cicilan-3x"><i class="fas fa-check-circle me-1"></i> Bisa 3x Cicilan</span></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-dark">
                            <i class="fas fa-quran text-success me-2"></i> Santri Mukim Takhasus
                        </td>
                        <td><span class="pill-sistem pill-sistem-pesantren">Pesantren Saja</span></td>
                        <td><span class="cell-fee">Rp 2.500.000</span></td>
                        <td><span class="cell-fee">Rp 500.000</span></td>
                        <td><span class="cell-fee">Rp 600.000</span></td>
                        <td><span class="cell-spp">Rp 700.000 / bln*</span></td>
                        <td><span class="pill-cicilan pill-cicilan-2x">Bisa 2x</span></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-dark">
                            <i class="fas fa-university text-secondary me-2"></i> S1 FAI UNDARIS
                        </td>
                        <td><span class="pill-sistem pill-sistem-kuliah">Kuliah Reguler/Karyawan</span></td>
                        <td><span class="cell-fee">Rp 2.000.000</span></td>
                        <td><span class="cell-fee">Rp 500.000 (Jas)</span></td>
                        <td><span class="cell-fee">-</span></td>
                        <td><span class="cell-spp">Rp 2.400.000 / smt</span></td>
                        <td><span class="pill-cicilan pill-cicilan-2x">Per Semester</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="mt-2 text-muted small">
            <em>*Catatan: Iuran bulanan jenjang Boarding (MTs, MA, SMK, dan Santri Mukim) sudah meliputi SPP madrasah, asrama santri, makan 3x sehari, bimbingan ustadz 24 jam, dan pos kesehatan pesantren.</em>
        </div>
    </div>
</section>

<!-- ==========================================================================
     4. 🌟 SKEMA PEMBAYARAN BERTAHAP (CICILAN UANG PANGKAL) 🌟
     ========================================================================== -->
<section class="py-5 bg-white" id="skema-cicilan">
    <div class="container-xl py-2">
        <div class="text-center max-w-700 mx-auto mb-5 section-header">
            <span class="badge-gold-modern mb-2">
                <i class="fas fa-calendar-alt me-1"></i> Fleksibilitas Wali Santri
            </span>
            <h3 class="fw-bold text-heading">Tahapan Pembayaran Uang Pangkal</h3>
            <p class="text-muted">
                Untuk meringankan wali santri, Biaya Masuk Awal (Uang Pangkal/Gedung) dapat diangsur dalam 3 tahapan cicilan resmi.
            </p>
        </div>

        <div class="row g-4">
            <!-- Tahap 1 -->
            <div class="col-md-4">
                <div class="step-installment-card">
                    <div class="step-installment-num">01</div>
                    <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1 rounded mb-2 d-inline-block small">
                        <?= Html::encode($getVal('biaya_cicilan_1_badge', 'Saat Daftar Ulang')) ?>
                    </span>
                    <h5 class="fw-bold text-dark"><?= Html::encode($getVal('biaya_cicilan_1_judul', 'Tahap Pertama (50%)')) ?></h5>
                    <p class="text-muted small" style="line-height: 1.7;">
                        <?= Html::encode($getVal('biaya_cicilan_1_desc', 'Dibayarkan saat konfirmasi penerimaan santri baru setelah dinyatakan lulus seleksi berkas & wawancara. Sudah mencakup seragam dan kitab 1 tahun.')) ?>
                    </p>
                    <div class="p-2 bg-light rounded text-center small fw-semibold text-dark">
                        <?= Html::encode($getVal('biaya_cicilan_1_batas', 'Batas: Maksimal 14 hari pasca kelulusan')) ?>
                    </div>
                </div>
            </div>

            <!-- Tahap 2 -->
            <div class="col-md-4">
                <div class="step-installment-card">
                    <div class="step-installment-num">02</div>
                    <span class="badge bg-warning bg-opacity-25 text-dark fw-bold px-2 py-1 rounded mb-2 d-inline-block small">
                        <?= Html::encode($getVal('biaya_cicilan_2_badge', 'Bulan ke-3 Pembelajaran')) ?>
                    </span>
                    <h5 class="fw-bold text-dark"><?= Html::encode($getVal('biaya_cicilan_2_judul', 'Tahap Kedua (25%)')) ?></h5>
                    <p class="text-muted small" style="line-height: 1.7;">
                        <?= Html::encode($getVal('biaya_cicilan_2_desc', 'Dibayarkan pada pertengahan semester ganjil (bulan September/Oktober) melalui Virtual Account santri tanpa bunga atau denda.')) ?>
                    </p>
                    <div class="p-2 bg-light rounded text-center small fw-semibold text-dark">
                        <?= Html::encode($getVal('biaya_cicilan_2_batas', 'Batas: Pertengahan Semester Ganjil')) ?>
                    </div>
                </div>
            </div>

            <!-- Tahap 3 -->
            <div class="col-md-4">
                <div class="step-installment-card">
                    <div class="step-installment-num">03</div>
                    <span class="badge fw-bold px-2 py-1 rounded mb-2 d-inline-block small shadow-sm" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                        <?= Html::encode($getVal('biaya_cicilan_3_badge', 'Bulan ke-6 Pembelajaran')) ?>
                    </span>
                    <h5 class="fw-bold text-dark"><?= Html::encode($getVal('biaya_cicilan_3_judul', 'Tahap Ketiga (25%)')) ?></h5>
                    <p class="text-muted small" style="line-height: 1.7;">
                        <?= Html::encode($getVal('biaya_cicilan_3_desc', 'Pelunasan sisa uang pangkal sebelum pelaksanaan Asesmen Akhir Semester Genap. Santri menerima kwitansi pelunasan sah dari yayasan.')) ?>
                    </p>
                    <div class="p-2 bg-light rounded text-center small fw-semibold text-dark">
                        <?= Html::encode($getVal('biaya_cicilan_3_batas', 'Batas: Awal Semester Genap (Januari)')) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     5. 🌟 REKENING RESMI & PETUNJUK PEMBAYARAN 🌟
     ========================================================================== -->
<section class="py-4 bg-white border-top">
    <div class="container-xl">
        <div class="p-4 p-md-5 rounded-4 shadow-sm border border-success border-opacity-25" style="background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill mb-2">
                        <i class="fas fa-university me-1"></i> Rekening Resmi Yayasan
                    </span>
                    <h4 class="fw-bold text-dark mb-1"><?= Html::encode($getVal('bank_nama', 'Bank Syariah Indonesia (BSI)')) ?></h4>
                    <div class="d-flex align-items-center gap-3 my-3">
                        <span class="fs-3 fw-extrabold text-success font-monospace"><?= Html::encode($getVal('bank_rekening', '7182930495')) ?></span>
                    </div>
                    <p class="text-dark fw-semibold mb-2">
                        a.n. <?= Html::encode($getVal('bank_atas_nama', 'YAYASAN PONDOK PESANTREN DARUL HIKMAH')) ?>
                    </p>
                    <p class="text-muted small m-0">
                        <i class="fas fa-info-circle text-success me-1"></i> <?= Html::encode($getVal('bank_instruksi', 'Harap cantumkan Nama Santri dan Jenjang pada berita transfer, lalu kirim bukti transfer ke WhatsApp Bendahara Pesantren.')) ?>
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <a href="https://wa.me/<?= Html::encode($getVal('biaya_wa_konsultasi', '6285727221118')) ?>?text=Assalamu'alaikum%20Bendahara%20Pesantren,%20saya%20ingin%20konfirmasi%20pembayaran" 
                       target="_blank" 
                       class="btn btn-success fw-bold px-4 py-3 rounded-pill shadow-sm">
                        <i class="fab fa-whatsapp me-2"></i> Konfirmasi Transfer via WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     6. 🌟 PROGRAM BEASISWA & KERINGANAN BIAYA 🌟
     ========================================================================== -->
<section class="py-5 bg-light border-top" id="beasiswa">
    <div class="container-xl py-3">
        <div class="text-center max-w-700 mx-auto mb-5 section-header">
            <span class="badge-gold-modern mb-2">
                <i class="fas fa-gift me-1"></i> Bantuan & Apresiasi Prestasi
            </span>
            <h3 class="fw-bold text-heading">Program Beasiswa & Keringanan Biaya</h3>
            <p class="text-muted">
                Pondok Pesantren Darul Hikmah Kyai Abdan memastikan bahwa santri berprestasi dan santri yatim tetap mendapatkan akses pendidikan terbaik tanpa terhalang kendala biaya.
            </p>
        </div>

        <div class="row g-4">
            <!-- Beasiswa 1: Tahfidz -->
            <div class="col-md-6 col-lg-3">
                <div class="beasiswa-card">
                    <span class="beasiswa-badge">
                        <i class="fas fa-quran me-1"></i> Beasiswa Tahfidz
                    </span>
                    <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('beasiswa_tahfidz_judul', 'Beasiswa Khusus Penghafal Al-Qur\'an')) ?></h5>
                    <p class="text-white-50 small mb-3" style="line-height: 1.7;">
                        <?= Html::encode($getVal('beasiswa_tahfidz_desc', 'Keringanan uang gedung hingga 100% bagi santri yang memiliki hafalan mutqin minimal 5 Juz bersertifikat saat tes masuk.')) ?>
                    </p>
                    <div class="border-top border-white border-opacity-10 pt-3">
                        <small class="text-warning fw-semibold"><i class="fas fa-award me-1"></i> Diskon 50% - 100%</small>
                    </div>
                </div>
            </div>

            <!-- Beasiswa 2: Prestasi Akademik -->
            <div class="col-md-6 col-lg-3">
                <div class="beasiswa-card">
                    <span class="beasiswa-badge">
                        <i class="fas fa-trophy me-1"></i> Beasiswa Prestasi
                    </span>
                    <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('beasiswa_prestasi_judul', 'Beasiswa Prestasi Sains & Seni')) ?></h5>
                    <p class="text-white-50 small mb-3" style="line-height: 1.7;">
                        <?= Html::encode($getVal('beasiswa_prestasi_desc', 'Potongan biaya SPP pendidikan bagi santri peraih medali juara 1-3 OSN, KSM, atau MTQ tingkat kabupaten/provinsi.')) ?>
                    </p>
                    <div class="border-top border-white border-opacity-10 pt-3">
                        <small class="text-warning fw-semibold"><i class="fas fa-award me-1"></i> Potongan Prestasi</small>
                    </div>
                </div>
            </div>

            <!-- Beasiswa 3: Yatim & Dhuafa -->
            <div class="col-md-6 col-lg-3">
                <div class="beasiswa-card">
                    <span class="beasiswa-badge">
                        <i class="fas fa-hands-helping me-1"></i> LAZIS Darul Hikmah
                    </span>
                    <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('beasiswa_yatim_judul', 'Beasiswa Peduli Dhuafa & Yatim')) ?></h5>
                    <p class="text-white-50 small mb-3" style="line-height: 1.7;">
                        <?= Html::encode($getVal('beasiswa_yatim_desc', 'Bantuan pendidikan penuh dari Unit Pengelola Zakat (UPZ) Pesantren bagi santri yatim berprestasi.')) ?>
                    </p>
                    <div class="border-top border-white border-opacity-10 pt-3">
                        <small class="text-warning fw-semibold"><i class="fas fa-award me-1"></i> Subsidi Penuh</small>
                    </div>
                </div>
            </div>

            <!-- Beasiswa 4: Saudara Kandung -->
            <div class="col-md-6 col-lg-3">
                <div class="beasiswa-card">
                    <span class="beasiswa-badge">
                        <i class="fas fa-users me-1"></i> Program Keluarga
                    </span>
                    <h5 class="fw-bold text-white mb-2"><?= Html::encode($getVal('beasiswa_saudara_judul', 'Diskon Saudara Kandung')) ?></h5>
                    <p class="text-white-50 small mb-3" style="line-height: 1.7;">
                        <?= Html::encode($getVal('beasiswa_saudara_desc', 'Keluarga yang mendaftarkan 2 atau lebih putra-putrinya secara bersamaan mendapatkan potongan 15% dari Uang Pangkal untuk santri kedua dan seterusnya.')) ?>
                    </p>
                    <div class="border-top border-white border-opacity-10 pt-3">
                        <small class="text-warning fw-semibold"><i class="fas fa-award me-1"></i> <?= Html::encode($getVal('beasiswa_saudara_diskon', 'Diskon Infaq 15%')) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     6. 🌟 FAQ BIAYA PENDIDIKAN & KEPESANTRENAN 🌟
     ========================================================================== -->
<section class="py-5 bg-white" id="faq-biaya">
    <div class="container-xl py-3">
        <div class="text-center max-w-700 mx-auto mb-5 section-header">
            <span class="badge-gold-modern mb-2">
                <i class="fas fa-question-circle me-1"></i> Tanya Jawab
            </span>
            <h3 class="fw-bold text-heading">Pertanyaan Seputar Biaya Pendidikan</h3>
            <p class="text-muted">Jawaban atas pertanyaan yang paling sering diajukan oleh calon wali santri.</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="accordion accordion-modern" id="faqBiayaAccordion">
                    
                    <!-- FAQ 1 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingOne">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne" aria-expanded="true" aria-controls="faqOne">
                                <i class="fas fa-question-circle text-success me-2"></i> <?= Html::encode($getVal('biaya_faq_1_tanya', 'Apakah ada biaya tambahan lain di luar yang tercantum di atas?')) ?>
                            </button>
                        </h2>
                        <div id="faqOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#faqBiayaAccordion">
                            <div class="accordion-body">
                                <?= nl2br(Html::encode($getVal('biaya_faq_1_jawab', 'Tidak ada. Pondok Pesantren Darul Hikmah Kyai Abdan menerapkan prinsip transparansi penuh. Biaya yang tercantum sudah meliputi seragam, kitab kurikulum, ujian semester, asrama santri, makan 3 kali sehari, dan layanan kesehatan klinik. Biaya di luar paket hanyalah uang saku santri pribadi dan laundry mandiri (jika santri memilih layanan laundry kiloan mitra).'))) ?>
                            </div>
                        </div>
                    </div>

                    <!-- FAQ 2 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingTwo">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo" aria-expanded="false" aria-controls="faqTwo">
                                <i class="fas fa-question-circle text-success me-2"></i> <?= Html::encode($getVal('biaya_faq_2_tanya', 'Bagaimana mekanisme pengajuan cicilan Uang Pangkal?')) ?>
                            </button>
                        </h2>
                        <div id="faqTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#faqBiayaAccordion">
                            <div class="accordion-body">
                                <?= nl2br(Html::encode($getVal('biaya_faq_2_jawab', 'Wali santri cukup menandatangani lembar komitmen pembayaran saat registrasi ulang secara online atau di kantor sekretariat PPDB. Pembayaran tahap 1 (50%) dibayarkan saat daftar ulang, sedangkan tahap 2 dan 3 akan dijadwalkan otomatis melalui nomor Virtual Account masing-masing santri.'))) ?>
                            </div>
                        </div>
                    </div>

                    <!-- FAQ 3 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingThree">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree" aria-expanded="false" aria-controls="faqThree">
                                <i class="fas fa-question-circle text-success me-2"></i> <?= Html::encode($getVal('biaya_faq_3_tanya', 'Apa saja metode pembayaran yang didukung?')) ?>
                            </button>
                        </h2>
                        <div id="faqThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#faqBiayaAccordion">
                            <div class="accordion-body">
                                <?= nl2br(Html::encode($getVal('biaya_faq_3_jawab', 'Kami menyediakan pembayaran modern menggunakan Virtual Account (VA) Bank Syariah Indonesia (BSI), Bank BRI, dan Bank Mandiri. Wali santri dapat membayar via Mobile Banking, ATM, Internet Banking, atau setor tunai di kantor bendahara pesantren.'))) ?>
                            </div>
                        </div>
                    </div>

                    <!-- FAQ 4 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingFour">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFour" aria-expanded="false" aria-controls="faqFour">
                                <i class="fas fa-question-circle text-success me-2"></i> <?= Html::encode($getVal('biaya_faq_4_tanya', 'Bagaimana cara mengajukan beasiswa Tahfidz atau Dhuafa?')) ?>
                            </button>
                        </h2>
                        <div id="faqFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#faqBiayaAccordion">
                            <div class="accordion-body">
                                <?= nl2br(Html::encode($getVal('biaya_faq_4_jawab', 'Saat mengisi formulir PPDB online di website ini, centang opsi "Mengajukan Beasiswa" dan unggah dokumen pendukung (syahadah tahfidz, piagam juara, atau Surat Keterangan Tidak Mampu dari kelurahan). Panitia seleksi beasiswa akan mengundang calon santri untuk uji tahfidz / verifikasi faktual.'))) ?>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     7. 🌟 CTA FOOTER BANNER: KONSULTASI BIAYA & DAFTAR PPDB 🌟
     ========================================================================== -->
<section class="py-5 bg-light">
    <div class="container-xl">
        <div class="cta-ppdb-card text-center p-5">
            <span class="badge-gold-modern mb-3 d-inline-block">
                <i class="fas fa-clock me-1"></i> Kuota Terbatas TA 2026/2027
            </span>
            <h2 class="display-6 fw-bold text-white mb-3">
                Siap Menjadi Bagian dari Darul Hikmah Kyai Abdan?
            </h2>
            <p class="text-white-50 lead max-w-700 mx-auto mb-4" style="font-size: 1.05rem; line-height: 1.8;">
                Daftarkan putra-putri Anda sekarang atau hubungi bagian keuangan kami jika membutuhkan simulasi cicilan dan bantuan beasiswa.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-gold-modern text-dark fw-bold btn-lg px-4 py-3">
                    <i class="fas fa-edit me-2"></i> Isi Formulir PPDB Online
                </a>
                <a href="https://wa.me/<?= Html::encode($getVal('biaya_wa_konsultasi', '6285727221118')) ?>?text=Assalamu'alaikum%20Admin%20Keuangan,%20saya%20ingin%20konsultasi%20skema%20biaya%20pendidikan" 
                   target="_blank" 
                   class="btn btn-glass-hero btn-lg px-4 py-3">
                    <i class="fab fa-whatsapp me-2 text-success"></i> WhatsApp Bendahara Pesantren
                </a>
            </div>
        </div>
    </div>
</section>
