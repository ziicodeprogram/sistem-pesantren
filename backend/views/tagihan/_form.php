<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;

/* @var $this yii\web\View */
/* @var $model common\models\Tagihan */
/* @var $form yii\widgets\ActiveForm */

// =========================================================================
// 🌟 1. REGISTER SELECT2 DENGAN TEMA BOOTSTRAP 5 🌟
// =========================================================================
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['depends' => [\yii\web\JqueryAsset::class]]);

// =========================================================================
// 🌟 2. LOGIKA HAK AKSES UNTUK MENAMPILKAN DATA SANTRI 🌟
// =========================================================================
$user = Yii::$app->user->identity;
$role = $user->role ?? '';

$isSuperAdmin     = ($role === 'admin' || $role == 1 || $role === '1');
$isUnitAdmin      = (strpos($role, 'admin_') === 0);
$isBendaharaPusat = ($role === 'bendahara_pusat');
$isBendaharaUnit  = (strpos($role, 'bendahara_') === 0 && !$isBendaharaPusat);

$unitId = null;
if (!$isSuperAdmin && !$isBendaharaPusat) {
    if ($isUnitAdmin) {
        $unitId = (int)str_replace('admin_', '', $role);
    } elseif ($isBendaharaUnit) {
        $unitId = (int)str_replace('bendahara_', '', $role);
    }
}

// ========================================================
// DETEKSI PAKET LANGGANAN SAAS (SEKOLAH / PESANTREN / YAYASAN)
// ========================================================
$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

// Query Santri dengan eager loading Unit & Kelas
$querySantri = \common\models\Santri::find()->joinWith(['unit', 'kelas'])->orderBy(['santri.nama_lengkap' => SORT_ASC]);
if ($unitId) {
    $querySantri->andWhere(['santri.unit_id' => $unitId]);
}
$listSantri = $querySantri->all();

// Query Kelas untuk Filter Dropdown
$queryKelas = \common\models\Kelas::find()->orderBy(['nama_kelas' => SORT_ASC]);
if ($unitId) {
    $queryKelas->andWhere(['unit_id' => $unitId]);
}
$listKelas = $queryKelas->all();

// =========================================================================
// 🌟 3. PEMETAAN SANTRI MUKIM VS LAJU SECARA AKURAT 🌟
// =========================================================================
$dataSantri = [];
$optionsArray = [];
$countMukim = 0;
$countLaju = 0;

foreach ($listSantri as $s) {
    // Gunakan fungsi pendeteksi akurat multi-kolom dari model Santri
    $kategori = $s->getKategoriMukimLaju(); // 'mukim' | 'laju'
    
    if ($kategori === 'mukim') {
        $countMukim++;
        $labelStatus = 'Mukim (Mondok)';
    } else {
        $countLaju++;
        $labelStatus = 'Laju (Pulang)';
    }
    
    $namaUnit = $s->unit ? $s->unit->nama_unit : 'Tanpa Unit';
    $namaKelas = $s->kelas ? $s->kelas->nama_kelas : 'Tanpa Kelas';
    $nis = !empty($s->nis) ? '[' . $s->nis . '] ' : '';
    
    $dataSantri[$s->id] = "{$nis}" . strtoupper($s->nama_lengkap) . " — {$namaKelas} ({$namaUnit} | {$labelStatus})";
    
    // Simpan metadata di dalam tag <option> untuk live filtering
    $optionsArray[$s->id] = [
        'data-kategori' => $kategori,
        'data-kelas-id' => (string)($s->kelas_id ?? ''),
        'data-unit-id'  => (string)($s->unit_id ?? ''),
        'data-search'   => strtolower(($s->nis ?? '') . ' ' . $s->nama_lengkap . ' ' . $namaKelas . ' ' . $namaUnit . ' ' . $labelStatus),
    ];
}

$totalSantri = count($dataSantri);
?>

