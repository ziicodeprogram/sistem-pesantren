<?php
use yii\helpers\Url;
use yii\helpers\Html;
use yii\web\View;

$this->title = 'Executive Dashboard - Pusat Analitik Terpadu';
$this->params['breadcrumbs'] = [['label' => $this->title]];
$this->registerJsFile('https://cdn.jsdelivr.net/npm/chart.js@4.4.7', ['position' => View::POS_HEAD]);

// =========================================================
// DATA PERTUMBUHAN SANTRI (DUAL ROLE-SCOPED) & DEMOGRAFI WILAYAH
// Seluruh query telah diisolasi sesuai role & unit di SiteController
// =========================================================
$canSeePondokAnalytics = !empty($canSeePondokAnalytics);
$canSeeSekolahAnalytics = !empty($canSeeSekolahAnalytics);

$pondokMasukLabelsArr = $pondokMasukLabels ?? [];
$pondokMasukDataArr = $pondokMasukData ?? [];
$pondokMasukTotal = (int)($pondokMasukTotal ?? 0);
if (empty($pondokMasukLabelsArr)) {
    $pondokMasukLabelsArr = [date('Y')];
    $pondokMasukDataArr = [0];
}

$sekolahMasukLabelsArr = $sekolahMasukLabels ?? [];
$sekolahMasukDataArr = $sekolahMasukData ?? [];
$sekolahMasukTotal = (int)($sekolahMasukTotal ?? 0);
$sekolahUnitScopeLabel = $sekolahUnitScopeLabel ?? 'Unit Sekolah Formal';
$sekolahUnitBreakdown = $sekolahUnitBreakdown ?? [];
if (empty($sekolahMasukLabelsArr)) {
    $sekolahMasukLabelsArr = [date('Y')];
    $sekolahMasukDataArr = [0];
}

$labelWilayahArr = $wilayahLabels ?? ['Belum Ada Data Wilayah'];
$dataWilayahArr = $wilayahData ?? [$totalSantri ?? 0];

$labelPondokJson = \yii\helpers\Json::htmlEncode($pondokMasukLabelsArr);
$dataPondokJson = \yii\helpers\Json::htmlEncode($pondokMasukDataArr);
$labelSekolahJson = \yii\helpers\Json::htmlEncode($sekolahMasukLabelsArr);
$dataSekolahJson = \yii\helpers\Json::htmlEncode($sekolahMasukDataArr);
$labelWilayah = \yii\helpers\Json::htmlEncode($labelWilayahArr);
$dataWilayah = \yii\helpers\Json::htmlEncode($dataWilayahArr);

// Gender & Mukim percentages
$pctPutra = $totalSantri > 0 ? round(($santriPutra / $totalSantri) * 100, 1) : 0;
$pctPutri = $totalSantri > 0 ? round(($santriPutri / $totalSantri) * 100, 1) : 0;
$pctMukim = $totalSantri > 0 ? round(($santriMukim / $totalSantri) * 100, 1) : 0;
$pctNonMukim = $totalSantri > 0 ? round(($santriNonMukim / $totalSantri) * 100, 1) : 0;
?>

<style>
/* Custom scoped styles for the dashboard to guarantee 100% contrast & zero clashing */
.dashboard-card-metric {
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 16px;
    padding: 20px;
    height: 100%;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}
.dashboard-card-metric:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px -4px rgba(0, 0, 0, 0.08);
    border-color: #cbd5e1;
}

.metric-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.quick-nav-card {
    background: #ffffff !important;
    border: 1.5px solid #e2e8f0 !important;
    border-radius: 16px !important;
    padding: 18px 12px !important;
    min-height: 115px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    text-decoration: none !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.quick-nav-card:hover {
    border-color: #059669 !important;
    transform: translateY(-4px) !important;
    box-shadow: 0 12px 24px -4px rgba(5, 150, 105, 0.18) !important;
}
.quick-nav-card:hover .quick-nav-title {
    color: #047857 !important;
}
.quick-nav-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
    transition: transform 0.2s ease;
}
.quick-nav-card:hover .quick-nav-icon {
    transform: scale(1.1);
}
.quick-nav-title {
    color: #0f172a;
    font-weight: 700;
    font-size: 13.5px;
    margin: 0;
    line-height: 1.3;
}
.quick-nav-sub {
    color: #64748b;
    font-size: 11px;
    font-weight: 500;
    margin-top: 2px;
}
</style>

