<?php

use common\models\Santri;
use common\models\Kelas;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;

$this->title = 'Data Santri';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================
// 1. SENSOR DETEKSI JABATAN 
// =========================================================
$user = Yii::$app->user->identity;
$roleUser = $user ? strtolower(trim((string)$user->role)) : '';
$isSuperadmin = ($user && ($user->isSuperAdmin() || $user->role == 1 || in_array($roleUser, ['1', 'admin', 'superadmin'], true)));
$userUnitId = ($user && method_exists($user, 'getMappedUnitId')) ? $user->getMappedUnitId() : ($user->unit_id ?? null);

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
$showAsramaCard = $tenantManager ? $tenantManager->hasCustomFeature('show_asrama_global_card', true) : true;
$komplekOptions = Santri::getKomplekOptions();
$kodeSantriOptions = Santri::getKodeSantriOptions();

// =========================================================
// 3. MESIN STATISTIK KARTU (OTOMATIS TERFILTER PER UNIT)
// =========================================================
$baseQuery = clone $dataProvider->query;

$totalSantri = (clone $baseQuery)->count();
$totalPutra  = (clone $baseQuery)->andWhere(['jenis_kelamin' => 'L'])->count();
$totalPutri  = (clone $baseQuery)->andWhere(['jenis_kelamin' => 'P'])->count();

// Hitung Statistik Santri Mukim (Berasrama) & Non-Mukim
$totalMukim = (clone $baseQuery)->andWhere(['status_mukim' => 'Mukim'])->count();
$totalLaju  = (clone $baseQuery)->andWhere(['status_mukim' => 'Non-Mukim'])->count();
$mukimPutra = (clone $baseQuery)->andWhere(['status_mukim' => 'Mukim', 'jenis_kelamin' => 'L'])->count();
$mukimPutri = (clone $baseQuery)->andWhere(['status_mukim' => 'Mukim', 'jenis_kelamin' => 'P'])->count();
$totalPenghuni = $totalMukim;


// 🌟 STATISTIK BARU: KESEHATAN & PRESTASI 🌟
$totalPrestasi = (clone $baseQuery)->andWhere(['IS NOT', 'prestasi', new \yii\db\Expression('NULL')])
    ->andWhere(['!=', 'prestasi', ''])
    ->andWhere(['!=', 'prestasi', '-'])
    ->count();

$totalSakit = (clone $baseQuery)->andWhere(['IS NOT', 'riwayat_penyakit', new \yii\db\Expression('NULL')])
    ->andWhere(['!=', 'riwayat_penyakit', ''])
    ->andWhere(['not in', 'LOWER(riwayat_penyakit)', ['tidak ada', '-', 'sehat', 'aman', 'tidak', 'aman terkendali']])
    ->count();

// 🌟 STATISTIK KOMPLEK & KODE SANTRI (TERFILTER OTOMATIS PER UNIT) 🌟
$komplekMahmudah    = (clone $baseQuery)->andWhere(['ilike', 'komplek', 'Mahmudah'])->count();
$komplekRohmatullah = (clone $baseQuery)->andWhere(['ilike', 'komplek', 'Rohmatullah'])->count();
$komplekAbdan       = (clone $baseQuery)->andWhere(['ilike', 'komplek', 'Abdan'])->count();

$kodeCA = (clone $baseQuery)->andWhere(['kode_santri' => 'CA'])->count();
$kodeCB = (clone $baseQuery)->andWhere(['kode_santri' => 'CB'])->count();
$kodeA  = (clone $baseQuery)->andWhere(['kode_santri' => 'A'])->count();
$kodeB  = (clone $baseQuery)->andWhere(['kode_santri' => 'B'])->count();

// Khusus Superadmin & Madin
if ($isSuperadmin || $isAdminMadin) {
    $totalTahfidz     = (clone $baseQuery)->andWhere(['is_tahfidz' => 1])->count();
    $totalPengurus    = (clone $baseQuery)->andWhere(['status_santri' => 'Pengurus'])->count();
    $totalAlumni      = (clone $baseQuery)->andWhere(['ilike', 'status_santri', 'Alumni'])->count();
    $totalSantriBiasa = (clone $baseQuery)->andWhere(['or', ['status_santri' => 'Santri'], ['status_santri' => null], ['status_santri' => '']])->count();
}

