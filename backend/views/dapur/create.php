<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Dapur $model */

$this->title = 'Tambah Dapur Baru';
$this->params['breadcrumbs'][] = ['label' => 'Pengelolaan Dapur', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="dapur-create pb-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px;">
                        <i class="fas fa-plus fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Tambah Unit Dapur Pesantren Baru</h5>
                        <p class="text-muted small mb-0">Daftarkan lokasi dapur untuk membagi tempat makan santri sesuai asrama masing-masing.</p>
                    </div>
                </div>

                <?= $this->render('_form', [
                    'model' => $model,
                ]) ?>
            </div>
        </div>
    </div>
</div>
