<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use common\models\SantriHaid;

/** @var yii\web\View $this */
/** @var backend\models\SantriHaidSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $kpi */
/** @var string $currentTab */

$this->title = 'Pencatatan Izin Haid (Santri Putri)';
$this->params['breadcrumbs'][] = $this->title;

$today = date('Y-m-d');
?>

<div class="santri-haid-index">
    <!-- Header Page -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 p-4 mb-4 rounded-4 shadow-sm" style="background: linear-gradient(135deg, #fdf2f8 0%, #fff1f2 50%, #ffffff 100%); border-left: 6px solid #e11d48;">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-danger text-white px-3 py-1 rounded-pill"><i class="fas fa-female me-1"></i> Pos Keamanan & Kamtib Putri</span>
                <span class="badge bg-pink-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill">Udzur Syar'i Sholat</span>
            </div>
            <h3 class="fw-bold text-dark mb-1">Pencatatan Santri Putri Haid</h3>
            <p class="text-muted mb-0">Sistem otomatis mencatat status <b>Izin</b> pada seluruh sesi <b>Sholat Berjamaah</b> santriwati yang sedang berhalangan.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Catat Izin Haid Baru', ['create'], [
                'class' => 'btn btn-danger btn-lg px-4 py-2 fw-bold shadow-sm',
                'style' => 'border-radius: 10px;'
            ]) ?>
        </div>
    </div>

    <!-- Metrik KPI -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Sedang Haid (Aktif)</span>
                        <h2 class="fw-bold text-danger mb-0 mt-1"><?= number_format($kpi['aktif_hari_ini']) ?></h2>
                        <small class="text-muted">Santriwati hari ini</small>
                    </div>
                    <div class="rounded-circle bg-danger-subtle d-flex align-items-center justify-content-center text-danger" style="width: 50px; height: 50px; font-size: 22px;">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Baru Dicatat Hari Ini</span>
                        <h2 class="fw-bold text-warning mb-0 mt-1"><?= number_format($kpi['baru_hari_ini']) ?></h2>
                        <small class="text-muted">Mulai hari ini</small>
                    </div>
                    <div class="rounded-circle bg-warning-subtle d-flex align-items-center justify-content-center text-warning" style="width: 50px; height: 50px; font-size: 22px;">
                        <i class="fas fa-calendar-plus"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-success">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Sudah Suci (7 Hari)</span>
                        <h2 class="fw-bold text-success mb-0 mt-1"><?= number_format($kpi['suci_pekan_ini']) ?></h2>
                        <small class="text-muted">Kembali sholat jamaah</small>
                    </div>
                    <div class="rounded-circle bg-success-subtle d-flex align-items-center justify-content-center text-success" style="width: 50px; height: 50px; font-size: 22px;">
                        <i class="fas fa-check-double"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-secondary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Total Riwayat Catatan</span>
                        <h2 class="fw-bold text-secondary mb-0 mt-1"><?= number_format($kpi['total_riwayat']) ?></h2>
                        <small class="text-muted">Akumulasi seluruhnya</small>
                    </div>
                    <div class="rounded-circle bg-secondary-subtle d-flex align-items-center justify-content-center text-secondary" style="width: 50px; height: 50px; font-size: 22px;">
                        <i class="fas fa-history"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Table Card -->
    <div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
        <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <!-- Filter Tabs -->
            <div class="btn-group" role="group">
                <?= Html::a('<i class="fas fa-list me-1"></i> Semua (' . $kpi['total_riwayat'] . ')', ['index'], [
                    'class' => 'btn btn-sm ' . (empty($currentTab) || $currentTab === 'semua' ? 'btn-danger' : 'btn-outline-secondary')
                ]) ?>
                <?= Html::a('<i class="fas fa-heartbeat me-1"></i> Sedang Haid (' . $kpi['aktif_hari_ini'] . ')', ['index', 'SantriHaidSearch[filter_tab]' => 'aktif'], [
                    'class' => 'btn btn-sm ' . ($currentTab === 'aktif' ? 'btn-danger' : 'btn-outline-secondary')
                ]) ?>
                <?= Html::a('<i class="fas fa-check-circle me-1"></i> Riwayat Suci', ['index', 'SantriHaidSearch[filter_tab]' => 'selesai'], [
                    'class' => 'btn btn-sm ' . ($currentTab === 'selesai' ? 'btn-danger' : 'btn-outline-secondary')
                ]) ?>
            </div>

            <!-- Search Form -->
            <form method="get" action="<?= Url::to(['index']) ?>" class="d-flex align-items-center gap-2">
                <?php if (!empty($currentTab)): ?>
                    <input type="hidden" name="SantriHaidSearch[filter_tab]" value="<?= Html::encode($currentTab) ?>">
                <?php endif; ?>
                <div class="input-group input-group-sm" style="width: 280px;">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="SantriHaidSearch[q]" value="<?= Html::encode($searchModel->q) ?>" class="form-control border-start-0" placeholder="Cari santriwati, NIS, kamar...">
                </div>
                <button type="submit" class="btn btn-sm btn-outline-danger">Cari</button>
                <?php if (!empty($searchModel->q)): ?>
                    <?= Html::a('<i class="fas fa-times"></i>', ['index', 'SantriHaidSearch[filter_tab]' => $currentTab], ['class' => 'btn btn-sm btn-light', 'title' => 'Reset Pencarian']) ?>
                <?php endif; ?>
            </form>
        </div>

        <div class="card-body p-0">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'layout' => "{items}\n<div class='p-3 d-flex justify-content-between align-items-center border-top'>{summary}{pager}</div>",
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn',
                        'header' => '#',
                        'headerOptions' => ['style' => 'width: 50px;', 'class' => 'text-center'],
                        'contentOptions' => ['class' => 'text-center text-muted fw-bold'],
                    ],
                    [
                        'attribute' => 'santri_id',
                        'label' => 'Santriwati (Putri)',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $santri = $model->santri;
                            if (!$santri) return '<span class="text-muted">-</span>';

                            $foto = !empty($santri->foto) 
                                ? Url::to('@web/uploads/santri/' . $santri->foto)
                                : 'https://ui-avatars.com/api/?name=' . urlencode($santri->nama_lengkap) . '&background=f43f5e&color=fff';

                            $nisBadge = '<span class="badge bg-light text-dark border me-1">NIS: ' . Html::encode($santri->nis) . '</span>';
                            $kamarBadge = !empty($santri->kamar) ? '<span class="badge bg-secondary-subtle text-secondary me-1"><i class="fas fa-bed me-1"></i> ' . Html::encode($santri->kamar) . '</span>' : '';
                            $kelasBadge = $santri->kelas ? '<span class="badge bg-primary-subtle text-primary me-1">' . Html::encode($santri->kelas->nama_kelas) . '</span>' : '';

                            return '
                                <div class="d-flex align-items-center gap-2">
                                    <img src="' . $foto . '" class="rounded-circle shadow-sm" style="width: 44px; height: 44px; object-fit: cover;" alt="Foto">
                                    <div>
                                        <div class="fw-bold text-dark fs-6">' . Html::encode($santri->nama_lengkap) . '</div>
                                        <div class="mt-1 d-flex flex-wrap gap-1">' . $nisBadge . $kelasBadge . $kamarBadge . '</div>
                                    </div>
                                </div>
                            ';
                        },
                    ],
                    [
                        'attribute' => 'tanggal_mulai',
                        'label' => 'Rentang Waktu Udzur',
                        'format' => 'raw',
                        'value' => function ($model) use ($today) {
                            $tglMulai = date('d M Y', strtotime($model->tanggal_mulai));
                            $tglSelesai = date('d M Y', strtotime($model->tanggal_selesai));

                            $durasiHari = (int)((strtotime($model->tanggal_selesai) - strtotime($model->tanggal_mulai)) / 86400) + 1;

                            $isSedang = ($today >= $model->tanggal_mulai && $today <= $model->tanggal_selesai && $model->status === SantriHaid::STATUS_AKTIF);
                            $hariKe = '';
                            if ($isSedang) {
                                $ke = (int)((strtotime($today) - strtotime($model->tanggal_mulai)) / 86400) + 1;
                                $hariKe = '<span class="badge bg-danger ms-1">Hari ke-' . $ke . '</span>';
                            }

                            return '
                                <div class="fw-semibold text-dark">' . $tglMulai . ' s/d ' . $tglSelesai . '</div>
                                <small class="text-muted"><i class="fas fa-clock me-1"></i> Durasi: ' . $durasiHari . ' hari ' . $hariKe . '</small>
                            ';
                        }
                    ],
                    [
                        'attribute' => 'status',
                        'label' => 'Status',
                        'format' => 'raw',
                        'headerOptions' => ['class' => 'text-center'],
                        'contentOptions' => ['class' => 'text-center'],
                        'value' => function ($model) {
                            return $model->getStatusBadge();
                        }
                    ],
                    [
                        'attribute' => 'keterangan',
                        'label' => 'Keterangan',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $petugas = $model->petugas ? Html::encode($model->petugas->username) : 'Keamanan';
                            $ket = !empty($model->keterangan) ? Html::encode($model->keterangan) : '<span class="text-muted font-italic">Udzur Syar\'i Bulanan</span>';
                            return $ket . '<br><small class="text-muted"><i class="fas fa-user-shield me-1"></i> Dicatat oleh: ' . $petugas . '</small>';
                        }
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'headerOptions' => ['class' => 'text-center', 'style' => 'width: 170px;'],
                        'contentOptions' => ['class' => 'text-center'],
                        'template' => '{selesai} {update} {delete}',
                        'buttons' => [
                            'selesai' => function ($url, $model) use ($today) {
                                if ($model->status === SantriHaid::STATUS_AKTIF && $model->tanggal_selesai >= $today) {
                                    return Html::a('<i class="fas fa-check"></i> Sudah Suci', ['tandai-selesai', 'id' => $model->id], [
                                        'class' => 'btn btn-xs btn-outline-success px-2 py-1 fw-bold me-1',
                                        'title' => 'Tandai santriwati sudah selesai haid (suci)',
                                        'data' => [
                                            'confirm' => "Konfirmasi bahwa {$model->santri->nama_lengkap} sudah suci dan kewajiban sholat jamaah aktif kembali?",
                                            'method' => 'post',
                                        ],
                                    ]);
                                }
                                return '';
                            },
                            'update' => function ($url, $model) {
                                return Html::a('<i class="fas fa-pencil-alt"></i>', ['update', 'id' => $model->id], [
                                    'class' => 'btn btn-xs btn-outline-primary px-2 py-1 me-1',
                                    'title' => 'Edit data'
                                ]);
                            },
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model->id], [
                                    'class' => 'btn btn-xs btn-outline-danger px-2 py-1',
                                    'title' => 'Hapus data',
                                    'data' => [
                                        'confirm' => 'Yakin ingin menghapus catatan izin haid ini?',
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
