<?php
use yii\helpers\Html;
use common\components\SecurityHelper;

$unitReports = $unitReports ?? [];
$globalBank = 0.0;
$globalTunai = 0.0;
$globalEks = (float)($eksPusat ?? 0);
$globalOut = (float)($outPusat ?? 0);
$totalDistribusiUnit = (float)($keluarLainnya ?? 0);

foreach ($unitReports as $uData) {
    $globalBank += (float)($uData['bank'] ?? 0);
    $globalTunai += (float)($uData['tunai'] ?? 0);
    $globalEks += (float)($uData['eks'] ?? 0);
    $globalOut += (float)($uData['out'] ?? 0);
    $totalDistribusiUnit += (float)($uData['keluar'] ?? 0);
}

$outPusatVal = (float)($outPusat ?? 0);
// Kekayaan Bersih Yayasan MURNI (tidak termasuk Dana Amanah Top-Up Uang Saku Santri)
$kekayaanBersih = ($globalBank + $globalTunai + $globalEks) - $globalOut;
$saldoBankReal = $globalBank - $totalDistribusiUnit - $outPusatVal;
?>

<style>
    table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }
    th, td { border: 1px solid #000; padding: 6px; text-align: left; }
    th { background-color: #f2f2f2; font-weight: bold; }
    .text-right { text-align: right; }
    .font-bold { font-weight: bold; }
    .bg-title { background-color: #2c3e50; color: white; font-weight: bold; text-align: center; }
    .bg-sub { background-color: #e2e8f0; }
    .text-danger { color: #dc3545; }
    .text-success { color: #28a745; }
    .text-primary { color: #007bff; }
</style>

<h3><?= $isPusat ? 'Buku Besar Laporan Keuangan (ERP SYSTEM)' : 'Laporan Keuangan Bulanan - Unit ' . Html::encode(strtoupper($unitAktif)) ?></h3>
<h5>Periode Laporan: <?= date('d M Y', strtotime($startDate)) ?> s.d <?= date('d M Y', strtotime($endDate)) ?></h5>
<p>Dicetak Pada: <?= date('d-m-Y H:i') ?> WIB</p>

<br>

<?php if ($isPusat): ?>
<!-- 1. TABEL HARTA BERSIH YAYASAN (HANYA MUNCUL UNTUK PUSAT — TERPISAH DARI DANA AMANAH) -->
<table>
    <thead>
        <tr>
            <th colspan="2" class="bg-title">STATUS HARTA BERSIH YAYASAN (GLOBAL — TANPA DANA AMANAH)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="font-bold">Total Masuk Internal (SPP &amp; Tagihan Pendidikan)</td>
            <td class="text-right font-bold text-primary">Rp <?= number_format($globalBank + $globalTunai, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td class="font-bold">Total Masuk Eksternal (Dana BOS/Donasi)</td>
            <td class="text-right font-bold text-primary">Rp <?= number_format($globalEks, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td class="font-bold">Total Seluruh Pengeluaran (Gaji &amp; Ops)</td>
            <td class="text-right font-bold text-danger">- Rp <?= number_format($globalOut, 0, ',', '.') ?></td>
        </tr>
        <tr style="background-color: #d4edda;">
            <td class="font-bold text-success" style="font-size: 16px;">TOTAL KAS BERSIH YAYASAN</td>
            <td class="text-right font-bold text-success" style="font-size: 16px;">Rp <?= number_format($kekayaanBersih, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="2" class="bg-sub font-bold text-center">POSISI UANG YAYASAN SAAT INI</td>
        </tr>
        <tr>
            <td>1. Mengendap di Rekening Pusat (Transfer Bank - Distribusi Unit - Pengeluaran Pusat)</td>
            <td class="text-right font-bold">Rp <?= number_format($saldoBankReal, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td>2. Mengendap di Laci Fisik Unit (Tunai + BOS + Cairan Pusat - Pengeluaran Unit)</td>
            <td class="text-right font-bold">Rp <?= number_format(($globalTunai + $globalEks + $totalDistribusiUnit) - ($globalOut - $outPusatVal), 0, ',', '.') ?></td>
        </tr>
        <tr style="background-color: #fff3cd;">
            <td class="font-bold">DANA AMANAH (TERPISAH): Titipan Saldo Uang Saku Santri (Periode / Aktif)</td>
            <td class="text-right font-bold">Rp <?= number_format($titipanSantri ?? 0, 0, ',', '.') ?> (Saldo Aktif: Rp <?= number_format($danaAmanahAktif ?? 0, 0, ',', '.') ?>)</td>
        </tr>
    </tbody>
</table>
<br><br>
<?php endif; ?>

<!-- 2. TABEL RINCIAN PER UNIT (DINAMIS SEMUA UNIT PENDIDIKAN) -->
<table>
    <thead>
        <tr>
            <th class="bg-title" rowspan="2" style="vertical-align: middle;">Unit Pendidikan</th>
            <th class="bg-title" colspan="2">Hak Saldo Pusat</th>
            <th class="bg-title" colspan="4">Arus Kas Fisik Laci (Brankas Unit)</th>
        </tr>
        <tr>
            <th class="bg-sub text-center">Transfer Masuk</th>
            <th class="bg-sub text-center">Sisa Hak Belum Turun</th>
            <th class="bg-sub text-center">Kasir Tunai &amp; BOS</th>
            <th class="bg-sub text-center">Cairan dr Pusat</th>
            <th class="bg-sub text-center">Pengeluaran</th>
            <th class="bg-sub text-center">SISA LACI</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $renderBarisExcel = function($nama, $incB, $incT, $eks, $kel, $out) {
            $sisaBank = $incB - $kel;
            $sisaLaci = ($incT + $eks + $kel) - $out;
            $namaEsc = Html::encode(SecurityHelper::sanitizeExcelCell((string)$nama));
            return "
            <tr>
                <td class='font-bold'>{$namaEsc}</td>
                <td class='text-right'>".number_format($incB,0,',','.')."</td>
                <td class='text-right font-bold text-primary'>".number_format($sisaBank,0,',','.')."</td>
                <td class='text-right'>".number_format($incT + $eks,0,',','.')."</td>
                <td class='text-right'>".number_format($kel,0,',','.')."</td>
                <td class='text-right text-danger'>".number_format($out,0,',','.')."</td>
                <td class='text-right font-bold ".($sisaLaci < 0 ? 'text-danger' : 'text-success')."'>".number_format($sisaLaci,0,',','.')."</td>
            </tr>";
        };
        
        // 🌟 LOGIKA PINTAR PENAMPILAN BARIS EXCEL DINAMIS UNTUK SEMUA UNIT 🌟
        foreach ($unitReports as $uKey => $uData) {
            if ($isPusat || $unitAktif === $uKey) {
                echo $renderBarisExcel(
                    $uData['label'],
                    (float)($uData['bank'] ?? 0),
                    (float)($uData['tunai'] ?? 0),
                    (float)($uData['eks'] ?? 0),
                    (float)($uData['keluar'] ?? 0),
                    (float)($uData['out'] ?? 0)
                );
            }
        }
        
        // Kantin cuma muncul kalau Pusat yang download
        if ($isPusat && !empty($daftarKantinData)) {
            foreach ($daftarKantinData as $kData) {
                echo $renderBarisExcel($kData['nama'] . ' (E-Money)', (float)$kData['masuk'], 0, 0, (float)$kData['keluar'], 0);
            }
        }
        ?>
    </tbody>
</table>

<br><br>
<!-- 🌟 KUNCI GEMBOK UDAH DIBUKA DI SINI! SEMUA BISA LIHAT RINCIAN LAMPIRAN 🌟 -->
<h3 style="background-color: #2c3e50; color: white; padding: 5px;">--- LAMPIRAN RINCIAN DETAIL TRANSAKSI ---</h3>

<!-- 3. TABEL DETAIL PENDAPATAN -->
<br>
<h4>A. RINCIAN PENDAPATAN INTERNAL (TAGIHAN LUNAS)</h4>
<table>
    <thead>
        <tr>
            <th class="bg-sub">Jenis Pemasukan / Tagihan</th>
            <th class="bg-sub text-right">Total Nominal Masuk</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $totalIn = 0;
        if(empty($dataTagihanDetail)) {
            echo "<tr><td colspan='2' class='text-center'>Belum ada transaksi pembayaran masuk.</td></tr>";
        } else {
            foreach ($dataTagihanDetail as $jenis => $total): 
                $totalIn += $total;
            ?>
                <tr>
                    <td><?= Html::encode($jenis) ?></td>
                    <td class="text-right">Rp <?= number_format($total, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; 
        } ?>
        <tr>
            <td class="font-bold text-right">TOTAL PENDAPATAN:</td>
            <td class="font-bold text-right text-primary">Rp <?= number_format($totalIn, 0, ',', '.') ?></td>
        </tr>
    </tbody>
</table>

<!-- 4. TABEL DETAIL PENGELUARAN -->
<br><br>
<h4>B. RINCIAN PENGELUARAN (GAJI & OPERASIONAL)</h4>
<table>
    <thead>
        <tr>
            <th class="bg-sub">Kategori Pengeluaran</th>
            <th class="bg-sub text-right">Total Nominal Keluar</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $totalOutDetail = 0;
        if(empty($dataPengeluaranDetail)) {
            echo "<tr><td colspan='2' class='text-center'>Belum ada catatan pengeluaran.</td></tr>";
        } else {
            foreach ($dataPengeluaranDetail as $jenis => $total): 
                $totalOutDetail += $total;
            ?>
                <tr>
                    <td><?= Html::encode($jenis) ?></td>
                    <td class="text-right">Rp <?= number_format($total, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; 
        } ?>
        <tr>
            <td class="font-bold text-right">TOTAL PENGELUARAN:</td>
            <td class="font-bold text-right text-danger">Rp <?= number_format($totalOutDetail, 0, ',', '.') ?></td>
        </tr>
    </tbody>
</table>

<!-- 5. TABEL DETAIL TUNGGAKAN -->
<br><br>
<h4>C. RINCIAN PIUTANG / TUNGGAKAN SANTRI (BELUM LUNAS)</h4>
<p><i>*Catatan: Tunggakan ini adalah total akumulasi seluruh tagihan aktif yang belum dibayar santri hingga saat ini.</i></p>
<table>
    <thead>
        <tr>
            <th class="bg-sub">Jenis Tagihan Tertunggak</th>
            <th class="bg-sub text-right">Total Kekurangan (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $totalTunggakanDetail = 0;
        if(empty($dataTunggakanDetail)) {
            echo "<tr><td colspan='2' class='text-center font-bold text-success'>Luar biasa! Tidak ada tunggakan santri.</td></tr>";
        } else {
            foreach ($dataTunggakanDetail as $jenis => $total): 
                $totalTunggakanDetail += $total;
            ?>
                <tr>
                    <td><?= Html::encode($jenis) ?></td>
                    <td class="text-right">Rp <?= number_format($total, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; 
        } ?>
        <tr>
            <td class="font-bold text-right">TOTAL KEKURANGAN YAYASAN:</td>
            <td class="font-bold text-right text-warning" style="color: #d39e00;">Rp <?= number_format($totalTunggakanDetail, 0, ',', '.') ?></td>
        </tr>
    </tbody>
</table>