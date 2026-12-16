<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\YiiAsset;

// Memastikan jQuery bawaan Yii2 diload agar AJAX tidak eror
YiiAsset::register($this);

$this->title = 'Scanner: ' . $model->nama_sesi;
$this->registerJsFile('https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js', ['position' => \yii\web\View::POS_HEAD, 'crossorigin' => 'anonymous']);
?>

<style>
    /* ===============================================================
       JURUS PENGHANCUR KOTAK LOGIN ADMINLTE
       =============================================================== */
    /* Sembunyikan tulisan AdminLTE di atas */
    .login-logo { display: none !important; }
    
    /* Hancurkan batasan lebar kotak login */
    .login-box, .register-box { width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
    
    /* Reset background dan display dari login-page */
    .login-page { display: block !important; background-color: #1a1a1a !important; min-height: 100vh !important; }
    
    /* Hilangkan efek kartu (card) bawaan AdminLTE */
    .card { background: transparent !important; box-shadow: none !important; border: none !important; margin: 0 !important; }
    .card-body { padding: 0 !important; }

    /* Sembunyikan layout standar jika terbawa */
    .main-header, .main-sidebar, .main-footer { display: none !important; }
    .content-wrapper { margin-left: 0 !important; padding: 0 !important; background-color: #1a1a1a !important; min-height: 100vh !important; }
    
    body { background-color: #1a1a1a !important; overflow-x: hidden; color: white; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; }

    /* ===============================================================
       DESAIN LAYAR SCANNER YANG SEBENARNYA
       =============================================================== */
    .scan-header { background: #007bff; padding: 15px 20px; display: flex; justify-content: center; align-items: center; box-shadow: 0 4px 6px rgba(0,0,0,0.3); color: white; position: relative; }
    .scan-header h2 { margin: 0; font-size: 1.8rem; }
    .btn-tutup { position: absolute; right: 20px; font-weight: bold; }

    .scan-container { display: flex; height: calc(100vh - 70px); width: 100%; }
    .camera-section { flex: 1; border-right: 2px solid #333; padding: 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; }
    .result-section { flex: 1; padding: 40px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
    
    #reader { width: 100%; max-width: 400px; background: black; border-radius: 10px; overflow: hidden; margin-top: 10px; }
    
    .foto-raksasa { width: 280px; height: 280px; object-fit: cover; border-radius: 50%; border: 8px solid #333; margin-bottom: 20px; transition: all 0.3s ease; }
    .foto-success { border-color: #28a745; box-shadow: 0 0 30px #28a745; }
    .foto-error { border-color: #dc3545; box-shadow: 0 0 30px #dc3545; }
    .foto-warning { border-color: #ffc107; box-shadow: 0 0 30px #ffc107; }

    .santri-nama { font-size: 2.5rem; font-weight: bold; margin: 0; color: white; }
    .santri-info { font-size: 1.5rem; color: #ccc; margin-top: 10px; }
    .status-msg { font-size: 1.5rem; margin-top: 20px; font-weight: bold; padding: 15px 30px; border-radius: 10px; }
    
    .msg-success { background: #28a745; color: white; }
    .msg-error { background: #dc3545; color: white; }
    .msg-warning { background: #ffc107; color: black; }

    /* KOLOM INPUT BARCODE YANG TERLIHAT JELAS */
    #gun-input { 
        width: 100%; 
        max-width: 400px;
        padding: 15px; 
        font-size: 20px; 
        text-align: center; 
        border-radius: 10px; 
        border: 3px solid #007bff; 
        background: #222; 
        color: #fff; 
        margin-bottom: 20px; 
        box-shadow: inset 0 0 10px rgba(0,0,0,0.5);
    }
    #gun-input:focus { outline: none; border-color: #28a745; box-shadow: 0 0 20px rgba(40, 167, 69, 0.5); }
    #gun-input::placeholder { color: #888; font-size: 16px; }

    /* Responsif untuk layar HP */
    @media (max-width: 768px) {
        .scan-container { flex-direction: column; height: auto; }
        .camera-section { border-right: none; border-bottom: 2px solid #333; padding-bottom: 40px; }
        .foto-raksasa { width: 200px; height: 200px; }
        .santri-nama { font-size: 2rem; }
    }
</style>

<div class="scan-header" style="<?= $model->kategori == 'MBG' ? 'background: linear-gradient(135deg, #991b1b, #dc2626);' : ($model->kategori == 'Makan' ? 'background: linear-gradient(135deg, #d97706, #f59e0b);' : '') ?>">
    <h2>
        <?php if ($model->kategori == 'MBG'): ?>
            <span class="badge badge-light text-danger mr-2" style="font-size: 15px; vertical-align: middle;">
                <i class="fas fa-apple-alt mr-1"></i> MBG FORMAL
            </span>
            <?= Html::encode($model->nama_sesi) ?>
            <span class="badge badge-warning text-dark ml-2" style="font-size: 14px; vertical-align: middle;">
                <i class="fas fa-school mr-1"></i> Unit: <?= $model->unit ? Html::encode($model->unit->nama_unit) : 'Semua Siswa' ?>
            </span>
            <span class="badge badge-dark text-white ml-2" style="font-size: 14px; vertical-align: middle; background: rgba(0,0,0,0.35);">
                <i class="fas fa-shield-alt mr-1"></i> Maks 1x Sehari
            </span>
        <?php else: ?>
            [ <?= Html::encode($model->kategori) ?> ] - <?= Html::encode($model->nama_sesi) ?>
            <?php if ($model->kategori == 'Makan' && $model->dapur): ?>
                <span class="badge badge-light text-dark ml-2" style="font-size: 14px; vertical-align: middle;">
                    <i class="fas fa-utensils text-warning mr-1"></i> Dapur: <?= Html::encode($model->dapur->nama_dapur) ?>
                </span>
            <?php elseif (!empty($model->komplek_target)): ?>
                <span class="badge badge-warning text-dark ml-2" style="font-size: 14px; vertical-align: middle;">
                    <i class="fas fa-map-marker-alt mr-1"></i> <?= Html::encode($model->komplek_target) ?>
                </span>
            <?php endif; ?>
            <?php if ($model->kategori == 'Makan'): ?>
                <span class="badge badge-light text-dark ml-2" style="font-size: 14px; vertical-align: middle;">
                    <i class="fas fa-utensils mr-1"></i> 1x per Sesi
                </span>
            <?php endif; ?>
        <?php endif; ?>
    </h2>
    <a href="<?= Url::to(['index']) ?>" class="btn btn-danger btn-tutup">X TUTUP SCANNER</a>
</div>

<div class="scan-container">
    <!-- BAGIAN KIRI: SCANNER ALAT / KAMERA -->
    <div class="camera-section">
        <h3 style="color: white; margin-bottom: 10px;">Gunakan Barcode Scanner</h3>
        <p style="color: #aaa; margin-bottom: 20px; text-align: center;">Klik kotak di bawah, lalu tembak barcode <br>(atau ketik lalu tekan Enter)</p>
        
        <input type="text" id="gun-input" placeholder="Arahkan kursor ke sini..." autofocus autocomplete="off">
        
        <hr style="border-color: #444; width: 80%; margin: 20px 0;">
        
        <h3 style="color: white;">Atau Gunakan Kamera HP</h3>
        <div id="reader"></div>
        <button id="btn-kamera" class="btn btn-info btn-lg mt-3"><i class="fas fa-camera"></i> Aktifkan Kamera</button>
    </div>

    <!-- BAGIAN KANAN: HASIL SCAN -->
    <div class="result-section">
        <img id="res-foto" src="https://ui-avatars.com/api/?name=Santri&background=random&size=256" class="foto-raksasa" alt="Menunggu Scan...">
        <h1 id="res-nama" class="santri-nama">MENUNGGU SCAN...</h1>
        <p id="res-info" class="santri-info">Siapkan kartu santri Anda</p>
        <div id="res-msg" class="status-msg" style="display:none;"></div>
    </div>
</div>

<script>
    const ajaxUrl = '<?= Url::to(['sesi-absensi/proses-scan']) ?>';
    const csrfToken = '<?= Yii::$app->request->csrfToken ?>';
    const sesiId = <?= $model->id ?>;
    const isSesiMbg = <?= ($model->kategori == 'MBG') ? 'true' : 'false' ?>;
    
    // Suara Beep
    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    function playBeep(type) {
        if(audioCtx.state === 'suspended') { audioCtx.resume(); }
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();
        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);
        
        if(type === 'success') {
            oscillator.type = 'sine'; oscillator.frequency.value = 800;
            gainNode.gain.setValueAtTime(1, audioCtx.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.3);
            oscillator.start(audioCtx.currentTime); oscillator.stop(audioCtx.currentTime + 0.3);
        } else if (type === 'error') {
            oscillator.type = 'sawtooth'; oscillator.frequency.value = 150;
            gainNode.gain.setValueAtTime(1, audioCtx.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.5);
            oscillator.start(audioCtx.currentTime); oscillator.stop(audioCtx.currentTime + 0.5);
        } else {
            oscillator.type = 'square'; oscillator.frequency.value = 400;
            gainNode.gain.setValueAtTime(0.5, audioCtx.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.3);
            oscillator.start(audioCtx.currentTime); oscillator.stop(audioCtx.currentTime + 0.3);
        }
    }

    function prosesBarcode(barcode) {
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: { barcode: barcode, sesi_id: sesiId, '_csrf-backend': csrfToken },
            success: function(response) {
                const imgEl = document.getElementById('res-foto');
                const namaEl = document.getElementById('res-nama');
                const infoEl = document.getElementById('res-info');
                const msgEl = document.getElementById('res-msg');

                msgEl.style.display = 'block';
                msgEl.className = 'status-msg msg-' + response.status_suara;
                msgEl.innerText = response.message;
                
                playBeep(response.status_suara);

                if (response.santri) {
                    namaEl.innerText = response.santri.nama + (response.success ? '' : ' ❌');
                    
                    let parts = [];
                    if (response.santri.nis) parts.push('NIS: ' + response.santri.nis);
                    if (response.santri.unit && response.santri.unit !== '-') parts.push('Unit: ' + response.santri.unit);
                    if (response.santri.kelas && response.santri.kelas !== '-') parts.push('Kelas: ' + response.santri.kelas);
                    
                    if (!isSesiMbg && response.santri.dapur && response.santri.dapur !== '-') {
                        parts.push('Dapur: ' + response.santri.dapur);
                    } else if (!isSesiMbg && response.santri.komplek && response.santri.komplek !== '-') {
                        parts.push('Komplek: ' + response.santri.komplek);
                    }
                    infoEl.innerText = parts.join(' | ');

                    imgEl.src = response.santri.foto ? response.santri.foto : 'https://ui-avatars.com/api/?name='+encodeURI(response.santri.nama)+'&background=random&size=256';
                    imgEl.className = 'foto-raksasa foto-' + (response.status_suara || (response.success ? 'success' : 'error'));
                } else {
                    namaEl.innerText = 'AKSES DITOLAK';
                    infoEl.innerText = 'Santri / Barcode tidak terdaftar';
                    imgEl.src = 'https://ui-avatars.com/api/?name=X&background=dc3545&color=fff&size=256';
                    imgEl.className = 'foto-raksasa foto-error';
                }

                // Fokus kembali ke input setelah proses selesai
                document.getElementById('gun-input').value = '';
                document.getElementById('gun-input').focus();
            },
            error: function(xhr) {
                alert('Gagal terhubung ke server! Coba lagi.');
                document.getElementById('gun-input').value = '';
                document.getElementById('gun-input').focus();
            }
        });
    }

    const gunInput = document.getElementById('gun-input');
    
    // Pastikan klik di mana saja mengembalikan fokus ke input
    document.addEventListener('click', function(e) { 
        if(e.target.id !== 'btn-kamera' && !e.target.closest('#reader') && e.target.id !== 'gun-input') {
            gunInput.focus(); 
        }
    });

    gunInput.addEventListener('keypress', function(e) {
        if(e.key === 'Enter') {
            e.preventDefault();
            const val = this.value.trim();
            if(val !== '') {
                if(audioCtx.state === 'suspended') { audioCtx.resume(); }
                prosesBarcode(val);
            }
        }
    });

    let html5QrcodeScanner = null;
    document.getElementById('btn-kamera').addEventListener('click', function() {
        this.style.display = 'none'; 
        if(audioCtx.state === 'suspended') { audioCtx.resume(); } 
        
        html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: {width: 250, height: 250} }, false);
        html5QrcodeScanner.render(function onScanSuccess(decodedText) {
            html5QrcodeScanner.pause();
            document.getElementById('gun-input').value = decodedText; 
            prosesBarcode(decodedText);
            
            setTimeout(function() {
                html5QrcodeScanner.resume();
            }, 3000); 
        });
    });
</script>