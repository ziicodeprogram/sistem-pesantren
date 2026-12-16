<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use common\models\Kelas;

/* @var $this yii\web\View */
/* @var $model common\models\Santri */

$this->title = $model->nama_lengkap;
$this->params['breadcrumbs'][] = ['label' => 'Data Santri', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);

// =========================================================
// 1. SENSOR JABATAN AKURAT (SAMA DENGAN DI FORM)
// =========================================================
$user = Yii::$app->user->identity;
$roleUser = $user ? strtolower(trim((string)$user->role)) : '';
$isSuperadmin = ($user && ($user->isSuperAdmin() || $user->role == 1 || in_array($roleUser, ['1', 'admin', 'superadmin'], true)));

$userUnitId = ($user && method_exists($user, 'getMappedUnitId')) ? $user->getMappedUnitId() : (isset($user->unit_id) ? $user->unit_id : null);

if (empty($userUnitId) && strpos($roleUser, 'admin_') === 0) {
    $userUnitId = (int)substr($roleUser, 6);
}

$isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $userUnitId == 3));
$isAdminFormal = (!$isSuperadmin && !$isAdminMadin);

// ========================================================
// DETEKSI PAKET LANGGANAN SAAS (SEKOLAH / PESANTREN / YAYASAN)
// ========================================================
$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);
$showKodeSantri = true;

// ==========================================
// 🌟 KALKULATOR LAMA MONDOK (PHP) 🌟
// ==========================================
$lamaMondok = '<span class="text-muted font-italic">- Belum ada data masuk -</span>';
if (!empty($model->tanggal_masuk)) {
    $tglMasuk = new DateTime($model->tanggal_masuk);
    $sekarang = new DateTime();
    $diff = $tglMasuk->diff($sekarang);
    
    $tahun = $diff->y;
    $bulan = $diff->m;
    $hari  = $diff->d;

    if ($tglMasuk > $sekarang) {
        $lamaMondok = '<span class="text-danger font-weight-bold"><i class="fas fa-exclamation-triangle mr-1"></i> Tanggal masuk tidak valid (Di masa depan)</span>';
    } elseif ($tahun == 0 && $bulan == 0) {
        $lamaMondok = '<span class="badge badge-info px-2 py-1"><i class="fas fa-baby mr-1"></i> Baru Masuk (' . $hari . ' Hari)</span>';
    } else {
        $teks = '';
        if ($tahun > 0) $teks .= $tahun . ' Tahun ';
        if ($bulan > 0) $teks .= $bulan . ' Bulan';
        $lamaMondok = '<span class="badge badge-success px-2 py-1"><i class="fas fa-history mr-1"></i> ' . trim($teks) . '</span>';
    }
}

// =========================================================
// 2. MATRIKS DATA DIPECAH MENJADI 4 TAB
// =========================================================

// --- TAB 1: IDENTITAS PRIBADI (DITAMBAH PRESTASI & PENYAKIT) ---
$attrPribadi = [
    'nis',
    'nisn',
];

if ($showKodeSantri) {
    $attrPribadi[] = [
        'attribute' => 'kode_santri',
        'label' => 'Kode Santri',
        'value' => $model->kode_santri ? '<span class="badge badge-primary px-2 py-1">' . Html::encode($model->kode_santri) . '</span>' : '-',
        'format' => 'raw',
    ];
}

