<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $daftarTagihan array */
/* @var $santri object */
/* @var $orderId string */
/* @var $waktuBayar string */
/* @var $metodeBayar string */
/* @var $tagihan common\models\Tagihan|null */
/* @var $pembayaran common\models\Pembayaran|null */
/* @var $isCicilan bool|null */
/* @var $totalTagihan float|null */
/* @var $totalTerbayar float|null */
/* @var $sisaTagihan float|null */
/* @var $riwayatCicilan array|null */

$isCicil = !empty($isCicilan);
$judulStruk = $isCicil ? 'BUKTI ANGSURAN / CICILAN' : 'BUKTI PEMBAYARAN LUNAS';

// Generate Tanda Tangan Digital HMAC-SHA256 Anti-Pemalsuan (menggunakan cookieValidationKey, tanpa hardcoded salt)
$rawSig = \backend\controllers\TagihanController::generateStrukSignature(
    (int)($tagihan->id ?? 0),
    (string)($orderId ?? 'ORD'),
    (string)($santri->nis ?? '0'),
    (string)($waktuBayar ?? '')
);
$sigFormatted = 'SIG-' . strtoupper(substr($rawSig, 0, 4) . '-' . substr($rawSig, 4, 4) . '-' . substr($rawSig, 8, 4) . '-' . substr($rawSig, 12, 4));

