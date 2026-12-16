<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $pengampu common\models\Pengampu */
/* @var $isMadin bool */
/* @var $daftarSantri common\models\Santri[] */
/* @var $presensiMap array */
/* @var $sakitMap array */
/* @var $pulangMap array */
/* @var $sudahAktif bool */
/* @var $sesi common\models\SesiAbsensi|null */

$namaMapel = $pengampu->mataPelajaran ? $pengampu->mataPelajaran->nama_mapel : 'Mata Pelajaran';
$namaKelas = $pengampu->kelas ? $pengampu->kelas->nama_kelas : 'Kelas';
$jamMulai  = $pengampu->waktu_mulai ? substr((string)$pengampu->waktu_mulai, 0, 5) : '-';
$jamSelesai = $pengampu->waktu_selesai ? substr((string)$pengampu->waktu_selesai, 0, 5) : '-';
$jenisLabel = $isMadin ? 'Ngaji Madin' : 'Sekolah Formal';

$this->title = ($sudahAktif ? 'Perbarui Sakit & Izin' : 'Input Sakit & Izin — Mulai Otomatis');
$this->params['breadcrumbs'][] = ['label' => 'Portal Guru', 'url' => ['portal-guru']];
$this->params['breadcrumbs'][] = $this->title;

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
?>

