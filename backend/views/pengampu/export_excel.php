<?php
use yii\helpers\Html;

// MESIN PENGELOMPOK DATA BERDASARKAN UNIT SECARA OTOMATIS
$jadwalPerUnit = [];
foreach ($models as $model) {
    $namaUnit = $model->unit->nama_unit ?? 'Lembaga Pusat / Kepesantrenan';
    $jadwalPerUnit[$namaUnit][] = $model;
}
?>

<h2 style="text-align: center; font-family: sans-serif; margin-bottom: 2px;">MASTER JADWAL PELAJARAN AKADEMIK TERPADU</h2>
<p style="text-align: center; font-family: sans-serif; margin-top: 0; color: #555; font-size: 14px;">
    <b>Tahun Ajaran:</b> Semuanya Berjalan | <b>Tanggal Unduh:</b> <?= date('d M Y - H:i') ?> WIB
</p>
<br>

<?php if (empty($jadwalPerUnit)): ?>
    <p style="text-align: center; font-family: sans-serif; color: red;">Belum ada data jadwal pelajaran yang aktif sistem.</p>
<?php endif; ?>

<?php foreach ($jadwalPerUnit as $namaUnit => $daftarJadwal): ?>
    
    <div style="margin-bottom: 30px;">
        <table border="0" cellpadding="0" cellspacing="0" width="100%" style="font-family: sans-serif; margin-bottom: 5px;">
            <tr>
                <td style="font-size: 16px; font-weight: bold; color: #1f4e78; padding: 5px 0;">
                    ■ UNIT PENDIDIKAN: <?= strtoupper($namaUnit) ?>
                </td>
            </tr>
        </table>

        <table border="1" cellpadding="6" cellspacing="0" width="100%" style="font-family: sans-serif; font-size: 13px; border-collapse: collapse;">
            <thead style="background-color: #1f4e78; color: #ffffff; text-align: center; font-weight: bold;">
                <tr>
                    <th width="5%" style="border: 1px solid #1f4e78;">NO</th>
                    <th width="15%" style="border: 1px solid #1f4e78;">HARI</th>
                    <th width="18%" style="border: 1px solid #1f4e78;">WAKTU / JAM MILIK</th>
                    <th width="12%" style="border: 1px solid #1f4e78;">KELAS ROMBEL</th>
                    <th width="25%" style="border: 1px solid #1f4e78;">MATA PELAJARAN</th>
                    <th width="25%" style="border: 1px solid #1f4e78;">USTADZ / GURU PENGAMPU</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1; 
                $currentHari = ''; 
                foreach ($daftarJadwal as $jadwal): 
                    $hariBaru = ucfirst($jadwal->hari);
                    $jamMulai = $jadwal->waktu_mulai ? substr($jadwal->waktu_mulai, 0, 5) : '--:--';
                    $jamSelesai = $jadwal->waktu_selesai ? substr($jadwal->waktu_selesai, 0, 5) : '--:--';
                ?>
                    <tr style="background-color: <?= $no % 2 == 0 ? '#f9fbfd' : '#ffffff' ?>;">
                        <td style="text-align: center; color: #555;"><?= $no++ ?></td>
                        
                        <td style="text-align: center; font-weight: bold; color: #2c3e50; background-color: #f4f6f9;">
                            <?= $currentHari !== $hariBaru ? $hariBaru : '' ?>
                        </td>
                        
                        <td style="text-align: center; font-weight: 500;">
                            <?= $jamMulai ?> s/d <?= $jamSelesai ?> WIB
                        </td>
                        <td style="text-align: center; font-weight: bold; color: #111;">
                            <?= $jadwal->kelas ? $jadwal->kelas->nama_kelas : '-' ?>
                        </td>
                        <td style="padding-left: 10px; font-weight: 500; color: #1f4e78;">
                            <?= $jadwal->mataPelajaran ? Html::encode($jadwal->mataPelajaran->nama_mapel) : '-' ?>
                        </td>
                        <td style="padding-left: 10px; font-style: italic; color: #333;">
                            <?= $jadwal->guru ? Html::encode($jadwal->guru->nama_lengkap ?? $jadwal->guru->nama ?? '-') : '-' ?>
                        </td>
                    </tr>
                <?php 
                    $currentHari = $hariBaru; // Ikat hari saat ini
                endforeach; 
                ?>
            </tbody>
        </table>
    </div>
    <br>
<?php endforeach; ?>