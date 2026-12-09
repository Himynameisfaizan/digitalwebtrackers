<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$db = $conn ?? ($con ?? ($mysqli ?? null));

function dwt_blog_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

function dwt_blog_img_url($img, $base) {
    $img = trim((string)$img);
    if ($img === '') return $base . 'assets/img/blog/post_01.jpg';
    if (strpos($img, 'http') === 0) return $img;
    if (strpos($img, 'assets/') === 0) return $base . dwt_blog_encode_path($img);
    if (file_exists(__DIR__ . '/admin/assets/img/uploads/' . $img)) {
        return $base . 'admin/assets/img/uploads/' . dwt_blog_encode_path($img);
    }
    if (file_exists(__DIR__ . '/uploads/blogs/' . $img)) {
        return $base . 'uploads/blogs/' . dwt_blog_encode_path($img);
    }
    return $base . 'admin/assets/img/uploads/' . dwt_blog_encode_path($img);
}

function dwt_read_time($html) {
    $words = str_word_count(strip_tags((string)$html));
    return max(1, (int)ceil($words / 200)) . ' min read';
}

// Sanitized Contact Details
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$wa_link       = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I read your blog and would like a free consultation.');

// Query filters: ?q=search & ?tag=TagName & ?page=1
$search_q   = trim($_GET['q'] ?? '');
$active_tag = trim($_GET['tag'] ?? '');
$page_num   = max(1, (int)($_GET['page'] ?? 1));
$per_page   = 6;

// 1. Fetch All Published Blogs dynamically from `blogs` table + Tags from `blog_tags`
$all_blogs = [];
$tags_by_blog = [];
$tag_counts = [];

if ($db instanceof mysqli) {
    // Load tags map
    $bt_res = @$db->query("SELECT blog_id, tag FROM blog_tags ORDER BY id ASC");
    if ($bt_res && $bt_res->num_rows > 0) {
        while ($bt = $bt_res->fetch_assoc()) {
            $bid = (int)$bt['blog_id'];
            $tname = trim($bt['tag']);
            if ($tname !== '') {
                $tags_by_blog[$bid][] = $tname;
                $tag_counts[$tname] = ($tag_counts[$tname] ?? 0) + 1;
            }
        }
    }

    // Load published blogs
    $b_res = @$db->query("SELECT id, title, content, slug_url, image, author, created_at FROM blogs WHERE status = 'published' ORDER BY created_at DESC, id DESC");
    if ($b_res && $b_res->num_rows > 0) {
        while ($row = $b_res->fetch_assoc()) {
            // Skip legacy dummy garden-pipe posts until SQL cleanup is run
            if (stripos($row['title'], 'garden pipe') !== false) continue;
            $bid = (int)$row['id'];
            $row['tags'] = $tags_by_blog[$bid] ?? ['Digital Insights'];
            $all_blogs[] = $row;
        }
    }
}

// Fallback DWT blog articles if DB still has only old dummy rows
if (empty($all_blogs)) {
    $all_blogs = [
        [
            'id' => 1, 'title' => 'How Local SEO Helps Delhi NCR Businesses Rank #1 on Google Maps',
            'slug_url' => 'how-local-seo-helps-delhi-ncr-businesses-rank-on-google-maps',
            'image' => 'assets/img/blog/post_01.jpg', 'author' => 'Digital Web Trackers Team', 'created_at' => '2026-11-24',
            'content' => '<p>Actionable checklist to optimize your Google Business Profile, location pages, schema markup, and authentic reviews for Dwarka and Delhi NCR leads.</p>',
            'tags' => ['Local SEO', 'Lead Generation']
        ],
        [
            'id' => 2, 'title' => 'Custom PHP vs WordPress: Choosing the Right Stack for Your Business Website',
            'slug_url' => 'custom-php-vs-wordpress-choosing-right-stack-business-website',
            'image' => 'assets/img/blog/post_02.jpg', 'author' => 'Faizan — Lead Web Architect', 'created_at' => '2026-11-18',
            'content' => '<p>Compare speed, security, custom admin panels, and SEO control between Core PHP 8 + MySQL and WordPress for Indian businesses.</p>',
            'tags' => ['Web Development', 'PHP & MySQL']
        ],
        [
            'id' => 3, 'title' => 'High-ROI Google Ads Strategies for Indian Startups & Service Brands',
            'slug_url' => 'high-roi-google-ads-strategies-for-indian-startups',
            'image' => 'assets/img/blog/post_04.jpg', 'author' => 'DWT Performance Marketing Desk', 'created_at' => '2026-11-10',
            'content' => '<p>Stop burning ad spend on broad clicks—master exact buyer keywords, weekly negative lists, dedicated landing pages, and GA4 tracking.</p>',
            'tags' => ['Google Ads', 'Lead Generation']
        ]
    ];
    foreach ($all_blogs as $ab) {
        foreach ($ab['tags'] as $tn) $tag_counts[$tn] = ($tag_counts[$tn] ?? 0) + 1;
    }
}

