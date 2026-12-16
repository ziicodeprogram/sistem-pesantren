<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\PembayaranSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="pembayaran-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'tagihan_id') ?>

    <?= $form->field($model, 'order_id') ?>

    <?= $form->field($model, 'nominal_bayar') ?>

    <?= $form->field($model, 'metode_pembayaran') ?>

    <?php // echo $form->field($model, 'status_transaksi') ?>

    <?php // echo $form->field($model, 'waktu_bayar') ?>

    <?php // echo $form->field($model, 'url_pembayaran') ?>

    <?php // echo $form->field($model, 'created_at') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
