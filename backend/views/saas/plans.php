<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\saas\SaasPlan;

$this->title = 'Paket Berlangganan & Limitasi — Cendekia SaaS';
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Paket & Limitasi';

$countAll = count($plans);
$countSekolah = count(array_filter($plans, fn($p) => $p->category === SaasPlan::CATEGORY_SEKOLAH));
$countPesantren = count(array_filter($plans, fn($p) => $p->category === SaasPlan::CATEGORY_PESANTREN));
$countYayasan = count(array_filter($plans, fn($p) => $p->category === SaasPlan::CATEGORY_YAYASAN));
?>

<div class="saas-plans container-fluid px-0">
    <!-- Page Header Uniform -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1 d-flex align-items-center">
                <i class="fas fa-tags text-warning me-2"></i> Pengaturan Paket & Segmentasi Layanan SaaS
            </h3>
            <p class="text-muted small mb-0">Kelola paket langganan berdasarkan kebutuhan: Khusus Sekolah Saja, Khusus Pesantren Saja, atau Yayasan Terpadu (All-in-One).</p>
        </div>
    </div>

    <!-- Category Filter Buttons -->
    <div class="d-flex gap-2 mb-4 flex-wrap align-items-center">
        <span class="text-muted small fw-bold me-1"><i class="fas fa-filter me-1"></i> Filter Kategori:</span>
        <button type="button" class="btn btn-sm btn-dark px-3 fw-semibold rounded-pill filter-btn active" data-filter="all">
            Semua Paket (<?= $countAll ?>)
        </button>
        <button type="button" class="btn btn-sm btn-outline-warning px-3 fw-semibold rounded-pill filter-btn text-dark" data-filter="yayasan">
            <i class="fas fa-building-columns text-warning me-1"></i> Yayasan Terpadu (<?= $countYayasan ?>)
        </button>
        <button type="button" class="btn btn-sm btn-outline-primary px-3 fw-semibold rounded-pill filter-btn" data-filter="sekolah">
            <i class="fas fa-graduation-cap me-1"></i> Sekolah Saja (<?= $countSekolah ?>)
        </button>
        <button type="button" class="btn btn-sm btn-outline-success px-3 fw-semibold rounded-pill filter-btn" data-filter="pesantren">
            <i class="fas fa-mosque me-1"></i> Pesantren Saja (<?= $countPesantren ?>)
        </button>
    </div>

    <div class="row g-4" id="plansContainer">
        <?php foreach ($plans as $p): ?>
            <div class="col-lg-4 col-md-6 plan-card-col" data-category="<?= Html::encode($p->category) ?>">
                <div class="card shadow-sm border-0 h-100 <?= $p->slug === 'enterprise' ? 'shadow-lg' : '' ?>" style="border-radius: var(--radius-xl); overflow: hidden; <?= $p->slug === 'enterprise' ? 'border: 2px solid var(--gold-400) !important;' : '' ?>">
                    <div class="card-header bg-white py-4 text-center border-bottom position-relative">
                        <!-- Category Badge -->
                        <div class="mb-2 d-flex justify-content-center gap-1 flex-wrap">
                            <?= $p->getCategoryBadgeHtml() ?>
                            <?php if (!empty($p->badge)): ?>
                                <span class="badge bg-light text-dark border fw-bold">
                                    <i class="fas fa-star text-warning me-1"></i><?= Html::encode($p->badge) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h4 class="fw-bold text-dark mb-1"><?= Html::encode($p->name) ?></h4>
                        <?php if (!empty($p->tagline)): ?>
                            <div class="small text-success fw-semibold mb-2"><?= Html::encode($p->tagline) ?></div>
                        <?php endif; ?>
                        <p class="text-muted small mb-0" style="min-height: 38px;"><?= Html::encode($p->description) ?></p>
                    </div>

                    <div class="card-body text-center p-4 d-flex flex-column">
                        <div class="fw-bold mb-1" style="font-size: 1.85rem; color: var(--emerald-900);">
                            Rp <?= number_format($p->price_monthly, 0, ',', '.') ?>
                            <span class="text-muted fs-6 fw-normal">/bulan</span>
                        </div>
                        <div class="text-success small fw-semibold mb-3">
                            atau Rp <?= number_format($p->price_yearly, 0, ',', '.') ?>/tahun (Hemat 2 Bulan)
                        </div>

                        <hr class="my-3">

                        <!-- Limitasi Kuota -->
                        <ul class="list-unstyled text-start mb-4 small flex-grow-1">
                            <li class="mb-2 d-flex align-items-center">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <span><strong>Maks. <?= $p->max_units ?></strong> Unit Lembaga</span>
                            </li>
                            <li class="mb-2 d-flex align-items-center">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <span><strong>Maks. <?= number_format($p->max_students) ?></strong> Santri / Siswa Aktif</span>
                            </li>
                            <li class="mb-2 d-flex align-items-center">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <span><strong>Maks. <?= $p->max_users ?></strong> Akun User (Admin, Guru, Staf)</span>
                            </li>
                            <li class="mb-2 d-flex align-items-center">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <span>Penyimpanan Berkas: <strong><?= round($p->storage_limit_mb / 1024, 1) ?> GB</strong></span>
                            </li>
                        </ul>

                        <!-- Fitur Modul -->
                        <div class="text-start mb-3">
                            <div class="text-xs fw-bold text-muted text-uppercase mb-2" style="letter-spacing: 0.05em;">Modul Tersedia:</div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($p->getFeaturesList() as $f): ?>
                                    <span class="badge badge-light border text-dark fw-medium" style="font-size: 11px;">
                                        <?= Html::encode(str_replace('_', ' ', $f)) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-white border-top text-center py-3">
                        <?= Html::a('<i class="fas fa-edit me-1"></i> Edit Paket & Limit', ['update-plan', 'id' => $p->id], [
                            'class' => 'btn btn-outline-success w-100 fw-semibold',
                            'style' => 'border-radius: var(--radius-md);'
                        ]) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var filterButtons = document.querySelectorAll('.filter-btn');
    var cards = document.querySelectorAll('.plan-card-col');

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterButtons.forEach(function (b) {
                b.classList.remove('active', 'btn-dark');
                if (b.dataset.filter === 'yayasan') b.className = 'btn btn-sm btn-outline-warning px-3 fw-semibold rounded-pill filter-btn text-dark';
                else if (b.dataset.filter === 'sekolah') b.className = 'btn btn-sm btn-outline-primary px-3 fw-semibold rounded-pill filter-btn';
                else if (b.dataset.filter === 'pesantren') b.className = 'btn btn-sm btn-outline-success px-3 fw-semibold rounded-pill filter-btn';
                else b.className = 'btn btn-sm btn-outline-secondary px-3 fw-semibold rounded-pill filter-btn';
            });

            this.classList.add('active');
            if (this.dataset.filter === 'yayasan') this.className = 'btn btn-sm btn-warning px-3 fw-bold rounded-pill filter-btn text-dark active shadow-sm';
            else if (this.dataset.filter === 'sekolah') this.className = 'btn btn-sm btn-primary px-3 fw-bold rounded-pill filter-btn text-white active shadow-sm';
            else if (this.dataset.filter === 'pesantren') this.className = 'btn btn-sm btn-success px-3 fw-bold rounded-pill filter-btn text-white active shadow-sm';
            else this.className = 'btn btn-sm btn-dark px-3 fw-semibold rounded-pill filter-btn active shadow-sm';

            var filter = this.dataset.filter;
            cards.forEach(function (c) {
                if (filter === 'all' || c.dataset.category === filter) {
                    c.style.display = '';
                } else {
                    c.style.display = 'none';
                }
            });
        });
    });
});
</script>
