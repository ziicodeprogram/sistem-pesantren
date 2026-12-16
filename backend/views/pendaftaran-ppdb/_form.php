<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use common\models\UnitPendidikan;
use yii\helpers\ArrayHelper;
use common\components\WilayahHelper;

/* @var $this yii\web\View */
/* @var $model common\models\PendaftaranPpdb */
/* @var $form yii\widgets\ActiveForm */

// 🌟 REGISTER ASSET SELECT2 & WILAYAH DROPDOWN 🌟
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['depends' => [\yii\web\JqueryAsset::class]]);
\common\assets\WilayahAsset::register($this);

$wilayahHierarchy = WilayahHelper::getHierarchyForModel($model);

// ========================================================
// DETEKSI PAKET LANGGANAN SAAS (SEKOLAH / PESANTREN / YAYASAN)
// ========================================================
$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

if ($model->isNewRecord || empty($model->jenis_pendaftaran)) {
    if ($isPesantrenOnly) {
        $model->jenis_pendaftaran = 'Hanya Mondok';
    } elseif ($isSekolahOnly) {
        $model->jenis_pendaftaran = 'Hanya Sekolah';
    }
}

// Ambil daftar unit pendidikan (Formal) untuk pilihan pendaftaran
$unitList = ArrayHelper::map(UnitPendidikan::find()->where(['!=', 'id', 3])->all(), 'id', 'nama_unit');

// Khusus Yayasan atau Pesantren: sediakan opsi mondok tanpa sekolah formal jika relevan
if (!$isSekolahOnly) {
    $unitList[0] = 'Hanya Mondok (Tidak Sekolah Formal)';
}
?>

