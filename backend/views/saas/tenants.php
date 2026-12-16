<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Daftar Seluruh Tenant — Cendekia SaaS';
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Kelola Tenant';
?>

<div class="saas-tenants container-fluid px-0">
    <!-- Page Header Uniform -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1 d-flex align-items-center">
                <i class="fas fa-building-columns text-success me-2"></i> Pengelolaan Seluruh Tenant Yayasan
            </h3>
            <p class="text-muted small mb-0">Total <?= count($tenants) ?> yayasan / madrasah / pesantren terdaftar dalam platform multi-tenant.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Onboarding Tenant Baru', ['create-tenant'], [
                'class' => 'btn btn-success fw-bold shadow-sm px-3 py-2',
                'style' => 'background: var(--grad-primary); border: 1px solid var(--emerald-600); border-radius: var(--radius-md);'
            ]) ?>
        </div>
    </div>

    <!-- Filter Tab Bar Uniform -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: var(--radius-xl);">
        <div class="card-body py-2 px-3">
            <div class="nav nav-pills">
                <?= Html::a('Semua Tenant (' . count($tenants) . ')', ['tenants'], ['class' => 'nav-link ' . (empty($currentFilter) ? 'active' : '')]) ?>
                <?= Html::a('Aktif', ['tenants', 'status' => 'active'], ['class' => 'nav-link ' . ($currentFilter === 'active' ? 'active' : '')]) ?>
                <?= Html::a('Ditangguhkan', ['tenants', 'status' => 'suspended'], ['class' => 'nav-link ' . ($currentFilter === 'suspended' ? 'active' : '')]) ?>
                <?= Html::a('Provisioning', ['tenants', 'status' => 'provisioning'], ['class' => 'nav-link ' . ($currentFilter === 'provisioning' ? 'active' : '')]) ?>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Tenant Uniform -->
    <div class="card shadow-sm border-0" style="border-radius: var(--radius-xl); overflow: hidden;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Yayasan / Lembaga</th>
                            <th>Subdomain & Domain</th>
                            <th>Database Terisolasi</th>
                            <th>Paket Langganan</th>
                            <th>Status</th>
                            <th>Terdaftar</th>
                            <th class="text-center" style="width: 140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($tenants)): ?>
                            <?php foreach ($tenants as $idx => $t): ?>
                                <tr>
                                    <td class="text-muted fw-bold"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= Html::encode($t->name) ?></div>
                                        <small class="text-muted"><i class="fas fa-envelope me-1"></i><?= Html::encode($t->email) ?> &bull; <?= Html::encode($t->phone) ?></small>
                                    </td>
                                    <td>
                                        <div><span class="badge badge-light border text-dark fw-medium px-2 py-1"><?= Html::encode($t->subdomain) ?>.cendekia.id</span></div>
                                        <?php if (!empty($t->custom_domain)): ?>
                                            <div class="mt-1"><small class="badge badge-warning text-dark"><i class="fas fa-globe me-1"></i><?= Html::encode($t->custom_domain) ?></small></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <code class="text-success fw-bold bg-light px-2 py-1 border rounded"><?= Html::encode($t->db_name) ?></code>
                                        <div class="small text-muted mt-1"><?= Html::encode($t->db_host) ?>:<?= Html::encode($t->db_port) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-info px-2 py-1"><?= Html::encode($t->plan ? $t->plan->name : 'N/A') ?></span>
                                        <?php if ($t->plan): ?>
                                            <div class="small text-muted mt-1">Limit <?= $t->plan->max_students ?> Santri</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($t->status === 'active'): ?>
                                            <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle me-1"></i>Aktif</span>
                                        <?php elseif ($t->status === 'suspended'): ?>
                                            <span class="badge badge-danger px-2 py-1"><i class="fas fa-ban me-1"></i>Ditangguhkan</span>
                                        <?php elseif ($t->status === 'provisioning'): ?>
                                            <span class="badge badge-warning px-2 py-1"><i class="fas fa-spinner fa-spin me-1"></i>Provisioning</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary px-2 py-1"><?= Html::encode($t->status) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?= date('d M Y', strtotime($t->created_at)) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?= Html::a('<i class="fas fa-sliders-h me-1"></i> Kelola', ['view-tenant', 'id' => $t->id], [
                                            'class' => 'btn btn-sm btn-outline-success fw-semibold'
                                        ]) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fas fa-folder-open fa-3x mb-3 text-muted"></i>
                                    <p class="mb-0">Tidak ada data tenant yang cocok dengan kriteria filter.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
