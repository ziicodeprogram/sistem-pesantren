<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\UnitPendidikan;
use common\models\Pengampu;

/* @var $this yii\web\View */
/* @var $model common\models\SesiAbsensi */
/* @var $form yii\widgets\ActiveForm */

$user = Yii::$app->user->identity;
$userRole = strtolower(trim((string)$user->role));
$isSuperadmin = ($user->role == 1 || $user->role === '1' || $userRole === 'admin' || $userRole === 'superadmin');
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : (isset($user->unit_id) ? $user->unit_id : null);
if (empty($userUnitId) && strpos($userRole, 'admin_') === 0) {
    $userUnitId = (int)substr($userRole, 6);
}

if (!$isSuperadmin && $userUnitId !== null && $model->isNewRecord) {
    $model->unit_id = $userUnitId;
}

// ========================================================
// DETEKSI PAKET LANGGANAN SAAS (SEKOLAH / PESANTREN / YAYASAN)
// ========================================================
$tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

$kategoriOptions = [];
if ($isSekolahOnly) {
    // 1. Paket Khusus Sekolah: Hanya Sesi Belajar Formal & MBG
    $kategoriOptions = [
        'Akademik' => 'Akademik (Sekolah / KBM)',
        'MBG' => 'Makan Bergizi Gratis (MBG Formal)'
    ];
} elseif ($isPesantrenOnly) {
    // 2. Paket Khusus Pesantren: Hanya Sesi Asrama, Sholat Jamaah & Dapur Makan Santri
    $kategoriOptions = [
        'Makan' => 'Sesi Makan Santri (Dapur Pondok)',
        'Jamaah' => 'Shalat Berjamaah',
        'Pesantren' => 'Rutinan / Pengajian Asrama'
    ];
} else {
    // 3. Paket Yayasan: Gabungan Lengkap Berdasarkan Hak Akses Role
    if ($isSuperadmin) {
        $kategoriOptions = [
            'Akademik' => 'Akademik (Sekolah / KBM)',
            'MBG' => 'Makan Bergizi Gratis (MBG Formal)',
            'Makan' => 'Sesi Makan Santri (Dapur Pondok)',
            'Jamaah' => 'Shalat Berjamaah',
            'Pesantren' => 'Rutinan / Pengajian Asrama'
        ];
    } elseif (in_array($userRole, ['petugas_asrama', 'dapur', 'keamanan', 'piket_asrama'])) {
        $kategoriOptions = [
            'Makan' => 'Sesi Makan Santri (Dapur Pondok)',
            'Jamaah' => 'Shalat Berjamaah'
        ];
    } elseif ($userUnitId == 3 || in_array($userRole, ['admin_3', 'admin_pondok', 'pengasuh'])) { 
        $kategoriOptions = [
            'Makan' => 'Sesi Makan Santri (Dapur Pondok)',
            'Jamaah' => 'Shalat Berjamaah',
            'Pesantren' => 'Rutinan / Pengajian Asrama'
        ];
    } else {
        // Admin Formal (MTs / MA / MI / Paud)
        $kategoriOptions = [
            'Akademik' => 'Akademik (Sekolah / KBM)',
            'MBG' => 'Makan Bergizi Gratis (MBG Formal)'
        ];
    }
}

if ($model->isNewRecord && empty($model->kategori)) {
    $model->kategori = array_key_first($kategoriOptions);
}

// Default hari rutinan
if ($model->isNewRecord && empty($model->hari_rutinan)) {
    $model->hari_rutinan = 'Setiap Hari';
}

$queryPengampu = Pengampu::find();
if (!$isSuperadmin && $userUnitId !== null) {
    $queryPengampu->where(['unit_id' => $userUnitId]);
}
$dataPengampu = ArrayHelper::map($queryPengampu->all(), 'id', function($m) {
    return ($m->mataPelajaran ? $m->mataPelajaran->nama_mapel : 'No Mapel') . ' - ' . 
           ($m->guru ? $m->guru->nama_lengkap : 'No Guru') . ' (' . 
           ($m->kelas ? $m->kelas->nama_kelas : 'No Kelas') . ')';
});
?>

