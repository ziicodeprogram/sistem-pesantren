<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;

/* @var $this yii\web\View */
/* @var $model common\models\TahunAkademik */
/* @var $form yii\widgets\ActiveForm */

// =========================================================
// 1. SENSOR JABATAN (ROLE DETECTOR)
// =========================================================
$user = Yii::$app->user->identity;
$isSuperadmin = ($user->role == 1);
?>

<div class="tahun-akademik-form">

    <?php $form = ActiveForm::begin(['id' => 'form-tahun-akademik']); ?>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-edit mr-1"></i> Formulir Periode Akademik
            </h3>
        </div>
        
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    
                    <?php if ($isSuperadmin): ?>
                        <?= $form->field($model, 'unit_id')->dropDownList(
                            ArrayHelper::map(UnitPendidikan::find()->all(), 'id', 'nama_unit'),
                            ['prompt' => '-- Pilih Unit Pendidikan --']
                        ) ?>
                    <?php else: ?>
                        <div class="form-group">
                            <label class="control-label font-weight-bold">Unit Pendidikan</label>
                            <input type="text" class="form-control" value="<?= Html::encode($user->unit ? $user->unit->nama_unit : 'Otomatis') ?>" disabled>
                            <div class="help-block text-muted" style="font-size:12px; margin-top:5px;">
                                <i class="fas fa-lock"></i> Terkunci sesuai hak akses Anda.
                            </div>
                        </div>
                    <?php endif; ?>

                    <?= $form->field($model, 'nama_tahun')->textInput([
                        'maxlength' => true, 
                        'placeholder' => 'Contoh: 2026/2027'
                    ])->label('Tahun Ajaran') ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'semester')->dropDownList([
                        'Ganjil' => 'Ganjil',
                        'Genap' => 'Genap'
                    ], ['prompt' => '-- Pilih Semester --']) ?>

                    <?= $form->field($model, 'status_aktif')->dropDownList([
                        1 => 'Aktif',
                        0 => 'Non-Aktif'
                    ]) ?>
                    
                    <div class="alert alert-light border text-muted mt-4" style="font-size: 13px;">
                        <i class="fas fa-info-circle text-info mr-1"></i> <strong>Pemberitahuan Sistem:</strong><br>
                        Mengaktifkan tahun ajaran baru secara otomatis akan menggeser periode aktif operasional pada modul kelas, jadwal pelajaran, dan absensi scanner.
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer bg-white text-right py-3 border-top">
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Periode', ['class' => 'btn btn-primary btn-sm font-weight-bold px-4 shadow-sm']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<style>
    .form-group label { font-weight: 600; color: #495057; font-size: 14px; }
    .form-control { border-radius: 4px; font-size: 14px; }
    .form-control:focus { border-color: #007bff; box-shadow: none; }
</style>