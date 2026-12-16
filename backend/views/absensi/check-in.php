<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Portal Presensi Guru GPS';
$this->params['subtitle'] = 'Portal Mandiri Kehadiran Guru Berbasis Lokasi Satelit GPS';
$this->params['breadcrumbs'][] = ['label' => 'Absensi', 'url' => ['/absensi/index']];
$this->params['breadcrumbs'][] = $this->title;

$formatter = Yii::$app->formatter;
$tanggalFormat = date('d F Y', strtotime($tanggalHariIni));
$brand = \common\models\User::getPesantrenBrand();
$namaBrand = $brand['nama'] ?? 'Pesantren';
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
?>

<div class="portal-gps-container py-3 py-md-4 mx-auto" style="max-width: 620px;">

    <!-- 🌟 KARTU UTAMA ABSENSI GURU GPS 🌟 -->
    <div class="card border-0 shadow-lg main-attendance-card" style="border-radius: 24px; overflow: hidden; background: #ffffff;">
        
        <!-- HEADER KARTU (BERSIH, TERSTRUKTUR, BEBAS WATERMARK BERTABRAKAN) -->
        <div class="card-header border-0 text-white p-4" style="background: linear-gradient(135deg, #011b0e 0%, #022c19 50%, #047857 100%);">
            
            <!-- Baris 1: Status GPS & Jam Digital Real-time -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <span class="badge rounded-pill fw-bold px-3 py-1.5 shadow-xs" 
                      style="background: rgba(251, 191, 36, 0.18); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.35); font-size: 0.78rem;">
                    <i class="fas fa-satellite-dish me-1.5"></i> SISTEM GPS RADAR
                </span>
                
                <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1 rounded-pill bg-black bg-opacity-25 border border-white border-opacity-15 text-white" 
                     style="font-size: 0.82rem;">
                    <span class="pulse-dot"></span>
                    <span id="live-clock" class="fw-bold tracking-wider">--:--:-- WIB</span>
                </div>
            </div>

            <!-- Baris 2: Judul & Tanggal Utama (Center & Lega) -->
            <div class="text-center py-1">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-15 text-warning mb-2 shadow-xs" 
                     style="width: 50px; height: 50px; font-size: 1.4rem;">
                    <i class="fas fa-fingerprint"></i>
                </div>
                <h4 class="fw-bold text-white mb-1 tracking-tight">Presensi Harian Guru</h4>
                <div class="text-white text-opacity-80 small d-flex align-items-center justify-content-center gap-2 flex-wrap" style="font-size: 0.85rem;">
                    <span><i class="far fa-calendar-alt text-warning me-1"></i> <?= $namaHariIni ?>, <?= $tanggalFormat ?></span>
                    <span class="opacity-50">&bull;</span>
                    <span><?= Html::encode($namaBrand) ?></span>
                </div>
            </div>
        </div>

        <div class="card-body p-3 p-sm-4 p-md-5">
            
            <!-- IDENTITAS GURU (USER BADGE CARD) -->
            <div class="card border border-light shadow-xs p-3 mb-4 text-center" style="border-radius: 18px; background: #f8fafc;">
                <div class="d-flex flex-column align-items-center">
                    <div class="avatar-box rounded-circle bg-emerald-gradient text-white d-flex align-items-center justify-content-center shadow-xs mb-2" 
                         style="width: 64px; height: 64px; font-size: 1.6rem; background: linear-gradient(135deg, #047857 0%, #10b981 100%); overflow: hidden;">
                        <?php if (!empty($guru->foto)): ?>
                            <img src="<?= Html::encode(Yii::getAlias('@web/uploads/guru/') . rawurlencode(basename((string)$guru->foto))) ?>" class="rounded-circle w-100 h-100" style="object-fit: cover;" alt="Foto Guru">
                        <?php else: ?>
                            <?= Html::encode(strtoupper(substr((string)$guru->nama_lengkap, 0, 1))) ?>
                        <?php endif; ?>
                    </div>
                    <h5 class="fw-bold text-dark mb-1" style="font-size: 1.05rem;"><?= Html::encode($guru->nama_lengkap) ?></h5>
                    <div class="d-flex align-items-center gap-2 flex-wrap justify-content-center">
                        <span class="badge bg-white text-secondary border small px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                            <i class="fas fa-id-badge text-muted me-1"></i> NIP: <?= Html::encode($guru->nip ?: '-') ?>
                        </span>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 small px-2.5 py-1 rounded-pill fw-semibold" style="font-size: 11px;">
                            <i class="fas fa-school me-1"></i> <?= Html::encode($guru->unit ? $guru->unit->nama_unit : 'Pesantren') ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- 🌟 KASUS 1: GURU TIDAK MEMILIKI JADWAL HARI INI 🌟      -->
            <!-- ======================================================== -->
            <?php if (!$hasJadwal): ?>
                <div class="alert border-0 shadow-sm p-4 text-start mb-4" style="border-radius: 18px; background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important;">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle bg-warning bg-opacity-20 text-warning d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.3rem;">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Tidak Ada Jadwal Mengajar Hari Ini</h6>
                            <p class="text-muted small mb-0" style="line-height: 1.5;">
                                Hari ini adalah hari <b><?= $namaHariIni ?></b>. Anda tidak memiliki jadwal mata pelajaran di unit manapun hari ini. 
                                Sesuai ketentuan pesantren, absensi GPS hanya aktif untuk guru yang memiliki jadwal mengajar pada hari tersebut.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2 my-3">
                    <button type="button" class="btn btn-secondary py-3 fw-bold rounded-pill shadow-xs" disabled style="opacity: 0.7;">
                        <i class="fas fa-ban me-2"></i> Presensi GPS Tidak Aktif Hari Ini
                    </button>
                </div>

            <!-- ======================================================== -->
            <!-- 🌟 KASUS 2: PUNYA JADWAL, TAPI SAKLAR GPS SEMUA OFF     -->
            <!-- ======================================================== -->
            <?php elseif ($hasJadwal && !$isGpsAktif): ?>
                <div class="alert border-0 shadow-sm p-4 text-start mb-4" style="border-radius: 18px; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-left: 5px solid #ef4444 !important;">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle bg-danger bg-opacity-20 text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.3rem;">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-danger mb-1">Portal Absensi GPS Ditutup Sementara</h6>
                            <p class="text-muted small mb-0" style="line-height: 1.5;">
                                Sistem absensi GPS untuk unit sekolah jadwal Anda (<b><?= implode(', ', $unitNonaktifList) ?></b>) sedang dinonaktifkan oleh Administrator. Silakan hubungi bagian Tata Usaha jika ada kendala.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2 my-3">
                    <button type="button" class="btn btn-secondary py-3 fw-bold rounded-pill shadow-xs" disabled style="opacity: 0.7;">
                        <i class="fas fa-power-off me-2"></i> Sistem Absensi GPS Sedang Nonaktif
                    </button>
                </div>

            <!-- ======================================================== -->
            <!-- 🌟 KASUS 3: PUNYA JADWAL & MINIMAL 1 UNIT GPS AKTIF 🌟   -->
            <!-- ======================================================== -->
            <?php else: ?>

                <!-- KARTU JADWAL MENGAJAR HARI INI -->
                <div class="card border border-light bg-light mb-4 shadow-xs text-start" style="border-radius: 16px; overflow: hidden;">
                    <div class="card-header bg-white py-2.5 px-3 border-0 border-bottom border-light d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark small d-flex align-items-center gap-1.5">
                            <i class="fas fa-book-reader text-success"></i> Jadwal Mengajar Hari Ini (<?= $namaHariIni ?>)
                        </span>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill fw-bold px-2.5 py-1" style="font-size: 11px;">
                            <?= count($jadwalHariIni) ?> Jam Pelajaran
                        </span>
                    </div>
                    <div class="card-body p-2">
                        <div class="list-group list-group-flush rounded-3 overflow-hidden">
                            <?php foreach ($jadwalHariIni as $jdw): ?>
                                <div class="list-group-item bg-transparent px-3 py-2.5 border-0 border-bottom border-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="min-w-0">
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.9rem;">
                                            <?= Html::encode($jdw->mataPelajaran ? $jdw->mataPelajaran->nama_mapel : 'Mata Pelajaran') ?>
                                        </span>
                                        <small class="text-muted" style="font-size: 11.5px;">
                                            <i class="fas fa-chalkboard me-1"></i> <?= Html::encode($jdw->kelas ? $jdw->kelas->nama_kelas : 'Kelas') ?>
                                            &bull; <i class="fas fa-school me-1"></i> <?= Html::encode($jdw->unit ? $jdw->unit->nama_unit : 'Unit') ?>
                                        </small>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                                            <i class="far fa-clock me-1"></i> <?= date('H:i', strtotime($jdw->waktu_mulai)) ?> - <?= date('H:i', strtotime($jdw->waktu_selesai)) ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- JIKA SUDAH ABSEN HARI INI (jam_masuk terisi atau Izin/Sakit) -->
                <?php if ($cekAbsen && ($cekAbsen->jam_masuk !== null || in_array($cekAbsen->status, ['Izin', 'Sakit'], true))): ?>
                    <?php
                        $isTerlambatStatus = ($cekAbsen->status === 'Terlambat');
                        $isHadirStatus = in_array($cekAbsen->status, ['Hadir', 'Terlambat'], true);
                    ?>
                    <div class="card border border-success border-opacity-30 shadow-sm p-4 text-center mb-4" 
                         style="border-radius: 20px; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle <?= $isTerlambatStatus ? 'bg-warning text-dark' : 'bg-success text-white' ?> shadow-sm mb-3 mx-auto" style="width: 58px; height: 58px; font-size: 1.7rem;">
                            <i class="fas fa-check-double"></i>
                        </div>
                        <h4 class="fw-bold text-success mb-1">Presensi Hari Ini Tercatat!</h4>
                        <p class="text-dark small mb-2">
                            Status: <span class="badge <?= $isTerlambatStatus ? 'bg-warning text-dark' : 'bg-success' ?> rounded-pill fw-bold px-3 py-1"><?= Html::encode($cekAbsen->status) ?></span>
                            <?php if ($cekAbsen->jam_masuk): ?>
                                masuk pukul <b><?= Html::encode($cekAbsen->jam_masuk) ?> WIB</b>
                            <?php endif; ?>
                            <?php if (!empty($cekAbsen->jam_pulang)): ?>
                                <br>Pulang pukul <b><?= Html::encode($cekAbsen->jam_pulang) ?> WIB</b>
                            <?php endif; ?>
                        </p>
                        <?php if ($cekAbsen->lokasiMasuk): ?>
                            <div class="d-inline-flex align-items-center gap-1 text-muted small bg-white px-3 py-1.5 rounded-pill shadow-xs mx-auto border border-success border-opacity-25">
                                <i class="fas fa-map-marker-alt text-danger"></i> Terverifikasi di <b><?= Html::encode($cekAbsen->lokasiMasuk->nama_lokasi) ?></b>
                            </div>
                        <?php elseif ($cekAbsen->keterangan_izin): ?>
                            <div class="text-muted small fst-italic mt-1 bg-white p-2 rounded-3 border">
                                "<?= Html::encode($cekAbsen->keterangan_izin) ?>"
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-2">
                        <?php if ($isHadirStatus && empty($cekAbsen->jam_pulang)): ?>
                            <button id="btn-checkout" type="button" class="btn btn-primary btn-lg py-3 fw-bold rounded-pill shadow-sm cta-attendance-btn" style="background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%); border: none;">
                                <i class="fas fa-sign-out-alt me-2"></i> Absen Pulang (Check-Out GPS)
                            </button>
                            <div id="loading-checkout" class="text-center my-3" style="display: none;">
                                <div class="spinner-grow text-primary" role="status" style="width: 2rem; height: 2rem;"></div>
                                <p class="text-muted small mt-2 mb-0 fw-bold">Memvalidasi lokasi GPS untuk Absen Pulang...</p>
                            </div>
                        <?php else: ?>
                            <button class="btn btn-success py-3 fw-bold rounded-pill shadow-sm" disabled style="background: #059669; border-color: #059669;">
                                <i class="fas fa-check-circle me-2"></i> <?= !empty($cekAbsen->jam_pulang) ? 'Absen Masuk & Pulang Hari Ini Selesai' : 'Presensi Hari Ini Selesai' ?>
                            </button>
                        <?php endif; ?>
                    </div>

                <!-- JIKA BELUM ABSEN HARI INI (TAMPILKAN RADAR GPS & TOMBOL UTAMA) -->
                <?php else: ?>

                    <!-- 🌟 RADAR GPS PULSE CONTAINER 🌟 -->
                    <div class="radar-container text-center my-4">
                        <div class="radar-circle-wrapper mx-auto">
                            <div class="radar-ring ring-1"></div>
                            <div class="radar-ring ring-2"></div>
                            <div class="radar-ring ring-3"></div>
                            <div class="radar-center-dot">
                                <i class="fas fa-map-marker-alt text-white fs-4"></i>
                            </div>
                        </div>

                        <!-- LIVE TELEMETRI GPS STATUS BADGE -->
                        <div class="mt-4 pt-1">
                            <div id="gps-status-pill" class="d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill bg-light border text-muted small fw-semibold">
                                <i class="fas fa-satellite-dish text-success fa-spin" style="--fa-animation-duration: 2s;"></i>
                                <span id="gps-status-text">Menghubungkan satelit GPS...</span>
                            </div>
                            <div id="gps-coords-detail" class="text-muted small mt-1.5" style="font-size: 11px; display: none;">
                                Koordinat: <span id="gps-lat">-</span>, <span id="gps-lng">-</span> &bull; Akurasi: <span id="gps-acc">-</span>m
                            </div>
                        </div>
                    </div>

                    <p class="text-muted small text-center mb-4 px-2" style="line-height: 1.5;">
                        Pastikan Anda berada di area sekolah/komplek pondok, lalu tekan tombol di bawah untuk mencatat kehadiran.
                    </p>

                    <!-- TOMBOL UTAMA ABSEN MASUK -->
                    <div class="d-grid gap-3">
                        <button id="btn-absen" class="btn btn-success btn-lg py-3.5 fw-bold rounded-pill shadow-md cta-attendance-btn" 
                                style="background: linear-gradient(135deg, #047857 0%, #10b981 100%); border: none; font-size: 1.05rem;">
                            <i class="fas fa-street-view me-2"></i> Absen Masuk Sekarang
                        </button>

                        <!-- TOMBOL PENGAJUAN IZIN / SAKIT -->
                        <button type="button" id="btn-modal-izin" class="btn btn-outline-warning py-2.5 fw-bold rounded-pill shadow-xs" 
                                data-bs-toggle="modal" data-bs-target="#modalIzin" style="border-width: 1.5px;">
                            <i class="fas fa-envelope-open-text me-1"></i> Berhalangan Hadir? Ajukan Izin / Sakit
                        </button>
                    </div>

                    <!-- Loading Spinner Progress -->
                    <div id="loading-absen" class="text-center my-4" style="display: none;">
                        <div class="spinner-grow text-success" role="status" style="width: 2.5rem; height: 2.5rem;">
                            <span class="visually-hidden">Mendeteksi GPS...</span>
                        </div>
                        <p class="text-muted small mt-2 mb-0 fw-bold">
                            Mencari kordinat satelit GPS & memvalidasi jarak ke sekolah...
                        </p>
                    </div>

                <?php endif; ?>

            <?php endif; ?>

            <!-- Tempat Pesan / Alert AJAX -->
            <div class="mt-3 text-start" id="pesan-alert" style="display: none;"></div>

        </div>

        <!-- ACCORDION JADWAL MENGAJAR PEKAN INI (BOOTSTRAP 5) -->
        <?php if (!empty($jadwalMingguan)): ?>
            <div class="card-footer bg-light border-0 border-top border-light p-3 text-center">
                <button class="btn btn-link btn-sm text-decoration-none text-muted fw-bold p-0 d-inline-flex align-items-center gap-1" 
                        type="button" data-bs-toggle="collapse" data-bs-target="#collapseJadwal" aria-expanded="false" aria-controls="collapseJadwal">
                    <i class="fas fa-calendar-alt text-primary"></i> 
                    <span>Lihat Jadwal Mengajar Lengkap Pekan Ini</span>
                    <i class="fas fa-chevron-down fs-xs ms-1"></i>
                </button>

                <div class="collapse mt-3 text-start" id="collapseJadwal">
                    <div class="table-responsive rounded-3 border bg-white shadow-xs">
                        <table class="table table-sm table-hover mb-0" style="font-size: 12px;">
                            <thead class="bg-light text-center text-secondary small">
                                <tr>
                                    <th class="py-2">Hari</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Kelas</th>
                                    <th>Unit</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jadwalMingguan as $jm): ?>
                                    <?php $isToday = (strtolower($jm->hari) === strtolower($namaHariIni)); ?>
                                    <tr class="<?= $isToday ? 'table-warning fw-bold' : '' ?>">
                                        <td class="text-center">
                                            <?= Html::encode($jm->hari) ?>
                                            <?php if ($isToday): ?>
                                                <span class="badge bg-warning text-dark ms-1" style="font-size: 9px;">HARI INI</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= Html::encode($jm->mataPelajaran ? $jm->mataPelajaran->nama_mapel : '-') ?></td>
                                        <td class="text-center"><?= Html::encode($jm->kelas ? $jm->kelas->nama_kelas : '-') ?></td>
                                        <td class="text-center"><?= Html::encode($jm->unit ? $jm->unit->nama_unit : '-') ?></td>
                                        <td class="text-center text-nowrap"><?= date('H:i', strtotime($jm->waktu_mulai)) ?> - <?= date('H:i', strtotime($jm->waktu_selesai)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- 🌟 MODAL FORM IZIN / SAKIT (BOOTSTRAP 5) 🌟 -->
<div class="modal fade" id="modalIzin" tabindex="-1" aria-labelledby="modalIzinLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-xl" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-0 text-white p-4" style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-white bg-opacity-20 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fas fa-notes-medical text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="modalIzinLabel">
                            Permohonan Izin / Sakit
                        </h5>
                        <small class="text-white text-opacity-80">Pengajuan berhalangan mengajar hari ini</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider">Kategori Berhalangan <span class="text-danger">*</span></label>
                    <select id="input-status-izin" class="form-select form-select-lg fw-semibold" style="border-radius: 12px; font-size: 0.95rem;">
                        <option value="Izin">Izin (Keperluan Keluarga / Dinas / Mendesak)</option>
                        <option value="Sakit">Sakit (Kondisi Kesehatan Menurun)</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold text-secondary small text-uppercase tracking-wider">Alasan & Rincian Keterangan <span class="text-danger">*</span></label>
                    <textarea id="input-keterangan" class="form-control" rows="4" 
                              placeholder="Tuliskan keterangan lengkap alasan berhalangan mengajar hari ini..." 
                              style="border-radius: 12px; font-size: 0.95rem;"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light p-3">
                <button type="button" class="btn btn-secondary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btn-submit-izin" class="btn btn-warning rounded-pill fw-bold text-dark px-4 shadow-sm">
                    <i class="fas fa-paper-plane me-1"></i> Kirim Pengajuan
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Clock pulse dot */
.pulse-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    background-color: #10b981;
    border-radius: 50%;
    box-shadow: 0 0 8px #10b981;
    animation: blink 1.5s infinite;
}
@keyframes blink {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.3; transform: scale(0.8); }
}

