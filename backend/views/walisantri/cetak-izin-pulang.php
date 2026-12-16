<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $santri common\models\Santri */
/* @var $tunggakanCount integer */
/* @var $listTunggakan common\models\Tagihan[] */
/* @var $izinPulangAktif common\models\SantriPulang|null */
/* @var $periodeLiburAktif common\models\PeriodeLibur|null */
/* @var $brand array|null */

$brand = $brand ?? \common\models\User::getPesantrenBrand();
$brandNama = (string)($brand['nama'] ?? 'PONDOK PESANTREN');
$brandSubnama = (string)($brand['subnama'] ?? 'LEMBAGA PENDIDIKAN ISLAM');
$brandFull = (string)($brand['full'] ?? $brandNama);
$izinPulangAktif = $izinPulangAktif ?? null;
$periodeLiburAktif = $periodeLiburAktif ?? null;

// 🌟 MESIN PENCARI LOGO DINAMIS PER TENANT
$logoUrl = \common\models\User::getPesantrenLogo();
if (empty($logoUrl)) {
    $logoUrl = 'https://ui-avatars.com/api/?name=' . rawurlencode($brandNama) . '&background=1cc88a&color=fff&size=150&bold=true';
}

// Alamat pesantren dinamis dari CMS bila tersedia
$alamatPesantren = '';
try {
    $alamatPesantren = (string)(new \yii\db\Query())
        ->select(['pm.meta_value'])
        ->from('wp_postmeta pm')
        ->innerJoin('wp_posts p', 'pm.post_id = p.id')
        ->where(['pm.meta_key' => ['kontak_alamat', 'alamat_pesantren', 'alamat']])
        ->andWhere(['p.post_name' => ['pengaturan-landing-page', 'pengaturan-kontak', 'pengaturan-profil']])
        ->andWhere(['!=', 'pm.meta_value', ''])
        ->scalar();
} catch (\Throwable $e) {
    $alamatPesantren = '';
}
$alamatPesantren = trim($alamatPesantren);

$nomorSuratDisplay = ($izinPulangAktif && !empty($izinPulangAktif->nomor_surat))
    ? $izinPulangAktif->nomor_surat
    : date('Y') . '/SIP/' . str_pad((string)$santri->id, 4, '0', STR_PAD_LEFT);

