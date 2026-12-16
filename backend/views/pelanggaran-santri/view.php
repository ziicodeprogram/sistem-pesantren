<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\PelanggaranSantri;

/* @var $this yii\web\View */
/* @var $model common\models\PelanggaranSantri */

$this->title = 'Detail Pelanggaran: ' . $model->nomor_pelanggaran;
$this->params['subtitle'] = 'Pos Kamtib • Lembar Catatan Pelanggaran & Berita Acara Takzir';
$this->params['breadcrumbs'][] = ['label' => 'Buku Pelanggaran', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->nomor_pelanggaran;

$santri = $model->santri;
?>

<div class="pelanggaran-santri-view pb-5">

    <!-- Top Action Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fas fa-file-invoice text-danger me-2"></i> Lembar Catatan Pelanggaran Santri
            </h4>
            <span class="text-muted small">
                No. Register: <b class="font-monospace text-dark"><?= Html::encode($model->nomor_pelanggaran) ?></b> &bull; Dicatat pada <?= date('d M Y H:i', strtotime($model->created_at)) ?> WIB
            </span>
        </div>
        <div class="d-flex gap-2">
            <?php if ($model->status_penyelesaian === PelanggaranSantri::STATUS_DALAM_PROSES): ?>
                <?= Html::a('<i class="fas fa-check-circle me-1"></i> Tandai Selesai Dijalani', ['selesaikan', 'id' => $model->id], [
                    'class' => 'btn btn-success rounded-pill px-3 fw-bold shadow-xs',
                    'data' => [
                        'method' => 'post',
                        'confirm' => 'Tandai bahwa santri ini telah selesai menjalani sanksi / takzir?',
                    ],
                ]) ?>
            <?php endif; ?>
            <?= Html::a('<i class="fas fa-print me-1"></i> Cetak Berita Acara', ['cetak', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger rounded-pill px-3 fw-bold',
                'target' => '_blank'
            ]) ?>
            <?= Html::a('<i class="fas fa-pencil-alt me-1"></i> Ubah', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-secondary rounded-pill px-3']) ?>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], ['class' => 'btn btn-outline-secondary rounded-pill px-3']) ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Profil Santri -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4 text-center">
                <div class="rounded-circle text-white mx-auto mb-3 d-flex align-items-center justify-content-center shadow-sm" 
                     style="width: 80px; height: 80px; font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, #991b1b 0%, #ef4444 100%); overflow: hidden;">
                    <?php if ($santri && !empty($santri->foto)): ?>
                        <img src="<?= Yii::getAlias('@web/uploads/santri/') . $santri->foto ?>" class="w-100 h-100" style="object-fit: cover;" alt="Foto">
                    <?php else: ?>
                        <?= strtoupper(substr($santri ? $santri->nama_lengkap : 'S', 0, 1)) ?>
                    <?php endif; ?>
                </div>

                <h5 class="fw-bold text-dark mb-1"><?= Html::encode($santri ? $santri->nama_lengkap : '-') ?></h5>
                <p class="text-muted small mb-2">NIS: <b><?= Html::encode($santri ? $santri->nis : '-') ?></b></p>
                <div class="mb-3">
                    <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill">
                        <i class="fas fa-building text-danger me-1"></i> <?= Html::encode($model->komplek ?: '-') ?> (Kamar <?= Html::encode($model->kamar ?: '-') ?>)
                    </span>
                </div>

                <hr class="my-3 opacity-50">

                <div class="text-start small">
                    <div class="d-flex justify-content-between py-1.5 border-bottom border-light">
                        <span class="text-muted">Unit Pendidikan:</span>
                        <b class="text-dark"><?= Html::encode($santri && $santri->unit ? $santri->unit->nama_unit : '-') ?></b>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom border-light">
                        <span class="text-muted">Kelas:</span>
                        <b class="text-dark"><?= Html::encode($santri && $santri->kelas ? $santri->kelas->nama_kelas : '-') ?></b>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom border-light">
                        <span class="text-muted">Wali Santri:</span>
                        <b class="text-dark"><?= Html::encode($santri ? ($santri->nama_ayah ?: $santri->nama_ibu) : '-') ?></b>
                    </div>
                    <div class="d-flex justify-content-between py-1.5">
                        <span class="text-muted">No. Telp Wali:</span>
                        <b class="text-dark"><?= Html::encode($santri ? ($santri->no_telepon_wali ?: $santri->ibu_no_telepon) : '-') ?></b>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rincian Pelanggaran & Takzir -->
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-3 border-bottom">
                    <div>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2.5 py-1 rounded-pill mb-1">
                            <?= Html::encode($model->kategori_pelanggaran) ?>
                        </span>
                        <h4 class="fw-bold text-dark mb-0"><?= Html::encode($model->judul_pelanggaran) ?></h4>
                    </div>
                    <div class="text-end">
                        <div class="mb-1"><?= $model->getTingkatBadge() ?></div>
                        <div><?= $model->getStatusBadge() ?></div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6 col-sm-4">
                        <small class="text-muted d-block" style="font-size: 11px;">TANGGAL KEJADIAN</small>
                        <b class="text-dark"><?= date('d F Y', strtotime($model->tanggal_pelanggaran)) ?></b>
                    </div>
                    <div class="col-6 col-sm-4">
                        <small class="text-muted d-block" style="font-size: 11px;">WAKTU / JAM</small>
                        <b class="text-dark"><?= Html::encode($model->waktu_pelanggaran ?: '-') ?> WIB</b>
                    </div>
                    <div class="col-12 col-sm-4">
                        <small class="text-muted d-block" style="font-size: 11px;">PETUGAS PENCATAT</small>
                        <b class="text-dark"><?= Html::encode($model->petugas ? $model->petugas->username : 'Petugas Kamtib') ?></b>
                    </div>
                </div>

                <div class="mb-4">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-align-left text-danger me-1.5"></i> Kronologi / Catatan Kejadian:</h6>
                    <div class="p-3 rounded-3 bg-light border text-dark" style="font-size: 13.5px; line-height: 1.6;">
                        <?= !empty($model->keterangan) ? nl2br(Html::encode($model->keterangan)) : '<i>Tidak ada rincian tambahan.</i>' ?>
                    </div>
                </div>

                <div class="mb-3">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-gavel text-warning me-1.5"></i> Sanksi Pembinaan (Takzir):</h6>
                    <div class="p-3 rounded-3 border border-warning bg-warning bg-opacity-10 text-dark fw-semibold" style="font-size: 13.5px; line-height: 1.6;">
                        <?= !empty($model->tindakan_hukuman) ? nl2br(Html::encode($model->tindakan_hukuman)) : '<i>Belum ditentukan bentuk takzir.</i>' ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>
