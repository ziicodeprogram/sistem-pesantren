<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

// ========================================================
// 🌟 DETEKSI ROLE UNTUK TEKS DINAMIS & HAK AKSES 🌟
// ========================================================
$user = Yii::$app->user->identity;
$role = strtolower(trim((string)$user->role));
$isSuperAdmin = ($role === 'superadmin' || $role === 'admin' || $role === '1');

$this->title = $isSuperAdmin ? 'Kelola Profil & Logo Lembaga' : 'Pengaturan Profil Akun';
$this->params['breadcrumbs'][] = $this->title;

// Deteksi avatar saat ini (Jika belum upload, pakai avatar pintar)
$avatarUrl = $model->foto 
    ? Yii::getAlias('@web/uploads/profile/') . $model->foto 
    : 'https://ui-avatars.com/api/?name=' . urlencode($model->username) . '&background=087443&color=fff&bold=true&size=200';
?>

<div class="site-profile pb-4">
    <div class="row g-3 g-md-4">
        
        <!-- KOLOM KIRI: TAMPILAN FOTO/LOGO -->
        <div class="col-12 col-md-4">
            <div class="card card-outline card-success shadow-sm h-100" style="border-radius: 16px;">
                <div class="card-body box-profile p-3 p-md-4 d-flex flex-column justify-content-center">
                    <div class="text-center mb-3">
                        <img class="profile-user-img img-fluid img-circle elevation-2 site-profile-avatar" src="<?= $avatarUrl ?>" alt="Foto Profil" style="width: 140px; height: 140px; object-fit: cover; border: 4px solid #fff; border-radius: 50%; box-shadow: 0 6px 16px rgba(0,0,0,0.12); background-color: #f8f9fa;">
                    </div>
                    <h3 class="profile-username text-center fw-bold text-uppercase text-break" style="font-size: clamp(1.1rem, 4.5vw, 1.35rem);"><?= Html::encode($model->username) ?></h3>
                    <p class="text-muted text-center text-break small mb-0"><?= Html::encode($model->email) ?></p>
                    
                    <ul class="list-group list-group-flush mb-2 mt-4">
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <b>Hak Akses (Role)</b> <span class="badge bg-info text-white px-3 py-1 rounded-pill"><?= Html::encode(strtoupper($model->role)) ?></span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom-0">
                            <b>Status Akun</b> <span class="badge bg-success text-white px-3 py-1 rounded-pill">Aktif</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: FORM UPDATE -->
        <div class="col-12 col-md-8">
            <div class="card card-outline card-success shadow-sm" style="border-radius: 16px;">
                <div class="card-header border-0 bg-white pt-4 pb-2 px-3 px-md-4">
                    <h4 class="card-title fw-bold text-dark m-0"><i class="fas fa-user-cog text-success me-2" aria-hidden="true"></i> Form Pembaruan Data</h4>
                </div>
                
                <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
                
                <div class="card-body p-3 p-md-4">
                    
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <?php 
                                // 🌟 KUNCI USERNAME UNTUK NON-ADMIN 🌟
                                $usernameOptions = ['maxlength' => true, 'class' => 'form-control fw-bold'];
                                if (!$isSuperAdmin) {
                                    $usernameOptions['readonly'] = true;
                                    $usernameOptions['style'] = 'cursor: not-allowed; background-color: #e9ecef; color: #6c757d; min-height: 44px;';
                                    $usernameOptions['title'] = 'Hanya Administrator yang dapat mengubah Username';
                                }
                            ?>
                            <?= $form->field($model, 'username', [
                                'template' => "{label}\n{input}\n" . (!$isSuperAdmin ? "<small class='text-danger mt-1 d-block'><i class='fas fa-lock me-1' aria-hidden='true'></i> Hubungi Admin untuk mengubah Username.</small>" : "") . "\n{hint}\n{error}"
                            ])->textInput($usernameOptions)->label('Nama Pengguna (Username)') ?>
                        </div>
                        <div class="col-12 col-md-6">
                            <?= $form->field($model, 'email')->textInput(['maxlength' => true, 'type' => 'email', 'style' => 'min-height: 44px;'])->label('Alamat Email') ?>
                        </div>
                    </div>

                    <!-- 🌟 BAGIAN UPLOAD GAMBAR DINAMIS 🌟 -->
                    <div class="form-group border-top pt-3 mt-2">
                        <?php if ($isSuperAdmin): ?>
                            <label class="text-dark fw-bold mb-2"><i class="fas fa-image text-success me-1" aria-hidden="true"></i> Upload Logo Lembaga Baru</label>
                            <?= $form->field($model, 'foto')->fileInput([
                                'class' => 'form-control',
                                'id' => 'profileFotoInput',
                                'accept' => 'image/*'
                            ])->label(false) ?>
                            <small class="text-muted d-block mb-2"><i class="fas fa-info-circle text-info me-1" aria-hidden="true"></i> Format: JPG, PNG, WEBP. Logo ini otomatis tampil di <b>Sidebar SIAKAD (pojok kiri atas)</b>, <b>Navbar &amp; Footer Frontend</b>, dan <b>Kop Surat Dokumen / Rapor</b>.</small>
                            <a href="<?= \yii\helpers\Url::to(['/pengaturan-frontend/index']) ?>" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1">
                                <i class="fas fa-palette me-1" aria-hidden="true"></i> Buka Pengaturan Identitas &amp; Tampilan Web
                            </a>
                        <?php else: ?>
                            <label class="text-dark fw-bold mb-2"><i class="fas fa-camera text-success me-1" aria-hidden="true"></i> Upload Foto Profil Baru</label>
                            <?= $form->field($model, 'foto')->fileInput([
                                'class' => 'form-control',
                                'id' => 'profileFotoInput',
                                'accept' => 'image/*'
                            ])->label(false) ?>
                            <small class="text-muted d-block"><i class="fas fa-info-circle text-info me-1" aria-hidden="true"></i> Format: JPG, PNG. Foto ini akan ditampilkan di navbar dan profil Anda.</small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group border-top pt-3 mt-3">
                        <label for="input-current-password" class="text-dark fw-bold mb-1"><i class="fas fa-key text-warning me-1" aria-hidden="true"></i> Password Saat Ini (Wajib diisi jika ingin mengubah password)</label>
                        <input id="input-current-password" type="password" name="current_password" class="form-control mb-3" style="min-height: 44px;" autocomplete="current-password" placeholder="Masukkan password Anda saat ini untuk konfirmasi">

                        <label for="input-new-password" class="text-danger fw-bold mb-1"><i class="fas fa-lock me-1" aria-hidden="true"></i> Ganti Password (Opsional)</label>
                        <input id="input-new-password" type="password" name="new_password" class="form-control" style="min-height: 44px;" autocomplete="new-password" placeholder="Biarkan kosong jika tidak ingin mengganti password">
                        <small class="text-muted d-block mt-1">Ketik password baru (minimal 8 karakter) HANYA jika Anda ingin mengganti password saat ini.</small>
                    </div>

                </div>
                
                <div class="card-footer bg-light text-end p-3 px-md-4" style="border-radius: 0 0 15px 15px;">
                    <?= Html::submitButton('<i class="fas fa-save me-2" aria-hidden="true"></i> Simpan Perubahan', ['class' => 'btn btn-primary fw-bold shadow-sm px-4 w-100 w-sm-auto d-inline-flex align-items-center justify-content-center', 'style' => 'border-radius: 10px; min-height: 46px;']) ?>
                </div>
                
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>

<?php
$js = <<<JS
$('.custom-file-input').on('change', function() {
    var fileName = $(this).val().split('\\\\').pop();
    $(this).next('.custom-file-label').addClass("selected").html(fileName);
});
JS;
$this->registerJs($js);
?>