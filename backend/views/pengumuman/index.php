<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

$this->title = 'Kelola Pengumuman';
$this->params['breadcrumbs'][] = $this->title;

$unitNameMap = [];
foreach ($allUnits as $u) {
    $unitNameMap[$u->id] = $u->nama_unit;
}
$activeUnitName = 'Semua Unit (Global)';
if (!empty($selectedUnitId) && isset($unitNameMap[$selectedUnitId])) {
    $activeUnitName = $unitNameMap[$selectedUnitId];
}
?>

<div class="pengumuman-index-container mb-5">

    <!-- 🌟 HERO BANNER CARD 🌟 -->
    <div class="card border-0 shadow-sm mb-4 rounded-4 hero-banner text-white" 
         style="background: linear-gradient(135deg, #064e3b 0%, #047857 55%, #059669 100%);">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center">
                    <div class="hero-icon-box bg-white bg-opacity-20 rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" 
                         style="width: 60px; height: 60px; backdrop-filter: blur(4px);">
                        <i class="fas fa-bullhorn fa-2x text-warning"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-1 text-white">Kelola Pengumuman & Surat Edaran</h3>
                        <p class="mb-0 text-white-50" style="font-size: 0.95rem;">
                            Pusat publikasi surat edaran kedinasan, agenda pesantren, dan dokumen PDF resmi untuk Dewan Guru & Wali Santri.
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?= Html::a('<i class="fas fa-external-link-alt me-1"></i> Portal Santri & Guru', ['portal'], [
                        'class' => 'btn btn-outline-light rounded-pill px-3 fw-bold btn-sm shadow-sm'
                    ]) ?>
                    <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Buat Pengumuman Baru', ['create'], [
                        'class' => 'btn btn-warning text-dark fw-bold rounded-pill px-3.5 btn-sm shadow-sm'
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 KPI SUMMARY CARDS (4 STATS) 🌟 -->
    <div class="row g-3 mb-4">
        <!-- Total Pengumuman -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 stat-card">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="stat-icon-wrapper rounded-3 me-3 d-flex align-items-center justify-content-center" 
                         style="width: 52px; height: 52px; background: #ecfdf5; color: #059669;">
                        <i class="fas fa-bullhorn fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-medium">Total Pengumuman</div>
                        <div class="fs-4 fw-bold text-dark mb-0"><?= number_format($totalPengumuman, 0, ',', '.') ?> <span class="fs-6 fw-normal text-muted">Surat</span></div>
                        <div class="small text-muted text-truncate" style="max-width: 170px;">
                            <i class="fas fa-globe-asia text-emerald me-1"></i><?= Html::encode($activeUnitName) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Khusus Guru -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 stat-card">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="stat-icon-wrapper rounded-3 me-3 d-flex align-items-center justify-content-center" 
                         style="width: 52px; height: 52px; background: #e0f2fe; color: #0284c7;">
                        <i class="fas fa-chalkboard-teacher fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-medium">Khusus Guru & Staf</div>
                        <div class="fs-4 fw-bold text-info mb-0"><?= number_format($totalGuru, 0, ',', '.') ?> <span class="fs-6 fw-normal text-muted">Edaran</span></div>
                        <div class="small text-muted">
                            <span class="badge bg-info bg-opacity-10 text-info fw-bold px-2 py-0.5 rounded-pill">Internal Pendidik</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Khusus Wali Santri -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 stat-card">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="stat-icon-wrapper rounded-3 me-3 d-flex align-items-center justify-content-center" 
                         style="width: 52px; height: 52px; background: #fef3c7; color: #d97706;">
                        <i class="fas fa-user-friends fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-medium">Khusus Wali Santri</div>
                        <div class="fs-4 fw-bold text-warning mb-0"><?= number_format($totalWali, 0, ',', '.') ?> <span class="fs-6 fw-normal text-muted">Edaran</span></div>
                        <div class="small text-muted">
                            <span class="badge bg-warning bg-opacity-10 text-warning fw-bold px-2 py-0.5 rounded-pill">Informasi Orang Tua</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Berkas PDF Terlampir -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 stat-card">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="stat-icon-wrapper rounded-3 me-3 d-flex align-items-center justify-content-center" 
                         style="width: 52px; height: 52px; background: #fee2e2; color: #dc2626;">
                        <i class="fas fa-file-pdf fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-medium">Dokumen PDF Terbit</div>
                        <div class="fs-4 fw-bold text-danger mb-0"><?= number_format($totalPdf, 0, ',', '.') ?> <span class="fs-6 fw-normal text-muted">Berkas</span></div>
                        <div class="small text-muted">
                            <span class="badge bg-danger bg-opacity-10 text-danger fw-bold px-2 py-0.5 rounded-pill">Siap Unduh</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 PANEL FILTER & PENCARIAN 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 filter-panel">
        <div class="card-body p-3 p-md-4">
            <?= Html::beginForm(['/pengumuman/index'], 'get', ['class' => 'row g-3 align-items-end']) ?>
                
                <!-- Pencarian Kata Kunci -->
                <div class="col-12 col-md-4 col-lg-5">
                    <label class="form-label small fw-bold text-muted mb-1">
                        <i class="fas fa-search text-emerald me-1"></i> Cari Judul / Isi Pengumuman
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-secondary-subtle"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="q" class="form-control border-secondary-subtle shadow-none" 
                               placeholder="Ketik judul surat, nomor edaran, kata kunci..." value="<?= Html::encode($q) ?>">
                        <?php if (!empty($q)): ?>
                            <a href="<?= Url::to(['/pengumuman/index', 'target_role' => $targetRoleFilter, 'unit_id' => $selectedUnitId]) ?>" 
                               class="btn btn-outline-secondary" title="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Filter Target Penerima -->
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted mb-1">
                        <i class="fas fa-users text-emerald me-1"></i> Target Penerima
                    </label>
                    <select name="target_role" class="form-select rounded-3 border-secondary-subtle shadow-none fw-semibold" onchange="this.form.submit()">
                        <option value="all" <?= ($targetRoleFilter === 'all' || $targetRoleFilter === '') ? 'selected' : '' ?>>-- Semua Target Penerima --</option>
                        <option value="Semua" <?= ($targetRoleFilter === 'Semua') ? 'selected' : '' ?>>Semua Pengguna (Umum)</option>
                        <option value="guru" <?= ($targetRoleFilter === 'guru') ? 'selected' : '' ?>>Khusus Dewan Guru & Staf</option>
                        <option value="walisantri" <?= ($targetRoleFilter === 'walisantri') ? 'selected' : '' ?>>Khusus Wali Santri</option>
                    </select>
                </div>

                <!-- Filter Unit Pendidikan -->
                <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                    <label class="form-label small fw-bold text-muted mb-1">
                        <i class="fas fa-school text-emerald me-1"></i> Unit Pendidikan
                    </label>
                    <div class="d-flex gap-2">
                        <?php if ($isSuperAdmin): ?>
                            <select name="unit_id" class="form-select rounded-3 border-secondary-subtle shadow-none fw-semibold" onchange="this.form.submit()">
                                <option value="all" <?= (empty($selectedUnitId)) ? 'selected' : '' ?>>-- Semua Unit (Global) --</option>
                                <?php foreach ($allUnits as $u): ?>
                                    <option value="<?= $u->id ?>" <?= ($selectedUnitId == $u->id) ? 'selected' : '' ?>>
                                        <?= Html::encode($u->nama_unit) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" class="form-control rounded-3 bg-light border-secondary-subtle fw-semibold text-muted" 
                                   value="<?= Html::encode($activeUnitName) ?>" readonly title="Terkunci pada unit wewenang Anda">
                            <input type="hidden" name="unit_id" value="<?= Html::encode($selectedUnitId) ?>">
                        <?php endif; ?>

                        <button type="submit" class="btn btn-emerald text-white fw-bold px-3 shadow-sm" style="background-color: #047857;" title="Terapkan Filter">
                            <i class="fas fa-filter"></i>
                        </button>
                        <?php if (!empty($q) || !empty($targetRoleFilter) || !empty($unitFilter)): ?>
                            <a href="<?= Url::to(['/pengumuman/index']) ?>" class="btn btn-outline-secondary" title="Reset Semua Filter">
                                <i class="fas fa-undo"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- 🌟 TABEL DAFTAR PENGUMUMAN 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border-top: 4px solid #047857 !important;">
        
        <!-- Table Header Bar -->
        <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-list-check text-emerald me-2"></i>Daftar Pengumuman Resmi
                </h5>
                <span class="badge bg-emerald-subtle text-emerald rounded-pill px-3 py-1.5 fw-semibold" style="background-color: #ecfdf5; color: #047857;">
                    <?= $dataProvider->getTotalCount() ?> Pengumuman Ditemukan
                </span>
                <?php if (!empty($targetRoleFilter) && $targetRoleFilter !== 'all'): ?>
                    <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1">
                        Target: <?= strtoupper($targetRoleFilter) ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- In-Table Live Quick Filter -->
            <div class="input-group input-group-sm" style="max-width: 250px;">
                <span class="input-group-text bg-light border-secondary-subtle"><i class="fas fa-filter text-muted"></i></span>
                <input type="text" id="liveFilterInput" class="form-control border-secondary-subtle shadow-none" 
                       placeholder="Filter cepat tabel..." onkeyup="filterPengumumanTable()">
            </div>
        </div>

        <!-- Table View -->
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle m-0" id="pengumumanTable">
                <thead class="table-light text-center border-bottom">
                    <tr class="align-middle">
                        <th width="4%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">No</th>
                        <th width="42%" class="py-3 text-start text-secondary text-uppercase fw-bold" style="font-size: 11px;">Judul & Informasi Edaran</th>
                        <th width="14%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">Target Penerima</th>
                        <th width="14%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">Unit Lembaga</th>
                        <th width="13%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">Lampiran PDF</th>
                        <th width="13%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-center" id="pengumumanTableBody">
                    <?php 
                    $models = $dataProvider->getModels();
                    $pagination = $dataProvider->getPagination();
                    $pageOffset = $pagination ? $pagination->getOffset() : 0;
                    ?>

                    <?php if (empty($models)): ?>
                        <tr>
                            <td colspan="6" class="py-5 text-center text-muted">
                                <div class="py-4">
                                    <i class="fas fa-bullhorn fa-3x text-muted opacity-50 mb-3"></i>
                                    <h6 class="fw-bold text-secondary">Belum ada pengumuman yang sesuai kriteria pencarian.</h6>
                                    <p class="small text-muted mb-3">Silakan gunakan tombol di bawah untuk membuat pengumuman baru atau bersihkan filter.</p>
                                    <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Buat Pengumuman Baru', ['create'], ['class' => 'btn btn-sm btn-success rounded-pill px-3 shadow-sm']) ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($models as $idx => $model): ?>
                            <?php
                                $fileUrl = $model->file_pdf ? Url::to('@web/uploads/pengumuman/' . $model->file_pdf, true) : null;
                                
                                // Target role formatting
                                if ($model->target_role === 'guru') {
                                    $roleBadge = '<span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #e0f2fe; color: #0369a1;"><i class="fas fa-chalkboard-teacher me-1"></i> DEWAN GURU</span>';
                                } elseif ($model->target_role === 'walisantri') {
                                    $roleBadge = '<span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #fef3c7; color: #b45309;"><i class="fas fa-user-friends me-1"></i> WALI SANTRI</span>';
                                } else {
                                    $roleBadge = '<span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #ede9fe; color: #6d28d9;"><i class="fas fa-users me-1"></i> SEMUA PENGGUNA</span>';
                                }

                                $unitLabel = $model->unit ? $model->unit->nama_unit : 'Semua Unit (Global)';
                            ?>
                            <tr class="pengumuman-row align-middle">
                                <td class="text-secondary fw-semibold"><?= $pageOffset + $idx + 1 ?></td>

                                <!-- Judul & Ringkasan -->
                                <td class="text-start">
                                    <div class="d-flex align-items-start">
                                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow-sm flex-shrink-0 mt-1"
                                             style="width: 38px; height: 38px; background: linear-gradient(135deg, #059669 0%, #10b981 100%); font-size: 14px;">
                                            <i class="fas fa-bullhorn"></i>
                                        </div>
                                        <div class="overflow-hidden">
                                            <a href="<?= Url::to(['/pengumuman/view', 'id' => $model->id]) ?>" 
                                               class="fw-bold text-dark text-decoration-none hover-emerald d-inline-block text-truncate"
                                               style="max-width: 440px; font-size: 14.5px;">
                                                <?= Html::encode($model->judul) ?>
                                            </a>
                                            
                                            <?php if (!empty($model->deskripsi)): ?>
                                                <p class="text-muted small mb-1 text-truncate" style="max-width: 440px; font-size: 12.5px;">
                                                    <?= Html::encode($model->deskripsi) ?>
                                                </p>
                                            <?php endif; ?>

                                            <div class="small text-muted" style="font-size: 11.5px;">
                                                <i class="far fa-clock me-1 text-emerald"></i>
                                                <?= date('d M Y, H:i', strtotime($model->created_at ?: 'now')) ?> WIB
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Target Penerima -->
                                <td>
                                    <?= $roleBadge ?>
                                </td>

                                <!-- Unit Lembaga -->
                                <td>
                                    <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11.5px;">
                                        <i class="fas fa-school text-emerald me-1"></i><?= Html::encode($unitLabel) ?>
                                    </span>
                                </td>

                                <!-- Lampiran PDF -->
                                <td>
                                    <?php if ($model->file_pdf): ?>
                                        <div class="d-inline-flex gap-1 align-items-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 shadow-xs fw-semibold"
                                                    onclick="openPdfModal('<?= Html::encode($model->judul) ?>', '<?= $fileUrl ?>')"
                                                    title="Pratinjau Dokumen PDF">
                                                <i class="fas fa-file-pdf me-1"></i> PDF
                                            </button>
                                            <a href="<?= $fileUrl ?>" class="btn btn-sm btn-light border text-danger rounded-circle p-1" 
                                               style="width: 28px; height: 28px; line-height: 18px;" download title="Unduh Berkas PDF Langsung">
                                                <i class="fas fa-download" style="font-size: 11px;"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1" style="font-size: 11px;">
                                            <i class="fas fa-minus me-1"></i> Tanpa File
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Aksi -->
                                <td>
                                    <div class="btn-group btn-group-sm shadow-sm rounded-pill overflow-hidden" role="group">
                                        <?= Html::a('<i class="fas fa-eye text-primary"></i>', ['/pengumuman/view', 'id' => $model->id], [
                                            'class' => 'btn btn-light border-0 px-2.5 py-1.5',
                                            'title' => 'Lihat Detail & Dokumen'
                                        ]) ?>
                                        <?= Html::a('<i class="fas fa-pencil-alt text-warning"></i>', ['/pengumuman/update', 'id' => $model->id], [
                                            'class' => 'btn btn-light border-0 px-2.5 py-1.5',
                                            'title' => 'Edit Pengumuman'
                                        ]) ?>
                                        <?= Html::a('<i class="fas fa-trash text-danger"></i>', ['/pengumuman/delete', 'id' => $model->id], [
                                            'class' => 'btn btn-light border-0 px-2.5 py-1.5',
                                            'title' => 'Hapus Pengumuman',
                                            'data' => [
                                                'confirm' => 'Apakah Anda yakin ingin menghapus pengumuman "' . Html::encode($model->judul) . '"?',
                                                'method' => 'post',
                                            ],
                                        ]) ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <?php if ($dataProvider->pagination && $dataProvider->pagination->pageCount > 1): ?>
            <div class="card-footer bg-white py-3 px-4 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan <b><?= count($models) ?></b> dari <b><?= $dataProvider->getTotalCount() ?></b> pengumuman.
                </div>
                <div>
                    <?= LinkPager::widget([
                        'pagination' => $dataProvider->pagination,
                        'options' => ['class' => 'pagination pagination-sm m-0'],
                        'linkContainerOptions' => ['class' => 'page-item'],
                        'linkOptions' => ['class' => 'page-link'],
                        'disabledListItemSubTagOptions' => ['class' => 'page-link'],
                    ]) ?>
                </div>
            </div>
        <?php endif; ?>

    </div>

