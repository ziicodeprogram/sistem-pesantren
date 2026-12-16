<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;

$this->title = 'Detail Calon Santri: ' . Html::encode($model->nama_lengkap);
$this->params['breadcrumbs'][] = ['label' => 'PPDB & Seleksi', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$santri = $model->santri;
$nis = $santri ? $santri->nis : '-';
$linkDaftarUlang = $model->getDaftarUlangUrl();
$kelengkapan = $model->hitungKelengkapanBerkas();
?>

<div class="pendaftaran-ppdb-view pb-5">
    
    <!-- 🌟 TOP ACTION BAR 🌟 -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                <i class="fas fa-user-graduate text-success"></i> <?= Html::encode($model->nama_lengkap) ?>
            </h4>
            <small class="text-muted">
                No. Registrasi: <span class="fw-bold text-dark"><?= Html::encode($model->no_pendaftaran) ?></span> | 
                Unit: <span class="badge bg-info"><?= Html::encode($model->getUnitName()) ?></span>
            </small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['index'], ['class' => 'btn btn-outline-secondary btn-sm rounded-pill fw-bold px-3']) ?>
            
            <?php if ($model->status_pendaftaran !== 'Diterima'): ?>
                <?= Html::a('<i class="fas fa-check-circle me-1"></i> Terima Siswa & Kirim WA', ['terima', 'id' => $model->id], [
                    'class' => 'btn btn-success btn-sm rounded-pill fw-bold px-3 shadow-sm',
                    'data-confirm' => "Yakin ingin MENERIMA calon santri ini?\n\n• Data otomatis masuk ke database santri (dibuatkan NIS & akun login)\n• Notifikasi WhatsApp kelulusan & link daftar ulang akan dikirim ke {$model->no_hp_ortu}",
                    'data-method' => 'post'
                ]) ?>
            <?php else: ?>
                <?= Html::a('<i class="fab fa-whatsapp me-1"></i> Kirim Ulang WA Kelulusan', ['kirim-wa', 'id' => $model->id], [
                    'class' => 'btn btn-outline-success btn-sm rounded-pill fw-bold px-3 shadow-sm',
                    'data-confirm' => "Kirim ulang pesan pengumuman kelulusan dan tautan daftar ulang ke {$model->no_hp_ortu}?",
                    'data-method' => 'post'
                ]) ?>
            <?php endif; ?>

            <?php if ($santri): ?>
                <?= Html::a('<i class="fas fa-user-check me-1"></i> Buka Profil Santri', ['/santri/view', 'id' => $santri->id], ['class' => 'btn btn-primary btn-sm rounded-pill fw-bold px-3 shadow-sm']) ?>
            <?php endif; ?>

            <?= Html::a('<i class="fas fa-pencil-alt me-1"></i> Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-warning btn-sm rounded-pill fw-bold px-3 shadow-sm text-dark']) ?>
            
            <?= Html::a('<i class="fas fa-trash me-1"></i> Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger btn-sm rounded-pill fw-bold px-3',
                'data' => ['confirm' => 'Yakin ingin menghapus calon santri ini?', 'method' => 'post']
            ]) ?>
        </div>
    </div>

    <!-- 🌟 BANNER STATUS PENERIMAAN & WHATSAPP 🌟 -->
    <div class="row g-4 mb-4">
        
        <!-- KARTU STATUS KELULUSAN -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden bg-white" style="border: 1px solid <?= $model->status_pendaftaran === 'Diterima' ? '#10b981' : '#e2e8f0' ?> !important;">
                <!-- Accent Line Top -->
                <div style="height: 4px; background: <?= $model->status_pendaftaran === 'Diterima' ? 'linear-gradient(90deg, #10b981, #059669)' : ($model->status_pendaftaran === 'Ditolak' ? 'linear-gradient(90deg, #ef4444, #dc2626)' : 'linear-gradient(90deg, #0284c7, #2563eb)') ?>;"></div>
                
                <div class="p-4 d-flex flex-column justify-content-between h-100">
                    <div>
                        <!-- Header Status -->
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: <?= $model->status_pendaftaran === 'Diterima' ? '#dcfce7; color: #15803d;' : '#f1f5f9; color: #334155;' ?>;">
                                    <i class="fas <?= $model->status_pendaftaran === 'Diterima' ? 'fa-user-check' : 'fa-clipboard-check' ?> fs-6"></i>
                                </div>
                                <div>
                                    <span class="text-uppercase fw-bold text-secondary small d-block" style="letter-spacing: 0.05em; font-size: 11px;">Status Penerimaan PPDB</span>
                                    <span class="text-dark fw-bold" style="font-size: 13px;">Keputusan Panitia Seleksi</span>
                                </div>
                            </div>
                            <div>
                                <?php if ($model->status_pendaftaran === 'Diterima'): ?>
                                    <span class="badge bg-success text-white px-3 py-2 fw-bold shadow-sm rounded-pill" style="font-size: 12.5px; letter-spacing: 0.02em;">
                                        <i class="fas fa-check-circle me-1"></i> RESMI DITERIMA
                                    </span>
                                <?php elseif ($model->status_pendaftaran === 'Lulus Tes'): ?>
                                    <span class="badge bg-primary text-white px-3 py-2 fw-bold shadow-sm rounded-pill" style="font-size: 12.5px;">
                                        <i class="fas fa-award me-1"></i> LULUS TES
                                    </span>
                                <?php elseif ($model->status_pendaftaran === 'Ditolak'): ?>
                                    <span class="badge bg-danger text-white px-3 py-2 fw-bold shadow-sm rounded-pill" style="font-size: 12.5px;">
                                        <i class="fas fa-times-circle me-1"></i> DITOLAK
                                    </span>
                                <?php elseif ($model->status_pendaftaran === 'Cadangan'): ?>
                                    <span class="badge bg-secondary text-white px-3 py-2 fw-bold shadow-sm rounded-pill" style="font-size: 12.5px;">
                                        <i class="fas fa-user-clock me-1"></i> CADANGAN
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark px-3 py-2 fw-bold shadow-sm rounded-pill" style="font-size: 12.5px;">
                                        <i class="fas fa-hourglass-half me-1"></i> <?= Html::encode($model->status_pendaftaran ?: 'Menunggu') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Grid Info Kontras Tinggi & Sangat Terbaca -->
                        <div class="row g-3">
                            <!-- Box NIS Resmi -->
                            <div class="col-6">
                                <div class="p-3 rounded-3 h-100" style="background: <?= $nis !== '-' ? '#f0fdf4; border: 1px solid #bbf7d0;' : '#f8fafc; border: 1px solid #e2e8f0;' ?>;">
                                    <small class="text-secondary d-block fw-semibold mb-1" style="font-size: 11px;">
                                        <i class="fas fa-id-badge text-primary me-1"></i> NIS RESMI SANTRI
                                    </small>
                                    <div class="fw-bold fs-5 <?= $nis !== '-' ? 'text-success' : 'text-muted' ?>" style="letter-spacing: 0.03em;">
                                        <?= Html::encode($nis) ?>
                                    </div>
                                    <small class="text-muted d-block mt-1" style="font-size: 10.5px;">
                                        <?= $nis !== '-' ? 'Terdaftar di buku induk santri' : 'Belum diterbitkan' ?>
                                    </small>
                                </div>
                            </div>

                            <!-- Box Status Daftar Ulang -->
                            <div class="col-6">
                                <div class="p-3 rounded-3 h-100" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <small class="text-secondary d-block fw-semibold mb-1" style="font-size: 11px;">
                                        <i class="fas fa-file-signature text-info me-1"></i> STATUS DAFTAR ULANG
                                    </small>
                                    <?php 
                                        $statDU = $model->status_daftar_ulang ?: 'Belum Daftar Ulang';
                                        $badgeDU = 'bg-secondary text-white';
                                        $iconDU = 'fa-clock';
                                        if ($statDU === 'Terverifikasi') {
                                            $badgeDU = 'bg-success text-white';
                                            $iconDU = 'fa-check-double';
                                        } elseif ($statDU === 'Menunggu Verifikasi') {
                                            $badgeDU = 'bg-warning text-dark';
                                            $iconDU = 'fa-hourglass-half';
                                        }
                                    ?>
                                    <div class="mt-1">
                                        <span class="badge <?= $badgeDU ?> fw-bold px-2.5 py-1.5" style="font-size: 12px;">
                                            <i class="fas <?= $iconDU ?> me-1"></i> <?= Html::encode($statDU) ?>
                                        </span>
                                    </div>
                                    <small class="text-muted d-block mt-1.5" style="font-size: 10.5px;">
                                        <?= $model->tanggal_daftar_ulang ? date('d M Y H:i', strtotime($model->tanggal_daftar_ulang)) . ' WIB' : 'Menunggu berkas' ?>
                                    </small>
                                </div>
                            </div>

                            <!-- Unit / Jenjang -->
                            <div class="col-6">
                                <div class="p-2.5 rounded-3 bg-light border border-light-subtle h-100">
                                    <small class="text-secondary d-block fw-semibold mb-0.5" style="font-size: 11px;">
                                        <i class="fas fa-school text-secondary me-1"></i> Unit / Jenjang
                                    </small>
                                    <strong class="text-dark d-block" style="font-size: 13.5px;">
                                        <?= Html::encode($model->getUnitName()) ?>
                                        <?php if (!empty($model->tahun_masuk_sekolah)): ?>
                                            <span class="badge bg-primary text-white ms-1" style="font-size: 10.5px;">Masuk <?= Html::encode((string)$model->tahun_masuk_sekolah) ?></span>
                                        <?php endif; ?>
                                    </strong>
                                </div>
                            </div>

                            <!-- Jalur Pendaftaran -->
                            <div class="col-6">
                                <div class="p-2.5 rounded-3 bg-light border border-light-subtle h-100">
                                    <small class="text-secondary d-block fw-semibold mb-0.5" style="font-size: 11px;">
                                        <i class="fas fa-route text-secondary me-1"></i> Jalur Pendaftaran
                                    </small>
                                    <strong class="text-dark d-block" style="font-size: 13.5px;">
                                        <?= Html::encode($model->jalur_pendaftaran) ?> 
                                        <span class="text-muted fw-normal" style="font-size: 11.5px;">(<?= Html::encode($model->jenis_pendaftaran) ?>)</span>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($model->status_pendaftaran === 'Diterima'): ?>
                        <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-2">
                            <?php if ($model->status_daftar_ulang !== 'Terverifikasi'): ?>
                                <?= Html::a('<i class="fas fa-check-double me-1"></i> Verifikasi Berkas', ['verifikasi-berkas', 'id' => $model->id, 'status' => 'Terverifikasi'], [
                                    'class' => 'btn btn-primary btn-sm rounded-pill fw-bold px-3 shadow-sm',
                                    'data-method' => 'post'
                                ]) ?>
                            <?php endif; ?>
                            <a href="<?= $linkDaftarUlang ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-pill fw-bold px-3">
                                <i class="fas fa-external-link-alt me-1"></i> Buka Form Daftar Ulang
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- KARTU WHATSAPP GATEWAY & TAUTAN DAFTAR ULANG -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div style="height: 4px; background: linear-gradient(90deg, #22c55e, #16a34a);"></div>
                <div class="p-4 d-flex flex-column justify-content-between h-100">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #dcfce7; color: #16a34a;">
                                    <i class="fab fa-whatsapp fs-5"></i>
                                </div>
                                <div>
                                    <span class="text-uppercase fw-bold text-secondary small d-block" style="letter-spacing: 0.05em; font-size: 11px;">WhatsApp Gateway Info</span>
                                    <span class="text-dark fw-bold" style="font-size: 13px;">Notifikasi & Link Daftar Ulang</span>
                                </div>
                            </div>
                            <div>
                                <?php if ($model->pesan_wa_terkirim): ?>
                                    <span class="badge bg-success text-white px-3 py-2 fw-bold shadow-sm rounded-pill" style="font-size: 12px;"><i class="fas fa-check-double me-1"></i> WA Terkirim</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary text-white px-3 py-2 fw-bold shadow-sm rounded-pill" style="font-size: 12px;"><i class="fas fa-clock me-1"></i> Belum Dikirim</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <small class="text-secondary d-block fw-semibold mb-1" style="font-size: 11px;">
                                <i class="fab fa-whatsapp text-success me-1"></i> NOMOR WHATSAPP ORANG TUA / WALI
                            </small>
                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $model->no_hp_ortu) ?>" target="_blank" class="text-success fw-bold fs-5 text-decoration-none d-inline-flex align-items-center gap-1">
                                <i class="fab fa-whatsapp"></i> <?= Html::encode($model->no_hp_ortu) ?>
                                <i class="fas fa-external-link-alt ms-1 text-muted" style="font-size: 12px;"></i>
                            </a>
                            <?php if (!empty($model->waktu_wa_terkirim)): ?>
                                <small class="text-muted d-block mt-1"><i class="fas fa-history me-1"></i> Terakhir dikirim: <?= date('d M Y H:i', strtotime($model->waktu_wa_terkirim)) ?> WIB</small>
                            <?php endif; ?>
                        </div>

                        <div>
                            <small class="text-secondary d-block fw-semibold mb-1" style="font-size: 11px;">
                                <i class="fas fa-link text-primary me-1"></i> TAUTAN KHUSUS FORMULIR DAFTAR ULANG
                            </small>
                            <div class="input-group">
                                <input type="text" class="form-control form-control-sm bg-light" id="inputLinkDaftarUlang" value="<?= Html::encode($linkDaftarUlang) ?>" readonly>
                                <button class="btn btn-outline-secondary btn-sm" type="button" onclick="navigator.clipboard.writeText(document.getElementById('inputLinkDaftarUlang').value); alert('Tautan daftar ulang berhasil disalin!');">
                                    <i class="fas fa-copy me-1"></i> Salin
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- 🌟 BAGIAN BERKAS PERSYARATAN DAFTAR ULANG (6 BERKAS) 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-0 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-bottom: 2px solid #f1f5f9;">
            <div>
                <h5 class="fw-bold text-dark m-0"><i class="fas fa-folder-open text-warning me-2"></i> Berkas Persyaratan Pendaftaran Ulang</h5>
                <small class="text-muted">Kelengkapan 6 dokumen persyaratan calon santri baru</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge <?= $kelengkapan['lengkap'] ? 'bg-success' : 'bg-warning text-dark' ?> fw-bold px-3 py-2" style="font-size: 13px;">
                    Progress: <?= $kelengkapan['terisiSemua'] ?>/<?= $kelengkapan['totalSemua'] ?> Dokumen (<?= $kelengkapan['persen'] ?>%)
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="row g-3">
                <?php
                $daftarBerkas = [
                    'kk' => ['judul' => '1. Fotokopi Kartu Keluarga (KK)', 'ket' => '2 Lembar fotokopi / scan KK asli', 'file' => $model->berkas_kk, 'wajib' => true, 'icon' => 'fa-users', 'color' => 'text-primary'],
                    'akta' => ['judul' => '2. Fotokopi Akta Kelahiran', 'ket' => 'Scan / fotokopi akta kelahiran calon santri', 'file' => $model->berkas_akta, 'wajib' => true, 'icon' => 'fa-baby', 'color' => 'text-info'],
                    'rapor' => ['judul' => '3. Fotokopi Rapor 2 Semester', 'ket' => 'Nilai & identitas rapor 2 semester terakhir', 'file' => $model->berkas_rapor, 'wajib' => true, 'icon' => 'fa-book-reader', 'color' => 'text-warning'],
                    'foto' => ['judul' => '4. Pas Foto 3x4 Berwarna', 'ket' => '4 Lembar foto formal berlatar merah/biru', 'file' => $model->berkas_foto, 'wajib' => true, 'icon' => 'fa-portrait', 'color' => 'text-success', 'is_img' => true],
                    'ijazah' => ['judul' => '5. SKL / Ijazah', 'ket' => 'Surat Keterangan Lulus / ijazah sekolah asal', 'file' => $model->berkas_ijazah, 'wajib' => false, 'icon' => 'fa-graduation-cap', 'color' => 'text-secondary'],
                    'prestasi' => ['judul' => '6. Sertifikat / Piagam Prestasi', 'ket' => 'Khusus Jalur Prestasi (opsional reguler)', 'file' => $model->berkas_prestasi, 'wajib' => ($model->jalur_pendaftaran === 'Prestasi'), 'icon' => 'fa-trophy', 'color' => 'text-warning'],
                ];

                foreach ($daftarBerkas as $kode => $b):
                    $adaFile = !empty($b['file']);
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="p-3 rounded-4 border <?= $adaFile ? 'border-success bg-white shadow-sm' : 'border-light bg-light' ?> h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                        <i class="fas <?= $b['icon'] ?> <?= $b['color'] ?> me-1"></i> <?= $b['judul'] ?>
                                    </div>
                                    <?php if ($adaFile): ?>
                                        <span class="badge bg-success text-white" style="font-size: 10px;">
                                            <i class="fas fa-check-circle me-1"></i> Terunggah
                                        </span>
                                    <?php else: ?>
                                        <span class="badge <?= $b['wajib'] ? 'bg-danger text-white' : 'bg-secondary text-white' ?>" style="font-size: 10px;">
                                            <?= $b['wajib'] ? 'Wajib' : 'Jika Ada' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted d-block mb-3" style="font-size: 11.5px;"><?= $b['ket'] ?></small>
                            </div>

                            <div>
                                <?php if ($adaFile): ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 bg-white rounded-3 border border-success">
                                        <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                            <?php if (!empty($b['is_img'])): ?>
                                                <img src="<?= Url::to(['pendaftaran-ppdb/download-berkas', 'id' => $model->id, 'jenis' => $kode]) ?>" class="rounded" style="width: 28px; height: 35px; object-fit: cover;" alt="Foto">
                                            <?php else: ?>
                                                <i class="fas fa-file-pdf text-danger fa-lg"></i>
                                            <?php endif; ?>
                                            <small class="text-dark fw-bold text-truncate" style="font-size: 11.5px;">
                                                <?= Html::encode($b['file']) ?>
                                            </small>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <?= Html::a('<i class="fas fa-eye me-1"></i> Buka', ['pendaftaran-ppdb/download-berkas', 'id' => $model->id, 'jenis' => $kode], [
                                                'class' => 'btn btn-sm btn-outline-success py-1 px-2.5 fw-bold',
                                                'target' => '_blank',
                                                'title' => 'Lihat / Unduh Berkas',
                                                'style' => 'font-size: 11.5px;'
                                            ]) ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="p-2 bg-white rounded-3 border border-dashed text-center text-muted" style="font-size: 11.5px;">
                                        <i class="fas fa-clock text-warning me-1"></i> Belum diunggah oleh calon santri / wali
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- 🌟 RINCIAN DATA LENGKAP FORMULIR PENDAFTARAN 🌟 -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-0" style="border-bottom: 2px solid #f1f5f9;">
            <h5 class="fw-bold text-dark m-0"><i class="fas fa-list text-primary me-2"></i> Rincian Formulir Pendaftaran Lengkap</h5>
        </div>
        <div class="card-body p-0">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-hover table-striped align-middle m-0'],
                'attributes' => [
                    'no_pendaftaran',
                    'tanggal_daftar:date',
                    'nama_lengkap',
                    'jenis_kelamin',
                    [
                        'label' => 'Tempat, Tanggal Lahir',
                        'value' => $model->tempat_lahir . ', ' . Yii::$app->formatter->asDate($model->tanggal_lahir),
                    ],
                    'nik',
                    'nisn',
                    [
                        'label' => 'Anak Ke / Jumlah Saudara',
                        'value' => ($model->anak_ke ?: '-') . ' dari ' . ($model->jumlah_saudara ?: '-') . ' bersaudara',
                    ],
                    'alamat_lengkap:ntext',
                    'desa_kelurahan',
                    'kecamatan',
                    'kota_kabupaten',
                    'provinsi',
                    'asal_sekolah',
                    'npsn_sekolah_asal',
                    'status_sekolah_asal',
                    'alamat_sekolah_asal:ntext',
                    'prestasi:ntext',
                    'nama_ayah',
                    'pekerjaan_ayah',
                    'pendidikan_ayah',
                    'nama_ibu',
                    'pekerjaan_ibu',
                    'pendidikan_ibu',
                    'no_hp_ortu',
                    'sumber_informasi',
                    'catatan_panitia:ntext',
                    'created_by',
                    'created_at:datetime',
                ],
            ]) ?>
        </div>
    </div>

</div>