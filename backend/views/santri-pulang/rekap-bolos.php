<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $tanggalMulai string */
/* @var $tanggalSelesai string */
/* @var $kategoriFilter string */
/* @var $komplekFilter string */
/* @var $summary array */
/* @var $rankingSantri array */
/* @var $breakdownKomplek array */
/* @var $daftarKejadian array */
/* @var $isPesantrenOnly bool */
/* @var $isSekolahOnly bool */
/* @var $isYayasan bool */

$isPesantrenOnly = $isPesantrenOnly ?? false;
$isSekolahOnly = $isSekolahOnly ?? false;
$isYayasan = $isYayasan ?? true;

if ($isPesantrenOnly) {
    $judulHalaman = 'Rekapitulasi Santri Membolos Mengaji & Jamaah';
    $deskripsiHalaman = 'Daftar santri yang tidak hadir (alpa) pada kegiatan sholat berjamaah dan pengajian kitab kuning pondok.';
} elseif ($isSekolahOnly) {
    $judulHalaman = 'Rekapitulasi Presensi & Kedisiplinan Siswa Sekolah';
    $deskripsiHalaman = 'Daftar siswa yang tidak hadir (alpa) pada KBM Akademik dan kegiatan resmi sekolah.';
} else {
    $judulHalaman = 'Rekapitulasi Presensi & Kedisiplinan Terpadu (Pondok & Sekolah)';
    $deskripsiHalaman = 'Daftar santri dan siswa yang tidak hadir (alpa) pada kegiatan pondok pesantren maupun sekolah formal.';
}

$this->title = $judulHalaman;
$this->params['subtitle'] = 'Pos Kamtib • Rekap Kedisiplinan Kehadiran';
$this->params['breadcrumbs'][] = ['label' => 'Dashboard Keamanan', 'url' => ['dashboard']];
$this->params['breadcrumbs'][] = 'Rekap Bolos Mingguan';
?>

