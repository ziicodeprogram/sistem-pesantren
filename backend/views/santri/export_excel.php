<?php
use yii\helpers\Html;
?>
<h2 style="text-align: center; font-family: sans-serif; margin-bottom: 5px;">DAFTAR DATA MASTER SANTRI AKTIF</h2>
<p style="text-align: center; font-family: sans-serif; margin-top: 0; color: #555;">
    <b>Tanggal Cetak:</b> <?= date('d M Y - H:i') ?> WIB | Berdasarkan Filter Sistem
</p>
<br>

<table border="1" cellpadding="6" cellspacing="0" width="100%" style="font-family: sans-serif; font-size: 13px;">
    <thead style="background-color: #e9ecef; text-align: center; font-weight: bold;">
        <tr>
            <th width="5%">No</th>
            <th width="11%">NIS</th>
            <th width="13%">NISN</th>
            <th width="8%">Kode Santri</th>
            <th width="26%">Nama Lengkap Santri</th>
            <th width="13%">Lembaga Formal</th>
            <th width="8%">Kelas Formal</th>
            <th width="8%">Thn Masuk Sekolah</th>
            <th width="9%">Tgl Masuk Pondok</th>
            <th width="8%">Kelas Madin</th>
            <th width="10%">Komplek</th>
            <th width="8%">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($models)): ?>
            <tr><td colspan="12" style="text-align: center; color: #777;">Tidak ada data santri yang cocok dengan filter saat ini.</td></tr>
        <?php endif; ?>

        <?php
        $kelasMap = \yii\helpers\ArrayHelper::map(\common\models\Kelas::find()->asArray()->all(), 'id', 'nama_kelas');
        $no = 1;
        foreach ($models as $model):
            $namaKelasMadin = ($model->kelas_madin_id && isset($kelasMap[$model->kelas_madin_id]))
                ? $kelasMap[$model->kelas_madin_id]
                : ($model->kelasMadin ? $model->kelasMadin->nama_kelas : '-');
        ?>
            <tr>
                <td style="text-align: center;"><?= $no++ ?></td>
                <td style="text-align: center;">'<?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->nis)) ?></td>
                <td style="text-align: center;">'<?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->nisn ?: '-')) ?></td>
                <td style="text-align: center; font-weight: bold;"><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->kode_santri ?: '-')) ?></td>
                <td style="font-weight: bold;"><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->nama_lengkap)) ?></td>
                <td><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->unit ? $model->unit->nama_unit : '-')) ?></td>
                <td style="text-align: center;"><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->kelas ? $model->kelas->nama_kelas : '-')) ?></td>
                <td style="text-align: center;"><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->tahun_masuk_sekolah ? (string)$model->tahun_masuk_sekolah : '-')) ?></td>
                <td style="text-align: center;"><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->tanggal_masuk ?: '-')) ?></td>
                <td style="text-align: center;"><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($namaKelasMadin)) ?></td>
                <td style="text-align: center;"><?= Html::encode(\common\components\SecurityHelper::sanitizeExcelCell($model->komplek ?: '-')) ?></td>
                <td style="text-align: center; color: <?= $model->status_aktif == 1 ? 'green' : 'red' ?>;">
                    <b><?= $model->status_aktif == 1 ? 'Aktif' : 'Non-Aktif' ?></b>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>