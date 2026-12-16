<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user->role ?? '')));

// =========================================================================
// 🌟 1. DETEKSI ROLE YANG BENAR 🌟
// =========================================================================
$isSuperAdmin     = ($user instanceof \common\models\User) ? $user->isSuperAdmin() : in_array($role, ['admin', 'superadmin', '1'], true);
$isUnitAdmin      = ($user instanceof \common\models\User) ? $user->isUnitAdmin() : (strpos($role, 'admin_') === 0);
$isBendaharaPusat = ($user instanceof \common\models\User) ? $user->isBendaharaPusat() : in_array($role, ['bendahara_pusat', 'bendahara'], true);
$isBendaharaUnit  = ($user instanceof \common\models\User) ? $user->isBendaharaUnit() : (strpos($role, 'bendahara_') === 0 && !$isBendaharaPusat);
$isBendahara      = ($isBendaharaPusat || $isBendaharaUnit);

// Anggap Admin & Bendahara sebagai "Tim Manajemen"
$isAdmin = ($isSuperAdmin || $isUnitAdmin || $isBendahara);

$this->title = $isAdmin ? 'Manajemen Tagihan Santri' : 'Portal Tagihan Pembayaran';
$this->params['breadcrumbs'][] = $this->title;

// Keamanan data sekarang 100% di-handle murni oleh TagihanSearch.php

// =========================================================================
// 2. FILTER RENTANG TANGGAL
// =========================================================================
$startDate = Yii::$app->request->get('start_date');
$endDate = Yii::$app->request->get('end_date');

if (!empty($startDate) && !empty($endDate)) {
    $dataProvider->query->andFilterWhere(['between', 'tagihan.jatuh_tempo', $startDate, $endDate]);
}

// =========================================================================
// 3. KALKULASI STATISTIK KEUANGAN REAL-TIME (SINGLE SQL AGGREGATE - ANTI OOM)
// =========================================================================
$paidSubQuery = (new \yii\db\Query())
    ->select([
        'tagihan_id',
        'total_paid' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN status_transaksi = 'Success' THEN nominal_bayar ELSE 0 END), 0)"),
    ])
    ->from('pembayaran')
    ->groupBy('tagihan_id');

$filteredBase = clone $dataProvider->query;
$filteredBase->orderBy(null)->limit(null)->offset(null)->with([]);
$filteredBase->select(['tagihan.id', 'tagihan.nominal', 'tagihan.status_tagihan'])->distinct();

$statsRow = (new \yii\db\Query())
    ->select([
        'total_count'   => new \yii\db\Expression('COUNT(*)'),
        'total_nominal' => new \yii\db\Expression('COALESCE(SUM(t.nominal), 0)'),
        'count_lunas'   => new \yii\db\Expression("COALESCE(SUM(CASE WHEN t.status_tagihan = 'Lunas' OR GREATEST(0, t.nominal - COALESCE(p.total_paid, 0)) <= 0 THEN 1 ELSE 0 END), 0)"),
        'count_cicilan' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN t.status_tagihan != 'Lunas' AND GREATEST(0, t.nominal - COALESCE(p.total_paid, 0)) > 0 AND (t.status_tagihan = 'Cicilan' OR COALESCE(p.total_paid, 0) > 0) THEN 1 ELSE 0 END), 0)"),
        'count_belum'   => new \yii\db\Expression("COALESCE(SUM(CASE WHEN t.status_tagihan != 'Lunas' AND t.status_tagihan != 'Cicilan' AND COALESCE(p.total_paid, 0) <= 0 THEN 1 ELSE 0 END), 0)"),
        'nominal_lunas' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN t.status_tagihan = 'Lunas' OR GREATEST(0, t.nominal - COALESCE(p.total_paid, 0)) <= 0 THEN t.nominal ELSE LEAST(t.nominal, COALESCE(p.total_paid, 0)) END), 0)"),
        'nominal_belum' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN t.status_tagihan = 'Lunas' THEN 0 ELSE GREATEST(0, t.nominal - COALESCE(p.total_paid, 0)) END), 0)"),
    ])
    ->from(['t' => $filteredBase])
    ->leftJoin(['p' => $paidSubQuery], 'p.tagihan_id = t.id')
    ->one();

