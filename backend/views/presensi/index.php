<?php

use common\models\Presensi;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\PresensiSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Riwayat Presensi / Hasil Scan';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="presensi-index">

    <p style="margin-bottom: 20px;">
        <?= Html::a('<i class="fas fa-plus"></i> Input Manual Presensi', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <div class="card card-outline card-info">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class='p-3'>{summary}\n{pager}</div>",
                'tableOptions' => ['class' => 'table table-striped table-hover align-middle'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],

                    [
                        'attribute' => 'sesi_id',
                        'label' => 'Sesi Absensi',
                        'value' => function($model) {
                            return $model->sesi ? '[' . $model->sesi->kategori . '] ' . $model->sesi->nama_sesi : '-';
                        }
                    ],
                    [
                        'attribute' => 'santri_id',
                        'label' => 'Nama Santri',
                        'value' => function($model) {
                            return $model->santri ? $model->santri->nama_lengkap . ' (' . $model->santri->komplek . ')' : '-';
                        }
                    ],
                    [
                        'attribute' => 'waktu_scan',
                        'label' => 'Waktu Scan',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<i class="far fa-clock"></i> ' . date('d M Y - H:i:s', strtotime($model->waktu_scan));
                        }
                    ],
                    [
                        'attribute' => 'status_kehadiran',
                        'format' => 'raw',
                        'filter' => ['Hadir' => 'Hadir', 'Izin' => 'Izin', 'Sakit' => 'Sakit', 'Alpha' => 'Alpha'],
                        'value' => function($model) {
                            $color = 'secondary';
                            if ($model->status_kehadiran == 'Hadir') $color = 'success';
                            elseif ($model->status_kehadiran == 'Izin') $color = 'primary';
                            elseif ($model->status_kehadiran == 'Sakit') $color = 'warning';
                            elseif ($model->status_kehadiran == 'Alpha') $color = 'danger';
                            
                            return "<span class='badge badge-{$color}' style='font-size: 14px; padding: 5px 10px;'>" . Html::encode($model->status_kehadiran) . "</span>";
                        }
                    ],
                    'keterangan',

                    [
                        'class' => ActionColumn::className(),
                        'urlCreator' => function ($action, Presensi $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>