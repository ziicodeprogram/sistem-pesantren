<?php
use yii\helpers\Html;
use yii\grid\GridView;
use common\models\Kelas;
use common\models\Presensi;

$this->title = 'Dashboard Portal Guru';
$this->params['breadcrumbs'][] = $this->title;

// ====================================================================
// 🌟 MESIN PENCARI UNIT MENGAJAR
// ====================================================================
$listUnitHTML = ''; 
if ($guru) {
    $arrayUnit = [];
    
    if ($guru->unit) {
        $arrayUnit[$guru->unit->id] = '<span class="badge bg-warning text-dark px-3 py-2 me-1 shadow-sm mb-1"><i class="fas fa-home me-1"></i> ' . Html::encode($guru->unit->nama_unit) . ' (Homebase)</span>';
    }
    
    $unitTambahan = \common\models\UnitPendidikan::find()
        ->innerJoin('guru_unit', 'guru_unit.unit_id = unit_pendidikan.id')
        ->where(['guru_unit.guru_id' => $guru->id])
        ->all();
        
    foreach ($unitTambahan as $ut) {
        if (!isset($arrayUnit[$ut->id])) {
            $arrayUnit[$ut->id] = '<span class="badge bg-info text-white px-3 py-2 me-1 shadow-sm mb-1"><i class="fas fa-chalkboard-teacher me-1"></i> ' . Html::encode($ut->nama_unit) . '</span>';
        }
    }
    
    $listUnitHTML = empty($arrayUnit) ? '<span class="text-muted font-italic">Belum ada izin unit</span>' : implode(' ', $arrayUnit);
}

// ====================================================================
// 🕵️‍♂️ RADAR WALI KELAS (PEMANTAUAN ABSENSI REAL-TIME)
// ====================================================================
$isWaliKelas = false;
$dataAlfaHariIni = [];
$namaKelasBinaan = [];

if ($guru) {
    // Cari apakah guru ini adalah Wali Kelas (Formal / Madin)
    $kelasBinaan = Kelas::find()->where(['guru_id' => $guru->id])->all();
    
    if (!empty($kelasBinaan)) {
        $isWaliKelas = true;
        $kelasIds = \yii\helpers\ArrayHelper::getColumn($kelasBinaan, 'id');
        
        foreach($kelasBinaan as $kls) {
            $namaKelasBinaan[] = Html::encode($kls->nama_kelas);
        }
        
        $hariIni = date('Y-m-d'); 
        
        // Tarik data absen Alfa khusus santri dari kelas binaannya
        $dataAlfaHariIni = Presensi::find()
            ->alias('p')
            ->joinWith(['santri s', 'sesi sesi']) 
            ->where(['p.status_kehadiran' => 'A'])
            ->andWhere(['or', ['s.kelas_id' => $kelasIds], ['s.kelas_madin_id' => $kelasIds]])
            ->andWhere(['between', 'p.waktu_scan', $hariIni . ' 00:00:00', $hariIni . ' 23:59:59']) 
            ->orderBy(['p.waktu_scan' => SORT_DESC])
            ->all();
    }
}
// ====================================================================
?>

<style>
.portal-guru-index .custom-tabs-guru {
    flex-wrap: nowrap;
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}
.portal-guru-index .custom-tabs-guru::-webkit-scrollbar {
    display: none;
}
.portal-guru-index .custom-tabs-guru .nav-link {
    white-space: nowrap;
    padding: 0.75rem 1.1rem;
}
.portal-guru-index .pg-aksi-stack {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.4rem;
}
.portal-guru-index .pg-aksi-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 0.35rem;
}

