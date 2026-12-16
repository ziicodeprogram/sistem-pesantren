<?php
use yii\helpers\Html;

$kelasMadin = \common\models\Kelas::findOne($santri->kelas_madin_id);
$isMadin = ($type === 'madin');

// Penentuan Judul Dokumen & File Download
$judulRapor = $isMadin ? 'RAPOR MADRASAH DINIYAH (PESANTREN)' : 'RAPOR AKADEMIK SEKOLAH FORMAL';
$namaFile = ($isMadin ? 'Rapor_Madin_' : 'Rapor_Formal_') . $santri->nis . '_' . str_replace(' ', '_', $santri->nama_lengkap);
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= Html::encode($namaFile) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; color: #000; background-color: #fff; padding: 20px; line-height: 1.3; }
        .rapor-container { width: 210mm; min-height: 297mm; margin: 0 auto; background: #fff; padding: 10mm 15mm; box-sizing: border-box; }
        
        /* KOP SURAT ADAPTIF */
        .kop-surat { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-surat h2 { margin: 0; font-size: 18px; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop-surat h1 { margin: 2px 0; font-size: 22px; text-transform: uppercase; letter-spacing: 1px; color: #000; }
        .kop-surat p { margin: 4px 0 0 0; font-size: 12px; font-style: italic; }

        .tabel-bio { width: 100%; margin-bottom: 20px; font-size: 14px; }
        .tabel-bio td { padding: 3px 0; vertical-align: top; }

        .tabel-nilai { width: 100%; border-collapse: collapse; margin-bottom: 25px; font-size: 14px; }
        .tabel-nilai th { background-color: #f2f2f2; font-weight: bold; text-align: center; text-transform: uppercase; font-size: 12px; height: 30px; }
        .tabel-nilai th, .tabel-nilai td { border: 1px solid #000; padding: 7px 10px; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }

        /* TANDA TANGAN BERBEDA PEJABAT */
        .area-ttd { width: 100%; margin-top: 40px; font-size: 14px; page-break-inside: avoid; }
        .area-ttd td { text-align: center; width: 33%; vertical-align: top; }

        .floating-action { position: fixed; top: 20px; right: 20px; background: rgba(0,0,0,0.8); padding: 12px; border-radius: 8px; z-index: 9999; }
        .btn-aksi { padding: 8px 14px; font-weight: bold; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; text-decoration: none; }
        .btn-print { background-color: #28a745; color: #fff; margin-right: 5px; }
        .btn-close { background-color: #dc3545; color: #fff; }

        @media print {
            body { padding: 0; background: #fff; }
            .floating-action { display: none !important; }
            .rapor-container { width: 100%; padding: 0; margin: 0; box-shadow: none; }
            @page { size: A4; margin: 1.5cm; }
        }
    </style>
</head>
<body>

    <div class="floating-action">
        <button class="btn-aksi btn-print" onclick="window.print()">🖨 Cetak Dokumen Ini</button>
        <button class="btn-aksi btn-close" onclick="window.close()">Tutup</button>
    </div>

    <div class="rapor-container">
        
        <div class="kop-surat">
            <h2>YAYASAN PONDOK PESANTREN LUHUR TERPADU</h2>
            <?php if ($isMadin): ?>
                <h1>MADRASAH DINIYAH (MADIN) AL-BAROKAH</h1>
                <p>Sekretariat Komplek Pesantren Gedung Timur, Jombang, Jawa Tengah</p>
            <?php else: ?>
                <h1><?= Html::encode(strtoupper($santri->unit ? $santri->unit->nama_unit : 'SEKOLAH FORMAL')) ?> TERPADU</h1>
                <p>Jl. Pendidikan No. 02, Komplek Lembaga Formal, Jombang, Jawa Tengah</p>
            <?php endif; ?>
        </div>

        <h3 class="text-center" style="text-transform: uppercase; margin-bottom: 25px; font-size: 16px; font-weight: bold; text-decoration: underline;">
            <?= $judulRapor ?>
        </h3>

        <table class="tabel-bio">
            <tr>
                <td width="18%">Nama Lengkap</td><td width="2%">:</td>
                <td width="40%" class="font-bold"><?= Html::encode($santri->nama_lengkap) ?></td>
                <td width="15%">Kelas Ujian</td><td width="2%">:</td>
                <td width="23%">
                    <?= Html::encode($isMadin ? ($kelasMadin ? $kelasMadin->nama_kelas : '-') : ($santri->kelas ? $santri->kelas->nama_kelas : '-')) ?>
                </td>
            </tr>
            <tr>
                <td>NIS / NISN</td><td>:</td>
                <td><?= Html::encode($santri->nis) ?> / <?= Html::encode($santri->nisn ?: '-') ?></td>
                <td>Semester</td><td>:</td>
                <td>1 (Ganjil)</td>
            </tr>
            <tr>
                <td>Lembaga Unit</td><td>:</td>
                <td><?= Html::encode($santri->unit ? $santri->unit->nama_unit : 'Hanya Mondok') ?></td>
                <td>Tahun Pelajaran</td><td>:</td>
                <td>2026/2027</td>
            </tr>
        </table>

        <table class="tabel-nilai">
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="45%" style="text-align: left;"><?= $isMadin ? 'Nama Mata Pelajaran Kitab / Diniyah' : 'Nama Mata Pelajaran Umum' ?></th>
                    <th width="10%">Tugas</th>
                    <th width="10%">UTS</th>
                    <th width="10%">UAS</th>
                    <th width="12%">Nilai Akhir</th>
                    <th width="8%">Grade</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarNilai)): ?>
                    <tr><td colspan="7" class="text-center" style="color: #555; font-style: italic; padding: 20px;">Belum ada ringkasan nilai ujian semester ini.</td></tr>
                <?php else: ?>
                    <?php $no = 1; $total = 0; foreach ($daftarNilai as $n): $total += $n->nilai_akhir; ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="<?= $isMadin ? 'font-bold' : '' ?>"><?= Html::encode($n->pengampu->mataPelajaran->nama_mapel ?? '-') ?></td>
                            <td class="text-center"><?= round($n->nilai_tugas) ?></td>
                            <td class="text-center"><?= round($n->nilai_uts) ?></td>
                            <td class="text-center"><?= round($n->nilai_uas) ?></td>
                            <td class="text-center font-bold"><?= number_format($n->nilai_akhir, 1) ?></td>
                            <td class="text-center font-bold"><?= Html::encode($n->grade) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="background-color: #fafafa;">
                        <td colspan="5" class="font-bold" style="text-align: right; padding-right: 15px;">IP / Rata-Rata Capai Nilai:</td>
                        <td class="text-center font-bold" style="background-color: #f2f2f2; font-size: 15px;"><?= number_format($total / count($daftarNilai), 1) ?></td>
                        <td></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <table class="area-ttd">
            <tr>
                <td>
                    Mengetahui,<br>
                    Orang Tua / Wali Santri
                    <br><br><br><br>
                    ( ......................................... )
                </td>
                <td>
                    <br>
                    Wali Kelas / Pendamping
                    <br><br><br><br>
                    ( ......................................... )
                </td>
                <td>
                    Jombang, <?= date('d F Y') ?><br>
                    <?php if ($isMadin): ?>
                        <b>Kepala Madrasah Diniyah</b>
                        <br><br><br><br>
                        ( <b>Ustadz Ahmad Shodiq, S.Pd.I</b> )
                    <?php else: ?>
                        <b>Kepala Sekolah <?= Html::encode($santri->unit ? $santri->unit->nama_unit : 'Formal') ?></b>
                        <br><br><br><br>
                        ( <b>Dr. H. Sulaiman, M.Pd</b> )
                    <?php endif; ?>
                </td>
            </tr>
        </table>

    </div>

</body>
</html>