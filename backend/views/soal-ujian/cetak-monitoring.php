<?php

use yii\helpers\Html;
use common\models\SoalUjian;

/** @var array $results */
/** @var common\models\UnitPendidikan|null $unit */
/** @var common\models\TahunAkademik|null $tahun */
/** @var string $semester */
/** @var string $jenisUjian */
/** @var int $countSudah */
/** @var int $countBelum */
/** @var int $total */

$namaUnit = $unit ? $unit->nama_unit : 'SEMUA UNIT PENDIDIKAN';
$namaTahun = $tahun ? $tahun->nama_tahun : date('Y');
$persen = $total > 0 ? round(($countSudah / $total) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Monitoring Soal <?= Html::encode($jenisUjian) ?> - <?= Html::encode($namaUnit) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #fff;
            font-size: 13px;
        }
        .kop-surat {
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .kop-surat h4 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .kop-surat h5 {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .kop-surat p {
            font-size: 12px;
            margin-bottom: 0;
        }
        .table-data th, .table-data td {
            border: 1px solid #000 !important;
            padding: 5px 8px;
            vertical-align: middle;
        }
        .table-data th {
            background-color: #f2f2f2 !important;
            text-align: center;
            font-weight: bold;
        }
        .ttd-box {
            margin-top: 40px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body class="p-4">
    <!-- Tombol Aksi Layar -->
    <div class="no-print mb-4 d-flex justify-content-between align-items-center bg-light p-3 rounded border">
        <div>
            <strong>Pratinjau Dokumen Cetak</strong> - Pastikan ukuran kertas A4 / F4 (Portrait / Landscape).
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm px-4">
                Cetak Dokumen
            </button>
            <button onclick="window.close()" class="btn btn-secondary btn-sm px-3">
                Tutup
            </button>
        </div>
    </div>

    <!-- Kop Dokumen -->
    <div class="kop-surat">
        <h4>SISTEM INFORMASI AKADEMIK PESANTREN</h4>
        <h5>PANITIA PENILAIAN & EVALUASI PEMBELAJARAN (KURIKULUM)</h5>
        <p>Laporan Resmi Rekapitulasi Pengumpulan Naskah Soal <?= Html::encode($jenisUjian) ?> Semester <?= Html::encode($semester) ?></p>
    </div>

    <!-- Informasi Lembar Laporan -->
    <table class="table table-borderless table-sm mb-3" style="width: auto;">
        <tr>
            <td style="width: 150px; font-weight: bold;">Unit Pendidikan</td>
            <td style="width: 10px;">:</td>
            <td><?= Html::encode($namaUnit) ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Tahun Akademik</td>
            <td>:</td>
            <td><?= Html::encode($namaTahun) ?> (Semester <?= Html::encode($semester) ?>)</td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Jenis Ujian</td>
            <td>:</td>
            <td><?= Html::encode($jenisUjian) ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Tanggal Cetak Data</td>
            <td>:</td>
            <td><?= date('d F Y - H:i') ?> WIB</td>
        </tr>
    </table>

    <!-- Ringkasan Statistik -->
    <div class="row g-2 mb-3">
        <div class="col-3">
            <div class="border p-2 text-center bg-light">
                <small class="text-muted d-block">Total Beban Mapel</small>
                <strong><?= $total ?> Mata Pelajaran</strong>
            </div>
        </div>
        <div class="col-3">
            <div class="border p-2 text-center bg-light">
                <small class="text-muted d-block">Sudah Mengumpulkan</small>
                <strong><?= $countSudah ?> Naskah (<?= $persen ?>%)</strong>
            </div>
        </div>
        <div class="col-3">
            <div class="border p-2 text-center bg-light">
                <small class="text-muted d-block">Belum Mengumpulkan</small>
                <strong class="text-danger"><?= $countBelum ?> Pengampu</strong>
            </div>
        </div>
        <div class="col-3">
            <div class="border p-2 text-center bg-light">
                <small class="text-muted d-block">Tingkat Kepatuhan</small>
                <strong><?= $persen ?>%</strong>
            </div>
        </div>
    </div>

    <!-- Tabel Data Monitoring -->
    <table class="table table-data w-100 mb-4">
        <thead>
            <tr>
                <th style="width: 35px;">No</th>
                <th>Nama Guru Pengampu</th>
                <th>NIP / Kontak</th>
                <th>Mata Pelajaran</th>
                <th>Unit</th>
                <th>Rombel / Kelas</th>
                <th>Status Naskah</th>
                <th>Verifikasi</th>
                <th>Waktu Kumpul</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($results)): ?>
                <tr>
                    <td colspan="9" class="text-center py-3">Tidak ada data untuk kriteria ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($results as $i => $row): ?>
                    <?php
                    $g = $row['guru'];
                    $m = $row['mataPelajaran'];
                    $u = $row['unit'];
                    $s = $row['soal'];
                    $isKumpul = $row['is_kumpul'];
                    ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td><strong><?= Html::encode($g ? $g->nama_lengkap : '-') ?></strong></td>
                        <td><?= Html::encode($g ? ($g->nip ?: $g->no_telepon ?: '-') : '-') ?></td>
                        <td><?= Html::encode($m ? ($m->nama_mapel . (!empty($m->nama_kitab) ? ' (' . $m->nama_kitab . ')' : '')) : '-') ?></td>
                        <td><?= Html::encode($u ? $u->nama_unit : '-') ?></td>
                        <td><?= Html::encode($row['kelas_label']) ?></td>
                        <td class="text-center">
                            <?php if ($isKumpul): ?>
                                <span class="badge bg-success text-white">Sudah</span>
                            <?php else: ?>
                                <span class="badge bg-danger text-white">BELUM</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?= $s ? Html::encode($s->status_verifikasi) : '-' ?>
                        </td>
                        <td class="text-center">
                            <?= ($s && $s->waktu_unggah) ? date('d/m/Y H:i', strtotime($s->waktu_unggah)) : '-' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Tanda Tangan -->
    <div class="row ttd-box">
        <div class="col-6 text-center">
            <p class="mb-5">Mengetahui,<br>Kepala Madrasah / Unit Pendidikan</p>
            <br><br>
            <p class="mb-0 fw-bold"><u>___________________________</u><br>NIP. -</p>
        </div>
        <div class="col-6 text-center">
            <p class="mb-5">Mengetahui,<br>Wakil Kepala Bidang Kurikulum</p>
            <br><br>
            <p class="mb-0 fw-bold"><u>___________________________</u><br>NIP. -</p>
        </div>
    </div>
</body>
</html>
