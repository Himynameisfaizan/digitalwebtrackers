<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$db = $conn ?? ($con ?? ($mysqli ?? null));

if (empty($_SESSION['dwt_blog_csrf'])) {
    $_SESSION['dwt_blog_csrf'] = bin2hex(random_bytes(16));
}

function dwt_bs_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

function dwt_bs_img_url($img, $base) {
    $img = trim((string)$img);
    if ($img === '') return $base . 'assets/img/blog/post_01.jpg';
    if (strpos($img, 'http') === 0) return $img;
    if (strpos($img, 'assets/') === 0) return $base . dwt_bs_encode_path($img);
    if (file_exists(__DIR__ . '/admin/assets/img/uploads/' . $img)) {
        return $base . 'admin/assets/img/uploads/' . dwt_bs_encode_path($img);
    }
    return $base . 'admin/assets/img/uploads/' . dwt_bs_encode_path($img);
}

function dwt_bs_initials($name) {
    $words = preg_split('/\s+/', trim($name));
    $init = '';
    foreach ($words as $w) {
        if ($w !== '') $init .= strtoupper(substr($w, 0, 1));
        if (strlen($init) >= 2) break;
    }
    return $init ?: 'DW';
}

// Sanitized Contact Info
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;
$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$wa_link       = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I read your article and would like to discuss my project.');

// 1. Resolve Blog Slug / ID from GET or Clean URL (/blog-details/<slug> or /blog-single/<slug>)
$slug   = trim((string)($_GET['slug'] ?? ($_GET['slug_url'] ?? '')));
$req_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($slug === '' && $req_id === 0) {
    $req_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (preg_match('#(?:blog-details|blog-single|blog)/([^/]+)$#i', $req_path, $m)) {
        if (stripos($m[1], '.php') === false) {
            $slug = urldecode($m[1]);
        }
    }
}
$slug = trim($slug, '/');

// 2. Fetch Current Blog Post + Tags + Recent Posts from `blogs` DB table
$post = null;
$recent_posts = [];
$post_tags = [];

if ($db instanceof mysqli) {
    if ($slug !== '') {
        $stmt = $db->prepare("SELECT * FROM blogs WHERE slug_url = ? AND status = 'published' LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $slug);
            $stmt->execute();
            $r = $stmt->get_result();
            if ($r && $r->num_rows > 0) $post = $r->fetch_assoc();
            $stmt->close();
        }
    } elseif ($req_id > 0) {
        $stmt = $db->prepare("SELECT * FROM blogs WHERE id = ? AND status = 'published' LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $req_id);
            $stmt->execute();
            $r = $stmt->get_result();
            if ($r && $r->num_rows > 0) $post = $r->fetch_assoc();
            $stmt->close();
        }
    }

    // If a specific blog slug/id was requested and not found -> serve Custom 404 page
    if ($post === null && ($slug !== '' || $req_id > 0)) {
        require __DIR__ . '/404.php';
        exit;
    }

    // Fallback to latest non-dummy published post (only if visited without any slug)
    if ($post === null) {
        $r = @$db->query("SELECT * FROM blogs WHERE status = 'published' ORDER BY created_at DESC, id DESC LIMIT 10");
        if ($r && $r->num_rows > 0) {
            while ($row = $r->fetch_assoc()) {
                if (stripos($row['title'], 'garden pipe') === false) {
                    $post = $row;
                    break;
                }
            }
        }
    }

    if ($post !== null) {
        $pid = (int)$post['id'];
        // Fetch Tags
        $ts = $db->prepare("SELECT tag FROM blog_tags WHERE blog_id = ?");
        if ($ts) {
            $ts->bind_param('i', $pid);
            $ts->execute();
            $tr = $ts->get_result();
            while ($tr && ($row = $tr->fetch_assoc())) $post_tags[] = trim($row['tag']);
            $ts->close();
        }
        // Fetch Related / Recent Posts
        $rs = $db->prepare("SELECT id, title, slug_url, image, author, created_at, content FROM blogs WHERE status = 'published' AND id != ? ORDER BY created_at DESC, id DESC LIMIT 4");
        if ($rs) {
            $rs->bind_param('i', $pid);
            $rs->execute();
            $rr = $rs->get_result();
            while ($rr && ($row = $rr->fetch_assoc())) {
                if (stripos($row['title'], 'garden pipe') === false) $recent_posts[] = $row;
            }
            $rs->close();
        }
    }
}

