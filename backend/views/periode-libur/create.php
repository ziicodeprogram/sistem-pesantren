<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\PeriodeLibur $model */

$this->title = 'Tambah Agenda Periode Libur Baru';
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Liburan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="periode-libur-create">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1"><i class="fas fa-calendar-plus text-primary me-2"></i><?= Html::encode($this->title) ?></h2>
            <p class="text-muted mb-0">Atur kalender libur sekolah atau libur madin/pondok agar sistem absensi otomatis istirahat dan mencatat kepulangan santri.</p>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
