<?php
use yii\helpers\Html;
$this->title = 'Prestasi: ' . $santri->nama_lengkap;
?>
<div class="row g-3 mt-1 pb-4">
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-info text-white border-0 py-3">
                <h6 class="fw-bold m-0 text-white"><i class="fas fa-trophy me-2"></i> Tambah Prestasi</h6>
            </div>
            <?= Html::beginForm(['prestasi', 'id' => $santri->id], 'post') ?>
            <div class="card-body">
                <label class="form-label fw-semibold small">Nama Prestasi / Kegiatan</label>
                <input type="text" name="nama_prestasi" class="form-control mb-3" placeholder="Contoh: Juara 1 Khitobah, Tahfidz 5 Juz" required>
                
                <label class="form-label fw-semibold small">Tingkat</label>
                <select name="tingkat" class="form-select mb-3">
                    <option value="Internal Pesantren">Internal Pesantren</option>
                    <option value="Kecamatan / KKM">Kecamatan / KKM</option>
                    <option value="Kabupaten / Kota">Kabupaten / Kota</option>
                    <option value="Provinsi">Provinsi</option>
                    <option value="Nasional">Nasional</option>
                </select>

                <label class="form-label fw-semibold small">Keterangan Tambahan</label>
                <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Diselenggarakan oleh Kemenag RI atau panitia Haflah Akhir Sanah"></textarea>
            </div>
            <div class="card-footer bg-light d-grid gap-2 p-3">
                <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Prestasi', ['class' => 'btn btn-info text-white fw-bold shadow-sm']) ?>
                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Ruang Wali', ['ruang-wali'], ['class' => 'btn btn-outline-secondary fw-semibold']) ?>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <div class="col-12 col-md-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold text-dark m-0"><i class="fas fa-list text-info me-2"></i> Piagam &amp; Penghargaan Terdaftar</h6>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-striped table-hover align-middle m-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 48px;">No</th>
                            <th style="min-width: 160px;">Nama Prestasi</th>
                            <th style="min-width: 130px;">Tingkat</th>
                            <th style="min-width: 160px;">Keterangan</th>
                            <th class="text-center" style="width: 70px;">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($listPrestasi)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada rekaman prestasi untuk santri ini.</td></tr>
                        <?php else: ?>
                            <?php $no=1; foreach($listPrestasi as $p): ?>
                            <tr>
                                <td class="text-center fw-bold"><?= $no++ ?></td>
                                <td class="fw-bold text-success"><i class="fas fa-award me-1"></i> <?= Html::encode($p['nama_prestasi']) ?></td>
                                <td><span class="badge bg-secondary text-white px-2 py-1"><?= Html::encode($p['tingkat']) ?></span></td>
                                <td class="text-muted small"><?= Html::encode($p['keterangan'] ?: '-') ?></td>
                                <td class="text-center">
                                    <?= Html::a('<i class="fas fa-trash-alt"></i>', ['hapus-prestasi', 'id' => $p['id'], 'santri_id' => $santri->id], [
                                        'class' => 'btn btn-sm btn-danger shadow-sm',
                                        'data-method' => 'post',
                                        'data-confirm' => 'Hapus data piagam prestasi ini?',
                                        'aria-label' => 'Hapus prestasi',
                                    ]) ?>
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