<div class="tagihan-form">
    <div class="card card-outline card-success shadow-sm" style="border-radius: 14px; overflow: hidden; border-top: 4px solid #10b981;">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold text-dark m-0">
                <i class="fas fa-file-invoice-dollar text-success me-2"></i> Formulir Tagihan Santri
            </h5>
            <span class="badge bg-light text-secondary border px-3 py-1">Mode Manual</span>
        </div>

        <?php $form = ActiveForm::begin(['id' => 'form-tagihan']); ?>
        <?php if (!$model->isNewRecord): ?>
            <?= Html::activeHiddenInput($model, 'lock_version') ?>
        <?php endif; ?>
        
        <div class="card-body p-4">
            
            <!-- 🌟 PANEL FILTER CEPAT NAMA SANTRI 🌟 -->
            <div class="p-3 mb-4 shadow-sm" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 5px solid #059669; border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                    <label class="fw-bold text-dark mb-0">
                        <i class="fas fa-filter text-success me-1"></i> Saring & Pilih Santri Lebih Cepat:
                    </label>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1" id="count-santri-filtered" style="font-size: 12px; background-color: #ecfdf5; color: #047857 !important;">
                        Menampilkan: <?= $totalSantri ?> Santri
                    </span>
                </div>
                
                <div class="row g-2 align-items-center">
                    <!-- 1. Filter Status Mukim / Laju Berdasarkan Paket Langganan -->
                    <div class="col-lg-5 col-md-12">
                        <?php if ($isPesantrenOnly): ?>
                            <!-- Paket Pesantren: Semua Mukim, tidak perlu opsi laju -->
                            <div class="d-flex align-items-center">
                                <input class="filter-radio d-none" type="radio" name="filter_santri" id="filter-all" value="all" checked>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 font-weight-bold" style="font-size: 12.5px; background-color: #ecfdf5; color: #047857 !important;">
                                    <i class="fas fa-mosque me-1"></i> Semua Santri Mukim (<?= $totalSantri ?>)
                                </span>
                            </div>
                        <?php elseif ($isSekolahOnly): ?>
                            <!-- Paket Sekolah: Semua Laju, tidak perlu opsi mukim -->
                            <div class="d-flex align-items-center">
                                <input class="filter-radio d-none" type="radio" name="filter_santri" id="filter-all" value="all" checked>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1.5 font-weight-bold" style="font-size: 12.5px; background-color: #eff6ff; color: #1d4ed8 !important;">
                                    <i class="fas fa-school me-1"></i> Semua Siswa Sekolah (<?= $totalSantri ?>)
                                </span>
                            </div>
                        <?php else: ?>
                            <!-- Paket Yayasan: Hanya di sini relevan memilih Semua vs Mukim vs Laju -->
                            <div class="d-flex flex-wrap gap-2">
                                <div class="form-check form-check-inline m-0">
                                    <input class="form-check-input filter-radio" type="radio" name="filter_santri" id="filter-all" value="all" checked>
                                    <label class="form-check-label fw-bold text-dark small" for="filter-all" style="cursor: pointer;">
                                        Semua (<?= $totalSantri ?>)
                                    </label>
                                </div>
                                <div class="form-check form-check-inline m-0">
                                    <input class="form-check-input filter-radio" type="radio" name="filter_santri" id="filter-mukim" value="mukim">
                                    <label class="form-check-label fw-bold text-success small" for="filter-mukim" style="cursor: pointer;">
                                        <i class="fas fa-mosque me-1"></i> Mukim / Mondok (<?= $countMukim ?>)
                                    </label>
                                </div>
                                <div class="form-check form-check-inline m-0">
                                    <input class="form-check-input filter-radio" type="radio" name="filter_santri" id="filter-laju" value="laju">
                                    <label class="form-check-label fw-bold text-primary small" for="filter-laju" style="cursor: pointer;">
                                        <i class="fas fa-walking me-1"></i> Laju / Pulang (<?= $countLaju ?>)
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 2. Filter Per Kelas -->
                    <div class="col-lg-3 col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white text-secondary"><i class="fas fa-door-open"></i></span>
                            <select id="filter-kelas" class="form-select form-select-sm fw-bold text-secondary">
                                <option value="all">-- Semua Kelas --</option>
                                <?php foreach ($listKelas as $kls): ?>
                                    <option value="<?= $kls->id ?>"><?= Html::encode($kls->nama_kelas) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- 3. Pencarian Cepat Teks -->
                    <div class="col-lg-4 col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white text-secondary"><i class="fas fa-search"></i></span>
                            <input type="text" id="filter-pencarian-santri" class="form-control form-control-sm" placeholder="Ketik nama atau NIS santri...">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-reset-filter" title="Reset Filter">
                                <i class="fas fa-undo"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- KOLOM KIRI -->
                <div class="col-md-6 border-end pe-md-4">
                    
                    <?= $form->field($model, 'santri_id')->dropDownList($dataSantri, [
                        'prompt' => '-- Pilih Nama Santri --',
                        'class' => 'form-select select2-santri fw-bold text-dark shadow-sm',
                        'id' => 'dropdown-santri',
                        'options' => $optionsArray
                    ])->label('Identitas Santri <span class="text-danger">*</span> <small class="text-muted fw-normal">(Gunakan kolom pencarian di dalam dropdown atau filter di atas)</small>') ?>

                    <?= $form->field($model, 'jenis_tagihan')->textInput([
                        'maxlength' => true, 
                        'placeholder' => 'Cth: SPP Bulan Agustus / Uang Syahriyah',
                        'class' => 'form-control shadow-sm'
                    ]) ?>

                    <?= $form->field($model, 'nominal', [
                        'template' => '{label}<div class="input-group shadow-sm"><span class="input-group-text fw-bold bg-light">Rp</span>{input}</div>{error}{hint}'
                    ])->textInput([
                        'type' => 'number', 
                        'class' => 'form-control fw-bold text-success',
                        'placeholder' => 'Cth: 150000 (Tanpa Titik)'
                    ]) ?>
                </div>

                <!-- KOLOM KANAN -->
                <div class="col-md-6 ps-md-4">
                    <?= $form->field($model, 'jatuh_tempo')->textInput([
                        'type' => 'date',
                        'class' => 'form-control shadow-sm'
                    ]) ?>

                    <?= $form->field($model, 'status_tagihan')->dropDownList([ 
                        'Belum Bayar' => 'Belum Bayar', 
                        'Cicilan' => 'Cicilan', 
                        'Lunas' => 'Lunas', 
                    ], [
                        'class' => 'form-select fw-bold shadow-sm'
                    ]) ?>
                    
                    <?= $form->field($model, 'keterangan')->textarea([
                        'rows' => 3, 
                        'placeholder' => 'Tulis catatan tambahan jika ada (Opsional)...',
                        'class' => 'form-control shadow-sm mt-3'
                    ]) ?>
                </div>
            </div>
        </div>

        <div class="card-footer bg-light border-0 d-flex justify-content-between p-3" style="border-bottom-left-radius: 14px; border-bottom-right-radius: 14px;">
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Batal / Kembali', ['index'], ['class' => 'btn btn-outline-secondary rounded-pill px-4 fw-bold shadow-sm']) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Data Tagihan', ['class' => 'btn btn-success rounded-pill px-5 fw-bold shadow-sm']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

