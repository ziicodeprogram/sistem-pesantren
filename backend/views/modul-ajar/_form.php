<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\UnitPendidikan;
use common\models\MataPelajaran;
use common\models\Kelas;
use common\models\Guru;
use common\models\Pengampu;
use common\models\ModulAjar;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var common\models\ModulAjar $model */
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

// ========================================================
// 1. TENTUKAN UNIT YANG DIIZINKAN (ANTI-BOCOR DATA)
// ========================================================
$allowedUnitIds = [];
if ($isSuperadmin) {
    $allowedUnitIds = null; // Akses semua unit
} elseif ($guru) {
    $guruUnitIds = !empty($guru->unit_id) ? [$guru->unit_id] : [];
    $extraUnits = (new \yii\db\Query())->select('unit_id')->from('guru_unit')->where(['guru_id' => $guru->id])->column();
    $pengampuUnits = Pengampu::find()->where(['guru_id' => $guru->id])->select('unit_id')->distinct()->column();
    $allowedUnitIds = array_unique(array_filter(array_merge($guruUnitIds, $extraUnits, $pengampuUnits)));
    if (empty($allowedUnitIds) && !empty($userUnitId) && $userUnitId > 0) {
        $allowedUnitIds = [$userUnitId];
    }
} elseif (!empty($userUnitId) && $userUnitId > 0) {
    $allowedUnitIds = [$userUnitId];
}

// Set default unit_id jika data baru
if ($model->isNewRecord && empty($model->unit_id)) {
    if (!empty($allowedUnitIds)) {
        $model->unit_id = reset($allowedUnitIds);
    }
}

// ========================================================
// 2. DATA UNIT PENDIDIKAN
// ========================================================
if ($isSuperadmin) {
    $unitList = ArrayHelper::map(UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all(), 'id', 'nama_unit');
} else {
    $unitList = ArrayHelper::map(UnitPendidikan::find()->where(['id' => $allowedUnitIds])->orderBy(['id' => SORT_ASC])->all(), 'id', 'nama_unit');
}

// ========================================================
// 3. DATA MATA PELAJARAN (ANTI-BOCOR)
// ========================================================
$queryMapel = MataPelajaran::find()->where(['status_aktif' => 1]);
if (!$isSuperadmin) {
    if ($guru) {
        $assignedMapelIds = Pengampu::find()->where(['guru_id' => $guru->id])->select('mata_pelajaran_id')->distinct()->column();
        if (!empty($assignedMapelIds) && !empty($allowedUnitIds)) {
            $queryMapel->andWhere(['or', ['id' => $assignedMapelIds], ['unit_id' => $allowedUnitIds]]);
        } elseif (!empty($allowedUnitIds)) {
            $queryMapel->andWhere(['unit_id' => $allowedUnitIds]);
        } elseif (!empty($assignedMapelIds)) {
            $queryMapel->andWhere(['id' => $assignedMapelIds]);
        }
    } else {
        $queryMapel->andWhere(['or', ['unit_id' => $allowedUnitIds], ['is', 'unit_id', null]]);
    }
}
$mapelModels = $queryMapel->orderBy(['unit_id' => SORT_ASC, 'nama_mapel' => SORT_ASC])->all();
$mapelOptions = [];
foreach ($mapelModels as $m) {
    $unitName = $m->unit ? $m->unit->nama_unit : '';
    $suffix = ($isSuperadmin && $unitName) ? " [{$unitName}]" : '';
    $mapelOptions[$m->id] = [
        'nama' => $m->nama_mapel . $suffix,
        'unit_id' => $m->unit_id,
    ];
}

// ========================================================
// 4. DATA KELAS / ROMBEL SPESIFIK (ANTI-BOCOR)
// ========================================================
$queryKelas = Kelas::find();
if (!$isSuperadmin) {
    if ($guru) {
        $assignedKelasIds = Pengampu::find()->where(['guru_id' => $guru->id])->select('kelas_id')->distinct()->column();
        if (!empty($assignedKelasIds) && !empty($allowedUnitIds)) {
            $queryKelas->andWhere(['or', ['id' => $assignedKelasIds], ['unit_id' => $allowedUnitIds]]);
        } elseif (!empty($allowedUnitIds)) {
            $queryKelas->andWhere(['unit_id' => $allowedUnitIds]);
        } elseif (!empty($assignedKelasIds)) {
            $queryKelas->andWhere(['id' => $assignedKelasIds]);
        }
    } else {
        $queryKelas->andWhere(['unit_id' => $allowedUnitIds]);
    }
}
$kelasModels = $queryKelas->orderBy(['unit_id' => SORT_ASC, 'nama_kelas' => SORT_ASC])->all();
$kelasOptions = [];
foreach ($kelasModels as $k) {
    $unitName = $k->unit ? $k->unit->nama_unit : '';
    $suffix = ($isSuperadmin && $unitName) ? " ({$unitName})" : '';
    $kelasOptions[$k->id] = [
        'nama' => $k->nama_kelas . $suffix,
        'unit_id' => $k->unit_id,
    ];
}

