<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\ModulAjar;

/** @var yii\web\View $this */
/** @var backend\models\ModulAjarSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\Guru|null $guru */
/** @var bool $isPrivileged */
/** @var string $tab */
/** @var int $totalModul */
/** @var int $modulSaya */
/** @var int $totalUnduhan */

$this->title = 'Bank & Manajemen Modul Ajar Guru';
$this->params['breadcrumbs'][] = $this->title;

$models = $dataProvider->getModels();
?>

<div class="modul-ajar-index pb-4">
    <!-- Header & Action Button -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-book-reader text-primary me-2"></i>Perpustakaan & Bank Modul Ajar Guru
            </h4>
            <p class="text-muted small mb-0">
                Penyimpanan digital materi pembelajaran, RPP, silabus, dan modul kurikulum untuk para pendidik pesantren.
            </p>
        </div>
        <div class="d-flex gap-2">
            <?= Html::a('<i class="fas fa-cloud-upload-alt me-1"></i> Unggah Modul Baru', ['create'], [
                'class' => 'btn btn-primary fw-bold shadow-sm px-3 py-2 rounded-pill'
            ]) ?>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Modul -->
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Total Modul Diunggah</span>
                        <h3 class="fw-bold text-dark mt-1 mb-0"><?= number_format($totalModul) ?></h3>
                        <small class="text-primary fw-semibold">Seluruh Jenjang & Mapel</small>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-file-contract fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($guru): ?>
        <!-- Modul Saya -->
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Modul Milik Saya</span>
                        <h3 class="fw-bold text-success mt-1 mb-0"><?= number_format($modulSaya) ?></h3>
                        <small class="text-success fw-semibold">Koleksi Ajar Aktif</small>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-user-check fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Total Unduhan -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Akses & Unduhan</span>
                        <h3 class="fw-bold text-info mt-1 mb-0"><?= number_format($totalUnduhan) ?></h3>
                        <small class="text-info fw-semibold">Kali Dipelajari</small>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-download fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs & Search Filter -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <!-- Nav Tabs -->
                <ul class="nav nav-pills bg-light p-1 rounded-3 flex-nowrap overflow-auto w-100 w-md-auto">
                    <?php if ($guru): ?>
                    <li class="nav-item flex-shrink-0">
                        <?= Html::a('<i class="fas fa-folder me-1"></i> Modul Saya (' . $modulSaya . ')', ['index', 'tab' => 'saya'], [
                            'class' => 'nav-link fw-bold px-3 py-2 text-nowrap ' . ($tab === 'saya' ? 'active bg-primary text-white shadow-sm' : 'text-muted')
                        ]) ?>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item flex-shrink-0">
                        <?= Html::a('<i class="fas fa-university me-1"></i> Bank Modul (' . $totalModul . ')', ['index', 'tab' => 'semua'], [
                            'class' => 'nav-link fw-bold px-3 py-2 text-nowrap ' . ($tab === 'semua' ? 'active bg-primary text-white shadow-sm' : 'text-muted')
                        ]) ?>
                    </li>
                </ul>

                <!-- Keyword Search -->
                <form method="get" action="<?= Url::to(['index']) ?>" class="d-flex gap-2 w-100 w-md-auto">
                    <input type="hidden" name="tab" value="<?= Html::encode($tab) ?>">
                    <div class="input-group input-group-sm w-100" style="min-width: 220px;">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="ModulAjarSearch[q]" value="<?= Html::encode($searchModel->q) ?>" class="form-control bg-light border-start-0" placeholder="Cari judul materi / kata kunci...">
                        <button class="btn btn-primary" type="submit">Cari</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modul Cards Grid -->
    <?php if (empty($models)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
            <i class="fas fa-folder-open fa-3x text-muted opacity-50 mb-3"></i>
            <h5 class="fw-bold text-dark">Belum ada modul ajar yang ditemukan</h5>
            <p class="text-muted small mb-3">
                <?= ($tab === 'saya') ? 'Anda belum mengunggah modul pembelajaran. Mulai bagikan modul pertama Anda.' : 'Belum ada modul yang tersedia pada filter ini.' ?>
            </p>
            <div>
                <?= Html::a('<i class="fas fa-cloud-upload-alt me-1"></i> Unggah Modul Sekarang', ['create'], ['class' => 'btn btn-primary fw-bold px-4 py-2 rounded-pill shadow-sm']) ?>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($models as $m): 
                $isOwner = ($guru && $m->guru_id === $guru->id);
            ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100 bg-white hover-shadow transition" style="transition: all 0.25s ease;">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <!-- Badges bar -->
                                <div class="d-flex flex-wrap gap-1 align-items-center justify-content-between mb-2">
                                    <div class="d-flex gap-1 flex-wrap">
                                        <?php if ($m->mataPelajaran): ?>
                                            <span class="badge bg-primary text-white px-2 py-1">
                                                <i class="fas fa-book me-1"></i><?= Html::encode($m->mataPelajaran->nama_mapel) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($m->tingkat) && $m->tingkat !== 'semua'): ?>
                                            <span class="badge bg-light text-primary border border-primary px-2 py-1">
                                                Kelas <?= Html::encode($m->tingkat) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <?= $m->getStatusBadge() ?>
                                    </div>
                                </div>

                                <!-- Judul Modul -->
                                <h5 class="fw-bold text-dark mt-2 mb-2">
                                    <?= Html::a(Html::encode($m->judul), ['view', 'id' => $m->id], ['class' => 'text-dark text-decoration-none hover-primary']) ?>
                                </h5>

                                <!-- Guru & Unit -->
                                <div class="small text-muted mb-3">
                                    <div class="d-flex align-items-center gap-1 mb-1">
                                        <i class="fas fa-chalkboard-teacher text-secondary me-1"></i>
                                        <span class="fw-semibold text-secondary"><?= Html::encode($m->guru ? $m->guru->nama_lengkap : 'Guru ID ' . $m->guru_id) ?></span>
                                    </div>
                                    <?php if ($m->unit): ?>
                                        <div class="d-flex align-items-center gap-1">
                                            <i class="fas fa-building text-secondary me-1"></i>
                                            <span><?= Html::encode($m->unit->nama_unit) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Deskripsi ringkas -->
                                <?php if (!empty($m->deskripsi)): ?>
                                    <p class="text-muted small mb-3" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        <?= Html::encode($m->deskripsi) ?>
                                    </p>
                                <?php endif; ?>

                                <!-- Berkas File Info -->
                                <?php if (!empty($m->file_path)): ?>
                                    <div class="p-2 rounded-3 bg-light d-flex align-items-center justify-content-between mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <?= $m->getFileIcon() ?>
                                            <div>
                                                <span class="fw-semibold text-dark small d-block text-truncate" style="max-width: 170px;">
                                                    <?= Html::encode($m->file_nama_asli ?: basename($m->file_path)) ?>
                                                </span>
                                                <small class="text-muted" style="font-size: 11px;"><?= $m->getFileSizeFormatted() ?></small>
                                            </div>
                                        </div>
                                        <span class="badge bg-light text-muted border" style="font-size: 10px;">
                                            <i class="fas fa-download me-1"></i><?= (int)$m->jumlah_unduh ?>
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($m->link_eksternal)): ?>
                                    <div class="mb-3">
                                        <a href="<?= Html::encode($m->link_eksternal) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-info btn-sm w-100 text-truncate rounded-pill">
                                            <i class="fas fa-external-link-alt me-1"></i> Buka Tautan Materi Online
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Footer Card Actions -->
                            <div class="pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-wrap gap-1">
                                    <?= Html::a('<i class="fas fa-eye me-1"></i> Detail', ['view', 'id' => $m->id], [
                                        'class' => 'btn btn-outline-secondary btn-sm px-3 rounded-pill'
                                    ]) ?>
                                    <?= Html::a('<i class="fas fa-share-alt me-1"></i> Bagikan', ['share', 'id' => $m->id], [
                                        'class' => 'btn btn-outline-primary btn-sm px-3 rounded-pill',
                                        'title' => 'Buka Link / Bagikan Materi',
                                        'target' => '_blank'
                                    ]) ?>
                                    <?php if (!empty($m->file_path)): ?>
                                        <?= Html::a('<i class="fas fa-download me-1"></i> Unduh', ['download', 'id' => $m->id], [
                                            'class' => 'btn btn-success btn-sm px-3 rounded-pill fw-bold'
                                        ]) ?>
                                    <?php endif; ?>
                                </div>

                                <?php if ($isOwner || $isPrivileged): ?>
                                    <div class="dropdown">
                                        <button class="btn btn-light btn-sm rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 32px; height: 32px;">
                                            <i class="fas fa-ellipsis-v text-muted"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li>
                                                <?= Html::a('<i class="fas fa-edit me-2 text-warning"></i> Edit Modul', ['update', 'id' => $m->id], ['class' => 'dropdown-item small']) ?>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <?= Html::a('<i class="fas fa-trash me-2 text-danger"></i> Hapus Modul', ['delete', 'id' => $m->id], [
                                                    'class' => 'dropdown-item small text-danger',
                                                    'data' => [
                                                        'confirm' => 'Yakin ingin menghapus modul ajar ini beserta berkasnya?',
                                                        'method' => 'post',
                                                    ],
                                                ]) ?>
                                            </li>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-4">
            <?= \yii\widgets\LinkPager::widget([
                'pagination' => $dataProvider->pagination,
                'options' => ['class' => 'pagination justify-content-center'],
                'linkContainerOptions' => ['class' => 'page-item'],
                'linkOptions' => ['class' => 'page-link'],
                'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link'],
            ]) ?>
        </div>
    <?php endif; ?>
</div>
