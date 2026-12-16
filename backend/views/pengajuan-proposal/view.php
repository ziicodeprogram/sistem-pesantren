<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;

$this->title = 'Detail Proposal: ' . $model->no_pengajuan;
$this->params['breadcrumbs'][] = ['label' => 'Pengajuan Proposal', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// Badge Status
$badgeStatus = '<span class="badge badge-info px-3 py-2"><i class="fas fa-clock"></i> Menunggu Tinjauan</span>';
if ($model->status_pengajuan == 'Disetujui') $badgeStatus = '<span class="badge badge-success px-3 py-2"><i class="fas fa-check-double"></i> Telah Disetujui</span>';
if ($model->status_pengajuan == 'Ditolak') $badgeStatus = '<span class="badge badge-danger px-3 py-2"><i class="fas fa-times-circle"></i> Ditolak</span>';
if ($model->status_pengajuan == 'Revisi') $badgeStatus = '<span class="badge badge-warning text-dark px-3 py-2"><i class="fas fa-edit"></i> Butuh Revisi</span>';
?>

<div class="row">
    <!-- KOLOM KIRI: DETAIL PROPOSAL -->
    <div class="<?= $isKepala && in_array($model->status_pengajuan, ['Menunggu', 'Revisi']) ? 'col-md-7' : 'col-md-12' ?>">
        
        <?php if (Yii::$app->session->hasFlash('success')): ?>
            <div class="alert alert-success shadow border-0 p-3 mb-4 rounded"><i class="fas fa-check-circle mr-2"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('success')) ?></div>
        <?php endif; ?>

        <div class="card card-outline card-primary shadow-sm rounded-lg mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h4 class="m-0 font-weight-bold text-dark"><i class="fas fa-file-alt text-primary mr-2"></i> Rincian Pengajuan</h4>
                <?= $badgeStatus ?>
            </div>
            <div class="card-body p-0">
                <?= DetailView::widget([
                    'model' => $model,
                    'options' => ['class' => 'table table-hover table-striped m-0'],
                    'attributes' => [
                        'no_pengajuan',
                        [
                            'attribute' => 'tanggal_pengajuan',
                            'format' => ['date', 'php:d F Y'],
                        ],
                        'nama_pemohon',
                        'jabatan_pemohon',
                        'judul_proposal',
                        'deskripsi_kebutuhan:ntext',
                        [
                            'attribute' => 'total_dana',
                            'format' => 'raw',
                            'value' => "<h4 class='text-success font-weight-bold m-0'>Rp " . number_format($model->total_dana, 0, ',', '.') . "</h4>",
                        ],
                        [
                            'attribute' => 'file_lampiran',
                            'format' => 'raw',
                            'value' => $model->file_lampiran 
                                ? Html::a('<i class="fas fa-download mr-1"></i> Download Lampiran', ['pengajuan-proposal/download', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-info rounded-pill font-weight-bold', 'target' => '_blank', 'data-pjax' => 0]) 
                                : '<span class="text-muted font-italic">Tidak ada file terlampir</span>',
                        ],
                    ],
                ]) ?>
            </div>
        </div>

        <!-- TAMPILKAN CATATAN KEPALA MADRASAH JIKA SUDAH DIPROSES -->
        <?php if ($model->status_pengajuan != 'Menunggu'): ?>
            <div class="alert <?= $model->status_pengajuan == 'Disetujui' ? 'alert-success' : ($model->status_pengajuan == 'Ditolak' ? 'alert-danger' : 'alert-warning') ?> shadow-sm rounded-lg p-4 mt-4">
                <h5 class="font-weight-bold border-bottom pb-2 mb-3"><i class="fas fa-gavel mr-2"></i> Catatan Kepala Madrasah (<?= Html::encode($model->disetujui_oleh) ?>)</h5>
                <p class="m-0" style="font-size: 1.1rem;"><?= nl2br(Html::encode($model->catatan_kepala)) ?: '<i>(Tidak ada catatan khusus)</i>' ?></p>
                <small class="d-block mt-3 opacity-75"><i class="fas fa-clock mr-1"></i> Diputuskan pada: <?= date('d M Y H:i', strtotime($model->tanggal_keputusan)) ?></small>
            </div>
        <?php endif; ?>

        <!-- TOMBOL CETAK SURAT SAKTI (HANYA MUNCUL JIKA DISETUJUI) -->
        <?php if ($model->status_pengajuan == 'Disetujui'): ?>
            <div class="text-center mt-4">
                <button class="btn btn-lg btn-success font-weight-bold rounded-pill shadow-lg px-5 py-3" onclick="alert('Nanti kita buat fitur Cetak Surat PDF-nya Bro!')">
                    <i class="fas fa-print mr-2 fa-lg"></i> CETAK SURAT PENCAIRAN DANA
                </button>
            </div>
        <?php endif; ?>

    </div>

    <!-- KOLOM KANAN: PANEL REVIEW KEPALA MADRASAH -->
    <?php if ($isKepala && in_array($model->status_pengajuan, ['Menunggu', 'Revisi'])): ?>
    <div class="col-md-5">
        <div class="card shadow-lg border-0 bg-dark" style="border-radius: 12px;">
            <div class="card-header bg-warning py-3 text-center" style="border-radius: 12px 12px 0 0;">
                <h5 class="font-weight-bold text-dark m-0"><i class="fas fa-balance-scale text-dark mr-2"></i> Panel Keputusan</h5>
            </div>
            
            <form method="POST" action="<?= Url::to(['proses-keputusan', 'id' => $model->id]) ?>">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                
                <div class="card-body p-4 text-white">
                    <p class="text-center mb-4">Silakan berikan keputusan dan catatan untuk proposal ini. Tindakan ini akan mengirimkan notifikasi ke sistem pemohon.</p>
                    
                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-warning">Catatan / Alasan (Opsional)</label>
                        <textarea name="catatan" class="form-control bg-secondary text-white border-0" rows="4" placeholder="Ketik catatan revisi atau alasan penolakan di sini..."></textarea>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <button type="submit" name="keputusan" value="Disetujui" class="btn btn-success btn-lg font-weight-bold shadow mb-2 rounded-pill"><i class="fas fa-check-circle mr-2"></i> SETUJUI PENGAJUAN</button>
                        
                        <button type="submit" name="keputusan" value="Revisi" class="btn btn-warning btn-lg font-weight-bold shadow mb-2 rounded-pill text-dark"><i class="fas fa-edit mr-2"></i> KEMBALIKAN (REVISI)</button>
                        
                        <button type="submit" name="keputusan" value="Ditolak" class="btn btn-danger btn-lg font-weight-bold shadow rounded-pill" onclick="return confirm('Yakin ingin menolak proposal ini secara permanen?')"><i class="fas fa-times-circle mr-2"></i> TOLAK PROPOSAL</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

</div>