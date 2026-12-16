<?php

use yii\helpers\Html;

$this->title = 'Detail Transaksi #' . str_pad($model->id, 6, '0', STR_PAD_LEFT);
$this->params['breadcrumbs'][] = ['label' => 'Riwayat Uang Saku', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// ========================================================
// 🌟 PERSIAPAN DATA (Otomatis menyesuaikan warna desain)
// ========================================================
$isMasuk = $model->jenis_transaksi == 'Masuk';
$colorClass = $isMasuk ? 'success' : 'danger';
$iconClass = $isMasuk ? 'fa-arrow-down' : 'fa-arrow-up';
$titleText = $isMasuk ? 'UANG MASUK (TOP UP)' : 'UANG KELUAR (JAJAN)';
$operator = $isMasuk ? '+' : '-';

// Ambil data santri manual (Anti-Error Unknown Property)
$santri = \common\models\Santri::findOne($model->santri_id);
$namaSantri = $santri ? Html::encode($santri->nama_lengkap) : '<span class="text-danger">Data Terhapus</span>';
$nisSantri = $santri ? Html::encode($santri->nis) : '-';
$fotoSantri = ($santri && !empty($santri->foto)) ? Yii::getAlias('@web/uploads/santri/') . $santri->foto : 'https://ui-avatars.com/api/?name=' . urlencode($santri ? $santri->nama_lengkap : 'S') . '&background=f8f9fa&color=6c757d&size=100';
?>

<div class="riwayat-uang-saku-view pt-3">

    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <!-- 🌟 KARTU STRUK DIGITAL 🌟 -->
            <div class="card border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;" id="struk-transaksi">
                
                <!-- HEADER STRUK (Dinamic Color) -->
                <div class="bg-<?= $colorClass ?> text-white text-center p-4">
                    <div class="mb-3">
                        <div class="d-inline-block bg-white rounded-circle p-3 shadow-sm">
                            <i class="fas <?= $iconClass ?> fa-2x text-<?= $colorClass ?>"></i>
                        </div>
                    </div>
                    <h5 class="font-weight-bold mb-1" style="letter-spacing: 1px;"><?= $titleText ?></h5>
                    <p class="mb-0" style="opacity: 0.85;"><i class="far fa-calendar-check mr-1"></i> <?= date('d F Y • H:i', strtotime($model->created_at)) ?> WIB</p>
                </div>

                <!-- NOMINAL TRANSAKSI -->
                <div class="text-center py-4 bg-light border-bottom">
                    <span class="text-secondary font-weight-bold text-uppercase small">Total Nominal</span>
                    <h1 class="font-weight-bold text-<?= $colorClass ?> mb-0 mt-1">
                        <?= $operator ?> Rp <?= number_format($model->nominal, 0, ',', '.') ?>
                    </h1>
                    <span class="badge badge-<?= $colorClass ?> mt-2 px-3 py-2 rounded-pill shadow-sm"><i class="fas fa-check-circle mr-1"></i> BERHASIL</span>
                </div>

                <!-- DETAIL INFORMASI -->
                <div class="card-body p-4 p-md-5">
                    
                    <h6 class="text-muted font-weight-bold text-uppercase mb-3" style="font-size: 0.8rem; letter-spacing: 1px;">Informasi Santri</h6>
                    <div class="d-flex align-items-center mb-4 p-3 rounded-lg" style="background-color: #f8f9fc; border: 1px solid #e3e6f0;">
                        <img src="<?= $fotoSantri ?>" class="rounded-circle shadow-sm mr-3" style="width: 50px; height: 50px; object-fit: cover; border: 2px solid white;">
                        <div>
                            <h6 class="font-weight-bold text-dark mb-0"><?= $namaSantri ?></h6>
                            <span class="text-secondary small font-weight-bold">NIS: <?= $nisSantri ?></span>
                        </div>
                    </div>

                    <h6 class="text-muted font-weight-bold text-uppercase mb-3" style="font-size: 0.8rem; letter-spacing: 1px;">Rincian Transaksi</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-secondary pl-0 pb-2">No. Referensi</td>
                            <td class="text-right text-dark font-weight-bold pb-2">#TRX-<?= str_pad($model->id, 6, '0', STR_PAD_LEFT) ?></td>
                        </tr>
                        <tr>
                            <td class="text-secondary pl-0 pb-2">Jenis Transaksi</td>
                            <td class="text-right text-dark font-weight-bold pb-2"><?= Html::encode($model->jenis_transaksi) ?></td>
                        </tr>
                        <tr style="border-top: 1px dashed #eaecf4;">
                            <td class="text-secondary pl-0 pt-3">Keterangan / Catatan</td>
                            <td class="text-right text-dark font-weight-bold pt-3"><?= Html::encode($model->keterangan) ?></td>
                        </tr>
                    </table>
                </div>

                <!-- TOMBOL AKSI (Disembunyikan saat di-print) -->
                <div class="card-footer bg-white border-top-0 pb-4 px-4 text-center d-print-none">
                    <div class="row">
                        <div class="col-6 pr-2">
                            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> KEMBALI', ['index'], ['class' => 'btn btn-light btn-block font-weight-bold text-secondary shadow-sm rounded-pill py-2']) ?>
                        </div>
                        <div class="col-6 pl-2">
                            <button onclick="window.print()" class="btn btn-primary btn-block font-weight-bold shadow-sm rounded-pill py-2">
                                <i class="fas fa-print mr-1"></i> CETAK STRUK
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>

<!-- ======================================================= -->
<!-- CSS UNTUK MERAPIKAN TAMPILAN SAAT DI-PRINT (CETAK)      -->
<!-- ======================================================= -->
<style>
    @media print {
        body { background-color: #fff !important; }
        /* Sembunyikan sidebar, navbar, footer bawaan template saat diprint */
        .main-header, .main-sidebar, .main-footer, .content-header { display: none !important; }
        .content-wrapper { margin-left: 0 !important; background-color: #fff !important; padding: 0 !important; }
        
        /* Pusatkan struk di kertas printer */
        #struk-transaksi {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
            border-radius: 0 !important;
            width: 100% !important;
            max-width: 400px !important;
            margin: 0 auto !important;
        }
        .d-print-none { display: none !important; }
    }
</style>