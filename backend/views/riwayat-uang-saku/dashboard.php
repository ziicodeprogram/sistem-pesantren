<?php
use yii\helpers\Html;

$this->title = 'Dashboard & Laporan Kantin';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================================
// RUMUS LOGIKA KEUANGAN KANTIN DENGAN FILTER BULAN & ISOLASI ROLE
// =========================================================================
$userAktif = Yii::$app->user->identity;
$userRole = strtolower(trim((string)($userAktif->role ?? '')));
$isKasir = ($userRole === 'kasir');

$tenantManager = Yii::$app->tenantManager ?? null;
$hasKantin = $tenantManager ? $tenantManager->hasFeature('kantin') : true;

// 🛡️ PERLINDUNGAN 1: CEK ENTITLEMENT FITUR KANTIN
if (!$hasKantin) {
    echo '<div class="alert alert-warning p-4 shadow-sm rounded-4 my-4 border-0" style="background:#fffbeb; color:#92400e;">
        <div class="d-flex align-items-center">
            <i class="fas fa-store-slash fa-2x me-3 text-warning"></i>
            <div>
                <h5 class="fw-bold mb-1">Fitur E-Money & Kantin Belum Aktif</h5>
                <p class="mb-0 small">Paket langganan institusi Anda saat ini tidak mencakup modul manajemen kantin dan sistem kasir digital. Silakan hubungi Administrator SaaS untuk mengaktifkan paket Pesantren Digital & E-Money.</p>
            </div>
        </div>
    </div>';
    return;
}

// 🛡️ PERLINDUNGAN 2: CEK KEBOCORAN ROLE SEKOLAH FORMAL
if (in_array($userRole, ['admin_1', 'admin_2', 'bendahara_1', 'bendahara_2', 'guru'], true)) {
    echo '<div class="alert alert-danger p-4 shadow-sm rounded-4 my-4 border-0" style="background:#fef2f2; color:#991b1b;">
        <div class="d-flex align-items-center">
            <i class="fas fa-lock fa-2x me-3 text-danger"></i>
            <div>
                <h5 class="fw-bold mb-1">Akses Ditolak: Hak Akses Khusus Unit Sekolah</h5>
                <p class="mb-0 small">Akun Administrator / Bendahara Sekolah Formal tidak memiliki izin untuk mengakses laporan keuangan atau perputaran dana kantin pesantren.</p>
            </div>
        </div>
    </div>';
    return;
}

$selectedKantinId = Yii::$app->request->get('kantin_id', '');
$kantinModel = null;
$semuaKantin = \common\models\Kantin::find()->where(['status_aktif' => 1])->all();

if ($isKasir) {
    // KASIR TERKUNCI 100% PADA KANTIN MILIKNYA
    $kantinModel = \common\models\Kantin::findOne(['user_id' => $userAktif->id]);
    if (!$kantinModel) {
        $kantinModel = \common\models\Kantin::find()->where(['ilike', 'nama_kantin', $userAktif->username])->one();
    }
    $idKantinAktif = $kantinModel ? (int)$kantinModel->id : null;
    $usernameKantin = $userAktif->username;
    $namaUnitKantin = $kantinModel ? $kantinModel->nama_kantin : str_ireplace('kantin', 'Kantin ', $usernameKantin);
} else {
    // Administrator Yayasan / Pimpinan / Bendahara Pusat / Bendahara Pesantren
    if (!empty($selectedKantinId)) {
        $kantinModel = \common\models\Kantin::findOne((int)$selectedKantinId);
    }
    if (!$kantinModel && !empty($semuaKantin)) {
        $kantinModel = $semuaKantin[0];
    }
    $idKantinAktif = $kantinModel ? (int)$kantinModel->id : null;
    $usernameKantin = $kantinModel && $kantinModel->user ? $kantinModel->user->username : '';
    $namaUnitKantin = $kantinModel ? $kantinModel->nama_kantin : 'Kantin 1';
}

