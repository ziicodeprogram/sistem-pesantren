<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Galeri Visual & Dokumentasi - Pondok Pesantren Darul Hikmah Kyai Abdan';

$acfData = $acfData ?? [];
$getVal = function($key, $default = '') use ($acfData) {
    if (!empty($acfData[$key])) {
        $val = $acfData[$key];
        if (is_string($val)) {
            $val = trim($val);
            if ($val !== '') return $val;
        } elseif (!empty($val)) {
            return $val;
        }
    }
    return $default;
};

$getImg = function($key, $default = '') use ($acfData) {
    if (!empty($acfData[$key])) {
        $val = $acfData[$key];
        if (is_array($val) && !empty($val['url'])) {
            return $val['url'];
        }
        if (is_string($val) && trim($val) !== '') {
            return trim($val);
        }
    }
    return $default;
};

$defaultItems = [
    [
        'id' => 1,
        'judul' => 'Halaqah Pengajian Kitab Turats Ba\'da Maghrib',
        'kategori' => 'pesantren',
        'kategori_label' => 'Asrama & Diniyah',
        'badge_class' => 'bg-warning text-dark',
        'img' => 'https://images.unsplash.com/photo-1601287957788-b4b0ed183d37?auto=format&fit=crop&q=80&w=1200',
        'lokasi' => 'Masjid Jami\' Pesantren',
        'desc' => 'Santri menyimak dengan khusyuk sorogan kitab Fathul Qorib dan Alfiyah Ibnu Malik bersama Dewan Pengasuh.'
    ],
    [
        'id' => 2,
        'judul' => 'Riset Sains & Praktikum Laboratorium MA Progresif',
        'kategori' => 'formal',
        'kategori_label' => 'Madrasah Aliyah',
        'badge_class' => 'bg-info text-dark',
        'img' => 'https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Laboratorium Terpadu',
        'desc' => 'Santri MA memadukan kedalaman ilmu agama dengan eksperimen sains biologi dan informatika terapan.'
    ],
    [
        'id' => 3,
        'judul' => 'Kedisiplinan Shalat Berjamaah & Wirid Ratib',
        'kategori' => 'pesantren',
        'kategori_label' => 'Asrama & Diniyah',
        'badge_class' => 'bg-warning text-dark',
        'img' => 'https://images.unsplash.com/photo-1542814881-2292f7eaafc8?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Masjid Utama Kampus 1',
        'desc' => 'Pembiasaan shalat lima waktu berjamaah tepat waktu sebagai tiang pembentukan karakter mukmin sejati.'
    ],
    [
        'id' => 4,
        'judul' => 'Penyerahan Piala Juara 1 MQK Tingkat Wilayah',
        'kategori' => 'prestasi',
        'kategori_label' => 'Prestasi Santri',
        'badge_class' => 'bg-danger text-white',
        'img' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Aula Kemenag Wilayah',
        'desc' => 'Kafilah santri Darul Hikmah membawa pulang trofi kemenangan dalam membaca dan memahami kitab salaf.'
    ],
    [
        'id' => 5,
        'judul' => 'Latihan Bela Diri Silat Pagar Nusa',
        'kategori' => 'kegiatan',
        'kategori_label' => 'Ekstrakurikuler',
        'badge_class' => 'bg-success text-white',
        'img' => 'https://images.unsplash.com/photo-1510531704581-5b28709e5a9f?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Lapangan Olahraga Pesantren',
        'desc' => 'Penggemblengan fisik dan mental tangguh santri berlandaskan nilai-nilai akhlakul karimah dan adab bela diri.'
    ],
    [
        'id' => 6,
        'judul' => 'Wisuda Hafalan Juz 30 PAUD Qur\'an ABC Elrahma',
        'kategori' => 'formal',
        'kategori_label' => 'Pendidikan Usia Dini',
        'badge_class' => 'bg-info text-dark',
        'img' => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Gedung Pertemuan Pesantren',
        'desc' => 'Uji publik hafalan surat-surat pendek anak-anak usia dini di hadapan wali santri dan para penguji.'
    ],
    [
        'id' => 7,
        'judul' => 'Halaqah Tahfidz Al-Qur\'an Subuh Bersanad',
        'kategori' => 'pesantren',
        'kategori_label' => 'Tahfidz Al-Qur\'an',
        'badge_class' => 'bg-warning text-dark',
        'img' => 'https://images.unsplash.com/photo-1584281722572-887483e58988?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Serambi Masjid Utama',
        'desc' => 'Setoran hafalan mutqin ba\'da shubuh bersama ustadz pembimbing tahfidz bersanad Al-Qur\'an 30 juz.'
    ],
    [
        'id' => 8,
        'judul' => 'Kegiatan Kepanduan Pramuka Santri di Lereng Gunung',
        'kategori' => 'kegiatan',
        'kategori_label' => 'Ekstrakurikuler',
        'badge_class' => 'bg-success text-white',
        'img' => 'https://images.unsplash.com/photo-1526976668912-1a811878dd37?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Bumi Perkemahan Merbabu',
        'desc' => 'Memupuk jiwa kepemimpinan, kemandirian alam terbuka, dan gotong royong antar sesama santri.'
    ],
    [
        'id' => 9,
        'judul' => 'Festival Seni Hadrah & Sholawat Simthudduror',
        'kategori' => 'kegiatan',
        'kategori_label' => 'Seni Islami',
        'badge_class' => 'bg-success text-white',
        'img' => 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Panggung Utama Haul Akbar',
        'desc' => 'Grup rebana santri melantunkan qasidah pujian kepada Rasulullah SAW dengan harmoni tabuhan rebana yang indah.'
    ],
    [
        'id' => 10,
        'judul' => 'Pembelajaran Aktif Digital MTs YASPI Pakis',
        'kategori' => 'formal',
        'kategori_label' => 'Madrasah Tsanawiyah',
        'badge_class' => 'bg-info text-dark',
        'img' => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Smart Classroom MTs',
        'desc' => 'Santri MTs aktif berdiskusi dan presentasi interaktif menggunakan proyektor multimedia dan papan digital.'
    ],
    [
        'id' => 11,
        'judul' => 'Medali Emas Olimpiade Sains Madrasah Nasional',
        'kategori' => 'prestasi',
        'kategori_label' => 'Prestasi Sains',
        'badge_class' => 'bg-danger text-white',
        'img' => 'https://images.unsplash.com/photo-1567427017947-545c5f8d16ad?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Auditorium Universitas Negeri',
        'desc' => 'Santri MA Darul Hikmah menorehkan prestasi gemilang meraih medali emas pada kompetisi sains fisika terpadu.'
    ],
    [
        'id' => 12,
        'judul' => 'Tradisi Ro\'an (Kerja Bakti Akbar) Lingkungan Asrama',
        'kategori' => 'pesantren',
        'kategori_label' => 'Budaya Asrama',
        'badge_class' => 'bg-warning text-dark',
        'img' => 'https://images.unsplash.com/photo-1559027615-cd4628902d4a?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Kompleks Asrama Santri',
        'desc' => 'Membiasakan budaya hidup bersih dan sehat melalui kerja bakti massal mingguan seluruh santri dan pengurus.'
    ],
    [
        'id' => 13,
        'judul' => 'Kuliah Perdana & Studium Generale Mahasiswa FAI',
        'kategori' => 'formal',
        'kategori_label' => 'Perguruan Tinggi FAI',
        'badge_class' => 'bg-info text-dark',
        'img' => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Hall Pascasarjana Kampus 2',
        'desc' => 'Perkuliahan sarjana dan magister Fakultas Agama Islam UNDARIS kampus mitra pesantren dengan narasumber guru besar.'
    ],
    [
        'id' => 14,
        'judul' => 'Juara Kaligrafi Naskhi & Khath Kontemporer',
        'kategori' => 'prestasi',
        'kategori_label' => 'Khattil Qur\'an',
        'badge_class' => 'bg-danger text-white',
        'img' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Gelanggang Seni Remaja',
        'desc' => 'Keindahan goresan pena kalam santri dalam menyalin ayat suci Al-Qur\'an memukau dewan juri tingkat propinsi.'
    ],
    [
        'id' => 15,
        'judul' => 'Latihan Pidato Tiga Bahasa (Muhadharah Kubro)',
        'kategori' => 'kegiatan',
        'kategori_label' => 'Bahasa & Retorika',
        'badge_class' => 'bg-success text-white',
        'img' => 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Mimbar Terbuka Pesantren',
        'desc' => 'Melatih mental kepemimpinan santri dalam berpidato fasih menggunakan Bahasa Arab, Inggris, dan Indonesia.'
    ],
    [
        'id' => 16,
        'judul' => 'Khotmil Qur\'an & Doa Bersama Akhir Sanah',
        'kategori' => 'pesantren',
        'kategori_label' => 'Doa & Dzikir',
        'badge_class' => 'bg-warning text-dark',
        'img' => 'https://images.unsplash.com/photo-1585829365295-ab7cd400c167?auto=format&fit=crop&q=80&w=900',
        'lokasi' => 'Masjid Jami\' Darul Hikmah',
        'desc' => 'Momen munajat syahdu penutupan tahun ajaran diiringi khataman 30 juz Al-Qur\'an oleh seluruh santri dan masyayikh.'
    ]
];

