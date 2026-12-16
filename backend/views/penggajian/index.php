<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

$this->title = 'Data Slip Gaji & Payroll';
$this->params['breadcrumbs'][] = $this->title;

// ========================================================
// 🌟 PECAH BULAN & TAHUN DARI CONTROLLER UNTUK DEFAULT
// ========================================================
// Karena dari Controller format $bulan itu "Agustus 2026", kita pecah jadi 2
$arrBulanVal = explode(' ', $bulan);
$valBulanStr = $arrBulanVal[0] ?? 'Januari';
$valTahunStr = $arrBulanVal[1] ?? date('Y');

$listBulanFilter = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
?>

<div class="penggajian-index">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="font-weight-bold text-dark mb-0"><i class="fas fa-money-check-alt text-info mr-2"></i> <?= Html::encode($this->title) ?></h3>
            <p class="text-muted mb-0">Manajemen Penggajian Guru dan Pegawai <?= $isPusat ? 'Yayasan / Global' : 'Unit ' . Html::encode($unitFilter) ?>.</p>
        </div>
        <div>
            <a href="<?= Url::to(['create']) ?>" class="btn btn-info font-weight-bold shadow-sm rounded-pill px-4">
                <i class="fas fa-plus-circle mr-1"></i> Buat Slip Gaji
            </a>
        </div>
    </div>

    <!-- KOTAK FILTER BULAN & TAHUN (BEBAS KETIK) -->
    <div class="card card-outline card-info shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center">
            
            <!-- 🌟 Sihir JS: Saat disubmit, Bulan & Tahun digabung ke input hidden 'bulan_asli' 🌟 -->
            <?= Html::beginForm(['index'], 'get', [
                'class' => 'form-inline m-0', 
                'onsubmit' => 'document.getElementById("bulan_asli").value = document.getElementById("pilih_bulan").value + " " + document.getElementById("pilih_tahun").value;'
            ]) ?>
                <!-- Input ini yang dikirim ke Controller (Disembunyikan) -->
                <input type="hidden" name="bulan" id="bulan_asli" value="<?= Html::encode($bulan) ?>">

                <label class="mr-2 font-weight-bold text-muted"><i class="fas fa-calendar-alt mr-1"></i> Arsip:</label>
                
                <!-- 1. DROPDOWN BULAN -->
                <select id="pilih_bulan" class="form-control form-control-sm mr-2 font-weight-bold text-dark" required style="border-radius: 6px; width: 140px;">
                    <?php foreach($listBulanFilter as $b): ?>
                        <option value="<?= $b ?>" <?= $b == $valBulanStr ? 'selected' : '' ?>><?= $b ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- 2. KOLOM TAHUN (BEBAS KETIK TANPA BATAS MAKSIMAL/MINIMAL) -->
                <input type="number" id="pilih_tahun" class="form-control form-control-sm mr-3 font-weight-bold text-center text-primary" 
                       value="<?= Html::encode($valTahunStr) ?>" required style="border-radius: 6px; width: 100px;" placeholder="Tahun">
                
                <button type="submit" class="btn btn-info btn-sm font-weight-bold shadow-sm rounded-pill px-4">
                    <i class="fas fa-search mr-1"></i> Tampilkan
                </button>
            <?= Html::endForm() ?>

            <!-- Total Gaji Bulan Ini (Dihitung penuh dari SQL di Controller, bukan hanya halaman aktif) -->
            <?php
            if (!isset($totalBulanIni)) {
                $qTot = (new \yii\db\Query())->from('penggajian')->where(['bulan_gaji' => $bulan]);
                if (!$isPusat) {
                    $qTot->andWhere(['kategori_unit' => $unitFilter]);
                }
                $totalBulanIni = (float)($qTot->sum('total_terima') ?: 0);
            }
            ?>
            <h5 class="m-0 font-weight-bold text-dark">
                Total Bulan Terpilih: <span class="text-success">Rp <?= number_format($totalBulanIni, 0, ',', '.') ?></span>
            </h5>
        </div>
    </div>

    <!-- TABEL DATA PENGGAJIAN -->
    <div class="card shadow-sm border-0" style="border-radius: 12px; border-top: 4px solid #17a2b8 !important; overflow: hidden;">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => "{items}\n<div class='p-3'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover table-striped align-middle m-0'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 5%;']],
                    
                    [
                        'attribute' => 'tanggal',
                        'label' => 'Tanggal Cetak',
                        'format' => ['date', 'php:d M Y'],
                        'contentOptions' => ['class' => 'font-weight-bold text-secondary align-middle'],
                    ],
                    [
                        'attribute' => 'no_reff',
                        'label' => 'No. Referensi',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='font-weight-bold text-dark'><i class='fas fa-receipt text-muted mr-1'></i> " . Html::encode($model['no_reff']) . "</span>";
                        },
                        'contentOptions' => ['class' => 'align-middle'],
                    ],
                    [
                        'attribute' => 'kategori_unit',
                        'label' => 'Unit',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='badge badge-dark px-2 py-1'>" . Html::encode($model['kategori_unit']) . "</span>";
                        },
                        'contentOptions' => ['class' => 'align-middle'],
                    ],
                    [
                        'attribute' => 'nama_guru',
                        'label' => 'Nama Penerima',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<div class='font-weight-bold text-primary'>" . Html::encode($model['nama_guru']) . "</div><small class='text-muted'>" . Html::encode($model['jabatan']) . "</small>";
                        },
                        'contentOptions' => ['class' => 'align-middle'],
                    ],
                    [
                        'attribute' => 'total_terima',
                        'label' => 'Take Home Pay',
                        'format' => 'raw',
                        'value' => function($model) {
                            return "<span class='text-success font-weight-bold' style='font-size: 1.1rem;'>Rp " . number_format($model['total_terima'], 0, ',', '.') . "</span>";
                        },
                        'contentOptions' => ['class' => 'text-right pr-4 align-middle'],
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'template' => '{cetak} {delete}',
                        'buttons' => [
                            'cetak' => function ($url, $model) {
                                return Html::a('<i class="fas fa-print"></i> Cetak', ['cetak', 'id' => $model['id']], [
                                    'class' => 'btn btn-sm btn-primary shadow-sm rounded-pill font-weight-bold mr-1',
                                    'target' => '_blank',
                                    'data-toggle' => 'tooltip',
                                    'title' => 'Cetak Slip Gaji'
                                ]);
                            },
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model['id']], [
                                    'class' => 'btn btn-sm btn-outline-danger shadow-sm rounded-pill font-weight-bold',
                                    'data-confirm' => 'Yakin ingin membatalkan/menghapus slip gaji ini?',
                                    'data-method' => 'post',
                                    'data-toggle' => 'tooltip',
                                    'title' => 'Hapus'
                                ]);
                            },
                        ],
                        'contentOptions' => ['class' => 'text-center align-middle', 'style' => 'width: 15%;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>