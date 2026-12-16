<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use yii\widgets\Pjax;
use common\models\SantriPulang;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\SantriPulangSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $stats array */

$this->title = 'Pencatatan Santri Pulang (Perizinan Kamtib)';
$this->params['breadcrumbs'][] = $this->title;

$currentTab = $searchModel->filter_tab ?: 'semua';
?>

<div class="santri-pulang-index pb-5">

    <!-- 🌟 BANNER HERO MODERN (ISLAMIC EMERALD & GOLD ACCENTS) 🌟 -->
    <div class="card border-0 shadow-md mb-4 overflow-hidden position-relative" style="border-radius: 20px; background: linear-gradient(135deg, #011b0e 0%, #022c19 40%, #065430 80%, #047857 100%); color: white;">
        <div class="position-absolute end-0 top-0 bottom-0 opacity-10 d-none d-lg-block pe-4" style="pointer-events: none;">
            <i class="fas fa-door-open" style="font-size: 14rem; transform: rotate(-10deg) translate(20px, -20px);"></i>
        </div>
        <div class="card-body p-4 p-md-5 position-relative">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <span class="badge bg-amber-gradient text-dark px-3 py-1 fw-bold rounded-pill shadow-sm" style="background: linear-gradient(135deg, #fcd34d 0%, #f59e0b 100%); font-size: 0.8rem;">
                            <i class="fas fa-shield-alt me-1"></i> Pos Keamanan & Kamtib Santri
                        </span>
                        <span class="badge bg-white bg-opacity-20 text-white px-3 py-1 rounded-pill small border border-white border-opacity-25">
                            <i class="far fa-clock me-1"></i> Real-time Monitoring
                        </span>
                    </div>
                    <h2 class="fw-bold text-white mb-2 tracking-tight">
                        <i class="fas fa-id-card-alt text-warning me-2"></i> Pencatatan & Izin Pulang Santri
                    </h2>
                    <p class="text-white text-opacity-80 mb-0 small" style="max-width: 680px; line-height: 1.6;">
                        Pantau seluruh perizinan santri pulang ke rumah, cek jadwal batas kembali, kirim pengingat WhatsApp ke wali santri, dan konfirmasi kedatangan santri secara akurat.
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Catat Izin Pulang Baru', ['create'], [
                        'class' => 'btn btn-warning text-dark fw-bold px-4 py-2 rounded-pill shadow-sm hover-scale'
                    ]) ?>
                    <a href="<?= Url::to(['/santri-pulang/index']) ?>" class="btn btn-outline-light rounded-pill px-3 py-2 fw-semibold shadow-sm hover-scale" title="Segarkan Data">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 KARTU STATISTIK BENTO (INTERAKTIF & CLICKABLE) 🌟 -->
    <div class="row g-3 mb-4">
        <!-- 1. Total Izin -->
        <div class="col-6 col-md-4 col-xl">
            <a href="<?= Url::to(['/santri-pulang/index']) ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm p-3 h-100 kpi-card <?= $currentTab == 'semua' ? 'kpi-active border-primary' : '' ?>" style="border-radius: 16px; background: #ffffff;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold text-uppercase tracking-wider">Total Izin</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary" style="width: 44px; height: 44px; font-size: 1.2rem;">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <h3 class="fw-bold text-dark mb-0"><?= number_format($stats['total'] ?? 0) ?></h3>
                        <small class="text-muted">catatan</small>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-primary fw-semibold d-flex align-items-center justify-content-between">
                        <span>Semua Riwayat</span>
                        <i class="fas fa-chevron-right fs-xs"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. Sedang Pulang -->
        <div class="col-6 col-md-4 col-xl">
            <a href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'sedang_pulang']) ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm p-3 h-100 kpi-card <?= $currentTab == 'sedang_pulang' ? 'kpi-active border-warning' : '' ?>" style="border-radius: 16px; background: #ffffff;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold text-uppercase tracking-wider">Sedang di Rumah</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning" style="width: 44px; height: 44px; font-size: 1.2rem;">
                            <i class="fas fa-home"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <h3 class="fw-bold text-warning mb-0"><?= number_format($stats['sedang_pulang'] ?? 0) ?></h3>
                        <span class="badge bg-warning bg-opacity-20 text-dark rounded-pill small">Di Luar</span>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-warning fw-semibold d-flex align-items-center justify-content-between">
                        <span>Belum Kembali</span>
                        <i class="fas fa-chevron-right fs-xs"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Batas Hari Ini -->
        <div class="col-6 col-md-4 col-xl">
            <a href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'kembali_hari_ini']) ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm p-3 h-100 kpi-card <?= $currentTab == 'kembali_hari_ini' ? 'kpi-active border-info' : '' ?>" style="border-radius: 16px; background: #ffffff;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold text-uppercase tracking-wider">Batas Hari Ini</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-info bg-opacity-10 text-info" style="width: 44px; height: 44px; font-size: 1.2rem;">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <h3 class="fw-bold text-info mb-0"><?= number_format($stats['kembali_hari_ini'] ?? 0) ?></h3>
                        <small class="text-muted">santri</small>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-info fw-semibold d-flex align-items-center justify-content-between">
                        <span>Wajib Tiba Hari Ini</span>
                        <i class="fas fa-chevron-right fs-xs"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. Terlambat Kembali -->
        <div class="col-6 col-md-4 col-xl">
            <a href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'terlambat']) ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm p-3 h-100 kpi-card <?= $currentTab == 'terlambat' ? 'kpi-active border-danger' : '' ?>" style="border-radius: 16px; background: #ffffff;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold text-uppercase tracking-wider">Terlambat</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger" style="width: 44px; height: 44px; font-size: 1.2rem;">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <h3 class="fw-bold text-danger mb-0"><?= number_format($stats['terlambat'] ?? 0) ?></h3>
                        <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill small">Perlu Tindakan</span>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-danger fw-semibold d-flex align-items-center justify-content-between">
                        <span>Lewat Batas Waktu</span>
                        <i class="fas fa-chevron-right fs-xs"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 5. Sudah Kembali -->
        <div class="col-6 col-md-4 col-xl">
            <a href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'sudah_kembali']) ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm p-3 h-100 kpi-card <?= $currentTab == 'sudah_kembali' ? 'kpi-active border-success' : '' ?>" style="border-radius: 16px; background: #ffffff;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold text-uppercase tracking-wider">Sudah di Pondok</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success" style="width: 44px; height: 44px; font-size: 1.2rem;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <h3 class="fw-bold text-success mb-0"><?= number_format($stats['sudah_kembali'] ?? 0) ?></h3>
                        <small class="text-muted">santri</small>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-success fw-semibold d-flex align-items-center justify-content-between">
                        <span>Sudah Check-In</span>
                        <i class="fas fa-chevron-right fs-xs"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- 🌟 CARD UTAMA DAFTAR SANTRI PULANG 🌟 -->
    <div class="card border-0 shadow-sm" style="border-radius: 20px; overflow: hidden; background: #ffffff;">
        
        <!-- HEADER TOOLBAR FILTER & SEARCH -->
        <div class="card-header bg-white p-3 p-md-4 border-0 border-bottom border-light">
            <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                <!-- Nav Tabs Pill Filter -->
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <a class="filter-pill <?= $currentTab == 'semua' ? 'active-emerald' : '' ?>" href="<?= Url::to(['/santri-pulang/index']) ?>">
                        Semua <span class="badge rounded-pill ms-1 bg-secondary bg-opacity-25 text-dark"><?= $stats['total'] ?></span>
                    </a>
                    <a class="filter-pill <?= $currentTab == 'sedang_pulang' ? 'active-amber' : '' ?>" href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'sedang_pulang']) ?>">
                        <i class="fas fa-home me-1"></i> Sedang di Rumah <span class="badge rounded-pill ms-1 bg-warning text-dark"><?= $stats['sedang_pulang'] ?></span>
                    </a>
                    <a class="filter-pill <?= $currentTab == 'kembali_hari_ini' ? 'active-sky' : '' ?>" href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'kembali_hari_ini']) ?>">
                        <i class="fas fa-clock me-1"></i> Batas Hari Ini <span class="badge rounded-pill ms-1 bg-info text-white"><?= $stats['kembali_hari_ini'] ?></span>
                    </a>
                    <a class="filter-pill <?= $currentTab == 'terlambat' ? 'active-rose' : '' ?>" href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'terlambat']) ?>">
                        <i class="fas fa-exclamation-triangle me-1"></i> Terlambat <span class="badge rounded-pill ms-1 bg-danger text-white"><?= $stats['terlambat'] ?></span>
                    </a>
                    <a class="filter-pill <?= $currentTab == 'sudah_kembali' ? 'active-neutral' : '' ?>" href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'sudah_kembali']) ?>">
                        <i class="fas fa-check me-1"></i> Sudah Kembali <span class="badge rounded-pill ms-1 bg-success text-white"><?= $stats['sudah_kembali'] ?></span>
                    </a>
                </div>

                <!-- Form Search Quick & Clean -->
                <div class="d-flex align-items-center gap-2">
                    <?= Html::beginForm(['/santri-pulang/index'], 'get', ['class' => 'd-flex align-items-center w-100 gap-2']) ?>
                        <?php if ($currentTab != 'semua'): ?>
                            <?= Html::hiddenInput('SantriPulangSearch[filter_tab]', $currentTab) ?>
                        <?php endif; ?>
                        <div class="input-group input-group-sm shadow-sm" style="border-radius: 50px; overflow: hidden; min-width: 280px; max-width: 360px; border: 1px solid #e2e8f0;">
                            <span class="input-group-text bg-white border-0 text-muted ps-3"><i class="fas fa-search"></i></span>
                            <?= Html::textInput('SantriPulangSearch[q]', $searchModel->q, [
                                'class' => 'form-control border-0 py-2',
                                'placeholder' => 'Cari nama, NIS, no. surat, penjemput...',
                                'style' => 'box-shadow: none;'
                            ]) ?>
                            <?php if (!empty($searchModel->q)): ?>
                                <a href="<?= Url::to(['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => $currentTab]) ?>" class="btn btn-white text-muted border-0" title="Reset">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                            <button class="btn btn-success fw-bold px-3 border-0" type="submit" style="background: #047857;">Cari</button>
                        </div>
                    <?= Html::endForm() ?>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <?php Pjax::begin(['id' => 'pjax-santri-pulang', 'timeout' => 5000]); ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.88rem;">
                    <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <tr class="text-secondary small text-uppercase fw-bold">
                            <th style="width: 50px;" class="text-center py-3">#</th>
                            <th style="min-width: 140px;">No. Surat & Waktu</th>
                            <th style="min-width: 250px;">Santri & Asrama</th>
                            <th style="min-width: 160px;">Sekolah & Kelas</th>
                            <th style="min-width: 200px;">Jadwal & Batas</th>
                            <th style="min-width: 200px;">Alasan & Penjemput</th>
                            <th style="min-width: 130px;" class="text-center">Status</th>
                            <th style="min-width: 170px;" class="text-center">Aksi Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $models = $dataProvider->getModels();
                        $pagination = $dataProvider->getPagination();
                        $startNo = $pagination ? $pagination->offset + 1 : 1;
                        ?>

                        <?php if (empty($models)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <div class="py-4">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3 text-secondary" style="width: 80px; height: 80px;">
                                            <i class="fas fa-clipboard-check fa-3x opacity-50"></i>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Belum Ada Data Santri Pulang</h5>
                                        <p class="text-muted small mb-3">Tidak ditemukan catatan santri pulang pada filter kategori ini.</p>
                                        <?= Html::a('<i class="fas fa-plus me-1"></i> Catat Santri Pulang Sekarang', ['create'], [
                                            'class' => 'btn btn-sm btn-success rounded-pill px-4 py-2 fw-bold shadow-sm'
                                        ]) ?>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($models as $idx => $item): ?>
                                <?php
                                    $santri = $item->santri;
                                    $isSedangPulang = ($item->status === SantriPulang::STATUS_SEDANG_PULANG);
                                    $isTelat = $item->isOverdue();
                                    
                                    // Hitung sisa hari / status batas
                                    $today = strtotime(date('Y-m-d'));
                                    $tglRencana = strtotime($item->tanggal_kembali_rencana);
                                    $diffHari = round(($tglRencana - $today) / 86400);
                                ?>
                                <tr class="<?= $isTelat ? 'bg-danger bg-opacity-10' : '' ?>" style="transition: background 0.15s ease;">
                                    <!-- Nomor Urut -->
                                    <td class="text-center text-muted fw-bold"><?= $startNo + $idx ?></td>
                                    
                                    <!-- No Surat -->
                                    <td>
                                        <a href="<?= Url::to(['view', 'id' => $item->id]) ?>" class="fw-bold text-success text-decoration-none d-flex align-items-center gap-1">
                                            <i class="fas fa-file-invoice text-muted fs-xs"></i>
                                            <?= Html::encode($item->nomor_surat) ?>
                                        </a>
                                        <div class="small text-muted mt-1" style="font-size: 11px;">
                                            <i class="far fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($item->created_at)) ?>
                                        </div>
                                    </td>

                                    <!-- Santri & Asrama -->
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle rounded-circle bg-emerald-gradient text-white d-flex align-items-center justify-content-center me-3 fw-bold flex-shrink-0 shadow-sm" style="width: 42px; height: 42px; font-size: 1rem; background: linear-gradient(135deg, #047857 0%, #10b981 100%);">
                                                <?= strtoupper(substr($santri ? $santri->nama_lengkap : 'S', 0, 1)) ?>
                                            </div>
                                            <div>
                                                <a href="<?= Url::to(['view', 'id' => $item->id]) ?>" class="fw-bold text-dark text-decoration-none hover-primary">
                                                    <?= Html::encode($santri ? $santri->nama_lengkap : 'Santri #' . $item->santri_id) ?>
                                                </a>
                                                <div class="small text-muted" style="font-size: 11.5px;">
                                                    NIS: <span class="fw-semibold text-secondary"><?= Html::encode($santri ? $santri->nis : '-') ?></span>
                                                </div>
                                                <div class="d-flex gap-1 mt-1 flex-wrap">
                                                    <span class="badge bg-light text-dark border px-2 py-0.5" style="font-size: 10.5px; border-radius: 6px;">
                                                        <i class="fas fa-building text-success me-1"></i><?= Html::encode($item->komplek ?: ($santri ? $santri->komplek : 'Komplek Utama')) ?>
                                                    </span>
                                                    <?php if ($item->kamar || ($santri && $santri->kamar)): ?>
                                                        <span class="badge bg-light text-secondary border px-2 py-0.5" style="font-size: 10.5px; border-radius: 6px;">
                                                            Kamar <?= Html::encode($item->kamar ?: $santri->kamar) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Sekolah & Kelas -->
                                    <td>
                                        <?php if ($item->unit || ($santri && $santri->unit)): ?>
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fw-bold mb-1 px-2 py-1" style="font-size: 11px; border-radius: 6px;">
                                                <i class="fas fa-graduation-cap me-1"></i><?= Html::encode($item->unit ? $item->unit->nama_unit : $santri->unit->nama_unit) ?>
                                            </span>
                                            <br>
                                        <?php endif; ?>
                                        <span class="small text-secondary fw-semibold">
                                            Kelas: <?= Html::encode($item->kelas ? $item->kelas->nama_kelas : ($santri && $santri->kelas ? $santri->kelas->nama_kelas : '-')) ?>
                                        </span>
                                    </td>

                                    <!-- Jadwal & Batas Kembali -->
                                    <td>
                                        <div class="small d-flex align-items-center gap-1">
                                            <span class="badge bg-danger bg-opacity-10 text-danger px-1 py-0.5" style="font-size: 10px;">KELUAR</span>
                                            <span class="fw-semibold text-dark"><?= date('d M Y', strtotime($item->tanggal_pulang)) ?></span>
                                            <span class="text-muted">(<?= Html::encode($item->jam_pulang ?: '08:00') ?>)</span>
                                        </div>
                                        <div class="small d-flex align-items-center gap-1 mt-1">
                                            <span class="badge bg-success bg-opacity-10 text-success px-1 py-0.5" style="font-size: 10px;">BATAS</span>
                                            <span class="fw-bold text-dark"><?= date('d M Y', strtotime($item->tanggal_kembali_rencana)) ?></span>
                                            <span class="text-muted">(<?= Html::encode($item->jam_kembali_rencana ?: '17:00') ?>)</span>
                                        </div>
                                        <div class="mt-1">
                                            <?php if ($isSedangPulang): ?>
                                                <?php if ($isTelat): ?>
                                                    <span class="badge bg-danger text-white rounded-pill" style="font-size: 10.5px;">
                                                        <i class="fas fa-exclamation-triangle me-1"></i> Telat <?= $item->getHariTerlambat() ?> Hari
                                                    </span>
                                                <?php elseif ($diffHari == 0): ?>
                                                    <span class="badge bg-warning text-dark rounded-pill" style="font-size: 10.5px;">
                                                        <i class="fas fa-hourglass-half me-1"></i> Batas Hari Ini
                                                    </span>
                                                <?php elseif ($diffHari > 0): ?>
                                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill" style="font-size: 10.5px;">
                                                        Sisa <?= $diffHari ?> Hari
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border rounded-pill" style="font-size: 10.5px;">
                                                    Durasi: <?= $item->getDurasiHari() ?> Hari
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Alasan & Penjemput -->
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-dark border small fw-semibold px-2 py-1 mb-1" style="font-size: 11px; border-radius: 6px;">
                                            <?= Html::encode($item->alasan) ?>
                                        </span>
                                        <?php if (!empty($item->keterangan)): ?>
                                            <div class="small text-muted text-truncate" style="max-width: 200px; font-size: 11.5px;" title="<?= Html::encode($item->keterangan) ?>">
                                                <?= Html::encode($item->keterangan) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="small mt-1 text-dark d-flex align-items-center gap-1">
                                            <i class="fas fa-user-friends text-muted" style="font-size: 11px;"></i>
                                            <span>Penjemput: <b><?= Html::encode($item->nama_penjemput ?: 'Wali') ?></b></span>
                                            <?php if ($item->no_telp_penjemput): ?>
                                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $item->no_telp_penjemput) ?>" target="_blank" class="text-success ms-1" title="Chat WhatsApp">
                                                    <i class="fab fa-whatsapp fs-sm"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Status -->
                                    <td class="text-center">
                                        <?= $item->getStatusBadge() ?>
                                        <?php if ($item->status === SantriPulang::STATUS_SUDAH_KEMBALI || $item->status === SantriPulang::STATUS_TERLAMBAT): ?>
                                            <div class="small text-muted mt-1" style="font-size: 11px;">
                                                <i class="fas fa-calendar-check text-success me-1"></i><?= date('d/m/Y', strtotime($item->tanggal_kembali_aktual)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Aksi Petugas -->
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center align-items-center gap-1 flex-wrap">
                                            <?php if ($isSedangPulang): ?>
                                                <!-- Tombol Cepat Konfirmasi Tiba di Pondok -->
                                                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 py-1 fw-bold shadow-sm" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#modalKembali-<?= $item->id ?>" 
                                                        title="Konfirmasi Santri Sudah Kembali"
                                                        style="font-size: 0.8rem; background: #059669; border-color: #059669;">
                                                    <i class="fas fa-check-circle me-1"></i> Tiba di Pos
                                                </button>
                                                <?php if ($item->getUrlWaPengingat()): ?>
                                                    <!-- Tombol Pengingat WhatsApp -->
                                                    <a href="<?= $item->getUrlWaPengingat() ?>" target="_blank" 
                                                       class="btn btn-sm btn-outline-success rounded-circle" 
                                                       title="Kirim Notifikasi Pengingat WhatsApp ke Wali Santri" 
                                                       style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                                                        <i class="fab fa-whatsapp"></i>
                                                    </a>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <!-- Tombol Cetak Surat -->
                                            <a href="<?= Url::to(['cetak-surat', 'id' => $item->id]) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-circle" title="Cetak Surat Izin Pulang" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-print"></i>
                                            </a>

                                            <!-- Tombol View Detail -->
                                            <a href="<?= Url::to(['view', 'id' => $item->id]) ?>" class="btn btn-sm btn-outline-primary rounded-circle" title="Lihat Detail Lengkap" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-eye"></i>
                                            </a>

                                            <!-- Tombol Edit -->
                                            <a href="<?= Url::to(['update', 'id' => $item->id]) ?>" class="btn btn-sm btn-outline-warning rounded-circle" title="Edit Data" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-pencil-alt"></i>
                                            </a>
                                        </div>

                                        <!-- MODAL KONFIRMASI KEMBALI (BOOTSTRAP 5) -->
                                        <?php if ($isSedangPulang): ?>
                                            <div class="modal fade" id="modalKembali-<?= $item->id ?>" tabindex="-1" aria-labelledby="modalKembaliLabel-<?= $item->id ?>" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered text-start">
                                                    <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                                                        <?= Html::beginForm(['konfirmasi-kembali', 'id' => $item->id], 'post') ?>
                                                        <div class="modal-header border-0 text-white p-4" style="background: linear-gradient(135deg, #022c19 0%, #047857 100%);">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <div class="rounded-circle bg-white bg-opacity-20 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                                                    <i class="fas fa-check-double text-white"></i>
                                                                </div>
                                                                <div>
                                                                    <h5 class="modal-title fw-bold mb-0 text-white" id="modalKembaliLabel-<?= $item->id ?>">
                                                                        Konfirmasi Santri Tiba di Pondok
                                                                    </h5>
                                                                    <small class="text-white text-opacity-75">No. Surat: <?= Html::encode($item->nomor_surat) ?></small>
                                                                </div>
                                                            </div>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body p-4">
                                                            <!-- Santri Card Summary -->
                                                            <div class="card border border-success border-opacity-25 bg-success bg-opacity-10 p-3 mb-3" style="border-radius: 14px;">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center me-3 flex-shrink-0 fw-bold" style="width: 46px; height: 46px; font-size: 1.2rem;">
                                                                        <?= strtoupper(substr($santri ? $santri->nama_lengkap : 'S', 0, 1)) ?>
                                                                    </div>
                                                                    <div>
                                                                        <h6 class="fw-bold mb-0 text-dark"><?= Html::encode($santri ? $santri->nama_lengkap : 'Santri') ?></h6>
                                                                        <span class="small text-muted">NIS: <b><?= Html::encode($santri ? $santri->nis : '-') ?></b> &bull; <?= Html::encode($item->komplek ?: 'Komplek') ?> (Kamar <?= Html::encode($item->kamar ?: '-') ?>)</span>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <div class="row g-3">
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-bold text-secondary">Tanggal Kembali Aktual</label>
                                                                    <input type="date" name="tanggal_kembali_aktual" class="form-control" value="<?= date('Y-m-d') ?>" required style="border-radius: 10px;">
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-bold text-secondary">Jam Tiba di Pos</label>
                                                                    <input type="text" name="jam_kembali_aktual" class="form-control" value="<?= date('H:i') ?>" required style="border-radius: 10px;">
                                                                </div>
                                                                <div class="col-12">
                                                                    <div class="p-3 rounded-3 small <?= $isTelat ? 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' ?>">
                                                                        <div class="d-flex align-items-start gap-2">
                                                                            <i class="fas <?= $isTelat ? 'fa-exclamation-circle' : 'fa-check-circle' ?> mt-1"></i>
                                                                            <div>
                                                                                Batas kembali seharusnya: <b><?= date('d M Y', strtotime($item->tanggal_kembali_rencana)) ?> (<?= Html::encode($item->jam_kembali_rencana ?: '17:00') ?>)</b>.
                                                                                <?php if ($isTelat): ?>
                                                                                    <div class="fw-bold text-danger mt-1">
                                                                                        <i class="fas fa-bell me-1"></i> Santri ini terlambat <?= $item->getHariTerlambat() ?> hari dari jadwal kepulangan!
                                                                                    </div>
                                                                                <?php else: ?>
                                                                                    <div class="fw-semibold mt-1">
                                                                                        Santri kembali tepat waktu sesuai izin.
                                                                                    </div>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-12">
                                                                    <label class="form-label small fw-bold text-secondary">Catatan Kedatangan / Kondisi Santri</label>
                                                                    <textarea name="catatan_kembali" class="form-control" rows="2" placeholder="Catatan kondisi santri, barang bawaan, surat dokter, dll (opsional)..." style="border-radius: 10px;"></textarea>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light border-0 p-3">
                                                            <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-success fw-bold rounded-pill px-4" style="background: #047857; border-color: #047857;">
                                                                <i class="fas fa-check me-1"></i> Simpan Kedatangan
                                                            </button>
                                                        </div>
                                                        <?= Html::endForm() ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- FOOTER PAGINASI MODERN -->
            <div class="p-3 p-md-4 border-top border-light d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="small text-muted">
                    Menampilkan <b><?= count($models) ?></b> dari total <b><?= $dataProvider->getTotalCount() ?></b> catatan perizinan santri.
                </div>
                <div>
                    <?= \yii\widgets\LinkPager::widget([
                        'pagination' => $dataProvider->getPagination(),
                        'options' => ['class' => 'pagination pagination-sm m-0 gap-1'],
                        'linkContainerOptions' => ['class' => 'page-item'],
                        'linkOptions' => ['class' => 'page-link rounded-circle d-flex align-items-center justify-content-center', 'style' => 'width: 32px; height: 32px; border-radius: 50% !important;'],
                        'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link rounded-circle d-flex align-items-center justify-content-center', 'style' => 'width: 32px; height: 32px; border-radius: 50% !important;'],
                    ]) ?>
                </div>
            </div>

            <?php Pjax::end(); ?>
        </div>
    </div>
</div>

<style>
/* Modern styling tokens */
.hover-scale {
    transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease;
}
.hover-scale:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12) !important;
}

