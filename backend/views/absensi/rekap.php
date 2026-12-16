<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Rekapitulasi Absensi GPS Guru';
$this->params['breadcrumbs'][] = ['label' => 'Absensi GPS', 'url' => ['/absensi/index']];
$this->params['breadcrumbs'][] = 'Rekap Bulanan';

$bulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tahunList = array_combine(range(date('Y') - 3, date('Y') + 1), range(date('Y') - 3, date('Y') + 1));

// Cari nama unit yang aktif
$namaUnitAktif = 'Semua Unit Pendidikan';
if (!empty($selectedUnitId)) {
    foreach ($allUnits as $u) {
        if ($u->id == $selectedUnitId) {
            $namaUnitAktif = $u->nama_unit;
            break;
        }
    }
}
$brand = \common\models\User::getPesantrenBrand();
$namaBrandUpper = strtoupper((string)($brand['full'] ?? $brand['nama'] ?? 'PONDOK PESANTREN'));
$subBrand = (string)($brand['subnama'] ?? 'SISTEM INFORMASI PESANTREN');
?>

<div class="absensi-rekap-container mb-5">

    <!-- 🌟 KOP RESMI CETAK (HANYA MUNCUL SAAT CETAK / PRINT) 🌟 -->
    <div class="d-none d-print-block print-header mb-4 text-center">
        <div style="border-bottom: 3px double #1f2937; padding-bottom: 12px; margin-bottom: 15px;">
            <h3 style="font-size: 18pt; font-weight: 800; margin: 0; color: #111827; text-transform: uppercase; letter-spacing: 0.5px;">
                <?= Html::encode($namaBrandUpper) ?>
            </h3>
            <p style="font-size: 10pt; margin: 2px 0; color: #4b5563;">
                <?= Html::encode($subBrand) ?>
            </p>
        </div>
        <h4 style="font-size: 14pt; font-weight: 700; margin: 5px 0 2px 0; color: #047857; text-transform: uppercase;">
            LAPORAN REKAPITULASI KEHADIRAN ABSENSI GPS TENAGA PENDIDIK
        </h4>
        <p style="font-size: 10.5pt; margin: 0; color: #374151;">
            Periode: <b><?= $bulanList[$bulan] ?> <?= $tahun ?></b> &nbsp;|&nbsp; Unit: <b><?= Html::encode($namaUnitAktif) ?></b> &nbsp;|&nbsp; Dicetak: <b><?= date('d/m/Y H:i') ?> WIB</b>
        </p>
    </div>

    <!-- 🌟 HERO BANNER CARD 🌟 -->
    <div class="card border-0 shadow-sm mb-4 rounded-4 hero-banner text-white no-print" style="background: linear-gradient(135deg, #064e3b 0%, #047857 55%, #059669 100%);">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center">
                    <div class="hero-icon-box bg-white bg-opacity-20 rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 60px; height: 60px; backdrop-filter: blur(4px);">
                        <i class="fas fa-calendar-check fa-2x text-warning"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-1 text-white">Rekapitulasi Absensi GPS Guru</h3>
                        <p class="mb-0 text-white-50" style="font-size: 0.95rem;">
                            Monitoring komprehensif kehadiran tenaga pendidik, persentase disiplin, dan verifikasi geofencing GPS.
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?= Html::a('<i class="fas fa-radar me-1"></i> Monitoring Hari Ini', ['/absensi/index'], ['class' => 'btn btn-outline-light rounded-pill px-3 fw-bold btn-sm shadow-sm']) ?>
                    
                    <div class="btn-group">
                        <button type="button" class="btn btn-warning text-dark fw-bold rounded-pill px-3 btn-sm shadow-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-file-export me-1"></i> Export Rekap
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
                            <li>
                                <a class="dropdown-item py-2" href="<?= Url::to(['/absensi/export-rekap', 'bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $selectedUnitId, 'q' => $q, 'format' => 'excel']) ?>">
                                    <i class="fas fa-file-excel text-success me-2"></i> Export Excel (.xls)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?= Url::to(['/absensi/export-rekap', 'bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $selectedUnitId, 'q' => $q, 'format' => 'csv']) ?>">
                                    <i class="fas fa-file-csv text-primary me-2"></i> Export CSV (.csv)
                                </a>
                            </li>
                        </ul>
                    </div>

                    <button class="btn btn-light text-success fw-bold rounded-pill px-3 btn-sm shadow-sm" onclick="window.print()">
                        <i class="fas fa-print me-1"></i> Cetak Dokumen
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 KPI SUMMARY METRICS (4 CARDS) 🌟 -->
    <div class="row g-3 mb-4 no-print">
        <!-- Card 1: Total Guru -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 stat-card">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="stat-icon-wrapper rounded-3 bg-emerald-light text-emerald me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: #ecfdf5; color: #059669;">
                        <i class="fas fa-chalkboard-teacher fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-medium">Total Tenaga Pendidik</div>
                        <div class="fs-4 fw-bold text-dark mb-0"><?= number_format($totalGuru, 0, ',', '.') ?> <span class="fs-6 fw-normal text-muted">Guru</span></div>
                        <div class="small text-muted text-truncate" style="max-width: 170px;">
                            <i class="fas fa-school text-emerald me-1"></i><?= Html::encode($namaUnitAktif) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Rata-rata Kehadiran -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 stat-card">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="stat-icon-wrapper rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: #e0f2fe; color: #0284c7;">
                        <i class="fas fa-chart-line fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-medium">Rata-rata Kehadiran</div>
                        <div class="fs-4 fw-bold text-dark mb-0"><?= $rataRataKehadiran ?>%</div>
                        <div class="progress mt-1" style="height: 6px; border-radius: 10px;">
                            <div class="progress-bar <?= $rataRataKehadiran >= 85 ? 'bg-success' : ($rataRataKehadiran >= 70 ? 'bg-info' : 'bg-warning') ?>" 
                                 role="progressbar" style="width: <?= min(100, $rataRataKehadiran) ?>%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Akumulasi Hadir -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 stat-card">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="stat-icon-wrapper rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: #d1fae5; color: #047857;">
                        <i class="fas fa-check-double fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-medium">Total Hari Hadir</div>
                        <div class="fs-4 fw-bold text-success mb-0"><?= number_format($totalHadirKumulatif, 0, ',', '.') ?> <span class="fs-6 fw-normal text-muted">Hari</span></div>
                        <div class="small text-muted">
                            <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-0.5 rounded-pill">
                                <?= $guruDisiplinTinggi ?> Guru Disiplin Tinggi (≥90%)
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: Izin, Sakit & Alpa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 stat-card">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="stat-icon-wrapper rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: #fef3c7; color: #d97706;">
                        <i class="fas fa-user-clock fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="text-muted small fw-medium">Izin, Sakit & Alpa</div>
                        <div class="fs-4 fw-bold text-dark mb-0">
                            <span class="text-primary"><?= $totalIzinKumulatif ?></span> / 
                            <span class="text-warning"><?= $totalSakitKumulatif ?></span> / 
                            <span class="text-danger"><?= $totalAlpaKumulatif ?></span>
                        </div>
                        <div class="small text-muted" style="font-size: 11px;">
                            <span class="text-primary">Izin: <?= $totalIzinKumulatif ?></span> &bull; 
                            <span class="text-warning">Skt: <?= $totalSakitKumulatif ?></span> &bull; 
                            <span class="text-danger">Alpa: <?= $totalAlpaKumulatif ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 FILTER PANEL CARD 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 filter-panel no-print">
        <div class="card-body p-3 p-md-4">
            <?= Html::beginForm(['/absensi/rekap'], 'get', ['id' => 'formFilterRekap', 'class' => 'row g-3 align-items-end']) ?>
                
                <!-- Bulan -->
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-calendar-alt text-emerald me-1"></i> Bulan</label>
                    <select name="bulan" class="form-select rounded-3 shadow-none border-secondary-subtle fw-semibold" onchange="this.form.submit()">
                        <?php foreach($bulanList as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($k == $bulan) ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Tahun -->
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-calendar me-1 text-emerald"></i> Tahun</label>
                    <select name="tahun" class="form-select rounded-3 shadow-none border-secondary-subtle fw-semibold" onchange="this.form.submit()">
                        <?php foreach($tahunList as $th): ?>
                            <option value="<?= $th ?>" <?= ($th == $tahun) ? 'selected' : '' ?>><?= $th ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Unit Pendidikan (Super Admin Selector) -->
                <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-school text-emerald me-1"></i> Unit Pendidikan</label>
                    <?php if ($isSuperAdmin): ?>
                        <select name="unit_id" class="form-select rounded-3 shadow-none border-secondary-subtle fw-semibold" onchange="this.form.submit()">
                            <option value="all" <?= (empty($selectedUnitId)) ? 'selected' : '' ?>>-- Semua Unit Pendidikan --</option>
                            <?php foreach($allUnits as $u): ?>
                                <option value="<?= $u->id ?>" <?= ($selectedUnitId == $u->id) ? 'selected' : '' ?>>
                                    <?= Html::encode($u->nama_unit) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" class="form-control rounded-3 bg-light border-secondary-subtle fw-semibold text-muted" 
                               value="<?= Html::encode($namaUnitAktif) ?>" readonly title="Terkunci pada unit wewenang Anda">
                        <input type="hidden" name="unit_id" value="<?= Html::encode($selectedUnitId) ?>">
                    <?php endif; ?>
                </div>

                <!-- Pencarian Nama / NIP -->
                <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-search text-emerald me-1"></i> Cari Guru / NIP</label>
                    <div class="input-group">
                        <input type="text" name="q" class="form-control rounded-start-3 shadow-none border-secondary-subtle" 
                               placeholder="Nama atau NIP..." value="<?= Html::encode($q) ?>">
                        <?php if(!empty($q)): ?>
                            <a href="<?= Url::to(['/absensi/rekap', 'bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $selectedUnitId]) ?>" 
                               class="btn btn-outline-secondary" title="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-emerald text-white fw-bold px-3" style="background-color: #047857;">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <!-- Status Filter & Reset -->
                <div class="col-12 col-lg-2 d-flex gap-2">
                    <div class="w-100">
                        <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-filter text-emerald me-1"></i> Status</label>
                        <select name="status_filter" class="form-select rounded-3 shadow-none border-secondary-subtle small fw-semibold" onchange="this.form.submit()">
                            <option value="all" <?= ($status_filter === 'all') ? 'selected' : '' ?>>Semua Tingkat</option>
                            <option value="disiplin" <?= ($status_filter === 'disiplin') ? 'selected' : '' ?>>≥90% Sangat Baik</option>
                            <option value="cukup" <?= ($status_filter === 'cukup') ? 'selected' : '' ?>>50-89% Cukup/Baik</option>
                            <option value="kurang" <?= ($status_filter === 'kurang') ? 'selected' : '' ?>>&lt;50% Rendah</option>
                            <option value="alpa" <?= ($status_filter === 'alpa') ? 'selected' : '' ?>>Memiliki Alpa</option>
                        </select>
                    </div>
                </div>

            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- 🌟 TABEL REKAPITULASI DATA 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border-top: 4px solid #047857 !important;">
        
        <!-- Table Header Bar -->
        <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-table-list text-emerald me-2"></i>Data Rekapitulasi Presensi
                </h5>
                <span class="badge bg-emerald-subtle text-emerald border border-emerald-subtle rounded-pill px-3 py-1.5 fw-semibold" style="background-color: #ecfdf5; color: #047857;">
                    Periode: <?= $bulanList[$bulan] ?> <?= $tahun ?>
                </span>
                <?php if(!empty($selectedUnitId)): ?>
                    <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1">
                        <?= Html::encode($namaUnitAktif) ?>
                    </span>
                <?php endif; ?>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1">
                    <?= count($dataRekap) ?> Data Ditampilkan
                </span>
            </div>

            <!-- Instant In-Table Quick Filter (No Reload) -->
            <div class="no-print">
                <div class="input-group input-group-sm" style="max-width: 260px;">
                    <span class="input-group-text bg-light border-secondary-subtle"><i class="fas fa-filter text-muted"></i></span>
                    <input type="text" id="instantTableFilter" class="form-control border-secondary-subtle shadow-none" 
                           placeholder="Filter cepat tabel..." onkeyup="filterTableLive()">
                </div>
            </div>
        </div>

        <!-- Table Responsive -->
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle m-0" id="tabelRekapitulasi">
                <thead class="table-light text-center border-bottom">
                    <tr class="align-middle">
                        <th width="4%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">No</th>
                        <th width="32%" class="py-3 text-start text-secondary text-uppercase fw-bold" style="font-size: 11px;">Identitas Guru & Lembaga</th>
                        <th width="9%" class="py-3 text-uppercase fw-bold text-success" style="font-size: 11px;"><i class="fas fa-check-circle me-1"></i> Hadir</th>
                        <th width="9%" class="py-3 text-uppercase fw-bold text-info" style="font-size: 11px;"><i class="fas fa-envelope-open-text me-1"></i> Izin</th>
                        <th width="9%" class="py-3 text-uppercase fw-bold text-warning" style="font-size: 11px;"><i class="fas fa-procedures me-1"></i> Sakit</th>
                        <th width="9%" class="py-3 text-uppercase fw-bold text-danger" style="font-size: 11px;"><i class="fas fa-times-circle me-1"></i> Alpa</th>
                        <th width="16%" class="py-3 text-uppercase fw-bold text-secondary" style="font-size: 11px;">Tingkat Kehadiran</th>
                        <th width="12%" class="py-3 text-uppercase fw-bold text-secondary no-print" style="font-size: 11px;">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-center" id="tabelRekapBody">
                    <?php if (empty($dataRekap)): ?>
                        <tr>
                            <td colspan="8" class="py-5 text-center text-muted">
                                <div class="py-4">
                                    <i class="fas fa-search-minus fa-3x text-muted opacity-50 mb-3"></i>
                                    <h6 class="fw-bold text-secondary">Tidak ada data kehadiran yang sesuai filter.</h6>
                                    <p class="small text-muted mb-3">Silakan ganti bulan, tahun, unit pendidikan, atau bersihkan kata kunci pencarian.</p>
                                    <a href="<?= Url::to(['/absensi/rekap', 'bulan' => date('m'), 'tahun' => date('Y')]) ?>" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                        <i class="fas fa-redo me-1"></i> Reset ke Bulan Ini
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $avatarGradients = [
                            'linear-gradient(135deg, #059669 0%, #10b981 100%)',
                            'linear-gradient(135deg, #0284c7 0%, #38bdf8 100%)',
                            'linear-gradient(135deg, #7c3aed 0%, #a855f7 100%)',
                            'linear-gradient(135deg, #d97706 0%, #fbbf24 100%)',
                            'linear-gradient(135deg, #0d9488 0%, #14b8a6 100%)',
                            'linear-gradient(135deg, #4f46e5 0%, #818cf8 100%)',
                        ];
                        ?>
                        <?php foreach ($dataRekap as $index => $row): ?>
                            <?php
                                $hadir = (int)($row['total_hadir'] ?? 0);
                                $izin = (int)($row['total_izin'] ?? 0);
                                $sakit = (int)($row['total_sakit'] ?? 0);
                                $alpa = (int)($row['total_alpa'] ?? 0);
                                $totalRekam = $hadir + $izin + $sakit + $alpa;
                                $persentase = $row['persentase'] ?? 0;

                                // Initial avatar name
                                $namaParts = explode(' ', trim($row['nama_guru']));
                                $initials = strtoupper(substr($namaParts[0] ?? 'G', 0, 1) . substr($namaParts[1] ?? '', 0, 1));
                                if (empty($initials)) $initials = 'G';
                                $bgGradient = $avatarGradients[$row['id'] % count($avatarGradients)];

                                // Status badge
                                if ($totalRekam == 0) {
                                    $badgeClass = 'bg-secondary';
                                    $badgeText = 'Belum Ada Data';
                                    $barColor = 'bg-secondary';
                                } elseif ($persentase >= 90) {
                                    $badgeClass = 'bg-success';
                                    $badgeText = 'Sangat Baik';
                                    $barColor = 'bg-success';
                                } elseif ($persentase >= 75) {
                                    $badgeClass = 'bg-info text-dark';
                                    $badgeText = 'Baik';
                                    $barColor = 'bg-info';
                                } elseif ($persentase >= 50) {
                                    $badgeClass = 'bg-warning text-dark';
                                    $badgeText = 'Cukup';
                                    $barColor = 'bg-warning';
                                } else {
                                    $badgeClass = 'bg-danger';
                                    $badgeText = 'Perlu Evaluasi';
                                    $barColor = 'bg-danger';
                                }
                            ?>
                            <tr class="rekap-row align-middle">
                                <td class="text-secondary fw-semibold"><?= $index + 1 ?></td>
                                
                                <!-- Identitas Guru -->
                                <td class="text-start">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow-sm fw-bold flex-shrink-0"
                                             style="width: 42px; height: 42px; background: <?= $bgGradient ?>; font-size: 14px;">
                                            <?= $initials ?>
                                        </div>
                                        <div class="overflow-hidden">
                                            <a href="<?= Url::to(['/absensi/detail', 'id' => $row['id'], 'bulan' => $bulan, 'tahun' => $tahun]) ?>" 
                                               class="fw-bold text-dark text-decoration-none hover-emerald d-inline-block text-truncate" 
                                               style="max-width: 280px; font-size: 14.5px;">
                                                <?= Html::encode($row['nama_guru']) ?>
                                            </a>
                                            <div class="d-flex align-items-center gap-2 mt-0.5 flex-wrap">
                                                <span class="small text-muted" style="font-size: 12px;">
                                                    <i class="fas fa-id-badge text-muted me-1"></i>NIP: <?= Html::encode($row['nip'] ?: '-') ?>
                                                </span>
                                                <span class="badge bg-light text-secondary border rounded-pill px-2 py-0.5" style="font-size: 11px;">
                                                    <?= Html::encode($row['nama_unit'] ?: 'Pusat / Umum') ?>
                                                </span>
                                                <?php if(!empty($row['no_telepon'])): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                                        <i class="fab fa-whatsapp me-0.5"></i> <?= Html::encode($row['no_telepon']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Hadir -->
                                <td>
                                    <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #d1fae5; color: #047857; font-size: 13.5px;">
                                        <?= $hadir ?>
                                    </span>
                                </td>

                                <!-- Izin -->
                                <td>
                                    <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #e0f2fe; color: #0284c7; font-size: 13.5px;">
                                        <?= $izin ?>
                                    </span>
                                </td>

                                <!-- Sakit -->
                                <td>
                                    <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: #fef3c7; color: #b45309; font-size: 13.5px;">
                                        <?= $sakit ?>
                                    </span>
                                </td>

                                <!-- Alpa -->
                                <td>
                                    <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="background-color: <?= $alpa > 0 ? '#fee2e2' : '#f3f4f6' ?>; color: <?= $alpa > 0 ? '#dc2626' : '#9ca3af' ?>; font-size: 13.5px;">
                                        <?= $alpa ?>
                                    </span>
                                </td>

                                <!-- Tingkat Kehadiran (%) -->
                                <td>
                                    <div class="px-2">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark" style="font-size: 13px;"><?= $persentase ?>%</span>
                                            <span class="badge <?= $badgeClass ?> rounded-pill px-2 py-0.5" style="font-size: 10px;">
                                                <?= $badgeText ?>
                                            </span>
                                        </div>
                                        <div class="progress" style="height: 6px; border-radius: 10px; background-color: #e5e7eb;">
                                            <div class="progress-bar <?= $barColor ?>" role="progressbar" 
                                                 style="width: <?= min(100, $persentase) ?>%;" aria-valuenow="<?= $persentase ?>" aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                        <div class="small text-muted mt-1" style="font-size: 10.5px;">
                                            <?= $hadir ?> dari <?= $totalRekam ?> rekaman
                                        </div>
                                    </div>
                                </td>

                                <!-- Aksi -->
                                <td class="no-print">
                                    <a href="<?= Url::to(['/absensi/detail', 'id' => $row['id'], 'bulan' => $bulan, 'tahun' => $tahun]) ?>" 
                                       class="btn btn-sm btn-outline-success fw-bold rounded-pill px-3 shadow-sm hover-shadow"
                                       title="Lihat Riwayat & Verifikasi GPS Guru">
                                        <i class="fas fa-calendar-day me-1"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Table Footer Summary -->
        <?php if (!empty($dataRekap)): ?>
            <div class="card-footer bg-light py-3 px-4 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan <b><?= count($dataRekap) ?></b> dari <b><?= $totalGuru ?></b> guru terdaftar pada unit ini.
                </div>
                <div class="d-flex gap-3 small text-muted">
                    <span><i class="fas fa-circle text-success me-1"></i><b>Hadir:</b> <?= $totalHadirKumulatif ?></span>
                    <span><i class="fas fa-circle text-info me-1"></i><b>Izin:</b> <?= $totalIzinKumulatif ?></span>
                    <span><i class="fas fa-circle text-warning me-1"></i><b>Sakit:</b> <?= $totalSakitKumulatif ?></span>
                    <span><i class="fas fa-circle text-danger me-1"></i><b>Alpa:</b> <?= $totalAlpaKumulatif ?></span>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <!-- 🌟 LEMBAR TANDA TANGAN CETAK (HANYA MUNCUL SAAT CETAK / PRINT) 🌟 -->
    <div class="d-none d-print-block print-footer mt-5 pt-4">
        <div class="row">
            <div class="col-6 text-center">
                <p class="mb-1">Mengetahui,</p>
                <p class="fw-bold mb-5">Pimpinan Pondok Pesantren / Kepala Madrasah</p>
                <br><br>
                <p class="fw-bold mb-0"><u>( _________________________________ )</u></p>
                <p class="small text-muted">NIP / NIPY: .......................................</p>
            </div>
            <div class="col-6 text-center">
                <p class="mb-1">Magelang, <?= date('d') ?> <?= $bulanList[$bulan] ?> <?= $tahun ?></p>
                <p class="fw-bold mb-5">Bagian Kepegawaian & Tata Usaha</p>
                <br><br>
                <p class="fw-bold mb-0"><u>( _________________________________ )</u></p>
                <p class="small text-muted">NIP / NIPY: .......................................</p>
            </div>
        </div>
    </div>

</div>

<!-- 🌟 JAVASCRIPT INSTANT SEARCH TABLE LIVE 🌟 -->
<script>
function filterTableLive() {
    var input = document.getElementById("instantTableFilter");
    var filter = input.value.toLowerCase();
    var table = document.getElementById("tabelRekapitulasi");
    var tr = table.getElementsByClassName("rekap-row");

    for (var i = 0; i < tr.length; i++) {
        var rowText = tr[i].textContent || tr[i].innerText;
        if (rowText.toLowerCase().indexOf(filter) > -1) {
            tr[i].style.display = "";
        } else {
            tr[i].style.display = "none";
        }
    }
}
</script>

<!-- 🌟 CSS STYLING & CETAK RESMI 🌟 -->
<style>
    .text-emerald {
        color: #047857 !important;
    }
    .bg-emerald {
        background-color: #047857 !important;
    }
    .bg-emerald-light {
        background-color: #ecfdf5 !important;
    }
    .hover-emerald:hover {
        color: #047857 !important;
        text-decoration: underline !important;
    }
    .stat-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08) !important;
    }
    .hover-shadow:hover {
        box-shadow: 0 4px 12px rgba(4, 120, 87, 0.25) !important;
    }

    /* CSS KHUSUS PRINT */
    @media print {
        @page {
            size: A4 landscape;
            margin: 1.2cm 1cm 1.5cm 1cm;
        }
        body {
            background-color: #fff !important;
            font-size: 10pt !important;
            color: #000 !important;
        }
        .no-print, nav, aside, footer, .main-header, .main-sidebar, .breadcrumb, .btn {
            display: none !important;
        }
        .content-wrapper, .content, .container-fluid {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        .card-header, .card-footer {
            background: transparent !important;
            border: none !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        .table {
            border: 1px solid #1f2937 !important;
            font-size: 9.5pt !important;
        }
        .table th, .table td {
            border: 1px solid #374151 !important;
            color: #000 !important;
            padding: 5px 6px !important;
        }
        .badge {
            border: 1px solid #6b7280 !important;
            color: #000 !important;
            background: transparent !important;
        }
        .progress {
            display: none !important;
        }
    }
</style>