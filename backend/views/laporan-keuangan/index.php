<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Laporan Keuangan';
$this->params['breadcrumbs'][] = $this->title;

// ========================================================
// DETEKSI PAKET LANGGANAN SAAS (SEKOLAH / PESANTREN / YAYASAN)
// ========================================================
$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);
$hasKantin = $tenantManager ? $tenantManager->hasFeature('kantin') : true;

// =======================================================
// 🌟 KALKULASI GLOBAL DINAMIS (SEMUA UNIT PENDIDIKAN — TANPA DANA AMANAH TOP-UP) 🌟
// =======================================================
$unitReports = $unitReports ?? [];
$visibleUnits = [];
foreach ($unitReports as $uKey => $uData) {
    if ($isPesantrenOnly && empty($uData['is_pesantren'])) {
        continue;
    }
    if ($isSekolahOnly && !empty($uData['is_pesantren'])) {
        continue;
    }
    $visibleUnits[$uKey] = $uData;
}

$globalTunai = 0.0;
$globalBank = 0.0;
$globalPengeluaran = (float)($outPusat ?? 0);
$totalEksternal = (float)($eksPusat ?? 0);
$totalDistribusiUnits = (float)($keluarLainnya ?? 0);

foreach ($visibleUnits as $uData) {
    $globalTunai += (float)($uData['tunai'] ?? 0);
    $globalBank += (float)($uData['bank'] ?? 0);
    $globalPengeluaran += (float)($uData['out'] ?? 0);
    $totalEksternal += (float)($uData['eks'] ?? 0);
    $totalDistribusiUnits += (float)($uData['keluar'] ?? 0);
}

$grandTotalMasuk = $globalBank + $globalTunai + $totalEksternal;
// Kekayaan Bersih Yayasan MURNI (tidak termasuk Dana Amanah Top-Up Uang Saku Santri)
$kekayaanBersihYayasan = $grandTotalMasuk - $globalPengeluaran;
$saldoBankReal = $globalBank - $totalDistribusiUnits - (float)($outPusat ?? 0);
?>

