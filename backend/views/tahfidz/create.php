<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\TahfidzSetoran */
/* @var $santriList array */
/* @var $ustadzList array */

$this->title = 'Catat Setoran Tahfidz Baru';
$this->params['breadcrumbs'][] = ['label' => 'Setoran Tahfidz', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="tahfidz-create">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0 text-success">
            <i class="fas fa-plus-circle me-2"></i><?= Html::encode($this->title) ?>
        </h4>
        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
        'santriList' => $santriList,
        'ustadzList' => $ustadzList,
    ]) ?>
</div>
