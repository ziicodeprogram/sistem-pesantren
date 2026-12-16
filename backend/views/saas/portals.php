<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\saas\SaasTenant;

/* @var $this yii\web\View */
/* @var $tenants common\models\saas\SaasTenant[] */
/* @var $totalTenants int */
/* @var $activeTenants int */
/* @var $category string|null */
/* @var $search string|null */

$this->title = 'Direktori Lembaga & Shortcut Akses Tenant — Cendekia SaaS';
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Direktori & Shortcut Tenant';

$templateOptions = SaasTenant::getTemplateList();
?>

<div class="saas-portals container-fluid px-0">
    <!-- Header Hero Banner with Royal Emerald & Gold Theme -->
    <div class="card mb-4 border-0" style="background: var(--grad-hero); border-radius: var(--radius-xl); border: 1.5px solid var(--border-gold); box-shadow: var(--shadow-lg); overflow: hidden;">
        <div class="card-body p-4 p-md-5 d-flex flex-wrap justify-content-between align-items-center position-relative">
            <div style="z-index: 2;">
                <div class="d-inline-flex align-items-center mb-2 px-3 py-1 rounded-pill" style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(251, 191, 36, 0.4);">
                    <i class="fas fa-compass text-warning me-2"></i>
                    <span class="text-white small fw-bold" style="letter-spacing: 0.05em;">DIREKTORI & SHORTCUT PORTAL MULTI-TENANT</span>
                </div>
                <h2 class="fw-bold text-white mb-2" style="letter-spacing: -0.02em;">
                    Pusat Pintasan Akses Landing Page & Backend Tenant
                </h2>
                <p class="text-white-50 mb-0" style="max-width: 680px; font-size: 0.95rem;">
                    Buka secara instan landing page promosi mandiri sekolah atau akses langsung ke dashboard operasional backend SIAKAD masing-masing yayasan dan pesantren pelanggan.
                </p>
            </div>
            <div class="mt-4 mt-lg-0 d-flex flex-wrap gap-2" style="z-index: 2;">
                <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Onboarding Tenant Baru', ['/saas/create-tenant'], [
                    'class' => 'btn btn-warning fw-bold shadow-sm px-4 py-2 text-dark',
                    'style' => 'background: var(--grad-gold); border: 1px solid var(--gold-600); border-radius: var(--radius-md);'
                ]) ?>
                <?= Html::a('<i class="fas fa-school me-1"></i> Daftar Tabel Tenant', ['/saas/tenants'], [
                    'class' => 'btn btn-outline-light fw-bold px-3 py-2',
                    'style' => 'border-radius: var(--radius-md); backdrop-filter: blur(5px);'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: var(--radius-xl);">
        <div class="card-body p-4">
            <form method="get" action="<?= Url::to(['/saas/portals']) ?>" class="row g-3 align-items-center">
                <!-- Search Input -->
                <div class="col-lg-5 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                        <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Cari nama lembaga, kode, subdomain, domain..." value="<?= Html::encode($search ?? '') ?>">
                        <?php if (!empty($search) || !empty($category)): ?>
                            <a href="<?= Url::to(['/saas/portals']) ?>" class="btn btn-outline-secondary" title="Reset Filter"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Category Pills Filter -->
                <div class="col-lg-5 col-md-6">
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        <span class="text-muted small fw-bold me-2"><i class="fas fa-filter text-success me-1"></i>Kategori:</span>
                        <a href="<?= Url::to(['/saas/portals', 'q' => $search]) ?>" 
                           class="btn btn-sm <?= empty($category) ? 'btn-success fw-bold text-white' : 'btn-outline-secondary' ?>" 
                           style="border-radius: 20px; font-size: 0.78rem;">
                            Semua (<?= $totalTenants ?>)
                        </a>
                        <a href="<?= Url::to(['/saas/portals', 'category' => 'sekolah', 'q' => $search]) ?>" 
                           class="btn btn-sm <?= $category === 'sekolah' ? 'btn-primary fw-bold text-white' : 'btn-outline-secondary' ?>" 
                           style="border-radius: 20px; font-size: 0.78rem;">
                            <i class="fas fa-graduation-cap me-1"></i> Sekolah Saja
                        </a>
                        <a href="<?= Url::to(['/saas/portals', 'category' => 'pesantren', 'q' => $search]) ?>" 
                           class="btn btn-sm <?= $category === 'pesantren' ? 'btn-success fw-bold text-white' : 'btn-outline-secondary' ?>" 
                           style="border-radius: 20px; font-size: 0.78rem;">
                            <i class="fas fa-mosque me-1"></i> Pesantren Saja
                        </a>
                        <a href="<?= Url::to(['/saas/portals', 'category' => 'yayasan', 'q' => $search]) ?>" 
                           class="btn btn-sm <?= $category === 'yayasan' ? 'btn-warning fw-bold text-dark' : 'btn-outline-secondary' ?>" 
                           style="border-radius: 20px; font-size: 0.78rem;">
                            <i class="fas fa-building-columns me-1"></i> Yayasan Terpadu
                        </a>
                    </div>
                </div>

                <div class="col-lg-2 text-lg-end">
                    <button type="submit" class="btn btn-emerald w-100 fw-bold" style="border-radius: var(--radius-md);">
                        <i class="fas fa-filter me-1"></i> Terapkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Grid Card Tenants & Direct Shortcuts -->
    <?php if (empty($tenants)): ?>
        <div class="card shadow-sm border-0 text-center p-5" style="border-radius: var(--radius-xl);">
            <div class="card-body">
                <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px; background: var(--emerald-50); color: var(--emerald-700);">
                    <i class="fas fa-school fa-2x"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Tidak Ditemukan Lembaga Pendidikan</h5>
                <p class="text-muted small mb-3">Tidak ada data tenant yang cocok dengan kata kunci atau filter pencarian Anda.</p>
                <a href="<?= Url::to(['portals']) ?>" class="btn btn-outline-success btn-sm fw-bold px-3 py-2">
                    <i class="fas fa-sync me-1"></i> Reset Pencarian
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($tenants as $t): ?>
                <?php
                $planCategory = $t->getCategory();
                $isPesantren = ($planCategory === 'pesantren');
                $isSekolah = ($planCategory === 'sekolah');
                
                $badgeBg = $isPesantren ? 'badge-success' : ($isSekolah ? 'badge-primary' : 'badge-warning text-dark');
                $categoryLabel = $isPesantren ? 'Pesantren Saja' : ($isSekolah ? 'Sekolah Saja' : 'Yayasan Terpadu');
                $categoryIcon = $isPesantren ? 'fa-mosque' : ($isSekolah ? 'fa-graduation-cap' : 'fa-building-columns');
                
                $landingUrl = $t->getLandingUrl();
                $backendUrl = $t->getBackendUrl();

                $curTemplate = $t->landing_template ?: 'pesantren';
                $templateLabel = $templateOptions[$curTemplate] ?? 'Pesantren Islami';
                ?>
                <div class="col-xl-6 col-12">
                    <div class="card h-100 shadow-sm border-0 rounded-4 transition-hover" style="border-top: 4px solid <?= $isPesantren ? 'var(--emerald-600)' : ($isSekolah ? '#2563eb' : '#f59e0b') ?> !important; background: #ffffff;">
                        <div class="card-body p-4">
                            <!-- Card Header: Title & Badges -->
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" 
                                         style="width: 48px; height: 48px; background: <?= $isPesantren ? 'var(--emerald-700)' : ($isSekolah ? '#1e40af' : '#0f766e') ?>; font-size: 1.2rem;">
                                        <i class="fas <?= $categoryIcon ?>"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold text-dark mb-1">
                                            <?= Html::encode($t->name) ?>
                                        </h5>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="badge badge-light border text-dark" style="font-size: 0.75rem;">
                                                <i class="fas fa-tag text-muted me-1"></i><code><?= Html::encode($t->code) ?></code>
                                            </span>
                                            <span class="badge <?= $badgeBg ?>" style="font-size: 0.72rem;">
                                                <i class="fas <?= $categoryIcon ?> me-1"></i><?= $categoryLabel ?>
                                            </span>
                                            <?php if ($t->status === SaasTenant::STATUS_ACTIVE): ?>
                                                <span class="badge badge-success px-2 py-1" style="font-size: 0.72rem;">
                                                    <i class="fas fa-check-circle me-1"></i>Aktif
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-danger px-2 py-1" style="font-size: 0.72rem;">
                                                    <i class="fas fa-pause-circle me-1"></i><?= ucfirst($t->status) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item py-2" href="<?= Url::to(['/saas/landing-config', 'id' => $t->id]) ?>">
                                                <i class="fas fa-palette text-warning me-2"></i> Edit Konten Landing Page
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-2" href="<?= Url::to(['/saas/view-tenant', 'id' => $t->id]) ?>">
                                                <i class="fas fa-eye text-primary me-2"></i> Rincian & Pengaturan Tenant
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-2" href="<?= Url::to(['/saas/domains']) ?>">
                                                <i class="fas fa-globe text-info me-2"></i> Kelola Domain
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Info Grid -->
                            <div class="bg-light p-3 rounded-3 mb-4" style="font-size: 0.85rem;">
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block small">Paket Berlangganan:</span>
                                        <strong class="text-dark"><?= Html::encode($t->plan ? $t->plan->name : 'Custom') ?></strong>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block small">Database Terisolasi:</span>
                                        <code class="text-success fw-bold"><?= Html::encode($t->db_name) ?></code>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block small">Subdomain Platform:</span>
                                        <code class="text-primary"><?= Html::encode($t->subdomain) ?>.cendekia.id</code>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block small">Custom Domain:</span>
                                        <?php if (!empty($t->custom_domain)): ?>
                                            <span class="text-dark fw-bold"><?= Html::encode($t->custom_domain) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted font-italic">Belum dikonfigurasi</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Pilihan Template Landing Page -->
                            <div class="mb-4 p-3 border rounded-3 bg-white" style="border-left: 3px solid #f59e0b !important;">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <span class="text-muted small d-block">Template Desain Landing Page:</span>
                                        <strong class="text-dark small d-flex align-items-center gap-1">
                                            <i class="fas fa-palette text-warning"></i> <?= Html::encode($templateLabel) ?>
                                        </strong>
                                    </div>

                                    <!-- Quick Switch Form & Edit Button -->
                                    <div class="d-flex align-items-center gap-2">
                                        <a href="<?= Url::to(['/saas/landing-config', 'id' => $t->id]) ?>" class="btn btn-sm btn-outline-warning text-dark fw-bold shadow-sm" style="font-size: 0.78rem;" title="Edit narasi, kontak, dan konten landing page">
                                            <i class="fas fa-edit me-1 text-warning"></i> Edit Konten
                                        </a>
                                        <form method="post" action="<?= Url::to(['/saas/update-tenant-template', 'id' => $t->id]) ?>" class="d-flex align-items-center m-0">
                                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                            <select name="landing_template" class="form-select form-select-sm" style="width: auto; font-size: 0.78rem;" onchange="this.form.submit()" title="Ganti preset template desain">
                                                <?php foreach ($templateOptions as $val => $text): ?>
                                                    <option value="<?= $val ?>" <?= $curTemplate === $val ? 'selected' : '' ?>>
                                                        <?= Html::encode($text) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- DUAL DIRECT ACTION SHORTCUT BUTTONS -->
                            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                                <!-- Tombol 1: Buka Landing Page Sekolah -->
                                <a href="<?= $landingUrl ?>" target="_blank" 
                                   class="btn btn-outline-primary fw-bold flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2 py-2" 
                                   style="border-radius: var(--radius-md);" 
                                   title="Buka Website Landing Page Promosi Mandiri <?= Html::encode($t->name) ?> (Buka Tab Baru)">
                                    <i class="fas fa-globe fa-lg text-primary"></i>
                                    <span>Landing Page Publik</span>
                                    <i class="fas fa-external-link-alt small opacity-75"></i>
                                </a>

                                <!-- Tombol 2: Buka Backend SIAKAD Tenant -->
                                <a href="<?= $backendUrl ?>" target="_blank" 
                                   class="btn btn-success fw-bold flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2 py-2 text-white shadow-sm" 
                                   style="background: var(--grad-primary); border: 1px solid var(--emerald-600); border-radius: var(--radius-md);" 
                                   title="Buka Portal Login / Dashboard SIAKAD Operasional <?= Html::encode($t->name) ?> (Buka Tab Baru)">
                                    <i class="fas fa-cubes fa-lg text-warning"></i>
                                    <span>Backend SIAKAD</span>
                                    <i class="fas fa-external-link-alt small opacity-75"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
