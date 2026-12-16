<?php

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use yii\helpers\Html;

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100" data-sw-url="<?= Html::encode(rtrim((string)Yii::getAlias('@web'), '/') . '/sw.js') ?>" data-sw-scope="<?= Html::encode(rtrim((string)Yii::getAlias('@web'), '/') . '/') ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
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
<body class="login-page-theme">
<?php $this->beginBody() ?>

<?= $content ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage();
