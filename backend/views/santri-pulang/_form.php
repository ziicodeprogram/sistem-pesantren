<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use common\models\Santri;
use common\models\SantriPulang;

/* @var $this yii\web\View */
/* @var $model common\models\SantriPulang */
/* @var $form yii\widgets\ActiveForm */

$santriTerpilih = $model->santri;
$hasSantri = !empty($model->santri_id) && $santriTerpilih !== null;
?>

<div class="santri-pulang-form">

    <?php $form = ActiveForm::begin([
        'id' => 'form-santri-pulang',
        'enableClientValidation' => true,
    ]); ?>

    <!-- Hidden Fields Model -->
    <?= $form->field($model, 'santri_id', ['options' => ['class' => 'd-none']])->hiddenInput([
        'id' => 'input-hidden-santri-id',
        'required' => true,
    ])->label(false) ?>

    <?= $form->field($model, 'komplek', ['options' => ['class' => 'd-none']])->hiddenInput(['id' => 'input-komplek'])->label(false) ?>
    <?= $form->field($model, 'kamar', ['options' => ['class' => 'd-none']])->hiddenInput(['id' => 'input-kamar'])->label(false) ?>
    <?= $form->field($model, 'unit_id', ['options' => ['class' => 'd-none']])->hiddenInput(['id' => 'input-unit-id'])->label(false) ?>
    <?= $form->field($model, 'kelas_id', ['options' => ['class' => 'd-none']])->hiddenInput(['id' => 'input-kelas-id'])->label(false) ?>

    <!-- ================================================================== -->
    <!-- 🌟 DUA MASTER PANEL UTAMA (LUAS, RAPI, TIDAK MENUMPUK CARD KECIL) 🌟 -->
    <!-- ================================================================== -->
    <div class="row g-4 g-xl-5">

        <!-- ======================================================== -->
        <!-- 🟢 MASTER PANEL 1: DATA SANTRI & JADWAL KEPULANGAN      -->
        <!-- ======================================================== -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 master-card-panel">
                
                <!-- Panel Header -->
                <div class="card-header bg-white border-0 border-bottom border-light-subtle p-3.5 p-md-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <div class="panel-icon-circle bg-emerald text-white flex-shrink-0">
                                <i class="fas fa-user-graduate fs-6"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Data Santri & Jadwal</h5>
                                <p class="text-muted small mb-0">Identitas santri dan batas waktu kembali ke pondok</p>
                            </div>
                        </div>
                        <span class="badge bg-emerald-subtle text-emerald border border-emerald-subtle rounded-pill px-3 py-1.5 fw-semibold small">
                            Langkah 1 & 2
                        </span>
                    </div>
                </div>

                <!-- Panel Body -->
                <div class="card-body p-3.5 p-md-4">

                    <!-- ============================================== -->
                    <!-- BAGIAN 1: IDENTITAS & PENCARIAN SANTRI         -->
                    <!-- ============================================== -->
                    <div class="form-section-block mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                <i class="fas fa-id-card-clip text-emerald"></i>
                                <span>Identitas Santri <span class="text-danger">*</span></span>
                            </label>
                            <span class="badge bg-light text-secondary border rounded-pill px-2 py-0.5" style="font-size: 11px;">Wajib</span>
                        </div>

                        <!-- Kotak Pencarian Santri (Tampil jika belum pilih) -->
                        <div id="wrapper-cari-santri" class="position-relative" style="display: <?= $hasSantri ? 'none' : 'block' ?>;">
                            <div class="input-group input-group-lg search-input-group shadow-xs">
                                <span class="input-group-text bg-white border-end-0 text-emerald ps-3 pe-2">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" id="input-search-santri" class="form-control border-start-0 py-3" 
                                       placeholder="Ketik nama lengkap, NIS, atau scan kartu barcode..." 
                                       autocomplete="off" style="font-size: 0.95rem;">
                                <button class="btn btn-outline-success fw-bold px-3 text-nowrap d-flex align-items-center gap-1.5" 
                                        type="button" data-bs-toggle="modal" data-bs-target="#modalKatalogSantri" title="Buka Katalog Lengkap Santri">
                                    <i class="fas fa-th-list"></i>
                                    <span class="d-none d-sm-inline">Katalog</span>
                                </button>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-2 px-1 text-muted" style="font-size: 12px;">
                                <span><i class="fas fa-keyboard text-warning me-1"></i> Ketik nama (misal: <i>Ahmad</i>) atau nomor NIS</span>
                                <span id="search-spinner" style="display: none;" class="text-emerald fw-bold">
                                    <i class="fas fa-spinner fa-spin me-1"></i> Mencari...
                                </span>
                            </div>

                            <!-- Floating Autocomplete Results Dropdown -->
                            <div id="box-hasil-cari-santri" class="floating-autocomplete-box shadow-lg" style="display: none;"></div>
                        </div>

                        <!-- Santri Terpilih Hero Strip (Bebas dari card-in-card bertingkat) -->
                        <div id="card-santri-terpilih" class="santri-hero-strip" style="display: <?= $hasSantri ? 'block' : 'none' ?>;">
                            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div id="foto-santri-terpilih" class="santri-avatar-circle flex-shrink-0 shadow-xs">
                                        <?php if ($santriTerpilih && !empty($santriTerpilih->foto)): ?>
                                            <img src="<?= Yii::getAlias('@web/uploads/santri/') . $santriTerpilih->foto ?>" class="w-100 h-100" style="object-fit: cover;" alt="Foto">
                                        <?php else: ?>
                                            <?= strtoupper(substr($santriTerpilih ? $santriTerpilih->nama_lengkap : 'S', 0, 1)) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                            <span class="badge bg-emerald text-white rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                                                <i class="fas fa-check-circle me-1"></i> Santri Terverifikasi
                                            </span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-0.5" id="nama-santri-terpilih">
                                            <?= Html::encode($santriTerpilih ? $santriTerpilih->nama_lengkap : '-') ?>
                                        </h5>
                                        <div class="text-muted small" style="font-size: 12.5px;">
                                            NIS: <b id="nis-santri-terpilih" class="text-dark"><?= Html::encode($santriTerpilih ? $santriTerpilih->nis : '-') ?></b>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" id="btn-ganti-santri" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1.5 fw-bold shadow-xs flex-shrink-0">
                                    <i class="fas fa-exchange-alt me-1"></i> Ganti
                                </button>
                            </div>

                            <!-- Placement Info Bar (Asrama & Kelas) -->
                            <div class="santri-meta-strip">
                                <div class="meta-item">
                                    <span class="meta-label"><i class="fas fa-building text-emerald me-1"></i> Komplek</span>
                                    <span class="meta-value" id="preview-komplek"><?= Html::encode($model->komplek ?: ($santriTerpilih ? $santriTerpilih->komplek : 'Utama')) ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label"><i class="fas fa-door-closed text-secondary me-1"></i> Kamar</span>
                                    <span class="meta-value" id="preview-kamar"><?= Html::encode($model->kamar ?: ($santriTerpilih ? $santriTerpilih->kamar : '-')) ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label"><i class="fas fa-graduation-cap text-primary me-1"></i> Unit Sekolah</span>
                                    <span class="meta-value text-primary" id="preview-unit"><?= Html::encode($model->unit ? $model->unit->nama_unit : ($santriTerpilih && $santriTerpilih->unit ? $santriTerpilih->unit->nama_unit : '-')) ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label"><i class="fas fa-chalkboard text-info me-1"></i> Kelas</span>
                                    <span class="meta-value" id="preview-kelas"><?= Html::encode($model->kelas ? $model->kelas->nama_kelas : ($santriTerpilih && $santriTerpilih->kelas ? $santriTerpilih->kelas->nama_kelas : '-')) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Divider Lembut Antar Bagian -->
                    <hr class="section-divider my-4">

                    <!-- ============================================== -->
                    <!-- BAGIAN 2: JADWAL PULANG & BATAS WAKTU KEMBALI   -->
                    <!-- ============================================== -->
                    <div class="form-section-block">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                <i class="fas fa-calendar-alt text-primary"></i>
                                <span>Periode Izin & Batas Kembali <span class="text-danger">*</span></span>
                            </label>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5 fw-bold" id="badge-durasi-hari">
                                <i class="fas fa-hourglass-half me-1"></i> <span id="durasi-hari-text"><?= $model->getDurasiHari() ?> Hari</span>
                            </span>
                        </div>

                        <!-- Preset Durasi Cepat -->
                        <div class="preset-duration-wrapper mb-3 p-3 rounded-3 bg-light-subtle border">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="small fw-bold text-secondary mb-0 d-flex align-items-center gap-1.5" style="font-size: 12px;">
                                    <i class="fas fa-bolt text-warning"></i> Preset Cepat Batas Kembali:
                                </label>
                                <span class="text-muted" style="font-size: 11px;">Pilih otomatis hitung tanggal</span>
                            </div>
                            <div class="d-flex gap-2 flex-wrap" id="preset-buttons">
                                <button type="button" class="btn btn-sm btn-white border shadow-xs rounded-pill px-3 py-1.5 preset-btn" data-days="1">
                                    +1 Hari (Besok)
                                </button>
                                <button type="button" class="btn btn-sm btn-white border shadow-xs rounded-pill px-3 py-1.5 preset-btn" data-days="2">
                                    +2 Hari
                                </button>
                                <button type="button" class="btn btn-sm btn-emerald text-white shadow-xs rounded-pill px-3 py-1.5 fw-bold preset-btn active" data-days="3">
                                    <i class="fas fa-check me-1"></i> +3 Hari (Standar)
                                </button>
                                <button type="button" class="btn btn-sm btn-white border shadow-xs rounded-pill px-3 py-1.5 preset-btn" data-days="5">
                                    +5 Hari
                                </button>
                                <button type="button" class="btn btn-sm btn-white border shadow-xs rounded-pill px-3 py-1.5 preset-btn" data-days="7">
                                    +7 Hari (1 Pekan)
                                </button>
                            </div>
                        </div>

                        <!-- Grid Input Waktu Keluar & Kembali -->
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-7">
                                <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                    <i class="fas fa-sign-out-alt text-danger me-1"></i> Tanggal Mulai Pulang <span class="text-danger">*</span>
                                </label>
                                <?= $form->field($model, 'tanggal_pulang', ['options' => ['class' => 'm-0']])->input('date', [
                                    'class' => 'form-control form-control-lg modern-form-control',
                                    'id' => 'tgl-pulang',
                                    'required' => true,
                                ])->label(false) ?>
                            </div>
                            <div class="col-12 col-sm-5">
                                <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                    <i class="far fa-clock text-muted me-1"></i> Jam Keluar
                                </label>
                                <?= $form->field($model, 'jam_pulang', ['options' => ['class' => 'm-0']])->textInput([
                                    'class' => 'form-control form-control-lg modern-form-control',
                                    'id' => 'jam-pulang',
                                    'placeholder' => '08:00',
                                ])->label(false) ?>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-7">
                                <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                    <i class="fas fa-sign-in-alt text-success me-1"></i> Batas Tanggal Kembali <span class="text-danger">*</span>
                                </label>
                                <?= $form->field($model, 'tanggal_kembali_rencana', ['options' => ['class' => 'm-0']])->input('date', [
                                    'class' => 'form-control form-control-lg modern-form-control border-success-subtle',
                                    'id' => 'tgl-kembali-rencana',
                                    'required' => true,
                                ])->label(false) ?>
                            </div>
                            <div class="col-12 col-sm-5">
                                <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                    <i class="far fa-clock text-muted me-1"></i> Batas Jam Tiba
                                </label>
                                <?= $form->field($model, 'jam_kembali_rencana', ['options' => ['class' => 'm-0']])->textInput([
                                    'class' => 'form-control form-control-lg modern-form-control',
                                    'id' => 'jam-kembali-rencana',
                                    'placeholder' => '17:00',
                                ])->label(false) ?>
                            </div>
                        </div>

                        <!-- Info Callout Keamanan -->
                        <div class="alert alert-light border rounded-3 p-2.5 mb-0 d-flex align-items-center gap-2 text-muted small" style="font-size: 12px;">
                            <i class="fas fa-shield-alt text-emerald fs-6 flex-shrink-0"></i>
                            <span>Santri wajib melapor ke Pos Kamtib sebelum batas jam tiba untuk konfirmasi presensi kedatangan.</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- 🟠 MASTER PANEL 2: ALASAN, PENJEMPUT & PENERBITAN IZIN   -->
        <!-- ======================================================== -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 master-card-panel">
                
                <!-- Panel Header -->
                <div class="card-header bg-white border-0 border-bottom border-light-subtle p-3.5 p-md-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <div class="panel-icon-circle bg-amber text-white flex-shrink-0">
                                <i class="fas fa-clipboard-check fs-6"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Keperluan & Penjemput</h5>
                                <p class="text-muted small mb-0">Alasan perizinan, wali yang menjemput, dan tiket pass</p>
                            </div>
                        </div>
                        <span class="badge bg-amber-subtle text-amber border border-amber-subtle rounded-pill px-3 py-1.5 fw-semibold small">
                            Langkah 3 & 4
                        </span>
                    </div>
                </div>

                <!-- Panel Body -->
                <div class="card-body p-3.5 p-md-4">

                    <!-- ============================================== -->
                    <!-- BAGIAN 3: ALASAN & RINCIAN KETERANGAN          -->
                    <!-- ============================================== -->
                    <div class="form-section-block mb-4">
                        <label class="form-label fw-bold text-dark mb-2 d-flex align-items-center gap-2">
                            <i class="fas fa-notes-medical text-amber"></i>
                            <span>Kategori Alasan Izin <span class="text-danger">*</span></span>
                        </label>

                        <!-- Quick Alasan Interactive Chips -->
                        <div class="d-flex gap-2 flex-wrap mb-2.5" id="alasan-chips">
                            <?php foreach (SantriPulang::getAlasanList() as $val => $lbl): ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 alasan-chip-btn" data-value="<?= Html::encode($val) ?>">
                                    <?= Html::encode($val) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Dropdown Alasan -->
                        <div class="mb-3">
                            <?= $form->field($model, 'alasan', ['options' => ['class' => 'm-0']])->dropDownList(SantriPulang::getAlasanList(), [
                                'prompt' => '-- Pilih Kategori Alasan Resmi --',
                                'class' => 'form-select form-select-lg modern-form-control',
                                'id' => 'select-alasan',
                                'required' => true,
                            ])->label(false) ?>
                        </div>

                        <!-- Keterangan Tambahan -->
                        <div>
                            <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                Rincian Keterangan Tambahan (Opsional)
                            </label>
                            <?= $form->field($model, 'keterangan', ['options' => ['class' => 'm-0']])->textarea([
                                'rows' => 2,
                                'id' => 'input-keterangan',
                                'class' => 'form-control modern-form-control',
                                'placeholder' => 'Misal: Kontrol rawat jalan ke RS Hermina, menghadiri pernikahan kakak kandung...',
                            ])->label(false) ?>
                        </div>
                    </div>

                    <!-- Divider Lembut Antar Bagian -->
                    <hr class="section-divider my-4">

                    <!-- ============================================== -->
                    <!-- BAGIAN 4: DATA PENJEMPUT & KONTAK WALI         -->
                    <!-- ============================================== -->
                    <div class="form-section-block mb-4">
                        <label class="form-label fw-bold text-dark mb-2 d-flex align-items-center gap-2">
                            <i class="fas fa-user-friends text-info"></i>
                            <span>Data Penjemput / Kontak Wali</span>
                        </label>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                Nama Penjemput
                            </label>
                            <?= $form->field($model, 'nama_penjemput', ['options' => ['class' => 'm-0']])->textInput([
                                'id' => 'input-nama-penjemput',
                                'class' => 'form-control form-control-lg modern-form-control',
                                'placeholder' => 'Nama orang tua / wali / penjemput...',
                            ])->label(false) ?>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                    Hubungan Penjemput
                                </label>
                                <?= $form->field($model, 'hubungan_penjemput', ['options' => ['class' => 'm-0']])->dropDownList(SantriPulang::getHubunganList(), [
                                    'prompt' => '-- Hubungan --',
                                    'id' => 'select-hubungan',
                                    'class' => 'form-select form-select-lg modern-form-control',
                                ])->label(false) ?>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                    <i class="fab fa-whatsapp text-success me-1"></i> No. HP / WhatsApp
                                </label>
                                <?= $form->field($model, 'no_telp_penjemput', ['options' => ['class' => 'm-0']])->textInput([
                                    'id' => 'input-no-telp-penjemput',
                                    'class' => 'form-control form-control-lg modern-form-control',
                                    'placeholder' => '08xxxxxxxxxx',
                                ])->label(false) ?>
                            </div>
                        </div>

                        <?php if (!$model->isNewRecord): ?>
                            <div class="mt-3">
                                <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                    Status Perizinan
                                </label>
                                <?= $form->field($model, 'status', ['options' => ['class' => 'm-0']])->dropDownList(SantriPulang::getStatusList(), [
                                    'class' => 'form-select modern-form-control',
                                ])->label(false) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Divider Lembut Antar Bagian -->
                    <hr class="section-divider my-4">

                    <!-- ============================================== -->
                    <!-- BAGIAN 5: TIKET PASS PREVIEW & TOMBOL TERBITKAN -->
                    <!-- ============================================== -->
                    <div class="form-section-block">
                        <!-- Digital Ticket Pass Preview -->
                        <div class="digital-ticket-pass mb-3 shadow-xs">
                            <div class="ticket-watermark">
                                <i class="fas fa-passport"></i>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge bg-warning text-dark fw-bold px-2.5 py-1 rounded-pill" style="font-size: 10px;">
                                    <i class="fas fa-ticket-alt me-1"></i> SURAT IZIN PULANG (SIP)
                                </span>
                                <small class="text-white-50 font-monospace" style="font-size: 11px;">
                                    <?= $model->isNewRecord ? 'SIP-AUTO-' . date('Ymd') : Html::encode($model->nomor_surat) ?>
                                </small>
                            </div>
                            <h5 class="fw-bold mb-0 text-white" id="ticket-nama-santri">
                                <?= Html::encode($santriTerpilih ? $santriTerpilih->nama_lengkap : 'Pilih Santri Terlebih Dahulu') ?>
                            </h5>
                            <div class="small text-white-50 mt-0.5" id="ticket-sub-santri" style="font-size: 12px;">
                                NIS: <?= Html::encode($santriTerpilih ? $santriTerpilih->nis : '------') ?> &bull; <?= Html::encode($model->komplek ?: 'Komplek Utama') ?>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mt-3 pt-2.5 border-top border-white border-opacity-20 small">
                                <div>
                                    <span class="text-white-50 d-block text-uppercase" style="font-size: 9.5px; letter-spacing: 0.5px;">WAKTU KELUAR:</span>
                                    <b class="text-white" id="ticket-tgl-pulang"><?= date('d M Y', strtotime($model->tanggal_pulang ?: date('Y-m-d'))) ?></b>
                                </div>
                                <div class="px-2 text-warning opacity-75">
                                    <i class="fas fa-arrow-right"></i>
                                </div>
                                <div class="text-end">
                                    <span class="text-white-50 d-block text-uppercase" style="font-size: 9.5px; letter-spacing: 0.5px;">BATAS KEMBALI:</span>
                                    <b class="text-warning" id="ticket-tgl-kembali"><?= date('d M Y', strtotime($model->tanggal_kembali_rencana ?: date('Y-m-d', strtotime('+3 days')))) ?></b>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2">
                            <button type="submit" id="btn-submit-izin" class="btn btn-emerald btn-lg text-white fw-bold rounded-pill py-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                                <i class="fas fa-check-circle fs-5"></i>
                                <span>Simpan Catatan Izin Pulang</span>
                            </button>
                            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Batal & Kembali ke Daftar', ['/santri-pulang/index'], [
                                'class' => 'btn btn-outline-secondary rounded-pill py-2.5 fw-semibold small'
                            ]) ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>

    <?php ActiveForm::end(); ?>

