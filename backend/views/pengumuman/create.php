<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\Pengumuman */

$this->title = 'Buat Pengumuman Baru';
$this->params['breadcrumbs'][] = ['label' => 'Kelola Pengumuman', 'url' => ['/pengumuman/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="pengumuman-create mb-4">

    <div class="d-flex align-items-center mb-3">
        <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow-sm"
             style="width: 44px; height: 44px; background: linear-gradient(135deg, #047857 0%, #059669 100%);">
            <i class="fas fa-bullhorn fa-lg"></i>
        </div>
        <div>
            <h4 class="m-0 fw-bold text-dark">Terbitkan Pengumuman Baru</h4>
            <p class="text-muted m-0 small">Lengkapi formulir di bawah ini dan lampirkan berkas PDF surat edaran resmi.</p>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>