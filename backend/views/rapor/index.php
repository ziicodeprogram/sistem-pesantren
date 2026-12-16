<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

$this->title = 'Pusat Cetak & Manajemen Rapor';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================================
// ⚙️ KONFIGURASI HAK AKSES BERDASARKAN USER LOGIN
// =========================================================================
$user = Yii::$app->user->identity;
$userRole = strtolower(trim($user->role ?? ''));
$userUnitId = $user->unit_id ?? null;

$isSuperadmin = ($user->id == 1 || in_array($userRole, ['1', 'superadmin', 'administrator', 'admin']));

$isMadin = false;
if ($userUnitId == 3 || strpos($userRole, 'admin_3') !== false || strpos($userRole, 'madin') !== false || strpos($userRole, 'pondok') !== false) {
    $isMadin = true;
}

$canCetakFormal = false;
$canCetakMadin  = false;

if ($isSuperadmin) {
    $canCetakFormal = true;
    $canCetakMadin  = true;
} elseif ($isMadin) {
    $canCetakMadin = true;
} else {
    $canCetakFormal = true;
}

$filterParams = $filterParams ?? [];
$q = $filterParams['q'] ?? '';
$filterKelasId = $filterParams['kelas_id'] ?? '';
$filterKelasMadinId = $filterParams['kelas_madin_id'] ?? '';
$filterAngkatan = $filterParams['angkatan'] ?? '';
$filterStatusTipe = $filterParams['status_tipe'] ?? '';
?>

