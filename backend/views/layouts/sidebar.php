<?php
use yii\helpers\Html;
use yii\helpers\Url;

$user = Yii::$app->user->identity;
$username = $user ? $user->username : 'Guest';
$role = strtolower($user->role ?? '');

// =========================================================
// 🌟 DETEKSI ROLE (SUPER LENGKAP & DINAMIS) 🌟
// =========================================================
$pesantrenUnitIdRole = class_exists('\common\models\User') ? \common\models\User::resolvePesantrenUnitId() : 3;
$isPengasuh      = ($role === 'pengasuh');
$isSuperAdmin    = ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin');
$isKepala        = in_array($role, ['kepala', 'kepala_madrasah', 'kepala_unit'], true);
$isUnitAdmin     = (strpos($role, 'admin_') === 0 || $isKepala);
$isAdminMadin    = ($role === 'admin_3' || strpos($role, 'madin') !== false || $role === 'admin_pondok' || ($user && method_exists($user, 'getMappedUnitId') && (int)$user->getMappedUnitId() === $pesantrenUnitIdRole));
$isGuru          = ($role === 'guru');
$isKasir         = ($role === 'kasir');
$isEditorWeb     = ($role === 'editor_web');
$isKeamanan      = in_array($role, ['keamanan', 'petugas_keamanan', 'kamtib'], true);
$isUks           = in_array($role, ['uks', 'kesehatan'], true);
$isPetugasAsrama = in_array($role, ['petugas_asrama', 'petugas_komplek', 'dapur', 'piket_asrama', 'uks', 'kesehatan'], true);

// --- 🌟 DETEKSI KHUSUS BENDAHARA 🌟 ---
$isBendaharaPusat = ($role === 'bendahara_pusat' || $role === 'bendahara');
$isBendaharaUnit  = (strpos($role, 'bendahara_') === 0 && !$isBendaharaPusat);
$isBendahara      = ($isBendaharaPusat || $isBendaharaUnit);
$isBendaharaMadin = ($role === 'bendahara_3' || strpos($role, 'bendahara_madin') !== false || $role === 'bendahara_pondok');

$isWali           = (!$isPengasuh && !$isSuperAdmin && !$isUnitAdmin && !$isGuru && !$isKasir && !$isBendahara && !$isEditorWeb && !$isPetugasAsrama && !$isKeamanan);

// =========================================================
// 🌟 DETEKSI ENTITLEMENT PAKET TENANT (SEKOLAH / PESANTREN / YAYASAN) 🌟
// =========================================================
$allowSekolah = true;
$allowPesantren = true;
$tenantPlanCategory = 'yayasan';
$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$activeTenant = $tenantManager ? $tenantManager->getActiveTenant() : null;

if ($activeTenant && $activeTenant->plan) {
    $tenantPlanCategory = $activeTenant->plan->category ?? 'yayasan';
    $allowSekolah = in_array($tenantPlanCategory, ['sekolah', 'yayasan']);
    $allowPesantren = in_array($tenantPlanCategory, ['pesantren', 'yayasan']);
}

$hasFeature = function($featureKey) use ($tenantManager) {
    if (!$tenantManager) return true;
    return $tenantManager->hasFeature($featureKey);
};

// =========================================================
// --- PENENTUAN LABEL JABATAN DI PROFIL SIDEBAR ---
// =========================================================
$labelJabatan = 'Pengguna Awam';
if ($isPengasuh) {
    $labelJabatan = 'Pengasuh / Pimpinan (VIP)';
} elseif ($isSuperAdmin) {
    $labelJabatan = 'Super Administrator';
} elseif ($isKeamanan) {
    $labelJabatan = 'Petugas Keamanan (Pos Kamtib)';
} elseif ($isPetugasAsrama) {
    if ($role === 'dapur') $labelJabatan = 'Petugas Dapur Komplek';
    elseif ($isUks) $labelJabatan = 'Petugas UKS / Kesehatan';
    elseif ($role === 'petugas_komplek') $labelJabatan = 'Petugas Komplek & Asrama';
    else $labelJabatan = 'Petugas Asrama (Makan & Jamaah)';
} elseif ($isEditorWeb) {
    $labelJabatan = 'Editor Tampilan Web';
} elseif ($isBendaharaPusat) {
    $labelJabatan = 'Bendahara Pusat';
} elseif ($isUnitAdmin) {
    $idUnitNum = ($user && method_exists($user, 'getMappedUnitId')) ? $user->getMappedUnitId() : null;
    if ($idUnitNum === null) {
        $rawDigits = preg_replace('/[^0-9]/', '', $role);
        $idUnitNum = ($rawDigits !== '') ? (int)$rawDigits : ($isAdminMadin ? $pesantrenUnitIdRole : null);
    }
    $unit = ($idUnitNum && class_exists('\common\models\UnitPendidikan')) ? \common\models\UnitPendidikan::findOne((int)$idUnitNum) : null;
    $labelJabatan = ($isKepala ? 'Kepala ' : 'Admin ') . ($unit ? $unit->nama_unit : ($isAdminMadin ? 'Madin / Pondok' : 'Unit'));
} elseif ($isBendaharaUnit) {
    $idUnitNum = ($user && method_exists($user, 'getMappedUnitId')) ? $user->getMappedUnitId() : null;
    if ($idUnitNum === null) {
        $rawDigits = preg_replace('/[^0-9]/', '', $role);
        $idUnitNum = ($rawDigits !== '') ? (int)$rawDigits : ($isBendaharaMadin ? $pesantrenUnitIdRole : null);
    }
    $unit = ($idUnitNum && class_exists('\common\models\UnitPendidikan')) ? \common\models\UnitPendidikan::findOne((int)$idUnitNum) : null;
    $labelJabatan = 'Bendahara ' . ($unit ? $unit->nama_unit : ($isBendaharaMadin ? 'Madin / Pondok' : 'Unit'));
} elseif ($isGuru) {
    $labelJabatan = 'Ustadz / Guru';
} elseif ($isKasir) {
    $labelJabatan = 'Kasir Kantin';
} elseif ($isWali) {
    $labelJabatan = ($role === 'santri') ? 'Santri' : 'Wali Santri';
}

if ($user && !empty($user->foto)) {
    $avatarUrl = Yii::getAlias('@web/uploads/profile/') . $user->foto;
} else {
    $bgColor = $isPengasuh ? 'b45309' : ($isBendahara ? '16a66a' : ($isEditorWeb ? 'd97706' : ($isKeamanan ? '065f46' : ($isPetugasAsrama ? '059669' : '087443'))));
    $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($username) . '&background=' . $bgColor . '&color=fff&bold=true';
}

