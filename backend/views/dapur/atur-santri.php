<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Dapur $model */
/** @var array $komplekList */
/** @var array $kamarList */
/** @var common\models\Santri[] $santriMukimList */

$this->title = 'Alokasikan Santri ke ' . $model->nama_dapur;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Dapur', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_dapur, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Alokasi Santri';

$santriMukimList = $santriMukimList ?? [];
?>

<div class="dapur-atur-santri pb-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-10">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px;">
                            <i class="fas fa-sliders-h fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Alokasikan Santri ke <?= Html::encode($model->nama_dapur) ?></h5>
                            <p class="text-muted small mb-0">Tentukan santri yang memiliki akses mengambil jatah makan di dapur ini (bisa pilih langsung atau massal).</p>
                        </div>
                    </div>
                    <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['view', 'id' => $model->id], [
                        'class' => 'btn btn-light rounded-pill px-3'
                    ]) ?>
                </div>

                <div class="alert alert-info border-0 shadow-sm rounded-3 mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-shield-alt fa-2x text-info me-3"></i>
                        <div class="small">
                            <b>Kunci Akses Absensi Makan:</b> Santri yang dialokasikan ke <b><?= Html::encode($model->nama_dapur) ?></b> hanya dapat mengambil jatah makan pada sesi absensi <b><?= Html::encode($model->nama_dapur) ?></b>. Jika mencoba scan di dapur lain, sistem akan otomatis menolak!
                        </div>
                    </div>
                </div>

                <!-- Mode Switcher Buttons -->
                <div class="d-flex gap-2 mb-4">
                    <button type="button" class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm" id="btn-tab-individual">
                        <i class="fas fa-user-check me-1"></i> Pilih Santri Langsung (<?= count($santriMukimList) ?>)
                    </button>
                    <button type="button" class="btn btn-outline-secondary fw-bold rounded-pill px-4" id="btn-tab-bulk">
                        <i class="fas fa-layer-group me-1"></i> Alokasi Massal (Kamar / Komplek)
                    </button>
                </div>

                <!-- TAB 1: PILIH SANTRI LANGSUNG -->
                <div id="pane-individual">
                    <form method="post" action="<?= Url::to(['atur-santri-individual', 'id' => $model->id]) ?>">
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                        <div class="row g-2 mb-3 align-items-center">
                            <div class="col-12 col-md-6">
                                <input type="text" id="search-santri-dapur" class="form-control rounded-pill" placeholder="Cari nama santri, NIS, kamar, atau dapur saat ini...">
                            </div>
                            <div class="col-12 col-md-6 d-flex justify-content-md-end gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="btn-check-all-visible">
                                    <i class="fas fa-check-double me-1"></i> Pilih Semua Tampil
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="btn-uncheck-all">
                                    <i class="fas fa-times me-1"></i> Batal Pilih
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive border rounded-3 mb-4" style="max-height: 440px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0" id="table-santri-dapur">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width: 45px;" class="text-center">Pilih</th>
                                        <th>Nama Santri</th>
                                        <th>NIS</th>
                                        <th>Gender</th>
                                        <th>Kamar / Komplek</th>
                                        <th>Dapur Saat Ini</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($santriMukimList)): ?>
                                        <?php foreach ($santriMukimList as $s): ?>
                                            <?php
                                            $isDiDapurIni = ((int)$s->dapur_id === (int)$model->id);
                                            $namaDapurNow = $s->dapur ? $s->dapur->nama_dapur : 'Belum Diatur';
                                            $searchText = strtolower($s->nama_lengkap . ' ' . $s->nis . ' ' . $s->kamar . ' ' . $s->komplek . ' ' . $namaDapurNow);
                                            ?>
                                            <tr class="row-santri-item" data-search="<?= Html::encode($searchText) ?>">
                                                <td class="text-center">
                                                    <input type="checkbox" class="form-check-input cb-santri-item" name="santri_ids[]" value="<?= $s->id ?>" <?= $isDiDapurIni ? 'checked' : '' ?> style="width: 18px; height: 18px; cursor: pointer;">
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= Html::encode($s->nama_lengkap) ?></div>
                                                </td>
                                                <td class="font-monospace small text-muted"><?= Html::encode($s->nis ?: '-') ?></td>
                                                <td>
                                                    <span class="badge bg-light text-dark border"><?= $s->jenis_kelamin === 'P' ? 'Putri' : 'Putra' ?></span>
                                                </td>
                                                <td class="small text-muted">
                                                    <?= Html::encode($s->kamar ?: '-') ?> / <?= Html::encode($s->komplek ?: '-') ?>
                                                </td>
                                                <td>
                                                    <?php if ($isDiDapurIni): ?>
                                                        <span class="badge bg-success text-white rounded-pill px-2 py-1">
                                                            <i class="fas fa-check me-1"></i><?= Html::encode($namaDapurNow) ?>
                                                        </span>
                                                    <?php elseif ($s->dapur): ?>
                                                        <span class="badge bg-warning text-dark rounded-pill px-2 py-1">
                                                            <i class="fas fa-utensils me-1"></i><?= Html::encode($namaDapurNow) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill px-2 py-1">Belum Diatur</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">Belum ada data santri mukim aktif.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <?= Html::a('<i class="fas fa-times me-1"></i> Batal', ['view', 'id' => $model->id], [
                                'class' => 'btn btn-outline-secondary rounded-pill px-4'
                            ]) ?>
                            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Santri Terpilih ke ' . Html::encode($model->nama_dapur), [
                                'class' => 'btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm',
                            ]) ?>
                        </div>
                    </form>
                </div>

                <!-- TAB 2: ALOKASI MASSAL -->
                <div id="pane-bulk" style="display: none;">
                    <form method="post" action="<?= Url::to(['atur-santri-bulk', 'id' => $model->id]) ?>">
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark mb-2">Pilih Metode Alokasi Massal:</label>

                            <div class="d-flex flex-column gap-3">
                                <!-- Opsi 1: Berdasarkan Komplek Asrama -->
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipe_alokasi" id="tipe_komplek" value="komplek" checked>
                                        <label class="form-check-label fw-bold text-dark" for="tipe_komplek">
                                            <i class="fas fa-shield-alt text-success me-1"></i> Berdasarkan Komplek Asrama
                                        </label>
                                        <p class="small text-muted mb-2">Seluruh santri di komplek yang dipilih akan langsung dipetakan ke dapur ini.</p>
                                    </div>
                                    <div class="ps-4 mt-2" id="div_select_komplek">
                                        <select name="nilai_filter" id="select_komplek" class="form-select rounded-3">
                                            <option value="">-- Pilih Komplek Asrama --</option>
                                            <?php foreach ($komplekList as $komplek): ?>
                                                <option value="<?= Html::encode($komplek) ?>" <?= (!empty($model->komplek_santri) && stripos($komplek, $model->komplek_santri) !== false) ? 'selected' : '' ?>>
                                                    <?= Html::encode($komplek) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Opsi 2: Berdasarkan Kamar Tertentu -->
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipe_alokasi" id="tipe_kamar" value="kamar">
                                        <label class="form-check-label fw-bold text-dark" for="tipe_kamar">
                                            <i class="fas fa-bed text-primary me-1"></i> Berdasarkan Kamar Asrama Tertentu
                                        </label>
                                        <p class="small text-muted mb-2">Alokasikan seluruh penghuni kamar spesifik ke dapur ini.</p>
                                    </div>
                                    <div class="ps-4 mt-2" id="div_select_kamar" style="display: none;">
                                        <select name="nilai_filter_kamar" id="select_kamar" class="form-select rounded-3">
                                            <option value="">-- Pilih Kamar Asrama --</option>
                                            <?php foreach ($kamarList as $kamar): ?>
                                                <option value="<?= Html::encode($kamar) ?>"><?= Html::encode($kamar) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Opsi 3: Santri yang Belum Punya Alokasi Dapur -->
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipe_alokasi" id="tipe_belum_ada" value="belum_ada_dapur">
                                        <label class="form-check-label fw-bold text-dark" for="tipe_belum_ada">
                                            <i class="fas fa-user-clock text-warning me-1"></i> Seluruh Santri yang Belum Memiliki Dapur
                                        </label>
                                        <p class="small text-muted mb-0">Tugaskan semua santri aktif yang saat ini belum memiliki jatah makan ke dapur ini.</p>
                                    </div>
                                </div>

                                <!-- Opsi 4: Semua Santri Mukim -->
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipe_alokasi" id="tipe_semua" value="semua_mukim">
                                        <label class="form-check-label fw-bold text-dark" for="tipe_semua">
                                            <i class="fas fa-users text-danger me-1"></i> Seluruh Santri Mukim (Mondok) Tanpa Terkecuali
                                        </label>
                                        <p class="small text-muted mb-0">Gunakan ini jika pesantren hanya memiliki satu dapur terpadu untuk semua santri.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filter Gender Opsional -->
                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark mb-1">Filter Jenis Kelamin (Opsional):</label>
                            <select name="filter_gender" class="form-select rounded-3">
                                <option value="">Semua Gender (Putra & Putri)</option>
                                <option value="L">Khusus Santri Putra Saja</option>
                                <option value="P">Khusus Santri Putri Saja</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <?= Html::a('<i class="fas fa-times me-1"></i> Batal', ['view', 'id' => $model->id], [
                                'class' => 'btn btn-outline-secondary rounded-pill px-4'
                            ]) ?>
                            <?= Html::submitButton('<i class="fas fa-check-circle me-1"></i> Eksekusi Alokasi Massal', [
                                'class' => 'btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm',
                                'data' => [
                                    'confirm' => "Apakah Anda yakin ingin mengalokasikan santri dengan kriteria ini ke {$model->nama_dapur}?",
                                ],
                            ]) ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching
    const btnInd = document.getElementById('btn-tab-individual');
    const btnBulk = document.getElementById('btn-tab-bulk');
    const paneInd = document.getElementById('pane-individual');
    const paneBulk = document.getElementById('pane-bulk');

    btnInd.addEventListener('click', function() {
        paneInd.style.display = 'block';
        paneBulk.style.display = 'none';
        btnInd.className = 'btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm';
        btnBulk.className = 'btn btn-outline-secondary fw-bold rounded-pill px-4';
    });

    btnBulk.addEventListener('click', function() {
        paneInd.style.display = 'none';
        paneBulk.style.display = 'block';
        btnBulk.className = 'btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm';
        btnInd.className = 'btn btn-outline-secondary fw-bold rounded-pill px-4';
    });

    // Live search santri
    const searchInput = document.getElementById('search-santri-dapur');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            document.querySelectorAll('.row-santri-item').forEach(row => {
                const text = row.getAttribute('data-search') || '';
                row.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }

    // Check / Uncheck all visible
    const btnCheckAll = document.getElementById('btn-check-all-visible');
    const btnUncheckAll = document.getElementById('btn-uncheck-all');
    if (btnCheckAll) {
        btnCheckAll.addEventListener('click', function() {
            document.querySelectorAll('.row-santri-item').forEach(row => {
                if (row.style.display !== 'none') {
                    const cb = row.querySelector('.cb-santri-item');
                    if (cb) cb.checked = true;
                }
            });
        });
    }
    if (btnUncheckAll) {
        btnUncheckAll.addEventListener('click', function() {
            document.querySelectorAll('.cb-santri-item').forEach(cb => cb.checked = false);
        });
    }

    // Bulk radio toggle
    const radioKomplek = document.getElementById('tipe_komplek');
    const radioKamar = document.getElementById('tipe_kamar');
    const divKomplek = document.getElementById('div_select_komplek');
    const divKamar = document.getElementById('div_select_kamar');
    const selectKomplek = document.getElementById('select_komplek');
    const selectKamar = document.getElementById('select_kamar');

    function updateVisibility() {
        if (radioKomplek.checked) {
            divKomplek.style.display = 'block';
            divKamar.style.display = 'none';
            if (selectKomplek) selectKomplek.setAttribute('name', 'nilai_filter');
            if (selectKamar) selectKamar.setAttribute('name', 'nilai_filter_kamar');
        } else if (radioKamar.checked) {
            divKomplek.style.display = 'none';
            divKamar.style.display = 'block';
            if (selectKomplek) selectKomplek.setAttribute('name', 'nilai_filter_komplek');
            if (selectKamar) selectKamar.setAttribute('name', 'nilai_filter');
        } else {
            divKomplek.style.display = 'none';
            divKamar.style.display = 'none';
        }
    }

    document.querySelectorAll('input[name="tipe_alokasi"]').forEach(r => {
        r.addEventListener('change', updateVisibility);
    });

    updateVisibility();
});
</script>
