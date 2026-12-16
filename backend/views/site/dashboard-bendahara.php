<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */

$this->title = 'Dashboard Keuangan';

// =========================================================================
// 🌟 1. DETEKSI ROLE & HAK AKSES PINTAR (FAIL-CLOSED & DINAMIS SEMUA UNIT)
// =========================================================================
$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user->role ?? '')));

$isSuperAdmin     = ($user instanceof \common\models\User)
    ? $user->isSuperAdmin()
    : in_array($role, ['1', 'admin', 'superadmin'], true);
$isBendaharaPusat = ($user instanceof \common\models\User)
    ? $user->isBendaharaPusat()
    : in_array($role, ['bendahara_pusat', 'bendahara'], true);
$isPusat          = ($isSuperAdmin || $isBendaharaPusat);
$isBendaharaUnit  = ($user instanceof \common\models\User)
    ? ($user->isBendaharaUnit() || $user->isUnitAdmin())
    : ((strpos($role, 'bendahara_') === 0 || strpos($role, 'admin_') === 0) && !$isBendaharaPusat);

$pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();

// Helper normalisasi kategori_unit yang konsisten untuk SEMUA unit (MTs, MA, Madin, PAUD, MI, Kuliah, dst.)
// Menggunakan word-boundary agar "MADRASAH" tidak pernah salah cocok ke "MA"!
$resolveUnitMeta = static function (\common\models\UnitPendidikan $u) use ($pesantrenUnitId): array {
    $nama = trim((string)$u->nama_unit);
    $upper = strtoupper($nama);
    $isPesantren = ((int)$u->id === $pesantrenUnitId)
        || strpos($upper, 'MADIN') !== false
        || strpos($upper, 'DINIYAH') !== false
        || strpos($upper, 'PONDOK') !== false
        || strpos($upper, 'PESANTREN') !== false;

    if ($isPesantren) {
        return [
            'id' => (int)$u->id,
            'key' => 'Madin',
            'label' => 'PONDOK / MADIN',
            'is_pesantren' => true,
            'aliases' => array_values(array_unique(['Madin', $nama])),
        ];
    }
    if (preg_match('/\bMTS\b/i', $nama)) {
        return [
            'id' => (int)$u->id,
            'key' => 'MTs',
            'label' => strtoupper($nama),
            'is_pesantren' => false,
            'aliases' => array_values(array_unique(['MTs', $nama])),
        ];
    }
    if (preg_match('/\bMA\b/i', $nama)) {
        return [
            'id' => (int)$u->id,
            'key' => 'MA',
            'label' => strtoupper($nama),
            'is_pesantren' => false,
            'aliases' => array_values(array_unique(['MA', $nama])),
        ];
    }
    return [
        'id' => (int)$u->id,
        'key' => $nama,
        'label' => strtoupper($nama),
        'is_pesantren' => false,
        'aliases' => [$nama],
    ];
};

// Kondisi PostgreSQL-safe (ILIKE + COALESCE metode_pembayaran agar NULL tidak terbuang)
$condIsTopUp = [
    'or',
    ['ilike', 'tagihan.jenis_tagihan', 'top'],
    ['ilike', 'tagihan.jenis_tagihan', 'saku'],
    ['ilike', 'tagihan.jenis_tagihan', 'saldo'],
    ['ilike', 'tagihan.jenis_tagihan', 'deposit'],
];
$condNotTopUp = [
    'and',
    ['not ilike', 'tagihan.jenis_tagihan', 'top'],
    ['not ilike', 'tagihan.jenis_tagihan', 'saku'],
    ['not ilike', 'tagihan.jenis_tagihan', 'saldo'],
    ['not ilike', 'tagihan.jenis_tagihan', 'deposit'],
];
$condTunai = new \yii\db\Expression("COALESCE(pembayaran.metode_pembayaran, '') ILIKE '%tunai%'");
$condBank  = new \yii\db\Expression("COALESCE(pembayaran.metode_pembayaran, '') NOT ILIKE '%tunai%'");

