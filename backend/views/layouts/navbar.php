<?php
use yii\helpers\Html;
use yii\helpers\Url;

$user = Yii::$app->user->identity;
$username = $user->username ?? 'Guest';
$role = strtolower((string)($user->role ?? ''));

// Deteksi Role
$isPengasuh   = ($role === 'pengasuh');
$isSuperAdmin = ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin');
$isUnitAdmin  = (strpos($role, 'admin_') === 0);

// Deteksi Foto Profil
if ($user && !empty($user->foto)) {
    $avatarUrl = Yii::getAlias('@web/uploads/profile/') . $user->foto;
} else {
    $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($username) . '&background=047857&color=fff&bold=true';
}

// Deteksi Cerdas URL Frontend
$hostInfo = (string)(Yii::$app->request->hostInfo ?? '');
$homeUrl = (string)(Url::home(true) ?? '');
if ($hostInfo !== '' && strpos($hostInfo, ':8089') !== false) {
    $frontendUrl = str_replace(':8089', ':8088', $hostInfo);
} elseif ($homeUrl !== '' && strpos($homeUrl, 'backend/web') !== false) {
    $frontendUrl = rtrim(str_replace('backend/web', 'frontend/web', $homeUrl), '/');
} else {
    $frontendUrl = $hostInfo ?: (string)Url::base(true);
}

$roleLabel = 'Pengguna';
if ($isPengasuh) $roleLabel = 'Pengasuh (VIP)';
elseif ($isSuperAdmin) $roleLabel = 'Super Admin';
elseif (strpos($role, 'bendahara') !== false) $roleLabel = 'Bendahara';
elseif ($isUnitAdmin || in_array($role, ['kepala', 'kepala_madrasah', 'kepala_unit'], true)) $roleLabel = 'Admin Unit';
elseif ($role === 'guru') $roleLabel = 'Ustadz / Guru';
elseif ($role === 'kasir') $roleLabel = 'Kasir Kantin';
elseif (in_array($role, ['walisantri', 'wali', 'santri', '2'], true)) $roleLabel = 'Wali Santri';
elseif (in_array($role, ['uks', 'kesehatan'], true)) $roleLabel = 'Petugas UKS';
elseif (in_array($role, ['keamanan', 'petugas_keamanan', 'kamtib'], true)) $roleLabel = 'Keamanan';
elseif (in_array($role, ['petugas_asrama', 'petugas_komplek', 'dapur', 'piket_asrama'], true)) $roleLabel = 'Petugas Asrama';
elseif ($role === 'editor_web') $roleLabel = 'Editor Web';

$isWali = (in_array($role, ['walisantri', 'wali', 'santri', '2'], true) || (!in_array($role, ['admin', '1', 1, 'superadmin', 'pengasuh', 'guru', 'kasir', 'keamanan', 'petugas_keamanan', 'kamtib', 'petugas_asrama', 'petugas_komplek', 'dapur', 'piket_asrama', 'uks', 'kesehatan', 'kepala', 'kepala_madrasah', 'kepala_unit', 'editor_web'], true) && strpos($role, 'admin_') === false && strpos($role, 'bendahara') === false));

// 🔔 Deteksi Notifikasi Tagihan Prioritas (Jatuh Tempo) hanya untuk Wali Santri (hindari query berlebih untuk staf)
$santriNav = null;
$navPrioritas = null;
if ($user && $isWali) {
    $santriNav = \common\models\Santri::findByUser($user);
    if ($santriNav) {
        $navPrioritas = $santriNav->getTagihanPrioritas();
    }
}
?>

<header id="appNavbar" class="app-navbar">
    <!-- Navbar Left -->
    <div class="navbar-left">
        <!-- Sidebar Toggle Hamburger -->
        <button type="button" class="btn-nav-toggle" id="sidebarToggle" title="Buka / Tutup Sidebar" aria-label="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>

