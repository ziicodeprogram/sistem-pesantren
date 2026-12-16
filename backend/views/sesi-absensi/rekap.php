<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;

$this->title = 'Rekapitulasi Absensi & Kedisiplinan';
$this->params['breadcrumbs'][] = $this->title;

// TANGKAP FILTER KURUN WAKTU DAN PENCARIAN
$tglMulai = Yii::$app->request->get('tgl_mulai', date('Y-m-01')); // Default Awal Bulan
$tglSelesai = Yii::$app->request->get('tgl_selesai', date('Y-m-t')); // Default Akhir Bulan
$kelas_id = Yii::$app->request->get('kelas_id');
$q = Yii::$app->request->get('q');

// =======================================================
// SENSOR OTORITAS & DETEKSI UNIT (TETAP DIPERTAHANKAN)
// =======================================================
$user = Yii::$app->user->identity;
$isSuperadmin = ($user->role == 1 || strtolower(trim((string)$user->role)) === 'admin');
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : $user->unit_id;
$roleUser = strtolower(trim((string)$user->role));

if (empty($userUnitId) && strpos($roleUser, 'admin_') === 0) {
    $userUnitId = (int)substr($roleUser, 6);
}

$isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $userUnitId == 3));
$isAdminFormal = (!$isSuperadmin && !$isAdminMadin);

$queryFilterKelas = \common\models\Kelas::find();
if ($isAdminFormal && $userUnitId !== null) {
    $queryFilterKelas->andWhere(['unit_id' => $userUnitId]);
} elseif ($isAdminMadin) {
    $queryFilterKelas->andWhere(['unit_id' => 3]);
}
$listKelas = ArrayHelper::map($queryFilterKelas->all(), 'id', 'nama_kelas');

// =======================================================
// FUNGSI PENGHITUNG PERSENTASE DINAMIS
// =======================================================
$hitungPersentaseKolektif = function($model) {
    // 🌟 FIX: Tambahkan ?? 0 agar tidak error jika nilainya kosong saat difilter
    $hadir = (float)($model['count_hadir'] ?? 0);
    $sakit = (float)($model['count_sakit'] ?? 0);
    $izin  = (float)($model['count_izin'] ?? 0);
    $alpha = (float)($model['count_alpha'] ?? 0);
    
    $totalSesi = $hadir + $sakit + $izin + $alpha;
    if ($totalSesi > 0) {
        $poinMasuk = $hadir + $sakit + ($izin * 0.5);
        $persentase = round(($poinMasuk / $totalSesi) * 100);
    } else {
        $persentase = 100; 
    }
    
    $bgClass = 'badge-success'; 
    if ($persentase < 75) {
        $bgClass = 'badge-danger'; 
    } elseif ($persentase < 90) {
        $bgClass = 'badge-warning text-dark'; 
    }
    
    return '<span class="badge ' . $bgClass . ' px-2 py-1 font-weight-bold" style="font-size: 13px; min-width: 50px;">' . $persentase . '%</span>';
};
?>

