<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\Santri;
use common\models\SantriHaid;
use yii\helpers\ArrayHelper;

/** @var yii\web\View $this */
/** @var common\models\SantriHaid $model */
/** @var yii\widgets\ActiveForm $form */

$santriList = ArrayHelper::map(
    Santri::find()
        ->where(['status_aktif' => 1, 'jenis_kelamin' => 'P'])
        ->andWhere(['!=', 'status_mukim', 'Non-Mukim'])
        ->orderBy(['nama_lengkap' => SORT_ASC])
        ->all(),
    'id',
    function($s) {
        $kelasStr = $s->kelas ? $s->kelas->nama_kelas : '-';
        $kamarStr = $s->kamar ?: '-';
        return $s->nama_lengkap . ' (NIS: ' . $s->nis . ' | Kelas: ' . $kelasStr . ' | Kamar: ' . $kamarStr . ')';
    }
);
?>

<div class="santri-haid-form card shadow-sm border-0 rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <h5 class="fw-bold text-dark mb-0">
            <i class="fas fa-female text-danger me-2"></i>Formulir Pencatatan Udzur Syar'i (Santri Putri Haid)
        </h5>
        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill">
            <i class="fas fa-shield-alt me-1"></i> Izin Otomatis Sholat Berjamaah
        </span>
    </div>

    <div class="card-body p-4">
        <?php $form = ActiveForm::begin(['id' => 'form-santri-haid']); ?>

        <div class="row g-4">
            <!-- 1. Pilih Santriwati -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-danger text-white px-2 py-1 mb-2">Langkah 1: Pilih Santriwati</span>
                    <?= $form->field($model, 'santri_id')->dropDownList(
                        $santriList,
                        [
                            'class' => 'form-select form-select-lg fw-semibold',
                            'prompt' => '-- Pilih Santri Putri (Santriwati) --',
                            'id' => 'select-santriwati',
                        ]
                    )->label('Pilih Santri Putri <span class="text-danger">*</span>')
                     ->hint('<small class="text-muted"><i class="fas fa-info-circle text-primary me-1"></i> Hanya menampilkan santri putri aktif di pondok pesantren.</small>') ?>
                </div>
            </div>

            <!-- 2. Rentang Tanggal Haid -->
            <div class="col-12">
                <div class="p-3 rounded-3" style="background: #fdf2f8; border: 1px dashed #f43f5e;">
                    <span class="badge bg-danger text-white px-2 py-1 mb-2">Langkah 2: Periode Haid / Udzur</span>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'tanggal_mulai')->input('date', [
                                'class' => 'form-control form-control-lg fw-bold',
                                'id' => 'tgl-mulai'
                            ])->label('Tanggal Mulai Haid <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'tanggal_selesai')->input('date', [
                                'class' => 'form-control form-control-lg fw-bold',
                                'id' => 'tgl-selesai'
                            ])->label('Perkiraan Tanggal Selesai (Suci) <span class="text-danger">*</span>')
                              ->hint('<small class="text-muted"><i class="fas fa-magic text-warning me-1"></i> Standar siklus diisi 7 hari. Jika sudah suci lebih awal, petugas dapat menekan tombol <b>Sudah Suci</b> kapan saja.</small>') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Status & Keterangan -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-secondary text-white px-2 py-1 mb-2">Langkah 3: Status & Keterangan</span>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <?= $form->field($model, 'status')->dropDownList(
                                SantriHaid::getStatusList(),
                                ['class' => 'form-select form-select-lg fw-bold']
                            )->label('Status Udzur') ?>
                        </div>

                        <div class="col-md-8">
                            <?= $form->field($model, 'keterangan')->textInput([
                                'class' => 'form-control form-control-lg',
                                'placeholder' => 'Contoh: Hari pertama kram perut, istirahat di asrama putri'
                            ])->label('Catatan Khusus (Opsional)') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-end gap-2 mt-4 pt-3 border-top">
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], ['class' => 'btn btn-light px-4 py-2']) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Catatan Izin Haid', [
                'class' => 'btn btn-danger px-4 py-2 fw-bold shadow-sm'
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
