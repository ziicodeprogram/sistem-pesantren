<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\ActiveForm; 

/* @var $this yii\web\View */
/* @var $form yii\bootstrap5\ActiveForm */
/* @var $model \common\models\LoginForm */

$activeTenant = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager->getActiveTenant() : null;
$brand = \common\models\User::getPesantrenBrand();
$institutionName = $activeTenant ? $activeTenant->name : ($brand['full'] ?? 'Sistem Informasi Pesantren');
$subHeader = $activeTenant ? ($activeTenant->subdomain ? strtoupper($activeTenant->subdomain) . ' • PORTAL MULTI-TENANT' : 'PORTAL RESMI LEMBAGA') : ($brand['subnama'] ?? 'PORTAL AKADEMIK & KEUANGAN');

$this->title = 'Login Portal SIAKAD — ' . $institutionName;

// 🌟 MESIN PENCARI LOGO DINAMIS PER-TENANT
$logoUrl = null;
if ($activeTenant) {
    $cfg = $activeTenant->getLandingConfigData();
    if (!empty($cfg['logo_url'])) {
        $logoUrl = $cfg['logo_url'];
    }
}
if (!$logoUrl) {
    $logoUrl = \common\models\User::getPesantrenLogoUrl();
}

// Deteksi Cerdas URL Landing / Frontend Tenant
if ($activeTenant) {
    $frontendUrl = $activeTenant->getLandingUrl();
} else {
    $hostInfo = Yii::$app->request->hostInfo;
    $baseUrl = Yii::$app->request->baseUrl ?? '';
    if (strpos($hostInfo, ':8089') !== false) {
        $frontendUrl = str_replace(':8089', ':8088', $hostInfo);
    } elseif (strpos($baseUrl, 'backend/web') !== false) {
        $frontendUrl = rtrim($hostInfo, '/') . str_replace('backend/web', 'frontend/web', $baseUrl);
    } else {
        $frontendUrl = rtrim($hostInfo, '/') . '/frontend/web';
    }
    $frontendUrl .= '/index.php';
}
?>

<div class="login-card-modern">
    <!-- Header with Islamic Emerald & Gold Theme -->
    <div class="login-header-modern">
        <div class="d-flex justify-content-center mb-3">
            <?php if ($logoUrl): ?>
                <img src="<?= $logoUrl ?>" alt="Logo <?= Html::encode($institutionName) ?>" style="width: 76px; height: 76px; border-radius: 50%; object-fit: cover; border: 3px solid #fbbf24; box-shadow: 0 6px 18px rgba(0,0,0,0.3); background: #ffffff;">
            <?php else: ?>
                <div class="brand-crest" style="width: 68px; height: 68px; border-radius: 20px; background: rgba(255,255,255,0.12); border: 2px solid #fbbf24; box-shadow: 0 8px 24px rgba(0,0,0,0.35);">
                    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2L4 6V12C4 16.5 7.5 20.7 12 22C16.5 20.7 20 16.5 20 12V6L12 2Z" fill="#087443" stroke="#f59e0b" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="M12 7V16M8.5 11.5L12 16L15.5 11.5" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="12" cy="5.5" r="1.2" fill="#fbbf24"/>
                    </svg>
                </div>
            <?php endif; ?>
        </div>

        <h3 class="fw-bold mb-1 text-white" style="letter-spacing: -0.01em;">S I A K A D</h3>
        <p class="mb-0 text-white-50" style="font-size: 0.85rem; letter-spacing: 0.05em; font-weight: 600; text-transform: uppercase;">
            <?= Html::encode($institutionName) ?>
        </p>
        <small class="badge badge-warning mt-2 px-3 py-1" style="font-size: 0.72rem; letter-spacing: 0.05em;">
            <?= Html::encode($subHeader) ?>
        </small>
    </div>

    <!-- Body Form -->
    <div class="p-4 p-sm-5 bg-white">
        <div class="text-center mb-4">
            <h5 class="fw-bold text-dark mb-1">Masuk ke Ruang Kerja</h5>
            <p class="text-muted small mb-0">Silakan masukkan kredensial akun Anda</p>
        </div>

        <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

        <!-- Input Username -->
        <div class="mb-3">
            <label class="form-label small fw-bold text-dark">Username / NIP / NIS</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-success">
                    <i class="fas fa-user"></i>
                </span>
                <?= $form->field($model, 'username', [
                    'template' => '{input}{error}',
                    'options' => ['class' => 'flex-grow-1']
                ])->textInput([
                    'autofocus' => true,
                    'class' => 'form-control border-start-0 ps-1',
                    'placeholder' => 'Contoh: admin, guru, santri',
                    'style' => 'border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important;'
                ])->label(false) ?>
            </div>
        </div>

        <!-- Input Password -->
        <div class="mb-3">
            <label class="form-label small fw-bold text-dark">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-success">
                    <i class="fas fa-lock"></i>
                </span>
                <?= $form->field($model, 'password', [
                    'template' => '{input}{error}',
                    'options' => ['class' => 'flex-grow-1']
                ])->passwordInput([
                    'class' => 'form-control border-start-0 border-end-0 ps-1',
                    'placeholder' => 'Ketik password Anda',
                    'id' => 'loginPasswordInput',
                    'style' => 'border-radius: 0 !important;'
                ])->label(false) ?>
                <button type="button" class="input-group-text bg-light border-start-0 text-muted" id="togglePasswordBtn" style="cursor: pointer; border-top-right-radius: 12px !important; border-bottom-right-radius: 12px !important;" title="Lihat/Sembunyikan Password">
                    <i class="fas fa-eye" id="togglePasswordIcon"></i>
                </button>
            </div>
        </div>

        <!-- Checkbox Remember Me -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <?= $form->field($model, 'rememberMe', [
                    'options' => ['class' => 'mb-0']
                ])->checkbox([
                    'class' => 'form-check-input',
                    'labelOptions' => ['class' => 'form-check-label text-muted small fw-semibold', 'style' => 'cursor: pointer;']
                ])->label('Ingat Saya di Perangkat Ini') ?>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="d-grid mb-3">
            <?= Html::submitButton('<i class="fas fa-sign-in-alt me-2"></i> MASUK SEKARANG', [
                'class' => 'btn btn-primary py-3 fw-bold rounded-pill text-white shadow-sm',
                'name' => 'login-button',
                'style' => 'font-size: 0.95rem; letter-spacing: 0.04em;'
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>

        <!-- Link Kembali ke Website / Portal Lembaga -->
        <div class="text-center mt-4 pt-3 border-top">
            <a href="<?= $frontendUrl ?>" class="small text-decoration-none fw-bold text-success">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Portal <?= Html::encode($institutionName) ?>
            </a>
        </div>
    </div>

    <!-- Footer Card -->
    <div class="card-footer bg-light text-center py-3 border-0">
        <small class="text-muted fw-semibold">
            &copy; <?= date('Y') ?> &bull; SIAKAD <?= Html::encode($institutionName) ?>
        </small>
    </div>
</div>