<div class="sesi-absensi-form">
    <?php $form = ActiveForm::begin([
        'id' => 'form-sesi-absensi',
        'enableClientValidation' => false,
        'options' => ['novalidate' => true]
    ]); ?>
    <div class="row">
        <div class="col-md-7">
            <div class="card card-outline card-primary shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h3 class="card-title m-0 font-weight-bold text-primary">
                        <i class="fas fa-edit mr-1"></i> Informasi Kegiatan Sesi
                    </h3>
                </div>
                <div class="card-body">
                    
                    <div class="form-group mb-4">
                        <label class="control-label font-weight-bold text-dark">Kategori Kegiatan</label>
                        <div class="p-3 border rounded bg-light">
                            <?= $form->field($model, 'kategori')->radioList($kategoriOptions, [
                                'item' => function($index, $label, $name, $checked, $value) {
                                    $check = $checked ? 'checked' : '';
                                    $icon = 'fa-mosque text-success';
                                    if ($value == 'Akademik') $icon = 'fa-graduation-cap text-primary';
                                    elseif ($value == 'MBG') $icon = 'fa-apple-alt text-danger';
                                    elseif ($value == 'Makan') $icon = 'fa-utensils text-warning';
                                    elseif ($value == 'Jamaah') $icon = 'fa-praying-hands text-info';

                                    return "<label class='radio-inline mr-3 mb-2 font-weight-bold' style='cursor:pointer;'>
                                                <input type='radio' name='{$name}' value='{$value}' {$check} class='mr-1'> 
                                                <i class='fas {$icon}'></i> {$label}
                                            </label>";
                                }
                            ])->label(false) ?>
                        </div>
                    </div>

                    <!-- 🌟 ALERT MODE OTOMATIS (TERSEMBUNYI) 🌟 -->
                    <div id="info-otomatis" class="alert alert-success shadow-sm mb-4" style="display: none; border-radius: 10px;">
                        <h6 class="font-weight-bold mb-1"><i class="fas fa-magic mr-1"></i> Mode Pintar Aktif!</h6>
                        <small>Nama Sesi, Hari, Tanggal, Jam Mulai & Selesai ditarik otomatis dari jadwal pengampu yang dipilih.</small>
                    </div>

                    <!-- 🌟 PRESET DROPDOWN NAMA SESI PINTAR 🌟 -->
                    <div id="box-preset-nama-sesi" class="form-group mb-3">
                        <label class="control-label font-weight-bold text-dark">
                            <i class="fas fa-list-ul text-primary mr-1"></i> Pilihan Cepat Nama Sesi (Template Siap Pakai)
                        </label>
                        <select id="select-preset-nama" class="form-control font-weight-bold" style="background-color: #f8fafc; border-color: #cbd5e1; height: 42px;">
                            <option value="">-- Pilih Template Nama Sesi --</option>
                            <optgroup label="🕌 Shalat Berjamaah Putra (Laki-laki)">
                                <option value="subuh_putra" data-kategori="Jamaah" data-nama="Shalat Subuh Putra" data-mulai="04:15" data-selesai="05:30" data-target="Jamaah Putra">Shalat Subuh Putra (04:15 - 05:30)</option>
                                <option value="dzuhur_putra" data-kategori="Jamaah" data-nama="Shalat Dzuhur Putra" data-mulai="11:45" data-selesai="13:00" data-target="Jamaah Putra">Shalat Dzuhur Putra (11:45 - 13:00)</option>
                                <option value="ashar_putra" data-kategori="Jamaah" data-nama="Shalat Ashar Putra" data-mulai="15:00" data-selesai="16:15" data-target="Jamaah Putra">Shalat Ashar Putra (15:00 - 16:15)</option>
                                <option value="maghrib_putra" data-kategori="Jamaah" data-nama="Shalat Maghrib Putra" data-mulai="17:40" data-selesai="18:45" data-target="Jamaah Putra">Shalat Maghrib Putra (17:40 - 18:45)</option>
                                <option value="isya_putra" data-kategori="Jamaah" data-nama="Shalat Isya Putra" data-mulai="19:00" data-selesai="20:15" data-target="Jamaah Putra">Shalat Isya Putra (19:00 - 20:15)</option>
                                <option value="jumat_putra" data-kategori="Jamaah" data-nama="Shalat Jumat Putra" data-mulai="11:30" data-selesai="13:00" data-target="Jamaah Putra">Shalat Jumat Putra (11:30 - 13:00)</option>
                                <option value="tarawih_putra" data-kategori="Jamaah" data-nama="Shalat Tarawih Putra" data-mulai="19:30" data-selesai="21:00" data-target="Jamaah Putra">Shalat Tarawih Putra (19:30 - 21:00)</option>
                            </optgroup>
                            <optgroup label="🧕 Shalat Berjamaah Putri (Perempuan)">
                                <option value="subuh_putri" data-kategori="Jamaah" data-nama="Shalat Subuh Putri" data-mulai="04:15" data-selesai="05:30" data-target="Jamaah Putri">Shalat Subuh Putri (04:15 - 05:30)</option>
                                <option value="dzuhur_putri" data-kategori="Jamaah" data-nama="Shalat Dzuhur Putri" data-mulai="11:45" data-selesai="13:00" data-target="Jamaah Putri">Shalat Dzuhur Putri (11:45 - 13:00)</option>
                                <option value="ashar_putri" data-kategori="Jamaah" data-nama="Shalat Ashar Putri" data-mulai="15:00" data-selesai="16:15" data-target="Jamaah Putri">Shalat Ashar Putri (15:00 - 16:15)</option>
                                <option value="maghrib_putri" data-kategori="Jamaah" data-nama="Shalat Maghrib Putri" data-mulai="17:40" data-selesai="18:45" data-target="Jamaah Putri">Shalat Maghrib Putri (17:40 - 18:45)</option>
                                <option value="isya_putri" data-kategori="Jamaah" data-nama="Shalat Isya Putri" data-mulai="19:00" data-selesai="20:15" data-target="Jamaah Putri">Shalat Isya Putri (19:00 - 20:15)</option>
                                <option value="tarawih_putri" data-kategori="Jamaah" data-nama="Shalat Tarawih Putri" data-mulai="19:30" data-selesai="21:00" data-target="Jamaah Putri">Shalat Tarawih Putri (19:30 - 21:00)</option>
                            </optgroup>
                            <optgroup label="🍲 Sesi Makan Santri (Dapur Pondok)">
                                <option value="makan_pagi" data-kategori="Makan" data-nama="Makan Pagi (Sarapan Pondok)" data-mulai="06:00" data-selesai="07:30" data-target="Semua Santri">Makan Pagi (Sarapan Pondok) (06:00 - 07:30)</option>
                                <option value="makan_siang" data-kategori="Makan" data-nama="Makan Siang Pondok" data-mulai="12:00" data-selesai="13:30" data-target="Semua Santri">Makan Siang Pondok (12:00 - 13:30)</option>
                                <option value="makan_malam" data-kategori="Makan" data-nama="Makan Malam Pondok" data-mulai="17:30" data-selesai="19:30" data-target="Semua Santri">Makan Malam Pondok (17:30 - 19:30)</option>
                                <option value="buka_puasa" data-kategori="Makan" data-nama="Ekstra / Buka Puasa Bersama" data-mulai="17:45" data-selesai="19:00" data-target="Semua Santri">Ekstra / Buka Puasa Bersama (17:45 - 19:00)</option>
                            </optgroup>
                            <optgroup label="🍱 Makan Bergizi Gratis (MBG Formal)">
                                <option value="mbg_pagi" data-kategori="MBG" data-nama="Makan Bergizi Gratis (MBG Pagi)" data-mulai="09:30" data-selesai="11:30" data-target="Semua Siswa Unit">Makan Bergizi Gratis (MBG Pagi) (09:30 - 11:30)</option>
                                <option value="mbg_siang" data-kategori="MBG" data-nama="Makan Bergizi Gratis (MBG Siang)" data-mulai="11:30" data-selesai="13:00" data-target="Semua Siswa Unit">Makan Bergizi Gratis (MBG Siang) (11:30 - 13:00)</option>
                                <option value="mbg_umum" data-kategori="MBG" data-nama="Makan Bergizi Gratis (MBG)" data-mulai="10:00" data-selesai="12:30" data-target="Semua Siswa Unit">Makan Bergizi Gratis (MBG) (10:00 - 12:30)</option>
                            </optgroup>
                            <optgroup label="📖 Rutinan & Pengajian Asrama">
                                <option value="kitab_kuning" data-kategori="Pesantren" data-nama="Kajian Kitab Kuning / Sorogan" data-mulai="19:30" data-selesai="21:00" data-target="Semua Komplek">Kajian Kitab Kuning / Sorogan (19:30 - 21:00)</option>
                                <option value="mujahadah" data-kategori="Pesantren" data-nama="Mujahadah & Istighotsah Rutin" data-mulai="05:30" data-selesai="06:30" data-target="Semua Komplek">Mujahadah & Istighotsah Rutin (05:30 - 06:30)</option>
                                <option value="tahfidz" data-kategori="Pesantren" data-nama="Kajian Tahfidz Al-Qur'an" data-mulai="16:00" data-selesai="17:15" data-target="Semua Komplek">Kajian Tahfidz Al-Qur'an (16:00 - 17:15)</option>
                                <option value="apel_senam" data-kategori="Pesantren" data-nama="Apel & Senam Santri" data-mulai="06:00" data-selesai="07:00" data-target="Semua Komplek">Apel & Senam Santri (06:00 - 07:00)</option>
                            </optgroup>
                            <option value="manual">-- Input Nama Sesi Manual --</option>
                        </select>
                        <small class="text-muted"><i class="fas fa-magic text-warning mr-1"></i> Memilih template otomatis mengisi nama sesi, jam masuk, target komplek, dan hari!</small>
                    </div>

                    <div id="box-nama-sesi">
                        <?= $form->field($model, 'nama_sesi')->textInput([
                            'id' => 'input-nama-sesi',
                            'maxlength' => true, 
                            'placeholder' => 'Misal: Makan Bergizi Gratis (MBG) / Makan Siang'
                        ])->label('Nama Sesi / Kegiatan') ?>
                    </div>

                    <!-- 🌟 HARI RUTINAN 🌟 -->
                    <div id="box-hari-rutinan">
                        <?= $form->field($model, 'hari_rutinan')->dropDownList([
                            'Setiap Hari' => 'Setiap Hari',
                            'Senin' => 'Senin', 'Selasa' => 'Selasa', 'Rabu' => 'Rabu', 'Kamis' => 'Kamis', 
                            'Jumat' => 'Jumat', 'Sabtu' => 'Sabtu', 'Minggu' => 'Minggu',
                            'Senin - Jumat' => 'Senin s/d Jumat', 'Sabtu - Minggu' => 'Sabtu & Minggu'
                        ], ['prompt' => '-- Pilih Hari Rutinan --']) ?>
                    </div>

                    <!-- 🌟 PEMILIHAN UNIT UNTUK KEGIATAN FORMAL (AKADEMIK & MBG) 🌟 -->
                    <div id="box-unit-formal" class="mt-3" style="display: none;">
                        <?php if ($isSuperadmin): ?>
                            <?= $form->field($model, 'unit_id')->dropDownList(
                                ArrayHelper::map(UnitPendidikan::find()->all(), 'id', 'nama_unit'),
                                ['prompt' => '-- Pilih Unit Pendidikan Formal --', 'id' => 'select-unit-id-formal']
                            ) ?>
                        <?php else: ?>
                            <div class="form-group">
                                <label class="control-label font-weight-bold">Unit Sekolah Formal</label>
                                <input type="text" class="form-control" value="<?= Html::encode($user->unit ? $user->unit->nama_unit : 'Otomatis Sesuai Akun Sekolah') ?>" disabled>
                            </div>
                            <?= $form->field($model, 'unit_id')->hiddenInput(['id' => 'hidden-unit-id-formal'])->label(false) ?>
                        <?php endif; ?>
                    </div>

                    <!-- DETAIL AKADEMIK (KHUSUS KBM JADWAL GURU) -->
                    <div id="box-akademik" class="mt-3 pt-3 border-top" style="display: none;">
                        <h5 class="font-weight-bold text-primary mb-3"><i class="fas fa-school mr-1"></i> Detail Pelajaran & Pengampu</h5>
                        
                        <?= $form->field($model, 'pengampu_id')->dropDownList($dataPengampu, [
                            'prompt' => '-- Pilih Jadwal (Sistem Akan Narik Hari & Jam Otomatis) --', 
                            'class' => 'form-control select2'
                        ]) ?>
                        
                        <div id="box-tanggal">
                            <?= $form->field($model, 'tanggal')->textInput(['type' => 'date']) ?>
                        </div>
                    </div>

                    <!-- DETAIL PESANTREN & MBG (TARGET PESERTA & DAPUR) -->
                    <div id="box-pesantren" class="mt-4 pt-3 border-top" style="display: none;">
                        <h5 class="font-weight-bold text-success mb-3" id="judul-box-pesantren">
                            <i class="fas fa-users-cog mr-1"></i> Pengaturan Target Peserta & Akses
                        </h5>

                        <div class="form-group" id="box-komplek-target">
                            <label class="control-label font-weight-bold text-dark">
                                Target Peserta Scanner
                            </label>
                            <?= Html::activeDropDownList($model, 'komplek_target', [
                                'Jamaah Putra' => '🕌 JAMAAH PUTRA — Khusus Santri Laki-laki',
                                'Jamaah Putri' => '🧕 JAMAAH PUTRI — Khusus Santri Perempuan',
                                'Semua Santri' => '🌐 SEMUA SANTRI — Santri Putra & Putri',
                            ], [
                                'class' => 'form-control font-weight-bold',
                                'id' => 'select-komplek-target',
                                'prompt' => '-- Pilih Target Peserta --'
                            ]) ?>
                        </div>

                        <!-- 🌟 PILIH UNIT DAPUR PONDOK (MENGGANTIKAN KOMPLEK UNTUK AKSES MAKAN) 🌟 -->
                        <div class="form-group" id="box-dapur-select" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="control-label font-weight-bold text-dark mb-0">
                                    <i class="fas fa-utensils text-warning mr-1"></i> Lokasi Unit Dapur Penyelenggara <span class="text-danger">*</span>
                                </label>
                                <?= Html::a('<i class="fas fa-cog mr-1"></i> Kelola / Tambah Dapur', ['/dapur/index'], [
                                    'class' => 'btn btn-xs btn-outline-warning text-dark font-weight-bold rounded-pill px-2',
                                    'target' => '_blank',
                                ]) ?>
                            </div>
                            <?= Html::activeDropDownList($model, 'dapur_id', \common\models\Dapur::getDropdownOptions(), [
                                'class' => 'form-control font-weight-bold text-dark',
                                'id' => 'select-dapur-id',
                                'prompt' => '-- Pilih Unit Dapur (Wajib untuk Sesi Makan) --'
                            ]) ?>
                            <small class="text-muted">
                                *Akses makan kini dikunci berdasarkan <b>Manajemen Dapur</b> (bukan komplek). Santri Dapur 1 tidak dapat mengambil jatah makan di Dapur 2 dan sebaliknya.
                            </small>
                        </div>

                        <!-- 🌟 KARTU INFORMASI ATURAN MBG FORMAL 🌟 -->
                        <div id="banner-aturan-mbg" class="alert alert-danger border-0 shadow-sm mt-3" style="display: none; border-radius: 10px; background: #fef2f2; border-left: 4px solid #ef4444 !important;">
                            <h6 class="font-weight-bold text-danger mb-1"><i class="fas fa-apple-alt mr-1"></i> Aturan Makan Bergizi Gratis (MBG Formal):</h6>
                            <p class="small text-dark mb-0">
                                • <b>Bukan Makan Pondok:</b> Berlaku bagi seluruh siswa aktif unit sekolah ini (Santri Mukim & Siswa Laju).<br>
                                • <b>Jatah 1x:</b> Setiap siswa hanya boleh mengambil 1 kali jatah MBG per hari.<br>
                                • Siswa dari unit sekolah lain otomatis ditolak oleh scanner.
                            </p>
                        </div>

                        <!-- 🌟 KARTU INFORMASI ATURAN MAKAN PONDOK 🌟 -->
                        <div id="banner-aturan-makan" class="alert alert-warning border-0 shadow-sm mt-3" style="display: none; border-radius: 10px; background: #fffbeb; border-left: 4px solid #f59e0b !important;">
                            <h6 class="font-weight-bold text-warning mb-1"><i class="fas fa-utensils mr-1"></i> Logika Makan Santri Asrama:</h6>
                            <p class="small text-dark mb-0">
                                • Berlaku bagi seluruh <b>Santri Mukim</b> yang terdaftar pada unit dapur terkait.<br>
                                • <b>Jatah 1x per sesi:</b> Santri hanya boleh mengambil 1 kali makan per sesi makan (Sarapan / Siang / Malam).<br>
                                • Santri non-mukim atau santri dari luar alokasi dapur akan otomatis ditolak oleh scanner.
                            </p>
                        </div>

                        <!-- 🌟 KARTU INFORMASI ATURAN JAMAAH 🌟 -->
                        <div id="banner-aturan-jamaah" class="alert alert-info border-0 shadow-sm mt-3" style="display: none; border-radius: 10px; background: #f0f9ff; border-left: 4px solid #0284c7 !important;">
                            <h6 class="font-weight-bold text-info mb-1"><i class="fas fa-mosque mr-1"></i> Logika Shalat Berjamaah:</h6>
                            <p class="small text-dark mb-0">
                                • <b>Jamaah Putra:</b> Khusus untuk santri laki-laki.<br>
                                • <b>Jamaah Putri:</b> Khusus untuk santri perempuan (santriwati yang tercatat haid otomatis izin).
                            </p>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card card-outline card-warning shadow-sm">
                <div class="card-header bg-white py-3">
                    <h3 class="card-title m-0 font-weight-bold text-warning">
                        <i class="far fa-clock mr-1"></i> Pengaturan Waktu & Status
                    </h3>
                </div>
                <div class="card-body">
                    <div id="box-waktu" class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'waktu_mulai')->textInput(['type' => 'time', 'id' => 'input-waktu-mulai']) ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'waktu_selesai')->textInput(['type' => 'time', 'id' => 'input-waktu-selesai']) ?>
                        </div>
                    </div>

                    <?= $form->field($model, 'status_aktif')->dropDownList([
                        1 => 'Aktif / Buka Scanner',
                        0 => 'Non-Aktif / Tutup'
                    ]) ?>

                    <div class="alert alert-light border small text-muted mt-3 mb-0" style="border-radius: 8px;">
                        <i class="fas fa-shield-alt text-success mr-1"></i> <b>Pengamanan Jatah:</b> Sistem secara otomatis mencegah pengambilan ganda (double take) dan memverifikasi batas hak siswa/santri.
                    </div>
                </div>
                <div class="card-footer bg-white py-3 border-top">
                    <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Sesi Absensi', ['class' => 'btn btn-primary btn-block font-weight-bold shadow-sm py-2']) ?>
                </div>
            </div>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php
