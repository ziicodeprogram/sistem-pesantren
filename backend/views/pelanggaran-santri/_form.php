<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use common\models\Santri;
use common\models\PelanggaranSantri;

/* @var $this yii\web\View */
/* @var $model common\models\PelanggaranSantri */
/* @var $form yii\widgets\ActiveForm */

$santriTerpilih = $model->santri;
$hasSantri = !empty($model->santri_id) && $santriTerpilih !== null;

$isSekolahOnly = Yii::$app->has('tenantManager') && Yii::$app->tenantManager->isSekolahOnly();
$isPesantrenOnly = Yii::$app->has('tenantManager') && Yii::$app->tenantManager->isPesantrenOnly();
$isYayasan = !$isSekolahOnly && !$isPesantrenOnly;
?>

<div class="pelanggaran-santri-form">

    <?php $form = ActiveForm::begin([
        'id' => 'form-pelanggaran-santri',
        'enableClientValidation' => true,
    ]); ?>

    <!-- Hidden Fields Model -->
    <?= $form->field($model, 'santri_id', ['options' => ['class' => 'd-none']])->hiddenInput([
        'id' => 'input-hidden-santri-id',
        'required' => true,
    ])->label(false) ?>

    <?= $form->field($model, 'komplek', ['options' => ['class' => 'd-none']])->hiddenInput(['id' => 'input-komplek'])->label(false) ?>
    <?= $form->field($model, 'kamar', ['options' => ['class' => 'd-none']])->hiddenInput(['id' => 'input-kamar'])->label(false) ?>

    <div class="row g-4 g-xl-5">

        <!-- ======================================================== -->
        <!-- 🔴 PANEL KIRI: DATA SANTRI & WAKTU KEJADIAN              -->
        <!-- ======================================================== -->
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 master-card-panel">
                
                <!-- Panel Header -->
                <div class="card-header bg-white border-0 border-bottom border-light-subtle p-3.5 p-md-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <div class="panel-icon-circle bg-danger text-white flex-shrink-0">
                                <i class="fas fa-user-times fs-6"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Data Santri & Waktu</h5>
                                <p class="text-muted small mb-0">Identitas santri yang melanggar & waktu kejadian</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel Body -->
                <div class="card-body p-3.5 p-md-4">

                    <!-- IDENTITAS SANTRI -->
                    <div class="mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                <i class="fas fa-id-card-clip text-danger"></i>
                                <span>Identitas Santri <span class="text-danger">*</span></span>
                            </label>
                            <span class="badge bg-light text-secondary border rounded-pill px-2 py-0.5" style="font-size: 11px;">Wajib</span>
                        </div>

                        <!-- Kotak Pencarian Santri (Tampil jika belum pilih) -->
                        <div id="wrapper-cari-santri" class="position-relative" style="display: <?= $hasSantri ? 'none' : 'block' ?>;">
                            <div class="input-group input-group-lg search-input-group shadow-xs">
                                <span class="input-group-text bg-white border-end-0 text-danger ps-3 pe-2">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" id="input-search-santri" class="form-control border-start-0 py-3" 
                                       placeholder="Ketik nama lengkap, NIS santri..." 
                                       autocomplete="off" style="font-size: 0.95rem;">
                                <button class="btn btn-outline-danger fw-bold px-3 text-nowrap d-flex align-items-center gap-1.5" 
                                        type="button" data-bs-toggle="modal" data-bs-target="#modalKatalogSantri" title="Buka Katalog Lengkap Santri">
                                    <i class="fas fa-th-list"></i>
                                    <span class="d-none d-sm-inline">Katalog</span>
                                </button>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-2 px-1 text-muted" style="font-size: 12px;">
                                <span><i class="fas fa-keyboard text-warning me-1"></i> Ketik nama atau nomor NIS santri</span>
                                <span id="search-spinner" style="display: none;" class="text-danger fw-bold">
                                    <i class="fas fa-spinner fa-spin me-1"></i> Mencari...
                                </span>
                            </div>

                            <!-- Floating Autocomplete Results Dropdown -->
                            <div id="box-hasil-cari-santri" class="floating-autocomplete-box shadow-lg" style="display: none;"></div>
                        </div>

                        <!-- Santri Terpilih Hero Strip -->
                        <div id="card-santri-terpilih" class="santri-hero-strip border-danger-subtle" style="display: <?= $hasSantri ? 'block' : 'none' ?>; background: linear-gradient(135deg, rgba(254, 242, 242, 0.85) 0%, rgba(255, 245, 245, 0.5) 100%); border: 1.5px solid rgba(239, 68, 68, 0.25);">
                            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div id="foto-santri-terpilih" class="santri-avatar-circle flex-shrink-0 shadow-xs" style="background: linear-gradient(135deg, #b91c1c 0%, #ef4444 100%);">
                                        <?php if ($santriTerpilih && !empty($santriTerpilih->foto)): ?>
                                            <img src="<?= Yii::getAlias('@web/uploads/santri/') . $santriTerpilih->foto ?>" class="w-100 h-100" style="object-fit: cover;" alt="Foto">
                                        <?php else: ?>
                                            <?= strtoupper(substr($santriTerpilih ? $santriTerpilih->nama_lengkap : 'S', 0, 1)) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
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
                                <?php if (!$isSekolahOnly): ?>
                                <div class="meta-item item-asrama-meta" style="<?= ($santriTerpilih && $santriTerpilih->status_mukim === 'Non-Mukim') ? 'display:none;' : '' ?>">
                                    <span class="meta-label"><i class="fas fa-building text-danger me-1"></i> Komplek</span>
                                    <span class="meta-value" id="preview-komplek"><?= Html::encode($model->komplek ?: ($santriTerpilih ? $santriTerpilih->komplek : '-')) ?></span>
                                </div>
                                <div class="meta-item item-asrama-meta" style="<?= ($santriTerpilih && $santriTerpilih->status_mukim === 'Non-Mukim') ? 'display:none;' : '' ?>">
                                    <span class="meta-label"><i class="fas fa-door-closed text-secondary me-1"></i> Kamar</span>
                                    <span class="meta-value" id="preview-kamar"><?= Html::encode($model->kamar ?: ($santriTerpilih ? $santriTerpilih->kamar : '-')) ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="meta-item">
                                    <span class="meta-label"><i class="fas fa-user-tag text-success me-1"></i> Status</span>
                                    <span class="meta-value" id="preview-status-mukim">
                                        <?php if ($isSekolahOnly): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Siswa (Laju)</span>
                                        <?php elseif ($isPesantrenOnly): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Santri Mukim</span>
                                        <?php else: ?>
                                            <?= ($santriTerpilih && $santriTerpilih->status_mukim === 'Non-Mukim') ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Laju</span>' : '<span class="badge bg-success-subtle text-success border border-success-subtle">Mukim</span>' ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label"><i class="fas fa-graduation-cap text-primary me-1"></i> Unit</span>
                                    <span class="meta-value text-primary" id="preview-unit"><?= Html::encode($santriTerpilih && $santriTerpilih->unit ? $santriTerpilih->unit->nama_unit : '-') ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label"><i class="fas fa-chalkboard text-info me-1"></i> Kelas</span>
                                    <span class="meta-value" id="preview-kelas"><?= Html::encode($santriTerpilih && $santriTerpilih->kelas ? $santriTerpilih->kelas->nama_kelas : '-') ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="section-divider my-4">

                    <!-- WAKTU KEJADIAN -->
                    <div class="row g-3">
                        <div class="col-12 col-sm-7">
                            <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                <i class="fas fa-calendar-day text-danger me-1"></i> Tanggal Kejadian <span class="text-danger">*</span>
                            </label>
                            <?= $form->field($model, 'tanggal_pelanggaran', ['options' => ['class' => 'm-0']])->input('date', [
                                'class' => 'form-control form-control-lg modern-form-control',
                                'required' => true,
                            ])->label(false) ?>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                <i class="far fa-clock text-muted me-1"></i> Jam Kejadian
                            </label>
                            <?= $form->field($model, 'waktu_pelanggaran', ['options' => ['class' => 'm-0']])->textInput([
                                'class' => 'form-control form-control-lg modern-form-control',
                                'placeholder' => '14:30',
                            ])->label(false) ?>
                        </div>
                    </div>

                    <div class="mt-4 p-3 rounded-3 bg-light border text-muted small">
                        <div class="fw-bold text-dark mb-1"><i class="fas fa-info-circle text-danger me-1"></i> Tata Tertib Kedisiplinan:</div>
                        Setiap santri memiliki rekam jejak poin pelanggaran. Akumulasi poin akan menentukan tindak lanjut pembinaan oleh Kamtib dan Dewan Masyayikh.
                    </div>

                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- 🟠 PANEL KANAN: BENTUK PELANGGARAN, POIN & SANKSI TAKZIR -->
        <!-- ======================================================== -->
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 master-card-panel">
                
                <!-- Panel Header -->
                <div class="card-header bg-white border-0 border-bottom border-light-subtle p-3.5 p-md-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <div class="panel-icon-circle bg-warning text-dark flex-shrink-0">
                                <i class="fas fa-gavel fs-6"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Rincian Pelanggaran & Takzir</h5>
                                <p class="text-muted small mb-0">Tentukan bentuk pelanggaran, poin, dan sanksi pembinaan</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel Body -->
                <div class="card-body p-3.5 p-md-4">

                    <!-- Kategori Pelanggaran -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark mb-1.5 d-flex align-items-center gap-1.5">
                            <i class="fas fa-tags text-warning"></i>
                            <span>Kategori Pelanggaran <span class="text-danger">*</span></span>
                        </label>
                        <?= $form->field($model, 'kategori_pelanggaran', ['options' => ['class' => 'm-0']])->dropDownList(PelanggaranSantri::getKategoriList(), [
                            'prompt' => '-- Pilih Kategori Pelanggaran --',
                            'class' => 'form-select form-select-lg modern-form-control',
                            'id' => 'select-kategori-pelanggaran',
                            'required' => true,
                        ])->label(false) ?>
                    </div>

                    <!-- Tingkat & Bobot Poin -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-7">
                            <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                Tingkat Pelanggaran <span class="text-danger">*</span>
                            </label>
                            <?= $form->field($model, 'tingkat_pelanggaran', ['options' => ['class' => 'm-0']])->dropDownList(PelanggaranSantri::getTingkatList(), [
                                'class' => 'form-select form-select-lg modern-form-control',
                                'id' => 'select-tingkat-pelanggaran',
                                'required' => true,
                            ])->label(false) ?>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                                Bobot Poin Pelanggaran
                            </label>
                            <div class="input-group input-group-lg">
                                <?= $form->field($model, 'poin', ['options' => ['class' => 'm-0 flex-grow-1']])->textInput([
                                    'class' => 'form-control form-control-lg modern-form-control fw-bold text-danger text-center',
                                    'id' => 'input-poin-pelanggaran',
                                    'type' => 'number',
                                    'min' => 1,
                                ])->label(false) ?>
                                <span class="input-group-text bg-light text-muted small">Poin</span>
                            </div>
                        </div>
                    </div>

                    <!-- Bentuk / Judul Pelanggaran -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                            Bentuk / Judul Pelanggaran <span class="text-danger">*</span>
                        </label>
                        <!-- Quick Presets -->
                        <div class="d-flex gap-1.5 flex-wrap mb-2">
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-1 preset-judul-btn" data-judul="Membolos Sholat Berjamaah" data-kategori="Ibadah & Sholat Jamaah" data-tingkat="Ringan" data-poin="5">
                                Bolos Jamaah
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-1 preset-judul-btn" data-judul="Membolos Pengajian Kitab Kuning" data-kategori="Pengajian & Madrasah" data-tingkat="Ringan" data-poin="5">
                                Bolos Ngaji
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-1 preset-judul-btn" data-judul="Terlambat Kembali dari Izin Pulang" data-kategori="Perizinan & Keluar Pondok" data-tingkat="Sedang" data-poin="15">
                                Telat Pulang
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-1 preset-judul-btn" data-judul="Keluar Area Pesantren Tanpa Izin" data-kategori="Perizinan & Keluar Pondok" data-tingkat="Sedang" data-poin="20">
                                Keluar Tanpa Izin
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2.5 py-1 preset-judul-btn" data-judul="Membawa / Menggunakan HP Ilegal" data-kategori="Pelanggaran Berat" data-tingkat="Berat" data-poin="50">
                                HP Ilegal
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2.5 py-1 preset-judul-btn" data-judul="Merokok / Vape di Lingkungan Pondok" data-kategori="Pelanggaran Berat" data-tingkat="Berat" data-poin="50">
                                Merokok
                            </button>
                        </div>

                        <?= $form->field($model, 'judul_pelanggaran', ['options' => ['class' => 'm-0']])->textInput([
                            'id' => 'input-judul-pelanggaran',
                            'class' => 'form-control form-control-lg modern-form-control',
                            'placeholder' => 'Misal: Membolos Sholat Subuh Berjamaah di Masjid...',
                            'required' => true,
                        ])->label(false) ?>
                    </div>

                    <!-- Kronologi / Keterangan -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                            Kronologi / Catatan Kejadian
                        </label>
                        <?= $form->field($model, 'keterangan', ['options' => ['class' => 'm-0']])->textarea([
                            'rows' => 2,
                            'class' => 'form-control modern-form-control',
                            'placeholder' => 'Rincian kejadian saat razia / patroli kamtib...',
                        ])->label(false) ?>
                    </div>

                    <!-- Sanksi / Takzir -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                            Sanksi / Takzir yang Diberikan
                        </label>
                        <div class="d-flex gap-1.5 flex-wrap mb-2">
                            <button type="button" class="btn btn-xs btn-light border rounded-pill px-2.5 py-1 preset-takzir-btn" data-takzir="Membaca Al-Qur'an 1 Juz di serambi masjid pos kamtib">
                                Baca Qur'an 1 Juz
                            </button>
                            <button type="button" class="btn btn-xs btn-light border rounded-pill px-2.5 py-1 preset-takzir-btn" data-takzir="Membersihkan kamar mandi asrama dan halaman komplek">
                                Bersihkan Komplek
                            </button>
                            <button type="button" class="btn btn-xs btn-light border rounded-pill px-2.5 py-1 preset-takzir-btn" data-takzir="Menghafal 20 bait nadzom Imrithi/Alfiyah dan setor ke kamtib">
                                Hafalan Nadzom
                            </button>
                            <button type="button" class="btn btn-xs btn-light border rounded-pill px-2.5 py-1 preset-takzir-btn" data-takzir="Piket pos keamanan selama 3 hari berturut-turut">
                                Piket Pos Kamtib
                            </button>
                        </div>
                        <?= $form->field($model, 'tindakan_hukuman', ['options' => ['class' => 'm-0']])->textarea([
                            'rows' => 2,
                            'id' => 'input-tindakan-hukuman',
                            'class' => 'form-control modern-form-control',
                            'placeholder' => 'Misal: Membaca Al-Qur\'an 1 Juz di depan pos kamtib dan membersihkan halaman masjid...',
                        ])->label(false) ?>
                    </div>

                    <!-- Status Penyelesaian -->
                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider mb-1.5" style="font-size: 11px;">
                            Status Penyelesaian
                        </label>
                        <?= $form->field($model, 'status_penyelesaian', ['options' => ['class' => 'm-0']])->dropDownList(PelanggaranSantri::getStatusList(), [
                            'class' => 'form-select modern-form-control',
                        ])->label(false) ?>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="d-grid gap-2">
                        <button type="submit" id="btn-submit-pelanggaran" class="btn btn-danger btn-lg text-white fw-bold rounded-pill py-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                            <i class="fas fa-save fs-5"></i>
                            <span>Simpan Catatan Pelanggaran Santri</span>
                        </button>
                        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Batal & Kembali ke Daftar', ['index'], [
                            'class' => 'btn btn-outline-secondary rounded-pill py-2.5 fw-semibold small'
                        ]) ?>
                    </div>

                </div>
            </div>
        </div>

    </div>

    <?php ActiveForm::end(); ?>

