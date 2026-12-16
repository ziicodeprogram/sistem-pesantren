<?php

use common\models\Kelas;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;

$this->title = 'Data Kelas / Rombel';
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
// 3. MESIN STATISTIK KARTU KELAS (ANTI BOCOR)
// =========================================================
$baseQuery = clone $dataProvider->query;

$totalKelas = (clone $baseQuery)->count();
$totalKapasitas = (clone $baseQuery)->sum('kapasitas') ?: 0;
// Menghitung kelas yang guru_id nya masih kosong/belum diset
$kelasTanpaWali = (clone $baseQuery)->andWhere(['is', 'guru_id', new \yii\db\Expression('NULL')])->count();

$judulCard = $isSuperadmin ? 'Global' : 'Unit Anda';

// =========================================================
// 3.5 PETA JUMLAH SANTRI AKTIF PER KELAS (1 QUERY CEPAT / ANTI N+1)
// =========================================================
$countRows = (new \yii\db\Query())
    ->select(['ks.kelas_id', 'total' => 'COUNT(ks.id)'])
    ->from('kelas_santri ks')
    ->innerJoin('santri s', 's.id = ks.santri_id')
    ->where(['s.status_aktif' => 1])
    ->groupBy('ks.kelas_id')
    ->all();
$santriCountMap = ArrayHelper::map($countRows, 'kelas_id', 'total');

$currentKelasIds = (clone $baseQuery)->select('id')->column();
$totalSantriTerisi = 0;
foreach ($currentKelasIds as $kId) {
    if (isset($santriCountMap[$kId])) {
        $totalSantriTerisi += (int)$santriCountMap[$kId];
    }
}
$persenTerisiGlobal = $totalKapasitas > 0 ? round(($totalSantriTerisi / $totalKapasitas) * 100) : 0;

// Rincian Per Unit (Khusus Superadmin)
$units = UnitPendidikan::find()->all();
$unitMap = ArrayHelper::map($units, 'id', 'nama_unit');
$unitStatsHTML = '';
if ($isSuperadmin) {
    $colors = ['#f6c23e', '#1cc88a', '#36b9cc', '#e74a3b', '#4e73df'];
    $i = 0;
    
    foreach ($units as $u) {
        $tU = (clone $baseQuery)->andWhere(['unit_id' => $u->id])->count();
        if ($tU > 0) {
            $kapasitasU = (clone $baseQuery)->andWhere(['unit_id' => $u->id])->sum('kapasitas') ?: 0;
            $borderColor = $colors[$i % count($colors)];
            $namaUnitSafe = Html::encode($u->nama_unit);

            $unitStatsHTML .= "
            <div class='col-12 col-sm-6 col-md-4 col-lg-3 mb-3'>
                <div class='info-box shadow-sm hover-card h-100 mb-0' style='border-radius: 12px; border: 1px solid #e9ecef; background: #fff;'>
                    <span class='info-box-icon text-white elevation-1' style='border-radius: 12px; background-color: {$borderColor};'><i class='fas fa-school'></i></span>
                    <div class='info-box-content'>
                        <span class='info-box-text font-weight-bold text-uppercase text-muted' style='font-size: 11px; letter-spacing: 0.5px;'>Rombel {$namaUnitSafe}</span>
                        <span class='info-box-number text-dark' style='font-size: 1.8rem; line-height: 1.1; margin-top: 5px;'>{$tU} <small style='font-size: 12px; font-weight: normal; color: #6c757d;'>Kelas</small></span>
                        <div class='mt-2 pt-2 border-top' style='font-size: 13px;'>
                            <span class='text-muted'><i class='fas fa-users text-info'></i> Kapasitas: <b class='text-dark'>{$kapasitasU}</b></span>
                        </div>
                    </div>
                </div>
            </div>";
            $i++;
        }
    }
}
?>

<!-- INJEKSI CSS UNTUK EFEK HOVER & PAGINATION (Persis Data Santri) -->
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
</style>

