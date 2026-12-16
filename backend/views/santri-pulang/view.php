<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\SantriPulang;

/* @var $this yii\web\View */
/* @var $model common\models\SantriPulang */

$santri = $model->santri;
$isSedangPulang = ($model->status === SantriPulang::STATUS_SEDANG_PULANG);
$isTelat = $model->isOverdue();

$this->title = 'Detail Izin Pulang: ' . $model->nomor_surat;
$this->params['breadcrumbs'][] = ['label' => 'Santri Pulang', 'url' => ['/santri-pulang/index']];
$this->params['breadcrumbs'][] = $model->nomor_surat;
?>

<style>
    .sip-view-wrap {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        padding-block-end: 2.5rem;
    }

    /* Header Action Card */
    .sip-header-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 1.25rem 1.5rem;
        box-shadow: 0 2px 10px rgba(2, 44, 25, 0.05);
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem 1.5rem;
    }
    .sip-header-meta {
        min-inline-size: 0;
        flex: 1 1 280px;
    }
    .sip-header-actions {
        display: flex;
        flex-wrap: wrap;
        flex-wrap: balance;
        align-items: center;
        gap: 0.5rem;
    }
    .sip-header-actions .btn {
        white-space: nowrap;
        font-size: 0.83rem;
        padding: 0.48rem 0.95rem;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    /* Main 2-Column Responsive Layout Grid (Zero Card Collision) */
    .sip-main-grid {
        display: grid;
        grid-template-columns: minmax(290px, 355px) minmax(0, 1fr);
        gap: 1.5rem;
        align-items: start;
    }
    .sip-col-stack {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        min-inline-size: 0;
    }
    .sip-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 1.5rem;
        box-shadow: 0 2px 10px rgba(2, 44, 25, 0.04);
        margin: 0 !important;
        height: auto !important;
        width: 100%;
    }
    .sip-section-title {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 0.98rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 1.15rem 0;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #f1f5f9;
    }

    /* Santri Avatar & Bio List */
    .sip-avatar-img,
    .sip-avatar-fallback {
        width: 108px;
        height: 108px;
        aspect-ratio: 1 / 1;
        border-radius: 50%;
        object-fit: cover;
        display: block;
        margin: 0 auto 0.9rem auto;
        border: 3px solid #d1fae5;
        box-shadow: 0 6px 18px rgba(4, 120, 87, 0.14);
    }
    .sip-avatar-fallback {
        background: linear-gradient(135deg, #047857 0%, #10b981 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        font-weight: 800;
    }
    .sip-info-list {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 14px;
        padding: 0.9rem 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        text-align: start;
        font-size: 0.84rem;
    }
    .sip-info-row {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        align-items: baseline;
        gap: 0.75rem;
        padding-bottom: 0.55rem;
        border-bottom: 1px dashed #e2e8f0;
    }
    .sip-info-row:last-child {
        padding-bottom: 0;
        border-bottom: none;
    }
    .sip-info-label {
        color: #64748b;
        white-space: nowrap;
        font-weight: 500;
    }
    .sip-info-value {
        color: #0f172a;
        font-weight: 700;
        text-align: end;
        overflow-wrap: anywhere;
    }

    /* Penjemput Stack */
    .sip-pickup-list {
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
        font-size: 0.87rem;
    }
    .sip-pickup-item {
        padding: 0.75rem 0.9rem;
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 12px;
    }
    .sip-pickup-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 0.2rem;
    }

    /* 3 Schedule Stat Cards Grid */
    .sip-schedule-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 0.9rem;
        margin-bottom: 1.15rem;
    }
    .sip-schedule-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.05rem 0.9rem;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        min-inline-size: 0;
    }
    .sip-schedule-box h5,
    .sip-schedule-box h4 {
        margin: 0.2rem 0 0 0;
        line-height: 1.25;
    }

    /* Audit & Arrival 2-Column Grid */
    .sip-meta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 0.9rem;
    }
    .sip-meta-box {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 12px;
        padding: 0.85rem 1rem;
        min-inline-size: 0;
    }

    @media (max-width: 991.98px) {
        .sip-main-grid {
            grid-template-columns: 1fr;
        }
        .sip-header-card {
            padding: 1.1rem;
        }
        .sip-card {
            padding: 1.2rem;
        }
    }
