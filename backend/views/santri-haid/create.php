<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\SantriHaid $model */

$this->title = 'Catat Izin Haid Santriwati Baru';
$this->params['breadcrumbs'][] = ['label' => 'Izin Haid Santri Putri', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="santri-haid-create">
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
