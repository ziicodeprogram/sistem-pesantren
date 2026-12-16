<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\Santri;

/** @var yii\web\View $this */
/** @var common\models\Kamar $model */
/** @var yii\widgets\ActiveForm $form */

$komplekOptions = Santri::getKomplekOptions();
if (!empty($model->gedung_komplek) && !isset($komplekOptions[$model->gedung_komplek])) {
    $komplekOptions[$model->gedung_komplek] = $model->gedung_komplek;
}
?>

<div class="kamar-form card shadow-sm border-0" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <h5 class="fw-bold text-dark mb-0">
            <i class="fas fa-bed text-success me-2"></i>Formulir Data Kamar Asrama
        </h5>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
            <i class="fas fa-hotel me-1"></i> Asrama & Pemukiman Santri
        </span>
    </div>
    <div class="card-body p-4">
        <?php $form = ActiveForm::begin(['id' => 'form-kamar']); ?>

        <div class="row g-4">
            <!-- Informasi Kamar -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-primary text-white px-2 py-1 mb-2">Langkah 1: Identitas & Lokasi Kamar</span>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'nama_kamar')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Contoh: Kamar Al-Ghazali 01 / Kamar Fatimah 03',
                                'class' => 'form-control form-control-lg fw-bold',
                                'autofocus' => true
                            ])->label('Nama / Nomor Kamar <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'gedung_komplek')->dropDownList(
                                $komplekOptions,
                                [
                                    'prompt' => '-- Pilih Komplek --',
                                    'class' => 'form-select form-select-lg fw-semibold',
                                ]
                            )->label('Komplek Asrama <span class="text-danger">*</span>') ?>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <?= $form->field($model, 'jenis_kelamin')->dropDownList([
                                'L' => '👨 Putra (Ikhwan)',
                                'P' => '🧕 Putri (Akhwat)',
                            ], ['class' => 'form-select form-select-lg']) ?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'lantai')->textInput([
                                'placeholder' => 'Contoh: Lantai 1 / Blok Timur',
                                'class' => 'form-control form-control-lg'
                            ]) ?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'kapasitas')->input('number', [
                                'min' => 1,
                                'class' => 'form-control form-control-lg fw-bold text-primary',
                                'id' => 'input-kapasitas'
                            ])->label('Kapasitas Ranjang (Santri) <span class="text-danger">*</span>') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Wali Kamar & Fasilitas -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-secondary text-white px-2 py-1 mb-2">Langkah 2: Pembina & Fasilitas Kamar</span>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'wali_kamar')->textInput([
                                'placeholder' => 'Nama Ustadz / Pembina / Pengasuh Kamar...',
                                'class' => 'form-control form-control-lg'
                            ])->label('Wali Kamar / Pembina Asrama') ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'status_aktif')->dropDownList([
                                1 => '✅ Aktif (Dapat Dihuni Santri)',
                                0 => '⛔ Nonaktif (Sedang Renovasi / Tidak Digunakan)'
                            ], ['class' => 'form-select form-select-lg']) ?>
                        </div>

                        <div class="col-12">
                            <?= $form->field($model, 'keterangan')->textarea([
                                'rows' => 3,
                                'placeholder' => 'Catatan fasilitas kamar (misal: 5 ranjang tingkat, kamar mandi dalam, lemari masing-masing santri, kipas angin)...',
                                'class' => 'form-control'
                            ])->label('Fasilitas & Catatan Kamar (Opsional)') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar Kamar', ['index'], [
                'class' => 'btn btn-outline-secondary px-4'
            ]) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Data Kamar', [
                'class' => 'btn btn-success btn-lg px-4 shadow-sm fw-bold'
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
