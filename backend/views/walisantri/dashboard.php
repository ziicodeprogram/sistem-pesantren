<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

$isSantriOnly = (Yii::$app->user->identity instanceof \common\models\User) && Yii::$app->user->identity->isSantriOnly();
$this->title = $isSantriOnly ? 'Portal Santri' : 'Portal Monitoring Wali Santri';
$this->params['breadcrumbs'][] = $this->title;

$this->registerCss("
@media (min-width: 768px) {
    .wali-table-scroll {
        max-height: 400px;
        overflow: auto;
    }
}
");

$kelasMadin = \common\models\Kelas::findOne($santri->kelas_madin_id);
$namaKelasMadin = $kelasMadin ? $kelasMadin->nama_kelas : 'Belum Ada';
$daftarAnak = $daftarAnak ?? [];
$totalPengeluaranHariIni = isset($totalPengeluaranHariIni) ? (int)$totalPengeluaranHariIni : (int)$santri->getTotalPengeluaranHariIni();
$sisaLimitHariIni = array_key_exists('sisaLimitHariIni', get_defined_vars()) ? $sisaLimitHariIni : $santri->getSisaLimitHariIni();
$riwayatPelanggaran = $riwayatPelanggaran ?? [];
$totalPoinPelanggaran = (int)($totalPoinPelanggaran ?? 0);
$riwayatSakit = $riwayatSakit ?? [];
$riwayatIzinPulang = $riwayatIzinPulang ?? [];
$riwayatTahfidz = $riwayatTahfidz ?? [];
$brand = $brand ?? \common\models\User::getPesantrenBrand();
$waKamtib = $waKamtib ?? '';
$hasPin = !empty($santri->pin_transaksi);

// =========================================================
// RUMUS BOBOT ADALAH KUNCI
// =========================================================
$totalSesiFormal = $fHadir + $fSakit + $fIzin + $fAlpha;
$persenFormal = ($totalSesiFormal > 0) ? round((($fHadir + $fSakit + ($fIzin * 0.5)) / $totalSesiFormal) * 100) : 100;

$totalSesiMadin = $mHadir + $mSakit + $mIzin + $mAlpha;
$persenMadin = ($totalSesiMadin > 0) ? round((($mHadir + $mSakit + ($mIzin * 0.5)) / $totalSesiMadin) * 100) : 100;

$dapatkanWarnaProgress = function($persen) {
    if ($persen >= 90) return 'bg-success';
    if ($persen >= 75) return 'bg-warning';
    return 'bg-danger';
};
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7"></script>

<div class="walisantri-dashboard pb-4">

    <?php if (count($daftarAnak) > 1): ?>
        <!-- 👨‍👩‍👧‍👦 MULTI-CHILD SWITCHER BAR 👨‍👩‍👧‍👦 -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #f8fafc 0%, #ecfdf5 100%); border: 1px solid #d1fae5 !important;">
            <div class="card-body p-3 d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success rounded-pill px-3 py-2 shadow-sm">
                        <i class="fas fa-users me-1" aria-hidden="true"></i> <?= count($daftarAnak) ?> Putra/Putri Terdaftar
                    </span>
                    <small class="text-muted fw-semibold">Pilih santri yang ingin dipantau:</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($daftarAnak as $anak): ?>
                        <?php $isActiveChild = ((int)$anak->id === (int)$santri->id); ?>
                        <a href="<?= Url::to(['walisantri/dashboard', 'santri_id' => $anak->id]) ?>"
                           class="btn btn-sm rounded-pill px-3 py-2 fw-bold shadow-sm d-inline-flex align-items-center gap-2 <?= $isActiveChild ? 'btn-success text-white' : 'btn-white bg-white text-dark border' ?>"
                           style="min-height: 38px;">
                            <i class="fas <?= $isActiveChild ? 'fa-check-circle' : 'fa-user-graduate text-success' ?>" aria-hidden="true"></i>
                            <span><?= Html::encode($anak->nama_lengkap) ?></span>
                            <span class="badge <?= $isActiveChild ? 'bg-white text-success' : 'bg-light text-muted' ?>" style="font-size: 10px;"><?= Html::encode($anak->nis) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- 🔔 NOTIFIKASI PEMBAYARAN MENJELANG / LEWAT JATUH TEMPO 🔔 -->
    <?php if (!empty($prioritasData) && $prioritasData['count'] > 0): ?>
        <div class="alert alert-warning shadow-sm border-0 mb-4 p-3 d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-3 position-relative" style="border-radius: 16px; background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 6px solid #f59e0b !important;">
            <div class="d-flex align-items-start align-items-sm-center" style="min-inline-size: 0;">
                <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm flex-shrink-0" style="width: 44px; height: 44px;">
                    <i class="fas fa-bell fa-lg text-dark" aria-hidden="true"></i>
                </div>
                <div style="min-inline-size: 0;">
                    <h6 class="fw-bold text-dark mb-1">
                        <i class="fas fa-exclamation-triangle text-danger me-1" aria-hidden="true"></i> Notifikasi Tagihan: <?= $prioritasData['count'] ?> Tagihan Menjelang / Lewat Jatuh Tempo!
                    </h6>
                    <div class="text-secondary small d-flex flex-wrap align-items-center gap-1">
                        <?php if ($prioritasData['overdueCount'] > 0): ?>
                            <span class="badge bg-danger text-white shadow-sm"><i class="fas fa-times-circle me-1" aria-hidden="true"></i> <?= $prioritasData['overdueCount'] ?> Lewat Tempo</span>
                        <?php endif; ?>
                        <?php if ($prioritasData['dueSoonCount'] > 0): ?>
                            <span class="badge bg-warning text-dark shadow-sm"><i class="fas fa-clock me-1" aria-hidden="true"></i> <?= $prioritasData['dueSoonCount'] ?> Mendekati Tempo (≤ 7 Hari)</span>
                        <?php endif; ?>
                        <span>Total tagihan: <strong class="text-danger">Rp <?= number_format($prioritasData['totalNominal'], 0, ',', '.') ?></strong></span>
                    </div>
                </div>
            </div>
            <div class="flex-shrink-0">
                <a href="<?= Url::to(['tagihan/portal-wali', 'id' => $santri->id, 'santri_id' => $santri->id]) ?>" class="btn btn-sm btn-danger fw-bold rounded-pill px-4 py-2 shadow-sm text-nowrap w-100 w-md-auto d-inline-flex align-items-center justify-content-center" style="font-size: 13px; min-height: 44px;">
                    <i class="fas fa-credit-card me-2" aria-hidden="true"></i> Lunasi Sekarang
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- 🔔 NOTIFIKASI STATUS IZIN PULANG SANTRI (KAMTIB) 🔔 -->
    <?php if (!empty($izinPulangAktif)): ?>
        <?php
            $isTelat = $izinPulangAktif->isOverdue();
            $isHariIni = ($izinPulangAktif->tanggal_kembali_rencana === date('Y-m-d'));
            $sisaHari = max(0, round((strtotime($izinPulangAktif->tanggal_kembali_rencana) - strtotime(date('Y-m-d'))) / 86400));
            $hariTelat = $izinPulangAktif->getHariTerlambat();
        ?>
        <div class="alert shadow-sm border-0 mb-4 p-3 d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-3 position-relative" 
             style="border-radius: 16px; 
                    background: <?= $isTelat ? 'linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%)' : ($isHariIni ? 'linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%)' : 'linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%)') ?>; 
                    border-left: 6px solid <?= $isTelat ? '#dc2626' : ($isHariIni ? '#f59e0b' : '#059669') ?> !important;">
            <div class="d-flex align-items-start align-items-sm-center" style="min-inline-size: 0;">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm flex-shrink-0 <?= $isTelat ? 'bg-danger text-white' : ($isHariIni ? 'bg-warning text-dark' : 'bg-success text-white') ?>" style="width: 46px; height: 46px; font-size: 1.25rem;">
                    <i class="fas <?= $isTelat ? 'fa-exclamation-triangle' : ($isHariIni ? 'fa-clock' : 'fa-home') ?>" aria-hidden="true"></i>
                </div>
                <div style="min-inline-size: 0;">
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <span class="badge <?= $isTelat ? 'bg-danger' : ($isHariIni ? 'bg-warning text-dark' : 'bg-success') ?> px-2 py-1 small rounded-pill shadow-sm">
                            <i class="fas fa-door-open me-1" aria-hidden="true"></i> Status: Sedang Izin Pulang
                        </span>
                        <span class="small text-muted fw-bold text-break">No. Surat: <?= Html::encode($izinPulangAktif->nomor_surat) ?></span>
                    </div>

                    <h6 class="fw-bold text-dark mb-1">
                        <?php if ($isTelat): ?>
                            <span class="text-danger"><i class="fas fa-bell me-1" aria-hidden="true"></i> Perhatian: Ananda Tercatat Terlambat Kembali <?= $hariTelat ?> Hari!</span>
                        <?php elseif ($isHariIni): ?>
                            <span class="text-warning-emphasis"><i class="fas fa-hourglass-half me-1" aria-hidden="true"></i> Pengingat: Hari Ini Batas Waktu Ananda Kembali ke Pondok!</span>
                        <?php else: ?>
                            <span class="text-success"><i class="fas fa-info-circle me-1" aria-hidden="true"></i> Ananda Sedang Dalam Masa Izin Pulang (Tersisa <?= $sisaHari ?> Hari Lagi)</span>
                        <?php endif; ?>
                    </h6>

                    <div class="text-secondary small">
                        Batas waktu kembali ke pondok: 
                        <b class="text-dark"><?= date('d F Y', strtotime($izinPulangAktif->tanggal_kembali_rencana)) ?></b>, 
                        pukul <b class="text-dark"><?= Html::encode($izinPulangAktif->jam_kembali_rencana ?: '17:00') ?> WIB</b>.
                        <span class="d-block mt-1 text-muted">
                            Keperluan: <i><?= Html::encode($izinPulangAktif->alasan) ?></i>. Harap pastikan ananda membawa Surat Izin Pulang saat melapor kembali ke Pos Keamanan.
                        </span>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 align-items-center flex-wrap flex-shrink-0">
                <?php if ($waKamtib !== ''): ?>
                    <a href="https://wa.me/<?= Html::encode($waKamtib) ?>?text=<?= urlencode("Assalamu'alaikum Wr. Wb. Kami orang tua/wali dari santri " . $santri->nama_lengkap . " (No. Surat: " . $izinPulangAktif->nomor_surat . "), ingin mengonfirmasi terkait jadwal kepulangan santri ke " . ($brand['full'] ?? 'pondok pesantren') . ".") ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success fw-bold rounded-pill px-3 py-2 shadow-sm text-nowrap w-100 w-md-auto d-inline-flex align-items-center justify-content-center" style="min-height: 44px;">
                        <i class="fab fa-whatsapp me-2" aria-hidden="true"></i> Hubungi Pos Kamtib
                    </a>
                <?php else: ?>
                    <a href="<?= Url::to(['chat/index']) ?>" class="btn btn-sm btn-success fw-bold rounded-pill px-3 py-2 shadow-sm text-nowrap w-100 w-md-auto d-inline-flex align-items-center justify-content-center" style="min-height: 44px;">
                        <i class="fas fa-comments me-2" aria-hidden="true"></i> Hubungi Pengurus
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 🌟 1. PROFIL SANTRI & TOMBOL MENU 🌟 -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
        <div class="p-3 p-md-4 d-flex align-items-center gap-3" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%, #053b20 100%); border-bottom: 3px solid #f59e0b;">
            <?php if ($santri->foto): ?>
                <?= Html::img('@web/uploads/santri/' . $santri->foto, ['class' => 'rounded-circle shadow-sm flex-shrink-0 wali-hero-avatar', 'alt' => 'Foto ' . Html::encode($santri->nama_lengkap), 'style' => 'width: 64px; height: 64px; object-fit: cover; border: 2px solid #ffffff;']) ?>
            <?php else: ?>
                <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center bg-white flex-shrink-0 wali-hero-avatar" style="width: 64px; height: 64px; border: 2px solid #ffffff;">
                    <i class="fas fa-user-graduate text-success" style="font-size: 28px;" aria-hidden="true"></i>
                </div>
            <?php endif; ?>
            <div class="text-white" style="min-inline-size: 0;">
                <span class="badge mb-1 px-2 py-1" style="background: rgba(245, 158, 11, 0.25); color: #fbbf24; font-size: 0.72rem; letter-spacing: 0.05em; text-transform: uppercase; font-weight: 600; border: 1px solid rgba(245, 158, 11, 0.4);">
                    <i class="fas fa-id-badge me-1" aria-hidden="true"></i> Data Santri
                </span>
                <h4 class="mb-1 fw-bold text-white text-break" style="color: #ffffff !important; letter-spacing: -0.01em; font-size: clamp(1.05rem, 4vw, 1.35rem); text-shadow: 0 1px 2px rgba(0,0,0,0.3);"><?= Html::encode($santri->nama_lengkap) ?></h4>
                <div style="color: rgba(255, 255, 255, 0.9) !important; font-size: 0.85rem;">
                    <i class="fas fa-id-card me-1 text-warning" aria-hidden="true"></i> NIS: <strong style="color: #ffffff !important; font-weight: 600;"><?= Html::encode($santri->nis) ?></strong>
                </div>
            </div>
        </div>
        
        <div class="card-body p-3 bg-white">
            <div class="row text-center g-2 wali-stat-grid">
                <div class="col-6 col-sm-3">
                    <div class="wali-stat-tile h-100">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px;"><i class="fas fa-school text-primary me-1" aria-hidden="true"></i> Formal</small>
                        <span class="d-block text-dark fw-bold mt-1" style="font-size: 13.5px;"><?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?></span>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="wali-stat-tile h-100">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px;"><i class="fas fa-moon text-success me-1" aria-hidden="true"></i> Madin</small>
                        <span class="d-block text-dark fw-bold mt-1" style="font-size: 13.5px;"><?= Html::encode($namaKelasMadin) ?></span>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="wali-stat-tile h-100">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px;"><i class="fas fa-home text-warning me-1" aria-hidden="true"></i> Asrama</small>
                        <span class="d-block text-dark fw-bold mt-1" style="font-size: 13.5px;"><?= Html::encode($santri->komplek ?: '-') ?></span>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="wali-stat-tile h-100">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px;"><i class="fas fa-star text-info me-1" aria-hidden="true"></i> Tahfidz</small>
                        <span class="d-block fw-bold mt-1 <?= $santri->is_tahfidz ? 'text-success' : 'text-muted' ?>" style="font-size: 13.5px;">
                            <?= $santri->is_tahfidz ? '<i class="fas fa-check" aria-hidden="true"></i> Ya' : '-' ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- 🌟 RINGKASAN UANG SAKU & LIMIT HARIAN 🌟 -->
            <div class="row text-center g-2 pt-2 border-top mt-2 wali-stat-grid">
                <div class="col-6 col-md-3">
                    <div class="wali-stat-tile h-100">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px;"><i class="fas fa-wallet text-success me-1" aria-hidden="true"></i> Saldo Saku</small>
                        <span class="d-block text-success fw-bolder mt-1" style="font-size: 13.5px;">Rp <?= number_format($santri->saldo_uang_saku ?? 0, 0, ',', '.') ?></span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="wali-stat-tile h-100">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px;"><i class="fas fa-shield-alt text-primary me-1" aria-hidden="true"></i> Limit Harian</small>
                        <span class="d-block text-dark fw-bold mt-1" style="font-size: 13px;">
                            <?= ($santri->limit_harian_uang_saku ?? 0) > 0 ? 'Rp ' . number_format($santri->limit_harian_uang_saku, 0, ',', '.') . '/hari' : 'Bebas' ?>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="wali-stat-tile h-100">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px;"><i class="fas fa-shopping-basket text-danger me-1" aria-hidden="true"></i> Jajan Hari Ini</small>
                        <span class="d-block text-danger fw-bold mt-1" style="font-size: 13px;">Rp <?= number_format($totalPengeluaranHariIni, 0, ',', '.') ?></span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="wali-stat-tile h-100">
                        <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px;"><i class="fas fa-hourglass-half text-info me-1" aria-hidden="true"></i> Sisa Kuota</small>
                        <span class="d-block fw-bold mt-1 <?= ($sisaLimitHariIni !== null && $sisaLimitHariIni <= 0) ? 'text-danger' : 'text-primary' ?>" style="font-size: 13px;">
                            <?= $sisaLimitHariIni !== null ? 'Rp ' . number_format(max(0, $sisaLimitHariIni), 0, ',', '.') : 'Bebas' ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 🌟 TOMBOL MENU PEMBAYARAN, PENGUMUMAN, PIN KANTIN & SURAT IZIN 🌟 -->
        <div class="card-footer bg-light p-3 border-top text-center" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
            <?php $btnColClass = $isSantriOnly ? 'col-12 col-sm-6 col-lg-4' : 'col-12 col-sm-6 col-lg-3'; ?>
            <div class="row g-2">
                <div class="<?= $btnColClass ?>">
                    <a href="<?= Url::to(['pengumuman/portal']) ?>" class="btn btn-info fw-bold shadow-sm rounded-pill text-white w-100 py-2 d-inline-flex align-items-center justify-content-center" style="font-size: 13.5px; min-height: 44px;">
                        <i class="fas fa-bullhorn me-2" aria-hidden="true"></i> Pusat Pengumuman
                    </a>
                </div>
                <div class="<?= $btnColClass ?>">
                    <a href="<?= Url::to(['tagihan/portal-wali', 'id' => $santri->id, 'santri_id' => $santri->id]) ?>" class="btn btn-warning fw-bold shadow-sm rounded-pill text-dark w-100 py-2 position-relative d-inline-flex align-items-center justify-content-center flex-wrap gap-1" style="font-size: 13.5px; min-height: 44px;">
                        <span><i class="fas fa-file-invoice-dollar me-1" aria-hidden="true"></i> Tagihan &amp; Saku</span>
                        <?php if (!empty($prioritasData) && $prioritasData['count'] > 0): ?>
                            <span class="badge bg-danger text-white rounded-pill px-2 py-1 shadow-sm" style="font-size: 10px;">
                                <?= $prioritasData['count'] ?> Prioritas
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
                <?php if (!$isSantriOnly): ?>
                    <div class="<?= $btnColClass ?>">
                        <button type="button" class="btn btn-primary fw-bold shadow-sm rounded-pill w-100 py-2 d-inline-flex align-items-center justify-content-center" data-bs-toggle="modal" data-bs-target="#modalUbahPinKantin" data-toggle="modal" data-target="#modalUbahPinKantin" style="font-size: 13.5px; min-height: 44px;">
                            <i class="fas fa-key me-2" aria-hidden="true"></i> <?= $hasPin ? 'Reset PIN Kantin' : 'Buat PIN Kantin' ?>
                        </button>
                    </div>
                <?php endif; ?>
                <div class="<?= $btnColClass ?>">
                    <a href="<?= Url::to(['walisantri/cetak-izin-pulang', 'santri_id' => $santri->id]) ?>" target="_blank" class="btn btn-success fw-bold shadow-sm rounded-pill w-100 py-2 d-inline-flex align-items-center justify-content-center" style="font-size: 13.5px; min-height: 44px;">
                        <i class="fas fa-print me-2" aria-hidden="true"></i> Cetak Izin Pulang
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 2. REKAP KEHADIRAN 🌟 -->
    <h6 class="fw-bold text-secondary mb-3 mt-4" style="font-size: 14px;"><i class="fas fa-clipboard-check text-success me-1" aria-hidden="true"></i> <?= $isSantriOnly ? 'Tingkat Kehadiran Saya' : 'Tingkat Kehadiran Anak' ?></h6>
    <div class="row g-3 g-md-4 mb-4">
        <!-- Kehadiran Formal -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100 chart-card-modern">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                        <span class="fw-bold text-dark" style="font-size: 13.5px;"><i class="fas fa-graduation-cap text-primary me-2" aria-hidden="true"></i> Sekolah Formal</span>
                        <span class="fw-bolder text-primary" style="font-size: 18px;"><?= $persenFormal ?>%</span>
                    </div>
                    <div class="progress rounded-pill mb-2" style="height: 10px; background-color: #f1f5f9;">
                        <div class="progress-bar <?= $dapatkanWarnaProgress($persenFormal) ?>" style="width: <?= $persenFormal ?>%"></div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-1 text-muted" style="font-size: 12px;">
                        <span>Hadir: <b class="text-dark"><?= $fHadir ?></b> &bull; Sakit: <b class="text-dark"><?= $fSakit ?></b></span>
                        <span>Izin: <b class="text-dark"><?= $fIzin ?></b> &bull; Alpha: <b class="text-danger"><?= $fAlpha ?></b></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Kehadiran Madin -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100 chart-card-modern">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                        <span class="fw-bold text-dark" style="font-size: 13.5px;"><i class="fas fa-mosque text-success me-2" aria-hidden="true"></i> Kegiatan Pesantren</span>
                        <span class="fw-bolder text-success" style="font-size: 18px;"><?= $persenMadin ?>%</span>
                    </div>
                    <div class="progress rounded-pill mb-2" style="height: 10px; background-color: #f1f5f9;">
                        <div class="progress-bar <?= $dapatkanWarnaProgress($persenMadin) ?>" style="width: <?= $persenMadin ?>%"></div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between gap-1 text-muted" style="font-size: 12px;">
                        <span>Hadir: <b class="text-dark"><?= $mHadir ?></b> &bull; Sakit: <b class="text-dark"><?= $mSakit ?></b></span>
                        <span>Izin: <b class="text-dark"><?= $mIzin ?></b> &bull; Mangkir: <b class="text-danger"><?= $mAlpha ?></b></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 3. TABEL NILAI & ABSEN (DISATUKAN DENGAN MENU TAB) 🌟 -->
    <div class="d-flex justify-content-center mb-3 mt-4">
        <ul class="nav chart-pills wali-monitoring-tabs shadow-sm p-1" id="custom-tabs-monitoring" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="tab-nilai-link" data-bs-toggle="pill" data-toggle="pill" href="#tab-nilai" role="tab" aria-controls="tab-nilai" aria-selected="true">
                    <i class="fas fa-book-open me-1" aria-hidden="true"></i> Nilai Ujian
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-absen-link" data-bs-toggle="pill" data-toggle="pill" href="#tab-absen" role="tab" aria-controls="tab-absen" aria-selected="false">
                    <i class="fas fa-history me-1" aria-hidden="true"></i> Riwayat Absensi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-pelanggaran-link" data-bs-toggle="pill" data-toggle="pill" href="#tab-pelanggaran" role="tab" aria-controls="tab-pelanggaran" aria-selected="false">
                    <i class="fas fa-shield-alt me-1" aria-hidden="true"></i> Kedisiplinan
                    <?php if (count($riwayatPelanggaran) > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-1"><?= count($riwayatPelanggaran) ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-kesehatan-link" data-bs-toggle="pill" data-toggle="pill" href="#tab-kesehatan" role="tab" aria-controls="tab-kesehatan" aria-selected="false">
                    <i class="fas fa-heartbeat me-1" aria-hidden="true"></i> Kesehatan
                    <?php if (count($riwayatSakit) > 0): ?>
                        <span class="badge bg-warning text-dark rounded-pill ms-1"><?= count($riwayatSakit) ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-izin-pulang-link" data-bs-toggle="pill" data-toggle="pill" href="#tab-izin-pulang" role="tab" aria-controls="tab-izin-pulang" aria-selected="false">
                    <i class="fas fa-door-open me-1" aria-hidden="true"></i> Izin Pulang
                    <?php if (count($riwayatIzinPulang) > 0): ?>
                        <span class="badge bg-info rounded-pill ms-1"><?= count($riwayatIzinPulang) ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </div>

    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
        <div class="card-body p-0">
            <div class="tab-content" id="custom-tabs-monitoringContent">
                
                <!-- ISI TAB NILAI -->
                <div class="tab-pane fade show active" id="tab-nilai" role="tabpanel" aria-labelledby="tab-nilai-link">
                    <div class="table-responsive wali-table-wrap wali-nilai-table-wrap wali-table-scroll" tabindex="0" role="region" aria-label="Tabel Laporan Nilai Ujian Santri">
                        <?= GridView::widget([
                            'dataProvider' => $nilaiProvider,
                            'summary' => false,
                            'tableOptions' => ['class' => 'table table-hover align-middle m-0 wali-sticky-table', 'style' => 'font-size: 13px;'],
                            'columns' => [
                                [
                                    'label' => 'Mata Pelajaran',
                                    'format' => 'raw',
                                    'value' => function($model) {
                                        $icon = ($model->pengampu->unit_id == 3) ? '<i class="fas fa-moon text-success me-1" aria-hidden="true"></i>' : '<i class="fas fa-school text-primary me-1" aria-hidden="true"></i>';
                                        return '<div class="fw-bold text-dark">' . $icon . Html::encode($model->pengampu->mataPelajaran->nama_mapel ?? '-') . '</div>';
                                    }
                                ],
                                ['label' => 'TGS', 'attribute' => 'nilai_tugas', 'contentOptions' => ['class' => 'text-center text-muted text-nowrap']],
                                ['label' => 'UTS', 'attribute' => 'nilai_uts', 'contentOptions' => ['class' => 'text-center text-muted text-nowrap']],
                                ['label' => 'UAS', 'attribute' => 'nilai_uas', 'contentOptions' => ['class' => 'text-center fw-bold text-nowrap']],
                                [
                                    'label' => 'Akhir',
                                    'format' => 'raw',
                                    'value' => function($model) { return '<span class="text-success fw-bold" style="font-size: 14px;">' . number_format($model->nilai_akhir, 1) . '</span>'; },
                                    'contentOptions' => ['class' => 'text-center text-nowrap']
                                ],
                                [
                                    'label' => 'Grade',
                                    'format' => 'raw',
                                    'value' => function($model) {
                                        $bg = $model->grade == 'A' || $model->grade == 'B' ? 'bg-success' : ($model->grade == 'C' ? 'bg-info' : 'bg-danger');
                                        return '<span class="badge ' . $bg . ' px-2 py-1">' . Html::encode($model->grade) . '</span>';
                                    },
                                    'contentOptions' => ['class' => 'text-center text-nowrap']
                                ],
                            ],
                        ]); ?>
                    </div>
                </div>

                <!-- ISI TAB ABSENSI -->
                <div class="tab-pane fade" id="tab-absen" role="tabpanel" aria-labelledby="tab-absen-link">
                    <div class="table-responsive wali-table-wrap wali-absen-table-wrap wali-table-scroll" tabindex="0" role="region" aria-label="Tabel Riwayat Absensi Santri">
                        <?= GridView::widget([
                            'dataProvider' => $absenProvider,
                            'summary' => false,
                            'tableOptions' => ['class' => 'table table-hover align-middle m-0 wali-sticky-table wali-stacked-absen', 'style' => 'font-size: 13px;'],
                            'columns' => [
                                [
                                    'label' => 'Waktu',
                                    'format' => 'raw',
                                    'value' => function($model) {
                                        return '<span class="fw-bold text-dark">' . date('d M Y', strtotime($model->waktu_scan)) . '</span><br><small class="text-muted"><i class="far fa-clock" aria-hidden="true"></i> ' . date('H:i', strtotime($model->waktu_scan)) . '</small>';
                                    },
                                ],
                                [
                                    'label' => 'Kegiatan',
                                    'format' => 'raw',
                                    'value' => function($model) { 
                                        $kat = $model->sesi ? $model->sesi->kategori : '-';
                                        $badge = $kat == 'Akademik' ? 'text-primary' : 'text-success';
                                        return '<span class="fw-bold text-dark d-block">' . Html::encode($model->sesi ? $model->sesi->nama_sesi : '-') . '</span><small class="'.$badge.' fw-bold">' . Html::encode(strtoupper($kat)) . '</small>'; 
                                    },
                                ],
                                [
                                    'label' => 'Status Kehadiran',
                                    'format' => 'raw',
                                    'value' => function($model) {
                                        $st = $model->status_kehadiran;
                                        if ($st == 'Hadir') return '<span class="badge bg-success px-3 py-1"><i class="fas fa-check" aria-hidden="true"></i> Hadir</span>';
                                        if ($st == 'S') return '<span class="badge bg-warning text-dark px-3 py-1"><i class="fas fa-medkit" aria-hidden="true"></i> Sakit</span>';
                                        if ($st == 'I') return '<span class="badge bg-info px-3 py-1"><i class="fas fa-envelope" aria-hidden="true"></i> Izin</span>';
                                        return '<span class="badge bg-danger px-3 py-1"><i class="fas fa-times" aria-hidden="true"></i> Alpha</span>';
                                    },
                                    'contentOptions' => ['class' => 'text-center']
                                ],
                            ],
                        ]); ?>
                    </div>
                </div>

                <!-- ISI TAB PELANGGARAN / KEDISIPLINAN -->
                <div class="tab-pane fade" id="tab-pelanggaran" role="tabpanel" aria-labelledby="tab-pelanggaran-link">
                    <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="fw-bold text-dark small"><i class="fas fa-shield-alt text-danger me-1" aria-hidden="true"></i> Catatan Kedisiplinan &amp; Pelanggaran (10 Terbaru)</span>
                        <span class="badge <?= $totalPoinPelanggaran > 0 ? 'bg-danger' : 'bg-success' ?> rounded-pill px-3 py-1">
                            Total Poin: <?= $totalPoinPelanggaran ?>
                        </span>
                    </div>
                    <?php if (empty($riwayatPelanggaran)): ?>
                        <div class="p-4 text-center text-muted small">
                            <i class="fas fa-check-circle text-success fa-2x mb-2 d-block" aria-hidden="true"></i>
                            Alhamdulillah, belum ada catatan pelanggaran untuk ananda.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive wali-table-scroll">
                            <table class="table table-hover align-middle m-0" style="font-size: 13px;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Pelanggaran</th>
                                        <th class="text-center">Tingkat &amp; Poin</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayatPelanggaran as $p): ?>
                                        <tr>
                                            <td class="text-nowrap"><?= $p->tanggal_pelanggaran ? Html::encode(date('d M Y', strtotime($p->tanggal_pelanggaran))) : '-' ?></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= Html::encode($p->judul_pelanggaran) ?></div>
                                                <small class="text-muted"><?= Html::encode($p->kategori_pelanggaran) ?><?= $p->tindakan_hukuman ? ' &bull; Sanksi: ' . Html::encode($p->tindakan_hukuman) : '' ?></small>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <?php $tBadge = $p->tingkat_pelanggaran === 'Berat' ? 'bg-danger' : ($p->tingkat_pelanggaran === 'Sedang' ? 'bg-warning text-dark' : 'bg-secondary'); ?>
                                                <span class="badge <?= $tBadge ?>"><?= Html::encode($p->tingkat_pelanggaran ?: 'Ringan') ?> (<?= (int)$p->poin ?>)</span>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?= Html::encode($p->status_penyelesaian ?: '-') ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ISI TAB KESEHATAN / UKS -->
                <div class="tab-pane fade" id="tab-kesehatan" role="tabpanel" aria-labelledby="tab-kesehatan-link">
                    <div class="p-3 border-bottom bg-light">
                        <span class="fw-bold text-dark small"><i class="fas fa-heartbeat text-danger me-1" aria-hidden="true"></i> Riwayat Kesehatan &amp; Perawatan UKS (10 Terbaru)</span>
                    </div>
                    <?php if (empty($riwayatSakit)): ?>
                        <div class="p-4 text-center text-muted small">
                            <i class="fas fa-smile text-success fa-2x mb-2 d-block" aria-hidden="true"></i>
                            Alhamdulillah, belum ada catatan sakit untuk ananda.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive wali-table-scroll">
                            <table class="table table-hover align-middle m-0" style="font-size: 13px;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Keluhan &amp; Tindakan</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayatSakit as $sk): ?>
                                        <tr>
                                            <td class="text-nowrap">
                                                <div class="fw-bold"><?= $sk->tanggal_mulai ? Html::encode(date('d M Y', strtotime($sk->tanggal_mulai))) : '-' ?></div>
                                                <?php if (!empty($sk->tanggal_selesai)): ?>
                                                    <small class="text-muted">s/d <?= Html::encode(date('d M Y', strtotime($sk->tanggal_selesai))) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= Html::encode($sk->keluhan) ?></div>
                                                <?php if (!empty($sk->diagnosa) || !empty($sk->obat_tindakan)): ?>
                                                    <small class="text-muted">
                                                        <?= !empty($sk->diagnosa) ? 'Diagnosa: ' . Html::encode($sk->diagnosa) : '' ?>
                                                        <?= (!empty($sk->diagnosa) && !empty($sk->obat_tindakan)) ? ' &bull; ' : '' ?>
                                                        <?= !empty($sk->obat_tindakan) ? 'Tindakan: ' . Html::encode($sk->obat_tindakan) : '' ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <?php $sBadge = $sk->status === \common\models\SantriSakit::STATUS_SEMBUH ? 'bg-success' : ($sk->status === \common\models\SantriSakit::STATUS_RS ? 'bg-danger' : 'bg-warning text-dark'); ?>
                                                <span class="badge <?= $sBadge ?>"><?= Html::encode($sk->status ?: '-') ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ISI TAB RIWAYAT IZIN PULANG -->
                <div class="tab-pane fade" id="tab-izin-pulang" role="tabpanel" aria-labelledby="tab-izin-pulang-link">
                    <div class="p-3 border-bottom bg-light">
                        <span class="fw-bold text-dark small"><i class="fas fa-door-open text-success me-1" aria-hidden="true"></i> Riwayat Perizinan Pulang Santri (10 Terbaru)</span>
                    </div>
                    <?php if (empty($riwayatIzinPulang)): ?>
                        <div class="p-4 text-center text-muted small">
                            <i class="fas fa-home text-muted fa-2x mb-2 d-block" aria-hidden="true"></i>
                            Belum ada riwayat izin pulang yang tercatat.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive wali-table-scroll">
                            <table class="table table-hover align-middle m-0" style="font-size: 13px;">
                                <thead class="table-light">
                                    <tr>
                                        <th>No. Surat &amp; Tanggal</th>
                                        <th>Keperluan</th>
                                        <th class="text-center">Jadwal Kembali</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayatIzinPulang as $ip): ?>
                                        <tr>
                                            <td class="text-nowrap">
                                                <div class="fw-bold text-dark"><?= Html::encode($ip->nomor_surat ?: '-') ?></div>
                                                <small class="text-muted">Pulang: <?= $ip->tanggal_pulang ? Html::encode(date('d M Y', strtotime($ip->tanggal_pulang))) : '-' ?></small>
                                            </td>
                                            <td>
                                                <div class="text-dark"><?= Html::encode($ip->alasan) ?></div>
                                                <?php if (!empty($ip->nama_penjemput)): ?>
                                                    <small class="text-muted">Penjemput: <?= Html::encode($ip->nama_penjemput) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <div><?= $ip->tanggal_kembali_rencana ? Html::encode(date('d M Y', strtotime($ip->tanggal_kembali_rencana))) : '-' ?></div>
                                                <?php if (!empty($ip->tanggal_kembali_aktual)): ?>
                                                    <small class="text-success">Kembali: <?= Html::encode(date('d M Y', strtotime($ip->tanggal_kembali_aktual))) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <?php
                                                    $ipBadge = $ip->status === \common\models\SantriPulang::STATUS_SUDAH_KEMBALI ? 'bg-success'
                                                        : ($ip->status === \common\models\SantriPulang::STATUS_TERLAMBAT ? 'bg-danger'
                                                        : ($ip->status === \common\models\SantriPulang::STATUS_SEDANG_PULANG ? 'bg-warning text-dark' : 'bg-secondary'));
                                                ?>
                                                <span class="badge <?= $ipBadge ?>"><?= Html::encode($ip->status ?: '-') ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <?php if (!$isSantriOnly): ?>
    <!-- 🔐 MODAL ATUR / RESET PIN KANTIN MANDIRI 🔐 -->
    <div class="modal fade" id="modalUbahPinKantin" tabindex="-1" aria-labelledby="modalUbahPinKantinLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #064e3b 0%, #059669 100%);">
                    <h5 class="modal-title fw-bold" id="modalUbahPinKantinLabel">
                        <i class="fas fa-key me-2" aria-hidden="true"></i> <?= $hasPin ? 'Reset PIN Kantin' : 'Buat PIN Kantin Baru' ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <?= Html::beginForm(['walisantri/ubah-pin'], 'post', ['autocomplete' => 'off']) ?>
                    <?= Html::hiddenInput('santri_id', $santri->id) ?>
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-3">
                            Atur PIN transaksi kantin 6 digit untuk <b><?= Html::encode($santri->nama_lengkap) ?></b> (NIS: <?= Html::encode($santri->nis) ?>).
                            PIN ini digunakan saat ananda bertransaksi di kantin / bank mini pesantren.
                        </p>
                        <div class="mb-3">
                            <label for="inputPinBaru" class="form-label fw-bold small">PIN Baru (6 Digit Angka)</label>
                            <input type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required
                                   class="form-control form-control-lg text-center fw-bold" id="inputPinBaru" name="pin_baru"
                                   placeholder="••••••" autocomplete="new-password" style="letter-spacing: 0.45em;">
                        </div>
                        <div class="mb-2">
                            <label for="inputPinKonfirmasi" class="form-label fw-bold small">Konfirmasi PIN Baru</label>
                            <input type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required
                                   class="form-control form-control-lg text-center fw-bold" id="inputPinKonfirmasi" name="pin_konfirmasi"
                                   placeholder="••••••" autocomplete="new-password" style="letter-spacing: 0.45em;">
                        </div>
                        <div class="form-text text-muted">
                            <i class="fas fa-lock me-1" aria-hidden="true"></i> PIN disimpan dalam bentuk terenkripsi (hash) dan perubahan dicatat pada log keamanan.
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                            <i class="fas fa-save me-1" aria-hidden="true"></i> Simpan PIN
                        </button>
                    </div>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- 📖 PROGRES TAHFIDZ (ZIYADAH & DERESAN) 📖 -->
    <h6 class="fw-bold text-secondary mb-2 mt-4" style="font-size: 14px;">
        <i class="fas fa-quran text-success me-1" aria-hidden="true"></i> Progres Tahfidz (Ziyadah &amp; Deresan)
    </h6>
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
        <div class="card-body p-0">
            <?php if (empty($riwayatTahfidz)): ?>
                <div class="p-4 text-center text-muted small">
                    <i class="fas fa-book-open text-success fa-2x mb-2 d-block opacity-50" aria-hidden="true"></i>
                    Belum ada catatan setoran tahfidz (ziyadah / deresan) yang tercatat.
                </div>
            <?php else: ?>
                <div class="table-responsive wali-table-scroll">
                    <table class="table table-hover align-middle m-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th class="text-center">Jenis</th>
                                <th class="text-center">Juz</th>
                                <th>Surah &amp; Ayat</th>
                                <th class="text-center">Predikat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayatTahfidz as $th): ?>
                                <?php
                                    $tglRaw = $th->tanggal ?? ($th->tanggal_setoran ?? ($th->created_at ?? null));
                                    $tglFmt = $tglRaw ? date('d M Y', strtotime((string)$tglRaw)) : '-';
                                    $jenisVal = (string)($th->jenis ?? ($th->jenis_setoran ?? 'Ziyadah'));
                                    $jenisLower = strtolower($jenisVal);
                                    $jenisBadge = strpos($jenisLower, 'ziyadah') !== false
                                        ? 'bg-success'
                                        : (strpos($jenisLower, 'deresan') !== false || strpos($jenisLower, 'murajaah') !== false
                                            ? 'bg-info text-dark'
                                            : 'bg-secondary');
                                    $juzVal = $th->juz ?? '-';
                                    $surahVal = (string)($th->surah ?? ($th->nama_surah ?? '-'));
                                    $ayatVal = '';
                                    if (!empty($th->ayat)) {
                                        $ayatVal = (string)$th->ayat;
                                    } elseif (!empty($th->ayat_mulai)) {
                                        $ayatVal = (string)$th->ayat_mulai . (!empty($th->ayat_selesai) ? '-' . (string)$th->ayat_selesai : '');
                                    }
                                    $predikatVal = (string)($th->predikat ?? ($th->nilai ?? '-'));
                                    $predLower = strtolower($predikatVal);
                                    $predBadge = (strpos($predLower, 'mumtaz') !== false || strpos($predLower, 'sangat') !== false || $predLower === 'a')
                                        ? 'bg-success'
                                        : ((strpos($predLower, 'jayyid jiddan') !== false || strpos($predLower, 'baik') !== false || $predLower === 'b')
                                            ? 'bg-primary'
                                            : ((strpos($predLower, 'jayyid') !== false || strpos($predLower, 'cukup') !== false || $predLower === 'c')
                                                ? 'bg-warning text-dark'
                                                : 'bg-secondary'));
                                ?>
                                <tr>
                                    <td class="text-nowrap fw-semibold text-dark"><?= Html::encode($tglFmt) ?></td>
                                    <td class="text-center text-nowrap">
                                        <span class="badge <?= $jenisBadge ?> rounded-pill px-2 py-1"><?= Html::encode($jenisVal) ?></span>
                                    </td>
                                    <td class="text-center text-nowrap fw-bold">Juz <?= Html::encode($juzVal) ?></td>
                                    <td>
                                        <span class="fw-bold text-dark"><?= Html::encode($surahVal) ?></span>
                                        <?php if ($ayatVal !== ''): ?>
                                            <small class="text-muted ms-1">Ayat <?= Html::encode($ayatVal) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="badge <?= $predBadge ?> px-2 py-1"><?= Html::encode($predikatVal) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 🌟 4. GRAFIK TREN KERAPIAN (PALING BAWAH) 🌟 -->
    <h6 class="fw-bold text-secondary mb-2 mt-4" style="font-size: 14px;"><i class="fas fa-chart-line text-success me-1" aria-hidden="true"></i> Tren Kehadiran Bulanan</h6>
    <div class="card border-0 shadow-sm mb-2 chart-card-modern">
        <div class="card-body p-3 p-md-4">
            <div class="chart-canvas-wrap-sm">
                <canvas id="kehadiranChart"></canvas>
            </div>
        </div>
    </div>

</div>

<?php
$js = <<<JS
$(function () {
    var labels = $labelBulan;
    var dataPersentase = $dataPersentase;
    var canvasEl = document.getElementById('kehadiranChart');
    if (!canvasEl) return;
    var areaChartCanvas = canvasEl.getContext('2d');
    var gradientFill = areaChartCanvas.createLinearGradient(0, 0, 0, 180);
    gradientFill.addColorStop(0, 'rgba(5, 150, 105, 0.35)');
    gradientFill.addColorStop(1, 'rgba(5, 150, 105, 0.0)');

    new Chart(areaChartCanvas, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                backgroundColor: gradientFill,
                borderColor: '#059669',
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: '#f59e0b',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                borderWidth: 2.5,
                fill: true,
                tension: 0.4,
                data: dataPersentase
            }]
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            plugins: { legend: { display: false } },
            layout: { padding: 0 },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                y: { min: 0, max: 100, grid: { borderDash: [4, 4], color: '#f1f5f9' }, ticks: { stepSize: 25, font: { size: 10 }, callback: function(v){ return v + '%'; } } }
            }
        }
    });
});
JS;
$this->registerJs($js);
?>