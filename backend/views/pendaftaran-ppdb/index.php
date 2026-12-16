<?php
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\grid\GridView;
use common\models\PendaftaranPpdb;
use yii\helpers\ArrayHelper;

$this->title = 'Dashboard Admin PPDB';
$this->params['breadcrumbs'][] = 'PPDB';

// Siapkan list filter untuk unit pilihan di kolom tabel
$allUnitMap = [];
$unitFilter = [];
if (class_exists('common\models\UnitPendidikan')) {
    $allUnitMap = ArrayHelper::map(\common\models\UnitPendidikan::find()->asArray()->all(), 'id', 'nama_unit');
    foreach ($allUnitMap as $uId => $uNama) {
        if ((int)$uId !== 3) {
            $unitFilter[$uId] = $uNama;
        }
    }
}
$unitFilter[0] = 'Hanya Mondok';

// Hitung persentase metrik untuk card eksekutif
$persenLulus = ($totalPendaftar > 0) ? round(($totalLulus / $totalPendaftar) * 100, 1) : 0;
$persenDiterima = ($totalPendaftar > 0) ? round(($totalDiterima / $totalPendaftar) * 100, 1) : 0;
$totalGender = $totalLaki + $totalPerempuan;
$persenLaki = ($totalGender > 0) ? round(($totalLaki / $totalGender) * 100, 1) : 0;
$persenPerempuan = ($totalGender > 0) ? round(($totalPerempuan / $totalGender) * 100, 1) : 0;

// Decode data sumber informasi untuk perhitungan ringkasan
$sumberInfoArr = json_decode($chartSumberInfo, true) ?: [];
$totalRespondenSumber = array_sum(array_column($sumberInfoArr, 'total'));
$topSumberLabel = !empty($sumberInfoArr[0]['label']) ? $sumberInfoArr[0]['label'] : '-';
$topSumberTotal = !empty($sumberInfoArr[0]['total']) ? $sumberInfoArr[0]['total'] : 0;
?>

<!-- Load Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7"></script>

