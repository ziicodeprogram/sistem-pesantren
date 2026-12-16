<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\MataPelajaran $model */

$this->title = 'Rincian: ' . $model->nama_mapel;
$this->params['breadcrumbs'][] = ['label' => 'Mata Pelajaran', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>

<div class="mata-pelajaran-view">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-book text-primary mr-2"></i> Rincian Mata Pelajaran
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', ['index'], ['class' => 'btn btn-light border btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-edit"></i> Ubah Data', ['update', 'id' => $model->id], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-trash"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm font-weight-bold shadow-sm px-3',
                'data' => [
                    'confirm' => 'Apakah Anda yakin ingin menghapus data mata pelajaran ini?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body p-0">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-striped table-hover detail-view m-0'],
                'attributes' => [
                    [
                        'attribute' => 'unit_id',
                        'label' => 'Unit Pendidikan',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->unit 
                                ? '<span class="badge badge-info px-3 py-1" style="font-size:13px;"><i class="fas fa-school mr-1"></i> ' . Html::encode($model->unit->nama_unit) . '</span>' 
                                : '<span class="text-muted"><i>Semua Unit</i></span>';
                        }
                    ],
                    [
                        'attribute' => 'kode_mapel',
                        'label' => 'Kode Mapel',
                        'contentOptions' => ['style' => 'font-weight: bold; font-size: 15px;'],
                    ],
                    'nama_mapel',
                    
                    // 🌟 TAMBAHAN: TAMPILKAN NAMA KITAB 🌟
                    [
                        'attribute' => 'nama_kitab',
                        'label' => 'Nama Kitab / Referensi',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->nama_kitab 
                                ? '<span class="font-weight-bold text-dark" style="font-size: 16px;">' . Html::encode($model->nama_kitab) . '</span>'
                                : '<span class="text-muted"><i>Tidak ada (Mapel Formal)</i></span>';
                        }
                    ],

                    [
                        'attribute' => 'kelompok',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->kelompok 
                                ? '<span class="badge badge-secondary px-2 py-1" style="font-size:13px;"><i class="fas fa-layer-group mr-1"></i> ' . Html::encode($model->kelompok) . '</span>'
                                : '-';
                        }
                    ],

                    // 🌟 TAMBAHAN: TAMPILKAN KATEGORI PENILAIAN 🌟
                    [
                        'attribute' => 'kategori',
                        'label' => 'Kategori Rapor Madin',
                        'format' => 'raw',
                        'value' => function($model) {
                            if (!$model->kategori) return '<span class="text-muted"><i>Belum Diset</i></span>';
                            
                            $badges = [
                                'Akademik' => 'badge-primary',
                                'hafalan' => 'badge-info',
                                'praktek' => 'badge-warning text-dark',
                                'quran' => 'badge-success',
                                'lain' => 'badge-secondary'
                            ];
                            $labels = [
                                'Akademik' => 'Akademik Umum',
                                'hafalan' => 'Hafalan / Nadhom',
                                'praktek' => 'Praktek / Praktikum',
                                'quran' => 'Al-Quran / Tajwid',
                                'lain' => 'Lain-lain (Ekstra)'
                            ];
                            
                            $bg = isset($badges[$model->kategori]) ? $badges[$model->kategori] : 'badge-dark';
                            $text = isset($labels[$model->kategori]) ? $labels[$model->kategori] : strtoupper($model->kategori);
                            
                            return '<span class="badge ' . $bg . ' px-3 py-1" style="font-size:13px;"><i class="fas fa-tag mr-1"></i> ' . $text . '</span>';
                        }
                    ],

                    [
                        'attribute' => 'status_aktif',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->status_aktif == 1 
                                ? '<span class="badge badge-success px-3 py-2">Aktif</span>' 
                                : '<span class="badge badge-danger px-3 py-2">Non-aktif</span>';
                        }
                    ],
                    'created_at:datetime',
                    'updated_at:datetime',
                ],
            ]) ?>
        </div>
    </div>

</div>

<style>
    .detail-view th { 
        width: 30%; 
        font-weight: 600; 
        color: #495057; 
        background-color: #f8f9fa; 
        padding-left: 20px !important; 
        vertical-align: middle; 
    }
    .detail-view td { 
        color: #212529; 
        padding-left: 20px !important; 
        vertical-align: middle; 
    }
</style>