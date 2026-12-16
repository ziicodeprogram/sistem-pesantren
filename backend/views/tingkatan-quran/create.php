<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\TingkatanQuran $model */

$this->title = 'Tambah Tingkatan Al-Qur\'an';
$this->params['breadcrumbs'][] = ['label' => 'Tingkatan Al-Qur\'an', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="tingkatan-quran-create">
    <div class="mb-4">
        <h4 class="fw-bold text-dark mb-1">
            <i class="fas fa-plus-circle text-success me-2"></i><?= Html::encode($this->title) ?>
        </h4>
        <p class="text-muted small mb-0">Tambahkan tingkatan atau jenjang mengaji baru ke dalam kurikulum pesantren</p>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
