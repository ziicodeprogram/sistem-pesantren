<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;

$this->title = 'Mutasi & Kenaikan Kelas Santri';
$this->params['breadcrumbs'][] = ['label' => 'Data Santri', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// =========================================================
// 1. SENSOR OTORITAS & DETEKSI UNIT (DOMAIN ISOLATION)
// =========================================================
$user = Yii::$app->user->identity;
$roleUser = $user ? strtolower(trim((string)$user->role)) : '';
$isSuperadmin = ($user && ($user->isSuperAdmin() || $user->role == 1 || in_array($roleUser, ['1', 'admin', 'superadmin'], true)));
$userUnitId = ($user && method_exists($user, 'getMappedUnitId')) ? $user->getMappedUnitId() : ($user->unit_id ?? null);

if (empty($userUnitId) && strpos($roleUser, 'admin_') === 0) {
    $userUnitId = (int)substr($roleUser, 6);
}

$isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $userUnitId == 3));
$isAdminFormal = (!$isSuperadmin && !$isAdminMadin);

// =========================================================
// 2. ISOLASI PILIHAN JENIS KELAS
// =========================================================
$jenisKelasOptions = [];
if ($isSuperadmin) {
    $jenisKelasOptions = [
        'formal' => 'Sekolah Formal (MTs / MA)', 
        'madin'  => 'Madrasah Diniyah (Pesantren)'
    ];
} elseif ($isAdminFormal) {
    $jenisKelasOptions = ['formal' => 'Sekolah Formal (Unit Anda)'];
    $jenis_kelas = 'formal';
} elseif ($isAdminMadin) {
    $jenisKelasOptions = ['madin' => 'Madrasah Diniyah (Pesantren)'];
    $jenis_kelas = 'madin';
}

// =========================================================
// 3. ISOLASI DROPDOWN DATA KELAS (DOMAIN ISOLATION)
// =========================================================
$queryKelas = \common\models\Kelas::find()->orderBy(['unit_id' => SORT_ASC, 'nama_kelas' => SORT_ASC]);

if ($jenis_kelas == 'madin') {
    $queryKelas->andWhere(['unit_id' => 3]);
} else {
    $queryKelas->andWhere(['!=', 'unit_id', 3]);
    if ($isAdminFormal && $userUnitId) {
        $queryKelas->andWhere(['unit_id' => $userUnitId]); 
    }
}

$kelasList = $queryKelas->all();
$listKelasAsal = ArrayHelper::map($kelasList, 'id', function($model) use ($jenis_kelas) {
    $unitLabel = ($model->unit && !empty($model->unit->nama_unit)) ? ' - ' . $model->unit->nama_unit : '';
    return $jenis_kelas == 'formal' ? $model->nama_kelas . $unitLabel : $model->nama_kelas;
});

// Dropdown tujuan: sama batasannya, namun exclude kelas asal agar tidak keliru
$listKelasTujuan = [];
foreach ($listKelasAsal as $kId => $kNama) {
    if ($dari_kelas_id && $kId == $dari_kelas_id) {
        continue; // Jangan tampilkan kelas asal di pilihan tujuan
    }
    $listKelasTujuan[$kId] = $kNama;
}

// Data Kelas Asal Terpilih
$kelasAsalModel = $dari_kelas_id ? \common\models\Kelas::findOne($dari_kelas_id) : null;

// =========================================================
// 4. HITUNG STATISTIK KELAS TERPILIH (KPI STATS)
// =========================================================
$totalSantriKelas = 0;
$totalPutra = 0;
$totalPutri = 0;
$totalLayakNaik = 0;
$totalTinggal = 0;

if ($dari_kelas_id) {
    $santriModels = $dataProvider->getModels();
    $totalSantriKelas = count($santriModels);
    foreach ($santriModels as $s) {
        if ($s->jenis_kelamin === 'L') {
            $totalPutra++;
        } elseif ($s->jenis_kelamin === 'P') {
            $totalPutri++;
        }
        
        if ($s->is_naik_kelas === 0) {
            $totalTinggal++;
        } else {
            $totalLayakNaik++;
        }
    }
}
?>