$script = <<< JS
$(document).ready(function() {
    var templateData = {
        'MBG': [
            { nama: 'Makan Bergizi Gratis (MBG Pagi)', mulai: '09:30', selesai: '11:30', target: 'Semua Siswa Unit' },
            { nama: 'Makan Bergizi Gratis (MBG Siang)', mulai: '11:30', selesai: '13:00', target: 'Semua Siswa Unit' },
            { nama: 'Makan Bergizi Gratis (MBG)', mulai: '10:00', selesai: '12:30', target: 'Semua Siswa Unit' }
        ],
        'Makan': [
            { nama: 'Makan Pagi (Sarapan Pondok)', mulai: '06:00', selesai: '07:30', target: 'Semua Santri' },
            { nama: 'Makan Siang Pondok', mulai: '12:00', selesai: '13:30', target: 'Semua Santri' },
            { nama: 'Makan Malam Pondok', mulai: '17:30', selesai: '19:30', target: 'Semua Santri' },
            { nama: 'Ekstra / Buka Puasa Bersama', mulai: '17:45', selesai: '19:00', target: 'Semua Santri' }
        ],
        'Jamaah': [
            { nama: 'Shalat Subuh Berjamaah Putra', mulai: '04:15', selesai: '05:30', target: 'Jamaah Putra' },
            { nama: 'Shalat Dzuhur Berjamaah Putra', mulai: '11:45', selesai: '13:00', target: 'Jamaah Putra' },
            { nama: 'Shalat Ashar Berjamaah Putra', mulai: '15:00', selesai: '16:15', target: 'Jamaah Putra' },
            { nama: 'Shalat Maghrib Berjamaah Putra', mulai: '17:40', selesai: '18:45', target: 'Jamaah Putra' },
            { nama: 'Shalat Isya Berjamaah Putra', mulai: '19:00', selesai: '20:15', target: 'Jamaah Putra' },
            { nama: 'Shalat Jumat Berjamaah Putra', mulai: '11:30', selesai: '13:00', target: 'Jamaah Putra' },
            { nama: 'Shalat Tarawih Berjamaah Putra', mulai: '19:30', selesai: '21:00', target: 'Jamaah Putra' },
            { nama: 'Shalat Subuh Berjamaah Putri', mulai: '04:15', selesai: '05:30', target: 'Jamaah Putri' },
            { nama: 'Shalat Dzuhur Berjamaah Putri', mulai: '11:45', selesai: '13:00', target: 'Jamaah Putri' },
            { nama: 'Shalat Ashar Berjamaah Putri', mulai: '15:00', selesai: '16:15', target: 'Jamaah Putri' },
            { nama: 'Shalat Maghrib Berjamaah Putri', mulai: '17:40', selesai: '18:45', target: 'Jamaah Putri' },
            { nama: 'Shalat Isya Berjamaah Putri', mulai: '19:00', selesai: '20:15', target: 'Jamaah Putri' },
            { nama: 'Shalat Tarawih Berjamaah Putri', mulai: '19:30', selesai: '21:00', target: 'Jamaah Putri' }
        ],
        'Pesantren': [
            { nama: 'Kajian Kitab Kuning / Sorogan', mulai: '19:30', selesai: '21:00', target: 'Semua Santri' },
            { nama: 'Mujahadah & Istighotsah Rutin', mulai: '05:30', selesai: '06:30', target: 'Semua Santri' },
            { nama: 'Kajian Tahfidz Al-Qur\'an', mulai: '16:00', selesai: '17:15', target: 'Semua Santri' },
            { nama: 'Apel & Senam Santri', mulai: '06:00', selesai: '07:00', target: 'Semua Santri' }
        ]
    };

    var targetOptionsData = {
        'MBG': [
            { val: 'Semua Siswa Unit', label: '🍱 SELURUH SISWA UNIT (Santri Mukim & Siswa Laju)' }
        ],
        'Makan': [
            { val: 'Semua Santri', label: '🌐 SEMUA SANTRI MUKIM (Sesuai Alokasi Dapur)' }
        ],
        'Jamaah': [
            { val: 'Jamaah Putra', label: '🕌 JAMAAH PUTRA — Khusus Santri Laki-laki' },
            { val: 'Jamaah Putri', label: '🧕 JAMAAH PUTRI — Khusus Santri Perempuan' },
            { val: 'Semua Santri', label: '🌐 SEMUA SANTRI — Santri Putra & Putri' }
        ],
        'Pesantren': [
            { val: 'Semua Santri', label: '🌐 Semua Santri (Putra & Putri)' },
            { val: 'Jamaah Putra', label: '🕌 Khusus Santri Putra' },
            { val: 'Jamaah Putri', label: '🧕 Khusus Santri Putri' }
        ]
    };

    function updateTargetDropdown(kategori) {
        var currentTarget = $('#select-komplek-target').val();
        var options = targetOptionsData[kategori] || targetOptionsData['Pesantren'];
        var select = $('#select-komplek-target');
        select.empty();
        select.append('<option value="">-- Pilih Target Peserta / Komplek --</option>');
        
        var foundCurrent = false;
        $.each(options, function(i, opt) {
            var isSelected = (opt.val === currentTarget) ? 'selected' : '';
            if (opt.val === currentTarget) foundCurrent = true;
            select.append('<option value="' + opt.val + '" ' + isSelected + '>' + opt.label + '</option>');
        });

        if (!foundCurrent && options.length > 0) {
            select.val(options[0].val);
        }
    }

    function updatePresetDropdown(kategori) {
        var presetSelect = $('#select-preset-nama');
        
        if (kategori === 'Akademik') {
            $('#box-preset-nama-sesi').hide();
            return;
        }

        $('#box-preset-nama-sesi').show();
        presetSelect.empty();
        presetSelect.append('<option value="">-- Pilih Template Sesi ' + kategori + ' --</option>');
        
        var list = templateData[kategori] || [];
        $.each(list, function(i, item) {
            presetSelect.append('<option value="' + i + '" data-nama="' + item.nama + '" data-mulai="' + item.mulai + '" data-selesai="' + item.selesai + '" data-target="' + item.target + '">' + item.nama + ' (' + item.mulai + ' - ' + item.selesai + ')</option>');
        });
        presetSelect.append('<option value="manual">-- Input Nama Sesi Lainnya (Manual) --</option>');
    }

    $(document).on('change', '#select-preset-nama', function() {
        var opt = $(this).find(':selected');
        var nama = opt.data('nama');
        if (nama) {
            $('#input-nama-sesi').val(nama);
            if (opt.data('mulai')) $('#input-waktu-mulai').val(opt.data('mulai'));
            if (opt.data('selesai')) $('#input-waktu-selesai').val(opt.data('selesai'));
            if (opt.data('target')) $('#select-komplek-target').val(opt.data('target'));
            $('#sesiabsensi-hari_rutinan').val('Setiap Hari');
        } else if ($(this).val() === 'manual') {
            $('#input-nama-sesi').focus();
        }
    });

    function toggleInput() {
        var kategori = $("input[name='SesiAbsensi[kategori]']:checked").val() || $("input[name='SesiAbsensi[kategori]']").first().val();
        
        if (kategori === 'Akademik') {
            $('#box-unit-formal').show();
            $('#box-akademik').fadeIn('fast');
            $('#box-pesantren').hide();
            $('#box-preset-nama-sesi').hide();
            $('#banner-aturan-mbg').hide();
            $('#banner-aturan-makan').hide();
            $('#banner-aturan-jamaah').hide();
            
            var pengampuTerpilih = $('#sesiabsensi-pengampu_id').val();
            if (pengampuTerpilih) {
                $('#box-nama-sesi').slideUp();
                $('#box-hari-rutinan').slideUp();
                $('#box-tanggal').slideUp();
                $('#box-waktu').slideUp();
                $('#info-otomatis').slideDown();
            } else {
                $('#box-nama-sesi').slideDown();
                $('#box-hari-rutinan').slideDown();
                $('#box-tanggal').slideDown();
                $('#box-waktu').slideDown();
                $('#info-otomatis').slideUp();
            }
        } else if (kategori === 'MBG') {
            // MBG: Formal, bukan pengampu
            $('#box-unit-formal').show();
            $('#box-akademik').hide();
            $('#box-pesantren').fadeIn('fast');
            $('#box-tanggal').hide();
            $('#box-nama-sesi').show();
            $('#box-hari-rutinan').show();
            $('#box-waktu').show();
            $('#info-otomatis').hide();
            $('#sesiabsensi-pengampu_id').val(''); // HAPUS .trigger('change') AGAR TIDAK REKURSIF!

            updatePresetDropdown(kategori);
            updateTargetDropdown(kategori);

            $('#box-komplek-target').show();
            $('#box-dapur-select').hide();
            $('#banner-aturan-mbg').slideDown();
            $('#banner-aturan-makan').slideUp();
            $('#banner-aturan-jamaah').slideUp();
        } else {
            // Makan, Jamaah, Pesantren
            $('#box-unit-formal').hide();
            $('#box-akademik').hide();
            $('#box-pesantren').fadeIn('fast');
            
            $('#box-tanggal').hide();
            $('#box-nama-sesi').show();
            $('#box-hari-rutinan').show();
            $('#box-waktu').show();
            $('#info-otomatis').hide();
            $('#sesiabsensi-pengampu_id').val(''); // HAPUS .trigger('change') AGAR TIDAK REKURSIF!

            updatePresetDropdown(kategori);
            updateTargetDropdown(kategori);

            $('#banner-aturan-mbg').slideUp();
            if (kategori === 'Makan') {
                $('#box-komplek-target').hide();
                $('#box-dapur-select').slideDown();
                $('#banner-aturan-makan').slideDown();
                $('#banner-aturan-jamaah').slideUp();
            } else if (kategori === 'Jamaah') {
                $('#box-komplek-target').show();
                $('#box-dapur-select').slideUp();
                $('#banner-aturan-jamaah').slideDown();
                $('#banner-aturan-makan').slideUp();
            } else {
                $('#box-komplek-target').show();
                $('#box-dapur-select').slideUp();
                $('#banner-aturan-makan').slideUp();
                $('#banner-aturan-jamaah').slideUp();
            }
        }
    }
    
    // Jalankan pertama kali saat halaman dibuka
    toggleInput();
    
    // Tangani perubahan kategori radio (baik klik input maupun labelnya)
    $(document).on('change', "input[name='SesiAbsensi[kategori]']", function() { 
        toggleInput(); 
    });
    
    // Tangani jika ada perubahan jadwal pengampu di Akademik
    $(document).on('change', "#sesiabsensi-pengampu_id", function() { 
        var kategori = $("input[name='SesiAbsensi[kategori]']:checked").val();
        if (kategori === 'Akademik') {
            toggleInput(); 
        }
    });
});
JS;
$this->registerJs($script);
?>

<style>
    .form-group label { font-weight: 600; color: #334155; font-size: 14px; }
    .form-control { border-radius: 6px; font-size: 14px; }
    .card { border-radius: 12px; }
</style>