<div class="rapor-index mb-5">
    
    <!-- 🌟 HERO / ACTION HEADER BAR (Royal Emerald & Amber Theme - 100% Kontras Tinggi) -->
    <div class="card mb-4" style="background: linear-gradient(135deg, #022c19 0%, #047857 55%, #065430 100%) !important; border-radius: 14px; border: 1px solid rgba(16, 185, 129, 0.35); box-shadow: 0 10px 30px rgba(2, 44, 25, 0.28) !important; overflow: hidden;">
        <div class="card-body p-4">
            <div class="row align-items-center">
                <div class="col-lg-7 col-md-12 mb-3 mb-lg-0">
                    <div class="d-flex align-items-center mb-2">
                        <span class="d-inline-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px; background: rgba(245, 158, 11, 0.22); border: 1.5px solid #fbbf24; border-radius: 12px; color: #fbbf24; font-size: 1.5rem; flex-shrink: 0; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.25);">
                            <i class="fas fa-print"></i>
                        </span>
                        <div>
                            <h3 class="m-0" style="color: #ffffff !important; font-weight: 800; font-size: 1.55rem; letter-spacing: -0.3px; text-shadow: 0 2px 5px rgba(0,0,0,0.4);">
                                Pusat Cetak &amp; Manajemen Rapor
                            </h3>
                            <span class="badge" style="background: rgba(251, 191, 36, 0.25); color: #fde68a; border: 1px solid rgba(251, 191, 36, 0.4); font-size: 0.75rem; font-weight: 600; padding: 3px 8px; margin-top: 3px; display: inline-block;">
                                <i class="fas fa-check-circle me-1"></i> Rapor Terpadu Formal &amp; Madin
                            </span>
                        </div>
                    </div>
                    <p class="mb-0 mt-2" style="color: #f1f5f9 !important; font-size: 0.95rem; font-weight: 400; line-height: 1.55; text-shadow: 0 1px 2px rgba(0,0,0,0.3); padding-left: 60px;">
                        Cetak rapor formal &amp; madin secara presisi. Santri mukim/sekolah memiliki 2 rapor, santri hanya mondok tanpa rapor sekolah, dan santri hanya sekolah tanpa rapor madin.
                    </p>
                </div>

                <div class="col-lg-5 col-md-12 text-lg-end text-start mt-2 mt-lg-0">
                    <div class="d-inline-flex flex-wrap gap-2 justify-content-lg-end">
                        <!-- Tombol Cetak Masal -->
                        <button type="button" class="btn btn-warning btn-lg font-weight-bold shadow" id="btnOpenModalMasal" data-bs-toggle="modal" data-bs-target="#modalCetakMasal" data-toggle="modal" data-target="#modalCetakMasal" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important; color: #ffffff !important; border: 1px solid #fbbf24 !important; font-weight: 700 !important; border-radius: 10px; padding: 10px 22px; font-size: 0.95rem; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4) !important;">
                            <i class="fas fa-copy me-2"></i> Cetak Rapor Masal
                        </button>

                        <!-- Tombol Cetak Terpilih -->
                        <button type="button" class="btn btn-lg font-weight-bold shadow-sm" id="btnCetakTerpilih" data-bs-toggle="modal" data-bs-target="#modalCetakTerpilih" data-toggle="modal" data-target="#modalCetakTerpilih" style="background: rgba(255, 255, 255, 0.16); color: #ffffff !important; border: 1px solid rgba(255, 255, 255, 0.38); font-weight: 700 !important; border-radius: 10px; padding: 10px 20px; font-size: 0.95rem; transition: all 0.25s; cursor: pointer;">
                            <i class="fas fa-check-square me-2"></i> Cetak Terpilih (<span id="countSelectedBadge" class="badge bg-light text-dark px-2 py-1 ms-1">0</span>)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🔍 FILTER DATA PENCARIAN -->
    <div class="card card-outline card-primary shadow-sm mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold text-dark m-0" style="font-size: 1.05rem;">
                <i class="fas fa-filter text-primary me-2"></i> Filter &amp; Pencarian Santri
            </h5>
            <div>
                <a href="<?= Url::to(['/rapor/index']) ?>" class="btn btn-outline-secondary btn-sm me-1 font-weight-bold">
                    <i class="fas fa-undo me-1"></i> Reset
                </a>
            </div>
        </div>
        <div class="card-body bg-light" style="border-radius: 0 0 12px 12px;">
            <form method="GET" action="<?= Url::to(['/rapor/index']) ?>">
                <input type="hidden" name="r" value="rapor/index">
                <div class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <label class="font-weight-bold small text-muted mb-1">Cari Nama / NIS</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="q" class="form-control" placeholder="Nama / NIS..." value="<?= Html::encode($q) ?>">
                        </div>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="font-weight-bold small text-muted mb-1">Status Santri</label>
                        <select name="status_tipe" class="form-select">
                            <option value="">-- Semua Status Santri --</option>
                            <option value="sekolah_mondok" <?= $filterStatusTipe === 'sekolah_mondok' ? 'selected' : '' ?>>Sekolah &amp; Mondok (2 Rapor)</option>
                            <option value="hanya_mondok" <?= $filterStatusTipe === 'hanya_mondok' ? 'selected' : '' ?>>Hanya Mondok (Rapor Madin Saja)</option>
                            <option value="hanya_sekolah" <?= $filterStatusTipe === 'hanya_sekolah' ? 'selected' : '' ?>>Hanya Sekolah (Rapor Formal Saja)</option>
                        </select>
                    </div>

                    <?php if ($canCetakFormal): ?>
                    <div class="col-md-2 col-sm-6">
                        <label class="font-weight-bold small text-muted mb-1">Kelas Formal</label>
                        <select name="kelas_id" class="form-select">
                            <option value="">-- Semua Kelas Formal --</option>
                            <?php foreach ($listKelasFormal as $idK => $namaK): ?>
                                <option value="<?= $idK ?>" <?= (string)$filterKelasId === (string)$idK ? 'selected' : '' ?>><?= Html::encode($namaK) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <?php if ($canCetakMadin): ?>
                    <div class="col-md-2 col-sm-6">
                        <label class="font-weight-bold small text-muted mb-1">Kelas Madin</label>
                        <select name="kelas_madin_id" class="form-select">
                            <option value="">-- Semua Kelas Madin --</option>
                            <?php foreach ($listKelasMadin as $idKm => $namaKm): ?>
                                <option value="<?= $idKm ?>" <?= (string)$filterKelasMadinId === (string)$idKm ? 'selected' : '' ?>><?= Html::encode($namaKm) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-2 col-sm-6">
                        <label class="font-weight-bold small text-muted mb-1">Angkatan Masuk</label>
                        <select name="angkatan" class="form-select">
                            <option value="">-- Semua Angkatan --</option>
                            <?php foreach ($listAngkatan as $thn): ?>
                                <option value="<?= $thn ?>" <?= (string)$filterAngkatan === (string)$thn ? 'selected' : '' ?>><?= Html::encode($thn) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end align-items-center mt-3 pt-2 border-top">
                    <a href="<?= Url::to(['/rapor/index']) ?>" class="btn btn-outline-secondary btn-sm me-2 font-weight-bold">
                        <i class="fas fa-undo me-1"></i> Reset
                    </a>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-4">
                        <i class="fas fa-filter me-1"></i> Terapkan Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 🗄️ TABEL DATA -->
    <div class="card card-outline card-primary shadow-sm" style="border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold text-dark m-0">
                <i class="fas fa-list-ul text-primary me-2"></i> Daftar Santri &amp; Opsi Cetak Rapor
            </h5>
            <div>
                <span class="badge bg-primary px-3 py-2 font-weight-bold" style="font-size: 0.85rem;">
                    Total: <?= $dataProvider->getTotalCount() ?> Santri
                </span>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => null, 
                'layout' => "{items}\n<div class='p-3 d-flex justify-content-between align-items-center bg-light border-top'><div class='text-muted small'>{summary}</div><div>{pager}</div></div>",
                'tableOptions' => ['class' => 'table table-hover align-middle bg-white m-0 text-sm', 'id' => 'table-rapor-santri'],
                'columns' => [
                    // --- 0. Kolom Checkbox Masal ---
                    [
                        'class' => 'yii\grid\CheckboxColumn',
                        'name' => 'selection[]',
                        'headerOptions' => ['class' => 'text-center bg-light', 'style' => 'width: 40px;'],
                        'contentOptions' => ['class' => 'text-center align-middle bg-light'],
                        'checkboxOptions' => function($model) {
                            return [
                                'value' => $model->id,
                                'class' => 'santri-checkbox-item',
                                'data-id' => $model->id,
                            ];
                        },
                    ],

                    // --- 1. Kolom No ---
                    [
                        'class' => 'yii\grid\SerialColumn', 
                        'contentOptions' => ['class' => 'text-center align-middle font-weight-bold text-muted bg-light', 'style' => 'width: 40px;'],
                        'headerOptions' => ['class' => 'text-center bg-light', 'style' => 'width: 40px;']
                    ],
                    
                    // --- 2. Kolom Identitas Santri ---
                    [
                        'attribute' => 'nama_lengkap',
                        'label' => 'Identitas Santri',
                        'format' => 'raw',
                        'headerOptions' => ['class' => 'bg-light text-dark'],
                        'value' => function($model) {
                            $isHanyaMondok = empty($model->unit_id) || empty($model->kelas_id) || (isset($model->status_santri) && strtolower(trim($model->status_santri)) === 'hanya mondok');
                            $isHanyaSekolah = (isset($model->status_mukim) && strtolower(trim($model->status_mukim)) === 'non-mukim') || empty($model->kelas_madin_id) || (isset($model->status_santri) && strtolower(trim($model->status_santri)) === 'hanya sekolah');

                            if ($isHanyaMondok) {
                                $badgeStatus = "<span class='badge bg-warning text-dark px-2 py-1 ms-1 font-weight-bold' style='font-size: 0.72rem;'><i class='fas fa-mosque me-1'></i>Hanya Mondok</span>";
                            } elseif ($isHanyaSekolah) {
                                $badgeStatus = "<span class='badge bg-info text-white px-2 py-1 ms-1 font-weight-bold' style='font-size: 0.72rem;'><i class='fas fa-school me-1'></i>Hanya Sekolah (Laju)</span>";
                            } else {
                                $badgeStatus = "<span class='badge bg-success text-white px-2 py-1 ms-1 font-weight-bold' style='font-size: 0.72rem;'><i class='fas fa-check-circle me-1'></i>Sekolah &amp; Mondok</span>";
                            }

                            $kelasFormal = $model->kelas ? Html::encode($model->kelas->nama_kelas) : '<span class="text-muted font-italic">-</span>';
                            $kelasMadin = $model->kelasMadin ? Html::encode($model->kelasMadin->nama_kelas) : '<span class="text-muted font-italic">-</span>';
                            
                            return "
                            <div class='d-flex align-items-center py-1'>
                                <div class='me-3 text-secondary' style='font-size: 1.8rem; opacity: 0.25;'><i class='fas fa-user-graduate'></i></div>
                                <div>
                                    <div class='font-weight-bold text-dark' style='font-size: 1.05rem; line-height: 1.25;'>
                                        ".Html::encode($model->nama_lengkap)." {$badgeStatus}
                                    </div>
                                    <div class='text-muted mt-1 small'>
                                        <span class='badge bg-light text-dark border me-1'><i class='fas fa-id-badge me-1 text-secondary'></i> NIS: {$model->nis}</span>
                                        <span class='badge bg-light text-primary border border-primary me-1' title='Kelas Formal'><i class='fas fa-graduation-cap me-1'></i> Formal: {$kelasFormal}</span>
                                        <span class='badge bg-light text-success border border-success' title='Kelas Madin'><i class='fas fa-book-reader me-1'></i> Madin: {$kelasMadin}</span>
                                    </div>
                                </div>
                            </div>";
                        },
                        'contentOptions' => ['class' => 'align-middle', 'style' => 'width: 28%; border-right: 2px solid #f4f6f9;'],
                    ],

                    // ========================================================================
                    // BLOK SEKOLAH FORMAL
                    // ========================================================================
                    [
                        'label' => 'Dok. Awal Sekolah',
                        'format' => 'raw',
                        'visible' => $canCetakFormal,
                        'headerOptions' => ['class' => 'text-center text-primary', 'style' => 'background-color: #e6f2ff; width: 13%;'],
                        'value' => function($model) {
                            $isHanyaMondok = empty($model->unit_id) || empty($model->kelas_id) || (isset($model->status_santri) && strtolower(trim($model->status_santri)) === 'hanya mondok');
                            if ($isHanyaMondok) {
                                return "<div class='text-center'><span class='badge bg-light border text-muted py-2 px-2' style='font-size: 0.75rem;'><i class='fas fa-ban text-danger me-1'></i> Hanya Mondok</span></div>";
                            }
                            
                            $btnSampul = Html::a('<i class="fas fa-book me-1"></i>Sampul', ['/rapor/cetak', 'id' => $model->id, 'dokumen' => 'sampul', 'jenis' => 'formal'], ['class' => 'btn btn-sm btn-outline-primary font-weight-bold', 'style' => 'width: 50%;', 'target' => '_blank', 'title' => 'Cetak Sampul Formal']);
                            $btnIdentitas = Html::a('<i class="fas fa-id-card me-1"></i>Identitas', ['/rapor/cetak', 'id' => $model->id, 'dokumen' => 'identitas', 'jenis' => 'formal'], ['class' => 'btn btn-sm btn-primary font-weight-bold', 'style' => 'width: 50%;', 'target' => '_blank', 'title' => 'Cetak Identitas Formal']);
                            return "<div class='btn-group w-100 shadow-sm' style='border-radius: 6px;'>{$btnSampul}{$btnIdentitas}</div>";
                        },
                        'contentOptions' => ['class' => 'align-middle p-2'],
                    ],
                    [
                        'label' => 'Rapor Sekolah',
                        'format' => 'raw',
                        'visible' => $canCetakFormal,
                        'headerOptions' => ['class' => 'text-center text-primary', 'style' => 'background-color: #e6f2ff; border-right: 2px solid #dee2e6; width: 13%;'],
                        'value' => function($model) {
                            $isHanyaMondok = empty($model->unit_id) || empty($model->kelas_id) || (isset($model->status_santri) && strtolower(trim($model->status_santri)) === 'hanya mondok');
                            if ($isHanyaMondok) {
                                return "<div class='text-center'><span class='badge bg-light border text-muted py-2 px-2' style='font-size: 0.75rem;'><i class='fas fa-ban text-danger me-1'></i> Hanya Mondok</span></div>";
                            }
                            
                            $btnGanjil = Html::a('Ganjil', ['/rapor/cetak', 'id' => $model->id, 'dokumen' => 'rapor', 'kelas_id' => $model->kelas_id, 'smt' => 'Ganjil', 'jenis' => 'formal'], ['class' => 'btn btn-sm btn-outline-info font-weight-bold', 'style' => 'width: 50%;', 'target' => '_blank', 'title' => 'Cetak Nilai Semester Ganjil']);
                            $btnGenap = Html::a('Genap', ['/rapor/cetak', 'id' => $model->id, 'dokumen' => 'rapor', 'kelas_id' => $model->kelas_id, 'smt' => 'Genap', 'jenis' => 'formal'], ['class' => 'btn btn-sm btn-info font-weight-bold', 'style' => 'width: 50%;', 'target' => '_blank', 'title' => 'Cetak Nilai Semester Genap']);
                            return "<div class='btn-group w-100 shadow-sm' style='border-radius: 6px;'>{$btnGanjil}{$btnGenap}</div>";
                        },
                        'contentOptions' => ['class' => 'align-middle p-2', 'style' => 'border-right: 2px solid #f4f6f9;'],
                    ],

                    // ========================================================================
                    // BLOK MADIN
                    // ========================================================================
                    [
                        'label' => 'Dok. Awal Madin',
                        'format' => 'raw',
                        'visible' => $canCetakMadin,
                        'headerOptions' => ['class' => 'text-center text-success', 'style' => 'background-color: #e6ffe6; width: 13%;'],
                        'value' => function($model) {
                            $isHanyaSekolah = (isset($model->status_mukim) && strtolower(trim($model->status_mukim)) === 'non-mukim') || empty($model->kelas_madin_id) || (isset($model->status_santri) && strtolower(trim($model->status_santri)) === 'hanya sekolah');
                            if ($isHanyaSekolah) {
                                return "<div class='text-center'><span class='badge bg-light border text-muted py-2 px-2' style='font-size: 0.75rem;'><i class='fas fa-ban text-danger me-1'></i> Hanya Sekolah</span></div>";
                            }
                            
                            $btnSampul = Html::a('<i class="fas fa-book me-1"></i>Sampul', ['/rapor/cetak', 'id' => $model->id, 'dokumen' => 'sampul', 'jenis' => 'madin'], ['class' => 'btn btn-sm btn-outline-success font-weight-bold', 'style' => 'width: 50%;', 'target' => '_blank', 'title' => 'Cetak Sampul Madin']);
                            $btnIdentitas = Html::a('<i class="fas fa-id-card me-1"></i>Identitas', ['/rapor/cetak', 'id' => $model->id, 'dokumen' => 'identitas', 'jenis' => 'madin'], ['class' => 'btn btn-sm btn-success font-weight-bold text-white', 'style' => 'width: 50%;', 'target' => '_blank', 'title' => 'Cetak Identitas Madin']);
                            return "<div class='btn-group w-100 shadow-sm' style='border-radius: 6px;'>{$btnSampul}{$btnIdentitas}</div>";
                        },
                        'contentOptions' => ['class' => 'align-middle p-2'],
                    ],
                    [
                        'label' => 'Rapor Madin',
                        'format' => 'raw',
                        'visible' => $canCetakMadin,
                        'headerOptions' => ['class' => 'text-center text-success', 'style' => 'background-color: #e6ffe6; border-right: 2px solid #dee2e6; width: 13%;'],
                        'value' => function($model) {
                            $isHanyaSekolah = (isset($model->status_mukim) && strtolower(trim($model->status_mukim)) === 'non-mukim') || empty($model->kelas_madin_id) || (isset($model->status_santri) && strtolower(trim($model->status_santri)) === 'hanya sekolah');
                            if ($isHanyaSekolah) {
                                return "<div class='text-center'><span class='badge bg-light border text-muted py-2 px-2' style='font-size: 0.75rem;'><i class='fas fa-ban text-danger me-1'></i> Hanya Sekolah</span></div>";
                            }
                            
                            $btnGanjil = Html::a('Ganjil', ['/rapor/cetak', 'id' => $model->id, 'dokumen' => 'rapor', 'smt' => 'Ganjil', 'jenis' => 'madin'], ['class' => 'btn btn-sm btn-outline-dark font-weight-bold text-success', 'style' => 'width: 50%; border-color: #28a745;', 'target' => '_blank', 'title' => 'Cetak Rapor Madin Semester Ganjil']);
                            $btnGenap = Html::a('Genap', ['/rapor/cetak', 'id' => $model->id, 'dokumen' => 'rapor', 'smt' => 'Genap', 'jenis' => 'madin'], ['class' => 'btn btn-sm btn-dark font-weight-bold', 'style' => 'width: 50%; background-color: #28a745; border-color: #28a745;', 'target' => '_blank', 'title' => 'Cetak Rapor Madin Semester Genap']);
                            return "<div class='btn-group w-100 shadow-sm' style='border-radius: 6px;'>{$btnGanjil}{$btnGenap}</div>";
                        },
                        'contentOptions' => ['class' => 'align-middle p-2', 'style' => 'border-right: 2px solid #f4f6f9;'],
                    ],

                    // ========================================================================
                    // STATUS NAIK KELAS (SWITCH BOOTSTRAP 5)
                    // ========================================================================
                    [
                        'label' => 'Naik Kelas?',
                        'format' => 'raw',
                        'headerOptions' => ['class' => 'text-center bg-light', 'style' => 'width: 90px;'],
                        'value' => function($model) {
                            $checked = (isset($model->is_naik_kelas) && $model->is_naik_kelas == 1) ? 'checked' : '';
                            return '
                            <div class="form-check form-switch d-flex justify-content-center align-items-center m-0" style="transform: scale(1.2);">
                                <input type="checkbox" class="form-check-input toggle-naik" id="naik_'.$model->id.'" data-id="'.$model->id.'" '.$checked.' role="switch" style="cursor:pointer;">
                            </div>';
                        },
                        'contentOptions' => ['class' => 'align-middle bg-light text-center', 'style' => 'width: 90px;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 🖨️ MODAL CETAK MASAL (PER KELAS ATAU PER ANGKATAN) -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalCetakMasal" tabindex="-1" aria-labelledby="modalCetakMasalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg" style="border-radius: 14px; border: none; overflow: hidden;">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #022c19 0%, #047857 100%) !important;">
                <h5 class="modal-title font-weight-bold" id="modalCetakMasalLabel">
                    <i class="fas fa-print me-2 text-warning"></i> Cetak Rapor Masal (Batch Printing)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form method="GET" action="<?= Url::to(['/rapor/cetak-masal']) ?>" target="_blank" id="formCetakMasal">
                <input type="hidden" name="r" value="rapor/cetak-masal">
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 shadow-sm mb-4" style="background-color: #f0f9ff; border-left: 4px solid #0284c7 !important; color: #0369a1;">
                        <i class="fas fa-info-circle me-1"></i> <strong>Sistem Otomatis Presisi:</strong><br>
                        Saat mencetak <strong>Rapor Sekolah Formal</strong>, santri dengan status <em>Hanya Mondok</em> otomatis dilewati.<br>
                        Saat mencetak <strong>Rapor Madin Pesantren</strong>, santri dengan status <em>Hanya Sekolah (Non-Mukim)</em> otomatis dilewati.
                    </div>

                    <div class="row g-3">
                        <!-- 1. Pilihan Jenis Rapor -->
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold text-dark">
                                <i class="fas fa-graduation-cap text-primary me-1"></i> 1. Jenis Rapor
                            </label>
                            <select name="jenis" id="masal_jenis" class="form-select form-select-lg font-weight-bold" required>
                                <?php if ($canCetakFormal): ?>
                                    <option value="formal">Rapor Sekolah (Formal)</option>
                                <?php endif; ?>
                                <?php if ($canCetakMadin): ?>
                                    <option value="madin" <?= (!$canCetakFormal && $canCetakMadin) ? 'selected' : '' ?>>Rapor Madin (Pesantren)</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <!-- 2. Pilihan Dokumen -->
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold text-dark">
                                <i class="fas fa-file-alt text-success me-1"></i> 2. Dokumen yang Dicetak
                            </label>
                            <select name="dokumen" class="form-select form-select-lg font-weight-bold" required>
                                <option value="rapor">Lembar Nilai Rapor</option>
                                <option value="sampul">Sampul Depan (Cover)</option>
                                <option value="identitas">Lembar Identitas Santri</option>
                                <option value="semua">Semua Dokumen Lengkap (Sampul + Identitas + Rapor)</option>
                            </select>
                        </div>

                        <!-- 3. Pilihan Semester -->
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold text-dark">
                                <i class="fas fa-calendar-alt text-warning me-1"></i> 3. Semester
                            </label>
                            <select name="smt" class="form-select form-select-lg font-weight-bold">
                                <option value="Ganjil">Semester Ganjil</option>
                                <option value="Genap">Semester Genap</option>
                            </select>
                        </div>

                        <!-- 4. Metode Filter -->
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold text-dark">
                                <i class="fas fa-sliders-h text-info me-1"></i> 4. Metode Penyaringan
                            </label>
                            <select name="filter_type" id="masal_filter_type" class="form-select form-select-lg font-weight-bold" required>
                                <option value="kelas">Per Kelas</option>
                                <option value="angkatan">Per Angkatan (Tahun Masuk)</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded border mt-3">
                        <!-- Target: Kelas Formal -->
                        <div class="mb-0 target-filter-group" id="group_kelas_formal">
                            <label class="form-label font-weight-bold text-primary">
                                <i class="fas fa-chalkboard me-1"></i> Pilih Kelas Formal Target:
                            </label>
                            <select name="kelas_id_formal" id="select_kelas_formal" class="form-select form-select-lg">
                                <option value="">-- Semua Kelas Formal (Cetak Semua) --</option>
                                <?php foreach ($listKelasFormal as $idK => $namaK): ?>
                                    <option value="<?= $idK ?>"><?= Html::encode($namaK) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Target: Kelas Madin -->
                        <div class="mb-0 target-filter-group" id="group_kelas_madin" style="display: none;">
                            <label class="form-label font-weight-bold text-success">
                                <i class="fas fa-mosque me-1"></i> Pilih Kelas Madin Target:
                            </label>
                            <select name="kelas_id_madin" id="select_kelas_madin" class="form-select form-select-lg">
                                <option value="">-- Semua Kelas Madin (Cetak Semua) --</option>
                                <?php foreach ($listKelasMadin as $idKm => $namaKm): ?>
                                    <option value="<?= $idKm ?>"><?= Html::encode($namaKm) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Target: Angkatan -->
                        <div class="mb-0 target-filter-group" id="group_angkatan" style="display: none;">
                            <label class="form-label font-weight-bold text-dark">
                                <i class="fas fa-user-clock me-1"></i> Pilih Tahun Angkatan Masuk:
                            </label>
                            <select name="angkatan" id="select_angkatan" class="form-select form-select-lg">
                                <option value="">-- Semua Angkatan (Cetak Semua) --</option>
                                <?php foreach ($listAngkatan as $thn): ?>
                                    <option value="<?= $thn ?>">Angkatan <?= Html::encode($thn) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Hidden parameter kelas_id yang dikirim ke controller -->
                        <input type="hidden" name="kelas_id" id="hidden_masal_kelas_id" value="">
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary font-weight-bold px-4" data-bs-dismiss="modal" data-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary font-weight-bold px-4" id="btnSubmitCetakMasal">
                        <i class="fas fa-print me-2"></i> Buka &amp; Cetak Masal (Tab Baru)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 🖨️ MODAL CETAK SANTRI TERPILIH (CHECKBOX SELECTION) -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalCetakTerpilih" tabindex="-1" aria-labelledby="modalCetakTerpilihLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg" style="border-radius: 14px; border: none; overflow: hidden;">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #022c19 0%, #047857 100%) !important;">
                <h5 class="modal-title font-weight-bold" id="modalCetakTerpilihLabel">
                    <i class="fas fa-check-square me-2 text-warning"></i> Cetak Santri Terpilih
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form method="GET" action="<?= Url::to(['/rapor/cetak-masal']) ?>" target="_blank" id="formCetakTerpilih">
                <input type="hidden" name="r" value="rapor/cetak-masal">
                <input type="hidden" name="filter_type" value="selected">
                <input type="hidden" name="selected_ids" id="hidden_selected_ids" value="">

                <div class="modal-body p-4">
                    <div class="alert alert-success border-0 shadow-sm mb-4" style="background-color: #ecfdf5; border-left: 4px solid #10b981 !important; color: #065f46;">
                        <i class="fas fa-check-circle me-1"></i> Anda akan mencetak rapor untuk <strong><span id="modalSelectedCount">0</span> santri</strong> yang telah Anda centang pada tabel.
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold text-dark">Jenis Rapor:</label>
                        <select name="jenis" class="form-select form-select-lg font-weight-bold" required>
                            <?php if ($canCetakFormal): ?>
                                <option value="formal">Rapor Sekolah (Formal)</option>
                            <?php endif; ?>
                            <?php if ($canCetakMadin): ?>
                                <option value="madin" <?= (!$canCetakFormal && $canCetakMadin) ? 'selected' : '' ?>>Rapor Madin (Pesantren)</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold text-dark">Dokumen yang Dicetak:</label>
                        <select name="dokumen" class="form-select form-select-lg font-weight-bold" required>
                            <option value="rapor">Lembar Nilai Rapor</option>
                            <option value="sampul">Sampul Depan (Cover)</option>
                            <option value="identitas">Lembar Identitas Santri</option>
                            <option value="semua">Semua Dokumen (Sampul + Identitas + Rapor)</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label font-weight-bold text-dark">Semester:</label>
                        <select name="smt" class="form-select form-select-lg font-weight-bold">
                            <option value="Ganjil">Semester Ganjil</option>
                            <option value="Genap">Semester Genap</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary font-weight-bold px-4" data-bs-dismiss="modal" data-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-success font-weight-bold px-4" style="background: #10b981; border-color: #10b981;">
                        <i class="fas fa-print me-2"></i> Cetak Santri Terpilih (Tab Baru)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$urlSetNaikKelas = Url::to(['/rapor/set-naik-kelas']);
$js = <<<JS
// =========================================================================
// 0. HELPER MODAL BOOTSTRAP 5 & JQUERY BULLETPROOF
// =========================================================================
function showBsModal(modalId) {
    var el = document.getElementById(modalId);
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
        var modalInstance = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
        modalInstance.show();
    } else if (typeof $ !== 'undefined' && typeof $.fn.modal !== 'undefined') {
        $(el).modal('show');
    }
}

function hideBsModal(modalId) {
    var el = document.getElementById(modalId);
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
        var modalInstance = bootstrap.Modal.getInstance(el);
        if (modalInstance) modalInstance.hide();
    } else if (typeof $ !== 'undefined' && typeof $.fn.modal !== 'undefined') {
        $(el).modal('hide');
    }
}

// Handler klik tombol pembuka modal
$('#btnOpenModalMasal').on('click', function(e) {
    e.preventDefault();
    adjustMasalFilterDisplay();
    showBsModal('modalCetakMasal');
});

// Handler tombol tutup modal
$(document).on('click', '[data-bs-dismiss="modal"], [data-dismiss="modal"]', function(e) {
    var modalElem = $(this).closest('.modal');
    if (modalElem.length) {
        hideBsModal(modalElem.attr('id'));
    }
});

// =========================================================================
// 1. MANAJEMEN SELEKSI CHECKBOX SANTRI (UNTUK CETAK TERPILIH)
// =========================================================================
function updateCheckboxSelection() {
    var selectedIds = [];
    $('input.santri-checkbox-item:checked, input[name="selection[]"]:checked').each(function() {
        var val = $(this).val();
        if (val && selectedIds.indexOf(val) === -1) {
            selectedIds.push(val);
        }
    });

    var totalSelected = selectedIds.length;
    $('#countSelectedBadge').text(totalSelected);
    $('#modalSelectedCount').text(totalSelected);
    $('#hidden_selected_ids').val(selectedIds.join(','));

    var btn = $('#btnCetakTerpilih');
    if (totalSelected > 0) {
        btn.css({
            'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
            'border-color': '#10b981',
            'color': '#ffffff',
            'box-shadow': '0 4px 14px rgba(16, 185, 129, 0.45)',
            'opacity': '1'
        });
        $('#countSelectedBadge').removeClass('bg-light text-dark').addClass('bg-white text-success');
    } else {
        btn.css({
            'background': 'rgba(255, 255, 255, 0.16)',
            'border-color': 'rgba(255, 255, 255, 0.38)',
            'color': '#ffffff',
            'box-shadow': 'none',
            'opacity': '0.85'
        });
        $('#countSelectedBadge').removeClass('bg-white text-success').addClass('bg-light text-dark');
    }
}

// Sinkronisasi saat checkbox diklik (baik individual maupun select-all di header)
$(document).on('change', 'input.santri-checkbox-item, input[name="selection[]"], input.select-on-check-all, input[name="selection_all"]', function() {
    setTimeout(updateCheckboxSelection, 60);
});

// Klik tombol Cetak Terpilih
$('#btnCetakTerpilih').on('click', function(e) {
    e.preventDefault();
    var count = parseInt($('#countSelectedBadge').text(), 10) || 0;
    if (count <= 0) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Belum Ada Santri Dipilih',
                text: 'Silakan centang satu atau beberapa kotak centang santri di tabel sebelum menekan tombol ini.',
                confirmButtonColor: '#059669'
            });
        } else {
            alert('Silakan centang satu atau beberapa santri di tabel terlebih dahulu!');
        }
        return false;
    }
    showBsModal('modalCetakTerpilih');
});