/* Radar Container & Animation */
.radar-circle-wrapper {
    position: relative;
    width: 120px;
    height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.radar-ring {
    position: absolute;
    border-radius: 50%;
    border: 2px solid rgba(4, 120, 87, 0.25);
    animation: radar-pulse 3s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
}
.radar-ring.ring-1 {
    width: 55px;
    height: 55px;
    animation-delay: 0s;
}
.radar-ring.ring-2 {
    width: 85px;
    height: 85px;
    animation-delay: 0.75s;
}
.radar-ring.ring-3 {
    width: 115px;
    height: 115px;
    animation-delay: 1.5s;
}
.radar-center-dot {
    position: relative;
    z-index: 2;
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #047857 0%, #10b981 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 0 16px rgba(16, 185, 129, 0.45);
}
@keyframes radar-pulse {
    0% {
        transform: scale(0.6);
        opacity: 0.8;
    }
    100% {
        transform: scale(1.15);
        opacity: 0;
    }
}

/* CTA Attendance Button */
.cta-attendance-btn {
    transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.cta-attendance-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px -4px rgba(4, 120, 87, 0.4) !important;
}

.fs-xs {
    font-size: 0.75rem;
}
</style>

<!-- SweetAlert2 sudah dimuat dari layout utama backend -->
<script>
function escapeHtmlCheckin(str) {
    if (str === null || typeof str === 'undefined') return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// 1. Digital Real-Time Clock
function updateClock() {
    var now = new Date();
    var h = String(now.getHours()).padStart(2, '0');
    var m = String(now.getMinutes()).padStart(2, '0');
    var s = String(now.getSeconds()).padStart(2, '0');
    var clockEl = document.getElementById('live-clock');
    if (clockEl) {
        clockEl.textContent = h + ':' + m + ':' + s + ' WIB';
    }
}
setInterval(updateClock, 1000);
updateClock();

// 2. Pre-fetch Geolocation telemetry (Warm-up GPS)
var userPosition = null;
if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
        function(pos) {
            userPosition = pos;
            var pill = document.getElementById('gps-status-pill');
            var txt = document.getElementById('gps-status-text');
            var coords = document.getElementById('gps-coords-detail');
            if (txt) txt.textContent = 'GPS Terkunci (Sinyal Baik)';
            if (pill) {
                pill.classList.remove('text-muted');
                pill.classList.add('text-success', 'border-success', 'border-opacity-25');
            }
            if (coords) {
                coords.style.display = 'block';
                document.getElementById('gps-lat').textContent = pos.coords.latitude.toFixed(6);
                document.getElementById('gps-lng').textContent = pos.coords.longitude.toFixed(6);
                document.getElementById('gps-acc').textContent = Math.round(pos.coords.accuracy);
            }
        },
        function(err) {
            var txt = document.getElementById('gps-status-text');
            if (txt) txt.textContent = 'GPS Menunggu Izin Akses';
        },
        { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
    );
}

// 3. Script Absen Masuk GPS
var btnAbsen = document.getElementById('btn-absen');
if (btnAbsen) {
    btnAbsen.addEventListener('click', function() {
        let btn = this;
        let btnIzin = document.getElementById('btn-modal-izin');
        let loading = document.getElementById('loading-absen');
        let alertBox = document.getElementById('pesan-alert');

        btn.style.display = 'none';
        if (btnIzin) btnIzin.style.display = 'none';
        loading.style.display = 'block';
        alertBox.style.display = 'none';

        const CSRF_PARAM = <?= \yii\helpers\Json::encode($csrfParam) ?>;
        const CSRF_TOKEN = <?= \yii\helpers\Json::encode($csrfToken) ?>;

        function sendAttendance(lat, lng, accuracy) {
            var payload = { lat: lat, lng: lng, accuracy: accuracy };
            payload[CSRF_PARAM] = (typeof yii !== 'undefined' && yii.getCsrfToken) ? yii.getCsrfToken() : CSRF_TOKEN;
            $.ajax({
                url: '<?= Url::to(['absensi/check-in']) ?>',
                type: 'POST',
                data: payload,
                success: function(response) {
                    loading.style.display = 'none';
                    alertBox.style.display = 'block';
                    btn.style.display = 'block';
                    if (btnIzin) btnIzin.style.display = 'block';

                    if (response.status === 'success') {
                        alertBox.innerHTML = '<div class="alert alert-success shadow-sm fw-bold mb-0" style="border-radius: 14px;"><i class="fas fa-check-circle me-2"></i> ' + escapeHtmlCheckin(response.message) + '</div>';
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fas fa-check-double me-2"></i> Presensi Berhasil Dicatat';
                        if (btnIzin) btnIzin.style.display = 'none';
                        Swal.fire({
                            icon: 'success',
                            title: 'Presensi Berhasil!',
                            text: response.message,
                            confirmButtonColor: '#059669'
                        }).then(function() {
                            location.reload();
                        });
                    } else {
                        alertBox.innerHTML = '<div class="alert alert-danger shadow-sm fw-bold mb-0" style="border-radius: 14px;"><i class="fas fa-ban me-2"></i> ' + escapeHtmlCheckin(response.message) + '</div>';
                        Swal.fire({
                            icon: response.status === 'warning' ? 'warning' : 'error',
                            title: response.status === 'warning' ? 'Perhatian' : 'Presensi Gagal',
                            text: response.message,
                            confirmButtonColor: '#ef4444'
                        });
                    }
                },
                error: function(xhr) {
                    loading.style.display = 'none';
                    btn.style.display = 'block';
                    if (btnIzin) btnIzin.style.display = 'block';
                    let errText = 'Terjadi kesalahan komunikasi dengan server.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errText = xhr.responseJSON.message;
                    }
                    Swal.fire('Error!', errText, 'error');
                }
            });
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    sendAttendance(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                },
                function(error) {
                    loading.style.display = 'none';
                    btn.style.display = 'block';
                    if (btnIzin) btnIzin.style.display = 'block';
                    let pesanError = 'Izinkan akses lokasi GPS pada browser HP Anda agar dapat melakukan presensi.';
                    if (error.code === error.PERMISSION_DENIED) {
                        pesanError = 'Akses lokasi GPS ditolak oleh browser. Buka pengaturan izin browser dan izinkan akses lokasi untuk web ini.';
                    } else if (error.code === error.POSITION_UNAVAILABLE) {
                        pesanError = 'Informasi lokasi tidak tersedia. Pastikan fitur GPS / Layanan Lokasi di HP Anda sudah aktif.';
                    } else if (error.code === error.TIMEOUT) {
                        pesanError = 'Permintaan lokasi habis waktu (timeout). Silakan coba lagi.';
                    }
                    Swal.fire({
                        icon: 'warning',
                        title: 'Akses GPS Belum Diizinkan',
                        text: pesanError,
                        confirmButtonColor: '#f59e0b'
                    });
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        } else {
            loading.style.display = 'none';
            btn.style.display = 'block';
            Swal.fire('Tidak Didukung', 'Browser Anda tidak mendukung fitur lokasi GPS.', 'error');
        }
    });
}

// 3b. Script Absen Pulang (Check-Out GPS)
var btnCheckout = document.getElementById('btn-checkout');
if (btnCheckout) {
    btnCheckout.addEventListener('click', function() {
        var btn = this;
        var loadingOut = document.getElementById('loading-checkout');
        var alertBox = document.getElementById('pesan-alert');
        btn.disabled = true;
        if (loadingOut) loadingOut.style.display = 'block';
        if (alertBox) alertBox.style.display = 'none';

        if (!navigator.geolocation) {
            btn.disabled = false;
            if (loadingOut) loadingOut.style.display = 'none';
            Swal.fire('Tidak Didukung', 'Browser Anda tidak mendukung fitur lokasi GPS.', 'error');
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function(position) {
                var csrfParam = <?= \yii\helpers\Json::encode($csrfParam) ?>;
                var csrfToken = (typeof yii !== 'undefined' && yii.getCsrfToken) ? yii.getCsrfToken() : <?= \yii\helpers\Json::encode($csrfToken) ?>;
                var payload = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude,
                    accuracy: position.coords.accuracy
                };
                payload[csrfParam] = csrfToken;
                $.ajax({
                    url: '<?= Url::to(['absensi/check-out']) ?>',
                    type: 'POST',
                    data: payload,
                    success: function(response) {
                        if (loadingOut) loadingOut.style.display = 'none';
                        if (response.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Absen Pulang Berhasil!',
                                text: response.message,
                                confirmButtonColor: '#0284c7'
                            }).then(function() { location.reload(); });
                        } else {
                            btn.disabled = false;
                            Swal.fire({
                                icon: response.status === 'warning' ? 'warning' : 'error',
                                title: response.status === 'warning' ? 'Perhatian' : 'Absen Pulang Gagal',
                                text: response.message
                            });
                        }
                    },
                    error: function() {
                        btn.disabled = false;
                        if (loadingOut) loadingOut.style.display = 'none';
                        Swal.fire('Error!', 'Gagal menghubungi server saat mengirim Absen Pulang.', 'error');
                    }
                });
            },
            function(err) {
                btn.disabled = false;
                if (loadingOut) loadingOut.style.display = 'none';
                Swal.fire('GPS Tidak Tersedia', 'Pastikan izin lokasi GPS aktif di perangkat Anda.', 'warning');
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    });
}

