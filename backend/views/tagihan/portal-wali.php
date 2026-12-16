<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Portal Pembayaran Santri';
?>

<div class="portal-wali-full w-100 pb-5">
    
    <!-- 🌟 TOMBOL KEMBALI 🌟 -->
    <div class="d-flex justify-content-end mb-3">
        <a href="<?= Url::to(['walisantri/dashboard']) ?>" class="btn btn-outline-success shadow-sm fw-bold px-4 py-2 w-100 w-sm-auto d-inline-flex align-items-center justify-content-center" style="border-radius: 50px; font-size: 13.5px; min-height: 44px;">
            <i class="fas fa-arrow-left me-2" aria-hidden="true"></i> Kembali ke Dashboard
        </a>
    </div>

    <!-- 🌟 HEADER PROFILE CARD 🌟 -->
    <div class="card border-0 shadow text-white mb-4 position-relative" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%, #053b20 100%); border-radius: 18px; border-bottom: 3px solid #f59e0b; overflow: hidden;">
        <!-- Hiasan Lingkaran Background -->
        <div style="position: absolute; right: -5%; top: -20%; width: 200px; height: 200px; background: rgba(255,255,255,0.05); border-radius: 50%; pointer-events: none;"></div>
        <div style="position: absolute; right: 10%; bottom: -40%; width: 150px; height: 150px; background: rgba(255,255,255,0.05); border-radius: 50%; pointer-events: none;"></div>
        
        <div class="card-body p-3 p-md-4 d-flex flex-row justify-content-between align-items-center gap-3 position-relative" style="z-index: 2;">
            <div style="min-inline-size: 0;">
                <span class="badge mb-2 px-2 px-sm-3 py-1" style="background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.4); color: #fbbf24; font-size: 0.72rem; letter-spacing: 0.05em; text-transform: uppercase;">
                    <i class="fas fa-user-check me-1" aria-hidden="true"></i> Orang Tua / Wali Dari
                </span>
                <h3 class="fw-bold mb-1 text-white text-break" style="color: #ffffff !important; font-size: clamp(1.1rem, 4.4vw, 1.55rem); letter-spacing: -0.02em; text-shadow: 0 1px 2px rgba(0,0,0,0.3);"><?= Html::encode($santri->nama_lengkap) ?></h3>
                <p class="mb-0 fw-bold d-flex flex-wrap align-items-center gap-2" style="color: rgba(255,255,255,0.9) !important; font-size: clamp(0.8rem, 3.2vw, 0.95rem);">
                    <span><i class="fas fa-id-card me-1 text-warning" aria-hidden="true"></i> NIS: <strong style="color: #ffffff !important;"><?= Html::encode($santri->nis) ?></strong></span>
                    <span class="d-none d-sm-inline" style="color: rgba(255,255,255,0.5);">|</span>
                    <span><i class="fas fa-door-open me-1 text-warning" aria-hidden="true"></i> Kelas: <strong style="color: #ffffff !important;"><?= $santri->kelas ? Html::encode($santri->kelas->nama_kelas) : '-' ?></strong></span>
                </p>
            </div>
            
            <div class="d-flex align-items-center flex-shrink-0">
                <?php 
                    if (!empty($santri->foto)) {
                        $urlFoto = Yii::getAlias('@web/uploads/santri/') . $santri->foto;
                    } else {
                        $urlFoto = 'https://ui-avatars.com/api/?name=' . urlencode($santri->nama_lengkap) . '&background=ffffff&color=047857&size=80&bold=true';
                    }
                ?>
                <img src="<?= Html::encode($urlFoto) ?>" class="rounded-circle shadow-sm portal-wali-avatar" style="width: 72px; height: 72px; object-fit: cover; border: 3px solid rgba(255,255,255,0.6);" alt="Foto Santri">
            </div>
        </div>
    </div>

    <!-- 🌟 FLASH MESSAGES 🌟 -->
    <?php if (Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success shadow-sm fw-bold d-flex align-items-start align-items-sm-center py-3 mb-4" style="border-radius: 14px; border-left: 5px solid #059669; background-color: #ecfdf5; color: #065f46;">
            <i class="fas fa-check-circle fa-lg me-3 mt-1 mt-sm-0 text-success flex-shrink-0" aria-hidden="true"></i> 
            <div style="min-inline-size: 0;"><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('success')) ?></div>
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger shadow-sm fw-bold d-flex align-items-start align-items-sm-center py-3 mb-4" style="border-radius: 14px; border-left: 5px solid #dc2626; background-color: #fef2f2; color: #991b1b;">
            <i class="fas fa-times-circle fa-lg me-3 mt-1 mt-sm-0 text-danger flex-shrink-0" aria-hidden="true"></i> 
            <div style="min-inline-size: 0;"><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('error')) ?></div>
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('info')): ?>
        <div class="alert alert-info shadow-sm fw-bold d-flex align-items-start align-items-sm-center py-3 mb-4" style="border-radius: 14px; border-left: 5px solid #2563eb; background-color: #eff6ff; color: #1e40af;">
            <i class="fas fa-info-circle fa-lg me-3 mt-1 mt-sm-0 text-primary flex-shrink-0" aria-hidden="true"></i> 
            <div style="min-inline-size: 0;"><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('info')) ?></div>
        </div>
    <?php endif; ?>

    <!-- 🌟 NOTIFIKASI PEMBAYARAN MENJELANG / LEWAT JATUH TEMPO 🌟 -->
    <?php if (!empty($prioritasData) && $prioritasData['count'] > 0): ?>
        <div class="alert alert-warning shadow-sm border-0 mb-4 p-3 d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-3 position-relative" style="border-radius: 16px; background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 6px solid #f59e0b !important;">
            <div class="d-flex align-items-start align-items-sm-center" style="min-inline-size: 0;">
                <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm flex-shrink-0" style="width: 44px; height: 44px;">
                    <i class="fas fa-bell fa-lg text-dark" aria-hidden="true"></i>
                </div>
                <div style="min-inline-size: 0;">
                    <h6 class="fw-bold text-dark mb-1">
                        <i class="fas fa-exclamation-triangle text-danger me-1" aria-hidden="true"></i> Perhatian: <?= $prioritasData['count'] ?> Tagihan Menjelang / Lewat Jatuh Tempo!
                    </h6>
                    <div class="text-secondary small d-flex flex-wrap align-items-center gap-1">
                        <?php if ($prioritasData['overdueCount'] > 0): ?>
                            <span class="badge bg-danger text-white shadow-sm"><i class="fas fa-times-circle me-1" aria-hidden="true"></i> <?= $prioritasData['overdueCount'] ?> Lewat Tempo</span>
                        <?php endif; ?>
                        <?php if ($prioritasData['dueSoonCount'] > 0): ?>
                            <span class="badge bg-warning text-dark shadow-sm"><i class="fas fa-clock me-1" aria-hidden="true"></i> <?= $prioritasData['dueSoonCount'] ?> Mendekati Tempo (≤ 7 Hari)</span>
                        <?php endif; ?>
                        <span>Total tagihan prioritas: <strong class="text-danger">Rp <?= number_format($prioritasData['totalNominal'], 0, ',', '.') ?></strong></span>
                    </div>
                </div>
            </div>
            <div class="flex-shrink-0">
                <button type="button" class="btn btn-sm btn-danger fw-bold rounded-pill px-3 py-2 shadow-sm w-100 w-md-auto d-inline-flex align-items-center justify-content-center" id="btn-pilih-semua-prioritas" style="min-height: 44px;">
                    <i class="fas fa-bolt me-2" aria-hidden="true"></i> Pilih Semua Prioritas
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- 🌟 WALLET & PEMBATASAN UANG SAKU ROW 🌟 -->
    <?php
        $limitHarian = (int) ($santri->limit_harian_uang_saku ?? 0);
        $terpakaiHariIni = (int) $santri->getTotalPengeluaranHariIni();
        $sisaLimitHariIni = $santri->getSisaLimitHariIni();
        $persenPakai = ($limitHarian > 0) ? min(100, round(($terpakaiHariIni / $limitHarian) * 100)) : 0;
    ?>
    <div class="row g-3 mb-4">
        <!-- Card Saldo Uang Saku & Form Top Up -->
        <div class="col-lg-7">
            <div class="card border-0 card-wallet shadow-sm h-100" style="border-radius: 16px; border-top: 4px solid #059669; background: #fff;">
                <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <div class="d-flex align-items-center">
                                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-2 shadow-sm flex-shrink-0" style="width: 38px; height: 38px;">
                                    <i class="fas fa-wallet" aria-hidden="true"></i>
                                </div>
                                <span class="text-secondary fw-bold text-uppercase" style="letter-spacing: 0.5px; font-size: 12.5px;">Sisa Uang Saku Santri</span>
                            </div>
                            <span class="badge bg-success-light text-success fw-bold px-3 py-1" style="border-radius: 20px;">
                                <i class="fas fa-check-circle me-1" aria-hidden="true"></i> Aktif
                            </span>
                        </div>
                        <h2 class="fw-bold text-success mb-3" style="letter-spacing: -0.5px; font-size: clamp(1.5rem, 6vw, 2rem);">
                            <span style="font-size: 1.1rem; vertical-align: middle;">Rp</span> <?= number_format($santri->saldo_uang_saku ?? 0, 0, ',', '.') ?>
                        </h2>
                    </div>
                    
                    <!-- Form Top Up -->
                    <div class="mt-2">
                        <?= Html::beginForm(['topup-langsung'], 'post', ['class' => 'm-0']) ?>
                            <input type="hidden" name="santri_id" value="<?= (int)$santri->id ?>">
                            <label for="input-nominal-topup" class="text-secondary small fw-bold mb-2 d-block"><i class="fas fa-plus-circle text-success me-1" aria-hidden="true"></i> Isi Tambahan Uang Saku (Min. Rp 10.000)</label>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <div class="input-group shadow-sm flex-grow-1" style="border-radius: 10px; overflow: hidden;">
                                    <span class="input-group-text bg-white border-success text-success fw-bold" style="border-right: none;">Rp</span>
                                    <?= Html::textInput('nominal_topup', '', [
                                        'id' => 'input-nominal-topup',
                                        'class' => 'form-control fw-bold border-success text-success',
                                        'placeholder' => 'Ketik nominal top-up...',
                                        'type' => 'number',
                                        'inputmode' => 'numeric',
                                        'min' => 10000,
                                        'required' => true,
                                        'style' => 'border-left: none; font-size: 16px; min-height: 44px;'
                                    ]) ?>
                                </div>
                                <button class="btn btn-success fw-bold px-4 rounded-3 shadow-sm flex-shrink-0" type="submit" style="min-height: 44px;">
                                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Isi Saldo
                                </button>
                            </div>
                        <?= Html::endForm() ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Pembatasan Uang Saku (Limit Harian) -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; border-top: 4px solid #3b82f6; background: #fff;">
                <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2 shadow-sm flex-shrink-0" style="width: 38px; height: 38px;">
                                    <i class="fas fa-shield-alt" aria-hidden="true"></i>
                                </div>
                                <span class="text-secondary fw-bold text-uppercase" style="letter-spacing: 0.5px; font-size: 12.5px;">Batas Harian</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalLimitUangSaku" style="min-height: 38px;">
                                <i class="fas fa-sliders-h me-1" aria-hidden="true"></i> Atur Limit
                            </button>
                        </div>

                        <div class="mb-3">
                            <span class="text-muted small d-block">Limit Belanja Kantin &amp; Tarik Tunai:</span>
                            <h4 class="fw-bold <?= $limitHarian > 0 ? 'text-primary' : 'text-success' ?> mb-1" style="font-size: clamp(1.15rem, 4.8vw, 1.45rem);">
                                <?= $limitHarian > 0 ? 'Rp ' . number_format($limitHarian, 0, ',', '.') . ' <small class="text-muted fw-normal" style="font-size: 12px;">/ hari</small>' : '<i class="fas fa-infinity me-1" aria-hidden="true"></i> Bebas (Tanpa Batas)' ?>
                            </h4>
                        </div>

                        <?php if ($limitHarian > 0): ?>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 small mb-1">
                                    <span class="text-muted">Terpakai Hari Ini: <b class="text-dark">Rp <?= number_format($terpakaiHariIni, 0, ',', '.') ?></b></span>
                                    <span class="fw-bold <?= $sisaLimitHariIni <= 0 ? 'text-danger' : 'text-primary' ?>">
                                        Sisa: Rp <?= number_format(max(0, $sisaLimitHariIni), 0, ',', '.') ?>
                                    </span>
                                </div>
                                <div class="progress rounded-pill" style="height: 8px; background-color: #e2e8f0;">
                                    <div class="progress-bar <?= $persenPakai >= 90 ? 'bg-danger' : ($persenPakai >= 70 ? 'bg-warning' : 'bg-primary') ?>" 
                                         role="progressbar" 
                                         style="width: <?= $persenPakai ?>%;" 
                                         aria-valuenow="<?= $persenPakai ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100"></div>
                                </div>
                            </div>
                            <small class="text-muted d-block" style="font-size: 11.5px;">
                                <i class="fas fa-info-circle text-info me-1" aria-hidden="true"></i> Membatasi belanja di kasir kantin &amp; tarik tunai di Bank Mini santri per hari.
                            </small>
                        <?php else: ?>
                            <div class="p-2 rounded bg-light border text-muted small">
                                <i class="fas fa-check-circle text-success me-1" aria-hidden="true"></i> Santri dapat bertransaksi sesuai saldo uang saku tanpa batasan limit harian.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 MODAL ATUR LIMIT UANG SAKU 🌟 -->
    <div class="modal fade" id="modalLimitUangSaku" tabindex="-1" aria-labelledby="modalLimitUangSakuLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #021e10 0%, #064024 45%, #087443 85%); border-bottom: 3px solid #f59e0b;">
                    <h5 class="modal-title fw-bold" id="modalLimitUangSakuLabel">
                        <i class="fas fa-shield-alt text-warning me-2" aria-hidden="true"></i> Atur Batas Harian Uang Saku
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <?= Html::beginForm(['set-limit-uang-saku'], 'post', ['id' => 'form-set-limit']) ?>
                <input type="hidden" name="santri_id" value="<?= $santri->id ?>">
                <div class="modal-body p-3 p-sm-4">
                    <p class="text-muted small mb-3">
                        Tentukan batas maksimal uang yang dapat dibelanjakan di <b>Kantin Pesantren</b> dan ditarik tunai melalui <b>Bank Mini</b> oleh santri dalam 1 hari.
                    </p>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Pilih Batas Cepat (Preset):</label>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-preset-limit" data-limit="0">Bebas (Rp 0)</button>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-preset-limit" data-limit="10000">Rp 10.000</button>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-preset-limit" data-limit="20000">Rp 20.000</button>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-preset-limit" data-limit="30000">Rp 30.000</button>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-preset-limit" data-limit="50000">Rp 50.000</button>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-preset-limit" data-limit="100000">Rp 100.000</button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="input-limit-harian" class="form-label fw-bold text-dark small">Atau Masukkan Nominal Limit / Hari (Rp):</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold">Rp</span>
                            <input type="number" 
                                   inputmode="numeric"
                                   name="limit_harian" 
                                   id="input-limit-harian" 
                                   class="form-control fw-bold text-primary" 
                                   value="<?= (int)($santri->limit_harian_uang_saku ?? 0) ?>" 
                                   min="0" 
                                   step="5000" 
                                   style="font-size: 16px; min-height: 44px;"
                                   placeholder="Contoh: 25000 (0 = Tanpa Limit)">
                        </div>
                        <small class="text-muted mt-1 d-block" style="font-size: 11.5px;">
                            *Isi dengan angka <b>0</b> jika ingin santri bebas bertransaksi tanpa batasan limit harian.
                        </small>
                    </div>

                    <div class="alert alert-info border-0 p-3 mb-0" style="border-radius: 10px; background-color: #eff6ff; color: #1e40af; font-size: 12px;">
                        <i class="fas fa-lock me-1" aria-hidden="true"></i> Sistem secara otomatis akan menolak transaksi kasir kantin dan penarikan Bank Mini jika santri melebihi limit harian ini.
                    </div>
                </div>
                <div class="modal-footer bg-light border-top p-3 d-flex flex-column-reverse flex-sm-row gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-bold w-100 w-sm-auto m-0" data-bs-dismiss="modal" style="min-height: 44px;">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm w-100 w-sm-auto m-0" style="min-height: 44px;">
                        <i class="fas fa-save me-1" aria-hidden="true"></i> Simpan Pengaturan
                    </button>
                </div>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>

    <!-- 🌟 MODAL PEMBAYARAN CICILAN / ANGSURAN ONLINE (WALI SANTRI) 🌟 -->
    <div class="modal fade" id="modalCicilWali" tabindex="-1" aria-labelledby="modalCicilWaliLabel" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #065f46 0%, #059669 100%); border-bottom: 3px solid #10b981;">
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="modalCicilWaliLabel">
                            <i class="fas fa-coins text-warning me-2" aria-hidden="true"></i> Pembayaran Cicilan / Angsuran
                        </h5>
                        <small class="text-white-50" id="modal-cicil-santri-nama">Santri: <?= Html::encode($santri->nama_lengkap) ?></small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <?= Html::beginForm(['bayar'], 'post', ['id' => 'form-modal-cicil-wali']) ?>
                <input type="hidden" name="id" id="modal-cicil-tagihan-id" value="">
                <div class="modal-body p-3 p-sm-4">
                    <div class="p-3 mb-3" style="background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;">
                        <h6 class="fw-bold text-dark mb-2" id="modal-cicil-judul">Nama Tagihan</h6>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Total Tagihan:</span>
                            <span class="fw-bold text-dark" id="modal-cicil-total">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Telah Terbayar:</span>
                            <span class="fw-bold text-success" id="modal-cicil-terbayar">Rp 0</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-secondary">Sisa Tagihan Saat Ini:</span>
                            <span class="fw-bold text-danger fs-5" id="modal-cicil-sisa">Rp 0</span>
                        </div>
                    </div>

                    <!-- Preset Cepat -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small mb-1">Pilihan Cepat Cicilan:</label>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success btn-preset-cicil-wali" data-tipe="persen" data-val="25">25% Sisa</button>
                            <button type="button" class="btn btn-sm btn-outline-success btn-preset-cicil-wali" data-tipe="persen" data-val="50">50% Sisa</button>
                            <button type="button" class="btn btn-sm btn-outline-success btn-preset-cicil-wali" data-tipe="persen" data-val="75">75% Sisa</button>
                            <button type="button" class="btn btn-sm btn-outline-success btn-preset-cicil-wali" data-tipe="fix" data-val="50000">Rp 50.000</button>
                            <button type="button" class="btn btn-sm btn-outline-success btn-preset-cicil-wali" data-tipe="fix" data-val="100000">Rp 100.000</button>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-preset-cicil-wali" data-tipe="lunas">Lunasi Semua</button>
                        </div>
                    </div>

                    <!-- Input Nominal Cicilan -->
                    <div class="mb-3">
                        <label for="input-modal-cicil-nominal" class="form-label fw-bold text-dark small">Nominal yang Ingin Dibayar Sekarang (Rp):</label>
                        <div class="input-group input-group-lg shadow-sm" style="border-radius: 10px; overflow: hidden;">
                            <span class="input-group-text bg-light fw-bold text-success border-success">Rp</span>
                            <input type="number" 
                                   inputmode="numeric"
                                   name="nominal_bayar" 
                                   id="input-modal-cicil-nominal" 
                                   class="form-control fw-bold text-success border-success" 
                                   min="10000" 
                                   step="5000" 
                                   required 
                                   placeholder="Contoh: 150000"
                                   style="font-size: 16px;">
                        </div>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mt-1">
                            <small class="text-muted" style="font-size: 11px;">*Minimal Rp 10.000, maksimal sisa tagihan.</small>
                            <small class="fw-bold" id="text-modal-cicil-persen" style="font-size: 11px;"></small>
                        </div>
                    </div>

                    <!-- Live Preview Kalkulasi Sisa -->
                    <div class="p-3 rounded" style="background-color: #f0fdf4; border: 1px dashed #86efac;">
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-secondary">Akan Dibayar Sekarang:</span>
                            <span class="fw-bold text-success" id="preview-cicil-bayar">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-secondary">Sisa Tagihan Setelah Ini:</span>
                            <span class="fw-bold text-danger" id="preview-cicil-sisa">Rp 0</span>
                        </div>
                    </div>

                    <div class="alert alert-light border text-muted small mt-3 mb-0 p-2 text-center" style="border-radius: 8px;">
                        <i class="fas fa-shield-alt text-success me-1" aria-hidden="true"></i> Pembayaran cicilan diproses online resmi via <b>Midtrans (QRIS, VA Bank, dsb.)</b>.
                    </div>
                </div>
                <div class="modal-footer bg-light border-top p-3 d-flex flex-column-reverse flex-sm-row gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-bold w-100 w-sm-auto m-0" data-bs-dismiss="modal" data-dismiss="modal" style="min-height: 44px;">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm w-100 w-sm-auto m-0" id="btn-submit-modal-cicil" style="min-height: 44px;">
                        <i class="fas fa-arrow-right me-1" aria-hidden="true"></i> Lanjut Bayar Online
                    </button>
                </div>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>

    <!-- 🌟 FORM CHECKOUT TAGIHAN BELUM LUNAS 🌟 -->
    <?= Html::beginForm(['checkout'], 'post', ['id' => 'form-portal-wali']) ?>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 mt-4 mt-md-5">
        <h5 class="fw-bold text-dark m-0"><i class="fas fa-file-invoice-dollar text-danger me-2" aria-hidden="true"></i> Menunggu Pembayaran</h5>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if (!empty($tagihanBelumBayar)): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold" id="btn-toggle-semua-tagihan" style="min-height: 38px;">
                    <i class="fas fa-check-double me-1" aria-hidden="true"></i> Pilih Semua
                </button>
            <?php endif; ?>
            <span class="badge bg-danger px-3 py-2 shadow-sm" style="border-radius: 20px;"><?= count($tagihanBelumBayar) ?> Tagihan</span>
        </div>
    </div>
    
    <?php if (!empty($tagihanBelumBayar)): ?>
        <!-- Petunjuk ramah untuk orang awam -->
        <p class="text-muted small font-italic mb-3"><i class="fas fa-info-circle mr-1"></i> Sentuh / centang kotak untuk melunasi beberapa tagihan sekaligus, atau klik tombol <b>Cicil</b> pada tagihan tertentu jika ingin membayar secara bertahap.</p>
    <?php endif; ?>

    <?php if (empty($tagihanBelumBayar)): ?>
        <div class="card border-0 text-center p-4 shadow-sm mb-4" style="border-radius: 15px; background: #fff;">
            <div class="card-body py-4">
                <div class="mb-3"><img src="https://cdn-icons-png.flaticon.com/512/190/190411.png" style="width: 70px; opacity: 0.8;" alt="Lunas"></div>
                <h5 class="font-weight-bold text-dark mb-1">Alhamdulillah, Semua Lunas!</h5>
                <p class="text-muted small mb-0">Tidak ada tunggakan pembayaran untuk anak Anda saat ini.</p>
            </div>
        </div>
    <?php else: ?>
        
        <div class="row">
        <?php foreach ($tagihanBelumBayar as $tagihan): ?>
            <?php
                $isTopUp = \common\models\Tagihan::isTopUpJenis($tagihan->jenis_tagihan);

                $tglJatuhTempo = strtotime($tagihan->jatuh_tempo);
                $hariIni = strtotime(date('Y-m-d'));
                $selisihHari = round(($tglJatuhTempo - $hariIni) / 86400);
                $isOverdue = ($selisihHari < 0);
                $isDueSoon = ($selisihHari >= 0 && $selisihHari <= 7);
                $isPrioritas = ($isOverdue || $isDueSoon);

                $totalTerbayar = (float) $tagihan->getTotalTerbayar();
                $sisaTagihan = (float) $tagihan->getSisaTagihan();
                $persenTerbayar = (float) $tagihan->getPersentaseTerbayar();
                $isCicilan = ($tagihan->status_tagihan === 'Cicilan' || $totalTerbayar > 0);
            ?>
            <div class="col-12 mb-2">
                <div class="card border-0 shadow-sm card-tagihan-item select-tagihan-card p-3 position-relative <?= $isPrioritas ? 'prioritas-item' : '' ?>" 
                     data-tagihan-id="<?= $tagihan->id ?>"
                     style="border-radius: 14px; background: #fff; transition: all 0.3s ease; cursor: pointer; <?= $isOverdue ? 'border-left: 5px solid #ef4444 !important;' : ($isDueSoon ? 'border-left: 5px solid #f59e0b !important;' : '') ?>">
                    <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-3 w-100">
                        
                        <!-- Checkbox & Title -->
                        <div class="d-flex align-items-start align-items-sm-center flex-grow-1" style="min-inline-size: 0;">
                            <label class="wali-cb-hit me-2 flex-shrink-0 mb-0" aria-label="Pilih tagihan <?= Html::encode($tagihan->jenis_tagihan) ?>">
                                <input type="checkbox" 
                                       name="selection[]" 
                                       value="<?= $tagihan->id ?>" 
                                       class="cb-tagihan-wali shadow-sm" 
                                       data-nominal="<?= (int)$sisaTagihan ?>" 
                                       data-prioritas="<?= $isPrioritas ? '1' : '0' ?>"
                                       style="width: 22px; height: 22px; accent-color: #e74a3b; cursor: pointer;">
                            </label>
                            <div style="min-inline-size: 0;">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <!-- Nama Tagihan -->
                                    <h6 class="font-weight-bold text-dark mb-0 text-break" style="font-size: 1rem;"><?= Html::encode($tagihan->jenis_tagihan) ?></h6>
                                    
                                    <?php if ($isCicilan): ?>
                                        <span class="badge bg-warning text-dark px-2 py-1 shadow-sm" style="font-size: 0.72rem;">
                                            <i class="fas fa-coins me-1" aria-hidden="true"></i> Sedang Dicicil (<?= $persenTerbayar ?>%)
                                        </span>
                                    <?php endif; ?>

                                    <?php if ($isOverdue): ?>
                                        <span class="badge bg-danger text-white px-2 py-1 shadow-sm" style="font-size: 0.72rem;">
                                            <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i> Lewat Tempo <?= abs($selisihHari) ?> hari
                                        </span>
                                    <?php elseif ($isDueSoon): ?>
                                        <span class="badge bg-warning text-dark px-2 py-1 shadow-sm" style="font-size: 0.72rem;">
                                            <i class="fas fa-clock me-1" aria-hidden="true"></i> Segera Bayar (<?= $selisihHari == 0 ? 'Hari Ini' : $selisihHari . ' hari lagi' ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <!-- Badge Tempo -->
                                <span class="badge badge-light text-secondary border shadow-sm px-2 py-1" style="font-size: 0.78rem; font-weight: 500;">
                                    <i class="far fa-calendar-alt me-1" aria-hidden="true"></i> Tempo: <?= date('d M Y', strtotime($tagihan->jatuh_tempo)) ?>
                                </span>

                                <?php if ($isCicilan): ?>
                                    <div class="mt-2" style="max-width: 320px;">
                                        <div class="d-flex justify-content-between flex-wrap gap-1 text-muted" style="font-size: 0.75rem;">
                                            <span>Masuk: <b class="text-success">Rp <?= number_format($totalTerbayar, 0, ',', '.') ?></b></span>
                                            <span>Sisa: <b class="text-danger">Rp <?= number_format($sisaTagihan, 0, ',', '.') ?></b></span>
                                        </div>
                                        <div class="progress mt-1 shadow-none" style="height: 6px; border-radius: 4px; background: #e2e8f0;">
                                            <div class="progress-bar bg-success progress-bar-striped" role="progressbar" style="width: <?= $persenTerbayar ?>%;"></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Nominal & Action -->
                        <div class="tagihan-action-col text-start text-md-end d-flex flex-column align-items-stretch align-items-md-end justify-content-between gap-2">
                            <div class="d-flex flex-row flex-md-column justify-content-between align-items-baseline align-items-md-end gap-2">
                                <h5 class="font-weight-bold text-danger mb-0" style="letter-spacing: -0.5px;">Rp <?= number_format($sisaTagihan, 0, ',', '.') ?></h5>
                                <?php if ($isCicilan): ?>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">Total: Rp <?= number_format($tagihan->nominal, 0, ',', '.') ?></small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="tagihan-btn-group d-flex gap-2 flex-wrap justify-content-start justify-content-md-end align-items-center">
                                <!-- Tombol Lunasi Sekarang Langsung -->
                                <a href="<?= Url::to(['bayar', 'id' => $tagihan->id]) ?>" 
                                   data-method="post"
                                   class="btn btn-sm btn-danger rounded-pill px-3 font-weight-bold transition-hover shadow-sm d-inline-flex align-items-center justify-content-center">
                                    <i class="fas fa-check-circle me-1" aria-hidden="true"></i> Lunasi Sekarang
                                </a>

                                <?php if (!$isTopUp && $sisaTagihan > 10000): ?>
                                    <!-- Tombol Cicilan Online -->
                                    <button type="button" 
                                            class="btn btn-sm btn-outline-success rounded-pill px-3 font-weight-bold transition-hover btn-open-cicil-wali shadow-sm d-inline-flex align-items-center justify-content-center" 
                                            data-id="<?= $tagihan->id ?>"
                                            data-judul="<?= Html::encode($tagihan->jenis_tagihan) ?>"
                                            data-total="<?= (int)$tagihan->nominal ?>"
                                            data-terbayar="<?= (int)$totalTerbayar ?>"
                                            data-sisa="<?= (int)$sisaTagihan ?>">
                                        <i class="fas fa-coins me-1" aria-hidden="true"></i> Cicil
                                    </button>
                                <?php endif; ?>

                                <?php if ($totalTerbayar > 0): ?>
                                    <!-- Tombol Cetak Struk Cicilan / Angsuran -->
                                    <a href="<?= Url::to(['cetak-struk', 'id' => $tagihan->id]) ?>" 
                                       target="_blank" data-pjax="0"
                                       class="btn btn-sm btn-outline-primary rounded-pill px-3 font-weight-bold transition-hover shadow-sm d-inline-flex align-items-center justify-content-center"
                                       title="Cetak Bukti Struk Angsuran Terakhir">
                                        <i class="fas fa-print me-1" aria-hidden="true"></i> Struk Cicilan
                                    </a>
                                <?php endif; ?>

                                <!-- Tombol Resi -->
                                <a href="<?= Url::to(['cek-status', 'id' => $tagihan->id, 'from' => 'wali']) ?>" 
                                   data-method="post"
                                   class="btn btn-sm btn-outline-info rounded-pill px-3 font-weight-bold transition-hover shadow-sm d-inline-flex align-items-center justify-content-center">
                                    <i class="fas fa-search me-1" aria-hidden="true"></i> Cek Resi
                                </a>

                                <?php if ($isTopUp): ?>
                                    <!-- Tombol Batal Top Up -->
                                    <?= Html::a('<i class="fas fa-times me-1" aria-hidden="true"></i> Batal', ['batalkan-topup', 'id' => $tagihan->id], [
                                        'class' => 'btn btn-sm btn-outline-danger rounded-pill px-3 font-weight-bold transition-hover shadow-sm d-inline-flex align-items-center justify-content-center',
                                        'data-method' => 'post',
                                        'data-confirm' => 'Yakin membatalkan pesanan isi uang saku ini?',
                                    ]) ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <!-- 🌟 STICKY CHECKOUT BAR (TERLETAK TEPAT DI BAWAH KARTU TAGIHAN) 🌟 -->
        <div class="sticky-bottom-bar mt-3 mb-4">
            <div class="bg-white shadow p-3 d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 w-100 checkout-box" style="border-radius: 15px; border: 1px solid #e3e6f0; border-bottom: 5px solid #e74a3b !important;">
                <div class="d-flex flex-column">
                    <span class="text-secondary font-weight-bold text-uppercase mb-1" style="font-size: 11px;"><i class="fas fa-calculator me-1" aria-hidden="true"></i> Total Terpilih (<span id="count-checked">0</span> Tagihan)</span>
                    <h4 class="mb-0 font-weight-bolder text-danger" id="text-total-bayar" style="letter-spacing: -0.5px;">Rp 0</h4>
                </div>
                <div class="flex-shrink-0">
                    <button type="submit" class="btn btn-secondary font-weight-bold shadow-sm rounded-pill px-4 transition-hover w-100 w-sm-auto d-inline-flex align-items-center justify-content-center" id="btn-submit-wali" disabled style="min-height: 44px;">
                        <i class="fas fa-shopping-cart me-2 d-none d-sm-inline" aria-hidden="true"></i> LUNASI TERPILIH (<span class="count-checked-btn">0</span>)
                    </button>
                </div>
            </div>
        </div>

    <?php endif; ?>

    <?= Html::endForm() ?>

    <!-- 🌟 RIWAYAT MUTASI UANG SAKU DENGAN FILTER 🌟 -->
    <?php if (!empty($riwayatUangSaku)): ?>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center mt-5 mb-3 gap-2">
        <h5 class="font-weight-bold text-secondary m-0"><i class="fas fa-exchange-alt me-2" aria-hidden="true"></i> Riwayat Uang Saku (Mutasi)</h5>
        
        <!-- Filter Controls Mutasi -->
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="btn-group btn-group-sm wali-filter-group" role="group" id="filter-mutasi-tipe">
                <button type="button" class="btn btn-outline-secondary active" data-tipe="all">Semua</button>
                <button type="button" class="btn btn-outline-success" data-tipe="Masuk"><i class="fas fa-arrow-down me-1" aria-hidden="true"></i> Masuk</button>
                <button type="button" class="btn btn-outline-danger" data-tipe="Keluar"><i class="fas fa-arrow-up me-1" aria-hidden="true"></i> Keluar</button>
            </div>
            <div class="wali-search-box">
                <input type="text" id="search-mutasi" class="form-control form-control-sm" placeholder="Cari transaksi..." aria-label="Cari transaksi mutasi uang saku">
            </div>
        </div>
    </div>

    <div class="card border-0 mb-4 shadow-sm" style="border-radius: 15px; overflow: hidden; background: #fff;">
        <div class="card-body p-0">
            <div class="table-responsive wali-table-wrap wali-mutasi-wrap" tabindex="0" role="region" aria-label="Tabel Riwayat Mutasi Uang Saku">
                <table class="table table-hover mb-0 text-sm align-middle wali-stacked-mutasi" id="table-mutasi-uang-saku">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-4 border-top-0 py-3">Waktu</th>
                            <th class="border-top-0 py-3">Keterangan</th>
                            <th class="text-center border-top-0 py-3">Tipe</th>
                            <th class="text-end pe-4 border-top-0 py-3">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayatUangSaku as $riwayat): ?>
                            <?php
                                $searchTxt = strtolower($riwayat->keterangan . ' ' . $riwayat->nominal . ' ' . date('d M Y H:i', strtotime($riwayat->created_at)));
                            ?>
                            <tr class="row-mutasi-item" data-tipe="<?= $riwayat->jenis_transaksi ?>" data-search="<?= Html::encode($searchTxt) ?>">
                                <td class="ps-4 py-3">
                                    <span class="font-weight-bold text-dark"><?= date('d M Y', strtotime($riwayat->created_at)) ?></span><br>
                                    <small class="text-muted"><?= date('H:i', strtotime($riwayat->created_at)) ?> WIB</small>
                                </td>
                                <td class="text-dark font-weight-500 py-3"><?= Html::encode($riwayat->keterangan) ?></td>
                                <td class="text-center py-3">
                                    <?php if ($riwayat->jenis_transaksi === 'Masuk'): ?>
                                        <span class="badge bg-success-light text-success px-2 py-1"><i class="fas fa-arrow-down me-1"></i> Masuk</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-light text-danger px-2 py-1"><i class="fas fa-arrow-up me-1"></i> Keluar</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 font-weight-bold <?= $riwayat->jenis_transaksi === 'Masuk' ? 'text-success' : 'text-danger' ?> py-3" style="font-size: 1.05rem;">
                                    <?= $riwayat->jenis_transaksi === 'Masuk' ? '+' : '-' ?> Rp <?= number_format($riwayat->nominal, 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="empty-mutasi-state" style="display: none;">
                            <td colspan="4" class="text-center py-4 text-muted">
                                <i class="fas fa-search me-1"></i> Tidak ada transaksi uang saku yang sesuai dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- 🌟 RIWAYAT TAGIHAN LUNAS DENGAN FILTER & SEARCH 🌟 -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center mt-5 mb-3 gap-2">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <h5 class="font-weight-bold text-secondary m-0"><i class="fas fa-history me-2" aria-hidden="true"></i> Riwayat Tagihan Lunas</h5>
            <span class="badge bg-light text-secondary border px-2 py-1" id="count-tagihan-lunas"><?= count($tagihanLunas) ?> Transaksi</span>
        </div>
        
        <!-- Filter Controls Tagihan Lunas -->
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="btn-group btn-group-sm flex-wrap wali-filter-group" role="group" id="filter-tagihan-kategori">
                <button type="button" class="btn btn-outline-secondary active" data-kategori="all">Semua</button>
                <button type="button" class="btn btn-outline-success" data-kategori="spp">SPP</button>
                <button type="button" class="btn btn-outline-primary" data-kategori="pangkal">Pangkal</button>
                <button type="button" class="btn btn-outline-info" data-kategori="topup">Top-Up</button>
                <button type="button" class="btn btn-outline-secondary" data-kategori="lainnya">Lainnya</button>
            </div>
            <div class="wali-search-box">
                <input type="text" id="search-tagihan-lunas" class="form-control form-control-sm" placeholder="Cari tagihan lunas..." aria-label="Cari riwayat tagihan lunas">
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-5" style="border-radius: 15px; overflow: hidden; background: #fff;">
        <div class="card-body p-0">
            <?php if (empty($tagihanLunas)): ?>
                <div class="p-4 text-center">
                    <div class="mb-2 text-muted opacity-50"><i class="fas fa-receipt fa-2x" aria-hidden="true"></i></div>
                    <p class="text-muted font-weight-bold small mb-0">Belum ada riwayat tagihan lunas.</p>
                </div>
            <?php else: ?>
                <ul class="list-group list-group-flush" id="list-tagihan-lunas">
                    <?php foreach ($tagihanLunas as $lunas): ?>
                        <?php
                            $namaTagihan = strtolower($lunas->jenis_tagihan);
                            $kategori = 'lainnya';
                            if (strpos($namaTagihan, 'spp') !== false || strpos($namaTagihan, 'syahriah') !== false || strpos($namaTagihan, 'bulan') !== false) {
                                $kategori = 'spp';
                            } elseif (strpos($namaTagihan, 'gedung') !== false || strpos($namaTagihan, 'pangkal') !== false || strpos($namaTagihan, 'bangunan') !== false || strpos($namaTagihan, 'daftar ulang') !== false) {
                                $kategori = 'pangkal';
                            } elseif (strpos($namaTagihan, 'top') !== false || strpos($namaTagihan, 'saku') !== false || strpos($namaTagihan, 'saldo') !== false) {
                                $kategori = 'topup';
                            }

                            $searchData = strtolower($lunas->jenis_tagihan . ' ' . $lunas->nominal . ' ' . date('d M Y', strtotime($lunas->created_at ?? '')));
                        ?>
                        <li class="list-group-item d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 py-3 border-0 item-tagihan-lunas" 
                            data-kategori="<?= $kategori ?>" 
                            data-search="<?= Html::encode($searchData) ?>"
                            style="border-bottom: 1px dashed #e3e6f0 !important;">
                            <div class="d-flex align-items-center" style="min-inline-size: 0;">
                                <div class="icon-circle bg-success-light text-success me-3 d-none d-md-flex flex-shrink-0" style="width: 38px; height: 38px;">
                                    <i class="fas fa-check" aria-hidden="true"></i>
                                </div>
                                <div style="min-inline-size: 0;">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h6 class="mb-0 text-dark font-weight-bold text-break" style="font-size: 0.96rem;"><?= Html::encode($lunas->jenis_tagihan) ?></h6>
                                        <span class="badge bg-success-light text-success px-2 py-1" style="font-size: 0.72rem;"><i class="fas fa-shield-alt me-1" aria-hidden="true"></i> Lunas</span>
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        <i class="far fa-calendar-alt me-1" aria-hidden="true"></i> Dibayar: <?= !empty($lunas->updated_at) ? date('d M Y', strtotime($lunas->updated_at)) : date('d M Y', strtotime($lunas->created_at)) ?>
                                    </small>
                                </div>
                            </div>
                            <div class="d-flex flex-row flex-sm-column justify-content-between align-items-center align-items-sm-end gap-2 flex-shrink-0">
                                <h6 class="font-weight-bold text-dark mb-0 mb-sm-1 text-nowrap">Rp <?= number_format($lunas->nominal, 0, ',', '.') ?></h6>
                                <a href="<?= Url::to(['cetak-struk', 'id' => $lunas->id]) ?>" target="_blank" data-pjax="0" class="btn btn-sm btn-outline-primary rounded-pill px-3 font-weight-bold small transition-hover text-nowrap d-inline-flex align-items-center justify-content-center" style="font-size: 12px; min-height: 38px;">
                                    <i class="fas fa-print me-1" aria-hidden="true"></i> Cetak Struk
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    <li class="list-group-item text-center py-4 text-muted border-0" id="empty-lunas-state" style="display: none;">
                        <i class="fas fa-search me-1" aria-hidden="true"></i> Tidak ada riwayat tagihan lunas yang sesuai dengan filter.
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>

</div>

<style>
    /* Custom Utilities */
    .icon-circle { display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; }
    .bg-primary-light { background-color: #eaecf4; }
    .bg-success-light { background-color: #1cc88a20; }
    .bg-warning-light { background-color: #f6c23e20; }
    .bg-danger-light { background-color: #e74a3b20; }
    .badge-success-light { background-color: #1cc88a20; border: 1px solid #1cc88a50; }
    .badge-danger-light { background-color: #e74a3b20; border: 1px solid #e74a3b50; }
    .font-weight-500 { font-weight: 500; }
    .transition-hover { transition: all 0.2s ease-in-out; }
    .transition-hover:hover { transform: translateY(-2px); box-shadow: 0 .25rem .5rem rgba(0,0,0,.1); }

    /* Filter search box responsive */
    .wali-search-box {
        width: 220px;
        max-width: 100%;
    }
    .tagihan-action-col {
        flex-shrink: 0;
        max-width: 380px;
    }

    /* --- STYLING KARTU TAGIHAN --- */
    .card-tagihan-item { border: 2px solid transparent; }
    .card-tagihan-item:hover { border: 2px solid #eaecf4; transform: translateY(-2px); box-shadow: 0 .25rem .5rem rgba(0,0,0,.05)!important; }
    .card-tagihan-item.card-selected, .card-tagihan-item:has(input:checked) {
        background-color: #fff8f8 !important;
        border: 2px solid #e74a3b !important;
        box-shadow: 0 .25rem .5rem rgba(231, 74, 59, 0.12) !important;
        transform: translateY(0);
    }
    .prioritas-item {
        box-shadow: 0 .25rem .75rem rgba(245, 158, 11, 0.12) !important;
    }

    /* BAR KERANJANG: STICKY MENGIKUTI LEBAR KONTEN DI PC */
    .sticky-bottom-bar {
        position: sticky;
        bottom: 16px;
        z-index: 1030;
    }

    /* --- MEDIA QUERY: GAYA RESPONSIVE DI LAYAR HP (<768px) --- */
    @media (max-width: 767.98px) {
        html {
            scroll-padding-bottom: calc(6.5rem + env(safe-area-inset-bottom, 0px));
        }
        .portal-wali-full {
            padding-bottom: calc(110px + env(safe-area-inset-bottom, 0px)) !important;
        }
        .tagihan-action-col {
            max-width: 100%;
            width: 100%;
            padding-top: 10px;
            border-top: 1px dashed #e2e8f0;
        }
        .tagihan-btn-group > a,
        .tagihan-btn-group > button {
            flex: 1 1 auto;
            min-height: 40px;
            font-size: 0.8rem !important;
        }
        .wali-search-box {
            width: 100%;
            flex: 1 1 100%;
        }
        .wali-filter-group {
            width: 100%;
            display: flex;
            flex-wrap: wrap;
        }
        .wali-filter-group > .btn {
            flex: 1 1 auto;
        }
        .sticky-bottom-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            margin: 0 !important;
        }
        .checkout-box {
            border-radius: 18px 18px 0 0 !important;
            border-bottom: none !important;
            border-left: none !important;
            border-right: none !important;
            border-top: 3px solid #e74a3b !important;
            padding: 12px max(16px, env(safe-area-inset-right, 0px)) max(12px, env(safe-area-inset-bottom, 0px)) max(16px, env(safe-area-inset-left, 0px)) !important;
            box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.14) !important;
        }
        .checkout-box h4 { font-size: 1.2rem; }
        .checkout-box button { font-size: 0.9rem !important; }
        .btn-admin-top { bottom: calc(120px + env(safe-area-inset-bottom, 0px)) !important; }
        .border-right-md { border-right: none !important; border-bottom: 2px dashed #e3e6f0; padding-bottom: 15px; }
    }
</style>

<?php
$js = <<<JS
    // Helper fungsi hitung total tagihan terpilih
    function kalkulasiTotalTagihan() {
        var total = 0;
        var countChecked = 0;
        
        $('.cb-tagihan-wali').each(function() {
            var isChecked = this.checked;
            var card = $(this).closest('.card-tagihan-item');
            
            if (isChecked) {
                card.addClass('card-selected');
                var nom = parseFloat(this.getAttribute('data-nominal')) || parseFloat($(this).data('nominal')) || 0;
                total += nom;
                countChecked++;
            } else {
                card.removeClass('card-selected');
            }
        });
        
        $('#count-checked').text(countChecked);
        $('.count-checked-btn').text(countChecked);
        $('#text-total-bayar').text('Rp ' + Math.round(total).toLocaleString('id-ID'));
        
        var btn = $('#btn-submit-wali');
        if (countChecked > 0) {
            btn.prop('disabled', false)
               .removeAttr('disabled')
               .removeClass('btn-secondary text-white-50 disabled')
               .addClass('btn-danger text-white')
               .css({'pointer-events': 'auto', 'opacity': '1', 'cursor': 'pointer'});
        } else {
            btn.prop('disabled', true)
               .attr('disabled', 'disabled')
               .removeClass('btn-danger text-white')
               .addClass('btn-secondary text-white-50 disabled')
               .css({'pointer-events': 'none', 'opacity': '0.65', 'cursor': 'not-allowed'});
        }
    }

    // 1. Perubahan status centang checkbox (klik langsung, spasi keyboard, maupun change event)
    $(document).on('change click input', '.cb-tagihan-wali', function(e) {
        kalkulasiTotalTagihan();
    });

    // 2. Klik pada area kartu tagihan (selain tombol aksi / link / input / label / modal)
    $(document).on('click', '.select-tagihan-card', function(e) {
        if ($(e.target).closest('a, button, input, label, .btn, .modal').length > 0) {
            return;
        }
        var cb = $(this).find('.cb-tagihan-wali');
        if (cb.length > 0) {
            cb[0].checked = !cb[0].checked;
            kalkulasiTotalTagihan();
        }
    });

    // 3. Tombol 1-Klik Pilih Semua Tagihan Prioritas
    $(document).on('click', '#btn-pilih-semua-prioritas', function(e) {
        e.preventDefault();
        var prioritasBoxes = $('.cb-tagihan-wali[data-prioritas="1"]');
        var anyUnchecked = false;
        prioritasBoxes.each(function() {
            if (!this.checked) anyUnchecked = true;
        });

        prioritasBoxes.each(function() {
            this.checked = anyUnchecked;
        });
        kalkulasiTotalTagihan();
        
        if ($('.card-tagihan-item.prioritas-item').length > 0) {
            $('html, body').animate({
                scrollTop: $('.card-tagihan-item.prioritas-item').first().offset().top - 120
            }, 400);
        }
    });

    // 4. Tombol Toggle Semua Tagihan
    $(document).on('click', '#btn-toggle-semua-tagihan', function(e) {
        e.preventDefault();
        var allBoxes = $('.cb-tagihan-wali');
        var allChecked = true;
        allBoxes.each(function() {
            if (!this.checked) allChecked = false;
        });

        allBoxes.each(function() {
            this.checked = !allChecked;
        });
        $(this).html(allChecked ? '<i class="fas fa-check-double me-1"></i> Pilih Semua' : '<i class="fas fa-times me-1"></i> Batal Semua');
        kalkulasiTotalTagihan();
    });

    // 5. Validasi form saat checkout massal dikirim
    $(document).on('submit', '#form-portal-wali', function(e) {
        var count = 0;
        $('.cb-tagihan-wali').each(function() {
            if (this.checked) count++;
        });
        if (count === 0) {
            e.preventDefault();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pilih Tagihan',
                    text: 'Silakan centang minimal satu tagihan yang ingin dibayar sekaligus.'
                });
            } else {
                alert('Silakan pilih minimal satu tagihan yang ingin dibayar sekaligus dengan mencentang kotaknya.');
            }
            return false;
        }
        $('#btn-submit-wali').css({'pointer-events': 'none', 'opacity': '0.85'}).html('<i class="fas fa-spinner fa-spin me-1"></i> Memproses...');
    });

    // Jalankan kalkulasi saat pertama kali halaman dimuat
    kalkulasiTotalTagihan();

    // 🛡️ PRESET BUTTON UNTUK LIMIT UANG SAKU
    $(document).on('click', '.btn-preset-limit', function() {
        var val = $(this).data('limit');
        $('#input-limit-harian').val(val);
        $('.btn-preset-limit').removeClass('btn-primary text-white').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-primary text-white');
    });

    // =========================================================================
    // 🌟 LOGIKA MODAL CICIL WALI SANTRI 🌟
    // =========================================================================
    var currentSisaCicil = 0;
    var currentTotalCicil = 0;

    $(document).on('click', '.btn-open-cicil-wali', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var id = $(this).attr('data-id');
        var judul = $(this).attr('data-judul') || $(this).data('judul');
        var total = parseInt($(this).attr('data-total')) || 0;
        var terbayar = parseInt($(this).attr('data-terbayar')) || 0;
        var sisa = parseInt($(this).attr('data-sisa')) || 0;

        currentSisaCicil = sisa;
        currentTotalCicil = total;

        $('#modal-cicil-tagihan-id').val(id);
        $('#modal-cicil-judul').text(judul);
        $('#modal-cicil-total').text('Rp ' + total.toLocaleString('id-ID'));
        $('#modal-cicil-terbayar').text('Rp ' + terbayar.toLocaleString('id-ID'));
        $('#modal-cicil-sisa').text('Rp ' + sisa.toLocaleString('id-ID'));

        // Default nominal: 50% dari sisa atau min 10.000 (dibulatkan ke ribuan)
        var defaultNominal = Math.min(sisa, Math.max(10000, Math.round((sisa / 2) / 10000) * 10000));
        if (defaultNominal <= 0) defaultNominal = sisa;
        $('#input-modal-cicil-nominal').attr('max', sisa).val(defaultNominal);
        updatePreviewCicil(defaultNominal);

        var modalEl = document.getElementById('modalCicilWali');
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else if (typeof $ !== 'undefined' && typeof $(modalEl).modal === 'function') {
            $(modalEl).modal('show');
        } else {
            $(modalEl).addClass('show').css('display', 'block');
            $('body').addClass('modal-open').append('<div class="modal-backdrop fade show"></div>');
        }
    });

    // Tutup modal cicilan
    $(document).on('click', '#modalCicilWali [data-bs-dismiss="modal"], #modalCicilWali [data-dismiss="modal"]', function() {
        var modalEl = document.getElementById('modalCicilWali');
        if (window.bootstrap && window.bootstrap.Modal) {
            var inst = window.bootstrap.Modal.getInstance(modalEl);
            if (inst) inst.hide();
        } else if (typeof $ !== 'undefined' && typeof $(modalEl).modal === 'function') {
            $(modalEl).modal('hide');
        } else {
            $(modalEl).removeClass('show').css('display', 'none');
            $('body').removeClass('modal-open');
            $('.modal-backdrop').remove();
        }
    });

    function updatePreviewCicil(nominal) {
        nominal = parseInt(nominal) || 0;
        var sisaNanti = Math.max(0, currentSisaCicil - nominal);
        
        $('#preview-cicil-bayar').text('Rp ' + nominal.toLocaleString('id-ID'));
        $('#preview-cicil-sisa').text('Rp ' + sisaNanti.toLocaleString('id-ID'));

        if (nominal < 10000) {
            $('#text-modal-cicil-persen').html('<span class="text-danger">Minimal Rp 10.000</span>');
            $('#btn-submit-modal-cicil').prop('disabled', true);
        } else if (nominal > currentSisaCicil) {
            $('#text-modal-cicil-persen').html('<span class="text-danger">Melebihi sisa tagihan!</span>');
            $('#btn-submit-modal-cicil').prop('disabled', true);
        } else {
            var persen = currentTotalCicil > 0 ? Math.round((nominal / currentTotalCicil) * 100) : 0;
            $('#text-modal-cicil-persen').html('<span class="text-success">Mencakup ' + persen + '% dari total tagihan</span>');
            $('#btn-submit-modal-cicil').prop('disabled', false);
        }
    }

    $(document).on('input change keyup', '#input-modal-cicil-nominal', function() {
        updatePreviewCicil($(this).val());
        $('.btn-preset-cicil-wali').removeClass('active');
    });

    $(document).on('click', '.btn-preset-cicil-wali', function(e) {
        e.preventDefault();
        $('.btn-preset-cicil-wali').removeClass('active');
        $(this).addClass('active');

        var tipe = $(this).data('tipe');
        var val = $(this).data('val');
        var targetNominal = 0;

        if (tipe === 'lunas') {
            targetNominal = currentSisaCicil;
        } else if (tipe === 'persen') {
            targetNominal = Math.round((currentSisaCicil * (parseInt(val) / 100)) / 1000) * 1000;
            if (targetNominal < 10000) targetNominal = Math.min(10000, currentSisaCicil);
        } else if (tipe === 'fix') {
            targetNominal = Math.min(currentSisaCicil, parseInt(val));
        }

        $('#input-modal-cicil-nominal').val(targetNominal);
        updatePreviewCicil(targetNominal);
    });

    $(document).on('submit', '#form-modal-cicil-wali', function(e) {
        var nominal = parseInt($('#input-modal-cicil-nominal').val()) || 0;
        if (nominal < 10000) {
            e.preventDefault();
            alert('Nominal pembayaran cicilan minimal Rp 10.000.');
            return false;
        }
        if (nominal > currentSisaCicil) {
            e.preventDefault();
            alert('Nominal pembayaran cicilan melebihi sisa tagihan!');
            return false;
        }
        $('#btn-submit-modal-cicil').css({'pointer-events': 'none', 'opacity': '0.8'}).html('<i class="fas fa-spinner fa-spin me-1"></i> Memproses...');
    });

    // =========================================================================
    // 🔍 FILTER & SEARCH RIWAYAT TAGIHAN LUNAS
    // =========================================================================
    var activeKategoriLunas = 'all';
    var searchKeywordLunas = '';

    function filterTagihanLunas() {
        var visibleCount = 0;
        $('.item-tagihan-lunas').each(function() {
            var itemKategori = $(this).data('kategori');
            var itemSearch = ($(this).data('search') || '').toString().toLowerCase();

            var matchKategori = (activeKategoriLunas === 'all' || itemKategori === activeKategoriLunas);
            var matchSearch = (searchKeywordLunas === '' || itemSearch.indexOf(searchKeywordLunas) !== -1);

            if (matchKategori && matchSearch) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        $('#count-tagihan-lunas').text(visibleCount + ' Transaksi');
        if (visibleCount === 0) {
            $('#empty-lunas-state').show();
        } else {
            $('#empty-lunas-state').hide();
        }
    }

    $(document).on('click', '#filter-tagihan-kategori button', function() {
        $('#filter-tagihan-kategori button').removeClass('active');
        $(this).addClass('active');
        activeKategoriLunas = $(this).data('kategori');
        filterTagihanLunas();
    });

    $(document).on('input', '#search-tagihan-lunas', function() {
        searchKeywordLunas = $(this).val().toLowerCase().trim();
        filterTagihanLunas();
    });

    // =========================================================================
    // 🔍 FILTER & SEARCH RIWAYAT MUTASI UANG SAKU
    // =========================================================================
    var activeTipeMutasi = 'all';
    var searchKeywordMutasi = '';

    function filterMutasiUangSaku() {
        var visibleCount = 0;
        $('.row-mutasi-item').each(function() {
            var itemTipe = $(this).data('tipe');
            var itemSearch = ($(this).data('search') || '').toString().toLowerCase();

            var matchTipe = (activeTipeMutasi === 'all' || itemTipe === activeTipeMutasi);
            var matchSearch = (searchKeywordMutasi === '' || itemSearch.indexOf(searchKeywordMutasi) !== -1);

            if (matchTipe && matchSearch) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        if (visibleCount === 0) {
            $('#empty-mutasi-state').show();
        } else {
            $('#empty-mutasi-state').hide();
        }
    }

    $(document).on('click', '#filter-mutasi-tipe button', function() {
        $('#filter-mutasi-tipe button').removeClass('active');
        $(this).addClass('active');
        activeTipeMutasi = $(this).data('tipe');
        filterMutasiUangSaku();
    });

    $(document).on('input', '#search-mutasi', function() {
        searchKeywordMutasi = $(this).val().toLowerCase().trim();
        filterMutasiUangSaku();
    });
JS;
$this->registerJs($js);
?>