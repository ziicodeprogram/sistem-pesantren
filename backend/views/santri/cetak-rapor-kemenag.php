<?php
use yii\helpers\Html;

// Tangkap Data dari Dashboard
$ekstra_nama = $postData['ekstra_nama'] ?? '';
$ekstra_nilai = $postData['ekstra_nilai'] ?? '';
$ekstra_ket = $postData['ekstra_ket'] ?? '';
$catatan_wali = $postData['catatan_wali'] ?? '';
$status_naik = $postData['status_naik'] ?? 'NAIK ke kelas selanjutnya';

$sakit = $postData['sakit'] ?? 0;
$izin = $postData['izin'] ?? 0;
$alpa = $postData['alpa'] ?? 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title>RAPOR_<?= Html::encode($santri->nis) ?>_<?= Html::encode($santri->nama_lengkap) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; color: #000; background-color: #555; padding: 20px; font-size: 12pt; }
        .rapor-lembar { width: 210mm; min-height: 297mm; margin: 0 auto 20px auto; background: #fff; padding: 15mm 15mm; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.5); position: relative; }
        
        .kop-rapor { text-align: center; margin-bottom: 20px; }
        .kop-rapor h3 { margin: 0; font-size: 14pt; font-weight: normal; }
        .kop-rapor h2 { margin: 2px 0; font-size: 16pt; font-weight: bold; letter-spacing: 1px; }
        .kop-rapor p { margin: 0; font-size: 11pt; }

        .tabel-identitas { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .tabel-identitas td { padding: 4px 0; vertical-align: top; }

        .judul-section { font-weight: bold; margin: 20px 0 5px 0; font-size: 12pt; }

        .tabel-border { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .tabel-border th, .tabel-border td { border: 1px solid #000; padding: 8px; vertical-align: middle; }
        .tabel-border th { background-color: #f2f2f2; font-weight: bold; text-align: center; }
        
        .tabel-absen { width: 40%; border-collapse: collapse; }
        .tabel-absen td { border: 1px solid #000; padding: 6px; }

        .box-catatan { border: 1px solid #000; padding: 10px; min-height: 60px; margin-bottom: 20px; }
        
        .area-ttd { width: 100%; margin-top: 30px; }
        .area-ttd td { text-align: center; vertical-align: top; width: 33%; }

        .footer-halaman { position: absolute; bottom: 15mm; left: 15mm; right: 15mm; display: flex; justify-content: space-between; font-size: 10pt; }

        .page-break { page-break-after: always; }

        .floating-action { position: fixed; top: 20px; right: 20px; background: rgba(0,0,0,0.8); padding: 15px; border-radius: 8px; z-index: 9999; }
        .btn-print { background-color: #28a745; color: #fff; padding: 10px; border: none; cursor: pointer; font-weight: bold; }
        
        @media print {
            body { padding: 0; background: #fff; }
            .rapor-lembar { margin: 0; box-shadow: none; border: none; padding: 10mm; }
            .floating-action { display: none !important; }
            @page { size: A4 portrait; margin: 0; }
        }
    </style>
</head>
<body>

    <div class="floating-action">
        <button class="btn-print" onclick="window.print()">🖨 Cetak Rapor (A4)</button>
    </div>

    <div class="rapor-lembar">
        <div class="kop-rapor">
            <h3>KEMENTERIAN AGAMA REPUBLIK INDONESIA</h3>
            <h2><?= Html::encode(strtoupper($santri->unit ? $santri->unit->nama_unit : 'MTSS YASPI')) ?></h2>
            <p>JL. BALAK NO. 02</p>
            <p>Kecamatan Pakis, Kabupaten Magelang - Jawa Tengah</p>
        </div>

        <table class="tabel-identitas">
            <tr>
                <td width="15%">NAMA</td><td width="2%">:</td><td width="43%"><b><?= Html::encode($santri->nama_lengkap) ?></b></td>
                <td width="15%">Kelas</td><td width="2%">:</td><td width="23%"><b><?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?></b></td>
            </tr>
            <tr>
                <td>NIS/NISN</td><td>:</td><td><?= Html::encode($santri->nis) ?> / <?= Html::encode($santri->nisn ?: '-') ?></td>
                <td>Fase</td><td>:</td><td>D</td>
            </tr>
            <tr>
                <td>Madrasah</td><td>:</td><td><?= Html::encode($santri->unit ? $santri->unit->nama_unit : 'MTSS YASPI') ?></td>
                <td>Semester</td><td>:</td><td>Genap</td>
            </tr>
            <tr>
                <td>Alamat</td><td>:</td><td>JL. BALAK NO. 02</td>
                <td>Tahun Ajaran</td><td>:</td><td>2025/2026</td>
            </tr>
        </table>

        <div class="judul-section" style="text-align: center; margin-bottom: 15px;">CAPAIAN HASIL BELAJAR</div>

        <table class="tabel-border">
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="25%">Mata Pelajaran</th>
                    <th width="10%">Nilai Akhir</th>
                    <th width="60%">Capaian Kompetensi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($daftarNilai)): ?>
                    <tr><td colspan="4" style="text-align: center;">Belum ada nilai yang diinput.</td></tr>
                <?php else: ?>
                    <?php $no=1; foreach($daftarNilai as $n): 
                        $nilai = round($n->nilai_akhir);
                        $deskripsi = "Menunjukkan penguasaan yang " . ($nilai >= 90 ? 'sangat baik' : ($nilai >= 80 ? 'baik' : 'cukup baik')) . " dalam memahami materi kompetensi " . Html::encode($n->pengampu->mataPelajaran->nama_mapel ?? '-');
                    ?>
                    <tr>
                        <td style="text-align: center;"><?= $no++ ?></td>
                        <td><?= Html::encode($n->pengampu->mataPelajaran->nama_mapel ?? '-') ?></td>
                        <td style="text-align: center; font-weight: bold;"><?= $nilai ?></td>
                        <td style="font-size: 10pt; line-height: 1.2; padding: 5px 8px;"><?= $deskripsi ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="footer-halaman">
            <span><?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?> <?= Html::encode(strtoupper($santri->nama_lengkap)) ?>_<?= Html::encode($santri->nis) ?></span>
            <span>Halaman 1</span>
        </div>
    </div>

    <div class="rapor-lembar page-break">
        
        <div class="judul-section">Ekstrakurikuler</div>
        <table class="tabel-border">
            <tr>
                <th width="5%">No</th><th width="35%">Kegiatan Ekstrakurikuler</th><th width="15%">Nilai</th><th width="45%">Keterangan</th>
            </tr>
            <tr>
                <td style="text-align: center;">1</td>
                <td><?= Html::encode($ekstra_nama) ?></td>
                <td style="text-align: center;"><?= Html::encode($ekstra_nilai) ?></td>
                <td><?= Html::encode($ekstra_ket) ?></td>
            </tr>
            <tr>
                <td style="text-align: center;">2</td><td></td><td></td><td></td>
            </tr>
        </table>

        <div class="judul-section">Prestasi</div>
        <table class="tabel-border">
            <tr>
                <th width="5%">No</th><th width="45%">Jenis Prestasi</th><th width="50%">Keterangan</th>
            </tr>
            <tr><td style="text-align: center;">1</td><td></td><td></td></tr>
            <tr><td style="text-align: center;">2</td><td></td><td></td></tr>
        </table>

        <div class="judul-section">Ketidakhadiran</div>
        <table class="tabel-absen">
            <tr>
                <td width="40%">Sakit</td><td width="30%" style="text-align: center;"><?= $sakit ?></td><td width="30%">Hari</td>
            </tr>
            <tr>
                <td>Izin</td><td style="text-align: center;"><?= $izin ?></td><td>Hari</td>
            </tr>
            <tr>
                <td>Alpa</td><td style="text-align: center;"><?= $alpa ?></td><td>Hari</td>
            </tr>
        </table>

        <div class="judul-section">Catatan Wali Kelas</div>
        <div class="box-catatan">
            <?= nl2br(Html::encode($catatan_wali)) ?>
        </div>

        <div class="judul-section">Tanggapan Orang Tua/Wali</div>
        <div class="box-catatan" style="min-height: 80px;"></div>

        <div class="judul-section">Keterangan Kenaikan Kelas: <b><?= Html::encode($status_naik) ?></b></div>

        <table class="area-ttd">
            <tr>
                <td>
                    Mengetahui,<br>
                    Orang Tua/Wali
                    <br><br><br><br>
                    ( ..................................... )
                </td>
                <td>
                    <br><br><br><br><br>
                </td>
                <td>
                    Pakis, <?= date('d F Y') ?><br>
                    Wali Kelas
                    <br><br><br><br>
                    <b><?= Html::encode(Yii::$app->user->identity->username == 'admin' ? 'Ustadz Pembimbing' : 'Wali Kelas') ?></b><br>
                    NIP. -
                </td>
            </tr>
            <tr>
                <td colspan="3" style="text-align: center; padding-top: 20px;">
                    Mengetahui<br>
                    Kepala Madrasah
                    <br><br><br><br>
                    <b>Ahmad Syarif Hidayatullah, S.H.I</b><br>
                    NIP. -
                </td>
            </tr>
        </table>

        <div class="footer-halaman">
            <span><?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?> <?= Html::encode(strtoupper($santri->nama_lengkap)) ?>_<?= Html::encode($santri->nis) ?></span>
            <span>Halaman 2</span>
        </div>
    </div>

</body>
</html>