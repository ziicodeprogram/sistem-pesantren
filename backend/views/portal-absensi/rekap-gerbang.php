<?php

use common\models\AbsensiGerbang;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $tanggal string */
/* @var $unitId int|null */
/* @var $lockedUnitId int|null */
/* @var $unitList array */
/* @var $stats array */

$this->title = 'Rekap Absensi Gerbang Sekolah';
$this->params['breadcrumbs'][] = $this->title;
$models = $dataProvider->getModels();
?>

<div class="portal-absensi-rekap-gerbang">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1 text-primary">
                <i class="fas fa-door-open me-2"></i><?= Html::encode($this->title) ?>
            </h4>
            <p class="text-muted small mb-0">
                Monitoring kehadiran masuk &amp; pulang harian santri/siswa melalui gerbang sekolah.
            </p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-satellite-dish me-1"></i> Portal Scanner', ['index'], ['class' => 'btn btn-outline-success btn-sm fw-semibold']) ?>
        </div>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Total Tercatat</div>
                    <div class="fs-4 fw-bold text-dark"><?= (int)($stats['total'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Masuk Tepat</div>
                    <div class="fs-4 fw-bold text-success"><?= (int)($stats['hadir'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Terlambat</div>
                    <div class="fs-4 fw-bold text-warning"><?= (int)($stats['terlambat'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Pulang Normal</div>
                    <div class="fs-4 fw-bold text-primary"><?= (int)($stats['pulang'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Pulang Awal (&lt; 12:00)</div>
                    <div class="fs-4 fw-bold text-danger"><?= (int)($stats['pulang_awal'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= Url::to(['rekap-gerbang']) ?>" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="<?= Html::encode($tanggal) ?>" class="form-control form-control-sm">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Unit Pendidikan</label>
                    <?= Html::dropDownList('unit_id', $unitId, $unitList, [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Semua Unit --',
                        'disabled' => $lockedUnitId !== null,
                    ]) ?>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm px-3">
                        <i class="fas fa-filter me-1"></i> Tampilkan
                    </button>
                    <?= Html::a('Hari Ini', ['rekap-gerbang'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Rekap -->
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Santri / Siswa</th>
                        <th>Unit &amp; Kelas</th>
                        <th>Jam Masuk</th>
                        <th>Status Masuk</th>
                        <th>Jam Pulang</th>
                        <th>Status Pulang</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($models)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                                Belum ada catatan absensi gerbang pada tanggal <?= Html::encode(date('d M Y', strtotime($tanggal))) ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $offset = $dataProvider->pagination ? $dataProvider->pagination->offset : 0;
                        foreach ($models as $idx => $row):
                        ?>
                            <tr>
                                <td><?= $offset + $idx + 1 ?></td>
                                <td>
                                    <div class="fw-semibold"><?= Html::encode($row->santri ? $row->santri->nama_lengkap : '-') ?></div>
                                    <div class="text-muted small">NIS: <?= Html::encode($row->santri ? $row->santri->nis : '-') ?></div>
                                </td>
                                <td>
                                    <div><?= Html::encode($row->unit ? $row->unit->nama_unit : '-') ?></div>
                                    <div class="small text-muted"><?= Html::encode(($row->santri && $row->santri->kelas) ? $row->santri->kelas->nama_kelas : '-') ?></div>
                                </td>
                                <td class="text-nowrap fw-semibold">
                                    <?= $row->jam_masuk ? Html::encode(substr((string)$row->jam_masuk, 0, 8)) . ' WIB' : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td>
                                    <?php if ($row->status_masuk === AbsensiGerbang::STATUS_HADIR): ?>
                                        <span class="badge bg-success">Hadir</span>
                                    <?php elseif ($row->status_masuk === AbsensiGerbang::STATUS_TERLAMBAT): ?>
                                        <span class="badge bg-warning text-dark">Terlambat</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap fw-semibold">
                                    <?= $row->jam_pulang ? Html::encode(substr((string)$row->jam_pulang, 0, 8)) . ' WIB' : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td>
                                    <?php if ($row->status_pulang === AbsensiGerbang::STATUS_PULANG): ?>
                                        <span class="badge bg-primary">Pulang</span>
                                    <?php elseif ($row->status_pulang === AbsensiGerbang::STATUS_PULANG_AWAL): ?>
                                        <span class="badge bg-danger">Pulang Awal</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Belum Pulang</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= Html::encode($row->catatan ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($dataProvider->pagination && $dataProvider->pagination->pageCount > 1): ?>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <div class="small text-muted">Total <?= (int)$dataProvider->totalCount ?> data</div>
                <?= LinkPager::widget([
                    'pagination' => $dataProvider->pagination,
                    'options' => ['class' => 'pagination pagination-sm mb-0'],
                    'linkContainerOptions' => ['class' => 'page-item'],
                    'linkOptions' => ['class' => 'page-link'],
                    'disabledListItemSubTagOptions' => ['class' => 'page-link'],
                ]) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
