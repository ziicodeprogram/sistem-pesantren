<?php
use yii\helpers\Html;
use yii\helpers\Url;
use common\models\PenjengukanSantri;

$this->title = 'Detail Kunjungan: ' . $model->nomor_kunjungan;
$this->params['breadcrumbs'][] = ['label' => 'Buku Tamu Penjengukan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="penjengukan-santri-view">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h4 class="fw-bold text-dark m-0">
            <i class="fas fa-file-invoice text-success me-2"></i> Detail Catatan Kunjungan Santri
        </h4>
        <div class="d-flex gap-2">
            <?php if ($model->status === PenjengukanSantri::STATUS_SEDANG_MENJENGUK): ?>
                <a href="<?= Url::to(['check-out', 'id' => $model->id]) ?>" 
                   class="btn btn-danger fw-bold" 
                   data-method="post" 
                   data-confirm="Apakah wali santri ini sudah selesai menjenguk dan pamit pulang?"
                   style="border-radius: 8px;">
                    <i class="fas fa-sign-out-alt me-1"></i> Check-Out (Selesai Menjenguk)
                </a>
            <?php endif; ?>
            <a href="<?= Url::to(['index']) ?>" class="btn btn-outline-secondary" style="border-radius: 8px;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Info Santri -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="fw-bold text-dark m-0"><i class="fas fa-user-graduate text-success me-2"></i> Santri yang Dijenguk</h5>
                </div>
                <div class="card-body p-4 text-center">
                    <?php 
                    $s = $model->santri;
                    $fotoUrl = 'https://ui-avatars.com/api/?name=' . urlencode($s ? $s->nama_lengkap : 'Santri') . '&background=087443&color=ffffff&size=200&bold=true';
                    if (!empty($s->foto)) {
                        $fotoUrl = (strpos($s->foto, 'http') === 0) ? $s->foto : (Yii::getAlias('@web') . '/' . ltrim($s->foto, '/'));
                    }
                    ?>
                    <div style="width: 120px; height: 120px; border-radius: 50%; overflow: hidden; background: #e2e8f0; border: 4px solid #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin: 0 auto 15px;">
                        <img src="<?= Html::encode($fotoUrl) ?>" alt="Foto" style="width: 100%; height: 100%; object-fit: cover;">
                    </div>
                    <h4 class="fw-bold text-dark mb-1"><?= Html::encode($s ? $s->nama_lengkap : '-') ?></h4>
                    <p class="text-muted small mb-3">
                        NIS: <strong><?= Html::encode($s ? $s->nis : '-') ?></strong> &bull; 
                        Barcode: <code><?= Html::encode($s ? ($s->barcode ?: $s->nis) : '-') ?></code>
                    </p>

                    <div class="p-3 bg-light rounded-3 text-start small mb-3">
                        <div class="mb-1"><b>Unit Pendidikan:</b> <?= Html::encode($s && $s->unit ? $s->unit->nama_unit : '-') ?></div>
                        <div class="mb-1"><b>Kelas:</b> <?= Html::encode($s && $s->kelas ? $s->kelas->nama_kelas : '-') ?></div>
                        <div class="mb-1"><b>Komplek Asrama:</b> <?= Html::encode($s ? $s->komplek : '-') ?></div>
                        <div><b>Kamar:</b> <?= Html::encode($s ? $s->kamar : '-') ?></div>
                    </div>

                    <a href="<?= Url::to(['/santri/scan', 'barcode' => $s ? ($s->barcode ?: $s->nis) : '']) ?>" class="btn btn-sm btn-outline-success fw-bold w-100" style="border-radius: 8px;">
                        <i class="fas fa-id-card me-1"></i> Lihat Data Lengkap Santri
                    </a>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rincian Kunjungan Tamu -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark m-0"><i class="fas fa-clipboard-list text-primary me-2"></i> Rincian Informasi Kunjungan</h5>
                    <?= $model->getStatusBadge() ?>
                </div>
                <div class="card-body p-4">
                    <table class="table table-striped align-middle mb-4">
                        <tr>
                            <th style="width: 200px;">Nomor Kunjungan</th>
                            <td><span class="badge bg-light text-dark border font-monospace fs-6"><?= Html::encode($model->nomor_kunjungan) ?></span></td>
                        </tr>
                        <tr>
                            <th>Nama Penjenguk</th>
                            <td><strong class="text-dark fs-6"><?= Html::encode($model->nama_penjenguk) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Hubungan dg Santri</th>
                            <td><span class="badge bg-light text-muted border"><?= Html::encode($model->hubungan) ?></span></td>
                        </tr>
                        <tr>
                            <th>Nomor Kontak / WhatsApp</th>
                            <td>
                                <?php if (!empty($model->no_hp)): ?>
                                    <span class="fw-semibold text-dark me-2"><?= Html::encode($model->no_hp) ?></span>
                                    <?php 
                                    $cleanPhone = preg_replace('/\D/', '', $model->no_hp);
                                    if (strpos($cleanPhone, '0') === 0) $cleanPhone = '62' . substr($cleanPhone, 1);
                                    ?>
                                    <a href="https://wa.me/<?= $cleanPhone ?>" target="_blank" class="btn btn-xs btn-outline-success">
                                        <i class="fab fa-whatsapp"></i> Chat WA
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Jumlah Rombongan</th>
                            <td><strong><?= (int)$model->jumlah_pengunjung ?></strong> Orang</td>
                        </tr>
                        <tr>
                            <th>Waktu Masuk (Check-In)</th>
                            <td><i class="fas fa-sign-in-alt text-success me-1"></i> <?= $model->getWaktuMasukFormatted() ?></td>
                        </tr>
                        <tr>
                            <th>Waktu Keluar (Check-Out)</th>
                            <td><i class="fas fa-sign-out-alt text-danger me-1"></i> <?= $model->getWaktuKeluarFormatted() ?></td>
                        </tr>
                        <tr>
                            <th>Durasi Kunjungan</th>
                            <td><span class="badge bg-primary text-white fw-bold px-2 py-1"><?= $model->getDurasiKunjungan() ?></span></td>
                        </tr>
                        <tr>
                            <th>Keperluan / Agenda</th>
                            <td><?= Html::encode($model->keperluan ?: 'Sambangan Rutin') ?></td>
                        </tr>
                        <tr>
                            <th>Barang Titipan / Bekal</th>
                            <td><?= !empty($model->barang_titipan) ? Html::encode($model->barang_titipan) : '<span class="text-muted">-</span>' ?></td>
                        </tr>
                        <tr>
                            <th>Catatan Pos Keamanan</th>
                            <td><?= !empty($model->catatan) ? Html::encode($model->catatan) : '<span class="text-muted">-</span>' ?></td>
                        </tr>
                        <tr>
                            <th>Petugas yang Mencatat</th>
                            <td><?= Html::encode($model->nama_petugas ?: 'Petugas Pos Keamanan') ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
