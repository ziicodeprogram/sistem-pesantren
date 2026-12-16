<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Kamar $model */
/** @var common\models\Santri[] $penghuni */

$terisi = count($penghuni);
$kapasitas = (int)$model->kapasitas;
$sisa = max(0, $kapasitas - $terisi);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Penghuni - <?= Html::encode($model->nama_kamar) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #111;
            margin: 0;
            padding: 20px;
            background: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #087443;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0 0 5px 0;
            color: #087443;
            font-size: 22px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header h3 {
            margin: 0 0 5px 0;
            font-size: 16px;
            color: #222;
        }
        .header p {
            margin: 0;
            font-size: 12px;
            color: #555;
        }
        .kamar-badge-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f1f8f4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 12px 18px;
            margin-bottom: 20px;
        }
        .kamar-title {
            font-size: 18px;
            font-weight: bold;
            color: #087443;
        }
        .kamar-meta {
            font-size: 12px;
            color: #444;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background-color: #087443;
            color: #fff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
        }
        tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .footer-ttd {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding: 0 20px;
        }
        .ttd-box {
            text-align: center;
            width: 200px;
        }
        .ttd-space {
            height: 60px;
        }
        .btn-print {
            background: #087443;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            margin-bottom: 15px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: right;">
        <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <h2>PONDOK PESANTREN DARUL HIKMAH</h2>
        <h3>DAFTAR PENGHUNI KAMAR ASRAMA SANTRI</h3>
        <p>Biro Pengasuhan & Ketertiban Asrama Santri &bull; Tahun Ajaran <?= date('Y') ?>/<?= date('Y', strtotime('+1 year')) ?></p>
    </div>

    <div class="kamar-badge-box">
        <div>
            <div class="kamar-title"><?= Html::encode($model->nama_kamar) ?></div>
            <div class="kamar-meta">
                <b>Komplek:</b> <?= Html::encode($model->gedung_komplek) ?> 
                <?php if ($model->lantai): ?> &bull; <b>Lantai:</b> <?= Html::encode($model->lantai) ?> <?php endif; ?>
                &bull; <b>Kategori:</b> <?= $model->jenis_kelamin === 'P' ? 'Putri (Akhwat)' : 'Putra (Ikhwan)' ?>
            </div>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 14px; font-weight: bold; color: #087443;">
                Kapasitas: <?= $terisi ?> / <?= $kapasitas ?> Santri
            </div>
            <div class="kamar-meta">
                <b>Wali Kamar:</b> <?= Html::encode($model->wali_kamar ?: 'Belum ditentukan') ?>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 35px; text-align: center;">NO</th>
                <th style="width: 110px;">NIS</th>
                <th>NAMA LENGKAP SANTRI</th>
                <th style="width: 140px;">KELAS / UNIT</th>
                <th style="width: 140px;">ORANG TUA / WALI</th>
                <th style="width: 120px;">NO. TELEPON WALI</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($penghuni)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 25px; color: #888;">
                        <i>Kamar ini belum memiliki data santri penghuni.</i>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($penghuni as $idx => $s): ?>
                    <tr>
                        <td style="text-align: center; font-weight: bold;"><?= $idx + 1 ?></td>
                        <td><?= Html::encode($s->nis) ?></td>
                        <td style="font-weight: bold;"><?= Html::encode($s->nama_lengkap) ?></td>
                        <td>
                            <?= Html::encode($s->kelas ? $s->kelas->nama_kelas : '-') ?>
                            <?= $s->unit ? '(' . Html::encode($s->unit->nama_unit) . ')' : '' ?>
                        </td>
                        <td><?= Html::encode($s->nama_ayah ?: ($s->nama_ibu ?: '-')) ?></td>
                        <td><?= Html::encode($s->no_telepon_wali ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer-ttd">
        <div class="ttd-box">
            <div>Mengetahui,</div>
            <div><b>Kepala Pengasuhan Asrama</b></div>
            <div class="ttd-space"></div>
            <div>( .................................................. )</div>
        </div>
        <div class="ttd-box">
            <div>Dicetak Pada: <?= date('d M Y') ?></div>
            <div><b>Pembina / Wali Kamar</b></div>
            <div class="ttd-space"></div>
            <div><b>( <?= Html::encode($model->wali_kamar ?: '..................................................') ?> )</b></div>
        </div>
    </div>
</body>
</html>
