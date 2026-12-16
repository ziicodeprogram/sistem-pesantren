<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\UnitPendidikan;
use common\models\MataPelajaran;
use common\models\Kelas;
use common\models\Guru;
use common\models\Pengampu;
use common\models\TahunAkademik;
use common\models\SoalUjian;
use yii\helpers\ArrayHelper;

/** @var yii\web\View $this */
/** @var common\models\SoalUjian $model */
/** @var yii\widgets\ActiveForm $form */
/** @var common\models\Guru|null $guru */
/** @var bool $isPrivileged */

$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user ? $user->role : '')));
$isSuperadmin = ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin' || $role === 'pengasuh');
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : ($user->unit_id ?? null);
if (empty($userUnitId) && strpos($role, 'admin_') === 0) {
    $userUnitId = (int)substr($role, 6);
}

// 1. Tentukan Unit yang diizinkan
$allowedUnitIds = [];
if ($isSuperadmin) {
    $allowedUnitIds = null;
} elseif ($guru) {
    $guruUnitIds = !empty($guru->unit_id) ? [$guru->unit_id] : [];
    $extraUnits = (new \yii\db\Query())->select('unit_id')->from('guru_unit')->where(['guru_id' => $guru->id])->column();
    $pengampuUnits = Pengampu::find()->where(['guru_id' => $guru->id])->select('unit_id')->distinct()->column();
    $allowedUnitIds = array_unique(array_filter(array_merge($guruUnitIds, $extraUnits, $pengampuUnits)));
    if (empty($allowedUnitIds) && !empty($userUnitId)) {
        $allowedUnitIds = [$userUnitId];
    }
} elseif (!empty($userUnitId)) {
    $allowedUnitIds = [$userUnitId];
}

if ($model->isNewRecord && empty($model->unit_id)) {
    if (!empty($allowedUnitIds)) {
        $model->unit_id = reset($allowedUnitIds);
    }
}

// 2. Data Unit
if ($isSuperadmin) {
    $unitList = ArrayHelper::map(UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all(), 'id', 'nama_unit');
} else {
    $unitList = ArrayHelper::map(UnitPendidikan::find()->where(['id' => $allowedUnitIds])->orderBy(['id' => SORT_ASC])->all(), 'id', 'nama_unit');
}

// 3. Data Guru
if ($guru && !$isPrivileged) {
    $guruList = [$guru->id => $guru->nama_lengkap];
    $model->guru_id = $guru->id;
} else {
    $queryGuru = Guru::find()->where(['status_aktif' => 1])->orderBy(['nama_lengkap' => SORT_ASC]);
    if (!empty($allowedUnitIds)) {
        $queryGuru->andWhere(['unit_id' => $allowedUnitIds]);
    }
    $guruList = ArrayHelper::map($queryGuru->all(), 'id', 'nama_lengkap');
}

// 4. Data Mata Pelajaran
$queryMapel = MataPelajaran::find()->orderBy(['nama_mapel' => SORT_ASC]);
if ($guru && !$isPrivileged) {
    $assignedMapelIds = Pengampu::find()->where(['guru_id' => $guru->id])->select('mata_pelajaran_id')->distinct()->column();
    if (!empty($assignedMapelIds)) {
        $queryMapel->andWhere(['id' => $assignedMapelIds]);
    } elseif (!empty($allowedUnitIds)) {
        $queryMapel->andWhere(['unit_id' => $allowedUnitIds]);
    }
} elseif (!empty($model->unit_id)) {
    $queryMapel->andWhere(['unit_id' => $model->unit_id]);
}
$mapelList = ArrayHelper::map($queryMapel->all(), 'id', function($m) {
    return $m->nama_mapel . (!empty($m->nama_kitab) ? ' (' . $m->nama_kitab . ')' : '');
});

// 5. Data Tahun Akademik (Strictly scoped sesuai Unit!)
$queryTahun = TahunAkademik::find()->orderBy(['nama_tahun' => SORT_DESC, 'id' => SORT_DESC]);
if (!empty($model->unit_id)) {
    $queryTahun->andWhere(['unit_id' => $model->unit_id]);
} elseif (!empty($allowedUnitIds)) {
    $queryTahun->andWhere(['unit_id' => $allowedUnitIds]);
}
$tahunsRaw = $queryTahun->all();
$tahunList = [];
foreach ($tahunsRaw as $t) {
    $unitLabel = ($isSuperadmin && $t->unit) ? ' [' . $t->unit->nama_unit . ']' : '';
    $statusLabel = $t->status_aktif ? ' (Aktif)' : '';
    $tahunList[$t->id] = $t->nama_tahun . ($t->semester ? ' - ' . $t->semester : '') . $unitLabel . $statusLabel;
}

