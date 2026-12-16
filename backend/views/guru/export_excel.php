<?php
use yii\helpers\Html;
?>
<h2 style="text-align: center; font-family: sans-serif; margin-bottom: 5px;">DAFTAR DATA MASTER GURU & USTADZ</h2>
<p style="text-align: center; font-family: sans-serif; margin-top: 0; color: #555;">
    <b>Tanggal Cetak:</b> <?= date('d M Y - H:i') ?> WIB | Berdasarkan Filter Sistem
</p>
<br>

<table border="1" cellpadding="6" cellspacing="0" width="100%" style="font-family: sans-serif; font-size: 13px;">
    <thead style="background-color: #e9ecef; text-align: center; font-weight: bold;">
        <tr>
            <th width="5%">No</th>
            <th width="20%">NIP / NIK</th>
            <th width="45%">Nama Lengkap</th>
            <th width="15%">Jenis Kelamin</th>
            <th width="15%">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($models)): ?>
            <tr><td colspan="5" style="text-align: center; color: #777;">Tidak ada data guru yang cocok dengan filter saat ini.</td></tr>
        <?php endif; ?>

        <?php $no = 1; foreach ($models as $model): ?>
            <tr>
                <td style="text-align: center;"><?= $no++ ?></td>
                <td style="text-align: center;">'<?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->nip ?: '-')) ?></td>
                <td style="font-weight: bold;">
                    <?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->nama_lengkap ?? $model->nama ?? $model->nama_guru ?? '-')) ?>
                </td>
                <td style="text-align: center;">
                    <?= $model->jenis_kelamin == 'L' ? 'Laki-laki' : ($model->jenis_kelamin == 'P' ? 'Perempuan' : '-') ?>
                </td>
                <td style="text-align: center; color: green;"><b>Aktif</b></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>