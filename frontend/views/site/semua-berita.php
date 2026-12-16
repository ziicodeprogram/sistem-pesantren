<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Warta & Kabar Terkini - Pondok Pesantren Darul Hikmah Kyai Abdan';

// Default / fallback berita jika data WP kosong/offline
$defaultBerita = [
    [
        'slug' => 'penerimaan-santri-baru-2026',
        'title' => ['rendered' => 'Penerimaan Santri Baru (PPDB) TP 2026/2027 Resmi Dibuka: Kuota Terbatas untuk Seluruh Jenjang'],
        'date' => date('Y-m-d H:i:s', strtotime('-2 days')),
        'excerpt' => ['rendered' => 'Pondok Pesantren Darul Hikmah Kyai Abdan resmi membuka pendaftaran santri baru untuk tahun ajaran 2026/2027. Program mencakup PAUD, MI, MTs, MA Progresif, dan Pesantren Salaf.'],
        'kategori_custom' => 'PPDB & Akademik',
        'penulis_custom' => 'Humas Pesantren',
        'gambar_custom' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=1000'
    ],
    [
        'slug' => 'santri-darul-hikmah-juara-mqk-provinsi',
        'title' => ['rendered' => 'Santri Darul Hikmah Raih Juara 1 Musabaqah Qira\'atil Kutub (MQK) Tingkat Jawa Tengah'],
        'date' => date('Y-m-d H:i:s', strtotime('-5 days')),
        'excerpt' => ['rendered' => 'Prestasi membanggakan kembali diukir santri dalam ajang baca kitab kuning turats cabang Fathul Qorib dan Alfiyah Ibnu Malik, membuktikan keunggulan sanad keilmuan pesantren.'],
        'kategori_custom' => 'Prestasi Santri',
        'penulis_custom' => 'Redaksi Santri',
        'gambar_custom' => 'https://images.unsplash.com/photo-1542814881-2292f7eaafc8?auto=format&fit=crop&q=80&w=1000'
    ],
    [
        'slug' => 'pengajian-akbar-haul-kyai-abdan',
        'title' => ['rendered' => 'Semarak Haul Akbar KH. Abdan Syakur & Silaturahmi Nasional Alumni Lintas Angkatan'],
        'date' => date('Y-m-d H:i:s', strtotime('-10 days')),
        'excerpt' => ['rendered' => 'Ribuan jamaah dan alumni dari berbagai kota memadati kompleks pesantren untuk mengenang perjuangan muassis dan mempererat ukhuwah islamiyah pesantren.'],
        'kategori_custom' => 'Kegiatan Pesantren',
        'penulis_custom' => 'Panitia Haul',
        'gambar_custom' => 'https://images.unsplash.com/photo-1601287957788-b4b0ed183d37?auto=format&fit=crop&q=80&w=1000'
    ],
    [
        'slug' => 'program-tahfidz-intensif-ramadhan',
        'title' => ['rendered' => 'Pesantren Kilat & Daurah Tahfidz Al-Qur\'an 30 Juz Bersanad Menyambut Bulan Suci'],
        'date' => date('Y-m-d H:i:s', strtotime('-14 days')),
        'excerpt' => ['rendered' => 'Program akselerasi hafalan Qur\'an dengan metode mutqin dan bimbingan langsung para huffadz alumni Timur Tengah serta pengasuh pesantren.'],
        'kategori_custom' => 'Diniyah & Tahfidz',
        'penulis_custom' => 'Pengasuh Tahfidz',
        'gambar_custom' => 'https://images.unsplash.com/photo-1510531704581-5b28709e5a9f?auto=format&fit=crop&q=80&w=1000'
    ],
    [
        'slug' => 'laboratorium-sains-digital-ma',
        'title' => ['rendered' => 'Peresmian Fasilitas Laboratorium Komputer AI & Sains Terpadu MA Darul Hikmah'],
        'date' => date('Y-m-d H:i:s', strtotime('-20 days')),
        'excerpt' => ['rendered' => 'Menjawab tantangan revolusi teknologi, madrasah mengintegrasikan penguasaan sains digital modern tanpa meninggalkan akar tradisi kitab kuning.'],
        'kategori_custom' => 'Pendidikan Formal',
        'penulis_custom' => 'Biro Sarpras',
        'gambar_custom' => 'https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?auto=format&fit=crop&q=80&w=1000'
    ],
    [
        'slug' => 'wisuda-santri-paud-qu-abc-elrahma',
        'title' => ['rendered' => 'Wisuda Hafidz Cilik & Imtihan Terbuka PAUD Qur\'an ABC Elrahma Angkatan Ke-VIII'],
        'date' => date('Y-m-d H:i:s', strtotime('-25 days')),
        'excerpt' => ['rendered' => 'Momen mengharukan puluhan santri usia dini mendemonstrasikan hafalan juz 30 di hadapan para wali murid dengan tartil dan tajwid yang fasih.'],
        'kategori_custom' => 'Pendidikan Formal',
        'penulis_custom' => 'Kepala PAUD',
        'gambar_custom' => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&q=80&w=1000'
    ]
];

