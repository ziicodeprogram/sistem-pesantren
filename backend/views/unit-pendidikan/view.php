<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\UnitPendidikan */

$this->title = $model->nama_unit;
$this->params['breadcrumbs'][] = ['label' => 'Unit Pendidikan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="unit-pendidikan-view">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-university text-primary mr-2"></i>Rincian Unit Lembaga
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali', ['index'], ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-pencil-alt mr-1"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-warning btn-sm font-weight-bold text-white shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-trash mr-1"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm font-weight-bold shadow-sm px-3',
                'data' => [
                    'confirm' => 'Apakah Anda yakin ingin menghapus unit ini?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-id-card mr-1"></i> Detail Parameter Unit Instansi
            </h3>
        </div>
        
        <div class="card-body p-0 table-responsive">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-striped table-hover m-0 align-middle'],
                'attributes' => [
                    [
                        'attribute' => 'id',
                        'label' => 'ID System Unit',
                        'contentOptions' => ['class' => 'text-muted small'],
                    ],
                    [
                        'attribute' => 'nama_unit',
                        'label' => 'Nama Instansi Pendidikan',
                        'contentOptions' => ['class' => 'font-weight-bold text-dark', 'style' => 'font-size: 16px;'],
                    ],
                ],
            ]) ?>
        </div>
    </div>

</div>

<style>
    .table-hover tbody tr:hover { background-color: rgba(0, 123, 255, 0.02) !important; }
    .table th { width: 30%; color: #6c757d; font-weight: 600; padding: 14px 20px !important; border-top: none !important; }
    .table td { padding: 14px 20px !important; border-top: none !important; }
</style>