$judulPopulasi = $isSekolahOnly ? 'Total Siswa Terdaftar' : ($isSuperadmin ? 'Total Populasi Pesantren' : 'Populasi Santri (Unit Anda)');
$judulAsrama   = $isSuperadmin ? 'Penempatan Asrama Global' : 'Penempatan Asrama (Unit Anda)';

// Rincian Per Unit (Khusus Superadmin)
$unitStatsHTML = '';
if ($isSuperadmin) {
    $units = \common\models\UnitPendidikan::find()->where(['!=', 'id', 3])->all();
    foreach ($units as $u) {
        $tU = (clone $baseQuery)->andWhere(['unit_id' => $u->id])->count();
        $lU = (clone $baseQuery)->andWhere(['unit_id' => $u->id, 'jenis_kelamin' => 'L'])->count();
        $pU = (clone $baseQuery)->andWhere(['unit_id' => $u->id, 'jenis_kelamin' => 'P'])->count();
        
        if ($tU > 0) {
            $unitStatsHTML .= "
            <div class='col-12 col-sm-6 col-md-4 col-lg-3'>
                <div class='info-box mb-4 shadow-sm hover-card' style='border-radius: 12px; border: 1px solid #e9ecef; background: #fff;'>
                    <span class='info-box-icon bg-warning elevation-1' style='border-radius: 12px;'><i class='fas fa-school text-white'></i></span>
                    <div class='info-box-content'>
                        <span class='info-box-text font-weight-bold text-uppercase text-muted' style='font-size: 11px; letter-spacing: 0.5px;'>{$u->nama_unit}</span>
                        <span class='info-box-number text-dark' style='font-size: 1.8rem; line-height: 1.1; margin-top: 5px;'>{$tU} <small style='font-size: 12px; font-weight: normal; color: #6c757d;'>Santri</small></span>
                        <div class='mt-2 pt-2 border-top' style='font-size: 13px;'>
                            <span class='text-info font-weight-bold'><i class='fas fa-male'></i> {$lU}</span> <span class='text-muted'>Putra</span>
                            <span class='mx-1 text-muted'>|</span>
                            <span class='text-danger font-weight-bold'><i class='fas fa-female'></i> {$pU}</span> <span class='text-muted'>Putri</span>
                        </div>
                    </div>
                </div>
            </div>";
        }
    }
    
    $tM = (clone $baseQuery)->andWhere(['unit_id' => null])->count();
    $lM = (clone $baseQuery)->andWhere(['unit_id' => null, 'jenis_kelamin' => 'L'])->count();
    $pM = (clone $baseQuery)->andWhere(['unit_id' => null, 'jenis_kelamin' => 'P'])->count();
    
    if ($tM > 0) {
        $unitStatsHTML .= "
        <div class='col-12 col-sm-6 col-md-4 col-lg-3'>
            <div class='info-box mb-4 shadow-sm hover-card' style='border-radius: 12px; border: 1px solid #e9ecef; background: #fff;'>
                <span class='info-box-icon bg-success elevation-1' style='border-radius: 12px;'><i class='fas fa-mosque'></i></span>
                <div class='info-box-content'>
                    <span class='info-box-text font-weight-bold text-uppercase text-muted' style='font-size: 11px; letter-spacing: 0.5px;'>Hanya Mondok</span>
                    <span class='info-box-number text-dark' style='font-size: 1.8rem; line-height: 1.1; margin-top: 5px;'>{$tM} <small style='font-size: 12px; font-weight: normal; color: #6c757d;'>Santri</small></span>
                    <div class='mt-2 pt-2 border-top' style='font-size: 13px;'>
                        <span class='text-info font-weight-bold'><i class='fas fa-male'></i> {$lM}</span> <span class='text-muted'>Putra</span>
                        <span class='mx-1 text-muted'>|</span>
                        <span class='text-danger font-weight-bold'><i class='fas fa-female'></i> {$pM}</span> <span class='text-muted'>Putri</span>
                    </div>
                </div>
            </div>
        </div>";
    }
}

