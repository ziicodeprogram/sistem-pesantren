<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\Pembayaran */

$this->title = 'Catat Pembayaran Manual';
$this->params['breadcrumbs'][] = ['label' => 'Riwayat Pembayaran', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="pembayaran-create pb-4">

    <!-- Memanggil Form Utama -->
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>