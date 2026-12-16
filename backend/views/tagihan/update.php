<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\Tagihan */

// Buat judulnya jadi lebih dinamis dan rapi
$this->title = 'Edit Tagihan: ' . $model->jenis_tagihan;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Tagihan', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => 'Detail', 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Edit Data';
?>
<div class="tagihan-update">

    <div class="row justify-content-center mt-2">
        <div class="col-md-9">
            
            <?= $this->render('_form', [
                'model' => $model,
            ]) ?>

        </div>
    </div>

</div>