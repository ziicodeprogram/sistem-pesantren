<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;
use common\models\TahunAkademik;
use common\models\Guru;

/* @var $this yii\web\View */
/* @var $model common\models\Kelas */
/* @var $form yii\widgets\ActiveForm */

// ========================================================
// KUNCI MULTI-TENANCY DROP-DOWN (ANTI-BOCOR ROLE)
// ========================================================
$user = Yii::$app->user->identity;
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : (isset($user->unit_id) ? $user->unit_id : null);

// 1. SUMBAT BOCOR: Filter Tahun Akademik (Hanya milik Unitnya ATAU Global NULL)
$queryTahun = TahunAkademik::find();
if ($userUnitId !== null) {
    $queryTahun->where([
        'or',
        ['unit_id' => $userUnitId],
        ['is', 'unit_id', new \yii\db\Expression('NULL')]
    ]);
}
$dataTahun = ArrayHelper::map($queryTahun->all(), 'id', function($m) {
    return $m->nama_tahun . ' - Sem. ' . $m->semester;
});

// ========================================================
// 2. PERBAIKAN SUMBAT BOCOR: Filter Wali Kelas Lintas Unit
// ========================================================
// Kita gabungkan (join) tabel guru dengan tabel guru_unit 
// agar guru yang mendapat izin mengajar di unit ini juga ikut terbaca.
$queryGuru = Guru::find()
    ->leftJoin('guru_unit', 'guru_unit.guru_id = guru.id')
    ->distinct(); // Mencegah nama ganda muncul di dropdown

if ($userUnitId !== null) {
    $queryGuru->andWhere([
        'or',
        ['guru.unit_id' => $userUnitId],        // Jika unit ini adalah Homebase-nya
        ['guru_unit.unit_id' => $userUnitId]    // ATAU Jika dia diberi Izin Mengajar di unit ini
    ]);
}
// Opsional yang sangat disarankan: Hanya tampilkan guru yang masih aktif
$queryGuru->andWhere(['guru.status_aktif' => 1]);

$dataGuru = ArrayHelper::map($queryGuru->all(), 'id', 'nama_lengkap');
// ========================================================

// 3. PENGAMAN SIMPAN: Suntik unit_id otomatis ke model Kelas agar tidak lolos/eror blank
if ($userUnitId !== null && $model->isNewRecord) {
    $model->unit_id = $userUnitId;
}
// ========================================================
?>

<div class="kelas-form">

    <?php $form = ActiveForm::begin(['id' => 'form-kelas']); ?>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-edit mr-1"></i> Formulir Data Kelas / Rombel
            </h3>
        </div>
        
        <div class="card-body">
            <?= $form->errorSummary($model, [
                'class' => 'alert alert-danger shadow-sm', 
                'header' => '<strong><i class="fas fa-exclamation-triangle mr-1"></i> Gagal Menyimpan! Periksa kembali isian di bawah:</strong>'
            ]) ?>

            <div class="row">
                <div class="col-md-6">
                    <?php 
                    if ($userUnitId === null) {
                        echo $form->field($model, 'unit_id')->dropDownList(
                            ArrayHelper::map(UnitPendidikan::find()->all(), 'id', 'nama_unit'),
                            ['prompt' => '-- Pilih Unit Pendidikan --']
                        );
                    } else {
                        // Memastikan form tetap konsisten secara UI tapi field aslinya disembunyikan
                        echo '<div class="form-group">
                                <label class="control-label font-weight-bold">Unit Pendidikan</label>
                                <input type="text" class="form-control" value="'. ($user->unit ? $user->unit->nama_unit : 'Otomatis') .'" disabled>
                              </div>';
                        echo $form->field($model, 'unit_id')->hiddenInput()->label(false);
                    }
                    ?>

                    <?= $form->field($model, 'tahun_akademik_id')->dropDownList($dataTahun, [
                        'prompt' => '-- Pilih Tahun Akademik --'
                    ]) ?>

                    <?= $form->field($model, 'nama_kelas')->textInput([
                        'maxlength' => true, 
                        'placeholder' => 'Contoh: VII-A, 10 Putra, 1 Ibtida A'
                    ]) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'guru_id')->dropDownList($dataGuru, [
                        'prompt' => '-- Pilih Wali Kelas --'
                    ])->label('Wali Kelas') ?>

                    <?= $form->field($model, 'kapasitas')->textInput([
                        'type' => 'number', 
                        'min' => 1,
                        'placeholder' => 'Default: 30'
                    ]) ?>

                    <div class="alert alert-light border text-muted mt-4" style="font-size: 13px;">
                        <i class="fas fa-shield-alt text-success mr-1"></i> <strong>Sistem Keamanan Terpasang:</strong><br>
                        Pilihan data pada pilihan Tahun Akademik dan Wali Kelas di atas sudah dikunci berlandaskan hak akses multi-tenancy unit masing-masing.
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer bg-white text-right py-3 border-top">
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Data Kelas', ['class' => 'btn btn-primary btn-sm font-weight-bold px-4 shadow-sm']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<style>
    .form-group label {
        font-weight: 600;
        color: #495057;
        font-size: 14px;
    }
    .form-control {
        border-radius: 4px;
        font-size: 14px;
    }
    .form-control:focus {
        border-color: #007bff;
        box-shadow: none;
    }
</style>