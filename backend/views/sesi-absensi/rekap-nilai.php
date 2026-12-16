<?php
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;

$this->title = 'Rekapitulasi Nilai Ujian Santri';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================================
// 1. IDENTIFIKASI ROLE & UNIT (SISTEM ANTI-BOCOR SUPER KETAT)
// =========================================================================
$user = Yii::$app->user->identity;
$roleUser = $user->role ?? '';
$userUnitId = $user->unit_id ?? null;
$isSuperadmin = ($roleUser === 'admin' || $roleUser == 1 || $roleUser === '1');

// Ekstrak ID Unit secara paksa agar tidak bergantung pada kolom yang kosong
$myUnitId = null;
if (!$isSuperadmin) {
    if (strpos($roleUser, 'admin_') !== false) {
        $myUnitId = (int) str_replace('admin_', '', $roleUser);
    } elseif (!empty($userUnitId)) {
        $myUnitId = $userUnitId; 
    }
}

// =========================================================================
// 2. MENCARI TAHUN AJARAN AKTIF SEBAGAI DEFAULT FILTER
// =========================================================================
$queryActiveTahun = \common\models\TahunAkademik::find()->where(['status_aktif' => 1]);
if (!$isSuperadmin && $myUnitId) {
    $queryActiveTahun->andWhere(['unit_id' => $myUnitId]);
}
$activeTahun = $queryActiveTahun->orderBy(['id' => SORT_DESC])->one();
$activeTahunId = $activeTahun ? $activeTahun->id : null;

// =========================================================================
// 3. LOGIKA DATA FILTER (DROPDOWN)
// =========================================================================
$queryFilterKelas = \common\models\Kelas::find();
if (!$isSuperadmin && $myUnitId) {
    $queryFilterKelas->andWhere(['unit_id' => $myUnitId]); 
}
$listKelas = ArrayHelper::map($queryFilterKelas->all(), 'id', 'nama_kelas');

$queryTahun = \common\models\TahunAkademik::find();
if (!$isSuperadmin && $myUnitId) {
    $queryTahun->andWhere(['unit_id' => $myUnitId]);
}
$listTahun = ArrayHelper::map($queryTahun->orderBy(['id' => SORT_DESC])->all(), 'id', function($model) {
    return $model->nama_tahun . ' (' . $model->semester . ')';
});

$filterTahun = Yii::$app->request->get('filter_tahun');
$filterKelas = Yii::$app->request->get('filter_kelas'); 
$q = Yii::$app->request->get('q'); 
$kelas_id = Yii::$app->request->get('kelas_id'); 

// =========================================================================
// 🌟 4. JURUS NUKLIR: OVERRIDE DATAPROVIDER TABEL BAWAH (ANTI-BUG) 🌟
// =========================================================================
// Mengambil alih pencarian agar tidak peduli unit asal santri, 
// yang penting Mata Pelajarannya milik unit Admin yang login!
$queryNilai = \common\models\Nilai::find()->joinWith(['pengampu', 'santri']);

if (!$isSuperadmin && $myUnitId) {
    $queryNilai->andWhere(['pengampu.unit_id' => $myUnitId]);
}

if (!empty($kelas_id)) {
    $queryNilai->andWhere(['pengampu.kelas_id' => $kelas_id]);
}

if (!empty($q)) {
    $queryNilai->andWhere(['or', 
        ['like', 'santri.nama_lengkap', $q], 
        ['like', 'santri.nis', $q]
    ]);
}

// Timpa query bawaan controller dengan query racikan kita yang kebal bug
$dataProvider->query = $queryNilai;


// =========================================================================
// 5. LOGIKA DATA PROGRESS GURU (TERISOLASI ANTI-BUG)
// =========================================================================
$queryPengampu = \common\models\Pengampu::find()->joinWith(['mataPelajaran', 'kelas', 'tahunAkademik']);
if (!$isSuperadmin && $myUnitId) {
    $queryPengampu->andWhere(['pengampu.unit_id' => $myUnitId]);
}

