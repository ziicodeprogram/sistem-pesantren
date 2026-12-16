<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\TingkatanQuran $model */

$this->title = 'Edit Tingkatan: ' . $model->nama_tingkatan;
$this->params['breadcrumbs'][] = ['label' => 'Tingkatan Al-Qur\'an', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_tingkatan];
$this->params['breadcrumbs'][] = 'Edit';
?>
<div class="tingkatan-quran-update">
    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1">
            <i class="fas fa-edit text-warning me-2"></i><?= Html::encode($this->title) ?>
        </h4>
        <p class="text-muted small mb-0">Perbarui nama, urutan, atau target capaian tingkatan Al-Qur'an</p>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
