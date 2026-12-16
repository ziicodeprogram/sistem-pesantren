<?php

use common\models\MataPelajaran;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;

$this->title = 'Data Mata Pelajaran';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================
// 1. SENSOR OTORITAS & DETEKSI UNIT
// =========================================================
$user = Yii::$app->user->identity;
$isSuperadmin = ($user->role == 1 || $user->role === 'superadmin' || $user->role === 'admin');
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : $user->unit_id;
$roleUser = strtolower(trim((string)$user->role));

if (empty($userUnitId) && strpos($roleUser, 'admin_') === 0) {
    $userUnitId = (int)substr($roleUser, 6);
}

$isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $userUnitId == 3));
$isAdminFormal = (!$isSuperadmin && !$isAdminMadin);

// =========================================================
// 2. GEMBOK KEAMANAN & PENGATURAN DATA PROVIDER
// =========================================================
if (!$isSuperadmin) {
    $myUnitId = $isAdminMadin ? 3 : $userUnitId;
    if ($myUnitId) {
        $dataProvider->query->andWhere(['unit_id' => $myUnitId]);
    }
}

// =========================================================
// 3. MESIN STATISTIK KARTU
// =========================================================
$baseQuery = clone $dataProvider->query;

$totalMapel = (clone $baseQuery)->count();
$mapelAktif = (clone $baseQuery)->andWhere(['status_aktif' => 1])->count();
$mapelNonAktif = $totalMapel - $mapelAktif;

// Hitung distribusi berdasarkan kelompok
$kelompokData = (clone $baseQuery)->select(['kelompok', 'COUNT(id) as total'])
    ->groupBy('kelompok')
    ->asArray()
    ->all();

$judulPopulasi = $isSuperadmin ? 'Beban Kurikulum Global' : 'Beban Kurikulum (Unit Anda)';

// Rincian Per Unit (Khusus Superadmin)
$unitStatsHTML = '';
if ($isSuperadmin) {
    $units = UnitPendidikan::find()->all();
    
    foreach ($units as $u) {
        $tU = (clone $baseQuery)->andWhere(['unit_id' => $u->id])->count();
        $aktifU = (clone $baseQuery)->andWhere(['unit_id' => $u->id, 'status_aktif' => 1])->count();
        
        if ($tU > 0) {
            $unitStatsHTML .= "
            <div class='col-12 col-sm-6 col-md-4 col-lg-3'>
                <div class='info-box mb-4 shadow-sm hover-card' style='border-radius: 12px; border: 1px solid #e9ecef; background: #fff;'>
                    <span class='info-box-icon bg-warning elevation-1' style='border-radius: 12px;'><i class='fas fa-school text-white'></i></span>
                    <div class='info-box-content'>
                        <span class='info-box-text font-weight-bold text-uppercase text-muted' style='font-size: 11px; letter-spacing: 0.5px;'>{$u->nama_unit}</span>
                        <span class='info-box-number text-dark' style='font-size: 1.8rem; line-height: 1.1; margin-top: 5px;'>{$tU} <small style='font-size: 12px; font-weight: normal; color: #6c757d;'>Mapel</small></span>
                        <div class='mt-2 pt-2 border-top' style='font-size: 13px;'>
                            <span class='text-success font-weight-bold'><i class='fas fa-check-circle'></i> {$aktifU}</span> <span class='text-muted'>Aktif</span>
                        </div>
                    </div>
                </div>
            </div>";
        }
    }
}
?>