<div class="kelas-index pb-4">

    <!-- 🌟 KOTAK STATISTIK (UI BARU) 🌟 -->
    <div class="row">
        <!-- Kotak Total Kelas -->
        <div class="col-12 col-md-4 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-primary elevation-1" style="border-radius: 12px;"><i class="fas fa-chalkboard"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Total Kelas <?= $judulCard ?></span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $totalKelas ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Rombel</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Kotak Daya Tampung -->
        <div class="col-12 col-md-4 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-success elevation-1" style="border-radius: 12px;"><i class="fas fa-users"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Daya Tampung <?= $judulCard ?></span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $totalKapasitas ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Santri</small>
                    </span>
                    <div class="mt-2 pt-2 border-top" style="font-size: 13px;">
                        <span class="text-muted"><i class="fas fa-user-graduate text-success mr-1"></i> Terisi: <b class="text-dark"><?= $totalSantriTerisi ?></b> Santri (<?= $persenTerisiGlobal ?>%)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kotak Status Wali Kelas -->
        <div class="col-12 col-md-4 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon <?= $kelasTanpaWali > 0 ? 'bg-danger' : 'bg-info' ?> elevation-1" style="border-radius: 12px;">
                    <i class="fas <?= $kelasTanpaWali > 0 ? 'fa-exclamation-triangle' : 'fa-user-check' ?>"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Status Wali Kelas</span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $kelasTanpaWali ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Belum Diset</small>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 REKAPITULASI UNIT KHUSUS SUPER ADMIN (UI BARU) 🌟 -->
    <?php if ($isSuperadmin && !empty($unitStatsHTML)): ?>
        <h6 class="mt-1 mb-3 text-muted text-uppercase font-weight-bold" style="letter-spacing: 0.5px;"><i class="fas fa-chart-bar mr-1"></i> Rincian Kelas Per Unit</h6>
        <div class="row">
            <?= $unitStatsHTML ?>
        </div>
    <?php endif; ?>

    <!-- 🌟 TABEL GRID VIEW DATA MASTER (UI LAMA + PAGINATION BARU) 🌟 -->
    <div class="card card-outline card-primary shadow-sm mt-2" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header border-bottom-0 bg-white py-3 d-flex justify-content-between align-items-center">
            <h3 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-list text-primary mr-2"></i> Daftar Kelas & Rombongan Belajar</h3>
            <div class="card-tools m-0">
                <?= Html::a('<i class="fas fa-plus mr-1"></i> Tambah Kelas', ['create'], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3']) ?>
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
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
                                ? '<span class="badge badge-warning px-2 py-1" style="color:#333;"><i class="fas fa-school mr-1"></i> ' . Html::encode($model->unit->nama_unit) . '</span>' 
                                : '<span class="text-muted font-italic">-</span>';
                        },
                        'filter' => $unitMap,
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'prompt' => 'Semua Unit'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 15%;'],
                        'visible' => $isSuperadmin 
                    ],
                    [
                        'attribute' => 'tahun_akademik_id',
                        'label' => 'Tahun Akademik',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->tahunAkademik 
                                ? '<div class="text-muted font-weight-bold" style="font-size: 13px;"><i class="far fa-calendar-alt mr-1"></i>' . Html::encode($model->tahunAkademik->nama_tahun) . ' (' . Html::encode($model->tahunAkademik->semester) . ')</div>' 
                                : '<span class="text-muted">-</span>';
                        },
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 15%;'],
                    ],
                    [
                        'attribute' => 'nama_kelas',
                        'label' => 'Nama Kelas',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<div class="font-weight-bold text-dark" style="font-size: 15px;">' . Html::encode($model->nama_kelas) . '</div>';
                        },
                        'filterInputOptions' => ['class' => 'form-control form-control-sm'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 15%;'],
                    ],
                    [
                        'attribute' => 'guru_id',
                        'label' => 'Wali Kelas',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->guru 
                                ? '<div class="text-primary font-weight-bold"><i class="fas fa-user-tie mr-1"></i> ' . Html::encode($model->guru->nama_lengkap) . '</div>' 
                                : '<span class="badge badge-danger px-2 py-1"><i class="fas fa-exclamation-triangle"></i> Belum Diset</span>';
                        },
                        'filterInputOptions' => ['class' => 'form-control form-control-sm'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 17%;'],
                    ],
                    [
                        'label' => 'Santri Terisi',
                        'format' => 'raw',
                        'headerOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 15%;'],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 15%;'],
                        'value' => function($model) use ($santriCountMap) {
                            $terisi = isset($santriCountMap[$model->id]) ? (int)$santriCountMap[$model->id] : 0;
                            $kapasitas = (int)$model->kapasitas;
                            $persen = $kapasitas > 0 ? round(($terisi / $kapasitas) * 100) : 0;

                            if ($kapasitas > 0 && $terisi >= $kapasitas) {
                                $badgeClass = 'badge-danger';
                                $barClass = 'bg-danger';
                                $statusLabel = 'Penuh';
                            } elseif ($persen >= 80) {
                                $badgeClass = 'badge-warning text-dark';
                                $barClass = 'bg-warning';
                                $statusLabel = 'Hampir Penuh';
                            } elseif ($terisi > 0) {
                                $badgeClass = 'badge-success';
                                $barClass = 'bg-success';
                                $statusLabel = 'Tersedia';
                            } else {
                                $badgeClass = 'badge-secondary';
                                $barClass = 'bg-secondary';
                                $statusLabel = 'Kosong';
                            }

                            $html = '<div class="d-flex flex-column align-items-center justify-content-center">';
                            $html .= '<div class="d-flex align-items-center justify-content-center mb-1">';
                            $html .= '<span class="badge ' . $badgeClass . ' px-2 py-1 shadow-sm font-weight-bold" style="font-size: 13px;">';
                            $html .= '<i class="fas fa-user-graduate mr-1"></i> ' . $terisi . ' Anak';
                            $html .= '</span>';
                            if ($kapasitas > 0) {
                                $html .= '<span class="text-muted ml-1 font-weight-bold" style="font-size: 11px;"> / ' . $kapasitas . '</span>';
                            }
                            $html .= '</div>';

                            if ($kapasitas > 0) {
                                $html .= '<div class="progress w-100 shadow-none my-1" style="height: 6px; background-color: #e9ecef; border-radius: 4px; max-width: 105px;" title="' . $terisi . ' dari ' . $kapasitas . ' anak (' . $persen . '%)">';
                                $html .= '<div class="progress-bar ' . $barClass . '" role="progressbar" style="width: ' . min($persen, 100) . '%;" aria-valuenow="' . $persen . '" aria-valuemin="0" aria-valuemax="100"></div>';
                                $html .= '</div>';
                                $html .= '<span class="text-muted" style="font-size: 10px; font-weight: 500;">' . $persen . '% &bull; ' . $statusLabel . '</span>';
                            } else {
                                $html .= '<small class="text-muted" style="font-size: 10px;">Kapasitas belum diset</small>';
                            }

                            $html .= '</div>';
                            return $html;
                        },
                    ],
                    [
                        'attribute' => 'kapasitas',
                        'label' => 'Kapasitas',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<span class="badge badge-info px-2 py-1 shadow-sm"><i class="fas fa-users mr-1"></i> ' . ($model->kapasitas ?: '-') . ' Santri</span>';
                        },
                        'filterInputOptions' => ['class' => 'form-control form-control-sm'],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 9%;'],
                    ],
                    [
                        'class' => ActionColumn::className(),
                        'header' => 'Aksi',
                        'template' => '{anggota} {view} {update} {delete}',
                        'urlCreator' => function ($action, Kelas $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        },
                        'buttons' => [
                            'anggota' => function($url, $model) {
                                return Html::a('<i class="fas fa-users"></i> Kelola', ['anggota', 'id' => $model->id], [
                                    'class' => 'btn btn-sm btn-success mx-1 font-weight-bold shadow-sm', 
                                    'title' => 'Kelola Anggota Kelas'
                                ]);
                            },
                            'view' => function($url, $model) {
                                return Html::a('<i class="fas fa-eye"></i>', $url, [
                                    'class' => 'btn btn-sm btn-default mx-1', 
                                    'title' => 'Lihat Detail'
                                ]);
                            },
                            'update' => function($url, $model) {
                                return Html::a('<i class="fas fa-pencil-alt"></i>', $url, [
                                    'class' => 'btn btn-sm btn-default mx-1', 
                                    'title' => 'Edit Kelas'
                                ]);
                            },
                            'delete' => function($url, $model) {
                                return Html::a('<i class="fas fa-trash text-danger"></i>', $url, [
                                    'class' => 'btn btn-sm btn-default mx-1',
                                    'title' => 'Hapus Kelas',
                                    'data-confirm' => 'Yakin ingin menghapus data kelas ini?',
                                    'data-method' => 'post',
                                ]);
                            }
                        ],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 20%; white-space: nowrap;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>