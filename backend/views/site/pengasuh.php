<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Executive Dashboard - Pengasuh';
$this->params['breadcrumbs'][] = $this->title;
$this->params['hideHeader'] = true; // Sembunyikan default header agar Executive Hero Banner menjadi command center tunggal
$this->registerJsFile('https://cdn.jsdelivr.net/npm/chart.js@4.4.7', ['position' => \yii\web\View::POS_HEAD]);

// Inisialisasi fallback jika belum ter-inject dari controller
$totalSantri = $totalSantri ?? 0;
$santriPutra = $santriPutra ?? 0;
$santriPutri = $santriPutri ?? 0;
$santriMukim = $santriMukim ?? 0;
$santriNonMukim = $santriNonMukim ?? 0;
$pctMukim = $pctMukim ?? 0;
$pctNonMukim = $pctNonMukim ?? 0;

$totalGuru = $totalGuru ?? 0;
$totalUnit = $totalUnit ?? 0;
$rasioSantriGuru = $rasioSantriGuru ?? 0;

$totalUangSaku = $totalUangSaku ?? 0;
$uangMasukHariIni = $uangMasukHariIni ?? 0;
$uangKeluarHariIni = $uangKeluarHariIni ?? 0;
$transaksiKantinHariIni = $transaksiKantinHariIni ?? 0;

$tagihanLunas = $tagihanLunas ?? 0;
$tagihanBelum = $tagihanBelum ?? 0;
$totalTagihan = $totalTagihan ?? 0;
$pctLunas = $pctLunas ?? 0;
$totalNominalTagihan = $totalNominalTagihan ?? 0;
$totalPembayaranBulanIni = $totalPembayaranBulanIni ?? 0;

$hadir = $hadir ?? 0;
$sakit = $sakit ?? 0;
$izin = $izin ?? 0;
$alpa = $alpa ?? 0;
$totalAbsen = $totalAbsen ?? 0;
$pctHadir = $pctHadir ?? 0;
$pctSakit = $pctSakit ?? 0;
$pctIzin = $pctIzin ?? 0;
$pctAlpa = $pctAlpa ?? 0;

$santriPulangAktif = $santriPulangAktif ?? 0;
$santriTerlambat = $santriTerlambat ?? 0;
$santriSakitAktif = $santriSakitAktif ?? 0;
$kunjunganHariIni = $kunjunganHariIni ?? 0;
$pelanggaranBulanIni = $pelanggaranBulanIni ?? 0;
$pelanggaranDipanggilPengasuh = $pelanggaranDipanggilPengasuh ?? 0;

$aktivitasTransaksi = $aktivitasTransaksi ?? [];
$totalPemasukanBulanIni = $totalPemasukanBulanIni ?? 0;
$totalPengeluaranBulanIni = $totalPengeluaranBulanIni ?? 0;
$surplusBulanIni = $surplusBulanIni ?? 0;
$sebaranUnit = $sebaranUnit ?? [];
$sebaranKomplek = $sebaranKomplek ?? [];
$listSantriSakit = $listSantriSakit ?? [];
$listSantriPulang = $listSantriPulang ?? [];
$listAgendaMendatang = $listAgendaMendatang ?? [];
$presensiPerKategori = $presensiPerKategori ?? [];
$listSantriBolos = $listSantriBolos ?? [];
$totalSantriBolosHariIni = $totalSantriBolosHariIni ?? count($listSantriBolos);
$canSeePondokAnalytics = !empty($canSeePondokAnalytics);
$canSeeSekolahAnalytics = !empty($canSeeSekolahAnalytics);
$pondokMasukLabelsArr = !empty($pondokMasukLabels) ? $pondokMasukLabels : [date('Y')];
$pondokMasukDataArr = !empty($pondokMasukData) ? $pondokMasukData : [0];
$pondokMasukTotal = (int)($pondokMasukTotal ?? 0);
$sekolahMasukLabelsArr = !empty($sekolahMasukLabels) ? $sekolahMasukLabels : [date('Y')];
$sekolahMasukDataArr = !empty($sekolahMasukData) ? $sekolahMasukData : [0];
$sekolahMasukTotal = (int)($sekolahMasukTotal ?? 0);
$sekolahUnitBreakdown = $sekolahUnitBreakdown ?? [];
$currentIdentity = Yii::$app->user->identity ?? null;
$isPengasuhOnly = ($currentIdentity instanceof \common\models\User) && $currentIdentity->isPengasuh();
?>

