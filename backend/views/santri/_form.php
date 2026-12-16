<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;
use common\models\Kelas;
use common\components\WilayahHelper;

/* @var $this yii\web\View */
/* @var $model common\models\Santri */
/* @var $form yii\widgets\ActiveForm */

// 🌟 REGISTER ASSET SELECT2 & WILAYAH DROPDOWN 🌟
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['depends' => [\yii\web\JqueryAsset::class]]);
\common\assets\WilayahAsset::register($this);

$wilayahHierarchy = WilayahHelper::getHierarchyForModel($model);

// ========================================================
// SENSOR MULTI-TENANCY 
// ========================================================
$user = Yii::$app->user->identity;
$roleUser = strtolower(trim((string)$user->role));
$isSuperadmin = ($roleUser == '1' || $roleUser === 'admin' || $roleUser === 'superadmin');

$userUnitId = null;
if (strpos($roleUser, 'admin_') === 0) {
    $userUnitId = (int)str_replace('admin_', '', $roleUser);
} elseif (isset($user->unit_id) && $user->unit_id != '') {
    $userUnitId = $user->unit_id;
} elseif (method_exists($user, 'getMappedUnitId')) {
    $userUnitId = $user->getMappedUnitId();
}
$pesantrenUnitIdRole = \common\models\User::resolvePesantrenUnitId();
$isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $roleUser === 'admin_madin' || $roleUser === 'admin_pondok' || (int)$userUnitId === $pesantrenUnitIdRole));
$isAdminFormal = (!$isSuperadmin && !$isAdminMadin);
$tahunMasukSekolahOptions = \common\models\Santri::getTahunMasukSekolahOptions();

$queryUnit = UnitPendidikan::find()->orderBy(['id' => SORT_ASC]);
if (!$isSuperadmin && $userUnitId !== null) {
    $queryUnit->where(['id' => $userUnitId]);
}
$dataUnit = ArrayHelper::map($queryUnit->all(), 'id', 'nama_unit');

// Peta seluruh kelas dikelompokkan per unit_id agar dropdown kelas_id menyesuaikan unit_id yang dipilih
$queryAllKelas = Kelas::find()->with('unit')->orderBy(['nama_kelas' => SORT_ASC]);
if (!$isSuperadmin && $userUnitId !== null && $userUnitId != 3) {
    $queryAllKelas->andWhere(['unit_id' => $userUnitId]);
}
$kelasByUnitMap = [];
foreach ($queryAllKelas->all() as $klsItem) {
    $uKey = (string)$klsItem->unit_id;
    if (!isset($kelasByUnitMap[$uKey])) {
        $kelasByUnitMap[$uKey] = [];
    }
    $kelasByUnitMap[$uKey][] = [
        'id' => (int)$klsItem->id,
        'nama' => $klsItem->nama_kelas . ($klsItem->unit ? ' - ' . $klsItem->unit->nama_unit : ''),
    ];
}

// Daftar kelas awal sesuai unit_id yang terpilih saat ini (atau kosong bila belum memilih unit)
$selectedUnitKey = !empty($model->unit_id) ? (string)$model->unit_id : (!$isSuperadmin && $userUnitId ? (string)$userUnitId : '');
$dataKelas = [];
if ($selectedUnitKey !== '' && isset($kelasByUnitMap[$selectedUnitKey])) {
    foreach ($kelasByUnitMap[$selectedUnitKey] as $kOpt) {
        $dataKelas[$kOpt['id']] = $kOpt['nama'];
    }
} elseif (!empty($model->kelas_id)) {
    $existingKelas = Kelas::findOne((int)$model->kelas_id);
    if ($existingKelas) {
        $dataKelas[$existingKelas->id] = $existingKelas->nama_kelas . ($existingKelas->unit ? ' - ' . $existingKelas->unit->nama_unit : '');
    }
}

// ========================================================
// DETEKSI PAKET LANGGANAN SAAS (SEKOLAH / PESANTREN / YAYASAN)
// ========================================================
$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

// Fitur Kode Santri & Komplek selalu aktif di form data santri
$showKodeSantri = true;
$kodeSantriOptions = \common\models\Santri::getKodeSantriOptions();
$komplekOptions = \common\models\Santri::getKomplekOptions();
if (!empty($model->komplek) && !isset($komplekOptions[$model->komplek])) {
    $komplekOptions[$model->komplek] = $model->komplek;
}

// Default unit untuk pesantren jika hanya paket pesantren
$pesantrenUnit = UnitPendidikan::find()->where(['id' => 3])->orWhere(['ilike', 'nama_unit', 'Diniyah'])->orWhere(['ilike', 'nama_unit', 'Pesantren'])->one();
$defaultPesantrenUnitId = $pesantrenUnit ? $pesantrenUnit->id : 3;

if ($model->isNewRecord || empty($model->status_mukim)) {
    if ($isPesantrenOnly) {
        $model->status_mukim = 'Mukim';
    } elseif ($isSekolahOnly) {
        $model->status_mukim = 'Non-Mukim';
    }
}
if ($isPesantrenOnly && ($model->isNewRecord || empty($model->unit_id))) {
    $model->unit_id = $defaultPesantrenUnitId;
}

// Ambil khusus kelas Madin untuk opsi
$dataKelasMadin = ArrayHelper::map(Kelas::find()->where(['unit_id' => 3])->all(), 'id', 'nama_kelas');

// Data Kamar dari Manajemen Kamar
$dataKamarOptions = \common\models\Kamar::getDropdownList();
$dataKamarMap = \common\models\Kamar::getDropdownMap();

