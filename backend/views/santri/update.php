<?php
// 1. Deteksi siapa yang login
    $role = Yii::$app->user->identity->role ?? '';
    
    // 2. Tentukan arah pulangnya
    $urlKembali = ($role === 'guru') ? ['/sesi-absensi/portal-guru'] : ['index'];
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Santri $model */

$this->title = 'Update Santri: ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Santris', 'url' => $urlKembali];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="santri-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
