<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use yii\grid\GridView; 

/* @var $this yii\web\View */
/* @var $model common\models\SesiAbsensi */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = $model->nama_sesi;

// 🌟 LOGIKA CERDAS DETEKSI ASAL NAVIGASI (KEMBALI KE MONITORING / INDEX)
$from = Yii::$app->request->get('from');
$tanggal = Yii::$app->request->get('tanggal');
$referrer = Yii::$app->request->referrer;

if ($from === 'monitoring-guru' || $from === 'monitoring' || ($referrer && strpos($referrer, 'monitoring-guru') !== false)) {
    $ruteKembali = ['/sesi-absensi/monitoring-guru'];
    if (!empty($tanggal)) {
        $ruteKembali['tanggal'] = $tanggal;
    }
    $labelKembali = 'Kembali ke Monitoring';
    $this->params['breadcrumbs'][] = ['label' => 'Monitoring KBM & Kehadiran Guru', 'url' => $ruteKembali];
} else {
    $role = Yii::$app->user->identity->role ?? '';
    $ruteKembali = ($role === 'guru') ? ['/sesi-absensi/portal-guru'] : ['index'];
    $labelKembali = 'Kembali';
    $this->params['breadcrumbs'][] = ['label' => 'Jadwal & Sesi', 'url' => ['index']];
}

