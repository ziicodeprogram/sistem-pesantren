<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\JadwalRutin $model */

$this->title = 'Create Jadwal Rutin';
$this->params['breadcrumbs'][] = ['label' => 'Jadwal Rutins', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="jadwal-rutin-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