// Gabungkan artikel WP jika ada, atau gunakan default
$listBerita = !empty($daftarBerita) ? $daftarBerita : $defaultBerita;

// Ambil berita pertama sebagai Headline / Liputan Utama
$featuredBerita = $listBerita[0] ?? null;
$beritaLainnya = array_slice($listBerita, 1);

// Integrasi data ACF dinamis dari backend editor
$acfData = $acfData ?? [];
$getVal = function($key, $default = '') use ($acfData) {
    return (isset($acfData[$key]) && trim((string)$acfData[$key]) !== '') ? $acfData[$key] : $default;
};
?>

<style>
    .news-card-magazine {
        border-radius: 16px;
        overflow: hidden;
        background: #fff;
        border: 1px solid rgba(0,0,0,0.06);
        box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .news-card-magazine:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 30px rgba(0,0,0,0.08);
    }
    .news-card-thumb-wrap {
        position: relative;
        overflow: hidden;
        height: 220px;
        background: #f1f5f9;
    }
    .news-card-thumb {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.4s ease;
    }
    .news-card-magazine:hover .news-card-thumb {
        transform: scale(1.05);
    }
    .news-cat-badge {
        position: absolute;
        top: 14px;
        left: 14px;
        background: rgba(13, 92, 58, 0.9);
        color: #fff;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 20px;
        letter-spacing: 0.5px;
        backdrop-filter: blur(8px);
        text-transform: uppercase;
    }
    .featured-news-card {
        background: #fff;
        border-radius: 20px;
        overflow: hidden;
        border: 1px solid rgba(0,0,0,0.06);
        box-shadow: 0 8px 24px rgba(0,0,0,0.06);
        transition: box-shadow 0.3s ease;
    }
    .featured-news-card:hover {
        box-shadow: 0 16px 36px rgba(0,0,0,0.1);
    }
    .category-filter-pill {
        cursor: pointer;
        padding: 8px 18px;
        border-radius: 30px;
        font-size: 0.85rem;
        font-weight: 600;
        background: #fff;
        border: 1px solid #e2e8f0;
        color: #475569;
        transition: all 0.2s ease;
    }
    .category-filter-pill:hover, .category-filter-pill.active {
        background: var(--dh-forest, #0d5c3a);
        color: #fff;
        border-color: var(--dh-forest, #0d5c3a);
    }
</style>

<!-- 🌟 SUBPAGE HERO: WARTA & PUBLIKASI 🌟 -->
<section class="subpage-hero pattern-islamic-dark text-white">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0 bg-transparent p-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::to(['/site/index']) ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item text-white-50">Publikasi</li>
                <li class="breadcrumb-item active text-white" aria-current="page">Kabar & Warta</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="subpage-hero-badge mb-3 d-inline-block">
                    <i class="fas fa-newspaper me-1 text-gold"></i> <?= Html::encode($getVal('berita_hero_badge', 'Jendela Informasi Pesantren')) ?>
                </span>
                <h1 class="subpage-hero-title mb-3">
                    <?= \yii\helpers\HtmlPurifier::process($getVal('berita_hero_judul', 'Kabar Terkini & Warta <span class="text-gradient-gold">Pesantren</span>'), ['HTML.Allowed' => 'span[class],br,strong,em,b,i']) ?>
                </h1>
                <p class="subpage-hero-lead mb-0 pe-lg-5">
                    <?= Html::encode($getVal('berita_hero_desc', 'Rilis liputan resmi seputar kegiatan keagamaan, denyut santri di asrama, pengumuman akademik, dan torehan prestasi generasi Darul Hikmah Kyai Abdan.')) ?>
                </p>
            </div>
            <div class="col-lg-4 d-none d-lg-block text-end">
                <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-20 d-inline-block text-start" style="backdrop-filter: blur(12px); max-width: 300px;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-gold text-dark d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; min-width: 42px;">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div>
                            <span class="fw-bold d-block text-white small"><?= Html::encode($getVal('berita_info_box_judul', 'Portal Resmi Media')) ?></span>
                            <span class="text-white-50 small" style="font-size: 0.78rem;"><?= Html::encode($getVal('berita_info_box_desc', 'Dikelola langsung oleh Biro Humas & Infokom')) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 🌟 KONTEN UTAMA: FEATURED ARTICLE & GRID 🌟 -->
<section class="py-5 bg-light">
    <div class="container-xl">

        <!-- 🌟 LIPUTAN UTAMA / FEATURED BANNER 🌟 -->
        <?php if ($featuredBerita): ?>
            <?php 
                $fSlug = $featuredBerita['slug'] ?? 'detail-berita';
                $fJudul = $featuredBerita['title']['rendered'] ?? 'Tanpa Judul';
                $fTanggal = !empty($featuredBerita['date']) ? date('d M Y', strtotime($featuredBerita['date'])) : date('d M Y');
                $fRingkasan = strip_tags($featuredBerita['excerpt']['rendered'] ?? '');
                $fKategori = $featuredBerita['category'] ?? ($featuredBerita['kategori_custom'] ?? ($featuredBerita['_embedded']['wp:term'][0][0]['name'] ?? 'Warta Utama'));
                $fPenulis = $featuredBerita['author'] ?? ($featuredBerita['penulis_custom'] ?? ($featuredBerita['_embedded']['author'][0]['name'] ?? 'Redaksi Darul Hikmah'));
                $fGambar = $featuredBerita['img'] ?? ($featuredBerita['gambar_custom'] ?? ($featuredBerita['_embedded']['wp:featuredmedia'][0]['source_url'] ?? 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=1200'));
            ?>
            <div class="featured-news-card mb-5 p-0">
                <div class="row g-0 align-items-stretch">
                    <div class="col-lg-7 position-relative" style="min-height: 340px;">
                        <img src="<?= Html::encode($fGambar) ?>" alt="<?= Html::encode($fJudul) ?>" class="w-100 h-100 object-fit-cover" style="min-height: 320px;">
                        <span class="position-absolute bg-gold text-dark fw-bold px-3 py-1 rounded-pill small shadow-sm" style="top: 20px; left: 20px;">
                            <i class="fas fa-star me-1"></i> Liputan Utama
                        </span>
                    </div>
                    <div class="col-lg-5 p-4 p-md-5 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-success-subtle text-success fw-bold px-3 py-1 rounded-pill small">
                                    <?= Html::encode($fKategori) ?>
                                </span>
                                <small class="text-muted"><i class="far fa-calendar-alt me-1"></i> <?= Html::encode($fTanggal) ?></small>
                            </div>
                            <h3 class="fw-bold text-dark mb-3" style="font-size: clamp(1.3rem, 2.2vw, 1.7rem); line-height: 1.35;">
                                <a href="<?= Url::to(['/site/berita', 'slug' => $fSlug]) ?>" class="text-dark text-decoration-none hover-forest">
                                    <?= Html::encode(html_entity_decode($fJudul)) ?>
                                </a>
                            </h3>
                            <p class="text-muted small mb-4" style="line-height: 1.8;">
                                <?= Html::encode(mb_strimwidth($fRingkasan, 0, 160, '...')) ?>
                            </p>
                        </div>
                        <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                            <span class="text-muted small"><i class="fas fa-user-edit text-forest me-1"></i> <?= Html::encode($fPenulis) ?></span>
                            <a href="<?= Url::to(['/site/berita', 'slug' => $fSlug]) ?>" class="btn btn-forest btn-sm rounded-pill px-3 py-2 fw-bold">
                                Baca Liputan <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- 🌟 KATEGORI FILTER & SEARCH BAR 🌟 -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex flex-wrap gap-2" id="news-filter-group">
                <button type="button" class="category-filter-pill active" data-filter="all">Semua Warta</button>
                <button type="button" class="category-filter-pill" data-filter="akademik">Akademik & PPDB</button>
                <button type="button" class="category-filter-pill" data-filter="kegiatan">Kegiatan Santri</button>
                <button type="button" class="category-filter-pill" data-filter="prestasi">Prestasi</button>
                <button type="button" class="category-filter-pill" data-filter="diniyah">Diniyah & Turats</button>
            </div>
            <div>
                <span class="badge bg-white text-muted border px-3 py-2 rounded-pill small">
                    <i class="fas fa-newspaper text-forest me-1"></i> Total <?= count($listBerita) ?> Artikel Terarsip
                </span>
            </div>
        </div>

        <!-- 🌟 GRID ARTIKEL BERITA 🌟 -->
        <div class="row g-4" id="news-grid-container">
            <?php foreach ($beritaLainnya as $item): ?>
                <?php 
                    $slug = $item['slug'] ?? 'detail-berita';
                    $judul = $item['title']['rendered'] ?? 'Tanpa Judul';
                    $tanggal = !empty($item['date']) ? date('d M Y', strtotime($item['date'])) : date('d M Y');
                    $ringkasan = strip_tags($item['excerpt']['rendered'] ?? '');
                    
                    $gambar = $item['img'] ?? ($item['gambar_custom'] ?? ($item['_embedded']['wp:featuredmedia'][0]['source_url'] ?? 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=800'));
                    
                    $kategori = $item['category'] ?? ($item['kategori_custom'] ?? ($item['_embedded']['wp:term'][0][0]['name'] ?? 'Warta'));
                    $penulis = $item['author'] ?? ($item['penulis_custom'] ?? ($item['_embedded']['author'][0]['name'] ?? 'Redaksi Darul Hikmah'));

                    // Filter category helper
                    $catLower = strtolower($kategori);
                    $dataCategory = 'kegiatan';
                    if (strpos($catLower, 'ppdb') !== false || strpos($catLower, 'akademik') !== false || strpos($catLower, 'formal') !== false || strpos($catLower, 'pendidikan') !== false) {
                        $dataCategory = 'akademik';
                    } elseif (strpos($catLower, 'prestasi') !== false || strpos($catLower, 'juara') !== false) {
                        $dataCategory = 'prestasi';
                    } elseif (strpos($catLower, 'diniyah') !== false || strpos($catLower, 'tahfidz') !== false || strpos($catLower, 'turats') !== false || strpos($catLower, 'kitab') !== false) {
                        $dataCategory = 'diniyah';
                    }
                ?>
                <div class="col-lg-4 col-md-6 news-article-col" data-cat="<?= $dataCategory ?>">
                    <div class="news-card-magazine">
                        <div class="news-card-thumb-wrap">
                            <img src="<?= Html::encode($gambar) ?>" 
                                 class="news-card-thumb" 
                                 alt="<?= Html::encode($judul) ?>"
                                 onerror="this.src='https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=800'">
                            <span class="news-cat-badge"><?= Html::encode($kategori) ?></span>
                        </div>
                        <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-2 text-muted small" style="font-size: 0.8rem;">
                                    <span><i class="far fa-calendar-alt text-forest me-1"></i> <?= Html::encode($tanggal) ?></span>
                                    <span>•</span>
                                    <span><i class="far fa-user text-forest me-1"></i> <?= Html::encode($penulis) ?></span>
                                </div>
                                <h5 class="fw-bold text-dark mb-3" style="font-size: 1.15rem; line-height: 1.45;">
                                    <a href="<?= Url::to(['/site/berita', 'slug' => $slug]) ?>" class="text-dark text-decoration-none hover-forest">
                                        <?= Html::encode(html_entity_decode($judul)) ?>
                                    </a>
                                </h5>
                                <p class="text-muted small mb-4" style="line-height: 1.75;">
                                    <?= Html::encode(mb_strimwidth($ringkasan, 0, 110, '...')) ?>
                                </p>
                            </div>
                            <div class="border-top pt-3 d-flex align-items-center justify-content-between">
                                <a href="<?= Url::to(['/site/berita', 'slug' => $slug]) ?>" class="fw-bold text-forest small text-decoration-none">
                                    Baca Selengkapnya <i class="fas fa-chevron-right ms-1 small"></i>
                                </a>
                                <span class="text-muted small" style="font-size: 0.75rem;"><i class="fas fa-clock me-1"></i> 3 mnt</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 🌟 CALL TO ACTION / HUBUNGI MEDIA PESANTREN 🌟 -->
        <div class="mt-5 p-4 p-md-5 rounded-4 text-white text-center position-relative overflow-hidden shadow-sm" style="background: linear-gradient(135deg, #0d5c3a 0%, #063823 100%);">
            <div class="position-relative" style="z-index: 2;">
                <span class="badge bg-gold text-dark fw-bold px-3 py-1 rounded-pill mb-3">Saluran Informasi Resmi</span>
                <h3 class="fw-bold mb-3">Tetap Terhubung dengan Dinamika Pesantren</h3>
                <p class="text-white-50 mx-auto mb-4" style="max-width: 650px; line-height: 1.8;">
                    Dapatkan kabar terkini, jadwal pengajian umum, pendaftaran santri baru, dan galeri visual melalui kanal media sosial resmi Darul Hikmah Kyai Abdan.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="https://wa.me/6285727221118" target="_blank" class="btn btn-gold text-dark fw-bold rounded-pill px-4 py-2 shadow-sm">
                        <i class="fab fa-whatsapp me-2"></i> Gabung Saluran WhatsApp
                    </a>
                    <a href="<?= Url::to(['/site/ppdb']) ?>" class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold">
                        <i class="fas fa-user-graduate me-2"></i> Informasi PPDB 2026
                    </a>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Filter Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterBtns = document.querySelectorAll('#news-filter-group .category-filter-pill');
    const articles = document.querySelectorAll('.news-article-col');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            const filter = this.getAttribute('data-filter');

            articles.forEach(article => {
                const cat = article.getAttribute('data-cat');
                if (filter === 'all' || cat === filter) {
                    article.style.display = 'block';
                } else {
                    article.style.display = 'none';
                }
            });
        });
    });
});
</script>