// --- 🌟 TANGKAP FILTER BULAN DARI URL (VALIDASI KETAT YYYY-MM) 🌟 ---
$rawBulanFilter = trim((string)Yii::$app->request->get('bulan', ''));
$bulanFilter = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawBulanFilter) ? $rawBulanFilter : '';
$bulanStart = null;
$bulanNextStart = null;
$bulanDateStart = null;
$bulanDateNextStart = null;

// Terjemahan nama bulan untuk UI yang cantik
$strBulan = 'Semua Waktu';
if ($bulanFilter !== '') {
    $bulanIndo = ['01'=>'Januari', '02'=>'Februari', '03'=>'Maret', '04'=>'April', '05'=>'Mei', '06'=>'Juni', '07'=>'Juli', '08'=>'Agustus', '09'=>'September', '10'=>'Oktober', '11'=>'November', '12'=>'Desember'];
    $ex = explode('-', $bulanFilter);
    if (isset($ex[1]) && isset($bulanIndo[$ex[1]])) {
        $strBulan = 'Periode: ' . $bulanIndo[$ex[1]] . ' ' . $ex[0];
    }
    $bulanDateStart = $bulanFilter . '-01';
    $bulanDateNextStart = date('Y-m-d', strtotime($bulanDateStart . ' +1 month'));
    $bulanStart = $bulanDateStart . ' 00:00:00';
    $bulanNextStart = $bulanDateNextStart . ' 00:00:00';
}

// 1. Total Pendapatan Kantin (Sesuai Filter - Range Tanggal PostgreSQL-safe)
$queryOmzet = (new \yii\db\Query())
    ->from('riwayat_uang_saku')
    ->where(['jenis_transaksi' => 'Keluar']);

if ($idKantinAktif) {
    $queryOmzet->andWhere([
        'or',
        ['kantin_id' => $idKantinAktif],
        ['ilike', 'keterangan', $namaUnitKantin]
    ]);
} else {
    $queryOmzet->andWhere(['ilike', 'keterangan', $namaUnitKantin]);
}

if ($bulanStart !== null && $bulanNextStart !== null) {
    $queryOmzet->andWhere(['>=', 'created_at', $bulanStart])
        ->andWhere(['<', 'created_at', $bulanNextStart]);
}
$totalOmzet = (float)($queryOmzet->sum('nominal') ?: 0);

// 2. Total Dana yang Sudah Dicairkan oleh Bendahara (Sesuai Filter - Range Tanggal PostgreSQL-safe)
$queryCair = (new \yii\db\Query())
    ->from('distribusi_dana')
    ->where(['or', 
        ['kategori_unit' => $namaUnitKantin], 
        ['kategori_unit' => $usernameKantin],
        ['ilike', 'kategori_unit', $namaUnitKantin]
    ]);
if ($bulanDateStart !== null && $bulanDateNextStart !== null) {
    $queryCair->andWhere(['>=', 'tanggal', $bulanDateStart])
        ->andWhere(['<', 'tanggal', $bulanDateNextStart]);
}
$sudahDicairkan = (float)($queryCair->sum('nominal') ?: 0);

// 3. Sisa Saldo Belum Dibayar (Khusus di periode tersebut)
$belumDibayar = $totalOmzet - $sudahDicairkan;
?>