// Link Verifikasi Keaslian Struk (GET verifikasi-struk dengan HMAC-SHA256)
$verifyUrl = Url::to([
    'tagihan/verifikasi-struk',
    'id' => (int)($tagihan->id ?? 0),
    'resi' => (string)($orderId ?? ''),
    'sig' => $rawSig,
], true);
$qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=110x110&margin=2&data=' . urlencode($verifyUrl);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= $judulStruk ?> - <?= Html::encode($orderId) ?></title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            padding: 20px 14px max(24px, env(safe-area-inset-bottom, 0px));
            display: flex;
            justify-content: center;
            overflow-wrap: break-word;
        }
        .struk-card {
            background-color: #ffffff;
            width: 100%;
            max-width: 440px;
            border-radius: 14px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            position: relative;
            overflow: hidden;
            padding: 24px 22px;
        }
        /* Watermark Pengaman Anti-Pemalsuan */
        .watermark-bg {
            position: absolute;
            top: 45%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 2.8rem;
            font-weight: 900;
            color: rgba(15, 118, 110, 0.045);
            white-space: nowrap;
            pointer-events: none;
            user-select: none;
            letter-spacing: 4px;
            z-index: 0;
        }
        .inner-content {
            position: relative;
            z-index: 1;
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #94a3b8;
            padding-bottom: 14px;
            margin-bottom: 16px;
        }
        .header-logo {
            display: inline-block;
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #047857 0%, #065f46 100%);
            color: #fff;
            border-radius: 50%;
            line-height: 44px;
            font-weight: bold;
            font-size: 20px;
            margin-bottom: 6px;
        }
        .header h3 {
            font-size: 1.15rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .header p {
            font-size: 0.78rem;
            color: #64748b;
        }
        .badge-status {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 14px;
            font-size: 0.75rem;
            font-weight: 700;
            border-radius: 9999px;
            letter-spacing: 0.5px;
        }
        .badge-lunas {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }
        .badge-cicilan {
            background-color: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .meta-table {
            width: 100%;
            font-size: 0.82rem;
            margin-bottom: 14px;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 3px 0;
            vertical-align: top;
        }
        .meta-table .label {
            color: #64748b;
            width: 120px;
            font-weight: 500;
        }
        .meta-table .val {
            color: #0f172a;
            font-weight: 600;
        }

        .item-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            margin-bottom: 14px;
        }
        .item-table th {
            text-align: left;
            border-bottom: 1px solid #cbd5e1;
            padding: 6px 0;
            color: #475569;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
        }
        .item-table td {
            padding: 7px 0;
            vertical-align: top;
            border-bottom: 1px dashed #f1f5f9;
        }
        .item-table td.amount {
            text-align: right;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
        }

        .summary-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 14px;
            font-size: 0.82rem;
        }
        .summary-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            color: #475569;
        }
        .summary-line.highlight {
            font-weight: 700;
            color: #0f172a;
            border-top: 1px dashed #cbd5e1;
            padding-top: 6px;
            margin-top: 6px;
        }

        .total-box {
            border-top: 2px dashed #94a3b8;
            padding-top: 10px;
            margin-bottom: 16px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .total-row .title {
            font-size: 0.82rem;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
        }
        .total-row .nominal {
            font-size: 1.15rem;
            font-weight: 800;
            color: #047857;
        }

        /* Kotak Verifikasi Keaslian & QR Code */
        .security-section {
            display: flex;
            align-items: center;
            background: #fdfdfd;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 16px;
            gap: 12px;
        }
        .qr-wrap {
            width: 76px;
            height: 76px;
            flex-shrink: 0;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 2px;
            background: #fff;
        }
        .qr-wrap img {
            width: 100%;
            height: 100%;
            display: block;
        }
        .security-details {
            font-size: 0.72rem;
            color: #475569;
            line-height: 1.4;
        }
        .security-token {
            display: inline-block;
            font-family: monospace;
            font-weight: bold;
            font-size: 0.72rem;
            color: #0f172a;
            background: #e2e8f0;
            padding: 2px 6px;
            border-radius: 4px;
            margin-top: 3px;
        }

        .footer {
            text-align: center;
            border-top: 1px dashed #cbd5e1;
            padding-top: 12px;
            font-size: 0.72rem;
            color: #64748b;
            line-height: 1.4;
        }

        /* Action Buttons on Screen */
        .action-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 18px;
        }
        .btn-print {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            background-color: #047857;
            color: #fff;
            border: none;
            padding: 10px 22px;
            font-size: 0.85rem;
            font-weight: bold;
            border-radius: 9999px;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            text-decoration: none;
        }
        .btn-print:hover {
            background-color: #065f46;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            background-color: #e2e8f0;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            padding: 10px 18px;
            font-size: 0.85rem;
            font-weight: bold;
            border-radius: 9999px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-back:hover {
            background-color: #cbd5e1;
        }

        @media screen and (max-width: 480px) {
            body {
                padding: 12px 10px max(20px, env(safe-area-inset-bottom, 0px));
            }
            .struk-card {
                padding: 18px 14px;
                border-radius: 12px;
            }
            .meta-table .label {
                width: 102px;
                font-size: 0.78rem;
            }
            .meta-table .val {
                font-size: 0.78rem;
                overflow-wrap: anywhere;
            }
            .total-row {
                flex-wrap: wrap;
                gap: 4px;
            }
            .security-section {
                flex-direction: column;
                text-align: center;
            }
            .action-bar .btn-print,
            .action-bar .btn-back {
                width: 100%;
            }
        }

        @media print {
            body {
                background: transparent;
                padding: 0;
                display: block;
            }
            .struk-card {
                border: none;
                box-shadow: none;
                max-width: 100%;
                width: 100%;
                padding: 10px 14px;
            }
            .action-bar {
                display: none !important;
            }
            @page {
                margin: 0.4cm;
            }
        }
    </style>
</head>
<body>

    <div class="struk-card">
        <!-- Watermark Anti Pemalsuan -->
        <div class="watermark-bg">RESMI SIAKAD</div>

        <div class="inner-content">
            <!-- KOP STRUK -->
            <div class="header">
                <div class="header-logo">S</div>
                <h3>SISTEM INFORMASI PESANTREN</h3>
                <p>Kwitansi Pembayaran Keuangan Elektronik Resmi</p>
                <div>
                    <span class="badge-status <?= $isCicil ? 'badge-cicilan' : 'badge-lunas' ?>">
                        <?= $isCicil ? '✓ PEMBAYARAN ANGSURAN (VALID)' : '✓ LUNAS TERVERIFIKASI' ?>
                    </span>
                </div>
            </div>

            <!-- METADATA TRANSAKSI & SANTRI -->
            <table class="meta-table">
                <tr>
                    <td class="label">Nama Santri</td>
                    <td class="val">: <?= Html::encode($santri->nama_lengkap ?? '-') ?></td>
                </tr>
                <tr>
                    <td class="label">NIS</td>
                    <td class="val">: <?= Html::encode($santri->nis ?? '-') ?></td>
                </tr>
                <?php if (!empty($santri->kelas)): ?>
                <tr>
                    <td class="label">Kelas / Kamar</td>
                    <td class="val">: <?= Html::encode($santri->kelas->nama_kelas) ?> <?= !empty($santri->kamar) ? '(' . Html::encode($santri->kamar) . ')' : '' ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td class="label">No. Resi / Order</td>
                    <td class="val">: <?= Html::encode($orderId) ?></td>
                </tr>
                <tr>
                    <td class="label">Waktu Bayar</td>
                    <td class="val">: <?= date('d M Y, H:i', strtotime($waktuBayar)) ?> WIB</td>
                </tr>
                <tr>
                    <td class="label">Kanal Pembayaran</td>
                    <td class="val">: <?= Html::encode($metodeBayar) ?></td>
                </tr>
            </table>

            <!-- RINCIAN TAGIHAN -->
            <table class="item-table">
                <thead>
                    <tr>
                        <th>Rincian Pos Pembayaran</th>
                        <th style="text-align: right;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalBayarIni = 0;
                    foreach ($daftarTagihan as $item): 
                        $modelT = is_array($item) ? ($item['tagihan'] ?? null) : $item;
                        $nom = is_array($item) ? ($item['nominal_bayar'] ?? ($modelT ? $modelT->nominal : 0)) : $item->nominal;
                        $totalBayarIni += $nom;
                        $namaItem = $modelT ? $modelT->jenis_tagihan : 'Tagihan Santri';
                    ?>
                    <tr>
                        <td>
                            <strong><?= Html::encode($namaItem) ?></strong>
                            <?php if ($modelT && (float)$modelT->nominal > $nom && $isCicil): ?>
                                <div style="font-size: 0.72rem; color: #64748b;">
                                    Total Kewajiban: Rp <?= number_format($modelT->nominal, 0, ',', '.') ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="amount">Rp <?= number_format($nom, 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- RINCIAN AKUMULASI CICILAN JIKA BERSTATUS CICILAN -->
            <?php if (!empty($tagihan) && ($isCicil || $tagihan->status_tagihan === 'Cicilan' || $totalTerbayar > 0)): ?>
            <div class="summary-box">
                <div class="summary-line">
                    <span>Total Nominal Tagihan</span>
                    <span>Rp <?= number_format($totalTagihan ?? $tagihan->nominal, 0, ',', '.') ?></span>
                </div>
                <div class="summary-line">
                    <span>Total Telah Disetor</span>
                    <span style="font-weight: 700; color: #047857;">Rp <?= number_format($totalTerbayar ?? $tagihan->getTotalTerbayar(), 0, ',', '.') ?></span>
                </div>
                <div class="summary-line highlight">
                    <span>Sisa Tagihan Belum Lunas</span>
                    <span style="color: #dc2626;">Rp <?= number_format($sisaTagihan ?? $tagihan->getSisaTagihan(), 0, ',', '.') ?></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- TOTAL BAYAR PADA SESI INI -->
            <div class="total-box">
                <div class="total-row">
                    <span class="title">Total Disetor (Sesi Ini)</span>
                    <span class="nominal">Rp <?= number_format($totalBayarIni, 0, ',', '.') ?></span>
                </div>
            </div>

            <!-- SECURITY VALIDATION: QR CODE & DIGITAL HASH -->
            <div class="security-section">
                <div class="qr-wrap">
                    <img src="<?= $qrCodeUrl ?>" alt="QR Validasi">
                </div>
                <div class="security-details">
                    <div style="font-weight: 700; color: #0f172a;">Validasi Keaslian Dokumen</div>
                    <div>Pindai QR untuk memeriksa validitas transaksi ini di server pesantren.</div>
                    <div class="security-token"><?= $sigFormatted ?></div>
                </div>
            </div>

            <!-- FOOTER LEGAL -->
            <div class="footer">
                <div>Struk digital ini diterbitkan secara sah oleh Sistem Manajemen Pesantren Terpadu.</div>
                <div>Simpan struk ini sebagai bukti pembayaran resmi tanpa memerlukan stempel basah.</div>
                <div style="margin-top: 4px; font-size: 0.68rem; color: #94a3b8;">Dicetak pada: <?= date('d-m-Y H:i:s') ?></div>
            </div>

            <!-- TOMBOL CETAK DI LAYAR -->
            <div class="action-bar">
                <a href="<?= Url::to(['tagihan/portal-wali']) ?>" class="btn-back">
                    &larr; Kembali ke Portal
                </a>
                <button type="button" class="btn-print" onclick="window.print()">
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>
    </div>

</body>
</html>