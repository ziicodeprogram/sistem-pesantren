<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\grid\ActionColumn;
use yii\helpers\Url;

$this->title = 'Manajemen Pengguna (Users)';
$this->params['breadcrumbs'][] = $this->title;

// =====================================================================
// 🌟 1. MESIN PENGHITUNG STATISTIK AKUN BERDASARKAN ROLE (1 QUERY) 🌟
// =====================================================================
$totalUserCount = $dataProvider->getTotalCount();

$roleCountsRaw = \common\models\User::find()
    ->select(["LOWER(TRIM(COALESCE(role, ''))) AS r", 'COUNT(*) AS cnt'])
    ->groupBy([new \yii\db\Expression("LOWER(TRIM(COALESCE(role, '')))")])
    ->asArray()
    ->all();
$roleCountMap = [];
foreach ($roleCountsRaw as $rc) {
    $roleCountMap[(string)$rc['r']] = (int)$rc['cnt'];
}
$sumRoles = function(array $keys) use ($roleCountMap): int {
    $sum = 0;
    foreach ($keys as $k) {
        $sum += $roleCountMap[$k] ?? 0;
    }
    return $sum;
};

// Pengguna Utama & Layanan
$totalSuperAdmin = $sumRoles(['admin', '1', 'superadmin']);
$totalGuru       = $sumRoles(['guru']);
$totalKasir      = $sumRoles(['kasir']);
$totalWali       = $sumRoles(['', 'wali_santri', 'santri']);
$totalBendahara  = 0;
foreach ($roleCountMap as $rKey => $rCnt) {
    if (strpos($rKey, 'bendahara') !== false) {
        $totalBendahara += $rCnt;
    }
}
$totalKeamanan   = $sumRoles(['keamanan', 'petugas_keamanan', 'kamtib']);
$totalEditor     = $sumRoles(['editor', 'editor_web']);
$totalAsrama     = $sumRoles(['petugas_asrama', 'piket_asrama']);
$totalDapur      = $sumRoles(['dapur']);
$totalPengasuh   = $sumRoles(['pengasuh', 'kepala_madrasah', 'kepala']);

// Admin Unit Pendidikan
$adminPaud   = $sumRoles(['admin_4']);
$adminMi     = $sumRoles(['admin_5']);
$adminMts    = $sumRoles(['admin_1']);
$adminMa     = $sumRoles(['admin_2']);
$adminMadin  = $sumRoles(['admin_3']);
$adminKuliah = $sumRoles(['admin_6']);

$unitMap = \yii\helpers\ArrayHelper::map(\common\models\UnitPendidikan::find()->asArray()->all(), 'id', 'nama_unit');

$currentRoleFilter = $searchModel->role ?? '';

