<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model common\models\Tagihan */

$this->title = 'Invoice: ' . $model->jenis_tagihan;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Tagihan', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Detail Invoice';
\yii\web\YiiAsset::register($this);

$terbayar = (float) $model->getTotalTerbayar();
$sisa = (float) $model->getSisaTagihan();
$persen = $model->getPersentaseTerbayar();
$riwayatCicilan = $model->getRiwayatCicilan();
$namaSantri = $model->santri ? $model->santri->nama_lengkap : 'ID Santri: ' . $model->santri_id;
$nisSantri = $model->santri ? $model->santri->nis : '-';
$kelasSantri = ($model->santri && $model->santri->kelas) ? $model->santri->kelas->nama_kelas : '-';
?>
<div class="tagihan-view">

    <div class="row justify-content-center">
        <!-- KOLOM KIRI: STRUK INVOICE & RIWAYAT CICILAN -->
        <div class="col-md-8">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; overflow: hidden;">
                
                <!-- Header Invoice Berubah Warna Sesuai Status -->
                <?php 
                    $bgClass = 'bg-danger'; 
                    $iconStatus = 'fa-times-circle';
                    $statusLabel = 'BELUM BAYAR';
                    if ($model->status_tagihan == 'Lunas') {
                        $bgClass = 'bg-success';
                        $iconStatus = 'fa-check-circle';
                        $statusLabel = 'LUNAS';
                    } elseif ($model->status_tagihan == 'Cicilan' || $terbayar > 0) {
                        $bgClass = 'bg-warning text-dark';
                        $iconStatus = 'fa-coins';
                        $statusLabel = 'CICILAN (' . $persen . '%)';
                    }
                ?>
                <div class="card-header <?= $bgClass ?> text-center py-4 text-white">
                    <h3 class="mb-0 font-weight-bold"><i class="fas <?= $iconStatus ?> mr-2"></i> <?= $statusLabel ?></h3>
                    <p class="mb-0" style="opacity: 0.85;">Nomor Referensi: #INV-<?= str_pad($model->id, 5, '0', STR_PAD_LEFT) ?></p>
                </div>

                <div class="card-body p-4">
                    <div class="row border-bottom pb-4 mb-4">
                        <div class="col-sm-6">
                            <h6 class="text-muted font-weight-bold text-uppercase mb-2">Ditagihkan Kepada:</h6>
                            <h5 class="font-weight-bold text-dark mb-1">
                                <?= Html::encode($namaSantri) ?> 
                            </h5>
                            <p class="text-muted mb-0 small">
                                NIS: <b><?= Html::encode($nisSantri) ?></b> | Kelas: <b><?= Html::encode($kelasSantri) ?></b>
                            </p>
                        </div>
                        <div class="col-sm-6 text-sm-right mt-3 mt-sm-0">
                            <h6 class="text-muted font-weight-bold text-uppercase mb-2">Tenggat Waktu:</h6>
                            <h5 class="font-weight-bold text-danger mb-0">
                                <i class="far fa-calendar-alt mr-1"></i> <?= date('d F Y', strtotime($model->jatuh_tempo)) ?>
                            </h5>
                        </div>
                    </div>

                    <!-- PROGRESS BAR JIKA CICILAN -->
                    <?php if ($model->status_tagihan === 'Cicilan' || $terbayar > 0): ?>
                        <div class="mb-4 p-3 bg-light" style="border-radius: 10px;">
                            <div class="d-flex justify-content-between font-weight-bold mb-1 small">
                                <span>Progress Pelunasan:</span>
                                <span class="<?= $sisa == 0 ? 'text-success' : 'text-primary' ?>"><?= $persen ?>% Terbayar</span>
                            </div>
                            <div class="progress" style="height: 12px; border-radius: 6px;">
                                <div class="progress-bar <?= $sisa == 0 ? 'bg-success' : 'bg-warning text-dark' ?> progress-bar-striped progress-bar-animated font-weight-bold" 
                                     role="progressbar" 
                                     style="width: <?= $persen ?>%;" 
                                     aria-valuenow="<?= $persen ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-borderless mb-0">
                            <thead class="border-bottom">
                                <tr>
                                    <th class="text-muted text-uppercase">Deskripsi Tagihan</th>
                                    <th class="text-right text-muted text-uppercase">Nominal Asli</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="font-weight-bold text-dark" style="font-size: 1.1rem;">
                                        <?= Html::encode($model->jenis_tagihan) ?>
                                        <?php if (!empty($model->keterangan)): ?>
                                            <div class="text-muted small font-weight-normal mt-1" style="white-space: pre-line;">
                                                <i class="fas fa-sticky-note mr-1 text-info"></i> <?= Html::encode($model->keterangan) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right font-weight-bold text-dark" style="font-size: 1.25rem;">
                                        Rp <?= number_format($model->nominal, 0, ',', '.') ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- RINGKASAN SALDO PEMBAYARAN -->
                    <div class="card border-0 bg-light p-3 mt-3" style="border-radius: 10px;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Total Nilai Tagihan:</span>
                            <span class="font-weight-bold">Rp <?= number_format($model->nominal, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Total Telah Dibayar (Masuk):</span>
                            <span class="font-weight-bold text-success">Rp <?= number_format($terbayar, 0, ',', '.') ?></span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between">
                            <span class="font-weight-bold text-dark">Sisa Tagihan yang Harus Dibayar:</span>
                            <span class="font-weight-bold <?= $sisa == 0 ? 'text-success' : 'text-danger' ?>" style="font-size: 1.15rem;">
                                <?= $sisa == 0 ? 'LUNAS (Rp 0)' : 'Rp ' . number_format($sisa, 0, ',', '.') ?>
                            </span>
                        </div>
                    </div>

                </div>
            </div>

            <!-- RIWAYAT ANGSURAN / LOG PEMBAYARAN KASIR & ONLINE -->
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="card-title font-weight-bold text-dark mb-0">
                        <i class="fas fa-history mr-2 text-primary"></i> Riwayat Pembayaran / Cicilan Masuk
                    </h6>
                    <span class="badge badge-light border px-3 py-1 font-weight-bold"><?= count($riwayatCicilan) ?> Transaksi</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($riwayatCicilan)): ?>
                        <div class="p-4 text-center text-muted">
                            <i class="fas fa-receipt fa-2x mb-2 text-secondary" style="opacity: 0.4;"></i>
                            <p class="mb-0 font-weight-bold small">Belum ada catatan pembayaran yang berhasil untuk tagihan ini.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle mb-0 text-sm">
                                <thead class="bg-light text-secondary">
                                    <tr>
                                        <th class="pl-4">Waktu</th>
                                        <th>No. Resi</th>
                                        <th>Metode</th>
                                        <th class="text-right">Nominal</th>
                                        <th class="text-center pr-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($riwayatCicilan as $pemb): ?>
                                        <tr>
                                            <td class="pl-4 font-weight-bold text-dark">
                                                <?= date('d M Y, H:i', strtotime($pemb->waktu_bayar ?? $pemb->created_at)) ?>
                                            </td>
                                            <td>
                                                <code class="text-primary font-weight-bold"><?= Html::encode($pemb->order_id) ?></code>
                                            </td>
                                            <td>
                                                <span class="badge badge-info px-2 py-1"><i class="fas fa-credit-card mr-1"></i> <?= Html::encode($pemb->metode_pembayaran ?: 'Kasir / Tunai') ?></span>
                                            </td>
                                            <td class="text-right font-weight-bold text-success" style="font-size: 1rem;">
                                                Rp <?= number_format($pemb->nominal_bayar, 0, ',', '.') ?>
                                            </td>
                                            <td class="text-center pr-4">
                                                <a href="<?= Url::to(['cetak-struk', 'id' => $model->id, 'pembayaran_id' => $pemb->id]) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-xs btn-outline-success rounded-pill px-3 py-1 font-weight-bold">
                                                    <i class="fas fa-print mr-1"></i> Cetak Struk
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- KOLOM KANAN: PANEL AKSI -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title font-weight-bold text-dark mb-0">
                        <i class="fas fa-cogs mr-2 text-info"></i> Panel Kasir & Aksi
                    </h5>
                </div>
                <div class="card-body">
                    
                    <?php if ($model->status_tagihan !== 'Lunas' && $sisa > 0): ?>
                        <div class="alert <?= $model->status_tagihan === 'Cicilan' ? 'alert-warning' : 'alert-danger' ?> text-center shadow-sm" style="border-radius: 10px;">
                            <i class="fas <?= $model->status_tagihan === 'Cicilan' ? 'fa-coins' : 'fa-exclamation-triangle' ?> fa-2x mb-2 d-block"></i>
                            <strong><?= $model->status_tagihan === 'Cicilan' ? 'Status: Sedang Dicicil!' : 'Menunggu Pembayaran!' ?></strong><br>
                            Sisa yang harus dibayar:<br>
                            <span class="h5 font-weight-bold mb-0">Rp <?= number_format($sisa, 0, ',', '.') ?></span>
                        </div>

                        <!-- 🌟 TOMBOL CATAT CICILAN / KASIR UNTUK BENDAHARA 🌟 -->
                        <button type="button" 
                                class="btn btn-success btn-block btn-lg font-weight-bold shadow-sm mb-3 rounded-pill" 
                                data-bs-toggle="modal" 
                                data-bs-target="#modalBayarKasirView">
                            <i class="fas fa-hand-holding-usd mr-2"></i> CATAT PEMBAYARAN / CICILAN
                        </button>

                        <!-- Tombol Bayar Midtrans & Cek Status -->
                        <?= Html::a('<i class="fas fa-wallet mr-2"></i> Bayar Online Midtrans', ['bayar', 'id' => $model->id], [
                            'class' => 'btn btn-outline-primary btn-block font-weight-bold shadow-sm mb-2 rounded-pill',
                            'data-method' => 'post',
                        ]) ?>
                        
                        <?= Html::a('<i class="fas fa-sync-alt mr-2"></i> Tarik Data (Cek Status)', ['cek-status', 'id' => $model->id], [
                            'class' => 'btn btn-outline-info btn-block font-weight-bold shadow-sm rounded-pill mb-3',
                            'data-method' => 'post',
                        ]) ?>

                    <?php else: ?>
                        <!-- Jika Lunas, Tampilkan Tombol Cetak -->
                        <div class="text-center mb-4">
                            <div class="p-3 bg-success text-white rounded-circle d-inline-block shadow" style="width: 80px; height: 80px;">
                                <i class="fas fa-check fa-3x mt-2"></i>
                            </div>
                            <h4 class="font-weight-bold text-success mt-3 mb-0">LUNAS</h4>
                            <p class="text-muted small">Semua tanggungan telah diselesaikan.</p>
                        </div>
                    <?php endif; ?>

                    <?php if ($terbayar > 0 || $model->status_tagihan === 'Lunas'): ?>
                        <a href="<?= Url::to(['cetak-struk', 'id' => $model->id]) ?>" target="_blank" class="btn btn-outline-success btn-block font-weight-bold rounded-pill mb-4">
                            <i class="fas fa-print mr-2"></i> Cetak Struk Struk Rekap
                        </a>
                    <?php endif; ?>

                    <hr>

                    <!-- Tombol Edit & Hapus Standar Admin -->
                    <p class="text-muted font-weight-bold text-uppercase small mb-2">Manajemen Data</p>
                    <div class="row">
                        <div class="col-6 pr-1">
                            <?= Html::a('<i class="fas fa-edit mr-1"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-warning btn-block font-weight-bold rounded-pill']) ?>
                        </div>
                        <div class="col-6 pl-1">
                            <?= Html::a('<i class="fas fa-trash mr-1"></i> Hapus', ['delete', 'id' => $model->id], [
                                'class' => 'btn btn-outline-danger btn-block font-weight-bold rounded-pill',
                                'data' => [
                                    'confirm' => 'Yakin ingin menghapus tagihan ini secara permanen?',
                                    'method' => 'post',
                                ],
                            ]) ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>

