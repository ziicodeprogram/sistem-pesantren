<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\PeriodeLibur;
use common\models\UnitPendidikan;
use common\models\Kelas;
use yii\helpers\ArrayHelper;

/** @var yii\web\View $this */
/** @var common\models\PeriodeLibur $model */
/** @var yii\widgets\ActiveForm $form */

$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user ? $user->role : '')));
$isSuperAdmin = ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin' || $role === 'pengasuh');
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : ($user->unit_id ?? null);
if (empty($userUnitId) && strpos($role, 'admin_') === 0) {
    $userUnitId = (int)substr($role, 6);
}

$queryUnit = UnitPendidikan::find();
$queryKelas = Kelas::find()->orderBy(['nama_kelas' => SORT_ASC]);

if (!$isSuperAdmin && $userUnitId) {
    $queryUnit->where(['id' => $userUnitId]);
    $queryKelas->where(['unit_id' => $userUnitId]);
}

$unitList = ArrayHelper::map($queryUnit->all(), 'id', 'nama_unit');
$kelasList = ArrayHelper::map($queryKelas->all(), 'id', 'nama_kelas');
?>

<div class="periode-libur-form card shadow-sm border-0" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <h5 class="fw-bold text-dark mb-0">
            <i class="fas fa-calendar-alt text-success me-2"></i>Formulir Agenda Kalender & Konfigurasi Off Absensi (UTS / UAS / Libur)
        </h5>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
            <i class="fas fa-shield-alt me-1"></i> Fleksibel Per Tingkat / Rombel
        </span>
    </div>
    <div class="card-body p-4">
        <?php $form = ActiveForm::begin(['id' => 'form-periode-libur']); ?>

        <div class="row g-4">
            <!-- Informasi Utama -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-success text-white px-2 py-1 mb-2">Langkah 1: Identitas & Jenis Agenda</span>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <?= $form->field($model, 'nama_libur')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Contoh: UAS Kelas 9 / UTS Genap / Libur Hari Raya Idul Fitri',
                                'class' => 'form-control form-control-lg fw-bold',
                                'autofocus' => true
                            ])->label('Nama Agenda / Ujian / Libur <span class="text-danger">*</span>') ?>
                        </div>
                        <div class="col-md-4">
                            <?= $form->field($model, 'jenis_agenda')->dropDownList(
                                PeriodeLibur::getJenisAgendaList(),
                                [
                                    'class' => 'form-select form-select-lg fw-semibold',
                                    'id' => 'select-jenis-agenda'
                                ]
                            )->label('Jenis Agenda <span class="text-danger">*</span>') ?>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <?= $form->field($model, 'kategori')->dropDownList(
                                PeriodeLibur::getKategoriList(),
                                [
                                    'class' => 'form-select',
                                    'prompt' => '-- Pilih Kategori --'
                                ]
                            )->label('Cakupan Sistem <span class="text-danger">*</span>')
                             ->hint('<small class="text-muted"><i class="fas fa-info-circle text-primary me-1"></i> Sekolah, Madin/Pondok, atau Semua Sistem.</small>') ?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'tipe_off_absensi')->dropDownList(
                                PeriodeLibur::getTipeOffAbsensiList(),
                                [
                                    'class' => 'form-select'
                                ]
                            )->label('Sesi Yang Di-Off-kan <span class="text-danger">*</span>')
                             ->hint('<small class="text-muted">Pilih apakah hanya KBM Sekolah yang off, atau seluruh sesi.</small>') ?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'unit_id')->dropDownList(
                                $unitList,
                                [
                                    'class' => 'form-select',
                                    'prompt' => '-- Seluruh Unit Terkait --'
                                ]
                            )->label('Pilih Unit Spesifik (Opsional)') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sasaran Fleksibel: Tingkat & Kelas -->
            <div class="col-12">
                <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="badge bg-purple text-white px-2 py-1" style="background:#7c3aed !important;">
                            <i class="fas fa-filter me-1"></i> Langkah 2: Fleksibilitas Sasaran (Misal: Khusus Kelas 9 Saat UAS)
                        </span>
                        <small class="text-muted"><i class="fas fa-lightbulb text-warning me-1"></i> Dapat diatur per tingkat atau per rombel</small>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'tingkat')->dropDownList(
                                PeriodeLibur::getTingkatList(),
                                [
                                    'class' => 'form-select form-select-lg',
                                    'id' => 'select-tingkat'
                                ]
                            )->label('Sasaran Tingkat Kelas')
                             ->hint('<small class="text-muted"><i class="fas fa-info-circle text-primary me-1"></i> Contoh: Pilih <b>Khusus Kelas 9</b> saat ada ujian akhir SMP/MTs, maka kelas 7 & 8 absensinya tetap aktif seperti biasa.</small>') ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'kelas_id')->dropDownList(
                                $kelasList,
                                [
                                    'class' => 'form-select form-select-lg',
                                    'prompt' => '-- Berlaku Untuk Semua Rombel pada Tingkat Ini --',
                                    'id' => 'select-kelas'
                                ]
                            )->label('Khusus Rombel Spesifik (Opsional)')
                             ->hint('<small class="text-muted">Kosongkan jika agenda berlaku untuk seluruh rombel kelas tersebut.</small>') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jadwal Waktu Pelaksanaan -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-primary text-white px-2 py-1 mb-2">Langkah 3: Rentang Waktu Agenda / Libur</span>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'tanggal_mulai')->input('date', [
                                'class' => 'form-control form-control-lg',
                                'id' => 'input-tgl-mulai'
                            ])->label('Tanggal Mulai <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'tanggal_selesai')->input('date', [
                                'class' => 'form-control form-control-lg',
                                'id' => 'input-tgl-selesai'
                            ])->label('Tanggal Selesai <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-12" id="box-durasi" style="display: none;">
                            <div class="alert alert-info border-0 py-2 px-3 small mb-0 rounded-2 d-flex align-items-center justify-content-between">
                                <span><i class="fas fa-clock text-info me-2"></i>Estimasi Durasi: <strong id="text-durasi">0</strong> Hari</span>
                                <span class="badge bg-info text-white">Otomatis Terkalkulasi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Catatan Maklumat & Pengaturan Status -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-secondary text-white px-2 py-1 mb-2">Langkah 4: Maklumat & Status Sistem</span>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <?= $form->field($model, 'keterangan')->textarea([
                                'rows' => 3,
                                'placeholder' => 'Catatan maklumat pelaksanaan agenda, petunjuk ujian, atau himbauan untuk santri/wali...',
                                'class' => 'form-control'
                            ])->label('Catatan Maklumat / Ketentuan (Opsional)') ?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'status_aktif')->dropDownList([
                                1 => '✅ Aktif (Agenda Berlaku & Absensi Di-Off-kan)',
                                0 => '⛔ Nonaktif / Dibatalkan'
                            ], ['class' => 'form-select']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Kalender', ['index'], [
                'class' => 'btn btn-outline-secondary px-4'
            ]) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Agenda Libur', [
                'class' => 'btn btn-success btn-lg px-4 shadow-sm fw-bold'
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var tglMulai = document.getElementById('input-tgl-mulai');
    var tglSelesai = document.getElementById('input-tgl-selesai');
    var boxDurasi = document.getElementById('box-durasi');
    var textDurasi = document.getElementById('text-durasi');

    function calculateDuration() {
        if (tglMulai && tglSelesai && tglMulai.value && tglSelesai.value) {
            var d1 = new Date(tglMulai.value);
            var d2 = new Date(tglSelesai.value);
            var diffTime = d2.getTime() - d1.getTime();
            var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
            if (diffDays > 0) {
                textDurasi.textContent = diffDays;
                boxDurasi.style.display = 'block';
            } else {
                boxDurasi.style.display = 'none';
            }
        } else {
            boxDurasi.style.display = 'none';
        }
    }

    if (tglMulai && tglSelesai) {
        tglMulai.addEventListener('change', calculateDuration);
        tglSelesai.addEventListener('change', calculateDuration);
        calculateDuration();
    }
});
</script>
