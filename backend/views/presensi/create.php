<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Presensi $model */

$this->title = 'Create Presensi';
$this->params['breadcrumbs'][] = ['label' => 'Presensis', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="presensi-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
