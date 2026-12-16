<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\RiwayatUangSaku $model */

$this->title = 'Update Riwayat Uang Saku: ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Riwayat Uang Sakus', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="riwayat-uang-saku-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
