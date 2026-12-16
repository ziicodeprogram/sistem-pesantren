<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\PeriodeLibur $model */

$this->title = 'Scanner Check-Out Kepulangan Liburan: ' . $model->nama_libur;
$stats = $model->getStats();
?>

<div class="container-fluid py-4 min-vh-100 bg-light">
    <!-- Header Bar -->
    <div class="row mb-3 align-items-center">
        <div class="col-md-7">
            <div class="d-flex align-items-center gap-3">
                <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', ['absensi', 'id' => $model->id], ['class' => 'btn btn-outline-dark fw-bold']) ?>
                <div>
                    <span class="badge bg-success text-white px-2 py-1"><i class="fas fa-barcode me-1"></i>POS CHECK-OUT KEPULANGAN</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= Html::encode($model->nama_libur) ?></h3>
                    <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i>Batas Kembali ke Pondok: <b><?= date('d M Y', strtotime($model->tanggal_selesai)) ?></b></small>
                </div>
            </div>
        </div>
        <div class="col-md-5 text-md-end mt-2 mt-md-0">
            <div class="d-inline-flex gap-2">
                <div class="badge bg-white text-dark border p-2 shadow-sm fs-6">
                    Sudah Pulang: <b class="text-success" id="stat-sudah-pulang"><?= $stats['sudah_pulang'] ?></b> / <span id="stat-total"><?= $stats['total_santri'] ?></span>
                </div>
                <div class="badge bg-white text-dark border p-2 shadow-sm fs-6">
                    Di Pondok: <b class="text-warning" id="stat-belum-pulang"><?= $stats['belum_pulang'] ?></b>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Input & Scanner Area -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-success text-white py-3 rounded-top-4">
                    <h5 class="fw-bold mb-0"><i class="fas fa-qrcode me-2"></i>Scan Kartu Santri / Barcode / NIS</h5>
                </div>
                <div class="card-body p-4">
                    <!-- Scanner Barcode Input -->
                    <form id="form-scan-pulang" onsubmit="return false;" class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <label class="form-label fw-bold text-dark fs-5 mb-0">Arahkan Scanner atau Masukkan Barcode / NIS:</label>
                            <button type="button" id="btn-toggle-camera" class="btn btn-outline-success btn-sm fw-bold rounded-pill px-3">
                                <i class="fas fa-camera me-1"></i> Scan Kamera HP
                            </button>
                        </div>
                        <div class="input-group input-group-lg shadow-sm mb-3">
                            <span class="input-group-text bg-success text-white"><i class="fas fa-barcode fa-lg"></i></span>
                            <input type="text" id="input-barcode" class="form-control form-control-lg fw-bold text-center fs-3" 
                                   placeholder="Tempel Kartu / Ketik NIS & Tekan Enter..." autofocus autocomplete="off">
                            <button class="btn btn-success fw-bold px-4" type="button" id="btn-submit-scan">
                                <i class="fas fa-check-circle me-1"></i> PROSES
                            </button>
                        </div>
                    </form>

                    <!-- Area Kamera QR Opsional (Smartphone / Tablet) -->
                    <div id="qr-reader-wrap" class="mb-3 p-2 bg-dark rounded-3 text-center" style="display:none;">
                        <div id="qr-reader" style="width:100%; max-width:360px; margin:0 auto;"></div>
                        <button type="button" id="btn-stop-camera" class="btn btn-sm btn-outline-light mt-2 rounded-pill px-3">
                            <i class="fas fa-times me-1"></i> Tutup Kamera
                        </button>
                    </div>

                    <!-- Opsi Tambahan Penjemput (Opsional) -->
                    <div class="card bg-light border-0 p-3 mb-3 rounded-3">
                        <h6 class="fw-bold text-dark mb-2"><i class="fas fa-user-friends text-secondary me-1"></i>Info Penjemput (Opsional / Default Data Wali):</h6>
                        <div class="row g-2">
                            <div class="col-md-5">
                                <input type="text" id="opt-penjemput-nama" class="form-control form-control-sm" placeholder="Nama Penjemput (Jika Beda)">
                            </div>
                            <div class="col-md-4">
                                <input type="text" id="opt-penjemput-kontak" class="form-control form-control-sm" placeholder="No. WA Penjemput">
                            </div>
                            <div class="col-md-3">
                                <select id="opt-penjemput-hubungan" class="form-select form-select-sm">
                                    <option value="Wali / Orang Tua">Wali / Ortu</option>
                                    <option value="Saudara / Keluarga">Keluarga</option>
                                    <option value="Rombongan Bus">Bus Pondok</option>
                                    <option value="Mandiri">Mandiri</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Live Message Box -->
                    <div id="live-alert" class="alert d-none rounded-3 py-3" role="alert"></div>

                    <!-- Petunjuk Penggunaan -->
                    <div class="alert alert-secondary py-2 small mb-0">
                        <i class="fas fa-lightbulb text-warning me-1"></i> <b>Tips:</b> Hubungkan alat barcode scanner USB atau ketikkan NIS santri lalu tekan <code>ENTER</code>. Scanner akan otomatis memproses tanpa harus menekan tombol.
                    </div>
                </div>
            </div>
        </div>

        <!-- Result / Live Santri Card -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white" id="card-result-container">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-id-badge text-primary me-2"></i>Hasil Scan Terakhir</h5>
                </div>
                <div class="card-body p-4 d-flex flex-column align-items-center justify-content-center text-center" id="card-content-empty">
                    <div class="p-5">
                        <i class="fas fa-id-card-alt fa-5x text-secondary opacity-25 mb-3"></i>
                        <h5 class="text-muted fw-bold">Menunggu Scan Kartu Santri</h5>
                        <p class="text-muted small mb-0">Data santri yang di-checkout akan langsung muncul di sini lengkap dengan info penjemput dan tombol kirim WhatsApp ke wali santri.</p>
                    </div>
                </div>

                <div class="card-body p-4 d-none" id="card-content-santri">
                    <div class="row align-items-center">
                        <div class="col-md-4 text-center mb-3 mb-md-0">
                            <div class="rounded-circle overflow-hidden border border-3 border-success mx-auto shadow-sm" style="width: 130px; height: 130px;">
                                <img id="res-foto" src="" alt="Foto Santri" class="w-100 h-100" style="object-fit: cover;">
                            </div>
                            <span class="badge bg-success text-white px-3 py-2 mt-2 shadow-sm fs-7">
                                <i class="fas fa-check-circle me-1"></i> CHECK-OUT SUKSES
                            </span>
                        </div>
                        <div class="col-md-8 text-start">
                            <h3 class="fw-bold text-dark mb-1" id="res-nama">-</h3>
                            <div class="text-muted mb-2">
                                <span class="badge bg-light text-dark border me-1">NIS: <span id="res-nis">-</span></span>
                                <span class="badge bg-primary text-white" id="res-unit">-</span>
                            </div>

                            <ul class="list-group list-group-flush small mb-3">
                                <li class="list-group-item px-0 py-1 bg-transparent">
                                    <i class="fas fa-door-open text-muted me-2"></i><b>Kelas:</b> <span id="res-kelas">-</span>
                                </li>
                                <li class="list-group-item px-0 py-1 bg-transparent">
                                    <i class="fas fa-hotel text-muted me-2"></i><b>Asrama / Kamar:</b> <span id="res-komplek">-</span> / <span id="res-kamar">-</span>
                                </li>
                                <li class="list-group-item px-0 py-1 bg-transparent">
                                    <i class="fas fa-user-friends text-muted me-2"></i><b>Wali / Penjemput:</b> <span id="res-wali">-</span> (<span id="res-hubungan">-</span>)
                                </li>
                                <li class="list-group-item px-0 py-1 bg-transparent">
                                    <i class="fas fa-clock text-muted me-2"></i><b>Waktu Check-Out:</b> <span id="res-waktu">-</span>
                                </li>
                            </ul>

                            <div class="d-flex gap-2">
                                <a id="btn-wa-pulang" href="#" target="_blank" class="btn btn-success fw-bold shadow-sm">
                                    <i class="fab fa-whatsapp me-1"></i> Kirim WA Konfirmasi ke Wali
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBarcode = document.getElementById('input-barcode');
    const btnSubmit = document.getElementById('btn-submit-scan');
    const liveAlert = document.getElementById('live-alert');
    const cardEmpty = document.getElementById('card-content-empty');
    const cardSantri = document.getElementById('card-content-santri');
    const btnWa = document.getElementById('btn-wa-pulang');

    const periodeId = <?= (int)$model->id ?>;
    const processUrl = <?= \yii\helpers\Json::encode(Url::to(['proses-scan-pulang'])) ?>;
    const csrfParam = <?= \yii\helpers\Json::encode(Yii::$app->request->csrfParam) ?>;
    const csrfToken = <?= \yii\helpers\Json::encode(Yii::$app->request->csrfToken) ?>;

    // Audio Chimes
    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    function playBeep(isSuccess) {
        if (audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);

        if (isSuccess) {
            osc.frequency.setValueAtTime(587.33, audioCtx.currentTime); // D5
            osc.frequency.setValueAtTime(880.00, audioCtx.currentTime + 0.1); // A5
            gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.35);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.35);
        } else {
            osc.frequency.setValueAtTime(220, audioCtx.currentTime);
            gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.3);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.3);
        }
    }

    function prosesScan() {
        const barcodeVal = inputBarcode.value.trim();
        if (!barcodeVal) return;

        const penjemputNama = document.getElementById('opt-penjemput-nama').value.trim();
        const penjemputKontak = document.getElementById('opt-penjemput-kontak').value.trim();
        const penjemputHubungan = document.getElementById('opt-penjemput-hubungan').value;

        inputBarcode.disabled = true;
        btnSubmit.disabled = true;

        const postData = {
            barcode: barcodeVal,
            periode_id: periodeId,
            penjemput_nama: penjemputNama,
            penjemput_kontak: penjemputKontak,
            penjemput_hubungan: penjemputHubungan
        };
        postData[csrfParam] = (typeof yii !== 'undefined' && yii.getCsrfToken) ? yii.getCsrfToken() : csrfToken;

        $.ajax({
            url: processUrl,
            type: 'POST',
            dataType: 'json',
            data: postData,
            success: function(resp) {
                inputBarcode.disabled = false;
                btnSubmit.disabled = false;
                inputBarcode.value = '';
                inputBarcode.focus();

                liveAlert.classList.remove('d-none', 'alert-success', 'alert-warning', 'alert-danger');

                if (resp.success) {
                    playBeep(true);
                    liveAlert.classList.add('alert-success');
                    liveAlert.innerHTML = '<i class="fas fa-check-circle me-1"></i> ';
                    liveAlert.appendChild(document.createTextNode(String(resp.message || '')));

                    // Update stats
                    if (resp.stats) {
                        $('#stat-sudah-pulang').text(resp.stats.sudah_pulang);
                        $('#stat-belum-pulang').text(resp.stats.belum_pulang);
                    }

                    // Tampilkan card santri
                    if (resp.santri) {
                        renderSantriCard(resp.santri);
                    }
                } else {
                    playBeep(false);
                    liveAlert.classList.add(resp.status_suara === 'warning' ? 'alert-warning' : 'alert-danger');
                    liveAlert.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> ';
                    liveAlert.appendChild(document.createTextNode(String(resp.message || '')));

                    if (resp.santri) {
                        renderSantriCard(resp.santri);
                    }
                }
            },
            error: function() {
                inputBarcode.disabled = false;
                btnSubmit.disabled = false;
                inputBarcode.focus();
                playBeep(false);
                liveAlert.classList.remove('d-none', 'alert-success', 'alert-warning');
                liveAlert.classList.add('alert-danger');
                liveAlert.innerHTML = '<i class="fas fa-wifi me-1"></i> Gagal menghubungi server. Silakan coba lagi.';
            }
        });
    }

    function renderSantriCard(santri) {
        cardEmpty.classList.add('d-none');
        cardSantri.classList.remove('d-none');

        $('#res-nama').text(santri.nama);
        $('#res-nis').text(santri.nis);
        $('#res-unit').text(santri.unit);
        $('#res-kelas').text(santri.kelas);
        $('#res-komplek').text(santri.komplek);
        $('#res-kamar').text(santri.kamar);
        $('#res-wali').text(santri.wali);
        $('#res-hubungan').text(santri.hubungan);
        $('#res-waktu').text(santri.waktu_pulang);

        const defaultFoto = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(santri.nama) + '&background=198754&color=fff&size=128';
        $('#res-foto').attr('src', santri.foto ? santri.foto : defaultFoto);

        if (santri.url_wa_pulang && santri.url_wa_pulang !== '#') {
            btnWa.classList.remove('d-none');
            btnWa.setAttribute('href', santri.url_wa_pulang);
        } else {
            btnWa.classList.add('d-none');
        }
    }

    btnSubmit.addEventListener('click', prosesScan);
    inputBarcode.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            prosesScan();
        }
    });

    // Kamera QR Opsional (Smartphone / Tablet) — tanpa focus-hijack setInterval
    let html5Qr = null;
    let lastCamCode = '';
    let lastCamAt = 0;
    const qrWrap = document.getElementById('qr-reader-wrap');
    const btnToggleCam = document.getElementById('btn-toggle-camera');
    const btnStopCam = document.getElementById('btn-stop-camera');

    function stopCamera() {
        if (html5Qr) {
            html5Qr.stop().catch(function() {}).finally(function() {
                html5Qr.clear();
                html5Qr = null;
                if (qrWrap) qrWrap.style.display = 'none';
            });
        } else if (qrWrap) {
            qrWrap.style.display = 'none';
        }
    }

    function startCamera() {
        if (!qrWrap) return;
        qrWrap.style.display = 'block';
        html5Qr = new Html5Qrcode('qr-reader');
        html5Qr.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            function(decodedText) {
                const now = Date.now();
                if (decodedText === lastCamCode && (now - lastCamAt) < 2500) return;
                lastCamCode = decodedText;
                lastCamAt = now;
                inputBarcode.value = decodedText;
                prosesScan();
            },
            function() {}
        ).catch(function() {
            qrWrap.style.display = 'none';
            liveAlert.classList.remove('d-none', 'alert-success', 'alert-danger');
            liveAlert.classList.add('alert-warning');
            liveAlert.textContent = 'Kamera tidak tersedia atau izin ditolak. Silakan gunakan scanner USB atau ketik NIS manual.';
        });
    }

    if (btnToggleCam) {
        btnToggleCam.addEventListener('click', function() {
            if (html5Qr) { stopCamera(); return; }
            if (typeof Html5Qrcode !== 'undefined') { startCamera(); return; }
            const s = document.createElement('script');
            s.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
            s.onload = startCamera;
            s.onerror = function() {
                liveAlert.classList.remove('d-none', 'alert-success', 'alert-warning');
                liveAlert.classList.add('alert-danger');
                liveAlert.textContent = 'Gagal memuat modul kamera QR. Periksa koneksi internet Anda.';
            };
            document.head.appendChild(s);
        });
    }
    if (btnStopCam) {
        btnStopCam.addEventListener('click', stopCamera);
    }
});
</script>