<style>
.isi-wrap {
    max-width: 1120px;
    margin: 0 auto;
    padding-bottom: 5.5rem;
}
.isi-hero {
    background: linear-gradient(135deg, #022c19 0%, #047857 60%, #059669 100%);
    color: #fff;
    border-radius: 18px;
    padding: 1.35rem 1.5rem;
    box-shadow: 0 12px 26px rgba(2, 44, 25, 0.16);
    margin-bottom: 1.15rem;
}
.isi-stat-pill {
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.24);
    border-radius: 12px;
    padding: 0.55rem 0.9rem;
    min-width: 105px;
    text-align: center;
}
.isi-stat-num {
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}
.isi-stat-lbl {
    font-size: 0.72rem;
    color: #d1fae5;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    font-weight: 700;
}
.isi-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}
.isi-toolbar {
    padding: 0.9rem 1.2rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.isi-row {
    padding: 0.85rem 1.2rem;
    border-bottom: 1px solid #f1f5f9;
    display: grid;
    grid-template-columns: minmax(210px, 1.4fr) auto minmax(200px, 1fr);
    gap: 0.85rem;
    align-items: center;
    transition: background 0.16s ease;
}
.isi-row:last-child {
    border-bottom: none;
}
.isi-row.row-sakit {
    background: #fffbeb;
}
.isi-row.row-izin {
    background: #eff6ff;
}
.isi-row.row-hadir {
    background: #f0fdf4;
}
.isi-status-group {
    display: inline-flex;
    background: #f1f5f9;
    border-radius: 10px;
    padding: 3px;
    gap: 3px;
}
.isi-st-btn {
    border: none;
    background: transparent;
    color: #475569;
    font-weight: 700;
    font-size: 0.82rem;
    padding: 0.42rem 0.78rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.isi-st-btn:hover {
    color: #0f172a;
    background: rgba(255, 255, 255, 0.7);
}
.isi-st-btn.active-auto {
    background: #fff;
    color: #047857;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
}
.isi-st-btn.active-s {
    background: #f59e0b;
    color: #fff;
    box-shadow: 0 2px 6px rgba(245, 158, 11, 0.35);
}
.isi-st-btn.active-i {
    background: #0284c7;
    color: #fff;
    box-shadow: 0 2px 6px rgba(2, 132, 199, 0.35);
}
html {
    scroll-padding-bottom: calc(5.5rem + env(safe-area-inset-bottom, 0px));
}
.isi-sticky-bar {
    position: fixed;
    inset-inline: 0;
    inset-block-end: 0;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(8px);
    border-top: 1px solid #e2e8f0;
    box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.08);
    padding: 0.75rem max(1rem, env(safe-area-inset-right, 0px)) max(0.85rem, env(safe-area-inset-bottom, 0px)) max(1rem, env(safe-area-inset-left, 0px));
    z-index: 1030;
}
.isi-sticky-inner {
    max-width: 1120px;
    margin: 0 auto;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.65rem;
}
@media (pointer: coarse) {
    .isi-st-btn {
        min-block-size: 42px;
    }
}
@media (max-width: 820px) {
    .isi-wrap { padding-bottom: 8.5rem; }
    .isi-row {
        grid-template-columns: 1fr;
        gap: 0.6rem;
        padding: 0.9rem 1rem;
    }
    .isi-status-group {
        width: 100%;
    }
    .isi-st-btn {
        flex: 1;
        text-align: center;
        padding: 0.5rem 0.45rem;
        font-size: 0.78rem;
    }
    .isi-sticky-inner > div:last-child {
        width: 100%;
    }
    .isi-sticky-inner > div:last-child .btn {
        flex: 1;
    }
}
</style>

<div class="isi-wrap">
    <!-- HEADER KELAS -->
    <div class="isi-hero">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge rounded-pill text-bg-warning text-dark fw-bold px-3 py-1">
                        <i class="fas fa-satellite-dish me-1"></i> MODE OTOMATIS
                    </span>
                    <span class="badge rounded-pill bg-white bg-opacity-25 text-white px-3 py-1">
                        <?= Html::encode($jenisLabel) ?>
                    </span>
                    <?php if ($sudahAktif): ?>
                        <span class="badge rounded-pill text-bg-light text-success fw-bold px-3 py-1">
                            <i class="fas fa-circle-check me-1"></i> Kelas Sedang Aktif
                        </span>
                    <?php endif; ?>
                </div>
                <h1 class="h4 fw-bold text-white mb-1">
                    <?= Html::encode($namaMapel) ?> &mdash; <?= Html::encode($namaKelas) ?>
                </h1>
                <div class="small" style="color:#d1fae5;">
                    <i class="far fa-clock me-1"></i> <?= Html::encode(ucfirst((string)$pengampu->hari)) ?>, <?= Html::encode($jamMulai) ?> - <?= Html::encode($jamSelesai) ?> WIB
                    &bull; Total <?= count($daftarSantri) ?> santri aktif
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <div class="isi-stat-pill">
                    <div class="isi-stat-num text-warning" id="statSakit">0</div>
                    <div class="isi-stat-lbl">Sakit (S)</div>
                </div>
                <div class="isi-stat-pill">
                    <div class="isi-stat-num" style="color:#7dd3fc;" id="statIzin">0</div>
                    <div class="isi-stat-lbl">Izin (I)</div>
                </div>
                <div class="isi-stat-pill">
                    <div class="isi-stat-num text-white" id="statAuto"><?= count($daftarSantri) ?></div>
                    <div class="isi-stat-lbl">Scan Otomatis</div>
                </div>
            </div>
        </div>
    </div>

    <!-- PANDUAN SINGKAT -->
    <div class="alert alert-success border-0 shadow-sm d-flex align-items-start gap-2 mb-3" style="border-radius:14px;">
        <i class="fas fa-circle-info mt-1 text-success"></i>
        <div class="small text-dark">
            <b>Langkah Sebelum Menyalakan Kelas Otomatis:</b> Tandai santri yang sedang <b>Sakit (S)</b> atau <b>Izin (I)</b> pada daftar di bawah ini.
            Santri yang tidak ditandai akan dibiarkan pada mode <b>Scan Otomatis</b> agar dapat melakukan scan kartu di <b>Portal Absensi Terpadu</b>.
            Jika semua santri masuk normal (tidak ada yang sakit/izin), Anda bisa langsung menekan tombol <b>Simpan &amp; Nyalakan Kelas Otomatis</b> di bawah.
        </div>
    </div>

    <form method="post" action="<?= Html::encode(Url::to(['input-sakit-izin', 'id' => $pengampu->id])) ?>" id="formInputSakitIzin">
        <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">

        <div class="isi-card">
            <div class="isi-toolbar">
                <div class="input-group input-group-sm" style="max-width: 320px;">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="searchSantriInput" class="form-control" placeholder="Cari nama atau NIS santri...">
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold active" id="btnFilterSemua">
                        Semua (<?= count($daftarSantri) ?>)
                    </button>
                    <button type="button" class="btn btn-outline-warning btn-sm fw-semibold text-dark" id="btnFilterSI">
                        Hanya Sakit / Izin (<span id="badgeFilterSI">0</span>)
                    </button>
                </div>
            </div>

            <?php if (empty($daftarSantri)): ?>
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-users-slash fa-2x mb-2 d-block"></i>
                    Belum ada santri aktif yang terdaftar di kelas <b><?= Html::encode($namaKelas) ?></b>.
                    Anda tetap dapat menyalakan kelas otomatis dengan tombol di bawah.
                </div>
            <?php else: ?>
                <div id="santriRowsContainer">
                    <?php foreach ($daftarSantri as $idx => $santri):
                        $sid = (int)$santri->id;
                        $pres = $presensiMap[$sid] ?? null;
                        $sakitRec = $sakitMap[$sid] ?? null;
                        $pulangRec = $pulangMap[$sid] ?? null;

                        $isSudahHadir = ($pres && in_array($pres->status_kehadiran, ['Hadir', 'H'], true));

                        // Nilai awal status: utamakan presensi hari ini; jika belum ada & tercatat SantriSakit aktif -> pre-select 'S'
                        $initStatus = '';
                        $initKet = '';
                        if ($pres && in_array($pres->status_kehadiran, ['S', 'I'], true)) {
                            $initStatus = $pres->status_kehadiran;
                            $initKet = (string)$pres->keterangan;
                        } elseif (!$pres && $sakitRec) {
                            $initStatus = 'S';
                            $kel = !empty($sakitRec->keluhan) ? $sakitRec->keluhan : 'Kondisi Menurun';
                            $initKet = 'Sakit: ' . $kel . (!empty($sakitRec->status) ? ' (' . $sakitRec->status . ')' : '');
                        }

                        $rowClass = '';
                        if ($isSudahHadir) $rowClass = 'row-hadir';
                        elseif ($initStatus === 'S') $rowClass = 'row-sakit';
                        elseif ($initStatus === 'I') $rowClass = 'row-izin';
                    ?>
                        <div class="isi-row <?= $rowClass ?>"
                             data-search="<?= Html::encode(strtolower($santri->nama_lengkap . ' ' . $santri->nis)) ?>"
                             data-sid="<?= $sid ?>">
                            <!-- NAMA & INFO SANTRI -->
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge text-bg-light border text-secondary"><?= $idx + 1 ?></span>
                                    <div class="fw-bold text-dark text-truncate"><?= Html::encode($santri->nama_lengkap) ?></div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                    <span class="small text-muted">NIS: <?= Html::encode($santri->nis) ?></span>
                                    <?php if (!empty($santri->komplek)): ?>
                                        <span class="badge text-bg-light border text-secondary"><?= Html::encode($santri->komplek) ?></span>
                                    <?php endif; ?>
                                    <?php if ($sakitRec): ?>
                                        <span class="badge text-bg-warning text-dark">
                                            <i class="fas fa-notes-medical me-1"></i>Tercatat Sakit (<?= Html::encode($sakitRec->status ?: 'UKS/Asrama') ?>)
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($pulangRec): ?>
                                        <span class="badge text-bg-info text-dark">
                                            <i class="fas fa-house-user me-1"></i>Izin Pulang Resmi
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- PILIHAN STATUS -->
                            <div>
                                <?php if ($isSudahHadir): ?>
                                    <span class="badge rounded-pill text-bg-success px-3 py-2">
                                        <i class="fas fa-check-circle me-1"></i> Sudah Scan Hadir (<?= date('H:i', strtotime($pres->waktu_scan)) ?> WIB)
                                    </span>
                                <?php else: ?>
                                    <input type="hidden" name="status_santri[<?= $sid ?>]" value="<?= Html::encode($initStatus) ?>" class="js-status-input">
                                    <div class="isi-status-group" role="group" aria-label="Status kehadiran <?= Html::encode($santri->nama_lengkap) ?>">
                                        <button type="button" class="isi-st-btn <?= $initStatus === '' ? 'active-auto' : '' ?>" data-val="">
                                            Scan Otomatis
                                        </button>
                                        <button type="button" class="isi-st-btn <?= $initStatus === 'S' ? 'active-s' : '' ?>" data-val="S">
                                            <i class="fas fa-thermometer-half me-1"></i>Sakit (S)
                                        </button>
                                        <button type="button" class="isi-st-btn <?= $initStatus === 'I' ? 'active-i' : '' ?>" data-val="I">
                                            <i class="fas fa-envelope-open-text me-1"></i>Izin (I)
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- KETERANGAN OPSIONAL -->
                            <div>
                                <?php if ($isSudahHadir): ?>
                                    <span class="small text-muted fst-italic">Tercatat hadir via scanner</span>
                                <?php else: ?>
                                    <input type="text"
                                           name="keterangan_santri[<?= $sid ?>]"
                                           value="<?= Html::encode($initKet) ?>"
                                           class="form-control form-control-sm js-ket-input"
                                           placeholder="Keterangan sakit/izin (opsional)..."
                                           <?= $initStatus === '' ? 'disabled' : '' ?>>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- STICKY SUBMIT BAR -->
        <div class="isi-sticky-bar">
            <div class="isi-sticky-inner">
                <div class="small fw-semibold text-secondary" id="stickySummaryText">
                    Memuat ringkasan...
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['portal-guru'], [
                        'class' => 'btn btn-outline-secondary fw-semibold px-3'
                    ]) ?>
                    <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm">
                        <i class="fas fa-satellite-dish me-1"></i>
                        <?= $sudahAktif ? 'Simpan Perubahan Sakit & Izin' : 'Simpan & Nyalakan Kelas Otomatis' ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
