<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use common\models\SantriSakit;
use common\models\Santri;

/** @var yii\web\View $this */
/** @var common\models\SantriSakit $model */
/** @var yii\widgets\ActiveForm $form */

// =========================================================================
// 🌟 1. REGISTER SELECT2 DENGAN TEMA BOOTSTRAP 5 🌟
// =========================================================================
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['depends' => [\yii\web\JqueryAsset::class]]);

// =========================================================================
// 🌟 2. AMBIL DATA SELURUH SANTRI AKTIF UNTUK DROPDOWN & MODAL PENCARIAN 🌟
// =========================================================================
$selectedSantri = $model->santri;

$listSantri = Santri::find()
    ->with(['unit', 'kelas'])
    ->where(['status_aktif' => 1])
    ->andWhere(['!=', 'status_mukim', 'Non-Mukim'])
    ->orderBy(['nama_lengkap' => SORT_ASC])
    ->all();

// Filter list unik untuk modal pencarian cepat
$filterKelasList = [];
$filterKomplekList = [];
foreach ($listSantri as $s) {
    $kls = $s->kelas ? $s->kelas->nama_kelas : ($s->unit ? $s->unit->nama_unit : null);
    if ($kls && !in_array($kls, $filterKelasList)) {
        $filterKelasList[] = $kls;
    }
    $kmr = trim((string)(!empty($s->kamar) ? $s->kamar : $s->komplek));
    if (!empty($kmr) && !in_array($kmr, $filterKomplekList)) {
        $filterKomplekList[] = $kmr;
    }
}
sort($filterKelasList);
sort($filterKomplekList);
?>

