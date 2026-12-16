<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\SantriPulang */

$this->title = 'Catat Izin Pulang Santri';
$this->params['subtitle'] = 'Pos Keamanan & Kamtib • Formulir Perizinan Keluar Pondok';
$this->params['breadcrumbs'][] = ['label' => 'Santri Pulang', 'url' => ['/santri-pulang/index']];
$this->params['breadcrumbs'][] = $this->title;
$this->params['headerActions'] = Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar', ['/santri-pulang/index'], [
    'class' => 'btn btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold shadow-xs'
]);
?>
<div class="santri-pulang-create pb-5">

    <!-- Workflow Guidance Steps Bar -->
    <div class="card border-0 shadow-xs rounded-4 bg-white mb-4 overflow-hidden">
        <div class="card-body p-3 p-md-3.5">
            <div class="row g-2 align-items-center text-center text-md-start">
                <div class="col-12 col-md-3">
                    <div class="d-flex align-items-center gap-2.5 px-2">
                        <div class="rounded-circle bg-emerald text-white d-flex align-items-center justify-content-center flex-shrink-0 fw-bold shadow-xs" style="width: 32px; height: 32px; font-size: 13px;">
                            1
                        </div>
                        <div>
                            <div class="fw-bold text-dark small">Pilih Santri</div>
                            <div class="text-muted" style="font-size: 11px;">Cari nama / NIS di pos</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3 border-start-md">
                    <div class="d-flex align-items-center gap-2.5 px-2">
                        <div class="rounded-circle bg-emerald text-white d-flex align-items-center justify-content-center flex-shrink-0 fw-bold shadow-xs" style="width: 32px; height: 32px; font-size: 13px;">
                            2
                        </div>
                        <div>
                            <div class="fw-bold text-dark small">Tentukan Jadwal</div>
                            <div class="text-muted" style="font-size: 11px;">Preset cepat batas kembali</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3 border-start-md">
                    <div class="d-flex align-items-center gap-2.5 px-2">
                        <div class="rounded-circle bg-amber text-white d-flex align-items-center justify-content-center flex-shrink-0 fw-bold shadow-xs" style="width: 32px; height: 32px; font-size: 13px;">
                            3
                        </div>
                        <div>
                            <div class="fw-bold text-dark small">Alasan & Penjemput</div>
                            <div class="text-muted" style="font-size: 11px;">Kontak wali & keterangan</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3 border-start-md">
                    <div class="d-flex align-items-center gap-2.5 px-2">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center flex-shrink-0 fw-bold shadow-xs" style="width: 32px; height: 32px; font-size: 13px;">
                            <i class="fas fa-check" style="font-size: 11px;"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark small">Terbitkan SIP</div>
                            <div class="text-muted" style="font-size: 11px;">Cetak surat jalan & pantau</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Render Form Master Panels -->
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>

<style>
@media (min-width: 768px) {
    .border-start-md {
        border-left: 1px solid #f1f5f9;
    }
}
</style>
