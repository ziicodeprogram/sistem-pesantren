<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = 'Catatan Madin: ' . $model->nama_lengkap;
?>
<div class="card card-outline card-success shadow-sm">
    <div class="card-header"><h3 class="card-title font-weight-bold">Form Catatan Madin</h3></div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        
        <!-- PASTIKAN KOLOM 'catatan_madin' SUDAH ADA DI TABEL SANTRI -->
        <?= $form->field($model, 'catatan_madin')->textarea(['rows' => 5])->label('Pesan & Evaluasi Madin') ?>

        <div class="form-group mt-4 text-right">
            <?= Html::a('Batal', ['portal-guru'], ['class' => 'btn btn-default mr-2']) ?>
            <?= Html::submitButton('Simpan Catatan', ['class' => 'btn btn-success']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>