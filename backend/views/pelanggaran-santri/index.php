<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\PelanggaranSantri;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\PelanggaranSantriSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $stats array */

$this->title = 'Buku Catatan Pelanggaran Santri';
$this->params['subtitle'] = 'Pos Kamtib & Kedisiplinan • Buku Pelanggaran & Rekam Jejak Takzir';
$this->params['breadcrumbs'][] = $this->title;

$currentTab = $searchModel->filter_tab ?: 'semua';
?>

<div class="pelanggaran-santri-index pb-5">

    <!-- 1. HERO BANNER KAMTIB & KEDISIPLINAN -->
    <div class="card border-0 shadow-sm mb-4 overflow-hidden" 
         style="background: linear-gradient(135deg, #450a0a 0%, #7f1d1d 50%, #991b1b 100%); border-radius: 20px; color: #ffffff;">
        <div class="card-body p-4 p-md-4.5 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge px-3 py-1 text-uppercase fw-bold rounded-pill" 
                          style="background: rgba(254, 226, 226, 0.2); border: 1px solid rgba(254, 226, 226, 0.4); color: #fecaca; font-size: 11px;">
                        <i class="fas fa-shield-alt me-1"></i> Pos Keamanan & Kedisiplinan
                    </span>
                    <span class="badge bg-warning text-dark px-2.5 py-1 rounded-pill fw-bold" style="font-size: 11px;">
                        Tahun Ajaran <?= date('Y') ?>/<?= date('Y')+1 ?>
                    </span>
                </div>
                <h3 class="fw-bold text-white mb-1" style="letter-spacing: -0.01em;">
                    Buku Catatan Pelanggaran & Takzir Santri
                </h3>
                <p class="text-white text-opacity-80 m-0" style="font-size: 0.95rem;">
                    Pencatatan pelanggaran tata tertib, sistem poin kedisiplinan, dan pemantauan penuntasan takzir.
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <?= Html::a('<i class="fas fa-plus-circle me-1.5"></i> Catat Pelanggaran Baru', ['create'], [
                    'class' => 'btn btn-light fw-bold rounded-pill px-4 py-2.5 shadow-sm text-danger',
                    'style' => 'font-size: 0.95rem;'
                ]) ?>
                <?= Html::a('<i class="fas fa-chart-pie me-1"></i> Dashboard Keamanan', ['/santri-pulang/dashboard'], [
                    'class' => 'btn btn-outline-light rounded-pill px-3 py-2.5 fw-semibold small'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- 2. KPI METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-2 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 h-100 border-start border-4 border-secondary">
                <div class="text-muted small mb-1" style="font-size: 11px;">Total Dicatat</div>
                <h3 class="fw-bold text-dark mb-0"><?= number_format($stats['total']) ?></h3>
                <small class="text-muted" style="font-size: 10.5px;">Semua catatan</small>
            </div>
        </div>
        <div class="col-6 col-lg-2 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 h-100 border-start border-4 border-warning">
                <div class="text-muted small mb-1" style="font-size: 11px;">Dalam Proses</div>
                <h3 class="fw-bold text-warning mb-0"><?= number_format($stats['dalam_proses']) ?></h3>
                <small class="text-muted" style="font-size: 10.5px;">Belum tuntas takzir</small>
            </div>
        </div>
        <div class="col-6 col-lg-2 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 h-100 border-start border-4 border-success">
                <div class="text-muted small mb-1" style="font-size: 11px;">Selesai Dijalani</div>
                <h3 class="fw-bold text-success mb-0"><?= number_format($stats['selesai']) ?></h3>
                <small class="text-muted" style="font-size: 10.5px;">Sudah bersih takzir</small>
            </div>
        </div>
        <div class="col-6 col-lg-2 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 h-100 border-start border-4 border-danger">
                <div class="text-muted small mb-1" style="font-size: 11px;">Tingkat Berat</div>
                <h3 class="fw-bold text-danger mb-0"><?= number_format($stats['berat']) ?></h3>
                <small class="text-muted" style="font-size: 10.5px;">Poin &ge; 50</small>
            </div>
        </div>
        <div class="col-6 col-lg-2 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 h-100 border-start border-4 border-primary">
                <div class="text-muted small mb-1" style="font-size: 11px;">Pekan Ini</div>
                <h3 class="fw-bold text-primary mb-0"><?= number_format($stats['pekan_ini']) ?></h3>
                <small class="text-muted" style="font-size: 10.5px;">7 hari terakhir</small>
            </div>
        </div>
        <div class="col-6 col-lg-2 col-md-4">
            <div class="card border-0 shadow-xs rounded-4 bg-white p-3 h-100 border-start border-4 border-danger">
                <div class="text-muted small mb-1" style="font-size: 11px;">Hari Ini</div>
                <h3 class="fw-bold text-danger mb-0"><?= number_format($stats['hari_ini']) ?></h3>
                <small class="text-muted" style="font-size: 10.5px;"><?= date('d M Y') ?></small>
            </div>
        </div>
    </div>

    <!-- 3. TAB FILTER & PENCARIAN -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="card-body p-3 p-md-4">
            
            <!-- Quick Tabs -->
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="nav nav-pills gap-1.5 flex-nowrap overflow-auto pb-1" style="max-width: 100%;">
                    <a href="<?= Url::to(['index']) ?>" 
                       class="nav-link rounded-pill px-3 py-1.5 fw-semibold small <?= $currentTab === 'semua' ? 'active bg-dark text-white' : 'bg-light text-secondary' ?>">
                        Semua Pelanggaran
                    </a>
                    <a href="<?= Url::to(['index', 'PelanggaranSantriSearch[filter_tab]' => 'dalam_proses']) ?>" 
                       class="nav-link rounded-pill px-3 py-1.5 fw-semibold small <?= $currentTab === 'dalam_proses' ? 'active bg-warning text-dark' : 'bg-light text-secondary' ?>">
                        <i class="fas fa-hourglass-half me-1"></i> Dalam Proses (<?= $stats['dalam_proses'] ?>)
                    </a>
                    <a href="<?= Url::to(['index', 'PelanggaranSantriSearch[filter_tab]' => 'pekan_ini']) ?>" 
                       class="nav-link rounded-pill px-3 py-1.5 fw-semibold small <?= $currentTab === 'pekan_ini' ? 'active bg-primary text-white' : 'bg-light text-secondary' ?>">
                        <i class="fas fa-calendar-week me-1"></i> Pekan Ini (<?= $stats['pekan_ini'] ?>)
                    </a>
                    <a href="<?= Url::to(['index', 'PelanggaranSantriSearch[filter_tab]' => 'berat']) ?>" 
                       class="nav-link rounded-pill px-3 py-1.5 fw-semibold small <?= $currentTab === 'berat' ? 'active bg-danger text-white' : 'bg-light text-secondary' ?>">
                        <i class="fas fa-radiation me-1"></i> Tingkat Berat (<?= $stats['berat'] ?>)
                    </a>
                    <a href="<?= Url::to(['index', 'PelanggaranSantriSearch[filter_tab]' => 'selesai']) ?>" 
                       class="nav-link rounded-pill px-3 py-1.5 fw-semibold small <?= $currentTab === 'selesai' ? 'active bg-success text-white' : 'bg-light text-secondary' ?>">
                        <i class="fas fa-check-circle me-1"></i> Selesai (<?= $stats['selesai'] ?>)
                    </a>
                </div>

                <div class="text-muted small">
                    Menampilkan <b><?= $dataProvider->getTotalCount() ?></b> data pelanggaran
                </div>
            </div>

            <!-- Filter Search Form -->
            <form method="get" action="<?= Url::to(['index']) ?>" class="row g-2 align-items-center">
                <input type="hidden" name="PelanggaranSantriSearch[filter_tab]" value="<?= Html::encode($currentTab) ?>">
                
                <div class="col-12 col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                        <input type="text" name="PelanggaranSantriSearch[q]" value="<?= Html::encode($searchModel->q) ?>" 
                               class="form-control border-start-0" placeholder="Cari nama santri, NIS, no. register...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <?= Html::dropDownList('PelanggaranSantriSearch[kategori_pelanggaran]', $searchModel->kategori_pelanggaran, 
                        PelanggaranSantri::getKategoriList(), 
                        ['prompt' => '-- Semua Kategori --', 'class' => 'form-select']
                    ) ?>
                </div>
                <div class="col-6 col-md-2">
                    <?= Html::dropDownList('PelanggaranSantriSearch[tingkat_pelanggaran]', $searchModel->tingkat_pelanggaran, 
                        PelanggaranSantri::getTingkatList(), 
                        ['prompt' => '-- Semua Tingkat --', 'class' => 'form-select']
                    ) ?>
                </div>
                <div class="col-6 col-md-2">
                    <select name="PelanggaranSantriSearch[jenis_kelamin]" class="form-select">
                        <option value="">-- Semua Santri --</option>
                        <option value="L" <?= $searchModel->jenis_kelamin === 'L' ? 'selected' : '' ?>>Putra (Laki-laki)</option>
                        <option value="P" <?= $searchModel->jenis_kelamin === 'P' ? 'selected' : '' ?>>Putri (Perempuan)</option>
                    </select>
                </div>
                <div class="col-6 col-md-1">
                    <button type="submit" class="btn btn-danger w-100 fw-bold">
                        <i class="fas fa-filter"></i>
                    </button>
                </div>
            </form>

        </div>
    </div>

    <!-- 4. TABEL DAFTAR PELANGGARAN -->
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="bg-light text-secondary border-bottom border-light">
                    <tr>
                        <th class="ps-4 py-3" style="width: 140px;">No. Register & Tgl</th>
                        <th class="py-3">Santri & Asrama</th>
                        <th class="py-3">Bentuk Pelanggaran</th>
                        <th class="py-3 text-center" style="width: 130px;">Tingkat & Poin</th>
                        <th class="py-3">Sanksi / Takzir</th>
                        <th class="py-3 text-center" style="width: 130px;">Status</th>
                        <th class="pe-4 py-3 text-end" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($dataProvider->getCount() === 0): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-clipboard-check fa-3x mb-3 text-secondary opacity-50"></i>
                                <h6 class="fw-bold mb-1">Tidak Ada Catatan Pelanggaran</h6>
                                <p class="small text-muted mb-0">Belum ada data pelanggaran yang sesuai kriteria pencarian ini.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dataProvider->getModels() as $item): 
                            $santri = $item->santri;
                        ?>
                            <tr>
                                <!-- No. Register & Tanggal -->
                                <td class="ps-4 py-3">
                                    <span class="fw-bold text-dark font-monospace d-block" style="font-size: 12px;">
                                        <?= Html::encode($item->nomor_pelanggaran) ?>
                                    </span>
                                    <small class="text-muted" style="font-size: 11.5px;">
                                        <i class="far fa-calendar-alt me-1"></i> <?= date('d M Y', strtotime($item->tanggal_pelanggaran)) ?>
                                    </small>
                                    <span class="d-block text-muted" style="font-size: 10.5px;">
                                        <i class="far fa-clock me-1"></i> <?= Html::encode($item->waktu_pelanggaran ?: '-') ?> WIB
                                    </span>
                                </td>

                                <!-- Identitas Santri -->
                                <td class="py-3">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger fw-bold d-flex align-items-center justify-content-center flex-shrink-0" 
                                             style="width: 38px; height: 38px; font-size: 13px;">
                                            <?= strtoupper(substr($santri ? $santri->nama_lengkap : 'S', 0, 1)) ?>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 13.5px;">
                                                <?= Html::encode($santri ? $santri->nama_lengkap : '-') ?>
                                            </h6>
                                            <div class="text-muted" style="font-size: 11.5px;">
                                                NIS: <b><?= Html::encode($santri ? $santri->nis : '-') ?></b> &bull; 
                                                <span class="badge bg-light text-dark border px-1.5 py-0.5" style="font-size: 10px;">
                                                    <i class="fas fa-building me-1 text-danger"></i> <?= Html::encode($item->komplek ?: '-') ?> (Kmr <?= Html::encode($item->kamar ?: '-') ?>)
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Bentuk Pelanggaran -->
                                <td class="py-3">
                                    <span class="fw-bold text-dark d-block mb-0.5">
                                        <?= Html::encode($item->judul_pelanggaran) ?>
                                    </span>
                                    <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 10.5px;">
                                        <?= Html::encode($item->kategori_pelanggaran) ?>
                                    </span>
                                    <?php if (!empty($item->keterangan)): ?>
                                        <div class="text-muted small text-truncate mt-1" style="max-width: 250px; font-size: 11.5px;">
                                            <i><?= Html::encode($item->keterangan) ?></i>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Tingkat & Poin -->
                                <td class="py-3 text-center">
                                    <?= $item->getTingkatBadge() ?>
                                </td>

                                <!-- Sanksi / Takzir -->
                                <td class="py-3">
                                    <?php if (!empty($item->tindakan_hukuman)): ?>
                                        <div class="p-2 rounded bg-light border border-light small" style="font-size: 12px;">
                                            <i class="fas fa-gavel text-danger me-1"></i> <?= Html::encode($item->tindakan_hukuman) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small"><i>Belum ditentukan</i></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status Penyelesaian -->
                                <td class="py-3 text-center">
                                    <?= $item->getStatusBadge() ?>
                                </td>

                                <!-- Aksi -->
                                <td class="pe-4 py-3 text-end">
                                    <div class="btn-group btn-group-sm shadow-xs">
                                        <?php if ($item->status_penyelesaian === PelanggaranSantri::STATUS_DALAM_PROSES): ?>
                                            <?= Html::a('<i class="fas fa-check"></i>', ['selesaikan', 'id' => $item->id], [
                                                'class' => 'btn btn-outline-success',
                                                'title' => 'Tandai Takzir Sudah Selesai Dijalani',
                                                'data' => [
                                                    'method' => 'post',
                                                    'confirm' => 'Tandai bahwa santri ini telah selesai menjalani sanksi / takzir?',
                                                ],
                                            ]) ?>
                                        <?php endif; ?>
                                        <?= Html::a('<i class="fas fa-eye"></i>', ['view', 'id' => $item->id], [
                                            'class' => 'btn btn-outline-primary',
                                            'title' => 'Lihat Detail & Cetak Bukti Takzir'
                                        ]) ?>
                                        <?= Html::a('<i class="fas fa-pencil-alt"></i>', ['update', 'id' => $item->id], [
                                            'class' => 'btn btn-outline-secondary',
                                            'title' => 'Ubah Data'
                                        ]) ?>
                                        <?= Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $item->id], [
                                            'class' => 'btn btn-outline-danger',
                                            'title' => 'Hapus',
                                            'data' => [
                                                'method' => 'post',
                                                'confirm' => 'Apakah Anda yakin ingin menghapus catatan pelanggaran ini?',
                                            ],
                                        ]) ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($dataProvider->pagination->pageCount > 1): ?>
            <div class="card-footer bg-white border-0 py-3 px-4 d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    Halaman <?= $dataProvider->pagination->page + 1 ?> dari <?= $dataProvider->pagination->pageCount ?>
                </small>
                <?= \yii\bootstrap5\LinkPager::widget([
                    'pagination' => $dataProvider->pagination,
                    'options' => ['class' => 'pagination pagination-sm m-0'],
                ]) ?>
            </div>
        <?php endif; ?>
    </div>

</div>
