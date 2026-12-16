<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Santri $model */

$this->title = 'Create Santri';
$this->params['breadcrumbs'][] = ['label' => 'Santris', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="santri-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
