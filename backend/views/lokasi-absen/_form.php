<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
?>

<div class="lokasi-absen-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="card border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
        <div class="card-header bg-white py-3 border-bottom-0">
            <h5 class="font-weight-bold m-0 text-primary"><i class="fas fa-map-marker-alt mr-2"></i> Form Titik Lokasi</h5>
        </div>
        <div class="card-body bg-light p-4">
            <div class="row">
                <div class="col-md-12 mb-2">
                    <?= $form->field($model, 'nama_lokasi')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: Komplek 1 (Pusat)', 'class' => 'form-control form-control-lg', 'style' => 'border-radius: 10px;'])->label('Nama Area / Komplek') ?>
                </div>
                <div class="col-md-6 mb-2">
                    <?= $form->field($model, 'latitude')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: -7.453780', 'class' => 'form-control', 'style' => 'border-radius: 10px;']) ?>
                </div>
                <div class="col-md-6 mb-2">
                    <?= $form->field($model, 'longitude')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: 110.310923', 'class' => 'form-control', 'style' => 'border-radius: 10px;']) ?>
                </div>
                <div class="col-md-12 mt-3">
                    <div class="alert alert-info shadow-sm" style="border-radius: 10px;">
                        <i class="fas fa-info-circle mr-1"></i> <b>Radius Meter:</b> Adalah jarak maksimal toleransi guru bisa absen dari titik tengah kordinat di atas. 
                        Untuk area luas, masukkan angka 200 atau 300. Untuk area sempit, masukkan 50.
                    </div>
                    <?= $form->field($model, 'radius_meter')->textInput(['type' => 'number', 'placeholder' => 'Contoh: 300', 'class' => 'form-control form-control-lg text-success font-weight-bold', 'style' => 'border-radius: 10px; max-width: 200px;'])->label('Jarak Radius (Dalam Meter)') ?>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white text-right py-3">
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali', ['index'], ['class' => 'btn btn-secondary font-weight-bold rounded-pill px-4 mr-2 shadow-sm']) ?>
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Lokasi', ['class' => 'btn btn-primary font-weight-bold rounded-pill px-5 shadow-sm']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>