$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="sesi-absensi-view">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0 font-weight-bold text-dark" style="font-size: 22px;">
            <i class="fas fa-eye text-primary mr-2"></i>Detail Sesi Kegiatan
        </h3>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> ' . $labelKembali, $ruteKembali, ['class' => 'btn btn-light border text-muted btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            
            <?= Html::a('<i class="fas fa-history mr-1"></i> Track Record', ['detail-kegiatan', 'kegiatan' => $model->nama_sesi, 'from' => ($from ?: 'view'), 'sesi_id' => $model->id, 'tanggal' => $tanggal], ['class' => 'btn btn-outline-info btn-sm font-weight-bold shadow-sm px-3 mr-2', 'title' => 'Lihat akumulasi track record absensi seluruh sesi']) ?>

            <?= Html::a('<i class="fas fa-qrcode mr-1"></i> Buka Scanner', ['scan-kelas', 'id' => $model->id], ['class' => 'btn btn-success btn-sm font-weight-bold shadow-sm px-3 mr-2']) ?>
            
            <!-- 🌟 TOMBOL EDIT & HAPUS SUDAH BISA DIAKSES ADMIN UNIT 🌟 -->
            <?= Html::a('<i class="fas fa-pencil-alt mr-1"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-warning btn-sm font-weight-bold text-white shadow-sm px-3 mr-2']) ?>
            <?= Html::a('<i class="fas fa-trash mr-1"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm font-weight-bold shadow-sm px-3',
                'data' => [
                    'confirm' => 'Apakah Anda yakin ingin menghapus sesi kegiatan ini?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h3 class="card-title m-0 font-weight-bold text-primary">
                <i class="fas fa-info-circle mr-1"></i> Rincian Pengaturan Sesi
            </h3>
        </div>
        
        <div class="card-body p-0 table-responsive">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-striped table-hover m-0 align-middle'],
                'attributes' => [
                    [
                        'attribute' => 'nama_sesi',
                        'contentOptions' => ['class' => 'font-weight-bold text-dark', 'style' => 'font-size: 16px;'],
                    ],
                    [
                        'attribute' => 'kategori',
                        'format' => 'raw',
                        'value' => function($model) {
                            if ($model->kategori == 'Akademik') {
                                return "<span class='badge badge-primary px-3 py-2 shadow-xs' style='border-radius: 50px;'><i class='fas fa-graduation-cap mr-1'></i> AKADEMIK</span>";
                            } elseif ($model->kategori == 'MBG') {
                                return "<span class='badge badge-danger px-3 py-2 shadow-xs font-weight-bold' style='border-radius: 50px; background-color: #fee2e2; color: #b91c1c !important; border: 1px solid #fca5a5;'><i class='fas fa-apple-alt mr-1'></i> MBG FORMAL</span>";
                            } elseif ($model->kategori == 'Makan') {
                                return "<span class='badge badge-warning px-3 py-2 shadow-xs font-weight-bold' style='border-radius: 50px; background-color: #fef3c7; color: #92400e !important; border: 1px solid #fde68a;'><i class='fas fa-utensils mr-1'></i> MAKAN SANTRI</span>";
                            } elseif ($model->kategori == 'Jamaah') {
                                return "<span class='badge badge-info px-3 py-2 shadow-xs font-weight-bold' style='border-radius: 50px; background-color: #e0f2fe; color: #0369a1 !important; border: 1px solid #bae6fd;'><i class='fas fa-praying-hands mr-1'></i> SHALAT JAMAAH</span>";
                            } else {
                                return "<span class='badge badge-success px-3 py-2 shadow-xs' style='border-radius: 50px;'><i class='fas fa-mosque mr-1'></i> PESANTREN</span>";
                            }
                        },
                    ],
                    [
                        'label' => 'Lokasi Dapur (Akses Makan)',
                        'format' => 'raw',
                        'visible' => ($model->kategori == 'Makan' || !empty($model->dapur_id)),
                        'value' => function($model) {
                            if ($model->dapur) {
                                return Html::a(
                                    '<span class="badge badge-warning text-dark px-3 py-2 font-weight-bold shadow-xs" style="border-radius: 50px;"><i class="fas fa-utensils mr-1"></i> ' . Html::encode($model->dapur->nama_dapur) . ' (' . Html::encode($model->dapur->kode_dapur) . ')</span>',
                                    ['/dapur/view', 'id' => $model->dapur->id]
                                );
                            }
                            return '<span class="text-danger font-weight-bold"><i class="fas fa-exclamation-triangle mr-1"></i> Belum dihubungkan ke Dapur (Silakan Edit Sesi)</span>';
                        },
                    ],
                    // ===================================================================
                    // 🌟 KOLOM JADWAL & PELAKSANAAN (MENDUKUNG MODE AUTOPILOT) 🌟
                    // ===================================================================
                    [
                        'label' => 'Jadwal / Pelaksanaan',
                        'format' => 'raw',
                        'value' => function($model) {
                            $hari = !empty($model->hari_rutinan) ? Html::encode($model->hari_rutinan) : '';
                            
                            if (empty($model->tanggal)) {
                                $hariTeks = $hari ? $hari : 'Setiap Hari';
                                return "<div class='text-success font-weight-bold' style='font-size: 15px;'><i class='fas fa-sync-alt mr-1'></i> {$hariTeks} (Autopilot)</div>";
                            } else {
                                $hariTeks = $hari ? "{$hari}, " : "";
                                $tgl = date('d F Y', strtotime($model->tanggal));
                                return "<div class='text-primary font-weight-bold' style='font-size: 15px;'><i class='far fa-calendar-alt mr-1'></i> {$hariTeks}{$tgl}</div>";
                            }
                        },
                    ],
                    // ===================================================================
                    [
                        'label' => 'Jam Operasional Scanner',
                        'format' => 'raw',
                        'value' => function($model) {
                            $mulai = $model->waktu_mulai ? substr($model->waktu_mulai, 0, 5) : '--:--';
                            $selesai = $model->waktu_selesai ? substr($model->waktu_selesai, 0, 5) : 'Selesai';
                            return "<span class='text-warning font-weight-bold'><i class='far fa-clock mr-1'></i> {$mulai} s/d {$selesai} WIB</span>";
                        },
                    ],
                    [
                        'attribute' => 'status_aktif',
                        'format' => 'raw',
                        'value' => function($model) {
                            $icon = $model->status_aktif == 1 ? 'fa-check-circle text-success' : 'fa-times-circle text-danger';
                            $text = $model->status_aktif == 1 ? 'AKTIF (Scanner Terbuka)' : 'NON-AKTIF (Scanner Ditutup)';
                            return "<div class='font-weight-bold'><i class='fas {$icon} mr-1'></i> {$text}</div>";
                        },
                    ],
                ],
            ]) ?>
        </div>
    </div>

    <div class="card card-outline card-info shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="card-title font-weight-bold text-info m-0">
                <i class="fas fa-users mr-1"></i> Daftar Kehadiran Santri pada Sesi Ini
            </h5>
        </div>
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'summary' => false,
                'emptyText' => '<div class="text-center p-4 text-muted"><i class="fas fa-folder-open mb-2" style="font-size: 24px;"></i><br>Belum ada data kehadiran untuk sesi ini.</div>',
                'tableOptions' => ['class' => 'table table-hover table-striped m-0'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],
                    [
                        'label' => 'NIS',
                        'value' => function($data) {
                            return $data->santri ? $data->santri->nis : '-';
                        }
                    ],
                    [
                        'label' => 'Nama Lengkap',
                        'attribute' => 'santri_id',
                        'value' => function($data) {
                            return $data->santri ? $data->santri->nama_lengkap : 'Data Santri Terhapus';
                        }
                    ],
                    [
                        'attribute' => 'status_kehadiran',
                        'format' => 'raw',
                        'value' => function($data) {
                            if ($data->status_kehadiran === 'Hadir' || $data->status_kehadiran === 'H') {
                                return '<span class="badge badge-success px-3 py-2 shadow-sm">Hadir</span>';
                            } elseif ($data->status_kehadiran === 'Sakit' || $data->status_kehadiran === 'S') {
                                return '<span class="badge badge-warning px-3 py-2 shadow-sm text-white">Sakit</span>';
                            } elseif ($data->status_kehadiran === 'Izin' || $data->status_kehadiran === 'I') {
                                return '<span class="badge badge-info px-3 py-2 shadow-sm">Izin</span>';
                            } else {
                                return '<span class="badge badge-danger px-3 py-2 shadow-sm">Alfa</span>';
                            }
                        }
                    ],
                    [
                        'attribute' => 'waktu_scan',
                        'label' => 'Waktu Absen',
                        'value' => function($data) {
                            return $data->waktu_scan ? date('H:i:s', strtotime($data->waktu_scan)) . ' WIB' : '-';
                        }
                    ],
                    'keterangan',
                ],
            ]); ?>
        </div>
    </div>

</div>

<style>
    .table-hover tbody tr:hover { background-color: rgba(0, 123, 255, 0.02) !important; }
    .table th { width: 30%; color: #6c757d; font-weight: 600; padding: 14px 20px !important; border-top: none !important; }
    .table td { padding: 14px 20px !important; border-top: none !important; }
</style>