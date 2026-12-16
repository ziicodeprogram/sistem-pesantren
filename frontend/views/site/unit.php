<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $data['nama'] . ' - Darul Hikmah Kyai Abdan';

$biaya = $data['biaya'] ?? [
    'uang_masuk' => 'Rp 4.500.000',
    'spp' => 'Rp 350.000',
    'periode_spp' => 'bulan',
    'tipe' => 'Biaya Terpadu',
    'cicilan' => 'Dapat diangsur 3x tahapan pembayaran',
    'komponen' => ['Infaq Pengembangan Sarana', 'Seragam Lengkap 4 Stel', 'Buku Paket & Kitab 1 Tahun', 'Kegiatan & Ujian Santri'],
    'beasiswa' => 'Tersedia program beasiswa tahfidz & subsidi LAZIS Darul Hikmah'
];
?>

<!-- 🌟 SUBPAGE HERO: DETAIL UNIT PENDIDIKAN 🌟 -->
<section class="subpage-hero pattern-islamic-dark position-relative" style="background-image: linear-gradient(135deg, rgba(2, 35, 20, 0.95) 0%, rgba(8, 116, 67, 0.88) 100%), url('<?= $data['img'] ?>'); background-size: cover; background-position: center;">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 m-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::home() ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= Url::to(['/site/pendidikan']) ?>" class="text-white-50 text-decoration-none">Pendidikan</a></li>
                <li class="breadcrumb-item text-warning fw-semibold active" aria-current="page"><?= Html::encode($data['nama']) ?></li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge-gold-modern mb-3">
                    <i class="fas fa-graduation-cap me-1"></i> <?= Html::encode($data['jenjang']) ?>
                </span>
                <h1 class="display-4 fw-extrabold text-white mb-3" style="line-height: 1.2;">
                    <?= Html::encode($data['nama']) ?>
                </h1>
                <p class="text-white-50 lead mb-4 pe-lg-5" style="font-size: 1.15rem; line-height: 1.8; font-style: italic;">
                    "<?= Html::encode($data['tagline']) ?>"
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-gold-custom">
                        <i class="fas fa-user-plus me-1"></i> Daftar Unit Ini
                    </a>
                    <a href="#biaya-unit" class="btn btn-glass-hero">
                        <i class="fas fa-hand-holding-usd me-1 text-warning"></i> Rincian Biaya
                    </a>
                    <a href="#profil-unit" class="btn btn-glass-hero">
                        <i class="fas fa-compass me-1"></i> Profil Program
                    </a>
                </div>
            </div>

            <div class="col-lg-4 d-none d-lg-block text-end">
                <div class="p-4 rounded-4 shadow-xl border border-white border-opacity-20 d-inline-block text-start" 
                     style="background: rgba(255,255,255,0.12); backdrop-filter: blur(16px); max-width: 320px;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fas fa-user-tie fa-lg"></i>
                        </div>
                        <div>
                            <small class="text-warning d-block">Kepala Madrasah / Pimpinan</small>
                            <span class="fw-bold text-white small"><?= Html::encode($data['kepala_sekolah']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     1. 🌟 SELAYANG PANDANG & KEPALA SEKOLAH 🌟
     ========================================================================== -->
<section id="profil-unit" class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge-pill-modern mb-2"><i class="fas fa-info-circle me-1"></i> Selayang Pandang</span>
                <h2 class="section-title mb-4">Pendidikan Beradab & Berkualitas Tinggi</h2>
                <p class="text-body lead mb-4" style="font-size: 1.1rem; line-height: 1.8;">
                    <?= Html::encode($data['desc']) ?>
                </p>
                <div class="d-flex gap-3">
                    <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom">
                        Daftar PPDB Online <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                    <a href="https://wa.me/6285727221118?text=Assalamu'alaikum%20Admin,%20saya%20ingin%20tanya%20seputar%20<?= urlencode($data['nama']) ?>" 
                       target="_blank" 
                       class="btn btn-outline-custom">
                        <i class="fab fa-whatsapp me-1 text-success"></i> Konsultasi
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card-bento p-4 p-md-5 text-center shadow-md border-top border-4 border-success">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 72px; height: 72px;">
                        <i class="fas fa-user-tie fa-2x"></i>
                    </div>
                    <small class="text-muted text-uppercase fw-bold d-block mb-1">Kepala Madrasah / Pimpinan Unit</small>
                    <h4 class="fw-bold text-heading mb-2"><?= Html::encode($data['kepala_sekolah']) ?></h4>
                    <hr class="my-3 mx-auto" style="width: 50px; border-top: 3px solid var(--emerald-500);">
                    <p class="text-muted small m-0" style="line-height: 1.6;">
                        Berkomitmen mendampingi perkembangan akademik, akhlakul karimah, dan potensi bakat minat peserta didik secara berkesinambungan.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. 🌟 VISI & MISI UNIT 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--mint-soft);">
    <div class="container-xl py-lg-4">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card-bento h-100 p-4 p-md-5 bg-white shadow-sm border-start border-4 border-success">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mb-3" style="width: 48px; height: 48px;">
                        <i class="fas fa-eye fa-lg"></i>
                    </div>
                    <span class="badge-pill-modern mb-2">Visi Unit</span>
                    <h4 class="fw-bold text-heading mb-3">Visi Pendidikan</h4>
                    <p class="text-muted fst-italic mb-0" style="font-size: 1.05rem; line-height: 1.8;">
                        "<?= Html::encode($data['visi']) ?>"
                    </p>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card-bento h-100 p-4 p-md-5 bg-white shadow-sm border-start border-4 border-warning">
                    <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center mb-3" style="width: 48px; height: 48px;">
                        <i class="fas fa-bullseye fa-lg"></i>
                    </div>
                    <span class="badge-gold-modern mb-2">Misi Unit</span>
                    <h4 class="fw-bold text-heading mb-3">Misi Pembelajaran</h4>
                    <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                        <?php foreach ($data['misi'] as $misi): ?>
                            <li class="d-flex align-items-start gap-2">
                                <i class="fas fa-check-circle text-success mt-1"></i>
                                <span class="text-muted small" style="line-height: 1.7;"><?= Html::encode($misi) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     3. 🌟 PROGRAM UNGGULAN UNIT 🌟
     ========================================================================== -->
