<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\EvaluasiDiriSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="evaluasi-diri-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'guru_id') ?>

    <?= $form->field($model, 'tahun_akademik_id') ?>

    <?= $form->field($model, 'nilai_pedagogik') ?>

    <?= $form->field($model, 'nilai_profesional') ?>

    <?php // echo $form->field($model, 'nilai_kepribadian') ?>

    <?php // echo $form->field($model, 'nilai_sosial') ?>

    <?php // echo $form->field($model, 'rata_rata') ?>

    <?php // echo $form->field($model, 'catatan') ?>

    <?php // echo $form->field($model, 'created_at') ?>

    <?php // echo $form->field($model, 'updated_at') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
