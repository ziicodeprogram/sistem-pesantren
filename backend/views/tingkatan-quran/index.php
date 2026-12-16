<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use common\models\TingkatanQuran;
use common\models\Santri;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Master Tingkatan Al-Qur\'an';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================================
// 🌟 PERHITUNGAN STATISTIK MASTER TINGKATAN & PEMETAAN SANTRI (2 QUERIES) 🌟
// =========================================================================
$allTingkatanRows = TingkatanQuran::find()->asArray()->all();
$santriTingkatanRows = Santri::find()
    ->select(["COALESCE(tingkatan_quran, '') AS tq", 'COUNT(*) AS cnt'])
    ->where(['status_aktif' => 1])
    ->groupBy([new \yii\db\Expression("COALESCE(tingkatan_quran, '')")])
    ->asArray()
    ->all();

$santriCountByTingkatan = [];
$totalSantriAktif = 0;
$totalSantriTerpetakan = 0;
foreach ($santriTingkatanRows as $stRow) {
    $tqKey = (string)$stRow['tq'];
    $cnt = (int)$stRow['cnt'];
    $santriCountByTingkatan[$tqKey] = $cnt;
    $totalSantriAktif += $cnt;
    if (trim($tqKey) !== '') {
        $totalSantriTerpetakan += $cnt;
    }
}

$totalJenjang       = count($allTingkatanRows);
$totalAktif         = 0;
$totalNonaktif      = 0;
$countPersiapan     = 0;
$santriPersiapan    = 0;
$countTahfidz       = 0;
$santriTahfidz      = 0;
$countQuran         = 0;
$santriQuran        = 0;

foreach ($allTingkatanRows as $tqRow) {
    if ((int)($tqRow['status_aktif'] ?? 0) === 1) {
        $totalAktif++;
    } else {
        $totalNonaktif++;
    }
    $katLower = strtolower((string)($tqRow['kategori'] ?? ''));
    $namaTq = (string)($tqRow['nama_tingkatan'] ?? '');
    $cntSantri = $santriCountByTingkatan[$namaTq] ?? 0;

    if (strpos($katLower, 'tahfidz') !== false) {
        $countTahfidz++;
        $santriTahfidz += $cntSantri;
    } elseif (strpos($katLower, 'persiapan') !== false || strpos($katLower, 'jet') !== false || strpos($katLower, 'iqro') !== false || strpos($katLower, 'yanbu') !== false) {
        $countPersiapan++;
        $santriPersiapan += $cntSantri;
    } else {
        $countQuran++;
        $santriQuran += $cntSantri;
    }
}

$totalBelumTerpetakan = max(0, $totalSantriAktif - $totalSantriTerpetakan);
$persenTerpetakan = $totalSantriAktif > 0 ? round(($totalSantriTerpetakan / $totalSantriAktif) * 100, 1) : 0;
?>

