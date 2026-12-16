<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\TingkatanQuran;

/** @var yii\web\View $this */
/** @var common\models\TingkatanQuran $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="tingkatan-quran-form card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white py-3.5 px-4 border-bottom d-flex align-items-center justify-content-between">
        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
            <i class="fas fa-quran text-success"></i>
            <span>Formulir Master Tingkatan Al-Qur'an</span>
        </h5>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill fw-semibold">
            Kurikulum Al-Qur'an & Tahfidz
        </span>
    </div>

    <div class="card-body p-4">
        <?php $form = ActiveForm::begin(['id' => 'form-tingkatan-quran']); ?>

        <div class="row g-4">
            <div class="col-md-6">
                <?= $form->field($model, 'nama_tingkatan')->textInput([
                    'maxlength' => true,
                    'placeholder' => 'Contoh: Alquran, Jet Tempur, Persiapan, Tahfidz (1 - 10)',
                    'class' => 'form-control form-control-lg fw-bold',
                    'autofocus' => true
                ])->label('Nama Tingkatan / Jenjang <span class="text-danger">*</span>') ?>
            </div>

            <div class="col-md-3">
                <?= $form->field($model, 'kategori')->dropDownList(
                    TingkatanQuran::getKategoriList(),
                    ['class' => 'form-select form-select-lg fw-semibold']
                )->label('Kategori / Jalur') ?>
            </div>

            <div class="col-md-3">
                <?= $form->field($model, 'urutan')->input('number', [
                    'class' => 'form-control form-control-lg fw-bold',
                    'placeholder' => '1, 2, 3...'
                ])->label('Nomor Urut Jenjang <span class="text-danger">*</span>') ?>
            </div>

            <div class="col-md-8">
                <?= $form->field($model, 'deskripsi')->textarea([
                    'rows' => 3,
                    'class' => 'form-control',
                    'placeholder' => 'Jelaskan kriteria, target materi atau capaian minimal santri di tingkatan ini...'
                ])->label('Deskripsi & Target Capaian (Opsional)') ?>
            </div>

            <div class="col-md-4">
                <?= $form->field($model, 'status_aktif')->dropDownList([
                    TingkatanQuran::STATUS_AKTIF => '✅ Aktif (Tampil di Form Santri)',
                    TingkatanQuran::STATUS_NONAKTIF => '⛔ Nonaktif (Disembunyikan)',
                ], ['class' => 'form-select form-select-lg fw-semibold'])->label('Status Aktif') ?>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
            <?= Html::a('&larr; Kembali ke Daftar', ['index'], ['class' => 'btn btn-outline-secondary fw-semibold px-4']) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1.5"></i> Simpan Tingkatan', [
                'class' => 'btn btn-success fw-bold px-4 shadow-sm'
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
