<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Pencarian Formulir Daftar Ulang PPDB';
?>

<section class="subpage-hero pattern-islamic-dark py-5" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%, #053b20 100%);">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 m-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::home() ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= Url::to(['/site/ppdb']) ?>" class="text-white-50 text-decoration-none">PPDB Online</a></li>
                <li class="breadcrumb-item text-warning fw-semibold active" aria-current="page">Cari Daftar Ulang</li>
            </ol>
        </nav>

        <div class="row align-items-center justify-content-center text-center">
            <div class="col-lg-8">
                <span class="badge mb-2 px-3 py-1 text-uppercase" style="background: rgba(245, 158, 11, 0.25); color: #fbbf24; font-size: 0.78rem; letter-spacing: 0.05em; border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 50px;">
                    <i class="fas fa-search me-1"></i> Akses Portal Berkas
                </span>
                <h1 class="display-6 fw-bold text-white mb-3" style="letter-spacing: -0.02em;">
                    Portal Pendaftaran Ulang & Unggah Berkas Santri Baru
                </h1>
                <p class="text-white lead mb-0" style="font-size: 1.05rem; opacity: 0.9;">
                    Masukkan Nomor Pendaftaran PPDB Anda (contoh: <strong>PPDB-2026-0001</strong>) untuk membuka formulir pendaftaran ulang santri baru yang telah dinyatakan diterima.
                </p>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">

                <?php if (Yii::$app->session->hasFlash('error')): ?>
                    <div class="alert alert-danger shadow-sm rounded-4 border-0 p-3 mb-4 d-flex align-items-center gap-3">
                        <i class="fas fa-exclamation-circle fa-lg text-danger"></i>
                        <div><?= Yii::$app->session->getFlash('error') ?></div>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="text-center mb-4">
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="fas fa-file-contract fa-2x"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Cek Formulir Daftar Ulang</h5>
                        <p class="text-muted small">Nomor pendaftaran terdapat pada bukti pendaftaran atau pesan WhatsApp resmi panitia.</p>
                    </div>

                    <?= Html::beginForm(['site/daftar-ulang'], 'post') ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small"><i class="fas fa-ticket-alt text-success me-1"></i> Nomor Pendaftaran PPDB</label>
                            <input type="text" name="cari_no_pendaftaran" class="form-control form-control-lg rounded-pill px-4 text-center fw-bold" placeholder="Contoh: PPDB-2026-0001" required autofocus style="letter-spacing: 0.05em;">
                        </div>
                        <button type="submit" class="btn btn-success btn-lg rounded-pill fw-bold w-100 shadow-sm py-3" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
                            <i class="fas fa-arrow-right me-2"></i> Buka Formulir Daftar Ulang
                        </button>
                    <?= Html::endForm() ?>

                    <div class="mt-4 pt-3 border-top text-center">
                        <small class="text-muted d-block mb-2">Belum mendaftar PPDB?</small>
                        <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                            <i class="fas fa-edit me-1"></i> Isi Formulir PPDB Online
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