$condMadinOwn = [
    'and',
    $condNotTopUp,
    [
        'or',
        ['santri.unit_id' => $pesantrenUnitId],
        ['ilike', 'tagihan.jenis_tagihan', 'madin'],
        ['ilike', 'tagihan.jenis_tagihan', 'pondok'],
        ['ilike', 'tagihan.jenis_tagihan', 'pesantren'],
        ['ilike', 'tagihan.jenis_tagihan', 'diniyah'],
        ['ilike', 'tagihan.jenis_tagihan', 'asrama'],
    ],
];
$condNotMadinOrTopUp = [
    'and',
    $condNotTopUp,
    ['not ilike', 'tagihan.jenis_tagihan', 'madin'],
    ['not ilike', 'tagihan.jenis_tagihan', 'pondok'],
    ['not ilike', 'tagihan.jenis_tagihan', 'pesantren'],
    ['not ilike', 'tagihan.jenis_tagihan', 'diniyah'],
    ['not ilike', 'tagihan.jenis_tagihan', 'asrama'],
];

$unitId = ($user instanceof \common\models\User) ? (int)$user->getMappedUnitId() : (int)preg_replace('/[^0-9]/', '', $role);
$namaUnitDashboard = 'Pusat (Global)';
$unitFilterAliases = [];
$isBendaharaMadin = false;

// =========================================================================
// 🌟 2. AMBIL DATA TAGIHAN & PEMBAYARAN (DIPISAH TUNAI VS BANK, EXCLUDE TOP-UP DARI PENDAPATAN YAYASAN)
// =========================================================================
$queryTagihan = \common\models\Tagihan::find()->joinWith('santri')->andWhere($condNotTopUp);
$queryPembayaran = \common\models\Pembayaran::find()
    ->joinWith(['tagihan.santri'])
    ->where(['pembayaran.status_transaksi' => 'Success'])
    ->andWhere($condNotTopUp);

$qEksternal = (new \yii\db\Query())->from('pemasukan_eksternal');
$qDistribusi = (new \yii\db\Query())->from('distribusi_dana');
$qPengeluaran = (new \yii\db\Query())->from('pengeluaran_kas');

// Filter Data Khusus Unit Jika Bukan Pusat (FAIL-CLOSED!)
if (!$isPusat) {
    $unitMapped = false;

    if ($isBendaharaUnit) {
        $unitData = ($unitId > 0) ? \common\models\UnitPendidikan::findOne($unitId) : null;
        if (
            $unitId === $pesantrenUnitId
            || strpos($role, 'madin') !== false
            || strpos($role, 'pondok') !== false
            || ($unitData && $resolveUnitMeta($unitData)['is_pesantren'])
        ) {
            $isBendaharaMadin = true;
            $namaUnitDashboard = 'Pondok / Madin';
            $unitFilterAliases = array_values(array_unique(array_filter(['Madin', $unitData ? $unitData->nama_unit : null])));
            $unitMapped = true;
        } elseif ($unitData) {
            $meta = $resolveUnitMeta($unitData);
            $namaUnitDashboard = $meta['label'];
            $unitFilterAliases = $meta['aliases'];
            $unitMapped = true;
        }
    }

    if (!$unitMapped || empty($unitFilterAliases)) {
        // FAIL-CLOSED: Unit tidak terpetakan -> blokir seluruh data (jangan pernah tampilkan global!)
        $namaUnitDashboard = 'Unit Tidak Terpetakan';
        $queryTagihan->andWhere('0=1');
        $queryPembayaran->andWhere('0=1');
        $qEksternal->andWhere('0=1');
        $qDistribusi->andWhere('0=1');
        $qPengeluaran->andWhere('0=1');
    } else {
        if ($isBendaharaMadin) {
            $queryTagihan->andWhere($condMadinOwn);
            $queryPembayaran->andWhere($condMadinOwn);
        } else {
            $queryTagihan->andWhere(['santri.unit_id' => $unitId])->andWhere($condNotMadinOrTopUp);
            $queryPembayaran->andWhere(['santri.unit_id' => $unitId])->andWhere($condNotMadinOrTopUp);
        }

        $qEksternal->andWhere(['kategori_unit' => $unitFilterAliases]);
        $qDistribusi->andWhere(['kategori_unit' => $unitFilterAliases]);
        $qPengeluaran->andWhere(['kategori_unit' => $unitFilterAliases]);
    }
}

// 🌟 THE GRAND ACCOUNTING EQUATION (HANYA DIJALANKAN UNTUK PUSAT / SUPERADMIN!) 🌟
// Dana Amanah (Top-Up Uang Saku Santri) dipisahkan dari Harta Bersih Yayasan!
$totalAsetBersih = 0.0;
$uangDiRekeningPusat = 0.0;
$uangDiSeluruhLaci = 0.0;
$danaAmanahSaldo = 0.0;
$totalTopUpMasuk = 0.0;

