<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\ModulAjar $model */
/** @var common\models\Guru|null $guru */
/** @var bool $isPrivileged */

$this->title = 'Unggah Modul Ajar Baru';
$this->params['breadcrumbs'][] = ['label' => 'Modul Ajar Guru', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="modul-ajar-create">
    <?= $this->render('_form', [
        'model' => $model,
        'guru' => $guru,
        'isPrivileged' => $isPrivileged,
    ]) ?>
</div>
