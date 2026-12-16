<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\SantriPulang;

/* @var $this yii\web\View */
/* @var $today string */
/* @var $weekAgo string */
/* @var $totalSedangPulang int */
/* @var $totalTerlambat int */
/* @var $kembaliHariIni int */
/* @var $santriPulangList array */
/* @var $komplekPulang array */
/* @var $bolosHariIni array */
/* @var $totalBolosHariIni int */
/* @var $rekapPekan array */
/* @var $topBolosSantri array */
/* @var $pelanggaranTerbaru array */
/* @var $totalPelanggaranPekanIni int */

$this->title = 'Dashboard Pusat Keamanan & Kamtib';
$this->params['subtitle'] = 'Pos Keamanan • Monitoring Perizinan Pulang, Absensi & Kedisiplinan Santri';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="dashboard-keamanan pb-5">

    <!-- 🌟 1. HERO BANNER PUSAT KEAMANAN 🌟 -->
    <div class="card border-0 shadow-sm mb-4 overflow-hidden" 
         style="background: linear-gradient(135deg, #022c19 0%, #064e3b 50%, #047857 100%); border-radius: 20px; color: #ffffff;">
        <div class="card-body p-4 p-md-4.5 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="badge px-3 py-1 text-uppercase fw-bold rounded-pill" 
                          style="background: rgba(167, 243, 208, 0.2); border: 1px solid rgba(167, 243, 208, 0.4); color: #a7f3d0; font-size: 11px;">
                        <i class="fas fa-shield-halved me-1"></i> Pos Komando Kamtib Aktif
                    </span>
                    <span class="badge bg-warning text-dark px-2.5 py-1 rounded-pill fw-bold" style="font-size: 11px;">
                        <i class="far fa-calendar-alt me-1"></i> <?= date('d F Y') ?>
                    </span>
                </div>
                <h3 class="fw-bold text-white mb-1" style="letter-spacing: -0.01em;">
                    Pusat Komando Keamanan & Ketertiban (Kamtib)
                </h3>
                <p class="text-white text-opacity-80 m-0" style="font-size: 0.95rem;">
                    Monitoring real-time santri pulang, kepatuhan batas waktu, santri membolos, dan rekam takzir kedisiplinan.
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <?= Html::a('<i class="fas fa-plus-circle me-1.5"></i> Catat Izin Pulang', ['create'], [
                    'class' => 'btn btn-light fw-bold rounded-pill px-3.5 py-2.5 shadow-sm text-success',
                    'style' => 'font-size: 0.9rem;'
                ]) ?>
                <?= Html::a('<i class="fas fa-gavel me-1.5"></i> Catat Pelanggaran', ['/pelanggaran-santri/create'], [
                    'class' => 'btn btn-danger fw-bold rounded-pill px-3.5 py-2.5 shadow-sm text-white',
                    'style' => 'font-size: 0.9rem;'
                ]) ?>
                <?= Html::a('<i class="fas fa-calendar-week me-1.5"></i> Rekap Bolos Mingguan', ['rekap-bolos'], [
                    'class' => 'btn btn-outline-light rounded-pill px-3 py-2.5 fw-semibold small'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- 🌟 2. 5 BENTO KPI METRICS REAL-TIME 🌟 -->
    <div class="row g-3 g-md-4 mb-4">
        <!-- Sedang Pulang -->
        <div class="col-6 col-lg-2-4 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 h-100 border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size: 11px;">Sedang Pulang</span>
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-home small"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-0"><?= number_format($totalSedangPulang) ?></h3>
                <small class="text-muted" style="font-size: 11.5px;">Santri di luar pondok</small>
            </div>
        </div>

        <!-- Terlambat Kembali -->
        <div class="col-6 col-lg-2-4 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 h-100 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size: 11px;">Terlambat</span>
                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-exclamation-triangle small"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-danger mb-0"><?= number_format($totalTerlambat) ?></h3>
                <small class="text-muted" style="font-size: 11.5px;">Melewati batas waktu</small>
            </div>
        </div>

        <!-- Harus Kembali Hari Ini -->
        <div class="col-6 col-lg-2-4 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 h-100 border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size: 11px;">Kembali Hari Ini</span>
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-calendar-check small"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-primary mb-0"><?= number_format($kembaliHariIni) ?></h3>
                <small class="text-muted" style="font-size: 11.5px;">Batas waktu hari ini</small>
            </div>
        </div>

        <!-- Bolos Hari Ini -->
        <div class="col-6 col-lg-2-4 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 h-100 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size: 11px;">Bolos Hari Ini</span>
                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-user-slash small"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-danger mb-0"><?= number_format($totalBolosHariIni) ?></h3>
                <small class="text-muted" style="font-size: 11.5px;">Alpa sesi hari ini</small>
            </div>
        </div>

        <!-- Pelanggaran Pekan Ini -->
        <div class="col-12 col-lg-2-4 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 h-100 border-start border-4 border-success">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size: 11px;">Pelanggaran Pekan</span>
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-clipboard-list small"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-success mb-0"><?= number_format($totalPelanggaranPekanIni) ?></h3>
                <small class="text-muted" style="font-size: 11.5px;">Catatan 7 hari terakhir</small>
            </div>
        </div>
    </div>

    <!-- 🌟 3. SECTION UTAMA (ROW G-4): SANTRI PULANG & TENGGAT WAKTU 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
        <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="fas fa-person-walking-luggage text-success"></i>
                    <span>Monitoring Santri Sedang Pulang & Tenggat Waktu</span>
                </h5>
                <small class="text-muted">Daftar santri yang saat ini berada di luar pondok beserta batas jam kedatangan</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?= Html::a('Lihat Semua Izin <i class="fas fa-arrow-right ms-1"></i>', ['index'], [
                    'class' => 'btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold small'
                ]) ?>
            </div>
        </div>

        <!-- Info Komplek Breakdown Badges -->
        <?php if (!empty($komplekPulang)): ?>
            <div class="bg-light-subtle px-4 py-2.5 border-bottom d-flex align-items-center gap-2 flex-wrap" style="font-size: 12.5px;">
                <span class="text-secondary fw-bold"><i class="fas fa-building text-success me-1"></i> Sebaran Komplek Santri Pulang:</span>
                <?php foreach ($komplekPulang as $kp): ?>
                    <span class="badge bg-white text-dark border px-2.5 py-1 rounded-pill shadow-xs">
                        <?= Html::encode($kp['komplek']) ?>: <b class="text-success ms-1"><?= $kp['total'] ?></b>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                    <thead class="bg-light text-secondary border-bottom border-light">
                        <tr>
                            <th class="ps-4 py-3">Santri</th>
                            <th class="py-3">Asal Komplek & Kamar</th>
                            <th class="py-3">Waktu Keluar</th>
                            <th class="py-3">Tenggat Waktu Kembali</th>
                            <th class="py-3 text-center">Status Tenggat</th>
                            <th class="pe-4 py-3 text-end">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($santriPulangList)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-check-circle fa-3x text-success mb-2 opacity-50"></i>
                                    <div class="fw-bold">Alhamdulillah, Tidak Ada Santri yang Sedang Pulang</div>
                                    <small class="text-muted">Seluruh santri berada di pondok pesantren.</small>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($santriPulangList as $item): 
                                $santri = $item->santri;
                                $isOverdue = $item->isOverdue();
                                $hariTelat = $isOverdue ? $item->getHariTerlambat() : 0;
                            ?>
                                <tr class="<?= $isOverdue ? 'table-danger-subtle' : '' ?>">
                                    <!-- Santri -->
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="rounded-circle bg-success bg-opacity-10 text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0" 
                                                 style="width: 38px; height: 38px;">
                                                <?= strtoupper(substr($santri ? $santri->nama_lengkap : 'S', 0, 1)) ?>
                                            </div>
                                            <div>
                                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 13.5px;">
                                                    <?= Html::encode($santri ? $santri->nama_lengkap : '-') ?>
                                                </h6>
                                                <small class="text-muted" style="font-size: 11.5px;">
                                                    NIS: <b><?= Html::encode($santri ? $santri->nis : '-') ?></b>
                                                </small>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Asal Komplek & Kamar -->
                                    <td class="py-3">
                                        <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill fw-semibold">
                                            <i class="fas fa-building text-primary me-1"></i> <?= Html::encode($item->komplek ?: 'Komplek Utama') ?>
                                        </span>
                                        <span class="small text-muted d-block mt-0.5" style="font-size: 11.5px;">
                                            Kamar: <b><?= Html::encode($item->kamar ?: '-') ?></b>
                                        </span>
                                    </td>

                                    <!-- Waktu Keluar -->
                                    <td class="py-3">
                                        <div class="text-dark small fw-semibold">
                                            <i class="far fa-calendar-alt text-muted me-1"></i> <?= date('d M Y', strtotime($item->tanggal_pulang)) ?>
                                        </div>
                                        <small class="text-muted" style="font-size: 11px;">
                                            Pukul <?= Html::encode($item->jam_pulang ?: '-') ?> WIB
                                        </small>
                                    </td>

                                    <!-- Tenggat Waktu Kembali -->
                                    <td class="py-3">
                                        <div class="fw-bold <?= $isOverdue ? 'text-danger' : 'text-dark' ?>" style="font-size: 13px;">
                                            <i class="fas fa-flag-checkered me-1 <?= $isOverdue ? 'text-danger' : 'text-success' ?>"></i> 
                                            <?= date('d M Y', strtotime($item->tanggal_kembali_rencana)) ?>
                                        </div>
                                        <small class="text-muted" style="font-size: 11px;">
                                            Batas jam: <b><?= Html::encode($item->jam_kembali_rencana ?: '17:00') ?> WIB</b>
                                        </small>
                                    </td>

                                    <!-- Status Tenggat -->
                                    <td class="py-3 text-center">
                                        <?php if ($isOverdue): ?>
                                            <span class="badge bg-danger shadow-xs px-2.5 py-1 rounded-pill">
                                                <i class="fas fa-exclamation-triangle me-1"></i> TERLAMBAT (<?= $hariTelat ?> Hari)
                                            </span>
                                        <?php elseif ($item->tanggal_kembali_rencana === date('Y-m-d')): ?>
                                            <span class="badge bg-warning text-dark shadow-xs px-2.5 py-1 rounded-pill">
                                                <i class="fas fa-clock me-1"></i> Harus Tiba Hari Ini
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill">
                                                <i class="fas fa-hourglass-half me-1"></i> Sisa <?= $item->getDurasiHari() ?> Hari
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Aksi Cepat -->
                                    <td class="pe-4 py-3 text-end">
                                        <div class="btn-group btn-group-sm shadow-xs">
                                            <?php if ($item->getUrlWaPengingat()): ?>
                                                <a href="<?= $item->getUrlWaPengingat() ?>" target="_blank" 
                                                   class="btn btn-outline-success" title="Kirim WA Pengingat ke Wali">
                                                    <i class="fab fa-whatsapp"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?= Html::a('<i class="fas fa-sign-in-alt me-1"></i> Tiba', ['view', 'id' => $item->id], [
                                                'class' => 'btn btn-outline-primary fw-bold',
                                                'title' => 'Konfirmasi Santri Sudah Kembali'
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

    <!-- 🌟 4. ROW G-4: SANTRI MEMBOLOS HARI INI & REKAP MINGGUAN 🌟 -->
    <div class="row g-4 mb-4">
        
        <!-- ============================================== -->
        <!-- 🔴 KIRI (col-lg-7): SANTRI MEMBOLOS HARI INI   -->
        <!-- ============================================== -->
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="fas fa-user-xmark text-danger"></i>
                            <span>Santri Membolos Hari Ini (<?= date('d M Y') ?>)</span>
                        </h5>
                        <small class="text-muted">Siapa saja yang membolos hari ini, jenis sesi & asal komplek asrama</small>
                    </div>
                    <span class="badge bg-danger text-white rounded-pill px-2.5 py-1">
                        <?= count($bolosHariIni) ?> Santri
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="bg-light text-secondary border-bottom border-light sticky-top">
                                <tr>
                                    <th class="ps-4 py-2.5">Santri</th>
                                    <th class="py-2.5">Asal Komplek</th>
                                    <th class="py-2.5">Sesi yang Ditinggalkan (Bolos)</th>
                                    <th class="pe-4 py-2.5 text-end">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($bolosHariIni)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="fas fa-check-circle fa-3x text-success mb-2 opacity-50"></i>
                                            <div class="fw-bold text-dark">Alhamdulillah, Nihil Bolos Hari Ini</div>
                                            <small class="text-muted">Semua santri tertib mengikuti kegiatan pondok hari ini.</small>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($bolosHariIni as $b): 
                                        $kat = $b['kategori'] ?: 'Kegiatan';
                                        $badgeKat = 'bg-secondary';
                                        if ($kat === 'Jamaah') $badgeKat = 'bg-primary';
                                        elseif ($kat === 'Pesantren') $badgeKat = 'bg-success';
                                        elseif ($kat === 'Akademik') $badgeKat = 'bg-info text-dark';
                                    ?>
                                        <tr>
                                            <td class="ps-4 py-3">
                                                <div class="fw-bold text-dark"><?= Html::encode($b['nama_lengkap']) ?></div>
                                                <small class="text-muted" style="font-size: 11px;">NIS: <?= Html::encode($b['nis']) ?></small>
                                            </td>
                                            <td class="py-3">
                                                <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                                    <i class="fas fa-building text-danger me-1"></i> <?= Html::encode($b['komplek'] ?: 'Komplek Utama') ?>
                                                </span>
                                                <span class="text-muted small d-block" style="font-size: 11px;">Kmr <?= Html::encode($b['kamar'] ?: '-') ?></span>
                                            </td>
                                            <td class="py-3">
                                                <span class="badge <?= $badgeKat ?> px-2 py-0.5 rounded-pill mb-1" style="font-size: 10px;">
                                                    <?= Html::encode($kat) ?>
                                                </span>
                                                <div class="fw-bold text-dark" style="font-size: 12.5px;">
                                                    <?= Html::encode($b['nama_sesi'] ?: 'Sesi Kegiatan') ?>
                                                </div>
                                                <small class="text-muted" style="font-size: 11px;">
                                                    <i class="far fa-clock me-1"></i> <?= Html::encode($b['waktu_mulai'] ?: '-') ?>
                                                </small>
                                            </td>
                                            <td class="pe-4 py-3 text-end">
                                                <?= Html::a('<i class="fas fa-gavel me-1"></i> Takzir', ['/pelanggaran-santri/create', 'santri_id' => $b['santri_id'], 'kategori' => ($kat === 'Jamaah' ? 'Ibadah & Sholat Jamaah' : 'Pengajian & Madrasah'), 'judul' => 'Membolos ' . ($b['nama_sesi'] ?: 'Kegiatan')], [
                                                    'class' => 'btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 fw-bold shadow-xs',
                                                    'style' => 'font-size: 11.5px;',
                                                    'title' => 'Catat Pelanggaran & Berikan Takzir'
                                                ]) ?>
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

        <!-- ============================================== -->
        <!-- 🟢 KANAN (col-lg-5): REKAP PEKAN INI (MENGAJI & JAMAAH) -->
        <!-- ============================================== -->
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="fas fa-chart-pie text-warning"></i>
                            <span>Rekap Bolos Mengaji & Jamaah</span>
                        </h5>
                        <small class="text-muted">Ringkasan kedisiplinan 7 hari terakhir</small>
                    </div>
                    <?= Html::a('Lengkap <i class="fas fa-arrow-right ms-1"></i>', ['rekap-bolos'], [
                        'class' => 'btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5 small'
                    ]) ?>
                </div>

                <div class="card-body p-4">
                    <!-- 2 Kotak Mini Summary (High Contrast & Clear Visibility) -->
                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <div class="p-3.5 rounded-3 text-center shadow-xs" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 1.5px solid #86efac;">
                                <div class="d-flex align-items-center justify-content-center gap-1.5 mb-1">
                                    <i class="fas fa-book-quran" style="color: #15803d; font-size: 14px;"></i>
                                    <span class="fw-bold" style="color: #14532d; font-size: 12.5px;">Bolos Mengaji (Kitab)</span>
                                </div>
                                <div class="fw-black my-1" style="font-size: 34px; line-height: 1.1; font-weight: 900; color: #166534;">
                                    <?= number_format($rekapPekan['bolos_ngaji'] ?? 0) ?>
                                </div>
                                <span class="badge rounded-pill fw-bold" style="background-color: #ffffff; color: #15803d; font-size: 11px; border: 1px solid #bbf7d0; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                    <i class="fas fa-calendar-week me-1 opacity-75"></i>Kejadian pekan ini
                                </span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3.5 rounded-3 text-center shadow-xs" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border: 1.5px solid #93c5fd;">
                                <div class="d-flex align-items-center justify-content-center gap-1.5 mb-1">
                                    <i class="fas fa-mosque" style="color: #1d4ed8; font-size: 14px;"></i>
                                    <span class="fw-bold" style="color: #1e3a8a; font-size: 12.5px;">Bolos Sholat Jamaah</span>
                                </div>
                                <div class="fw-black my-1" style="font-size: 34px; line-height: 1.1; font-weight: 900; color: #1e40af;">
                                    <?= number_format($rekapPekan['bolos_jamaah'] ?? 0) ?>
                                </div>
                                <span class="badge rounded-pill fw-bold" style="background-color: #ffffff; color: #1d4ed8; font-size: 11px; border: 1px solid #bfdbfe; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                    <i class="fas fa-calendar-week me-1 opacity-75"></i>Kejadian pekan ini
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Top 5 Santri Sering Bolos -->
                    <h6 class="fw-bold text-dark mb-2.5 d-flex align-items-center justify-content-between" style="font-size: 13px;">
                        <span><i class="fas fa-list-ol text-danger me-1.5"></i> Santri Terbanyak Alpa Pekan Ini:</span>
                        <span class="badge bg-light text-secondary border">Top 5</span>
                    </h6>

                    <?php if (empty($topBolosSantri)): ?>
                        <div class="p-4 text-center text-muted small bg-light rounded-3">
                            <i class="fas fa-award fa-2x text-warning mb-1 opacity-50"></i>
                            <div>Alhamdulillah, tingkat kehadiran sangat baik pekan ini.</div>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush border rounded-3 overflow-hidden">
                            <?php foreach ($topBolosSantri as $idx => $ts): ?>
                                <div class="list-group-item d-flex align-items-center justify-content-between p-2.5">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-light text-dark fw-bold d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 12px;">
                                            <?= $idx + 1 ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark small"><?= Html::encode($ts['nama_lengkap']) ?></div>
                                            <small class="text-muted" style="font-size: 11px;">
                                                <?= Html::encode($ts['komplek']) ?> &bull; Ngaji: <b><?= $ts['bolos_ngaji'] ?></b>, Jamaah: <b><?= $ts['bolos_jamaah'] ?></b>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-danger rounded-pill px-2 py-1" style="font-size: 11px;">
                                            <?= $ts['total_bolos'] ?>x Alpa
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="mt-3 text-center">
                        <?= Html::a('<i class="fas fa-print me-1"></i> Cetak Rekapan Kedisiplinan Mingguan', ['cetak-rekap-bolos'], [
                            'class' => 'btn btn-outline-dark btn-sm rounded-pill px-3 py-1.5 fw-semibold',
                            'target' => '_blank'
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- 🌟 5. CATATAN PELANGGARAN TERBARU 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex align-items-center justify-content-between">
            <div>
                <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="fas fa-gavel text-danger"></i>
                    <span>Catatan Pelanggaran & Takzir Terbaru</span>
                </h5>
                <small class="text-muted">5 catatan pelanggaran terakhir yang dimasukkan oleh petugas kamtib</small>
            </div>
            <?= Html::a('Lihat Buku Pelanggaran <i class="fas fa-arrow-right ms-1"></i>', ['/pelanggaran-santri/index'], [
                'class' => 'btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold small'
            ]) ?>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                    <thead class="bg-light text-secondary border-bottom border-light">
                        <tr>
                            <th class="ps-4 py-3">No. Register</th>
                            <th class="py-3">Santri</th>
                            <th class="py-3">Bentuk Pelanggaran</th>
                            <th class="py-3 text-center">Tingkat & Poin</th>
                            <th class="py-3">Sanksi Takzir</th>
                            <th class="pe-4 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pelanggaranTerbaru)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Belum ada catatan pelanggaran yang diinput.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pelanggaranTerbaru as $p): ?>
                                <tr>
                                    <td class="ps-4 py-3 font-monospace fw-bold text-dark" style="font-size: 12px;">
                                        <?= Html::encode($p->nomor_pelanggaran) ?>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-bold text-dark"><?= Html::encode($p->santri ? $p->santri->nama_lengkap : '-') ?></div>
                                        <small class="text-muted" style="font-size: 11px;">Komplek: <?= Html::encode($p->komplek ?: '-') ?></small>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-bold text-dark"><?= Html::encode($p->judul_pelanggaran) ?></div>
                                        <small class="text-muted"><?= Html::encode($p->kategori_pelanggaran) ?></small>
                                    </td>
                                    <td class="py-3 text-center">
                                        <?= $p->getTingkatBadge() ?>
                                    </td>
                                    <td class="py-3">
                                        <div class="small text-truncate" style="max-width: 250px;">
                                            <?= Html::encode($p->tindakan_hukuman ?: 'Belum ditentukan') ?>
                                        </div>
                                    </td>
                                    <td class="pe-4 py-3 text-center">
                                        <?= $p->getStatusBadge() ?>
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

<style>
@media (min-width: 992px) {
    .col-lg-2-4 {
        flex: 0 0 auto;
        width: 20%;
    }
}
.table-danger-subtle {
    background-color: rgba(254, 242, 242, 0.6) !important;
}
</style>
