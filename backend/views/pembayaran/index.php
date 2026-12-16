<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel common\models\PembayaranSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Riwayat Transaksi Pembayaran';
$this->params['breadcrumbs'][] = $this->title;

// Isolasi unit & role 100% ditangani oleh PembayaranSearch::search() (MED-06)

// =========================================================
// 1. LOGIKA FILTER RENTANG TANGGAL
// =========================================================
$startDate = Yii::$app->request->get('start_date');
$endDate = Yii::$app->request->get('end_date');

if (!empty($startDate) && !empty($endDate)) {
    // Saring query berdasarkan rentang tanggal bayar
    $dataProvider->query->andFilterWhere(['between', 'pembayaran.waktu_bayar', $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
}

// =========================================================
// 2. MESIN STATISTIK KARTU (REAL-TIME BERDASARKAN FILTER)
// =========================================================
// Kita clone query-nya biar hitungan kartu sesuai dengan filter tabel
$queryClone = clone $dataProvider->query;

$tTransaksi = $queryClone->count();
$tSuccess   = (clone $queryClone)->andWhere(['pembayaran.status_transaksi' => 'Success'])->count();
$tPending   = (clone $queryClone)->andWhere(['pembayaran.status_transaksi' => 'Pending'])->count();
$nominalSuccess = (clone $queryClone)->andWhere(['pembayaran.status_transaksi' => 'Success'])->sum('pembayaran.nominal_bayar');
$nominalSuccess = $nominalSuccess ? (float)$nominalSuccess : 0;
?>



<div class="pembayaran-index">

    <div class="row mb-3 align-items-center">
       
        <div class="col-md-4 text-md-right mt-2 mt-md-0">
            <?= Html::a('<i class="fas fa-plus-circle mr-1"></i> Catat Manual', ['create'], ['class' => 'btn btn-success font-weight-bold shadow-sm rounded-pill px-3']) ?>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 3. KARTU STATISTIK KEUANGAN -->
    <!-- ========================================================= -->
    <div class="row">
        <!-- Kartu Total Transaksi -->
        <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-info elevation-1" style="border-radius: 12px;"><i class="fas fa-receipt"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Total Transaksi</span>
                    <span class="info-box-number text-dark" style="font-size: 1.6rem; line-height: 1.1; margin-top: 5px;"><?= number_format($tTransaksi, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Resi</small></span>
                </div>
            </div>
        </div>
        <!-- Kartu Transaksi Berhasil -->
        <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-success elevation-1" style="border-radius: 12px;"><i class="fas fa-check-circle"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Transaksi Sukses</span>
                    <span class="info-box-number text-dark" style="font-size: 1.6rem; line-height: 1.1; margin-top: 5px;"><?= number_format($tSuccess, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Resi</small></span>
                </div>
            </div>
        </div>
        <!-- Kartu Transaksi Pending -->
        <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-warning elevation-1 text-white" style="border-radius: 12px;"><i class="fas fa-hourglass-half"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Menunggu Pembayaran</span>
                    <span class="info-box-number text-dark" style="font-size: 1.6rem; line-height: 1.1; margin-top: 5px;"><?= number_format($tPending, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Resi</small></span>
                </div>
            </div>
        </div>
        <!-- Kartu Total Uang Masuk -->
        <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-primary elevation-1" style="border-radius: 12px;"><i class="fas fa-wallet"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Uang Masuk (Sukses)</span>
                    <span class="info-box-number text-dark" style="font-size: 1.3rem; line-height: 1.1; margin-top: 5px;">Rp <?= number_format($nominalSuccess, 0, ',', '.') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 4. KOTAK PENCARIAN & FILTER TANGGAL -->
    <!-- ========================================================= -->
    <div class="card card-outline card-success shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-body py-3 px-4">
            <form method="GET" action="<?= Url::to(['index']) ?>">
                <!-- Pertahankan parameter pencarian lain (seperti status dll) -->
                <?php
                $queryParams = Yii::$app->request->queryParams;
                unset($queryParams['start_date'], $queryParams['end_date']);
                foreach ($queryParams as $key => $value) {
                    if (is_array($value)) {
                        foreach ($value as $k => $v) { echo Html::hiddenInput($key . '[' . $k . ']', $v); }
                    } else {
                        echo Html::hiddenInput($key, $value);
                    }
                }
                ?>
                <div class="row align-items-center">
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="mb-0 font-weight-bold text-muted" style="font-size: 13px;"><i class="far fa-calendar-alt mr-1"></i> Mulai Tanggal</label>
                        <input type="date" name="start_date" value="<?= Html::encode($startDate) ?>" class="form-control form-control-sm" style="border-radius: 6px;" required>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="mb-0 font-weight-bold text-muted" style="font-size: 13px;"><i class="far fa-calendar-check mr-1"></i> Sampai Tanggal</label>
                        <input type="date" name="end_date" value="<?= Html::encode($endDate) ?>" class="form-control form-control-sm" style="border-radius: 6px;" required>
                    </div>
                    <div class="col-md-4 mt-3">
                        <button type="submit" class="btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3 mr-2">
                            <i class="fas fa-filter mr-1"></i> Terapkan Filter
                        </button>
                        <a href="<?= Url::to(array_merge(['index'], $queryParams)) ?>" class="btn btn-light border btn-sm font-weight-bold shadow-sm rounded-pill px-3 text-muted">
                            <i class="fas fa-sync-alt mr-1"></i> Semua Tanggal
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 5. TABEL UTAMA DENGAN UI GLOW UP -->
    <!-- ========================================================= -->
    <div class="card card-outline card-success shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white border-bottom-0 py-3 d-flex justify-content-between align-items-center">
            <h3 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-list text-success mr-2"></i> Daftar Log Transaksi</h3>
        </div>
        <div class="card-body p-0 table-responsive">
            
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                // Layout dimodifikasi agar Pager (Pagination) berada di tengah kotak footer putih (Seperti halaman Guru)
                'layout' => "{items}\n<div class='card-footer bg-white d-flex justify-content-center align-items-center py-4 border-top-0'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover align-middle bg-white m-0'],
                // Konfigurasi Pager (Tombol Next/Prev) yang super elegan
                'pager' => [
                    'options' => ['class' => 'pagination pagination-md m-0'],
                    'linkContainerOptions' => ['class' => 'page-item mx-1'],
                    'linkOptions' => ['class' => 'page-link rounded shadow-sm font-weight-bold text-success', 'style' => 'border: 1px solid #dee2e6;'],
                    'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link rounded text-muted bg-light', 'style' => 'border: 1px solid #dee2e6;'],
                    'prevPageLabel' => '<i class="fas fa-chevron-left mr-1"></i> Sebelumnya',
                    'nextPageLabel' => 'Selanjutnya <i class="fas fa-chevron-right ml-1"></i>',
                ],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 5%;']],

                    // 1. KOLOM WAKTU BAYAR & ORDER ID
                    [
                        'attribute' => 'waktu_bayar',
                        'format' => 'raw',
                        'label' => 'Waktu & Resi',
                        'value' => function($model) {
                            $waktu = $model->waktu_bayar ? date('d M Y, H:i', strtotime($model->waktu_bayar)) : '-';
                            $orderId = Html::encode($model->order_id ?? '-');
                            return "<div class='font-weight-bold text-dark mb-1'><i class='far fa-clock text-muted mr-1'></i> " . Html::encode($waktu) . " WIB</div>" .
                                   "<small class='badge badge-light border text-monospace text-muted'><i class='fas fa-hashtag'></i> {$orderId}</small>";
                        },
                        'contentOptions' => ['class' => 'align-middle'],
                    ],

                    // 2. KOLOM INFO SANTRI & TAGIHAN
                    [
                        'attribute' => 'tagihan_id',
                        'label' => 'Detail Tagihan & Santri',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->tagihan && $model->tagihan->santri) {
                                $namaSantri = Html::encode($model->tagihan->santri->nama_lengkap);
                                $jenisTagihan = Html::encode($model->tagihan->jenis_tagihan);
                                return "<div class='font-weight-bold text-primary' style='font-size: 1.05rem;'>{$namaSantri}</div>" .
                                       "<small class='text-secondary font-weight-bold'><i class='fas fa-file-invoice mr-1'></i> {$jenisTagihan}</small>";
                            }
                            return "<span class='text-danger font-italic'>Data Tagihan Terhapus</span>";
                        },
                        'contentOptions' => ['class' => 'align-middle'],
                    ],

                    // 3. KOLOM METODE PEMBAYARAN
                    [
                        'attribute' => 'metode_pembayaran',
                        'format' => 'raw',
                        'value' => function($model) {
                            $metode = Html::encode($model->metode_pembayaran ?: 'Belum Dipilih');
                            return "<span class='badge badge-info px-2 py-1'><i class='fas fa-credit-card mr-1'></i> {$metode}</span>";
                        },
                        'contentOptions' => ['class' => 'align-middle text-center'],
                    ],

                    // 4. KOLOM NOMINAL (Uang Masuk)
                    [
                        'attribute' => 'nominal_bayar',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='text-success font-weight-bold' style='font-size: 1.1rem;'>Rp " . number_format($model->nominal_bayar, 0, ',', '.') . "</span>";
                        },
                        'contentOptions' => ['class' => 'align-middle text-right pr-4'],
                    ],

                    // 5. KOLOM STATUS TRANSAKSI
                    [
                        'attribute' => 'status_transaksi',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->status_transaksi == 'Success') {
                                return "<span class='badge badge-success px-3 py-2 shadow-sm rounded-pill'><i class='fas fa-check-circle mr-1'></i> SUCCESS</span>";
                            } elseif ($model->status_transaksi == 'Pending') {
                                return "<span class='badge badge-warning px-3 py-2 shadow-sm rounded-pill text-dark'><i class='fas fa-hourglass-half mr-1'></i> PENDING</span>";
                            } else {
                                $status = Html::encode(strtoupper((string)$model->status_transaksi));
                                return "<span class='badge badge-danger px-3 py-2 shadow-sm rounded-pill'><i class='fas fa-times-circle mr-1'></i> {$status}</span>";
                            }
                        },
                        'filter' => ['Success' => 'Success', 'Pending' => 'Pending', 'Failed' => 'Failed', 'Canceled' => 'Canceled'],
                        'contentOptions' => ['class' => 'align-middle text-center', 'style' => 'width: 12%;'],
                    ],

                    // 6. KOLOM AKSI
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'headerOptions' => ['class' => 'text-center'],
                        'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 10%;'],
                        'template' => '<div class="btn-group">{view} {delete}</div>',
                        'buttons' => [
                            'view' => function ($url, $model) {
                                return Html::a('<i class="fas fa-eye"></i>', $url, [
                                    'class' => 'btn btn-sm btn-light border shadow-sm mx-1',
                                    'style' => 'border-radius: 6px;',
                                    'title' => 'Lihat Detail',
                                ]);
                            },
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash"></i>', $url, [
                                    'class' => 'btn btn-sm btn-light border shadow-sm mx-1 text-danger',
                                    'style' => 'border-radius: 6px;',
                                    'title' => 'Hapus Log',
                                    'data-confirm' => 'Yakin ingin menghapus riwayat transaksi ini?',
                                    'data-method' => 'post',
                                ]);
                            },
                        ],
                    ],
                ],
            ]); ?>

        </div>
    </div>
</div>