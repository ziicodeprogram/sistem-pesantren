<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\Kelas */

$this->title = 'Update Kelas: ' . $model->nama_kelas;
$this->params['breadcrumbs'][] = ['label' => 'Data Kelas', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_kelas, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="kelas-update">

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