<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\YiiAsset;

YiiAsset::register($this);

$this->title = 'Scanner Cek Data & Profil Santri';
$this->params['breadcrumbs'][] = ['label' => 'Data Santri', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// Register html5-qrcode
$this->registerJsFile('https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js', ['position' => \yii\web\View::POS_HEAD]);
?>

<div class="scanner-santri-view">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #022c16 0%, #064e29 60%, #087443 100%); color: #fff;">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-warning text-dark fw-bold px-2 py-1 rounded-pill" style="font-size: 0.78rem;">
                        <i class="fas fa-id-card-alt me-1"></i> Quick View Profil
                    </span>
                    <span class="badge badge-light text-dark font-weight-bold px-3 py-1 rounded-pill shadow-sm" style="font-size: 0.8rem; background-color: #ffffff; color: #0f172a !important; border: 1px solid rgba(0,0,0,0.12);">
                        <i class="fas fa-barcode text-success mr-1"></i> Barcode & QR Scanner
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-white">Scanner Cek Data & Profil Santri</h3>
                <p class="text-white-50 mb-0 small" style="font-size: 0.92rem;">
                    Arahkan scanner ke barcode kartu santri atau ketikkan NIS untuk melihat biodata lengkap, status perizinan pulang, wali santri, dan riwayat keamanan.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="<?= Url::to(['/penjengukan-santri/scanner']) ?>" class="btn btn-warning fw-bold px-3 py-2 shadow-sm text-dark" style="border-radius: 10px;">
                    <i class="fas fa-user-friends me-1"></i> Scanner Penjengukan
                </a>
                <a href="<?= Url::to(['index']) ?>" class="btn btn-outline-light fw-semibold px-3 py-2" style="border-radius: 10px;">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>

    <!-- Main Scanner Layout -->
    <div class="row g-4">
        <!-- Kolom Kiri: Panel Scanner -->
        <div class="col-lg-5 col-xl-4">
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="fw-bold text-dark m-0 d-flex align-items-center justify-content-between">
                        <span><i class="fas fa-qrcode text-success me-2"></i> Area Pemindaian</span>
                        <span id="scan-indicator" class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1 rounded-pill small">
                            <i class="fas fa-circle text-success me-1 fa-xs"></i> Siap Scan
                        </span>
                    </h5>
                </div>
                <div class="card-body p-4 text-center">
                    <!-- Input Scanner Gun -->
                    <label class="form-label fw-bold text-dark text-start w-100 small mb-2">
                        <i class="fas fa-barcode text-success me-1"></i> Tembak Barcode / Ketik NIS Santri:
                    </label>
                    <div class="input-group mb-3">
                        <input type="text" 
                               id="input-barcode" 
                               class="form-control form-control-lg text-center fw-bold" 
                               placeholder="Klik di sini & scan..." 
                               autocomplete="off" 
                               autofocus 
                               value="<?= Html::encode($initialBarcode) ?>"
                               style="border-radius: 12px; font-size: 1.15rem; letter-spacing: 1px; border: 2px solid #087443; background: #f8fafc;">
                    </div>
                    <small class="text-muted d-block mb-3" style="font-size: 0.8rem;">
                        <i class="fas fa-keyboard me-1"></i> Scanner barcode otomatis menekan <b>Enter</b> saat membaca kode.
                    </small>

                    <div class="d-grid gap-2 mb-3">
                        <button type="button" id="btn-proses-manual" class="btn btn-success fw-bold py-2 shadow-sm" style="border-radius: 10px; background: linear-gradient(135deg, #087443 0%, #05522f 100%);">
                            <i class="fas fa-search me-1"></i> Cari Data Santri
                        </button>
                    </div>

                    <!-- Divider -->
                    <div class="position-relative my-4">
                        <hr class="text-muted opacity-25">
                        <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted small fw-bold">
                            ATAU GUNAKAN KAMERA
                        </span>
                    </div>

                    <!-- Kamera QR Scanner -->
                    <div id="reader-wrapper" style="display: none;">
                        <div id="reader" style="width: 100%; border-radius: 12px; overflow: hidden; background: #000;" class="mb-2"></div>
                        <button type="button" id="btn-matikan-kamera" class="btn btn-sm btn-outline-danger w-100 fw-semibold mb-3" style="border-radius: 8px;">
                            <i class="fas fa-video-slash me-1"></i> Matikan Kamera
                        </button>
                    </div>

                    <button type="button" id="btn-aktifkan-kamera" class="btn btn-outline-primary fw-bold w-100 py-2" style="border-radius: 10px;">
                        <i class="fas fa-camera me-1"></i> Aktifkan Kamera HP / Laptop
                    </button>

                    <!-- Feedback Alert Message -->
                    <div id="alert-scan" class="mt-3 p-3 rounded-3 text-center small fw-bold" style="display: none;"></div>
                </div>
            </div>

            <!-- Petunjuk Penggunaan -->
            <div class="card border-0 shadow-sm" style="border-radius: 16px; background: #f8fafc;">
                <div class="card-body p-3">
                    <h6 class="fw-bold text-dark mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-info-circle text-info me-1"></i> Petunjuk Pos Penjagaan:
                    </h6>
                    <ul class="text-muted small ps-3 mb-0" style="line-height: 1.6; font-size: 0.8rem;">
                        <li>Gunakan scanner barcode gun atau kamera HP untuk membaca kartu santri.</li>
                        <li>Sistem langsung mendeteksi status santri apakah sedang izin pulang atau di pondok.</li>
                        <li>Tersedia tombol pintas untuk langsung mencatat <b>Penjengukan Wali</b> atau <b>Izin Pulang</b>.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Tampilan Hasil Profil Santri -->
        <div class="col-lg-7 col-xl-8">
            <!-- Empty State / Placeholder -->
            <div id="panel-empty" class="card border-0 shadow-sm text-center py-5 px-4" style="border-radius: 16px; min-height: 480px; display: flex; align-items: center; justify-content: center;">
                <div style="max-width: 420px;">
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 90px; height: 90px;">
                        <i class="fas fa-qrcode fa-3x"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-2">Menunggu Pemindaian Barcode...</h4>
                    <p class="text-muted small mb-4" style="line-height: 1.6;">
                        Arahkan kursor pada kotak input atau aktifkan kamera, lalu scan barcode kartu santri. Data biodata, status kepulangan, dan kontak orang tua akan langsung tampil di sini.
                    </p>
                    <div class="p-3 rounded-3 bg-light border text-start small text-muted">
                        <div class="fw-bold text-dark mb-1"><i class="fas fa-lightbulb text-warning me-1"></i> Tips Cepat:</div>
                        Anda juga dapat mengetikkan <b>Nomor Induk Santri (NIS)</b> langsung ke kolom pencarian lalu tekan Enter.
                    </div>
                </div>
            </div>

            <!-- Profile Result Card (Initially Hidden) -->
            <div id="panel-santri" style="display: none;">
                <!-- Main Header Profile Card -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
                    <!-- Status Banner -->
                    <div id="banner-status-keberadaan" class="p-3 text-white fw-bold d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #087443;">
                        <div class="d-flex align-items-center gap-2">
                            <i id="banner-status-icon" class="fas fa-check-circle fa-lg"></i>
                            <span id="banner-status-text" style="font-size: 1.05rem;">BERADA DI PESANTREN</span>
                        </div>
                        <span id="banner-status-sub" class="badge bg-white text-dark fw-bold px-3 py-1 rounded-pill small">
                            Status Normal
                        </span>
                    </div>

                    <div class="card-body p-4">
                        <div class="d-flex flex-column flex-sm-row align-items-center align-items-sm-start gap-4">
                            <!-- Foto Santri -->
                            <div class="position-relative">
                                <div style="width: 140px; height: 140px; border-radius: 50%; overflow: hidden; background: #e2e8f0; border: 4px solid #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.12); flex-shrink: 0;">
                                    <img id="res-foto" src="" alt="Foto Santri" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                                <span id="res-gender-badge" class="position-absolute bottom-0 end-0 badge rounded-pill px-2 py-1 shadow-sm" style="font-size: 0.75rem;">
                                    L
                                </span>
                            </div>

                            <!-- Identitas Utama -->
                            <div class="flex-grow-1 text-center text-sm-start w-100">
                                <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-start gap-2 mb-2">
                                    <span id="res-unit-badge" class="badge bg-success bg-opacity-10 text-success fw-bold border border-success-subtle px-2 py-1 rounded-pill small">
                                        Unit
                                    </span>
                                    <span id="res-kelas-badge" class="badge bg-primary bg-opacity-10 text-primary fw-bold border border-primary-subtle px-2 py-1 rounded-pill small">
                                        Kelas
                                    </span>
                                    <span id="res-status-aktif-badge" class="badge bg-success text-white fw-bold px-2 py-1 rounded-pill small">
                                        Aktif
                                    </span>
                                </div>
                                <h3 id="res-nama" class="fw-bold text-dark mb-1" style="font-size: 1.45rem;">
                                    Nama Santri
                                </h3>
                                <div class="text-muted small mb-3">
                                    <span class="me-3"><i class="fas fa-id-badge text-success me-1"></i> NIS: <strong id="res-nis" class="text-dark">-</strong></span>
                                    <span class="me-3"><i class="fas fa-barcode text-muted me-1"></i> Barcode: <code id="res-barcode" class="text-dark">-</code></span>
                                </div>

                                <!-- Komplek & Asrama Info -->
                                <div class="p-2 px-3 rounded-3 bg-light border d-inline-flex flex-wrap align-items-center gap-3 small">
                                    <div>
                                        <i class="fas fa-building text-success me-1"></i> Asrama / Komplek: <strong id="res-komplek" class="text-dark">-</strong>
                                    </div>
                                    <div class="text-muted">|</div>
                                    <div>
                                        <i class="fas fa-door-closed text-primary me-1"></i> Kamar: <strong id="res-kamar" class="text-dark">-</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Info Alert Sedang Pulang / Kunjungan Aktif (Kondisional) -->
                <div id="card-alert-pulang" class="card border-danger border-2 shadow-sm mb-4" style="border-radius: 16px; display: none; background: #fff5f5;">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; flex-shrink: 0;">
                                <i class="fas fa-exclamation-triangle fa-lg"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="fw-bold text-danger mb-1" id="alert-pulang-title">Santri Sedang Izin Pulang ke Rumah</h5>
                                <div class="text-dark small" style="line-height: 1.6;" id="alert-pulang-desc">
                                    <!-- Diisi via JS -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="card-alert-kunjungan" class="card border-warning border-2 shadow-sm mb-4" style="border-radius: 16px; display: none; background: #fffdf5;">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; flex-shrink: 0;">
                                <i class="fas fa-walking fa-lg"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="fw-bold text-dark mb-1" id="alert-kunjungan-title">Sedang Dalam Kunjungan Wali Santri</h5>
                                <div class="text-dark small" style="line-height: 1.6;" id="alert-kunjungan-desc">
                                    <!-- Diisi via JS -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Control Banner: Lihat Statistik Lengkap Santri -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #f0fdf4 0%, #ecfeff 100%); border: 1.5px solid #86efac !important;">
                    <div class="card-body p-3 px-4 d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                        <div class="d-flex align-items-center" style="gap: 14px;">
                            <div class="rounded-circle text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; flex-shrink: 0; background: linear-gradient(135deg, #059669, #087443);">
                                <i class="fas fa-chart-line fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0 d-flex align-items-center flex-wrap" style="gap: 8px;">
                                    <span>Pusat Statistik & Seluruh Data Tersimpan</span>
                                    <span id="badge-stat-indicator" class="badge badge-secondary px-2 py-1 rounded-pill" style="font-size: 0.75rem;">NONAKTIF</span>
                                </h6>
                                <p class="text-muted small mb-0">
                                    Aktifkan untuk membedah data lengkap: saldo dompet, limit harian, absensi kehadiran, seluruh pelanggaran & takzir, rekam medis UKS, serta SPP.
                                </p>
                            </div>
                        </div>
                        <div>
                            <button type="button" id="btn-toggle-statistik" class="btn btn-success font-weight-bold px-4 py-2 shadow-sm rounded-pill d-flex align-items-center" style="background: linear-gradient(135deg, #087443, #044826); border: none; gap: 8px;">
                                <i id="icon-toggle-statistik" class="fas fa-chart-pie mr-1"></i>
                                <span id="text-toggle-statistik">Lihat Statistik Lengkap</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 🌟 PANEL STATISTIK & REKAPITULASI MENYELURUH SANTRI 🌟 -->
                <div id="panel-statistik-santri" class="mb-4" style="display: none;">
                    <!-- 1. 4 Kartu Ringkasan Cepat (KPI Grid) -->
                    <div class="row mb-3" style="margin-left: -6px; margin-right: -6px;">
                        <!-- Saldo E-Money -->
                        <div class="col-sm-6 col-xl-3 px-1 mb-2">
                            <div class="card h-100 shadow-sm border-0" style="border-radius: 14px; background: linear-gradient(135deg, #065f46 0%, #047857 100%); color: #fff;">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <small class="text-white-50 font-weight-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Saldo Dompet Santri</small>
                                        <i class="fas fa-wallet text-white-50"></i>
                                    </div>
                                    <h4 id="stat-card-saldo" class="font-weight-bold text-white mb-1">Rp 0</h4>
                                    <div class="text-white-50 small" style="font-size: 0.75rem;">
                                        Limit: <strong id="stat-card-limit" class="text-white">Rp 0</strong> &bull; Sisa: <strong id="stat-card-sisa-kuota" class="text-white">Rp 0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Presensi / Kehadiran -->
                        <div class="col-sm-6 col-xl-3 px-1 mb-2">
                            <div class="card h-100 shadow-sm border-0" style="border-radius: 14px; background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%); color: #fff;">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <small class="text-white-50 font-weight-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Presensi Kehadiran</small>
                                        <i class="fas fa-calendar-check text-white-50"></i>
                                    </div>
                                    <h4 id="stat-card-persen-hadir" class="font-weight-bold text-white mb-1">100%</h4>
                                    <div class="text-white-50 small" style="font-size: 0.75rem;">
                                        H: <strong id="stat-card-hadir" class="text-white">0</strong> | I: <strong id="stat-card-izin" class="text-white">0</strong> | S: <strong id="stat-card-sakit" class="text-white">0</strong> | A: <strong id="stat-card-alpa" class="text-white">0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Poin Takzir / Pelanggaran -->
                        <div class="col-sm-6 col-xl-3 px-1 mb-2">
                            <div class="card h-100 shadow-sm border-0" style="border-radius: 14px; background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%); color: #fff;">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <small class="text-white-50 font-weight-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Kedisiplinan & Takzir</small>
                                        <i class="fas fa-gavel text-white-50"></i>
                                    </div>
                                    <h4 id="stat-card-poin" class="font-weight-bold text-white mb-1">0 Poin</h4>
                                    <div class="text-white-50 small" style="font-size: 0.75rem;">
                                        Status: <span id="stat-card-level-badge" class="badge badge-light text-dark font-weight-bold px-2 py-0">Tertib</span> &bull; <span id="stat-card-kasus-count">0</span> Kasus
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SPP & Tagihan -->
                        <div class="col-sm-6 col-xl-3 px-1 mb-2">
                            <div class="card h-100 shadow-sm border-0" style="border-radius: 14px; background: linear-gradient(135deg, #374151 0%, #1f2937 100%); color: #fff;">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <small class="text-white-50 font-weight-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">SPP & Tagihan Santri</small>
                                        <i class="fas fa-receipt text-white-50"></i>
                                    </div>
                                    <h4 id="stat-card-spp-sisa" class="font-weight-bold text-white mb-1">Rp 0</h4>
                                    <div class="text-white-50 small" style="font-size: 0.75rem;">
                                        Status: <span id="stat-card-spp-badge" class="badge badge-success px-2 py-0">Lunas</span> &bull; Terbayar: <strong id="stat-card-spp-terbayar" class="text-white">Rp 0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Nav Tab Interaktif Rincian Lengkap -->
                    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
                        <div class="card-header bg-white p-2 border-bottom">
                            <ul class="nav nav-pills nav-fill flex-wrap" id="stat-pills-tab" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active font-weight-bold py-2 px-3 small" id="pill-keuangan-tab" data-toggle="pill" href="#pill-keuangan" role="tab" style="border-radius: 10px;">
                                        <i class="fas fa-coins mr-1 text-warning"></i> Keuangan & Dompet
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link font-weight-bold py-2 px-3 small" id="pill-absensi-tab" data-toggle="pill" href="#pill-absensi" role="tab" style="border-radius: 10px;">
                                        <i class="fas fa-user-check mr-1 text-primary"></i> Absensi
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link font-weight-bold py-2 px-3 small" id="pill-pelanggaran-tab" data-toggle="pill" href="#pill-pelanggaran" role="tab" style="border-radius: 10px;">
                                        <i class="fas fa-shield-alt mr-1 text-danger"></i> Pelanggaran (<span id="tab-count-pelanggaran">0</span>)
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link font-weight-bold py-2 px-3 small" id="pill-kesehatan-tab" data-toggle="pill" href="#pill-kesehatan" role="tab" style="border-radius: 10px;">
                                        <i class="fas fa-notes-medical mr-1 text-success"></i> Kesehatan (UKS)
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link font-weight-bold py-2 px-3 small" id="pill-perizinan-tab" data-toggle="pill" href="#pill-perizinan" role="tab" style="border-radius: 10px;">
                                        <i class="fas fa-door-open mr-1 text-info"></i> Izin & Kunjungan
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link font-weight-bold py-2 px-3 small" id="pill-biodata-tab" data-toggle="pill" href="#pill-biodata" role="tab" style="border-radius: 10px;">
                                        <i class="fas fa-id-card mr-1 text-secondary"></i> Biodata Lengkap
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="card-body p-4">
                            <div class="tab-content" id="stat-pills-tabContent">
                                <!-- TAB 1: KEUANGAN & DOMPET -->
                                <div class="tab-pane fade show active" id="pill-keuangan" role="tabpanel">
                                    <div class="row mb-3">
                                        <div class="col-md-6 mb-3">
                                            <div class="p-3 bg-light rounded-3 border">
                                                <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-wallet text-success mr-1"></i> Rincian Dompet E-Money</h6>
                                                <div class="d-flex justify-content-between mb-1 small"><span>Saldo Aktif Saat Ini:</span> <strong id="detail-saldo" class="text-success h6 mb-0 font-weight-bold">Rp 0</strong></div>
                                                <div class="d-flex justify-content-between mb-1 small"><span>Batas Belanja Harian:</span> <strong id="detail-limit" class="text-dark">Rp 0</strong></div>
                                                <div class="d-flex justify-content-between mb-1 small"><span>Terpakai Hari Ini:</span> <strong id="detail-terpakai" class="text-danger">Rp 0</strong></div>
                                                <div class="d-flex justify-content-between mb-1 small"><span>Sisa Kuota Belanja Hari Ini:</span> <strong id="detail-sisa-kuota" class="text-primary">Rp 0</strong></div>
                                                <hr class="my-2">
                                                <div class="d-flex justify-content-between small"><span>Total Dana Masuk (Top-Up):</span> <strong id="detail-total-masuk" class="text-success">Rp 0</strong></div>
                                                <div class="d-flex justify-content-between small"><span>Total Dana Keluar (Jajan/Tarik):</span> <strong id="detail-total-keluar" class="text-danger">Rp 0</strong></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <div class="p-3 bg-light rounded-3 border">
                                                <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-receipt text-primary mr-1"></i> Ringkasan Tagihan SPP & Sekolah</h6>
                                                <div class="d-flex justify-content-between mb-1 small"><span>Status Pembayaran:</span> <span id="detail-spp-status" class="badge badge-success px-2 py-1">Lunas</span></div>
                                                <div class="d-flex justify-content-between mb-1 small"><span>Total Nilai Tagihan:</span> <strong id="detail-spp-total" class="text-dark">Rp 0</strong></div>
                                                <div class="d-flex justify-content-between mb-1 small"><span>Total Sudah Dibayar:</span> <strong id="detail-spp-terbayar" class="text-success">Rp 0</strong></div>
                                                <div class="d-flex justify-content-between mb-1 small"><span>Sisa Tunggakan Belum Bayar:</span> <strong id="detail-spp-sisa" class="text-danger h6 mb-0 font-weight-bold">Rp 0</strong></div>
                                                <hr class="my-2">
                                                <div class="d-flex justify-content-between small"><span>Jumlah Tagihan Lunas:</span> <span id="detail-spp-count-lunas" class="text-success font-weight-bold">0 Tagihan</span></div>
                                                <div class="d-flex justify-content-between small"><span>Jumlah Tagihan Belum Lunas:</span> <span id="detail-spp-count-belum" class="text-danger font-weight-bold">0 Tagihan</span></div>
                                            </div>
                                        </div>
                                    </div>

                                    <h6 class="font-weight-bold text-dark mt-3 mb-2"><i class="fas fa-history text-secondary mr-1"></i> 15 Riwayat Transaksi Uang Saku Terakhir</h6>
                                    <div class="table-responsive border rounded-3 mb-4">
                                        <table class="table table-hover table-striped table-sm mb-0 small">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">#</th>
                                                    <th style="width: 140px;">Waktu</th>
                                                    <th style="width: 90px;" class="text-center">Jenis</th>
                                                    <th style="width: 130px;" class="text-right">Nominal</th>
                                                    <th>Keterangan / Lokasi</th>
                                                </tr>
                                            </thead>
                                            <tbody id="stat-table-mutasi">
                                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat transaksi uang saku.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <h6 class="font-weight-bold text-dark mt-3 mb-2"><i class="fas fa-file-invoice text-info mr-1"></i> Riwayat Tagihan & Biaya Pendidikan Santri</h6>
                                    <div class="table-responsive border rounded-3">
                                        <table class="table table-hover table-striped table-sm mb-0 small">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">#</th>
                                                    <th>Jenis Tagihan</th>
                                                    <th style="width: 120px;">Jatuh Tempo</th>
                                                    <th style="width: 120px;" class="text-right">Total Biaya</th>
                                                    <th style="width: 120px;" class="text-right">Terbayar</th>
                                                    <th style="width: 120px;" class="text-right">Sisa</th>
                                                    <th style="width: 100px;" class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody id="stat-table-tagihan">
                                                <tr><td colspan="7" class="text-center text-muted py-3">Belum ada catatan tagihan untuk santri ini.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 2: ABSENSI -->
                                <div class="tab-pane fade" id="pill-absensi" role="tabpanel">
                                    <div class="row mb-3">
                                        <div class="col-md-4 mb-2">
                                            <div class="p-3 bg-light rounded-3 border text-center">
                                                <small class="text-muted d-block text-uppercase font-weight-bold">Tingkat Kehadiran</small>
                                                <h3 id="stat-absensi-persen" class="font-weight-bold text-primary my-1">100%</h3>
                                                <div class="progress" style="height: 10px; border-radius: 6px;">
                                                    <div id="stat-absensi-progress" class="progress-bar bg-success" style="width: 100%;"></div>
                                                </div>
                                                <small class="text-muted mt-1 d-block">Dari total <strong id="stat-absensi-total">0</strong> sesi tercatat</small>
                                            </div>
                                        </div>
                                        <div class="col-md-8 mb-2">
                                            <div class="row text-center h-100">
                                                <div class="col-3 p-1">
                                                    <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column justify-content-center">
                                                        <span class="text-success font-weight-bold h4 mb-0" id="stat-absensi-hadir">0</span>
                                                        <small class="text-muted font-weight-bold">HADIR (H)</small>
                                                    </div>
                                                </div>
                                                <div class="col-3 p-1">
                                                    <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column justify-content-center">
                                                        <span class="text-info font-weight-bold h4 mb-0" id="stat-absensi-izin">0</span>
                                                        <small class="text-muted font-weight-bold">IZIN (I)</small>
                                                    </div>
                                                </div>
                                                <div class="col-3 p-1">
                                                    <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column justify-content-center">
                                                        <span class="text-warning font-weight-bold h4 mb-0" id="stat-absensi-sakit">0</span>
                                                        <small class="text-muted font-weight-bold">SAKIT (S)</small>
                                                    </div>
                                                </div>
                                                <div class="col-3 p-1">
                                                    <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column justify-content-center">
                                                        <span class="text-danger font-weight-bold h4 mb-0" id="stat-absensi-alpa">0</span>
                                                        <small class="text-muted font-weight-bold">ALPA (A)</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <h6 class="font-weight-bold text-dark mt-3 mb-2"><i class="fas fa-list-check text-primary mr-1"></i> Log Presensi Terakhir</h6>
                                    <div class="table-responsive border rounded-3">
                                        <table class="table table-hover table-striped table-sm mb-0 small">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">#</th>
                                                    <th style="width: 180px;">Waktu Scan</th>
                                                    <th style="width: 120px;" class="text-center">Status Kehadiran</th>
                                                    <th>Keterangan</th>
                                                </tr>
                                            </thead>
                                            <tbody id="stat-table-presensi">
                                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data presensi tercatat untuk santri ini.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 3: PELANGGARAN -->
                                <div class="tab-pane fade" id="pill-pelanggaran" role="tabpanel">
                                    <div class="alert alert-light border p-3 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 rounded-3">
                                        <div>
                                            <div class="small text-muted font-weight-bold">STATUS EVALUASI KEDISIPLINAN:</div>
                                            <h5 id="stat-pelanggaran-level" class="font-weight-bold text-dark mb-0">
                                                <i class="fas fa-award text-success mr-1"></i> Teladan & Tertib
                                            </h5>
                                            <small id="stat-pelanggaran-desc" class="text-muted">Tidak ada catatan pelanggaran aktif.</small>
                                        </div>
                                        <div class="text-md-right">
                                            <span class="text-muted small">Akumulasi Poin Takzir:</span>
                                            <h3 id="stat-pelanggaran-total-poin" class="font-weight-bold text-danger mb-0">0 Poin</h3>
                                        </div>
                                    </div>

                                    <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-gavel text-danger mr-1"></i> Seluruh Catatan Pelanggaran & Tindakan Hukuman</h6>
                                    <div class="table-responsive border rounded-3">
                                        <table class="table table-hover table-striped table-sm mb-0 small">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">#</th>
                                                    <th style="width: 120px;">No. Kasus</th>
                                                    <th style="width: 140px;">Tanggal / Waktu</th>
                                                    <th>Pelanggaran & Kategori</th>
                                                    <th style="width: 90px;" class="text-center">Tingkat</th>
                                                    <th style="width: 70px;" class="text-center">Poin</th>
                                                    <th>Tindakan / Takzir</th>
                                                    <th style="width: 110px;" class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody id="stat-table-pelanggaran">
                                                <tr><td colspan="8" class="text-center text-muted py-3">Alhamdulillah, santri ini bersih dan tidak memiliki catatan pelanggaran.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 4: KESEHATAN (UKS) -->
                                <div class="tab-pane fade" id="pill-kesehatan" role="tabpanel">
                                    <div class="p-3 bg-light rounded-3 border mb-3">
                                        <h6 class="font-weight-bold text-dark mb-1"><i class="fas fa-heartbeat text-danger mr-1"></i> Riwayat Penyakit Bawaan / Alergi Santri</h6>
                                        <p id="stat-kesehatan-penyakit" class="mb-0 text-muted">Tidak ada catatan penyakit khusus.</p>
                                    </div>

                                    <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-clinic-medical text-success mr-1"></i> Catatan Rekam Medis & Berobat di UKS</h6>
                                    <div class="table-responsive border rounded-3 mb-3">
                                        <table class="table table-hover table-striped table-sm mb-0 small">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">#</th>
                                                    <th style="width: 160px;">Tanggal Mulai - Selesai</th>
                                                    <th>Keluhan & Diagnosa</th>
                                                    <th style="width: 80px;" class="text-center">Suhu</th>
                                                    <th>Obat / Tindakan</th>
                                                    <th style="width: 100px;" class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody id="stat-table-sakit">
                                                <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada riwayat catatan sakit di pos kesehatan UKS.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div id="stat-box-haid" style="display: none;">
                                        <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-calendar-times text-warning mr-1"></i> Catatan Periode Udzur / Haid Santriwati</h6>
                                        <div class="table-responsive border rounded-3">
                                            <table class="table table-hover table-striped table-sm mb-0 small">
                                                <thead class="bg-light">
                                                    <tr>
                                                        <th style="width: 40px;" class="text-center">#</th>
                                                        <th style="width: 180px;">Periode Mulai - Selesai</th>
                                                        <th>Status Udzur</th>
                                                        <th>Keterangan</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="stat-table-haid">
                                                    <tr><td colspan="4" class="text-center text-muted py-2">Belum ada catatan udzur haid.</td></tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 5: PERIZINAN & KUNJUNGAN -->
                                <div class="tab-pane fade" id="pill-perizinan" role="tabpanel">
                                    <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-door-open text-warning mr-1"></i> Riwayat Izin Pulang Santri</h6>
                                    <div class="table-responsive border rounded-3 mb-4">
                                        <table class="table table-hover table-striped table-sm mb-0 small">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">#</th>
                                                    <th style="width: 120px;">No. Surat</th>
                                                    <th style="width: 140px;">Tgl Pulang</th>
                                                    <th style="width: 140px;">Rencana Kembali</th>
                                                    <th style="width: 140px;">Kembali Aktual</th>
                                                    <th>Alasan & Penjemput</th>
                                                    <th style="width: 110px;" class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody id="stat-table-pulang">
                                                <tr><td colspan="7" class="text-center text-muted py-3">Belum ada riwayat izin pulang untuk santri ini.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-walking text-success mr-1"></i> Riwayat Kunjungan / Sambangan Wali</h6>
                                    <div class="table-responsive border rounded-3">
                                        <table class="table table-hover table-striped table-sm mb-0 small">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">#</th>
                                                    <th style="width: 130px;">No. Kunjungan</th>
                                                    <th style="width: 160px;">Penjenguk & Hubungan</th>
                                                    <th style="width: 140px;">Waktu Masuk</th>
                                                    <th style="width: 140px;">Waktu Keluar</th>
                                                    <th>Keperluan & Barang Titipan</th>
                                                    <th style="width: 110px;" class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody id="stat-table-kunjungan">
                                                <tr><td colspan="7" class="text-center text-muted py-3">Belum ada riwayat kunjungan wali santri tercatat.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 6: BIODATA & PRESTASI -->
                                <div class="tab-pane fade" id="pill-biodata" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <div class="p-3 bg-light rounded-3 border h-100">
                                                <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-trophy text-warning mr-1"></i> Prestasi & Program Santri</h6>
                                                <div class="mb-2 small">
                                                    <span class="text-muted">Program Tahfidz:</span> <strong id="stat-biodata-tahfidz" class="text-dark">Bukan Tahfidz</strong>
                                                </div>
                                                <div class="mb-2 small">
                                                    <span class="text-muted">Kategori Prestasi:</span> <strong id="stat-biodata-kategori-prestasi" class="text-dark">-</strong>
                                                </div>
                                                <div class="mb-3 small">
                                                    <span class="text-muted">Prestasi Utama:</span> <strong id="stat-biodata-prestasi-utama" class="text-primary">-</strong>
                                                </div>
                                                <div class="small font-weight-bold text-dark mb-1">Daftar Prestasi & Piagam:</div>
                                                <div id="stat-biodata-list-prestasi" class="small text-muted">
                                                    <em>Tidak ada piagam prestasi tambahan.</em>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <div class="p-3 bg-light rounded-3 border h-100">
                                                <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-graduation-cap text-primary mr-1"></i> Data Akademik & Asrama</h6>
                                                <table class="table table-sm table-borderless mb-0 small">
                                                    <tr><td class="text-muted" style="width: 140px;">Unit Pendidikan</td><td>: <strong id="stat-akademik-unit" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Kelas Aktif</td><td>: <strong id="stat-akademik-kelas" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Wali Kelas</td><td>: <strong id="stat-akademik-wali-kelas" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Domisili / Mukim</td><td>: <strong id="stat-akademik-mukim" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Komplek & Kamar</td><td>: <strong id="stat-akademik-kamar" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Tanggal Masuk</td><td>: <strong id="stat-akademik-tgl-masuk" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Lama Mondok</td><td>: <span id="stat-akademik-lama-mondok" class="badge badge-success px-2 py-1">-</span></td></tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="p-3 bg-light rounded-3 border mt-2">
                                        <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-user text-secondary mr-1"></i> Biodata Pribadi & Orang Tua Lengkap</h6>
                                        <div class="row small">
                                            <div class="col-md-6">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr><td class="text-muted" style="width: 120px;">NIK</td><td>: <strong id="stat-bio-nik" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">No. KK</td><td>: <strong id="stat-bio-kk" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Anak Ke-</td><td>: <strong id="stat-bio-anak-ke" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Golongan Darah</td><td>: <strong id="stat-bio-darah" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Cita-cita & Hobi</td><td>: <span id="stat-bio-cita" class="text-dark">-</span></td></tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr><td class="text-muted" style="width: 120px;">Nama Ayah</td><td>: <strong id="stat-bio-ayah" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Pekerjaan Ayah</td><td>: <span id="stat-bio-kerja-ayah" class="text-dark">-</span></td></tr>
                                                    <tr><td class="text-muted">Nama Ibu</td><td>: <strong id="stat-bio-ibu" class="text-dark">-</strong></td></tr>
                                                    <tr><td class="text-muted">Pekerjaan Ibu</td><td>: <span id="stat-bio-kerja-ibu" class="text-dark">-</span></td></tr>
                                                    <tr><td class="text-muted">Alamat Rumah</td><td>: <span id="stat-bio-alamat" class="text-dark">-</span></td></tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grid Rincian Kontak Wali & Catatan Keamanan -->
                <div class="row g-3 mb-4">
                    <!-- Orang Tua / Wali -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                            <div class="card-body p-3 p-lg-4">
                                <h6 class="fw-bold text-dark mb-3 d-flex align-items-center justify-content-between">
                                    <span><i class="fas fa-user-friends text-success me-2"></i> Orang Tua & Kontak Wali</span>
                                </h6>
                                <table class="table table-sm table-borderless mb-2 small">
                                    <tr>
                                        <td class="text-muted" style="width: 100px;">Nama Ayah</td>
                                        <td>: <strong id="res-ayah" class="text-dark">-</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Nama Ibu</td>
                                        <td>: <strong id="res-ibu" class="text-dark">-</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">No. WhatsApp</td>
                                        <td>: <strong id="res-nohp" class="text-dark">-</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Alamat Asal</td>
                                        <td>: <span id="res-alamat" class="text-muted">-</span></td>
                                    </tr>
                                </table>

                                <div class="mt-3">
                                    <a id="btn-wa-wali" href="#" target="_blank" class="btn btn-sm btn-outline-success fw-bold w-100" style="border-radius: 8px;">
                                        <i class="fab fa-whatsapp me-1"></i> Hubungi WhatsApp Wali
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistik Kedisiplinan & Takzir -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                            <div class="card-body p-3 p-lg-4">
                                <h6 class="fw-bold text-dark mb-3">
                                    <i class="fas fa-shield-alt text-primary me-2"></i> Catatan Kamtib & Kunjungan
                                </h6>
                                <div class="row g-2 text-center mb-3">
                                    <div class="col-6">
                                        <div class="p-2 rounded-3 bg-light border">
                                            <small class="text-muted d-block">Poin Pelanggaran</small>
                                            <span id="res-poin-takzir" class="fw-bold fs-5 text-danger">0 Poin</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded-3 bg-light border">
                                            <small class="text-muted d-block">Riwayat Kunjungan</small>
                                            <span id="res-total-kunjungan" class="fw-bold fs-5 text-success">0 Kali</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="small text-muted">
                                    <div class="fw-semibold text-dark mb-1">Riwayat Kunjungan Terakhir:</div>
                                    <div id="res-list-kunjungan" class="ps-1">
                                        <em>Belum ada catatan kunjungan.</em>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 16px; background: #ffffff;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" id="btn-action-bar-stat" class="btn btn-outline-success font-weight-bold px-3 py-2 shadow-sm rounded-pill">
                                <i class="fas fa-chart-pie mr-1"></i> <span id="text-action-bar-stat">Lihat Statistik</span>
                            </button>
                            <a id="btn-catat-kunjungan" href="#" class="btn btn-success fw-bold px-3 py-2 shadow-sm" style="border-radius: 10px; background: linear-gradient(135deg, #087443 0%, #05522f 100%);">
                                <i class="fas fa-user-plus me-1"></i> Catat Penjengukan Wali
                            </a>
                            <a id="btn-catat-izin" href="#" class="btn btn-warning text-dark fw-bold px-3 py-2 shadow-sm" style="border-radius: 10px;">
                                <i class="fas fa-door-open me-1"></i> Catat Izin Pulang
                            </a>
                            <a id="btn-view-detail" href="#" class="btn btn-outline-secondary fw-semibold px-3 py-2" style="border-radius: 10px;">
                                <i class="fas fa-external-link-alt me-1"></i> Detail Profil
                            </a>
                        </div>
                        <button type="button" id="btn-reset-scan" class="btn btn-light fw-bold px-3 py-2 border text-muted" style="border-radius: 10px;">
                            <i class="fas fa-redo me-1"></i> Scan Santri Lain
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBarcode = document.getElementById('input-barcode');
    const btnProsesManual = document.getElementById('btn-proses-manual');
    const alertScan = document.getElementById('alert-scan');
    const scanIndicator = document.getElementById('scan-indicator');
    const panelEmpty = document.getElementById('panel-empty');
    const panelSantri = document.getElementById('panel-santri');
    const btnResetScan = document.getElementById('btn-reset-scan');

    const btnToggleStatistik = document.getElementById('btn-toggle-statistik');
    const btnActionBarStat = document.getElementById('btn-action-bar-stat');
    const panelStatistik = document.getElementById('panel-statistik-santri');
    const badgeStatIndicator = document.getElementById('badge-stat-indicator');
    let isStatistikVisible = false;

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function toggleStatistik(forceState) {
        if (typeof forceState === 'boolean') {
            isStatistikVisible = forceState;
        } else {
            isStatistikVisible = !isStatistikVisible;
        }

        if (isStatistikVisible) {
            panelStatistik.style.display = 'block';
            if (btnToggleStatistik) {
                btnToggleStatistik.className = 'btn btn-outline-danger font-weight-bold px-3 py-2 shadow-sm rounded-pill';
                btnToggleStatistik.innerHTML = '<i class="fas fa-eye-slash mr-1"></i> Sembunyikan Statistik';
            }
            if (badgeStatIndicator) {
                badgeStatIndicator.className = 'badge badge-success px-2 py-1 rounded-pill small';
                badgeStatIndicator.innerHTML = '<i class="fas fa-check-circle mr-1"></i> AKTIF';
            }
            if (btnActionBarStat) {
                btnActionBarStat.className = 'btn btn-outline-danger font-weight-bold px-3 py-2 shadow-sm rounded-pill';
                btnActionBarStat.innerHTML = '<i class="fas fa-eye-slash mr-1"></i> Tutup Statistik';
            }
        } else {
            panelStatistik.style.display = 'none';
            if (btnToggleStatistik) {
                btnToggleStatistik.className = 'btn btn-success font-weight-bold px-3 py-2 shadow-sm rounded-pill';
                btnToggleStatistik.innerHTML = '<i class="fas fa-chart-pie mr-1"></i> Lihat Statistik Lengkap';
            }
            if (badgeStatIndicator) {
                badgeStatIndicator.className = 'badge badge-secondary px-2 py-1 rounded-pill small';
                badgeStatIndicator.innerHTML = '<i class="fas fa-circle mr-1 fa-xs"></i> Nonaktif';
            }
            if (btnActionBarStat) {
                btnActionBarStat.className = 'btn btn-outline-success font-weight-bold px-3 py-2 shadow-sm rounded-pill';
                btnActionBarStat.innerHTML = '<i class="fas fa-chart-pie mr-1"></i> <span id="text-action-bar-stat">Lihat Statistik</span>';
            }
        }
    }

    if (btnToggleStatistik) {
        btnToggleStatistik.addEventListener('click', function() {
            toggleStatistik();
        });
    }

    if (btnActionBarStat) {
        btnActionBarStat.addEventListener('click', function() {
            toggleStatistik();
            if (isStatistikVisible) {
                panelStatistik.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    const ajaxUrl = '<?= Url::to(['/santri/cari-barcode']) ?>';
    const csrfToken = '<?= Yii::$app->request->csrfToken ?>';

    // Audio Web API Feedback
    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    function playBeep(type) {
        if (audioCtx.state === 'suspended') { audioCtx.resume(); }
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);

        if (type === 'success') {
            osc.type = 'sine'; osc.frequency.value = 880;
            gain.gain.setValueAtTime(0.5, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.25);
            osc.start(audioCtx.currentTime); osc.stop(audioCtx.currentTime + 0.25);
        } else if (type === 'warning') {
            osc.type = 'square'; osc.frequency.value = 440;
            gain.gain.setValueAtTime(0.4, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.35);
            osc.start(audioCtx.currentTime); osc.stop(audioCtx.currentTime + 0.35);
        } else {
            osc.type = 'sawtooth'; osc.frequency.value = 180;
            gain.gain.setValueAtTime(0.6, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.4);
            osc.start(audioCtx.currentTime); osc.stop(audioCtx.currentTime + 0.4);
        }
    }

    function setAlert(msg, type) {
        alertScan.style.display = 'block';
        alertScan.className = 'mt-3 p-3 rounded-3 text-center small fw-bold alert-' + (type === 'success' ? 'success bg-success bg-opacity-10 text-success' : 'danger bg-danger bg-opacity-10 text-danger');
        alertScan.innerHTML = (type === 'success' ? '<i class="fas fa-check-circle me-1"></i> ' : '<i class="fas fa-times-circle me-1"></i> ') + msg;
    }

    function prosesCari(barcodeVal) {
        barcodeVal = (barcodeVal || '').trim();
        if (!barcodeVal) {
            setAlert('Masukkan atau scan barcode terlebih dahulu!', 'danger');
            inputBarcode.focus();
            return;
        }

        scanIndicator.className = 'badge bg-warning bg-opacity-10 text-warning fw-bold px-2 py-1 rounded-pill small';
        scanIndicator.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Mencari...';

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                barcode: barcodeVal,
                '_csrf-backend': csrfToken
            },
            success: function(res) {
                if (res.success && res.santri) {
                    playBeep('success');
                    setAlert(res.message, 'success');
                    renderDataSantri(res.santri);
                } else {
                    playBeep('error');
                    setAlert(res.message || 'Santri tidak ditemukan!', 'danger');
                    panelEmpty.style.display = 'flex';
                    panelSantri.style.display = 'none';
                    toggleStatistik(false);
                }
                scanIndicator.className = 'badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1 rounded-pill small';
                scanIndicator.innerHTML = '<i class="fas fa-circle text-success me-1 fa-xs"></i> Siap Scan';
                inputBarcode.select();
            },
            error: function(xhr) {
                playBeep('error');
                setAlert('Gagal menghubungi server. Periksa koneksi!', 'danger');
                scanIndicator.className = 'badge bg-danger bg-opacity-10 text-danger fw-bold px-2 py-1 rounded-pill small';
                scanIndicator.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> Error';
            }
        });
    }

    function renderDataSantri(s) {
        panelEmpty.style.display = 'none';
        panelSantri.style.display = 'block';

        // Identitas Utama
        document.getElementById('res-foto').src = s.foto;
        document.getElementById('res-nama').innerText = s.nama;
        document.getElementById('res-nis').innerText = s.nis;
        document.getElementById('res-barcode').innerText = s.barcode;
        document.getElementById('res-unit-badge').innerText = s.unit;
        document.getElementById('res-kelas-badge').innerText = 'Kelas: ' + s.kelas;
        document.getElementById('res-komplek').innerText = s.komplek;
        document.getElementById('res-kamar').innerText = s.kamar;

        const genderBadge = document.getElementById('res-gender-badge');
        if (s.jenis_kelamin === 'Laki-laki' || s.jenis_kelamin === 'L') {
            genderBadge.className = 'position-absolute bottom-0 end-0 badge bg-primary rounded-pill px-2 py-1 shadow-sm';
            genderBadge.innerText = 'Laki-laki';
        } else {
            genderBadge.className = 'position-absolute bottom-0 end-0 badge bg-pink text-white rounded-pill px-2 py-1 shadow-sm';
            genderBadge.style.background = '#d63384';
            genderBadge.innerText = 'Perempuan';
        }

        // Status Keberadaan Banner
        const banner = document.getElementById('banner-status-keberadaan');
        const bannerIcon = document.getElementById('banner-status-icon');
        const bannerText = document.getElementById('banner-status-text');
        const bannerSub = document.getElementById('banner-status-sub');
        const cardAlertPulang = document.getElementById('card-alert-pulang');
        const cardAlertKunjungan = document.getElementById('card-alert-kunjungan');

        cardAlertPulang.style.display = 'none';
        cardAlertKunjungan.style.display = 'none';

        if (s.info_pulang) {
            // Sedang izin pulang
            banner.style.background = s.info_pulang.is_terlambat ? 'linear-gradient(135deg, #7f1d1d, #dc2626)' : 'linear-gradient(135deg, #b45309, #f59e0b)';
            bannerIcon.className = s.info_pulang.is_terlambat ? 'fas fa-exclamation-circle fa-lg' : 'fas fa-home fa-lg';
            bannerText.innerText = s.info_pulang.is_terlambat ? 'PERINGATAN: TERLAMBAT KEMBALI KE PONDOK' : 'SEDANG IZIN PULANG KE RUMAH';
            bannerSub.className = 'badge bg-white text-danger fw-bold px-3 py-1 rounded-pill small';
            bannerSub.innerText = s.info_pulang.status;

            cardAlertPulang.style.display = 'block';
            document.getElementById('alert-pulang-title').innerText = s.info_pulang.is_terlambat ? '⚠️ Santri Melewati Batas Waktu Kepulangan!' : 'ℹ️ Santri Memiliki Izin Pulang Aktif';
            document.getElementById('alert-pulang-desc').innerHTML = 
                '<b>No. Surat:</b> ' + escapeHtml(s.info_pulang.nomor_surat) + '<br>' +
                '<b>Tanggal Pulang:</b> ' + escapeHtml(s.info_pulang.tanggal_pulang) + ' &bull; <b>Rencana Kembali:</b> <span class="fw-bold ' + (s.info_pulang.is_terlambat ? 'text-danger' : 'text-primary') + '">' + escapeHtml(s.info_pulang.tanggal_kembali_rencana) + '</span><br>' +
                '<b>Alasan:</b> ' + escapeHtml(s.info_pulang.alasan) + '<br>' +
                '<b>Penjemput:</b> ' + escapeHtml(s.info_pulang.nama_penjemput) + ' (Telp: ' + escapeHtml(s.info_pulang.no_telp_penjemput) + ')';
        } else if (s.info_kunjungan) {
            // Sedang dijenguk wali
            banner.style.background = 'linear-gradient(135deg, #065f46, #059669)';
            bannerIcon.className = 'fas fa-walking fa-lg';
            bannerText.innerText = 'SEDANG MENERIMA KUNJUNGAN WALI SANTRI';
            bannerSub.className = 'badge bg-white text-success fw-bold px-3 py-1 rounded-pill small';
            bannerSub.innerText = 'Kunjungan Aktif';

            cardAlertKunjungan.style.display = 'block';
            document.getElementById('alert-kunjungan-desc').innerHTML = 
                '<b>Penjenguk:</b> ' + escapeHtml(s.info_kunjungan.nama_penjenguk) + ' (' + escapeHtml(s.info_kunjungan.hubungan) + ')<br>' +
                '<b>Check-In:</b> ' + escapeHtml(s.info_kunjungan.waktu_masuk) + ' (' + escapeHtml(s.info_kunjungan.durasi) + ' lalu)<br>' +
                '<b>Rombongan:</b> ' + escapeHtml(s.info_kunjungan.jumlah_pengunjung) + ' Orang &bull; <b>Keperluan:</b> ' + escapeHtml(s.info_kunjungan.keperluan || 'Sambangan');
        } else {
            // Di Pesantren Normal
            banner.style.background = 'linear-gradient(135deg, #022c16 0%, #064e29 60%, #087443 100%)';
            bannerIcon.className = 'fas fa-check-circle fa-lg';
            bannerText.innerText = 'BERADA DI PESANTREN';
            bannerSub.className = 'badge bg-white text-success fw-bold px-3 py-1 rounded-pill small';
            bannerSub.innerText = 'Status Normal';
        }

        // Orang Tua
        document.getElementById('res-ayah').innerText = s.nama_ayah;
        document.getElementById('res-ibu').innerText = s.nama_ibu;
        document.getElementById('res-nohp').innerText = s.no_telepon_wali;
        document.getElementById('res-alamat').innerText = s.alamat;

        const btnWa = document.getElementById('btn-wa-wali');
        if (s.no_telepon_wali && s.no_telepon_wali !== '-') {
            let cleanPhone = s.no_telepon_wali.replace(/\D/g, '');
            if (cleanPhone.startsWith('0')) cleanPhone = '62' + cleanPhone.substring(1);
            btnWa.href = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent('Assalamu\'alaikum Wr. Wb., Wali Santri ananda ' + s.nama);
            btnWa.classList.remove('disabled');
        } else {
            btnWa.href = '#';
            btnWa.classList.add('disabled');
        }

        // Statistik Ringkas Bawah
        document.getElementById('res-poin-takzir').innerText = (s.poin_pelanggaran || 0) + ' Poin';
        document.getElementById('res-total-kunjungan').innerText = (s.riwayat_kunjungan ? s.riwayat_kunjungan.length : 0) + ' Kali';

        // Riwayat Kunjungan Bawah
        const listKunjunganEl = document.getElementById('res-list-kunjungan');
        if (s.riwayat_kunjungan && s.riwayat_kunjungan.length > 0) {
            let htmlList = '<ul class="list-unstyled mb-0">';
            s.riwayat_kunjungan.forEach(function(rk) {
                htmlList += '<li class="mb-1 pb-1 border-bottom d-flex justify-content-between align-items-center">' +
                    '<span><b>' + escapeHtml(rk.penjenguk) + '</b> (' + escapeHtml(rk.hubungan) + ')</span>' +
                    '<small class="text-muted">' + escapeHtml(rk.waktu) + '</small>' +
                    '</li>';
            });
            htmlList += '</ul>';
            listKunjunganEl.innerHTML = htmlList;
        } else {
            listKunjunganEl.innerHTML = '<em>Belum ada catatan kunjungan terdahulu.</em>';
        }

        // Action URLs
        document.getElementById('btn-catat-kunjungan').href = s.url_kunjungan;
        document.getElementById('btn-catat-izin').href = s.url_izin_pulang;
        document.getElementById('btn-view-detail').href = s.url_detail;

        // ==========================================
        // RENDER DETAIL STATISTIK LENGKAP DARI SERVER
        // ==========================================
        const st = s.statistik;
        if (st) {
            // 1. KPI CARDS
            if (st.keuangan) {
                document.getElementById('stat-card-saldo').innerText = formatRupiah(st.keuangan.saldo);
                document.getElementById('stat-card-limit').innerText = formatRupiah(st.keuangan.limit_harian);
                const cardSisaKuota = document.getElementById('stat-card-sisa-kuota');
                if (cardSisaKuota) cardSisaKuota.innerText = formatRupiah(st.keuangan.sisa_kuota_hari_ini);
                
                // SPP Card
                if (st.keuangan.spp) {
                    const cardSppSisa = document.getElementById('stat-card-spp-sisa');
                    if (cardSppSisa) cardSppSisa.innerText = formatRupiah(st.keuangan.spp.sisa);
                    const sppBadge = document.getElementById('stat-card-spp-badge');
                    if (sppBadge) {
                        if (st.keuangan.spp.status === 'Lunas') {
                            sppBadge.className = 'badge badge-success px-2 py-0';
                            sppBadge.innerText = 'Lunas';
                        } else {
                            sppBadge.className = 'badge badge-danger px-2 py-0';
                            sppBadge.innerText = 'Ada Tunggakan';
                        }
                    }
                    const cardSppTerbayar = document.getElementById('stat-card-spp-terbayar');
                    if (cardSppTerbayar) cardSppTerbayar.innerText = formatRupiah(st.keuangan.spp.terbayar);
                }
            }

            if (st.absensi) {
                const elPersen = document.getElementById('stat-card-persen-hadir');
                if (elPersen) elPersen.innerText = st.absensi.persentase + '%';
                const elCardHadir = document.getElementById('stat-card-hadir');
                if (elCardHadir) elCardHadir.innerText = st.absensi.hadir ?? 0;
                const elCardIzin = document.getElementById('stat-card-izin');
                if (elCardIzin) elCardIzin.innerText = st.absensi.izin ?? 0;
                const elCardSakit = document.getElementById('stat-card-sakit');
                if (elCardSakit) elCardSakit.innerText = st.absensi.sakit ?? 0;
                const elCardAlpa = document.getElementById('stat-card-alpa');
                if (elCardAlpa) elCardAlpa.innerText = st.absensi.alpa ?? 0;
            }

            if (st.pelanggaran) {
                const elPoin = document.getElementById('stat-card-poin');
                if (elPoin) elPoin.innerText = st.pelanggaran.total_poin + ' Poin';
                const elLevelBadge = document.getElementById('stat-card-level-badge');
                if (elLevelBadge && st.pelanggaran.evaluasi) {
                    elLevelBadge.innerText = st.pelanggaran.evaluasi.level || 'Tertib';
                    const warna = st.pelanggaran.evaluasi.warna || 'light';
                    elLevelBadge.className = 'badge badge-' + (warna === 'success' ? 'success' : (warna === 'warning' ? 'warning text-dark' : (warna === 'danger' || warna === 'dark' ? 'danger' : 'light text-dark'))) + ' font-weight-bold px-2 py-0';
                }
                const elKasus = document.getElementById('stat-card-kasus-count');
                if (elKasus) elKasus.innerText = st.pelanggaran.jumlah_kasus ?? 0;
                const tabPel = document.getElementById('tab-count-pelanggaran');
                if (tabPel) tabPel.innerText = st.pelanggaran.jumlah_kasus ?? 0;
            }

            // 2. TAB 1: KEUANGAN & SPP
            if (st.keuangan) {
                const elSaldo = document.getElementById('detail-saldo') || document.getElementById('detail-saldo-utama');
                if (elSaldo) elSaldo.innerText = formatRupiah(st.keuangan.saldo);

                const elLimit = document.getElementById('detail-limit') || document.getElementById('detail-limit-harian');
                if (elLimit) elLimit.innerText = formatRupiah(st.keuangan.limit_harian);

                const elTerpakai = document.getElementById('detail-terpakai');
                if (elTerpakai) elTerpakai.innerText = formatRupiah(st.keuangan.terpakai_hari_ini);

                const elSisaKuota = document.getElementById('detail-sisa-kuota');
                if (elSisaKuota) elSisaKuota.innerText = formatRupiah(st.keuangan.sisa_kuota_hari_ini);

                const elTotalMasuk = document.getElementById('detail-total-masuk');
                if (elTotalMasuk) elTotalMasuk.innerText = formatRupiah(st.keuangan.total_masuk);

                const elTotalKeluar = document.getElementById('detail-total-keluar');
                if (elTotalKeluar) elTotalKeluar.innerText = formatRupiah(st.keuangan.total_keluar);

                if (st.keuangan.spp) {
                    const dSppStatus = document.getElementById('detail-spp-status');
                    if (dSppStatus) {
                        dSppStatus.className = 'badge ' + (st.keuangan.spp.status === 'Lunas' ? 'badge-success' : 'badge-danger') + ' px-2 py-1';
                        dSppStatus.innerText = st.keuangan.spp.status;
                    }

                    const elSppTotal = document.getElementById('detail-spp-total');
                    if (elSppTotal) elSppTotal.innerText = formatRupiah(st.keuangan.spp.total_tagihan);

                    const elSppTerbayar = document.getElementById('detail-spp-terbayar');
                    if (elSppTerbayar) elSppTerbayar.innerText = formatRupiah(st.keuangan.spp.terbayar);

                    const elSppSisa = document.getElementById('detail-spp-sisa');
                    if (elSppSisa) elSppSisa.innerText = formatRupiah(st.keuangan.spp.sisa);

                    const elCountLunas = document.getElementById('detail-spp-count-lunas');
                    if (elCountLunas) elCountLunas.innerText = st.keuangan.spp.jumlah_lunas + ' Tagihan';

                    const elCountBelum = document.getElementById('detail-spp-count-belum');
                    if (elCountBelum) elCountBelum.innerText = st.keuangan.spp.jumlah_belum + ' Tagihan';
                }

                // Table Mutasi Uang Saku
                const tblMutasi = document.getElementById('stat-table-mutasi');
                if (st.keuangan.mutasi && st.keuangan.mutasi.length > 0) {
                    let mutasiHtml = '';
                    st.keuangan.mutasi.forEach(function(m, idx) {
                        const isKredit = (m.jenis === 'Kredit' || m.jenis === 'Masuk');
                        mutasiHtml += '<tr>' +
                            '<td class="text-center font-weight-bold">' + (idx + 1) + '</td>' +
                            '<td>' + escapeHtml(m.waktu) + '</td>' +
                            '<td class="text-center"><span class="badge badge-' + (isKredit ? 'success' : 'danger') + ' px-2 py-1">' + escapeHtml(m.jenis) + '</span></td>' +
                            '<td class="text-right font-weight-bold ' + (isKredit ? 'text-success' : 'text-danger') + '">' + (isKredit ? '+ ' : '- ') + formatRupiah(m.nominal) + '</td>' +
                            '<td>' + escapeHtml(m.catatan || '-') + '</td>' +
                        '</tr>';
                    });
                    tblMutasi.innerHTML = mutasiHtml;
                } else {
                    tblMutasi.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3"><i class="fas fa-info-circle mr-1"></i> Belum ada riwayat transaksi uang saku.</td></tr>';
                }

                // Table Tagihan SPP
                const tblTagihan = document.getElementById('stat-table-tagihan');
                if (st.keuangan.spp && st.keuangan.spp.daftar && st.keuangan.spp.daftar.length > 0) {
                    let tagihanHtml = '';
                    st.keuangan.spp.daftar.forEach(function(tg, idx) {
                        const isLunas = (tg.status === 'Lunas');
                        tagihanHtml += '<tr>' +
                            '<td class="text-center font-weight-bold">' + (idx + 1) + '</td>' +
                            '<td><strong class="text-dark">' + escapeHtml(tg.nama) + '</strong></td>' +
                            '<td>' + escapeHtml(tg.jatuh_tempo || '-') + '</td>' +
                            '<td class="text-right font-weight-bold">' + formatRupiah(tg.total) + '</td>' +
                            '<td class="text-right text-success font-weight-bold">' + formatRupiah(tg.terbayar) + '</td>' +
                            '<td class="text-right ' + (tg.sisa > 0 ? 'text-danger font-weight-bold' : 'text-muted') + '">' + formatRupiah(tg.sisa) + '</td>' +
                            '<td class="text-center"><span class="badge badge-' + (isLunas ? 'success' : 'warning') + ' px-2 py-1">' + escapeHtml(tg.status) + '</span></td>' +
                        '</tr>';
                    });
                    tblTagihan.innerHTML = tagihanHtml;
                } else {
                    tblTagihan.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-info-circle mr-1"></i> Belum ada catatan tagihan untuk santri ini.</td></tr>';
                }
            }

            // 3. TAB 2: ABSENSI
            if (st.absensi) {
                document.getElementById('stat-absensi-persen').innerText = st.absensi.persentase + '%';
                const progressBar = document.getElementById('stat-absensi-progress');
                progressBar.style.width = st.absensi.persentase + '%';
                if (st.absensi.persentase >= 85) {
                    progressBar.className = 'progress-bar bg-success';
                } else if (st.absensi.persentase >= 70) {
                    progressBar.className = 'progress-bar bg-warning';
                } else {
                    progressBar.className = 'progress-bar bg-danger';
                }

                document.getElementById('stat-absensi-total').innerText = st.absensi.total;
                document.getElementById('stat-absensi-hadir').innerText = st.absensi.hadir;
                document.getElementById('stat-absensi-izin').innerText = st.absensi.izin;
                document.getElementById('stat-absensi-sakit').innerText = st.absensi.sakit;
                document.getElementById('stat-absensi-alpa').innerText = st.absensi.alpa;

                const tblPresensi = document.getElementById('stat-table-presensi');
                if (st.absensi.daftar && st.absensi.daftar.length > 0) {
                    let presensiHtml = '';
                    st.absensi.daftar.forEach(function(p, idx) {
                        let stBadge = 'badge-secondary';
                        if (p.status === 'Hadir') stBadge = 'badge-success';
                        else if (p.status === 'Izin') stBadge = 'badge-info';
                        else if (p.status === 'Sakit') stBadge = 'badge-warning';
                        else if (p.status === 'Alpa') stBadge = 'badge-danger';

                        presensiHtml += '<tr>' +
                            '<td class="text-center font-weight-bold">' + (idx + 1) + '</td>' +
                            '<td>' + escapeHtml(p.waktu) + '</td>' +
                            '<td class="text-center"><span class="badge ' + stBadge + ' px-2 py-1 font-weight-bold">' + escapeHtml(p.status) + '</span></td>' +
                            '<td>' + escapeHtml(p.keterangan || '-') + '</td>' +
                        '</tr>';
                    });
                    tblPresensi.innerHTML = presensiHtml;
                } else {
                    tblPresensi.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3"><i class="fas fa-info-circle mr-1"></i> Belum ada data presensi tercatat untuk santri ini.</td></tr>';
                }
            }

            // 4. TAB 3: PELANGGARAN
            if (st.pelanggaran) {
                if (st.pelanggaran.evaluasi) {
                    const ev = st.pelanggaran.evaluasi;
                    let iconHtml = '<i class="fas fa-check-circle text-success mr-1"></i> ';
                    if (ev.warna === 'warning') iconHtml = '<i class="fas fa-exclamation-circle text-warning mr-1"></i> ';
                    else if (ev.warna === 'danger') iconHtml = '<i class="fas fa-exclamation-triangle text-danger mr-1"></i> ';
                    else if (ev.warna === 'dark') iconHtml = '<i class="fas fa-ban text-danger mr-1"></i> ';

                    document.getElementById('stat-pelanggaran-level').innerHTML = iconHtml + escapeHtml(ev.level);
                    document.getElementById('stat-pelanggaran-desc').innerText = ev.deskripsi;
                }

                document.getElementById('stat-pelanggaran-total-poin').innerText = st.pelanggaran.total_poin + ' Poin';

                const tblPelanggaran = document.getElementById('stat-table-pelanggaran');
                if (st.pelanggaran.daftar && st.pelanggaran.daftar.length > 0) {
                    let pelanggaranHtml = '';
                    st.pelanggaran.daftar.forEach(function(pel, idx) {
                        pelanggaranHtml += '<tr>' +
                            '<td class="text-center font-weight-bold">' + (idx + 1) + '</td>' +
                            '<td><code>' + escapeHtml(pel.nomor) + '</code></td>' +
                            '<td>' + escapeHtml(pel.waktu) + '</td>' +
                            '<td><strong class="text-dark">' + escapeHtml(pel.pelanggaran) + '</strong><br><small class="text-muted">' + escapeHtml(pel.kategori) + '</small></td>' +
                            '<td class="text-center"><span class="badge badge-secondary px-2 py-1">' + escapeHtml(pel.tingkat) + '</span></td>' +
                            '<td class="text-center"><span class="badge badge-danger px-2 py-1 font-weight-bold">+' + pel.poin + '</span></td>' +
                            '<td>' + escapeHtml(pel.tindakan || '-') + '</td>' +
                            '<td class="text-center"><span class="badge badge-' + (pel.status === 'Selesai' ? 'success' : 'warning') + ' px-2 py-1">' + escapeHtml(pel.status) + '</span></td>' +
                        '</tr>';
                    });
                    tblPelanggaran.innerHTML = pelanggaranHtml;
                } else {
                    tblPelanggaran.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-3"><i class="fas fa-smile text-success mr-1"></i> Alhamdulillah, santri ini bersih dan tidak memiliki catatan pelanggaran.</td></tr>';
                }
            }

            // 5. TAB 4: KESEHATAN UKS
            if (st.kesehatan) {
                document.getElementById('stat-kesehatan-penyakit').innerText = st.kesehatan.penyakit_bawaan || 'Tidak ada catatan penyakit khusus / bawaan.';

                const tblSakit = document.getElementById('stat-table-sakit');
                if (st.kesehatan.rekam_sakit && st.kesehatan.rekam_sakit.length > 0) {
                    let sakitHtml = '';
                    st.kesehatan.rekam_sakit.forEach(function(sk, idx) {
                        sakitHtml += '<tr>' +
                            '<td class="text-center font-weight-bold">' + (idx + 1) + '</td>' +
                            '<td>' + escapeHtml(sk.tanggal_mulai) + (sk.tanggal_selesai ? ' s/d ' + escapeHtml(sk.tanggal_selesai) : ' (Masih Sakit)') + '</td>' +
                            '<td><strong class="text-dark">' + escapeHtml(sk.keluhan) + '</strong><br><small class="text-muted">Diag: ' + escapeHtml(sk.diagnosa || '-') + '</small></td>' +
                            '<td class="text-center">' + (sk.suhu ? escapeHtml(sk.suhu) + '°C' : '-') + '</td>' +
                            '<td>' + escapeHtml(sk.obat || sk.tindakan || '-') + '</td>' +
                            '<td class="text-center"><span class="badge badge-' + (sk.status === 'Sembuh' ? 'success' : 'danger') + ' px-2 py-1">' + escapeHtml(sk.status) + '</span></td>' +
                        '</tr>';
                    });
                    tblSakit.innerHTML = sakitHtml;
                } else {
                    tblSakit.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3"><i class="fas fa-heart text-success mr-1"></i> Tidak ada riwayat catatan sakit di pos kesehatan UKS.</td></tr>';
                }

                // Haid Box
                const boxHaid = document.getElementById('stat-box-haid');
                const tblHaid = document.getElementById('stat-table-haid');
                const isPerempuan = (s.jenis_kelamin === 'Perempuan' || s.jenis_kelamin === 'P');
                if (isPerempuan || (st.kesehatan.rekam_haid && st.kesehatan.rekam_haid.length > 0)) {
                    boxHaid.style.display = 'block';
                    if (st.kesehatan.rekam_haid && st.kesehatan.rekam_haid.length > 0) {
                        let haidHtml = '';
                        st.kesehatan.rekam_haid.forEach(function(hd, idx) {
                            haidHtml += '<tr>' +
                                '<td class="text-center font-weight-bold">' + (idx + 1) + '</td>' +
                                '<td>' + escapeHtml(hd.tanggal_mulai) + (hd.tanggal_selesai ? ' s/d ' + escapeHtml(hd.tanggal_selesai) : ' (Aktif)') + '</td>' +
                                '<td><span class="badge badge-' + (hd.status === 'Aktif' ? 'warning' : 'secondary') + ' px-2 py-1">' + escapeHtml(hd.status) + '</span></td>' +
                                '<td>' + escapeHtml(hd.keterangan || '-') + '</td>' +
                            '</tr>';
                        });
                        tblHaid.innerHTML = haidHtml;
                    } else {
                        tblHaid.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-2">Belum ada catatan periode udzur haid.</td></tr>';
                    }
                } else {
                    boxHaid.style.display = 'none';
                }
            }

            // 6. TAB 5: PERIZINAN & KUNJUNGAN
            if (st.perizinan) {
                // Izin Pulang
                const tblPulang = document.getElementById('stat-table-pulang');
                if (st.perizinan.izin_pulang && st.perizinan.izin_pulang.length > 0) {
                    let pulangHtml = '';
                    st.perizinan.izin_pulang.forEach(function(ip, idx) {
                        pulangHtml += '<tr>' +
                            '<td class="text-center font-weight-bold">' + (idx + 1) + '</td>' +
                            '<td><code>' + escapeHtml(ip.nomor_surat) + '</code></td>' +
                            '<td>' + escapeHtml(ip.tanggal_pulang) + '</td>' +
                            '<td><span class="' + (ip.is_terlambat ? 'text-danger font-weight-bold' : '') + '">' + escapeHtml(ip.rencana_kembali) + '</span></td>' +
                            '<td>' + (ip.tanggal_kembali ? escapeHtml(ip.tanggal_kembali) : '<span class="text-muted">Belum Kembali</span>') + '</td>' +
                            '<td>' + escapeHtml(ip.alasan) + '<br><small class="text-muted">Penjemput: ' + escapeHtml(ip.penjemput) + ' (' + escapeHtml(ip.kontak_penjemput) + ')</small></td>' +
                            '<td class="text-center"><span class="badge badge-' + (ip.status === 'Kembali' ? 'success' : (ip.is_terlambat ? 'danger' : 'warning')) + ' px-2 py-1">' + escapeHtml(ip.status) + '</span></td>' +
                        '</tr>';
                    });
                    tblPulang.innerHTML = pulangHtml;
                } else {
                    tblPulang.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-info-circle mr-1"></i> Belum ada riwayat izin pulang untuk santri ini.</td></tr>';
                }

                // Kunjungan
                const tblKunjungan = document.getElementById('stat-table-kunjungan');
                if (st.perizinan.kunjungan && st.perizinan.kunjungan.length > 0) {
                    let kunjunganHtml = '';
                    st.perizinan.kunjungan.forEach(function(kj, idx) {
                        kunjunganHtml += '<tr>' +
                            '<td class="text-center font-weight-bold">' + (idx + 1) + '</td>' +
                            '<td><code>' + escapeHtml(kj.nomor_kunjungan) + '</code></td>' +
                            '<td><strong class="text-dark">' + escapeHtml(kj.penjenguk) + '</strong><br><small class="text-muted">' + escapeHtml(kj.hubungan) + ' (' + kj.jumlah_pengunjung + ' org)</small></td>' +
                            '<td>' + escapeHtml(kj.waktu_masuk) + '</td>' +
                            '<td>' + (kj.waktu_keluar ? escapeHtml(kj.waktu_keluar) : '<span class="badge badge-success">Masih Menjenguk</span>') + '</td>' +
                            '<td>' + escapeHtml(kj.keperluan || 'Sambangan') + (kj.barang_bawaan ? '<br><small class="text-muted">Titipan: ' + escapeHtml(kj.barang_bawaan) + '</small>' : '') + '</td>' +
                            '<td class="text-center"><span class="badge badge-' + (kj.status === 'Selesai' ? 'secondary' : 'success') + ' px-2 py-1">' + escapeHtml(kj.status) + '</span></td>' +
                        '</tr>';
                    });
                    tblKunjungan.innerHTML = kunjunganHtml;
                } else {
                    tblKunjungan.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-info-circle mr-1"></i> Belum ada riwayat kunjungan wali santri tercatat.</td></tr>';
                }
            }

            // 7. TAB 6: BIODATA & PRESTASI
            if (st.prestasi) {
                const rawJuz = String(st.prestasi.juz_hafal !== null && st.prestasi.juz_hafal !== undefined ? st.prestasi.juz_hafal : '').trim();
                let tahfidzLabel = 'Bukan Program Tahfidz';
                if (st.prestasi.is_tahfidz) {
                    if (/^\d+(\.\d+)?$/.test(rawJuz)) {
                        tahfidzLabel = 'Program Tahfidz (' + rawJuz + ' Juz)';
                    } else if (rawJuz !== '') {
                        tahfidzLabel = 'Program Tahfidz: ' + rawJuz;
                    } else {
                        tahfidzLabel = 'Program Tahfidz';
                    }
                }
                document.getElementById('stat-biodata-tahfidz').innerText = tahfidzLabel;
                document.getElementById('stat-biodata-kategori-prestasi').innerText = st.prestasi.kategori || '-';
                document.getElementById('stat-biodata-prestasi-utama').innerText = st.prestasi.prestasi_utama || '-';

                const listPrestasiEl = document.getElementById('stat-biodata-list-prestasi');
                if (st.prestasi.daftar_piagam && st.prestasi.daftar_piagam.length > 0) {
                    let piagamHtml = '<ul class="list-unstyled mb-0">';
                    st.prestasi.daftar_piagam.forEach(function(pg) {
                        piagamHtml += '<li class="mb-1 pb-1 border-bottom"><i class="fas fa-medal text-warning mr-1"></i> <b>' + escapeHtml(pg.nama_kegiatan) + '</b> - ' + escapeHtml(pg.capaian) + ' (' + escapeHtml(pg.tahun || '-') + ')</li>';
                    });
                    piagamHtml += '</ul>';
                    listPrestasiEl.innerHTML = piagamHtml;
                } else {
                    listPrestasiEl.innerHTML = '<em>Tidak ada piagam prestasi tambahan.</em>';
                }
            }

            if (st.akademik) {
                document.getElementById('stat-akademik-unit').innerText = st.akademik.unit || '-';
                document.getElementById('stat-akademik-kelas').innerText = st.akademik.kelas || '-';
                document.getElementById('stat-akademik-wali-kelas').innerText = st.akademik.wali_kelas || '-';
                document.getElementById('stat-akademik-mukim').innerText = st.akademik.status_mukim || '-';
                document.getElementById('stat-akademik-kamar').innerText = (st.akademik.komplek || '-') + ' / ' + (st.akademik.kamar || '-');
                document.getElementById('stat-akademik-tgl-masuk').innerText = st.akademik.tanggal_masuk || '-';
                document.getElementById('stat-akademik-lama-mondok').innerText = st.akademik.lama_mondok || '-';
            }

            if (st.biodata_lengkap) {
                document.getElementById('stat-bio-nik').innerText = st.biodata_lengkap.nik || '-';
                document.getElementById('stat-bio-kk').innerText = st.biodata_lengkap.no_kk || '-';
                document.getElementById('stat-bio-anak-ke').innerText = st.biodata_lengkap.anak_ke || '-';
                document.getElementById('stat-bio-darah').innerText = st.biodata_lengkap.golongan_darah || '-';
                document.getElementById('stat-bio-cita').innerText = (st.biodata_lengkap.hobi || '-') + ' / ' + (st.biodata_lengkap.cita_cita || '-');

                if (st.biodata_lengkap.ayah) {
                    document.getElementById('stat-bio-ayah').innerText = st.biodata_lengkap.ayah.nama || '-';
                    document.getElementById('stat-bio-kerja-ayah').innerText = st.biodata_lengkap.ayah.pekerjaan || '-';
                }
                if (st.biodata_lengkap.ibu) {
                    document.getElementById('stat-bio-ibu').innerText = st.biodata_lengkap.ibu.nama || '-';
                    document.getElementById('stat-bio-kerja-ibu').innerText = st.biodata_lengkap.ibu.pekerjaan || '-';
                }
                document.getElementById('stat-bio-alamat').innerText = st.biodata_lengkap.alamat_lengkap || '-';
            }
        }
    }

    // Event listener: Enter pada input barcode
    inputBarcode.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            prosesCari(this.value);
        }
    });

    btnProsesManual.addEventListener('click', function() {
        prosesCari(inputBarcode.value);
    });

    btnResetScan.addEventListener('click', function() {
        panelEmpty.style.display = 'flex';
        panelSantri.style.display = 'none';
        alertScan.style.display = 'none';
        toggleStatistik(false);
        inputBarcode.value = '';
        inputBarcode.focus();
    });

    // Otomatis proses jika ada initial barcode dari GET parameter
    if (inputBarcode.value.trim() !== '') {
        prosesCari(inputBarcode.value.trim());
    }

    // Kamera Scanner Toggle
    let html5QrcodeScanner = null;
    const btnAktifkanKamera = document.getElementById('btn-aktifkan-kamera');
    const btnMatikanKamera = document.getElementById('btn-matikan-kamera');
    const readerWrapper = document.getElementById('reader-wrapper');

    btnAktifkanKamera.addEventListener('click', function() {
        this.style.display = 'none';
        readerWrapper.style.display = 'block';
        if (audioCtx.state === 'suspended') { audioCtx.resume(); }

        html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: {width: 250, height: 250} }, false);
        html5QrcodeScanner.render(function onScanSuccess(decodedText) {
            html5QrcodeScanner.pause();
            inputBarcode.value = decodedText;
            prosesCari(decodedText);

            setTimeout(function() {
                if (html5QrcodeScanner) {
                    html5QrcodeScanner.resume();
                }
            }, 3000);
        });
    });

    btnMatikanKamera.addEventListener('click', function() {
        if (html5QrcodeScanner) {
            html5QrcodeScanner.clear();
            html5QrcodeScanner = null;
        }
        readerWrapper.style.display = 'none';
        btnAktifkanKamera.style.display = 'block';
    });
});
</script>
