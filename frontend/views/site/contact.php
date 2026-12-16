<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \frontend\models\ContactForm $model */
/** @var array $acfData */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\captcha\Captcha;
use yii\helpers\Url;

$acfData = $acfData ?? [];
$getVal = function($key, $default = '') use ($acfData) {
    if (isset($acfData[$key]) && is_string($acfData[$key]) && trim($acfData[$key]) !== '') {
        return $acfData[$key];
    }
    return $default;
};

// Clean WA number for link
$cleanWa = function($num) {
    $c = preg_replace('/[^0-9]/', '', $num);
    if (substr($c, 0, 1) === '0') {
        $c = '62' . substr($c, 1);
    }
    return $c ?: '6285727221118';
};

$this->title = 'Hubungi Kami & Sekretariat - Pondok Pesantren Darul Hikmah Kyai Abdan';
?>

<!-- 🌟 SUBPAGE HERO: KONTAK & LAYANAN 🌟 -->
<section class="subpage-hero pattern-islamic-dark text-white">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0 bg-transparent p-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::to(['/site/index']) ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item text-white-50">Layanan</li>
                <li class="breadcrumb-item active text-white" aria-current="page">Hubungi Kami</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="subpage-hero-badge mb-3 d-inline-block">
                    <i class="fas fa-headset me-1 text-gold"></i> <?= Html::encode($getVal('kontak_hero_badge', 'Layanan Sekretariat Terpadu')) ?>
                </span>
                <h1 class="subpage-hero-title mb-3">
                    <?= \yii\helpers\HtmlPurifier::process($getVal('kontak_hero_judul', 'Pintu Silaturahmi & Informasi <span class="text-gradient-gold">Terbuka Lebar</span>'), ['HTML.Allowed' => 'span[class],br,strong,em,b,i']) ?>
                </h1>
                <p class="subpage-hero-lead mb-0 pe-lg-5">
                    <?= Html::encode($getVal('kontak_hero_desc', 'Kami siap melayani kebutuhan informasi seputar pendaftaran santri baru, jadwal kunjungan wali murid, permohonan surat akademik, serta konsultasi program pendidikan.')) ?>
                </p>
            </div>
            <div class="col-lg-4 d-none d-lg-block text-end">
                <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-20 d-inline-block text-start" style="backdrop-filter: blur(12px); max-width: 320px;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-gold text-dark d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; min-width: 44px;">
                            <i class="fas fa-clock fa-lg"></i>
                        </div>
                        <div>
                            <span class="fw-bold d-block text-white small">Jam Pelayanan Kantor</span>
                            <span class="text-white-50 small" style="font-size: 0.78rem;"><?= Html::encode($getVal('kontak_jam_pelayanan', 'Senin - Sabtu: 07.30 - 16.00 WIB')) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     1. 🌟 DUAL COLUMN: INFO SEKRETARIAT & FORM PESAN 🌟
     ========================================================================== -->
