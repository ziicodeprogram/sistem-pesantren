<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use common\models\UnitPendidikan;
use yii\helpers\ArrayHelper;
use common\components\WilayahHelper;

$brandInfo = \common\models\User::getPesantrenBrand();
$activeTenant = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager->getActiveTenant() : null;
$brandFull = (string)($brandInfo['full'] ?? ($activeTenant ? $activeTenant->name : 'Pondok Pesantren'));
$brandNama = (string)($brandInfo['nama'] ?? $brandFull);
$isDarulHikmah = (!$activeTenant || $activeTenant->code === 'darulhikmah');

$defaultPhoneDisplay = ($activeTenant && !empty($activeTenant->phone)) ? $activeTenant->phone : ($isDarulHikmah ? '+62 857-2722-1118' : '-');
$defaultEmailDisplay = ($activeTenant && !empty($activeTenant->email)) ? $activeTenant->email : ($isDarulHikmah ? 'ponpeskyaiabdan@gmail.com' : '-');
$defaultWaDigits = preg_replace('/[^0-9]/', '', (string)$defaultPhoneDisplay);
if (strpos($defaultWaDigits, '0') === 0) {
    $defaultWaDigits = '62' . substr($defaultWaDigits, 1);
}
if ($defaultWaDigits === '' && $isDarulHikmah) {
    $defaultWaDigits = '6285727221118';
}

$this->title = 'Pendaftaran Santri Baru (PPDB Online) - ' . $brandFull;

// 🌟 REGISTER ASSET SELECT2 & WILAYAH DROPDOWN 🌟
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css', ['depends' => [\yii\web\YiiAsset::class]]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['depends' => [\yii\web\JqueryAsset::class]]);
\common\assets\WilayahAsset::register($this);

$wilayahHierarchy = WilayahHelper::getHierarchyForModel($model);

$acfData = $acfData ?? [];
$getVal = function($key, $default = '') use ($acfData) {
    if (!empty($acfData[$key])) {
        $val = $acfData[$key];
        if (is_string($val)) {
            $val = trim($val);
            if ($val !== '') return $val;
        } elseif (!empty($val)) {
            return $val;
        }
    }
    return $default;
};

// Ambil list unit untuk Dropdown (dengan graceful fallback jika DB offline)
$unitList = [];
try {
    if (class_exists('common\models\UnitPendidikan')) {
        $unitList = ArrayHelper::map(UnitPendidikan::find()->where(['!=', 'id', 3])->all(), 'id', 'nama_unit');
    }
} catch (\Throwable $e) {
    $unitList = [
        1 => 'PAUD / TK ' . $brandFull,
        2 => 'Madrasah Ibtidaiyah (MI) / SD',
        4 => 'Madrasah Tsanawiyah (MTs) / SMP',
        5 => 'Madrasah Aliyah (MA) / SMA',
    ];
}
if (empty($unitList)) {
    $unitList = [
        1 => 'PAUD / TK ' . $brandFull,
        2 => 'Madrasah Ibtidaiyah (MI) / SD',
        4 => 'Madrasah Tsanawiyah (MTs) / SMP',
        5 => 'Madrasah Aliyah (MA) / SMA',
    ];
}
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

// Khusus Yayasan atau Pesantren: sediakan opsi mondok tanpa sekolah formal jika relevan
if (!$isSekolahOnly) {
    $unitList[0] = 'Hanya Mondok (Pesantren Saja / Non-Formal)';
}
?>

