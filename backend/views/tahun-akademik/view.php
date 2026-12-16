<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\TahunAkademik */

$this->title = $model->nama_tahun . ' (' . $model->semester . ')';
$this->params['breadcrumbs'][] = ['label' => 'Tahun Ajaran', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="tahun-akademik-view">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-calendar-alt text-primary mr-2"></i>Rincian Tahun Ajaran
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali', ['index'], ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-pencil-alt mr-1"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-warning btn-sm font-weight-bold text-white shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-trash mr-1"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm font-weight-bold shadow-sm px-3',
                'data' => [
                    'confirm' => 'Apakah Anda yakin ingin menghapus data periode ini?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-id-card mr-1"></i> Detail Parameter Periode
            </h3>
        </div>
        
        <div class="card-body p-0 table-responsive">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-striped table-hover m-0 align-middle'],
                'attributes' => [
                    [
                        'attribute' => 'unit_id',
                        'label' => 'Unit Pendidikan',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->unit ? '<span class="badge badge-secondary px-2 py-1">' . Html::encode($model->unit->nama_unit) . '</span>' : '-';
                        },
                    ],
                    [
                        'attribute' => 'nama_tahun',
                        'label' => 'Tahun Ajaran / Akademik',
                        'contentOptions' => ['class' => 'font-weight-bold text-dark', 'style' => 'font-size: 15px;'],
                    ],
                    [
                        'attribute' => 'semester',
                        'label' => 'Semester',
                        'format' => 'raw',
                        'value' => function($model) {
                            $isGanjil = ($model->semester == 'Ganjil');
                            $class = $isGanjil ? 'badge-info' : 'badge-warning text-white';
                            return '<span class="badge ' . $class . ' px-3 py-1 font-weight-bold">' . Html::encode($model->semester) . '</span>';
                        },
                    ],
                    [
                        'attribute' => 'status_aktif',
                        'label' => 'Status Aktif',
                        'format' => 'raw',
                        'value' => function($model) {
                            $icon = $model->status_aktif == 1 ? 'fa-check-circle text-success' : 'fa-times-circle text-danger';
                            $text = $model->status_aktif == 1 ? 'PERIODE AKTIF OPERASIONAL' : 'NON-AKTIF';
                            return '<div class="font-weight-bold" style="font-size: 13px;"><i class="fas ' . $icon . ' mr-1"></i> ' . $text . '</div>';
                        },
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