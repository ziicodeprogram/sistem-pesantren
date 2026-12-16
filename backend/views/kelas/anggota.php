<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\ArrayHelper;
use common\models\Santri;
use common\models\Kelas;           
use common\models\UnitPendidikan;  
use yii\widgets\ActiveForm;
use yii\grid\GridView;
use yii\grid\ActionColumn;

/** @var yii\web\View $this */
/** @var mixed $modelAnggota */
/** @var yii\data\ActiveDataProvider $dataProvider */

// ========================================================
// 1. KUNCI MUTLAK: AMBIL ID KELAS DARI MODEL ANGGOTA
// ========================================================
$kelasId = $modelAnggota->kelas_id;
$kelasAktif = Kelas::findOne($kelasId);
$unitIdKelas = $kelasAktif ? $kelasAktif->unit_id : 0;

// ========================================================
// 2. LOGIKA "SAPU JAGAT" DINAMIS (ANTI SALAH NAMA KELAS)
// ========================================================
// Kita pakai $modelAnggota::find() secara langsung. 
// Cara ini akan mendeteksi otomatis apa pun nama kelas modelnya di backend.
$santriSudahMasuk = $modelAnggota::find()
    ->select('santri_id')
    ->where(['kelas_id' => $kelasId])
    ->column();

// Kueri Dasar: Ambil SEMUA santri yang masih aktif
$querySantri = Santri::find()->where(['status_aktif' => 1]);

// HILANGKAN santri yang sudah ada di kelas ini dari dropdown agar tidak ganda
if (!empty($santriSudahMasuk)) {
    $querySantri->andWhere(['not in', 'id', $santriSudahMasuk]);
}

// ========================================================
// 3. BUKA GERBANG UNTUK MADIN
// ========================================================
$unitObj = UnitPendidikan::findOne($unitIdKelas);
$namaUnit = $unitObj ? strtolower($unitObj->nama_unit) : '';
$isMadin = ($unitIdKelas == 3 || strpos($namaUnit, 'madin') !== false || strpos($namaUnit, 'pesantren') !== false);

if ($isMadin) {
    // JIKA KELAS MADIN: Buka lintas unit, tapi jangan tampilkan yang sudah terdaftar di kelas Madin lain
    $santriMadinLain = $modelAnggota::find()
        ->joinWith('kelas')
        ->where(['kelas.unit_id' => 3])
        ->andWhere(['!=', 'kelas_id', $kelasId])
        ->select('santri_id')
        ->column();
    if (!empty($santriMadinLain)) {
        $querySantri->andWhere(['not in', 'santri.id', $santriMadinLain]);
    }
} else {
    // JIKA KELAS FORMAL (MTs / MA): Kunci sesuai unitnya
    if ($unitIdKelas > 0) {
        $querySantri->andWhere(['santri.unit_id' => $unitIdKelas]);
    }
    
    // Jangan tampilkan santri yang SUDAH memiliki rombel formal lain di kelas_santri
    $santriFormalLain = $modelAnggota::find()
        ->joinWith('kelas')
        ->where(['!=', 'kelas.unit_id', 3])
        ->andWhere(['!=', 'kelas_id', $kelasId])
        ->select('santri_id')
        ->column();
    if (!empty($santriFormalLain)) {
        $querySantri->andWhere(['not in', 'santri.id', $santriFormalLain]);
    }
}

// Ambil list santri lengkap untuk live search
$calonSantri = $querySantri->with(['unit', 'kelas'])->orderBy(['nama_lengkap' => SORT_ASC])->all();

// Rakit data untuk Dropdown
$dataSantri = ArrayHelper::map($calonSantri, 'id', function($santri) {
    $namaAsal = $santri->unit ? $santri->unit->nama_unit : 'Tanpa Unit';
    $namaKelas = $santri->kelas ? ' [' . $santri->kelas->nama_kelas . ']' : '';
    return $santri->nis . ' - ' . $santri->nama_lengkap . $namaKelas . ' (' . $namaAsal . ')';
});
// ========================================================
?>

