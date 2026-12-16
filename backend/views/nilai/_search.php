<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\NilaiSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="nilai-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'pengampu_id') ?>

    <?= $form->field($model, 'santri_id') ?>

    <?= $form->field($model, 'nilai_tugas') ?>

    <?= $form->field($model, 'nilai_uts') ?>

    <?php // echo $form->field($model, 'nilai_uas') ?>

    <?php // echo $form->field($model, 'nilai_akhir') ?>

    <?php // echo $form->field($model, 'grade') ?>

    <?php // echo $form->field($model, 'keterangan') ?>

    <?php // echo $form->field($model, 'created_at') ?>

    <?php // echo $form->field($model, 'updated_at') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