$currentController = Yii::$app->controller->id ?? '';
$currentAction = Yii::$app->controller->action ? Yii::$app->controller->action->id : '';
$currentRoute = Yii::$app->controller->route ?? '';

// =========================================================
// 🌟 SUSUN MENU ITEMS (100% UTUH TANPA BERKURANG FITUR) 🌟
// =========================================================
$menuItems = [['label' => 'MAIN MENU', 'header' => true]];

if ($isPengasuh) {
    $menuItems = [
        ['label' => 'RUANG VIP PENGASUH', 'header' => true],
        [
            'label' => 'Dashboard VIP',
            'icon' => 'chess-king text-warning',
            'url' => ['/site/pengasuh'],
            'active' => ($currentController == 'site' && $currentAction == 'pengasuh'),
            'badge' => 'VIP',
            'badgeBgClass' => 'badge-warning',
        ],
        [
            'label' => 'Monitor Kehadiran',
            'icon' => 'chalkboard-teacher text-info',
            'url' => ['/sesi-absensi/monitoring-guru'],
            'active' => ($currentController == 'sesi-absensi' && in_array($currentAction, ['monitoring-guru', 'view', 'detail-kegiatan'], true)),
            'badge' => 'Live',
            'badgeBgClass' => 'badge-info',
        ],
    ];
    if ($hasFeature('ai_assistant')) {
        $menuItems[] = [
            'label' => 'Asisten AI Pesantren',
            'icon' => 'wand-magic-sparkles text-warning',
            'url' => ['/ai-assistant/index'],
            'active' => ($currentController == 'ai-assistant'),
            'badge' => 'Gemini AI',
            'badgeBgClass' => 'badge-success',
        ];
    }
} elseif ($isKeamanan) {
    $menuItems = [
        ['label' => 'POS KEAMANAN & KAMTIB', 'header' => true],
        [
            'label' => 'Dashboard Keamanan', 
            'icon' => 'shield-halved', 
            'url' => ['/santri-pulang/dashboard'],
            'active' => ($currentController == 'santri-pulang' && $currentAction == 'dashboard'),
            'badge' => 'Utama', 
            'badgeBgClass' => 'badge-success'
        ],
        [
            'label' => 'Portal Absensi Terpadu',
            'icon' => 'satellite-dish',
            'url' => ['/portal-absensi/index'],
            'active' => ($currentController == 'portal-absensi'),
            'badge' => 'Terpadu',
            'badgeBgClass' => 'badge-success'
        ],
        [
            'label' => 'Scanner Penjengukan', 
            'icon' => 'barcode', 
            'url' => ['/penjengukan-santri/scanner'],
            'active' => ($currentController == 'penjengukan-santri' && $currentAction == 'scanner'),
            'badge' => 'Scan Wali', 
            'badgeBgClass' => 'badge-success'
        ],
        [
            'label' => 'Buku Tamu Penjengukan', 
            'icon' => 'users', 
            'url' => ['/penjengukan-santri/index'],
            'active' => ($currentController == 'penjengukan-santri' && $currentAction != 'scanner'),
            'badge' => 'Sambangan', 
            'badgeBgClass' => 'badge-primary'
        ],
        [
            'label' => 'Scanner Cek Data Santri', 
            'icon' => 'qrcode', 
            'url' => ['/santri/scan'],
            'active' => ($currentController == 'santri' && $currentAction == 'scan'),
            'badge' => 'Profil', 
            'badgeBgClass' => 'badge-info'
        ],
        [
            'label' => 'Pencatatan Santri Pulang', 
            'icon' => 'door-open', 
            'url' => ['/santri-pulang/index'],
            'active' => ($currentController == 'santri-pulang' && in_array($currentAction, ['index', 'view', 'update'])),
            'badge' => 'Perizinan', 
            'badgeBgClass' => 'badge-primary'
        ],
        [
            'label' => 'Catat Izin Pulang Baru', 
            'icon' => 'plus-circle', 
            'url' => ['/santri-pulang/create'],
            'active' => ($currentController == 'santri-pulang' && $currentAction == 'create'),
            'badge' => 'Input', 
            'badgeBgClass' => 'badge-success'
        ],
        [
            'label' => 'Catat Izin Haid (Putri)', 
            'icon' => 'female', 
            'url' => ['/santri-haid/index'],
            'active' => ($currentController == 'santri-haid'),
            'badge' => 'Udzur Sholat', 
            'badgeBgClass' => 'badge-danger'
        ],
        [
            'label' => 'Catat Santri Sakit', 
            'icon' => 'procedures', 
            'url' => ['/santri-sakit/index'],
            'active' => ($currentController == 'santri-sakit'),
            'badge' => 'Kesehatan', 
            'badgeBgClass' => 'badge-danger'
        ],
        [
            'label' => 'Buku Pelanggaran Santri', 
            'icon' => 'gavel', 
            'url' => ['/pelanggaran-santri/index'],
            'active' => ($currentController == 'pelanggaran-santri' && in_array($currentAction, ['index', 'view', 'update'])),
            'badge' => 'Takzir', 
            'badgeBgClass' => 'badge-danger'
        ],
        [
            'label' => 'Catat Pelanggaran Baru', 
            'icon' => 'file-circle-plus', 
            'url' => ['/pelanggaran-santri/create'],
            'active' => ($currentController == 'pelanggaran-santri' && $currentAction == 'create'),
            'badge' => 'Input', 
            'badgeBgClass' => 'badge-danger'
        ],
        [
            'label' => 'Rekap Bolos Ngaji & Jamaah', 
            'icon' => 'calendar-check', 
            'url' => ['/santri-pulang/rekap-bolos'],
            'active' => ($currentController == 'santri-pulang' && $currentAction == 'rekap-bolos'),
            'badge' => 'Mingguan', 
            'badgeBgClass' => 'badge-warning'
        ],
        [
            'label' => 'Santri Sedang di Rumah', 
            'icon' => 'home', 
            'url' => ['/santri-pulang/index', 'SantriPulangSearch[filter_tab]' => 'sedang_pulang'],
            'active' => ($currentController == 'santri-pulang' && (Yii::$app->request->get('SantriPulangSearch')['filter_tab'] ?? '') === 'sedang_pulang'),
            'badge' => 'Monitoring', 
            'badgeBgClass' => 'badge-warning'
        ],
        [
            'label' => 'Santri Terlambat Kembali', 
            'icon' => 'exclamation-triangle', 
            'url' => ['/santri-pulang/terlambat'],
            'active' => ($currentController == 'santri-pulang' && $currentAction == 'terlambat'),
            'badge' => 'Peringatan', 
            'badgeBgClass' => 'badge-danger'
        ],
        [
            'label' => 'Sesi Absensi Pondok', 
            'icon' => 'clock', 
            'url' => ['/sesi-absensi/index'],
            'active' => ($currentController == 'sesi-absensi'),
            'badge' => 'Makan & Jamaah', 
            'badgeBgClass' => 'badge-secondary'
        ],
        [
            'label' => 'Presensi Liburan Santri', 
            'icon' => 'umbrella-beach', 
            'url' => ['/periode-libur/index'],
            'active' => ($currentController == 'periode-libur'),
            'badge' => 'Libur', 
            'badgeBgClass' => 'badge-info'
        ],
    ];
} elseif ($isPetugasAsrama) {
    $menuItems = [
        ['label' => ($role === 'dapur' ? 'MENU PETUGAS DAPUR' : 'MENU PETUGAS KOMPLEK & ASRAMA'), 'header' => true],
        [
            'label' => 'Portal Absensi Terpadu',
            'icon' => 'satellite-dish',
            'url' => ['/portal-absensi/index'],
            'active' => ($currentController == 'portal-absensi'),
            'badge' => 'Terpadu',
            'badgeBgClass' => 'badge-success'
        ],
        [
            'label' => 'Manajemen Dapur', 
            'icon' => 'utensils', 
            'url' => ['/dapur/index'],
            'active' => ($currentController == 'dapur'),
            'badge' => 'Dapur', 
            'badgeBgClass' => 'badge-warning text-dark'
        ],
        [
            'label' => 'Manajemen Kamar', 
            'icon' => 'bed', 
            'url' => ['/kamar/index'],
            'active' => ($currentController == 'kamar'),
            'badge' => 'Asrama', 
            'badgeBgClass' => 'badge-success'
        ],
        [
            'label' => 'Izin Haid (Putri)', 
            'icon' => 'female', 
            'url' => ['/santri-haid/index'],
            'active' => ($currentController == 'santri-haid'),
            'badge' => 'Udzur', 
            'badgeBgClass' => 'badge-danger'
        ],
        [
            'label' => 'Catat Santri Sakit', 
            'icon' => 'procedures', 
            'url' => ['/santri-sakit/index'],
            'active' => ($currentController == 'santri-sakit'),
            'badge' => 'Kesehatan', 
            'badgeBgClass' => 'badge-danger'
        ],
        [
            'label' => 'Sesi Absensi Pondok', 
            'icon' => 'calendar-check', 
            'url' => ['/sesi-absensi/index'],
            'active' => ($currentController == 'sesi-absensi'),
            'badge' => 'Makan & Jamaah', 
            'badgeBgClass' => 'badge-success'
        ],
        [
            'label' => 'Presensi Liburan Santri', 
            'icon' => 'umbrella-beach', 
            'url' => ['/periode-libur/index'],
            'active' => ($currentController == 'periode-libur'),
            'badge' => 'Libur', 
            'badgeBgClass' => 'badge-info'
        ],
    ];
} elseif ($isEditorWeb) {
    $wpAdminUrl = (strpos(Yii::$app->request->hostInfo, 'localhost') !== false) 
        ? 'http://localhost/wp-pesantren/wp-admin/admin.php?page=pengaturan-landing-page' 
        : Yii::$app->request->hostInfo . '/wp-pesantren/wp-admin/admin.php?page=pengaturan-landing-page';

    $menuItems = [
        ['label' => 'MANAJEMEN WEBSITE', 'header' => true],
        [
            'label' => 'Kelola Tampilan Web', 
            'icon' => 'palette', 
            'url' => ['/pengaturan-frontend/index'],
            'active' => $currentController == 'pengaturan-frontend',
            'badge' => 'Editor', 
            'badgeBgClass' => 'badge-success'
        ],
        [
            'label' => 'Buka WP-Admin CMS', 
            'icon' => 'fab fa-wordpress', 
            'url' => $wpAdminUrl,
            'target' => '_blank',
            'badge' => 'WordPress', 
            'badgeBgClass' => 'badge-primary'
        ],
        [
            'label' => 'Lihat Web Publik', 
            'icon' => 'globe', 
            'url' => \common\components\SecurityHelper::getFrontendBaseUrl() . '/index.php',
            'target' => '_blank',
            'badge' => 'Live', 
            'badgeBgClass' => 'badge-info'
        ]
    ];
} else {

if ($isSuperAdmin) {
    $menuItems[] = [
        'label' => 'Monitoring Pusat', 'icon' => 'chess-king', 'url' => ['/site/pengasuh'], 
        'badge' => 'VIP', 'badgeBgClass' => 'badge-warning',
        'active' => ($currentController == 'site' && $currentAction == 'pengasuh')
    ];
}

if ($isSuperAdmin || $isUnitAdmin || $isBendahara) {
    $menuItems[] = [
        'label' => 'Dashboard Umum', 'icon' => 'tachometer-alt', 'url' => ['/site/index'],
        'active' => ($currentController == 'site' && $currentAction == 'index')
    ];
}

// 🌟 AI ASISTEN PESANTREN (ADMINISTRATOR & SELURUH BENDAHARA DENGAN PAKET MENDUKUNG) 🌟
if (($isSuperAdmin || $isUnitAdmin || $isBendahara) && $hasFeature('ai_assistant')) {
    $menuItems[] = [
        'label' => 'AI Asisten Pesantren', 
        'icon' => 'wand-magic-sparkles text-warning', 
        'url' => ['/ai-assistant/index'],
        'active' => ($currentController == 'ai-assistant'),
        'badge' => $isBendahara ? 'AI Keuangan' : 'Gemini AI', 
        'badgeBgClass' => $isBendahara ? 'badge-info' : 'badge-success'
    ];
}

if ($isSuperAdmin || $isUnitAdmin) {
    // 🌟 MENU PPDB (Disesuaikan dengan Paket Layanan)
    if ($hasFeature('ppdb')) {
        $menuItems[] = ['label' => 'PANITIA PPDB', 'header' => true];
        $menuItems[] = [
            'label' => 'Dashboard & Seleksi', 
            'icon' => 'user-plus', 
            'url' => ['/pendaftaran-ppdb/index'], 
            'active' => $currentController == 'pendaftaran-ppdb',
            'badge' => 'Baru', 'badgeBgClass' => 'badge-danger'
        ];
    }

    $menuItems[] = ['label' => 'DATA MASTER', 'header' => true];
    $menuItems[] = ['label' => 'Kelola Pengumuman', 'icon' => 'bullhorn', 'url' => ['/pengumuman/index'], 'badge' => 'PDF', 'badgeBgClass' => 'badge-danger', 'active' => $currentController == 'pengumuman'];
    $menuItems[] = ['label' => 'Kalender Agenda', 'icon' => 'calendar-week', 'url' => ['/agenda/index'], 'badge' => 'Event', 'badgeBgClass' => 'badge-info', 'active' => $currentController == 'agenda'];
    $menuItems[] = ['label' => ($allowSekolah && !$allowPesantren ? 'Data Siswa' : 'Data Santri'), 'icon' => 'users', 'url' => ['/santri/index'], 'active' => ($currentController == 'santri' && !in_array($currentAction, ['kenaikan-kelas', 'scan', 'bulk-penempatan', 'import-csv']))];
    if ($isSuperAdmin || $isAdminMadin) {
        $menuItems[] = ['label' => 'Penempatan Massal', 'icon' => 'layer-group', 'url' => ['/santri/bulk-penempatan'], 'badge' => 'Massal', 'badgeBgClass' => 'badge-success', 'active' => ($currentController == 'santri' && $currentAction == 'bulk-penempatan')];
    }
    if ($isSuperAdmin) {
        $menuItems[] = ['label' => 'Import Santri CSV', 'icon' => 'file-csv', 'url' => ['/santri/import-csv'], 'badge' => 'CSV', 'badgeBgClass' => 'badge-primary', 'active' => ($currentController == 'santri' && $currentAction == 'import-csv')];
    }
    $menuItems[] = ['label' => 'Scanner Cek Santri', 'icon' => 'qrcode', 'url' => ['/santri/scan'], 'badge' => 'Scan', 'badgeBgClass' => 'badge-info', 'active' => ($currentController == 'santri' && $currentAction == 'scan')];
    $menuItems[] = ['label' => 'Kenaikan Kelas', 'icon' => 'level-up-alt', 'url' => ['/santri/kenaikan-kelas'], 'badge' => 'Cepat', 'badgeBgClass' => 'badge-success', 'active' => ($currentController == 'santri' && $currentAction == 'kenaikan-kelas')];
    $menuItems[] = ['label' => 'Kelanjutan Pendidikan', 'icon' => 'graduation-cap', 'url' => ['/kelanjutan-pendidikan/index'], 'badge' => 'Jenjang', 'badgeBgClass' => 'badge-primary', 'active' => ($currentController == 'kelanjutan-pendidikan')];
    
    // 🌟 ASRAMA, DAPUR & TINGKATAN AL-QUR'AN (KHUSUS SUPER ADMIN & ADMIN MADIN/PONDOK — TIDAK UNTUK ADMIN UNIT FORMAL) 🌟
    if ($isSuperAdmin || $isAdminMadin) {
        if ($allowPesantren && ($hasFeature('dapur') || $hasFeature('absensi_pondok') || $hasFeature('asrama'))) {
            $menuItems[] = ['label' => 'Manajemen Dapur', 'icon' => 'utensils', 'url' => ['/dapur/index'], 'badge' => 'Makan', 'badgeBgClass' => 'badge-warning text-dark', 'active' => $currentController == 'dapur'];
        }
        if ($allowPesantren && $hasFeature('asrama')) {
            $menuItems[] = ['label' => 'Manajemen Kamar', 'icon' => 'bed', 'url' => ['/kamar/index'], 'badge' => 'Asrama', 'badgeBgClass' => 'badge-success', 'active' => $currentController == 'kamar'];
        }
        if ($allowPesantren) {
            $menuItems[] = [
                'label' => 'Tingkatan Al-Qur\'an', 
                'icon' => 'quran', 
                'url' => ['/tingkatan-quran/index'], 
                'badge' => 'Ngaji', 
                'badgeBgClass' => 'badge-info', 
                'active' => $currentController == 'tingkatan-quran'
            ];
            $menuItems[] = [
                'label' => 'Setoran Tahfidz (Ziyadah/Deresan)',
                'icon' => 'book-quran',
                'url' => ['/tahfidz/index'],
                'badge' => 'Tahfidz',
                'badgeBgClass' => 'badge-success',
                'active' => $currentController == 'tahfidz'
            ];
        }
    }
    
    $menuItems[] = ['label' => 'Data Guru', 'icon' => 'user-tie', 'url' => ['/guru/index'], 'active' => $currentController == 'guru'];
    if ($allowSekolah && $hasFeature('akademik')) {
        $menuItems[] = ['label' => 'Modul Ajar Guru', 'icon' => 'book-reader', 'url' => ['/modul-ajar/index'], 'badge' => 'Koleksi', 'badgeBgClass' => 'badge-primary', 'active' => $currentController == 'modul-ajar'];
    }
    if ($allowSekolah && $hasFeature('ujian_cbt')) {
        $menuItems[] = ['label' => 'Monitoring Soal UTS/UAS', 'icon' => 'tasks', 'url' => ['/soal-ujian/monitoring'], 'badge' => 'Pantau', 'badgeBgClass' => 'badge-danger', 'active' => ($currentController == 'soal-ujian' && $currentAction == 'monitoring')];
        $menuItems[] = ['label' => 'Bank Soal Ujian', 'icon' => 'file-invoice', 'url' => ['/soal-ujian/index'], 'badge' => 'UTS/UAS', 'badgeBgClass' => 'badge-primary', 'active' => ($currentController == 'soal-ujian' && $currentAction != 'monitoring')];
    }
    $menuItems[] = ['label' => 'Mata Pelajaran', 'icon' => 'book', 'url' => ['/mata-pelajaran/index'], 'active' => $currentController == 'mata-pelajaran'];
    $menuItems[] = ['label' => 'Data Kelas', 'icon' => 'door-open', 'url' => ['/kelas/index'], 'active' => $currentController == 'kelas'];
}

if ($isSuperAdmin || $isUnitAdmin) {
    $menuItems[] = ['label' => 'ABSENSI & KEGIATAN', 'header' => true];

    if ($isSuperAdmin) {
        $menuItems[] = [
            'label' => 'Portal Absensi Terpadu',
            'icon' => 'satellite-dish',
            'url' => ['/portal-absensi/index'],
            'active' => ($currentController == 'portal-absensi' && $currentAction != 'rekap-gerbang'),
            'badge' => 'Terpadu',
            'badgeBgClass' => 'badge-success'
        ];
    }
    $menuItems[] = [
        'label' => 'Rekap Absensi Gerbang',
        'icon' => 'door-open',
        'url' => ['/portal-absensi/rekap-gerbang'],
        'active' => ($currentController == 'portal-absensi' && $currentAction == 'rekap-gerbang'),
        'badge' => 'Gerbang',
        'badgeBgClass' => 'badge-primary'
    ];
    
    // 🌟 MENU MONITOR GPS GURU (DIPROTEKSI FITUR absensi_gps) 🌟
    if ($hasFeature('absensi_gps')) {
        $menuItems[] = [
            'label' => 'Monitor GPS Guru', 'icon' => 'map-marked-alt', 'url' => ['/absensi/index'],
            'active' => ($currentController == 'absensi' && $currentAction == 'index'),
            'badge' => 'Radar', 'badgeBgClass' => 'badge-danger'
        ];
        // 🌟 MENU BARU: REKAP BULANAN GPS 🌟
        $menuItems[] = [
            'label' => 'Rekap GPS Guru', 'icon' => 'calendar-check', 'url' => ['/absensi/rekap'],
            'active' => ($currentController == 'absensi' && $currentAction == 'rekap'),
            'badge' => 'Bulan', 'badgeBgClass' => 'badge-success'
        ];
    }
    // 🌟 MENU BARU: REKAP KINERJA KBM GURU 🌟
    $menuItems[] = [
        'label' => 'Rekap KBM Guru', 'icon' => 'tasks', 'url' => ['/sesi-absensi/rekap-guru'],
        'active' => ($currentController == 'sesi-absensi' && $currentAction == 'rekap-guru'),
        'badge' => 'Kinerja', 'badgeBgClass' => 'badge-primary'
    ];
    
    $menuItems[] = ['label' => 'Sesi Absensi', 'icon' => 'clock', 'url' => ['/sesi-absensi/index'], 'active' => ($currentController == 'sesi-absensi' && $currentAction == 'index')];
    $menuItems[] = ['label' => 'Rekap Absensi', 'icon' => 'chart-line', 'url' => ['/sesi-absensi/rekap'], 'badgeBgClass' => 'badge-danger', 'active' => ($currentController == 'sesi-absensi' && $currentAction == 'rekap')];
    $menuItems[] = ['label' => 'Rekap Nilai', 'icon' => 'award', 'url' => ['/sesi-absensi/rekap-nilai'], 'badgeBgClass' => 'badge-warning', 'active' => ($currentController == 'sesi-absensi' && $currentAction == 'rekap-nilai')];
    $menuItems[] = ['label' => 'Nilai Ekstrakurikuler', 'icon' => 'campground', 'url' => ['/ekstra/index'], 'badge' => 'Input', 'badgeBgClass' => 'badge-success', 'active' => $currentController == 'ekstra'];
    if ($allowSekolah && $hasFeature('rapor')) {
        $menuItems[] = ['label' => 'Manajemen Rapor', 'icon' => 'book-open', 'url' => ['/rapor/index'], 'badge' => 'Cetak', 'badgeBgClass' => 'badge-danger', 'active' => $currentController == 'rapor'];
    }
    $menuItems[] = ['label' => 'Pengampu / Jadwal', 'icon' => 'calendar-alt', 'url' => ['/pengampu/index'], 'active' => $currentController == 'pengampu'];
    $menuItems[] = ['label' => 'Tahun Ajaran', 'icon' => 'calendar-check', 'url' => ['/tahun-akademik/index'], 'active' => $currentController == 'tahun-akademik'];
    $menuItems[] = [
        'label' => 'Monitor Kehadiran', 'icon' => 'chalkboard-teacher', 'url' => ['/sesi-absensi/monitoring-guru'],
        'active' => ($currentController == 'sesi-absensi' && $currentAction == 'monitoring-guru'),
        'badge' => 'Live', 'badgeBgClass' => 'badge-info'
    ];

    if ($allowPesantren && $hasFeature('absensi_pondok')) {
        // Presensi Liburan Pondok/Santri
        $menuItems[] = [
            'label' => 'Presensi Liburan', 'icon' => 'umbrella-beach', 'url' => ['/periode-libur/index'],
            'active' => ($currentController == 'periode-libur'),
            'badge' => 'Liburan', 'badgeBgClass' => 'badge-info'
        ];
    }
}

// 🌟 MENU KHUSUS POS KEAMANAN & KAMTIB SANTRI 🌟
// Khusus Super Admin, Admin Madin, dan Keamanan/Kamtib (Gated by Paket Pesantren / Yayasan)
if (($isSuperAdmin || $isAdminMadin || $isKeamanan) && $allowPesantren && ($hasFeature('santri_pulang') || $hasFeature('kamtib_takzir') || $hasFeature('santri_udzur'))) {
    $menuItems[] = ['label' => 'KEAMANAN & KETERTIBAN (KAMTIB)', 'header' => true];
    if ($hasFeature('santri_pulang')) {
        $menuItems[] = [
            'label' => 'Dashboard Keamanan', 'icon' => 'shield-alt', 'url' => ['/santri-pulang/dashboard'],
            'active' => ($currentController == 'santri-pulang' && $currentAction == 'dashboard'),
            'badge' => 'Pos Kamtib', 'badgeBgClass' => 'badge-success'
        ];
        $menuItems[] = [
            'label' => 'Scanner Penjengukan', 'icon' => 'barcode', 'url' => ['/penjengukan-santri/scanner'],
            'active' => ($currentController == 'penjengukan-santri' && $currentAction == 'scanner'),
            'badge' => 'Wali', 'badgeBgClass' => 'badge-success'
        ];
        $menuItems[] = [
            'label' => 'Buku Tamu Penjengukan', 'icon' => 'user-friends', 'url' => ['/penjengukan-santri/index'],
            'active' => ($currentController == 'penjengukan-santri' && $currentAction != 'scanner'),
            'badge' => 'Sambangan', 'badgeBgClass' => 'badge-primary'
        ];
        $menuItems[] = [
            'label' => 'Santri Pulang (Izin)', 'icon' => 'door-open', 'url' => ['/santri-pulang/index'],
            'active' => ($currentController == 'santri-pulang' && !in_array($currentAction, ['dashboard', 'rekap-bolos'])),
            'badge' => 'Perizinan', 'badgeBgClass' => 'badge-warning'
        ];
    }
    if ($hasFeature('kamtib_takzir')) {
        $menuItems[] = [
            'label' => 'Pelanggaran & Takzir', 'icon' => 'gavel', 'url' => ['/pelanggaran-santri/index'],
            'active' => ($currentController == 'pelanggaran-santri'),
            'badge' => 'Disiplin', 'badgeBgClass' => 'badge-danger'
        ];
    }
    if ($hasFeature('santri_pulang')) {
        $menuItems[] = [
            'label' => 'Rekap Bolos Ngaji & Jamaah', 'icon' => 'calendar-times', 'url' => ['/santri-pulang/rekap-bolos'],
            'active' => ($currentController == 'santri-pulang' && $currentAction == 'rekap-bolos'),
            'badge' => '7 Hari', 'badgeBgClass' => 'badge-danger'
        ];
    }
    if ($hasFeature('santri_udzur')) {
        $menuItems[] = [
            'label' => 'Izin Haid (Putri)', 'icon' => 'female', 'url' => ['/santri-haid/index'],
            'active' => ($currentController == 'santri-haid'),
            'badge' => 'Udzur', 'badgeBgClass' => 'badge-danger'
        ];
        $menuItems[] = [
            'label' => 'Catat Santri Sakit', 'icon' => 'procedures', 'url' => ['/santri-sakit/index'],
            'active' => ($currentController == 'santri-sakit'),
            'badge' => 'Kesehatan', 'badgeBgClass' => 'badge-danger'
        ];
    }
}

if ($isSuperAdmin || $isUnitAdmin || $isBendahara) {
    $menuItems[] = ['label' => 'MANAJEMEN KEUANGAN', 'header' => true];
    $menuItems[] = [
        'label' => 'Data Tagihan', 'icon' => 'file-invoice-dollar', 'url' => ['/tagihan/index'],
        'active' => ($currentController == 'tagihan' && $currentAction != 'portal-wali')
    ];
    $menuItems[] = [
        'label' => 'Riwayat Pembayaran', 'icon' => 'receipt', 'url' => ['/pembayaran/index'],
        'active' => $currentController == 'pembayaran'
    ];
    
    if ($hasFeature('penggajian')) {
        $menuItems[] = [
            'label' => 'Slip Gaji & Payroll', 'icon' => 'money-check-alt', 'url' => ['/penggajian/index'],
            'active' => $currentController == 'penggajian',
            'badge' => 'HR', 'badgeBgClass' => 'badge-info'
        ];
    }
    
    // 🌟 REKAP KINERJA KBM GURU (KHUSUS BENDAHARA SESUAI AKSES SEKOLAHNYA) 🌟
    if ($isBendahara) {
        $menuItems[] = [
            'label' => 'Rekap KBM Guru', 'icon' => 'tasks', 'url' => ['/sesi-absensi/rekap-guru'],
            'active' => ($currentController == 'sesi-absensi' && $currentAction == 'rekap-guru'),
            'badge' => 'Kinerja', 'badgeBgClass' => 'badge-primary'
        ];
    }
    
    $menuItems[] = ['label' => 'KEUANGAN & PROCUREMENT', 'header' => true];
    $menuItems[] = [
        'label' => 'Pengajuan Dana',
        'icon' => 'hand-holding-usd', 
        'url' => ['/pengajuan-proposal/index'],
        'active' => $currentController == 'pengajuan-proposal',
    ];

    $menuItems[] = [
        'label' => 'Buku Pengeluaran', 'icon' => 'file-export', 'url' => ['/pengeluaran/index'],
        'active' => $currentController == 'pengeluaran',
        'badge' => 'Kas Keluar', 'badgeBgClass' => 'badge-warning'
    ];
    $menuItems[] = ['label' => 'Pemasukan Eksternal', 'icon' => 'donate', 'url' => ['/pemasukan-eksternal/index'], 'active' => $currentController == 'pemasukan-eksternal', 'badge' => 'BOS', 'badgeBgClass' => 'badge-success'];
    
    if ($isSuperAdmin || $isBendahara) {
        $menuItems[] = [
            'label' => $isBendaharaPusat || $isSuperAdmin ? 'Laporan Keuangan Global' : 'Laporan Unit Bulanan', 
            'icon' => 'chart-pie', 
            'url' => ['/laporan-keuangan/index'],
            'active' => $currentController == 'laporan-keuangan',
            'badge' => 'Rekap', 'badgeBgClass' => 'badge-primary'
        ];
    }
}

if ($isKasir) {
    // 🌟 KHUSUS AKUN KANTIN / KASIR 🌟
    $menuItems[] = ['label' => 'LAYANAN KANTIN', 'header' => true];
    $menuItems[] = [
        'label' => 'Dashboard Kantin', 'icon' => 'chart-line', 'url' => ['/riwayat-uang-saku/dashboard'],
        'active' => ($currentController == 'riwayat-uang-saku' && $currentAction == 'dashboard')
    ];

    $menuItems[] = [
        'label' => 'Mesin Kasir Kantin', 'icon' => 'cash-register', 'url' => ['/riwayat-uang-saku/create'],
        'active' => ($currentController == 'riwayat-uang-saku' && $currentAction == 'create'),
        'badge' => 'Baru', 'badgeBgClass' => 'badge-danger'
    ];
} elseif ($isSuperAdmin || $isUnitAdmin || $isBendahara) {
    // 🌟 UNTUK ADMIN / BENDAHARA (DASHBOARD KANTIN DIHAPUS DARI ADMIN) 🌟
    $bolehAksesEmoney = ($isSuperAdmin || $isBendaharaPusat || $isAdminMadin || $isBendaharaMadin);

    if ($bolehAksesEmoney && $allowPesantren && ($hasFeature('bank_mini') || $hasFeature('kantin'))) {
        $menuItems[] = ['label' => 'E-MONEY & TABUNGAN', 'header' => true];
        
        if ($hasFeature('kantin')) {
            $menuItems[] = [
                'label' => 'Manajemen Kantin', 'icon' => 'store', 'url' => ['/kantin/index'],
                'active' => ($currentController == 'kantin'),
                'badge' => 'Kelola', 'badgeBgClass' => 'badge-warning text-dark'
            ];

            $menuItems[] = [
                'label' => 'Dashboard Kantin', 'icon' => 'chart-line', 'url' => ['/riwayat-uang-saku/dashboard'],
                'active' => ($currentController == 'riwayat-uang-saku' && $currentAction == 'dashboard')
            ];
        }

        if ($hasFeature('bank_mini')) {
            $menuItems[] = [
                'label' => 'Top-Up Tunai', 'icon' => 'hand-holding-usd', 'url' => ['/riwayat-uang-saku/top-up'],
                'active' => ($currentController == 'riwayat-uang-saku' && $currentAction == 'top-up')
            ];

            $menuItems[] = [
                'label' => 'Bank Mini (Tarik Tunai)', 'icon' => 'money-bill-wave', 'url' => ['/bank-mini/index'],
                'active' => ($currentController == 'bank-mini'),
                'badge' => 'Tarik', 'badgeBgClass' => 'badge-success'
            ];

            $menuItems[] = [
                'label' => 'Riwayat Mutasi Saldo', 'icon' => 'book', 'url' => ['/riwayat-uang-saku/index'],
                'active' => ($currentController == 'riwayat-uang-saku' && $currentAction == 'index')
            ];
        }
    }
}

// 🌟 PENGATURAN SISTEM (SUPER ADMIN)
if ($isSuperAdmin) {
    $menuItems[] = ['label' => 'PENGATURAN SISTEM', 'header' => true];
    
    // 🌟 MENU TITIK LOKASI GPS (DIPROTEKSI FITUR absensi_gps) 🌟
    if ($hasFeature('absensi_gps')) {
        $menuItems[] = [
            'label' => 'Titik Lokasi GPS', 'icon' => 'map-marker-alt', 'url' => ['/lokasi-absen/index'],
            'active' => $currentController == 'lokasi-absen',
            'badge' => 'Pusat', 'badgeBgClass' => 'badge-primary'
        ];
    }
    
    $menuItems[] = ['label' => 'Unit Pendidikan', 'icon' => 'school', 'url' => ['/unit-pendidikan/index'], 'active' => $currentController == 'unit-pendidikan'];
    $menuItems[] = ['label' => 'Kelola Pengguna', 'icon' => 'user-cog', 'url' => ['/user/index'], 'active' => $currentController == 'user'];

    // 🌟 KELOLA TAMPILAN WEB (SIAKAD EDITOR & DIRECT WP ADMIN)
    $menuItems[] = [
        'label' => 'Kelola Tampilan Web', 
        'icon' => 'palette', 
        'url' => ['/pengaturan-frontend/index'],
        'active' => $currentController == 'pengaturan-frontend',
        'badge' => 'Editor', 
        'badgeBgClass' => 'badge-success'
    ];

    $wpAdminUrl = (strpos(Yii::$app->request->hostInfo, 'localhost') !== false) 
        ? 'http://localhost/wp-pesantren/wp-admin/admin.php?page=pengaturan-landing-page' 
        : Yii::$app->request->hostInfo . '/wp-pesantren/wp-admin/admin.php?page=pengaturan-landing-page';

    $menuItems[] = [
        'label' => 'Buka WP-Admin CMS', 
        'icon' => 'fab fa-wordpress', 
        'url' => $wpAdminUrl,
        'target' => '_blank',
        'badge' => 'WordPress', 
        'badgeBgClass' => 'badge-primary'
    ];
}

// 🌟 PORTAL GURU (HANYA UNTUK USTADZ / GURU)
if ($isGuru) {
    $menuItems[] = ['label' => 'PORTAL GURU', 'header' => true];
    
    // 🌟 MENU ABSEN MASUK GPS 🌟
    $menuItems[] = [
        'label' => 'Absen Masuk (GPS)', 'icon' => 'street-view', 'url' => ['/absensi/check-in'],
        'active' => ($currentController == 'absensi' && $currentAction == 'check-in'),
        'badge' => 'Live', 'badgeBgClass' => 'badge-success'
    ];

    $menuItems[] = ['label' => 'Pusat Informasi', 'icon' => 'bullhorn', 'url' => ['/pengumuman/portal'], 'active' => ($currentController == 'pengumuman' && $currentAction == 'portal'), 'badge' => 'Baru', 'badgeBgClass' => 'badge-danger'];
    
    $menuItems[] = ['label' => 'Jadwal Mengajar', 'icon' => 'calendar-alt', 'url' => ['/sesi-absensi/portal-guru'], 'badge' => 'Lihat', 'badgeBgClass' => 'badge-info', 'active' => ($currentController == 'sesi-absensi' && $currentAction == 'portal-guru')];
    $menuItems[] = ['label' => 'Modul Ajar Saya', 'icon' => 'book-reader', 'url' => ['/modul-ajar/index'], 'badge' => 'RPP', 'badgeBgClass' => 'badge-primary', 'active' => $currentController == 'modul-ajar'];
    $menuItems[] = ['label' => 'Kumpul Soal UTS/UAS', 'icon' => 'file-signature', 'url' => ['/soal-ujian/index'], 'badge' => 'Ujian', 'badgeBgClass' => 'badge-warning', 'active' => $currentController == 'soal-ujian'];
    
    $menuItems[] = ['label' => 'Ruang Wali Kelas', 'icon' => 'users-cog', 'url' => ['/sesi-absensi/ruang-wali'], 'badge' => 'Wali', 'badgeBgClass' => 'badge-success', 'active' => ($currentController == 'sesi-absensi' && $currentAction == 'ruang-wali')];
    $menuItems[] = ['label' => 'Setoran Tahfidz (Ziyadah/Deresan)', 'icon' => 'book-quran', 'url' => ['/tahfidz/index'], 'badge' => 'Tahfidz', 'badgeBgClass' => 'badge-success', 'active' => $currentController == 'tahfidz'];
    $menuItems[] = ['label' => 'Rekap Absensi Gerbang', 'icon' => 'door-open', 'url' => ['/portal-absensi/rekap-gerbang'], 'badge' => 'Gerbang', 'badgeBgClass' => 'badge-primary', 'active' => ($currentController == 'portal-absensi' && $currentAction == 'rekap-gerbang')];
    $menuItems[] = ['label' => 'Nilai Ekstrakurikuler', 'icon' => 'campground', 'url' => ['/ekstra/index'], 'badge' => 'Input', 'badgeBgClass' => 'badge-info', 'active' => $currentController == 'ekstra'];
}

// 🌟 PORTAL WALI SANTRI / PORTAL SANTRI
if ($isWali) {
    $isRoleSantri = ($role === 'santri');
    $menuItems[] = ['label' => $isRoleSantri ? 'PORTAL SANTRI' : 'PORTAL WALI SANTRI', 'header' => true];
    $menuItems[] = ['label' => 'Pusat Edaran & Informasi', 'icon' => 'bullhorn', 'url' => ['/pengumuman/portal'], 'active' => ($currentController == 'pengumuman' && $currentAction == 'portal'), 'badge' => 'Baru', 'badgeBgClass' => 'badge-danger'];
    $menuItems[] = ['label' => $isRoleSantri ? 'Portal Santri' : 'Monitoring Anak', 'icon' => 'mobile-alt', 'url' => ['/walisantri/dashboard'], 'active' => $currentController == 'walisantri'];
    $menuItems[] = ['label' => 'Pembayaran Tagihan', 'icon' => 'wallet', 'url' => ['/tagihan/portal-wali'], 'active' => ($currentController == 'tagihan' && $currentAction == 'portal-wali')];
}
}

