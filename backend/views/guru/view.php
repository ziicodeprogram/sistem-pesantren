<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use common\models\UnitPendidikan;

/* @var $this yii\web\View */
/* @var $model common\models\Guru */

$this->title = $model->nama_lengkap;
$this->params['breadcrumbs'][] = ['label' => 'Data Guru', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>

<div class="guru-view">
    
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-id-card text-primary mr-2"></i> Rincian Profil Pendidik
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', ['index'], ['class' => 'btn btn-light border btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-edit"></i> Ubah Data', ['update', 'id' => $model->id], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm px-3']) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 text-center">
            <div class="card card-outline card-primary shadow-sm py-4">
                <div class="card-body">
                    <?php if ($model->foto): ?>
                        <?= Html::img('@web/uploads/guru/' . $model->foto, ['class' => 'img-thumbnail shadow-sm mb-3', 'style' => 'width: 200px; height: 260px; object-fit: cover; border-radius: 6px;']) ?>
                    <?php else: ?>
                        <?= '<img src="https://ui-avatars.com/api/?name='.urlencode($model->nama_lengkap).'&background=random&size=200" class="img-thumbnail shadow-sm mb-3" style="border-radius: 6px;">' ?>
                    <?php endif; ?>
                    
                    <h5 class="font-weight-bold text-dark m-0"><?= Html::encode($model->nama_lengkap) ?></h5>
                    <p class="text-muted small mb-0 mt-1">NIP: <?= Html::encode($model->nip ? $model->nip : '-') ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-body p-0">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-striped table-hover detail-view m-0'],
                        'attributes' => [
                            'nip',
                            'nama_lengkap',
                            [
                                'attribute' => 'jenis_kelamin',
                                'value' => $model->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan',
                            ],
                            'pendidikan_terakhir',
                            'no_telepon',
                            [
                                'attribute' => 'alamat',
                                'format' => 'ntext', // Agar spasi / baris baru (enter) pada alamat terbaca rapi
                            ],
                            [
                                'label' => 'Unit Utama (Homebase)',
                                'value' => $model->unit ? $model->unit->nama_unit : '-',
                            ],
                            // =========================================================
                            // SUNTIKAN DAFTAR IZIN MENGAJAR LINTAS UNIT (BADGE HIJAU)
                            // =========================================================
                            [
                                'label' => 'Izin Tugas Mengajar Di',
                                'format' => 'raw',
                                'value' => function($model) {
                                    $units = is_array($model->unit_multi) ? $model->unit_multi : [];
                                    if (empty($units)) {
                                        return '<span class="text-muted"><i>Belum dikonfigurasi oleh Superadmin</i></span>';
                                    }
                                    
                                    $html = '';
                                    foreach ($units as $unitId) {
                                        $unitObj = UnitPendidikan::findOne($unitId);
                                        if ($unitObj) {
                                            $html .= '<span class="badge badge-success px-3 py-2 mr-2 shadow-sm" style="font-size:12px;"><i class="fas fa-check-circle mr-1"></i> ' . Html::encode($unitObj->nama_unit) . '</span>';
                                        }
                                    }
                                    return $html;
                                }
                            ],
                            // =========================================================
                            [
                                'attribute' => 'status_aktif',
                                'format' => 'raw',
                                'value' => $model->status_aktif == 1 
                                    ? '<span class="badge badge-success px-3 py-2">Aktif Mengajar</span>' 
                                    : '<span class="badge badge-danger px-3 py-2">Non-Aktif / Keluar</span>',
                            ],
                        ],
                    ]) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .detail-view th { 
        width: 30%; 
        font-weight: 600; 
        color: #495057; 
        background-color: #f8f9fa; 
        padding-left: 20px !important; 
        vertical-align: middle; 
    }
    .detail-view td { 
        color: #212529; 
        padding-left: 20px !important; 
        vertical-align: middle; 
    }
</style>