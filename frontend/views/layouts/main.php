<?php
use frontend\assets\AppAsset;
use yii\helpers\Html;
use yii\helpers\Url;

AppAsset::register($this);

// 🌟 Deteksi Cerdas URL Portal Login SIAKAD & Tenant Aktif
$activeTenant = $this->params['tenant'] ?? (Yii::$app->has('tenantManager') ? Yii::$app->tenantManager->getActiveTenant() : null);
$tenantConfig = $activeTenant ? $activeTenant->getLandingConfigData() : [];
$isDarulHikmah = ($activeTenant ? ($activeTenant->code === 'darulhikmah') : true);
$tenantName = $activeTenant ? $activeTenant->name : 'Pondok Pesantren Darul Hikmah Kyai Abdan';
$isPesantren = ($activeTenant && method_exists($activeTenant, 'isPesantren')) ? $activeTenant->isPesantren() : true;

if ($activeTenant) {
    $backendLoginUrl = $activeTenant->getBackendLoginUrl();
} else {
    $hostInfo = Yii::$app->request->hostInfo;
    $baseUrl = Yii::$app->request->baseUrl ?? '';
    if (strpos($hostInfo, ':8088') !== false) {
        $backendLoginUrl = str_replace(':8088', ':8089', $hostInfo) . '/index.php?r=site/login';
    } elseif (strpos($baseUrl, 'frontend/web') !== false) {
        $backendLoginUrl = rtrim($hostInfo, '/') . str_replace('frontend/web', 'backend/web', $baseUrl) . '/index.php?r=site/login';
    } else {
        $backendLoginUrl = rtrim($hostInfo, '/') . '/backend/web/index.php?r=site/login';
    }
}
$backendUrl = $backendLoginUrl;
$currentRoute = Yii::$app->controller ? Yii::$app->controller->route : '';

// 🌟 Ambil Pengaturan Kontak & Medsos Global dari WordPress ACF / Tenant Config
$kontakAcf = [];
if ($isDarulHikmah && Yii::$app->controller && method_exists(Yii::$app->controller, 'getWordPressPageAcf')) {
    $kontakAcf = Yii::$app->controller->getWordPressPageAcf('pengaturan-kontak') ?: [];
}
$getKontakVal = function($key, $default = '') use ($kontakAcf, $tenantConfig, $isDarulHikmah) {
    if (isset($tenantConfig[$key]) && is_string($tenantConfig[$key]) && trim($tenantConfig[$key]) !== '') {
        return $tenantConfig[$key];
    }
    if ($isDarulHikmah && isset($kontakAcf[$key]) && is_string($kontakAcf[$key]) && trim($kontakAcf[$key]) !== '') {
        return $kontakAcf[$key];
    }
    return $default;
};

// Pembersih Nomor WhatsApp
$cleanWa = function($num) use ($isDarulHikmah) {
    $c = preg_replace('/[^0-9]/', '', (string)$num);
    if (substr($c, 0, 1) === '0') {
        $c = '62' . substr($c, 1);
    }
    return $c ?: ($isDarulHikmah ? '6285727221118' : '');
};

$isDevTenantParam = (defined('YII_ENV_DEV') && YII_ENV_DEV)
    || in_array(strtolower((string)Yii::$app->request->serverName), ['localhost', '127.0.0.1', '::1'], true);
$tenantCodeParam = ($isDevTenantParam && $activeTenant) ? $activeTenant->code : null;

