<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Health Check & Status Database — Cendekia SaaS';
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Health Check';
?>

<div class="saas-health container-fluid px-0">
    <!-- Page Header Uniform -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1 d-flex align-items-center">
                <i class="fas fa-heartbeat text-danger me-2"></i> Health Check & Status Infrastruktur Multi-Tenant
            </h3>
            <p class="text-muted small mb-0">Inspeksi konektivitas database seluruh tenant secara real-time dan status kesiapan backup.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-sync-alt me-1"></i> Refresh Status', ['health'], [
                'class' => 'btn btn-outline-success fw-semibold shadow-sm'
            ]) ?>
        </div>
    </div>

    <!-- Status Backup System -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100" style="border-radius: var(--radius-xl); overflow: hidden; border-left: 4px solid var(--emerald-600) !important;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-dark mb-3 d-flex align-items-center">
                        <i class="fas fa-tools text-success me-2"></i> Utilitas Database Dump Engine
                    </h6>
                    <?php if ($pgDumpExists): ?>
                        <div class="d-flex align-items-center text-success">
                            <i class="fas fa-check-circle fa-2x me-3"></i>
                            <div>
                                <strong class="text-dark">PostgreSQL pg_dump Engine Terdeteksi</strong><br>
                                <small class="text-muted"><code>C:\Program Files\PostgreSQL\18\bin\pg_dump.exe</code> siap digunakan untuk backup terjadwal.</small>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-danger d-flex align-items-center">
                            <i class="fas fa-exclamation-circle fa-2x me-3"></i>
                            <div>
                                <strong>Binary pg_dump Tidak Ditemukan!</strong><br>
                                <small class="text-muted">Pastikan path PostgreSQL telah ditambahkan ke environment system.</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100" style="border-radius: var(--radius-xl); overflow: hidden; border-left: 4px solid var(--gold-500) !important;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-dark mb-3 d-flex align-items-center">
                        <i class="fas fa-archive text-warning me-2"></i> Backup Snapshot Database Terakhir
                    </h6>
                    <?php if ($latestBackup): ?>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-file-zipper fa-2x me-3 text-warning"></i>
                            <div>
                                <strong class="text-dark"><?= Html::encode($latestBackup['file']) ?></strong> (<?= $latestBackup['size_mb'] ?> MB)<br>
                                <small class="text-muted">Dibuat pada: <?= $latestBackup['date'] ?></small>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-muted">Belum ada file backup snapshot ditemukan di direktori backup.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Status Koneksi Database Tenant -->
    <div class="card shadow-sm border-0" style="border-radius: var(--radius-xl); overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                <i class="fas fa-server text-success me-2"></i> Status Konektivitas Database Tenant
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tenant Yayasan</th>
                            <th>Nama Database</th>
                            <th>Status Koneksi</th>
                            <th>Total Tabel</th>
                            <th>Latency Query</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($healthResults as $hr): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark"><?= Html::encode($hr['tenant']->name) ?></div>
                                    <small class="text-muted"><code><?= Html::encode($hr['tenant']->code) ?></code></small>
                                </td>
                                <td>
                                    <code class="text-success fw-bold"><?= Html::encode($hr['tenant']->db_name) ?></code>
                                </td>
                                <td>
                                    <?php if ($hr['status'] === 'OK'): ?>
                                        <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle me-1"></i>Online / Sehat</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger px-2 py-1"><i class="fas fa-times-circle me-1"></i>Gagal Koneksi</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-light border text-dark fw-bold"><?= (int)($hr['tables_count'] ?? $hr['tables'] ?? 0) ?> Tabel</span>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?= $hr['latency_ms'] ?? 0 ?> ms</span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= Html::encode($hr['message'] ?? $hr['error'] ?? 'Normal') ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