$attrPribadi = array_merge($attrPribadi, [
    [
        'attribute' => 'no_kk',
        'label' => 'No. Kartu Keluarga (KK)',
        'value' => $model->no_kk ?: '-',
    ],
    'nama_lengkap',
    [
        'label' => 'Tempat, Tanggal Lahir',
        'value' => ($model->tempat_lahir ?: '-') . ', ' . ($model->tanggal_lahir ? date('d F Y', strtotime($model->tanggal_lahir)) : '-'),
    ],
    [
        'attribute' => 'jenis_kelamin',
        'value' => $model->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan',
    ],
    
    // 🌟 DATA PRESTASI & KESEHATAN 🌟
    [
        'attribute' => 'kategori_prestasi',
        'label' => 'Kategori Prestasi',
        'value' => $model->kategori_prestasi ?: '-',
    ],
    [
        'attribute' => 'prestasi',
        'label' => 'Nama Prestasi',
        'format' => 'raw',
        'value' => $model->prestasi 
            ? "<span class='text-primary font-weight-bold'><i class='fas fa-trophy mr-1'></i> " . Html::encode($model->prestasi) . "</span>" 
            : "<span class='text-muted'>Tidak Ada Catatan Prestasi</span>",
    ],
    [
        'attribute' => 'riwayat_penyakit',
        'label' => 'Riwayat Kesehatan',
        'format' => 'raw',
        'value' => $model->riwayat_penyakit 
            ? (in_array(strtolower(trim($model->riwayat_penyakit)), ['tidak ada', '-', 'sehat', 'aman', 'tidak']) 
                ? "<span class='badge badge-success px-2 py-1'><i class='fas fa-heartbeat mr-1'></i> Sehat / Tidak Ada</span>" 
                : "<span class='badge badge-danger px-2 py-1' style='font-size:14px;'><i class='fas fa-notes-medical mr-1'></i> " . Html::encode($model->riwayat_penyakit) . "</span>")
            : "<span class='text-muted'>Belum diisi</span>",
    ],
    
    [
        'label' => 'Status Anak',
        'value' => 'Anak ke-' . ($model->anak_ke ?: '-') . ' dari ' . ($model->jumlah_saudara ?: '-') . ' bersaudara',
    ],
    // 🌟 STATUS SANTRI DIUPDATE BIAR SUPPORT ALUMNI 🌟
    [
        'attribute' => 'status_santri',
        'label' => 'Status Jabatan',
        'format' => 'raw',
        'value' => function($model) {
            if ($model->status_santri == 'Pengurus') return '<span class="badge badge-warning px-2 py-1 text-dark"><i class="fas fa-user-tie"></i> Pengurus</span>';
            if ($model->status_santri == 'Alumni') return '<span class="badge badge-secondary px-2 py-1"><i class="fas fa-user-graduate"></i> Alumni</span>';
            return '<span class="badge badge-info px-2 py-1"><i class="fas fa-user"></i> '. Html::encode($model->status_santri ?: 'Santri Biasa') .'</span>';
        }
    ],
    [
        'attribute' => 'is_tahfidz',
        'label' => 'Program Tahfidz',
        'format' => 'raw',
        'value' => $model->is_tahfidz ? '<span class="text-success font-weight-bold"><i class="fas fa-check"></i> Ya, Program Tahfidz</span>' : 'Bukan Tahfidz',
    ],
]);

