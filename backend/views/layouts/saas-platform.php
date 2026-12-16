<?php

/* @var $this \yii\web\View */
/* @var $content string */

use backend\assets\AppAsset;
use yii\helpers\Html;
use yii\helpers\Url;

AppAsset::register($this);

$saasAdmin = Yii::$app->saasAdmin->identity;
$adminName = $saasAdmin ? $saasAdmin->username : 'Super Admin';
$adminEmail = $saasAdmin ? $saasAdmin->email : 'admin@cendekia.id';
$currentAction = Yii::$app->controller->action->id ?? '';

$avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($adminName) . '&background=047857&color=fff&bold=true';
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title ? $this->title . ' - ' : '') ?>Cendekia Multi-Tenant SaaS Platform Console</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Amiri:wght@400;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Icons Modern -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="expect" href="#appNavbar" blocking="render">

    <!-- SweetAlert2 Modern Alert & Confirmation -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js" crossorigin="anonymous"></script>

    <?php $this->head() ?>
</head>
<body class="backend-body">
<?php $this->beginBody() ?>
<?= $this->render('@common/views/_post_login_splash') ?>

<div class="app-wrapper" id="appWrapper">
    <!-- Backdrop for Mobile Drawer -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Main Sidebar Container with Royal Emerald & Amber Gold Uniform Theme -->
    <aside class="app-sidebar" id="appSidebar">
        <!-- Brand & Crest Logo -->
        <div class="sidebar-brand">
            <a href="<?= Url::to(['/saas/index']) ?>" class="d-flex align-items-center gap-2 text-decoration-none">
                <div class="brand-crest">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2L4 6V12C4 16.5 7.5 20.7 12 22C16.5 20.7 20 16.5 20 12V6L12 2Z" fill="#087443" stroke="#f59e0b" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="M12 7V16M8.5 11.5L12 16L15.5 11.5" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="12" cy="5.5" r="1.2" fill="#fbbf24"/>
                    </svg>
                </div>
                <div class="d-flex flex-column" style="line-height: 1.25;">
                    <span class="brand-title" style="font-size: 0.95rem; font-weight: 800; color: #ffffff; letter-spacing: -0.01em;">CENDEKIA SAAS</span>
                    <span class="brand-subtitle" style="font-size: 0.65rem; font-weight: 700; color: #fbbf24; letter-spacing: 0.12em;">PLATFORM CONSOLE • MULTI-TENANT</span>
                </div>
            </a>
            <button type="button" class="btn btn-sm btn-nav-icon d-lg-none" id="sidebarCloseBtn" aria-label="Tutup Menu">
                <i class="fas fa-times text-white"></i>
            </button>
        </div>

        <!-- User Profile Card -->
        <div class="sidebar-user-card">
            <div class="sidebar-user-avatar">
                <img src="<?= $avatarUrl ?>" alt="Super Admin Avatar">
                <span class="status-pulse-dot" title="Status: Online"></span>
            </div>
            <div class="sidebar-user-info">
                <span class="sidebar-user-name">
                    <?= Html::encode($adminName) ?>
                </span>
                <div class="sidebar-role-badge">
                    <i class="fas fa-crown text-warning"></i>
                    <span>Super Admin Platform</span>
                </div>
            </div>
        </div>

        <!-- Navigation Menu Items -->
        <div class="sidebar-content">
            <ul class="sidebar-nav">
                <li class="sidebar-heading">
                    <span>OVERVIEW PLATFORM</span>
                </li>
                <li class="sidebar-item">
                    <a href="<?= Url::to(['/saas/index']) ?>" class="sidebar-link <?= $currentAction == 'index' ? 'active' : '' ?>">
                        <i class="fas fa-chart-pie sidebar-icon"></i>
                        <span class="sidebar-label">Ringkasan Platform</span>
                    </a>
                </li>

                <li class="sidebar-heading">
                    <span>PELANGGAN & TENANT</span>
                </li>
                <li class="sidebar-item">
                    <a href="<?= Url::to(['/saas/tenants']) ?>" class="sidebar-link <?= in_array($currentAction, ['tenants', 'view-tenant']) ? 'active' : '' ?>">
                        <i class="fas fa-school sidebar-icon"></i>
                        <span class="sidebar-label">Daftar Tenant Yayasan</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= Url::to(['/saas/portals']) ?>" class="sidebar-link <?= $currentAction == 'portals' ? 'active' : '' ?>">
                        <i class="fas fa-compass sidebar-icon text-warning"></i>
                        <span class="sidebar-label">Portal & Shortcut Sekolah</span>
                        <span class="badge badge-success sidebar-badge" style="font-size: 10px; padding: 2px 7px;">Akses</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= Url::to(['/saas/create-tenant']) ?>" class="sidebar-link <?= $currentAction == 'create-tenant' ? 'active' : '' ?>">
                        <i class="fas fa-plus-circle sidebar-icon"></i>
                        <span class="sidebar-label">Onboarding Tenant Baru</span>
                    </a>
                </li>

                <li class="sidebar-heading">
                    <span>BISNIS & LAYANAN</span>
                </li>
                <li class="sidebar-item">
                    <a href="<?= Url::to(['/saas/plans']) ?>" class="sidebar-link <?= in_array($currentAction, ['plans', 'update-plan']) ? 'active' : '' ?>">
                        <i class="fas fa-tags sidebar-icon"></i>
                        <span class="sidebar-label">Paket & Harga Langganan</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= Url::to(['/saas/domains']) ?>" class="sidebar-link <?= $currentAction == 'domains' ? 'active' : '' ?>">
                        <i class="fas fa-globe sidebar-icon"></i>
                        <span class="sidebar-label">Pengelolaan Domain</span>
                    </a>
                </li>

                <li class="sidebar-heading">
                    <span>SISTEM & KEAMANAN</span>
                </li>
                <li class="sidebar-item">
                    <a href="<?= Url::to(['/saas/health']) ?>" class="sidebar-link <?= $currentAction == 'health' ? 'active' : '' ?>">
                        <i class="fas fa-heartbeat sidebar-icon"></i>
                        <span class="sidebar-label">Database & Server Health</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= Url::to(['/saas/audit-logs']) ?>" class="sidebar-link <?= $currentAction == 'audit-logs' ? 'active' : '' ?>">
                        <i class="fas fa-clipboard-list sidebar-icon"></i>
                        <span class="sidebar-label">Audit Log Platform</span>
                    </a>
                </li>
            </ul>
        </div>
    </aside>

    <!-- Main Content Shell -->
    <div class="app-main">
        <!-- Top Navbar Uniform with Royal Emerald & Amber Theme -->
        <header id="appNavbar" class="app-navbar">
            <!-- Navbar Left -->
            <div class="navbar-left">
                <button type="button" class="btn-nav-toggle" id="sidebarToggle" title="Buka / Tutup Sidebar" aria-label="Toggle Sidebar">
                    <i class="fas fa-bars"></i>
                </button>

                <div class="navbar-page-indicator d-none d-sm-flex">
                    <span class="navbar-app-title">CENDEKIA SAAS</span>
                    <span class="navbar-app-subtitle">Multi-Tenant Management Console</span>
                </div>
            </div>

            <!-- Navbar Right Actions -->
            <div class="navbar-right">
                <!-- Multi-Database Badge -->
                <span class="badge badge-success px-3 py-2 d-none d-md-inline-flex align-items-center" style="font-size: 0.78rem;">
                    <i class="fas fa-database me-1 text-warning"></i> Multi-Database Active
                </span>

                <!-- Jam Realtime -->
                <div class="navbar-clock-badge d-none d-lg-inline-flex">
                    <span class="status-pulse-dot position-relative d-inline-block me-1" style="width: 8px; height: 8px;"></span>
                    <span id="clock-realtime" class="clock-realtime-el"><?= date('H:i:s') ?></span>
                    <small class="text-muted ms-1">WIB</small>
                </div>

                <!-- User Dropdown & Logout -->
                <div class="dropdown">
                    <button class="navbar-user-btn" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="<?= $avatarUrl ?>" alt="Admin Avatar" class="navbar-user-avatar">
                        <span class="fw-bold text-dark small d-none d-md-inline"><?= Html::encode($adminName) ?></span>
                        <i class="fas fa-chevron-down text-muted small ms-1"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end navbar-user-dropdown shadow-lg border-0" aria-labelledby="userMenuDropdown">
                        <li class="dropdown-header-emerald">
                            <h6 class="mb-0 fw-bold text-white"><?= Html::encode($adminName) ?></h6>
                            <small class="text-white-50"><?= Html::encode($adminEmail) ?></small>
                            <div class="mt-2">
                                <span class="badge badge-warning text-dark px-2 py-1" style="font-size: 10px;">ROOT PLATFORM OWNER</span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider m-0"></li>
                        <li>
                            <a class="dropdown-item py-2" href="<?= Url::to(['/saas/health']) ?>">
                                <i class="fas fa-heartbeat text-success me-2"></i> Status Database Multi-Tenant
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="<?= Url::to(['/saas/audit-logs']) ?>">
                                <i class="fas fa-history text-info me-2"></i> Log Aktivitas Platform
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <?= Html::beginForm(['/saas-auth/logout'], 'post', ['class' => 'm-0']) ?>
                                <?= Html::submitButton('<i class="fas fa-sign-out-alt text-danger me-2"></i> Keluar dari Console', [
                                    'class' => 'dropdown-item py-2 text-danger fw-semibold border-0 bg-transparent w-100 text-start',
                                ]) ?>
                            <?= Html::endForm() ?>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Content Area -->
        <main class="app-content">
            <!-- Flash Message Alerts Uniform -->
            <?php if (Yii::$app->session->hasFlash('success')): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-check-circle fa-lg me-2"></i>
                    <div class="flex-grow-1"><?= \yii\helpers\HtmlPurifier::process((string)Yii::$app->session->getFlash('success')) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (Yii::$app->session->hasFlash('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-exclamation-triangle fa-lg me-2"></i>
                    <div class="flex-grow-1"><?= \yii\helpers\HtmlPurifier::process((string)Yii::$app->session->getFlash('error')) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (Yii::$app->session->hasFlash('warning')): ?>
                <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-exclamation-circle fa-lg me-2"></i>
                    <div class="flex-grow-1"><?= \yii\helpers\HtmlPurifier::process((string)Yii::$app->session->getFlash('warning')) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>

        <!-- Footer -->
        <footer class="app-footer">
            <div>
                <strong>&copy; <?= date('Y') ?> Cendekia Multi-Tenant Cloud Platform.</strong> All rights reserved.
            </div>
            <div class="d-none d-sm-inline-block text-muted">
                <span>Versi SaaS 2.0 • Islamic Royal Emerald Architecture</span>
            </div>
        </footer>
    </div>
</div>

<script>
    // Realtime clock
    function updateRealtimeClock() {
        const el = document.getElementById('clock-realtime');
        if (el) {
            const now = new Date();
            el.textContent = now.toTimeString().split(' ')[0];
        }
    }
    setInterval(updateRealtimeClock, 1000);

    // Sidebar & Navbar Interactive Logic
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('sidebarToggle');
        const closeBtn = document.getElementById('sidebarCloseBtn');
        const backdrop = document.getElementById('sidebarBackdrop');
        const body = document.body;

        function toggleSidebar() {
            if (window.innerWidth < 992) {
                body.classList.toggle('sidebar-mobile-open');
            } else {
                body.classList.toggle('sidebar-collapsed');
            }
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleSidebar();
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function (e) {
                e.preventDefault();
                body.classList.remove('sidebar-mobile-open');
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                body.classList.remove('sidebar-mobile-open');
            });
        }

        // User dropdown menu toggle
        const userBtn = document.getElementById('userMenuDropdown');
        if (userBtn) {
            userBtn.addEventListener('click', function (e) {
                const parent = userBtn.closest('.dropdown');
                const menu = parent ? parent.querySelector('.dropdown-menu') : null;
                if (menu) {
                    menu.classList.toggle('show');
                }
            });
            document.addEventListener('click', function (e) {
                if (!userBtn.contains(e.target)) {
                    const parent = userBtn.closest('.dropdown');
                    const menu = parent ? parent.querySelector('.dropdown-menu') : null;
                    if (menu) menu.classList.remove('show');
                }
            });
        }
    });
</script>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
