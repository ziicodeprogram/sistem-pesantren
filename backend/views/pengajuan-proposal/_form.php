<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\PengajuanProposal */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card shadow-lg border-0" style="border-radius: 12px; border-top: 5px solid #007bff !important;">
            <div class="card-header bg-white py-3">
                <h4 class="font-weight-bold text-dark m-0"><i class="fas fa-edit text-primary mr-2"></i> Formulir Pengajuan Dana / Barang</h4>
            </div>

            <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
            <div class="card-body p-4 bg-light">
                
                <h5 class="font-weight-bold text-secondary border-bottom pb-2 mb-3"><i class="fas fa-user-tie mr-1"></i> Informasi Pemohon</h5>
                <div class="row">
                    <div class="col-md-4">
                        <?= $form->field($model, 'nama_pemohon')->textInput(['maxlength' => true, 'placeholder' => 'Nama Lengkap Anda', 'value' => $model->nama_pemohon ?: Yii::$app->user->identity->username]) ?>
                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'jabatan_pemohon')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: Guru Matematika / Staf TU']) ?>
                    </div>
                    <div class="col-md-4">
                        <?php if (!empty($isSuperadmin)): ?>
                            <?= $form->field($model, 'unit_id')->dropDownList(
                                \yii\helpers\ArrayHelper::map(\common\models\UnitPendidikan::find()->all(), 'id', 'nama_unit'),
                                ['prompt' => '-- Pilih Unit Lembaga --']
                            )->label('Unit Lembaga') ?>
                        <?php else: ?>
                            <label class="control-label">Unit Lembaga</label>
                            <?php 
                            $uId = $model->unit_id;
                            if (!$uId) {
                                $u = Yii::$app->user->identity;
                                $uId = $u->guru ? $u->guru->unit_id : ($u->unit_id ?? null);
                            }
                            $unitObj = $uId ? \common\models\UnitPendidikan::findOne($uId) : null;
                            ?>
                            <input type="text" class="form-control" value="<?= $unitObj ? Html::encode($unitObj->nama_unit) : 'Unit Terkunci (Sesuai Akun)' ?>" readonly style="background:#e9ecef;">
                        <?php endif; ?>
                    </div>
                </div>

                <h5 class="font-weight-bold text-secondary border-bottom pb-2 mt-4 mb-3"><i class="fas fa-clipboard-list mr-1"></i> Rincian Proposal</h5>
                <?= $form->field($model, 'judul_proposal')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: Pengadaan Proyektor Kelas X-A']) ?>
                
                <?= $form->field($model, 'deskripsi_kebutuhan')->textarea(['rows' => 4, 'placeholder' => 'Jelaskan secara rinci barang/dana yang dibutuhkan beserta alasannya...']) ?>

                <div class="row">
                    <div class="col-md-6">
                        <label class="font-weight-bold">Estimasi Total Dana (Rp)</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
                            <input type="text" id="input-rupiah" name="PengajuanProposal[total_dana]" class="form-control font-weight-bold text-success" style="font-size: 1.1rem;" placeholder="0" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'file_lampiran')->fileInput(['class' => 'form-control-file mt-2'])->label('Upload Proposal / RAB (.pdf / .xls)') ?>
                        <small class="text-muted">*Opsional. Upload rincian RAB jika dana cukup besar (Maks 5MB).</small>
                    </div>
                </div>

            </div>
            <div class="card-footer bg-white text-right p-3" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                <?= Html::a('Batal', ['index'], ['class' => 'btn btn-default rounded-pill px-4 font-weight-bold border shadow-sm mr-2']) ?>
                <?= Html::submitButton('<i class="fas fa-paper-plane mr-1"></i> Ajukan Sekarang', ['class' => 'btn btn-primary rounded-pill px-5 font-weight-bold shadow-sm']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

<!-- SCRIPT RUPIAH OTOMATIS -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var rupiah = document.getElementById('input-rupiah');
        rupiah.addEventListener('keyup', function(e) {
            rupiah.value = formatRupiah(this.value);
        });

        function formatRupiah(angka, prefix) {
            var number_string = angka.replace(/[^,\d]/g, '').toString(),
                split = number_string.split(','),
                sisa = split[0].length % 3,
                rupiah = split[0].substr(0, sisa),
                ribuan = split[0].substr(sisa).match(/\d{3}/gi);

            if (ribuan) {
                separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            return rupiah;
        }
    });
</script>