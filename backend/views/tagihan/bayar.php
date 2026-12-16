<?php
use yii\helpers\Html;

$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user->role ?? '')));
$isManagement = ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin' || strpos($role, 'admin_') === 0 || strpos($role, 'bendahara') === 0);
$returnUrl = $isManagement ? ['view', 'id' => $tagihan->id] : ['portal-wali'];

$this->title = 'Pembayaran: ' . $tagihan->jenis_tagihan;
$this->params['breadcrumbs'][] = ['label' => 'Tagihan', 'url' => $returnUrl];
$this->params['breadcrumbs'][] = $this->title;

// Penting! Panggil Script Snap Midtrans sesuai environment (Production vs Sandbox)
$clientKey = Yii::$app->params['midtrans_client_key'];
$snapJsUrl = !empty(Yii::$app->params['midtrans_is_production'])
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js';
$this->registerJsFile($snapJsUrl, [
    'data-client-key' => $clientKey,
    'position' => \yii\web\View::POS_HEAD
]);
?>

<div class="row justify-content-center mt-2 mt-md-4 pb-4">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card card-outline card-success shadow-lg" style="border-radius: 15px;">
            <div class="card-header bg-white text-center pt-4 pb-2 border-0 d-block">
                <h3 class="font-weight-bold text-dark mb-0" style="font-size: clamp(1.25rem, 4.5vw, 1.55rem);">Konfirmasi Pembayaran</h3>
                <?php if (!empty($isCicilan)): ?>
                    <span class="badge bg-warning text-dark px-3 py-2 mt-2 shadow-sm rounded-pill font-weight-bold">
                        <i class="fas fa-coins me-1" aria-hidden="true"></i> Pembayaran Cicilan / Sebagian
                    </span>
                <?php else: ?>
                    <span class="badge bg-success text-white px-3 py-2 mt-2 shadow-sm rounded-pill font-weight-bold">
                        <i class="fas fa-check-circle me-1" aria-hidden="true"></i> Pembayaran Penuh
                    </span>
                <?php endif; ?>
            </div>
            <div class="card-body text-center p-3 p-md-4">
                <h5 class="text-muted mb-1 text-break" style="font-size: clamp(1rem, 3.8vw, 1.15rem);"><?= Html::encode($tagihan->jenis_tagihan) ?></h5>
                
                <?php $nominalTampil = isset($nominalBayar) ? $nominalBayar : $tagihan->nominal; ?>
                <div class="text-success font-weight-bold my-3" style="font-size: clamp(1.75rem, 7.5vw, 2.5rem); line-height: 1.2;">
                    Rp <?= number_format($nominalTampil, 0, ',', '.') ?>
                </div>

                <?php if (!empty($isCicilan) || $tagihan->getTotalTerbayar() > 0): ?>
                    <div class="card bg-light border-0 p-3 mb-4 mx-auto" style="border-radius: 12px; max-width: 420px; text-align: left; font-size: 0.9rem;">
                        <div class="d-flex justify-content-between flex-wrap gap-1 mb-1">
                            <span class="text-muted">Total Nilai Tagihan:</span>
                            <span class="font-weight-bold">Rp <?= number_format($tagihan->nominal, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between flex-wrap gap-1 mb-1">
                            <span class="text-muted">Sudah Terbayar:</span>
                            <span class="text-success font-weight-bold">Rp <?= number_format($tagihan->getTotalTerbayar(), 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between flex-wrap gap-1 mb-1">
                            <span class="text-muted">Sisa Sebelum Transaksi Ini:</span>
                            <span class="text-danger font-weight-bold">Rp <?= number_format($tagihan->getSisaTagihan(), 0, ',', '.') ?></span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between flex-wrap gap-1">
                            <span class="text-muted font-weight-bold">Sisa Setelah Pembayaran Ini:</span>
                            <?php $sisaAkhir = max(0, $tagihan->getSisaTagihan() - $nominalTampil); ?>
                            <span class="font-weight-bold <?= $sisaAkhir == 0 ? 'text-success' : 'text-warning' ?>">
                                <?= $sisaAkhir == 0 ? 'LUNAS (Rp 0)' : 'Rp ' . number_format($sisaAkhir, 0, ',', '.') ?>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <p class="text-muted mb-4 small">Silakan klik tombol di bawah ini untuk memilih metode pembayaran (Transfer Bank, QRIS, Alfamart, dll).</p>

                <button id="pay-button" class="btn btn-success btn-lg shadow-sm font-weight-bold w-100 d-inline-flex align-items-center justify-content-center" style="border-radius: 12px; font-size: clamp(0.95rem, 3.8vw, 1.1rem); min-height: 48px;">
                    <i class="fas fa-wallet me-2" aria-hidden="true"></i> LANJUTKAN PEMBAYARAN
                </button>
                
                <?= Html::a('<i class="fas fa-arrow-left me-2" aria-hidden="true"></i> Kembali', $returnUrl, ['class' => 'btn btn-light border mt-3 rounded-pill px-4 font-weight-bold w-100 w-sm-auto d-inline-flex align-items-center justify-content-center', 'style' => 'min-height: 44px;']) ?>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('pay-button').onclick = function(){
        // SnapToken dikirim dari Controller
        snap.pay(<?= \yii\helpers\Json::htmlEncode($snapToken) ?>, {
            // Callback jika sukses
            onSuccess: function(result){
                alert("Pembayaran berhasil! Memproses resi...");
                window.location.href = <?= \yii\helpers\Json::htmlEncode(\yii\helpers\Url::to($returnUrl)) ?>;
            },
            // Callback jika pending (menunggu transfer)
            onPending: function(result){
                alert("Menunggu pembayaran Anda!");
                window.location.href = <?= \yii\helpers\Json::htmlEncode(\yii\helpers\Url::to($returnUrl)) ?>;
            },
            // Callback jika gagal
            onError: function(result){
                alert("Pembayaran gagal!");
            },
            onClose: function(){
                console.log('Customer menutup popup tanpa menyelesaikan pembayaran');
            }
        });
    };
</script>