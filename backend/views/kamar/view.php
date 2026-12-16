<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Kamar $model */
/** @var common\models\Santri[] $penghuni */
/** @var common\models\Santri[] $santriTersedia */

$this->title = $model->nama_kamar . ' - ' . $model->gedung_komplek;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Kamar', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->nama_kamar;

$terisi = count($penghuni);
$kapasitas = (int)$model->kapasitas;
$sisa = max(0, $kapasitas - $terisi);
$persen = $kapasitas > 0 ? round(($terisi / $kapasitas) * 100) : 0;
?>

<div class="kamar-view pb-4">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                        <?= $model->getGenderBadge() ?>
                        <?= $model->getKapasitasBadge() ?>
                        <span class="badge bg-light text-dark border px-2 py-1">
                            <i class="fas fa-building me-1 text-secondary"></i><?= Html::encode($model->gedung_komplek) ?>
                        </span>
                        <?php if (!empty($model->lantai)): ?>
                            <span class="badge bg-light text-muted border px-2 py-1">
                                <?= Html::encode($model->lantai) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="fw-bold text-dark mb-1">
                        <i class="fas fa-door-open text-primary me-2"></i><?= Html::encode($model->nama_kamar) ?>
                    </h3>

                    <div class="d-flex flex-wrap gap-3 text-muted small mt-2">
                        <span><i class="fas fa-user-shield text-success me-1"></i> Pembina / Wali Kamar: <b><?= Html::encode($model->wali_kamar ?: 'Belum ditentukan') ?></b></span>
                        <span><i class="fas fa-bed text-primary me-1"></i> Kapasitas: <b><?= $kapasitas ?> Santri</b></span>
                        <span><i class="fas fa-users text-info me-1"></i> Terisi: <b><?= $terisi ?> Santri</b></span>
                        <span class="text-<?= $sisa > 0 ? 'success' : 'danger' ?> fw-bold">
                            <i class="fas fa-check-circle me-1"></i> Sisa Bed: <?= $sisa ?> Kosong
                        </span>
                    </div>

                    <!-- Progress bar -->
                    <div class="mt-3" style="max-width: 400px;">
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted fw-semibold">Keterisian:</span>
                            <span class="fw-bold text-dark"><?= $persen ?>% (<?= $terisi ?>/<?= $kapasitas ?>)</span>
                        </div>
                        <?= $model->getProgressBarHtml() ?>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], [
                        'class' => 'btn btn-outline-secondary px-3 rounded-pill'
                    ]) ?>
                    <?= Html::a('<i class="fas fa-print me-1"></i> Cetak Daftar Pintu', ['cetak-daftar', 'id' => $model->id], [
                        'class' => 'btn btn-outline-primary px-3 rounded-pill',
                        'target' => '_blank'
                    ]) ?>
                    <?= Html::a('<i class="fas fa-edit me-1"></i> Edit Kamar', ['update', 'id' => $model->id], [
                        'class' => 'btn btn-outline-warning px-3 rounded-pill'
                    ]) ?>
                </div>
            </div>

            <?php if (!empty($model->keterangan)): ?>
                <div class="alert alert-light border rounded-3 p-3 mt-3 mb-0 small text-secondary">
                    <i class="fas fa-info-circle text-primary me-1"></i> <b>Fasilitas & Catatan:</b> <?= Html::encode($model->keterangan) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Daftar Penghuni Saat Ini -->
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fas fa-users text-primary me-2"></i>Daftar Santri Penghuni Kamar
                        <span class="badge bg-primary text-white rounded-pill ms-2"><?= $terisi ?> Santri</span>
                    </h5>
                    <?php if ($sisa > 0): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small">
                            <i class="fas fa-bed me-1"></i> Masih Ada <?= $sisa ?> Bed Kosong
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 small">
                            <i class="fas fa-ban me-1"></i> Kamar Penuh
                        </span>
                    <?php endif; ?>
                </div>

                <div class="card-body p-0">
                    <?php if (empty($penghuni)): ?>
                        <div class="p-5 text-center text-muted">
                            <i class="fas fa-user-slash fa-3x mb-3 text-secondary opacity-50"></i>
                            <h6 class="fw-bold text-dark">Kamar ini masih kosong</h6>
                            <p class="small text-muted mb-0">Gunakan formulir di sebelah kanan untuk memasukkan santri ke dalam kamar ini.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3 py-3" style="width: 45px;">#</th>
                                        <th>SANTRI</th>
                                        <th>KELAS & UNIT</th>
                                        <th>KONTAK WALI</th>
                                        <th class="text-end pe-3">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($penghuni as $idx => $s): ?>
                                        <tr>
                                            <td class="ps-3 fw-bold text-muted"><?= $idx + 1 ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php if (!empty($s->foto)): ?>
                                                        <img src="<?= Yii::getAlias('@web/uploads/santri/') . $s->foto ?>" alt="Foto" class="rounded-circle border" style="width: 38px; height: 38px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px; font-size: 13px;">
                                                            <?= strtoupper(substr($s->nama_lengkap, 0, 2)) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <span class="fw-bold text-dark d-block"><?= Html::encode($s->nama_lengkap) ?></span>
                                                        <small class="text-muted">NIS: <?= Html::encode($s->nis) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    <?= Html::encode($s->kelas ? $s->kelas->nama_kelas : 'Belum Ada Kelas') ?>
                                                </span>
                                                <?php if ($s->unit): ?>
                                                    <small class="text-muted d-block mt-0.5"><?= Html::encode($s->unit->nama_unit) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted d-block"><?= Html::encode($s->nama_ayah ?: ($s->nama_ibu ?: 'Wali')) ?></small>
                                                <?php if (!empty($s->no_telepon_wali)): ?>
                                                    <small class="text-success fw-semibold"><i class="fab fa-whatsapp me-1"></i><?= Html::encode($s->no_telepon_wali) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-3">
                                                <?= Html::a('<i class="fas fa-user-minus me-1"></i> Keluarkan', ['hapus-penghuni', 'id' => $model->id, 'santri_id' => $s->id], [
                                                    'class' => 'btn btn-outline-danger btn-sm rounded-pill px-2 py-1',
                                                    'style' => 'font-size: 11px;',
                                                    'data' => [
                                                        'confirm' => "Yakin ingin mengeluarkan {$s->nama_lengkap} dari kamar {$model->nama_kamar}?",
                                                        'method' => 'post',
                                                    ],
                                                    'title' => 'Keluarkan santri dari kamar'
                                                ]) ?>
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

        <!-- Kolom Kanan: Masukkan Santri Massal (Super Efisien!) -->
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fas fa-user-plus text-success me-2"></i>Masukkan Santri ke Kamar
                    </h5>
                    <span class="badge bg-success text-white rounded-pill px-2 py-1 small">Efisien & Cepat</span>
                </div>

                <div class="card-body p-4">
                    <form method="post" action="<?= Url::to(['assign-santri', 'id' => $model->id]) ?>" id="form-assign-santri">
                        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

                        <!-- Live Search Input -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">
                                <i class="fas fa-search me-1"></i> Cari Nama Santri / NIS (Live Filter):
                            </label>
                            <input type="text" id="santri-search-filter" class="form-control form-control-lg bg-light border-0" placeholder="Ketik nama santri atau NIS...">
                        </div>

                        <!-- Tombol Pilih Semua / Batal Pilih -->
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-muted">
                                Ditemukan: <b id="count-santri-filtered"><?= count($santriTersedia) ?></b> santri
                            </span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 rounded-pill" id="btn-select-all" style="font-size: 11px;">Pilih Semua</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 rounded-pill" id="btn-clear-all" style="font-size: 11px;">Kosongkan</button>
                            </div>
                        </div>

                        <!-- Checklist Santri -->
                        <div class="border rounded-3 p-2 bg-light mb-3" style="max-height: 380px; overflow-y: auto;" id="santri-checklist-container">
                            <?php if (empty($santriTersedia)): ?>
                                <div class="p-3 text-center text-muted small">Tidak ada santri yang tersedia untuk dimasukkan.</div>
                            <?php else: ?>
                                <?php foreach ($santriTersedia as $st): 
                                    $kamarSaatIni = !empty($st->kamar) ? $st->kamar : null;
                                ?>
                                    <div class="santri-check-item p-2 mb-1 bg-white rounded border d-flex align-items-center justify-content-between"
                                         data-nama="<?= strtolower(Html::encode($st->nama_lengkap)) ?>"
                                         data-nis="<?= strtolower(Html::encode($st->nis)) ?>">
                                        <div class="form-check mb-0 d-flex align-items-center gap-2">
                                            <input class="form-check-input santri-checkbox" type="checkbox" name="santri_ids[]" value="<?= $st->id ?>" id="chk-santri-<?= $st->id ?>">
                                            <label class="form-check-label text-dark small cursor-pointer" for="chk-santri-<?= $st->id ?>">
                                                <span class="fw-bold d-block"><?= Html::encode($st->nama_lengkap) ?></span>
                                                <span class="text-muted" style="font-size: 11px;">
                                                    NIS: <?= Html::encode($st->nis) ?> &bull; <?= Html::encode($st->kelas ? $st->kelas->nama_kelas : 'Tanpa Kelas') ?>
                                                </span>
                                            </label>
                                        </div>

                                        <div>
                                            <?php if ($kamarSaatIni): ?>
                                                <span class="badge bg-light text-muted border" style="font-size: 10px;" title="Pindah dari kamar ini">
                                                    Pindah: <?= Html::encode($kamarSaatIni) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 10px;">
                                                    Belum Ada Kamar
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Sticky Submit Action -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm" id="btn-submit-assign">
                                <i class="fas fa-user-plus me-1"></i> Masukkan Santri Terpilih (<span id="count-selected">0</span>)
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var searchInput = document.getElementById('santri-search-filter');
    var items = document.querySelectorAll('.santri-check-item');
    var countLabel = document.getElementById('count-santri-filtered');
    var checkboxes = document.querySelectorAll('.santri-checkbox');
    var countSelected = document.getElementById('count-selected');
    var btnSelectAll = document.getElementById('btn-select-all');
    var btnClearAll = document.getElementById('btn-clear-all');

    function updateCountSelected() {
        var checked = document.querySelectorAll('.santri-checkbox:checked').length;
        if (countSelected) {
            countSelected.textContent = checked;
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            var visible = 0;
            items.forEach(function(item) {
                var nama = item.getAttribute('data-nama') || '';
                var nis = item.getAttribute('data-nis') || '';
                if (!q || nama.indexOf(q) !== -1 || nis.indexOf(q) !== -1) {
                    item.style.display = 'flex';
                    visible++;
                } else {
                    item.style.display = 'none';
                }
            });
            if (countLabel) countLabel.textContent = visible;
        });
    }

    checkboxes.forEach(function(chk) {
        chk.addEventListener('change', updateCountSelected);
    });

    if (btnSelectAll) {
        btnSelectAll.addEventListener('click', function() {
            items.forEach(function(item) {
                if (item.style.display !== 'none') {
                    var chk = item.querySelector('.santri-checkbox');
                    if (chk) chk.checked = true;
                }
            });
            updateCountSelected();
        });
    }

    if (btnClearAll) {
        btnClearAll.addEventListener('click', function() {
            checkboxes.forEach(function(chk) {
                chk.checked = false;
            });
            updateCountSelected();
        });
    }

    updateCountSelected();
});
</script>
