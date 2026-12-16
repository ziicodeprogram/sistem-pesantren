<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

$this->title = 'Buku Pengeluaran & Penggajian';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="pengeluaran-index">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="font-weight-bold text-dark mb-0"><i class="fas fa-file-invoice-dollar text-danger mr-2"></i> <?= Html::encode($this->title) ?></h3>
            <p class="text-muted mb-0">Catatan arus kas keluar, operasional, dan gaji guru <?= $isPusat ? 'Seluruh Unit' : 'Unit ' . $unitFilter ?>.</p>
        </div>
        <div>
            <a href="<?= Url::to(['create']) ?>" class="btn btn-danger font-weight-bold shadow-sm rounded-pill px-4">
                <i class="fas fa-plus-circle mr-1"></i> Catat Pengeluaran Baru
            </a>
        </div>
    </div>

    <!-- KARTU STATISTIK -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card bg-danger text-white shadow-sm h-100 py-2" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-white-50 text-uppercase mb-1">TOTAL SELURUH PENGELUARAN</div>
                    <div class="h3 mb-0 font-weight-bold">Rp <?= number_format($totalPengeluaran, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-warning text-dark shadow-sm h-100 py-2" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-dark text-uppercase mb-1" style="opacity: 0.7;">KHUSUS PENGGAJIAN GURU & STAF</div>
                    <div class="h3 mb-0 font-weight-bold">Rp <?= number_format($totalGajiGuru, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 KOTAK FILTER (UDAH DIPERBAIKI PAKE BEGINFORM YII2) 🌟 -->
    <div class="card card-outline card-danger shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-body py-3 px-4">
            <?= Html::beginForm(['index'], 'get', ['class' => 'form-inline d-flex align-items-center flex-wrap m-0']) ?>
                <label class="mr-2 font-weight-bold text-muted small"><i class="far fa-calendar-alt mr-1"></i> Dari Tgl:</label>
                <input type="date" name="start_date" value="<?= Html::encode($startDate) ?>" class="form-control form-control-sm mr-3 shadow-sm" required style="width: 155px; border-radius: 6px;">
                
                <label class="mr-2 font-weight-bold text-muted small"><i class="far fa-calendar-check mr-1"></i> Sampai Tgl:</label>
                <input type="date" name="end_date" value="<?= Html::encode($endDate) ?>" class="form-control form-control-sm mr-3 shadow-sm" required style="width: 155px; border-radius: 6px;">
                
                <button type="submit" class="btn btn-danger btn-sm font-weight-bold shadow-sm rounded-pill px-4"><i class="fas fa-filter mr-1"></i> Terapkan</button>
                <a href="<?= Url::to(['index']) ?>" class="btn btn-light btn-sm border shadow-sm rounded-pill px-3 ml-2 text-muted"><i class="fas fa-sync-alt mr-1"></i> Reset</a>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- TABEL DATA -->
    <div class="card shadow-sm border-0" style="border-radius: 12px; border-top: 4px solid #dc3545 !important; overflow: hidden;">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => "{items}\n<div class='p-3 border-top bg-light d-flex justify-content-between align-items-center'>{summary}{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover table-striped align-middle m-0'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center', 'style' => 'width: 5%;']],
                    
                    [
                        'attribute' => 'tanggal',
                        'label' => 'Tanggal Keluar',
                        'format' => ['date', 'php:d M Y'],
                        'headerOptions' => ['style' => 'font-weight: 600; width: 140px;'],
                        'contentOptions' => ['class' => 'font-weight-bold text-secondary'],
                    ],
                    [
                        'attribute' => 'kategori_unit',
                        'label' => 'Unit',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'font-weight: 600; width: 130px;'],
                        'value' => function($model) {
                            $u = $model['kategori_unit'];
                            if ($u === 'MTs') $badge = 'badge-success';
                            elseif ($u === 'MA') $badge = 'badge-info';
                            elseif ($u === 'Madin') $badge = 'badge-warning text-dark font-weight-bold';
                            else $badge = 'badge-primary';
                            return "<span class='badge {$badge} px-2 py-1 shadow-sm font-weight-bold'><i class='fas fa-building mr-1'></i>" . Html::encode($u) . "</span>";
                        }
                    ],
                    [
                        'attribute' => 'jenis_pengeluaran',
                        'label' => 'Jenis / Kategori',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'font-weight: 600;'],
                        'value' => function($model) {
                            $jenis = strtolower((string)$model['jenis_pengeluaran']);
                            $encodedJenis = Html::encode($model['jenis_pengeluaran']);
                            // Cek apakah ada unsur kata gaji atau tunjangan
                            if (strpos($jenis, 'gaji') !== false || strpos($jenis, 'tunjangan') !== false) {
                                return "<span class='font-weight-bold' style='color: #b45309;'><i class='fas fa-user-tie mr-1 text-warning'></i> {$encodedJenis}</span>";
                            }
                            return "<span class='font-weight-bold text-dark'>{$encodedJenis}</span>";
                        }
                    ],
                    [
                        'attribute' => 'keterangan',
                        'label' => 'Rincian Keterangan',
                        'headerOptions' => ['style' => 'font-weight: 600;'],
                        'contentOptions' => ['style' => 'max-width: 300px; white-space: normal;'],
                        'value' => function($model) {
                            return !empty($model['keterangan']) ? $model['keterangan'] : '-';
                        }
                    ],
                    [
                        'attribute' => 'nominal',
                        'label' => 'Nominal Keluar',
                        'format' => 'raw',
                        'headerOptions' => ['class' => 'text-right pr-4', 'style' => 'font-weight: 600; width: 180px;'],
                        'value' => function($model) {
                            return "<span class='text-danger font-weight-bold' style='font-size: 1.05rem;'>- Rp " . number_format($model['nominal'], 0, ',', '.') . "</span>";
                        },
                        'contentOptions' => ['class' => 'text-right pr-4'],
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'template' => '{delete}',
                        'header' => 'Aksi',
                        'headerOptions' => ['class' => 'text-center', 'style' => 'font-weight: 600; width: 90px;'],
                        'buttons' => [
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model['id']], [
                                    'class' => 'btn btn-xs btn-outline-danger shadow-sm rounded font-weight-bold',
                                    'title' => 'Hapus Catatan Pengeluaran',
                                    'data-confirm' => 'Yakin ingin menghapus catatan pengeluaran ini?',
                                    'data-method' => 'post',
                                ]);
                            },
                        ],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>