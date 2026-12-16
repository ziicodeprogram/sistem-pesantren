<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Cetak Masal Rapor ' . ucfirst($jenis) . ' - ' . $infoFilter;
$totalSantri = count($daftarSantri);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Html::encode($this->title) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { 
            font-family: 'Times New Roman', Times, serif; 
            color: #000; 
            background-color: #334155; 
            padding: 0; 
            margin: 0; 
            font-size: 11pt; 
        }

        /* Top Sticky Floating Toolbar */
        .masal-toolbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 60px;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: #fff;
            padding: 0 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.35);
            z-index: 999999;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .masal-toolbar .info-group {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .masal-toolbar .badge-jenis {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .badge-formal { background-color: #0284c7; color: #fff; }
        .badge-madin { background-color: #16a34a; color: #fff; }
        .masal-toolbar .filter-text {
            font-size: 14px;
            color: #cbd5e1;
            font-weight: 500;
        }
        .masal-toolbar .btn-actions {
            display: flex;
            gap: 10px;
        }
        .btn-print-all {
            background: #10b981;
            color: #fff;
            border: none;
            padding: 8px 20px;
            font-size: 14px;
            font-weight: 700;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.4);
            transition: all 0.2s;
        }
        .btn-print-all:hover {
            background: #059669;
            transform: translateY(-1px);
        }
        .btn-close-window {
            background: #475569;
            color: #fff;
            border: none;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-close-window:hover {
            background: #334155;
            color: #fff;
        }

        /* Area Cetak Masal */
        .masal-content-container {
            margin-top: 80px;
            margin-bottom: 40px;
        }

        .santri-masal-divider {
            text-align: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 12px;
            color: #94a3b8;
            margin: 20px auto 10px auto;
            max-width: 210mm;
            padding: 6px 12px;
            background: rgba(255,255,255,0.08);
            border-radius: 4px;
            border-left: 3px solid #38bdf8;
            display: flex;
            justify-content: space-between;
        }

        .lembar-a4 { 
            width: 210mm; 
            min-height: 297mm; 
            margin: 0 auto 20px auto; 
            background: #fff; 
            padding: 15mm 20mm; 
            box-sizing: border-box; 
            box-shadow: 0 0 15px rgba(0,0,0,0.4); 
            position: relative; 
        }

        @media print {
            body { 
                padding: 0 !important; 
                background: #fff !important; 
            }
            .no-print, .masal-toolbar, .santri-masal-divider { 
                display: none !important; 
            }
            .masal-content-container { 
                margin-top: 0 !important; 
                margin-bottom: 0 !important; 
            }
            .lembar-a4 { 
                margin: 0 auto !important; 
                box-shadow: none !important; 
                border: none !important; 
                padding: 10mm 15mm !important; 
                page-break-after: always !important; 
                break-after: page !important; 
            }
            .santri-batch-item {
                page-break-after: always !important;
                break-after: page !important;
            }
            @page { 
                size: A4 portrait; 
                margin: 0; 
            }
        }
    </style>
</head>
<body>

    <!-- Floating Action Bar (Hanya tampil di layar) -->
    <div class="masal-toolbar no-print">
        <div class="info-group">
            <span class="badge-jenis <?= $jenis === 'madin' ? 'badge-madin' : 'badge-formal' ?>">
                <i class="<?= $jenis === 'madin' ? 'fas fa-mosque' : 'fas fa-graduation-cap' ?> mr-1"></i>
                Rapor <?= ucfirst($jenis) ?>
            </span>
            <span class="filter-text">
                <strong><?= Html::encode($infoFilter) ?></strong> &bull; Semester <?= Html::encode($smt) ?> &bull; 
                <span class="text-warning font-weight-bold"><?= $totalSantri ?> Santri</span>
            </span>
        </div>
        <div class="btn-actions">
            <button class="btn-print-all" onclick="window.print()">
                <i class="fas fa-print"></i> Cetak Semua Rapor (A4)
            </button>
            <button class="btn-close-window" onclick="window.close()">
                <i class="fas fa-times"></i> Tutup
            </button>
        </div>
    </div>

    <!-- Container Semua Lembar Rapor Santri -->
    <div class="masal-content-container">
        <?php
        $preloadedClassNilai = $preloadedClassNilai ?? $controller->preloadBatchClassNilai($daftarSantri, $jenis, $smt, $tahunAkademikId ?? null);
        foreach ($daftarSantri as $index => $santri): ?>
            <?php
            $dataRapor = $controller->prepareRaporData($santri, $dokumen, $smt, $jenis, null, $preloadedClassNilai, $tahunAkademikId ?? null);
            $dataRapor['params']['isMasal'] = true;
            ?>
            <div class="santri-batch-item">
                <div class="santri-masal-divider no-print">
                    <span><i class="fas fa-user-graduate mr-1"></i> Santri #<?= $index + 1 ?>: <strong><?= Html::encode($santri->nama_lengkap) ?></strong> (NIS: <?= Html::encode($santri->nis) ?>)</span>
                    <span>Halaman Rapor <?= Html::encode(ucfirst((string)$jenis)) ?></span>
                </div>
                <?= $controller->renderPartial($dataRapor['fileView'], $dataRapor['params']) ?>
            </div>
        <?php endforeach; ?>
    </div>

</body>
</html>
