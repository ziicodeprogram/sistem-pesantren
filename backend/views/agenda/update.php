<?php
use yii\helpers\Html;

$this->title = 'Edit Agenda: ' . $model->nama_kegiatan;
$this->params['breadcrumbs'][] = ['label' => 'Kalender Agenda', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Edit';
?>
<div class="agenda-update">
    <div class="card card-outline card-warning shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white border-bottom-0 pt-4 pb-2">
            <h3 class="card-title font-weight-bold text-dark m-0">
                <i class="fas fa-edit text-warning mr-2"></i> <?= Html::encode($this->title) ?>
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