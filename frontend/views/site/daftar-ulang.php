<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

$this->title = 'Formulir Pendaftaran Ulang - ' . Html::encode($model->nama_lengkap);
$santri = $model->santri;
$nis = $santri ? $santri->nis : '-';
?>

<!-- 🌟 SUBPAGE HERO: DAFTAR ULANG SANTRI BARU 🌟 -->
<section class="subpage-hero pattern-islamic-dark py-5" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%, #053b20 100%);">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 m-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::home() ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= Url::to(['/site/ppdb']) ?>" class="text-white-50 text-decoration-none">PPDB Online</a></li>
                <li class="breadcrumb-item text-warning fw-semibold active" aria-current="page">Daftar Ulang</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge mb-2 px-3 py-1 text-uppercase" style="background: rgba(245, 158, 11, 0.25); color: #fbbf24; font-size: 0.78rem; letter-spacing: 0.05em; border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 50px;">
                    <i class="fas fa-check-double me-1"></i> Tahap Akhir Penerimaan Santri Baru
                </span>
                <h1 class="display-6 fw-bold text-white mb-2" style="letter-spacing: -0.02em;">
                    Formulir <span class="text-warning">Pendaftaran Ulang</span> & Unggah Berkas
                </h1>
                <p class="text-white lead mb-0" style="font-size: 1.05rem; opacity: 0.9; line-height: 1.7;">
                    Selamat kepada Ananda <strong><?= Html::encode($model->nama_lengkap) ?></strong> yang telah dinyatakan <strong>DITERIMA</strong>. Silakan lengkapi berkas persyaratan administrasi berikut untuk finalisasi data santri.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end text-start">
                <div class="p-3 rounded-4 shadow-sm border border-white border-opacity-20 d-inline-block text-start w-100" 
                     style="background: rgba(255,255,255,0.1); backdrop-filter: blur(12px); max-width: 360px;">
                    <small class="text-warning d-block fw-bold text-uppercase mb-1" style="font-size: 10.5px; letter-spacing: 0.05em;">Status Penerimaan:</small>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-success px-3 py-2 fw-bold" style="font-size: 13px; border-radius: 8px;">
                            <i class="fas fa-check-circle me-1" aria-hidden="true"></i> RESMI DITERIMA
                        </span>
                        <?php if ($model->status_daftar_ulang === 'Terverifikasi'): ?>
                            <span class="badge bg-primary px-2 py-2 fw-bold" style="font-size: 12px; border-radius: 8px;">
                                <i class="fas fa-shield-alt me-1"></i> Terverifikasi
                            </span>
                        <?php elseif ($model->status_daftar_ulang === 'Menunggu Verifikasi'): ?>
                            <span class="badge bg-warning text-dark px-2 py-2 fw-bold" style="font-size: 12px; border-radius: 8px;">
                                <i class="fas fa-clock me-1"></i> Menunggu Verifikasi
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary px-2 py-2 fw-bold" style="font-size: 12px; border-radius: 8px;">
                                <i class="fas fa-exclamation-circle me-1"></i> Belum Lengkap
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="text-white small">
                        <div><i class="fas fa-id-badge text-warning me-1"></i> No. Registrasi: <strong><?= Html::encode($model->no_pendaftaran) ?></strong></div>
                        <div><i class="fas fa-id-card text-warning me-1"></i> NIS Resmi: <strong><?= Html::encode($nis) ?></strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 🌟 KONTEN UTAMA FORM DAFTAR ULANG 🌟 -->
