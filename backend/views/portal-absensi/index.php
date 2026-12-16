<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\Json;

/* @var $this yii\web\View */
/* @var $jadwalConfig array */
/* @var $liveSummary array */
/* @var $dapurs common\models\Dapur[] */
/* @var $kompleks array */

$this->title = 'Portal Absensi Terpadu';
$this->params['hideHeader'] = true;
$html5QrLocalUrl = Yii::getAlias('@web') . '/js/html5-qrcode.min.js';
$this->registerJsFile($html5QrLocalUrl, ['position' => \yii\web\View::POS_HEAD]);

$scanUrl   = Url::to(['/portal-absensi/proses-scan']);
$liveUrl   = Url::to(['/portal-absensi/status-live']);
$jadwalUrl = Url::to(['/portal-absensi/simpan-jadwal']);
$sesiUrl   = Url::to(['/sesi-absensi/index']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$jadwalConfigJson = Json::htmlEncode($jadwalConfig);
$dapursPayload    = [];
foreach ($dapurs as $d) {
    $dapursPayload[] = ['id' => (int)$d->id, 'nama' => (string)$d->nama_dapur];
}
$dapursJson = Json::htmlEncode($dapursPayload);
?>

<style>
/* ==========================================================================
   PORTAL ABSENSI TERPADU — CLEAN SIAKAD EMERALD UI & GUIDED 3-STEP UX
   ========================================================================== */
.pa-page {
    max-width: 1420px;
    margin: 0 auto;
    padding-bottom: 2rem;
}

/* 1. HERO HEADER */
.pa-hero {
    background: var(--grad-hero, linear-gradient(135deg, #022c19 0%, #065430 60%, #047857 100%));
    color: #fff;
    border-radius: 20px;
    padding: 1.5rem 1.75rem;
    box-shadow: 0 14px 32px rgba(2, 44, 25, 0.18);
    margin-bottom: 1.25rem;
    position: relative;
    overflow: hidden;
}
.pa-hero::after {
    content: "";
    position: absolute;
    inset-block-start: -40px;
    inset-inline-end: -40px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(251, 191, 36, 0.22) 0%, transparent 70%);
    pointer-events: none;
}
.pa-live-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.25);
    color: #ecfdf5;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    padding: 0.3rem 0.75rem;
    border-radius: 999px;
}
.pa-pulse-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #34d399;
    display: inline-block;
    box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.75);
    animation: paPulse 1.8s infinite;
}
@keyframes paPulse {
    0% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.75); }
    70% { box-shadow: 0 0 0 8px rgba(52, 211, 153, 0); }
    100% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0); }
}
.pa-clock-card {
    background: rgba(1, 27, 14, 0.42);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 14px;
    padding: 0.75rem 1.2rem;
    backdrop-filter: blur(8px);
    min-width: 195px;
    text-align: right;
}
.pa-clock-time {
    font-size: 1.75rem;
    font-weight: 800;
    line-height: 1.1;
    letter-spacing: 0.04em;
    font-variant-numeric: tabular-nums;
    color: #fff;
}
.pa-clock-date {
    font-size: 0.78rem;
    color: #a7f3d0;
    margin-top: 0.2rem;
}

