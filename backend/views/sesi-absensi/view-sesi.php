<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $model common\models\SesiAbsensi */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Rekap ' . $model->nama_sesi;
\yii\web\YiiAsset::register($this);

// 🌟 LOGIKA CERDAS DETEKSI ASAL NAVIGASI 🌟
$from = Yii::$app->request->get('from');
$tanggal = Yii::$app->request->get('tanggal');
$referrer = Yii::$app->request->referrer;

if ($from === 'monitoring-guru' || $from === 'monitoring' || ($referrer && strpos($referrer, 'monitoring-guru') !== false)) {
    $ruteKembali = ['/sesi-absensi/monitoring-guru'];
    if (!empty($tanggal)) {
        $ruteKembali['tanggal'] = $tanggal;
    }
    $labelKembali = 'Kembali ke Monitoring';
} else {
    $ruteKembali = ['portal-guru'];
    $labelKembali = 'Kembali';
}
?>
<div class="portal-guru-view-sesi p-2">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 font-weight-bold text-dark">
            <i class="fas fa-clipboard-check text-success mr-2"></i>Rekap Ringkasan Kelas
        </h5>
        <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> ' . $labelKembali, $ruteKembali, ['class' => 'btn btn-light border btn-sm font-weight-bold shadow-sm px-3']) ?>
    </div>

    <div class="card card-outline card-success shadow-sm mb-4">
        <div class="card-body p-0">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table m-0 align-middle', 'style' => 'font-size: 14px;'],
                'attributes' => [
                    [
                        'attribute' => 'nama_sesi',
                        'label' => 'Kegiatan',
                        'contentOptions' => ['class' => 'font-weight-bold text-dark'],
                    ],
                    [
                        'label' => 'Tanggal',
                        'value' => function($model) {
                            return $model->tanggal ? date('d F Y', strtotime($model->tanggal)) : '-';
                        },
                    ],
                    [
                        'label' => 'Jam Operasional',
                        'value' => function($model) {
                            return substr($model->waktu_mulai, 0, 5) . " s/d " . ($model->waktu_selesai ? substr($model->waktu_selesai, 0, 5) : 'Selesai') . " WIB";
                        },
                    ],
                ],
            ]) ?>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h6 class="card-title font-weight-bold text-secondary m-0">
                <i class="fas fa-users mr-1"></i> Lembar Kehadiran Santri
            </h6>
        </div>
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'summary' => false,
                'emptyText' => '<div class="text-center p-4 text-muted">Belum ada data riwayat absensi pada sesi ini.</div>',
                'tableOptions' => ['class' => 'table table-hover table-striped m-0', 'style' => 'font-size: 14px;'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],
                    [
                        'label' => 'Nama Santri',
                        'value' => function($data) {
                            return $data->santri ? $data->santri->nama_lengkap : '-';
                        }
                    ],
                    [
                        'attribute' => 'status_kehadiran',
                        'label' => 'Status',
                        'format' => 'raw',
                        'value' => function($data) {
                            if ($data->status_kehadiran === 'Hadir' || $data->status_kehadiran === 'H') {
                                return '<span class="badge badge-success px-2 py-1">Hadir</span>';
                            } elseif ($data->status_kehadiran === 'Sakit' || $data->status_kehadiran === 'S') {
                                return '<span class="badge badge-warning px-2 py-1 text-white">Sakit</span>';
                            } elseif ($data->status_kehadiran === 'Izin' || $data->status_kehadiran === 'I') {
                                return '<span class="badge badge-info px-2 py-1">Izin</span>';
                            } else {
                                return '<span class="badge badge-danger px-2 py-1">Alfa</span>';
                            }
                        }
                    ],
                    [
                        'attribute' => 'waktu_scan',
                        'label' => 'Waktu Absen',
                        'value' => function($data) {
                            return $data->waktu_scan ? date('H:i:s', strtotime($data->waktu_scan)) . ' WIB' : '-';
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>