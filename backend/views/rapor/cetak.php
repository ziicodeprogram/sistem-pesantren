<?php
use yii\helpers\Html;
use yii\helpers\Url;

// =========================================================================
// 1. FUNGSI CONVERT GAMBAR KE BASE64 (ANTI-BLANK SAAT DICETAK)
// =========================================================================
$imgToBase64 = function($path) {
    if ($path && file_exists($path)) {
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $data = file_get_contents($path);
        return 'data:image/' . $ext . ';base64,' . base64_encode($data);
    }
    return null;
};

// Ambil Logo Kemenag
$pathKemenag = Yii::getAlias('@webroot/images/logo-kemenag.png');
$urlLogoKemenag = $imgToBase64($pathKemenag);

// =========================================================================
// 2. DETEKSI LOGO UNIT PENDIDIKAN SECARA AGRESIF
// =========================================================================
$unit = $kelasCetak->unit ?? null;
$namaFileLogo = null;

if ($unit) {
    $namaFileLogo = $unit->logo ?? ($unit->foto ?? null);
    
    // Jika kosong, cari dari tabel profil User (Admin Unit terkait)
    if (empty($namaFileLogo)) {
        $semuaUser = \common\models\User::find()->where(['not', ['foto' => null]])->all();
        foreach ($semuaUser as $u) {
            if (($u->unit_id ?? null) == $unit->id || ($u->role ?? '') === 'admin_' . $unit->id) {
                $namaFileLogo = $u->foto;
                break;
            }
        }
        // Kondisi Darurat
        if (empty($namaFileLogo)) {
            $userDarurat = \common\models\User::findOne(10); 
            if ($userDarurat && !empty($userDarurat->foto)) {
                $namaFileLogo = $userDarurat->foto;
            }
        }
    }
}

// Ubah Logo Unit ke Base64
$urlLogoUnit = null;
if (!empty($namaFileLogo)) {
    $pathUnit = Yii::getAlias('@webroot/uploads/profile/' . $namaFileLogo);
    $urlLogoUnit = $imgToBase64($pathUnit);
}

// Foto Santri ke Base64
$urlFotoSantri = null;
if (!empty($santri->foto)) {
    $pathSantri = Yii::getAlias('@webroot/uploads/santri/' . $santri->foto);
    $urlFotoSantri = $imgToBase64($pathSantri);
}

// =========================================================================
// 3. DATA AKADEMIK & PELACAK WALI KELAS
// =========================================================================
$namaSekolah = $unit ? $unit->nama_unit : 'MTSS YASPI';
$alamatSekolah = 'JL. BALAK NO. 02';
$thnAjaran = isset($tahun) ? $tahun : '2025/2026';
$semester = isset($semester) ? $semester : 'Genap'; 
$kepsek = 'Ahmad Syarif Hidayatullah, S.H.I';
$tanggalCetak = 'Pakis, ' . date('d F Y');

// Lacak Nama Wali Kelas Anti-Eror
$walikelas = '______________________';
$nipWali = '-';
if ($kelasCetak) {
    $guruWali = $kelasCetak->wali ?? ($kelasCetak->guru ?? null);
    if (!$guruWali) {
        $kolomPencarian = $kelasCetak->guru_id ?? ($kelasCetak->wali_kelas_id ?? ($kelasCetak->wali_id ?? null));
        if ($kolomPencarian) {
            $guruWali = \common\models\Guru::findOne($kolomPencarian);
        }
    }
    if ($guruWali) {
        $walikelas = $guruWali->nama_lengkap;
        $nipWali = $guruWali->nip;
    }
}

// Hitung Nilai Total
$totalNilai = 0;
if (!empty($daftarNilai)) {
    foreach($daftarNilai as $n) { $totalNilai += round($n->nilai_akhir); }
}

// =========================================================================
// 4. SENSOR PINTAR: DETEKSI JENIS RAPOR & SEMESTER
// =========================================================================
$isMadin = false;
$namaSekolahAtas = strtoupper($namaSekolah);

// Sensor Rapor Madin vs Sekolah Formal
if (stripos($namaSekolah, 'madin') !== false || stripos($namaSekolah, 'diniyah') !== false) {
    $isMadin = true;
    $teksSampul = "LAPORAN HASIL BELAJAR<br>MADRASAH DINIYAH";
    $labelFase = '-'; 
} else {
    $teksSampul = "LAPORAN HASIL BELAJAR<br>" . Html::encode($namaSekolahAtas);
    $labelFase = (stripos($namaSekolah, 'MTs') !== false) ? 'D' : 'E/F';
}

