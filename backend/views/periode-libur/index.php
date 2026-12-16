<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var backend\models\PeriodeLiburSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\PeriodeLibur|null $liburAktifSekolah */
/** @var common\models\PeriodeLibur|null $liburAktifPondok */
/** @var array $kpiStats */
/** @var array $calendarEvents */

$this->title = 'Kalender Liburan & Sistem Istirahat Absensi';
$this->params['breadcrumbs'][] = 'Manajemen Liburan';

$today = date('Y-m-d');
$models = $dataProvider->getModels();
$jsonEvents = Json::htmlEncode($calendarEvents ?? []);
?>

<!-- FullCalendar v5 Assets -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/id.js"></script>

<style>
/* Custom Styling Kalender Liburan */
.kpi-card {
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    border-radius: 14px;
}
.kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.06) !important;
}

/* Tab Switcher Styling */
.nav-pills-custom .nav-link {
    font-weight: 600;
    color: #475569;
    border-radius: 10px;
    padding: 0.55rem 1.25rem;
    transition: all 0.2s ease;
    border: 1px solid transparent;
}
.nav-pills-custom .nav-link:hover {
    background-color: #f1f5f9;
    color: #0f172a;
}
.nav-pills-custom .nav-link.active {
    background-color: #059669;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25);
}

/* FullCalendar Modern Polish */
#calendar-container {
    background: #ffffff;
    border-radius: 14px;
    padding: 1.5rem;
}
.fc .fc-toolbar {
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.25rem !important;
}
.fc .fc-toolbar-title {
    font-size: 1.35rem !important;
    font-weight: 700 !important;
    color: #0f172a;
}
.fc .fc-button-primary {
    background-color: #f8fafc !important;
    border-color: #cbd5e1 !important;
    color: #334155 !important;
    font-weight: 600 !important;
    border-radius: 8px !important;
    padding: 0.4rem 0.85rem !important;
    text-transform: capitalize !important;
    box-shadow: none !important;
}
.fc .fc-button-primary:hover {
    background-color: #e2e8f0 !important;
    color: #0f172a !important;
}
.fc .fc-button-primary:disabled {
    background-color: #f1f5f9 !important;
    border-color: #e2e8f0 !important;
    color: #94a3b8 !important;
}
.fc .fc-button-primary.fc-today-button {
    background-color: #ecfdf5 !important;
    border-color: #a7f3d0 !important;
    color: #059669 !important;
    font-weight: 700 !important;
}
.fc-theme-standard td, .fc-theme-standard th {
    border-color: #f1f5f9 !important;
}
.fc .fc-col-header-cell {
    background-color: #f8fafc;
    padding: 0.75rem 0 !important;
}
.fc .fc-col-header-cell-cushion {
    font-size: 0.85rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    color: #64748b !important;
    text-decoration: none !important;
}
.fc .fc-daygrid-day-number {
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    color: #334155 !important;
    padding: 0.4rem 0.5rem !important;
    text-decoration: none !important;
}
.fc .fc-daygrid-day.fc-day-today {
    background-color: #f0fdf4 !important;
}
.fc .fc-daygrid-day.fc-day-today .fc-daygrid-day-number {
    background: #059669;
    color: #ffffff !important;
    border-radius: 50%;
    width: 26px;
    height: 26px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin: 3px;
}
.fc-event {
    cursor: pointer;
    border-radius: 6px !important;
    padding: 2px 6px !important;
    font-size: 0.82rem !important;
    font-weight: 600 !important;
    transition: transform 0.15s ease;
    border-width: 0 0 0 4px !important;
}
.fc-event:hover {
    transform: scale(1.02);
    filter: brightness(1.05);
}