// Data Tingkatan Mengaji Al-Qur'an resmi
$dataTingkatanQuran = \common\models\Santri::getTingkatanQuranOptions();
if (!empty($model->tingkatan_quran) && !isset($dataTingkatanQuran[$model->tingkatan_quran])) {
    $dataTingkatanQuran[$model->tingkatan_quran] = $model->tingkatan_quran;
}
?>

<div class="santri-form">

    <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
    <?php if (!$model->isNewRecord): ?>
        <?= Html::activeHiddenInput($model, 'lock_version') ?>
    <?php endif; ?>

    <div class="card card-outline card-primary shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-user-graduate mr-2"></i> Formulir Lengkap Data Santri
            </h3>
        </div>
        
        <div class="card-body p-0">
            <!-- 🌟 NAV TABS BIAR FORM RAPI 🌟 -->
            <ul class="nav nav-tabs p-3 bg-light" id="form-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold" data-toggle="pill" href="#tab-pribadi" role="tab"><i class="fas fa-id-card text-primary mr-1"></i> 1. Identitas & Fisik</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-alamat" role="tab"><i class="fas fa-map-marked-alt text-success mr-1"></i> 2. Alamat Asal</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-ortu" role="tab"><i class="fas fa-user-friends text-warning mr-1"></i> 3. Data Orang Tua</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-akademik" role="tab"><i class="fas fa-graduation-cap text-info mr-1"></i> <?= $isSekolahOnly ? '4. Data Siswa & Akademik' : ($isPesantrenOnly ? '4. Akademik & Asrama Santri' : '4. Akademik & Asrama') ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-dokumen" role="tab"><i class="fas fa-folder-open text-danger mr-1"></i> 5. Dokumen & Berkas</a>
                </li>
            </ul>

            <div class="tab-content p-4">
                
                <!-- ======================================= -->
                <!-- TAB 1: IDENTITAS PRIBADI & KESEHATAN    -->
                <!-- ======================================= -->
                <div class="tab-pane fade show active" id="tab-pribadi" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 border-right pr-4">
                            
                            <!-- 🌟 UPLOAD FOTO 🌟 -->
                            <div class="form-group mb-4 p-3 bg-light border rounded text-center">
                                <?php if (!$model->isNewRecord && $model->foto): ?>
                                    <div class="mb-2">
                                        <?= Html::img('@web/uploads/santri/' . $model->foto, ['class' => 'img-thumbnail shadow-sm', 'style' => 'height: 120px; object-fit: cover; border-radius: 8px;']) ?>
                                    </div>
                                <?php endif; ?>
                                <?= $form->field($model, 'foto')->fileInput(['class' => 'form-control-file btn btn-sm btn-outline-secondary w-100'])->label('Upload / Ganti Foto Santri') ?>
                                <small class="text-muted">*Format JPG/PNG (Maks: 2MB)</small>
                            </div>

                            <?= $form->field($model, 'nis')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'nisn')->textInput(['maxlength' => true]) ?>
                            
                            <!-- 🌟 KODE SANTRI (CA, CB, A, B) 🌟 -->
                            <?php if ($showKodeSantri): ?>
                                <?= $form->field($model, 'kode_santri')->dropDownList(
                                    $kodeSantriOptions,
                                    ['prompt' => '-- Pilih Kode Santri --', 'class' => 'form-control']
                                )->label('Kode Santri') ?>
                            <?php endif; ?>
                            
                            <?= $form->field($model, 'no_kk')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'nama_lengkap')->textInput(['maxlength' => true]) ?>
                        </div>
                        
                        <div class="col-md-6 pl-4">
                            <div class="row">
                                <div class="col-6"><?= $form->field($model, 'tempat_lahir')->textInput(['maxlength' => true]) ?></div>
                                <div class="col-6"><?= $form->field($model, 'tanggal_lahir')->textInput(['type' => 'date']) ?></div>
                            </div>
                            
                            <!-- 🌟 JENIS KELAMIN (L / P) 🌟 -->
                            <?= $form->field($model, 'jenis_kelamin')->dropDownList(['L' => 'Laki-laki', 'P' => 'Perempuan'], ['prompt' => '-- Pilih --']) ?>

                            <div class="row">
                                <div class="col-6"><?= $form->field($model, 'anak_ke')->textInput(['type' => 'number']) ?></div>
                                <div class="col-6"><?= $form->field($model, 'jumlah_saudara')->textInput(['type' => 'number']) ?></div>
                            </div>

                            <!-- 🌟 BLOK PRESTASI & PENYAKIT 🌟 -->
                            <div class="p-3 bg-light border rounded mt-3 mb-3">
                                <h6 class="font-weight-bold text-info"><i class="fas fa-medal mr-1"></i> Catatan Khusus</h6>
                                <?= $form->field($model, 'kategori_prestasi')->dropDownList([
                                    '' => '-- Pilih Kategori (Bila Ada) --',
                                    'Akademik' => 'Akademik (Sains, Olimpiade, dll)',
                                    'Olahraga' => 'Olahraga (Pencak Silat, Futsal, dll)',
                                    'Kesenian' => 'Kesenian (Kaligrafi, Pramuka, dll)',
                                    'Keagamaan' => 'Keagamaan (Tahfidz, MTQ, Kitab, dll)',
                                    'Lainnya' => 'Lainnya'
                                ]) ?>
                                <?= $form->field($model, 'prestasi')->textInput(['maxlength' => true, 'placeholder' => 'Nama Penghargaan / Prestasi']) ?>
                                <?= $form->field($model, 'riwayat_penyakit')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: Asma / Maag / Tidak Ada'])->label('Riwayat Penyakit <small class="text-danger">(Wajib diisi walau "Tidak Ada")</small>') ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ======================================= -->
                <!-- TAB 2: ALAMAT LENGKAP                   -->
                <!-- ======================================= -->
                <div class="tab-pane fade" id="tab-alamat" role="tabpanel">
                    <div class="alert alert-info py-2 px-3 shadow-sm mb-4 small" style="border-radius: 8px;">
                        <i class="fas fa-info-circle mr-1"></i> <b>Panduan Pengisian:</b> Pilih <b>Provinsi</b> terlebih dahulu, kemudian <b>Kabupaten/Kota</b>, <b>Kecamatan</b>, dan <b>Desa/Kelurahan</b> akan menyesuaikan otomatis secara berurutan sesuai data wilayah resmi di Indonesia.
                    </div>
                    <div class="row">
                        <!-- KOLOM KIRI: WILAYAH ADMINISTRATIF RESMI (DROPDOWN) -->
                        <div class="col-md-6 border-right pr-4">
                            <h6 class="font-weight-bold text-success border-bottom pb-2 mb-3">
                                <i class="fas fa-map-marked-alt mr-1"></i> Wilayah Administratif (Data Indonesia)
                            </h6>
                            
                            <!-- 1. PROVINSI -->
                            <div class="form-group mb-3">
                                <label class="control-label font-weight-bold" for="santri-provinsi">Provinsi</label>
                                <select id="santri-provinsi" name="Santri[provinsi]" class="form-control form-select select2-wilayah" style="width: 100%;">
                                    <option value="">-- Pilih Provinsi --</option>
                                    <?php foreach ($wilayahHierarchy['provinces'] as $p): ?>
                                        <option value="<?= Html::encode($p['name']) ?>" data-id="<?= Html::encode($p['id']) ?>" <?= (strcasecmp($p['name'], $wilayahHierarchy['selectedProvName']) === 0 || $p['id'] == $wilayahHierarchy['selectedProvId']) ? 'selected' : '' ?>>
                                            <?= Html::encode($p['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 2. KABUPATEN / KOTA -->
                            <div class="form-group mb-3">
                                <label class="control-label font-weight-bold" for="santri-kota_kabupaten">Kabupaten / Kota</label>
                                <select id="santri-kota_kabupaten" name="Santri[kota_kabupaten]" class="form-control form-select select2-wilayah" style="width: 100%;" <?= empty($wilayahHierarchy['regencies']) ? 'disabled' : '' ?>>
                                    <option value="">-- <?= empty($wilayahHierarchy['regencies']) ? 'Pilih Provinsi Terlebih Dahulu' : 'Pilih Kabupaten/Kota' ?> --</option>
                                    <?php foreach ($wilayahHierarchy['regencies'] as $r): ?>
                                        <option value="<?= Html::encode($r['name']) ?>" data-id="<?= Html::encode($r['id']) ?>" <?= (strcasecmp($r['name'], $wilayahHierarchy['selectedRegName']) === 0 || $r['id'] == $wilayahHierarchy['selectedRegId']) ? 'selected' : '' ?>>
                                            <?= Html::encode($r['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 3. KECAMATAN -->
                            <div class="form-group mb-3">
                                <label class="control-label font-weight-bold" for="santri-kecamatan">Kecamatan</label>
                                <select id="santri-kecamatan" name="Santri[kecamatan]" class="form-control form-select select2-wilayah" style="width: 100%;" <?= empty($wilayahHierarchy['districts']) ? 'disabled' : '' ?>>
                                    <option value="">-- <?= empty($wilayahHierarchy['districts']) ? 'Pilih Kabupaten Terlebih Dahulu' : 'Pilih Kecamatan' ?> --</option>
                                    <?php foreach ($wilayahHierarchy['districts'] as $d): ?>
                                        <option value="<?= Html::encode($d['name']) ?>" data-id="<?= Html::encode($d['id']) ?>" <?= (strcasecmp($d['name'], $wilayahHierarchy['selectedDistName']) === 0 || $d['id'] == $wilayahHierarchy['selectedDistId']) ? 'selected' : '' ?>>
                                            <?= Html::encode($d['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 4. DESA / KELURAHAN -->
                            <div class="form-group mb-3">
                                <label class="control-label font-weight-bold" for="santri-desa_kelurahan">Desa / Kelurahan</label>
                                <select id="santri-desa_kelurahan" name="Santri[desa_kelurahan]" class="form-control form-select select2-wilayah" style="width: 100%;" <?= empty($wilayahHierarchy['villages']) ? 'disabled' : '' ?>>
                                    <option value="">-- <?= empty($wilayahHierarchy['villages']) ? 'Pilih Kecamatan Terlebih Dahulu' : 'Pilih Desa/Kelurahan' ?> --</option>
                                    <?php foreach ($wilayahHierarchy['villages'] as $v): ?>
                                        <option value="<?= Html::encode($v['name']) ?>" data-id="<?= Html::encode($v['id']) ?>" <?= (strcasecmp($v['name'], $wilayahHierarchy['selectedVillName']) === 0) ? 'selected' : '' ?>>
                                            <?= Html::encode($v['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- KOLOM KANAN: DETAIL DOMISILI, JALAN & DUSUN -->
                        <div class="col-md-6 pl-4">
                            <h6 class="font-weight-bold text-info border-bottom pb-2 mb-3">
                                <i class="fas fa-home mr-1"></i> Detail Domisili & Jalan
                            </h6>
                            <?= $form->field($model, 'status_tinggal')->dropDownList(['Bersama Orang Tua' => 'Bersama Orang Tua', 'Wali' => 'Wali', 'Asrama' => 'Asrama', 'Kost' => 'Kost'], ['prompt' => '-- Pilih Status Tinggal --']) ?>
                            
                            <?= $form->field($model, 'dusun')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: Dusun Krajan / Dusun Gendol / Jl. Kyai Abdan']) ?>
                            
                            <div class="row">
                                <div class="col-4"><?= $form->field($model, 'rt')->textInput(['maxlength' => true, 'placeholder' => '01']) ?></div>
                                <div class="col-4"><?= $form->field($model, 'rw')->textInput(['maxlength' => true, 'placeholder' => '02']) ?></div>
                                <div class="col-4"><?= $form->field($model, 'kode_pos')->textInput(['maxlength' => true, 'placeholder' => '56191']) ?></div>
                            </div>

                            <?= $form->field($model, 'alamat_lengkap')->textarea(['rows' => 3, 'placeholder' => 'Detail lengkap: nama jalan, gang, nomor rumah, RT/RW, atau patokan lokasi']) ?>
                        </div>
                    </div>
                </div>

                <?php
                $urlRegencies = Url::to(['/wilayah/regencies']);
                $urlDistricts = Url::to(['/wilayah/districts']);
                $urlVillages = Url::to(['/wilayah/villages']);
                $jsWilayah = <<<JS
                initWilayahCascade({
                    provinsiSelector: '#santri-provinsi',
                    kabupatenSelector: '#santri-kota_kabupaten',
                    kecamatanSelector: '#santri-kecamatan',
                    desaSelector: '#santri-desa_kelurahan',
                    urls: {
                        regencies: '{$urlRegencies}',
                        districts: '{$urlDistricts}',
                        villages: '{$urlVillages}'
                    }
                });
                JS;
                $this->registerJs($jsWilayah);
                ?>

                <!-- ======================================= -->
                <!-- TAB 3: DATA ORANG TUA                   -->
                <!-- ======================================= -->
                <div class="tab-pane fade" id="tab-ortu" role="tabpanel">
                    <div class="row">
                        <!-- AYAH -->
                        <div class="col-md-6 border-right pr-4">
                            <h5 class="text-info font-weight-bold border-bottom pb-2"><i class="fas fa-male mr-1"></i> Data Ayah</h5>
                            <?= $form->field($model, 'nama_ayah')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ayah_nik')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ayah_status_hidup')->dropDownList(['Masih Hidup' => 'Masih Hidup', 'Meninggal' => 'Meninggal', 'Tidak Diketahui' => 'Tidak Diketahui'], ['prompt' => '-- Pilih --']) ?>
                            <?= $form->field($model, 'ayah_tempat_lahir')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ayah_tanggal_lahir')->textInput(['type' => 'date']) ?>
                            <?= $form->field($model, 'ayah_pendidikan')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ayah_pekerjaan')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ayah_penghasilan')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'no_telepon_wali')->textInput(['maxlength' => true, 'placeholder' => 'No WA Ayah / Wali'])->label('No HP / WA Ayah') ?>
                        </div>
                        <!-- IBU -->
                        <div class="col-md-6 pl-4">
                            <h5 class="text-danger font-weight-bold border-bottom pb-2"><i class="fas fa-female mr-1"></i> Data Ibu</h5>
                            <?= $form->field($model, 'nama_ibu')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ibu_nik')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ibu_status_hidup')->dropDownList(['Masih Hidup' => 'Masih Hidup', 'Meninggal' => 'Meninggal', 'Tidak Diketahui' => 'Tidak Diketahui'], ['prompt' => '-- Pilih --']) ?>
                            <?= $form->field($model, 'ibu_tempat_lahir')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ibu_tanggal_lahir')->textInput(['type' => 'date']) ?>
                            <?= $form->field($model, 'ibu_pendidikan')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ibu_pekerjaan')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ibu_penghasilan')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'ibu_no_telepon')->textInput(['maxlength' => true, 'placeholder' => 'No WA Ibu']) ?>
                        </div>
                    </div>
                </div>

                <!-- ======================================= -->
                <!-- TAB 4: AKADEMIK & ASRAMA                -->
                <!-- ======================================= -->
                <div class="tab-pane fade" id="tab-akademik" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 border-right pr-4">
                            <h6 class="font-weight-bold text-secondary">Riwayat Pendaftaran</h6>
                            <?= $form->field($model, 'asal_sekolah')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'alamat_asal_sekolah')->textarea(['rows' => 2]) ?>
                            
                            <!-- 🌟 FIELD TANGGAL MASUK PONDOK (Sesuai Hak Akses Role) 🌟 -->
                            <?php if ($isSuperadmin || $isAdminMadin || $isSekolahOnly): ?>
                                <?= $form->field($model, 'tanggal_masuk')->textInput([
                                    'type' => 'date', 
                                    'id' => 'input-tanggal-masuk'
                                ])->label($isSekolahOnly ? 'Tanggal Masuk Sekolah' : 'Tanggal Masuk Pondok / Pesantren') ?>
                            <?php else: ?>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-secondary">Tanggal Masuk Pondok / Pesantren</label>
                                    <input type="text" class="form-control bg-light" readonly value="<?= $model->tanggal_masuk ? Html::encode(date('d M Y', strtotime($model->tanggal_masuk))) : 'Belum tercatat (Dikelola Admin Pondok / Super Admin)' ?>">
                                    <small class="text-muted"><i class="fas fa-lock mr-1"></i> Hanya dapat diubah oleh Super Admin atau Admin Madin/Pondok.</small>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!$isSekolahOnly): ?>
                                <!-- 🌟 FIELD LAMA MONDOK (Hanya untuk Pesantren & Yayasan) 🌟 -->
                                <div class="form-group bg-light p-3 border rounded" id="wrapper-lama-mondok" style="<?= ($isYayasan && $model->status_mukim === 'Non-Mukim') ? 'display: none;' : '' ?>">
                                    <label class="font-weight-bold text-success"><i class="fas fa-history mr-1"></i> Lama Mondok (Otomatis)</label>
                                    <input type="text" id="lama-mondok-hasil" class="form-control font-weight-bold text-success" readonly style="background-color: #e8f5e9; border: 1px solid #c8e6c9;" placeholder="Pilih tanggal masuk terlebih dahulu...">
                                    <small class="text-muted mt-1 d-block">*Dihitung secara real-time hingga hari ini.</small>
                                </div>
                            <?php endif; ?>

                            <h6 class="font-weight-bold text-secondary mt-4"><?= $isPesantrenOnly ? 'Pendidikan & Madin' : 'Penempatan Sekolah & Kelas' ?></h6>
                            <?php if ($isPesantrenOnly): ?>
                                <?= $form->field($model, 'unit_id')->hiddenInput(['value' => $model->unit_id ?: $defaultPesantrenUnitId])->label(false) ?>
                                <div class="alert alert-success border-success shadow-sm mb-3 py-2 px-3 small" style="border-radius: 8px;">
                                    <i class="fas fa-mosque mr-1"></i> <b>Unit Otomatis:</b> Terdaftar pada <b><?= $pesantrenUnit ? Html::encode($pesantrenUnit->nama_unit) : 'Madrasah Diniyah / Pesantren' ?></b>. Kelas formal tidak ditampilkan untuk paket khusus pesantren.
                                </div>
                            <?php else: ?>
                                <?php if (!empty($dataUnit)): ?>
                                    <?= $form->field($model, 'unit_id')->dropDownList($dataUnit, [
                                        'prompt' => '-- Pilih Unit Formal --',
                                        'id' => 'santri-unit_id',
                                    ]) ?>
                                    <?= $form->field($model, 'kelas_id')->dropDownList($dataKelas, [
                                        'prompt' => empty($selectedUnitKey) ? '-- Pilih Unit Formal Terlebih Dahulu --' : '-- Pilih Kelas --',
                                        'id' => 'santri-kelas_id',
                                    ]) ?>
                                <?php endif; ?>

                                <!-- 🌟 FIELD TAHUN MASUK SEKOLAH FORMAL (TERPISAH DARI TANGGAL MASUK PONDOK) 🌟 -->
                                <?php if ($isSuperadmin || $isAdminFormal): ?>
                                    <?= $form->field($model, 'tahun_masuk_sekolah')->dropDownList($tahunMasukSekolahOptions, [
                                        'prompt' => '-- Pilih Tahun Masuk Sekolah --',
                                        'id' => 'santri-tahun_masuk_sekolah',
                                    ])->label('<i class="fas fa-calendar-check text-primary mr-1"></i> Tahun Masuk Sekolah')->hint('Tahun masuk ke unit sekolah formal saat ini (digunakan untuk analitik siswa baru per tahun & terintegrasi PPDB / Kelanjutan Pendidikan).') ?>
                                <?php elseif ($isAdminMadin): ?>
                                    <div class="form-group mb-3">
                                        <label class="font-weight-bold text-secondary"><i class="fas fa-calendar-check mr-1"></i> Tahun Masuk Sekolah</label>
                                        <input type="text" class="form-control bg-light" readonly value="<?= $model->tahun_masuk_sekolah ? Html::encode((string)$model->tahun_masuk_sekolah) : '-' ?>">
                                        <small class="text-muted"><i class="fas fa-lock mr-1"></i> Dikelola oleh Admin Unit Sekolah Formal atau Super Admin.</small>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if (!$isSekolahOnly): ?>
                                <?= $form->field($model, 'kelas_madin_id')->dropDownList($dataKelasMadin, ['prompt' => '-- Pilih Kelas Madin --']) ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 pl-4">
                            <h6 class="font-weight-bold text-secondary"><?= $isSekolahOnly ? 'Status Kesiswaan' : 'Status Pesantren & Asrama' ?></h6>
                            
                            <!-- 🌟 FIELD STATUS SANTRI / SISWA 🌟 -->
                            <?= $form->field($model, 'status_santri')->dropDownList([
                                'Santri' => $isSekolahOnly ? 'Siswa Aktif' : 'Santri Biasa', 
                                'Pengurus' => $isSekolahOnly ? 'Pengurus OSIS' : 'Pengurus',
                                'Alumni' => 'Alumni'
                            ], ['prompt' => '-- Pilih Status --'])->label($isSekolahOnly ? 'Status Kesiswaan' : 'Status Santri') ?>
                            
                            <!-- 🌟 PENYESUAIAN STATUS MUKIM / LAJU BERDASARKAN PAKET LANGGANAN 🌟 -->
                            <?php if ($isPesantrenOnly): ?>
                                <!-- 1. PAKET PESANTREN: SELURUH SANTRI MUKIM DI ASRAMA, TIDAK PERLU 2 OPSI -->
                                <?= $form->field($model, 'status_mukim')->hiddenInput(['value' => 'Mukim'])->label(false) ?>
                                <div class="alert alert-success border-success shadow-sm mb-3 py-2.5 px-3" style="border-radius: 10px; background-color: #f0fdf4; border: 1px solid #bbf7d0;">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-mosque fa-2x text-success mr-3"></i>
                                        <div>
                                            <strong class="d-block text-success font-weight-bold" style="font-size: 14px;">Status Domisili: Mukim (Asrama)</strong>
                                            <small class="text-muted" style="font-size: 12px;">Paket Pesantren: Seluruh santri otomatis berstatus Mukim (berasrama). Opsi laju tidak diperlukan.</small>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($isSekolahOnly): ?>
                                <!-- 2. PAKET SEKOLAH: SELURUH SISWA LAJU (PULANG PERGI), TIDAK PERLU 2 OPSI -->
                                <?= $form->field($model, 'status_mukim')->hiddenInput(['value' => 'Non-Mukim'])->label(false) ?>
                                <div class="alert alert-primary border-primary shadow-sm mb-3 py-2.5 px-3" style="border-radius: 10px; background-color: #eff6ff; border: 1px solid #bfdbfe;">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-walking fa-2x text-primary mr-3"></i>
                                        <div>
                                            <strong class="d-block text-primary font-weight-bold" style="font-size: 14px;">Status Domisili: Laju (Pulang Pergi)</strong>
                                            <small class="text-muted" style="font-size: 12px;">Paket Sekolah: Seluruh siswa otomatis berstatus Laju (harian). Pengelolaan asrama pondok tidak diperlukan.</small>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <!-- 3. PAKET YAYASAN: HANYA DI SINI DIBUTUHKAN 2 OPSI (MUKIM vs LAJU) -->
                                <div class="form-group mb-3 p-3 bg-light border rounded" style="border-left: 4px solid #007bff !important;">
                                    <?= $form->field($model, 'status_mukim')->dropDownList([
                                        'Mukim' => 'Mukim (Tinggal di Asrama Pondok)', 
                                        'Non-Mukim' => 'Laju (Non-Mukim / Hanya Sekolah)'
                                    ], [
                                        'prompt' => '-- Pilih Status Domisili --',
                                        'id' => 'select-status-mukim',
                                        'class' => 'form-control font-weight-bold text-dark'
                                    ])->label('Status Domisili Santri / Siswa <span class="badge badge-info ml-1" style="font-size: 10px;">Paket Yayasan</span>') ?>
                                    <small class="text-muted d-block mt-n2 mb-1" style="font-size: 12px;">
                                        *Pilih <strong>Mukim</strong> jika santri mondok di asrama, atau <strong>Laju</strong> jika siswa pulang-pergi.
                                    </small>
                                </div>
                            <?php endif; ?>
                            
                            <!-- 🌟 SECTION FASILITAS ASRAMA, KAMAR & DAPUR 🌟 -->
                            <div id="section-asrama-fasilitas" style="<?= ($isSekolahOnly || ($isYayasan && $model->status_mukim === 'Non-Mukim')) ? 'display: none;' : '' ?>">
                                <!-- 🌟 KONEKSI DENGAN SISTEM MANAJEMEN KAMAR 🌟 -->
                                <div class="form-group mb-3">
                                    <label class="control-label font-weight-bold" for="select-kamar-id">
                                        <i class="fas fa-bed text-success mr-1"></i> Hubungkan ke Sistem Manajemen Kamar
                                    </label>
                                    <select name="Santri[kamar_id]" id="select-kamar-id" class="form-control font-weight-bold shadow-sm" style="border-left: 4px solid #28a745;">
                                        <option value="">-- Pilih Kamar dari Manajemen Kamar --</option>
                                        <?php foreach ($dataKamarOptions as $kid => $klab): ?>
                                            <option value="<?= $kid ?>" <?= ($model->kamar_id == $kid) ? 'selected' : '' ?>><?= Html::encode($klab) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted d-block mt-1">*Memilih kamar akan otomatis mengisi nama kamar dan gedung komplek di bawah ini.</small>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <?= $form->field($model, 'kamar')->textInput(['maxlength' => true, 'placeholder' => 'Nama / No Kamar', 'id' => 'input-kamar'])->label('Nama / Nomor Kamar') ?>
                                    </div>
                                    <div class="col-md-6">
                                        <!-- 🌟 FIELD KOMPLEK (MAHMUDAH, ROHMATULLAH, ABDAN) 🌟 -->
                                        <?= $form->field($model, 'komplek')->dropDownList(
                                            $komplekOptions,
                                            [
                                                'prompt' => '-- Pilih Komplek --',
                                                'id' => 'input-komplek',
                                                'class' => 'form-control',
                                            ]
                                        )->label('Komplek') ?>
                                    </div>
                                </div>
                                
                                <!-- 🌟 FIELD DAPUR MAKAN SANTRI (WAJIB DI DAPUR MASING-MASING) 🌟 -->
                                <?= $form->field($model, 'dapur_id')->dropDownList(
                                    \common\models\Dapur::getDropdownOptions(), 
                                    ['prompt' => '-- Pilih Dapur Makan Santri --', 'id' => 'select-dapur']
                                )->hint('Santri wajib mengambil jatah makan di dapur yang ditugaskan ini.') ?>
                                
                                <?= $form->field($model, 'is_tahfidz')->dropDownList([1 => 'Ya', 0 => 'Tidak'], ['prompt' => '-- Pilih --']) ?>
                                
                                <!-- 🌟 TINGKATAN QURAN DARI MASTER DATA TINGKATAN QURAN 🌟 -->
                                <?= $form->field($model, 'tingkatan_quran')->dropDownList(
                                    $dataTingkatanQuran, 
                                    ['prompt' => '-- Pilih Tingkatan Mengaji Al-Qur\'an --']
                                )->label('Tingkatan Mengaji Al-Qur\'an') ?>
                            </div>
                            
                            <h6 class="font-weight-bold text-secondary mt-4">Sistem SIAKAD</h6>
                            <?= $form->field($model, 'barcode')->textInput(['maxlength' => true, 'placeholder' => 'Scan Kartu Disini']) ?>
                            <!-- 🌟 STATUS AKTIF SANTRI: HANYA "AKTIF" BUKAN "AKTIF BERSEKOLAH" 🌟 -->
                            <?= $form->field($model, 'status_aktif')->dropDownList([1 => 'Aktif', 0 => 'Tidak Aktif / Lulus']) ?>
                        </div>
                    </div>
                </div>

                <!-- ======================================= -->
                <!-- TAB 5: DOKUMEN & BERKAS PERSYARATAN     -->
                <!-- ======================================= -->
                <div class="tab-pane fade" id="tab-dokumen" role="tabpanel">
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="font-weight-bold text-dark m-0"><i class="fas fa-file-upload text-danger mr-1"></i> Upload & Kelola Berkas Persyaratan Santri</h6>
                            <small class="text-muted">Format berkas yang didukung: PDF, JPG, PNG (Maksimal 5MB per berkas)</small>
                        </div>
                    </div>

                    <div class="row">
                        <?php 
                        $berkasItems = [
                            'kk' => ['field' => 'file_kk', 'db' => 'berkas_kk', 'label' => 'Kartu Keluarga (KK)', 'desc' => 'Scan / Fotokopi Kartu Keluarga asli santri', 'icon' => 'fa-users', 'color' => 'primary'],
                            'akta' => ['field' => 'file_akta', 'db' => 'berkas_akta', 'label' => 'Akta Kelahiran', 'desc' => 'Scan / Fotokopi akta kelahiran santri', 'icon' => 'fa-baby', 'color' => 'info'],
                            'skl' => ['field' => 'file_skl', 'db' => 'berkas_skl', 'label' => 'SKL / Ijazah', 'desc' => 'Surat Keterangan Lulus atau Ijazah sekolah asal', 'icon' => 'fa-graduation-cap', 'color' => 'success'],
                            'prestasi' => ['field' => 'file_prestasi', 'db' => 'berkas_prestasi', 'label' => 'Sertifikat Piagam / Prestasi (Jika Punya)', 'desc' => 'Sertifikat / piagam penghargaan prestasi santri (bila ada)', 'icon' => 'fa-trophy', 'color' => 'warning'],
                            'rapor' => ['field' => 'file_rapor', 'db' => 'berkas_rapor', 'label' => 'Rapor 2 Semester Terakhir', 'desc' => 'Nilai & identitas rapor 2 semester terakhir sekolah asal', 'icon' => 'fa-book-reader', 'color' => 'danger'],
                        ];

                        // Khusus langganan pesantren saja: hanya butuh data KK, Akta, dan Piagam jika punya
                        if ($isPesantrenOnly) {
                            unset($berkasItems['skl'], $berkasItems['rapor']);
                        }

                        foreach ($berkasItems as $jenis => $item):
                            $hasFile = !$model->isNewRecord && !empty($model->{$item['db']});
                        ?>
                            <div class="col-md-6 mb-3">
                                <div class="card h-100 border shadow-none" style="border-radius: 10px; background-color: #fafbfc;">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <span class="font-weight-bold text-dark" style="font-size: 14px;">
                                                    <i class="fas <?= $item['icon'] ?> text-<?= $item['color'] ?> mr-1"></i> <?= $item['label'] ?>
                                                </span>
                                                <small class="text-muted d-block" style="font-size: 12px;"><?= $item['desc'] ?></small>
                                            </div>
                                            <?php if ($hasFile): ?>
                                                <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Terunggah</span>
                                            <?php else: ?>
                                                <span class="badge badge-light border text-muted px-2 py-1">Belum Ada</span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($hasFile): ?>
                                            <div class="p-2 mb-2 bg-white rounded border d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center text-truncate mr-2">
                                                    <i class="fas fa-file-alt text-primary mr-2" style="font-size: 16px;"></i>
                                                    <small class="font-weight-bold text-dark text-truncate" style="font-size: 11.5px;">
                                                        <?= Html::encode($model->{$item['db']}) ?>
                                                    </small>
                                                </div>
                                                <?= Html::a('<i class="fas fa-eye mr-1"></i> Lihat', ['download-berkas', 'id' => $model->id, 'jenis' => $jenis], [
                                                    'class' => 'btn btn-xs btn-outline-primary font-weight-bold px-2 py-1',
                                                    'target' => '_blank',
                                                    'style' => 'font-size: 11px;'
                                                ]) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?= $form->field($model, $item['field'])->fileInput([
                                            'class' => 'form-control-file btn btn-sm btn-outline-secondary w-100 p-1',
                                            'style' => 'font-size: 12px;'
                                        ])->label($hasFile ? 'Ganti Dokumen' : 'Pilih File Dokumen', ['class' => 'small text-muted mb-1']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>

        <div class="card-footer bg-light text-right py-3" style="border-radius: 0 0 12px 12px;">
            <?= Html::a('<i class="fas fa-times mr-1"></i> Batal', ['index'], ['class' => 'btn btn-secondary font-weight-bold shadow-sm rounded-pill px-4 mr-2']) ?>
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Semua Data', ['class' => 'btn btn-primary font-weight-bold shadow-sm rounded-pill px-4']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<style>
    .form-group label { font-weight: 700; color: #495057; font-size: 13px; margin-bottom: 6px; }
    .form-control { border-radius: 8px; font-size: 14px; border: 1px solid #d1d3e2; padding: 10px 15px; height: auto; }
    .form-control:focus { border-color: #4e73df; box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25); }
    .nav-tabs .nav-link { color: #6c757d; border-radius: 0; }
    .nav-tabs .nav-link.active { color: #007bff !important; border-bottom: 3px solid #007bff; background: transparent; }
</style>

<!-- 🌟 JAVASCRIPT UNTUK MENGHITUNG LAMA MONDOK OTOMATIS 🌟 -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const inputTanggal = document.getElementById('input-tanggal-masuk');
        const hasilMondok = document.getElementById('lama-mondok-hasil');

        function hitungLamaMondok() {
            let tglMasuk = inputTanggal.value;
            
            if (!tglMasuk) {
                hasilMondok.value = "Pilih tanggal masuk terlebih dahulu...";
                return;
            }

            let masuk = new Date(tglMasuk);
            let sekarang = new Date();
            
            let tahun = sekarang.getFullYear() - masuk.getFullYear();
            let bulan = sekarang.getMonth() - masuk.getMonth();

            // Penyesuaian jika bulan ini belum melewati tanggal masuk
            if (bulan < 0 || (bulan === 0 && sekarang.getDate() < masuk.getDate())) {
                tahun--;
                bulan += 12;
            }

            // Penyesuaian akhir untuk hari
            if (sekarang.getDate() < masuk.getDate()) {
                bulan--;
                if(bulan < 0) {
                    bulan = 11;
                }
            }

            let teks = '';
            if (tahun > 0) teks += tahun + ' Tahun ';
            if (bulan > 0) teks += bulan + ' Bulan';
            
            if (tahun === 0 && bulan === 0) {
                teks = 'Baru Masuk (< 1 Bulan)';
            } else if (tahun < 0) {
                teks = 'Tanggal masuk tidak valid (Di masa depan)';
            }

            hasilMondok.value = teks.trim();
        }

        // Jalankan saat pertama kali halaman dibuka (buat form edit)
        if (inputTanggal && hasilMondok) {
            hitungLamaMondok();
            inputTanggal.addEventListener('change', hitungLamaMondok);
        }

        // 🌟 DYNAMIC TOGGLE ASRAMA UNTUK PAKET YAYASAN (MUKIM vs LAJU) 🌟
        const selectStatusMukim = document.getElementById('select-status-mukim');
        const sectionAsramaFasilitas = document.getElementById('section-asrama-fasilitas');
        const wrapperLamaMondok = document.getElementById('wrapper-lama-mondok');

        if (selectStatusMukim && sectionAsramaFasilitas) {
            function toggleAsramaYayasan() {
                const val = selectStatusMukim.value;
                if (val === 'Non-Mukim') {
                    sectionAsramaFasilitas.style.display = 'none';
                    if (wrapperLamaMondok) wrapperLamaMondok.style.display = 'none';
                } else {
                    sectionAsramaFasilitas.style.display = '';
                    if (wrapperLamaMondok) wrapperLamaMondok.style.display = '';
                }
            }
            selectStatusMukim.addEventListener('change', toggleAsramaYayasan);
            toggleAsramaYayasan();
        }

        // 🌟 SINKRONISASI DROPDOWN KELAS SESUAI UNIT ID YANG DIPILIH 🌟
        const selectUnitId = document.getElementById('santri-unit_id');
        const selectKelasId = document.getElementById('santri-kelas_id');
        const kelasByUnitMap = <?= \yii\helpers\Json::htmlEncode($kelasByUnitMap) ?>;
        const initialKelasId = <?= \yii\helpers\Json::htmlEncode($model->kelas_id ? (string)$model->kelas_id : '') ?>;

        if (selectUnitId && selectKelasId) {
            function syncKelasByUnit(preserveValue) {
                const uId = String(selectUnitId.value || '');
                const currentVal = preserveValue ? (selectKelasId.value || initialKelasId) : '';
                selectKelasId.innerHTML = '';

                if (!uId) {
                    const ph = document.createElement('option');
                    ph.value = '';
                    ph.textContent = '-- Pilih Unit Formal Terlebih Dahulu --';
                    selectKelasId.appendChild(ph);
                    return;
                }

                const list = kelasByUnitMap[uId] || [];
                const ph = document.createElement('option');
                ph.value = '';
                ph.textContent = list.length > 0 ? '-- Pilih Kelas --' : '-- Belum ada kelas di unit ini --';
                selectKelasId.appendChild(ph);

                list.forEach(function(item) {
                    const opt = document.createElement('option');
                    opt.value = String(item.id);
                    opt.textContent = item.nama;
                    if (currentVal && String(item.id) === String(currentVal)) {
                        opt.selected = true;
                    }
                    selectKelasId.appendChild(opt);
                });
            }

            syncKelasByUnit(true);
            selectUnitId.addEventListener('change', function() {
                syncKelasByUnit(false);
            });
        }

        // 🌟 SINKRONISASI SISTEM KAMAR KE INPUT TEXT KAMAR & KOMPLEK 🌟
        const selectKamarId = document.getElementById('select-kamar-id');
        const inputKamar = document.getElementById('input-kamar');
        const inputKomplek = document.getElementById('input-komplek');
        const dataKamarMap = <?= \yii\helpers\Json::htmlEncode($dataKamarMap) ?>;

        if (selectKamarId && inputKamar && inputKomplek) {
            selectKamarId.addEventListener('change', function() {
                const kId = this.value;
                if (kId && dataKamarMap[kId]) {
                    inputKamar.value = dataKamarMap[kId].nama;
                    const targetKomplek = (dataKamarMap[kId].komplek || '').trim();
                    if (targetKomplek) {
                        const matchOpt = Array.from(inputKomplek.options || []).find(
                            opt => opt.value.toLowerCase() === targetKomplek.toLowerCase()
                        );
                        if (matchOpt && (!inputKomplek.value || confirm('Sinkronkan komplek ke ' + matchOpt.value + '?'))) {
                            inputKomplek.value = matchOpt.value;
                        }
                    }
                }
            });
        }
    });
</script>