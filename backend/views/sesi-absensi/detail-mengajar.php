<?php
use yii\helpers\Html;

$bulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

// Konversi Hari ke Bahasa Indonesia
function getHariIndo($date) {
    $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    return $hari[date('l', strtotime($date))];
}

// Hitung Ulang Total Hadir vs Bolos Global
$totalHadirGlobal = 0;
$totalBolosGlobal = 0;
if (!empty($rekapPerMapel)) {
    foreach ($rekapPerMapel as $m) {
        $totalHadirGlobal += (int)($m['total_hadir'] ?? 0);
        $totalBolosGlobal += (int)($m['total_bolos'] ?? 0);
    }
} else {
    foreach ($dataMengajar as $row) {
        $isKosong = (isset($row['status_guru']) && $row['status_guru'] === 'Kosong') || (isset($row['status_aktif']) && $row['status_aktif'] == 2);
        if ($isKosong) {
            $totalBolosGlobal++;
        } else {
            $totalHadirGlobal++;
        }
    }
}

$unitObj = !empty($idUnit) ? \common\models\UnitPendidikan::findOne($idUnit) : null;

$this->title = 'Detail Riwayat Mengajar';
$this->params['breadcrumbs'][] = ['label' => 'Rekap Mengajar', 'url' => ['rekap-guru', 'bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $idUnit]];
$this->params['breadcrumbs'][] = $guru->nama_lengkap;
?>

<div class="sesi-absensi-detail-mengajar">
    
    <!-- 🌟 BANNER HEADER 🌟 -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px; background: linear-gradient(135deg, #17a2b8 0%, #0d6efd 100%);">
        <div class="card-body text-white p-4 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h4 class="font-weight-bold m-0"><i class="fas fa-user-tie mr-2"></i> <?= Html::encode($guru->nama_lengkap) ?></h4>
                <p class="m-0 mt-1" style="opacity: 0.9;">
                    Periode Laporan: <b><?= $bulanList[$bulan] ?> <?= $tahun ?></b>
                    <?php if ($unitObj): ?>
                        <span class="badge bg-warning text-dark ml-2 px-2 py-1 font-weight-bold rounded-pill"><i class="fas fa-school mr-1"></i> <?= Html::encode($unitObj->nama_unit) ?></span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="mt-3 mt-md-0 d-flex align-items-center">
                <div class="mr-4 text-center">
                    <span class="d-block small text-uppercase font-weight-bold" style="opacity: 0.8; letter-spacing: 1px;">Sesi Hadir</span>
                    <span class="font-weight-bold" style="font-size: 1.8rem;"><?= $totalHadirGlobal ?></span>
                </div>
                <div class="mr-4 text-center">
                    <span class="d-block small text-uppercase font-weight-bold text-warning" style="opacity: 0.8; letter-spacing: 1px;">Bolos/Alpa</span>
                    <span class="font-weight-bold text-warning" style="font-size: 1.8rem;"><?= $totalBolosGlobal ?></span>
                </div>
                <div>
                    <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali', ['rekap-guru', 'bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $idUnit], ['class' => 'btn btn-light text-info font-weight-bold rounded-pill shadow-sm mr-2']) ?>
                    <button class="btn btn-warning font-weight-bold rounded-pill shadow-sm text-dark" onclick="window.print()"><i class="fas fa-print mr-1"></i> Cetak Bukti</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 TABEL 1: REKAPITULASI PER MATA PELAJARAN 🌟 -->
    <h5 class="font-weight-bold text-dark mb-3"><i class="fas fa-chart-pie text-primary mr-2"></i> Statistik Mengajar per Mata Pelajaran</h5>
    <div class="card shadow-sm border-0 mb-5" style="border-radius: 12px; overflow: hidden;">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-bordered align-middle m-0">
                <thead class="bg-light text-dark font-weight-bold text-uppercase" style="font-size: 0.85rem;">
                    <tr>
                        <th class="text-center py-3" width="5%">No</th>
                        <th class="py-3" width="45%">Mata Pelajaran yang Diampu</th>
                        <th class="text-center py-3" width="20%">Kelas</th>
                        <th class="text-center py-3 bg-success text-white" width="15%">Masuk (Kali)</th>
                        <th class="text-center py-3 bg-danger text-white" width="15%">Bolos (Kali)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($rekapPerMapel)): ?>
                        <tr><td colspan="5" class="py-4 text-center text-muted">Belum ada beban mengajar.</td></tr>
                    <?php else: ?>
                        <?php foreach($rekapPerMapel as $idx => $mapel): ?>
                        <tr>
                            <td class="text-center font-weight-bold text-muted"><?= $idx + 1 ?></td>
                            <td class="font-weight-bold text-primary" style="font-size: 1.05rem;">
                                <?= Html::encode($mapel['nama_mapel'] ?? '-') ?>
                            </td>
                            <td class="text-center font-weight-bold text-secondary">
                                <span class="badge badge-dark px-3 py-1"><?= Html::encode($mapel['nama_kelas'] ?? '-') ?></span>
                            </td>
                            <td class="text-center font-weight-bold" style="font-size: 1.2rem; color: #198754;">
                                <?= $mapel['total_hadir'] ?>
                            </td>
                            <td class="text-center font-weight-bold" style="font-size: 1.2rem; color: #dc3545;">
                                <?= $mapel['total_bolos'] ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 🌟 TABEL 2: RINCIAN HISTORI MENGAJAR HARIAN 🌟 -->
    <h5 class="font-weight-bold text-dark mb-3"><i class="fas fa-list-alt text-info mr-2"></i> Rincian Histori Mengajar Harian</h5>
    <div class="card shadow-sm border-0" style="border-radius: 15px; overflow: hidden;">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="bg-light text-muted font-weight-bold text-uppercase" style="font-size: 0.85rem;">
                    <tr>
                        <th class="text-center py-3" width="5%">No</th>
                        <th class="py-3" width="15%">Tanggal</th>
                        <th class="py-3" width="35%">Kegiatan / Mata Pelajaran</th>
                        <th class="text-center py-3" width="15%">Jam Sesi</th>
                        <th class="text-center py-3" width="15%">Kehadiran Guru</th>
                        <th class="text-center py-3" width="15%">Siswa Diabsen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($dataMengajar)): ?>
                        <tr><td colspan="6" class="py-5 text-center text-muted">Belum ada riwayat mengajar bulan ini.</td></tr>
                    <?php else: ?>
                        <?php foreach($dataMengajar as $index => $row): ?>
                        <?php 
                            $isBolos = (isset($row['status_guru']) && $row['status_guru'] === 'Kosong') || (isset($row['status_aktif']) && $row['status_aktif'] == 2); 
                            $namaSesiBersih = str_replace('[BOLOS] ', '', $row['nama_sesi']);
                        ?>
                        <tr style="border-bottom: 1px solid #f1f3f5; <?= $isBolos ? 'background-color: #fff5f5;' : '' ?>">
                            <td class="text-center font-weight-bold text-muted"><?= $index + 1 ?></td>
                            <td>
                                <span class="font-weight-bold text-dark"><?= date('d M Y', strtotime($row['tanggal_mengajar'])) ?></span><br>
                                <small class="text-muted"><?= getHariIndo($row['tanggal_mengajar']) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-light border shadow-sm px-3 py-2 text-dark font-weight-bold" style="font-size: 0.95rem; <?= $isBolos ? 'border-color: #dc3545 !important;' : 'border-color: #0dcaf0 !important;' ?>">
                                    <i class="fas fa-book-open <?= $isBolos ? 'text-danger' : 'text-info' ?> mr-1"></i> <?= Html::encode($namaSesiBersih) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="font-weight-bold text-secondary" style="font-size: 1rem;"><?= !empty($row['jam_buka_kelas']) ? date('H:i', strtotime($row['jam_buka_kelas'])) : '-' ?> WIB</span>
                            </td>
                            <td class="text-center">
                                <?php if($isBolos): ?>
                                    <span class="badge badge-danger px-3 py-2 shadow-sm" style="border-radius: 20px;">
                                        <i class="fas fa-times-circle mr-1"></i> TIDAK HADIR / KOSONG
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-success px-3 py-2 shadow-sm" style="border-radius: 20px;">
                                        <i class="fas fa-check-circle mr-1"></i> HADIR
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center font-weight-bold text-dark">
                                <i class="fas fa-users <?= $isBolos ? 'text-danger' : 'text-success' ?> mr-1"></i> <?= $row['jumlah_siswa_diabsen'] ?> Anak
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    @media print {
        body { background-color: #fff !important; }
        .btn, aside, nav, footer { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        .card-body.text-white { color: #000 !important; background: transparent !important; padding: 0 !important; margin-bottom: 20px;}
        .table { border: 1px solid #000 !important; }
        .table th, .table td { border-color: #000 !important; color: #000 !important; }
        .badge-success { background-color: transparent !important; color: #28a745 !important; border: 1px solid #28a745 !important; }
        .badge-danger { background-color: transparent !important; color: #dc3545 !important; border: 1px solid #dc3545 !important; }
    }
</style>