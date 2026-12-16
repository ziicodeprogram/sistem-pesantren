<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\ModulAjar $model */
/** @var bool $isOwner */
/** @var bool $isPrivileged */

$this->title = $model->judul;
$this->params['breadcrumbs'][] = ['label' => 'Modul Ajar Guru', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$fileExt = $model->getFileExtension();
$isPdf = ($fileExt === 'pdf');
$webFileUrl = !empty($model->file_path) ? Yii::getAlias('@web/') . $model->file_path : null;
?>

<div class="modul-ajar-view pb-4">
    <!-- Header Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                        <?php if ($model->mataPelajaran): ?>
                            <span class="badge bg-primary px-3 py-1 fs-6">
                                <i class="fas fa-book me-1"></i><?= Html::encode($model->mataPelajaran->nama_mapel) ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($model->tingkat) && $model->tingkat !== 'semua'): ?>
                            <span class="badge bg-light text-primary border border-primary px-3 py-1">
                                Kelas <?= Html::encode($model->tingkat) ?>
                            </span>
                        <?php endif; ?>
                        <?= $model->getStatusBadge() ?>
                        <span class="badge bg-light text-muted border px-2 py-1">
                            <i class="fas fa-calendar-alt me-1"></i><?= Html::encode($model->semester ?: 'Ganjil') ?>
                        </span>
                    </div>

                    <h3 class="fw-bold text-dark mb-2"><?= Html::encode($model->judul) ?></h3>

                    <div class="d-flex flex-wrap gap-3 text-muted small">
                        <span><i class="fas fa-user-tie text-secondary me-1"></i> Guru: <b><?= Html::encode($model->guru ? $model->guru->nama_lengkap : 'ID ' . $model->guru_id) ?></b></span>
                        <?php if ($model->unit): ?>
                            <span><i class="fas fa-building text-secondary me-1"></i> Unit: <b><?= Html::encode($model->unit->nama_unit) ?></b></span>
                        <?php endif; ?>
                        <span><i class="fas fa-clock text-secondary me-1"></i> Diunggah: <?= date('d M Y H:i', strtotime($model->created_at ?: 'now')) ?></span>
                        <span><i class="fas fa-download text-secondary me-1"></i> Unduhan: <b><?= number_format($model->jumlah_unduh) ?></b> kali</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], [
                        'class' => 'btn btn-outline-secondary px-3 rounded-pill'
                    ]) ?>

                    <button type="button" class="btn btn-outline-primary fw-bold px-3 rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#modalBagikanMateri">
                        <i class="fas fa-share-alt me-1"></i> Bagikan Link
                    </button>

                    <?php if (!empty($model->file_path)): ?>
                        <?= Html::a('<i class="fas fa-download me-1"></i> Unduh Dokumen', ['download', 'id' => $model->id], [
                            'class' => 'btn btn-success fw-bold px-3 rounded-pill shadow-sm'
                        ]) ?>
                    <?php endif; ?>

                    <?php if ($isOwner || $isPrivileged): ?>
                        <?= Html::a('<i class="fas fa-edit me-1"></i> Edit', ['update', 'id' => $model->id], [
                            'class' => 'btn btn-outline-warning px-3 rounded-pill'
                        ]) ?>
                        <?= Html::a('<i class="fas fa-trash me-1"></i> Hapus', ['delete', 'id' => $model->id], [
                            'class' => 'btn btn-outline-danger px-3 rounded-pill',
                            'data' => [
                                'confirm' => 'Yakin ingin menghapus modul ajar ini beserta berkasnya?',
                                'method' => 'post',
                            ],
                        ]) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Rincian & Deskripsi -->
        <div class="col-12 col-lg-<?= $isPdf ? '5' : '12' ?>">
            <!-- Deskripsi Materi -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fas fa-align-left text-primary me-2"></i>Rincian / Capaian Pembelajaran (CP & TP)
                    </h6>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($model->deskripsi)): ?>
                        <div class="text-secondary" style="line-height: 1.7; white-space: pre-line;">
                            <?= Html::encode($model->deskripsi) ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted italic mb-0">Tidak ada catatan atau capaian pembelajaran khusus yang disertakan pada modul ini.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Informasi File & Link -->
            <div class="card border-0 shadow-sm rounded-4 bg-white">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fas fa-paperclip text-success me-2"></i>Informasi Berkas Dokumen
                    </h6>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($model->file_path)): ?>
                        <div class="p-3 rounded-3 bg-light d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <?= $model->getFileIcon() ?>
                                <div class="min-w-0">
                                    <span class="fw-bold text-dark d-block text-break"><?= Html::encode($model->file_nama_asli ?: basename($model->file_path)) ?></span>
                                    <small class="text-muted">Ukuran: <?= $model->getFileSizeFormatted() ?> | Format: .<?= strtoupper($fileExt) ?></small>
                                </div>
                            </div>
                            <?= Html::a('<i class="fas fa-download me-1"></i> Unduh', ['download', 'id' => $model->id], [
                                'class' => 'btn btn-sm btn-success fw-bold px-3 rounded-pill shadow-sm flex-shrink-0'
                            ]) ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-light text-muted border rounded-3 mb-3">
                            <i class="fas fa-info-circle me-1"></i> Modul ini tidak mengunggah file langsung, namun mungkin menggunakan tautan eksternal di bawah.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($model->link_eksternal)): ?>
                        <div class="mt-3">
                            <label class="form-label text-muted small fw-bold">Tautan Sumber Tambahan (Online):</label>
                            <div class="d-flex gap-2">
                                <a href="<?= Html::encode($model->link_eksternal) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary rounded-pill w-100 text-truncate">
                                    <i class="fas fa-external-link-alt me-1"></i> Buka <?= Html::encode($model->link_eksternal) ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Live PDF Preview jika format PDF -->
        <?php if ($isPdf && $webFileUrl): ?>
            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                    <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="fas fa-file-pdf text-danger me-2"></i>Pratinjau Dokumen (Live Preview)
                        </h6>
                        <a href="<?= Html::encode($webFileUrl) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill">
                            <i class="fas fa-expand me-1"></i> Layar Penuh
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <iframe src="<?= Html::encode($webFileUrl) ?>" width="100%" style="height: clamp(360px, 65vh, 650px); border: none; border-bottom-left-radius: 14px; border-bottom-right-radius: 14px;"></iframe>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Bagikan Link Materi -->
<?php
$shareUrl = Url::to(['share', 'id' => $model->id], true);
$waText = "Assalamu'alaikum Wr. Wb. Berikut materi pembelajaran:\n*" . $model->judul . "*\nOleh: " . ($model->guru ? $model->guru->nama_lengkap : 'Guru') . "\n\nSilakan dipelajari dan diunduh melalui link berikut:\n" . $shareUrl;
$waLink = 'https://api.whatsapp.com/send?text=' . urlencode($waText);
?>
<div class="modal fade" id="modalBagikanMateri" tabindex="-1" aria-labelledby="modalBagikanMateriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="modalBagikanMateriLabel">
                    <i class="fas fa-share-alt text-primary me-2"></i>Bagikan Link Materi Pembelajaran
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3">
                    Gunakan tautan di bawah ini untuk membagikan materi ini kepada santri, wali santri, atau grup kelas. Materi dapat diakses langsung tanpa memerlukan login akun.
                </p>

                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Tautan Publik Materi</label>
                    <div class="input-group">
                        <input type="text" id="inputShareUrlView" class="form-control form-control-lg bg-light" readonly value="<?= Html::encode($shareUrl) ?>">
                        <button class="btn btn-primary px-3" type="button" id="btnCopyShareUrlView">
                            <i class="fas fa-copy me-1"></i> <span id="copyBtnTextView">Salin</span>
                        </button>
                    </div>
                </div>

                <div class="d-grid gap-2 pt-2">
                    <a href="<?= $waLink ?>" target="_blank" class="btn btn-success btn-lg fw-bold rounded-3">
                        <i class="fab fa-whatsapp me-2"></i> Kirim ke WhatsApp Grup / Santri
                    </a>
                    <?= Html::a('<i class="fas fa-external-link-alt me-2"></i> Pratinjau Tampilan Link Publik', ['share', 'id' => $model->id], [
                        'class' => 'btn btn-outline-secondary rounded-3',
                        'target' => '_blank'
                    ]) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$js = <<<JS
document.getElementById('btnCopyShareUrlView').addEventListener('click', function() {
    var input = document.getElementById('inputShareUrlView');
    var btnText = document.getElementById('copyBtnTextView');
    
    input.select();
    input.setSelectionRange(0, 99999);
    
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(function() {
            btnText.textContent = 'Tersalin!';
            setTimeout(function() { btnText.textContent = 'Salin'; }, 2000);
        });
    } else {
        document.execCommand('copy');
        btnText.textContent = 'Tersalin!';
        setTimeout(function() { btnText.textContent = 'Salin'; }, 2000);
    }
});
JS;
$this->registerJs($js);
?>

