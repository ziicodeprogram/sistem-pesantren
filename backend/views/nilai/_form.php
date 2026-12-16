<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\Pengampu;
use common\models\Santri;

/** @var yii\web\View $this */
/** @var common\models\Nilai $model */
/** @var yii\widgets\ActiveForm $form */

// =========================================================
// LOGIKA DROPDOWN PINTAR BERDASARKAN HAK AKSES
// =========================================================
$user = Yii::$app->user->identity;

if ($user->role == 1) {
    // Jika Superadmin
    $dataPengampu = ArrayHelper::map(Pengampu::find()->all(), 'id', function($m) {
        $unit = $m->unit ? $m->unit->nama_unit : '-';
        $mapel = $m->mataPelajaran ? $m->mataPelajaran->nama_mapel : '-';
        $kelas = $m->kelas ? $m->kelas->nama_kelas : '-';
        return "[$unit] $mapel - Kelas $kelas";
    });
    $dataSantri = ArrayHelper::map(Santri::find()->where(['status_aktif' => 1])->all(), 'id', function($m) {
        $unit = $m->unit ? $m->unit->nama_unit : '-';
        return "[$unit] " . $m->nama_lengkap . " (" . $m->nis . ")";
    });
} else {
    // Jika Admin Unit
    $dataPengampu = ArrayHelper::map(Pengampu::find()->where(['unit_id' => $user->unit_id])->all(), 'id', function($m) {
        $mapel = $m->mataPelajaran ? $m->mataPelajaran->nama_mapel : '-';
        $kelas = $m->kelas ? $m->kelas->nama_kelas : '-';
        $guru = $m->guru ? $m->guru->nama_lengkap : '-';
        return "$mapel | Kelas: $kelas | Guru: $guru";
    });
    $dataSantri = ArrayHelper::map(Santri::find()->where(['unit_id' => $user->unit_id, 'status_aktif' => 1])->all(), 'id', function($m) {
        return $m->nama_lengkap . " (" . $m->nis . ")";
    });
}
?>

<div class="nilai-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->errorSummary($model, ['class' => 'alert alert-danger']); ?>

    <div class="row">
        <div class="col-md-6">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title">Data Akademik</h3></div>
                <div class="card-body">
                    <?= $form->field($model, 'pengampu_id')->dropDownList(
                        $dataPengampu, 
                        ['prompt' => 'Pilih Jadwal / Mata Pelajaran...']
                    )->label('Jadwal & Mata Pelajaran') ?>

                    <?= $form->field($model, 'santri_id')->dropDownList(
                        $dataSantri, 
                        ['prompt' => 'Pilih Santri...']
                    )->label('Nama Santri') ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card card-outline card-success">
                <div class="card-header"><h3 class="card-title">Input Komponen Nilai</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-4">
                            <?= $form->field($model, 'nilai_tugas')->textInput([
                                'type' => 'number', 'step' => '0.01', 'max' => 100, 'min' => 0
                            ]) ?>
                        </div>
                        <div class="col-4">
                            <?= $form->field($model, 'nilai_uts')->textInput([
                                'type' => 'number', 'step' => '0.01', 'max' => 100, 'min' => 0
                            ]) ?>
                        </div>
                        <div class="col-4">
                            <?= $form->field($model, 'nilai_uas')->textInput([
                                'type' => 'number', 'step' => '0.01', 'max' => 100, 'min' => 0
                            ]) ?>
                        </div>
                    </div>
                    
                    <?= $form->field($model, 'keterangan')->textarea(['rows' => 3, 'placeholder' => 'Tambahkan catatan evaluasi untuk santri ini (opsional)...']) ?>
                    
                    <p class="text-muted mt-2"><small><i>* Nilai Akhir dan Grade akan dihitung otomatis oleh sistem setelah Anda menekan tombol Save.</i></small></p>
                </div>
            </div>
        </div>
    </div>

    <div class="form-group mt-3 text-right">
        <?= Html::submitButton('<i class="fas fa-save"></i> Simpan Nilai', ['class' => 'btn btn-success btn-lg']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>