// =========================================================
// 4. PERAKITAN KOLOM TABEL
// =========================================================
$gridColumns = [
    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 5%;']],

    [
        'label' => 'Foto',
        'format' => 'raw',
        'value' => function ($model) {
            if ($model->foto) {
                return Html::img('@web/uploads/santri/' . $model->foto, ['class' => 'img-circle elevation-1', 'style' => 'width: 45px; height: 45px; object-fit: cover; border: 2px solid #fff;']);
            }
            return '<img src="https://ui-avatars.com/api/?name='.urlencode($model->nama_lengkap).'&background=random" class="img-circle elevation-1" style="width: 45px; height: 45px; border: 2px solid #fff;">';
        },
        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 6%;'],
    ],
    [
        'attribute' => 'nis',
        'label' => 'NIS',
        'contentOptions' => ['style' => 'vertical-align: middle; font-weight: bold; width: 10%;'],
    ],
    [
        'attribute' => 'nama_lengkap',
        'label' => 'Nama Lengkap',
        'format' => 'raw',
        'value' => function ($model) {
            return '<span class="text-primary font-weight-bold" style="font-size: 1.05rem;">' . Html::encode($model->nama_lengkap) . '</span>';
        },
        'contentOptions' => ['style' => 'vertical-align: middle; width: 16%;'],
    ],
    
    // 🌟 KOLOM PRESTASI (BISA DI-SEARCH) 🌟
    [
        'attribute' => 'prestasi',
        'label' => 'Prestasi',
        'format' => 'raw',
        'value' => function ($model) {
            return $model->prestasi 
                ? '<span class="font-weight-bold text-dark"><i class="fas fa-trophy mr-1 text-warning"></i> ' . Html::encode($model->prestasi) . '</span>' 
                : '<span class="text-muted font-italic">-</span>';
        },
        'contentOptions' => ['style' => 'vertical-align: middle; width: 14%;'],
    ],

    // 🌟 KOLOM RIWAYAT PENYAKIT (BISA DI-SEARCH) 🌟
    [
        'attribute' => 'riwayat_penyakit',
        'label' => 'Kesehatan',
        'format' => 'raw',
        'value' => function ($model) {
            $penyakit = strtolower(trim((string)$model->riwayat_penyakit));
            if (empty($penyakit) || in_array($penyakit, ['tidak ada', '-', 'sehat', 'aman', 'tidak'])) {
                return '<span class="badge badge-success px-2 py-1 shadow-sm"><i class="fas fa-check"></i> Aman</span>';
            }
            return '<span class="badge badge-danger px-2 py-1 shadow-sm"><i class="fas fa-notes-medical"></i> ' . Html::encode($model->riwayat_penyakit) . '</span>';
        },
        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 12%;'],
    ],
];

if ($isYayasan) {
    // Paket Yayasan: Tampilkan kolom domisili dengan filter Mukim & Laju
    $gridColumns[] = [
        'attribute' => 'status_mukim',
        'label' => 'Domisili',
        'format' => 'raw',
        'value' => function ($model) {
            if ($model->status_mukim === 'Non-Mukim') {
                return '<span class="badge badge-warning text-dark px-3 py-2 shadow-sm" style="border-radius: 20px;"><i class="fas fa-home mr-1"></i> Laju (Non)</span>';
            }
            $namaKomplek = trim((string)$model->komplek);
            $infoKomplek = !empty($namaKomplek) ? ' (' . Html::encode($namaKomplek) . ')' : '';
            return '<span class="badge badge-success px-3 py-2 shadow-sm" style="border-radius: 20px;"><i class="fas fa-building mr-1"></i> Mukim' . $infoKomplek . '</span>';
        },
        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 12%;'],
        'filter' => ['Mukim' => 'Mukim (Asrama)', 'Non-Mukim' => 'Laju (Non-Mukim)'],
    ];
} elseif ($isPesantrenOnly) {
    // Paket Pesantren: Seluruhnya Mukim, tampilkan badge tanpa perlu filter laju
    $gridColumns[] = [
        'attribute' => 'status_mukim',
        'label' => 'Asrama',
        'format' => 'raw',
        'value' => function ($model) {
            $namaKomplek = trim((string)$model->komplek);
            $infoKomplek = !empty($namaKomplek) ? ' (' . Html::encode($namaKomplek) . ')' : '';
            return '<span class="badge badge-success px-3 py-2 shadow-sm" style="border-radius: 20px;"><i class="fas fa-building mr-1"></i> Mukim' . $infoKomplek . '</span>';
        },
        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 12%;'],
        'filter' => false,
    ];
}
// Paket Sekolah: Kolom status_mukim dihilangkan karena seluruh siswa adalah laju/harian.


