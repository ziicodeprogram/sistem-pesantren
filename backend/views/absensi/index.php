<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Monitoring Absensi Guru';
$this->params['breadcrumbs'][] = 'Absensi Harian';
?>

<div class="absensi-index">
    
    <?php
    // Persiapan data status GPS unit
    $unitsOffList = [];
    $unitsOnList = [];
    foreach ($allUnits as $u) {
        $st = $statusGpsUnits[$u->id] ?? 'ON';
        if ($st === 'OFF') {
            $unitsOffList[] = $u->nama_unit;
        } else {
            $unitsOnList[] = $u->nama_unit;
        }
    }
    $isAllOff = !empty($allUnits) && count($unitsOffList) === count($allUnits);
    $isAllOn = empty($unitsOffList);

    // Ambil ID Unit jika admin unit
    $unit_id_admin = $userUnitId ?? 1;
    $unitAdminObj = \common\models\UnitPendidikan::findOne($unit_id_admin);
    $namaUnitLabel = $unitAdminObj ? $unitAdminObj->nama_unit : "Unit {$unit_id_admin}";
    $statusGpsAdmin = $statusGpsUnits[$unit_id_admin] ?? 'ON';
    ?>

    <!-- 🌟 HEADER & FILTER TANGGAL & KONTROL CEPAT 🌟 -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div class="mb-2 mb-md-0">
            <h3 class="font-weight-bold text-dark mb-0"><i class="fas fa-clipboard-user text-primary mr-2"></i> Rekap Kehadiran Guru</h3>
            <p class="text-muted mb-0">Pantau absensi masuk guru berbasis GPS secara Real-Time.</p>
        </div>
        
        <div class="d-flex align-items-center flex-wrap gap-2">
            <!-- Form Filter Kalender & Unit -->
            <?= Html::beginForm(['/absensi/index'], 'get', [
                'class' => 'd-flex align-items-center bg-white p-2 shadow-sm mr-2', 
                'style' => 'border-radius: 12px; border: 1px solid #d1d3e2;'
            ]) ?>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white border-0"><i class="fas fa-calendar-day text-primary"></i></span>
                    </div>
                    <input type="date" name="tanggal" value="<?= Html::encode($tanggal) ?>" class="form-control border-0 font-weight-bold text-dark" onchange="this.form.submit()" style="cursor: pointer; width: 140px;">
                </div>
                <?php if ($isSuperAdmin): ?>
                    <div class="border-left pl-2 ml-1">
                        <select name="unit_id" class="form-control form-control-sm border-0 font-weight-bold text-dark" onchange="this.form.submit()" style="cursor: pointer; font-size: 13px;">
                            <option value="">Semua Unit Sekolah</option>
                            <?php foreach ($allUnits as $u): ?>
                                <option value="<?= $u->id ?>" <?= ($selectedUnitId == $u->id) ? 'selected' : '' ?>>
                                    <?= Html::encode($u->nama_unit) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            <?= Html::endForm() ?>

            <!-- 🌟 TOMBOL SMART ALPA BERDASARKAN JADWAL 🌟 -->
            <?= Html::a('<i class="fas fa-user-times mr-1"></i> Tutup & Generate Alpa', ['generate-alpa'], [
                'class' => 'btn btn-danger font-weight-bold shadow-sm d-flex align-items-center px-3 mr-2',
                'style' => 'border-radius: 12px;',
                'data' => [
                    'confirm' => 'YAKIN MENGHASILKAN ALPA? Hanya guru yang MEMILIKI JADWAL MENGAJAR HARI INI dan belum Check-In yang akan dihukum Alpa. Lanjutkan?',
                    'method' => 'post',
                ],
            ]) ?>

            <!-- 🌟 KONTROL SAKLAR GPS 🌟 -->
            <?php if ($isSuperAdmin): ?>
                <!-- Dropdown Kontrol GPS Cepat untuk Superadmin -->
                <div class="dropdown d-inline-block">
                    <button class="btn <?= $isAllOff ? 'btn-danger' : (!empty($unitsOffList) ? 'btn-warning text-dark' : 'btn-success') ?> dropdown-toggle font-weight-bold shadow-sm d-flex align-items-center px-3" type="button" id="dropdownGpsSuperadmin" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius: 12px;">
                        <i class="fas fa-satellite-dish mr-2"></i>
                        Kontrol GPS (<?= count($unitsOnList) ?>/<?= count($allUnits) ?> Aktif)
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2 mt-2" aria-labelledby="dropdownGpsSuperadmin" style="border-radius: 12px; min-width: 320px; z-index: 1050;">
                        <li class="dropdown-header font-weight-bold text-uppercase text-muted" style="font-size: 11px;">Aksi Cepat Seluruh Sekolah</li>
                        <li>
                            <?= Html::a('<i class="fas fa-check-double text-success mr-2"></i> <b>Hidupkan Semua GPS</b>', ['toggle-status', 'unit_id' => 'all', 'action' => 'on'], [
                                'class' => 'dropdown-item rounded py-2',
                                'data' => ['confirm' => 'Yakin ingin MENGAKTIFKAN GPS untuk SELURUH unit sekolah?', 'method' => 'post']
                            ]) ?>
                        </li>
                        <li>
                            <?= Html::a('<i class="fas fa-power-off text-danger mr-2"></i> <b>Matikan Semua GPS</b>', ['toggle-status', 'unit_id' => 'all', 'action' => 'off'], [
                                'class' => 'dropdown-item rounded py-2 text-danger',
                                'data' => ['confirm' => 'Yakin ingin MEMATIKAN/MENUTUP GPS untuk SELURUH unit sekolah?', 'method' => 'post']
                            ]) ?>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li class="dropdown-header font-weight-bold text-uppercase text-muted" style="font-size: 11px;">Saklar Per Sekolah / Unit</li>
                        <?php foreach ($allUnits as $u): ?>
                            <?php $st = $statusGpsUnits[$u->id] ?? 'ON'; ?>
                            <li class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom border-light">
                                <span class="small font-weight-bold text-dark"><?= Html::encode($u->nama_unit) ?></span>
                                <?php if ($st === 'ON'): ?>
                                    <?= Html::a('<i class="fas fa-power-off mr-1"></i> Tutup', ['toggle-status', 'unit_id' => $u->id, 'action' => 'off'], [
                                        'class' => 'btn btn-xs btn-outline-danger font-weight-bold px-2 py-1',
                                        'style' => 'border-radius: 20px; font-size: 11px;',
                                        'title' => 'Klik untuk Matikan/Tutup GPS',
                                        'data' => ['confirm' => "Matikan sistem GPS untuk {$u->nama_unit}?", 'method' => 'post']
                                    ]) ?>
                                <?php else: ?>
                                    <?= Html::a('<i class="fas fa-play mr-1"></i> Buka', ['toggle-status', 'unit_id' => $u->id, 'action' => 'on'], [
                                        'class' => 'btn btn-xs btn-outline-success font-weight-bold px-2 py-1',
                                        'style' => 'border-radius: 20px; font-size: 11px;',
                                        'title' => 'Klik untuk Hidupkan/Buka GPS',
                                        'data' => ['confirm' => "Hidupkan sistem GPS untuk {$u->nama_unit}?", 'method' => 'post']
                                    ]) ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <!-- Tombol Saklar untuk Admin Unit Biasa -->
                <?php if ($statusGpsAdmin === 'ON'): ?>
                    <?= Html::a('<i class="fas fa-power-off mr-1"></i> Matikan GPS (' . Html::encode($namaUnitLabel) . ')', ['toggle-status', 'unit_id' => $unit_id_admin, 'action' => 'off'], [
                        'class' => 'btn btn-secondary font-weight-bold shadow-sm d-flex align-items-center px-3',
                        'style' => 'border-radius: 12px;',
                        'data' => ['confirm' => "Yakin ingin MEMATIKAN sistem Absensi GPS untuk {$namaUnitLabel}? Guru tidak akan bisa absen pada unit ini.", 'method' => 'post'],
                    ]) ?>
                <?php else: ?>
                    <?= Html::a('<i class="fas fa-power-off mr-1"></i> Hidupkan GPS (' . Html::encode($namaUnitLabel) . ')', ['toggle-status', 'unit_id' => $unit_id_admin, 'action' => 'on'], [
                        'class' => 'btn btn-success font-weight-bold shadow-sm d-flex align-items-center px-3',
                        'style' => 'border-radius: 12px;',
                        'data' => ['confirm' => "Yakin ingin MENGAKTIFKAN sistem Absensi GPS untuk {$namaUnitLabel}? Guru akan dapat absen kembali.", 'method' => 'post'],
                    ]) ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- 🌟 TEMPAT NAMPILIN NOTIFIKASI FLASH SUKSES / WARNING / INFO 🌟 -->
    <?php if(Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success alert-dismissible shadow-sm font-weight-bold" style="border-radius: 12px;">
            <button type="button" class="close" data-bs-dismiss="alert" aria-hidden="true">&times;</button>
            <i class="fas fa-check-circle mr-2"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('success')) ?>
        </div>
    <?php endif; ?>

    <?php if(Yii::$app->session->hasFlash('warning')): ?>
        <div class="alert alert-warning alert-dismissible shadow-sm font-weight-bold text-dark" style="border-radius: 12px;">
            <button type="button" class="close" data-bs-dismiss="alert" aria-hidden="true">&times;</button>
            <i class="fas fa-exclamation-triangle mr-2 text-dark"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('warning')) ?>
        </div>
    <?php endif; ?>

    <?php if(Yii::$app->session->hasFlash('info')): ?>
        <div class="alert alert-info alert-dismissible shadow-sm font-weight-bold" style="border-radius: 12px;">
            <button type="button" class="close" data-bs-dismiss="alert" aria-hidden="true">&times;</button>
            <i class="fas fa-info-circle mr-2"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('info')) ?>
        </div>
    <?php endif; ?>

    <!-- 🌟 TAMPILKAN BANNER STATUS SAKLAR GPS 🌟 -->
    <?php if ($isSuperAdmin): ?>
        <?php if ($isAllOff): ?>
            <div class="alert alert-danger font-weight-bold shadow-sm text-center mb-4" style="border-radius: 12px;">
                <i class="fas fa-ban fa-lg mr-2"></i> PERHATIAN: Seluruh sistem Absensi GPS di <b>SEMUA UNIT SEKOLAH</b> saat ini sedang <b>DITUTUP / DIMATIKAN</b>! Guru tidak dapat melakukan absensi.
            </div>
        <?php elseif (!empty($unitsOffList)): ?>
            <div class="alert alert-warning font-weight-bold shadow-sm mb-4 text-dark" style="border-radius: 12px;">
                <i class="fas fa-exclamation-triangle fa-lg mr-2"></i> PERHATIAN: Sistem Absensi GPS saat ini sedang <b>DITUTUP</b> untuk: <b><?= Html::encode(implode(', ', $unitsOffList)) ?></b>. Unit lainnya tetap dibuka normal.
            </div>
        <?php endif; ?>

        <!-- 🌟 PANEL KONTROL SAKLAR GPS SELURUH SEKOLAH (KHUSUS SUPERADMIN) 🌟 -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px; background: linear-gradient(135deg, #f8faff 0%, #ffffff 100%); border: 1px solid #e2e8f0 !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-1 d-flex align-items-center">
                            <i class="fas fa-satellite-dish text-primary mr-2"></i>
                            Panel Kontrol Saklar GPS Seluruh Sekolah
                            <span class="badge badge-primary ml-2 px-2 py-1" style="font-size: 11px;">Superadmin Control</span>
                        </h5>
                        <p class="text-muted small mb-0">
                            Buka atau tutup izin absensi GPS untuk unit sekolah yang mana saja terserah Anda, atau kendalikan seluruh sekolah sekaligus.
                        </p>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <?= Html::a('<i class="fas fa-check-double mr-1"></i> Hidupkan Semua GPS', ['toggle-status', 'unit_id' => 'all', 'action' => 'on'], [
                            'class' => 'btn btn-success btn-sm font-weight-bold shadow-sm px-3',
                            'style' => 'border-radius: 50px;',
                            'data' => [
                                'confirm' => 'Yakin ingin MENGAKTIFKAN sistem Absensi GPS untuk SELURUH unit sekolah?',
                                'method' => 'post',
                            ],
                        ]) ?>
                        <?= Html::a('<i class="fas fa-power-off mr-1"></i> Matikan Semua GPS', ['toggle-status', 'unit_id' => 'all', 'action' => 'off'], [
                            'class' => 'btn btn-danger btn-sm font-weight-bold shadow-sm px-3 ml-2',
                            'style' => 'border-radius: 50px;',
                            'data' => [
                                'confirm' => 'Yakin ingin MEMATIKAN/MENUTUP sistem Absensi GPS untuk SELURUH unit sekolah?',
                                'method' => 'post',
                            ],
                        ]) ?>
                    </div>
                </div>

                <!-- Grid Kartu Status Unit Sekolah -->
                <div class="row">
                    <?php foreach ($allUnits as $u): ?>
                        <?php 
                        $st = $statusGpsUnits[$u->id] ?? 'ON'; 
                        $isUnitOn = ($st === 'ON');
                        ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-4 mb-3">
                            <div class="p-3 shadow-xs d-flex align-items-center justify-content-between" style="border: 1px solid <?= $isUnitOn ? '#c3e6cb' : '#f5c6cb' ?>; background-color: <?= $isUnitOn ? '#f4faf6' : '#fff5f5' ?>; border-radius: 12px !important;">
                                <div>
                                    <div class="font-weight-bold text-dark" style="font-size: 14px;">
                                        <i class="fas fa-school mr-1 <?= $isUnitOn ? 'text-success' : 'text-danger' ?>"></i> <?= Html::encode($u->nama_unit) ?>
                                    </div>
                                    <div class="mt-1">
                                        <?php if ($isUnitOn): ?>
                                            <span class="badge badge-success px-2 py-1 shadow-xs" style="font-size: 11px;">
                                                <i class="fas fa-satellite mr-1"></i> GPS Dibuka (ON)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-danger px-2 py-1 shadow-xs" style="font-size: 11px;">
                                                <i class="fas fa-ban mr-1"></i> GPS Ditutup (OFF)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="ml-2">
                                    <?php if ($isUnitOn): ?>
                                        <?= Html::a('<i class="fas fa-power-off mr-1"></i> Tutup', ['toggle-status', 'unit_id' => $u->id, 'action' => 'off'], [
                                            'class' => 'btn btn-outline-danger btn-sm font-weight-bold shadow-xs px-3',
                                            'style' => 'border-radius: 50px;',
                                            'title' => "Tutup/Matikan GPS {$u->nama_unit}",
                                            'data' => [
                                               'confirm' => "Matikan sistem GPS untuk {$u->nama_unit}? Guru unit ini tidak akan bisa absen.",
                                               'method' => 'post',
                                            ],
                                        ]) ?>
                                    <?php else: ?>
                                        <?= Html::a('<i class="fas fa-play mr-1"></i> Buka', ['toggle-status', 'unit_id' => $u->id, 'action' => 'on'], [
                                            'class' => 'btn btn-outline-success btn-sm font-weight-bold shadow-xs px-3',
                                            'style' => 'border-radius: 50px;',
                                            'title' => "Buka/Hidupkan GPS {$u->nama_unit}",
                                            'data' => [
                                               'confirm' => "Hidupkan kembali sistem GPS untuk {$u->nama_unit}? Guru akan dapat absen.",
                                               'method' => 'post',
                                            ],
                                        ]) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php if ($statusGpsAdmin === 'OFF'): ?>
            <div class="alert alert-danger font-weight-bold shadow-sm text-center mb-4" style="border-radius: 12px;">
                <i class="fas fa-exclamation-triangle fa-lg mr-2"></i> PERHATIAN: Sistem Absensi GPS saat ini sedang DINONAKTIFKAN / DITUTUP untuk <b><?= Html::encode($namaUnitLabel) ?></b>!
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- 🌟 WIDGET STATISTIK CEPAT 🌟 -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 5px solid #007bff !important;">
                <div class="card-body d-flex justify-content-between align-items-center p-3">
                    <div>
                        <h6 class="text-muted font-weight-bold mb-1" style="font-size: 0.85rem;">Total Pengajar</h6>
                        <h3 class="font-weight-bold text-dark m-0"><?= $totalGuru ?></h3>
                    </div>
                    <i class="fas fa-users fa-2x text-primary" style="opacity: 0.3;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 5px solid #28a745 !important;">
                <div class="card-body d-flex justify-content-between align-items-center p-3">
                    <div>
                        <h6 class="text-muted font-weight-bold mb-1" style="font-size: 0.85rem;">Hadir (Sesuai GPS)</h6>
                        <h3 class="font-weight-bold text-success m-0"><?= $totalHadir ?></h3>
                    </div>
                    <i class="fas fa-check-circle fa-2x text-success" style="opacity: 0.3;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 5px solid #ffc107 !important;">
                <div class="card-body d-flex justify-content-between align-items-center p-3">
                    <div>
                        <h6 class="text-muted font-weight-bold mb-1" style="font-size: 0.85rem;">Izin / Sakit</h6>
                        <h3 class="font-weight-bold text-warning m-0"><?= $totalIzinSakit ?></h3>
                    </div>
                    <i class="fas fa-envelope-open-text fa-2x text-warning" style="opacity: 0.5;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 5px solid #dc3545 !important;">
                <div class="card-body d-flex justify-content-between align-items-center p-3">
                    <div>
                        <h6 class="text-muted font-weight-bold mb-1" style="font-size: 0.85rem;">Belum Absen / Alpa</h6>
                        <h3 class="font-weight-bold text-danger m-0"><?= $belumAbsen ?></h3>
                    </div>
                    <i class="fas fa-times-circle fa-2x text-danger" style="opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 TABEL DATA ABSENSI 🌟 -->
    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden; border-top: 4px solid #007bff !important;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="font-weight-bold text-dark m-0">
                Data Kehadiran: <b><?= Html::encode($namaHariTanggal ?? '') ?>, <?= date('d M Y', strtotime($tanggal)) ?></b>
                <small class="text-muted font-italic ml-2" style="font-size: 12px;">(Khusus Guru dengan Jadwal Mengajar)</small>
            </h5>
            <button class="btn btn-outline-primary btn-sm font-weight-bold rounded-pill" onclick="window.print()">
                <i class="fas fa-print mr-1"></i> Cetak PDF
            </button>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="bg-light">
                    <tr>
                        <th class="text-center py-3" width="5%">No</th>
                        <th class="py-3" width="25%">Nama Guru & NIP</th>
                        <th class="text-center py-3" width="15%">Waktu Lapor</th>
                        <th class="text-center py-3" width="15%">Status</th>
                        <th class="py-3 text-center" width="40%">Lokasi GPS / Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($dataAbsen)): ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">
                            <i class="fas fa-calendar-check fa-3x mb-3 text-muted" style="opacity: 0.4;"></i><br>
                            Tidak ada guru yang memiliki jadwal mengajar pada hari <b><?= Html::encode($namaHariTanggal ?? '') ?></b>.
                        </td></tr>
                    <?php else: ?>
                        <?php foreach($dataAbsen as $index => $row): ?>
                        <tr>
                            <td class="text-center font-weight-bold text-muted"><?= $index + 1 ?></td>
                            <td>
                                <div class="font-weight-bold text-dark"><?= Html::encode($row['nama_guru']) ?></div>
                                <small class="text-muted">NIP: <?= Html::encode($row['nip'] ?: '-') ?></small>
                            </td>
                            <td class="text-center font-weight-bold">
                                <?php if($row['jam_masuk'] && $row['jam_masuk'] !== '00:00:00'): ?>
                                    <span class="text-primary" style="font-size: 1rem;"><?= date('H:i', strtotime($row['jam_masuk'])) ?> WIB</span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($row['status'] == 'Hadir'): ?>
                                    <span class="badge badge-success px-3 py-2" style="border-radius:20px;"><i class="fas fa-check mr-1"></i> Hadir</span>
                                <?php elseif($row['status'] == 'Izin'): ?>
                                    <span class="badge badge-info px-3 py-2" style="border-radius:20px;"><i class="fas fa-envelope mr-1"></i> Izin</span>
                                <?php elseif($row['status'] == 'Sakit'): ?>
                                    <span class="badge badge-warning px-3 py-2 text-dark" style="border-radius:20px;"><i class="fas fa-procedures mr-1"></i> Sakit</span>
                                <?php elseif($row['status'] == 'Alpa'): ?>
                                    <span class="badge badge-danger px-3 py-2" style="border-radius:20px;"><i class="fas fa-times-circle mr-1"></i> Alpa</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary px-3 py-2" style="border-radius:20px;"><i class="fas fa-minus mr-1"></i> Belum Absen</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($row['status'] == 'Hadir' && $row['nama_lokasi']): ?>
                                    <span class="badge badge-light border px-2 py-1"><i class="fas fa-map-marker-alt text-primary mr-1"></i> <?= Html::encode($row['nama_lokasi']) ?></span>
                                <?php elseif(in_array($row['status'], ['Izin', 'Sakit', 'Alpa'])): ?>
                                    <span class="text-muted font-italic" style="font-size: 0.9rem;">
                                        <i class="fas fa-quote-left text-warning mr-1"></i> "<?= Html::encode($row['keterangan_izin']) ?>"
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- CSS Tambahan Buat Print -->
<style>
    @media print {
        body { background-color: #fff !important; }
        .d-flex form, .btn, aside, nav, footer, .alert { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        .table { border: 1px solid #000 !important; }
        .table th, .table td { border-color: #000 !important; color: #000 !important; }
    }
</style>