if ($isSekolahOnly) {
    $attrPribadi[] = [
        'attribute' => 'status_mukim',
        'label' => 'Status Domisili',
        'format' => 'raw',
        'value' => '<span class="badge badge-primary px-2 py-1"><i class="fas fa-walking"></i> Laju (Siswa Sekolah)</span>',
    ];
} elseif ($isPesantrenOnly) {
    $attrPribadi[] = [
        'attribute' => 'status_mukim',
        'label' => 'Domisili Asrama',
        'format' => 'raw',
        'value' => '<span class="badge badge-success px-2 py-1"><i class="fas fa-building"></i> Mukim (Santri Berasrama)</span>',
    ];
    $attrPribadi[] = [
        'attribute' => 'kamar',
        'label' => 'Ruang / Kamar',
        'format' => 'raw',
        'value' => function($model) {
            $nama = $model->kamar;
            if ($model->kamarRel) {
                $nama = $model->kamarRel->nama_kamar;
                if (!empty($model->kamarRel->gedung_komplek)) {
                    $nama .= ' (' . $model->kamarRel->gedung_komplek . ')';
                }
            }
            return !empty($nama) ? '<span class="font-weight-bold text-dark"><i class="fas fa-bed text-info mr-1"></i> ' . Html::encode($nama) . '</span>' : '<span class="text-muted font-italic">-</span>';
        }
    ];
    $attrPribadi[] = [
        'attribute' => 'komplek',
        'format' => 'raw',
        'value' => $model->komplek ? '<span class="badge badge-primary px-2 py-1"><i class="fas fa-map-marker-alt mr-1"></i> Komplek ' . Html::encode($model->komplek) . '</span>' : '<span class="text-muted">Belum Diset</span>',
    ];
} else {
    // Paket Yayasan: Tampilkan status mukim vs laju, dan kamar jika mukim
    $attrPribadi[] = [
        'attribute' => 'status_mukim',
        'label' => 'Domisili / Asrama',
        'format' => 'raw',
        'value' => function($model) {
            if ($model->status_mukim === 'Non-Mukim') {
                return '<span class="badge badge-warning text-dark px-2 py-1"><i class="fas fa-home"></i> Laju (Non-Mukim)</span>';
            }
            return '<span class="badge badge-success px-2 py-1"><i class="fas fa-building"></i> Mukim (Di Asrama)</span>';
        }
    ];
    if ($model->status_mukim !== 'Non-Mukim') {
        $attrPribadi[] = [
            'attribute' => 'kamar',
            'label' => 'Ruang / Kamar',
            'format' => 'raw',
            'value' => function($model) {
                $nama = $model->kamar;
                if ($model->kamarRel) {
                    $nama = $model->kamarRel->nama_kamar;
                    if (!empty($model->kamarRel->gedung_komplek)) {
                        $nama .= ' (' . $model->kamarRel->gedung_komplek . ')';
                    }
                }
                return !empty($nama) ? '<span class="font-weight-bold text-dark"><i class="fas fa-bed text-info mr-1"></i> ' . Html::encode($nama) . '</span>' : '<span class="text-muted font-italic">-</span>';
            }
        ];
        $attrPribadi[] = [
            'attribute' => 'komplek',
            'label' => 'Komplek',
            'format' => 'raw',
            'value' => $model->komplek ? '<span class="badge badge-primary px-2 py-1"><i class="fas fa-map-marker-alt mr-1"></i> Komplek ' . Html::encode($model->komplek) . '</span>' : '<span class="text-muted">Belum Diset</span>',
        ];
    }
}


// --- TAB 2: ALAMAT & DOMISILI ---
$attrAlamat = [
    [
        'attribute' => 'status_tinggal',
        'label' => 'Tempat Tinggal Asal',
        'value' => $model->status_tinggal ?: '-',
    ],
    [
        'attribute' => 'dusun',
        'label' => 'Jalan / Dusun',
        'value' => $model->dusun ?: '-',
    ],
    [
        'label' => 'RT / RW',
        'value' => ($model->rt ?: '-') . ' / ' . ($model->rw ?: '-'),
    ],
    [
        'attribute' => 'desa_kelurahan',
        'label' => 'Desa / Kelurahan',
        'value' => $model->desa_kelurahan ?: '-',
    ],
    'kecamatan',
    [
        'attribute' => 'kota_kabupaten',
        'label' => 'Kota / Kabupaten',
    ],
    'provinsi',
    'kode_pos',
    [
        'attribute' => 'alamat_lengkap',
        'format' => 'ntext',
    ],
];

