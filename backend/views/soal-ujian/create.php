<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\SoalUjian $model */
/** @var common\models\Guru|null $guru */
/** @var bool $isPrivileged */

$this->title = 'Pengumpulan Naskah Soal UTS / UAS';
$this->params['breadcrumbs'][] = ['label' => 'Soal Ujian', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="soal-ujian-create">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fas fa-file-upload text-primary me-2"></i><?= Html::encode($this->title) ?>
            </h4>
            <p class="text-muted mb-0">Unggah berkas naskah soal ujian UTS, UAS, atau asesmen madrasah untuk ditelaah oleh tim kurikulum.</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar', ['index'], ['class' => 'btn btn-outline-secondary rounded-pill px-3 shadow-sm']) ?>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
        'guru' => $guru,
        'isPrivileged' => $isPrivileged,
    ]) ?>
</div>
