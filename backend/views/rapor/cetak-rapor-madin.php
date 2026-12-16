<?php
use yii\helpers\Html;

// =========================================================================
// 1. BASE64 KOP SURAT MADIN (KHUSUS HALAMAN NILAI)
// =========================================================================
$imgToBase64 = function($path) {
    if ($path && file_exists($path)) {
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        return 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($path));
    }
    return null;
};
$urlKopMadin = $imgToBase64(Yii::getAlias('@webroot/images/kop-madin.jpg'));

// =========================================================================
// 2. DETEKSI LOGO UNIT PENDIDIKAN (UNTUK SAMPUL & IDENTITAS)
// =========================================================================
$kelasCetak = $santri->kelasMadin ?? $santri->kelas ?? null; 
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

// Ubah Logo Unit Madin ke Base64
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
// 3. DATA IDENTITAS & WALI KELAS DINAMIS
// =========================================================================
$namaSekolah = 'MADRASAH DINIYAH DARUL HIKMAH KYAI ABDAN';
$alamatSekolah = 'Kabupaten Magelang, Jawa Tengah';
$kepsek = 'K.H Ahmad Aghus Ulinnuha, S.Pd';

$thnAjaran = isset($tahun) ? $tahun : date('Y').'/'.(date('Y')+1);
$semesterStr = isset($semester) ? $semester : 'Genap'; 
$tanggalCetak = 'Magelang, ' . date('d F Y'); 

$namaKelas = $kelasCetak ? $kelasCetak->nama_kelas : '-'; 

$walikelas = '-'; 
$nipWali = '-';
if ($kelasCetak) {
    $guruWali = $kelasCetak->wali ?? $kelasCetak->guru ?? null;
    if (!$guruWali) {
        $idWali = $kelasCetak->guru_id ?? $kelasCetak->wali_kelas_id ?? $kelasCetak->wali_id ?? null;
        if ($idWali) $guruWali = \common\models\Guru::findOne($idWali);
    }
    if ($guruWali) {
        $walikelas = $guruWali->nama_lengkap;
        $nipWali = $guruWali->nip ?? '-';
    }
}

// =========================================================================
// 4. MESIN KATEGORISASI NILAI OTOMATIS MADIN
// =========================================================================
$nilaiTertulis = [];
$nilaiHafalan  = [];
$nilaiPraktek  = [];
$nilaiLain     = [];
$nilaiAlquran  = [];

$totalNilaiTertulis = 0;
$totalNilaiAlquran = 0;

if (!empty($daftarNilai)) {
    foreach ($daftarNilai as $n) {
        $mapel = $n->pengampu->mataPelajaran ?? null;
        if (!$mapel) continue;

        $namaMapel = strtolower($mapel->nama_mapel);
        $kategoriMapel = strtolower($mapel->kategori ?? '');

        if (strpos($namaMapel, 'qur\'an') !== false || strpos($namaMapel, 'makhorijul') !== false || strpos($namaMapel, 'tajwid') !== false && strpos($kategoriMapel, 'quran') !== false) {
            $nilaiAlquran[] = $n;
            $totalNilaiAlquran += (int)round($n->nilai_akhir);
        } elseif (strpos($namaMapel, 'hafalan') !== false || strpos($namaMapel, 'nadhom') !== false || $kategoriMapel == 'hafalan') {
            $nilaiHafalan[] = $n;
        } elseif (strpos($namaMapel, 'praktek') !== false || $kategoriMapel == 'praktek') {
            $nilaiPraktek[] = $n;
        } elseif ($kategoriMapel == 'lain') {
            $nilaiLain[] = $n;
        } else {
            $nilaiTertulis[] = $n;
            $totalNilaiTertulis += (int)round($n->nilai_akhir);
        }
    }
}

// =========================================================================
// 5. DATA DINAMIS MADIN (Absensi & Sikap)
// =========================================================================
$tingkatanQuran = $santri->tingkatan_quran ?? '-';

$absenIdzin = $santri->madin_izin ?? '-';
$absenSakit = $santri->madin_sakit ?? '-';
$absenAlpha = $santri->madin_alpha ?? '-';

$kepribadianAdab     = $santri->madin_adab ?? '-';
$kepribadianDisiplin = $santri->madin_disiplin ?? '-';
$kepribadianRapi     = $santri->madin_rapi ?? '-';
$kepribadianBersih   = $santri->madin_bersih ?? '-';

$nilaiJamaah = $santri->nilai_jamaah ?? '-'; 
$ketJamaah   = $santri->ket_jamaah ?? 'Aktif dalam mengikuti kegiatan Jamaah harian';
$catatanPondok = $santri->madin_catatan ?? ''; 

// =========================================================================
// 6. FUNGSI BANTU HURUF ARAB, ANGKA ARAB & NAMA KITAB
// =========================================================================
$toArabicNum = function($number) {
    if ($number === null || $number === '' || $number === '-') return '-';
    if (!is_numeric($number)) return $number;
    $western = ['0','1','2','3','4','5','6','7','8','9'];
    $eastern = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
    return str_replace($western, $eastern, (string)$number);
};

