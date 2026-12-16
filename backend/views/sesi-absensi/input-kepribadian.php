<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = 'Input Kepribadian: ' . $model->nama_lengkap;
$this->params['breadcrumbs'][] = ['label' => 'Portal Guru', 'url' => ['portal-guru']];
$this->params['breadcrumbs'][] = 'Input Kepribadian';

$pilihanNilai = ['A' => 'A (Sangat Baik)', 'B' => 'B (Baik)', 'C' => 'C (Cukup)', 'D' => 'D (Kurang)', '-' => '- (Belum Dinilai)'];
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <div class="card card-outline card-success shadow-sm">
            <div class="card-header"><h3 class="card-title font-weight-bold">Form Penilaian Kepribadian & Jamaah</h3></div>
            <div class="card-body">
                <?php $form = ActiveForm::begin(); ?>
                
                <h5 class="border-bottom pb-2 mb-3">A. Kepribadian</h5>
                <div class="row">
                    <div class="col-md-6"><?= $form->field($model, 'kepribadian_adab')->dropDownList($pilihanNilai)->label('Adab') ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'kepribadian_disiplin')->dropDownList($pilihanNilai)->label('Kedisiplinan') ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'kepribadian_rapi')->dropDownList($pilihanNilai)->label('Kerapian') ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'kepribadian_bersih')->dropDownList($pilihanNilai)->label('Kebersihan') ?></div>
                </div>

                

                <div class="form-group mt-4 text-right">
                    <?= Html::a('Batal', ['portal-guru'], ['class' => 'btn btn-default shadow-sm mr-2']) ?>
                    <?= Html::submitButton('<i class="fas fa-save"></i> Simpan Penilaian', ['class' => 'btn btn-success font-weight-bold px-4']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>