<!-- 🌟 SUBPAGE HERO: PPDB ONLINE 🌟 -->
<section class="subpage-hero pattern-islamic-dark">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 m-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::home() ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item text-white-50 active" aria-current="page">Layanan</li>
                <li class="breadcrumb-item text-warning fw-semibold active" aria-current="page">Pendaftaran PPDB</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge-gold-modern mb-3 reveal-up stagger-1">
                    <i class="fas fa-calendar-alt me-1"></i> <?= Html::encode($getVal('ppdb_hero_badge', 'PPDB TP 2026/2027 Gelombang 1')) ?>
                </span>
                <h1 class="display-5 fw-extrabold text-white mb-3 reveal-up stagger-2" style="line-height: 1.2;">
                    <?= \yii\helpers\HtmlPurifier::process($getVal('ppdb_hero_judul', 'Penerimaan Santri & Peserta Didik <span class="text-gradient-gold">Baru</span>')) ?>
                </h1>
                <p class="text-white-50 lead mb-4 pe-lg-5 reveal-up stagger-3" style="font-size: 1.1rem; line-height: 1.8;">
                    <?= Html::encode($getVal('ppdb_hero_desc', 'Bergabunglah bersama keluarga besar ' . $brandFull . '. Pendaftaran dibuka untuk berbagai jenjang pendidikan formal maupun kepesantrenan.')) ?>
                </p>

                <!-- Quick Help -->
                <div class="d-flex flex-wrap gap-2 reveal-up stagger-4">
                    <a href="#form-pendaftaran" class="btn btn-gold-custom btn-sm py-2 px-3">
                        <i class="fas fa-edit me-1"></i> Isi Formulir Sekarang
                    </a>
                    <?php $heroWa = $getVal('ppdb_wa_nomor', $defaultWaDigits); ?>
                    <?php if (!empty($heroWa)): ?>
                    <a href="https://wa.me/<?= Html::encode($heroWa) ?>?text=<?= urlencode($getVal('ppdb_wa_teks', "Assalamu'alaikum Panitia PPDB " . $brandFull . ", saya butuh panduan pendaftaran")) ?>" 
                       target="_blank" rel="noopener noreferrer" 
                       class="btn btn-glass-hero btn-sm py-2 px-3">
                        <i class="fab fa-whatsapp me-1 text-success"></i> Panduan via WhatsApp
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4 d-none d-lg-block text-end">
                <div class="p-4 rounded-4 shadow-xl border border-white border-opacity-20 d-inline-block text-start reveal-scale stagger-5" 
                     style="background: rgba(255,255,255,0.1); backdrop-filter: blur(16px); max-width: 320px;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fas fa-user-check fa-lg"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-white"><?= Html::encode($getVal('ppdb_info_box_judul', 'Sistem Satu Pintu')) ?></div>
                            <small class="text-warning"><?= Html::encode($getVal('ppdb_info_box_sub', 'Cepat, Mudah & Transparan')) ?></small>
                        </div>
                    </div>
                    <small class="text-white-50 d-block" style="line-height: 1.6;">
                        <?= Html::encode($getVal('ppdb_info_box_desc', 'Isi form online, dapatkan nomor registrasi otomatis, dan panitia akan mendampingi proses tes secara fleksibel.')) ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     1. 🌟 ALUR 4 TAHAP PENDAFTARAN (STEP PROGRESS) 🌟
     ========================================================================== -->