$topbarTag = $getKontakVal('topbar_tag', 'PPDB 2026/2027 Dibuka');
$alamatLengkap = $getKontakVal('kontak_alamat', ($activeTenant && $activeTenant->hasAttribute('address') && !empty($activeTenant->address)) ? $activeTenant->address : ($isDarulHikmah ? 'Jl. Balak. 03km Kembangkuning, Kembang Kuning, Rejosari, Kec. Pakis, Kabupaten Magelang, Jawa Tengah 56266' : 'Kampus Pendidikan Terpadu'));
$waNumber = $getKontakVal('kontak_whatsapp', ($activeTenant && $activeTenant->phone) ? $activeTenant->phone : ($isDarulHikmah ? '+62 857-2722-1118' : ''));
$emailPondok = $getKontakVal('kontak_email', ($activeTenant && $activeTenant->email) ? $activeTenant->email : ($isDarulHikmah ? 'ponpeskyaiabdan@gmail.com' : ''));
$jamPelayanan = $getKontakVal('kontak_jam_pelayanan', 'Senin - Sabtu: 07.30 - 16.00 WIB');
$teleponKantor = $getKontakVal('kontak_telepon', $waNumber);
$igUrl = $getKontakVal('sosmed_instagram', 'https://www.instagram.com/ponpes_kyaiabdan?stkn=dzNrendtdzRxenlt');
$ytUrl = $getKontakVal('sosmed_youtube', 'https://www.youtube.com/@PonpesKyaiAbdan/featured');
$fbUrl = $getKontakVal('sosmed_facebook', 'https://www.facebook.com/share/1DZiyQMgJb/');
$ttUrl = $getKontakVal('sosmed_tiktok', 'https://www.tiktok.com/@ponpes_kyaiabdan?_r=1&_t=ZS-9AAPIWnnGLs');
$rawMapsLink = trim($getKontakVal('kontak_maps_link', 'https://maps.app.goo.gl/CPz63UW6NWooJAHY9'), "'\" ");
$mapsLink = (!empty($rawMapsLink) && strpos($rawMapsLink, 'http') === 0) ? $rawMapsLink : 'https://maps.app.goo.gl/CPz63UW6NWooJAHY9';
$footerDesc = $getKontakVal('footer_deskripsi', $tenantConfig['tentang_deskripsi'] ?? 'Membina generasi muslim unggul yang berakhlakul karimah, berakar kuat pada nilai salafush sholih, dan menguasai keilmuan sains & teknologi modern.');

// 🌟 Logo & Branding Resmi Pesantren
$pesantrenLogo = \common\models\User::getPesantrenLogoUrl();
$brandInfo = \common\models\User::getPesantrenBrand();
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" data-sw-url="<?= Html::encode(rtrim((string)Yii::getAlias('@web'), '/') . '/sw.js') ?>" data-sw-scope="<?= Html::encode(rtrim((string)Yii::getAlias('@web'), '/') . '/') ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, viewport-fit=cover">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?> - <?= Html::encode($tenantName) ?></title>
    <?= $this->render('@common/views/_pwa_head', ['appTitle' => $brandInfo['nama'] ?? $tenantName]) ?>
    
    <!-- Google Fonts Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 Icons Modern -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="expect" href="#site-navbar" blocking="render">
    
    <style>
        .subpage-hero,
        .subpage-hero.pattern-islamic-dark {
            background-color: #042f1a !important;
            background: linear-gradient(135deg, #021e10 0%, #064024 45%, #0b5934 85%, #053b20 100%) !important;
            background-image: 
                radial-gradient(rgba(255, 255, 255, 0.08) 1.5px, transparent 1.5px),
                radial-gradient(rgba(245, 158, 11, 0.12) 1.5px, transparent 1.5px),
                linear-gradient(135deg, #021e10 0%, #064024 45%, #0b5934 85%, #053b20 100%) !important;
            background-size: 32px 32px, 32px 32px, 100% 100% !important;
            background-position: 0 0, 16px 16px, 0 0 !important;
            color: #ffffff !important;
            padding: clamp(32px, 5vw, 60px) 0 clamp(28px, 4.5vw, 55px) 0 !important;
            border-bottom: 3px solid rgba(245, 158, 11, 0.35) !important;
            box-shadow: inset 0 -15px 30px rgba(0, 0, 0, 0.25) !important;
            position: relative;
        }
        .subpage-hero h1,
        .subpage-hero .display-5,
        .subpage-hero .subpage-hero-title {
            color: #ffffff !important;
            font-weight: 800 !important;
            letter-spacing: -0.025em;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
        }
        .subpage-hero p.lead,
        .subpage-hero p.text-white-50 {
            color: rgba(240, 253, 244, 0.9) !important;
        }
        .subpage-hero .breadcrumb-item,
        .subpage-hero .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.75) !important;
        }
        .subpage-hero .breadcrumb-item.active {
            color: #fbbf24 !important;
        }
        .subpage-hero .badge-gold-modern,
        .subpage-hero-badge {
            background: rgba(245, 158, 11, 0.18) !important;
            border: 1px solid rgba(245, 158, 11, 0.5) !important;
            color: #fde047 !important;
        }
        .btn-glass-hero {
            background: rgba(255, 255, 255, 0.12) !important;
            border: 1.5px solid rgba(255, 255, 255, 0.35) !important;
            color: #ffffff !important;
        }
        .btn-glass-hero:hover {
            background: rgba(255, 255, 255, 0.24) !important;
            border-color: #fbbf24 !important;
            color: #ffffff !important;
        }
    </style>
    
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<?php if (Yii::$app->has('session') && Yii::$app->session->has('_post_login_splash')): ?>
    <?= $this->render('@common/views/_post_login_splash') ?>
