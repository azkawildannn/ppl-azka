<?php
//load config.php 
include("config/config.php");
 
// untuk api_key newsapi.org
$api_key="e8b4c499140641a1baf34db3566229a4";
 
// Simple page router
$page = isset($_GET['page']) ? strtolower(trim($_GET['page'])) : 'news';
if (!in_array($page, ['home','news','about'])) { $page = 'news'; }

// Daftar negara dan kategori yang diizinkan
$allowed_countries = [
    'us' => 'United States',
    'id' => 'Indonesia',
    'gb' => 'United Kingdom',
    'au' => 'Australia',
    'jp' => 'Japan',
    'sg' => 'Singapore',
    'ca' => 'Canada',
    'de' => 'Germany',
    'fr' => 'France',
    'in' => 'India'
];

$allowed_categories = [
    // Kategori resmi NewsAPI
    'general' => 'General',
    'business' => 'Business',
    'entertainment' => 'Entertainment',
    'health' => 'Health',
    'science' => 'Science',
    'sports' => 'Sports',
    'technology' => 'Technology',
    // Tambahan: "politics" (tidak resmi), akan dipetakan ke parameter q
    'politics' => 'Politics',
    // Opsi untuk menampilkan semua kategori (tanpa filter kategori)
    'all' => 'All Topics'
];

// Ambil pilihan dari query string dengan nilai default
$selected_country = isset($_GET['country']) && array_key_exists($_GET['country'], $allowed_countries)
    ? $_GET['country'] : 'us';

$selected_category = isset($_GET['category']) && array_key_exists($_GET['category'], $allowed_categories)
    ? $_GET['category'] : 'general';

// Kata kunci pencarian dan pagination
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$current_page = isset($_GET['p']) && ctype_digit((string)$_GET['p']) && (int)$_GET['p'] > 0 ? (int)$_GET['p'] : 1;

// Bangun URL API dinamis
$base = 'https://newsapi.org/v2/top-headlines';
$params = [
    'country' => $selected_country,
    'apiKey' => $api_key,
    'pageSize' => 30,
    'page' => $current_page
];

if ($selected_category !== 'all' && $selected_category !== 'politics') {
    $params['category'] = $selected_category; // kategori resmi
}

// Khusus kategori "politics" (tidak resmi), gunakan kata kunci pencarian
if ($selected_category === 'politics') {
    $params['q'] = 'politics';
}

// Jika user mengisi search, gabungkan dengan kategori/politics yang ada
if ($search_query !== '') {
    $params['q'] = isset($params['q']) && $params['q'] !== ''
        ? $params['q'] . ' ' . $search_query
        : $search_query;
}

// URL API (panggil endpoint top-headlines terlebih dahulu)
$url = $base . '?' . http_build_query($params);
 
// menyimpan hasil dalam variabel
$data = http_request_get($url);
 
// konversi data json ke array
$hasil = json_decode($data, true);

// Siapkan fallback ke endpoint 'everything' jika hasil kosong
$endpoint_label = 'Endpoint: top-headlines';
$used_fallback = false;
$total_results = 0;

// Pemetaan negara ke bahasa untuk endpoint 'everything'
$country_to_language = [
    'us' => 'en',
    'gb' => 'en',
    'au' => 'en',
    'ca' => 'en',
    'sg' => 'en',
    'id' => 'id',
    'de' => 'de',
    'fr' => 'fr',
    'in' => 'en',
    'jp' => 'jp'
];

// Jika respons OK namun artikel kosong, coba fallback ke 'everything'
if (is_array($hasil) && isset($hasil['status']) && $hasil['status'] == 'ok' && isset($hasil['articles'])) {
    $total_results = isset($hasil['totalResults']) ? (int)$hasil['totalResults'] : 0;
}

