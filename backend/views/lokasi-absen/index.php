<?php
use yii\helpers\Html;
use yii\grid\GridView;

$this->title = 'Kelola Titik Lokasi GPS';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="lokasi-absen-index">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="font-weight-bold text-dark mb-0"><i class="fas fa-map-marked-alt text-primary mr-2"></i> <?= Html::encode($this->title) ?></h3>
            <p class="text-muted mb-0">Atur kordinat dan radius wilayah absensi Pesantren.</p>
        </div>
        <?= Html::a('<i class="fas fa-plus mr-1"></i> Tambah Lokasi', ['create'], ['class' => 'btn btn-primary font-weight-bold rounded-pill shadow-sm px-4']) ?>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 15px; overflow: hidden; border-top: 4px solid #007bff !important;">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class='p-3'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center', 'style' => 'width: 5%;']],

                    [
                        'attribute' => 'nama_lokasi',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<div class='font-weight-bold text-dark'>" . Html::encode($model->nama_lokasi) . "</div>";
                        }
                    ],
                    [
                        'attribute' => 'latitude',
                        'label' => 'Titik Kordinat (Lat, Long)',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='text-muted'><i class='fas fa-map-pin text-danger mr-1'></i> " . Html::encode($model->latitude) . ", " . Html::encode($model->longitude) . "</span>";
                        }
                    ],
                    [
                        'attribute' => 'radius_meter',
                        'label' => 'Radius Toleransi',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='badge badge-success px-3 py-2' style='font-size:0.9rem;'>" . Html::encode($model->radius_meter) . " Meter</span>";
                        },
                        'contentOptions' => ['class' => 'text-center', 'style' => 'width: 15%;'],
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'template' => '{update} {delete}', // View dihilangkan agar ringkas
                        'buttons' => [
                            'update' => function ($url, $model) {
                                return Html::a('<i class="fas fa-edit"></i> Edit', $url, ['class' => 'btn btn-sm btn-warning shadow-sm font-weight-bold mr-1']);
                            },
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash"></i> Hapus', $url, [
                                    'class' => 'btn btn-sm btn-danger shadow-sm font-weight-bold',
                                    'data-confirm' => 'Yakin ingin menghapus titik lokasi ini?',
                                    'data-method' => 'post'
                                ]);
                            },
                        ],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'width: 15%;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>