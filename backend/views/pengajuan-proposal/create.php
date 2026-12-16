<?php
$this->title = 'Buat Pengajuan Proposal Baru';
$this->params['breadcrumbs'][] = ['label' => 'Pengajuan Proposal', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="pengajuan-proposal-create">
    <?= $this->render('_form', [
        'model' => $model,
        'isSuperadmin' => $isSuperadmin ?? false,
    ]) ?>
</div>