<style>
    /* 🌟 DASHBOARD ADMIN PPDB - 2026 PREMIUM SAAS GRADE 🌟 */
    .dashboard-ppdb-wrapper {
        color: #0f172a;
    }

    /* Filter & Toolbar Bar */
    .filter-pill-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
        padding: 4px 6px 4px 16px;
        display: inline-flex;
        align-items: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        transition: all 0.2s ease;
    }
    .filter-pill-box:hover, .filter-pill-box:focus-within {
        border-color: #10b981;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.12);
    }

    /* KPI Stat Cards */
    .kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 22px 20px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
    }
    .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        border-color: #cbd5e1;
    }
    .kpi-icon-wrap {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .kpi-value {
        font-size: 2.1rem;
        font-weight: 800;
        line-height: 1.1;
        color: #0f172a;
        letter-spacing: -0.02em;
    }
    .kpi-title {
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 4px;
    }
    .kpi-badge {
        font-size: 0.75rem;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* Unit Pendidikan Modern Cards */
    .unit-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px 14px;
        text-align: center;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        transition: all 0.25s ease;
        position: relative;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .unit-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.07);
        border-color: #10b981;
    }
    .unit-stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: #059669;
        opacity: 0.8;
    }
    .unit-stat-card.unit-1::before { background: #059669; }
    .unit-stat-card.unit-2::before { background: #0284c7; }
    .unit-stat-card.unit-3::before { background: #f59e0b; }
    .unit-stat-card.unit-4::before { background: #8b5cf6; }
    .unit-stat-card.unit-5::before { background: #ec4899; }
    .unit-stat-card.unit-6::before { background: #0d9488; }

    /* Chart Cards */
    .dashboard-chart-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow: hidden;
    }
    .dashboard-chart-header {
        padding: 18px 24px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .dashboard-chart-body {
        padding: 22px 24px;
        flex: 1 1 auto;
        position: relative;
    }
    .chart-container-box {
        position: relative;
        width: 100%;
        height: 290px;
        max-height: 290px;
    }

    /* Tab Pills Demografi */
    .demografi-pills {
        background: #f1f5f9;
        padding: 4px;
        border-radius: 9999px;
        display: inline-flex;
        border: 1px solid #e2e8f0;
    }
    .demografi-pills .nav-link {
        border-radius: 9999px !important;
        padding: 5px 14px !important;
        font-size: 0.8rem !important;
        font-weight: 700 !important;
        color: #64748b !important;
        border: none !important;
        background: transparent !important;
        transition: all 0.2s ease;
    }
    .demografi-pills .nav-link:hover {
        color: #059669 !important;
    }
    .demografi-pills .nav-link.active {
        background: #ffffff !important;
        color: #059669 !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08) !important;
    }

    /* Table & Actions */
    .data-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    }
    .data-table-card .card-header {
        background: #ffffff;
        padding: 20px 24px;
        border-bottom: 1px solid #f1f5f9;
    }
    .data-table-card thead th {
        background: #f8fafc !important;
        color: #475569 !important;
        font-size: 0.78rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        font-weight: 700 !important;
        padding: 14px 16px !important;
        border-top: none !important;
        border-bottom: 2px solid #e2e8f0 !important;
    }
    .data-table-card tbody td {
        padding: 14px 16px !important;
        vertical-align: middle !important;
        border-bottom: 1px solid #f1f5f9 !important;
        font-size: 0.88rem;
    }
    .data-table-card tbody tr:hover {
        background-color: #f8fafc !important;
    }
    .btn-action-circle {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        transition: all 0.2s;
        margin: 0 2px;
        font-size: 0.82rem;
    }
    .btn-action-circle.view {
        background: #e0f2fe;
        color: #0284c7;
    }
    .btn-action-circle.view:hover {
        background: #0284c7;
        color: #ffffff;
    }
    .btn-action-circle.edit {
        background: #fef3c7;
        color: #d97706;
    }
    .btn-action-circle.edit:hover {
        background: #d97706;
        color: #ffffff;
    }
    .btn-action-circle.del {
        background: #fee2e2;
        color: #dc2626;
    }
    .btn-action-circle.del:hover {
        background: #dc2626;
        color: #ffffff;
    }

    .truncate-text {
        max-width: 140px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: inline-block;
        vertical-align: middle;
    }
</style>

<div class="pendaftaran-ppdb-index dashboard-ppdb-wrapper">
    
    <!-- 🌟 1. EXECUTIVE HEADER & ACTIONS 🌟 -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded-pill" style="font-size: 0.78rem;">
                    <i class="fas fa-university me-1"></i> PPDB Terpadu
                </span>
                <span class="text-muted" style="font-size: 0.82rem;">Tahun <?= !empty($selectedTahun) ? Html::encode($selectedTahun) : 'Semua Angkatan' ?></span>
            </div>
            <h3 class="fw-bolder text-dark mb-0 d-flex align-items-center gap-2">
                <i class="fas fa-chart-line text-success"></i> <?= Html::encode($this->title) ?>
            </h3>
            <p class="text-muted mb-0" style="font-size: 0.92rem;">Statistik analitik, sebaran demografi, dan manajemen pendaftaran calon santri baru.</p>
        </div>
        
        <div class="d-flex align-items-center flex-wrap gap-2">
            <!-- 🌟 FILTER TAHUN PPDB 🌟 -->
            <form method="GET" action="<?= Url::to(['index']) ?>" class="m-0">
                <div class="filter-pill-box">
                    <i class="fas fa-calendar-alt text-success me-2"></i>
                    <span class="fw-bold text-muted me-2" style="font-size: 0.8rem;">Tahun:</span>
                    <?= Html::dropDownList('tahun', $selectedTahun, $tahunFilter, [
                        'class' => 'form-select border-0 fw-bold text-dark p-0 pe-4',
                        'prompt' => 'Semua Tahun',
                        'onchange' => 'this.form.submit()',
                        'style' => 'cursor: pointer; min-width: 130px; box-shadow: none; background-color: transparent; font-size: 0.88rem;'
                    ]) ?>
                </div>
            </form>

            <a href="<?= Url::to(['export-csv'] + Yii::$app->request->queryParams) ?>" class="btn btn-outline-success fw-bold rounded-pill px-3 py-2 shadow-sm d-inline-flex align-items-center gap-2" target="_blank" style="font-size: 0.88rem;">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
            
            <a href="<?= Url::to(['create']) ?>" class="btn btn-success fw-bold rounded-pill px-4 py-2 shadow-sm d-inline-flex align-items-center gap-2" style="background: linear-gradient(135deg, #059669 0%, #047857 100%); border-color: #047857; font-size: 0.88rem;">
                <i class="fas fa-user-plus"></i> Pendaftaran Baru
            </a>
        </div>
    </div>

    <!-- 🌟 2. BARIS KPI METRIC CARDS (4 KARTU EKSEKUTIF) 🌟 -->
    <div class="row g-3 g-md-4 mb-4">
        
        <!-- CARD 1: TOTAL PENDAFTAR -->
        <div class="col-xl-3 col-sm-6">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="kpi-title">Total Pendaftar</div>
                        <div class="kpi-value"><?= number_format($totalPendaftar) ?></div>
                    </div>
                    <div class="kpi-icon-wrap" style="background: rgba(5, 150, 105, 0.12); color: #059669;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top border-light">
                    <span class="text-muted" style="font-size: 0.8rem;"><i class="fas fa-check-circle text-success me-1"></i> Berkas Masuk</span>
                    <span class="kpi-badge bg-success bg-opacity-10 text-success">
                        Calon Santri
                    </span>
                </div>
            </div>
        </div>

        <!-- CARD 2: GENDER GLOBAL -->
        <div class="col-xl-3 col-sm-6">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="kpi-title">Komposisi Gender</div>
                        <div class="d-flex align-items-baseline gap-2 mt-1">
                            <span class="fw-bold text-primary" style="font-size: 1.35rem;"><i class="fas fa-mars me-1"></i><?= $totalLaki ?></span>
                            <span class="text-muted">/</span>
                            <span class="fw-bold text-danger" style="font-size: 1.35rem;"><i class="fas fa-venus me-1"></i><?= $totalPerempuan ?></span>
                        </div>
                    </div>
                    <div class="kpi-icon-wrap" style="background: rgba(14, 165, 233, 0.12); color: #0284c7;">
                        <i class="fas fa-venus-mars"></i>
                    </div>
                </div>

                <!-- Mini Proportion Bar -->
                <div class="my-2">
                    <div class="progress" style="height: 6px; border-radius: 9999px; background: #fee2e2;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $persenLaki ?>%;" title="Putra: <?= $persenLaki ?>%"></div>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between pt-1 border-top border-light">
                    <span class="text-muted" style="font-size: 0.78rem;">Putra: <strong><?= $persenLaki ?>%</strong></span>
                    <span class="text-muted" style="font-size: 0.78rem;">Putri: <strong><?= $persenPerempuan ?>%</strong></span>
                </div>
            </div>
        </div>

        <!-- CARD 3: LULUS TES / UJIAN -->
        <div class="col-xl-3 col-sm-6">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="kpi-title">Lulus Tes / Ujian</div>
                        <div class="kpi-value text-dark"><?= number_format($totalLulus) ?></div>
                    </div>
                    <div class="kpi-icon-wrap" style="background: rgba(245, 158, 11, 0.14); color: #d97706;">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top border-light">
                    <span class="text-muted" style="font-size: 0.8rem;">Kelulusan:</span>
                    <span class="kpi-badge bg-warning bg-opacity-15 text-dark fw-bold">
                        <i class="fas fa-percentage me-1"></i> <?= $persenLulus ?>% Lulus
                    </span>
                </div>
            </div>
        </div>

        <!-- CARD 4: RESMI DITERIMA -->
        <div class="col-xl-3 col-sm-6">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="kpi-title">Resmi Diterima</div>
                        <div class="kpi-value text-success"><?= number_format($totalDiterima) ?></div>
                    </div>
                    <div class="kpi-icon-wrap" style="background: rgba(16, 185, 129, 0.14); color: #059669;">
                        <i class="fas fa-award"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top border-light">
                    <span class="text-muted" style="font-size: 0.8rem;">Konversi PPDB:</span>
                    <span class="kpi-badge bg-success bg-opacity-10 text-success fw-bold">
                        <i class="fas fa-check-double me-1"></i> <?= $persenDiterima ?>% Diterima
                    </span>
                </div>
            </div>
        </div>

    </div>

    <!-- 🌟 3. SEBARAN PENDAFTAR PER UNIT PENDIDIKAN 🌟 -->
    <div class="mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                <i class="fas fa-layer-group text-success"></i> Sebaran Calon Santri per Unit Pendidikan
            </h6>
            <small class="text-muted">Total <?= count($unitStats) ?> Unit / Jalur Pilihan</small>
        </div>

        <div class="row g-3">
            <?php 
            foreach($unitStats as $index => $stat): 
                $uClass = 'unit-' . (($index % 6) + 1);
            ?>
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="unit-stat-card <?= $uClass ?>">
                        <div>
                            <div class="fw-bold text-truncate text-secondary mb-1" style="font-size: 0.82rem;" title="<?= Html::encode($stat['nama_unit']) ?>">
                                <?= Html::encode($stat['nama_unit']) ?>
                            </div>
                            <div class="fw-bolder text-dark my-1" style="font-size: 1.7rem; line-height: 1.1;">
                                <?= number_format($stat['total']) ?>
                            </div>
                        </div>
                        <div class="pt-2 mt-2 border-top border-light d-flex justify-content-center gap-2" style="font-size: 0.78rem;">
                            <span class="badge bg-light text-primary border border-primary border-opacity-25 px-2 py-1">
                                <i class="fas fa-mars"></i> <?= $stat['total_l'] ?: 0 ?>
                            </span>
                            <span class="badge bg-light text-danger border border-danger border-opacity-25 px-2 py-1">
                                <i class="fas fa-venus"></i> <?= $stat['total_p'] ?: 0 ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 🌟 4. GRAFIK ANALYTICS: SUMBER INFO (DIAGRAM BATANG) & DEMOGRAFI 🌟 -->
    <div class="row g-3 g-md-4 mb-4">
        
        <!-- 🌟 KARTU 1: SUMBER INFORMASI PPDB (DIAGRAM BATANG / BAR CHART) 🌟 -->
        <div class="col-lg-5">
            <div class="dashboard-chart-card">
                <div class="dashboard-chart-header">
                    <div>
                        <h6 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                            <i class="fas fa-chart-bar text-success" style="font-size: 1.1rem;"></i> Sumber Info PPDB
                        </h6>
                        <small class="text-muted" style="font-size: 0.78rem;">Efektivitas kanal promosi & referensi</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border fw-medium px-2 py-1" style="font-size: 0.75rem;">
                            <i class="fas fa-poll me-1"></i> Diagram Batang
                        </span>
                        <button type="button" class="btn btn-sm btn-light border py-1 px-2 rounded-pill text-muted" id="btnToggleBarOrientation" title="Ganti Orientasi (Horizontal / Vertikal)">
                            <i class="fas fa-sync-alt" style="font-size: 0.75rem;"></i>
                        </button>
                    </div>
                </div>
                
                <div class="dashboard-chart-body d-flex flex-column justify-content-between">
                    <div class="chart-container-box">
                        <canvas id="chartSumberInfo"></canvas>
                    </div>
                    
                    <!-- Mini Highlight Footer Sumber Info -->
                    <div class="pt-3 mt-2 border-top border-light d-flex align-items-center justify-content-between" style="font-size: 0.8rem;">
                        <div class="text-muted">
                            Kanal Terbanyak: <strong class="text-dark"><?= Html::encode($topSumberLabel) ?></strong> (<?= $topSumberTotal ?> anak)
                        </div>
                        <div class="text-muted">
                            Total: <strong class="text-success"><?= number_format($totalRespondenSumber) ?></strong> data
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🌟 KARTU 2: DEMOGRAFI & SEBARAN WILAYAH (TAB INTERAKTIF) 🌟 -->
        <div class="col-lg-7">
            <div class="dashboard-chart-card">
                <div class="dashboard-chart-header">
                    <div>
                        <h6 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                            <i class="fas fa-map-marked-alt text-info" style="font-size: 1.1rem;"></i> Statistik Demografi & Asal
                        </h6>
                        <small class="text-muted" style="font-size: 0.78rem;">Sebaran domisili & sekolah asal santri</small>
                    </div>
                    
                    <!-- 🌟 TAB SEGMENTED CONTROLLER 🌟 -->
                    <ul class="nav demografi-pills m-0" id="demografi-tab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="tab-sekolah" data-bs-toggle="pill" data-toggle="pill" href="#pane-sekolah" role="tab">
                                <i class="fas fa-school me-1"></i> Sekolah
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-kecamatan" data-bs-toggle="pill" data-toggle="pill" href="#pane-kecamatan" role="tab">
                                <i class="fas fa-map-marker-alt me-1"></i> Kecamatan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-kabupaten" data-bs-toggle="pill" data-toggle="pill" href="#pane-kabupaten" role="tab">
                                <i class="fas fa-city me-1"></i> Kabupaten
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-provinsi" data-bs-toggle="pill" data-toggle="pill" href="#pane-provinsi" role="tab">
                                <i class="fas fa-globe-asia me-1"></i> Provinsi
                            </a>
                        </li>
                    </ul>
                </div>
                
                <div class="dashboard-chart-body">
                    <div class="tab-content w-100" id="demografi-tabContent">
                        <div class="tab-pane fade show active w-100" id="pane-sekolah" role="tabpanel">
                            <div class="chart-container-box"><canvas id="chartSekolah"></canvas></div>
                        </div>
                        <div class="tab-pane fade w-100" id="pane-kecamatan" role="tabpanel">
                            <div class="chart-container-box"><canvas id="chartKecamatan"></canvas></div>
                        </div>
                        <div class="tab-pane fade w-100" id="pane-kabupaten" role="tabpanel">
                            <div class="chart-container-box"><canvas id="chartKabupaten"></canvas></div>
                        </div>
                        <div class="tab-pane fade w-100" id="pane-provinsi" role="tabpanel">
                            <div class="chart-container-box"><canvas id="chartProvinsi"></canvas></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- 🌟 5. TABEL LENGKAP CALON SANTRI PPDB 🌟 -->
    <div class="data-table-card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                    <i class="fas fa-id-card-alt text-success"></i> Data Calon Santri Terdaftar
                </h5>
                <small class="text-muted">Kelola berkas, status penerimaan, dan komunikasi via WhatsApp.</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 rounded-pill" style="font-size: 0.8rem;">
                    <i class="fas fa-database me-1"></i> <?= number_format($dataProvider->getTotalCount()) ?> Data Terfilter
                </span>
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel, 
                'layout' => "{items}\n<div class='p-3 d-flex justify-content-between align-items-center flex-wrap gap-2'>{summary}{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn', 
                        'header' => 'No',
                        'contentOptions' => ['class' => 'text-center text-muted fw-bold', 'style' => 'width: 40px;']
                    ],
                    
                    [
                        'attribute' => 'nama_lengkap',
                        'format' => 'raw',
                        'value' => function($model) {
                            $genderIcon = ($model->jenis_kelamin === 'L') 
                                ? "<span class='text-primary' title='Laki-laki'><i class='fas fa-mars'></i></span>" 
                                : "<span class='text-danger' title='Perempuan'><i class='fas fa-venus'></i></span>";

                            return "<div>
                                <div class='fw-bold text-dark' style='font-size: 0.95rem;'>" . Html::encode($model->nama_lengkap) . "</div>
                                <div class='d-flex align-items-center gap-2 mt-1'>
                                    <span class='badge bg-light text-secondary border' style='font-size: 0.72rem;'><i class='fas fa-ticket-alt text-success me-1'></i> " . Html::encode($model->no_pendaftaran) . "</span>
                                    <span style='font-size: 0.78rem;'>{$genderIcon}</span>
                                </div>
                            </div>";
                        },
                        'contentOptions' => ['style' => 'min-width: 200px;'],
                    ],
                    [
                        'attribute' => 'pilihan_unit_id',
                        'label' => 'Unit Pilihan',
                        'format' => 'raw',
                        'filter' => $unitFilter,
                        'value' => function($model) use ($allUnitMap) {
                            if ($model->pilihan_unit_id === 0 || $model->pilihan_unit_id === '0') {
                                return "<span class='badge bg-secondary px-2 py-1 rounded-pill'>Hanya Mondok</span>";
                            }
                            $namaUnit = $allUnitMap[$model->pilihan_unit_id] ?? null;
                            return $namaUnit 
                                ? "<span class='badge bg-info bg-opacity-10 text-primary border border-info border-opacity-25 px-2 py-1 rounded-pill fw-bold'>" . Html::encode($namaUnit) . "</span>" 
                                : '<span class="text-muted">-</span>';
                        },
                        'contentOptions' => ['style' => 'width: 130px;'],
                    ],
                    [
                        'attribute' => 'asal_sekolah',
                        'format' => 'raw',
                        'value' => function($model) {
                            return !empty($model->asal_sekolah) 
                                ? "<span class='fw-medium text-secondary'>" . Html::encode($model->asal_sekolah) . "</span>" 
                                : '<small class="text-muted"><i>Tidak diisi</i></small>';
                        },
                        'contentOptions' => ['style' => 'min-width: 140px;'],
                    ],
                    [
                        'attribute' => 'prestasi',
                        'format' => 'raw',
                        'value' => function($model) {
                            if (empty($model->prestasi)) return '<small class="text-muted"><i>Tidak ada</i></small>';
                            return "<span class='truncate-text text-dark' title='" . Html::encode($model->prestasi) . "'><i class='fas fa-medal text-warning me-1'></i> " . Html::encode($model->prestasi) . "</span>";
                        },
                        'contentOptions' => ['style' => 'width: 130px;'],
                    ],
                    [
                        'attribute' => 'no_hp_ortu',
                        'label' => 'WhatsApp & Notif',
                        'format' => 'raw',
                        'value' => function($model) {
                            $cleanPhone = preg_replace('/[^0-9]/', '', (string)$model->no_hp_ortu);
                            $waLink = "<a href='https://wa.me/{$cleanPhone}' target='_blank' class='btn btn-xs btn-outline-success fw-bold py-1 px-2 rounded-pill text-nowrap' style='font-size: 0.78rem;'>
                                <i class='fab fa-whatsapp me-1'></i> " . Html::encode($model->no_hp_ortu) . "
                            </a>";
                            
                            $notifBadge = '';
                            if ($model->status_pendaftaran === 'Diterima') {
                                if ($model->pesan_wa_terkirim) {
                                    $notifBadge = "<div class='mt-1'><span class='badge bg-success bg-opacity-10 text-success border border-success border-opacity-25' style='font-size: 10px;' title='Terkirim: " . Html::encode($model->waktu_wa_terkirim) . "'><i class='fas fa-check-double me-1'></i> WA Terkirim</span></div>";
                                } else {
                                    $notifBadge = "<div class='mt-1'><span class='badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25' style='font-size: 10px;'><i class='fas fa-clock me-1'></i> Belum Terkirim</span></div>";
                                }
                            }
                            return $waLink . $notifBadge;
                        },
                        'contentOptions' => ['style' => 'width: 140px;'],
                    ],
                    [
                        'attribute' => 'status_pendaftaran',
                        'label' => 'Status & Berkas',
                        'format' => 'raw',
                        'filter' => ['Baru' => 'Baru', 'Berkas Diproses' => 'Diproses', 'Lulus Tes' => 'Lulus', 'Diterima' => 'Diterima', 'Ditolak' => 'Ditolak', 'Cabut Berkas' => 'Cabut Berkas'], 
                        'value' => function($model) {
                            $badgeClass = 'bg-info bg-opacity-15 text-info border border-info border-opacity-25';
                            if ($model->status_pendaftaran == 'Lulus Tes') $badgeClass = 'bg-warning bg-opacity-15 text-dark border border-warning border-opacity-25';
                            if ($model->status_pendaftaran == 'Diterima') $badgeClass = 'bg-success bg-opacity-15 text-success border border-success border-opacity-25';
                            if ($model->status_pendaftaran == 'Ditolak' || $model->status_pendaftaran == 'Cabut Berkas') $badgeClass = 'bg-danger bg-opacity-15 text-danger border border-danger border-opacity-25';
                            
                            $html = "<span class='badge {$badgeClass} px-2 py-1 rounded-pill fw-bold'>" . Html::encode($model->status_pendaftaran) . "</span>";
                            
                            if ($model->status_pendaftaran === 'Diterima') {
                                if ($model->santri_id) {
                                    $html .= "<div class='mt-1'><a href='" . Url::to(['/santri/view', 'id' => $model->santri_id]) . "' class='badge bg-primary text-white text-decoration-none rounded-pill' style='font-size: 10px;' title='Lihat data di master santri'><i class='fas fa-user-check me-1'></i> Santri Aktif</a></div>";
                                }
                                $statDaftarUlang = $model->status_daftar_ulang ?: 'Belum Daftar Ulang';
                                $badgeDU = 'bg-secondary';
                                if ($statDaftarUlang === 'Terverifikasi') $badgeDU = 'bg-success';
                                elseif ($statDaftarUlang === 'Menunggu Verifikasi') $badgeDU = 'bg-warning text-dark';
                                $html .= "<div class='mt-1'><span class='badge {$badgeDU} rounded-pill' style='font-size: 10px;' title='Status Berkas Daftar Ulang'><i class='fas fa-folder me-1'></i> " . Html::encode($statDaftarUlang) . "</span></div>";
                            }
                            return $html;
                        },
                        'contentOptions' => ['style' => 'width: 140px;'],
                    ],
                    
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'template' => '{terima} {kirim_wa} {view} {update} {delete}',
                        'buttons' => [
                            'terima' => function ($url, $model) {
                                if ($model->status_pendaftaran !== 'Diterima') {
                                    return Html::a('<i class="fas fa-check-circle me-1"></i> Terima', ['terima', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-success fw-bold px-2 py-1 shadow-sm text-nowrap me-1',
                                        'title' => 'Terima Calon Santri & Kirim WhatsApp Otomatis',
                                        'data-confirm' => "Apakah Anda yakin ingin MENERIMA calon santri \"{$model->nama_lengkap}\"?\n\n1. Status diubah menjadi 'Diterima'\n2. Data otomatis dimasukkan ke database Santri resmi (dibuatkan NIS & berkas tersinkronisasi)\n3. Notifikasi WhatsApp pengumuman dikirim otomatis ke {$model->no_hp_ortu}",
                                        'data-method' => 'post',
                                        'style' => 'font-size: 11px; border-radius: 6px;'
                                    ]);
                                }
                                return '';
                            },
                            'kirim_wa' => function ($url, $model) {
                                if ($model->status_pendaftaran === 'Diterima') {
                                    return Html::a('<i class="fab fa-whatsapp me-1"></i> WA', ['kirim-wa', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-outline-success fw-bold px-2 py-1 text-nowrap me-1',
                                        'title' => 'Kirim Ulang Notifikasi WhatsApp Kelulusan & Link Daftar Ulang',
                                        'data-confirm' => "Kirim ulang pesan WhatsApp pengumuman kelulusan dan formulir daftar ulang ke {$model->no_hp_ortu}?",
                                        'data-method' => 'post',
                                        'style' => 'font-size: 11px; border-radius: 6px;'
                                    ]);
                                }
                                return '';
                            },
                            'view' => function ($url, $model) {
                                return Html::a('<i class="fas fa-eye"></i>', $url, [
                                    'class' => 'btn-action-circle view', 
                                    'title' => 'Lihat Detail & Berkas'
                                ]);
                            },
                            'update' => function ($url, $model) {
                                return Html::a('<i class="fas fa-pencil-alt"></i>', $url, [
                                    'class' => 'btn-action-circle edit', 
                                    'title' => 'Edit Data'
                                ]);
                            },
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash"></i>', $url, [
                                    'class' => 'btn-action-circle del', 
                                    'title' => 'Hapus Data',
                                    'data-confirm' => 'Yakin ingin menghapus data calon santri ini?',
                                    'data-method' => 'post'
                                ]);
                            },
                        ],
                        'contentOptions' => ['class' => 'text-center text-nowrap', 'style' => 'width: 170px;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>

<!-- 🌟 SCRIPT CHART.JS UNTUK GRAFIK DIAGRAM BATANG & DEMOGRAFI 🌟 -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    
    // Palet warna modern berkelas
    const barPalette = [
        '#059669', // Emerald
        '#0284c7', // Sky
        '#d97706', // Amber
        '#7c3aed', // Violet
        '#ec4899', // Pink
        '#0d9488', // Teal
        '#4f46e5', // Indigo
        '#64748b'  // Slate
    ];

    const paletSekolah = ['#059669', '#10b981', '#34d399', '#6ee7b7', '#a7f3d0']; 
    const paletKecamatan = ['#0ea5e9', '#38bdf8', '#7dd3fc', '#bae6fd', '#0284c7']; 
    const paletKabupaten = ['#f59e0b', '#fbbf24', '#fcd34d', '#fde68a', '#d97706']; 
    const paletProvinsi = ['#8b5cf6', '#a78bfa', '#c4b5fd', '#ddd6fe', '#7c3aed']; 

    // =========================================================
    // 🌟 1. DIAGRAM BATANG: SUMBER INFO PPDB (BAR CHART)
    // =========================================================
    let sumberInfoChartInstance = null;
    let currentOrientation = 'y'; // default horizontal bar chart

    function createBarSumberInfo(orientation) {
        let el = document.getElementById('chartSumberInfo');
        if (!el) return;

        let rawData = <?= Json::htmlEncode(is_string($chartSumberInfo) ? (json_decode($chartSumberInfo, true) ?: []) : ($chartSumberInfo ?: [])) ?>;
        if (!rawData || rawData.length === 0) {
            el.parentElement.innerHTML = '<div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted"><i class="fas fa-chart-bar fa-3x mb-2 text-secondary opacity-50"></i><p class="mb-0 fw-medium">Belum ada data sumber informasi</p></div>';
            return;
        }

        let labels = rawData.map(item => item.label);
        let values = rawData.map(item => Number(item.total));
        let totalSum = values.reduce((acc, curr) => acc + curr, 0);

        if (sumberInfoChartInstance) {
            sumberInfoChartInstance.destroy();
        }

        sumberInfoChartInstance = new Chart(el, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Pendaftar',
                    data: values,
                    backgroundColor: labels.map((_, i) => barPalette[i % barPalette.length]),
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: orientation === 'y' ? 18 : 26,
                    maxBarThickness: 32
                }]
            },
            options: {
                indexAxis: orientation, // 'y' = Horizontal Bar, 'x' = Vertical Bar
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#ffffff',
                        titleFont: { size: 12, weight: 'bold' },
                        bodyColor: '#e2e8f0',
                        bodyFont: { size: 12 },
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: true,
                        callbacks: {
                            label: function(ctx) {
                                let val = orientation === 'y' ? ctx.parsed.x : ctx.parsed.y;
                                let pct = totalSum > 0 ? ((val / totalSum) * 100).toFixed(1) : 0;
                                return ' ' + val + ' Calon Santri (' + pct + '%)';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: {
                            color: orientation === 'y' ? 'rgba(226, 232, 240, 0.7)' : 'transparent',
                            borderDash: [3, 3]
                        },
                        ticks: {
                            precision: 0,
                            font: { size: 11, weight: '600' },
                            color: '#64748b'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: orientation === 'x' ? 'rgba(226, 232, 240, 0.7)' : 'transparent',
                            borderDash: [3, 3]
                        },
                        ticks: {
                            precision: 0,
                            font: { size: 11, weight: '600' },
                            color: '#334155'
                        }
                    }
                }
            }
        });
    }

    // Inisialisasi Bar Chart Pertama Kali
    createBarSumberInfo(currentOrientation);

    // Toggle Orientasi Bar Chart (Horizontal ⇄ Vertikal)
    const btnToggle = document.getElementById('btnToggleBarOrientation');
    if (btnToggle) {
        btnToggle.addEventListener('click', function() {
            currentOrientation = (currentOrientation === 'y') ? 'x' : 'y';
            createBarSumberInfo(currentOrientation);
        });
    }

    // =========================================================
    // 🌟 2. DOUGHNUT CHARTS: DEMOGRAFI & WILAYAH
    // =========================================================
    let demografiChartInstances = {};

    function createDonut(ctxId, dataJson, colors) {
        let el = document.getElementById(ctxId);
        if (!el) return;

        let dataParsed = typeof dataJson === 'string' ? JSON.parse(dataJson) : dataJson;
        if (!dataParsed || dataParsed.length === 0) {
            el.parentElement.innerHTML = '<div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted"><i class="fas fa-map-marked-alt fa-3x mb-2 text-secondary opacity-50"></i><p class="mb-0 fw-medium">Belum ada data demografi</p></div>';
            return;
        }

        let labels = dataParsed.map(item => item.label);
        let values = dataParsed.map(item => Number(item.total));

        demografiChartInstances[ctxId] = new Chart(el, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{ 
                    data: values, 
                    backgroundColor: colors, 
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true, 
                maintainAspectRatio: false,
                plugins: { 
                    legend: { 
                        position: 'right', 
                        labels: { 
                            boxWidth: 12, 
                            padding: 12, 
                            font: { size: 11, weight: '600' },
                            color: '#334155'
                        } 
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { size: 12, weight: 'bold' },
                        bodyFont: { size: 12 },
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(ctx) {
                                let totalSum = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                let val = ctx.raw;
                                let pct = totalSum > 0 ? ((val / totalSum) * 100).toFixed(1) : 0;
                                return ' ' + ctx.label + ': ' + val + ' (' + pct + '%)';
                            }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    }

    createDonut('chartSekolah', <?= Json::htmlEncode(is_string($topSekolah) ? (json_decode($topSekolah, true) ?: []) : ($topSekolah ?: [])) ?>, paletSekolah);
    createDonut('chartKecamatan', <?= Json::htmlEncode(is_string($topKecamatan) ? (json_decode($topKecamatan, true) ?: []) : ($topKecamatan ?: [])) ?>, paletKecamatan);
    createDonut('chartKabupaten', <?= Json::htmlEncode(is_string($topKabupaten) ? (json_decode($topKabupaten, true) ?: []) : ($topKabupaten ?: [])) ?>, paletKabupaten);
    createDonut('chartProvinsi', <?= Json::htmlEncode(is_string($topProvinsi) ? (json_decode($topProvinsi, true) ?: []) : ($topProvinsi ?: [])) ?>, paletProvinsi);

    // Auto resize chart saat tab demografi berubah agar tidak glitching
    document.querySelectorAll('#demografi-tab a[data-bs-toggle="pill"], #demografi-tab a[data-toggle="pill"]').forEach(tab => {
        tab.addEventListener('shown.bs.tab', function(e) {
            window.dispatchEvent(new Event('resize'));
            Object.values(demografiChartInstances).forEach(chart => {
                if (chart) chart.resize();
            });
        });
    });

});
</script>