if (is_array($hasil) && isset($hasil['status']) && $hasil['status'] == 'ok' && isset($hasil['articles']) && count($hasil['articles']) === 0) {
    $query_keywords = '';
    if ($selected_category === 'politics') {
        $query_keywords = 'politics';
    } elseif ($selected_category === 'all') {
        $query_keywords = 'news';
    } else {
        $query_keywords = $selected_category; // gunakan nama kategori sebagai keyword
    }

    if ($search_query !== '') { $query_keywords .= ' ' . $search_query; }

    $language = isset($country_to_language[$selected_country]) ? $country_to_language[$selected_country] : 'en';

    $everything_params = [
        'q' => $query_keywords,
        'language' => $language,
        'sortBy' => 'publishedAt',
        'pageSize' => 30,
        'page' => $current_page,
        'apiKey' => $api_key
    ];

    $everything_url = 'https://newsapi.org/v2/everything?' . http_build_query($everything_params);
    $data2 = http_request_get($everything_url);
    $hasil2 = json_decode($data2, true);
    if (is_array($hasil2) && isset($hasil2['status']) && $hasil2['status'] == 'ok' && isset($hasil2['articles'])) {
        $hasil = $hasil2;
        $used_fallback = true;
        $endpoint_label = 'Endpoint: everything (' . htmlspecialchars($query_keywords) . ')';
        $total_results = isset($hasil2['totalResults']) ? (int)$hasil2['totalResults'] : 0;
    }
}
 
?>
<!DOCTYPE html>
<html>