<section class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center">
            <span class="section-tag"><i class="fas fa-star me-1"></i> Nilai Unggul</span>
            <h2 class="section-title">Program Unggulan <?= Html::encode($data['nama']) ?></h2>
            <p class="section-desc">Rancangan kurikulum khas yang membedakan kualitas output lulusan kami.</p>
        </div>

        <div class="row g-4 justify-content-center">
            <?php foreach ($data['program_unggulan'] as $index => $program): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card-bento h-100 p-4 text-center border-top border-4 border-success">
                        <div class="unit-icon-box mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                            <i class="fas <?= $program['icon'] ?>"></i>
                        </div>
                        <h5 class="fw-bold text-heading mb-2"><?= Html::encode($program['title']) ?></h5>
                        <p class="text-muted small m-0" style="line-height: 1.6;"><?= Html::encode($program['desc']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==========================================================================
     🌟 4. RINCIAN BIAYA PENDIDIKAN UNIT INI 🌟
     ========================================================================== -->
<section id="biaya-unit" class="py-5 bg-white border-top border-bottom">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center mb-5">
            <span class="badge-gold-modern mb-2">
                <i class="fas fa-hand-holding-usd me-1"></i> Transparansi Pembiayaan
            </span>
            <h2 class="section-title">
                Rincian Biaya Pendidikan <?= Html::encode($data['nama']) ?>
            </h2>
            <p class="section-desc max-w-700 mx-auto">
                Investasi terbaik untuk pembinaan karakter, keilmuan dan akhlak mulia ananda. Biaya transparan tanpa pungutan terselubung.
            </p>
        </div>

        <div class="row g-4 align-items-stretch">
            <!-- Kolom 1: Ringkasan Uang Masuk & SPP Bulanan -->
            <div class="col-lg-5">
                <div class="card-bento h-100 p-4 p-md-5 bg-light border border-success border-opacity-30 shadow-sm d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="badge bg-success bg-opacity-15 text-success fw-bold px-3 py-1 rounded-pill small">
                                TA 2026 / 2027
                            </span>
                            <small class="text-muted"><i class="fas fa-shield-alt text-success me-1"></i> Biaya Resmi Yayasan</small>
                        </div>

                        <!-- Biaya Masuk Awal -->
                        <div class="p-3 bg-white rounded-3 border mb-3 shadow-xs">
                            <small class="text-muted fw-bold d-block text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.05em;">Biaya Masuk Awal (Uang Pangkal / Infaq Gedung):</small>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <span class="fs-2 fw-extrabold text-success"><?= Html::encode($biaya['uang_masuk']) ?></span>
                            </div>
                            <small class="text-muted d-block mt-1"><i class="fas fa-calendar-check text-success me-1"></i> <?= Html::encode($biaya['cicilan']) ?></small>
                        </div>

                        <!-- SPP / Iuran Bulanan -->
                        <div class="p-3 bg-white rounded-3 border mb-3 shadow-xs">
                            <small class="text-muted fw-bold d-block text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.05em;">Iuran Bulanan (SPP / Syahriyah):</small>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <span class="fs-2 fw-extrabold text-heading"><?= Html::encode($biaya['spp']) ?></span>
                                <span class="text-muted small">/ <?= Html::encode($biaya['periode_spp'] ?? 'bulan') ?></span>
                            </div>
                            <small class="text-success fw-semibold d-block mt-1"><i class="fas fa-check-double me-1"></i> <?= Html::encode($biaya['tipe']) ?></small>
                        </div>
                    </div>

                    <!-- Tombol Aksi Langsung -->
                    <div class="pt-3 border-top mt-2">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom w-100 py-2 mb-2">
                            <i class="fas fa-user-plus me-1"></i> Daftar <?= Html::encode($data['nama']) ?> Sekarang
                        </a>
                        <div class="d-flex gap-2">
                            <a href="<?= Url::to(['/site/biaya']) ?>" class="btn btn-outline-custom w-50 btn-sm py-2">
                                <i class="fas fa-table me-1"></i> Semua Biaya
                            </a>
                            <a href="https://wa.me/6285727221118?text=Assalamu'alaikum%20Admin%20Keuangan,%20saya%20ingin%20tanya%20rincian%20biaya%20<?= urlencode($data['nama']) ?>" 
                               target="_blank" 
                               class="btn btn-sm btn-glass-hero text-dark border w-50 py-2">
                                <i class="fab fa-whatsapp me-1 text-success"></i> Tanya Admin
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom 2: Rincian Fasilitas & Komponen yang Didapat -->
            <div class="col-lg-7">
                <div class="card-bento h-100 p-4 p-md-5 bg-white border shadow-sm d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center shadow-xs" style="width: 44px; height: 44px; min-width: 44px;">
                                <i class="fas fa-box-open fa-lg"></i>
                            </div>
                            <div>
                                <h4 class="fw-bold text-heading m-0" style="font-size: 1.15rem;">Fasilitas & Komponen yang Didapatkan</h4>
                                <small class="text-muted">Sudah termasuk lengkap dalam paket pembiayaan di samping</small>
                            </div>
                        </div>

                        <ul class="list-unstyled d-flex flex-column gap-2 mb-4">
                            <?php foreach ($biaya['komponen'] as $item): ?>
                                <li class="d-flex align-items-start gap-2 p-2 rounded bg-light border-bottom border-light">
                                    <i class="fas fa-check-circle text-success mt-1"></i>
                                    <span class="text-dark small fw-semibold" style="line-height: 1.6;"><?= Html::encode($item) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Box Beasiswa Jenjang Ini -->
                    <div class="p-3 rounded-3 border border-warning border-opacity-40" style="background: #fffdf5;">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fas fa-gift text-warning fs-5"></i>
                            <span class="fw-bold text-dark small">Peluang Beasiswa & Keringanan Biaya:</span>
                        </div>
                        <p class="text-muted small m-0" style="line-height: 1.6;">
                            <?= Html::encode($biaya['beasiswa']) ?>. Hubungi panitia PPDB kami untuk informasi persyaratan berkas & jadwal tes seleksi beasiswa.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     5. 🌟 FASILITAS & EKSTRAKURIKULER 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--mint-soft);">
    <div class="container-xl py-lg-4">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card-bento p-4 p-md-5 bg-white h-100 shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="fas fa-building text-success fs-5"></i>
                        <h4 class="fw-bold text-heading m-0">Fasilitas Pendukung</h4>
                    </div>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                        <?php foreach ($data['fasilitas'] as $fasilitas): ?>
                            <li class="d-flex align-items-center gap-2 text-muted small py-1 border-bottom">
                                <i class="fas fa-check text-success"></i> <?= Html::encode($fasilitas) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card-bento p-4 p-md-5 bg-white h-100 shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="fas fa-award text-warning fs-5"></i>
                        <h4 class="fw-bold text-heading m-0">Ekstrakurikuler & Minat Bakat</h4>
                    </div>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                        <?php foreach ($data['ekstra'] as $ekstra): ?>
                            <li class="d-flex align-items-center gap-2 text-muted small py-1 border-bottom">
                                <i class="fas fa-star text-warning"></i> <?= Html::encode($ekstra) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     5. 🌟 DOKUMENTASI KEGIATAN UNIT 🌟
     ========================================================================== -->