// Apply Search & Tag Filters
$filtered_blogs = array_values(array_filter($all_blogs, function ($b) use ($search_q, $active_tag) {
    if ($active_tag !== '') {
        $matched_tag = false;
        foreach ($b['tags'] as $t) {
            if (strcasecmp($t, $active_tag) === 0) { $matched_tag = true; break; }
        }
        if (!$matched_tag) return false;
    }
    if ($search_q !== '') {
        $blob = strtolower($b['title'] . ' ' . strip_tags($b['content']) . ' ' . $b['author'] . ' ' . implode(' ', $b['tags']));
        if (strpos($blob, strtolower($search_q)) === false) return false;
    }
    return true;
}));

// Featured Post (first post on page 1 when unfiltered)
$featured_post = null;
$grid_posts    = $filtered_blogs;
if ($search_q === '' && $active_tag === '' && $page_num === 1 && count($filtered_blogs) > 1) {
    $featured_post = array_shift($grid_posts);
}

// Pagination
$total_grid  = count($grid_posts);
$total_pages = max(1, (int)ceil($total_grid / $per_page));
$page_num    = min($page_num, $total_pages);
$offset      = ($page_num - 1) * $per_page;
$paged_posts = array_slice($grid_posts, $offset, $per_page);

// Sidebar Quick Services (from `services` or `products`)
$side_services = [];
if ($db instanceof mysqli) {
    $chk_s = @$db->query("SHOW TABLES LIKE 'services'");
    if ($chk_s && $chk_s->num_rows > 0) {
        $sr = @$db->query("SELECT title AS name, slug_url AS slug FROM services WHERE status = 1 ORDER BY is_featured DESC, display_order ASC LIMIT 6");
        if ($sr) while ($r = $sr->fetch_assoc()) $side_services[] = $r;
    }
    if (empty($side_services)) {
        $pr = @$db->query("SELECT pro_name AS name, slug_url AS slug FROM products WHERE status = 1 ORDER BY trending DESC, id ASC LIMIT 6");
        if ($pr) while ($r = $pr->fetch_assoc()) $side_services[] = $r;
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Blog &amp; Digital Insights | Digital Web Trackers - Delhi NCR</title>
    <meta name="description" content="Practical playbooks on Local SEO, PHP & WordPress web development, e-commerce growth, and Google Ads ROI by Digital Web Trackers, Dwarka, New Delhi.">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'blog.php', ENT_QUOTES, 'UTF-8') ?>">

    <?php include __DIR__ . '/links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --dwt-primary: #6338F6;
            --dwt-secondary: #8B5CF6;
            --dwt-accent: #06B6D4;
            --dwt-dark: #090B16;
            --dwt-light-bg: #F6F7FC;
            --dwt-text: #0F172A;
            --dwt-muted: #526077;
            --dwt-border: rgba(15, 23, 42, 0.09);
            --dwt-gradient: linear-gradient(135deg, #6338F6 0%, #8B5CF6 55%, #06B6D4 100%);
            --dwt-shadow-sm: 0 10px 30px rgba(15, 23, 42, 0.06);
            --dwt-shadow-lg: 0 24px 60px rgba(15, 23, 42, 0.14);
            --dwt-ease: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .dwt-page { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; color: var(--dwt-text); background: var(--dwt-light-bg); overflow-x: hidden; }
        .dwt-page h1, .dwt-page h2, .dwt-page h3, .dwt-page h4 { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.025em; line-height: 1.24; }
        .dwt-grad-text { background: var(--dwt-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }

        .dwt-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; padding: 12px 24px; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700; font-size: 14px; text-decoration: none !important; border: none; cursor: pointer; transition: var(--dwt-ease); }
        .dwt-btn-primary { background: var(--dwt-gradient); color: #FFFFFF !important; box-shadow: 0 12px 28px rgba(99, 56, 246, 0.34); }
        .dwt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(99, 56, 246, 0.5); }

        .dwt-blog-hero {
            background: radial-gradient(circle at 16% 24%, rgba(99, 56, 246, 0.36), transparent 44%),
                        radial-gradient(circle at 86% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 88px 0 84px; color: #FFFFFF; position: relative; overflow: hidden;
        }
        .dwt-breadcrumb-pill { display: inline-flex; align-items: center; gap: 10px; padding: 7px 16px; border-radius: 999px; background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.14); font-size: 13px; color: #CBD5E1; margin-bottom: 18px; }
        .dwt-breadcrumb-pill a { color: #A5B4FC !important; text-decoration: none !important; font-weight: 600; }

        .dwt-search-form { max-width: 580px; margin: 26px auto 0; position: relative; display: flex; gap: 10px; }
        .dwt-search-form input { flex: 1; height: 54px; border-radius: 14px; border: 1px solid rgba(255, 255, 255, 0.2); background: rgba(255, 255, 255, 0.09); backdrop-filter: blur(10px); padding: 0 18px 0 46px; color: #FFFFFF; font-size: 14.5px; outline: none; }
        .dwt-search-form input::placeholder { color: #94A3B8; }
        .dwt-search-form i.s-ico { position: absolute; left: 17px; top: 50%; transform: translateY(-50%); color: #A5B4FC; }

        .dwt-blog-sec { padding: 64px 0 86px; }

        /* Featured Article Card */
        .dwt-featured-post {
            background: #FFFFFF; border: 1px solid var(--dwt-border); border-radius: 26px;
            overflow: hidden; box-shadow: var(--dwt-shadow-lg); margin-bottom: 42px;
        }
        .dwt-featured-img { height: 100%; min-height: 340px; overflow: hidden; }
        .dwt-featured-img img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.7s ease; }
        .dwt-featured-post:hover .dwt-featured-img img { transform: scale(1.05); }
        .dwt-featured-body { padding: 40px 38px; display: flex; flex-direction: column; justify-content: center; height: 100%; }

        .dwt-tag-chip {
            display: inline-flex; align-items: center; padding: 5px 12px; border-radius: 999px;
            background: #EEF2FF; color: var(--dwt-primary) !important; font-size: 11.5px; font-weight: 700;
            text-decoration: none !important; transition: var(--dwt-ease);
        }
        .dwt-tag-chip:hover, .dwt-tag-chip.active { background: var(--dwt-primary); color: #FFFFFF !important; }

        /* Blog Grid Cards */
        .dwt-blog-card {
            background: #FFFFFF; border: 1px solid var(--dwt-border); border-radius: 22px;
            overflow: hidden; box-shadow: var(--dwt-shadow-sm); height: 100%;
            display: flex; flex-direction: column; transition: var(--dwt-ease);
        }
        .dwt-blog-card:hover { transform: translateY(-7px); box-shadow: var(--dwt-shadow-lg); border-color: rgba(99, 56, 246, 0.38); }
        .dwt-blog-thumb { height: 210px; overflow: hidden; position: relative; background: #0F172A; }
        .dwt-blog-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.65s ease; }
        .dwt-blog-card:hover .dwt-blog-thumb img { transform: scale(1.07); }
        .dwt-read-pill { position: absolute; bottom: 12px; right: 12px; background: rgba(9, 11, 22, 0.82); color: #E2E8F0; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; }

        .dwt-blog-body { padding: 24px; flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .dwt-blog-meta { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12.5px; color: var(--dwt-muted); margin-bottom: 10px; }
        .dwt-blog-body h3 { font-size: 1.18rem; font-weight: 800; margin-bottom: 10px; }
        .dwt-blog-body h3 a { color: var(--dwt-text) !important; text-decoration: none !important; transition: color 0.2s ease; }
        .dwt-blog-body h3 a:hover { color: var(--dwt-primary) !important; }

        /* Sidebar */
        .dwt-side-card { background: #FFFFFF; border: 1px solid var(--dwt-border); border-radius: 22px; padding: 26px 24px; box-shadow: var(--dwt-shadow-sm); margin-bottom: 24px; }
        .dwt-side-cta { background: linear-gradient(155deg, #090B16 0%, #171B3E 100%); color: #FFFFFF; border-radius: 22px; padding: 30px 24px; box-shadow: var(--dwt-shadow-lg); }

        .dwt-pagination { display: flex; justify-content: center; gap: 8px; margin-top: 40px; }
        .dwt-page-link { width: 42px; height: 42px; border-radius: 12px; background: #FFFFFF; border: 1px solid var(--dwt-border); color: var(--dwt-text) !important; font-weight: 700; font-size: 14px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none !important; transition: var(--dwt-ease); }
        .dwt-page-link:hover, .dwt-page-link.active { background: var(--dwt-gradient); color: #FFFFFF !important; border-color: transparent; }

        @media (max-width: 767px) {
            .dwt-featured-body { padding: 26px 22px; }
            .dwt-featured-img { min-height: 230px; }
            .dwt-search-form { flex-direction: column; }
            .dwt-search-form i.s-ico { top: 27px; }
        }
    </style>
</head>

<body class="demo-four">

    <div class="progress-wrap style4">
        <svg class="progress-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
            <path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98" />
        </svg>
    </div>

    <div class="body_wrap">
        <?php include_once __DIR__ . '/includes/header.php'; ?>

        <main class="dwt-page">

            <!-- 1. HERO + SEARCH -->
            <section class="dwt-blog-hero text-center">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill">
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Blog &amp; Insights</span>
                    </div>
                    <h1 class="text-white mb-3" style="font-size:clamp(2.2rem,4.5vw,3.55rem);font-weight:800;">
                        Digital Growth <span class="dwt-grad-text">Blog &amp; Playbooks</span>
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:650px;font-size:1.04rem;line-height:1.75;">
                        Practical guides on SEO, high-converting web design, PHP/WordPress engineering, and Google Ads ROI written by our Delhi NCR team.
                    </p>

                    <form action="<?= $base ?>blog.php" method="get" class="dwt-search-form">
                        <i class="fas fa-search s-ico"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search articles (e.g. SEO, PHP, Google Ads, Redesign)...">
                        <button type="submit" class="dwt-btn dwt-btn-primary" style="height:54px;">Search</button>
                    </form>
                </div>
            </section>

            <!-- 2. FEATURED + DYNAMIC BLOG GRID + SIDEBAR -->
            <section class="dwt-blog-sec">
                <div class="container">

                    <?php if ($search_q !== '' || $active_tag !== ''): ?>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 p-3 rounded-4 bg-white border">
                            <div style="font-size:14px;">
                                Showing <strong><?= count($filtered_blogs) ?></strong> article(s)
                                <?php if ($search_q !== ''): ?> for "<strong><?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?></strong>"<?php endif; ?>
                                <?php if ($active_tag !== ''): ?> tagged <span class="dwt-tag-chip active ms-1"><?= htmlspecialchars($active_tag, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                            </div>
                            <a href="<?= $base ?>blog.php" style="font-size:13px;font-weight:700;color:var(--dwt-primary);text-decoration:none;">Clear Filter &times;</a>
                        </div>
                    <?php endif; ?>

                    <!-- Featured Article -->
                    <?php if ($featured_post !== null):
                        $f_url  = $base . 'blog-details.php?slug=' . urlencode($featured_post['slug_url']);
                        $f_img  = dwt_blog_img_url($featured_post['image'], $base);
                        $f_desc = mb_strimwidth(preg_replace('/\s+/', ' ', trim(strip_tags($featured_post['content']))), 0, 210, '...');
                    ?>
                        <article class="dwt-featured-post">
                            <div class="row g-0">
                                <div class="col-lg-6">
                                    <div class="dwt-featured-img">
                                        <a href="<?= htmlspecialchars($f_url, ENT_QUOTES, 'UTF-8') ?>">
                                            <img src="<?= htmlspecialchars($f_img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($featured_post['title'], ENT_QUOTES, 'UTF-8') ?>" onerror="this.onerror=null;this.src='<?= $base ?>assets/img/blog/post_01.jpg';">
                                        </a>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="dwt-featured-body">
                                        <div class="d-flex flex-wrap gap-2 mb-3">
                                            <span class="dwt-tag-chip active">Featured Guide</span>
                                            <?php foreach (array_slice($featured_post['tags'], 0, 2) as $ft): ?>
                                                <a href="<?= $base ?>blog.php?tag=<?= urlencode($ft) ?>" class="dwt-tag-chip"><?= htmlspecialchars($ft, ENT_QUOTES, 'UTF-8') ?></a>
                                            <?php endforeach; ?>
                                        </div>
                                        <h2 class="mb-3" style="font-size:clamp(1.5rem,2.6vw,2.05rem);font-weight:800;">
                                            <a href="<?= htmlspecialchars($f_url, ENT_QUOTES, 'UTF-8') ?>" style="color:var(--dwt-text);text-decoration:none;">
                                                <?= htmlspecialchars($featured_post['title'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </h2>
                                        <p style="color:var(--dwt-muted);font-size:0.96rem;line-height:1.75;margin-bottom:22px;"><?= htmlspecialchars($f_desc, ENT_QUOTES, 'UTF-8') ?></p>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                            <div style="font-size:13px;color:var(--dwt-muted);">
                                                <i class="far fa-user me-1"></i> <?= htmlspecialchars($featured_post['author'] ?: 'Digital Web Trackers', ENT_QUOTES, 'UTF-8') ?>
                                                &nbsp;&bull;&nbsp;
                                                <i class="far fa-calendar-alt me-1"></i> <?= date('d M, Y', strtotime($featured_post['created_at'])) ?>
                                                &nbsp;&bull;&nbsp; <?= dwt_read_time($featured_post['content']) ?>
                                            </div>
                                            <a href="<?= htmlspecialchars($f_url, ENT_QUOTES, 'UTF-8') ?>" class="dwt-btn dwt-btn-primary" style="padding:10px 20px;font-size:13.5px;">
                                                Read Guide <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endif; ?>

                    <div class="row g-4 align-items-start">
                        <!-- Main Articles Grid -->
                        <div class="col-lg-8">
                            <?php if (empty($paged_posts)): ?>
                                <div class="text-center p-5 rounded-4 bg-white border">
                                    <i class="far fa-newspaper mb-3" style="font-size:36px;color:#94A3B8;"></i>
                                    <h4 class="mb-2">No articles matched your search</h4>
                                    <p class="text-muted mb-3">Try clearing your filter to explore all published guides.</p>
                                    <a href="<?= $base ?>blog.php" class="dwt-btn dwt-btn-primary">Show All Articles</a>
                                </div>
                            <?php else: ?>
                                <div class="row g-4">
                                    <?php foreach ($paged_posts as $b):
                                        $b_url  = $base . 'blog-details.php?slug=' . urlencode($b['slug_url']);
                                        $b_img  = dwt_blog_img_url($b['image'], $base);
                                        $b_desc = mb_strimwidth(preg_replace('/\s+/', ' ', trim(strip_tags($b['content']))), 0, 118, '...');
                                    ?>
                                        <div class="col-md-6">
                                            <article class="dwt-blog-card">
                                                <div class="dwt-blog-thumb">
                                                    <a href="<?= htmlspecialchars($b_url, ENT_QUOTES, 'UTF-8') ?>">
                                                        <img src="<?= htmlspecialchars($b_img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($b['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= $base ?>assets/img/blog/post_01.jpg';">
                                                    </a>
                                                    <span class="dwt-read-pill"><i class="far fa-clock me-1"></i> <?= dwt_read_time($b['content']) ?></span>
                                                </div>
                                                <div class="dwt-blog-body">
                                                    <div>
                                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                                            <?php foreach (array_slice($b['tags'], 0, 2) as $bt): ?>
                                                                <a href="<?= $base ?>blog.php?tag=<?= urlencode($bt) ?>" class="dwt-tag-chip"><?= htmlspecialchars($bt, ENT_QUOTES, 'UTF-8') ?></a>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <div class="dwt-blog-meta">
                                                            <span><i class="far fa-user me-1"></i> <?= htmlspecialchars($b['author'] ?: 'Digital Web Trackers', ENT_QUOTES, 'UTF-8') ?></span>
                                                            <span><i class="far fa-calendar-alt me-1"></i> <?= date('d M, Y', strtotime($b['created_at'])) ?></span>
                                                        </div>
                                                        <h3><a href="<?= htmlspecialchars($b_url, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($b['title'], ENT_QUOTES, 'UTF-8') ?></a></h3>
                                                        <p style="font-size:0.9rem;color:var(--dwt-muted);line-height:1.65;margin-bottom:18px;"><?= htmlspecialchars($b_desc, ENT_QUOTES, 'UTF-8') ?></p>
                                                    </div>
                                                    <a href="<?= htmlspecialchars($b_url, ENT_QUOTES, 'UTF-8') ?>" style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:13.5px;color:var(--dwt-primary);text-decoration:none;">
                                                        Read Article <i class="fas fa-arrow-right ms-1"></i>
                                                    </a>
                                                </div>
                                            </article>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <?php if ($total_pages > 1): ?>
                                    <nav class="dwt-pagination" aria-label="Blog Pagination">
                                        <?php for ($p = 1; $p <= $total_pages; $p++):
                                            $qs = http_build_query(array_filter(['q' => $search_q, 'tag' => $active_tag, 'page' => $p]));
                                        ?>
                                            <a href="<?= $base ?>blog.php?<?= $qs ?>" class="dwt-page-link <?= $p === $page_num ? 'active' : '' ?>"><?= $p ?></a>
                                        <?php endfor; ?>
                                    </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Sidebar -->
                        <aside class="col-lg-4">
                            <!-- Dynamic Topics / Tags Cloud -->
                            <?php if (!empty($tag_counts)): ?>
                                <div class="dwt-side-card">
                                    <h4 style="font-size:1.1rem;font-weight:800;margin-bottom:14px;">Explore Topics</h4>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="<?= $base ?>blog.php" class="dwt-tag-chip <?= $active_tag === '' ? 'active' : '' ?>">All (<?= count($all_blogs) ?>)</a>
                                        <?php foreach ($tag_counts as $tname => $tcnt): ?>
                                            <a href="<?= $base ?>blog.php?tag=<?= urlencode($tname) ?>" class="dwt-tag-chip <?= strcasecmp($active_tag, $tname) === 0 ? 'active' : '' ?>">
                                                <?= htmlspecialchars($tname, ENT_QUOTES, 'UTF-8') ?> (<?= $tcnt ?>)
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Dynamic Services Box -->
                            <?php if (!empty($side_services)): ?>
                                <div class="dwt-side-card">
                                    <h4 style="font-size:1.1rem;font-weight:800;margin-bottom:14px;">Our Core Services</h4>
                                    <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px;">
                                        <?php foreach ($side_services as $ss): ?>
                                            <li>
                                                <a href="<?= $base ?>service-details/<?= htmlspecialchars($ss['slug'], ENT_QUOTES, 'UTF-8') ?>"
                                                   style="display:flex;align-items:center;justify-content:space-between;padding:10px 13px;border-radius:11px;background:var(--dwt-light-bg);color:var(--dwt-text);font-size:13.5px;font-weight:600;text-decoration:none;">
                                                    <span><?= htmlspecialchars($ss['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <i class="fas fa-arrow-right" style="font-size:11px;color:var(--dwt-primary);"></i>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <!-- Free Audit Trust CTA -->
                            <div class="dwt-side-cta">
                                <span style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#38BDF8;">Free SEO &amp; Website Audit</span>
                                <h3 class="text-white mt-1 mb-2" style="font-size:1.35rem;font-weight:800;">Want Us to Audit Your Website?</h3>
                                <p style="color:#CBD5E1;font-size:0.9rem;line-height:1.65;margin-bottom:20px;">Get a free 15-minute video &amp; checklist audit showing how to double your Google rankings and leads.</p>
                                <div class="d-grid gap-2">
                                    <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">Request Free Audit <i class="fas fa-arrow-right"></i></a>
                                    <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn" style="background:rgba(255,255,255,0.08);color:#fff !important;border:1px solid rgba(255,255,255,0.2);">
                                        <i class="fab fa-whatsapp" style="color:#4ADE80;"></i> Chat on WhatsApp
                                    </a>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>
</body>

</html>