<div class="laporan-keuangan-index">

    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger shadow border-0 p-3 mb-4" style="border-radius: 12px; font-size: 1.1rem;">
            <i class="fas fa-times-circle mr-2 fa-lg"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('warning')): ?>
        <div class="alert alert-warning shadow border-0 p-3 mb-4" style="border-radius: 12px; font-size: 1rem;">
            <i class="fas fa-exclamation-triangle mr-2 fa-lg"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('warning')) ?>
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success shadow border-0 p-3 mb-4" style="border-radius: 12px; font-size: 1.1rem;">
            <i class="fas fa-check-circle mr-2 fa-lg"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('success')) ?>
        </div>
    <?php endif; ?>

    <?php
        $presetBulanIniStart  = date('Y-m-01');
        $presetBulanIniEnd    = date('Y-m-t');
        $presetBulanLaluStart = date('Y-m-01', strtotime('first day of last month'));
        $presetBulanLaluEnd   = date('Y-m-t', strtotime('last day of last month'));
        $presetTahunIniStart  = date('Y-01-01');
        $presetTahunIniEnd    = date('Y-12-31');
    ?>

    <!-- ======================================================= -->
    <!-- 🌟 KOTAK PENCARIAN RENTANG TANGGAL 🌟                 -->
    <!-- ======================================================= -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 bg-white p-3 shadow-sm" style="border-radius: 12px;">
        
        <div class="d-flex flex-column mb-3 mb-md-0">
            <?= Html::beginForm(['index'], 'get', ['class' => 'form-inline d-flex align-items-center flex-wrap']) ?>
                <label class="mr-2 font-weight-bold text-secondary" style="font-size: 13px;"><i class="far fa-calendar-alt mr-1"></i> Dari Tgl:</label>
                <input type="date" name="start_date" value="<?= Html::encode($startDate) ?>" class="form-control form-control-sm mr-3 shadow-sm" required style="width: 155px; border-radius: 6px;">
                
                <label class="mr-2 font-weight-bold text-secondary" style="font-size: 13px;"><i class="far fa-calendar-check mr-1"></i> Sampai Tgl:</label>
                <input type="date" name="end_date" value="<?= Html::encode($endDate) ?>" class="form-control form-control-sm mr-3 shadow-sm" required style="width: 155px; border-radius: 6px;">
                
                <button type="submit" class="btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-4"><i class="fas fa-filter mr-1"></i> Terapkan Filter</button>
                <a href="<?= Url::to(['index']) ?>" class="btn btn-light btn-sm border shadow-sm rounded-pill px-3 ml-2 text-muted"><i class="fas fa-sync-alt mr-1"></i> Reset</a>
            <?= Html::endForm() ?>

            <div class="d-flex align-items-center flex-wrap gap-1 mt-2">
                <span class="text-muted small mr-1"><i class="fas fa-bolt text-warning mr-1"></i>Cepat:</span>
                <a href="<?= Url::to(['index', 'start_date' => $presetBulanIniStart, 'end_date' => $presetBulanIniEnd]) ?>" class="btn btn-outline-secondary btn-xs py-0 px-2 rounded-pill <?= ($startDate === $presetBulanIniStart && $endDate === $presetBulanIniEnd) ? 'active' : '' ?>" style="font-size: 12px;">Bulan Ini</a>
                <a href="<?= Url::to(['index', 'start_date' => $presetBulanLaluStart, 'end_date' => $presetBulanLaluEnd]) ?>" class="btn btn-outline-secondary btn-xs py-0 px-2 rounded-pill <?= ($startDate === $presetBulanLaluStart && $endDate === $presetBulanLaluEnd) ? 'active' : '' ?>" style="font-size: 12px;">Bulan Lalu</a>
                <a href="<?= Url::to(['index', 'start_date' => $presetTahunIniStart, 'end_date' => $presetTahunIniEnd]) ?>" class="btn btn-outline-secondary btn-xs py-0 px-2 rounded-pill <?= ($startDate === $presetTahunIniStart && $endDate === $presetTahunIniEnd) ? 'active' : '' ?>" style="font-size: 12px;">Tahun Ini</a>
            </div>
        </div>
        
        <div class="d-flex mt-3 mt-md-0">
            <a href="<?= Url::to(['export', 'start_date' => $startDate, 'end_date' => $endDate]) ?>" class="btn btn-success btn-sm font-weight-bold shadow rounded-pill px-3 mr-2">
                <i class="fas fa-file-excel mr-1"></i> EKSPOR EXCEL
            </a>

            <!-- Tombol Distribusi cuma nongol kalau Pusat -->
            <?php if ($isPusat): ?>
            <button class="btn btn-danger btn-sm font-weight-bold shadow rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTarikDana">
                <i class="fas fa-hand-holding-usd mr-1"></i> DISTRIBUSIKAN DANA
            </button>
            <?php endif; ?>
        </div>

    </div>

    <!-- ======================================================= -->
    <!-- 🌟 KEKAYAAN BERSIH YAYASAN (HANYA MUNCUL JIKA PUSAT) 🌟 -->
    <!-- ======================================================= -->
    <?php if ($isPusat): ?>
        <h4 class="font-weight-bold text-dark mb-3 mt-4"><i class="fas fa-globe text-primary mr-2"></i> Status Harta Bersih Yayasan (Global Net Asset)</h4>
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card bg-white border-left-info shadow-sm h-100 py-2" style="border-radius: 12px; border-left-width: 5px !important;">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Pendapatan Internal (SPP)</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($globalBank + $globalTunai, 0, ',', '.') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-white border-left-primary shadow-sm h-100 py-2" style="border-radius: 12px; border-left-width: 5px !important;">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Dana Eksternal (BOS/Donasi)</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($totalEksternal, 0, ',', '.') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-white border-left-danger shadow-sm h-100 py-2" style="border-radius: 12px; border-left-width: 5px !important;">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Total Pengeluaran (Global)</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">- Rp <?= number_format($globalPengeluaran, 0, ',', '.') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-success text-white shadow-lg h-100 py-2" style="border-radius: 12px;">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-white-50 text-uppercase mb-1">HARTA KAS BERSIH YAYASAN</div>
                        <div class="h4 mb-0 font-weight-bold text-white">Rp <?= number_format($kekayaanBersihYayasan, 0, ',', '.') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="shadow-sm mb-4 d-flex justify-content-between align-items-center p-4" style="border-radius: 12px; background-color: #2c3e50; border-left: 6px solid #3498db;">
            <div>
                <h5 class="font-weight-bold mb-1 text-white"><i class="fas fa-university text-info mr-2"></i> Saldo Real Mengendap di Bank Pusat</h5>
                <small style="color: #cbd5e1; font-size: 13px;">Hanya bersumber dari Uang SPP via Transfer/Midtrans - Telah Distribusi - Pengeluaran Pusat</small>
            </div>
            <h3 class="font-weight-bold text-white m-0" style="letter-spacing: 1px;">Rp <?= number_format($saldoBankReal, 0, ',', '.') ?></h3>
        </div>

        <h4 class="font-weight-bold text-dark mb-3 mt-5"><i class="fas fa-sitemap text-secondary mr-2"></i> Laporan Kas Real (Fisik Laci & Hak Bank)</h4>
    <?php else: ?>
        <!-- HEADER KHUSUS JIKA UNIT YANG LOGIN -->
        <h4 class="font-weight-bold text-info mb-3 mt-2"><i class="fas fa-building mr-2"></i> Laporan Keuangan Bulanan: Unit <?= strtoupper($unitAktif) ?></h4>
    <?php endif; ?>

    <!-- ======================================================= -->
    <!-- 3. RINCIAN KAS REAL PER UNIT PENDIDIKAN                 -->
    <!-- ======================================================= -->
    <div class="row">
        <?php 
        $renderKartuUnit = function($namaUnit, $masukBank, $masukTunai, $masukEks, $keluar, $pengeluaranOps, $icon, $warna) {
            
            $sisaBank = $masukBank - $keluar; 
            $kasTersedia = $masukTunai + $masukEks + $keluar;
            $sisaFisikLaci = $kasTersedia - $pengeluaranOps;
            $warnaSisaLaci = $sisaFisikLaci < 0 ? 'text-danger' : 'text-success';
            
            // Kontras tinggi untuk teks judul (warning diubah ke deep amber)
            $headerColorStyle = ($warna === 'warning') ? "style='color: #b45309;'" : "";
            $headerClass = ($warna === 'warning') ? "" : "text-$warna";

            return "
            <div class='col-lg-6 mb-4'>
                <div class='card shadow-sm border-0 h-100' style='border-radius: 16px; overflow: hidden;'>
                    <div class='card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center'>
                        <h5 class='font-weight-bold $headerClass m-0' $headerColorStyle><i class='fas $icon mr-2'></i> Laporan $namaUnit</h5>
                    </div>
                    <div class='card-body'>
                        <!-- URUSAN BANK PUSAT -->
                        <div class='bg-light p-3 rounded mb-3 border'>
                            <div class='d-flex justify-content-between text-secondary font-weight-bold small'>
                                <span>+ SPP Santri (Via Bank/Midtrans):</span>
                                <span>Rp " . number_format($masukBank, 0, ',', '.') . "</span>
                            </div>
                            <div class='d-flex justify-content-between text-danger font-weight-bold small mb-2'>
                                <span>- Dicairkan (Distribusi Pusat):</span>
                                <span>- Rp " . number_format($keluar, 0, ',', '.') . "</span>
                            </div>
                            <div class='d-flex justify-content-between text-dark font-weight-bold mt-2 pt-2' style='border-top:1px solid #ccc;'>
                                <span>SISA HAK SALDO DI PUSAT:</span>
                                <span>Rp " . number_format($sisaBank, 0, ',', '.') . "</span>
                            </div>
                        </div>

                        <!-- URUSAN KAS FISIK (LACI UNIT) -->
                        <h6 class='font-weight-bold text-dark border-bottom pb-2 mt-4'><i class='fas fa-cash-register text-success mr-1'></i> Arus Kas Fisik (Brankas Unit)</h6>
                        <div class='d-flex justify-content-between mb-1 font-weight-bold small text-muted'>
                            <span>+ Masuk dari Kasir Tunai:</span>
                            <span class='text-success'>Rp " . number_format($masukTunai, 0, ',', '.') . "</span>
                        </div>
                        <div class='d-flex justify-content-between mb-1 font-weight-bold small text-muted'>
                            <span>+ Dana BOS / Eksternal:</span>
                            <span class='text-success'>Rp " . number_format($masukEks, 0, ',', '.') . "</span>
                        </div>
                        <div class='d-flex justify-content-between mb-1 font-weight-bold small text-muted'>
                            <span>+ Distribusi dari Pusat:</span>
                            <span class='text-success'>Rp " . number_format($keluar, 0, ',', '.') . "</span>
                        </div>
                        <div class='d-flex justify-content-between mb-3 font-weight-bold small text-muted'>
                            <span>- Pengeluaran Unit (Gaji/Ops):</span>
                            <span class='text-danger'>- Rp " . number_format($pengeluaranOps, 0, ',', '.') . "</span>
                        </div>
                        
                        <div class='d-flex justify-content-between align-items-center pt-3 mt-2' style='border-top: 2px dashed #ccc;'>
                            <span class='text-dark font-weight-bold text-uppercase' style='font-size:13px;'>SISA FISIK DI LACI:</span>
                            <h4 class='font-weight-bold $warnaSisaLaci mb-0'>Rp " . number_format($sisaFisikLaci, 0, ',', '.') . "</h4>
                        </div>
                    </div>
                </div>
            </div>";
        };
        
        // 🌟 LOGIKA PINTAR PENAMPILAN KARTU DINAMIS UNTUK SEMUA UNIT PENDIDIKAN 🌟
        $palette = [
            ['icon' => 'fa-school', 'warna' => 'success'],
            ['icon' => 'fa-graduation-cap', 'warna' => 'info'],
            ['icon' => 'fa-mosque', 'warna' => 'warning'],
            ['icon' => 'fa-child', 'warna' => 'primary'],
            ['icon' => 'fa-book-open', 'warna' => 'success'],
            ['icon' => 'fa-university', 'warna' => 'info'],
        ];
        $uIdx = 0;
        foreach ($visibleUnits as $uKey => $uData) {
            if (!$isPusat && $unitAktif !== $uKey) {
                continue;
            }
            $styleItem = !empty($uData['is_pesantren'])
                ? ['icon' => 'fa-mosque', 'warna' => 'warning']
                : $palette[$uIdx % count($palette)];
            echo $renderKartuUnit(
                Html::encode((string)$uData['label']),
                (float)($uData['bank'] ?? 0),
                (float)($uData['tunai'] ?? 0),
                (float)($uData['eks'] ?? 0),
                (float)($uData['keluar'] ?? 0),
                (float)($uData['out'] ?? 0),
                $styleItem['icon'],
                $styleItem['warna']
            );
            $uIdx++;
        }
        
        // Render Kantin (HANYA TAMPIL UNTUK PUSAT JIKA MEMILIKI FITUR KANTIN)
        if ($isPusat && $hasKantin) {
            $renderKartuKantin = function($namaUnit, $masukBank, $keluar, $sisa, $icon) {
                $namaEsc = Html::encode($namaUnit);
                return "
                <div class='col-lg-6 mb-4'>
                    <div class='card shadow-sm border-0 h-100' style='border-radius: 16px; overflow: hidden; border-left: 5px solid #0f766e !important;'>
                        <div class='card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center'>
                            <h5 class='font-weight-bold m-0' style='color: #0f766e;'><i class='fas $icon mr-2'></i> Rekap $namaEsc</h5>
                            <span class='badge badge-success px-2 py-1 font-weight-bold'><i class='fas fa-store mr-1'></i> Kantin E-Money</span>
                        </div>
                        <div class='card-body'>
                            <div class='d-flex justify-content-between mb-1 text-secondary font-weight-bold small'>
                                <span><i class='fas fa-shopping-basket text-info mr-1'></i> Total Belanja Santri (Omzet):</span>
                                <span class='text-primary font-weight-bold'>Rp " . number_format($masukBank, 0, ',', '.') . "</span>
                            </div>
                            <div class='d-flex justify-content-between mb-3 text-danger font-weight-bold small pb-3' style='border-bottom: 1px dashed #ddd;'>
                                <span><i class='fas fa-hand-holding-usd mr-1'></i> Telah Dicairkan Pusat:</span>
                                <span>- Rp " . number_format($keluar, 0, ',', '.') . "</span>
                            </div>
                            <div class='d-flex justify-content-between align-items-center pt-1'>
                                <span class='text-dark font-weight-bold text-uppercase small'>SISA HAK SALDO DI PUSAT:</span>
                                <h4 class='font-weight-bold text-dark mb-0' style='color: #0f766e !important;'>Rp " . number_format($sisa, 0, ',', '.') . "</h4>
                            </div>
                        </div>
                    </div>
                </div>";
            };

            if (!empty($daftarKantinData)) {
                $icons = ['fa-store-alt', 'fa-store', 'fa-shopping-basket', 'fa-cash-register'];
                $i = 0;
                foreach ($daftarKantinData as $kData) {
                    $ico = $icons[$i % count($icons)];
                    echo $renderKartuKantin($kData['nama'], $kData['masuk'], $kData['keluar'], $kData['sisa'], $ico);
                    $i++;
                }
            }
            
            // KARTU KHUSUS UANG TITIPAN SANTRI (E-MONEY)
            echo "
            <div class='col-12'>
                <div class='card text-white shadow-sm border-0 mt-2 mb-5' style='border-radius: 16px; background: linear-gradient(135deg, #1e293b 0%, #334155 100%); border-left: 6px solid #f59e0b !important;'>
                    <div class='card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center'>
                        <div class='mb-3 mb-md-0'>
                            <div class='d-flex align-items-center mb-1'>
                                <span class='badge badge-warning text-dark font-weight-bold mr-2 px-2 py-1'><i class='fas fa-shield-alt mr-1'></i> DANA AMANAH (TERPISAH DARI ASET YAYASAN)</span>
                                <h5 class='font-weight-bold mb-0 text-white'><i class='fas fa-wallet mr-2 text-warning'></i> Titipan Saldo Santri (Belum Dijajankan)</h5>
                            </div>
                            <p class='mb-0' style='color: #cbd5e1; font-size: 0.95rem;'>Uang ini tersimpan aman di rekening Yayasan, <b>JANGAN DICAIRKAN KE UNIT</b> karena merupakan hak santri. Total Top-Up periode ini: <b>Rp " . number_format($totalTopUp ?? 0, 0, ',', '.') . "</b> | Saldo Aktif Semua Santri: <b>Rp " . number_format($danaAmanahAktif ?? 0, 0, ',', '.') . "</b>.</p>
                        </div>
                        <div class='text-md-right'>
                            <h2 class='font-weight-bold mb-0 text-white' style='letter-spacing: 0.5px;'>Rp " . number_format($titipanSantri ?? 0, 0, ',', '.') . "</h2>
                        </div>
                    </div>
                </div>
            </div>";
        }
        ?>
    </div>