// Sensor Semester
$isGenap = (strtolower($semester) === 'genap' || $semester == '2');
$labelSemester = $isGenap ? '2 (Genap)' : '1 (Ganjil)';
?>
<?php if (!($isMasal ?? false)): ?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak_<?= Html::encode(ucfirst($dokumen)) ?>_<?= Html::encode($santri->nis) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; color: #000; background-color: #555; padding: 20px; font-size: 11pt; }
        .lembar-a4 { width: 210mm; min-height: 297mm; margin: 0 auto 20px auto; background: #fff; padding: 15mm 20mm; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.5); position: relative; }
        
        .tabel-kop { width: 100%; border-bottom: 3px solid #000; padding-bottom: 5px; margin-bottom: 20px; }
        .tabel-kop td { vertical-align: middle; }
        .tabel-kop h4 { margin: 0; font-size: 12pt; font-weight: normal; }
        .tabel-kop h2 { margin: 2px 0; font-size: 15pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        .tabel-kop p { margin: 0; font-size: 9pt; }
        
        .tabel-header { width: 100%; margin-bottom: 20px; font-size: 11pt; }
        .tabel-header td { vertical-align: top; padding: 2px 0; }
        
        .tabel-data { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .tabel-data th, .tabel-data td { border: 1px solid #000; padding: 6px 8px; vertical-align: middle; }
        .tabel-data th { background-color: #f2f2f2; font-weight: bold; text-align: center; }
        
        .judul-sub { font-weight: bold; font-size: 11pt; margin: 15px 0 5px 0; }
        .box-catatan { border: 1px solid #000; padding: 10px; min-height: 60px; margin-bottom: 15px; line-height: 1.4; }
        
        .ttd-grid { width: 100%; margin-top: 30px; }
        .ttd-grid td { text-align: center; vertical-align: top; }
        
        .footer-page { position: absolute; bottom: 15mm; left: 20mm; right: 20mm; display: flex; justify-content: space-between; font-size: 10pt; }
        
        .floating-btn { position: fixed; top: 20px; right: 20px; background: #28a745; color: #fff; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.3); z-index: 999; }
        @media print {
            body { padding: 0 !important; background: #fff !important; }
            .lembar-a4 { margin: 0 auto !important; box-shadow: none !important; border: none !important; padding: 10mm 15mm !important; page-break-after: always !important; break-after: page !important; }
            .floating-btn { display: none !important; }
            @page { size: A4 portrait; margin: 0; }
        }

        .sampul-center { text-align: center; margin-top: 30px; }
        .sampul-center h1 { font-size: 24pt; font-weight: bold; margin-bottom: 30px; letter-spacing: 2px; }
        .sampul-center .logo-box { width: 140px; height: 140px; margin: 35px auto; display: flex; align-items: center; justify-content: center; }
        .identitas-list { width: 100%; border-collapse: collapse; font-size: 12pt; line-height: 1.6; }
        .identitas-list td { padding: 4px 5px; vertical-align: top; }
    </style>
</head>
<body>

    <button class="floating-btn" onclick="window.print()">🖨 Cetak Dokumen</button>
<?php endif; ?>

    <?php if ($dokumen === 'sampul' || $dokumen === 'semua' || $dokumen === 'sampul_identitas'): ?>
    <div class="lembar-a4">
        <!-- ==========================================
             FORMAT 1: SAMPUL RAPOR
             ========================================== -->
            <div class="sampul-center">
                <div style="margin-bottom: 20px;">
                    <img src="<?= $urlLogoKemenag ?>" style="width: 120px;">
                </div>
                <h4 style="margin: 0; font-size: 16pt;">KEMENTERIAN AGAMA REPUBLIK INDONESIA</h4>
                
                <h1 style="margin-top: 50px;"><?= $teksSampul ?></h1>
                
                <div class="logo-box">
                    <?php if ($urlLogoUnit): ?>
                        <img src="<?= $urlLogoUnit ?>" style="max-width: 140px; max-height: 140px; object-fit: contain;">
                    <?php else: ?>
                        <div style="width: 130px; height: 130px; border: 1px dashed #ccc; line-height: 130px; font-size: 10pt; color: #aaa;">Logo Unit</div>
                    <?php endif; ?>
                </div>
                
                <h2 style="font-size: 22pt; margin: 0;"><?= Html::encode(strtoupper($namaSekolah)) ?></h2>
                
                <table style="width: 60%; margin: 50px auto 0 auto; text-align: left; font-size: 14pt; line-height: 1.8;">
                    <tr><td width="35%">NAMA</td><td width="5%">:</td><td><b><?= Html::encode(strtoupper($santri->nama_lengkap)) ?></b></td></tr>
                    <tr><td>NIS MADRASAH</td><td>:</td><td><b><?= Html::encode($santri->nis) ?></b></td></tr>
                    <tr><td>NIS NASIONAL</td><td>:</td><td><b><?= Html::encode($santri->nisn ?: '-') ?></b></td></tr>
                </table>
                
                <div style="margin-top: 70px; font-size: 16pt; font-weight: bold;">
                    <?= Html::encode(strtoupper($namaSekolah)) ?><br>
                    KABUPATEN MAGELANG<br>PROVINSI JAWA TENGAH
                </div>
            </div>
    </div>
    <?php endif; ?>

    <?php if ($dokumen === 'identitas' || $dokumen === 'semua' || $dokumen === 'sampul_identitas'): ?>
    <div class="lembar-a4">
        <!-- ==========================================
             FORMAT 2: IDENTITAS PESERTA DIDIK
             ========================================== -->
        <table class="tabel-kop">
                <tr>
                    <td width="15%" style="text-align: left;">
                        <img src="<?= $urlLogoKemenag ?>" style="width: 80px;">
                    </td>
                    <td width="70%" style="text-align: center;">
                        <h4>KEMENTERIAN AGAMA REPUBLIK INDONESIA</h4>
                        <h2><?= Html::encode(strtoupper($namaSekolah)) ?></h2>
                        <p>Alamat: <?= Html::encode($alamatSekolah) ?>, Kec. Pakis, Kabupaten Magelang - Jawa Tengah</p>
                    </td>
                    <td width="15%" style="text-align: right;">
                        <?php if ($urlLogoUnit): ?>
                            <img src="<?= $urlLogoUnit ?>" style="width: 80px; max-height: 80px; object-fit: contain;">
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            
            <h3 style="text-align: center; text-decoration: underline; margin: 30px 0;">IDENTITAS PESERTA DIDIK</h3>
            
            <table class="identitas-list">
                <tr><td width="5%">1.</td><td width="35%">Nama Peserta Didik</td><td width="2%">:</td><td><b><?= Html::encode(strtoupper($santri->nama_lengkap)) ?></b></td></tr>
                <tr><td>2.</td><td>NIS</td><td>:</td><td><?= Html::encode($santri->nis) ?></td></tr>
                <tr><td>3.</td><td>NISN</td><td>:</td><td><?= Html::encode($santri->nisn ?: '-') ?></td></tr>
                <tr><td>4.</td><td>Tempat Tanggal Lahir</td><td>:</td><td><?= Html::encode($santri->tempat_lahir ?? 'MAGELANG') ?>, <?= $santri->tanggal_lahir ? date('d F Y', strtotime($santri->tanggal_lahir)) : '-' ?></td></tr>
                <tr><td>5.</td><td>Jenis Kelamin</td><td>:</td><td><?= $santri->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
                <tr><td>6.</td><td>Agama</td><td>:</td><td>Islam</td></tr>
                <tr><td>7.</td><td>Status dalam Keluarga</td><td>:</td><td>Anak Kandung</td></tr>
                <tr><td>8.</td><td>Anak ke</td><td>:</td><td>-</td></tr>
                <tr><td>9.</td><td>Alamat Peserta Didik</td><td>:</td><td><?= Html::encode($santri->alamat ?? '-') ?></td></tr>
                <tr><td>10.</td><td>Nomor Telepon Rumah/HP</td><td>:</td><td><?= Html::encode($santri->no_hp ?? '-') ?></td></tr>
                <tr><td>11.</td><td>Sekolah Asal</td><td>:</td><td>-</td></tr>
                <tr><td>12.</td><td>Diterima di sekolah ini</td><td></td><td></td></tr>
                <tr><td></td><td>a. Di kelas</td><td>:</td><td><?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?></td></tr>
                <tr><td></td><td>b. Pada tanggal</td><td>:</td><td>-</td></tr>
                <tr><td>13.</td><td>Nama Orang Tua</td><td></td><td></td></tr>
                <tr><td></td><td>a. Ayah</td><td>:</td><td><?= Html::encode($santri->nama_ayah ?? '-') ?></td></tr>
                <tr><td></td><td>b. Ibu</td><td>:</td><td><?= Html::encode($santri->nama_ibu ?? '-') ?></td></tr>
                <tr><td>14.</td><td>Alamat Orang Tua</td><td>:</td><td><?= Html::encode($santri->alamat ?? '-') ?></td></tr>
                <tr><td>15.</td><td>Pekerjaan Orang Tua</td><td></td><td></td></tr>
                <tr><td></td><td>a. Ayah</td><td>:</td><td><?= Html::encode($santri->pekerjaan_ayah ?? '-') ?></td></tr>
                <tr><td></td><td>b. Ibu</td><td>:</td><td><?= Html::encode($santri->pekerjaan_ibu ?? '-') ?></td></tr>
            </table>

            <table style="width: 100%; margin-top: 40px;">
                <tr>
                    <td width="70%" style="vertical-align: bottom;">
                        <?php if ($urlFotoSantri): ?>
                            <img src="<?= $urlFotoSantri ?>" style="width: 3cm; height: 4cm; object-fit: cover; border: 1px solid #000; padding: 2px; background: #fff;">
                        <?php else: ?>
                            <div style="width: 3cm; height: 4cm; border: 1px solid #000; text-align: center; line-height: 4cm; color: #555;">
                                Foto 3x4
                            </div>
                        <?php endif; ?>
                    </td>
                    <td width="30%" style="text-align: left;">
                        <?= $tanggalCetak ?><br>
                        Kepala Madrasah<br><br><br><br><br>
                        <b><?= $kepsek ?></b><br>NIP. -
                    </td>
                </tr>
            </table>
    </div>
    <?php endif; ?>

    <?php if ($dokumen === 'rekap' || $dokumen === 'rapor' || $dokumen === 'semua'): ?>
    <div class="lembar-a4">
        <!-- ==========================================
             FORMAT 3 & 4: REKAP NILAI & RAPOR LENGKAP
             ========================================== -->
            
            <table class="tabel-kop">
                <tr>
                    <td width="12%" style="text-align: left;">
                        <img src="<?= $urlLogoKemenag ?>" style="width: 75px;">
                    </td>
                    <td width="76%" style="text-align: center;">
                        <h4>KEMENTERIAN AGAMA REPUBLIK INDONESIA</h4>
                        <h2><?= Html::encode(strtoupper($namaSekolah)) ?></h2>
                        <p>Alamat: <?= Html::encode($alamatSekolah) ?>, Kec. Pakis, Kab. Magelang - Jawa Tengah</p>
                    </td>
                    <td width="12%" style="text-align: right;">
                        <?php if ($urlLogoUnit): ?>
                            <img src="<?= $urlLogoUnit ?>" style="width: 75px; max-height: 75px; object-fit: contain;">
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <table class="tabel-header">
                <tr>
                    <td width="15%">NAMA</td><td width="2%">:</td><td width="43%"><b><?= Html::encode(strtoupper($santri->nama_lengkap)) ?></b></td>
                    <td width="15%">Kelas</td><td width="2%">:</td><td width="23%"><b><?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?></b></td>
                </tr>
                <tr>
                    <td>NIS/NISN</td><td>:</td><td><?= Html::encode($santri->nis) ?> / <?= Html::encode($santri->nisn ?: '-') ?></td>
                    <td><?= $isMadin ? 'Tingkat' : 'Fase' ?></td><td>:</td><td><?= $isMadin ? '-' : Html::encode($labelFase) ?></td>
                </tr>
                <tr>
                    <td>Lembaga</td><td>:</td><td><?= Html::encode($namaSekolah) ?></td>
                    <td>Semester</td><td>:</td><td><b><?= Html::encode($labelSemester) ?></b></td>
                </tr>
                <tr>
                    <td>Alamat</td><td>:</td><td><?= Html::encode($alamatSekolah) ?></td>
                    <td>Tahun Ajaran</td><td>:</td><td><b><?= Html::encode($thnAjaran) ?></b></td>
                </tr>
            </table>

            <div style="text-align: center; font-weight: bold; margin-bottom: 15px; font-size: 12pt;">CAPAIAN HASIL BELAJAR</div>

            <table class="tabel-data">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="<?= $dokumen == 'rekap' ? '70%' : '25%' ?>">Mata Pelajaran</th>
                        <th width="10%">Nilai Akhir</th>
                        <?php if($dokumen === 'rapor'): ?><th width="60%">Capaian Kompetensi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($daftarNilai)): ?>
                        <tr><td colspan="<?= $dokumen == 'rekap' ? '3' : '4' ?>" style="text-align: center;">Belum ada nilai terinput.</td></tr>
                    <?php else: ?>
                        <?php $no=1; foreach($daftarNilai as $n): 
                            $nilai = round($n->nilai_akhir);
                            $deskripsi = "Menunjukkan penguasaan yang " . ($nilai >= 90 ? 'sangat baik' : ($nilai >= 80 ? 'baik' : 'cukup baik')) . " dalam " . Html::encode($n->pengampu->mataPelajaran->nama_mapel ?? '-');
                        ?>
                        <tr>
                            <td style="text-align: center;"><?= $no++ ?></td>
                            <td><?= Html::encode($n->pengampu->mataPelajaran->nama_mapel ?? '-') ?></td>
                            <td style="text-align: center; font-weight: bold;"><?= $nilai ?></td>
                            <?php if($dokumen === 'rapor'): ?>
                                <td style="font-size: 10pt; line-height: 1.3; text-align: justify;"><?= $deskripsi ?></td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if($dokumen === 'rekap'): ?>
                        <tr>
                            <td colspan="2" style="text-align: center; font-weight: bold;">Jumlah</td>
                            <td style="text-align: center; font-weight: bold;"><?= $totalNilai ?></td>
                        </tr>
                        <?php endif; ?>
                        
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($dokumen === 'rekap'): ?>
                <table class="ttd-grid" style="margin-top: 50px;">
                    <tr>
                        <td style="text-align: left; padding-left: 50px;">
                            Mengetahui<br>Kepala Madrasah<br><br><br><br><br>
                            <b><?= $kepsek ?></b><br>NIP. -
                        </td>
                        <td style="text-align: right; padding-right: 50px;">
                            <?= $tanggalCetak ?><br>Wali Kelas<br><br><br><br><br>
                            <b><?= Html::encode($walikelas) ?></b><br>NIP. <?= Html::encode($nipWali) ?>
                        </td>
                    </tr>
                </table>
            <?php endif; ?>

            <div class="footer-page">
                <span><?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?> <?= Html::encode(strtoupper($santri->nama_lengkap)) ?>_<?= Html::encode($santri->nisn ?: $santri->nis) ?></span>
                <span>Halaman 1</span>
            </div>
            
            <?php if ($dokumen === 'rapor'): ?>
            <!-- HALAMAN 2 UNTUK RAPOR LENGKAP -->
            <div style="page-break-before: always; padding-top: 10mm;">
                
               
                <!-- ======================================================== -->
                <!-- ========================================================
                     🌟 SUNTIKAN BARU: TABEL EKSTRAKURIKULER (RAW QUERY) 🌟
                     ======================================================== -->
                <div class="judul-sub">Ekstrakurikuler</div>
                <table class="tabel-data">
                    <tr><th width="5%">No</th><th width="35%">Kegiatan Ekstrakurikuler</th><th width="15%">Nilai</th><th width="45%">Keterangan</th></tr>
                    <?php 
                        // MENARIK DATA LANGSUNG DARI DATABASE TANPA MODEL (ANTI-ERROR)
                        $dataEkstraFinal = (new \yii\db\Query())
                            ->select(['ne.nilai', 'ne.keterangan as ket', 'me.nama_ekstra as nama'])
                            ->from('nilai_ekstra ne')
                            ->leftJoin('master_ekstra me', 'me.id = ne.ekstra_id')
                            ->where(['ne.santri_id' => $santri->id])
                            ->all();
                    ?>
                    <?php if(!empty($dataEkstraFinal)): ?>
                        <?php $nx=1; foreach($dataEkstraFinal as $eks): ?>
                        <tr>
                            <td style="text-align:center;"><?= $nx++ ?></td>
                            <td><?= Html::encode($eks['nama'] ?? '-') ?></td>
                            <td style="text-align:center;"><b><?= Html::encode($eks['nilai'] ?? '-') ?></b></td>
                            <td><?= Html::encode($eks['ket'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">-</td></tr>
                    <?php endif; ?>
                </table>

                <div class="judul-sub">Prestasi</div>
                <table class="tabel-data">
                    <tr><th width="5%">No</th><th width="45%">Jenis Prestasi (Tingkat)</th><th width="50%">Keterangan</th></tr>
                    <?php if(!empty($prestasi)): ?>
                        <?php $np=1; foreach($prestasi as $p): ?>
                        <tr>
                            <td style="text-align:center;"><?= $np++ ?></td>
                            <td class="font-weight-bold text-success"><?= Html::encode($p['nama_prestasi']) ?> <i>(<?= Html::encode($p['tingkat']) ?>)</i></td>
                            <td><?= Html::encode($p['keterangan']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align:center;">-</td></tr>
                    <?php endif; ?>
                </table>

                <div class="judul-sub">Ketidakhadiran</div>
                <table class="tabel-data" style="width: 40%;">
                    <tr>
                        <td width="40%">Sakit</td>
                        <td width="30%" style="text-align:center;"><b><?= Html::encode($santri->sakit ?? 0) ?></b></td>
                        <td width="30%">Hari</td>
                    </tr>
                    <tr>
                        <td>Izin</td>
                        <td style="text-align:center;"><b><?= Html::encode($santri->izin ?? 0) ?></b></td>
                        <td>Hari</td>
                    </tr>
                    <tr>
                        <td>Alpa</td>
                        <td style="text-align:center;"><b><?= Html::encode($santri->alpa ?? 0) ?></b></td>
                        <td>Hari</td>
                    </tr>
                </table>

                <div class="judul-sub">Catatan Wali Kelas</div>
                <div class="box-catatan"><?= Html::encode($santri->catatan_wali ?? '-') ?></div>

                <div class="judul-sub">Tanggapan Orang Tua/Wali</div>
                <div class="box-catatan" style="min-height: 80px;"></div>

                <?php if (strtolower($semester) === 'genap' || $semester == '2'): ?>
                    <?php 
                    $statusKenaikan = (isset($santri->is_naik_kelas) && $santri->is_naik_kelas == 1) 
                                      ? 'NAIK ke kelas selanjutnya' 
                                      : 'TINGGAL di kelas saat ini'; 
                    ?>
                    <div class="judul-sub" style="margin-top: 20px;">
                        Keterangan Kenaikan Kelas: <b><?= $statusKenaikan ?></b>
                    </div>
                <?php endif; ?>

                <table class="ttd-grid">
                    <tr>
                        <td width="33%">Mengetahui,<br>Orang Tua/Wali<br><br><br><br><br>( ..................................... )</td>
                        <td width="34%"></td>
                        <td width="33%">
                            <?= $tanggalCetak ?><br>Wali Kelas<br><br><br><br><br>
                            <b><u><?= Html::encode($walikelas) ?></u></b><br>
                            NIP. <?= Html::encode($nipWali) ?>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding-top: 30px;">
                            Mengetahui,<br>Kepala Madrasah<br><br><br><br><br>
                            <b><u><?= $kepsek ?></u></b><br>
                            NIP. -
                        </td>
                    </tr>
                </table>

                <div class="footer-page" style="bottom: -15mm;">
                    <span><?= Html::encode($santri->kelas ? $santri->kelas->nama_kelas : '-') ?> <?= Html::encode(strtoupper($santri->nama_lengkap)) ?>_<?= Html::encode($santri->nisn ?: $santri->nis) ?></span>
                    <span>Halaman 2</span>
                </div>
            </div>
            <?php endif; ?> <!-- Tutup IF dokumen == rapor -->
    </div>
    <?php endif; ?> <!-- Tutup blok IF Utama (Sampul/Identitas/Rekap) -->

<?php if (!($isMasal ?? false)): ?>
</body>
</html>
<?php endif; ?>