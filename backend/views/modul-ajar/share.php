<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\ModulAjar $model */

$this->title = $model->judul . ' - Materi Pembelajaran Digital';

$fileExt = $model->getFileExtension();
$isPdf = ($fileExt === 'pdf');
$shareUrl = Url::to(['share', 'id' => $model->id], true);
$waText = "Assalamu'alaikum Wr. Wb. Berikut materi pembelajaran:\n*" . $model->judul . "*\nOleh: " . ($model->guru ? $model->guru->nama_lengkap : 'Guru SIAKAD') . "\n\nSilakan dipelajari dan diunduh melalui link berikut:\n" . $shareUrl;
$waLink = 'https://api.whatsapp.com/send?text=' . urlencode($waText);
?>

<div class="modul-share-container py-4" style="max-width: 960px; margin: 0 auto;">
    <!-- Banner Header -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 bg-white">
        <div class="p-4 p-md-5 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                <span class="badge bg-white text-primary px-3 py-1.5 rounded-pill fw-bold shadow-sm">
                    <i class="fas fa-book-reader me-1"></i> Materi Digital Guru
                </span>
                <?php if ($model->mataPelajaran): ?>
                    <span class="badge bg-white bg-opacity-20 text-white px-3 py-1.5 rounded-pill">
                        <?= Html::encode($model->mataPelajaran->nama_mapel) ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($model->tingkat) && $model->tingkat !== 'semua'): ?>
                    <span class="badge bg-warning text-dark px-3 py-1.5 rounded-pill fw-bold">
                        <?= Html::encode($model->getTingkatLabel()) ?>
                    </span>
                <?php endif; ?>
                <span class="badge bg-white bg-opacity-20 text-white px-2.5 py-1.5 rounded-pill">
                    Semester <?= Html::encode($model->semester ?: 'Ganjil') ?>
                </span>
            </div>

            <h2 class="fw-bold mb-3 text-white lh-base"><?= Html::encode($model->judul) ?></h2>

            <div class="d-flex flex-wrap align-items-center gap-3 text-white-50 small mt-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <span class="text-white fw-semibold"><?= Html::encode($model->guru ? $model->guru->nama_lengkap : 'Pendidik Pesantren') ?></span>
                </div>
                <?php if ($model->unit): ?>
                    <span>•</span>
                    <span class="text-white-50"><i class="fas fa-school me-1"></i> <?= Html::encode($model->unit->nama_unit) ?></span>
                <?php endif; ?>
                <span>•</span>
                <span class="text-white-50"><i class="fas fa-clock me-1"></i> <?= date('d M Y', strtotime($model->created_at ?: 'now')) ?></span>
                <span>•</span>
                <span class="text-white-50"><i class="fas fa-download me-1"></i> <?= number_format($model->jumlah_unduh) ?> unduhan</span>
            </div>
        </div>

        <!-- Action Bar: Tombol Unduh & Bagikan -->
        <div class="card-body bg-light border-top p-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap gap-2 w-100 w-md-auto">
                <?php if (!empty($model->file_path)): ?>
                    <?= Html::a('<i class="fas fa-cloud-download-alt me-1"></i> Unduh Berkas Materi (' . $model->getFileSizeFormatted() . ')', ['download', 'id' => $model->id], [
                        'class' => 'btn btn-success fw-bold px-4 py-2 rounded-pill shadow-sm text-white',
                        'target' => '_blank'
                    ]) ?>
                <?php endif; ?>

                <?php if (!empty($model->link_eksternal)): ?>
                    <a href="<?= Html::encode($model->link_eksternal) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary fw-bold px-4 py-2 rounded-pill shadow-sm bg-white">
                        <i class="fas fa-external-link-alt me-1"></i> Buka Link Tambahan (Google Drive / Canva)
                    </a>
                <?php endif; ?>
            </div>

            <div class="d-flex gap-2 w-100 w-md-auto justify-content-end">
                <a href="<?= $waLink ?>" target="_blank" class="btn btn-success rounded-pill px-3 shadow-sm" title="Bagikan ke WhatsApp">
                    <i class="fab fa-whatsapp me-1"></i> Kirim WhatsApp
                </a>
                <button type="button" class="btn btn-light border rounded-pill px-3 shadow-sm btn-copy-link" data-url="<?= Html::encode($shareUrl) ?>" title="Salin Tautan">
                    <i class="fas fa-link me-1"></i> <span class="copy-text">Salin Link</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Konten Rincian Materi -->
    <div class="row g-4">
        <!-- Rincian / CP & TP -->
        <div class="col-12 col-lg-<?= $isPdf ? '5' : '12' ?>">
            <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fas fa-align-left text-primary me-2"></i>Capaian & Petunjuk Belajar (CP / TP)
                    </h6>
                    <span class="badge bg-light text-secondary border px-2 py-1">Info Materi</span>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($model->deskripsi)): ?>
                        <div class="text-secondary lh-lg" style="white-space: pre-line; font-size: 0.95rem;">
                            <?= Html::encode($model->deskripsi) ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted italic mb-0">Silakan unduh atau pelajari materi melalui berkas dokumen dan tautan yang disediakan di atas.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kartu Spesifikasi Materi -->
            <div class="card border-0 shadow-sm rounded-4 bg-white">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fas fa-info-circle text-info me-2"></i>Spesifikasi Modul Ajar
                    </h6>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush rounded-bottom-4">
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">Mata Pelajaran</span>
                            <span class="fw-bold text-dark"><?= Html::encode($model->mataPelajaran ? $model->mataPelajaran->nama_mapel : '-') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">Guru Pengampu</span>
                            <span class="fw-bold text-dark"><?= Html::encode($model->guru ? $model->guru->nama_lengkap : '-') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">Tingkat Sasaran</span>
                            <span class="fw-semibold text-primary"><?= Html::encode($model->getTingkatLabel()) ?></span>
                        </li>
                        <?php if ($model->kelas): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">Khusus Rombel</span>
                            <span class="badge bg-primary px-2.5 py-1.5"><?= Html::encode($model->kelas->nama_kelas) ?></span>
                        </li>
                        <?php endif; ?>
                        <?php if (!empty($model->file_nama_asli)): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <span class="text-muted">Nama File Dokumen</span>
                            <span class="text-dark small text-truncate" style="max-width: 200px;" title="<?= Html::encode($model->file_nama_asli) ?>">
                                <?= Html::encode($model->file_nama_asli) ?>
                            </span>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <?php if ($isPdf && !empty($model->file_path)): ?>
        <!-- PDF Live Preview Embed -->
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fas fa-file-pdf text-danger me-2"></i>Pratinjau Dokumen Modul (PDF)
                    </h6>
                    <?= Html::a('<i class="fas fa-external-link-alt me-1"></i> Layar Penuh', Yii::getAlias('@web/') . $model->file_path, [
                        'class' => 'btn btn-xs btn-outline-secondary rounded-pill px-2.5',
                        'target' => '_blank'
                    ]) ?>
                </div>
                <div class="card-body p-0" style="height: 680px;">
                    <iframe src="<?= Yii::getAlias('@web/') . $model->file_path ?>#toolbar=0" style="width: 100%; height: 100%; border: none;"></iframe>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$js = <<<JS
document.querySelectorAll('.btn-copy-link').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var url = this.getAttribute('data-url');
        var textEl = this.querySelector('.copy-text');
        var originalText = textEl ? textEl.textContent : 'Salin Link';

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function() {
                if (textEl) textEl.textContent = 'Tersalin! ✓';
                btn.classList.remove('btn-light');
                btn.classList.add('btn-success', 'text-white');
                setTimeout(function() {
                    if (textEl) textEl.textContent = originalText;
                    btn.classList.remove('btn-success', 'text-white');
                    btn.classList.add('btn-light');
                }, 2000);
            });
        } else {
            prompt("Salin tautan ini:", url);
        }
    });
});
JS;
$this->registerJs($js);
?>