/* Mobile & Tablet Schedule Cards (< 992px) */
.pg-mobile-list {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    padding: 0.9rem;
    background: #f8fafc;
}
.pg-schedule-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left: 4px solid #cbd5e1;
    border-radius: 14px;
    padding: 0.95rem 1rem;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.pg-schedule-card.state-active {
    border-left-color: #10b981;
    background: #fcfffd;
}
.pg-schedule-card.state-ready {
    border-left-color: #059669;
}
.pg-schedule-card.state-done {
    border-left-color: #0ea5e9;
}
.pg-schedule-card.state-missed {
    border-left-color: #ef4444;
}
.pg-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.6rem;
    margin-bottom: 0.55rem;
}
.pg-card-mapel {
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.3;
    word-break: break-word;
}
.pg-card-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-bottom: 0.75rem;
}
.pg-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    color: #334155;
    border-radius: 8px;
    padding: 0.28rem 0.6rem;
    font-size: 0.78rem;
    font-weight: 600;
}
.pg-card-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.45rem;
}
.pg-card-actions .btn {
    min-height: 40px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    font-size: 0.82rem;
    font-weight: 700;
    border-radius: 10px;
    padding: 0.45rem 0.6rem;
    white-space: nowrap;
}
.pg-card-actions .pg-span-2 {
    grid-column: 1 / -1;
}
.pg-card-secondary {
    margin-top: 0.55rem;
    padding-top: 0.55rem;
    border-top: 1px dashed #e2e8f0;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.45rem;
}
.pg-card-secondary .btn {
    min-height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    font-size: 0.8rem;
    font-weight: 700;
    border-radius: 10px;
    padding: 0.38rem 0.55rem;
}