$queryFilterFormal = Kelas::find()->where(['!=', 'unit_id', 3])->orderBy(['nama_kelas' => SORT_ASC]);
if ($isAdminFormal && $userUnitId !== null) {
    $queryFilterFormal->andWhere(['unit_id' => $userUnitId]);
} elseif (!empty($searchModel->unit_id)) {
    $queryFilterFormal->andWhere(['unit_id' => (int)$searchModel->unit_id]);
}
$listKelasFormal = ArrayHelper::map($queryFilterFormal->all(), 'id', 'nama_kelas');
$listKelasMadin = ArrayHelper::map(Kelas::find()->where(['unit_id' => 3])->all(), 'id', 'nama_kelas');
$listUnitFormal = ArrayHelper::map(\common\models\UnitPendidikan::find()->where(['!=', 'id', 3])->all(), 'id', 'nama_unit');

if ($isSuperadmin) {
    $gridColumns[] = [
        'attribute' => 'unit_id',
        'label' => 'Unit Formal',
        'filter' => $listUnitFormal, 
        'format' => 'raw',
        'value' => function($model) {
            return $model->unit_id && $model->unit
                ? '<span class="badge badge-light border px-2 py-1 shadow-sm" style="font-size:12px;"><i class="fas fa-school text-primary mr-1"></i> ' . Html::encode($model->unit->nama_unit) . '</span>' 
                : '<span class="badge badge-secondary px-2 py-1 shadow-sm"><i class="fas fa-mosque mr-1"></i> Hanya Mondok</span>';
        },
        'contentOptions' => ['style' => 'vertical-align: middle; width: 11%;'],
    ];
}

// 🌟 KOLOM KOMPLEK (MAHMUDAH, ROHMATULLAH, ABDAN) 🌟
$gridColumns[] = [
    'attribute' => 'komplek',
    'label' => 'Komplek',
    'filter' => $komplekOptions,
    'format' => 'raw',
    'value' => function($model) {
        if (empty($model->komplek)) {
            return '<span class="text-muted font-italic">-</span>';
        }
        $kLower = strtolower(trim((string)$model->komplek));
        $badgeClass = 'badge-secondary';
        if ($kLower === 'mahmudah') {
            $badgeClass = 'badge-success';
        } elseif ($kLower === 'rohmatullah') {
            $badgeClass = 'badge-info';
        } elseif ($kLower === 'abdan') {
            $badgeClass = 'badge-primary';
        }
        return '<span class="badge ' . $badgeClass . ' px-2 py-1 shadow-sm font-weight-bold"><i class="fas fa-building mr-1"></i> ' . Html::encode($model->komplek) . '</span>';
    },
    'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 10%;'],
];

// 🌟 KOLOM KODE SANTRI (CA, CB, A, B) 🌟
if ($showKodeSantri) {
    $gridColumns[] = [
        'attribute' => 'kode_santri',
        'label' => 'Kode Santri',
        'filter' => $kodeSantriOptions,
        'format' => 'raw',
        'value' => function($model) {
            if (empty($model->kode_santri)) {
                return '<span class="text-muted font-italic">-</span>';
            }
            $badgeMap = [
                'CA' => 'badge-primary',
                'CB' => 'badge-success',
                'A'  => 'badge-warning text-dark',
                'B'  => 'badge-danger',
            ];
            $cls = $badgeMap[$model->kode_santri] ?? 'badge-secondary';
            return '<span class="badge ' . $cls . ' px-2 py-1 shadow-sm font-weight-bold">' . Html::encode($model->kode_santri) . '</span>';
        },
        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 8%;'],
    ];
}

// 🌟 KOLOM KELAS SEKOLAH FORMAL (MTs: 7A..9F, MA: Ruang 1.1..3.2, Kuliah) 🌟
if (!$isPesantrenOnly) {
    $gridColumns[] = [
        'attribute' => 'kelas_id',
        'label' => 'Kelas Sekolah',
        'filter' => $listKelasFormal, 
        'format' => 'raw',
        'value' => function($model) {
            return $model->kelas_id && $model->kelas
                ? '<span class="badge badge-info px-2 py-1 shadow-sm"><i class="fas fa-door-open mr-1"></i> ' . Html::encode($model->kelas->nama_kelas) . '</span>' 
                : '<span class="text-muted font-italic">-</span>';
        },
        'contentOptions' => ['style' => 'vertical-align: middle; width: 10%;'],
    ];

    if ($isSuperadmin || $isAdminFormal) {
        $gridColumns[] = [
            'attribute' => 'tahun_masuk_sekolah',
            'label' => 'Thn Masuk Sekolah',
            'filter' => Santri::getTahunMasukSekolahOptions(),
            'format' => 'raw',
            'value' => function($model) {
                return $model->tahun_masuk_sekolah
                    ? '<span class="badge badge-primary px-2 py-1 shadow-sm"><i class="fas fa-calendar-check mr-1"></i> ' . Html::encode((string)$model->tahun_masuk_sekolah) . '</span>'
                    : '<span class="text-muted font-italic">-</span>';
            },
            'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 9%;'],
        ];
    }
}

