<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;

/* @var $this yii\web\View */
/* @var $model common\models\MataPelajaran */
/* @var $form yii\widgets\ActiveForm */

// =========================================================
// 1. SENSOR JABATAN (ROLE DETECTOR)
// =========================================================
$user = Yii::$app->user->identity;
$isSuperadmin = ($user->role == 1);

// Ambil Mapped Unit ID
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : (isset($user->unit_id) ? $user->unit_id : null);
$roleUser = strtolower(trim((string)$user->role));

// Deteksi Admin Madin
$isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $userUnitId == 3));
$isAdminFormal = (!$isSuperadmin && !$isAdminMadin);


// =========================================================
// 2. LOGIKA DROPDOWN KELOMPOK DINAMIS
// =========================================================
$opsiKelompok = [];

if ($isSuperadmin) {
    // Superadmin melihat semua opsi
    $opsiKelompok = [
        'Kelompok A (Nasional)' => 'Kelompok A (Wajib Nasional)',
        'Kelompok B (Kewilayahan)' => 'Kelompok B (Muatan Kewilayahan)',
        'Kelompok C (Peminatan)' => 'Kelompok C (Peminatan/Kejuruan)',
        'Muatan Lokal' => 'Muatan Lokal',
        'Kepesantrenan' => 'Kepesantrenan / Madin'
    ];
} elseif ($isAdminFormal) {
    // Admin MTs/MA fokus ke kurikulum formal
    $opsiKelompok = [
        'Kelompok A (Nasional)' => 'Kelompok A (Wajib Nasional)',
        'Kelompok B (Kewilayahan)' => 'Kelompok B (Muatan Kewilayahan)',
        'Kelompok C (Peminatan)' => 'Kelompok C (Peminatan/Kejuruan)',
        'Muatan Lokal' => 'Muatan Lokal',
    ];
} elseif ($isAdminMadin) {
    // Admin Madin HANYA melihat opsi Kepesantrenan
    $opsiKelompok = [
        'Kepesantrenan' => 'Kepesantrenan / Madin'
    ];
}
// =========================================================
?>

<div class="mata-pelajaran-form">

    <?php $form = ActiveForm::begin(['id' => 'form-mata-pelajaran']); ?>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-edit mr-1"></i> Formulir Data Mata Pelajaran
            </h3>
        </div>
        
        <div class="card-body">
            <div class="row">
                <!-- ================== KOLOM KIRI ================== -->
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

                    <?= $form->field($model, 'kode_mapel')->textInput([
                        'maxlength' => true, 
                        'placeholder' => 'Contoh: MAT-1, BING-A'
                    ])->label('Kode Mapel') ?>

                    <?= $form->field($model, 'nama_mapel')->textInput([
                        'maxlength' => true, 
                        'placeholder' => 'Masukkan nama mata pelajaran'
                    ]) ?>

                    <!-- 🌟 TAMBAHAN: INPUT NAMA KITAB (UNTUK RAPOR MADIN) 🌟 -->
                    <?= $form->field($model, 'nama_kitab')->textInput([
                        'maxlength' => true, 
                        'placeholder' => 'Contoh: Safinatun Najah / سفينة النجاة'
                    ])->label('Nama Kitab / Referensi <small class="text-muted font-weight-normal">(Boleh pakai huruf Arab)</small>') ?>

                </div>

                <!-- ================== KOLOM KANAN ================== -->
                <div class="col-md-6">
                    
                    <?= $form->field($model, 'kelompok')->dropDownList($opsiKelompok, [
                        'prompt' => '-- Pilih Kelompok Mapel --'
                    ]) ?>

                    <!-- 🌟 TAMBAHAN: DROPDOWN KATEGORI (PENENTU POSISI TABEL RAPOR) 🌟 -->
                    <?= $form->field($model, 'kategori')->dropDownList([
                        'Akademik' => 'Akademik Umum',
                        'hafalan' => 'Hafalan / Nadhom',
                        'praktek' => 'Praktek / Praktikum',
                        'quran' => 'Al-Quran / Tajwid',
                        'lain' => 'Lain-lain (Ekstra / Tambahan)'
                    ], [
                        'prompt' => '-- Pilih Kategori Penilaian --'
                    ])->label('Kategori Penilaian <small class="text-muted font-weight-normal">(Penentu posisi tabel di Rapor)</small>') ?>

                    <?= $form->field($model, 'status_aktif')->dropDownList([
                        1 => 'Aktif',
                        0 => 'Non-Aktif'
                    ]) ?>
                    
                    <div class="alert alert-light border text-muted mt-4" style="font-size: 13px;">
                        <i class="fas fa-info-circle text-info mr-1"></i> <strong>Informasi Pengisian Rapor Madin:</strong><br>
                        Pilih <b>Kategori Penilaian</b> yang tepat agar nilai Ustadz/Guru otomatis masuk ke kolom yang benar (seperti Hafalan, Praktek, atau Lain-lain) saat dokumen Rapor Madin dicetak. Kosongkan <b>Nama Kitab</b> jika ini mapel sekolah formal.
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer bg-white text-right py-3 border-top">
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Data', ['class' => 'btn btn-primary btn-sm font-weight-bold px-4 shadow-sm']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<style>
    /* Styling form clean */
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