<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Buat Tenant Baru — Cendekia SaaS';
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => 'Kelola Tenant', 'url' => ['tenants']];
$this->params['breadcrumbs'][] = 'Buat Tenant';
?>

<div class="saas-create-tenant container-fluid px-0">
    <div class="card shadow-sm border-0 mx-auto" style="max-width: 900px; border-radius: var(--radius-xl); overflow: hidden;">
        <div class="card-header py-4 px-4 text-white" style="background: var(--grad-hero); border-bottom: 3px solid var(--gold-400);">
            <div class="d-flex align-items-center gap-3">
                <div class="brand-crest" style="width: 48px; height: 48px; min-width: 48px;">
                    <i class="fas fa-plus text-warning fa-lg"></i>
                </div>
                <div>
                    <h5 class="m-0 fw-bold text-white">Form Onboarding & Provisioning Tenant Baru</h5>
                    <small class="text-white-50">Sistem akan secara otomatis membuat database PostgreSQL terisolasi dan menyiapkan 62 tabel akademik.</small>
                </div>
            </div>
        </div>
        <div class="card-body p-4 p-md-5 bg-white">
            <?= Html::beginForm(['create-tenant'], 'post') ?>

            <div class="row g-3">
                <!-- Data Yayasan -->
                <div class="col-12 mb-2">
                    <h6 class="fw-bold text-dark border-bottom pb-2 d-flex align-items-center">
                        <i class="fas fa-building-columns text-success me-2"></i> 1. Profil Yayasan / Lembaga Pelanggan
                    </h6>
                </div>
                <div class="col-md-7">
                    <label class="form-label fw-bold">Nama Lengkap Yayasan / Pesantren <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="Contoh: Pondok Pesantren Al-Falah Modern">
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-bold">Kode Slug Unik <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control" required placeholder="alfalah (huruf kecil & angka)" pattern="[a-z0-9]{3,30}">
                    <small class="text-muted">Akan menjadi nama database: <code>cendekia_t_{slug}</code></small>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Email PIC / Administrator <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" required placeholder="admin@alfalah.sch.id">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">No. WhatsApp / Telepon</label>
                    <input type="text" name="phone" class="form-control" placeholder="08123456789">
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold">Subdomain Akses <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="text" name="subdomain" class="form-control" required placeholder="alfalah" pattern="[a-z0-9\-]{3,50}">
                        <span class="input-group-text bg-light text-success fw-bold">.cendekia.id</span>
                    </div>
                </div>

                <!-- Paket Berlangganan -->
                <div class="col-12 mb-2 mt-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 d-flex align-items-center">
                        <i class="fas fa-tags text-warning me-2"></i> 2. Paket Berlangganan & Limitasi
                    </h6>
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold">Pilih Paket Awal</label>
                    <select name="plan_id" class="form-select">
                        <?php foreach ($plans as $p): ?>
                            <option value="<?= $p->id ?>" <?= $p->slug === 'professional' ? 'selected' : '' ?>>
                                <?= Html::encode($p->name) ?> — Rp <?= number_format($p->price_monthly, 0, ',', '.') ?>/bln (Maks. <?= $p->max_units ?> Unit &bull; <?= $p->max_students ?> Santri)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Akun Admin Awal & Unit Pertama -->
                <div class="col-12 mb-2 mt-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 d-flex align-items-center">
                        <i class="fas fa-user-shield text-info me-2"></i> 3. Administrator Awal & Unit Pertama
                    </h6>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Username Admin Awal <span class="text-danger">*</span></label>
                    <input type="text" name="admin_username" class="form-control" required value="admin">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Password Admin Awal <span class="text-danger">*</span></label>
                    <input type="password" name="admin_password" class="form-control" required placeholder="Minimal 8 karakter">
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold">Nama Unit Pendidikan Pertama</label>
                    <input type="text" name="initial_unit_name" class="form-control" value="Madrasah Tsanawiyah (MTs)">
                    <small class="text-muted">Unit lain (MA, PAUD, Diniyah) dapat ditambahkan kapan saja oleh admin tenant.</small>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <?= Html::a('&larr; Batal', ['tenants'], ['class' => 'btn btn-outline-secondary fw-semibold']) ?>
                <button type="submit" class="btn btn-success px-4 fw-bold shadow-sm" style="background: var(--grad-primary); border: 1px solid var(--emerald-600);" onclick="return confirm('Mulai provisioning database terisolasi untuk tenant baru ini?');">
                    <i class="fas fa-rocket me-1 text-warning"></i> Eksekusi Provisioning Otomatis
                </button>
            </div>

            <?= Html::endForm() ?>
        </div>
    </div>
</div>
