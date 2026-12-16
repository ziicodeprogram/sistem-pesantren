<?php
/* @var $content string */

use yii\helpers\Html;
use yii\bootstrap5\Breadcrumbs;

$breadcrumbs = isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [];
$title = !is_null($this->title) ? $this->title : \yii\helpers\Inflector::camelize($this->context->id);
$hideHeader = $this->params['hideHeader'] ?? false;
$pageSubtitle = $this->params['subtitle'] ?? ('SIAKAD ' . (\common\models\User::getPesantrenBrand()['full'] ?? 'Sistem Pesantren'));
$headerActions = $this->params['headerActions'] ?? null;
$flashes = Yii::$app->session->getAllFlashes();
?>

<main class="app-content">
    <?php if (empty($hideHeader)): ?>
        <!-- Page Header & Breadcrumbs Card -->
        <div class="content-header-card d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <h1 class="content-page-title"><?= Html::encode($title) ?></h1>
                <p class="content-page-subtitle"><?= Html::encode($pageSubtitle) ?></p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (!empty($headerActions)): ?>
                    <div class="header-actions-wrap">
                        <?= $headerActions ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($breadcrumbs)): ?>
                    <div>
                        <?= Breadcrumbs::widget([
                            'links' => $breadcrumbs,
                            'options' => ['class' => 'breadcrumb-modern'],
                            'itemTemplate' => "<li class=\"breadcrumb-item\">{link}</li>\n",
                            'activeItemTemplate' => "<li class=\"breadcrumb-item active\" aria-current=\"page\">{link}</li>\n",
                            'homeLink' => [
                                'label' => '<i class="fas fa-home me-1"></i> Dashboard',
                                'url' => ['/site/index'],
                                'encode' => false,
                            ],
                        ]) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Flash Messages -->
    <?php if (!empty($flashes)): ?>
        <div class="flash-messages-container mb-3">
            <?php foreach ($flashes as $type => $message): ?>
                <?php
                if ($type === 'pembayaran_sukses') {
                    continue;
                }
                if (is_array($message)) {
                    // Skip structured associative payloads; join flat scalar lists safely (BUG-20)
                    if (empty($message) || array_keys($message) !== range(0, count($message) - 1)) {
                        continue;
                    }
                    $scalarItems = array_filter($message, 'is_scalar');
                    if (empty($scalarItems)) {
                        continue;
                    }
                    $message = implode('<br>', array_map('strval', $scalarItems));
                } elseif (!is_scalar($message)) {
                    continue;
                }
                $safeFlashHtml = \yii\helpers\HtmlPurifier::process((string)$message);

                $alertType = 'alert-info';
                $icon = 'info-circle';
                if ($type === 'success') {
                    $alertType = 'alert-success';
                    $icon = 'check-circle';
                } elseif ($type === 'error' || $type === 'danger') {
                    $alertType = 'alert-danger';
                    $icon = 'exclamation-circle';
                } elseif ($type === 'warning') {
                    $alertType = 'alert-warning';
                    $icon = 'exclamation-triangle';
                }
                ?>
                <div class="alert <?= $alertType ?> alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-<?= $icon ?> me-2"></i>
                    <div><?= $safeFlashHtml ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Main View Content -->
    <div class="content-body">
        <?= $content ?>
    </div>
</main>