<div class="site-index pb-5">

    <!-- ========================================================= -->
    <!-- 🌟 1. EXECUTIVE GREETING BANNER DENGAN TEMA ISLAMIC EMERALD & GOLD -->
    <!-- ========================================================= -->
    <div class="card border-0 shadow-sm mb-4 position-relative overflow-hidden" 
         style="background: linear-gradient(135deg, #022013 0%, #064024 45%, #086b3e 85%, #04361c 100%); border-radius: 20px; border-bottom: 3.5px solid #f59e0b; color: #ffffff;">
        <div class="card-body p-4 p-md-4.5 position-relative">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <span class="badge px-3 py-1.5" style="background: rgba(245, 158, 11, 0.22); border: 1px solid rgba(245, 158, 11, 0.45); color: #fbbf24; font-size: 0.75rem; letter-spacing: 0.05em; text-transform: uppercase; font-weight: 700; border-radius: 50px;">
                            <i class="fas fa-chart-pie me-1"></i> Pusat Analitik Terpadu Pesantren
                        </span>
                        <span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(16, 185, 129, 0.2); border: 1px solid rgba(16, 185, 129, 0.4); color: #34d399; font-size: 0.75rem; font-weight: 600;">
                            <i class="fas fa-circle me-1 fa-2xs" style="color: #34d399;"></i> Real-Time Live
                        </span>
                    </div>
                    <h2 class="fw-bold text-white mb-1" style="letter-spacing: -0.01em;">
                        Ahlan wa Sahlan, <?= Html::encode(Yii::$app->user->identity->username) ?>!
                    </h2>
                    <p class="text-white-50 m-0" style="font-size: 0.95rem;">
                        Ruang kontrol eksekutif sebagai <b class="text-white"><?= Html::encode($roleNameTampil) ?></b>. 
                        Cakupan aktif: <span class="badge bg-success px-2.5 py-1 rounded-pill shadow-xs"><?= Html::encode($unitName) ?></span>
                    </p>
                </div>

                <!-- Jam & Tanggal Format Sederhana (Semula) -->
                <div class="d-none d-md-block text-end flex-shrink-0">
                    <p class="m-0 fw-bold text-white" style="font-size: 1.25rem;"><?= date('d F Y') ?></p>
                    <small class="text-white-50"><i class="far fa-clock me-1 text-warning"></i> <span id="clock-realtime-dashboard" class="clock-realtime-el">--:--:--</span> WIB</small>
                </div>
            </div>

            <!-- Quick Summary Pills Bar -->
            <div class="mt-3.5 pt-3 border-top border-white border-opacity-15 d-flex flex-wrap align-items-center gap-2 gap-md-3">
                <span class="text-white-50 small fw-bold text-uppercase" style="font-size: 11px;"><i class="fas fa-bullseye me-1 text-warning"></i> Sorotan Utama:</span>
                <span class="badge px-3 py-1.5 rounded-pill" style="background: rgba(255, 255, 255, 0.12); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.25);">
                    Santri Mukim: <b class="text-warning"><?= number_format($santriMukim) ?></b> (<?= $pctMukim ?>%)
                </span>
                <span class="badge px-3 py-1.5 rounded-pill" style="background: rgba(255, 255, 255, 0.12); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.25);">
                    Pelunasan SPP: <b class="text-warning"><?= $persenKepatuhanTagihan ?>%</b>
                </span>
                <span class="badge px-3 py-1.5 rounded-pill" style="background: rgba(255, 255, 255, 0.12); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.25);">
                    E-Money Santri: <b class="text-warning">Rp <?= number_format($totalSaldoUangSaku, 0, ',', '.') ?></b>
                </span>
                <?php if ($totalTerlambatPulang > 0): ?>
                    <span class="badge bg-danger text-white px-3 py-1.5 rounded-pill shadow-xs">
                        <i class="fas fa-exclamation-triangle me-1"></i> <?= $totalTerlambatPulang ?> Santri Terlambat Kembali
                    </span>
                <?php else: ?>
                    <span class="badge px-3 py-1.5 rounded-pill" style="background: rgba(16, 185, 129, 0.25); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.4);">
                        <i class="fas fa-shield-halved me-1"></i> Kamtib Nihil Terlambat
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 2. MASTER CORE KPI METRICS GRID (HIGH-CONTRAST CARDS) -->
    <!-- ========================================================= -->
    <div class="row g-3 g-md-4 mb-4">
        <!-- Total Santri Aktif -->
        <div class="col-xl-3 col-sm-6">
            <div class="dashboard-card-metric" style="border-top: 4px solid #059669 !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11.5px; letter-spacing: 0.05em;">Total Santri Aktif</span>
                    <div class="metric-icon-box" style="background: #ecfdf5; border: 1.5px solid #a7f3d0; color: #047857;">
                        <i class="fas fa-users fs-5"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-1" style="color: #0f172a; font-size: 2rem;"><?= number_format($totalSantri) ?></h2>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge rounded-pill px-2.5 py-1" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 11px;">
                        <i class="fas fa-mars me-0.5"></i> <?= $santriPutra ?> L (<?= $pctPutra ?>%)
                    </span>
                    <span class="badge rounded-pill px-2.5 py-1" style="background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; font-size: 11px;">
                        <i class="fas fa-venus me-0.5"></i> <?= $santriPutri ?> P (<?= $pctPutri ?>%)
                    </span>
                </div>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: #f1f5f9 !important;">
                    <small style="color: #64748b;"><i class="fas fa-house-chimney me-1 text-success"></i> <?= $santriMukim ?> Mukim &bull; <?= $santriNonMukim ?> Non</small>
                    <a href="<?= Url::to(['/santri/index']) ?>" class="fw-bold small text-decoration-none" style="color: #047857;">Data <i class="fas fa-arrow-right fa-xs"></i></a>
                </div>
            </div>
        </div>

        <!-- Total Asatidz / Guru -->
        <div class="col-xl-3 col-sm-6">
            <div class="dashboard-card-metric" style="border-top: 4px solid #0284c7 !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11.5px; letter-spacing: 0.05em;">Asatidz & Guru</span>
                    <div class="metric-icon-box" style="background: #f0f9ff; border: 1.5px solid #bae6fd; color: #0369a1;">
                        <i class="fas fa-chalkboard-teacher fs-5"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-1" style="color: #0f172a; font-size: 2rem;"><?= number_format($totalGuru) ?></h2>
                <p class="mb-2" style="color: #64748b; font-size: 11.5px;">Pendidik & pembina aktif pesantren</p>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: #f1f5f9 !important;">
                    <small style="color: #64748b;"><i class="fas fa-tasks text-info me-1"></i> Monitoring GPS KBM Aktif</small>
                    <a href="<?= Url::to(['/guru/index']) ?>" class="fw-bold small text-decoration-none" style="color: #0284c7;">Data <i class="fas fa-arrow-right fa-xs"></i></a>
                </div>
            </div>
        </div>

        <!-- Rombongan Belajar (Kelas) & Asrama -->
        <div class="col-xl-3 col-sm-6">
            <div class="dashboard-card-metric" style="border-top: 4px solid #f59e0b !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11.5px; letter-spacing: 0.05em;">Rombel & Asrama</span>
                    <div class="metric-icon-box" style="background: #fffbeb; border: 1.5px solid #fde68a; color: #b45309;">
                        <i class="fas fa-school fs-5"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-1" style="color: #0f172a; font-size: 2rem;"><?= number_format($totalKelas) ?> <span class="fs-6 fw-normal text-muted">Kelas</span></h2>
                <p class="mb-2" style="color: #64748b; font-size: 11.5px;">
                    <i class="fas fa-bed text-warning me-1"></i> <?= $totalKamar ?> Kamar (Kapasitas <?= number_format($kapasitasKamar) ?>)
                </p>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: #f1f5f9 !important;">
                    <small style="color: #64748b;"><i class="fas fa-door-open me-1"></i> Kelas Formal & Madin</small>
                    <a href="<?= Url::to(['/kelas/index']) ?>" class="fw-bold small text-decoration-none" style="color: #b45309;">Data <i class="fas fa-arrow-right fa-xs"></i></a>
                </div>
            </div>
        </div>

        <!-- Mata Pelajaran & Kurikulum -->
        <div class="col-xl-3 col-sm-6">
            <div class="dashboard-card-metric" style="border-top: 4px solid #8b5cf6 !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11.5px; letter-spacing: 0.05em;">Kurikulum & Ujian</span>
                    <div class="metric-icon-box" style="background: #f5f3ff; border: 1.5px solid #ddd6fe; color: #6d28d9;">
                        <i class="fas fa-book-open fs-5"></i>
                    </div>
                </div>
                <h2 class="fw-bold mb-1" style="color: #0f172a; font-size: 2rem;"><?= number_format($totalMapel) ?> <span class="fs-6 fw-normal text-muted">Mapel</span></h2>
                <p class="mb-2" style="color: #64748b; font-size: 11.5px;">
                    <i class="fas fa-file-invoice text-primary me-1"></i> <?= $totalModulAjar ?> Modul &bull; <?= $totalSoalUjian ?> Bank Soal
                </p>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: #f1f5f9 !important;">
                    <small style="color: #64748b;"><i class="fas fa-check-double text-success me-1"></i> <?= $soalTerverifikasi ?> Soal Siap Ujian</small>
                    <a href="<?= Url::to(['/mata-pelajaran/index']) ?>" class="fw-bold small text-decoration-none" style="color: #6d28d9;">Data <i class="fas fa-arrow-right fa-xs"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 3. RINGKASAN ANALITIK FINANSIAL & KEPATUHAN SPP (HIGH CONTRAST) -->
    <!-- ========================================================= -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
        <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="fas fa-file-invoice-dollar text-success"></i>
                    <span>Ringkasan Finansial & Tata Kelola Keuangan Pesantren</span>
                </h5>
                <small class="text-muted">Laporan terpadu penerimaan SPP, kas operasional, piutang tertagih, dan saldo e-money</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?= Html::a('<i class="fas fa-wallet me-1"></i> Riwayat Pembayaran', ['/pembayaran/index'], ['class' => 'btn btn-sm btn-outline-success rounded-pill px-3 fw-bold', 'style' => 'font-size: 11.5px;']) ?>
                <?= Html::a('<i class="fas fa-chart-pie me-1"></i> Laporan Keuangan', ['/laporan-keuangan/index'], ['class' => 'btn btn-sm btn-light border rounded-pill px-3 fw-semibold', 'style' => 'font-size: 11.5px;']) ?>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="row g-3 g-md-4">
                
                <!-- 1. Penerimaan Pembayaran Masuk (High Contrast Clean White) -->
                <div class="col-md-6 col-lg-3">
                    <div class="dashboard-card-metric" style="border-top: 3.5px solid #059669 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11px; letter-spacing: 0.05em;">Penerimaan Kas (Masuk)</span>
                            <div class="metric-icon-box" style="background: #ecfdf5; border: 1.5px solid #a7f3d0; color: #047857; width: 36px; height: 36px;">
                                <i class="fas fa-arrow-down small"></i>
                            </div>
                        </div>
                        <h4 class="fw-black mb-1" style="color: #0f172a; font-weight: 900; font-size: 1.45rem; letter-spacing: -0.02em;">
                            Rp <?= number_format($totalBayarBulanIni, 0, ',', '.') ?>
                        </h4>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <small style="color: #64748b; font-size: 11.5px;">Bulan <?= date('F Y') ?></small>
                            <span class="badge rounded-pill px-2 py-0.5" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 10px;">Lunas</span>
                        </div>
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: #f1f5f9 !important; font-size: 11.5px;">
                            <span style="color: #64748b;">Total Akumulasi:</span>
                            <b style="color: #0f172a;">Rp <?= number_format($totalBayarSemua, 0, ',', '.') ?></b>
                        </div>
                    </div>
                </div>

                <!-- 2. Pengeluaran Kas Operasional (High Contrast Clean White) -->
                <div class="col-md-6 col-lg-3">
                    <div class="dashboard-card-metric" style="border-top: 3.5px solid #e11d48 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11px; letter-spacing: 0.05em;">Pengeluaran Kas (Keluar)</span>
                            <div class="metric-icon-box" style="background: #fff1f2; border: 1.5px solid #fecdd3; color: #be123c; width: 36px; height: 36px;">
                                <i class="fas fa-arrow-up small"></i>
                            </div>
                        </div>
                        <h4 class="fw-black mb-1" style="color: #0f172a; font-weight: 900; font-size: 1.45rem; letter-spacing: -0.02em;">
                            Rp <?= number_format($totalPengeluaranBulanIni, 0, ',', '.') ?>
                        </h4>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <small style="color: #64748b; font-size: 11.5px;">Bulan <?= date('F Y') ?></small>
                            <span class="badge rounded-pill px-2 py-0.5" style="background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; font-size: 10px;">Kas Keluar</span>
                        </div>
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: #f1f5f9 !important; font-size: 11.5px;">
                            <span style="color: #64748b;">Total Pengeluaran:</span>
                            <b style="color: #0f172a;">Rp <?= number_format($totalPengeluaranSemua, 0, ',', '.') ?></b>
                        </div>
                    </div>
                </div>

                <!-- 3. Piutang & Tunggakan SPP (High Contrast Clean White) -->
                <div class="col-md-6 col-lg-3">
                    <div class="dashboard-card-metric" style="border-top: 3.5px solid #d97706 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11px; letter-spacing: 0.05em;">Piutang / Belum Bayar</span>
                            <div class="metric-icon-box" style="background: #fffbeb; border: 1.5px solid #fde68a; color: #b45309; width: 36px; height: 36px;">
                                <i class="fas fa-clock small"></i>
                            </div>
                        </div>
                        <h4 class="fw-black mb-1" style="color: #0f172a; font-weight: 900; font-size: 1.45rem; letter-spacing: -0.02em;">
                            Rp <?= number_format($totalNominalBelum, 0, ',', '.') ?>
                        </h4>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <small style="color: #64748b; font-size: 11.5px;"><?= number_format($countTagihanBelum) ?> Tagihan Santri</small>
                            <span class="badge rounded-pill px-2 py-0.5" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 10px;">Menunggak</span>
                        </div>
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: #f1f5f9 !important; font-size: 11.5px;">
                            <span style="color: #64748b;">Total Tertagih:</span>
                            <b style="color: #0f172a;">Rp <?= number_format($totalNominalTagihan, 0, ',', '.') ?></b>
                        </div>
                    </div>
                </div>

                <!-- 4. Kepatuhan Pelunasan SPP & Saldo E-Money (High Contrast Clean White) -->
                <div class="col-md-6 col-lg-3">
                    <div class="dashboard-card-metric" style="border-top: 3.5px solid #0284c7 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11px; letter-spacing: 0.05em;">Kepatuhan SPP</span>
                            <span class="badge rounded-pill px-2.5 py-1" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 11px; font-weight: 700;">
                                <?= $persenKepatuhanTagihan ?>% Lunas
                            </span>
                        </div>
                        <h4 class="fw-black mb-1" style="color: #0f172a; font-weight: 900; font-size: 1.45rem; letter-spacing: -0.02em;">
                            <?= $countTagihanLunas ?> <span style="font-size: 1rem; font-weight: 600; color: #64748b;">/ <?= ($countTagihanLunas + $countTagihanBelum) ?> Lunas</span>
                        </h4>
                        <div class="progress mb-2" style="height: 8px; border-radius: 6px; background: #e2e8f0;">
                            <div class="progress-bar" role="progressbar" style="width: <?= $persenKepatuhanTagihan ?>%; background-color: #059669;" aria-valuenow="<?= $persenKepatuhanTagihan ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: #f1f5f9 !important; font-size: 11.5px;">
                            <span style="color: #64748b;"><i class="fas fa-coins text-warning me-1"></i> E-Money Santri:</span>
                            <b style="color: #047857;">Rp <?= number_format($totalSaldoUangSaku, 0, ',', '.') ?></b>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 4. PUSAT KOMANDO KEAMANAN, KETERTIBAN & KAMTIB (CLEAN CARDS) -->
    <!-- ========================================================= -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden border-start border-4 border-warning">
        <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="fas fa-shield-halved text-warning"></i>
                    <span>Pusat Komando Keamanan & Ketertiban (Kamtib Pos Jaga)</span>
                </h5>
                <small class="text-muted">Monitoring real-time perizinan santri keluar-masuk pondok, santri terlambat, dan kedisiplinan</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?= Html::a('<i class="fas fa-shield-alt me-1"></i> Pos Kamtib Lengkap', ['/santri-pulang/dashboard'], ['class' => 'btn btn-sm btn-outline-warning rounded-pill px-3 fw-bold text-dark', 'style' => 'font-size: 11.5px;']) ?>
                <?= Html::a('<i class="fas fa-gavel me-1"></i> Catat Pelanggaran', ['/pelanggaran-santri/create'], ['class' => 'btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold', 'style' => 'font-size: 11.5px;']) ?>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="row g-3 g-md-4">
                <!-- Sedang Izin Pulang -->
                <div class="col-6 col-md-3">
                    <div class="dashboard-card-metric">
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11px;">Sedang Pulang</span>
                            <div class="metric-icon-box" style="background: #fffbeb; border: 1.5px solid #fde68a; color: #b45309; width: 34px; height: 34px;">
                                <i class="fas fa-person-walking-luggage small"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0" style="color: #0f172a; font-size: 1.8rem;"><?= number_format($totalSedangPulang) ?></h3>
                        <small style="color: #64748b; font-size: 11.5px;">Santri di luar pondok</small>
                    </div>
                </div>

                <!-- Terlambat Kembali (Alert) -->
                <div class="col-6 col-md-3">
                    <div class="dashboard-card-metric" style="<?= $totalTerlambatPulang > 0 ? 'border: 1.5px solid #fecdd3 !important;' : '' ?>">
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span class="fw-bold text-uppercase" style="color: <?= $totalTerlambatPulang > 0 ? '#be123c' : '#475569' ?>; font-size: 11px;">Terlambat Kembali</span>
                            <div class="metric-icon-box" style="background: #fff1f2; border: 1.5px solid #fecdd3; color: #be123c; width: 34px; height: 34px;">
                                <i class="fas fa-exclamation-triangle small"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0" style="color: <?= $totalTerlambatPulang > 0 ? '#be123c' : '#0f172a' ?>; font-size: 1.8rem;">
                            <?= number_format($totalTerlambatPulang) ?>
                        </h3>
                        <small style="color: #64748b; font-size: 11.5px;">
                            <?= $totalTerlambatPulang > 0 ? 'Perlu tindakan kamtib' : 'Nihil pelanggaran batas' ?>
                        </small>
                    </div>
                </div>

                <!-- Pelanggaran & Poin Takzir -->
                <div class="col-6 col-md-3">
                    <div class="dashboard-card-metric">
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11px;">Pelanggaran Santri</span>
                            <div class="metric-icon-box" style="background: #fdf2f8; border: 1.5px solid #fbcfe8; color: #9d174d; width: 34px; height: 34px;">
                                <i class="fas fa-gavel small"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0" style="color: #0f172a; font-size: 1.8rem;">
                            <?= number_format($totalPelanggaranSemua) ?> <span class="fs-6 fw-normal text-muted">Kasus</span>
                        </h3>
                        <small style="color: #64748b; font-size: 11.5px;">
                            <?= $totalPoinPelanggaran ?> Poin akumulasi &bull; <?= $pelanggaranDalamProses ?> proses
                        </small>
                    </div>
                </div>

                <!-- Kesehatan & Sambangan Hari Ini -->
                <div class="col-6 col-md-3">
                    <div class="dashboard-card-metric">
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span class="fw-bold text-uppercase" style="color: #475569; font-size: 11px;">Kesehatan & Tamu</span>
                            <div class="metric-icon-box" style="background: #f0f9ff; border: 1.5px solid #bae6fd; color: #0369a1; width: 34px; height: 34px;">
                                <i class="fas fa-heart-pulse small"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-0">
                            <h4 class="fw-bold mb-0" style="color: #0f172a;"><?= $totalSantriSakit ?> <span class="fs-6 fw-normal text-muted">Sakit</span></h4>
                            <span class="text-muted">&bull;</span>
                            <h4 class="fw-bold mb-0" style="color: #0f172a;"><?= $totalSantriHaid ?> <span class="fs-6 fw-normal text-muted">Haid</span></h4>
                        </div>
                        <small style="color: #64748b; font-size: 11.5px;">
                            <i class="fas fa-user-friends me-1 text-primary"></i> <?= $totalSambanganHariIni ?> Sambangan hari ini
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 5. AKSES CEPAT OPERASIONAL (VIVID HIGH-CONTRAST ICONS) -->
    <!-- ========================================================= -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="fw-bold text-dark m-0"><i class="fas fa-bolt text-warning me-2"></i> Akses Cepat Modul Utama</h6>
        <small class="text-muted">Pintasan navigasi harian administrator</small>
    </div>
    <div class="row g-2.5 g-md-3 mb-4">
        <?php
        $shortcuts = [
            [
                'icon' => 'shield-halved', 
                'bg' => '#ecfdf5', 
                'border' => '#a7f3d0', 
                'iconColor' => '#047857', 
                'title' => 'Pos Kamtib', 
                'url' => '/santri-pulang/dashboard', 
                'sub' => 'Perizinan Pulang'
            ],
            [
                'icon' => 'file-invoice-dollar', 
                'bg' => '#eff6ff', 
                'border' => '#bfdbfe', 
                'iconColor' => '#1d4ed8', 
                'title' => 'Data Tagihan', 
                'url' => '/tagihan/index', 
                'sub' => 'Kelola SPP & Tagihan'
            ],
            [
                'icon' => 'receipt', 
                'bg' => '#f0fdf4', 
                'border' => '#bbf7d0', 
                'iconColor' => '#15803d', 
                'title' => 'Pembayaran', 
                'url' => '/pembayaran/index', 
                'sub' => 'Catat Transaksi'
            ],
            [
                'icon' => 'user-plus', 
                'bg' => '#fffbeb', 
                'border' => '#fde68a', 
                'iconColor' => '#b45309', 
                'title' => 'Panitia PPDB', 
                'url' => '/pendaftaran-ppdb/index', 
                'sub' => 'Calon Santri Baru'
            ],
            [
                'icon' => 'chalkboard-teacher', 
                'bg' => '#f0f9ff', 
                'border' => '#bae6fd', 
                'iconColor' => '#0369a1', 
                'title' => 'Monitor Guru', 
                'url' => '/sesi-absensi/monitoring-guru', 
                'sub' => 'Presensi KBM Live'
            ],
            [
                'icon' => 'gavel', 
                'bg' => '#fff1f2', 
                'border' => '#fecdd3', 
                'iconColor' => '#be123c', 
                'title' => 'Pelanggaran', 
                'url' => '/pelanggaran-santri/index', 
                'sub' => 'Takzir & Disiplin'
            ],
        ];
        foreach ($shortcuts as $sc): ?>
            <div class="col-lg-2 col-md-4 col-6">
                <a href="<?= Url::to([$sc['url']]) ?>" class="quick-nav-card">
                    <div class="quick-nav-icon" style="background: <?= $sc['bg'] ?>; border: 1.5px solid <?= $sc['border'] ?>;">
                        <i class="fas fa-<?= $sc['icon'] ?>" style="color: <?= $sc['iconColor'] ?>; font-size: 22px;"></i>
                    </div>
                    <span class="quick-nav-title"><?= $sc['title'] ?></span>
                    <small class="quick-nav-sub"><?= $sc['sub'] ?></small>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 6. TAB MULTI-GRAFIK ANALITIK & SEBARAN DEMOGRAFI -->
    <!-- ========================================================= -->
    <div class="row g-3 g-md-4 mb-4">
        <!-- Tab Multi-Grafik (KIRI: Col-lg-8) -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="fw-bold text-dark m-0"><i class="fas fa-chart-line text-success me-2"></i> Analitik Tren Akademik & Finansial</h6>
                        <small class="text-muted">Visualisasi performa kedisiplinan, arus kas, dan pertumbuhan santri</small>
                    </div>
                    <ul class="nav nav-pills chart-pills m-0" id="chartTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active rounded-pill px-3 py-1.5 small fw-semibold" id="tab-disiplin" data-bs-toggle="pill" data-toggle="pill" href="#content-disiplin" role="tab">
                                <i class="fas fa-chart-bar me-1"></i> Kehadiran
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link rounded-pill px-3 py-1.5 small fw-semibold" id="tab-finance" data-bs-toggle="pill" data-toggle="pill" href="#content-finance" role="tab">
                                <i class="fas fa-money-bill-transfer me-1"></i> Arus Kas
                            </a>
                        </li>
                        <?php if ($canSeePondokAnalytics): ?>
                        <li class="nav-item">
                            <a class="nav-link rounded-pill px-3 py-1.5 small fw-semibold" id="tab-santri-pondok" data-bs-toggle="pill" data-toggle="pill" href="#content-santri-pondok" role="tab">
                                <i class="fas fa-mosque me-1"></i> Masuk Pondok
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ($canSeeSekolahAnalytics): ?>
                        <li class="nav-item">
                            <a class="nav-link rounded-pill px-3 py-1.5 small fw-semibold" id="tab-santri-sekolah" data-bs-toggle="pill" data-toggle="pill" href="#content-santri-sekolah" role="tab">
                                <i class="fas fa-school me-1"></i> Masuk Sekolah
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="card-body p-4">
                    <div class="tab-content" id="chartTabsContent">
                        <!-- Chart 1: Disiplin Kehadiran -->
                        <div class="tab-pane fade show active" id="content-disiplin" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill small">
                                    <i class="fas fa-calendar-alt text-success me-1"></i> 6 Bulan Terakhir
                                </span>
                                <small class="text-muted">Target Minimal Kehadiran Pesantren: <b>85%</b></small>
                            </div>
                            <div style="height: 290px;">
                                <canvas id="chartDisiplin"></canvas>
                            </div>
                        </div>

                        <!-- Chart 2: Arus Kas Finansial (Pemasukan vs Pengeluaran) -->
                        <div class="tab-pane fade" id="content-finance" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill small">
                                    <i class="fas fa-coins text-warning me-1"></i> Pemasukan vs Pengeluaran Kas
                                </span>
                                <small class="text-muted">Dalam satuan Rupiah (IDR)</small>
                            </div>
                            <div style="height: 290px;">
                                <canvas id="chartFinance"></canvas>
                            </div>
                        </div>

                        <!-- Chart 3A: Analitik Santri Baru Masuk Pondok per Tahun (Berdasarkan Tanggal Masuk Pondok) -->
                        <?php if ($canSeePondokAnalytics): ?>
                        <div class="tab-pane fade" id="content-santri-pondok" role="tabpanel">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill small">
                                    <i class="fas fa-mosque text-success me-1"></i> Santri Baru Masuk Pondok per Tahun
                                </span>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill small">
                                        Total Tercatat: <b><?= number_format($pondokMasukTotal, 0, ',', '.') ?></b> Santri
                                    </span>
                                    <small class="text-muted">Basis: <b>Tanggal Masuk Pondok</b></small>
                                </div>
                            </div>
                            <div style="height: 290px;">
                                <canvas id="lineChartSantriPondok"></canvas>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Chart 3B: Analitik Siswa Baru Masuk Sekolah per Tahun (Berdasarkan Tahun Masuk Sekolah + Riwayat PPDB/Kelanjutan) -->
                        <?php if ($canSeeSekolahAnalytics): ?>
                        <div class="tab-pane fade" id="content-santri-sekolah" role="tabpanel">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill small">
                                    <i class="fas fa-school text-primary me-1"></i> Siswa Baru Masuk Sekolah &bull; <?= Html::encode($sekolahUnitScopeLabel) ?>
                                </span>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill small">
                                        Total Tercatat: <b><?= number_format($sekolahMasukTotal, 0, ',', '.') ?></b> Siswa
                                    </span>
                                    <small class="text-muted">Basis: <b>Tahun Masuk Sekolah</b> (PPDB &amp; Kelanjutan)</small>
                                </div>
                            </div>
                            <div style="height: 290px;">
                                <canvas id="barChartSantriSekolah"></canvas>
                            </div>
                            <?php if (!empty($sekolahUnitBreakdown)): ?>
                            <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top" style="border-color: #f1f5f9 !important;">
                                <?php foreach ($sekolahUnitBreakdown as $ub): ?>
                                    <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                        <i class="fas fa-graduation-cap text-primary me-1"></i>
                                        <?= Html::encode($ub['nama_unit']) ?>: <b><?= (int)$ub['total'] ?></b>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Demografi Wilayah & Komposisi Santri (KANAN: Col-lg-4) -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-dark m-0"><i class="fas fa-map-marker-alt text-success me-2"></i> Demografi & Komposisi</h6>
                        <small class="text-muted">Sebaran asal wilayah & rasio gender santri</small>
                    </div>
                </div>
                <div class="card-body p-4 d-flex flex-column align-items-center justify-content-center">
                    <div style="height: 210px; width: 100%;" class="mb-3">
                        <canvas id="pieChartWilayah"></canvas>
                    </div>
                    
                    <!-- Progress Bar Komposisi Gender -->
                    <div class="w-100 pt-3 border-top" style="border-color: #f1f5f9 !important;">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 12px;">
                            <span class="text-muted"><i class="fas fa-mars text-primary me-1"></i> Putra (<?= $santriPutra ?>)</span>
                            <span class="text-muted"><i class="fas fa-venus text-danger me-1"></i> Putri (<?= $santriPutri ?>)</span>
                        </div>
                        <div class="progress mb-2" style="height: 8px; border-radius: 4px; background: #e2e8f0;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $pctPutra ?>%;" aria-valuenow="<?= $pctPutra ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            <div class="progress-bar bg-danger" role="progressbar" style="width: <?= $pctPutri ?>%;" aria-valuenow="<?= $pctPutri ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                            <span><?= $pctPutra ?>% Putra</span>
                            <span><?= $pctPutri ?>% Putri</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 7. ANALITIK SEBARAN UNIT PENDIDIKAN & PPDB -->
    <!-- ========================================================= -->
    <div class="row g-3 g-md-4 mb-4">
        <!-- Kolom Kiri: Distribusi Santri per Unit Pendidikan -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-dark m-0"><i class="fas fa-graduation-cap text-success me-2"></i> Distribusi Santri per Unit Pendidikan</h6>
                        <small class="text-muted">Pembagian santri aktif pada unit formal dan madrasah diniyah</small>
                    </div>
                    <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1">
                        <?= count($sebaranUnit) ?> Unit Aktif
                    </span>
                </div>
                <div class="card-body p-4">
                    <?php if (empty($sebaranUnit)): ?>
                        <div class="text-center py-4 text-muted">Belum ada unit pendidikan terdaftar.</div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3.5">
                            <?php 
                            $colors = ['#059669', '#0284c7', '#f59e0b', '#8b5cf6', '#ec4899', '#64748b'];
                            foreach ($sebaranUnit as $idx => $unitItem): 
                                $color = $colors[$idx % count($colors)];
                            ?>
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                            <i class="fas fa-building me-1.5" style="color: <?= $color ?>;"></i>
                                            <?= Html::encode($unitItem['nama_unit']) ?>
                                        </div>
                                        <div class="text-end">
                                            <b class="text-dark"><?= number_format($unitItem['total']) ?></b> <small class="text-muted">santri (<?= $unitItem['persen'] ?>%)</small>
                                        </div>
                                    </div>
                                    <div class="progress" style="height: 7px; border-radius: 4px; background: #e2e8f0;">
                                        <div class="progress-bar" role="progressbar" style="width: <?= $unitItem['persen'] ?>%; background-color: <?= $color ?>;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Analitik PPDB & Kesiapan Akademik -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-dark m-0"><i class="fas fa-user-plus text-primary me-2"></i> Penerimaan Santri Baru (PPDB) & Kesiapan Akademik</h6>
                        <small class="text-muted">Statistik pendaftaran santri baru dan kelengkapan bahan ajar</small>
                    </div>
                    <?= Html::a('Buka PPDB <i class="fas fa-arrow-right ms-1"></i>', ['/pendaftaran-ppdb/index'], ['class' => 'btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold', 'style' => 'font-size: 11px;']) ?>
                </div>
                <div class="card-body p-4">
                    <!-- 3 Kotak Mini PPDB -->
                    <div class="row g-3 mb-4">
                        <div class="col-4">
                            <div class="p-3 rounded-4 text-center bg-light border border-light-subtle">
                                <small class="text-primary fw-bold text-uppercase d-block mb-1" style="font-size: 10.5px;">Total Pendaftar</small>
                                <h3 class="fw-black text-primary mb-0"><?= number_format($totalPpdb) ?></h3>
                                <small class="text-muted" style="font-size: 10.5px;">Tahun Ini</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 rounded-4 text-center bg-light border border-light-subtle">
                                <small class="text-success fw-bold text-uppercase d-block mb-1" style="font-size: 10.5px;">Diterima</small>
                                <h3 class="fw-black text-success mb-0"><?= number_format($ppdbDiterima) ?></h3>
                                <small class="text-muted" style="font-size: 10.5px;">Lolos Seleksi</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 rounded-4 text-center bg-light border border-light-subtle">
                                <small class="text-warning fw-bold text-uppercase d-block mb-1" style="font-size: 10.5px; color: #b45309 !important;">Menunggu</small>
                                <h3 class="fw-black text-dark mb-0"><?= number_format($ppdbBaru) ?></h3>
                                <small class="text-muted" style="font-size: 10.5px;">Proses Verifikasi</small>
                            </div>
                        </div>
                    </div>

                    <!-- Kesiapan Bahan Ajar Guru & Ujian -->
                    <h6 class="fw-bold text-dark mb-2.5" style="font-size: 13px;">
                        <i class="fas fa-chalkboard text-info me-1.5"></i> Kesiapan Kurikulum & Pembelajaran:
                    </h6>
                    <div class="list-group list-group-flush border rounded-4 overflow-hidden">
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                            <span class="text-dark small"><i class="fas fa-book-reader text-primary me-2"></i> Modul Ajar Terunggah</span>
                            <span class="badge bg-primary rounded-pill px-2.5 py-1"><?= $totalModulAjar ?> Modul</span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                            <span class="text-dark small"><i class="fas fa-file-invoice text-success me-2"></i> Bank Soal Terverifikasi</span>
                            <span class="badge bg-success rounded-pill px-2.5 py-1"><?= $soalTerverifikasi ?> Soal Siap Ujian</span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                            <span class="text-dark small"><i class="fas fa-bed text-warning me-2"></i> Kapasitas Asrama Santri</span>
                            <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1"><?= $totalKamar ?> Kamar &bull; <?= $kapasitasKamar ?> Kasur</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 8. LIVE FEEDS 3-KOLOM: ABSENSI, PEMBAYARAN, & PELANGGARAN -->
    <!-- ========================================================= -->
    <div class="row g-3 g-md-4 mb-4">
        <!-- Live Feed Absensi (Col-lg-4) -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 px-3.5 d-flex justify-content-between align-items-center">
                    <h6 class="card-title fw-bold text-dark m-0" style="font-size: 14px;">
                        <i class="fas fa-fingerprint text-primary me-1.5"></i> 5 Absensi Terakhir
                    </h6>
                    <a href="<?= Url::to(['/sesi-absensi/rekap']) ?>" class="btn btn-sm btn-light border fw-bold rounded-pill px-2.5 py-0.5" style="font-size: 11px;">Semua <i class="fas fa-arrow-right ms-0.5"></i></a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if (empty($recentAbsensi)): ?>
                            <div class="text-center p-4 text-muted small"><i class="fas fa-bed fa-2x mb-2 opacity-50"></i><br>Belum ada presensi terekam.</div>
                        <?php else: ?>
                            <?php foreach($recentAbsensi as $absen): 
                                $nm = ($absen->santri) ? Html::encode($absen->santri->nama_lengkap) : 'Santri';
                                $sesi = ($absen->sesi) ? Html::encode($absen->sesi->nama_sesi) : 'Sesi Kegiatan';
                                $st = !empty($absen->status_kehadiran) ? $absen->status_kehadiran : (!empty($absen->status) ? $absen->status : 'Hadir');
                                $stBadge = 'bg-success';
                                if (in_array($st, ['S', 'Sakit'])) $stBadge = 'bg-warning text-dark';
                                elseif (in_array($st, ['I', 'Izin'])) $stBadge = 'bg-info text-dark';
                                elseif (in_array($st, ['A', 'Alpa', 'Alfa'])) $stBadge = 'bg-danger text-white';
                                $scanTime = !empty($absen->waktu_scan) ? date('H:i', strtotime($absen->waktu_scan)) : '-';
                            ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-3.5 py-2.5 border-light hover-feed">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2.5 flex-shrink-0" style="width: 34px; height: 34px;">
                                        <i class="fas fa-user-graduate text-success small"></i>
                                    </div>
                                    <div style="line-height: 1.2;">
                                        <h6 class="m-0 fw-bold text-dark text-truncate" style="font-size: 13px; max-width: 150px;"><?= $nm ?></h6>
                                        <small class="text-muted" style="font-size: 11px;"><i class="far fa-clock"></i> <?= $scanTime ?> WIB &bull; <?= substr($sesi, 0, 16) ?></small>
                                    </div>
                                </div>
                                <span class="badge <?= $stBadge ?> rounded-pill px-2 py-0.5" style="font-size: 10px;"><?= Html::encode($st) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Feed Pembayaran (Col-lg-4) -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 px-3.5 d-flex justify-content-between align-items-center">
                    <h6 class="card-title fw-bold text-dark m-0" style="font-size: 14px;">
                        <i class="fas fa-wallet text-success me-1.5"></i> 5 Pembayaran Terakhir
                    </h6>
                    <a href="<?= Url::to(['/pembayaran/index']) ?>" class="btn btn-sm btn-light border fw-bold rounded-pill px-2.5 py-0.5" style="font-size: 11px;">Semua <i class="fas fa-arrow-right ms-0.5"></i></a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if (empty($recentPembayaran)): ?>
                            <div class="text-center p-4 text-muted small"><i class="fas fa-receipt fa-2x mb-2 opacity-50"></i><br>Belum ada transaksi.</div>
                        <?php else: ?>
                            <?php foreach($recentPembayaran as $bayar): 
                                $nmSantri = ($bayar->tagihan && $bayar->tagihan->santri) ? Html::encode($bayar->tagihan->santri->nama_lengkap) : 'Hamba Allah';
                                $nmTagihan = $bayar->tagihan ? Html::encode($bayar->tagihan->jenis_tagihan) : 'Pembayaran';
                            ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-3.5 py-2.5 border-light hover-feed">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2.5 flex-shrink-0" style="width: 34px; height: 34px;">
                                        <i class="fas fa-file-invoice-dollar text-success small"></i>
                                    </div>
                                    <div style="line-height: 1.2;">
                                        <h6 class="m-0 fw-bold text-dark text-truncate" style="font-size: 13px; max-width: 140px;"><?= $nmSantri ?></h6>
                                        <small class="text-muted" style="font-size: 11px;"><?= date('d M, H:i', strtotime($bayar->waktu_bayar)) ?></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="d-block fw-bold text-success" style="font-size: 12.5px;">+ Rp <?= number_format($bayar->nominal_bayar, 0, ',', '.') ?></span>
                                    <span class="badge bg-light text-secondary border px-1.5 py-0" style="font-size: 9px;"><?= Html::encode(strtoupper((string)$bayar->metode_pembayaran)) ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Feed Pelanggaran / Disiplin (Col-lg-4) -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 px-3.5 d-flex justify-content-between align-items-center">
                    <h6 class="card-title fw-bold text-dark m-0" style="font-size: 14px;">
                        <i class="fas fa-gavel text-danger me-1.5"></i> 5 Pelanggaran Terakhir
                    </h6>
                    <a href="<?= Url::to(['/pelanggaran-santri/index']) ?>" class="btn btn-sm btn-light border fw-bold rounded-pill px-2.5 py-0.5" style="font-size: 11px;">Semua <i class="fas fa-arrow-right ms-0.5"></i></a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if (empty($recentPelanggaran)): ?>
                            <div class="text-center p-4 text-muted small"><i class="fas fa-check-circle fa-2x mb-2 text-success opacity-50"></i><br>Nihil pelanggaran tercatat.</div>
                        <?php else: ?>
                            <?php foreach($recentPelanggaran as $plg): 
                                $nmSantri = ($plg->santri) ? Html::encode($plg->santri->nama_lengkap) : 'Santri';
                            ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-3.5 py-2.5 border-light hover-feed">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2.5 flex-shrink-0" style="width: 34px; height: 34px;">
                                        <i class="fas fa-triangle-exclamation text-danger small"></i>
                                    </div>
                                    <div style="line-height: 1.2;">
                                        <h6 class="m-0 fw-bold text-dark text-truncate" style="font-size: 13px; max-width: 140px;"><?= $nmSantri ?></h6>
                                        <small class="text-muted text-truncate d-block" style="font-size: 11px; max-width: 150px;"><?= Html::encode($plg->judul_pelanggaran) ?></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 10px;">+<?= $plg->poin ?> Poin</span>
                                    <small class="d-block text-muted" style="font-size: 10px;"><?= Html::encode($plg->status_penyelesaian) ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 9. MONITORING SANTRI SEDANG IZIN PULANG (POS KAMTIB) -->
    <!-- ========================================================= -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
        <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="card-title fw-bold text-dark m-0 d-flex align-items-center gap-2">
                    <i class="fas fa-person-walking-luggage text-warning"></i> 
                    <span>Monitoring Real-Time Santri Sedang Izin Pulang (Pos Kamtib)</span>
                </h6>
                <small class="text-muted">Pantau batas jam tiba kembali, santri terlambat, dan konfirmasi kedatangan ke pondok</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?= Html::a('Buka Pos Kamtib <i class="fas fa-arrow-right ms-1"></i>', ['/santri-pulang/dashboard'], ['class' => 'btn btn-sm btn-outline-success rounded-pill px-3 fw-bold', 'style' => 'font-size: 11px;']) ?>
                <?= Html::a('Semua Data Izin', ['/santri-pulang/index'], ['class' => 'btn btn-sm btn-light border rounded-pill px-3', 'style' => 'font-size: 11px;']) ?>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="bg-light text-secondary border-bottom border-light">
                        <tr>
                            <th class="ps-4 py-2.5">Santri</th>
                            <th class="py-2.5">Komplek & Kamar</th>
                            <th class="py-2.5">Mulai Pulang</th>
                            <th class="py-2.5">Batas Tiba Kembali</th>
                            <th class="py-2.5">Alasan</th>
                            <th class="py-2.5 text-center">Status Tenggat</th>
                            <th class="pe-4 py-2.5 text-end">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentSantriPulang)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="fas fa-check-circle text-success me-1"></i> Alhamdulillah, seluruh santri berada di pondok pesantren saat ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentSantriPulang as $sp): 
                                $isTelat = $sp->isOverdue();
                                $hariTelat = $isTelat ? $sp->getHariTerlambat() : 0;
                            ?>
                                <tr class="<?= $isTelat ? 'table-danger-subtle' : '' ?>">
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark"><?= Html::encode($sp->santri ? $sp->santri->nama_lengkap : '-') ?></div>
                                        <small class="text-muted">NIS: <?= Html::encode($sp->santri ? $sp->santri->nis : '-') ?></small>
                                    </td>
                                    <td class="py-3">
                                        <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill">
                                            <?= Html::encode($sp->komplek ?: 'Komplek Utama') ?>
                                        </span>
                                        <small class="text-muted d-block mt-0.5">Kamar: <?= Html::encode($sp->kamar ?: '-') ?></small>
                                    </td>
                                    <td class="py-3">
                                        <div><?= date('d M Y', strtotime($sp->tanggal_pulang)) ?></div>
                                        <small class="text-muted"><?= Html::encode($sp->jam_pulang ?: '-') ?> WIB</small>
                                    </td>
                                    <td class="py-3">
                                        <b class="<?= $isTelat ? 'text-danger' : 'text-dark' ?>"><?= date('d M Y', strtotime($sp->tanggal_kembali_rencana)) ?></b>
                                        <small class="text-muted d-block">Jam <?= Html::encode($sp->jam_kembali_rencana ?: '17:00') ?> WIB</small>
                                    </td>
                                    <td class="py-3">
                                        <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill">
                                            <?= Html::encode($sp->alasan) ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-center">
                                        <?php if ($isTelat): ?>
                                            <span class="badge bg-danger shadow-xs px-2.5 py-1 rounded-pill">
                                                <i class="fas fa-exclamation-triangle me-1"></i> Telat <?= $hariTelat ?> Hari
                                            </span>
                                        <?php elseif ($sp->tanggal_kembali_rencana === date('Y-m-d')): ?>
                                            <span class="badge bg-warning text-dark shadow-xs px-2.5 py-1 rounded-pill">
                                                <i class="fas fa-clock me-1"></i> Kembali Hari Ini
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill">
                                                <i class="fas fa-check me-1"></i> Sisa <?= $sp->getDurasiHari() ?> Hari
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        <div class="btn-group btn-group-sm">
                                            <?php if (method_exists($sp, 'getUrlWaPengingat') && $sp->getUrlWaPengingat()): ?>
                                                <a href="<?= $sp->getUrlWaPengingat() ?>" target="_blank" class="btn btn-outline-success" title="Kirim WA Pengingat">
                                                    <i class="fab fa-whatsapp"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?= Html::a('<i class="fas fa-check me-1"></i> Tiba', ['/santri-pulang/view', 'id' => $sp->id], [
                                                'class' => 'btn btn-outline-primary fw-bold',
                                                'title' => 'Konfirmasi Santri Telah Tiba'
                                            ]) ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function updateClock() {
        var now = new Date();
        var h = String(now.getHours()).padStart(2, '0');
        var m = String(now.getMinutes()).padStart(2, '0');
        var s = String(now.getSeconds()).padStart(2, '0');
        var timeStr = h + ':' + m + ':' + s;
        document.querySelectorAll('#clock-realtime, .clock-realtime-el, #clock-realtime-dashboard').forEach(function(el) {
            el.textContent = timeStr;
        });
        setTimeout(updateClock, 1000);
    }
    updateClock();

    document.addEventListener("DOMContentLoaded", function() {
        // --- 1. CHART: TREN KEDISIPLINAN (BAR CHART) ---
        const elDisiplin = document.getElementById('chartDisiplin');
        if (elDisiplin) {
            const ctxDisiplin = elDisiplin.getContext('2d');
            new Chart(ctxDisiplin, {
                type: 'bar',
                data: {
                    labels: <?= $labelBulanDisiplin ?>, 
                    datasets: [{
                        label: 'Tingkat Kehadiran (%)',
                        data: <?= $dataDisiplin ?>, 
                        backgroundColor: 'rgba(5, 150, 105, 0.85)',
                        hoverBackgroundColor: '#047857',
                        borderColor: '#059669',
                        borderWidth: 1,
                        borderRadius: 8,
                        barPercentage: 0.55
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: {
                        y: { min: 0, max: 100, grid: { borderDash: [4, 4], color: '#f1f5f9' }, ticks: { callback: function(v){ return v + '%'; } } },
                        x: { grid: { display: false } }
                    },
                    plugins: { 
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) { return ' Kehadiran: ' + c.parsed.y + '%'; }
                            }
                        }
                    }
                }
            });
        }

        // --- 2. CHART: ARUS KAS FINANSIAL (PEMASUKAN VS PENGELUARAN) ---
        const elFinance = document.getElementById('chartFinance');
        if (elFinance) {
            const ctxFinance = elFinance.getContext('2d');
            new Chart(ctxFinance, {
                type: 'bar',
                data: {
                    labels: <?= $labelBulanFinance ?>,
                    datasets: [
                        {
                            label: 'Penerimaan Kas (Masuk)',
                            data: <?= $dataPemasukanBulan ?>,
                            backgroundColor: 'rgba(5, 150, 105, 0.85)',
                            borderColor: '#059669',
                            borderRadius: 6,
                            barPercentage: 0.65
                        },
                        {
                            label: 'Pengeluaran Kas (Keluar)',
                            data: <?= $dataPengeluaranBulan ?>,
                            backgroundColor: 'rgba(239, 68, 68, 0.85)',
                            borderColor: '#ef4444',
                            borderRadius: 6,
                            barPercentage: 0.65
                        }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            grid: { borderDash: [4, 4], color: '#f1f5f9' },
                            ticks: {
                                callback: function(v) {
                                    if (v >= 1000000) return (v / 1000000) + ' Jt';
                                    if (v >= 1000) return (v / 1000) + ' Rb';
                                    return v;
                                }
                            }
                        },
                        x: { grid: { display: false } }
                    },
                    plugins: {
                        legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11, weight: '600' } } },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' ' + c.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(c.parsed.y);
                                }
                            }
                        }
                    }
                }
            });
        }

        // --- 3A. CHART: SANTRI BARU MASUK PONDOK PER TAHUN (BERDASARKAN TANGGAL MASUK PONDOK) ---
        const elLinePondok = document.getElementById('lineChartSantriPondok');
        if (elLinePondok) {
            const ctxLine = elLinePondok.getContext('2d');
            var gradFill = ctxLine.createLinearGradient(0, 0, 0, 300);
            gradFill.addColorStop(0, 'rgba(5, 150, 105, 0.35)'); 
            gradFill.addColorStop(1, 'rgba(5, 150, 105, 0.0)');
            new Chart(ctxLine, {
                type: 'line',
                data: {
                    labels: <?= $labelPondokJson ?>, 
                    datasets: [{
                        label: 'Santri Baru Masuk Pondok',
                        data: <?= $dataPondokJson ?>, 
                        backgroundColor: gradFill, 
                        borderColor: '#059669', 
                        borderWidth: 3, 
                        pointRadius: 5, 
                        pointHoverRadius: 7,
                        pointBackgroundColor: '#f59e0b', 
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        fill: true, 
                        tension: 0.35 
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { borderDash: [4, 4], color: '#f1f5f9' } },
                        x: { grid: { display: false } }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' Masuk Pondok: ' + c.parsed.y + ' Santri';
                                }
                            }
                        }
                    }
                }
            });
        }

        // --- 3B. CHART: SISWA BARU MASUK SEKOLAH PER TAHUN (BERDASARKAN TAHUN MASUK SEKOLAH) ---
        const elBarSekolah = document.getElementById('barChartSantriSekolah');
        if (elBarSekolah) {
            const ctxSekolah = elBarSekolah.getContext('2d');
            var gradSekolah = ctxSekolah.createLinearGradient(0, 0, 0, 300);
            gradSekolah.addColorStop(0, 'rgba(37, 99, 235, 0.85)');
            gradSekolah.addColorStop(1, 'rgba(59, 130, 246, 0.25)');
            new Chart(ctxSekolah, {
                type: 'bar',
                data: {
                    labels: <?= $labelSekolahJson ?>,
                    datasets: [{
                        label: 'Siswa Baru Masuk Sekolah',
                        data: <?= $dataSekolahJson ?>,
                        backgroundColor: gradSekolah,
                        borderColor: '#2563eb',
                        borderWidth: 2,
                        borderRadius: 8,
                        maxBarThickness: 46
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { borderDash: [4, 4], color: '#f1f5f9' } },
                        x: { grid: { display: false } }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return ' Masuk Sekolah: ' + c.parsed.y + ' Siswa';
                                }
                            }
                        }
                    }
                }
            });
        }

        // Pastikan grafik di dalam tab selalu re-size rapi saat berpindah tab
        document.querySelectorAll('#chartTabs a[data-bs-toggle="pill"], #chartTabs a[data-toggle="pill"]').forEach(function(tabEl) {
            tabEl.addEventListener('shown.bs.tab', function() {
                window.dispatchEvent(new Event('resize'));
            });
        });

        // --- 4. CHART: DEMOGRAFI WILAYAH (DOUGHNUT CHART) ---
        const elPie = document.getElementById('pieChartWilayah');
        if (elPie) {
            const ctxPie = elPie.getContext('2d');
            new Chart(ctxPie, {
                type: 'doughnut',
                data: {
                    labels: <?= $labelWilayah ?>, 
                    datasets: [{
                        data: <?= $dataWilayah ?>, 
                        backgroundColor: ['#059669', '#f59e0b', '#06b6d4', '#ef4444', '#8b5cf6', '#10b981'],
                        borderWidth: 2, 
                        borderColor: '#ffffff',
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '70%', 
                    plugins: { 
                        legend: { position: 'bottom', labels: { boxWidth: 10, padding: 10, font: {size: 11, weight: '600'} } } 
                    }
                }
            });
        }
    });
</script>