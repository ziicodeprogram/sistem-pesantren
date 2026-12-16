<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\User;

/* @var $this yii\web\View */
/* @var $model common\models\Kantin */
/* @var $form yii\widgets\ActiveForm */

$isNew = $model->isNewRecord;

// Ambil daftar akun user dengan role kasir yang belum ditautkan ke kantin lain
$existingKasirUsers = User::find()
    ->where(['role' => 'kasir'])
    ->orderBy(['username' => SORT_ASC])
    ->all();

$listKasir = ['' => '-- Belum Ditautkan ke Akun Kasir --'];
foreach ($existingKasirUsers as $u) {
    $linkedKantin = \common\models\Kantin::findOne(['user_id' => $u->id]);
    $keterangan = ($linkedKantin && $linkedKantin->id != $model->id) ? " (Sedang dipakai: {$linkedKantin->nama_kantin})" : "";
    $listKasir[$u->id] = "{$u->username} ({$u->email}){$keterangan}";
}
?>

<div class="kantin-form">
    <?php $form = ActiveForm::begin(['id' => 'form-kantin']); ?>

    <div class="row g-4">
        <!-- 🌟 KOLOM KIRI: DATA PROFIL KANTIN 🌟 -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="m-0 fw-bold text-dark"><i class="fas fa-store text-success me-2"></i> Identitas & Profil Kantin</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <?= $form->field($model, 'nama_kantin')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Contoh: Kantin 4, Kantin Koperasi, Kantin Al-Barokah',
                                'class' => 'form-control form-control-lg fw-bold'
                            ])->hint('Nama resmi unit kantin yang akan muncul di mesin kasir, laporan, dan struk belanja.') ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'penanggung_jawab')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Contoh: Ustadzah Fatimah / Pak Budi',
                                'class' => 'form-control'
                            ]) ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'nomor_hp')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Contoh: 081234567890',
                                'class' => 'form-control'
                            ])->hint('Dapat dihubungi via WhatsApp langsung dari sistem.') ?>
                        </div>

                        <div class="col-md-12">
                            <?= $form->field($model, 'lokasi')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Contoh: Gedung Asrama Putri Lantai 1 / Depan Lapangan',
                                'class' => 'form-control'
                            ]) ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'status_aktif')->dropDownList([
                                1 => '🟢 Aktif (Bisa Layani Kasir & Belanja)',
                                0 => '🔴 Nonaktif (Tutup Sementara)',
                            ], ['class' => 'form-select fw-bold']) ?>
                        </div>

                        <div class="col-md-12">
                            <?= $form->field($model, 'keterangan')->textarea([
                                'rows' => 3,
                                'placeholder' => 'Catatan operasional tambahan (opsional)...',
                                'class' => 'form-control'
                            ]) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🌟 KOLOM KANAN: PENGATURAN AKUN LOGIN KASIR (POS) 🌟 -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; border-top: 4px solid #f59e0b !important;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="m-0 fw-bold text-dark"><i class="fas fa-cash-register text-warning me-2"></i> Akun Login Mesin Kasir (POS)</h6>
                </div>
                <div class="card-body p-4">
                    <?php if ($isNew): ?>
                        <div class="alert alert-warning border-0 p-3 mb-3" style="background: rgba(245, 158, 11, 0.1); border-radius: 12px; font-size: 0.88rem;">
                            <i class="fas fa-info-circle text-warning me-1"></i> Setiap kantin membutuhkan akun kasir agar penjaga kantin bisa login ke sistem dan membuka <b>Mesin Kasir Kantin</b>.
                        </div>

                        <div class="form-check form-switch mb-3 p-0 d-flex align-items-center justify-content-between">
                            <label class="form-check-label fw-bold text-dark m-0" for="switch-create-user">
                                <i class="fas fa-user-plus text-success me-1"></i> Buat Akun Kasir Otomatis
                            </label>
                            <input class="form-check-input ms-2" type="checkbox" id="switch-create-user" name="Kantin[create_user_kasir]" value="1" <?= $model->create_user_kasir ? 'checked' : '' ?> style="transform: scale(1.3); cursor: pointer;">
                        </div>

                        <div id="box-buat-akun" class="p-3 bg-light rounded-3 mb-3 border">
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-dark">Username Kasir Baru <span class="text-danger">*</span></label>
                                <?= Html::textInput('Kantin[kasir_username]', $model->kasir_username ?: 'kantin' . (Kantin::find()->count() + 1), [
                                    'class' => 'form-control fw-bold',
                                    'placeholder' => 'Contoh: kantin4'
                                ]) ?>
                                <small class="text-muted">Digunakan untuk login di halaman login utama.</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-dark">Password Kasir Baru <span class="text-danger">*</span></label>
                                <?= Html::passwordInput('Kantin[kasir_password]', $model->kasir_password ?: 'kantin123', [
                                    'class' => 'form-control',
                                    'placeholder' => 'Minimal 4 karakter'
                                ]) ?>
                                <small class="text-muted">Default disarankan: <code>kantin123</code></small>
                            </div>

                            <div>
                                <label class="form-label fw-bold small text-dark">Email Kasir (Opsional)</label>
                                <?= Html::textInput('Kantin[kasir_email]', $model->kasir_email, [
                                    'class' => 'form-control',
                                    'placeholder' => 'kantin@pesantren.com'
                                ]) ?>
                            </div>
                        </div>

                        <div id="box-pilih-akun" class="mb-3" style="display: none;">
                            <?= $form->field($model, 'user_id')->dropDownList($listKasir, [
                                'class' => 'form-select'
                            ])->hint('Atau hubungkan ke akun kasir yang sudah ada sebelumnya.') ?>
                        </div>

                    <?php else: ?>
                        <!-- JIKA MODE UPDATE / EDIT -->
                        <div class="mb-4 p-3 bg-light rounded-3 border">
                            <label class="form-label fw-bold text-dark small text-uppercase mb-2"><i class="fas fa-user-check text-success me-1"></i> Akun Kasir Terhubung:</label>
                            <?php if ($model->user): ?>
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <h5 class="fw-bold text-dark m-0"><?= Html::encode($model->user->username) ?></h5>
                                        <small class="text-muted"><?= Html::encode($model->user->email) ?> &bull; Role: Kasir</small>
                                    </div>
                                    <span class="badge bg-success px-2 py-1">Aktif</span>
                                </div>
                            <?php else: ?>
                                <div class="text-warning fw-bold"><i class="fas fa-exclamation-circle me-1"></i> Belum ada akun kasir terhubung.</div>
                            <?php endif; ?>
                        </div>

                        <?= $form->field($model, 'user_id')->dropDownList($listKasir, [
                            'class' => 'form-select'
                        ])->hint('Ubah penautan akun kasir jika diperlukan.') ?>

                        <div class="p-3 rounded-3 mt-3 border" style="background: rgba(245, 158, 11, 0.05); border-color: rgba(245, 158, 11, 0.3) !important;">
                            <label class="form-label fw-bold text-dark small"><i class="fas fa-key text-warning me-1"></i> Reset / Ganti Password Kasir:</label>
                            <?= Html::passwordInput('Kantin[reset_password]', '', [
                                'class' => 'form-control',
                                'placeholder' => 'Kosongkan jika tidak ingin mengubah password'
                            ]) ?>
                            <small class="text-muted">Masukkan password baru jika pengelola kasir lupa password loginnya.</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 mt-4 text-end">
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], ['class' => 'btn btn-light border px-4 py-2 me-2']) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Data Kantin', [
                'class' => 'btn btn-success font-weight-bold fw-bold px-4 py-2 shadow-sm'
            ]) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const sw = document.getElementById('switch-create-user');
    const boxBuat = document.getElementById('box-buat-akun');
    const boxPilih = document.getElementById('box-pilih-akun');

    if (sw && boxBuat && boxPilih) {
        sw.addEventListener('change', function() {
            if (this.checked) {
                boxBuat.style.display = 'block';
                boxPilih.style.display = 'none';
            } else {
                boxBuat.style.display = 'none';
                boxPilih.style.display = 'block';
            }
        });
    }
});
</script>
