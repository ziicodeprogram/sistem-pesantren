<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\SantriPulang */

$this->title = 'Ubah Catatan Izin Pulang: ' . $model->nomor_surat;
$this->params['breadcrumbs'][] = ['label' => 'Santri Pulang', 'url' => ['/santri-pulang/index']];
$this->params['breadcrumbs'][] = ['label' => $model->nomor_surat, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Ubah';
?>
<div class="santri-pulang-update pb-5">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fas fa-pencil-alt text-warning me-2"></i> Ubah Catatan Izin Pulang Santri
            </h4>
            <p class="text-muted small mb-0">
                Memperbarui perizinan No. Surat: <b><?= Html::encode($model->nomor_surat) ?></b> (<?= Html::encode($model->santri ? $model->santri->nama_lengkap : '') ?>)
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