<div class="kelas-anggota">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
                <i class="fas fa-users text-primary mr-2"></i><?= Html::encode($this->title) ?>
            </h3>
            <small class="text-muted">Kelas: <b><?= Html::encode($kelasAktif->nama_kelas ?? '-') ?></b> • Lembaga: <b><?= Html::encode($namaUnit ?: 'Umum') ?></b></small>
        </div>
        <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali ke Kelas', ['index'], ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold shadow-sm px-3']) ?>
    </div>

    <div class="row">
        <!-- KOLOM KIRI: FITUR PENCARIAN & SELEKSI SANTRI -->
        <div class="col-md-5">
            <div class="card card-outline card-success shadow-sm mb-4" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="card-title m-0 font-weight-bold text-success" style="font-size: 16px;">
                            <i class="fas fa-user-plus mr-1"></i> Masukkan Santri ke Kelas
                        </h4>
                        <span class="badge badge-success px-2 py-1"><?= count($calonSantri) ?> Santri Tersedia</span>
                    </div>
                </div>

                <div class="card-body p-3">
                    <!-- Nav Tabs: Pilihan Mode -->
                    <ul class="nav nav-pills mb-3 border-bottom pb-2" id="santriModeTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active py-1 px-3 font-weight-bold small" id="mode-search-tab" data-toggle="pill" href="#mode-search" role="tab">
                                <i class="fas fa-search mr-1"></i> Pencarian & Checklist (Massal)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link py-1 px-3 font-weight-bold small text-muted" id="mode-dropdown-tab" data-toggle="pill" href="#mode-dropdown" role="tab">
                                <i class="fas fa-list mr-1"></i> Dropdown Tunggal
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content" id="santriModeContent">
                        <!-- TAB 1: LIVE SEARCH & CHECKLIST -->
                        <div class="tab-pane fade show active" id="mode-search" role="tabpanel">
                            <?php $formBatch = ActiveForm::begin(['options' => ['id' => 'form-batch-santri']]); ?>
                            
                            <!-- Search Bar Santri -->
                            <div class="input-group mb-2">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="live-search-input" class="form-control border-left-0" placeholder="Ketik nama santri atau NIS..." autocomplete="off">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="btn-clear-search" title="Bersihkan Pencarian">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Tombol Kontrol Cepat -->
                            <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                                <div>
                                    <button type="button" class="btn btn-xs btn-outline-primary mr-1" id="btn-select-all">
                                        <i class="fas fa-check-double mr-1"></i> Pilih Semua
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" id="btn-deselect-all">
                                        Batal Semua
                                    </button>
                                </div>
                                <span class="badge badge-light border text-muted" id="count-selected-badge">
                                    <span id="selected-count">0</span> Terpilih
                                </span>
                            </div>

                            <!-- Kotak Daftar Calon Santri (Scrollable) -->
                            <div class="border rounded p-2 mb-3 bg-light" id="santri-checklist-box" style="max-height: 330px; overflow-y: auto;">
                                <?php if (empty($calonSantri)): ?>
                                    <div class="text-center text-muted font-italic py-4">
                                        <i class="fas fa-info-circle fa-2x mb-2 d-block text-secondary"></i>
                                        Semua santri yang memenuhi syarat sudah masuk ke dalam rombel kelas ini.
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($calonSantri as $cs): ?>
                                        <?php 
                                        $strSearch = strtolower($cs->nis . ' ' . $cs->nama_lengkap . ' ' . ($cs->unit->nama_unit ?? ''));
                                        ?>
                                        <div class="santri-item-row p-2 bg-white rounded border mb-1 d-flex align-items-center" data-search="<?= Html::encode($strSearch) ?>" style="cursor: pointer;">
                                            <input type="checkbox" name="santri_ids[]" value="<?= $cs->id ?>" class="chk-santri mr-2" id="chk-s-<?= $cs->id ?>" style="cursor: pointer; width: 18px; height: 18px;">
                                            <label for="chk-s-<?= $cs->id ?>" class="mb-0 flex-grow-1" style="cursor: pointer; font-size: 13px;">
                                                <div class="font-weight-bold text-dark mb-0"><?= Html::encode($cs->nama_lengkap) ?></div>
                                                <small class="text-muted">
                                                    <span class="badge badge-light border text-secondary mr-1"><?= Html::encode($cs->nis) ?></span>
                                                    <?= Html::encode($cs->unit->nama_unit ?? 'Lembaga') ?>
                                                    <?= $cs->kelas ? ' • Kls: ' . Html::encode($cs->kelas->nama_kelas) : '' ?>
                                                </small>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="text-center text-muted py-3 font-italic" id="empty-search-alert" style="display: none;">
                                        Santri tidak ditemukan dengan kata kunci tersebut.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($calonSantri)): ?>
                            <button type="submit" class="btn btn-success btn-block font-weight-bold shadow-sm rounded-pill py-2" id="btn-submit-batch">
                                <i class="fas fa-plus-circle mr-1"></i> Masukkan Santri Terpilih (<span class="submit-count">0</span>)
                            </button>
                            <?php endif; ?>

                            <?php ActiveForm::end(); ?>
                        </div>

                        <!-- TAB 2: DROPDOWN TUNGGAL -->
                        <div class="tab-pane fade" id="mode-dropdown" role="tabpanel">
                            <?php $formSingle = ActiveForm::begin(); ?>
                            <?= $formSingle->field($modelAnggota, 'kelas_id')->hiddenInput()->label(false) ?>

                            <?= $formSingle->field($modelAnggota, 'santri_id')->dropDownList($dataSantri, [
                                'prompt' => '-- Pilih Santri Tunggal --',
                                'class' => 'form-control select2'
                            ])->label('Pilih Santri') ?>

                            <div class="form-group mt-3">
                                <?= Html::submitButton('<i class="fas fa-plus mr-1"></i> Tambahkan ke Kelas', ['class' => 'btn btn-primary btn-block font-weight-bold shadow-sm rounded-pill py-2']) ?>
                            </div>
                            <?php ActiveForm::end(); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: DAFTAR SANTRI YANG SUDAH TERDAFTAR DI KELAS -->
        <div class="col-md-7">
            <div class="card card-outline card-primary shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h4 class="card-title m-0 font-weight-bold text-primary" style="font-size: 16px;">
                        <i class="fas fa-clipboard-list mr-1"></i> Daftar Santri di Kelas Ini
                    </h4>
                    <!-- Pencarian Santri yang sudah masuk kelas -->
                    <div style="max-width: 250px;">
                        <input type="text" id="search-anggota-kelas" class="form-control form-control-sm rounded-pill" placeholder="🔍 Cari nama / NIS di kelas...">
                    </div>
                </div>
                <div class="card-body p-0 table-responsive">
                    <?= GridView::widget([
                        'dataProvider' => $dataProvider,
                        'summary' => "<div class='p-2 text-muted small border-bottom'>Menampilkan {begin} - {end} dari {totalCount} santri terdaftar</div>",
                        'tableOptions' => ['class' => 'table table-striped table-hover align-middle m-0', 'id' => 'table-anggota-kelas'],
                        'columns' => [
                            ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 5%;']],
                            
                            [
                                'label' => 'NIS',
                                'value' => function($model) { return $model->santri ? $model->santri->nis : '-'; },
                                'contentOptions' => ['class' => 'align-middle font-weight-bold', 'style' => 'width: 20%; color: #4e73df;'],
                            ],
                            [
                                'label' => 'Nama Lengkap Santri',
                                'format' => 'raw',
                                'value' => function($model) { 
                                    return $model->santri ? '<div class="text-dark font-weight-bold">' . Html::encode($model->santri->nama_lengkap) . '</div>' : '-'; 
                                },
                                'contentOptions' => ['class' => 'align-middle'],
                            ],
                            [
                                'label' => 'Tgl Masuk',
                                'value' => function($model) { return !empty($model->tanggal_masuk) ? date('d M Y', strtotime($model->tanggal_masuk)) : '-'; },
                                'contentOptions' => ['class' => 'align-middle text-muted small', 'style' => 'width: 18%;'],
                            ],
                            [
                                'class' => 'yii\grid\ActionColumn',
                                'header' => 'Aksi',
                                'template' => '{delete}',
                                'buttons' => [
                                    'delete' => function($url, $model) {
                                        return Html::a('<i class="fas fa-trash-alt mr-1"></i> Keluarkan', ['hapus-anggota', 'id' => $model->id], [
                                            'class' => 'btn btn-xs btn-outline-danger font-weight-bold rounded-pill px-2 py-1',
                                            'data-confirm' => 'Yakin ingin mengeluarkan santri ini dari kelas?',
                                            'data-method' => 'post',
                                        ]);
                                    }
                                ],
                                'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 15%;'],
                            ],
                        ],
                    ]); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JAVASCRIPT LIVE FILTERING & CHECKLIST LOGIC -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    var searchInput = document.getElementById('live-search-input');
    var clearBtn = document.getElementById('btn-clear-search');
    var rows = document.querySelectorAll('.santri-item-row');
    var emptyAlert = document.getElementById('empty-search-alert');
    var selectAllBtn = document.getElementById('btn-select-all');
    var deselectAllBtn = document.getElementById('btn-deselect-all');
    var selectedCountElem = document.getElementById('selected-count');
    var submitCountElems = document.querySelectorAll('.submit-count');
    var submitBtn = document.getElementById('btn-submit-batch');

    function updateSelectedCount() {
        var checked = document.querySelectorAll('.chk-santri:checked').length;
        if (selectedCountElem) selectedCountElem.textContent = checked;
        submitCountElems.forEach(function(el) { el.textContent = checked; });
        if (submitBtn) {
            submitBtn.disabled = (checked === 0);
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            var visibleCount = 0;
            rows.forEach(function(row) {
                var s = row.getAttribute('data-search') || '';
                if (q === '' || s.indexOf(q) !== -1) {
                    row.style.display = 'flex';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            if (emptyAlert) {
                emptyAlert.style.display = (visibleCount === 0 && rows.length > 0) ? 'block' : 'none';
            }
        });
    }

    if (clearBtn && searchInput) {
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            rows.forEach(function(row) { row.style.display = 'flex'; });
            if (emptyAlert) emptyAlert.style.display = 'none';
            searchInput.focus();
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function() {
            rows.forEach(function(row) {
                if (row.style.display !== 'none') {
                    var chk = row.querySelector('.chk-santri');
                    if (chk) chk.checked = true;
                }
            });
            updateSelectedCount();
        });
    }

    if (deselectAllBtn) {
        deselectAllBtn.addEventListener('click', function() {
            document.querySelectorAll('.chk-santri').forEach(function(chk) {
                chk.checked = false;
            });
            updateSelectedCount();
        });
    }

    document.querySelectorAll('.chk-santri').forEach(function(chk) {
        chk.addEventListener('change', updateSelectedCount);
    });

    updateSelectedCount();

    // 🌟 PENCARIAN ANGGOTA KELAS YANG SUDAH TERDAFTAR (TABEL KANAN)
    var searchEnrolled = document.getElementById('search-anggota-kelas');
    if (searchEnrolled) {
        searchEnrolled.addEventListener('input', function() {
            var term = this.value.toLowerCase().trim();
            var trs = document.querySelectorAll('#table-anggota-kelas tbody tr');
            trs.forEach(function(tr) {
                var text = tr.textContent.toLowerCase();
                if (term === '' || text.indexOf(term) !== -1) {
                    tr.style.display = '';
                } else {
                    tr.style.display = 'none';
                }
            });
        });
    }
});
</script>