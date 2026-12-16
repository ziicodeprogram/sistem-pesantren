<?php
use yii\helpers\Html;
use yii\helpers\Url;

$bulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tahunList = array_combine(range(date('Y') - 3, date('Y') + 1), range(date('Y') - 3, date('Y') + 1));

$this->title = 'Detail Riwayat Presensi: ' . $guru->nama_lengkap;
$this->params['breadcrumbs'][] = ['label' => 'Absensi GPS', 'url' => ['/absensi/index']];
$this->params['breadcrumbs'][] = ['label' => 'Rekap Bulanan', 'url' => ['/absensi/rekap', 'bulan' => $bulan, 'tahun' => $tahun]];
$this->params['breadcrumbs'][] = $guru->nama_lengkap;

// Format No WhatsApp jika tersedia
$waLink = null;
if (!empty($guru->no_telepon)) {
    $cleanPhone = preg_replace('/[^0-9]/', '', $guru->no_telepon);
    if (strpos($cleanPhone, '0') === 0) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
    $waLink = "https://wa.me/{$cleanPhone}?text=" . urlencode("Assalamu'alaikum Ustadz/Ustadzah {$guru->nama_lengkap}, terkait rekapitulasi kehadiran...");
}

// Initial avatar
$namaParts = explode(' ', trim($guru->nama_lengkap));
$initials = strtoupper(substr($namaParts[0] ?? 'G', 0, 1) . substr($namaParts[1] ?? '', 0, 1));
if (empty($initials)) $initials = 'G';

$hariMap = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];
?>