<section class="py-5 bg-light">
    <div class="container-xl py-lg-4">
        <div class="row g-4">
            
            <!-- KOLOM KIRI: INFO SEKRETARIAT & PETA -->
            <div class="col-lg-5">
                <div class="d-flex flex-column gap-4">
                    
                    <!-- Card Info -->
                    <div class="card border-0 rounded-4 shadow-sm bg-white p-4">
                        <div class="border-bottom pb-3 mb-3">
                            <span class="badge bg-success-subtle text-success fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                                <i class="fas fa-map-marked-alt me-1"></i> Kantor Pusat
                            </span>
                            <h4 class="fw-bold text-dark m-0">Sekretariat Pesantren</h4>
                        </div>

                        <div class="d-flex flex-column gap-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-forest text-white d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div>
                                    <strong class="text-dark d-block small">Alamat Kampus:</strong>
                                    <span class="text-muted small"><?= Html::encode($getVal('kontak_alamat', 'Jl. Balak. 03km Kembangkuning, Kembang Kuning, Rejosari, Kec. Pakis, Kabupaten Magelang, Jawa Tengah 56266')) ?></span>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                                    <i class="fab fa-whatsapp"></i>
                                </div>
                                <div>
                                    <strong class="text-dark d-block small">WhatsApp Call Center:</strong>
                                    <?php $mainWa = $getVal('kontak_whatsapp', '+62 857-2722-1118'); ?>
                                    <a href="https://wa.me/<?= $cleanWa($mainWa) ?>" target="_blank" class="text-success small fw-semibold text-decoration-none">
                                        <?= Html::encode($mainWa) ?> (Fast Response)
                                    </a>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-forest text-white d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                                    <i class="fas fa-phone-alt"></i>
                                </div>
                                <div>
                                    <strong class="text-dark d-block small">Telepon Kantor:</strong>
                                    <span class="text-muted small"><?= Html::encode($getVal('kontak_telepon', '+62 857-2722-1118')) ?></span>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-forest text-white d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div>
                                    <strong class="text-dark d-block small">Email Korespondensi:</strong>
                                    <span class="text-muted small"><?= Html::encode($getVal('kontak_email', 'ponpeskyaiabdan@gmail.com')) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Embed Peta Lokasi Google Maps -->
                    <div class="card border-0 rounded-4 overflow-hidden shadow-sm bg-white">
                        <?php 
                        $curAlamat = $getVal('kontak_alamat', 'Jl. Balak. 03km Kembangkuning, Kembang Kuning, Rejosari, Kec. Pakis, Kabupaten Magelang, Jawa Tengah 56266');
                        $defaultEmbed = 'https://maps.google.com/maps?q=-7.4540617,110.3111716+(Pondok+Pesantren+Darul+Hikmah+Kyai+Abdan)&t=&z=16&ie=UTF8&iwloc=&output=embed';
                        $rawEmbed = trim($getVal('kontak_maps_url', $defaultEmbed), "'\" ");
                        $mapsEmbedUrl = (!empty($rawEmbed) && $rawEmbed !== '$defaultEmbed' && strpos($rawEmbed, 'http') === 0) 
                            ? $rawEmbed 
                            : $defaultEmbed;
                        
                        $defaultDir = 'https://maps.app.goo.gl/CPz63UW6NWooJAHY9';
                        $rawDir = trim($getVal('kontak_maps_link', $defaultDir), "'\" ");
                        $mapsDirLink = (!empty($rawDir) && strpos($rawDir, 'http') === 0) 
                            ? $rawDir 
                            : $defaultDir;
                        ?>
                        <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                            <div>
                                <strong class="small text-dark d-block"><i class="fas fa-map-marked-alt text-forest me-1"></i> Lokasi Google Maps</strong>
                                <span class="text-muted" style="font-size: 0.75rem;">Pakis, Kab. Magelang</span>
                            </div>
                            <a href="<?= Html::encode($mapsDirLink) ?>" 
                               target="_blank" 
                               class="btn btn-forest btn-sm rounded-pill px-3 fw-bold shadow-sm" 
                               style="font-size: 0.78rem;">
                                <i class="fas fa-directions me-1 text-gold"></i> Petunjuk Arah
                            </a>
                        </div>
                        <div style="height: 280px;">
                            <iframe 
                                src="<?= Html::encode($mapsEmbedUrl) ?>" 
                                width="100%" 
                                height="100%" 
                                style="border:0;" 
                                allowfullscreen="" 
                                loading="lazy" 
                                referrerpolicy="no-referrer-when-downgrade">
                            </iframe>
                        </div>
                    </div>

                    <!-- Card Media Sosial Resmi -->
                    <div class="card border-0 rounded-4 p-4 shadow-sm bg-white">
                        <div class="border-bottom pb-2 mb-3">
                            <h6 class="fw-bold text-dark m-0"><i class="fas fa-share-alt text-forest me-2"></i> Media Sosial Resmi</h6>
                            <small class="text-muted" style="font-size: 0.78rem;">Ikuti kabar & kegiatan harian santri melalui akun resmi kami:</small>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <a href="<?= Html::encode($getVal('sosmed_facebook', 'https://www.facebook.com/share/1DZiyQMgJb/')) ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill w-100 fw-bold d-flex align-items-center justify-content-center gap-1 py-2">
                                    <i class="fab fa-facebook-f"></i> Facebook
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="<?= Html::encode($getVal('sosmed_tiktok', 'https://www.tiktok.com/@ponpes_kyaiabdan?_r=1&_t=ZS-9AAPIWnnGLs')) ?>" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill w-100 fw-bold d-flex align-items-center justify-content-center gap-1 py-2">
                                    <i class="fab fa-tiktok"></i> TikTok
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="<?= Html::encode($getVal('sosmed_instagram', 'https://www.instagram.com/ponpes_kyaiabdan?stkn=dzNrendtdzRxenlt')) ?>" target="_blank" class="btn btn-outline-danger btn-sm rounded-pill w-100 fw-bold d-flex align-items-center justify-content-center gap-1 py-2">
                                    <i class="fab fa-instagram"></i> Instagram
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="<?= Html::encode($getVal('sosmed_youtube', 'https://www.youtube.com/@PonpesKyaiAbdan/featured')) ?>" target="_blank" class="btn btn-outline-danger btn-sm rounded-pill w-100 fw-bold d-flex align-items-center justify-content-center gap-1 py-2">
                                    <i class="fab fa-youtube"></i> YouTube
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- KOLOM KANAN: FORMULIR PESAN -->
            <div class="col-lg-7">
                <div class="card border-0 rounded-4 p-4 p-md-5 bg-white shadow-sm">
                    <div class="border-bottom pb-3 mb-4">
                        <span class="badge bg-gold text-dark fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                            <i class="fas fa-paper-plane me-1"></i> Form Pengaduan & Pertanyaan
                        </span>
                        <h3 class="fw-bold text-dark m-0">Tinggalkan Pesan Anda</h3>
                        <small class="text-muted">Isi formulir berikut, petugas administrasi kami akan segera membalas ke email atau WhatsApp Anda.</small>
                    </div>

                    <?php if (Yii::$app->session->hasFlash('success')): ?>
                        <div class="alert alert-success alert-dismissible fade show rounded-3 p-3 mb-4 d-flex align-items-start gap-2" role="alert">
                            <i class="fas fa-check-circle fa-lg mt-0.5 text-success"></i>
                            <div class="small fw-semibold"><?= Yii::$app->session->getFlash('success') ?></div>
                            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (Yii::$app->session->hasFlash('error')): ?>
                        <div class="alert alert-danger alert-dismissible fade show rounded-3 p-3 mb-4 d-flex align-items-start gap-2" role="alert">
                            <i class="fas fa-exclamation-circle fa-lg mt-0.5 text-danger"></i>
                            <div class="small fw-semibold"><?= Yii::$app->session->getFlash('error') ?></div>
                            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Quick WhatsApp Info Banner -->
                    <div class="p-3 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; min-width: 38px;">
                                <i class="fab fa-whatsapp fa-lg"></i>
                            </div>
                            <div>
                                <strong class="d-block text-dark small">Butuh Respon Langsung & Cepat?</strong>
                                <span class="text-muted" style="font-size: 12px;">Anda dapat chat langsung ke Call Center WhatsApp Sekretariat</span>
                            </div>
                        </div>
                        <a href="https://wa.me/6285727221118?text=<?= urlencode("Assalamu'alaikum Admin Sekretariat Ponpes Kyai Abdan, saya ingin bertanya perihal:") ?>" target="_blank" class="btn btn-success btn-sm rounded-pill px-3 fw-bold">
                            <i class="fab fa-whatsapp me-1"></i> Chat WhatsApp
                        </a>
                    </div>

                    <?php $form = ActiveForm::begin(['id' => 'contact-form']); ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $form->field($model, 'name')->textInput([
                                'autofocus' => true,
                                'placeholder' => 'Nama Lengkap Anda',
                                'class' => 'form-control rounded-3 py-2'
                            ])->label('Nama Lengkap <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'whatsapp')->textInput([
                                'placeholder' => 'Contoh: 081234567890',
                                'class' => 'form-control rounded-3 py-2'
                            ])->label('Nomor WhatsApp / HP') ?>
                        </div>

                        <div class="col-12">
                            <?= $form->field($model, 'email')->textInput([
                                'placeholder' => 'nama@email.com',
                                'class' => 'form-control rounded-3 py-2'
                            ])->label('Alamat Email <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-12">
                            <?= $form->field($model, 'subject')->textInput([
                                'placeholder' => 'Contoh: Informasi Pendaftaran Santri Baru / Sambang Santri',
                                'class' => 'form-control rounded-3 py-2'
                            ])->label('Subjek / Perihal <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-12">
                            <?= $form->field($model, 'body')->textarea([
                                'rows' => 4,
                                'placeholder' => 'Tuliskan pesan, pertanyaan, atau permohonan informasi Anda secara lengkap...',
                                'class' => 'form-control rounded-3'
                            ])->label('Isi Pesan / Pengaduan <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-12">
                            <?= $form->field($model, 'verifyCode')->widget(Captcha::class, [
                                'template' => '<div class="row align-items-center g-2"><div class="col-auto">{image}</div><div class="col">{input}</div></div>',
                                'options' => ['placeholder' => 'Ketik kode verifikasi di atas', 'class' => 'form-control rounded-3 py-2'],
                            ])->label('Kode Keamanan (Anti-Spam) <span class="text-danger">*</span>') ?>
                        </div>

                        <div class="col-12 pt-3 border-top">
                            <?= Html::submitButton('<i class="fas fa-paper-plane me-2"></i> Kirim Pesan Sekarang', [
                                'class' => 'btn btn-forest btn-lg w-100 py-3 fw-bold rounded-pill shadow-sm',
                                'name' => 'contact-button'
                            ]) ?>
                        </div>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ==========================================================================
     2. 🌟 DEPARTEMEN LAYANAN CEPAT WHATSAPP 🌟
     ========================================================================== -->
<section class="py-5 bg-white border-top">
    <div class="container-xl">
        <div class="text-center mb-5">
            <span class="subpage-hero-badge mb-2 d-inline-block">
                <i class="fab fa-whatsapp me-1 text-gold"></i> Hubungi Langsung
            </span>
            <h2 class="fw-bold text-dark mb-2">Saluran Layanan Cepat Per Departemen</h2>
            <p class="text-muted mx-auto" style="max-width: 600px;">
                Untuk respon yang lebih spesifik dan cepat, silakan klik kontak WhatsApp unit kerja yang sesuai dengan kebutuhan Anda:
            </p>
        </div>

        <div class="row g-4">
            <!-- 1. PPDB -->
            <?php 
            $d1Name = $getVal('kontak_dept_1_nama', 'Panitia PPDB');
            $d1Desc = $getVal('kontak_dept_1_desc', 'Pendaftaran santri baru, tes seleksi, & rincian biaya.');
            $d1Wa = $getVal('kontak_dept_1_wa', '+62 831-2878-2173');
            ?>
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 rounded-4 p-4 shadow-sm bg-light text-center h-100 transition-hover d-flex flex-column">
                    <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 56px; height: 56px;">
                        <i class="fas fa-user-graduate fa-lg"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1"><?= Html::encode($d1Name) ?></h6>
                    <small class="text-muted d-block mb-2"><?= Html::encode($d1Desc) ?></small>
                    <div class="badge bg-white text-dark border px-2.5 py-1.5 rounded-pill mb-3 small fw-bold">
                        <i class="fab fa-whatsapp text-success me-1"></i> <?= Html::encode($d1Wa) ?>
                    </div>
                    <a href="https://wa.me/<?= $cleanWa($d1Wa) ?>?text=<?= urlencode("Assalamu'alaikum " . $d1Name . ", saya ingin bertanya:") ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-pill mt-auto fw-bold py-2">
                        <i class="fab fa-whatsapp me-1"></i> Hubungi <?= Html::encode($d1Name) ?>
                    </a>
                </div>
            </div>

            <!-- 2. Keuangan -->
            <?php 
            $d2Name = $getVal('kontak_dept_2_nama', 'Biro Keuangan');
            $d2Desc = $getVal('kontak_dept_2_desc', 'Konfirmasi pembayaran SPP, syahriah, & rekening resmi.');
            $d2Wa = $getVal('kontak_dept_2_wa', '+62 821-3380-0683');
            ?>
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 rounded-4 p-4 shadow-sm bg-light text-center h-100 transition-hover d-flex flex-column">
                    <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 56px; height: 56px;">
                        <i class="fas fa-file-invoice-dollar fa-lg"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1"><?= Html::encode($d2Name) ?></h6>
                    <small class="text-muted d-block mb-2"><?= Html::encode($d2Desc) ?></small>
                    <div class="badge bg-white text-dark border px-2.5 py-1.5 rounded-pill mb-3 small fw-bold">
                        <i class="fab fa-whatsapp text-warning me-1"></i> <?= Html::encode($d2Wa) ?>
                    </div>
                    <a href="https://wa.me/<?= $cleanWa($d2Wa) ?>?text=<?= urlencode("Assalamu'alaikum " . $d2Name . ", saya ingin bertanya konfirmasi pembayaran:") ?>" target="_blank" class="btn btn-outline-warning btn-sm rounded-pill mt-auto fw-bold text-dark py-2">
                        <i class="fab fa-whatsapp me-1"></i> Hubungi <?= Html::encode($d2Name) ?>
                    </a>
                </div>
            </div>

            <!-- 3. Asrama Putra -->
            <?php 
            $d3Name = $getVal('kontak_dept_3_nama', 'Kesantrian Putra');
            $d3Desc = $getVal('kontak_dept_3_desc', 'Perizinan santri putra, kesehatan, dan jadwal sambang.');
            $d3Wa = $getVal('kontak_dept_3_wa', '+62 856-4321-0388');
            ?>
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 rounded-4 p-4 shadow-sm bg-light text-center h-100 transition-hover d-flex flex-column">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 56px; height: 56px;">
                        <i class="fas fa-male fa-lg"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1"><?= Html::encode($d3Name) ?></h6>
                    <small class="text-muted d-block mb-2"><?= Html::encode($d3Desc) ?></small>
                    <div class="badge bg-white text-dark border px-2.5 py-1.5 rounded-pill mb-3 small fw-bold">
                        <i class="fab fa-whatsapp text-primary me-1"></i> <?= Html::encode($d3Wa) ?>
                    </div>
                    <a href="https://wa.me/<?= $cleanWa($d3Wa) ?>?text=<?= urlencode("Assalamu'alaikum " . $d3Name . ", saya ingin menanyakan perihal santri putra:") ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill mt-auto fw-bold py-2">
                        <i class="fab fa-whatsapp me-1"></i> Hubungi <?= Html::encode($d3Name) ?>
                    </a>
                </div>
            </div>

            <!-- 4. Asrama Putri -->
            <?php 
            $d4Name = $getVal('kontak_dept_4_nama', 'Kesantrian Putri');
            $d4Desc = $getVal('kontak_dept_4_desc', 'Perizinan santri putri, kesehatan, dan titipan paket asrama.');
            $d4Wa = $getVal('kontak_dept_4_wa', '+62 852-2563-1875');
            ?>
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 rounded-4 p-4 shadow-sm bg-light text-center h-100 transition-hover d-flex flex-column">
                    <div class="rounded-circle bg-danger-subtle text-danger d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 56px; height: 56px;">
                        <i class="fas fa-female fa-lg"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1"><?= Html::encode($d4Name) ?></h6>
                    <small class="text-muted d-block mb-2"><?= Html::encode($d4Desc) ?></small>
                    <div class="badge bg-white text-dark border px-2.5 py-1.5 rounded-pill mb-3 small fw-bold">
                        <i class="fab fa-whatsapp text-danger me-1"></i> <?= Html::encode($d4Wa) ?>
                    </div>
                    <a href="https://wa.me/<?= $cleanWa($d4Wa) ?>?text=<?= urlencode("Assalamu'alaikum " . $d4Name . ", saya ingin menanyakan perihal santri putri:") ?>" target="_blank" class="btn btn-outline-danger btn-sm rounded-pill mt-auto fw-bold py-2">
                        <i class="fab fa-whatsapp me-1"></i> Hubungi <?= Html::encode($d4Name) ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     3. 🌟 ADAB & PANDUAN SAMBANG SANTRI 🌟
     ========================================================================== -->
<section class="py-5 bg-light border-top">
    <div class="container-xl">
        <div class="p-4 p-md-5 rounded-4 bg-white shadow-sm border">
            <div class="row align-items-center g-4">
                <div class="col-lg-4">
                    <span class="badge bg-gold text-dark fw-bold px-3 py-1 rounded-pill small mb-2 d-inline-block">
                        <i class="fas fa-users me-1"></i> Wali Santri & Tamu
                    </span>
                    <h3 class="fw-bold text-dark mb-3"><?= Html::encode($getVal('kontak_sambang_judul', 'Adab & Ketentuan Sambang Santri')) ?></h3>
                    <p class="text-muted small mb-0" style="line-height: 1.8;">
                        <?= Html::encode($getVal('kontak_sambang_desc', 'Demi menjaga kekhidmatan proses belajar mengajar dan tarbiyah di pondok, kami mengimbau wali santri untuk memperhatikan ketentuan kunjungan berikut.')) ?>
                    </p>
                </div>
                <div class="col-lg-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <h6 class="fw-bold text-dark mb-1"><i class="fas fa-calendar-check text-forest me-2"></i> <?= Html::encode($getVal('kontak_sambang_rule_1_judul', 'Jadwal Kunjungan')) ?></h6>
                                <p class="text-muted small mb-0"><?= Html::encode($getVal('kontak_sambang_rule_1_desc', 'Hanya diperkenankan pada hari Ahad (Minggu) pekan ke-2 dan ke-4, pukul 08.00 - 16.30 WIB.')) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <h6 class="fw-bold text-dark mb-1"><i class="fas fa-tshirt text-forest me-2"></i> <?= Html::encode($getVal('kontak_sambang_rule_2_judul', 'Pakaian & Busana')) ?></h6>
                                <p class="text-muted small mb-0"><?= Html::encode($getVal('kontak_sambang_rule_2_desc', 'Wajib berbusana muslim/muslimah rapi dan sopan (menutup aurat) di seluruh kawasan pesantren.')) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <h6 class="fw-bold text-dark mb-1"><i class="fas fa-smoking-ban text-forest me-2"></i> <?= Html::encode($getVal('kontak_sambang_rule_3_judul', 'Kawasan Bebas Rokok')) ?></h6>
                                <p class="text-muted small mb-0"><?= Html::encode($getVal('kontak_sambang_rule_3_desc', 'Dilarang keras merokok di seluruh lingkungan asrama, madrasah, dan serambi masjid.')) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <h6 class="fw-bold text-dark mb-1"><i class="fas fa-box-open text-forest me-2"></i> <?= Html::encode($getVal('kontak_sambang_rule_4_judul', 'Titipan Paket / Makanan')) ?></h6>
                                <p class="text-muted small mb-0"><?= Html::encode($getVal('kontak_sambang_rule_4_desc', 'Titipan paket makanan di luar hari sambang wajib diserahkan melalui Pos Keamanan (Satpam).')) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
