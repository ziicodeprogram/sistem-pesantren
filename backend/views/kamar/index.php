<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\Kamar;

/** @var yii\web\View $this */
/** @var backend\models\KamarSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $viewMode */
/** @var int $totalKamar */
/** @var int $totalKapasitas */
/** @var int $totalSantriTerisi */
/** @var int $totalKosong */
/** @var int $totalSantriBelumKamar */
/** @var array $listKomplek */

$this->title = 'Manajemen Kamar & Pemukiman Asrama Santri';
$this->params['breadcrumbs'][] = $this->title;

$kamars = $dataProvider->getModels();
$persenTerisiAsrama = $totalKapasitas > 0 ? round(($totalSantriTerisi / $totalKapasitas) * 100) : 0;
?>

<div class="kamar-index pb-4">
    <!-- Header & Action Button -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-bed text-success me-2"></i>Manajemen Kamar & Asrama Santri
            </h4>
            <p class="text-muted small mb-0">
                Pantau daya tampung ranjang, keterisian kamar santri secara visual, dan masukkan santri ke kamar secara efisien.
            </p>
        </div>
        <div class="d-flex gap-2">
            <?= Html::a('<i class="fas fa-plus me-1"></i> Tambah Kamar Baru', ['create'], [
                'class' => 'btn btn-success fw-bold shadow-sm px-3 py-2 rounded-pill'
            ]) ?>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Kamar -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Total Kamar</span>
                        <h3 class="fw-bold text-dark mt-1 mb-0"><?= number_format($totalKamar) ?></h3>
                        <small class="text-muted">Kamar Terdaftar</small>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-door-closed fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Kapasitas Ranjang -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Kapasitas Ranjang</span>
                        <h3 class="fw-bold text-primary mt-1 mb-0"><?= number_format($totalKapasitas) ?></h3>
                        <small class="text-primary fw-semibold">Tempat Tidur Total</small>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-bed fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Terisi Santri -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Santri Terisi</span>
                        <h3 class="fw-bold text-info mt-1 mb-0"><?= number_format($totalSantriTerisi) ?> <small class="fs-6 text-muted">(<?= $persenTerisiAsrama ?>%)</small></h3>
                        <small class="text-info fw-semibold">Bermukim di Asrama</small>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-users fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sisa Ranjang Kosong -->
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Ranjang Kosong</span>
                        <h3 class="fw-bold text-warning mt-1 mb-0"><?= number_format($totalKosong) ?></h3>
                        <small class="text-warning fw-semibold">Siap Ditempati</small>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-check-circle fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert jika ada santri yang belum punya kamar -->
    <?php if ($totalSantriBelumKamar > 0): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 p-3 d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-warning bg-opacity-25 text-warning p-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        Pemberitahuan: Terdeteksi <b><?= $totalSantriBelumKamar ?> santri aktif</b> belum ditempatkan ke dalam kamar asrama.
                    </h6>
                    <small class="text-muted">Buka detail kamar di bawah untuk memasukkan santri secara cepat dengan checklist.</small>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Navigation & Filter Toolbar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <!-- Komplek Pills -->
                <div class="d-flex flex-wrap gap-1 align-items-center">
                    <span class="text-muted small fw-bold me-1">Komplek:</span>
                    <?= Html::a('Semua', ['index'], [
                        'class' => 'badge px-3 py-2 rounded-pill text-decoration-none ' . (empty($searchModel->gedung_komplek) && empty($searchModel->jenis_kelamin) ? 'bg-success text-white' : 'bg-light text-muted border')
                    ]) ?>
                    <?= Html::a('👨 Putra', ['index', 'KamarSearch[jenis_kelamin]' => 'L'], [
                        'class' => 'badge px-3 py-2 rounded-pill text-decoration-none ' . ($searchModel->jenis_kelamin === 'L' ? 'bg-primary text-white' : 'bg-light text-muted border')
                    ]) ?>
                    <?= Html::a('🧕 Putri', ['index', 'KamarSearch[jenis_kelamin]' => 'P'], [
                        'class' => 'badge px-3 py-2 rounded-pill text-decoration-none ' . ($searchModel->jenis_kelamin === 'P' ? 'bg-pink text-white' : 'bg-light text-muted border'),
                        'style' => $searchModel->jenis_kelamin === 'P' ? 'background:#ec4899 !important;' : ''
                    ]) ?>

                    <?php foreach ($listKomplek as $kmp): if (empty($kmp)) continue; ?>
                        <?= Html::a(Html::encode($kmp), ['index', 'KamarSearch[gedung_komplek]' => $kmp], [
                            'class' => 'badge px-3 py-2 rounded-pill text-decoration-none ' . ($searchModel->gedung_komplek === $kmp ? 'bg-dark text-white' : 'bg-light text-muted border')
                        ]) ?>
                    <?php endforeach; ?>
                </div>

                <!-- Search form & view mode toggle -->
                <div class="d-flex align-items-center gap-2 w-100 w-md-auto">
                    <form method="get" action="<?= Url::to(['index']) ?>" class="d-flex gap-2">
                        <div class="input-group input-group-sm" style="max-width: 250px;">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="KamarSearch[q]" value="<?= Html::encode($searchModel->q) ?>" class="form-control bg-light border-start-0" placeholder="Cari kamar / pembina...">
                        </div>
                        <button class="btn btn-sm btn-primary rounded-pill px-3" type="submit">Cari</button>
                    </form>

                    <div class="btn-group btn-group-sm">
                        <?= Html::a('<i class="fas fa-th-large"></i>', ['index', 'view' => 'grid'] + Yii::$app->request->queryParams, [
                            'class' => 'btn ' . ($viewMode !== 'table' ? 'btn-success' : 'btn-outline-secondary'),
                            'title' => 'Tampilan Kartu Visual'
                        ]) ?>
                        <?= Html::a('<i class="fas fa-table"></i>', ['index', 'view' => 'table'] + Yii::$app->request->queryParams, [
                            'class' => 'btn ' . ($viewMode === 'table' ? 'btn-success' : 'btn-outline-secondary'),
                            'title' => 'Tampilan Tabel'
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tampilan Visual Cards (Grid) -->
    <?php if ($viewMode !== 'table'): ?>
        <?php if (empty($kamars)): ?>
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
                <i class="fas fa-bed fa-3x text-muted opacity-50 mb-3"></i>
                <h5 class="fw-bold text-dark">Belum ada kamar yang terdaftar</h5>
                <p class="text-muted small mb-3">Mulai atur asrama santri dengan menambahkan kamar baru.</p>
                <div>
                    <?= Html::a('<i class="fas fa-plus me-1"></i> Tambah Kamar Baru', ['create'], ['class' => 'btn btn-success fw-bold px-4 py-2 rounded-pill shadow-sm']) ?>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php
                $occupantCounts = $occupantCounts ?? [];
                foreach ($kamars as $km):
                    $terisi = isset($occupantCounts[(int)$km->id]) ? (int)$occupantCounts[(int)$km->id] : $km->getJumlahTerisi();
                    $kapasitas = (int)$km->kapasitas;
                    $sisa = max(0, $kapasitas - $terisi);
                    $persen = $kapasitas > 0 ? min(100, round(($terisi / $kapasitas) * 100)) : 0;
                    $kapBadgeClass = ($kapasitas > 0 && $terisi >= $kapasitas) ? 'bg-danger' : (($persen >= 80) ? 'bg-warning text-dark' : 'bg-success');
                    $kapBadgeText = ($kapasitas > 0 && $terisi >= $kapasitas) ? 'Penuh' : ($sisa . ' Kosong');
                    $barColor = ($persen >= 100) ? 'bg-danger' : (($persen >= 80) ? 'bg-warning' : 'bg-success');
                ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100 bg-white" style="transition: transform 0.2s ease;">
                            <div class="card-body p-4 d-flex flex-column justify-content-between">
                                <div>
                                    <!-- Badges -->
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <?= $km->getGenderBadge() ?>
                                        <span class="badge <?= $kapBadgeClass ?> rounded-pill px-2 py-1"><?= Html::encode($kapBadgeText) ?></span>
                                    </div>

                                    <!-- Nama Kamar & Komplek -->
                                    <h5 class="fw-bold text-dark mb-1">
                                        <?= Html::a(Html::encode($km->nama_kamar), ['view', 'id' => $km->id], ['class' => 'text-dark text-decoration-none']) ?>
                                    </h5>
                                    <div class="text-muted small mb-3">
                                        <i class="fas fa-building text-secondary me-1"></i> <?= Html::encode($km->gedung_komplek) ?>
                                        <?php if (!empty($km->lantai)): ?>
                                            &bull; <?= Html::encode($km->lantai) ?>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Keterisian Ranjang Visual Bar -->
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center small mb-1">
                                            <span class="text-muted fw-semibold">Keterisian Ranjang:</span>
                                            <span class="fw-bold text-dark"><?= $terisi ?> / <?= $kapasitas ?> Santri (<?= $persen ?>%)</span>
                                        </div>
                                        <div class="progress" style="height: 8px; border-radius: 10px;">
                                            <div class="progress-bar <?= $barColor ?>" role="progressbar" style="width: <?= $persen ?>%;" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>

                                    <!-- Wali Kamar & Fasilitas -->
                                    <div class="p-2 rounded-3 bg-light small mb-3">
                                        <div class="d-flex align-items-center gap-1 text-muted mb-1">
                                            <i class="fas fa-user-shield text-success me-1"></i>
                                            <span>Pembina: <b><?= Html::encode($km->wali_kamar ?: 'Belum ditentukan') ?></b></span>
                                        </div>
                                        <?php if (!empty($km->keterangan)): ?>
                                            <div class="text-muted text-truncate" title="<?= Html::encode($km->keterangan) ?>" style="font-size: 11px;">
                                                <i class="fas fa-info-circle me-1 text-secondary"></i><?= Html::encode($km->keterangan) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Actions Bar -->
                                <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                                    <?= Html::a('<i class="fas fa-users me-1"></i> Kelola Santri (' . $terisi . ')', ['view', 'id' => $km->id], [
                                        'class' => 'btn btn-primary btn-sm px-3 rounded-pill fw-bold'
                                    ]) ?>

                                    <div class="dropdown">
                                        <button class="btn btn-light btn-sm rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 32px; height: 32px;">
                                            <i class="fas fa-ellipsis-v text-muted"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li>
                                                <?= Html::a('<i class="fas fa-print me-2 text-primary"></i> Cetak Daftar Pintu', ['cetak-daftar', 'id' => $km->id], ['class' => 'dropdown-item small', 'target' => '_blank']) ?>
                                            </li>
                                            <li>
                                                <?= Html::a('<i class="fas fa-edit me-2 text-warning"></i> Edit Kamar', ['update', 'id' => $km->id], ['class' => 'dropdown-item small']) ?>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <?= Html::a('<i class="fas fa-trash me-2 text-danger"></i> Hapus Kamar', ['delete', 'id' => $km->id], [
                                                    'class' => 'dropdown-item small text-danger',
                                                    'data' => [
                                                        'confirm' => 'Yakin ingin menghapus data kamar ini? Santri di kamar ini akan dikosongkan.',
                                                        'method' => 'post',
                                                    ],
                                                ]) ?>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <!-- Tampilan Tabel -->
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3 py-3" style="width: 50px;">#</th>
                            <th>NAMA KAMAR</th>
                            <th>GEDUNG / KOMPLEK</th>
                            <th>JENIS</th>
                            <th>KAPASITAS</th>
                            <th>TERISI</th>
                            <th>SISA BED</th>
                            <th>WALI KAMAR</th>
                            <th class="text-end pe-3">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kamars)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">Belum ada kamar yang terdaftar</td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $occupantCounts = $occupantCounts ?? [];
                            foreach ($kamars as $idx => $km):
                                $terisi = isset($occupantCounts[(int)$km->id]) ? (int)$occupantCounts[(int)$km->id] : $km->getJumlahTerisi();
                                $kapasitas = (int)$km->kapasitas;
                                $sisa = max(0, $kapasitas - $terisi);
                                $persen = $kapasitas > 0 ? min(100, round(($terisi / $kapasitas) * 100)) : 0;
                                $kapBadgeClass = ($kapasitas > 0 && $terisi >= $kapasitas) ? 'bg-danger' : (($persen >= 80) ? 'bg-warning text-dark' : 'bg-success');
                            ?>
                                <tr>
                                    <td class="ps-3 fw-bold text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark fs-6"><?= Html::encode($km->nama_kamar) ?></div>
                                        <small class="text-muted"><?= Html::encode($km->lantai ?: '-') ?></small>
                                    </td>
                                    <td><span class="badge bg-light text-dark border px-2 py-1"><?= Html::encode($km->gedung_komplek) ?></span></td>
                                    <td><?= $km->getGenderBadge() ?></td>
                                    <td class="fw-bold"><?= $kapasitas ?> Santri</td>
                                    <td><span class="badge <?= $kapBadgeClass ?> rounded-pill px-2 py-1"><?= $terisi ?> / <?= $kapasitas ?></span></td>
                                    <td class="fw-bold text-<?= $sisa > 0 ? 'success' : 'danger' ?>"><?= $sisa ?> Bed</td>
                                    <td><?= Html::encode($km->wali_kamar ?: '-') ?></td>
                                    <td class="text-end pe-3">
                                        <?= Html::a('<i class="fas fa-users me-1"></i> Kelola', ['view', 'id' => $km->id], ['class' => 'btn btn-sm btn-primary rounded-pill px-3']) ?>
                                        <?= Html::a('<i class="fas fa-print"></i>', ['cetak-daftar', 'id' => $km->id], ['class' => 'btn btn-sm btn-outline-secondary rounded-pill ms-1', 'target' => '_blank', 'title' => 'Cetak']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="mt-4">
        <?= \yii\widgets\LinkPager::widget([
            'pagination' => $dataProvider->pagination,
            'options' => ['class' => 'pagination justify-content-center'],
            'linkContainerOptions' => ['class' => 'page-item'],
            'linkOptions' => ['class' => 'page-link'],
            'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link'],
        ]) ?>
    </div>
</div>
