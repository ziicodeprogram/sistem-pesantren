<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\SantriSakit;

/** @var yii\web\View $this */
/** @var common\models\SantriSakit $model */

$santri = $model->santri;
$namaSantri = $santri ? $santri->nama_lengkap : 'Santri';
$this->title = 'Detail Sakit: ' . $namaSantri;
$this->params['breadcrumbs'][] = ['label' => 'Santri Sakit', 'url' => ['index']];
$this->params['breadcrumbs'][] = $namaSantri;

$kamar = $santri ? (!empty($santri->kamar) ? $santri->kamar : ($santri->komplek ?: 'Asrama')) : '-';
$kelas = $santri ? ($santri->kelas ? $santri->kelas->nama_kelas : ($santri->unit ? $santri->unit->nama_unit : '-')) : '-';
$foto = ($santri && !empty($santri->foto)) 
    ? Yii::getAlias('@web/uploads/santri/') . $santri->foto 
    : 'https://ui-avatars.com/api/?name=' . urlencode($namaSantri) . '&background=0284c7&color=fff&bold=true';

$urlWa = $model->getUrlWaNotifikasi();
?>

<div class="santri-sakit-view pb-5">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?= $foto ?>" class="rounded-circle border border-3 border-light shadow-sm" style="width: 72px; height: 72px; object-fit: cover;" alt="foto">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <?= $model->getStatusBadge() ?>
                        <?php if (!empty($model->suhu_tubuh)): ?>
                            <span class="badge bg-light text-danger border"><i class="fas fa-thermometer-half me-1"></i><?= Html::encode($model->suhu_tubuh) ?> °C</span>
                        <?php endif; ?>
                    </div>
                    <h4 class="fw-bold text-dark mb-0"><?= Html::encode($namaSantri) ?></h4>
                    <div class="text-muted small">
                        NIS: <b><?= Html::encode($santri ? $santri->nis : '-') ?></b> &bull; 
                        Kelas: <b><?= Html::encode($kelas) ?></b> &bull; 
                        Kamar / Asrama: <b><?= Html::encode($kamar) ?></b>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex align-items-center flex-wrap gap-2">
                <?php if ($model->status !== SantriSakit::STATUS_SEMBUH): ?>
                    <?= Html::a('<i class="fas fa-check-circle me-1"></i> Tandai Sudah Sembuh', ['tandai-sembuh', 'id' => $model->id], [
                        'class' => 'btn btn-success fw-bold px-3 py-2 rounded-pill shadow-sm',
                        'data-confirm' => 'Apakah ananda santri ini sudah sembuh dan siap kembali mengikuti kegiatan belajar?',
                        'data-method' => 'post',
                    ]) ?>
                <?php endif; ?>

                <?php if ($urlWa): ?>
                    <?= Html::a('<i class="fab fa-whatsapp me-1"></i> Kabari Wali Santri', $urlWa, [
                        'class' => 'btn btn-outline-success fw-semibold px-3 py-2 rounded-pill',
                        'target' => '_blank',
                    ]) ?>
                <?php endif; ?>

                <?= Html::a('<i class="fas fa-edit me-1"></i> Edit', ['update', 'id' => $model->id], [
                    'class' => 'btn btn-outline-primary px-3 py-2 rounded-pill fw-semibold'
                ]) ?>

                <?= Html::a('<i class="fas fa-trash me-1"></i> Hapus', ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-outline-danger px-3 py-2 rounded-pill fw-semibold',
                    'data-confirm' => 'Yakin ingin menghapus catatan rekam sakit ini?',
                    'data-method' => 'post',
                ]) ?>

                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], [
                    'class' => 'btn btn-light border px-3 py-2 rounded-pill fw-semibold'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- Info Detail Konten -->
    <div class="row g-4">
        <!-- Kolom Kiri: Detail Kondisi & Perawatan -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-3">
                    <i class="fas fa-notes-medical text-primary me-2"></i>Rekam Medis & Gejala
                </h5>

                <div class="mb-4">
                    <label class="text-muted small fw-semibold text-uppercase d-block mb-1">Keluhan / Gejala Utama</label>
                    <div class="p-3 bg-light rounded-3 fw-bold text-dark border-start border-4 border-danger">
                        <?= nl2br(Html::encode($model->keluhan)) ?>
                    </div>
                </div>

                <?php if (!empty($model->diagnosa)): ?>
                    <div class="mb-4">
                        <label class="text-muted small fw-semibold text-uppercase d-block mb-1">Diagnosa Medis</label>
                        <div class="p-3 bg-light rounded-3 text-dark border-start border-4 border-primary">
                            <i class="fas fa-stethoscope text-primary me-2"></i><?= Html::encode($model->diagnosa) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($model->obat_tindakan)): ?>
                    <div class="mb-4">
                        <label class="text-muted small fw-semibold text-uppercase d-block mb-1">Obat & Tindakan Medis</label>
                        <div class="p-3 bg-light rounded-3 text-success border-start border-4 border-success">
                            <i class="fas fa-pills text-success me-2"></i><?= nl2br(Html::encode($model->obat_tindakan)) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($model->keterangan)): ?>
                    <div class="mb-3">
                        <label class="text-muted small fw-semibold text-uppercase d-block mb-1">Catatan Tambahan Petugas</label>
                        <div class="p-3 bg-light rounded-3 text-secondary">
                            <?= nl2br(Html::encode($model->keterangan)) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Lampiran Surat Dokter -->
                <?php if (!empty($model->surat_dokter)): ?>
                    <div class="mt-4 pt-3 border-top">
                        <label class="text-muted small fw-semibold text-uppercase d-block mb-2">Lampiran Berkas / Surat Dokter</label>
                        <?php 
                        $fileUrl = Url::to(['santri-sakit/download-surat', 'id' => $model->id]);
                        $ext = strtolower(pathinfo($model->surat_dokter, PATHINFO_EXTENSION));
                        ?>
                        <?php if (in_array($ext, ['jpg', 'jpeg', 'png'])): ?>
                            <div class="rounded-3 overflow-hidden border p-2 bg-light d-inline-block">
                                <a href="<?= $fileUrl ?>" target="_blank">
                                    <img src="<?= $fileUrl ?>" style="max-height: 250px; max-width: 100%; border-radius: 6px;" alt="Surat Dokter">
                                </a>
                                <div class="small text-muted mt-2 text-center">Klik gambar untuk melihat resolusi penuh</div>
                            </div>
                        <?php else: ?>
                            <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-outline-primary px-3 py-2 rounded-pill">
                                <i class="fas fa-file-pdf me-2 text-danger"></i>Unduh Berkas Surat Dokter (<?= strtoupper($ext) ?>)
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Status Sinkronisasi Absensi -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white border-start border-4 border-success">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center fs-3" style="width: 52px; height: 52px;">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-1">Status Kehadiran Otomatis Tercatat Sakit (S)</h6>
                        <p class="text-muted small mb-0">
                            Selama rentang tanggal <b><?= date('d M Y', strtotime($model->tanggal_mulai)) ?></b> 
                            <?= $model->tanggal_selesai ? 's/d <b>' . date('d M Y', strtotime($model->tanggal_selesai)) . '</b>' : '(hingga santri sembuh)' ?>, 
                            seluruh absensi santri pada KBM, Ngaji, Jamaah, dan Makan otomatis diberikan status <b>Sakit (S)</b> sehingga aman dan tidak terkena Alfa.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Info Periode & Kontak Wali -->
        <div class="col-lg-5">
            <!-- Card Periode Rawat -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-3">
                    <i class="fas fa-calendar-check text-warning me-2"></i>Informasi Perawatan
                </h5>

                <table class="table table-borderless table-sm mb-0 align-middle">
                    <tr>
                        <td class="text-muted py-2" style="width: 40%;">Mulai Sakit</td>
                        <td class="fw-bold text-dark py-2">: <?= date('d F Y', strtotime($model->tanggal_mulai)) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted py-2">Selesai / Sembuh</td>
                        <td class="fw-bold py-2">: 
                            <?= $model->tanggal_selesai 
                                ? '<span class="text-success">' . date('d F Y', strtotime($model->tanggal_selesai)) . '</span>' 
                                : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Masih Dalam Perawatan</span>' ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted py-2">Lokasi Rawat</td>
                        <td class="py-2">: <?= $model->getStatusBadge() ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted py-2">Suhu Tubuh</td>
                        <td class="fw-bold py-2">: <?= !empty($model->suhu_tubuh) ? Html::encode($model->suhu_tubuh) . ' °C' : '-' ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted py-2">Petugas Pencatat</td>
                        <td class="py-2">: <span class="badge bg-light text-dark border"><?= Html::encode($model->petugas ? $model->petugas->username : 'Petugas') ?></span></td>
                    </tr>
                    <tr>
                        <td class="text-muted py-2">Waktu Input</td>
                        <td class="text-muted small py-2">: <?= $model->created_at ? date('d/m/Y H:i', $model->created_at) . ' WIB' : '-' ?></td>
                    </tr>
                </table>
            </div>

            <!-- Card Kontak Wali Santri -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-3">
                    <i class="fas fa-users text-info me-2"></i>Kontak Wali Santri
                </h5>

                <?php if ($santri): ?>
                    <table class="table table-borderless table-sm mb-3 align-middle">
                        <tr>
                            <td class="text-muted py-2" style="width: 35%;">Nama Ayah</td>
                            <td class="fw-bold text-dark py-2">: <?= Html::encode($santri->nama_ayah ?: '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted py-2">Nama Ibu</td>
                            <td class="fw-bold text-dark py-2">: <?= Html::encode($santri->nama_ibu ?: '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted py-2">No. Telepon / WA</td>
                            <td class="fw-bold text-primary py-2">: 
                                <?php 
                                $telp = $santri->no_telepon_wali ?: ($santri->ibu_no_telepon ?: '-');
                                ?>
                                <?= Html::encode($telp) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted py-2">Alamat Asal</td>
                            <td class="small text-muted py-2">: <?= Html::encode($santri->alamat_lengkap ?: '-') ?></td>
                        </tr>
                    </table>

                    <?php if ($urlWa): ?>
                        <div class="d-grid">
                            <?= Html::a('<i class="fab fa-whatsapp me-2"></i>Kirim Update Kondisi via WhatsApp', $urlWa, [
                                'class' => 'btn btn-success fw-bold py-2 rounded-pill shadow-sm',
                                'target' => '_blank',
                            ]) ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted small">Data santri tidak terhubung.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