/* Progress bar inside table */
.mini-progress-bar {
    height: 6px;
    border-radius: 10px;
    background-color: #f1f5f9;
    overflow: hidden;
}
.pulse-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: #ef4444;
    box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
    animation: pulseRed 1.8s infinite;
}
@keyframes pulseRed {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 7px rgba(239, 68, 68, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}
</style>

<div class="periode-libur-index">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small fw-bold">
                    <i class="fas fa-calendar-check me-1"></i> Kalender Akademik & Asrama
                </span>
                <span class="badge bg-light text-muted border px-2 py-1 small">
                    Tahun Ajaran Aktif
                </span>
            </div>
            <h2 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <i class="fas fa-umbrella-beach text-success"></i> Kalender Liburan & Istirahat Absensi
            </h2>
            <p class="text-muted mb-0 small">
                Pengaturan jadwal libur terpadu. Sistem absensi harian otomatis diistirahatkan dan presensi kepulangan/kedatangan santri terpantau rapi.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Tambah Agenda Liburan', ['create'], [
                'class' => 'btn btn-success fw-bold px-3 py-2 shadow-sm d-flex align-items-center gap-1',
                'style' => 'border-radius: 10px;'
            ]) ?>
        </div>
    </div>

    <!-- Active Vacation Status Notification Banner -->
    <?php if ($liburAktifSekolah || $liburAktifPondok): ?>
        <div class="card border-0 shadow-sm mb-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #065f46 0%, #059669 100%); border-radius: 14px;">
            <div class="card-body p-4">
                <div class="row align-items-center g-3">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="pulse-dot bg-white"></span>
                            <span class="badge bg-white text-success fw-bold text-uppercase px-2 py-1" style="font-size: 11px;">
                                <i class="fas fa-broadcast-tower me-1 text-danger"></i> Sistem Sedang Masa Libur Aktif
                            </span>
                        </div>
                        <?php if ($liburAktifSekolah && $liburAktifPondok && $liburAktifSekolah->id === $liburAktifPondok->id): ?>
                            <h4 class="fw-bold mb-1 text-white"><?= Html::encode($liburAktifSekolah->nama_libur) ?></h4>
                            <p class="text-white-50 mb-0 small">
                                <i class="fas fa-calendar-alt me-1 text-warning"></i> <?= date('d M Y', strtotime($liburAktifSekolah->tanggal_mulai)) ?> s/d <?= date('d M Y', strtotime($liburAktifSekolah->tanggal_selesai)) ?>
                                &nbsp;•&nbsp; <span class="text-warning fw-bold"><i class="fas fa-bed me-1"></i> Seluruh Sesi KBM Sekolah & Asrama Pondok Diistirahatkan</span>
                            </p>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2 mt-1">
                                <?php if ($liburAktifSekolah): ?>
                                    <div>
                                        <span class="badge bg-primary px-2 py-1 me-1"><i class="fas fa-school me-1"></i> Libur Sekolah</span>
                                        <strong class="text-white"><?= Html::encode($liburAktifSekolah->nama_libur) ?></strong>
                                        <small class="text-white-50 ms-2">(<?= date('d M Y', strtotime($liburAktifSekolah->tanggal_mulai)) ?> - <?= date('d M Y', strtotime($liburAktifSekolah->tanggal_selesai)) ?>)</small>
                                    </div>
                                <?php endif; ?>
                                <?php if ($liburAktifPondok): ?>
                                    <div>
                                        <span class="badge bg-warning text-dark px-2 py-1 me-1"><i class="fas fa-mosque me-1"></i> Libur Pondok / Madin</span>
                                        <strong class="text-white"><?= Html::encode($liburAktifPondok->nama_libur) ?></strong>
                                        <small class="text-white-50 ms-2">(<?= date('d M Y', strtotime($liburAktifPondok->tanggal_mulai)) ?> - <?= date('d M Y', strtotime($liburAktifPondok->tanggal_selesai)) ?>)</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <?php 
                        $targetLibur = $liburAktifPondok ?: $liburAktifSekolah;
                        if ($targetLibur): ?>
                            <?= Html::a('<i class="fas fa-clipboard-check me-2"></i> Buka Presensi Santri Liburan <i class="fas fa-arrow-right ms-1"></i>', ['absensi', 'id' => $targetLibur->id], [
                                'class' => 'btn btn-warning btn-lg fw-bold px-3 py-2 text-dark shadow-sm'
                            ]) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-light border shadow-xs d-flex align-items-center justify-content-between p-3 mb-4 rounded-3 bg-white">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                    <i class="fas fa-shield-alt fa-lg"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark mb-0 small">Sistem KBM Sekolah & Pondok Pesantren Berjalan Normal</div>
                    <small class="text-muted">Tidak ada agenda libur yang sedang berlangsung hari ini (<?= date('d F Y') ?>). Seluruh sesi absensi berjalan sesuai jadwal rutin.</small>
                </div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small fw-semibold">
                <i class="fas fa-check-circle me-1"></i> Semua Sistem Aktif
            </span>
        </div>
    <?php endif; ?>

    <!-- 4 KPI Summary Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Agenda -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-white kpi-card">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Total Liburan</span>
                        <h3 class="fw-bold text-dark mt-1 mb-0"><?= number_format($kpiStats['total'] ?? 0) ?></h3>
                        <small class="text-muted">Agenda Terdaftar</small>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 46px; height: 46px;">
                        <i class="fas fa-calendar-alt fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sedang Berlangsung -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-white kpi-card">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Sedang Libur</span>
                        <h3 class="fw-bold text-danger mt-1 mb-0"><?= number_format($kpiStats['berlangsung'] ?? 0) ?></h3>
                        <small class="text-danger fw-semibold">Hari Ini Aktif</small>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 46px; height: 46px;">
                        <i class="fas fa-play-circle fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Akan Datang -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-white kpi-card">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Mendatang</span>
                        <h3 class="fw-bold text-info mt-1 mb-0"><?= number_format($kpiStats['mendatang'] ?? 0) ?></h3>
                        <small class="text-info fw-semibold">Jadwal Selanjutnya</small>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 46px; height: 46px;">
                        <i class="fas fa-hourglass-half fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Selesai -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-white kpi-card">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Selesai</span>
                        <h3 class="fw-bold text-secondary mt-1 mb-0"><?= number_format($kpiStats['selesai'] ?? 0) ?></h3>
                        <small class="text-muted">Riwayat Lalu</small>
                    </div>
                    <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary d-flex align-items-center justify-content-center" style="width: 46px; height: 46px;">
                        <i class="fas fa-history fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Navigation Tab & Filter Toolbar -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <!-- Nav Pills View Switcher -->
                <ul class="nav nav-pills nav-pills-custom p-1 bg-light rounded-3" id="viewTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active d-flex align-items-center gap-2" id="tab-calendar-btn" data-bs-toggle="pill" data-bs-target="#tab-calendar" type="button" role="tab" aria-selected="true">
                            <i class="fas fa-calendar-alt"></i> Kalender Visual
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link d-flex align-items-center gap-2" id="tab-table-btn" data-bs-toggle="pill" data-bs-target="#tab-table" type="button" role="tab" aria-selected="false">
                            <i class="fas fa-list-ul"></i> Daftar Agenda (Tabel)
                        </button>
                    </li>
                </ul>

                <!-- Legend Indicator Pills -->
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <span class="text-muted fw-bold me-1">Kategori:</span>
                    <span class="badge" style="background-color: #6366f1; color: white;">
                        <i class="fas fa-circle me-1" style="font-size: 8px;"></i> Semua Sistem
                    </span>
                    <span class="badge" style="background-color: #0284c7; color: white;">
                        <i class="fas fa-circle me-1" style="font-size: 8px;"></i> KBM Sekolah
                    </span>
                    <span class="badge" style="background-color: #059669; color: white;">
                        <i class="fas fa-circle me-1" style="font-size: 8px;"></i> Madin & Pondok
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content Shell -->
    <div class="tab-content" id="viewTabContent">
        <!-- 1. TAB KALENDER VISUAL -->
        <div class="tab-pane fade show active" id="tab-calendar" role="tabpanel" aria-labelledby="tab-calendar-btn">
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-body p-3 p-md-4">
                    <div id="calendar-container">
                        <div id="fullcalendar-libur"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. TAB DAFTAR AGENDA (TABEL) -->
        <div class="tab-pane fade" id="tab-table" role="tabpanel" aria-labelledby="tab-table-btn">
            <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 14px;">
                <!-- Header Card & Search Filter -->
                <div class="card-header bg-white py-3 border-0">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                        <h5 class="fw-bold text-dark mb-0">
                            <i class="fas fa-th-list text-primary me-2"></i>Daftar Agenda Liburan & Presensi Santri
                        </h5>
                        <div class="d-flex align-items-center gap-2 w-100 w-md-auto">
                            <div class="input-group input-group-sm" style="max-width: 280px;">
                                <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" id="filter-table-input" class="form-control bg-light border-start-0" placeholder="Cari nama agenda...">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="table-periode-libur">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3 py-3" style="width: 50px;">#</th>
                                    <th class="py-3">AGENDA LIBURAN</th>
                                    <th class="py-3">KATEGORI & CAKUPAN</th>
                                    <th class="py-3">JADWAL RENTANG HARI</th>
                                    <th class="py-3">STATUS HARI INI</th>
                                    <th class="py-3" style="min-width: 210px;">MONITORING SANTRI</th>
                                    <th class="text-end pe-3 py-3" style="width: 220px;">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($models)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="fas fa-calendar-times fa-3x mb-3 text-secondary opacity-50"></i>
                                            <h6 class="fw-bold text-dark">Belum ada agenda liburan yang terdaftar</h6>
                                            <p class="small mb-3 text-muted">Mulai jadwalkan hari libur pondok atau sekolah dengan menekan tombol di bawah ini.</p>
                                            <?= Html::a('<i class="fas fa-plus me-1"></i> Buat Agenda Baru', ['create'], ['class' => 'btn btn-success btn-sm fw-bold px-3 py-2']) ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($models as $idx => $m): 
                                        $stats = $m->getStats();
                                        $totalSantri = max(1, (int)$stats['total_santri']);
                                        $persenPulang = round(((int)$stats['sudah_pulang'] / $totalSantri) * 100);
                                        $persenKembali = round(((int)$stats['sudah_kembali'] / $totalSantri) * 100);
                                        $durasiHari = (int)((strtotime($m->tanggal_selesai) - strtotime($m->tanggal_mulai)) / 86400) + 1;
                                    ?>
                                        <tr class="libur-row">
                                            <td class="ps-3 fw-bold text-muted"><?= $idx + 1 ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    <?= $m->getJenisAgendaBadge() ?>
                                                    <span class="fw-bold text-dark fs-6 libur-title"><?= Html::encode($m->nama_libur) ?></span>
                                                </div>
                                                <?php if (!empty($m->keterangan)): ?>
                                                    <small class="text-muted text-truncate d-block" style="max-width: 280px;" title="<?= Html::encode($m->keterangan) ?>">
                                                        <i class="fas fa-info-circle me-1 text-secondary"></i><?= Html::encode($m->keterangan) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1 align-items-center mb-1">
                                                    <?= $m->getKategoriBadge() ?>
                                                    <?= $m->getTipeOffBadge() ?>
                                                </div>
                                                <div class="mt-1">
                                                    <?= $m->getTingkatBadge() ?>
                                                </div>
                                                <?php if ($m->unit): ?>
                                                    <div class="small text-muted mt-1">
                                                        <i class="fas fa-building me-1"></i><?= Html::encode($m->unit->nama_unit) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark small">
                                                    <i class="fas fa-calendar-check text-success me-1"></i><?= date('d M Y', strtotime($m->tanggal_mulai)) ?>
                                                </div>
                                                <div class="small text-muted">
                                                    <i class="fas fa-hourglass-end text-danger me-1"></i>s/d <?= date('d M Y', strtotime($m->tanggal_selesai)) ?>
                                                </div>
                                                <span class="badge bg-light text-dark border px-2 py-0 mt-1" style="font-size: 11px;">
                                                    <i class="fas fa-clock me-1 text-muted"></i><?= $durasiHari ?> Hari
                                                </span>
                                            </td>
                                            <td>
                                                <?= $m->getStatusBadge() ?>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column gap-1">
                                                    <div class="d-flex justify-content-between align-items-center small">
                                                        <span class="text-muted"><i class="fas fa-home text-success me-1"></i>Pulang:</span>
                                                        <span class="fw-bold text-success"><?= $stats['sudah_pulang'] ?> / <?= $stats['total_santri'] ?> (<?= $persenPulang ?>%)</span>
                                                    </div>
                                                    <div class="mini-progress-bar">
                                                        <div class="progress-bar bg-success" style="width: <?= $persenPulang ?>%;"></div>
                                                    </div>

                                                    <div class="d-flex justify-content-between align-items-center small mt-1">
                                                        <span class="text-muted"><i class="fas fa-undo-alt text-primary me-1"></i>Kembali:</span>
                                                        <span class="fw-bold text-primary"><?= $stats['sudah_kembali'] ?> (<?= $persenKembali ?>%)</span>
                                                    </div>
                                                    <div class="mini-progress-bar">
                                                        <div class="progress-bar bg-primary" style="width: <?= $persenKembali ?>%;"></div>
                                                    </div>

                                                    <?php if ($stats['terlambat'] > 0): ?>
                                                        <div class="mt-1">
                                                            <span class="badge bg-danger text-white px-2 py-0" style="font-size: 10px;">
                                                                <i class="fas fa-exclamation-triangle me-1"></i> <?= $stats['terlambat'] ?> Terlambat
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="text-end pe-3">
                                                <div class="d-flex justify-content-end align-items-center gap-1">
                                                    <?= Html::a('<i class="fas fa-barcode me-1"></i> Presensi', ['absensi', 'id' => $m->id], [
                                                        'class' => 'btn btn-primary btn-sm fw-bold shadow-xs px-2 py-1',
                                                        'title' => 'Buka Presensi Kepulangan & Kedatangan Santri Liburan'
                                                    ]) ?>

                                                    <div class="dropdown">
                                                        <button class="btn btn-outline-secondary btn-sm px-2 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Menu Opsi">
                                                            <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                            <li>
                                                                <?= Html::a('<i class="fas fa-edit text-warning me-2"></i> Ubah Agenda', ['update', 'id' => $m->id], ['class' => 'dropdown-item']) ?>
                                                            </li>
                                                            <li>
                                                                <?= Html::a('<i class="fas fa-sync text-info me-2"></i> Sinkron Santri Baru', ['sync', 'id' => $m->id], [
                                                                    'class' => 'dropdown-item',
                                                                    'data-method' => 'post',
                                                                ]) ?>
                                                            </li>
                                                            <li>
                                                                <?= Html::a('<i class="fas fa-print text-secondary me-2"></i> Cetak Berita Acara Rekap', ['cetak-rekap', 'id' => $m->id], [
                                                                    'class' => 'dropdown-item', 'target' => '_blank'
                                                                ]) ?>
                                                            </li>
                                                            <li>
                                                                <?= Html::a(
                                                                    $m->status_aktif == 1 ? '<i class="fas fa-ban text-muted me-2"></i> Nonaktifkan Libur' : '<i class="fas fa-check text-success me-2"></i> Aktifkan Libur',
                                                                    ['toggle-status', 'id' => $m->id],
                                                                    ['class' => 'dropdown-item', 'data-method' => 'post']
                                                                ) ?>
                                                            </li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <?= Html::a('<i class="fas fa-trash-alt text-danger me-2"></i> Hapus Agenda', ['delete', 'id' => $m->id], [
                                                                    'class' => 'dropdown-item text-danger',
                                                                    'data-confirm' => 'Apakah Anda yakin ingin menghapus agenda liburan ini? Seluruh data presensi kepulangan terkait akan ikut terhapus.',
                                                                    'data-method' => 'post'
                                                                ]) ?>
                                                            </li>
                                                        </ul>
                                                    </div>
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
    </div>
