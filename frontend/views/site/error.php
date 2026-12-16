<?php

/** @var yii\web\View $this */
/** @var string $name */
/** @var string $message */
/** @var Exception $exception */

use yii\helpers\Html;
use yii\helpers\Url;

$activeTenant = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager->getActiveTenant() : null;
$tenantName = ($activeTenant && !empty($activeTenant->name)) ? $activeTenant->name : 'Pondok Pesantren Darul Hikmah Kyai Abdan';
$this->title = $name . ' — ' . $tenantName;

$returnHomeUrl = Url::to(['/site/index']);
$returnLabel = 'Kembali ke Beranda';
if ($activeTenant && $activeTenant->code !== 'darulhikmah') {
    $returnHomeUrl = $activeTenant->getLandingUrl();
    $returnLabel = 'Kembali ke Beranda ' . $activeTenant->name;
} elseif ($activeTenant && $activeTenant->code === 'darulhikmah') {
    $returnHomeUrl = Url::to(['/site/index']);
    $returnLabel = 'Kembali ke Beranda Darul Hikmah';
}
?>

<section class="py-5 bg-light d-flex align-items-center" style="min-height: 70vh;">
    <div class="container-xl py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7 col-md-9 text-center">
                <div class="card border-0 rounded-4 shadow-sm bg-white p-4 p-md-5">
                    <div class="mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-forest shadow-sm" style="width: 100px; height: 100px;">
                            <i class="fas fa-compass fa-3x text-gold"></i>
                        </div>
                    </div>
                    
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold px-3 py-1 rounded-pill mb-3 d-inline-block">
                        <?= Html::encode($name) ?>
                    </span>
                    
                    <h2 class="fw-bold text-dark mb-3">Halaman Tidak Ditemukan atau Terjadi Kesalahan</h2>
                    
                    <p class="text-muted mb-4 lead fs-6">
                        <?= nl2br(Html::encode($message)) ?>
                    </p>

                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="<?= $returnHomeUrl ?>" class="btn btn-forest rounded-pill px-4 py-2 fw-bold shadow-sm">
                            <i class="fas fa-home me-2"></i> <?= Html::encode($returnLabel) ?>
                        </a>
                        <a href="<?= Url::to(['/site/contact']) ?>" class="btn btn-outline-forest rounded-pill px-4 py-2 fw-bold">
                            <i class="fas fa-headset me-2"></i> Hubungi Kami
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