// 6. Data Kelas
$queryKelas = Kelas::find()->orderBy(['nama_kelas' => SORT_ASC]);
if (!empty($model->unit_id)) {
    $queryKelas->andWhere(['unit_id' => $model->unit_id]);
}
$kelasList = ArrayHelper::map($queryKelas->all(), 'id', 'nama_kelas');
?>

<div class="soal-ujian-form">
    <?php $form = ActiveForm::begin([
        'options' => ['enctype' => 'multipart/form-data', 'id' => 'form-soal-ujian'],
        'enableClientValidation' => true,
    ]); ?>

    <?php
    $req = Yii::$app->request;
    $ref = $req->get('ref');
    if (!empty($ref)): ?>
        <input type="hidden" name="ref" value="<?= Html::encode($ref) ?>">
    <?php endif; ?>
    <?php foreach (['unit_id', 'tahun_akademik_id', 'semester', 'jenis_ujian', 'status', 'q'] as $p): ?>
        <?php if ($req->get($p) !== null && $req->get($p) !== ''): ?>
            <input type="hidden" name="<?= $p ?>" value="<?= Html::encode($req->get($p)) ?>">
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="row">
        <!-- Kolom Kiri: Metadata Soal -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 me-3">
                            <i class="fas fa-file-signature fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="card-title fw-bold mb-0">Informasi Naskah Soal</h5>
                            <small class="text-muted">Isi identitas naskah ujian secara lengkap dan akurat</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <!-- Unit & Tahun -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'unit_id')->dropDownList($unitList, [
                                'class' => 'form-select select2',
                                'id' => 'select-unit',
                                'prompt' => '-- Pilih Unit Pendidikan --',
                            ])->label('Unit Pendidikan <span class="text-danger">*</span>') ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'tahun_akademik_id')->dropDownList($tahunList, [
                                'class' => 'form-select',
                                'prompt' => '-- Pilih Tahun Ajaran --',
                            ])->label('Tahun Akademik') ?>
                        </div>
                    </div>

                    <!-- Jenis Ujian & Semester -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'jenis_ujian')->dropDownList(SoalUjian::getJenisUjianList(), [
                                'class' => 'form-select fw-bold text-primary',
                            ])->label('Jenis Ujian <span class="text-danger">*</span>') ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'semester')->dropDownList(SoalUjian::getSemesterList(), [
                                'class' => 'form-select',
                            ])->label('Semester <span class="text-danger">*</span>') ?>
                        </div>
                    </div>

                    <!-- Guru Pengampu & Mata Pelajaran -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <?php if ($guru && !$isPrivileged): ?>
                                <?= $form->field($model, 'guru_id')->hiddenInput()->label(false) ?>
                                <label class="form-label text-muted">Guru Pengampu</label>
                                <input type="text" class="form-control bg-light" value="<?= Html::encode($guru->nama_lengkap) ?>" readonly>
                            <?php else: ?>
                                <?= $form->field($model, 'guru_id')->dropDownList($guruList, [
                                    'class' => 'form-select select2',
                                    'id' => 'select-guru',
                                    'prompt' => '-- Pilih Guru Pengampu --',
                                ])->label('Guru Pengampu <span class="text-danger">*</span>') ?>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'mata_pelajaran_id')->dropDownList($mapelList, [
                                'class' => 'form-select select2',
                                'id' => 'select-mapel',
                                'prompt' => '-- Pilih Mata Pelajaran --',
                            ])->label('Mata Pelajaran <span class="text-danger">*</span>') ?>
                        </div>
                    </div>

                    <!-- Judul Naskah Soal -->
                    <div class="mb-3">
                        <?= $form->field($model, 'judul')->textInput([
                            'maxlength' => true,
                            'placeholder' => 'Contoh: Naskah Soal UTS Fiqih Kelas 7 Semester Ganjil',
                            'class' => 'form-control form-control-lg fw-semibold',
                        ])->label('Judul Naskah Soal <span class="text-danger">*</span>') ?>
                    </div>

                    <!-- Tipe Soal & Jumlah Soal -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'tipe_soal')->dropDownList(SoalUjian::getTipeSoalList(), [
                                'class' => 'form-select',
                            ])->label('Bentuk / Tipe Soal') ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'jumlah_soal')->textInput([
                                'type' => 'number',
                                'min' => 0,
                                'placeholder' => 'Contoh: 40',
                                'class' => 'form-control',
                            ])->label('Jumlah Butir Soal') ?>
                        </div>
                    </div>

                    <!-- Sasaran Kelas (Opsional) -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'tingkat')->textInput([
                                'placeholder' => 'Contoh: 7, 8, IX, atau Aliyah 1',
                                'class' => 'form-control',
                            ])->label('Tingkat / Jenjang Sasaran (Opsional)') ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'kelas_id')->dropDownList($kelasList, [
                                'class' => 'form-select select2',
                                'prompt' => '-- Semua Rombel Tingkat Ini --',
                            ])->label('Khusus Rombel Tertentu (Opsional)') ?>
                        </div>
                    </div>

                    <!-- Catatan untuk Kurikulum -->
                    <div class="mb-2">
                        <?= $form->field($model, 'catatan')->textarea([
                            'rows' => 3,
                            'placeholder' => 'Tuliskan catatan untuk tim kurikulum, misalnya petunjuk cetak, kisi-kisi khusus, alokasi waktu ujian, dll.',
                            'class' => 'form-control',
                        ])->label('Catatan / Petunjuk Cetak (Opsional)') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Berkas / File Upload & Link -->
        <div class="col-lg-5">
            <!-- Box Upload File Soal -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-2 me-3">
                            <i class="fas fa-file-upload fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="card-title fw-bold mb-0">Berkas Naskah Soal</h5>
                            <small class="text-muted">Format Word (DOC/DOCX) atau PDF</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($model->file_soal)): ?>
                        <div class="alert alert-light border d-flex align-items-center justify-content-between p-3 rounded-3 mb-3">
                            <div class="d-flex align-items-center overflow-hidden">
                                <div class="me-3 fs-3 text-primary">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                                <div class="text-truncate">
                                    <div class="fw-bold text-dark text-truncate"><?= Html::encode($model->file_nama_asli ?: basename($model->file_soal)) ?></div>
                                    <small class="text-muted"><?= $model->getFileSizeFormatted() ?></small>
                                </div>
                            </div>
                            <a href="<?= \yii\helpers\Url::to(['download', 'id' => $model->id, 'type' => 'soal']) ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                <i class="fas fa-download"></i> Unduh
                            </a>
                        </div>
                    <?php endif; ?>

                    <?= $form->field($model, 'uploaded_file_soal')->fileInput([
                        'class' => 'form-control',
                        'accept' => '.pdf,.doc,.docx,.rtf,.zip,.rar',
                    ])->label('Unggah Naskah Soal ' . ($model->isNewRecord ? '<span class="text-danger">*</span>' : '(Opsional jika tidak diganti)')) ?>
                    <small class="text-muted d-block mt-1">
                        <i class="fas fa-info-circle me-1"></i> Disarankan menggunakan format <strong>.docx</strong> atau <strong>.pdf</strong> (Maks. 25 MB).
                    </small>
                </div>
            </div>

            <!-- Box Upload Kunci Jawaban -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-success bg-opacity-10 text-success rounded-3 p-2 me-3">
                            <i class="fas fa-key fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="card-title fw-bold mb-0">Kunci Jawaban & Rubrik</h5>
                            <small class="text-muted">Untuk pegangan korektor ujian (Opsional)</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($model->file_kunci)): ?>
                        <div class="alert alert-light border d-flex align-items-center justify-content-between p-3 rounded-3 mb-3">
                            <div class="d-flex align-items-center overflow-hidden">
                                <div class="me-3 fs-3 text-success">
                                    <i class="fas fa-key"></i>
                                </div>
                                <div class="text-truncate">
                                    <div class="fw-bold text-dark text-truncate">Kunci Jawaban Terunggah</div>
                                    <small class="text-muted">Tersimpan aman</small>
                                </div>
                            </div>
                            <a href="<?= \yii\helpers\Url::to(['download', 'id' => $model->id, 'type' => 'kunci']) ?>" class="btn btn-sm btn-outline-success" target="_blank">
                                <i class="fas fa-download"></i> Unduh
                            </a>
                        </div>
                    <?php endif; ?>

                    <?= $form->field($model, 'uploaded_file_kunci')->fileInput([
                        'class' => 'form-control',
                        'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.zip,.rar',
                    ])->label('Unggah Kunci Jawaban / Kisi-kisi') ?>
                    <small class="text-muted d-block mt-1">
                        <i class="fas fa-shield-alt text-success me-1"></i> File kunci jawaban hanya dapat diakses oleh Guru Penyusun dan Administrator/Kurikulum.
                    </small>
                </div>
            </div>

            <!-- Box Link Eksternal -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-info bg-opacity-10 text-info rounded-3 p-2 me-3">
                            <i class="fas fa-external-link-alt fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="card-title fw-bold mb-0">Link Ujian Digital (CBT)</h5>
                            <small class="text-muted">Jika menggunakan Google Form / CBT Online</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?= $form->field($model, 'link_eksternal')->textInput([
                        'placeholder' => 'https://drive.google.com/... atau https://cbt.pesantren.id/...',
                        'class' => 'form-control',
                    ])->label('URL Google Drive / Aplikasi CBT / Quiz') ?>
                </div>
            </div>

            <!-- Tombol Simpan -->
            <div class="card border-0 shadow-sm rounded-4 bg-primary bg-gradient text-white p-4">
                <div class="d-flex align-items-center mb-3">
                    <i class="fas fa-paper-plane fa-2x me-3"></i>
                    <div>
                        <h6 class="fw-bold mb-0">Siap Mengumpulkan Naskah?</h6>
                        <small class="text-white-50">Pastikan butir soal telah diperiksa sebelum dikirim</small>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <?= Html::submitButton('<i class="fas fa-check-circle me-1"></i> Simpan & Kumpulkan Soal', [
                        'class' => 'btn btn-light btn-lg fw-bold text-primary shadow-sm py-2.5',
                    ]) ?>
                    <?php
                    if ($ref === 'monitoring') {
                        $cancelParams = ['monitoring'];
                        foreach (['unit_id', 'tahun_akademik_id', 'semester', 'jenis_ujian', 'status', 'q'] as $p) {
                            $val = $req->get($p);
                            if ($val !== null && $val !== '') {
                                $cancelParams[$p] = $val;
                            }
                        }
                        $cancelUrl = \yii\helpers\Url::to($cancelParams);
                    } else {
                        $cancelUrl = !$model->isNewRecord ? \yii\helpers\Url::to(['view', 'id' => $model->id]) : \yii\helpers\Url::to(['index']);
                    }
                    ?>
                    <a href="<?= $cancelUrl ?>" class="btn btn-outline-light border-0 text-white py-2">
                        <i class="fas fa-arrow-left me-1"></i> Batal & Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<?php
