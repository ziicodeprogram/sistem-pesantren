<?php
use yii\helpers\Html;
use yii\grid\GridView;

$this->title = 'Track Record: ' . Html::encode($kegiatan);

// 🌟 LOGIKA CERDAS DETEKSI ASAL NAVIGASI 🌟
$from = Yii::$app->request->get('from');
$tanggal = Yii::$app->request->get('tanggal');
$sesi_id = Yii::$app->request->get('sesi_id');
$referrer = Yii::$app->request->referrer;

$role = Yii::$app->user->identity->role ?? '';
$isGuru = ($role === 'guru');

if ($from === 'monitoring-guru' || $from === 'monitoring' || ($referrer && strpos($referrer, 'monitoring-guru') !== false)) {
    $rutePulang = ['/sesi-absensi/monitoring-guru'];
    if (!empty($tanggal)) {
        $rutePulang['tanggal'] = $tanggal;
    }
    $labelPulang = 'Kembali ke Monitoring';
    $this->params['breadcrumbs'][] = ['label' => 'Monitoring KBM & Kehadiran Guru', 'url' => $rutePulang];
} elseif ($from === 'view' && !empty($sesi_id)) {
    $rutePulang = ['/sesi-absensi/view', 'id' => $sesi_id];
    if (!empty($tanggal)) $rutePulang['tanggal'] = $tanggal;
    $labelPulang = 'Kembali ke Detail Sesi';
    $this->params['breadcrumbs'][] = ['label' => 'Detail Sesi Kegiatan', 'url' => $rutePulang];
} elseif ($from === 'rekap' || ($referrer && strpos($referrer, 'sesi-absensi/rekap') !== false)) {
    $rutePulang = ['/sesi-absensi/rekap'];
    $labelPulang = 'Kembali ke Rekap';
    $this->params['breadcrumbs'][] = ['label' => 'Rekap Global', 'url' => ['rekap']];
} else {
    $rutePulang = $isGuru ? ['/sesi-absensi/portal-guru'] : ['/sesi-absensi/index'];
    $labelPulang = 'Keluar / Kembali';
    $this->params['breadcrumbs'][] = ['label' => 'Rekap Global', 'url' => ['rekap']];
}

$this->params['breadcrumbs'][] = $this->title;

// FUNGSI PERSENTASE 
$hitungPersen = function($model) {
    $h = (float)($model['count_hadir'] ?? 0);
    $s = (float)($model['count_sakit'] ?? 0);
    $i = (float)($model['count_izin'] ?? 0);
    $a = (float)($model['count_alpha'] ?? 0);
    $total = $h + $s + $i + $a;
    
    if ($total > 0) {
        $poin = $h + $s + ($i * 0.5);
        $persen = round(($poin / $total) * 100);
    } else { $persen = 100; }
    
    $bg = $persen < 75 ? 'bg-danger text-white' : ($persen < 90 ? 'bg-warning text-dark' : 'bg-success text-white');
    return '<span class="badge ' . $bg . ' px-2 py-1 fw-bold" style="font-size: 13px;">' . $persen . '%</span>';
};

// Deteksi Teks Info Waktu
$infoWaktu = ($tglMulai === '2000-01-01') 
    ? 'Semua Waktu (Sejak Awal Berdiri)' 
    : 'Periode: ' . date('d M Y', strtotime($tglMulai)) . ' s/d ' . date('d M Y', strtotime($tglSelesai));
?>

