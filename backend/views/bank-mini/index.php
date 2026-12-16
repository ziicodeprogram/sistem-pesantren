<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Mesin Kasir Bank Mini';
$this->params['breadcrumbs'][] = $this->title;

// 🌟 TANGKAP PESAN DARI CONTROLLER 🌟
$flashSuccess = Yii::$app->session->getFlash('success');
$flashError = Yii::$app->session->getFlash('error');
$flashWarning = Yii::$app->session->getFlash('warning');
?>

<div class="bank-mini-index">
    <div class="row justify-content-center">
        <!-- 🌟 KOTAK PENCARIAN / SCAN BARCODE 🌟 -->
        <div class="col-md-8 mb-4">
            <div class="card shadow border-0" style="border-radius: 15px;">
                <div class="card-body p-4 text-center bg-primary text-white" style="border-radius: 15px;">
                    <h4 class="font-weight-bold mb-3"><i class="fas fa-barcode mr-2"></i> Scan Barcode / Ketik NIS Santri</h4>
                    
                    <?= Html::beginForm(['index'], 'get', ['id' => 'form-pencarian']) ?>
                        <div class="input-group input-group-lg shadow-sm">
                            <?= Html::textInput('q', $q, [
                                'id' => 'kotak-pencarian',
                                'class' => 'form-control text-center font-weight-bold', 
                                'placeholder' => 'Scan kartu atau ketik NIS lalu tekan Enter...',
                                'autocomplete' => 'off',
                                'style' => 'font-size: 1.5rem;'
                            ]) ?>
                            <div class="input-group-append">
                                <?= Html::submitButton('<i class="fas fa-search"></i> Cari', ['class' => 'btn btn-warning font-weight-bold px-4']) ?>
                            </div>
                        </div>
                    <?= Html::endForm() ?>
                </div>
            </div>
        </div>

        <!-- 🌟 HASIL PENCARIAN PROFIL & FORM TARIK TUNAI 🌟 -->
        <?php if ($santri): ?>
        <div class="col-md-8">
            <div class="card shadow-lg border-0" style="border-radius: 15px; overflow: hidden;">
                <div class="row no-gutters">
                    
                    <!-- PROFIL SANTRI KIRI -->
                    <div class="col-md-5 bg-light p-4 text-center border-right">
                        <?php 
                        $foto = $santri->foto ? '@web/uploads/santri/' . $santri->foto : 'https://ui-avatars.com/api/?name='.urlencode($santri->nama_lengkap).'&background=random';
                        echo Html::img($foto, ['class' => 'img-circle elevation-2 mb-3', 'style' => 'width: 120px; height: 120px; object-fit: cover; border: 4px solid #fff;']); 
                        ?>
                        <h4 class="font-weight-bold mb-0 text-primary"><?= Html::encode($santri->nama_lengkap) ?></h4>
                        <p class="text-muted mb-2" style="font-size: 1.1rem;">NIS: <?= Html::encode($santri->nis) ?></p>
                        
                        <?php if ($santri->status_mukim === 'Non-Mukim'): ?>
                            <span class="badge badge-warning px-3 py-2 rounded-pill"><i class="fas fa-home mr-1"></i> Laju (Non-Mukim)</span>
                        <?php else: ?>
                            <span class="badge badge-success px-3 py-2 rounded-pill"><i class="fas fa-building mr-1"></i> Komp: <?= Html::encode($santri->komplek ?: 'Asrama') ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- KOTAK TARIK TUNAI KANAN -->
                    <div class="col-md-7 p-4">
                        <h6 class="text-uppercase text-muted font-weight-bold mb-1">Total Saldo Tersedia</h6>
                        <!-- Menampilkan sisa uang saku anak tersebut -->
                        <h1 class="font-weight-bold text-success mb-2" style="font-size: 2.8rem;">
                            Rp <?= number_format($santri->saldo_uang_saku, 0, ',', '.') ?>
                        </h1>

                        <?php 
                        $limitHarian = (int) ($santri->limit_harian_uang_saku ?? 0);
                        $terpakaiHariIni = $santri->getTotalPengeluaranHariIni();
                        $sisaLimit = $santri->getSisaLimitHariIni();
                        $maxBisaTarik = $santri->saldo_uang_saku;
                        if ($sisaLimit !== null) {
                            $maxBisaTarik = min($santri->saldo_uang_saku, $sisaLimit);
                        }
                        ?>
                        <?php if ($limitHarian > 0): ?>
                            <div class="alert alert-info py-2 px-3 mb-3 border-0 shadow-sm" style="border-radius: 10px; background: #e0f2fe; color: #0369a1; font-size: 0.85rem;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold"><i class="fas fa-shield-alt me-1"></i> Limit Harian Wali Santri:</span>
                                    <span class="badge bg-primary text-white">Rp <?= number_format($limitHarian, 0, ',', '.') ?> / hari</span>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span class="text-muted">Terpakai hari ini: <b>Rp <?= number_format($terpakaiHariIni, 0, ',', '.') ?></b></span>
                                    <span>Sisa kuota: <b class="<?= $sisaLimit <= 0 ? 'text-danger' : 'text-success' ?>">Rp <?= number_format($sisaLimit, 0, ',', '.') ?></b></span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="badge bg-light text-muted border px-3 py-1 rounded-pill mb-3" style="font-size: 0.8rem;">
                                <i class="fas fa-infinity me-1 text-success"></i> Pengeluaran Bebas (Tanpa Limit Harian)
                            </div>
                        <?php endif; ?>

                        <!-- FORM PENARIKAN -->
                        <?= Html::beginForm(['proses-tarik'], 'post', ['id' => 'form-tarik-tunai']) ?>
                            <?= Html::hiddenInput('santri_id', $santri->id) ?>
                            <?= Html::hiddenInput('_tx_token', $txToken ?? '') ?>
                            
                            <div class="form-group mb-3">
                                <label class="font-weight-bold text-secondary">Nominal Tarik Tunai (Rp)</label>
                                <?= Html::input('number', 'nominal', '', [
                                    'class' => 'form-control form-control-lg font-weight-bold text-danger', 
                                    'placeholder' => 'Contoh: 50000',
                                    'required' => true,
                                    'min' => 5000,
                                    'max' => $maxBisaTarik
                                ]) ?>
                                <?php if ($sisaLimit !== null && $sisaLimit < $santri->saldo_uang_saku): ?>
                                    <small class="text-danger fw-bold d-block mt-1">
                                        <i class="fas fa-info-circle me-1"></i> Maksimal penarikan hari ini dibatasi Rp <?= number_format($maxBisaTarik, 0, ',', '.') ?> sesuai limit wali santri.
                                    </small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="font-weight-bold text-secondary">Keterangan (Opsional)</label>
                                <?= Html::textInput('keterangan', 'Tarik Tunai via Bank Mini', ['class' => 'form-control form-control-sm']) ?>
                            </div>

                            <!-- 🌟 KOTAK INPUT PIN TRANSAKSI 🌟 -->
                            <div class="form-group mb-4 p-3 bg-light rounded border border-warning">
                                <label class="font-weight-bold text-dark"><i class="fas fa-lock text-warning mr-1"></i> Masukkan PIN Santri</label>
                                <?= Html::input('password', 'pin_transaksi', '', [
                                    'class' => 'form-control form-control-lg text-center font-weight-bold', 
                                    'placeholder' => '******',
                                    'required' => true,
                                    'maxlength' => 6,
                                    'style' => 'letter-spacing: 15px; font-size: 1.5rem;'
                                ]) ?>
                                <small class="text-muted d-block mt-1 text-center">Minta santri mengetikkan 6 digit PIN mereka</small>
                            </div>

                            <?= Html::submitButton('<i class="fas fa-money-bill-wave mr-1"></i> Tarik Uang Sekarang', [
                                'id' => 'btn-tarik-tunai-submit',
                                'class' => 'btn btn-danger btn-lg btn-block font-weight-bold shadow-sm',
                                'data-confirm' => 'Pastikan nominal dan PIN sudah benar. Lanjutkan?'
                            ]) ?>
                        <?= Html::endForm() ?>
                    </div>

                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