<div class="site-pengasuh-executive">

    <!-- ========================================================================= -->
    <!-- 👑 1. ROYAL HERO WELCOME & EXECUTIVE COMMAND HEADER                       -->
    <!-- ========================================================================= -->
    <div class="card border-0 shadow-lg mb-4 executive-hero-banner overflow-hidden position-relative">
        <div class="hero-decorative-circle"></div>
        <div class="card-body p-4 p-lg-5 position-relative z-1">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                
                <!-- Left: Salutation & Identity -->
                <div>
                    <div class="d-inline-flex align-items-center gap-2 mb-2 px-3 py-1 rounded-pill hero-status-pill">
                        <span class="pulse-indicator"></span>
                        <span class="text-uppercase fw-semibold" style="letter-spacing: 0.08em; font-size: 0.72rem; color: #fde68a;">
                            <i class="fas fa-crown text-warning me-1"></i> Khidmah & Kepemimpinan Tertinggi Pesantren
                        </span>
                    </div>
                    
                    <h1 class="fw-extrabold text-white mb-2 hero-title">
                        Assalamu'alaikum, Pengasuh <span class="hero-accent-name">Kyai Abdan</span> <i class="fas fa-praying-hands text-warning ms-1"></i>
                    </h1>
                    <p class="text-white-50 mb-0 hero-subtitle" style="font-size: 1.02rem; max-width: 680px;">
                        Pusat kendali eksekutif untuk memantau keselamatan santri, kedisiplinan asrama, progres akademik, dan tata kelola finansial pesantren secara <em>real-time</em>.
                    </p>
                </div>

                <!-- Right: Date, Live Clock & Fast Mode Switch -->
                <div class="text-lg-end d-flex flex-column align-items-lg-end gap-2">
                    <div class="hero-clock-box px-3 py-2 rounded-3 text-start text-lg-end">
                        <div class="text-white fw-bold d-flex align-items-center justify-content-lg-end gap-2" style="font-size: 1.1rem;">
                            <i class="far fa-calendar-alt text-warning"></i>
                            <span><?= date('d F Y') ?></span>
                        </div>
                        <div class="d-flex align-items-center justify-content-lg-end gap-2 mt-1">
                            <span class="badge bg-dark bg-opacity-50 text-emerald-300 font-monospace border border-success border-opacity-25 px-2 py-1" id="liveExecutiveClock" style="font-size: 0.85rem; letter-spacing: 0.05em;">
                                <?= date('H:i:s') ?> WIB
                            </span>
                            <span class="text-white-50" style="font-size: 0.75rem;"><i class="fas fa-satellite-dish text-success me-1"></i> Live</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-1">
                        <?php if ($isPengasuhOnly): ?>
                            <a href="<?= Url::to(['/ai-assistant/index']) ?>" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold text-dark hero-scan-btn shadow-sm">
                                <i class="fas fa-wand-magic-sparkles me-1"></i> Asisten AI
                            </a>
                            <a href="<?= Url::to(['/sesi-absensi/monitoring-guru']) ?>" class="btn btn-outline-light btn-sm rounded-pill px-3 hero-action-btn">
                                <i class="fas fa-chalkboard-teacher me-1 text-warning"></i> Monitor Live
                            </a>
                        <?php else: ?>
                            <a href="<?= Url::to(['/site/index']) ?>" class="btn btn-outline-light btn-sm rounded-pill px-3 hero-action-btn">
                                <i class="fas fa-th-large me-1 text-warning"></i> Dashboard Umum
                            </a>
                            <a href="<?= Url::to(['/santri/scan']) ?>" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold text-dark hero-scan-btn shadow-sm">
                                <i class="fas fa-qrcode me-1"></i> Scanner Santri
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 🛡️ 2. ASRAMA & KAMTIB SENTINEL BAR (PERHATIAN KHUSUS PENGASUH)             -->
    <!-- ========================================================================= -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="sentinel-container p-3 rounded-4 shadow-sm bg-white border border-light d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="sentinel-icon-circle rounded-circle d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="fas fa-shield-alt text-emerald"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.95rem;">Monitoring Kamtib & Keamanan Santri Hari Ini</h6>
                        <small class="text-muted" style="font-size: 0.78rem;">Status izin keluar, kesehatan santri di asrama/UKS, dan tamu kunjungan.</small>
                    </div>
                </div>

                <div class="sentinel-pills-grid d-flex flex-wrap align-items-center gap-2">
                    <!-- Santri Izin Pulang -->
                    <a href="<?= $isPengasuhOnly ? '#perhatianPengasuhSection' : Url::to(['/santri-pulang/index']) ?>" class="sentinel-pill text-decoration-none d-flex align-items-center gap-2 px-3 py-2 rounded-pill <?= $santriTerlambat > 0 ? 'sentinel-warning' : 'sentinel-neutral' ?>">
                        <i class="fas fa-walking <?= $santriTerlambat > 0 ? 'text-danger' : 'text-primary' ?>" aria-hidden="true"></i>
                        <span class="sentinel-label">Izin Pulang:</span>
                        <strong class="sentinel-value"><?= $santriPulangAktif ?> Santri</strong>
                        <?php if ($santriTerlambat > 0): ?>
                            <span class="badge bg-danger text-white rounded-pill px-2 py-1" style="font-size: 0.68rem;">
                                <?= $santriTerlambat ?> Terlambat!
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- Santri Sakit / UKS -->
                    <a href="<?= $isPengasuhOnly ? '#perhatianPengasuhSection' : Url::to(['/santri-sakit/index']) ?>" class="sentinel-pill text-decoration-none d-flex align-items-center gap-2 px-3 py-2 rounded-pill <?= $santriSakitAktif > 0 ? 'sentinel-amber' : 'sentinel-neutral' ?>">
                        <i class="fas fa-heartbeat <?= $santriSakitAktif > 0 ? 'text-warning' : 'text-success' ?>" aria-hidden="true"></i>
                        <span class="sentinel-label">Rawat UKS:</span>
                        <strong class="sentinel-value"><?= $santriSakitAktif ?> Santri</strong>
                        <?php if ($santriSakitAktif == 0): ?>
                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-0" style="font-size: 0.68rem;">Nihil</span>
                        <?php endif; ?>
                    </a>

                    <!-- Penjengukan / Sambangan Wali -->
                    <a href="<?= $isPengasuhOnly ? Url::to(['/ai-assistant/index']) : Url::to(['/penjengukan-santri/index']) ?>" class="sentinel-pill text-decoration-none d-flex align-items-center gap-2 px-3 py-2 rounded-pill sentinel-neutral">
                        <i class="fas fa-users text-info" aria-hidden="true"></i>
                        <span class="sentinel-label">Kunjungan Wali:</span>
                        <strong class="sentinel-value"><?= $kunjunganHariIni ?> Tamu</strong>
                    </a>

                    <!-- Kedisiplinan / Ta'zir -->
                    <a href="<?= $isPengasuhOnly ? Url::to(['/ai-assistant/index']) : Url::to(['/pelanggaran-santri/index']) ?>" class="sentinel-pill text-decoration-none d-flex align-items-center gap-2 px-3 py-2 rounded-pill <?= $pelanggaranDipanggilPengasuh > 0 ? 'sentinel-danger' : 'sentinel-neutral' ?>">
                        <i class="fas fa-gavel <?= $pelanggaranDipanggilPengasuh > 0 ? 'text-danger' : 'text-secondary' ?>" aria-hidden="true"></i>
                        <span class="sentinel-label">Kasus Bulan Ini:</span>
                        <strong class="sentinel-value"><?= $pelanggaranBulanIni ?></strong>
                        <?php if ($pelanggaranDipanggilPengasuh > 0): ?>
                            <span class="badge bg-danger rounded-pill px-2 py-1" style="font-size: 0.68rem;">
                                <?= $pelanggaranDipanggilPengasuh ?> Butuh Arahan
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 📊 3. THE 4 GRAND EXECUTIVE KPI CARDS                                     -->
    <!-- ========================================================================= -->
    <div class="row g-3 g-xl-4 mb-4">
        
        <!-- CARD 1: TOTAL SANTRI & DEMOGRAFI -->
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm executive-kpi-card h-100 kpi-border-emerald">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="kpi-tag-label text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.06em;">Total Santri Aktif</span>
                            <div class="kpi-icon-badge bg-emerald-soft text-emerald rounded-3">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h2 class="fw-extrabold text-dark m-0 kpi-main-number"><?= number_format($totalSantri, 0, ',', '.') ?></h2>
                            <span class="text-muted fw-semibold" style="font-size: 0.88rem;">Santri</span>
                        </div>
                    </div>
                    
                    <div class="mt-3 pt-3 border-top border-light">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-emerald-soft text-emerald px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="fas fa-mars me-1"></i> <?= $santriPutra ?> Putra
                            </span>
                            <span class="badge bg-purple-soft text-purple px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="fas fa-venus me-1"></i> <?= $santriPutri ?> Putri
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 0.76rem;">
                            <span><i class="fas fa-home text-emerald me-1"></i> <?= $santriMukim ?> Mukim (<?= $pctMukim ?>%)</span>
                            <span><?= $santriNonMukim ?> Non-Mukim</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 2: DEWAN ASATIDZ & UNIT -->
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm executive-kpi-card h-100 kpi-border-sky">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="kpi-tag-label text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.06em;">Dewan Asatidz & Guru</span>
                            <div class="kpi-icon-badge bg-sky-soft text-sky rounded-3">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h2 class="fw-extrabold text-dark m-0 kpi-main-number"><?= number_format($totalGuru, 0, ',', '.') ?></h2>
                            <span class="text-muted fw-semibold" style="font-size: 0.88rem;">Pendidik</span>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-top border-light">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-sky-soft text-sky px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="fas fa-university me-1"></i> <?= $totalUnit ?> Unit Lembaga
                            </span>
                            <span class="badge bg-emerald-soft text-emerald px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="fas fa-check-circle me-1"></i> Rasio 1 : <?= $rasioSantriGuru ?>
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 0.76rem;">
                            <span><i class="fas fa-book-reader text-sky me-1"></i> KBM Formal & Diniyah</span>
                            <span class="text-success fw-semibold">Aktif Berjalan</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 3: SIRKULASI DOMPET SANTRI -->
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm executive-kpi-card h-100 kpi-border-gold">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="kpi-tag-label text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.06em;">Uang Saku Beredar</span>
                            <div class="kpi-icon-badge bg-gold-soft text-gold rounded-3">
                                <i class="fas fa-wallet"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h2 class="fw-extrabold text-dark m-0 kpi-main-number">Rp <?= number_format($totalUangSaku, 0, ',', '.') ?></h2>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-top border-light">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-gold-soft text-gold px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="fas fa-store me-1"></i> Jajan Hari Ini: Rp <?= number_format($transaksiKantinHariIni, 0, ',', '.') ?>
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 0.76rem;">
                            <span><i class="fas fa-arrow-circle-down text-success me-1"></i> Masuk Bulan Ini</span>
                            <span class="text-dark fw-bold">Rp <?= number_format($totalPembayaranBulanIni, 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 4: KEPATUHAN SPP & SYAHRIAH -->
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm executive-kpi-card h-100 kpi-border-purple">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="kpi-tag-label text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.06em;">Kepatuhan SPP / Syahriah</span>
                            <div class="kpi-icon-badge bg-purple-soft text-purple rounded-3">
                                <i class="fas fa-file-invoice-dollar"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h2 class="fw-extrabold text-dark m-0 kpi-main-number"><?= $pctLunas ?>%</h2>
                            <span class="text-muted fw-semibold" style="font-size: 0.88rem;">(<?= $tagihanLunas ?> dari <?= $totalTagihan ?>)</span>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-top border-light">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-emerald-soft text-emerald px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="fas fa-check-circle me-1"></i> <?= $tagihanLunas ?> Lunas
                            </span>
                            <span class="badge bg-rose-soft text-rose px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="fas fa-exclamation-circle me-1"></i> <?= $tagihanBelum ?> Tunggakan
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 0.76rem;">
                            <span><i class="fas fa-coins text-warning me-1"></i> Tagihan Total</span>
                            <span class="text-dark fw-bold">Rp <?= number_format($totalNominalTagihan, 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- 🏛️ 4. MAIN EXECUTIVE ANALYTICS & MONITORING GRID                         -->
    <!-- ========================================================================= -->
    <div class="row g-3 g-xl-4 mb-4">
        
        <!-- ===================================================================== -->
        <!-- 🌟 KOLOM KIRI: PRESENSI, GRAFIK KEPATUHAN & KOMPOSISI (7 COLUMNS)   -->
        <!-- ===================================================================== -->
        <div class="col-lg-7">
            
            <!-- CARD 1: REKAP PRESENSI HARIAN -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 executive-content-card">
                <div class="card-header bg-white border-bottom border-light py-3 px-4 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div class="header-icon-wrap bg-emerald-soft text-emerald rounded-3">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.95rem;">Rekap Presensi KBM Santri Hari Ini</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Status kehadiran santri di seluruh unit lembaga</small>
                        </div>
                    </div>
                    <span class="badge bg-light text-dark border px-3 py-1 fw-bold rounded-pill" style="font-size: 0.75rem;">
                        Tercatat: <?= $totalAbsen ?> Santri
                    </span>
                </div>
                
                <div class="card-body p-4">
                    <?php if ($totalAbsen == 0): ?>
                        <div class="text-center py-4 px-3 rounded-4 bg-light bg-opacity-50 border border-dashed border-2">
                            <div class="mb-2 d-inline-flex p-3 rounded-circle bg-white shadow-xs text-muted">
                                <i class="fas fa-coffee fa-2x text-emerald-600"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Presensi KBM Hari Ini Belum Dimulai / Hari Libur</h6>
                            <p class="text-muted mx-auto mb-3" style="max-width: 440px; font-size: 0.83rem;">
                                Belum ada aktivitas presensi KBM yang discan oleh dewan asatidz hari ini. Seluruh <?= $totalSantri ?> santri berstatus stand-by di lingkungan pesantren.
                            </p>
                            <a href="<?= Url::to(['/sesi-absensi/monitoring-guru']) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold">
                                <i class="fas fa-eye me-1"></i> Buka Monitor Kehadiran Live
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <!-- Progress Hadir -->
                            <div class="progress-executive-group">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark" style="font-size: 0.84rem;">
                                        <i class="fas fa-check-circle text-success me-1"></i> Hadir Mengikuti KBM
                                    </span>
                                    <span class="fw-bold text-success" style="font-size: 0.84rem;"><?= $hadir ?> Santri (<?= $pctHadir ?>%)</span>
                                </div>
                                <div class="progress" style="height: 9px; border-radius: 6px; background-color: #f1f5f9;">
                                    <div class="progress-bar bg-success" style="width: <?= $pctHadir ?>%; border-radius: 6px;"></div>
                                </div>
                            </div>

                            <!-- Progress Sakit -->
                            <div class="progress-executive-group">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark" style="font-size: 0.84rem;">
                                        <i class="fas fa-heartbeat text-warning me-1"></i> Izin Sakit
                                    </span>
                                    <span class="fw-bold text-warning" style="font-size: 0.84rem;"><?= $sakit ?> Santri (<?= $pctSakit ?>%)</span>
                                </div>
                                <div class="progress" style="height: 9px; border-radius: 6px; background-color: #f1f5f9;">
                                    <div class="progress-bar bg-warning" style="width: <?= $pctSakit ?>%; border-radius: 6px;"></div>
                                </div>
                            </div>

                            <!-- Progress Izin -->
                            <div class="progress-executive-group">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark" style="font-size: 0.84rem;">
                                        <i class="fas fa-envelope-open-text text-info me-1"></i> Izin Keperluan Lain
                                    </span>
                                    <span class="fw-bold text-info" style="font-size: 0.84rem;"><?= $izin ?> Santri (<?= $pctIzin ?>%)</span>
                                </div>
                                <div class="progress" style="height: 9px; border-radius: 6px; background-color: #f1f5f9;">
                                    <div class="progress-bar bg-info" style="width: <?= $pctIzin ?>%; border-radius: 6px;"></div>
                                </div>
                            </div>

                            <!-- Progress Alpa -->
                            <div class="progress-executive-group">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark" style="font-size: 0.84rem;">
                                        <i class="fas fa-times-circle text-danger me-1"></i> Tanpa Keterangan / Alpa
                                    </span>
                                    <span class="fw-bold text-danger" style="font-size: 0.84rem;"><?= $alpa ?> Santri (<?= $pctAlpa ?>%)</span>
                                </div>
                                <div class="progress" style="height: 9px; border-radius: 6px; background-color: #f1f5f9;">
                                    <div class="progress-bar bg-danger" style="width: <?= $pctAlpa ?>%; border-radius: 6px;"></div>
                                </div>
                            </div>
                            <?php if (!empty($presensiPerKategori)): ?>
                                <div class="pt-3 mt-1 border-top border-light">
                                    <div class="small fw-bold text-muted text-uppercase mb-2" style="font-size: 0.7rem;">Rincian Scan per Kategori Hari Ini</div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($presensiPerKategori as $pk): ?>
                                            <span class="badge bg-light text-dark border rounded-pill px-3 py-2" style="font-size: 0.74rem;">
                                                <strong><?= Html::encode($pk['kategori']) ?>:</strong> <?= (int)$pk['hadir'] ?>/<?= (int)$pk['total'] ?> Hadir
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CARD 1B: RINGKASAN ARUS KAS LEMBAGA BULAN INI & SEBARAN SANTRI -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 executive-content-card">
                <div class="card-header bg-white border-bottom border-light py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="header-icon-wrap bg-gold-soft text-gold rounded-3">
                            <i class="fas fa-scale-balanced"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.95rem;">Ringkasan Arus Kas Lembaga (<?= date('F Y') ?>)</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Pemasukan SPP &amp; eksternal dibandingkan pengeluaran kas &amp; penggajian</small>
                        </div>
                    </div>
                    <span class="badge <?= $surplusBulanIni >= 0 ? 'bg-emerald-soft text-emerald' : 'bg-rose-soft text-rose' ?> px-3 py-1 rounded-pill fw-bold" style="font-size: 0.74rem;">
                        <?= $surplusBulanIni >= 0 ? 'Surplus' : 'Defisit' ?>
                    </span>
                </div>
                <div class="card-body p-3 p-sm-4">
                    <div class="row g-2 g-sm-3 mb-3">
                        <div class="col-12 col-sm-4">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <div class="text-muted small fw-semibold mb-1" style="font-size: 0.72rem;">Total Pemasukan</div>
                                <div class="fw-extrabold text-success text-break" style="font-size: 1.05rem;">Rp <?= number_format($totalPemasukanBulanIni, 0, ',', '.') ?></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <div class="text-muted small fw-semibold mb-1" style="font-size: 0.72rem;">Total Pengeluaran</div>
                                <div class="fw-extrabold text-danger text-break" style="font-size: 1.05rem;">Rp <?= number_format($totalPengeluaranBulanIni, 0, ',', '.') ?></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <div class="p-3 rounded-3 <?= $surplusBulanIni >= 0 ? 'bg-emerald-soft' : 'bg-rose-soft' ?> border h-100">
                                <div class="small fw-semibold mb-1" style="font-size: 0.72rem;">Selisih Bersih</div>
                                <div class="fw-extrabold text-break" style="font-size: 1.05rem;"><?= $surplusBulanIni >= 0 ? '+' : '-' ?> Rp <?= number_format(abs($surplusBulanIni), 0, ',', '.') ?></div>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($sebaranUnit) || !empty($sebaranKomplek)): ?>
                        <div class="row g-3 pt-2 border-top border-light">
                            <?php if (!empty($sebaranUnit)): ?>
                                <div class="col-12 col-sm-6">
                                    <div class="small fw-bold text-muted text-uppercase mb-2" style="font-size: 0.7rem;">
                                        <i class="fas fa-school text-sky me-1"></i> Sebaran Santri per Unit
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($sebaranUnit as $su): ?>
                                            <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.74rem;">
                                                <?= Html::encode($su['nama_unit']) ?>: <strong><?= (int)$su['total'] ?></strong>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($sebaranKomplek)): ?>
                                <div class="col-12 col-sm-6">
                                    <div class="small fw-bold text-muted text-uppercase mb-2" style="font-size: 0.7rem;">
                                        <i class="fas fa-building text-emerald me-1"></i> Sebaran per Komplek Asrama
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($sebaranKomplek as $sk): ?>
                                            <span class="badge bg-emerald-soft text-emerald rounded-pill px-2 py-1" style="font-size: 0.74rem;">
                                                <?= Html::encode($sk['komplek']) ?>: <strong><?= (int)$sk['total'] ?></strong>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CARD 2 & 3: DUA GRAFIK CIRCULAR DONUT DALAM 1 ROW -->
            <div class="row g-3">
                
                <!-- GRAFIK 1: KOMPOSISI SANTRI -->
                <div class="col-sm-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 executive-content-card">
                        <div class="card-body p-4 text-center d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-center gap-2 mb-3">
                                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                        <i class="fas fa-users text-emerald me-1"></i> Komposisi Asrama
                                    </span>
                                </div>

                                <div class="position-relative d-inline-block my-2">
                                    <svg width="130" height="130" viewBox="0 0 36 36" class="circular-chart">
                                        <path class="circle-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#e2e8f0" stroke-width="3.2"/>
                                        <path class="circle" stroke-dasharray="<?= $pctMukim ?>, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#059669" stroke-width="3.2" stroke-linecap="round" />
                                    </svg>
                                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                                        <h3 class="fw-extrabold text-emerald m-0" style="font-size: 1.45rem;"><?= $pctMukim ?>%</h3>
                                        <span class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.05em;">Mukim</span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-3 border-top border-light mt-3">
                                <div class="d-flex justify-content-center gap-2">
                                    <span class="badge bg-emerald-soft text-emerald px-3 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        <?= $santriMukim ?> Santri Mukim
                                    </span>
                                    <span class="badge bg-light text-muted border px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        <?= $santriNonMukim ?> Non-Mukim
                                    </span>
                                </div>
                                <small class="text-muted d-block mt-2" style="font-size: 0.72rem;">
                                    Prioritas pengawasan asrama & kedisiplinan 24 jam.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- GRAFIK 2: KEPATUHAN SPP & MAKAN -->
                <div class="col-sm-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 executive-content-card">
                        <div class="card-body p-4 text-center d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-center gap-2 mb-3">
                                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                        <i class="fas fa-file-invoice-dollar text-warning me-1"></i> Realisasi SPP Bulan Ini
                                    </span>
                                </div>

                                <div class="position-relative d-inline-block my-2">
                                    <svg width="130" height="130" viewBox="0 0 36 36" class="circular-chart">
                                        <path class="circle-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#e2e8f0" stroke-width="3.2"/>
                                        <path class="circle" stroke-dasharray="<?= $pctLunas ?>, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#f59e0b" stroke-width="3.2" stroke-linecap="round" />
                                    </svg>
                                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                                        <h3 class="fw-extrabold text-gold m-0" style="font-size: 1.45rem; color: #d97706 !important;"><?= $pctLunas ?>%</h3>
                                        <span class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.05em;">Lunas</span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-3 border-top border-light mt-3">
                                <div class="d-flex justify-content-center gap-2">
                                    <span class="badge bg-emerald-soft text-emerald px-3 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        <?= $tagihanLunas ?> Terbayar
                                    </span>
                                    <span class="badge bg-rose-soft text-rose px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        <?= $tagihanBelum ?> Belum Lunas
                                    </span>
                                </div>
                                <small class="text-muted d-block mt-2" style="font-size: 0.72rem;">
                                    Terkoneksi gerbang otomatis & mutasi bank.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- ===================================================================== -->
        <!-- 🌟 KOLOM KANAN: SHORTCUT VIP & LIVE WALLET FEED (5 COLUMNS)         -->
        <!-- ===================================================================== -->
        <div class="col-lg-5">
            
            <!-- CARD 1: AKSI CEPAT EKSEKUTIF PENGASUH -->
            <div class="card border-0 shadow-md text-white mb-4 rounded-4 executive-shortcut-card overflow-hidden">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom border-white border-opacity-10">
                        <div class="d-flex align-items-center gap-2">
                            <div class="shortcut-crown-badge rounded-circle d-flex align-items-center justify-content-center">
                                <i class="fas fa-crown text-warning"></i>
                            </div>
                            <h6 class="fw-bold text-white m-0" style="font-size: 0.95rem;">Akses Utama Pengasuh</h6>
                        </div>
                        <span class="badge rounded-pill px-3 py-1 fw-bold shortcut-tag">
                            EXECUTIVE SHORTCUT
                        </span>
                    </div>

                    <div class="d-flex flex-column gap-2 pt-1">
                        <!-- Tombol Utama: Asisten AI Pesantren (Untuk Pengasuh & Super Admin) -->
                        <a href="<?= Url::to(['/ai-assistant/index']) ?>" class="btn executive-btn-item w-100 text-start d-flex align-items-center justify-content-between rounded-3 px-3 py-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="btn-item-icon btn-icon-gold rounded-circle d-flex align-items-center justify-content-center">
                                    <i class="fas fa-wand-magic-sparkles"></i>
                                </div>
                                <div>
                                    <div class="btn-item-title text-white fw-bold" style="font-size: 0.88rem;">Buka Asisten AI Pesantren</div>
                                    <div class="btn-item-sub text-white-50" style="font-size: 0.72rem;">Tanya data santri, jadwal, absensi & analisis keuangan</div>
                                </div>
                            </div>
                            <i class="fas fa-chevron-right text-white-50 btn-item-arrow" style="font-size: 0.75rem;"></i>
                        </a>

                        <!-- Tombol Utama 2: Monitor Kehadiran Live (Untuk Pengasuh & Super Admin) -->
                        <a href="<?= Url::to(['/sesi-absensi/monitoring-guru']) ?>" class="btn executive-btn-item w-100 text-start d-flex align-items-center justify-content-between rounded-3 px-3 py-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="btn-item-icon btn-icon-sky rounded-circle d-flex align-items-center justify-content-center">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                </div>
                                <div>
                                    <div class="btn-item-title text-white fw-bold" style="font-size: 0.88rem;">Monitor Kehadiran Live</div>
                                    <div class="btn-item-sub text-white-50" style="font-size: 0.72rem;">Pantau kehadiran guru &amp; kelas berjalan real-time</div>
                                </div>
                            </div>
                            <i class="fas fa-chevron-right text-white-50 btn-item-arrow" style="font-size: 0.75rem;"></i>
                        </a>

                        <?php if (!$isPengasuhOnly): ?>
                        <!-- Tombol 1: Pantau Santri -->
                        <a href="<?= Url::to(['/santri/index']) ?>" class="btn executive-btn-item w-100 text-start d-flex align-items-center justify-content-between rounded-3 px-3 py-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="btn-item-icon btn-icon-emerald rounded-circle d-flex align-items-center justify-content-center">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <div>
                                    <div class="btn-item-title text-white fw-bold" style="font-size: 0.88rem;">Pantau Seluruh Data Santri</div>
                                    <div class="btn-item-sub text-white-50" style="font-size: 0.72rem;">Biodata lengkap, kamar, wali, dan riwayat</div>
                                </div>
                            </div>
                            <i class="fas fa-chevron-right text-white-50 btn-item-arrow" style="font-size: 0.75rem;"></i>
                        </a>

                        <!-- Tombol 3: Laporan Keuangan Pusat -->
                        <a href="<?= Url::to(['/laporan-keuangan/index']) ?>" class="btn executive-btn-item w-100 text-start d-flex align-items-center justify-content-between rounded-3 px-3 py-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="btn-item-icon btn-icon-sky rounded-circle d-flex align-items-center justify-content-center">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </div>
                                <div>
                                    <div class="btn-item-title text-white fw-bold" style="font-size: 0.88rem;">Laporan Keuangan & Kas Pusat</div>
                                    <div class="btn-item-sub text-white-50" style="font-size: 0.72rem;">Buku besar kas pondok, SPP, dan pengeluaran</div>
                                </div>
                            </div>
                            <i class="fas fa-chevron-right text-white-50 btn-item-arrow" style="font-size: 0.75rem;"></i>
                        </a>

                        <!-- Tombol 4: Tinjau Rapor & Prestasi -->
                        <a href="<?= Url::to(['/rapor/index']) ?>" class="btn executive-btn-item w-100 text-start d-flex align-items-center justify-content-between rounded-3 px-3 py-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="btn-item-icon btn-icon-purple rounded-circle d-flex align-items-center justify-content-center">
                                    <i class="fas fa-award"></i>
                                </div>
                                <div>
                                    <div class="btn-item-title text-white fw-bold" style="font-size: 0.88rem;">Tinjau Akademik & Rapor Santri</div>
                                    <div class="btn-item-sub text-white-50" style="font-size: 0.72rem;">Hasil ujian, capaian tahfidz, dan kelulusan</div>
                                </div>
                            </div>
                            <i class="fas fa-chevron-right text-white-50 btn-item-arrow" style="font-size: 0.75rem;"></i>
                        </a>

                        <!-- Tombol 5: Scanner Santri Terpadu -->
                        <a href="<?= Url::to(['/santri/scan']) ?>" class="btn executive-btn-item w-100 text-start d-flex align-items-center justify-content-between rounded-3 px-3 py-2 text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <div class="btn-item-icon btn-icon-rose rounded-circle d-flex align-items-center justify-content-center">
                                    <i class="fas fa-qrcode"></i>
                                </div>
                                <div>
                                    <div class="btn-item-title text-white fw-bold" style="font-size: 0.88rem;">Scanner Cek Data & Profil Santri</div>
                                    <div class="btn-item-sub text-white-50" style="font-size: 0.72rem;">Scan kartu santri & lihat analitik komprehensif</div>
                                </div>
                            </div>
                            <i class="fas fa-chevron-right text-white-50 btn-item-arrow" style="font-size: 0.75rem;"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- CARD 2: AKTIVITAS DOMPET SANTRI (LIVE TRANSACTION FEED) -->
            <div class="card border-0 shadow-sm rounded-4 executive-content-card">
                <div class="card-header bg-white border-bottom border-light py-3 px-4 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div class="header-icon-wrap bg-rose-soft text-rose rounded-3">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.95rem;">Aktivitas Dompet Santri</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Lalu lintas transaksi & jajan kantin terbaru</small>
                        </div>
                    </div>
                    <span class="badge bg-light text-muted border px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                        Real-Time
                    </span>
                </div>

                <div class="card-body p-0">
                    <ul class="list-group list-group-flush rounded-bottom-4">
                        <?php if (empty($aktivitasTransaksi)): ?>
                            <li class="list-group-item text-center text-muted py-4">
                                <i class="fas fa-receipt fa-2x mb-2 opacity-25"></i>
                                <div>Belum ada aktivitas transaksi dompet hari ini.</div>
                            </li>
                        <?php else: ?>
                            <?php
                                $trxSantriIds = array_values(array_unique(array_filter(\yii\helpers\ArrayHelper::getColumn($aktivitasTransaksi, 'santri_id'))));
                                $trxSantriMap = !empty($trxSantriIds)
                                    ? \common\models\Santri::find()->where(['id' => $trxSantriIds])->indexBy('id')->all()
                                    : [];
                            ?>
                            <?php foreach ($aktivitasTransaksi as $trx): ?>
                                <?php 
                                    $santri = (method_exists($trx, 'isRelationPopulated') && $trx->isRelationPopulated('santri') ? $trx->santri : null) ?: ($trxSantriMap[$trx->santri_id] ?? null);
                                    $namaSantri = $santri ? Html::encode($santri->nama_lengkap) : 'Santri #' . (int)$trx->santri_id;
                                    $nisSantri = $santri ? Html::encode($santri->nis) : '';
                                    
                                    $isMasuk = $trx->jenis_transaksi == 'Masuk';
                                    $nominalColor = $isMasuk ? 'text-success' : 'text-danger';
                                    $operator = $isMasuk ? '+' : '-';
                                ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4 transaction-feed-item border-light">
                                    <div class="d-flex align-items-center gap-3 overflow-hidden">
                                        <div class="trx-avatar-circle <?= $isMasuk ? 'trx-avatar-masuk' : 'trx-avatar-keluar' ?>">
                                            <i class="fas <?= $isMasuk ? 'fa-arrow-down' : 'fa-shopping-bag' ?>"></i>
                                        </div>
                                        <div class="text-truncate">
                                            <div class="fw-bold text-dark text-truncate" style="font-size: 0.85rem;">
                                                <?= $namaSantri ?>
                                                <?php if ($nisSantri): ?>
                                                    <span class="text-muted fw-normal" style="font-size: 0.72rem;">(<?= $nisSantri ?>)</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                                <i class="far fa-clock me-1"></i><?= date('d M, H:i', strtotime($trx->created_at)) ?> &bull; <?= Html::encode($trx->keterangan ?: 'Transaksi Dompet') ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="text-end flex-shrink-0 ps-2">
                                        <span class="fw-bold <?= $nominalColor ?>" style="font-size: 0.88rem;">
                                            <?= $operator ?> Rp <?= number_format($trx->nominal, 0, ',', '.') ?>
                                        </span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="card-footer bg-light bg-opacity-50 border-top border-light py-2 px-4 text-center">
                    <?php if ($isPengasuhOnly): ?>
                        <a href="<?= Url::to(['/ai-assistant/index']) ?>" class="text-decoration-none fw-semibold text-emerald d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;">
                            <i class="fas fa-wand-magic-sparkles"></i>
                            <span>Analisis Rinci Keuangan &amp; Transaksi di Asisten AI</span>
                            <i class="fas fa-arrow-right" style="font-size: 0.7rem;"></i>
                        </a>
                    <?php else: ?>
                        <a href="<?= Url::to(['/riwayat-uang-saku/index']) ?>" class="text-decoration-none fw-semibold text-emerald d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;">
                            <span>Buka Seluruh Riwayat Transaksi Dompet Santri</span>
                            <i class="fas fa-arrow-right" style="font-size: 0.7rem;"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- 📈 4B. ANALITIK SANTRI BARU PER TAHUN (MASUK PONDOK VS MASUK SEKOLAH)     -->
    <!-- ========================================================================= -->
    <?php if ($canSeePondokAnalytics || $canSeeSekolahAnalytics): ?>
    <div class="row g-3 g-xl-4 mb-4">
        <?php if ($canSeePondokAnalytics): ?>
        <div class="<?= $canSeeSekolahAnalytics ? 'col-lg-6' : 'col-12' ?>">
            <div class="card border-0 shadow-sm rounded-4 h-100 executive-content-card">
                <div class="card-header bg-white border-bottom border-light py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="header-icon-wrap bg-emerald-soft text-emerald rounded-3">
                            <i class="fas fa-mosque"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.92rem;">Santri Baru Masuk Pondok per Tahun</h6>
                            <small class="text-muted" style="font-size: 0.74rem;">Berdasarkan tanggal masuk pondok (mukim)</small>
                        </div>
                    </div>
                    <span class="badge bg-emerald-soft text-emerald rounded-pill px-3 py-1 fw-bold" style="font-size: 0.74rem;">
                        <?= number_format($pondokMasukTotal, 0, ',', '.') ?> Santri
                    </span>
                </div>
                <div class="card-body p-4">
                    <div style="height: 230px;">
                        <canvas id="pengasuhChartPondok"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($canSeeSekolahAnalytics): ?>
        <div class="<?= $canSeePondokAnalytics ? 'col-lg-6' : 'col-12' ?>">
            <div class="card border-0 shadow-sm rounded-4 h-100 executive-content-card">
                <div class="card-header bg-white border-bottom border-light py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="header-icon-wrap bg-sky-soft text-sky rounded-3">
                            <i class="fas fa-school"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.92rem;">Siswa Baru Masuk Sekolah per Tahun</h6>
                            <small class="text-muted" style="font-size: 0.74rem;">Berdasarkan tahun masuk sekolah (PPDB &amp; Kelanjutan)</small>
                        </div>
                    </div>
                    <span class="badge bg-sky-soft text-sky rounded-pill px-3 py-1 fw-bold" style="font-size: 0.74rem;">
                        <?= number_format($sekolahMasukTotal, 0, ',', '.') ?> Siswa
                    </span>
                </div>
                <div class="card-body p-4">
                    <div style="height: 230px;">
                        <canvas id="pengasuhChartSekolah"></canvas>
                    </div>
                    <?php if (!empty($sekolahUnitBreakdown)): ?>
                    <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top border-light">
                        <?php foreach ($sekolahUnitBreakdown as $ub): ?>
                            <span class="badge bg-light text-dark border px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <?= Html::encode($ub['nama_unit']) ?>: <b><?= (int)$ub['total'] ?></b>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Chart === 'undefined') return;
        const elP = document.getElementById('pengasuhChartPondok');
        if (elP) {
            const ctxP = elP.getContext('2d');
            const gP = ctxP.createLinearGradient(0, 0, 0, 230);
            gP.addColorStop(0, 'rgba(5, 150, 105, 0.32)');
            gP.addColorStop(1, 'rgba(5, 150, 105, 0.0)');
            new Chart(ctxP, {
                type: 'line',
                data: {
                    labels: <?= \yii\helpers\Json::htmlEncode($pondokMasukLabelsArr) ?>,
                    datasets: [{
                        label: 'Masuk Pondok',
                        data: <?= \yii\helpers\Json::htmlEncode($pondokMasukDataArr) ?>,
                        backgroundColor: gP,
                        borderColor: '#059669',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#f59e0b',
                        pointBorderColor: '#fff',
                        fill: true,
                        tension: 0.35
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } },
                    plugins: { legend: { display: false } }
                }
            });
        }
        const elS = document.getElementById('pengasuhChartSekolah');
        if (elS) {
            new Chart(elS.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: <?= \yii\helpers\Json::htmlEncode($sekolahMasukLabelsArr) ?>,
                    datasets: [{
                        label: 'Masuk Sekolah',
                        data: <?= \yii\helpers\Json::htmlEncode($sekolahMasukDataArr) ?>,
                        backgroundColor: 'rgba(37, 99, 235, 0.78)',
                        borderColor: '#2563eb',
                        borderWidth: 1.5,
                        borderRadius: 6,
                        maxBarThickness: 42
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } },
                    plugins: { legend: { display: false } }
                }
            });
        }
    });
    </script>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- 📌 5. DAFTAR PERHATIAN KHUSUS PENGASUH (BOLOS, SAKIT, PULANG & AGENDA)    -->
    <!-- ========================================================================= -->
    <div class="row g-3 g-xl-4 mb-4" id="perhatianPengasuhSection">
        <!-- Santri Membolos (Alpa) Hari Ini — Semua Kegiatan -->
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 executive-content-card" style="border-top: 3px solid #e11d48 !important;">
                <div class="card-header bg-white border-bottom border-light py-3 px-3 d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="header-icon-wrap bg-rose-soft text-rose rounded-3 flex-shrink-0">
                            <i class="fas fa-user-times"></i>
                        </div>
                        <div class="min-w-0">
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.9rem;">Santri Membolos Hari Ini</h6>
                            <small class="text-muted" style="font-size: 0.72rem;">Alpa di semua kegiatan hari ini</small>
                        </div>
                    </div>
                    <span class="badge <?= $totalSantriBolosHariIni > 0 ? 'bg-danger text-white' : 'bg-emerald-soft text-emerald' ?> rounded-pill px-2 py-1 flex-shrink-0">
                        <?= (int)$totalSantriBolosHariIni ?> Anak
                    </span>
                </div>
                <div class="card-body p-0" style="max-height: 310px; overflow-y: auto; overscroll-behavior: contain;">
                    <ul class="list-group list-group-flush rounded-bottom-4">
                        <?php if (empty($listSantriBolos)): ?>
                            <li class="list-group-item text-center text-muted py-4 small">
                                <i class="fas fa-check-circle text-success me-1"></i> Alhamdulillah, tidak ada santri tercatat membolos (Alpa) hari ini.
                            </li>
                        <?php else: ?>
                            <?php foreach ($listSantriBolos as $sb): ?>
                                <li class="list-group-item py-2 px-3 border-light">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate"><?= Html::encode($sb['nama_lengkap']) ?></div>
                                            <div class="text-muted" style="font-size: 0.71rem;">
                                                <?= Html::encode($sb['komplek'] ?: ($sb['nama_unit'] ?: 'Santri')) ?>
                                                <?php if (!empty($sb['nama_unit']) && !empty($sb['komplek'])): ?>
                                                    &bull; <?= Html::encode($sb['nama_unit']) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-danger mt-1" style="font-size: 0.71rem; line-height: 1.35;">
                                                <i class="fas fa-exclamation-triangle me-1" aria-hidden="true"></i><?= Html::encode($sb['daftar_kegiatan'] ?: 'Kegiatan Hari Ini') ?>
                                            </div>
                                        </div>
                                        <span class="badge bg-rose-soft text-rose flex-shrink-0" style="font-size: 0.66rem;">
                                            <?= (int)$sb['jumlah_bolos'] ?>&times; Alpa
                                        </span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Santri Sakit Aktif -->
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 executive-content-card">
                <div class="card-header bg-white border-bottom border-light py-3 px-3 d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="header-icon-wrap bg-gold-soft text-gold rounded-3 flex-shrink-0">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                        <div class="min-w-0">
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.9rem;">Santri Sakit / UKS</h6>
                            <small class="text-muted" style="font-size: 0.72rem;">Perlu perhatian kesehatan</small>
                        </div>
                    </div>
                    <span class="badge bg-gold-soft text-gold rounded-pill px-2 py-1 flex-shrink-0"><?= (int)$santriSakitAktif ?></span>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush rounded-bottom-4">
                        <?php if (empty($listSantriSakit)): ?>
                            <li class="list-group-item text-center text-muted py-4 small">
                                <i class="fas fa-check-circle text-success me-1"></i> Alhamdulillah, tidak ada santri dirawat saat ini.
                            </li>
                        <?php else: ?>
                            <?php foreach ($listSantriSakit as $ss): ?>
                                <li class="list-group-item py-2 px-3 border-light">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate"><?= Html::encode($ss['nama_lengkap']) ?></div>
                                            <div class="text-muted" style="font-size: 0.72rem;"><?= Html::encode($ss['keluhan'] ?: '-') ?><?= !empty($ss['komplek']) ? ' &bull; ' . Html::encode($ss['komplek']) : '' ?></div>
                                        </div>
                                        <span class="badge bg-gold-soft text-gold flex-shrink-0" style="font-size: 0.66rem;"><?= Html::encode($ss['status']) ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Santri Izin Pulang / Terlambat -->
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 executive-content-card">
                <div class="card-header bg-white border-bottom border-light py-3 px-3 d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="header-icon-wrap bg-sky-soft text-sky rounded-3 flex-shrink-0">
                            <i class="fas fa-door-open"></i>
                        </div>
                        <div class="min-w-0">
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.9rem;">Santri Izin Pulang</h6>
                            <small class="text-muted" style="font-size: 0.72rem;">Sedang di rumah / terlambat</small>
                        </div>
                    </div>
                    <span class="badge <?= $santriTerlambat > 0 ? 'bg-rose-soft text-rose' : 'bg-sky-soft text-sky' ?> rounded-pill px-2 py-1 flex-shrink-0"><?= (int)$santriPulangAktif ?></span>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush rounded-bottom-4">
                        <?php if (empty($listSantriPulang)): ?>
                            <li class="list-group-item text-center text-muted py-4 small">
                                <i class="fas fa-check-circle text-success me-1"></i> Seluruh santri berada di pondok.
                            </li>
                        <?php else: ?>
                            <?php foreach ($listSantriPulang as $sp): ?>
                                <?php $isLate = ($sp['status'] === \common\models\SantriPulang::STATUS_TERLAMBAT) || (!empty($sp['tanggal_kembali_rencana']) && $sp['tanggal_kembali_rencana'] < date('Y-m-d')); ?>
                                <li class="list-group-item py-2 px-3 border-light">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate"><?= Html::encode($sp['nama_lengkap']) ?></div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Kembali: <?= Html::encode($sp['tanggal_kembali_rencana'] ?: '-') ?> &bull; <?= Html::encode($sp['alasan'] ?: '-') ?></div>
                                        </div>
                                        <span class="badge <?= $isLate ? 'bg-danger text-white' : 'bg-sky-soft text-sky' ?> flex-shrink-0" style="font-size: 0.66rem;"><?= $isLate ? 'Terlambat' : 'Pulang' ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Agenda Pesantren Mendatang -->
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 executive-content-card">
                <div class="card-header bg-white border-bottom border-light py-3 px-3 d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="header-icon-wrap bg-emerald-soft text-emerald rounded-3 flex-shrink-0">
                            <i class="fas fa-calendar-week"></i>
                        </div>
                        <div class="min-w-0">
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.9rem;">Agenda Mendatang</h6>
                            <small class="text-muted" style="font-size: 0.72rem;">Jadwal kegiatan terdekat</small>
                        </div>
                    </div>
                    <span class="badge bg-emerald-soft text-emerald rounded-pill px-2 py-1 flex-shrink-0"><?= count($listAgendaMendatang) ?></span>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush rounded-bottom-4">
                        <?php if (empty($listAgendaMendatang)): ?>
                            <li class="list-group-item text-center text-muted py-4 small">
                                Belum ada agenda terjadwal dalam waktu dekat.
                            </li>
                        <?php else: ?>
                            <?php foreach ($listAgendaMendatang as $ag): ?>
                                <li class="list-group-item py-2 px-3 border-light">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate"><?= Html::encode($ag['nama_kegiatan']) ?></div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                <i class="far fa-calendar me-1"></i><?= Html::encode($ag['tanggal_mulai']) ?><?= !empty($ag['tanggal_selesai']) && $ag['tanggal_selesai'] !== $ag['tanggal_mulai'] ? ' s/d ' . Html::encode($ag['tanggal_selesai']) : '' ?>
                                            </div>
                                        </div>
                                        <span class="badge bg-light text-secondary border flex-shrink-0" style="font-size: 0.66rem;"><?= Html::encode($ag['kategori'] ?: 'Kegiatan') ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ========================================================================= -->