<?php else: ?>
    <?= $this->render('_page_intro', [
        'brandTitle' => $brandInfo['full'] ?? $tenantName,
        'brandSubtitle' => $this->title ? strip_tags((string)$this->title) : 'Pondok Pesantren Terpadu',
        'brandLogo' => $pesantrenLogo,
    ]) ?>
<?php endif; ?>

<!-- 🌟 TOPBAR INFORMASI PESANTREN 🌟 -->
<div class="topbar-pesantren py-1 d-none d-lg-block">
    <div class="container-xl">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <span class="topbar-tag">
                    <i class="fas fa-bullhorn me-1"></i> <?= Html::encode($topbarTag) ?>
                </span>
                <?php $lokasiSingkat = $getKontakVal('kontak_lokasi_singkat', $isDarulHikmah ? 'Pakis, Magelang' : 'Kampus Terpadu'); ?>
                <a href="<?= Html::encode($mapsLink) ?>" target="_blank" rel="noopener noreferrer" class="small text-decoration-none text-white-50" title="<?= Html::encode($alamatLengkap) ?>">
                    <i class="fas fa-map-marker-alt text-warning me-1"></i> <?= Html::encode($lokasiSingkat) ?>
                </a>
                <span class="text-white-50 small">|</span>
                <a href="https://wa.me/<?= $cleanWa($waNumber) ?>" target="_blank" rel="noopener noreferrer" class="small text-decoration-none text-white-50">
                    <i class="fab fa-whatsapp text-success me-1"></i> <?= Html::encode($waNumber) ?>
                </a>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="mailto:<?= Html::encode($emailPondok) ?>" class="small text-decoration-none text-white-50">
                    <i class="fas fa-envelope me-1 text-warning"></i> <?= Html::encode($emailPondok) ?>
                </a>
                <span class="text-white-50 small">|</span>
                <a href="<?= Html::encode($backendUrl) ?>" target="_blank" rel="noopener noreferrer" class="small fw-semibold text-warning text-decoration-none">
                    <i class="fas fa-shield-alt me-1"></i> Portal SIAKAD
                </a>
            </div>
        </div>
    </div>
</div>

