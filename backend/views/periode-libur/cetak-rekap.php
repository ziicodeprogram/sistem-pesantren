<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\PeriodeLibur $model */
/** @var common\models\AbsensiLiburSantri[] $dataSemua */
/** @var array $stats */

$this->title = 'Berita Acara Rekapitulasi Liburan Santri - ' . $model->nama_libur;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= Html::encode($this->title) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; color: #000; background: #fff; }
        .kop-surat { border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .table-rekap th { background-color: #f0f0f0 !important; font-weight: bold; border: 1px solid #000 !important; font-size: 10pt; text-align: center; }
        .table-rekap td { border: 1px solid #000 !important; font-size: 10pt; padding: 4px 6px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; padding: 10mm; }
        }
    </style>
</head>
<body class="p-4">

<div class="no-print mb-4 d-flex justify-content-between align-items-center bg-light p-3 border rounded">
    <button onclick="window.history.back()" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</button>
    <button onclick="window.print()" class="btn btn-primary fw-bold"><i class="fas fa-print"></i> Cetak / Simpan PDF</button>
</div>

<!-- Kop Surat -->
<div class="text-center kop-surat">
    <h3 class="fw-bold mb-0 text-uppercase">PONDOK PESANTREN DARUL HIKMAH KYAI ABDAN</h3>
    <h5 class="fw-bold mb-1 text-uppercase">BAGIAN PENGASUHAN & POS KAMTIB SANTRI</h5>
    <p class="mb-0 small">Alamat: Jl. Pesantren No. 1, Tempuran, Magelang, Jawa Tengah • Telp/WA: 0812-3456-7890</p>
</div>

<!-- Judul -->
<div class="text-center mb-4">
    <h5 class="fw-bold text-uppercase text-decoration-underline mb-1">BERITA ACARA REKAPITULASI PRESENSI LIBURAN SANTRI</h5>
    <p class="mb-0"><b>Agenda:</b> <?= Html::encode($model->nama_libur) ?> (<?= Html::encode($model->getKategoriLabel()) ?>)</p>
    <p class="small text-muted">Masa Libur: <?= date('d M Y', strtotime($model->tanggal_mulai)) ?> s/d <?= date('d M Y', strtotime($model->tanggal_selesai)) ?></p>
</div>

<!-- Ringkasan Statistik -->
<table class="table table-bordered mb-4" style="border: 1px solid #000; font-size: 11pt;">
    <tr class="text-center fw-bold bg-light">
        <td>Total Santri</td>
        <td>Sudah Check-Out Pulang</td>
        <td>Masih di Asrama (Pondok)</td>
        <td>Sudah Tiba Kembali</td>
        <td>Masih di Rumah (Belum Tiba)</td>
        <td>Terlambat Kembali</td>
    </tr>
    <tr class="text-center fw-bold fs-6">
        <td><?= $stats['total_santri'] ?></td>
        <td class="text-success"><?= $stats['sudah_pulang'] ?></td>
        <td class="text-warning"><?= $stats['belum_pulang'] ?></td>
        <td class="text-primary"><?= $stats['sudah_kembali'] ?></td>
        <td class="text-danger"><?= $stats['belum_kembali'] ?></td>
        <td class="text-danger"><?= $stats['terlambat'] ?></td>
    </tr>
</table>

<!-- Tabel Detail Santri -->
<table class="table table-rekap align-middle mb-4">
    <thead>
        <tr>
            <th style="width: 35px;">NO</th>
            <th>NIS</th>
            <th>NAMA SANTRI</th>
            <th>ASRAMA</th>
            <th>KELAS</th>
            <th>STATUS PULANG</th>
            <th>WAKTU PULANG</th>
            <th>PENJEMPUT</th>
            <th>STATUS KEMBALI</th>
            <th>WAKTU TIBA</th>
            <th>KETEPATAN</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($dataSemua as $i => $row): 
            $s = $row->santri;
            if (!$s) continue;
        ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td><?= Html::encode($s->nis) ?></td>
                <td class="fw-bold"><?= Html::encode($s->nama_lengkap) ?></td>
                <td><?= Html::encode($s->komplek ?: '-') ?></td>
                <td><?= Html::encode($s->kelas ? $s->kelas->nama_kelas : '-') ?></td>
                <td class="text-center">
                    <?= $row->status_pulang === 'sudah_pulang' ? '<span class="text-success fw-bold">Pulang</span>' : '<span class="text-muted">Di Pondok</span>' ?>
                </td>
                <td class="text-center"><?= $row->waktu_pulang ? date('d/m/y H:i', strtotime($row->waktu_pulang)) : '-' ?></td>
                <td><?= Html::encode($row->penjemput_nama ?: '-') ?></td>
                <td class="text-center">
                    <?= $row->status_kembali === 'sudah_kembali' ? '<span class="text-primary fw-bold">Tiba</span>' : '<span class="text-muted">Belum</span>' ?>
                </td>
                <td class="text-center"><?= $row->waktu_kembali ? date('d/m/y H:i', strtotime($row->waktu_kembali)) : '-' ?></td>
                <td class="text-center">
                    <?php if ($row->status_kedatangan === 'terlambat'): ?>
                        <span class="text-danger fw-bold">Terlambat</span>
                    <?php elseif ($row->status_kedatangan === 'tepat_waktu'): ?>
                        <span class="text-success">Tepat Waktu</span>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Tanda Tangan -->
<div class="row mt-5" style="page-break-inside: avoid;">
    <div class="col-6 text-center">
        <p class="mb-5">Mengetahui,<br><b>Kepala Pengasuhan Santri</b></p>
        <br><br>
        <p class="fw-bold text-decoration-underline mb-0">( ............................................ )</p>
    </div>
    <div class="col-6 text-center">
        <p class="mb-5">Magelang, <?= date('d F Y') ?><br><b>Petugas Pos Kamtib & Asrama</b></p>
        <br><br>
        <p class="fw-bold text-decoration-underline mb-0">( <?= Html::encode(Yii::$app->user->identity->username ?? 'Petugas Piket') ?> )</p>
    </div>
</div>

</body>
</html>
