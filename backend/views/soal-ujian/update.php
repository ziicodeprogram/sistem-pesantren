<?php

use yii\helpers\Html;

use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\SoalUjian $model */
/** @var common\models\Guru|null $guru */
/** @var bool $isPrivileged */

$req = Yii::$app->request;
$ref = $req->get('ref');
$isFromMonitoring = ($ref === 'monitoring') || ($isPrivileged && $ref !== 'index');

$viewParams = ['view', 'id' => $model->id];
if (!empty($ref)) $viewParams['ref'] = $ref;
foreach (['unit_id', 'tahun_akademik_id', 'semester', 'jenis_ujian', 'status', 'q'] as $p) {
    $val = $req->get($p);
    if ($val !== null && $val !== '') {
        $viewParams[$p] = $val;
    }
}

$this->title = 'Perbarui Naskah Soal: ' . $model->judul;
if ($isFromMonitoring) {
    $this->params['breadcrumbs'][] = ['label' => 'Monitoring Ketaatan', 'url' => ['monitoring']];
} else {
    $this->params['breadcrumbs'][] = ['label' => 'Soal Ujian', 'url' => ['index']];
}
$this->params['breadcrumbs'][] = ['label' => $model->judul, 'url' => $viewParams];
$this->params['breadcrumbs'][] = 'Perbarui';
?>

<div class="soal-ujian-update">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fas fa-edit text-warning me-2"></i><?= Html::encode($this->title) ?>
            </h4>
            <p class="text-muted mb-0">Ubah detail atau unggah revisi naskah soal ujian dan kunci jawaban.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Batal', $viewParams, ['class' => 'btn btn-outline-secondary rounded-pill px-3 shadow-sm']) ?>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
        'guru' => $guru,
        'isPrivileged' => $isPrivileged,
    ]) ?>
</div>