if ($isPusat) {
    $qGlobalBank = (float)(\common\models\Pembayaran::find()
        ->joinWith(['tagihan'])
        ->where(['pembayaran.status_transaksi' => 'Success'])
        ->andWhere($condNotTopUp)
        ->andWhere($condBank)
        ->sum('pembayaran.nominal_bayar') ?: 0);

    $qGlobalTunai = (float)(\common\models\Pembayaran::find()
        ->joinWith(['tagihan'])
        ->where(['pembayaran.status_transaksi' => 'Success'])
        ->andWhere($condNotTopUp)
        ->andWhere($condTunai)
        ->sum('pembayaran.nominal_bayar') ?: 0);

    $qGlobalEksternal = (float)((new \yii\db\Query())->from('pemasukan_eksternal')->sum('nominal') ?: 0);
    $qGlobalPengeluaran = (float)((new \yii\db\Query())->from('pengeluaran_kas')->sum('nominal') ?: 0);

    // Pisahkan distribusi unit pendidikan vs pencairan e-money kantin (yang bersumber dari Dana Amanah)
    $kantinNames = \common\models\Kantin::find()->select('nama_kantin')->column();
    $qDisNonKantin = (new \yii\db\Query())->from('distribusi_dana')
        ->where(['not ilike', 'kategori_unit', 'kantin']);
    if (!empty($kantinNames)) {
        $qDisNonKantin->andWhere(['not in', 'kategori_unit', $kantinNames]);
    }
    $qGlobalDistribusiUnit = (float)($qDisNonKantin->sum('nominal') ?: 0);

    $totalAsetBersih = ($qGlobalBank + $qGlobalTunai + $qGlobalEksternal) - $qGlobalPengeluaran;

    $qOutPusat = (float)((new \yii\db\Query())->from('pengeluaran_kas')->where(['kategori_unit' => 'Yayasan / Pusat'])->sum('nominal') ?: 0);
    $uangDiRekeningPusat = $qGlobalBank - $qGlobalDistribusiUnit - $qOutPusat;

    $qOutSeluruhUnit = $qGlobalPengeluaran - $qOutPusat;
    $uangDiSeluruhLaci = ($qGlobalTunai + $qGlobalEksternal + $qGlobalDistribusiUnit) - $qOutSeluruhUnit;

    // Dana Amanah (Liabilitas Uang Saku Santri - BUKAN bagian dari Kekayaan Bersih Yayasan)
    $danaAmanahSaldo = (float)((new \yii\db\Query())->from('santri')->where(['>', 'saldo_uang_saku', 0])->sum('saldo_uang_saku') ?: 0);
    $totalTopUpMasuk = (float)(\common\models\Pembayaran::find()
        ->joinWith(['tagihan'])
        ->where(['pembayaran.status_transaksi' => 'Success'])
        ->andWhere($condIsTopUp)
        ->sum('pembayaran.nominal_bayar') ?: 0);
}

// 2. DATA SPESIFIK UNIT (Sesuai yg Login) — termasuk pembayaran Cicilan & sisa tunggakan Cicilan
$kasTunai = (float)((clone $queryPembayaran)->andWhere($condTunai)->sum('pembayaran.nominal_bayar') ?: 0);
$kasBank  = (float)((clone $queryPembayaran)->andWhere($condBank)->sum('pembayaran.nominal_bayar') ?: 0);

// Pendapatan Internal Real = seluruh pembayaran Success (mencakup Lunas + angsuran Cicilan)
$totalLunas = $kasTunai + $kasBank;

// Tunggakan Real = Belum Bayar + sisa belum terbayar dari tagihan Cicilan (1 query SQL)
$paidSub = (new \yii\db\Query())
    ->select([
        'tagihan_id',
        'total_paid' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN status_transaksi = 'Success' THEN nominal_bayar ELSE 0 END), 0)"),
    ])
    ->from('pembayaran')
    ->groupBy('tagihan_id');

$unpaidBase = (clone $queryTagihan)
    ->andWhere(['!=', 'tagihan.status_tagihan', 'Lunas'])
    ->select(['tagihan.id', 'tagihan.nominal'])
    ->distinct();

