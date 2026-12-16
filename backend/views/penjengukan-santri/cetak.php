<?php
use yii\helpers\Html;
use common\models\PenjengukanSantri;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Kunjungan Wali Santri</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .header p { margin: 5px 0 0 0; font-size: 13px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #999; padding: 6px 8px; text-align: left; }
        th { background: #f2f2f2; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .badge { padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-secondary { background: #f3f4f6; color: #374151; }
        .footer { margin-top: 30px; display: flex; justify-content: space-between; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 15px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #087443; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
            Cetak Dokumen
        </button>
        <button onclick="window.close()" style="padding: 8px 16px; background: #6b7280; color: white; border: none; border-radius: 4px; cursor: pointer;">
            Tutup
        </button>
    </div>

    <div class="header">
        <h2>PONDOK PESANTREN DARUL HIKMAH KYAI ABDAN</h2>
        <p>POS KEAMANAN & KETERTIBAN (KAMTIB) - BUKU TAMU PENJENGUKAN SANTRI</p>
        <p style="font-size: 11px;">Periode: <?= date('d M Y', strtotime($tanggalMulai)) ?> s/d <?= date('d M Y', strtotime($tanggalSelesai)) ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th style="width: 110px;">No. Kunjungan</th>
                <th>Nama Santri</th>
                <th>Unit / Kelas / Komplek</th>
                <th>Nama Penjenguk</th>
                <th>Hubungan & Telp</th>
                <th style="width: 100px;">Check-In</th>
                <th style="width: 100px;">Check-Out</th>
                <th style="width: 70px;">Durasi</th>
                <th>Keperluan</th>
                <th style="width: 80px;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($models)): ?>
                <tr>
                    <td colspan="11" class="text-center" style="padding: 20px;">Tidak ada data kunjungan untuk periode ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($models as $idx => $m): ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td><code><?= Html::encode($m->nomor_kunjungan) ?></code></td>
                        <td>
                            <b><?= Html::encode($m->santri ? $m->santri->nama_lengkap : '-') ?></b><br>
                            <small>NIS: <?= Html::encode($m->santri ? $m->santri->nis : '-') ?></small>
                        </td>
                        <td>
                            <?= Html::encode($m->santri && $m->santri->unit ? $m->santri->unit->nama_unit : '-') ?> - <?= Html::encode($m->santri && $m->santri->kelas ? $m->santri->kelas->nama_kelas : '-') ?><br>
                            <small><?= Html::encode($m->santri ? $m->santri->komplek : '-') ?></small>
                        </td>
                        <td>
                            <b><?= Html::encode($m->nama_penjenguk) ?></b>
                            (<?= (int)$m->jumlah_pengunjung ?> Org)
                        </td>
                        <td>
                            <?= Html::encode($m->hubungan) ?><br>
                            <small><?= Html::encode($m->no_hp ?: '-') ?></small>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($m->waktu_masuk)) ?></td>
                        <td><?= !empty($m->waktu_keluar) ? date('d/m/Y H:i', strtotime($m->waktu_keluar)) : '-' ?></td>
                        <td><?= $m->getDurasiKunjungan() ?></td>
                        <td>
                            <?= Html::encode($m->keperluan) ?>
                            <?php if (!empty($m->barang_titipan)): ?>
                                <br><small>Titipan: <?= Html::encode($m->barang_titipan) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($m->status === PenjengukanSantri::STATUS_SEDANG_MENJENGUK): ?>
                                <span class="badge badge-success">Menjenguk</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Selesai</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer" style="margin-top: 40px;">
        <div style="width: 250px; text-align: center;">
            <p>Mengetahui,<br>Kepala Keamanan Pondok</p>
            <br><br><br>
            <p><b>( .................................... )</b></p>
        </div>
        <div style="width: 250px; text-align: center;">
            <p>Magelang, <?= date('d M Y') ?><br>Petugas Jaga Pos Kamtib</p>
            <br><br><br>
            <p><b>( <?= Html::encode(Yii::$app->user->identity->username ?? 'Petugas') ?> )</b></p>
        </div>
    </div>
</body>
</html>
