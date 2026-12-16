<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\saas\SaasTenant;

/* @var $this yii\web\View */
/* @var $tenant common\models\saas\SaasTenant */
/* @var $config array */

$this->title = 'Kustomisasi Landing Page: ' . $tenant->name;
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => 'Direktori & Portal', 'url' => ['portals']];
$this->params['breadcrumbs'][] = $tenant->name;

$landingUrl = \common\components\SecurityHelper::getFrontendBaseUrl() . '/index.php?tenant=' . urlencode($tenant->code);
?>

<div class="saas-landing-config container-fluid px-0">
    <!-- Header Banner -->
    <div class="card mb-4 border-0" style="background: var(--grad-hero); border-radius: var(--radius-xl); border: 1.5px solid var(--border-gold); box-shadow: var(--shadow-lg); overflow: hidden;">
        <div class="card-body p-4 p-md-5 d-flex flex-wrap justify-content-between align-items-center position-relative">
            <div style="z-index: 2;">
                <div class="d-inline-flex align-items-center mb-2 px-3 py-1 rounded-pill" style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(251, 191, 36, 0.4);">
                    <i class="fas fa-palette text-warning me-2"></i>
                    <span class="text-white small fw-bold" style="letter-spacing: 0.05em;">EDITOR KONTEN LANDING PAGE MULTI-TENANT</span>
                </div>
                <h2 class="fw-bold text-white mb-2" style="letter-spacing: -0.02em;">
                    Kustomisasi Landing Page: <?= Html::encode($tenant->name) ?>
                </h2>
                <p class="text-white-50 mb-0" style="max-width: 720px; font-size: 0.95rem;">
                    Sesuaikan seluruh narasi, teks hero, visi misi, foto galeri, nomor hotline WhatsApp, hingga peta lokasi kampus khusus untuk lembaga ini tanpa mempengaruhi lembaga lain.
                </p>
            </div>
            <div class="mt-4 mt-lg-0 d-flex flex-wrap gap-2" style="z-index: 2;">
                <a href="<?= $landingUrl ?>" target="_blank" class="btn btn-warning fw-bold px-4 py-2 text-dark shadow-sm" style="background: var(--grad-gold); border: 1px solid var(--gold-600); border-radius: var(--radius-md);">
                    <i class="fas fa-external-link-alt me-1"></i> Lihat Live Landing Page
                </a>
                <?= Html::a('&larr; Kembali ke Portal', ['portals'], [
                    'class' => 'btn btn-outline-light fw-bold px-3 py-2',
                    'style' => 'border-radius: var(--radius-md); backdrop-filter: blur(5px);'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- Form Editor -->
    <?= Html::beginForm(['landing-config', 'id' => $tenant->id], 'post', ['id' => 'formLandingConfig']) ?>

    <div class="card shadow-sm border-0 mb-4" style="border-radius: var(--radius-xl);">
        <div class="card-header bg-white p-3 border-bottom">
            <ul class="nav nav-pills card-header-pills" id="landingConfigTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active fw-bold" id="tab-hero-btn" data-bs-toggle="pill" data-bs-target="#tab-hero" type="button" role="tab">
                        <i class="fas fa-compass me-1 text-warning"></i> 1. Hero & Header
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="tab-usp-btn" data-bs-toggle="pill" data-bs-target="#tab-usp" type="button" role="tab">
                        <i class="fas fa-layer-group me-1 text-success"></i> 2. Pilar Keunggulan (USP)
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="tab-tentang-btn" data-bs-toggle="pill" data-bs-target="#tab-tentang" type="button" role="tab">
                        <i class="fas fa-mosque me-1 text-primary"></i> 3. Tentang Lembaga
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="tab-diniyah-btn" data-bs-toggle="pill" data-bs-target="#tab-diniyah" type="button" role="tab">
                        <i class="fas fa-quran me-1 text-warning"></i> 4. Kepesantrenan / Program
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="tab-nilai-btn" data-bs-toggle="pill" data-bs-target="#tab-nilai" type="button" role="tab">
                        <i class="fas fa-award me-1 text-info"></i> 5. Nilai Karakter
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="tab-testi-btn" data-bs-toggle="pill" data-bs-target="#tab-testi" type="button" role="tab">
                        <i class="fas fa-comments me-1 text-success"></i> 6. Testimoni
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="tab-faq-btn" data-bs-toggle="pill" data-bs-target="#tab-faq" type="button" role="tab">
                        <i class="fas fa-question-circle me-1 text-danger"></i> 7. FAQ Tanya Jawab
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="tab-kontak-btn" data-bs-toggle="pill" data-bs-target="#tab-kontak" type="button" role="tab">
                        <i class="fas fa-map-marked-alt me-1 text-primary"></i> 8. Kontak & Peta
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="tab-cta-btn" data-bs-toggle="pill" data-bs-target="#tab-cta" type="button" role="tab">
                        <i class="fas fa-bullhorn me-1 text-warning"></i> 9. CTA PPDB
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            <div class="tab-content" id="landingConfigContent">
                
                <!-- 1. HERO SECTION -->
                <div class="tab-pane fade show active" id="tab-hero" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-compass text-warning me-2"></i> Konfigurasi Hero Section (Banner Utama Atas)
                    </h5>
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">Tagline Browser Title:</label>
                            <input type="text" name="Config[tagline]" class="form-control" value="<?= Html::encode($config['tagline'] ?? '') ?>">
                            <small class="text-muted">Teks yang tampil pada tab browser window.</small>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Judul Utama Hero (Mendukung HTML & Teks Emas):</label>
                            <input type="text" name="Config[judul_utama_hero]" class="form-control" value="<?= Html::encode($config['judul_utama_hero'] ?? '') ?>">
                            <small class="text-muted">Gunakan <code>&lt;span class="text-gradient-gold"&gt;Teks Emas&lt;/span&gt;</code> untuk sorotan warna emas.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Badge Teks Atas Hero:</label>
                            <input type="text" name="Config[hero_badge_teks]" class="form-control" value="<?= Html::encode($config['hero_badge_teks'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Subjudul / Narasi Pengantar Hero:</label>
                            <textarea name="Config[subjudul_hero]" class="form-control" rows="3"><?= Html::encode($config['subjudul_hero'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">URL Foto Background Hero:</label>
                            <input type="text" name="Config[gambar_background_hero]" class="form-control" value="<?= Html::encode($config['gambar_background_hero'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">URL Foto Visual Kanan Hero:</label>
                            <input type="text" name="Config[hero_gambar_visual]" class="form-control" value="<?= Html::encode($config['hero_gambar_visual'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-3 pt-3 border-top">
                        <div class="col-12"><h6 class="fw-bold text-muted small text-uppercase">Statistik Counter Bar:</h6></div>
                        <div class="col-sm-3 col-6">
                            <label class="form-label small fw-bold">Tahun Pengabdian:</label>
                            <input type="text" name="Config[hero_stat_tahun]" class="form-control" value="<?= Html::encode($config['hero_stat_tahun'] ?? '15+') ?>">
                        </div>
                        <div class="col-sm-3 col-6">
                            <label class="form-label small fw-bold">Jumlah Jenjang Lembaga:</label>
                            <input type="text" name="Config[hero_stat_jenjang]" class="form-control" value="<?= Html::encode($config['hero_stat_jenjang'] ?? '4+') ?>">
                        </div>
                        <div class="col-sm-3 col-6">
                            <label class="form-label small fw-bold">Santri & Alumni:</label>
                            <input type="text" name="Config[hero_stat_santri]" class="form-control" value="<?= Html::encode($config['hero_stat_santri'] ?? '500+') ?>">
                        </div>
                        <div class="col-sm-3 col-6">
                            <label class="form-label small fw-bold">Akreditasi:</label>
                            <input type="text" name="Config[hero_stat_akreditasi]" class="form-control" value="<?= Html::encode($config['hero_stat_akreditasi'] ?? 'A Unggul') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-3 pt-3 border-top">
                        <div class="col-12"><h6 class="fw-bold text-muted small text-uppercase">Kartu Mengambang (Floating Badges):</h6></div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <label class="form-label small fw-bold">Floating Card 1 (Atas Kanan):</label>
                                <input type="text" name="Config[hero_floating_1_judul]" class="form-control form-control-sm mb-2" placeholder="Judul" value="<?= Html::encode($config['hero_floating_1_judul'] ?? '') ?>">
                                <input type="text" name="Config[hero_floating_1_sub]" class="form-control form-control-sm" placeholder="Subjudul" value="<?= Html::encode($config['hero_floating_1_sub'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <label class="form-label small fw-bold">Floating Card 2 (Bawah Kiri):</label>
                                <input type="text" name="Config[hero_floating_2_judul]" class="form-control form-control-sm mb-2" placeholder="Judul" value="<?= Html::encode($config['hero_floating_2_judul'] ?? '') ?>">
                                <input type="text" name="Config[hero_floating_2_sub]" class="form-control form-control-sm" placeholder="Subjudul" value="<?= Html::encode($config['hero_floating_2_sub'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. USP SECTION -->
                <div class="tab-pane fade" id="tab-usp" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-layer-group text-success me-2"></i> Konfigurasi 4 Pilar Keunggulan Utama (USP Bar)
                    </h5>
                    <div class="row g-4">
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light h-100">
                                    <div class="fw-bold text-success mb-2"><i class="fas fa-check-circle me-1"></i> Pilar Keunggulan <?= $i ?></div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold">Judul Singkat:</label>
                                        <input type="text" name="Config[usp_<?= $i ?>_judul]" class="form-control form-control-sm" value="<?= Html::encode($config["usp_{$i}_judul"] ?? '') ?>">
                                    </div>
                                    <div>
                                        <label class="form-label small fw-bold">Deskripsi Ringkas:</label>
                                        <input type="text" name="Config[usp_<?= $i ?>_desc]" class="form-control form-control-sm" value="<?= Html::encode($config["usp_{$i}_desc"] ?? '') ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 3. TENTANG KAMI -->
                <div class="tab-pane fade" id="tab-tentang" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-mosque text-primary me-2"></i> Konfigurasi Bagian Tentang Lembaga
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Subjudul Tag:</label>
                            <input type="text" name="Config[tentang_subjudul]" class="form-control" value="<?= Html::encode($config['tentang_subjudul'] ?? 'Tentang Lembaga') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Judul Bagian Tentang:</label>
                            <input type="text" name="Config[tentang_judul]" class="form-control" value="<?= Html::encode($config['tentang_judul'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Deskripsi Profil Lengkap:</label>
                            <textarea name="Config[tentang_deskripsi]" class="form-control" rows="4"><?= Html::encode($config['tentang_deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">URL Foto Profil Gedung/Santri:</label>
                            <input type="text" name="Config[tentang_gambar]" class="form-control" value="<?= Html::encode($config['tentang_gambar'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Badge Pengalaman (Tahun):</label>
                            <input type="text" name="Config[tentang_badge_tahun]" class="form-control" value="<?= Html::encode($config['tentang_badge_tahun'] ?? 'Berpengalaman') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Badge Subteks:</label>
                            <input type="text" name="Config[tentang_badge_sub]" class="form-control" value="<?= Html::encode($config['tentang_badge_sub'] ?? 'Mencetak Kader Ulama') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-3 pt-3 border-top">
                        <div class="col-12"><h6 class="fw-bold text-muted small text-uppercase">4 Poin Keunggulan Utama Lembaga:</h6></div>
                        <?php for ($p = 1; $p <= 4; $p++): ?>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light">
                                    <label class="form-label small fw-bold">Poin <?= $p ?> - Judul:</label>
                                    <input type="text" name="Config[tentang_poin_<?= $p ?>_judul]" class="form-control form-control-sm mb-2" value="<?= Html::encode($config["tentang_poin_{$p}_judul"] ?? '') ?>">
                                    <label class="form-label small fw-bold">Poin <?= $p ?> - Keterangan Singkat:</label>
                                    <input type="text" name="Config[tentang_poin_<?= $p ?>_desc]" class="form-control form-control-sm" value="<?= Html::encode($config["tentang_poin_{$p}_desc"] ?? '') ?>">
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 4. DINIYAH / KEPESANTRENAN -->
                <div class="tab-pane fade" id="tab-diniyah" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-quran text-warning me-2"></i> Konfigurasi Program Unggulan / Kepesantrenan Diniyah
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Subjudul Tag:</label>
                            <input type="text" name="Config[diniyah_subjudul]" class="form-control" value="<?= Html::encode($config['diniyah_subjudul'] ?? '') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Judul Utama Bagian:</label>
                            <input type="text" name="Config[diniyah_judul]" class="form-control" value="<?= Html::encode($config['diniyah_judul'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Deskripsi Program:</label>
                            <textarea name="Config[diniyah_deskripsi]" class="form-control" rows="3"><?= Html::encode($config['diniyah_deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">URL Foto Kegiatan:</label>
                            <input type="text" name="Config[diniyah_gambar]" class="form-control" value="<?= Html::encode($config['diniyah_gambar'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Jadwal Harian Jam:</label>
                            <input type="text" name="Config[diniyah_jadwal_jam]" class="form-control" value="<?= Html::encode($config['diniyah_jadwal_jam'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Jadwal Ringkasan:</label>
                            <input type="text" name="Config[diniyah_jadwal_desc]" class="form-control" value="<?= Html::encode($config['diniyah_jadwal_desc'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-3 pt-3 border-top">
                        <div class="col-12"><h6 class="fw-bold text-muted small text-uppercase">6 Bidang Mata Pelajaran / Program Khas:</h6></div>
                        <?php for ($m = 1; $m <= 6; $m++): ?>
                            <div class="col-md-4 col-sm-6">
                                <div class="p-3 border rounded-3 bg-light">
                                    <label class="form-label small fw-bold">Program <?= $m ?> - Nama:</label>
                                    <input type="text" name="Config[diniyah_mapel_<?= $m ?>]" class="form-control form-control-sm mb-2" value="<?= Html::encode($config["diniyah_mapel_{$m}"] ?? '') ?>">
                                    <label class="form-label small fw-bold">Keterangan:</label>
                                    <input type="text" name="Config[diniyah_mapel_<?= $m ?>_desc]" class="form-control form-control-sm" value="<?= Html::encode($config["diniyah_mapel_{$m}_desc"] ?? '') ?>">
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 5. NILAI KARAKTER -->
                <div class="tab-pane fade" id="tab-nilai" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-award text-info me-2"></i> Konfigurasi 4 Pilar Nilai & Karakter
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Subjudul Tag:</label>
                            <input type="text" name="Config[nilai_subjudul]" class="form-control" value="<?= Html::encode($config['nilai_subjudul'] ?? 'Nilai & Karakter') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Judul Bagian:</label>
                            <input type="text" name="Config[nilai_judul]" class="form-control" value="<?= Html::encode($config['nilai_judul'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Deskripsi Pengantar:</label>
                            <textarea name="Config[nilai_deskripsi]" class="form-control" rows="2"><?= Html::encode($config['nilai_deskripsi'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="row g-3 mt-3 pt-3 border-top">
                        <?php for ($n = 1; $n <= 4; $n++): ?>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light">
                                    <label class="form-label small fw-bold">Pilar Nilai <?= $n ?> - Judul:</label>
                                    <input type="text" name="Config[nilai_<?= $n ?>_judul]" class="form-control form-control-sm mb-2" value="<?= Html::encode($config["nilai_{$n}_judul"] ?? '') ?>">
                                    <label class="form-label small fw-bold">Deskripsi:</label>
                                    <input type="text" name="Config[nilai_<?= $n ?>_desc]" class="form-control form-control-sm" value="<?= Html::encode($config["nilai_{$n}_desc"] ?? '') ?>">
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 6. TESTIMONI -->
                <div class="tab-pane fade" id="tab-testi" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-comments text-success me-2"></i> Konfigurasi Testimonial Santri, Alumni & Wali Murid
                    </h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Subjudul Tag:</label>
                            <input type="text" name="Config[testi_subjudul]" class="form-control" value="<?= Html::encode($config['testi_subjudul'] ?? '') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Judul Bagian:</label>
                            <input type="text" name="Config[testi_judul]" class="form-control" value="<?= Html::encode($config['testi_judul'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Deskripsi Pengantar:</label>
                            <input type="text" name="Config[testi_deskripsi]" class="form-control" value="<?= Html::encode($config['testi_deskripsi'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row g-4 border-top pt-3">
                        <?php for ($t = 1; $t <= 3; $t++): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="p-3 border rounded-3 bg-light h-100">
                                    <h6 class="fw-bold text-success mb-3"><i class="fas fa-user-check me-1"></i> Testimoni <?= $t ?></h6>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold">Nama Tokoh:</label>
                                        <input type="text" name="Config[testi_<?= $t ?>_nama]" class="form-control form-control-sm" value="<?= Html::encode($config["testi_{$t}_nama"] ?? '') ?>">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold">Peran / Profesi:</label>
                                        <input type="text" name="Config[testi_<?= $t ?>_role]" class="form-control form-control-sm" value="<?= Html::encode($config["testi_{$t}_role"] ?? '') ?>">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold">Badge Verifikasi:</label>
                                        <input type="text" name="Config[testi_<?= $t ?>_badge]" class="form-control form-control-sm" value="<?= Html::encode($config["testi_{$t}_badge"] ?? 'Wali Santri Terverifikasi') ?>">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold">URL Foto Profil:</label>
                                        <input type="text" name="Config[testi_<?= $t ?>_foto]" class="form-control form-control-sm" value="<?= Html::encode($config["testi_{$t}_foto"] ?? '') ?>">
                                    </div>
                                    <div>
                                        <label class="form-label small fw-bold">Isi Testimoni:</label>
                                        <textarea name="Config[testi_<?= $t ?>_teks]" class="form-control form-control-sm" rows="3"><?= Html::encode($config["testi_{$t}_teks"] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 7. FAQ -->
                <div class="tab-pane fade" id="tab-faq" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-question-circle text-danger me-2"></i> Konfigurasi FAQ (Tanya Jawab Seputar Pendaftaran & Layanan)
                    </h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Subjudul Tag:</label>
                            <input type="text" name="Config[faq_subjudul]" class="form-control" value="<?= Html::encode($config['faq_subjudul'] ?? 'Tanya Jawab') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Judul Bagian:</label>
                            <input type="text" name="Config[faq_judul]" class="form-control" value="<?= Html::encode($config['faq_judul'] ?? 'Pertanyaan yang Sering Diajukan') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Deskripsi Pengantar:</label>
                            <input type="text" name="Config[faq_deskripsi]" class="form-control" value="<?= Html::encode($config['faq_deskripsi'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row g-4 border-top pt-3">
                        <?php for ($f = 1; $f <= 4; $f++): ?>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light h-100">
                                    <h6 class="fw-bold text-dark mb-2">FAQ #<?= $f ?></h6>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold">Pertanyaan:</label>
                                        <input type="text" name="Config[faq_<?= $f ?>_tanya]" class="form-control form-control-sm" value="<?= Html::encode($config["faq_{$f}_tanya"] ?? '') ?>">
                                    </div>
                                    <div>
                                        <label class="form-label small fw-bold">Jawaban (Mendukung HTML):</label>
                                        <textarea name="Config[faq_<?= $f ?>_jawab]" class="form-control form-control-sm" rows="3"><?= Html::encode($config["faq_{$f}_jawab"] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 8. KONTAK & PETA -->
                <div class="tab-pane fade" id="tab-kontak" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-map-marked-alt text-primary me-2"></i> Konfigurasi Lokasi, Kontak & Peta Google Maps
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nama Kampus / Gedung:</label>
                            <input type="text" name="Config[kontak_kampus_nama]" class="form-control" value="<?= Html::encode($config['kontak_kampus_nama'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Subnama / Kategori Layanan:</label>
                            <input type="text" name="Config[kontak_subnama]" class="form-control" value="<?= Html::encode($config['kontak_subnama'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Alamat Lengkap:</label>
                            <textarea name="Config[kontak_alamat]" class="form-control" rows="2"><?= Html::encode($config['kontak_alamat'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Nomor WhatsApp / Hotline:</label>
                            <input type="text" name="Config[kontak_whatsapp]" class="form-control" value="<?= Html::encode($config['kontak_whatsapp'] ?? '') ?>">
                            <small class="text-muted">Contoh: <code>+62 812-3456-7890</code></small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Email Resmi:</label>
                            <input type="email" name="Config[kontak_email]" class="form-control" value="<?= Html::encode($config['kontak_email'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Jam Pelayanan Kantor:</label>
                            <input type="text" name="Config[kontak_jam_pelayanan]" class="form-control" value="<?= Html::encode($config['kontak_jam_pelayanan'] ?? 'Senin - Sabtu: 08.00 - 16.00 WIB') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Link Petunjuk Arah Google Maps (Buka Tab):</label>
                            <input type="text" name="Config[kontak_maps_link]" class="form-control" value="<?= Html::encode($config['kontak_maps_link'] ?? '') ?>">
                            <small class="text-muted">Link share peta, e.g. <code>https://maps.app.goo.gl/...</code></small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">URL Embed Google Maps (Iframe):</label>
                            <input type="text" name="Config[kontak_maps_url]" class="form-control" value="<?= Html::encode($config['kontak_maps_url'] ?? '') ?>">
                            <small class="text-muted">URL parameter <code>output=embed</code> untuk iframe tampilan peta.</small>
                        </div>
                    </div>
                </div>

                <!-- 9. CTA PPDB -->
                <div class="tab-pane fade" id="tab-cta" role="tabpanel">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-4">
                        <i class="fas fa-bullhorn text-warning me-2"></i> Konfigurasi Call-To-Action (CTA) PPDB Online
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Badge Status CTA:</label>
                            <input type="text" name="Config[cta_badge]" class="form-control" value="<?= Html::encode($config['cta_badge'] ?? 'PPDB TP 2026/2027 Dibuka') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Judul Ajakan CTA:</label>
                            <input type="text" name="Config[cta_judul]" class="form-control" value="<?= Html::encode($config['cta_judul'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Deskripsi Ajakan Pendaftaran:</label>
                            <textarea name="Config[cta_deskripsi]" class="form-control" rows="3"><?= Html::encode($config['cta_deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Nomor WhatsApp Admin PPDB:</label>
                            <input type="text" name="Config[cta_wa_nomor]" class="form-control" value="<?= Html::encode($config['cta_wa_nomor'] ?? '') ?>" placeholder="628xxxxxxxx">
                            <small class="text-muted">Awali dengan 62 (tanpa tanda + atau spasi).</small>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Template Pesan WhatsApp Otomatis:</label>
                            <input type="text" name="Config[cta_wa_teks]" class="form-control" value="<?= Html::encode($config['cta_wa_teks'] ?? '') ?>">
                            <small class="text-muted">Pesan otomatis yang terisi saat calon santri klik tombol WhatsApp.</small>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="card-footer bg-light p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <?= Html::a('<i class="fas fa-undo me-1"></i> Reset ke Standar Template', ['reset-landing-config', 'id' => $tenant->id], [
                    'class' => 'btn btn-outline-danger fw-bold',
                    'data-method' => 'post',
                    'data-confirm' => 'Yakin ingin mereset seluruh kustomisasi konten landing page tenant ini kembali ke konfigurasi bawaan template?',
                ]) ?>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= $landingUrl ?>" target="_blank" class="btn btn-outline-primary fw-bold">
                    <i class="fas fa-eye me-1"></i> Preview Saat Ini
                </a>
                <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm" style="background: var(--grad-primary); border: 1px solid var(--emerald-600); border-radius: var(--radius-md);">
                    <i class="fas fa-save me-1"></i> Simpan Seluruh Perubahan Konten
                </button>
            </div>
        </div>
    </div>

    <?= Html::endForm() ?>
</div>
