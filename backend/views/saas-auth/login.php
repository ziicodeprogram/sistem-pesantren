<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\ActiveForm;

/* @var $this yii\web\View */
/* @var $model backend\models\SaasLoginForm */

$this->title = 'Login Super Admin SaaS — Cendekia Platform';
?>

<div class="login-card-modern">
    <!-- Header with Islamic Emerald & Gold Theme -->
    <div class="login-header-modern">
        <div class="d-flex justify-content-center mb-3">
            <div class="brand-crest" style="width: 72px; height: 72px; border-radius: 20px; background: rgba(255,255,255,0.12); border: 2.5px solid #fbbf24; box-shadow: 0 8px 24px rgba(0,0,0,0.35); display: flex; align-items: center; justify-content: center;">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L4 6V12C4 16.5 7.5 20.7 12 22C16.5 20.7 20 16.5 20 12V6L12 2Z" fill="#087443" stroke="#f59e0b" stroke-width="1.5" stroke-linejoin="round"/>
                    <path d="M12 7V16M8.5 11.5L12 16L15.5 11.5" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="12" cy="5.5" r="1.2" fill="#fbbf24"/>
                </svg>
            </div>
        </div>

        <h3 class="fw-bold mb-1 text-white" style="letter-spacing: -0.01em;">C E N D E K I A</h3>
        <p class="mb-0 text-white-50" style="font-size: 0.85rem; letter-spacing: 0.05em; font-weight: 600;">
            MULTI-TENANT SAAS PLATFORM
        </p>
        <small class="badge badge-warning mt-2 px-3 py-1" style="font-size: 0.72rem; letter-spacing: 0.05em;">
            PORTAL SUPER ADMIN PLATFORM
        </small>
    </div>

    <!-- Body Form -->
    <div class="p-4 p-sm-5 bg-white">
        <div class="text-center mb-4">
            <h5 class="fw-bold text-dark mb-1">Masuk ke Ruang Kendali SaaS</h5>
            <p class="text-muted small mb-0">Kelola seluruh tenant yayasan, paket, dan sistem cloud</p>
        </div>

        <div class="alert alert-info py-2 px-3 mb-4 d-flex align-items-center" style="font-size: 11.5px; border-radius: 10px; border-left: 4px solid var(--sky-500);">
            <i class="fas fa-shield-alt text-primary fa-lg me-2"></i>
            <div>
                <strong>Gerbang Terpisah:</strong> Halaman ini khusus Super Admin Platform Cendekia. Akun admin operasional Darul Hikmah tidak dapat masuk di sini.
            </div>
        </div>

        <?php $form = ActiveForm::begin(['id' => 'saas-login-form']); ?>

        <!-- Input Username -->
        <div class="mb-3">
            <label class="form-label small fw-bold text-dark">Username Super Admin</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-success">
                    <i class="fas fa-user-shield"></i>
                </span>
                <?= $form->field($model, 'username', [
                    'template' => '{input}{error}',
                    'options' => ['class' => 'flex-grow-1']
                ])->textInput([
                    'autofocus' => true,
                    'class' => 'form-control border-start-0 ps-1',
                    'placeholder' => 'Contoh: superadmin_cendekia',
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
                    'class' => 'form-control border-start-0 ps-1',
                    'placeholder' => 'Masukkan kata sandi',
                    'style' => 'border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important;'
                ])->label(false) ?>
            </div>
        </div>

        <!-- Remember Me Checkbox -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <?= $form->field($model, 'rememberMe', [
                    'options' => ['class' => 'm-0']
                ])->checkbox([
                    'class' => 'form-check-input',
                    'labelOptions' => ['class' => 'form-check-label text-muted small fw-medium', 'style' => 'cursor: pointer;']
                ]) ?>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="mb-3">
            <?= Html::submitButton('<i class="fas fa-cubes me-2 text-warning"></i> Masuk ke SaaS Console', [
                'class' => 'btn btn-success btn-lg w-100 fw-bold shadow-sm',
                'name' => 'login-button',
                'style' => 'background: var(--grad-primary); border: 1px solid var(--emerald-600); border-radius: var(--radius-md); font-size: 0.95rem; padding: 12px;'
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>

        <!-- Footer Links -->
        <div class="text-center mt-4 pt-3 border-top">
            <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap mb-2">
                <a href="<?= Url::to(['/site/login']) ?>" class="text-muted small text-decoration-none">
                    <i class="fas fa-school me-1 text-success"></i> Panel SIAKAD Darul Hikmah
                </a>
            </div>
            <div class="text-muted small" style="font-size: 11px;">
                &copy; <?= date('Y') ?> Cendekia Multi-Tenant Cloud System. All rights reserved.
            </div>
        </div>
    </div>
</div>