// =========================================================================
// 2. KONTROL DINAMIS MODAL CETAK MASAL (PER KELAS VS PER ANGKATAN)
// =========================================================================
function adjustMasalFilterDisplay() {
    var jenis = $('#masal_jenis').val();
    var filterType = $('#masal_filter_type').val();

    $('.target-filter-group').hide();

    if (filterType === 'angkatan') {
        $('#group_angkatan').show();
        $('#hidden_masal_kelas_id').val('');
    } else {
        // filterType === 'kelas'
        if (jenis === 'madin') {
            $('#group_kelas_madin').show();
            $('#hidden_masal_kelas_id').val($('#select_kelas_madin').val());
        } else {
            $('#group_kelas_formal').show();
            $('#hidden_masal_kelas_id').val($('#select_kelas_formal').val());
        }
    }
}

$('#masal_jenis, #masal_filter_type').on('change', function() {
    adjustMasalFilterDisplay();
});

$('#select_kelas_formal').on('change', function() {
    if ($('#masal_jenis').val() === 'formal') {
        $('#hidden_masal_kelas_id').val($(this).val());
    }
});

$('#select_kelas_madin').on('change', function() {
    if ($('#masal_jenis').val() === 'madin') {
        $('#hidden_masal_kelas_id').val($(this).val());
    }
});

