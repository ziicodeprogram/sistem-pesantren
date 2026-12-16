<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\PeriodeLibur $model */

$this->title = 'Ubah Agenda Libur: ' . $model->nama_libur;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Liburan', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_libur, 'url' => ['absensi', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Ubah';
?>
<div class="periode-libur-update">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1"><i class="fas fa-edit text-warning me-2"></i><?= Html::encode($this->title) ?></h2>
            <p class="text-muted mb-0">Perbarui tanggal mulai, batas kembali, atau kategori liburan.</p>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
