<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\saas\SaasPlan;

$this->title = 'Edit Paket: ' . $plan->name;
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => 'Paket & Limitasi', 'url' => ['plans']];
$this->params['breadcrumbs'][] = 'Edit ' . $plan->name;

$moduleGroups = SaasPlan::getAllModulesGrouped();
$activeFeatures = $plan->getFeaturesList();
?>

<div class="saas-update-plan container-fluid px-0">
    <div class="card shadow-sm border-0 mx-auto" style="max-width: 900px; border-radius: var(--radius-xl); overflow: hidden;">
        <div class="card-header py-4 px-4 text-white" style="background: var(--grad-hero); border-bottom: 3px solid var(--gold-400);">
            <div class="d-flex align-items-center gap-3">
                <div class="brand-crest" style="width: 48px; height: 48px; min-width: 48px;">
                    <i class="fas fa-edit text-warning fa-lg"></i>
                </div>
                <div>
                    <h5 class="m-0 fw-bold text-white">Edit Paket Berlangganan: <?= Html::encode($plan->name) ?></h5>
                    <small class="text-white-50">Perubahan batas penggunaan dan kategori layanan akan otomatis diberlakukan ke seluruh tenant yang berlangganan paket ini.</small>
                </div>
            </div>
        </div>
        <div class="card-body p-4 p-md-5 bg-white">
            <?= Html::beginForm(['update-plan', 'id' => $plan->id], 'post') ?>

            <div class="row g-3">
                <div class="col-12 mb-1">
                    <h6 class="fw-bold text-dark border-bottom pb-2 d-flex align-items-center">
                        <i class="fas fa-info-circle text-primary me-2"></i> Identitas & Segmentasi Paket
                    </h6>
                </div>

                <div class="col-md-5">
                    <label class="form-label fw-bold">Nama Paket <span class="text-danger">*</span></label>
                    <input type="text" name="SaasPlan[name]" class="form-control" required value="<?= Html::encode($plan->name) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">Slug Unik <span class="text-danger">*</span></label>
                    <input type="text" name="SaasPlan[slug]" class="form-control" required value="<?= Html::encode($plan->slug) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Kategori Layanan <span class="text-danger">*</span></label>
                    <select name="SaasPlan[category]" class="form-select fw-semibold" required>
                        <?php foreach (SaasPlan::getCategoryList() as $catKey => $catLabel): ?>
                            <option value="<?= $catKey ?>" <?= ($plan->category === $catKey) ? 'selected' : '' ?>>
                                <?= Html::encode($catLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-bold">Tagline / Sorotan Singkat</label>
                    <input type="text" name="SaasPlan[tagline]" class="form-control" placeholder="Contoh: Solusi Lengkap Akademik & Rapor Sekolah" value="<?= Html::encode($plan->tagline) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Badge Promosi</label>
                    <input type="text" name="SaasPlan[badge]" class="form-control" placeholder="Contoh: Hemat, Paling Populer" value="<?= Html::encode($plan->badge) ?>">
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold">Deskripsi Paket</label>
                    <textarea name="SaasPlan[description]" class="form-control" rows="2"><?= Html::encode($plan->description) ?></textarea>
                </div>

                <!-- Harga -->
                <div class="col-12 mb-1 mt-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 d-flex align-items-center">
                        <i class="fas fa-money-bill-wave text-success me-2"></i> Struktur Tarif Investasi
                    </h6>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Harga Bulanan (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="SaasPlan[price_monthly]" class="form-control" required value="<?= (int)$plan->price_monthly ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Harga Tahunan (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="SaasPlan[price_yearly]" class="form-control" required value="<?= (int)$plan->price_yearly ?>">
                </div>

                <!-- Limitasi Kuota -->
                <div class="col-12 mb-1 mt-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 d-flex align-items-center">
                        <i class="fas fa-tachometer-alt text-warning me-2"></i> Limitasi Kuota Tenant
                    </h6>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Maks. Unit Pendidikan</label>
                    <input type="number" name="SaasPlan[max_units]" class="form-control" required value="<?= $plan->max_units ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Maks. Santri / Siswa</label>
                    <input type="number" name="SaasPlan[max_students]" class="form-control" required value="<?= $plan->max_students ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Maks. Akun Pengguna</label>
                    <input type="number" name="SaasPlan[max_users]" class="form-control" required value="<?= $plan->max_users ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Penyimpanan Berkas (MB)</label>
                    <input type="number" name="SaasPlan[storage_limit_mb]" class="form-control" required value="<?= $plan->storage_limit_mb ?>">
                    <small class="text-muted">1 GB = 1024 MB</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Urutan Tampil (Sort Order)</label>
                    <input type="number" name="SaasPlan[sort_order]" class="form-control" required value="<?= $plan->sort_order ?>">
                </div>

                <!-- Checklist Fitur Berkelompok -->
                <div class="col-12 mb-1 mt-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 d-flex align-items-center">
                        <i class="fas fa-check-square text-success me-2"></i> Entitlement Modul Berdasarkan Segmentasi
                    </h6>
                </div>

                <?php foreach ($moduleGroups as $groupTitle => $modules): ?>
                    <div class="col-12 mb-2">
                        <div class="p-3 rounded bg-light border">
                            <h6 class="fw-bold text-success mb-2 small text-uppercase" style="letter-spacing: 0.05em;">
                                <i class="fas fa-layer-group me-1"></i> <?= Html::encode($groupTitle) ?>
                            </h6>
                            <div class="row g-2">
                                <?php foreach ($modules as $modKey => $modLabel): ?>
                                    <div class="col-md-6">
                                        <div class="form-check p-2 rounded bg-white border border-light">
                                            <input class="form-check-input ms-0 me-2" type="checkbox" name="features_array[]" value="<?= $modKey ?>" id="mod_<?= $modKey ?>" <?= in_array($modKey, $activeFeatures) ? 'checked' : '' ?>>
                                            <label class="form-check-label text-dark small fw-semibold" for="mod_<?= $modKey ?>" style="cursor: pointer;">
                                                <?= Html::encode($modLabel) ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <?= Html::a('&larr; Batal', ['plans'], ['class' => 'btn btn-outline-secondary fw-semibold']) ?>
                <button type="submit" class="btn btn-success px-4 fw-bold shadow-sm" style="background: var(--grad-primary); border: 1px solid var(--emerald-600);">
                    <i class="fas fa-save me-1"></i> Simpan Perubahan Paket
                </button>
            </div>

            <?= Html::endForm() ?>
        </div>
    </div>
</div>