</style>

<div class="santri-pulang-view sip-view-wrap">

    <!-- 🌟 HEADER STATUS & TOMBOL AKSI 🌟 -->
    <div class="sip-header-card">
        <div class="sip-header-meta">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-bold rounded-pill">
                    <i class="fas fa-file-alt me-1"></i> Surat Izin Pulang (SIP)
                </span>
                <span><?= $model->getStatusBadge() ?></span>
            </div>
            <h3 class="fw-bold text-dark mb-1" style="font-size: 1.35rem; letter-spacing: -0.02em; overflow-wrap: anywhere;">
                <?= Html::encode($model->nomor_surat) ?>
            </h3>
            <div class="text-muted small">
                <i class="far fa-clock me-1"></i>
                Dicatat pada: <b><?= date('d F Y, H:i', strtotime($model->created_at)) ?> WIB</b>
                oleh <b><?= Html::encode($model->petugas ? $model->petugas->username : 'Petugas') ?></b>
            </div>
        </div>

        <div class="sip-header-actions">
            <?php if ($isSedangPulang): ?>
                <button type="button" class="btn btn-success fw-bold rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#modalKonfirmasiKembali">
                    <i class="fas fa-check-circle"></i> Konfirmasi Tiba di Pondok
                </button>
            <?php endif; ?>

            <?php if ($model->getUrlWaPengingat()): ?>
                <a href="<?= $model->getUrlWaPengingat() ?>" target="_blank" class="btn btn-outline-success fw-bold rounded-pill">
                    <i class="fab fa-whatsapp"></i> WhatsApp Wali
                </a>
            <?php endif; ?>

            <a href="<?= Url::to(['cetak-surat', 'id' => $model->id]) ?>" target="_blank" class="btn btn-outline-dark fw-bold rounded-pill">
                <i class="fas fa-print"></i> Cetak Surat
            </a>

            <?= Html::a('<i class="fas fa-pencil-alt"></i> Ubah', ['update', 'id' => $model->id], [
                'class' => 'btn btn-outline-warning text-dark fw-bold rounded-pill'
            ]) ?>

            <?= Html::a('<i class="fas fa-trash-alt"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger fw-bold rounded-pill',
                'data' => [
                    'confirm' => 'Apakah Anda yakin ingin menghapus data izin pulang ini?',
                    'method' => 'post',
                ],
            ]) ?>

            <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', ['/santri-pulang/index'], [
                'class' => 'btn btn-outline-secondary fw-semibold rounded-pill'
            ]) ?>
        </div>
    </div>

    <!-- 🌟 GRID UTAMA 2 KOLOM (ANTI BERTABRAKAN) 🌟 -->
    <div class="sip-main-grid">

        <!-- KOLOM KIRI: IDENTITAS SANTRI & PIHAK PENJEMPUT -->
        <div class="sip-col-stack">
            <!-- Kartu Identitas Santri -->
            <div class="sip-card text-center">
                <?php if ($santri && !empty($santri->foto)): ?>
                    <img src="<?= Yii::getAlias('@web/uploads/santri/') . $santri->foto ?>" class="sip-avatar-img" alt="Foto Santri">
                <?php else: ?>
                    <div class="sip-avatar-fallback">
                        <?= strtoupper(substr($santri ? $santri->nama_lengkap : 'S', 0, 1)) ?>
                    </div>
                <?php endif; ?>

                <h5 class="fw-bold text-dark mb-1"><?= Html::encode($santri ? $santri->nama_lengkap : 'Santri') ?></h5>
                <p class="text-muted small mb-3">
                    NIS: <span class="fw-bold text-dark"><?= Html::encode($santri ? $santri->nis : '-') ?></span>
                </p>

                <div class="sip-info-list mb-3">
                    <div class="sip-info-row">
                        <span class="sip-info-label"><i class="fas fa-building text-success me-1"></i> Komplek</span>
                        <span class="sip-info-value"><?= Html::encode($model->komplek ?: ($santri ? $santri->komplek : 'Komplek Utama')) ?></span>
                    </div>
                    <div class="sip-info-row">
                        <span class="sip-info-label"><i class="fas fa-door-closed text-secondary me-1"></i> Kamar</span>
                        <span class="sip-info-value"><?= Html::encode($model->kamar ?: ($santri ? $santri->kamar : '-')) ?></span>
                    </div>
                    <div class="sip-info-row">
                        <span class="sip-info-label"><i class="fas fa-graduation-cap text-primary me-1"></i> Unit</span>
                        <span class="sip-info-value text-primary"><?= Html::encode($model->unit ? $model->unit->nama_unit : ($santri && $santri->unit ? $santri->unit->nama_unit : '-')) ?></span>
                    </div>
                    <div class="sip-info-row">
                        <span class="sip-info-label"><i class="fas fa-chalkboard text-info me-1"></i> Kelas</span>
                        <span class="sip-info-value"><?= Html::encode($model->kelas ? $model->kelas->nama_kelas : ($santri && $santri->kelas ? $santri->kelas->nama_kelas : '-')) ?></span>
                    </div>
                    <div class="sip-info-row">
                        <span class="sip-info-label"><i class="fas fa-bed text-warning me-1"></i> Status</span>
                        <span class="sip-info-value">
                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1"><?= Html::encode($santri ? $santri->status_mukim : 'Mukim') ?></span>
                        </span>
                    </div>
                </div>

                <?php if ($santri): ?>
                    <a href="<?= Url::to(['/santri/view', 'id' => $santri->id]) ?>" class="btn btn-sm btn-outline-success fw-bold rounded-pill w-100 py-2" target="_blank">
                        <i class="fas fa-external-link-alt me-1"></i> Buka Biodata Santri
                    </a>
                <?php endif; ?>
            </div>

            <!-- Kartu Pihak Penjemput -->
            <div class="sip-card">
                <h6 class="sip-section-title">
                    <i class="fas fa-user-shield text-info"></i> Pihak Penjemput
                </h6>
                <div class="sip-pickup-list">
                    <div class="sip-pickup-item">
                        <span class="sip-pickup-label">Nama Penjemput</span>
                        <div class="fw-bold text-dark fs-6"><?= Html::encode($model->nama_penjemput ?: ($santri ? ($santri->nama_ayah ?: $santri->nama_ibu) : 'Wali Santri')) ?></div>
                    </div>
                    <div class="sip-pickup-item">
                        <span class="sip-pickup-label">Hubungan dengan Santri</span>
                        <div class="fw-semibold text-secondary"><?= Html::encode($model->hubungan_penjemput ?: 'Orang Tua / Wali') ?></div>
                    </div>
                    <div class="sip-pickup-item">
                        <span class="sip-pickup-label">No. Kontak / WhatsApp</span>
                        <div class="mt-1">
                            <?php if ($model->no_telp_penjemput): ?>
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $model->no_telp_penjemput) ?>" target="_blank" class="btn btn-sm btn-success rounded-pill px-3 py-1 fw-semibold">
                                    <i class="fab fa-whatsapp me-1"></i> <?= Html::encode($model->no_telp_penjemput) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted fw-semibold">-</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: JADWAL, ALASAN & LOG PETUGAS -->
        <div class="sip-col-stack">
            <!-- Kartu Jadwal & Ketertiban Waktu -->
            <div class="sip-card">
                <h6 class="sip-section-title">
                    <i class="fas fa-clock text-primary"></i> Jadwal & Ketertiban Waktu
                </h6>

                <div class="sip-schedule-grid">
                    <div class="sip-schedule-box">
                        <span class="badge bg-danger-subtle text-danger fw-bold rounded-pill px-3 py-1">
                            <i class="fas fa-sign-out-alt me-1"></i> WAKTU KELUAR
                        </span>
                        <h5 class="fw-bold text-dark"><?= date('d M Y', strtotime($model->tanggal_pulang)) ?></h5>
                        <span class="small text-muted">Pukul <?= Html::encode($model->jam_pulang ?: '08:00') ?> WIB</span>
                    </div>

                    <div class="sip-schedule-box">
                        <span class="badge bg-primary-subtle text-primary fw-bold rounded-pill px-3 py-1">
                            <i class="fas fa-calendar-check me-1"></i> BATAS KEMBALI
                        </span>
                        <h5 class="fw-bold text-dark"><?= date('d M Y', strtotime($model->tanggal_kembali_rencana)) ?></h5>
                        <span class="small text-muted">Pukul <?= Html::encode($model->jam_kembali_rencana ?: '17:00') ?> WIB</span>
                    </div>

                    <div class="sip-schedule-box">
                        <span class="badge bg-success-subtle text-success fw-bold rounded-pill px-3 py-1">
                            <i class="fas fa-hourglass-half me-1"></i> DURASI IZIN
                        </span>
                        <h4 class="fw-bold text-success"><?= $model->getDurasiHari() ?> <span class="fs-6 text-muted fw-semibold">Hari</span></h4>
                        <span class="small text-muted">Hak Libur / Izin</span>
                    </div>
                </div>

                <!-- Alert Terlambat -->
                <?php if ($isTelat): ?>
                    <div class="alert alert-danger border-0 d-flex align-items-start gap-3 mb-3 p-3" style="border-radius: 14px;">
                        <i class="fas fa-exclamation-triangle fa-lg mt-1 flex-shrink-0"></i>
                        <div style="min-inline-size: 0;">
                            <h6 class="fw-bold mb-1">Peringatan: Santri Melewati Batas Waktu Kembali!</h6>
                            <p class="small mb-0">
                                Santri seharusnya sudah kembali pada <b><?= date('d M Y', strtotime($model->tanggal_kembali_rencana)) ?> (<?= Html::encode($model->jam_kembali_rencana ?: '17:00') ?> WIB)</b>.
                                Saat ini santri tercatat terlambat <b><?= $model->getHariTerlambat() ?> hari</b>. Segera hubungi wali santri penjemput.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Realisasi Kedatangan -->
                <?php if ($model->status === SantriPulang::STATUS_SUDAH_KEMBALI || $model->status === SantriPulang::STATUS_TERLAMBAT): ?>
                    <div class="p-3 rounded-4 border <?= $model->status === SantriPulang::STATUS_TERLAMBAT ? 'border-danger bg-danger-subtle' : 'border-success bg-success-subtle' ?>">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="fas fa-check-double fs-5 <?= $model->status === SantriPulang::STATUS_TERLAMBAT ? 'text-danger' : 'text-success' ?>"></i>
                            <h6 class="fw-bold mb-0 text-dark">Realisasi Kedatangan di Pondok</h6>
                        </div>
                        <div class="sip-meta-grid small">
                            <div class="bg-white bg-opacity-75 p-2 px-3 rounded-3 border">
                                <span class="text-muted d-block" style="font-size: 0.75rem;">Tanggal Tiba di Pos</span>
                                <div class="fw-bold text-dark">
                                    <?= $model->tanggal_kembali_aktual ? date('d F Y', strtotime($model->tanggal_kembali_aktual)) : '-' ?>
                                    (Pukul <?= Html::encode($model->jam_kembali_aktual ?: '-') ?> WIB)
                                </div>
                            </div>
                            <div class="bg-white bg-opacity-75 p-2 px-3 rounded-3 border">
                                <span class="text-muted d-block" style="font-size: 0.75rem;">Penerima di Pos</span>
                                <div class="fw-bold text-dark"><?= Html::encode($model->petugasKembali ? $model->petugasKembali->username : 'Petugas Keamanan') ?></div>
                            </div>
                        </div>
                        <?php if (!empty($model->catatan_kembali)): ?>
                            <div class="mt-3 small">
                                <span class="text-muted d-block mb-1" style="font-size: 0.75rem;">Catatan Saat Kembali:</span>
                                <div class="p-2 px-3 bg-white rounded-3 border text-dark"><?= nl2br(Html::encode($model->catatan_kembali)) ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Kartu Keperluan & Alasan -->
            <div class="sip-card">
                <h6 class="sip-section-title">
                    <i class="fas fa-info-circle text-warning"></i> Keperluan & Alasan Izin Pulang
                </h6>
                <div class="p-3 bg-light rounded-4 border">
                    <div class="mb-3">
                        <span class="text-muted d-block small mb-1">Kategori Alasan</span>
                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-2 rounded-pill fw-bold" style="font-size: 0.85rem;">
                            <?= Html::encode($model->alasan ?: '-') ?>
                        </span>
                    </div>
                    <div>
                        <span class="text-muted d-block small mb-1">Keterangan Rinci</span>
                        <p class="mb-0 text-dark small" style="line-height: 1.7;">
                            <?= !empty($model->keterangan) ? nl2br(Html::encode($model->keterangan)) : '<i class="text-muted">Tidak ada catatan keterangan tambahan.</i>' ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Kartu Petugas & Log Sistem -->
            <div class="sip-card">
                <h6 class="sip-section-title">
                    <i class="fas fa-user-check text-secondary"></i> Petugas & Log Sistem
                </h6>
                <div class="sip-meta-grid small">
                    <div class="sip-meta-box">
                        <span class="text-muted d-block" style="font-size: 0.75rem;">Petugas Pemberi Izin</span>
                        <div class="fw-bold text-dark mt-1"><?= Html::encode($model->petugas ? $model->petugas->username : 'Admin') ?></div>
                        <div class="text-muted mt-1" style="font-size: 0.75rem;">
                            <i class="far fa-calendar-alt me-1"></i> <?= date('d/m/Y H:i', strtotime($model->created_at)) ?> WIB
                        </div>
                    </div>
                    <div class="sip-meta-box">
                        <span class="text-muted d-block" style="font-size: 0.75rem;">Terakhir Diperbarui</span>
                        <div class="fw-bold text-dark mt-1">
                            <?= $model->updated_at ? date('d/m/Y H:i', strtotime($model->updated_at)) . ' WIB' : '-' ?>
                        </div>
                        <div class="text-muted mt-1" style="font-size: 0.75rem;">
                            <i class="fas fa-shield-alt text-success me-1"></i> Terverifikasi Sistem
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- MODAL KONFIRMASI KEDATANGAN SANTRI -->
<?php if ($isSedangPulang): ?>
    <div class="modal fade" id="modalKonfirmasiKembali" tabindex="-1" aria-labelledby="modalKonfirmasiKembaliLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <?= Html::beginForm(['konfirmasi-kembali', 'id' => $model->id], 'post') ?>
                <div class="modal-header bg-success text-white border-0" style="border-top-left-radius: 16px; border-top-right-radius: 16px;">
                    <h5 class="modal-title fw-bold" id="modalKonfirmasiKembaliLabel">
                        <i class="fas fa-check-double me-2"></i> Konfirmasi Santri Tiba di Pondok
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-light border d-flex align-items-center mb-3" style="border-radius: 12px;">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><?= Html::encode($santri ? $santri->nama_lengkap : 'Santri') ?></h6>
                            <span class="small text-muted">NIS: <?= Html::encode($santri ? $santri->nis : '-') ?> • <?= Html::encode($model->komplek) ?></span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-secondary">Tanggal Kembali Aktual</label>
                            <input type="date" name="tanggal_kembali_aktual" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-secondary">Jam Tiba di Pos</label>
                            <input type="text" name="jam_kembali_aktual" class="form-control" value="<?= date('H:i') ?>" required>
                        </div>
                        <div class="col-12">
                            <div class="small p-2 rounded mb-2 <?= $isTelat ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                                <i class="fas fa-info-circle me-1"></i>
                                Batas kembali seharusnya: <b><?= date('d M Y', strtotime($model->tanggal_kembali_rencana)) ?> (<?= Html::encode($model->jam_kembali_rencana ?: '17:00') ?>)</b>.
                                <?php if ($isTelat): ?>
                                    <br><b class="text-danger">Perhatian: Santri ini terlambat <?= $model->getHariTerlambat() ?> hari!</b>
                                <?php else: ?>
                                    <br>Santri kembali tepat waktu.
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-secondary">Catatan Kedatangan / Kondisi Santri</label>
                            <textarea name="catatan_kembali" class="form-control" rows="2" placeholder="Catatan kondisi santri, barang bawaan, atau keterangan terlambat (opsional)..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                    <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold rounded-pill px-4">
                        <i class="fas fa-check me-1"></i> Simpan Kedatangan
                    </button>
                </div>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
<?php endif; ?>
