<?php
use yii\helpers\Html;

/**
 * Shared Smooth Page-Opening Animation Overlay for ALL Frontend Pages
 * Accepts optional $brandTitle, $brandSubtitle, $brandLogo
 */
$introBrand = \common\models\User::getPesantrenBrand();
$introTitle = $brandTitle ?? ($introBrand['full'] ?? 'Sistem Pesantren');
$introSubtitle = $brandSubtitle ?? 'Memuat Halaman...';
$introLogo = $brandLogo ?? \common\models\User::getPesantrenLogoUrl();
?>
<div id="page-open-curtain" class="page-open-curtain" aria-hidden="true">
    <div class="page-curtain-inner">
        <div class="page-curtain-crest">
            <span class="page-curtain-ring"></span>
            <?php if (!empty($introLogo)): ?>
                <img src="<?= Html::encode($introLogo) ?>" alt="" class="page-curtain-logo">
            <?php else: ?>
                <i class="fas fa-mosque page-curtain-icon"></i>
            <?php endif; ?>
        </div>
        <div class="page-curtain-title"><?= Html::encode($introTitle) ?></div>
        <div class="page-curtain-subtitle"><?= Html::encode($introSubtitle) ?></div>
        <div class="page-curtain-track">
            <span class="page-curtain-bar"></span>
        </div>
    </div>
</div>
<noscript><style>#page-open-curtain{display:none!important;}</style></noscript>
