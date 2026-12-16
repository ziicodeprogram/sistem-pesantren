<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\Dapur;

/** @var yii\web\View $this */
/** @var common\models\Dapur $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="dapur-form">
    <?php $form = ActiveForm::begin([
        'options' => ['class' => 'needs-validation'],
    ]); ?>

    <div class="row g-3">
        <!-- Nama Dapur -->
        <div class="col-12 col-md-8">
            <?= $form->field($model, 'nama_dapur')->textInput([
                'maxlength' => true,
                'placeholder' => 'Contoh: Dapur Putra Utama, Dapur Putri Gedung B',
                'class' => 'form-control rounded-3',
            ]) ?>
        </div>

        <!-- Kode Dapur -->
        <div class="col-12 col-md-4">
            <?= $form->field($model, 'kode_dapur')->textInput([
                'maxlength' => true,
                'placeholder' => 'Contoh: DPR-PUTRA, DPR-PUTRI',
                'class' => 'form-control rounded-3 text-uppercase font-monospace',
            ]) ?>
        </div>

        <!-- Lokasi -->
        <div class="col-12 col-md-6">
            <?= $form->field($model, 'lokasi')->textInput([
                'maxlength' => true,
                'placeholder' => 'Contoh: Gedung Asrama Utama Lantai 1',
                'class' => 'form-control rounded-3',
            ]) ?>
        </div>

        <!-- Kapasitas Porsi -->
        <div class="col-12 col-md-6">
            <?= $form->field($model, 'kapasitas_porsi')->textInput([
                'type' => 'number',
                'min' => 0,
                'placeholder' => 'Daya tampung / jatah masak (porsi)',
                'class' => 'form-control rounded-3',
            ])->hint('Perkiraan jumlah santri maksimal yang dapat dilayani per sesi makan.') ?>
        </div>

        <!-- Penanggung Jawab -->
        <div class="col-12 col-md-6">
            <?= $form->field($model, 'penanggung_jawab')->textInput([
                'maxlength' => true,
                'placeholder' => 'Nama Kepala Dapur / Koki Utama',
                'class' => 'form-control rounded-3',
            ]) ?>
        </div>

        <!-- Kontak / Telepon -->
        <div class="col-12 col-md-6">
            <?= $form->field($model, 'telepon')->textInput([
                'maxlength' => true,
                'placeholder' => 'Nomor WhatsApp / HP Kepala Dapur',
                'class' => 'form-control rounded-3',
            ]) ?>
        </div>

        <!-- Target Komplek Default -->
        <div class="col-12 col-md-6">
            <?= $form->field($model, 'komplek_santri')->textInput([
                'maxlength' => true,
                'placeholder' => 'Contoh: Santri Putra, Santri Putri',
                'class' => 'form-control rounded-3',
            ])->hint('Target santri utama yang ditugaskan makan di dapur ini.') ?>
        </div>

        <!-- Status Aktif -->
        <div class="col-12 col-md-6">
            <?= $form->field($model, 'status_aktif')->dropDownList([
                Dapur::STATUS_AKTIF => 'Aktif (Beroperasi)',
                Dapur::STATUS_NONAKTIF => 'Nonaktif (Tutup / Renovasi)',
            ], ['class' => 'form-select rounded-3']) ?>
        </div>

        <!-- Keterangan Tambahan -->
        <div class="col-12">
            <?= $form->field($model, 'keterangan')->textarea([
                'rows' => 3,
                'placeholder' => 'Catatan operasional, menu khusus, atau petunjuk pengambilan makan santri...',
                'class' => 'form-control rounded-3',
            ]) ?>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
        <?= Html::a('<i class="fas fa-times me-1"></i> Batal', ['index'], [
            'class' => 'btn btn-outline-secondary rounded-pill px-4'
        ]) ?>
        <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Data Dapur', [
            'class' => 'btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm'
        ]) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
