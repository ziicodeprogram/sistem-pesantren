<?php

use common\models\TahfidzSetoran;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\TahfidzSetoran */
/* @var $santriList array */
/* @var $ustadzList array */

$juzOptions = [];
for ($j = 1; $j <= 30; $j++) {
    $juzOptions[$j] = 'Juz ' . $j;
}
?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Filter Cepat Nama / NIS Santri</label>
                <input type="text" id="tahfidz-santri-search" class="form-control form-control-sm mb-2" placeholder="Ketik nama atau NIS untuk menyaring daftar santri...">
                <?= $form->field($model, 'santri_id')->dropDownList($santriList, [
                    'prompt' => '-- Pilih Santri --',
                    'class' => 'form-select',
                    'id' => 'tahfidz-santri-select',
                ]) ?>
            </div>

            <div class="col-md-6">
                <?= $form->field($model, 'ustadz_id')->dropDownList($ustadzList, [
                    'prompt' => '-- Pilih Ustadz / Pembimbing (Opsional) --',
                    'class' => 'form-select',
                ]) ?>

                <div class="row g-2 mt-1">
                    <div class="col-6">
                        <?= $form->field($model, 'tanggal')->input('date', ['class' => 'form-control']) ?>
                    </div>
                    <div class="col-6">
                        <?= $form->field($model, 'jenis')->dropDownList(TahfidzSetoran::getJenisOptions(), [
                            'class' => 'form-select',
                        ]) ?>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <?= $form->field($model, 'juz')->dropDownList($juzOptions, [
                    'class' => 'form-select',
                ]) ?>
            </div>

            <div class="col-md-5">
                <?= $form->field($model, 'surah')->textInput([
                    'maxlength' => 100,
                    'class' => 'form-control',
                    'placeholder' => 'Contoh: Al-Baqarah / An-Naba',
                ]) ?>
            </div>

            <div class="col-md-2">
                <?= $form->field($model, 'ayat_mulai')->input('number', [
                    'min' => 1,
                    'class' => 'form-control',
                    'placeholder' => '1',
                ]) ?>
            </div>

            <div class="col-md-2">
                <?= $form->field($model, 'ayat_selesai')->input('number', [
                    'min' => 1,
                    'class' => 'form-control',
                    'placeholder' => '20',
                ]) ?>
            </div>

            <div class="col-md-4">
                <?= $form->field($model, 'predikat')->dropDownList(TahfidzSetoran::getPredikatOptions(), [
                    'class' => 'form-select',
                ]) ?>
            </div>

            <div class="col-md-8">
                <?= $form->field($model, 'catatan')->textarea([
                    'rows' => 2,
                    'class' => 'form-control',
                    'placeholder' => 'Catatan tajwid, kelancaran, atau target setoran berikutnya...',
                ]) ?>
            </div>
        </div>

        <div class="mt-4 d-flex justify-content-end gap-2">
            <?= Html::a('Batal', ['index'], ['class' => 'btn btn-light border']) ?>
            <?= Html::submitButton('<i class="fas fa-save me-1"></i> Simpan Setoran', ['class' => 'btn btn-success fw-semibold px-4']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

<?php
$js = <<<JS
(function() {
    var searchInput = document.getElementById('tahfidz-santri-search');
    var selectEl = document.getElementById('tahfidz-santri-select');
    if (!searchInput || !selectEl) return;
    var allOptions = Array.prototype.slice.call(selectEl.options).map(function(opt) {
        return { value: opt.value, text: opt.text };
    });
    searchInput.addEventListener('input', function() {
        var term = this.value.toLowerCase().trim();
        var currentVal = selectEl.value;
        selectEl.innerHTML = '';
        allOptions.forEach(function(item) {
            if (item.value === '' || term === '' || item.text.toLowerCase().indexOf(term) !== -1 || item.value === currentVal) {
                var opt = document.createElement('option');
                opt.value = item.value;
                opt.text = item.text;
                if (item.value === currentVal) opt.selected = true;
                selectEl.appendChild(opt);
            }
        });
    });
})();
JS;
$this->registerJs($js);
?>
