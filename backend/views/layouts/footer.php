<?php
use yii\helpers\Html;
?>
<footer class="app-footer">
    <div class="d-flex align-items-center gap-2">
        <span class="status-pulse-dot position-relative d-inline-block" style="width: 8px; height: 8px;" title="Sistem Aktif & Terhubung"></span>
        <span>
            <strong>&copy; <?= date('Y') ?> <a href="<?= Html::encode(\common\components\SecurityHelper::getFrontendBaseUrl() . '/index.php') ?>" target="_blank" rel="noopener noreferrer" class="fw-bold"><?= Html::encode(\common\models\User::getPesantrenBrand()['full'] ?? 'Sistem Pesantren') ?></a>.</strong>
            <span class="d-none d-sm-inline ms-1 text-muted">Sistem Informasi Akademik & Keuangan Terpadu.</span>
        </span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge badge-success px-3 py-1"><i class="fas fa-check-circle me-1"></i> Online</span>
        <span class="badge badge-warning px-3 py-1 d-none d-md-inline-flex"><i class="fas fa-shield-alt me-1"></i> SIAKAD v4.0 Modern</span>
    </div>
</footer>