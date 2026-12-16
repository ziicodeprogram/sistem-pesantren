<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\SantriSakit $model */

$nama = $model->santri ? $model->santri->nama_lengkap : 'Santri';
$this->title = 'Perbarui Catatan Sakit: ' . $nama;
$this->params['breadcrumbs'][] = ['label' => 'Santri Sakit', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $nama, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Edit Rekam Medis';
?>

<div class="santri-sakit-update pb-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-edit text-primary me-2"></i>Edit Catatan Kesehatan</h4>
            <p class="text-muted mb-0">Perbarui diagnosa, obat, tindakan, atau lokasi perawatan untuk santri: <b><?= Html::encode($nama) ?></b></p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-eye me-1"></i> Lihat Detail', ['view', 'id' => $model->id], [
                'class' => 'btn btn-outline-info rounded-pill px-3 py-2 fw-semibold me-2'
            ]) ?>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], [
                'class' => 'btn btn-outline-secondary rounded-pill px-3 py-2 fw-semibold'
            ]) ?>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