// ========================================================
// 5. DATA TINGKAT SASARAN (SESUAI UNIT)
// ========================================================
$targetUnitId = $model->unit_id ?: (!empty($allowedUnitIds) ? reset($allowedUnitIds) : null);
$tingkatList = ModulAjar::getTingkatListForUnit($targetUnitId);

// ========================================================
// 6. GURU LIST (UNTUK SUPERADMIN / PRIVILEGED)
// ========================================================
$queryGuru = Guru::find()->where(['status_aktif' => 1]);
if (!$isSuperadmin && !empty($allowedUnitIds)) {
    $queryGuru->leftJoin('guru_unit', 'guru_unit.guru_id = guru.id')
              ->andWhere(['or', ['guru.unit_id' => $allowedUnitIds], ['guru_unit.unit_id' => $allowedUnitIds]])
              ->distinct();
}
$guruList = ArrayHelper::map($queryGuru->orderBy(['nama_lengkap' => SORT_ASC])->all(), 'id', 'nama_lengkap');
?>

<div class="modul-ajar-form card shadow-sm border-0" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <h5 class="fw-bold text-dark mb-0">
            <i class="fas fa-book-reader text-primary me-2"></i>Formulir Unggah / Simpan Modul Ajar Guru
        </h5>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill">
            <i class="fas fa-cloud-upload-alt me-1"></i> Penyimpanan Materi Ajar Digital
        </span>
    </div>
    <div class="card-body p-4">
        <?php $form = ActiveForm::begin([
            'options' => ['enctype' => 'multipart/form-data'],
            'id' => 'form-modul-ajar'
        ]); ?>

        <div class="row g-4">
            <!-- 1. Informasi Utama Modul -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-primary text-white px-2 py-1 mb-2">Langkah 1: Identitas Modul Ajar</span>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <?= $form->field($model, 'judul')->textInput([
                                'maxlength' => true,
                                'placeholder' => 'Contoh: Modul Ajar Bab 1: Fiqih Thaharah dan Bersuci / Matematika Aljabar',
                                'class' => 'form-control form-control-lg fw-bold',
                                'autofocus' => true
                            ])->label('Judul Modul Ajar / Materi Pembelajaran <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-md-4">
                            <?php if ($isPrivileged && !$guru): ?>
                                <?= $form->field($model, 'guru_id')->dropDownList(
                                    $guruList,
                                    ['class' => 'form-select form-select-lg', 'prompt' => '-- Pilih Guru Pengampu --']
                                )->label('Guru Pengampu <span class="text-danger">*</span>') ?>
                            <?php else: ?>
                                <?= $form->field($model, 'guru_id')->hiddenInput(['value' => $guru ? $guru->id : $model->guru_id])->label(false) ?>
                                <label class="form-label fw-semibold">Guru Pengampu</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="fas fa-chalkboard-teacher text-primary"></i></span>
                                    <input type="text" class="form-control form-control-lg bg-light" readonly value="<?= Html::encode($guru ? $guru->nama_lengkap : ($model->guru ? $model->guru->nama_lengkap : 'Saya')) ?>">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="modulajar-mata_pelajaran_id">Mata Pelajaran <span class="text-danger">*</span></label>
                                <select id="modulajar-mata_pelajaran_id" name="ModulAjar[mata_pelajaran_id]" class="form-select form-select-lg" required>
                                    <option value="">-- Pilih Mata Pelajaran --</option>
                                    <?php foreach ($mapelOptions as $mId => $mData): ?>
                                        <option value="<?= $mId ?>" data-unit="<?= $mData['unit_id'] ?>" <?= ($model->mata_pelajaran_id == $mId) ? 'selected' : '' ?>>
                                            <?= Html::encode($mData['nama']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text text-muted small"><i class="fas fa-check-circle text-success me-1"></i> Disaring khusus mata pelajaran yang sesuai penugasan Anda.</div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <?php if (!$isSuperadmin && count($unitList) <= 1): ?>
                                <?= $form->field($model, 'unit_id')->hiddenInput(['value' => $model->unit_id ?: reset($allowedUnitIds), 'id' => 'modulajar-unit_id'])->label(false) ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Unit Pendidikan</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><i class="fas fa-school text-primary"></i></span>
                                        <input type="text" class="form-control form-control-lg bg-light" readonly value="<?= Html::encode(!empty($unitList) ? reset($unitList) : 'Unit Terikat') ?>">
                                    </div>
                                    <div class="form-text text-muted small"><i class="fas fa-lock text-secondary me-1"></i> Terkunci sesuai unit penugasan akun Anda.</div>
                                </div>
                            <?php else: ?>
                                <?= $form->field($model, 'unit_id')->dropDownList(
                                    $unitList,
                                    ['class' => 'form-select form-select-lg', 'id' => 'modulajar-unit_id', 'prompt' => '-- Pilih Unit Pendidikan --']
                                )->label('Unit Pendidikan <span class="text-danger">*</span>') ?>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'semester')->dropDownList(
                                ModulAjar::getSemesterList(),
                                ['class' => 'form-select form-select-lg']
                            )->label('Semester') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Target Sasaran Siswa -->
            <div class="col-12">
                <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                    <span class="badge bg-purple text-white px-2 py-1 mb-2" style="background:#7c3aed !important;">
                        <i class="fas fa-layer-group me-1"></i> Langkah 2: Tingkat & Sasaran Kelas
                    </span>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'tingkat')->dropDownList(
                                $tingkatList,
                                ['class' => 'form-select form-select-lg', 'id' => 'modulajar-tingkat']
                            )->label('Tingkat Kelas Sasaran <span class="text-danger">*</span>')
                             ->hint('<small class="text-muted"><i class="fas fa-filter text-primary me-1"></i> Pilihan tingkat disesuaikan otomatis dengan jenjang unit pendidikan Anda.</small>') ?>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="modulajar-kelas_id">Khusus Rombel Spesifik (Opsional)</label>
                                <select id="modulajar-kelas_id" name="ModulAjar[kelas_id]" class="form-select form-select-lg">
                                    <option value="">-- Berlaku Untuk Seluruh Rombel pada Tingkat Ini --</option>
                                    <?php foreach ($kelasOptions as $kId => $kData): ?>
                                        <option value="<?= $kId ?>" data-unit="<?= $kData['unit_id'] ?>" <?= ($model->kelas_id == $kId) ? 'selected' : '' ?>>
                                            <?= Html::encode($kData['nama']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text text-muted small"><i class="fas fa-shield-alt text-success me-1"></i> Hanya menampilkan rombel kelas di unit Anda. Kosongkan jika materi berlaku untuk semua kelas.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Berkas Modul & Link Materi Digital -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-success text-white px-2 py-1 mb-2">Langkah 3: File Dokumen & Link Tambahan</span>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'file_dokumen')->fileInput([
                                'class' => 'form-control form-control-lg'
                            ])->label('Upload Berkas Dokumen (PDF, Word, PPTX, Excel, ZIP)')
                              ->hint('<small class="text-muted"><i class="fas fa-info-circle text-primary me-1"></i> Format: .pdf, .docx, .pptx, .xlsx, .zip. Maksimum 30 MB.</small>') ?>

                            <?php if (!empty($model->file_path)): ?>
                                <div class="alert alert-light border rounded-3 py-2 px-3 mt-2 d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <?= $model->getFileIcon() ?>
                                        <div>
                                            <span class="fw-semibold text-dark d-block"><?= Html::encode($model->file_nama_asli ?: basename($model->file_path)) ?></span>
                                            <small class="text-muted"><?= $model->getFileSizeFormatted() ?></small>
                                        </div>
                                    </div>
                                    <span class="badge bg-secondary text-white">File Saat Ini</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'link_eksternal')->textInput([
                                'placeholder' => 'https://drive.google.com/... atau https://canva.com/... atau video materi',
                                'class' => 'form-control form-control-lg'
                            ])->label('Link Eksternal Materi Tambahan (Opsional)')
                              ->hint('<small class="text-muted">Masukkan tautan Google Drive, Canva Presentation, atau YouTube jika materi berukuran besar atau interaktif.</small>') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Deskripsi & Pengaturan Berbagi -->
            <div class="col-12">
                <div class="p-3 bg-light rounded-3">
                    <span class="badge bg-secondary text-white px-2 py-1 mb-2">Langkah 4: Rincian Materi & Status Publikasi</span>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <?= $form->field($model, 'deskripsi')->textarea([
                                'rows' => 4,
                                'placeholder' => 'Rincian materi ajar, tujuan pembelajaran (TP), petunjuk belajar untuk santri, atau catatan referensi...',
                                'class' => 'form-control'
                            ])->label('Rincian / Capaian Pembelajaran / Catatan (Opsional)') ?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'status_publikasi')->dropDownList(
                                ModulAjar::getStatusPublikasiList(),
                                ['class' => 'form-select form-select-lg']
                            )->label('Status Akses / Berbagi <span class="text-danger">*</span>')
                             ->hint('<small class="text-muted">Jika publik, guru lain & santri dapat mengunduh materi ini sebagai bank ilmu.</small>') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Batal / Kembali', ['index'], [
                'class' => 'btn btn-outline-secondary px-4'
            ]) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Modul Ajar', [
                'class' => 'btn btn-primary btn-lg px-4 shadow-sm fw-bold'
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

