<?php

use common\models\SesiAbsensi;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

$this->title = 'Jadwal & Sesi Absensi';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================
// 1. SENSOR OTORITAS 
// =========================================================
$user = Yii::$app->user->identity;
$userRole = strtolower(trim((string)$user->role));
$isSuperadmin = ($user->role == 1 || $user->role === 'superadmin' || $user->role === 'admin');
$isPetugasAsrama = in_array($userRole, ['petugas_asrama', 'dapur', 'keamanan', 'piket_asrama']);

// =========================================================
// 2. MESIN STATISTIK SESI 
// =========================================================
$baseQuery = clone $dataProvider->query;

$totalSesi = (clone $baseQuery)->count();
$sesiAktif = (clone $baseQuery)->andWhere(['status_aktif' => 1])->count();
$sesiMakan = (clone $baseQuery)->andWhere(['kategori' => 'Makan'])->count();
$sesiJamaah = (clone $baseQuery)->andWhere(['kategori' => 'Jamaah'])->count();
$sesiAkademik = (clone $baseQuery)->andWhere(['kategori' => 'Akademik'])->count();
$sesiPesantren = (clone $baseQuery)->andWhere(['in', 'kategori', ['Pesantren', 'Jamaah', 'Makan', 'Kajian']])->count();

?>

