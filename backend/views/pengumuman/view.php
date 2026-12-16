<?php

use yii\helpers\Html;
use yii\helpers\Url;

$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user->role ?? '')));
$isAdminPengumuman = ($role === 'admin' || $role === '1' || $role === 'superadmin' || strpos($role, 'admin_') === 0);
$backRoute = $isAdminPengumuman ? ['/pengumuman/index'] : ['/pengumuman/portal'];
$backLabel = $isAdminPengumuman ? 'Kembali ke Daftar' : 'Kembali ke Pusat Informasi';

$this->title = $model->judul;
$this->params['breadcrumbs'][] = ['label' => $isAdminPengumuman ? 'Kelola Pengumuman' : 'Pusat Pengumuman', 'url' => $backRoute];
$this->params['breadcrumbs'][] = $this->title;

$fileUrl = $model->file_pdf ? Url::to('@web/uploads/pengumuman/' . $model->file_pdf, true) : null;

// Target role formatting
if ($model->target_role === 'guru') {
    $roleBadge = '<span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #e0f2fe; color: #0369a1;"><i class="fas fa-chalkboard-teacher me-1"></i> KHUSUS DEWAN GURU & STAF</span>';
} elseif ($model->target_role === 'walisantri') {
    $roleBadge = '<span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #fef3c7; color: #b45309;"><i class="fas fa-user-friends me-1"></i> KHUSUS WALI SANTRI</span>';
} else {
    $roleBadge = '<span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #ede9fe; color: #6d28d9;"><i class="fas fa-users me-1"></i> SEMUA PENGGUNA (UMUM)</span>';
}
?>