</div>

<!-- Modal Detail Agenda Liburan (Interactive Dialog) -->
<div class="modal fade" id="modalEventDetail" tabindex="-1" aria-labelledby="modalEventDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span id="modal-event-badge" class="badge px-2 py-1 mb-1"></span>
                    <h5 class="modal-title fw-bold text-dark" id="modal-event-title">Detail Agenda Libur</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <div class="p-3 bg-light rounded-3 mb-3">
                    <div class="row g-2">
                        <div class="col-6">
                            <small class="text-muted d-block"><i class="fas fa-calendar-check text-success me-1"></i> Mulai Libur:</small>
                            <span class="fw-bold text-dark" id="modal-event-start">-</span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block"><i class="fas fa-hourglass-end text-danger me-1"></i> Batas Tiba:</small>
                            <span class="fw-bold text-dark" id="modal-event-end">-</span>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Durasi Libur: <b class="text-dark" id="modal-event-duration">0 Hari</b></span>
                        <span id="modal-event-status"></span>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="small text-muted fw-bold mb-1"><i class="fas fa-sticky-note me-1"></i> Catatan Maklumat:</label>
                    <p class="small text-dark mb-0 p-2 bg-white border rounded" id="modal-event-desc">-</p>
                </div>

                <!-- Mini Stats in Modal -->
                <div class="card border-0 bg-light p-2 rounded-3">
                    <div class="row text-center g-2" id="modal-event-stats">
                        <div class="col-4">
                            <small class="text-muted d-block" style="font-size: 10px;">TOTAL SANTRI</small>
                            <strong class="text-dark fs-6" id="modal-stat-total">0</strong>
                        </div>
                        <div class="col-4">
                            <small class="text-muted d-block" style="font-size: 10px;">SUDAH PULANG</small>
                            <strong class="text-success fs-6" id="modal-stat-pulang">0</strong>
                        </div>
                        <div class="col-4">
                            <small class="text-muted d-block" style="font-size: 10px;">SUDAH KEMBALI</small>
                            <strong class="text-primary fs-6" id="modal-stat-kembali">0</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="modal-btn-update" class="btn btn-outline-warning fw-semibold"><i class="fas fa-edit me-1"></i> Ubah</a>
                <a href="#" id="modal-btn-absensi" class="btn btn-primary fw-bold shadow-sm"><i class="fas fa-clipboard-check me-1"></i> Buka Presensi Santri</a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('fullcalendar-libur');
    var rawEvents = <?= $jsonEvents ?>;
    var calendar = null;

    if (calendarEl && typeof FullCalendar !== 'undefined') {
        calendar = new FullCalendar.Calendar(calendarEl, {
            locale: 'id',
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,listMonth'
            },
            buttonText: {
                today: 'Hari Ini',
                month: 'Kalender Bulanan',
                list: 'Daftar Agenda'
            },
            events: rawEvents,
            editable: false,
            dayMaxEvents: 3,
            eventClick: function(info) {
                info.jsEvent.preventDefault();
                var props = info.event.extendedProps;
                
                document.getElementById('modal-event-title').textContent = props.nama;
                document.getElementById('modal-event-start').textContent = props.tglMulai;
                document.getElementById('modal-event-end').textContent = props.tglSelesai;
                document.getElementById('modal-event-duration').textContent = props.durasiHari + ' Hari';
                document.getElementById('modal-event-desc').textContent = props.keterangan;

                var badge = document.getElementById('modal-event-badge');
                badge.textContent = props.kategoriLabel;
                badge.style.backgroundColor = info.event.backgroundColor;
                badge.style.color = '#ffffff';

                var statusSpan = document.getElementById('modal-event-status');
                if (props.statusText === 'Sedang Berlangsung') {
                    statusSpan.innerHTML = '<span class="badge bg-danger text-white"><i class="fas fa-play-circle me-1"></i> Sedang Libur</span>';
                } else if (props.statusText === 'Akan Datang') {
                    statusSpan.innerHTML = '<span class="badge bg-info text-white"><i class="fas fa-clock me-1"></i> Mendatang</span>';
                } else {
                    statusSpan.innerHTML = '<span class="badge bg-secondary text-white"><i class="fas fa-check-circle me-1"></i> Selesai</span>';
                }

                if (props.stats) {
                    document.getElementById('modal-stat-total').textContent = props.stats.total_santri || '0';
                    document.getElementById('modal-stat-pulang').textContent = props.stats.sudah_pulang || '0';
                    document.getElementById('modal-stat-kembali').textContent = props.stats.sudah_kembali || '0';
                }

                document.getElementById('modal-btn-absensi').href = props.urlAbsensi;
                document.getElementById('modal-btn-update').href = props.urlUpdate;

                var modal = new bootstrap.Modal(document.getElementById('modalEventDetail'));
                modal.show();
            }
        });
        calendar.render();
    }

    // Refresh calendar rendering on tab switch
    var tabCalendarBtn = document.getElementById('tab-calendar-btn');
    if (tabCalendarBtn && calendar) {
        tabCalendarBtn.addEventListener('shown.bs.tab', function() {
            setTimeout(function() {
                calendar.updateSize();
            }, 100);
        });
    }

    // Quick Live Search Filter on Table View
    var filterInput = document.getElementById('filter-table-input');
    if (filterInput) {
        filterInput.addEventListener('input', function() {
            var val = this.value.toLowerCase().trim();
            var rows = document.querySelectorAll('#table-periode-libur tbody tr.libur-row');
            rows.forEach(function(row) {
                var title = row.querySelector('.libur-title') ? row.querySelector('.libur-title').textContent.toLowerCase() : '';
                if (title.indexOf(val) !== -1) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
</script>
