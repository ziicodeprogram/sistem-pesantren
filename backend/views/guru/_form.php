<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;
use common\models\User;

/* @var $this yii\web\View */
/* @var $model common\models\Guru */
/* @var $form yii\widgets\ActiveForm */

// 1. Deteksi Role Superadmin / Admin Unit
$user = Yii::$app->user->identity;
$role = $user->role ?? '';
$isSuperadmin = ($role == 1 || $role === 'admin' || $role === '1');
$isAdminUnit  = (strpos($role, 'admin_') !== false);

$idUnitUser = null;
if ($isAdminUnit) {
    $idUnitUser = str_replace('admin_', '', $role);
}

// 2. Ambil daftar unit pendidikan
$dataUnit = ArrayHelper::map(UnitPendidikan::find()->all(), 'id', 'nama_unit');

// 🌟 3. AMBIL DAFTAR USER UNTUK DROPDOWN TAUTAN AKUN 🌟
$dataUser = ArrayHelper::map(User::find()->orderBy(['username' => SORT_ASC])->all(), 'id', 'username');
?>

<div class="guru-form">
   <?php $form = ActiveForm::begin(['id' => 'form-guru', 'options' => ['enctype' => 'multipart/form-data']]); ?>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-chalkboard-teacher mr-1"></i> Formulir Profil Guru / Pendidik
            </h3>
        </div>
        
        <div class="card-body">
            
            <?= $form->errorSummary($model, [
                'class' => 'alert alert-danger shadow-sm', 
                'header' => '<strong><i class="fas fa-exclamation-triangle mr-1"></i> Periksa kembali isian Anda:</strong>'
            ]) ?>

            <div class="row">
                <!-- ==================== KOLOM KIRI: INFO PRIBADI ==================== -->
                <div class="col-md-6">
                    <h5 class="text-muted font-weight-bold mb-3 border-bottom pb-2">Informasi Pribadi</h5>
                    
                 <div class="row align-items-center">
                     <div class="col-md-9">
                         <?= $form->field($model, 'file_foto')->fileInput(['class' => 'form-control', 'accept' => 'image/*'])->label('Upload Pas Foto Terkini') ?>
                     </div>
                     <div class="col-md-3 text-center">
                         <?php if (!$model->isNewRecord && $model->foto): ?>
                             <?= Html::img('@web/uploads/guru/' . $model->foto, ['class' => 'img-thumbnail shadow-sm', 'style' => 'width:60px; height:80px; object-fit:cover; border-radius:4px;']) ?>
                         <?php endif; ?>
                     </div>
                 </div>
                    <?= $form->field($model, 'nip')->textInput(['maxlength' => true, 'placeholder' => 'Nomor Induk Pegawai (NIP)']) ?>
                    
                    <?= $form->field($model, 'nama_lengkap')->textInput(['maxlength' => true, 'placeholder' => 'Nama Lengkap Beserta Gelar']) ?>

                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'jenis_kelamin')->dropDownList([
                                'L' => 'Laki-laki', 
                                'P' => 'Perempuan'
                            ], ['prompt' => '-- Pilih Jenis Kelamin --']) ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'pendidikan_terakhir')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: S1 Pendidikan Agama Islam']) ?>
                        </div>
                    </div>

                    <?= $form->field($model, 'no_telepon')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: 08123456789']) ?>

                    <?= $form->field($model, 'alamat')->textarea(['rows' => 3, 'placeholder' => 'Masukkan alamat domisili...']) ?>
                </div>

                <!-- ==================== KOLOM KANAN: ADMINISTRASI ==================== -->
                <div class="col-md-6">
                    <h5 class="text-muted font-weight-bold mb-3 border-bottom pb-2">Administrasi Kepegawaian</h5>

                    <?php if ($isSuperadmin): ?>
                        <?= $form->field($model, 'unit_id')->dropDownList($dataUnit, [
                            'prompt' => '-- Pilih Unit Induk SK Guru --'
                        ])->label('Unit Induk / Homebase Utama <span class="badge badge-primary">Superadmin Only</span>', ['class'=>'w-100']) ?>
                    <?php else: ?>
                        <?php
                            $currentUnitId = $model->isNewRecord ? $idUnitUser : $model->unit_id;
                        ?>
                        <?= Html::activeHiddenInput($model, 'unit_id', ['value' => $currentUnitId]) ?>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">Unit Induk / Homebase Utama</label>
                            <input type="text" class="form-control" value="<?= Html::encode(isset($dataUnit[$currentUnitId]) ? $dataUnit[$currentUnitId] : '-') ?>" disabled>
                            <small class="text-danger"><i class="fas fa-lock"></i> Hanya Superadmin yang bisa merubah unit induk.</small>
                        </div>
                    <?php endif; ?>

                    <div class="form-group bg-light p-3 border rounded mt-3">
                        <label class="control-label text-primary font-weight-bold mb-2">
                            <i class="fas fa-project-diagram mr-1"></i> Izin Mengajar di Unit
                        </label>
                        
                        <?php if ($isSuperadmin): ?>
                            <div class="text-muted small mb-3" style="margin-top: -5px; font-size: 12px;">
                                <i class="fas fa-info-circle mr-1"></i> Tentukan di unit mana saja guru ini diperbolehkan mengajar.
                            </div>
                            <?= $form->field($model, 'unit_multi')->checkboxList($dataUnit, [
                                'item' => function($index, $label, $name, $checked, $value) {
                                    $isChecked = $checked ? 'checked' : '';
                                    return "<div class='custom-control custom-checkbox custom-control-inline mb-2 mr-3'>
                                                <input type='checkbox' class='custom-control-input' id='unit_{$value}' name='{$name}' value='{$value}' {$isChecked}>
                                                <label class='custom-control-label font-weight-normal' for='unit_{$value}' style='cursor:pointer;'>{$label}</label>
                                            </div>";
                                }
                            ])->label(false) ?>
                        <?php else: ?>
                            <div class="text-muted small mb-3" style="margin-top: -5px; font-size: 12px;">
                                <i class="fas fa-lock mr-1"></i> Hak izin mengajar diatur oleh Superadmin/Yayasan.
                            </div>
                            <div class="d-flex flex-wrap">
                                <?php 
                                    $selectedUnits = is_array($model->unit_multi) ? $model->unit_multi : [];
                                    foreach ($dataUnit as $id => $nama): 
                                        $isSet = in_array($id, $selectedUnits);
                                ?>
                                    <div class="mr-3 mb-2">
                                        <i class="<?= $isSet ? 'fas fa-check-square text-success' : 'far fa-square text-muted' ?>"></i> 
                                        <span class="<?= $isSet ? 'text-dark font-weight-bold' : 'text-muted' ?>" style="font-size: 14px;"><?= $nama ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 🌟 FITUR BARU: DROPDOWN TAUTAN AKUN LOGIN GPS 🌟 -->
                    <div class="form-group bg-light p-3 border rounded mt-3" style="border-left: 4px solid #17a2b8 !important;">
                        <label class="control-label text-info font-weight-bold mb-2">
                            <i class="fas fa-link mr-1"></i> Tautkan Akun Login (Untuk Absen GPS)
                        </label>
                        <div class="text-muted small mb-3" style="margin-top: -5px; font-size: 12px;">
                            <i class="fas fa-info-circle mr-1"></i> Pilih Username agar guru ini bisa masuk ke portal absen mandiri.
                        </div>
                        <?= $form->field($model, 'user_id')->dropDownList($dataUser, [
                            'prompt' => '-- Kosongkan Jika Belum Punya Akun --',
                            'class' => 'form-control font-weight-bold text-primary',
                        ])->label(false) ?>
                    </div>

                    <?= $form->field($model, 'status_aktif')->dropDownList([
                        1 => 'Aktif Mengajar', 
                        0 => 'Non-Aktif / Cuti / Keluar'
                    ])->label('Status Keaktifan') ?>

                </div>
            </div>
        </div>

        <div class="card-footer bg-white text-right py-3 border-top">
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Batal', ['index'], ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold mr-2 px-3']) ?>
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Data Guru', ['class' => 'btn btn-primary btn-sm font-weight-bold px-4 shadow-sm']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<style>
    .form-group label { font-weight: 600; color: #495057; font-size: 14px; }
    .form-control { border-radius: 4px; font-size: 14px; }
    .custom-control-label { cursor: pointer; }
</style>