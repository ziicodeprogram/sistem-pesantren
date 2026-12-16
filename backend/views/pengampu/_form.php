<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;

// PASTIKAN KEEMPAT MODEL INI DIPANGGIL AGAR TIDAK EROR
use common\models\UnitPendidikan;
use common\models\TahunAkademik;
use common\models\Guru;
use common\models\Kelas;
use common\models\MataPelajaran;

/* @var $this yii\web\View */
/* @var $model common\models\Jadwal */ // (Atau sesuaikan dengan nama model Kang Mas)
/* @var $form yii\widgets\ActiveForm */

// ========================================================
// SENSOR MULTI-TENANCY KANG MAS SATRIO
// ========================================================
$user = Yii::$app->user->identity;
$isSuperadmin = ($user->role == 1);
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : (isset($user->unit_id) ? $user->unit_id : null);


// ========================================================
// 1. DATA TAHUN AKADEMIK ($qTahun)
// ========================================================
$qTahun = TahunAkademik::find();
if (!$isSuperadmin && $userUnitId !== null) {
    $qTahun->where([
        'or',
        ['unit_id' => $userUnitId],
        ['is', 'unit_id', new \yii\db\Expression('NULL')]
    ]);
}
$dataTahun = ArrayHelper::map($qTahun->all(), 'id', function($m) {
    return $m->nama_tahun . ' - Sem. ' . $m->semester;
});


// ========================================================
// 2. DATA GURU LINTAS UNIT ($qGuru) - NAMA VARIABEL SUDAH DIPERBAIKI
// ========================================================
$qGuru = Guru::find()
    ->leftJoin('guru_unit', 'guru_unit.guru_id = guru.id')
    ->where(['guru.status_aktif' => 1])
    ->distinct(); 

if (!$isSuperadmin && $userUnitId !== null) {
    $qGuru->andWhere([
        'or',
        ['guru.unit_id' => $userUnitId],
        ['guru_unit.unit_id' => $userUnitId]
    ]);
}

$dataGuru = ArrayHelper::map($qGuru->all(), 'id', function($guru) {
    $namaHomebase = $guru->unit ? $guru->unit->nama_unit : 'Homebase Belum Diset';
    return $guru->nama_lengkap . ' (' . $namaHomebase . ')';
});


// ========================================================
// 3. DATA KELAS ($qKelas) - OBAT EROR BARUSAN
// ========================================================
$qKelas = Kelas::find();
if (!$isSuperadmin && $userUnitId !== null) {
    // Tampilkan hanya kelas milik unit admin yang sedang login
    $qKelas->where(['unit_id' => $userUnitId]);
}
$dataKelas = ArrayHelper::map($qKelas->all(), 'id', 'nama_kelas');


// ========================================================
// 4. DATA MATA PELAJARAN ($qMapel) - JAGA-JAGA AGAR TIDAK EROR LAGI
// ========================================================
$qMapel = MataPelajaran::find()->where(['status_aktif' => 1]);
if (!$isSuperadmin && $userUnitId !== null) {
    // Tampilkan mapel milik unit ini atau mapel global (NULL)
    $qMapel->andWhere([
        'or',
        ['unit_id' => $userUnitId],
        ['is', 'unit_id', new \yii\db\Expression('NULL')]
    ]);
}
$dataMapel = ArrayHelper::map($qMapel->all(), 'id', 'nama_mapel');

// ========================================================
?>
<div class="pengampu-form">

    <?php $form = ActiveForm::begin(['id' => 'form-pengampu']); ?>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-edit mr-1"></i> Formulir Jadwal Pengampu
            </h3>
        </div>
        
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="text-muted font-weight-bold mb-3 border-bottom pb-2">Target Akademik</h5>
                    
                    <?php if ($userUnitId === null): ?>
                        <?= $form->field($model, 'unit_id')->dropDownList(
                            ArrayHelper::map(UnitPendidikan::find()->all(), 'id', 'nama_unit'),
                            ['prompt' => '-- Pilih Unit Pendidikan --']
                        ) ?>
                    <?php endif; ?>

                    <?= $form->field($model, 'tahun_akademik_id')->dropDownList(
                        ArrayHelper::map($qTahun->all(), 'id', function($m) { return $m->nama_tahun . ' (' . $m->semester . ')'; }),
                        ['prompt' => '-- Pilih Tahun Akademik --']
                    ) ?>

                    <?= $form->field($model, 'kelas_id')->dropDownList(
                        ArrayHelper::map($qKelas->all(), 'id', 'nama_kelas'),
                        ['prompt' => '-- Pilih Kelas / Rombel --']
                    ) ?>
                </div>

                <div class="col-md-6">
                    <h5 class="text-muted font-weight-bold mb-3 border-bottom pb-2">Detail Pengampu & Waktu</h5>
                    
                    <?= $form->field($model, 'mata_pelajaran_id')->dropDownList(
                        ArrayHelper::map($qMapel->all(), 'id', 'nama_mapel'),
                        ['prompt' => '-- Pilih Mata Pelajaran --']
                    ) ?>

                    <?= $form->field($model, 'guru_id')->dropDownList(
                        ArrayHelper::map($qGuru->all(), 'id', 'nama_lengkap'),
                        ['prompt' => '-- Pilih Guru Pengampu --']
                    ) ?>

                    <div class="row">
                        <div class="col-md-4">
                            <?= $form->field($model, 'hari')->dropDownList([
                                'Senin' => 'Senin', 'Selasa' => 'Selasa', 'Rabu' => 'Rabu', 
                                'Kamis' => 'Kamis', 'Jumat' => 'Jumat', 'Sabtu' => 'Sabtu', 'Minggu' => 'Minggu'
                            ], ['prompt' => '- Hari -']) ?>
                        </div>
                        <div class="col-md-4">
                            <?= $form->field($model, 'waktu_mulai')->textInput(['type' => 'time']) ?>
                        </div>
                        <div class="col-md-4">
                            <?= $form->field($model, 'waktu_selesai')->textInput(['type' => 'time']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer bg-white text-right py-3 border-top">
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Jadwal', ['class' => 'btn btn-primary btn-sm font-weight-bold px-4 shadow-sm']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<style>
    .form-group label { font-weight: 600; color: #495057; font-size: 14px; }
    .form-control { border-radius: 4px; font-size: 14px; }
    .form-control:focus { border-color: #007bff; box-shadow: none; }
</style>