// --- TAB 3: DATA ORANG TUA ---
$attrOrtu = [
    // BLOK AYAH
    [
        'label' => 'NAMA AYAH',
        'value' => $model->nama_ayah ?: '-',
        'contentOptions' => ['class' => 'font-weight-bold text-info', 'style' => 'font-size: 16px;'],
    ],
    [
        'attribute' => 'ayah_nik',
        'label' => 'NIK Ayah',
        'value' => $model->ayah_nik ?: '-',
    ],
    [
        'attribute' => 'ayah_status_hidup',
        'label' => 'Status Ayah',
        'value' => $model->ayah_status_hidup ?: '-',
    ],
    [
        'label' => 'TTL Ayah',
        'value' => ($model->ayah_tempat_lahir ?: '-') . ', ' . ($model->ayah_tanggal_lahir ? date('d M Y', strtotime($model->ayah_tanggal_lahir)) : '-'),
    ],
    [
        'attribute' => 'ayah_pendidikan',
        'label' => 'Pendidikan Ayah',
        'value' => $model->ayah_pendidikan ?: '-',
    ],
    [
        'attribute' => 'ayah_pekerjaan',
        'label' => 'Pekerjaan Ayah',
        'value' => $model->ayah_pekerjaan ?: '-',
    ],
    [
        'attribute' => 'ayah_penghasilan',
        'label' => 'Penghasilan Ayah',
        'value' => $model->ayah_penghasilan ?: '-',
    ],
    [
        'attribute' => 'no_telepon_wali',
        'label' => 'No. Telepon / WA Ayah (Wali)',
        'format' => 'raw',
        'value' => $model->no_telepon_wali ? '<i class="fab fa-whatsapp text-success mr-1"></i> ' . Html::encode($model->no_telepon_wali) : '-',
    ],
    
    // BLOK IBU
    [
        'label' => 'NAMA IBU',
        'value' => $model->nama_ibu ?: '-',
        'contentOptions' => ['class' => 'font-weight-bold text-danger mt-3', 'style' => 'font-size: 16px; border-top: 2px solid #eee;'],
        'captionOptions' => ['style' => 'border-top: 2px solid #eee;'],
    ],
    [
        'attribute' => 'ibu_nik',
        'label' => 'NIK Ibu',
        'value' => $model->ibu_nik ?: '-',
    ],
    [
        'attribute' => 'ibu_status_hidup',
        'label' => 'Status Ibu',
        'value' => $model->ibu_status_hidup ?: '-',
    ],
    [
        'label' => 'TTL Ibu',
        'value' => ($model->ibu_tempat_lahir ?: '-') . ', ' . ($model->ibu_tanggal_lahir ? date('d M Y', strtotime($model->ibu_tanggal_lahir)) : '-'),
    ],
    [
        'attribute' => 'ibu_pendidikan',
        'label' => 'Pendidikan Ibu',
        'value' => $model->ibu_pendidikan ?: '-',
    ],
    [
        'attribute' => 'ibu_pekerjaan',
        'label' => 'Pekerjaan Ibu',
        'value' => $model->ibu_pekerjaan ?: '-',
    ],
    [
        'attribute' => 'ibu_penghasilan',
        'label' => 'Penghasilan Ibu',
        'value' => $model->ibu_penghasilan ?: '-',
    ],
    [
        'attribute' => 'ibu_no_telepon',
        'label' => 'No. Telepon / WA Ibu',
        'format' => 'raw',
        'value' => $model->ibu_no_telepon ? '<i class="fab fa-whatsapp text-success mr-1"></i> ' . Html::encode($model->ibu_no_telepon) : '-',
    ],
];

// --- TAB 4: AKADEMIK & SISTEM ---
$attrAkademik = [
    [
        'attribute' => 'asal_sekolah',
        'value' => $model->asal_sekolah ?: '-',
    ],
    [
        'attribute' => 'alamat_asal_sekolah',
        'format' => 'ntext',
        'value' => $model->alamat_asal_sekolah ?: '-',
    ],
];

// 🌟 SUNTIK TANGGAL MASUK PONDOK & LAMA MONDOK 🌟
$isPengasuh = ($roleUser === 'pengasuh');
if (!$isSekolahOnly && ($isSuperadmin || $isPengasuh || $isAdminMadin)) {
    $attrAkademik[] = [
        'attribute' => 'tanggal_masuk',
        'label' => 'Tgl Masuk Pondok / Pesantren',
        'value' => $model->tanggal_masuk ? date('d M Y', strtotime($model->tanggal_masuk)) : '-',
    ];
    $attrAkademik[] = [
        'label' => 'Lama Mondok',
        'format' => 'raw',
        'value' => $lamaMondok,
    ];
}