<!-- INJEKSI CSS UNTUK EFEK HOVER & PAGINATION (Gaya Pro) -->
<style>
    .hover-card {
        transition: all 0.3s ease;
    }
    .hover-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.12) !important;
    }
    .grid-view .table {
        border-bottom: 1px solid #dee2e6;
    }
    .grid-view .table th {
        background-color: #f4f6f9;
        color: #495057;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 12px;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #dee2e6 !important;
        vertical-align: middle;
        padding: 12px;
        border-top: none;
    }
    .grid-view .table tbody td {
        vertical-align: middle;
        padding: 10px 12px;
    }
    .grid-view .table thead tr.filters td input, .grid-view .table thead tr.filters td select {
        border-radius: 6px; border: 1px solid #d1d3e2; font-size: 0.8rem;
    }
    .summary { font-size: 14px; color: #6c757d; font-weight: 500; }
</style>

<div class="sesi-absensi-index pb-4">

    <!-- 🛑 BANNER NOTIFIKASI ISTIRAHAT LIBURAN 🛑 -->
    <?php if (!empty($liburAktifSekolah) || !empty($liburAktifPondok)): ?>
        <div class="row mb-3">
            <div class="col-12">
                <?php if (!empty($liburAktifSekolah)): ?>
                    <div class="alert alert-warning border-0 shadow-sm rounded-4 p-3 d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-warning bg-opacity-25 text-warning p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="fas fa-umbrella-beach"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">
                                    <span class="badge bg-warning text-dark me-2">LIBUR SEKOLAH</span>
                                    Agenda: <?= Html::encode($liburAktifSekolah->nama_libur) ?>
                                </h6>
                                <p class="mb-0 text-muted small">
                                    Periode: <b><?= date('d M Y', strtotime($liburAktifSekolah->tanggal_mulai)) ?></b> s/d <b><?= date('d M Y', strtotime($liburAktifSekolah->tanggal_selesai)) ?></b>.
                                    Seluruh sistem KBM & Sesi Absensi Akademik Sekolah diistirahatkan (dinonaktifkan otomatis).
                                </p>
                            </div>
                        </div>
                        <div class="mt-2 mt-md-0">
                            <?= Html::a('<i class="fas fa-tasks me-1"></i> Buka Presensi Kepulangan/Kedatangan', ['/periode-libur/absensi', 'id' => $liburAktifSekolah->id], ['class' => 'btn btn-sm btn-dark fw-bold rounded-pill px-3 shadow-sm']) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($liburAktifPondok)): ?>
                    <div class="alert alert-info border-0 shadow-sm rounded-4 p-3 d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-info bg-opacity-25 text-info p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="fas fa-mosque"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark">
                                    <span class="badge bg-info text-white me-2">LIBUR MADIN & PESANTREN</span>
                                    Agenda: <?= Html::encode($liburAktifPondok->nama_libur) ?>
                                </h6>
                                <p class="mb-0 text-muted small">
                                    Periode: <b><?= date('d M Y', strtotime($liburAktifPondok->tanggal_mulai)) ?></b> s/d <b><?= date('d M Y', strtotime($liburAktifPondok->tanggal_selesai)) ?></b>.
                                    Sesi Shalat Berjamaah, Makan Asrama, dan Pengajian Madin diistirahatkan.
                                </p>
                            </div>
                        </div>
                        <div class="mt-2 mt-md-0">
                            <?= Html::a('<i class="fas fa-tasks me-1"></i> Buka Presensi Kepulangan/Kedatangan', ['/periode-libur/absensi', 'id' => $liburAktifPondok->id], ['class' => 'btn btn-sm btn-primary fw-bold rounded-pill px-3 shadow-sm']) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 🌟 BAGIAN KOTAK STATISTIK ATAS (UI BARU) 🌟 -->
    <div class="row">
        <!-- Total Sesi -->
        <div class="col-12 col-sm-6 col-md-3 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-primary elevation-1" style="border-radius: 12px;"><i class="fas fa-calendar-alt"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Total Sesi</span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $totalSesi ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Jadwal</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Scanner Aktif -->
        <div class="col-12 col-sm-6 col-md-3 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-success elevation-1" style="border-radius: 12px;"><i class="fas fa-satellite-dish"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Scanner Aktif</span>
                    <span class="info-box-number text-success" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $sesiAktif ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Berjalan</small>
                    </span>
                </div>
            </div>
        </div>

        <?php if ($isPetugasAsrama): ?>
        <!-- Sesi Makan Santri -->
        <div class="col-12 col-sm-6 col-md-3 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-warning elevation-1" style="border-radius: 12px; color: #fff;"><i class="fas fa-utensils"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Makan Santri</span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $sesiMakan ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Jadwal Makan</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Shalat Berjamaah -->
        <div class="col-12 col-sm-6 col-md-3 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-info elevation-1" style="border-radius: 12px;"><i class="fas fa-mosque"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Shalat Berjamaah</span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $sesiJamaah ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Waktu Shalat</small>
                    </span>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- Sesi Akademik -->
        <div class="col-12 col-sm-6 col-md-3 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-info elevation-1" style="border-radius: 12px;"><i class="fas fa-graduation-cap"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Akademik</span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $sesiAkademik ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Kelas KBM</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Sesi Pesantren -->
        <div class="col-12 col-sm-6 col-md-3 mb-4">
            <div class="info-box shadow-sm hover-card h-100" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-warning elevation-1" style="border-radius: 12px;"><i class="fas fa-mosque text-white"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Rutinan Pesantren</span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= $sesiPesantren ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Kegiatan</small>
                    </span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- 🌟 TABEL GRID VIEW DATA MASTER (UI LAMA + PAGINATION BARU) 🌟 -->
    <div class="card card-outline card-primary shadow-sm mt-2" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header border-bottom-0 bg-white py-3 d-flex justify-content-between align-items-center">
            <h3 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-stopwatch text-primary mr-2"></i> Manajemen Sesi & Kegiatan</h3>
            <div class="card-tools m-0">
                <?= Html::a('<i class="fas fa-utensils mr-1"></i> Manajemen Dapur', ['/dapur/index'], ['class' => 'btn btn-warning btn-sm font-weight-bold text-dark shadow-sm rounded-pill px-3 mr-1']) ?>
                <?= Html::a('<i class="fas fa-plus mr-1"></i> Tambah Sesi', ['create'], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3']) ?>
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                
                // 🌟 Layout Pagination Persis Halaman Santri & Kelas
                'layout' => "{items}\n<div class='card-footer bg-white d-flex justify-content-between align-items-center py-4 border-top-0'><div class='text-muted text-sm'>{summary}</div>{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover table-striped align-middle m-0 text-sm'],
                
                // 🌟 Konfigurasi Pager Elegan
                'pager' => [
                    'options' => ['class' => 'pagination pagination-md m-0'],
                    'linkContainerOptions' => ['class' => 'page-item mx-1'],
                    'linkOptions' => ['class' => 'page-link rounded shadow-sm font-weight-bold text-primary', 'style' => 'border: 1px solid #dee2e6;'],
                    'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link rounded text-muted bg-light', 'style' => 'border: 1px solid #dee2e6;'],
                    'prevPageLabel' => '<i class="fas fa-chevron-left mr-1"></i> Sebelumnya',
                    'nextPageLabel' => 'Selanjutnya <i class="fas fa-chevron-right ml-1"></i>',
                ],

                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn',
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 5%;']
                    ],
                    [
                        'attribute' => 'kategori',
                        'format' => 'raw',
                        'filter' => $isPetugasAsrama 
                            ? ['Makan' => 'MAKAN PONDOK', 'Jamaah' => 'JAMAAH']
                            : ['Akademik' => 'AKADEMIK', 'MBG' => 'MBG FORMAL', 'Makan' => 'MAKAN PONDOK', 'Jamaah' => 'JAMAAH', 'Pesantren' => 'PESANTREN'],
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'prompt' => 'Semua'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 14%; text-align: center;'],
                        'value' => function($model) {
                            if ($model->kategori == 'Akademik') {
                                return '<span class="badge badge-primary px-3 py-2 shadow-sm" style="border-radius: 20px;"><i class="fas fa-graduation-cap mr-1"></i> AKADEMIK</span>';
                            } elseif ($model->kategori == 'MBG') {
                                return '<span class="badge badge-danger px-3 py-2 shadow-sm font-weight-bold" style="border-radius: 20px; background-color: #fee2e2; color: #b91c1c !important; border: 1px solid #fca5a5;"><i class="fas fa-apple-alt mr-1"></i> MBG FORMAL</span>';
                            } elseif ($model->kategori == 'Makan') {
                                return '<span class="badge badge-warning px-3 py-2 shadow-sm font-weight-bold" style="border-radius: 20px; background-color: #fef3c7; color: #92400e !important; border: 1px solid #fde68a;"><i class="fas fa-utensils mr-1"></i> MAKAN</span>';
                            } elseif ($model->kategori == 'Jamaah') {
                                return '<span class="badge badge-info px-3 py-2 shadow-sm font-weight-bold" style="border-radius: 20px; background-color: #e0f2fe; color: #0369a1 !important; border: 1px solid #bae6fd;"><i class="fas fa-praying-hands mr-1"></i> JAMAAH</span>';
                            } else {
                                return '<span class="badge badge-success px-3 py-2 shadow-sm font-weight-bold" style="border-radius: 20px;"><i class="fas fa-mosque mr-1"></i> PESANTREN</span>';
                            }
                        }
                    ],
                    // ===================================================================
                    // KOLOM 1: NAMA SESI 
                    // ===================================================================
                    [
                        'attribute' => 'nama_sesi',
                        'label' => 'Nama Sesi & Detail',
                        'format' => 'raw',
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'placeholder' => 'Cari Sesi...'],
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 25%;'],
                        'value' => function($model) {
                            $html = '<h6 class="font-weight-bold text-dark m-0" style="font-size: 15px;">' . Html::encode($model->nama_sesi) . '</h6>';
                            
                            // JIKA INI KBM (Punya Pengampu)
                            if ($model->pengampu_id && $model->pengampu) {
                                $namaGuru = $model->pengampu->guru->nama_lengkap 
                                         ?? $model->pengampu->guru->nama_guru 
                                         ?? $model->pengampu->pegawai->nama_lengkap 
                                         ?? $model->pengampu->user->nama_lengkap  
                                         ?? $model->pengampu->user->nama          
                                         ?? 'Guru tidak diketahui';

                                $namaKelas = $model->pengampu->kelas->nama_kelas 
                                          ?? 'Kelas tidak diketahui';
                                
                                $html .= "<small class='text-muted mt-1 d-block'>
                                            <i class='fas fa-user-tie text-info mr-1'></i> {$namaGuru} &nbsp;|&nbsp; 
                                            <i class='fas fa-door-open text-info mr-1'></i> {$namaKelas}
                                          </small>";
                            } 
                            // JIKA INI SESI MBG FORMAL
                            elseif ($model->kategori == 'MBG') {
                                $namaUnit = $model->unit ? Html::encode($model->unit->nama_unit) : 'Unit Sekolah Formal';
                                $html .= "<small class='text-muted mt-1 d-block'>
                                            <i class='fas fa-school text-danger mr-1'></i> {$namaUnit} &nbsp;|&nbsp; 
                                            <i class='fas fa-users text-danger mr-1'></i> Seluruh Siswa Unit (1x/hari)
                                          </small>";
                            }
                            // JIKA INI SESI MAKAN PONDOK (TERHUBUNG KE MANAJEMEN DAPUR)
                            elseif ($model->kategori == 'Makan' || !empty($model->dapur_id)) {
                                if ($model->dapur) {
                                    $namaDapur = Html::encode($model->dapur->nama_dapur);
                                    $kodeDapur = Html::encode($model->dapur->kode_dapur);
                                    $html .= "<small class='text-dark mt-1 d-block'>
                                                <span class='badge badge-warning text-dark font-weight-bold px-2 py-1'>
                                                    <i class='fas fa-utensils mr-1'></i> {$namaDapur} ({$kodeDapur})
                                                </span>
                                              </small>";
                                } else {
                                    $html .= "<small class='text-danger mt-1 d-block font-weight-bold'>
                                                <i class='fas fa-exclamation-triangle mr-1'></i> Dapur belum dipilih (Edit Sesi)
                                              </small>";
                                }
                            }
                            // JIKA INI RUTINAN ASRAMA / JAMAAH
                            elseif ($model->komplek_target) {
                                $ikon = '<i class="fas fa-map-marker-alt text-danger mr-1"></i>';
                                if ($model->kategori == 'Jamaah') {
                                    $ikon = '<i class="fas fa-praying-hands text-info mr-1"></i>';
                                }

                                $target = Html::encode($model->komplek_target);

                                $html .= "<small class='text-muted mt-1 d-block'>
                                            {$ikon} Target: <span class='font-weight-bold'>{$target}</span>
                                          </small>";
                            }

                            return $html;
                        }
                    ],
                    // ===================================================================
                    // KOLOM 2: WAKTU & JADWAL 
                    // ===================================================================
                    [
                        'label' => 'Waktu & Jadwal',
                        'format' => 'raw',
                        'contentOptions' => ['style' => 'vertical-align: middle; width: 18%;'],
                        'value' => function($model) {
                            $hari = !empty($model->hari_rutinan) ? Html::encode($model->hari_rutinan) : '';
                            $tglStr = '';

                            // DETEKSI MODE AUTOPILOT
                            if (empty($model->tanggal)) {
                                $hariTeks = $hari ? $hari : 'Setiap Hari';
                                $tglStr = "<div class='text-success mb-1 font-weight-bold' style='font-size: 13px;'><i class='fas fa-sync-alt mr-1'></i> {$hariTeks} (Autopilot)</div>";
                            } else {
                                $hariTeks = $hari ? "{$hari}, " : "";
                                $tgl = date('d M Y', strtotime($model->tanggal));
                                $tglStr = "<div class='text-primary mb-1 font-weight-bold' style='font-size: 13px;'><i class='far fa-calendar-alt mr-1'></i> {$hariTeks}{$tgl}</div>";
                            }

                            $jamMulai = $model->waktu_mulai ? Html::encode(substr($model->waktu_mulai, 0, 5)) : '--:--';
                            $jamSelesai = $model->waktu_selesai ? Html::encode(substr($model->waktu_selesai, 0, 5)) : 'Selesai';
                            
                            $jamStr = "<div class='text-muted' style='font-size: 13px;'><i class='far fa-clock mr-1'></i> {$jamMulai} - {$jamSelesai} WIB</div>";

                            return $tglStr . $jamStr;
                        }
                    ],
                    [
                        'attribute' => 'status_aktif',
                        'format' => 'raw',
                        'value' => function($model) {
                            $icon = $model->status_aktif == 1 ? 'fa-satellite-dish text-success' : 'fa-power-off text-danger';
                            $text = $model->status_aktif == 1 ? 'AKTIF' : 'NON-AKTIF';
                            return '<div class="font-weight-bold" style="font-size: 12px;"><i class="fas ' . $icon . ' mr-1"></i> ' . $text . '</div>';
                        },
                        'filter' => [1 => 'Aktif', 0 => 'Non-Aktif'],
                        'filterInputOptions' => ['class' => 'form-control form-control-sm', 'prompt' => 'Semua'],
                        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 10%;'],
                    ],
                    // ===================================================================
                    // KOLOM AKSI & SCANNER 
                    // ===================================================================
                    [
                        'label' => 'Aksi & Scanner',
                        'format' => 'raw',
                        'contentOptions' => ['style' => 'vertical-align: middle; white-space: nowrap; text-align: center; width: 28%;'],
                        'value' => function($model) {
                            // 1. TOMBOL SCAN
                            if ($model->status_aktif == 1) {
                                $btnScan = Html::a('<i class="fas fa-qrcode"></i> BUKA SCANNER', 
                                    ['scan-kelas', 'id' => $model->id], 
                                    ['class' => 'btn btn-warning btn-sm font-weight-bold shadow-sm mr-2 text-dark', 'data-pjax' => 0]
                                );
                            } else {
                                $btnScan = '<button class="btn btn-secondary btn-sm font-weight-bold shadow-sm mr-2" disabled><i class="fas fa-qrcode"></i> SCAN MATI</button>';
                            }
                            
                            // 2. TOMBOL AKSI
                            $btnView = Html::a('<i class="fas fa-eye"></i>', ['view', 'id' => $model->id], ['class' => 'btn btn-outline-info btn-sm mx-1', 'data-pjax' => 0, 'title' => 'Lihat Detail']);
                            $btnEdit = Html::a('<i class="fas fa-pencil-alt"></i>', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-primary btn-sm mx-1', 'data-pjax' => 0, 'title' => 'Edit Sesi']);
                            $btnDelete = Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model->id], [
                                'class' => 'btn btn-outline-danger btn-sm mx-1',
                                'title' => 'Hapus',
                                'data-confirm' => 'Yakin ingin menghapus sesi absensi ini secara permanen?',
                                'data-method' => 'post',
                            ]);

                            return $btnScan . $btnView . $btnEdit . $btnDelete;
                        }
                    ],
                ],
            ]); ?>
        </div>
    </div>

</div>