if ($post === null && ($slug !== '' || $req_id > 0)) {
    require __DIR__ . '/404.php';
    exit;
}

// Fallback post if DB still contains only old dummy rows
if ($post === null) {
    $post = [
        'id'         => 0,
        'title'      => 'How Local SEO Helps Delhi NCR Businesses Rank #1 on Google Maps',
        'slug_url'   => 'how-local-seo-helps-delhi-ncr-businesses-rank-on-google-maps',
        'image'      => 'assets/img/blog/post_01.jpg',
        'author'     => 'Digital Web Trackers Team',
        'created_at' => '2026-11-24 10:30:00',
        'content'    => '<h2>Why Local SEO Matters in Delhi NCR</h2><p>High-intent local searches drive the highest-converting phone calls and WhatsApp inquiries for businesses in Dwarka and Delhi NCR. Optimize your Google Business Profile, maintain clean service URLs, add JSON-LD schema, and gather consistent verified client reviews.</p><h2>Speed &amp; Mobile Conversion</h2><p>Fast mobile load times under 2 seconds paired with clear WhatsApp and consultation CTAs routinely double inquiry rates from organic search.</p>'
    ];
    $post_tags = ['Local SEO', 'Lead Generation'];
}

$post_id    = (int)$post['id'];
$post_title = trim($post['title']);
$post_slug  = trim($post['slug_url']);
$post_img   = dwt_bs_img_url($post['image'], $base);
$post_author= trim($post['author'] ?: 'Digital Web Trackers');
$post_date  = !empty($post['created_at']) ? date('d M, Y', strtotime($post['created_at'])) : date('d M, Y');
$read_mins  = max(1, (int)ceil(str_word_count(strip_tags($post['content'])) / 200)) . ' min read';
$meta_desc  = mb_strimwidth(preg_replace('/\s+/', ' ', trim(strip_tags($post['content']))), 0, 158, '...');
$post_url   = $base . 'blog/' . urlencode($post_slug);

