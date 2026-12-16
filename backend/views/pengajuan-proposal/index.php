<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

$this->title = 'Daftar Pengajuan Proposal & Dana';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="pengajuan-proposal-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="font-weight-bold text-dark mb-0"><i class="fas fa-file-invoice-dollar text-primary mr-2"></i> <?= Html::encode($this->title) ?></h3>
            <p class="text-muted mb-0">Manajemen e-Procurement dan Pengajuan Dana Madrasah.</p>
        </div>
        <div>
            <a href="<?= Url::to(['create']) ?>" class="btn btn-primary font-weight-bold shadow-sm rounded-pill px-4">
                <i class="fas fa-paper-plane mr-1"></i> Buat Pengajuan Baru
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0" style="border-radius: 12px; border-top: 4px solid #007bff !important; overflow: hidden;">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => "{items}\n<div class='p-3'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover table-striped align-middle m-0'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 5%;']],
                    
                    [
                        'attribute' => 'tanggal_pengajuan',
                        'label' => 'Tgl Diajukan',
                        'format' => ['date', 'php:d M Y'],
                        'contentOptions' => ['class' => 'font-weight-bold text-secondary align-middle', 'style' => 'width: 12%;'],
                    ],
                    [
                        'attribute' => 'no_pengajuan',
                        'label' => 'No. Dokumen',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='font-weight-bold text-dark'><i class='fas fa-file-alt text-muted mr-1'></i> " . Html::encode($model->no_pengajuan) . "</span>";
                        },
                        'contentOptions' => ['class' => 'align-middle', 'style' => 'width: 15%;'],
                    ],
                    [
                        'attribute' => 'nama_pemohon',
                        'label' => 'Pemohon & Lembaga',
                        'format' => 'raw',
                        'value' => function($model) {
                            $unitBadge = $model->unit ? "<span class='badge badge-light border text-dark mr-1'><i class='fas fa-school text-primary mr-1'></i>" . Html::encode($model->unit->nama_unit) . "</span>" : "";
                            return "<div class='font-weight-bold text-primary'>" . Html::encode($model->nama_pemohon) . "</div>
                                    <div class='mt-1'>{$unitBadge}<small class='text-muted'>" . Html::encode($model->jabatan_pemohon) . "</small></div>";
                        },
                        'contentOptions' => ['class' => 'align-middle'],
                    ],
                    [
                        'attribute' => 'judul_proposal',
                        'label' => 'Judul / Tujuan',
                        'contentOptions' => ['class' => 'align-middle font-weight-bold text-dark'],
                    ],
                    [
                        'attribute' => 'total_dana',
                        'label' => 'Nominal',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='text-success font-weight-bold'>Rp " . number_format($model->total_dana, 0, ',', '.') . "</span>";
                        },
                        'contentOptions' => ['class' => 'align-middle text-right pr-4', 'style' => 'width: 15%;'],
                    ],
                    [
                        'attribute' => 'status_pengajuan',
                        'label' => 'Status',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->status_pengajuan == 'Disetujui') return '<span class="badge badge-success px-2 py-1"><i class="fas fa-check"></i> Disetujui</span>';
                            if ($model->status_pengajuan == 'Ditolak') return '<span class="badge badge-danger px-2 py-1"><i class="fas fa-times"></i> Ditolak</span>';
                            if ($model->status_pengajuan == 'Revisi') return '<span class="badge badge-warning text-dark px-2 py-1"><i class="fas fa-edit"></i> Revisi</span>';
                            return '<span class="badge badge-info px-2 py-1"><i class="fas fa-clock"></i> Menunggu</span>';
                        },
                        'contentOptions' => ['class' => 'align-middle text-center', 'style' => 'width: 10%;'],
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'template' => '{view}',
                        'buttons' => [
                            'view' => function ($url, $model) {
                                return Html::a('Lihat Detail <i class="fas fa-arrow-right ml-1"></i>', ['view', 'id' => $model->id], [
                                    'class' => 'btn btn-sm btn-outline-primary shadow-sm rounded-pill font-weight-bold',
                                ]);
                            },
                        ],
                        'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 10%;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>