<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\SoalUjian;

/** @var yii\web\View $this */
/** @var common\models\SoalUjian $model */
/** @var common\models\Guru|null $guru */
/** @var bool $isPrivileged */
/** @var bool $isOwner */

$ref = Yii::$app->request->get('ref');
$filterUnitId = Yii::$app->request->get('unit_id');
$filterTahunId = Yii::$app->request->get('tahun_akademik_id');
$filterSemester = Yii::$app->request->get('semester');
$filterJenisUjian = Yii::$app->request->get('jenis_ujian');
$filterStatus = Yii::$app->request->get('status');
$filterQ = Yii::$app->request->get('q');

// Parameter kembali ke monitoring
$monitoringParams = ['monitoring'];
if ($filterUnitId !== null && $filterUnitId !== '') {
    $monitoringParams['unit_id'] = $filterUnitId;
} elseif (!empty($model->unit_id)) {
    $monitoringParams['unit_id'] = $model->unit_id;
}
if ($filterTahunId !== null && $filterTahunId !== '') {
    $monitoringParams['tahun_akademik_id'] = $filterTahunId;
} elseif (!empty($model->tahun_akademik_id)) {
    $monitoringParams['tahun_akademik_id'] = $model->tahun_akademik_id;
}
if (!empty($filterSemester)) {
    $monitoringParams['semester'] = $filterSemester;
} elseif (!empty($model->semester)) {
    $monitoringParams['semester'] = $model->semester;
}
if (!empty($filterJenisUjian)) {
    $monitoringParams['jenis_ujian'] = $filterJenisUjian;
} elseif (!empty($model->jenis_ujian)) {
    $monitoringParams['jenis_ujian'] = $model->jenis_ujian;
}
if (!empty($filterStatus)) {
    $monitoringParams['status'] = $filterStatus;
}
if (!empty($filterQ)) {
    $monitoringParams['q'] = $filterQ;
}

$monitoringUrl = Url::to($monitoringParams);

// Apakah user datang dari monitoring atau admin yang sedang meninjau naskah
$isFromMonitoring = ($ref === 'monitoring') || ($isPrivileged && $ref !== 'index');

if ($isFromMonitoring) {
    $backUrl = $monitoringUrl;
    $backLabel = 'Kembali ke Monitoring';
    $this->params['breadcrumbs'][] = ['label' => 'Monitoring Ketaatan', 'url' => $monitoringUrl];
} else {
    $backUrl = Url::to(['index']);
    $backLabel = 'Kembali';
    $this->params['breadcrumbs'][] = ['label' => 'Soal Ujian', 'url' => ['index']];
}

$this->title = $model->judul;
$this->params['breadcrumbs'][] = $this->title;

$canEdit = $isPrivileged || ($isOwner && $model->status_verifikasi !== SoalUjian::STATUS_DISETUJUI);
$extSoal = $model->getFileExtension();
$isPdf = ($extSoal === 'pdf');
?>