</div>

<!-- ================================================================== -->
<!-- 🌟 MODAL KATALOG SANTRI LENGKAP (BOOTSTRAP 5)                      -->
<!-- ================================================================== -->
<div class="modal fade" id="modalKatalogSantri" tabindex="-1" aria-labelledby="modalKatalogSantriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 text-white p-3 p-md-4" style="background: linear-gradient(135deg, #022c19 0%, #047857 100%);">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-circle bg-white bg-opacity-20 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="fas fa-search text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="modalKatalogSantriLabel">
                            Katalog & Pencarian Santri
                        </h5>
                        <small class="text-white text-opacity-75" style="font-size: 12px;">Cari santri berdasarkan nama, NIS, atau komplek asrama</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-6">
                        <div class="input-group" style="border-radius: 10px; overflow: hidden; border: 1px solid #cbd5e1;">
                            <span class="input-group-text bg-white border-0 text-muted"><i class="fas fa-search"></i></span>
                            <input type="text" id="modal-filter-q" class="form-control border-0 py-2.5" placeholder="Ketik nama atau NIS santri...">
                        </div>
                    </div>
                    <div class="col-8 col-md-4">
                        <select id="modal-filter-gender" class="form-select py-2.5" style="border-radius: 10px; border: 1px solid #cbd5e1;">
                            <option value="">Semua Santri (Putra & Putri)</option>
                            <option value="L">Khusus Santri Putra</option>
                            <option value="P">Khusus Santri Putri</option>
                        </select>
                    </div>
                    <div class="col-4 col-md-2">
                        <button type="button" id="btn-modal-cari" class="btn btn-emerald text-white w-100 fw-bold py-2.5 rounded-3">
                            Cari
                        </button>
                    </div>
                </div>

                <div id="modal-santri-list" class="list-group list-group-flush border rounded-3 overflow-hidden" style="max-height: 380px; overflow-y: auto;">
                    <div class="p-4 text-center text-muted">
                        <i class="fas fa-keyboard fa-2x mb-2 text-secondary opacity-50"></i>
                        <div class="small">Ketik nama santri di atas atau klik Cari untuk menampilkan data.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 p-3">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