$totalBelum = (float)((new \yii\db\Query())
    ->from(['t' => $unpaidBase])
    ->leftJoin(['p' => $paidSub], 'p.tagihan_id = t.id')
    ->select(new \yii\db\Expression('COALESCE(SUM(GREATEST(0, t.nominal - COALESCE(p.total_paid, 0))), 0)'))
    ->scalar() ?: 0);

$jumlahTagihan = (int)(clone $queryTagihan)->count();

$totalEksternal = (float)($qEksternal->sum('nominal') ?: 0);
$totalDistribusi = (float)($qDistribusi->sum('nominal') ?: 0);
$totalPengeluaran = (float)($qPengeluaran->sum('nominal') ?: 0);

// Hak Pusat = MURNI Uang Transfer Aplikasi - Distribusi
$sisaHakPusat = $kasBank - $totalDistribusi;

// Laci Fisik = Kasir Tunai + BOS/Eksternal + Distribusi dari Pusat - Beli ATK/Gaji
$saldoFisikLaci = ($kasTunai + $totalEksternal + $totalDistribusi) - $totalPengeluaran;
$warnaLaci = $saldoFisikLaci < 0 ? 'text-danger' : 'text-success';

$totalUangAkhirUnit = $sisaHakPusat + $saldoFisikLaci;

$transaksiTerakhir = (clone $queryTagihan)
    ->with(['santri'])
    ->andWhere(['in', 'tagihan.status_tagihan', ['Lunas', 'Cicilan']])
    ->orderBy(['tagihan.id' => SORT_DESC])
    ->limit(5)
    ->all();

// =========================================================================
// 🌟 3. KALKULASI REKAP PER UNIT (KHUSUS PUSAT - DINAMIS SEMUA UNIT)
// =========================================================================
$rekapPerUnit = [];
if ($isPusat) {
    $semuaUnit = \common\models\UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
    foreach ($semuaUnit as $u) {
        $meta = $resolveUnitMeta($u);
        $qUnitPembayaran = \common\models\Pembayaran::find()
            ->joinWith(['tagihan.santri'])
            ->where(['pembayaran.status_transaksi' => 'Success'])
            ->andWhere($condNotTopUp);

        if ($meta['is_pesantren']) {
            $qUnitPembayaran->andWhere($condMadinOwn);
        } else {
            $qUnitPembayaran->andWhere(['santri.unit_id' => $meta['id']])->andWhere($condNotMadinOrTopUp);
        }

        $uBank  = (float)((clone $qUnitPembayaran)->andWhere($condBank)->sum('pembayaran.nominal_bayar') ?: 0);
        $uTunai = (float)((clone $qUnitPembayaran)->andWhere($condTunai)->sum('pembayaran.nominal_bayar') ?: 0);

        $uEks = (float)((new \yii\db\Query())->from('pemasukan_eksternal')->where(['kategori_unit' => $meta['aliases']])->sum('nominal') ?: 0);
        $uDis = (float)((new \yii\db\Query())->from('distribusi_dana')->where(['kategori_unit' => $meta['aliases']])->sum('nominal') ?: 0);
        $uOut = (float)((new \yii\db\Query())->from('pengeluaran_kas')->where(['kategori_unit' => $meta['aliases']])->sum('nominal') ?: 0);

        $rekapPerUnit[] = [
            'nama' => $meta['label'],
            'tunai' => $uTunai,
            'bank' => $uBank,
            'eks' => $uEks,
            'dis' => $uDis,
            'out' => $uOut,
            'sisa_pusat' => $uBank - $uDis,
            'sisa_laci' => ($uTunai + $uEks + $uDis) - $uOut,
        ];
    }
}
?>

