<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\SoalUjian;

/** @var yii\web\View $this */
/** @var array $results */
/** @var int $totalWajib */
/** @var int $countSudah */
/** @var int $countBelum */
/** @var int $countDisetujui */
/** @var int $countRevisi */
/** @var int $countMenunggu */
/** @var float $persenKumpul */
/** @var int|null $unitId */
/** @var int|null $tahunId */
/** @var string $semester */
/** @var string $jenisUjian */
/** @var string $statusKumpul */
/** @var string $keyword */
/** @var array $units */
/** @var array $tahunList */
/** @var bool $isPrivileged */
/** @var bool $isSuperAdmin */

$this->title = 'Monitoring Pengumpulan Soal ' . Html::encode($jenisUjian) . ' (' . Html::encode($semester) . ')';
$this->params['breadcrumbs'][] = ['label' => 'Soal Ujian', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Monitoring Guru';
?>

<div class="soal-ujian-monitoring">
    <!-- Header Page -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2.5 py-1 rounded-pill">
                    <i class="fas fa-chart-line me-1"></i> Dashboard Monitoring Kurikulum
                </span>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill">
                    <?= Html::encode($jenisUjian) ?> - <?= Html::encode($semester) ?>
                </span>
            </div>
            <h4 class="fw-bold text-dark mb-0">Monitoring Ketaatan Pengumpulan Soal UTS / UAS</h4>
            <p class="text-muted small mb-0">Pantau secara riil pengajar yang sudah dan belum mengumpulkan naskah soal ujian beserta integrasi pengingat WhatsApp.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= Url::to(['cetak-monitoring', 'unit_id' => $unitId, 'tahun_akademik_id' => $tahunId, 'semester' => $semester, 'jenis_ujian' => $jenisUjian, 'status' => $statusKumpul]) ?>" target="_blank" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
                <i class="fas fa-print me-1"></i> Cetak Rekap
            </a>
            <a href="<?= Url::to(['index']) ?>" class="btn btn-outline-primary rounded-pill px-3 shadow-sm">
                <i class="fas fa-folder-open me-1"></i> Bank Soal Terkumpul
            </a>
            <a href="<?= Url::to([
                'create',
                'ref' => 'monitoring',
                'unit_id' => $unitId,
                'tahun_akademik_id' => $tahunId,
                'semester' => $semester,
                'jenis_ujian' => $jenisUjian,
                'status' => $statusKumpul,
                'q' => $keyword,
            ]) ?>" class="btn btn-primary rounded-pill px-3 shadow-sm">
                <i class="fas fa-upload me-1"></i> Upload Soal Baru
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form method="get" action="<?= Url::to(['monitoring']) ?>" class="row g-3 align-items-end">
                <input type="hidden" name="r" value="soal-ujian/monitoring">
                
                <?php if (!empty($isSuperAdmin)): ?>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-muted">Unit Pendidikan</label>
                        <select name="unit_id" class="form-select" id="monitoring-unit-select">
                            <option value="">-- Semua Unit Pendidikan --</option>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= $u->id ?>" <?= ($unitId == $u->id) ? 'selected' : '' ?>>
                                    <?= Html::encode($u->nama_unit) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="unit_id" value="<?= Html::encode($unitId) ?>">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-muted">Unit Pendidikan</label>
                        <input type="text" class="form-control bg-light fw-bold text-dark" value="<?= Html::encode(!empty($units) ? reset($units)->nama_unit : 'Unit ' . $unitId) ?>" readonly>
                    </div>
                <?php endif; ?>

                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Tahun Akademik</label>
                    <select name="tahun_akademik_id" class="form-select" id="monitoring-tahun-select">
                        <option value="">-- Pilih Tahun --</option>
                        <?php foreach ($tahunList as $t): ?>
                            <?php
                                $unitBadge = ($isSuperAdmin && empty($unitId) && $t->unit) ? ' [' . $t->unit->nama_unit . ']' : '';
                                $activeBadge = $t->status_aktif ? ' (Aktif)' : '';
                            ?>
                            <option value="<?= $t->id ?>" <?= ($tahunId == $t->id) ? 'selected' : '' ?>>
                                <?= Html::encode($t->nama_tahun . $unitBadge . $activeBadge) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Semester</label>
                    <select name="semester" class="form-select">
                        <option value="Ganjil" <?= ($semester === 'Ganjil') ? 'selected' : '' ?>>Semester Ganjil</option>
                        <option value="Genap" <?= ($semester === 'Genap') ? 'selected' : '' ?>>Semester Genap</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Jenis Ujian</label>
                    <select name="jenis_ujian" class="form-select fw-semibold text-primary">
                        <option value="UTS" <?= ($jenisUjian === 'UTS') ? 'selected' : '' ?>>UTS (Tengah Semester)</option>
                        <option value="UAS" <?= ($jenisUjian === 'UAS') ? 'selected' : '' ?>>UAS (Akhir Semester)</option>
                        <option value="Asesmen" <?= ($jenisUjian === 'Asesmen') ? 'selected' : '' ?>>Asesmen Madrasah</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Cari Guru / Mapel</label>
                    <input type="text" name="q" value="<?= Html::encode($keyword) ?>" placeholder="Ketik nama atau mapel..." class="form-control">
                </div>

                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100 rounded-3 shadow-sm">
                        <i class="fas fa-filter"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Kewajiban -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3 text-center">
                    <div class="text-muted small fw-semibold mb-1">Total Wajib Kumpul</div>
                    <h3 class="fw-bold text-dark mb-0"><?= $totalWajib ?></h3>
                    <small class="text-muted">Kewajiban Pengampu</small>
                </div>
            </div>
        </div>

        <!-- Sudah Kumpul -->
        <div class="col-xl-3 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white border-start border-4 border-success">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-success small fw-semibold mb-1"><i class="fas fa-check-circle me-1"></i> Sudah Mengumpulkan</div>
                            <h3 class="fw-bold text-success mb-0"><?= $countSudah ?></h3>
                            <small class="text-muted"><?= $persenKumpul ?>% dari target</small>
                        </div>
                        <div class="bg-success bg-opacity-10 text-success rounded-circle p-3">
                            <i class="fas fa-file-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Belum Kumpul (Perhatian Utama) -->
        <div class="col-xl-3 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white border-start border-4 border-danger">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-danger small fw-semibold mb-1"><i class="fas fa-exclamation-circle me-1"></i> Belum Mengumpulkan</div>
                            <h3 class="fw-bold text-danger mb-0"><?= $countBelum ?></h3>
                            <small class="text-danger fw-semibold">Perlu Tindak Lanjut WA</small>
                        </div>
                        <div class="bg-danger bg-opacity-10 text-danger rounded-circle p-3">
                            <i class="fas fa-user-clock fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Disetujui -->
        <div class="col-xl-2 col-md-6 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3 text-center">
                    <div class="text-muted small fw-semibold mb-1"><i class="fas fa-clipboard-check text-primary me-1"></i> Siap Cetak</div>
                    <h3 class="fw-bold text-primary mb-0"><?= $countDisetujui ?></h3>
                    <small class="text-muted">Disetujui Kurikulum</small>
                </div>
            </div>
        </div>

        <!-- Perlu Revisi -->
        <div class="col-xl-2 col-md-6 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3 text-center">
                    <div class="text-muted small fw-semibold mb-1"><i class="fas fa-tools text-warning me-1"></i> Revisi</div>
                    <h3 class="fw-bold text-warning mb-0"><?= $countRevisi ?></h3>
                    <small class="text-muted">Menunggu Perbaikan</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Progress Bar Ketaatan -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small fw-bold text-dark">
                    <i class="fas fa-tasks text-primary me-2"></i>Tingkat Kepatuhan Pengumpulan Naskah Ujian
                </span>
                <span class="badge bg-<?= ($persenKumpul >= 80 ? 'success' : ($persenKumpul >= 50 ? 'warning' : 'danger')) ?> rounded-pill px-3 py-1">
                    <?= $persenKumpul ?>% Terkumpul
                </span>
            </div>
            <div class="progress" style="height: 12px; border-radius: 6px;">
                <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= $persenKumpul ?>%;" aria-valuenow="<?= $persenKumpul ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
        </div>
    </div>

    <!-- Quick Status Tabs -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div class="nav nav-pills gap-1">
            <a href="<?= Url::to(['monitoring', 'unit_id' => $unitId, 'tahun_akademik_id' => $tahunId, 'semester' => $semester, 'jenis_ujian' => $jenisUjian, 'q' => $keyword, 'status' => 'all']) ?>" 
               class="nav-link rounded-pill px-3 py-1.5 <?= ($statusKumpul === 'all') ? 'active bg-dark' : 'bg-white text-dark shadow-sm' ?>">
                Semua (<?= $totalWajib ?>)
            </a>
            <a href="<?= Url::to(['monitoring', 'unit_id' => $unitId, 'tahun_akademik_id' => $tahunId, 'semester' => $semester, 'jenis_ujian' => $jenisUjian, 'q' => $keyword, 'status' => 'belum']) ?>" 
               class="nav-link rounded-pill px-3 py-1.5 <?= ($statusKumpul === 'belum') ? 'active bg-danger text-white' : 'bg-white text-danger shadow-sm' ?>">
                <i class="fas fa-exclamation-triangle me-1"></i> Belum Kumpul (<?= $countBelum ?>)
            </a>
            <a href="<?= Url::to(['monitoring', 'unit_id' => $unitId, 'tahun_akademik_id' => $tahunId, 'semester' => $semester, 'jenis_ujian' => $jenisUjian, 'q' => $keyword, 'status' => 'sudah']) ?>" 
               class="nav-link rounded-pill px-3 py-1.5 <?= ($statusKumpul === 'sudah') ? 'active bg-success' : 'bg-white text-success shadow-sm' ?>">
                <i class="fas fa-check-circle me-1"></i> Sudah Kumpul (<?= $countSudah ?>)
            </a>
            <a href="<?= Url::to(['monitoring', 'unit_id' => $unitId, 'tahun_akademik_id' => $tahunId, 'semester' => $semester, 'jenis_ujian' => $jenisUjian, 'q' => $keyword, 'status' => 'menunggu']) ?>" 
               class="nav-link rounded-pill px-3 py-1.5 <?= ($statusKumpul === 'menunggu') ? 'active bg-warning text-dark' : 'bg-white text-dark shadow-sm' ?>">
                Menunggu (<?= $countMenunggu ?>)
            </a>
            <a href="<?= Url::to(['monitoring', 'unit_id' => $unitId, 'tahun_akademik_id' => $tahunId, 'semester' => $semester, 'jenis_ujian' => $jenisUjian, 'q' => $keyword, 'status' => 'disetujui']) ?>" 
               class="nav-link rounded-pill px-3 py-1.5 <?= ($statusKumpul === 'disetujui') ? 'active bg-primary' : 'bg-white text-primary shadow-sm' ?>">
                Disetujui (<?= $countDisetujui ?>)
            </a>
            <a href="<?= Url::to(['monitoring', 'unit_id' => $unitId, 'tahun_akademik_id' => $tahunId, 'semester' => $semester, 'jenis_ujian' => $jenisUjian, 'q' => $keyword, 'status' => 'revisi']) ?>" 
               class="nav-link rounded-pill px-3 py-1.5 <?= ($statusKumpul === 'revisi') ? 'active bg-secondary' : 'bg-white text-secondary shadow-sm' ?>">
                Revisi (<?= $countRevisi ?>)
            </a>
        </div>
        <div class="text-muted small">
            Menampilkan <strong><?= count($results) ?></strong> baris data
        </div>
    </div>

    <!-- Tabel Monitoring Guru -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small">
                    <tr>
                        <th class="ps-4 text-center" style="width: 50px;">No</th>
                        <th>Guru Pengampu</th>
                        <th>Mata Pelajaran & Unit</th>
                        <th>Sasaran Rombel</th>
                        <th class="text-center">Status Naskah</th>
                        <th class="text-center">Status Verifikasi</th>
                        <th class="text-center">Waktu Kumpul</th>
                        <th class="pe-4 text-end" style="min-width: 200px;">Aksi & Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>
                                <h6 class="fw-bold mb-1">Tidak ada data yang sesuai</h6>
                                <p class="small text-muted mb-0">Coba ubah filter unit, tahun ajaran, atau kata kunci pencarian di atas.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($results as $idx => $row): ?>
                            <?php
                            $guruObj = $row['guru'];
                            $mapelObj = $row['mataPelajaran'];
                            $unitObj = $row['unit'];
                            $soalObj = $row['soal'];
                            $isKumpul = $row['is_kumpul'];
                            
                            // Format Nomor WhatsApp
                            $rawPhone = $guruObj ? $guruObj->no_telepon : '';
                            $cleanPhone = preg_replace('/[^0-9]/', '', (string)$rawPhone);
                            if (strpos($cleanPhone, '0') === 0) {
                                $cleanPhone = '62' . substr($cleanPhone, 1);
                            }

                            // Teks Pesan Pengingat WhatsApp
                            $namaGuru = $guruObj ? $guruObj->nama_lengkap : 'Ustadz/Ustadzah';
                            $namaMapel = $mapelObj ? $mapelObj->nama_mapel : 'Mata Pelajaran';
                            $namaUnit = $unitObj ? $unitObj->nama_unit : 'Pesantren';
                            $pesanWA = "Assalamu'alaikum Wr. Wb.\n\n"
                                     . "Yth. Ust./Ustdzh. *{$namaGuru}*,\n"
                                     . "Mengingatkan batas waktu pengumpulan naskah soal *{$jenisUjian}* Semester *{$semester}* untuk mata pelajaran:\n"
                                     . "📚 *{$namaMapel}* ({$namaUnit})\n\n"
                                     . "Status saat ini di sistem: *BELUM MENGUMPULKAN*.\n"
                                     . "Mohon segera mengunggah naskah soal melalui Portal SIAKAD Pesantren.\n\n"
                                     . "Terima kasih atas kerjasamanya.\nWassalamu'alaikum Wr. Wb.\n"
                                     . "_Tim Kurikulum Pesantren_";
                            $waUrl = "https://wa.me/{$cleanPhone}?text=" . rawurlencode($pesanWA);
                            ?>
                            <tr class="<?= !$isKumpul ? 'bg-danger bg-opacity-10' : '' ?>">
                                <td class="ps-4 text-center fw-bold text-muted"><?= $idx + 1 ?></td>
                                
                                <!-- Guru -->
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle bg-<?= $isKumpul ? 'primary' : 'danger' ?> bg-opacity-10 text-<?= $isKumpul ? 'primary' : 'danger' ?> rounded-circle me-3 d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                            <i class="fas <?= $isKumpul ? 'fa-chalkboard-teacher' : 'fa-user-clock' ?>"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?= Html::encode($guruObj ? $guruObj->nama_lengkap : 'Guru Tidak Ditemukan') ?></div>
                                            <small class="text-muted d-block">
                                                NIP: <?= Html::encode($guruObj ? ($guruObj->nip ?: '-') : '-') ?>
                                                <?php if (!empty($cleanPhone)): ?>
                                                    | <i class="fab fa-whatsapp text-success me-1"></i><?= Html::encode($rawPhone) ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>

                                <!-- Mata Pelajaran -->
                                <td>
                                    <div class="fw-bold text-dark"><?= Html::encode($mapelObj ? ($mapelObj->nama_mapel . (!empty($mapelObj->nama_kitab) ? ' (' . $mapelObj->nama_kitab . ')' : '')) : '-') ?></div>
                                    <span class="badge bg-light text-secondary border small">
                                        <?= Html::encode($unitObj ? $unitObj->nama_unit : '-') ?>
                                    </span>
                                </td>

                                <!-- Sasaran Kelas -->
                                <td>
                                    <small class="text-dark fw-semibold"><?= Html::encode($row['kelas_label']) ?></small>
                                </td>

                                <!-- Status Naskah -->
                                <td class="text-center">
                                    <?php if ($isKumpul): ?>
                                        <?php if (!empty($row['is_exact'])): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1.5 rounded-pill">
                                                <i class="fas fa-check me-1"></i> Sudah Kumpul
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2.5 py-1.5 rounded-pill" title="Naskah: <?= Html::encode($soalObj ? $soalObj->judul : '') ?> (<?= Html::encode($soalObj ? $soalObj->jenis_ujian : '') ?>)">
                                                <i class="fas fa-check-double me-1"></i> Terkumpul (<?= Html::encode($soalObj ? $soalObj->jenis_ujian : '') ?>)
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-danger text-white px-2.5 py-1.5 rounded-pill shadow-sm">
                                            <i class="fas fa-times me-1"></i> Belum Kumpul
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status Verifikasi -->
                                <td class="text-center">
                                    <?php if ($isKumpul && $soalObj): ?>
                                        <?= $soalObj->getStatusBadge() ?>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Waktu Kumpul -->
                                <td class="text-center text-muted small">
                                    <?php if ($isKumpul && $soalObj && $soalObj->waktu_unggah): ?>
                                        <?= date('d/m/Y H:i', strtotime($soalObj->waktu_unggah)) ?>
                                    <?php else: ?>
                                        <span class="text-danger fw-semibold">Menunggu</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Aksi / Tindak Lanjut -->
                                <td class="pe-4 text-end">
                                    <?php if (!$isKumpul): ?>
                                        <!-- Tombol WhatsApp Pengingat -->
                                        <?php if (!empty($cleanPhone)): ?>
                                            <a href="<?= $waUrl ?>" target="_blank" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm fw-semibold" title="Kirim Pengingat WhatsApp ke Guru">
                                                <i class="fab fa-whatsapp me-1"></i> Ingatkan via WA
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" disabled title="Nomor telepon guru belum tersimpan">
                                                <i class="fas fa-phone-slash me-1"></i> Belum Ada No HP
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <!-- Tombol Lihat Naskah & Unduh -->
                                        <div class="btn-group shadow-sm rounded-pill overflow-hidden">
                                            <a href="<?= Url::to([
                                                'view',
                                                'id' => $soalObj->id,
                                                'ref' => 'monitoring',
                                                'unit_id' => $unitId,
                                                'tahun_akademik_id' => $tahunId,
                                                'semester' => $semester,
                                                'jenis_ujian' => $jenisUjian,
                                                'status' => $statusKumpul,
                                                'q' => $keyword,
                                            ]) ?>" class="btn btn-sm btn-primary px-3">
                                                <i class="fas fa-eye me-1"></i> Detail
                                            </a>
                                            <?php if (!empty($soalObj->file_soal)): ?>
                                                <a href="<?= Url::to(['download', 'id' => $soalObj->id, 'type' => 'soal']) ?>" class="btn btn-sm btn-outline-primary" title="Unduh Berkas Soal">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$getOptionsUrl = Url::to(['get-unit-options']);
$js = <<<JS
$('#monitoring-unit-select').on('change', function() {
    var unitId = $(this).val();
    var \$tahunSelect = $('#monitoring-tahun-select');
    if (!unitId) {
        // Submit form untuk reload semua unit
        $(this).closest('form').submit();
        return;
    }
    $.getJSON('{$getOptionsUrl}', {unit_id: unitId}, function(data) {
        \$tahunSelect.empty().append('<option value="">-- Pilih Tahun --</option>');
        $.each(data.tahuns, function(id, name) {
            \$tahunSelect.append($('<option>', {value: id, text: name}));
        });
        if (data.activeTahunId) {
            \$tahunSelect.val(data.activeTahunId);
        }
        // Auto submit form untuk langsung refresh data unit tersebut
        $('#monitoring-unit-select').closest('form').submit();
    });
});
JS;
$this->registerJs($js);
?>
