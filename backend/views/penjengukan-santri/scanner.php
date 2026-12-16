<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\YiiAsset;

YiiAsset::register($this);

$this->title = 'Scanner Penjengukan Santri - Pos Keamanan';
$this->params['breadcrumbs'][] = ['label' => 'Buku Tamu Penjengukan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$this->registerJsFile('https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js', ['position' => \yii\web\View::POS_HEAD]);
?>

<div class="scanner-penjengukan-view">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #0f172a 0%, #064e3b 50%, #047857 100%); color: #fff;">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-warning text-dark fw-bold px-2 py-1 rounded-pill" style="font-size: 0.78rem;">
                        <i class="fas fa-shield-alt me-1"></i> Pos Keamanan & Kamtib
                    </span>
                    <span class="badge bg-white bg-opacity-20 text-white border border-white border-opacity-25 px-2 py-1 rounded-pill" style="font-size: 0.78rem;">
                        <i class="fas fa-walking me-1"></i> Check-In & Check-Out
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-white">Scanner Penjengukan Santri</h3>
                <p class="text-white-50 mb-0 small" style="font-size: 0.92rem;">
                    Pindai barcode kartu santri / wali santri saat kedatangan sambangan. Sistem otomatis mencatat waktu check-in & check-out serta memantau tamu yang berada di area pondok.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="<?= Url::to(['/santri/scan']) ?>" class="btn btn-outline-light fw-semibold px-3 py-2" style="border-radius: 10px;">
                    <i class="fas fa-id-card me-1"></i> Scanner Cek Profil
                </a>
                <a href="<?= Url::to(['index']) ?>" class="btn btn-warning fw-bold px-3 py-2 text-dark shadow-sm" style="border-radius: 10px;">
                    <i class="fas fa-list me-1"></i> Rekap Buku Tamu
                </a>
            </div>
        </div>
    </div>

    <!-- Scanner & Action Area -->
    <div class="row g-4 mb-4">
        <!-- Kolom Kiri: Scanner Input -->
        <div class="col-lg-5 col-xl-4">
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="fw-bold text-dark m-0 d-flex align-items-center justify-content-between">
                        <span><i class="fas fa-barcode text-success me-2"></i> Pindai Barcode Wali</span>
                        <span id="scan-status-badge" class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1 rounded-pill small">
                            <i class="fas fa-circle text-success me-1 fa-xs"></i> Siap Scan
                        </span>
                    </h5>
                </div>
                <div class="card-body p-4 text-center">
                    <label class="form-label fw-bold text-dark text-start w-100 small mb-2">
                        <i class="fas fa-crosshairs text-success me-1"></i> Arahkan Scanner Gun / Ketik NIS:
                    </label>
                    <input type="text" 
                           id="input-barcode" 
                           class="form-control form-control-lg text-center fw-bold mb-2" 
                           placeholder="Scan barcode di sini..." 
                           autocomplete="off" 
                           autofocus 
                           value="<?= Html::encode($initialBarcode) ?>"
                           style="border-radius: 12px; font-size: 1.15rem; letter-spacing: 1px; border: 2px solid #047857; background: #f8fafc;">
                    
                    <small class="text-muted d-block mb-3" style="font-size: 0.8rem;">
                        <i class="fas fa-info-circle me-1"></i> Barcode pada kartu wali identik dengan barcode santri.
                    </small>

                    <div class="d-grid gap-2 mb-3">
                        <button type="button" id="btn-cari" class="btn btn-success fw-bold py-2 shadow-sm" style="border-radius: 10px; background: linear-gradient(135deg, #047857 0%, #064e3b 100%);">
                            <i class="fas fa-search me-1"></i> Deteksi Santri & Kunjungan
                        </button>
                    </div>

                    <!-- Divider -->
                    <div class="position-relative my-4">
                        <hr class="text-muted opacity-25">
                        <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted small fw-bold">
                            OPSI KAMERA
                        </span>
                    </div>

                    <!-- Kamera Preview -->
                    <div id="reader-wrapper" style="display: none;">
                        <div id="reader" style="width: 100%; border-radius: 12px; overflow: hidden; background: #000;" class="mb-2"></div>
                        <button type="button" id="btn-stop-kamera" class="btn btn-sm btn-outline-danger w-100 fw-semibold mb-3" style="border-radius: 8px;">
                            <i class="fas fa-times me-1"></i> Tutup Kamera
                        </button>
                    </div>

                    <button type="button" id="btn-start-kamera" class="btn btn-outline-primary fw-bold w-100 py-2" style="border-radius: 10px;">
                        <i class="fas fa-camera me-1"></i> Buka Kamera Scanner
                    </button>

                    <!-- Alert Box -->
                    <div id="alert-scan" class="mt-3 p-3 rounded-3 text-center small fw-bold" style="display: none;"></div>
                </div>
            </div>

            <!-- Ringkasan Info Pos Keamanan -->
            <div class="card border-0 shadow-sm" style="border-radius: 16px; background: #f8fafc;">
                <div class="card-body p-3">
                    <h6 class="fw-bold text-dark mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-shield-alt text-success me-1"></i> Protokol Sambangan:
                    </h6>
                    <ul class="text-muted small ps-3 mb-0" style="line-height: 1.6; font-size: 0.8rem;">
                        <li>Wali santri wajib melapor ke pos keamanan saat datang dan pulang.</li>
                        <li>Scan saat tiba = <b>Check-In</b>.</li>
                        <li>Scan kembali saat pulang = <b>Check-Out</b>.</li>
                        <li>Maksimal waktu sambangan sesuai peraturan pengasuhan pondok.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Hasil Deteksi & Form Check-In / Check-Out -->
        <div class="col-lg-7 col-xl-8">
            <!-- Empty State -->
            <div id="panel-empty" class="card border-0 shadow-sm text-center py-5 px-4" style="border-radius: 16px; min-height: 480px; display: flex; align-items: center; justify-content: center;">
                <div style="max-width: 440px;">
                    <div class="rounded-circle bg-emerald-light d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 90px; height: 90px; background: #ecfdf5; color: #047857;">
                        <i class="fas fa-user-check fa-3x"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-2">Menunggu Pemindaian Barcode Wali...</h4>
                    <p class="text-muted small mb-4" style="line-height: 1.6;">
                        Arahkan scanner ke barcode kartu santri/wali yang dibawa pengunjung. Sistem akan otomatis menampilkan form check-in atau konfirmasi check-out jika sedang berkunjung.
                    </p>
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill bg-light border small text-muted">
                        <i class="fas fa-lightbulb text-warning"></i>
                        <span>Barcode santri & wali menggunakan kode yang sama.</span>
                    </div>
                </div>
            </div>

            <!-- Panel Hasil Deteksi -->
            <div id="panel-kunjungan" style="display: none;">
                <!-- Santri Header Info Card -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
                    <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded-pill small">
                            <i class="fas fa-user-graduate me-1"></i> Data Santri yang Dijenguk
                        </span>
                        <button type="button" id="btn-reset-panel" class="btn btn-sm btn-outline-secondary fw-semibold" style="border-radius: 8px;">
                            <i class="fas fa-redo me-1"></i> Ganti Santri
                        </button>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex flex-column flex-sm-row align-items-center gap-3">
                            <div style="width: 90px; height: 90px; border-radius: 50%; overflow: hidden; background: #e2e8f0; border: 3px solid #047857; flex-shrink: 0;">
                                <img id="res-foto" src="" alt="Foto" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div class="text-center text-sm-start flex-grow-1">
                                <h4 id="res-nama" class="fw-bold text-dark mb-1">Nama Santri</h4>
                                <div class="text-muted small mb-2">
                                    <span class="me-3">NIS: <strong id="res-nis" class="text-dark">-</strong></span>
                                    <span class="me-3">Unit: <span id="res-unit" class="badge bg-light text-muted border">-</span></span>
                                    <span>Kelas: <span id="res-kelas" class="badge bg-light text-muted border">-</span></span>
                                </div>
                                <div class="small text-muted">
                                    <i class="fas fa-building text-success me-1"></i> Komplek: <strong id="res-komplek" class="text-dark">-</strong> | Kamar: <strong id="res-kamar" class="text-dark">-</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STATE 1: SEDANG MENJENGUK (Tombol Check-Out Aktif) -->
                <div id="state-sedang-menjenguk" class="card border-0 shadow-sm mb-4" style="border-radius: 16px; border-left: 6px solid #f59e0b !important; display: none;">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle bg-warning bg-opacity-15 text-warning d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; flex-shrink: 0;">
                                <i class="fas fa-walking fa-2x"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                    <h5 class="fw-bold text-dark m-0">
                                        Wali Santri Sedang Berada di Area Pesantren
                                    </h5>
                                    <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill">
                                        Status: Sedang Menjenguk
                                    </span>
                                </div>
                                <div class="p-3 rounded-3 bg-light border mb-3 small" style="line-height: 1.8;">
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <b>No. Kunjungan:</b> <code id="active-nomor">-</code><br>
                                            <b>Nama Penjenguk:</b> <strong id="active-penjenguk" class="text-dark">-</strong> (<span id="active-hubungan">-</span>)<br>
                                            <b>No. Kontak:</b> <span id="active-nohp">-</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <b>Waktu Masuk:</b> <span id="active-masuk">-</span><br>
                                            <b>Durasi Saat Ini:</b> <span id="active-durasi" class="badge bg-success text-white fw-bold px-2 py-1">-</span><br>
                                            <b>Jumlah Rombongan:</b> <span id="active-jumlah">-</span> Orang
                                        </div>
                                        <div class="col-12 mt-2" id="active-barang-box" style="display: none;">
                                            <b>Barang Bawaan:</b> <span id="active-barang" class="text-muted">-</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" id="btn-do-checkout" class="btn btn-danger fw-bold px-4 py-2 shadow-sm" style="border-radius: 10px;">
                                        <i class="fas fa-sign-out-alt me-1"></i> Check-Out (Wali Selesai / Pulang)
                                    </button>
                                    <button type="button" id="btn-tambah-rombongan-baru" class="btn btn-outline-secondary fw-semibold px-3 py-2" style="border-radius: 10px;">
                                        <i class="fas fa-user-plus me-1"></i> Catat Kunjungan Baru (Tamu Lain)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STATE 2: FORM CHECK-IN PENJENGUKAN BARU -->
                <div id="state-form-checkin" class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-header bg-white py-3 px-4 border-bottom">
                        <h5 class="fw-bold text-dark m-0">
                            <i class="fas fa-clipboard-check text-success me-2"></i> Form Check-In Kunjungan Baru
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form id="form-penjengukan">
                            <input type="hidden" id="form-santri-id" name="santri_id" value="">

                            <div class="row g-3">
                                <!-- Nama Penjenguk -->
                                <div class="col-md-7">
                                    <label class="form-label fw-bold text-dark small">
                                        Nama Lengkap Penjenguk / Wali <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" 
                                           id="form-nama-penjenguk" 
                                           name="nama_penjenguk" 
                                           class="form-control" 
                                           placeholder="Nama wali / tamu..." 
                                           required 
                                           style="border-radius: 10px;">
                                </div>

                                <!-- Hubungan -->
                                <div class="col-md-5">
                                    <label class="form-label fw-bold text-dark small">
                                        Hubungan dg Santri <span class="text-danger">*</span>
                                    </label>
                                    <select id="form-hubungan" name="hubungan" class="form-select" style="border-radius: 10px;">
                                        <option value="Ayah Kandung">Ayah Kandung</option>
                                        <option value="Ibu Kandung">Ibu Kandung</option>
                                        <option value="Orang Tua">Orang Tua (Ayah & Ibu)</option>
                                        <option value="Kakak">Kakak Kandung</option>
                                        <option value="Kakek / Nenek">Kakek / Nenek</option>
                                        <option value="Paman / Bibi">Paman / Bibi</option>
                                        <option value="Wali Santri">Wali Santri Resmi</option>
                                        <option value="Kerabat Lainnya">Kerabat Lainnya</option>
                                    </select>
                                </div>

                                <!-- Nomor HP & Jumlah -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark small">
                                        Nomor WhatsApp / HP Penjenguk
                                    </label>
                                    <input type="text" 
                                           id="form-no-hp" 
                                           name="no_hp" 
                                           class="form-control" 
                                           placeholder="Contoh: 08123456789" 
                                           style="border-radius: 10px;">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark small">
                                        Jumlah Rombongan (Orang)
                                    </label>
                                    <input type="number" 
                                           id="form-jumlah" 
                                           name="jumlah_pengunjung" 
                                           class="form-control" 
                                           value="1" 
                                           min="1" 
                                           style="border-radius: 10px;">
                                </div>

                                <!-- Keperluan -->
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark small">
                                        Keperluan / Agenda Sambangan
                                    </label>
                                    <input type="text" 
                                           id="form-keperluan" 
                                           name="keperluan" 
                                           class="form-control" 
                                           list="listKeperluan" 
                                           value="Sambangan Rutin Bulanan" 
                                           style="border-radius: 10px;">
                                    <datalist id="listKeperluan">
                                        <option value="Sambangan Rutin Bulanan">
                                        <option value="Mengantar Uang Saku & Bekal">
                                        <option value="Menjenguk Santri Sakit">
                                        <option value="Keperluan Administrasi / Kunjungan Singkat">
                                        <option value="Silaturahmi dengan Pengasuh / Ustadz">
                                    </datalist>
                                </div>

                                <!-- Barang Titipan & Catatan -->
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark small">
                                        Barang Bawaan / Titipan untuk Santri (Opsional)
                                    </label>
                                    <textarea id="form-barang" 
                                              name="barang_titipan" 
                                              rows="2" 
                                              class="form-control" 
                                              placeholder="Contoh: Bawa makanan, pakaian ganti, obat maag dari dokter..." 
                                              style="border-radius: 10px; font-size: 0.9rem;"></textarea>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                <span class="small text-muted">
                                    <i class="fas fa-clock text-success me-1"></i> Waktu masuk otomatis dicatat saat tombol ditekan.
                                </span>
                                <button type="submit" id="btn-submit-checkin" class="btn btn-success fw-bold px-4 py-2 shadow-sm" style="border-radius: 10px; background: linear-gradient(135deg, #047857 0%, #064e3b 100%);">
                                    <i class="fas fa-check-circle me-1"></i> Konfirmasi Masuk (Check-In)
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Table: Tamu & Wali Santri yang Sedang Berada di Pesantren Saat Ini -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <h5 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                    <i class="fas fa-users text-success"></i> Tamu & Wali yang Sedang Menjenguk Saat Ini
                    <span id="badge-total-aktif" class="badge bg-success fw-bold px-2 py-1 rounded-pill" style="font-size: 0.78rem;">
                        <?= count($sedangMenjengukList) ?> Orang
                    </span>
                </h5>
                <small class="text-muted">Daftar kunjungan yang belum check-out (masih berada di dalam kawasan pesantren).</small>
            </div>
            <a href="<?= Url::to(['index', 'PenjengukanSantriSearch[filter_tab]' => 'sedang_menjenguk']) ?>" class="btn btn-sm btn-outline-secondary fw-semibold" style="border-radius: 8px;">
                <i class="fas fa-external-link-alt me-1"></i> Lihat Semua Data
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.88rem;">
                    <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; color: #475569;">
                        <tr>
                            <th class="ps-4 py-3" style="width: 140px;">No. Kunjungan</th>
                            <th class="py-3">Santri yang Dijenguk</th>
                            <th class="py-3">Wali / Penjenguk</th>
                            <th class="py-3">Waktu Masuk & Durasi</th>
                            <th class="py-3">Keperluan</th>
                            <th class="pe-4 py-3 text-end" style="width: 140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="table-live-body">
                        <?php if (empty($sedangMenjengukList)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="fas fa-check-circle fa-2x mb-2 text-success opacity-50 d-block"></i>
                                    <span>Tidak ada wali santri yang sedang menjenguk saat ini.</span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sedangMenjengukList as $jng): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <span class="badge bg-light text-dark border font-monospace"><?= Html::encode($jng->nomor_kunjungan) ?></span>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-bold text-dark"><?= Html::encode($jng->santri ? $jng->santri->nama_lengkap : '-') ?></div>
                                        <small class="text-muted">
                                            NIS: <?= Html::encode($jng->santri ? $jng->santri->nis : '-') ?> &bull; 
                                            <?= Html::encode($jng->santri ? $jng->santri->komplek : '-') ?>
                                        </small>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-semibold text-dark"><?= Html::encode($jng->nama_penjenguk) ?></div>
                                        <small class="text-muted">
                                            <span class="badge bg-light text-muted border px-1"><?= Html::encode($jng->hubungan) ?></span>
                                            <?= $jng->no_hp ? (' &bull; ' . Html::encode($jng->no_hp)) : '' ?>
                                        </small>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-semibold text-dark"><i class="fas fa-clock text-success me-1"></i><?= date('H:i', strtotime($jng->waktu_masuk)) ?> WIB</div>
                                        <small class="badge bg-warning bg-opacity-25 text-dark fw-bold px-2 py-0">
                                            <?= $jng->getDurasiKunjungan() ?> lalu
                                        </small>
                                    </td>
                                    <td class="py-3">
                                        <span class="text-dark"><?= Html::encode($jng->keperluan) ?></span>
                                        <?php if (!empty($jng->barang_titipan)): ?>
                                            <br><small class="text-muted"><i class="fas fa-box text-warning me-1"></i><?= Html::encode($jng->barang_titipan) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        <button type="button" 
                                                class="btn btn-sm btn-danger fw-bold btn-table-checkout shadow-sm" 
                                                data-id="<?= $jng->id ?>" 
                                                data-nama="<?= Html::encode($jng->nama_penjenguk) ?>" 
                                                data-santri="<?= Html::encode($jng->santri ? $jng->santri->nama_lengkap : '') ?>"
                                                style="border-radius: 8px;">
                                            <i class="fas fa-sign-out-alt me-1"></i> Pulang
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBarcode = document.getElementById('input-barcode');
    const btnCari = document.getElementById('btn-cari');
    const alertScan = document.getElementById('alert-scan');
    const scanStatusBadge = document.getElementById('scan-status-badge');
    const panelEmpty = document.getElementById('panel-empty');
    const panelKunjungan = document.getElementById('panel-kunjungan');
    const stateSedangMenjenguk = document.getElementById('state-sedang-menjenguk');
    const stateFormCheckin = document.getElementById('state-form-checkin');
    const btnResetPanel = document.getElementById('btn-reset-panel');
    const btnDoCheckout = document.getElementById('btn-do-checkout');
    const btnTambahRombonganBaru = document.getElementById('btn-tambah-rombongan-baru');
    const formPenjengukan = document.getElementById('form-penjengukan');

    const ajaxCariUrl = '<?= Url::to(['/penjengukan-santri/cari-santri']) ?>';
    const ajaxSimpanUrl = '<?= Url::to(['/penjengukan-santri/simpan-kunjungan']) ?>';
    const ajaxCheckoutUrl = '<?= Url::to(['/penjengukan-santri/check-out']) ?>';
    const csrfToken = '<?= Yii::$app->request->csrfToken ?>';

    let currentSantri = null;
    let currentKunjunganAktif = null;

    // Web Audio Beep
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
        } else if (type === 'checkout') {
            osc.type = 'triangle'; osc.frequency.value = 600;
            gain.gain.setValueAtTime(0.5, audioCtx.currentTime);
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
        alertScan.innerHTML = (type === 'success' ? '<i class="fas fa-check-circle me-1"></i> ' : '<i class="fas fa-times-circle me-1"></i> ');
        alertScan.appendChild(document.createTextNode(String(msg || '')));
    }

    function deteksiSantri(barcodeVal) {
        barcodeVal = (barcodeVal || '').trim();
        if (!barcodeVal) {
            setAlert('Silakan scan atau ketik barcode santri terlebih dahulu!', 'danger');
            inputBarcode.focus();
            return;
        }

        scanStatusBadge.className = 'badge bg-warning bg-opacity-10 text-warning fw-bold px-2 py-1 rounded-pill small';
        scanStatusBadge.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Mencari...';

        $.ajax({
            url: ajaxCariUrl,
            type: 'POST',
            dataType: 'json',
            data: { barcode: barcodeVal, '_csrf-backend': csrfToken },
            success: function(res) {
                if (res.success && res.santri) {
                    currentSantri = res.santri;
                    currentKunjunganAktif = res.santri.kunjungan_aktif;

                    playBeep(currentKunjunganAktif ? 'warning' : 'success');
                    setAlert(res.message, 'success');
                    renderDeteksi(res.santri);
                } else {
                    playBeep('error');
                    setAlert(res.message || 'Santri tidak ditemukan!', 'danger');
                    panelEmpty.style.display = 'flex';
                    panelKunjungan.style.display = 'none';
                }
                scanStatusBadge.className = 'badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1 rounded-pill small';
                scanStatusBadge.innerHTML = '<i class="fas fa-circle text-success me-1 fa-xs"></i> Siap Scan';
                inputBarcode.select();
            },
            error: function() {
                playBeep('error');
                setAlert('Gagal menghubungi server. Periksa jaringan!', 'danger');
                scanStatusBadge.className = 'badge bg-danger bg-opacity-10 text-danger fw-bold px-2 py-1 rounded-pill small';
                scanStatusBadge.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> Error';
            }
        });
    }

    function renderDeteksi(s) {
        panelEmpty.style.display = 'none';
        panelKunjungan.style.display = 'block';

        // Header info santri
        document.getElementById('res-foto').src = s.foto;
        document.getElementById('res-nama').innerText = s.nama;
        document.getElementById('res-nis').innerText = s.nis;
        document.getElementById('res-unit').innerText = s.unit;
        document.getElementById('res-kelas').innerText = s.kelas;
        document.getElementById('res-komplek').innerText = s.komplek;
        document.getElementById('res-kamar').innerText = s.kamar;

        document.getElementById('form-santri-id').value = s.id;

        // Auto prefill form check-in jika belum diisi
        let prefillNama = s.nama_ayah || s.nama_ibu || '';
        let prefillHubungan = s.nama_ayah ? 'Ayah Kandung' : (s.nama_ibu ? 'Ibu Kandung' : 'Orang Tua');
        document.getElementById('form-nama-penjenguk').value = prefillNama;
        document.getElementById('form-hubungan').value = prefillHubungan;
        document.getElementById('form-no-hp').value = s.no_telepon_wali || '';

        // Cek apakah ada kunjungan aktif
        if (s.kunjungan_aktif) {
            stateSedangMenjenguk.style.display = 'block';
            stateFormCheckin.style.display = 'none';

            document.getElementById('active-nomor').innerText = s.kunjungan_aktif.nomor_kunjungan;
            document.getElementById('active-penjenguk').innerText = s.kunjungan_aktif.nama_penjenguk;
            document.getElementById('active-hubungan').innerText = s.kunjungan_aktif.hubungan;
            document.getElementById('active-nohp').innerText = s.kunjungan_aktif.no_hp || '-';
            document.getElementById('active-masuk').innerText = s.kunjungan_aktif.waktu_masuk;
            document.getElementById('active-durasi').innerText = s.kunjungan_aktif.durasi;
            document.getElementById('active-jumlah').innerText = s.kunjungan_aktif.jumlah_pengunjung;

            if (s.kunjungan_aktif.barang_titipan) {
                document.getElementById('active-barang-box').style.display = 'block';
                document.getElementById('active-barang').innerText = s.kunjungan_aktif.barang_titipan;
            } else {
                document.getElementById('active-barang-box').style.display = 'none';
            }
        } else {
            stateSedangMenjenguk.style.display = 'none';
            stateFormCheckin.style.display = 'block';
        }
    }

    // Toggle form checkin baru saat santri sedang punya kunjungan aktif
    btnTambahRombonganBaru.addEventListener('click', function() {
        stateFormCheckin.style.display = 'block';
        document.getElementById('form-nama-penjenguk').focus();
    });

    // Reset panel
    btnResetPanel.addEventListener('click', function() {
        panelEmpty.style.display = 'flex';
        panelKunjungan.style.display = 'none';
        alertScan.style.display = 'none';
        inputBarcode.value = '';
        inputBarcode.focus();
    });

    // Check-Out via Tombol di Panel
    btnDoCheckout.addEventListener('click', function() {
        if (!currentKunjunganAktif) return;
        prosesCheckout(currentKunjunganAktif.id, currentKunjunganAktif.nama_penjenguk);
    });

    // Check-Out via Tombol di Tabel Live
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-table-checkout');
        if (btn) {
            const id = btn.getAttribute('data-id');
            const nama = btn.getAttribute('data-nama');
            prosesCheckout(id, nama);
        }
    });

    function prosesCheckout(kunjunganId, namaPenjenguk) {
        if (!confirm('Konfirmasi: Apakah wali santri (' + namaPenjenguk + ') sudah selesai menjenguk dan pamit pulang?')) {
            return;
        }

        $.ajax({
            url: ajaxCheckoutUrl,
            type: 'POST',
            dataType: 'json',
            data: { id: kunjunganId, '_csrf-backend': csrfToken },
            success: function(res) {
                if (res.success) {
                    playBeep('checkout');
                    setAlert(res.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1200);
                } else {
                    playBeep('error');
                    setAlert(res.message, 'danger');
                }
            },
            error: function() {
                playBeep('error');
                setAlert('Gagal melakukan check-out. Coba lagi!', 'danger');
            }
        });
    }

    // Submit Form Check-In
    formPenjengukan.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = $(this).serialize();
        const btnSubmit = document.getElementById('btn-submit-checkin');
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Menyimpan...';

        $.ajax({
            url: ajaxSimpanUrl,
            type: 'POST',
            dataType: 'json',
            data: formData,
            success: function(res) {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<i class="fas fa-check-circle me-1"></i> Konfirmasi Masuk (Check-In)';

                if (res.success) {
                    playBeep('success');
                    setAlert(res.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1200);
                } else {
                    playBeep('error');
                    setAlert(res.message, 'danger');
                }
            },
            error: function() {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<i class="fas fa-check-circle me-1"></i> Konfirmasi Masuk (Check-In)';
                playBeep('error');
                setAlert('Gagal menyimpan data kunjungan!', 'danger');
            }
        });
    });

    // Scanner Gun / Keyboard enter
    inputBarcode.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            deteksiSantri(this.value);
        }
    });

    btnCari.addEventListener('click', function() {
        deteksiSantri(inputBarcode.value);
    });

    if (inputBarcode.value.trim() !== '') {
        deteksiSantri(inputBarcode.value.trim());
    }

    // Kamera Scanner
    let html5QrcodeScanner = null;
    const btnStartKamera = document.getElementById('btn-start-kamera');
    const btnStopKamera = document.getElementById('btn-stop-kamera');
    const readerWrapper = document.getElementById('reader-wrapper');

    btnStartKamera.addEventListener('click', function() {
        this.style.display = 'none';
        readerWrapper.style.display = 'block';
        if (audioCtx.state === 'suspended') { audioCtx.resume(); }

        html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: {width: 250, height: 250} }, false);
        html5QrcodeScanner.render(function onScanSuccess(decodedText) {
            html5QrcodeScanner.pause();
            inputBarcode.value = decodedText;
            deteksiSantri(decodedText);

            setTimeout(function() {
                if (html5QrcodeScanner) {
                    html5QrcodeScanner.resume();
                }
            }, 3000);
        });
    });

    btnStopKamera.addEventListener('click', function() {
        if (html5QrcodeScanner) {
            html5QrcodeScanner.clear();
            html5QrcodeScanner = null;
        }
        readerWrapper.style.display = 'none';
        btnStartKamera.style.display = 'block';
    });
});
</script>