// 4. Script Kirim Pengajuan Izin via AJAX
var btnSubmitIzin = document.getElementById('btn-submit-izin');
if (btnSubmitIzin) {
    btnSubmitIzin.addEventListener('click', function() {
        let status = document.getElementById('input-status-izin').value;
        let ket = document.getElementById('input-keterangan').value;

        if (ket.trim() === '') {
            Swal.fire('Peringatan', 'Alasan / Detail Keterangan izin tidak boleh kosong!', 'warning');
            return;
        }

        let btnSubmit = this;
        btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Mengirim...';
        btnSubmit.disabled = true;

        var izinCsrfParam = <?= \yii\helpers\Json::encode($csrfParam) ?>;
        var izinCsrfToken = (typeof yii !== 'undefined' && yii.getCsrfToken) ? yii.getCsrfToken() : <?= \yii\helpers\Json::encode($csrfToken) ?>;
        var izinData = { status_izin: status, keterangan: ket };
        izinData[izinCsrfParam] = izinCsrfToken;

        $.ajax({
            url: '<?= Url::to(['absensi/ajukan-izin']) ?>',
            type: 'POST',
            data: izinData,
            success: function(response) {
                var modalEl = document.getElementById('modalIzin');
                var modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                btnSubmit.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Kirim Pengajuan';
                btnSubmit.disabled = false;

                if (response.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: response.message,
                        confirmButtonColor: '#059669'
                    }).then(function() {
                        location.reload();
                    });
                } else {
                    Swal.fire('Gagal!', response.message, 'error');
                }
            },
            error: function() {
                btnSubmit.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Kirim Pengajuan';
                btnSubmit.disabled = false;
                Swal.fire('Error!', 'Koneksi ke server terputus saat mengirim izin.', 'error');
            }
        });
    });
}
</script>