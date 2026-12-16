<?php

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\PesanPengaduan;

$this->title = 'Pesan: ' . $model->subjek;
$this->params['breadcrumbs'][] = ['label' => 'Kotak Pesan Masuk', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->nama;
\yii\web\YiiAsset::register($this);

$waUrl = $model->getWhatsappUrl();
$emailSubject = rawurlencode("[Tanggapan Pesantren Darul Hikmah] Re: " . $model->subjek);
$emailBody = rawurlencode("Assalamu'alaikum Wr. Wb. Yth. " . $model->nama . ",\n\nMenanggapi pesan Anda perihal \"" . $model->subjek . "\":\n\n");
$emailUrl = "mailto:" . htmlspecialchars($model->email) . "?subject=" . $emailSubject . "&body=" . $emailBody;
?>

<div class="pesan-pengaduan-view">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Pesan', ['index'], ['class' => 'btn btn-light border shadow-sm font-weight-bold rounded-pill px-3 mr-2']) ?>
        </div>
        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <!-- Ubah Status Manual -->
            <div class="btn-group mr-2">
                <button type="button" class="btn btn-outline-secondary dropdown-toggle rounded-pill px-3 font-weight-bold" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    Status: <?= $model->getStatusBadge() ?>
                </button>
                <div class="dropdown-menu dropdown-menu-right shadow border-0" style="border-radius: 10px;">
                    <h6 class="dropdown-header font-weight-bold">Ubah Status Pesan</h6>
                    <a class="dropdown-item" href="<?= Url::to(['tandai-status', 'id' => $model->id, 'status' => PesanPengaduan::STATUS_BARU]) ?>"><i class="fas fa-envelope text-warning mr-2"></i> Tandai Baru</a>
                    <a class="dropdown-item" href="<?= Url::to(['tandai-status', 'id' => $model->id, 'status' => PesanPengaduan::STATUS_DIBACA]) ?>"><i class="fas fa-envelope-open text-info mr-2"></i> Tandai Dibaca</a>
                    <a class="dropdown-item" href="<?= Url::to(['tandai-status', 'id' => $model->id, 'status' => PesanPengaduan::STATUS_DIBALAS]) ?>"><i class="fas fa-reply text-success mr-2"></i> Tandai Dibalas</a>
                    <a class="dropdown-item" href="<?= Url::to(['tandai-status', 'id' => $model->id, 'status' => PesanPengaduan::STATUS_ARSIP]) ?>"><i class="fas fa-archive text-secondary mr-2"></i> Arsipkan</a>
                </div>
            </div>

            <?= Html::a('<i class="fas fa-trash mr-1"></i> Hapus Pesan', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger shadow-sm font-weight-bold rounded-pill px-3',
                'data' => [
                    'confirm' => 'Yakin ingin menghapus pesan dari "' . Html::encode($model->nama) . '"?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="row">
        <!-- KOLOM KIRI: DETAIL PENGIRIM & STATUS -->
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-user-circle text-primary mr-2"></i> Data Pengirim</h6>
                </div>
                <div class="card-body p-4">
                    <div class="text-center mb-3">
                        <div class="rounded-circle bg-light text-primary font-weight-bold d-inline-flex align-items-center justify-content-center shadow-sm mb-2" style="width: 64px; height: 64px; font-size: 1.6rem; border: 2px solid #007bff;">
                            <?= strtoupper(mb_substr($model->nama, 0, 1)) ?>
                        </div>
                        <h5 class="font-weight-bold text-dark mb-0"><?= Html::encode($model->nama) ?></h5>
                        <small class="text-muted"><i class="far fa-clock mr-1"></i> Masuk: <?= date('d M Y, H:i', strtotime($model->created_at)) ?> WIB</small>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label class="text-muted small font-weight-bold text-uppercase d-block mb-1">Alamat Email</label>
                        <a href="mailto:<?= Html::encode($model->email) ?>" class="text-dark font-weight-bold d-block text-truncate">
                            <i class="fas fa-envelope text-info mr-1"></i> <?= Html::encode($model->email) ?>
                        </a>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small font-weight-bold text-uppercase d-block mb-1">Nomor WhatsApp / HP</label>
                        <?php if (!empty($model->whatsapp)): ?>
                            <span class="text-dark font-weight-bold d-block mb-2">
                                <i class="fab fa-whatsapp text-success mr-1"></i> <?= Html::encode($model->whatsapp) ?>
                            </span>
                            <a href="<?= $waUrl ?>" target="_blank" class="btn btn-success btn-sm btn-block rounded-pill font-weight-bold shadow-sm py-2">
                                <i class="fab fa-whatsapp mr-1"></i> Balas Langsung di WhatsApp
                            </a>
                        <?php else: ?>
                            <span class="text-muted font-italic">- Tidak dicantumkan -</span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small font-weight-bold text-uppercase d-block mb-1">Balas via Email</label>
                        <a href="<?= $emailUrl ?>" class="btn btn-outline-primary btn-sm btn-block rounded-pill font-weight-bold py-2">
                            <i class="fas fa-paper-plane mr-1"></i> Buka Aplikasi Email
                        </a>
                    </div>

                    <hr>

                    <div class="small text-muted">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Status Pesan:</span>
                            <span><?= $model->getStatusBadge() ?></span>
                        </div>
                        <?php if (!empty($model->ip_address)): ?>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Alamat IP:</span>
                                <code><?= Html::encode($model->ip_address) ?></code>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: ISI PESAN & TINDAK LANJUT -->
        <div class="col-md-8">
            <!-- KARTU ISI PESAN -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small text-uppercase font-weight-bold d-block">Subjek Pesan</span>
                        <h5 class="m-0 font-weight-bold text-dark"><?= Html::encode($model->subjek) ?></h5>
                    </div>
                    <div>
                        <?= $model->getStatusBadge() ?>
                    </div>
                </div>
                <div class="card-body p-4">
                    <label class="text-muted small font-weight-bold text-uppercase d-block mb-2">Isi Pesan / Pertanyaan Lengkap:</label>
                    <div class="p-3 rounded-3 bg-light border" style="font-size: 1.05rem; line-height: 1.7; white-space: pre-wrap; color: #2d3748; min-height: 140px;">
                        <?= Html::encode($model->pesan) ?>
                    </div>
                </div>
            </div>

            <!-- KARTU TINDAK LANJUT / CATATAN BALASAN -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-reply-all text-success mr-2"></i> Tindak Lanjut & Catatan Balasan Petugas
                    </h6>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($model->catatan_balasan)): ?>
                        <div class="alert alert-success border-0 shadow-sm rounded-3 p-3 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="text-success font-weight-bold">
                                    <i class="fas fa-check-circle mr-1"></i> Catatan Balasan Terakhir:
                                </strong>
                                <small class="text-muted">
                                    <?= !empty($model->dibalas_pada) ? date('d M Y, H:i', strtotime($model->dibalas_pada)) . ' WIB' : '' ?>
                                    <?= ($model->petugasBalas) ? ' oleh ' . Html::encode($model->petugasBalas->username) : '' ?>
                                </small>
                            </div>
                            <div style="white-space: pre-wrap; font-size: 0.95rem; color: #155724;">
                                <?= Html::encode($model->catatan_balasan) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                        
                        <div class="form-group">
                            <label class="font-weight-bold text-dark">
                                Tuliskan Catatan Balasan / Rangkuman Respon:
                            </label>
                            <textarea name="catatan_balasan" rows="4" class="form-control" placeholder="Contoh: Sudah dihubungi via WhatsApp nomor 0812... dan sudah dijelaskan mengenai alur pendaftaran santri baru..."><?= Html::encode($model->catatan_balasan) ?></textarea>
                            <small class="text-muted font-italic">Catatan ini tersimpan di sistem internal pesantren sebagai bukti tindak lanjut pengaduan.</small>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="tandai_dibalas" value="1" id="tandaiDibalasCheck" <?= ($model->status === PesanPengaduan::STATUS_DIBALAS) ? 'checked' : 'checked' ?>>
                            <label class="form-check-label font-weight-bold text-dark" for="tandaiDibalasCheck">
                                Sekaligus ubah status pesan menjadi <span class="badge badge-success">Dibalas</span>
                            </label>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <button type="submit" class="btn btn-success font-weight-bold rounded-pill px-4 shadow-sm mr-2">
                                <i class="fas fa-save mr-1"></i> Simpan Catatan Tindak Lanjut
                            </button>
                            <?php if (!empty($model->whatsapp)): ?>
                                <a href="<?= $waUrl ?>" target="_blank" class="btn btn-outline-success font-weight-bold rounded-pill px-3">
                                    <i class="fab fa-whatsapp mr-1"></i> Balas ke WhatsApp Dulu
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