<!-- 🌟 NAVBAR MODERN STICKY (RAPI & ANTI-BERTUMPUK) 🌟 -->
<nav id="site-navbar" class="navbar navbar-expand-lg navbar-custom">
    <div class="container-xl">
        <!-- Brand & Crest Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none py-0 me-3" href="<?= Url::home() ?>">
            <div class="brand-crest" style="width: 42px; height: 42px; min-width: 42px; overflow: hidden; padding: 2px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: rgba(255, 255, 255, 0.08); border: 1.5px solid #fbbf24; box-shadow: 0 4px 14px rgba(0,0,0,0.25);">
                <?php if (!empty($pesantrenLogo)): ?>
                    <img src="<?= Html::encode($pesantrenLogo) ?>" alt="Logo Pesantren" style="max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px;">
                <?php else: ?>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2L4 6V12C4 16.5 7.5 20.7 12 22C16.5 20.7 20 16.5 20 12V6L12 2Z" fill="#087443" stroke="#f59e0b" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="M12 7V16M8.5 11.5L12 16L15.5 11.5" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="12" cy="5.5" r="1.2" fill="#fbbf24"/>
                    </svg>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-column">
                <span class="brand-title" style="font-size: 1.05rem; letter-spacing: -0.01em;"><?= Html::encode($brandInfo['nama']) ?></span>
                <span class="brand-subtitle" style="font-size: 0.65rem; letter-spacing: 0.12em;"><?= Html::encode($brandInfo['subnama']) ?></span>
            </div>
        </a>
        
        <!-- Mobile Toggle Button (Bootstrap 5) -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="fas fa-bars text-success"></i>
        </button>

        <!-- Navbar Links & CTA -->
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto mb-3 mb-lg-0 py-2 py-lg-0 align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link <?= ($currentRoute == 'site/index') ? 'active' : '' ?>" href="<?= Url::home() ?>">
                        Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentRoute == 'site/profil') ? 'active' : '' ?>" href="<?= Url::to(['/site/profil']) ?>">
                        Profil
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentRoute == 'site/pendidikan' || $currentRoute == 'site/unit') ? 'active' : '' ?>" href="<?= Url::to(['/site/pendidikan']) ?>">
                        Pendidikan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentRoute == 'site/pesantren') ? 'active' : '' ?>" href="<?= Url::to(['/site/pesantren']) ?>">
                        Pesantren
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentRoute == 'site/biaya') ? 'active' : '' ?>" href="<?= Url::to(['/site/biaya']) ?>">
                        Biaya
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentRoute == 'site/semua-berita' || $currentRoute == 'site/berita') ? 'active' : '' ?>" href="<?= Url::to(['/site/semua-berita']) ?>">
                        Berita
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentRoute == 'site/galeri') ? 'active' : '' ?>" href="<?= Url::to(['/site/galeri']) ?>">
                        Galeri
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentRoute == 'site/contact') ? 'active' : '' ?>" href="<?= Url::to(['/site/contact']) ?>">
                        Kontak
                    </a>
                </li>
            </ul>

            <!-- Action Buttons: Clean, Uniform & Single-Line -->
            <div class="navbar-cta-group d-flex align-items-center gap-2 mt-3 mt-lg-0 flex-nowrap">
                <a href="<?= Html::encode($backendUrl) ?>" class="btn btn-outline-custom btn-nav-action" target="_blank" rel="noopener noreferrer" title="Sistem Informasi Akademik">
                    <i class="fas fa-laptop-code"></i><span>SIAKAD</span>
                </a>
                <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-primary-custom btn-nav-action btn-nav-ppdb">
                    <i class="fas fa-user-plus"></i><span>Daftar PPDB</span>
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- 🌟 KONTEN UTAMA HALAMAN 🌟 -->
<main>
    <?= $content ?>
</main>