<style>
/* 🌟 MODERN STYLING MASTER TINGKATAN AL-QUR'AN 🌟 */
.tq-stat-card {
    transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    box-shadow: 0 4px 18px -2px rgba(15, 23, 42, 0.04);
    height: 100%;
}
.tq-stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 28px -4px rgba(15, 23, 42, 0.09);
    border-color: #cbd5e1;
}
.tq-icon-box {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 22px;
    flex-shrink: 0;
}
.bg-gradient-emerald {
    background: linear-gradient(135deg, #059669 0%, #10b981 100%);
    box-shadow: 0 6px 14px -2px rgba(16, 185, 129, 0.35);
}
.bg-gradient-sky {
    background: linear-gradient(135deg, #0284c7 0%, #38bdf8 100%);
    box-shadow: 0 6px 14px -2px rgba(56, 189, 248, 0.35);
}
.bg-gradient-indigo {
    background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);
    box-shadow: 0 6px 14px -2px rgba(99, 102, 241, 0.35);
}
.bg-gradient-purple {
    background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
    box-shadow: 0 6px 14px -2px rgba(168, 85, 247, 0.35);
}
.bg-purple-subtle { background-color: #f3e8ff !important; }
.text-purple { color: #7e22ce !important; }
.border-purple-subtle { border-color: #e9d5ff !important; }
.bg-success-subtle { background-color: #dcfce7 !important; }
.bg-info-subtle { background-color: #e0f2fe !important; }
.bg-primary-subtle { background-color: #e0e7ff !important; }
.bg-secondary-subtle { background-color: #f1f5f9 !important; }
.bg-warning-subtle { background-color: #fef3c7 !important; }
.text-warning-dark { color: #b45309 !important; }
.border-warning-subtle { border-color: #fde68a !important; }
</style>

<div class="tingkatan-quran-index">
    <!-- ========================================================= -->
    <!-- 🌟 TOP HEADER & ACTION BUTTONS 🌟 -->
    <!-- ========================================================= -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold font-weight-bold text-dark mb-1">
                <i class="fas fa-quran text-success mr-2 me-2"></i><?= Html::encode($this->title) ?>
            </h3>
            <p class="text-muted small mb-0">Kelola jenjang pengajian Al-Qur'an, Jet Tempur, Persiapan, dan Tahfidz yang terhubung langsung ke Form Data Santri</p>
        </div>
        <div class="d-flex gap-2">
            <?= Html::a('<i class="fas fa-users mr-1 me-1"></i> Data Santri', ['/santri/index'], [
                'class' => 'btn btn-outline-secondary fw-semibold font-weight-bold rounded-pill px-3 shadow-sm'
            ]) ?>
            <?= Html::a('<i class="fas fa-plus-circle mr-1 me-1"></i> Tambah Tingkatan Baru', ['create'], [
                'class' => 'btn btn-success fw-bold font-weight-bold px-4 rounded-pill shadow-sm'
            ]) ?>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 BARIS 1: 4 KARTU STATISTIK JENJANG & KURIKULUM 🌟 -->
    <!-- ========================================================= -->
    <div class="row g-3 mb-4">
        <!-- 1. TOTAL KURIKULUM -->
        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="tq-stat-card p-3 p-md-3.5">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase text-muted font-weight-bold" style="font-size: 11px; letter-spacing: 0.5px;">Total Jenjang</span>
                    <div class="tq-icon-box bg-gradient-emerald">
                        <i class="fas fa-layer-group"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline mb-1">
                    <h3 class="fw-bold font-weight-bold text-dark m-0 mr-2 me-2" style="font-size: 28px;"><?= number_format($totalJenjang, 0, ',', '.') ?></h3>
                    <span class="text-muted small">Tingkatan</span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-1 mt-2 pt-2 border-top">
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 font-weight-bold" style="font-size: 11px;">
                        <i class="fas fa-check-circle mr-1 me-1"></i><?= $totalAktif ?> Aktif
                    </span>
                    <?php if ($totalNonaktif > 0): ?>
                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-0.5 font-weight-bold" style="font-size: 11px;">
                            <?= $totalNonaktif ?> Nonaktif
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. JET TEMPUR & PERSIAPAN -->
        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="tq-stat-card p-3 p-md-3.5">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase text-muted font-weight-bold" style="font-size: 11px; letter-spacing: 0.5px;">Jet Tempur &amp; Persiapan</span>
                    <div class="tq-icon-box bg-gradient-sky">
                        <i class="fas fa-bolt"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline mb-1">
                    <h3 class="fw-bold font-weight-bold text-dark m-0 mr-2 me-2" style="font-size: 28px;"><?= number_format($countPersiapan, 0, ',', '.') ?></h3>
                    <span class="text-muted small">Jenjang</span>
                </div>
                <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
                    <small class="text-muted" style="font-size: 11px;">Jet Tempur &amp; Persiapan</small>
                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-0.5 font-weight-bold" style="font-size: 11px;">
                        <?= $santriPersiapan ?> Santri
                    </span>
                </div>
            </div>
        </div>

        <!-- 3. AL-QUR'AN -->
        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="tq-stat-card p-3 p-md-3.5">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase text-muted font-weight-bold" style="font-size: 11px; letter-spacing: 0.5px;">Al-Qur'an</span>
                    <div class="tq-icon-box bg-gradient-indigo">
                        <i class="fas fa-book-open"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline mb-1">
                    <h3 class="fw-bold font-weight-bold text-dark m-0 mr-2 me-2" style="font-size: 28px;"><?= number_format($countQuran, 0, ',', '.') ?></h3>
                    <span class="text-muted small">Jenjang</span>
                </div>
                <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
                    <small class="text-muted" style="font-size: 11px;">Alquran Binnadhar</small>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0.5 font-weight-bold" style="font-size: 11px;">
                        <?= $santriQuran ?> Santri
                    </span>
                </div>
            </div>
        </div>

        <!-- 4. PROGRAM TAHFIDZ -->
        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="tq-stat-card p-3 p-md-3.5">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase text-muted font-weight-bold" style="font-size: 11px; letter-spacing: 0.5px;">Program Tahfidz</span>
                    <div class="tq-icon-box bg-gradient-purple">
                        <i class="fas fa-award"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline mb-1">
                    <h3 class="fw-bold font-weight-bold text-dark m-0 mr-2 me-2" style="font-size: 28px;"><?= number_format($countTahfidz, 0, ',', '.') ?></h3>
                    <span class="text-muted small">Jenjang</span>
                </div>
                <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
                    <small class="text-muted" style="font-size: 11px;">1-10, 10-20, 20-30 Juz</small>
                    <span class="badge bg-purple-subtle text-purple border border-purple-subtle rounded-pill px-2 py-0.5 font-weight-bold" style="font-size: 11px;">
                        <?= $santriTahfidz ?> Santri
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 BANNER STATUS PEMETAAN SANTRI TERINTEGRASI 🌟 -->
    <!-- ========================================================= -->
    <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border: 1px solid #e2e8f0 !important; border-radius: 16px;">
        <div class="card-body p-3.5 p-md-4">
            <div class="row align-items-center">
                <div class="col-lg-7 mb-3 mb-lg-0">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-success text-white px-2.5 py-1 rounded-pill mr-2 me-2 font-weight-bold" style="font-size: 11px;">
                            <i class="fas fa-chart-pie mr-1 me-1"></i> Integrasi Data Santri
                        </span>
                        <span class="text-muted small">Opsi dropdown Form Data Santri diambil langsung dari daftar di bawah ini</span>
                    </div>
                    <h5 class="fw-bold font-weight-bold text-dark mb-1">
                        <?= number_format($totalSantriTerpetakan, 0, ',', '.') ?> dari <?= number_format($totalSantriAktif, 0, ',', '.') ?> Santri Aktif Terpetakan (<?= $persenTerpetakan ?>%)
                    </h5>
                    <div class="progress mt-2" style="height: 9px; border-radius: 6px; background-color: #e2e8f0;">
                        <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= min(100, max(4, $persenTerpetakan)) ?>%;" aria-valuenow="<?= $persenTerpetakan ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <?php if ($totalBelumTerpetakan > 0): ?>
                        <small class="text-muted mt-2 d-block">
                            <i class="fas fa-info-circle text-warning mr-1 me-1"></i> Terdapat <strong><?= number_format($totalBelumTerpetakan, 0, ',', '.') ?></strong> santri aktif yang belum ditentukan jenjang mengajinya di Buku Induk Santri.
                        </small>
                    <?php else: ?>
                        <small class="text-success mt-2 d-block font-weight-bold">
                            <i class="fas fa-check-circle mr-1 me-1"></i> Seluruh santri aktif telah lengkap terpetakan jenjang mengajinya.
                        </small>
                    <?php endif; ?>
                </div>
                <div class="col-lg-5 text-lg-end text-lg-right d-flex flex-wrap gap-2 justify-content-lg-end">
                    <?= Html::a(
                        '<i class="fas fa-user-edit mr-1 me-1"></i> ' . ($totalBelumTerpetakan > 0 ? 'Lihat Belum Terpetakan (' . $totalBelumTerpetakan . ')' : 'Petakan di Buku Induk'),
                        $totalBelumTerpetakan > 0
                            ? ['/santri/index', 'SantriSearch[tingkatan_quran]' => '__BELUM__']
                            : ['/santri/index'],
                        ['class' => 'btn btn-primary fw-bold font-weight-bold px-3.5 py-2 rounded-pill shadow-sm']
                    ) ?>
                    <?= Html::a('<i class="fas fa-plus mr-1 me-1"></i> Tambah Jenjang Baru', ['create'], [
                        'class' => 'btn btn-success fw-bold font-weight-bold px-3.5 py-2 rounded-pill shadow-sm'
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 🌟 TABEL INDUK: DAFTAR JENJANG & KURIKULUM 🌟 -->
    <!-- ========================================================= -->
    <div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white" style="border-radius: 16px;">
        <div class="card-header bg-white py-3.5 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="fw-bold font-weight-bold text-dark mb-0">
                <i class="fas fa-list-ol text-primary mr-2 me-2"></i>Daftar Jenjang & Kurikulum Al-Qur'an
            </h5>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill font-weight-bold">
                Total <?= $dataProvider->getTotalCount() ?> Tingkatan Terdaftar
            </span>
        </div>

        <div class="card-body p-0">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'layout' => "{items}\n<div class='p-3 d-flex justify-content-between align-items-center border-top flex-wrap gap-2'>{summary}{pager}</div>",
                'columns' => [
                    [
                        'attribute' => 'urutan',
                        'header' => 'Urutan',
                        'headerOptions' => ['style' => 'width: 90px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'content' => function($model) {
                            return '<span class="badge bg-secondary-subtle text-secondary font-weight-bold border rounded-pill px-2.5 py-1">' . (int)$model->urutan . '</span>';
                        }
                    ],
                    [
                        'attribute' => 'nama_tingkatan',
                        'header' => 'Tingkatan / Jenjang',
                        'content' => function($model) {
                            $deskripsi = !empty($model->deskripsi) ? '<div class="text-muted small mt-0.5">' . Html::encode($model->deskripsi) . '</div>' : '';
                            return '<div>
                                <span class="fw-bold font-weight-bold text-dark" style="font-size: 15px;">' . Html::encode($model->nama_tingkatan) . '</span>
                                ' . $deskripsi . '
                            </div>';
                        }
                    ],
                    [
                        'attribute' => 'kategori',
                        'header' => 'Kategori Kurikulum',
                        'headerOptions' => ['style' => 'width: 200px;'],
                        'content' => function($model) {
                            $badgeClass = 'bg-primary-subtle text-primary border-primary-subtle';
                            if (stripos((string)$model->kategori, 'tahfidz') !== false) {
                                $badgeClass = 'bg-purple-subtle text-purple border-purple-subtle';
                            } elseif (stripos((string)$model->kategori, 'persiapan') !== false || stripos((string)$model->kategori, 'jet') !== false || stripos((string)$model->kategori, 'iqro') !== false || stripos((string)$model->kategori, 'yanbu') !== false) {
                                $badgeClass = 'bg-info-subtle text-info border-info-subtle';
                            }
                            return '<span class="badge border rounded-pill px-3 py-1.5 font-weight-bold ' . $badgeClass . '">' . Html::encode($model->kategori ?: 'Al-Qur\'an') . '</span>';
                        }
                    ],
                    [
                        'header' => 'Jumlah Santri',
                        'headerOptions' => ['style' => 'width: 170px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'content' => function($model) use ($santriCountByTingkatan) {
                            $count = (int)($santriCountByTingkatan[$model->nama_tingkatan] ?? 0);
                            if ($count > 0) {
                                return Html::a(
                                    '<i class="fas fa-users mr-1 me-1"></i> ' . $count . ' Santri',
                                    ['/santri/index', 'SantriSearch[tingkatan_quran]' => $model->nama_tingkatan],
                                    [
                                        'class' => 'badge bg-success text-white rounded-pill px-3 py-1.5 font-weight-bold text-decoration-none shadow-sm',
                                        'title' => 'Lihat santri di jenjang ini'
                                    ]
                                );
                            }
                            return '<span class="badge bg-light text-muted border rounded-pill px-3 py-1.5 font-weight-bold">0 Santri</span>';
                        }
                    ],
                    [
                        'attribute' => 'status_aktif',
                        'header' => 'Status',
                        'headerOptions' => ['style' => 'width: 120px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'content' => function($model) {
                            return $model->status_aktif == 1
                                ? '<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill font-weight-bold"><i class="fas fa-check-circle mr-1 me-1"></i>Aktif</span>'
                                : '<span class="badge bg-secondary-subtle text-secondary border px-2.5 py-1 rounded-pill font-weight-bold"><i class="fas fa-times-circle mr-1 me-1"></i>Nonaktif</span>';
                        }
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Aksi',
                        'headerOptions' => ['style' => 'width: 130px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'template' => '{update} {delete}',
                        'buttons' => [
                            'update' => function($url, $model) {
                                return Html::a('<i class="fas fa-edit"></i> Edit', $url, [
                                    'class' => 'btn btn-sm btn-outline-primary rounded-pill px-3 mr-1 me-1 font-weight-bold'
                                ]);
                            },
                            'delete' => function($url, $model) {
                                return Html::a('<i class="fas fa-trash-alt"></i>', $url, [
                                    'class' => 'btn btn-sm btn-outline-danger rounded-circle p-2',
                                    'data-method' => 'post',
                                    'data-confirm' => 'Yakin ingin menghapus tingkatan ini?',
                                    'title' => 'Hapus'
                                ]);
                            },
                        ]
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>