if (!$isPesantrenOnly) {
    $attrAkademik[] = [
        'label' => 'Unit Sekolah Formal',
        'format' => 'raw',
        'value' => ($model->unit_id && $model->unit)
            ? '<span class="font-weight-bold text-dark">' . Html::encode($model->unit->nama_unit) . '</span>' 
            : '<span class="text-info font-weight-bold"><i class="fas fa-mosque"></i> HANYA MONDOK (Non-Formal)</span>',
    ];

    $attrAkademik[] = [
        'attribute' => 'tahun_masuk_sekolah',
        'label' => 'Tahun Masuk Sekolah',
        'format' => 'raw',
        'value' => $model->tahun_masuk_sekolah
            ? '<span class="badge badge-primary px-2 py-1"><i class="fas fa-calendar-check mr-1"></i> Angkatan ' . Html::encode((string)$model->tahun_masuk_sekolah) . '</span>'
            : '<span class="text-muted font-italic">Belum diisi</span>',
    ];

    $attrAkademik[] = [
        'label' => 'Kelas Sekolah Formal',
        'format' => 'raw',
        'value' => ($model->kelas_id && $model->kelas)
            ? Html::encode($model->kelas->nama_kelas) 
            : '<span class="text-muted font-italic">Tidak Ada Kelas</span>',
    ];
}

if (!$isSekolahOnly) {
    $attrAkademik[] = [
        'label' => 'Kelas Madrasah Diniyah',
        'format' => 'raw',
        'value' => function($model) {
            if ($model->kelas_madin_id) {
                $kelasMadin = $model->kelasMadin ?: Kelas::findOne($model->kelas_madin_id);
                return $kelasMadin ? '<span class="font-weight-bold text-success"><i class="fas fa-moon mr-1"></i> ' . Html::encode($kelasMadin->nama_kelas) . '</span>' : '-';
            }
            return '<span class="text-warning font-weight-bold">Belum Mengambil Kelas Madin</span>';
        }
    ];
}

$attrAkademik[] = [
    'attribute' => 'barcode',
    'value' => $model->barcode ?: 'Belum diset',
];
$attrAkademik[] = [
    'attribute' => 'status_aktif',
    'format' => 'raw',
    'value' => $model->status_aktif == 1 
        ? '<span class="badge badge-success px-3 py-2">Aktif</span>' 
        : '<span class="badge badge-danger px-3 py-2">Non-Aktif / Lulus / Keluar</span>',
];
// =========================================================
?>

<div class="santri-view">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-user-circle text-primary mr-2"></i> Rincian Data Profil
        </h3>
        <div>
<?php
    // 1. Deteksi siapa yang login
    $role = Yii::$app->user->identity->role ?? '';
    
    // 2. Tentukan arah pulangnya
    $urlKembali = ($role === 'guru') ? ['/sesi-absensi/portal-guru'] : ['index'];
