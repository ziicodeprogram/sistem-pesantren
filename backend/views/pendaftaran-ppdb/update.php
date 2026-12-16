<?php
use yii\helpers\Html;

$this->title = 'Edit Data Calon Santri: ' . $model->nama_lengkap;
$this->params['breadcrumbs'][] = ['label' => 'PPDB', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->no_pendaftaran, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Edit';
?>
<div class="pendaftaran-ppdb-update">
    <!-- Menggunakan ulang form multi-tab yang sudah kita buat -->
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>