@media (max-width: 767.98px) {
    .portal-guru-index .pg-hero-avatar {
        width: 54px !important;
        height: 54px !important;
        font-size: 22px !important;
    }
    .portal-guru-index .pg-profil-th {
        width: 125px !important;
        font-size: 0.85rem;
    }
    .portal-guru-index .pg-hero-actions {
        width: 100%;
    }
    .portal-guru-index .pg-hero-actions .btn {
        flex: 1 1 auto;
    }
}
@media (max-width: 360px) {
    .pg-card-actions,
    .pg-card-secondary {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="portal-guru-index">
    
    <?php if ($guru): ?>
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 p-3 p-md-4 mb-4 rounded-4 shadow-sm" style="background: linear-gradient(135deg, #ffffff 0%, #f1f8ff 100%); border-left: 6px solid #047857;">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="position-relative flex-shrink-0">
                <?php if (!empty($guru->foto)): ?>
                    <?= Html::img('@web/uploads/guru/' . $guru->foto, ['class' => 'rounded-circle shadow pg-hero-avatar', 'style' => 'width: 72px; height: 72px; object-fit: cover; border: 3px solid #fff;']) ?>
                <?php else: ?>
                    <div class="rounded-circle bg-success d-flex align-items-center justify-content-center text-white shadow pg-hero-avatar" style="width: 72px; height: 72px; font-size: 30px; border: 3px solid #fff;">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="min-w-0">
                <h3 class="m-0 fw-bold text-dark" style="font-size: clamp(1.05rem, 4vw, 1.45rem);">Ahlan Wa Sahlan, Ustadz/ah <?= Html::encode($guru->nama_lengkap ?? $guru->nama ?? 'Guru') ?></h3>
                <p class="text-muted m-0 mt-1 small">Semoga hari mengajar Anda menyenangkan dan penuh keberkahan.</p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 pg-hero-actions">
            <?= Html::a('<i class="fas fa-book-reader me-1"></i> Modul Ajar Saya', ['/modul-ajar/index'], [
                'class' => 'btn btn-primary btn-sm px-3 py-2 shadow-sm fw-bold',
                'style' => 'border-radius: 10px;'
            ]) ?>
            <?= Html::a('<i class="fas fa-cloud-upload-alt me-1"></i> Upload Modul', ['/modul-ajar/create'], [
                'class' => 'btn btn-outline-primary btn-sm px-3 py-2 shadow-sm fw-bold',
                'style' => 'border-radius: 10px; background: #fff;'
            ]) ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================= -->
    <!-- 🚨 WIDGET RADAR WALI KELAS (HANYA MUNCUL JIKA WALI KELAS) -->
    <!-- ========================================================= -->
    <?php if ($isWaliKelas): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 14px; overflow: hidden;">
                <?php if (count($dataAlfaHariIni) > 0): ?>
                    <!-- JIKA ADA SANTRI ALFA -->
                    <div class="card-header bg-danger text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="m-0 fw-bold text-white" style="font-size: 1rem;">
                            <i class="fas fa-exclamation-triangle me-2"></i> Peringatan Wali Kelas
                        </h5>
                        <span class="badge bg-light text-danger px-3 py-2 rounded-pill fw-bold" style="font-size: 12.5px;">
                            <?= count($dataAlfaHariIni) ?> Santri Alfa Hari Ini
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="alert alert-warning border-0 rounded-0 mb-0 px-3 px-md-4 py-3 text-dark small">
                            <i class="fas fa-info-circle me-1"></i> 
                            Terdapat santri dari kelas binaan Anda (<b><?= implode(', ', $namaKelasBinaan) ?></b>) yang dilaporkan <b>TIDAK HADIR (ALFA)</b> pada hari ini.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle m-0">
                                <thead class="bg-light text-muted text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">
                                    <tr>
                                        <th class="ps-3 ps-md-4">Waktu Absen</th>
                                        <th>Nama Santri</th>
                                        <th>Kegiatan / Pelajaran</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dataAlfaHariIni as $alfa): ?>
                                    <tr>
                                        <td class="ps-3 ps-md-4 fw-bold text-danger text-nowrap">
                                            <i class="far fa-clock me-1"></i> <?= date('H:i', strtotime($alfa->waktu_scan)) ?> WIB
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark">
                                                <?= Html::encode($alfa->santri->nama_lengkap ?? 'Santri Terhapus') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary text-white px-2 py-1">
                                                <?= Html::encode($alfa->sesi->nama_sesi ?? 'Sesi Terhapus') ?>
                                            </span>
                                        </td>
                                        <td class="text-muted fst-italic small">
                                            <?= Html::encode($alfa->keterangan ?: 'Tanpa Keterangan') ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- JIKA AMAN TERKENDALI -->
                    <div class="card-header bg-success text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="m-0 fw-bold text-white" style="font-size: 1rem;">
                            <i class="fas fa-shield-alt me-2"></i> Radar Wali Kelas Aktif
                        </h5>
                        <span class="badge bg-light text-success px-3 py-2 rounded-pill fw-bold" style="font-size: 12.5px;">
                            Aman Terkendali
                        </span>
                    </div>
                    <div class="card-body px-3 px-md-4 py-3 py-md-4">
                        <h6 class="text-success fw-bold mb-1"><i class="fas fa-check-circle me-1"></i> Alhamdulillah!</h6>
                        <p class="text-muted small mb-0">Hingga saat ini, belum ada laporan santri Alfa di kelas binaan Anda (<b><?= implode(', ', $namaKelasBinaan) ?></b>) untuk sesi hari ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <!-- ========================================================= -->

    <div class="card card-primary card-outline card-outline-tabs shadow-sm border-0 rounded-4 overflow-hidden">
        <div class="card-header p-0 border-bottom bg-light">
            <ul class="nav nav-tabs custom-tabs-guru border-0" id="custom-tabs-guru" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active fw-bold" data-bs-toggle="pill" data-toggle="pill" href="#tab-sekolah" role="tab"><i class="fas fa-school me-2 text-primary"></i> Jadwal Sekolah</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold" data-bs-toggle="pill" data-toggle="pill" href="#tab-madin" role="tab"><i class="fas fa-mosque me-2 text-warning"></i> Jadwal Madin</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold" data-bs-toggle="pill" data-toggle="pill" href="#tab-profil" role="tab"><i class="fas fa-id-card me-2 text-info"></i> Profil Saya</a>
                </li>
            </ul>
        </div>
        
        <div class="card-body p-0">
            <div class="tab-content" id="custom-tabs-guruContent">
                
                <?php
                $resolveJadwalState = function($model) {
                    date_default_timezone_set('Asia/Jakarta');
                    $waktuSekarang = date('H:i:s');
                    $tanggalSekarang = date('Y-m-d');

                    $hariIniAngka = date('N');
                    $daftarHariBaku = [1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu', 7 => 'minggu'];
                    $hariIniNama = $daftarHariBaku[$hariIniAngka];

                    $isHariIni = \backend\controllers\SesiAbsensiController::cekKesesuaianHari($model->hari, $hariIniNama);

                    $sesi = \common\models\SesiAbsensi::find()
                        ->where(['pengampu_id' => $model->id])
                        ->andWhere(['or', ['tanggal' => $tanggalSekarang], ['is', 'tanggal', null]])
                        ->one();

                    $absenGuru = \common\models\AbsenMengajar::findOne([
                        'jadwal_id' => $model->id,
                        'tanggal' => $tanggalSekarang,
                    ]);

                    $guruHadir = ($absenGuru && $absenGuru->status === \common\models\AbsenMengajar::STATUS_HADIR);
                    $sedangMengajar = ($guruHadir && $sesi && $sesi->status_aktif == 1);

                    $jamMulai = !empty($model->waktu_mulai) ? $model->waktu_mulai : '00:00:00';
                    $jamSelesai = !empty($model->waktu_selesai) ? $model->waktu_selesai : '00:00:00';
                    $toleransiBuka = date('H:i:s', strtotime('-10 minutes', strtotime($jamMulai)));
                    $isLintasMalam = ($jamSelesai < $jamMulai);

                    $isWaktunya = $isLintasMalam
                        ? ($waktuSekarang >= $toleransiBuka || $waktuSekarang <= $jamSelesai)
                        : ($waktuSekarang >= $toleransiBuka && $waktuSekarang <= $jamSelesai);
                    $isLewat = (!$isLintasMalam && $waktuSekarang > $jamSelesai);

                    $hadirLive = 0;
                    $siLive = 0;
                    if ($sedangMengajar && $sesi) {
                        $hadirLive = (int)\common\models\Presensi::find()
                            ->where(['sesi_id' => $sesi->id])
                            ->andWhere(['in', 'status_kehadiran', ['Hadir', 'H']])
                            ->andWhere(['between', 'waktu_scan', $tanggalSekarang . ' 00:00:00', $tanggalSekarang . ' 23:59:59'])
                            ->count();
                        $siLive = (int)\common\models\Presensi::find()
                            ->where(['sesi_id' => $sesi->id])
                            ->andWhere(['in', 'status_kehadiran', ['S', 'I']])
                            ->andWhere(['between', 'waktu_scan', $tanggalSekarang . ' 00:00:00', $tanggalSekarang . ' 23:59:59'])
                            ->count();
                    }

                    $namaMapel = $model->mataPelajaran ? $model->mataPelajaran->nama_mapel : '-';
                    $namaKelas = $model->kelas ? $model->kelas->nama_kelas : '-';
                    return [
                        'sesi'           => $sesi,
                        'guruHadir'      => $guruHadir,
                        'sedangMengajar' => $sedangMengajar,
                        'isHariIni'      => $isHariIni,
                        'isWaktunya'     => $isWaktunya,
                        'isLewat'        => $isLewat,
                        'hadirLive'      => $hadirLive,
                        'siLive'         => $siLive,
                        'namaMapel'      => $namaMapel,
                        'namaKelas'      => $namaKelas,
                        'namaKegiatan'   => 'KBM: ' . $namaMapel . ' (' . $namaKelas . ')',
                        'hari'           => $model->hari ?? '-',
                        'mulai'          => $model->waktu_mulai ? date('H:i', strtotime($model->waktu_mulai)) : '...',
                        'selesai'        => $model->waktu_selesai ? date('H:i', strtotime($model->waktu_selesai)) : '...',
                    ];
                };

                // Render aksi desktop dalam 2 baris rapi (baris atas: kontrol kelas, baris bawah: Nilai & Absensi)
                $renderAksiKelas = function($model) use ($resolveJadwalState) {
                    $st = $resolveJadwalState($model);
                    $sesi = $st['sesi'];

                    if ($st['sedangMengajar']) {
                        $labelAktif = 'Aktif (' . $st['hadirLive'] . ' Hadir' . ($st['siLive'] > 0 ? ' • ' . $st['siLive'] . ' S/I' : '') . ')';
                        $primaryHtml = '<span class="badge bg-success text-white px-3 py-2 fw-bold" style="font-size: 0.78rem;"><i class="fas fa-broadcast-tower me-1"></i> ' . $labelAktif . '</span>'
                            . Html::a('<i class="fas fa-notes-medical me-1"></i> Sakit/Izin', ['input-sakit-izin', 'id' => $model->id], [
                                'class' => 'btn btn-warning text-dark btn-sm fw-bold rounded-pill px-3',
                                'title' => 'Input atau perbarui santri Sakit / Izin untuk kelas aktif ini',
                            ])
                            . Html::a('<i class="fas fa-qrcode me-1"></i> Scanner Manual', ['scan-kelas', 'id' => $sesi->id], [
                                'class' => 'btn btn-primary btn-sm fw-bold rounded-pill px-3'
                            ])
                            . Html::a('<i class="fas fa-stop-circle me-1"></i> Tutup Kelas', ['tutup-kelas', 'id' => $sesi->id], [
                                'class' => 'btn btn-danger btn-sm fw-bold rounded-pill px-3',
                                'data-method' => 'post',
                                'data-confirm' => 'Apakah Anda yakin ingin menutup kelas ini? Sesi absensi santri (Otomatis & Manual) akan ditutup.',
                                'data-confirm-title' => 'Tutup Kelas',
                                'data-confirm-ok' => 'Tutup Kelas',
                            ]);
                    } elseif ($st['guruHadir']) {
                        $primaryHtml = '<span class="badge bg-success text-white px-3 py-2 fw-bold" style="font-size: 0.8rem;"><i class="fas fa-check-circle me-1"></i> Selesai Mengajar</span>';
                    } elseif ($st['isHariIni'] && $st['isWaktunya']) {
                        $primaryHtml = Html::a('<i class="fas fa-satellite-dish me-1"></i> Mulai Otomatis', ['input-sakit-izin', 'id' => $model->id], [
                            'class' => 'btn btn-success btn-sm fw-bold rounded-pill px-3',
                            'title' => 'Input santri Sakit/Izin terlebih dahulu lalu nyalakan kelas untuk Portal Absensi Terpadu',
                        ]) . Html::a('<i class="fas fa-qrcode me-1"></i> Mulai Manual', ['mulai-kelas', 'id' => $model->id, 'mode' => 'manual'], [
                            'class' => 'btn btn-outline-success btn-sm fw-bold rounded-pill px-3',
                            'data-method' => 'post',
                            'data-confirm' => 'Mulai kelas dalam Mode Manual dan langsung buka halaman scanner kelas?',
                            'data-confirm-title' => 'Mulai Kelas Manual',
                            'data-confirm-ok' => 'Mulai Manual',
                            'title' => 'Nyalakan sesi dan langsung masuk ke halaman scanner kelas manual',
                        ]);
                    } elseif ($st['isHariIni'] && $st['isLewat']) {
                        $primaryHtml = '<span class="badge bg-danger text-white px-3 py-2 fw-bold" style="font-size: 0.8rem;"><i class="fas fa-times-circle me-1"></i> Jam Lewat</span>';
                    } else {
                        $primaryHtml = '<span class="badge bg-secondary bg-opacity-75 text-white px-3 py-2 fw-bold" style="font-size: 0.78rem;"><i class="fas fa-lock me-1"></i> Belum Jamnya</span>';
                    }

                    $secondaryHtml = Html::a('<i class="fas fa-award me-1"></i> Nilai', ['input-nilai', 'id' => $model->id], ['class' => 'btn btn-outline-warning text-dark btn-sm fw-bold rounded-pill px-3'])
                        . Html::a('<i class="fas fa-clipboard-list me-1"></i> Absensi', ['/sesi-absensi/detail-kegiatan', 'kegiatan' => $st['namaKegiatan']], ['class' => 'btn btn-outline-info btn-sm fw-bold rounded-pill px-3']);

                    return '<div class="pg-aksi-stack">'
                        . '<div class="pg-aksi-row">' . $primaryHtml . '</div>'
                        . '<div class="pg-aksi-row">' . $secondaryHtml . '</div>'
                        . '</div>';
                };

                // Render kartu jadwal bersih & lega untuk perangkat Mobile / Tablet (< 992px)
                $renderMobileCards = function($dataProvider, $accentClass, $emptyMessage) use ($resolveJadwalState) {
                    $models = $dataProvider->getModels();
                    if (empty($models)) {
                        return '<div class="p-4 text-center text-muted small">' . $emptyMessage . '</div>';
                    }

                    $html = '<div class="pg-mobile-list">';
                    foreach ($models as $model) {
                        $st = $resolveJadwalState($model);
                        $sesi = $st['sesi'];

                        $cardState = '';
                        $statusBadge = '<span class="badge rounded-pill text-bg-secondary flex-shrink-0"><i class="fas fa-lock me-1"></i>Belum Jamnya</span>';
                        $primaryButtons = '';

                        if ($st['sedangMengajar']) {
                            $cardState = 'state-active';
                            $statusLabel = 'Aktif • ' . $st['hadirLive'] . ' Hadir' . ($st['siLive'] > 0 ? ' • ' . $st['siLive'] . ' S/I' : '');
                            $statusBadge = '<span class="badge rounded-pill text-bg-success flex-shrink-0"><i class="fas fa-broadcast-tower me-1"></i>' . $statusLabel . '</span>';
                            $primaryButtons = '<div class="pg-card-actions">'
                                . Html::a('<i class="fas fa-notes-medical"></i><span>Sakit / Izin</span>', ['input-sakit-izin', 'id' => $model->id], [
                                    'class' => 'btn btn-warning text-dark shadow-xs',
                                ])
                                . Html::a('<i class="fas fa-qrcode"></i><span>Scan Manual</span>', ['scan-kelas', 'id' => $sesi->id], [
                                    'class' => 'btn btn-primary shadow-xs',
                                ])
                                . Html::a('<i class="fas fa-stop-circle"></i><span>Tutup Kelas</span>', ['tutup-kelas', 'id' => $sesi->id], [
                                    'class' => 'btn btn-danger shadow-xs pg-span-2',
                                    'data-method' => 'post',
                                    'data-confirm' => 'Apakah Anda yakin ingin menutup kelas ini? Sesi absensi santri (Otomatis & Manual) akan ditutup.',
                                    'data-confirm-title' => 'Tutup Kelas',
                                    'data-confirm-ok' => 'Tutup Kelas',
                                ])
                                . '</div>';
                        } elseif ($st['guruHadir']) {
                            $cardState = 'state-done';
                            $statusBadge = '<span class="badge rounded-pill text-bg-success flex-shrink-0"><i class="fas fa-check-circle me-1"></i>Selesai</span>';
                        } elseif ($st['isHariIni'] && $st['isWaktunya']) {
                            $cardState = 'state-ready';
                            $statusBadge = '<span class="badge rounded-pill text-bg-success flex-shrink-0"><i class="fas fa-play-circle me-1"></i>Waktunya</span>';
                            $primaryButtons = '<div class="pg-card-actions">'
                                . Html::a('<i class="fas fa-satellite-dish"></i><span>Mulai Otomatis</span>', ['input-sakit-izin', 'id' => $model->id], [
                                    'class' => 'btn btn-success shadow-xs',
                                ])
                                . Html::a('<i class="fas fa-qrcode"></i><span>Mulai Manual</span>', ['mulai-kelas', 'id' => $model->id, 'mode' => 'manual'], [
                                    'class' => 'btn btn-outline-success',
                                    'data-method' => 'post',
                                    'data-confirm' => 'Mulai kelas dalam Mode Manual dan langsung buka halaman scanner kelas?',
                                    'data-confirm-title' => 'Mulai Kelas Manual',
                                    'data-confirm-ok' => 'Mulai Manual',
                                ])
                                . '</div>';
                        } elseif ($st['isHariIni'] && $st['isLewat']) {
                            $cardState = 'state-missed';
                            $statusBadge = '<span class="badge rounded-pill text-bg-danger flex-shrink-0"><i class="fas fa-times-circle me-1"></i>Jam Lewat</span>';
                        }

                        $secondaryButtons = '<div class="pg-card-secondary">'
                            . Html::a('<i class="fas fa-award"></i><span>Input Nilai</span>', ['input-nilai', 'id' => $model->id], [
                                'class' => 'btn btn-outline-warning text-dark',
                            ])
                            . Html::a('<i class="fas fa-clipboard-list"></i><span>Rekap Absensi</span>', ['/sesi-absensi/detail-kegiatan', 'kegiatan' => $st['namaKegiatan']], [
                                'class' => 'btn btn-outline-info',
                            ])
                            . '</div>';

                        $html .= '<div class="pg-schedule-card ' . $cardState . '">'
                            . '<div class="pg-card-top">'
                            . '<div class="pg-card-mapel">' . Html::encode($st['namaMapel']) . '</div>'
                            . $statusBadge
                            . '</div>'
                            . '<div class="pg-card-meta">'
                            . '<span class="pg-meta-pill"><i class="fas fa-chalkboard ' . $accentClass . '"></i>' . Html::encode($st['namaKelas']) . '</span>'
                            . '<span class="pg-meta-pill"><i class="far fa-clock ' . $accentClass . '"></i>' . Html::encode($st['hari']) . ', ' . $st['mulai'] . ' - ' . $st['selesai'] . ' WIB</span>'
                            . '</div>'
                            . $primaryButtons
                            . $secondaryButtons
                            . '</div>';
                    }
                    $html .= '</div>';
                    return $html;
                };
                ?>

                <div class="tab-pane fade show active" id="tab-sekolah" role="tabpanel">
                    <!-- Tampilan Kartu Rapi untuk Mobile & Tablet (< 992px) -->
                    <div class="d-lg-none">
                        <?= $renderMobileCards($dpSekolah, 'text-primary', 'Tidak ada jadwal mengajar di Sekolah saat ini.') ?>
                    </div>

                    <!-- Tampilan Tabel untuk Desktop (>= 992px) -->
                    <div class="d-none d-lg-block table-responsive p-0">
                        <?= GridView::widget([
                            'dataProvider' => $dpSekolah,
                            'summary' => false,
                            'emptyText' => '<div class="p-4 text-center text-muted">Tidak ada jadwal mengajar di Sekolah saat ini.</div>',
                            'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                            'columns' => [
                                ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center', 'style' => 'width: 48px;']],
                                [
                                    'label' => 'Mata Pelajaran',
                                    'format' => 'raw',
                                    'value' => function($model) { return '<span class="fw-bold text-dark">' . Html::encode($model->mataPelajaran ? $model->mataPelajaran->nama_mapel : '-') . '</span>'; },
                                    'contentOptions' => ['style' => 'min-width: 170px;'],
                                ],
                                [
                                    'label' => 'Kelas',
                                    'format' => 'raw',
                                    'value' => function($model) { return "<div class='fw-bold text-dark'>" . Html::encode($model->kelas->nama_kelas ?? '-') . "</div>"; },
                                    'contentOptions' => ['class' => 'text-center text-nowrap'],
                                    'headerOptions' => ['class' => 'text-center'],
                                ],
                                [
                                    'label' => 'Waktu Mengajar',
                                    'format' => 'raw',
                                    'value' => function($model) {
                                        $hari = Html::encode($model->hari ?? '-');
                                        $mulai = $model->waktu_mulai ? date('H:i', strtotime($model->waktu_mulai)) : '...';
                                        $selesai = $model->waktu_selesai ? date('H:i', strtotime($model->waktu_selesai)) : '...';
                                        return "<span class='badge bg-light border shadow-xs px-3 py-2 text-dark fw-bold text-nowrap' style='font-size: 0.84rem;'><i class='far fa-clock text-primary me-1'></i> {$hari}, {$mulai} - {$selesai} WIB</span>";
                                    },
                                    'contentOptions' => ['class' => 'text-center'],
                                    'headerOptions' => ['class' => 'text-center'],
                                ],
                                [
                                    'label' => 'Aksi Kelas',
                                    'format' => 'raw',
                                    'value' => $renderAksiKelas,
                                    'contentOptions' => ['class' => 'text-center', 'style' => 'min-width: 280px;'],
                                    'headerOptions' => ['class' => 'text-center'],
                                ],
                            ],
                        ]); ?>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-madin" role="tabpanel">
                    <!-- Tampilan Kartu Rapi untuk Mobile & Tablet (< 992px) -->
                    <div class="d-lg-none">
                        <?= $renderMobileCards($dpMadin, 'text-warning', 'Tidak ada jadwal mengajar di Madin saat ini.') ?>
                    </div>

                    <!-- Tampilan Tabel untuk Desktop (>= 992px) -->
                    <div class="d-none d-lg-block table-responsive p-0">
                        <?= GridView::widget([
                            'dataProvider' => $dpMadin,
                            'summary' => false,
                            'emptyText' => '<div class="p-4 text-center text-muted">Tidak ada jadwal mengajar di Madin saat ini.</div>',
                            'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                            'columns' => [
                                ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center', 'style' => 'width: 48px;']],
                                [
                                    'label' => 'Mata Pelajaran',
                                    'format' => 'raw',
                                    'value' => function($model) { return '<span class="fw-bold text-dark">' . Html::encode($model->mataPelajaran ? $model->mataPelajaran->nama_mapel : '-') . '</span>'; },
                                    'contentOptions' => ['style' => 'min-width: 170px;'],
                                ],
                                [
                                    'label' => 'Kelas',
                                    'format' => 'raw',
                                    'value' => function($model) { return "<div class='fw-bold text-dark'>" . Html::encode($model->kelas->nama_kelas ?? '-') . "</div>"; },
                                    'contentOptions' => ['class' => 'text-center text-nowrap'],
                                    'headerOptions' => ['class' => 'text-center'],
                                ],
                                [
                                    'label' => 'Waktu Mengajar',
                                    'format' => 'raw',
                                    'value' => function($model) {
                                        $hari = Html::encode($model->hari ?? '-');
                                        $mulai = $model->waktu_mulai ? date('H:i', strtotime($model->waktu_mulai)) : '...';
                                        $selesai = $model->waktu_selesai ? date('H:i', strtotime($model->waktu_selesai)) : '...';
                                        return "<span class='badge bg-light border shadow-xs px-3 py-2 text-dark fw-bold text-nowrap' style='font-size: 0.84rem;'><i class='far fa-clock text-warning me-1'></i> {$hari}, {$mulai} - {$selesai} WIB</span>";
                                    },
                                    'contentOptions' => ['class' => 'text-center'],
                                    'headerOptions' => ['class' => 'text-center'],
                                ],
                                [
                                    'label' => 'Aksi Kelas',
                                    'format' => 'raw',
                                    'value' => $renderAksiKelas,
                                    'contentOptions' => ['class' => 'text-center', 'style' => 'min-width: 280px;'],
                                    'headerOptions' => ['class' => 'text-center'],
                                ],
                            ],
                        ]); ?>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-profil" role="tabpanel">
                    <?php if($guru): ?>
                    <div class="p-3 p-md-4 bg-white">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped mb-0">
                                <tbody>
                                    <tr>
                                        <th class="pg-profil-th" style="width: 220px;"><i class="fas fa-user text-muted me-2"></i> Nama Lengkap</th>
                                        <td><span class="fw-bold"><?= Html::encode($guru->nama_lengkap ?? $guru->nama ?? '-') ?></span></td>
                                    </tr>
                                    <tr>
                                        <th class="pg-profil-th"><i class="fas fa-id-badge text-muted me-2"></i> NIP / NIK</th>
                                        <td><?= Html::encode($guru->nip ?? '-') ?></td>
                                    </tr>
                                    <tr>
                                        <th class="pg-profil-th"><i class="fas fa-venus-mars text-muted me-2"></i> Jenis Kelamin</th>
                                        <td><?= Html::encode($guru->jenis_kelamin ?? $guru->jk ?? '-') ?></td>
                                    </tr>
                                    <tr>
                                        <th class="pg-profil-th"><i class="fas fa-building text-muted me-2"></i> Unit Mengajar</th>
                                        <td>
                                            <?= $listUnitHTML ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="alert alert-info mt-3 mb-0 border-0 shadow-sm small">
                            <i class="fas fa-info-circle me-2"></i> Gunakan menu profil di pojok kanan atas untuk mengubah password atau foto profil.
                        </div>
                    </div>
                    <?php else: ?>
                        <div class="p-4 text-center text-danger">Data profil guru tidak ditemukan di sistem.</div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>