<head>
    <title>Rest Client dengan cURL</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/theme.css">
    <style>
    .container {
        margin-top: 75px;
    }

    .error-box {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
        padding: 15px;
        border-radius: 5px;
    }
    /* Dark mode adjustments for readability */
    [data-theme='dark'] body {
        color: #e5e7eb;
    }
    [data-theme='dark'] .card {
        background-color: #111827;
        color: #e5e7eb;
    }
    [data-theme='dark'] .card .card-title {
        color: #e5e7eb;
    }
    [data-theme='dark'] .card .card-text {
        color: #cbd5e1; /* lighter text to contrast with dark bg */
    }
    [data-theme='dark'] .badge-info {
        background-color: #2563eb;
        color: #fff;
    }
    </style>
    <script>
    // Persisted theme (light/dark) without changing PHP logic
    (function() {
        var stored = localStorage.getItem('theme');
        if (stored === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    })();
    </script>
</head>

<body>

    <nav class="navbar fixed-top navbar-expand-lg">
        <a class="navbar-brand" href="index.php?page=home">RestClient</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link <?php echo $page==='home'?'active':''; ?>" href="index.php?page=home" data-i18n="nav.home">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $page==='news'?'active':''; ?>" href="index.php?page=news" data-i18n="nav.news">News</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $page==='about'?'active':''; ?>" href="index.php?page=about" data-i18n="nav.about">About</a>
                </li>
            </ul>
            <div class="ms-auto ml-auto d-flex align-items-center" style="gap:8px;">
                <div class="btn-group lang-group" role="group" aria-label="Language switch">
                    <button type="button" class="btn btn-sm lang-toggle" data-lang="en" id="langEn">EN</button>
                    <button type="button" class="btn btn-sm lang-toggle" data-lang="id" id="langId">ID</button>
                </div>
                <button id="themeToggle" type="button" class="btn theme-toggle" aria-label="Toggle dark mode">
                    <span id="themeIcon">🌙</span> <span class="d-none d-sm-inline" data-i18n="theme.label">Dark</span>
                </button>
            </div>
        </div>
    </nav>
    <div class="container">
        <div class="row">

            <?php if ($page === 'home'): ?>
    <div class="col-12 mb-5">
        <div class="card shadow-sm hero p-5 mb-4 position-relative overflow-hidden" style="border-radius: 28px;">
            <div class="row align-items-center">
                <div class="col-lg-7 text-md-left text-center mb-3 mb-md-0">
                    <h1 class="display-4 font-weight-bold mb-3 hero-title" data-i18n="hero.title">Baca Berita Dunia — Cepat, Terpercaya, dan Relevan</h1>
                    <p class="lead mb-3 hero-sub" data-i18n="hero.sub">Pantau peristiwa penting dan insight dari sumber-sumber tepercaya. Gunakan filter negara atau topik untuk mencari konteks lokal dan global—semua dalam antarmuka ringan yang nyaman dibaca dan cepat diakses.</p>
                        <div class="d-flex flex-wrap gap-2 justify-content-start mt-3">
                            <a href="index.php?page=news" class="btn btn-lg btn-gradient" data-i18n="hero.cta_news">Lihat Berita Sekarang</a>
                            <a href="index.php?page=about" class="btn btn-lg btn-outline-secondary" data-i18n="hero.cta_about">Tentang Aplikasi</a>
                        </div>
                </div>
                <div class="col-lg-5 text-center">
                    <div class="hero-image" style="display:inline-block; border-radius:16px; overflow:hidden; box-shadow:0 20px 80px rgba(2,6,23,0.25); max-width:520px;">
                        <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?q=80&w=900&auto=format&fit=crop&ixlib=rb-4.0.3&s=8b3b5d9e7f7b2a9b4a6e8c3d2f1b0a1c" style="width:100%; height:auto; display:block;" alt="Ilustrasi team dan redaksi - meja kerjasama tim" />
                    </div>
                </div>
            </div>
            <span class="hero-glow"></span>
        </div>
    </div>
<div class="col-12 mb-4">
    <div class="row row-cols-1 row-cols-md-3 g-4">
        <div class="col d-flex">
                <div class="feature-box flex-fill p-4 text-center mx-1 mb-3">
                <div class="feature-icon mb-3"><svg height="40" width="40" fill="#0EA5E9" viewBox="0 0 24 24"><path d="M6.99 11H19v2H6.99v3l-4-4 4-4v3z"/></svg></div>
                <h5 class="font-weight-bold mb-2" data-i18n="feat.realtime">Realtime Update</h5>
                <div class="small text-muted feature-desc" data-i18n="feat.realtime_desc">Berita terkini seluruh dunia langsung dari sumbernya, update setiap menit!</div>
            </div>
        </div>
        <div class="col d-flex">
                <div class="feature-box flex-fill p-4 text-center mx-1 mb-3">
                <div class="feature-icon mb-3"><svg height="40" width="40" fill="#fbbf24" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm5.93 6.26C16.12 7.48 13.14 7 13.14 7V4.07c1.82.07 4.3.93 4.79 2.19zm-7.28-.21C8.5 6.26 5.93 7.03 4.5 8.07c.37-1.44 2.03-2.61 4.15-3.06v2.04z"/></svg></div>
                <h5 class="font-weight-bold mb-2" data-i18n="feat.multi">Multi Negara</h5>
                <div class="small text-muted feature-desc" data-i18n="feat.multi_desc">Cukup klik: Amerika, Indonesia, Jerman, Jepang, UK dll!</div>
            </div>
        </div>
        <div class="col d-flex">
                <div class="feature-box flex-fill p-4 text-center mx-1 mb-3">
                <div class="feature-icon mb-3"><svg height="40" width="40" fill="#6366f1" viewBox="0 0 24 24"><path d="M12 4.5a1 1 0 01.972.757l.508 2.03 2.13.2a1 1 0 01.51 1.778l-1.61 1.262.524 2.15A1 1 0 0113.15 14.1a1.003 1.003 0 01-.745-.025l-1.52-.631-1.52.63a1 1 0 01-1.39-1.076l.525-2.15-1.61-1.264A1 1 0 016.4 7.485l2.13-.2.508-2.029A1 1 0 0112 4.5zm0 5.74L10.86 14.1 12 16.13l1.14-2.03z"/></svg></div>
                <h5 class="font-weight-bold mb-2" data-i18n="feat.dark">Dark Mode Ready</h5>
                <div class="small text-muted feature-desc" data-i18n="feat.dark_desc">Baca siang dan malam, mata lebih nyaman dan tetap modern.</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

            <?php if ($page === 'news'): ?>
            <div class="col-12 mb-3">
                <div class="card shadow-sm filter-card">
                    <div class="card-body">
                        <form method="get" class="form-inline d-flex gap-2 flex-wrap align-items-end">
                            <input type="hidden" name="page" value="news">
                            <div class="form-group mr-3">
                                <label for="country" class="filter-label" data-i18n="filter.country">Negara</label>
                                <select name="country" id="country" class="form-control filter-input">
                                    <?php foreach ($allowed_countries as $code => $label): ?>
                                        <option value="<?php echo htmlspecialchars($code); ?>" <?php echo $selected_country === $code ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group mr-3">
                                <label for="category" class="filter-label" data-i18n="filter.category">Kategori</label>
                                <select name="category" id="category" class="form-control filter-input">
                                    <?php foreach ($allowed_categories as $code => $label): ?>
                                        <option value="<?php echo htmlspecialchars($code); ?>" <?php echo $selected_category === $code ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group mr-3">
                                <label for="q" class="filter-label" data-i18n="filter.search">Cari</label>
                                <input type="text" id="q" name="q" value="<?php echo htmlspecialchars($search_query); ?>" class="form-control filter-input" placeholder="Kata kunci (opsional)" data-i18n-placeholder="filter.search_placeholder">
                            </div>
                            <div class="form-group mr-3 d-flex align-items-end" style="gap:8px;">
                                <button type="submit" class="btn btn-gradient" data-i18n="filter.show">Tampilkan</button>
                                <a href="index.php?page=news" class="btn btn-soft" data-i18n="filter.reset">Reset</a>
                            </div>
                            <div class="ml-auto d-flex align-items-end">
                                <!-- Endpoint label intentionally hidden for cleaner UI -->
                                <!-- <span class="endpoint-badge"><?php echo htmlspecialchars($endpoint_label); ?></span> -->
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Filter chips -->
            <div class="col-12 mb-2">
                <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                        <span class="badge badge-secondary"><span data-i18n="chip.country">Negara:</span> <span class="chip-value"><?php echo htmlspecialchars($allowed_countries[$selected_country]); ?></span></span>
                        <span class="badge badge-secondary"><span data-i18n="chip.category">Kategori:</span> <span class="chip-value"><?php echo htmlspecialchars($allowed_categories[$selected_category]); ?></span></span>
                        <?php if ($search_query !== ''): ?>
                            <span class="badge badge-info"><span data-i18n="chip.search">Cari:</span> <span class="chip-value"><?php echo htmlspecialchars($search_query); ?></span></span>
                        <?php endif; ?>
                        <span class="badge badge-light"><span data-i18n="chip.page">Halaman:</span> <span class="chip-page-number"><?php echo (int)$current_page; ?></span></span>
                    </div>
            </div>

            <?php 

if (is_array($hasil) && isset($hasil['status']) && $hasil['status'] == 'ok' && isset($hasil['articles'])) {
    $articles = $hasil['articles'];
    if (empty($articles)) {
        echo '<div class="col-12">';
        echo '<div class="alert alert-warning" role="alert">';
        echo 'Tidak ada berita untuk kombinasi filter yang dipilih (' . htmlspecialchars($allowed_countries[$selected_country]) . ' / ' . htmlspecialchars($allowed_categories[$selected_category]) . '). Coba ubah negara atau kategori.';
        echo '</div>';
        echo '</div>';
    }
    foreach ($articles as $row) { 
?>

            <div class="col-md-4" style="margin-top: 10px; margin-bottom: 10px;">
                <div class="card shadow-sm h-100" style="width: 100%;">
                    <img src="<?php echo $row['urlToImage'] ? htmlspecialchars($row['urlToImage']) : 'https://via.placeholder.com/600x300?text=No+Image'; ?>" class="card-img-top"
                        height="180px" alt="Gambar Berita" onerror="this.src='https://via.placeholder.com/600x300?text=No+Image'">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge badge-info"><?php echo htmlspecialchars($row['source']['name'] ?? 'Unknown'); ?></span>
                            <small class="text-muted"><?php echo date('d M Y H:i', strtotime($row['publishedAt'] ?? 'now')); ?></small>
                        </div>
                        <h6 class="card-title" style="min-height: 44px; line-height: 1.2;">
                            <?php echo htmlspecialchars($row['title']); ?>
                        </h6>
                        <p class="card-text text-muted" style="min-height: 60px;">
                            <?php echo htmlspecialchars($row['description'] ?? ''); ?>
                        </p>
                        <div class="text-right">
                            <a href="<?php echo htmlspecialchars($row['url']); ?>" class="btn btn-sm btn-outline-primary" target="_blank" data-i18n="article.read">Baca Selengkapnya</a>
                        </div>
                    </div>
                </div>
            </div>

            <?php 
    } // Akhir foreach
    
} else {
    // Tampilkan pesan error jika API request gagal (API Key salah, kuota habis, dll.)
    echo '<div class="col-12">';
    echo '<div class="error-box">';
    echo '<h3>Error Mengambil Data API</h3>';
    
    if (isset($hasil['status']) && $hasil['status'] == 'error') {
        echo '<p><strong>Pesan API:</strong> ' . htmlspecialchars($hasil['message'] ?? 'Kesalahan tak teridentifikasi.') . '</p>';
        echo '<p>Pastikan API Key Anda valid, kuota harian belum habis, dan kombinasi filter negara/kategori tersedia.</p>';
    } else {
        echo '<p>Gagal mengkonversi JSON atau response API tidak valid. (Kemungkinan error di fungsi http_request_get)</p>';
    }
    
    echo '</div>';
    echo '</div>';
}
?>
            <?php endif; // end news ?>

            <?php if ($page === 'news'): ?>
            <!-- Pagination -->
            <?php 
                $pageSize = 30; 
                $maxPages = max(1, (int)ceil(($total_results ?: 0) / $pageSize));
                $prev = max(1, $current_page - 1);
                $next = min($maxPages, $current_page + 1);
                $baseQuery = http_build_query([
                    'page' => 'news',
                    'country' => $selected_country,
                    'category' => $selected_category,
                    'q' => $search_query
                ]);
            ?>
            <div class="col-12 my-3 d-flex justify-content-between align-items-center">
                <a class="btn btn-outline-secondary <?php echo $current_page<=1?'disabled':''; ?>" href="index.php?<?php echo $baseQuery; ?>&p=<?php echo (int)$prev; ?>">← <span data-i18n="pagination.prev">Sebelumnya</span></a>
                <div class="text-muted"><span data-i18n="pagination.total">Total:</span> <span class="total-results"><?php echo (int)$total_results; ?></span> • <span data-i18n="pagination.page">Halaman</span> <span class="current-page"><?php echo (int)$current_page; ?></span> <span data-i18n="pagination.of">dari</span> <span class="max-pages"><?php echo (int)$maxPages; ?></span></div>
                <a class="btn btn-outline-secondary <?php echo $current_page>=$maxPages?'disabled':''; ?>" href="index.php?<?php echo $baseQuery; ?>&p=<?php echo (int)$next; ?>"><span data-i18n="pagination.next">Berikutnya</span> →</a>
            </div>
            <?php endif; ?>

            <?php if ($page === 'about'): ?>
            <div class="col-12 mb-4">
                <div class="card shadow-sm p-4">
                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <h3 class="mb-2" data-i18n="about.title">Tentang RestClient News</h3>
                            <p class="about-muted mb-3" data-i18n="about.desc">RestClient News adalah aplikasi demo yang menunjukkan integrasi REST API menggunakan PHP (cURL) dan NewsAPI.org. Tujuannya: menyediakan antarmuka ringan, cepat, dan mudah dikustom untuk membaca berita dari berbagai negara serta topik.</p>
                            <p class="mb-2"><strong data-i18n="about.vision_label">Visi</strong>: <span data-i18n="about.vision">Menjadi jendela cepat untuk mengakses informasi terpercaya dan relevan lintas negara.</span></p>
                            <p class="mb-2"><strong data-i18n="about.mission_label">Misi</strong>: <span data-i18n="about.mission">Menyajikan berita dengan UI yang bersih, filter yang berguna, serta mode gelap untuk kenyamanan pembaca.</span></p>
                            <div class="mt-3">
                                <a class="btn btn-gradient me-2" href="index.php?page=news" data-i18n="about.cta_news">Jelajah Berita</a>
                                <a class="btn btn-outline-secondary" href="#contact" data-i18n="about.cta_contact">Kontak & Dukungan</a>
                            </div>
                        </div>
                        <div class="col-md-5 text-center d-none d-md-block">
                            <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?q=80&w=800&auto=format&fit=crop&ixlib=rb-4.0.3&s=8b3b5d9e7f7b2a9b4a6e8c3d2f1b0a1c" alt="Team" style="max-width: 100%; border-radius:12px;">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card shadow-sm p-4 about-card">
                    <h5 class="mb-3">Teknologi & Lisensi</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <ul>
                                <li><strong>Backend:</strong> PHP + cURL</li>
                                <li><strong>UI:</strong> Bootstrap + custom CSS</li>
                                <li><strong>Data:</strong> NewsAPI.org (API Key terpasang)</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <p class="small about-muted">Ini adalah proyek edukasi/demo. Pastikan menggunakan API Key Anda sendiri untuk produksi, perhatikan kuota serta aturan penggunaan NewsAPI.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 mb-4">
                <div class="card shadow-sm p-4 about-card">
                    <h5 class="mb-3">Tim & Kontak</h5>
                    <div class="row g-3">
                        <div class="col-sm-6 col-md-3">
                            <div class="team-card p-3 text-center">
                                <div class="avatar mb-2">AW</div>
                                <div class="fw-bold">Azka Wildan</div>
                                <div class="small text-muted">Pengembang</div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="team-card p-3 text-center">
                                <div class="avatar mb-2">UI</div>
                                <div class="fw-bold">UI/UX</div>
                                <div class="small text-muted">Desainer</div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="team-card p-3 text-center">
                                <div class="avatar mb-2">API</div>
                                <div class="fw-bold">API</div>
                                <div class="small text-muted">Integrasi</div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="team-card p-3 text-center">
                                <div class="avatar mb-2">QA</div>
                                <div class="fw-bold">QA</div>
                                <div class="small text-muted">Pengujian</div>
                            </div>
                        </div>
                    </div>
                    <div id="contact" class="mt-3 small about-muted">
                        <p>Butuh bantuan atau ingin kontribusi? Kunjungi repository atau hubungi pemilik proyek.</p>
                        <p><a href="#">Repository (placeholder)</a> • <a href="mailto:example@example.com">example@example.com</a></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="mt-5" style="border-top:1px solid var(--border); padding:24px 0; text-align:center; color:var(--muted);">
        <small>© <?php echo date('Y'); ?> RestClient News • Dibuat untuk demo belajar REST Client</small>
    </footer>

    <script src="js/popper.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        var btn = document.getElementById('themeToggle');
        var icon = document.getElementById('themeIcon');
        // Only guard the theme toggle; do not abort the script if it's missing
        if (btn && icon) {
            function setIcon() {
                var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                icon.textContent = isDark ? '☀️' : '🌙';
            }
            setIcon();
            btn.addEventListener('click', function() {
                var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                if (isDark) {
                    document.documentElement.removeAttribute('data-theme');
                    localStorage.setItem('theme', 'light');
                } else {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    localStorage.setItem('theme', 'dark');
                }
                setIcon();
            });
        }

        // Language toggles + simple client-side translation
        var btnEn = document.getElementById('langEn');
        var btnId = document.getElementById('langId');

        var TRANSLATIONS = {
            en: {
                'nav.home': 'Home',
                'nav.news': 'News',
                'nav.about': 'About',
                'hero.title': 'Read World News — Fast, Reliable, Relevant',
                'hero.sub': 'Keep track of major events and insights from trusted sources. Use country and topic filters for local and global context — all in a lightweight, readable interface.',
                'hero.cta_news': 'View News',
                'hero.cta_about': 'About the App',
                'feat.realtime': 'Realtime Update',
                'feat.realtime_desc': 'Live news from sources around the world, refreshed often.',
                'feat.multi': 'Multi-country',
                'feat.multi_desc': 'Quickly switch between countries like the US, Indonesia, Germany, Japan, UK.',
                'feat.dark': 'Dark Mode Ready',
                'feat.dark_desc': 'Read comfortably day or night with a modern dark theme.',
                'filter.country': 'Country',
                'filter.category': 'Category',
                'filter.search': 'Search',
                'filter.search_placeholder': 'Keywords (optional)',
                'filter.show': 'Show',
                'filter.reset': 'Reset',
                'chip.country': 'Country:',
                'chip.category': 'Category:',
                'chip.search': 'Search:',
                'chip.page': 'Page:',
                'pagination.prev': 'Previous',
                'pagination.next': 'Next',
                'pagination.total': 'Total:',
                'pagination.page': 'Page',
                'pagination.of': 'of',
                'about.title': 'About RestClient News',
                'about.desc': 'RestClient News is a demo app demonstrating REST API integration using PHP (cURL) and NewsAPI.org. It aims to provide a lightweight, fast and customizable interface for reading news across countries and topics.',
                'about.vision_label': 'Vision',
                'about.vision': 'To be a fast window to access trusted and relevant information across countries.',
                'about.mission_label': 'Mission',
                'about.mission': 'Present news with a clean UI, useful filters, and a dark mode for reader comfort.',
                'about.cta_news': 'Explore News',
                'about.cta_contact': 'Contact & Support',
                'theme.label': 'Dark',
                'article.read': 'Read More',
            },
            id: {
                'nav.home': 'Home',
                'nav.news': 'Berita',
                'nav.about': 'Tentang',
                'hero.title': 'Baca Berita Dunia — Cepat, Terpercaya, dan Relevan',
                'hero.sub': 'Pantau peristiwa penting dan insight dari sumber-sumber tepercaya. Gunakan filter negara atau topik untuk mencari konteks lokal dan global—semua dalam antarmuka ringan yang nyaman dibaca dan cepat diakses.',
                'hero.cta_news': 'Lihat Berita Sekarang',
                'hero.cta_about': 'Tentang Aplikasi',
                'feat.realtime': 'Realtime Update',
                'feat.realtime_desc': 'Berita terkini seluruh dunia langsung dari sumbernya, update setiap menit!',
                'feat.multi': 'Multi Negara',
                'feat.multi_desc': 'Cukup klik: Amerika, Indonesia, Jerman, Jepang, UK dll!',
                'feat.dark': 'Dark Mode Ready',
                'feat.dark_desc': 'Baca siang dan malam, mata lebih nyaman dan tetap modern.',
                'filter.country': 'Negara',
                'filter.category': 'Kategori',
                'filter.search': 'Cari',
                'filter.search_placeholder': 'Kata kunci (opsional)',
                'filter.show': 'Tampilkan',
                'filter.reset': 'Reset',
                'chip.country': 'Negara:',
                'chip.category': 'Kategori:',
                'chip.search': 'Cari:',
                'chip.page': 'Halaman:',
                'pagination.prev': 'Sebelumnya',
                'pagination.next': 'Berikutnya',
                'pagination.total': 'Total:',
                'pagination.page': 'Halaman',
                'pagination.of': 'dari',
                'about.title': 'Tentang RestClient News',
                'about.desc': 'RestClient News adalah aplikasi demo yang menunjukkan integrasi REST API menggunakan PHP (cURL) dan NewsAPI.org. Tujuannya: menyediakan antarmuka ringan, cepat, dan mudah dikustom untuk membaca berita dari berbagai negara serta topik.',
                'about.vision_label': 'Visi',
                'about.vision': 'Menjadi jendela cepat untuk mengakses informasi terpercaya dan relevan lintas negara.',
                'about.mission_label': 'Misi',
                'about.mission': 'Menyajikan berita dengan UI yang bersih, filter yang berguna, serta mode gelap untuk kenyamanan pembaca.',
                'about.cta_news': 'Jelajah Berita',
                'about.cta_contact': 'Kontak & Dukungan',
                'theme.label': 'Gelap',
                'article.read': 'Baca Selengkapnya',
            }
        };

        function applyTranslations(lang) {
            var dict = TRANSLATIONS[lang] || TRANSLATIONS['en'];
            // text nodes
            document.querySelectorAll('[data-i18n]').forEach(function(el){
                var key = el.getAttribute('data-i18n');
                if (dict[key]) el.textContent = dict[key];
            });
            // placeholders
            document.querySelectorAll('[data-i18n-placeholder]').forEach(function(el){
                var key = el.getAttribute('data-i18n-placeholder');
                if (dict[key]) el.setAttribute('placeholder', dict[key]);
            });
        }

        function setLang(lang) {
            try { document.documentElement.setAttribute('lang', lang); } catch(e) {}
            var prev = localStorage.getItem('siteLang') || null;
            localStorage.setItem('siteLang', lang);
            document.querySelectorAll('.lang-toggle').forEach(function(b){
                b.classList.toggle('active', b.dataset.lang === lang);
            });
            // Always apply translations to ensure UI updates even if same lang
            applyTranslations(lang);
            try { console.debug('[i18n] setLang:', {lang: lang, previous: prev}); } catch(e){}
            showLangToast(lang);
        }

        // delegated handler so clicks work even if buttons are re-rendered
        document.addEventListener('click', function(e){
            var target = e.target;
            var btn = target.closest ? target.closest('.lang-toggle') : null;
            if (btn && btn.dataset && btn.dataset.lang) {
                e.preventDefault();
                setLang(btn.dataset.lang);
            }
        });

        // Small transient toast to confirm language change visually
        function showLangToast(lang) {
            try {
                var labels = { en: 'English', id: 'Bahasa (ID)' };
                var existing = document.getElementById('i18n-toast');
                if (existing) existing.remove();
                var t = document.createElement('div');
                t.id = 'i18n-toast';
                t.textContent = labels[lang] || lang;
                t.style.position = 'fixed';
                t.style.top = '12px';
                t.style.right = '12px';
                t.style.zIndex = 99999;
                t.style.background = 'rgba(2,6,23,0.85)';
                t.style.color = '#fff';
                t.style.padding = '8px 12px';
                t.style.borderRadius = '999px';
                t.style.fontWeight = '700';
                t.style.boxShadow = '0 6px 18px rgba(0,0,0,0.3)';
                document.body.appendChild(t);
                setTimeout(function(){ try{ t.remove(); }catch(e){} }, 900);
            } catch (e) { /* ignore */ }
        }

        // initialize language from storage (default en)
        var storedLang = localStorage.getItem('siteLang') || 'en';
        setLang(storedLang);
        // keep older direct listeners (safe) — delegated handler covers re-renders too
        if (btnEn) btnEn.addEventListener('click', function(){ setLang('en'); });
        if (btnId) btnId.addEventListener('click', function(){ setLang('id'); });
    })();
    </script>
</body>

</html>