// 🌟 KOLOM KELAS MADRASAH DINIYAH (1 Ibtida` A..C, 2 Ibtida` A..D, Salaf, dll) 🌟
if (!$isSekolahOnly) {
    $gridColumns[] = [
        'attribute' => 'kelas_madin_id',
        'label' => 'Kelas Madin',
        'filter' => $listKelasMadin,
        'format' => 'raw',
        'value' => function($model) {
            return $model->kelas_madin_id && $model->kelasMadin
                ? '<span class="badge badge-success px-2 py-1 shadow-sm"><i class="fas fa-moon mr-1"></i> ' . Html::encode($model->kelasMadin->nama_kelas) . '</span>'
                : '<span class="text-muted font-italic">-</span>';
        },
        'contentOptions' => ['style' => 'vertical-align: middle; width: 10%;'],
    ];

    $tingkatanQuranFilter = array_merge(
        \common\models\Santri::getTingkatanQuranOptions(),
        ['__BELUM__' => '-- Belum Ditentukan --']
    );
    $gridColumns[] = [
        'attribute' => 'tingkatan_quran',
        'label' => 'Tingkatan Al-Qur\'an',
        'filter' => $tingkatanQuranFilter,
        'format' => 'raw',
        'value' => function($model) {
            $tq = trim((string)$model->tingkatan_quran);
            if ($tq === '') {
                return '<span class="text-muted font-italic">-</span>';
            }
            $badgeClass = 'badge-primary';
            if (stripos($tq, 'tahfidz') !== false) {
                $badgeClass = 'badge-success';
            } elseif (stripos($tq, 'jet tempur') !== false) {
                $badgeClass = 'badge-info';
            } elseif (stripos($tq, 'persiapan') !== false) {
                $badgeClass = 'badge-warning text-dark';
            }
            return '<span class="badge ' . $badgeClass . ' px-2 py-1 shadow-sm"><i class="fas fa-quran mr-1"></i> ' . Html::encode($tq) . '</span>';
        },
        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 11%;'],
    ];
}

$gridColumns[] = [
    'class' => ActionColumn::className(),
    'template' => '{view} {update} {delete} {rapor}', 
    'urlCreator' => function ($action, Santri $model, $key, $index, $column) {
        return Url::toRoute([$action, 'id' => $model->id]);
    },
    'buttons' => [
        'view' => function ($url, $model) {
            return Html::a('<i class="fas fa-eye"></i>', $url, ['class' => 'btn btn-sm btn-info text-white shadow-sm mx-1', 'title' => 'Lihat Detail']);
        },
        'update' => function ($url, $model) {
            return Html::a('<i class="fas fa-edit"></i>', $url, ['class' => 'btn btn-sm btn-warning text-dark shadow-sm mx-1', 'title' => 'Edit Data']);
        },
        'delete' => function ($url, $model) {
            return Html::a('<i class="fas fa-trash"></i>', $url, [
                'class' => 'btn btn-sm btn-danger shadow-sm mx-1',
                'title' => 'Hapus Data',
                'data-confirm' => 'Yakin ingin menghapus data santri ini?',
                'data-method' => 'post'
            ]);
        },
    ],
    'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 12%; white-space: nowrap;'],
    'header' => 'Aksi',
];
?>


