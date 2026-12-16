<?php
/**
 * Template Export Excel untuk Rekapitulasi Absensi GPS Guru
 * Format: HTML Table yang kompatibel dengan Microsoft Excel / LibreOffice Calc / Google Sheets
 */
$totalSemuaHadir = 0;
$totalSemuaIzin = 0;
$totalSemuaSakit = 0;
$totalSemuaAlpa = 0;
$totalSemuaRekam = 0;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Absensi GPS Guru - <?= htmlspecialchars($namaBulan . ' ' . $tahun) ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            color: #333333;
        }
        .header-title {
            font-size: 16pt;
            font-weight: bold;
            color: #064e3b;
            text-align: center;
        }
        .header-sub {
            font-size: 12pt;
            font-weight: bold;
            color: #047857;
            text-align: center;
        }
        .header-meta {
            font-size: 10pt;
            color: #4b5563;
            text-align: center;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 15px;
        }
        th {
            background-color: #064e3b;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #047857;
            padding: 8px 6px;
        }
        td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            vertical-align: middle;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .bg-light { background-color: #f9fafb; }
        .bg-total { background-color: #e6f4ea; font-weight: bold; }
        .badge-success { background-color: #d1fae5; color: #065f46; font-weight: bold; }
        .badge-info { background-color: #e0f2fe; color: #0369a1; font-weight: bold; }
        .badge-warning { background-color: #fef3c7; color: #92400e; font-weight: bold; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; font-weight: bold; }
        .signature-table {
            margin-top: 30px;
            border: none;
        }
        .signature-table td {
            border: none;
            padding: 10px;
        }
    </style>
</head>
<body>

    <table>
        <tr>
            <td colspan="11" class="header-title">PONDOK PESANTREN DARUL HIKMAH</td>
        </tr>
        <tr>
            <td colspan="11" class="header-sub">LAPORAN REKAPITULASI KEHADIRAN ABSENSI GPS TENAGA PENDIDIK</td>
        </tr>
        <tr>
            <td colspan="11" class="header-meta">
                Periode: <b><?= htmlspecialchars($namaBulan . ' ' . $tahun) ?></b> &nbsp;|&nbsp; 
                Unit Pendidikan: <b><?= htmlspecialchars($namaUnitSelected) ?></b> &nbsp;|&nbsp; 
                Dicetak: <?= date('d/m/Y H:i') ?> WIB
            </td>
        </tr>
        <tr>
            <td colspan="11" style="height: 10px; border: none;"></td>
        </tr>
    </table>

    <table border="1">
        <thead>
            <tr>
                <th width="40" style="background-color: #064e3b; color: #ffffff;">No</th>
                <th width="120" style="background-color: #064e3b; color: #ffffff;">NIP</th>
                <th width="250" style="background-color: #064e3b; color: #ffffff;">Nama Lengkap Guru</th>
                <th width="180" style="background-color: #064e3b; color: #ffffff;">Unit Pendidikan</th>
                <th width="90" style="background-color: #047857; color: #ffffff;">Hadir (Hari)</th>
                <th width="80" style="background-color: #0284c7; color: #ffffff;">Izin (Hari)</th>
                <th width="80" style="background-color: #d97706; color: #ffffff;">Sakit (Hari)</th>
                <th width="80" style="background-color: #dc2626; color: #ffffff;">Alpa (Hari)</th>
                <th width="90" style="background-color: #4b5563; color: #ffffff;">Total Rekam</th>
                <th width="110" style="background-color: #064e3b; color: #ffffff;">Kehadiran (%)</th>
                <th width="140" style="background-color: #064e3b; color: #ffffff;">Status Disiplin</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($dataRekap)): ?>
                <tr>
                    <td colspan="11" class="text-center" style="padding: 20px; color: #6b7280;">Tidak ada data rekapitulasi guru untuk periode dan filter ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($dataRekap as $idx => $row): ?>
                    <?php
                        $hadir = (int)($row['total_hadir'] ?? 0);
                        $izin = (int)($row['total_izin'] ?? 0);
                        $sakit = (int)($row['total_sakit'] ?? 0);
                        $alpa = (int)($row['total_alpa'] ?? 0);
                        $total = $hadir + $izin + $sakit + $alpa;
                        $pct = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

                        $totalSemuaHadir += $hadir;
                        $totalSemuaIzin += $izin;
                        $totalSemuaSakit += $sakit;
                        $totalSemuaAlpa += $alpa;
                        $totalSemuaRekam += $total;

                        if ($total == 0) {
                            $statusLabel = 'Belum Ada Data';
                        } elseif ($pct >= 90) {
                            $statusLabel = 'Sangat Baik';
                        } elseif ($pct >= 75) {
                            $statusLabel = 'Baik';
                        } elseif ($pct >= 50) {
                            $statusLabel = 'Cukup';
                        } else {
                            $statusLabel = 'Perlu Pembinaan';
                        }
                    ?>
                    <tr <?= ($idx % 2 == 1) ? 'class="bg-light"' : '' ?>>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td class="text-center" style="mso-number-format:'\@';"><?= htmlspecialchars($row['nip'] ?: '-') ?></td>
                        <td class="text-left font-weight-bold"><?= htmlspecialchars($row['nama_guru']) ?></td>
                        <td class="text-left"><?= htmlspecialchars($row['nama_unit'] ?: 'Pusat / Umum') ?></td>
                        <td class="text-center font-weight-bold" style="color: #047857;"><?= $hadir ?></td>
                        <td class="text-center" style="color: #0284c7;"><?= $izin ?></td>
                        <td class="text-center" style="color: #d97706;"><?= $sakit ?></td>
                        <td class="text-center" style="color: #dc2626;"><?= $alpa ?></td>
                        <td class="text-center font-weight-bold"><?= $total ?></td>
                        <td class="text-center font-weight-bold" style="mso-number-format:'0\.0%';"><?= $pct ?>%</td>
                        <td class="text-center"><?= $statusLabel ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php 
                    $avgPct = $totalSemuaRekam > 0 ? round(($totalSemuaHadir / $totalSemuaRekam) * 100, 1) : 0;
                ?>
                <tr class="bg-total">
                    <td colspan="4" class="text-right font-weight-bold" style="padding: 10px; background-color: #d1fae5; color: #064e3b;">
                        <b>TOTAL AKUMULASI (<?= count($dataRekap) ?> GURU)</b>
                    </td>
                    <td class="text-center font-weight-bold" style="background-color: #d1fae5; color: #064e3b;"><?= $totalSemuaHadir ?></td>
                    <td class="text-center font-weight-bold" style="background-color: #d1fae5; color: #0284c7;"><?= $totalSemuaIzin ?></td>
                    <td class="text-center font-weight-bold" style="background-color: #d1fae5; color: #d97706;"><?= $totalSemuaSakit ?></td>
                    <td class="text-center font-weight-bold" style="background-color: #d1fae5; color: #dc2626;"><?= $totalSemuaAlpa ?></td>
                    <td class="text-center font-weight-bold" style="background-color: #d1fae5; color: #111827;"><?= $totalSemuaRekam ?></td>
                    <td class="text-center font-weight-bold" style="background-color: #d1fae5; color: #064e3b;"><?= $avgPct ?>%</td>
                    <td class="text-center font-weight-bold" style="background-color: #d1fae5; color: #064e3b;">Rata-rata</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="signature-table" style="width: 100%; margin-top: 40px; border: none;">
        <tr>
            <td style="width: 50%; text-align: center; border: none;">
                Mengetahui,<br>
                <b>Pimpinan Pondok Pesantren / Kepala Madrasah</b>
                <br><br><br><br><br>
                ( ___________________________________ )
            </td>
            <td style="width: 50%; text-align: center; border: none;">
                Magelang, <?= date('d') ?> <?= $namaBulan ?> <?= $tahun ?><br>
                <b>Bagian Kepegawaian & Tata Usaha</b>
                <br><br><br><br><br>
                ( ___________________________________ )
            </td>
        </tr>
    </table>

</body>
</html>
