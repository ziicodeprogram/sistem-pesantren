<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\PelanggaranSantri */

$this->title = 'Catat Pelanggaran Santri Baru';
$this->params['subtitle'] = 'Pos Kamtib • Pencatatan Pelanggaran Tata Tertib & Sanksi Takzir';
$this->params['breadcrumbs'][] = ['label' => 'Buku Pelanggaran', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$this->params['headerActions'] = Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Buku Pelanggaran', ['index'], [
    'class' => 'btn btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold shadow-xs'
]);
?>

<div class="pelanggaran-santri-create pb-5">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
