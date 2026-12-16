<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $santris common\models\Santri[] */
/* @var $komplekOptions array */
/* @var $dapurOptions array */
/* @var $tingkatanOptions array */
/* @var $q string */
/* @var $filterKomplek string */
/* @var $filterDapur string */

$this->title = 'Penempatan Massal Santri (Asrama, Dapur & Al-Qur\'an)';
$this->params['breadcrumbs'][] = ['label' => 'Data Santri', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Penempatan Massal';
?>

<div class="santri-bulk-penempatan">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1 text-success">
                <i class="fas fa-layer-group me-2"></i><?= Html::encode($this->title) ?>
            </h4>
            <p class="text-muted small mb-0">Atur Komplek, Kamar, Dapur Makan, dan Tingkatan Al-Qur'an untuk banyak santri aktif sekaligus.</p>
        </div>
        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali ke Data Santri', ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
    </div>

    <!-- Filter Pencarian -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= Url::to(['bulk-penempatan']) ?>" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Cari Nama / NIS / Kamar</label>
                    <input type="text" name="q" value="<?= Html::encode($q) ?>" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Filter Komplek</label>
                    <?= Html::dropDownList('filter_komplek', $filterKomplek, $komplekOptions, [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Semua Komplek --',
                    ]) ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Filter Dapur</label>
                    <?= Html::dropDownList('filter_dapur', $filterDapur, $dapurOptions, [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Semua Dapur --',
                    ]) ?>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-search me-1"></i> Cari</button>
                    <?= Html::a('<i class="fas fa-undo"></i>', ['bulk-penempatan'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Form Penempatan Massal -->
    <?= Html::beginForm(['bulk-penempatan'], 'post') ?>
    <div class="card border-0 shadow-sm mb-3 border-start border-4 border-success">
        <div class="card-header bg-white fw-bold text-success">
            <i class="fas fa-sliders-h me-1"></i> Atur Nilai Penempatan Tujuan (Kosongkan kolom yang tidak ingin diubah)
        </div>
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Komplek Asrama</label>
                    <?= Html::dropDownList('komplek', '', $komplekOptions, [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Tidak Diubah --',
                    ]) ?>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Kamar</label>
                    <input type="text" name="kamar" class="form-control form-control-sm" placeholder="Misal: A-01">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Dapur Makan</label>
                    <?= Html::dropDownList('dapur_id', '', $dapurOptions, [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Tidak Diubah --',
                    ]) ?>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Tingkatan Al-Qur'an</label>
                    <?= Html::dropDownList('tingkatan_quran', '', $tingkatanOptions, [
                        'class' => 'form-select form-select-sm',
                        'prompt' => '-- Tidak Diubah --',
                    ]) ?>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold" onclick="return confirm('Terapkan penempatan ke seluruh santri yang dicentang?');">
                        <i class="fas fa-check-double me-1"></i> Terapkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Santri -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Daftar Santri Aktif (Menampilkan <?= count($santris) ?> data)</span>
            <span class="small text-muted">Centang santri yang ingin ditempatkan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="check-all-santri" class="form-check-input">
                        </th>
                        <th>NIS</th>
                        <th>Nama Lengkap</th>
                        <th>Komplek</th>
                        <th>Kamar</th>
                        <th>Dapur</th>
                        <th>Tingkatan Al-Qur'an</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($santris)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Tidak ada data santri aktif yang sesuai filter.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($santris as $s): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selection[]" value="<?= (int)$s->id ?>" class="form-check-input santri-checkbox">
                                </td>
                                <td class="text-nowrap"><?= Html::encode($s->nis) ?></td>
                                <td class="fw-semibold"><?= Html::encode($s->nama_lengkap) ?></td>
                                <td><?= Html::encode($s->komplek ?: '-') ?></td>
                                <td><?= Html::encode($s->kamar ?: '-') ?></td>
                                <td><?= Html::encode($s->dapur ? $s->dapur->nama_dapur : '-') ?></td>
                                <td><?= Html::encode($s->tingkatan_quran ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?= Html::endForm() ?>
</div>

<?php
$js = <<<JS
document.getElementById('check-all-santri')?.addEventListener('change', function() {
    var checked = this.checked;
    document.querySelectorAll('.santri-checkbox').forEach(function(cb) {
        cb.checked = checked;
    });
});
JS;
$this->registerJs($js);
?>