$tanggalCetak = date('d-m-Y H:i');
$tanggalIso = date('Y-m-d');
$clearanceStatus = ($tunggakanCount > 0) ? 'BELUM_LUNAS' : 'BEBAS_TANGGUNGAN';
$hmacSecret = (string)(Yii::$app->params['tenant_secret_key'] ?? '');
if ($hmacSecret === '' && Yii::$app->has('request')) {
    $hmacSecret = (string)(Yii::$app->request->cookieValidationKey ?? '');
}
$hmacPayload = implode('|', [
    (int)$santri->id,
    trim((string)$santri->nis),
    $tanggalIso,
    $clearanceStatus,
]);
$hmacDigest = strtoupper(substr(hash_hmac('sha256', $hmacPayload, $hmacSecret), 0, 12));
$kodeValidasi = 'SIP/' . date('ymd') . '/' . $hmacDigest;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Surat Izin Pulang - <?= Html::encode($santri->nama_lengkap) ?></title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #000;
            background: #525659;
            margin: 0;
            padding: 76px 16px 32px;
            display: flex;
            flex-direction: column;
            align-items: center;
            overflow-wrap: break-word;
        }

        /* Floating toolbar untuk layar (tidak ikut tercetak) */
        .no-print-toolbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            padding: max(10px, env(safe-area-inset-top, 0px)) max(16px, env(safe-area-inset-right, 0px)) 10px max(16px, env(safe-area-inset-left, 0px));
            background: #064e3b;
            color: #fff;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
        }
        .no-print-title {
            font-size: 0.92rem;
            font-weight: 700;
            letter-spacing: 0.01em;
        }
        .no-print-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .toolbar-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 40px;
            padding: 8px 16px;
            border-radius: 9999px;
            border: none;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }
        .toolbar-btn:hover { opacity: 0.92; }
        .toolbar-btn-back {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.35);
        }
        .toolbar-btn-print {
            background: #f59e0b;
            color: #0f172a;
        }

        .kertas-a4 {
            width: 21cm;
            min-height: 29.7cm;
            padding: 1.5cm 1.5cm;
            background: white;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            position: relative;
        }
        .kop-surat { width: 100%; text-align: center; border-bottom: 4px double #000; padding-bottom: 8px; margin-bottom: 15px; border-collapse: collapse; }
        .kop-surat img { max-inline-size: 100%; block-size: auto; }
        .kop-surat h3 { margin: 0; font-size: 14pt; font-weight: normal; letter-spacing: 1px; }
        .kop-surat h2 { margin: 3px 0; font-size: 18pt; font-weight: bold; letter-spacing: 0.5px; }
        .kop-surat p { margin: 0; font-size: 10pt; }

        .judul-surat { text-align: center; text-decoration: underline; font-weight: bold; font-size: 14pt; margin-bottom: 3px; text-wrap: balance; }
        .nomor-surat { text-align: center; font-size: 11pt; margin-bottom: 15px; }

        .tabel-data { width: 100%; margin-bottom: 15px; border-collapse: collapse; }
        .tabel-data td { padding: 4px 0; vertical-align: top; }

        .ttd-box { width: 100%; margin-top: 28px; display: flex; justify-content: space-between; gap: 20px; }
        .ttd-kiri, .ttd-kanan { flex: 1; text-align: center; }
        .clear { clear: both; }

        .stempel-lunas {
            color: #047857; border: 3px solid #047857; display: inline-block; padding: 6px 20px;
            font-size: 18pt; font-weight: bold; transform: rotate(-8deg); opacity: 0.88;
            margin: 10px 0; letter-spacing: 2px; border-radius: 6px;
        }
        .stempel-pengingat {
            color: #b45309; border: 3px dashed #d97706; background-color: #fffbeb;
            display: inline-block; padding: 8px 22px;
            font-size: 16pt; font-weight: bold; transform: rotate(-4deg);
            margin: 12px 0; letter-spacing: 1.5px; border-radius: 8px;
        }

        .tabel-rincian-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 14px 0;
        }
        .tabel-rincian { width: 100%; border-collapse: collapse; font-size: 11pt; }
        .tabel-rincian th, .tabel-rincian td { border: 1px solid #000; padding: 6px 10px; }
        .tabel-rincian th { background-color: #f2f2f2; text-align: center; }

        p { margin-top: 5px; margin-bottom: 10px; }

        .segel-keamanan { margin-top: 28px; display: inline-flex; align-items: center; gap: 10px; border: 1.5px solid #047857; border-radius: 6px; padding: 8px 12px; background: #f8fafc; }
        .segel-keamanan svg { width: 46px; height: 46px; flex-shrink: 0; }
        .segel-teks { font-family: 'Courier New', Courier, monospace; font-size: 8.5pt; color: #1e293b; line-height: 1.35; }
        .segel-kode { display: inline-block; margin-top: 2px; padding: 1px 6px; background: #ecfdf5; border: 1px solid #047857; border-radius: 3px; font-weight: bold; color: #065f46; letter-spacing: 0.5px; }

        @media screen and (max-width: 820px) {
            body {
                background: #e2e8f0;
                padding: 72px 10px 24px;
                font-size: 10.5pt;
            }
            .kertas-a4 {
                width: 100%;
                max-width: 100%;
                min-height: auto;
                padding: 18px 14px;
                border-radius: 12px;
                box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
            }
            .kop-surat td:first-child { width: 64px !important; }
            .kop-surat td:last-child { display: none; }
            .kop-surat img { width: 56px !important; height: 56px !important; }
            .kop-surat h3 { font-size: 10pt; letter-spacing: 0.4px; }
            .kop-surat h2 { font-size: 12.5pt; letter-spacing: 0; }
            .kop-surat p { font-size: 8.5pt; }
            .judul-surat { font-size: 12pt; }
            .nomor-surat { font-size: 9.5pt; }
            .tabel-data td:first-child { width: 38% !important; }
            .tabel-rincian { font-size: 9.5pt; min-width: 440px; }
            .tabel-rincian th, .tabel-rincian td { padding: 6px 7px; }
            .stempel-lunas { font-size: 13pt; padding: 6px 14px; letter-spacing: 1px; }
            .stempel-pengingat { font-size: 12pt; padding: 8px 14px; letter-spacing: 0.8px; }
            .ttd-box { flex-direction: column; gap: 22px; margin-top: 22px; }
            .ttd-kiri, .ttd-kanan { width: 100%; }
            .no-print-title { font-size: 0.82rem; }
            .toolbar-btn { min-height: 44px; padding: 8px 14px; font-size: 0.82rem; }
        }

        @media print {
            .no-print-toolbar { display: none !important; }
            body { background: none; padding: 0; display: block; font-size: 12pt; }
            .kertas-a4 { margin: 0; box-shadow: none; border-radius: 0; width: 21cm; min-height: 29.7cm; padding: 1.5cm 1.5cm; }
            .tabel-rincian-wrap { overflow: visible; }
            .tabel-rincian { min-width: 0; }
            .segel-keamanan { position: absolute; bottom: 1.5cm; left: 1.5cm; margin-top: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print-toolbar">
        <div class="no-print-title">Surat Izin Pulang Santri</div>
        <div class="no-print-actions">
            <a href="<?= Url::to(['/walisantri/dashboard', 'santri_id' => $santri->id]) ?>" class="toolbar-btn toolbar-btn-back">&larr; Kembali</a>
            <button type="button" class="toolbar-btn toolbar-btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="kertas-a4">
        
        <!-- KOP SURAT RESMI PONDOK PESANTREN -->
        <table width="100%" class="kop-surat">
            <tr>
                <td width="15%" style="text-align: left; vertical-align: middle;">
                    <img src="<?= Html::encode($logoUrl) ?>" alt="Logo <?= Html::encode($brandFull) ?>" style="width: 90px; height: 90px; object-fit: contain;">
                </td>
                <td width="70%" style="text-align: center; vertical-align: middle;">
                    <h3><?= Html::encode($brandSubnama) ?></h3>
                    <h2><?= Html::encode($brandNama) ?></h2>
                    <?php if ($alamatPesantren !== ''): ?>
                        <p><?= Html::encode($alamatPesantren) ?></p>
                    <?php endif; ?>
                </td>
                <td width="15%"></td>
            </tr>
        </table>
        
        <!-- DATA SANTRI -->
        <table class="tabel-data">
            <tr><td width="25%">Nama Lengkap</td><td width="2%">:</td><td><b><?= Html::encode($santri->nama_lengkap) ?></b></td></tr>
            <tr><td>Nomor Induk (NIS)</td><td>:</td><td><?= Html::encode($santri->nis) ?></td></tr>
            <tr><td>Unit Pendidikan</td><td>:</td><td><?= $santri->unit ? Html::encode($santri->unit->nama_unit) : '-' ?></td></tr>
            <tr><td>Kelas Formal</td><td>:</td><td><?= $santri->kelas ? Html::encode($santri->kelas->nama_kelas) : '-' ?></td></tr>
            <tr><td>Asrama / Komplek</td><td>:</td><td><?= Html::encode($santri->komplek ?: '-') ?></td></tr>
            <?php if ($periodeLiburAktif): ?>
                <tr><td>Periode Liburan</td><td>:</td><td><?= Html::encode($periodeLiburAktif->nama_libur) ?> (<?= Html::encode(date('d M Y', strtotime($periodeLiburAktif->tanggal_mulai))) ?> s/d <?= Html::encode(date('d M Y', strtotime($periodeLiburAktif->tanggal_selesai))) ?>)</td></tr>
            <?php elseif ($izinPulangAktif): ?>
                <tr><td>Keperluan Izin</td><td>:</td><td><?= Html::encode($izinPulangAktif->alasan) ?> (Batas Kembali: <?= Html::encode(date('d M Y', strtotime($izinPulangAktif->tanggal_kembali_rencana))) ?>)</td></tr>
            <?php endif; ?>
        </table>

        <!-- ========================================================================= -->
        <!-- CABANG LOGIKA: JIKA MASIH ADA TAGIHAN BELUM LUNAS (MENUNGGU PENYELESAIAN) -->
        <!-- ========================================================================= -->
        <?php if ($tunggakanCount > 0): ?>
            
            <div class="judul-surat" style="margin-top: 15px;">PEMBERITAHUAN ADMINISTRASI IZIN PULANG</div>
            <div class="nomor-surat">Nomor: <?= Html::encode($nomorSuratDisplay) ?></div>

            <p style="text-align: justify;">
                Berdasarkan catatan sistem administrasi keuangan <b><?= Html::encode($brandFull) ?></b>, status penerbitan surat izin pulang santri tersebut di atas saat ini <b>MENUNGGU PENYELESAIAN ADMINISTRASI</b> karena masih terdapat tanggungan keuangan yang belum dilunasi. Mohon Bapak/Ibu Wali Santri menyelesaikan tanggungan berikut sebelum izin pulang disahkan oleh Pos Keamanan:
            </p>

            <div class="tabel-rincian-wrap" tabindex="0" role="region" aria-label="Rincian tanggungan administrasi santri">
                <table class="tabel-rincian">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="45%">Jenis Tagihan</th>
                            <th width="25%">Batas Waktu</th>
                            <th width="25%">Nominal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1; 
                        $totalTunggakan = 0;
                        foreach ($listTunggakan as $tagihan): 
                            $sisaItem = method_exists($tagihan, 'getSisaTagihan') ? (float)$tagihan->getSisaTagihan() : (float)$tagihan->nominal;
                            $totalTunggakan += $sisaItem;
                        ?>
                            <tr>
                                <td style="text-align: center;"><?= $no++ ?></td>
                                <td><?= Html::encode($tagihan->jenis_tagihan) ?></td>
                                <td style="text-align: center; color: #b45309;"><?= date('d M Y', strtotime($tagihan->jatuh_tempo)) ?></td>
                                <td style="text-align: right; white-space: nowrap;">Rp <?= number_format($sisaItem, 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align: right; font-weight: bold;">TOTAL SISA TAGIHAN :</td>
                            <td style="text-align: right; font-weight: bold; font-size: 13pt; color: #b45309; white-space: nowrap;">Rp <?= number_format($totalTunggakan, 0, ',', '.') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div style="text-align: center;">
                <div class="stempel-pengingat">MENUNGGU PENYELESAIAN<br>ADMINISTRASI</div>
            </div>

            <p style="text-align: justify; font-size: 11pt; font-style: italic;">
                * Catatan: Dokumen ini adalah pemberitahuan status administrasi dan <b>bukan bukti bebas tanggungan</b>. Setelah pelunasan terverifikasi di portal pembayaran / bendahara <?= Html::encode($brandFull) ?>, surat izin pulang berstatus Bebas Tanggungan dapat dicetak ulang secara otomatis.
            </p>

            <div class="ttd-box">
                <div class="ttd-kiri">
                    Mengetahui,<br>Wali Santri<br><br><br><br>
                    <b>( ........................................ )</b>
                </div>
                <div class="ttd-kanan">
                    <?= date('d F Y') ?><br>Pengurus <?= Html::encode($brandFull) ?><br><br><br><br>
                    <b>( TTD Sistem &amp; Tervalidasi )</b>
                </div>
            </div>

        <!-- ========================================================================= -->
        <!-- CABANG LOGIKA: JIKA LUNAS (BEBAS TANGGUNGAN) -->
        <!-- ========================================================================= -->
        <?php else: ?>

            <div class="judul-surat">SURAT IZIN PULANG SANTRI</div>
            <div class="nomor-surat">Nomor: <?= Html::encode($nomorSuratDisplay) ?></div>

            <p style="text-align: justify;">
                Telah menyelesaikan <b>SELURUH</b> tanggungan administrasi keuangan sekolah dan asrama pada <?= Html::encode($brandFull) ?>. Oleh karena itu, santri tersebut diberikan izin pulang sesuai ketentuan dan jadwal yang ditetapkan pesantren.
            </p>

            <div style="text-align: center;">
                <div class="stempel-lunas">B E B A S<br>T A N G G U N G A N</div>
            </div>

            <p style="text-align: justify;">
                Surat izin ini dicetak secara otomatis oleh sistem Siakad Terpadu dan berlaku sebagai bukti resmi. Harap surat ini ditunjukkan kepada petugas Pos Jaga / Keamanan saat hendak meninggalkan komplek pesantren. Kami mengimbau kepada Bapak/Ibu Wali Santri untuk senantiasa memantau kepulangan putra/putrinya.
            </p>

            <div class="ttd-box">
                <div class="ttd-kiri">
                    Mengetahui,<br>Wali Santri<br><br><br><br>
                    <b>( ........................................ )</b>
                </div>
                <div class="ttd-kanan">
                    <?= date('d F Y') ?><br>Pengurus <?= Html::encode($brandFull) ?><br><br><br><br>
                    <b>( TTD Sistem &amp; Tervalidasi )</b>
                </div>
            </div>

            <!-- SEGEL KEAMANAN HMAC-SHA256 LOKAL (TANPA KIRIM PII KE PIHAK KETIGA) -->
            <div class="segel-keamanan" aria-label="Segel Verifikasi Dokumen SIAKAD">
                <svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">
                    <rect x="2" y="2" width="60" height="60" rx="8" fill="#ecfdf5" stroke="#047857" stroke-width="2.5"/>
                    <path d="M32 10 L50 18 V33 C50 44.5 42.2 52.8 32 56 C21.8 52.8 14 44.5 14 33 V18 Z" fill="#ffffff" stroke="#047857" stroke-width="2.5"/>
                    <path d="M23.5 32.5 L29.5 38.5 L41.5 25.5" fill="none" stroke="#047857" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <div class="segel-teks">
                    <b>SIAKAD SECURE PRINT (HMAC-SHA256)</b><br>
                    Doc. Ref: <span class="segel-kode"><?= Html::encode($kodeValidasi) ?></span><br>
                    Cetak: <?= Html::encode($tanggalCetak) ?> WIB &bull; Status: <?= Html::encode($clearanceStatus) ?><br>
                    <i>Verifikasi keaslian melalui Sekretariat / SIAKAD Pesantren.</i>
                </div>
            </div>

        <?php endif; ?>

    </div>
</body>
</html>