<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\EvaluasiDiri $model */

$this->title = 'Update Evaluasi Diri: ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Evaluasi Diris', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="evaluasi-diri-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
