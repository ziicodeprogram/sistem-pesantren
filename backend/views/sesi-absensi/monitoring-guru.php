<?php
use yii\helpers\Html;

$this->title = 'Monitoring KBM & Kehadiran Guru';
$this->params['breadcrumbs'][] = ['label' => 'Sesi Absensi', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$this->params['subtitle'] = 'Pantau kehadiran asatidz/guru dan sesi KBM aktif secara real-time hari ini';

// Action Form Tanggal dimasukkan ke dalam Header Card Layout secara rapi
ob_start();
?>
<div class="bg-white px-3 py-2 rounded-pill shadow-xs border d-inline-flex align-items-center">
    <?= Html::beginForm(['monitoring-guru'], 'get', ['class' => 'd-flex align-items-center m-0 gap-2']) ?>
        <label class="mb-0 text-muted small fw-bold d-none d-sm-inline"><i class="far fa-calendar-alt text-emerald-600 me-1"></i> Tanggal:</label>
        <?= Html::input('date', 'tanggal', $tanggal, ['class' => 'form-control form-control-sm border-0 bg-light fw-bold text-emerald-800 rounded-pill px-3', 'style' => 'width: 145px;']) ?>
        <?= Html::submitButton('<i class="fas fa-search"></i>', ['class' => 'btn btn-primary btn-sm rounded-circle shadow-xs', 'title' => 'Cari Jadwal']) ?>
        <?php if($tanggal != date('Y-m-d')): ?>
            <a href="<?= \yii\helpers\Url::to(['monitoring-guru']) ?>" class="btn btn-outline-danger btn-sm rounded-circle shadow-xs" title="Kembali ke Hari Ini"><i class="fas fa-undo"></i></a>
        <?php endif; ?>
    <?= Html::endForm() ?>
</div>
<?php
$this->params['headerActions'] = ob_get_clean();

// =========================================================
// 🚀 BATCH-PRELOAD ABSEN GURU, SESI & COUNT PRESENSI (ZERO N+1 & PG-SAFE)
// =========================================================
$totalJadwal = count($dataJadwal);
$guruHadir = 0;
$guruSedangMengajar = 0;
$jadwalIds = \yii\helpers\ArrayHelper::getColumn($dataJadwal, 'id');

$absenGuruMap = [];
$sesiMap = [];
$presensiCountMap = [];

if (!empty($jadwalIds)) {
    $absenGuruMap = \common\models\AbsenMengajar::find()
        ->where([
            'jadwal_id' => $jadwalIds,
            'tanggal' => $tanggal,
            'status' => \common\models\AbsenMengajar::STATUS_HADIR,
        ])
        ->indexBy('jadwal_id')
        ->all();

    $sesiRows = \common\models\SesiAbsensi::find()
        ->where(['pengampu_id' => $jadwalIds])
        ->andWhere(['or', ['tanggal' => $tanggal], ['is', 'tanggal', null]])
        ->orderBy(['status_aktif' => SORT_DESC, 'id' => SORT_DESC])
        ->all();
    foreach ($sesiRows as $sRow) {
        if (!isset($sesiMap[$sRow->pengampu_id])) {
            $sesiMap[$sRow->pengampu_id] = $sRow;
        }
    }

    $sesiIds = array_values(array_map(function ($s) { return (int)$s->id; }, $sesiMap));
    if (!empty($sesiIds)) {
        $countRows = (new \yii\db\Query())
            ->select(['sesi_id', 'cnt' => 'COUNT(*)'])
            ->from('presensi')
            ->where(['sesi_id' => $sesiIds])
            ->andWhere(['>=', 'waktu_scan', $tanggal . ' 00:00:00'])
            ->andWhere(['<=', 'waktu_scan', $tanggal . ' 23:59:59'])
            ->groupBy(['sesi_id'])
            ->all();
        foreach ($countRows as $cr) {
            $presensiCountMap[(int)$cr['sesi_id']] = (int)$cr['cnt'];
        }
    }
}

foreach ($dataJadwal as $jadwal) {
    $absenGuru = $absenGuruMap[$jadwal->id] ?? null;
    if ($absenGuru) {
        $guruHadir++;
        $sesi = $sesiMap[$jadwal->id] ?? null;
        if ($sesi && $sesi->status_aktif == 1) {
            $guruSedangMengajar++;
        }
    }
}

$guruBelum = $totalJadwal - $guruHadir;
$persenHadir = $totalJadwal > 0 ? round(($guruHadir / $totalJadwal) * 100) : 0;
?>

<div class="sesi-absensi-monitoring">

    <!-- 🌟 KARTU STATISTIK TERSTANDARISASI 🌟 -->
    <div class="row g-3 g-md-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 chart-card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex justify-content-center align-items-center shadow-xs" style="width: 52px; height: 52px; min-width: 52px; background: linear-gradient(135deg, #022c19 0%, #047857 100%); color: #ffffff; font-size: 1.35rem;">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">Jadwal Hari <?= Html::encode($namaHari) ?></div>
                        <h3 class="fw-bold text-dark m-0" style="font-size: 1.85rem;"><?= $totalJadwal ?> <small class="text-muted fs-6">Kelas</small></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 chart-card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex justify-content-center align-items-center shadow-xs" style="width: 52px; height: 52px; min-width: 52px; background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: #ffffff; font-size: 1.35rem;">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="w-100">
                        <div class="d-flex justify-content-between align-items-end mb-1">
                            <span class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">Guru Telah Buka Kelas</span>
                            <span class="fw-bold text-success"><?= $persenHadir ?>%</span>
                        </div>
                        <div class="progress mb-1" style="height: 7px; border-radius: 999px;">
                            <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" style="width: <?= $persenHadir ?>%"></div>
                        </div>
                        <h4 class="fw-bold text-success m-0" style="font-size: 1.55rem;">
                            <?= $guruHadir ?> <small class="text-muted fs-6">Hadir (<?= $guruSedangMengajar ?> Sedang Mengajar)</small>
                        </h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 chart-card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex justify-content-center align-items-center shadow-xs" style="width: 52px; height: 52px; min-width: 52px; background: linear-gradient(135deg, #e11d48 0%, #f43f5e 100%); color: #ffffff; font-size: 1.35rem;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">Belum Masuk / Kosong</div>
                        <h3 class="fw-bold text-danger m-0" style="font-size: 1.85rem;"><?= $guruBelum ?> <small class="text-muted fs-6">Guru</small></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 TABEL MONITORING KBM 🌟 -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark m-0"><i class="fas fa-list text-emerald-600 me-2"></i> Rincian Jadwal & Kehadiran Guru (<?= Html::encode($namaHari) ?>, <?= date('d M Y', strtotime($tanggal)) ?>)</h5>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle m-0 text-sm">
                <thead class="bg-light text-secondary font-weight-bold text-uppercase" style="font-size: 0.85rem; letter-spacing: 0.5px;">
                    <tr>
                        <th class="text-center py-3" width="5%">No</th>
                        <th class="py-3" width="22%">Nama Guru</th>
                        <th class="py-3" width="20%">Mata Pelajaran</th>
                        <th class="py-3 text-center" width="10%">Kelas</th>
                        <th class="py-3 text-center" width="15%">Jadwal KBM</th>
                        <th class="py-3 text-center" width="20%">Status Kehadiran Guru</th>
                        <th class="py-3 text-center" width="8%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataJadwal)): ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted"><i class="fas fa-bed fa-3x mb-3 opacity-50"></i><br>Tidak ada jadwal kelas untuk hari <?= Html::encode($namaHari) ?>.</td></tr>
                    <?php else: ?>
                        <?php 
                        $no = 1; 
                        $waktuSekarang = date('H:i:s');
                        $isHariIni = ($tanggal === date('Y-m-d'));

                        foreach ($dataJadwal as $jadwal): 
                            $sesiAbsensi = $sesiMap[$jadwal->id] ?? null;
                            $absenHariIni = $sesiAbsensi ? ($presensiCountMap[(int)$sesiAbsensi->id] ?? 0) : 0;

                            // Cek apakah guru sudah mengklik 'Mulai Kelas' lewat Portal Guru
                            $absenGuru = $absenGuruMap[$jadwal->id] ?? null;

                            $guruSudahBukaKelas = ($absenGuru !== null);
                            $jamMulai = !empty($jadwal->waktu_mulai) ? $jadwal->waktu_mulai : '00:00:00'; 
                            $jamSelesai = !empty($jadwal->waktu_selesai) ? $jadwal->waktu_selesai : '00:00:00';
                            $formatMulai = substr($jamMulai, 0, 5);
                            $formatSelesai = substr($jamSelesai, 0, 5);

                            // Penentuan Status yang Jujur & Presisi
                            $statusKode = '';
                            $bgColor = '';

                            if ($guruSudahBukaKelas) {
                                if ($sesiAbsensi && $sesiAbsensi->status_aktif == 1) {
                                    $statusKode = 'SEDANG_MENGAJAR';
                                    $bgColor = 'bg-warning-light';
                                } else {
                                    $statusKode = 'SELESAI';
                                    $bgColor = 'bg-success-light';
                                }
                            } else {
                                if ($isHariIni) {
                                    if ($waktuSekarang < $jamMulai) {
                                        $statusKode = 'BELUM_MULAI';
                                        $bgColor = '';
                                    } elseif ($waktuSekarang >= $jamMulai && $waktuSekarang <= $jamSelesai) {
                                        $statusKode = 'BELUM_MASUK';
                                        $bgColor = 'bg-warning-light';
                                    } else {
                                        $statusKode = 'TIDAK_HADIR';
                                        $bgColor = 'bg-danger-light';
                                    }
                                } elseif ($tanggal < date('Y-m-d')) {
                                    $statusKode = 'TIDAK_HADIR';
                                    $bgColor = 'bg-danger-light';
                                } else {
                                    $statusKode = 'BELUM_MULAI';
                                    $bgColor = '';
                                }
                            }
                        ?>
                            <tr class="<?= $bgColor ?>" style="border-bottom: 1px solid #f1f3f5;">
                                <td class="text-center font-weight-bold text-muted"><?= $no++ ?></td>
                                <td>
                                    <span class="font-weight-bold text-dark d-block" style="font-size: 1.05rem;">
                                        <?= Html::encode($jadwal->guru->nama_lengkap ?? 'Guru Terhapus') ?>
                                    </span>
                                    <small class="text-muted">NIP: <?= Html::encode($jadwal->guru->nip ?? '-') ?></small>
                                </td>
                                <td>
                                    <span class="font-weight-bold text-primary"><?= Html::encode($jadwal->mataPelajaran->nama_mapel ?? '-') ?></span><br>
                                    <?php if($jadwal->unit_id == 3): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle shadow-xs mt-1">Madin</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle shadow-xs mt-1">Formal</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="text-center">
                                    <span class="badge badge-kelas shadow-xs">
                                        <i class="fas fa-door-open me-1 text-emerald-600"></i>
                                        <?= Html::encode($jadwal->kelas->nama_kelas ?? '-') ?>
                                    </span>
                                </td>

                                <td class="text-center">
                                    <span class="badge badge-light border border-info shadow-sm px-2 py-2 text-dark d-block mb-1" style="font-size: 0.85rem;">
                                        <i class="far fa-clock text-info mr-1"></i> <?= $formatMulai ?> - <?= $formatSelesai ?> WIB
                                    </span>
                                </td>

                                <!-- 🌟 STATUS KEHADIRAN GURU REALISTIS 🌟 -->
                                <td class="text-center">
                                    <?php if ($statusKode === 'SEDANG_MENGAJAR'): ?>
                                        <div class="badge badge-warning shadow-sm px-3 py-1 mb-1 text-dark" style="border-radius: 20px; font-weight: 700; background-color: #ffc107;">
                                            <i class="fas fa-chalkboard-teacher mr-1"></i> SEDANG MENGAJAR
                                        </div>
                                        <div class="text-dark" style="font-size: 0.85rem;">
                                            Mulai Real: <span class="font-weight-bold text-primary"><?= date('H:i', strtotime($absenGuru->jam_absen)) ?> WIB</span>
                                        </div>
                                        <div class="text-muted" style="font-size: 0.8rem;">
                                            Siswa Absen: <span class="font-weight-bold text-dark"><?= $absenHariIni ?> Santri</span>
                                        </div>
                                    <?php elseif ($statusKode === 'SELESAI'): ?>
                                        <div class="badge badge-success shadow-sm px-3 py-1 mb-1" style="border-radius: 20px; font-weight: 700; background-color: #198754;">
                                            <i class="fas fa-check-double mr-1"></i> SELESAI HARI INI
                                        </div>
                                        <div class="text-dark" style="font-size: 0.85rem;">
                                            Mulai: <span class="font-weight-bold"><?= date('H:i', strtotime($absenGuru->jam_absen)) ?> WIB</span>
                                        </div>
                                        <div class="text-success font-weight-bold" style="font-size: 0.8rem;">
                                            <?= $absenHariIni ?> Santri Diabsen
                                        </div>
                                    <?php elseif ($statusKode === 'BELUM_MASUK'): ?>
                                        <div class="badge badge-danger shadow-sm px-3 py-1 mb-1" style="border-radius: 20px; font-weight: 700; background-color: #dc3545;">
                                            <i class="fas fa-exclamation-triangle mr-1"></i> BELUM MASUK KELAS
                                        </div>
                                        <div class="text-danger font-weight-bold" style="font-size: 0.82rem;">
                                            Jam Pelajaran Berlangsung<br>
                                            <small class="text-muted font-italic">(Guru Belum Mulai Kelas)</small>
                                        </div>
                                    <?php elseif ($statusKode === 'TIDAK_HADIR'): ?>
                                        <div class="badge badge-danger shadow-sm px-3 py-1 mb-1" style="border-radius: 20px; font-weight: 700; background-color: #842029;">
                                            <i class="fas fa-times-circle mr-1"></i> TIDAK HADIR / KOSONG
                                        </div>
                                        <div class="text-danger small font-weight-bold">
                                            Waktu KBM Habis (Alpa)
                                        </div>
                                    <?php else: ?>
                                        <div class="badge badge-secondary shadow-sm px-3 py-1 mb-1" style="border-radius: 20px; background-color: #6c757d;">
                                            <i class="far fa-clock mr-1"></i> MENUNGGU JADWAL
                                        </div>
                                        <div class="text-muted small">
                                            Mulai Pukul <?= $formatMulai ?> WIB
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <div class="d-inline-flex gap-1 align-items-center justify-content-center">
                                        <?php if ($sesiAbsensi && ($guruSudahBukaKelas || $sesiAbsensi->status_aktif == 1)): ?>
                                            <a href="<?= \yii\helpers\Url::to(['/sesi-absensi/view', 'id' => $sesiAbsensi->id, 'from' => 'monitoring-guru', 'tanggal' => $tanggal]) ?>" class="btn btn-sm btn-info rounded-circle shadow-sm" title="Lihat Data Absen Santri (Sesi Hari Ini)"><i class="fas fa-eye"></i></a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-secondary rounded-circle shadow-sm opacity-50" disabled title="Kelas Belum Dimulai Guru"><i class="fas fa-eye-slash"></i></button>
                                        <?php endif; ?>
                                        <?php 
                                            $namaKegiatanMapel = $sesiAbsensi ? $sesiAbsensi->nama_sesi : ('KBM: ' . ($jadwal->mataPelajaran->nama_mapel ?? '-') . ' (' . ($jadwal->kelas->nama_kelas ?? '-') . ')');
                                        ?>
                                        <a href="<?= \yii\helpers\Url::to(['/sesi-absensi/detail-kegiatan', 'kegiatan' => $namaKegiatanMapel, 'from' => 'monitoring-guru', 'tanggal' => $tanggal, 'sesi_id' => ($sesiAbsensi ? $sesiAbsensi->id : null)]) ?>" class="btn btn-sm btn-outline-primary rounded-circle shadow-sm" title="Track Record Lengkap Absensi Mapel Ini"><i class="fas fa-history"></i></a>
                                    </div>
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
    .bg-success-light { background-color: #f2fdf7 !important; }
    .bg-warning-light { background-color: #fff9e6 !important; }
    .bg-danger-light { background-color: #fff5f5 !important; }
    .table-hover tbody tr:hover { background-color: #f8f9fc !important; transform: translateY(-1px); box-shadow: 0 4px 6px rgba(0,0,0,0.04); z-index: 2; position: relative; }
</style>