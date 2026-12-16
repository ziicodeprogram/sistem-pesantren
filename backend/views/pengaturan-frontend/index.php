<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Kelola Tampilan Frontend - ' . $pageData['title'];
$this->params['breadcrumbs'][] = ['label' => 'Pengaturan Sistem', 'url' => ['/site/index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="pengaturan-frontend-index">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #022c16 0%, #064e29 60%, #087443 100%); border-radius: 16px; color: #ffffff; overflow: hidden;">
        <div class="card-body p-4 position-relative">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 position-relative" style="z-index: 2;">
                <div>
                    <div class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">
                        <i class="fas fa-palette me-1"></i> Frontend Content Management System
                    </div>
                    <h2 class="fw-extrabold text-white m-0" style="letter-spacing: -0.5px;">
                        <?= Html::encode($pageData['title']) ?>
                    </h2>
                    <p class="text-white-50 m-0 mt-1" style="font-size: 0.95rem;">
                        Edit seluruh komponen tampilan frontend secara langsung. Tersinkronisasi otomatis antara SIAKAD & WordPress CMS.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= Html::encode($frontendUrl) ?>" target="_blank" class="btn btn-light fw-bold text-success shadow-sm" style="border-radius: 10px;">
                        <i class="fas fa-external-link-alt me-1"></i> Lihat Frontend
                    </a>
                    <a href="<?= Html::encode($wpAdminUrl) ?>" target="_blank" class="btn btn-outline-warning text-white fw-bold shadow-sm" style="border-radius: 10px;">
                        <i class="fab fa-wordpress me-1"></i> Edit di WP Admin
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Navigasi Antar Halaman Frontend -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-2">
            <ul class="nav nav-pills flex-column flex-md-row gap-1">
                <?php foreach ($defs as $slug => $pItem): ?>
                    <?php 
                    $isActive = ($currentSlug === $slug);
                    $icon = 'fa-cog';
                    if (strpos($slug, 'landing') !== false) $icon = 'fa-home';
                    if (strpos($slug, 'kontak') !== false) $icon = 'fa-phone-alt';
                    if (strpos($slug, 'profil') !== false) $icon = 'fa-landmark';
                    if (strpos($slug, 'pendidikan') !== false) $icon = 'fa-graduation-cap';
                    if (strpos($slug, 'pesantren') !== false) $icon = 'fa-mosque';
                    if (strpos($slug, 'biaya') !== false) $icon = 'fa-hand-holding-usd';
                    if (strpos($slug, 'galeri') !== false) $icon = 'fa-images';
                    if (strpos($slug, 'ppdb') !== false) $icon = 'fa-user-plus';
                    if (strpos($slug, 'berita') !== false) $icon = 'fa-newspaper';
                    ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isActive ? 'active bg-success fw-bold text-white shadow-sm' : 'text-secondary fw-semibold' ?>" 
                           href="<?= Url::to(['/pengaturan-frontend/index', 'slug' => $slug]) ?>"
                           style="border-radius: 10px; font-size: 0.9rem; padding: 9px 16px;">
                            <i class="fas <?= $icon ?> me-1"></i>
                            <?= Html::encode(str_replace('Pengaturan ', '', $pItem['title'])) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Form Edit Pengaturan -->
    <form method="post" action="<?= Url::to(['/pengaturan-frontend/simpan']) ?>" enctype="multipart/form-data">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
        <input type="hidden" name="slug" value="<?= Html::encode($currentSlug) ?>">

        <?php foreach ($pageData['sections'] as $secKey => $sec): ?>
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
                <div class="card-header bg-light py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold text-dark m-0">
                            <?= Html::encode($sec['title']) ?>
                        </h5>
                        <?php if (!empty($sec['desc'])): ?>
                            <small class="text-muted d-block mt-1"><?= Html::encode($sec['desc']) ?></small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <?php foreach ($sec['fields'] as $fKey => $f): ?>
                            <?php 
                            $val = isset($currentValues[$fKey]) ? $currentValues[$fKey] : $f['default'];
                            $isWide = ($f['type'] === 'textarea' || strlen($val) > 70);
                            $colClass = $isWide ? 'col-12' : 'col-md-6';
                            ?>
                            <div class="<?= $colClass ?>">
                                <div class="form-group mb-0">
                                    <label class="form-label fw-bold text-dark d-flex justify-content-between align-items-center mb-1" style="font-size: 0.9rem;">
                                        <span><?= Html::encode($f['label']) ?></span>
                                        <code class="text-muted" style="font-size: 0.75rem; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;"><?= Html::encode($fKey) ?></code>
                                    </label>
                                    
                                    <?php if (!empty($f['desc'])): ?>
                                        <div class="text-muted mb-2" style="font-size: 0.8rem;"><?= Html::encode($f['desc']) ?></div>
                                    <?php endif; ?>

                                    <?php if ($f['type'] === 'textarea'): ?>
                                        <textarea 
                                            class="form-control" 
                                            name="<?= Html::encode($fKey) ?>" 
                                            rows="3" 
                                            style="border-radius: 10px; font-size: 0.9rem;"><?= Html::encode($val) ?></textarea>

                                    <?php elseif ($f['type'] === 'image'): ?>
                                        <div class="d-flex align-items-start gap-3">
                                            <div style="width: 65px; height: 65px; flex-shrink: 0; border-radius: 12px; overflow: hidden; border: 1.5px solid #cbd5e1; background: #f8fafc; box-shadow: 0 2px 6px rgba(0,0,0,0.06);">
                                                <img src="<?= Html::encode($val) ?>" 
                                                     id="img_prev_<?= Html::encode($fKey) ?>" 
                                                     alt="Preview" 
                                                     style="width: 100%; height: 100%; object-fit: cover;" 
                                                     onerror="this.src='data:image/svg+xml;charset=UTF-8,%3Csvg%20width%3D%2265%22%20height%3D%2265%22%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%3E%3Crect%20fill%3D%22%23eee%22%20width%3D%2265%22%20height%3D%2265%22%2F%3E%3C%2Fsvg%3E'">
                                            </div>
                                            <div class="flex-grow-1">
                                                <input 
                                                    type="text" 
                                                    class="form-control image-input mb-2" 
                                                    id="url_input_<?= Html::encode($fKey) ?>"
                                                    name="<?= Html::encode($fKey) ?>" 
                                                    value="<?= Html::encode($val) ?>" 
                                                    placeholder="URL Gambar (https://...) atau upload dari laptop di bawah" 
                                                    data-target="img_prev_<?= Html::encode($fKey) ?>"
                                                    style="border-radius: 9px; font-size: 0.88rem;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <label class="btn btn-sm btn-outline-secondary mb-0 fw-semibold" style="border-radius: 8px; font-size: 0.8rem; cursor: pointer;">
                                                        <i class="fas fa-upload me-1 text-success"></i> Pilih File Foto dari Laptop
                                                        <input type="file" 
                                                               name="file_<?= Html::encode($fKey) ?>" 
                                                               class="d-none file-picker" 
                                                               data-preview="img_prev_<?= Html::encode($fKey) ?>"
                                                               data-label="label_<?= Html::encode($fKey) ?>"
                                                               accept="image/*">
                                                    </label>
                                                    <span class="text-muted small" id="label_<?= Html::encode($fKey) ?>" style="font-size: 0.78rem;"></span>
                                                </div>
                                            </div>
                                        </div>

                                    <?php else: ?>
                                        <input 
                                            type="text" 
                                            class="form-control" 
                                            name="<?= Html::encode($fKey) ?>" 
                                            value="<?= Html::encode($val) ?>"
                                            style="border-radius: 10px; font-size: 0.9rem;">
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($currentSlug === 'pengaturan-berita'): ?>
            <!-- Card Manajemen Artikel & Berita Publikasi -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1 rounded-pill" style="font-size: 0.78rem;">
                                <i class="fas fa-newspaper me-1"></i> Warta Publikasi
                            </span>
                            <span class="badge bg-light text-muted border px-2 py-1 rounded-pill" style="font-size: 0.78rem;">
                                Total <?= count($postsList ?? []) ?> Berita
                            </span>
                        </div>
                        <h5 class="fw-bold text-dark m-0">Daftar Artikel & Berita Terpublikasi</h5>
                        <small class="text-muted">Kelola berita santri, prestasi madrasah, kajian, dan pengumuman yang tampil di website publik.</small>
                    </div>
                    <div>
                        <button type="button" class="btn btn-success fw-bold px-3 py-2 shadow-sm btn-tambah-berita" data-bs-toggle="modal" data-bs-target="#modalBerita" style="border-radius: 10px; background: linear-gradient(135deg, #087443 0%, #05522f 100%);">
                            <i class="fas fa-plus-circle me-1"></i> Tambah Berita Baru
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                            <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; color: #475569;">
                                <tr>
                                    <th class="ps-4 py-3" style="width: 80px;">Cover</th>
                                    <th class="py-3">Judul Berita & Ringkasan</th>
                                    <th class="py-3" style="width: 150px;">Kategori</th>
                                    <th class="py-3" style="width: 180px;">Penulis & Tanggal</th>
                                    <th class="pe-4 py-3 text-end" style="width: 170px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($postsList)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="fas fa-newspaper fa-3x mb-3 text-secondary opacity-50 d-block"></i>
                                            <span class="fw-semibold">Belum ada artikel berita yang tersimpan.</span><br>
                                            <small>Klik tombol <b>Tambah Berita Baru</b> di atas untuk menulis dan menerbitkan artikel berita.</small>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($postsList as $p): ?>
                                        <tr>
                                            <td class="ps-4 py-3">
                                                <div style="width: 58px; height: 58px; border-radius: 10px; overflow: hidden; background: #e2e8f0; border: 1.5px solid #cbd5e1; flex-shrink: 0;">
                                                    <img src="<?= Html::encode($p['image']) ?>" alt="Thumb" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src='https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600'">
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <div class="fw-bold text-dark mb-1" style="font-size: 0.95rem; line-height: 1.35;">
                                                    <?= Html::encode($p['title']) ?>
                                                </div>
                                                <div class="text-muted small" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; max-width: 500px; line-height: 1.4;">
                                                    <?= Html::encode(strip_tags($p['excerpt'])) ?>
                                                </div>
                                                <code class="text-muted" style="font-size: 0.72rem;">slug: <?= Html::encode($p['slug']) ?></code>

                                                <!-- Raw JSON Data for Modal Edit -->
                                                <script type="application/json" id="post_json_<?= $p['id'] ?>">
                                                <?= json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
                                                </script>
                                            </td>
                                            <td class="py-3">
                                                <span class="badge bg-success bg-opacity-10 text-success fw-bold border border-success-subtle px-2 py-1 rounded-pill">
                                                    <?= Html::encode($p['category']) ?>
                                                </span>
                                            </td>
                                            <td class="py-3">
                                                <div class="fw-semibold text-dark small mb-1">
                                                    <i class="fas fa-user-circle text-success me-1"></i><?= Html::encode($p['author']) ?>
                                                </div>
                                                <div class="text-muted small">
                                                    <i class="far fa-calendar-alt me-1"></i><?= date('d M Y', strtotime($p['date'])) ?>
                                                </div>
                                            </td>
                                            <td class="pe-4 py-3 text-end">
                                                <div class="btn-group shadow-sm" style="border-radius: 8px;">
                                                    <button type="button" 
                                                            class="btn btn-sm btn-outline-primary btn-edit-berita fw-bold" 
                                                            title="Edit Berita"
                                                            data-id="<?= $p['id'] ?>">
                                                        <i class="fas fa-edit me-1"></i> Edit
                                                    </button>
                                                    <a href="<?= Html::encode(\common\components\SecurityHelper::getFrontendBaseUrl() . '/index.php?r=site/berita&slug=' . urlencode($p['slug'])) ?>" 
                                                       target="_blank" rel="noopener noreferrer" 
                                                       class="btn btn-sm btn-outline-secondary" 
                                                       title="Lihat Halaman Publik">
                                                        <i class="fas fa-external-link-alt"></i>
                                                    </a>
                                                    <a href="<?= Url::to(['/pengaturan-frontend/hapus-berita', 'id' => $p['id']]) ?>" 
                                                       class="btn btn-sm btn-outline-danger btn-hapus-berita" 
                                                       data-custom-confirm="1"
                                                       data-title="<?= Html::encode($p['title']) ?>"
                                                       title="Hapus Berita">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Sticky Floating Save Bar -->
        <div class="card border-0 shadow-lg position-sticky" style="bottom: 20px; z-index: 1000; border-radius: 16px; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border: 1px solid #cbd5e1 !important;">
            <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-check-circle text-success" style="font-size: 1.25rem;"></i>
                    <span class="text-secondary fw-semibold" style="font-size: 0.9rem;">
                        Perubahan akan langsung aktif di web publik saat disimpan.
                    </span>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= Html::encode($frontendUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success fw-bold px-3" style="border-radius: 10px;">
                        <i class="fas fa-eye me-1"></i> Preview
                    </a>
                    <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm" style="border-radius: 10px; background: linear-gradient(135deg, #087443 0%, #05522f 100%);">
                        <i class="fas fa-save me-1"></i> Simpan Semua Perubahan
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<?php if ($currentSlug === 'pengaturan-berita'): ?>
<!-- Modal Tambah / Edit Berita Baru -->
<style>
#modalBerita .modal-body::-webkit-scrollbar {
    width: 6px;
}
#modalBerita .modal-body::-webkit-scrollbar-track {
    background: #f1f5f9;
}
#modalBerita .modal-body::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
#modalBerita .modal-body::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>
<div class="modal fade" id="modalBerita" tabindex="-1" aria-labelledby="modalBeritaLabel" aria-hidden="true" style="backdrop-filter: blur(4px);">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" style="max-height: 92vh; margin: 1.5rem auto;">
        <form method="post" action="<?= Url::to(['/pengaturan-frontend/simpan-berita']) ?>" enctype="multipart/form-data" id="formBerita" class="modal-content border-0 shadow-lg" style="border-radius: 18px; max-height: 90vh; display: flex; flex-direction: column; overflow: hidden;">
            <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
            <input type="hidden" name="id" id="berita_id" value="">

            <div class="modal-header py-3 px-4 text-white flex-shrink-0" style="background: linear-gradient(135deg, #022c16 0%, #064e29 60%, #087443 100%);">
                <h5 class="modal-title fw-bold" id="modalBeritaLabel">
                    <i class="fas fa-plus-circle text-warning me-2"></i> Tambah Berita Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4" style="background: #f8fafc; overflow-y: auto; flex: 1 1 auto; max-height: calc(88vh - 140px); -webkit-overflow-scrolling: touch;">
                    <div class="row g-3">
                        <!-- Judul Berita -->
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark" style="font-size: 0.9rem;">
                                Judul Berita / Artikel <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="post_title" 
                                   id="berita_title" 
                                   class="form-control" 
                                   placeholder="Contoh: Santri Pondok Pesantren Raih Juara 1 MQK Tingkat Nasional" 
                                   required 
                                   style="border-radius: 10px; font-size: 0.95rem; font-weight: 600;">
                        </div>

                        <!-- Kategori & Penulis -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark" style="font-size: 0.9rem;">
                                Kategori Berita <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="post_category" 
                                   id="berita_category" 
                                   class="form-control" 
                                   list="listKategori" 
                                   placeholder="Pilih atau ketik kategori..." 
                                   required 
                                   style="border-radius: 10px;">
                            <datalist id="listKategori">
                                <option value="Kajian & Diniyah">
                                <option value="Prestasi">
                                <option value="Akademik & PPDB">
                                <option value="Kegiatan Santri">
                                <option value="Pondok Pesantren">
                                <option value="Pengumuman">
                                <option value="Opini & Wawasan">
                                <option value="Umum">
                            </datalist>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark" style="font-size: 0.9rem;">
                                Penulis / Redaksi
                            </label>
                            <input type="text" 
                                   name="post_author" 
                                   id="berita_author" 
                                   class="form-control" 
                                   placeholder="Contoh: Humas Pesantren" 
                                   value="Humas Pesantren"
                                   style="border-radius: 10px;">
                        </div>

                        <!-- Tanggal Terbit -->
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark" style="font-size: 0.9rem;">
                                Tanggal & Waktu Publikasi
                            </label>
                            <input type="datetime-local" 
                                   name="post_date" 
                                   id="berita_date" 
                                   class="form-control" 
                                   style="border-radius: 10px;">
                        </div>

                        <!-- Foto / Cover Berita -->
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark" style="font-size: 0.9rem;">
                                Foto Utama / Cover Berita
                            </label>
                            <div class="card p-3 border" style="border-radius: 12px; background: #ffffff;">
                                <div class="d-flex flex-column flex-sm-row align-items-center gap-3">
                                    <div style="width: 100px; height: 75px; border-radius: 10px; overflow: hidden; background: #f1f5f9; border: 1.5px solid #cbd5e1; flex-shrink: 0;">
                                        <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600" 
                                             id="berita_img_preview" 
                                             alt="Preview" 
                                             style="width: 100%; height: 100%; object-fit: cover;">
                                    </div>
                                    <div class="flex-grow-1 w-100">
                                        <input type="text" 
                                               name="custom_image_url" 
                                               id="berita_image_url" 
                                               class="form-control mb-2" 
                                               placeholder="URL Gambar (https://...) atau pilih file dari laptop di bawah" 
                                               style="border-radius: 9px; font-size: 0.88rem;">
                                        <div class="d-flex align-items-center gap-2">
                                            <label class="btn btn-sm btn-outline-secondary mb-0 fw-semibold" style="border-radius: 8px; cursor: pointer;">
                                                <i class="fas fa-upload text-success me-1"></i> Pilih Foto dari Laptop
                                                <input type="file" 
                                                       name="gambar_berita" 
                                                       id="berita_file_input" 
                                                       class="d-none" 
                                                       accept="image/*">
                                            </label>
                                            <span id="berita_file_label" class="small text-muted"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Ringkasan / Excerpt -->
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark" style="font-size: 0.9rem;">
                                Ringkasan Singkat (Excerpt)
                            </label>
                            <textarea name="post_excerpt" 
                                      id="berita_excerpt" 
                                      rows="2" 
                                      class="form-control" 
                                      placeholder="Ringkasan 1-2 kalimat untuk kartu depan web..." 
                                      style="border-radius: 10px; font-size: 0.9rem;"></textarea>
                        </div>

                        <!-- Konten Berita Lengkap -->
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark" style="font-size: 0.9rem;">
                                Isi Berita Lengkap <span class="text-danger">*</span>
                            </label>
                            <textarea name="post_content" 
                                      id="berita_content" 
                                      rows="8" 
                                      class="form-control" 
                                      placeholder="Tuliskan berita lengkap di sini (mendukung teks panjang dan format paragraf)..." 
                                      required 
                                      style="border-radius: 10px; font-size: 0.9rem;"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between flex-shrink-0" style="position: sticky; bottom: 0; z-index: 1055; background: #ffffff;">
                    <button type="button" class="btn btn-outline-secondary fw-semibold px-4" data-bs-dismiss="modal" style="border-radius: 10px;">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm" style="border-radius: 10px; background: linear-gradient(135deg, #087443 0%, #05522f 100%);">
                        <i class="fas fa-paper-plane me-1"></i> Terbitkan & Simpan Berita
                    </button>
                </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function escapeHtml(str) {
        if (str === null || typeof str === 'undefined') return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function postDeleteWithCsrf(url) {
        var csrfParamMeta = document.querySelector('meta[name="csrf-param"]');
        var csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrfParam = csrfParamMeta ? csrfParamMeta.getAttribute('content') : '<?= Html::encode(Yii::$app->request->csrfParam) ?>';
        var csrfToken = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '<?= Html::encode(Yii::$app->request->csrfToken) ?>';
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        form.style.display = 'none';
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = csrfParam;
        input.value = csrfToken;
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }

    // 1. Live preview saat URL gambar diketik / di-paste
    document.querySelectorAll('.image-input').forEach(function(input) {
        input.addEventListener('input', function() {
            var targetId = this.getAttribute('data-target');
            var img = document.getElementById(targetId);
            if (img && this.value.length > 5) {
                img.src = this.value;
            }
        });
    });

    // 2. Live preview saat file foto dipilih langsung dari laptop
    document.querySelectorAll('.file-picker').forEach(function(fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                var file = this.files[0];
                var previewId = this.getAttribute('data-preview');
                var labelId = this.getAttribute('data-label');
                
                var img = document.getElementById(previewId);
                if (img) {
                    img.src = URL.createObjectURL(file);
                }

                var label = document.getElementById(labelId);
                if (label) {
                    label.innerHTML = '<span class="badge bg-success text-white"><i class="fas fa-check me-1"></i> ' + escapeHtml(file.name) + '</span>';
                }
            }
        });
    });

    // 3. Modal Berita Live Preview & File Picker
    var modalImgInput = document.getElementById('berita_image_url');
    var modalImgPrev = document.getElementById('berita_img_preview');
    if (modalImgInput && modalImgPrev) {
        modalImgInput.addEventListener('input', function() {
            if (this.value.trim().length > 5) {
                modalImgPrev.src = this.value.trim();
            }
        });
    }

    var modalFileInput = document.getElementById('berita_file_input');
    var modalFileLabel = document.getElementById('berita_file_label');
    if (modalFileInput) {
        modalFileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                var f = this.files[0];
                if (modalImgPrev) {
                    modalImgPrev.src = URL.createObjectURL(f);
                }
                if (modalFileLabel) {
                    modalFileLabel.innerHTML = '<span class="badge bg-success text-white"><i class="fas fa-check me-1"></i> ' + escapeHtml(f.name) + '</span>';
                }
            }
        });
    }

    // 4. Modal Berita: Tambah Berita Baru
    document.querySelectorAll('.btn-tambah-berita').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var label = document.getElementById('modalBeritaLabel');
            if (label) label.innerHTML = '<i class="fas fa-plus-circle text-warning me-2"></i> Tambah Berita Baru';
            
            var bId = document.getElementById('berita_id');
            if (bId) bId.value = '';
            var bTitle = document.getElementById('berita_title');
            if (bTitle) bTitle.value = '';
            var bCat = document.getElementById('berita_category');
            if (bCat) bCat.value = 'Umum';
            var bAuthor = document.getElementById('berita_author');
            if (bAuthor) bAuthor.value = 'Humas Pesantren';

            // Current date time for datetime-local
            var now = new Date();
            var yyyy = now.getFullYear();
            var mm = String(now.getMonth() + 1).padStart(2, '0');
            var dd = String(now.getDate()).padStart(2, '0');
            var hh = String(now.getHours()).padStart(2, '0');
            var min = String(now.getMinutes()).padStart(2, '0');
            var bDate = document.getElementById('berita_date');
            if (bDate) bDate.value = yyyy + '-' + mm + '-' + dd + 'T' + hh + ':' + min;

            var bImgUrl = document.getElementById('berita_image_url');
            if (bImgUrl) bImgUrl.value = '';
            var bFile = document.getElementById('berita_file_input');
            if (bFile) bFile.value = '';
            if (modalFileLabel) modalFileLabel.innerHTML = '';
            if (modalImgPrev) modalImgPrev.src = 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600';

            var bExcerpt = document.getElementById('berita_excerpt');
            if (bExcerpt) bExcerpt.value = '';
            var bContent = document.getElementById('berita_content');
            if (bContent) bContent.value = '';

            var modalEl = document.getElementById('modalBerita');
            if (modalEl) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else if (typeof $ !== 'undefined' && $.fn.modal) {
                    $('#modalBerita').modal('show');
                }
            }
        });
    });

    // 5. Modal Berita: Edit Berita
    document.querySelectorAll('.btn-edit-berita').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-id');
            var jsonEl = document.getElementById('post_json_' + id);
            var p = {};
            if (jsonEl) {
                try {
                    p = JSON.parse(jsonEl.textContent);
                } catch(e) {}
            }

            var label = document.getElementById('modalBeritaLabel');
            var shortTitle = (p.title || 'Artikel');
            if (shortTitle.length > 35) shortTitle = shortTitle.substring(0, 35) + '...';
            if (label) label.innerHTML = '<i class="fas fa-edit text-warning me-2"></i> Edit: ' + escapeHtml(shortTitle);

            var bId = document.getElementById('berita_id');
            if (bId) bId.value = p.id || id;
            var bTitle = document.getElementById('berita_title');
            if (bTitle) bTitle.value = p.title || '';
            var bCat = document.getElementById('berita_category');
            if (bCat) bCat.value = p.category || 'Umum';
            var bAuthor = document.getElementById('berita_author');
            if (bAuthor) bAuthor.value = p.author || 'Humas Pesantren';

            // Format date for datetime-local
            if (p.date) {
                var d = new Date(p.date.replace(' ', 'T'));
                if (!isNaN(d.getTime())) {
                    var yyyy = d.getFullYear();
                    var mm = String(d.getMonth() + 1).padStart(2, '0');
                    var dd = String(d.getDate()).padStart(2, '0');
                    var hh = String(d.getHours()).padStart(2, '0');
                    var min = String(d.getMinutes()).padStart(2, '0');
                    var bDate = document.getElementById('berita_date');
                    if (bDate) bDate.value = yyyy + '-' + mm + '-' + dd + 'T' + hh + ':' + min;
                }
            }

            var bImgUrl = document.getElementById('berita_image_url');
            if (bImgUrl) bImgUrl.value = p.image || '';
            var bFile = document.getElementById('berita_file_input');
            if (bFile) bFile.value = '';
            if (modalFileLabel) modalFileLabel.innerHTML = '';
            if (modalImgPrev) modalImgPrev.src = p.image || 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600';

            var bExcerpt = document.getElementById('berita_excerpt');
            if (bExcerpt) bExcerpt.value = p.excerpt || '';
            var bContent = document.getElementById('berita_content');
            if (bContent) bContent.value = p.content || '';

            var modalEl = document.getElementById('modalBerita');
            if (modalEl) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else if (typeof $ !== 'undefined' && $.fn.modal) {
                    $('#modalBerita').modal('show');
                }
            }
        });
    });

    // 6. Konfirmasi Hapus Berita dengan SweetAlert2
    document.querySelectorAll('.btn-hapus-berita').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var href = this.getAttribute('href');
            var title = this.getAttribute('data-title') || 'berita ini';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Hapus Berita?',
                    html: 'Apakah Anda yakin ingin menghapus artikel berita:<br><strong class="text-danger">"' + escapeHtml(title) + '"</strong>?<br><small class="text-muted">Artikel akan dihapus dari database publik.</small>',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '<i class="fas fa-trash-alt me-1"></i> Ya, Hapus',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then(function(result) {
                    if (result.isConfirmed) {
                        postDeleteWithCsrf(href);
                    }
                });
            } else {
                if (confirm('Apakah Anda yakin ingin menghapus artikel "' + title + '"?')) {
                    postDeleteWithCsrf(href);
                }
            }
        });
    });
});
</script>