<div class="pengumuman-view-container mb-5">

    <!-- 🌟 TOP ACTION BAR 🌟 -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center mb-4 gap-3">
        <div class="d-flex align-items-center" style="min-inline-size: 0;">
            <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow-sm flex-shrink-0"
                 style="width: 48px; height: 48px; background: linear-gradient(135deg, #064e3b 0%, #047857 100%);">
                <i class="fas fa-bullhorn fa-lg text-warning" aria-hidden="true"></i>
            </div>
            <div style="min-inline-size: 0;">
                <h4 class="m-0 fw-bold text-dark text-break" style="font-size: clamp(1.05rem, 4.2vw, 1.3rem);"><?= Html::encode($model->judul) ?></h4>
                <div class="small text-muted">
                    <i class="far fa-clock me-1 text-emerald" aria-hidden="true"></i>
                    Diterbitkan pada <?= date('d F Y, H:i', strtotime($model->created_at ?: 'now')) ?> WIB
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
            <?= Html::a('<i class="fas fa-arrow-left me-1" aria-hidden="true"></i> ' . $backLabel, $backRoute, [
                'class' => 'btn btn-light border rounded-pill px-3 btn-sm fw-semibold text-muted shadow-sm d-inline-flex align-items-center',
                'style' => 'min-height: 40px;'
            ]) ?>

            <?php if ($isAdminPengumuman): ?>
                <?= Html::a('<i class="fas fa-pencil-alt me-1" aria-hidden="true"></i> Edit', ['/pengumuman/update', 'id' => $model->id], [
                    'class' => 'btn btn-outline-warning text-dark rounded-pill px-3 btn-sm fw-bold shadow-sm d-inline-flex align-items-center',
                    'style' => 'min-height: 40px;'
                ]) ?>

                <?= Html::a('<i class="fas fa-trash me-1" aria-hidden="true"></i> Hapus', ['/pengumuman/delete', 'id' => $model->id], [
                    'class' => 'btn btn-outline-danger rounded-pill px-3 btn-sm fw-bold shadow-sm d-inline-flex align-items-center',
                    'style' => 'min-height: 40px;',
                    'data' => [
                        'confirm' => 'Apakah Anda yakin ingin menghapus pengumuman ini secara permanen?',
                        'method' => 'post',
                    ],
                ]) ?>
            <?php endif; ?>

            <?php if ($fileUrl): ?>
                <a href="<?= $fileUrl ?>" class="btn btn-emerald text-white rounded-pill px-3 btn-sm fw-bold shadow-sm d-inline-flex align-items-center" 
                   style="background-color: #047857; min-height: 40px;" download>
                    <i class="fas fa-download me-1" aria-hidden="true"></i> Unduh PDF
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 🌟 KONTEN DUA KOLOM 🌟 -->
    <div class="row g-4">
        
        <!-- Kolom Kiri: Detail Metadata Informasi -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden" style="border-top: 4px solid #047857 !important;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-info-circle text-emerald me-2"></i>Rincian Informasi
                    </h5>
                </div>
                
                <div class="card-body p-4">
                    
                    <!-- Target Penerima -->
                    <div class="mb-3.5 pb-3 border-bottom">
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Target Sasaran</label>
                        <?= $roleBadge ?>
                    </div>

                    <!-- Unit Pendidikan -->
                    <div class="mb-3.5 pb-3 border-bottom">
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Unit Lembaga</label>
                        <span class="badge bg-light text-secondary border rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 13px;">
                            <i class="fas fa-school text-emerald me-1.5"></i>
                            <?= Html::encode($model->unit ? $model->unit->nama_unit : 'Semua Unit (Terbuka Global)') ?>
                        </span>
                    </div>

                    <!-- Tanggal Terbit -->
                    <div class="mb-3.5 pb-3 border-bottom">
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Waktu Publikasi</label>
                        <div class="fw-semibold text-dark" style="font-size: 13.5px;">
                            <i class="far fa-calendar-check text-emerald me-1.5"></i>
                            <?= date('d F Y', strtotime($model->created_at ?: 'now')) ?> &bull; <?= date('H:i', strtotime($model->created_at ?: 'now')) ?> WIB
                        </div>
                    </div>

                    <!-- File Lampiran -->
                    <div class="mb-3.5 pb-3 border-bottom">
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Berkas Lampiran</label>
                        <?php if ($model->file_pdf): ?>
                            <div class="d-flex align-items-center justify-content-between p-2.5 bg-light rounded-3 border">
                                <div class="overflow-hidden me-2">
                                    <div class="small fw-bold text-dark text-truncate" title="<?= Html::encode($model->file_pdf) ?>">
                                        <i class="fas fa-file-pdf text-danger me-1"></i> <?= Html::encode($model->file_pdf) ?>
                                    </div>
                                    <div class="text-muted" style="font-size: 10.5px;">Dokumen Terunggah</div>
                                </div>
                                <a href="<?= $fileUrl ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5 text-nowrap" download style="font-size: 11px;">
                                    <i class="fas fa-download"></i> Unduh
                                </a>
                            </div>
                        <?php else: ?>
                            <span class="text-muted small font-italic">
                                <i class="fas fa-minus-circle me-1"></i> Tidak ada file lampiran PDF.
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Ringkasan / Deskripsi -->
                    <div>
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Ringkasan / Catatan Edaran</label>
                        <div class="p-3 bg-light rounded-3 text-secondary border" style="font-size: 13.5px; line-height: 1.6;">
                            <?= nl2br(Html::encode($model->deskripsi ?: 'Tidak ada ringkasan atau deskripsi tertulis. Silakan baca berkas PDF terlampir.')) ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Pratinjau Dokumen PDF -->
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden" style="border-top: 4px solid #dc2626 !important;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-file-pdf text-danger me-2"></i>Pratinjau Dokumen PDF
                    </h5>

                    <?php if ($fileUrl): ?>
                        <div class="d-flex align-items-center gap-2">
                            <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-xs fw-semibold" style="font-size: 12px;">
                                <i class="fas fa-external-link-alt me-1"></i> Buka Layar Penuh
                            </a>
                            <a href="<?= $fileUrl ?>" class="btn btn-sm btn-danger rounded-pill px-3 shadow-xs fw-semibold" style="font-size: 12px;" download>
                                <i class="fas fa-download me-1"></i> Unduh
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card-body p-0 pengumuman-pdf-body" style="min-height: 480px; background-color: #525659;">
                    <?php if ($fileUrl): ?>
                        <iframe src="<?= $fileUrl ?>#toolbar=1" class="pengumuman-pdf-frame" width="100%" style="border: none; height: min(680px, 72vh); display: block;">
                            Browser Anda tidak mendukung pratinjau dokumen PDF secara langsung. 
                            <a href="<?= $fileUrl ?>" class="btn btn-sm btn-primary">Klik di sini untuk mengunduh PDF.</a>
                        </iframe>
                    <?php else: ?>
                        <div class="text-center p-4 p-md-5 text-white">
                            <div class="py-4 py-md-5">
                                <i class="fas fa-file-excel fa-4x text-white-50 mb-3" aria-hidden="true"></i>
                                <h5 class="fw-bold text-white">Tidak ada berkas PDF yang dilampirkan.</h5>
                                <p class="text-white-50 small mb-3">Pengumuman ini diterbitkan tanpa lampiran berkas dokumen.</p>
                                <?php if ($isAdminPengumuman): ?>
                                    <?= Html::a('<i class="fas fa-upload me-1" aria-hidden="true"></i> Unggah Berkas PDF Sekarang', ['/pengumuman/update', 'id' => $model->id], [
                                        'class' => 'btn btn-outline-light rounded-pill px-3 btn-sm fw-bold'
                                    ]) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

</div>

<style>
    .text-emerald { color: #047857 !important; }
    .bg-emerald { background-color: #047857 !important; }
</style>