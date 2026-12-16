<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

$this->title = 'Pemasukan Eksternal (BOS/Donasi)';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="pemasukan-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="font-weight-bold text-dark"><i class="fas fa-hand-holding-usd text-primary mr-2"></i> <?= Html::encode($this->title) ?></h3>
            <p class="text-muted">Catatan Dana BOS, Bantuan Pemerintah, Donatur, dan Infaq untuk <?= $isPusat ? 'Seluruh Yayasan' : 'Unit ' . $unitAktif ?>.</p>
        </div>
        <a href="<?= Url::to(['create']) ?>" class="btn btn-primary font-weight-bold shadow-sm rounded-pill px-4">
            <i class="fas fa-plus-circle mr-1"></i> Catat Dana Masuk
        </a>
    </div>

    <!-- KOTAK FILTER -->
    <div class="card card-outline card-primary shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center flex-wrap">
            <?= Html::beginForm(['index'], 'get', ['class' => 'form-inline d-flex align-items-center flex-wrap m-0']) ?>
                <label class="mr-2 font-weight-bold text-muted small"><i class="far fa-calendar-alt mr-1"></i> Periode:</label>
                <input type="date" name="start_date" value="<?= Html::encode($startDate) ?>" class="form-control form-control-sm mr-2 shadow-sm" required style="width: 155px; border-radius: 6px;">
                <span class="mr-2 text-muted font-weight-bold">s/d</span>
                <input type="date" name="end_date" value="<?= Html::encode($endDate) ?>" class="form-control form-control-sm mr-2 shadow-sm" required style="width: 155px; border-radius: 6px;">
                <button type="submit" class="btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3 mr-2"><i class="fas fa-filter mr-1"></i> Filter</button>
                <a href="<?= Url::to(['index']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3"><i class="fas fa-undo mr-1"></i> Reset</a>
            <?= Html::endForm() ?>
            <div class="mt-2 mt-md-0">
                <span class="text-muted small mr-2">Total Periode Ini:</span>
                <span class="h5 m-0 font-weight-bold text-primary">Rp <?= number_format($totalMasuk, 0, ',', '.') ?></span>
            </div>
        </div>
    </div>

    <!-- TABEL DATA -->
    <div class="card shadow-sm border-0" style="border-radius: 12px; border-top: 4px solid #007bff !important;">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => "{items}\n<div class='p-3 border-top bg-light d-flex justify-content-between align-items-center'>{summary}{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover table-striped align-middle m-0'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],
                    [
                        'attribute' => 'tanggal',
                        'label' => 'Tanggal Masuk',
                        'format' => ['date', 'php:d M Y'],
                        'headerOptions' => ['style' => 'width: 130px; font-weight:600;'],
                    ],
                    [
                        'attribute' => 'kategori_unit',
                        'label' => 'Milik Unit',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 140px; font-weight:600;'],
                        'value' => function($m){
                            $u = $m['kategori_unit'];
                            if ($u === 'MTs') $badge = 'badge-success';
                            elseif ($u === 'MA') $badge = 'badge-info';
                            elseif ($u === 'Madin') $badge = 'badge-warning text-dark font-weight-bold';
                            else $badge = 'badge-primary';
                            return "<span class='badge {$badge} px-2 py-1 shadow-sm font-weight-bold' style='font-size:0.85rem;'><i class='fas fa-building mr-1'></i>{$u}</span>";
                        }
                    ],
                    [
                        'attribute' => 'sumber',
                        'label' => 'Sumber Dana',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'font-weight:600;'],
                        'value' => function($m){
                            return "<span class='font-weight-bold text-dark'><i class='fas fa-hand-holding-usd text-primary mr-1'></i>{$m['sumber']}</span>";
                        }
                    ],
                    [
                        'attribute' => 'keterangan',
                        'label' => 'Keterangan',
                        'headerOptions' => ['style' => 'font-weight:600;'],
                        'value' => function($m){ return !empty($m['keterangan']) ? $m['keterangan'] : '-'; }
                    ],
                    [
                        'attribute' => 'nominal',
                        'label' => 'Nominal',
                        'format' => 'raw',
                        'headerOptions' => ['class'=>'text-right pr-4', 'style' => 'font-weight:600; width: 180px;'],
                        'contentOptions' => ['class'=>'text-right pr-4'],
                        'value' => function($m){
                            return "<span class='text-success font-weight-bold' style='font-size:1.05rem;'>+ Rp " . number_format($m['nominal'],0,',','.') . "</span>";
                        }
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'template' => '{delete}',
                        'header' => 'Aksi',
                        'headerOptions' => ['class' => 'text-center', 'style' => 'width: 80px; font-weight:600;'],
                        'contentOptions' => ['class' => 'text-center'],
                        'buttons' => [
                            'delete' => function ($url, $m) {
                                return Html::a('<i class="fas fa-trash"></i>', ['delete','id'=>$m['id']], [
                                    'class'=>'btn btn-xs btn-outline-danger shadow-sm',
                                    'title' => 'Hapus Pemasukan',
                                    'data-confirm'=>'Apakah Anda yakin ingin menghapus data pemasukan ini?',
                                    'data-method'=>'post'
                                ]);
                            }
                        ]
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>