</div>

<!-- 🌟 MODAL PRATINJAU PDF CEPAT (POPUP LIVE) 🌟 -->
<div class="modal fade" id="modalPdfViewer" tabindex="-1" aria-labelledby="modalPdfLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 90vw;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header py-3 px-4 bg-emerald text-white" style="background: linear-gradient(135deg, #064e3b 0%, #047857 100%);">
                <h5 class="modal-title fw-bold d-flex align-items-center text-white" id="modalPdfLabel">
                    <i class="fas fa-file-pdf text-warning me-2"></i> Pratinjau Dokumen PDF
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <a id="btnDownloadModalPdf" href="#" class="btn btn-sm btn-light text-emerald fw-bold rounded-pill px-3" download>
                        <i class="fas fa-download me-1"></i> Unduh
                    </a>
                    <a id="btnFullscreenModalPdf" href="#" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="fas fa-external-link-alt me-1"></i> Tab Baru
                    </a>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0" style="height: 78vh; background: #525659;">
                <iframe id="iframeModalPdf" src="" width="100%" height="100%" style="border: none;">
                    Browser tidak mendukung pratinjau PDF. Silakan unduh dokumen untuk membacanya.
                </iframe>
            </div>
        </div>
    </div>
</div>

<!-- 🌟 JAVASCRIPT REALTIME TABLE FILTER & MODAL PDF 🌟 -->
<script>
function filterPengumumanTable() {
    var input = document.getElementById("liveFilterInput");
    var filter = input.value.toLowerCase();
    var rows = document.getElementsByClassName("pengumuman-row");

    for (var i = 0; i < rows.length; i++) {
        var rowText = rows[i].textContent || rows[i].innerText;
        if (rowText.toLowerCase().indexOf(filter) > -1) {
            rows[i].style.display = "";
        } else {
            rows[i].style.display = "none";
        }
    }
}

function openPdfModal(judul, url) {
    var lbl = document.getElementById("modalPdfLabel");
    lbl.innerHTML = '<i class="fas fa-file-pdf text-warning me-2"></i> ';
    lbl.appendChild(document.createTextNode(String(judul || '')));
    document.getElementById("iframeModalPdf").src = url + '#toolbar=1';
    document.getElementById("btnDownloadModalPdf").href = url;
    document.getElementById("btnFullscreenModalPdf").href = url;

    var pdfModal = new bootstrap.Modal(document.getElementById('modalPdfViewer'));
    pdfModal.show();
}
</script>

<!-- 🌟 STYLESHEET ELEGAN 🌟 -->
<style>
    .text-emerald {
        color: #047857 !important;
    }
    .bg-emerald {
        background-color: #047857 !important;
    }
    .hover-emerald:hover {
        color: #047857 !important;
        text-decoration: underline !important;
    }
    .stat-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08) !important;
    }
</style>