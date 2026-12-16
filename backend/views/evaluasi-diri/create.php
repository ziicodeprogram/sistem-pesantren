<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\EvaluasiDiri $model */

$this->title = 'Create Evaluasi Diri';
$this->params['breadcrumbs'][] = ['label' => 'Evaluasi Diris', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="evaluasi-diri-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