$toArabicGrade = function($val, $score = null) {
    $v = strtoupper(trim((string)$val));
    if ($v === 'A' || $v === 'أ') return 'أ';
    if ($v === 'B' || $v === 'ب') return 'ب';
    if ($v === 'C' || $v === 'ج') return 'ج';
    if ($v === 'D' || $v === 'د') return 'د';
    if ($score !== null && is_numeric($score)) {
        if ($score >= 85) return 'أ';
        if ($score >= 70) return 'ب';
        if ($score >= 60) return 'ج';
        return 'د';
    }
    return 'ب'; // default lazim untuk sikap santri di Madin
};

$getKitabMapel = function($mapel) {
    if (!empty($mapel->nama_kitab) && trim($mapel->nama_kitab) !== '-') {
        return $mapel->nama_kitab;
    }
    $nama = strtolower($mapel->nama_mapel ?? '');
    if (strpos($nama, 'tajwid') !== false) return 'فتح المنان';
    if (strpos($nama, 'fiqih') !== false || strpos($nama, 'safina') !== false) return 'سفينة النجا';
    if (strpos($nama, 'akhla') !== false || strpos($nama, 'taisir') !== false) return 'تيسير الخلاق';
    if (strpos($nama, 'nahwu') !== false || strpos($nama, 'jurum') !== false) return 'متن الآجرومية';
    if (strpos($nama, 'shorof') !== false || strpos($nama, 'amtsilah') !== false) return 'الأمثلة التصريفية';
    if (strpos($nama, 'tauhid') !== false || strpos($nama, 'aqid') !== false) return 'عقيدة العوام';
    if (strpos($nama, 'sulam') !== false || strpos($nama, 'taufik') !== false) return 'سلم التوفيق';
    if (strpos($nama, 'hafalan') !== false || strpos($nama, 'nadhom') !== false) return 'عقيدة العوام';
    if (strpos($nama, 'praktek') !== false || strpos($nama, 'wudhu') !== false || strpos($nama, 'sholat') !== false) return 'ازالة النجاسة';
    return '-';
};

