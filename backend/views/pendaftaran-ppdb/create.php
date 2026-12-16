<?php
$this->title = 'Formulir Pendaftaran PPDB';
$this->params['breadcrumbs'][] = ['label' => 'Dashboard PPDB', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="pendaftaran-ppdb-create">
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>