<div class="pendaftaran-ppdb-form">

    <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
    <?php if (!$model->isNewRecord): ?>
        <?= Html::activeHiddenInput($model, 'lock_version') ?>
    <?php endif; ?>

    <div class="card card-outline card-primary shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-user-plus mr-2"></i> Pendaftaran Calon Santri Baru
            </h3>
            <span class="badge badge-primary px-3 py-2" style="font-size: 1.1rem; letter-spacing: 1px;">
                <i class="fas fa-ticket-alt mr-1"></i> <?= Html::encode($model->no_pendaftaran) ?>
            </span>
        </div>
        
        <div class="card-body p-0">
            <!-- 🌟 NAV TABS BIAR FORM SUPER RAPI 🌟 -->
            <ul class="nav nav-tabs p-3 bg-light" id="form-tabs-ppdb" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold" data-toggle="pill" href="#tab-pribadi" role="tab"><i class="fas fa-id-card text-primary mr-1"></i> 1. Pribadi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-alamat" role="tab"><i class="fas fa-map-marker-alt text-success mr-1"></i> 2. Demografi & Alamat</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-akademik" role="tab"><i class="fas fa-school text-info mr-1"></i> 3. Asal Sekolah</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-ortu" role="tab"><i class="fas fa-user-friends text-warning mr-1"></i> 4. Orang Tua</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-sistem" role="tab"><i class="fas fa-cogs text-danger mr-1"></i> 5. Pilihan & Status</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" data-toggle="pill" href="#tab-berkas-ppdb" role="tab"><i class="fas fa-folder-open text-purple mr-1" style="color: #8b5cf6;"></i> 6. Berkas & Dokumen</a>
                </li>
            </ul>

            <div class="tab-content p-4">
                
                <!-- TAB 1: DATA PRIBADI -->
                <div class="tab-pane fade show active" id="tab-pribadi" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 border-right pr-4">
                            <?= $form->field($model, 'nik')->textInput(['maxlength' => true, 'placeholder' => '16 Digit NIK Calon Santri']) ?>
                            <!-- 🌟 NISN ADA DI SINI 🌟 -->
                            <?= $form->field($model, 'nisn')->textInput(['maxlength' => true, 'placeholder' => '10 Digit NISN']) ?>
                            <?= $form->field($model, 'nama_lengkap')->textInput(['maxlength' => true, 'placeholder' => 'Nama Lengkap Sesuai Ijazah/Akte']) ?>
                            <?= $form->field($model, 'jenis_kelamin')->dropDownList(['L' => 'Laki-laki', 'P' => 'Perempuan'], ['prompt' => '-- Pilih --']) ?>
                        </div>
                        <div class="col-md-6 pl-4">
                            <div class="row">
                                <div class="col-6"><?= $form->field($model, 'tempat_lahir')->textInput(['maxlength' => true]) ?></div>
                                <div class="col-6"><?= $form->field($model, 'tanggal_lahir')->textInput(['type' => 'date']) ?></div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-6"><?= $form->field($model, 'anak_ke')->textInput(['type' => 'number']) ?></div>
                                <div class="col-6"><?= $form->field($model, 'jumlah_saudara')->textInput(['type' => 'number']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: DEMOGRAFI & ALAMAT -->
                <div class="tab-pane fade" id="tab-alamat" role="tabpanel">
                    <div class="alert alert-info shadow-sm mb-4">
                        <i class="fas fa-info-circle mr-1"></i> <b>Data Wilayah Resmi Indonesia:</b> Pilih <b>Provinsi</b> terlebih dahulu, kemudian <b>Kabupaten/Kota</b>, <b>Kecamatan</b>, dan <b>Desa/Kelurahan</b> akan menyesuaikan otomatis secara bertingkat agar data pendaftaran rapi dan akurat.
                    </div>
                    <div class="row">
                        <!-- KOLOM KIRI: WILAYAH ADMINISTRATIF (DROPDOWN) -->
                        <div class="col-md-6 border-right pr-4">
                            <h6 class="font-weight-bold text-success border-bottom pb-2 mb-3">
                                <i class="fas fa-map-marked-alt mr-1"></i> Wilayah Administratif
                            </h6>

                            <!-- 1. PROVINSI -->
                            <div class="form-group mb-3">
                                <label class="control-label font-weight-bold" for="pendaftaranppdb-provinsi">Provinsi</label>
                                <select id="pendaftaranppdb-provinsi" name="PendaftaranPpdb[provinsi]" class="form-control form-select select2-wilayah" style="width: 100%;">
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
                                <label class="control-label font-weight-bold" for="pendaftaranppdb-kota_kabupaten">Kabupaten / Kota</label>
                                <select id="pendaftaranppdb-kota_kabupaten" name="PendaftaranPpdb[kota_kabupaten]" class="form-control form-select select2-wilayah" style="width: 100%;" <?= empty($wilayahHierarchy['regencies']) ? 'disabled' : '' ?>>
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
                                <label class="control-label font-weight-bold" for="pendaftaranppdb-kecamatan">Kecamatan</label>
                                <select id="pendaftaranppdb-kecamatan" name="PendaftaranPpdb[kecamatan]" class="form-control form-select select2-wilayah" style="width: 100%;" <?= empty($wilayahHierarchy['districts']) ? 'disabled' : '' ?>>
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
                                <label class="control-label font-weight-bold" for="pendaftaranppdb-desa_kelurahan">Desa / Kelurahan</label>
                                <select id="pendaftaranppdb-desa_kelurahan" name="PendaftaranPpdb[desa_kelurahan]" class="form-control form-select select2-wilayah" style="width: 100%;" <?= empty($wilayahHierarchy['villages']) ? 'disabled' : '' ?>>
                                    <option value="">-- <?= empty($wilayahHierarchy['villages']) ? 'Pilih Kecamatan Terlebih Dahulu' : 'Pilih Desa/Kelurahan' ?> --</option>
                                    <?php foreach ($wilayahHierarchy['villages'] as $v): ?>
                                        <option value="<?= Html::encode($v['name']) ?>" data-id="<?= Html::encode($v['id']) ?>" <?= (strcasecmp($v['name'], $wilayahHierarchy['selectedVillName']) === 0) ? 'selected' : '' ?>>
                                            <?= Html::encode($v['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- KOLOM KANAN: DETAIL ALAMAT LENGKAP -->
                        <div class="col-md-6 pl-4">
                            <h6 class="font-weight-bold text-info border-bottom pb-2 mb-3">
                                <i class="fas fa-home mr-1"></i> Detail Alamat Lengkap
                            </h6>
                            <?= $form->field($model, 'alamat_lengkap')->textarea(['rows' => 6, 'placeholder' => 'Nama jalan, dusun, nomor rumah, RT/RW, atau patokan lokasi domisili calon santri...']) ?>
                            <small class="text-muted d-block mt-2">
                                <i class="fas fa-lightbulb text-warning mr-1"></i> <b>Catatan:</b> Isian alamat lengkap tetap diisi manual untuk rincian detail seperti RT/RW, Dusun, atau nama jalan.
                            </small>
                        </div>
                    </div>
                </div>

                <?php
                $urlRegencies = Url::to(['/wilayah/regencies']);
                $urlDistricts = Url::to(['/wilayah/districts']);
                $urlVillages = Url::to(['/wilayah/villages']);
                $jsWilayah = <<<JS
                initWilayahCascade({
                    provinsiSelector: '#pendaftaranppdb-provinsi',
                    kabupatenSelector: '#pendaftaranppdb-kota_kabupaten',
                    kecamatanSelector: '#pendaftaranppdb-kecamatan',
                    desaSelector: '#pendaftaranppdb-desa_kelurahan',
                    urls: {
                        regencies: '{$urlRegencies}',
                        districts: '{$urlDistricts}',
                        villages: '{$urlVillages}'
                    }
                });
                JS;
                $this->registerJs($jsWilayah);
                ?>

                <!-- TAB 3: ASAL SEKOLAH -->
                <div class="tab-pane fade" id="tab-akademik" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 border-right pr-4">
                            <?= $form->field($model, 'asal_sekolah')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: MI Alhidayah Purworejo']) ?>
                            <?= $form->field($model, 'status_sekolah_asal')->dropDownList([
                                'Negeri' => 'Negeri',
                                'Swasta' => 'Swasta / Yayasan'
                            ], ['prompt' => '-- Pilih --']) ?>
                        </div>
                        <div class="col-md-6 pl-4">
                            <?= $form->field($model, 'npsn_sekolah_asal')->textInput(['maxlength' => true, 'placeholder' => 'NPSN Sekolah Asal']) ?>
                            <?= $form->field($model, 'alamat_sekolah_asal')->textarea(['rows' => 2, 'placeholder' => 'Alamat Sekolah Asal']) ?>
                            <?= $form->field($model, 'prestasi')->textarea(['rows' => 2, 'placeholder' => 'Prestasi Akademik / Non-Akademik']) ?>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: ORANG TUA -->
                <div class="tab-pane fade" id="tab-ortu" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 border-right pr-4">
                            <h5 class="text-info font-weight-bold border-bottom pb-2 mb-3"><i class="fas fa-male mr-1"></i> Data Ayah</h5>
                            <?= $form->field($model, 'nama_ayah')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'pekerjaan_ayah')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'pendidikan_ayah')->dropDownList([
                                'SD/Sederajat' => 'SD/Sederajat', 'SMP/Sederajat' => 'SMP/Sederajat',
                                'SMA/Sederajat' => 'SMA/Sederajat', 'D1/D2/D3' => 'D1/D2/D3',
                                'S1/D4' => 'S1/D4', 'S2/S3' => 'S2/S3', 'Lainnya' => 'Lainnya'
                            ], ['prompt' => '-- Pilih --']) ?>
                        </div>
                        <div class="col-md-6 pl-4">
                            <h5 class="text-danger font-weight-bold border-bottom pb-2 mb-3"><i class="fas fa-female mr-1"></i> Data Ibu</h5>
                            <?= $form->field($model, 'nama_ibu')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'pekerjaan_ibu')->textInput(['maxlength' => true]) ?>
                            <?= $form->field($model, 'pendidikan_ibu')->dropDownList([
                                'SD/Sederajat' => 'SD/Sederajat', 'SMP/Sederajat' => 'SMP/Sederajat',
                                'SMA/Sederajat' => 'SMA/Sederajat', 'D1/D2/D3' => 'D1/D2/D3',
                                'S1/D4' => 'S1/D4', 'S2/S3' => 'S2/S3', 'Lainnya' => 'Lainnya'
                            ], ['prompt' => '-- Pilih --']) ?>
                        </div>
                    </div>
                    <div class="bg-light p-3 rounded border mt-3 text-center">
                        <label class="font-weight-bold text-success"><i class="fab fa-whatsapp mr-1 fa-lg"></i> Nomor WhatsApp Orang Tua (Aktif)</label>
                        <?= $form->field($model, 'no_hp_ortu')->textInput(['maxlength' => true, 'placeholder' => '08xxxxxxxxxx', 'class' => 'form-control form-control-lg text-center mx-auto', 'style' => 'max-width: 400px; font-weight: bold; letter-spacing: 1px;'])->label(false) ?>
                    </div>
                </div>

                <!-- TAB 5: PILIHAN & STATUS (ADMIN) -->
                <div class="tab-pane fade" id="tab-sistem" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 border-right pr-4">
                            <h5 class="text-secondary font-weight-bold border-bottom pb-2 mb-3"><i class="fas fa-tags mr-1"></i> Program Pilihan</h5>
                            
                            <!-- 🌟 TANGGAL DAFTAR ADA DI SINI 🌟 -->
                            <?= $form->field($model, 'tanggal_daftar')->textInput(['type' => 'date']) ?>

                            <?php if (!$isPesantrenOnly): ?>
                                <?= $form->field($model, 'tahun_masuk_sekolah')->dropDownList(\common\models\Santri::getTahunMasukSekolahOptions(), [
                                    'prompt' => '-- Otomatis (Tahun Ajaran Aktif) --',
                                    'id' => 'ppdb-tahun-masuk-sekolah',
                                ])->label('<i class="fas fa-calendar-check text-primary mr-1"></i> Tahun Masuk Sekolah')->hint('Otomatis diteruskan ke data induk santri & analitik siswa baru saat diterima.') ?>
                            <?php endif; ?>
                            
                            <?= $form->field($model, 'jalur_pendaftaran')->dropDownList([
                                'Reguler' => 'Reguler / Umum',
                                'Prestasi' => 'Jalur Prestasi',
                                'Beasiswa' => 'Jalur Beasiswa / Yatim',
                                'Pindahan' => 'Siswa Pindahan'
                            ]) ?>
                            
                            <!-- 🌟 ID dropdown-unit ditambahkan di sini 🌟 -->
                            <?= $form->field($model, 'pilihan_unit_id')->dropDownList($unitList, [
                                'prompt' => '-- Pilih Unit Sekolah Formal --',
                                'id' => 'dropdown-unit'
                            ])->label('Pilihan Unit Formal') ?>
                            
                            <!-- 🌟 PENYESUAIAN JENIS PENDAFTARAN BERDASARKAN PAKET LANGGANAN 🌟 -->
                            <?php if ($isPesantrenOnly): ?>
                                <?= $form->field($model, 'jenis_pendaftaran')->hiddenInput(['value' => 'Hanya Mondok'])->label(false) ?>
                                <div class="alert alert-success border-success shadow-sm mb-3 py-2 px-3" style="border-radius: 8px;">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-mosque fa-lg text-success mr-2"></i>
                                        <div>
                                            <strong class="text-success">Jenis Pendaftaran: Pondok Pesantren (Mukim)</strong>
                                            <div class="small text-muted">Paket Pesantren: Pendaftaran khusus santri mukim berasrama.</div>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($isSekolahOnly): ?>
                                <?= $form->field($model, 'jenis_pendaftaran')->hiddenInput(['value' => 'Hanya Sekolah'])->label(false) ?>
                                <div class="alert alert-primary border-primary shadow-sm mb-3 py-2 px-3" style="border-radius: 8px;">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-school fa-lg text-primary mr-2"></i>
                                        <div>
                                            <strong class="text-primary">Jenis Pendaftaran: Sekolah Formal (Laju)</strong>
                                            <div class="small text-muted">Paket Sekolah: Pendaftaran khusus siswa sekolah harian (laju).</div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <!-- PAKET YAYASAN: HANYA DI YAYASAN DIBERIKAN 3 OPSI (SEKOLAH & MONDOK, HANYA SEKOLAH, HANYA MONDOK) -->
                                <?= $form->field($model, 'jenis_pendaftaran')->dropDownList([
                                    'Sekolah & Mondok' => 'Sekolah & Mondok (Mukim)',
                                    'Hanya Sekolah' => 'Hanya Sekolah (Laju)',
                                    'Hanya Mondok' => 'Hanya Mondok (Pesantren Saja)',
                                ], ['prompt' => '-- Pilih Jenis Pendaftaran --', 'id' => 'dropdown-jenis']) ?>
                                
                                <div id="peringatan-ma" class="alert alert-warning font-weight-bold shadow-sm" style="display: none; border-radius: 8px; font-size: 0.9rem;">
                                    <i class="fas fa-exclamation-circle mr-2"></i> Perhatian: Pendaftar tingkat MA/Aliyah wajib berasrama (Sekolah & Mondok).
                                </div>
                            <?php endif; ?>

                            <!-- 🌟 TAMBAHAN SUMBER INFORMASI DI SINI 🌟 -->
                            <?= $form->field($model, 'sumber_informasi')->dropDownList([
                                'Keluarga / Orang Tua' => 'Keluarga / Orang Tua',
                                'Teman / Alumni' => 'Teman / Alumni',
                                'Sosial Media (Instagram/FB/TikTok)' => 'Sosial Media (Instagram/FB/TikTok)',
                                'Brosur / Spanduk / Banner' => 'Brosur / Spanduk / Banner',
                                'Sosialisasi ke Sekolah Asal' => 'Sosialisasi ke Sekolah Asal',
                                'Website Pencarian (Google)' => 'Website Pencarian (Google)',
                                'Lainnya' => 'Lainnya',
                            ], ['prompt' => '-- Pilih Sumber Informasi --']) ?>

                        </div>
                        <div class="col-md-6 pl-4">
                            <h5 class="text-secondary font-weight-bold border-bottom pb-2 mb-3"><i class="fas fa-clipboard-check mr-1"></i> Verifikasi Panitia</h5>
                            
                            <!-- Nomor Pendaftaran Auto Generate (Dikunci) -->
                            <?= $form->field($model, 'no_pendaftaran')->hiddenInput()->label(false) ?>

                            <?= $form->field($model, 'status_pendaftaran')->dropDownList([
                                'Baru' => 'Baru (Menunggu Seleksi)',
                                'Berkas Diproses' => 'Berkas Sedang Diproses',
                                'Lulus Tes' => 'Lulus Ujian / Seleksi',
                                'Diterima' => 'Diterima (Sudah Daftar Ulang)',
                                'Ditolak' => 'Ditolak / Tidak Lulus',
                                'Cabut Berkas' => 'Mengundurkan Diri / Cabut Berkas'
                            ]) ?>
                            
                            <?= $form->field($model, 'catatan_panitia')->textarea(['rows' => 4, 'placeholder' => 'Catatan khusus panitia PPDB...']) ?>
                        </div>
                    </div>
                </div>

                <!-- TAB 6: BERKAS & DOKUMEN PERSYARATAN -->
                <div class="tab-pane fade" id="tab-berkas-ppdb" role="tabpanel">
                    <div class="mb-3">
                        <h6 class="font-weight-bold text-dark m-0"><i class="fas fa-file-upload text-purple mr-1" style="color: #8b5cf6;"></i> Dokumen & Berkas Pendaftaran Calon Santri</h6>
                        <small class="text-muted">Format: PDF, JPG, PNG (Maks: 5MB per berkas, Foto maks: 3MB)</small>
                    </div>

                    <div class="row">
                        <?php 
                        $berkasPpdbList = [
                            'kk' => ['field' => 'file_kk', 'db' => 'berkas_kk', 'label' => '1. Kartu Keluarga (KK)', 'desc' => 'Scan / Fotokopi KK calon santri', 'icon' => 'fa-users', 'color' => 'primary'],
                            'akta' => ['field' => 'file_akta', 'db' => 'berkas_akta', 'label' => '2. Akta Kelahiran', 'desc' => 'Scan / Fotokopi akta kelahiran', 'icon' => 'fa-baby', 'color' => 'info'],
                            'rapor' => ['field' => 'file_rapor', 'db' => 'berkas_rapor', 'label' => '3. Rapor 2 Semester Terakhir', 'desc' => 'Nilai & identitas rapor 2 semester terakhir', 'icon' => 'fa-book-reader', 'color' => 'warning'],
                            'foto' => ['field' => 'file_foto', 'db' => 'berkas_foto', 'label' => '4. Pas Foto 3x4 Berwarna', 'desc' => 'Foto formal latar merah / biru', 'icon' => 'fa-portrait', 'color' => 'success'],
                            'ijazah' => ['field' => 'file_ijazah', 'db' => 'berkas_ijazah', 'label' => '5. SKL / Ijazah Terakhir', 'desc' => 'Surat Keterangan Lulus / ijazah sekolah asal', 'icon' => 'fa-graduation-cap', 'color' => 'secondary'],
                            'prestasi' => ['field' => 'file_prestasi', 'db' => 'berkas_prestasi', 'label' => '6. Sertifikat / Piagam Prestasi', 'desc' => 'Khusus Jalur Prestasi (opsional reguler)', 'icon' => 'fa-trophy', 'color' => 'warning'],
                        ];

                        foreach ($berkasPpdbList as $kode => $item):
                            $hasFile = !$model->isNewRecord && !empty($model->{$item['db']});
                        ?>
                            <div class="col-md-6 mb-3">
                                <div class="card h-100 border shadow-none" style="border-radius: 10px; background-color: #fafbfc;">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <span class="font-weight-bold text-dark" style="font-size: 13.5px;">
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
                                                    <i class="fas fa-file text-primary mr-2" style="font-size: 16px;"></i>
                                                    <small class="font-weight-bold text-dark text-truncate" style="font-size: 11.5px;">
                                                        <?= Html::encode($model->{$item['db']}) ?>
                                                    </small>
                                                </div>
                                                <?= Html::a('<i class="fas fa-eye mr-1"></i> Lihat', ['download-berkas', 'id' => $model->id, 'jenis' => $kode], [
                                                    'class' => 'btn btn-xs btn-outline-primary font-weight-bold px-2 py-1',
                                                    'target' => '_blank',
                                                    'style' => 'font-size: 11px;'
                                                ]) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?= $form->field($model, $item['field'])->fileInput([
                                            'class' => 'form-control-file btn btn-sm btn-outline-secondary w-100 p-1',
                                            'style' => 'font-size: 12px;'
                                        ])->label($hasFile ? 'Ganti Berkas' : 'Pilih Berkas', ['class' => 'small text-muted mb-1']) ?>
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
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Calon Santri', ['class' => 'btn btn-primary font-weight-bold shadow-sm rounded-pill px-5']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<style>
    .form-group label { font-weight: 700; color: #495057; font-size: 13px; margin-bottom: 6px; }
    .form-control { border-radius: 8px; font-size: 14px; border: 1px solid #d1d3e2; padding: 10px 15px; height: auto; }
    .form-control:focus { border-color: #4e73df; box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25); }
    .nav-tabs .nav-link { color: #6c757d; border-radius: 0; padding: 12px 20px; }
    .nav-tabs .nav-link.active { color: #007bff !important; border-bottom: 3px solid #007bff; background: transparent; }
</style>

<?php
// 🌟 MAGIC JAVASCRIPT BUAT NGUNCI PILIHAN MA 🌟
$js = <<<JS
    $('#dropdown-unit').on('change', function() {
        // Ambil nama unit yang dipilih, lalu jadikan huruf kecil biar gampang dicek
        var unitText = $("#dropdown-unit option:selected").text().toLowerCase();
        var dropdownJenis = $('#dropdown-jenis');
        var warningBox = $('#peringatan-ma');

        // Jika pendaftar milih unit MA atau Aliyah
        if (unitText.includes('ma') || unitText.includes('aliyah')) {
            // Paksa dropdown jenis pendaftaran jadi Sekolah & Mondok
            dropdownJenis.val('Sekolah & Mondok');
            
            // Disable (Kunci) opsi Hanya Sekolah dan Hanya Mondok
            dropdownJenis.find('option[value="Hanya Sekolah"]').prop('disabled', true);
            dropdownJenis.find('option[value="Hanya Mondok"]').prop('disabled', true);
            
            // Munculkan notif kuning peringatan MA
            warningBox.slideDown('fast');
            
        } else {
            // Kalau milih MTs atau yang lain, buka semua kunciannya
            dropdownJenis.find('option').prop('disabled', false);
            warningBox.slideUp('fast');
        }
    });

    // Panggil event saat halaman baru dibuka (berguna kalau lagi di halaman Update)
    $('#dropdown-unit').trigger('change');
JS;
$this->registerJs($js);
?>