$nominalBelum       = (float)($statsRow['nominal_belum'] ?? 0);
$countBelum         = (int)($statsRow['count_belum'] ?? 0);
$nominalLunas       = (float)($statsRow['nominal_lunas'] ?? 0);
$countLunas         = (int)($statsRow['count_lunas'] ?? 0);
$countCicilan       = (int)($statsRow['count_cicilan'] ?? 0);
$totalNominalGlobal = (float)($statsRow['total_nominal'] ?? 0);
$totalTagihanCount  = (int)($statsRow['total_count'] ?? 0);

// Preload jumlah terbayar khusus halaman aktif GridView (1 query, hilangkan 2N loop per baris)
$pageModels = $dataProvider->getModels();
$pageTagihanIds = array_map(static function ($m) { return (int)$m->id; }, $pageModels);
$paidMap = [];
if (!empty($pageTagihanIds)) {
    $paidRows = (new \yii\db\Query())
        ->select([
            'tagihan_id',
            'total_paid' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN status_transaksi = 'Success' THEN nominal_bayar ELSE 0 END), 0)"),
        ])
        ->from('pembayaran')
        ->where(['tagihan_id' => $pageTagihanIds])
        ->groupBy('tagihan_id')
        ->all();
    foreach ($paidRows as $pr) {
        $paidMap[(int)$pr['tagihan_id']] = (float)$pr['total_paid'];
    }
}
?>