/* ==========================================================================
   STYLING TEMA ISLAMI MODERN & UX FORM CATAT IZIN PULANG
   ========================================================================== */
.master-card-panel {
    border-radius: 20px !important;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.panel-icon-circle {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
}
.bg-emerald {
    background: linear-gradient(135deg, #047857 0%, #10b981 100%) !important;
}
.text-emerald {
    color: #047857 !important;
}
.bg-emerald-subtle {
    background-color: #ecfdf5 !important;
}
.border-emerald-subtle {
    border-color: #a7f3d0 !important;
}
.btn-emerald {
    background: linear-gradient(135deg, #047857 0%, #10b981 100%) !important;
    border: none !important;
    color: #ffffff !important;
    transition: all 0.2s ease;
}
.btn-emerald:hover {
    background: linear-gradient(135deg, #065f46 0%, #059669 100%) !important;
    box-shadow: 0 6px 16px rgba(4, 120, 87, 0.25) !important;
    color: #ffffff !important;
    transform: translateY(-1px);
}

.bg-amber {
    background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%) !important;
}
.text-amber {
    color: #d97706 !important;
}
.bg-amber-subtle {
    background-color: #fffbeb !important;
}
.border-amber-subtle {
    border-color: #fde68a !important;
}

.modern-form-control {
    border-radius: 12px !important;
    border: 1.5px solid #cbd5e1;
    font-size: 0.95rem;
    transition: all 0.15s ease-in-out;
}
.modern-form-control:focus {
    border-color: #047857 !important;
    box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.12) !important;
}

.search-input-group {
    border-radius: 14px;
    overflow: hidden;
    border: 1.5px solid #cbd5e1;
    transition: border-color 0.15s ease;
}
.search-input-group:focus-within {
    border-color: #047857;
    box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.12);
}

/* Floating Autocomplete Dropdown */
.floating-autocomplete-box {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    z-index: 1060;
    max-height: 320px;
    overflow-y: auto;
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
}
.search-item-result {
    cursor: pointer;
    transition: background-color 0.15s ease;
}
.search-item-result:hover {
    background-color: #ecfdf5 !important;
}

/* Santri Hero Strip */
.santri-hero-strip {
    background: linear-gradient(135deg, rgba(236, 253, 245, 0.85) 0%, rgba(240, 253, 244, 0.5) 100%);
    border: 1.5px solid rgba(16, 185, 129, 0.25);
    border-radius: 16px;
    padding: 18px;
}
.santri-avatar-circle {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    background: linear-gradient(135deg, #047857 0%, #10b981 100%);
    color: #ffffff;
    font-size: 1.4rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.santri-meta-strip {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid rgba(16, 185, 129, 0.2);
}
@media (min-width: 576px) {
    .santri-meta-strip {
        grid-template-columns: repeat(4, 1fr);
    }
}
.meta-item {
    background: #ffffff;
    border: 1px solid rgba(16, 185, 129, 0.15);
    border-radius: 10px;
    padding: 8px 10px;
    text-align: center;
}
.meta-label {
    display: block;
    font-size: 10.5px;
    color: #64748b;
    margin-bottom: 2px;
}
.meta-value {
    display: block;
    font-weight: 700;
    font-size: 12.5px;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Preset Buttons */
.preset-btn {
    font-size: 11.5px;
    transition: all 0.15s ease;
}
.preset-btn.active {
    background: #047857 !important;
    border-color: #047857 !important;
    color: #ffffff !important;
    box-shadow: 0 4px 10px rgba(4, 120, 87, 0.2) !important;
}

/* Alasan Chip Buttons */
.alasan-chip-btn {
    font-size: 11.5px;
    border-color: #e2e8f0;
    background-color: #ffffff;
    color: #475569;
    transition: all 0.15s ease;
}
.alasan-chip-btn:hover {
    border-color: #cbd5e1;
    background-color: #f8fafc;
    color: #1e293b;
}
.alasan-chip-btn.active {
    background: #d97706 !important;
    border-color: #d97706 !important;
    color: #ffffff !important;
    font-weight: bold;
    box-shadow: 0 4px 10px rgba(217, 119, 6, 0.2) !important;
}

/* Digital Ticket Pass */
.digital-ticket-pass {
    position: relative;
    background: linear-gradient(135deg, #022c19 0%, #047857 70%, #059669 100%);
    border-radius: 16px;
    padding: 18px 20px;
    color: #ffffff;
    overflow: hidden;
}
.ticket-watermark {
    position: absolute;
    right: -10px;
    bottom: -15px;
    font-size: 7rem;
    color: rgba(255, 255, 255, 0.05);
    pointer-events: none;
}

.section-divider {
    border-color: #f1f5f9;
    opacity: 0.8;
}
</style>

<?php
$urlCariSantri = Url::to(['cari-santri']);
$js = <<<JS
var searchTimeout = null;

function escapeHtml(str) {
    if (str === null || typeof str === 'undefined') return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function isSafeFotoUrl(url) {
    return typeof url === 'string' && /^(\/|https?:\/\/)/i.test(url.trim());
}

// Fungsi Pilih Santri
function pilihSantri(data) {
    $('#input-hidden-santri-id').val(data.id);
    $('#nama-santri-terpilih').text(data.nama_lengkap);
    $('#nis-santri-terpilih').text(data.nis);
    $('#preview-komplek').text(data.komplek);
    $('#preview-kamar').text(data.kamar);
    $('#preview-unit').text(data.unit_nama);
    $('#preview-kelas').text(data.kelas_nama);

    $('#input-komplek').val(data.komplek);
    $('#input-kamar').val(data.kamar);
    $('#input-unit-id').val(data.unit_id);
    $('#input-kelas-id').val(data.kelas_id);

    // Update Ringkasan Tiket Pass
    $('#ticket-nama-santri').text(data.nama_lengkap);
    $('#ticket-sub-santri').text('NIS: ' + data.nis + ' • ' + data.komplek + ' (Kamar ' + data.kamar + ')');

    if (isSafeFotoUrl(data.foto_url)) {
        $('#foto-santri-terpilih').html('<img src="' + escapeHtml(data.foto_url.trim()) + '" class="w-100 h-100" style="object-fit: cover;">');
    } else {
        var initial = (data.nama_lengkap || '?').charAt(0).toUpperCase();
        $('#foto-santri-terpilih').text(initial);
    }

    if (!$('#input-nama-penjemput').val()) {
        $('#input-nama-penjemput').val(data.nama_wali);
    }
    if (!$('#input-no-telp-penjemput').val()) {
        $('#input-no-telp-penjemput').val(data.no_telp_wali);
    }

    $('#wrapper-cari-santri').slideUp(200);
    $('#card-santri-terpilih').slideDown(200);
    $('#box-hasil-cari-santri').hide();
    
    // Close modal if open
    var modalEl = document.getElementById('modalKatalogSantri');
    if (modalEl) {
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }
}

// Tombol Ganti Santri
$('#btn-ganti-santri').on('click', function() {
    $('#input-hidden-santri-id').val('');
    $('#card-santri-terpilih').slideUp(200);
    $('#wrapper-cari-santri').slideDown(200);
    $('#input-search-santri').val('').focus();
    $('#ticket-nama-santri').text('Pilih Santri Terlebih Dahulu');
    $('#ticket-sub-santri').text('NIS: ------ • Komplek Utama');
});

// Live Search Input Autocomplete
$('#input-search-santri').on('input', function() {
    var keyword = $(this).val().trim();
    clearTimeout(searchTimeout);

    if (keyword.length < 2) {
        $('#box-hasil-cari-santri').hide().empty();
        return;
    }

    $('#search-spinner').show();
    searchTimeout = setTimeout(function() {
        $.ajax({
            url: '{$urlCariSantri}',
            type: 'GET',
            data: { q: keyword },
            dataType: 'json',
            success: function(res) {
                $('#search-spinner').hide();
                var box = $('#box-hasil-cari-santri');
                box.empty();

                if (res.success && res.data.length > 0) {
                    $.each(res.data, function(idx, item) {
                        var initial = escapeHtml((item.nama_lengkap || '?').charAt(0).toUpperCase());
                        var avatar = isSafeFotoUrl(item.foto_url)
                            ? '<img src="' + escapeHtml(item.foto_url.trim()) + '" class="rounded-circle me-2.5 flex-shrink-0" style="width: 38px; height: 38px; object-fit: cover;">'
                            : '<div class="rounded-circle bg-emerald text-white d-flex align-items-center justify-content-center me-2.5 flex-shrink-0 fw-bold" style="width: 38px; height: 38px; font-size: 0.9rem;">' + initial + '</div>';

                        var row = $('<div class="p-2.5 border-bottom d-flex align-items-center justify-content-between search-item-result"></div>');
                        var left = $('<div class="d-flex align-items-center"></div>')
                            .append(avatar)
                            .append('<div><div class="fw-bold text-dark small">' + escapeHtml(item.nama_lengkap) + '</div><div class="text-muted" style="font-size: 11.5px;">NIS: ' + escapeHtml(item.nis) + ' • ' + escapeHtml(item.komplek) + ' (Kamar ' + escapeHtml(item.kamar) + ')</div></div>');
                        var right = $('<div><span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1" style="font-size: 10px;">' + escapeHtml(item.unit_nama) + '</span><span class="badge bg-light text-dark border" style="font-size: 10px;">' + escapeHtml(item.kelas_nama) + '</span></div>');

                        row.append(left).append(right);
                        row.on('click', function() {
                            pilihSantri(item);
                        });
                        box.append(row);
                    });
                    box.show();
                } else {
                    box.html('<div class="p-3 text-center text-muted small"><i class="fas fa-info-circle me-1"></i> Tidak ditemukan santri dengan kata kunci "' + escapeHtml(keyword) + '".</div>').show();
                }
            },
            error: function() {
                $('#search-spinner').hide();
            }
        });
    }, 250);
});

// Modal Katalog Search
function loadModalSantri() {
    var q = $('#modal-filter-q').val().trim();
    var gender = $('#modal-filter-gender').val();

    $('#modal-santri-list').html('<div class="p-4 text-center text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2 text-success"></i><div class="small">Memuat data santri...</div></div>');

    $.ajax({
        url: '{$urlCariSantri}',
        type: 'GET',
        data: { q: q, jenis_kelamin: gender },
        dataType: 'json',
        success: function(res) {
            var list = $('#modal-santri-list');
            list.empty();
            if (res.success && res.data.length > 0) {
                $.each(res.data, function(idx, item) {
                    var initial = escapeHtml((item.nama_lengkap || '?').charAt(0).toUpperCase());
                    var avatar = isSafeFotoUrl(item.foto_url)
                        ? '<img src="' + escapeHtml(item.foto_url.trim()) + '" class="rounded-circle me-3 flex-shrink-0" style="width: 42px; height: 42px; object-fit: cover;">'
                        : '<div class="rounded-circle bg-emerald text-white d-flex align-items-center justify-content-center me-3 flex-shrink-0 fw-bold" style="width: 42px; height: 42px;">' + initial + '</div>';

                    var btnPilih = $('<button type="button" class="btn btn-sm btn-emerald text-white fw-bold rounded-pill px-3 shadow-xs" style="font-size: 12px;"><i class="fas fa-check me-1"></i> Pilih</button>');
                    btnPilih.on('click', function() {
                        pilihSantri(item);
                    });

                    var itemRow = $('<div class="list-group-item d-flex align-items-center justify-content-between p-3"></div>');
                    var left = $('<div class="d-flex align-items-center"></div>')
                        .append(avatar)
                        .append('<div><h6 class="fw-bold mb-0 text-dark">' + escapeHtml(item.nama_lengkap) + '</h6><div class="small text-muted" style="font-size: 12px;">NIS: ' + escapeHtml(item.nis) + ' • ' + escapeHtml(item.komplek) + ' (Kamar ' + escapeHtml(item.kamar) + ')</div><div class="small text-primary fw-semibold" style="font-size: 11.5px;">' + escapeHtml(item.unit_nama) + ' • Kelas ' + escapeHtml(item.kelas_nama) + '</div></div>');

                    itemRow.append(left).append(btnPilih);
                    list.append(itemRow);
                });
            } else {
                list.html('<div class="p-4 text-center text-muted small">Tidak ditemukan santri yang sesuai kriteria pencarian.</div>');
            }
        }
    });
}

$('#btn-modal-cari').on('click', loadModalSantri);
$('#modal-filter-q').on('keypress', function(e) {
    if (e.which === 13) {
        e.preventDefault();
        loadModalSantri();
    }
});
$('#modalKatalogSantri').on('shown.bs.modal', function() {
    $('#modal-filter-q').focus();
    loadModalSantri();
});

// Hitung Durasi & Update Ringkasan
function hitungDurasi() {
    var tgl1 = $('#tgl-pulang').val();
    var tgl2 = $('#tgl-kembali-rencana').val();
    if (tgl1 && tgl2) {
        var d1 = new Date(tgl1);
        var d2 = new Date(tgl2);
        var diffTime = d2 - d1;
        var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
        if (diffDays < 1) diffDays = 1;
        $('#durasi-hari-text').text(diffDays + ' Hari');
        
        var opt = { day: 'numeric', month: 'short', year: 'numeric' };
        $('#ticket-tgl-pulang').text(d1.toLocaleDateString('id-ID', opt));
        $('#ticket-tgl-kembali').text(d2.toLocaleDateString('id-ID', opt));
    }
}

// Preset Quick Buttons Click
$('.preset-btn').on('click', function() {
    $('.preset-btn').removeClass('active btn-emerald text-white').addClass('btn-white text-dark');
    $(this).addClass('active btn-emerald text-white').removeClass('btn-white text-dark');

    var days = parseInt($(this).data('days')) || 3;
    var tglPulangVal = $('#tgl-pulang').val();
    var baseDate = tglPulangVal ? new Date(tglPulangVal) : new Date();

    var targetDate = new Date(baseDate);
    targetDate.setDate(targetDate.getDate() + (days - 1));

    var yyyy = targetDate.getFullYear();
    var mm = String(targetDate.getMonth() + 1).padStart(2, '0');
    var dd = String(targetDate.getDate()).padStart(2, '0');
    var formattedDate = yyyy + '-' + mm + '-' + dd;

    $('#tgl-kembali-rencana').val(formattedDate);
    hitungDurasi();
});

$('#tgl-pulang, #tgl-kembali-rencana').on('change', hitungDurasi);

// Quick Alasan Chips
$('.alasan-chip-btn').on('click', function() {
    $('.alasan-chip-btn').removeClass('active');
    $(this).addClass('active');
    var val = $(this).data('value');
    $('#select-alasan').val(val).trigger('change');
});
$('#select-alasan').on('change', function() {
    var val = $(this).val();
    $('.alasan-chip-btn').removeClass('active');
    $('.alasan-chip-btn[data-value="' + val + '"]').addClass('active');
});

// Sembunyikan box hasil klik di luar
$(document).on('click', function(e) {
    if (!$(e.target).closest('#wrapper-cari-santri').length) {
        $('#box-hasil-cari-santri').hide();
    }
});

// Loading state on form submit to prevent double-click
$('#form-santri-pulang').on('beforeSubmit', function() {
    var btn = $('#btn-submit-izin');
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> Menerbitkan Surat Izin Pulang...');
    return true;
});
JS;
$this->registerJs($js);
?>
