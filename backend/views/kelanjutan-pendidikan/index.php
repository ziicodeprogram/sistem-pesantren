<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\Json;
use common\models\KelanjutanPendidikan;

/* @var $this yii\web\View */
/* @var $rows array */
/* @var $ownRows array */
/* @var $incomingRows array */
/* @var $incomingPendingCount int */
/* @var $userUnitName string|null */
/* @var $stats array */
/* @var $tahunAjaranList array */
/* @var $originUnits array */
/* @var $allUnitsDropdown array */
/* @var $jenjangOptions array */
/* @var $statusOptions array */
/* @var $kelasByUnitMap array */
/* @var $taByUnitMap array */
/* @var $filterTahun string */
/* @var $filterUnitId string */
/* @var $filterStatus string */
/* @var $filterJenjang string */
/* @var $filterSearch string */
/* @var $filterTab string */
/* @var $isSuperAdmin bool */
/* @var $userUnitId int|null */

$this->title = 'Kelanjutan Pendidikan';
$this->params['breadcrumbs'][] = $this->title;

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$ownRows = $ownRows ?? $rows ?? [];
$incomingRows = $incomingRows ?? [];
$incomingPendingCount = $incomingPendingCount ?? 0;
$userUnitName = $userUnitName ?? null;
?>

<style>
.kp-shell {
    overflow-wrap: break-word;
}
.kp-hero {
    background: linear-gradient(135deg, #064e3b 0%, #047857 60%, #0f766e 100%);
    color: #fff;
    border-radius: 18px;
    border-bottom: 3px solid #f59e0b;
    padding: 1.35rem 1.5rem;
}
.kp-hero h4 {
    font-size: clamp(1.15rem, 0.95rem + 1vw, 1.55rem);
    text-wrap: balance;
}
.kp-stat-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 0.85rem;
}
.kp-stat-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 1rem;
    position: relative;
    overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.kp-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(6, 78, 59, 0.08);
}
.kp-stat-card::before {
    content: "";
    position: absolute;
    inset-block-start: 0;
    inset-inline: 0;
    height: 4px;
    background: var(--kp-accent, #047857);
}
.kp-stat-num {
    font-size: clamp(1.35rem, 1.1rem + 0.9vw, 1.75rem);
    font-weight: 800;
    line-height: 1.15;
    color: #0f172a;
}
.kp-stat-label {
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}
.kp-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.kp-tab-btn {
    border-radius: 999px;
    padding: 0.45rem 0.95rem;
    font-size: 0.82rem;
    font-weight: 600;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
}
.kp-tab-btn:hover {
    border-color: #047857;
    color: #047857;
    background: #ecfdf5;
}
.kp-tab-btn.is-active {
    background: #047857;
    border-color: #047857;
    color: #fff;
}
.kp-table-region {
    overflow-x: auto;
    max-inline-size: 100%;
    -webkit-overflow-scrolling: touch;
}
.kp-table th {
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #475569;
    background: #f8fafc;
    white-space: nowrap;
}
.kp-table td {
    vertical-align: middle;
    font-size: 0.87rem;
}

/* Native Accessible Modal Dialog */
dialog.kp-dialog {
    border: none;
    border-radius: 18px;
    padding: 0;
    width: min(820px, calc(100vw - 1.25rem));
    max-height: calc(100dvh - 1.5rem);
    background: #fff;
    box-shadow: 0 25px 60px rgba(2, 44, 25, 0.28);
    overflow: hidden;
}
dialog.kp-dialog[open] {
    display: flex;
    flex-direction: column;
}
dialog.kp-dialog:modal {
    overscroll-behavior: contain;
}
dialog.kp-dialog::backdrop {
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(4px);
    overflow: hidden;
    overscroll-behavior: contain;
}
.kp-dialog-head {
    background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
    color: #fff;
    padding: 1rem 1.25rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.kp-dialog-body {
    padding: 1.25rem;
    overflow-y: auto;
    flex: 1;
}
.kp-choice-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.65rem;
}
.kp-choice-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 0.85rem;
    cursor: pointer;
    background: #fff;
    transition: all 0.15s ease;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}
.kp-choice-card:hover {
    border-color: #10b981;
    background: #f0fdf4;
}
.kp-choice-card.is-selected {
    border-color: #047857;
    background: #ecfdf5;
    box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.12);
}
.kp-timeline-item {
    border-left: 3px solid #10b981;
    padding-left: 0.85rem;
    margin-bottom: 0.75rem;
}
.kp-toast-host {
    position: fixed;
    top: 1rem;
    right: 1rem;
    z-index: 9999;
    max-width: min(420px, calc(100vw - 2rem));
}

