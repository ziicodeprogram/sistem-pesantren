<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
use common\models\PenjengukanSantri;

$this->title = 'Buku Tamu & Rekap Penjengukan Santri';
$this->params['breadcrumbs'][] = $this->title;

$currentTab = $searchModel->filter_tab ?: 'hari_ini';
?>

<div class="penjengukan-santri-index">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #022c16 0%, #064e29 60%, #087443 100%); color: #fff;">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-warning text-dark fw-bold px-2 py-1 rounded-pill" style="font-size: 0.78rem;">
                        <i class="fas fa-shield-alt me-1"></i> Pos Keamanan Pesantren
                    </span>
                    <span class="badge bg-white bg-opacity-20 text-white border border-white border-opacity-25 px-2 py-1 rounded-pill" style="font-size: 0.78rem;">
                        Buku Tamu Kunjungan
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-white">Buku Tamu & Penjengukan Santri</h3>
                <p class="text-white-50 mb-0 small" style="font-size: 0.92rem;">
                    Pencatatan kunjungan / sambangan wali santri, pantauan tamu aktif di lingkungan pondok, dan riwayat waktu check-in & check-out.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="<?= Url::to(['scanner']) ?>" class="btn btn-warning fw-bold px-3 py-2 text-dark shadow-sm" style="border-radius: 10px;">
                    <i class="fas fa-barcode me-1"></i> Buka Scanner Penjengukan
                </a>
                <a href="<?= Url::to(['/santri/scan']) ?>" class="btn btn-outline-light fw-semibold px-3 py-2" style="border-radius: 10px;">
                    <i class="fas fa-id-card me-1"></i> Scanner Cek Profil
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Kartu Statistik Ringkasan -->
    <div class="row g-3 mb-4">
        <!-- Hari Ini -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; background: #ffffff;">
                <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background: #ecfdf5; color: #047857; flex-shrink: 0;">
                        <i class="fas fa-calendar-day fa-lg"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-semibold" style="font-size: 0.8rem;">Kunjungan Hari Ini</small>
                        <h3 class="fw-bold text-dark mb-0"><?= number_format($totalHariIni) ?></h3>
                        <small class="text-success fw-bold" style="font-size: 0.75rem;">Sesi Kunjungan</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sedang Menjenguk -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; background: #ffffff;">
                <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background: #fffbeb; color: #d97706; flex-shrink: 0;">
                        <i class="fas fa-walking fa-lg"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-semibold" style="font-size: 0.8rem;">Sedang Menjenguk (Aktif)</small>
                        <h3 class="fw-bold text-warning mb-0" style="color: #d97706 !important;"><?= number_format($sedangMenjenguk) ?></h3>
                        <small class="text-muted" style="font-size: 0.75rem;">Berada di Pondok</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Selesai Hari Ini -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; background: #ffffff;">
                <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background: #eff6ff; color: #2563eb; flex-shrink: 0;">
                        <i class="fas fa-check-circle fa-lg"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-semibold" style="font-size: 0.8rem;">Sudah Checkout Hari Ini</small>
                        <h3 class="fw-bold text-primary mb-0"><?= number_format($selesaiHariIni) ?></h3>
                        <small class="text-muted" style="font-size: 0.75rem;">Telah Pamit Pulang</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Orang Pengunjung -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; background: #ffffff;">
                <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background: #faf5ff; color: #7e22ce; flex-shrink: 0;">
                        <i class="fas fa-users fa-lg"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-semibold" style="font-size: 0.8rem;">Total Orang Tamu Hari Ini</small>
                        <h3 class="fw-bold text-dark mb-0" style="color: #7e22ce !important;"><?= number_format($totalPengunjungHariIni) ?></h3>
                        <small class="text-muted" style="font-size: 0.75rem;">Jiwa Rombongan</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar & Tabs -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <!-- Tabs Status -->
            <ul class="nav nav-pills card-header-pills gap-2">
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3 py-2 <?= ($currentTab === 'hari_ini') ? 'active bg-success text-white' : 'text-muted' ?>" 
                       href="<?= Url::to(['index', 'PenjengukanSantriSearch[filter_tab]' => 'hari_ini']) ?>" 
                       style="border-radius: 10px;">
                        <i class="fas fa-calendar-day me-1"></i> Hari Ini (<?= $totalHariIni ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3 py-2 <?= ($currentTab === 'sedang_menjenguk') ? 'active bg-warning text-dark' : 'text-muted' ?>" 
                       href="<?= Url::to(['index', 'PenjengukanSantriSearch[filter_tab]' => 'sedang_menjenguk']) ?>" 
                       style="border-radius: 10px;">
                        <i class="fas fa-walking me-1"></i> Sedang Menjenguk (<?= $sedangMenjenguk ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3 py-2 <?= ($currentTab === 'selesai') ? 'active bg-primary text-white' : 'text-muted' ?>" 
                       href="<?= Url::to(['index', 'PenjengukanSantriSearch[filter_tab]' => 'selesai']) ?>" 
                       style="border-radius: 10px;">
                        <i class="fas fa-check-circle me-1"></i> Selesai
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3 py-2 <?= ($currentTab === 'semua') ? 'active bg-secondary text-white' : 'text-muted' ?>" 
                       href="<?= Url::to(['index', 'PenjengukanSantriSearch[filter_tab]' => 'semua']) ?>" 
                       style="border-radius: 10px;">
                        <i class="fas fa-list me-1"></i> Semua Riwayat
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body p-3 p-lg-4">
            <!-- Form Filter & Pencarian -->
            <form method="get" action="<?= Url::to(['index']) ?>" class="row g-2 align-items-center">
                <input type="hidden" name="PenjengukanSantriSearch[filter_tab]" value="<?= Html::encode($currentTab) ?>">

                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0" style="border-radius: 10px 0 0 10px;">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" 
                               name="PenjengukanSantriSearch[q]" 
                               value="<?= Html::encode($searchModel->q) ?>" 
                               class="form-control border-start-0" 
                               placeholder="Cari santri, wali, no. HP, keperluan..." 
                               style="border-radius: 0 10px 10px 0;">
                    </div>
                </div>

                <div class="col-md-2">
                    <input type="date" 
                           name="PenjengukanSantriSearch[tanggal_mulai]" 
                           value="<?= Html::encode($searchModel->tanggal_mulai) ?>" 
                           class="form-control" 
                           title="Tanggal Mulai"
                           style="border-radius: 10px;">
                </div>

                <div class="col-md-2">
                    <input type="date" 
                           name="PenjengukanSantriSearch[tanggal_selesai]" 
                           value="<?= Html::encode($searchModel->tanggal_selesai) ?>" 
                           class="form-control" 
                           title="Tanggal Selesai"
                           style="border-radius: 10px;">
                </div>

                <div class="col-md-2">
                    <select name="PenjengukanSantriSearch[hubungan]" class="form-select" style="border-radius: 10px;">
                        <option value="">Semua Hubungan</option>
                        <option value="Ayah Kandung" <?= ($searchModel->hubungan === 'Ayah Kandung') ? 'selected' : '' ?>>Ayah Kandung</option>
                        <option value="Ibu Kandung" <?= ($searchModel->hubungan === 'Ibu Kandung') ? 'selected' : '' ?>>Ibu Kandung</option>
                        <option value="Orang Tua" <?= ($searchModel->hubungan === 'Orang Tua') ? 'selected' : '' ?>>Orang Tua</option>
                        <option value="Kakak" <?= ($searchModel->hubungan === 'Kakak') ? 'selected' : '' ?>>Kakak</option>
                        <option value="Wali Santri" <?= ($searchModel->hubungan === 'Wali Santri') ? 'selected' : '' ?>>Wali Santri</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-success fw-bold px-3 py-2 flex-grow-1" style="border-radius: 10px;">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    <a href="<?= Url::to(['index']) ?>" class="btn btn-light border px-3 py-2" title="Reset Filter" style="border-radius: 10px;">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark m-0">
                <i class="fas fa-table text-success me-2"></i> Rekapitulasi Data Kunjungan
            </h5>
            <div>
                <a href="<?= Url::to(['cetak', 'tanggal_mulai' => $searchModel->tanggal_mulai ?: date('Y-m-d'), 'tanggal_selesai' => $searchModel->tanggal_selesai ?: date('Y-m-d')]) ?>" 
                   target="_blank" 
                   class="btn btn-sm btn-outline-secondary fw-semibold" 
                   style="border-radius: 8px;">
                    <i class="fas fa-print me-1"></i> Cetak Rekap
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.88rem;">
                    <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; color: #475569;">
                        <tr>
                            <th class="ps-4 py-3" style="width: 140px;">No. Kunjungan</th>
                            <th class="py-3">Santri yang Dijenguk</th>
                            <th class="py-3">Wali / Penjenguk</th>
                            <th class="py-3" style="width: 200px;">Waktu & Durasi</th>
                            <th class="py-3">Keperluan & Titipan</th>
                            <th class="py-3" style="width: 130px;">Status</th>
                            <th class="pe-4 py-3 text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $models = $dataProvider->getModels();
                        if (empty($models)): 
                        ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-3x mb-3 text-secondary opacity-50 d-block"></i>
                                    <span class="fw-semibold">Tidak ada data penjengukan yang cocok dengan filter.</span><br>
                                    <small>Gunakan scanner atau tombol di atas untuk mencatat kedatangan wali santri.</small>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($models as $m): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <span class="badge bg-light text-dark border font-monospace"><?= Html::encode($m->nomor_kunjungan) ?></span>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                            Petugas: <?= Html::encode($m->nama_petugas ?: 'Keamanan') ?>
                                        </small>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-bold text-dark" style="font-size: 0.95rem;">
                                            <?= Html::encode($m->santri ? $m->santri->nama_lengkap : '-') ?>
                                        </div>
                                        <div class="text-muted small">
                                            NIS: <?= Html::encode($m->santri ? $m->santri->nis : '-') ?> &bull; 
                                            <span class="badge bg-light text-dark border px-1"><?= Html::encode($m->santri && $m->santri->unit ? $m->santri->unit->nama_unit : '-') ?></span>
                                            <span class="badge bg-light text-dark border px-1"><?= Html::encode($m->santri && $m->santri->kelas ? $m->santri->kelas->nama_kelas : '-') ?></span>
                                        </div>
                                        <small class="text-muted">
                                            <i class="fas fa-building text-success me-1"></i><?= Html::encode($m->santri ? $m->santri->komplek : '-') ?>
                                        </small>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-semibold text-dark"><?= Html::encode($m->nama_penjenguk) ?></div>
                                        <div class="text-muted small">
                                            <span class="badge bg-light text-muted border px-1"><?= Html::encode($m->hubungan) ?></span>
                                            <span>(<?= $m->jumlah_pengunjung ?> Orang)</span>
                                        </div>
                                        <?php if (!empty($m->no_hp)): ?>
                                            <small class="text-muted">
                                                <i class="fab fa-whatsapp text-success me-1"></i><?= Html::encode($m->no_hp) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3">
                                        <div class="small mb-1">
                                            <i class="fas fa-sign-in-alt text-success me-1"></i> <b>Masuk:</b> <?= date('d M, H:i', strtotime($m->waktu_masuk)) ?> WIB
                                        </div>
                                        <div class="small text-muted mb-1">
                                            <i class="fas fa-sign-out-alt text-danger me-1"></i> <b>Keluar:</b> 
                                            <?= !empty($m->waktu_keluar) ? (date('d M, H:i', strtotime($m->waktu_keluar)) . ' WIB') : '<span class="text-warning font-italic">Belum Checkout</span>' ?>
                                        </div>
                                        <small class="badge bg-light text-dark border px-2 py-0">
                                            <i class="fas fa-stopwatch me-1 text-primary"></i> Durasi: <?= $m->getDurasiKunjungan() ?>
                                        </small>
                                    </td>
                                    <td class="py-3">
                                        <div class="text-dark fw-semibold small"><?= Html::encode($m->keperluan) ?></div>
                                        <?php if (!empty($m->barang_titipan)): ?>
                                            <small class="text-muted d-block" style="max-width: 250px;">
                                                <i class="fas fa-box text-warning me-1"></i> <?= Html::encode($m->barang_titipan) ?>
                                            </small>
                                        <?php endif; ?>
                                        <?php if (!empty($m->catatan)): ?>
                                            <small class="text-muted d-block fst-italic">
                                                Catatan: <?= Html::encode($m->catatan) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3">
                                        <?= $m->getStatusBadge() ?>
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        <div class="btn-group shadow-sm" style="border-radius: 8px;">
                                            <?php if ($m->status === PenjengukanSantri::STATUS_SEDANG_MENJENGUK): ?>
                                                <a href="<?= Url::to(['check-out', 'id' => $m->id]) ?>" 
                                                   class="btn btn-sm btn-danger fw-bold" 
                                                   data-method="post" 
                                                   data-confirm="Apakah wali santri ini sudah selesai menjenguk dan pamit pulang?"
                                                   title="Check-Out / Pulang">
                                                    <i class="fas fa-sign-out-alt me-1"></i> Pulang
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?= Url::to(['view', 'id' => $m->id]) ?>" class="btn btn-sm btn-outline-primary" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= Url::to(['delete', 'id' => $m->id]) ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               data-method="post" 
                                               data-confirm="Apakah Anda yakin ingin menghapus catatan kunjungan ini?" 
                                               title="Hapus">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">
                    Menampilkan <b><?= count($models) ?></b> dari total <b><?= $dataProvider->getTotalCount() ?></b> catatan kunjungan.
                </small>
                <div>
                    <?= LinkPager::widget([
                        'pagination' => $dataProvider->pagination,
                        'options' => ['class' => 'pagination pagination-sm m-0'],
                        'linkContainerOptions' => ['class' => 'page-item'],
                        'linkOptions' => ['class' => 'page-link'],
                        'disabledListItemSubTagOptions' => ['class' => 'page-link'],
                    ]) ?>
                </div>
            </div>
        </div>
    </div>
</div>
