<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Dapur $model */
/** @var string $today */
/** @var array $sesiMakanList */
/** @var array $riwayatScan */

$this->title = 'Presensi Makan Hari Ini: ' . $model->nama_dapur;
$this->params['breadcrumbs'][] = ['label' => 'Pengelolaan Dapur', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_dapur, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Presensi Makan Hari Ini';

$totalScanHariIni = count($riwayatScan);
$totalSantriDapur = $model->getTotalSantri();
$persenMakan = $totalSantriDapur > 0 ? round(($totalScanHariIni / $totalSantriDapur) * 100) : 0;
?>

<div class="dapur-presensi-makan pb-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold text-dark mb-0">
                    <i class="fas fa-chart-line text-info me-2"></i>Presensi Makan Hari Ini
                </h4>
                <span class="badge bg-warning text-dark font-monospace fw-bold px-2 py-1">
                    <?= Html::encode($model->nama_dapur) ?>
                </span>
            </div>
            <p class="text-muted small mb-0">
                Tanggal: <b><?= date('d F Y', strtotime($today)) ?></b> | Total Pengambilan Jatah Makan: <b><?= number_format($totalScanHariIni) ?> Santri</b>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="javascript:location.reload()" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
                <i class="fas fa-sync-alt me-1"></i> Refresh Live Feed
            </a>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Dapur', ['view', 'id' => $model->id], [
                'class' => 'btn btn-light rounded-pill px-3'
            ]) ?>
        </div>
    </div>

    <!-- Sesi Makan Aktif Hari Ini -->
    <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4">
        <h6 class="fw-bold text-dark mb-3">
            <i class="fas fa-clock text-warning me-2"></i>Sesi Makan Pondok Terjadwal
        </h6>

        <div class="row g-3">
            <?php if (!empty($sesiMakanList)): ?>
                <?php foreach ($sesiMakanList as $sesi): ?>
                    <div class="col-12 col-md-4">
                        <div class="p-3 border rounded-3 bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-warning text-dark fw-bold mb-1">
                                    <i class="fas fa-utensils me-1"></i><?= Html::encode($sesi->nama_sesi) ?>
                                </span>
                                <div class="small text-muted">
                                    Jam: <b><?= substr($sesi->waktu_mulai, 0, 5) ?> - <?= substr($sesi->waktu_selesai, 0, 5) ?> WIB</b>
                                </div>
                            </div>
                            <div>
                                <?= Html::a('<i class="fas fa-qrcode me-1"></i> Scanner', ['/sesi-absensi/scan', 'id' => $sesi->id], [
                                    'class' => 'btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-sm',
                                    'target' => '_blank'
                                ]) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="small text-muted mb-0 fst-italic">Belum ada sesi makan terjadwal aktif. Buka menu Sesi Absensi untuk membuat jadwal makan baru.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Live Scan Feed Table -->
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-list-check text-success me-2"></i>Log Pengambilan Jatah Makan Santri Hari Ini
                </h5>
                <p class="text-muted small mb-0">Catatan realtime santri yang telah men-scan barcode/kartu makannya di dapur ini.</p>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 rounded-pill">
                <i class="fas fa-check-circle me-1"></i><?= $persenMakan ?>% Dari Total <?= number_format($totalSantriDapur) ?> Santri
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="width: 50px;">No</th>
                        <th>Waktu Scan</th>
                        <th>Santri</th>
                        <th>NIS</th>
                        <th>Kamar & Komplek</th>
                        <th>Sesi Makan</th>
                        <th class="text-end pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($riwayatScan)): ?>
                        <?php $no = 1; foreach ($riwayatScan as $item): ?>
                            <tr>
                                <td class="ps-4 text-muted small"><?= $no++ ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace">
                                        <i class="fas fa-clock text-info me-1"></i><?= date('H:i:s', strtotime($item['waktu_scan'])) ?> WIB
                                    </span>
                                </td>
                                <td>
                                    <b><?= Html::encode($item['nama_lengkap']) ?></b>
                                </td>
                                <td>
                                    <span class="font-monospace text-muted"><?= Html::encode($item['nis']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border me-1">
                                        <i class="fas fa-bed text-success me-1"></i><?= Html::encode($item['kamar'] ?: '-') ?>
                                    </span>
                                    <small class="text-muted"><?= Html::encode($item['komplek'] ?: '-') ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-warning bg-opacity-10 text-dark fw-bold">
                                        <?= Html::encode($item['nama_sesi']) ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <span class="badge bg-success text-white rounded-pill px-3 py-1">
                                        <i class="fas fa-check me-1"></i> Sukses Ambil
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-bowl-rice fa-3x mb-3 opacity-50"></i>
                                <h6 class="fw-bold">Belum Ada Pengambilan Jatah Makan Hari Ini</h6>
                                <p class="small text-muted mb-0">Data akan terisi secara realtime saat santri melakukan scan di scanner makan dapur ini.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