?>

            <?= Html::a('<i class="fas fa-arrow-left"></i> Kembali', $urlKembali, ['class' => 'btn btn-light border btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-edit"></i> Lengkapi / Ubah', ['update', 'id' => $model->id], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm px-3']) ?>
            <button class="btn btn-warning font-weight-bold text-dark shadow-sm btn-sm" data-bs-toggle="modal" data-bs-target="#modalGantiPin">
            <i class="fas fa-key mr-1"></i> Ganti PIN Kasir
            </button>
        </div>
    </div>

    <div class="row">
        <!-- FOTO & INFO SINGKAT (KIRI) -->
        <div class="col-md-4 text-center mb-3">
            <div class="card card-outline card-primary shadow-sm py-4 h-100">
                <div class="card-body d-flex flex-column align-items-center">
                    <?php if ($model->foto): ?>
                        <?= Html::img('@web/uploads/santri/' . $model->foto, ['class' => 'img-thumbnail shadow-sm mb-3', 'style' => 'width: 200px; height: 260px; object-fit: cover; border-radius: 6px;']) ?>
                    <?php else: ?>
                        <div class="border d-flex align-items-center justify-content-center mx-auto bg-light shadow-sm mb-3" style="width: 200px; height: 260px; border-radius: 6px;">
                            <i class="fas fa-user-graduate text-muted" style="font-size: 70px;"></i>
                        </div>
                    <?php endif; ?>
                    <h5 class="font-weight-bold text-dark m-0"><?= Html::encode($model->nama_lengkap) ?></h5>
                    <p class="text-muted small mb-0 mt-1">NIS: <?= Html::encode($model->nis) ?> | NISN: <?= Html::encode($model->nisn ?: '-') ?></p>
                    
                    <!-- 🌟 RENTETAN BADGE STATUS YANG BARU 🌟 -->
                    <div class="mt-4 w-100 px-4">
                        <?php if($model->status_aktif == 1): ?>
                            <div class="badge badge-success py-2 px-3 w-100 mb-2 rounded-pill shadow-sm" style="font-size: 13px;"><i class="fas fa-check-circle mr-1"></i> Santri Aktif</div>
                        <?php else: ?>
                            <div class="badge badge-danger py-2 px-3 w-100 mb-2 rounded-pill shadow-sm" style="font-size: 13px;"><i class="fas fa-times-circle mr-1"></i> Tidak Aktif / Keluar</div>
                        <?php endif; ?>

                        <?php 
                            $badgeColor = 'badge-primary';
                            if ($model->status_santri == 'Pengurus') $badgeColor = 'badge-warning text-dark';
                            if ($model->status_santri == 'Alumni') $badgeColor = 'badge-secondary';
                            $statusText = $model->status_santri ?: 'Santri Biasa';
                        ?>
                        <div class="badge <?= $badgeColor ?> py-2 px-3 w-100 mb-2 rounded-pill shadow-sm" style="font-size: 13px;"><i class="fas fa-user-tag mr-1"></i> <?= $statusText ?></div>
                        
                        <?php if($model->kode_santri): ?>
                            <div class="badge badge-primary py-2 px-3 w-100 mb-2 rounded-pill shadow-sm" style="font-size: 13px;"><i class="fas fa-qrcode mr-1"></i> Kode Santri: <?= Html::encode($model->kode_santri) ?></div>
                        <?php endif; ?>

                        <?php if($model->komplek): ?>
                            <div class="badge badge-info py-2 px-3 w-100 mb-2 rounded-pill shadow-sm" style="font-size: 13px;"><i class="fas fa-building mr-1"></i> Komplek <?= Html::encode($model->komplek) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABEL RINCIAN DATA BERBASIS TAB (KANAN) -->
        <div class="col-md-8">
            <div class="card card-primary card-outline card-outline-tabs shadow-sm h-100">
                <div class="card-header p-0 border-bottom-0">
                    <ul class="nav nav-tabs" id="custom-tabs-santri" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-pribadi-link" data-toggle="pill" href="#tab-pribadi" role="tab"><i class="fas fa-id-card mr-1 text-primary"></i> Data Pribadi</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-alamat-link" data-toggle="pill" href="#tab-alamat" role="tab"><i class="fas fa-map-marked-alt mr-1 text-success"></i> Alamat</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-ortu-link" data-toggle="pill" href="#tab-ortu" role="tab"><i class="fas fa-user-friends mr-1 text-warning"></i> Orang Tua</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-akademik-link" data-toggle="pill" href="#tab-akademik" role="tab"><i class="fas fa-graduation-cap mr-1 text-info"></i> Akademik</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-berkas-link" data-toggle="pill" href="#tab-berkas" role="tab"><i class="fas fa-folder-open mr-1 text-danger"></i> Dokumen & Berkas</a>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div class="tab-content" id="custom-tabs-santriContent">
                        
                        <!-- TAB 1: PRIBADI -->
                        <div class="tab-pane fade show active" id="tab-pribadi" role="tabpanel">
                            <?= DetailView::widget([
                                'model' => $model,
                                'options' => ['class' => 'table table-striped table-hover detail-view m-0'],
                                'attributes' => $attrPribadi, 
                            ]) ?>
                        </div>

                        <!-- TAB 2: ALAMAT -->
                        <div class="tab-pane fade" id="tab-alamat" role="tabpanel">
                            <?= DetailView::widget([
                                'model' => $model,
                                'options' => ['class' => 'table table-striped table-hover detail-view m-0'],
                                'attributes' => $attrAlamat, 
                            ]) ?>
                        </div>

                        <!-- TAB 3: ORANG TUA -->
                        <div class="tab-pane fade" id="tab-ortu" role="tabpanel">
                            <?= DetailView::widget([
                                'model' => $model,
                                'options' => ['class' => 'table table-striped table-hover detail-view m-0'],
                                'attributes' => $attrOrtu, 
                            ]) ?>
                        </div>

                       <!-- TAB 4: AKADEMIK -->
                        <div class="tab-pane fade" id="tab-akademik" role="tabpanel">
                            <?= DetailView::widget([
                                'model' => $model,
                                'options' => ['class' => 'table table-striped table-hover detail-view m-0'],
                                'attributes' => isset($model->tingkatan_quran) ? array_merge($attrAkademik, ['tingkatan_quran']) : $attrAkademik,
                            ]) ?>
                        </div>

                        <!-- 🌟 TAB 5: DOKUMEN & BERKAS PERSYARATAN 🌟 -->
                        <div class="tab-pane fade p-3" id="tab-berkas" role="tabpanel">
                            <?php 
                                $kelengkapan = $model->hitungKelengkapanBerkas();
                                $daftarBerkas = $model->getDaftarBerkas();
                            ?>
                            
                            <!-- Header Ringkasan Kelengkapan -->
                            <div class="p-3 mb-3 bg-light rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <h6 class="font-weight-bold text-dark m-0">
                                        <i class="fas fa-folder-open text-warning mr-1"></i> Berkas & Dokumen Santri
                                    </h6>
                                    <small class="text-muted">Kelengkapan 5 dokumen persyaratan calon / santri resmi</small>
                                </div>
                                <div class="text-right">
                                    <span class="badge <?= $kelengkapan['lengkap'] ? 'badge-success' : 'badge-warning text-dark' ?> px-3 py-2 font-weight-bold" style="font-size: 13px;">
                                        <i class="fas <?= $kelengkapan['lengkap'] ? 'fa-check-circle' : 'fa-clock' ?> mr-1"></i>
                                        Progress: <?= $kelengkapan['terisi'] ?> / <?= $kelengkapan['total'] ?> Berkas (<?= $kelengkapan['persen'] ?>%)
                                    </span>
                                </div>
                            </div>

                            <div class="row">
                                <?php foreach ($daftarBerkas as $kode => $b): 
                                    $adaFile = !empty($b['file']);
                                    $filePath = $adaFile ? $model->getBerkasPath($kode) : null;
                                    $fileExt = $adaFile ? strtolower(pathinfo($b['file'], PATHINFO_EXTENSION)) : '';
                                    $isImg = in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp']);
                                ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="p-3 rounded border <?= $adaFile ? 'border-success bg-white shadow-sm' : 'border-light bg-light' ?> h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="font-weight-bold text-dark" style="font-size: 13.5px;">
                                                        <i class="fas <?= $b['icon'] ?> <?= $b['color'] ?> mr-1"></i> <?= $b['judul'] ?>
                                                    </span>
                                                    <span class="badge <?= $adaFile ? 'badge-success' : 'badge-secondary' ?>" style="font-size: 10.5px;">
                                                        <?= $adaFile ? 'Tersedia' : 'Belum Diunggah' ?>
                                                    </span>
                                                </div>
                                                <small class="text-muted d-block mb-3" style="font-size: 12px;"><?= $b['ket'] ?></small>
                                            </div>

                                            <div>
                                                <?php if ($adaFile): ?>
                                                    <div class="p-2 rounded bg-light border d-flex align-items-center justify-content-between">
                                                        <div class="d-flex align-items-center text-truncate mr-2">
                                                            <?php if ($isImg): ?>
                                                                <i class="fas fa-file-image text-success mr-2" style="font-size: 18px;"></i>
                                                            <?php else: ?>
                                                                <i class="fas fa-file-pdf text-danger mr-2" style="font-size: 18px;"></i>
                                                            <?php endif; ?>
                                                            <small class="text-dark font-weight-bold text-truncate" style="font-size: 12px;">
                                                                <?= Html::encode($b['file']) ?>
                                                            </small>
                                                        </div>
                                                        <?= Html::a('<i class="fas fa-eye mr-1"></i> Buka / Unduh', ['download-berkas', 'id' => $model->id, 'jenis' => $kode], [
                                                            'class' => 'btn btn-xs btn-outline-success font-weight-bold px-2 py-1',
                                                            'target' => '_blank',
                                                            'style' => 'font-size: 11.5px;'
                                                        ]) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="p-2 rounded border border-dashed text-center text-muted" style="font-size: 12px; background-color: #fff;">
                                                        <i class="fas fa-exclamation-circle text-warning mr-1"></i> Dokumen belum diunggah
                                                        <div class="mt-1">
                                                            <?= Html::a('<i class="fas fa-upload mr-1"></i> Upload Sekarang', ['update', 'id' => $model->id], ['class' => 'btn btn-xs btn-outline-primary']) ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalGantiPin" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-warning" style="border-radius: 16px 16px 0 0;">
                <h5 class="modal-title font-weight-bold text-dark"><i class="fas fa-unlock-alt mr-2"></i> Ganti PIN Transaksi</h5>
                <button type="button" class="close text-dark" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            
            <?= Html::beginForm(['ubah-pin', 'id' => $model->id], 'post') ?>
            <div class="modal-body p-4">
                
                <div class="alert alert-info small font-weight-bold border-0 text-dark">
                    <i class="fas fa-info-circle mr-1"></i> PIN 6 digit digunakan untuk validasi transaksi mesin kasir kantin dan Bank Mini. Masukkan PIN baru di bawah ini untuk mengatur ulang PIN santri.
                </div>

                <div class="form-group mb-4">
                    <label class="font-weight-bold text-secondary">Masukkan PIN Baru (6 Digit Angka):</label>
                    <input type="password" name="pin_baru" class="form-control form-control-lg text-center font-weight-bold" 
                           maxlength="6" pattern="\d{6}" placeholder="• • • • • •" required autocomplete="off" style="font-size: 1.5rem; letter-spacing: 5px;">
                </div>

                <div class="form-group mb-4">
                    <label class="font-weight-bold text-secondary">Ulangi PIN Baru:</label>
                    <input type="password" name="konfirmasi_pin" class="form-control form-control-lg text-center font-weight-bold" 
                           maxlength="6" pattern="\d{6}" placeholder="• • • • • •" required autocomplete="off" style="font-size: 1.5rem; letter-spacing: 5px;">
                </div>

                <button type="submit" class="btn btn-warning btn-block btn-lg font-weight-bold rounded-pill shadow-sm text-dark">
                    <i class="fas fa-save mr-1"></i> SIMPAN PIN BARU
                </button>
                
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>
</div>

<style>
    .detail-view th {
        width: 35%;
        font-weight: 600;
        color: #495057;
        background-color: #f8f9fa;
        padding-left: 20px !important;
        vertical-align: middle;
    }
    .detail-view td {
        color: #212529;
        padding-left: 20px !important;
        vertical-align: middle;
    }
    .nav-tabs .nav-link { color: #6c757d; }
    .nav-tabs .nav-link.active { color: #343a40 !important; border-top-color: transparent !important; }
</style>