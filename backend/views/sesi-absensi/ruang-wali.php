<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\ArrayHelper;

$this->title = 'Ruang Wali Kelas';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================================
// LOGIKA PEMISAHAN SANTRI SEKOLAH & MADIN 
// =========================================================================
$idKelasBinaan = ArrayHelper::getColumn($kelasBinaan, 'id');
$santriSekolah = [];
$santriMadin = [];

if (!empty($santriBinaan)) {
    foreach ($santriBinaan as $s) {
        if (in_array($s->kelas_id, $idKelasBinaan)) {
            $santriSekolah[] = $s;
        }
        if (in_array($s->kelas_madin_id, $idKelasBinaan)) {
            $santriMadin[] = $s;
        }
    }
}

// Deteksi kelas id untuk tombol cetak masal kelas
$sekolahKelasId = !empty($santriSekolah) ? ($santriSekolah[0]->kelas_id ?? null) : null;
$sekolahKelasNama = !empty($santriSekolah) && $santriSekolah[0]->kelas ? $santriSekolah[0]->kelas->nama_kelas : 'Kelas Formal';

$madinKelasId = !empty($santriMadin) ? ($santriMadin[0]->kelas_madin_id ?? null) : null;
$madinKelasNama = !empty($santriMadin) && $santriMadin[0]->kelasMadin ? $santriMadin[0]->kelasMadin->nama_kelas : 'Kelas Madin';
?>

<style>
.ruang-wali-index .table-responsive {
    overflow: visible !important;
}
.ruang-wali-index .custom-tabs-guru {
    flex-wrap: nowrap;
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}
.ruang-wali-index .custom-tabs-guru::-webkit-scrollbar {
    display: none;
}
.ruang-wali-index .custom-tabs-guru .nav-link {
    white-space: nowrap;
}
@media (max-width: 991.98px) {
    .ruang-wali-index .table-responsive {
        overflow-x: auto !important;
    }
}
@media (max-width: 575.98px) {
    .ruang-wali-index .rw-hero-icon {
        font-size: 2.2rem !important;
    }
}
.ruang-wali-index .dropdown-menu {
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.18) !important;
    min-width: 240px;
    z-index: 1060;
}
.ruang-wali-index .dropdown-item {
    font-size: 0.88rem;
    padding: 8px 16px;
    transition: all 0.15s ease-in-out;
}
.ruang-wali-index .dropdown-item:hover {
    background-color: #f1f5f9;
    padding-left: 20px;
}
</style>