// Assembling dynamic gallery items from WordPress ACF with fallback
$galeriItems = [];
$totalCount = count($defaultItems);
for ($i = 1; $i <= $totalCount; $i++) {
    $def = $defaultItems[$i - 1];
    $kat = $getVal("galeri_{$i}_kategori", $def['kategori']);
    $badgeClass = 'bg-secondary text-white';
    if ($kat === 'pesantren') $badgeClass = 'bg-warning text-dark';
    elseif ($kat === 'formal') $badgeClass = 'bg-info text-dark';
    elseif ($kat === 'prestasi') $badgeClass = 'bg-danger text-white';
    elseif ($kat === 'kegiatan') $badgeClass = 'bg-success text-white';

    $galeriItems[] = [
        'id' => $i,
        'judul' => $getVal("galeri_{$i}_judul", $def['judul']),
        'kategori' => $kat,
        'kategori_label' => $getVal("galeri_{$i}_badge_label", $def['kategori_label']),
        'badge_class' => $badgeClass,
        'img' => $getImg("galeri_{$i}_img", $def['img']),
        'lokasi' => $getVal("galeri_{$i}_lokasi", $def['lokasi']),
        'desc' => $getVal("galeri_{$i}_desc", $def['desc'])
    ];
}
?>

<style>
    .gallery-filter-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: center;
    }
    .gallery-pill {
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
    .gallery-pill:hover, .gallery-pill.active {
        background: var(--dh-forest, #0d5c3a);
        color: #fff;
        border-color: var(--dh-forest, #0d5c3a);
        box-shadow: 0 4px 12px rgba(13, 92, 58, 0.2);
    }
    .gallery-item-card {
        border-radius: 16px;
        overflow: hidden;
        background: #fff;
        border: 1px solid rgba(0,0,0,0.06);
        box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        cursor: pointer;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .gallery-item-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 30px rgba(0,0,0,0.1);
    }
    .gallery-item-img-wrap {
        position: relative;
        overflow: hidden;
        height: 250px;
        background: #f1f5f9;
    }
    .gallery-item-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.4s ease;
    }
    .gallery-item-card:hover .gallery-item-img {
        transform: scale(1.06);
    }
    .gallery-item-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, transparent 60%);
        opacity: 0;
        display: flex;
        align-items: flex-end;
        padding: 16px;
        transition: opacity 0.3s ease;
    }
    .gallery-item-card:hover .gallery-item-overlay {
        opacity: 1;
    }
    .gallery-badge {
        position: absolute;
        top: 14px;
        left: 14px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 20px;
        letter-spacing: 0.5px;
        backdrop-filter: blur(8px);
        z-index: 2;
    }
    .featured-gallery-large {
        grid-column: span 2;
    }

    /* Native Top-Layer Lightbox Dialog (Immune to parent transform/z-index stacking contexts) */
    .gallery-lightbox-dialog {
        border: none;
        padding: 0;
        background: transparent;
        width: min(94vw, 860px);
        max-width: 860px;
        max-height: 92vh;
        max-height: 92dvh;
        margin: auto;
        overflow: visible;
    }
    .gallery-lightbox-dialog[open] {
        display: flex;
        flex-direction: column;
    }
    .gallery-lightbox-dialog:modal {
        overscroll-behavior: contain;
    }
    .gallery-lightbox-dialog::backdrop {
        background: rgba(2, 24, 14, 0.78);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        overflow: hidden;
        overscroll-behavior: contain;
    }
    .gallery-lightbox-card {
        background: #ffffff;
        border-radius: 20px;
        box-shadow: 0 28px 65px rgba(0, 0, 0, 0.45);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        max-height: 92vh;
        max-height: 92dvh;
    }
    @media (max-width: 575.98px) {
        .gallery-item-img-wrap {
            height: 200px;
        }
        .gallery-pill {
            padding: 8px 14px;
            font-size: 0.8rem;
            min-height: 40px;
        }
        .featured-gallery-large {
            grid-column: span 1;
        }
    }
    @media (hover: none) {
        .gallery-item-overlay {
            opacity: 0.9;
            padding: 12px;
        }
    }
    .gallery-lightbox-body {
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    @media (prefers-reduced-motion: no-preference) {
        .gallery-lightbox-dialog[open] .gallery-lightbox-card {
            animation: lightboxCardIn 0.28s cubic-bezier(0.16, 1, 0.3, 1) backwards;
        }
        @keyframes lightboxCardIn {
            from { opacity: 0; transform: translate3d(0, 18px, 0) scale(0.96); }
            to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .gallery-lightbox-dialog[open] .gallery-lightbox-card {
            animation: gentleFadeIn 0.2s ease backwards;
        }
    }
</style>

<!-- 🌟 SUBPAGE HERO: GALERI 🌟 -->
<section class="subpage-hero pattern-islamic-dark text-white">
    <div class="container-xl position-relative" style="z-index: 2;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0 bg-transparent p-0 small">
                <li class="breadcrumb-item"><a href="<?= Url::to(['/site/index']) ?>" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i> Beranda</a></li>
                <li class="breadcrumb-item text-white-50">Dokumentasi</li>
                <li class="breadcrumb-item active text-white" aria-current="page">Galeri Kegiatan</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="subpage-hero-badge mb-3 d-inline-block">
                    <i class="fas fa-camera-retro me-1 text-gold"></i> <?= Html::encode($getVal('galeri_hero_badge', 'Dokumentasi Visual & Kegiatan Santri')) ?>
                </span>
                <h1 class="subpage-hero-title mb-3">
                    <?= \yii\helpers\HtmlPurifier::process($getVal('galeri_hero_judul', 'Galeri Aktivitas, Fasilitas & <span class="text-gradient-gold">Momen Bersejarah</span>'), ['HTML.Allowed' => 'span[class],br,strong,em,b,i']) ?>
                </h1>
                <p class="subpage-hero-lead mb-0 pe-lg-5">
                    <?= Html::encode($getVal('galeri_hero_desc', 'Menyaksikan potret nyata keseharian santri dalam menuntut ilmu, beribadah, bereksperimen di laboratorium, dan menorehkan prestasi gemilang.')) ?>
                </p>
            </div>
            <div class="col-lg-4 d-none d-lg-block text-end">
                <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-20 d-inline-block text-start" style="backdrop-filter: blur(12px); max-width: 300px;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-gold text-dark d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; min-width: 42px;">
                            <i class="fas fa-images"></i>
                        </div>
                        <div>
                            <span class="fw-bold d-block text-white small"><?= count($galeriItems) ?> Album Tersedia</span>
                            <span class="text-white-50 small" style="font-size: 0.78rem;">Klik foto untuk melihat tampilan penuh</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 🌟 KONTEN GALERI 🌟 -->
<section class="py-5 bg-light">
    <div class="container-xl">
        
        <!-- Filter Tabs -->
        <?php
        $counts = ['pesantren' => 0, 'formal' => 0, 'kegiatan' => 0, 'prestasi' => 0];
        foreach ($galeriItems as $it) {
            if (isset($counts[$it['kategori']])) {
                $counts[$it['kategori']]++;
            }
        }
        ?>
        <div class="gallery-filter-nav mb-5" id="galleryFilterNav">
            <button type="button" class="gallery-pill active" data-filter="all">Semua Momen (<?= count($galeriItems) ?>)</button>
            <button type="button" class="gallery-pill" data-filter="pesantren">Asrama & Diniyah (<?= $counts['pesantren'] ?>)</button>
            <button type="button" class="gallery-pill" data-filter="formal">Sekolah Formal (<?= $counts['formal'] ?>)</button>
            <button type="button" class="gallery-pill" data-filter="kegiatan">Ekstrakurikuler (<?= $counts['kegiatan'] ?>)</button>
            <button type="button" class="gallery-pill" data-filter="prestasi">Prestasi (<?= $counts['prestasi'] ?>)</button>
        </div>

        <!-- Bento Grid Galeri -->
        <div class="row g-4" id="galleryGrid">
            <?php foreach ($galeriItems as $index => $item): ?>
                <?php 
                    $isWide = in_array($index, [0, 5, 10, 15]);
                    $colClass = $isWide ? 'col-lg-6 col-md-6' : 'col-lg-3 col-md-6';
                    $imgHeight = $isWide ? '270px' : '220px';
                ?>
                <div class="<?= $colClass ?> gallery-card-col" data-kategori="<?= Html::encode($item['kategori']) ?>">
                    <div class="gallery-item-card" 
                         onclick="openGalleryModal(<?= $index ?>)"
                         data-index="<?= $index ?>">
                        
                        <div class="gallery-item-img-wrap" style="height: <?= $imgHeight ?>;">
                            <img src="<?= Html::encode($item['img']) ?>" 
                                 alt="<?= Html::encode($item['judul']) ?>" 
                                 class="gallery-item-img"
                                 loading="lazy" decoding="async">
                            <span class="gallery-badge <?= $item['badge_class'] ?>">
                                <?= Html::encode($item['kategori_label']) ?>
                            </span>
                            <div class="gallery-item-overlay">
                                <span class="text-white small fw-bold">
                                    <i class="fas fa-search-plus me-1"></i> Perbesar Foto
                                </span>
                            </div>
                        </div>

                        <div class="p-3 p-md-4 d-flex flex-column justify-content-between flex-grow-1">
                            <div>
                                <small class="text-muted d-block mb-1" style="font-size: 0.78rem;">
                                    <i class="fas fa-map-marker-alt text-forest me-1"></i> <?= Html::encode($item['lokasi']) ?>
                                </small>
                                <h6 class="fw-bold text-dark mb-2" style="font-size: 1rem; line-height: 1.4;">
                                    <?= Html::encode($item['judul']) ?>
                                </h6>
                                <p class="text-muted small mb-0" style="line-height: 1.6; font-size: 0.83rem;">
                                    <?= Html::encode(mb_strimwidth($item['desc'], 0, 95, '...')) ?>
                                </p>
                            </div>
                            <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                                <span class="badge bg-light text-secondary border small">Dokumentasi</span>
                                <span class="text-forest small fw-bold"><i class="fas fa-expand me-1"></i> Lihat</span>
                            </div>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 🌟 SECTION MEDIA SOSIAL & INSTAGRAM BANNER 🌟 -->
        <div class="mt-5 p-4 p-md-5 rounded-4 bg-white border border-light shadow-sm">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="fab fa-instagram fa-2x"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold text-dark m-0">Ikuti Kami di Media Sosial</h4>
                            <span class="text-muted small">@ponpes_kyaiabdan • Update video, foto & story kegiatan harian santri</span>
                        </div>
                    </div>
                    <p class="text-muted small mb-0 pe-lg-4 mt-2" style="line-height: 1.7;">
                        Dapatkan siaran langsung pengajian rutin ahad pagi, dokumentasi harian santri, khutbah Jumat, dan info pendaftaran terkini melalui akun resmi media sosial kami.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                        <a href="https://www.instagram.com/ponpes_kyaiabdan?stkn=dzNrendtdzRxenlt" target="_blank" rel="noopener noreferrer" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-2 fw-bold">
                            <i class="fab fa-instagram me-1"></i> Instagram
                        </a>
                        <a href="https://www.youtube.com/@PonpesKyaiAbdan/featured" target="_blank" rel="noopener noreferrer" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-2 fw-bold">
                            <i class="fab fa-youtube me-1"></i> YouTube
                        </a>
                        <a href="https://www.tiktok.com/@ponpes_kyaiabdan?_r=1&_t=ZS-9AAPIWnnGLs" target="_blank" rel="noopener noreferrer" class="btn btn-outline-dark btn-sm rounded-pill px-3 py-2 fw-bold">
                            <i class="fab fa-tiktok me-1"></i> TikTok
                        </a>
                        <a href="https://www.facebook.com/share/1DZiyQMgJb/" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-2 fw-bold">
                            <i class="fab fa-facebook-f me-1"></i> Facebook
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- 🌟 NATIVE TOP-LAYER LIGHTBOX DIALOG FOTO 🌟 -->
<dialog id="galleryDialog" class="gallery-lightbox-dialog" closedby="any" aria-labelledby="modalTitle">
    <div class="gallery-lightbox-card">
        <div class="d-flex justify-content-between align-items-center px-4 pt-3 pb-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span id="modalCategoryBadge" class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill"></span>
                <span id="modalCounter" class="text-muted small fw-semibold"></span>
            </div>
            <form method="dialog" class="m-0">
                <button type="submit" class="btn-close" aria-label="Tutup galeri"></button>
            </form>
        </div>

        <div class="gallery-lightbox-body p-4 pt-3">
            <div class="rounded-3 overflow-hidden mb-3 bg-dark text-center d-flex align-items-center justify-content-center" style="max-height: 460px; min-height: 240px;">
                <img id="modalImg" src="" alt="" class="w-100 object-fit-contain" style="max-height: 460px;">
            </div>
            <h5 class="fw-bold text-dark mb-1" id="modalTitle"></h5>
            <small class="text-muted d-block mb-2" id="modalLocation"><i class="fas fa-map-marker-alt text-forest me-1"></i> <span></span></small>
            <p class="text-muted small mb-0" id="modalDesc" style="line-height: 1.7;"></p>
        </div>

        <div class="px-4 py-3 border-top bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3" onclick="navigateGallery(-1)">
                    <i class="fas fa-chevron-left me-1"></i> Sebelumnya
                </button>
                <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3" onclick="navigateGallery(1)">
                    Selanjutnya <i class="fas fa-chevron-right ms-1"></i>
                </button>
            </div>
            <form method="dialog" class="m-0">
                <button type="submit" class="btn btn-secondary btn-sm rounded-pill px-4 fw-semibold" autofocus>Tutup</button>
            </form>
        </div>
    </div>
</dialog>

<!-- Gallery Filter & Lightbox Dialog JS -->
<script>
const galleryData = <?= \yii\helpers\Json::htmlEncode($galeriItems) ?>;
let currentGalleryIndex = 0;

function updateModalContent(index) {
    const item = galleryData[index];
    if (!item) return;

    document.getElementById('modalTitle').textContent = item.judul;
    document.getElementById('modalImg').src = item.img;
    document.getElementById('modalImg').alt = item.judul;
    document.getElementById('modalDesc').textContent = item.desc;
    document.getElementById('modalLocation').querySelector('span').textContent = item.lokasi;

    const counterEl = document.getElementById('modalCounter');
    if (counterEl) {
        counterEl.textContent = (index + 1) + ' / ' + galleryData.length;
    }

    const badge = document.getElementById('modalCategoryBadge');
    badge.textContent = item.kategori_label;
    badge.className = 'badge px-3 py-1 rounded-pill ' + item.badge_class;
}

function openGalleryModal(index) {
    currentGalleryIndex = index;
    updateModalContent(index);
    const dialog = document.getElementById('galleryDialog');
    if (dialog && !dialog.open) {
        dialog.showModal();
    }
}

function navigateGallery(direction) {
    currentGalleryIndex = (currentGalleryIndex + direction + galleryData.length) % galleryData.length;
    updateModalContent(currentGalleryIndex);
}

(function initGalleryLightboxAndFilter() {
    const dialog = document.getElementById('galleryDialog');

    if (dialog) {
        // Reset returnValue on close so stale values never leak
        dialog.addEventListener('close', function() {
            dialog.returnValue = '';
        });

        // Keyboard arrow navigation while dialog is open (Esc is handled natively by showModal)
        dialog.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                navigateGallery(-1);
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                navigateGallery(1);
            }
        });

        // Mandatory light-dismiss fallback for browsers without closedby support (e.g. Safari)
        if (!('closedBy' in HTMLDialogElement.prototype)) {
            const isOutside = (e) => {
                const r = dialog.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => { pressedOutside = isOutside(e); });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && isOutside(e)) dialog.close();
            });
        }
    }

    const setupFilter = function() {
        const filterButtons = document.querySelectorAll('.gallery-pill');
        const galleryCols = document.querySelectorAll('.gallery-card-col');

        filterButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                filterButtons.forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const filter = this.getAttribute('data-filter');

                galleryCols.forEach(col => {
                    if (filter === 'all' || col.getAttribute('data-kategori') === filter) {
                        col.style.display = 'block';
                    } else {
                        col.style.display = 'none';
                    }
                });
            });
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupFilter);
    } else {
        setupFilter();
    }
})();
</script>