<section class="py-4 border-bottom bg-white">
    <div class="container-xl py-2">
        <div class="row g-2 g-sm-3">
            <div class="col-6 col-md-3 reveal-up stagger-1">
                <div class="ppdb-step-item p-3 rounded-4 bg-light border h-100 d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-2 gap-sm-3">
                    <div class="rounded-circle bg-success text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; min-width: 36px;">1</div>
                    <div style="min-inline-size: 0;">
                        <h6 class="fw-bold text-heading m-0" style="font-size: 0.88rem;"><?= Html::encode($getVal('alur_1_judul', '1. Isi Form Online')) ?></h6>
                        <small class="text-muted d-block" style="font-size: 0.74rem; line-height: 1.4;"><?= Html::encode($getVal('alur_1_desc', 'Lengkapi biodata santri online')) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 reveal-up stagger-2">
                <div class="ppdb-step-item p-3 rounded-4 bg-light border h-100 d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-2 gap-sm-3">
                    <div class="rounded-circle bg-success text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; min-width: 36px;">2</div>
                    <div style="min-inline-size: 0;">
                        <h6 class="fw-bold text-heading m-0" style="font-size: 0.88rem;"><?= Html::encode($getVal('alur_2_judul', '2. Konfirmasi & Berkas')) ?></h6>
                        <small class="text-muted d-block" style="font-size: 0.74rem; line-height: 1.4;"><?= Html::encode($getVal('alur_2_desc', 'Konfirmasi berkas via WhatsApp')) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 reveal-up stagger-3">
                <div class="ppdb-step-item p-3 rounded-4 bg-light border h-100 d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-2 gap-sm-3">
                    <div class="rounded-circle bg-success text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; min-width: 36px;">3</div>
                    <div style="min-inline-size: 0;">
                        <h6 class="fw-bold text-heading m-0" style="font-size: 0.88rem;"><?= Html::encode($getVal('alur_3_judul', '3. Uji & Wawancara')) ?></h6>
                        <small class="text-muted d-block" style="font-size: 0.74rem; line-height: 1.4;"><?= Html::encode($getVal('alur_3_desc', 'Observasi & tes baca Al-Qur\'an')) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 reveal-up stagger-4">
                <div class="ppdb-step-item p-3 rounded-4 bg-light border h-100 d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-2 gap-sm-3">
                    <div class="rounded-circle bg-warning text-dark fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; min-width: 36px;">4</div>
                    <div style="min-inline-size: 0;">
                        <h6 class="fw-bold text-heading m-0" style="font-size: 0.88rem;"><?= Html::encode($getVal('alur_4_judul', '4. Daftar Ulang')) ?></h6>
                        <small class="text-muted d-block" style="font-size: 0.74rem; line-height: 1.4;"><?= Html::encode($getVal('alur_4_desc', 'Pengumuman & registrasi ulang')) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. 🌟 PORTAL 2-KOLOM: INFORMASI & FORMULIR PPDB 🌟
     ========================================================================== -->