// Fallback Peringkat jika tidak dilempar langsung dari Controller
if (!isset($ranking) || $ranking === '-' || !isset($totalSiswaKelas) || $totalSiswaKelas <= 0) {
    $targetKelasId = $kelasCetak ? $kelasCetak->id : ($santri->kelas_madin_id ?: $santri->kelas_id);
    if ($targetKelasId) {
        $cIds = \common\models\Santri::find()->select('id')->where(['or', ['kelas_madin_id' => $targetKelasId], ['kelas_id' => $targetKelasId]])->andWhere(['status_aktif' => 1])->column();
        if (!in_array($santri->id, $cIds)) $cIds[] = $santri->id;
        $totalSiswaKelas = count($cIds);
        
        $skorMap = array_fill_keys($cIds, 0.0);
        $nilaiRows = \common\models\Nilai::find()
            ->select(['nilai.santri_id', 'SUM(nilai.nilai_akhir) AS total_nilai'])
            ->joinWith(['pengampu'], false)
            ->where(['nilai.santri_id' => $cIds, 'pengampu.unit_id' => 3])
            ->groupBy(['nilai.santri_id'])
            ->asArray()
            ->all();
        foreach ($nilaiRows as $nRow) {
            $skorMap[(int)$nRow['santri_id']] = (float)$nRow['total_nilai'];
        }
        arsort($skorMap);
        $rankPos = 1;
        $prevS = null;
        $r = 1;
        foreach ($skorMap as $cid => $sc) {
            if ($prevS !== null && $sc < $prevS) $r = $rankPos;
            if ($cid == $santri->id) { $ranking = $r; break; }
            $prevS = $sc;
            $rankPos++;
        }
    } else {
        $ranking = 1;
        $totalSiswaKelas = 1;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= Html::encode(ucfirst($dokumen)) ?>_Madin_<?= Html::encode($santri->nis) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Times New Roman', Times, serif; color: #000; background-color: #555; padding: 20px; font-size: 11pt; margin: 0; }
        .lembar-a4 { width: 210mm; min-height: 297mm; margin: 0 auto 30mm auto; background: #fff; padding: 12mm 18mm; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.5); position: relative; }
        
        .tabel-kop { width: 100%; border-bottom: 3px solid #000; padding-bottom: 5px; margin-bottom: 20px; }
        .tabel-kop td { vertical-align: middle; }
        .tabel-kop h4 { margin: 0; font-size: 12pt; font-weight: bold; }
        .tabel-kop h2 { margin: 2px 0; font-size: 15pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        .tabel-kop p { margin: 0; font-size: 10pt; }
        
        .tabel-header { width: 100%; margin-bottom: 8px; font-size: 10.5pt; font-weight: bold; }
        .tabel-header td { padding: 2px 0; vertical-align: middle; }
        
        .tabel-data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .tabel-data th, .tabel-data td { border: 1px solid #000; padding: 4.5px 6px; vertical-align: middle; font-size: 10.5pt; }
        .tabel-data th { font-weight: bold; text-align: center; background-color: #f2f2f2; }
        
        .tabel-kecil { width: 100%; border-collapse: collapse; }
        .tabel-kecil th, .tabel-kecil td { border: 1px solid #000; padding: 4px; text-align: center; font-weight: bold; }
        
        .arab { font-size: 13pt; font-family: "Amiri", "Traditional Arabic", serif; font-weight: bold; line-height: 1.25; }
        .footer-page { position: absolute; bottom: 8mm; left: 18mm; right: 18mm; display: flex; justify-content: space-between; font-size: 10pt; font-style: italic; }
        
        /* CLASS KHUSUS SAMPUL & IDENTITAS */
        .sampul-center { text-align: center; margin-top: 20px; }
        .sampul-center h1 { font-size: 20pt; font-weight: bold; margin-bottom: 25px; letter-spacing: 2px; }
        .sampul-center h3.yayasan { font-size: 16pt; font-weight: bold; margin: 0; padding-top: 30px;}
        .sampul-center h2.sekolah { font-size: 18pt; margin: 0; font-weight: bold;}
        
        /* 🌟 FIX: KOTAK LOGO DIBESARKAN 🌟 */
        .sampul-center .logo-box { width: 180px; height: 180px; margin: 40px auto; display: flex; align-items: center; justify-content: center; }
        
        .identitas-list { width: 100%; border-collapse: collapse; font-size: 12pt; line-height: 1.6; }
        .identitas-list td { padding: 4px 5px; vertical-align: top; }

        .print-box { text-align: center; background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 210mm; margin: 0 auto 20px auto; }
        .btn-print { background: #28a745; color: #fff; border: none; padding: 10px 25px; font-size: 16px; font-weight: bold; border-radius: 5px; cursor: pointer; box-shadow: 0 2px 4px rgba(0,0,0,0.2); transition: 0.3s; }
        
        @media print { 
            body { padding: 0 !important; background: #fff !important; } 
            .lembar-a4 { margin: 0 auto !important; box-shadow: none !important; border: none !important; padding: 10mm 15mm !important; page-break-after: always !important; break-after: page !important; } 
            .print-box { display: none !important; } 
            @page { size: A4 portrait; margin: 0; } 
        }
    </style>
<?php if (!($isMasal ?? false)): ?>
</head>
<body>

<div class="print-box">
    <button onclick="window.print()" class="btn-print">🖨 Cetak Dokumen Rapor</button>
    <p style="margin: 8px 0 0 0; font-size: 12px; color: #666;">Klik tombol di atas untuk mencetak. (Pastikan kertas diset A4)</p>
</div>
<?php endif; ?>

<!-- ================================================== -->
<!-- 🌟 SAMPUL RAPOR MADIN 🌟 -->
<!-- ================================================== -->
<?php if ($dokumen === 'sampul' || $dokumen === 'semua' || $dokumen === 'sampul_identitas'): ?>
    <div class="lembar-a4 sampul-center">
        
        <h3 class="yayasan">YAYASAN PONDOK PESANTREN</h3>
        
        <h1 style="margin-top: 40px;">LAPORAN HASIL BELAJAR<br>MADRASAH DINIYAH</h1>
        
        <!-- Logo Murni Akun Madin (Dibesarkan ke 180px) -->
        <div class="logo-box">
            <?php if ($urlLogoUnit): ?>
                <img src="<?= $urlLogoUnit ?>" style="max-width: 180px; max-height: 180px; object-fit: contain;">
            <?php else: ?>
                <div style="width: 170px; height: 170px; border: 1px dashed #ccc; line-height: 170px; font-size: 10pt; color: #aaa;">Logo Madin</div>
            <?php endif; ?>
        </div>
        
        <h2 class="sekolah"><?= strtoupper($namaSekolah) ?></h2>
        
        <!-- Kotak Biodata Siswa (Dirapikan porsinya) -->
        <table style="width: 60%; margin: 40px auto 0 auto; text-align: left; font-size: 13pt; line-height: 1.8;">
            <tr><td width="35%">NAMA SANTRI</td><td width="5%">:</td><td><b style="font-size: 14pt;"><?= Html::encode(strtoupper($santri->nama_lengkap)) ?></b></td></tr>
            <tr><td>NIS MADRASAH</td><td>:</td><td><b><?= Html::encode($santri->nis) ?></b></td></tr>
            <tr><td>NIS NASIONAL</td><td>:</td><td><b><?= Html::encode($santri->nisn ?: '-') ?></b></td></tr>
        </table>
        
        <div style="margin-top: 80px; font-size: 14pt; font-weight: bold;">
            <?= Html::encode(strtoupper($namaSekolah)) ?><br>
            KABUPATEN MAGELANG<br>PROVINSI JAWA TENGAH
        </div>
    </div>
<?php endif; ?>

<!-- ================================================== -->
<!-- 🌟 IDENTITAS RAPOR MADIN 🌟 -->
<!-- ================================================== -->
<?php if ($dokumen === 'identitas' || $dokumen === 'semua' || $dokumen === 'sampul_identitas'): ?>
    <div class="lembar-a4">
        
        <!-- KOP IDENTITAS TANPA KEMENAG -->
        <table class="tabel-kop">
            <tr>
                <td width="20%" style="text-align: left; padding-left: 10px;">
                    <!-- Logo Madin dipindah ke kiri menggantikan Kemenag -->
                    <?php if ($urlLogoUnit): ?>
                        <img src="<?= $urlLogoUnit ?>" style="width: 80px; max-height: 80px; object-fit: contain;">
                    <?php endif; ?>
                </td>
                <td width="60%" style="text-align: center;">
                    <h4>YAYASAN PONDOK PESANTREN</h4>
                    <h2><?= Html::encode(strtoupper($namaSekolah)) ?></h2>
                    <p><?= Html::encode($alamatSekolah) ?></p>
                </td>
                <td width="20%" style="text-align: right;">
                    <!-- Kosong di kanan agar seimbang -->
                </td>
            </tr>
        </table>
        
        <h3 style="text-align: center; text-decoration: underline; margin: 25px 0;">IDENTITAS PESERTA DIDIK</h3>
        
        <table class="identitas-list">
            <tr><td width="5%">1.</td><td width="35%">Nama Peserta Didik</td><td width="2%">:</td><td><b><?= Html::encode(strtoupper($santri->nama_lengkap)) ?></b></td></tr>
            <tr><td>2.</td><td>NIS / NISN</td><td>:</td><td><?= Html::encode($santri->nis) ?> <?= $santri->nisn ? ' / ' . Html::encode($santri->nisn) : '' ?></td></tr>
            <tr><td>3.</td><td>Tempat Tanggal Lahir</td><td>:</td><td><?= Html::encode($santri->tempat_lahir ?? 'MAGELANG') ?>, <?= $santri->tanggal_lahir ? date('d F Y', strtotime($santri->tanggal_lahir)) : '-' ?></td></tr>
            <tr><td>4.</td><td>Jenis Kelamin</td><td>:</td><td><?= $santri->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
            <tr><td>5.</td><td>Agama</td><td>:</td><td>Islam</td></tr>
            <tr><td>6.</td><td>Status dalam Keluarga</td><td>:</td><td>Anak Kandung</td></tr>
            <tr><td>7.</td><td>Anak ke</td><td>:</td><td>-</td></tr>
            <tr><td>8.</td><td>Alamat Peserta Didik</td><td>:</td><td><?= Html::encode($santri->alamat ?? '-') ?></td></tr>
            <tr><td>9.</td><td>Nomor Telepon Rumah/HP</td><td>:</td><td><?= Html::encode($santri->no_hp ?? '-') ?></td></tr>
            <tr><td>10.</td><td>Sekolah Asal</td><td>:</td><td>-</td></tr>
            <tr><td>11.</td><td>Diterima di Madrasah ini</td><td></td><td></td></tr>
            <tr><td></td><td>a. Di kelas</td><td>:</td><td><?= Html::encode($namaKelas) ?></td></tr>
            <tr><td></td><td>b. Pada tanggal</td><td>:</td><td>-</td></tr>
            <tr><td>12.</td><td>Nama Orang Tua</td><td></td><td></td></tr>
            <tr><td></td><td>a. Ayah</td><td>:</td><td><?= Html::encode($santri->nama_ayah ?? '-') ?></td></tr>
            <tr><td></td><td>b. Ibu</td><td>:</td><td><?= Html::encode($santri->nama_ibu ?? '-') ?></td></tr>
            <tr><td>13.</td><td>Alamat Orang Tua</td><td>:</td><td><?= Html::encode($santri->alamat_ortu ?? $santri->alamat ?? '-') ?></td></tr>
            <tr><td>14.</td><td>Pekerjaan Orang Tua</td><td></td><td></td></tr>
            <tr><td></td><td>a. Ayah</td><td>:</td><td><?= Html::encode($santri->pekerjaan_ayah ?? '-') ?></td></tr>
            <tr><td></td><td>b. Ibu</td><td>:</td><td><?= Html::encode($santri->pekerjaan_ibu ?? '-') ?></td></tr>
        </table>

        <table style="width: 100%; margin-top: 40px;">
            <tr>
                <td width="65%" style="vertical-align: bottom; padding-left: 10px;">
                    <?php if ($urlFotoSantri): ?>
                        <img src="<?= $urlFotoSantri ?>" style="width: 3cm; height: 4cm; object-fit: cover; border: 1px solid #000; padding: 2px; background: #fff;">
                    <?php else: ?>
                        <div style="width: 3cm; height: 4cm; border: 1px solid #000; text-align: center; line-height: 4cm; color: #555;">
                            Foto 3x4
                        </div>
                    <?php endif; ?>
                </td>
                <td width="35%" style="text-align: left;">
                    <?= $tanggalCetak ?><br>
                    Kepala Madrasah<br><br><br><br><br>
                    <b><?= $kepsek ?></b><br>NIP. -
                </td>
            </tr>
        </table>
    </div>
<?php endif; ?>

<!-- ================================================== -->
<!-- 🌟 ISI RAPOR MADIN (NILAI, SIKAP, & ABSENSI) 🌟 -->
<!-- ================================================== -->
<?php if ($dokumen === 'rapor' || $dokumen === 'semua' || !in_array($dokumen, ['sampul', 'identitas', 'sampul_identitas'])): ?>
    <div class="lembar-a4">
        
        <!-- HEADER MENGGUNAKAN KOP PANJANG (KHUSUS HALAMAN NILAI) -->
        <?php if($urlKopMadin): ?> 
            <img src="<?= $urlKopMadin ?>" style="width: 100%; margin-bottom: 8px;"> 
        <?php endif; ?>

        <table class="tabel-header">
            <tr>
                <td style="width: 8%;">Nama</td><td style="width: 2%;">:</td><td style="width: 50%;"><b><?= Html::encode($santri->nama_lengkap) ?></b></td>
                <td style="width: 10%;">Kelas</td><td style="width: 2%;">:</td><td style="width: 28%;"><b><?= Html::encode($namaKelas) ?></b></td>
            </tr>
            <tr>
                <td>NIS</td><td>:</td><td><?= Html::encode($santri->nis) ?></td>
                <td>Sem / T.A</td><td>:</td><td><b><?= Html::encode($semesterStr) ?></b> / <?= Html::encode($thnAjaran) ?></td>
            </tr>
        </table>
        
        <div style="border-top: 1px solid #000; border-bottom: 2px solid #000; height: 2px; margin-bottom: 10px;"></div>

        <div class="judul-rapor" style="text-align: center; font-size: 13pt; font-weight: bold; margin-bottom: 12px; letter-spacing: 0.5px;">LAPORAN HASIL BELAJAR SANTRI</div>

        <!-- TABEL NILAI 5 KOLOM (NO, MATERI, NILAI, KITAB, SIKAP) -->
        <table class="tabel-data">
            <thead>
                <tr style="background-color: #f2f2f2;">
                    <th colspan="2" style="width: 9%; text-align: center;">No</th>
                    <th style="width: 37%; text-align: center;">Materi</th>
                    <th style="width: 13%; text-align: center;">Nilai</th>
                    <th style="width: 29%; text-align: center; font-family: 'Amiri', 'Traditional Arabic', serif; font-size: 13pt;">كتب</th>
                    <th style="width: 12%; text-align: center;">Sikap</th>
                </tr>
            </thead>
            <tbody>
                <!-- A. Tertulis ( المكتوب ) -->
                <?php
                $minRowsA = 5;
                $totalRowsA = max(count($nilaiTertulis), $minRowsA);
                $rowspanA = $totalRowsA + 1;
                ?>
                <tr>
                    <td rowspan="<?= $rowspanA ?>" align="center" style="font-weight: bold; font-size: 11pt; vertical-align: middle; width: 4%;">A</td>
                    <td colspan="5" align="center" style="font-weight: bold; padding: 4px;">Tertulis ( المكتوب )</td>
                </tr>
                <?php for ($i = 0; $i < $totalRowsA; $i++): ?>
                    <?php if ($i < count($nilaiTertulis)): 
                        $n = $nilaiTertulis[$i];
                        $mapel = $n->pengampu->mataPelajaran ?? null;
                        $namaMapel = $mapel ? $mapel->nama_mapel : '-';
                        $namaKitab = $mapel ? $getKitabMapel($mapel) : '-';
                        $sikapMapel = $toArabicGrade($n->grade ?? $kepribadianAdab, $n->nilai_akhir);
                    ?>
                    <tr>
                        <td align="center" style="width: 5%;"><?= $i + 1 ?></td>
                        <td><?= Html::encode($namaMapel) ?></td>
                        <td align="center"><b><?= round($n->nilai_akhir) ?></b></td>
                        <td align="center" class="arab"><?= $namaKitab ?></td>
                        <td align="center" class="arab"><b><?= $sikapMapel ?></b></td>
                    </tr>
                    <?php else: ?>
                    <tr>
                        <td align="center" style="width: 5%;"><?= $i + 1 ?></td>
                        <td>&nbsp;</td>
                        <td align="center">&nbsp;</td>
                        <td align="center">&nbsp;</td>
                        <td align="center">&nbsp;</td>
                    </tr>
                    <?php endif; ?>
                <?php endfor; ?>

                <!-- B. Hafalan (المحافظة) -->
                <?php
                $minRowsB = 2;
                $totalRowsB = max(count($nilaiHafalan), $minRowsB);
                $rowspanB = $totalRowsB + 1;
                ?>
                <tr>
                    <td rowspan="<?= $rowspanB ?>" align="center" style="font-weight: bold; font-size: 11pt; vertical-align: middle; width: 4%;">B</td>
                    <td colspan="5" align="center" style="font-weight: bold; padding: 4px;">Hafalan (المحافظة)</td>
                </tr>
                <?php for ($i = 0; $i < $totalRowsB; $i++): ?>
                    <?php if ($i < count($nilaiHafalan)): 
                        $n = $nilaiHafalan[$i];
                        $mapel = $n->pengampu->mataPelajaran ?? null;
                        $namaMapel = $mapel ? $mapel->nama_mapel : 'Nadhom Kitab';
                        $namaKitab = $mapel ? $getKitabMapel($mapel) : 'عقيدة العوام';
                        $sikapMapel = $toArabicGrade($n->grade ?? $kepribadianAdab, $n->nilai_akhir);
                    ?>
                    <tr>
                        <td align="center" style="width: 5%;"><?= $i + 1 ?></td>
                        <td><?= Html::encode($namaMapel) ?></td>
                        <td align="center"><b><?= Html::encode(!empty($n->grade) ? $n->grade : round($n->nilai_akhir)) ?></b></td>
                        <td align="center" class="arab"><?= Html::encode($namaKitab) ?></td>
                        <td align="center" class="arab"><b><?= $sikapMapel ?></b></td>
                    </tr>
                    <?php else: ?>
                    <tr>
                        <td align="center" style="width: 5%;"><?= $i + 1 ?></td>
                        <td>&nbsp;</td>
                        <td align="center">&nbsp;</td>
                        <td align="center">&nbsp;</td>
                        <td align="center">&nbsp;</td>
                    </tr>
                    <?php endif; ?>
                <?php endfor; ?>

                <!-- C. Praktek (السلوك) -->
                <?php
                $minRowsC = 1;
                $totalRowsC = max(count($nilaiPraktek), $minRowsC);
                $rowspanC = $totalRowsC + 1;
                ?>
                <tr>
                    <td rowspan="<?= $rowspanC ?>" align="center" style="font-weight: bold; font-size: 11pt; vertical-align: middle; width: 4%;">C</td>
                    <td colspan="5" align="center" style="font-weight: bold; padding: 4px;">Praktek (السلوك)</td>
                </tr>
                <?php for ($i = 0; $i < $totalRowsC; $i++): ?>
                    <?php if ($i < count($nilaiPraktek)): 
                        $n = $nilaiPraktek[$i];
                        $mapel = $n->pengampu->mataPelajaran ?? null;
                        $namaMapel = $mapel ? $mapel->nama_mapel : 'Praktek Ibadah';
                        $namaKitab = $mapel ? $getKitabMapel($mapel) : 'ازالة النجاسة';
                        $sikapMapel = $toArabicGrade($n->grade ?? $kepribadianAdab, $n->nilai_akhir);
                    ?>
                    <tr>
                        <td align="center" style="width: 5%;"><?= $i + 1 ?></td>
                        <td><?= Html::encode($namaMapel) ?></td>
                        <td align="center"><b><?= Html::encode(!empty($n->grade) ? $n->grade : round($n->nilai_akhir)) ?></b></td>
                        <td align="center" class="arab"><?= Html::encode($namaKitab) ?></td>
                        <td align="center" class="arab"><b><?= $sikapMapel ?></b></td>
                    </tr>
                    <?php else: ?>
                    <tr>
                        <td align="center" style="width: 5%;"><?= $i + 1 ?></td>
                        <td>&nbsp;</td>
                        <td align="center">&nbsp;</td>
                        <td align="center">&nbsp;</td>
                        <td align="center">&nbsp;</td>
                    </tr>
                    <?php endif; ?>
                <?php endfor; ?>

                <!-- D. Lain Lain (اخرى) -->
                <?php
                $minRowsD = 1;
                $totalRowsD = max(count($nilaiLain), $minRowsD);
                $rowspanD = $totalRowsD + 1;
                ?>
                <tr>
                    <td rowspan="<?= $rowspanD ?>" align="center" style="font-weight: bold; font-size: 11pt; vertical-align: middle; width: 4%;">D</td>
                    <td colspan="5" align="center" style="font-weight: bold; padding: 4px;">Lain Lain (اخرى)</td>
                </tr>
                <?php for ($i = 0; $i < $totalRowsD; $i++): ?>
                    <?php if ($i < count($nilaiLain)): 
                        $n = $nilaiLain[$i];
                        $mapel = $n->pengampu->mataPelajaran ?? null;
                        $namaMapel = $mapel ? $mapel->nama_mapel : '-';
                        $namaKitab = $mapel ? $getKitabMapel($mapel) : '-';
                        $sikapMapel = $toArabicGrade($n->grade ?? $kepribadianAdab, $n->nilai_akhir);
                    ?>
                    <tr>
                        <td align="center" style="width: 5%;"><?= $i + 1 ?></td>
                        <td><?= Html::encode($namaMapel) ?></td>
                        <td align="center"><b><?= Html::encode(!empty($n->grade) ? $n->grade : round($n->nilai_akhir)) ?></b></td>
                        <td align="center" class="arab"><?= Html::encode($namaKitab) ?></td>
                        <td align="center" class="arab"><b><?= $sikapMapel ?></b></td>
                    </tr>
                    <?php else: ?>
                    <tr>
                        <td align="center" style="width: 5%;"><?= $i + 1 ?></td>
                        <td>&nbsp;</td>
                        <td align="center">&nbsp;</td>
                        <td align="center">&nbsp;</td>
                        <td align="center">&nbsp;</td>
                    </tr>
                    <?php endif; ?>
                <?php endfor; ?>

                <!-- Baris Jumlah / Total -->
                <tr>
                    <td colspan="3" align="center" style="font-weight: bold; font-size: 11pt;">Jumlah</td>
                    <td align="center" style="font-weight: bold; font-size: 11pt;"><?= $totalNilaiTertulis ?></td>
                    <td colspan="2" align="center" style="font-weight: bold; font-family: 'Amiri', 'Traditional Arabic', serif; font-size: 13pt;">المجموع</td>
                </tr>
            </tbody>
        </table>

        <!-- 🌟 KOTAK PERINGKAT (RANKING) DI KELAS 🌟 -->
        <table class="tabel-peringkat" style="width: 100%; border: 1px solid #000; border-collapse: collapse; margin-top: 5px; margin-bottom: 8px; background-color: #f2f2f2;">
            <tr>
                <td style="border: 1px solid #000; padding: 5px 12px; font-weight: bold; width: 28%; font-size: 11pt;">Peringkat</td>
                <td style="border: 1px solid #000; padding: 5px 8px; text-align: center; font-weight: bold; width: 12%; font-size: 12pt;"><?= $ranking ?></td>
                <td style="border: 1px solid #000; padding: 5px 8px; text-align: center; font-weight: bold; width: 8%; font-family: 'Amiri', 'Traditional Arabic', serif; font-size: 13pt;">من</td>
                <td style="border: 1px solid #000; padding: 5px 8px; text-align: center; font-weight: bold; width: 12%; font-size: 12pt;"><?= $totalSiswaKelas ?></td>
                <td style="border: 1px solid #000; padding: 5px 12px; text-align: right; font-weight: bold; width: 40%; font-family: 'Amiri', 'Traditional Arabic', serif; font-size: 13pt;">: الترتيب</td>
            </tr>
        </table>

        <!-- 🌟 KOTAK CATATAN USTADZ/AH 🌟 -->
        <table class="tabel-catatan" style="width: 100%; border: 1px solid #000; border-collapse: collapse; margin-bottom: 10px;">
            <tr>
                <td style="border-bottom: 1px solid #000; padding: 4px 10px; font-weight: bold; width: 50%; font-size: 11pt;">Catatan Ustadz/ah</td>
                <td style="border-bottom: 1px solid #000; padding: 4px 10px; text-align: right; font-weight: bold; width: 50%; font-family: 'Amiri', 'Traditional Arabic', serif; font-size: 12pt;">ملاحظات المعلم</td>
            </tr>
            <tr>
                <td colspan="2" style="padding: 8px 12px; min-height: 45px; height: 45px; vertical-align: top; font-style: italic; font-size: 10.5pt;">
                    <?= !empty($catatanPondok) ? Html::encode($catatanPondok) : '&nbsp;' ?>
                </td>
            </tr>
        </table>

        <!-- 🌟 TABEL KETIDAKHADIRAN & KEPRIBADIAN (BERDAMPINGAN) 🌟 -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
            <tr>
                <!-- TABEL KETIDAKHADIRAN -->
                <td style="width: 48%; vertical-align: top;">
                    <table class="tabel-data" style="width: 100%; margin: 0;">
                        <thead>
                            <tr style="background-color: #f2f2f2;">
                                <th colspan="6" style="padding: 4px; font-weight: bold; text-align: center;">Ketidakhadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="width: 32%; padding: 3px 8px;">Idzin</td>
                                <td style="width: 5%; text-align: center;">:</td>
                                <td style="width: 15%; text-align: center; font-weight: bold;"><?= $absenIdzin !== '-' ? $absenIdzin : '-' ?></td>
                                <td style="width: 15%; text-align: center; font-weight: bold; font-family: 'Amiri', serif; font-size: 12pt;"><?= $toArabicNum($absenIdzin) ?></td>
                                <td style="width: 5%; text-align: center;">:</td>
                                <td style="width: 28%; text-align: right; padding-right: 8px; font-family: 'Amiri', serif; font-size: 12pt; font-weight: bold;">إذن</td>
                            </tr>
                            <tr>
                                <td style="padding: 3px 8px;">Tanpa Izin</td>
                                <td style="text-align: center;">:</td>
                                <td style="text-align: center; font-weight: bold;"><?= $absenAlpha !== '-' ? $absenAlpha : '-' ?></td>
                                <td style="text-align: center; font-weight: bold; font-family: 'Amiri', serif; font-size: 12pt;"><?= $toArabicNum($absenAlpha) ?></td>
                                <td style="text-align: center;">:</td>
                                <td style="text-align: right; padding-right: 8px; font-family: 'Amiri', serif; font-size: 12pt; font-weight: bold;">غياب</td>
                            </tr>
                            <tr>
                                <td style="padding: 3px 8px;">Sakit</td>
                                <td style="text-align: center;">:</td>
                                <td style="text-align: center; font-weight: bold;"><?= $absenSakit !== '-' ? $absenSakit : '-' ?></td>
                                <td style="text-align: center; font-weight: bold; font-family: 'Amiri', serif; font-size: 12pt;"><?= $toArabicNum($absenSakit) ?></td>
                                <td style="text-align: center;">:</td>
                                <td style="text-align: right; padding-right: 8px; font-family: 'Amiri', serif; font-size: 12pt; font-weight: bold;">مريض</td>
                            </tr>
                        </tbody>
                    </table>
                </td>

                <!-- SPASI ANTARA DUA TABEL -->
                <td style="width: 4%;"></td>

                <!-- TABEL KEPRIBADIAN -->
                <td style="width: 48%; vertical-align: top;">
                    <table class="tabel-data" style="width: 100%; margin: 0;">
                        <thead>
                            <tr style="background-color: #f2f2f2;">
                                <th colspan="3" style="padding: 4px; font-weight: bold; text-align: center;">Kepribadian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="width: 25%; text-align: center; font-weight: bold; font-family: 'Amiri', serif; font-size: 13pt;"><?= $toArabicGrade($kepribadianAdab) ?></td>
                                <td style="width: 8%; text-align: center;">:</td>
                                <td style="width: 67%; text-align: right; padding-right: 12px; font-weight: bold;">Adab</td>
                            </tr>
                            <tr>
                                <td style="text-align: center; font-weight: bold; font-family: 'Amiri', serif; font-size: 13pt;"><?= $toArabicGrade($kepribadianDisiplin) ?></td>
                                <td style="text-align: center;">:</td>
                                <td style="text-align: right; padding-right: 12px; font-weight: bold;">Kedisiplinan</td>
                            </tr>
                            <tr>
                                <td style="text-align: center; font-weight: bold; font-family: 'Amiri', serif; font-size: 13pt;"><?= $toArabicGrade($kepribadianRapi) ?></td>
                                <td style="text-align: center;">:</td>
                                <td style="text-align: right; padding-right: 12px; font-weight: bold;">Kerapian</td>
                            </tr>
                            <tr>
                                <td style="text-align: center; font-weight: bold; font-family: 'Amiri', serif; font-size: 13pt;"><?= $toArabicGrade($kepribadianBersih) ?></td>
                                <td style="text-align: center;">:</td>
                                <td style="text-align: right; padding-right: 12px; font-weight: bold;">Kebersihan</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
        
        <div class="footer-page">
            <span><?= Html::encode($namaKelas) ?>_<?= Html::encode($santri->nama_lengkap) ?></span>
            <span>Halaman 1</span>
        </div>
    </div>

    <!-- HALAMAN 2 (QUR'AN, JAMAAH & CATATAN) -->
    <div class="lembar-a4">
        
        <table class="tabel-header" style="margin-bottom: 25px;">
            <tr>
                <td width="12%">Nama</td><td width="2%">:</td><td width="46%"><b><?= Html::encode($santri->nama_lengkap) ?></b></td>
                <td width="15%">Kelas</td><td width="2%">:</td><td width="23%"><b><?= Html::encode($namaKelas) ?></b></td>
            </tr>
            <tr>
                <td>NIS</td><td>:</td><td><?= Html::encode($santri->nis) ?></td>
                <td>Sem / T.A</td><td>:</td><td><b><?= Html::encode($semesterStr) ?></b> / <?= Html::encode($thnAjaran) ?></td>
            </tr>
        </table>

        <!-- Al-Qur'an -->
        <table class="tabel-data">
            <tr>
                <th width="30%" align="left" style="background:#fff; border-right:none; font-size: 13pt;">Al-Qur'an</th>
                <th width="70%" align="left" style="background:#fff; border-left:none;">Tingkatan : <b><?= Html::encode($tingkatanQuran) ?></b></th>
            </tr>
        </table>
        
        <table class="tabel-data" style="margin-top: -16px;">
            <tr><th width="5%">No</th><th width="45%">Kriteria Penilaian</th><th width="15%">Nilai</th><th width="35%">Keterangan</th></tr>
            <?php if(empty($nilaiAlquran)): ?><tr><td colspan="4" align="center" style="font-style: italic;">Belum ada nilai Al-Qur'an</td></tr>
            <?php else: $no=1; foreach($nilaiAlquran as $n): ?>
                <tr>
                    <td align="center"><?= $no++ ?></td>
                    <td><?= Html::encode($n->pengampu->mataPelajaran->nama_mapel) ?></td>
                    <td align="center"><b><?= round($n->nilai_akhir) ?></b></td>
                    <td><?= $n->nilai_akhir >= 90 ? 'Sangat Baik' : ($n->nilai_akhir >= 80 ? 'Baik' : 'Cukup') ?></td>
                </tr>
            <?php endforeach; ?>
                <tr><td colspan="2" align="center" style="font-weight:bold;">Jumlah</td><td align="center" style="font-weight:bold;"><?= $totalNilaiAlquran ?></td><td style="background: #ddd;"></td></tr>
            <?php endif; ?>
        </table>

        <!-- Jamaah -->
        <table class="tabel-data mt-4">
            <tr><th width="20%">Jamaah</th><th width="15%">Nilai</th><th width="65%">Keterangan Kegiatan</th></tr>
            <tr>
                <td align="center" style="font-weight: bold;">Harian</td>
                <td align="center"><b><?= $nilaiJamaah ?></b></td>
                <td><?= Html::encode($ketJamaah) ?></td>
            </tr>
        </table>

        <!-- Catatan Wali -->
        <table class="tabel-data mt-4" style="min-height: 80px;">
            <tr><th align="left" style="background: #f9f9f9; padding-bottom: 5px;">Catatan Pondok Pesantren / Wali Kelas</th></tr>
            <tr>
                <td style="background: #fff; padding: 15px; height: 70px; vertical-align: top; font-style: italic; font-size: 11pt;">
                    <?= $catatanPondok ? Html::encode($catatanPondok) : '<span style="color:#aaa;">(Belum ada catatan dari Wali Kelas)</span>' ?>
                </td>
            </tr>
        </table>
        
        <table class="tabel-data mt-3" style="min-height: 80px;">
            <tr><th align="left" style="background: #f9f9f9; padding-bottom: 30px;">Tanggapan Orang Tua / Wali</th></tr>
        </table>

        <!-- Tanda Tangan -->
        <table width="100%" style="margin-top: 30px; text-align: center; font-size: 11pt;">
            <tr>
                <td width="50%" valign="top" style="padding-bottom: 35px;">
                    Mengetahui,<br>Orang Tua/ Wali<br><br><br><br><br>
                    <b>( ................................... )</b>
                </td>
                <td width="50%" valign="top" style="padding-bottom: 35px;">
                    <?= $tanggalCetak ?><br>Wali Kelas<br><br><br><br><br>
                    <b><u><?= Html::encode($walikelas) ?></u></b>
                </td>
            </tr>
            <tr>
                <td width="50%" valign="top">
                    Mengetahui,<br>Pengasuh Pondok Pesantren<br><br><br><br><br>
                    <b><u>K.H Ahmad Aghus Ulinnuha, S.Pd</u></b>
                </td>
                <td width="50%" valign="top">
                    Mengetahui,<br>Pengasuh Pondok Pesantren<br><br><br><br><br>
                    <b><u>Kyai Ahmad Syarif Hidayatullah, S.H.I., M.Pd.</u></b>
                </td>
            </tr>
        </table>
        
        <div class="footer-page">
            <span><?= Html::encode($namaKelas) ?>_<?= Html::encode($santri->nama_lengkap) ?></span>
            <span>Halaman 2</span>
        </div>
<?php endif; ?>
<?php if (!($isMasal ?? false)): ?>
</body>
</html>
<?php endif; ?>