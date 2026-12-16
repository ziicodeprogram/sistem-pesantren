<?php

/** @var yii\web\View $this */
/** @var string $name */
/** @var string $message */
/** @var Exception $exception*/

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $name;
$namaLembaga = 'SIAKAD Terpadu';
try {
    $namaLembaga = \common\models\Setting::getValue('nama_lembaga', 'SIAKAD Terpadu') ?: 'SIAKAD Terpadu';
} catch (\Throwable $e) {
    $namaLembaga = 'SIAKAD Terpadu';
}
?>
<div class="site-error py-4">
    <div class="card border-0 shadow-sm mx-auto" style="max-width: 680px; border-radius: 18px; overflow: hidden;">
        <div class="card-header bg-white border-bottom-0 pt-4 pb-2 text-center">
            <div class="d-inline-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger rounded-circle mb-3" style="width: 72px; height: 72px;">
                <i class="fas fa-exclamation-triangle fa-2x"></i>
            </div>
            <h2 class="fw-bold text-dark mb-1"><?= Html::encode($this->title) ?></h2>
            <p class="text-muted small"><?= Html::encode($namaLembaga) ?></p>
        </div>

        <div class="card-body p-4 text-center">
            <div class="alert alert-danger text-start mb-4 shadow-xs" style="border-radius: 12px;">
                <i class="fas fa-info-circle me-2"></i>
                <?= nl2br(Html::encode($message)) ?>
            </div>

            <p class="text-muted mb-4" style="font-size: 0.95rem;">
                Kesalahan terjadi saat server memproses permintaan Anda. Jika masalah terus berlanjut, silakan hubungi administrator sistem.
            </p>

            <div class="d-flex justify-content-center gap-2">
                <a href="<?= Url::to(['/site/index']) ?>" class="btn btn-primary px-4 py-2 rounded-pill shadow-sm">
                    <i class="fas fa-home me-1"></i> Ke Dashboard
                </a>
                <button type="button" onclick="history.back()" class="btn btn-light border px-4 py-2 rounded-pill">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </button>
            </div>
        </div>
    </div>
</div>