// 🌟 FITUR CHAT & KOMUNIKASI STAF + KOTAK PESAN MASUK WEBSITE 🌟
// (Disembunyikan untuk Wali Santri & Pengasuh yang aksesnya khusus Dashboard VIP & Asisten AI)
if (!$isWali && !$isPengasuh) {
    $unreadChat = class_exists('\common\models\InternalChat') ? \common\models\InternalChat::getUnreadCountForUser($user->id ?? 0) : 0;
    $unreadPesan = class_exists('\common\models\PesanPengaduan') ? \common\models\PesanPengaduan::getUnreadCount() : 0;

    $menuItems[] = ['label' => 'KOMUNIKASI & LAYANAN', 'header' => true];
    $menuItems[] = [
        'label' => 'Chat & Obrolan Staf', 
        'icon' => 'comments', 
        'url' => ['/chat/index'], 
        'active' => ($currentController == 'chat'),
        'badge' => ($unreadChat > 0) ? $unreadChat . ' Baru' : 'Staf', 
        'badgeBgClass' => ($unreadChat > 0) ? 'badge-danger' : 'badge-success',
    ];

    if ($isSuperAdmin || $isUnitAdmin || $isEditorWeb) {
        $menuItems[] = [
            'label' => 'Kotak Pesan Website', 
            'icon' => 'envelope-open-text', 
            'url' => ['/pesan-pengaduan/index'], 
            'active' => ($currentController == 'pesan-pengaduan'),
            'badge' => ($unreadPesan > 0) ? $unreadPesan . ' Baru' : 'Inbox', 
            'badgeBgClass' => ($unreadPesan > 0) ? 'badge-warning' : 'badge-info',
        ];
    }
}
?>

