<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\Kelas */

$this->title = 'Kelas ' . $model->nama_kelas;
$this->params['breadcrumbs'][] = ['label' => 'Data Kelas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="kelas-view">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-chalkboard text-primary mr-2"></i>Detail Rincian Kelas
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali', ['index'], ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-pencil-alt mr-1"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-warning btn-sm font-weight-bold text-white shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-trash mr-1"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm font-weight-bold shadow-sm px-3',
                'data' => [
                    'confirm' => 'Apakah Anda yakin ingin menghapus data kelas ini?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-id-card mr-1"></i> Konfigurasi Rombel Resmi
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
                            return $model->unit 
                                ? '<span class="badge badge-secondary px-2 py-1">' . Html::encode($model->unit->nama_unit) . '</span>' 
                                : '-';
                        },
                    ],
                    [
                        'attribute' => 'tahun_akademik_id',
                        'label' => 'Tahun Akademik',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->tahunAkademik 
                                ? '<div class="text-dark font-weight-bold"><i class="far fa-calendar-alt text-muted mr-2"></i>' . Html::encode($model->tahunAkademik->nama_tahun) . ' (' . Html::encode($model->tahunAkademik->semester) . ')</div>' 
                                : '-';
                        },
                    ],
                    [
                        'attribute' => 'nama_kelas',
                        'label' => 'Nama Kelas / Rombel',
                        'contentOptions' => ['class' => 'font-weight-bold text-dark', 'style' => 'font-size: 16px;'],
                    ],
                    [
                        'attribute' => 'guru_id',
                        'label' => 'Wali Kelas',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->guru 
                                ? '<div class="text-primary font-weight-bold"><i class="fas fa-user-tie mr-2"></i>' . Html::encode($model->guru->nama_lengkap) . '</div>' 
                                : '<span class="text-danger font-italic"><i class="fas fa-exclamation-circle mr-1"></i> Belum ditentukan</span>';
                        },
                    ],
                    [
                        'label' => 'Santri Terisi Saat Ini',
                        'format' => 'raw',
                        'value' => function($model) {
                            $terisi = $model->getJumlahSantri();
                            $kapasitas = (int)$model->kapasitas;
                            $persen = $kapasitas > 0 ? round(($terisi / $kapasitas) * 100) : 0;
                            $badgeColor = ($kapasitas > 0 && $terisi >= $kapasitas) ? 'danger' : ($persen >= 80 ? 'warning text-dark' : 'success');
                            return '<span class="badge bg-' . $badgeColor . ' px-3 py-1 font-weight-bold" style="border-radius: 50px; font-size: 13px;"><i class="fas fa-user-graduate mr-1"></i> ' . $terisi . ' Santri</span> '
                                . ($kapasitas > 0 ? '<span class="text-muted ml-2">(' . $persen . '% dari kapasitas ' . $kapasitas . ' santri)</span>' : '');
                        },
                    ],
                    [
                        'attribute' => 'kapasitas',
                        'label' => 'Maksimal Kapasitas',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<span class="badge badge-info px-3 py-1" style="border-radius: 50px;"><i class="fas fa-users mr-1"></i> ' . ($model->kapasitas ?: '-') . ' Santri</span>';
                        },
                    ],
                ],
            ]) ?>
        </div>
    </div>

</div>

<style>
    /* Sentuhan CSS agar tabel DetailView terasa lega dan bersih */
    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.02) !important;
    }
    .table th {
        width: 25%;
        color: #6c757d;
        font-weight: 600;
        font-size: 14px;
        padding: 14px 20px !important;
        border-top: none !important;
    }
    .table td {
        padding: 14px 20px !important;
        border-top: none !important;
        font-size: 14px;
    }
</style>