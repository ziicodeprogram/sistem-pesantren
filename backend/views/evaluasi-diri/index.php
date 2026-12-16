<?php

use common\models\EvaluasiDiri;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\EvaluasiDiriSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Evaluasi Kinerja Guru';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="evaluasi-diri-index">

    <p style="margin-bottom: 20px;">
        <?= Html::a('<i class="fas fa-plus"></i> Buat Evaluasi Baru', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <div class="card card-outline card-warning">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class='p-3'>{summary}\n{pager}</div>",
                'tableOptions' => ['class' => 'table table-striped table-hover align-middle'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],

                    [
                        'attribute' => 'guru_id',
                        'label' => 'Nama Guru',
                        'value' => 'guru.nama_lengkap',
                    ],
                    [
                        'attribute' => 'tahun_akademik_id',
                        'label' => 'Tahun Akademik',
                        'value' => 'tahunAkademik.nama_tahun',
                    ],
                    [
                        'label' => 'Rincian Nilai',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<small>
                                <b>Ped:</b> {$model->nilai_pedagogik} | 
                                <b>Pro:</b> {$model->nilai_profesional} <br>
                                <b>Kep:</b> {$model->nilai_kepribadian} | 
                                <b>Sos:</b> {$model->nilai_sosial}
                            </small>";
                        }
                    ],
                    [
                        'attribute' => 'rata_rata',
                        'label' => 'Rata-rata',
                        'format' => 'raw',
                        'value' => function($model) {
                            $color = 'secondary';
                            if ($model->rata_rata >= 90) $color = 'success';
                            elseif ($model->rata_rata >= 75) $color = 'primary';
                            elseif ($model->rata_rata >= 60) $color = 'warning';
                            else $color = 'danger';
                            
                            return "<span class='badge badge-{$color}' style='font-size: 15px; padding: 6px 12px;'>{$model->rata_rata}</span>";
                        }
                    ],

                    [
                        'class' => ActionColumn::className(),
                        'urlCreator' => function ($action, EvaluasiDiri $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>