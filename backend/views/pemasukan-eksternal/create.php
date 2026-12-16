<?php
use yii\helpers\Html;
use yii\helpers\Url;

$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

$this->title = 'Catat Pemasukan Eksternal';
?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-lg border-0" style="border-radius: 12px; border-top: 4px solid #007bff !important;">
            <div class="card-header bg-white py-3"><h4 class="font-weight-bold text-dark m-0"><i class="fas fa-plus-circle text-primary mr-2"></i> <?= $this->title ?></h4></div>
            
            <form method="POST" action="<?= Url::to(['create']) ?>">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                <div class="card-body p-4">

                    <?php if ($isPusat): ?>
                    <?php
                    $pesantrenId = \common\models\User::resolvePesantrenUnitId();
                    $allUnits = \common\models\UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
                    ?>
                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-secondary">Dana Masuk Untuk Hak Unit:</label>
                        <select name="kategori_unit" class="form-control form-control-lg" required>
                            <option value="">-- Pilih Unit Pemilik Dana --</option>
                            <?php if (!$isPesantrenOnly): ?>
                                <option value="Yayasan / Pusat"><?= $isSekolahOnly ? 'Pusat Sekolah / Yayasan' : 'Yayasan / Pusat (Global)' ?></option>
                            <?php endif; ?>
                            <?php foreach ($allUnits as $u):
                                $nama = trim((string)$u->nama_unit);
                                $upper = strtoupper($nama);
                                $isPes = ((int)$u->id === $pesantrenId) || strpos($upper, 'MADIN') !== false || strpos($upper, 'DINIYAH') !== false || strpos($upper, 'PONDOK') !== false || strpos($upper, 'PESANTREN') !== false;
                                if ($isPesantrenOnly && !$isPes) continue;
                                if ($isSekolahOnly && $isPes) continue;
                                if ($isPes) { $val = 'Madin'; $lbl = 'Madin / Pesantren (' . $nama . ')'; }
                                elseif (preg_match('/\bMTS\b/i', $nama)) { $val = 'MTs'; $lbl = $nama; }
                                elseif (preg_match('/\bMA\b/i', $nama)) { $val = 'MA'; $lbl = $nama; }
                                else { $val = $nama; $lbl = $nama; }
                            ?>
                                <option value="<?= Html::encode($val) ?>" <?= ($isPesantrenOnly && $isPes) ? 'selected' : '' ?>><?= Html::encode($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                        <div class="alert alert-info shadow-sm mb-4" style="border-radius: 8px;">
                            <i class="fas fa-school mr-1"></i> Pencatatan Dana BOS/Donasi untuk Hak <b>Unit <?= Html::encode($unitAktif) ?></b>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 form-group mb-4">
                            <label class="font-weight-bold text-secondary">Tanggal Pemasukan:</label>
                            <input type="date" name="tanggal" class="form-control form-control-lg" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6 form-group mb-4">
                            <label class="font-weight-bold text-secondary">Sumber Dana:</label>
                            <select name="sumber" class="form-control form-control-lg font-weight-bold" required>
                                <option value="">-- Pilih Sumber --</option>
                                <option value="Dana BOS">Dana BOS</option>
                                <option value="Bantuan Pemerintah / Pemda">Bantuan Pemerintah / Pemda</option>
                                <option value="Donatur / CSR">Donatur / CSR</option>
                                <option value="Infaq / Sedekah Bebas">Infaq / Sedekah Bebas</option>
                                <option value="Lainnya">Lainnya...</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-secondary">Nominal Masuk (Rp):</label>
                        <input type="number" name="nominal" class="form-control form-control-lg font-weight-bold text-success" style="font-size: 1.5rem;" required min="1000">
                    </div>
                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-secondary">Keterangan Rinci:</label>
                        <textarea name="keterangan" class="form-control" rows="3" required placeholder="Contoh: Pencairan Dana BOS Tahap 2 Tahun 2026..."></textarea>
                    </div>
                </div>
                <div class="card-footer bg-light border-0 text-right p-3">
                    <button type="submit" class="btn btn-primary rounded-pill px-5 font-weight-bold shadow-sm"><i class="fas fa-save mr-1"></i> Simpan Dana</button>
                </div>
            </form>
        </div>
    </div>
</div>