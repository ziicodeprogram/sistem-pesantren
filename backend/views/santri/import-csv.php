<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $importSummary int|null */
/* @var $rowErrors array */

$this->title = 'Import Data Santri via CSV';
$this->params['breadcrumbs'][] = ['label' => 'Data Santri', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Import CSV';
?>

<div class="santri-import-csv">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1 text-primary">
                <i class="fas fa-file-csv me-2"></i><?= Html::encode($this->title) ?>
            </h4>
            <p class="text-muted small mb-0">Unggah file CSV terstruktur untuk menambahkan banyak santri sekaligus dalam satu transaksi aman.</p>
        </div>
        <div class="d-flex gap-2">
            <?= Html::a('<i class="fas fa-download me-1"></i> Unduh Template CSV', ['import-csv', 'template' => 1], ['class' => 'btn btn-outline-success btn-sm fw-semibold']) ?>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
        </div>
    </div>

    <?php if (!empty($rowErrors)): ?>
        <div class="alert alert-danger shadow-sm">
            <h6 class="fw-bold mb-2"><i class="fas fa-exclamation-circle me-1"></i> Detail Kesalahan Validasi Baris CSV (Semua perubahan dibatalkan):</h6>
            <ul class="mb-0 small">
                <?php foreach ($rowErrors as $err): ?>
                    <li><?= Html::encode($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-upload text-primary me-1"></i> Unggah File CSV Santri
                </div>
                <div class="card-body">
                    <?= Html::beginForm(['import-csv'], 'post', ['enctype' => 'multipart/form-data']) ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pilih File CSV (.csv, maks 5 MB)</label>
                        <input type="file" name="csv_file" accept=".csv,text/csv" class="form-control" required>
                        <div class="form-text">Mendukung pemisah koma (<code>,</code>) maupun titik koma (<code>;</code>) dengan encoding UTF-8.</div>
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">
                        <i class="fas fa-file-import me-1"></i> Proses Import Santri
                    </button>
                    <?= Html::endForm() ?>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card border-0 shadow-sm bg-light">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-info-circle text-info me-1"></i> Format Kolom CSV
                </div>
                <div class="card-body small">
                    <p class="mb-2"><strong>Kolom Wajib:</strong></p>
                    <ul class="mb-3">
                        <li><code>nis</code> — Nomor Induk Santri (unik)</li>
                        <li><code>nama_lengkap</code> — Nama lengkap santri</li>
                        <li><code>jenis_kelamin</code> — <code>L</code> atau <code>P</code></li>
                        <li><code>tempat_lahir</code> — Kota/Kabupaten lahir</li>
                        <li><code>tanggal_lahir</code> — Format <code>YYYY-MM-DD</code></li>
                    </ul>
                    <p class="mb-2"><strong>Kolom Opsional:</strong></p>
                    <p class="mb-0 text-muted">
                        <code>status_mukim</code> (Mukim / Non-Mukim), <code>komplek</code>, <code>kamar</code>,
                        <code>nama_ayah</code>, <code>nama_ibu</code>, <code>no_telepon_wali</code>, <code>alamat_lengkap</code>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