<div class="rekap-bolos-mingguan pb-5">

    <!-- HERO BANNER -->
    <div class="card border-0 shadow-sm mb-4 overflow-hidden" 
         style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%); border-radius: 20px; color: #ffffff;">
        <div class="card-body p-4 p-md-4.5 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge px-3 py-1 text-uppercase fw-bold rounded-pill" 
                          style="background: rgba(199, 210, 254, 0.2); border: 1px solid rgba(199, 210, 254, 0.4); color: #c7d2fe; font-size: 11px;">
                        <i class="fas fa-calendar-check me-1"></i> Rekapitulasi Kedisiplinan
                    </span>
                    <span class="badge bg-warning text-dark px-2.5 py-1 rounded-pill fw-bold" style="font-size: 11px;">
                        Periode: <?= date('d M Y', strtotime($tanggalMulai)) ?> s/d <?= date('d M Y', strtotime($tanggalSelesai)) ?>
                    </span>
                </div>
                <h3 class="fw-bold text-white mb-1" style="letter-spacing: -0.01em;">
                    <?= Html::encode($judulHalaman) ?>
                </h3>
                <p class="text-white text-opacity-80 m-0" style="font-size: 0.95rem;">
                    <?= Html::encode($deskripsiHalaman) ?>
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <?= Html::a('<i class="fas fa-print me-1.5"></i> Cetak Laporan Rekap', ['cetak-rekap-bolos', 'tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai, 'kategori' => $kategoriFilter, 'gender' => Yii::$app->request->get('gender')], [
                    'class' => 'btn btn-light fw-bold rounded-pill px-3.5 py-2.5 shadow-sm text-dark',
                    'target' => '_blank'
                ]) ?>
                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Dashboard Kamtib', ['dashboard'], [
                    'class' => 'btn btn-outline-light rounded-pill px-3 py-2.5 fw-semibold small'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="get" action="<?= Url::to(['rekap-bolos']) ?>" class="row g-2.5 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-bold text-secondary text-uppercase mb-1">Dari Tanggal</label>
                    <input type="date" name="tanggal_mulai" value="<?= Html::encode($tanggalMulai) ?>" class="form-control">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-bold text-secondary text-uppercase mb-1">Sampai Tanggal</label>
                    <input type="date" name="tanggal_selesai" value="<?= Html::encode($tanggalSelesai) ?>" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold text-secondary text-uppercase mb-1">Kategori Sesi</label>
                    <select name="kategori" class="form-select">
                        <?php if ($isPesantrenOnly): ?>
                            <option value="">Semua (Ngaji & Jamaah)</option>
                            <option value="Pesantren" <?= $kategoriFilter === 'Pesantren' ? 'selected' : '' ?>>Hanya Mengaji Kitab</option>
                            <option value="Jamaah" <?= $kategoriFilter === 'Jamaah' ? 'selected' : '' ?>>Hanya Sholat Jamaah</option>
                        <?php elseif ($isSekolahOnly): ?>
                            <option value="">Semua (Akademik & MBG)</option>
                            <option value="Akademik" <?= $kategoriFilter === 'Akademik' ? 'selected' : '' ?>>Hanya KBM Akademik</option>
                            <option value="MBG" <?= $kategoriFilter === 'MBG' ? 'selected' : '' ?>>Hanya Program MBG</option>
                        <?php else: ?>
                            <option value="">Semua (Pondok & Sekolah)</option>
                            <option value="Pesantren" <?= $kategoriFilter === 'Pesantren' ? 'selected' : '' ?>>Pengajian Kitab Kuning</option>
                            <option value="Jamaah" <?= $kategoriFilter === 'Jamaah' ? 'selected' : '' ?>>Sholat Jamaah</option>
                            <option value="Akademik" <?= $kategoriFilter === 'Akademik' ? 'selected' : '' ?>>KBM Akademik Sekolah</option>
                            <option value="MBG" <?= $kategoriFilter === 'MBG' ? 'selected' : '' ?>>Program MBG</option>
                        <?php endif; ?>
                    </select>
                </div>
                <?php if (!$isSekolahOnly): ?>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-secondary text-uppercase mb-1">Kategori Santri</label>
                    <select name="gender" class="form-select">
                        <option value="">Semua Santri</option>
                        <option value="L" <?= (Yii::$app->request->get('gender') === 'L') ? 'selected' : '' ?>>Santri Putra</option>
                        <option value="P" <?= (Yii::$app->request->get('gender') === 'P') ? 'selected' : '' ?>>Santri Putri</option>
                    </select>
                </div>
                <div class="col-12 col-md-1">
                <?php else: ?>
                <div class="col-12 col-md-3">
                <?php endif; ?>
                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 4 KOTAK KPI SUMMARY MENYESUAIKAN PAKET -->
    <div class="row g-3 g-md-4 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-danger h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Total Kejadian Alpa</span>
                <h3 class="fw-bold text-danger mb-0 mt-1"><?= number_format($summary['total_kejadian'] ?? 0) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Kejadian pada rentang waktu</small>
            </div>
        </div>

        <?php if ($isPesantrenOnly): ?>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-success h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Membolos Mengaji</span>
                <h3 class="fw-bold text-success mb-0 mt-1"><?= number_format($summary['total_ngaji'] ?? 0) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Sesi pengajian kitab kuning</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-primary h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Membolos Sholat Jamaah</span>
                <h3 class="fw-bold text-primary mb-0 mt-1"><?= number_format($summary['total_jamaah'] ?? 0) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Sesi sholat 5 waktu berjamaah</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-warning h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Santri Terlibat</span>
                <h3 class="fw-bold text-warning mb-0 mt-1"><?= number_format($summary['total_santri'] ?? 0) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Santri berbeda tercatat alpa</small>
            </div>
        </div>
        <?php elseif ($isSekolahOnly): ?>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-info h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Alpa KBM Akademik</span>
                <h3 class="fw-bold text-info mb-0 mt-1"><?= number_format($summary['total_akademik'] ?? 0) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Sesi jam pelajaran kelas</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-purple h-100" style="border-left-color: #7c3aed !important;">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Alpa Program MBG</span>
                <h3 class="fw-bold mb-0 mt-1" style="color: #7c3aed;"><?= number_format($summary['total_mbg'] ?? 0) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Sesi pembagian makan bergizi</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-warning h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Siswa Terlibat</span>
                <h3 class="fw-bold text-warning mb-0 mt-1"><?= number_format($summary['total_santri'] ?? 0) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Siswa berbeda tercatat alpa</small>
            </div>
        </div>
        <?php else: ?>
        <!-- PAKET YAYASAN TERPADU -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-success h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Alpa Pesantren (Ngaji/Sholat)</span>
                <h3 class="fw-bold text-success mb-0 mt-1"><?= number_format($summary['total_pondok'] ?? (($summary['total_ngaji'] ?? 0) + ($summary['total_jamaah'] ?? 0))) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Total sesi asrama & ibadah</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-info h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Alpa Sekolah (KBM/MBG)</span>
                <h3 class="fw-bold text-info mb-0 mt-1"><?= number_format($summary['total_sekolah'] ?? (($summary['total_akademik'] ?? 0) + ($summary['total_mbg'] ?? 0))) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Total sesi formal sekolah</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 p-md-3.5 border-start border-4 border-warning h-100">
                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Total Santri / Siswa</span>
                <h3 class="fw-bold text-warning mb-0 mt-1"><?= number_format($summary['total_santri'] ?? 0) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Individu tercatat alpa</small>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ROW G-4: RANKING SANTRI TERBANYAK BOLOS & SEBARAN KOMPLEK -->
    <div class="row g-4 mb-4">
        
        <!-- KIRI (col-lg-8): DAFTAR SANTRI TERBANYAK MEMBOLOS -->
        <div class="col-12 <?= $isSekolahOnly ? 'col-lg-12' : 'col-lg-8' ?>">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="fas fa-ranking-star text-danger"></i>
                            <span><?= $isSekolahOnly ? 'Siswa Paling Sering Alpa (Leaderboard)' : 'Santri Paling Sering Membolos (Leaderboard)' ?></span>
                        </h5>
                        <small class="text-muted">Urutan santri/siswa dengan akumulasi frekuensi alpa tertinggi</small>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                            <thead class="bg-light text-secondary border-bottom border-light">
                                <tr>
                                    <th class="ps-4 py-3" style="width: 50px;">No</th>
                                    <th class="py-3"><?= $isSekolahOnly ? 'Nama Siswa' : 'Santri & Asrama' ?></th>
                                    <?php if ($isPesantrenOnly): ?>
                                        <th class="py-3 text-center">Bolos Ngaji</th>
                                        <th class="py-3 text-center">Bolos Jamaah</th>
                                    <?php elseif ($isSekolahOnly): ?>
                                        <th class="py-3 text-center">Alpa Akademik</th>
                                        <th class="py-3 text-center">Alpa MBG</th>
                                    <?php else: ?>
                                        <th class="py-3 text-center">Alpa Pondok</th>
                                        <th class="py-3 text-center">Alpa Sekolah</th>
                                    <?php endif; ?>
                                    <th class="py-3 text-center">Total Bolos</th>
                                    <th class="pe-4 py-3 text-end">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($rankingSantri)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <i class="fas fa-check-circle fa-3x text-success mb-2 opacity-50"></i>
                                            <div class="fw-bold text-dark">Alhamdulillah, Tidak Ada Catatan Membolos</div>
                                            <small class="text-muted">Semua santri disiplin mengikuti kegiatan pada periode ini.</small>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($rankingSantri as $idx => $r): ?>
                                        <tr>
                                            <td class="ps-4 py-3 fw-bold text-secondary"><?= $idx + 1 ?></td>
                                            <td class="py-3">
                                                <div class="fw-bold text-dark"><?= Html::encode($r['nama_lengkap']) ?></div>
                                                <div class="text-muted" style="font-size: 11.5px;">
                                                    NIS: <b><?= Html::encode($r['nis']) ?></b>
                                                    <?php if (!$isSekolahOnly && !empty($r['komplek'])): ?>
                                                        &bull; 
                                                        <span class="badge bg-light text-dark border px-1.5 py-0.5" style="font-size: 10.5px;">
                                                            <i class="fas fa-building text-danger me-1"></i> <?= Html::encode($r['komplek']) ?> (Kmr <?= Html::encode($r['kamar'] ?: '-') ?>)
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <?php if ($isPesantrenOnly): ?>
                                                <td class="py-3 text-center">
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1 rounded-pill">
                                                        <?= $r['bolos_ngaji'] ?>x
                                                    </span>
                                                </td>
                                                <td class="py-3 text-center">
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill">
                                                        <?= $r['bolos_jamaah'] ?>x
                                                    </span>
                                                </td>
                                            <?php elseif ($isSekolahOnly): ?>
                                                <td class="py-3 text-center">
                                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2.5 py-1 rounded-pill">
                                                        <?= $r['bolos_akademik'] ?? 0 ?>x
                                                    </span>
                                                </td>
                                                <td class="py-3 text-center">
                                                    <span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(124, 58, 237, 0.1); color: #7c3aed; border: 1px solid rgba(124, 58, 237, 0.25);">
                                                        <?= $r['bolos_mbg'] ?? 0 ?>x
                                                    </span>
                                                </td>
                                            <?php else: ?>
                                                <td class="py-3 text-center">
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1 rounded-pill">
                                                        <?= ($r['bolos_ngaji'] + $r['bolos_jamaah']) ?>x
                                                    </span>
                                                </td>
                                                <td class="py-3 text-center">
                                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2.5 py-1 rounded-pill">
                                                        <?= (($r['bolos_akademik'] ?? 0) + ($r['bolos_mbg'] ?? 0)) ?>x
                                                    </span>
                                                </td>
                                            <?php endif; ?>
                                            <td class="py-3 text-center">
                                                <span class="badge bg-danger shadow-xs px-2.5 py-1 rounded-pill fw-bold" style="font-size: 12px;">
                                                    <?= $r['total_bolos'] ?>x Alpa
                                                </span>
                                            </td>
                                            <td class="pe-4 py-3 text-end">
                                                <?= Html::a('<i class="fas fa-gavel me-1"></i> Tindak', ['/pelanggaran-santri/create', 'santri_id' => $r['santri_id'], 'kategori' => 'Kedisiplinan & Waktu', 'judul' => 'Alpa Terakumulasi (' . $r['total_bolos'] . 'x)'], [
                                                    'class' => 'btn btn-sm btn-outline-danger rounded-pill px-3 py-1 fw-bold shadow-xs',
                                                    'style' => 'font-size: 11.5px;'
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

        <?php if (!$isSekolahOnly): ?>
        <!-- KANAN (col-lg-4): BREAKDOWN PER KOMPLEK ASRAMA -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3.5 px-4">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="fas fa-users text-info"></i>
                        <span>Sebaran Santri Putra & Putri</span>
                    </h5>
                    <small class="text-muted">Distribusi santri membolos berdasarkan gender</small>
                </div>

                <div class="card-body p-3.5">
                    <?php if (empty($breakdownKomplek)): ?>
                        <div class="text-center py-4 text-muted small">Tidak ada data sebaran.</div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($breakdownKomplek as $bk): 
                                $pct = ($summary['total_kejadian'] ?? 0) > 0 ? round(($bk['total_bolos'] / $summary['total_kejadian']) * 100) : 0;
                            ?>
                                <div class="p-3 rounded-3 bg-light border">
                                    <div class="d-flex justify-content-between align-items-center mb-1.5">
                                        <b class="text-dark small"><i class="fas fa-user me-1 text-primary"></i> <?= Html::encode($bk['komplek']) ?></b>
                                        <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 11px;">
                                            <?= $bk['total_bolos'] ?> Kejadian (<?= $pct ?>%)
                                        </span>
                                    </div>
                                    <div class="progress mb-2" style="height: 6px;">
                                        <div class="progress-bar bg-danger" style="width: <?= $pct ?>%;"></div>
                                    </div>
                                    <div class="d-flex justify-content-between small text-muted" style="font-size: 11.5px;">
                                        <span>Mengaji: <b><?= $bk['bolos_ngaji'] ?></b></span>
                                        <span>Jamaah: <b><?= $bk['bolos_jamaah'] ?></b></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- DETAIL RIWAYAT KEJADIAN -->
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="card-header bg-white border-bottom py-3.5 px-4 d-flex align-items-center justify-content-between">
            <div>
                <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="fas fa-list-check text-success"></i>
                    <span>Daftar Riwayat Kejadian Membolos</span>
                </h5>
                <small class="text-muted">Rincian santri dan sesi kegiatan yang ditinggalkan</small>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="bg-light text-secondary border-bottom border-light sticky-top">
                        <tr>
                            <th class="ps-4 py-2.5">Waktu Scan</th>
                            <th class="py-2.5">Santri</th>
                            <th class="py-2.5">Komplek & Kamar</th>
                            <th class="py-2.5">Sesi & Kategori</th>
                            <th class="py-2.5">Keterangan</th>
                            <th class="pe-4 py-2.5 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarKejadian)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Tidak ada data kejadian membolos.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarKejadian as $k): 
                                $kat = $k['kategori'];
                                $badgeKat = $kat === 'Jamaah' ? 'bg-primary' : ($kat === 'Pesantren' ? 'bg-success' : 'bg-secondary');
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <b class="text-dark d-block"><?= date('d M Y', strtotime($k['waktu_scan'])) ?></b>
                                        <small class="text-muted"><?= date('H:i', strtotime($k['waktu_scan'])) ?> WIB</small>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-bold text-dark"><?= Html::encode($k['nama_lengkap']) ?></div>
                                        <small class="text-muted">NIS: <?= Html::encode($k['nis']) ?></small>
                                    </td>
                                    <td class="py-3">
                                        <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                            <?= Html::encode($k['komplek']) ?>
                                        </span>
                                        <small class="text-muted d-block mt-0.5">Kamar <?= Html::encode($k['kamar'] ?: '-') ?></small>
                                    </td>
                                    <td class="py-3">
                                        <span class="badge <?= $badgeKat ?> px-2 py-0.5 rounded-pill mb-1" style="font-size: 10px;">
                                            <?= Html::encode($kat === 'Pesantren' ? 'Mengaji Kitab' : ($kat === 'Jamaah' ? 'Sholat Jamaah' : $kat)) ?>
                                        </span>
                                        <div class="fw-bold text-dark"><?= Html::encode($k['nama_sesi']) ?></div>
                                    </td>
                                    <td class="py-3 text-muted small">
                                        <?= Html::encode($k['keterangan'] ?: '-') ?>
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        <?= Html::a('<i class="fas fa-gavel me-1"></i> Takzir', ['/pelanggaran-santri/create', 'santri_id' => $k['santri_id'], 'kategori' => ($kat === 'Jamaah' ? 'Ibadah & Sholat Jamaah' : 'Pengajian & Madrasah'), 'judul' => 'Membolos ' . $k['nama_sesi']], [
                                            'class' => 'btn btn-xs btn-outline-danger rounded-pill px-2.5 py-1 fw-bold shadow-xs',
                                            'title' => 'Catat Pelanggaran'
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

<style>
.btn-xs {
    font-size: 11px;
    padding: 3px 8px;
}
</style>