<style>
/* Pastikan Select2 rapi dan serasi dengan Bootstrap 5 */
.select2-container--bootstrap-5 .select2-selection {
    border-radius: 8px;
    padding: 6px 12px;
    min-height: 42px;
    font-size: 0.95rem;
}
.select2-container {
    width: 100% !important;
}
</style>

<?php
// =========================================================================
// 🌟 SCRIPT JS MULTI-FILTER DROPDOWN SANTRI CEPAT & AKURAT 🌟
// =========================================================================
$js = <<<JS
$(document).ready(function() {
    var dropdown = $('#dropdown-santri');
    var currentlySelectedVal = dropdown.val();

    // Inisialisasi Select2 dengan pencarian built-in
    function initSelect2() {
        if (typeof $.fn.select2 !== 'undefined') {
            dropdown.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: '-- Pilih Nama Santri --',
                allowClear: true
            });
        }
    }
    initSelect2();

    // Backup seluruh opsi santri asli ke memori (master backup)
    var masterOptions = dropdown.find('option').clone();

    // Fungsi Utama Penyaringan Santri Dinamis
    function terapkanFilterSantri() {
        var selectedKategori = $('input[name="filter_santri"]:checked').val() || 'all';
        var selectedKelas = $('#filter-kelas').val() || 'all';
        var searchKeyword = $('#filter-pencarian-santri').val().toLowerCase().trim();
        var currentVal = dropdown.val();

        // Kosongkan opsi dropdown saat ini
        dropdown.empty();
        dropdown.append('<option value="">-- Pilih Nama Santri --</option>');

        var countTampil = 0;
        var foundCurrentVal = false;

        masterOptions.each(function() {
            var val = $(this).val();
            if (val === "" || !val) return; // Lewati opsi prompt kosong

            var optKategori = $(this).data('kategori') || '';
            var optKelasId = ($(this).data('kelas-id') || '').toString();
            var optSearch = ($(this).data('search') || $(this).text()).toString().toLowerCase();

            // 1. Cek kecocokan kategori (Mukim / Laju)
            var matchKategori = (selectedKategori === 'all' || optKategori === selectedKategori);

            // 2. Cek kecocokan kelas
            var matchKelas = (selectedKelas === 'all' || optKelasId === selectedKelas);

            // 3. Cek kata kunci pencarian (nama / NIS / kelas)
            var matchSearch = (searchKeyword === '' || optSearch.indexOf(searchKeyword) !== -1);

            if (matchKategori && matchKelas && matchSearch) {
                var cloneOpt = $(this).clone();
                dropdown.append(cloneOpt);
                countTampil++;
                if (val === currentVal) {
                    foundCurrentVal = true;
                }
            }
        });

        // Pertahankan santri yang sedang dipilih jika masih masuk dalam hasil filter
        if (foundCurrentVal) {
            dropdown.val(currentVal);
        } else if (currentVal && countTampil === 0) {
            dropdown.val('');
        }

        // Perbarui badge jumlah hasil
        $('#count-santri-filtered').text('Menampilkan: ' + countTampil + ' Santri');

        // Refresh tampilan Select2 jika aktif
        if (typeof $.fn.select2 !== 'undefined' && dropdown.hasClass('select2-hidden-accessible')) {
            dropdown.trigger('change.select2');
        }
    }

    // Event Listener Filter Radio (Semua / Mukim / Laju)
    $('.filter-radio').on('change', function() {
        terapkanFilterSantri();
    });

    // Event Listener Filter Kelas
    $('#filter-kelas').on('change', function() {
        terapkanFilterSantri();
    });

    // Event Listener Input Pencarian Santri (Realtime)
    $('#filter-pencarian-santri').on('input', function() {
        terapkanFilterSantri();
    });

    // Tombol Reset Filter
    $('#btn-reset-filter').on('click', function() {
        $('#filter-all').prop('checked', true);
        $('#filter-kelas').val('all');
        $('#filter-pencarian-santri').val('');
        terapkanFilterSantri();
    });
});
JS;
$this->registerJs($js);
?>