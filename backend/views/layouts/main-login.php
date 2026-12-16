<?php

/* @var $this \yii\web\View */
/* @var $content string */

use backend\assets\AppAsset;
use yii\helpers\Html;

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" data-sw-url="<?= Html::encode(rtrim((string)Yii::getAlias('@web'), '/') . '/sw.js') ?>" data-sw-scope="<?= Html::encode(rtrim((string)Yii::getAlias('@web'), '/') . '/') ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, viewport-fit=cover">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title ? $this->title . ' - ' : '') ?>SIAKAD <?= Html::encode(\common\models\User::getPesantrenBrand()['full'] ?? 'Sistem Pesantren') ?></title>
    <?= $this->render('@common/views/_pwa_head', ['appTitle' => 'SIAKAD PPDH']) ?>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Amiri:wght@400;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Icons Modern -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <?php $this->head() ?>
</head>
<body class="backend-body login-page-theme">
<?php $this->beginBody() ?>

<div class="position-fixed top-0 end-0 p-3" style="z-index: 1050;">
    <button type="button" class="btn-pwa-install" data-pwa-install-btn hidden title="Instal SIAKAD sebagai Aplikasi">
        <i class="fas fa-download"></i><span>Install App</span>
    </button>
    <span id="pwa-install-status" class="visually-hidden" role="status" aria-live="polite"></span>
</div>

<div class="login-wrapper w-100 d-flex justify-content-center align-items-center py-4">
    <?= $content ?>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>