<style>
    .small-box { border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: transform 0.3s ease; }
    .small-box:hover { transform: translateY(-5px); }
    .icon > i { font-size: 60px !important; opacity: 0.3; }
    .quick-btn { border-radius: 10px; font-weight: bold; padding: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
    .unit-card:hover { box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; transform: translateY(-3px); transition: all 0.3s ease; }
    .breakdown-kas { background: rgba(0,0,0,0.15); padding: 8px 12px; border-radius: 8px; font-size: 13px; margin-top: 10px; }
</style>

<div class="site-index">

    <!-- 🌟 BANNER RUANG BENDAHARA 🌟 -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%, #053b20 100%); border-radius: 18px; border-bottom: 3px solid #f59e0b; color: #ffffff;">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge mb-2 px-3 py-1" style="background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.4); color: #fbbf24; font-size: 0.75rem; letter-spacing: 0.05em; text-transform: uppercase;">
                    <i class="fas fa-wallet me-1"></i> Keuangan & Pembukuan
                </span>
                <h2 class="fw-bold text-white mb-1"><i class="fas fa-hand-holding-usd text-warning me-2"></i> Ruang Kerja Bendahara</h2>
                <p class="text-white-50 mb-0" style="font-size: 1rem;">Ringkasan Finansial Terpadu: <b class="text-white"><?= Html::encode($namaUnitDashboard) ?></b></p>
            </div>
            <div class="text-end d-none d-md-block">
                <h5 class="fw-bold text-white mb-0"><?= date('d F Y') ?></h5>
                <small class="text-white-50"><i class="fas fa-shield-alt text-warning me-1"></i> Pembukuan Resmi</small>
            </div>
        </div>
    </div>

    <?php if ($isPusat): ?>
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border-top: 4px solid #059669;">
            <div class="card-body p-4">
                <h5 class="fw-bold text-success text-center mb-4"><i class="fas fa-globe me-2"></i> POSISI KEKAYAAN BERSIH YAYASAN (GLOBAL)</h5>
                <div class="row g-3 align-items-center">
                    <div class="col-md-5">
                        <div class="bg-light p-3 rounded-3 h-100 border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-secondary">📍 Di Rekening Bank (Aplikasi)</span>
                                <span class="fw-bold text-primary" style="font-size: 1.15rem;">Rp <?= number_format($uangDiRekeningPusat, 0, ',', '.') ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-secondary">📍 Di Laci Fisik (Seluruh Unit)</span>
                                <span class="fw-bold text-success" style="font-size: 1.15rem;">Rp <?= number_format($uangDiSeluruhLaci, 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 text-center text-muted fw-bold py-2"><i class="fas fa-equals fa-2x opacity-50"></i></div>
                    <div class="col-md-5">
                        <div class="text-white p-3 rounded-3 h-100 shadow-sm d-flex flex-column justify-content-center text-center" style="background: linear-gradient(135deg, #047857 0%, #059669 100%);">
                            <span class="text-uppercase fw-bold text-white-50" style="letter-spacing: 0.05em; font-size: 12px;">TOTAL KAS BERSIH YAYASAN (TANPA DANA AMANAH)</span>
                            <h2 class="fw-bold text-white mb-0 mt-1">Rp <?= number_format($totalAsetBersih, 0, ',', '.') ?></h2>
                        </div>
                    </div>
                </div>
                <div class="mt-3 p-3 rounded-3 border d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="background: #fffbeb; border-color: #fde68a !important;">
                    <div>
                        <span class="badge bg-warning text-dark fw-bold me-2"><i class="fas fa-shield-alt me-1"></i> DANA AMANAH (TERPISAH)</span>
                        <span class="fw-bold text-dark">Titipan Saldo Uang Saku Santri Aktif</span>
                        <small class="text-muted d-block">Bukan kekayaan yayasan (hak belanja kantin / tarik tunai santri). Total Top-Up tercatat: Rp <?= number_format($totalTopUpMasuk, 0, ',', '.') ?></small>
                    </div>
                    <h4 class="fw-bold text-warning mb-0 mt-2 mt-md-0" style="color: #b45309 !important;">Rp <?= number_format($danaAmanahSaldo, 0, ',', '.') ?></h4>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border-top: 4px solid #0ea5e9;">
            <div class="card-body p-4">
                <h5 class="fw-bold text-info text-center mb-4"><i class="fas fa-building me-2"></i> TOTAL KAS BERSIH MILIK UNIT <?= Html::encode(strtoupper($namaUnitDashboard)) ?></h5>
                <div class="row g-3 align-items-center">
                    <div class="col-md-5">
                        <div class="bg-light p-3 rounded-3 h-100 border">
                            <div class="d-flex justify-content-between align-items-center mb-2" title="Murni dari Wali Santri yang transfer via aplikasi (Belum dicairkan)">
                                <span class="fw-bold text-secondary">📍 Hak Saldo Belum Turun (Di Pusat)</span>
                                <span class="fw-bold text-primary" style="font-size: 1.15rem;">Rp <?= number_format($sisaHakPusat, 0, ',', '.') ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center" title="Uang fisik di laci saat ini (Termasuk dana BOS & Kasir Tunai)">
                                <span class="fw-bold text-secondary">📍 Saldo Fisik di Brankas/Laci</span>
                                <span class="fw-bold <?= $warnaLaci ?>" style="font-size: 1.15rem;">Rp <?= number_format($saldoFisikLaci, 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 text-center text-muted fw-bold py-2"><i class="fas fa-equals fa-2x opacity-50"></i></div>
                    <div class="col-md-5">
                        <div class="text-white p-3 rounded-3 h-100 shadow-sm d-flex flex-column justify-content-center text-center" style="background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);">
                            <span class="text-uppercase fw-bold text-white-50" style="letter-spacing: 0.05em; font-size: 12px;">UANG AKHIR MILIK UNIT INI</span>
                            <h2 class="fw-bold text-white mb-0 mt-1">Rp <?= number_format($totalUangAkhirUnit, 0, ',', '.') ?></h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ======================================================================= -->
    <!-- 🌟 KARTU STATISTIK KEUANGAN (4 KOLOM) -->
    <!-- ======================================================================= -->
    <div class="row g-3 g-md-4 mb-4">
        
        <!-- 🌟 BOX 1 🌟 -->
        <div class="col-xl-3 col-md-6">
            <div class="small-box bg-success shadow-sm h-100 mb-0" style="border-radius: 16px;">
                <div class="inner p-3 pb-2">
                    <h4 class="fw-bold"><sup style="font-size: 16px">Rp</sup> <?= number_format($totalLunas, 0, ',', '.') ?></h4>
                    <p class="fw-bold mb-0 text-sm">Pendapatan Internal</p>
                    <div class="breakdown-kas mt-2">
                        <div class="d-flex justify-content-between mb-1" title="Kasir Manual + Pencairan dari Pusat">
                            <span><i class="fas fa-cash-register me-1"></i> Fisik Tunai:</span>
                            <span class="fw-bold text-white"><?= number_format($kasTunai + $totalDistribusi, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between" title="Uang Transfer Apps yang belum dicairkan">
                            <span><i class="fas fa-university me-1"></i> Sisa Bank:</span>
                            <span class="fw-bold text-white"><?= number_format($kasBank - $totalDistribusi, 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="icon"><i class="fas fa-wallet"></i></div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="small-box bg-primary shadow-sm h-100 mb-0" style="border-radius: 16px;">
                <div class="inner p-3">
                    <h4 class="fw-bold"><sup style="font-size: 16px">Rp</sup> <?= number_format($totalEksternal, 0, ',', '.') ?></h4>
                    <p class="fw-bold mb-0 text-sm">Dana Eksternal (BOS)</p>
                    <div class="mt-2 text-xs fw-bold" style="opacity: 0.9;"><i class="fas fa-info-circle me-1"></i> Masuk Laci Unit</div>
                </div>
                <div class="icon"><i class="fas fa-donate"></i></div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="small-box bg-danger shadow-sm h-100 mb-0" style="border-radius: 16px;">
                <div class="inner p-3">
                    <h4 class="fw-bold"><sup style="font-size: 16px">- Rp</sup> <?= number_format($totalPengeluaran, 0, ',', '.') ?></h4>
                    <p class="fw-bold mb-0 text-sm">Pengeluaran (Ops)</p>
                    <div class="mt-2 text-xs fw-bold" style="opacity: 0.9;"><i class="fas fa-arrow-down me-1"></i> Beban Operasional</div>
                </div>
                <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="small-box bg-warning shadow-sm h-100 mb-0" style="border-radius: 16px;">
                <div class="inner p-3 text-dark">
                    <h4 class="fw-bold"><sup style="font-size: 16px">Rp</sup> <?= number_format($totalBelum, 0, ',', '.') ?></h4>
                    <p class="fw-bold mb-0 text-sm">Tunggakan Santri</p>
                    <div class="mt-2 text-xs fw-bold text-dark opacity-75"><i class="fas fa-clock me-1"></i> Piutang SPP</div>
                </div>
                <div class="icon"><i class="fas fa-exclamation-triangle text-dark opacity-50"></i></div>
            </div>
        </div>
    </div>

    <?php if ($saldoFisikLaci < 0 && !$isSuperAdmin && !$isBendaharaPusat): ?>
        <div class="alert alert-danger shadow-sm fw-bold mb-4" style="border-radius: 14px; font-size: 1rem;">
            <i class="fas fa-exclamation-triangle me-2"></i> PERINGATAN KASBON / DEFISIT LACI! <br>
            <small class="fw-normal mt-1 d-block">Sistem mendeteksi Saldo Laci Unit Anda minus (-). Pastikan Anda tidak lupa mencatat dana masuk dari Pusat.</small>
        </div>
    <?php endif; ?>

    <!-- ======================================================================= -->
    <!-- 🌟 HIGHLIGHT KAS AKHIR (LACI VS BANK) -->
    <!-- ======================================================================= -->
    <div class="row g-3 g-md-4 mb-4">
        <div class="col-md-6">
            <?php if ($isBendaharaPusat || $isSuperAdmin): ?>
                <div class="shadow-sm p-4 d-flex justify-content-between align-items-center h-100" style="border-radius: 16px; background-color: #1e293b; border-left: 6px solid #059669;">
                    <div>
                        <h6 class="fw-bold mb-1 text-white"><i class="fas fa-university text-success me-2"></i> Rekening Mengendap Pusat</h6>
                        <small style="color: #94a3b8; font-size: 13px;">Transfer Aplikasi — Belum didistribusikan ke Unit</small>
                    </div>
                    <h4 class="fw-bold text-white m-0">Rp <?= number_format($uangDiRekeningPusat, 0, ',', '.') ?></h4>
                </div>
            <?php else: ?>
                <div class="shadow-sm p-4 d-flex justify-content-between align-items-center h-100 bg-white border" style="border-radius: 16px; border-left: 6px solid #059669 !important;">
                    <div>
                        <h6 class="fw-bold mb-1 text-dark"><i class="fas fa-university text-success me-2"></i> Hak Saldo Belum Turun (Di Pusat)</h6>
                        <small class="text-secondary fw-bold">Transfer Apps Internal — Menunggu Distribusi Pusat</small>
                    </div>
                    <h4 class="fw-bold text-success m-0">Rp <?= number_format($sisaHakPusat, 0, ',', '.') ?></h4>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-6">
            <div class="shadow-sm p-4 h-100 bg-white border" style="border-radius: 16px; border-left: 6px solid <?= $saldoFisikLaci < 0 ? '#dc3545' : '#059669' ?> !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-cash-register <?= $saldoFisikLaci < 0 ? 'text-danger' : 'text-success' ?> me-2"></i> Saldo Fisik Laci (Kas Tersedia)</h6>
                    <h4 class="fw-bold <?= $warnaLaci ?> m-0">Rp <?= number_format($saldoFisikLaci, 0, ',', '.') ?></h4>
                </div>
                <small class="text-secondary fw-bold">(Kasir Tunai + Distribusi Pusat + Eksternal) - Pengeluaran</small>
            </div>
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- 🌟 KARTU REKAPITULASI KHUSUS BENDAHARA PUSAT -->
    <!-- ======================================================================= -->
    <?php if ($isBendaharaPusat || $isSuperAdmin): ?>
    <div class="mt-4 mb-4">
        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
            <i class="fas fa-sitemap text-success me-2"></i> Arus Kas Real Per Unit Pendidikan
        </h5>
        <div class="row g-3 g-md-4">
            <?php foreach ($rekapPerUnit as $ru): ?>
            <div class="col-md-4">
                <div class="card unit-card shadow-sm border-0 h-100" style="border-radius: 16px; border-top: 4px solid #059669 !important;">
                    <div class="card-body py-3 px-4">
                        <h6 class="fw-bold text-dark mb-3 text-center border-bottom pb-2"><i class="fas fa-school text-success me-1"></i> <?= Html::encode($ru['nama']) ?></h6>
                        
                        <!-- LACI FISIK -->
                        <div class="bg-light p-2 rounded-3 mb-3 border">
                            <div class="text-center fw-bold text-secondary mb-2" style="font-size: 11px;">--- SALDO FISIK DI LACI UNIT ---</div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-secondary" style="font-size: 12px;">+ Masuk SPP Tunai</span>
                                <span class="text-success fw-bold" style="font-size: 12px;"><?= number_format($ru['tunai'], 0, ',', '.') ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-secondary" style="font-size: 12px;">+ BOS / Eksternal</span>
                                <span class="text-success fw-bold" style="font-size: 12px;"><?= number_format($ru['eks'], 0, ',', '.') ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-secondary" style="font-size: 12px;">+ Kiriman dari Pusat</span>
                                <span class="text-success fw-bold" style="font-size: 12px;"><?= number_format($ru['dis'], 0, ',', '.') ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-secondary" style="font-size: 12px;">- Pengeluaran (Gaji/Ops)</span>
                                <span class="text-danger fw-bold" style="font-size: 12px;">- <?= number_format($ru['out'], 0, ',', '.') ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-dark fw-bold" style="font-size: 12px;">SISA UANG LACI:</span>
                                <span class="<?= $ru['sisa_laci'] < 0 ? 'text-danger' : 'text-success' ?> fw-bold" style="font-size: 14px;">Rp <?= number_format($ru['sisa_laci'], 0, ',', '.') ?></span>
                            </div>
                        </div>

                        <!-- BANK PUSAT -->
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-secondary" style="font-size: 12px;">SPP Bank (Milik Unit)</span>
                            <span class="text-primary fw-bold" style="font-size: 12px;"><?= number_format($ru['bank'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-secondary" style="font-size: 12px;">- Telah Dikirim (Distribusi)</span>
                            <span class="text-danger fw-bold" style="font-size: 12px;">- <?= number_format($ru['dis'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                            <span class="text-dark fw-bold" style="font-size: 12px;">HAK SALDO TERTUNDA:</span>
                            <span class="text-primary fw-bold" style="font-size: 14px;">Rp <?= number_format($ru['sisa_pusat'], 0, ',', '.') ?></span>
                        </div>

                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- AREA BAWAH: SHORTCUT & RIWAYAT TERAKHIR -->
    <div class="row g-3 g-md-4 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; overflow: hidden;">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="card-title fw-bold text-dark m-0"><i class="fas fa-history text-success me-2"></i> 5 Penerimaan Internal Terakhir</h6>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Tanggal</th>
                                <th>Nama Santri</th>
                                <th>Jenis Tagihan</th>
                                <th class="text-end pe-4">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($transaksiTerakhir)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted fst-italic">Belum ada transaksi pembayaran.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($transaksiTerakhir as $trx): 
                                    $tgl = isset($trx->created_at) ? (is_numeric($trx->created_at) ? date('d M Y', $trx->created_at) : date('d M Y', strtotime($trx->created_at))) : '-';
                                ?>
                                    <tr>
                                        <td class="align-middle text-muted fw-bold ps-4"><?= $tgl ?></td>
                                        <td class="align-middle fw-bold text-dark"><?= $trx->santri ? Html::encode(strtoupper($trx->santri->nama_lengkap)) : 'DATA TERHAPUS' ?></td>
                                        <td class="align-middle text-secondary"><?= Html::encode($trx->jenis_tagihan) ?></td>
                                        <td class="align-middle text-end text-success fw-bold pe-4">Rp <?= number_format($trx->nominal, 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="card-title fw-bold text-dark m-0"><i class="fas fa-bolt text-warning me-2"></i> Akses Cepat</h6>
                </div>
                <div class="card-body p-4 d-flex flex-column gap-3">
                    <a href="<?= Url::to(['pembayaran/create']) ?>" class="btn btn-light border w-100 quick-btn text-start shadow-sm" style="border-radius: 14px; padding: 14px 16px;">
                        <div class="d-flex align-items-center">
                            <div class="bg-success text-white rounded-circle d-flex justify-content-center align-items-center me-3 shadow-sm" style="width: 42px; height: 42px;"><i class="fas fa-cash-register"></i></div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 15px;">Mesin Kasir SPP</div>
                                <small class="text-muted">Catat bayaran santri</small>
                            </div>
                        </div>
                    </a>
                    <a href="<?= Url::to(['pengeluaran/create']) ?>" class="btn btn-light border w-100 quick-btn text-start shadow-sm" style="border-radius: 14px; padding: 14px 16px;">
                        <div class="d-flex align-items-center">
                            <div class="bg-danger text-white rounded-circle d-flex justify-content-center align-items-center me-3 shadow-sm" style="width: 42px; height: 42px;"><i class="fas fa-hand-holding-usd"></i></div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 15px;">Catat Pengeluaran</div>
                                <small class="text-muted">Gaji Guru & Operasional</small>
                            </div>
                        </div>
                    </a>
                    <a href="<?= Url::to(['pemasukan-eksternal/create']) ?>" class="btn btn-light border w-100 quick-btn text-start shadow-sm" style="border-radius: 14px; padding: 14px 16px;">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center me-3 shadow-sm" style="width: 42px; height: 42px;"><i class="fas fa-donate"></i></div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 15px;">Input Dana BOS</div>
                                <small class="text-muted">Dana eksternal / Donatur</small>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>