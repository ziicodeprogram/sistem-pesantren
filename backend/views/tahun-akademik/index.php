<?php

use common\models\TahunAkademik;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;

$this->title = 'Data Tahun Ajaran';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================
// 1. MESIN STATISTIK (Anti Bocor)
// =========================================================
$baseQuery = clone $dataProvider->query;
$totalTahun = (clone $baseQuery)->count();
$tahunAktif = (clone $baseQuery)->andWhere(['status_aktif' => 1])->count();
$totalSemester = (clone $baseQuery)->select('semester')->distinct()->count();

?>
<div class="tahun-akademik-index">

    <div class="row">
        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-calendar-alt"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 12px;">Total Data Terdaftar</span>
                    <span class="info-box-number text-dark" style="font-size: 1.5rem; line-height: 1.2;">
                        <?= $totalTahun ?> <small style="font-size: 14px; font-weight: normal; color: #6c757d;">Tahun</small>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-success elevation-1"><i class="fas fa-check-circle"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 12px;">Tahun Ajaran Aktif</span>
                    <span class="info-box-number text-dark" style="font-size: 1.5rem; line-height: 1.2;">
                        <?= $tahunAktif ?> <small style="font-size: 14px; font-weight: normal; color: #6c757d;">Berjalan</small>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-layer-group text-white"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 12px;">Semester Terdaftar</span>
                    <span class="info-box-number text-dark" style="font-size: 1.5rem; line-height: 1.2;">
                        <?= $totalSemester ?> <small style="font-size: 14px; font-weight: normal; color: #6c757d;">Tipe</small>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm mt-2">
        <div class="card-header border-0 d-flex justify-content-between align-items-center">
            <h3 class="card-title mt-1 font-weight-bold"><i class="fas fa-calendar-alt text-primary mr-1"></i> Daftar Tahun Ajaran / Akademik</h3>
            <div class="card-tools">
                <?= Html::a('<i class="fas fa-plus mr-1"></i> Tambah Tahun', ['create'], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm']) ?>
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class='p-3 border-top d-flex justify-content-end'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-striped table-hover align-middle m-0'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 5%;']],
                    [
                        'attribute' => 'unit_id',
                        'label' => 'Unit Pendidikan',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->unit ? '<span class="badge badge-warning px-2 py-1 text-dark"><i class="fas fa-school mr-1"></i>' . Html::encode($model->unit->nama_unit) . '</span>' : '-';
                        },
                        'filter' => ArrayHelper::map(UnitPendidikan::find()->all(), 'id', 'nama_unit'),
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 25%;'],
                    ],
                    [
                        'attribute' => 'nama_tahun',
                        'label' => 'Tahun Ajaran',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<div class="font-weight-bold text-dark" style="font-size: 15px;"><i class="far fa-calendar text-muted mr-2"></i>' . Html::encode($model->nama_tahun) . '</div>';
                        },
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 25%;'],
                    ],
                    [
                        'attribute' => 'semester',
                        'label' => 'Semester',
                        'format' => 'raw',
                        'value' => function($model) {
                            $isGanjil = ($model->semester == 'Ganjil');
                            return '<span class="badge ' . ($isGanjil ? 'badge-info' : 'badge-warning text-white') . ' px-3 py-1 font-weight-bold">' . Html::encode($model->semester) . '</span>';
                        },
                        'filter' => ['Ganjil' => 'Ganjil', 'Genap' => 'Genap'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 20%;'],
                    ],
                    [
                        'attribute' => 'status_aktif',
                        'label' => 'Status',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->status_aktif == 1 
                                ? '<span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> AKTIF</span>' 
                                : '<span class="badge badge-danger px-2 py-1"><i class="fas fa-times-circle mr-1"></i> NON-AKTIF</span>';
                        },
                        'filter' => [1 => 'Aktif', 0 => 'Non-Aktif'],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 15%;'],
                    ],
                    [
                        'class' => ActionColumn::className(),
                        'header' => 'Aksi',
                        'template' => '{update} {delete}',
                        'urlCreator' => function ($action, TahunAkademik $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        },
                        'buttons' => [
                            'update' => function($url, $model) {
                                return Html::a('<i class="fas fa-pencil-alt"></i>', $url, ['class' => 'btn btn-sm btn-default mx-1', 'title' => 'Edit']);
                            },
                            'delete' => function($url, $model) {
                                return Html::a('<i class="fas fa-trash text-danger"></i>', $url, [
                                    'class' => 'btn btn-sm btn-default mx-1',
                                    'title' => 'Hapus',
                                    'data-confirm' => 'Yakin ingin menghapus tahun ajaran ini?',
                                    'data-method' => 'post',
                                ]);
                            }
                        ],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 10%; white-space: nowrap;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>