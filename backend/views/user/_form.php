<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;

// 1. Ambil konteks langganan tenant saat ini
$tenantManager = Yii::$app->tenantManager ?? null;
$planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
$isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
$isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
$isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

$hasKantin = $tenantManager ? $tenantManager->hasFeature('kantin') : true;
$hasDapur = $tenantManager ? $tenantManager->hasFeature('dapur') : true;
$hasAsrama = $tenantManager ? $tenantManager->hasFeature('asrama') : true;
$hasKeamanan = $tenantManager ? ($tenantManager->hasFeature('kamtib_takzir') || $tenantManager->hasFeature('keamanan') || $tenantManager->hasFeature('santri_pulang')) : true;

// 2. Ambil Unit Pendidikan yang sesuai dengan paket langganan
$unitsQuery = \common\models\UnitPendidikan::find()->orderBy(['id' => SORT_ASC]);
if ($isPesantrenOnly) {
    // Hanya unit Pesantren / Madin (ID 3 atau jenjang Diniyah/Pesantren)
    $unitsQuery->andWhere(['or', ['id' => 3], ['like', 'LOWER(nama_unit)', 'madin'], ['like', 'LOWER(nama_unit)', 'diniyah'], ['like', 'LOWER(nama_unit)', 'pesantren']]);
} elseif ($isSekolahOnly) {
    // Hanya unit sekolah formal (bukan Madin / ID 3)
    $unitsQuery->andWhere(['not', ['id' => 3]])
               ->andWhere(['not', ['like', 'LOWER(nama_unit)', 'madin']])
               ->andWhere(['not', ['like', 'LOWER(nama_unit)', 'pesantren']]);
}
$units = $unitsQuery->all();

// 3. 🌟 SUSUN DAFTAR ROLE DINAMIS SESUAI PAKET LANGGANAN (BEBAS BOCOR ROLE) 🌟
$listRole = [];

// Grup 1: Pimpinan & Administrator Pusat
$pimpinanRoles = [
    'admin' => $isSekolahOnly ? 'Super Administrator (Akses Penuh SIAKAD Sekolah)' : ($isPesantrenOnly ? 'Super Administrator (Akses Penuh SIM Pesantren)' : 'Super Administrator (Akses Penuh Keseluruhan Sistem)'),
];
if (!$isSekolahOnly) {
    $pimpinanRoles['pengasuh'] = 'Pimpinan / Pengasuh Pondok Pesantren (Dashboard VIP, Monitor Kehadiran Live & Asisten AI)';
}
$pimpinanRoles['kepala'] = $isPesantrenOnly ? 'Kepala Madrasah Diniyah / Pondok' : 'Kepala Madrasah / Kepala Unit';
$pimpinanRoles['bendahara_pusat'] = $isPesantrenOnly ? 'Bendahara Utama Pesantren' : ($isSekolahOnly ? 'Bendahara Sekolah / Lembaga' : 'Bendahara Pusat / Yayasan (Mantau Keuangan Semua Unit)');
$listRole['Pimpinan & Administrator Pusat'] = $pimpinanRoles;

// Grup 2: Unit Admin & Bendahara
$adminUnitRoles = [];
$bendaharaUnitRoles = [];
foreach ($units as $u) {
    $adminUnitRoles['admin_' . $u->id] = 'Admin ' . $u->nama_unit . ' (Akademik ' . $u->nama_unit . ')';
    $bendaharaUnitRoles['bendahara_' . $u->id] = 'Bendahara ' . $u->nama_unit . ' (Keuangan ' . $u->nama_unit . ')';
}
if (!$isSekolahOnly) {
    $adminUnitRoles['admin_pondok'] = 'Admin Pondok / Kesantrian (Data Pondok & Asrama)';
    $bendaharaUnitRoles['bendahara_pondok'] = 'Bendahara Pondok / Asrama (Keuangan Pesantren)';
}
if (!empty($adminUnitRoles)) {
    $listRole['Administrator Akademik Unit'] = $adminUnitRoles;
}
if (!empty($bendaharaUnitRoles)) {
    $listRole['Bendahara Keuangan Unit'] = $bendaharaUnitRoles;
}

// Grup 3: Keamanan & Asrama (Khusus Pesantren / Yayasan)
if (!$isSekolahOnly && ($hasAsrama || $hasKeamanan)) {
    $asramaRoles = [];
    if ($hasKeamanan) {
        $asramaRoles['keamanan'] = 'Petugas Keamanan / Kamtib (Pos Penjagaan, Izin Pulang, Buku Tamu, Takzir)';
    }
    if ($hasAsrama) {
        $asramaRoles['petugas_asrama'] = 'Petugas Asrama (Manajemen Kamar, Presensi Jamaah, Makan, Izin Haid)';
        $asramaRoles['petugas_komplek'] = 'Petugas Komplek Asrama (Absensi & Pengawasan Komplek)';
        $asramaRoles['piket_asrama'] = 'Petugas Piket Asrama Pondok';
    }
    if (!empty($asramaRoles)) {
        $listRole['Keamanan, Kamtib & Asrama Pondok'] = $asramaRoles;
    }
}

