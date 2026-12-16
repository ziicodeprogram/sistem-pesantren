<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\EvaluasiDiri $model */

$namaGuru = $model->guru ? $model->guru->nama_lengkap : 'Detail Evaluasi';
$this->title = 'Hasil Evaluasi: ' . $namaGuru;
$this->params['breadcrumbs'][] = ['label' => 'Evaluasi Kinerja', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="evaluasi-diri-view">

    <p style="margin-bottom: 20px;">
        <?= Html::a('<i class="fas fa-edit"></i> Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('<i class="fas fa-trash"></i> Hapus', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Apakah Anda yakin ingin menghapus data evaluasi ini?',
                'method' => 'post',
            ],
        ]) ?>
        <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', ['index'], ['class' => 'btn btn-secondary']) ?>
    </p>

    <div class="row">
        <div class="col-md-5">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title"><b>Informasi Target Evaluasi</b></h3></div>
                <div class="card-body p-0">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-striped detail-view mb-0'],
                        'attributes' => [
                            [
                                'label' => 'Nama Guru',
                                'value' => function($model) { return $model->guru ? $model->guru->nama_lengkap : '-'; }
                            ],
                            [
                                'label' => 'Unit Pendidikan',
                                'value' => function($model) { return $model->guru && $model->guru->unit ? $model->guru->unit->nama_unit : '-'; }
                            ],
                            [
                                'label' => 'Tahun Akademik',
                                'value' => function($model) { return $model->tahunAkademik ? $model->tahunAkademik->nama_tahun : '-'; }
                            ],
                        ],
                    ]) ?>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card card-outline card-warning">
                <div class="card-header"><h3 class="card-title"><b>Rincian Penilaian (Skala 0-100)</b></h3></div>
                <div class="card-body p-0">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-striped detail-view mb-0'],
                        'attributes' => [
                            'nilai_pedagogik',
                            'nilai_profesional',
                            'nilai_kepribadian',
                            'nilai_sosial',
                            [
                                'attribute' => 'rata_rata',
                                'format' => 'raw',
                                'value' => function($model) {
                                    $color = 'secondary';
                                    if ($model->rata_rata >= 90) $color = 'success';
                                    elseif ($model->rata_rata >= 75) $color = 'primary';
                                    elseif ($model->rata_rata >= 60) $color = 'warning';
                                    else $color = 'danger';
                                    return "<span class='badge badge-{$color}' style='font-size: 16px; padding: 5px 10px;'>{$model->rata_rata}</span>";
                                }
                            ],
                            'catatan:ntext',
                            'updated_at:datetime',
                        ],
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

</div>