<div class="santri-kenaikan-kelas-container mb-5">

    <!-- 🌟 1. HERO BANNER HEADER 🌟 -->
    <div class="card border-0 shadow-sm mb-4 rounded-4 hero-banner text-white" 
         style="background: linear-gradient(135deg, #022c19 0%, #047857 55%, #059669 100%);">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center">
                    <div class="hero-icon-box bg-white bg-opacity-20 rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" 
                         style="width: 64px; height: 64px; backdrop-filter: blur(4px);">
                        <i class="fas fa-arrow-up-right-dots fa-2x text-warning"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h3 class="fw-bold mb-0 text-white">Mutasi & Kenaikan Kelas Kolektif</h3>
                            <span class="badge bg-warning text-dark px-2.5 py-1 rounded-pill fw-bold" style="font-size: 0.75rem;">
                                <?= ($jenis_kelas == 'madin') ? 'Madrasah Diniyah' : 'Sekolah Formal' ?>
                            </span>
                        </div>
                        <p class="mb-0 text-white-50" style="font-size: 0.95rem;">
                            Proses promosi kenaikan jenjang, perpindahan rombel, kelulusan (alumni), dan mutasi keluar santri secara serentak & akurat.
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?= Html::a('<i class="fas fa-users me-1"></i> Data Master Santri', ['index'], [
                        'class' => 'btn btn-outline-light rounded-pill px-3.5 fw-bold btn-sm shadow-sm'
                    ]) ?>
                    <?= Html::a('<i class="fas fa-door-open me-1"></i> Kelola Rombel Kelas', ['/kelas/index'], [
                        'class' => 'btn btn-light text-success rounded-pill px-3.5 fw-bold btn-sm shadow-sm'
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 2. STEPPER WORKFLOW INDICATOR 🌟 -->
    <div class="row g-2 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-xs rounded-3 <?= empty($dari_kelas_id) ? 'bg-white border-start border-4 border-emerald' : 'bg-white' ?>" style="border-left: 4px solid #10b981 !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold text-white shadow-xs" 
                         style="width: 38px; height: 38px; background: #059669; font-size: 15px;">
                        1
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Langkah 1: Pilih Kelas Asal</h6>
                        <small class="text-muted">Tentukan unit dan rombel yang akan diproses</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-xs rounded-3 <?= !empty($dari_kelas_id) ? 'bg-white' : 'bg-light opacity-75' ?>" style="<?= !empty($dari_kelas_id) ? 'border-left: 4px solid #0284c7 !important;' : '' ?>">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold text-white shadow-xs" 
                         style="width: 38px; height: 38px; background: <?= !empty($dari_kelas_id) ? '#0284c7' : '#94a3b8' ?>; font-size: 15px;">
                        2
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Langkah 2: Seleksi Santri</h6>
                        <small class="text-muted">Centang santri yang akan dinaikkan / dimutasi</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-xs rounded-3 <?= !empty($dari_kelas_id) ? 'bg-white' : 'bg-light opacity-75' ?>" style="<?= !empty($dari_kelas_id) ? 'border-left: 4px solid #f59e0b !important;' : '' ?>">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold text-white shadow-xs" 
                         style="width: 38px; height: 38px; background: <?= !empty($dari_kelas_id) ? '#f59e0b' : '#94a3b8' ?>; font-size: 15px;">
                        3
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Langkah 3: Eksekusi Aksi</h6>
                        <small class="text-muted">Pilih kelas tujuan / kelulusan lalu proses</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 3. LANGKAH 1: PANEL FILTER KELAS ASAL 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center">
                <span class="rounded-circle bg-success bg-opacity-10 text-success p-2 me-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                    <i class="fas fa-filter"></i>
                </span>
                <h5 class="fw-bold mb-0 text-dark">Langkah 1: Filter & Pilih Kelas Asal</h5>
            </div>
            <?php if ($kelasAsalModel): ?>
                <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill fw-semibold">
                    <i class="fas fa-door-closed text-primary me-1"></i> Kelas Terpilih: <b><?= Html::encode($kelasAsalModel->nama_kelas) ?></b>
                    <?= ($kelasAsalModel->unit) ? ' (' . Html::encode($kelasAsalModel->unit->nama_unit) . ')' : '' ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="card-body p-4">
            <?= Html::beginForm(['/santri/kenaikan-kelas'], 'get', ['class' => 'row g-3 align-items-end', 'id' => 'form-filter-asal']) ?>
                
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold text-muted small text-uppercase mb-1">
                        <i class="fas fa-school me-1 text-primary"></i> 1. Kategori Jenjang Kelas
                    </label>
                    <?= Html::dropDownList('jenis_kelas', $jenis_kelas, $jenisKelasOptions, [
                        'class' => 'form-select form-select-lg fw-semibold shadow-xs', 
                        'onchange' => 'this.form.submit()',
                        'disabled' => !$isSuperadmin,
                        'style' => 'border-radius: 10px; font-size: 0.95rem;'
                    ]) ?>
                    <?php if (!$isSuperadmin): ?>
                        <?= Html::hiddenInput('jenis_kelas', $jenis_kelas) ?>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-muted small text-uppercase mb-1">
                        <i class="fas fa-door-open me-1 text-success"></i> 2. Pilih Kelas yang Ingin Dinaikkan / Dimutasi <span class="text-danger">*</span>
                    </label>
                    <?= Html::dropDownList('dari_kelas_id', $dari_kelas_id, $listKelasAsal, [
                        'prompt' => '-- Pilih Kelas Asal Rombel --', 
                        'class' => 'form-select form-select-lg shadow-xs fw-semibold', 
                        'required' => true,
                        'style' => 'border-radius: 10px; font-size: 0.95rem;'
                    ]) ?>
                </div>

                <div class="col-12 col-md-2">
                    <?= Html::submitButton('<i class="fas fa-search me-1.5"></i> Tampilkan', [
                        'class' => 'btn btn-success btn-lg w-100 fw-bold shadow-sm',
                        'style' => 'border-radius: 10px; font-size: 0.95rem; height: 48px;'
                    ]) ?>
                </div>

            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- 🌟 JIKA KELAS ASAL DIPILIH: TAMPILKAN KPI & PANEL SELEKSI 🌟 -->
    <?php if ($dari_kelas_id): ?>

        <!-- 🌟 KPI SUMMARY CARDS KELAS ASAL 🌟 -->
        <div class="row g-3 mb-4">
            <!-- Total Santri di Kelas -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 me-3 d-flex align-items-center justify-content-center shadow-xs" 
                             style="width: 52px; height: 52px; background: #ecfdf5; color: #059669;">
                            <i class="fas fa-users fa-lg"></i>
                        </div>
                        <div>
                            <span class="text-muted fw-semibold d-block text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Santri di Kelas Ini</span>
                            <div class="d-flex align-items-baseline">
                                <span class="h3 fw-bold mb-0 text-dark"><?= $totalSantriKelas ?></span>
                                <small class="text-muted ms-1.5">Jiwa</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Komposisi Putra & Putri -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 me-3 d-flex align-items-center justify-content-center shadow-xs" 
                             style="width: 52px; height: 52px; background: #f0f9ff; color: #0284c7;">
                            <i class="fas fa-venus-mars fa-lg"></i>
                        </div>
                        <div>
                            <span class="text-muted fw-semibold d-block text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Komposisi Gender</span>
                            <div class="d-flex align-items-center gap-2 mt-0.5">
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-0.5 rounded-pill fw-bold">
                                    <i class="fas fa-male me-0.5"></i> <?= $totalPutra ?> L
                                </span>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-0.5 rounded-pill fw-bold">
                                    <i class="fas fa-female me-0.5"></i> <?= $totalPutri ?> P
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Catatan Rapor Kenaikan -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 me-3 d-flex align-items-center justify-content-center shadow-xs" 
                             style="width: 52px; height: 52px; background: #fffbeb; color: #d97706;">
                            <i class="fas fa-award fa-lg"></i>
                        </div>
                        <div>
                            <span class="text-muted fw-semibold d-block text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Rekomendasi Rapor</span>
                            <div class="d-flex align-items-center gap-2 mt-0.5">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0.5 rounded-pill fw-bold">
                                    <i class="fas fa-check me-0.5"></i> <?= $totalLayakNaik ?> Naik
                                </span>
                                <?php if ($totalTinggal > 0): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-0.5 rounded-pill fw-bold">
                                        <i class="fas fa-times me-0.5"></i> <?= $totalTinggal ?> Tinggal
                                    </span>
                                <?php else: ?>
                                    <small class="text-muted">100% Layak</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Live Counter Santri Terpilih -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100" style="background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%); border: 1px solid #ddd6fe !important;">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 me-3 d-flex align-items-center justify-content-center shadow-xs text-white" 
                             style="width: 52px; height: 52px; background: #7c3aed;">
                            <i class="fas fa-check-double fa-lg"></i>
                        </div>
                        <div>
                            <span class="text-purple-700 fw-bold d-block text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Santri Dicentang</span>
                            <div class="d-flex align-items-baseline">
                                <span class="h3 fw-bold mb-0 text-dark" id="kpi-count-terpilih">0</span>
                                <small class="text-muted ms-1.5">/ <?= $totalSantriKelas ?> Santri</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🌟 FORM UTAMA EKSEKUSI KENAIKAN KELAS & MUTASI 🌟 -->
        <?= Html::beginForm(['/santri/kenaikan-kelas'], 'post', ['id' => 'form-kenaikan-kelas']) ?>
            
            <?= Html::hiddenInput('jenis_kelas_post', $jenis_kelas) ?>
            <?= Html::hiddenInput('dari_kelas_id', $dari_kelas_id) ?>

            <!-- 🌟 CARD EKSEKUSI & SELEKSI 🌟 -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                
                <!-- HEADER PANEL AKSI -->
                <div class="card-header bg-white border-bottom p-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                        <div class="d-flex align-items-center">
                            <span class="rounded-circle bg-primary bg-opacity-10 text-primary p-2 me-2 d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="fas fa-sliders"></i>
                            </span>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Langkah 3: Tentukan Aksi & Kelas Tujuan</h5>
                                <small class="text-muted">Pilih mode tindakan mutasi yang ingin diterapkan untuk santri yang Anda centang</small>
                            </div>
                        </div>

                        <!-- LIVE BADGE COUNTER & SUBMIT BUTTON -->
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" id="btn-submit-mutasi" class="btn btn-success fw-bold px-4 py-2.5 rounded-pill shadow-sm" style="font-size: 0.95rem;">
                                <i class="fas fa-paper-plane me-1.5"></i> Eksekusi Perpindahan (<span class="btn-count-num">0</span> Santri)
                            </button>
                        </div>
                    </div>

                    <!-- PILIHAN RADIO AKSI MUTASI -->
                    <div class="bg-light p-3 rounded-3 border">
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-lg-5">
                                <label class="form-label fw-bold text-muted small text-uppercase mb-2">Pilih Jenis Tindakan / Operasi:</label>
                                <div class="d-flex flex-wrap gap-2">
                                    <div class="form-check form-check-inline m-0">
                                        <input class="form-check-input radio-aksi-mutasi" type="radio" name="aksi_mutasi" id="aksi-pindah" value="pindah_kelas" checked>
                                        <label class="form-check-label fw-bold text-dark cursor-pointer" for="aksi-pindah">
                                            <i class="fas fa-rocket text-primary me-1"></i> Naik / Pindah Kelas
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline m-0 ms-2">
                                        <input class="form-check-input radio-aksi-mutasi" type="radio" name="aksi_mutasi" id="aksi-lulus" value="lulus">
                                        <label class="form-check-label fw-bold text-dark cursor-pointer" for="aksi-lulus">
                                            <i class="fas fa-graduation-cap text-warning me-1"></i> Luluskan (Alumni)
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline m-0 ms-2">
                                        <input class="form-check-input radio-aksi-mutasi" type="radio" name="aksi_mutasi" id="aksi-keluar" value="mutasi_keluar">
                                        <label class="form-check-label fw-bold text-dark cursor-pointer" for="aksi-keluar">
                                            <i class="fas fa-arrow-right-from-bracket text-danger me-1"></i> Mutasi Keluar
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- PANEL SELECT KELAS TUJUAN (JIKA PINDAH KELAS) -->
                            <div class="col-12 col-lg-7" id="panel-select-tujuan">
                                <label class="form-label fw-bold text-muted small text-uppercase mb-1">
                                    <i class="fas fa-arrow-right text-success me-1"></i> Naikkan / Pindahkan ke Kelas Tujuan: <span class="text-danger">*</span>
                                </label>
                                <div class="d-flex align-items-center gap-2">
                                    <?= Html::dropDownList('ke_kelas_id', null, $listKelasTujuan, [
                                        'prompt' => '-- Pilih Kelas Tujuan Baru --', 
                                        'class' => 'form-select fw-semibold border-primary shadow-xs', 
                                        'id' => 'select-ke-kelas-id',
                                        'style' => 'border-radius: 10px;'
                                    ]) ?>
                                </div>
                                <small class="text-muted d-block mt-1">
                                    <i class="fas fa-info-circle text-info me-1"></i> Santri terpilih akan otomatis dipindahkan ke rombel tujuan dan dihapus dari kelas lama.
                                </small>
                            </div>

                            <!-- PANEL INFO KELULUSAN -->
                            <div class="col-12 col-lg-7 d-none" id="panel-info-lulus">
                                <div class="alert alert-warning mb-0 py-2.5 px-3 rounded-3 d-flex align-items-center">
                                    <i class="fas fa-graduation-cap fa-2x text-warning me-3"></i>
                                    <div>
                                        <div class="fw-bold text-dark">Mode Kelulusan Santri Tingkat Akhir</div>
                                        <small class="text-muted">Santri yang dicentang akan diubah statusnya menjadi <b>Alumni (Selesai Belajar)</b> dan dinon-aktifkan dari rombel kelas aktif.</small>
                                    </div>
                                </div>
                            </div>

                            <!-- PANEL INFO MUTASI KELUAR -->
                            <div class="col-12 col-lg-7 d-none" id="panel-info-keluar">
                                <div class="alert alert-danger mb-0 py-2.5 px-3 rounded-3 d-flex align-items-center">
                                    <i class="fas fa-arrow-right-from-bracket fa-2x text-danger me-3"></i>
                                    <div>
                                        <div class="fw-bold text-danger">Mode Mutasi Keluar / Pindah Pondok</div>
                                        <small class="text-dark">Santri yang dicentang akan ditandai <b>Mutasi Keluar (Non-Aktif)</b> dan dikeluarkan dari rombel kelas saat ini.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TOOLBAR SELEKSI SANTRI (LANGKAH 2) -->
                <div class="p-3 bg-white border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="fw-bold text-dark me-2">
                            <i class="fas fa-list-check text-success me-1"></i> Langkah 2: Seleksi Santri
                        </span>
                        
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill fw-bold" id="btn-select-all">
                            <i class="fas fa-check-square me-1"></i> Pilih Semua
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill fw-bold" id="btn-deselect-all">
                            <i class="fas fa-square me-1"></i> Batal Pilih
                        </button>
                        <?php if ($totalTinggal > 0): ?>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill fw-bold" id="btn-select-naik-only" title="Hanya centang santri yang direkomendasikan naik pada rapor">
                                <i class="fas fa-wand-magic-sparkles me-1"></i> Centang yang Layak Naik Saja
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- SEARCH INSTAN DI TABEL -->
                    <div class="d-flex align-items-center gap-2" style="min-width: 280px;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0 rounded-start-pill">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <input type="text" id="live-search-santri" class="form-control border-start-0 rounded-end-pill" placeholder="Cari nama atau NIS di kelas ini...">
                        </div>
                    </div>
                </div>

                <!-- TABEL DATA SANTRI -->
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-santri-kenaikan">
                        <thead class="table-light text-muted fw-bold" style="font-size: 0.85rem; letter-spacing: 0.3px;">
                            <tr>
                                <th class="text-center py-3" style="width: 50px;">
                                    <input type="checkbox" id="check-all-master" class="form-check-input cursor-pointer" style="transform: scale(1.3);">
                                </th>
                                <th class="text-center py-3" style="width: 50px;">NO</th>
                                <th class="py-3" style="width: 140px;">NIS</th>
                                <th class="py-3">NAMA LENGKAP SANTRI</th>
                                <th class="py-3" style="width: 180px;">KELAS SAAT INI</th>
                                <th class="py-3 text-center" style="width: 180px;">REKOMENDASI RAPOR</th>
                                <th class="py-3 text-center" style="width: 120px;">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($totalSantriKelas > 0): ?>
                                <?php $no = 1; foreach ($santriModels as $santri): ?>
                                    <?php
                                    $nama = $santri->nama_lengkap ?: '-';
                                    $nis = $santri->nis ?: '-';
                                    $isLaki = ($santri->jenis_kelamin === 'L');
                                    $inisial = mb_strtoupper(mb_substr($nama, 0, 2));
                                    $kelasLabel = ($jenis_kelas == 'madin') 
                                        ? ($santri->kelasMadin ? $santri->kelasMadin->nama_kelas : '-')
                                        : ($santri->kelas ? $santri->kelas->nama_kelas : '-');
                                    $isNaik = ($santri->is_naik_kelas === null || $santri->is_naik_kelas == 1);
                                    $searchString = strtolower($nama . ' ' . $nis);
                                    ?>
                                    <tr class="row-santri-item" data-search="<?= Html::encode($searchString) ?>" data-layak-naik="<?= $isNaik ? '1' : '0' ?>" id="row-santri-<?= $santri->id ?>">
                                        <td class="text-center">
                                            <input type="checkbox" name="selection[]" value="<?= $santri->id ?>" class="form-check-input chk-santri cursor-pointer" style="transform: scale(1.3);">
                                        </td>
                                        <td class="text-center text-muted small fw-semibold"><?= $no++ ?></td>
                                        <td>
                                            <span class="font-monospace fw-bold text-dark" style="font-size: 0.9rem;"><?= Html::encode($nis) ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle rounded-circle d-flex align-items-center justify-content-center me-2.5 fw-bold shadow-xs" 
                                                     style="width: 36px; height: 36px; min-width: 36px; font-size: 0.8rem; background: <?= $isLaki ? '#e0f2fe' : '#fce7f3' ?>; color: <?= $isLaki ? '#0284c7' : '#db2777' ?>;">
                                                    <?= $inisial ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?= Html::encode($nama) ?></div>
                                                    <span class="badge <?= $isLaki ? 'bg-primary' : 'bg-danger' ?> bg-opacity-10 <?= $isLaki ? 'text-primary' : 'text-danger' ?> px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">
                                                        <i class="fas <?= $isLaki ? 'fa-mars' : 'fa-venus' ?> me-0.5"></i> <?= $isLaki ? 'Putra' : 'Putri' ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary bg-opacity-10 text-dark border px-2.5 py-1 rounded-pill fw-semibold">
                                                <i class="fas fa-door-closed text-muted me-1"></i> <?= Html::encode($kelasLabel) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($santri->is_naik_kelas === 0): ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2.5 py-1 rounded-pill fw-bold">
                                                    <i class="fas fa-triangle-exclamation me-1"></i> Tinggal Kelas
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1 rounded-pill fw-bold">
                                                    <i class="fas fa-circle-check me-1"></i> Direkomendasikan Naik
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill fw-semibold">
                                                <i class="fas fa-check-circle me-1"></i> Aktif
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="fas fa-users-slash fa-3x text-muted mb-3 opacity-50"></i>
                                            <h6 class="fw-bold">Belum Ada Santri di Kelas Ini</h6>
                                            <p class="small text-muted mb-0">Kelas ini belum memiliki anggota rombel yang aktif.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr id="empty-search-row" style="display: none;">
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="fas fa-search me-1"></i> Tidak ditemukan santri yang cocok dengan pencarian kata kunci Anda.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER CARD -->
                <div class="card-footer bg-white border-top p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="text-muted small">
                        Menampilkan <b id="showing-count"><?= $totalSantriKelas ?></b> dari <b><?= $totalSantriKelas ?></b> santri di kelas ini.
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted small">Sudah dicentang: <b class="text-success btn-count-num">0</b> anak</span>
                        <button type="button" class="btn btn-success fw-bold px-4 py-2 rounded-pill shadow-sm" onclick="$('#btn-submit-mutasi').click()">
                            <i class="fas fa-rocket me-1.5"></i> Proses Mutasi Sekarang
                        </button>
                    </div>
                </div>

            </div>

        <?= Html::endForm() ?>

    <?php else: ?>

        <!-- 🌟 EMPTY STATE KELAS BELUM DIPILIH 🌟 -->
        <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 mb-4">
            <div class="card-body py-5">
                <div class="empty-state-icon rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" 
                     style="width: 90px; height: 90px; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); color: #059669;">
                    <i class="fas fa-graduation-cap fa-3x"></i>
                </div>
                <h4 class="fw-bold text-dark mb-2">Silakan Pilih Kelas Asal Terlebih Dahulu</h4>
                <p class="text-muted mx-auto mb-4" style="max-width: 540px; font-size: 0.95rem;">
                    Pilih kategori jenjang kelas (Sekolah Formal atau Madrasah Diniyah) dan rombel kelas asal yang ingin dinaikkan pada panel di atas, lalu klik <b>Tampilkan</b> untuk memuat daftar santri.
                </p>

                <!-- FITUR WORKFLOW INFO BOXES -->
                <div class="row g-3 justify-content-center text-start" style="max-width: 800px; margin: 0 auto;">
                    <div class="col-12 col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="fw-bold text-success mb-1">
                                <i class="fas fa-arrow-up-right-dots me-1"></i> Kenaikan Kelas
                            </div>
                            <small class="text-muted">Menaikkan siswa satu angkatan ke jenjang berikutnya secara massal dan otomatis.</small>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="fw-bold text-warning mb-1">
                                <i class="fas fa-graduation-cap me-1"></i> Kelulusan / Alumni
                            </div>
                            <small class="text-muted">Menyelesaikan pendidikan siswa kelas akhir (Kelas 9/12) dan menetapkan status Alumni.</small>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="fw-bold text-primary mb-1">
                                <i class="fas fa-rotate me-1"></i> Sinkronisasi Rombel
                            </div>
                            <small class="text-muted">Data rombel terbarui secara otomatis dan mencegah santri dobel di kelas lama.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>

</div>

<!-- 🌟 CUSTOM STYLES 🌟 -->
<style>
.cursor-pointer { cursor: pointer; }
.shadow-xs { box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
.border-emerald { border-color: #10b981 !important; }
.hero-banner {
    position: relative;
    overflow: hidden;
}
.hero-banner::after {
    content: '';
    position: absolute;
    top: -40px;
    right: -40px;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 70%);
    border-radius: 50%;
    pointer-events: none;
}
.row-selected {
    background-color: #f0fdf4 !important;
}
.table thead th {
    background-color: #f8fafc;
    border-bottom: 2px solid #e2e8f0;
}
.chk-santri:checked {
    background-color: #059669;
    border-color: #059669;
}
</style>

<!-- 🌟 JAVASCRIPT LOGIC & SWEETALERT2 INTEGRATION 🌟 -->
<?php
$js = <<<JS
$(function() {
    // 1. Tipe Aksi Switcher
    $('.radio-aksi-mutasi').on('change', function() {
        var val = $(this).val();
        if (val === 'pindah_kelas') {
            $('#panel-select-tujuan').removeClass('d-none');
            $('#panel-info-lulus').addClass('d-none');
            $('#panel-info-keluar').addClass('d-none');
            $('#btn-submit-mutasi').html('<i class="fas fa-paper-plane me-1.5"></i> Eksekusi Perpindahan (<span class="btn-count-num">' + getCheckedCount() + '</span> Santri)');
        } else if (val === 'lulus') {
            $('#panel-select-tujuan').addClass('d-none');
            $('#panel-info-lulus').removeClass('d-none');
            $('#panel-info-keluar').addClass('d-none');
            $('#btn-submit-mutasi').html('<i class="fas fa-graduation-cap me-1.5"></i> Proses Kelulusan (<span class="btn-count-num">' + getCheckedCount() + '</span> Santri)');
        } else if (val === 'mutasi_keluar') {
            $('#panel-select-tujuan').addClass('d-none');
            $('#panel-info-lulus').addClass('d-none');
            $('#panel-info-keluar').removeClass('d-none');
            $('#btn-submit-mutasi').html('<i class="fas fa-arrow-right-from-bracket me-1.5"></i> Proses Mutasi Keluar (<span class="btn-count-num">' + getCheckedCount() + '</span> Santri)');
        }
    });

    function getCheckedCount() {
        return $('.chk-santri:checked').length;
    }

    // 2. Update Counter & Row Highlight
    function updateCounters() {
        var count = getCheckedCount();
        $('.btn-count-num').text(count);
        $('#kpi-count-terpilih').text(count);

        // Highlight selected rows
        $('.chk-santri').each(function() {
            var row = $(this).closest('tr');
            if ($(this).is(':checked')) {
                row.addClass('row-selected');
            } else {
                row.removeClass('row-selected');
            }
        });

        // Update master check
        var totalVisible = $('.chk-santri:visible').length;
        var checkedVisible = $('.chk-santri:visible:checked').length;
        if (totalVisible > 0 && totalVisible === checkedVisible) {
            $('#check-all-master').prop('checked', true).prop('indeterminate', false);
        } else if (checkedVisible > 0) {
            $('#check-all-master').prop('checked', false).prop('indeterminate', true);
        } else {
            $('#check-all-master').prop('checked', false).prop('indeterminate', false);
        }
    }

    // 3. Checkbox Event Listeners
    $(document).on('change', '.chk-santri', function() {
        updateCounters();
    });

    // Master check all
    $('#check-all-master').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.chk-santri:visible').prop('checked', isChecked);
        updateCounters();
    });

    // Button: Pilih Semua
    $('#btn-select-all').on('click', function() {
        $('.chk-santri:visible').prop('checked', true);
        updateCounters();
    });

    // Button: Batal Pilih
    $('#btn-deselect-all').on('click', function() {
        $('.chk-santri').prop('checked', false);
        updateCounters();
    });

    // Button: Centang yang Layak Naik Saja
    $('#btn-select-naik-only').on('click', function() {
        $('.chk-santri').each(function() {
            var row = $(this).closest('tr');
            var isNaik = row.data('layak-naik');
            if (isNaik == 1) {
                $(this).prop('checked', true);
            } else {
                $(this).prop('checked', false);
            }
        });
        updateCounters();
    });

    // 4. Live Search in Table
    $('#live-search-santri').on('input', function() {
        var keyword = $(this).val().toLowerCase().trim();
        var visibleCount = 0;

        $('.row-santri-item').each(function() {
            var searchData = $(this).data('search') || '';
            if (keyword === '' || searchData.indexOf(keyword) !== -1) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        if (visibleCount === 0) {
            $('#empty-search-row').show();
        } else {
            $('#empty-search-row').hide();
        }

        $('#showing-count').text(visibleCount);
        updateCounters();
    });

    // 5. SweetAlert2 Confirmation on Submit
    $('#btn-submit-mutasi').on('click', function(e) {
        e.preventDefault();
        var count = getCheckedCount();

        if (count === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Belum Ada Santri Dipilih',
                text: 'Silakan centang minimal 1 santri pada tabel untuk diproses.',
                confirmButtonColor: '#059669',
                confirmButtonText: 'Baik, Saya Mengerti'
            });
            return;
        }

        var aksi = $('input[name="aksi_mutasi"]:checked').val();
        var confirmTitle = '';
        var confirmHtml = '';
        var confirmBtnText = 'Ya, Proses Sekarang';
        var confirmBtnColor = '#059669';

        if (aksi === 'pindah_kelas') {
            var targetKelasId = $('#select-ke-kelas-id').val();
            var targetKelasText = $('#select-ke-kelas-id option:selected').text();

            if (!targetKelasId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pilih Kelas Tujuan',
                    text: 'Silakan pilih Kelas Tujuan baru pada dropdown terlebih dahulu.',
                    confirmButtonColor: '#059669',
                    confirmButtonText: 'Pilih Kelas Tujuan'
                });
                $('#select-ke-kelas-id').focus();
                return;
            }

            confirmTitle = 'Konfirmasi Perpindahan / Kenaikan Kelas';
            confirmHtml = 'Anda akan memindahkan <b>' + count + ' santri</b> ke <b>' + targetKelasText + '</b>.<br><br><small class=\"text-muted\">Riwayat kelas lama akan dilepas dan disinkronkan ke rombel kelas yang baru.</small>';
            confirmBtnText = '<i class=\"fas fa-rocket me-1\"></i> Ya, Pindahkan Santri!';

        } else if (aksi === 'lulus') {
            confirmTitle = 'Konfirmasi Kelulusan Santri';
            confirmHtml = 'Anda akan menyatakan <b>' + count + ' santri</b> berstatus <b>Lulus / Alumni</b>.<br><br><small class=\"text-danger\">Santri akan dinon-aktifkan dari kelas saat ini dan statusnya menjadi Alumni.</small>';
            confirmBtnText = '<i class=\"fas fa-graduation-cap me-1\"></i> Ya, Luluskan Santri!';
            confirmBtnColor = '#d97706';

        } else if (aksi === 'mutasi_keluar') {
            confirmTitle = 'Konfirmasi Mutasi Keluar';
            confirmHtml = 'Anda akan memproses <b>' + count + ' santri</b> sebagai <b>Mutasi Keluar</b>.<br><br><small class=\"text-danger\">Santri akan dinon-aktifkan dari pesantren dan dikeluarkan dari rombel kelas saat ini.</small>';
            confirmBtnText = '<i class=\"fas fa-arrow-right-from-bracket me-1\"></i> Ya, Proses Mutasi Keluar!';
            confirmBtnColor = '#dc2626';
        }

        Swal.fire({
            title: confirmTitle,
            html: confirmHtml,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: confirmBtnColor,
            cancelButtonColor: '#6b7280',
            confirmButtonText: confirmBtnText,
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then(function(result) {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memproses Data...',
                    text: 'Sedang menyinkronkan data rombel dan riwayat santri.',
                    allowOutsideClick: false,
                    didOpen: function() {
                        Swal.showLoading();
                    }
                });
                $('#form-kenaikan-kelas').submit();
            }
        });
    });

    // Inisialisasi awal counter
    updateCounters();
});
JS;
$this->registerJs($js);
?>