<div class="santri-index">

    <!-- ========================================================= -->
    <!-- 🌟 BARIS 1: STATISTIK UMUM (DILIHAT SEMUA ADMIN) 🌟 -->
    <!-- ========================================================= -->
    <div class="row">
        <?php 
        $colBaris1 = (!$isSekolahOnly && $showAsramaCard) ? 'col-12 col-lg-3' : 'col-12 col-lg-4';
        ?>
        <!-- 1. POPULASI SANTRI -->
        <div class="<?= $colBaris1 ?>">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-primary elevation-1" style="border-radius: 12px;"><i class="fas fa-users"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;"><?= $judulPopulasi ?></span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= number_format($totalSantri, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Orang</small>
                    </span>
                    <div class="mt-2 pt-2 border-top" style="font-size: 13px;">
                        <span class="text-info font-weight-bold"><i class="fas fa-male"></i> <?= number_format($totalPutra, 0, ',', '.') ?></span> <span class="text-muted">Putra</span> 
                        <span class="mx-1 text-muted">|</span> 
                        <span class="text-danger font-weight-bold"><i class="fas fa-female"></i> <?= number_format($totalPutri, 0, ',', '.') ?></span> <span class="text-muted">Putri</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. PENEMPATAN ASRAMA (JIKA BUKAN PAKET SEKOLAH & DIAKTIFKAN) -->
        <?php if (!$isSekolahOnly && $showAsramaCard): ?>
        <div class="<?= $colBaris1 ?>">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-success elevation-1" style="border-radius: 12px;"><i class="fas fa-building"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;"><?= $judulAsrama ?></span>
                    <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                        <?= number_format($totalPenghuni, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Penghuni</small>
                    </span>
                    <div class="d-flex justify-content-between mt-2 pt-2 border-top flex-wrap">
                        <span class="badge badge-light border shadow-sm py-1 px-2 mb-1" style="font-size: 11.5px; color: #334155;" title="Santri Putra Mukim: <?= $mukimPutra ?>">
                            <i class="fas fa-male text-info mr-1"></i> Putra Mukim: <strong class="text-dark"><?= number_format($mukimPutra, 0, ',', '.') ?></strong>
                        </span>
                        <span class="badge badge-light border shadow-sm py-1 px-2 mb-1" style="font-size: 11.5px; color: #334155;" title="Santri Putri Mukim: <?= $mukimPutri ?>">
                            <i class="fas fa-female text-danger mr-1"></i> Putri Mukim: <strong class="text-dark"><?= number_format($mukimPutri, 0, ',', '.') ?></strong>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- 3. DOMISILI / MUKIM LAJU -->
        <div class="<?= $colBaris1 ?>">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-info elevation-1" style="border-radius: 12px;"><i class="fas fa-home"></i></span>
                <div class="info-box-content">
                    <?php if ($isPesantrenOnly): ?>
                        <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Status Domisili Santri</span>
                        <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                            <?= number_format($totalSantri, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Santri</small>
                        </span>
                        <div class="mt-2 pt-2 border-top" style="font-size: 13px;">
                            <span class="badge bg-success-subtle text-success border"><i class="fas fa-mosque me-1"></i> 100% Mukim (Berasrama)</span>
                        </div>
                    <?php elseif ($isSekolahOnly): ?>
                        <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Status Siswa Sekolah</span>
                        <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                            <?= number_format($totalSantri, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Siswa</small>
                        </span>
                        <div class="mt-2 pt-2 border-top" style="font-size: 13px;">
                            <span class="badge bg-primary-subtle text-primary border"><i class="fas fa-walking me-1"></i> 100% Laju (Pulang-Pergi)</span>
                        </div>
                    <?php else: ?>
                        <!-- Paket Yayasan: Tampilkan Perbandingan Mukim vs Laju -->
                        <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Status Domisili Santri</span>
                        <span class="info-box-number text-dark" style="font-size: 1.8rem; line-height: 1.1; margin-top: 5px;">
                            <?= number_format($totalMukim + $totalLaju, 0, ',', '.') ?> <small style="font-size: 12px; font-weight: normal; color: #6c757d;">Orang</small>
                        </span>
                        <div class="mt-2 pt-2 border-top" style="font-size: 13px;">
                            <span class="text-success font-weight-bold"><i class="fas fa-suitcase-rolling"></i> <?= number_format($totalMukim, 0, ',', '.') ?></span> <span class="text-muted">Mukim</span> 
                            <span class="mx-1 text-muted">|</span> 
                            <span class="text-warning font-weight-bold"><i class="fas fa-motorcycle text-dark"></i> <?= number_format($totalLaju, 0, ',', '.') ?></span> <span class="text-muted">Laju</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 🌟 4. KARTU BARU: KESEHATAN & PRESTASI 🌟 -->
        <div class="col-12 col-lg-3">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-danger elevation-1" style="border-radius: 12px;"><i class="fas fa-heartbeat"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Catatan Khusus Santri</span>
                    <div class="d-flex justify-content-between mt-2 border-top pt-2">
                        <div class="text-center w-50 border-right pr-2">
                            <h5 class="font-weight-bold text-warning m-0"><?= number_format($totalPrestasi, 0, ',', '.') ?></h5>
                            <span class="text-muted" style="font-size: 11px;"><i class="fas fa-trophy mr-1 text-warning"></i> Berprestasi</span>
                        </div>
                        <div class="text-center w-50 pl-2">
                            <h5 class="font-weight-bold text-danger m-0"><?= number_format($totalSakit, 0, ',', '.') ?></h5>
                            <span class="text-muted" style="font-size: 11px;"><i class="fas fa-notes-medical mr-1 text-danger"></i> Punya Penyakit</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 BARIS 2: DISTRIBUSI KOMPLEK & KODE SANTRI 🌟 -->
    <!-- ========================================================= -->
    <div class="row">
        <!-- 1. DISTRIBUSI KOMPLEK SANTRI (MAHMUDAH, ROHMATULLAH, ABDAN) -->
        <div class="col-12 col-lg-6">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-success elevation-1" style="border-radius: 12px;"><i class="fas fa-mosque"></i></span>
                <div class="info-box-content">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Distribusi Komplek Santri</span>
                        <?php if (!empty($searchModel->komplek)): ?>
                            <?= Html::a('<i class="fas fa-times"></i> Reset', ['index'], ['class' => 'badge badge-light border text-danger text-decoration-none', 'style' => 'font-size: 10.5px;']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex justify-content-around align-items-center mt-2 pt-2 border-top flex-wrap" style="gap: 8px;">
                        <a href="<?= Url::to(['index', 'SantriSearch[komplek]' => 'Mahmudah']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Komplek Mahmudah">
                            <h4 class="font-weight-bold text-success m-0"><?= number_format($komplekMahmudah, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Mahmudah</span>
                        </a>
                        <a href="<?= Url::to(['index', 'SantriSearch[komplek]' => 'Rohmatullah']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Komplek Rohmatullah">
                            <h4 class="font-weight-bold text-info m-0"><?= number_format($komplekRohmatullah, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Rohmatullah</span>
                        </a>
                        <a href="<?= Url::to(['index', 'SantriSearch[komplek]' => 'Abdan']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Komplek Abdan">
                            <h4 class="font-weight-bold text-primary m-0"><?= number_format($komplekAbdan, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Abdan</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. DISTRIBUSI KODE SANTRI (CA, CB, A, B) -->
        <div class="col-12 col-lg-6">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-secondary elevation-1" style="border-radius: 12px;"><i class="fas fa-qrcode"></i></span>
                <div class="info-box-content">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Distribusi Kode Santri</span>
                        <?php if (!empty($searchModel->kode_santri)): ?>
                            <?= Html::a('<i class="fas fa-times"></i> Reset', ['index'], ['class' => 'badge badge-light border text-danger text-decoration-none', 'style' => 'font-size: 10.5px;']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex justify-content-around align-items-center mt-2 pt-2 border-top flex-wrap" style="gap: 8px;">
                        <a href="<?= Url::to(['index', 'SantriSearch[kode_santri]' => 'CA']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Kode CA">
                            <h4 class="font-weight-bold text-primary m-0"><?= number_format($kodeCA, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Kode CA</span>
                        </a>
                        <a href="<?= Url::to(['index', 'SantriSearch[kode_santri]' => 'CB']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Kode CB">
                            <h4 class="font-weight-bold text-success m-0"><?= number_format($kodeCB, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Kode CB</span>
                        </a>
                        <a href="<?= Url::to(['index', 'SantriSearch[kode_santri]' => 'A']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Kode A">
                            <h4 class="font-weight-bold text-warning m-0"><?= number_format($kodeA, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Kode A</span>
                        </a>
                        <a href="<?= Url::to(['index', 'SantriSearch[kode_santri]' => 'B']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Kode B">
                            <h4 class="font-weight-bold text-danger m-0"><?= number_format($kodeB, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Kode B</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 BARIS 3: PROGRAM KHUSUS & JABATAN (SUPERADMIN & MADIN) 🌟 -->
    <!-- ========================================================= -->
    <?php if ($isSuperadmin || $isAdminMadin): ?>
    <div class="row">
        <div class="col-12">
            <div class="info-box mb-4 shadow-sm hover-card" style="border-radius: 12px; border: 1px solid #e9ecef; background: #fff;">
                <span class="info-box-icon bg-indigo elevation-1" style="border-radius: 12px; background-color: #6610f2 !important; color: white;"><i class="fas fa-star"></i></span>
                <div class="info-box-content">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <span class="info-box-text font-weight-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">Program Khusus &amp; Jabatan</span>
                        <?php if (!empty($searchModel->status_santri) || $searchModel->is_tahfidz !== null && $searchModel->is_tahfidz !== ''): ?>
                            <?= Html::a('<i class="fas fa-times"></i> Reset', ['index'], ['class' => 'badge badge-light border text-danger text-decoration-none', 'style' => 'font-size: 10.5px;']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex justify-content-around mt-2 pt-2 border-top flex-wrap" style="gap: 8px;">
                        <a href="<?= Url::to(['index', 'SantriSearch[status_santri]' => 'Santri']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Santri Biasa">
                            <h4 class="font-weight-bold text-success m-0"><?= number_format($totalSantriBiasa, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Santri Biasa</span>
                        </a>
                        <a href="<?= Url::to(['index', 'SantriSearch[status_santri]' => 'Pengurus']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Pengurus">
                            <h4 class="font-weight-bold text-primary m-0"><?= number_format($totalPengurus, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Pengurus</span>
                        </a>
                        <a href="<?= Url::to(['index', 'SantriSearch[is_tahfidz]' => 1]) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Program Tahfidz">
                            <h4 class="font-weight-bold text-danger m-0"><?= number_format($totalTahfidz, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark">Tahfidz</span>
                        </a>
                        <a href="<?= Url::to(['index', 'SantriSearch[status_santri]' => 'Alumni']) ?>" class="text-center text-decoration-none px-2 py-1 rounded" title="Filter Alumni">
                            <h4 class="font-weight-bold text-secondary m-0"><?= number_format($totalAlumni, 0, ',', '.') ?></h4>
                            <span class="badge badge-light border text-dark"><i class="fas fa-user-graduate mr-1"></i>Alumni</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($isSuperadmin && !empty($unitStatsHTML)): ?>
        <h6 class="mt-1 mb-3 text-muted text-uppercase font-weight-bold" style="letter-spacing: 0.5px;"><i class="fas fa-chart-bar mr-1"></i> Rincian Per Unit Pendidikan</h6>
        <div class="row">
            <?= $unitStatsHTML ?>
        </div>
    <?php endif; ?>

    <div class="card card-outline card-primary shadow-sm mt-2" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header border-bottom-0 bg-white py-3 d-flex justify-content-between align-items-center">
            <h3 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-list text-primary mr-2"></i> Tabel Induk Santri</h3>
            <div class="card-tools m-0">
                <?= Html::a('<i class="fas fa-plus mr-1"></i> Tambah Santri', ['create'], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3 mr-1']) ?>
                <?= Html::a(
                    '<i class="fas fa-file-excel mr-1"></i> Export Excel', 
                    array_merge(['index'], Yii::$app->request->queryParams, ['export' => 'excel']), 
                    ['class' => 'btn btn-success btn-sm font-weight-bold shadow-sm rounded-pill px-3']
                ) ?>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'filterModel' => $searchModel, 
                    'layout' => "{items}\n<div class='card-footer bg-white d-flex justify-content-between align-items-center py-4 border-top-0'><div class='text-muted text-sm'>{summary}</div>{pager}</div>",
                    'tableOptions' => ['class' => 'table table-hover table-striped align-middle m-0'],
                    'pager' => [
                        'options' => ['class' => 'pagination pagination-md m-0'],
                        'linkContainerOptions' => ['class' => 'page-item mx-1'],
                        'linkOptions' => ['class' => 'page-link rounded shadow-sm font-weight-bold text-primary', 'style' => 'border: 1px solid #dee2e6;'],
                        'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link rounded text-muted bg-light', 'style' => 'border: 1px solid #dee2e6;'],
                        'prevPageLabel' => '<i class="fas fa-chevron-left mr-1"></i> Sebelumnya',
                        'nextPageLabel' => 'Selanjutnya <i class="fas fa-chevron-right ml-1"></i>',
                    ],
                    'columns' => $gridColumns,
                ]); ?>
            </div>
        </div>
    </div>
</div>