@media (pointer: coarse) {
    .kp-shell :where(button, a.btn, select, input, .kp-tab-btn, .kp-choice-card) {
        min-block-size: 44px;
    }
}
@media (max-width: 1199.98px) {
    .kp-stat-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 767.98px) {
    .kp-hero {
        padding: 1rem;
        border-radius: 14px;
    }
    .kp-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.6rem;
    }
    .kp-stat-card {
        padding: 0.8rem;
    }
    .kp-choice-grid {
        grid-template-columns: 1fr;
    }
    .kp-dialog-body {
        padding: 1rem;
    }
}
@media (max-width: 380px) {
    .kp-stat-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="kp-shell pb-4">
    <!-- Toast Container -->
    <div id="kpToastHost" class="kp-toast-host" aria-live="polite" aria-atomic="true"></div>

    <!-- Header Banner -->
    <div class="kp-hero shadow-sm mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="d-inline-flex align-items-center gap-2 mb-1 px-2 py-1 rounded-pill" style="background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.45); font-size: 0.72rem;">
                    <i class="fas fa-graduation-cap text-warning" aria-hidden="true"></i>
                    <span class="fw-bold text-warning">SATU IDENTITAS SANTRI &bull; RIWAYAT TERJAGA</span>
                </div>
                <h4 class="fw-bold mb-1 text-white">Kelanjutan Pendidikan Santri</h4>
                <p class="mb-0 text-white-50 small" style="text-wrap: pretty;">
                    Kelola perpindahan jenjang santri dalam satu yayasan, kelanjutan ke luar yayasan, maupun status alumni dalam satu halaman tanpa menggandakan identitas santri.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge bg-white text-dark px-3 py-2 rounded-pill fw-semibold">
                    <i class="far fa-calendar-alt text-success me-1" aria-hidden="true"></i> TA <?= Html::encode($filterTahun) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- A. 5 Kartu Statistik Real-Time (Database) -->
    <div class="kp-stat-grid mb-3">
        <div class="kp-stat-card" style="--kp-accent: #047857;">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <span class="kp-stat-label">Santri Tingkat Akhir</span>
                <i class="fas fa-user-graduate text-success" aria-hidden="true"></i>
            </div>
            <div class="kp-stat-num"><?= number_format((int)$stats['total_tingkat_akhir'], 0, ',', '.') ?></div>
            <small class="text-muted mt-1" style="font-size: 0.72rem;">Dari <?= (int)$stats['total_dalam_cakupan'] ?> santri dalam cakupan</small>
        </div>

        <div class="kp-stat-card" style="--kp-accent: #f59e0b;">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <span class="kp-stat-label">Menunggu Proses</span>
                <i class="fas fa-hourglass-half text-warning" aria-hidden="true"></i>
            </div>
            <div class="kp-stat-num text-warning"><?= number_format((int)$stats['menunggu_proses'], 0, ',', '.') ?></div>
            <small class="text-muted mt-1" style="font-size: 0.72rem;"><?= (int)$stats['menunggu_konfirmasi'] ?> menunggu konfirmasi unit</small>
        </div>

        <div class="kp-stat-card" style="--kp-accent: #10b981;">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <span class="kp-stat-label">Lanjut Dalam Yayasan</span>
                <i class="fas fa-exchange-alt text-success" aria-hidden="true"></i>
            </div>
            <div class="kp-stat-num text-success"><?= number_format((int)$stats['melanjutkan_dalam'], 0, ',', '.') ?></div>
            <small class="text-muted mt-1" style="font-size: 0.72rem;">Aktif di unit tujuan (1 identitas)</small>
        </div>

        <div class="kp-stat-card" style="--kp-accent: #64748b;">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <span class="kp-stat-label">Tidak Lanjut / Alumni</span>
                <i class="fas fa-award text-secondary" aria-hidden="true"></i>
            </div>
            <div class="kp-stat-num text-secondary"><?= number_format((int)$stats['tidak_melanjutkan'], 0, ',', '.') ?></div>
            <small class="text-muted mt-1" style="font-size: 0.72rem;">Lulus &amp; tercatat sebagai alumni</small>
        </div>

        <div class="kp-stat-card" style="--kp-accent: #0284c7;">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <span class="kp-stat-label">Lanjut Luar Yayasan</span>
                <i class="fas fa-external-link-alt text-info" aria-hidden="true"></i>
            </div>
            <div class="kp-stat-num text-info"><?= number_format((int)$stats['melanjutkan_luar'], 0, ',', '.') ?></div>
            <small class="text-muted mt-1" style="font-size: 0.72rem;">Melanjutkan ke sekolah luar</small>
        </div>
    </div>

    <!-- B. Tab Cepat + Filter & Pencarian -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3">
            <!-- Tabs -->
            <div class="kp-tabs mb-3 pb-3 border-bottom">
                <?php
                $makeTabUrl = function ($tabKey) use ($filterTahun, $filterUnitId, $filterStatus, $filterJenjang, $filterSearch) {
                    return Url::to([
                        'index',
                        'tab'          => $tabKey,
                        'tahun_ajaran' => $filterTahun,
                        'unit_asal_id' => $filterUnitId,
                        'status'       => $filterStatus,
                        'jenjang'      => $filterJenjang,
                        'q'            => $filterSearch,
                    ]);
                };
                ?>
                <a href="<?= $makeTabUrl('semua') ?>" class="kp-tab-btn <?= $filterTab === 'semua' ? 'is-active' : '' ?>">
                    <i class="fas fa-users" aria-hidden="true"></i> Semua Santri
                </a>
                <a href="<?= $makeTabUrl('tingkat_akhir') ?>" class="kp-tab-btn <?= $filterTab === 'tingkat_akhir' ? 'is-active' : '' ?>">
                    <i class="fas fa-user-graduate" aria-hidden="true"></i> Tingkat Akhir (<?= (int)$stats['total_tingkat_akhir'] ?>)
                </a>
                <a href="<?= $makeTabUrl('menunggu') ?>" class="kp-tab-btn <?= $filterTab === 'menunggu' ? 'is-active' : '' ?>">
                    <i class="fas fa-clock" aria-hidden="true"></i> Menunggu Proses (<?= (int)$stats['menunggu_proses'] ?>)
                </a>
                <a href="<?= $makeTabUrl('selesai') ?>" class="kp-tab-btn <?= $filterTab === 'selesai' ? 'is-active' : '' ?>">
                    <i class="fas fa-check-circle" aria-hidden="true"></i> Sudah Diproses
                </a>
                <a href="#tabelKirimanMasuk" class="kp-tab-btn ms-auto" style="border-color: #0284c7; color: #0369a1; background: #f0f9ff;">
                    <i class="fas fa-inbox" aria-hidden="true"></i> Kiriman dari Unit Lain
                    <span class="badge <?= $incomingPendingCount > 0 ? 'bg-warning text-dark' : 'bg-info text-white' ?> rounded-pill"><?= count($incomingRows) ?></span>
                </a>
            </div>

            <!-- Form Filter -->
            <form method="get" action="<?= Url::to(['index']) ?>" class="row g-2 align-items-end">
                <input type="hidden" name="r" value="kelanjutan-pendidikan/index">
                <input type="hidden" name="tab" value="<?= Html::encode($filterTab) ?>">

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="fTahun">Tahun Ajaran</label>
                    <select id="fTahun" name="tahun_ajaran" class="form-select form-select-sm form-control">
                        <?php foreach ($tahunAjaranList as $tk => $tv): ?>
                            <option value="<?= Html::encode($tk) ?>" <?= $filterTahun === $tk ? 'selected' : '' ?>><?= Html::encode($tv) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="fUnit">Unit Asal</label>
                    <select id="fUnit" name="unit_asal_id" class="form-select form-select-sm form-control">
                        <option value="">Semua Unit</option>
                        <?php foreach ($originUnits as $uid => $uname): ?>
                            <option value="<?= (int)$uid ?>" <?= (string)$filterUnitId === (string)$uid ? 'selected' : '' ?>><?= Html::encode($uname) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="fStatus">Status Kelanjutan</label>
                    <select id="fStatus" name="status" class="form-select form-select-sm form-control">
                        <option value="">Semua Status</option>
                        <?php foreach ($statusOptions as $sk => $sv): ?>
                            <option value="<?= Html::encode($sk) ?>" <?= $filterStatus === $sk ? 'selected' : '' ?>><?= Html::encode($sv) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="fJenjang">Jenjang</label>
                    <select id="fJenjang" name="jenjang" class="form-select form-select-sm form-control">
                        <option value="">Semua Jenjang</option>
                        <?php foreach ($jenjangOptions as $jk => $jv): ?>
                            <option value="<?= Html::encode($jk) ?>" <?= strcasecmp($filterJenjang, $jk) === 0 ? 'selected' : '' ?>><?= Html::encode($jv) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold text-muted mb-1" for="fSearch">Cari Nama / NIS / NISN</label>
                    <div class="input-group input-group-sm">
                        <input type="search" id="fSearch" name="q" class="form-control" value="<?= Html::encode($filterSearch) ?>" placeholder="Ketik nama, NIS, atau NISN...">
                        <button type="submit" class="btn btn-success fw-semibold px-3">
                            <i class="fas fa-search me-1" aria-hidden="true"></i> Filter
                        </button>
                        <a href="<?= Url::to(['index']) ?>" class="btn btn-outline-secondary" title="Reset Filter" aria-label="Reset Filter">
                            <i class="fas fa-undo" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- C1. TABEL 1: SANTRI UNIT SENDIRI (SIAP DIPROSES / DIKIRIM KELUAR) -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" id="tabelUnitSendiri" style="border-top: 3px solid #047857 !important;">
        <div class="card-header bg-white border-bottom py-3 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold text-dark m-0">
                    <i class="fas fa-paper-plane text-success me-1" aria-hidden="true"></i>
                    <?= $userUnitName ? 'Santri Unit Sendiri (' . Html::encode($userUnitName) . ') — Siap Diproses / Dikirim' : 'Daftar Santri Unit Asal — Siap Diproses / Dikirim' ?>
                </h6>
                <small class="text-muted">Santri yang berasal dari <?= $userUnitName ? 'unit Anda' : 'unit asal' ?> untuk diproses lanjut jenjang, pindah luar yayasan, atau alumni &bull; <strong><?= count($ownRows) ?></strong> santri</small>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-semibold">
                <i class="fas fa-arrow-up-right-from-square me-1" aria-hidden="true"></i> Unit Sendiri / Keluar
            </span>
        </div>

        <div class="kp-table-region" tabindex="0" role="region" aria-label="Tabel Santri Unit Sendiri Siap Diproses atau Dikirim">
            <table class="table table-hover align-middle mb-0 kp-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 48px;">No</th>
                        <th>NIS</th>
                        <th>Nama Santri</th>
                        <th>Unit Asal</th>
                        <th>Jenjang / Kelas Terakhir</th>
                        <th>Tahun Ajaran</th>
                        <th>Status Kelanjutan</th>
                        <th class="text-end" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ownRows)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="fas fa-inbox fa-2x mb-2 opacity-25 d-block" aria-hidden="true"></i>
                                Tidak ada data santri unit sendiri yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ownRows as $idx => $r): ?>
                            <tr>
                                <td class="text-center text-muted fw-semibold"><?= $idx + 1 ?></td>
                                <td class="fw-bold text-nowrap"><?= Html::encode($r['nis']) ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= Html::encode($r['nama_lengkap']) ?></div>
                                    <div class="small text-muted">
                                        <?= $r['jenis_kelamin'] === 'L' ? 'Putra' : 'Putri' ?>
                                        <?= $r['nisn'] !== '' ? ' &bull; NISN: ' . Html::encode($r['nisn']) : '' ?>
                                        <?php if ($r['is_tingkat_akhir']): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1" style="font-size: 0.65rem;">Tingkat Akhir</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1"><?= Html::encode($r['unit_asal_nama']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= Html::encode($r['kelas_asal_nama']) ?></div>
                                    <small class="text-muted"><?= Html::encode($r['jenjang_asal']) ?></small>
                                </td>
                                <td class="text-nowrap"><?= Html::encode($r['tahun_ajaran']) ?></td>
                                <td>
                                    <span class="badge rounded-pill px-2 py-1 <?= Html::encode($r['status_badge']) ?>">
                                        <?= Html::encode($r['status_label']) ?>
                                    </span>
                                    <?php if (!empty($r['unit_tujuan_nama'])): ?>
                                        <div class="small text-success fw-semibold mt-1">
                                            <i class="fas fa-arrow-right me-1" aria-hidden="true"></i>Dikirim ke: <?= Html::encode($r['unit_tujuan_nama']) ?><?= $r['kelas_tujuan_nama'] ? ' (' . Html::encode($r['kelas_tujuan_nama']) . ')' : '' ?>
                                        </div>
                                    <?php elseif (!empty($r['sekolah_luar'])): ?>
                                        <div class="small text-info mt-1">
                                            <i class="fas fa-school me-1" aria-hidden="true"></i><?= Html::encode($r['sekolah_luar']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['ppdb_no'])): ?>
                                        <div class="small text-muted" style="font-size: 0.7rem;">
                                            <i class="fas fa-link me-1" aria-hidden="true"></i>PPDB: <?= Html::encode($r['ppdb_no']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($r['can_process']): ?>
                                        <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold js-open-kp-modal"
                                            data-santri-id="<?= (int)$r['santri_id'] ?>"
                                            data-tahun="<?= Html::encode($r['tahun_ajaran']) ?>">
                                            <i class="fas fa-sliders-h me-1" aria-hidden="true"></i> Proses
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold js-open-kp-modal"
                                            data-santri-id="<?= (int)$r['santri_id'] ?>"
                                            data-tahun="<?= Html::encode($r['tahun_ajaran']) ?>">
                                            <i class="fas fa-eye me-1" aria-hidden="true"></i> Detail
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- C2. TABEL 2: SANTRI KIRIMAN DARI UNIT LAIN (MASUK KE UNIT INI / ANTAR-UNIT) -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" id="tabelKirimanMasuk" style="border-top: 3px solid #0284c7 !important;">
        <div class="card-header bg-white border-bottom py-3 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold text-dark m-0">
                    <i class="fas fa-inbox text-info me-1" aria-hidden="true"></i>
                    <?= $userUnitName ? 'Santri Kiriman dari Unit Lain (Masuk ke ' . Html::encode($userUnitName) . ')' : 'Santri Kiriman Antar-Unit Dalam Yayasan (Masuk Unit Tujuan)' ?>
                </h6>
                <small class="text-muted">Santri pindahan/lanjutan jenjang yang dikirim dari unit lain dalam yayasan &bull; <strong><?= count($incomingRows) ?></strong> santri</small>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <?php if ($incomingPendingCount > 0): ?>
                    <span class="badge bg-warning text-dark rounded-pill px-3 py-2 fw-bold">
                        <i class="fas fa-bell me-1" aria-hidden="true"></i> <?= (int)$incomingPendingCount ?> Menunggu Konfirmasi
                    </span>
                <?php endif; ?>
                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-2 fw-semibold">
                    <i class="fas fa-arrow-down-left me-1" aria-hidden="true"></i> Kiriman Masuk
                </span>
            </div>
        </div>

        <div class="kp-table-region" tabindex="0" role="region" aria-label="Tabel Santri Kiriman dari Unit Lain">
            <table class="table table-hover align-middle mb-0 kp-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 48px;">No</th>
                        <th>NIS</th>
                        <th>Nama Santri</th>
                        <th>Dikirim Dari Unit</th>
                        <th>Tujuan Unit &amp; Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th>Status Kiriman</th>
                        <th class="text-end" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($incomingRows)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-check-circle text-info opacity-50 fa-lg mb-2 d-block" aria-hidden="true"></i>
                                Belum ada santri kiriman dari unit lain pada Tahun Ajaran <?= Html::encode($filterTahun) ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($incomingRows as $idx => $r): ?>
                            <tr class="<?= $r['can_confirm'] ? 'table-warning' : '' ?>">
                                <td class="text-center text-muted fw-semibold"><?= $idx + 1 ?></td>
                                <td class="fw-bold text-nowrap"><?= Html::encode($r['nis']) ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= Html::encode($r['nama_lengkap']) ?></div>
                                    <div class="small text-muted">
                                        <?= $r['jenis_kelamin'] === 'L' ? 'Putra' : 'Putri' ?>
                                        <?= $r['nisn'] !== '' ? ' &bull; NISN: ' . Html::encode($r['nisn']) : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1"><?= Html::encode($r['unit_asal_nama']) ?></span>
                                    <div class="small text-muted mt-1"><?= Html::encode($r['kelas_asal_nama']) ?> (<?= Html::encode($r['jenjang_asal']) ?>)</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary"><?= Html::encode($r['unit_tujuan_nama'] ?: '-') ?></div>
                                    <small class="text-muted">Kelas: <?= Html::encode($r['kelas_tujuan_nama'] ?: 'Ditentukan saat konfirmasi') ?></small>
                                </td>
                                <td class="text-nowrap">
                                    <div><?= Html::encode($r['tahun_tujuan'] ?: $r['tahun_ajaran']) ?></div>
                                    <small class="text-muted">Asal: <?= Html::encode($r['tahun_ajaran']) ?></small>
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-2 py-1 <?= Html::encode($r['status_badge']) ?>">
                                        <?= Html::encode($r['status_label']) ?>
                                    </span>
                                    <?php if (!empty($r['ppdb_no'])): ?>
                                        <div class="small text-muted mt-1" style="font-size: 0.7rem;">
                                            <i class="fas fa-link me-1" aria-hidden="true"></i>PPDB: <?= Html::encode($r['ppdb_no']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($r['can_confirm']): ?>
                                        <button type="button" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold js-open-kp-modal"
                                            data-santri-id="<?= (int)$r['santri_id'] ?>"
                                            data-tahun="<?= Html::encode($r['tahun_ajaran']) ?>">
                                            <i class="fas fa-check-double me-1" aria-hidden="true"></i> Konfirmasi
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-info btn-sm rounded-pill px-3 fw-semibold js-open-kp-modal"
                                            data-santri-id="<?= (int)$r['santri_id'] ?>"
                                            data-tahun="<?= Html::encode($r['tahun_ajaran']) ?>">
                                            <i class="fas fa-eye me-1" aria-hidden="true"></i> Detail
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- D. Native Modal Detail & Proses Kelanjutan Pendidikan -->
<dialog id="dialogKelanjutan" class="kp-dialog" closedby="any" aria-labelledby="dialogKelanjutanTitle">
    <div class="kp-dialog-head">
        <div>
            <h5 class="m-0 fw-bold text-white" id="dialogKelanjutanTitle">
                <i class="fas fa-graduation-cap text-warning me-2" aria-hidden="true"></i>Detail &amp; Proses Kelanjutan Pendidikan
            </h5>
            <small class="text-white-50" id="dialogKelanjutanSubtitle">Memuat data santri...</small>
        </div>
        <button type="button" class="btn-close btn-close-white" id="btnCloseKpDialog" aria-label="Tutup Modal"></button>
    </div>

    <div class="kp-dialog-body" id="dialogKelanjutanBody">
        <div class="text-center py-5 text-muted">
            <i class="fas fa-spinner fa-spin fa-2x mb-2" aria-hidden="true"></i>
            <div>Memuat informasi santri...</div>
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dialog = document.getElementById('dialogKelanjutan');
    const dialogBody = document.getElementById('dialogKelanjutanBody');
    const dialogSubtitle = document.getElementById('dialogKelanjutanSubtitle');
    const btnClose = document.getElementById('btnCloseKpDialog');
    const toastHost = document.getElementById('kpToastHost');

    const detailUrl = <?= Json::htmlEncode(Url::to(['detail'])) ?>;
    const prosesUrl = <?= Json::htmlEncode(Url::to(['proses'])) ?>;
    const konfirmasiUrl = <?= Json::htmlEncode(Url::to(['konfirmasi'])) ?>;
    const csrfParam = <?= Json::htmlEncode($csrfParam) ?>;
    const csrfToken = <?= Json::htmlEncode($csrfToken) ?>;

    const allUnitsDropdown = <?= Json::htmlEncode($allUnitsDropdown) ?>;
    const kelasByUnitMap = <?= Json::htmlEncode($kelasByUnitMap) ?>;
    const taByUnitMap = <?= Json::htmlEncode($taByUnitMap) ?>;
    const tahunAjaranList = <?= Json::htmlEncode(array_values($tahunAjaranList)) ?>;

    // Fallback light-dismiss untuk browser tanpa HTMLDialogElement.closedBy (Safari)
    if (dialog && !('closedBy' in HTMLDialogElement.prototype)) {
        const isOutside = (e) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let downOutside = false;
        dialog.addEventListener('pointerdown', (e) => { downOutside = isOutside(e); });
        dialog.addEventListener('pointerup', (e) => { if (downOutside && isOutside(e)) dialog.close(); });
    }

    if (btnClose && dialog) {
        btnClose.addEventListener('click', () => dialog.close());
    }
    if (dialog) {
        dialog.addEventListener('close', () => { dialog.returnValue = ''; });
    }

    function esc(str) {
        const d = document.createElement('div');
        d.textContent = (str === null || str === undefined) ? '' : String(str);
        return d.innerHTML;
    }

    function showToast(type, message) {
        const cls = type === 'success' ? 'alert-success border-success' : 'alert-danger border-danger';
        const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
        const el = document.createElement('div');
        el.className = 'alert ' + cls + ' shadow-lg rounded-3 d-flex align-items-center gap-2 mb-2';
        el.innerHTML = '<i class="fas ' + icon + '"></i><div class="small fw-semibold flex-grow-1">' + esc(message) + '</div>';
        toastHost.appendChild(el);
        setTimeout(() => { el.remove(); }, 4500);
    }

    function buildKelasOptionsHtml(unitId, selectedId) {
        const list = kelasByUnitMap[String(unitId)] || [];
        if (!unitId) return '<option value="">-- Pilih Unit Tujuan Terlebih Dahulu --</option>';
        if (!list.length) return '<option value="">-- Belum ada kelas di unit ini --</option>';
        let html = '<option value="">-- Pilih Kelas Tujuan --</option>';
        list.forEach(k => {
            const sel = (selectedId && String(selectedId) === String(k.id)) ? ' selected' : '';
            html += '<option value="' + esc(k.id) + '" data-tingkat="' + esc(k.tingkat) + '"' + sel + '>' + esc(k.nama) + '</option>';
        });
        return html;
    }

    function buildTaOptionsHtml(unitId, selectedId) {
        const list = taByUnitMap[String(unitId)] || [];
        let html = '';
        if (list.length) {
            list.forEach(t => {
                const sel = (selectedId && String(selectedId) === String(t.id)) ? ' selected' : '';
                html += '<option value="' + esc(t.id) + '" data-tahun="' + esc(t.nama_tahun) + '"' + sel + '>' + esc(t.label) + '</option>';
            });
        } else {
            html = '<option value="">-- Gunakan Tahun Ajaran Manual --</option>';
        }
        return html;
    }

    function renderModalContent(payload) {
        const s = payload.santri;
        const kp = payload.kelanjutan_aktif;
        dialogSubtitle.textContent = s.nama_lengkap + ' (NIS: ' + s.nis + ') • TA ' + s.tahun_ajaran;

        // 1. Identitas Santri
        let html = `
            <div class="p-3 rounded-3 bg-light border mb-3">
                <div class="row g-2 small">
                    <div class="col-6 col-md-4"><span class="text-muted d-block">Nama Lengkap</span><strong class="text-dark">${esc(s.nama_lengkap)}</strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted d-block">NIS / NISN</span><strong>${esc(s.nis)} / ${esc(s.nisn)}</strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted d-block">Domisili / Komplek</span><strong>${esc(s.status_mukim)} (${esc(s.komplek)})</strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted d-block">Unit Pendidikan Asal</span><strong class="text-success">${esc(s.unit_asal_nama)}</strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted d-block">Jenjang &amp; Kelas Terakhir</span><strong>${esc(s.jenjang_asal)} — ${esc(s.kelas_asal_nama)}</strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted d-block">Tahun Ajaran Terakhir</span><strong>${esc(s.tahun_ajaran)}</strong></div>
                </div>
            </div>
        `;

        // 2. Status saat ini bila sudah diproses / menunggu konfirmasi
        if (kp) {
            html += `
                <div class="alert ${kp.status === 'menunggu_konfirmasi' ? 'alert-warning' : 'alert-success'} rounded-3 mb-3 small">
                    <div class="fw-bold mb-1"><i class="fas fa-info-circle me-1"></i> Status Kelanjutan TA ${esc(s.tahun_ajaran)}: ${esc(kp.status_label)}</div>
                    ${kp.unit_tujuan_nama ? `<div>Unit Tujuan: <strong>${esc(kp.unit_tujuan_nama)}</strong> ${kp.kelas_tujuan_nama ? '— Kelas <strong>' + esc(kp.kelas_tujuan_nama) + '</strong>' : '(Kelas dipilih saat konfirmasi)'} ${kp.tahun_ajaran_tujuan ? '(TA ' + esc(kp.tahun_ajaran_tujuan) + ')' : ''}</div>` : ''}
                    ${kp.sekolah_tujuan_luar ? `<div>Sekolah Tujuan Luar Yayasan: <strong>${esc(kp.sekolah_tujuan_luar)}</strong></div>` : ''}
                    ${kp.alasan_keterangan ? `<div>Keterangan / Alasan: ${esc(kp.alasan_keterangan)}</div>` : ''}
                    ${kp.ppdb_no ? `<div>Tautan PPDB Internal: <strong>${esc(kp.ppdb_no)}</strong> (${esc(kp.ppdb_status || '-')}) &mdash; Identitas Santri Tunggal #${esc(s.id)}</div>` : ''}
                </div>
            `;
        }

        // 3A. Form Konfirmasi Unit Tujuan (bila menunggu_konfirmasi & user berwenang)
        if (payload.can_confirm && kp) {
            html += `
                <form id="formKpKonfirmasi" class="p-3 rounded-3 border border-warning bg-warning-subtle mb-3">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-check-double text-warning me-1"></i> Konfirmasi &amp; Aktifkan di ${esc(kp.unit_tujuan_nama)}</h6>
                    <input type="hidden" name="kelanjutan_id" value="${esc(kp.id)}">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kelas Tujuan (${esc(kp.unit_tujuan_nama)}) *</label>
                            <select name="kelas_tujuan_id" class="form-select form-select-sm form-control" required>
                                ${buildKelasOptionsHtml(kp.unit_tujuan_id, kp.kelas_tujuan_id)}
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tahun Akademik Tujuan</label>
                            <select name="tahun_akademik_tujuan_id" class="form-select form-select-sm form-control">
                                ${buildTaOptionsHtml(kp.unit_tujuan_id, kp.tahun_akademik_tujuan_id)}
                            </select>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-bold">
                            <i class="fas fa-check me-1"></i> Konfirmasi &amp; Aktifkan Santri
                        </button>
                    </div>
                </form>
            `;
        }

        // 3B. Form Proses Kelanjutan (bila belum_diproses & user berwenang)
        if (payload.can_process) {
            let unitTujuanOpts = '<option value="">-- Pilih Unit Pendidikan Tujuan --</option>';
            Object.values(allUnitsDropdown).forEach(u => {
                if (String(u.id) !== String(s.unit_asal_id)) {
                    unitTujuanOpts += '<option value="' + esc(u.id) + '" data-jenjang="' + esc(u.jenjang) + '">' + esc(u.nama) + '</option>';
                }
            });

            html += `
                <form id="formKpProses" class="p-3 rounded-3 border mb-3 bg-white">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-route text-success me-1"></i> Pilih Keputusan Kelanjutan Pendidikan</h6>
                    <input type="hidden" name="santri_id" value="${esc(s.id)}">
                    <input type="hidden" name="tahun_ajaran_asal" value="${esc(s.tahun_ajaran)}">
                    <input type="hidden" name="pilihan" id="kpPilihanInput" value="melanjutkan_dalam_yayasan">

                    <div class="kp-choice-grid mb-3">
                        <label class="kp-choice-card is-selected" data-choice="melanjutkan_dalam_yayasan">
                            <span class="fw-bold text-success small"><i class="fas fa-university me-1"></i> Melanjutkan Dalam Yayasan</span>
                            <small class="text-muted">Pindah ke unit lain (mis. MTs &rarr; MA) tanpa menggandakan santri.</small>
                        </label>
                        <label class="kp-choice-card" data-choice="melanjutkan_luar_yayasan">
                            <span class="fw-bold text-info small"><i class="fas fa-external-link-alt me-1"></i> Ke Luar Yayasan</span>
                            <small class="text-muted">Lulus &amp; melanjutkan ke sekolah di luar yayasan.</small>
                        </label>
                        <label class="kp-choice-card" data-choice="tidak_melanjutkan_alumni">
                            <span class="fw-bold text-secondary small"><i class="fas fa-award me-1"></i> Tidak Melanjutkan / Alumni</span>
                            <small class="text-muted">Catat sebagai lulusan / alumni dengan riwayat utuh.</small>
                        </label>
                    </div>

                    <!-- Panel 1: Dalam Yayasan -->
                    <div id="kpPanelDalam" class="kp-choice-panel">
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="kpUnitTujuan">Unit Pendidikan Tujuan *</label>
                                <select id="kpUnitTujuan" name="unit_tujuan_id" class="form-select form-select-sm form-control" autofocus>
                                    ${unitTujuanOpts}
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="kpTaTujuan">Tahun Ajaran Baru *</label>
                                <select id="kpTaTujuan" name="tahun_akademik_tujuan_id" class="form-select form-select-sm form-control">
                                    <option value="">-- Pilih Unit Tujuan Terlebih Dahulu --</option>
                                </select>
                                <input type="hidden" name="tahun_ajaran_tujuan" id="kpTahunAjaranTujuanText" value="${esc(s.tahun_ajaran)}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="kpJenjangTujuan">Jenjang Tujuan</label>
                                <input type="text" id="kpJenjangTujuan" name="jenjang_tujuan" class="form-control form-control-sm" placeholder="Otomatis dari unit/kelas tujuan">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="kpKelasTujuan">Kelas Tujuan *</label>
                                <select id="kpKelasTujuan" name="kelas_tujuan_id" class="form-select form-select-sm form-control">
                                    <option value="">-- Pilih Unit Tujuan Terlebih Dahulu --</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-check small mt-2 mb-2">
                            <input class="form-check-input" type="checkbox" id="kpButuhVerifikasi" name="butuh_verifikasi" value="1">
                            <label class="form-check-label text-dark" for="kpButuhVerifikasi">
                                <strong>Butuh verifikasi / konfirmasi unit tujuan</strong> (catat ke PPDB jalur <em>Kelanjutan Internal</em> dengan status Menunggu Konfirmasi, tanpa menggandakan santri).
                            </label>
                        </div>
                    </div>

                    <!-- Panel 2: Luar Yayasan -->
                    <div id="kpPanelLuar" class="kp-choice-panel" style="display: none;">
                        <div class="mb-2">
                            <label class="form-label small fw-bold" for="kpSekolahLuar">Nama Sekolah / Lembaga Tujuan (Opsional)</label>
                            <input type="text" id="kpSekolahLuar" name="sekolah_tujuan_luar" class="form-control form-control-sm" placeholder="Contoh: SMAN 1 Magelang / Pondok Pesantren lain">
                        </div>
                    </div>

                    <!-- Keterangan / Alasan (umum untuk semua opsi) -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold" for="kpAlasan">Keterangan / Alasan (Opsional)</label>
                        <textarea id="kpAlasan" name="alasan_keterangan" rows="2" class="form-control form-control-sm" placeholder="Catatan kelanjutan atau alasan tidak melanjutkan..."></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" id="btnCancelKpForm">Batal</button>
                        <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-bold" id="btnSubmitKpForm">
                            <i class="fas fa-save me-1"></i> Simpan Proses Kelanjutan
                        </button>
                    </div>
                </form>
            `;
        }

        // 4. Riwayat Pendidikan Santri
        html += `<div class="mb-3"><h6 class="fw-bold text-dark small text-uppercase mb-2"><i class="fas fa-history text-success me-1"></i> Riwayat Pendidikan Santri</h6>`;
        if (payload.riwayat_pendidikan && payload.riwayat_pendidikan.length) {
            html += '<div class="list-group list-group-flush border rounded-3">';
            payload.riwayat_pendidikan.forEach(h => {
                html += `
                    <div class="list-group-item py-2 px-3 small">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <strong>${esc(h.unit_nama)}</strong> &mdash; ${esc(h.kelas)} <span class="text-muted">(TA ${esc(h.tahun_ajaran)})</span>
                                ${h.catatan ? `<div class="text-muted" style="font-size: 0.74rem;">${esc(h.catatan)}</div>` : ''}
                            </div>
                            <span class="badge bg-light text-dark border flex-shrink-0">${esc(h.status_label)}</span>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
        } else {
            html += '<div class="text-muted small p-2 bg-light rounded-3 border">Belum ada perpindahan jenjang tercatat. Unit aktif saat ini: <strong>' + esc(s.unit_asal_nama) + '</strong> (' + esc(s.kelas_asal_nama) + ').</div>';
        }
        html += '</div>';

        // 5. Riwayat Aktivitas Proses Kelanjutan
        const acts = (kp && kp.aktivitas) ? kp.aktivitas : [];
        if (acts.length) {
            html += `<div><h6 class="fw-bold text-dark small text-uppercase mb-2"><i class="fas fa-clipboard-list text-primary me-1"></i> Riwayat Aktivitas Kelanjutan</h6>`;
            acts.forEach(a => {
                html += `
                    <div class="kp-timeline-item small">
                        <div class="fw-bold text-dark">${esc(a.aksi)} <span class="text-muted fw-normal">&bull; ${esc(a.waktu)}</span></div>
                        <div class="text-muted">${esc(a.ringkasan)}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Oleh: <strong>${esc(a.username)}</strong> (${esc(a.role)})</div>
                    </div>
                `;
            });
            html += '</div>';
        }

        dialogBody.innerHTML = html;

        // Wire interactive handlers inside modal
        const formProses = document.getElementById('formKpProses');
        if (formProses) {
            const pilihanInput = document.getElementById('kpPilihanInput');
            const panelDalam = document.getElementById('kpPanelDalam');
            const panelLuar = document.getElementById('kpPanelLuar');
            const selUnitTujuan = document.getElementById('kpUnitTujuan');
            const selKelasTujuan = document.getElementById('kpKelasTujuan');
            const selTaTujuan = document.getElementById('kpTaTujuan');
            const inpJenjangTujuan = document.getElementById('kpJenjangTujuan');
            const inpTaText = document.getElementById('kpTahunAjaranTujuanText');
            const btnCancel = document.getElementById('btnCancelKpForm');

            if (btnCancel) btnCancel.addEventListener('click', () => dialog.close());

            formProses.querySelectorAll('.kp-choice-card').forEach(card => {
                card.addEventListener('click', () => {
                    formProses.querySelectorAll('.kp-choice-card').forEach(c => c.classList.remove('is-selected'));
                    card.classList.add('is-selected');
                    const ch = card.getAttribute('data-choice');
                    pilihanInput.value = ch;
                    panelDalam.style.display = (ch === 'melanjutkan_dalam_yayasan') ? '' : 'none';
                    panelLuar.style.display = (ch === 'melanjutkan_luar_yayasan') ? '' : 'none';
                });
            });

            if (selUnitTujuan) {
                selUnitTujuan.addEventListener('change', () => {
                    const uId = selUnitTujuan.value;
                    selKelasTujuan.innerHTML = buildKelasOptionsHtml(uId, '');
                    selTaTujuan.innerHTML = buildTaOptionsHtml(uId, '');
                    const optUnit = selUnitTujuan.options[selUnitTujuan.selectedIndex];
                    if (optUnit && optUnit.dataset.jenjang) {
                        inpJenjangTujuan.value = optUnit.dataset.jenjang;
                    }
                    const firstTa = selTaTujuan.options[selTaTujuan.selectedIndex];
                    if (firstTa && firstTa.dataset.tahun) {
                        inpTaText.value = firstTa.dataset.tahun;
                    }
                });
            }

            if (selTaTujuan) {
                selTaTujuan.addEventListener('change', () => {
                    const opt = selTaTujuan.options[selTaTujuan.selectedIndex];
                    if (opt && opt.dataset.tahun) inpTaText.value = opt.dataset.tahun;
                });
            }

            formProses.addEventListener('submit', function(e) {
                e.preventDefault();
                const btnSub = document.getElementById('btnSubmitKpForm');
                btnSub.disabled = true;
                btnSub.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Menyimpan...';

                const fd = new FormData(formProses);
                fd.append(csrfParam, csrfToken);

                fetch(prosesUrl, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success') {
                        dialog.close();
                        showToast('success', res.message);
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        btnSub.disabled = false;
                        btnSub.innerHTML = '<i class="fas fa-save me-1"></i> Simpan Proses Kelanjutan';
                        showToast('error', res.message || 'Gagal memproses kelanjutan pendidikan.');
                    }
                })
                .catch(() => {
                    btnSub.disabled = false;
                    btnSub.innerHTML = '<i class="fas fa-save me-1"></i> Simpan Proses Kelanjutan';
                    showToast('error', 'Gagal menghubungi server.');
                });
            });
        }

        const formKonf = document.getElementById('formKpKonfirmasi');
        if (formKonf) {
            formKonf.addEventListener('submit', function(e) {
                e.preventDefault();
                const fd = new FormData(formKonf);
                fd.append(csrfParam, csrfToken);

                fetch(konfirmasiUrl, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success') {
                        dialog.close();
                        showToast('success', res.message);
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        showToast('error', res.message || 'Gagal mengonfirmasi kelanjutan.');
                    }
                })
                .catch(() => showToast('error', 'Gagal menghubungi server.'));
            });
        }
    }

    document.querySelectorAll('.js-open-kp-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            const santriId = this.getAttribute('data-santri-id');
            const tahun = this.getAttribute('data-tahun');
            dialogSubtitle.textContent = 'Memuat data santri...';
            dialogBody.innerHTML = '<div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><div>Memuat detail kelanjutan pendidikan...</div></div>';
            dialog.showModal();

            const sep = detailUrl.includes('?') ? '&' : '?';
            fetch(detailUrl + sep + 'santri_id=' + encodeURIComponent(santriId) + '&tahun_ajaran=' + encodeURIComponent(tahun), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    renderModalContent(res.data);
                } else {
                    dialogBody.innerHTML = '<div class="alert alert-danger mb-0">' + esc(res.message || 'Gagal memuat detail.') + '</div>';
                }
            })
            .catch(() => {
                dialogBody.innerHTML = '<div class="alert alert-danger mb-0">Terjadi kendala koneksi saat memuat data santri.</div>';
            });
        });
    });
});
</script>