<style>
    /* Styling khusus Card Pemilih & Modal */
    .santri-modal-item {
        transition: all 0.2s ease-in-out;
        border: 1px solid #e9ecef;
        background-color: #fff;
    }
    .santri-modal-item:hover {
        background-color: #f8faff;
        border-color: #0d6efd;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(13, 110, 253, 0.12);
    }
    .santri-modal-item.active-selected {
        background-color: #e7f1ff;
        border-color: #0d6efd;
    }
    .select2-container--bootstrap-5 .select2-selection {
        border-radius: 0.5rem;
        min-height: 42px;
        display: flex;
        align-items: center;
    }
    #modal-santri-items {
        max-height: 460px;
        overflow-y: auto;
        padding-right: 4px;
    }
    #modal-santri-items::-webkit-scrollbar {
        width: 6px;
    }
    #modal-santri-items::-webkit-scrollbar-thumb {
        background: #ced4da;
        border-radius: 4px;
    }
    .preview-highlight {
        animation: highlightPulse 1.5s ease-out;
    }
    @keyframes highlightPulse {
        0% { background-color: #d1e7dd; transform: scale(1.01); }
        50% { background-color: #cff4fc; }
        100% { background-color: #cff4fc; transform: scale(1); }
    }
</style>

<div class="santri-sakit-form">
    <?php $form = ActiveForm::begin([
        'id' => 'form-santri-sakit',
        'options' => ['enctype' => 'multipart/form-data'],
    ]); ?>

    <div class="row g-4">
        <!-- Kolom Kiri: Data Santri & Waktu Sakit -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-3">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fas fa-user-injured text-primary me-2"></i>Identitas Santri & Periode Sakit
                    </h5>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalCariSantri">
                        <i class="fas fa-search me-1"></i>
                        <span>Pencarian Cepat</span>
                    </button>
                </div>

                <!-- Input Pilih Santri -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold mb-0">Pilih Santri <span class="text-danger">*</span></label>
                        <span class="badge bg-light text-secondary border">Total: <?= count($listSantri) ?> Santri Aktif</span>
                    </div>

                    <select id="select-santri" name="SantriSakit[santri_id]" class="form-control form-select select2-santri" required style="width: 100%;">
                        <option value="">-- Ketik Nama atau NIS Santri --</option>
                        <?php foreach ($listSantri as $s): ?>
                            <?php
                            $kamar = !empty($s->kamar) ? $s->kamar : (!empty($s->komplek) ? $s->komplek : 'Asrama');
                            $kelas = $s->kelas ? $s->kelas->nama_kelas : ($s->unit ? $s->unit->nama_unit : '-');
                            $telp = $s->no_telepon_wali ?: ($s->ibu_no_telepon ?: '-');
                            $wali = $s->nama_ayah ?: ($s->nama_ibu ?: 'Wali');
                            $isSelected = ($model->santri_id == $s->id || ($selectedSantri && $selectedSantri->id == $s->id));
                            ?>
                            <option value="<?= $s->id ?>" 
                                    data-nama="<?= Html::encode($s->nama_lengkap) ?>" 
                                    data-nis="<?= Html::encode($s->nis) ?>" 
                                    data-kelas="<?= Html::encode($kelas) ?>" 
                                    data-kamar="<?= Html::encode($kamar) ?>" 
                                    data-telp="<?= Html::encode($telp) ?>" 
                                    data-wali="<?= Html::encode($wali) ?>" 
                                    data-gender="<?= Html::encode($s->jenis_kelamin) ?>"
                                    <?= $isSelected ? 'selected' : '' ?>>
                                <?= Html::encode($s->nama_lengkap) ?> (NIS: <?= Html::encode($s->nis) ?>) - <?= Html::encode($kelas) ?> [<?= Html::encode($kamar) ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text small text-muted d-flex align-items-center justify-content-between mt-1">
                        <span><i class="fas fa-info-circle text-primary me-1"></i>Ketik nama/NIS di dropdown, atau gunakan tombol <b>Pencarian Cepat</b> di atas.</span>
                    </div>
                </div>

                <!-- Preview Info Santri yang Dipilih -->
                <div id="santri-preview-card" class="card border border-info-subtle bg-info-subtle p-3 rounded-4 mb-3 <?= $selectedSantri ? '' : 'd-none' ?>">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle <?= ($selectedSantri && $selectedSantri->jenis_kelamin === 'P') ? 'bg-danger' : 'bg-primary' ?> text-white d-flex align-items-center justify-content-center fw-bold fs-4 shadow-sm" style="width: 52px; height: 52px; flex-shrink: 0;" id="preview-avatar">
                            <?= $selectedSantri ? strtoupper(substr($selectedSantri->nama_lengkap, 0, 1)) : 'S' ?>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between">
                                <h6 class="fw-bold mb-0 text-dark fs-5" id="preview-nama"><?= $selectedSantri ? Html::encode($selectedSantri->nama_lengkap) : '' ?></h6>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" id="preview-status-badge">
                                    <i class="fas fa-check-circle me-1"></i>Terpilih
                                </span>
                            </div>
                            <div class="small text-muted mt-1" id="preview-meta">
                                NIS: <span class="fw-bold text-dark" id="preview-nis"><?= $selectedSantri ? Html::encode($selectedSantri->nis) : '' ?></span> &bull; 
                                Kelas: <span class="badge bg-primary-subtle text-primary border" id="preview-kelas"><?= $selectedSantri && $selectedSantri->kelas ? Html::encode($selectedSantri->kelas->nama_kelas) : '-' ?></span> &bull; 
                                Kamar: <span class="badge bg-secondary-subtle text-secondary border" id="preview-kamar"><?= $selectedSantri ? Html::encode($selectedSantri->kamar ?: ($selectedSantri->komplek ?: 'Asrama')) : '-' ?></span>
                            </div>
                            <div class="small text-dark mt-2 pt-2 border-top border-info-subtle d-flex align-items-center justify-content-between flex-wrap gap-2" id="preview-wali">
                                <div>
                                    <i class="fas fa-phone-alt text-primary me-1"></i>Kontak Wali: <span class="fw-bold" id="preview-telp"><?= $selectedSantri ? Html::encode($selectedSantri->no_telepon_wali ?: ($selectedSantri->ibu_no_telepon ?: '-')) : '-' ?></span>
                                </div>
                                <div id="preview-wa-wrapper" class="<?= ($selectedSantri && ($selectedSantri->no_telepon_wali || $selectedSantri->ibu_no_telepon)) ? '' : 'd-none' ?>">
                                    <?php 
                                    $rawWa = $selectedSantri ? ($selectedSantri->no_telepon_wali ?: $selectedSantri->ibu_no_telepon) : '';
                                    $cleanWa = preg_replace('/[^0-9]/', '', (string)$rawWa);
                                    if (strpos($cleanWa, '0') === 0) {
                                        $cleanWa = '62' . substr($cleanWa, 1);
                                    }
                                    ?>
                                    <a href="https://wa.me/<?= $cleanWa ?>" target="_blank" id="preview-wa-link" class="btn btn-sm btn-success rounded-pill px-2 py-0 fw-bold" style="font-size: 11px;">
                                        <i class="fab fa-whatsapp me-1"></i>WhatsApp Wali
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <?= $form->field($model, 'tanggal_mulai')->input('date', [
                            'class' => 'form-control rounded-3',
                            'required' => true,
                        ]) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'tanggal_selesai')->input('date', [
                            'class' => 'form-control rounded-3',
                        ])->hint('Kosongkan jika masih dalam masa perawatan.') ?>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-7">
                        <?= $form->field($model, 'status')->dropDownList(SantriSakit::getStatusList(), [
                            'class' => 'form-select rounded-3',
                        ]) ?>
                    </div>
                    <div class="col-md-5">
                        <?= $form->field($model, 'suhu_tubuh')->textInput([
                            'class' => 'form-control rounded-3',
                            'placeholder' => 'Contoh: 38.5',
                        ]) ?>
                    </div>
                </div>

                <div class="alert alert-light border small text-muted rounded-3 mb-0">
                    <i class="fas fa-info-circle text-primary me-1"></i>
                    Santri yang tercatat sakit otomatis diberikan dispensasi <b>Sakit (S)</b> pada seluruh absensi (KBM Sekolah, Pesantren, Jamaah, dan Makan).
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rekam Medis & Tindakan -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-3">
                    <i class="fas fa-stethoscope text-success me-2"></i>Gejala, Diagnosa & Tindakan Medis
                </h5>

                <?= $form->field($model, 'keluhan')->textarea([
                    'rows' => 3,
                    'class' => 'form-control rounded-3',
                    'placeholder' => 'Contoh: Demam tinggi sejak semalam, pusing berat, mual dan muntah-muntah...',
                    'required' => true,
                ]) ?>

                <?= $form->field($model, 'diagnosa')->textInput([
                    'class' => 'form-control rounded-3',
                    'placeholder' => 'Contoh: Gejala Tifus / Flu Berat / Maag Akut',
                ]) ?>

                <?= $form->field($model, 'obat_tindakan')->textarea([
                    'rows' => 3,
                    'class' => 'form-control rounded-3',
                    'placeholder' => 'Contoh: Paracetamol 500mg 3x1 sesudah makan, Antasida 3x1, kompres air hangat, istirahat total di kamar UKS.',
                ]) ?>

                <?= $form->field($model, 'keterangan')->textarea([
                    'rows' => 2,
                    'class' => 'form-control rounded-3',
                    'placeholder' => 'Catatan tambahan petugas asrama / keamanan...',
                ]) ?>

                <?= $form->field($model, 'file_surat')->fileInput([
                    'class' => 'form-control rounded-3',
                ])->hint('Format: JPG, PNG, atau PDF (maks. 5MB). Lampirkan jika dirujuk ke faskes/RS atau memiliki surat dokter.') ?>

                <?php if (!empty($model->surat_dokter)): ?>
                    <div class="mt-2 p-2 bg-light rounded border small">
                        <i class="fas fa-file-medical text-primary me-1"></i>
                        Berkas saat ini: 
                        <a href="<?= Url::to(['santri-sakit/download-surat', 'id' => $model->id]) ?>" target="_blank" class="fw-bold text-primary">
                            <?= Html::encode($model->surat_dokter) ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tombol Simpan -->
    <div class="d-flex align-items-center justify-content-end gap-2 mt-4 pt-3 border-top">
        <?= Html::a('<i class="fas fa-times me-1"></i> Batal', ['index'], ['class' => 'btn btn-light border px-4 py-2 rounded-pill fw-semibold']) ?>
        <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Catatan Sakit', ['class' => 'btn btn-primary px-5 py-2 rounded-pill fw-bold shadow-sm']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<!-- ========================================================================= -->
<!-- 🌟 MODAL PENCARIAN & PEMILIHAN CEPAT SANTRI 🌟 -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalCariSantri" tabindex="-1" aria-labelledby="modalCariSantriLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <!-- Modal Header -->
            <div class="modal-header bg-primary text-white border-bottom-0 py-3 px-4 rounded-top-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fas fa-users-viewfinder fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="modalCariSantriLabel">Pencarian & Pemilihan Santri</h5>
                        <small class="text-white-50">Cari berdasarkan Nama, NIS, Kelas, atau Kamar Asrama</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body (Filters + Results) -->
            <div class="modal-body p-4 bg-light">
                <!-- Search Box -->
                <div class="input-group input-group-lg shadow-sm rounded-pill overflow-hidden border mb-3 bg-white">
                    <span class="input-group-text bg-white border-0 ps-3 text-primary">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" id="modal-filter-q" class="form-control border-0 px-2" placeholder="Ketik nama santri, NIS, atau kamar..." autocomplete="off">
                    <button class="btn btn-link text-muted border-0 pe-3 text-decoration-none" type="button" id="btn-clear-modal-search" title="Bersihkan">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>

                <!-- Quick Filters Row -->
                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-graduation-cap me-1"></i>Filter Kelas / Rombel</label>
                        <select id="modal-filter-kelas" class="form-select form-select-sm rounded-3">
                            <option value="">Semua Kelas (<?= count($filterKelasList) ?> Rombel)</option>
                            <?php foreach ($filterKelasList as $fk): ?>
                                <option value="<?= Html::encode($fk) ?>"><?= Html::encode($fk) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-door-open me-1"></i>Filter Kamar / Komplek</label>
                        <select id="modal-filter-komplek" class="form-select form-select-sm rounded-3">
                            <option value="">Semua Kamar / Asrama</option>
                            <?php foreach ($filterKomplekList as $fkm): ?>
                                <option value="<?= Html::encode($fkm) ?>"><?= Html::encode($fkm) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-venus-mars me-1"></i>Gender</label>
                        <div class="btn-group w-100 btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="modal-gender" id="modal-gender-all" value="" checked>
                            <label class="btn btn-outline-secondary" for="modal-gender-all">Semua</label>

                            <input type="radio" class="btn-check" name="modal-gender" id="modal-gender-l" value="L">
                            <label class="btn btn-outline-primary" for="modal-gender-l">Putra</label>

                            <input type="radio" class="btn-check" name="modal-gender" id="modal-gender-p" value="P">
                            <label class="btn btn-outline-danger" for="modal-gender-p">Putri</label>
                        </div>
                    </div>
                </div>

                <!-- Status Counter -->
                <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                    <span class="small fw-bold text-muted">
                        <i class="fas fa-list me-1"></i>Daftar Santri:
                    </span>
                    <span class="badge bg-primary-subtle text-primary border" id="modal-search-count">
                        Menampilkan <?= count($listSantri) ?> santri
                    </span>
                </div>

                <!-- Scrollable Items Container -->
                <div id="modal-santri-items" class="pe-1">
                    <?php foreach ($listSantri as $s): ?>
                        <?php
                        $kamar = !empty($s->kamar) ? $s->kamar : (!empty($s->komplek) ? $s->komplek : 'Asrama');
                        $kelas = $s->kelas ? $s->kelas->nama_kelas : ($s->unit ? $s->unit->nama_unit : '-');
                        $telp = $s->no_telepon_wali ?: ($s->ibu_no_telepon ?: '-');
                        $wali = $s->nama_ayah ?: ($s->nama_ibu ?: 'Wali');
                        $gender = $s->jenis_kelamin;
                        $avatarBg = ($gender === 'P') ? 'bg-danger' : 'bg-primary';
                        $initial = strtoupper(substr($s->nama_lengkap, 0, 1));
                        $isCurrent = ($model->santri_id == $s->id);
                        ?>
                        <div class="santri-modal-item p-3 mb-2 rounded-3 d-flex align-items-center justify-content-between <?= $isCurrent ? 'active-selected' : '' ?>"
                             data-id="<?= $s->id ?>"
                             data-nama="<?= Html::encode(strtolower($s->nama_lengkap)) ?>"
                             data-nama-real="<?= Html::encode($s->nama_lengkap) ?>"
                             data-nis="<?= Html::encode($s->nis) ?>"
                             data-kelas="<?= Html::encode($kelas) ?>"
                             data-kamar="<?= Html::encode($kamar) ?>"
                             data-telp="<?= Html::encode($telp) ?>"
                             data-wali="<?= Html::encode($wali) ?>"
                             data-gender="<?= Html::encode($gender) ?>"
                             style="cursor: pointer;">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle <?= $avatarBg ?> text-white d-flex align-items-center justify-content-center fw-bold fs-5 shadow-sm" style="width: 44px; height: 44px; flex-shrink: 0;">
                                    <?= $initial ?>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                        <span class="fw-bold text-dark fs-6 santri-name-label"><?= Html::encode($s->nama_lengkap) ?></span>
                                        <span class="badge bg-secondary-subtle text-secondary border">NIS: <?= Html::encode($s->nis) ?></span>
                                        <span class="badge bg-primary-subtle text-primary border"><i class="fas fa-graduation-cap me-1"></i><?= Html::encode($kelas) ?></span>
                                        <span class="badge bg-light text-dark border"><i class="fas fa-door-open me-1"></i><?= Html::encode($kamar) ?></span>
                                        <?php if ($gender === 'P'): ?>
                                            <span class="badge bg-danger-subtle text-danger border">Putri</span>
                                        <?php else: ?>
                                            <span class="badge bg-info-subtle text-info border">Putra</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted">
                                        <i class="fas fa-phone-alt text-primary me-1"></i>Wali: <span class="fw-semibold text-dark"><?= Html::encode($wali) ?></span> (<?= Html::encode($telp) ?>)
                                    </div>
                                </div>
                            </div>
                            <div class="ms-3 flex-shrink-0">
                                <button type="button" class="btn btn-sm <?= $isCurrent ? 'btn-success' : 'btn-outline-primary' ?> rounded-pill px-3 fw-bold btn-pilih-action">
                                    <i class="fas <?= $isCurrent ? 'fa-check-circle' : 'fa-check' ?> me-1"></i>
                                    <?= $isCurrent ? 'Terpilih' : 'Pilih' ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Empty State -->
                    <div id="modal-empty-state" class="d-none text-center py-5 bg-white rounded-3 border">
                        <div class="mb-3">
                            <i class="fas fa-user-slash text-muted fa-3x"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Santri Tidak Ditemukan</h6>
                        <p class="text-muted small mb-0">Coba ubah kata kunci pencarian atau sesuaikan filter kelas/kamar.</p>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer bg-white border-top py-2 px-4 rounded-bottom-4 d-flex justify-content-between">
                <span class="text-muted small"><i class="fas fa-mouse-pointer me-1"></i>Klik langsung pada baris santri untuk memilih.</span>
                <button type="button" class="btn btn-secondary rounded-pill px-4 btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 🌟 JAVASCRIPT LOGIC UNTUK SELECT2 & PENCARIAN MODAL CEPAT 🌟 -->
<!-- ========================================================================= -->
<?php
$js = <<<JS
$(document).ready(function() {
    var \$select = $('#select-santri');

    // Inisialisasi Select2 Tema Bootstrap 5
    if ($.fn.select2) {
        \$select.select2({
            theme: 'bootstrap-5',
            placeholder: '-- Ketik Nama atau NIS Santri --',
            allowClear: true,
            width: '100%'
        });
    }

    // Fungsi Update Preview Card Santri
    function updateSantriPreview(data) {
        if (!data || !data.nama) {
            $('#santri-preview-card').addClass('d-none');
            return;
        }

        $('#preview-nama').text(data.nama);
        $('#preview-nis').text(data.nis || '-');
        $('#preview-kelas').text(data.kelas || '-');
        $('#preview-kamar').text(data.kamar || '-');
        $('#preview-telp').text(data.telp || '-');
        
        var avatarChar = data.nama.charAt(0).toUpperCase();
        var \$avatar = $('#preview-avatar');
        \$avatar.text(avatarChar);

        if (data.gender === 'P') {
            \$avatar.removeClass('bg-primary').addClass('bg-danger');
        } else {
            \$avatar.removeClass('bg-danger').addClass('bg-primary');
        }

        // WhatsApp Link
        var rawTelp = (data.telp || '').replace(/[^0-9]/g, '');
        if (rawTelp.length >= 8) {
            if (rawTelp.startsWith('0')) {
                rawTelp = '62' + rawTelp.substring(1);
            }
            $('#preview-wa-link').attr('href', 'https://wa.me/' + rawTelp);
            $('#preview-wa-wrapper').removeClass('d-none');
        } else {
            $('#preview-wa-wrapper').addClass('d-none');
        }

        var \$card = $('#santri-preview-card');
        \$card.removeClass('d-none').removeClass('preview-highlight');
        setTimeout(function() {
            \$card.addClass('preview-highlight');
        }, 10);
    }

    // Saat dropdown diubah (baik via Select2 maupun biasa)
    \$select.on('change', function() {
        var selectedOpt = $(this).find('option:selected');
        if (selectedOpt.val()) {
            var data = {
                id: selectedOpt.val(),
                nama: selectedOpt.data('nama'),
                nis: selectedOpt.data('nis'),
                kelas: selectedOpt.data('kelas'),
                kamar: selectedOpt.data('kamar'),
                telp: selectedOpt.data('telp'),
                wali: selectedOpt.data('wali'),
                gender: selectedOpt.data('gender')
            };
            updateSantriPreview(data);

            // Tandai item di modal
            $('.santri-modal-item').removeClass('active-selected');
            $('.santri-modal-item[data-id="' + selectedOpt.val() + '"]').addClass('active-selected');
        } else {
            $('#santri-preview-card').addClass('d-none');
            $('.santri-modal-item').removeClass('active-selected');
        }
    });

    // =========================================================================
    // 🌟 LOGIKA LIVE FILTERING DI DALAM MODAL 🌟
    // =========================================================================
    var \$modalItems = $('.santri-modal-item');
    var \$emptyState = $('#modal-empty-state');
    var \$countBadge = $('#modal-search-count');
    var totalSantriCount = \$modalItems.length;

    function filterModalSantri() {
        var q = ($('#modal-filter-q').val() || '').toLowerCase().trim();
        var filterKelas = ($('#modal-filter-kelas').val() || '').toLowerCase().trim();
        var filterKomplek = ($('#modal-filter-komplek').val() || '').toLowerCase().trim();
        var filterGender = ($('input[name="modal-gender"]:checked').val() || '').trim();

        var visibleCount = 0;

        \$modalItems.each(function() {
            var \$item = $(this);
            var itemNama = \$item.data('nama') || '';
            var itemNis = String(\$item.data('nis') || '').toLowerCase();
            var itemKelas = String(\$item.data('kelas') || '').toLowerCase();
            var itemKamar = String(\$item.data('kamar') || '').toLowerCase();
            var itemGender = String(\$item.data('gender') || '').toUpperCase();

            // Cek text match
            var matchText = true;
            if (q) {
                matchText = (itemNama.indexOf(q) !== -1 || itemNis.indexOf(q) !== -1 || itemKamar.indexOf(q) !== -1 || itemKelas.indexOf(q) !== -1);
            }

            // Cek filter kelas
            var matchKelas = true;
            if (filterKelas) {
                matchKelas = (itemKelas === filterKelas);
            }

            // Cek filter kamar
            var matchKomplek = true;
            if (filterKomplek) {
                matchKomplek = (itemKamar === filterKomplek);
            }

            // Cek filter gender
            var matchGender = true;
            if (filterGender) {
                matchGender = (itemGender === filterGender);
            }

            if (matchText && matchKelas && matchKomplek && matchGender) {
                \$item.show();
                visibleCount++;
            } else {
                \$item.hide();
            }
        });

        // Tampilkan / sembunyikan empty state
        if (visibleCount === 0) {
            \$emptyState.removeClass('d-none');
        } else {
            \$emptyState.addClass('d-none');
        }

        \$countBadge.text('Menampilkan ' + visibleCount + ' dari ' + totalSantriCount + ' santri');
    }

    // Event listener untuk filter input modal
    $('#modal-filter-q').on('input keyup', filterModalSantri);
    $('#modal-filter-kelas').on('change', filterModalSantri);
    $('#modal-filter-komplek').on('change', filterModalSantri);
    $('input[name="modal-gender"]').on('change', filterModalSantri);

    // Tombol clear filter
    $('#btn-clear-modal-search').on('click', function() {
        $('#modal-filter-q').val('').focus();
        filterModalSantri();
    });

    // Auto-focus input saat modal dibuka
    var modalEl = document.getElementById('modalCariSantri');
    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', function () {
            $('#modal-filter-q').focus();
        });
    }

    // Aksi Klik Pilih Santri dari Modal
    $(document).on('click', '.santri-modal-item', function(e) {
        var \$card = $(this);
        var id = \$card.data('id');
        var data = {
            id: id,
            nama: \$card.data('nama-real'),
            nis: \$card.data('nis'),
            kelas: \$card.data('kelas'),
            kamar: \$card.data('kamar'),
            telp: \$card.data('telp'),
            wali: \$card.data('wali'),
            gender: \$card.data('gender')
        };

        // Set value select dropdown
        \$select.val(id).trigger('change');
        updateSantriPreview(data);

        // Update tampilan tombol pilih di modal
        $('.santri-modal-item').removeClass('active-selected');
        $('.santri-modal-item .btn-pilih-action').removeClass('btn-success').addClass('btn-outline-primary').html('<i class="fas fa-check me-1"></i> Pilih');
        \$card.addClass('active-selected');
        \$card.find('.btn-pilih-action').removeClass('btn-outline-primary').addClass('btn-success').html('<i class="fas fa-check-circle me-1"></i> Terpilih');

        // Tutup modal
        var modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) {
            modalInstance.hide();
        } else {
            $(modalEl).modal('hide');
        }
    });
});
JS;
$this->registerJs($js);
?>