(function() {
    const rows = Array.from(document.querySelectorAll('#santriRowsContainer .isi-row'));
    const statSakit = document.getElementById('statSakit');
    const statIzin  = document.getElementById('statIzin');
    const statAuto  = document.getElementById('statAuto');
    const badgeFilterSI = document.getElementById('badgeFilterSI');
    const stickySummary = document.getElementById('stickySummaryText');
    const searchInput = document.getElementById('searchSantriInput');
    const btnFilterSemua = document.getElementById('btnFilterSemua');
    const btnFilterSI = document.getElementById('btnFilterSI');

    let filterMode = 'all';

    function updateCounters() {
        let s = 0, i = 0, auto = 0, hadir = 0;
        rows.forEach(function(row) {
            const inp = row.querySelector('.js-status-input');
            if (!inp) {
                hadir++;
                return;
            }
            if (inp.value === 'S') s++;
            else if (inp.value === 'I') i++;
            else auto++;
        });
        statSakit.textContent = s;
        statIzin.textContent  = i;
        statAuto.textContent  = auto;
        badgeFilterSI.textContent = (s + i);

        let parts = [];
        parts.push('<span class="text-warning fw-bold">' + s + ' Sakit</span>');
        parts.push('<span class="text-primary fw-bold">' + i + ' Izin</span>');
        if (hadir > 0) parts.push('<span class="text-success fw-bold">' + hadir + ' Sudah Hadir</span>');
        parts.push('<span class="text-dark fw-bold">' + auto + ' Siap Scan Otomatis</span>');
        stickySummary.innerHTML = 'Ringkasan: ' + parts.join(' &bull; ');
    }

    function applyFilter() {
        const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        rows.forEach(function(row) {
            const hay = row.getAttribute('data-search') || '';
            const inp = row.querySelector('.js-status-input');
            const val = inp ? inp.value : '';
            const matchSearch = !q || hay.indexOf(q) !== -1;
            const matchMode = (filterMode === 'all') || (val === 'S' || val === 'I');
            row.style.display = (matchSearch && matchMode) ? '' : 'none';
        });
    }

    rows.forEach(function(row) {
        const inp = row.querySelector('.js-status-input');
        const ket = row.querySelector('.js-ket-input');
        if (!inp) return;

        row.querySelectorAll('.isi-st-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const val = btn.getAttribute('data-val') || '';
                inp.value = val;

                row.querySelectorAll('.isi-st-btn').forEach(function(b) {
                    b.classList.remove('active-auto', 'active-s', 'active-i');
                });
                row.classList.remove('row-sakit', 'row-izin');

                if (val === 'S') {
                    btn.classList.add('active-s');
                    row.classList.add('row-sakit');
                    if (ket) { ket.disabled = false; ket.focus(); }
                } else if (val === 'I') {
                    btn.classList.add('active-i');
                    row.classList.add('row-izin');
                    if (ket) { ket.disabled = false; ket.focus(); }
                } else {
                    btn.classList.add('active-auto');
                    if (ket) { ket.disabled = true; ket.value = ''; }
                }

                updateCounters();
                if (filterMode === 'si') applyFilter();
            });
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }
    if (btnFilterSemua && btnFilterSI) {
        btnFilterSemua.addEventListener('click', function() {
            filterMode = 'all';
            btnFilterSemua.classList.add('active');
            btnFilterSI.classList.remove('active');
            applyFilter();
        });
        btnFilterSI.addEventListener('click', function() {
            filterMode = 'si';
            btnFilterSI.classList.add('active');
            btnFilterSemua.classList.remove('active');
            applyFilter();
        });
    }

    updateCounters();
})();
</script>
