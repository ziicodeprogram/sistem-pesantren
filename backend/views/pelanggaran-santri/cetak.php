<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\PelanggaranSantri */

$santri = $model->santri;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Takzir - <?= Html::encode($model->nomor_pelanggaran) ?></title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 14px;
            color: #000000;
            margin: 0;
            padding: 20px;
            background: #ffffff;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
            font-weight: bold;
        }
        .header h3 {
            margin: 4px 0;
            font-size: 15px;
            font-weight: normal;
        }
        .header p {
            margin: 0;
            font-size: 12px;
            font-style: italic;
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
        .title-box span {
            font-size: 13px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        table.data-table td {
            padding: 6px 4px;
            vertical-align: top;
        }
        .box-takzir {
            border: 2px solid #000000;
            padding: 12px;
            margin: 15px 0;
            background: #f9f9f9;
        }
        .signatures {
            margin-top: 35px;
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
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: bold; cursor: pointer; background: #047857; color: #fff; border: none; border-radius: 6px;">
            🖨️ Cetak Surat Takzir
        </button>
    </div>

    <div class="header">
        <h2>Pondok Pesantren Darul Hikmah Kyai Abdan</h2>
        <h3>Bagian Keamanan & Ketertiban Santri (KAMTIB)</h3>
        <p>Jl. Pesantren No. 1, Tempuran, Magelang, Jawa Tengah &bull; Telp/WA: 0812-3456-7890</p>
    </div>

    <div class="title-box">
        <h4>BERITA ACARA PELANGGARAN & SURAT TAKZIR SANTRI</h4>
        <span>Nomor Register: <b><?= Html::encode($model->nomor_pelanggaran) ?></b></span>
    </div>

    <p>Bahwa pada hari ini telah dicatat pelanggaran tata tertib pesantren atas santri berikut:</p>

    <table class="data-table">
        <tr>
            <td style="width: 180px;">Nama Santri</td>
            <td style="width: 10px;">:</td>
            <td><b><?= Html::encode($santri ? $santri->nama_lengkap : '-') ?></b></td>
        </tr>
        <tr>
            <td>Nomor Induk Santri (NIS)</td>
            <td>:</td>
            <td><?= Html::encode($santri ? $santri->nis : '-') ?></td>
        </tr>
        <tr>
            <td>Komplek Asrama / Kamar</td>
            <td>:</td>
            <td><?= Html::encode($model->komplek ?: '-') ?> / Kamar <?= Html::encode($model->kamar ?: '-') ?></td>
        </tr>
        <tr>
            <td>Unit Pendidikan / Kelas</td>
            <td>:</td>
            <td><?= Html::encode($santri && $santri->unit ? $santri->unit->nama_unit : '-') ?> &bull; <?= Html::encode($santri && $santri->kelas ? $santri->kelas->nama_kelas : '-') ?></td>
        </tr>
        <tr>
            <td>Waktu Kejadian</td>
            <td>:</td>
            <td><?= date('d F Y', strtotime($model->tanggal_pelanggaran)) ?> pukul <?= Html::encode($model->waktu_pelanggaran ?: '-') ?> WIB</td>
        </tr>
        <tr>
            <td>Kategori / Tingkat</td>
            <td>:</td>
            <td><?= Html::encode($model->kategori_pelanggaran) ?> (Tingkat: <?= Html::encode($model->tingkat_pelanggaran) ?>, <b><?= $model->poin ?> Poin</b>)</td>
        </tr>
        <tr>
            <td>Bentuk Pelanggaran</td>
            <td>:</td>
            <td><b><?= Html::encode($model->judul_pelanggaran) ?></b></td>
        </tr>
        <?php if (!empty($model->keterangan)): ?>
        <tr>
            <td>Kronologi Kejadian</td>
            <td>:</td>
            <td><?= nl2br(Html::encode($model->keterangan)) ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <div class="box-takzir">
        <b>Sanksi Pembinaan (Takzir) yang Wajib Dijalani:</b>
        <p style="margin: 6px 0 0 0; font-size: 14px;">
            <?= !empty($model->tindakan_hukuman) ? nl2br(Html::encode($model->tindakan_hukuman)) : 'Menjalani pembinaan langsung di Pos Kamtib.' ?>
        </p>
    </div>

    <p style="font-size: 13px; font-style: italic; margin-top: 15px;">
        Santri yang bersangkutan berjanji untuk tidak mengulangi perbuatan tersebut dan bersedia menerima sanksi yang lebih berat apabila mengulangi pelanggaran.
    </p>

    <table class="signatures">
        <tr>
            <td style="width: 33%;">
                Santri Pelanggar,<br><br><br><br>
                <b>( <?= Html::encode($santri ? $santri->nama_lengkap : '..........................') ?> )</b>
            </td>
            <td style="width: 33%;">
                Petugas Keamanan (Kamtib),<br><br><br><br>
                <b>( <?= Html::encode($model->petugas ? $model->petugas->username : '..........................') ?> )</b>
            </td>
            <td style="width: 34%;">
                Mengetahui,<br>Pengasuh / Keamanan Pusat<br><br><br><br>
                <b>( ......................................... )</b>
            </td>
        </tr>
    </table>

</body>
</html>
