<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\SantriHaid $model */

$namaSantri = $model->santri ? $model->santri->nama_lengkap : 'Santriwati';
$this->title = 'Perbarui Izin Haid: ' . $namaSantri;
$this->params['breadcrumbs'][] = ['label' => 'Izin Haid Santri Putri', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Edit Data';
?>
<div class="santri-haid-update">
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
