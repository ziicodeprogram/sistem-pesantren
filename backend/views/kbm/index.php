<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Jadwal Mengajar Hari Ini';
?>

<div class="kbm-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="font-weight-bold text-dark mb-1"><i class="fas fa-calendar-day text-primary mr-2"></i>Jadwal KBM Anda</h3>
            <p class="text-muted m-0">Hari: <b><?= $hari_ini ?>, <?= date('d M Y') ?></b></p>
        </div>
    </div>

    <?php if (Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success shadow-sm font-weight-bold"><i class="fas fa-check-circle mr-2"></i> <?= Yii::$app->session->getFlash('success') ?></div>
    <?php endif; ?>

    <div class="row">
        <?php if(empty($jadwal)): ?>
            <div class="col-12 text-center py-5">
                <i class="fas fa-mug-hot fa-4x text-muted mb-3" style="opacity: 0.3;"></i>
                <h5 class="text-muted font-weight-bold">Alhamdulillah, tidak ada jadwal mengajar hari ini.</h5>
            </div>
        <?php else: ?>
            <?php foreach($jadwal as $j): ?>
                <div class="col-md-4 mb-4">
                    <!-- Kartu Jadwal -->
                    <div class="card shadow-sm h-100" style="border-radius: 15px; border-top: 5px solid <?= ($j->status_jadwal == 'Inval') ? '#ffc107' : '#007bff' ?>;">
                        <div class="card-body p-4">
                            <?php if($j->status_jadwal == 'Inval'): ?>
                                <span class="badge badge-warning text-dark mb-2 float-right"><i class="fas fa-exchange-alt mr-1"></i> Guru Pengganti (Inval)</span>
                            <?php endif; ?>
                            
                            <h4 class="font-weight-bold text-dark mb-1"><?= Html::encode($j->mata_pelajaran) ?></h4>
                            <p class="text-primary font-weight-bold mb-3"><i class="fas fa-chalkboard mr-1"></i> Kelas: <?= Html::encode($j->nama_kelas) ?></p>
                            
                            <div class="bg-light p-3 rounded text-center mb-3 border">
                                <i class="far fa-clock text-muted mr-1"></i> 
                                <span class="font-weight-bold" style="font-size: 1.1rem;"><?= date('H:i', strtotime($j->jam_mulai)) ?> - <?= date('H:i', strtotime($j->jam_selesai)) ?></span>
                            </div>
                            
                            <a href="<?= Url::to(['kbm/kelas', 'id' => $j->id]) ?>" class="btn btn-primary btn-block rounded-pill font-weight-bold shadow-sm py-2">
                                <i class="fas fa-sign-in-alt mr-1"></i> Masuk Kelas & Absen
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>