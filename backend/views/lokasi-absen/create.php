<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\LokasiAbsen $model */

$this->title = 'Create Lokasi Absen';
$this->params['breadcrumbs'][] = ['label' => 'Lokasi Absens', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="lokasi-absen-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