$this->params['subtitle'] = 'Kelola seluruh akun pengguna, hak akses per unit, dan autentikasi sistem';
?>
<div class="user-index pb-4">

    <!-- ========================================== -->
    <!-- 🌟 BAGIAN 1: STATISTIK UTAMA SISTEM 🌟 -->
    <!-- ========================================== -->
    <div class="row g-3 g-md-4 mb-4">
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm h-100 chart-card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex justify-content-center align-items-center shadow-xs mr-3 me-3" style="width: 52px; height: 52px; min-width: 52px; background: linear-gradient(135deg, #022c19 0%, #047857 100%); color: #ffffff; font-size: 1.35rem;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">Total Akun Sistem</div>
                        <h3 class="fw-bold text-dark m-0" style="font-size: 1.85rem;"><?= $totalUserCount ?> <small class="text-muted fs-6">User</small></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm h-100 chart-card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex justify-content-center align-items-center shadow-xs mr-3 me-3" style="width: 52px; height: 52px; min-width: 52px; background: linear-gradient(135deg, #e11d48 0%, #f43f5e 100%); color: #ffffff; font-size: 1.35rem;">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">Super Admin & Pimpinan</div>
                        <h3 class="fw-bold text-danger m-0" style="font-size: 1.85rem;"><?= $totalSuperAdmin + $totalPengasuh ?> <small class="text-muted fs-6">Akun</small></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm h-100 chart-card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex justify-content-center align-items-center shadow-xs mr-3 me-3" style="width: 52px; height: 52px; min-width: 52px; background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: #ffffff; font-size: 1.35rem;">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">Guru / Asatidz</div>
                        <h3 class="fw-bold text-success m-0" style="font-size: 1.85rem;"><?= $totalGuru ?> <small class="text-muted fs-6">Ustadz</small></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm h-100 chart-card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex justify-content-center align-items-center shadow-xs mr-3 me-3" style="width: 52px; height: 52px; min-width: 52px; background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%); color: #ffffff; font-size: 1.35rem;">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">Wali & Santri</div>
                        <h3 class="fw-bold text-primary m-0" style="font-size: 1.85rem;"><?= $totalWali ?> <small class="text-muted fs-6">Akun</small></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 BAGIAN 2: CARD PETUGAS OPERASIONAL & LAYANAN PESANTREN 🌟 -->
<?php
// 🌟 Tentukan hak akses modul & peran sesuai paket langganan tenant
$tenantManager = Yii::$app->tenantManager ?? null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

$hasKantin = $tenantManager ? $tenantManager->hasFeature('kantin') : true;
$hasDapur = $tenantManager ? $tenantManager->hasFeature('dapur') : true;
$hasAsrama = $tenantManager ? $tenantManager->hasFeature('asrama') : true;
$hasKeamanan = $tenantManager ? ($tenantManager->hasFeature('kamtib_takzir') || $tenantManager->hasFeature('keamanan') || $tenantManager->hasFeature('santri_pulang')) : true;
?>

    <!-- 🌟 BAGIAN 2: CARD PETUGAS OPERASIONAL & LAYANAN PESANTREN / SEKOLAH 🌟 -->
    <?php if (!$isSekolahOnly || $hasKantin): ?>
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center border-bottom gap-2">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded p-2 text-primary mr-2 me-2" style="background-color: #e0f2fe; color: #0284c7;">
                    <i class="fas fa-id-badge fa-lg"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark m-0"><?= $isSekolahOnly ? 'Petugas Layanan & Operasional Sekolah' : 'Petugas Khusus & Layanan Operasional' ?></h6>
                    <small class="text-muted">Distribusi akun staf pendukung operasional institusi</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="row g-2 justify-content-start">
                <?php if (!$isSekolahOnly && $hasKeamanan): ?>
                <div class="col-6 col-md-2 mb-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'keamanan']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border text-center <?= $currentRoleFilter === 'keamanan' ? 'bg-dark text-white border-dark shadow-sm' : 'bg-light text-dark' ?>" style="transition: all .2s;">
                            <i class="fas fa-shield-alt text-warning fa-lg d-block my-1"></i>
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Keamanan</span>
                            <h4 class="fw-bold m-0 <?= $currentRoleFilter === 'keamanan' ? 'text-warning' : 'text-dark' ?>"><?= $totalKeamanan ?></h4>
                            <small class="opacity-75" style="font-size: 0.7rem;">Pos Kamtib</small>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

                <div class="col-6 col-md-2 mb-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'editor']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border text-center <?= $currentRoleFilter === 'editor' ? 'bg-info text-white border-info shadow-sm' : 'bg-light text-dark' ?>" style="transition: all .2s;">
                            <i class="fas fa-newspaper text-info fa-lg d-block my-1 <?= $currentRoleFilter === 'editor' ? 'text-white' : '' ?>"></i>
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Editor Web</span>
                            <h4 class="fw-bold m-0"><?= $totalEditor ?></h4>
                            <small class="opacity-75" style="font-size: 0.7rem;">Publikasi Portal</small>
                        </div>
                    </a>
                </div>

                <?php if (!$isSekolahOnly && $hasAsrama): ?>
                <div class="col-6 col-md-2 mb-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'asrama']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border text-center <?= $currentRoleFilter === 'asrama' ? 'bg-purple text-white shadow-sm' : 'bg-light text-dark' ?>" style="transition: all .2s; <?= $currentRoleFilter === 'asrama' ? 'background:#6f42c1;' : '' ?>">
                            <i class="fas fa-bed fa-lg d-block my-1" style="color: #6f42c1;"></i>
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Petugas Asrama</span>
                            <h4 class="fw-bold m-0"><?= $totalAsrama ?></h4>
                            <small class="opacity-75" style="font-size: 0.7rem;">Makan & Jamaah</small>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

                <?php if (!$isSekolahOnly && $hasDapur): ?>
                <div class="col-6 col-md-2 mb-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'dapur']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border text-center <?= $currentRoleFilter === 'dapur' ? 'bg-warning text-dark border-warning shadow-sm' : 'bg-light text-dark' ?>" style="transition: all .2s;">
                            <i class="fas fa-utensils text-danger fa-lg d-block my-1"></i>
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Petugas Dapur</span>
                            <h4 class="fw-bold m-0 text-danger"><?= $totalDapur ?></h4>
                            <small class="opacity-75" style="font-size: 0.7rem;">Logistik & Gizi</small>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

                <?php if ($hasKantin): ?>
                <div class="col-6 col-md-2 mb-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'kasir']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border text-center <?= $currentRoleFilter === 'kasir' ? 'bg-primary text-white border-primary shadow-sm' : 'bg-light text-dark' ?>" style="transition: all .2s;">
                            <i class="fas fa-cash-register text-primary fa-lg d-block my-1 <?= $currentRoleFilter === 'kasir' ? 'text-white' : '' ?>"></i>
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Kasir Kantin</span>
                            <h4 class="fw-bold m-0"><?= $totalKasir ?></h4>
                            <small class="opacity-75" style="font-size: 0.7rem;">Transaksi Santri</small>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

                <div class="col-6 col-md-2 mb-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'bendahara']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border text-center <?= $currentRoleFilter === 'bendahara' ? 'bg-success text-white border-success shadow-sm' : 'bg-light text-dark' ?>" style="transition: all .2s;">
                            <i class="fas fa-wallet text-success fa-lg d-block my-1 <?= $currentRoleFilter === 'bendahara' ? 'text-white' : '' ?>"></i>
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Bendahara</span>
                            <h4 class="fw-bold m-0"><?= $totalBendahara ?></h4>
                            <small class="opacity-75" style="font-size: 0.7rem;"><?= $isPesantrenOnly ? 'Pesantren' : ($isSekolahOnly ? 'Sekolah' : 'Pusat & Unit') ?></small>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- 🌟 BAGIAN 3: ADMIN UNIT PENDIDIKAN FORMAL & PESANTREN 🌟 -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center border-bottom gap-2">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded p-2 mr-2 me-2" style="background-color: #ecfdf5; color: #047857;">
                    <i class="fas fa-network-wired"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark m-0">Administrator Unit Pendidikan</h6>
                    <small class="text-muted">Akses tata usaha dan admin lembaga sesuai paket langganan</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="row g-2 text-center justify-content-center">
                <?php if (!$isPesantrenOnly): ?>
                <div class="col-4 col-md-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'admin_4']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border <?= $currentRoleFilter === 'admin_4' ? 'bg-success text-white shadow-sm' : 'bg-light text-dark' ?>">
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">PAUD</span>
                            <h4 class="fw-bold m-0"><?= $adminPaud ?></h4>
                            <small class="opacity-75" style="font-size: 0.72rem;">Admin Unit</small>
                        </div>
                    </a>
                </div>
                <div class="col-4 col-md-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'admin_5']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border <?= $currentRoleFilter === 'admin_5' ? 'bg-success text-white shadow-sm' : 'bg-light text-dark' ?>">
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">MI</span>
                            <h4 class="fw-bold m-0"><?= $adminMi ?></h4>
                            <small class="opacity-75" style="font-size: 0.72rem;">Admin Unit</small>
                        </div>
                    </a>
                </div>
                <div class="col-4 col-md-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'admin_1']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border <?= $currentRoleFilter === 'admin_1' ? 'bg-success text-white shadow-sm' : 'bg-light text-dark' ?>">
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">MTs</span>
                            <h4 class="fw-bold m-0"><?= $adminMts ?></h4>
                            <small class="opacity-75" style="font-size: 0.72rem;">Admin Unit</small>
                        </div>
                    </a>
                </div>
                <div class="col-4 col-md-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'admin_2']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border <?= $currentRoleFilter === 'admin_2' ? 'bg-success text-white shadow-sm' : 'bg-light text-dark' ?>">
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">MA</span>
                            <h4 class="fw-bold m-0"><?= $adminMa ?></h4>
                            <small class="opacity-75" style="font-size: 0.72rem;">Admin Unit</small>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

                <?php if (!$isSekolahOnly): ?>
                <div class="col-4 col-md-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'admin_3']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border <?= $currentRoleFilter === 'admin_3' ? 'bg-success text-white shadow-sm' : 'bg-light text-dark' ?>">
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Madin</span>
                            <h4 class="fw-bold m-0"><?= $adminMadin ?></h4>
                            <small class="opacity-75" style="font-size: 0.72rem;">Admin Pesantren</small>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

                <?php if (!$isPesantrenOnly): ?>
                <div class="col-4 col-md-2">
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'admin_6']) ?>" class="text-decoration-none">
                        <div class="p-2 rounded border <?= $currentRoleFilter === 'admin_6' ? 'bg-success text-white shadow-sm' : 'bg-light text-dark' ?>">
                            <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Kuliah</span>
                            <h4 class="fw-bold m-0"><?= $adminKuliah ?></h4>
                            <small class="opacity-75" style="font-size: 0.72rem;">Admin Unit</small>
                        </div>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 🌟 BAGIAN 4: TABEL DATA PENGGUNA DENGAN QUICK FILTER PILLS 🌟 -->
    <!-- ========================================== -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-center border-bottom gap-2">
            <div>
                <h5 class="fw-bold text-dark m-0 mb-1"><i class="fas fa-users-cog me-2 text-success"></i> Data Pengguna Sistem</h5>
                <!-- QUICK FILTER PILLS -->
                <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                    <small class="text-muted mr-2 me-2 font-weight-bold">Filter Cepat:</small>
                    <a href="<?= Url::to(['index']) ?>" class="badge badge-pill <?= empty($currentRoleFilter) ? 'badge-primary' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Semua</a>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'admin']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'admin' ? 'badge-danger' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Super Admin</a>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'guru']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'guru' ? 'badge-success' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Guru</a>
                    <?php if (!$isSekolahOnly && $hasKeamanan): ?>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'keamanan']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'keamanan' ? 'badge-dark' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Keamanan</a>
                    <?php endif; ?>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'editor']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'editor' ? 'badge-info' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Editor</a>
                    <?php if (!$isSekolahOnly && $hasAsrama): ?>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'asrama']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'asrama' ? 'badge-secondary' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Asrama</a>
                    <?php endif; ?>
                    <?php if (!$isSekolahOnly && $hasDapur): ?>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'dapur']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'dapur' ? 'badge-warning text-dark' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Dapur</a>
                    <?php endif; ?>
                    <?php if ($hasKantin): ?>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'kasir']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'kasir' ? 'badge-warning text-dark' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Kasir</a>
                    <?php endif; ?>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'bendahara']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'bendahara' ? 'badge-success' : 'badge-light border text-dark' ?> px-2 py-1 mr-1">Bendahara</a>
                    <a href="<?= Url::to(['index', 'UserSearch[role]' => 'wali']) ?>" class="badge badge-pill <?= $currentRoleFilter === 'wali' ? 'badge-primary' : 'badge-light border text-dark' ?> px-2 py-1 mr-1"><?= $isSekolahOnly ? 'Wali/Siswa' : 'Wali/Santri' ?></a>
                </div>
            </div>
            <div class="card-tools d-flex flex-wrap justify-content-center gap-2 mt-2 mt-md-0">
                <!-- TOMBOL AJAIB GENERATE MASSAL -->
                <?= Html::a('<i class="fas fa-magic me-1"></i> Generate Akun Santri', ['generate-santri'], [
                    'class' => 'btn btn-warning fw-bold shadow-xs text-dark rounded-pill px-3',
                    'data-confirm' => 'Sistem akan memindai santri aktif yang belum punya akun dan otomatis membuatkannya (Username = NIS, Password Default = 123456). Lanjutkan?',
                    'data-method' => 'post'
                ]) ?>
                <!-- TOMBOL TAMBAH MANUAL -->
                <?= Html::a('<i class="fas fa-user-plus me-1"></i> Tambah Pengguna', ['create'], [
                    'class' => 'btn btn-primary fw-bold shadow-xs rounded-pill px-3'
                ]) ?>
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel, // 🌟 Filter Diaktifkan
                // 🌟 Pagination dipasang cantik di footer
                'layout' => "{items}\n<div class='card-footer bg-white d-flex justify-content-between align-items-center py-3'><div class='text-muted small'>{summary}</div><div>{pager}</div></div>",
                'pager' => [
                    'class' => 'yii\widgets\LinkPager',
                    'options' => ['class' => 'pagination pagination-sm m-0'],
                    'linkContainerOptions' => ['class' => 'page-item'],
                    'linkOptions' => ['class' => 'page-link'],
                ],
                'tableOptions' => ['class' => 'table table-hover align-middle m-0 text-sm'],
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn', 
                        'contentOptions' => ['class' => 'text-center font-weight-bold text-muted', 'style' => 'width: 5%; vertical-align: middle;']
                    ],
                    [
                        'attribute' => 'username',
                        'label' => 'Username / NIS',
                        'contentOptions' => ['style' => 'font-weight: 700; color: #4e73df; vertical-align: middle; font-size: 1.05rem;'],
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'placeholder' => 'Cari Username...']
                    ],
                    [
                        'attribute' => 'email',
                        'contentOptions' => ['style' => 'vertical-align: middle;'],
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'placeholder' => 'Cari Email...']
                    ],
                    [
                        'attribute' => 'role',
                        'label' => 'Hak Akses (Role)',
                        'format' => 'raw',
                        'filter' => call_user_func(function() use ($isPesantrenOnly, $isSekolahOnly, $hasKantin, $hasDapur, $hasAsrama, $hasKeamanan) {
                            $f = [
                                'admin' => 'Super Admin', 
                                'guru' => $isPesantrenOnly ? 'Asatidz / Guru Madin' : 'Guru / Asatidz',
                            ];
                            if (!$isSekolahOnly && $hasKeamanan) $f['keamanan'] = 'Petugas Keamanan';
                            $f['editor'] = 'Editor Web';
                            if (!$isSekolahOnly && $hasAsrama) $f['asrama'] = 'Petugas Asrama';
                            if (!$isSekolahOnly && $hasDapur) $f['dapur'] = 'Petugas Dapur';
                            if ($hasKantin) $f['kasir'] = 'Kasir Kantin';
                            $f['bendahara'] = 'Semua Bendahara';
                            if (!$isSekolahOnly) $f['admin_3'] = 'Admin Madin';
                            if (!$isPesantrenOnly) {
                                $f['admin_1'] = 'Admin MTs';
                                $f['admin_2'] = 'Admin MA';
                                $f['admin_4'] = 'Admin PAUD';
                                $f['admin_5'] = 'Admin MI';
                                $f['admin_6'] = 'Admin Kuliah';
                            }
                            $f['wali'] = $isSekolahOnly ? 'Wali Siswa / Siswa' : 'Wali Santri / Santri';
                            return $f;
                        }),
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'prompt' => '-- Semua Role --'],
                        'value' => function($model) use ($unitMap) {
                            $r = strtolower(trim((string)$model->role));
                            if ($r === 'admin' || $r == '1' || $r === 'superadmin') {
                                return '<span class="badge badge-pill badge-danger px-3 py-2"><i class="fas fa-shield-alt mr-1"></i> Super Admin</span>';
                            } elseif ($r === 'guru') {
                                return '<span class="badge badge-pill badge-success px-3 py-2"><i class="fas fa-chalkboard-teacher mr-1"></i> Guru / Ustadz</span>';
                            } elseif (in_array($r, ['keamanan', 'petugas_keamanan', 'kamtib'])) {
                                return '<span class="badge badge-pill badge-dark px-3 py-2" style="background:#212529;"><i class="fas fa-shield-alt text-warning mr-1"></i> Keamanan / Kamtib</span>';
                            } elseif (in_array($r, ['editor', 'editor_web'])) {
                                return '<span class="badge badge-pill badge-info px-3 py-2"><i class="fas fa-newspaper mr-1"></i> Editor Web</span>';
                            } elseif (in_array($r, ['petugas_asrama', 'piket_asrama'])) {
                                return '<span class="badge badge-pill text-white px-3 py-2" style="background:#6f42c1;"><i class="fas fa-bed mr-1"></i> Petugas Asrama</span>';
                            } elseif ($r === 'dapur') {
                                return '<span class="badge badge-pill badge-warning text-dark px-3 py-2"><i class="fas fa-utensils mr-1"></i> Petugas Dapur</span>';
                            } elseif ($r === 'kasir') {
                                return '<span class="badge badge-pill badge-warning text-dark px-3 py-2"><i class="fas fa-cash-register mr-1"></i> Kasir Kantin</span>';
                            } elseif ($r === 'bendahara_pusat') {
                                return '<span class="badge badge-pill text-white px-3 py-2" style="background:#198754;"><i class="fas fa-university mr-1"></i> Bendahara Pusat</span>';
                            } elseif (strpos($r, 'bendahara_') === 0) {
                                $id = (int)str_replace('bendahara_', '', $r);
                                $nama = $unitMap[$id] ?? 'Unit';
                                return '<span class="badge badge-pill text-white px-3 py-2" style="background:#198754;"><i class="fas fa-wallet mr-1"></i> Bendahara ' . Html::encode($nama) . '</span>';
                            } elseif (strpos($r, 'admin_') === 0) {
                                $id = (int)str_replace('admin_', '', $r);
                                $nama = $unitMap[$id] ?? 'Unit';
                                return '<span class="badge badge-pill badge-primary px-3 py-2"><i class="fas fa-school mr-1"></i> Admin ' . Html::encode($nama) . '</span>';
                            } elseif ($r === 'pengasuh' || $r === 'kepala_madrasah') {
                                return '<span class="badge badge-pill text-white px-3 py-2" style="background:#4b5563;"><i class="fas fa-crown mr-1 text-warning"></i> Pimpinan / Pengasuh</span>';
                            } elseif ($r === '' || $model->role === null || $r === 'wali_santri' || $r === 'santri') {
                                return '<span class="badge badge-pill badge-info px-3 py-2"><i class="fas fa-user-graduate mr-1"></i> Wali / Santri</span>';
                            }
                            return '<span class="badge badge-pill badge-secondary px-3 py-2">' . Html::encode($model->role) . '</span>';
                        },
                        'contentOptions' => ['style' => 'vertical-align: middle;'],
                    ],
                    [
                        'label' => 'Status Tautan',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->guru_id) {
                                return '<span class="text-success font-weight-bold"><i class="fas fa-link mr-1"></i> ' . Html::encode($model->guru->nama_lengkap ?? 'Guru') . '</span>';
                            } elseif ($model->role === '' || $model->role === null) {
                                return '<span class="text-info font-weight-bold"><i class="fas fa-user-check mr-1"></i> Data Santri</span>';
                            }
                            return '<span class="text-muted small font-italic"><i class="fas fa-unlink mr-1"></i> Tidak ditautkan</span>';
                        },
                        'contentOptions' => ['style' => 'vertical-align: middle;'],
                    ],
                    [
                        'class' => ActionColumn::className(),
                        'header' => 'Aksi',
                        'template' => '<div class="btn-group">{update} {delete}</div>',
                        'buttons' => [
                            'update' => function($url, $model) {
                                return Html::a('<i class="fas fa-edit"></i>', $url, ['class' => 'btn btn-sm btn-outline-primary mx-1 shadow-sm rounded']);
                            },
                            'delete' => function($url, $model) {
                                return Html::a('<i class="fas fa-trash-alt"></i>', $url, [
                                    'class' => 'btn btn-sm btn-outline-danger mx-1 shadow-sm rounded',
                                    'data-confirm' => 'Yakin ingin menghapus pengguna ini? Hati-hati!',
                                    'data-method' => 'post',
                                ]);
                            }
                        ],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 10%; min-width: 100px;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>