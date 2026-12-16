<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'SaaS Platform Control Panel — Cendekia';
$this->params['breadcrumbs'][] = 'SaaS Control Panel';
?>

<div class="saas-dashboard container-fluid px-0">
    <!-- Header Hero Banner with Royal Emerald & Gold Theme -->
    <div class="card mb-4 border-0" style="background: var(--grad-hero); border-radius: var(--radius-xl); border: 1.5px solid var(--border-gold); box-shadow: var(--shadow-lg); overflow: hidden;">
        <div class="card-body p-4 p-md-5 d-flex flex-wrap justify-content-between align-items-center position-relative">
            <div style="z-index: 2;">
                <div class="d-inline-flex align-items-center mb-2 px-3 py-1 rounded-pill" style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(251, 191, 36, 0.4);">
                    <i class="fas fa-crown text-warning me-2"></i>
                    <span class="text-white small fw-bold" style="letter-spacing: 0.05em;">CENDEKIA SAAS CLOUD PLATFORM</span>
                </div>
                <h2 class="fw-bold text-white mb-2" style="letter-spacing: -0.02em;">
                    Pusat Kendali Bisnis & Multi-Tenant Yayasan
                </h2>
                <p class="text-white-50 mb-0" style="max-width: 650px; font-size: 0.95rem;">
                    Kelola seluruh yayasan, madrasah, dan pesantren pelanggan Cendekia. Monitoring database terisolasi, paket berlangganan, serta performa layanan secara terpusat.
                </p>
            </div>
            <div class="mt-4 mt-lg-0 d-flex flex-wrap gap-2" style="z-index: 2;">
                <?= Html::a('<i class="fas fa-compass me-1 text-warning"></i> Portal & Shortcut Sekolah', ['portals'], [
                    'class' => 'btn btn-outline-light fw-bold px-3 py-2 text-white',
                    'style' => 'border-radius: var(--radius-md); backdrop-filter: blur(5px);'
                ]) ?>
                <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Onboarding Tenant Baru', ['create-tenant'], [
                    'class' => 'btn btn-warning fw-bold shadow-sm px-4 py-2 text-dark',
                    'style' => 'background: var(--grad-gold); border: 1px solid var(--gold-600); border-radius: var(--radius-md);'
                ]) ?>
                <?= Html::a('<i class="fas fa-heartbeat me-1"></i> Health Database', ['health'], [
                    'class' => 'btn btn-outline-light fw-bold px-3 py-2',
                    'style' => 'border-radius: var(--radius-md); backdrop-filter: blur(5px);'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- KPI Metric Cards Uniform -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Total Tenant -->
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 shadow-sm border-0" style="border-radius: var(--radius-xl); border-top: 4px solid var(--emerald-600) !important; background: #ffffff;">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 0.05em;">Total Pelanggan Tenant</div>
                        <h3 class="fw-bold mb-1 text-dark"><?= number_format($totalTenants) ?> <span class="fs-6 fw-normal text-muted">Yayasan</span></h3>
                        <div class="small mt-2">
                            <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle me-1"></i><?= $activeTenants ?> Aktif</span>
                            <?php if ($suspendedTenants > 0): ?>
                                <span class="badge badge-danger px-2 py-1 ms-1"><?= $suspendedTenants ?> Suspend</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; background: var(--emerald-50); color: var(--emerald-700); box-shadow: 0 4px 12px rgba(4, 120, 87, 0.15);">
                        <i class="fas fa-school fa-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Estimasi MRR -->
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 shadow-sm border-0" style="border-radius: var(--radius-xl); border-top: 4px solid var(--gold-500) !important; background: #ffffff;">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 0.05em;">Estimasi Pendapatan MRR</div>
                        <h3 class="fw-bold mb-1 text-dark">Rp <?= number_format($mrr, 0, ',', '.') ?></h3>
                        <div class="small mt-2 text-muted">
                            <i class="fas fa-arrow-trend-up text-success me-1"></i> Langganan aktif berjalan
                        </div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; background: var(--gold-50); color: var(--gold-700); box-shadow: 0 4px 12px rgba(245, 158, 11, 0.15);">
                        <i class="fas fa-money-bill-wave fa-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Paket Berlangganan -->
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 shadow-sm border-0" style="border-radius: var(--radius-xl); border-top: 4px solid var(--sky-500) !important; background: #ffffff;">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 0.05em;">Paket & Entitlement</div>
                        <h3 class="fw-bold mb-1 text-dark"><?= count($plans) ?> <span class="fs-6 fw-normal text-muted">Tiering</span></h3>
                        <div class="small mt-2 text-muted">
                            <span class="badge badge-info px-2 py-1">Starter &bull; Pro &bull; Enterprise</span>
                        </div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; background: var(--sky-50); color: var(--sky-700); box-shadow: 0 4px 12px rgba(14, 165, 233, 0.15);">
                        <i class="fas fa-tags fa-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: Database Multi-Tenant -->
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 shadow-sm border-0" style="border-radius: var(--radius-xl); border-top: 4px solid var(--emerald-800) !important; background: #ffffff;">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 0.05em;">Arsitektur Database</div>
                        <h3 class="fw-bold mb-1 text-dark">PostgreSQL 18</h3>
                        <div class="small mt-2">
                            <span class="badge badge-primary px-2 py-1"><i class="fas fa-shield-halved me-1"></i>Database-per-Tenant</span>
                        </div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; background: rgba(2, 44, 25, 0.08); color: var(--emerald-900); box-shadow: 0 4px 12px rgba(2, 44, 25, 0.15);">
                        <i class="fas fa-database fa-xl"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Bar Uniform -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: var(--radius-xl);">
        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a('<i class="fas fa-school me-1 text-success"></i> Kelola Seluruh Tenant', ['tenants'], ['class' => 'btn btn-light btn-sm fw-bold border']) ?>
                <?= Html::a('<i class="fas fa-tags me-1 text-warning"></i> Paket & Limitasi Kuota', ['plans'], ['class' => 'btn btn-light btn-sm fw-bold border']) ?>
                <?= Html::a('<i class="fas fa-globe me-1 text-info"></i> Domain & DNS Pelanggan', ['domains'], ['class' => 'btn btn-light btn-sm fw-bold border']) ?>
                <?= Html::a('<i class="fas fa-clipboard-list me-1 text-secondary"></i> Platform Audit Log', ['audit-logs'], ['class' => 'btn btn-light btn-sm fw-bold border']) ?>
            </div>
            <div class="d-flex align-items-center">
                <span class="badge badge-success px-3 py-2 fw-semibold" style="border-radius: var(--radius-full);">
                    <i class="fas fa-check-circle me-1"></i> Multi-Tenant Engine Ready
                </span>
            </div>
        </div>
    </div>

    <!-- Main Content: Tenant Table & Audit Log -->
    <div class="row g-4">
        <!-- Daftar Tenant Terbaru -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100" style="border-radius: var(--radius-xl); overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fas fa-building-columns text-success me-2"></i> Daftar Tenant Pelanggan Terbaru
                    </h5>
                    <?= Html::a('Lihat Semua &rarr;', ['tenants'], ['class' => 'btn btn-sm btn-link text-success fw-bold text-decoration-none']) ?>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Yayasan / Sekolah</th>
                                    <th>Subdomain</th>
                                    <th>Database</th>
                                    <th>Paket</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentTenants)): ?>
                                    <?php foreach ($recentTenants as $t): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark"><?= Html::encode($t->name) ?></div>
                                                <small class="text-muted"><i class="fas fa-envelope me-1"></i><?= Html::encode($t->email) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge badge-light border text-dark fw-medium px-2 py-1">
                                                    <?= Html::encode($t->subdomain) ?>.cendekia.id
                                                </span>
                                            </td>
                                            <td>
                                                <code class="text-success fw-bold"><?= Html::encode($t->db_name) ?></code>
                                            </td>
                                            <td>
                                                <span class="badge badge-info"><?= Html::encode($t->plan ? $t->plan->name : 'Custom') ?></span>
                                            </td>
                                            <td>
                                                <?php if ($t->status === 'active'): ?>
                                                    <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle me-1"></i>Aktif</span>
                                                <?php elseif ($t->status === 'suspended'): ?>
                                                    <span class="badge badge-danger px-2 py-1"><i class="fas fa-ban me-1"></i>Ditangguhkan</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning px-2 py-1"><?= Html::encode($t->status) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?= Html::a('<i class="fas fa-eye me-1"></i> Detail', ['view-tenant', 'id' => $t->id], [
                                                    'class' => 'btn btn-sm btn-outline-success fw-semibold'
                                                ]) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Belum ada data tenant terdaftar.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Audit Log Ringkas -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100" style="border-radius: var(--radius-xl); overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fas fa-history text-warning me-2"></i> Log Aktivitas Platform
                    </h5>
                    <?= Html::a('Semua Log &rarr;', ['audit-logs'], ['class' => 'btn btn-sm btn-link text-success fw-bold text-decoration-none']) ?>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php if (!empty($recentLogs)): ?>
                            <?php foreach ($recentLogs as $log): ?>
                                <li class="list-group-item px-4 py-3 border-bottom hover-feed">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge badge-secondary" style="font-size: 10px;"><?= Html::encode($log->action) ?></span>
                                        <small class="text-muted" style="font-size: 11px;"><?= date('d M H:i', strtotime($log->created_at)) ?></small>
                                    </div>
                                    <div class="small text-dark fw-medium"><?= Html::encode($log->description) ?></div>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="list-group-item text-center py-4 text-muted">Belum ada riwayat aktivitas platform.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