<!-- ========================================================================= -->
<!-- 🌟 MODAL BENDAHARA: PENCATATAN PEMBAYARAN KASIR & CICILAN (DI VIEW) 🌟 -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalBayarKasirView" tabindex="-1" aria-labelledby="modalBayarKasirViewLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title font-weight-bold" id="modalBayarKasirViewLabel">
                    <i class="fas fa-cash-register mr-2"></i> Catat Pembayaran Kasir / Cicilan
                </h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= Html::beginForm(['tagihan/bayar-kasir'], 'post', ['id' => 'form-bayar-kasir-view']) ?>
            <input type="hidden" name="tagihan_id" value="<?= $model->id ?>">
            
            <div class="modal-body p-4">
                
                <!-- KOTAK INFO TAGIHAN & SANTRI -->
                <div class="card bg-light border-0 p-3 mb-3" style="border-radius: 12px;">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted font-weight-bold small">Nama Santri:</span>
                        <span class="font-weight-bold text-dark"><?= Html::encode($namaSantri) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted font-weight-bold small">Jenis Tagihan:</span>
                        <span class="font-weight-bold text-primary"><?= Html::encode($model->jenis_tagihan) ?></span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Total Tagihan:</span>
                        <span class="font-weight-bold text-dark">Rp <?= number_format($model->nominal, 0, ',', '.') ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Sudah Terbayar:</span>
                        <span class="font-weight-bold text-success">Rp <?= number_format($terbayar, 0, ',', '.') ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted font-weight-bold small">Sisa Tagihan:</span>
                        <span class="font-weight-bold text-danger h6 mb-0">Rp <?= number_format($sisa, 0, ',', '.') ?></span>
                    </div>
                </div>

                <!-- PILIHAN TIPE PEMBAYARAN -->
                <div class="form-group mb-3">
                    <label class="font-weight-bold text-dark small mb-2">Tipe Pembayaran:</label>
                    <div class="d-flex gap-3">
                        <div class="custom-control custom-radio mr-3">
                            <input type="radio" id="view-radio-lunas" name="tipe_kasir_view" class="custom-control-input" value="lunas" checked>
                            <label class="custom-control-label font-weight-bold" for="view-radio-lunas" style="cursor: pointer;">
                                Lunasi Sisa (Rp <?= number_format($sisa, 0, ',', '.') ?>)
                            </label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input type="radio" id="view-radio-cicil" name="tipe_kasir_view" class="custom-control-input" value="cicil">
                            <label class="custom-control-label font-weight-bold text-warning" for="view-radio-cicil" style="cursor: pointer;">
                                Bayar Cicilan (Sebagian)
                            </label>
                        </div>
                    </div>
                </div>

                <!-- INPUT NOMINAL BAYAR -->
                <div class="form-group mb-3">
                    <label class="font-weight-bold text-dark small" for="view-kasir-nominal">
                        Nominal Pembayaran Diterima (Rp):
                    </label>
                    <div class="input-group shadow-sm" style="border-radius: 8px; overflow: hidden;">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white font-weight-bold text-success border-right-0">Rp</span>
                        </div>
                        <input type="number" 
                               name="nominal_bayar" 
                               id="view-kasir-nominal" 
                               class="form-control form-control-lg font-weight-bold text-success" 
                               value="<?= (int)$sisa ?>" 
                               required 
                               min="1000" 
                               max="<?= (int)$sisa ?>" 
                               step="1000" 
                               style="font-size: 1.3rem;">
                    </div>
                    <small class="text-muted mt-1 d-block" id="view-nominal-helper">
                        *Otomatis terisi seluruh sisa tagihan. Ubah angka ini jika santri mencicil.
                    </small>
                </div>

                <!-- PRESET NOMINAL CICILAN -->
                <div class="form-group mb-3" id="view-preset-container" style="display: none;">
                    <label class="text-muted small font-weight-bold mb-1">Preset Nominal Cicilan Cepat:</label>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-view-preset" data-persen="0.25">25% Sisa</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-view-preset" data-persen="0.5">50% Sisa</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-view-preset" data-persen="0.75">75% Sisa</button>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 btn-view-nominal-preset" data-nom="50000">Rp 50rb</button>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 btn-view-nominal-preset" data-nom="100000">Rp 100rb</button>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 btn-view-nominal-preset" data-nom="200000">Rp 200rb</button>
                    </div>
                </div>

                <!-- METODE PEMBAYARAN & WAKTU -->
                <div class="row">
                    <div class="col-md-6 form-group mb-3">
                        <label class="font-weight-bold text-dark small">Metode Pembayaran:</label>
                        <select name="metode_pembayaran" class="form-control" style="border-radius: 6px;">
                            <option value="Kasir / Tunai">Kasir / Tunai</option>
                            <option value="Transfer Bank (Manual)">Transfer Bank (Manual)</option>
                            <option value="QRIS Kasir">QRIS Kasir</option>
                            <option value="Lainnya">Lainnya...</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group mb-3">
                        <label class="font-weight-bold text-dark small">Waktu Bayar:</label>
                        <input type="datetime-local" 
                               name="waktu_bayar" 
                               value="<?= date('Y-m-d\TH:i') ?>" 
                               class="form-control" 
                               style="border-radius: 6px;">
                    </div>
                </div>

                <!-- CATATAN / KETERANGAN -->
                <div class="form-group mb-0">
                    <label class="font-weight-bold text-dark small">Catatan Kasir (Opsional):</label>
                    <input type="text" 
                           name="keterangan" 
                           class="form-control form-control-sm" 
                           placeholder="Contoh: Cicilan ke-<?= count($riwayatCicilan) + 1 ?> diserahkan wali" 
                           style="border-radius: 6px;">
                </div>

            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-secondary rounded-pill px-4 font-weight-bold" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success rounded-pill px-5 font-weight-bold shadow-sm">
                    <i class="fas fa-check-circle mr-1"></i> Simpan Pembayaran
                </button>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>