$getOptionsUrl = \yii\helpers\Url::to(['get-unit-options']);
$js = <<<JS
$('#select-unit').on('change', function() {
    var unitId = $(this).val();
    if (!unitId) return;

    var \$btn = $('button[type="submit"]');
    \$btn.prop('disabled', true);

    $.getJSON('{$getOptionsUrl}', {unit_id: unitId}, function(data) {
        // 1. Update Tahun Akademik
        var \$tahun = $('#soalujian-tahun_akademik_id');
        \$tahun.empty().append('<option value="">-- Pilih Tahun Ajaran --</option>');
        $.each(data.tahuns, function(id, name) {
            \$tahun.append($('<option>', {value: id, text: name}));
        });
        if (data.activeTahunId) {
            \$tahun.val(data.activeTahunId);
        }

        // 2. Update Mata Pelajaran
        var \$mapel = $('#select-mapel');
        \$mapel.empty().append('<option value="">-- Pilih Mata Pelajaran --</option>');
        $.each(data.mapels, function(id, name) {
            \$mapel.append($('<option>', {value: id, text: name}));
        });
        if (typeof \$mapel.select2 === 'function') {
            \$mapel.trigger('change.select2');
        }

        // 3. Update Kelas
        var \$kelas = $('#soalujian-kelas_id');
        \$kelas.empty().append('<option value="">-- Semua Rombel Tingkat Ini --</option>');
        $.each(data.kelas, function(id, name) {
            \$kelas.append($('<option>', {value: id, text: name}));
        });
        if (typeof \$kelas.select2 === 'function') {
            \$kelas.trigger('change.select2');
        }

        // 4. Update Guru (jika ada)
        var \$guru = $('#select-guru');
        if (\$guru.length) {
            \$guru.empty().append('<option value="">-- Pilih Guru Pengampu --</option>');
            $.each(data.gurus, function(id, name) {
                \$guru.append($('<option>', {value: id, text: name}));
            });
            if (typeof \$guru.select2 === 'function') {
                \$guru.trigger('change.select2');
            }
        }
    }).always(function() {
        \$btn.prop('disabled', false);
    });
});
JS;
$this->registerJs($js);
?>