<div class="tagihan-index">

    <!-- KARTU STATISTIK KEUANGAN -->
    <div class="row mb-4">
        
        <!-- KARTU 1: BELUM BAYAR & SISA CICILAN -->
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card border-left-danger shadow-sm h-100 py-2 bg-white hover-card" style="border-radius: 12px; border-left-width: 5px !important;">
                <div class="card-body py-2 px-3">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Total Sisa Piutang</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($nominalBelum, 0, ',', '.') ?></div>
                            <small class="text-muted font-weight-bold">
                                <i class="fas fa-exclamation-circle text-danger mr-1"></i> <?= $countBelum ?> Belum Bayar
                                <?php if ($countCicilan > 0): ?>
                                    <span class="badge badge-warning text-dark ml-1"><i class="fas fa-coins mr-1"></i><?= $countCicilan ?> Sedang Dicicil</span>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div class="col-auto"><i class="fas fa-times-circle fa-2x text-danger" style="opacity: 0.25;"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KARTU 2: TOTAL DANA MASUK -->
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="card border-left-success shadow-sm h-100 py-2 bg-white hover-card" style="border-radius: 12px; border-left-width: 5px !important;">
                <div class="card-body py-2 px-3">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Dana Masuk Kasir</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($nominalLunas, 0, ',', '.') ?></div>
                            <small class="text-muted font-weight-bold"><i class="fas fa-check-circle text-success mr-1"></i> <?= $countLunas ?> Lunas Penuh (Kasir & Online)</small>
                        </div>
                        <div class="col-auto"><i class="fas fa-check-circle fa-2x text-success" style="opacity: 0.25;"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KARTU 3: TOTAL GLOBAL -->
        <div class="col-xl-4 col-md-12 mb-3">
            <div class="card border-left-primary shadow-sm h-100 py-2 bg-white hover-card" style="border-radius: 12px; border-left-width: 5px !important;">
                <div class="card-body py-2 px-3">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Nilai Tagihan Global</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($totalNominalGlobal, 0, ',', '.') ?></div>
                            <small class="text-muted font-weight-bold"><i class="fas fa-file-invoice text-primary mr-1"></i> Total <?= $totalTagihanCount ?> Data Riwayat</small>
                        </div>
                        <div class="col-auto"><i class="fas fa-calculator fa-2x text-primary" style="opacity: 0.25;"></i></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- ========================================================= -->
    <!-- KOTAK PENCARIAN & FILTER FLEKSIBEL -->
    <!-- ========================================================= -->
    <?php
        // 🌟 FIX KEBOCORAN ROLE PADA DROPDOWN KELAS 🌟
        $queryKelas = \common\models\Kelas::find();
        
        // Jika yang login BUKAN Pusat (artinya Unit Admin / Bendahara Unit)
        if (!$isSuperAdmin && !$isBendaharaPusat && ($isUnitAdmin || $isBendaharaUnit)) {
            // Ekstrak ID Unit dari role (Misal: admin_1 -> 1, bendahara_3 -> 3)
            $unitIdFilter = (int) preg_replace('/[^0-9]/', '', $role);
            
            // Kunci pencarian kelas khusus untuk unitnya saja!
            if ($unitIdFilter > 0) {
                $queryKelas->andWhere(['unit_id' => $unitIdFilter]);
            }
        }
        
        // Ambil data kelas yang sudah disaring secara ketat
        $dataKelas = \yii\helpers\ArrayHelper::map($queryKelas->all(), 'id', 'nama_kelas');
        
        $kelasFilter = Yii::$app->request->get('kelas_id');
        $statusFilter = Yii::$app->request->get('TagihanSearch')['status_tagihan'] ?? '';
    ?>
    <div class="card card-outline card-success shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-body py-3 px-4">
            <form method="GET" action="<?= Url::to(['index']) ?>">
                <?php
                $queryParams = Yii::$app->request->queryParams;
                unset($queryParams['start_date'], $queryParams['end_date'], $queryParams['kelas_id']);
                // Sembunyikan parameter bawaan gridview agar tidak hilang
                foreach ($queryParams as $key => $value) {
                    if (is_array($value)) {
                        foreach ($value as $k => $v) { echo Html::hiddenInput($key . '[' . $k . ']', $v); }
                    } else {
                        echo Html::hiddenInput($key, $value);
                    }
                }
                ?>
                <div class="row align-items-end">
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="mb-0 font-weight-bold text-muted" style="font-size: 13px;">Mulai Tgl</label>
                        <input type="date" name="start_date" value="<?= Html::encode($startDate) ?>" class="form-control form-control-sm" style="border-radius: 6px;">
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="mb-0 font-weight-bold text-muted" style="font-size: 13px;">Sampai Tgl</label>
                        <input type="date" name="end_date" value="<?= Html::encode($endDate) ?>" class="form-control form-control-sm" style="border-radius: 6px;">
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="mb-0 font-weight-bold text-muted" style="font-size: 13px;">Filter Kelas</label>
                        <?= Html::dropDownList('kelas_id', $kelasFilter, $dataKelas, ['prompt' => '-- Semua Kelas --', 'class' => 'form-control form-control-sm', 'style' => 'border-radius: 6px;']) ?>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="mb-0 font-weight-bold text-muted" style="font-size: 13px;">Status Tagihan</label>
                        <?= Html::dropDownList('TagihanSearch[status_tagihan]', $statusFilter, ['Belum Bayar' => 'Belum Bayar', 'Cicilan' => 'Cicilan', 'Lunas' => 'Lunas'], ['prompt' => '-- Semua Status --', 'class' => 'form-control form-control-sm', 'style' => 'border-radius: 6px;']) ?>
                    </div>
                    <div class="col-md-3 mt-2 mt-md-0">
                        <button type="submit" class="btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3 mr-1">
                            <i class="fas fa-filter mr-1"></i> Terapkan
                        </button>
                        <a href="<?= Url::to(['index']) ?>" class="btn btn-light border btn-sm font-weight-bold shadow-sm rounded-pill px-2 text-muted">
                            <i class="fas fa-sync-alt"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- FORM UTAMA -->
    <?= Html::beginForm(['checkout'], 'post', ['id' => 'form-utama']) ?>

    <div class="row mb-3 align-items-center">
        <div class="col-md-3">
            <h3 class="font-weight-bold text-dark mb-0"><i class="fas fa-file-invoice-dollar text-success mr-2"></i> <?= Html::encode($this->title) ?></h3>
        </div>
        
        <?php
            // Membangun URL Download Excel yang membawa semua saringan aktif
            $exportParams = Yii::$app->request->queryParams;
            $exportParams[0] = 'export-excel'; 
            $urlExport = Url::to($exportParams);
        ?>
        
        <div class="col-md-9 text-md-right mt-2 mt-md-0">
            <?php if ($isAdmin): ?>
                
                <!-- 🌟 TOMBOL EKSPOR EXCEL 🌟 -->
                <a href="<?= $urlExport ?>" target="_blank" data-pjax="0" class="btn btn-warning font-weight-bold shadow-sm rounded-pill px-3 mr-1 mb-1 text-dark" title="Download data yang tampil di layar ke Excel">
                    <i class="fas fa-file-excel mr-1"></i> Ekspor Rekap Excel
                </a>
                
                <?= Html::a('<i class="fas fa-magic mr-1"></i> Generate Massal', ['generate-massal'], ['class' => 'btn btn-primary font-weight-bold shadow-sm rounded-pill px-3 mr-1 mb-1']) ?>
                <?= Html::a('<i class="fas fa-plus-circle mr-1"></i> Buat Manual', ['create'], ['class' => 'btn btn-success font-weight-bold shadow-sm rounded-pill px-3 mr-1 mb-1']) ?>
                
                <button type="button" id="btn-hapus-massal" class="btn btn-danger font-weight-bold shadow-sm rounded-pill px-3 mb-1">
                    <i class="fas fa-trash-alt mr-1"></i> Hapus Terpilih
                </button>
            <?php else: ?>
                <button type="submit" class="btn btn-danger btn-lg font-weight-bold shadow-sm rounded-pill px-4">
                    <i class="fas fa-shopping-basket mr-1"></i> BAYAR SEKALIGUS (CHECKOUT)
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- TABEL UTAMA -->
    <div class="card card-outline card-success shadow-sm" style="border-radius: 12px; border-top-width: 4px;">
        <div class="card-body p-0 table-responsive">
            
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class='card-footer bg-white d-flex justify-content-center align-items-center py-4 border-top-0'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover table-striped align-middle bg-white m-0'],
                'pager' => [
                    'options' => ['class' => 'pagination pagination-md m-0'],
                    'linkContainerOptions' => ['class' => 'page-item mx-1'],
                    'linkOptions' => ['class' => 'page-link rounded shadow-sm font-weight-bold text-success', 'style' => 'border: 1px solid #dee2e6;'],
                    'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link rounded text-muted bg-light', 'style' => 'border: 1px solid #dee2e6;'],
                    'prevPageLabel' => '<i class="fas fa-chevron-left mr-1"></i> Sebelumnya',
                    'nextPageLabel' => 'Selanjutnya <i class="fas fa-chevron-right ml-1"></i>',
                ],
                'columns' => [
                    
                    [
                        'class' => 'yii\grid\CheckboxColumn',
                        'checkboxOptions' => function($model) {
                            return [
                                'value' => $model->id,
                                'disabled' => ($model->status_tagihan === 'Lunas'),
                                'class' => 'cb-tagihan'
                            ];
                        },
                        'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 4%;'],
                    ],

                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 5%;']],

                    [
                        'attribute' => 'santri_id',
                        'label' => 'Identitas Santri',
                        'format' => 'raw',
                        'filter' => $isAdmin, 
                        'value' => function($model) {
                            $namaSantri = $model->santri ? Html::encode($model->santri->nama_lengkap) : '<span class="text-danger font-italic">Data Terhapus</span>';
                            $nis = $model->santri ? Html::encode($model->santri->nis) : '-';
                            return "<div class='font-weight-bold text-dark' style='font-size: 1.05rem;'>{$namaSantri}</div>" . 
                                   "<small class='text-muted font-weight-bold'><i class='fas fa-id-card mr-1'></i> NIS: {$nis}</small>";
                        },
                        'contentOptions' => ['class' => 'align-middle'],
                    ],

                    [
                        'attribute' => 'jenis_tagihan',
                        'contentOptions' => ['class' => 'align-middle font-weight-bold text-secondary'],
                    ],

                    [
                        'attribute' => 'nominal',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='text-success font-weight-bold' style='font-size: 1.1rem;'>Rp " . number_format($model->nominal, 0, ',', '.') . "</span>";
                        },
                        'contentOptions' => ['class' => 'align-middle'],
                    ],

                    [
                        'attribute' => 'jatuh_tempo',
                        'format' => ['date', 'php:d F Y'],
                        'contentOptions' => ['class' => 'align-middle text-muted font-weight-bold'],
                    ],

                    [
                        'attribute' => 'status_tagihan',
                        'format' => 'raw',
                        'value' => function($model) use ($paidMap) {
                            $paid = $paidMap[(int)$model->id] ?? 0.0;
                            $nominal = (float)$model->nominal;
                            $sisaVal = max(0.0, $nominal - $paid);
                            $persen = $nominal > 0 ? min(100, max(0, (int)round(($paid / $nominal) * 100))) : 100;

                            if ($model->status_tagihan == 'Lunas') {
                                return "<span class='badge badge-success px-3 py-2 shadow-sm rounded-pill font-weight-bold'><i class='fas fa-check-circle mr-1'></i> LUNAS</span>";
                            } elseif ($model->status_tagihan == 'Cicilan' || $paid > 0) {
                                $terbayar = number_format($paid, 0, ',', '.');
                                $sisa = number_format($sisaVal, 0, ',', '.');
                                return "<span class='badge badge-warning text-dark px-3 py-1 shadow-sm rounded-pill font-weight-bold'><i class='fas fa-coins mr-1'></i> CICILAN ({$persen}%)</span>" .
                                       "<div class='small text-muted font-weight-bold mt-1'>Masuk: <span class='text-success'>Rp {$terbayar}</span></div>" .
                                       "<div class='small font-weight-bold text-danger'>Sisa: Rp {$sisa}</div>";
                            } else {
                                return "<span class='badge badge-danger px-3 py-2 shadow-sm rounded-pill font-weight-bold'><i class='fas fa-times-circle mr-1'></i> BELUM BAYAR</span>";
                            }
                        },
                        'contentOptions' => ['class' => 'align-middle text-center', 'style' => 'width: 16%;'],
                        'filter' => ['Belum Bayar' => 'Belum Bayar', 'Cicilan' => 'Cicilan', 'Lunas' => 'Lunas'],
                    ],

                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'headerOptions' => ['class' => 'text-center'],
                        'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 16%;'],
                        
                        'template' => $isAdmin ? 
                            '<div class="btn-group mb-2 shadow-sm">{view}{update}{delete}</div> <br> {bayarkasir} {bayar} {cek} {cetak} {batal}' 
                            : '{bayar} {cek} {cetak} {batal}',
                        
                        'buttons' => [
                            'bayarkasir' => function ($url, $model) use ($isAdmin, $paidMap) {
                                if ($isAdmin && $model->status_tagihan !== 'Lunas') {
                                    $namaSantri = $model->santri ? Html::encode($model->santri->nama_lengkap) : 'Santri';
                                    $nis = $model->santri ? Html::encode($model->santri->nis) : '-';
                                    $terbayar = $paidMap[(int)$model->id] ?? 0.0;
                                    $sisa = max(0.0, (float)$model->nominal - $terbayar);
                                    return Html::button('<i class="fas fa-hand-holding-usd mr-1"></i> Bayar / Cicil', [
                                        'type' => 'button',
                                        'class' => 'btn btn-sm btn-success font-weight-bold shadow-sm d-block mb-1 rounded btn-trigger-bayar-kasir text-white',
                                        'style' => 'width: 100%; font-size: 11.5px;',
                                        'data-id' => $model->id,
                                        'data-santri' => $namaSantri,
                                        'data-nis' => $nis,
                                        'data-jenis' => Html::encode($model->jenis_tagihan),
                                        'data-nominal' => (float)$model->nominal,
                                        'data-terbayar' => $terbayar,
                                        'data-sisa' => $sisa,
                                    ]);
                                }
                                return '';
                            },
                            'bayar' => function ($url, $model) {
                                if ($model->status_tagihan !== 'Lunas') {
                                    return Html::a('<i class="fas fa-wallet mr-1"></i> Midtrans', ['bayar', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-outline-primary font-weight-bold shadow-sm d-block mb-1 rounded',
                                        'style' => 'font-size: 11px;',
                                        'data-method' => 'post',
                                    ]);
                                }
                                return '';
                            },
                            'cek' => function ($url, $model) {
                                if ($model->status_tagihan !== 'Lunas') {
                                    return Html::a('<i class="fas fa-sync-alt mr-1"></i> Cek Status', ['cek-status', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-info font-weight-bold shadow-sm text-white d-block mb-1 rounded',
                                        'style' => 'font-size: 11px;',
                                        'data-method' => 'post',
                                    ]);
                                }
                                return '';
                            },
                            'cetak' => function ($url, $model) use ($paidMap) {
                                $paid = $paidMap[(int)$model->id] ?? 0.0;
                                if ($model->status_tagihan === 'Lunas' || $paid > 0) {
                                    return Html::a('<i class="fas fa-print mr-1"></i> Cetak Struk', ['cetak-struk', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-outline-success font-weight-bold shadow-sm d-block mb-1 rounded',
                                        'style' => 'font-size: 11px;',
                                        'target' => '_blank', 'data-pjax' => '0',
                                    ]);
                                }
                                return '';
                            },
                            'batal' => function ($url, $model) use ($paidMap) {
                                $isTopUp = \common\models\Tagihan::isTopUpJenis($model->jenis_tagihan);
                                $paid = $paidMap[(int)$model->id] ?? 0.0;
                                if ($model->status_tagihan === 'Belum Bayar' && $isTopUp && $paid <= 0) {
                                    return Html::a('<i class="fas fa-times mr-1"></i> Batalkan', ['batalkan-topup', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-outline-danger font-weight-bold shadow-sm d-block mt-1 rounded',
                                        'style' => 'font-size: 11px;',
                                        'data-confirm' => 'Yakin ingin membatalkan tagihan ini?', 'data-method' => 'post',
                                    ]);
                                }
                                return '';
                            },
                            'view' => function ($url, $model) {
                                return Html::a('<i class="fas fa-eye"></i>', $url, ['class' => 'btn btn-sm btn-light border', 'title' => 'Lihat Detail']);
                            },
                            'update' => function ($url, $model) {
                                return Html::a('<i class="fas fa-edit text-warning"></i>', $url, ['class' => 'btn btn-sm btn-light border', 'title' => 'Edit Data']);
                            },
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash text-danger"></i>', $url, [
                                    'class' => 'btn btn-sm btn-light border', 'title' => 'Hapus Data',
                                    'data-confirm' => 'Yakin ingin menghapus tagihan ini secara permanen?', 'data-method' => 'post',
                                ]);
                            },
                        ],
                    ],
                ],
            ]); ?>

        </div>
    </div>

    <?= Html::endForm() ?>