<?php
// JS Handler untuk sinkronisasi dropdown unit jika pengguna adalah Superadmin
$tingkatMaps = [
    1 => ModulAjar::getTingkatListForUnit(1),
    2 => ModulAjar::getTingkatListForUnit(2),
    3 => ModulAjar::getTingkatListForUnit(3),
    4 => ModulAjar::getTingkatListForUnit(4),
    5 => ModulAjar::getTingkatListForUnit(5),
    6 => ModulAjar::getTingkatListForUnit(6),
];
$tingkatJson = Json::htmlEncode($tingkatMaps);
$currentTingkat = $model->tingkat ?: 'semua';

$js = <<<JS
(function() {
    var tingkatPerUnit = {$tingkatJson};
    var unitSelect = document.getElementById('modulajar-unit_id');
    var tingkatSelect = document.getElementById('modulajar-tingkat');
    var mapelSelect = document.getElementById('modulajar-mata_pelajaran_id');
    var kelasSelect = document.getElementById('modulajar-kelas_id');

    function syncDropdowns(selectedUnit) {
        if (!selectedUnit) return;

        // 1. Perbarui opsi Tingkat
        if (tingkatSelect && tingkatPerUnit[selectedUnit]) {
            var opts = tingkatPerUnit[selectedUnit];
            var currentVal = tingkatSelect.value;
            tingkatSelect.innerHTML = '';
            for (var key in opts) {
                if (opts.hasOwnProperty(key)) {
                    var opt = document.createElement('option');
                    opt.value = key;
                    opt.textContent = opts[key];
                    if (key === currentVal) opt.selected = true;
                    tingkatSelect.appendChild(opt);
                }
            }
        }

        // 2. Filter opsi Mapel
        if (mapelSelect) {
            var mapelOpts = mapelSelect.querySelectorAll('option');
            mapelOpts.forEach(function(opt) {
                if (!opt.value) return; // Prompt option
                var uId = opt.getAttribute('data-unit');
                if (!uId || uId == selectedUnit) {
                    opt.style.display = '';
                    opt.disabled = false;
                } else {
                    opt.style.display = 'none';
                    opt.disabled = true;
                }
            });
            // Jika option terpilih sekarang tersembunyi, reset pilihan
            var selectedMapel = mapelSelect.options[mapelSelect.selectedIndex];
            if (selectedMapel && selectedMapel.disabled) {
                mapelSelect.value = '';
            }
        }

        // 3. Filter opsi Kelas
        if (kelasSelect) {
            var kelasOpts = kelasSelect.querySelectorAll('option');
            kelasOpts.forEach(function(opt) {
                if (!opt.value) return; // Prompt option
                var uId = opt.getAttribute('data-unit');
                if (!uId || uId == selectedUnit) {
                    opt.style.display = '';
                    opt.disabled = false;
                } else {
                    opt.style.display = 'none';
                    opt.disabled = true;
                }
            });
            var selectedKelas = kelasSelect.options[kelasSelect.selectedIndex];
            if (selectedKelas && selectedKelas.disabled) {
                kelasSelect.value = '';
            }
        }
    }

    if (unitSelect) {
        unitSelect.addEventListener('change', function() {
            syncDropdowns(this.value);
        });
        if (unitSelect.value) {
            syncDropdowns(unitSelect.value);
        }
    }
})();
JS;
$this->registerJs($js);
?>
