<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $data array */

// Setup Nama Yayasan / Unit
$namaInstansi = "YAYASAN PENDIDIKAN ISLAM";
if ($data['kategori_unit'] == 'MTs') $namaInstansi = "MTs YASPI PAKIS";
elseif ($data['kategori_unit'] == 'MA') $namaInstansi = "MA PROGRESIF";
elseif ($data['kategori_unit'] == 'Madin') $namaInstansi = "MADRASAH DINIYAH / PONDOK";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Gaji - <?= Html::encode($data['nama_guru']) ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #525659; /* Warna background mirip PDF viewer */
            margin: 0;
            padding: 20px;
            font-size: 14px;
            color: #000;
        }
        .kertas-slip {
            background-color: #fff;
            width: 210mm;
            min-height: 148mm; /* Ukuran A5 Landscape (Biasa dipakai untuk slip gaji) */
            margin: 0 auto;
            padding: 40px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            border-radius: 8px;
            box-sizing: border-box;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h2 { margin: 0; font-size: 24px; text-transform: uppercase; letter-spacing: 1px; }
        .header h4 { margin: 5px 0 0; font-size: 16px; font-weight: normal; }
        
        .title-slip {
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 20px;
            text-decoration: underline;
        }
        
        .info-pegawai table { width: 100%; margin-bottom: 20px; }
        .info-pegawai td { padding: 4px 0; vertical-align: top; }
        .info-pegawai .label { width: 150px; font-weight: bold; }
        .info-pegawai .titik { width: 15px; text-align: center; }

        .tabel-rincian {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .tabel-rincian th, .tabel-rincian td {
            border: 1px solid #000;
            padding: 8px 12px;
        }
        .tabel-rincian th {
            background-color: #f0f0f0;
            text-align: left;
        }
        .tabel-rincian .angka { text-align: right; }
        .tabel-rincian .bold { font-weight: bold; }
        
        .potongan { color: #d32f2f; }

        .total-box {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 40px;
        }
        .total-box-inner {
            border: 2px solid #000;
            padding: 10px 20px;
            background-color: #f9f9f9;
        }
        .total-box-inner span { font-size: 14px; font-weight: bold; margin-right: 20px; }
        .total-box-inner h3 { margin: 0; display: inline-block; font-size: 22px; }

        .ttd-area {
            width: 100%;
            display: table;
            margin-top: 30px;
        }
        .ttd-box {
            display: table-cell;
            width: 50%;
            text-align: center;
            vertical-align: bottom;
        }
        .ttd-box .nama {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 70px;
        }

        .no-print { text-align: center; margin-bottom: 20px; }
        .btn { padding: 10px 20px; font-size: 16px; background-color: #007bff; color: white; border: none; cursor: pointer; border-radius: 5px; text-decoration: none; font-weight: bold; }
        .btn:hover { background-color: #0056b3; }

        /* PENGATURAN KHUSUS PRINTER */
        @media print {
            body { background-color: #fff; padding: 0; }
            .kertas-slip { box-shadow: none; border-radius: 0; margin: 0; width: 100%; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" class="btn">🖨️ Cetak Slip Gaji</button>
        <button onclick="window.close()" class="btn" style="background-color: #dc3545; margin-left: 10px;">❌ Tutup</button>
    </div>

    <div class="kertas-slip">
        
        <!-- HEADER -->
        <div class="header">
            <h2><?= $namaInstansi ?></h2>
            <h4>Bukti Pembayaran Gaji & Tunjangan Pegawai</h4>
        </div>

        <div class="title-slip">SLIP GAJI</div>

        <!-- INFO PEGAWAI -->
        <div class="info-pegawai">
            <table>
                <tr>
                    <td class="label">No. Referensi</td>
                    <td class="titik">:</td>
                    <td><b><?= Html::encode($data['no_reff']) ?></b></td>
                    
                    <td class="label">Bulan Gaji</td>
                    <td class="titik">:</td>
                    <td><b><?= Html::encode($data['bulan_gaji']) ?></b></td>
                </tr>
                <tr>
                    <td class="label">Nama Penerima</td>
                    <td class="titik">:</td>
                    <td style="font-size: 16px;"><b><?= Html::encode($data['nama_guru']) ?></b></td>
                    
                    <td class="label">Tanggal Bayar</td>
                    <td class="titik">:</td>
                    <td><?= date('d M Y', strtotime($data['tanggal'])) ?></td>
                </tr>
                <tr>
                    <td class="label">Jabatan / Posisi</td>
                    <td class="titik">:</td>
                    <td colspan="4"><?= Html::encode($data['jabatan']) ?></td>
                </tr>
            </table>
        </div>

        <!-- TABEL RINCIAN GAJI -->
        <table class="tabel-rincian">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 65%;">Keterangan (Rincian Penerimaan & Potongan)</th>
                    <th style="width: 30%; text-align: right;">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1; 
                $totalPenerimaan = 0;
                
                // Looping 5 Honor (Hanya tampilkan jika nominal > 0)
                for ($i = 1; $i <= 5; $i++) {
                    $jenis = $data["honor_{$i}_jenis"];
                    $nominal = $data["honor_{$i}_nominal"];
                    
                    if (!empty($jenis) && $nominal > 0) {
                        $totalPenerimaan += $nominal;
                        echo "<tr>
                            <td style='text-align:center;'>{$no}</td>
                            <td>{$jenis}</td>
                            <td class='angka'>" . number_format($nominal, 0, ',', '.') . "</td>
                        </tr>";
                        $no++;
                    }
                }
                ?>
                
                <tr style="background-color: #f9f9f9;">
                    <td colspan="2" class="angka bold">Sub-Total Penerimaan:</td>
                    <td class="angka bold"><?= number_format($totalPenerimaan, 0, ',', '.') ?></td>
                </tr>

                <?php 
                // Jika ada potongan
                if ($data['potongan_nominal'] > 0): 
                ?>
                <tr>
                    <td style='text-align:center;'><?= $no ?></td>
                    <td class="potongan"><b>Potongan:</b> <?= Html::encode($data['potongan_keterangan']) ?></td>
                    <td class="angka potongan bold">- <?= number_format($data['potongan_nominal'], 0, ',', '.') ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- TOTAL BERSIH -->
        <div class="total-box">
            <div class="total-box-inner">
                <span>TAKE HOME PAY :</span>
                <h3>Rp <?= number_format($data['total_terima'], 0, ',', '.') ?></h3>
            </div>
        </div>

        <!-- TANDA TANGAN -->
        <div class="ttd-area">
            <div class="ttd-box">
                <div>Penerima,</div>
                <div class="nama"><?= Html::encode($data['nama_guru']) ?></div>
            </div>
            <div class="ttd-box">
                <div>Bendahara <?= $data['kategori_unit'] == 'Yayasan / Pusat' ? 'Pusat' : 'Unit' ?>,</div>
                <div class="nama"><?= Yii::$app->user->identity->username ?></div>
                <div style="font-size: 12px; margin-top: 5px;">Tgl Cetak: <?= date('d/m/Y H:i') ?></div>
            </div>
        </div>

    </div>

    <!-- SCRIPT AUTO PRINT -->
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>