</div>

<?php
$sisaJs = (float)$sisa;
$jsView = <<<JS
    var sisaVal = {$sisaJs};

    $('input[name="tipe_kasir_view"]').on('change', function() {
        if ($(this).val() === 'lunas') {
            $('#view-kasir-nominal').val(sisaVal);
            $('#view-preset-container').slideUp(200);
            $('#view-nominal-helper').text('*Otomatis terisi seluruh sisa tagihan.');
        } else {
            $('#view-preset-container').slideDown(200);
            $('#view-nominal-helper').text('*Ketik nominal cicilan yang disetorkan atau pilih preset di bawah.');
            $('#view-kasir-nominal').focus();
        }
    });

    $('.btn-view-preset').on('click', function(e) {
        e.preventDefault();
        var persen = parseFloat($(this).data('persen')) || 1;
        var nom = Math.round(sisaVal * persen);
        $('#view-kasir-nominal').val(nom);
    });

    $('.btn-view-nominal-preset').on('click', function(e) {
        e.preventDefault();
        var nom = parseFloat($(this).data('nom')) || 0;
        if (nom > sisaVal) nom = sisaVal;
        $('#view-kasir-nominal').val(nom);
    });

    $('#form-bayar-kasir-view').on('submit', function(e) {
        var inputVal = parseFloat($('#view-kasir-nominal').val()) || 0;
        if (inputVal <= 0) {
            e.preventDefault();
            alert('Nominal pembayaran harus lebih besar dari Rp 0!');
            return false;
        }
        if (inputVal > sisaVal) {
            e.preventDefault();
            alert('Nominal pembayaran tidak boleh melebihi sisa tagihan (Rp ' + sisaVal.toLocaleString('id-ID') + ')!');
            return false;
        }
    });
JS;
$this->registerJs($jsView);
?>

<!-- CSS Untuk Sembunyikan Panel Kanan Saat Mode Print/Cetak -->
<style>
    @media print {
        body { background-color: #fff !important; }
        .main-header, .main-sidebar, .app-navbar, .app-sidebar, .app-footer, .card-header .btn, .col-md-4, footer, .breadcrumb { display: none !important; }
        .col-md-8 { width: 100% !important; max-width: 100% !important; flex: 0 0 100% !important; }
        .card { box-shadow: none !important; border: 1px solid #ddd !important; }
    }
</style>