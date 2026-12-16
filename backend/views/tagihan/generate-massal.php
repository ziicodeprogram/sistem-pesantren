<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $dataUnit array */
/* @var $dataKelas array */
/* @var $dataAngkatan array */
/* @var $idUnitUser string */
/* @var $isPusat boolean */
/* @var $isUserMadin boolean */

// =========================================================================
// 🌟 1. LOGIKA HAK AKSES PINTAR 🌟
// =========================================================================
$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user->role ?? '')));

$isSuperAdmin     = ($user instanceof \common\models\User) ? $user->isSuperAdmin() : in_array($role, ['admin', 'superadmin', '1'], true);
$isBendaharaPusat = ($user instanceof \common\models\User) ? $user->isBendaharaPusat() : in_array($role, ['bendahara_pusat', 'bendahara'], true);
$isPusat          = ($isSuperAdmin || $isBendaharaPusat); // Mereka berdua adalah Dewa Pusat

// Pastikan variabel $isUserMadin ada (untuk jaga-jaga kalau lupa passing dari controller)
$isUserMadin = isset($isUserMadin) ? $isUserMadin : false;
$defaultMukimChecked = ($isUserMadin && !$isPusat);

// ========================================================
// DETEKSI PAKET LANGGANAN SAAS (SEKOLAH / PESANTREN / YAYASAN)
// ========================================================
$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