<section id="form-pendaftaran" class="py-5" style="background-color: var(--mint-soft);">
    <div class="container-xl py-lg-3">
        <div class="row g-4">
            
            <!-- KOLOM KIRI (4-COL): PERSYARATAN & INFORMASI PENTING -->
            <div class="col-lg-4 reveal-left">
                <div class="d-flex flex-column gap-4">
                    
                    <!-- Card 1: Syarat Berkas -->
                    <div class="card-bento p-4 bg-white shadow-sm">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="fas fa-clipboard-check text-success fs-5"></i>
                            <h5 class="fw-bold text-heading m-0">Syarat Berkas</h5>
                        </div>
                        <ul class="list-unstyled d-flex flex-column gap-2 small text-muted mb-0">
                            <li><i class="fas fa-check text-success me-2"></i> Fotokopi Kartu Keluarga (KK) 2 lembar</li>
                            <li><i class="fas fa-check text-success me-2"></i> Fotokopi Akta Kelahiran 2 lembar</li>
                            <li><i class="fas fa-check text-success me-2"></i> Fotokopi Rapor 2 semester terakhir</li>
                            <li><i class="fas fa-check text-success me-2"></i> Pas foto 3x4 berwarna (4 lembar)</li>
                            <li><i class="fas fa-check text-success me-2"></i> Surat Keterangan Lulus / Ijazah (jika ada)</li>
                            <li><i class="fas fa-check text-success me-2"></i> Sertifikat/Piagam Prestasi (Jalur Prestasi)</li>
                        </ul>
                    </div>

                    <!-- Card 2: Pilihan Jalur Masuk -->
                    <div class="card-bento p-4 bg-white shadow-sm border-start border-4 border-warning">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="fas fa-star text-warning fs-5"></i>
                            <h5 class="fw-bold text-heading m-0">Jalur Pendaftaran</h5>
                        </div>
                        <div class="d-flex flex-column gap-2 small">
                            <div>
                                <strong class="text-heading d-block"><?= Html::encode($getVal('ppdb_jalur_1_judul', '1. Jalur Reguler')) ?></strong>
                                <span class="text-muted"><?= Html::encode($getVal('ppdb_jalur_1_desc', 'Pendaftaran umum dengan tes potensi akademik & baca Qur\'an.')) ?></span>
                            </div>
                            <div class="border-top pt-2">
                                <strong class="text-heading d-block"><?= Html::encode($getVal('ppdb_jalur_2_judul', '2. Jalur Prestasi')) ?></strong>
                                <span class="text-muted"><?= Html::encode($getVal('ppdb_jalur_2_desc', 'Bebas tes bagi pemegang piagam juara OSN, MTQ, atau Olahraga min. tingkat Kab.')) ?></span>
                            </div>
                            <div class="border-top pt-2">
                                <strong class="text-heading d-block"><?= Html::encode($getVal('ppdb_jalur_3_judul', '3. Jalur Beasiswa Tahfidz')) ?></strong>
                                <span class="text-muted"><?= Html::encode($getVal('ppdb_jalur_3_desc', 'Potongan biaya bagi hafidz/hafidzah minimal 3 Juz mutqin.')) ?></span>
                            </div>
                            <div class="border-top pt-2">
                                <strong class="text-heading d-block"><?= Html::encode($getVal('ppdb_jalur_4_judul', '4. Jalur Afirmasi Yatim & Dhuafa')) ?></strong>
                                <span class="text-muted"><?= Html::encode($getVal('ppdb_jalur_4_desc', 'Program keringanan dan subsidi biaya pendidikan dari ' . $brandFull . ' bagi santri yatim/dhuafa berprestasi.')) ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Hotline Panitia -->
                    <div class="card-bento p-4 bg-white shadow-sm text-center">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 50px; height: 50px;">
                            <i class="fab fa-whatsapp fa-2x"></i>
                        </div>
                        <h6 class="fw-bold text-heading mb-1">Butuh Bantuan Pendaftaran?</h6>
                        <p class="text-muted small mb-3">Hotline: <?= Html::encode($getVal('ppdb_call_center', $defaultPhoneDisplay)) ?> • <?= Html::encode($getVal('ppdb_email', $defaultEmailDisplay)) ?></p>
                        <?php $hotlineWa = $getVal('ppdb_wa_nomor', $defaultWaDigits); ?>
                        <?php if (!empty($hotlineWa)): ?>
                        <a href="https://wa.me/<?= Html::encode($hotlineWa) ?>?text=<?= urlencode($getVal('ppdb_wa_teks', "Assalamu'alaikum Admin PPDB " . $brandFull . ", saya ingin bertanya seputar pendaftaran")) ?>" 
                           target="_blank" rel="noopener noreferrer" 
                           class="btn btn-outline-custom btn-sm w-100">
                            <i class="fab fa-whatsapp me-1"></i> Chat Hotline PPDB
                        </a>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

            <!-- KOLOM KANAN (8-COL): FORMULIR PENDAFTARAN AKTIF -->
            <div class="col-lg-8 reveal-right">
                
                <!-- Alert Flash Messages -->
                <?php if (Yii::$app->session->hasFlash('success')): ?>
                    <div class="alert alert-success shadow-md p-4 mb-4 border-0" style="border-radius: 16px; border-left: 6px solid #16A66A !important;">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                            <div>
                                <h5 class="fw-bold text-success mb-1">Alhamdulillah, Pendaftaran Berhasil!</h5>
                                <p class="m-0 text-dark small" style="line-height: 1.6;"><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('success')) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (Yii::$app->session->hasFlash('error')): ?>
                    <div class="alert alert-danger shadow-md p-4 mb-4 border-0" style="border-radius: 16px; border-left: 6px solid #ef4444 !important;">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                            <div>
                                <h5 class="fw-bold text-danger mb-1">Perhatian</h5>
                                <p class="m-0 text-dark small"><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('error')) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Formulir Card -->
                <div class="card-bento p-4 p-md-5 bg-white shadow-md">
                    <div class="border-bottom pb-3 mb-4">
                        <span class="badge-pill-modern mb-2"><i class="fas fa-edit me-1"></i> Formulir Resmi PPDB</span>
                        <h3 class="fw-bold text-heading m-0">Formulir Pendaftaran Calon Santri</h3>
                        <small class="text-muted">Isi data calon santri dan orang tua dengan teliti sesuai dokumen Kartu Keluarga.</small>
                    </div>

                    <?php $form = ActiveForm::begin(['id' => 'form-ppdb-online']); ?>

                    <!-- BLOCK 1: DATA PRIBADI SANTRI -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-success text-uppercase small mb-3" style="letter-spacing: 1px;">
                            <i class="fas fa-user me-1"></i> 1. Identitas Calon Santri
                        </h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <?= $form->field($model, 'nama_lengkap')->textInput([
                                    'placeholder' => 'Nama Lengkap Sesuai Akta Kelahiran', 
                                    'class' => 'form-control form-control-lg'
                                ]) ?>
                            </div>
                            <div class="col-md-6">
                                <?= $form->field($model, 'nik')->textInput([
                                    'placeholder' => '16 Digit NIK Anak (Opsional)', 
                                    'class' => 'form-control'
                                ]) ?>
                            </div>
                            <div class="col-md-6">
                                <?= $form->field($model, 'jenis_kelamin')->dropDownList([
                                    'L' => 'Laki-laki', 
                                    'P' => 'Perempuan'
                                ], ['prompt' => '-- Pilih Jenis Kelamin --', 'class' => 'form-select']) ?>
                            </div>
                            <div class="col-md-6">
                                <?= $form->field($model, 'tempat_lahir')->textInput([
                                    'placeholder' => 'Kota/Kabupaten Tempat Lahir', 
                                    'class' => 'form-control'
                                ]) ?>
                            </div>
                            <div class="col-md-6">
                                <?= $form->field($model, 'tanggal_lahir')->textInput([
                                    'type' => 'date', 
                                    'class' => 'form-control'
                                ]) ?>
                            </div>
                        </div>
                    </div>

                    <!-- BLOCK 2: ASAL SEKOLAH & PRESTASI -->
                    <div class="mb-4 pt-3 border-top">
                        <h6 class="fw-bold text-success text-uppercase small mb-3" style="letter-spacing: 1px;">
                            <i class="fas fa-graduation-cap me-1"></i> 2. Pendidikan Asal & Prestasi
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <?= $form->field($model, 'nisn')->textInput([
                                    'placeholder' => '10 Digit NISN (jika ada)', 
                                    'class' => 'form-control'
                                ]) ?>
                            </div>
                            <div class="col-md-6">
                                <?= $form->field($model, 'asal_sekolah')->textInput([
                                    'placeholder' => 'Contoh: MI Al-Hidayah Purworejo / SMPN 1 Magelang', 
                                    'class' => 'form-control'
                                ]) ?>
                            </div>
                            <div class="col-12">
                                <?= $form->field($model, 'prestasi')->textarea([
                                    'rows' => 2, 
                                    'placeholder' => 'Contoh: Juara 1 MTQ Tingkat Kabupaten, Juara 2 Sains (Kosongkan bila tidak ada)', 
                                    'class' => 'form-control'
                                ]) ?>
                            </div>
                        </div>
                    </div>

                    <!-- BLOCK 3: ALAMAT LENGKAP -->
                    <div class="mb-4 pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-success text-uppercase small m-0" style="letter-spacing: 1px;">
                                <i class="fas fa-map-marker-alt me-1"></i> 3. Alamat Domisili & Wilayah
                            </h6>
                            <span class="badge bg-success-subtle text-success small border border-success-subtle px-2.5 py-1 rounded-pill" style="font-size: 11.5px;">
                                <i class="fas fa-check-circle me-1"></i> Terhubung Data Wilayah RI
                            </span>
                        </div>
                        <div class="row g-3">
                            <!-- 1. PROVINSI -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-heading" for="ppdb-provinsi">Provinsi <span class="text-danger">*</span></label>
                                <select id="ppdb-provinsi" name="PendaftaranPpdb[provinsi]" class="form-select select2-wilayah-front" required>
                                    <option value="">-- Pilih Provinsi --</option>
                                    <?php foreach ($wilayahHierarchy['provinces'] as $p): ?>
                                        <option value="<?= Html::encode($p['name']) ?>" data-id="<?= Html::encode($p['id']) ?>" <?= (strcasecmp($p['name'], $wilayahHierarchy['selectedProvName']) === 0 || $p['id'] == $wilayahHierarchy['selectedProvId']) ? 'selected' : '' ?>>
                                            <?= Html::encode($p['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 2. KABUPATEN / KOTA -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-heading" for="ppdb-kota_kabupaten">Kabupaten / Kota <span class="text-danger">*</span></label>
                                <select id="ppdb-kota_kabupaten" name="PendaftaranPpdb[kota_kabupaten]" class="form-select select2-wilayah-front" required <?= empty($wilayahHierarchy['regencies']) ? 'disabled' : '' ?>>
                                    <option value="">-- <?= empty($wilayahHierarchy['regencies']) ? 'Pilih Provinsi Terlebih Dahulu' : 'Pilih Kabupaten/Kota' ?> --</option>
                                    <?php foreach ($wilayahHierarchy['regencies'] as $r): ?>
                                        <option value="<?= Html::encode($r['name']) ?>" data-id="<?= Html::encode($r['id']) ?>" <?= (strcasecmp($r['name'], $wilayahHierarchy['selectedRegName']) === 0 || $r['id'] == $wilayahHierarchy['selectedRegId']) ? 'selected' : '' ?>>
                                            <?= Html::encode($r['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 3. KECAMATAN -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-heading" for="ppdb-kecamatan">Kecamatan <span class="text-danger">*</span></label>
                                <select id="ppdb-kecamatan" name="PendaftaranPpdb[kecamatan]" class="form-select select2-wilayah-front" required <?= empty($wilayahHierarchy['districts']) ? 'disabled' : '' ?>>
                                    <option value="">-- <?= empty($wilayahHierarchy['districts']) ? 'Pilih Kabupaten Terlebih Dahulu' : 'Pilih Kecamatan' ?> --</option>
                                    <?php foreach ($wilayahHierarchy['districts'] as $d): ?>
                                        <option value="<?= Html::encode($d['name']) ?>" data-id="<?= Html::encode($d['id']) ?>" <?= (strcasecmp($d['name'], $wilayahHierarchy['selectedDistName']) === 0 || $d['id'] == $wilayahHierarchy['selectedDistId']) ? 'selected' : '' ?>>
                                            <?= Html::encode($d['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 4. DESA / KELURAHAN -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-heading" for="ppdb-desa_kelurahan">Desa / Kelurahan <span class="text-danger">*</span></label>
                                <select id="ppdb-desa_kelurahan" name="PendaftaranPpdb[desa_kelurahan]" class="form-select select2-wilayah-front" required <?= empty($wilayahHierarchy['villages']) ? 'disabled' : '' ?>>
                                    <option value="">-- <?= empty($wilayahHierarchy['villages']) ? 'Pilih Kecamatan Terlebih Dahulu' : 'Pilih Desa/Kelurahan' ?> --</option>
                                    <?php foreach ($wilayahHierarchy['villages'] as $v): ?>
                                        <option value="<?= Html::encode($v['name']) ?>" data-id="<?= Html::encode($v['id']) ?>" <?= (strcasecmp($v['name'], $wilayahHierarchy['selectedVillName']) === 0) ? 'selected' : '' ?>>
                                            <?= Html::encode($v['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 5. ALAMAT LENGKAP -->
                            <div class="col-12">
                                <label class="form-label fw-bold text-heading" for="pendaftaranppdb-alamat_lengkap">Alamat Lengkap / Rincian Dusun & RT/RW <span class="text-danger">*</span></label>
                                <?= $form->field($model, 'alamat_lengkap')->textarea([
                                    'rows' => 3, 
                                    'placeholder' => 'Contoh: Dusun Krajan RT 02 / RW 01, Jl. Kyai Abdan No. 15 (Tuliskan nama jalan, dusun, RT/RW, nomor rumah, atau patokan lokasi)', 
                                    'class' => 'form-control'
                                ])->label(false) ?>
                                <small class="text-muted d-block mt-1">
                                    <i class="fas fa-info-circle text-success me-1"></i> Alamat lengkap tetap berupa isian bebas untuk mencantumkan rincian dusun, RT/RW, gang, atau patokan tempat tinggal.
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- BLOCK 4: KONTAK & PILIHAN PENDIDIKAN -->
                    <div class="mb-4 pt-3 border-top">
                        <h6 class="fw-bold text-success text-uppercase small mb-3" style="letter-spacing: 1px;">
                            <i class="fas fa-phone-alt me-1"></i> 4. Kontak & Pilihan Pendidikan
                        </h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-bold text-heading">Nomor WhatsApp Orang Tua / Wali (Aktif)</label>
                                <?= $form->field($model, 'no_hp_ortu')->textInput([
                                    'placeholder' => 'Contoh: 081234567890', 
                                    'class' => 'form-control form-control-lg text-success fw-bold'
                                ])->label(false) ?>
                                <small class="text-muted d-block mt-1">Konfirmasi pendaftaran & jadwal tes akan dikirimkan ke nomor ini.</small>
                            </div>
                            <div class="col-md-6">
                                <?= $form->field($model, 'jalur_pendaftaran')->dropDownList([
                                    'Reguler' => 'Reguler / Umum',
                                    'Prestasi' => 'Jalur Prestasi',
                                    'Beasiswa' => 'Jalur Beasiswa / Yatim',
                                    'Pindahan' => 'Siswa Pindahan'
                                ], ['class' => 'form-select']) ?>
                            </div>
                            <div class="col-md-6">
                                <?= $form->field($model, 'pilihan_unit_id')->dropDownList($unitList, [
                                    'prompt' => '-- Pilih Unit Sekolah Formal --', 
                                    'class' => 'form-select',
                                    'id' => 'dropdown-unit'
                                ])->label('Pilihan Satuan Pendidikan') ?>
                            </div>
                            <div class="col-12">
                                <?php if ($isPesantrenOnly): ?>
                                    <?= $form->field($model, 'jenis_pendaftaran')->hiddenInput(['value' => 'Hanya Mondok'])->label(false) ?>
                                    <div class="alert alert-success border-success py-2.5 px-3 mb-2 d-flex align-items-center" style="border-radius: 10px;">
                                        <i class="fas fa-mosque fa-lg text-success me-2"></i>
                                        <div>
                                            <strong class="text-success">Program: Pondok Pesantren (Santri Mukim)</strong>
                                            <div class="small text-muted">Seluruh santri baru terdaftar sebagai santri mukim berasrama.</div>
                                        </div>
                                    </div>
                                <?php elseif ($isSekolahOnly): ?>
                                    <?= $form->field($model, 'jenis_pendaftaran')->hiddenInput(['value' => 'Hanya Sekolah'])->label(false) ?>
                                    <div class="alert alert-primary border-primary py-2.5 px-3 mb-2 d-flex align-items-center" style="border-radius: 10px;">
                                        <i class="fas fa-school fa-lg text-primary me-2"></i>
                                        <div>
                                            <strong class="text-primary">Program: Sekolah Formal (Siswa Harian / Laju)</strong>
                                            <div class="small text-muted">Seluruh siswa baru terdaftar untuk program pendidikan formal harian.</div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- PAKET YAYASAN: HANYA DI YAYASAN DIBERIKAN 3 PILIHAN -->
                                    <?= $form->field($model, 'jenis_pendaftaran')->dropDownList([
                                        'Sekolah & Mondok' => 'Sekolah & Mondok (Tinggal di Asrama)',
                                        'Hanya Sekolah' => 'Hanya Sekolah (Laju / Pulang Pergi)',
                                        'Hanya Mondok' => 'Hanya Mondok (Pesantren Saja)',
                                    ], ['prompt' => '-- Pilih Status Asrama --', 'class' => 'form-select', 'id' => 'dropdown-jenis']) ?>

                                    <div id="peringatan-ma" class="alert alert-warning small fw-semibold mt-2" style="display: none; border-radius: 10px;">
                                        <i class="fas fa-info-circle me-1"></i> Perhatian: Pendaftar MA Progresif diwajibkan memilih program asrama (Sekolah & Mondok).
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- BLOCK 5: SUMBER INFORMASI -->
                    <div class="mb-4 pt-3 border-top">
                        <h6 class="fw-bold text-success text-uppercase small mb-3" style="letter-spacing: 1px;">
                            <i class="fas fa-bullhorn me-1"></i> 5. Kuesioner Pendaftaran
                        </h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <?= $form->field($model, 'sumber_informasi')->dropDownList([
                                    'Keluarga / Orang Tua' => 'Keluarga / Orang Tua',
                                    'Teman / Alumni' => 'Teman / Alumni',
                                    'Sosial Media (Instagram/FB/TikTok)' => 'Sosial Media (Instagram/FB/TikTok)',
                                    'Brosur / Spanduk / Banner' => 'Brosur / Spanduk / Banner',
                                    'Sosialisasi ke Sekolah Asal' => 'Sosialisasi ke Sekolah Asal',
                                    'Website Pencarian (Google)' => 'Website Pencarian (Google)',
                                    'Lainnya' => 'Lainnya',
                                ], ['prompt' => '-- Dari mana Anda mengetahui PPDB ' . $brandFull . '? --', 'class' => 'form-select']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Submit -->
                    <div class="pt-3 border-top text-center">
                        <p class="text-muted small mb-3">
                            Dengan mengklik tombol di bawah ini, saya menyatakan seluruh data yang saya isikan adalah benar dan dapat dipertanggungjawabkan.
                        </p>
                        <?= Html::submitButton('<i class="fas fa-paper-plane me-2"></i> KIRIM FORMULIR PENDAFTARAN SEKARANG', [
                            'class' => 'btn btn-gold-custom btn-lg w-100 py-3 fw-bold shadow-lg',
                            'style' => 'font-size: 1.05rem;'
                        ]) ?>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- JAVASCRIPT AMAN (HEREDOC YII2) -->
<?php
$urlRegencies = \yii\helpers\Json::htmlEncode(Url::to(['/wilayah/regencies']));
$urlDistricts = \yii\helpers\Json::htmlEncode(Url::to(['/wilayah/districts']));
$urlVillages  = \yii\helpers\Json::htmlEncode(Url::to(['/wilayah/villages']));
$js = <<<JS
    $('#dropdown-unit').on('change', function() {
        var unitText = $(this).find("option:selected").text().toLowerCase();
        var dropdownJenis = $('#dropdown-jenis');
        var warningBox = $('#peringatan-ma');

        if (unitText.includes('ma') || unitText.includes('aliyah')) {
            dropdownJenis.val('Sekolah & Mondok');
            dropdownJenis.find('option[value="Hanya Sekolah"]').prop('disabled', true);
            dropdownJenis.find('option[value="Hanya Mondok"]').prop('disabled', true);
            warningBox.slideDown('fast');
        } else {
            dropdownJenis.find('option').prop('disabled', false);
            warningBox.slideUp('fast');
        }
    });

    $('#dropdown-unit').trigger('change');

    // 🌟 INISIALISASI CASCADING DROPDOWN WILAYAH INDONESIA PPDB 🌟
    initWilayahCascade({
        provinsiSelector: '#ppdb-provinsi',
        kabupatenSelector: '#ppdb-kota_kabupaten',
        kecamatanSelector: '#ppdb-kecamatan',
        desaSelector: '#ppdb-desa_kelurahan',
        urls: {
            regencies: {$urlRegencies},
            districts: {$urlDistricts},
            villages: {$urlVillages}
        }
    });
JS;

$this->registerJs($js, \yii\web\View::POS_READY);
?>