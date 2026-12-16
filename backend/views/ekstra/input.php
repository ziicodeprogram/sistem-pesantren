<?php
use yii\helpers\Html;
$this->title = 'Input Nilai: ' . $ekstra['nama_ekstra'];
?>
<div class="row mt-2 pb-4">
    <div class="col-12 mb-3 d-flex flex-wrap align-items-center gap-2">
        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], ['class' => 'btn btn-outline-secondary btn-sm fw-bold rounded-pill px-3 shadow-xs']) ?>
        <span class="badge bg-warning text-dark px-3 py-2 shadow-xs"><i class="fas fa-info-circle me-1"></i> Ekstra ini berjenis: <b><?= Html::encode($ekstra['jenis']) ?></b></span>
    </div>

    <!-- TABEL FILTER KELAS -->
    <div class="col-12 mb-3 d-flex flex-wrap gap-2">
        <?php foreach($listKelas as $k): ?>
            <?php $btnClass = ($kelas_id == $k->id) ? 'btn-primary' : 'btn-outline-secondary bg-white'; ?>
            <?= Html::a(Html::encode($k->nama_kelas), ['input', 'id' => $ekstra['id'], 'kelas_id' => $k->id], ['class' => "btn btn-sm $btnClass fw-bold shadow-xs rounded-pill px-3"]) ?>
        <?php endforeach; ?>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3"><h5 class="card-title fw-bold text-dark m-0"><i class="fas fa-users text-primary me-2"></i> Form Penilaian Kelas</h5></div>
            <?= Html::beginForm(['input', 'id' => $ekstra['id'], 'kelas_id' => $kelas_id], 'post') ?>
            <div class="card-body p-0 table-responsive" style="max-height: 560px; overflow-y: auto;">
                <table class="table table-striped table-hover align-middle m-0">
                    <thead class="table-light" style="position: sticky; top: 0; z-index: 10;">
                        <tr>
                            <th style="width: 48px;">No</th>
                            <th style="min-width: 170px;">Nama Santri</th>
                            <th style="min-width: 155px;">Predikat / Nilai</th>
                            <th style="min-width: 210px;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach($daftarSantri as $santri): 
                            $adaNilai = isset($existingNilai[$santri->id]);
                            $nilai = $adaNilai ? $existingNilai[$santri->id]['nilai'] : '';
                            $ket = $adaNilai ? $existingNilai[$santri->id]['keterangan'] : '';
                            
                            // Logika Cerdas: Jika Ekstra Peminatan, default kosong (Tidak ikut). Jika Wajib, default "Baik".
                            if (!$adaNilai && $ekstra['jenis'] == 'Wajib') { $nilai = 'Baik'; $ket = 'Mengikuti kegiatan dengan baik'; }
                        ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $no++ ?></td>
                            <td class="fw-bold text-dark"><?= Html::encode($santri->nama_lengkap) ?></td>
                            <td>
                                <select name="Ekstra[<?= $santri->id ?>][nilai]" class="form-select form-select-sm fw-bold" style="min-height: 38px;">
                                    <option value="">-- Tidak Ikut --</option>
                                    <option value="Sangat Baik" <?= $nilai == 'Sangat Baik' ? 'selected' : '' ?>>Sangat Baik</option>
                                    <option value="Baik" <?= $nilai == 'Baik' ? 'selected' : '' ?>>Baik</option>
                                    <option value="Cukup" <?= $nilai == 'Cukup' ? 'selected' : '' ?>>Cukup</option>
                                </select>
                            </td>
                            <td>
                                <input type="text" name="Ekstra[<?= $santri->id ?>][keterangan]" class="form-control form-control-sm" style="min-height: 38px;" value="<?= Html::encode($ket) ?>" placeholder="Tulis catatan di sini...">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-light text-end p-3">
                <?= Html::submitButton('<i class="fas fa-save me-1"></i> SIMPAN SEMUA NILAI KELAS INI', ['class' => 'btn btn-success fw-bold shadow-sm px-4 py-2 rounded-pill w-100 w-sm-auto']) ?>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>
</div>