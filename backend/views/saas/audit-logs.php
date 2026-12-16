<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Audit Log Administrator — Cendekia SaaS';
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Audit Log';
?>

<div class="saas-audit-logs container-fluid px-0">
    <!-- Page Header Uniform -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1 d-flex align-items-center">
                <i class="fas fa-clipboard-list text-warning me-2"></i> Audit Log Administrator Platform
            </h3>
            <p class="text-muted small mb-0">Catatan kronologis seluruh aksi administratif platform Cendekia untuk audit kepatuhan & keamanan.</p>
        </div>
    </div>

    <div class="card shadow-sm border-0" style="border-radius: var(--radius-xl); overflow: hidden;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Waktu (WIB)</th>
                            <th>Aksi</th>
                            <th>Deskripsi Aktivitas</th>
                            <th>Tenant Terkait</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logs)): ?>
                            <?php foreach ($logs as $idx => $log): ?>
                                <tr>
                                    <td class="text-muted fw-bold"><?= $idx + 1 ?></td>
                                    <td><small class="text-dark fw-bold"><?= date('d M Y H:i:s', strtotime($log->created_at)) ?></small></td>
                                    <td><span class="badge badge-secondary" style="font-size: 11px;"><?= Html::encode($log->action) ?></span></td>
                                    <td class="fw-medium text-dark"><?= Html::encode($log->description) ?></td>
                                    <td>
                                        <?= $log->tenant ? Html::a(Html::encode($log->tenant->name), ['view-tenant', 'id' => $log->tenant->id], ['class' => 'text-success fw-semibold text-decoration-none']) : '<span class="text-muted">-</span>' ?>
                                    </td>
                                    <td><code><?= Html::encode($log->ip_address ?: '-') ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">Belum ada catatan log aktivitas platform.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
