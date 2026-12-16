<?php

use common\models\Pengampu;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;

$this->title = 'Jadwal Pengampu / Pelajaran';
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
        $dataProvider->query->andWhere(['pengampu.unit_id' => $myUnitId]);
    }
}

// =========================================================
// 3. MESIN PENGOLAHAN DATA "PAPAN JADWAL SEKOLAH"
// =========================================================
$baseQuery = clone $dataProvider->query;

$totalJadwal = (clone $baseQuery)->count();
$hariSibukQuery = (clone $baseQuery)->select(['pengampu.hari', 'COUNT(pengampu.id) as total'])
    ->groupBy('pengampu.hari')->orderBy(['total' => SORT_DESC])->asArray()->all();
$hariTersibuk = (!empty($hariSibukQuery)) ? ucfirst($hariSibukQuery[0]['hari']) : 'Belum Ada';
$totalHariSibuk = (!empty($hariSibukQuery)) ? $hariSibukQuery[0]['total'] : 0;

// AMBIL DATA PAPAN JADWAL (Eager Loading agar cepat tanpa N+1)
$jadwalVisualRaw = (clone $baseQuery)
    ->with(['unit', 'kelas', 'mataPelajaran', 'guru'])
    ->orderBy(['pengampu.waktu_mulai' => SORT_ASC, 'pengampu.kelas_id' => SORT_ASC])
    ->all();

$urutanHari = [
    'senin' => 1,
    'selasa' => 2,
    'rabu' => 3,
    'kamis' => 4,
    'jumat' => 5,
    "jum'at" => 5,
    'sabtu' => 6,
    'ahad' => 7,
    'minggu' => 7,
    'malam ahad' => 8,
    'malam senin' => 9,
    'malam selasa' => 10,
    'malam rabu' => 11,
    'malam kamis' => 12,
    'malam jumat' => 13,
    "malam jum'at" => 13,
    'malam sabtu' => 14,
];
$jadwalPerHari = [];

foreach ($jadwalVisualRaw as $jdwl) {
    $rawHari = trim((string)$jdwl->hari);
    if (empty($rawHari)) {
        $hariClean = 'Belum Diset';
    } else {
        $lowerHari = strtolower($rawHari);
        if ($lowerHari === 'jumat' || $lowerHari === "jum'at") {
            $hariClean = "Jum'at";
        } elseif ($lowerHari === 'minggu') {
            $hariClean = "Ahad";
        } else {
            $hariClean = ucwords($lowerHari);
        }
    }
    $jadwalPerHari[$hariClean][] = $jdwl;
}

uksort($jadwalPerHari, function($a, $b) use ($urutanHari) {
    $keyA = strtolower($a);
    $keyB = strtolower($b);
    $valA = $urutanHari[$keyA] ?? 99;
    $valB = $urutanHari[$keyB] ?? 99;
    if ($valA === $valB) {
        return strcmp($a, $b);
    }
    return $valA <=> $valB;
});

// =========================================================
// 4. METRIK & REKAPITULASI UNIT
// =========================================================
$totalGuru = (clone $baseQuery)->select('pengampu.guru_id')->distinct()->count();
$totalKelas = (clone $baseQuery)->select('pengampu.kelas_id')->distinct()->count();

$allUnits = UnitPendidikan::find()->all();
$unitMap = ArrayHelper::map($allUnits, 'id', 'nama_unit');

$unitStatsList = [];
if ($isSuperadmin) {
    foreach ($allUnits as $u) {
        $tU = (clone $baseQuery)->andWhere(['pengampu.unit_id' => $u->id])->count();
        if ($tU > 0) {
            $guruUnik = (clone $baseQuery)->andWhere(['pengampu.unit_id' => $u->id])->select('pengampu.guru_id')->distinct()->count();
            $unitStatsList[] = [
                'nama' => $u->nama_unit,
                'jadwal' => $tU,
                'guru' => $guruUnik,
            ];
        }
    }
}
?>

