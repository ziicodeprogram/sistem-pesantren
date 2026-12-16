<?php
use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use yii\widgets\ActiveForm;
use common\models\UnitPendidikan;

$kategoriList = [
    'Libur' => 'Libur',
    'Ujian' => 'Ujian',
    'Kegiatan' => 'Kegiatan',
    'Rapat' => 'Rapat',
    'Lainnya' => 'Lainnya',
];

$isSuperAdmin = $isSuperAdmin ?? false;
$userUnitId = $userUnitId ?? null;
?>

<div class="agenda-form">
    <?php $form = ActiveForm::begin(); ?>

    <!-- 🌟 KONTROL UNIT PENDIDIKAN (ANTI BOCOR) 🌟 -->
    <?php if ($isSuperAdmin): ?>
        <?php 
            $units = UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
            $unitList = ArrayHelper::map($units, 'id', 'nama_unit');
        ?>
        <div class="card bg-light border-0 mb-3" style="border-radius: 10px;">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-md-7">
                        <?= $form->field($model, 'unit_id', ['options' => ['class' => 'm-0']])->dropDownList($unitList, [
                            'prompt' => '🌐 Semua Unit / Umum Seluruh Pesantren',
                            'class' => 'form-control form-control-lg font-weight-bold text-dark',
                        ])->label('<i class="fas fa-school text-primary"></i> Target Unit Pendidikan') ?>
                    </div>
                    <div class="col-md-5 pt-3 pt-md-4">
                        <small class="text-muted d-block">
                            <i class="fas fa-info-circle text-info mr-1"></i>
                            Pilih <strong>Semua Unit</strong> jika agenda ini berlaku untuk seluruh pesantren (contoh: Libur Idul Fitri, Haul), atau pilih unit tertentu agar hanya tampil di kalender unit tersebut.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php 
            $unitModel = $userUnitId ? UnitPendidikan::findOne($userUnitId) : null;
            $namaUnit = $unitModel ? $unitModel->nama_unit : 'Unit Anda';
        ?>
        <div class="alert alert-primary border-0 shadow-sm d-flex align-items-center justify-content-between mb-3" style="border-radius: 10px; background-color: #e8f4fd;">
            <div>
                <i class="fas fa-school text-primary mr-2" style="font-size: 1.2rem;"></i>
                <span class="text-muted">Target Unit:</span>
                <strong class="text-primary font-weight-bold ml-1"><?= Html::encode($namaUnit) ?></strong>
            </div>
            <span class="badge badge-light border text-secondary px-3 py-1 font-weight-bold" style="border-radius: 15px;">
                <i class="fas fa-lock mr-1 text-primary"></i> Otomatis Terkunci ke Unit Anda
            </span>
        </div>
        <?= $form->field($model, 'unit_id')->hiddenInput(['value' => $userUnitId])->label(false) ?>
    <?php endif; ?>
    
    <div class="row mt-3">
        <div class="col-md-8">
            <?= $form->field($model, 'nama_kegiatan')->textInput([
                'maxlength' => true, 
                'placeholder' => 'Contoh: Ujian Akhir Semester / Rapat Evaluasi...',
                'class' => 'form-control form-control-lg'
            ])->label('<i class="fas fa-edit text-primary"></i> Nama Kegiatan / Agenda') ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'kategori')->dropDownList($kategoriList, [
                'prompt' => '-- Pilih Kategori --',
                'class' => 'form-control form-control-lg'
            ])->label('<i class="fas fa-tags text-info"></i> Kategori') ?>
        </div>
    </div>

    <!-- KOLOM TANGGAL -->
    <div class="row mt-2">
        <div class="col-md-6">
            <?= $form->field($model, 'tanggal_mulai')->textInput(['type' => 'date', 'class' => 'form-control form-control-lg'])->label('<i class="far fa-calendar-alt text-success"></i> Tanggal Mulai') ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'tanggal_selesai')->textInput(['type' => 'date', 'class' => 'form-control form-control-lg'])->label('<i class="far fa-calendar-check text-danger"></i> Tanggal Selesai') ?>
        </div>
    </div>

    <?= $form->field($model, 'keterangan')->textarea(['rows' => 4, 'placeholder' => 'Tuliskan detail, lokasi, atau keterangan acara di sini...'])->label('<i class="fas fa-align-left text-secondary mt-2"></i> Keterangan (Opsional)') ?>

    <div class="form-group mt-4 border-top pt-4">
        <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Agenda', ['class' => 'btn btn-success font-weight-bold shadow-sm rounded-pill px-4 py-2']) ?>
        <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Batal & Kembali', ['index'], ['class' => 'btn btn-light border font-weight-bold shadow-sm rounded-pill px-4 py-2 ml-2']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>