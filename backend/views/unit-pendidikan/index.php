<?php

use common\models\UnitPendidikan;
use common\models\Kelas;
use common\models\Guru;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

$this->title = 'Data Unit Pendidikan';
$this->params['breadcrumbs'][] = $this->title;

// Statistik Ringkas
$totalUnit = UnitPendidikan::find()->count();
$totalKelas = Kelas::find()->count();
$totalGuru = Guru::find()->count();
?>

<div class="unit-pendidikan-index">

    <div class="row">
        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-info elevation-1"><i class="fas fa-university"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 12px;">Total Unit Lembaga</span>
                    <span class="info-box-number text-dark" style="font-size: 1.5rem;"><?= $totalUnit ?> <small class="text-muted">Unit</small></span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-chalkboard"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 12px;">Total Rombel (Kelas)</span>
                    <span class="info-box-number text-dark" style="font-size: 1.5rem;"><?= $totalKelas ?> <small class="text-muted">Kelas</small></span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-success elevation-1"><i class="fas fa-user-tie"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 12px;">Total Pendidik</span>
                    <span class="info-box-number text-dark" style="font-size: 1.5rem;"><?= $totalGuru ?> <small class="text-muted">Guru</small></span>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm mt-2">
        <div class="card-header d-flex justify-content-between align-items-center bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-university mr-1"></i> Daftar Unit Pendidikan Lembaga
            </h3>
            <div class="card-tools ml-auto">
                <?= Html::a('<i class="fas fa-plus"></i> Tambah Unit', ['create'], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm px-3']) ?>
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class='p-3 border-top d-flex justify-content-end'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-striped table-hover align-middle m-0'],
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn', 
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 5%;']
                    ],
                    [
                        'attribute' => 'nama_unit',
                        'label' => 'Nama Unit Pendidikan',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<div class="font-weight-bold text-dark" style="font-size: 15px;"><i class="fas fa-graduation-cap text-primary mr-2"></i>' . Html::encode($model->nama_unit) . '</div>';
                        },
                    ],
                    [
                        'class' => ActionColumn::className(),
                        'header' => 'Aksi',
                        'template' => '{view} {update} {delete}',
                        'urlCreator' => function ($action, UnitPendidikan $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        },
                        'buttons' => [
                            'view' => function($url, $model) {
                                return Html::a('<i class="fas fa-eye"></i>', $url, ['class' => 'btn btn-sm btn-default mx-1', 'title' => 'Lihat']);
                            },
                            'update' => function($url, $model) {
                                return Html::a('<i class="fas fa-pencil-alt"></i>', $url, ['class' => 'btn btn-sm btn-default mx-1', 'title' => 'Edit']);
                            },
                            'delete' => function($url, $model) {
                                return Html::a('<i class="fas fa-trash text-danger"></i>', $url, [
                                    'class' => 'btn btn-sm btn-default mx-1',
                                    'title' => 'Hapus',
                                    'data-confirm' => 'Yakin ingin menghapus unit ini?',
                                    'data-method' => 'post',
                                ]);
                            }
                        ],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 15%; white-space: nowrap;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>

<style>
    .table thead th {
        background-color: #f8f9fa;
        text-transform: uppercase;
        font-size: 12px;
        letter-spacing: 0.5px;
        color: #6c757d;
        border-bottom: 2px solid #dee2e6;
        text-align: center;
    }
</style>