$this->title = 'Generate Tagihan Massal Kustom';
$this->params['breadcrumbs'][] = ['label' => 'Tagihan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="tagihan-generate-massal">
    <div class="row justify-content-center">
        <div class="col-md-9">
            
            <div class="card card-outline card-success shadow-lg" style="border-radius: 12px;">
                <div class="card-header bg-white py-3">
                    <h3 class="card-title font-weight-bold text-dark m-0">
                        <i class="fas fa-magic text-success mr-2"></i> Pemicu Tagihan Massal
                    </h3>
                </div>
                
                <?= Html::beginForm(['generate-massal'], 'post', ['autocomplete' => 'off', 'id' => 'form-massal']) ?>
                
                <div class="card-body p-4">
                    <div class="row">
                        <!-- KOLOM KIRI (Info Tagihan) -->
                        <div class="col-md-6 border-right pr-4">
                            <h6 class="font-weight-bold text-success mb-3 border-bottom pb-2"><i class="fas fa-receipt mr-1"></i> 1. Informasi Tagihan</h6>
                            
                            <div class="form-group mb-3">
                                <label class="text-secondary small font-weight-bold">Kategori Layanan <span class="text-danger">*</span></label>
                                <!-- 🌟 KUNCI DROPDOWN SESUAI PAKET LANGGANAN ATAU ROLE 🌟 -->
                                <select name="jenis_layanan" id="jenis_layanan" class="form-control font-weight-bold shadow-sm" required <?= ($isPesantrenOnly || $isSekolahOnly || ($isUserMadin && !$isPusat)) ? 'readonly style="pointer-events: none;"' : '' ?>>
                                    <?php if ($isPesantrenOnly): ?>
                                        <option value="Pesantren" selected>🕌 TAGIHAN PONDOK (MADIN)</option>
                                    <?php elseif ($isSekolahOnly): ?>
                                        <option value="Sekolah" selected>🏫 TAGIHAN SEKOLAH FORMAL</option>
                                    <?php elseif ($isPusat): ?>
                                        <option value="" disabled selected>-- Pilih Kategori Layanan --</option>
                                        <option value="Sekolah">🏫 TAGIHAN SEKOLAH FORMAL</option>
                                        <option value="Pesantren">🕌 TAGIHAN PONDOK (MADIN)</option>
                                    <?php elseif ($isUserMadin): ?>
                                        <!-- KHUSUS ADMIN MADIN: TERKUNCI KE PESANTREN -->
                                        <option value="Pesantren" selected>🕌 TAGIHAN PONDOK (MADIN)</option>
                                    <?php else: ?>
                                        <!-- KHUSUS SEKOLAH UMUM: TERKUNCI KE SEKOLAH -->
                                        <option value="Sekolah" selected>🏫 TAGIHAN UNIT PENDIDIKAN</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label class="text-secondary small font-weight-bold">Nama Tagihan <span class="text-danger">*</span></label>
                                <input type="text" name="nama_tagihan" class="form-control shadow-sm" placeholder="Cth: Uang Ujian / SPP" required>
                            </div>

                            <!-- 👇 FITUR PILIHAN PERIODE BULAN & TAHUN 👇 -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="text-secondary small font-weight-bold">Periode Bulan</label>
                                    <select name="periode_bulan" class="form-control shadow-sm">
                                        <option value="">-- Tanpa Bulan --</option>
                                        <?php 
                                            $bulans = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                                            foreach($bulans as $b) { echo "<option value='$b'>$b</option>"; }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-secondary small font-weight-bold">Tahun Panjang</label>
                                    <select name="periode_tahun" class="form-control shadow-sm">
                                        <option value="">-- Tanpa Tahun --</option>
                                        <?php 
                                            $tahunSekarang = date('Y');
                                            $tahunAkhir = $tahunSekarang + 10;
                                            for ($i = 2023; $i <= $tahunAkhir; $i++) {
                                                echo "<option value='{$i}'>{$i}</option>";
                                            }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group mb-3">
                                <label class="text-secondary small font-weight-bold">Nominal Tagihan <span class="text-danger">*</span></label>
                                <div class="input-group shadow-sm">
                                    <div class="input-group-prepend"><span class="input-group-text font-weight-bold bg-light">Rp</span></div>
                                    <input type="number" name="nominal" class="form-control font-weight-bold text-success" required>
                                </div>
                            </div>

                            <div class="form-group mb-4">
                                <label class="text-secondary small font-weight-bold">Batas Jatuh Tempo <span class="text-danger">*</span></label>
                                <input type="date" name="jatuh_tempo" class="form-control shadow-sm" required>
                            </div>
                        </div>

                        <!-- KOLOM KANAN (Filter Target Sasaran) -->
                        <div class="col-md-6 pl-4">
                            <h6 class="font-weight-bold text-info mb-3 border-bottom pb-2"><i class="fas fa-filter mr-1"></i> 2. Target Sasaran Generasi</h6>
                            
                            <!-- 🌟 FIX: ALERT OTOMATIS MUNCUL BUAT MADIN 🌟 -->
                            <div id="alert-madin" class="alert alert-info text-sm shadow-sm" style="display: <?= ($isPesantrenOnly || ($isUserMadin && !$isPusat)) ? 'block' : 'none' ?>; border-radius: 8px;">
                                <i class="fas fa-info-circle mr-1"></i> <b>Tagihan Pesantren Aktif!</b><br>
                                Seluruh uang masuk pembukuan <b>MADIN / KEPONDOKAN</b>.
                            </div>

                            <div class="form-group mb-3">
                                <label class="text-secondary small font-weight-bold">Target Unit Pendidikan</label>
                                <?php if ($isPesantrenOnly): ?>
                                    <?= Html::dropDownList('unit_id', 3, $dataUnit, [
                                        'id' => 'filter_unit',
                                        'class' => 'form-control font-weight-bold bg-light shadow-sm',
                                        'readonly' => true,
                                        'style' => 'pointer-events: none;'
                                    ]) ?>
                                    <small class="text-success"><i class="fas fa-check-circle mt-1"></i> Otomatis terisi unit Pesantren/Madin.</small>
                                <?php elseif ($isPusat): ?>
                                    <?= Html::dropDownList('unit_id', null, $dataUnit, [
                                        'id' => 'filter_unit',
                                        'prompt' => $isSekolahOnly ? '-- Pilih Unit Sekolah (MTs / MA) --' : '-- Pilih Unit Pendidikan --', 
                                        'class' => 'form-control font-weight-bold shadow-sm'
                                    ]) ?>
                                <?php else: ?>
                                    <?= Html::dropDownList('unit_id', $idUnitUser, $dataUnit, [
                                        'id' => 'filter_unit',
                                        'class' => 'form-control font-weight-bold bg-light shadow-sm',
                                        'readonly' => true,
                                        'style' => 'pointer-events: none;'
                                    ]) ?>
                                    <small class="text-danger"><i class="fas fa-lock mt-1"></i> Terkunci khusus untuk unit Anda.</small>
                                <?php endif; ?>
                            </div>

                            <!-- 🌟 TOMBOL FILTER MUKIM/LAJU MASSAL BERDASARKAN PAKET 🌟 -->
                            <div class="form-group mb-3">
                                <label class="text-secondary small font-weight-bold">Kategori Status Santri / Siswa</label>
                                <?php if ($isPesantrenOnly): ?>
                                    <!-- Paket Pesantren: Semua Mukim, tidak perlu opsi laju -->
                                    <input type="hidden" name="filter_status_santri" value="all">
                                    <div class="p-2 border rounded shadow-sm bg-light d-flex align-items-center">
                                        <span class="badge badge-success px-2 py-1"><i class="fas fa-mosque mr-1"></i> Semua Santri Mukim</span>
                                        <small class="text-muted ml-2">Paket Pesantren: Tagihan massal dibuat untuk seluruh santri berasrama.</small>
                                    </div>
                                <?php elseif ($isSekolahOnly): ?>
                                    <!-- Paket Sekolah: Semua Laju, tidak perlu opsi mukim -->
                                    <input type="hidden" name="filter_status_santri" value="all">
                                    <div class="p-2 border rounded shadow-sm bg-light d-flex align-items-center">
                                        <span class="badge badge-primary px-2 py-1"><i class="fas fa-school mr-1"></i> Semua Siswa Laju</span>
                                        <small class="text-muted ml-2">Paket Sekolah: Tagihan massal dibuat untuk seluruh siswa sekolah formal.</small>
                                    </div>
                                <?php else: ?>
                                    <!-- Paket Yayasan: Hanya di sini relevan memilih Semua vs Mukim vs Laju -->
                                    <div class="p-2 border rounded shadow-sm" style="background-color: #f8f9fa;">
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="gen-all" name="filter_status_santri" class="custom-control-input" value="all" <?= !$defaultMukimChecked ? 'checked' : '' ?>>
                                            <label class="custom-control-label text-dark" for="gen-all">Semua</label>
                                        </div>
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="gen-mukim" name="filter_status_santri" class="custom-control-input" value="mukim" <?= $defaultMukimChecked ? 'checked' : '' ?>>
                                            <label class="custom-control-label text-success font-weight-bold" for="gen-mukim">Mukim (Asrama)</label>
                                        </div>
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="gen-laju" name="filter_status_santri" class="custom-control-input" value="laju">
                                            <label class="custom-control-label text-primary font-weight-bold" for="gen-laju">Laju (Sekolah Saja)</label>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group mb-3">
                                <label class="text-secondary small font-weight-bold">Hanya Untuk Kelas (Opsional)</label>
                                <?= Html::dropDownList('kelas_id', null, $dataKelas, [
                                    'prompt' => '-- Semua Kelas --', 
                                    'class' => 'form-control shadow-sm'
                                ]) ?>
                            </div>

                            <div class="form-group mb-3">
                                <label class="text-secondary small font-weight-bold">Hanya Angkatan (Opsional)</label>
                                <?= Html::dropDownList('angkatan', null, $dataAngkatan, [
                                    'prompt' => '-- Semua Angkatan --', 
                                    'class' => 'form-control shadow-sm'
                                ]) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-light border-0 d-flex justify-content-between p-3" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Batal', ['index'], ['class' => 'btn btn-default border rounded-pill px-4 font-weight-bold shadow-sm']) ?>
                    <button type="submit" class="btn btn-success rounded-pill px-4 font-weight-bold shadow-sm" onclick="return confirm('Pastikan filter data sudah benar. Tagihan akan dikirimkan secara massal. Lanjutkan?');">
                        <i class="fas fa-rocket mr-1"></i> Jalankan Autopilot
                    </button>
                </div>

                <?= Html::endForm() ?>
            </div>

        </div>
    </div>
</div>

<?php if ($isPusat): ?>
<!-- Javascript ini hanya akan berjalan jika login sebagai Super Admin / Bendahara Pusat -->
<?php
$js = <<<JS
    $('#jenis_layanan').on('change', function() {
        var kategori = $(this).val();
        if (kategori === 'Pesantren') {
            $('#filter_unit').val('').prop('disabled', true);
            $('#gen-mukim').prop('checked', true);
            $('#alert-madin').slideDown();
        } else {
            $('#filter_unit').prop('disabled', false);
            $('#gen-all').prop('checked', true);
            $('#alert-madin').slideUp();
        }
    });
JS;
$this->registerJs($js);
?>
<?php endif; ?>