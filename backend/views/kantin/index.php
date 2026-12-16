<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;

$this->title = 'Manajemen Kantin Pesantren';
$this->params['breadcrumbs'][] = $this->title;

// Fallback preload jika view dirender tanpa $kantinStatsMap dari controller
if (!isset($kantinStatsMap) || !is_array($kantinStatsMap)) {
    $kantinStatsMap = \common\models\Kantin::getStatsMap(array_map(static function ($m) {
        return (int)$m->id;
    }, $dataProvider->getModels()));
}
?>
<div class="kantin-index pb-4">

    <!-- 🌟 BANNER HEADER 🌟 -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%, #053b20 100%); border-radius: 18px; border-bottom: 3px solid #f59e0b; color: #ffffff;">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-warning bg-opacity-25 p-3 me-3 text-warning d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.8rem;">
                    <i class="fas fa-store"></i>
                </div>
                <div>
                    <span class="badge mb-1 px-3 py-1" style="background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.4); color: #fbbf24; font-size: 0.75rem; letter-spacing: 0.05em; text-transform: uppercase;">
                        <i class="fas fa-cash-register me-1"></i> E-Money & Unit Usaha Pesantren
                    </span>
                    <h3 class="fw-bold text-white mb-1"><?= Html::encode($this->title) ?></h3>
                    <p class="text-white-50 m-0" style="font-size: 0.95rem;">Kelola seluruh kantin, akun mesin kasir santri, dan pantau omzet perputaran dana belanja santri.</p>
                </div>
            </div>
            <div>
                <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Tambah Kantin Baru', ['create'], [
                    'class' => 'btn btn-warning text-dark font-weight-bold fw-bold shadow-sm rounded-pill px-4 py-2'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- 🌟 STATISTIK RINGKASAN KEUANGAN KANTIN 🌟 -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px; border-left: 4px solid #059669 !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle bg-light text-success p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.4rem;">
                        <i class="fas fa-store-alt"></i>
                    </div>
                    <div>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Kantin Aktif</small>
                        <h4 class="fw-bold text-dark m-0"><?= $totalKantinAktif ?> <span class="text-muted fw-normal" style="font-size: 0.9rem;">/ <?= $totalSemuaKantin ?> Unit</span></h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px; border-left: 4px solid #2563eb !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle bg-light text-primary p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.4rem;">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Total Omzet Belanja</small>
                        <h5 class="fw-bold text-dark m-0">Rp <?= number_format($totalOmzetGlobal, 0, ',', '.') ?></h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px; border-left: 4px solid #d97706 !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle bg-light text-warning p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.4rem;">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Total Dicairkan</small>
                        <h5 class="fw-bold text-dark m-0">Rp <?= number_format($totalPencairanGlobal, 0, ',', '.') ?></h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px; border-left: 4px solid #dc2626 !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle bg-light text-danger p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.4rem;">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Sisa Saldo Kasir</small>
                        <h5 class="fw-bold text-danger m-0">Rp <?= number_format($totalSisaSaldoGlobal, 0, ',', '.') ?></h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 TABEL DAFTAR KANTIN 🌟 -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-dark"><i class="fas fa-list-ul text-success me-2"></i> Daftar Seluruh Kantin Pesantren</h6>
            <span class="badge bg-light text-secondary border px-3 py-2"><?= $dataProvider->getTotalCount() ?> Kantin Terdaftar</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class='p-3 d-flex justify-content-between align-items-center'>{summary}{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center fw-bold', 'style' => 'width: 4%;']],

                    [
                        'attribute' => 'nama_kantin',
                        'label' => 'Nama Kantin & Lokasi',
                        'format' => 'raw',
                        'value' => function($model) {
                            $lokasi = !empty($model->lokasi) ? "<small class='text-muted d-block'><i class='fas fa-map-marker-alt text-danger me-1'></i> " . Html::encode($model->lokasi) . "</small>" : "";
                            return "<div class='fw-bold text-dark' style='font-size: 1.05rem;'><i class='fas fa-store text-success me-2'></i>" . Html::encode($model->nama_kantin) . "</div>" . $lokasi;
                        }
                    ],

                    [
                        'attribute' => 'penanggung_jawab',
                        'label' => 'Pengelola / PIC',
                        'format' => 'raw',
                        'value' => function($model) {
                            $pj = Html::encode($model->penanggung_jawab ?: 'Belum ditentukan');
                            $hp = '';
                            if (!empty($model->nomor_hp)) {
                                $cleanHp = preg_replace('/[^0-9]/', '', $model->nomor_hp);
                                if (substr($cleanHp, 0, 1) === '0') $cleanHp = '62' . substr($cleanHp, 1);
                                $hp = "<div class='mt-1'><a href='https://wa.me/{$cleanHp}' target='_blank' class='badge bg-success text-white text-decoration-none px-2 py-1'><i class='fab fa-whatsapp me-1'></i> " . Html::encode($model->nomor_hp) . "</a></div>";
                            }
                            return "<div class='fw-bold text-dark'><i class='fas fa-user-circle text-muted me-1'></i> {$pj}</div>" . $hp;
                        }
                    ],

                    [
                        'attribute' => 'user_id',
                        'label' => 'Akun Kasir',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->user) {
                                return "<span class='badge bg-light text-dark border px-2 py-1'><i class='fas fa-cash-register text-warning me-1'></i> <b>" . Html::encode($model->user->username) . "</b></span>";
                            }
                            return "<span class='badge bg-warning bg-opacity-25 text-warning px-2 py-1'><i class='fas fa-exclamation-triangle me-1'></i> Belum Ada Akun</span>";
                        },
                        'contentOptions' => ['class' => 'text-center'],
                    ],

                    [
                        'label' => 'Total Omzet & Trx',
                        'format' => 'raw',
                        'value' => function($model) use ($kantinStatsMap) {
                            $stat = $kantinStatsMap[(int)$model->id] ?? ['omzet' => 0.0, 'trx' => 0];
                            $omzet = (float)$stat['omzet'];
                            $trx = (int)$stat['trx'];
                            return "<div class='fw-bold text-success'>Rp " . number_format($omzet, 0, ',', '.') . "</div><small class='text-muted'>{$trx} Transaksi</small>";
                        },
                        'contentOptions' => ['class' => 'text-end'],
                    ],

                    [
                        'attribute' => 'status_aktif',
                        'label' => 'Status Operasional',
                        'format' => 'raw',
                        'filter' => [1 => 'Aktif', 0 => 'Nonaktif'],
                        'value' => function($model) {
                            $badge = ($model->status_aktif == 1)
                                ? "<span class='badge bg-success px-2 py-1'><i class='fas fa-check-circle me-1'></i> Aktif</span>"
                                : "<span class='badge bg-secondary px-2 py-1'><i class='fas fa-pause-circle me-1'></i> Nonaktif</span>";
                            
                            $btnToggle = Html::a($model->status_aktif == 1 ? '<i class="fas fa-toggle-on text-success fs-5"></i>' : '<i class="fas fa-toggle-off text-muted fs-5"></i>', ['toggle-status', 'id' => $model->id], [
                                'data-method' => 'post',
                                'title' => $model->status_aktif == 1 ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan',
                                'class' => 'ms-2 text-decoration-none'
                            ]);
                            return "<div class='d-flex align-items-center justify-content-center'>{$badge} {$btnToggle}</div>";
                        },
                        'contentOptions' => ['class' => 'text-center', 'style' => 'width: 14%;'],
                    ],

                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'template' => '{view} {update} {kasir} {delete}',
                        'buttons' => [
                            'view' => function ($url, $model) {
                                return Html::a('<i class="fas fa-eye"></i>', $url, [
                                    'class' => 'btn btn-sm btn-light border text-primary rounded-circle me-1 shadow-sm',
                                    'title' => 'Lihat Detail & Laporan Kantin',
                                    'style' => 'width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;'
                                ]);
                            },
                            'update' => function ($url, $model) {
                                return Html::a('<i class="fas fa-edit"></i>', $url, [
                                    'class' => 'btn btn-sm btn-light border text-warning rounded-circle me-1 shadow-sm',
                                    'title' => 'Ubah Data & Reset Password Kasir',
                                    'style' => 'width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;'
                                ]);
                            },
                            'kasir' => function ($url, $model) {
                                return Html::a('<i class="fas fa-cash-register"></i>', ['/riwayat-uang-saku/create'], [
                                    'class' => 'btn btn-sm btn-light border text-success rounded-circle me-1 shadow-sm',
                                    'title' => 'Buka Mesin Kasir',
                                    'target' => '_blank',
                                    'style' => 'width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;'
                                ]);
                            },
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash-alt"></i>', $url, [
                                    'class' => 'btn btn-sm btn-light border text-danger rounded-circle shadow-sm',
                                    'title' => 'Hapus Kantin',
                                    'data-confirm' => "Apakah Anda yakin ingin menghapus kantin '{$model->nama_kantin}'?",
                                    'data-method' => 'post',
                                    'style' => 'width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;'
                                ]);
                            },
                        ],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'width: 15%; white-space: nowrap;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>
