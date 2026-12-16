<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\UnitPendidikan */

$this->title = 'Update Unit: ' . $model->nama_unit;
$this->params['breadcrumbs'][] = ['label' => 'Unit Pendidikan', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_unit, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="unit-pendidikan-update">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-pencil-alt text-warning mr-2"></i><?= Html::encode($this->title) ?>
        </h3>
        <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Batal', ['index'], ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold shadow-sm px-3']) ?>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>