.kpi-card {
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid #f1f5f9 !important;
    position: relative;
    overflow: hidden;
}
.kpi-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px -6px rgba(2, 44, 25, 0.12) !important;
    border-color: #cbd5e1 !important;
}
.kpi-active {
    border-width: 2px !important;
    background: #f8fafc !important;
}

/* Filter Pill styling */
.filter-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.4rem 0.9rem;
    font-size: 0.82rem;
    font-weight: 600;
    color: #475569;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 50px;
    text-decoration: none;
    transition: all 0.2s ease;
}
.filter-pill:hover {
    color: #0f172a;
    background: #e2e8f0;
}
.filter-pill.active-emerald {
    background: #047857;
    color: #ffffff;
    border-color: #047857;
    box-shadow: 0 4px 12px rgba(4, 120, 87, 0.25);
}
.filter-pill.active-amber {
    background: #f59e0b;
    color: #1e293b;
    border-color: #f59e0b;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.25);
}
.filter-pill.active-sky {
    background: #0284c7;
    color: #ffffff;
    border-color: #0284c7;
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
}
.filter-pill.active-rose {
    background: #e11d48;
    color: #ffffff;
    border-color: #e11d48;
    box-shadow: 0 4px 12px rgba(225, 29, 72, 0.25);
}
.filter-pill.active-neutral {
    background: #475569;
    color: #ffffff;
    border-color: #475569;
}

.hover-primary:hover {
    color: #047857 !important;
}

.fs-xs {
    font-size: 0.75rem;
}
.fs-sm {
    font-size: 0.85rem;
}
</style>
