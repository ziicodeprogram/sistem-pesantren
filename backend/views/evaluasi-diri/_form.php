<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\Guru;
use common\models\TahunAkademik;

/** @var yii\web\View $this */
/** @var common\models\EvaluasiDiri $model */
/** @var yii\widgets\ActiveForm $form */

// =========================================================
// LOGIKA DROPDOWN PINTAR BERDASARKAN HAK AKSES
// =========================================================
$user = Yii::$app->user->identity;

if ($user->role == 1) {
    // Jika Superadmin
    $dataGuru = ArrayHelper::map(Guru::find()->where(['status_aktif' => 1])->all(), 'id', function($m) {
        $unit = $m->unit ? $m->unit->nama_unit : '-';
        return "[$unit] " . $m->nama_lengkap;
    });
    $dataTahun = ArrayHelper::map(TahunAkademik::find()->all(), 'id', function($m) {
        $unit = $m->unit ? $m->unit->nama_unit : '-';
        return $m->nama_tahun . " [$unit]";
    });
} else {
    // Jika Admin Unit
    $dataGuru = ArrayHelper::map(Guru::find()->where(['unit_id' => $user->unit_id, 'status_aktif' => 1])->all(), 'id', 'nama_lengkap');
    $dataTahun = ArrayHelper::map(TahunAkademik::find()->where(['unit_id' => $user->unit_id])->all(), 'id', 'nama_tahun');
}
?>

<div class="evaluasi-diri-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->errorSummary($model, ['class' => 'alert alert-danger']); ?>

    <div class="row">
        <div class="col-md-5">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title">Target Evaluasi</h3></div>
                <div class="card-body">
                    <?= $form->field($model, 'guru_id')->dropDownList(
                        $dataGuru, 
                        ['prompt' => 'Pilih Guru yang dievaluasi...']
                    ) ?>

                    <?= $form->field($model, 'tahun_akademik_id')->dropDownList(
                        $dataTahun, 
                        ['prompt' => 'Pilih Tahun Akademik...']
                    ) ?>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card card-outline card-warning">
                <div class="card-header"><h3 class="card-title">Komponen Penilaian Kinerja (Skala 0-100)</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'nilai_pedagogik')->textInput(['type' => 'number', 'min' => 0, 'max' => 100])->label('Kompetensi Pedagogik') ?>
                            <?= $form->field($model, 'nilai_profesional')->textInput(['type' => 'number', 'min' => 0, 'max' => 100])->label('Kompetensi Profesional') ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'nilai_kepribadian')->textInput(['type' => 'number', 'min' => 0, 'max' => 100])->label('Kompetensi Kepribadian') ?>
                            <?= $form->field($model, 'nilai_sosial')->textInput(['type' => 'number', 'min' => 0, 'max' => 100])->label('Kompetensi Sosial') ?>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <?= $form->field($model, 'catatan')->textarea(['rows' => 3, 'placeholder' => 'Tambahkan catatan evaluasi atau rekomendasi tindak lanjut...']) ?>
                    
                    <p class="text-muted mt-2"><small><i>* Nilai Rata-rata akan dihitung otomatis oleh sistem.</i></small></p>
                </div>
            </div>
        </div>
    </div>

    <div class="form-group mt-3 text-right">
        <?= Html::submitButton('<i class="fas fa-save"></i> Simpan Evaluasi', ['class' => 'btn btn-success btn-lg']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>