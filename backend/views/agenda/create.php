<?php
use yii\helpers\Html;

$this->title = 'Tambah Agenda Kegiatan Baru';
$this->params['breadcrumbs'][] = ['label' => 'Kalender Agenda', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Tambah Data';
?>
<div class="agenda-create">
    <div class="card card-outline card-primary shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white border-bottom-0 pt-4 pb-2">
            <h3 class="card-title font-weight-bold text-dark m-0">
                <i class="fas fa-calendar-plus text-primary mr-2"></i> <?= Html::encode($this->title) ?>
            </h3>
        </div>
        <div class="card-body bg-light">
            <div class="bg-white p-4 shadow-sm" style="border-radius: 10px; border: 1px solid #eee;">
                <?= $this->render('_form', [
                    'model' => $model,
                    'isSuperAdmin' => $isSuperAdmin ?? false,
                    'userUnitId' => $userUnitId ?? null,
                ]) ?>
            </div>
        </div>
    </div>
</div>