<div class="rekap-absensi-index">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-chart-line text-primary mr-2"></i> Laporan Kedisiplinan Santri
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-file-excel"></i> Export Excel', ['rekap', 'tgl_mulai' => $tglMulai, 'tgl_selesai' => $tglSelesai, 'kelas_id' => $kelas_id, 'q' => $q, 'export' => 'excel'], ['class' => 'btn btn-outline-success btn-sm font-weight-bold shadow-sm px-3']) ?>
        </div>
    </div>

    <!-- FILTER KURUN WAKTU -->
    <div class="card card-outline card-secondary shadow-sm mb-4 border-0">
        <div class="card-body py-3 bg-light">
            <?= Html::beginForm(['rekap'], 'get', ['class' => 'row align-items-end']) ?>
                <div class="col-md-2">
                    <label class="text-muted small mb-1 font-weight-bold">Dari Tanggal</label>
                    <?= Html::input('date', 'tgl_mulai', $tglMulai, ['class' => 'form-control form-control-sm']) ?>
                </div>
                <div class="col-md-2">
                    <label class="text-muted small mb-1 font-weight-bold">Sampai Tanggal</label>
                    <?= Html::input('date', 'tgl_selesai', $tglSelesai, ['class' => 'form-control form-control-sm']) ?>
                </div>
                <div class="col-md-3">
                    <label class="text-muted small mb-1 font-weight-bold">Filter Kelas</label>
                    <?= Html::dropDownList('kelas_id', $kelas_id, $listKelas, ['prompt' => '-- Semua Kelas --', 'class' => 'form-control form-control-sm']) ?>
                </div>
                <div class="col-md-3">
                    <label class="text-muted small mb-1 font-weight-bold">Cari Nama / NIS</label>
                    <?= Html::textInput('q', $q, ['class' => 'form-control form-control-sm', 'placeholder' => 'Ketik nama atau NIS...']) ?>
                </div>
                <div class="col-md-2">
                    <?= Html::submitButton('<i class="fas fa-filter mr-1"></i> Terapkan', ['class' => 'btn btn-primary btn-sm btn-block font-weight-bold shadow-sm']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- 🌟 CARD STATISTIK DIPISAH (FORMAL VS MADIN) 🌟 -->
    <div class="row mb-4">
        <?php if ($isSuperadmin || $isAdminFormal): ?>
        <div class="col-md-<?= ($isSuperadmin) ? '6' : '12' ?>">
            <div class="card shadow-sm border-0" style="border-left: 5px solid #007bff;">
                <div class="card-body py-2">
                    <h6 class="font-weight-bold text-primary mb-2"><i class="fas fa-school mr-1"></i> Statistik Sekolah (Formal)</h6>
                    <div class="d-flex justify-content-between text-center">
                        <div class="px-2 border-right flex-fill">
                            <h4 class="font-weight-bold text-success m-0"><?= number_format($statFormal['hadir'] ?? 0, 0, ',', '.') ?></h4>
                            <small class="text-muted">Hadir</small>
                        </div>
                        <div class="px-2 border-right flex-fill">
                            <h4 class="font-weight-bold text-warning m-0"><?= number_format(($statFormal['sakit'] ?? 0) + ($statFormal['izin'] ?? 0), 0, ',', '.') ?></h4>
                            <small class="text-muted">Sakit/Izin</small>
                        </div>
                        <div class="px-2 flex-fill">
                            <h4 class="font-weight-bold text-danger m-0"><?= number_format($statFormal['alpha'] ?? 0, 0, ',', '.') ?></h4>
                            <small class="text-muted">Alpha</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($isSuperadmin || $isAdminMadin): ?>
        <div class="col-md-<?= ($isSuperadmin) ? '6' : '12' ?>">
            <div class="card shadow-sm border-0" style="border-left: 5px solid #28a745;">
                <div class="card-body py-2">
                    <h6 class="font-weight-bold text-success mb-2"><i class="fas fa-mosque mr-1"></i> Statistik Pondok (Madin/Jamaah)</h6>
                    <div class="d-flex justify-content-between text-center">
                        <div class="px-2 border-right flex-fill">
                            <h4 class="font-weight-bold text-success m-0"><?= number_format($statMadin['hadir'] ?? 0, 0, ',', '.') ?></h4>
                            <small class="text-muted">Hadir</small>
                        </div>
                        <div class="px-2 border-right flex-fill">
                            <h4 class="font-weight-bold text-warning m-0"><?= number_format(($statMadin['sakit'] ?? 0) + ($statMadin['izin'] ?? 0), 0, ',', '.') ?></h4>
                            <small class="text-muted">Sakit/Izin</small>
                        </div>
                        <div class="px-2 flex-fill">
                            <h4 class="font-weight-bold text-danger m-0"><?= number_format($statMadin['alpha'] ?? 0, 0, ',', '.') ?></h4>
                            <small class="text-muted">Alpha</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- TABEL REKAP -->
    <div class="card card-primary card-outline <?= ($isSuperadmin) ? 'card-outline-tabs' : '' ?> shadow-sm mt-2 border-0">
        
        <?php if ($isSuperadmin): ?>
            <div class="card-header p-0 border-bottom-0 bg-light rounded-top">
                <ul class="nav nav-tabs custom-tabs" id="custom-tabs-rekap" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active font-weight-bold py-3 px-4" id="tab-akademik-link" data-toggle="pill" href="#tab-akademik" role="tab">
                            <i class="fas fa-graduation-cap mr-1 text-primary"></i> Data Akademik Formal
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold py-3 px-4" id="tab-pesantren-link" data-toggle="pill" href="#tab-pesantren" role="tab">
                            <i class="fas fa-mosque mr-1 text-success"></i> Data Kegiatan Pondok
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold py-3 px-4" id="tab-kegiatan-link" data-toggle="pill" href="#tab-kegiatan" role="tab">
                            <i class="fas fa-list-alt mr-1 text-warning"></i> Track Record Semua Kegiatan
                        </a>
                    </li>
                </ul>
            </div>
        <?php else: ?>
            <div class="card-header p-0 border-bottom-0 bg-light rounded-top">
                <ul class="nav nav-tabs custom-tabs" id="custom-tabs-rekap-unit" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active font-weight-bold py-3 px-4" id="tab-santri-link" data-toggle="pill" href="<?= $isAdminMadin ? '#tab-pesantren' : '#tab-akademik' ?>" role="tab">
                            <?= $isAdminFormal ? '<i class="fas fa-graduation-cap mr-1 text-primary"></i> Data Kehadiran Santri' : '<i class="fas fa-mosque mr-1 text-success"></i> Data Kehadiran Santri' ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold py-3 px-4" id="tab-kegiatan-unit-link" data-toggle="pill" href="#tab-kegiatan" role="tab">
                            <i class="fas fa-list-alt mr-1 text-warning"></i> Track Record Kegiatan Unit
                        </a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="card-body p-0">
            <div class="tab-content" id="custom-tabs-rekapContent">
                
                <!-- 🌟 KUMPULAN KOLOM (BISA DIPAKAI DI KEDUA TABEL) 🌟 -->
                <?php 
                $kolomTabel = [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center text-muted']],
                    ['label' => 'NIS', 'value' => 'nis', 'contentOptions' => ['style' => 'font-weight:bold; width:8%;']],
                    [
                        'label' => 'Nama Lengkap',
                        'format' => 'raw',
                        'value' => function($model) { 
                            return '<span class="text-primary font-weight-bold" style="font-size: 1.05rem;">' . Html::encode($model['nama_lengkap'] ?? '-') . '</span>'; 
                        }
                    ],
                    [
                        'label' => 'Kegiatan / Pelajaran',
                        'format' => 'raw',
                        'value' => function($model) { 
                            // 🌟 FIX: Tambahkan fallback string jika nama kegiatannya hilang/kosong
                            $kegiatan = $model['kegiatan'] ?? $model['nama_sesi'] ?? 'Tanpa Keterangan';
                            return '<span class="badge badge-light border text-dark px-2 py-1"><i class="fas fa-tag text-muted mr-1"></i> ' . Html::encode($kegiatan) . '</span>'; 
                        }
                    ],
                    ['label' => 'H', 'value' => function($model) { return $model['count_hadir'] ?? 0; }, 'headerOptions' => ['title' => 'Hadir'], 'contentOptions' => ['class' => 'text-center text-success font-weight-bold']],
                    ['label' => 'S', 'value' => function($model) { return $model['count_sakit'] ?? 0; }, 'headerOptions' => ['title' => 'Sakit'], 'contentOptions' => ['class' => 'text-center text-warning font-weight-bold']],
                    ['label' => 'I', 'value' => function($model) { return $model['count_izin'] ?? 0; }, 'headerOptions' => ['title' => 'Izin'], 'contentOptions' => ['class' => 'text-center text-info font-weight-bold']],
                    
                    // 🌟 FITUR PERINGATAN ALPHA 🌟
                    [
                        'label' => 'A', 
                        'headerOptions' => ['title' => 'Alpha'],
                        'format' => 'raw',
                        'value' => function($model) {
                            $alpha = (int)($model['count_alpha'] ?? 0);
                            if ($alpha >= 4) { 
                                return '<span class="badge badge-danger p-2 shadow-sm pulse-warning"><i class="fas fa-exclamation-triangle mr-1"></i> ' . $alpha . '</span>';
                            }
                            return '<span class="text-danger font-weight-bold">' . $alpha . '</span>';
                        },
                        'contentOptions' => ['class' => 'text-center']
                    ],
                    [
                        'label' => 'Persentase',
                        'format' => 'raw',
                        'value' => $hitungPersentaseKolektif,
                        'contentOptions' => ['class' => 'text-center bg-light', 'style' => 'width:12%;']
                    ],
                ];
                ?>

                <!-- TAB FORMAL -->
                <?php if ($isSuperadmin || $isAdminFormal): ?>
                <div class="tab-pane fade show active" id="tab-akademik" role="tabpanel">
                    <?= GridView::widget([
                        'dataProvider' => $dataProviderAkademik,
                        'layout' => "{items}\n<div class='p-3 d-flex justify-content-end'>{pager}</div>",
                        'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                        'emptyText' => '<div class="text-center p-5 text-muted"><i class="fas fa-folder-open mb-2" style="font-size: 32px;"></i><br>Tidak ada data rekap pada kurun waktu ini.</div>',
                        'columns' => $kolomTabel,
                    ]); ?>
                </div>
                <?php endif; ?>

                <!-- TAB MADIN -->
                <?php if ($isSuperadmin || $isAdminMadin): ?>
                <div class="tab-pane fade <?= ($isAdminMadin) ? 'show active' : '' ?>" id="tab-pesantren" role="tabpanel">
                    <?= GridView::widget([
                        'dataProvider' => $dataProviderPesantren,
                        'layout' => "{items}\n<div class='p-3 d-flex justify-content-end'>{pager}</div>",
                        'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                        'emptyText' => '<div class="text-center p-5 text-muted"><i class="fas fa-folder-open mb-2" style="font-size: 32px;"></i><br>Tidak ada data rekap pada kurun waktu ini.</div>',
                        'columns' => $kolomTabel,
                    ]); ?>
                </div>
                <?php endif; ?>
                    <!-- 🌟 TAB KE-3: TRACK RECORD KEGIATAN 🌟 -->
                <div class="tab-pane fade" id="tab-kegiatan" role="tabpanel">
                    <?= GridView::widget([
                        'dataProvider' => $dataProviderKegiatan,
                        'layout' => "{items}\n<div class='p-3 d-flex justify-content-end'>{pager}</div>",
                        'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                        'emptyText' => '<div class="text-center p-5 text-muted"><i class="fas fa-clipboard-list mb-2" style="font-size: 32px;"></i><br>Tidak ada riwayat kegiatan.</div>',
                        'columns' => [
                            ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center text-muted']],
                            [
                                'label' => 'Nama Kegiatan / Pelajaran',
                                'format' => 'raw',
                                'value' => function($model) { 
                                    return '<span class="text-dark font-weight-bold" style="font-size: 1.1rem;">' . Html::encode($model['kegiatan']) . '</span>'; 
                                }
                            ],
                            [
                                'label' => 'Kategori',
                                'format' => 'raw',
                                'value' => function($model) { 
                                    $kat = $model['kategori'];
                                    if ($kat == 'Akademik' || empty($kat)) {
                                        return '<span class="badge badge-primary"><i class="fas fa-school mr-1"></i> Formal</span>';
                                    } else {
                                        return '<span class="badge badge-success"><i class="fas fa-mosque mr-1"></i> Madin</span>';
                                    }
                                }
                            ],
                            ['label' => 'Total H', 'value' => function($model){return $model['count_hadir'];}, 'contentOptions' => ['class' => 'text-center text-success font-weight-bold']],
                            ['label' => 'Total S', 'value' => function($model){return $model['count_sakit'];}, 'contentOptions' => ['class' => 'text-center text-warning font-weight-bold']],
                            ['label' => 'Total I', 'value' => function($model){return $model['count_izin'];}, 'contentOptions' => ['class' => 'text-center text-info font-weight-bold']],
                            ['label' => 'Total A', 'value' => function($model){return $model['count_alpha'];}, 'contentOptions' => ['class' => 'text-center text-danger font-weight-bold']],
                            [
                                'label' => 'Persentase Kehadiran',
                                'format' => 'raw',
                                'value' => $hitungPersentaseKolektif, // Pakai rumus yang sama persis seperti tabel sebelumnya!
                                'contentOptions' => ['class' => 'text-center bg-light', 'style' => 'width:15%;']
                            ],
                            [
                                'label' => 'Aksi',
                                'format' => 'raw',
                                'value' => function($model) {
                                    // 🌟 TRIK SAKTI: Set tgl_mulai dari tahun 2000 untuk melihat SELURUH track record dari awal!
                                    $url = Url::to(['detail-kegiatan', 'kegiatan' => $model['kegiatan'], 'from' => 'rekap']);
                                    
                                    return Html::a('<i class="fas fa-search mr-1"></i> Lihat Detail Semua', $url, [
                                        'class' => 'btn btn-sm btn-outline-info font-weight-bold rounded-pill shadow-sm',
                                        'title' => 'Buka rincian absensi santri dari awal sistem berdiri',
                                        'target' => '_blank'
                                    ]);
                                },
                                'contentOptions' => ['class' => 'text-center']
                            ]
                        ],
                    ]); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .table thead th {
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
        color: #6c757d;
        background-color: #f4f6f9;
        border-bottom: 2px solid #dee2e6;
        text-align: center;
        vertical-align: middle;
    }
    .custom-tabs .nav-link { color: #6c757d; border-bottom: 3px solid transparent; }
    .custom-tabs .nav-link.active { color: #343a40; border-bottom: 3px solid #007bff; background: transparent; }
    /* Animasi kelap-kelip untuk yang bolos parah */
    @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.1); } 100% { transform: scale(1); } }
    .pulse-warning { animation: pulse 2s infinite; }
</style>