<section class="py-5 bg-light">
    <div class="container-xl">

        <!-- 🌟 NOTIFIKASI FLASH MESSAGES 🌟 -->
        <?php if (Yii::$app->session->hasFlash('success')): ?>
            <div class="alert alert-success shadow-sm rounded-4 border-0 p-4 mb-4 d-flex align-items-start gap-3" style="background-color: #ecfdf5; border-left: 5px solid #059669 !important;">
                <i class="fas fa-check-circle fa-2x text-success mt-1"></i>
                <div class="text-dark">
                    <h5 class="fw-bold mb-1 text-success">Pemberitahuan Berhasil</h5>
                    <div style="font-size: 14.5px;"><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('success')) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (Yii::$app->session->hasFlash('error')): ?>
            <div class="alert alert-danger shadow-sm rounded-4 border-0 p-4 mb-4 d-flex align-items-start gap-3" style="background-color: #fef2f2; border-left: 5px solid #dc2626 !important;">
                <i class="fas fa-exclamation-triangle fa-2x text-danger mt-1"></i>
                <div class="text-dark">
                    <h5 class="fw-bold mb-1 text-danger">Terjadi Kendala</h5>
                    <div style="font-size: 14.5px;"><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('error')) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (Yii::$app->session->hasFlash('info')): ?>
            <div class="alert alert-info shadow-sm rounded-4 border-0 p-3 mb-4 d-flex align-items-center gap-3">
                <i class="fas fa-info-circle fa-lg text-info"></i>
                <div><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('info')) ?></div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- 🌟 KOLOM KIRI: RINGKASAN DATA SANTRI & PROGRESS 🌟 -->
            <div class="col-lg-4">
                
                <!-- KARTU DATA SANTRI -->
                <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                    <div class="card-header bg-white border-0 py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 2px solid #f1f5f9;">
                        <h6 class="fw-bold text-dark m-0"><i class="fas fa-user-graduate text-success me-2"></i> Identitas Calon Santri</h6>
                        <span class="badge bg-success-subtle text-success border border-success border-opacity-25 px-2 py-1" style="font-size: 11px;">Diterima</span>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                            <?php if (!empty($model->berkas_foto)): ?>
                                <img src="<?= Url::to(['site/download-berkas-ppdb', 'token' => $model->token_daftar_ulang, 'jenis' => 'foto']) ?>" class="rounded-circle shadow-sm" style="width: 65px; height: 65px; object-fit: cover; border: 2px solid #059669;" alt="Pas Foto">
                            <?php else: ?>
                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-success shadow-sm" style="width: 65px; height: 65px; border: 2px dashed #059669;">
                                    <i class="fas fa-user fa-2x"></i>
                                </div>
                            <?php endif; ?>
                            <div>
                                <h6 class="fw-bold text-dark mb-1"><?= Html::encode($model->nama_lengkap) ?></h6>
                                <small class="text-muted d-block"><i class="fas fa-venus-mars me-1"></i> <?= $model->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' ?></small>
                                <small class="text-success fw-bold"><i class="fas fa-ticket-alt me-1"></i> <?= Html::encode($model->no_pendaftaran) ?></small>
                            </div>
                        </div>

                        <ul class="list-unstyled mb-0" style="font-size: 13.5px; line-height: 2;">
                            <li class="d-flex justify-content-between flex-wrap gap-1"><span class="text-muted">Unit Pendidikan:</span> <strong class="text-dark text-end"><?= Html::encode($model->getUnitName()) ?></strong></li>
                            <li class="d-flex justify-content-between flex-wrap gap-1"><span class="text-muted">Jalur Masuk:</span> <strong class="text-dark text-end"><?= Html::encode($model->jalur_pendaftaran) ?></strong></li>
                            <li class="d-flex justify-content-between flex-wrap gap-1"><span class="text-muted">Tipe Santri:</span> <strong class="text-dark text-end"><?= Html::encode($model->jenis_pendaftaran) ?></strong></li>
                            <li class="d-flex justify-content-between flex-wrap gap-1"><span class="text-muted">NIS Resmi:</span> <strong class="text-success text-end"><?= Html::encode($nis) ?></strong></li>
                            <li class="d-flex justify-content-between flex-wrap gap-1"><span class="text-muted">NISN:</span> <strong class="text-dark text-end"><?= Html::encode($model->nisn ?: '-') ?></strong></li>
                            <li class="d-flex justify-content-between flex-wrap gap-1"><span class="text-muted">Asal Sekolah:</span> <strong class="text-dark text-end text-break"><?= Html::encode($model->asal_sekolah) ?></strong></li>
                            <li class="d-flex justify-content-between flex-wrap gap-1"><span class="text-muted">No. WhatsApp Ortu:</span> <strong class="text-dark text-end"><?= Html::encode($model->no_hp_ortu) ?></strong></li>
                        </ul>
                    </div>
                </div>

                <!-- KARTU PROGRESS KELENGKAPAN BERKAS -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-dark" style="font-size: 14px;"><i class="fas fa-tasks text-primary me-2"></i> Kelengkapan Berkas</span>
                            <span class="badge <?= $kelengkapan['lengkap'] ? 'bg-success' : 'bg-warning text-dark' ?> fw-bold px-2 py-1">
                                <?= $kelengkapan['persen'] ?>%
                            </span>
                        </div>
                        <div class="progress mb-3" style="height: 10px; border-radius: 10px; background-color: #e2e8f0;">
                            <div class="progress-bar <?= $kelengkapan['lengkap'] ? 'bg-success' : 'bg-warning' ?> progress-bar-striped progress-bar-animated" 
                                 role="progressbar" 
                                 style="width: <?= $kelengkapan['persen'] ?>%;" 
                                 aria-valuenow="<?= $kelengkapan['persen'] ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                            </div>
                        </div>
                        <small class="text-muted d-block" style="font-size: 12.5px;">
                            <i class="fas fa-check-circle text-success me-1"></i> Terunggah: <strong><?= $kelengkapan['terisiWajib'] ?> dari <?= $kelengkapan['totalWajib'] ?></strong> berkas wajib.
                        </small>
                        <?php if ($kelengkapan['lengkap']): ?>
                            <div class="mt-3 p-2 bg-success bg-opacity-10 border border-success border-opacity-25 rounded-3 text-success text-center fw-bold" style="font-size: 12.5px;">
                                <i class="fas fa-award me-1"></i> Semua Berkas Wajib Telah Terunggah!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- KARTU PETUNJUK & BANTUAN -->
                <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-info-circle text-warning me-2"></i> Ketentuan Berkas</h6>
                    <ul class="text-muted small ps-3 mb-3" style="line-height: 1.8;">
                        <li>Format yang didukung: <strong>PDF, JPG, JPEG, PNG</strong>.</li>
                        <li>Ukuran maksimal tiap file: <strong>5 MB</strong> (Pas Foto max <strong>3 MB</strong>).</li>
                        <li>Pastikan tulisan pada dokumen hasil scan/foto terbaca dengan jelas dan tidak buram.</li>
                        <li>Berkas fisik asli & fotokopi dibawa saat santri tiba di pondok (sowan perdana).</li>
                    </ul>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $model->no_hp_ortu ?: '6285727221118') ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-pill fw-bold w-100 py-2">
                        <i class="fab fa-whatsapp me-1"></i> Hubungi Panitia PPDB
                    </a>
                </div>

            </div>

            <!-- 🌟 KOLOM KANAN: FORMULIR UPLOAD BERKAS (6 BERKAS SESUAI REQUEST) 🌟 -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 px-4 border-0 d-flex justify-content-between align-items-center" style="border-bottom: 2px solid #f1f5f9;">
                        <div>
                            <h5 class="fw-bold text-dark m-0"><i class="fas fa-file-upload text-success me-2"></i> Unggah Berkas Persyaratan</h5>
                            <small class="text-muted">Pilih dan unggah dokumen berikut satu per satu atau bersamaan</small>
                        </div>
                        <span class="badge bg-light text-secondary border px-2 py-1">6 Dokumen</span>
                    </div>

                    <div class="card-body p-4">
                        <?php $form = ActiveForm::begin([
                            'options' => ['enctype' => 'multipart/form-data', 'id' => 'form-daftar-ulang'],
                        ]); ?>

                        <div class="row g-4">
                            
                            <!-- 1. FOTOKOPI KARTU KELUARGA (KK) 2 LEMBAR -->
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 border <?= !empty($model->berkas_kk) ? 'border-success bg-success bg-opacity-10' : 'border-2 bg-white' ?> h-100 position-relative transition-hover">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold text-dark" style="font-size: 14px;">
                                            <i class="fas fa-users text-primary me-1"></i> 1. Kartu Keluarga (KK)
                                        </div>
                                        <span class="badge bg-danger" style="font-size: 10px;">Wajib (2 Lembar)</span>
                                    </div>
                                    <p class="text-muted small mb-2" style="font-size: 12px; line-height: 1.5;">
                                        Unggah hasil scan / foto jelas Kartu Keluarga (KK) asli terbaru.
                                    </p>
                                    
                                    <?php if (!empty($model->berkas_kk)): ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 mb-2 bg-white rounded-3 border border-success border-opacity-50">
                                            <small class="text-success fw-bold text-truncate me-2" style="font-size: 11.5px;">
                                                <i class="fas fa-check-circle me-1"></i> <?= Html::encode($model->berkas_kk) ?>
                                            </small>
                                            <a href="<?= Url::to(['site/download-berkas-ppdb', 'token' => $model->token_daftar_ulang, 'jenis' => 'kk']) ?>" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;">
                                                Lihat
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?= $form->field($model, 'file_kk', ['options' => ['class' => 'm-0']])->fileInput(['class' => 'form-control form-control-sm'])->label(false) ?>
                                    <small class="text-muted" style="font-size: 11px;"><i class="fas fa-info-circle me-1"></i> Format: PDF, JPG, PNG (Max 5MB)</small>
                                </div>
                            </div>

                            <!-- 2. FOTOKOPI AKTA KELAHIRAN -->
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 border <?= !empty($model->berkas_akta) ? 'border-success bg-success bg-opacity-10' : 'border-2 bg-white' ?> h-100 position-relative transition-hover">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold text-dark" style="font-size: 14px;">
                                            <i class="fas fa-baby text-info me-1"></i> 2. Akta Kelahiran
                                        </div>
                                        <span class="badge bg-danger" style="font-size: 10px;">Wajib</span>
                                    </div>
                                    <p class="text-muted small mb-2" style="font-size: 12px; line-height: 1.5;">
                                        Scan atau foto jelas dokumen Akta Kelahiran calon santri dari Dukcapil.
                                    </p>

                                    <?php if (!empty($model->berkas_akta)): ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 mb-2 bg-white rounded-3 border border-success border-opacity-50">
                                            <small class="text-success fw-bold text-truncate me-2" style="font-size: 11.5px;">
                                                <i class="fas fa-check-circle me-1"></i> <?= Html::encode($model->berkas_akta) ?>
                                            </small>
                                            <a href="<?= Url::to(['site/download-berkas-ppdb', 'token' => $model->token_daftar_ulang, 'jenis' => 'akta']) ?>" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;">
                                                Lihat
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?= $form->field($model, 'file_akta', ['options' => ['class' => 'm-0']])->fileInput(['class' => 'form-control form-control-sm'])->label(false) ?>
                                    <small class="text-muted" style="font-size: 11px;"><i class="fas fa-info-circle me-1"></i> Format: PDF, JPG, PNG (Max 5MB)</small>
                                </div>
                            </div>

                            <!-- 3. FOTOKOPI RAPOR 2 SEMESTER TERAKHIR -->
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 border <?= !empty($model->berkas_rapor) ? 'border-success bg-success bg-opacity-10' : 'border-2 bg-white' ?> h-100 position-relative transition-hover">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold text-dark" style="font-size: 14px;">
                                            <i class="fas fa-book-reader text-warning me-1"></i> 3. Rapor 2 Semester
                                        </div>
                                        <span class="badge bg-danger" style="font-size: 10px;">Wajib</span>
                                    </div>
                                    <p class="text-muted small mb-2" style="font-size: 12px; line-height: 1.5;">
                                        Lembar identitas santri & nilai 2 semester terakhir dari sekolah/madrasah asal.
                                    </p>

                                    <?php if (!empty($model->berkas_rapor)): ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 mb-2 bg-white rounded-3 border border-success border-opacity-50">
                                            <small class="text-success fw-bold text-truncate me-2" style="font-size: 11.5px;">
                                                <i class="fas fa-check-circle me-1"></i> <?= Html::encode($model->berkas_rapor) ?>
                                            </small>
                                            <a href="<?= Url::to(['site/download-berkas-ppdb', 'token' => $model->token_daftar_ulang, 'jenis' => 'rapor']) ?>" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;">
                                                Lihat
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?= $form->field($model, 'file_rapor', ['options' => ['class' => 'm-0']])->fileInput(['class' => 'form-control form-control-sm'])->label(false) ?>
                                    <small class="text-muted" style="font-size: 11px;"><i class="fas fa-info-circle me-1"></i> Format: PDF (Disarankan), JPG, PNG (Max 5MB)</small>
                                </div>
                            </div>

                            <!-- 4. PAS FOTO 3X4 BERWARNA (4 LEMBAR) -->
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 border <?= !empty($model->berkas_foto) ? 'border-success bg-success bg-opacity-10' : 'border-2 bg-white' ?> h-100 position-relative transition-hover">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold text-dark" style="font-size: 14px;">
                                            <i class="fas fa-portrait text-success me-1"></i> 4. Pas Foto 3x4 Berwarna
                                        </div>
                                        <span class="badge bg-danger" style="font-size: 10px;">Wajib (4 Lembar)</span>
                                    </div>
                                    <p class="text-muted small mb-2" style="font-size: 12px; line-height: 1.5;">
                                        Foto resmi terbaru santri background merah/biru berbusana muslim rapi.
                                    </p>

                                    <?php if (!empty($model->berkas_foto)): ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 mb-2 bg-white rounded-3 border border-success border-opacity-50">
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= Url::to(['site/download-berkas-ppdb', 'token' => $model->token_daftar_ulang, 'jenis' => 'foto']) ?>" class="rounded" style="width: 32px; height: 40px; object-fit: cover;" alt="Preview">
                                                <small class="text-success fw-bold text-truncate" style="font-size: 11.5px; max-width: 140px;">
                                                    <?= Html::encode($model->berkas_foto) ?>
                                                </small>
                                            </div>
                                            <a href="<?= Url::to(['site/download-berkas-ppdb', 'token' => $model->token_daftar_ulang, 'jenis' => 'foto']) ?>" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;">
                                                Lihat
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?= $form->field($model, 'file_foto', ['options' => ['class' => 'm-0']])->fileInput(['class' => 'form-control form-control-sm'])->label(false) ?>
                                    <small class="text-muted" style="font-size: 11px;"><i class="fas fa-info-circle me-1"></i> Format: JPG, JPEG, PNG (Max 3MB)</small>
                                </div>
                            </div>

                            <!-- 5. SURAT KETERANGAN LULUS / IJAZAH -->
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 border <?= !empty($model->berkas_ijazah) ? 'border-success bg-success bg-opacity-10' : 'border-2 bg-white' ?> h-100 position-relative transition-hover">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold text-dark" style="font-size: 14px;">
                                            <i class="fas fa-graduation-cap text-secondary me-1"></i> 5. SKL / Ijazah
                                        </div>
                                        <span class="badge bg-secondary" style="font-size: 10px;">Jika Ada</span>
                                    </div>
                                    <p class="text-muted small mb-2" style="font-size: 12px; line-height: 1.5;">
                                        Surat Keterangan Lulus (SKL) dari sekolah asal atau ijazah jika sudah terbit.
                                    </p>

                                    <?php if (!empty($model->berkas_ijazah)): ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 mb-2 bg-white rounded-3 border border-success border-opacity-50">
                                            <small class="text-success fw-bold text-truncate me-2" style="font-size: 11.5px;">
                                                <i class="fas fa-check-circle me-1"></i> <?= Html::encode($model->berkas_ijazah) ?>
                                            </small>
                                            <a href="<?= Url::to(['site/download-berkas-ppdb', 'token' => $model->token_daftar_ulang, 'jenis' => 'ijazah']) ?>" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;">
                                                Lihat
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?= $form->field($model, 'file_ijazah', ['options' => ['class' => 'm-0']])->fileInput(['class' => 'form-control form-control-sm'])->label(false) ?>
                                    <small class="text-muted" style="font-size: 11px;"><i class="fas fa-info-circle me-1"></i> Format: PDF, JPG, PNG (Max 5MB)</small>
                                </div>
                            </div>

                            <!-- 6. SERTIFIKAT / PIAGAM PRESTASI -->
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 border <?= !empty($model->berkas_prestasi) ? 'border-success bg-success bg-opacity-10' : 'border-2 bg-white' ?> h-100 position-relative transition-hover">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold text-dark" style="font-size: 14px;">
                                            <i class="fas fa-trophy text-warning me-1"></i> 6. Sertifikat / Prestasi
                                        </div>
                                        <span class="badge <?= $model->jalur_pendaftaran === 'Prestasi' ? 'bg-danger' : 'bg-secondary' ?>" style="font-size: 10px;">
                                            <?= $model->jalur_pendaftaran === 'Prestasi' ? 'Wajib Jalur Prestasi' : 'Opsional' ?>
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-2" style="font-size: 12px; line-height: 1.5;">
                                        Sertifikat / piagam kejuaraan akademik, tahfidz, atau seni & olahraga.
                                    </p>

                                    <?php if (!empty($model->berkas_prestasi)): ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 mb-2 bg-white rounded-3 border border-success border-opacity-50">
                                            <small class="text-success fw-bold text-truncate me-2" style="font-size: 11.5px;">
                                                <i class="fas fa-check-circle me-1"></i> <?= Html::encode($model->berkas_prestasi) ?>
                                            </small>
                                            <a href="<?= Url::to(['site/download-berkas-ppdb', 'token' => $model->token_daftar_ulang, 'jenis' => 'prestasi']) ?>" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;">
                                                Lihat
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?= $form->field($model, 'file_prestasi', ['options' => ['class' => 'm-0']])->fileInput(['class' => 'form-control form-control-sm'])->label(false) ?>
                                    <small class="text-muted" style="font-size: 11px;"><i class="fas fa-info-circle me-1"></i> Format: PDF, JPG, PNG (Max 5MB)</small>
                                </div>
                            </div>

                        </div>

                        <!-- 🌟 TOMBOL SUBMIT SIMPAN BERKAS 🌟 -->
                        <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt text-success me-1"></i> Dokumen Anda dienkripsi dan disimpan secara aman di server pesantren.
                            </small>
                            <button type="submit" class="btn btn-success fw-bold px-5 py-3 rounded-pill shadow-sm" style="font-size: 15px; background: linear-gradient(135deg, #059669 0%, #047857 100%);">
                                <i class="fas fa-cloud-upload-alt me-2"></i> Simpan & Unggah Berkas
                            </button>
                        </div>

                        <?php ActiveForm::end(); ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>
