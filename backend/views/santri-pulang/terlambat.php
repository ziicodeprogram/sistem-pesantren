<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\SantriPulang;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\SantriPulangSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Monitoring Santri Terlambat Kembali';
$this->params['breadcrumbs'][] = ['label' => 'Santri Pulang', 'url' => ['/santri-pulang/index']];
$this->params['breadcrumbs'][] = $this->title;

$models = $dataProvider->getModels();
?>

<div class="santri-pulang-terlambat pb-5">

    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #b91c1c 0%, #dc2626 50%, #ef4444 100%); color: white;">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge bg-white text-danger px-3 py-1 fw-bold rounded-pill mb-2 shadow-sm">
                    <i class="fas fa-exclamation-triangle me-1"></i> Perhatian Keamanan & Pengasuhan
                </span>
                <h3 class="fw-bold text-white mb-1">
                    <i class="fas fa-user-clock me-2"></i> Daftar Santri Terlambat Kembali
                </h3>
                <p class="text-white-50 mb-0 small">
                    Memantau santri yang batas izin pulangnya telah terlewati namun belum tiba di pondok, atau tercatat kembali melebihi batas jadwal.
                </p>
            </div>
            <div>
                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Semua Data Izin', ['/santri-pulang/index'], [
                    'class' => 'btn btn-light text-danger fw-bold px-4 py-2 rounded-pill shadow-sm'
                ]) ?>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase fw-bold">
                        <tr>
                            <th class="text-center" style="width: 50px;">#</th>
                            <th>No. Surat</th>
                            <th>Santri & Komplek</th>
                            <th>Sekolah & Kelas</th>
                            <th>Batas Kembali Seharusnya</th>
                            <th class="text-center">Keterlambatan</th>
                            <th>Kontak Wali / Penjemput</th>
                            <th class="text-center">Aksi Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($models)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3 opacity-75"></i>
                                    <h5 class="fw-bold text-dark">Alhamdulillah, Tidak Ada Santri Terlambat</h5>
                                    <p class="small text-muted mb-0">Semua santri yang izin pulang kembali tepat waktu sesuai batas izin.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($models as $idx => $item): ?>
                                <?php
                                    $santri = $item->santri;
                                    $hariTelat = $item->getHariTerlambat();
                                ?>
                                <tr class="table-danger-subtle">
                                    <td class="text-center fw-bold text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <a href="<?= Url::to(['view', 'id' => $item->id]) ?>" class="fw-bold text-danger text-decoration-none">
                                            <?= Html::encode($item->nomor_surat) ?>
                                        </a>
                                        <div class="small text-muted">Keluar: <?= date('d/m/Y', strtotime($item->tanggal_pulang)) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= Html::encode($santri ? $santri->nama_lengkap : 'Santri') ?></div>
                                        <div class="small text-muted">NIS: <?= Html::encode($santri ? $santri->nis : '-') ?></div>
                                        <span class="badge bg-light text-dark border small mt-1">
                                            <?= Html::encode($item->komplek) ?> <?= $item->kamar ? '(' . Html::encode($item->kamar) . ')' : '' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border small fw-bold">
                                            <?= Html::encode($item->unit ? $item->unit->nama_unit : ($santri && $santri->unit ? $santri->unit->nama_unit : '-')) ?>
                                        </span>
                                        <div class="small text-muted mt-1">
                                            Kelas: <?= Html::encode($item->kelas ? $item->kelas->nama_kelas : ($santri && $santri->kelas ? $santri->kelas->nama_kelas : '-')) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= date('d F Y', strtotime($item->tanggal_kembali_rencana)) ?></div>
                                        <div class="small text-muted">Pukul: <?= Html::encode($item->jam_kembali_rencana ?: '17:00') ?> WIB</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-danger shadow-sm px-3 py-2 fs-6">
                                            <i class="fas fa-exclamation-triangle me-1"></i> Telat <?= $hariTelat ?> Hari
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= Html::encode($item->nama_penjemput ?: 'Wali') ?></div>
                                        <div class="small text-muted mb-1"><?= Html::encode($item->hubungan_penjemput ?: 'Wali Santri') ?></div>
                                        <?php if ($item->getUrlWaPengingat()): ?>
                                            <a href="<?= $item->getUrlWaPengingat() ?>" target="_blank" class="btn btn-sm btn-success rounded-pill px-3 py-1 shadow-sm fw-semibold">
                                                <i class="fab fa-whatsapp me-1"></i> Hubungi Wali
                                            </a>
                                        <?php else: ?>
                                            <span class="small text-muted">Tidak ada nomor</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <?php if ($item->status === SantriPulang::STATUS_SEDANG_PULANG): ?>
                                                <?= Html::a('<i class="fas fa-check-circle me-1"></i> Tiba di Pos', ['view', 'id' => $item->id], [
                                                    'class' => 'btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-sm'
                                                ]) ?>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Sudah Diproses</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
