<?php
use yii\helpers\Html;
use yii\helpers\Url;

$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

$this->title = 'Catat Pengeluaran Baru';
$this->params['breadcrumbs'][] = ['label' => 'Buku Pengeluaran', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="pengeluaran-create row justify-content-center">
    <div class="col-md-8">
        
        <div class="card shadow-lg border-0" style="border-radius: 12px; border-top: 4px solid #dc3545 !important;">
            <div class="card-header bg-white py-3">
                <h4 class="font-weight-bold text-dark mb-0"><i class="fas fa-edit text-danger mr-2"></i> Form Bukti Pengeluaran Kas</h4>
            </div>

            <form method="POST" action="<?= Url::to(['create']) ?>">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                
                <div class="card-body p-4">
                    
                    <?php if ($isPusat): ?>
                    <?php
                    $pesantrenId = \common\models\User::resolvePesantrenUnitId();
                    $allUnits = \common\models\UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
                    ?>
                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-secondary">Beban Unit Pendidikan:</label>
                        <select name="kategori_unit" class="form-control form-control-lg" required>
                            <option value="">-- Pilih Unit Yang Mengeluarkan Uang --</option>
                            <?php if (!$isPesantrenOnly): ?>
                                <option value="Yayasan / Pusat"><?= $isSekolahOnly ? 'Pusat Sekolah / Yayasan' : 'Yayasan / Pusat' ?></option>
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
                        <!-- Jika Bendahara Unit, Unit otomatis terkunci -->
                        <div class="alert alert-info shadow-sm mb-4" style="border-radius: 8px;">
                            <i class="fas fa-school mr-1"></i> Mode Kasir: <b>Unit <?= Html::encode($unitAktif) ?></b>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 form-group mb-4">
                            <label class="font-weight-bold text-secondary">Tanggal Pengeluaran:</label>
                            <input type="date" name="tanggal" class="form-control form-control-lg" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        
                        <div class="col-md-6 form-group mb-4">
                            <label class="font-weight-bold text-secondary">Kategori Pengeluaran:</label>
                            <select name="jenis_pengeluaran" class="form-control form-control-lg font-weight-bold" required>
                                <option value="">-- Pilih Kategori --</option>
                                <optgroup label="💼 BEBAN PEGAWAI">
                                    <option value="Penggajian Guru">Penggajian Guru (HR/Bisyaroh)</option>
                                    <option value="Gaji Karyawan / Staf">Gaji Karyawan / Staf</option>
                                    <option value="Tunjangan / Bonus">Tunjangan / Bonus</option>
                                </optgroup>
                                <optgroup label="🏢 BEBAN OPERASIONAL">
                                    <option value="Listrik, Air & Internet">Listrik, Air & Internet (Wifi)</option>
                                    <option value="ATK & Fotokopi">ATK & Fotokopi</option>
                                    <option value="Konsumsi & Dapur">Konsumsi & Belanja Dapur</option>
                                    <option value="Perbaikan & Pemeliharaan">Perbaikan Fasilitas / Tukang</option>
                                    <option value="Kegiatan Santri / Sekolah">Kegiatan Santri / Sekolah</option>
                                </optgroup>
                                <optgroup label="Lainnya">
                                    <option value="Pengeluaran Tak Terduga">Lainnya / Tak Terduga</option>
                                </optgroup>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-secondary">Nominal (Rp):</label>
                        <input type="number" name="nominal" class="form-control form-control-lg font-weight-bold text-danger" style="font-size: 1.5rem;" placeholder="Contoh: 1500000" required min="500">
                    </div>

                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-secondary">Keterangan / Rincian Tambahan:</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Pembayaran Gaji Ustadz Satrio bulan Agustus + Tunjangan Wali Kelas..." required></textarea>
                    </div>

                </div>

                <div class="card-footer bg-light border-0 d-flex justify-content-between p-3" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <a href="<?= Url::to(['index']) ?>" class="btn btn-default rounded-pill px-4 font-weight-bold">Batal</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 font-weight-bold shadow-sm">
                        <i class="fas fa-save mr-1"></i> Simpan Pengeluaran
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
