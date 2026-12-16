<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\SantriPulang */

$santri = $model->santri;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Izin Pulang - <?= Html::encode($model->nomor_surat) ?> - <?= Html::encode($santri ? $santri->nama_lengkap : 'Santri') ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.5cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.4;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 20px;
        }
        .header-kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header-kop h2 {
            margin: 0;
            font-size: 16pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header-kop h3 {
            margin: 2px 0;
            font-size: 14pt;
            font-weight: bold;
        }
        .header-kop p {
            margin: 0;
            font-size: 10pt;
            font-style: italic;
        }
        .judul-surat {
            text-align: center;
            margin-bottom: 20px;
        }
        .judul-surat h4 {
            margin: 0;
            font-size: 13pt;
            text-decoration: underline;
            text-transform: uppercase;
            font-weight: bold;
        }
        .judul-surat span {
            font-size: 10pt;
        }
        table.data-table {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }
        table.data-table td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .table-border {
            border: 1px solid #000;
            margin: 15px 0;
        }
        .table-border th, .table-border td {
            border: 1px solid #000;
            padding: 6px 10px;
        }
        .ttd-table {
            width: 100%;
            margin-top: 30px;
            text-align: center;
        }
        .ttd-table td {
            width: 33.33%;
            vertical-align: top;
        }
        .ttd-space {
            height: 70px;
        }
        .slip-pengembalian {
            margin-top: 40px;
            border-top: 2px dashed #666;
            padding-top: 15px;
        }
        .no-print {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #fff;
            padding: 10px 15px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            gap: 10px;
            z-index: 9999;
        }
        .btn-print {
            background: #059669;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-close-win {
            background: #6b7280;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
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

    <div class="no-print">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Surat</button>
        <button class="btn-close-win" onclick="window.close()">Tutup</button>
    </div>

    <!-- KOP SURAT -->
    <div class="header-kop">
        <h2>PONDOK PESANTREN DARUL HIKMAH</h2>
        <h3>BAGIAN KEAMANAN & KETERTIBAN SANTRI (KAMTIB)</h3>
        <p>Jl. Pesantren No. 01, Telp/WA: (0293) 123456 • Website: www.pesantren-darulhikmah.ac.id</p>
    </div>

    <!-- JUDUL SURAT -->
    <div class="judul-surat">
        <h4>SURAT IZIN PULANG SANTRI (SIP)</h4>
        <span>Nomor: <b><?= Html::encode($model->nomor_surat) ?></b></span>
    </div>

    <p style="margin-bottom: 10px;">
        Yang bertanda tangan di bawah ini Bagian Keamanan & Ketertiban Pondok Pesantren, memberikan izin pulang kepada santri:
    </p>

    <!-- IDENTITAS SANTRI -->
    <table class="data-table">
        <tr>
            <td style="width: 25%;">Nama Lengkap Santri</td>
            <td style="width: 2%;">:</td>
            <td style="width: 73%;"><b><?= Html::encode($santri ? $santri->nama_lengkap : 'Santri') ?></b></td>
        </tr>
        <tr>
            <td>Nomor Induk Santri (NIS)</td>
            <td>:</td>
            <td><?= Html::encode($santri ? $santri->nis : '-') ?></td>
        </tr>
        <tr>
            <td>Komplek Asrama / Kamar</td>
            <td>:</td>
            <td><?= Html::encode($model->komplek ?: ($santri ? $santri->komplek : 'Komplek Utama')) ?> / Kamar <?= Html::encode($model->kamar ?: ($santri ? $santri->kamar : '-')) ?></td>
        </tr>
        <tr>
            <td>Sekolah / Unit Pendidikan</td>
            <td>:</td>
            <td><?= Html::encode($model->unit ? $model->unit->nama_unit : ($santri && $santri->unit ? $santri->unit->nama_unit : '-')) ?> (Kelas: <?= Html::encode($model->kelas ? $model->kelas->nama_kelas : ($santri && $santri->kelas ? $santri->kelas->nama_kelas : '-')) ?>)</td>
        </tr>
        <tr>
            <td>Alasan / Keperluan</td>
            <td>:</td>
            <td><b><?= Html::encode($model->alasan) ?></b></td>
        </tr>
        <?php if (!empty($model->keterangan)): ?>
        <tr>
            <td>Keterangan Rinci</td>
            <td>:</td>
            <td><?= nl2br(Html::encode($model->keterangan)) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td>Penjemput / Wali</td>
            <td>:</td>
            <td><?= Html::encode($model->nama_penjemput ?: 'Orang Tua') ?> (Hubungan: <?= Html::encode($model->hubungan_penjemput ?: 'Wali') ?> • Telp: <?= Html::encode($model->no_telp_penjemput ?: '-') ?>)</td>
        </tr>
    </table>

    <!-- KETENTUAN WAKTU IZIN -->
    <table class="table-border data-table" style="background-color: #f9f9f9;">
        <tr>
            <th style="width: 35%; text-align: left;">Waktu Meninggalkan Pondok</th>
            <td style="width: 65%;">: <b><?= date('d F Y', strtotime($model->tanggal_pulang)) ?></b> (Pukul <?= Html::encode($model->jam_pulang ?: '08:00') ?> WIB)</td>
        </tr>
        <tr>
            <th style="text-align: left;">Batas Waktu Kembali (Harus Tiba)</th>
            <td>: <b><?= date('d F Y', strtotime($model->tanggal_kembali_rencana)) ?></b> (Pukul <?= Html::encode($model->jam_kembali_rencana ?: '17:00') ?> WIB)</td>
        </tr>
        <tr>
            <th style="text-align: left;">Durasi Hak Izin</th>
            <td>: <b><?= $model->getDurasiHari() ?> Hari</b></td>
        </tr>
    </table>

    <p style="font-size: 10pt; margin: 10px 0; text-align: justify;">
        <b>Ketentuan Bagi Santri & Wali:</b><br>
        1. Santri wajib mematuhi norma dan adab pesantren selama berada di rumah.<br>
        2. Santri wajib kembali ke pondok tepat waktu sesuai jadwal batas waktu di atas.<br>
        3. Keterlambatan tanpa konfirmasi resmi dari orang tua akan dikenakan sanksi kedisiplinan dan ta'zir sesuai peraturan pondok pesantren.<br>
        4. Lembar bukti pengembalian di bawah wajib diserahkan ke Pos Keamanan saat tiba kembali.
    </p>

    <!-- TANDA TANGAN -->
    <table class="ttd-table">
        <tr>
            <td>
                Mengetahui,<br>
                <b>Wali Santri / Penjemput</b>
                <div class="ttd-space"></div>
                ( <b><?= Html::encode($model->nama_penjemput ?: '.........................') ?></b> )
            </td>
            <td>
                Petugas Jaga / Kamtib,<br>
                <b>Pos Keamanan Pondok</b>
                <div class="ttd-space"></div>
                ( <b><?= Html::encode($model->petugas ? $model->petugas->username : '.........................') ?></b> )
            </td>
            <td>
                Pesantren, <?= date('d F Y') ?><br>
                <b>Lurah / Pengasuhan Pondok</b>
                <div class="ttd-space"></div>
                ( <b>Ust. H. Ahmad Fauzi, S.Pd.I</b> )
            </td>
        </tr>
    </table>

    <!-- SLIP BUKTI KEDATANGAN KEMBALI (DIPOTONG/DISERAHKAN KE POS SAAT KEMBALI) -->
    <div class="slip-pengembalian">
        <div style="text-align: center; margin-bottom: 10px;">
            <b style="font-size: 11pt; text-transform: uppercase;">✂️ SLIP BUKTI KEDATANGAN KEMBALI SANTRI DI POS KAMTIB</b><br>
            <span style="font-size: 9pt;">(Wajib diisi & distempel oleh Petugas Keamanan saat santri tiba kembali di pondok)</span>
        </div>
        <table class="data-table" style="font-size: 10pt;">
            <tr>
                <td style="width: 25%;">No. Surat / Nama Santri</td>
                <td style="width: 2%;">:</td>
                <td style="width: 45%;"><b><?= Html::encode($model->nomor_surat) ?></b> / <?= Html::encode($santri ? $santri->nama_lengkap : '') ?> (<?= Html::encode($santri ? $santri->nis : '') ?>)</td>
                <td style="width: 28%; text-align: center;" rowspan="3">
                    Stempel & Paraf Pos Keamanan:<br>
                    <div style="height: 45px;"></div>
                    ( ..................................... )
                </td>
            </tr>
            <tr>
                <td>Batas Kembali Rencana</td>
                <td>:</td>
                <td><b><?= date('d M Y', strtotime($model->tanggal_kembali_rencana)) ?></b> (Pukul <?= Html::encode($model->jam_kembali_rencana) ?>)</td>
            </tr>
            <tr>
                <td>Tanggal & Jam Tiba Aktual</td>
                <td>:</td>
                <td>Tanggal: ................................ Pukul: ................... WIB</td>
            </tr>
        </table>
    </div>

</body>
</html>