<div class="ruang-wali-index pb-4">

    <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3 p-3 p-md-4 mb-4 rounded-4 shadow-sm" style="background: linear-gradient(135deg, #e0f7fa 0%, #ffffff 100%); border-left: 6px solid #059669;">
        <div class="text-success rw-hero-icon flex-shrink-0" style="font-size: 3rem;">
            <i class="fas fa-users-cog"></i>
        </div>
        <div class="min-w-0">
            <h3 class="m-0 fw-bold text-dark" style="font-size: clamp(1.15rem, 4.2vw, 1.5rem); letter-spacing: -0.3px;">Ruang Kendali Wali Kelas</h3>
            <p class="text-muted m-0 mt-1 small">Kelola penilaian kepribadian, prestasi, catatan wali, dan cetak rapor anak binaan Anda di sini.</p>
        </div>
    </div>

    <div class="card card-success card-outline card-outline-tabs shadow-sm border-0 rounded-4 overflow-hidden">
        <?php if (empty($kelasBinaan)): ?>
            <div class="card-body text-center p-4 p-md-5 bg-white rounded">
                <i class="fas fa-users-slash text-muted mb-3" style="font-size: 60px; opacity: 0.3;"></i>
                <h4 class="text-muted fw-bold">Belum Ada Kelas Binaan</h4>
                <p class="text-muted small mb-0">Sistem tidak menemukan kelas yang ditugaskan kepada akun Anda sebagai Wali Kelas.</p>
            </div>
        <?php else: ?>
            
            <div class="card-header p-0 border-bottom bg-light">
                <ul class="nav nav-tabs custom-tabs-guru border-0 w-100" id="ruang-wali-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active fw-bold text-success" data-bs-toggle="pill" data-toggle="pill" data-bs-target="#tab-sekolah" href="#tab-sekolah" role="tab">
                            <i class="fas fa-school me-2"></i> Wali Kelas Sekolah (<?= count($santriSekolah) ?>)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-success" data-bs-toggle="pill" data-toggle="pill" data-bs-target="#tab-madin" href="#tab-madin" role="tab">
                            <i class="fas fa-mosque me-2"></i> Wali Kelas Madin (<?= count($santriMadin) ?>)
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body p-0">
                <div class="tab-content">
                    
                    <!-- ============================================================== -->
                    <!-- TAB 1: KELAS SEKOLAH FORMAL                                     -->
                    <!-- ============================================================== -->
                    <div class="tab-pane fade show active" id="tab-sekolah" role="tabpanel">
                        <?php if(empty($santriSekolah)): ?>
                            <div class="p-5 text-center text-muted">
                                <i class="fas fa-info-circle mb-2" style="font-size: 40px; opacity: 0.5;"></i>
                                <h5>Tidak ada data santri untuk kelas Sekolah/Formal.</h5>
                            </div>
                        <?php else: ?>
                            <!-- Action Bar Cetak Masal Kelas Formal -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 bg-light border-bottom">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge bg-primary text-white px-3 py-2" style="font-size: 0.9rem;">
                                        <i class="fas fa-chalkboard me-1"></i> <?= Html::encode($sekolahKelasNama) ?>
                                    </span>
                                    <span class="text-muted fw-bold small">
                                        <i class="fas fa-user-graduate me-1"></i> Total: <?= count($santriSekolah) ?> Santri
                                    </span>
                                </div>
                                <?php if ($sekolahKelasId): ?>
                                <div class="btn-group shadow-sm">
                                    <button type="button" class="btn btn-sm btn-primary font-weight-bold dropdown-toggle" data-bs-toggle="dropdown" data-toggle="dropdown" aria-expanded="false" data-bs-display="static">
                                        <i class="fas fa-copy mr-1"></i> Cetak Rapor 1 Kelas (Masal)
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end shadow border-0 py-2">
                                        <h6 class="dropdown-header text-uppercase font-weight-bold text-muted small"><i class="fas fa-school text-primary mr-1"></i> Cetak Masal <?= Html::encode($sekolahKelasNama) ?></h6>
                                        <?= Html::a('<i class="fas fa-print text-primary mr-2"></i> Cetak Semua Rapor (Ganjil)', ['/rapor/cetak-masal', 'jenis' => 'formal', 'filter_type' => 'kelas', 'kelas_id' => $sekolahKelasId, 'smt' => 'Ganjil', 'dokumen' => 'rapor'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                        <?= Html::a('<i class="fas fa-print text-success mr-2"></i> Cetak Semua Rapor (Genap)', ['/rapor/cetak-masal', 'jenis' => 'formal', 'filter_type' => 'kelas', 'kelas_id' => $sekolahKelasId, 'smt' => 'Genap', 'dokumen' => 'rapor'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                        <div class="dropdown-divider my-1"></div>
                                        <?= Html::a('<i class="fas fa-book text-warning mr-2"></i> Cetak Semua Sampul', ['/rapor/cetak-masal', 'jenis' => 'formal', 'filter_type' => 'kelas', 'kelas_id' => $sekolahKelasId, 'dokumen' => 'sampul'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                        <?= Html::a('<i class="fas fa-id-card text-info mr-2"></i> Cetak Semua Identitas', ['/rapor/cetak-masal', 'jenis' => 'formal', 'filter_type' => 'kelas', 'kelas_id' => $sekolahKelasId, 'dokumen' => 'identitas'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="table-responsive bg-white">
                                <table class="table table-hover align-middle m-0 text-sm">
                                    <thead class="bg-light shadow-sm" style="border-bottom: 2px solid #dee2e6;">
                                        <tr>
                                            <th class="text-center py-3" width="5%">No</th>
                                            <th class="py-3" width="15%">NIS</th>
                                            <th class="py-3" width="30%">Nama Santri</th>
                                            <th class="text-center py-3" width="25%">Input Data Wali</th>
                                            <th class="text-center py-3" width="25%">Cetak Rapor Sekolah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; foreach ($santriSekolah as $santri): ?>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted" style="vertical-align: middle;"><?= $no++ ?></td>
                                            <td style="vertical-align: middle;"><span class="font-weight-bold text-dark d-block" style="font-size: 1.1rem;"><?= Html::encode($santri->nis) ?></span></td>
                                            <td style="vertical-align: middle;">
                                                <div class="fw-bold text-primary mb-1"><?= Html::encode($santri->nama_lengkap) ?></div>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-home me-1"></i> Komplek: <?= Html::encode($santri->komplek ?: '-') ?></span>
                                                    <span class="badge bg-primary text-white shadow-xs"><i class="fas fa-school me-1"></i> <?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?></span>
                                                </div>
                                            </td>
                                            <td class="text-center" style="vertical-align: middle;">
                                                <div class="btn-group-vertical w-100 shadow-sm">
                                                    <?= Html::a('<i class="fas fa-trophy mr-1"></i> Prestasi', ['prestasi', 'id' => $santri->id], ['class' => 'btn btn-sm btn-warning font-weight-bold text-dark text-left']) ?>
                                                    <?= Html::a('<i class="fas fa-user-edit mr-1"></i> Input Rapor Formal', ['catatan-wali', 'id' => $santri->id], ['class' => 'btn btn-sm btn-info font-weight-bold text-white text-left']) ?>
                                                </div>
                                            </td>
                                            <td class="text-center" style="vertical-align: middle;">
                                                <div class="dropdown">
                                                    <button type="button" class="btn btn-sm btn-success font-weight-bold dropdown-toggle w-100 shadow-sm" data-bs-toggle="dropdown" data-toggle="dropdown" aria-expanded="false" data-bs-display="static">
                                                        <i class="fas fa-print mr-1"></i> Cetak Dokumen
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 py-2">
                                                        <div class="dropdown-header text-uppercase font-weight-bold text-muted small px-3 py-1">
                                                            <i class="fas fa-file-invoice text-success mr-1"></i> Nilai Rapor Formal
                                                        </div>
                                                        <?= Html::a('<i class="fas fa-file-alt text-primary mr-2"></i> Rapor Formal (Ganjil)', ['/rapor/cetak', 'id' => $santri->id, 'dokumen' => 'rapor', 'kelas_id' => $santri->kelas_id, 'smt' => 'Ganjil', 'jenis' => 'formal'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                                        <?= Html::a('<i class="fas fa-file-alt text-success mr-2"></i> Rapor Formal (Genap)', ['/rapor/cetak', 'id' => $santri->id, 'dokumen' => 'rapor', 'kelas_id' => $santri->kelas_id, 'smt' => 'Genap', 'jenis' => 'formal'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                                        <div class="dropdown-divider my-1"></div>
                                                        <div class="dropdown-header text-uppercase font-weight-bold text-muted small px-3 py-1">
                                                            <i class="fas fa-folder-open text-warning mr-1"></i> Kelengkapan Buku Rapor
                                                        </div>
                                                        <?= Html::a('<i class="fas fa-book text-warning mr-2"></i> Sampul Depan', ['/rapor/cetak', 'id' => $santri->id, 'dokumen' => 'sampul', 'kelas_id' => $santri->kelas_id, 'jenis' => 'formal'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                                        <?= Html::a('<i class="fas fa-id-card text-info mr-2"></i> Lembar Identitas', ['/rapor/cetak', 'id' => $santri->id, 'dokumen' => 'identitas', 'kelas_id' => $santri->kelas_id, 'jenis' => 'formal'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- ============================================================== -->
                    <!-- TAB 2: KELAS MADIN PESANTREN                                    -->
                    <!-- ============================================================== -->
                    <div class="tab-pane fade" id="tab-madin" role="tabpanel">
                        <?php if(empty($santriMadin)): ?>
                            <div class="p-5 text-center text-muted">
                                <i class="fas fa-info-circle mb-2" style="font-size: 40px; opacity: 0.5;"></i>
                                <h5>Tidak ada data santri untuk kelas Madin.</h5>
                            </div>
                        <?php else: ?>
                            <!-- Action Bar Cetak Masal Kelas Madin -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 bg-light border-bottom">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge bg-success text-white px-3 py-2" style="font-size: 0.9rem;">
                                        <i class="fas fa-mosque me-1"></i> <?= Html::encode($madinKelasNama) ?>
                                    </span>
                                    <span class="text-muted fw-bold small">
                                        <i class="fas fa-user-graduate me-1"></i> Total: <?= count($santriMadin) ?> Santri
                                    </span>
                                </div>
                                <?php if ($madinKelasId): ?>
                                <div class="btn-group shadow-sm">
                                    <button type="button" class="btn btn-sm btn-dark font-weight-bold dropdown-toggle" data-bs-toggle="dropdown" data-toggle="dropdown" aria-expanded="false" data-bs-display="static">
                                        <i class="fas fa-copy mr-1"></i> Cetak Rapor 1 Kelas Madin
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end shadow border-0 py-2">
                                        <h6 class="dropdown-header text-uppercase font-weight-bold text-muted small"><i class="fas fa-mosque text-success mr-1"></i> Cetak Masal <?= Html::encode($madinKelasNama) ?></h6>
                                        <?= Html::a('<i class="fas fa-print text-primary mr-2"></i> Cetak Semua Rapor Madin (Ganjil)', ['/rapor/cetak-masal', 'jenis' => 'madin', 'filter_type' => 'kelas', 'kelas_id' => $madinKelasId, 'smt' => 'Ganjil', 'dokumen' => 'rapor'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                        <?= Html::a('<i class="fas fa-print text-success mr-2"></i> Cetak Semua Rapor Madin (Genap)', ['/rapor/cetak-masal', 'jenis' => 'madin', 'filter_type' => 'kelas', 'kelas_id' => $madinKelasId, 'smt' => 'Genap', 'dokumen' => 'rapor'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                        <div class="dropdown-divider my-1"></div>
                                        <?= Html::a('<i class="fas fa-book text-warning mr-2"></i> Cetak Semua Sampul Madin', ['/rapor/cetak-masal', 'jenis' => 'madin', 'filter_type' => 'kelas', 'kelas_id' => $madinKelasId, 'dokumen' => 'sampul'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                        <?= Html::a('<i class="fas fa-id-card text-info mr-2"></i> Cetak Semua Identitas Madin', ['/rapor/cetak-masal', 'jenis' => 'madin', 'filter_type' => 'kelas', 'kelas_id' => $madinKelasId, 'dokumen' => 'identitas'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="table-responsive bg-white">
                                <table class="table table-hover align-middle m-0 text-sm">
                                    <thead class="bg-light shadow-sm" style="border-bottom: 2px solid #dee2e6;">
                                        <tr>
                                            <th class="text-center py-3" width="5%">No</th>
                                            <th class="py-3" width="15%">NIS</th>
                                            <th class="py-3" width="30%">Nama Santri</th>
                                            <th class="text-center py-3" width="25%">Input Data Wali</th>
                                            <th class="text-center py-3" width="25%">Cetak Rapor Madin</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; foreach ($santriMadin as $santri): ?>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted" style="vertical-align: middle;"><?= $no++ ?></td>
                                            <td style="vertical-align: middle;"><span class="font-weight-bold text-dark d-block" style="font-size: 1.1rem;"><?= Html::encode($santri->nis) ?></span></td>
                                            <td style="vertical-align: middle;">
                                                <div class="fw-bold text-primary mb-1"><?= Html::encode($santri->nama_lengkap) ?></div>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-home me-1"></i> Komplek: <?= Html::encode($santri->komplek ?: '-') ?></span>
                                                    <span class="badge bg-success text-white shadow-xs"><i class="fas fa-mosque me-1"></i> <?= Html::encode($santri->kelasMadin ? $santri->kelasMadin->nama_kelas : '-') ?></span>
                                                </div>
                                            </td>
                                            
                                            <!-- TOMBOL INPUT RAPOR MADIN -->
                                            <td class="text-center" style="vertical-align: middle;">
                                                <?= Html::a('<i class="fas fa-edit mr-1"></i> Input Rapor Madin', ['/santri/rapor-madin', 'id' => $santri->id], ['class' => 'btn btn-sm btn-info font-weight-bold shadow-sm w-100 rounded-pill py-2']) ?>
                                            </td>

                                            <td class="text-center" style="vertical-align: middle;">
                                                <div class="dropdown">
                                                    <button type="button" class="btn btn-sm btn-dark font-weight-bold dropdown-toggle w-100 shadow-sm" data-bs-toggle="dropdown" data-toggle="dropdown" aria-expanded="false" data-bs-display="static" style="background-color: #1e293b; border-color: #0f172a;">
                                                        <i class="fas fa-book mr-1"></i> Cetak Rapor
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 py-2">
                                                        <div class="dropdown-header text-uppercase font-weight-bold text-muted small px-3 py-1">
                                                            <i class="fas fa-quran text-success mr-1"></i> Nilai Rapor Madin
                                                        </div>
                                                        <?= Html::a('<i class="fas fa-file-alt text-primary mr-2"></i> Rapor Madin (Ganjil)', ['/rapor/cetak-madin', 'id' => $santri->id, 'dokumen' => 'rapor', 'kelas_id' => $santri->kelas_madin_id, 'smt' => 'Ganjil'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                                        <?= Html::a('<i class="fas fa-file-alt text-success mr-2"></i> Rapor Madin (Genap)', ['/rapor/cetak-madin', 'id' => $santri->id, 'dokumen' => 'rapor', 'kelas_id' => $santri->kelas_madin_id, 'smt' => 'Genap'], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                                        <div class="dropdown-divider my-1"></div>
                                                        <div class="dropdown-header text-uppercase font-weight-bold text-muted small px-3 py-1">
                                                            <i class="fas fa-folder-open text-warning mr-1"></i> Kelengkapan Buku Madin
                                                        </div>
                                                        <?= Html::a('<i class="fas fa-book text-warning mr-2"></i> Sampul Madin', ['/rapor/cetak-madin', 'id' => $santri->id, 'dokumen' => 'sampul', 'kelas_id' => $santri->kelas_madin_id], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                                        <?= Html::a('<i class="fas fa-id-card text-info mr-2"></i> Identitas Madin', ['/rapor/cetak-madin', 'id' => $santri->id, 'dokumen' => 'identitas', 'kelas_id' => $santri->kelas_madin_id], ['class' => 'dropdown-item font-weight-bold py-2', 'target' => '_blank']) ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        <?php endif; ?>
    </div>
</div>