</div>

<!-- MODAL KATALOG SANTRI -->
<div class="modal fade" id="modalKatalogSantri" tabindex="-1" aria-labelledby="modalKatalogSantriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 text-white p-3 p-md-4" style="background: linear-gradient(135deg, #450a0a 0%, #991b1b 100%);">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-circle bg-white bg-opacity-20 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="fas fa-search text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="modalKatalogSantriLabel">
                            Katalog & Pencarian Santri
                        </h5>
                        <small class="text-white text-opacity-75" style="font-size: 12px;">Pilih santri yang akan dicatat pelanggarannya</small>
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
                        <button type="button" id="btn-modal-cari" class="btn btn-danger text-white w-100 fw-bold py-2.5 rounded-3">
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
.btn-xs {
    font-size: 11px;
    padding: 3px 8px;
}
.master-card-panel {
    border-radius: 20px !important;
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
.modern-form-control {
    border-radius: 12px !important;
    border: 1.5px solid #cbd5e1;
    font-size: 0.95rem;
    transition: all 0.15s ease-in-out;
}
.modern-form-control:focus {
    border-color: #dc2626 !important;
    box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
}
.search-input-group {
    border-radius: 14px;
    overflow: hidden;
    border: 1.5px solid #cbd5e1;
}
.search-input-group:focus-within {
    border-color: #dc2626;
    box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
}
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
    background-color: #fef2f2 !important;
}
.santri-hero-strip {
    border-radius: 16px;
    padding: 18px;
}
.santri-avatar-circle {
    width: 54px;
    height: 54px;
    border-radius: 50%;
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
    border-top: 1px solid rgba(239, 68, 68, 0.2);
}
@media (min-width: 576px) {
    .santri-meta-strip {
        grid-template-columns: repeat(4, 1fr);
    }
}
.meta-item {
    background: #ffffff;
    border: 1px solid rgba(239, 68, 68, 0.15);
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
.section-divider {
    border-color: #f1f5f9;
    opacity: 0.8;
}
</style>

<?php
$urlCariSantri = Url::to(['cari-santri']);
$js = <<<JS
var searchTimeout = null;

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

    // Update status mukim badge & visibility of komplek/kamar
    if (data.status_mukim === 'Non-Mukim') {
        $('#preview-status-mukim').html('<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Laju (Non-Mukim)</span>');
        $('.item-asrama-meta').hide();
    } else {
        $('#preview-status-mukim').html('<span class="badge bg-success-subtle text-success border border-success-subtle">Mukim (Asrama)</span>');
        $('.item-asrama-meta').show();
    }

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

    if (isSafeFotoUrl(data.foto_url)) {
        $('#foto-santri-terpilih').html('<img src="' + escapeHtml(data.foto_url.trim()) + '" class="w-100 h-100" style="object-fit: cover;">');
    } else {
        var initial = (data.nama_lengkap || '?').charAt(0).toUpperCase();
        $('#foto-santri-terpilih').text(initial);
    }

    $('#wrapper-cari-santri').slideUp(200);
    $('#card-santri-terpilih').slideDown(200);
    $('#box-hasil-cari-santri').hide();
    
    var modalEl = document.getElementById('modalKatalogSantri');
    if (modalEl) {
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }
}

