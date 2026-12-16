<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var common\models\PeriodeLibur $model */
/** @var backend\models\AbsensiLiburSantriSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $stats */
/** @var string $currentTab */
/** @var array $komplekList */
/** @var array $kelasList */

$this->title = 'Presensi Liburan Santri: ' . $model->nama_libur;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Liburan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->nama_libur;

$today = date('Y-m-d');
?>

<div class="absensi-libur-dashboard">
    <!-- Header Card -->
    <div class="card border-0 shadow-sm mb-4 bg-gradient text-white" style="background: linear-gradient(135deg, #198754 0%, #0d6efd 100%);">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-white text-dark fw-bold px-3 py-1 fs-7 shadow-sm">
                            <i class="fas fa-umbrella-beach text-success me-1"></i>Agenda Liburan
                        </span>
                        <?= $model->getKategoriBadge() ?>
                        <?= $model->getStatusBadge() ?>
                    </div>
                    <h2 class="fw-bold mb-1 text-white"><?= Html::encode($model->nama_libur) ?></h2>
                    <p class="mb-0 text-white-50">
                        <i class="fas fa-calendar-alt me-1"></i> Mulai Pulang: <b><?= date('d M Y', strtotime($model->tanggal_mulai)) ?></b> &nbsp;|&nbsp; 
                        <i class="fas fa-hourglass-end me-1"></i> Batas Kembali ke Pondok: <b><?= date('d M Y', strtotime($model->tanggal_selesai)) ?></b>
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?= Html::a('<i class="fas fa-barcode me-1"></i> Scanner Pulang (Out)', ['scan-pulang', 'id' => $model->id], [
                        'class' => 'btn btn-warning btn-lg fw-bold shadow-sm px-3 text-dark'
                    ]) ?>
                    <?= Html::a('<i class="fas fa-qrcode me-1"></i> Scanner Kembali (In)', ['scan-kembali', 'id' => $model->id], [
                        'class' => 'btn btn-light btn-lg fw-bold shadow-sm px-3 text-primary'
                    ]) ?>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-light dropdown-toggle fw-bold" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-cog me-1"></i> Menu Lain
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li>
                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modal-pulang-massal">
                                    <i class="fas fa-users-slash text-success me-2"></i> Check-Out Massal Rombongan
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modal-kembali-massal">
                                    <i class="fas fa-users text-primary me-2"></i> Check-In Massal Kedatangan
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <?= Html::a('<i class="fas fa-print text-secondary me-2"></i> Cetak Berita Acara Rekap', ['cetak-rekap', 'id' => $model->id], [
                                    'class' => 'dropdown-item', 'target' => '_blank'
                                ]) ?>
                            </li>
                            <li>
                                <?= Html::a('<i class="fas fa-sync text-info me-2"></i> Sinkron Santri Baru', ['sync', 'id' => $model->id], [
                                    'class' => 'dropdown-item',
                                    'data-method' => 'post',
                                ]) ?>
                            </li>
                            <li>
                                <?= Html::a('<i class="fas fa-edit text-warning me-2"></i> Ubah Tanggal Libur', ['update', 'id' => $model->id], ['class' => 'dropdown-item']) ?>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 5 KPI Statistics Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Santri -->
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-white border-top border-4 border-primary">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-bold">Total Santri</small>
                    <h3 class="fw-bold text-dark mt-2 mb-0"><?= $stats['total_santri'] ?></h3>
                    <small class="text-primary"><i class="fas fa-user-friends me-1"></i>Santri Aktif</small>
                </div>
            </div>
        </div>

        <!-- Sudah Pulang -->
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-white border-top border-4 border-success">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-bold">Sudah Pulang</small>
                    <h3 class="fw-bold text-success mt-2 mb-0"><?= $stats['sudah_pulang'] ?></h3>
                    <small class="text-success"><i class="fas fa-check me-1"></i>Check-Out Libur</small>
                </div>
            </div>
        </div>

        <!-- Masih di Pondok -->
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-white border-top border-4 border-warning">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-bold">Di Pondok</small>
                    <h3 class="fw-bold text-warning mt-2 mb-0"><?= $stats['belum_pulang'] ?></h3>
                    <small class="text-muted"><i class="fas fa-hotel me-1"></i>Belum Pulang</small>
                </div>
            </div>
        </div>

        <!-- Sudah Kembali -->
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card border-0 shadow-sm h-100 bg-white border-top border-4 border-info">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-bold">Sudah Kembali</small>
                    <h3 class="fw-bold text-info mt-2 mb-0"><?= $stats['sudah_kembali'] ?></h3>
                    <small class="text-muted"><i class="fas fa-door-open me-1"></i>Tiba di Pesantren</small>
                </div>
            </div>
        </div>

        <!-- Belum Kembali / Terlambat -->
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card border-0 shadow-sm h-100 bg-white border-top border-4 border-danger">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-bold">Masih di Rumah</small>
                    <h3 class="fw-bold text-danger mt-2 mb-0">
                        <?= $stats['belum_kembali'] ?>
                        <?php if ($stats['terlambat'] > 0): ?>
                            <span class="fs-6 badge bg-danger text-white ms-1"><?= $stats['terlambat'] ?> Telat</span>
                        <?php endif; ?>
                    </h3>
                    <small class="text-danger"><i class="fas fa-clock me-1"></i>Belum Check-In</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Filter Tabs -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-2 border-0">
            <ul class="nav nav-pills card-header-pills">
                <li class="nav-item">
                    <a class="nav-link <?= empty($currentTab) || $currentTab === 'semua' ? 'active bg-dark' : 'text-muted' ?>" 
                       href="<?= Url::to(['absensi', 'id' => $model->id, 'AbsensiLiburSantriSearch[filter_tab]' => 'semua']) ?>">
                        Semua Santri (<?= $stats['total_santri'] ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentTab === 'belum_pulang' ? 'active bg-warning text-dark' : 'text-muted' ?>" 
                       href="<?= Url::to(['absensi', 'id' => $model->id, 'AbsensiLiburSantriSearch[filter_tab]' => 'belum_pulang']) ?>">
                        <i class="fas fa-hotel me-1"></i> Masih di Asrama (<?= $stats['belum_pulang'] ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentTab === 'sudah_pulang' ? 'active bg-success' : 'text-muted' ?>" 
                       href="<?= Url::to(['absensi', 'id' => $model->id, 'AbsensiLiburSantriSearch[filter_tab]' => 'sudah_pulang']) ?>">
                        <i class="fas fa-home me-1"></i> Sudah Pulang (<?= $stats['sudah_pulang'] ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentTab === 'belum_kembali' ? 'active bg-danger' : 'text-muted' ?>" 
                       href="<?= Url::to(['absensi', 'id' => $model->id, 'AbsensiLiburSantriSearch[filter_tab]' => 'belum_kembali']) ?>">
                        <i class="fas fa-user-clock me-1"></i> Belum Kembali (<?= $stats['belum_kembali'] ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentTab === 'sudah_kembali' ? 'active bg-info text-white' : 'text-muted' ?>" 
                       href="<?= Url::to(['absensi', 'id' => $model->id, 'AbsensiLiburSantriSearch[filter_tab]' => 'sudah_kembali']) ?>">
                        <i class="fas fa-check-circle me-1"></i> Tiba Kembali di Pondok (<?= $stats['sudah_kembali'] ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentTab === 'terlambat' ? 'active bg-danger text-white' : 'text-danger' ?>" 
                       href="<?= Url::to(['absensi', 'id' => $model->id, 'AbsensiLiburSantriSearch[filter_tab]' => 'terlambat']) ?>">
                        <i class="fas fa-exclamation-triangle me-1"></i> Terlambat Kembali (<?= $stats['terlambat'] ?>)
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body p-3 bg-light border-top border-bottom">
            <form method="get" action="<?= Url::to(['absensi', 'id' => $model->id]) ?>" class="row g-2 align-items-center">
                <input type="hidden" name="id" value="<?= $model->id ?>">
                <input type="hidden" name="AbsensiLiburSantriSearch[filter_tab]" value="<?= Html::encode($currentTab) ?>">

                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="AbsensiLiburSantriSearch[q]" class="form-control" placeholder="Cari nama santri, NIS, penjemput..." value="<?= Html::encode($searchModel->q) ?>">
                    </div>
                </div>

                <div class="col-md-3">
                    <select name="AbsensiLiburSantriSearch[komplek]" class="form-select">
                        <option value="">-- Semua Asrama / Komplek --</option>
                        <?php foreach ($komplekList as $kmp): ?>
                            <option value="<?= Html::encode($kmp) ?>" <?= $searchModel->komplek == $kmp ? 'selected' : '' ?>><?= Html::encode($kmp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <select name="AbsensiLiburSantriSearch[kelas_id]" class="form-select">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelasList as $kls): ?>
                            <option value="<?= $kls->id ?>" <?= $searchModel->kelas_id == $kls->id ? 'selected' : '' ?>><?= Html::encode($kls->nama_kelas) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Filter</button>
                    <?= Html::a('<i class="fas fa-redo"></i>', ['absensi', 'id' => $model->id], ['class' => 'btn btn-outline-secondary', 'title' => 'Reset Filter']) ?>
                </div>
            </form>
        </div>

        <!-- Table Data -->
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 50px;">#</th>
                            <th>SANTRI & ASRAMA</th>
                            <th>KELAS & UNIT</th>
                            <th>STATUS KEPULANGAN</th>
                            <th>PENJEMPUT / KONTAK</th>
                            <th>STATUS KEDATANGAN KEMBALI</th>
                            <th class="text-end pe-3" style="width: 140px;">AKSI & WA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $items = $dataProvider->getModels();
                        if (empty($items)):
                        ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-user-clock fa-3x mb-3 text-secondary opacity-50"></i>
                                    <h6>Tidak ada data santri yang sesuai kriteria filter.</h6>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $pagination = $dataProvider->getPagination();
                            $startIndex = $pagination ? $pagination->getOffset() : 0;
                            foreach ($items as $idx => $row): 
                                $s = $row->santri;
                                if (!$s) continue;
                                $baseUrl = Url::base(true);
                                $fotoUrl = !empty($s->foto) ? $baseUrl . '/uploads/santri/' . $s->foto : null;
                            ?>
                                <tr>
                                    <td class="ps-3 text-muted fw-bold"><?= $startIndex + $idx + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle bg-light border me-2 d-flex align-items-center justify-content-center overflow-hidden" style="width: 40px; height: 40px; min-width: 40px;">
                                                <?php if ($fotoUrl): ?>
                                                    <img src="<?= $fotoUrl ?>" alt="" class="w-100 h-100" style="object-fit: cover;">
                                                <?php else: ?>
                                                    <i class="fas fa-user text-muted"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= Html::encode($s->nama_lengkap) ?></div>
                                                <small class="text-muted">NIS: <?= Html::encode($s->nis) ?> • <i class="fas fa-hotel text-secondary me-1"></i><?= Html::encode($s->komplek ?: '-') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= Html::encode($s->kelas ? $s->kelas->nama_kelas : '-') ?></div>
                                        <small class="text-muted"><?= Html::encode($s->unit ? $s->unit->nama_unit : '-') ?></small>
                                    </td>
                                    <td>
                                        <?= $row->getStatusPulangBadge() ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= Html::encode($row->penjemput_nama ?: '-') ?></div>
                                        <small class="text-muted"><?= Html::encode($row->penjemput_hubungan ?: 'Wali') ?> • <?= Html::encode($row->penjemput_kontak ?: '-') ?></small>
                                    </td>
                                    <td>
                                        <?= $row->getStatusKembaliBadge() ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="btn-group btn-group-sm">
                                            <?php if ($row->status_pulang === 'sudah_pulang'): ?>
                                                <a href="<?= $row->getUrlWaKonfirmasiPulang() ?>" target="_blank" class="btn btn-outline-success" title="Kirim WA Konfirmasi Pulang">
                                                    <i class="fab fa-whatsapp"></i>
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($row->status_kembali === 'sudah_kembali'): ?>
                                                <a href="<?= $row->getUrlWaKonfirmasiKembali() ?>" target="_blank" class="btn btn-outline-primary" title="Kirim WA Konfirmasi Tiba di Pondok">
                                                    <i class="fab fa-whatsapp"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <span class="text-muted small">Menampilkan <?= $dataProvider->getCount() ?> dari <?= $dataProvider->getTotalCount() ?> santri</span>
                <?= LinkPager::widget([
                    'pagination' => $dataProvider->pagination,
                    'options' => ['class' => 'pagination pagination-sm mb-0'],
                ]) ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Check-Out Massal -->
<div class="modal fade" id="modal-pulang-massal" tabindex="-1" aria-labelledby="modalPulangMassalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <?php $formPulang = yii\widgets\ActiveForm::begin(['action' => ['pulang-massal', 'id' => $model->id], 'method' => 'post']); ?>
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="modalPulangMassalLabel"><i class="fas fa-users-slash me-2"></i>Check-Out Kepulangan Massal</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-info py-2 small">
                    <i class="fas fa-info-circle me-1"></i> Gunakan fitur ini untuk mencatat kepulangan rombongan santri sekaligus (misal rombongan bus atau kepulangan per asrama/kelas).
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Pilih Asrama / Komplek (Opsional)</label>
                    <select name="komplek" class="form-select">
                        <option value="">-- Semua Komplek --</option>
                        <?php foreach ($komplekList as $kmp): ?>
                            <option value="<?= Html::encode($kmp) ?>"><?= Html::encode($kmp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Pilih Kelas (Opsional)</label>
                    <select name="kelas_id" class="form-select">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelasList as $kls): ?>
                            <option value="<?= $kls->id ?>"><?= Html::encode($kls->nama_kelas) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Keterangan / Rombongan</label>
                    <input type="text" name="penjemput_hubungan" class="form-control" value="Rombongan Bus / Liburan Bersama" placeholder="Contoh: Rombongan Bus Pantura / Pulang Mandiri">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success fw-bold" onclick="return confirm('Apakah Anda yakin ingin melakukan check-out kepulangan massal untuk santri terpilih?')">
                    <i class="fas fa-check me-1"></i> Proses Check-Out Massal
                </button>
            </div>
            <?php yii\widgets\ActiveForm::end(); ?>
        </div>
    </div>
</div>

<!-- Modal Check-In Massal -->
<div class="modal fade" id="modal-kembali-massal" tabindex="-1" aria-labelledby="modalKembaliMassalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <?php $formKembali = yii\widgets\ActiveForm::begin(['action' => ['kembali-massal', 'id' => $model->id], 'method' => 'post']); ?>
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="modalKembaliMassalLabel"><i class="fas fa-users me-2"></i>Check-In Kedatangan Massal</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-info py-2 small">
                    <i class="fas fa-info-circle me-1"></i> Catat kedatangan kembali rombongan santri yang telah tiba di pondok secara massal.
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Pilih Asrama / Komplek (Opsional)</label>
                    <select name="komplek" class="form-select">
                        <option value="">-- Semua Komplek --</option>
                        <?php foreach ($komplekList as $kmp): ?>
                            <option value="<?= Html::encode($kmp) ?>"><?= Html::encode($kmp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Pilih Kelas (Opsional)</label>
                    <select name="kelas_id" class="form-select">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelasList as $kls): ?>
                            <option value="<?= $kls->id ?>"><?= Html::encode($kls->nama_kelas) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-bold" onclick="return confirm('Apakah Anda yakin ingin melakukan check-in kedatangan kembali massal?')">
                    <i class="fas fa-check me-1"></i> Proses Check-In Massal
                </button>
            </div>
            <?php yii\widgets\ActiveForm::end(); ?>
        </div>
    </div>
</div>