</div>

<!-- ========================================================================= -->
<!-- 🌟 MODAL BENDAHARA: PENCATATAN PEMBAYARAN KASIR & CICILAN 🌟 -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalBayarKasir" tabindex="-1" aria-labelledby="modalBayarKasirLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title font-weight-bold" id="modalBayarKasirLabel">
                    <i class="fas fa-cash-register mr-2"></i> Catat Pembayaran Kasir / Cicilan
                </h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= Html::beginForm(['tagihan/bayar-kasir'], 'post', ['id' => 'form-bayar-kasir']) ?>
            <input type="hidden" name="tagihan_id" id="kasir-tagihan-id">
            
            <div class="modal-body p-4">
                
                <!-- KOTAK INFO TAGIHAN & SANTRI -->
                <div class="card bg-light border-0 p-3 mb-3" style="border-radius: 12px;">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted font-weight-bold small">Nama Santri:</span>
                        <span class="font-weight-bold text-dark" id="kasir-info-santri">-</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted font-weight-bold small">NIS:</span>
                        <span class="font-weight-bold text-secondary" id="kasir-info-nis">-</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted font-weight-bold small">Jenis Tagihan:</span>
                        <span class="font-weight-bold text-primary" id="kasir-info-jenis">-</span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Total Tagihan:</span>
                        <span class="font-weight-bold text-dark" id="kasir-info-total">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Sudah Terbayar:</span>
                        <span class="font-weight-bold text-success" id="kasir-info-terbayar">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted font-weight-bold small">Sisa Tagihan:</span>
                        <span class="font-weight-bold text-danger h6 mb-0" id="kasir-info-sisa">Rp 0</span>
                    </div>
                </div>

                <!-- PILIHAN TIPE PEMBAYARAN: LUNAS VS CICILAN -->
                <div class="form-group mb-3">
                    <label class="font-weight-bold text-dark small mb-2">Tipe Pembayaran:</label>
                    <div class="d-flex gap-3">
                        <div class="custom-control custom-radio mr-3">
                            <input type="radio" id="radio-bayar-lunas" name="tipe_kasir" class="custom-control-input" value="lunas" checked>
                            <label class="custom-control-label font-weight-bold" for="radio-bayar-lunas" style="cursor: pointer;">
                                Lunasi Sisa Tagihan
                            </label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input type="radio" id="radio-bayar-cicil" name="tipe_kasir" class="custom-control-input" value="cicil">
                            <label class="custom-control-label font-weight-bold text-warning" for="radio-bayar-cicil" style="cursor: pointer;">
                                Bayar Cicilan (Sebagian)
                            </label>
                        </div>
                    </div>
                </div>

                <!-- INPUT NOMINAL BAYAR -->
                <div class="form-group mb-3">
                    <label class="font-weight-bold text-dark small" for="kasir-nominal-bayar">
                        Nominal Pembayaran Diterima (Rp):
                    </label>
                    <div class="input-group shadow-sm" style="border-radius: 8px; overflow: hidden;">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white font-weight-bold text-success border-right-0">Rp</span>
                        </div>
                        <input type="number" 
                               name="nominal_bayar" 
                               id="kasir-nominal-bayar" 
                               class="form-control form-control-lg font-weight-bold text-success" 
                               required 
                               min="1000" 
                               step="1000" 
                               placeholder="0"
                               style="font-size: 1.3rem;">
                    </div>
                    <small class="text-muted mt-1 d-block" id="kasir-nominal-helper">
                        *Otomatis terisi seluruh sisa tagihan. Ubah angka ini jika santri ingin mencicil.
                    </small>
                </div>

                <!-- TOMBOL PRESET CICILAN -->
                <div class="form-group mb-3" id="kasir-preset-container" style="display: none;">
                    <label class="text-muted small font-weight-bold mb-1">Preset Nominal Cicilan Cepat:</label>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-kasir-preset" data-persen="0.25">25% Sisa</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-kasir-preset" data-persen="0.5">50% Sisa</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-kasir-preset" data-persen="0.75">75% Sisa</button>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 btn-kasir-nominal-preset" data-nom="50000">Rp 50rb</button>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 btn-kasir-nominal-preset" data-nom="100000">Rp 100rb</button>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 btn-kasir-nominal-preset" data-nom="200000">Rp 200rb</button>
                        <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-2 py-1 btn-kasir-preset" data-persen="1">100% (Lunas)</button>
                    </div>
                </div>

                <!-- METODE PEMBAYARAN & WAKTU -->
                <div class="row">
                    <div class="col-md-6 form-group mb-3">
                        <label class="font-weight-bold text-dark small">Metode Pembayaran:</label>
                        <select name="metode_pembayaran" class="form-control" style="border-radius: 6px;">
                            <option value="Kasir / Tunai">Kasir / Tunai</option>
                            <option value="Transfer Bank (Manual)">Transfer Bank (Manual)</option>
                            <option value="QRIS Kasir">QRIS Kasir</option>
                            <option value="Lainnya">Lainnya...</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group mb-3">
                        <label class="font-weight-bold text-dark small">Waktu Bayar:</label>
                        <input type="datetime-local" 
                               name="waktu_bayar" 
                               value="<?= date('Y-m-d\TH:i') ?>" 
                               class="form-control" 
                               style="border-radius: 6px;">
                    </div>
                </div>

                <!-- CATATAN / KETERANGAN -->
                <div class="form-group mb-0">
                    <label class="font-weight-bold text-dark small">Catatan Kasir (Opsional):</label>
                    <input type="text" 
                           name="keterangan" 
                           class="form-control form-control-sm" 
                           placeholder="Contoh: Cicilan ke-1 dari Bu Fatimah" 
                           style="border-radius: 6px;">
                </div>

            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-secondary rounded-pill px-4 font-weight-bold" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success rounded-pill px-5 font-weight-bold shadow-sm">
                    <i class="fas fa-check-circle mr-1"></i> Simpan Pembayaran
                </button>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>