<div class="pengampu-index pb-4">

    <!-- 🌟 KOTAK STATISTIK JADWAL TERPADU 🌟 -->
    <div class="row mb-2">
        <div class="col-6 col-md-3 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 4px solid #4e73df; background: #fff;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center mr-3 me-3 flex-shrink-0" style="width: 46px; height: 46px;">
                        <i class="fas fa-calendar-check fa-lg"></i>
                    </div>
                    <div style="min-width: 0; flex: 1;">
                        <div class="text-muted font-weight-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Total Beban</div>
                        <div class="font-weight-bolder text-dark mb-0" style="font-size: 1.35rem; line-height: 1.2;">
                            <?= number_format($totalJadwal) ?> <small class="text-muted font-weight-normal" style="font-size: 0.8rem;">Slot</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 4px solid #e74a3b; background: #fff;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="bg-danger text-white rounded-circle d-flex justify-content-center align-items-center mr-3 me-3 flex-shrink-0" style="width: 46px; height: 46px;">
                        <i class="fas fa-fire-alt fa-lg"></i>
                    </div>
                    <div style="min-width: 0; flex: 1;">
                        <div class="text-muted font-weight-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Puncak Kepadatan</div>
                        <div class="font-weight-bolder text-dark text-truncate mb-0" style="font-size: 1.15rem; line-height: 1.2;" title="Hari <?= Html::encode($hariTersibuk) ?>">
                            Hari <?= Html::encode($hariTersibuk) ?>
                        </div>
                        <small class="text-danger font-weight-bold d-block mt-1" style="font-size: 0.75rem;">
                            <i class="fas fa-chart-line mr-1"></i> <?= $totalHariSibuk ?> Jadwal Aktif
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 4px solid #1cc88a; background: #fff;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="bg-success text-white rounded-circle d-flex justify-content-center align-items-center mr-3 me-3 flex-shrink-0" style="width: 46px; height: 46px;">
                        <i class="fas fa-chalkboard-teacher fa-lg"></i>
                    </div>
                    <div style="min-width: 0; flex: 1;">
                        <div class="text-muted font-weight-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Guru Pengampu</div>
                        <div class="font-weight-bolder text-dark mb-0" style="font-size: 1.35rem; line-height: 1.2;">
                            <?= number_format($totalGuru) ?> <small class="text-muted font-weight-normal" style="font-size: 0.8rem;">Guru</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 4px solid #36b9cc; background: #fff;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="bg-info text-white rounded-circle d-flex justify-content-center align-items-center mr-3 me-3 flex-shrink-0" style="width: 46px; height: 46px;">
                        <i class="fas fa-door-open fa-lg"></i>
                    </div>
                    <div style="min-width: 0; flex: 1;">
                        <div class="text-muted font-weight-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Kelas Terjadwal</div>
                        <div class="font-weight-bolder text-dark mb-0" style="font-size: 1.35rem; line-height: 1.2;">
                            <?= number_format($totalKelas) ?> <small class="text-muted font-weight-normal" style="font-size: 0.8rem;">Kelas</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isSuperadmin && !empty($unitStatsList)): ?>
    <!-- Bilah Distribusi Jadwal Per Unit Khusus Superadmin -->
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px; background: linear-gradient(135deg, #fdfbfb 0%, #ebedee 100%);">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between">
                <div class="d-flex align-items-center my-1 mr-3 me-3">
                    <span class="badge badge-warning text-dark px-2 py-1 mr-2 me-2 shadow-xs"><i class="fas fa-school mr-1"></i> Rekap Unit</span>
                    <span class="font-weight-bold text-dark" style="font-size: 13px;">Beban Jadwal Per Lembaga:</span>
                </div>
                <div class="d-flex flex-wrap align-items-center my-1" style="gap: 8px;">
                    <?php foreach ($unitStatsList as $us): ?>
                        <div class="badge badge-white border shadow-xs px-2 py-1 text-dark d-inline-flex align-items-center" style="font-size: 12px; font-weight: 500; background: #fff;">
                            <span class="font-weight-bold mr-1 me-1"><?= Html::encode($us['nama']) ?>:</span>
                            <span class="badge badge-primary rounded-pill mr-1 me-1"><?= $us['jadwal'] ?> Slot</span>
                            <span class="text-muted" style="font-size: 11px;">(<?= $us['guru'] ?> Guru)</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- 🌟 PAPAN JADWAL VISUAL TERPADU 🌟 -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px; overflow: hidden;">
        <div class="card-header bg-white pt-3 pb-3 border-bottom">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-center">
                    <span class="bg-success text-white rounded-circle d-inline-flex justify-content-center align-items-center mr-3 me-3" style="width: 42px; height: 42px; min-width: 42px;">
                        <i class="fas fa-clipboard-list fa-lg"></i>
                    </span>
                    <div>
                        <h5 class="font-weight-bold text-dark m-0" style="font-size: 16px;">Papan Jadwal Terpadu</h5>
                        <small class="text-muted">Pilih tab hari di bawah untuk melihat jadwal pelajaran & mengajar</small>
                    </div>
                </div>

                <!-- Live Search & Filter Bar -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="max-width: 320px;">
                        <span class="input-group-text bg-light border-right-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="papan-jadwal-search" class="form-control" placeholder="Cari mapel, guru, kelas, jam...">
                    </div>
                    <?php if ($isSuperadmin): ?>
                        <select id="papan-jadwal-unit-filter" class="form-control form-control-sm" style="width: auto; max-width: 180px;">
                            <option value="">Semua Unit</option>
                            <?php foreach ($allUnits as $u): ?>
                                <option value="<?= Html::encode($u->nama_unit) ?>"><?= Html::encode($u->nama_unit) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="window.print()" title="Cetak Papan Jadwal">
                        <i class="fas fa-print mr-1"></i> Cetak
                    </button>
                </div>
            </div>

            <!-- TAB NAVIGASI HARI -->
            <div class="papan-nav-wrapper mt-3 pt-2 border-top">
                <ul class="nav nav-pills flex-nowrap" id="custom-tabs-jadwal" role="tablist" style="overflow-x: auto; overflow-y: hidden; white-space: nowrap; padding-bottom: 6px;">
                    <?php 
                    $isFirst = true; 
                    foreach ($jadwalPerHari as $hari => $listJadwal): 
                        $tabSlug = preg_replace('/[^a-z0-9]/', '', strtolower($hari));
                        $tabId   = 'tab-jadwal-' . $tabSlug;
                        $activeClass = $isFirst ? 'active' : '';
                        $ariaSelected = $isFirst ? 'true' : 'false';
                        $isMalam = (stripos($hari, 'malam') !== false);
                    ?>
                        <li class="nav-item me-2 mr-2" role="presentation">
                            <button class="nav-link <?= $activeClass ?> font-weight-bold d-inline-flex align-items-center" 
                                    id="<?= $tabId ?>-link" 
                                    data-bs-toggle="pill" 
                                    data-toggle="pill" 
                                    data-bs-target="#<?= $tabId ?>" 
                                    data-target="#<?= $tabId ?>" 
                                    type="button" 
                                    role="tab" 
                                    aria-controls="<?= $tabId ?>" 
                                    aria-selected="<?= $ariaSelected ?>" 
                                    style="border-radius: 20px; padding: 7px 15px; font-size: 13px;">
                                <?php if ($isMalam): ?>
                                    <i class="fas fa-moon text-info mr-1 me-1"></i>
                                <?php else: ?>
                                    <i class="fas fa-sun text-warning mr-1 me-1"></i>
                                <?php endif; ?>
                                <span><?= Html::encode($hari) ?></span>
                                <span class="badge rounded-pill bg-light text-dark border ml-2 ms-2" style="font-size: 11px;"><?= count($listJadwal) ?></span>
                            </button>
                        </li>
                    <?php $isFirst = false; endforeach; ?>
                </ul>
            </div>
        </div>
        
        <div class="card-body p-0">
            <?php if (empty($jadwalPerHari)): ?>
                <div class="text-center py-5 text-muted font-italic">
                    <i class="fas fa-calendar-times fa-3x mb-3 text-secondary opacity-50"></i><br>Belum ada jadwal mengajar yang tersimpan.
                </div>
            <?php else: ?>
                <div class="tab-content" id="custom-tabs-jadwalContent">
                    <?php 
                    $isFirst = true; 
                    foreach ($jadwalPerHari as $hari => $listJadwal): 
                        $tabSlug = preg_replace('/[^a-z0-9]/', '', strtolower($hari));
                        $tabId   = 'tab-jadwal-' . $tabSlug;
                        $activeClass = $isFirst ? 'show active' : ''; 
                    ?>
                        <div class="tab-pane fade <?= $activeClass ?>" id="<?= $tabId ?>" role="tabpanel" aria-labelledby="<?= $tabId ?>-link">
                            <div class="table-responsive m-0" style="max-height: 520px; overflow-y: auto;">
                                <table class="table table-hover table-striped align-middle m-0 text-sm table-papan">
                                    <thead class="bg-light text-muted sticky-top" style="z-index: 2;">
                                        <tr>
                                            <th class="text-center" style="width: 14%; border-top: none;"><i class="far fa-clock mr-1"></i> Waktu</th>
                                            <?php if($isSuperadmin): ?><th style="width: 16%; border-top: none;"><i class="fas fa-school mr-1"></i> Unit</th><?php endif; ?>
                                            <th style="width: 15%; border-top: none;"><i class="fas fa-door-open mr-1"></i> Kelas</th>
                                            <th style="width: 25%; border-top: none;"><i class="fas fa-book mr-1"></i> Mata Pelajaran</th>
                                            <th style="width: 20%; border-top: none;"><i class="fas fa-user-tie mr-1"></i> Guru Pengampu</th>
                                            <th class="text-center" style="width: 10%; border-top: none;"><i class="fas fa-cog mr-1"></i> Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($listJadwal as $j): 
                                            $jamMulai = $j->waktu_mulai ? substr($j->waktu_mulai, 0, 5) : '--:--';
                                            $jamSelesai = $j->waktu_selesai ? substr($j->waktu_selesai, 0, 5) : '--:--';
                                            $namaUnit = $j->unit ? $j->unit->nama_unit : '-';
                                            $namaKelas = $j->kelas ? $j->kelas->nama_kelas : '-';
                                            $namaMapel = $j->mataPelajaran ? $j->mataPelajaran->nama_mapel : '-';
                                            $namaGuru = $j->guru ? $j->guru->nama_lengkap : 'Belum diset';
                                            $searchBlob = strtolower($namaUnit . ' ' . $namaKelas . ' ' . $namaMapel . ' ' . $namaGuru . ' ' . $jamMulai . ' ' . $jamSelesai . ' ' . $hari);
                                        ?>
                                            <tr class="jadwal-row" data-search="<?= Html::encode($searchBlob) ?>" data-unit="<?= Html::encode($namaUnit) ?>">
                                                <td class="text-center align-middle">
                                                    <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-size: 12px;">
                                                        <i class="far fa-clock text-info mr-1"></i><?= $jamMulai ?> - <?= $jamSelesai ?>
                                                    </span>
                                                </td>
                                                <?php if($isSuperadmin): ?>
                                                    <td class="align-middle">
                                                        <span class="badge badge-warning text-dark px-2 py-1"><i class="fas fa-school mr-1"></i><?= Html::encode($namaUnit) ?></span>
                                                    </td>
                                                <?php endif; ?>
                                                <td class="align-middle font-weight-bold text-dark">
                                                    <i class="fas fa-door-open text-muted mr-1"></i><?= Html::encode($namaKelas) ?>
                                                </td>
                                                <td class="align-middle text-primary font-weight-bold">
                                                    <i class="fas fa-book mr-1 text-primary"></i><?= Html::encode($namaMapel) ?>
                                                </td>
                                                <td class="align-middle">
                                                    <?php if ($j->guru): ?>
                                                        <span class="text-dark font-weight-bold"><i class="fas fa-user-tie text-success mr-1"></i><?= Html::encode($namaGuru) ?></span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Belum diset</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center align-middle" style="white-space: nowrap;">
                                                    <?= Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $j->id], ['class' => 'btn btn-xs btn-outline-primary rounded px-2 py-1', 'title' => 'Edit Jadwal']) ?>
                                                    <?= Html::a('<i class="fas fa-trash-alt"></i>', ['delete', 'id' => $j->id], [
                                                        'class' => 'btn btn-xs btn-outline-danger rounded px-2 py-1 ms-1 ml-1', 
                                                        'title' => 'Hapus Jadwal',
                                                        'data-confirm' => 'Yakin ingin menghapus jadwal ini?',
                                                        'data-method' => 'post'
                                                    ]) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="empty-filter-row" style="display: none;">
                                            <td colspan="<?= $isSuperadmin ? 6 : 5 ?>" class="text-center py-4 text-muted">
                                                <i class="fas fa-search fa-2x mb-2 text-secondary opacity-50"></i><br>
                                                Tidak ada jadwal yang cocok dengan kata kunci pencarian pada hari ini.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php $isFirst = false; endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 🌟 TABEL GRID VIEW DATA MASTER 🌟 -->
    <div class="card shadow-sm border-0" style="border-radius: 15px; overflow: hidden;">
        <div class="card-header bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-center border-bottom">
            <h5 class="font-weight-bold text-dark m-0 mb-3 mb-md-0"><i class="fas fa-list mr-2 text-primary"></i> Tabel Manajemen Master Jadwal</h5>
            <div class="card-tools d-flex flex-wrap justify-content-center gap-2">
                <?= Html::a('<i class="fas fa-file-excel mr-1"></i> Export Master', ['index', 'export' => 'excel'], ['class' => 'btn btn-success font-weight-bold shadow-sm rounded-pill px-3 mb-2 mb-md-0 mr-2']) ?>
                <?= Html::a('<i class="fas fa-plus mr-1"></i> Tambah Jadwal', ['create'], ['class' => 'btn btn-primary font-weight-bold shadow-sm rounded-pill px-3 mb-2 mb-md-0']) ?>
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel, // 🌟 Filter Aktif!
                'layout' => "{items}\n<div class='p-3 d-flex flex-column flex-md-row justify-content-between align-items-center bg-light border-top'><div class='text-muted small mb-2 mb-md-0'>{summary}</div><div>{pager}</div></div>",
                'tableOptions' => ['class' => 'table table-hover align-middle m-0 text-sm'],
                'pager' => [
                    'class' => 'yii\widgets\LinkPager',
                    'options' => ['class' => 'pagination pagination-sm m-0'],
                    'linkContainerOptions' => ['class' => 'page-item'],
                    'linkOptions' => ['class' => 'page-link'],
                ],
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn', 
                        'contentOptions' => ['class' => 'text-center font-weight-bold text-muted', 'style' => 'vertical-align: middle; width: 5%;']
                    ],
                    [
                        'attribute' => 'unit_id',
                        'label' => 'Unit',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->unit ? '<span class="badge badge-warning px-2 py-1 text-dark"><i class="fas fa-school mr-1"></i>' . Html::encode($model->unit->nama_unit) . '</span>' : '-';
                        },
                        'filter' => $unitMap,
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'prompt' => 'Semua Unit'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 12%;'],
                        'visible' => $isSuperadmin
                    ],
                    [
                        'attribute' => 'kelas_id',
                        'label' => 'Kelas',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->kelas ? '<div class="font-weight-bold text-dark"><i class="fas fa-door-open text-muted mr-1"></i>' . Html::encode($model->kelas->nama_kelas) . '</div>' : '-';
                        },
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'placeholder' => 'Cari Kelas...'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 15%;'],
                    ],
                    [
                        'attribute' => 'mata_pelajaran_id',
                        'label' => 'Mata Pelajaran',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->mataPelajaran ? '<div class="font-weight-bold text-primary" style="font-size: 14px;">' . Html::encode($model->mataPelajaran->nama_mapel) . '</div>' : '-';
                        },
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'placeholder' => 'Cari Mapel...'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 20%;'],
                    ],
                    [
                        'attribute' => 'guru_id',
                        'label' => 'Guru Pengampu',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->guru ? '<i class="fas fa-user-tie text-success mr-1"></i>' . Html::encode($model->guru->nama_lengkap) : '<span class="text-danger font-italic">Belum Diset</span>';
                        },
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'placeholder' => 'Cari Guru...'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 20%;'],
                    ],
                    [
                        'attribute' => 'hari',
                        'label' => 'Jadwal Waktu',
                        'format' => 'raw',
                        'filter' => [
                            'Senin' => 'Senin',
                            'Selasa' => 'Selasa',
                            'Rabu' => 'Rabu',
                            'Kamis' => 'Kamis',
                            "Jum'at" => "Jum'at",
                            'Sabtu' => 'Sabtu',
                            'Ahad' => 'Ahad',
                            'Malam Senin' => 'Malam Senin',
                            'Malam Selasa' => 'Malam Selasa',
                            'Malam Rabu' => 'Malam Rabu',
                            'Malam Kamis' => 'Malam Kamis',
                            'Malam Sabtu' => 'Malam Sabtu',
                            'Malam Ahad' => 'Malam Ahad',
                        ],
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'prompt' => 'Semua Hari'],
                        'value' => function($model) {
                            $jam = Html::encode(substr((string)$model->waktu_mulai, 0, 5) . ' - ' . substr((string)$model->waktu_selesai, 0, 5));
                            $hari = Html::encode(ucfirst((string)$model->hari));
                            return '<div class="font-weight-bold text-info"><i class="far fa-calendar-check mr-1"></i>' . $hari . '</div>' .
                                   '<div class="text-muted small font-weight-bold"><i class="far fa-clock mr-1"></i>' . $jam . ' WIB</div>';
                        },
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 15%;'],
                    ],
                    [
                        'class' => ActionColumn::className(),
                        'header' => 'Aksi',
                        'template' => '<div class="btn-group">{update} {delete}</div>',
                        'urlCreator' => function ($action, Pengampu $model, $key, $index, $column) {
                            return Url::toRoute([$action, 'id' => $model->id]);
                        },
                        'buttons' => [
                            'update' => function($url, $model) {
                                return Html::a('<i class="fas fa-edit"></i>', $url, ['class' => 'btn btn-sm btn-outline-primary mx-1 shadow-sm rounded', 'title' => 'Edit Jadwal']);
                            },
                            'delete' => function($url, $model) {
                                return Html::a('<i class="fas fa-trash-alt"></i>', $url, [
                                    'class' => 'btn btn-sm btn-outline-danger mx-1 shadow-sm rounded',
                                    'title' => 'Hapus Jadwal',
                                    'data-confirm' => 'Yakin ingin menghapus jadwal ini?',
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

<?php
$js = <<<JS
$(document).ready(function() {
    // 🌟 1. HANDLER SWITCH TAB PAPAN JADWAL (Kompatibel BS5, BS4 & Native) 🌟
    $(document).on('click', '#custom-tabs-jadwal button, #custom-tabs-jadwal a', function(e) {
        e.preventDefault();
        var btn = $(this);
        var targetSelector = btn.attr('data-bs-target') || btn.attr('data-target') || btn.attr('href');
        
        // Reset nav link active state
        $('#custom-tabs-jadwal .nav-link').removeClass('active').attr('aria-selected', 'false');
        btn.addClass('active').attr('aria-selected', 'true');
        
        // Switch tab pane
        if (targetSelector) {
            $('#custom-tabs-jadwalContent .tab-pane').removeClass('show active');
            $(targetSelector).addClass('show active');
        }
        
        // Jalankan ulang filter pada tab baru
        filterPapanJadwal();
    });

    // 🌟 2. REAL-TIME LIVE FILTER BAR 🌟
    $('#papan-jadwal-search, #papan-jadwal-unit-filter').on('input change keyup', function() {
        filterPapanJadwal();
    });

    function filterPapanJadwal() {
        var keyword = ($('#papan-jadwal-search').val() || '').toLowerCase().trim();
        var unitFilter = ($('#papan-jadwal-unit-filter').val() || '').trim();
        var activePane = $('#custom-tabs-jadwalContent .tab-pane.active');
        
        if (!activePane.length) return;
        
        var rows = activePane.find('tbody tr.jadwal-row');
        var visibleCount = 0;
        
        rows.each(function() {
            var row = $(this);
            var searchData = (row.attr('data-search') || '').toLowerCase();
            var unitData = (row.attr('data-unit') || '').trim();
            
            var matchKey = !keyword || searchData.indexOf(keyword) !== -1;
            var matchUnit = !unitFilter || unitData === unitFilter;
            
            if (matchKey && matchUnit) {
                row.show();
                visibleCount++;
            } else {
                row.hide();
            }
        });
        
        var emptyRow = activePane.find('.empty-filter-row');
        if (visibleCount === 0 && rows.length > 0) {
            emptyRow.show();
        } else {
            emptyRow.hide();
        }
    }
});
JS;
$this->registerJs($js);
?>

<style>
    /* CSS Isolasi Rekap Box */
    .rekap-unit-box::-webkit-scrollbar { width: 5px; }
    .rekap-unit-box::-webkit-scrollbar-track { background: #f8f9fa; border-radius: 10px; }
    .rekap-unit-box::-webkit-scrollbar-thumb { background: #ced4da; border-radius: 10px; }
    .rekap-unit-box::-webkit-scrollbar-thumb:hover { background: #adb5bd; }

    /* Papan Jadwal Tabs */
    #custom-tabs-jadwal {
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 #f8fafc;
    }
    #custom-tabs-jadwal::-webkit-scrollbar {
        height: 4px;
    }
    #custom-tabs-jadwal::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    #custom-tabs-jadwal .nav-link {
        color: #495057;
        background-color: #f1f3f9;
        transition: all 0.2s ease-in-out;
        border: 1px solid #e2e8f0;
    }
    #custom-tabs-jadwal .nav-link:hover {
        background-color: #e2e8f0;
        color: #1e293b;
    }
    #custom-tabs-jadwal .nav-link.active {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        color: #ffffff !important;
        border-color: #059669 !important;
        box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.3);
    }
    #custom-tabs-jadwal .nav-link.active .badge {
        background-color: rgba(255, 255, 255, 0.9) !important;
        color: #065f46 !important;
    }
    #custom-tabs-jadwal .nav-link.active i.fa-sun {
        color: #fef08a !important;
    }
    #custom-tabs-jadwal .nav-link.active i.fa-moon {
        color: #bae6fd !important;
    }

    /* Konsistensi Tema Header Tabel */
    .table thead th {
        background-color: #f8f9fc;
        text-transform: uppercase;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 1px;
        color: #5a5c69;
        border-bottom: 2px solid #e3e6f0;
        border-top: none;
    }
    .table-hover tbody tr:hover { background-color: #f8f9fc; }
    
    /* Mempercantik Input Filter */
    .table thead tr.filters td input, .table thead tr.filters td select {
        border-radius: 6px; border: 1px solid #d1d3e2; font-size: 0.8rem;
    }
    
    /* Pagination */
    .pagination .page-link { border-radius: 8px; margin: 0 2px; }

    /* Print styles */
    @media print {
        body * { visibility: hidden; }
        .pengampu-index, .pengampu-index * { visibility: visible; }
        #custom-tabs-jadwalContent .tab-pane.active,
        #custom-tabs-jadwalContent .tab-pane.active * {
            visibility: visible;
        }
    }
</style>