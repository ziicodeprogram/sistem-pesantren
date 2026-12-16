<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\Pembayaran */

$this->title = 'Nota #' . $model->order_id;
$this->params['breadcrumbs'][] = ['label' => 'Riwayat Pembayaran', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="pembayaran-view pb-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <div class="card card-outline card-success shadow-lg" style="border-radius: 12px;">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold text-dark m-0">
                        <i class="fas fa-receipt text-success mr-2"></i> Rincian Nota Transaksi
                    </h3>
                    <small class="text-muted font-weight-bold text-monospace">ID Transaksi: #<?= $model->id ?></small>
                </div>

                <div class="card-body p-4">
                    
                    <div class="row mb-4 p-3 bg-light rounded shadow-sm mx-0 align-items-center" style="border-left: 5px solid #28a745;">
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block font-weight-bold text-uppercase">Total Dana Masuk</span>
                            <h2 class="text-success font-weight-bold mb-0" style="letter-spacing: -0.5px;">
                                Rp <?= number_format($model->nominal_bayar, 0, ',', '.') ?>
                            </h2>
                        </div>
                        <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
                            <span class="text-secondary small d-block font-weight-bold text-uppercase mb-1">Status Transaksi</span>
                            <?php 
                            if ($model->status_transaksi == 'Success') {
                                echo "<span class='badge badge-success px-4 py-2 text-sm shadow-sm rounded-pill'><i class='fas fa-check-circle mr-1'></i> BERHASIL / LUNAS</span>";
                            } elseif ($model->status_transaksi == 'Pending') {
                                echo "<span class='badge badge-warning px-4 py-2 text-sm text-dark shadow-sm rounded-pill'><i class='fas fa-hourglass-half mr-1'></i> MENUNGGU TRANSER</span>";
                            } else {
                                $status = strtoupper($model->status_transaksi);
                                echo "<span class='badge badge-danger px-4 py-2 text-sm shadow-sm rounded-pill'><i class='fas fa-times-circle mr-1'></i> {$status}</span>";
                            }
                            ?>
                        </div>
                    </div>

                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-striped table-bordered detail-view bg-white rounded overflow-hidden'],
                        'attributes' => [
                            // 1. Nomor Resi (Order ID)
                            [
                                'attribute' => 'order_id',
                                'format' => 'raw',
                                'label' => 'Nomor Resi / Order ID',
                                'value' => function($model) {
                                    return "<code class='text-dark font-weight-bold px-2 py-1 bg-light border rounded' style='font-size:1rem;'>" . Html::encode($model->order_id) . "</code>";
                                }
                            ],
                            // 2. Nama Santri (Mengambil Relasi)
                            [
                                'label' => 'Nama Lengkap Santri',
                                'format' => 'raw',
                                'value' => function($model) {
                                    if ($model->tagihan && $model->tagihan->santri) {
                                        return "<span class='font-weight-bold text-dark' style='font-size:1.05rem;'><i class='fas fa-user text-muted mr-2'></i>" . Html::encode($model->tagihan->santri->nama_lengkap) . "</span> " . 
                                               "<small class='badge badge-secondary ml-2'>NIS: " . Html::encode($model->tagihan->santri->nis) . "</small>";
                                    }
                                    return "<span class='text-danger font-italic'>Data Santri Tidak Ditemukan</span>";
                                }
                            ],
                            // 3. Jenis Tagihan
                            [
                                'attribute' => 'tagihan_id',
                                'label' => 'Peruntukan Pembayaran',
                                'format' => 'raw',
                                'value' => function($model) {
                                    if ($model->tagihan) {
                                        return "<span class='font-weight-bold text-secondary'><i class='fas fa-file-invoice-dollar mr-2'></i>" . Html::encode($model->tagihan->jenis_tagihan) . "</span>";
                                    }
                                    return "<span class='text-danger font-italic'>Data Peruntukan Hilang</span>";
                                }
                            ],
                            // 4. Metode Pembayaran
                            [
                                'attribute' => 'metode_pembayaran',
                                'format' => 'raw',
                                'value' => function($model) {
                                    $metode = $model->metode_pembayaran ?: 'Belum Menentukan';
                                    return "<span class='badge badge-info px-3 py-1.5 font-weight-bold'><i class='fas fa-credit-card mr-1'></i> " . Html::encode($metode) . "</span>";
                                }
                            ],
                            // 5. Waktu Bayar
                            [
                                'attribute' => 'waktu_bayar',
                                'label' => 'Waktu Transaksi Selesai',
                                'format' => 'raw',
                                'value' => function($model) {
                                    if (empty($model->waktu_bayar)) return "<span class='text-muted font-italic'>Belum Terbayar</span>";
                                    return "<span class='font-weight-bold'><i class='far fa-calendar-alt text-muted mr-2'></i>" . date('d M Y — H:i:s', strtotime($model->waktu_bayar)) . " WIB</span>";
                                }
                            ],
                        ],
                    ]) ?>

                </div>

                <div class="card-footer bg-light border-0 d-flex justify-content-between p-3" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali ke Riwayat', ['index'], ['class' => 'btn btn-default rounded-pill px-4 font-weight-bold']) ?>
                    
                    <div class="btn-group-actions">
                        <?php if ($model->status_transaksi == 'Success' && $model->tagihan): ?>
                            <?= Html::a('<i class="fas fa-print mr-1"></i> Cetak Bukti Nota', ['tagihan/cetak-struk', 'id' => $model->tagihan_id], [
                                'class' => 'btn btn-outline-success rounded-pill font-weight-bold mr-1 px-3 shadow-sm',
                                'target' => '_blank',
                                'data-pjax' => '0'
                            ]) ?>
                        <?php endif; ?>

                        <?= Html::a('<i class="fas fa-trash-alt mr-1"></i> Hapus Log', ['delete', 'id' => $model->id], [
                            'class' => 'btn btn-danger rounded-pill px-4 font-weight-bold shadow-sm',
                            'data' => [
                                'confirm' => 'Apakah Anda yakin ingin menghapus log riwayat transaksi ini dari database?',
                                'method' => 'post',
                            ],
                        ]) ?>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<style>
    /* Styling agar baris label DetailView terlihat lebih kontras dan kokoh */
    .detail-view th { width: 30% !important; background-color: #fcfcfc; color: #495057; font-weight: 700; vertical-align: middle !important; }
    .detail-view td { vertical-align: middle !important; }
</style>