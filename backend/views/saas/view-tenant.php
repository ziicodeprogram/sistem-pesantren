<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Detail Tenant: ' . $tenant->name;
$this->params['breadcrumbs'][] = ['label' => 'SaaS Control Panel', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => 'Kelola Tenant', 'url' => ['tenants']];
$this->params['breadcrumbs'][] = $tenant->code;
?>

<div class="saas-view-tenant container-fluid px-0">
    <!-- Top Action Header Uniform -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-3">
                <h3 class="fw-bold text-dark mb-0"><?= Html::encode($tenant->name) ?></h3>
                <?php if ($tenant->status === 'active'): ?>
                    <span class="badge badge-success px-3 py-2"><i class="fas fa-check-circle me-1"></i>Status Aktif</span>
                <?php elseif ($tenant->status === 'suspended'): ?>
                    <span class="badge badge-danger px-3 py-2"><i class="fas fa-ban me-1"></i>Ditangguhkan</span>
                <?php else: ?>
                    <span class="badge badge-warning px-3 py-2"><?= Html::encode($tenant->status) ?></span>
                <?php endif; ?>
            </div>
            <p class="text-muted small mb-0 mt-1">Kode Identitas: <code><?= Html::encode($tenant->code) ?></code> &bull; Terdaftar sejak <?= date('d F Y', strtotime($tenant->created_at)) ?></p>
        </div>
        <div class="d-flex gap-2">
            <?= Html::a('<i class="fas fa-palette me-1"></i> Edit Konten Landing', ['landing-config', 'id' => $tenant->id], [
                'class' => 'btn btn-outline-warning text-dark fw-semibold shadow-sm'
            ]) ?>
            <?php if ($tenant->status === 'active'): ?>
                <button type="button" class="btn btn-outline-danger shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalSuspend">
                    <i class="fas fa-ban me-1"></i> Tangguhkan Tenant
                </button>
            <?php else: ?>
                <?= Html::a('<i class="fas fa-check me-1"></i> Aktifkan Kembali', ['activate-tenant', 'id' => $tenant->id], [
                    'class' => 'btn btn-success shadow-sm fw-semibold',
                    'data-method' => 'post',
                    'data-confirm' => 'Yakin ingin mengaktifkan kembali tenant ini?',
                ]) ?>
            <?php endif; ?>
            <?= Html::a('&larr; Kembali ke Daftar', ['tenants'], ['class' => 'btn btn-outline-secondary fw-semibold']) ?>
        </div>
    </div>

    <!-- Alert jika ditangguhkan -->
    <?php if ($tenant->status === 'suspended'): ?>
        <div class="alert alert-danger shadow-sm border-0 d-flex align-items-center mb-4" style="border-radius: var(--radius-lg);">
            <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
            <div>
                <strong>Tenant Ini Sedang Ditangguhkan!</strong><br>
                Alasan: <?= Html::encode($tenant->suspension_reason ?: 'Tidak ada keterangan.') ?> 
                (Ditangguhkan pada <?= date('d M Y H:i', strtotime($tenant->suspended_at)) ?>)
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Kolom Kiri: Profil & Kuota Penggunaan -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: var(--radius-xl); overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fas fa-info-circle text-success me-2"></i> Informasi Lembaga & Kontak
                    </h5>
                </div>
                <div class="card-body p-4">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width: 180px;">Nama Lembaga</td>
                            <td class="fw-bold text-dark">: <?= Html::encode($tenant->name) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Email Kontak</td>
                            <td>: <a href="mailto:<?= Html::encode($tenant->email) ?>" class="text-success fw-medium"><?= Html::encode($tenant->email) ?></a></td>
                        </tr>
                        <tr>
                            <td class="text-muted">WhatsApp / Telepon</td>
                            <td>: <?= Html::encode($tenant->phone ?: '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Subdomain Akses</td>
                            <td>: <a href="http://<?= Html::encode($tenant->subdomain) ?>.cendekia.id" target="_blank" class="badge badge-light border text-success"><?= Html::encode($tenant->subdomain) ?>.cendekia.id <i class="fas fa-external-link-alt ms-1"></i></a></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Custom Domain</td>
                            <td>: <?= !empty($tenant->custom_domain) ? Html::encode($tenant->custom_domain) . ' (' . Html::encode($tenant->custom_domain_status) . ')' : '<span class="text-muted">Belum ada</span>' ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Paket Berlangganan</td>
                            <td>: <span class="badge badge-info px-2 py-1"><?= Html::encode($tenant->plan ? $tenant->plan->name : 'N/A') ?></span></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Kuota Paket vs Realisasi Aktual -->
            <div class="card shadow-sm border-0" style="border-radius: var(--radius-xl); overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fas fa-chart-pie text-warning me-2"></i> Kuota Paket vs Realisasi Aktual
                    </h5>
                </div>
                <div class="card-body p-4">
                    <!-- Unit Sekolah -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-dark">Unit Pendidikan: <?= $stats['units'] ?> / <?= $tenant->plan ? $tenant->plan->max_units : '∞' ?> unit</span>
                            <small class="text-muted"><?= $tenant->plan ? round(($stats['units'] / max(1, $tenant->plan->max_units)) * 100) : 0 ?>%</small>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" role="progressbar" style="width: <?= $tenant->plan ? min(100, ($stats['units'] / max(1, $tenant->plan->max_units)) * 100) : 0 ?>%; background: var(--emerald-600);"></div>
                        </div>
                    </div>

                    <!-- Santri -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-dark">Santri / Siswa Aktif: <?= $stats['students'] ?> / <?= $tenant->plan ? $tenant->plan->max_students : '∞' ?> anak</span>
                            <small class="text-muted"><?= $tenant->plan ? round(($stats['students'] / max(1, $tenant->plan->max_students)) * 100) : 0 ?>%</small>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" role="progressbar" style="width: <?= $tenant->plan ? min(100, ($stats['students'] / max(1, $tenant->plan->max_students)) * 100) : 0 ?>%; background: var(--emerald-500);"></div>
                        </div>
                    </div>

                    <!-- User Accounts -->
                    <div class="mb-0">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-dark">Akun Pengguna: <?= $stats['users'] ?> / <?= $tenant->plan ? $tenant->plan->max_users : '∞' ?> akun</span>
                            <small class="text-muted"><?= $tenant->plan ? round(($stats['users'] / max(1, $tenant->plan->max_users)) * 100) : 0 ?>%</small>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" role="progressbar" style="width: <?= $tenant->plan ? min(100, ($stats['users'] / max(1, $tenant->plan->max_users)) * 100) : 0 ?>%; background: var(--gold-500);"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Database Terisolasi & Langganan -->
        <div class="col-lg-6">
            <!-- Database Tenant Card (Kredensial Aman, Tidak Ditampilkan Password) -->
            <div class="card shadow-sm border-0 mb-4" style="border-radius: var(--radius-xl); overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fas fa-database text-success me-2"></i> Database Terisolasi (PostgreSQL)
                    </h5>
                    <?php if ($dbStatus === 'online'): ?>
                        <span class="badge badge-success"><i class="fas fa-plug me-1"></i>Terkoneksi</span>
                    <?php else: ?>
                        <span class="badge badge-danger"><?= Html::encode($dbStatus) ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body p-4">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width: 160px;">Nama Database</td>
                            <td>: <code class="text-success fw-bold bg-light px-2 py-1 border rounded"><?= Html::encode($tenant->db_name) ?></code></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Host & Port</td>
                            <td>: <?= Html::encode($tenant->db_host) ?>:<?= Html::encode($tenant->db_port) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">User Database</td>
                            <td>: <?= Html::encode($tenant->db_username) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Keamanan Akses</td>
                            <td>: <span class="badge badge-secondary"><i class="fas fa-lock me-1"></i>Tersimpan Aman (Enkripsi Host)</span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Waktu Provisioning</td>
                            <td>: <?= $tenant->provisioned_at ? date('d M Y H:i:s', strtotime($tenant->provisioned_at)) : '-' ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Riwayat Langganan -->
            <div class="card shadow-sm border-0" style="border-radius: var(--radius-xl); overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fas fa-receipt text-warning me-2"></i> Riwayat Langganan & Masa Aktif
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Siklus</th>
                                    <th>Nominal</th>
                                    <th>Masa Berlaku</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($subscriptions)): ?>
                                    <?php foreach ($subscriptions as $sub): ?>
                                        <tr>
                                            <td><?= ucfirst(Html::encode($sub->billing_cycle)) ?></td>
                                            <td class="fw-bold">Rp <?= number_format($sub->amount, 0, ',', '.') ?></td>
                                            <td><small class="text-muted"><?= date('d M Y', strtotime($sub->start_date)) ?> s/d <?= date('d M Y', strtotime($sub->end_date)) ?></small></td>
                                            <td><span class="badge badge-success"><?= Html::encode($sub->status) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Belum ada riwayat langganan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 🌟 FITUR KHUSUS LEMBAGA (FEATURE FLAGS & KUSTOMISASI) 🌟 -->
            <div class="card shadow-sm border-0 mt-4" style="border-radius: var(--radius-xl); overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fas fa-sliders-h text-primary me-2"></i> Pengaturan Fitur Khusus Lembaga
                    </h5>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill small fw-semibold">
                        Kustomisasi Tenant
                    </span>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted small mb-3">
                        <i class="fas fa-info-circle text-info me-1"></i>
                        Fitur di bawah ini dapat diaktifkan secara spesifik per lembaga, misalnya jika hanya pesantren tertentu yang menerapkan format khusus seperti <b>Kode Santri</b>.
                    </p>

                    <?= Html::beginForm(['update-custom-features', 'id' => $tenant->id], 'post') ?>
                    <?php 
                    $availableFeatures = \common\models\saas\SaasTenant::getAvailableCustomFeatures();
                    foreach ($availableFeatures as $key => $feat): 
                        $isChecked = $tenant->hasCustomFeature($key, false);
                    ?>
                        <div class="p-3 mb-3 border rounded-3 bg-light d-flex align-items-center justify-content-between">
                            <div class="me-3">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="<?= $feat['icon'] ?> text-primary"></i>
                                    <strong class="text-dark"><?= Html::encode($feat['name']) ?></strong>
                                    <span class="badge bg-secondary-subtle text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 10px;">
                                        <?= Html::encode($feat['badge']) ?>
                                    </span>
                                </div>
                                <div class="text-muted small" style="font-size: 12.5px;">
                                    <?= Html::encode($feat['description']) ?>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0 flex-shrink-0">
                                <input type="hidden" name="features[<?= $key ?>]" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" 
                                       id="feat-<?= $key ?>" 
                                       name="features[<?= $key ?>]" 
                                       value="1" 
                                       <?= $isChecked ? 'checked' : '' ?>
                                       style="width: 2.8em; height: 1.4em; cursor: pointer;">
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-end mt-3">
                        <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Pengaturan Fitur', [
                            'class' => 'btn btn-primary fw-semibold px-4 shadow-sm'
                        ]) ?>
                    </div>
                    <?= Html::endForm() ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Suspend Tenant Uniform -->
<div class="modal fade" id="modalSuspend" tabindex="-1" aria-labelledby="modalSuspendLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: var(--radius-xl); overflow: hidden;">
            <?= Html::beginForm(['suspend-tenant', 'id' => $tenant->id], 'post') ?>
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="modalSuspendLabel"><i class="fas fa-ban me-1"></i> Konfirmasi Penangguhan Tenant</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p>Anda akan menangguhkan akses tenant <strong><?= Html::encode($tenant->name) ?></strong>. Pengguna di tenant ini tidak akan dapat login ke dashboard hingga diaktifkan kembali.</p>
                <div class="mb-3">
                    <label class="form-label fw-bold">Alasan Penangguhan:</label>
                    <textarea name="reason" class="form-control" rows="3" required placeholder="Contoh: Keterlambatan pembayaran langganan periode Oktober 2026."></textarea>
                </div>
            </div>
            <div class="modal-footer p-3">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger fw-bold">Ya, Tangguhkan Sekarang</button>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>
</div>
