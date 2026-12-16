<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use common\models\PesanPengaduan;

$this->title = 'Kotak Pesan Masuk (Website)';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="pesan-pengaduan-index">

    <!-- 🌟 KARTU STATISTIK PESAN MASUK 🌟 -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: #fff;">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-white-50 small font-weight-bold text-uppercase d-block mb-1">Total Pesan Masuk</span>
                        <h2 class="font-weight-bold mb-0 text-white"><?= number_format($totalPesan) ?></h2>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: rgba(255,255,255,0.2);">
                        <i class="fas fa-inbox fa-2x text-white"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%); color: #fff;">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-dark small font-weight-bold text-uppercase d-block mb-1">Belum Dibaca (Baru)</span>
                        <h2 class="font-weight-bold mb-0 text-dark"><?= number_format($pesanBaru) ?></h2>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: rgba(0,0,0,0.1);">
                        <i class="fas fa-envelope fa-2x text-dark"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: #fff;">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-white-50 small font-weight-bold text-uppercase d-block mb-1">Sudah Dibalas</span>
                        <h2 class="font-weight-bold mb-0 text-white"><?= number_format($pesanDibalas) ?></h2>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: rgba(255,255,255,0.2);">
                        <i class="fas fa-check-double fa-2x text-white"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: linear-gradient(135deg, #8e2de2 0%, #4a00e0 100%); color: #fff;">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-white-50 small font-weight-bold text-uppercase d-block mb-1">Pesan Masuk Hari Ini</span>
                        <h2 class="font-weight-bold mb-0 text-white"><?= number_format($pesanHariIni) ?></h2>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: rgba(255,255,255,0.2);">
                        <i class="fas fa-calendar-day fa-2x text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 KONTEN UTAMA: DAFTAR PESAN 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white border-bottom py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                
                <!-- Tab Filter Status -->
                <div class="btn-group flex-wrap mb-2 mb-md-0">
                    <a href="<?= Url::to(['index']) ?>" class="btn btn-sm <?= ($activeStatus === 'Semua' || empty($activeStatus)) ? 'btn-primary font-weight-bold shadow-sm' : 'btn-outline-secondary' ?> rounded-pill mr-1 mb-1 px-3">
                        Semua Pesan <span class="badge badge-light ml-1"><?= $totalPesan ?></span>
                    </a>
                    <a href="<?= Url::to(['index', 'PesanPengaduanSearch[status]' => PesanPengaduan::STATUS_BARU]) ?>" class="btn btn-sm <?= ($activeStatus === PesanPengaduan::STATUS_BARU) ? 'btn-warning text-dark font-weight-bold shadow-sm' : 'btn-outline-warning text-dark' ?> rounded-pill mr-1 mb-1 px-3">
                        <i class="fas fa-envelope mr-1"></i> Baru <span class="badge badge-danger ml-1"><?= $pesanBaru ?></span>
                    </a>
                    <a href="<?= Url::to(['index', 'PesanPengaduanSearch[status]' => PesanPengaduan::STATUS_DIBACA]) ?>" class="btn btn-sm <?= ($activeStatus === PesanPengaduan::STATUS_DIBACA) ? 'btn-info font-weight-bold shadow-sm' : 'btn-outline-info' ?> rounded-pill mr-1 mb-1 px-3">
                        <i class="fas fa-envelope-open mr-1"></i> Dibaca <span class="badge badge-light ml-1"><?= $pesanDibaca ?></span>
                    </a>
                    <a href="<?= Url::to(['index', 'PesanPengaduanSearch[status]' => PesanPengaduan::STATUS_DIBALAS]) ?>" class="btn btn-sm <?= ($activeStatus === PesanPengaduan::STATUS_DIBALAS) ? 'btn-success font-weight-bold shadow-sm' : 'btn-outline-success' ?> rounded-pill mr-1 mb-1 px-3">
                        <i class="fas fa-reply mr-1"></i> Dibalas <span class="badge badge-light ml-1"><?= $pesanDibalas ?></span>
                    </a>
                </div>

                <!-- Form Pencarian Cepat -->
                <form method="get" action="<?= Url::to(['index']) ?>" class="d-flex align-items-center">
                    <div class="input-group input-group-sm" style="width: 280px;">
                        <input type="text" name="PesanPengaduanSearch[search_keyword]" class="form-control rounded-pill-left" placeholder="Cari nama, email, wa, subjek..." value="<?= Html::encode(Yii::$app->request->get('PesanPengaduanSearch')['search_keyword'] ?? '') ?>">
                        <div class="input-group-append">
                            <button class="btn btn-primary rounded-pill-right px-3" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'summary' => '<div class="px-3 py-2 text-muted small">Menampilkan <b>{begin}-{end}</b> dari <b>{totalCount}</b> pesan</div>',
                    'tableOptions' => ['class' => 'table table-hover table-striped align-middle mb-0'],
                    'columns' => [
                        [
                            'class' => 'yii\grid\SerialColumn',
                            'headerOptions' => ['style' => 'width: 50px; text-align: center;'],
                            'contentOptions' => ['style' => 'text-align: center; font-weight: bold; color: #6c757d;'],
                        ],
                        [
                            'attribute' => 'nama',
                            'label' => 'Pengirim & Kontak',
                            'format' => 'raw',
                            'value' => function ($model) {
                                $waBtn = '';
                                if (!empty($model->whatsapp)) {
                                    $waUrl = $model->getWhatsappUrl();
                                    $waBtn = '<a href="' . $waUrl . '" target="_blank" class="badge badge-success px-2 py-1 ml-1" title="Kirim Chat WhatsApp Langsung"><i class="fab fa-whatsapp mr-1"></i>' . Html::encode($model->whatsapp) . '</a>';
                                }
                                return '<div>
                                    <strong class="text-dark font-weight-bold d-block" style="font-size: 1rem;">' . Html::encode($model->nama) . '</strong>
                                    <small class="text-muted"><i class="fas fa-envelope mr-1 text-secondary"></i>' . Html::encode($model->email) . '</small>
                                    ' . ($waBtn ? '<div class="mt-1">' . $waBtn . '</div>' : '') . '
                                </div>';
                            },
                        ],
                        [
                            'attribute' => 'subjek',
                            'label' => 'Subjek & Cuplikan Pesan',
                            'format' => 'raw',
                            'value' => function ($model) {
                                $snippet = mb_strimwidth($model->pesan, 0, 95, '...');
                                return '<a href="' . Url::to(['view', 'id' => $model->id]) . '" class="text-decoration-none text-dark d-block">
                                    <strong class="d-block text-primary font-weight-bold mb-1">' . Html::encode($model->subjek) . '</strong>
                                    <span class="text-muted small font-italic">' . Html::encode($snippet) . '</span>
                                </a>';
                            },
                        ],
                        [
                            'attribute' => 'status',
                            'headerOptions' => ['style' => 'width: 110px; text-align: center;'],
                            'contentOptions' => ['style' => 'text-align: center;'],
                            'format' => 'raw',
                            'value' => function ($model) {
                                return $model->getStatusBadge();
                            },
                        ],
                        [
                            'attribute' => 'created_at',
                            'label' => 'Waktu Masuk',
                            'headerOptions' => ['style' => 'width: 140px;'],
                            'format' => 'raw',
                            'value' => function ($model) {
                                $time = strtotime($model->created_at);
                                return '<div class="small">
                                    <span class="font-weight-bold text-dark d-block">' . date('d M Y', $time) . '</span>
                                    <span class="text-muted">' . date('H:i', $time) . ' WIB</span>
                                </div>';
                            },
                        ],
                        [
                            'class' => 'yii\grid\ActionColumn',
                            'header' => 'Aksi',
                            'headerOptions' => ['style' => 'width: 160px; text-align: center;'],
                            'contentOptions' => ['style' => 'text-align: center;'],
                            'template' => '{view} {wa} {delete}',
                            'buttons' => [
                                'view' => function ($url, $model) {
                                    return Html::a('<i class="fas fa-eye mr-1"></i> Buka', ['view', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-info rounded-pill px-2.5 shadow-sm font-weight-bold mr-1',
                                        'title' => 'Baca Rincian Pesan',
                                    ]);
                                },
                                'wa' => function ($url, $model) {
                                    if (empty($model->whatsapp)) return '';
                                    return Html::a('<i class="fab fa-whatsapp"></i>', $model->getWhatsappUrl(), [
                                        'class' => 'btn btn-sm btn-success rounded-circle shadow-sm mr-1',
                                        'target' => '_blank',
                                        'title' => 'Balas Langsung via WhatsApp',
                                    ]);
                                },
                                'delete' => function ($url, $model) {
                                    return Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-outline-danger rounded-circle',
                                        'title' => 'Hapus Pesan',
                                        'data' => [
                                            'confirm' => 'Hapus pesan dari "' . Html::encode($model->nama) . '"?',
                                            'method' => 'post',
                                        ],
                                    ]);
                                },
                            ],
                        ],
                    ],
                ]); ?>
            </div>
        </div>
    </div>
</div>