// Validasi sebelum submit cetak masal
$('#formCetakMasal').on('submit', function(e) {
    var filterType = $('#masal_filter_type').val();
    var jenis = $('#masal_jenis').val();

    if (filterType === 'kelas') {
        var kelasId = (jenis === 'madin') ? $('#select_kelas_madin').val() : $('#select_kelas_formal').val();
        $('#hidden_masal_kelas_id').val(kelasId || '');
    } else if (filterType === 'angkatan') {
        $('#hidden_masal_kelas_id').val('');
    }
    setTimeout(function() {
        hideBsModal('modalCetakMasal');
    }, 400);
});

$('#formCetakTerpilih').on('submit', function() {
    setTimeout(function() {
        hideBsModal('modalCetakTerpilih');
    }, 400);
});

// Inisialisasi awal
updateCheckboxSelection();
adjustMasalFilterDisplay();

// =========================================================================
// 3. TOGGLE NAIK KELAS LANGSUNG VIA AJAX
// =========================================================================
$(document).on('change', '.toggle-naik', function() {
    var id_santri = $(this).data('id');
    var is_checked = $(this).is(':checked') ? 1 : 0;
    var \$switch = $(this);
    
    \$switch.prop('disabled', true);
    
    $.post('{$urlSetNaikKelas}', {id: id_santri, status: is_checked}, function(response) {
        if(response.success) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Status Kenaikan Kelas Diperbarui!',
                    showConfirmButton: false,
                    timer: 2500
                });
            } else {
                console.log('Status Kenaikan Kelas Berhasil Diperbarui!');
            }
        } else {
            alert('Gagal menyimpan status kenaikan kelas.');
            \$switch.prop('checked', !is_checked);
        }
    }).fail(function() {
        alert('Terjadi kesalahan pada server saat memperbarui status kenaikan kelas.');
        \$switch.prop('checked', !is_checked);
    }).always(function() {
        \$switch.prop('disabled', false);
    });
});
JS;
$this->registerJs($js);
?>