<!-- 💅 CSS KHUSUS EXECUTIVE DASHBOARD (LUXURY ISLAMIC SAAS STYLE)            -->
<!-- ========================================================================= -->
<style>
/* 1. Hero Welcome Banner */
.executive-hero-banner {
    background: linear-gradient(135deg, #011c0f 0%, #03361e 40%, #065430 80%, #044024 100%);
    border-radius: 20px;
    border-bottom: 3px solid #f59e0b;
    color: #ffffff;
}

.hero-decorative-circle {
    position: absolute;
    right: -40px;
    top: -40px;
    width: 260px;
    height: 260px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(245, 158, 11, 0.12) 0%, rgba(16, 185, 129, 0.04) 50%, transparent 70%);
    pointer-events: none;
}

.hero-status-pill {
    background: rgba(245, 158, 11, 0.14);
    border: 1px solid rgba(245, 158, 11, 0.35);
    backdrop-filter: blur(4px);
}

.pulse-indicator {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background-color: #10b981;
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: pulse 1.8s infinite;
}

@keyframes pulse {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.hero-title {
    font-size: clamp(1.28rem, 1rem + 1.6vw, 1.85rem);
    letter-spacing: -0.02em;
    text-wrap: balance;
}

.hero-subtitle {
    text-wrap: pretty;
}

.hero-accent-name {
    color: #fbbf24;
    text-shadow: 0 2px 10px rgba(245, 158, 11, 0.3);
}

.hero-clock-box {
    background: rgba(0, 0, 0, 0.22);
    border: 1px solid rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(6px);
}

.hero-action-btn {
    border-color: rgba(255, 255, 255, 0.25);
    transition: all 0.2s ease;
}

.hero-action-btn:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.4);
    color: #ffffff;
    transform: translateY(-2px);
}

