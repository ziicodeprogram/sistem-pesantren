<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
?>

<div class="riwayat-uang-saku-form">
    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-body p-5">
            
            <?= Html::beginForm(['create'], 'post', ['id' => 'form-kasir']) ?>

                <div class="row justify-content-center">
                    <div class="col-md-8 text-center">
                        
                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-secondary text-uppercase small mb-2">1. Ketik Total Belanja (Kosongi jika hanya Cek Saldo)</label>
                            <?= Html::textInput('nominal', '', [
                                'class' => 'form-control form-control-lg text-center font-weight-bold text-danger',
                                'style' => 'font-size: 2.5rem; border: 2px dashed #e74a3b; height: 80px;',
                                'placeholder' => '0',
                                'type' => 'number',
                                'id' => 'input-nominal', // ID PENTING UNTUK JAVASCRIPT
                                'autofocus' => true 
                            ]) ?>
                        </div>

                        <div class="mb-4 text-muted font-weight-bold">
                            <i class="fas fa-arrow-down fa-2x"></i>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-secondary text-uppercase small mb-2">2. Scan Kartu Santri</label>
                            <?= Html::textInput('barcode', '', [
                                'class' => 'form-control form-control-lg text-center font-weight-bold text-primary',
                                'style' => 'font-size: 2rem; border: 2px solid #4e73df; height: 70px;',
                                'placeholder' => 'Tembak Scanner Disini...',
                                'required' => true,
                                'id' => 'input-barcode' // ID PENTING UNTUK JAVASCRIPT
                            ]) ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg btn-block font-weight-bold shadow-sm rounded-pill" style="height: 60px;">
                            <i class="fas fa-check-circle mr-1"></i> PROSES TRANSAKSI
                        </button>

                    </div>
                </div>

            <?= Html::endForm() ?>

        </div>
    </div>
</div>

<?php
$js = <<<JS
    // 1. Saat Admin ngetik harga dan tekan ENTER, kursor lompat ke Barcode
    $('#input-nominal').on('keypress', function(e) {
        if (e.which == 13) { 
            e.preventDefault(); // Tahan, jangan langsung submit form
            $('#input-barcode').focus(); // Pindah kursor ke kolom bawah
        }
    });

    // 2. Saat Barcode Scanner nembak angka (Otomatis ENTER dari alat), langsung Paksa Submit!
    $('#input-barcode').on('keypress', function(e) {
        if (e.which == 13) { 
            e.preventDefault(); 
            // Ubah tombol jadi "MEMPROSES..." biar nggak diklik 2 kali dan dobel bayar
            $('button[type="submit"]').html('<i class="fas fa-spinner fa-spin mr-2"></i> MEMPROSES...').prop('disabled', true);
            
            // Tembak datanya!
            $('#form-kasir').submit(); 
        }
    });

    // 3. Pastikan kursor selalu siap di Nominal setiap kali halaman baru dimuat
    $(document).ready(function(){
        $('#input-nominal').focus();
    });
JS;
$this->registerJs($js);
?>