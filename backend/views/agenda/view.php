<?php
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = $model->nama_kegiatan;
$this->params['breadcrumbs'][] = ['label' => 'Kalender Agenda', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);

$canEdit = $canEdit ?? false;
$isSuperAdmin = $isSuperAdmin ?? false;
?>
<div class="agenda-view">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <h3 class="m-0 font-weight-bold text-dark mb-2 mb-md-0">
            <i class="fas fa-clipboard-list text-info mr-2"></i> Rincian Agenda Kegiatan
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', ['index'], ['class' => 'btn btn-light border shadow-sm font-weight-bold mr-2 rounded-pill px-3']) ?>
            
            <?php if ($canEdit): ?>
                <?= Html::a('<i class="fas fa-edit"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-warning shadow-sm font-weight-bold mr-2 text-dark rounded-pill px-3']) ?>
                <?= Html::a('<i class="fas fa-trash"></i> Hapus', ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-danger shadow-sm font-weight-bold rounded-pill px-3',
                    'data' => [
                        'confirm' => 'Yakin ingin menghapus agenda kegiatan ini?',
                        'method' => 'post',
                    ],
                ]) ?>
            <?php else: ?>
                <span class="badge badge-light border text-secondary px-3 py-2 rounded-pill font-weight-bold">
                    <i class="fas fa-eye mr-1 text-info"></i> Mode Lihat Saja (Read-Only)
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="card card-outline card-info shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-body p-0">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-hover table-striped m-0 detail-agenda'],
                'attributes' => [
                    [
                        'attribute' => 'nama_kegiatan',
                        'contentOptions' => ['class' => 'font-weight-bold text-dark', 'style' => 'font-size: 1.15rem;']
                    ],
                    [
                        'attribute' => 'unit_id',
                        'label' => 'Target Unit Pendidikan',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->isGlobal()) {
                                return '<span class="badge badge-success px-3 py-2 font-weight-bold" style="border-radius: 20px;"><i class="fas fa-globe mr-1"></i> Semua Unit (Umum Seluruh Pesantren)</span>';
                            }
                            return '<span class="badge badge-primary px-3 py-2 font-weight-bold" style="border-radius: 20px;"><i class="fas fa-school mr-1"></i> ' . Html::encode($model->getNamaUnit()) . '</span>';
                        }
                    ],
                    [
                        'attribute' => 'tanggal_mulai',
                        'format' => ['date', 'php:d F Y'],
                        'contentOptions' => ['class' => 'text-success font-weight-bold']
                    ],
                    [
                        'attribute' => 'tanggal_selesai',
                        'format' => ['date', 'php:d F Y'],
                        'contentOptions' => ['class' => 'text-danger font-weight-bold']
                    ],
                    [
                        'attribute' => 'kategori',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<span class="badge badge-secondary px-3 py-2" style="border-radius: 20px;"><i class="fas fa-tag mr-1"></i> ' . Html::encode($model->kategori) . '</span>';
                        }
                    ],
                    [
                        'attribute' => 'warna',
                        'format' => 'raw',
                        'value' => function($model) {
                            $safeColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)$model->warna) ? $model->warna : '#6c757d';
                            return '<span class="badge px-3 py-2 shadow-sm font-weight-bold" style="background-color: ' . $safeColor . '; color: #fff; border-radius: 20px;"><i class="fas fa-palette mr-1"></i> ' . Html::encode($model->warna) . '</span>';
                        }
                    ],
                    [
                        'attribute' => 'keterangan',
                        'format' => 'ntext',
                        'contentOptions' => ['class' => 'text-muted font-italic']
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>

<style>
    .detail-agenda th { 
        width: 30%; 
        background-color: #f8f9fa; 
        color: #495057; 
        font-weight: 600; 
        padding-left: 20px !important; 
        vertical-align: middle;
    }
    .detail-agenda td { 
        padding-left: 20px !important; 
        vertical-align: middle;
    }
</style>