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
    <link rel="expect" href="#appNavbar" blocking="render">

    <!-- SweetAlert2 Modern Alert & Confirmation -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js" crossorigin="anonymous"></script>

    <?php $this->head() ?>
</head>
<body class="backend-body">
<?php $this->beginBody() ?>
<?= $this->render('@common/views/_post_login_splash') ?>

<div class="app-wrapper" id="appWrapper">
    <!-- Backdrop for Mobile Drawer -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Main Sidebar Container -->
    <?= $this->render('sidebar') ?>

    <!-- Main Content Shell -->
    <div class="app-main">
        <!-- Top Navbar -->
        <?= $this->render('navbar') ?>

        <!-- Content Area -->
        <?= $this->render('content', ['content' => $content]) ?>

        <!-- Footer -->
        <?= $this->render('footer') ?>
    </div>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
