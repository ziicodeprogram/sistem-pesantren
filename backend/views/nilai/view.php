<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Nilai $model */

$namaSantri = $model->santri ? $model->santri->nama_lengkap : 'Detail Nilai';
$this->title = 'Rincian Nilai: ' . $namaSantri;
$this->params['breadcrumbs'][] = ['label' => 'Administrasi Nilai', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="nilai-view">

    <p style="margin-bottom: 20px;">
        <?= Html::a('<i class="fas fa-edit"></i> Update Nilai', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('<i class="fas fa-trash"></i> Hapus', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Apakah Anda yakin ingin menghapus data nilai ini?',
                'method' => 'post',
            ],
        ]) ?>
        <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', ['index'], ['class' => 'btn btn-secondary']) ?>
    </p>

    <div class="row">
        <div class="col-md-6">
            <div class="card card-outline card-info">
                <div class="card-header"><h3 class="card-title"><b>Informasi Akademik</b></h3></div>
                <div class="card-body p-0">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-striped detail-view mb-0'],
                        'attributes' => [
                            [
                                'label' => 'Nama Santri',
                                'value' => function($model) { return $model->santri ? $model->santri->nama_lengkap . ' (' . $model->santri->nis . ')' : '-'; }
                            ],
                            [
                                'label' => 'Mata Pelajaran',
                                'value' => function($model) { return $model->pengampu && $model->pengampu->mataPelajaran ? $model->pengampu->mataPelajaran->nama_mapel : '-'; }
                            ],
                            [
                                'label' => 'Kelas / Rombel',
                                'value' => function($model) { return $model->pengampu && $model->pengampu->kelas ? $model->pengampu->kelas->nama_kelas : '-'; }
                            ],
                            [
                                'label' => 'Guru Pengampu',
                                'value' => function($model) { return $model->pengampu && $model->pengampu->guru ? $model->pengampu->guru->nama_lengkap : '-'; }
                            ],
                            [
                                'label' => 'Tahun Akademik',
                                'value' => function($model) { return $model->pengampu && $model->pengampu->tahunAkademik ? $model->pengampu->tahunAkademik->nama_tahun : '-'; }
                            ],
                        ],
                    ]) ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card card-outline card-success">
                <div class="card-header"><h3 class="card-title"><b>Rincian Penilaian</b></h3></div>
                <div class="card-body p-0">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-striped detail-view mb-0'],
                        'attributes' => [
                            'nilai_tugas',
                            'nilai_uts',
                            'nilai_uas',
                            [
                                'attribute' => 'nilai_akhir',
                                'format' => ['decimal', 2],
                                'contentOptions' => ['style' => 'font-weight: bold; font-size: 16px;'],
                            ],
                            [
                                'attribute' => 'grade',
                                'format' => 'raw',
                                'value' => function($model) {
                                    $color = 'secondary';
                                    if ($model->grade == 'A') $color = 'success';
                                    elseif ($model->grade == 'B') $color = 'primary';
                                    elseif ($model->grade == 'C') $color = 'warning';
                                    elseif ($model->grade == 'D' || $model->grade == 'E') $color = 'danger';
                                    return "<span class='badge badge-{$color}' style='font-size: 16px; padding: 5px 10px;'>{$model->grade}</span>";
                                }
                            ],
                            'keterangan:ntext',
                            'updated_at:datetime',
                        ],
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

</div>