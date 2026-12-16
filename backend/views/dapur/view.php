<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
use common\models\Dapur;

/** @var yii\web\View $this */
/** @var common\models\Dapur $model */
/** @var yii\data\ActiveDataProvider $santriProvider */
/** @var int $sudahMakanHariIni */
/** @var int $totalSantri */
/** @var int $belumMakanHariIni */
/** @var string|null $q */

$this->title = $model->nama_dapur . ' (' . $model->kode_dapur . ')';
$this->params['breadcrumbs'][] = ['label' => 'Pengelolaan Dapur', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$santris = $santriProvider->getModels();
$kapasitas = $model->kapasitas_porsi > 0 ? $model->kapasitas_porsi : 1;
$persenKapasitas = min(100, round(($totalSantri / $kapasitas) * 100));
?>

<div class="dapur-view pb-4">
    <!-- Header & Action Buttons -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold text-dark mb-0">
                    <i class="fas fa-utensils text-warning me-2"></i><?= Html::encode($model->nama_dapur) ?>
                </h4>
                <span class="badge bg-warning bg-opacity-10 text-dark fw-bold px-2 py-1">
                    <?= Html::encode($model->kode_dapur) ?>
                </span>
                <?php if ($model->status_aktif == Dapur::STATUS_AKTIF): ?>
                    <span class="badge bg-success rounded-pill px-2 py-1">Aktif</span>
                <?php else: ?>
                    <span class="badge bg-secondary rounded-pill px-2 py-1">Nonaktif</span>
                <?php endif; ?>
            </div>
            <p class="text-muted small mb-0">
                Lokasi: <b><?= Html::encode($model->lokasi ?: '-') ?></b> | Penanggung Jawab: <b><?= Html::encode($model->penanggung_jawab ?: '-') ?></b>
                <?php if (!empty($model->telepon)): ?>
                    | Telp: <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $model->telepon) ?>" target="_blank" class="text-decoration-none text-success"><i class="fab fa-whatsapp me-1"></i><?= Html::encode($model->telepon) ?></a>
                <?php endif; ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <?= Html::a('<i class="fas fa-sliders-h me-1"></i> Alokasikan Santri', ['atur-santri', 'id' => $model->id], [
                'class' => 'btn btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm'
            ]) ?>
            <?= Html::a('<i class="fas fa-chart-line me-1"></i> Presensi Makan Hari Ini', ['presensi-makan', 'id' => $model->id], [
                'class' => 'btn btn-outline-info fw-bold rounded-pill px-3 shadow-sm'
            ]) ?>
            <?= Html::a('<i class="fas fa-edit me-1"></i> Ubah', ['update', 'id' => $model->id], [
                'class' => 'btn btn-outline-secondary rounded-pill px-3'
            ]) ?>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], [
                'class' => 'btn btn-light rounded-pill px-3'
            ]) ?>
        </div>
    </div>

    <!-- Mini KPI Stat Row -->
    <div class="row g-3 mb-4">
        <!-- Total Santri Dialokasikan -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3">
                <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Santri Wajib Makan</span>
                <h3 class="fw-bold text-dark mt-1 mb-0"><?= number_format($totalSantri) ?></h3>
                <small class="text-muted">Dari Kapasitas <?= number_format($model->kapasitas_porsi) ?> Porsi</small>
            </div>
        </div>

        <!-- Beban Kapasitas -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3">
                <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Beban Dapur</span>
                <h3 class="fw-bold <?= $persenKapasitas > 90 ? 'text-danger' : ($persenKapasitas > 70 ? 'text-warning' : 'text-success') ?> mt-1 mb-0"><?= $persenKapasitas ?>%</h3>
                <div class="progress mt-2" style="height: 6px;">
                    <div class="progress-bar <?= $persenKapasitas > 90 ? 'bg-danger' : ($persenKapasitas > 70 ? 'bg-warning' : 'bg-success') ?>" style="width: <?= $persenKapasitas ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Sudah Makan Hari Ini -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3">
                <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Sudah Makan Hari Ini</span>
                <h3 class="fw-bold text-success mt-1 mb-0"><?= number_format($sudahMakanHariIni) ?></h3>
                <small class="text-success fw-semibold">Santri Telah Scan</small>
            </div>
        </div>

        <!-- Belum Makan Hari Ini -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3">
                <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Belum Ambil Jatah</span>
                <h3 class="fw-bold text-danger mt-1 mb-0"><?= number_format($belumMakanHariIni) ?></h3>
                <small class="text-muted">Tersisa Hari Ini</small>
            </div>
        </div>
    </div>

    <!-- Santri List Table Card -->
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="p-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
            <div>
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-users text-primary me-2"></i>Daftar Santri Terdaftar di <?= Html::encode($model->nama_dapur) ?>
                </h5>
                <p class="text-muted small mb-0">Santri dalam daftar ini memiliki hak dan kewajiban mengambil jatah makan di dapur ini.</p>
            </div>

            <!-- Search Form -->
            <form method="get" action="<?= Url::to(['view', 'id' => $model->id]) ?>" class="d-flex gap-2">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="q" value="<?= Html::encode($q ?? '') ?>" class="form-control bg-light border-0" placeholder="Cari nama, NIS, kamar...">
                    <button class="btn btn-warning text-dark fw-bold" type="submit">Cari</button>
                    <?php if (!empty($q)): ?>
                        <a href="<?= Url::to(['view', 'id' => $model->id]) ?>" class="btn btn-light" title="Reset"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="width: 50px;">No</th>
                        <th>Santri</th>
                        <th>NIS / Barcode</th>
                        <th>Asrama & Kamar</th>
                        <th>Kelas Formal</th>
                        <th>Status Asrama</th>
                        <th class="text-end pe-4" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($santris)): ?>
                        <?php 
                        $no = $santriProvider->pagination->offset + 1;
                        foreach ($santris as $s): 
                        ?>
                            <tr>
                                <td class="ps-4 text-muted small"><?= $no++ ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center me-2 overflow-hidden" style="width: 38px; height: 38px; border: 1.5px solid #e2e8f0;">
                                            <?php if (!empty($s->foto)): ?>
                                                <img src="<?= Yii::getAlias('@web/uploads/santri/') . $s->foto ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                            <?php else: ?>
                                                <i class="fas <?= $s->jenis_kelamin === 'P' ? 'fa-female text-danger' : 'fa-user text-primary' ?>"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <a href="<?= Url::to(['/santri/view', 'id' => $s->id]) ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= Html::encode($s->nama_lengkap) ?>
                                            </a>
                                            <div class="small text-muted" style="font-size: 11px;">
                                                <span class="badge bg-light text-dark border"><?= $s->jenis_kelamin === 'P' ? 'Putri' : 'Putra' ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="font-monospace fw-semibold text-dark"><?= Html::encode($s->nis ?: '-') ?></span>
                                    <?php if (!empty($s->barcode)): ?>
                                        <span class="d-block small text-muted"><i class="fas fa-barcode me-1"></i><?= Html::encode($s->barcode) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div>
                                        <i class="fas fa-bed text-success me-1"></i>
                                        <b><?= Html::encode($s->kamar ?: '-') ?></b>
                                    </div>
                                    <small class="text-muted"><?= Html::encode($s->komplek ?: 'Komplek Belum Disetel') ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info fw-semibold px-2 py-1">
                                        <?= Html::encode($s->kelas ? $s->kelas->nama_kelas : '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($s->getIsMukim()): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1">Mukim (Mondok)</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning fw-bold px-2 py-1">Laju (Non-Mukim)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?= Html::a('<i class="fas fa-user-minus me-1"></i> Lepas', ['hapus-santri-dapur', 'id' => $model->id, 'santri_id' => $s->id], [
                                        'class' => 'btn btn-sm btn-outline-danger rounded-pill px-2',
                                        'title' => 'Lepas santri dari dapur ini',
                                        'data' => [
                                            'confirm' => "Apakah Anda yakin ingin melepas jatah makan santri {$s->nama_lengkap} dari {$model->nama_dapur}?",
                                            'method' => 'post',
                                        ],
                                    ]) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-users-slash fa-3x mb-3 opacity-50"></i>
                                <h6 class="fw-bold">Belum Ada Santri yang Dialokasikan ke Dapur Ini</h6>
                                <p class="small text-muted mb-2">Gunakan tombol "Alokasikan Santri" untuk memasukkan santri berdasarkan asrama, kamar, atau komplek.</p>
                                <?= Html::a('<i class="fas fa-sliders-h me-1"></i> Alokasikan Santri Sekarang', ['atur-santri', 'id' => $model->id], [
                                    'class' => 'btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm'
                                ]) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($santriProvider->pagination->pageCount > 1): ?>
            <div class="p-3 border-top d-flex justify-content-center">
                <?= LinkPager::widget([
                    'pagination' => $santriProvider->pagination,
                    'options' => ['class' => 'pagination pagination-sm m-0'],
                    'linkContainerOptions' => ['class' => 'page-item'],
                    'linkOptions' => ['class' => 'page-link'],
                    'disabledListItemSubTagOptions' => ['tag' => 'span', 'class' => 'page-link'],
                ]) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
