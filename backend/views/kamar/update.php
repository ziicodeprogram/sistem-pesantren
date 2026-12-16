<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Kamar $model */

$this->title = 'Perbarui Kamar: ' . $model->nama_kamar;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Kamar', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_kamar, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Perbarui';
?>
<div class="kamar-update">
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