<div class="kegiatan-detail pb-4">
    
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h3 class="fw-bold m-0" style="font-size: clamp(1.1rem, 4vw, 1.45rem);"><i class="fas fa-history text-info me-2"></i> Rincian Absensi Kegiatan</h3>
        <?= \yii\helpers\Html::a('<i class="fas fa-arrow-left me-1"></i> ' . $labelPulang, $rutePulang, [
            'class' => 'btn btn-danger btn-sm fw-bold shadow-sm rounded-pill px-4 py-2'
        ]) ?>
    </div>

    <!-- 🌟 KOTAK FILTER PENCARIAN 🌟 -->
    <div class="card shadow-sm border-0 rounded-4 mb-3 bg-white">
        <div class="card-body py-3">
            <?= Html::beginForm(['detail-kegiatan', 'kegiatan' => $kegiatan], 'get', ['class' => 'row g-2 align-items-end']) ?>
                <?php if (!empty($from)): ?>
                    <?= Html::hiddenInput('from', $from) ?>
                <?php endif; ?>
                <?php if (!empty($tanggal)): ?>
                    <?= Html::hiddenInput('tanggal', $tanggal) ?>
                <?php endif; ?>
                <?php if (!empty($sesi_id)): ?>
                    <?= Html::hiddenInput('sesi_id', $sesi_id) ?>
                <?php endif; ?>
                <div class="col-6 col-md-3">
                    <label class="text-muted small mb-1 fw-bold">Dari Tanggal</label>
                    <?= Html::input('date', 'tgl_mulai', ($tglMulai === '2000-01-01' ? '' : $tglMulai), ['class' => 'form-control form-control-sm']) ?>
                </div>
                <div class="col-6 col-md-3">
                    <label class="text-muted small mb-1 fw-bold">Sampai Tanggal</label>
                    <?= Html::input('date', 'tgl_selesai', $tglSelesai, ['class' => 'form-control form-control-sm']) ?>
                </div>
                <div class="col-12 col-md-4">
                    <label class="text-muted small mb-1 fw-bold">Cari Nama / NIS Santri</label>
                    <?= Html::textInput('q', $q, ['class' => 'form-control form-control-sm', 'placeholder' => 'Ketik nama santri...']) ?>
                </div>
                <div class="col-12 col-md-2">
                    <?= Html::submitButton('<i class="fas fa-filter me-1"></i> Filter', ['class' => 'btn btn-primary btn-sm w-100 fw-bold shadow-sm']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- CARD INFO KEGIATAN -->
    <div class="card shadow-sm border-0 mb-3 bg-primary text-white rounded-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <div class="min-w-0">
                <h6 class="text-uppercase mb-1 opacity-75 text-white" style="letter-spacing: 1px; font-size: 11px;">Mata Pelajaran / Kegiatan</h6>
                <h4 class="fw-bold m-0 text-white" style="font-size: clamp(1rem, 4vw, 1.35rem);"><?= Html::encode($kegiatan) ?></h4>
            </div>
            <div>
                <span class="badge bg-light text-primary px-3 py-2 shadow-sm fw-bold text-wrap text-start" style="font-size: 12.5px;">
                    <i class="far fa-calendar-alt me-1"></i> <?= $infoWaktu ?>
                </span>
            </div>
        </div>
    </div>

    <!-- TABEL TRACK RECORD -->
    <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => "{items}\n<div class='p-3 d-flex justify-content-end'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover table-striped align-middle m-0'],
                'emptyText' => '<div class="text-center p-5 text-muted"><i class="fas fa-folder-open mb-2" style="font-size: 32px;"></i><br>Tidak ada data absensi untuk kegiatan ini pada kurun waktu tersebut.</div>',
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center text-muted']],
                    ['label' => 'NIS', 'value' => 'nis', 'contentOptions' => ['class' => 'fw-bold text-nowrap']],
                    [
                        'label' => 'Nama Santri',
                        'format' => 'raw',
                        'value' => function($model) { return '<span class="text-dark fw-bold">' . Html::encode($model['nama_lengkap']) . '</span>'; },
                        'contentOptions' => ['style' => 'min-width: 160px;'],
                    ],
                    ['label' => 'Hadir (H)', 'value' => function($m){return $m['count_hadir'];}, 'contentOptions' => ['class' => 'text-center text-success fw-bold']],
                    ['label' => 'Sakit (S)', 'value' => function($m){return $m['count_sakit'];}, 'contentOptions' => ['class' => 'text-center text-warning fw-bold']],
                    ['label' => 'Izin (I)', 'value' => function($m){return $m['count_izin'];}, 'contentOptions' => ['class' => 'text-center text-info fw-bold']],
                    [
                        'label' => 'Alfa (A)', 
                        'format' => 'raw',
                        'value' => function($model) {
                            $alpha = (int)$model['count_alpha'];
                            if ($alpha >= 10) return '<span class="badge bg-danger text-white p-2 shadow-sm"><i class="fas fa-skull-crossbones me-1"></i> ' . $alpha . '</span>';
                            return '<span class="text-danger fw-bold">' . $alpha . '</span>';
                        },
                        'contentOptions' => ['class' => 'text-center']
                    ],
                    [
                        'label' => 'Kedisiplinan',
                        'format' => 'raw',
                        'value' => $hitungPersen,
                        'contentOptions' => ['class' => 'text-center bg-light']
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>