<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\User */

$this->title = $model->username;
$this->params['breadcrumbs'][] = ['label' => 'Kelola Pengguna', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="user-view">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-user-shield text-primary mr-2"></i>Detail Akun Pengguna
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali', ['index'], ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-pencil-alt mr-1"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-warning btn-sm font-weight-bold text-white shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-trash mr-1"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm font-weight-bold shadow-sm px-3',
                'data' => [
                    'confirm' => 'Apakah Anda yakin ingin menghapus akun pengguna ini?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-id-card mr-1"></i> Informasi Autentikasi & Hak Akses
            </h3>
        </div>
        
        <div class="card-body p-0 table-responsive">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-striped table-hover m-0 align-middle'],
                'attributes' => [
                    [
                        'attribute' => 'id',
                        'label' => 'ID Pengguna',
                        'contentOptions' => ['class' => 'text-muted small'],
                    ],
                    [
                        'attribute' => 'username',
                        'label' => 'Username Akun',
                        'contentOptions' => ['class' => 'font-weight-bold text-dark', 'style' => 'font-size: 15px;'],
                    ],
                    [
                        'attribute' => 'email',
                        'label' => 'Alamat Email',
                        'format' => 'email',
                    ],
                    [
                        'attribute' => 'role',
                        'label' => 'Level Akses (Role)',
                        'format' => 'raw',
                        'value' => function($model) {
                            // Menyesuaikan logika role sistem: role 1 biasanya bertindak sebagai Superadmin
                            if ($model->role == 1) {
                                return '<span class="badge badge-danger px-3 py-2 shadow-sm" style="border-radius: 50px;"><i class="fas fa-crown mr-1"></i> Superadmin</span>';
                            }
                            return '<span class="badge badge-primary px-3 py-2 shadow-sm" style="border-radius: 50px;"><i class="fas fa-user-cog mr-1"></i> Admin Unit</span>';
                        },
                    ],
                    [
                        'attribute' => 'unit_id',
                        'label' => 'Otoritas Wilayah Unit',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->unit 
                                ? '<span class="badge badge-secondary px-2 py-1 font-weight-bold">' . Html::encode($model->unit->nama_unit) . '</span>' 
                                : '<span class="text-muted font-italic"><i class="fas fa-globe mr-1"></i> Akses Global (Semua Unit)</span>';
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'label' => 'Status Akun',
                        'format' => 'raw',
                        'value' => function($model) {
                            // Standar Yii2 advanced status aktif bernilai 10
                            $isActive = ($model->status == 10 || $model->status == 1);
                            $icon = $isActive ? 'fa-check-circle text-success' : 'fa-times-circle text-danger';
                            $text = $isActive ? 'AKTIF / TERAUTORISASI' : 'NON-AKTIF / DIBLOKIR';
                            return '<div class="font-weight-bold" style="font-size: 13px;"><i class="fas ' . $icon . ' mr-1"></i> ' . $text . '</div>';
                        },
                    ],
                    [
                        'attribute' => 'created_at',
                        'label' => 'Tanggal Registrasi',
                        'value' => function($model) {
                            return date('d M Y, H:i', $model->created_at) . ' WIB';
                        },
                    ],
                ],
            ]) ?>
        </div>
    </div>

</div>

<style>
    /* Sinkronisasi padding & hover baris agar seragam dengan modul induk santri */
    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.02) !important;
    }
    .table th {
        width: 30%;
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