// 3. Handle Dynamic Comment Submission -> saves into `comments` DB table
$cmt_status = '';
$cmt_msg    = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dwt_blog_comment'])) {
    $hp   = trim($_POST['website_hp'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';
    $cn   = trim($_POST['c_name'] ?? '');
    $ce   = trim($_POST['c_email'] ?? '');
    $ct   = trim($_POST['c_text'] ?? '');

    if ($hp !== '') {
        $cmt_status = 'success'; $cmt_msg = 'Thank you for your comment!';
    } elseif (!hash_equals($_SESSION['dwt_blog_csrf'], $csrf)) {
        $cmt_status = 'error'; $cmt_msg = 'Session expired. Please refresh and try again.';
    } elseif ($cn === '' || !filter_var($ce, FILTER_VALIDATE_EMAIL) || mb_strlen($ct) < 5) {
        $cmt_status = 'error'; $cmt_msg = 'Please enter your name, valid email, and a meaningful comment.';
    } elseif ($db instanceof mysqli && $post_id > 0) {
        $stmt = $db->prepare("INSERT INTO comments (post_id, author_name, author_email, comment_text, approved) VALUES (?, ?, ?, ?, 0)");
        if ($stmt) {
            $stmt->bind_param('isss', $post_id, $cn, $ce, $ct);
            if ($stmt->execute()) {
                $cmt_status = 'success';
                $cmt_msg    = 'Thank you, ' . htmlspecialchars($cn, ENT_QUOTES, 'UTF-8') . '! Your comment has been submitted and will appear once approved by our team.';
                $_SESSION['dwt_blog_csrf'] = bin2hex(random_bytes(16));
            } else {
                $cmt_status = 'error'; $cmt_msg = 'Could not save your comment right now.';
            }
            $stmt->close();
        }
    } else {
        $cmt_status = 'success'; $cmt_msg = 'Thank you! Your comment has been received for review.';
    }
}

// 4. Fetch Approved Dynamic Comments from `comments` DB table
$comments = [];
if ($db instanceof mysqli && $post_id > 0) {
    $cs = $db->prepare("SELECT author_name, comment_text, created_at FROM comments WHERE post_id = ? AND approved = 1 ORDER BY created_at DESC");
    if ($cs) {
        $cs->bind_param('i', $post_id);
        $cs->execute();
        $cr = $cs->get_result();
        while ($cr && ($row = $cr->fetch_assoc())) $comments[] = $row;
        $cs->close();
    }
}

// BlogPosting JSON-LD Schema
$blog_schema = json_encode([
    '@context'      => 'https://schema.org',
    '@type'         => 'BlogPosting',
    'headline'      => $post_title,
    'description'   => $meta_desc,
    'image'         => $post_img,
    'datePublished' => date('c', strtotime($post['created_at'] ?: 'now')),
    'author'        => ['@type' => 'Person', 'name' => $post_author],
    'publisher'     => ['@type' => 'Organization', 'name' => 'Digital Web Trackers', 'url' => $base],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $post_url]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title><?= htmlspecialchars($post_title, ENT_QUOTES, 'UTF-8') ?> | Blog - Digital Web Trackers</title>
    <meta name="description" content="<?= htmlspecialchars($meta_desc, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($post_title, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($meta_desc, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars($post_img, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="article">
    <link rel="canonical" href="<?= htmlspecialchars($post_url, ENT_QUOTES, 'UTF-8') ?>">
    <script type="application/ld+json"><?= $blog_schema ?></script>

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

        /* Reading Progress Bar */
        .dwt-read-progress {
            position: fixed; top: 0; left: 0; height: 4px; width: 0;
            background: var(--dwt-gradient); z-index: 99999; transition: width 0.1s linear;
        }

        .dwt-page { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; color: var(--dwt-text); background: var(--dwt-light-bg); overflow-x: hidden; }
        .dwt-page h1, .dwt-page h2, .dwt-page h3, .dwt-page h4 { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.025em; line-height: 1.25; }

        .dwt-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; padding: 12px 24px; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700; font-size: 14px; text-decoration: none !important; border: none; cursor: pointer; transition: var(--dwt-ease); }
        .dwt-btn-primary { background: var(--dwt-gradient); color: #FFFFFF !important; box-shadow: 0 12px 28px rgba(99, 56, 246, 0.34); }
        .dwt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(99, 56, 246, 0.5); }

        /* Hero */
        .dwt-post-hero {
            background: radial-gradient(circle at 16% 24%, rgba(99, 56, 246, 0.36), transparent 44%),
                        radial-gradient(circle at 86% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 84px 0 80px; color: #FFFFFF;
        }
        .dwt-breadcrumb-pill { display: inline-flex; align-items: center; flex-wrap: wrap; gap: 9px; padding: 7px 16px; border-radius: 999px; background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.14); font-size: 13px; color: #CBD5E1; margin-bottom: 18px; }
        .dwt-breadcrumb-pill a { color: #A5B4FC !important; text-decoration: none !important; font-weight: 600; }

        .dwt-post-meta-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 18px; margin-top: 22px; font-size: 13.5px; color: #CBD5E1; }
        .dwt-post-meta-bar i { color: #38BDF8; margin-right: 6px; }

        .dwt-post-wrap { padding: 60px 0 84px; }
        .dwt-article-card { background: #FFFFFF; border: 1px solid var(--dwt-border); border-radius: 26px; padding: 40px 42px; box-shadow: var(--dwt-shadow-sm); margin-bottom: 28px; }

        .dwt-cover-img { width: 100%; max-height: 440px; object-fit: cover; border-radius: 18px; margin-bottom: 30px; display: block; }

        /* Article Prose */
        .dwt-prose h2 { font-size: 1.55rem; font-weight: 800; color: var(--dwt-text); margin: 32px 0 12px; scroll-margin-top: 100px; }
        .dwt-prose h2:first-child { margin-top: 0; }
        .dwt-prose h3 { font-size: 1.22rem; font-weight: 700; margin: 24px 0 10px; }
        .dwt-prose p { font-size: 1.02rem; line-height: 1.85; color: #334155; margin-bottom: 16px; }
        .dwt-prose ul, .dwt-prose ol { margin: 14px 0 22px; padding-left: 22px; display: grid; gap: 9px; color: var(--dwt-text); font-size: 0.98rem; line-height: 1.75; }
        .dwt-prose li { list-style: disc; }
        .dwt-prose code { background: #EEF2FF; color: var(--dwt-primary); padding: 2px 7px; border-radius: 6px; font-size: 0.9em; }

        .dwt-tag-chip { display: inline-flex; padding: 5px 12px; border-radius: 999px; background: #EEF2FF; color: var(--dwt-primary) !important; font-size: 12px; font-weight: 700; text-decoration: none !important; transition: var(--dwt-ease); }
        .dwt-tag-chip:hover { background: var(--dwt-primary); color: #FFFFFF !important; }

        .dwt-share-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--dwt-border); }
        .dwt-share-btns { display: flex; gap: 8px; }
        .dwt-share-btn { width: 38px; height: 38px; border-radius: 10px; background: var(--dwt-light-bg); border: 1px solid var(--dwt-border); color: var(--dwt-text) !important; display: inline-flex; align-items: center; justify-content: center; text-decoration: none !important; cursor: pointer; transition: var(--dwt-ease); }
        .dwt-share-btn:hover { background: var(--dwt-primary); color: #FFFFFF !important; border-color: var(--dwt-primary); }

        /* Comments Section */
        .dwt-comment-item { display: flex; gap: 14px; padding: 18px; border-radius: 16px; background: var(--dwt-light-bg); border: 1px solid var(--dwt-border); margin-bottom: 14px; }
        .dwt-c-avatar { width: 44px; height: 44px; border-radius: 50%; background: var(--dwt-gradient); color: #FFFFFF; font-weight: 800; font-size: 14px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

        .dwt-input, .dwt-textarea { width: 100%; border-radius: 12px; border: 1.5px solid #E2E8F0; background: #F8FAFC; padding: 12px 15px; font-size: 14px; color: var(--dwt-text); outline: none; transition: var(--dwt-ease); }
        .dwt-input:focus, .dwt-textarea:focus { border-color: var(--dwt-primary); background: #FFFFFF; box-shadow: 0 0 0 4px rgba(99, 56, 246, 0.12); }

        .dwt-alert { padding: 14px 18px; border-radius: 12px; font-size: 14px; font-weight: 600; margin-bottom: 18px; }
        .dwt-alert.success { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .dwt-alert.error { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }

        /* Sidebar */
        .dwt-sticky-col { position: sticky; top: 96px; }
        .dwt-side-card { background: #FFFFFF; border: 1px solid var(--dwt-border); border-radius: 22px; padding: 26px 22px; box-shadow: var(--dwt-shadow-sm); margin-bottom: 24px; }
        .dwt-toc-list { list-style: none; padding: 0; margin: 14px 0 0; display: grid; gap: 6px; }
        .dwt-toc-list a { display: block; padding: 8px 12px; border-radius: 10px; font-size: 13.5px; font-weight: 600; color: var(--dwt-muted) !important; text-decoration: none !important; transition: var(--dwt-ease); }
        .dwt-toc-list a:hover, .dwt-toc-list a.active { background: #EEF2FF; color: var(--dwt-primary) !important; }

        .dwt-recent-item { display: flex; gap: 12px; align-items: center; text-decoration: none !important; padding: 8px 0; border-bottom: 1px solid var(--dwt-border); }
        .dwt-recent-item:last-child { border-bottom: none; padding-bottom: 0; }
        .dwt-recent-item img { width: 64px; height: 54px; border-radius: 10px; object-fit: cover; flex-shrink: 0; }

        @media (max-width: 991px) { .dwt-sticky-col { position: static; } }
        @media (max-width: 767px) { .dwt-article-card { padding: 24px 20px; } .dwt-cover-img { max-height: 240px; } }
    </style>
</head>

<body class="demo-four">

    <div class="dwt-read-progress" id="dwtReadBar"></div>

    <div class="progress-wrap style4">
        <svg class="progress-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
            <path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98" />
        </svg>
    </div>

    <div class="body_wrap">
        <?php include_once __DIR__ . '/includes/header.php'; ?>

        <main class="dwt-page">

            <!-- 1. ARTICLE HERO -->
            <section class="dwt-post-hero">
                <div class="container">
                    <div class="dwt-breadcrumb-pill">
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <a href="<?= $base ?>blog">Blog</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Article</span>
                    </div>

                    <h1 class="text-white mb-0" style="font-size:clamp(1.9rem,4vw,3.1rem);font-weight:800;max-width:920px;">
                        <?= htmlspecialchars($post_title, ENT_QUOTES, 'UTF-8') ?>
                    </h1>

                    <div class="dwt-post-meta-bar">
                        <span><i class="far fa-user"></i> <?= htmlspecialchars($post_author, ENT_QUOTES, 'UTF-8') ?></span>
                        <span><i class="far fa-calendar-alt"></i> <?= htmlspecialchars($post_date, ENT_QUOTES, 'UTF-8') ?></span>
                        <span><i class="far fa-clock"></i> <?= htmlspecialchars($read_mins, ENT_QUOTES, 'UTF-8') ?></span>
                        <span><i class="far fa-comments"></i> <?= count($comments) ?> Comment<?= count($comments) === 1 ? '' : 's' ?></span>
                    </div>
                </div>
            </section>

            <!-- 2. ARTICLE BODY + SIDEBAR -->
            <section class="dwt-post-wrap">
                <div class="container">
                    <div class="row g-4 align-items-start">
                        <!-- Main Column -->
                        <div class="col-lg-8">
                            <article class="dwt-article-card">
                                <img src="<?= htmlspecialchars($post_img, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($post_title, ENT_QUOTES, 'UTF-8') ?>"
                                     class="dwt-cover-img"
                                     onerror="this.onerror=null;this.src='<?= $base ?>assets/img/blog/post_01.jpg';">

                                <div class="dwt-prose" id="dwtArticleBody">
                                    <?= $post['content'] ?>
                                </div>

                                <!-- Tags & Social Share -->
                                <div class="dwt-share-row">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <strong style="font-size:13px;color:var(--dwt-muted);">Topics:</strong>
                                        <?php foreach ($post_tags as $tg): ?>
                                            <a href="<?= $base ?>blog?tag=<?= urlencode($tg) ?>" class="dwt-tag-chip"><?= htmlspecialchars($tg, ENT_QUOTES, 'UTF-8') ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="dwt-share-btns">
                                        <a href="https://wa.me/?text=<?= urlencode($post_title . ' ' . $post_url) ?>" target="_blank" rel="noopener" class="dwt-share-btn" title="Share on WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($post_url) ?>" target="_blank" rel="noopener" class="dwt-share-btn" title="Share on LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                        <a href="https://twitter.com/intent/tweet?text=<?= urlencode($post_title) ?>&url=<?= urlencode($post_url) ?>" target="_blank" rel="noopener" class="dwt-share-btn" title="Share on X"><i class="fab fa-twitter"></i></a>
                                        <button type="button" class="dwt-share-btn" id="dwtCopyPostUrl" title="Copy Link"><i class="fas fa-link"></i></button>
                                    </div>
                                </div>
                            </article>

                            <!-- Dynamic Comments Box (`comments` table) -->
                            <div id="comments" class="dwt-article-card mb-0">
                                <h3 class="mb-4" style="font-size:1.45rem;font-weight:800;">
                                    Discussion (<?= count($comments) ?>)
                                </h3>

                                <?php if (!empty($comments)): ?>
                                    <div class="mb-4">
                                        <?php foreach ($comments as $cm): ?>
                                            <div class="dwt-comment-item">
                                                <div class="dwt-c-avatar"><?= dwt_bs_initials($cm['author_name']) ?></div>
                                                <div>
                                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                        <strong style="font-size:14.5px;"><?= htmlspecialchars($cm['author_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <small style="color:var(--dwt-muted);font-size:12px;"><?= date('d M, Y', strtotime($cm['created_at'])) ?></small>
                                                    </div>
                                                    <p class="mb-0" style="font-size:0.93rem;color:#334155;line-height:1.65;">
                                                        <?= nl2br(htmlspecialchars($cm['comment_text'], ENT_QUOTES, 'UTF-8')) ?>
                                                    </p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p style="color:var(--dwt-muted);font-size:0.94rem;margin-bottom:24px;">Have a question or insight on this topic? Be the first to leave a comment below.</p>
                                <?php endif; ?>

                                <h4 class="mb-3" style="font-size:1.15rem;font-weight:800;">Leave a Comment</h4>

                                <?php if ($cmt_msg !== ''): ?>
                                    <div class="dwt-alert <?= $cmt_status ?>"><?= $cmt_msg ?></div>
                                <?php endif; ?>

                                <form action="#comments" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['dwt_blog_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div style="position:absolute;left:-9999px;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <input type="text" name="c_name" class="dwt-input" placeholder="Your Name *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="email" name="c_email" class="dwt-input" placeholder="Email Address (not published) *" required>
                                        </div>
                                        <div class="col-12">
                                            <textarea name="c_text" rows="4" class="dwt-textarea" placeholder="Write your comment or question..." required></textarea>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" name="dwt_blog_comment" class="dwt-btn dwt-btn-primary">
                                                Post Comment <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Sticky Sidebar -->
                        <aside class="col-lg-4">
                            <div class="dwt-sticky-col">
                                <!-- Auto Table of Contents -->
                                <div class="dwt-side-card" id="dwtTocBox" style="display:none;">
                                    <h4 style="font-size:1.05rem;font-weight:800;margin-bottom:2px;">In This Article</h4>
                                    <small style="color:var(--dwt-muted);font-size:12px;">Jump to any section</small>
                                    <ul class="dwt-toc-list" id="dwtAutoToc"></ul>
                                </div>

                                <!-- Recent Articles -->
                                <?php if (!empty($recent_posts)): ?>
                                    <div class="dwt-side-card">
                                        <h4 style="font-size:1.05rem;font-weight:800;margin-bottom:14px;">Recent Articles</h4>
                                        <?php foreach ($recent_posts as $rp):
                                            $rurl = $base . 'blog/' . urlencode($rp['slug_url']);
                                            $rimg = dwt_bs_img_url($rp['image'], $base);
                                        ?>
                                            <a href="<?= htmlspecialchars($rurl, ENT_QUOTES, 'UTF-8') ?>" class="dwt-recent-item">
                                                <img src="<?= htmlspecialchars($rimg, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($rp['title'], ENT_QUOTES, 'UTF-8') ?>" onerror="this.onerror=null;this.src='<?= $base ?>assets/img/blog/post_01.jpg';">
                                                <div>
                                                    <strong style="display:block;font-size:13.5px;color:var(--dwt-text);line-height:1.35;margin-bottom:3px;"><?= htmlspecialchars(mb_strimwidth($rp['title'], 0, 56, '...'), ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <small style="color:var(--dwt-muted);font-size:11.5px;"><?= date('d M, Y', strtotime($rp['created_at'])) ?></small>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Agency Consultation CTA -->
                                <div class="p-4 rounded-4 text-white" style="background:linear-gradient(155deg,#090B16 0%,#171B3E 100%);box-shadow:var(--dwt-shadow-lg);">
                                    <span style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#38BDF8;">Need Expert Execution?</span>
                                    <h3 class="text-white mt-1 mb-2" style="font-size:1.3rem;font-weight:800;">Let's Implement This For Your Brand</h3>
                                    <p style="color:#CBD5E1;font-size:0.88rem;line-height:1.65;margin-bottom:18px;">Talk directly with our Dwarka, New Delhi web &amp; SEO specialists — free 30-min call.</p>
                                    <div class="d-grid gap-2">
                                        <a href="<?= $base ?>contact" class="dwt-btn dwt-btn-primary">Book Free Call <i class="fas fa-arrow-right"></i></a>
                                        <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn" style="background:rgba(255,255,255,0.08);color:#fff !important;border:1px solid rgba(255,255,255,0.2);">
                                            <i class="fab fa-whatsapp" style="color:#4ADE80;"></i> WhatsApp <?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Top Reading Progress Bar
            const bar = document.getElementById('dwtReadBar');
            window.addEventListener('scroll', () => {
                if (!bar) return;
                const h = document.documentElement;
                const pct = (h.scrollTop / (h.scrollHeight - h.clientHeight)) * 100;
                bar.style.width = Math.min(100, Math.max(0, pct)) + '%';
            }, { passive: true });

            // 2. Auto Table of Contents from Article <h2> headings
            const body = document.getElementById('dwtArticleBody');
            const tocBox = document.getElementById('dwtTocBox');
            const tocList = document.getElementById('dwtAutoToc');
            if (body && tocBox && tocList) {
                const hs = body.querySelectorAll('h2');
                if (hs.length >= 2) {
                    tocBox.style.display = 'block';
                    hs.forEach((h, i) => {
                        if (!h.id) h.id = 'section-' + (i + 1);
                        const li = document.createElement('li');
                        const a = document.createElement('a');
                        a.href = '#' + h.id;
                        a.textContent = h.textContent.trim();
                        if (i === 0) a.classList.add('active');
                        li.appendChild(a);
                        tocList.appendChild(li);
                    });
                }
            }

            // 3. Copy Share URL Button
            const copyBtn = document.getElementById('dwtCopyPostUrl');
            if (copyBtn) {
                copyBtn.addEventListener('click', () => {
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(window.location.href).then(() => {
                            copyBtn.innerHTML = '<i class="fas fa-check"></i>';
                            setTimeout(() => { copyBtn.innerHTML = '<i class="fas fa-link"></i>'; }, 2000);
                        });
                    }
                });
            }
        });
    </script>
</body>

</html>
