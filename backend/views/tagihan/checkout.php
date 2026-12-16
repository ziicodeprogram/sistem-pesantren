<?php
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $tagihans array */
/* @var $snapToken string */
/* @var $total integer */

$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user->role ?? '')));
$isManagement = ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin' || strpos($role, 'admin_') === 0 || strpos($role, 'bendahara') === 0);
$returnUrl = $isManagement ? ['index'] : ['portal-wali'];

$this->title = 'Checkout Pembayaran Sekaligus';
$this->params['breadcrumbs'][] = ['label' => 'Tagihan', 'url' => $returnUrl];
$this->params['breadcrumbs'][] = 'Checkout';
?>

<div class="tagihan-checkout pb-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8 col-xl-7">
            
            <div class="card card-outline card-danger shadow-lg" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 px-3 px-md-4">
                    <h4 class="card-title font-weight-bold text-dark mb-0" style="font-size: clamp(1rem, 4vw, 1.2rem);">
                        <i class="fas fa-shopping-cart text-danger me-2" aria-hidden="true"></i> Ringkasan Pesanan Pembayaran
                    </h4>
                </div>

                <div class="card-body p-3 p-md-4">
                    <p class="text-muted small"><i class="fas fa-info-circle text-info me-1" aria-hidden="true"></i> Berikut daftar rincian tagihan santri yang akan Anda gabungkan pembayarannya ke server Midtrans:</p>
                    
                    <div class="table-responsive" tabindex="0" role="region" aria-label="Rincian pesanan pembayaran sekaligus">
                        <table class="table table-striped table-hover border mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 42px;">#</th>
                                    <th>Deskripsi Tagihan</th>
                                    <th class="text-end text-nowrap">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($tagihans as $tagihan): ?>
                                    <?php
                                        $sisaItem = (float) $tagihan->getSisaTagihan();
                                        $isCicilan = ($tagihan->getTotalTerbayar() > 0);
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <span class="font-weight-bold text-secondary"><?= Html::encode($tagihan->jenis_tagihan) ?></span>
                                            <?php if ($isCicilan): ?>
                                                <br><small class="text-warning font-weight-bold"><i class="fas fa-coins me-1" aria-hidden="true"></i> Pelunasan Sisa Cicilan (Total Asli: Rp <?= number_format($tagihan->nominal, 0, ',', '.') ?> | Terbayar: Rp <?= number_format($tagihan->getTotalTerbayar(), 0, ',', '.') ?>)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end font-weight-bold text-dark text-nowrap">Rp <?= number_format($sisaItem, 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="bg-light" style="font-size: clamp(0.95rem, 3.8vw, 1.1rem);">
                                    <td colspan="2" class="text-end font-weight-bold text-uppercase text-dark">Total Pembayaran:</td>
                                    <td class="text-end font-weight-bold text-success text-nowrap border-top-2">Rp <?= number_format($total, 0, ',', '.') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <?php
                    $isMidtransProd = !empty(Yii::$app->params['midtrans_is_production']);
                    $snapJsUrl = $isMidtransProd
                        ? 'https://app.midtrans.com/snap/snap.js'
                        : 'https://app.sandbox.midtrans.com/snap/snap.js';
                    ?>
                    <div class="alert alert-secondary border-0 mt-4 text-center small p-3 mb-0" style="border-radius: 10px;">
                        <i class="fas fa-shield-alt text-success me-1" aria-hidden="true"></i> Pembayaran diamankan secara enkripsi melalui jaringan <strong><?= $isMidtransProd ? 'Midtrans Gateway' : 'Midtrans Sandbox Gateway' ?></strong>. 
                    </div>
                </div>

                <div class="card-footer bg-light border-0 d-flex flex-column-reverse flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 p-3 px-md-4" style="border-bottom-left-radius: 14px; border-bottom-right-radius: 14px;">
                    <?= Html::a('<i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali &amp; Pilih Lagi', $returnUrl, ['class' => 'btn btn-light border rounded-pill px-4 font-weight-bold d-inline-flex align-items-center justify-content-center', 'style' => 'min-height: 44px;']) ?>
                    
                    <button id="pay-button" class="btn btn-success btn-lg rounded-pill px-4 px-md-5 font-weight-bold shadow-sm d-inline-flex align-items-center justify-content-center" style="min-height: 48px; font-size: clamp(0.9rem, 3.6vw, 1rem);">
                        <i class="fas fa-credit-card me-2" aria-hidden="true"></i> PROSES BAYAR SEKARANG
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="<?= Html::encode($snapJsUrl) ?>" data-client-key="<?= Html::encode(Yii::$app->params['midtrans_client_key'] ?? '') ?>"></script>

<script type="text/javascript">
    var payButton = document.getElementById('pay-button');
    payButton.addEventListener('click', function () {
        // Trigger snap popup dengan token rombongan kita
        window.snap.pay(<?= \yii\helpers\Json::htmlEncode($snapToken) ?>, {
            onSuccess: function(result){
                alert("Pembayaran Sukses! Silakan klik 'Cek Status' di tabel untuk sinkronisasi.");
                window.location.href = <?= \yii\helpers\Json::htmlEncode(\yii\helpers\Url::to($returnUrl)) ?>;
            },
            onPending: function(result){
                alert("Menunggu transfer pembayaran dari Anda.");
                window.location.href = <?= \yii\helpers\Json::htmlEncode(\yii\helpers\Url::to($returnUrl)) ?>;
            },
            onError: function(result){
                alert("Terjadi kegagalan transaksi!");
                window.location.href = <?= \yii\helpers\Json::htmlEncode(\yii\helpers\Url::to($returnUrl)) ?>;
            },
            onClose: function(){
                console.log('Customer menutup popup tanpa menyelesaikan pembayaran');
            }
        });
    });
</script>