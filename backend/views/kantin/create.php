<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\Kantin */

$this->title = 'Tambah Kantin Baru';
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Kantin', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="kantin-create pb-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="fas fa-plus-circle text-success me-2"></i> <?= Html::encode($this->title) ?></h3>
            <p class="text-muted m-0">Daftarkan unit kantin baru dan siapkan akun akses mesin kasirnya.</p>
        </div>
        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar', ['index'], ['class' => 'btn btn-outline-secondary rounded-pill px-3']) ?>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
