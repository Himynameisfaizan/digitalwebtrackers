<?php
// Always send a true HTTP 404 Not Found status (prevents Google Soft-404 errors)
if (!headers_sent()) {
    http_response_code(404);
}

include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

if (!isset($contact) || !is_array($contact)) {
    $contact = get_contact();
}

// Base URL normalization
$dwt_404_base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$dwt_404_db = $conn ?? ($con ?? ($mysqli ?? null));

// Clean Contact Values
$dwt_404_phone_raw = preg_replace('/\D+/', '', trim($contact['phone'] ?? '8796155448'));
$dwt_404_phone_10  = substr($dwt_404_phone_raw, -10);
$dwt_404_phone_fmt = '+91 ' . $dwt_404_phone_10;

$dwt_404_wp_raw    = preg_replace('/\D+/', '', trim($contact['wp_number'] ?? $dwt_404_phone_10));
$dwt_404_wp_10     = substr($dwt_404_wp_raw, -10);
$dwt_404_wa_url    = 'https://wa.me/91' . $dwt_404_wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I landed on a broken link and need help finding a service.');

// Safely capture requested broken path for helpful display
$dwt_req_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$dwt_req_path = mb_strimwidth($dwt_req_path, 0, 90, '...');

// Fetch Top 6 Dynamic Services (reads `services` table first, falls back to `products`)
$dwt_404_services = [];
if ($dwt_404_db instanceof mysqli) {
    $chk = @$dwt_404_db->query("SHOW TABLES LIKE 'services'");
    if ($chk && $chk->num_rows > 0) {
        $sr = @$dwt_404_db->query("SELECT title AS name, slug_url AS slug, category, icon_class FROM services WHERE status = 1 ORDER BY is_featured DESC, display_order ASC, id ASC LIMIT 6");
        if ($sr && $sr->num_rows > 0) {
            while ($r = $sr->fetch_assoc()) {
                $dwt_404_services[] = $r;
            }
        }
    }
    if (empty($dwt_404_services)) {
        $pr = @$dwt_404_db->query("SELECT pro_name AS name, slug_url AS slug FROM products WHERE status = 1 ORDER BY trending DESC, id ASC LIMIT 6");
        if ($pr && $pr->num_rows > 0) {
            while ($r = $pr->fetch_assoc()) {
                $r['category']   = 'IT & Digital Service';
                $r['icon_class'] = 'fas fa-layer-group';
                $dwt_404_services[] = $r;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="robots" content="noindex, follow">

    <title>404 — Page Not Found | Digital Web Trackers</title>
    <meta name="description" content="The page you are looking for could not be found. Explore Digital Web Trackers services, portfolio, blog, or contact our Delhi NCR team.">

    <?php include __DIR__ . '/links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN 404 PAGE (SCOPED)
           ========================================================= */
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

        .dwt-404-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--dwt-text);
            background: var(--dwt-light-bg);
            overflow-x: hidden;
        }
        .dwt-404-page h1, .dwt-404-page h2, .dwt-404-page h3, .dwt-404-page h4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        .dwt-404-hero {
            background: radial-gradient(circle at 20% 25%, rgba(99, 56, 246, 0.38), transparent 44%),
                        radial-gradient(circle at 82% 72%, rgba(6, 182, 212, 0.26), transparent 44%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 96px 0 118px;
            color: #FFFFFF;
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        .dwt-404-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 46px 46px;
            mask-image: radial-gradient(circle at center, black 35%, transparent 85%);
            pointer-events: none;
        }

        .dwt-404-code {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(5.5rem, 15vw, 10.5rem);
            font-weight: 800;
            line-height: 0.95;
            letter-spacing: -0.05em;
            background: linear-gradient(135deg, #FFFFFF 15%, #A78BFA 55%, #38BDF8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 18px 40px rgba(99, 56, 246, 0.45));
            margin-bottom: 14px;
            animation: dwtFloat404 4.5s ease-in-out infinite;
            display: inline-block;
        }

        @keyframes dwtFloat404 {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-9px); }
        }

        .dwt-404-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 999px;
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(248, 113, 113, 0.35);
            color: #FCA5A5;
            font-size: 12.5px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .dwt-path-chip {
            display: inline-block;
            margin-top: 14px;
            padding: 6px 14px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #94A3B8;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12.5px;
            word-break: break-all;
        }

        .dwt-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px 26px;
            border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none !important;
            border: none;
            cursor: pointer;
            transition: var(--dwt-ease);
        }
        .dwt-btn-primary {
            background: var(--dwt-gradient);
            color: #FFFFFF !important;
            box-shadow: 0 12px 28px rgba(99, 56, 246, 0.36);
        }
        .dwt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(99, 56, 246, 0.52); }
        .dwt-btn-glass {
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(8px);
        }
        .dwt-btn-glass:hover { background: rgba(255, 255, 255, 0.16); transform: translateY(-2px); }

        /* Floating Quick Navigation Card */
        .dwt-404-nav-wrap {
            margin-top: -62px;
            position: relative;
            z-index: 10;
            padding-bottom: 84px;
        }

        .dwt-404-panel {
            background: #FFFFFF;
            border-radius: 26px;
            padding: 38px 36px;
            box-shadow: var(--dwt-shadow-lg);
            border: 1px solid var(--dwt-border);
            margin-bottom: 32px;
        }

        .dwt-quick-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 24px;
        }

        .dwt-quick-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 20px;
            border-radius: 16px;
            background: var(--dwt-light-bg);
            border: 1px solid var(--dwt-border);
            text-decoration: none !important;
            color: var(--dwt-text) !important;
            transition: var(--dwt-ease);
        }
        .dwt-quick-link:hover {
            background: #FFFFFF;
            border-color: rgba(99, 56, 246, 0.4);
            transform: translateY(-4px);
            box-shadow: var(--dwt-shadow-sm);
        }
        .dwt-ql-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(99, 56, 246, 0.12);
            color: var(--dwt-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
            transition: var(--dwt-ease);
        }
        .dwt-quick-link:hover .dwt-ql-icon {
            background: var(--dwt-gradient);
            color: #FFFFFF;
        }
        .dwt-quick-link strong { display: block; font-size: 15px; font-weight: 800; }
        .dwt-quick-link small { display: block; font-size: 12.5px; color: var(--dwt-muted); }

        /* Search Row */
        .dwt-404-search {
            max-width: 560px;
            margin: 26px auto 0;
            display: flex;
            gap: 10px;
            position: relative;
        }
        .dwt-404-search input {
            flex: 1;
            height: 52px;
            border-radius: 13px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.09);
            padding: 0 18px 0 44px;
            color: #FFFFFF;
            font-size: 14.5px;
            outline: none;
        }
        .dwt-404-search input::placeholder { color: #94A3B8; }
        .dwt-404-search i.s-ico {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #A5B4FC;
        }

        /* Dynamic Services Strip */
        .dwt-srv-chip-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            border-radius: 15px;
            background: var(--dwt-light-bg);
            border: 1px solid var(--dwt-border);
            text-decoration: none !important;
            color: var(--dwt-text) !important;
            transition: var(--dwt-ease);
            height: 100%;
        }
        .dwt-srv-chip-card:hover {
            background: #FFFFFF;
            border-color: rgba(99, 56, 246, 0.4);
            transform: translateY(-3px);
            box-shadow: var(--dwt-shadow-sm);
        }

        @media (max-width: 991px) {
            .dwt-quick-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 767px) {
            .dwt-404-hero { padding: 72px 0 96px; }
            .dwt-404-panel { padding: 26px 20px; }
            .dwt-quick-grid { grid-template-columns: 1fr; }
            .dwt-404-search { flex-direction: column; }
            .dwt-404-search i.s-ico { top: 26px; }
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

        <main class="dwt-404-page">

            <!-- 1. HERO -->
            <section class="dwt-404-hero">
                <div class="container position-relative">
                    <div>
                        <span class="dwt-404-pill">
                            <i class="fas fa-exclamation-triangle"></i> Error 404 &bull; Page Not Found
                        </span>
                    </div>
                    <div class="dwt-404-code">404</div>
                    <h1 class="text-white mb-3" style="font-size:clamp(1.75rem,3.6vw,2.75rem);font-weight:800;">
                        Oops! We Couldn't Find That Page
                    </h1>
                    <p class="mx-auto mb-2" style="color:#CBD5E1;max-width:600px;font-size:1.02rem;line-height:1.72;">
                        The link may have been moved, renamed, or mistyped. Use the buttons below or search our articles to get right back on track.
                    </p>
                    <div>
                        <span class="dwt-path-chip">Requested: <?= htmlspecialchars($dwt_req_path, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
                        <a href="<?= $dwt_404_base ?>" class="dwt-btn dwt-btn-primary">
                            <i class="fas fa-home"></i> Back to Homepage
                        </a>
                        <a href="<?= $dwt_404_base ?>services" class="dwt-btn dwt-btn-glass">
                            Explore Services <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="<?= htmlspecialchars($dwt_404_wa_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                            <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:17px;"></i> Need Help?
                        </a>
                    </div>

                    <form action="<?= $dwt_404_base ?>blog" method="get" class="dwt-404-search">
                        <i class="fas fa-search s-ico"></i>
                        <input type="text" name="q" placeholder="Search our blog &amp; guides (e.g. SEO, PHP, Redesign)...">
                        <button type="submit" class="dwt-btn dwt-btn-primary" style="height:52px;">Search</button>
                    </form>
                </div>
            </section>

            <!-- 2. QUICK NAVIGATION & DYNAMIC SERVICES -->
            <section class="dwt-404-nav-wrap">
                <div class="container">
                    <!-- Quick Destinations -->
                    <div class="dwt-404-panel">
                        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                            <div>
                                <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--dwt-primary);">Helpful Destinations</span>
                                <h2 class="mt-1 mb-0" style="font-size:1.6rem;font-weight:800;">Where Would You Like to Go?</h2>
                            </div>
                            <a href="tel:+91<?= htmlspecialchars($dwt_404_phone_10, ENT_QUOTES, 'UTF-8') ?>" style="font-weight:700;font-size:14px;color:var(--dwt-primary);text-decoration:none;">
                                <i class="fas fa-phone-alt me-1"></i> Call <?= htmlspecialchars($dwt_404_phone_fmt, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </div>

                        <div class="dwt-quick-grid">
                            <a href="<?= $dwt_404_base ?>" class="dwt-quick-link">
                                <span class="dwt-ql-icon"><i class="fas fa-home"></i></span>
                                <div><strong>Homepage</strong><small>Start from the beginning</small></div>
                            </a>
                            <a href="<?= $dwt_404_base ?>services" class="dwt-quick-link">
                                <span class="dwt-ql-icon"><i class="fas fa-layer-group"></i></span>
                                <div><strong>Our Services</strong><small>Web, SEO, Apps &amp; CRM</small></div>
                            </a>
                            <a href="<?= $dwt_404_base ?>portfolio" class="dwt-quick-link">
                                <span class="dwt-ql-icon"><i class="fas fa-briefcase"></i></span>
                                <div><strong>Our Portfolio</strong><small>See our delivered work</small></div>
                            </a>
                            <a href="<?= $dwt_404_base ?>about" class="dwt-quick-link">
                                <span class="dwt-ql-icon"><i class="fas fa-building"></i></span>
                                <div><strong>About Company</strong><small>12+ years in Delhi NCR</small></div>
                            </a>
                            <a href="<?= $dwt_404_base ?>blog" class="dwt-quick-link">
                                <span class="dwt-ql-icon"><i class="far fa-newspaper"></i></span>
                                <div><strong>Blog &amp; Insights</strong><small>SEO &amp; dev playbooks</small></div>
                            </a>
                            <a href="<?= $dwt_404_base ?>contact" class="dwt-quick-link">
                                <span class="dwt-ql-icon"><i class="fas fa-paper-plane"></i></span>
                                <div><strong>Contact Us</strong><small>Get a free quote in 2 hrs</small></div>
                            </a>
                        </div>
                    </div>

                    <!-- Popular Dynamic Services -->
                    <?php if (!empty($dwt_404_services)): ?>
                        <div class="dwt-404-panel mb-0">
                            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
                                <div>
                                    <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--dwt-primary);">Popular Solutions</span>
                                    <h3 class="mt-1 mb-0" style="font-size:1.45rem;font-weight:800;">Explore Our Top Services</h3>
                                </div>
                                <a href="<?= $dwt_404_base ?>services" style="font-weight:700;font-size:13.5px;color:var(--dwt-primary);text-decoration:none;">
                                    View All Services &rarr;
                                </a>
                            </div>

                            <div class="row g-3">
                                <?php foreach ($dwt_404_services as $s): ?>
                                    <div class="col-lg-4 col-md-6">
                                        <a href="<?= $dwt_404_base ?>service/<?= htmlspecialchars($s['slug'], ENT_QUOTES, 'UTF-8') ?>" class="dwt-srv-chip-card">
                                            <div class="d-flex align-items-center gap-3">
                                                <span style="width:38px;height:38px;border-radius:10px;background:rgba(99,56,246,0.12);color:var(--dwt-primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                                    <i class="<?= htmlspecialchars($s['icon_class'] ?: 'fas fa-layer-group', ENT_QUOTES, 'UTF-8') ?>"></i>
                                                </span>
                                                <div>
                                                    <strong style="display:block;font-size:14px;line-height:1.3;"><?= htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <small style="color:var(--dwt-muted);font-size:12px;"><?= htmlspecialchars($s['category'] ?: 'Digital Solution', ENT_QUOTES, 'UTF-8') ?></small>
                                                </div>
                                            </div>
                                            <i class="fas fa-arrow-right" style="color:var(--dwt-primary);font-size:12px;"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>
</body>

</html>
