<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\PeriodeLibur $model */

$this->title = 'Scanner Check-In Kedatangan Liburan: ' . $model->nama_libur;
$stats = $model->getStats();
?>

<div class="container-fluid py-4 min-vh-100 bg-light">
    <!-- Header Bar -->
    <div class="row mb-3 align-items-center">
        <div class="col-md-7">
            <div class="d-flex align-items-center gap-3">
                <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', ['absensi', 'id' => $model->id], ['class' => 'btn btn-outline-dark fw-bold']) ?>
                <div>
                    <span class="badge bg-primary text-white px-2 py-1"><i class="fas fa-qrcode me-1"></i>POS CHECK-IN KEDATANGAN KEMBALI</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= Html::encode($model->nama_libur) ?></h3>
                    <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i>Batas Kembali ke Pondok: <b><?= date('d M Y', strtotime($model->tanggal_selesai)) ?></b></small>
                </div>
            </div>
        </div>
        <div class="col-md-5 text-md-end mt-2 mt-md-0">
            <div class="d-inline-flex gap-2">
                <div class="badge bg-white text-dark border p-2 shadow-sm fs-6">
                    Tiba di Pondok: <b class="text-primary" id="stat-sudah-kembali"><?= $stats['sudah_kembali'] ?></b> / <span id="stat-sudah-pulang"><?= $stats['sudah_pulang'] ?></span>
                </div>
                <div class="badge bg-white text-dark border p-2 shadow-sm fs-6">
                    Masih di Rumah: <b class="text-danger" id="stat-belum-kembali"><?= $stats['belum_kembali'] ?></b>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Input & Scanner Area -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-primary text-white py-3 rounded-top-4">
                    <h5 class="fw-bold mb-0"><i class="fas fa-qrcode me-2"></i>Scan Kartu Santri / Barcode / NIS (Arus Balik)</h5>
                </div>
                <div class="card-body p-4">
                    <!-- Scanner Barcode Input -->
                    <form id="form-scan-kembali" onsubmit="return false;" class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <label class="form-label fw-bold text-dark fs-5 mb-0">Arahkan Scanner atau Masukkan Barcode / NIS:</label>
                            <button type="button" id="btn-toggle-camera" class="btn btn-outline-primary btn-sm fw-bold rounded-pill px-3">
                                <i class="fas fa-camera me-1"></i> Scan Kamera HP
                            </button>
                        </div>
                        <div class="input-group input-group-lg shadow-sm mb-3">
                            <span class="input-group-text bg-primary text-white"><i class="fas fa-barcode fa-lg"></i></span>
                            <input type="text" id="input-barcode" class="form-control form-control-lg fw-bold text-center fs-3" 
                                   placeholder="Tempel Kartu / Ketik NIS & Tekan Enter..." autofocus autocomplete="off">
                            <button class="btn btn-primary fw-bold px-4" type="button" id="btn-submit-scan">
                                <i class="fas fa-check-circle me-1"></i> CHECK-IN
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

                    <!-- Opsi Keterangan Tambahan -->
                    <div class="card bg-light border-0 p-3 mb-3 rounded-3">
                        <label class="form-label fw-bold text-dark mb-1"><i class="fas fa-comment-alt text-secondary me-1"></i>Catatan Kedatangan (Opsional):</label>
                        <input type="text" id="opt-keterangan" class="form-control form-control-sm" placeholder="Contoh: Barang bawaan lengkap, kondisi sehat, diantar orang tua...">
                    </div>

                    <!-- Live Message Box -->
                    <div id="live-alert" class="alert d-none rounded-3 py-3" role="alert"></div>

                    <!-- Petunjuk Penggunaan -->
                    <div class="alert alert-secondary py-2 small mb-0">
                        <i class="fas fa-info-circle text-primary me-1"></i> Sistem otomatis mendeteksi apakah santri tiba <b>Tepat Waktu</b> atau <b>Terlambat</b> berdasarkan batas akhir libur (<b><?= date('d M Y', strtotime($model->tanggal_selesai)) ?></b>).
                    </div>
                </div>
            </div>
        </div>

        <!-- Result / Live Santri Card -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white" id="card-result-container">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-id-badge text-success me-2"></i>Hasil Check-In Terakhir</h5>
                </div>
                <div class="card-body p-4 d-flex flex-column align-items-center justify-content-center text-center" id="card-content-empty">
                    <div class="p-5">
                        <i class="fas fa-door-open fa-5x text-secondary opacity-25 mb-3"></i>
                        <h5 class="text-muted fw-bold">Menunggu Scan Santri Tiba di Pondok</h5>
                        <p class="text-muted small mb-0">Santri yang baru tiba dan melakukan scan akan langsung diverifikasi dan status kedatangannya dicatat di sistem.</p>
                    </div>
                </div>

                <div class="card-body p-4 d-none" id="card-content-santri">
                    <div class="row align-items-center">
                        <div class="col-md-4 text-center mb-3 mb-md-0">
                            <div class="rounded-circle overflow-hidden border border-3 border-primary mx-auto shadow-sm" style="width: 130px; height: 130px;">
                                <img id="res-foto" src="" alt="Foto Santri" class="w-100 h-100" style="object-fit: cover;">
                            </div>
                            <div id="res-badge-status" class="mt-2"></div>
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
                                    <i class="fas fa-clock text-muted me-2"></i><b>Waktu Check-In:</b> <span id="res-waktu">-</span>
                                </li>
                            </ul>

                            <div class="d-flex gap-2">
                                <a id="btn-wa-kembali" href="#" target="_blank" class="btn btn-primary fw-bold shadow-sm">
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
    const btnWa = document.getElementById('btn-wa-kembali');

    const periodeId = <?= (int)$model->id ?>;
    const processUrl = <?= \yii\helpers\Json::encode(Url::to(['proses-scan-kembali'])) ?>;
    const csrfParam = <?= \yii\helpers\Json::encode(Yii::$app->request->csrfParam) ?>;
    const csrfToken = <?= \yii\helpers\Json::encode(Yii::$app->request->csrfToken) ?>;

    // Audio Chimes
    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    function playBeep(type) {
        if (audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);

        if (type === 'success') {
            osc.frequency.setValueAtTime(523.25, audioCtx.currentTime); // C5
            osc.frequency.setValueAtTime(659.25, audioCtx.currentTime + 0.1); // E5
            osc.frequency.setValueAtTime(783.99, audioCtx.currentTime + 0.2); // G5
            gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.4);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.4);
        } else if (type === 'warning') {
            // chime for late
            osc.frequency.setValueAtTime(440, audioCtx.currentTime);
            osc.frequency.setValueAtTime(349.23, audioCtx.currentTime + 0.15);
            gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.35);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.35);
        } else {
            // error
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

        const keteranganVal = document.getElementById('opt-keterangan').value.trim();

        inputBarcode.disabled = true;
        btnSubmit.disabled = true;

        const postData = {
            barcode: barcodeVal,
            periode_id: periodeId,
            keterangan: keteranganVal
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
                    playBeep(resp.status_suara);
                    liveAlert.classList.add(resp.status_suara === 'warning' ? 'alert-warning' : 'alert-success');
                    liveAlert.innerHTML = '<i class="fas fa-check-circle me-1"></i> ';
                    liveAlert.appendChild(document.createTextNode(String(resp.message || '')));

                    // Update stats
                    if (resp.stats) {
                        $('#stat-sudah-kembali').text(resp.stats.sudah_kembali);
                        $('#stat-belum-kembali').text(resp.stats.belum_kembali);
                        $('#stat-sudah-pulang').text(resp.stats.sudah_pulang);
                    }

                    if (resp.santri) {
                        renderSantriCard(resp.santri);
                    }
                } else {
                    playBeep(resp.status_suara);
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
                playBeep('error');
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
        $('#res-waktu').text(santri.waktu_kembali);
        (function renderSafeStatusBadge(rawBadge) {
            var plainText = String(rawBadge || '').replace(/<[^>]*>/g, '').trim() || '-';
            var badgeClass = 'bg-secondary text-white';
            if (/terlambat/i.test(plainText)) badgeClass = 'bg-danger text-white';
            else if (/tepat waktu|tiba/i.test(plainText)) badgeClass = 'bg-primary text-white';
            else if (/masih di rumah/i.test(plainText)) badgeClass = 'bg-warning text-dark';
            var spanEl = document.createElement('span');
            spanEl.className = 'badge ' + badgeClass + ' px-2 py-1';
            spanEl.textContent = plainText;
            $('#res-badge-status').empty().append(spanEl);
        })(santri.status_kembali_badge);

        const defaultFoto = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(santri.nama) + '&background=0d6efd&color=fff&size=128';
        $('#res-foto').attr('src', santri.foto ? santri.foto : defaultFoto);

        if (santri.url_wa_kembali && santri.url_wa_kembali !== '#') {
            btnWa.classList.remove('d-none');
            btnWa.setAttribute('href', santri.url_wa_kembali);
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
