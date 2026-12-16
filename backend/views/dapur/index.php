<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\Dapur;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var int $totalDapur */
/** @var int $totalSantriMapped */
/** @var int $totalSantriBelumMapped */
/** @var int $totalKapasitas */
/** @var int $totalSudahMakanHariIni */

$this->title = 'Manajemen Dapur & Akses Makan Santri';
$this->params['breadcrumbs'][] = $this->title;

$dapurs = $dataProvider->getModels();
?>

<div class="dapur-index pb-4">
    <!-- Header & Action Buttons -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-utensils text-warning me-2"></i>Manajemen Dapur & Akses Makan Santri
            </h4>
            <p class="text-muted small mb-0">
                Tambah atau kurangi jumlah dapur, atur santri di tiap dapur (santri Dapur 1 tidak bisa makan di Dapur 2), dan hubungkan ke Absensi Makan.
            </p>
        </div>
        <div class="d-flex gap-2">
            <?= Html::a('<i class="fas fa-clock me-1"></i> Sesi Absensi Makan', ['/sesi-absensi/index'], [
                'class' => 'btn btn-outline-primary fw-bold shadow-sm px-3 py-2 rounded-pill'
            ]) ?>
            <?= Html::a('<i class="fas fa-plus me-1"></i> Tambah Dapur Baru', ['create'], [
                'class' => 'btn btn-warning text-dark fw-bold shadow-sm px-3 py-2 rounded-pill'
            ]) ?>
        </div>
    </div>

    <!-- Metric KPI Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Dapur -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Total Dapur</span>
                        <h3 class="fw-bold text-dark mt-1 mb-0"><?= number_format($totalDapur) ?></h3>
                        <small class="text-muted">Unit Dapur Aktif</small>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-kitchen-set fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Santri Terdaftar Makan -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Santri Terdaftar</span>
                        <h3 class="fw-bold text-success mt-1 mb-0"><?= number_format($totalSantriMapped) ?></h3>
                        <small class="text-success fw-semibold">Punya Jatah Dapur</small>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-user-check fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Kapasitas Porsi -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Kapasitas Porsi</span>
                        <h3 class="fw-bold text-primary mt-1 mb-0"><?= number_format($totalKapasitas) ?></h3>
                        <small class="text-primary fw-semibold">Porsi / Sesi Masak</small>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-bowl-rice fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sudah Makan Hari Ini -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Makan Hari Ini</span>
                        <h3 class="fw-bold text-danger mt-1 mb-0"><?= number_format($totalSudahMakanHariIni) ?></h3>
                        <small class="text-danger fw-semibold">Santri Scan Makan</small>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-qrcode fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($totalSantriBelumMapped > 0): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle fa-2x text-warning me-3"></i>
                <div>
                    <h6 class="fw-bold mb-1">Perhatian: Ada <?= number_format($totalSantriBelumMapped) ?> Santri Belum Dialokasikan ke Dapur!</h6>
                    <p class="small mb-0 text-muted">Santri yang belum memiliki alokasi dapur tidak dapat divalidasi dengan kunci dapur saat sesi makan berlangsung.</p>
                </div>
            </div>
            <div>
                <?php if (!empty($dapurs)): ?>
                    <?= Html::a('<i class="fas fa-sliders-h me-1"></i> Alokasikan Sekarang', ['atur-santri', 'id' => $dapurs[0]->id], [
                        'class' => 'btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm'
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Daftar Dapur Cards Grid -->
    <div class="row g-4 mb-4">
        <?php foreach ($dapurs as $dapur): ?>
            <?php
            $jmlSantri = $dapur->getTotalSantri();
            $kapasitas = $dapur->kapasitas_porsi > 0 ? $dapur->kapasitas_porsi : 1;
            $persenKapasitas = min(100, round(($jmlSantri / $kapasitas) * 100));
            $makanHariIni = $dapur->getSantriSudahMakanHariIni();
            $statusBadgeClass = ($dapur->status_aktif == Dapur::STATUS_AKTIF) ? 'bg-success text-white' : 'bg-secondary text-white';
            $statusText = ($dapur->status_aktif == Dapur::STATUS_AKTIF) ? 'Aktif' : 'Nonaktif';
            ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 h-100 bg-white d-flex flex-column" style="overflow: hidden; border-top: 4px solid #f59e0b !important;">
                    <div class="p-4 flex-grow-1">
                        <!-- Header Dapur -->
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="badge bg-warning bg-opacity-10 text-dark fw-bold px-2 py-1 mb-1">
                                    <i class="fas fa-tag me-1"></i><?= Html::encode($dapur->kode_dapur) ?>
                                </span>
                                <h5 class="fw-bold text-dark mb-0"><?= Html::encode($dapur->nama_dapur) ?></h5>
                            </div>
                            <span class="badge <?= $statusBadgeClass ?> rounded-pill px-2 py-1">
                                <?= $statusText ?>
                            </span>
                        </div>

                        <!-- Lokasi & Penanggung Jawab -->
                        <div class="small text-muted mb-3">
                            <div class="d-flex align-items-center mb-1">
                                <i class="fas fa-map-marker-alt text-danger me-2" style="width: 16px;"></i>
                                <span><?= Html::encode($dapur->lokasi ?: 'Lokasi belum disetel') ?></span>
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <i class="fas fa-user-tie text-primary me-2" style="width: 16px;"></i>
                                <span>PJ: <b><?= Html::encode($dapur->penanggung_jawab ?: '-') ?></b></span>
                            </div>
                            <?php if (!empty($dapur->komplek_santri)): ?>
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-shield-alt text-success me-2" style="width: 16px;"></i>
                                    <span>Target: <b><?= Html::encode($dapur->komplek_santri) ?></b></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Progress Bar Beban Dapur -->
                        <div class="bg-light p-3 rounded-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-muted fw-semibold">Santri Terdaftar:</span>
                                <span class="fw-bold text-dark"><?= number_format($jmlSantri) ?> / <?= number_format($dapur->kapasitas_porsi) ?> Porsi</span>
                            </div>
                            <div class="progress" style="height: 8px; border-radius: 4px;">
                                <div class="progress-bar <?= $persenKapasitas > 90 ? 'bg-danger' : ($persenKapasitas > 70 ? 'bg-warning' : 'bg-success') ?>" 
                                     role="progressbar" 
                                     style="width: <?= $persenKapasitas ?>%;" 
                                     aria-valuenow="<?= $persenKapasitas ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 small">
                                <span class="text-muted">Keterisian: <b><?= $persenKapasitas ?>%</b></span>
                                <span class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i><?= number_format($makanHariIni) ?> Makan Hari Ini</span>
                            </div>
                        </div>

                        <?php if (!empty($dapur->keterangan)): ?>
                            <p class="small text-muted fst-italic mb-0" style="font-size: 11px;">
                                <i class="fas fa-info-circle me-1"></i><?= Html::encode($dapur->keterangan) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Card Footer Actions -->
                    <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center">
                        <div class="d-flex gap-1">
                            <?= Html::a('<i class="fas fa-users-cog me-1"></i> Atur Santri', ['atur-santri', 'id' => $dapur->id], [
                                'class' => 'btn btn-sm btn-outline-warning text-dark fw-bold rounded-pill px-2'
                            ]) ?>
                            <?= Html::a('<i class="fas fa-chart-pie me-1"></i> Presensi', ['presensi-makan', 'id' => $dapur->id], [
                                'class' => 'btn btn-sm btn-outline-info fw-bold rounded-pill px-2'
                            ]) ?>
                        </div>
                        <div class="d-flex gap-1">
                            <?= Html::a('<i class="fas fa-eye"></i>', ['view', 'id' => $dapur->id], [
                                'class' => 'btn btn-sm btn-outline-primary rounded-circle',
                                'title' => 'Detail Dapur'
                            ]) ?>
                            <?= Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $dapur->id], [
                                'class' => 'btn btn-sm btn-outline-secondary rounded-circle',
                                'title' => 'Ubah Data'
                            ]) ?>
                            <?= Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $dapur->id], [
                                'class' => 'btn btn-sm btn-outline-danger rounded-circle',
                                'title' => 'Hapus Dapur',
                                'data' => [
                                    'confirm' => 'Apakah Anda yakin ingin menghapus dapur ini? Santri yang terdaftar akan dilepas otomatis.',
                                    'method' => 'post',
                                ],
                            ]) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($dapurs)): ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
                    <i class="fas fa-utensils fa-4x text-muted mb-3 opacity-50"></i>
                    <h5 class="fw-bold text-dark">Belum Ada Dapur yang Terdaftar</h5>
                    <p class="text-muted small">Tambahkan unit dapur baru untuk mengelola jatah makan santri di komplek pesantren.</p>
                    <div class="mt-2">
                        <?= Html::a('<i class="fas fa-plus me-1"></i> Tambah Dapur Pertama', ['create'], [
                            'class' => 'btn btn-warning text-dark fw-bold rounded-pill px-4'
                        ]) ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
