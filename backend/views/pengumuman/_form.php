<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;

/* @var $this yii\web\View */
/* @var $model common\models\Pengumuman */
/* @var $form yii\widgets\ActiveForm */

$user = Yii::$app->user->identity;
$isSuperadmin = ($user->role == 1 || $user->role === 'superadmin' || $user->role === 'admin');
$fileUrl = $model->file_pdf ? Yii::getAlias('@web/uploads/pengumuman/' . $model->file_pdf) : null;
?>

<div class="pengumuman-form">
    <?php $form = ActiveForm::begin([
        'options' => ['enctype' => 'multipart/form-data']
    ]); ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border-top: 4px solid #047857 !important;">
        
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fas fa-file-invoice text-emerald me-2"></i>Formulir Publikasi Surat Edaran / Pengumuman
            </h5>
            <small class="text-muted">Lengkapi rincian judul, sasaran pembaca, dan unggah dokumen edaran resmi.</small>
        </div>

        <div class="card-body p-4">
            
            <!-- Judul Pengumuman -->
            <div class="mb-4">
                <?= $form->field($model, 'judul', [
                    'template' => "{label}\n{input}\n{hint}\n{error}",
                    'labelOptions' => ['class' => 'form-label fw-bold text-dark mb-1']
                ])->textInput([
                    'maxlength' => true, 
                    'class' => 'form-control form-control-lg rounded-3 border-secondary-subtle shadow-none fs-6',
                    'placeholder' => 'Misal: Edaran Libur Hari Raya & Kepulangan Santri Semester Ganjil 2026/2027'
                ]) ?>
            </div>

            <div class="row g-3 mb-4">
                <!-- Target Penerima -->
                <div class="col-md-6">
                    <?= $form->field($model, 'target_role', [
                        'labelOptions' => ['class' => 'form-label fw-bold text-dark mb-1']
                    ])->dropDownList([
                        'Semua' => 'Semua Pengguna (Dewan Guru, Wali Santri & Staf)',
                        'guru' => 'Khusus Dewan Guru & Tenaga Kependidikan',
                        'walisantri' => 'Khusus Orang Tua / Wali Santri',
                    ], [
                        'class' => 'form-select rounded-3 border-secondary-subtle shadow-none fw-semibold'
                    ]) ?>
                    <small class="text-muted" style="font-size: 11.5px;">
                        <i class="fas fa-info-circle me-1"></i>Hanya pengguna dengan peran yang dipilih yang dapat mengakses edaran ini di portal mereka.
                    </small>
                </div>

                <!-- Unit Pendidikan -->
                <div class="col-md-6">
                    <?php if ($isSuperadmin): ?>
                        <?= $form->field($model, 'unit_id', [
                            'labelOptions' => ['class' => 'form-label fw-bold text-dark mb-1']
                        ])->dropDownList(
                            ArrayHelper::map(\common\models\UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all(), 'id', 'nama_unit'),
                            [
                                'prompt' => '-- Semua Unit / Terbuka Global --',
                                'class' => 'form-select rounded-3 border-secondary-subtle shadow-none fw-semibold'
                            ]
                        ) ?>
                        <small class="text-muted" style="font-size: 11.5px;">
                            Pilih unit sekolah tertentu atau biarkan kosong untuk berlaku menyeluruh se-pesantren.
                        </small>
                    <?php else: ?>
                        <div class="form-group">
                            <label class="form-label fw-bold text-dark mb-1">Unit Pendidikan</label>
                            <input type="text" class="form-control rounded-3 bg-light border-secondary-subtle fw-semibold text-muted" 
                                   value="<?= $model->unit ? Html::encode($model->unit->nama_unit) : 'Terkunci Sesuai Unit Anda' ?>" disabled>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Ringkasan / Deskripsi Tambahan -->
            <div class="mb-4">
                <?= $form->field($model, 'deskripsi', [
                    'labelOptions' => ['class' => 'form-label fw-bold text-dark mb-1']
                ])->textarea([
                    'rows' => 4, 
                    'class' => 'form-control rounded-3 border-secondary-subtle shadow-none',
                    'placeholder' => 'Tuliskan poin-poin penting, intisari surat, atau catatan instruksi khusus bagi pembaca...'
                ]) ?>
            </div>

            <!-- Area Upload Berkas PDF -->
            <div class="p-3 bg-light rounded-4 border">
                <label class="form-label fw-bold text-dark mb-2 d-flex align-items-center">
                    <i class="fas fa-file-pdf text-danger fa-lg me-2"></i> Lampiran Berkas Dokumen PDF
                </label>

                <div class="row align-items-center g-3">
                    <div class="col-md-8">
                        <?= $form->field($model, 'pdf_file', ['template' => "{input}\n{error}"])->fileInput([
                            'accept' => 'application/pdf,image/png,image/jpeg',
                            'class' => 'form-control rounded-3 shadow-none border-secondary-subtle bg-white'
                        ]) ?>
                        <small class="text-muted d-block mt-1" style="font-size: 11.5px;">
                            Format berkas: <b>PDF</b> (disarankan), JPG, atau PNG. Ukuran maksimal: <b>10 MB</b>.
                        </small>
                    </div>

                    <div class="col-md-4">
                        <?php if (!empty($model->file_pdf)): ?>
                            <div class="p-2.5 bg-white border border-success rounded-3 d-flex align-items-center justify-content-between shadow-xs">
                                <div class="overflow-hidden me-2">
                                    <div class="small fw-bold text-success text-truncate" title="<?= Html::encode($model->file_pdf) ?>">
                                        <i class="fas fa-check-circle me-1"></i> <?= Html::encode($model->file_pdf) ?>
                                    </div>
                                    <div class="text-muted" style="font-size: 10.5px;">Berkas saat ini aktif</div>
                                </div>
                                <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5 text-nowrap" style="font-size: 11px;">
                                    <i class="fas fa-eye"></i> Buka
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-muted small">
                                <i class="fas fa-cloud-upload-alt text-emerald me-1"></i> Belum ada file yang dilampirkan.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- Tombol Simpan & Batal -->
        <div class="card-footer bg-white py-3 px-4 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="small text-muted">
                <i class="fas fa-shield-alt text-emerald me-1"></i> Dokumen akan langsung terbit di portal pembaca setelah disimpan.
            </div>
            <div class="d-flex gap-2">
                <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Batal', ['/pengumuman/index'], [
                    'class' => 'btn btn-light border rounded-pill px-3.5 fw-semibold text-muted'
                ]) ?>
                <?= Html::submitButton('<i class="fas fa-paper-plane me-1"></i> ' . ($model->isNewRecord ? 'Terbitkan Pengumuman' : 'Simpan Perubahan'), [
                    'class' => 'btn btn-success fw-bold rounded-pill px-4 shadow-sm',
                    'style' => 'background-color: #047857;'
                ]) ?>
            </div>
        </div>

    </div>

    <?php ActiveForm::end(); ?>
</div>

<style>
    .text-emerald { color: #047857 !important; }
</style>