</div>

<!-- ======================================================= -->
<!-- 5. MODAL POP-UP FORM PENARIKAN / DISTRIBUSI DANA        -->
<!-- (HANYA BISA DIAKSES PUSAT)                              -->
<!-- ======================================================= -->
<?php if ($isPusat): ?>
<div class="modal fade" id="modalTarikDana" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            
            <div class="modal-header bg-danger text-white" style="border-radius: 16px 16px 0 0;">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-hand-holding-usd mr-2"></i> Form Distribusi Dana</h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <?= Html::beginForm(['tarik-dana'], 'post') ?>
            
            <input type="hidden" name="start_date_filter" value="<?= Html::encode($startDate) ?>">
            <input type="hidden" name="end_date_filter" value="<?= Html::encode($endDate) ?>">
            
            <div class="modal-body p-4">
                <div class="alert alert-warning small font-weight-bold text-dark border-0 mb-4" style="border-radius: 8px;">
                    <i class="fas fa-info-circle mr-1"></i> Uang yang dicatat di sini akan langsung mengurangi "Sisa Hak Saldo di Pusat" pada unit tujuan (Murni diambil dari saldo Transfer SPP).
                </div>
                <div class="form-group mb-4">
                    <label class="font-weight-bold text-secondary">Serahkan Dana Kepada Unit:</label>
                    <select name="kategori_unit" class="form-control form-control-lg" required>
                        <option value="">-- Pilih Unit Tujuan --</option>
                        <optgroup label="Unit Pendidikan & Pesantren">
                            <?php foreach ($visibleUnits as $uKey => $uData): ?>
                                <option value="<?= Html::encode($uKey) ?>"><?= Html::encode($uData['label']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php if ($hasKantin && !empty($daftarKantinData)): ?>
                        <optgroup label="Pencairan E-Money Kantin">
                            <?php foreach ($daftarKantinData as $kData): ?>
                                <option value="<?= Html::encode($kData['nama']) ?>"><?= Html::encode($kData['nama']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group mb-4">
                    <label class="font-weight-bold text-secondary">Nominal Pencairan (Rp):</label>
                    <input type="number" name="nominal" class="form-control form-control-lg font-weight-bold text-danger text-center" style="font-size: 1.5rem;" placeholder="0" min="1000" required>
                </div>
                <div class="form-group mb-4">
                    <label class="font-weight-bold text-secondary">Keterangan / Catatan:</label>
                    <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Diserahkan ke Kepala Sekolah untuk Biaya Operasional Bulan Juli" required></textarea>
                </div>
                <button type="submit" class="btn btn-danger btn-block btn-lg font-weight-bold rounded-pill shadow-sm mt-2">
                    <i class="fas fa-check-circle mr-1"></i> SIMPAN PENGELUARAN
                </button>
            </div>
            <?= Html::endForm() ?>
            
        </div>
    </div>
</div>
<?php endif; ?>