<!-- 🌟 FOOTER ULTRA-MODERN 🌟 -->
<footer class="footer-modern pt-5 pb-4 mt-5">
    <div class="container pt-3">
        <div class="row g-4">
            <!-- Kolom 1: Profil Pesantren -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="brand-crest" style="width: 48px; height: 48px; min-width: 48px; overflow: hidden; padding: 2px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: rgba(255, 255, 255, 0.08); border: 1.5px solid #fbbf24;">
                        <?php if (!empty($pesantrenLogo)): ?>
                            <img src="<?= Html::encode($pesantrenLogo) ?>" alt="Logo Pesantren" style="max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px;">
                        <?php else: ?>
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 2L4 6V12C4 16.5 7.5 20.7 12 22C16.5 20.7 20 16.5 20 12V6L12 2Z" fill="#087443" stroke="#f59e0b" stroke-width="1.5"/>
                                <path d="M12 7V16M8.5 11.5L12 16L15.5 11.5" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h5 class="fw-bold text-white m-0" style="font-size: 1.15rem;"><?= Html::encode($brandInfo['full']) ?></h5>
                        <small class="text-warning fw-semibold">Pondok Pesantren Terpadu</small>
                    </div>
                </div>
                <p class="text-white-50" style="font-size: 0.9rem; line-height: 1.7;">
                    <?= Html::encode($footerDesc) ?>
                </p>
                <div class="d-flex align-items-center gap-2 mt-4">
                    <a href="<?= Html::encode($igUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="<?= Html::encode($ytUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" title="YouTube"><i class="fab fa-youtube"></i></a>
                    <a href="<?= Html::encode($fbUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="<?= Html::encode($ttUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" title="TikTok"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>

            <!-- Kolom 2: Ekosistem Jenjang Pendidikan -->
            <div class="col-lg-3 col-6 mb-4">
                <h6 class="footer-heading">Jenjang Pendidikan</h6>
                <ul class="list-unstyled footer-links">
                    <?php
                    $footerUnits = $this->params['units'] ?? null;
                    if (empty($footerUnits)) {
                        try {
                            $unitCacheKey = 'frontend_footer_units_' . ($activeTenant ? $activeTenant->code : 'default');
                            if (Yii::$app->has('cache') && Yii::$app->cache) {
                                $footerUnits = Yii::$app->cache->getOrSet($unitCacheKey, function () {
                                    return \common\models\UnitPendidikan::find()->all();
                                }, 300);
                            } else {
                                $footerUnits = \common\models\UnitPendidikan::find()->all();
                            }
                        } catch (\Throwable $e) {
                            $footerUnits = [];
                        }
                    }
                    if (!empty($footerUnits)):
                        foreach (array_slice($footerUnits, 0, 6) as $fu):
                            $fuLower = strtolower(trim((string)$fu->nama_unit));
                            if (strpos($fuLower, 'paud') !== false || strpos($fuLower, 'tk') !== false || strpos($fuLower, 'ra ') !== false) {
                                $fuUrl = Url::to(['/site/unit', 'slug' => 'paud', 'tenant' => $tenantCodeParam]);
                            } elseif (preg_match('/\bmi\b|ibtidaiyah|\bsd\b/', $fuLower)) {
                                $fuUrl = Url::to(['/site/unit', 'slug' => 'mi', 'tenant' => $tenantCodeParam]);
                            } elseif (strpos($fuLower, 'mts') !== false || strpos($fuLower, 'tsanawiyah') !== false || strpos($fuLower, 'smp') !== false) {
                                $fuUrl = Url::to(['/site/unit', 'slug' => 'mts', 'tenant' => $tenantCodeParam]);
                            } elseif (preg_match('/\bma\b|aliyah|\bsma\b|\bsmk\b/', $fuLower)) {
                                $fuUrl = Url::to(['/site/unit', 'slug' => 'ma', 'tenant' => $tenantCodeParam]);
                            } elseif (strpos($fuLower, 'diniyah') !== false || strpos($fuLower, 'madin') !== false || strpos($fuLower, 'pondok') !== false || strpos($fuLower, 'pesantren') !== false) {
                                $fuUrl = Url::to(['/site/pesantren', 'tenant' => $tenantCodeParam]);
                            } elseif (strpos($fuLower, 's2') !== false || strpos($fuLower, 'magister') !== false || strpos($fuLower, 'pasca') !== false) {
                                $fuUrl = Url::to(['/site/unit', 'slug' => 's2', 'tenant' => $tenantCodeParam]);
                            } elseif (strpos($fuLower, 'kuliah') !== false || strpos($fuLower, 's1') !== false || strpos($fuLower, 'sarjana') !== false || strpos($fuLower, 'undaris') !== false) {
                                $fuUrl = Url::to(['/site/unit', 'slug' => 's1', 'tenant' => $tenantCodeParam]);
                            } else {
                                $fuSlug = trim((string)preg_replace('/[^a-z0-9]+/', '-', $fuLower), '-');
                                $fuUrl = Url::to(['/site/unit', 'slug' => $fuSlug, 'tenant' => $tenantCodeParam]);
                            }
                    ?>
                            <li><a href="<?= $fuUrl ?>"><i class="fas fa-chevron-right text-success small"></i> <?= Html::encode($fu->nama_unit) ?></a></li>
                    <?php 
                        endforeach;
                    else: 
                    ?>
                        <li><a href="<?= Url::to(['/site/unit', 'slug' => 'paud']) ?>"><i class="fas fa-chevron-right text-success small"></i> PAUD Qu ABC Elrahma</a></li>
                        <li><a href="<?= Url::to(['/site/unit', 'slug' => 'mi']) ?>"><i class="fas fa-chevron-right text-success small"></i> MI Al-Qur'an</a></li>
                        <li><a href="<?= Url::to(['/site/unit', 'slug' => 'mts']) ?>"><i class="fas fa-chevron-right text-success small"></i> MTs YASPI Pakis</a></li>
                        <li><a href="<?= Url::to(['/site/unit', 'slug' => 'ma']) ?>"><i class="fas fa-chevron-right text-success small"></i> MA Progresif</a></li>
                        <li><a href="<?= Url::to(['/site/unit', 'slug' => 's1']) ?>"><i class="fas fa-chevron-right text-success small"></i> S1 FAI UNDARIS</a></li>
                        <li><a href="<?= Url::to(['/site/unit', 'slug' => 's2']) ?>"><i class="fas fa-chevron-right text-success small"></i> S2 FAI UNDARIS</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Kolom 3: Kepesantrenan & Tautan Cepat -->
            <div class="col-lg-2 col-6 mb-4">
                <h6 class="footer-heading"><?= $isPesantren ? 'Kepesantrenan' : 'Program Sekolah' ?></h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= Url::to(['/site/pesantren', 'tenant' => $tenantCodeParam]) ?>"><i class="fas fa-chevron-right text-success small"></i> Kurikulum <?= $isPesantren ? 'Diniyah' : 'Unggulan' ?></a></li>
                    <li><a href="<?= Url::to(['/site/pesantren', 'tenant' => $tenantCodeParam]) ?>"><i class="fas fa-chevron-right text-success small"></i> Tahfidzul Qur'an</a></li>
                    <li><a href="<?= Url::to(['/site/ppdb', 'tenant' => $tenantCodeParam]) ?>"><i class="fas fa-chevron-right text-success small"></i> Informasi PPDB</a></li>
                    <li><a href="<?= Url::to(['/site/biaya', 'tenant' => $tenantCodeParam]) ?>"><i class="fas fa-chevron-right text-success small"></i> Biaya Pendidikan</a></li>
                    <li><a href="<?= Url::to(['/site/semua-berita', 'tenant' => $tenantCodeParam]) ?>"><i class="fas fa-chevron-right text-success small"></i> Berita & Artikel</a></li>
                    <li><a href="<?= Url::to(['/site/galeri', 'tenant' => $tenantCodeParam]) ?>"><i class="fas fa-chevron-right text-success small"></i> Galeri Kegiatan</a></li>
                    <li><a href="<?= Html::encode($backendUrl) ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-chevron-right text-success small"></i> Portal SIAKAD</a></li>
                </ul>
            </div>

            <!-- Kolom 4: Sekretariat & Narahubung -->
            <div class="col-lg-3 col-md-6 mb-4">
                <h6 class="footer-heading">Sekretariat</h6>
                <div class="d-flex flex-column gap-2 text-white-50" style="font-size: 0.875rem;">
                    <div class="d-flex gap-2">
                        <i class="fas fa-map-marked-alt text-warning mt-1"></i>
                        <span><a href="<?= Html::encode($mapsLink) ?>" target="_blank" rel="noopener noreferrer" class="text-white-50 text-decoration-none hover-white"><?= Html::encode($alamatLengkap) ?></a></span>
                    </div>
                    <div class="d-flex gap-2">
                        <i class="fas fa-phone-alt text-success mt-1"></i>
                        <span><?= Html::encode($teleponKantor) ?> / <?= Html::encode($waNumber) ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <i class="fas fa-envelope text-warning mt-1"></i>
                        <span><?= Html::encode($emailPondok) ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <i class="fas fa-clock text-info mt-1"></i>
                        <span><?= Html::encode($jamPelayanan) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <hr class="my-4" style="border-color: rgba(255,255,255,0.1);">

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center text-center text-md-start text-white-50 small gap-2">
            <div>
                &copy; <?= date('Y') ?> <strong><?= Html::encode($brandInfo['full'] ?? 'Sistem Pesantren') ?></strong>. Seluruh Hak Cipta Dilindungi.
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-2 gap-sm-3">
                <a href="<?= Url::to(['/site/profil', 'tenant' => $tenantCodeParam]) ?>" class="text-white-50 text-decoration-none hover-white">Tentang Kami</a>
                <span>•</span>
                <a href="<?= Url::to(['/site/ppdb', 'tenant' => $tenantCodeParam]) ?>" class="text-white-50 text-decoration-none hover-white">Brosur PPDB</a>
                <span>•</span>
                <a href="<?= Url::to(['/site/contact', 'tenant' => $tenantCodeParam]) ?>" class="text-white-50 text-decoration-none hover-white">Kontak</a>
            </div>
        </div>
    </div>
</footer>

<!-- 🌟 FLOATING WHATSAPP BUTTON 🌟 -->
<a href="https://wa.me/<?= $cleanWa($waNumber) ?>?text=<?= urlencode("Assalamu'alaikum Admin PPDB " . ($brandInfo['full'] ?? 'Pesantren') . ", saya ingin bertanya informasi pendaftaran") ?>" 
   target="_blank" rel="noopener noreferrer" 
   class="floating-whatsapp" 
   title="Konsultasi WhatsApp">
    <i class="fab fa-whatsapp floating-whatsapp-icon"></i>
    <span class="d-none d-sm-inline">Tanya PPDB Online</span>
</a>

<!-- 🌟 BACK TO TOP BUTTON 🌟 -->
<button type="button" class="btn-back-to-top" id="btnBackToTop" title="Kembali ke atas">
    <i class="fas fa-arrow-up"></i>
</button>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>