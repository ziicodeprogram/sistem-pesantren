<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\Pengampu */

$this->title = 'Detail Jadwal: ' . ($model->mataPelajaran ? $model->mataPelajaran->nama_mapel : '');
$this->params['breadcrumbs'][] = ['label' => 'Jadwal Pengampu', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="pengampu-view">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-calendar-day text-primary mr-2"></i>Informasi Jadwal
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali', ['index'], ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-pencil-alt mr-1"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-warning btn-sm font-weight-bold text-white shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-trash mr-1"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm font-weight-bold shadow-sm px-3',
                'data' => [
                    'confirm' => 'Hapus jadwal ini?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-info-circle mr-1"></i> Rincian Jadwal Mengajar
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
                        'value' => function($model) { return $model->unit ? '<span class="badge badge-secondary px-2 py-1">' . Html::encode($model->unit->nama_unit) . '</span>' : '-'; },
                    ],
                    [
                        'attribute' => 'tahun_akademik_id',
                        'label' => 'Tahun Akademik',
                        'value' => function($model) { return $model->tahunAkademik ? $model->tahunAkademik->nama_tahun . ' (' . $model->tahunAkademik->semester . ')' : '-'; },
                    ],
                    [
                        'attribute' => 'kelas_id',
                        'label' => 'Kelas / Rombel',
                        'format' => 'raw',
                        'value' => function($model) { return $model->kelas ? '<div class="font-weight-bold text-dark"><i class="fas fa-door-open text-muted mr-2"></i>' . Html::encode($model->kelas->nama_kelas) . '</div>' : '-'; },
                    ],
                    [
                        'attribute' => 'mata_pelajaran_id',
                        'label' => 'Mata Pelajaran',
                        'format' => 'raw',
                        'value' => function($model) { return $model->mataPelajaran ? '<div class="font-weight-bold text-primary" style="font-size: 16px;">' . Html::encode($model->mataPelajaran->nama_mapel) . '</div>' : '-'; },
                    ],
                    [
                        'attribute' => 'guru_id',
                        'label' => 'Guru Pengampu',
                        'format' => 'raw',
                        'value' => function($model) { return $model->guru ? '<div class="font-weight-bold text-success"><i class="fas fa-user-tie mr-2"></i>' . Html::encode($model->guru->nama_lengkap) . '</div>' : '-'; },
                    ],
                    [
                        'label' => 'Hari & Jam',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<span class="badge badge-info px-3 py-1 shadow-xs" style="border-radius: 50px; font-size: 13px;"><i class="far fa-calendar-check mr-1"></i> ' . Html::encode($model->hari) . '</span> ' .
                                   '<span class="text-dark font-weight-bold ml-2"><i class="far fa-clock text-warning mr-1"></i> ' . Html::encode(substr((string)$model->waktu_mulai, 0, 5)) . ' - ' . Html::encode(substr((string)$model->waktu_selesai, 0, 5)) . ' WIB</span>';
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