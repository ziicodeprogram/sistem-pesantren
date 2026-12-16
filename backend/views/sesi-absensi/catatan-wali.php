<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

// Mengakomodasi variabel dari controller (bisa $model atau $santri)
$santri = isset($santri) ? $santri : (isset($model) ? $model : null);

$this->title = 'Input Data Rapor: ' . $santri->nama_lengkap;
$this->params['breadcrumbs'][] = ['label' => 'Ruang Wali Kelas', 'url' => ['/sesi-absensi/portal-guru']];
$this->params['breadcrumbs'][] = 'Input Data Rapor Formal';

$pilihanNilai = ['A' => 'A (Sangat Baik)', 'B' => 'B (Baik)', 'C' => 'C (Cukup)', 'D' => 'D (Kurang)', '-' => '- (Belum Dinilai)'];
?>

<div class="santri-catatan-wali mt-2 pb-4">
    
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h3 class="m-0 fw-bold text-info" style="font-size: clamp(1.1rem, 4vw, 1.45rem);"><i class="fas fa-user-edit me-2"></i> Input Rapor Formal</h3>
        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Ruang Wali', ['ruang-wali'], ['class' => 'btn btn-light border shadow-sm fw-bold btn-sm px-3 py-2 rounded-pill']) ?>
    </div>

    <?php $form = ActiveForm::begin(); ?>
    
    <div class="row g-3">
        <!-- ==========================================
             KOLOM KIRI: KEHADIRAN & KEPRIBADIAN
             ========================================== -->
        <div class="col-12 col-md-6">
            <!-- Rekap Kehadiran -->
            <div class="card border-0 shadow-sm mb-3 rounded-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold m-0"><i class="fas fa-calendar-times text-warning me-2"></i> Rekapitulasi Kehadiran</h6>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="fw-bold text-warning small mb-1 d-block">Sakit (Hari)</label>
                            <input type="number" name="sakit" class="form-control fw-bold text-center" value="<?= $santri->sakit ?? 0 ?>" min="0">
                        </div>
                        <div class="col-4">
                            <label class="fw-bold text-info small mb-1 d-block">Izin (Hari)</label>
                            <input type="number" name="izin" class="form-control fw-bold text-center" value="<?= $santri->izin ?? 0 ?>" min="0">
                        </div>
                        <div class="col-4">
                            <label class="fw-bold text-danger small mb-1 d-block">Alpa (Hari)</label>
                            <input type="number" name="alpa" class="form-control fw-bold text-center" value="<?= $santri->alpa ?? 0 ?>" min="0">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Penilaian Kepribadian -->
            <div class="card border-0 shadow-sm mb-3 rounded-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold m-0"><i class="fas fa-star text-success me-2"></i> Penilaian Kepribadian</h6>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-12 col-sm-6"><?= $form->field($santri, 'kepribadian_adab')->dropDownList($pilihanNilai, ['class' => 'form-select'])->label('Adab') ?></div>
                        <div class="col-12 col-sm-6"><?= $form->field($santri, 'kepribadian_disiplin')->dropDownList($pilihanNilai, ['class' => 'form-select'])->label('Kedisiplinan') ?></div>
                        <div class="col-12 col-sm-6"><?= $form->field($santri, 'kepribadian_rapi')->dropDownList($pilihanNilai, ['class' => 'form-select'])->label('Kerapian') ?></div>
                        <div class="col-12 col-sm-6"><?= $form->field($santri, 'kepribadian_bersih')->dropDownList($pilihanNilai, ['class' => 'form-select'])->label('Kebersihan') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==========================================
             KOLOM KANAN: CATATAN WALI & KENAIKAN
             ========================================== -->
        <div class="col-12 col-md-6">
            <!-- Catatan Wali Kelas -->
            <div class="card border-0 shadow-sm mb-3 rounded-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold m-0"><i class="fas fa-comment-dots text-info me-2"></i> Pesan / Catatan Wali Kelas</h6>
                </div>
                <div class="card-body">
                    <textarea name="catatan_wali" class="form-control" rows="5" placeholder="Tuliskan perkembangan sikap dan akademik santri secara deskriptif..."><?= Html::encode($santri->catatan_wali) ?></textarea>
                </div>
            </div>

            <!-- Rekomendasi Kenaikan Kelas -->
            <div class="card border-0 shadow-sm mb-3 rounded-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold m-0"><i class="fas fa-level-up-alt text-danger me-2"></i> Status Kenaikan Kelas</h6>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    <label for="naik" class="form-check p-3 border rounded-3 bg-light mb-0 d-flex align-items-center gap-2" style="cursor:pointer;">
                        <input class="form-check-input ms-0 mt-0" type="radio" id="naik" name="is_naik_kelas" value="1" <?= ($santri->is_naik_kelas == 1 || $santri->is_naik_kelas === null) ? 'checked' : '' ?>>
                        <span class="text-success fw-bold">NAIK ke kelas selanjutnya</span>
                    </label>
                    
                    <label for="tinggal" class="form-check p-3 border rounded-3 bg-light mb-0 d-flex align-items-center gap-2" style="cursor:pointer;">
                        <input class="form-check-input ms-0 mt-0" type="radio" id="tinggal" name="is_naik_kelas" value="0" <?= ($santri->is_naik_kelas === 0) ? 'checked' : '' ?>>
                        <span class="text-danger fw-bold">TINGGAL di kelas saat ini</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TOMBOL SIMPAN
         ========================================== -->
    <div class="card border-0 shadow-sm mt-2 rounded-4">
        <div class="card-body text-end p-3">
            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Data Rapor Formal', ['class' => 'btn btn-info text-white fw-bold px-4 py-2 shadow-sm rounded-pill w-100 w-sm-auto']) ?>
        </div>
    </div>
    
    <?php ActiveForm::end(); ?>

</div>