<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\YiiAsset;

YiiAsset::register($this);

$kategori = $model->kategori;
$labelKategori = 'Scanner Kelas';
$temaWarna = '#28a745';
$iconHeader = 'fa-qrcode';

if ($kategori == 'Makan') {
    $labelKategori = 'Scanner Dapur & Makan Santri';
    $temaWarna = '#d97706';
    $iconHeader = 'fa-utensils';
} elseif ($kategori == 'Jamaah') {
    $labelKategori = 'Scanner Shalat Berjamaah';
    $temaWarna = '#0284c7';
    $iconHeader = 'fa-mosque';
} elseif ($kategori == 'MBG') {
    $labelKategori = 'Scanner Makan Bergizi Gratis (MBG)';
    $temaWarna = '#dc2626';
    $iconHeader = 'fa-apple-alt';
} elseif ($kategori == 'Pesantren') {
    $labelKategori = 'Scanner Rutinan Asrama';
    $temaWarna = '#059669';
    $iconHeader = 'fa-book-reader';
}

$this->title = $labelKategori . ': ' . $model->nama_sesi;
$this->registerJsFile(Yii::getAlias('@web') . '/js/html5-qrcode.min.js', ['position' => \yii\web\View::POS_HEAD]);
?>

<style>
    /* =======================================================================
       1. MEMATIKAN SEMUA ELEMEN BAWAAN ADMINLTE
       ======================================================================= */
    .main-header, .main-sidebar, .main-footer, .login-logo, .register-logo { display: none !important; }
    body, html { overflow: hidden; background-color: #f4f6f9 !important; }

    /* =======================================================================
       2. BUNGKUSAN KIOSK SUPER LEBAR (MENUTUPI SELURUH LAYAR)
       ======================================================================= */
    .kiosk-wrapper {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: #f4f6f9;
        z-index: 999999;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
        overflow-y: auto;
    }

    /* Kotak Utama Scanner */
    .kiosk-container {
        width: 100%;
        max-width: 820px; 
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.12);
        border-top: 6px solid <?= $temaWarna ?>;
        display: flex;
        flex-direction: column;
    }

    /* =======================================================================
       3. DESAIN KOMPONEN (HEADER, BODY, FOOTER)
       ======================================================================= */
    .kiosk-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 18px 25px;
        border-bottom: 1px solid #edf2f7;
    }

    .kiosk-header-title { display: flex; align-items: center; gap: 12px; }
    
    .kiosk-body {
        padding: 40px 20px;
        text-align: center;
        min-height: 400px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }

    .kiosk-footer {
        padding: 18px 20px;
        background-color: #f8f9fa;
        border-top: 1px solid #edf2f7;
        border-radius: 0 0 14px 14px;
        text-align: center;
    }

    .btn-kiosk { white-space: nowrap; font-weight: 600; padding: 8px 20px; border-radius: 50px; font-size: 14px; }
    .btn-action-group { display: flex; gap: 8px; align-items: center; }

    /* Elemen Dalam Scanner */
    #gun-input { position: absolute; top: -9999px; left: -9999px; opacity: 0; }
    .foto-bulat { width: 180px; height: 180px; object-fit: cover; border-radius: 50%; border: 6px solid <?= $temaWarna ?>; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(0,0,0,.15); }
    #hasil-scan { display: none; flex-direction: column; align-items: center; width: 100%; animation: fadeInUp 0.4s ease; }
    .status-msg { font-size: 16px; padding: 12px 30px; border-radius: 30px; font-weight: 700; margin-top: 15px; width: 100%; max-width: 520px; text-align: center; }
    
    .msg-success { color: #155724; background-color: #d4edda; border: 2px solid #c3e6cb; }
    .msg-error { color: #721c24; background-color: #f8d7da; border: 2px solid #f5c6cb; }
    .msg-warning { color: #856404; background-color: #fff3cd; border: 2px solid #ffeeba; }
    
    #reader { width: 100%; max-width: 500px; border-radius: 8px; overflow: hidden; display: none; border: 2px solid #ced4da; margin-top: 15px; }

    @keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }

    @media (max-width: 767.98px) {
        .kiosk-wrapper {
            padding: 10px;
            align-items: flex-start;
            height: 100dvh;
            padding-bottom: max(16px, env(safe-area-inset-bottom, 0px));
        }
        .kiosk-header {
            flex-direction: column;
            gap: 12px;
            text-align: center;
            padding: 14px 16px;
        }
        .kiosk-header-title {
            flex-direction: column;
            text-align: center;
        }
        .kiosk-header-title .text-start {
            text-align: center !important;
        }
        .btn-action-group {
            width: 100%;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-kiosk {
            padding: 8px 14px;
            font-size: 13px;
            min-height: 40px;
        }
        .kiosk-body {
            padding: 24px 14px;
            min-height: 280px;
        }
        .foto-bulat {
            width: 130px;
            height: 130px;
        }
        .kiosk-footer {
            padding: 14px;
        }
        .kiosk-footer .btn-kiosk {
            width: 100%;
        }
    }
</style>

<div class="kiosk-wrapper">
    <div class="kiosk-container">
        
        <div class="kiosk-header">
            <div class="kiosk-header-title">
                <span class="btn btn-sm rounded-circle shadow-sm text-white flex-shrink-0" style="background-color: <?= $temaWarna ?>; width: 40px; height: 40px; display: inline-flex; align-items: center; justify-content: center;">
                    <i class="fas <?= $iconHeader ?> fa-lg"></i>
                </span>
                <div class="text-start">
                    <h4 class="m-0 fw-bold text-dark" style="font-size: clamp(1rem, 3.8vw, 1.25rem);"><?= $labelKategori ?></h4>
                    <div class="mt-1">
                        <?php if ($model->kategori == 'Makan' && $model->dapur): ?>
                            <span class="badge bg-warning text-dark fw-bold px-2 py-1"><i class="fas fa-utensils me-1"></i> Dapur: <?= Html::encode($model->dapur->nama_dapur) ?> (<?= Html::encode($model->dapur->kode_dapur) ?>)</span>
                        <?php elseif (!empty($model->komplek_target)): ?>
                            <span class="badge bg-warning text-dark fw-bold px-2 py-1"><i class="fas fa-bullseye me-1"></i> <?= Html::encode($model->komplek_target) ?></span>
                        <?php elseif (!empty($model->unit)): ?>
                            <span class="badge bg-info text-white fw-bold px-2 py-1"><i class="fas fa-school me-1"></i> Unit: <?= Html::encode($model->unit->nama_unit) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="btn-action-group">
                <button id="btn-kamera" type="button" class="btn btn-outline-primary btn-kiosk shadow-sm">
                    <i class="fas fa-camera me-1"></i> Kamera
                </button>
                
                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', (Yii::$app->user->identity && Yii::$app->user->identity->isGuru()) ? ['portal-guru'] : ['index'], [
                    'class' => 'btn btn-secondary btn-kiosk shadow-sm'
                ]) ?>

                <?php if ($model->kategori == 'Akademik' || !empty($model->pengampu_id)): ?>
                    <?= Html::a('<i class="fas fa-power-off me-1"></i> Tutup Kelas', ['tutup-kelas', 'id' => $model->id], [
                        'id' => 'btn-keluar',
                        'class' => 'btn btn-danger btn-kiosk shadow-sm',
                        'data-method' => 'post',
                        'data-confirm' => 'Yakin ingin menutup kelas ini? Santri yang tidak absen akan otomatis tercatat ALFA.',
                        'data-confirm-title' => 'Tutup Kelas',
                        'data-confirm-ok' => 'Tutup Kelas',
                    ]) ?>
                <?php else: ?>
                    <?= Html::a('<i class="fas fa-power-off me-1"></i> Tutup Sesi', ['tutup-kelas', 'id' => $model->id], [
                        'id' => 'btn-keluar',
                        'class' => 'btn btn-outline-danger btn-kiosk shadow-sm',
                        'data-method' => 'post',
                        'data-confirm' => 'Yakin ingin menutup sesi ini? Scanner tidak dapat digunakan setelah sesi ditutup.',
                        'data-confirm-title' => 'Tutup Sesi',
                        'data-confirm-ok' => 'Tutup Sesi',
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="kiosk-body">
            
            <div id="wraper-tunggu">
                <div class="mb-3" style="font-size: clamp(3.2rem, 12vw, 5rem); color: <?= $temaWarna ?>;"><i class="fas <?= $iconHeader ?>"></i></div>
                <h2 class="fw-bold text-dark mb-2" style="font-size: clamp(1.25rem, 4.8vw, 1.75rem);">Sistem Siap Memindai</h2>
                <div class="badge px-3 py-2 mb-2 shadow-sm text-white" style="font-size: clamp(0.9rem, 3.5vw, 1.15rem); white-space: normal; line-height: 1.5; background-color: <?= $temaWarna ?>;">
                    <?= Html::encode($model->nama_sesi) ?>
                </div>
                <div class="d-flex justify-content-center gap-2 mb-3 flex-wrap">
                    <?php if (!empty($model->waktu_mulai) && !empty($model->waktu_selesai)): ?>
                        <span class="badge bg-light border text-dark px-3 py-1 fw-bold">
                            <i class="far fa-clock text-primary me-1"></i> <?= substr($model->waktu_mulai, 0, 5) ?> - <?= substr($model->waktu_selesai, 0, 5) ?> WIB
                        </span>
                    <?php endif; ?>
                    <?php if ($model->kategori == 'Makan' && $model->dapur): ?>
                        <span class="badge bg-warning border text-dark px-3 py-1 fw-bold">
                            <i class="fas fa-utensils me-1"></i> Khusus Dapur: <?= Html::encode($model->dapur->nama_dapur) ?>
                        </span>
                    <?php elseif (!empty($model->komplek_target)): ?>
                        <span class="badge bg-light border text-dark px-3 py-1 fw-bold">
                            <i class="fas fa-map-marker-alt text-warning me-1"></i> Target: <?= Html::encode($model->komplek_target) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <p class="text-muted small mb-3">Silakan pindai barcode kartu santri menggunakan barcode scanner, kamera, atau ketik NIS secara manual.</p>

                <!-- Fallback input manual NIS/Barcode (ramah mobile & darurat jika scanner gun tidak terpasang) -->
                <form id="manual-nis-form" class="mx-auto mb-2" style="max-width: 420px; width: 100%;" autocomplete="off">
                    <div class="input-group shadow-sm">
                        <input type="text" id="manual-nis-input" class="form-control fw-bold" placeholder="Ketik NIS / Barcode lalu Enter..." inputmode="text" autocomplete="off">
                        <button type="submit" id="btn-manual-submit" class="btn text-white fw-bold px-3" style="background-color: <?= $temaWarna ?>;">
                            <i class="fas fa-paper-plane me-1"></i> Catat
                        </button>
                    </div>
                </form>
                <div id="offline-auth-alert" class="alert alert-danger py-2 px-3 mt-2 mb-0 small fw-semibold" style="display:none; max-width:520px; margin-inline:auto;" role="alert"></div>
                <div id="offline-flush-summary" class="alert alert-warning py-2 px-3 mt-2 mb-0 small fw-semibold" style="display:none; max-width:520px; margin-inline:auto;" role="status"></div>
                <div id="rapid-queue-toast" class="badge bg-info text-dark mt-2 px-3 py-1" style="display:none; font-size:0.8rem;"></div>
                <div id="offline-queue-wrap" class="mt-2 d-flex justify-content-center align-items-center gap-2 flex-wrap" style="display:none !important;">
                    <span id="offline-queue-badge" class="badge bg-warning text-dark px-3 py-2" style="font-size:0.85rem;"></span>
                    <button type="button" id="btn-sync-offline" class="btn btn-sm btn-outline-success fw-bold rounded-pill px-3">
                        <i class="fas fa-sync-alt me-1"></i> Sinkronkan
                    </button>
                </div>
            </div>

            <div id="hasil-scan">
                <img id="res-foto" src="" class="foto-bulat" alt="Foto Santri">
                <h1 id="res-nama" class="fw-bold text-dark m-0" style="font-size: clamp(1.25rem, 5vw, 2rem);">Nama Santri</h1>
                <div id="res-dapur-info" class="mt-2" style="display:none;"></div>
                <div id="res-msg" class="status-msg">Status Hadir</div>
            </div>

            <div id="reader"></div>

        </div>

        <div class="kiosk-footer">
            <?php if ($model->kategori == 'Akademik' || !empty($model->pengampu_id)): ?>
                <button id="btn-manual" type="button" class="btn btn-info text-white btn-kiosk shadow-sm px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalManualSakitIzin">
                    <i class="fas fa-procedures me-2"></i> Input Manual (Sakit / Izin)
                </button>
            <?php else: ?>
                <div class="d-flex justify-content-center align-items-center flex-wrap gap-2">
                    <?= Html::a('<i class="fas fa-list-ul me-1"></i> Lihat Rekap Presensi Sesi Ini', ['view', 'id' => $model->id], [
                        'class' => 'btn btn-outline-info btn-kiosk shadow-sm px-4',
                        'target' => '_blank'
                    ]) ?>
                    <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Menu Sesi', ['index'], [
                        'class' => 'btn btn-primary btn-kiosk shadow-sm px-4'
                    ]) ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<input type="text" id="gun-input" autofocus autocomplete="off">

<div class="modal fade" id="modalManualSakitIzin" tabindex="-1" aria-hidden="true" style="z-index: 9999999;">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content shadow-lg border-0" style="border-radius: 14px;">
      <div class="modal-header bg-info text-white" style="border-radius: 14px 14px 0 0;">
        <h5 class="modal-title fw-bold text-white"><i class="fas fa-clipboard-list me-2"></i> Santri Belum Mengisi Kehadiran</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0">
         <div class="list-group list-group-flush">
            <?php
            $daftarSantri = [];
            if (isset($model->pengampu) && isset($model->pengampu->kelas_id)) {
                $idKelas = $model->pengampu->kelas_id;
                
                $santriSudahAbsen = \common\models\Presensi::find()
                    ->select('santri_id')
                    ->where(['sesi_id' => $model->id])
                    ->andWhere(['between', 'waktu_scan', date('Y-m-d') . ' 00:00:00', date('Y-m-d') . ' 23:59:59'])
                    ->column();
                
                if ($model->kategori == 'Pesantren') {
                    $daftarSantri = \common\models\Santri::find()
                        ->where(['kelas_madin_id' => $idKelas, 'status_aktif' => 1])
                        ->andWhere(['not in', 'id', $santriSudahAbsen ?: [0]])
                        ->orderBy(['nama_lengkap' => SORT_ASC])
                        ->all();
                } else {
                    $daftarSantri = \common\models\Santri::find()
                        ->where(['kelas_id' => $idKelas, 'status_aktif' => 1])
                        ->andWhere(['not in', 'id', $santriSudahAbsen ?: [0]])
                        ->orderBy(['nama_lengkap' => SORT_ASC])
                        ->all();
                }
            }
            
            if (empty($daftarSantri)) {
                echo "<div class='p-5 text-center text-muted'>
                        <i class='fas fa-check-circle text-success mb-3' style='font-size: 50px;'></i><br>
                        <h5 class='fw-bold text-dark'>Luar Biasa Beres!</h5>
                        <p class='mb-0'>Semua santri di kelas ini sudah terekam kehadirannya.</p>
                      </div>";
            } else {
                foreach ($daftarSantri as $santri) {
                    ?>
                    <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                        <div class="min-w-0">
                            <h6 class="m-0 fw-bold text-dark"><?= Html::encode($santri->nama_lengkap) ?></h6>
                            <small class="text-muted"><i class="fas fa-id-card text-info me-1"></i> NIS: <?= Html::encode($santri->nis) ?></small>
                        </div>
                        <div class="d-flex gap-2">
                            <?= Html::a('Sakit', ['tandai-manual', 'sesi_id' => $model->id, 'santri_id' => $santri->id, 'status' => 'S'], [
                                'class' => 'btn btn-sm btn-warning text-dark fw-bold shadow-sm px-3 rounded-pill',
                                'data-method' => 'post',
                                'data-confirm' => 'Tandai ' . Html::encode($santri->nama_lengkap) . ' SAKIT?',
                                'data-confirm-title' => 'Tandai Sakit',
                                'data-confirm-ok' => 'Ya, Sakit',
                            ]) ?>
                            
                            <?= Html::a('Izin', ['tandai-manual', 'sesi_id' => $model->id, 'santri_id' => $santri->id, 'status' => 'I'], [
                                'class' => 'btn btn-sm btn-info text-white fw-bold shadow-sm px-3 rounded-pill',
                                'data-method' => 'post',
                                'data-confirm' => 'Tandai ' . Html::encode($santri->nama_lengkap) . ' IZIN?',
                                'data-confirm-title' => 'Tandai Izin',
                                'data-confirm-ok' => 'Ya, Izin',
                            ]) ?>
                        </div>
                    </div>
                    <?php
                }
            }
            ?>
         </div>
      </div>
    </div>
  </div>
</div>

<script>
    const ajaxUrl = <?= \yii\helpers\Json::encode(Url::to(['sesi-absensi/proses-scan'])) ?>; 
    const csrfParam = <?= \yii\helpers\Json::encode(Yii::$app->request->csrfParam) ?>;
    const csrfToken = <?= \yii\helpers\Json::encode(Yii::$app->request->csrfToken) ?>;
    const sesiId = <?= (int)$model->id ?>;
    const OFFLINE_QUEUE_KEY = 'siakad_offline_scans';
    let resetTimer;
    let isSubmitting = false;
    let isFlushingQueue = false;
    const pendingScanQueue = [];
    let lastAcceptedCode = '';
    let lastAcceptedAt = 0;

    function makeAvatarDataUri(text, bgHex) {
        const cleanText = String(text || 'S').trim();
        const parts = cleanText.split(/\s+/).filter(Boolean);
        const initials = (parts.length >= 2 ? (parts[0][0] + parts[1][0]) : cleanText.slice(0, 2)).toUpperCase() || 'S';
        const safeInitials = initials.replace(/[^A-Z0-9?!]/g, '') || 'S';
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="256" height="256" viewBox="0 0 256 256">' +
            '<rect width="256" height="256" rx="128" fill="#' + bgHex + '"/>' +
            '<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="system-ui,-apple-system,sans-serif" font-size="96" font-weight="700">' + safeInitials + '</text>' +
            '</svg>';
        return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
    }

    function formatTimestampYmdHis(ts) {
        const d = new Date(ts || Date.now());
        const pad = function(n) { return String(n).padStart(2, '0'); };
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + ' ' +
            pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    }

    function showRapidQueueToast(msg) {
        const el = document.getElementById('rapid-queue-toast');
        if (!el) return;
        if (!msg) {
            el.style.display = 'none';
            return;
        }
        el.textContent = msg;
        el.style.display = 'inline-block';
    }

    function showOfflineAuthAlert(msg) {
        const el = document.getElementById('offline-auth-alert');
        if (!el) return;
        if (!msg) {
            el.style.display = 'none';
            el.textContent = '';
            return;
        }
        el.textContent = msg;
        el.style.display = 'block';
    }

    function showOfflineFlushSummary(msg, isWarning) {
        const el = document.getElementById('offline-flush-summary');
        if (!el) return;
        if (!msg) {
            el.style.display = 'none';
            el.textContent = '';
            return;
        }
        el.className = 'alert py-2 px-3 mt-2 mb-0 small fw-semibold ' + (isWarning ? 'alert-warning' : 'alert-success');
        el.textContent = msg;
        el.style.display = 'block';
        setTimeout(function() { el.style.display = 'none'; }, 7000);
    }
    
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
        } else if (type === 'queued') {
            oscillator.type = 'sine'; oscillator.frequency.value = 620;
            gainNode.gain.setValueAtTime(0.35, audioCtx.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.12);
            oscillator.start(audioCtx.currentTime); oscillator.stop(audioCtx.currentTime + 0.12);
        } else {
            oscillator.type = 'square'; oscillator.frequency.value = 400;
            gainNode.gain.setValueAtTime(0.5, audioCtx.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.3);
            oscillator.start(audioCtx.currentTime); oscillator.stop(audioCtx.currentTime + 0.3);
        }
    }

    function getOfflineQueue() {
        try {
            const raw = localStorage.getItem(OFFLINE_QUEUE_KEY);
            const arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (e) { return []; }
    }

    function saveOfflineQueue(arr) {
        try { localStorage.setItem(OFFLINE_QUEUE_KEY, JSON.stringify(arr)); } catch (e) {}
        updateOfflineBadge();
    }

    function enqueueOfflineScan(barcode) {
        const q = getOfflineQueue();
        q.push({ type: 'scan_kelas', url: ajaxUrl, sesi_id: sesiId, barcode: barcode, ts: Date.now() });
        saveOfflineQueue(q);
    }

    function updateOfflineBadge() {
        const wrap = document.getElementById('offline-queue-wrap');
        const badge = document.getElementById('offline-queue-badge');
        if (!badge || !wrap) return;
        const count = getOfflineQueue().filter(function(item) { return item.type === 'scan_kelas' && item.sesi_id === sesiId; }).length;
        if (count > 0) {
            wrap.style.setProperty('display', 'flex', 'important');
            badge.textContent = '📡 ' + count + ' scan tertunda di antrean offline';
        } else {
            wrap.style.setProperty('display', 'none', 'important');
        }
    }

    async function flushOfflineQueue() {
        if (isFlushingQueue || !navigator.onLine) return;
        const all = getOfflineQueue();
        if (!all.length) return;
        isFlushingQueue = true;
        showOfflineAuthAlert('');
        const remaining = [];
        let syncedCount = 0;
        let rejectedCount = 0;
        let authExpired = false;

        for (let i = 0; i < all.length; i++) {
            const item = all[i];
            if (item.type !== 'scan_kelas' || item.sesi_id !== sesiId) {
                remaining.push(item);
                continue;
            }
            try {
                const fd = new FormData();
                fd.append(csrfParam, csrfToken);
                fd.append('barcode', item.barcode);
                fd.append('sesi_id', item.sesi_id);
                if (item.ts) {
                    fd.append('scanned_at', formatTimestampYmdHis(item.ts));
                }
                const resp = await fetch(item.url || ajaxUrl, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (resp.status === 400 || resp.status === 401 || resp.status === 403) {
                    authExpired = true;
                    for (let j = i; j < all.length; j++) {
                        remaining.push(all[j]);
                    }
                    showOfflineAuthAlert('Sesi login/CSRF kedaluwarsa. Muat ulang halaman dan login ulang untuk menyinkronkan antrean absensi offline.');
                    break;
                }
                if (!resp.ok) {
                    remaining.push(item);
                    continue;
                }
                const data = await resp.json();
                if (data && data.success === false) {
                    rejectedCount++;
                    console.warn('[Offline Sync Ditolak]', item.barcode, data.message || 'Ditolak server');
                } else {
                    syncedCount++;
                }
            } catch (err) {
                remaining.push(item);
            }
        }
        saveOfflineQueue(remaining);
        isFlushingQueue = false;
        if (!authExpired && (syncedCount > 0 || rejectedCount > 0)) {
            if (rejectedCount > 0) {
                showOfflineFlushSummary('Sinkronisasi offline selesai: ' + syncedCount + ' berhasil, ' + rejectedCount + ' ditolak server (cek rekap/konsol).', true);
            } else {
                showOfflineFlushSummary('Sinkronisasi offline selesai: ' + syncedCount + ' scan berhasil dikirim ke server.', false);
            }
        }
    }

    const btnSyncOffline = document.getElementById('btn-sync-offline');
    if (btnSyncOffline) {
        btnSyncOffline.addEventListener('click', flushOfflineQueue);
    }
    window.addEventListener('online', flushOfflineQueue);
    updateOfflineBadge();
    if (navigator.onLine) { flushOfflineQueue(); }

    function kembalikanKeStandby() {
        document.getElementById('hasil-scan').style.display = 'none';
        document.getElementById('wraper-tunggu').style.display = 'block';
        if (window.innerWidth >= 768) {
            document.getElementById('gun-input').focus();
        }
    }

    function prosesBarcode(barcode, fromQueue) {
        const cleanCode = String(barcode || '').trim();
        if (!cleanCode) return;

        const now = Date.now();
        if (!fromQueue && cleanCode === lastAcceptedCode && (now - lastAcceptedAt) < 1500) {
            return;
        }
        if (!fromQueue) {
            lastAcceptedCode = cleanCode;
            lastAcceptedAt = now;
        }

        if (isSubmitting) {
            pendingScanQueue.push(cleanCode);
            playBeep('queued');
            showRapidQueueToast('Antrean cepat: ' + pendingScanQueue.length + ' kartu menunggu diproses...');
            return;
        }

        isSubmitting = true;
        clearTimeout(resetTimer);
        if (pendingScanQueue.length === 0) {
            showRapidQueueToast('');
        } else {
            showRapidQueueToast('Memproses antrean cepat (' + pendingScanQueue.length + ' tersisa)...');
        }

        const btnManual = document.getElementById('btn-manual-submit');
        if (btnManual) btnManual.disabled = true;

        const fd = new FormData();
        fd.append(csrfParam, csrfToken);
        fd.append('barcode', cleanCode);
        fd.append('sesi_id', sesiId);

        fetch(ajaxUrl, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) {
            if (!r.ok) {
                const err = new Error('HTTP ' + r.status);
                err.httpStatus = r.status;
                throw err;
            }
            return r.json();
        })
        .then(function(response) {
            const imgEl = document.getElementById('res-foto');
            const namaEl = document.getElementById('res-nama');
            const dapurInfoEl = document.getElementById('res-dapur-info');
            const msgEl = document.getElementById('res-msg');

            document.getElementById('wraper-tunggu').style.display = 'none';
            document.getElementById('hasil-scan').style.display = 'flex';

            msgEl.className = 'status-msg msg-' + (response.status_suara || (response.success ? 'success' : 'error'));
            msgEl.innerText = response.message || '';
            playBeep(response.status_suara || (response.success ? 'success' : 'error'));

            if (response.santri) {
                namaEl.innerText = response.santri.nama + (response.success || response.status_suara === 'warning' ? '' : ' ❌');
                imgEl.src = response.santri.foto ? response.santri.foto : makeAvatarDataUri(response.santri.nama, response.success ? '28a745' : 'dc3545');
                imgEl.style.borderColor = (response.status_suara === 'warning') ? '#ffc107' : (response.success ? '#28a745' : '#dc3545');
                if (dapurInfoEl && response.santri.dapur) {
                    dapurInfoEl.style.display = 'block';
                    dapurInfoEl.innerHTML = '<span class="badge badge-warning text-dark px-3 py-1 font-weight-bold" style="font-size: 0.95rem;"><i class="fas fa-utensils mr-1"></i> Dapur Santri: ' + $('<div>').text(response.santri.dapur).html() + '</span>';
                }
            } else {
                namaEl.innerText = 'DITOLAK';
                imgEl.src = makeAvatarDataUri('X', 'dc3545');
                imgEl.style.borderColor = '#dc3545';
                if (dapurInfoEl) dapurInfoEl.style.display = 'none';
            }

            resetTimer = setTimeout(kembalikanKeStandby, 3000);
        })
        .catch(function(err) {
            document.getElementById('wraper-tunggu').style.display = 'none';
            document.getElementById('hasil-scan').style.display = 'flex';

            const msgEl = document.getElementById('res-msg');
            if (!err || !err.httpStatus) {
                enqueueOfflineScan(cleanCode);
                msgEl.className = 'status-msg msg-warning';
                msgEl.innerText = 'OFFLINE — Scan "' + cleanCode + '" disimpan ke antrean lokal & akan otomatis dikirim saat koneksi pulih.';
                document.getElementById('res-nama').innerText = 'DISIMPAN OFFLINE';
                document.getElementById('res-foto').src = makeAvatarDataUri('Q', 'f59e0b');
                document.getElementById('res-foto').style.borderColor = '#f59e0b';
                playBeep('warning');
            } else {
                msgEl.className = 'status-msg msg-error';
                msgEl.innerText = 'KONEKSI TERPUTUS / SERVER EROR (' + err.httpStatus + ')';
                document.getElementById('res-nama').innerText = 'GAGAL MEMPROSES';
                document.getElementById('res-foto').src = makeAvatarDataUri('X', 'dc3545');
                document.getElementById('res-foto').style.borderColor = '#dc3545';
                playBeep('error');
            }

            resetTimer = setTimeout(kembalikanKeStandby, 3500);
        })
        .finally(function() {
            isSubmitting = false;
            if (btnManual) btnManual.disabled = false;
            document.getElementById('gun-input').value = '';
            const manualInp = document.getElementById('manual-nis-input');
            if (manualInp) manualInp.value = '';
            if (window.innerWidth >= 768) {
                document.getElementById('gun-input').focus();
            }
            if (pendingScanQueue.length > 0) {
                const nextCode = pendingScanQueue.shift();
                setTimeout(function() { prosesBarcode(nextCode, true); }, 50);
            } else {
                showRapidQueueToast('');
            }
        });
    }

    const gunInput = document.getElementById('gun-input');
    document.addEventListener('click', function(e) { 
        if(!e.target.closest('#btn-kamera') && !e.target.closest('#btn-keluar') && !e.target.closest('.modal') && !e.target.closest('#btn-manual') && !e.target.closest('#manual-nis-form')) { 
            if (window.innerWidth >= 768) {
                gunInput.focus();
            }
        }
    });

    const manualForm = document.getElementById('manual-nis-form');
    if (manualForm) {
        manualForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const manualInp = document.getElementById('manual-nis-input');
            const val = manualInp ? manualInp.value.trim() : '';
            if (val !== '') {
                if (audioCtx.state === 'suspended') { audioCtx.resume(); }
                prosesBarcode(val);
            }
        });
    }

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