function escapeHtmlForm(str) {
    if (str === null || typeof str === 'undefined') return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function isSafePhotoUrlForm(url) {
    return typeof url === 'string' && /^(\/|https?:\/\/)/i.test(url.trim());
}

$('#btn-ganti-santri').on('click', function() {
    $('#input-hidden-santri-id').val('');
    $('#card-santri-terpilih').slideUp(200);
    $('#wrapper-cari-santri').slideDown(200);
    $('#input-search-santri').val('').focus();
});

// Live Search Autocomplete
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
                        var initial = escapeHtmlForm((item.nama_lengkap || '?').charAt(0).toUpperCase());
                        var avatar = isSafePhotoUrlForm(item.foto_url)
                            ? '<img src="' + escapeHtmlForm(item.foto_url.trim()) + '" class="rounded-circle me-2.5 flex-shrink-0" style="width: 38px; height: 38px; object-fit: cover;">'
                            : '<div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center me-2.5 flex-shrink-0 fw-bold" style="width: 38px; height: 38px; font-size: 0.9rem;">' + initial + '</div>';

                        var row = $('<div class="p-2.5 border-bottom d-flex align-items-center justify-content-between search-item-result"></div>');
                        var left = $('<div class="d-flex align-items-center"></div>')
                            .append(avatar)
                            .append('<div><div class="fw-bold text-dark small">' + escapeHtmlForm(item.nama_lengkap) + '</div><div class="text-muted" style="font-size: 11.5px;">NIS: ' + escapeHtmlForm(item.nis) + ' • ' + escapeHtmlForm(item.komplek) + ' (Kamar ' + escapeHtmlForm(item.kamar) + ')</div></div>');
                        var right = $('<div><span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1" style="font-size: 10px;">' + escapeHtmlForm(item.unit_nama) + '</span><span class="badge bg-light text-dark border" style="font-size: 10px;">' + escapeHtmlForm(item.kelas_nama) + '</span></div>');

                        row.append(left).append(right);
                        row.on('click', function() {
                            pilihSantri(item);
                        });
                        box.append(row);
                    });
                    box.show();
                } else {
                    box.html('<div class="p-3 text-center text-muted small"><i class="fas fa-info-circle me-1"></i> Tidak ditemukan santri dengan kata kunci "' + escapeHtmlForm(keyword) + '".</div>').show();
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

    $('#modal-santri-list').html('<div class="p-4 text-center text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2 text-danger"></i><div class="small">Memuat data santri...</div></div>');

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
                    var initial = escapeHtmlForm((item.nama_lengkap || '?').charAt(0).toUpperCase());
                    var avatar = isSafePhotoUrlForm(item.foto_url)
                        ? '<img src="' + escapeHtmlForm(item.foto_url.trim()) + '" class="rounded-circle me-3 flex-shrink-0" style="width: 42px; height: 42px; object-fit: cover;">'
                        : '<div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center me-3 flex-shrink-0 fw-bold" style="width: 42px; height: 42px;">' + initial + '</div>';

                    var btnPilih = $('<button type="button" class="btn btn-sm btn-danger fw-bold rounded-pill px-3 shadow-xs" style="font-size: 12px;"><i class="fas fa-check me-1"></i> Pilih</button>');
                    btnPilih.on('click', function() {
                        pilihSantri(item);
                    });

                    var itemRow = $('<div class="list-group-item d-flex align-items-center justify-content-between p-3"></div>');
                    var left = $('<div class="d-flex align-items-center"></div>')
                        .append(avatar)
                        .append('<div><h6 class="fw-bold mb-0 text-dark">' + escapeHtmlForm(item.nama_lengkap) + '</h6><div class="small text-muted" style="font-size: 12px;">NIS: ' + escapeHtmlForm(item.nis) + ' • ' + escapeHtmlForm(item.komplek) + ' (Kamar ' + escapeHtmlForm(item.kamar) + ')</div><div class="small text-primary fw-semibold" style="font-size: 11.5px;">' + escapeHtmlForm(item.unit_nama) + ' • Kelas ' + escapeHtmlForm(item.kelas_nama) + '</div></div>');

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

// Update poin ketika tingkat diubah
$('#select-tingkat-pelanggaran').on('change', function() {
    var tingkat = $(this).val();
    if (tingkat === 'Berat') {
        $('#input-poin-pelanggaran').val(50);
    } else if (tingkat === 'Sedang') {
        $('#input-poin-pelanggaran').val(15);
    } else {
        $('#input-poin-pelanggaran').val(5);
    }
});

// Quick preset judul
$('.preset-judul-btn').on('click', function() {
    var judul = $(this).data('judul');
    var kategori = $(this).data('kategori');
    var tingkat = $(this).data('tingkat');
    var poin = $(this).data('poin');

    $('#input-judul-pelanggaran').val(judul);
    $('#select-kategori-pelanggaran').val(kategori);
    $('#select-tingkat-pelanggaran').val(tingkat).trigger('change');
    $('#input-poin-pelanggaran').val(poin);
});

// Quick preset takzir
$('.preset-takzir-btn').on('click', function() {
    var takzir = $(this).data('takzir');
    $('#input-tindakan-hukuman').val(takzir);
});

// Tutup box search jika klik di luar
$(document).on('click', function(e) {
    if (!$(e.target).closest('#wrapper-cari-santri').length) {
        $('#box-hasil-cari-santri').hide();
    }
});
JS;
$this->registerJs($js);
?>
