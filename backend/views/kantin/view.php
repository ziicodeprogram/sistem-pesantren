<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model common\models\Kantin */
/* @var $recentTransactions common\models\RiwayatUangSaku[] */

$this->title = 'Detail Kantin: ' . $model->nama_kantin;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Kantin', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->nama_kantin;

$omzet = $model->getOmzetTotal();
$cair = $model->getTotalPencairan();
$saldo = $model->getSisaSaldo();
$trx = $model->getTotalTransaksi();
?>
<div class="kantin-view pb-4">

    <!-- 🌟 BANNER HEADER DETAIL KANTIN 🌟 -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%, #053b20 100%); border-radius: 18px; border-bottom: 3px solid #f59e0b; color: #ffffff;">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-warning bg-opacity-25 p-3 me-3 text-warning d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.8rem;">
                    <i class="fas fa-store"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge" style="background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.4); color: #fbbf24; font-size: 0.75rem; text-transform: uppercase;">
                            UNIT KANTIN #<?= $model->id ?>
                        </span>
                        <?= $model->getStatusBadge() ?>
                    </div>
                    <h2 class="fw-bold text-white m-0"><?= Html::encode($model->nama_kantin) ?></h2>
                    <p class="text-white-50 m-0" style="font-size: 0.95rem;">
                        <i class="fas fa-map-marker-alt text-warning me-1"></i> <?= Html::encode($model->lokasi ?: 'Lokasi belum dispesifikasikan') ?>
                    </p>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a('<i class="fas fa-cash-register me-1"></i> Buka Mesin Kasir', ['/riwayat-uang-saku/create'], [
                    'class' => 'btn btn-warning text-dark font-weight-bold fw-bold shadow-sm rounded-pill px-3',
                    'target' => '_blank'
                ]) ?>
                <?= Html::a('<i class="fas fa-edit me-1"></i> Ubah Data', ['update', 'id' => $model->id], [
                    'class' => 'btn btn-light text-dark font-weight-bold fw-bold shadow-sm rounded-pill px-3'
                ]) ?>
                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], [
                    'class' => 'btn btn-outline-light rounded-pill px-3'
                ]) ?>
            </div>
        </div>
    </div>

    <!-- 🌟 KARTU STATISTIK KEUANGAN KANTIN INI 🌟 -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px; border-left: 4px solid #059669 !important;">
                <div class="card-body p-3">
                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem;">Total Omzet Belanja</small>
                    <h4 class="fw-bold text-success m-0 mt-1">Rp <?= number_format($omzet, 0, ',', '.') ?></h4>
                    <small class="text-muted"><i class="fas fa-receipt me-1"></i> <?= $trx ?> kali transaksi</small>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px; border-left: 4px solid #2563eb !important;">
                <div class="card-body p-3">
                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem;">Dana Sudah Dicairkan</small>
                    <h4 class="fw-bold text-primary m-0 mt-1">Rp <?= number_format($cair, 0, ',', '.') ?></h4>
                    <small class="text-muted"><i class="fas fa-check-circle text-primary me-1"></i> Dicairkan Bendahara</small>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px; border-left: 4px solid #d97706 !important;">
                <div class="card-body p-3">
                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem;">Sisa Saldo Belum Cair</small>
                    <h4 class="fw-bold text-warning m-0 mt-1">Rp <?= number_format($saldo, 0, ',', '.') ?></h4>
                    <small class="text-muted"><i class="fas fa-clock text-warning me-1"></i> Menunggu dicairkan</small>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px; border-left: 4px solid #6366f1 !important;">
                <div class="card-body p-3">
                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem;">Status Akun Kasir</small>
                    <h5 class="fw-bold text-dark m-0 mt-1">
                        <?php if ($model->user): ?>
                            <i class="fas fa-user-check text-success me-1"></i> <?= Html::encode($model->user->username) ?>
                        <?php else: ?>
                            <span class="text-danger"><i class="fas fa-times-circle me-1"></i> Belum ada</span>
                        <?php endif; ?>
                    </h5>
                    <small class="text-muted">Akses Mesin Kasir POS</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- 🌟 INFORMASI LENGKAP KANTIN 🌟 -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="m-0 fw-bold text-dark"><i class="fas fa-info-circle text-success me-2"></i> Informasi Detail Operasional</h6>
                </div>
                <div class="card-body p-4">
                    <table class="table table-borderless m-0">
                        <tr>
                            <td class="text-muted ps-0" style="width: 35%;"><i class="fas fa-store me-2 text-success"></i>Nama Kantin</td>
                            <td class="fw-bold text-dark">: <?= Html::encode($model->nama_kantin) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0"><i class="fas fa-user-tie me-2 text-primary"></i>Penanggung Jawab</td>
                            <td class="fw-bold text-dark">: <?= Html::encode($model->penanggung_jawab ?: '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0"><i class="fab fa-whatsapp me-2 text-success"></i>Kontak HP / WA</td>
                            <td>: 
                                <?php if (!empty($model->nomor_hp)): 
                                    $cleanHp = preg_replace('/[^0-9]/', '', $model->nomor_hp);
                                    if (substr($cleanHp, 0, 1) === '0') $cleanHp = '62' . substr($cleanHp, 1);
                                ?>
                                    <a href="https://wa.me/<?= $cleanHp ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1">
                                        <i class="fab fa-whatsapp me-1"></i> <?= Html::encode($model->nomor_hp) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0"><i class="fas fa-map-pin me-2 text-danger"></i>Lokasi Unit</td>
                            <td class="text-dark">: <?= Html::encode($model->lokasi ?: '-') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0"><i class="fas fa-power-off me-2 text-secondary"></i>Status Operasional</td>
                            <td>: <?= $model->getStatusBadge() ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0"><i class="far fa-sticky-note me-2 text-warning"></i>Catatan Tambahan</td>
                            <td class="text-dark">: <?= nl2br(Html::encode($model->keterangan ?: 'Tidak ada catatan.')) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0"><i class="far fa-calendar-alt me-2 text-info"></i>Terdaftar Sejak</td>
                            <td class="text-muted">: <?= !empty($model->created_at) ? date('d F Y, H:i', $model->created_at) : '-' ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- 🌟 INFO AKUN KASIR & AKSES POS 🌟 -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; border-top: 4px solid #f59e0b !important;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="m-0 fw-bold text-dark"><i class="fas fa-cash-register text-warning me-2"></i> Akses Mesin Kasir & Akun Pengguna</h6>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <?php if ($model->user): ?>
                        <div>
                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge bg-success px-2 py-1">Akun Kasir Terhubung</span>
                                    <small class="text-muted">User ID: #<?= $model->user->id ?></small>
                                </div>
                                <h4 class="fw-bold text-dark m-0"><?= Html::encode($model->user->username) ?></h4>
                                <div class="text-muted small mt-1"><?= Html::encode($model->user->email) ?></div>
                            </div>
                            <p class="text-muted small">
                                <i class="fas fa-info-circle text-info me-1"></i> Penjaga kantin dapat login ke SIAKAD menggunakan username <b><?= Html::encode($model->user->username) ?></b> dan akan langsung diarahkan ke layar <b>Mesin Kasir Kantin</b>.
                            </p>
                        </div>
                        <div class="d-flex gap-2">
                            <?= Html::a('<i class="fas fa-key me-1"></i> Reset Password Kasir', ['update', 'id' => $model->id], [
                                'class' => 'btn btn-outline-warning btn-sm fw-bold px-3'
                            ]) ?>
                            <?= Html::a('<i class="fas fa-external-link-alt me-1"></i> Buka Mesin Kasir', ['/riwayat-uang-saku/create'], [
                                'class' => 'btn btn-success btn-sm fw-bold px-3',
                                'target' => '_blank'
                            ]) ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-user-slash fa-3x text-muted mb-2"></i>
                            <h5 class="fw-bold text-dark">Belum Memiliki Akun Kasir</h5>
                            <p class="text-muted small">Tautkan kantin ini ke akun user dengan role kasir agar dapat melayani transaksi santri.</p>
                            <?= Html::a('<i class="fas fa-plus me-1"></i> Hubungkan Akun Kasir', ['update', 'id' => $model->id], [
                                'class' => 'btn btn-warning text-dark font-weight-bold px-4'
                            ]) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 RIWAYAT TRANSAKSI TERAKHIR DI KANTIN INI 🌟 -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-dark"><i class="fas fa-receipt text-success me-2"></i> 20 Transaksi Belanja Terakhir di Kantin Ini</h6>
            <?= Html::a('Lihat Semua Mutasi <i class="fas fa-arrow-right ms-1"></i>', ['/riwayat-uang-saku/index'], ['class' => 'btn btn-sm btn-light border rounded-pill px-3']) ?>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 5%;">No</th>
                        <th>Santri</th>
                        <th>Nominal Belanja</th>
                        <th>Keterangan</th>
                        <th class="text-center">Waktu Transaksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentTransactions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="fas fa-shopping-basket fa-2x mb-2 opacity-50"></i><br>
                                Belum ada riwayat transaksi belanja santri di kantin ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentTransactions as $idx => $trx): 
                            $nmSantri = ($trx->santri) ? Html::encode($trx->santri->nama_lengkap) : 'Santri';
                            $nis = ($trx->santri) ? Html::encode($trx->santri->nis) : '-';
                        ?>
                            <tr>
                                <td class="text-center fw-bold text-muted"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= $nmSantri ?></div>
                                    <small class="text-muted">NIS: <?= $nis ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger fw-bold px-3 py-2" style="font-size: 0.95rem;">
                                        - Rp <?= number_format($trx->nominal, 0, ',', '.') ?>
                                    </span>
                                </td>
                                <td><?= Html::encode($trx->keterangan) ?></td>
                                <td class="text-center text-muted small">
                                    <i class="far fa-clock me-1"></i> <?= date('d M Y, H:i', strtotime($trx->created_at)) ?> WIB
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
