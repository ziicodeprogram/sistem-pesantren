<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $tanggalMulai string */
/* @var $tanggalSelesai string */
/* @var $kategoriFilter string */
/* @var $komplekFilter string */
/* @var $summary array */
/* @var $rankingSantri array */
/* @var $daftarKejadian array */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Kedisiplinan Santri - <?= date('d M Y') ?></title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 13px;
            color: #000;
            padding: 20px;
            margin: 0;
            background: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
        }
        .header h3 {
            margin: 4px 0;
            font-size: 14px;
            font-weight: normal;
        }
        .title-box {
            text-align: center;
            margin-bottom: 20px;
        }
        .title-box h4 {
            margin: 0;
            font-size: 16px;
            text-decoration: underline;
            text-transform: uppercase;
        }
        table.table-report {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.table-report th, table.table-report td {
            border: 1px solid #000;
            padding: 6px 8px;
            font-size: 12px;
        }
        table.table-report th {
            background-color: #f2f2f2;
            text-align: center;
        }
        .summary-box {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        .summary-item {
            flex: 1;
            border: 1px solid #000;
            padding: 8px 12px;
            text-align: center;
        }
        .signatures {
            margin-top: 40px;
            width: 100%;
        }
        .signatures td {
            text-align: center;
            vertical-align: bottom;
            height: 80px;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()" style="padding: 8px 18px; font-weight: bold; background: #047857; color: #fff; border: none; border-radius: 6px; cursor: pointer;">
            🖨️ Cetak Laporan Rekapitulasi
        </button>
    </div>

    <div class="header">
        <h2>Pondok Pesantren Darul Hikmah Kyai Abdan</h2>
        <h3>Bagian Keamanan & Ketertiban Santri (KAMTIB)</h3>
        <p style="margin: 0; font-size: 12px; font-style: italic;">Laporan Pengawasan Kedisiplinan Sholat Berjamaah & Pengajian Kitab Kuning</p>
    </div>

    <div class="title-box">
        <h4>LAPORAN REKAPITULASI SANTRI MEMBOLOS MENGAJI & JAMAAH</h4>
        <span>Periode: <b><?= date('d F Y', strtotime($tanggalMulai)) ?></b> s/d <b><?= date('d F Y', strtotime($tanggalSelesai)) ?></b></span>
    </div>

    <table style="width: 100%; margin-bottom: 15px; font-size: 13px;">
        <tr>
            <td style="width: 25%;"><b>Total Kejadian Alpa:</b> <?= $summary['total_kejadian'] ?? 0 ?> kali</td>
            <td style="width: 25%;"><b>Bolos Mengaji:</b> <?= $summary['total_ngaji'] ?? 0 ?> kali</td>
            <td style="width: 25%;"><b>Bolos Jamaah:</b> <?= $summary['total_jamaah'] ?? 0 ?> kali</td>
            <td style="width: 25%;"><b>Santri Terlibat:</b> <?= $summary['total_santri'] ?? 0 ?> orang</td>
        </tr>
    </table>

    <h5 style="margin: 15px 0 6px 0; font-size: 13px; text-transform: uppercase;">A. Daftar Santri Terbanyak Membolos (Ranking Kedisiplinan):</h5>
    <table class="table-report">
        <thead>
            <tr>
                <th style="width: 35px;">No</th>
                <th>Nama Santri</th>
                <th style="width: 90px;">NIS</th>
                <th>Komplek / Kamar</th>
                <th style="width: 90px;">Bolos Ngaji</th>
                <th style="width: 90px;">Bolos Jamaah</th>
                <th style="width: 90px;">Total Alpa</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rankingSantri)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; font-style: italic;">Tidak ada catatan membolos pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rankingSantri as $i => $r): ?>
                    <tr>
                        <td style="text-align: center;"><?= $i + 1 ?></td>
                        <td><b><?= Html::encode($r['nama_lengkap']) ?></b></td>
                        <td style="text-align: center;"><?= Html::encode($r['nis']) ?></td>
                        <td><?= Html::encode($r['komplek']) ?> / Kamar <?= Html::encode($r['kamar'] ?: '-') ?></td>
                        <td style="text-align: center;"><?= $r['bolos_ngaji'] ?> kali</td>
                        <td style="text-align: center;"><?= $r['bolos_jamaah'] ?> kali</td>
                        <td style="text-align: center; font-weight: bold;"><?= $r['total_bolos'] ?> kali</td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td style="width: 50%;">
                Mengetahui,<br>Pengasuh Pondok Pesantren<br><br><br><br>
                <b>( .................................................... )</b>
            </td>
            <td style="width: 50%;">
                Magelang, <?= date('d F Y') ?><br>Kepala Bagian Keamanan (Kamtib)<br><br><br><br>
                <b>( <?= Html::encode(Yii::$app->user->identity->username ?? 'Petugas Kamtib') ?> )</b>
            </td>
        </tr>
    </table>

</body>
</html>
