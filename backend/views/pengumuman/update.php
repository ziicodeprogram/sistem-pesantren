<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\Pengumuman */

$this->title = 'Edit Pengumuman: ' . $model->judul;
$this->params['breadcrumbs'][] = ['label' => 'Kelola Pengumuman', 'url' => ['/pengumuman/index']];
$this->params['breadcrumbs'][] = ['label' => $model->judul, 'url' => ['/pengumuman/view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Edit';
?>
<div class="pengumuman-update mb-4">

    <div class="d-flex align-items-center mb-3">
        <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow-sm"
             style="width: 44px; height: 44px; background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);">
            <i class="fas fa-pencil-alt fa-lg"></i>
        </div>
        <div>
            <h4 class="m-0 fw-bold text-dark">Edit Pengumuman</h4>
            <p class="text-muted m-0 small">Ubah informasi edaran atau perbarui berkas dokumen lampiran jika diperlukan.</p>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>