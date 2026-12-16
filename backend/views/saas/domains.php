<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Pengelolaan Domain & DNS — Cendekia SaaS';
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Domain & DNS';
?>

<div class="saas-domains container-fluid px-0">
    <!-- Page Header Uniform -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1 d-flex align-items-center">
                <i class="fas fa-globe text-info me-2"></i> Pengelolaan Subdomain & Custom Domain Pelanggan
            </h3>
            <p class="text-muted small mb-0">Kelola pemetaan domain penyewa dan panduan verifikasi DNS CNAME / A Record untuk yayasan.</p>
        </div>
    </div>

    <!-- Petunjuk Konfigurasi DNS untuk Custom Domain -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: var(--radius-xl); background: #f8fafc; border-left: 4px solid var(--emerald-600) !important;">
        <div class="card-body p-4">
            <h6 class="fw-bold text-dark mb-2 d-flex align-items-center">
                <i class="fas fa-network-wired text-success me-2"></i> Panduan Routing DNS untuk Tenant Yayasan
            </h6>
            <p class="small text-muted mb-3">Untuk menghubungkan custom domain milik yayasan (misal <code>akademik.yayasana.sch.id</code>), pihak yayasan cukup menambahkan DNS record berikut pada penyedia domain mereka:</p>
            <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white mb-0" style="border-radius: var(--radius-md);">
                    <thead>
                        <tr>
                            <th>Tipe Record</th>
                            <th>Host / Name</th>
                            <th>Nilai / Target (CNAME)</th>
                            <th>TTL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><span class="badge badge-info">CNAME</span></td>
                            <td><code>akademik</code> (atau subdomain yayasan)</td>
                            <td><code class="text-success fw-bold">cname.cendekia.id</code> atau <code>app.cendekia.id</code></td>
                            <td><code>3600</code> (Otomatis)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tabel Domain Terdaftar -->
    <div class="card shadow-sm border-0" style="border-radius: var(--radius-xl); overflow: hidden;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Nama Domain</th>
                            <th>Tenant Terkait</th>
                            <th>Tipe Domain</th>
                            <th>Status Verifikasi</th>
                            <th>SSL / HTTPS</th>
                            <th>Terdaftar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($domains)): ?>
                            <?php foreach ($domains as $idx => $d): ?>
                                <tr>
                                    <td class="text-muted fw-bold"><?= $idx + 1 ?></td>
                                    <td>
                                        <a href="http://<?= Html::encode($d->domain_name) ?>" target="_blank" class="fw-bold text-success text-decoration-none">
                                            <?= Html::encode($d->domain_name) ?> <i class="fas fa-external-link-alt small ms-1"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <?= $d->tenant ? Html::a(Html::encode($d->tenant->name), ['view-tenant', 'id' => $d->tenant->id], ['class' => 'fw-semibold text-dark text-decoration-none']) : '-' ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark fw-medium"><?= ucfirst(Html::encode($d->domain_type)) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($d->is_verified): ?>
                                            <span class="badge badge-success"><i class="fas fa-check-circle me-1"></i>Terverifikasi</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning"><i class="fas fa-clock me-1"></i>Menunggu Verifikasi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($d->is_ssl_active): ?>
                                            <span class="badge badge-success"><i class="fas fa-lock me-1"></i>Aktif</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><i class="fas fa-unlock me-1"></i>Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?= date('d M Y', strtotime($d->created_at)) ?></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">Belum ada domain terdaftar.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