<div class="kantin-dashboard">

    <!-- HEADER DASHBOARD & FILTER -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%, #053b20 100%); border-radius: 18px; border-bottom: 3px solid #f59e0b; color: #ffffff;">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center">
                <div class="me-3 text-warning" style="font-size: 2.5rem;">
                    <i class="fas fa-store"></i>
                </div>
                <div>
                    <span class="badge mb-1 px-2 py-1" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; font-size: 0.72rem; letter-spacing: 0.05em; text-transform: uppercase;">
                        <i class="fas fa-cash-register me-1"></i> Pos Kantin & Keuangan
                    </span>
                    <h3 class="m-0 fw-bold text-white">Laporan Keuangan <?= Html::encode($namaUnitKantin) ?></h3>
                    <p class="text-white-50 m-0" style="font-size: 0.95rem;">Pantau total pendapatan dari transaksi santri dan riwayat pencairan dari Bendahara.</p>
                </div>
            </div>
            
            <!-- 🌟 UI KOTAK FILTER BULAN & KANTIN 🌟 -->
            <div class="p-3 rounded-3" style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2);">
                <form method="GET" action="<?= \yii\helpers\Url::to(['dashboard']) ?>" class="m-0">
                    <input type="hidden" name="r" value="riwayat-uang-saku/dashboard">
                    <div class="d-flex flex-wrap gap-2 align-items-end">
                        <?php if (!$isKasir && !empty($semuaKantin)): ?>
                            <div>
                                <label class="mb-1 fw-bold text-warning small d-block"><i class="fas fa-store me-1"></i> Kantin:</label>
                                <select name="kantin_id" class="form-select form-select-sm fw-bold border-0" style="min-width: 130px;" onchange="this.form.submit()">
                                    <?php foreach ($semuaKantin as $k): ?>
                                        <option value="<?= $k->id ?>" <?= ($kantinModel && $kantinModel->id == $k->id) ? 'selected' : '' ?>><?= Html::encode($k->nama_kantin) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div>
                            <label class="mb-1 fw-bold text-warning small d-block"><i class="far fa-calendar-alt me-1"></i> Bulan:</label>
                            <input type="month" name="bulan" value="<?= Html::encode($bulanFilter) ?>" class="form-control form-control-sm fw-bold text-dark border-0" style="width: auto;">
                        </div>
                        <div>
                            <button type="submit" class="btn btn-sm btn-warning fw-bold text-dark shadow-sm px-3"><i class="fas fa-search me-1"></i> Filter</button>
                            <?php if(!empty($bulanFilter) || (!empty($selectedKantinId) && !$isKasir)): ?>
                                <a href="<?= \yii\helpers\Url::to(['dashboard']) ?>" class="btn btn-sm btn-outline-light fw-bold shadow-sm" title="Reset Filter"><i class="fas fa-times"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
        </div>
    </div>

    <!-- TAMPILAN INDIKATOR PERIODE -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="fw-bold text-secondary m-0">
            <i class="fas fa-clock text-success me-1"></i> Menampilkan Data: <span class="badge bg-light text-dark border px-3 py-2 ms-1" style="font-size: 0.85rem;"><?= $strBulan ?></span>
        </h6>
    </div>

    <!-- ========================================== -->
    <!-- 🌟 KARTU STATISTIK KEUANGAN KANTIN 🌟      -->
    <!-- ========================================== -->
    <div class="row g-3 g-md-4 mb-4">
        <!-- 1. Total Omzet Kotor -->
        <div class="col-md-4">
            <div class="card text-white shadow-sm border-0 h-100" style="background: linear-gradient(135deg, #022c19 0%, #064e3b 50%, #047857 100%); border-radius: 16px; border-bottom: 3px solid #f59e0b;">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="me-3">
                        <div class="bg-white text-success d-flex align-items-center justify-content-center shadow-sm" style="width: 54px; height: 54px; border-radius: 50%; font-size: 22px;"><i class="fas fa-wallet"></i></div>
                    </div>
                    <div>
                        <p class="fw-bold mb-1 text-white-50 text-uppercase" style="font-size: 0.78rem; letter-spacing: 0.05em;">Omzet / Pendapatan</p>
                        <h4 class="fw-bold text-white m-0">Rp <?= number_format($totalOmzet, 0, ',', '.') ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Sudah Dicairkan -->
        <div class="col-md-4">
            <div class="card text-white shadow-sm border-0 h-100" style="background: linear-gradient(135deg, #047857 0%, #059669 100%); border-radius: 16px;">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="me-3">
                        <div class="bg-white text-success d-flex align-items-center justify-content-center shadow-sm" style="width: 54px; height: 54px; border-radius: 50%; font-size: 22px;"><i class="fas fa-hand-holding-usd"></i></div>
                    </div>
                    <div>
                        <p class="fw-bold mb-1 text-white-50 text-uppercase" style="font-size: 0.78rem; letter-spacing: 0.05em;">Sudah Cair / Diterima</p>
                        <h4 class="fw-bold text-white m-0">Rp <?= number_format($sudahDicairkan, 0, ',', '.') ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Sisa Belum Dibayar -->
        <div class="col-md-4">
            <div class="card text-white shadow-sm border-0 h-100" style="background: linear-gradient(135deg, #b91c1c 0%, #dc2626 100%); border-radius: 16px;">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="me-3">
                        <div class="bg-white text-danger d-flex align-items-center justify-content-center shadow-sm" style="width: 54px; height: 54px; border-radius: 50%; font-size: 22px;"><i class="fas fa-piggy-bank"></i></div>
                    </div>
                    <div>
                        <p class="fw-bold mb-1 text-white-50 text-uppercase" style="font-size: 0.78rem; letter-spacing: 0.05em;">Sisa Saldo di Bendahara</p>
                        <h4 class="fw-bold text-white m-0">Rp <?= number_format($belumDibayar, 0, ',', '.') ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 🌟 TABEL RIWAYAT PENCAIRAN BENDAHARA 🌟    -->
    <!-- ========================================== -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark m-0">
                <i class="fas fa-history text-success me-2"></i> Detail Pencairan Dana (<?= $strBulan ?>)
            </h6>
            <?= Html::a('<i class="fas fa-cash-register me-1"></i> Ke Mesin Kasir', ['create'], ['class' => 'btn btn-sm btn-success rounded-pill px-3 fw-bold shadow-sm']) ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle m-0">
                    <thead class="bg-light text-secondary fw-bold text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.5px;">
                        <tr>
                            <th class="text-center py-3 ps-4" width="6%">No</th>
                            <th class="py-3" width="22%">Tanggal Cair</th>
                            <th class="py-3 text-end" width="24%">Nominal Diterima</th>
                            <th class="py-3 text-center" width="16%">Status</th>
                            <th class="py-3 pe-4" width="32%">Catatan Bendahara</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Menarik histori pencairan sesuai filter bulan (PostgreSQL-safe date range)
                        $queryTabelCair = (new \yii\db\Query())
                            ->from('distribusi_dana')
                            ->where(['or', 
                                ['kategori_unit' => $namaUnitKantin], 
                                ['kategori_unit' => $usernameKantin],
                                ['ilike', 'kategori_unit', $namaUnitKantin]
                            ]);
                        if ($bulanDateStart !== null && $bulanDateNextStart !== null) {
                            $queryTabelCair->andWhere(['>=', 'tanggal', $bulanDateStart])
                                ->andWhere(['<', 'tanggal', $bulanDateNextStart]);
                        }
                        $riwayatCairFiltered = $queryTabelCair->orderBy(['created_at' => SORT_DESC])->all();
                        ?>
                        
                        <?php if (empty($riwayatCairFiltered)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    <i class="fas fa-box-open fa-3x mb-3" style="opacity: 0.2;"></i><br>
                                    Belum ada data pencairan untuk periode ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no=1; foreach($riwayatCairFiltered as $rc): ?>
                            <tr style="border-bottom: 1px solid #f1f3f5;">
                                <td class="text-center font-weight-bold text-muted"><?= $no++ ?></td>
                                <td>
                                    <span class="font-weight-bold text-dark"><i class="far fa-calendar-alt text-primary mr-1"></i> <?= date('d M Y', strtotime($rc['tanggal'] ?? $rc['created_at'])) ?></span><br>
                                    <small class="text-muted"><i class="far fa-clock mr-1"></i> <?= date('H:i', strtotime($rc['created_at'])) ?> WIB</small>
                                </td>
                                <td class="text-right">
                                    <h5 class="font-weight-bold text-success m-0">+ Rp <?= number_format($rc['nominal'], 0, ',', '.') ?></h5>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-success px-3 py-2 rounded-pill shadow-sm" style="font-size: 0.8rem;"><i class="fas fa-check-circle mr-1"></i> CAIR</span>
                                </td>
                                <td>
                                    <span class="text-secondary font-weight-bold"><?= Html::encode($rc['keterangan'] ?? '-') ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<style>
    .custom-table tbody tr {
        transition: all 0.2s ease-in-out;
        border-bottom: 1px solid #f1f3f5;
    }
    .custom-table tbody tr:hover {
        background-color: #f8f9fc !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 6px rgba(0,0,0,0.04);
        z-index: 2;
        position: relative;
    }
</style>