<div class="soal-ujian-view">
    <!-- Header Page -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill">
                    <?= Html::encode($model->jenis_ujian) ?> <?= Html::encode($model->semester) ?>
                </span>
                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2.5 py-1 rounded-pill">
                    <?= Html::encode($model->unit ? $model->unit->nama_unit : 'Semua Unit') ?>
                </span>
                <?= $model->getStatusBadge() ?>
            </div>
            <h4 class="fw-bold text-dark mb-0"><?= Html::encode($model->judul) ?></h4>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= $backUrl ?>" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
                <i class="fas fa-arrow-left me-1"></i> <?= $backLabel ?>
            </a>
            <?php if ($canEdit): ?>
                <?php 
                $updateParams = ['update', 'id' => $model->id];
                if ($ref) $updateParams['ref'] = $ref;
                if ($filterUnitId !== null && $filterUnitId !== '') $updateParams['unit_id'] = $filterUnitId;
                if ($filterTahunId !== null && $filterTahunId !== '') $updateParams['tahun_akademik_id'] = $filterTahunId;
                if (!empty($filterSemester)) $updateParams['semester'] = $filterSemester;
                if (!empty($filterJenisUjian)) $updateParams['jenis_ujian'] = $filterJenisUjian;
                if (!empty($filterStatus)) $updateParams['status'] = $filterStatus;
                if (!empty($filterQ)) $updateParams['q'] = $filterQ;
                ?>
                <a href="<?= Url::to($updateParams) ?>" class="btn btn-warning rounded-pill px-3 shadow-sm text-dark">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
                <?= Html::a('<i class="fas fa-trash me-1"></i> Hapus', ['delete', 'id' => $model->id, 'ref' => $isFromMonitoring ? 'monitoring' : 'index'], [
                    'class' => 'btn btn-outline-danger rounded-pill px-3 shadow-sm',
                    'data' => [
                        'confirm' => 'Apakah Anda yakin ingin menghapus naskah soal ini?',
                        'method' => 'post',
                    ],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Alert Revisi jika ada -->
    <?php if ($model->status_verifikasi === SoalUjian::STATUS_REVISI): ?>
        <div class="alert alert-danger border-0 shadow-sm rounded-4 d-flex align-items-start p-4 mb-4">
            <div class="me-3 fs-2 text-danger">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <h5 class="fw-bold text-danger mb-1">Catatan Revisi dari Tim Kurikulum</h5>
                <p class="mb-0 text-dark"><?= nl2br(Html::encode($model->catatan_revisi ?: 'Mohon perbaiki naskah soal sesuai standar penulisan.')) ?></p>
                <small class="text-muted mt-2 d-block">
                    Diverifikasi oleh: <strong><?= Html::encode($model->verifikator ? $model->verifikator->username : 'Kurikulum') ?></strong> 
                    pada <?= $model->diverifikasi_pada ? date('d M Y H:i', strtotime($model->diverifikasi_pada)) : '-' ?>
                </small>
            </div>
        </div>
    <?php elseif ($model->status_verifikasi === SoalUjian::STATUS_DISETUJUI): ?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex align-items-center p-3 mb-4">
            <div class="me-3 fs-3 text-success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <strong class="text-success">Naskah Soal Telah Diverifikasi & Disetujui</strong>
                <div class="text-muted small">Naskah soal ini telah disetujui kurikulum dan siap dicetak / digandakan untuk pelaksanaan ujian.</div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Kolom Utama: Rincian Soal & Preview File -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 me-3 flex-shrink-0">
                            <i class="fas fa-file-alt fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="card-title fw-bold mb-0">Berkas Naskah Ujian</h5>
                            <small class="text-muted">Unduh atau pratinjau lembar naskah soal</small>
                        </div>
                    </div>
                    <?php if (!empty($model->file_soal)): ?>
                        <a href="<?= Url::to(['download', 'id' => $model->id, 'type' => 'soal']) ?>" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                            <i class="fas fa-download me-1"></i> Unduh Naskah Soal
                        </a>
                    <?php endif; ?>
                </div>

                <div class="card-body p-3 p-md-4">
                    <?php if (!empty($model->file_soal)): ?>
                        <?php if ($isPdf): ?>
                            <!-- Live PDF Preview -->
                            <div class="border rounded-3 overflow-hidden shadow-sm mb-3" style="height: clamp(340px, 60vh, 600px);">
                                <iframe src="<?= Url::to(['download', 'id' => $model->id, 'type' => 'soal']) ?>#toolbar=0" class="w-100 h-100 border-0"></iframe>
                            </div>
                        <?php else: ?>
                            <!-- Non-PDF Box Info -->
                            <div class="p-4 bg-light rounded-4 text-center my-3 border border-dashed">
                                <div class="mb-3">
                                    <?= $model->getFileIcon() ?>
                                </div>
                                <h6 class="fw-bold text-dark mb-1"><?= Html::encode($model->file_nama_asli ?: basename($model->file_soal)) ?></h6>
                                <p class="text-muted small mb-3">Format berkas: <strong>.<?= strtoupper($extSoal) ?></strong> | Ukuran: <strong><?= $model->getFileSizeFormatted() ?></strong></p>
                                <a href="<?= Url::to(['download', 'id' => $model->id, 'type' => 'soal']) ?>" class="btn btn-primary rounded-pill px-4 shadow-sm">
                                    <i class="fas fa-download me-2"></i> Unduh Dokumen (<?= strtoupper($extSoal) ?>)
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-file-excel fa-3x mb-3 text-secondary opacity-50"></i>
                            <p class="mb-0">Tidak ada berkas soal yang diunggah.</p>
                        </div>
                    <?php endif; ?>

                    <!-- Link Eksternal CBT / Drive jika ada -->
                    <?php if (!empty($model->link_eksternal)): ?>
                        <div class="alert alert-info border-0 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mt-3">
                            <div class="d-flex align-items-center min-w-0">
                                <i class="fas fa-external-link-alt fa-lg text-info me-3 flex-shrink-0"></i>
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark">Link Ujian Digital / CBT Online</div>
                                    <small class="text-muted text-break"><?= Html::encode($model->link_eksternal) ?></small>
                                </div>
                            </div>
                            <a href="<?= Html::encode($model->link_eksternal) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-info btn-sm text-white rounded-pill px-3 flex-shrink-0">
                                Buka Link <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Catatan Pengampu -->
                    <?php if (!empty($model->catatan)): ?>
                        <div class="mt-4 pt-3 border-top">
                            <h6 class="fw-bold text-dark mb-2"><i class="fas fa-comment-dots text-primary me-2"></i>Catatan dari Guru Pengampu</h6>
                            <div class="p-3 bg-light rounded-3 text-dark">
                                <?= nl2br(Html::encode($model->catatan)) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Box Kunci Jawaban (Akses Terbatas Guru Penyusun & Admin) -->
            <?php if ($canEdit && !empty($model->file_kunci)): ?>
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center">
                            <div class="bg-success bg-opacity-10 text-success rounded-3 p-2 me-3 flex-shrink-0">
                                <i class="fas fa-key fa-lg"></i>
                            </div>
                            <div>
                                <h5 class="card-title fw-bold mb-0">Kunci Jawaban &amp; Rubrik Penilaian</h5>
                                <small class="text-success"><i class="fas fa-lock me-1"></i> Akses Rahasia Terlindungi</small>
                            </div>
                        </div>
                        <a href="<?= Url::to(['download', 'id' => $model->id, 'type' => 'kunci']) ?>" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm">
                            <i class="fas fa-download me-1"></i> Unduh Kunci Jawaban
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Kolom Kanan: Identitas & Panel Verifikasi Kurikulum -->
        <div class="col-lg-4">
            <!-- Panel Verifikasi Kurikulum (Untuk Administrator / Kurikulum) -->
            <?php if ($isPrivileged): ?>
                <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light border-top border-4 border-primary">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-dark mb-3">
                            <i class="fas fa-clipboard-check text-primary me-2"></i>Tindakan Verifikasi Kurikulum
                        </h6>
                        <form action="<?= Url::to(['verifikasi', 'id' => $model->id]) ?>" method="post">
                            <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                            <input type="hidden" name="ref" value="<?= Html::encode($ref ?: ($isPrivileged ? 'monitoring' : '')) ?>">
                            <input type="hidden" name="unit_id" value="<?= Html::encode($filterUnitId ?: $model->unit_id) ?>">
                            <input type="hidden" name="tahun_akademik_id" value="<?= Html::encode($filterTahunId ?: $model->tahun_akademik_id) ?>">
                            <input type="hidden" name="semester" value="<?= Html::encode($filterSemester ?: $model->semester) ?>">
                            <input type="hidden" name="jenis_ujian" value="<?= Html::encode($filterJenisUjian ?: $model->jenis_ujian) ?>">
                            <input type="hidden" name="status" value="<?= Html::encode($filterStatus) ?>">
                            <input type="hidden" name="q" value="<?= Html::encode($filterQ) ?>">
                            
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-muted">Status Keputusan</label>
                                <select name="status_verifikasi" class="form-select fw-semibold" id="select-status-verif">
                                    <option value="<?= SoalUjian::STATUS_DISETUJUI ?>" <?= $model->status_verifikasi === SoalUjian::STATUS_DISETUJUI ? 'selected' : '' ?>>
                                        ✅ Disetujui (Siap Cetak / Ujian)
                                    </option>
                                    <option value="<?= SoalUjian::STATUS_REVISI ?>" <?= $model->status_verifikasi === SoalUjian::STATUS_REVISI ? 'selected' : '' ?>>
                                        ⚠️ Perlu Revisi / Perbaikan
                                    </option>
                                    <option value="<?= SoalUjian::STATUS_MENUNGGU ?>" <?= $model->status_verifikasi === SoalUjian::STATUS_MENUNGGU ? 'selected' : '' ?>>
                                        ⏳ Menunggu Verifikasi
                                    </option>
                                </select>
                            </div>

                            <div class="mb-3" id="box-catatan-revisi">
                                <label class="form-label small fw-semibold text-muted">Catatan Evaluasi / Catatan Revisi</label>
                                <textarea name="catatan_revisi" class="form-control" rows="3" placeholder="Tuliskan catatan perbaikan untuk guru jika perlu revisi..."><?= Html::encode($model->catatan_revisi) ?></textarea>
                            </div>

                            <?php if ($isFromMonitoring): ?>
                                <div class="d-grid gap-2">
                                    <button type="submit" name="submit_action" value="save_and_back" class="btn btn-primary rounded-pill py-2 shadow-sm fw-bold">
                                        <i class="fas fa-check-double me-1"></i> Simpan & Kembali ke Monitoring
                                    </button>
                                    <button type="submit" name="submit_action" value="save_only" class="btn btn-outline-secondary rounded-pill py-2 fw-semibold">
                                        <i class="fas fa-save me-1"></i> Simpan Saja
                                    </button>
                                </div>
                            <?php else: ?>
                                <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 shadow-sm fw-bold">
                                    <i class="fas fa-check-double me-1"></i> Simpan Hasil Verifikasi
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Informasi Identitas Naskah -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="card-title fw-bold mb-0 text-dark">
                        <i class="fas fa-info-circle text-primary me-2"></i>Rincian Identitas
                    </h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-borderless align-middle mb-0">
                        <tbody>
                            <tr class="border-bottom">
                                <td class="text-muted px-4 py-3" style="width: 40%;">Mata Pelajaran</td>
                                <td class="fw-bold text-dark px-4 py-3">
                                    <?= Html::encode($model->mataPelajaran ? ($model->mataPelajaran->nama_mapel . (!empty($model->mataPelajaran->nama_kitab) ? ' (' . $model->mataPelajaran->nama_kitab . ')' : '')) : '-') ?>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="text-muted px-4 py-3">Guru Penyusun</td>
                                <td class="fw-bold text-dark px-4 py-3">
                                    <?= Html::encode($model->guru ? $model->guru->nama_lengkap : '-') ?>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="text-muted px-4 py-3">Unit Pendidikan</td>
                                <td class="text-dark px-4 py-3">
                                    <?= Html::encode($model->unit ? $model->unit->nama_unit : '-') ?>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="text-muted px-4 py-3">Tingkat / Kelas</td>
                                <td class="text-dark px-4 py-3">
                                    <?= Html::encode($model->tingkat ?: ($model->kelas ? $model->kelas->nama_kelas : 'Semua Rombel')) ?>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="text-muted px-4 py-3">Bentuk Soal</td>
                                <td class="text-dark px-4 py-3">
                                    <?= Html::encode($model->tipe_soal ?: 'Campuran') ?>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="text-muted px-4 py-3">Jumlah Butir Soal</td>
                                <td class="text-dark px-4 py-3">
                                    <?= $model->jumlah_soal ? Html::encode($model->jumlah_soal) . ' Soal' : '-' ?>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="text-muted px-4 py-3">Tahun Akademik</td>
                                <td class="text-dark px-4 py-3">
                                    <?= Html::encode($model->tahunAkademik ? $model->tahunAkademik->nama_tahun : '-') ?>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="text-muted px-4 py-3">Waktu Pengumpulan</td>
                                <td class="text-dark px-4 py-3">
                                    <?= $model->waktu_unggah ? date('d M Y H:i', strtotime($model->waktu_unggah)) : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted px-4 py-3">Status Verifikasi</td>
                                <td class="px-4 py-3">
                                    <?= $model->getStatusBadge() ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
