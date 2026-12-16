<?php

use frontend\assets\AppAsset;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */
/* @var $content string */

AppAsset::register($this);

/** @var \common\models\saas\SaasTenant|null $tenant */
$tenant = $this->params['tenant'] ?? (Yii::$app->has('tenantManager') ? Yii::$app->tenantManager->getActiveTenant() : null);
$template = $this->params['template'] ?? ($tenant ? ($tenant->landing_template ?: 'pesantren') : 'pesantren');

$tenantName = $tenant ? $tenant->name : 'Sistem Pendidikan Terpadu';
$tenantCode = $tenant ? $tenant->code : 'darulhikmah';
$tenantPhone = $tenant ? ($tenant->phone ?: '0812-3456-7890') : '0812-3456-7890';
$tenantEmail = $tenant ? ($tenant->email ?: 'info@' . $tenantCode . '.sch.id') : 'info@sekolah.sch.id';

// URL backend login SIAKAD tenant
$backendLoginUrl = $tenant ? $tenant->getBackendUrl() : Url::to(['/site/login']);

// Palette per template
$themeStyles = [
    'pesantren' => [
        'primary' => '#065f46',
        'primaryDark' => '#022c19',
        'accent' => '#f59e0b',
        'accentHover' => '#d97706',
        'badge' => 'PONDOK PESANTREN & TAHFIDZ',
        'bgSoft' => '#f0fdf4',
        'gradHero' => 'linear-gradient(135deg, #011b0e 0%, #065f46 50%, #047857 100%)',
        'btnClass' => 'btn-success',
    ],
    'modern_school' => [
        'primary' => '#1e40af',
        'primaryDark' => '#0f172a',
        'accent' => '#06b6d4',
        'accentHover' => '#0284c7',
        'badge' => 'SEKOLAH UNGGULAN & MODERN',
        'bgSoft' => '#eff6ff',
        'gradHero' => 'linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #2563eb 100%)',
        'btnClass' => 'btn-primary',
    ],
    'corporate_academic' => [
        'primary' => '#0f766e',
        'primaryDark' => '#134e4a',
        'accent' => '#d97706',
        'accentHover' => '#b45309',
        'badge' => 'YAYASAN PENDIDIKAN TERPADU',
        'bgSoft' => '#f0fdfa',
        'gradHero' => 'linear-gradient(135deg, #134e4a 0%, #0f766e 50%, #0d9488 100%)',
        'btnClass' => 'btn-teal',
    ],
];