.hero-scan-btn {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    border: none;
    color: #1e293b !important;
    transition: all 0.2s ease;
}

.hero-scan-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4) !important;
}

/* 2. Sentinel Kamtib Bar */
.sentinel-container {
    background: #ffffff;
    border: 1px solid #e2e8f0;
}

.sentinel-icon-circle {
    width: 44px;
    height: 44px;
    background: rgba(16, 185, 129, 0.12);
    font-size: 1.25rem;
}

.sentinel-pill {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 0.8rem;
    transition: all 0.2s ease;
}

.sentinel-pill:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    transform: translateY(-1px);
}

.sentinel-label {
    color: #64748b;
    font-weight: 500;
}

.sentinel-value {
    color: #0f172a;
}

.sentinel-warning {
    background: #fff1f2;
    border-color: #fecdd3;
}

.sentinel-amber {
    background: #fffbeb;
    border-color: #fde68a;
}

.sentinel-danger {
    background: #fef2f2;
    border-color: #fecaca;
}

/* 3. The 4 KPI Cards */
.executive-kpi-card {
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #eef2f6;
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s;
    position: relative;
    overflow: hidden;
}

.executive-kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px -4px rgba(2, 44, 25, 0.08) !important;
}

.kpi-border-emerald::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #059669, #10b981);
}

