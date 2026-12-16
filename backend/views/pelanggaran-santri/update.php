<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\PelanggaranSantri */

$this->title = 'Ubah Catatan Pelanggaran: ' . $model->nomor_pelanggaran;
$this->params['breadcrumbs'][] = ['label' => 'Buku Pelanggaran', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nomor_pelanggaran, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Ubah';
?>

<div class="pelanggaran-santri-update pb-5">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fas fa-pencil-alt text-warning me-2"></i> Ubah Catatan Pelanggaran Santri
            </h4>
            <p class="text-muted small mb-0">
                Memperbarui catatan No. Register: <b><?= Html::encode($model->nomor_pelanggaran) ?></b> (<?= Html::encode($model->santri ? $model->santri->nama_lengkap : '') ?>)
            </p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary rounded-pill px-3']) ?>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
