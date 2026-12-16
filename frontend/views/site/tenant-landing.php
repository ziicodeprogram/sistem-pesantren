<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $tenant common\models\saas\SaasTenant */
/* @var $config array */
/* @var $units common\models\UnitPendidikan[] */
/* @var $template string */

$this->title = $config['tagline'] ?? ($tenant->name . ' — Portal Resmi');

// Palette styling data per template
$isPesantren = ($template === 'pesantren');
$isModern = ($template === 'modern_school');
$isCorporate = ($template === 'corporate_academic');

$heroGrad = $isPesantren 
    ? 'linear-gradient(135deg, #011b0e 0%, #065f46 60%, #047857 100%)' 
    : ($isModern 
        ? 'linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #2563eb 100%)' 
        : 'linear-gradient(135deg, #134e4a 0%, #0f766e 60%, #0d9488 100%)');

$accentColor = $isPesantren ? '#f59e0b' : ($isModern ? '#06b6d4' : '#d97706');
$bgSoft = $isPesantren ? '#f0fdf4' : ($isModern ? '#eff6ff' : '#f0fdfa');
$cardBorderColor = $isPesantren ? 'rgba(5, 150, 105, 0.2)' : ($isModern ? 'rgba(37, 99, 235, 0.2)' : 'rgba(13, 148, 136, 0.2)');

$backendLoginUrl = $tenant->getBackendUrl();
$waNumber = preg_replace('/[^0-9]/', '', $config['phone'] ?? $tenant->phone ?? '081234567890');
$waUrl = 'https://wa.me/' . $waNumber . '?text=' . urlencode('Assalamu\'alaikum, saya ingin informasi pendaftaran di ' . $tenant->name);
?>

