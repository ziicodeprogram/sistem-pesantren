<?php
use yii\helpers\Html;
use yii\helpers\Url;

// 🌟 EKSTRAKSI DATA BERITA (MENDUKUNG FORMAT WP REST API & DATA LOKAL RESMI) 🌟
$judul = $data['title']['rendered'] ?? ($data['title'] ?? 'Warta Pesantren');
$konten = $data['content']['rendered'] ?? ($data['content'] ?? '');
$tanggal = !empty($data['date']) ? date('d M Y', strtotime($data['date'])) : date('d M Y');
$tanggalISO = !empty($data['date']) ? date('c', strtotime($data['date'])) : date('c');

// Gambar Utama
$gambar = isset($data['_embedded']['wp:featuredmedia'][0]['source_url']) 
          ? $data['_embedded']['wp:featuredmedia'][0]['source_url'] 
          : ($data['img'] ?? 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=1200');

// Kategori Berita
$kategori = isset($data['_embedded']['wp:term'][0][0]['name']) 
            ? $data['_embedded']['wp:term'][0][0]['name'] 
            : ($data['category'] ?? 'Warta Pesantren');

// Penulis
$penulis = isset($data['_embedded']['author'][0]['name']) 
           ? $data['_embedded']['author'][0]['name'] 
           : ($data['author'] ?? 'Redaksi Darul Hikmah');

// Tagar / Tags
$tags = [];
if (isset($data['_embedded']['wp:term'][1])) {
    foreach ($data['_embedded']['wp:term'][1] as $tagItem) {
        $tags[] = $tagItem['name'];
    }
} elseif (!empty($data['tags']) && is_array($data['tags'])) {
    $tags = $data['tags'];
}

// Estimasi Waktu Baca & Total Pembaca
$readTime = $data['read_time'] ?? (max(2, ceil(str_word_count(strip_tags($konten)) / 180)) . ' Menit Baca');
$views = $data['views'] ?? '1.420x Dibaca';

$currentUrl = Url::current([], true);
$judulDecoded = html_entity_decode($judul);
$this->title = $judulDecoded . ' - Darul Hikmah Kyai Abdan';

// Default data terkait jika belum disediakan dari controller
if (!isset($beritaTerkait)) $beritaTerkait = [];
if (!isset($beritaPopuler)) $beritaPopuler = [];
if (!isset($kategoriList)) {
    $kategoriList = [
        'Kegiatan Pesantren' => 2,
        'PPDB & Akademik' => 1,
        'Prestasi Santri' => 2,
        'Diniyah & Tahfidz' => 2,
        'Pendidikan Formal' => 2,
        'Khidmah Santri' => 1,
    ];
}
?>

<style>
    /* --- READING EXPERIENCE & TYPOGRAPHY SYSTEM --- */
    .article-reading-card {
        background: #ffffff;
        border-radius: 24px;
        border: 1px solid rgba(0, 0, 0, 0.06);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
        padding: 40px;
    }
    @media (max-width: 767.98px) {
        .article-reading-card {
            padding: 20px 16px;
            border-radius: 18px;
        }
        .artikel-konten {
            font-size: 1rem;
            line-height: 1.8;
        }
        .artikel-konten > p:first-of-type::first-letter {
            font-size: 2.8rem;
            padding-right: 8px;
        }
        .artikel-konten h2 {
            font-size: 1.28rem;
            margin-top: 1.8rem;
        }
        .artikel-konten h3 {
            font-size: 1.12rem;
        }
        .artikel-konten blockquote {
            padding: 1rem 1.15rem;
            margin: 1.5rem 0;
        }
        .artikel-konten blockquote p {
            font-size: 0.98rem;
        }
    }

    .artikel-konten img,
    .artikel-konten iframe,
    .artikel-konten video {
        max-width: 100% !important;
        height: auto !important;
        border-radius: 12px;
    }
    .artikel-konten table {
        display: block;
        max-width: 100%;
        overflow-x: auto;
    }

    .artikel-konten { 
        font-size: 1.15rem; 
        line-height: 1.9; 
        color: #334155; 
        letter-spacing: -0.01em;
    }
    .artikel-konten p {
        margin-bottom: 1.5rem;
    }
    /* Drop Cap Artistik untuk Paragraf Pertama */
    .artikel-konten > p:first-of-type::first-letter {
        float: left;
        font-family: 'Amiri', Georgia, serif;
        font-size: 3.8rem;
        line-height: 0.8;
        padding-top: 4px;
        padding-right: 12px;
        padding-bottom: 2px;
        color: #087443;
        font-weight: 700;
        text-shadow: 1px 1px 0 rgba(217, 155, 38, 0.4);
    }
    .artikel-konten h2 { 
        color: #064024; 
        margin-top: 2.4rem; 
        margin-bottom: 1.1rem; 
        font-weight: 800; 
        font-size: 1.55rem;
        position: relative;
        padding-left: 16px;
        border-left: 4px solid #d99b26;
        line-height: 1.35;
    }
    .artikel-konten h3 { 
        color: #0f172a; 
        margin-top: 1.8rem; 
        margin-bottom: 0.9rem; 
        font-weight: 700; 
        font-size: 1.3rem;
        line-height: 1.4;
    }
    .artikel-konten blockquote {
        background: linear-gradient(135deg, #f0fdf4 0%, #f9fbf9 100%);
        border-left: 5px solid #d99b26;
        padding: 1.4rem 1.8rem;
        border-radius: 0 16px 16px 0;
        margin: 2rem 0;
        position: relative;
    }
    .artikel-konten blockquote p {
        font-size: 1.125rem;
        font-style: italic;
        color: #1e3a2b;
        margin-bottom: 0.5rem;
        line-height: 1.75;
    }
    .artikel-konten blockquote footer {
        font-size: 0.875rem;
        font-weight: 700;
        color: #087443;
    }
    .styled-article-list {
        padding-left: 0;
        list-style: none;
        margin-bottom: 1.5rem;
    }
    .styled-article-list li {
        position: relative;
        padding-left: 30px;
        margin-bottom: 12px;
        font-size: 1.05rem;
        line-height: 1.7;
    }
    .styled-article-list li::before {
        content: "\f058";
        font-family: "Font Awesome 6 Free";
        font-weight: 900;
        position: absolute;
        left: 0;
        top: 2px;
        color: #087443;
        font-size: 1.1rem;
    }
    .article-info-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #087443;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
    }

    /* Social Share Buttons */
    .share-btn {
        width: 42px;
        height: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: #fff;
        text-decoration: none;
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        font-size: 1rem;
    }
    .share-btn:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 18px rgba(0,0,0,0.15);
        color: #fff;
    }
    .share-wa { background-color: #25D366; }
    .share-tg { background-color: #229ED9; }
    .share-fb { background-color: #1877F2; }
    .share-tw { background-color: #0f1419; }
    .share-copy { background-color: #087443; }
    .share-print { background-color: #475569; }

    /* Post Navigation (Prev / Next) */
    .nav-article-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 20px;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        height: 100%;
    }
    .nav-article-card:hover {
        background: #ffffff;
        border-color: #087443;
        box-shadow: 0 10px 25px rgba(8, 116, 67, 0.1);
        transform: translateY(-3px);
    }
    .nav-article-thumb {
        width: 65px;
        height: 65px;
        border-radius: 10px;
        object-fit: cover;
        flex-shrink: 0;
    }

    /* Popular News Widget */
    .popular-news-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 0;
        border-bottom: 1px dashed #e2e8f0;
        text-decoration: none;
        transition: transform 0.2s ease;
    }
    .popular-news-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .popular-news-item:hover {
        transform: translateX(4px);
    }
    .popular-rank-badge {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #087443;
        font-weight: 800;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .popular-rank-1 { background: #d99b26; color: #ffffff; }
    .popular-rank-2 { background: #087443; color: #ffffff; }
    .popular-news-thumb {
        width: 60px;
        height: 60px;
        border-radius: 10px;
        object-fit: cover;
        flex-shrink: 0;
    }

    /* Floating Copied Toast */
    #copyToast {
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: #064024;
        color: #ffffff;
        padding: 14px 24px;
        border-radius: 50px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.25);
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 9999;
        transform: translateY(100px);
        opacity: 0;
        transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s ease;
        border: 1px solid rgba(217, 155, 38, 0.4);
    }
    #copyToast.show {
        transform: translateY(0);
        opacity: 1;
    }

    /* Magazine Related Cards */
    .related-news-card {
        background: #ffffff;
        border-radius: 16px;
        overflow: hidden;
        border: 1px solid rgba(0,0,0,0.06);
        box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .related-news-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 32px rgba(8, 116, 67, 0.1);
    }
    .related-thumb-wrap {
        height: 180px;
        overflow: hidden;
        position: relative;
    }
    .related-thumb {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    .related-news-card:hover .related-thumb {
        transform: scale(1.06);
    }
</style>

<!-- 🌟 HERO ARTIKEL EDITORIAL ISLAMI 🌟 -->
<section class="subpage-hero pattern-islamic-dark text-white">
    <div class="container-xl position-relative" style="z-index: 2;">
        <!-- Breadcrumbs Navigation -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0 bg-transparent p-0 small">
                <li class="breadcrumb-item">
                    <a href="<?= Url::to(['/site/index']) ?>" class="text-white-50 text-decoration-none hover-white">
                        <i class="fas fa-home me-1"></i> Beranda
                    </a>
                </li>
                <li class="breadcrumb-item">
                    <a href="<?= Url::to(['/site/semua-berita']) ?>" class="text-white-50 text-decoration-none hover-white">
                        Warta & Publikasi
                    </a>
                </li>
                <li class="breadcrumb-item active text-white" aria-current="page">
                    <?= Html::encode(mb_strimwidth($judulDecoded, 0, 38, '...')) ?>
                </li>
            </ol>
        </nav>

        <div class="row align-items-center">
            <div class="col-lg-10">
                <!-- Badge Kategori -->
                <span class="badge bg-gold text-dark fw-bold px-3 py-2 rounded-pill mb-3 d-inline-flex align-items-center shadow-sm">
                    <i class="fas fa-tag me-2"></i> <?= Html::encode($kategori) ?>
                </span>

                <!-- Judul Utama Artikel -->
                <h1 class="subpage-hero-title mb-3" style="font-size: clamp(1.85rem, 3.8vw, 2.9rem); line-height: 1.25; font-weight: 800;">
                    <?= Html::encode($judulDecoded) ?>
                </h1>

                <!-- Meta Informasi Artikel -->
                <div class="d-flex flex-wrap align-items-center gap-3 text-white-50 small mt-3">
                    <span class="d-inline-flex align-items-center">
                        <i class="far fa-calendar-alt text-gold me-2"></i> <?= Html::encode($tanggal) ?>
                    </span>
                    <span class="d-inline-flex align-items-center">
                        <i class="far fa-user-circle text-gold me-2"></i> <?= Html::encode($penulis) ?>
                    </span>
                    <span class="d-inline-flex align-items-center">
                        <i class="far fa-clock text-gold me-2"></i> <?= Html::encode($readTime) ?>
                    </span>
                    <span class="d-inline-flex align-items-center">
                        <i class="far fa-eye text-gold me-2"></i> <?= Html::encode($views) ?>
                    </span>
                    <span class="badge bg-white bg-opacity-15 text-white rounded-pill px-2.5 py-1">
                        <i class="fas fa-check-double text-gold me-1"></i> Terverifikasi
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 🌟 KONTEN BACAAN ARTIKEL & SIDEBAR LENGKAP 🌟 -->
<section class="py-5" style="background-color: #f8fafc;">
    <div class="container-xl">
        <div class="row g-4">
            
            <!-- ==========================================================
                 KOLOM UTAMA: ARTIKEL EDITORIAL & NAVIGASI
                 ========================================================== -->
            <div class="col-lg-8">
                <article class="article-reading-card mb-4">
                    
                    <!-- Gambar Unggulan / Featured Image -->
                    <?php if (!empty($gambar)): ?>
                        <div class="mb-4 overflow-hidden rounded-4 shadow-sm position-relative">
                            <img src="<?= Html::encode($gambar) ?>" 
                                 alt="<?= Html::encode($judulDecoded) ?>" 
                                 class="w-100 object-fit-cover" 
                                 style="max-height: 480px; min-height: 280px;"
                                 onerror="this.src='https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=1200'">
                            <div class="position-absolute bottom-0 start-0 end-0 p-3 bg-dark bg-opacity-60 text-white small d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-camera text-gold me-1"></i> Dokumentasi Humas Pondok Pesantren Darul Hikmah</span>
                                <span class="d-none d-sm-inline opacity-75">Kyai Abdan Official Media</span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Body Konten Artikel Lengkap -->
                    <div class="artikel-konten">
                        <?= \yii\helpers\HtmlPurifier::process($konten) ?>
                    </div>

                    <!-- Tagar / Tags Populer -->
                    <?php if (!empty($tags)): ?>
                        <div class="mt-4 pt-3 border-top d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-bold small text-muted me-1">
                                <i class="fas fa-tags text-forest me-1"></i> Tagar Terkait:
                            </span>
                            <?php foreach ($tags as $tag): ?>
                                <a href="<?= Url::to(['/site/semua-berita', 'kategori' => $tag]) ?>" class="badge bg-light text-dark border px-3 py-2 fw-medium rounded-pill text-decoration-none hover-forest">
                                    #<?= Html::encode($tag) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Toolbar Bagikan Artikel (Social Share) -->
                    <div class="mt-4 pt-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark small me-1">
                                <i class="fas fa-share-alt text-forest me-1"></i> Bagikan Warta:
                            </span>
                            <!-- WhatsApp -->
                            <a href="https://api.whatsapp.com/send?text=<?= urlencode($judulDecoded . "\n\nBaca selengkapnya di: " . $currentUrl) ?>" 
                               target="_blank" rel="noopener noreferrer" 
                               class="share-btn share-wa" title="Bagikan ke WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                            <!-- Telegram -->
                            <a href="https://t.me/share/url?url=<?= urlencode($currentUrl) ?>&text=<?= urlencode($judulDecoded) ?>" 
                               target="_blank" rel="noopener noreferrer" 
                               class="share-btn share-tg" title="Bagikan ke Telegram">
                                <i class="fab fa-telegram-plane"></i>
                            </a>
                            <!-- Facebook -->
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($currentUrl) ?>" 
                               target="_blank" rel="noopener noreferrer" 
                               class="share-btn share-fb" title="Bagikan ke Facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <!-- X / Twitter -->
                            <a href="https://twitter.com/intent/tweet?url=<?= urlencode($currentUrl) ?>&text=<?= urlencode($judulDecoded) ?>" 
                               target="_blank" rel="noopener noreferrer" 
                               class="share-btn share-tw" title="Bagikan ke X (Twitter)">
                                <i class="fab fa-x-twitter"></i>
                            </a>
                            <!-- Salin Tautan -->
                            <button type="button" class="share-btn share-copy border-0" title="Salin Tautan" onclick="copyArticleLink()">
                                <i class="fas fa-link"></i>
                            </button>
                            <!-- Cetak -->
                            <button type="button" class="share-btn share-print border-0" title="Cetak Artikel" onclick="window.print()">
                                <i class="fas fa-print"></i>
                            </button>
                        </div>

                        <div>
                            <a href="<?= Url::to(['/site/semua-berita']) ?>" class="btn btn-outline-forest btn-sm rounded-pill px-3 py-2 fw-bold">
                                <i class="fas fa-th-large me-1"></i> Arsip Berita
                            </a>
                        </div>
                    </div>

                    <!-- Box Tentang Redaksi / Penulis -->
                    <div class="mt-4 p-4 rounded-4 bg-light border border-light d-flex flex-column flex-sm-row align-items-center gap-3">
                        <div class="rounded-circle bg-forest text-gold d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 60px; height: 60px; font-size: 1.5rem;">
                            <i class="fas fa-feather-alt"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h6 class="fw-bold text-dark mb-0"><?= Html::encode($penulis) ?></h6>
                                <span class="badge bg-forest text-white small" style="font-size: 0.7rem;">Official Media</span>
                            </div>
                            <p class="text-muted small mb-0">
                                Berita dan artikel ini diterbitkan secara resmi oleh Biro Humas, Publikasi & Litbang Santri Pondok Pesantren Darul Hikmah Kyai Abdan untuk memberikan keterbukaan informasi bagi wali santri, alumni, dan masyarakat luas.
                            </p>
                        </div>
                    </div>
                </article>

                <!-- Navigasi Artikel Sebelumnya & Selanjutnya -->
                <div class="row g-3 mb-5">
                    <div class="col-md-6">
                        <?php if (!empty($prevArticle)): ?>
                            <a href="<?= Url::to(['/site/berita', 'slug' => $prevArticle['slug']]) ?>" class="nav-article-card">
                                <img src="<?= Html::encode($prevArticle['img'] ?? 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=300') ?>" 
                                     alt="Sebelumnya" class="nav-article-thumb" loading="lazy" decoding="async">
                                <div>
                                    <span class="d-block small text-muted fw-semibold">
                                        <i class="fas fa-arrow-left me-1 text-forest"></i> Warta Sebelumnya
                                    </span>
                                    <h6 class="fw-bold text-dark mb-0 line-clamp-2 small" style="line-height: 1.4;">
                                        <?= Html::encode(mb_strimwidth($prevArticle['title']['rendered'] ?? $prevArticle['title'], 0, 55, '...')) ?>
                                    </h6>
                                </div>
                            </a>
                        <?php else: ?>
                            <div class="nav-article-card opacity-50">
                                <div class="text-muted small">
                                    <i class="fas fa-arrow-left me-1"></i> Ini adalah warta paling awal
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <?php if (!empty($nextArticle)): ?>
                            <a href="<?= Url::to(['/site/berita', 'slug' => $nextArticle['slug']]) ?>" class="nav-article-card text-end flex-row-reverse">
                                <img src="<?= Html::encode($nextArticle['img'] ?? 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=300') ?>" 
                                     alt="Selanjutnya" class="nav-article-thumb" loading="lazy" decoding="async">
                                <div>
                                    <span class="d-block small text-muted fw-semibold">
                                        Warta Selanjutnya <i class="fas fa-arrow-right ms-1 text-forest"></i>
                                    </span>
                                    <h6 class="fw-bold text-dark mb-0 line-clamp-2 small" style="line-height: 1.4;">
                                        <?= Html::encode(mb_strimwidth($nextArticle['title']['rendered'] ?? $nextArticle['title'], 0, 55, '...')) ?>
                                    </h6>
                                </div>
                            </a>
                        <?php else: ?>
                            <div class="nav-article-card text-end opacity-50 justify-content-end">
                                <div class="text-muted small">
                                    Ini adalah warta paling mutakhir <i class="fas fa-arrow-right ms-1"></i>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- ==========================================================
                 KOLOM SIDEBAR: PENCARIAN, TERPOPULER, KATEGORI & PPDB
                 ========================================================== -->
            <div class="col-lg-4">
                <div class="position-sticky" style="top: 90px;">
                    
                    <!-- Widget 1: Pencarian Berita -->
                    <div class="card border-0 rounded-4 shadow-sm bg-white p-4 mb-4">
                        <h6 class="fw-bold text-dark mb-3 d-flex align-items-center">
                            <i class="fas fa-search text-forest me-2"></i> Cari Informasi Warta
                        </h6>
                        <form action="<?= Url::to(['/site/semua-berita']) ?>" method="get">
                            <input type="hidden" name="r" value="site/semua-berita">
                            <div class="input-group">
                                <input type="text" name="q" class="form-control rounded-start-pill border-end-0 ps-3" placeholder="Kata kunci berita..." aria-label="Cari berita">
                                <button class="btn btn-forest rounded-end-pill px-3" type="submit">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Widget 2: Berita Terpopuler / Pilihan -->
                    <?php if (!empty($beritaPopuler)): ?>
                        <div class="card border-0 rounded-4 shadow-sm bg-white p-4 mb-4">
                            <h6 class="fw-bold text-dark mb-3 d-flex align-items-center">
                                <i class="fas fa-fire text-gold me-2"></i> Warta Terpopuler
                            </h6>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($beritaPopuler as $pIdx => $popItem): 
                                    $pSlug = $popItem['slug'] ?? 'detail';
                                    $pJudul = $popItem['title']['rendered'] ?? $popItem['title'];
                                    $pImg = $popItem['img'] ?? ($popItem['_embedded']['wp:featuredmedia'][0]['source_url'] ?? 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=200');
                                    $pDate = !empty($popItem['date']) ? date('d M Y', strtotime($popItem['date'])) : date('d M Y');
                                    $rankClass = ($pIdx == 0) ? 'popular-rank-1' : (($pIdx == 1) ? 'popular-rank-2' : '');
                                ?>
                                    <a href="<?= Url::to(['/site/berita', 'slug' => $pSlug]) ?>" class="popular-news-item">
                                        <span class="popular-rank-badge <?= $rankClass ?>"><?= $pIdx + 1 ?></span>
                                        <img src="<?= Html::encode($pImg) ?>" alt="<?= Html::encode($pJudul) ?>" class="popular-news-thumb" loading="lazy" decoding="async">
                                        <div class="overflow-hidden">
                                            <small class="text-muted d-block" style="font-size: 0.75rem;">
                                                <i class="far fa-calendar-alt me-1 text-gold"></i> <?= $pDate ?>
                                            </small>
                                            <h6 class="fw-bold text-dark mb-0 small line-clamp-2" style="line-height: 1.35;">
                                                <?= Html::encode(mb_strimwidth($pJudul, 0, 60, '...')) ?>
                                            </h6>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Widget 3: Kategori Warta -->
                    <div class="card border-0 rounded-4 shadow-sm bg-white p-4 mb-4">
                        <h6 class="fw-bold text-dark mb-3 d-flex align-items-center">
                            <i class="fas fa-folder-open text-forest me-2"></i> Kategori Berita
                        </h6>
                        <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small">
                            <?php foreach ($kategoriList as $katName => $katCount): ?>
                                <li>
                                    <a href="<?= Url::to(['/site/semua-berita', 'kategori' => $katName]) ?>" class="text-decoration-none text-dark d-flex justify-content-between align-items-center py-1.5 border-bottom hover-forest">
                                        <span><i class="fas fa-angle-right text-gold me-2"></i> <?= Html::encode($katName) ?></span>
                                        <span class="badge bg-light text-muted rounded-pill"><?= $katCount ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Widget 4: Card PPDB 2026/2027 Sticky Banner -->
                    <div class="card border-0 rounded-4 shadow-sm text-white overflow-hidden mb-4" style="background: linear-gradient(135deg, #0d5c3a 0%, #063823 100%);">
                        <div class="p-4 text-center position-relative">
                            <div class="position-absolute end-0 top-0 opacity-10 p-3">
                                <i class="fas fa-graduation-cap fa-5x"></i>
                            </div>
                            <span class="badge bg-gold text-dark fw-bold px-3 py-1 rounded-pill mb-3">Tahun Ajaran 2026/2027</span>
                            <h4 class="fw-bold mb-2">Penerimaan Santri Baru</h4>
                            <p class="text-white-50 small mb-4">
                                Bergabunglah bersama keluarga besar Darul Hikmah Kyai Abdan. Kuota terbatas untuk seluruh jenjang pendidikan.
                            </p>
                            <div class="d-flex flex-column gap-2">
                                <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-gold text-dark fw-bold rounded-pill w-100 py-2.5 shadow-sm">
                                    <i class="fas fa-paper-plane me-1"></i> Daftar Online PPDB
                                </a>
                                <a href="<?= Url::to(['/site/biaya']) ?>" class="btn btn-outline-light rounded-pill w-100 py-2 small fw-semibold">
                                    <i class="fas fa-file-invoice-dollar me-1"></i> Rincian Biaya Pendidikan
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Widget 5: Layanan Bantuan & Hotline WhatsApp -->
                    <div class="card border-0 rounded-4 shadow-sm bg-white p-4">
                        <h6 class="fw-bold text-dark mb-3 d-flex align-items-center">
                            <i class="fas fa-headset text-forest me-2"></i> Layanan Sekretariat
                        </h6>
                        <p class="text-muted small mb-3">
                            Ada pertanyaan mengenai kegiatan santri, kurikulum diniyah, atau kunjungan sowan pengasuh?
                        </p>
                        <div class="d-flex flex-column gap-2">
                            <a href="https://wa.me/6285727221118" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm rounded-pill fw-bold text-start px-3 py-2.5">
                                <i class="fab fa-whatsapp me-2 text-success"></i> WhatsApp Hotline Pesantren
                            </a>
                            <a href="<?= Url::to(['/site/contact']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill fw-bold text-start px-3 py-2">
                                <i class="fas fa-envelope me-2"></i> Kirim Pesan / Kontak
                            </a>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>

<!-- ==========================================================================
     🌟 BAGIAN BAWAH: WARTA & ARTIKEL TERKAIT LAINNYA 🌟
     ========================================================================== -->
<?php if (!empty($beritaTerkait)): ?>
<section class="py-5 bg-white border-top">
    <div class="container-xl">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
            <div>
                <span class="badge bg-light text-forest border px-3 py-1.5 rounded-pill fw-bold small mb-2 d-inline-block">
                    <i class="fas fa-newspaper me-1"></i> Rekomendasi Bacaan
                </span>
                <h3 class="fw-bold text-dark m-0">Warta Terkait Lainnya</h3>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="<?= Url::to(['/site/semua-berita']) ?>" class="btn btn-outline-forest btn-sm rounded-pill px-3 py-2 fw-bold">
                    Lihat Semua Warta <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($beritaTerkait as $relItem): 
                $rSlug = $relItem['slug'] ?? 'detail';
                $rJudul = $relItem['title']['rendered'] ?? $relItem['title'];
                $rImg = $relItem['img'] ?? ($relItem['_embedded']['wp:featuredmedia'][0]['source_url'] ?? 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=600');
                $rDate = !empty($relItem['date']) ? date('d M Y', strtotime($relItem['date'])) : date('d M Y');
                $rKat = $relItem['category'] ?? ($relItem['_embedded']['wp:term'][0][0]['name'] ?? 'Warta');
                $rExcerpt = strip_tags($relItem['excerpt']['rendered'] ?? ($relItem['excerpt'] ?? ''));
            ?>
                <div class="col-lg-4 col-md-6">
                    <div class="related-news-card">
                        <div class="related-thumb-wrap">
                            <img src="<?= Html::encode($rImg) ?>" alt="<?= Html::encode($rJudul) ?>" class="related-thumb" loading="lazy" decoding="async">
                            <span class="badge bg-forest text-white position-absolute top-0 start-0 m-3 px-3 py-1.5 rounded-pill shadow-sm small">
                                <?= Html::encode($rKat) ?>
                            </span>
                        </div>
                        <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                            <div>
                                <small class="text-muted d-block mb-2">
                                    <i class="far fa-calendar-alt text-gold me-1"></i> <?= $rDate ?>
                                </small>
                                <h5 class="fw-bold text-dark mb-2 line-clamp-2" style="font-size: 1.15rem; line-height: 1.4;">
                                    <a href="<?= Url::to(['/site/berita', 'slug' => $rSlug]) ?>" class="text-dark text-decoration-none hover-forest">
                                        <?= Html::encode($rJudul) ?>
                                    </a>
                                </h5>
                                <p class="text-muted small mb-3 line-clamp-3" style="line-height: 1.6;">
                                    <?= Html::encode(mb_strimwidth($rExcerpt, 0, 110, '...')) ?>
                                </p>
                            </div>
                            <div>
                                <a href="<?= Url::to(['/site/berita', 'slug' => $rSlug]) ?>" class="fw-bold text-forest small text-decoration-none d-inline-flex align-items-center">
                                    Baca Selengkapnya <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Toast Notifikasi Salin Tautan -->
<div id="copyToast">
    <i class="fas fa-check-circle text-gold fs-5"></i>
    <span>Tautan berita berhasil disalin ke clipboard!</span>
</div>

<script>
function copyArticleLink() {
    var shareUrl = window.location.href;
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(shareUrl).then(function() {
            showToastNotification();
        }).catch(function() {
            fallbackCopy(shareUrl);
        });
    } else {
        fallbackCopy(shareUrl);
    }
}

function fallbackCopy(text) {
    var tempInput = document.createElement("input");
    tempInput.value = text;
    document.body.appendChild(tempInput);
    tempInput.select();
    try {
        document.execCommand("copy");
        showToastNotification();
    } catch (e) {
        prompt("Salin tautan berita berikut:", text);
    }
    document.body.removeChild(tempInput);
}

function showToastNotification() {
    var toast = document.getElementById('copyToast');
    if (toast) {
        toast.classList.add('show');
        setTimeout(function() {
            toast.classList.remove('show');
        }, 3200);
    }
}
</script>