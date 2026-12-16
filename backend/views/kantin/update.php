<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\Kantin */

$this->title = 'Ubah Data Kantin: ' . $model->nama_kantin;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Kantin', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_kantin, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Ubah Data';
?>
<div class="kantin-update pb-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="fas fa-edit text-warning me-2"></i> <?= Html::encode($this->title) ?></h3>
            <p class="text-muted m-0">Perbarui profil operasional, PIC, atau reset password login kasir.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-eye me-1"></i> Lihat Detail', ['view', 'id' => $model->id], ['class' => 'btn btn-outline-primary rounded-pill px-3 me-2']) ?>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar', ['index'], ['class' => 'btn btn-outline-secondary rounded-pill px-3']) ?>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