<div class="absensi-detail-container mb-5">

    <!-- 🌟 KOP RESMI CETAK (HANYA MUNCUL SAAT CETAK / PRINT) 🌟 -->
    <div class="d-none d-print-block print-header mb-4 text-center">
        <div style="border-bottom: 3px double #1f2937; padding-bottom: 12px; margin-bottom: 15px;">
            <h3 style="font-size: 18pt; font-weight: 800; margin: 0; color: #111827; text-transform: uppercase;">
                PONDOK PESANTREN DARUL HIKMAH
            </h3>
            <p style="font-size: 10pt; margin: 2px 0; color: #4b5563;">
                Alamat: Komplek Pesantren Darul Hikmah, Jawa Tengah &nbsp;|&nbsp; Telepon: (0293) 123456 &nbsp;|&nbsp; Email: info@pesantrendarulhikmah.sch.id
            </p>
        </div>
        <h4 style="font-size: 13pt; font-weight: 700; margin: 5px 0 2px 0; color: #047857; text-transform: uppercase;">
            SLIP REKAPITULASI PRESENSI GPS TENAGA PENDIDIK
        </h4>
        <p style="font-size: 10pt; margin: 0; color: #374151;">
            Periode: <b><?= $bulanList[$bulan] ?> <?= $tahun ?></b> &nbsp;|&nbsp; Dicetak: <b><?= date('d/m/Y H:i') ?> WIB</b>
        </p>
    </div>

    <!-- 🌟 BIODATA SINGKAT SAAT CETAK 🌟 -->
    <div class="d-none d-print-block mb-3 p-3 border rounded">
        <table style="width: 100%; font-size: 10pt; border: none;">
            <tr>
                <td width="20%"><b>Nama Guru</b></td>
                <td width="2%">:</td>
                <td width="38%"><?= Html::encode($guru->nama_lengkap) ?></td>
                <td width="18%"><b>Unit Pendidikan</b></td>
                <td width="2%">:</td>
                <td width="20%"><?= Html::encode($guru->unit ? $guru->unit->nama_unit : 'Pusat / Umum') ?></td>
            </tr>
            <tr>
                <td><b>NIP</b></td>
                <td>:</td>
                <td><?= Html::encode($guru->nip ?: '-') ?></td>
                <td><b>No. Kontak</b></td>
                <td>:</td>
                <td><?= Html::encode($guru->no_telepon ?: '-') ?></td>
            </tr>
        </table>
    </div>

    <!-- 🌟 HERO HEADER PROFILE CARD (WEB VIEW) 🌟 -->
    <div class="card border-0 shadow-sm mb-4 rounded-4 text-white no-print" 
         style="background: linear-gradient(135deg, #064e3b 0%, #047857 55%, #059669 100%);">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                
                <!-- Biodata Guru -->
                <div class="d-flex align-items-center">
                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow fw-bold flex-shrink-0"
                         style="width: 64px; height: 64px; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(4px); font-size: 22px; border: 2px solid rgba(255, 255, 255, 0.4);">
                        <?= $initials ?>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h4 class="fw-bold mb-0 text-white"><?= Html::encode($guru->nama_lengkap) ?></h4>
                            <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-2.5 py-1 small">
                                <i class="fas fa-school me-1"></i><?= Html::encode($guru->unit ? $guru->unit->nama_unit : 'Pusat / Umum') ?>
                            </span>
                        </div>
                        <p class="mb-0 text-white-50 small">
                            <span class="me-3"><i class="fas fa-id-card me-1 text-warning"></i>NIP: <b><?= Html::encode($guru->nip ?: '-') ?></b></span>
                            <span class="me-3"><i class="fas fa-venus-mars me-1 text-info"></i>JK: <b><?= $guru->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' ?></b></span>
                            <?php if(!empty($guru->pendidikan_terakhir)): ?>
                                <span class="me-3"><i class="fas fa-graduation-cap me-1 text-warning"></i><b><?= Html::encode($guru->pendidikan_terakhir) ?></b></span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <!-- Tombol Aksi Navigasi -->
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if ($waLink): ?>
                        <a href="<?= $waLink ?>" target="_blank" class="btn btn-success fw-bold rounded-pill px-3 btn-sm shadow-sm">
                            <i class="fab fa-whatsapp me-1"></i> Chat WhatsApp
                        </a>
                    <?php endif; ?>

                    <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Rekap', ['/absensi/rekap', 'bulan' => $bulan, 'tahun' => $tahun], ['class' => 'btn btn-light text-emerald fw-bold rounded-pill px-3 btn-sm shadow-sm']) ?>
                    
                    <button class="btn btn-warning text-dark fw-bold rounded-pill px-3 btn-sm shadow-sm" onclick="window.print()">
                        <i class="fas fa-print me-1"></i> Cetak Slip
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- 🌟 FILTER PERIODE BULAN & TAHUN (LANGSUNG DARI HALAMAN DETAIL) 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
        <div class="card-body p-3">
            <?= Html::beginForm(['/absensi/detail'], 'get', ['class' => 'row g-3 align-items-center']) ?>
                <input type="hidden" name="id" value="<?= Html::encode($guru->id) ?>">

                <div class="col-12 col-md-auto d-flex align-items-center">
                    <span class="fw-bold text-dark small me-2"><i class="fas fa-calendar-alt text-emerald me-1"></i> Pilih Periode:</span>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <select name="bulan" class="form-select rounded-3 shadow-none border-secondary-subtle fw-semibold" onchange="this.form.submit()">
                        <?php foreach($bulanList as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($k == $bulan) ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                    <select name="tahun" class="form-select rounded-3 shadow-none border-secondary-subtle fw-semibold" onchange="this.form.submit()">
                        <?php foreach($tahunList as $th): ?>
                            <option value="<?= $th ?>" <?= ($th == $tahun) ? 'selected' : '' ?>><?= $th ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-auto ms-auto">
                    <span class="text-muted small">
                        Rekaman Periode: <b><?= $bulanList[$bulan] ?> <?= $tahun ?></b>
                    </span>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- 🌟 KPI SUMMARY WIDGETS GURU INI (5 CARDS) 🌟 -->
    <div class="row g-3 mb-4">
        
        <!-- Hadir -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 text-center p-3" style="background-color: #ecfdf5; border-bottom: 3px solid #059669 !important;">
                <div class="text-muted small fw-bold mb-1"><i class="fas fa-check-circle text-success me-1"></i> Hadir</div>
                <div class="fs-3 fw-bold text-success mb-0"><?= $statHadir ?></div>
                <div class="small text-muted" style="font-size: 11px;">Hari Kerja</div>
            </div>
        </div>

        <!-- Izin -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 text-center p-3" style="background-color: #e0f2fe; border-bottom: 3px solid #0284c7 !important;">
                <div class="text-muted small fw-bold mb-1"><i class="fas fa-envelope-open-text text-info me-1"></i> Izin</div>
                <div class="fs-3 fw-bold text-info mb-0"><?= $statIzin ?></div>
                <div class="small text-muted" style="font-size: 11px;">Hari Terizin</div>
            </div>
        </div>

        <!-- Sakit -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 text-center p-3" style="background-color: #fef3c7; border-bottom: 3px solid #d97706 !important;">
                <div class="text-muted small fw-bold mb-1"><i class="fas fa-procedures text-warning me-1"></i> Sakit</div>
                <div class="fs-3 fw-bold text-warning mb-0"><?= $statSakit ?></div>
                <div class="small text-muted" style="font-size: 11px;">Hari Sakit</div>
            </div>
        </div>

        <!-- Alpa -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 text-center p-3" style="background-color: <?= $statAlpa > 0 ? '#fee2e2' : '#f9fafb' ?>; border-bottom: 3px solid <?= $statAlpa > 0 ? '#dc2626' : '#9ca3af' ?> !important;">
                <div class="text-muted small fw-bold mb-1"><i class="fas fa-times-circle text-danger me-1"></i> Alpa</div>
                <div class="fs-3 fw-bold <?= $statAlpa > 0 ? 'text-danger' : 'text-secondary' ?> mb-0"><?= $statAlpa ?></div>
                <div class="small text-muted" style="font-size: 11px;">Tanpa Keterangan</div>
            </div>
        </div>

        <!-- Total Rekam -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 text-center p-3" style="background-color: #f3f4f6; border-bottom: 3px solid #6b7280 !important;">
                <div class="text-muted small fw-bold mb-1"><i class="fas fa-clipboard-list text-secondary me-1"></i> Total Rekam</div>
                <div class="fs-3 fw-bold text-dark mb-0"><?= $statTotal ?></div>
                <div class="small text-muted" style="font-size: 11px;">Total Catatan</div>
            </div>
        </div>

        <!-- Persentase Kehadiran -->
        <div class="col-6 col-md-4 col-xl-2">
            <?php
            if ($statTotal == 0) {
                $statusEval = 'Belum Ada Data';
                $badgeBg = 'bg-secondary';
            } elseif ($persenHadir >= 90) {
                $statusEval = 'Sangat Baik';
                $badgeBg = 'bg-success';
            } elseif ($persenHadir >= 75) {
                $statusEval = 'Baik';
                $badgeBg = 'bg-info';
            } elseif ($persenHadir >= 50) {
                $statusEval = 'Cukup';
                $badgeBg = 'bg-warning text-dark';
            } else {
                $statusEval = 'Perlu Perhatian';
                $badgeBg = 'bg-danger';
            }
            ?>
            <div class="card border-0 shadow-sm rounded-4 h-100 text-center p-3" style="background-color: #f8fafc; border-bottom: 3px solid #047857 !important;">
                <div class="text-muted small fw-bold mb-1"><i class="fas fa-percent text-emerald me-1"></i> Tingkat Hadir</div>
                <div class="fs-3 fw-bold text-emerald mb-0"><?= $persenHadir ?>%</div>
                <div>
                    <span class="badge <?= $badgeBg ?> rounded-pill px-2 py-0.5" style="font-size: 10px;">
                        <?= $statusEval ?>
                    </span>
                </div>
            </div>
        </div>

    </div>

    <!-- 🌟 JADWAL MENGAJAR GURU (REFERENSI KEHADIRAN) 🌟 -->
    <?php if(!empty($jadwalMengajar)): ?>
        <div class="card border-0 shadow-sm rounded-4 mb-4 no-print overflow-hidden">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-book-reader text-emerald me-2"></i>Jadwal Mengajar Guru (Kewajiban Presensi)
                </h6>
                <button class="btn btn-sm btn-link text-decoration-none text-emerald p-0 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseJadwal" aria-expanded="false">
                    <i class="fas fa-chevron-down"></i> Tampilkan / Sembunyikan
                </button>
            </div>
            <div class="collapse" id="collapseJadwal">
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-hover align-middle m-0 text-center" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th class="py-2">Hari</th>
                                <th class="py-2 text-start">Mata Pelajaran</th>
                                <th class="py-2">Kelas</th>
                                <th class="py-2">Unit</th>
                                <th class="py-2">Waktu Mengajar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($jadwalMengajar as $jdw): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?= Html::encode($jdw->hari) ?></td>
                                    <td class="text-start fw-semibold text-emerald"><?= Html::encode($jdw->mataPelajaran ? $jdw->mataPelajaran->nama_mapel : '-') ?></td>
                                    <td><span class="badge bg-light text-secondary border"><?= Html::encode($jdw->kelas ? $jdw->kelas->nama_kelas : '-') ?></span></td>
                                    <td><span class="badge bg-light text-secondary border"><?= Html::encode($jdw->unit ? $jdw->unit->nama_unit : '-') ?></span></td>
                                    <td class="text-muted"><i class="far fa-clock me-1"></i><?= Html::encode($jdw->waktu_mulai ?: '-') ?> - <?= Html::encode($jdw->waktu_selesai ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- 🌟 TABEL LOG RIWAYAT HARIAN ABSENSI & GPS 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border-top: 4px solid #047857 !important;">
        <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-list-check text-emerald me-2"></i>Log Harian Kehadiran & Koordinat GPS
                </h5>
                <span class="text-muted small">Catatan lengkap absensi per tanggal untuk periode <?= $bulanList[$bulan] ?> <?= $tahun ?></span>
            </div>
            <div class="no-print">
                <span class="badge bg-emerald-subtle text-emerald rounded-pill px-3 py-1.5 fw-semibold" style="background-color: #ecfdf5; color: #047857;">
                    <?= count($dataHarian) ?> Rekaman Terdata
                </span>
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle m-0 text-center">
                <thead class="table-light border-bottom">
                    <tr class="align-middle">
                        <th width="5%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">No</th>
                        <th width="18%" class="py-3 text-start text-secondary text-uppercase fw-bold" style="font-size: 11px;">Hari & Tanggal</th>
                        <th width="12%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">Jam Masuk</th>
                        <th width="12%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">Jam Pulang</th>
                        <th width="12%" class="py-3 text-secondary text-uppercase fw-bold" style="font-size: 11px;">Status</th>
                        <th width="41%" class="py-3 text-start text-secondary text-uppercase fw-bold" style="font-size: 11px;">Detail Titik Lokasi GPS & Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataHarian)): ?>
                        <tr>
                            <td colspan="6" class="py-5 text-center text-muted">
                                <div class="py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted opacity-50 mb-3"></i>
                                    <h6 class="fw-bold text-secondary">Belum ada catatan absensi guru ini pada bulan <?= $bulanList[$bulan] ?> <?= $tahun ?>.</h6>
                                    <p class="small text-muted mb-0">Guru belum melakukan Check-in GPS atau mengajukan permohonan izin di sistem.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dataHarian as $index => $row): ?>
                            <?php
                                $namaHariEn = date('l', strtotime($row['tanggal']));
                                $namaHariId = $hariMap[$namaHariEn] ?? $namaHariEn;
                                $tanggalFormatted = date('d', strtotime($row['tanggal'])) . ' ' . $bulanList[date('m', strtotime($row['tanggal']))] . ' ' . date('Y', strtotime($row['tanggal']));

                                $status = $row['status'] ?? 'Alpa';
                                if ($status === 'Hadir') {
                                    $badgeStClass = 'bg-success';
                                } elseif ($status === 'Izin') {
                                    $badgeStClass = 'bg-info text-dark';
                                } elseif ($status === 'Sakit') {
                                    $badgeStClass = 'bg-warning text-dark';
                                } else {
                                    $badgeStClass = 'bg-danger';
                                }

                                $hasGps = !empty($row['lat_masuk']) && !empty($row['long_masuk']);
                                $mapsUrl = $hasGps ? "https://www.google.com/maps?q={$row['lat_masuk']},{$row['long_masuk']}" : null;
                            ?>
                            <tr class="align-middle">
                                <td class="text-secondary fw-semibold"><?= $index + 1 ?></td>
                                
                                <!-- Tanggal -->
                                <td class="text-start">
                                    <div class="fw-bold text-dark" style="font-size: 14px;"><?= $namaHariId ?></div>
                                    <div class="small text-muted" style="font-size: 12px;"><?= $tanggalFormatted ?></div>
                                </td>

                                <!-- Jam Masuk -->
                                <td>
                                    <?php if (!empty($row['jam_masuk'])): ?>
                                        <span class="badge rounded-pill px-2.5 py-1 fw-bold" style="background-color: #ecfdf5; color: #047857; font-size: 13px;">
                                            <i class="far fa-clock me-1"></i><?= date('H:i', strtotime($row['jam_masuk'])) ?> WIB
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Jam Pulang -->
                                <td>
                                    <?php if (!empty($row['jam_pulang'])): ?>
                                        <span class="badge rounded-pill px-2.5 py-1 fw-bold" style="background-color: #e0f2fe; color: #0284c7; font-size: 13px;">
                                            <i class="far fa-clock me-1"></i><?= date('H:i', strtotime($row['jam_pulang'])) ?> WIB
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small" style="font-size: 11px;">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status -->
                                <td>
                                    <span class="badge <?= $badgeStClass ?> rounded-pill px-3 py-1.5 fw-bold" style="font-size: 12.5px;">
                                        <?= Html::encode($status) ?>
                                    </span>
                                </td>

                                <!-- Detail Titik Lokasi & Keterangan -->
                                <td class="text-start">
                                    <?php if ($status === 'Hadir'): ?>
                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                            <?php if (!empty($row['nama_lokasi'])): ?>
                                                <span class="fw-bold text-emerald" style="font-size: 13.5px;">
                                                    <i class="fas fa-map-marker-alt text-danger me-1"></i><?= Html::encode($row['nama_lokasi']) ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php if ($hasGps): ?>
                                                <span class="small text-muted" style="font-size: 11px;">
                                                    (<?= Html::encode($row['lat_masuk']) ?>, <?= Html::encode($row['long_masuk']) ?>)
                                                </span>
                                                <a href="<?= $mapsUrl ?>" target="_blank" class="btn btn-xs btn-outline-success rounded-pill px-2 py-0.5 no-print" 
                                                   style="font-size: 10.5px;" title="Buka titik koordinat di Google Maps">
                                                    <i class="fas fa-external-link-alt me-0.5"></i> Maps
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif (in_array($status, ['Izin', 'Sakit'])): ?>
                                        <div class="text-secondary small">
                                            <i class="fas fa-quote-left text-warning me-1"></i>
                                            <em><?= Html::encode($row['keterangan_izin'] ?: 'Tidak ada keterangan tertulis.') ?></em>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-danger small">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            <?= Html::encode($row['keterangan_izin'] ?: 'Tidak ada rekaman kehadiran GPS pada hari mengajar.') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 🌟 LEMBAR PENGESAHAN CETAK SLIP GURU 🌟 -->
    <div class="d-none d-print-block print-footer mt-5 pt-4">
        <div class="row">
            <div class="col-6 text-center">
                <p class="mb-1">Guru Yang Bersangkutan,</p>
                <br><br><br>
                <p class="fw-bold mb-0"><u><?= Html::encode($guru->nama_lengkap) ?></u></p>
                <p class="small text-muted">NIP: <?= Html::encode($guru->nip ?: '........................') ?></p>
            </div>
            <div class="col-6 text-center">
                <p class="mb-1">Magelang, <?= date('d') ?> <?= $bulanList[$bulan] ?> <?= $tahun ?></p>
                <p class="mb-1">Mengetahui,</p>
                <p class="fw-bold mb-4">Kepala Madrasah / Koordinator Kepegawaian</p>
                <br><br>
                <p class="fw-bold mb-0"><u>( _________________________________ )</u></p>
                <p class="small text-muted">NIP / NIPY: .......................................</p>
            </div>
        </div>
    </div>

</div>

<!-- 🌟 CSS STYLING & CETAK RESMI 🌟 -->
<style>
    .text-emerald {
        color: #047857 !important;
    }
    .btn-xs {
        padding: 0.15rem 0.45rem;
        font-size: 0.75rem;
        line-height: 1.2;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 1.5cm 1.2cm 1.5cm 1.2cm;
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
        .table {
            border: 1px solid #1f2937 !important;
            font-size: 9.5pt !important;
        }
        .table th, .table td {
            border: 1px solid #374151 !important;
            color: #000 !important;
            padding: 6px 8px !important;
        }
        .badge {
            border: 1px solid #6b7280 !important;
            color: #000 !important;
            background: transparent !important;
        }
    }
</style>