// Grup 4: Layanan, Konsumsi & Usaha Santri
$layananRoles = [];
if (!$isSekolahOnly && $hasDapur) {
    $layananRoles['dapur'] = 'Petugas Dapur & Konsumsi Makan Santri';
}
if ($hasKantin) {
    $layananRoles['kasir'] = 'Kasir Kantin Santri (Mesin Kasir & Belanja Santri)';
}
$layananRoles['uks'] = 'Petugas UKS / Kesehatan Santri';
if (!empty($layananRoles)) {
    $listRole['Layanan, Konsumsi & Usaha Santri'] = $layananRoles;
}

// Grup 5: Pendidik & Portal Pengguna
$portalRoles = [
    'guru' => $isPesantrenOnly ? 'Ustadz / Pengajar Madin & Al-Qur\'an' : 'Guru / Ustadz (Modul Ajar, Nilai & Jadwal Mengajar)',
    'editor_web' => 'Editor Website & Publikasi Berita Institusi',
    'walisantri' => $isSekolahOnly ? 'Wali Siswa / Orang Tua (Portal Monitoring Siswa)' : 'Wali Santri / Orang Tua (Portal Monitoring Santri)',
    'santri' => $isSekolahOnly ? 'Siswa (Portal Mandiri Siswa)' : 'Santri (Portal Mandiri Santri)',
];
$listRole['Pendidik & Portal Pengguna'] = $portalRoles;

// Fallback untuk existing user jika role legacy tidak ada di daftar aktif
if (!empty($model->role)) {
    $foundRole = false;
    foreach ($listRole as $groupRoles) {
        if (isset($groupRoles[$model->role])) {
            $foundRole = true;
            break;
        }
    }
    if (!$foundRole) {
        $listRole['Role Saat Ini (Tersimpan)'] = [$model->role => ucwords(str_replace('_', ' ', $model->role))];
    }
}

// 4. Ambil data guru untuk dropdown penautan (guru_id)
$dataGuru = ArrayHelper::map(\common\models\Guru::find()->all(), 'id', 'nama_lengkap');
?>

<div class="user-form">
    <?php $form = ActiveForm::begin(); ?>
    <div class="card card-outline card-primary shadow-sm" style="border-radius: 10px;">
        <div class="card-body">
            <div class="row">
                <!-- Kolom Kiri: Data Kredensial -->
                <div class="col-md-6">
                    <?= $form->field($model, 'username')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: bendaharamts / adminpusat'])->label('<i class="fas fa-user text-primary"></i> Username Login') ?>
                    <?= $form->field($model, 'email')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: email@pesantren.com'])->label('<i class="fas fa-envelope text-info"></i> Alamat Email') ?>
                    <?= $form->field($model, 'new_password')->passwordInput(['placeholder' => 'Minimal 8 Karakter (Kosongkan jika tidak ingin ubah password)'])->label('<i class="fas fa-lock text-warning"></i> Password') ?>
                    <?php if (!$model->isNewRecord): ?>
                        <?= $form->field($model, 'status')->dropDownList([
                            \common\models\User::STATUS_ACTIVE => 'Aktif',
                            \common\models\User::STATUS_INACTIVE => 'Non-Aktif',
                        ], ['class' => 'form-control shadow-sm'])->label('<i class="fas fa-toggle-on text-success"></i> Status Akun') ?>
                    <?php endif; ?>
                </div>

                <!-- Kolom Kanan: Pengaturan Hak Akses -->
                <div class="col-md-6">
                    <div class="alert alert-info shadow-sm py-2 px-3 mb-3">
                        <i class="fas fa-info-circle"></i> Pastikan memilih <b>Hak Akses</b> dengan benar sesuai jabatan pengguna.
                    </div>

                    <?= $form->field($model, 'role')->dropDownList($listRole, [
                        'prompt' => '-- Pilih Hak Akses (Role) --', 
                        'id' => 'user-role',
                        'class' => 'form-control shadow-sm',
                        'style' => 'border-left: 4px solid #007bff;'
                    ])->label('<i class="fas fa-user-shield text-success"></i> Hak Akses Pengguna') ?>

                    <?= $form->field($model, 'guru_id')->dropDownList($dataGuru, [
                        'prompt' => '-- Pilih Identitas Guru --', 
                        'class' => 'form-control select2 shadow-sm'
                    ])->label('<i class="fas fa-link text-secondary"></i> Tautkan ke Data Guru <br><small class="text-danger font-italic">*Wajib diisi khusus untuk role Guru/Ustadz</small>') ?>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white text-right border-top" style="border-radius: 0 0 10px 10px;">
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Batal', ['index'], ['class' => 'btn btn-light border font-weight-bold shadow-sm mr-2']) ?>
            <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Akun', ['class' => 'btn btn-primary font-weight-bold shadow-sm px-4']) ?>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php
// Script JS untuk memunculkan field guru_id HANYA jika rolenya adalah 'guru'
$js = <<<JS
    function checkRole() {
        if ($('#user-role').val() == 'guru') {
            $('.field-user-guru_id').slideDown();
        } else {
            $('.field-user-guru_id').slideUp();
        }
    }
    
    // Jalankan saat halaman pertama kali dimuat
    checkRole();
    
    // Jalankan saat dropdown role diubah
    $('#user-role').change(function() { 
        checkRole(); 
    });
JS;
$this->registerJs($js);
?>