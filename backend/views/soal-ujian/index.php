<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use common\models\SoalUjian;

/** @var yii\web\View $this */
/** @var backend\models\SoalUjianSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\Guru|null $guru */
/** @var bool $isPrivileged */
/** @var string $tab */
/** @var array $stats */

if (!$isPrivileged) {
    $this->title = 'Naskah Soal Ujian Saya (UTS / UAS)';
} else {
    $this->title = 'Pengumpulan & Bank Naskah Soal Ujian (UTS / UAS)';
}
$this->params['breadcrumbs'][] = 'Soal Ujian';
?>

<div class="soal-ujian-index">
    <!-- Header Page -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill">
                    <i class="fas fa-file-invoice me-1"></i> <?= $isPrivileged ? 'Bank Soal & Evaluasi' : 'Portal Pengumpulan Soal' ?>
                </span>
            </div>
            <h4 class="fw-bold text-dark mb-0"><?= Html::encode($this->title) ?></h4>
            <p class="text-muted small mb-0"><?= $isPrivileged ? 'Manajemen dan monitoring pengumpulan berkas naskah soal UTS, UAS, dan asesmen madrasah.' : 'Daftar naskah soal UTS dan UAS yang telah Anda kumpulkan ke tim kurikulum.' ?></p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($isPrivileged): ?>
                <a href="<?= Url::to(['monitoring']) ?>" class="btn btn-outline-danger rounded-pill px-3 shadow-sm fw-semibold">
                    <i class="fas fa-chart-line me-1"></i> Monitoring Ketaatan Guru
                </a>
            <?php endif; ?>
            <a href="<?= Url::to(['create']) ?>" class="btn btn-primary rounded-pill px-3 shadow-sm">
                <i class="fas fa-plus-circle me-1"></i> Upload Naskah Soal
            </a>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                <div class="card-body p-3 d-flex align-items-center gap-2 gap-sm-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 p-sm-3 flex-shrink-0">
                        <i class="fas fa-file-alt fa-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <h4 class="fw-bold text-dark mb-0"><?= $stats['total'] ?></h4>
                        <small class="text-muted d-block text-truncate"><?= $isPrivileged ? 'Total Naskah' : 'Total Soal Saya' ?></small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                <div class="card-body p-3 d-flex align-items-center gap-2 gap-sm-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-3 p-2 p-sm-3 flex-shrink-0">
                        <i class="fas fa-check-circle fa-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <h4 class="fw-bold text-success mb-0"><?= $stats['disetujui'] ?></h4>
                        <small class="text-muted d-block text-truncate">Disetujui</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                <div class="card-body p-3 d-flex align-items-center gap-2 gap-sm-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-3 p-2 p-sm-3 flex-shrink-0">
                        <i class="fas fa-clock fa-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <h4 class="fw-bold text-warning mb-0"><?= $stats['menunggu'] ?></h4>
                        <small class="text-muted d-block text-truncate">Menunggu</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                <div class="card-body p-3 d-flex align-items-center gap-2 gap-sm-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-2 p-sm-3 flex-shrink-0">
                        <i class="fas fa-exclamation-triangle fa-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <h4 class="fw-bold text-danger mb-0"><?= $stats['revisi'] ?></h4>
                        <small class="text-muted d-block text-truncate">Perlu Revisi</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs (Hanya untuk Admin/Kurikulum yang juga Guru) -->
    <?php if ($isPrivileged && $guru): ?>
        <ul class="nav nav-tabs border-bottom mb-4">
            <li class="nav-item">
                <a class="nav-link <?= ($tab === 'semua') ? 'active fw-bold text-primary border-primary border-bottom-0' : 'text-muted' ?>" href="<?= Url::to(['index', 'tab' => 'semua']) ?>">
                    <i class="fas fa-layer-group me-1"></i> Bank Soal Unit
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tab === 'saya') ? 'active fw-bold text-primary border-primary border-bottom-0' : 'text-muted' ?>" href="<?= Url::to(['index', 'tab' => 'saya']) ?>">
                    <i class="fas fa-user-edit me-1"></i> Naskah Soal Saya
                </a>
            </li>
        </ul>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="get" action="<?= Url::to(['index']) ?>" class="row g-2 align-items-center">
                <input type="hidden" name="r" value="soal-ujian/index">
                <input type="hidden" name="tab" value="<?= Html::encode($tab) ?>">
                
                <div class="col-md-3">
                    <input type="text" name="SoalUjianSearch[q]" value="<?= Html::encode($searchModel->q) ?>" placeholder="Cari judul soal, mapel, atau berkas..." class="form-control">
                </div>

                <div class="col-md-2">
                    <select name="SoalUjianSearch[jenis_ujian]" class="form-select">
                        <option value="">-- Semua Ujian --</option>
                        <option value="UTS" <?= ($searchModel->jenis_ujian === 'UTS') ? 'selected' : '' ?>>UTS</option>
                        <option value="UAS" <?= ($searchModel->jenis_ujian === 'UAS') ? 'selected' : '' ?>>UAS</option>
                        <option value="Asesmen" <?= ($searchModel->jenis_ujian === 'Asesmen') ? 'selected' : '' ?>>Asesmen</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <select name="SoalUjianSearch[semester]" class="form-select">
                        <option value="">-- Semua Semester --</option>
                        <option value="Ganjil" <?= ($searchModel->semester === 'Ganjil') ? 'selected' : '' ?>>Ganjil</option>
                        <option value="Genap" <?= ($searchModel->semester === 'Genap') ? 'selected' : '' ?>>Genap</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <select name="SoalUjianSearch[status_verifikasi]" class="form-select">
                        <option value="">-- Semua Status --</option>
                        <option value="<?= SoalUjian::STATUS_MENUNGGU ?>" <?= ($searchModel->status_verifikasi === SoalUjian::STATUS_MENUNGGU) ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                        <option value="<?= SoalUjian::STATUS_DISETUJUI ?>" <?= ($searchModel->status_verifikasi === SoalUjian::STATUS_DISETUJUI) ? 'selected' : '' ?>>Disetujui (Siap Cetak)</option>
                        <option value="<?= SoalUjian::STATUS_REVISI ?>" <?= ($searchModel->status_verifikasi === SoalUjian::STATUS_REVISI) ? 'selected' : '' ?>>Perlu Revisi</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100 rounded-3">
                        <i class="fas fa-search me-1"></i> Filter
                    </button>
                    <a href="<?= Url::to(['index', 'tab' => $tab]) ?>" class="btn btn-outline-secondary rounded-3" title="Reset Filter">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
            'summaryOptions' => ['class' => 'p-3 text-muted small bg-light border-bottom'],
            'columns' => [
                [
                    'class' => 'yii\grid\SerialColumn',
                    'headerOptions' => ['class' => 'ps-4 text-center', 'style' => 'width: 50px;'],
                    'contentOptions' => ['class' => 'ps-4 text-center fw-bold text-muted'],
                ],
                [
                    'attribute' => 'judul',
                    'format' => 'raw',
                    'label' => 'Judul Naskah Soal',
                    'value' => function ($m) {
                        $html = '<div class="d-flex align-items-center">';
                        $html .= '<div class="me-3 fs-3">' . $m->getFileIcon() . '</div>';
                        $html .= '<div>';
                        $html .= '<a href="' . Url::to(['view', 'id' => $m->id, 'ref' => 'index']) . '" class="fw-bold text-dark text-decoration-none d-block">' . Html::encode($m->judul) . '</a>';
                        $html .= '<small class="text-muted">';
                        $html .= Html::encode($m->tipe_soal ?: 'Campuran');
                        if ($m->jumlah_soal) {
                            $html .= ' • ' . $m->jumlah_soal . ' Butir';
                        }
                        $html .= ' • ' . $m->getFileSizeFormatted();
                        $html .= '</small>';
                        $html .= '</div></div>';
                        return $html;
                    },
                ],
                [
                    'attribute' => 'mata_pelajaran_id',
                    'label' => 'Mata Pelajaran',
                    'format' => 'raw',
                    'value' => function ($m) {
                        return '<div class="fw-semibold text-dark">' . Html::encode($m->mataPelajaran ? ($m->mataPelajaran->nama_mapel . (!empty($m->mataPelajaran->nama_kitab) ? ' (' . $m->mataPelajaran->nama_kitab . ')' : '')) : '-') . '</div>'
                             . '<small class="text-muted">' . Html::encode($m->unit ? $m->unit->nama_unit : '-') . '</small>';
                    },
                ],
                [
                    'attribute' => 'guru_id',
                    'label' => 'Guru Penyusun',
                    'visible' => $isPrivileged,
                    'format' => 'raw',
                    'value' => function ($m) {
                        return '<div class="fw-semibold text-dark">' . Html::encode($m->guru ? $m->guru->nama_lengkap : '-') . '</div>';
                    },
                ],
                [
                    'attribute' => 'jenis_ujian',
                    'label' => 'Jenis / Semester',
                    'format' => 'raw',
                    'headerOptions' => ['class' => 'text-center'],
                    'contentOptions' => ['class' => 'text-center'],
                    'value' => function ($m) {
                        return '<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1 rounded-pill">' . Html::encode($m->jenis_ujian) . '</span><br>'
                             . '<small class="text-muted">' . Html::encode($m->semester) . '</small>';
                    },
                ],
                [
                    'attribute' => 'status_verifikasi',
                    'label' => 'Status Verifikasi',
                    'format' => 'raw',
                    'headerOptions' => ['class' => 'text-center'],
                    'contentOptions' => ['class' => 'text-center'],
                    'value' => function ($m) {
                        return $m->getStatusBadge();
                    },
                ],
                [
                    'attribute' => 'waktu_unggah',
                    'label' => 'Waktu Kumpul',
                    'headerOptions' => ['class' => 'text-center'],
                    'contentOptions' => ['class' => 'text-center text-muted small'],
                    'value' => function ($m) {
                        return $m->waktu_unggah ? date('d/m/Y H:i', strtotime($m->waktu_unggah)) : '-';
                    },
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'header' => 'Aksi',
                    'headerOptions' => ['class' => 'pe-4 text-end', 'style' => 'min-width: 140px;'],
                    'contentOptions' => ['class' => 'pe-4 text-end'],
                    'template' => '{view} {download} {update} {delete}',
                    'buttons' => [
                        'view' => function ($url, $m) {
                            return Html::a('<i class="fas fa-eye"></i>', ['view', 'id' => $m->id, 'ref' => 'index'], [
                                'class' => 'btn btn-sm btn-outline-primary rounded-circle me-1',
                                'title' => 'Lihat Detail',
                            ]);
                        },
                        'download' => function ($url, $m) {
                            if (empty($m->file_soal)) return '';
                            return Html::a('<i class="fas fa-download"></i>', ['download', 'id' => $m->id, 'type' => 'soal'], [
                                'class' => 'btn btn-sm btn-outline-success rounded-circle me-1',
                                'title' => 'Unduh Naskah Soal',
                            ]);
                        },
                        'update' => function ($url, $m) use ($isPrivileged, $guru) {
                            if (!$isPrivileged && (!$guru || $m->guru_id !== $guru->id)) return '';
                            if (!$isPrivileged && $m->status_verifikasi === SoalUjian::STATUS_DISETUJUI) return '';
                            return Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $m->id], [
                                'class' => 'btn btn-sm btn-outline-warning rounded-circle me-1',
                                'title' => 'Edit Naskah',
                            ]);
                        },
                        'delete' => function ($url, $m) use ($isPrivileged, $guru) {
                            if (!$isPrivileged && (!$guru || $m->guru_id !== $guru->id)) return '';
                            if (!$isPrivileged && $m->status_verifikasi === SoalUjian::STATUS_DISETUJUI) return '';
                            return Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $m->id], [
                                'class' => 'btn btn-sm btn-outline-danger rounded-circle',
                                'title' => 'Hapus Naskah',
                                'data' => [
                                    'confirm' => 'Hapus naskah soal ini?',
                                    'method' => 'post',
                                ],
                            ]);
                        },
                    ],
                ],
            ],
        ]) ?>
        </div>
    </div>
</div>