<div class="tenant-landing-page">
    <!-- HERO SECTION -->
    <section id="beranda" class="py-5 text-white position-relative tenant-hero-section" style="background: <?= $heroGrad ?>; min-height: min(80dvh, 760px); display: flex; align-items: center; overflow: hidden;">
        <!-- Background Overlay / Ornaments -->
        <div class="position-absolute top-0 start-0 w-100 h-100 opacity-25" style="background-image: radial-gradient(rgba(255,255,255,0.15) 1px, transparent 1px); background-size: 28px 28px; pointer-events: none;"></div>
        
        <div class="container py-4 position-relative" style="z-index: 2;">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <!-- Badge Jenis Lembaga -->
                    <div class="d-inline-flex align-items-center mb-3 px-3 py-1 rounded-pill" style="background: rgba(255, 255, 255, 0.12); border: 1px solid <?= $accentColor ?>; backdrop-filter: blur(8px);">
                        <i class="fas <?= $isPesantren ? 'fa-mosque' : ($isModern ? 'fa-graduation-cap' : 'fa-building-columns') ?> me-2" style="color: <?= $accentColor ?>;"></i>
                        <span class="small fw-bold text-uppercase" style="color: #ffffff; letter-spacing: 0.08em;">
                            <?= Html::encode($tenant->getCategory() === 'pesantren' ? 'Pondok Pesantren & Diniyah' : ($tenant->getCategory() === 'sekolah' ? 'Sekolah Unggulan Terpadu' : 'Yayasan Pendidikan Holistik')) ?>
                        </span>
                    </div>

                    <h1 class="display-5 fw-extrabold mb-3 text-white" style="letter-spacing: -0.02em; line-height: 1.2;">
                        <?= Html::encode($config['hero_title']) ?>
                    </h1>

                    <p class="lead mb-4 text-white-50" style="font-size: 1.15rem; max-width: 620px;">
                        <?= Html::encode($config['hero_subtitle']) ?>
                    </p>

                    <!-- Dual Call to Action Buttons -->
                    <div class="d-flex flex-wrap gap-3 mb-5">
                        <a href="#ppdb" class="btn btn-lg px-4 py-3 fw-bold shadow-lg" style="background: <?= $accentColor ?>; color: #0f172a; border-radius: 10px; border: none; transition: transform 0.2s;">
                            <i class="fas fa-file-signature me-2"></i> Pendaftaran PPDB Online
                        </a>
                        <a href="<?= $backendLoginUrl ?>" target="_blank" class="btn btn-lg px-4 py-3 fw-bold btn-outline-light" style="border-radius: 10px; backdrop-filter: blur(5px);">
                            <i class="fas fa-cubes me-2" style="color: <?= $accentColor ?>;"></i> Portal SIAKAD Tenant
                        </a>
                        <a href="<?= $waUrl ?>" target="_blank" class="btn btn-lg px-3 py-3 fw-bold text-white" style="background: rgba(37, 211, 102, 0.25); border: 1.5px solid #25D366; border-radius: 10px;">
                            <i class="fab fa-whatsapp me-1 text-success"></i> Tanya CS
                        </a>
                    </div>

                    <!-- Quick Highlight Stats -->
                    <div class="row g-3 pt-3 border-top border-white border-opacity-20 text-center text-sm-start">
                        <div class="col-6 col-sm-3">
                            <h3 class="fw-bold mb-0 text-white"><?= Html::encode($config['stats']['santri_count'] ?? '500+') ?></h3>
                            <small class="text-white-50"><?= $isPesantren ? 'Santri Mukim' : 'Siswa Aktif' ?></small>
                        </div>
                        <div class="col-6 col-sm-3">
                            <h3 class="fw-bold mb-0 text-white"><?= Html::encode($config['stats']['teacher_count'] ?? '40+') ?></h3>
                            <small class="text-white-50"><?= $isPesantren ? 'Asatidz & Guru' : 'Guru Pengajar' ?></small>
                        </div>
                        <div class="col-6 col-sm-3">
                            <h3 class="fw-bold mb-0 text-white"><?= Html::encode(!empty($units) ? count($units) : ($config['stats']['unit_count'] ?? '4')) ?></h3>
                            <small class="text-white-50">Jenjang Unit</small>
                        </div>
                        <div class="col-6 col-sm-3">
                            <h3 class="fw-bold mb-0" style="color: <?= $accentColor ?>;"><?= Html::encode($config['stats']['accreditation'] ?? 'A Unggul') ?></h3>
                            <small class="text-white-50">Akreditasi</small>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <!-- Visual Card Showcase -->
                    <div class="position-relative">
                        <div class="card border-0 shadow-lg" style="border-radius: 20px; overflow: hidden; border: 3px solid rgba(255,255,255,0.2);">
                            <img src="<?= Html::encode($config['hero_image'] ?? 'https://images.unsplash.com/photo-1541829070764-84a7d30dd3f3?auto=format&fit=crop&q=80&w=900') ?>" 
                                 alt="<?= Html::encode($tenant->name) ?>" class="img-fluid" style="height: 380px; width: 100%; object-fit: cover;">
                            
                            <div class="p-3 bg-dark bg-opacity-75 text-white position-absolute bottom-0 start-0 w-100 backdrop-blur" style="backdrop-filter: blur(8px);">
                                <h6 class="fw-bold mb-1 text-white"><?= Html::encode($tenant->name) ?></h6>
                                <small class="text-white-50 d-flex align-items-center">
                                    <i class="fas fa-map-marker-alt me-1 text-warning"></i> <?= Html::encode($config['address'] ?? 'Indonesia') ?>
                                </small>
                            </div>
                        </div>

                        <!-- Floating Badge 1 -->
                        <div class="position-absolute top-0 start-0 translate-middle-y bg-white text-dark p-3 rounded-4 shadow-lg d-none d-sm-flex align-items-center gap-3 border" style="margin-left: -20px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: <?= $bgSoft ?>; color: var(--t-primary);">
                                <i class="fas fa-laptop-code fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0" style="font-size: 0.85rem;">SIAKAD Cloud Terpadu</h6>
                                <small class="text-muted" style="font-size: 0.75rem;">Akses Guru, Santri & Wali</small>
                            </div>
                        </div>

                        <!-- Floating Badge 2 -->
                        <div class="position-absolute bottom-0 end-0 translate-middle-y bg-white text-dark p-3 rounded-4 shadow-lg d-none d-sm-flex align-items-center gap-3 border" style="margin-right: -20px; margin-bottom: 20px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #fffbeb; color: #d97706;">
                                <i class="fas fa-medal fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0" style="font-size: 0.85rem;">Prestasi Terakreditasi</h6>
                                <small class="text-muted" style="font-size: 0.75rem;">Karakter, Adab & Prestasi</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: PROFIL & SAMBUTAN / VISI MISI -->
    <section id="profil" class="py-5" style="background: #ffffff;">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="pe-lg-4">
                        <span class="badge px-3 py-2 text-uppercase mb-2" style="background: <?= $bgSoft ?>; color: var(--t-primary); font-weight: 700;">
                            <i class="fas fa-landmark me-1"></i> Tentang Lembaga Kami
                        </span>
                        <h2 class="fw-bold text-dark mb-4">
                            Membangun Karakter Unggul Berlandaskan Nilai Luhur
                        </h2>
                        <p class="text-muted mb-4 lead" style="font-size: 1.05rem;">
                            <?= Html::encode($config['about']) ?>
                        </p>

                        <!-- Visi Misi Box -->
                        <div class="card p-4 border-0 shadow-sm rounded-4 mb-4" style="background: <?= $bgSoft ?>; border-left: 4px solid var(--t-primary) !important;">
                            <h5 class="fw-bold text-dark mb-2 d-flex align-items-center">
                                <i class="fas fa-bullseye me-2" style="color: var(--t-primary);"></i> Visi Utama
                            </h5>
                            <p class="text-muted small mb-0">
                                <?= Html::encode($config['vision'] ?? 'Mewujudkan generasi berkarakter qur\'ani, tangguh dalam ilmu pengetahuan, berakhlak mulia, dan siap berkontribusi bagi kemajuan umat dan bangsa.') ?>
                            </p>
                        </div>

                        <!-- 3 Pilar Keunggulan -->
                        <div class="row g-3">
                            <div class="col-sm-4">
                                <div class="p-3 border rounded-3 text-center h-100">
                                    <i class="fas fa-brain fa-2x mb-2" style="color: var(--t-primary);"></i>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Ilmu Pengetahuan</h6>
                                    <small class="text-muted" style="font-size: 0.75rem;">Sains & Akademik</small>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="p-3 border rounded-3 text-center h-100">
                                    <i class="fas fa-heart fa-2x mb-2" style="color: <?= $accentColor ?>;"></i>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Adab & Akhlak</h6>
                                    <small class="text-muted" style="font-size: 0.75rem;">Karakter Luhur</small>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="p-3 border rounded-3 text-center h-100">
                                    <i class="fas fa-network-wired fa-2x mb-2" style="color: #0284c7;"></i>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Digital Smart</h6>
                                    <small class="text-muted" style="font-size: 0.75rem;">SIAKAD Modern</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                        <div class="card-header py-3 px-4 text-white" style="background: var(--t-dark);">
                            <h5 class="m-0 fw-bold d-flex align-items-center">
                                <i class="fas fa-check-double me-2 text-warning"></i> Keunggulan Ekosistem <?= Html::encode($tenant->name) ?>
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                                <?php 
                                $featList = $config['features'] ?? [
                                    'Kurikulum terpadu nasional dan kepesantrenan terakreditasi',
                                    'Program bimbingan tahfidzul qur\'an intensif dan kajian kitab kuning',
                                    'Laboratorium sains, multimedia, dan sarana olahraga lengkap',
                                    'Pembinaan karakter kepemimpinan, bahasa Arab & Inggris aktif',
                                    'Aplikasi SIAKAD real-time untuk pemantauan presensi dan nilai santri oleh orang tua',
                                    'Lingkungan asrama dan kampus yang asri, aman, dan kondusif 24 jam',
                                ];
                                foreach ($featList as $idx => $feat): 
                                ?>
                                    <li class="d-flex align-items-start gap-3">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 28px; height: 28px; background: var(--t-primary); font-size: 0.75rem;">
                                            <i class="fas fa-check"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <span class="text-dark fw-semibold" style="font-size: 0.95rem;"><?= Html::encode($feat) ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: JENJANG PENDIDIKAN & UNIT -->
    <section id="unit" class="py-5" style="background: #f8fafc;">
        <div class="container py-4">
            <div class="text-center mb-5" style="max-width: 650px; margin: 0 auto;">
                <span class="badge px-3 py-2 text-uppercase mb-2" style="background: <?= $bgSoft ?>; color: var(--t-primary); font-weight: 700;">
                    <i class="fas fa-graduation-cap me-1"></i> Unit Pendidikan
                </span>
                <h2 class="fw-bold text-dark mb-2">Jenjang Pendidikan Tersedia</h2>
                <p class="text-muted">Layanan pendidikan berjenjang dari tingkat dasar hingga menengah yang terintegrasi secara holistik.</p>
            </div>

            <div class="row g-4">
                <?php if (!empty($units)): ?>
                    <?php foreach ($units as $u): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm border-0 rounded-4 transition-hover" style="border-top: 4px solid var(--t-primary) !important;">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: <?= $bgSoft ?>; color: var(--t-primary);">
                                            <i class="fas <?= $isPesantren ? 'fa-book-quran' : 'fa-school' ?> fa-xl"></i>
                                        </div>
                                        <div>
                                            <h5 class="fw-bold text-dark mb-1"><?= Html::encode($u->nama_unit) ?></h5>
                                            <span class="badge bg-light border text-muted">Terakreditasi</span>
                                        </div>
                                    </div>
                                    <p class="text-muted small mb-4">
                                        <?= Html::encode($u->keterangan ?: 'Fasilitas pembelajaran komprehensif didukung tenaga pendidik berpengalaman, mengedepankan kualitas adab dan prestasi akademik.') ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                        <a href="#ppdb" class="btn btn-sm btn-outline-success fw-bold px-3" style="border-radius: 6px;">
                                            Daftar Unit Ini
                                        </a>
                                        <a href="<?= $backendLoginUrl ?>" target="_blank" class="text-muted small text-decoration-none">
                                            Masuk SIAKAD <i class="fas fa-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Default Units Fallback jika database unit belum diisi -->
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm border-0 rounded-4" style="border-top: 4px solid var(--t-primary) !important;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: <?= $bgSoft ?>; color: var(--t-primary);">
                                        <i class="fas fa-child fa-xl"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold text-dark mb-0">Pendidikan Dasar (MI/SD)</h5>
                                        <span class="badge bg-light border text-muted">Akreditasi A</span>
                                    </div>
                                </div>
                                <p class="text-muted small mb-0">Fokus pada penanaman aqidah, adab harian, literasi dasar, dan hafalan juz 'amma.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm border-0 rounded-4" style="border-top: 4px solid var(--t-primary) !important;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: <?= $bgSoft ?>; color: var(--t-primary);">
                                        <i class="fas fa-book-open fa-xl"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold text-dark mb-0">Menengah Pertama (MTs/SMP)</h5>
                                        <span class="badge bg-light border text-muted">Akreditasi A</span>
                                    </div>
                                </div>
                                <p class="text-muted small mb-0">Penguatan sains, bahasa asing (Arab & Inggris), serta penguasaan kaidah dasar kitab.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm border-0 rounded-4" style="border-top: 4px solid var(--t-primary) !important;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: <?= $bgSoft ?>; color: var(--t-primary);">
                                        <i class="fas fa-graduation-cap fa-xl"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold text-dark mb-0">Menengah Atas (MA/SMA)</h5>
                                        <span class="badge bg-light border text-muted">Akreditasi A</span>
                                    </div>
                                </div>
                                <p class="text-muted small mb-0">Persiapan intensif perguruan tinggi dalam & luar negeri, kepemimpinan, dan riset ilmiah.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- SECTION: PROGRAM UNGGULAN & FASILITAS -->
    <section id="keunggulan" class="py-5" style="background: #ffffff;">
        <div class="container py-4">
            <div class="text-center mb-5" style="max-width: 650px; margin: 0 auto;">
                <span class="badge px-3 py-2 text-uppercase mb-2" style="background: <?= $bgSoft ?>; color: var(--t-primary); font-weight: 700;">
                    <i class="fas fa-star me-1"></i> Fasilitas & Keunggulan
                </span>
                <h2 class="fw-bold text-dark mb-2">Mengapa Memilih Kami?</h2>
                <p class="text-muted">Komitmen kami dalam menghadirkan standar mutu terbaik demi masa depan generasi penerus bangsa.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="p-4 rounded-4 border h-100 shadow-sm text-center">
                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; background: <?= $bgSoft ?>; color: var(--t-primary);">
                            <i class="fas <?= $isPesantren ? 'fa-quran' : 'fa-certificate' ?> fa-2x"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2"><?= $isPesantren ? 'Tahfidz & Sanad Keilmuan' : 'Kurikulum Unggulan Terpadu' ?></h5>
                        <p class="text-muted small mb-0">Metode pembelajaran mutqin dengan bimbingan guru dan pembina berdedikasi tinggi serta bersertifikat resmi.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="p-4 rounded-4 border h-100 shadow-sm text-center">
                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; background: #fffbeb; color: #d97706;">
                            <i class="fas fa-mobile-screen-button fa-2x"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">Portal SIAKAD & Smart Mobile</h5>
                        <p class="text-muted small mb-0">Wali santri dapat memantau presensi harian, nilai rapor, dan histori tagihan secara real-time dari ponsel.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="p-4 rounded-4 border h-100 shadow-sm text-center">
                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; background: #eff6ff; color: #2563eb;">
                            <i class="fas fa-users-gear fa-2x"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2"><?= $isPesantren ? 'Kedisiplinan & Asrama 24 Jam' : 'Ekstrakurikuler & Karakter' ?></h5>
                        <p class="text-muted small mb-0">Pengawasan terpadu di lingkungan asrama yang asri dan aman, menumbuhkan kemandirian serta ukhuwah.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION: PENDAFTARAN PPDB ONLINE -->
    <section id="ppdb" class="py-5 text-white" style="background: var(--t-dark);">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="badge px-3 py-2 text-warning mb-2 border border-warning border-opacity-50" style="background: rgba(245, 158, 11, 0.15);">
                        <i class="fas fa-calendar-check me-1"></i> PPDB TP 2026 / 2027
                    </span>
                    <h2 class="fw-bold text-white mb-3">
                        Penerimaan Santri & Siswa Baru Telah Dibuka
                    </h2>
                    <p class="text-white-50 mb-4 lead" style="font-size: 1.05rem;">
                        Bergabunglah bersama keluarga besar <?= Html::encode($tenant->name) ?>. Segera daftarkan putra-putri tercinta sebelum kuota kelas terpenuhi.
                    </p>

                    <!-- Steps -->
                    <div class="d-flex flex-column gap-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-dark" style="width: 32px; height: 32px; background: <?= $accentColor ?>;">1</div>
                            <span class="text-white">Pendaftaran & Pembelian Formulir (Online / Datang Langsung)</span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-dark" style="width: 32px; height: 32px; background: <?= $accentColor ?>;">2</div>
                            <span class="text-white">Observasi Kemampuan & Wawancara Calon Santri dan Wali</span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-dark" style="width: 32px; height: 32px; background: <?= $accentColor ?>;">3</div>
                            <span class="text-white">Pengumuman Kelulusan & Registrasi Ulang Administrasi</span>
                        </div>
                    </div>

                    <div class="d-flex gap-3 flex-wrap">
                        <a href="<?= $waUrl ?>" target="_blank" class="btn btn-warning fw-bold px-4 py-3 shadow-lg" style="border-radius: 10px;">
                            <i class="fab fa-whatsapp me-2"></i> Konsultasi PPDB via WhatsApp
                        </a>
                        <a href="<?= $backendLoginUrl ?>" target="_blank" class="btn btn-outline-light fw-bold px-4 py-3" style="border-radius: 10px;">
                            <i class="fas fa-lock me-2"></i> Login Akun SIAKAD
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card p-4 p-md-5 rounded-4 border-0 text-dark" style="background: #ffffff; box-shadow: 0 20px 40px rgba(0,0,0,0.3);">
                        <h4 class="fw-bold mb-2">Hubungi Layanan Panitia</h4>
                        <p class="text-muted small mb-4">Silakan tinggalkan pesan atau kunjungi sekretariat pendaftaran kami pada jam kerja.</p>

                        <div class="d-flex flex-column gap-3">
                            <div class="p-3 rounded-3 bg-light d-flex align-items-center gap-3">
                                <i class="fas fa-clock fa-lg text-success"></i>
                                <div>
                                    <strong class="d-block text-dark" style="font-size: 0.9rem;">Jam Layanan Pendaftaran</strong>
                                    <small class="text-muted">Senin – Sabtu: 08.00 – 16.00 WIB</small>
                                </div>
                            </div>
                            <div class="p-3 rounded-3 bg-light d-flex align-items-center gap-3">
                                <i class="fas fa-phone-volume fa-lg text-primary"></i>
                                <div>
                                    <strong class="d-block text-dark" style="font-size: 0.9rem;">Hotline WhatsApp</strong>
                                    <small class="text-muted"><?= Html::encode($config['phone'] ?? $tenant->phone ?? '0812-3456-7890') ?></small>
                                </div>
                            </div>
                            <div class="p-3 rounded-3 bg-light d-flex align-items-center gap-3">
                                <i class="fas fa-location-dot fa-lg text-danger"></i>
                                <div>
                                    <strong class="d-block text-dark" style="font-size: 0.9rem;">Alamat Lembaga</strong>
                                    <small class="text-muted"><?= Html::encode($config['address'] ?? 'Indonesia') ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