<?php
$pesantrenLogo = \common\models\User::getPesantrenLogoUrl();
$brandInfo = \common\models\User::getPesantrenBrand();
?>

<aside class="app-sidebar" id="appSidebar">
    <!-- Brand & Crest Logo -->
    <div class="sidebar-brand">
        <a href="<?= $isPengasuh ? Url::to(['/site/pengasuh']) : ($isEditorWeb ? Url::to(['/pengaturan-frontend/index']) : Url::to(['/site/index'])) ?>" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="brand-crest" style="width: 44px; height: 44px; min-width: 44px; overflow: hidden; padding: 3px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: rgba(255, 255, 255, 0.08); border: 1.5px solid #fbbf24; box-shadow: 0 4px 14px rgba(0,0,0,0.25);">
                <?php if (!empty($pesantrenLogo)): ?>
                    <img src="<?= Html::encode($pesantrenLogo) ?>" alt="Logo Pesantren" style="max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px;">
                <?php else: ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2L4 6V12C4 16.5 7.5 20.7 12 22C16.5 20.7 20 16.5 20 12V6L12 2Z" fill="#087443" stroke="#f59e0b" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="M12 7V16M8.5 11.5L12 16L15.5 11.5" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="12" cy="5.5" r="1.2" fill="#fbbf24"/>
                    </svg>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-column" style="line-height: 1.25;">
                <span class="brand-title" style="font-size: 0.95rem; font-weight: 800; color: #ffffff; letter-spacing: -0.01em;"><?= Html::encode($brandInfo['nama'] ?? 'SIAKAD') ?></span>
                <span class="brand-subtitle" style="font-size: 0.65rem; font-weight: 700; color: #fbbf24; letter-spacing: 0.12em;"><?= Html::encode($brandInfo['subnama'] ?? 'SISTEM PESANTREN') ?></span>
            </div>
        </a>
        <button type="button" class="btn btn-sm btn-nav-icon d-lg-none" id="sidebarCloseBtn" aria-label="Tutup Menu">
            <i class="fas fa-times text-white"></i>
        </button>
    </div>

    <!-- User Profile Card -->
    <div class="sidebar-user-card">
        <div class="sidebar-user-avatar">
            <img src="<?= $avatarUrl ?>" alt="User Avatar">
            <span class="status-pulse-dot" title="Status: Online"></span>
        </div>
        <div class="sidebar-user-info">
            <a href="<?= Url::to(['/site/profile']) ?>" class="sidebar-user-name" title="Klik untuk edit profil">
                <?= Html::encode($username) ?>
            </a>
            <div class="sidebar-role-badge">
                <i class="fas <?= $isBendahara ? 'fa-wallet' : 'fa-user-shield' ?>"></i>
                <span><?= Html::encode($labelJabatan) ?></span>
            </div>
        </div>
    </div>

    <!-- Navigation Menu Items -->
    <div class="sidebar-content">
        <ul class="sidebar-nav">
            <?php foreach ($menuItems as $item): ?>
                <?php if (!empty($item['header'])): ?>
                    <li class="sidebar-heading">
                        <span><?= Html::encode($item['label']) ?></span>
                    </li>
                <?php else: ?>
                    <?php
                    $url = isset($item['url']) ? Url::to($item['url']) : '#';
                    $isActive = !empty($item['active']);
                    $icon = !empty($item['icon']) ? $item['icon'] : 'circle';
                    $badge = !empty($item['badge']) ? $item['badge'] : null;
                    $badgeBg = !empty($item['badgeBgClass']) ? $item['badgeBgClass'] : 'badge-primary';
                    ?>
                    <?php
                    $iconClass = 'fas fa-' . $icon;
                    if (strpos($icon, 'fa-') === 0 || strpos($icon, 'fab ') === 0 || strpos($icon, 'far ') === 0 || strpos($icon, 'fas ') === 0) {
                        $iconClass = $icon;
                    }
                    ?>
                    <li class="sidebar-item">
                        <a href="<?= $url ?>" class="sidebar-link <?= $isActive ? 'active' : '' ?>" <?= !empty($item['target']) ? 'target="' . Html::encode($item['target']) . '"' . ($item['target'] === '_blank' ? ' rel="noopener noreferrer"' : '') : '' ?>>
                            <i class="<?= Html::encode($iconClass) ?> sidebar-icon"></i>
                            <span class="sidebar-label"><?= Html::encode($item['label']) ?></span>
                            <?php if ($badge): ?>
                                <span class="badge <?= Html::encode($badgeBg) ?> sidebar-badge"><?= Html::encode($badge) ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>
</aside>