// =======================================================
// 🌟 JAVASCRIPT GABUNGAN: SCANNER & POP-UP NOTIFIKASI 🌟
// =======================================================
$script = <<< JS
    // ----------------------------------------------------
    // 1. EKSEKUSI POP-UP SWEETALERT JIKA ADA NOTIFIKASI
    // ----------------------------------------------------
    let flashSuccess = window.flashSuccessData || false;
    let flashError = window.flashErrorData || false;
    let flashWarning = window.flashWarningData || false;

    if (flashSuccess) {
        Swal.fire({
            icon: 'success',
            title: 'TRANSAKSI BERHASIL!',
            html: flashSuccess,
            confirmButtonColor: '#28a745',
            confirmButtonText: '<i class="fas fa-check"></i> Siap'
        }).then(() => { $('#kotak-pencarian').focus(); });
    }
    
    if (flashError) {
        Swal.fire({
            icon: 'error',
            title: 'TRANSAKSI DITOLAK!',
            html: flashError,
            confirmButtonColor: '#dc3545',
            confirmButtonText: '<i class="fas fa-times"></i> Tutup'
        }).then(() => { $('#kotak-pencarian').focus(); });
    }

    if (flashWarning) {
        Swal.fire({
            icon: 'warning',
            title: 'PERHATIAN!',
            html: flashWarning,
            confirmButtonColor: '#ffc107',
            confirmButtonText: 'Tutup'
        }).then(() => { $('#kotak-pencarian').focus(); });
    }

    // ----------------------------------------------------
    // 1b. CEGAH DOUBLE-SUBMIT PADA FORM TARIK TUNAI
    // ----------------------------------------------------
    $('#form-tarik-tunai').on('submit', function() {
        var btn = document.getElementById('btn-tarik-tunai-submit');
        if (btn) {
            if (btn.disabled) {
                return false;
            }
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';
        }
    });

    // ----------------------------------------------------
    // 2. OTOMATISASI SCANNER BARCODE
    // ----------------------------------------------------
    if (!flashSuccess && !flashError && !flashWarning) {
        $('#kotak-pencarian').focus();
    }

    var typingTimer;                
    var doneTypingInterval = 300;  

    $('#kotak-pencarian').on('keyup', function (e) {
        clearTimeout(typingTimer);
        if (e.which === 13) {
            e.preventDefault();
            if ($(this).val().trim() !== '') {
                $('#form-pencarian').submit();
            }
        } else {
            typingTimer = setTimeout(function() {
                if ($('#kotak-pencarian').val().trim() !== '') {
                    $('#form-pencarian').submit();
                }
            }, doneTypingInterval);
        }
    });

    $('#kotak-pencarian').on('keydown', function (e) {
        if (e.which === 13) { e.preventDefault(); }
        clearTimeout(typingTimer);
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('input, button, a, .swal2-container').length) {
            $('#kotak-pencarian').focus();
        }
    });
JS;

// Tembakkan data session PHP ke dalam Javascript
$this->registerJs("
    window.flashSuccessData = " . \yii\helpers\Json::htmlEncode($flashSuccess) . ";
    window.flashErrorData = " . \yii\helpers\Json::htmlEncode($flashError) . ";
    window.flashWarningData = " . \yii\helpers\Json::htmlEncode($flashWarning) . ";
", \yii\web\View::POS_HEAD);

$this->registerJs($script);
?>