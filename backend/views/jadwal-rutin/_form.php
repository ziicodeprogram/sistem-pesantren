<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\JadwalRutin $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="jadwal-rutin-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><b>Pengaturan Jadwal Autopilot</b></h3>
        </div>
        <div class="card-body">
            <div class="row">
                <!-- KOLOM KIRI: INFO KEGIATAN -->
                <div class="col-md-6">
                    <?= $form->field($model, 'nama_kegiatan')->textInput([
                        'maxlength' => true, 
                        'placeholder' => 'Contoh: Makan Pagi, Ngaji Kitab Kuning, Salat Magrib'
                    ]) ?>

                    <?= $form->field($model, 'kategori')->dropDownList([
                        'Makan' => 'Makan (Kantin / Dapur)',
                        'Ngaji' => 'Ngaji / Kajian',
                        'Jamaah' => 'Salat Jamaah',
                    ], ['prompt' => '-- Pilih Kategori Kegiatan --']) ?>

                    <?= $form->field($model, 'komplek_target')->dropDownList([
                        '1' => 'Khusus Komplek 1',
                        '2' => 'Khusus Komplek 2',
                    ], [
                        'prompt' => 'Semua Komplek (Kegiatan Gabungan)'
                    ])->hint('Kosongkan jika kegiatan ini diikuti oleh semua santri dari berbagai komplek.') ?>
                </div>

                <!-- KOLOM KANAN: PENGATURAN JAM -->
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-6">
                            <?= $form->field($model, 'jam_mulai')->textInput(['type' => 'time']) ?>
                        </div>
                        <div class="col-6">
                            <?= $form->field($model, 'jam_selesai')->textInput(['type' => 'time']) ?>
                        </div>
                    </div>

                    <?= $form->field($model, 'status_aktif')->dropDownList([
                        1 => 'Aktif (Mesin akan mendeteksi jadwal ini)',
                        0 => 'Non-Aktif / Libur Sementara',
                    ]) ?>
                </div>
            </div>
        </div>
        <div class="card-footer text-right">
            <?= Html::a('<i class="fas fa-arrow-left"></i> Batal', ['index'], ['class' => 'btn btn-default mr-2']) ?>
            <?= Html::submitButton('<i class="fas fa-save"></i> Simpan Jadwal', ['class' => 'btn btn-success']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>