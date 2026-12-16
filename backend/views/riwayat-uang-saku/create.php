<?php
use yii\helpers\Html;

$this->title = 'Mesin Kasir Kantin';
$this->params['breadcrumbs'][] = ['label' => 'Riwayat Uang Saku', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="riwayat-uang-saku-create pt-2">

    <!-- ========================================== -->
    <!-- 1. NOTIFIKASI POP-UP HASIL SCAN            -->
    <!-- ========================================== -->
    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger font-weight-bold shadow-sm" style="border-radius: 12px; font-size: 1.1rem;">
            <i class="fas fa-times-circle mr-2"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('warning')): ?>
        <div class="alert alert-warning font-weight-bold shadow-sm text-dark" style="border-radius: 12px; font-size: 1.1rem;">
            <i class="fas fa-exclamation-triangle mr-2"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('warning')) ?>
        </div>
    <?php endif; ?>

    <!-- NOTIFIKASI KHUSUS CEK SALDO -->
    <?php if (Yii::$app->session->hasFlash('info')): ?>
        <div class="alert alert-info shadow border-0 d-flex align-items-center p-4" style="border-radius: 15px; border-left: 8px solid #36b9cc !important;">
            <i class="fas fa-wallet fa-4x mr-4 text-info"></i>
            <div>
                <h4 class="font-weight-bold text-dark mb-1">INFORMASI SALDO SANTRI</h4>
                <div style="font-size: 1.2rem; color: #333;">
                    <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('info')) ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('pembayaran_sukses')): ?>
        <?php $sukses = Yii::$app->session->getFlash('pembayaran_sukses'); ?>
        <div class="alert alert-success shadow" style="border-radius: 15px; border-left: 8px solid #1cc88a;">
            <div class="d-flex align-items-center p-2">
                <i class="fas fa-check-circle fa-4x mr-4"></i>
                <div>
                    <h3 class="font-weight-bold mb-1">TRANSAKSI BERHASIL!</h3>
                    <h5 class="mb-1"><strong><?= Html::encode($sukses['nama']) ?></strong> | - Rp <?= number_format($sukses['nominal'], 0, ',', '.') ?></h5>
                    <p class="mb-0 text-dark font-weight-bold">Sisa Saldo: Rp <?= number_format($sukses['sisa_saldo'], 0, ',', '.') ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- 2. UI MESIN KASIR DIGITAL (PEMBAYARAN)     -->
    <!-- ========================================== -->
    <div class="card shadow-lg border-0 mt-3" style="border-radius: 20px; overflow: hidden;">
        <div class="card-header bg-primary text-white text-center py-4">
            <h3 class="font-weight-bold mb-0" style="letter-spacing: 1px;"><i class="fas fa-cash-register mr-2"></i> MESIN KASIR KANTIN</h3>
            <p class="mb-0 text-white-50 mt-1">Ketik Nominal Jajan &rarr; Enter &rarr; Scan Kartu</p>
        </div>
        
        <div class="card-body p-md-5 bg-white">
            <?= Html::beginForm(['create'], 'post', ['id' => 'form-kasir']) ?>
            
            <div class="row justify-content-center align-items-center">
                
                <!-- NOMINAL INPUT -->
                <div class="col-md-5 mb-3 mb-md-0">
                    <label class="font-weight-bold text-secondary text-uppercase mb-2"><i class="fas fa-money-bill-wave text-success mr-1"></i> 1. Nominal Jajan (Rp)</label>
                    <input type="number" name="nominal" id="input-nominal" class="form-control font-weight-bold text-danger text-center shadow-sm" style="font-size: 2.5rem; height: 80px; border-radius: 15px; border: 2px solid #ddd;" placeholder="0" min="100">
                </div>

                <!-- ICON PEMISAH -->
                <div class="col-md-1 d-flex align-items-center justify-content-center my-3 my-md-0">
                    <i class="fas fa-arrow-right fa-2x text-muted d-none d-md-block"></i>
                    <i class="fas fa-arrow-down fa-2x text-muted d-block d-md-none"></i>
                </div>

                <!-- BARCODE INPUT -->
                <div class="col-md-5">
                    <label class="font-weight-bold text-secondary text-uppercase mb-2"><i class="fas fa-barcode text-primary mr-1"></i> 2. Scan Kartu Pembayaran</label>
                    <input type="text" name="barcode" id="input-barcode" class="form-control font-weight-bold text-primary text-center shadow-sm" style="font-size: 2.5rem; height: 80px; border-radius: 15px; border: 2px solid #ddd;" placeholder="||||||||||||||||||" autocomplete="off">
                </div>

            </div>
            
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 3. UI ANJUNGAN CEK SALDO                   -->
    <!-- ========================================== -->
    <div class="card shadow-sm border-0 mt-4 mb-5" style="border-radius: 15px;">
        <div class="card-header bg-info text-white py-3 border-0">
            <h5 class="font-weight-bold mb-0 text-center"><i class="fas fa-search-dollar mr-2"></i> ANJUNGAN CEK SALDO (TANPA POTONG UANG)</h5>
        </div>
        <div class="card-body p-4 bg-light text-center">
            
            <?= Html::beginForm(['create'], 'post', ['id' => 'form-cek-saldo']) ?>
            
            <input type="hidden" name="nominal" value="0">
            
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="input-group input-group-lg shadow-sm" style="border-radius: 12px; overflow: hidden; border: 2px solid #36b9cc;">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-0 text-info"><i class="fas fa-barcode fa-lg"></i></span>
                        </div>
                        <input type="text" name="barcode" id="input-barcode-cek" class="form-control border-0 font-weight-bold text-info" placeholder="Klik lalu Scan Kartu di sini..." autocomplete="off">
                    </div>
                    <small class="text-muted mt-2 d-block font-weight-bold">Arahkan kursor ke kotak biru di atas, lalu scan kartu santri.</small>
                </div>
            </div>

            <?= Html::endForm() ?>

        </div>
    </div>

</div>

<?php
$script = <<< JS
    $(document).ready(function() { $('#input-nominal').focus(); });

    $('#input-nominal').on('keypress', function(e) {
        if(e.which == 13) {
            e.preventDefault(); 
            $('#input-barcode').focus();
        }
    });

    $('#input-barcode').on('keypress', function(e) {
        if(e.which == 13) {
            e.preventDefault(); 
            if($(this).val() !== '') {
                $('body').css('cursor', 'wait');
                $(this).prop('readonly', true); 
                $('#form-kasir').submit(); 
            }
        }
    });

    $('#input-barcode-cek').on('keypress', function(e) {
        if(e.which == 13) {
            e.preventDefault(); 
            if($(this).val() !== '') {
                $('body').css('cursor', 'wait');
                $(this).prop('readonly', true); 
                $('#form-cek-saldo').submit(); 
            }
        }
    });
JS;
$this->registerJs($script);
?>