<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\ModulAjar $model */
/** @var common\models\Guru|null $guru */
/** @var bool $isPrivileged */

$this->title = 'Perbarui Modul Ajar: ' . $model->judul;
$this->params['breadcrumbs'][] = ['label' => 'Modul Ajar Guru', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->judul, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Perbarui';
?>
<div class="modul-ajar-update">
    <?= $this->render('_form', [
        'model' => $model,
        'guru' => $guru,
        'isPrivileged' => $isPrivileged,
    ]) ?>
</div>
