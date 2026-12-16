<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Dapur $model */

$this->title = 'Ubah Dapur: ' . $model->nama_dapur;
$this->params['breadcrumbs'][] = ['label' => 'Pengelolaan Dapur', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_dapur, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Ubah Data';
?>

<div class="dapur-update pb-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px;">
                        <i class="fas fa-edit fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Ubah Data Dapur</h5>
                        <p class="text-muted small mb-0">Perbarui informasi lokasi, daya tampung porsi, atau penanggung jawab dapur.</p>
                    </div>
                </div>

                <?= $this->render('_form', [
                    'model' => $model,
                ]) ?>
            </div>
        </div>
    </div>
</div>
