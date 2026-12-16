<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\SantriSakit $model */

$this->title = 'Catat Santri Sakit';
$this->params['breadcrumbs'][] = ['label' => 'Santri Sakit', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="santri-sakit-create pb-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-file-medical text-primary me-2"></i>Catat Santri Sakit Baru</h4>
            <p class="text-muted mb-0">Input rekam medis santri yang berhalangan mengikuti kegiatan pesantren karena sakit.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar', ['index'], [
                'class' => 'btn btn-outline-secondary rounded-pill px-3 py-2 fw-semibold'
            ]) ?>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