$curTheme = $themeStyles[$template] ?? $themeStyles['pesantren'];
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" data-sw-url="<?= Html::encode(rtrim((string)Yii::getAlias('@web'), '/') . '/sw.js') ?>" data-sw-scope="<?= Html::encode(rtrim((string)Yii::getAlias('@web'), '/') . '/') ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, viewport-fit=cover">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title ? $this->title . ' — ' : '') ?><?= Html::encode($tenantName) ?></title>
    <?= $this->render('@common/views/_pwa_head', ['appTitle' => $tenantName]) ?>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome (Bootstrap 5 CSS/JS sudah dimuat oleh AppAsset) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="expect" href="#site-navbar" blocking="render">
    
    <style>
        :root {
            --t-primary: <?= $curTheme['primary'] ?>;
            --t-dark: <?= $curTheme['primaryDark'] ?>;
            --t-accent: <?= $curTheme['accent'] ?>;
            --t-accent-hover: <?= $curTheme['accentHover'] ?>;
            --t-soft: <?= $curTheme['bgSoft'] ?>;
            --t-hero-grad: <?= $curTheme['gradHero'] ?>;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            color: #1e293b;
            background-color: #ffffff;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* TOP PREVIEW TOOLBAR (MODAL / SWITCHER TEMPLATE) */
        .template-preview-bar {
            background: #0f172a;
            color: #ffffff;
            font-size: 0.8rem;
            padding: 8px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .template-preview-pill {
            background: rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
            padding: 4px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            font-size: 0.75rem;
            border: 1px solid transparent;
        }

        .template-preview-pill:hover,
        .template-preview-pill.active {
            background: var(--t-accent);
            color: #0f172a;
            border-color: #ffffff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.25);
        }

        /* NAVBAR STYLES */
        .navbar-tenant {
            background: var(--t-dark);
            border-bottom: 2px solid var(--t-accent);
            transition: all 0.3s ease;
        }

        .navbar-tenant .nav-link {
            color: #e2e8f0 !important;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 0.5rem 0.9rem;
            transition: all 0.2s;
        }

        .navbar-tenant .nav-link:hover {
            color: var(--t-accent) !important;
        }

        .brand-crest-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.12);
            border: 1.5px solid var(--t-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: var(--t-accent);
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
        }

        .btn-portal-login {
            background: var(--t-accent);
            color: #0f172a !important;
            font-weight: 700;
            border-radius: 8px;
            padding: 8px 18px;
            border: none;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-portal-login:hover {
            background: var(--t-accent-hover);
            color: #ffffff !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        /* FOOTER */
        .tenant-footer {
            background: #09131f;
            color: #94a3b8;
            padding-top: 60px;
            padding-bottom: 30px;
            border-top: 3px solid var(--t-accent);
        }

        .tenant-footer a {
            color: #cbd5e1;
            text-decoration: none;
            transition: color 0.2s;
        }

        .tenant-footer a:hover {
            color: var(--t-accent);
        }
    </style>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<?= $this->render('_page_intro', [
    'brandTitle' => $tenantName,
    'brandSubtitle' => $curTheme['badge'] ?? 'Portal Pendidikan Terpadu',
]) ?>

<!-- TOP PREVIEW TOOLBAR / SELECTOR TEMPLATE -->
<div class="template-preview-bar">
    <div class="d-flex align-items-center gap-2">
        <i class="fas fa-palette text-warning"></i>
        <span>Pilihan Template Landing Page: <strong><?= Html::encode($tenantName) ?></strong></span>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="text-white-50 d-none d-md-inline" style="font-size: 0.75rem;">Ubah Tampilan:</span>
        <a href="<?= Url::to(['/site/tenant-landing', 'code' => $tenantCode, 'template' => 'pesantren']) ?>" 
           class="template-preview-pill <?= $template === 'pesantren' ? 'active' : '' ?>">
            <i class="fas fa-mosque me-1"></i> Pesantren Islami
        </a>
        <a href="<?= Url::to(['/site/tenant-landing', 'code' => $tenantCode, 'template' => 'modern_school']) ?>" 
           class="template-preview-pill <?= $template === 'modern_school' ? 'active' : '' ?>">
            <i class="fas fa-graduation-cap me-1"></i> Sekolah Modern
        </a>
        <a href="<?= Url::to(['/site/tenant-landing', 'code' => $tenantCode, 'template' => 'corporate_academic']) ?>" 
           class="template-preview-pill <?= $template === 'corporate_academic' ? 'active' : '' ?>">
            <i class="fas fa-building-columns me-1"></i> Yayasan Terpadu
        </a>
    </div>
</div>

<!-- NAVBAR UTAMA TENANT -->
<nav id="site-navbar" class="navbar navbar-expand-lg navbar-dark navbar-tenant sticky-top py-2 shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= Url::to(['/site/tenant-landing', 'code' => $tenantCode]) ?>">
            <div class="brand-crest-box">
                <i class="fas <?= $template === 'pesantren' ? 'fa-mosque' : ($template === 'modern_school' ? 'fa-graduation-cap' : 'fa-building-columns') ?>"></i>
            </div>
            <div class="d-flex flex-column" style="line-height: 1.2;">
                <span class="fw-bold text-white fs-6"><?= Html::encode($tenantName) ?></span>
                <span class="text-warning fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.05em;"><?= $curTheme['badge'] ?></span>
            </div>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTenantContent" aria-controls="navbarTenantContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarTenantContent">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="#beranda">Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#profil">Profil & Visi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#unit">Jenjang Pendidikan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#keunggulan">Program Unggulan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#ppdb">Info PPDB</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#kontak">Kontak</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="#ppdb" class="btn btn-outline-light btn-sm fw-bold px-3 py-2" style="border-radius: 8px;">
                    <i class="fas fa-user-plus me-1 text-warning"></i> PPDB Online
                </a>
                <a href="<?= Html::encode($backendLoginUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-portal-login btn-sm" title="Login ke Sistem Akademik <?= Html::encode($tenantName) ?>">
                    <i class="fas fa-lock"></i>
                    <span>Login SIAKAD</span>
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- MAIN CONTENT AREA -->
<main>
    <?= $content ?>
</main>

<!-- FOOTER KHUSUS TENANT -->
<footer class="tenant-footer" id="kontak">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="brand-crest-box" style="width: 38px; height: 38px; font-size: 1rem;">
                        <i class="fas <?= $template === 'pesantren' ? 'fa-mosque' : 'fa-school' ?>"></i>
                    </div>
                    <div>
                        <h6 class="text-white fw-bold m-0"><?= Html::encode($tenantName) ?></h6>
                        <small class="text-warning"><?= $curTheme['badge'] ?></small>
                    </div>
                </div>
                <p class="small text-muted mb-3">
                    Mewujudkan ekosistem pendidikan yang unggul, berkarakter, dan berdaya saing global melalui integrasi ilmu pengetahuan dan adab akhlak mulia.
                </p>
                <div class="d-flex gap-2">
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $tenantPhone) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success" style="border-radius: 8px;">
                        <i class="fab fa-whatsapp me-1"></i> WhatsApp
                    </a>
                    <a href="mailto:<?= Html::encode($tenantEmail) ?>" class="btn btn-sm btn-outline-light" style="border-radius: 8px;">
                        <i class="fas fa-envelope me-1"></i> Email Resmi
                    </a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="text-white fw-bold mb-3">Menu Cepat</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                    <li><a href="#beranda"><i class="fas fa-angle-right me-1 text-warning"></i> Beranda</a></li>
                    <li><a href="#profil"><i class="fas fa-angle-right me-1 text-warning"></i> Profil Lembaga</a></li>
                    <li><a href="#unit"><i class="fas fa-angle-right me-1 text-warning"></i> Jenjang Pendidikan</a></li>
                    <li><a href="#keunggulan"><i class="fas fa-angle-right me-1 text-warning"></i> Program Unggulan</a></li>
                    <li><a href="#ppdb"><i class="fas fa-angle-right me-1 text-warning"></i> Pendaftaran PPDB</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-bold mb-3">Portal Layanan</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                    <li><a href="<?= Html::encode($backendLoginUrl) ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-user-shield me-1 text-warning"></i> Portal Guru & Staf</a></li>
                    <li><a href="<?= Html::encode($backendLoginUrl) ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-user-graduate me-1 text-warning"></i> Portal Santri & Siswa</a></li>
                    <li><a href="<?= Html::encode($backendLoginUrl) ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-users me-1 text-warning"></i> Portal Wali Santri</a></li>
                    <li><a href="#ppdb"><i class="fas fa-file-invoice-dollar me-1 text-warning"></i> Rekening Biaya Masuk</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-bold mb-3">Sekretariat & Kontak</h6>
                <p class="small text-muted mb-2">
                    <i class="fas fa-map-marker-alt text-warning me-2"></i>
                    <?= Html::encode($tenant->getLandingConfigData()['address'] ?? 'Jl. Pendidikan Terpadu No. 1') ?>
                </p>
                <p class="small text-muted mb-2">
                    <i class="fas fa-phone-alt text-warning me-2"></i>
                    <?= Html::encode($tenantPhone) ?>
                </p>
                <p class="small text-muted mb-0">
                    <i class="fas fa-envelope text-warning me-2"></i>
                    <?= Html::encode($tenantEmail) ?>
                </p>
            </div>
        </div>

        <div class="pt-4 mt-4 border-top border-secondary border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-3 small text-muted">
            <div>
                &copy; <?= date('Y') ?> <strong><?= Html::encode($tenantName) ?></strong>. Seluruh Hak Cipta Dilindungi.
            </div>
            <div>
                <span class="badge bg-dark text-warning border border-warning border-opacity-25 px-2 py-1">
                    <i class="fas fa-shield-halved me-1"></i> Powered by Cendekia Multi-Tenant Cloud
                </span>
            </div>
        </div>
    </div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