.kpi-border-sky::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0284c7, #38bdf8);
}

.kpi-border-gold::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #d97706, #f59e0b);
}

.kpi-border-purple::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #7c3aed, #a855f7);
}

.kpi-icon-badge {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
}

.kpi-main-number {
    font-size: clamp(1.3rem, 1rem + 1.3vw, 1.85rem);
    letter-spacing: -0.02em;
    line-height: 1.2;
    word-break: break-word;
}

/* Colors & Soft Badges */
.bg-emerald-soft { background: rgba(5, 150, 105, 0.12); color: #047857; }
.bg-sky-soft { background: rgba(2, 132, 199, 0.12); color: #0284c7; }
.bg-gold-soft { background: rgba(217, 119, 6, 0.12); color: #b45309; }
.bg-purple-soft { background: rgba(124, 58, 237, 0.12); color: #6d28d9; }
.bg-rose-soft { background: rgba(225, 29, 72, 0.12); color: #be123c; }

.text-emerald { color: #047857 !important; }
.text-sky { color: #0284c7 !important; }
.text-gold { color: #b45309 !important; }
.text-purple { color: #6d28d9 !important; }
.text-rose { color: #be123c !important; }

/* 4. Cards & Header Styles */
.executive-content-card {
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #eef2f6;
}

.header-icon-wrap {
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
}

/* 5. Circular SVG Chart */
.circular-chart {
    display: block;
    margin: 0 auto;
    max-width: 100%;
}

.circle-bg {
    stroke: #f1f5f9;
}

.circle {
    stroke-linecap: round;
    transition: stroke-dasharray 0.8s ease;
}

/* 6. VIP Shortcut Card */
.executive-shortcut-card {
    background: linear-gradient(145deg, #022013 0%, #043e24 50%, #065430 100%);
    border: 1px solid rgba(16, 185, 129, 0.2);
    border-bottom: 3px solid #f59e0b;
}

.shortcut-crown-badge {
    width: 32px;
    height: 32px;
    background: rgba(245, 158, 11, 0.18);
    font-size: 0.85rem;
}

.shortcut-tag {
    background: rgba(245, 158, 11, 0.15);
    border: 1px solid rgba(245, 158, 11, 0.3);
    color: #fbbf24;
    font-size: 0.65rem;
    letter-spacing: 0.05em;
}

.executive-btn-item {
    background: rgba(255, 255, 255, 0.07);
    border: 1px solid rgba(255, 255, 255, 0.12);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.executive-btn-item:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(245, 158, 11, 0.45);
    transform: translateX(4px);
}

.executive-btn-item:hover .btn-item-arrow {
    color: #fbbf24 !important;
    transform: translateX(2px);
}

.btn-item-icon {
    width: 36px;
    height: 36px;
    font-size: 0.95rem;
    flex-shrink: 0;
}

.btn-icon-emerald { background: rgba(16, 185, 129, 0.22) !important; color: #34d399 !important; border: 1px solid rgba(52, 211, 153, 0.3) !important; }
.btn-icon-gold { background: rgba(245, 158, 11, 0.22) !important; color: #fbbf24 !important; border: 1px solid rgba(251, 191, 36, 0.3) !important; }
.btn-icon-sky { background: rgba(14, 165, 233, 0.22) !important; color: #38bdf8 !important; border: 1px solid rgba(56, 189, 248, 0.3) !important; }
.btn-icon-purple { background: rgba(168, 85, 247, 0.22) !important; color: #c084fc !important; border: 1px solid rgba(192, 132, 252, 0.3) !important; }
.btn-icon-rose { background: rgba(244, 63, 94, 0.22) !important; color: #fb7185 !important; border: 1px solid rgba(251, 113, 133, 0.3) !important; }

/* 7. Transaction Feed */
.transaction-feed-item {
    transition: background 0.15s ease;
}

.transaction-feed-item:hover {
    background: #f8fafc;
}

.trx-avatar-circle {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.88rem;
    flex-shrink: 0;
}

.trx-avatar-masuk {
    background: #ecfdf5 !important;
    color: #059669 !important;
    border: 1px solid #a7f3d0 !important;
}

.trx-avatar-keluar {
    background: #fff1f2 !important;
    color: #e11d48 !important;
    border: 1px solid #fecdd3 !important;
}

/* 8. Responsive Mobile & Touch Form-Factor Adaptation */
.site-pengasuh-executive {
    overflow-wrap: break-word;
}
.site-pengasuh-executive .min-w-0 {
    min-inline-size: 0;
}
@media (pointer: coarse) {
    .site-pengasuh-executive :where(a.btn, button, .sentinel-pill, .executive-btn-item) {
        min-block-size: 44px;
    }
}
@media (max-width: 767.98px) {
    .executive-hero-banner {
        border-radius: 16px;
    }
    .executive-hero-banner .card-body {
        padding: 1.25rem !important;
    }
    .hero-clock-box {
        width: 100%;
    }
    .hero-subtitle {
        font-size: 0.88rem !important;
    }
    .sentinel-container {
        padding: 0.9rem !important;
    }
    .sentinel-pills-grid {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.5rem !important;
        width: 100%;
    }
    .sentinel-pill {
        border-radius: 12px !important;
        padding: 0.6rem 0.7rem !important;
        flex-wrap: wrap;
        font-size: 0.74rem;
        gap: 0.35rem !important;
    }
    .executive-kpi-card .card-body {
        padding: 1rem !important;
    }
    .executive-content-card .card-header {
        padding: 0.85rem 1rem !important;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .executive-content-card .card-body {
        padding: 1rem !important;
    }
    .executive-shortcut-card .card-body {
        padding: 1.1rem !important;
    }
    .transaction-feed-item {
        padding: 0.75rem 1rem !important;
    }
    .trx-avatar-circle {
        width: 34px;
        height: 34px;
        font-size: 0.8rem;
    }
}
@media (max-width: 380px) {
    .sentinel-pills-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Live Clock Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    function updateExecutiveClock() {
        const el = document.getElementById('liveExecutiveClock');
        if (!el) return;
        const now = new Date();
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        el.textContent = h + ':' + m + ':' + s + ' WIB';
    }
    setInterval(updateExecutiveClock, 1000);
});
</script>