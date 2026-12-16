<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ListView;

$this->title = 'Pusat Pengumuman Resmi';
$this->params['breadcrumbs'][] = $this->title;

// ========================================================
// 🌟 DETEKSI ROLE UNTUK TOMBOL KEMBALI 🌟
// ========================================================
$user = Yii::$app->user->identity;
$role = strtolower(trim((string)$user->role));

// Tentukan URL kembali berdasarkan role
if ($role === 'guru') {
    $urlKembali = Url::to(['/sesi-absensi/portal-guru']);
} else {
    // Default untuk wali santri
    $urlKembali = Url::to(['/walisantri/dashboard']);
}
?>
<div class="pengumuman-portal pb-4">

    <!-- 🌟 HEADER SEJAJAR + TOMBOL KEMBALI DI SEBELAH KANAN 🌟 -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center mb-4 gap-3">
        <div class="d-flex align-items-center" style="min-inline-size: 0;">
            <div class="text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm me-3 flex-shrink-0" style="width: 48px; height: 48px; background: linear-gradient(135deg, #047857 0%, #059669 100%);">
                <i class="fas fa-bullhorn fa-lg" aria-hidden="true"></i>
            </div>
            <div style="min-inline-size: 0;">
                <h3 class="m-0 fw-bold text-dark" style="font-size: clamp(1.15rem, 4.5vw, 1.5rem);">Pusat Informasi &amp; Edaran</h3>
                <p class="text-muted m-0 small">Daftar pengumuman resmi dan berkas edaran PDF terbaru.</p>
            </div>
        </div>
        <div class="flex-shrink-0">
            <a href="<?= $urlKembali ?>" class="btn btn-outline-success fw-bold shadow-sm px-4 py-2 w-100 w-md-auto d-inline-flex align-items-center justify-content-center" style="border-radius: 20px; font-size: 13.5px; min-height: 44px;">
                <i class="fas fa-arrow-left me-2" aria-hidden="true"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'summary' => false,
        'emptyText' => '<div class="card border-0 shadow-sm p-4 p-md-5 text-center text-muted" style="border-radius: 16px;"><i class="fas fa-folder-open fa-3x mb-3 opacity-50 text-success" aria-hidden="true"></i><br>Belum ada pengumuman atau surat edaran resmi saat ini.</div>',
        'itemView' => function ($model, $key, $index, $widget) {
            $fileUrl = Url::to('@web/uploads/pengumuman/' . $model->file_pdf, true);
            ?>
            <div class="card border-0 shadow-sm mb-3" style="border-radius: 14px; border-left: 4px solid #059669 !important;">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-1 mb-2">
                        <h5 class="fw-bold text-dark m-0 text-break" style="font-size: clamp(0.95rem, 3.8vw, 1.05rem);"><?= Html::encode($model->judul) ?></h5>
                        <small class="text-muted text-nowrap flex-shrink-0"><i class="far fa-calendar-alt me-1 text-success" aria-hidden="true"></i> <?= date('d M Y', strtotime($model->created_at)) ?></small>
                    </div>
                    
                    <p class="text-secondary mb-3 text-break" style="font-size: 13.5px; line-height: 1.6;">
                        <?= nl2br(Html::encode($model->deskripsi ?: 'Silakan unduh lampiran PDF untuk membaca informasi selengkapnya.')) ?>
                    </p>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                        <span class="badge bg-light text-secondary border px-3 py-2" style="font-size: 11.5px;">
                            <i class="fas fa-building me-1 text-success" aria-hidden="true"></i> <?= Html::encode($model->unit ? $model->unit->nama_unit : 'Global') ?>
                        </span>
                        <div>
                            <!-- 🌟 TOMBOL LANGSUNG DOWNLOAD 🌟 -->
                            <?php if ($model->file_pdf): ?>
                                <a href="<?= $fileUrl ?>" class="btn btn-danger btn-sm fw-bold shadow-sm px-3 d-inline-flex align-items-center justify-content-center" style="border-radius: 20px; min-height: 40px;" download>
                                    <i class="fas fa-file-download me-1" aria-hidden="true"></i> Unduh PDF
                                </a>
                            <?php else: ?>
                                <button class="btn btn-secondary btn-sm fw-bold shadow-sm px-3 d-inline-flex align-items-center justify-content-center" style="border-radius: 20px; min-height: 40px;" disabled>
                                    <i class="fas fa-times me-1" aria-hidden="true"></i> Tidak Ada File
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        },
    ]); ?>

</div>