<?php $brandInfo = \common\models\User::getPesantrenBrand(); ?>
        <div class="navbar-page-indicator d-none d-sm-flex">
            <span class="navbar-app-title">SIAKAD PESANTREN</span>
            <span class="navbar-app-subtitle"><?= Html::encode($brandInfo['full'] ?? 'SIAKAD Terpadu') ?></span>
        </div>

        <?php if ($user): ?>
            <div class="navbar-v-divider d-none d-lg-block"></div>

            <!-- 🔍 Pencarian Pintar Fitur (Modern, Seragam & Tanpa Dropdown) -->
            <form class="navbar-smart-search d-none d-lg-flex" id="smartFeatureSearchForm" autocomplete="off">
                <i class="fas fa-search smart-search-icon"></i>
                <input type="text"
                       id="smartFeatureSearchInput"
                       class="smart-search-input"
                       placeholder="Cari fitur sistem... (misal: dapur)"
                       autocomplete="off"
                       aria-label="Cari Fitur">
                <span class="smart-search-shortcut d-none d-xl-inline-flex" title="Shortcut pencarian: Ctrl+K">
                    <kbd>Ctrl</kbd><kbd>K</kbd>
                </span>
                <button type="submit" class="smart-search-btn" id="smartFeatureSearchBtn" title="Buka Fitur Langsung (Enter)">
                    <i class="fas fa-arrow-right"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Navbar Right Actions -->
    <div class="navbar-right">
        <!-- Tombol Search Mobile (< lg) -->
        <?php if ($user): ?>
            <button type="button" class="btn-nav-icon d-inline-flex d-lg-none" id="mobileSmartSearchBtn" title="Cari Fitur" aria-label="Cari Fitur">
                <i class="fas fa-search text-success"></i>
            </button>
        <?php endif; ?>
        <!-- Tombol Install Aplikasi PWA (hanya muncul bila browser mendukung instalasi) -->
        <button type="button" class="btn-pwa-install" data-pwa-install-btn hidden title="Instal SIAKAD sebagai Aplikasi">
            <i class="fas fa-download"></i>
            <span class="d-none d-md-inline">Install App</span>
        </button>
        <span id="pwa-install-status" class="visually-hidden" role="status" aria-live="polite"></span>

        <!-- Link ke Website Frontend Utama -->
        <a href="<?= Html::encode($frontendUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-web-frontend" title="Kunjungi Website Publik Pesantren">
            <i class="fas fa-external-link-alt text-warning"></i>
            <span class="d-none d-md-inline">Web Utama</span>
        </a>

        <!-- Jam Realtime -->
        <div class="navbar-clock-badge d-none d-lg-inline-flex">
            <span class="status-pulse-dot position-relative d-inline-block me-1" style="width: 8px; height: 8px;"></span>
            <span id="clock-realtime" class="clock-realtime-el">--:--:--</span>
            <small class="text-muted ms-1">WIB</small>
        </div>

        <!-- 💬 Shortcut Chat Staf & 📩 Kotak Pesan Masuk (Khusus Staf) -->
        <?php if (!$isWali && $user): ?>
            <?php 
                $unreadChatNav = class_exists('\common\models\InternalChat') ? \common\models\InternalChat::getUnreadCountForUser($user->id) : 0;
                $unreadPesanNav = class_exists('\common\models\PesanPengaduan') ? \common\models\PesanPengaduan::getUnreadCount() : 0;
                $canSeePesan = ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin' || strpos($role, 'admin_') === 0 || $role === 'editor_web');
            ?>
            <!-- Tombol Chat Internal Staf (disembunyikan untuk Pengasuh khusus VIP & AI) -->
            <?php if (!$isPengasuh): ?>
            <a href="<?= Url::to(['/chat/index']) ?>" class="btn-nav-icon position-relative text-dark" title="Chat & Obrolan Staf (<?= $unreadChatNav ?> baru)" aria-label="Chat Staf">
                <i class="fas fa-comments text-primary"></i>
                <?php if ($unreadChatNav > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="font-size: 9px; padding: 3px 6px;">
                        <?= $unreadChatNav ?>
                    </span>
                <?php endif; ?>
            </a>
            <?php endif; ?>

            <!-- Tombol Kotak Pesan Masuk Website (Untuk Admin/Sekretariat) -->
            <?php if ($canSeePesan): ?>
                <a href="<?= Url::to(['/pesan-pengaduan/index']) ?>" class="btn-nav-icon position-relative text-dark" title="Kotak Pesan Masuk Website (<?= $unreadPesanNav ?> baru)" aria-label="Pesan Masuk">
                    <i class="fas fa-envelope text-warning"></i>
                    <?php if ($unreadPesanNav > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="font-size: 9px; padding: 3px 6px;">
                            <?= $unreadPesanNav ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <!-- 🌟 AI Asisten Pesantren (Admin & Seluruh Bendahara) -->
            <?php if (\common\components\ai\AiAccessPolicy::canAccessAi()): ?>
                <a href="<?= Url::to(['/ai-assistant/index']) ?>" class="btn-nav-icon position-relative text-dark" title="AI Asisten Pesantren (Gemini AI)" aria-label="AI Asisten">
                    <i class="fas fa-wand-magic-sparkles text-success"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark border border-white shadow-sm" style="font-size: 8px; padding: 2px 4px; font-weight: 700;">
                        AI
                    </span>
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <!-- 🔔 Tombol Notifikasi Tagihan Jatuh Tempo (Khusus Wali Santri) -->
        <?php if ($navPrioritas && $navPrioritas['count'] > 0 && $santriNav): ?>
            <div class="dropdown">
                <button type="button" class="btn-nav-icon position-relative text-warning border-0 bg-transparent" id="dropdownNotifTagihan" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi <?= $navPrioritas['count'] ?> Tagihan Menjelang Jatuh Tempo" title="<?= $navPrioritas['count'] ?> Tagihan Menjelang Jatuh Tempo">
                    <i class="fas fa-bell fa-lg" aria-hidden="true"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="font-size: 9px; padding: 3px 6px;">
                        <?= $navPrioritas['count'] ?>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2" aria-labelledby="dropdownNotifTagihan" style="min-width: 250px; max-width: calc(100vw - 24px); border-radius: 14px;">
                    <li class="p-2 border-bottom">
                        <div class="fw-bold text-dark d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-exclamation-circle text-danger me-1"></i> Tagihan Prioritas</span>
                            <span class="badge bg-danger rounded-pill"><?= $navPrioritas['count'] ?></span>
                        </div>
                    </li>
                    <li class="p-2">
                        <small class="text-secondary d-block">
                            Terdapat <b><?= $navPrioritas['count'] ?> tagihan</b> santri yang mendekati / lewat jatuh tempo.
                        </small>
                        <div class="mt-2 text-danger fw-bold small">
                            Total: Rp <?= number_format($navPrioritas['totalNominal'], 0, ',', '.') ?>
                        </div>
                    </li>
                    <li class="p-1 pt-2 border-top">
                        <a href="<?= Url::to(['tagihan/portal-wali', 'id' => $santriNav->id]) ?>" class="btn btn-sm btn-danger w-100 rounded-pill fw-bold">
                            <i class="fas fa-credit-card me-1"></i> Buka Portal Tagihan
                        </a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Tombol Fullscreen -->
        <button type="button" class="btn-nav-icon d-none d-sm-inline-flex" data-action="fullscreen" title="Layar Penuh" aria-label="Toggle Fullscreen">
            <i class="fas fa-expand-arrows-alt"></i>
        </button>

        <!-- User Dropdown Menu -->
        <div class="dropdown">
            <button class="navbar-user-btn" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $avatarUrl ?>" alt="<?= Html::encode($username) ?>" class="navbar-user-avatar">
                <span class="fw-bold text-dark d-none d-md-inline" style="font-size: 0.875rem;">
                    <?= Html::encode($username) ?>
                </span>
                <i class="fas fa-chevron-down text-muted ms-1" style="font-size: 0.7rem;"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-end navbar-user-dropdown" aria-labelledby="userMenuDropdown">
                <!-- Dropdown Header -->
                <li class="dropdown-header-emerald">
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= $avatarUrl ?>" alt="Avatar" style="width: 44px; height: 44px; border-radius: 50%; border: 2px solid #ffffff; object-fit: cover;">
                        <div>
                            <div class="fw-bold text-white"><?= Html::encode($username) ?></div>
                            <small class="badge badge-warning mt-1" style="font-size: 0.68rem;"><?= Html::encode($roleLabel) ?></small>
                        </div>
                    </div>
                </li>

                <!-- Menu Items -->
                <?php if (\common\components\ai\AiAccessPolicy::canAccessAi()): ?>
                    <li class="px-2 pt-2 pb-0">
                        <?= Html::a('<i class="fas fa-wand-magic-sparkles me-2 text-warning"></i> AI Asisten Gemini', ['/ai-assistant/index'], [
                            'class' => 'dropdown-item py-2 rounded fw-semibold text-dark'
                        ]) ?>
                    </li>
                <?php endif; ?>
                <li class="p-2">
                    <?= Html::a('<i class="fas fa-user-circle me-2 text-success"></i> Profil Saya', ['/site/profile'], [
                        'class' => 'dropdown-item py-2 rounded fw-semibold text-dark'
                    ]) ?>
                </li>
                <li><hr class="dropdown-divider my-0"></li>
                <li class="p-2">
                    <?= Html::beginForm(['/site/logout'], 'post', ['class' => 'm-0']) ?>
                        <?= Html::submitButton('<i class="fas fa-sign-out-alt me-2 text-danger"></i> Keluar (Logout)', [
                            'class' => 'dropdown-item py-2 rounded fw-semibold text-danger border-0 bg-transparent w-100 text-start'
                        ]) ?>
                    <?= Html::endForm() ?>
                </li>
            </ul>
        </div>
    </div>
</header>

<?php if ($user): ?>
<script>
(function() {
    const searchUrl = <?= json_encode(Url::to(['/site/global-search'])) ?>;
    const formEl = document.getElementById('smartFeatureSearchForm');
    const inputEl = document.getElementById('smartFeatureSearchInput');
    const btnEl = document.getElementById('smartFeatureSearchBtn');
    const mobileBtn = document.getElementById('mobileSmartSearchBtn');

    function showToast(msg, icon) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon || 'info',
                title: msg,
                showConfirmButton: false,
                timer: 2600,
                timerProgressBar: true
            });
        } else {
            alert(msg);
        }
    }

    function executeSmartSearch(query) {
        const q = (query || '').trim();
        if (!q) {
            showToast('Ketik nama fitur yang ingin dibuka (misal: dapur, santri, absensi, rapor).', 'info');
            return;
        }

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        const sep = searchUrl.indexOf('?') !== -1 ? '&' : '?';
        fetch(searchUrl + sep + 'q=' + encodeURIComponent(q), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.found && data.feature && data.feature.url) {
                window.location.href = data.feature.url;
            } else {
                showToast((data && data.message) ? data.message : 'Fitur tidak ditemukan.', 'warning');
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.innerHTML = '<i class="fas fa-arrow-right"></i>';
                }
                if (inputEl) inputEl.focus();
            }
        })
        .catch(function() {
            showToast('Gagal memproses pencarian fitur.', 'error');
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.innerHTML = '<i class="fas fa-arrow-right"></i>';
            }
        });
    }

    if (formEl && inputEl) {
        formEl.addEventListener('submit', function(e) {
            e.preventDefault();
            executeSmartSearch(inputEl.value);
        });
    }

    // Shortcut Ctrl+K / Cmd+K fokus ke kolom pencarian
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (window.innerWidth >= 992 && inputEl) {
                inputEl.focus();
                inputEl.select();
            } else if (mobileBtn) {
                mobileBtn.click();
            }
        }
    });

    // Mobile Smart Search via SweetAlert2 Input
    if (mobileBtn) {
        mobileBtn.addEventListener('click', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '<span style="font-size:1.15rem;font-weight:700;color:#065430"><i class="fas fa-search text-success me-2"></i>Pencarian Fitur</span>',
                    input: 'text',
                    inputPlaceholder: 'Ketik nama menu/fitur (dapur, santri, rapor)...',
                    confirmButtonText: 'Buka Fitur <i class="fas fa-arrow-right ms-1"></i>',
                    confirmButtonColor: '#059669',
                    showCancelButton: true,
                    cancelButtonText: 'Batal',
                    customClass: {
                        popup: 'rounded-4 shadow-lg',
                        input: 'rounded-pill px-3 py-2 text-dark'
                    }
                }).then(function(res) {
                    if (res.isConfirmed && res.value) {
                        executeSmartSearch(res.value);
                    }
                });
            }
        });
    }
})();
</script>
<?php endif; ?>