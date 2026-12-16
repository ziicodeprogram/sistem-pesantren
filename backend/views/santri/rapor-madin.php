<?php
use common\models\NilaiMadinRiwayat;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\Santri */
/* @var $tahunAjaranList array */
/* @var $tahunAjaranId int */
/* @var $semester string */
/* @var $nilaiMapelValues array */

$tahunAjaranList = $tahunAjaranList ?? [];
$tahunAjaranId = $tahunAjaranId ?? 0;
$semester = $semester ?? NilaiMadinRiwayat::SEMESTER_GANJIL;
$nilaiMapelValues = $nilaiMapelValues ?? [];
$standardMapels = NilaiMadinRiwayat::getStandardMapelLabels();

$this->title = 'Input Rapor Madin: ' . $model->nama_lengkap;
?>

<div class="santri-rapor-madin mt-2">

    <!-- 🌟 POPUP NOTIFIKASI SUKSES / ERROR 🌟 -->
    <?php if (Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success shadow-sm font-weight-bold d-flex align-items-center py-3 mb-4" style="border-radius: 12px; border-left: 6px solid #1cc88a; background-color: #d4edda; color: #155724; animation: slideDown 0.5s ease-out;">
            <i class="fas fa-check-circle fa-2x me-3 text-success"></i>
            <div>
                <h6 class="font-weight-bold mb-1" style="font-size: 16px;">Alhamdulillah, Sukses!</h6>
                <span style="font-size: 14px; font-weight: normal;"><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('success')) ?></span>
            </div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <style>
            @keyframes slideDown {
                from { transform: translateY(-20px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }
        </style>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger shadow-sm mb-3" style="border-radius: 12px;">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('error')) ?>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="m-0 font-weight-bold text-success"><i class="fas fa-mosque me-2"></i> Input Rapor Madin</h3>
            <div class="text-muted small">Santri: <strong><?= Html::encode($model->nama_lengkap) ?></strong> (NIS: <?= Html::encode($model->nis) ?>)</div>
        </div>
        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Kelas', ['/sesi-absensi/portal-guru'], ['class' => 'btn btn-light border shadow-sm font-weight-bold px-3']) ?>
    </div>

    <!-- Selector Periode Tahun Ajaran & Semester (Riwayat Historis) -->
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
        <div class="card-body py-3">
            <form method="get" action="<?= Url::to(['rapor-madin']) ?>" class="row g-2 align-items-end">
                <input type="hidden" name="id" value="<?= (int)$model->id ?>">
                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1"><i class="fas fa-calendar-alt text-success me-1"></i> Tahun Ajaran</label>
                    <?= Html::dropDownList('tahun_ajaran_id', $tahunAjaranId, $tahunAjaranList, [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Pilih Tahun Ajaran --',
                    ]) ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1"><i class="fas fa-layer-group text-primary me-1"></i> Semester</label>
                    <?= Html::dropDownList('semester', $semester, [
                        NilaiMadinRiwayat::SEMESTER_GANJIL => 'Semester Ganjil',
                        NilaiMadinRiwayat::SEMESTER_GENAP => 'Semester Genap',
                    ], ['class' => 'form-select form-select-sm']) ?>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        <i class="fas fa-sync-alt me-1"></i> Muat Periode
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php $form = ActiveForm::begin(); ?>
    <?= Html::hiddenInput('tahun_ajaran_id', (int)$tahunAjaranId) ?>
    <?= Html::hiddenInput('semester', $semester) ?>

    <!-- Nilai Mata Pelajaran Madin (Tersimpan Historis di nilai_madin_riwayat) -->
    <div class="card card-outline card-primary shadow-sm mb-3" style="border-radius: 12px;">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="card-title font-weight-bold m-0">
                <i class="fas fa-book-open text-primary me-1"></i> Nilai Mata Pelajaran Madin (Semester <?= Html::encode($semester) ?>)
            </h5>
            <span class="badge bg-info text-dark">Skala 0 - 100</span>
        </div>
        <div class="card-body">
            <div class="row g-2">
                <?php foreach ($standardMapels as $mKey => $mLabel): ?>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold mb-1"><?= Html::encode($mLabel) ?></label>
                        <input
                            type="number"
                            name="NilaiMadinRiwayat[<?= Html::encode($mKey) ?>]"
                            value="<?= isset($nilaiMapelValues[$mKey]) && $nilaiMapelValues[$mKey] !== null ? Html::encode($nilaiMapelValues[$mKey]) : '' ?>"
                            min="0"
                            max="100"
                            step="1"
                            class="form-control form-control-sm"
                            placeholder="0 - 100"
                        >
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- KOLOM KIRI: ABSENSI & JAMAAH -->
        <div class="col-md-6">
            <!-- Absensi -->
            <div class="card card-outline card-warning shadow-sm mb-3" style="border-radius: 12px;">
                <div class="card-header bg-white"><h5 class="card-title font-weight-bold m-0"><i class="fas fa-clipboard-list text-warning me-1"></i> Ketidakhadiran Madin</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-4"><?= $form->field($model, 'madin_sakit')->textInput(['placeholder' => 'Misal: 2'])->label('Sakit') ?></div>
                        <div class="col-4"><?= $form->field($model, 'madin_izin')->textInput(['placeholder' => 'Misal: 1'])->label('Izin') ?></div>
                        <div class="col-4"><?= $form->field($model, 'madin_alpha')->textInput(['placeholder' => 'Misal: 0'])->label('Alpha') ?></div>
                    </div>
                </div>
            </div>

            <!-- Jamaah -->
            <div class="card card-outline card-info shadow-sm mb-3" style="border-radius: 12px;">
                <div class="card-header bg-white"><h5 class="card-title font-weight-bold m-0"><i class="fas fa-users text-info me-1"></i> Penilaian Jamaah Harian</h5></div>
                <div class="card-body">
                    <?= $form->field($model, 'nilai_jamaah')->dropDownList([
                        'A' => 'A (Sangat Baik)', 'B' => 'B (Baik)', 'C' => 'C (Cukup)', 'D' => 'D (Kurang)'
                    ], ['prompt' => '-- Pilih Nilai --'])->label('Nilai Huruf') ?>

                    <?= $form->field($model, 'ket_jamaah')->textarea(['rows' => 2, 'placeholder' => 'Keterangan keaktifan jamaah...'])->label('Keterangan') ?>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: KEPRIBADIAN & CATATAN -->
        <div class="col-md-6">
            <div class="card card-outline card-success shadow-sm mb-3" style="border-radius: 12px;">
                <div class="card-header bg-white"><h5 class="card-title font-weight-bold m-0"><i class="fas fa-star text-success me-1"></i> Kepribadian</h5></div>
                <div class="card-body">
                    <?php $opsiSikap = ['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D']; ?>
                    <div class="row">
                        <div class="col-6"><?= $form->field($model, 'madin_adab')->dropDownList($opsiSikap, ['prompt' => '-'])->label('Adab') ?></div>
                        <div class="col-6"><?= $form->field($model, 'madin_disiplin')->dropDownList($opsiSikap, ['prompt' => '-'])->label('Disiplin') ?></div>
                        <div class="col-6"><?= $form->field($model, 'madin_rapi')->dropDownList($opsiSikap, ['prompt' => '-'])->label('Kerapian') ?></div>
                        <div class="col-6"><?= $form->field($model, 'madin_bersih')->dropDownList($opsiSikap, ['prompt' => '-'])->label('Kebersihan') ?></div>
                    </div>
                </div>
            </div>

            <div class="card card-outline card-primary shadow-sm mb-3" style="border-radius: 12px;">
                <div class="card-header bg-white"><h5 class="card-title font-weight-bold m-0"><i class="fas fa-comment-dots text-primary me-1"></i> Catatan Wali Kelas Madin</h5></div>
                <div class="card-body">
                    <?= $form->field($model, 'madin_catatan')->textarea(['rows' => 3, 'placeholder' => 'Tulis catatan atau pesan untuk santri/wali murid...'])->label(false) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card-footer bg-white text-end border-top mt-2 py-3" style="border-radius: 12px;">
        <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Data Madin', ['class' => 'btn btn-success font-weight-bold px-5 py-2 shadow-sm transition-hover']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
