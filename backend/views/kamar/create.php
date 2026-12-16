<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Kamar $model */

$this->title = 'Tambah Kamar Asrama Baru';
$this->params['breadcrumbs'][] = ['label' => 'Manajemen Kamar', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="kamar-create">
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