if (!empty($filterTahun)) {
    $queryPengampu->andWhere(['pengampu.tahun_akademik_id' => $filterTahun]);
} elseif ($activeTahunId) {
    $queryPengampu->andWhere(['pengampu.tahun_akademik_id' => $activeTahunId]);
} else {
    $queryPengampu->andWhere('0=1'); // Paksa kosong jika tidak ada tahun aktif
}

if (!empty($filterKelas)) {
    $queryPengampu->andWhere(['pengampu.kelas_id' => $filterKelas]);
}
$dataProgressGuru = $queryPengampu->all();
?>

<div class="rekap-nilai-index">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="m-0 font-weight-bold text-dark">
            <i class="fas fa-chart-pie text-primary mr-2"></i> Monitor & Rekapitulasi Nilai
        </h3>
    </div>

    <!-- =================================================================== -->
    <!-- 🌟 FITUR PROGRESS INPUT NILAI GURU (DILENGKAPI INFO UNIT) 🌟        -->
    <!-- =================================================================== -->
    <div class="card card-primary card-outline shadow-sm mb-5" style="border-radius: 12px; border-top-width: 4px;">
        <div class="card-header bg-white pt-3 pb-2">
            <h5 class="card-title font-weight-bold text-dark m-0">
                <i class="fas fa-tasks text-success mr-2"></i> Progress Input Nilai oleh Guru
            </h5>
        </div>
        
        <div class="card-body bg-light py-3 border-bottom">
            <?= Html::beginForm(['rekap-nilai'], 'get', ['class' => 'row align-items-end m-0']) ?>
                <!-- Pertahankan form detail santri -->
                <?= Html::hiddenInput('q', $q) ?>
                <?= Html::hiddenInput('kelas_id', $kelas_id) ?>

                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="text-muted small mb-1 font-weight-bold">Filter Tahun Ajaran</label>
                    <?= Html::dropDownList('filter_tahun', $filterTahun, $listTahun, ['prompt' => '-- Pilih Tahun Ajaran --', 'class' => 'form-control form-control-sm shadow-sm']) ?>
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="text-muted small mb-1 font-weight-bold">Filter Kelas</label>
                    <?= Html::dropDownList('filter_kelas', $filterKelas, $listKelas, ['prompt' => '-- Semua Kelas --', 'class' => 'form-control form-control-sm shadow-sm']) ?>
                </div>
                <div class="col-md-2">
                    <?= Html::submitButton('<i class="fas fa-filter mr-1"></i> Terapkan', ['class' => 'btn btn-info btn-sm btn-block font-weight-bold shadow-sm']) ?>
                </div>
                <?php if($filterTahun || $filterKelas): ?>
                <div class="col-md-2">
                    <?= Html::a('<i class="fas fa-sync-alt"></i> Reset', ['rekap-nilai'], ['class' => 'btn btn-outline-danger btn-sm btn-block shadow-sm']) ?>
                </div>
                <?php endif; ?>
            <?= Html::endForm() ?>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-hover table-striped align-middle m-0 text-sm">
                    <thead class="bg-white text-secondary sticky-top shadow-sm" style="z-index: 1;">
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th width="20%">Nama Guru</th>
                            <th width="25%">Mata Pelajaran & Unit</th>
                            <th width="15%">Kelas & Tahun</th>
                            <th width="20%">Progress Input Nilai</th>
                            <th class="text-center" width="15%">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dataProgressGuru)): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-folder-open fa-2x mb-2 opacity-50"></i><br>Belum ada jadwal mengajar / pengampu di unit ini pada tahun ajaran tersebut.</td></tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($dataProgressGuru as $pengampu): ?>
                                <?php 
                                    $dataUnit = \common\models\UnitPendidikan::findOne($pengampu->unit_id);
                                    $namaUnit = $dataUnit ? Html::encode($dataUnit->nama_unit) : 'Unit Tidak Valid';

                                    $totalSantri = \common\models\KelasSantri::find()->where(['kelas_id' => $pengampu->kelas_id])->count();
                                    $sudahDinilai = \common\models\Nilai::find()->where(['pengampu_id' => $pengampu->id])->count();
                                    
                                    $persen = $totalSantri > 0 ? round(($sudahDinilai / $totalSantri) * 100) : 0;
                                    
                                    $barColor = 'bg-danger';
                                    if ($persen >= 100) $barColor = 'bg-success';
                                    elseif ($persen >= 50) $barColor = 'bg-warning';
                                    elseif ($persen > 0) $barColor = 'bg-info';
                                ?>
                                <tr>
                                    <td class="text-center font-weight-bold text-muted"><?= $no++ ?></td>
                                    <td><span class="font-weight-bold text-dark"><?= Html::encode($pengampu->guru->nama_lengkap ?? 'Guru Terhapus') ?></span></td>
                                    <td>
                                        <span class="font-weight-bold text-primary d-block" style="font-size: 1.05rem;"><?= Html::encode($pengampu->mataPelajaran->nama_mapel ?? '-') ?></span>
                                        <span class="badge badge-info shadow-sm mt-1"><i class="fas fa-school mr-1"></i> <?= $namaUnit ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-dark shadow-sm px-2 py-1 mb-1"><?= Html::encode($pengampu->kelas->nama_kelas ?? '-') ?></span><br>
                                        <small class="text-muted font-weight-bold"><?= Html::encode($pengampu->tahunAkademik->nama_tahun ?? '-') ?> (<?= Html::encode($pengampu->tahunAkademik->semester ?? '-') ?>)</small>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <small class="font-weight-bold text-secondary"><?= $sudahDinilai ?> / <?= $totalSantri ?> Santri</small>
                                            <small class="font-weight-bold <?= str_replace('bg-', 'text-', $barColor) ?>"><?= $persen ?>%</small>
                                        </div>
                                        <div class="progress progress-sm shadow-sm" style="border-radius: 5px;">
                                            <div class="progress-bar <?= $barColor ?> progress-bar-striped <?= $persen < 100 && $persen > 0 ? 'progress-bar-animated' : '' ?>" role="progressbar" style="width: <?= $persen ?>%" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($totalSantri == 0): ?>
                                            <span class="badge badge-secondary px-2 py-1">Kelas Kosong</span>
                                        <?php elseif ($persen >= 100): ?>
                                            <span class="badge badge-success px-2 py-1 shadow-sm"><i class="fas fa-check-circle mr-1"></i> Tuntas</span>
                                        <?php elseif ($persen > 0): ?>
                                            <span class="badge badge-warning px-2 py-1 text-dark shadow-sm"><i class="fas fa-spinner fa-spin mr-1"></i> Proses</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger px-2 py-1 shadow-sm"><i class="fas fa-times-circle mr-1"></i> Belum Input</span>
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


    <!-- =================================================================== -->
    <!-- 🌟 TABEL DETAIL REKAPITULASI NILAI AKHIR SANTRI 🌟                  -->
    <!-- =================================================================== -->
    <div class="card card-outline card-secondary shadow-sm mb-3">
        <div class="card-header bg-white">
            <h5 class="card-title font-weight-bold text-dark m-0">
                <i class="fas fa-award text-warning mr-2"></i> Detail Nilai Akhir Santri
            </h5>
        </div>
        <div class="card-body py-3 bg-light">
            <?= Html::beginForm(['rekap-nilai'], 'get', ['class' => 'row align-items-end m-0']) ?>
                <!-- Bawa parameter filter progress sebelumnya -->
                <?= Html::hiddenInput('filter_tahun', $filterTahun) ?>
                <?= Html::hiddenInput('filter_kelas', $filterKelas) ?>

                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="text-muted small mb-1 font-weight-bold">Filter Kelas Ujian</label>
                    <?= Html::dropDownList('kelas_id', $kelas_id, $listKelas, ['prompt' => '-- Semua Kelas --', 'class' => 'form-control form-control-sm shadow-sm']) ?>
                </div>
                <div class="col-md-5 mb-2 mb-md-0">
                    <label class="text-muted small mb-1 font-weight-bold">Cari Nama / NIS Santri</label>
                    <?= Html::textInput('q', $q, ['class' => 'form-control form-control-sm shadow-sm', 'placeholder' => 'Ketik nama atau NIS...']) ?>
                </div>
                <div class="col-md-3">
                    <?= Html::submitButton('<i class="fas fa-search mr-1"></i> Cari Data', ['class' => 'btn btn-primary btn-sm btn-block font-weight-bold shadow-sm']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- TABEL REKAP -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => "{items}\n<div class='p-3 d-flex justify-content-between align-items-center text-muted'>{summary}\n{pager}</div>",
                'tableOptions' => ['class' => 'table table-striped table-hover align-middle m-0 text-sm'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center']],
                    [
                        'label' => 'Identitas Santri',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<span class="font-weight-bold text-dark d-block">'.Html::encode($model->santri->nama_lengkap ?? '-').'</span><span class="text-muted small">NIS: '.($model->santri->nis ?? '-').'</span>';
                        }
                    ],
                    [
                        'label' => 'Mata Pelajaran',
                        'format' => 'raw',
                        'value' => function($model) {
                            $mapel = $model->pengampu->mataPelajaran->nama_mapel ?? '-';
                            $unitId = $model->pengampu->unit_id ?? null;
                            $dataUnit = \common\models\UnitPendidikan::findOne($unitId);
                            $namaUnit = $dataUnit ? $dataUnit->nama_unit : 'Unknown Unit';
                            
                            $badgeColor = ($unitId == 3) ? 'badge-success' : 'badge-primary';
                            return '<span class="font-weight-bold text-dark">'.Html::encode($mapel).'</span><br><span class="badge '.$badgeColor.' shadow-sm mt-1"><i class="fas fa-school mr-1"></i> '.Html::encode($namaUnit).'</span>';
                        }
                    ],
                    [
                        'label' => 'Tugas',
                        'attribute' => 'nilai_tugas',
                        'contentOptions' => ['class' => 'text-center']
                    ],
                    [
                        'label' => 'UTS',
                        'attribute' => 'nilai_uts',
                        'contentOptions' => ['class' => 'text-center']
                    ],
                    [
                        'label' => 'UAS',
                        'attribute' => 'nilai_uas',
                        'contentOptions' => ['class' => 'text-center']
                    ],
                    [
                        'label' => 'N. Akhir',
                        'format' => 'raw',
                        'value' => function($model) {
                            return '<span class="text-primary font-weight-bold" style="font-size: 15px;">' . number_format($model->nilai_akhir, 1) . '</span>';
                        },
                        'contentOptions' => ['class' => 'text-center bg-light']
                    ],
                    [
                        'label' => 'Predikat',
                        'format' => 'raw',
                        'value' => function($model) {
                            $bg = $model->grade == 'A' || $model->grade == 'B' ? 'badge-success' : ($model->grade == 'C' ? 'badge-info' : 'badge-danger');
                            return '<span class="badge ' . $bg . ' px-3 py-1 shadow-sm" style="font-size: 13px;">' . $model->grade . '</span>';
                        },
                        'contentOptions' => ['class' => 'text-center bg-light']
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- 🌟 CSS TAMBAHAN UNTUK STYLING TOMBOL PAGINATION (GESER TABEL) 🌟        -->
<!-- ======================================================================= -->
<style>
    .pagination { margin-bottom: 0; gap: 5px; }
    .pagination li a, .pagination li span {
        border-radius: 50% !important;
        width: 38px;
        height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        background-color: #fff;
        color: #4e73df;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    .pagination li a:hover {
        background-color: #f8f9fc;
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        text-decoration: none;
    }
    .pagination li.active a {
        background-color: #4e73df;
        color: white;
        box-shadow: 0 4px 6px rgba(78,115,223,0.3);
    }
    .pagination li.disabled span {
        color: #858796;
        background-color: #eaecf4;
        box-shadow: none;
    }
    .table-hover tbody tr:hover { background-color: #f8f9fc !important; }
</style>