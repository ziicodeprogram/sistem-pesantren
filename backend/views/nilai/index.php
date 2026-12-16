<?php

use common\models\Nilai;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\NilaiSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Administrasi Nilai Santri';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="nilai-index">

    <p style="margin-bottom: 20px;">
        <?= Html::a('<i class="fas fa-plus"></i> Input Nilai Baru', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <div class="card card-outline card-primary">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class='p-3'>{summary}\n{pager}</div>",
                'tableOptions' => ['class' => 'table table-striped table-hover'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],

                    [
                        'attribute' => 'santri_id',
                        'label' => 'Nama Santri',
                        'value' => 'santri.nama_lengkap',
                    ],
                    [
                        'label' => 'Mata Pelajaran',
                        'value' => function($model) {
                            return $model->pengampu && $model->pengampu->mataPelajaran ? $model->pengampu->mataPelajaran->nama_mapel : '-';
                        }
                    ],
                    [
                        'label' => 'Kelas',
                        'value' => function($model) {
                            return $model->pengampu && $model->pengampu->kelas ? $model->pengampu->kelas->nama_kelas : '-';
                        }
                    ],
                    [
                        'attribute' => 'nilai_akhir',
                        'label' => 'Nilai Akhir',
                        'format' => ['decimal', 2],
                    ],
                    [
                        'attribute' => 'grade',
                        'format' => 'raw',
                        'filter' => ['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', 'E' => 'E'],
                        'value' => function($model) {
                            $color = 'secondary';
                            if ($model->grade == 'A') $color = 'success';
                            elseif ($model->grade == 'B') $color = 'primary';
                            elseif ($model->grade == 'C') $color = 'warning';
                            elseif ($model->grade == 'D' || $model->grade == 'E') $color = 'danger';
                            
                            return "<span class='badge badge-{$color}' style='font-size: 14px; padding: 5px 10px;'>{$model->grade}</span>";
                        }
                    ],

                    [
                        'class' => ActionColumn::className(),
                        'urlCreator' => function ($action, Nilai $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>