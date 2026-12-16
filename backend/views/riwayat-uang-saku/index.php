<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use common\models\Santri;
$this->title = 'Riwayat Mutasi Saldo';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="riwayat-uang-saku-index">

    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        
        <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <h3 class="card-title font-weight-bold text-dark mb-3 mb-md-0" style="font-size: 1.4rem;">
                    <i class="fas fa-history text-primary mr-2"></i> Data Mutasi Transaksi
                </h3>
                <div class="card-tools">
                    <?= Html::a('<i class="fas fa-hand-holding-usd mr-1"></i> Top-Up Saldo', ['top-up'], ['class' => 'btn btn-success font-weight-bold rounded-pill px-3 shadow-sm mr-1']) ?>
                   
                </div>
            </div>
        </div>

        <div class="card-body px-4 pb-4">
            <?php Pjax::begin(); ?>
            <?php
            $santriIds = array_values(array_unique(array_filter(\yii\helpers\ArrayHelper::getColumn($dataProvider->getModels(), 'santri_id'))));
            $santriMap = !empty($santriIds)
                ? Santri::find()->where(['id' => $santriIds])->indexBy('id')->all()
                : [];
            ?>

            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'filterModel' => $searchModel,
                    // Desain tabel yang lebih bersih dan modern
                    'tableOptions' => ['class' => 'table table-hover table-borderless align-middle custom-table'],
                    'layout' => "{items}\n<div class='d-flex justify-content-between align-items-center mt-4 px-2 text-muted'>{summary}\n{pager}</div>",
                    'headerRowOptions' => ['class' => 'bg-light text-secondary font-weight-bold text-uppercase', 'style' => 'letter-spacing: 0.5px; font-size: 0.85rem;'],
                    
                    'columns' => [
                        ['class' => 'yii\grid\SerialColumn'],

                        // 1. KOLOM TANGGAL (Dibuat dua baris)
                        [
                            'attribute' => 'created_at',
                            'label' => 'Tanggal & Waktu',
                            'format' => 'raw',
                            'value' => function($model) {
                                return '<span class="font-weight-bold text-dark"><i class="far fa-calendar-alt text-primary mr-1"></i> ' . date('d M Y', strtotime($model->created_at)) . '</span><br>' . 
                                       '<small class="text-muted font-weight-bold"><i class="far fa-clock mr-1"></i> ' . date('H:i', strtotime($model->created_at)) . ' WIB</small>';
                            },
                            'contentOptions' => ['style' => 'width: 15%;'],
                        ],

                       // 2. KOLOM IDENTITAS SANTRI (EAGER / PRELOADED ANTI N+1)
                        [
                            'attribute' => 'santri_id',
                            'label' => 'Nama Santri',
                            'format' => 'raw',
                            'value' => function($model) use ($santriMap) {
                                $dataSantri = ($model->isRelationPopulated('santri') ? $model->santri : null) ?: ($santriMap[$model->santri_id] ?? null);
                                
                                $nama = $dataSantri ? Html::encode($dataSantri->nama_lengkap) : '<span class="text-danger">Data Terhapus</span>';
                                $nis = $dataSantri ? Html::encode($dataSantri->nis) : '-';
                                
                                return '<h6 class="font-weight-bold text-dark mb-1">' . $nama . '</h6>' .
                                       '<span class="badge badge-light border text-secondary px-2 py-1"><i class="fas fa-id-card mr-1"></i> ' . $nis . '</span>';
                            }
                        ],

                        // 3. KOLOM STATUS (Badge Masuk/Keluar)
                        [
                            'attribute' => 'jenis_transaksi',
                            'format' => 'raw',
                            'filter' => ['Masuk' => 'Uang Masuk (Top Up)', 'Keluar' => 'Uang Keluar (Jajan)'],
                            'value' => function($model) {
                                if ($model->jenis_transaksi == 'Masuk') {
                                    return '<span class="badge badge-success px-3 py-2 rounded-pill shadow-sm" style="font-size: 0.8rem;"><i class="fas fa-arrow-down mr-1"></i> MASUK</span>';
                                } else {
                                    return '<span class="badge badge-danger px-3 py-2 rounded-pill shadow-sm" style="font-size: 0.8rem;"><i class="fas fa-arrow-up mr-1"></i> KELUAR</span>';
                                }
                            },
                            'contentOptions' => ['class' => 'text-center', 'style' => 'width: 15%;'],
                            'headerOptions' => ['class' => 'text-center'],
                        ],

                        // 4. KOLOM NOMINAL (Warna Dinamis)
                        [
                            'attribute' => 'nominal',
                            'format' => 'raw',
                            'value' => function($model) {
                                $color = $model->jenis_transaksi == 'Masuk' ? 'text-success' : 'text-danger';
                                $operator = $model->jenis_transaksi == 'Masuk' ? '+' : '-';
                                return '<h5 class="font-weight-bold mb-0 ' . $color . '">' . $operator . ' Rp ' . number_format($model->nominal, 0, ',', '.') . '</h5>';
                            },
                            'contentOptions' => ['class' => 'text-right', 'style' => 'width: 18%;'],
                            'headerOptions' => ['class' => 'text-right'],
                        ],

                        // 5. KOLOM KETERANGAN
                        [
                            'attribute' => 'keterangan',
                            'format' => 'raw',
                            'value' => function($model) {
                                return '<span class="text-secondary font-weight-bold">' . Html::encode($model->keterangan) . '</span>';
                            }
                        ],

                        // 6. KOLOM AKSI (Mutasi bersifat immutable - hanya tombol lihat struk)
                        [
                            'class' => 'yii\grid\ActionColumn',
                            'header' => 'Aksi',
                            'template' => '{view}',
                            'contentOptions' => ['class' => 'text-center', 'style' => 'width: 10%;'],
                            'headerOptions' => ['class' => 'text-center'],
                            'buttons' => [
                                'view' => function($url, $model) {
                                    return Html::a('<i class="fas fa-receipt"></i>', $url, [
                                        'class' => 'btn btn-sm btn-info rounded-circle shadow-sm mx-1',
                                        'title' => 'Lihat Struk',
                                        'style' => 'width: 32px; height: 32px; line-height: 20px;'
                                    ]);
                                },
                            ]
                        ],
                    ],
                ]); ?>
            </div>

            <?php Pjax::end(); ?>
        </div>
    </div>

</div>

<style>
    /* Efek interaktif saat baris disorot mouse */
    .custom-table tbody tr {
        transition: all 0.2s ease-in-out;
        border-bottom: 1px solid #f1f3f5;
    }
    .custom-table tbody tr:hover {
        background-color: #f8f9fc !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 6px rgba(0,0,0,0.04);
        z-index: 2;
        position: relative;
    }
    /* Memastikan garis tabel atas rapi */
    .custom-table thead th {
        border-bottom: 2px solid #eaecf4 !important;
        vertical-align: middle;
    }
    .custom-table td {
        vertical-align: middle !important;
    }
    /* Styling Pager (Pagination) biar senada dengan Bootstrap 4 */
    .pagination { margin-bottom: 0; }
    .pagination li a, .pagination li span {
        border-radius: 50% !important;
        margin: 0 3px;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .pagination li.active a {
        background-color: #4e73df;
        color: white;
        box-shadow: 0 4px 6px rgba(78,115,223,0.3);
    }
</style>