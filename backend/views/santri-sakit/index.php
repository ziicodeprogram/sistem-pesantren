<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use common\models\SantriSakit;

/** @var yii\web\View $this */
/** @var backend\models\SantriSakitSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var int $totalSedangSakit */
/** @var int $totalDiAsrama */
/** @var int $totalDiUksRs */
/** @var int $totalSembuhBulanIni */

$this->title = 'Pencatatan Santri Sakit';
$this->params['breadcrumbs'][] = $this->title;

$currentTab = Yii::$app->request->get('SantriSakitSearch')['filter_tab'] ?? 'sedang_sakit';
?>

<div class="santri-sakit-index">
    <!-- Header Page -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 p-4 mb-4 rounded-4 shadow-sm" style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 50%, #ffffff 100%); border-left: 6px solid #0284c7;">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary text-white px-3 py-1 rounded-pill"><i class="fas fa-notes-medical me-1"></i> Pos Kesehatan & Asrama Santri</span>
                <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-1 rounded-pill"><i class="fas fa-sync-alt me-1"></i> Auto-Sync Seluruh Absensi</span>
            </div>
            <h3 class="fw-bold text-dark mb-1">Pencatatan Santri Sakit</h3>
            <p class="text-muted mb-0">Sistem otomatis mencatat status <b>Sakit (S)</b> pada seluruh absensi (KBM, Pesantren, Jamaah, dan Makan) agar santri tidak tercatat Alfa.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-plus-circle me-1"></i> Catat Santri Sakit', ['create'], [
                'class' => 'btn btn-primary btn-lg px-4 py-2 fw-bold shadow-sm',
                'style' => 'border-radius: 10px;'
            ]) ?>
        </div>
    </div>

    <!-- Metrik KPI Kesehatan -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Sedang Sakit (Aktif)</span>
                        <h2 class="fw-bold text-danger mb-0 mt-1"><?= number_format($totalSedangSakit) ?></h2>
                        <small class="text-muted">Santri dalam perawatan</small>
                    </div>
                    <div class="rounded-circle bg-danger-subtle d-flex align-items-center justify-content-center text-danger" style="width: 50px; height: 50px; font-size: 22px;">
                        <i class="fas fa-procedures"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Dirawat di Asrama</span>
                        <h2 class="fw-bold text-warning mb-0 mt-1"><?= number_format($totalDiAsrama) ?></h2>
                        <small class="text-muted">Istirahat di kamar</small>
                    </div>
                    <div class="rounded-circle bg-warning-subtle d-flex align-items-center justify-content-center text-warning" style="width: 50px; height: 50px; font-size: 22px;">
                        <i class="fas fa-bed"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-info">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold d-block">UKS / Rujuk ke RS</span>
                        <h2 class="fw-bold text-info mb-0 mt-1"><?= number_format($totalDiUksRs) ?></h2>
                        <small class="text-muted">Perawatan intensif</small>
                    </div>
                    <div class="rounded-circle bg-info-subtle d-flex align-items-center justify-content-center text-info" style="width: 50px; height: 50px; font-size: 22px;">
                        <i class="fas fa-hospital-user"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-success">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Sembuh Bulan Ini</span>
                        <h2 class="fw-bold text-success mb-0 mt-1"><?= number_format($totalSembuhBulanIni) ?></h2>
                        <small class="text-muted">Kembali beraktivitas</small>
                    </div>
                    <div class="rounded-circle bg-success-subtle d-flex align-items-center justify-content-center text-success" style="width: 50px; height: 50px; font-size: 22px;">
                        <i class="fas fa-heart-pulse"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card Container -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
        <!-- Filter Tabs & Pencarian Cepat -->
        <div class="card-header bg-white border-bottom p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <ul class="nav nav-pills gap-1">
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 py-2 fw-semibold <?= $currentTab === 'sedang_sakit' ? 'active bg-danger text-white' : 'text-secondary' ?>" href="<?= Url::to(['index', 'SantriSakitSearch[filter_tab]' => 'sedang_sakit']) ?>">
                            <i class="fas fa-procedures me-1"></i> Sedang Sakit
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 py-2 fw-semibold <?= $currentTab === 'asrama' ? 'active bg-warning text-dark' : 'text-secondary' ?>" href="<?= Url::to(['index', 'SantriSakitSearch[filter_tab]' => 'asrama']) ?>">
                            <i class="fas fa-bed me-1"></i> Di Asrama
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 py-2 fw-semibold <?= $currentTab === 'uks_rs' ? 'active bg-info text-white' : 'text-secondary' ?>" href="<?= Url::to(['index', 'SantriSakitSearch[filter_tab]' => 'uks_rs']) ?>">
                            <i class="fas fa-hospital me-1"></i> UKS / RS
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 py-2 fw-semibold <?= $currentTab === 'sembuh' ? 'active bg-success text-white' : 'text-secondary' ?>" href="<?= Url::to(['index', 'SantriSakitSearch[filter_tab]' => 'sembuh']) ?>">
                            <i class="fas fa-check-circle me-1"></i> Sudah Sembuh
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 py-2 fw-semibold <?= $currentTab === 'semua' ? 'active bg-dark text-white' : 'text-secondary' ?>" href="<?= Url::to(['index', 'SantriSakitSearch[filter_tab]' => 'semua']) ?>">
                            <i class="fas fa-list me-1"></i> Semua Data
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <?= Html::beginForm(['index'], 'get', ['class' => 'd-flex align-items-center gap-2 m-0']) ?>
                        <?= Html::hiddenInput('SantriSakitSearch[filter_tab]', $currentTab) ?>
                        <div class="input-group input-group-sm" style="width: 260px;">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <?= Html::textInput('SantriSakitSearch[q]', $searchModel->q, [
                                'class' => 'form-control border-start-0',
                                'placeholder' => 'Cari nama, NIS, keluhan...',
                            ]) ?>
                        </div>
                        <?= Html::submitButton('<i class="fas fa-filter me-1"></i> Cari', ['class' => 'btn btn-sm btn-outline-primary']) ?>
                        <?php if (!empty($searchModel->q)): ?>
                            <?= Html::a('<i class="fas fa-times"></i>', ['index', 'SantriSakitSearch[filter_tab]' => $currentTab], ['class' => 'btn btn-sm btn-light border', 'title' => 'Reset Filter']) ?>
                        <?php endif; ?>
                    <?= Html::endForm() ?>
                </div>
            </div>
        </div>

        <!-- Table View -->
        <div class="table-responsive p-0">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0', 'style' => 'font-size: 14px;'],
                'headerRowOptions' => ['class' => 'table-light text-secondary small text-uppercase fw-bold'],
                'summary' => '<div class="p-3 text-muted small border-bottom">Menampilkan <b>{begin}-{end}</b> dari <b>{totalCount}</b> catatan santri sakit.</div>',
                'emptyText' => '<div class="text-center p-5 text-muted"><i class="fas fa-heart-circle-check text-success fa-3x mb-3 d-block"></i>Tidak ada data santri sakit pada kategori ini.<br><small class="text-secondary">Alhamdulillah kondisi kesehatan santri terpantau prima.</small></div>',
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn',
                        'header' => '#',
                        'headerOptions' => ['style' => 'width: 50px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center; font-weight: bold; color: #64748b;'],
                    ],
                    [
                        'label' => 'Santri',
                        'format' => 'raw',
                        'value' => function (SantriSakit $model) {
                            $santri = $model->santri;
                            if (!$santri) return '<span class="text-muted">-</span>';
                            $kamar = !empty($santri->kamar) ? $santri->kamar : ($santri->komplek ?: 'Komplek Asrama');
                            $kelas = $santri->kelas ? $santri->kelas->nama_kelas : ($santri->unit ? $santri->unit->nama_unit : '-');

                            $foto = !empty($santri->foto) ? Yii::getAlias('@web/uploads/santri/') . $santri->foto : 'https://ui-avatars.com/api/?name=' . urlencode($santri->nama_lengkap) . '&background=0284c7&color=fff&bold=true';

                            return '<div class="d-flex align-items-center gap-2">
                                <img src="' . $foto . '" class="rounded-circle border" style="width: 38px; height: 38px; object-fit: cover;" alt="foto">
                                <div>
                                    <div class="fw-bold text-dark">' . Html::encode($santri->nama_lengkap) . '</div>
                                    <div class="small text-muted">NIS: ' . Html::encode($santri->nis) . ' &bull; <span class="badge bg-light text-dark border">' . Html::encode($kelas) . '</span> &bull; <span class="text-secondary"><i class="fas fa-bed me-1"></i>' . Html::encode($kamar) . '</span></div>
                                </div>
                            </div>';
                        }
                    ],
                    [
                        'label' => 'Tanggal & Durasi',
                        'format' => 'raw',
                        'value' => function (SantriSakit $model) {
                            $tglMulai = date('d M Y', strtotime($model->tanggal_mulai));
                            $tglSelesai = $model->tanggal_selesai ? date('d M Y', strtotime($model->tanggal_selesai)) : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Masih Sakit</span>';
                            
                            $days = round((strtotime($model->tanggal_selesai ?: date('Y-m-d')) - strtotime($model->tanggal_mulai)) / 86400) + 1;
                            $durasi = '<span class="small text-muted d-block mt-1"><i class="fas fa-stopwatch me-1"></i>' . $days . ' hari</span>';

                            return '<div>
                                <div><i class="fas fa-calendar-alt text-primary me-1"></i>' . $tglMulai . '</div>
                                <div class="mt-1"><i class="fas fa-calendar-check text-muted me-1"></i>' . $tglSelesai . '</div>
                                ' . $durasi . '
                            </div>';
                        }
                    ],
                    [
                        'attribute' => 'status',
                        'label' => 'Status Perawatan',
                        'format' => 'raw',
                        'value' => function (SantriSakit $model) {
                            $badge = $model->getStatusBadge();
                            $suhu = !empty($model->suhu_tubuh) ? '<span class="badge bg-light text-dark border mt-1 d-inline-block"><i class="fas fa-thermometer-half text-danger me-1"></i>' . Html::encode($model->suhu_tubuh) . ' °C</span>' : '';
                            return '<div>' . $badge . '<br>' . $suhu . '</div>';
                        }
                    ],
                    [
                        'label' => 'Keluhan & Diagnosa',
                        'format' => 'raw',
                        'value' => function (SantriSakit $model) {
                            $keluhan = '<div class="fw-semibold text-dark"><i class="fas fa-stethoscope text-primary me-1"></i>' . Html::encode($model->keluhan) . '</div>';
                            $diagnosa = !empty($model->diagnosa) ? '<div class="small text-muted mt-1">Diagnosa: <i>' . Html::encode($model->diagnosa) . '</i></div>' : '';
                            $obat = !empty($model->obat_tindakan) ? '<div class="small text-success mt-1"><i class="fas fa-pills me-1"></i>' . Html::encode($model->obat_tindakan) . '</div>' : '';
                            return $keluhan . $diagnosa . $obat;
                        }
                    ],
                    [
                        'label' => 'Pencatat',
                        'format' => 'raw',
                        'value' => function (SantriSakit $model) {
                            $petugas = $model->petugas ? $model->petugas->username : 'Petugas';
                            $waktu = $model->created_at ? date('d/m/y H:i', $model->created_at) : '-';
                            return '<div class="small text-muted"><i class="fas fa-user-shield me-1 text-secondary"></i>' . Html::encode($petugas) . '<br><span style="font-size: 11px;">' . $waktu . '</span></div>';
                        }
                    ],
                    [
                        'header' => 'Aksi',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'text-align: center; width: 150px;'],
                        'contentOptions' => ['style' => 'text-align: center; white-space: nowrap;'],
                        'value' => function (SantriSakit $model) {
                            $btnView = Html::a('<i class="fas fa-eye"></i>', ['view', 'id' => $model->id], [
                                'class' => 'btn btn-sm btn-outline-info rounded-circle me-1',
                                'title' => 'Lihat Rekam Medis',
                                'style' => 'width: 32px; height: 32px; padding: 0; line-height: 30px;'
                            ]);

                            $btnEdit = Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $model->id], [
                                'class' => 'btn btn-sm btn-outline-primary rounded-circle me-1',
                                'title' => 'Edit Rekam Medis',
                                'style' => 'width: 32px; height: 32px; padding: 0; line-height: 30px;'
                            ]);

                            $btnSembuh = '';
                            if ($model->status !== SantriSakit::STATUS_SEMBUH) {
                                $btnSembuh = Html::a('<i class="fas fa-check"></i>', ['tandai-sembuh', 'id' => $model->id], [
                                    'class' => 'btn btn-sm btn-success rounded-circle me-1',
                                    'title' => 'Tandai Sembuh',
                                    'data-confirm' => 'Apakah ananda santri ini sudah sembuh dan siap kembali beraktivitas?',
                                    'data-method' => 'post',
                                    'style' => 'width: 32px; height: 32px; padding: 0; line-height: 30px;'
                                ]);
                            }

                            $urlWa = $model->getUrlWaNotifikasi();
                            $btnWa = '';
                            if ($urlWa) {
                                $btnWa = Html::a('<i class="fab fa-whatsapp"></i>', $urlWa, [
                                    'class' => 'btn btn-sm btn-outline-success rounded-circle',
                                    'title' => 'Kabari Wali Santri via WhatsApp',
                                    'target' => '_blank',
                                    'style' => 'width: 32px; height: 32px; padding: 0; line-height: 30px;'
                                ]);
                            }

                            return $btnView . $btnEdit . $btnSembuh . $btnWa;
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>