/* 2. KPI SUMMARY STRIP */
.pa-kpi-card {
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 16px;
    padding: 1rem 1.1rem;
    height: 100%;
    cursor: pointer;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    display: flex;
    align-items: center;
    gap: 0.9rem;
    text-align: left;
    width: 100%;
}
.pa-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 22px rgba(2, 44, 25, 0.08);
    border-color: #10b981;
}
.pa-kpi-card.is-selected {
    border-color: #047857;
    background: #f0fdf4;
    box-shadow: 0 6px 18px rgba(4, 120, 87, 0.14);
}
.pa-kpi-icon {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
}
.pa-kpi-label {
    font-size: 0.78rem;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.pa-kpi-num {
    font-size: 1.55rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}
.pa-kpi-sub {
    font-size: 0.78rem;
    font-weight: 600;
    margin-top: 0.1rem;
}

/* 3. MAIN SCANNER WORKSPACE CARD */
.pa-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}
.pa-card-head {
    padding: 0.95rem 1.25rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.pa-step-block {
    padding: 1.15rem 1.35rem;
    border-bottom: 1px solid #f1f5f9;
}
.pa-step-block:last-child {
    border-bottom: none;
}
.pa-step-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    flex-wrap: wrap;
}
.pa-step-title {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    font-weight: 700;
    font-size: 0.95rem;
    color: #0f172a;
}
.pa-step-num {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #047857;
    color: #fff;
    font-size: 0.78rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

/* 4. ACCESSIBLE SINGLE-ROW SCROLLABLE TABS (per modern-web-guidance `tabs`) */
.pa-tablist {
    display: flex;
    gap: 0.45rem;
    overflow-x: auto;
    scroll-snap-type: inline proximity;
    padding-bottom: 0.35rem;
    border-bottom: 1px solid #e2e8f0;
    scrollbar-width: none;
}
.pa-tablist::-webkit-scrollbar {
    display: none;
}
.pa-tab {
    position: relative;
    flex: none;
    scroll-snap-align: start;
    border: 1px solid transparent;
    background: #f8fafc;
    color: #475569;
    border-radius: 10px 10px 0 0;
    padding: 0.62rem 1rem;
    font-weight: 600;
    font-size: 0.88rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    transition: background 0.16s ease, color 0.16s ease;
    white-space: nowrap;
}
.pa-tab:hover {
    background: #ecfdf5;
    color: #065f46;
}
.pa-tab:focus-visible {
    outline: 2px solid #047857;
    outline-offset: -2px;
}
.pa-tab[aria-selected="true"] {
    background: #ecfdf5;
    color: #047857;
}
/* Non-color-only active indicator that takes no layout space (WCAG 1.4.1) */
.pa-tab[aria-selected="true"]::after {
    content: "";
    position: absolute;
    inset: auto 0 0 0;
    border-block-end: 3px solid #047857;
}

.pa-mode-banner {
    margin-top: 0.85rem;
    border-radius: 12px;
    padding: 0.8rem 1rem;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #14532d;
    font-size: 0.88rem;
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
}
.pa-mode-banner.is-info {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1e3a8a;
}
.pa-mode-banner.is-warn {
    background: #fffbeb;
    border-color: #fde68a;
    color: #78350f;
}
.pa-mode-banner.is-purple {
    background: #f5f3ff;
    border-color: #ddd6fe;
    color: #4c1d95;
}

/* 5. CONTEXTUAL STATION PICKER PILLS (STEP 2) */
.pa-station-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.pa-pos-pill {
    border: 1.5px solid #cbd5e1;
    background: #fff;
    color: #334155;
    border-radius: 12px;
    padding: 0.55rem 0.95rem;
    font-weight: 600;
    font-size: 0.86rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    transition: all 0.16s ease;
}
.pa-pos-pill:hover {
    border-color: #047857;
    background: #f0fdf4;
    color: #065f46;
}
.pa-pos-pill[aria-pressed="true"] {
    background: #047857;
    border-color: #047857;
    color: #fff;
    box-shadow: 0 4px 12px rgba(4, 120, 87, 0.25);
}
.pa-station-alert {
    border-radius: 12px;
    padding: 0.75rem 1rem;
    border: 1.5px dashed #f59e0b;
    background: #fffbeb;
    color: #92400e;
    font-size: 0.86rem;
    margin-bottom: 0.75rem;
}
.pa-station-ready {
    border-radius: 12px;
    padding: 0.7rem 1rem;
    border: 1px solid #a7f3d0;
    background: #ecfdf5;
    color: #065f46;
    font-size: 0.86rem;
}

/* 6. SCANNER INPUT & RESULT STAGE (STEP 3) */
.pa-scan-box {
    background: #f8fafc;
    border: 2px solid #cbd5e1;
    border-radius: 16px;
    padding: 0.4rem;
    display: flex;
    align-items: stretch;
    gap: 0.4rem;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.pa-scan-box:focus-within {
    border-color: #047857;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(4, 120, 87, 0.12);
}
.pa-scan-input {
    border: none !important;
    background: transparent !important;
    box-shadow: none !important;
    font-size: 1.15rem;
    font-weight: 700;
    color: #0f172a;
    padding: 0.75rem 1rem;
    flex: 1;
    min-width: 0;
}
.pa-scan-input::placeholder {
    font-weight: 500;
    color: #94a3b8;
    font-size: 0.96rem;
}
.pa-scan-btn {
    border-radius: 12px !important;
    padding: 0.65rem 1.4rem;
    font-weight: 700;
    font-size: 0.95rem;
    background: linear-gradient(135deg, #047857 0%, #059669 100%);
    border: none;
    color: #fff;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    flex-shrink: 0;
}
.pa-scan-btn:hover {
    background: linear-gradient(135deg, #065f46 0%, #047857 100%);
    color: #fff;
}

/* RESULT STAGE */
.pa-result-stage {
    margin-top: 1rem;
    border-radius: 16px;
    padding: 1.25rem;
    border: 2px solid #e2e8f0;
    background: #f8fafc;
    transition: all 0.22s ease;
}
.pa-result-stage.state-success {
    background: #ecfdf5;
    border-color: #10b981;
}
.pa-result-stage.state-warning,
.pa-result-stage.state-no_schedule,
.pa-result-stage.state-duplicate {
    background: #fffbeb;
    border-color: #f59e0b;
}
.pa-result-stage.state-error {
    background: #fef2f2;
    border-color: #ef4444;
}
.pa-result-avatar {
    width: 72px;
    height: 72px;
    border-radius: 16px;
    background: #e2e8f0;
    border: 3px solid #fff;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.65rem;
    font-weight: 800;
    color: #047857;
    overflow: hidden;
    flex-shrink: 0;
}
.pa-meta-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.26rem 0.62rem;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.85);
    border: 1px solid #cbd5e1;
    font-size: 0.78rem;
    font-weight: 600;
    color: #334155;
}

/* COLLAPSIBLE GUIDE */
.pa-guide-details {
    margin-top: 0.9rem;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
    padding: 0.65rem 0.95rem;
}
.pa-guide-details summary {
    cursor: pointer;
    font-weight: 700;
    font-size: 0.84rem;
    color: #047857;
    list-style: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.pa-guide-details summary::-webkit-details-marker {
    display: none;
}
.pa-guide-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 0.65rem;
    margin-top: 0.75rem;
    padding-top: 0.75rem;
    border-top: 1px solid #e2e8f0;
}
.pa-guide-item {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.65rem 0.75rem;
    font-size: 0.8rem;
    color: #475569;
}

/* 7. RIGHT SIDEBAR LIVE MONITOR */
.pa-monitor-item {
    padding: 0.75rem 1.1rem;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
}
.pa-monitor-item:last-child {
    border-bottom: none;
}
.pa-slot-row {
    padding: 0.6rem 1.1rem;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
}
.pa-slot-row:last-child {
    border-bottom: none;
}
.pa-slot-row.is-open {
    background: #f0fdf4;
}

/* 8. RESPONSIVE TABLE (per modern-web-guidance `responsive-table`) */
.pa-table-wrapper {
    overflow: auto;
    max-inline-size: 100%;
    max-block-size: min(440px, 65vh);
    container-type: inline-size;
}
.pa-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.86rem;
    margin: 0;
    --label-1: "Waktu";
    --label-2: "Santri";
    --label-3: "Komplek";
    --label-4: "Kegiatan / Sesi";
    --label-5: "Status";
}
.pa-table thead {
    position: sticky;
    inset-block-start: 0;
    z-index: 2;
    background: #f8fafc;
}
.pa-table thead th {
    padding: 0.7rem 0.9rem;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}
.pa-table tbody th,
.pa-table tbody td {
    padding: 0.7rem 0.9rem;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}
.pa-table tbody tr:hover {
    background: #f8fafc;
}
.pa-table tbody th {
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
}

@container (width < 580px) {
    .pa-table,
    .pa-table thead,
    .pa-table tbody,
    .pa-table tr,
    .pa-table th,
    .pa-table td {
        display: block;
    }
    .pa-table thead {
        display: none;
    }
    .pa-table tbody tr {
        margin: 0.65rem 0.85rem;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #fff;
        overflow: hidden;
    }
    .pa-table tbody th {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.5rem 0.85rem;
        font-size: 0.8rem;
        color: #047857;
    }
    .pa-table tbody td {
        padding: 0.45rem 0.85rem;
        border-bottom: 1px dashed #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        text-align: right;
    }
    .pa-table tbody td:last-child {
        border-bottom: none;
    }
    .pa-table tbody td::before {
        font-size: 0.76rem;
        font-weight: 700;
        color: #64748b;
        text-align: left;
        flex-shrink: 0;
    }
    .pa-table tbody td:nth-child(2)::before { content: var(--label-2); }
    .pa-table tbody td:nth-child(3)::before { content: var(--label-3); }
    .pa-table tbody td:nth-child(4)::before { content: var(--label-4); }
    .pa-table tbody td:nth-child(5)::before { content: var(--label-5); }
}

/* 9. NATIVE MODAL DIALOG (per modern-web-guidance `dialog`) */
dialog.pa-dialog {
    border: none;
    border-radius: 18px;
    padding: 0;
    width: min(760px, calc(100vw - 1.5rem));
    max-height: calc(100dvh - 2rem);
    box-shadow: 0 24px 56px rgba(2, 44, 25, 0.28);
    overflow: hidden;
    background: #fff;
}
dialog.pa-dialog[open] {
    display: flex;
    flex-direction: column;
}
dialog.pa-dialog:modal {
    overscroll-behavior: contain;
}
dialog.pa-dialog::backdrop {
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(4px);
    overflow: hidden;
    overscroll-behavior: contain;
}
.pa-dialog-head {
    background: linear-gradient(135deg, #022c19 0%, #047857 100%);
    color: #fff;
    padding: 1rem 1.35rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}
.pa-dialog-body {
    padding: 1.25rem 1.35rem;
    overflow-y: auto;
    flex: 1;
}
.pa-dialog-foot {
    padding: 0.9rem 1.35rem;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 0.6rem;
}

#qrReaderWrap {
    display: none;
    margin-top: 0.9rem;
    border-radius: 14px;
    overflow: hidden;
    border: 2px dashed #10b981;
    background: #0f172a;
}

@media (max-width: 767.98px) {
    .pa-hero { padding: 1.15rem; }
    .pa-clock-card { text-align: left; min-width: 0; width: 100%; }
    .pa-step-block { padding: 1rem; }
    .pa-scan-box { flex-direction: column; }
    .pa-scan-btn { justify-content: center; width: 100%; }
    .pa-result-avatar { width: 58px; height: 58px; font-size: 1.3rem; }
}
</style>

<div class="pa-page">
    <!-- ================================================================
         HEADER HERO
         ================================================================ -->
    <section class="pa-hero">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 position-relative" style="z-index:1;">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="pa-live-chip">
                        <span class="pa-pulse-dot"></span> LIVE TERINTEGRASI
                    </span>
                    <span class="small" style="color:#a7f3d0;">Portal Guru &bull; Sesi Absensi &bull; Dapur &bull; Komplek</span>
                </div>
                <h1 class="h3 fw-bold text-white mb-1">
                    <i class="fas fa-satellite-dish me-2 text-warning"></i>Portal Absensi Terpadu
                </h1>
                <p class="mb-0" style="color:#d1fae5; font-size:0.92rem; max-width:650px;">
                    Satu pintu pemindaian kartu santri untuk <b>Sekolah Formal</b>, <b>Ngaji Madin</b>, <b>Makan Dapur</b>, dan <b>Jamaah 5 Waktu</b> dengan deteksi jadwal otomatis.
                </p>
            </div>

            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
                <div class="pa-clock-card">
                    <div class="pa-clock-time" id="portalClock">--:--:--</div>
                    <div class="pa-clock-date" id="portalDate"><?= Html::encode($liveSummary['server_date'] ?? date('d M Y')) ?> &bull; WIB</div>
                </div>
                <div class="d-flex flex-row flex-sm-column gap-2">
                    <button type="button" class="btn btn-warning btn-sm fw-bold text-dark px-3 py-2 shadow-sm" id="btnOpenJadwal">
                        <i class="fas fa-clock me-1"></i> Atur Jadwal Rutin
                    </button>
                    <a href="<?= Html::encode($sesiUrl) ?>" class="btn btn-light btn-sm fw-bold text-dark px-3 py-2 shadow-sm">
                        <i class="fas fa-list-check me-1"></i> Data Sesi Absensi
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         4 PILAR RINGKASAN HARI INI (KLIK UNTUK PINDAH MODE)
         ================================================================ -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <button type="button" class="pa-kpi-card" data-switch-mode="sekolah" title="Klik untuk membuka mode Absensi Sekolah">
                <div class="pa-kpi-icon" style="background:#dbeafe; color:#1d4ed8;">
                    <i class="fas fa-school"></i>
                </div>
                <div class="min-w-0">
                    <div class="pa-kpi-label text-truncate">Absensi Sekolah</div>
                    <div class="pa-kpi-num" id="kpiSekolah"><?= (int)($liveSummary['counts_today']['sekolah'] ?? 0) ?></div>
                    <div class="pa-kpi-sub text-primary text-truncate" id="kpiSekolahAktif"><?= count($liveSummary['sekolah_aktif'] ?? []) ?> kelas sedang aktif</div>
                </div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="pa-kpi-card" data-switch-mode="madin" title="Klik untuk membuka mode Ngaji Madin">
                <div class="pa-kpi-icon" style="background:#dcfce7; color:#15803d;">
                    <i class="fas fa-book-quran"></i>
                </div>
                <div class="min-w-0">
                    <div class="pa-kpi-label text-truncate">Ngaji Madin</div>
                    <div class="pa-kpi-num" id="kpiMadin"><?= (int)($liveSummary['counts_today']['madin'] ?? 0) ?></div>
                    <div class="pa-kpi-sub text-success text-truncate" id="kpiMadinAktif"><?= count($liveSummary['madin_aktif'] ?? []) ?> kelas sedang aktif</div>
                </div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="pa-kpi-card" data-switch-mode="makan" title="Klik untuk membuka mode Absensi Makan">
                <div class="pa-kpi-icon" style="background:#fef3c7; color:#b45309;">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="min-w-0">
                    <div class="pa-kpi-label text-truncate">Absensi Makan</div>
                    <div class="pa-kpi-num" id="kpiMakan"><?= (int)($liveSummary['counts_today']['makan'] ?? 0) ?></div>
                    <div class="pa-kpi-sub text-truncate" style="color:#b45309;" id="kpiMakanSlot">
                        <?= !empty($liveSummary['makan_aktif']['label']) ? Html::encode($liveSummary['makan_aktif']['label'] . ' Buka') : 'Di luar jam makan' ?>
                    </div>
                </div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="pa-kpi-card" data-switch-mode="jamaah" title="Klik untuk membuka mode Absensi Jamaah">
                <div class="pa-kpi-icon" style="background:#ede9fe; color:#6d28d9;">
                    <i class="fas fa-mosque"></i>
                </div>
                <div class="min-w-0">
                    <div class="pa-kpi-label text-truncate">Absensi Jamaah</div>
                    <div class="pa-kpi-num" id="kpiJamaah"><?= (int)($liveSummary['counts_today']['jamaah'] ?? 0) ?></div>
                    <div class="pa-kpi-sub text-truncate" style="color:#6d28d9;" id="kpiJamaahSlot">
                        <?= !empty($liveSummary['jamaah_aktif']['label']) ? Html::encode(str_replace('Jamaah Sholat ', 'Sholat ', $liveSummary['jamaah_aktif']['label']) . ' Buka') : 'Di luar jam sholat' ?>
                    </div>
                </div>
            </button>
        </div>
    </div>

    <!-- ================================================================
         WORKSPACE UTAMA (KIRI: TERMINAL 3 LANGKAH | KANAN: PANTAUAN LIVE)
         ================================================================ -->
    <div class="row g-3 align-items-start">
        <!-- KOLOM KIRI -->
        <div class="col-lg-8 d-flex flex-column gap-3">
            <div class="pa-card">
                <!-- LANGKAH 1: PILIH MODE -->
                <div class="pa-step-block">
                    <div class="pa-step-header">
                        <div class="pa-step-title">
                            <span class="pa-step-num">1</span>
                            <span>Pilih Jenis Absensi</span>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" id="toggleSound" checked>
                            <label class="form-check-label small fw-semibold text-secondary" for="toggleSound">
                                <i class="fas fa-volume-up me-1"></i>Suara Beep
                            </label>
                        </div>
                    </div>

                    <div class="pa-tablist" role="tablist" aria-label="Mode Portal Absensi" id="modeTablist">
                        <button type="button" class="pa-tab" role="tab" id="tab-auto" data-mode="auto" aria-selected="true">
                            <i class="fas fa-wand-magic-sparkles"></i> Otomatis (Semua)
                        </button>
                        <button type="button" class="pa-tab" role="tab" id="tab-sekolah" data-mode="sekolah" aria-selected="false">
                            <i class="fas fa-school"></i> Sekolah
                        </button>
                        <button type="button" class="pa-tab" role="tab" id="tab-madin" data-mode="madin" aria-selected="false">
                            <i class="fas fa-book-quran"></i> Ngaji Madin
                        </button>
                        <button type="button" class="pa-tab" role="tab" id="tab-makan" data-mode="makan" aria-selected="false">
                            <i class="fas fa-utensils"></i> Makan (3x)
                        </button>
                        <button type="button" class="pa-tab" role="tab" id="tab-jamaah" data-mode="jamaah" aria-selected="false">
                            <i class="fas fa-mosque"></i> Jamaah (5 Waktu)
                        </button>
                        <button type="button" class="pa-tab" role="tab" id="tab-gerbang-masuk" data-mode="gerbang_masuk" aria-selected="false">
                            <i class="fas fa-door-open"></i> Gerbang Masuk
                        </button>
                        <button type="button" class="pa-tab" role="tab" id="tab-gerbang-pulang" data-mode="gerbang_pulang" aria-selected="false">
                            <i class="fas fa-door-closed"></i> Gerbang Pulang
                        </button>
                    </div>

                    <div class="pa-mode-banner" id="modeBanner">
                        <i class="fas fa-circle-info mt-1 flex-shrink-0"></i>
                        <div id="modeBannerText"></div>
                    </div>
                </div>

                <!-- LANGKAH 2: LOKASI POS / STATUS KONTEKSTUAL -->
                <div class="pa-step-block" id="stepStationBlock">
                    <div class="pa-step-header">
                        <div class="pa-step-title">
                            <span class="pa-step-num">2</span>
                            <span id="step2Title">Pengaturan Lokasi Pos Scanner</span>
                        </div>
                        <span class="badge rounded-pill text-bg-light border text-secondary" id="step2Badge">Opsional</span>
                    </div>

                    <!-- Pesan status siap (untuk mode Sekolah / Madin) -->
                    <div id="kbmStatusHint" class="d-none"></div>

                    <!-- Pemilih Pos Dapur (tampil di mode Makan & Otomatis) -->
                    <div id="dapurPickerWrap" class="mb-3">
                        <div class="small fw-bold text-dark mb-2">
                            <i class="fas fa-utensils text-warning me-1"></i> Pos Dapur Makan
                            <span class="text-muted fw-normal" id="dapurHintNote">(Jika dipilih, santri dari dapur lain akan ditolak)</span>
                        </div>
                        <div id="dapurAlertEmpty" class="pa-station-alert d-none">
                            <i class="fas fa-triangle-exclamation me-1"></i>
                            <b>Wajib pilih Pos Dapur:</b> Klik salah satu dapur di bawah tempat scanner ini berada sebelum memindai kartu santri.
                        </div>
                        <div class="pa-station-grid" id="dapurPills">
                            <button type="button" class="pa-pos-pill" data-dapur-val="" aria-pressed="true" id="btnDapurAll">
                                <i class="fas fa-globe"></i> Mode Pusat (Ikuti Data Santri)
                            </button>
                            <?php foreach ($dapurs as $d): ?>
                                <button type="button" class="pa-pos-pill" data-dapur-val="<?= (int)$d->id ?>" aria-pressed="false">
                                    <i class="fas fa-utensils"></i> <?= Html::encode($d->nama_dapur) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Pemilih Pos Komplek (tampil di mode Jamaah & Otomatis) -->
                    <div id="komplekPickerWrap">
                        <div class="small fw-bold text-dark mb-2">
                            <i class="fas fa-mosque me-1" style="color:#6d28d9;"></i> Pos Komplek Jamaah
                            <span class="text-muted fw-normal" id="komplekHintNote">(Jika dipilih, santri dari komplek lain akan ditolak)</span>
                        </div>
                        <div id="komplekAlertEmpty" class="pa-station-alert d-none">
                            <i class="fas fa-triangle-exclamation me-1"></i>
                            <b>Wajib pilih Pos Komplek:</b> Klik salah satu komplek di bawah tempat scanner ini berada sebelum memindai kartu santri.
                        </div>
                        <div class="pa-station-grid" id="komplekPills">
                            <button type="button" class="pa-pos-pill" data-komplek-val="" aria-pressed="true" id="btnKomplekAll">
                                <i class="fas fa-globe"></i> Mode Pusat (Ikuti Data Santri)
                            </button>
                            <?php foreach ($kompleks as $kVal => $kLabel): ?>
                                <button type="button" class="pa-pos-pill" data-komplek-val="<?= Html::encode($kVal) ?>" aria-pressed="false">
                                    <i class="fas fa-building"></i> Komplek <?= Html::encode($kLabel) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- LANGKAH 3: SCAN KARTU & HASIL -->
                <div class="pa-step-block">
                    <div class="pa-step-header">
                        <div class="pa-step-title">
                            <span class="pa-step-num">3</span>
                            <span>Pindai Kartu Santri / Ketik NIS</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-pill text-bg-success" id="scannerReadyPill">
                                <i class="fas fa-check-circle me-1"></i>Siap Scan
                            </span>
                            <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnToggleCamera">
                                <i class="fas fa-camera me-1"></i>Kamera QR
                            </button>
                        </div>
                    </div>

                    <form id="portalScanForm" autocomplete="off">
                        <div class="pa-scan-box">
                            <label for="barcodeInput" class="visually-hidden">Scan Barcode atau NIS Santri</label>
                            <input type="text"
                                   id="barcodeInput"
                                   name="barcode"
                                   class="form-control pa-scan-input"
                                   placeholder="Tempelkan kartu RFID/Barcode atau ketik NIS lalu tekan Enter..."
                                   autofocus
                                   autocomplete="off">
                            <button type="submit" class="btn pa-scan-btn" id="btnSubmitScan">
                                <i class="fas fa-qrcode"></i>
                                <span>Catat Absen</span>
                            </button>
                        </div>
                    </form>

                    <!-- STATUS ANTREAN CEPAT & OFFLINE QUEUE -->
                    <div id="portalRapidQueueToast" class="badge text-bg-info mt-2 px-3 py-1 d-none"></div>
                    <div id="portalOfflineAuthAlert" class="alert alert-danger py-2 px-3 mt-2 mb-0 small fw-semibold d-none" role="alert"></div>
                    <div id="portalOfflineSummaryAlert" class="alert alert-warning py-2 px-3 mt-2 mb-0 small fw-semibold d-none" role="status"></div>
                    <div id="portalOfflineQueueWrap" class="d-none align-items-center justify-content-between gap-2 flex-wrap mt-2 px-3 py-2 rounded-3 border border-warning bg-warning-subtle">
                        <span class="small fw-bold text-dark" id="portalOfflineQueueBadge">
                            <i class="fas fa-wifi me-1 text-warning"></i> 0 scan tertunda di antrean offline
                        </span>
                        <button type="button" class="btn btn-sm btn-success fw-bold rounded-pill px-3" id="btnSyncOfflinePortal">
                            <i class="fas fa-sync-alt me-1"></i> Sinkronkan
                        </button>
                    </div>

                    <!-- KAMERA QR OPSIONAL -->
                    <div id="qrReaderWrap">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 text-white">
                            <span class="small fw-bold"><i class="fas fa-video me-1 text-success"></i> Pemindai Kamera QR Aktif</span>
                            <button type="button" class="btn btn-danger btn-sm py-0 px-2" id="btnStopCamera">Tutup Kamera</button>
                        </div>
                        <div id="qrReader" style="width:100%;"></div>
                    </div>

                    <!-- PANEL HASIL SCAN REAL-TIME -->
                    <div class="pa-result-stage" id="scanResultBox" aria-live="polite" aria-atomic="true">
                        <div class="d-flex align-items-start gap-3">
                            <div class="pa-result-avatar" id="resAvatar">
                                <i class="fas fa-id-card text-success"></i>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge text-bg-secondary" id="resBadge">MENUNGGU SCAN</span>
                                    <span class="small text-muted fw-semibold" id="resTime"></span>
                                </div>
                                <h2 class="h5 fw-bold text-dark mb-1" id="resTitle">Tempelkan Kartu Santri untuk Mencatat Kehadiran</h2>
                                <p class="mb-0 text-secondary" id="resMessage" style="font-size:0.9rem;">
                                    Hasil verifikasi jadwal kelas, jatah Dapur, atau Komplek Jamaah akan langsung tampil di sini.
                                </p>
                                <div class="d-flex flex-wrap gap-1 mt-2 d-none" id="resSantriMeta">
                                    <span class="pa-meta-chip" id="metaNis"></span>
                                    <span class="pa-meta-chip" id="metaKode"></span>
                                    <span class="pa-meta-chip" id="metaKelas"></span>
                                    <span class="pa-meta-chip" id="metaMadin"></span>
                                    <span class="pa-meta-chip" id="metaKomplek"></span>
                                    <span class="pa-meta-chip" id="metaDapur"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PANDUAN RINGKAS UNTUK PETUGAS BARU -->
                    <details class="pa-guide-details">
                        <summary>
                            <span><i class="fas fa-circle-question me-1"></i> Cara Kerja Portal Absensi Terpadu (Klik untuk melihat panduan)</span>
                            <i class="fas fa-chevron-down small"></i>
                        </summary>
                        <div class="pa-guide-grid">
                            <div class="pa-guide-item">
                                <div class="fw-bold text-primary mb-1"><i class="fas fa-school me-1"></i>Sekolah &amp; Madin</div>
                                Guru klik <b>Mulai Otomatis</b> di Portal Guru &rarr; kelas muncul di panel kanan &rarr; santri cukup scan di sini.
                            </div>
                            <div class="pa-guide-item">
                                <div class="fw-bold text-warning mb-1"><i class="fas fa-utensils me-1"></i>Makan (Otomatis)</div>
                                Sesi buka otomatis saat jam makan. Pilih <b>Pos Dapur</b> agar santri dapur lain &amp; porsi ganda otomatis ditolak.
                            </div>
                            <div class="pa-guide-item">
                                <div class="fw-bold mb-1" style="color:#6d28d9;"><i class="fas fa-mosque me-1"></i>Jamaah (Otomatis)</div>
                                Sesi 5 waktu buka otomatis. Pilih <b>Pos Komplek</b> agar santri komplek lain otomatis ditolak (haid = Izin otomatis).
                            </div>
                        </div>
                    </details>
                </div>
            </div>

            <!-- RIWAYAT 15 SCAN TERBARU HARI INI (RESPONSIVE TABLE) -->
            <div class="pa-card">
                <div class="pa-card-head">
                    <div class="fw-bold text-dark" id="recentLogsHeading">
                        <i class="fas fa-clock-rotate-left text-success me-2"></i>15 Scan Presensi Terbaru Hari Ini
                    </div>
                    <button type="button" class="btn btn-outline-success btn-sm fw-semibold" id="btnRefreshLive">
                        <i class="fas fa-rotate me-1"></i>Segarkan
                    </button>
                </div>
                <div tabindex="0" role="region" aria-labelledby="recentLogsHeading" class="pa-table-wrapper">
                    <table class="pa-table">
                        <caption class="visually-hidden">Daftar 15 scan presensi terbaru hari ini</caption>
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Santri</th>
                                <th scope="col">Komplek</th>
                                <th scope="col">Kegiatan / Sesi</th>
                                <th scope="col" class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody id="recentLogsBody">
                            <?php if (empty($liveSummary['recent_logs'])): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada data scan presensi hari ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($liveSummary['recent_logs'] as $log):
                                    $isHadir = ($log['status'] === 'Hadir' || $log['status'] === 'H');
                                ?>
                                    <tr>
                                        <th scope="row"><?= Html::encode($log['waktu']) ?></th>
                                        <td>
                                            <div class="fw-bold text-dark"><?= Html::encode($log['nama_santri']) ?></div>
                                            <div class="small text-muted"><?= Html::encode($log['nis']) ?></div>
                                        </td>
                                        <td><span class="badge text-bg-light border"><?= Html::encode($log['komplek']) ?></span></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= Html::encode($log['kegiatan']) ?></div>
                                            <div class="small text-muted"><?= Html::encode($log['kategori']) ?></div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge rounded-pill <?= $isHadir ? 'text-bg-success' : 'text-bg-warning' ?>">
                                                <?= Html::encode($log['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: PANTAUAN REAL-TIME -->
        <div class="col-lg-4 d-flex flex-column gap-3">
            <!-- KELAS SEKOLAH AKTIF -->
            <div class="pa-card">
                <div class="pa-card-head">
                    <div class="fw-bold text-dark small">
                        <i class="fas fa-school text-primary me-2"></i>Kelas Sekolah Aktif Sekarang
                    </div>
                    <span class="badge rounded-pill text-bg-primary" id="badgeCountSekolah"><?= count($liveSummary['sekolah_aktif'] ?? []) ?></span>
                </div>
                <div id="listSekolahAktif">
                    <?php if (empty($liveSummary['sekolah_aktif'])): ?>
                        <div class="p-3 text-center text-muted small">
                            Belum ada kelas sekolah yang dinyalakan guru saat ini.
                        </div>
                    <?php else: ?>
                        <?php foreach ($liveSummary['sekolah_aktif'] as $item): ?>
                            <div class="pa-monitor-item">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark text-truncate"><?= Html::encode($item['mapel']) ?></div>
                                    <div class="small text-muted text-truncate"><?= Html::encode($item['kelas']) ?> &bull; <?= Html::encode($item['guru']) ?></div>
                                    <div class="small text-primary fw-semibold"><i class="far fa-clock me-1"></i><?= Html::encode($item['jam']) ?> WIB</div>
                                </div>
                                <span class="badge rounded-pill text-bg-success flex-shrink-0"><?= (int)$item['hadir'] ?> Hadir</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- NGAJI MADIN AKTIF -->
            <div class="pa-card">
                <div class="pa-card-head">
                    <div class="fw-bold text-dark small">
                        <i class="fas fa-book-quran text-success me-2"></i>Ngaji Madin Aktif Sekarang
                    </div>
                    <span class="badge rounded-pill text-bg-success" id="badgeCountMadin"><?= count($liveSummary['madin_aktif'] ?? []) ?></span>
                </div>
                <div id="listMadinAktif">
                    <?php if (empty($liveSummary['madin_aktif'])): ?>
                        <div class="p-3 text-center text-muted small">
                            Belum ada kelas ngaji Madin yang dinyalakan ustadz saat ini.
                        </div>
                    <?php else: ?>
                        <?php foreach ($liveSummary['madin_aktif'] as $item): ?>
                            <div class="pa-monitor-item">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark text-truncate"><?= Html::encode($item['mapel']) ?></div>
                                    <div class="small text-muted text-truncate"><?= Html::encode($item['kelas']) ?> &bull; <?= Html::encode($item['guru']) ?></div>
                                    <div class="small text-success fw-semibold"><i class="far fa-clock me-1"></i><?= Html::encode($item['jam']) ?> WIB</div>
                                </div>
                                <span class="badge rounded-pill text-bg-success flex-shrink-0"><?= (int)$item['hadir'] ?> Hadir</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- JADWAL OTOMATIS MAKAN & JAMAAH -->
            <div class="pa-card">
                <div class="pa-card-head">
                    <div class="fw-bold text-dark small">
                        <i class="fas fa-clock text-warning me-2"></i>Jadwal Otomatis Makan &amp; Jamaah
                    </div>
                    <button type="button" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold" id="btnEditJadwalSide">
                        Ubah Jam
                    </button>
                </div>

                <div class="px-3 py-2 small fw-bold text-uppercase text-secondary bg-light border-bottom">
                    <i class="fas fa-utensils text-warning me-1"></i> Makan Harian (Validasi Dapur)
                </div>
                <div id="listJadwalMakan">
                    <?php foreach ($jadwalConfig['makan'] as $key => $slot):
                        $isOpen = !empty($liveSummary['makan_aktif']) && ($liveSummary['makan_aktif']['key'] ?? '') === $key;
                    ?>
                        <div class="pa-slot-row <?= $isOpen ? 'is-open' : '' ?>" data-slot-key="<?= Html::encode($key) ?>">
                            <div>
                                <div class="fw-bold text-dark"><?= Html::encode($slot['label']) ?></div>
                                <div class="small text-muted"><?= Html::encode($slot['mulai']) ?> - <?= Html::encode($slot['selesai']) ?> WIB</div>
                            </div>
                            <?php if (empty($slot['aktif'])): ?>
                                <span class="badge rounded-pill text-bg-secondary">NONAKTIF</span>
                            <?php elseif ($isOpen): ?>
                                <span class="badge rounded-pill text-bg-success">BUKA</span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-light border text-secondary">STANDBY</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="px-3 py-2 small fw-bold text-uppercase text-secondary bg-light border-top border-bottom">
                    <i class="fas fa-mosque me-1" style="color:#6d28d9;"></i> Sholat 5 Waktu (Validasi Komplek)
                </div>
                <div id="listJadwalJamaah">
                    <?php foreach ($jadwalConfig['jamaah'] as $key => $slot):
                        $isOpen = !empty($liveSummary['jamaah_aktif']) && ($liveSummary['jamaah_aktif']['key'] ?? '') === $key;
                    ?>
                        <div class="pa-slot-row <?= $isOpen ? 'is-open' : '' ?>" data-slot-key="<?= Html::encode($key) ?>">
                            <div>
                                <div class="fw-bold text-dark"><?= Html::encode(str_replace('Jamaah Sholat ', 'Sholat ', $slot['label'])) ?></div>
                                <div class="small text-muted"><?= Html::encode($slot['mulai']) ?> - <?= Html::encode($slot['selesai']) ?> WIB</div>
                            </div>
                            <?php if (empty($slot['aktif'])): ?>
                                <span class="badge rounded-pill text-bg-secondary">NONAKTIF</span>
                            <?php elseif ($isOpen): ?>
                                <span class="badge rounded-pill text-bg-success">BUKA</span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-light border text-secondary">STANDBY</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================
     NATIVE MODAL DIALOG: PENGATURAN JADWAL MAKAN & JAMAAH
     (No role="dialog" / aria-modal — provided natively by <dialog>)
     ======================================================================== -->
<dialog id="dialogJadwalRutin" class="pa-dialog" closedby="any" aria-labelledby="dialogJadwalTitle">
    <div class="pa-dialog-head">
        <h2 class="h5 fw-bold text-white mb-0" id="dialogJadwalTitle">
            <i class="fas fa-sliders me-2 text-warning"></i>Atur Jadwal Otomatis Makan &amp; Sholat Jamaah
        </h2>
        <button type="button" class="btn-close btn-close-white" id="btnCloseDialogX" aria-label="Tutup dialog"></button>
    </div>

    <form method="post" action="<?= Html::encode($jadwalUrl) ?>" id="formJadwalRutin" class="d-flex flex-column" style="min-height:0; flex:1;">
        <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">

        <div class="pa-dialog-body">
            <div class="alert alert-info py-2 px-3 small mb-3">
                <i class="fas fa-circle-info me-1"></i>
                Perubahan jam di bawah akan otomatis menyinkronkan status buka/tutup pada tabel <b>Sesi Absensi</b> Makan (per Dapur) dan Sholat Jamaah (per Komplek).
            </div>

            <h3 class="h6 fw-bold mb-2" style="color:#b45309;">
                <i class="fas fa-utensils me-1"></i> Jadwal Makan (Pagi, Siang, Sore)
            </h3>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Sesi Makan</th>
                            <th style="width:140px;">Jam Mulai</th>
                            <th style="width:140px;">Jam Selesai</th>
                            <th class="text-center" style="width:85px;">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jadwalConfig['makan'] as $key => $slot): ?>
                            <tr>
                                <td class="fw-semibold"><?= Html::encode($slot['label']) ?></td>
                                <td>
                                    <input type="time" class="form-control form-control-sm"
                                           name="jadwal[makan][<?= Html::encode($key) ?>][mulai]"
                                           value="<?= Html::encode($slot['mulai']) ?>" required>
                                </td>
                                <td>
                                    <input type="time" class="form-control form-control-sm"
                                           name="jadwal[makan][<?= Html::encode($key) ?>][selesai]"
                                           value="<?= Html::encode($slot['selesai']) ?>" required>
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input"
                                           name="jadwal[makan][<?= Html::encode($key) ?>][aktif]"
                                           value="1" <?= !empty($slot['aktif']) ? 'checked' : '' ?>>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h3 class="h6 fw-bold mb-2" style="color:#6d28d9;">
                <i class="fas fa-mosque me-1"></i> Jadwal 5 Sholat Wajib Berjamaah
            </h3>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu Sholat</th>
                            <th style="width:140px;">Jam Mulai</th>
                            <th style="width:140px;">Jam Selesai</th>
                            <th class="text-center" style="width:85px;">Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jadwalConfig['jamaah'] as $key => $slot): ?>
                            <tr>
                                <td class="fw-semibold"><?= Html::encode($slot['label']) ?></td>
                                <td>
                                    <input type="time" class="form-control form-control-sm"
                                           name="jadwal[jamaah][<?= Html::encode($key) ?>][mulai]"
                                           value="<?= Html::encode($slot['mulai']) ?>" required>
                                </td>
                                <td>
                                    <input type="time" class="form-control form-control-sm"
                                           name="jadwal[jamaah][<?= Html::encode($key) ?>][selesai]"
                                           value="<?= Html::encode($slot['selesai']) ?>" required>
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input"
                                           name="jadwal[jamaah][<?= Html::encode($key) ?>][aktif]"
                                           value="1" <?= !empty($slot['aktif']) ? 'checked' : '' ?>>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pa-dialog-foot">
            <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold px-3" id="btnCancelDialog">Batal</button>
            <button type="submit" class="btn btn-success btn-sm fw-bold px-4">
                <i class="fas fa-save me-1"></i> Simpan &amp; Sinkronkan
            </button>
        </div>
    </form>
</dialog>

<script>
(function() {
    const SCAN_URL   = <?= Json::encode($scanUrl) ?>;
    const LIVE_URL   = <?= Json::encode($liveUrl) ?>;
    const CSRF_PARAM = <?= Json::encode($csrfParam) ?>;
    const CSRF_TOKEN = <?= Json::encode($csrfToken) ?>;
    const HTML5_QR_LOCAL_URL = <?= Json::encode($html5QrLocalUrl) ?>;
    const jadwalConfig = <?= $jadwalConfigJson ?>;

    let latestSummary = <?= Json::htmlEncode($liveSummary) ?>;

    const MODE_META = {
        auto: {
            tone: '',
            text: '<b>Mode Otomatis (Rekomendasi Pos Utama):</b> Cukup scan kartu santri — sistem langsung mencocokkan kegiatan yang sedang aktif sekarang (Kelas Sekolah &rarr; Ngaji Madin &rarr; Makan &rarr; Jamaah).'
        },
        sekolah: {
            tone: 'is-info',
            text: '<b>Mode Absensi Sekolah Formal:</b> Santri otomatis masuk ke mata pelajaran yang sedang aktif di kelasnya setelah guru menekan <b>Mulai Otomatis / Mulai Manual</b> di Portal Guru.'
        },
        madin: {
            tone: '',
            text: '<b>Mode Absensi Ngaji Madin:</b> Santri otomatis masuk ke kelas Ngaji Madin yang sedang aktif setelah ustadz menekan <b>Mulai Otomatis / Mulai Manual</b> di Portal Guru.'
        },
        makan: {
            tone: 'is-warn',
            text: '<b>Mode Absensi Makan (Full Otomatis 3x Sehari):</b> Pilih <b>Pos Dapur</b> di Langkah 2. Santri dari dapur lain, status Laju, atau yang sudah mengambil porsi akan otomatis ditolak.'
        },
        jamaah: {
            tone: 'is-purple',
            text: '<b>Mode Absensi Jamaah (Full Otomatis 5 Waktu):</b> Pilih <b>Pos Komplek</b> di Langkah 2. Santri dari komplek lain akan otomatis ditolak, sedangkan santriwati udzur haid otomatis tercatat Izin.'
        },
        gerbang_masuk: {
            tone: 'is-info',
            text: '<b>Mode Absensi Gerbang Masuk Sekolah:</b> Pindai kartu siswa/santri saat memasuki gerbang sekolah untuk mencatat kehadiran masuk harian (tepat waktu / terlambat).'
        },
        gerbang_pulang: {
            tone: 'is-warn',
            text: '<b>Mode Absensi Gerbang Pulang Sekolah:</b> Pindai kartu siswa/santri saat keluar gerbang sekolah untuk mencatat waktu kepulangan harian.'
        }
    };

    let currentMode    = localStorage.getItem('portal_abs_mode') || 'auto';
    let selectedDapur  = localStorage.getItem('portal_abs_dapur') || '';
    let selectedKomplek = localStorage.getItem('portal_abs_komplek') || '';
    if (!MODE_META[currentMode]) currentMode = 'auto';

    const elClock         = document.getElementById('portalClock');
    const elDate          = document.getElementById('portalDate');
    const elBarcode       = document.getElementById('barcodeInput');
    const elForm          = document.getElementById('portalScanForm');
    const elBtnSubmit     = document.getElementById('btnSubmitScan');
    const elToggleSound   = document.getElementById('toggleSound');
    const elModeBanner    = document.getElementById('modeBanner');
    const elModeBannerTxt = document.getElementById('modeBannerText');
    const elStep2Title    = document.getElementById('step2Title');
    const elStep2Badge    = document.getElementById('step2Badge');
    const elKbmHint       = document.getElementById('kbmStatusHint');
    const elDapurWrap     = document.getElementById('dapurPickerWrap');
    const elKomplekWrap   = document.getElementById('komplekPickerWrap');
    const elDapurAlert    = document.getElementById('dapurAlertEmpty');
    const elKomplekAlert  = document.getElementById('komplekAlertEmpty');
    const elBtnDapurAll   = document.getElementById('btnDapurAll');
    const elBtnKomplekAll = document.getElementById('btnKomplekAll');
    const elReadyPill     = document.getElementById('scannerReadyPill');

    const tabs = Array.from(document.querySelectorAll('#modeTablist [role="tab"]'));

    function escapeHtml(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Jam WIB Real-time
    function updateClock() {
        try {
            const now = new Date();
            elClock.textContent = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
            }).format(now).replace(/\./g, ':');
            elDate.textContent = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                weekday: 'long', day: '2-digit', month: 'short', year: 'numeric'
            }).format(now) + ' • WIB';
        } catch (e) {}
    }
    updateClock();
    setInterval(updateClock, 1000);

    // Web Audio API Beep Feedback
    let audioCtx = null;
    function playTone(type) {
        if (!elToggleSound || !elToggleSound.checked) return;
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            if (!audioCtx) audioCtx = new Ctx();
            if (audioCtx.state === 'suspended') audioCtx.resume();
            const now = audioCtx.currentTime;
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            if (type === 'success') {
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, now);
                osc.frequency.setValueAtTime(1174.66, now + 0.08);
                gain.gain.setValueAtTime(0.16, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.24);
                osc.start(now); osc.stop(now + 0.25);
            } else if (type === 'queued') {
                osc.type = 'sine';
                osc.frequency.setValueAtTime(640, now);
                gain.gain.setValueAtTime(0.1, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.11);
                osc.start(now); osc.stop(now + 0.12);
            } else if (type === 'warning') {
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(520, now);
                osc.frequency.setValueAtTime(420, now + 0.11);
                gain.gain.setValueAtTime(0.16, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.27);
                osc.start(now); osc.stop(now + 0.28);
            } else {
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(220, now);
                osc.frequency.setValueAtTime(160, now + 0.13);
                gain.gain.setValueAtTime(0.16, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.34);
                osc.start(now); osc.stop(now + 0.35);
            }
        } catch (e) {}
    }

    // Sinkron tampilan Langkah 2 berdasarkan mode & pos terpilih
    function syncStep2UI() {
        // Update tombol pil Dapur
        document.querySelectorAll('#dapurPills .pa-pos-pill').forEach(function(btn) {
            const v = btn.getAttribute('data-dapur-val');
            btn.setAttribute('aria-pressed', v === selectedDapur ? 'true' : 'false');
        });
        // Update tombol pil Komplek
        document.querySelectorAll('#komplekPills .pa-pos-pill').forEach(function(btn) {
            const v = btn.getAttribute('data-komplek-val');
            btn.setAttribute('aria-pressed', v === selectedKomplek ? 'true' : 'false');
        });

        // Reset visibility
        elKbmHint.classList.add('d-none');
        elDapurWrap.classList.add('d-none');
        elKomplekWrap.classList.add('d-none');
        elDapurAlert.classList.add('d-none');
        elKomplekAlert.classList.add('d-none');
        elBtnDapurAll.classList.remove('d-none');
        elBtnKomplekAll.classList.remove('d-none');

        let isReady = true;

        if (currentMode === 'sekolah' || currentMode === 'madin') {
            const isMadin = (currentMode === 'madin');
            const list = isMadin ? (latestSummary.madin_aktif || []) : (latestSummary.sekolah_aktif || []);
            elStep2Title.textContent = isMadin ? 'Status Kelas Ngaji Madin Aktif' : 'Status Kelas Sekolah Aktif';
            elStep2Badge.className = 'badge rounded-pill ' + (list.length ? 'text-bg-success' : 'text-bg-warning');
            elStep2Badge.textContent = list.length ? (list.length + ' Kelas Aktif') : 'Menunggu Guru';
            elKbmHint.classList.remove('d-none');

            if (list.length) {
                elKbmHint.className = 'pa-station-ready';
                elKbmHint.innerHTML = '<i class="fas fa-circle-check me-1"></i> <b>' + list.length + ' kelas ' + (isMadin ? 'Ngaji Madin' : 'Sekolah') + ' sedang aktif.</b> Tidak perlu pilih pos — langsung scan kartu santri di Langkah 3.';
            } else {
                elKbmHint.className = 'pa-station-alert mb-0';
                elKbmHint.innerHTML = '<i class="fas fa-hourglass-half me-1"></i> <b>Belum ada guru/ustadz yang menekan "Mulai Kelas" saat ini.</b> Jika santri di-scan sekarang, sistem akan memberi tahu bahwa belum ada kelas aktif.';
            }
        } else if (currentMode === 'makan') {
            elStep2Title.textContent = 'Pilih Pos Dapur Tempat Scanner Ini Berada';
            elDapurWrap.classList.remove('d-none');
            elBtnDapurAll.classList.add('d-none');
            if (!selectedDapur) {
                elStep2Badge.className = 'badge rounded-pill text-bg-warning';
                elStep2Badge.textContent = 'Wajib Pilih Dapur';
                elDapurAlert.classList.remove('d-none');
                isReady = false;
            } else {
                elStep2Badge.className = 'badge rounded-pill text-bg-success';
                elStep2Badge.textContent = 'Pos Dapur Terkunci';
            }
        } else if (currentMode === 'jamaah') {
            elStep2Title.textContent = 'Pilih Pos Komplek Tempat Scanner Ini Berada';
            elKomplekWrap.classList.remove('d-none');
            elBtnKomplekAll.classList.add('d-none');
            if (!selectedKomplek) {
                elStep2Badge.className = 'badge rounded-pill text-bg-warning';
                elStep2Badge.textContent = 'Wajib Pilih Komplek';
                elKomplekAlert.classList.remove('d-none');
                isReady = false;
            } else {
                elStep2Badge.className = 'badge rounded-pill text-bg-success';
                elStep2Badge.textContent = 'Pos Komplek Terkunci';
            }
        } else if (currentMode === 'gerbang_masuk' || currentMode === 'gerbang_pulang') {
            const isMasuk = (currentMode === 'gerbang_masuk');
            elStep2Title.textContent = isMasuk ? 'Status Pos Gerbang Masuk Sekolah' : 'Status Pos Gerbang Pulang Sekolah';
            elStep2Badge.className = 'badge rounded-pill text-bg-success';
            elStep2Badge.textContent = isMasuk ? 'Gerbang Masuk Aktif' : 'Gerbang Pulang Aktif';
            elKbmHint.classList.remove('d-none');
            elKbmHint.className = 'pa-station-ready';
            elKbmHint.innerHTML = isMasuk
                ? '<i class="fas fa-door-open me-1"></i> <b>Pos Gerbang Masuk siap.</b> Langsung pindai kartu siswa/santri saat datang ke sekolah.'
                : '<i class="fas fa-door-closed me-1"></i> <b>Pos Gerbang Pulang siap.</b> Langsung pindai kartu siswa/santri saat pulang dari sekolah.';
        } else {
            // Mode Otomatis
            elStep2Title.textContent = 'Kunci Lokasi Pos (Opsional untuk Mode Otomatis)';
            elStep2Badge.className = 'badge rounded-pill text-bg-light border text-secondary';
            elStep2Badge.textContent = (selectedDapur || selectedKomplek) ? 'Pos Terkunci' : 'Mode Pusat';
            elDapurWrap.classList.remove('d-none');
            elKomplekWrap.classList.remove('d-none');
        }

        if (isReady) {
            elReadyPill.className = 'badge rounded-pill text-bg-success';
            elReadyPill.innerHTML = '<i class="fas fa-check-circle me-1"></i>Siap Scan';
        } else {
            elReadyPill.className = 'badge rounded-pill text-bg-warning';
            elReadyPill.innerHTML = '<i class="fas fa-triangle-exclamation me-1"></i>Pilih Pos Dulu';
        }
    }

    function setMode(mode, shouldScrollTab) {
        if (!MODE_META[mode]) mode = 'auto';
        currentMode = mode;
        localStorage.setItem('portal_abs_mode', mode);

        tabs.forEach(function(t) {
            const isSel = t.getAttribute('data-mode') === mode;
            t.setAttribute('aria-selected', isSel ? 'true' : 'false');
            t.tabIndex = isSel ? 0 : -1;
            if (isSel && shouldScrollTab) {
                t.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        });

        document.querySelectorAll('.pa-kpi-card[data-switch-mode]').forEach(function(card) {
            card.classList.toggle('is-selected', card.getAttribute('data-switch-mode') === mode);
        });

        const meta = MODE_META[mode];
        elModeBanner.className = 'pa-mode-banner ' + (meta.tone || '');
        elModeBannerTxt.innerHTML = meta.text;

        syncStep2UI();
        elBarcode.focus();
    }

    // Tab clicks & keyboard arrows (Left/Right/Home/End)
    tabs.forEach(function(tab, idx) {
        tab.addEventListener('click', function() {
            setMode(tab.getAttribute('data-mode'), true);
        });
        tab.addEventListener('keydown', function(e) {
            let nextIdx = null;
            if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
            else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
            else if (e.key === 'Home') nextIdx = 0;
            else if (e.key === 'End') nextIdx = tabs.length - 1;
            if (nextIdx !== null) {
                e.preventDefault();
                tabs[nextIdx].focus();
                setMode(tabs[nextIdx].getAttribute('data-mode'), true);
            }
        });
    });

    document.querySelectorAll('.pa-kpi-card[data-switch-mode]').forEach(function(card) {
        card.addEventListener('click', function() {
            setMode(card.getAttribute('data-switch-mode'), true);
        });
    });

    // Pil Pos Dapur & Pos Komplek
    document.querySelectorAll('#dapurPills .pa-pos-pill').forEach(function(btn) {
        btn.addEventListener('click', function() {
            selectedDapur = btn.getAttribute('data-dapur-val') || '';
            localStorage.setItem('portal_abs_dapur', selectedDapur);
            syncStep2UI();
            elBarcode.focus();
        });
    });
    document.querySelectorAll('#komplekPills .pa-pos-pill').forEach(function(btn) {
        btn.addEventListener('click', function() {
            selectedKomplek = btn.getAttribute('data-komplek-val') || '';
            localStorage.setItem('portal_abs_komplek', selectedKomplek);
            syncStep2UI();
            elBarcode.focus();
        });
    });

    // Validate persisted station values still exist
    if (selectedDapur && !document.querySelector('#dapurPills [data-dapur-val="' + selectedDapur + '"]')) {
        selectedDapur = '';
    }
    if (selectedKomplek && !document.querySelector('#komplekPills [data-komplek-val="' + selectedKomplek + '"]')) {
        selectedKomplek = '';
    }
    setMode(currentMode, false);

    // Render hasil scan
    function renderScanResult(data) {
        const box    = document.getElementById('scanResultBox');
        const avatar = document.getElementById('resAvatar');
        const badge  = document.getElementById('resBadge');
        const timeEl = document.getElementById('resTime');
        const title  = document.getElementById('resTitle');
        const msg    = document.getElementById('resMessage');
        const meta   = document.getElementById('resSantriMeta');

        const st = data.status_type || (data.success ? 'success' : 'error');
        box.className = 'pa-result-stage state-' + st;

        let badgeClass = 'text-bg-secondary';
        let badgeLabel = 'INFO';
        if (st === 'success') {
            badgeClass = 'text-bg-success';
            badgeLabel = (data.sesi && data.sesi.kategori) ? ('HADIR • ' + data.sesi.kategori.toUpperCase()) : 'BERHASIL';
        } else if (st === 'no_schedule') {
            badgeClass = 'text-bg-warning';
            badgeLabel = 'TIDAK ADA JADWAL AKTIF';
        } else if (st === 'duplicate') {
            badgeClass = 'text-bg-warning';
            badgeLabel = 'SUDAH TERCATAT';
        } else if (st === 'warning') {
            badgeClass = 'text-bg-warning';
            badgeLabel = 'PERHATIAN';
        } else {
            badgeClass = 'text-bg-danger';
            badgeLabel = 'DITOLAK';
        }

        badge.className = 'badge rounded-pill ' + badgeClass;
        badge.textContent = badgeLabel;
        timeEl.textContent = (data.sesi && data.sesi.waktu) ? data.sesi.waktu : (elClock.textContent + ' WIB');
        title.textContent = data.title || (data.success ? 'Absensi Berhasil' : 'Absensi Ditolak');
        msg.textContent = data.message || '';

        if (data.santri) {
            const s = data.santri;
            if (s.foto) {
                avatar.innerHTML = '<img src="' + escapeHtml(s.foto) + '" alt="Foto Santri" style="width:100%;height:100%;object-fit:cover;">';
            } else {
                const initials = (s.nama || 'S').split(/\s+/).slice(0, 2).map(function(w) { return w.charAt(0).toUpperCase(); }).join('');
                avatar.textContent = initials || 'S';
            }
            document.getElementById('metaNis').innerHTML     = '<i class="fas fa-hashtag text-muted"></i> ' + escapeHtml(s.nis || '-');
            document.getElementById('metaKode').innerHTML    = '<i class="fas fa-tag text-muted"></i> Kode: ' + escapeHtml(s.kode_santri || '-');
            document.getElementById('metaKelas').innerHTML   = '<i class="fas fa-school text-primary"></i> ' + escapeHtml(s.kelas_formal || '-');
            document.getElementById('metaMadin').innerHTML   = '<i class="fas fa-book-quran text-success"></i> ' + escapeHtml(s.kelas_madin || '-');
            document.getElementById('metaKomplek').innerHTML = '<i class="fas fa-mosque" style="color:#6d28d9;"></i> ' + escapeHtml(s.komplek || '-');
            document.getElementById('metaDapur').innerHTML   = '<i class="fas fa-utensils text-warning"></i> ' + escapeHtml(s.dapur || '-');
            meta.classList.remove('d-none');
        } else {
            avatar.innerHTML = '<i class="fas fa-user-xmark text-danger"></i>';
            meta.classList.add('d-none');
        }

        playTone(data.status_suara || (data.success ? 'success' : 'error'));
    }

    // Update panel pantauan live
    function applySummary(summary) {
        if (!summary) return;
        latestSummary = summary;

        if (summary.counts_today) {
            document.getElementById('kpiSekolah').textContent = summary.counts_today.sekolah ?? 0;
            document.getElementById('kpiMadin').textContent   = summary.counts_today.madin ?? 0;
            document.getElementById('kpiMakan').textContent   = summary.counts_today.makan ?? 0;
            document.getElementById('kpiJamaah').textContent  = summary.counts_today.jamaah ?? 0;
        }

        const sekList = summary.sekolah_aktif || [];
        const madList = summary.madin_aktif || [];
        document.getElementById('kpiSekolahAktif').textContent = sekList.length + ' kelas sedang aktif';
        document.getElementById('kpiMadinAktif').textContent   = madList.length + ' kelas sedang aktif';
        document.getElementById('badgeCountSekolah').textContent = sekList.length;
        document.getElementById('badgeCountMadin').textContent   = madList.length;

        document.getElementById('kpiMakanSlot').textContent = summary.makan_aktif
            ? (summary.makan_aktif.label + ' Buka')
            : 'Di luar jam makan';
        document.getElementById('kpiJamaahSlot').textContent = summary.jamaah_aktif
            ? (String(summary.jamaah_aktif.label || '').replace('Jamaah Sholat ', 'Sholat ') + ' Buka')
            : 'Di luar jam sholat';

        function renderKbmList(elId, list, colorClass, emptyText) {
            const el = document.getElementById(elId);
            if (!list.length) {
                el.innerHTML = '<div class="p-3 text-center text-muted small">' + emptyText + '</div>';
                return;
            }
            el.innerHTML = list.map(function(item) {
                return '<div class="pa-monitor-item">' +
                    '<div class="min-w-0">' +
                        '<div class="fw-bold text-dark text-truncate">' + escapeHtml(item.mapel) + '</div>' +
                        '<div class="small text-muted text-truncate">' + escapeHtml(item.kelas) + ' &bull; ' + escapeHtml(item.guru) + '</div>' +
                        '<div class="small ' + colorClass + ' fw-semibold"><i class="far fa-clock me-1"></i>' + escapeHtml(item.jam) + ' WIB</div>' +
                    '</div>' +
                    '<span class="badge rounded-pill text-bg-success flex-shrink-0">' + parseInt(item.hadir || 0, 10) + ' Hadir</span>' +
                '</div>';
            }).join('');
        }
        renderKbmList('listSekolahAktif', sekList, 'text-primary', 'Belum ada kelas sekolah yang dinyalakan guru saat ini.');
        renderKbmList('listMadinAktif', madList, 'text-success', 'Belum ada kelas ngaji Madin yang dinyalakan ustadz saat ini.');

        const activeMakanKey  = summary.makan_aktif ? summary.makan_aktif.key : null;
        const activeJamaahKey = summary.jamaah_aktif ? summary.jamaah_aktif.key : null;

        function updateSlotRows(selector, groupObj, activeKey) {
            document.querySelectorAll(selector).forEach(function(row) {
                const key = row.getAttribute('data-slot-key');
                const slot = groupObj && groupObj[key];
                const badgeEl = row.querySelector('.badge');
                if (!badgeEl || !slot) return;
                const isOpen = !!slot.aktif && key === activeKey;
                row.classList.toggle('is-open', isOpen);
                if (!slot.aktif) {
                    badgeEl.className = 'badge rounded-pill text-bg-secondary';
                    badgeEl.textContent = 'NONAKTIF';
                } else if (isOpen) {
                    badgeEl.className = 'badge rounded-pill text-bg-success';
                    badgeEl.textContent = 'BUKA';
                } else {
                    badgeEl.className = 'badge rounded-pill text-bg-light border text-secondary';
                    badgeEl.textContent = 'STANDBY';
                }
            });
        }
        updateSlotRows('#listJadwalMakan .pa-slot-row', jadwalConfig.makan, activeMakanKey);
        updateSlotRows('#listJadwalJamaah .pa-slot-row', jadwalConfig.jamaah, activeJamaahKey);

        const tbody = document.getElementById('recentLogsBody');
        const logs = summary.recent_logs || [];
        if (!logs.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada data scan presensi hari ini.</td></tr>';
        } else {
            tbody.innerHTML = logs.map(function(log) {
                const isHadir = (log.status === 'Hadir' || log.status === 'H');
                return '<tr>' +
                    '<th scope="row">' + escapeHtml(log.waktu) + '</th>' +
                    '<td><div class="fw-bold text-dark">' + escapeHtml(log.nama_santri) + '</div><div class="small text-muted">' + escapeHtml(log.nis) + '</div></td>' +
                    '<td><span class="badge text-bg-light border">' + escapeHtml(log.komplek) + '</span></td>' +
                    '<td><div class="fw-semibold text-dark">' + escapeHtml(log.kegiatan) + '</div><div class="small text-muted">' + escapeHtml(log.kategori) + '</div></td>' +
                    '<td class="text-center"><span class="badge rounded-pill ' + (isHadir ? 'text-bg-success' : 'text-bg-warning') + '">' + escapeHtml(log.status) + '</span></td>' +
                '</tr>';
            }).join('');
        }

        syncStep2UI();
    }

    // Offline Scan Queue (localStorage: siakad_offline_scans) + Auto-Flush on online
    const OFFLINE_QUEUE_KEY = 'siakad_offline_scans';
    let isFlushingQueue = false;
    const elOfflineWrap    = document.getElementById('portalOfflineQueueWrap');
    const elOfflineBadge   = document.getElementById('portalOfflineQueueBadge');
    const elBtnSyncOffline = document.getElementById('btnSyncOfflinePortal');
    const elOfflineAuth    = document.getElementById('portalOfflineAuthAlert');
    const elOfflineSummary = document.getElementById('portalOfflineSummaryAlert');
    const elRapidToast     = document.getElementById('portalRapidQueueToast');

    function formatTimestampYmdHis(ts) {
        const d = new Date(ts || Date.now());
        const pad = function(n) { return String(n).padStart(2, '0'); };
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + ' ' +
            pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    }

    function showPortalRapidToast(msg) {
        if (!elRapidToast) return;
        if (!msg) {
            elRapidToast.classList.add('d-none');
            elRapidToast.textContent = '';
            return;
        }
        elRapidToast.textContent = msg;
        elRapidToast.classList.remove('d-none');
    }

    function showPortalAuthAlert(msg) {
        if (!elOfflineAuth) return;
        if (!msg) {
            elOfflineAuth.classList.add('d-none');
            elOfflineAuth.textContent = '';
            return;
        }
        elOfflineAuth.textContent = msg;
        elOfflineAuth.classList.remove('d-none');
    }

    function showPortalFlushSummary(msg, isWarning) {
        if (!elOfflineSummary) return;
        if (!msg) {
            elOfflineSummary.classList.add('d-none');
            elOfflineSummary.textContent = '';
            return;
        }
        elOfflineSummary.className = 'alert py-2 px-3 mt-2 mb-0 small fw-semibold ' + (isWarning ? 'alert-warning' : 'alert-success');
        elOfflineSummary.textContent = msg;
        elOfflineSummary.classList.remove('d-none');
        setTimeout(function() { elOfflineSummary.classList.add('d-none'); }, 7000);
    }

    function getOfflineQueue() {
        try {
            const raw = localStorage.getItem(OFFLINE_QUEUE_KEY);
            const arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (e) { return []; }
    }
    function updateOfflineQueueBadge() {
        if (!elOfflineWrap || !elOfflineBadge) return;
        const count = getOfflineQueue().filter(function(item) { return item.type === 'portal_absensi'; }).length;
        if (count > 0) {
            elOfflineWrap.classList.remove('d-none');
            elOfflineWrap.classList.add('d-flex');
            elOfflineBadge.innerHTML = '<i class="fas fa-wifi me-1 text-warning"></i> ' + count + ' scan tertunda di antrean offline';
        } else {
            elOfflineWrap.classList.add('d-none');
            elOfflineWrap.classList.remove('d-flex');
        }
    }
    function saveOfflineQueue(arr) {
        try { localStorage.setItem(OFFLINE_QUEUE_KEY, JSON.stringify(arr)); } catch (e) {}
        updateOfflineQueueBadge();
    }
    function enqueueOfflinePortalScan(code) {
        const q = getOfflineQueue();
        q.push({
            type: 'portal_absensi',
            url: SCAN_URL,
            barcode: code,
            mode: currentMode,
            dapur_id: selectedDapur,
            komplek: selectedKomplek,
            ts: Date.now()
        });
        saveOfflineQueue(q);
    }
    async function flushOfflineQueue() {
        if (isFlushingQueue || !navigator.onLine) return;
        const all = getOfflineQueue();
        if (!all.length) return;
        isFlushingQueue = true;
        showPortalAuthAlert('');
        if (elBtnSyncOffline) elBtnSyncOffline.disabled = true;

        const remaining = [];
        let flushedCount = 0;
        let rejectedCount = 0;
        let authExpired = false;

        for (let i = 0; i < all.length; i++) {
            const item = all[i];
            if (item.type !== 'portal_absensi') {
                remaining.push(item);
                continue;
            }
            try {
                const fd = new FormData();
                fd.append(CSRF_PARAM, CSRF_TOKEN);
                fd.append('barcode', item.barcode);
                fd.append('mode', item.mode || 'auto');
                fd.append('dapur_id', item.dapur_id || '');
                fd.append('komplek', item.komplek || '');
                if (item.ts) {
                    fd.append('scanned_at', formatTimestampYmdHis(item.ts));
                }
                const r = await fetch(item.url || SCAN_URL, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (r.status === 400 || r.status === 401 || r.status === 403) {
                    authExpired = true;
                    for (let j = i; j < all.length; j++) {
                        remaining.push(all[j]);
                    }
                    showPortalAuthAlert('Sesi login/CSRF kedaluwarsa. Muat ulang halaman dan login ulang untuk menyinkronkan antrean absensi offline.');
                    break;
                }
                if (!r.ok) {
                    remaining.push(item);
                    continue;
                }
                const data = await r.json();
                if (data && data.success === false) {
                    rejectedCount++;
                    console.warn('[Portal Offline Sync Ditolak]', item.barcode, data.message || 'Ditolak server');
                } else {
                    flushedCount++;
                }
            } catch (e) {
                remaining.push(item);
            }
        }
        saveOfflineQueue(remaining);
        isFlushingQueue = false;
        if (elBtnSyncOffline) elBtnSyncOffline.disabled = false;

        if (!authExpired && (flushedCount > 0 || rejectedCount > 0)) {
            if (rejectedCount > 0) {
                showPortalFlushSummary('Sinkronisasi offline selesai: ' + flushedCount + ' berhasil, ' + rejectedCount + ' ditolak server (cek riwayat/konsol).', true);
            } else {
                showPortalFlushSummary('Sinkronisasi offline selesai: ' + flushedCount + ' scan berhasil dikirim ke server.', false);
            }
        }
        if (flushedCount > 0) {
            refreshLiveStatus();
        }
    }
    if (elBtnSyncOffline) {
        elBtnSyncOffline.addEventListener('click', flushOfflineQueue);
    }
    window.addEventListener('online', flushOfflineQueue);
    updateOfflineQueueBadge();
    if (navigator.onLine) { flushOfflineQueue(); }

    // Submit Scan (with FIFO rapid multi-scan queue)
    let isSubmitting = false;
    const pendingScanQueue = [];
    let lastAcceptedCode = '';
    let lastAcceptedAt = 0;

    function submitBarcode(code, fromQueue) {
        const clean = String(code || '').trim();
        if (!clean) return;

        const now = Date.now();
        if (!fromQueue && clean === lastAcceptedCode && (now - lastAcceptedAt) < 1500) {
            return;
        }
        if (!fromQueue) {
            lastAcceptedCode = clean;
            lastAcceptedAt = now;
        }

        if (isSubmitting) {
            pendingScanQueue.push(clean);
            playTone('queued');
            showPortalRapidToast('Antrean cepat: ' + pendingScanQueue.length + ' kartu menunggu diproses...');
            return;
        }

        isSubmitting = true;
        if (pendingScanQueue.length === 0) {
            showPortalRapidToast('');
        } else {
            showPortalRapidToast('Memproses antrean cepat (' + pendingScanQueue.length + ' tersisa)...');
        }
        elBtnSubmit.disabled = true;
        elBtnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Memproses...</span>';

        const fd = new FormData();
        fd.append(CSRF_PARAM, CSRF_TOKEN);
        fd.append('barcode', clean);
        fd.append('mode', currentMode);
        fd.append('dapur_id', selectedDapur);
        fd.append('komplek', selectedKomplek);

        fetch(SCAN_URL, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) {
            if (!r.ok) {
                const err = new Error('HTTP ' + r.status);
                err.httpStatus = r.status;
                throw err;
            }
            return r.json();
        })
        .then(function(data) {
            renderScanResult(data);
            if (data.summary) applySummary(data.summary);
        })
        .catch(function(err) {
            if (!err || !err.httpStatus) {
                enqueueOfflinePortalScan(clean);
                renderScanResult({
                    success: false,
                    status_type: 'warning',
                    status_suara: 'warning',
                    title: 'Disimpan ke Antrean Offline',
                    message: 'Koneksi sedang terputus. Scan "' + clean + '" disimpan di perangkat dan akan otomatis dikirim saat internet kembali online.'
                });
            } else {
                renderScanResult({
                    success: false,
                    status_type: 'error',
                    status_suara: 'error',
                    title: 'Gangguan Server (' + err.httpStatus + ')',
                    message: 'Server absensi mengembalikan status error. Silakan muat ulang halaman atau coba scan ulang.'
                });
            }
        })
        .finally(function() {
            isSubmitting = false;
            elBtnSubmit.disabled = false;
            elBtnSubmit.innerHTML = '<i class="fas fa-qrcode"></i><span>Catat Absen</span>';
            elBarcode.value = '';
            elBarcode.focus();
            if (pendingScanQueue.length > 0) {
                const nextCode = pendingScanQueue.shift();
                setTimeout(function() { submitBarcode(nextCode, true); }, 50);
            } else {
                showPortalRapidToast('');
            }
        });
    }

    elForm.addEventListener('submit', function(e) {
        e.preventDefault();
        submitBarcode(elBarcode.value);
    });

    function refreshLiveStatus() {
        fetch(LIVE_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(res) {
                if (res && res.summary) applySummary(res.summary);
            })
            .catch(function() {});
    }
    document.getElementById('btnRefreshLive').addEventListener('click', refreshLiveStatus);
    setInterval(refreshLiveStatus, 15000);

    // Native <dialog> Pengaturan Jadwal (with closedby="any" fallback)
    const dialogEl = document.getElementById('dialogJadwalRutin');
    function openJadwalDialog() {
        if (dialogEl && typeof dialogEl.showModal === 'function') {
            dialogEl.showModal();
        }
    }
    document.getElementById('btnOpenJadwal').addEventListener('click', openJadwalDialog);
    document.getElementById('btnEditJadwalSide').addEventListener('click', openJadwalDialog);
    document.getElementById('btnCloseDialogX').addEventListener('click', function() { dialogEl.close('cancel'); });
    document.getElementById('btnCancelDialog').addEventListener('click', function() { dialogEl.close('cancel'); });
    dialogEl.addEventListener('close', function() {
        dialogEl.returnValue = '';
    });

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const isOutside = function(e, d) {
            const r = d.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        dialogEl.addEventListener('pointerdown', function(e) { pressedOutside = isOutside(e, dialogEl); });
        dialogEl.addEventListener('pointerup', function(e) {
            if (pressedOutside && isOutside(e, dialogEl)) dialogEl.close('cancel');
        });
    }

    // Kamera QR Opsional (lazy-loaded)
    let html5Qr = null;
    let lastCamCode = '';
    let lastCamAt = 0;
    const qrWrap = document.getElementById('qrReaderWrap');

    function stopCamera() {
        if (html5Qr) {
            html5Qr.stop().catch(function() {}).finally(function() {
                html5Qr.clear();
                html5Qr = null;
                qrWrap.style.display = 'none';
            });
        } else {
            qrWrap.style.display = 'none';
        }
    }
    function startCamera() {
        qrWrap.style.display = 'block';
        html5Qr = new Html5Qrcode('qrReader');
        html5Qr.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 240, height: 240 } },
            function(decodedText) {
                const now = Date.now();
                if (decodedText === lastCamCode && (now - lastCamAt) < 2500) return;
                lastCamCode = decodedText;
                lastCamAt = now;
                submitBarcode(decodedText);
            },
            function() {}
        ).catch(function() {
            qrWrap.style.display = 'none';
            if (window.Swal) {
                Swal.fire('Kamera Tidak Tersedia', 'Pastikan izin kamera diaktifkan atau gunakan USB Barcode Scanner.', 'warning');
            }
        });
    }
    document.getElementById('btnToggleCamera').addEventListener('click', function() {
        if (html5Qr) { stopCamera(); return; }
        if (typeof Html5Qrcode !== 'undefined') { startCamera(); return; }
        const s = document.createElement('script');
        s.src = HTML5_QR_LOCAL_URL;
        s.onload = startCamera;
        s.onerror = function() {
            if (window.Swal) Swal.fire('Gagal Memuat Kamera', 'Modul lokal html5-qrcode gagal dimuat. Muat ulang halaman.', 'error');
        };
        document.head.appendChild(s);
    });
    document.getElementById('btnStopCamera').addEventListener('click', stopCamera);
})();
</script>