<!-- INJEKSI CSS UNTUK EFEK HOVER & PAGINATION (Sama seperti Halaman Santri) -->
<style>
    .hover-card {
        transition: all 0.3s ease;
    }
    .hover-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.12) !important;
    }
    .grid-view .table {
        border-bottom: 1px solid #dee2e6;
    }
    .grid-view .table th {
        background-color: #f4f6f9;
        color: #495057;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 12px;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #dee2e6 !important;
        vertical-align: middle;
        padding: 12px;
        border-top: none;
    }
    .grid-view .table tbody td {
        vertical-align: middle;
        padding: 10px 12px;
    }
    .grid-view .table thead tr.filters td input, .grid-view .table thead tr.filters td select {
        border-radius: 6px; border: 1px solid #d1d3e2; font-size: 0.8rem;
    }
    .summary { font-size: 14px; color: #6c757d; font-weight: 500; }
    
    /* Scrollbar untuk box kategori */
    .rekap-kategori-box::-webkit-scrollbar { width: 4px; }
    .rekap-kategori-box::-webkit-scrollbar-track { background: #f8f9fa; border-radius: 10px; }
    .rekap-kategori-box::-webkit-scrollbar-thumb { background: #ced4da; border-radius: 10px; }
    .rekap-kategori-box::-webkit-scrollbar-thumb:hover { background: #adb5bd; }
</style>

<div class="mata-pelajaran-index pb-4">

    <!-- 🌟 BAGIAN KOTAK STATISTIK ATAS (UI Persis Halaman Santri) 🌟 -->
    <div class="row">
        <!-- Kotak Beban Kurikulum -->
        <div class="col-12 col-md-6">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-primary elevation-1" style="border-radius: 12px;"><i class="fas fa-book"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;"><?= $judulPopulasi ?></span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= number_format($totalMapel, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Mata Pelajaran</small>
                    </span>
                    <div class="mt-2 pt-2 border-top" style="font-size: 13px;">
                        <span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> <?= number_format($mapelAktif, 0, ',', '.') ?></span> <span class="text-muted">Aktif</span> 
                        <span class="mx-1 text-muted">|</span> 
                        <span class="text-danger font-weight-bold"><i class="fas fa-times-circle"></i> <?= number_format($mapelNonAktif, 0, ',', '.') ?></span> <span class="text-muted">Non-Aktif</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kotak Distribusi Kategori -->
        <div class="col-12 col-md-6">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-success elevation-1" style="border-radius: 12px;"><i class="fas fa-tags"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Distribusi Kategori Mapel</span>
                    <div class="rekap-kategori-box mt-2 pr-2" style="max-height: 65px; overflow-y: auto;">
                        <?php 
                        if (empty($kelompokData)) {
                            echo "<span class='text-muted font-italic' style='font-size: 13px;'>Belum ada kategori.</span>";
                        } else {
                            foreach($kelompokData as $k) {
                                $namaKategori = $k['kelompok'] ?: 'Tanpa Kategori';
                                echo "<div class='d-flex justify-content-between border-bottom border-light pb-1 mb-1' style='font-size: 13px;'>
                                        <span class='text-dark font-weight-bold'><i class='fas fa-caret-right text-info mr-1'></i> {$namaKategori}</span>
                                        <span class='badge badge-light border shadow-sm px-2'>{$k['total']}</span>
                                      </div>";
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 REKAPITULASI UNIT KHUSUS SUPER ADMIN 🌟 -->
    <?php if ($isSuperadmin && !empty($unitStatsHTML)): ?>
        <h6 class="mt-1 mb-3 text-muted text-uppercase font-weight-bold" style="letter-spacing: 0.5px;"><i class="fas fa-chart-bar mr-1"></i> Rincian Per Unit Pendidikan</h6>
        <div class="row">
            <?= $unitStatsHTML ?>
        </div>
    <?php endif; ?>

    <!-- 🌟 TABEL GRID VIEW DATA MASTER DENGAN PAGINATION BARU 🌟 -->
    <div class="card card-outline card-primary shadow-sm mt-2" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header border-bottom-0 bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
            <h3 class="card-title m-0 font-weight-bold text-dark mb-3 mb-md-0"><i class="fas fa-list text-primary mr-2"></i> Tabel Daftar Mata Pelajaran</h3>
            <div class="card-tools m-0 d-flex flex-wrap justify-content-center gap-2">
                <?= Html::a('<i class="fas fa-plus mr-1"></i> Tambah Mapel', ['create'], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3 mb-2 mb-md-0 mr-1']) ?>
                <?= Html::a('<i class="fas fa-file-excel mr-1"></i> Export Excel', array_merge(['index'], Yii::$app->request->queryParams, ['export' => 'excel']), ['class' => 'btn btn-success btn-sm font-weight-bold shadow-sm rounded-pill px-3 mb-2 mb-md-0']) ?>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'filterModel' => $searchModel, 
                    
                    // 🌟 Layout Pagination Persis Halaman Santri
                    'layout' => "{items}\n<div class='card-footer bg-white d-flex justify-content-between align-items-center py-4 border-top-0'><div class='text-muted text-sm'>{summary}</div>{pager}</div>",
                    'tableOptions' => ['class' => 'table table-hover table-striped align-middle m-0 text-sm'],
                    
                    // 🌟 Konfigurasi Pager Elegan
                    'pager' => [
                        'options' => ['class' => 'pagination pagination-md m-0'],
                        'linkContainerOptions' => ['class' => 'page-item mx-1'],
                        'linkOptions' => ['class' => 'page-link rounded shadow-sm font-weight-bold text-primary', 'style' => 'border: 1px solid #dee2e6;'],
                        'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link rounded text-muted bg-light', 'style' => 'border: 1px solid #dee2e6;'],
                        'prevPageLabel' => '<i class="fas fa-chevron-left mr-1"></i> Sebelumnya',
                        'nextPageLabel' => 'Selanjutnya <i class="fas fa-chevron-right ml-1"></i>',
                    ],
                    
                    'columns' => [
                        [
                            'class' => 'yii\grid\SerialColumn', 
                            'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 5%;']
                        ],
                        [
                            'attribute' => 'unit_id',
                            'label' => 'Unit Pendidikan',
                            'format' => 'raw',
                            'value' => function($model) {
                                return $model->unit 
                                    ? '<span class="badge badge-light border shadow-sm px-2 py-1"><i class="fas fa-school text-primary mr-1"></i> ' . Html::encode($model->unit->nama_unit) . '</span>' 
                                    : '<span class="text-muted font-italic">-</span>';
                            },
                            'filter' => ArrayHelper::map(UnitPendidikan::find()->all(), 'id', 'nama_unit'),
                            'filterInputOptions' => ['class' => 'form-control form-control-sm', 'prompt' => 'Semua'],
                            'contentOptions' => ['style' => 'vertical-align: middle; width: 15%;'],
                            'visible' => $isSuperadmin
                        ],
                        [
                            'attribute' => 'kode_mapel',
                            'label' => 'Kode Mapel',
                            'filterInputOptions' => ['class' => 'form-control form-control-sm'],
                            'contentOptions' => ['style' => 'vertical-align: middle; font-weight: bold; width: 12%;'],
                        ],
                        [
                            'attribute' => 'nama_mapel',
                            'label' => 'Nama Mata Pelajaran',
                            'format' => 'raw',
                            'filterInputOptions' => ['class' => 'form-control form-control-sm'],
                            'value' => function($model) {
                                return '<span class="text-primary font-weight-bold" style="font-size: 1.05rem;">' . Html::encode($model->nama_mapel) . '</span>';
                            },
                            'contentOptions' => ['style' => 'vertical-align: middle; width: 25%;'],
                        ],
                        [
                            'attribute' => 'kelompok',
                            'label' => 'Kategori',
                            'format' => 'raw',
                            'filterInputOptions' => ['class' => 'form-control form-control-sm'],
                            'value' => function($model) {
                                return $model->kelompok 
                                    ? '<span class="badge badge-info shadow-sm px-2 py-1">' . $model->kelompok . '</span>' 
                                    : '<span class="text-muted">-</span>';
                            },
                            'contentOptions' => ['style' => 'vertical-align: middle; width: 15%;'],
                        ],
                        [
                            'attribute' => 'status_aktif',
                            'label' => 'Status',
                            'format' => 'raw',
                            'value' => function($model) {
                                return $model->status_aktif == 1 
                                    ? '<span class="badge badge-success px-2 py-1 shadow-sm"><i class="fas fa-check-circle mr-1"></i> Aktif</span>' 
                                    : '<span class="badge badge-danger px-2 py-1 shadow-sm"><i class="fas fa-times-circle mr-1"></i> Non-Aktif</span>';
                            },
                            'filter' => [1 => 'Aktif', 0 => 'Non-Aktif'],
                            'filterInputOptions' => ['class' => 'form-control form-control-sm', 'prompt' => 'Semua'],
                            'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 10%;'],
                        ],
                        [
                            'class' => ActionColumn::className(),
                            'header' => 'Aksi',
                            'template' => '{update} {delete}', 
                            'urlCreator' => function ($action, MataPelajaran $model, $key, $index, $column) {
                                return Url::toRoute([$action, 'id' => $model->id]);
                            },
                            'buttons' => [
                                'update' => function($url, $model) {
                                    return Html::a('<i class="fas fa-edit"></i>', $url, [
                                        'class' => 'btn btn-sm btn-warning text-dark shadow-sm mx-1', 
                                        'title' => 'Edit Mapel'
                                    ]);
                                },
                                'delete' => function($url, $model) {
                                    return Html::a('<i class="fas fa-trash"></i>', $url, [
                                        'class' => 'btn btn-sm btn-danger shadow-sm mx-1',
                                        'title' => 'Hapus Mapel',
                                        'data-confirm' => 'Yakin ingin menghapus mata pelajaran ini?',
                                        'data-method' => 'post',
                                    ]);
                                }
                            ],
                            'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 10%; white-space: nowrap;'],
                        ],
                    ],
                ]); ?>
            </div>
        </div>
    </div>

</div>