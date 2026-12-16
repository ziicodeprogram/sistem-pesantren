<?php
use yii\helpers\Html;

$kelasMap = \yii\helpers\ArrayHelper::map(\common\models\Kelas::find()->asArray()->all(), 'id', 'nama_kelas');

// Fungsi hitung persentase murni untuk Excel tanpa HTML tag
function dapatkanPersenExcel($row) {
    $h = (float)$row['count_hadir'];
    $s = (float)$row['count_sakit'];
    $i = (float)$row['count_izin'];
    $a = (float)$row['count_alpha'];
    $total = $h + $s + $i + $a;
    if ($total > 0) {
        return round((($h + $s + ($i * 0.5)) / $total) * 100) . '%';
    }
    return '100%';
}
?>

<h2 style="text-align: center;">LAPORAN REKAPITULASI KEDISIPLINAN SANTRI</h2>
<p style="text-align: center;"><b>Periode:</b> <?= $periode ? date('F Y', strtotime($periode)) : 'Semua Waktu' ?></p>
<br>

<h3>A. REKAPITULASI AKADEMIK (SEKOLAH FORMAL)</h3>
<table border="1" cellpadding="5" cellspacing="0" width="100%">
    <thead style="background-color: #f2f2f2; text-align: center;">
        <tr>
            <th width="5%">No</th>
            <th width="12%">NIS</th>
            <th width="28%">Nama Santri</th>
            <th width="15%">Kelas / Unit</th>
            <th width="8%">Hadir</th>
            <th width="8%">Sakit</th>
            <th width="8%">Izin</th>
            <th width="8%">Alpha</th>
            <th width="10%">Persentase</th>
        </tr>
    </thead>
    <tbody>
        <?php $no = 1; foreach ($dataAkademik as $row): ?>
            <tr>
                <td style="text-align: center;"><?= $no++ ?></td>
                <td>'<?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($row['nis'] ?? '')) ?></td>
                <td><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($row['nama_lengkap'] ?? '')) ?></td>
                <td><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($kelasMap[$row['kelas_id'] ?? 0] ?? '-')) ?></td>
                <td style="text-align: center;"><?= (int)($row['count_hadir'] ?? 0) ?></td>
                <td style="text-align: center;"><?= (int)($row['count_sakit'] ?? 0) ?></td>
                <td style="text-align: center;"><?= (int)($row['count_izin'] ?? 0) ?></td>
                <td style="text-align: center; color: red;"><?= (int)($row['count_alpha'] ?? 0) ?></td>
                <td style="text-align: center; background-color: #f9f9f9;"><b><?= dapatkanPersenExcel($row) ?></b></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<br><br>

<h3>B. REKAPITULASI ASRAMA (KEGIATAN PESANTREN)</h3>
<table border="1" cellpadding="5" cellspacing="0" width="100%">
    <thead style="background-color: #f2f2f2; text-align: center;">
        <tr>
            <th width="5%">No</th>
            <th width="12%">NIS</th>
            <th width="28%">Nama Santri</th>
            <th width="15%">Asrama (Kode)</th>
            <th width="8%">Hadir</th>
            <th width="8%">Sakit</th>
            <th width="8%">Izin</th>
            <th width="8%">Mangkir</th>
            <th width="10%">Persentase</th>
        </tr>
    </thead>
    <tbody>
        <?php $no = 1; foreach ($dataPesantren as $row): ?>
            <tr>
                <td style="text-align: center;"><?= $no++ ?></td>
                <td>'<?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($row['nis'] ?? '')) ?></td>
                <td><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($row['nama_lengkap'] ?? '')) ?></td>
                <td><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell(($row['komplek'] ?: '-') . ' (' . ($row['kode_santri'] ?: '-') . ')')) ?></td>
                <td style="text-align: center;"><?= (int)($row['count_hadir'] ?? 0) ?></td>
                <td style="text-align: center;"><?= (int)($row['count_sakit'] ?? 0) ?></td>
                <td style="text-align: center;"><?= (int)($row['count_izin'] ?? 0) ?></td>
                <td style="text-align: center; color: red;"><?= (int)($row['count_alpha'] ?? 0) ?></td>
                <td style="text-align: center; background-color: #f9f9f9;"><b><?= dapatkanPersenExcel($row) ?></b></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>