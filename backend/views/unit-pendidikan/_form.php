<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\UnitPendidikan */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="unit-pendidikan-form">

    <?php $form = ActiveForm::begin(['id' => 'form-unit-pendidikan']); ?>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-edit mr-1"></i> Formulir Data Unit Pendidikan
            </h3>
        </div>
        
        <div class="card-body">
            <div class="row">
                <div class="col-md-8 identity-instansi">
                    <?= $form->field($model, 'nama_unit')->textInput([
                        'maxlength' => true, 
                        'placeholder' => 'Contoh: Madrasah Aliyah (MA), Madrasah Tsanawiyah (MTs)'
                    ])->label('Nama Unit Pendidikan / Tingkatan') ?>
                </div>
                
                <div class="col-md-4 align-self-center mt-3 mt-md-0">
                    <div class="alert alert-light border text-muted m-0" style="font-size: 13px;">
                        <i class="fas fa-info-circle text-info mr-1"></i> <strong>Sistem Multi-Tenancy:</strong><br>
                        Unit baru yang didaftarkan di sini akan langsung mengenali hak akses akun admin unit yang ditugaskan nantinya.
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer bg-white text-right py-3 border-top">
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Unit', ['class' => 'btn btn-primary btn-sm font-weight-bold px-4 shadow-sm']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<style>
    .form-group label { font-weight: 600; color: #495057; font-size: 14px; }
    .form-control { border-radius: 4px; font-size: 15px; padding: 10px 12px; height: auto; }
    .form-control:focus { border-color: #007bff; box-shadow: none; }
</style>