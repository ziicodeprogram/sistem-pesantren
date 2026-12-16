<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Konfirmasi Pembayaran Kantin';
// Menghitung sisa saldo jika transaksi ini disetujui
$sisaSaldo = $santri->saldo_uang_saku - $nominal;
?>

<div class="row justify-content-center pt-4">
    <div class="col-md-5">
        <div class="card shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
            
            <div class="bg-primary text-white text-center p-4">
                <?php 
                    $urlFoto = !empty($santri->foto) ? Yii::getAlias('@web/uploads/santri/') . $santri->foto : 'https://ui-avatars.com/api/?name=' . urlencode($santri->nama_lengkap) . '&background=ffffff&color=4e73df&size=80';
                ?>
                <img src="<?= Html::encode($urlFoto) ?>" class="rounded-circle shadow" style="width: 90px; height: 90px; object-fit: cover; border: 4px solid rgba(255,255,255,0.3);">
                <h4 class="font-weight-bold mt-3 mb-0"><?= Html::encode($santri->nama_lengkap) ?></h4>
                <small style="opacity: 0.8;">NIS: <?= Html::encode($santri->nis) ?></small>
            </div>

            <div class="card-body p-4 p-md-5">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-secondary font-weight-bold">Saldo Tersedia</span>
                    <span class="font-weight-bold text-dark" style="font-size: 1.2rem;">Rp <?= number_format($santri->saldo_uang_saku, 0, ',', '.') ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-secondary font-weight-bold">Total Jajan</span>
                    <span class="font-weight-bold text-danger" style="font-size: 1.2rem;">- Rp <?= number_format($nominal, 0, ',', '.') ?></span>
                </div>
                
                <hr style="border-top: 2px dashed #e3e6f0;">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="text-dark font-weight-bold">Sisa Saldo Akhir</span>
                    <h3 class="font-weight-bold text-success mb-0">Rp <?= number_format($sisaSaldo, 0, ',', '.') ?></h3>
                </div>

                <?php 
                $limitHarian = (int) ($santri->limit_harian_uang_saku ?? 0);
                if ($limitHarian > 0): 
                    $sisaLimitSetelahnya = max(0, (int)$santri->getSisaLimitHariIni() - $nominal);
                ?>
                    <div class="alert alert-info py-2 px-3 mb-4 text-center border-0 shadow-sm" style="border-radius: 12px; background: #e0f2fe; color: #0369a1; font-size: 0.85rem;">
                        <span class="fw-bold"><i class="fas fa-shield-alt me-1"></i> Batas Belanja Wali: Rp <?= number_format($limitHarian, 0, ',', '.') ?> / hari</span><br>
                        <small class="text-muted">Sisa kuota jajan hari ini setelah transaksi: <b>Rp <?= number_format($sisaLimitSetelahnya, 0, ',', '.') ?></b></small>
                    </div>
                <?php endif; ?>

                <?= Html::beginForm(['create'], 'post', ['id' => 'form-kantin-checkout']) ?>
                    <?= Html::hiddenInput('barcode', $santri->barcode) ?>
                    <?= Html::hiddenInput('nominal', $nominal) ?>
                    <?= Html::hiddenInput('_tx_token', $txToken ?? '') ?>
                    
                    <div class="form-group mb-4 text-center">
                        <label class="font-weight-bold text-danger text-uppercase mb-2"><i class="fas fa-lock mr-1"></i> MASUKKAN PIN SANTRI</label>
                        <?= Html::passwordInput('pin', '', [
                            'class' => 'form-control form-control-lg text-center font-weight-bold text-danger bg-light',
                            'style' => 'font-size: 2.5rem; letter-spacing: 15px; border: 2px solid #e74a3b; height: 70px; border-radius: 12px;',
                            'maxlength' => 6,
                            'placeholder' => '••••••',
                            'required' => true,
                            'autofocus' => true, // Kursor otomatis ada di sini
                            'autocomplete' => 'off'
                        ]) ?>
                        <small class="text-muted d-block mt-2">*Ketik PIN lalu tekan Enter</small>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= Url::to(['create']) ?>" class="btn btn-light border-secondary text-secondary font-weight-bold rounded-pill shadow-sm py-2" style="width: 48%;">
                            <i class="fas fa-times mr-1"></i> BATAL
                        </a>
                        <button type="submit" id="btn-checkout-bayar" class="btn btn-success font-weight-bold rounded-pill shadow-sm py-2" style="width: 48%;">
                            <i class="fas fa-check-circle mr-1"></i> BAYAR
                        </button>
                    </div>
                <?= Html::endForm() ?>

            </div>
        </div>
    </div>
</div>
<?php
$this->registerJs(<<<JS
    $('#form-kantin-checkout').on('submit', function() {
        var btn = document.getElementById('btn-checkout-bayar');
        if (btn) {
            if (btn.disabled) {
                return false;
            }
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> MEMPROSES...';
        }
    });
JS);
?>