<?php if (!empty($data['foto_kegiatan'])): ?>
<section class="py-5 bg-white">
    <div class="container-xl py-lg-4">
        <div class="section-header text-center mb-4">
            <span class="section-tag"><i class="fas fa-images me-1"></i> Dokumentasi</span>
            <h3 class="fw-bold text-heading">Potret Kegiatan Santri & Siswa</h3>
        </div>

        <div class="row g-4 justify-content-center">
            <?php foreach ($data['foto_kegiatan'] as $index => $foto): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card-bento overflow-hidden shadow-sm" style="height: 250px;">
                        <img src="<?= $foto ?>" class="img-hover-zoom w-100 h-100" style="object-fit: cover;" alt="Dokumentasi <?= Html::encode($data['nama']) ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ==========================================================================
     6. 🌟 CTA PPDB UNIT 🌟
     ========================================================================== -->
<section class="py-5" style="background-color: var(--bg-body);">
    <div class="container-xl py-lg-3">
        <div class="cta-ppdb-card text-center text-lg-start">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge-gold-modern mb-3" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4);">
                        <i class="fas fa-door-open me-1"></i> Pendaftaran Gelombang 1
                    </span>
                    <h2 class="display-6 fw-extrabold text-white mb-2">
                        Siap Mendaftarkan Ananda ke <?= Html::encode($data['nama']) ?>?
                    </h2>
                    <p class="text-white-50 lead mb-0" style="font-size: 1.05rem;">
                        Kuota kelas terbatas. Segera amankan kursi pendidikan berkualitas untuk putra-putri tercinta.
                    </p>
                </div>
                <div class="col-lg-4 text-center text-lg-end">
                    <div class="d-flex flex-column gap-2 justify-content-center align-items-lg-end">
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-gold-custom w-100" style="max-width: 280px;">
                            <i class="fas fa-edit me-1"></i> Daftar Sekarang
                        </a>
                        <a href="<?= Url::to(['/site/pendidikan']) ?>" class="btn btn-glass-hero w-100" style="max-width: 280px;">
                            <i class="fas fa-arrow-left me-1"></i> Semua Jenjang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>