</div>

<?php
$urlDeleteMassal = Url::to(['delete-massal']);
$js = <<<JS
    // 1. Logika Hapus Massal
    $('#btn-hapus-massal').on('click', function(e) {
        e.preventDefault();
        var count = $('.cb-tagihan:checked').length;
        if (count === 0) {
            alert('Pilih minimal 1 tagihan yang ingin dihapus dengan mencentang kotak di sebelah kiri tabel!');
            return;
        }
        if (confirm('YAKIN INGIN MENGHAPUS ' + count + ' TAGIHAN YANG DIPILIH?\\n\\nCatatan: Tagihan yang statusnya sudah LUNAS otomatis diabaikan demi keamanan data.')) {
            var form = $('#form-utama');
            form.attr('action', '{$urlDeleteMassal}');
            form.submit();
        }
    });

    // 2. Logika Modal Bayar Kasir / Cicilan
    var currentSisaTagihan = 0;

    $('.btn-trigger-bayar-kasir').on('click', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var santri = $(this).data('santri');
        var nis = $(this).data('nis');
        var jenis = $(this).data('jenis');
        var nominal = parseFloat($(this).data('nominal')) || 0;
        var terbayar = parseFloat($(this).data('terbayar')) || 0;
        var sisa = parseFloat($(this).data('sisa')) || 0;

        currentSisaTagihan = sisa;

        $('#kasir-tagihan-id').val(id);
        $('#kasir-info-santri').text(santri);
        $('#kasir-info-nis').text(nis);
        $('#kasir-info-jenis').text(jenis);
        $('#kasir-info-total').text('Rp ' + nominal.toLocaleString('id-ID'));
        $('#kasir-info-terbayar').text('Rp ' + terbayar.toLocaleString('id-ID'));
        $('#kasir-info-sisa').text('Rp ' + sisa.toLocaleString('id-ID'));

        // Reset radio ke lunas dan nominal ke sisa
        $('#radio-bayar-lunas').prop('checked', true);
        $('#kasir-preset-container').hide();
        $('#kasir-nominal-bayar').val(sisa).attr('max', sisa);

        // Buka modal (kompatibel Bootstrap 4 / 5)
        if (typeof $('#modalBayarKasir').modal === 'function') {
            $('#modalBayarKasir').modal('show');
        } else {
            var myModal = new bootstrap.Modal(document.getElementById('modalBayarKasir'));
            myModal.show();
        }
    });

    // Toggle radio tipe pembayaran
    $('input[name="tipe_kasir"]').on('change', function() {
        if ($(this).val() === 'lunas') {
            $('#kasir-nominal-bayar').val(currentSisaTagihan);
            $('#kasir-preset-container').slideUp(200);
            $('#kasir-nominal-helper').text('*Otomatis terisi seluruh sisa tagihan.');
        } else {
            $('#kasir-preset-container').slideDown(200);
            $('#kasir-nominal-helper').text('*Ketik nominal cicilan yang disetorkan atau pilih preset di bawah.');
            $('#kasir-nominal-bayar').focus();
        }
    });

    // Preset persentase
    $('.btn-kasir-preset').on('click', function(e) {
        e.preventDefault();
        var persen = parseFloat($(this).data('persen')) || 1;
        var nominalHasil = Math.round(currentSisaTagihan * persen);
        $('#kasir-nominal-bayar').val(nominalHasil);
    });

    // Preset nominal langsung
    $('.btn-kasir-nominal-preset').on('click', function(e) {
        e.preventDefault();
        var nom = parseFloat($(this).data('nom')) || 0;
        if (nom > currentSisaTagihan) nom = currentSisaTagihan;
        $('#kasir-nominal-bayar').val(nom);
    });

    // Validasi submit form kasir
    $('#form-bayar-kasir').on('submit', function(e) {
        var inputVal = parseFloat($('#kasir-nominal-bayar').val()) || 0;
        if (inputVal <= 0) {
            e.preventDefault();
            alert('Nominal pembayaran harus lebih besar dari Rp 0!');
            return false;
        }
        if (inputVal > currentSisaTagihan) {
            e.preventDefault();
            alert('Nominal pembayaran (Rp ' + inputVal.toLocaleString('id-ID') + ') tidak boleh melebihi sisa tagihan (Rp ' + currentSisaTagihan.toLocaleString('id-ID') + ')!');
            return false;
        }
    });
JS;
$this->registerJs($js);
?>