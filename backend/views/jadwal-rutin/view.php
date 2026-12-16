<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\JadwalRutin $model */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Jadwal Rutins', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="jadwal-rutin-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
                        'label' => 'Jadwal / Pelaksanaan',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->kategori == 'Pesantren') {
                                // Menggabungkan Hari Rutinan dan Tanggal Riil Pelaksanaan
                                $hari = $model->hari_rutinan ? Html::encode($model->hari_rutinan) : 'Rutinan';
                                $tgl = $model->tanggal ? ' (' . date('d F Y', strtotime($model->tanggal)) . ')' : '';
                                return "<b class='text-success'><i class='fas fa-redo mr-1'></i> " . $hari . $tgl . "</b>";
                            } else {
                                return "<b class='text-primary'><i class='far fa-calendar-alt mr-1'></i> Tanggal: " . ($model->tanggal ? date('d F Y', strtotime($model->tanggal)) : '-') . "</b>";
                            }
                        },
                    ],
    ]) ?>

</div>
