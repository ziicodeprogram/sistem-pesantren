<?php

use common\models\TahfidzSetoran;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $q string */
/* @var $jenis string */
/* @var $tanggal string */
/* @var $predikat string */
/* @var $stats array */

$this->title = 'Setoran Tahfidz (Ziyadah & Deresan)';
$this->params['breadcrumbs'][] = $this->title;
$models = $dataProvider->getModels();
?>

<div class="tahfidz-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1 text-success">
                <i class="fas fa-book-quran me-2"></i><?= Html::encode($this->title) ?>
            </h4>
            <p class="text-muted small mb-0">Pencatatan hafalan baru (Ziyadah), deresan lancar, dan murojaah santri.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-plus me-1"></i> Catat Setoran Baru', ['create'], ['class' => 'btn btn-success fw-semibold shadow-sm']) ?>
        </div>
    </div>

    <!-- Ringkasan Hari Ini -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Setoran Hari Ini</div>
                    <div class="fs-4 fw-bold text-dark"><?= (int)($stats['hari_ini'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Ziyadah Hari Ini</div>
                    <div class="fs-4 fw-bold text-success"><?= (int)($stats['ziyadah'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Deresan Hari Ini</div>
                    <div class="fs-4 fw-bold text-primary"><?= (int)($stats['deresan'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Murojaah Hari Ini</div>
                    <div class="fs-4 fw-bold text-info"><?= (int)($stats['murojaah'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= Url::to(['index']) ?>" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Cari Santri / NIS / Surah</label>
                    <input type="text" name="q" value="<?= Html::encode($q) ?>" class="form-control form-control-sm" placeholder="Ketik nama, NIS, atau surah...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Jenis Setoran</label>
                    <?= Html::dropDownList('jenis', $jenis, TahfidzSetoran::getJenisOptions(), [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Semua Jenis --',
                    ]) ?>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="<?= Html::encode($tanggal) ?>" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Predikat</label>
                    <?= Html::dropDownList('predikat', $predikat, TahfidzSetoran::getPredikatOptions(), [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Semua Predikat --',
                    ]) ?>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="fas fa-search me-1"></i> Filter
                    </button>
                    <?= Html::a('<i class="fas fa-undo"></i>', ['index'], ['class' => 'btn btn-outline-secondary btn-sm', 'title' => 'Reset']) ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Riwayat -->
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Tanggal</th>
                        <th>Santri</th>
                        <th>Jenis</th>
                        <th>Juz &amp; Surah</th>
                        <th>Ayat</th>
                        <th>Predikat</th>
                        <th>Ustadz</th>
                        <th>Catatan</th>
                        <th class="text-end" style="width: 110px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($models)): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                <i class="fas fa-book-open fa-2x mb-2 d-block opacity-50"></i>
                                Belum ada catatan setoran tahfidz yang sesuai filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $offset = $dataProvider->pagination ? $dataProvider->pagination->offset : 0;
                        foreach ($models as $idx => $item):
                        ?>
                            <tr>
                                <td><?= $offset + $idx + 1 ?></td>
                                <td class="text-nowrap"><?= Html::encode(date('d M Y', strtotime($item->tanggal))) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= Html::encode($item->santri ? $item->santri->nama_lengkap : '-') ?></div>
                                    <div class="text-muted small">NIS: <?= Html::encode($item->santri ? $item->santri->nis : '-') ?></div>
                                </td>
                                <td>
                                    <span class="badge <?= $item->getJenisBadgeClass() ?>"><?= Html::encode($item->jenis) ?></span>
                                </td>
                                <td>
                                    <span class="fw-semibold">Juz <?= (int)$item->juz ?></span>
                                    <div class="small text-muted"><?= Html::encode($item->surah) ?></div>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($item->ayat_mulai !== null || $item->ayat_selesai !== null): ?>
                                        <?= Html::encode(($item->ayat_mulai ?? '-') . ' - ' . ($item->ayat_selesai ?? '-')) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $item->getPredikatBadgeClass() ?>"><?= Html::encode($item->predikat) ?></span>
                                </td>
                                <td><?= Html::encode($item->ustadz ? $item->ustadz->nama_lengkap : '-') ?></td>
                                <td class="small text-muted" style="max-width: 200px;"><?= Html::encode($item->catatan ?: '-') ?></td>
                                <td class="text-end text-nowrap">
                                    <?= Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $item->id], [
                                        'class' => 'btn btn-sm btn-outline-primary',
                                        'title' => 'Edit',
                                    ]) ?>
                                    <?= Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $item->id], [
                                        'class' => 'btn btn-sm btn-outline-danger',
                                        'title' => 'Hapus',
                                        'data' => [
                                            'confirm' => 'Yakin ingin menghapus catatan setoran tahfidz ini?',
                                            'method' => 'post',
                                        ],
                                    ]) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($dataProvider->pagination && $dataProvider->pagination->pageCount > 1): ?>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Total <?= (int)$dataProvider->totalCount ?> catatan setoran
                </div>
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
