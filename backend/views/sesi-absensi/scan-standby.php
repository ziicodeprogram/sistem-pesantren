<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\YiiAsset;

// File scanner resmi aplikasi adalah scan-kelas, alihkan ke sesi-absensi/index jika file ini terpanggil
if (isset(Yii::$app->response)) {
    Yii::$app->response->redirect(['sesi-absensi/index'])->send();
    exit;
}

YiiAsset::register($this);

$this->title = 'Terminal Absensi - Komplek ' . $lokasi;
$this->registerJsFile('https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js', ['position' => \yii\web\View::POS_HEAD]);
?>

<style>
    /* =========================================================
       TEMA ADMINLTE KELAS KAKAP (TERANG, BERSIH, MINIMALIS)
       ========================================================= */
    /* Sembunyikan sidebar dan navbar agar fokus, tapi biarkan background dasarnya */
    .main-header, .main-sidebar, .main-footer { display: none !important; }
    .content-wrapper, .login-page { margin-left: 0 !important; background-color: #f4f6f9 !important; }
    
    body { background-color: #f4f6f9 !important; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; font-family: 'Source Sans Pro', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; overflow: hidden; }

    /* CARD KHAS ADMINLTE DITENGAH LAYAR */
    .terminal-card {
        background: #ffffff;
        border-top: 4px solid #007bff; /* Garis biru khas AdminLTE */
        border-radius: 0.25rem;
        box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
        width: 100%;
        max-width: 450px;
        min-height: 250px;
        padding: 40px 20px;
        text-align: center;
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }

    /* TOMBOL KECIL ADMINLTE (STYLE BTN-DEFAULT) */
    .btn-pojok { position: absolute; top: 10px; font-size: 12px; padding: 4px 10px; background-color: #f8f9fa; border: 1px solid #ddd; color: #444; border-radius: 4px; text-decoration: none; cursor: pointer; transition: 0.2s; }
    .btn-pojok:hover { background-color: #e2e6ea; color: #333; }
    #btn-keluar { right: 10px; color: #dc3545; border-color: #dc3545; background: transparent; }
    #btn-keluar:hover { background: #dc3545; color: white; }
    #btn-kamera { left: 10px; }

    /* TEKS STANDBY */
    .teks-tunggu { color: #6c757d; font-size: 18px; font-weight: 600; letter-spacing: 1px; }
    .teks-lokasi { color: #adb5bd; font-size: 14px; margin-top: 5px; }

    /* INPUT BARCODE GHOIB */
    #gun-input { position: absolute; top: -999px; left: -999px; opacity: 0; }

    /* HASIL SCAN (MUNCUL MENGGANTIKAN TEKS STANDBY) */
    #hasil-scan { display: none; flex-direction: column; align-items: center; animation: fadeIn 0.3s ease; }
    .foto-bulat { width: 140px; height: 140px; object-fit: cover; border-radius: 50%; border: 4px solid #dee2e6; margin-bottom: 15px; box-shadow: 0 3px 6px rgba(0,0,0,.16); }
    .nama-santri { font-size: 24px; font-weight: 700; color: #343a40; margin: 0 0 5px 0; }
    
    /* BADGE STATUS WARNA-WARNI ADMINLTE */
    .status-msg { font-size: 13px; padding: 5px 15px; border-radius: 20px; font-weight: 600; }
    .msg-success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; }
    .msg-error { color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; }
    .msg-warning { color: #856404; background-color: #fff3cd; border: 1px solid #ffeeba; }

    /* WADAH KAMERA (JIKA DIAKTIFKAN) */
    #reader { width: 100%; border-radius: 5px; overflow: hidden; display: none; border: 1px solid #ced4da; margin-top: 15px; }

    @keyframes fadeIn { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
</style>

<div class="terminal-card">
    <!-- Tombol Pojok -->
    <a href="<?= Url::to(['/site/index']) ?>" id="btn-keluar" class="btn-pojok"><i class="fas fa-times"></i> Tutup</a>
    <button id="btn-kamera" class="btn-pojok"><i class="fas fa-camera"></i> Kamera</button>

    <!-- AREA KOSONG: MENUNGGU SCAN -->
    <div id="wraper-tunggu">
        <div class="teks-tunggu"><i class="fas fa-barcode"></i> Terminal Siap</div>
        <div class="teks-lokasi">Komplek <?= Html::encode($lokasi) ?></div>
    </div>

    <!-- AREA HASIL: MUNCUL SAAT DI-SCAN -->
    <div id="hasil-scan">
        <img id="res-foto" src="" class="foto-bulat">
        <h3 id="res-nama" class="nama-santri">Nama Santri</h3>
        <div id="res-msg" class="status-msg">Status Hadir</div>
    </div>

    <!-- KAMERA -->
    <div id="reader"></div>
</div>

<!-- INPUT GHOIB PENANGKAP BARCODE -->
<input type="text" id="gun-input" autofocus autocomplete="off">

<script>
    const ajaxUrl = '<?= Url::to(['sesi-absensi/proses-standby']) ?>';
    const csrfToken = '<?= Yii::$app->request->csrfToken ?>';
    const lokasiTerminal = <?= \yii\helpers\Json::htmlEncode($lokasi) ?>;
    let resetTimer; // Timer untuk membersihkan layar otomatis
    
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

    // Fungsi membersihkan layar kembali ke awal
    function kembalikanKeStandby() {
        document.getElementById('hasil-scan').style.display = 'none';
        document.getElementById('wraper-tunggu').style.display = 'block';
        document.getElementById('gun-input').focus();
    }

    // Fungsi Utama Tembak ke Server
    function prosesBarcode(barcode) {
        clearTimeout(resetTimer); // Batalkan timer lama jika scan beruntun

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: { barcode: barcode, lokasi: lokasiTerminal, '_csrf-backend': csrfToken },
            success: function(response) {
                const imgEl = document.getElementById('res-foto');
                const namaEl = document.getElementById('res-nama');
                const msgEl = document.getElementById('res-msg');

                // Transisi Tampilan
                document.getElementById('wraper-tunggu').style.display = 'none';
                document.getElementById('hasil-scan').style.display = 'flex';

                msgEl.className = 'status-msg msg-' + response.status_suara;
                msgEl.innerText = response.message;
                
                playBeep(response.status_suara);

                if(response.success || response.status_suara === 'warning') {
                    namaEl.innerText = response.santri.nama;
                    imgEl.src = response.santri.foto ? response.santri.foto : 'https://ui-avatars.com/api/?name='+encodeURI(response.santri.nama)+'&background=007bff&color=fff&size=256';
                    
                    // Warna garis pinggir foto sesuai status
                    if(response.status_suara === 'warning') { imgEl.style.borderColor = '#ffc107'; } 
                    else { imgEl.style.borderColor = '#28a745'; }
                } else {
                    namaEl.innerText = 'DITOLAK';
                    imgEl.src = 'https://ui-avatars.com/api/?name=X&background=dc3545&color=fff&size=256';
                    imgEl.style.borderColor = '#dc3545';
                }

                document.getElementById('gun-input').value = '';
                document.getElementById('gun-input').focus();

                // Hitung mundur 3 detik, lalu bersihkan layar
                resetTimer = setTimeout(kembalikanKeStandby, 3000);
            },
            // ... (kode success ada di atas ini) ...
            error: function(xhr, status, error) {
                // FIX: Memunculkan Peringatan Merah jika terjadi Server Error 
                document.getElementById('wraper-tunggu').style.display = 'none';
                document.getElementById('hasil-scan').style.display = 'flex';

                const msgEl = document.getElementById('res-msg');
                msgEl.className = 'status-msg msg-error';
                msgEl.innerText = 'SERVER MENOLAK / EROR (' + xhr.status + ')';

                document.getElementById('res-nama').innerText = 'GAGAL MEMPROSES';
                document.getElementById('res-foto').src = 'https://ui-avatars.com/api/?name=X&background=dc3545&color=fff&size=256';
                document.getElementById('res-foto').style.borderColor = '#dc3545';

                playBeep('error'); // Bunyikan alarm panjang

                document.getElementById('gun-input').value = '';
                document.getElementById('gun-input').focus();
                resetTimer = setTimeout(kembalikanKeStandby, 3500);
            }
        });
    }

    // Paksa fokus ke input tak terlihat di mana pun layar diklik
    const gunInput = document.getElementById('gun-input');
    document.addEventListener('click', function(e) { 
        if(e.target.id !== 'btn-kamera' && e.target.id !== 'btn-keluar') { 
            gunInput.focus(); 
        }
    });

    // Dengarkan ketikan barcode (atau alat Gun Scanner)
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

    // Tombol Kamera Darurat
    let html5QrcodeScanner = null;
    document.getElementById('btn-kamera').addEventListener('click', function() {
        const readerDiv = document.getElementById('reader');
        if(readerDiv.style.display === 'block') {
            readerDiv.style.display = 'none';
            if(html5QrcodeScanner) { html5QrcodeScanner.clear(); }
        } else {
            readerDiv.style.display = 'block';
            if(audioCtx.state === 'suspended') { audioCtx.resume(); } 
            html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: {width: 200, height: 200} }, false);
            html5QrcodeScanner.render(function onScanSuccess(decodedText) {
                html5QrcodeScanner.pause();
                prosesBarcode(decodedText);
                setTimeout(function() { html5QrcodeScanner.resume(); }, 3500); 
            });
        }
    });
</script>