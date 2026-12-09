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

if (empty($_SESSION['dwt_pf_csrf'])) {
    $_SESSION['dwt_pf_csrf'] = bin2hex(random_bytes(16));
}

function dwt_pf_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

function dwt_pf_initials($name) {
    $words = preg_split('/\s+/', trim($name));
    $init = '';
    foreach ($words as $w) {
        if ($w !== '') $init .= strtoupper(substr($w, 0, 1));
        if (strlen($init) >= 2) break;
    }
    return $init ?: 'DW';
}

// Sanitized Dynamic Contact Info
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$wa_base       = 'https://wa.me/91' . $wp_10;
$wa_link       = $wa_base . '?text=' . urlencode('Hi Digital Web Trackers, I viewed your Portfolio and would like to build a website for my business.');

// 1. Dynamic Portfolio Loader:
//    Priority 1 -> `portfolios` table (created via create_portfolio_table.sql)
//    Priority 2 -> `gallery` table (if populated via existing admin panel)
//    Priority 3 -> Verified Digital Web Trackers showcase projects from live site
$projects = [];

if ($db instanceof mysqli) {
    $chk = @$db->query("SHOW TABLES LIKE 'portfolios'");
    if ($chk && $chk->num_rows > 0) {
        $res = @$db->query("SELECT * FROM portfolios WHERE status = 1 ORDER BY is_featured DESC, display_order ASC, id DESC");
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $img_raw = trim($row['image_path'] ?? '');
                $img_url = '';
                if ($img_raw !== '') {
                    if (strpos($img_raw, 'http') === 0) $img_url = $img_raw;
                    elseif (file_exists(__DIR__ . '/' . ltrim($img_raw, '/'))) $img_url = $base . dwt_pf_encode_path($img_raw);
                    elseif (file_exists(__DIR__ . '/admin/assets/img/uploads/' . ltrim($img_raw, '/'))) $img_url = $base . 'admin/assets/img/uploads/' . dwt_pf_encode_path($img_raw);
                    else $img_url = $base . dwt_pf_encode_path($img_raw);
                }
                $tech_arr = array_filter(array_map('trim', explode(',', $row['tech_stack'] ?? 'PHP, MySQL, SEO')));
                $projects[] = [
                    'title'    => trim($row['title']),
                    'category' => trim($row['category'] ?: 'E-commerce'),
                    'industry' => trim($row['industry'] ?: 'Business'),
                    'metric'   => trim($row['result_metric'] ?: 'SEO Optimized'),
                    'desc'     => trim($row['short_desc'] ?: 'Custom responsive website engineered by Digital Web Trackers.'),
                    'tech'     => $tech_arr,
                    'live_url' => trim($row['live_url'] ?? ''),
                    'img'      => $img_url,
                    'featured' => (int)($row['is_featured'] ?? 0)
                ];
            }
        }
    }

    // Fallback to `gallery` table if `portfolios` doesn't exist yet and `gallery` has rows
    if (empty($projects)) {
        $g_res = @$db->query("SELECT ID, image_name, image_path FROM gallery ORDER BY ID DESC");
        if ($g_res && $g_res->num_rows > 0) {
            while ($g = $g_res->fetch_assoc()) {
                $p = trim($g['image_path'] ?? '');
                $img_url = (strpos($p, 'http') === 0) ? $p : $base . dwt_pf_encode_path($p);
                $projects[] = [
                    'title'    => trim($g['image_name'] ?: 'Client Project'),
                    'category' => 'Web Design',
                    'industry' => 'Business',
                    'metric'   => 'Responsive UI',
                    'desc'     => 'Custom responsive web design and SEO architecture delivered by Digital Web Trackers.',
                    'tech'     => ['PHP', 'MySQL', 'Bootstrap', 'SEO'],
                    'live_url' => '',
                    'img'      => $img_url,
                    'featured' => 0
                ];
            }
        }
    }
}

// Helper to locate existing portfolio screenshots if present on server
function dwt_find_portfolio_img($candidates, $base) {
    foreach ($candidates as $rel) {
        if (file_exists(__DIR__ . '/' . ltrim($rel, '/'))) {
            return $base . dwt_pf_encode_path($rel);
        }
    }
    return '';
}

// Rich fallback containing the real DWT portfolio projects shown on the original site
if (empty($projects)) {
    $projects = [
        [
            'title'    => 'Herbal Herbs',
            'category' => 'E-commerce',
            'industry' => 'Ayurveda & Wellness',
            'metric'   => '+185% Online Orders',
            'desc'     => 'Clean Ayurvedic wellness storefront featuring category discovery, fast mobile checkout, and SEO-structured product pages.',
            'tech'     => ['PHP', 'MySQL', 'E-commerce', 'Technical SEO'],
            'live_url' => '',
            'img'      => dwt_find_portfolio_img(['assets/img/portfolio/herbal-herbs.jpg', 'assets/img/portfolio/herbal-herbs.png', 'assets/img/shop/shop1.jpg', 'assets/img/product/p1.jpg'], $base),
            'featured' => 1,
            'accent'   => 'linear-gradient(135deg,#059669,#10B981)'
        ],
        [
            'title'    => 'Eyezan',
            'category' => 'E-commerce',
            'industry' => 'Eyewear & Optical Retail',
            'metric'   => '2.4x Conversion Lift',
            'desc'     => 'High-converting optical & eyewear e-commerce portal with gender/style filters, combo offers, and Razorpay UPI checkout.',
            'tech'     => ['Custom PHP', 'Bootstrap 5', 'Razorpay', 'Mobile UX'],
            'live_url' => '',
            'img'      => dwt_find_portfolio_img(['assets/img/portfolio/eyezan.jpg', 'assets/img/portfolio/eyezan.png', 'assets/img/shop/shop2.jpg', 'assets/img/product/p2.jpg'], $base),
            'featured' => 1,
            'accent'   => 'linear-gradient(135deg,#0284C7,#38BDF8)'
        ],
        [
            'title'    => 'Beauty & Brains',
            'category' => 'E-commerce',
            'industry' => 'Dry Fruits & Gourmet Foods',
            'metric'   => 'Page-1 Local SEO',
            'desc'     => 'Premium dry fruits & natural nutrition e-commerce website designed for brand trust, bulk inquiries, and repeat orders.',
            'tech'     => ['PHP & MySQL', 'Admin Panel', 'WhatsApp CTA', 'SEO'],
            'live_url' => '',
            'img'      => dwt_find_portfolio_img(['assets/img/portfolio/beauty-brains.jpg', 'assets/img/portfolio/beauty-and-brains.jpg', 'assets/img/shop/shop3.jpg', 'assets/img/product/p3.jpg'], $base),
            'featured' => 1,
            'accent'   => 'linear-gradient(135deg,#D97706,#F59E0B)'
        ],
        [
            'title'    => 'Wood State',
            'category' => 'Corporate & B2B',
            'industry' => 'Furniture & Office Interiors',
            'metric'   => '+220% B2B Leads',
            'desc'     => 'Modern furniture showcase & catalog platform for bedroom sets, ergonomic office chairs, and corporate bulk quotations.',
            'tech'     => ['Dynamic Catalog', 'Clean URLs', 'Lead Forms', 'Schema'],
            'live_url' => '',
            'img'      => dwt_find_portfolio_img(['assets/img/portfolio/wood-state.jpg', 'assets/img/portfolio/wood-state.png', 'assets/img/shop/shop4.jpg', 'assets/img/product/p4.jpg'], $base),
            'featured' => 0,
            'accent'   => 'linear-gradient(135deg,#7C3AED,#6338F6)'
        ],
        [
            'title'    => 'Krishna Enterprises',
            'category' => 'E-commerce',
            'industry' => 'Apparel & Wholesale Garments',
            'metric'   => '95+ Mobile Speed',
            'desc'     => 'Fast apparel & wholesale garment portal with dynamic subcategory filtering, size guides, and quick inquiry workflows.',
            'tech'     => ['PHP', 'MySQL', 'Bootstrap', 'Speed Optimization'],
            'live_url' => '',
            'img'      => dwt_find_portfolio_img(['assets/img/portfolio/krishna-enterprises.jpg', 'assets/img/portfolio/krishna.jpg', 'assets/img/shop/shop5.jpg', 'assets/img/product/p5.jpg'], $base),
            'featured' => 0,
            'accent'   => 'linear-gradient(135deg,#DC2626,#F97316)'
        ],
        [
            'title'    => 'Herbal Life India',
            'category' => 'Healthcare & Wellness',
            'industry' => 'Nutraceuticals & Herbal Care',
            'metric'   => '3.1x Organic Traffic',
            'desc'     => 'Conversion-focused herbal wellness & product showcase website built with rich product detail modules and blog SEO.',
            'tech'     => ['Custom CMS', 'On-Page SEO', 'Blog Module', 'WhatsApp'],
            'live_url' => '',
            'img'      => dwt_find_portfolio_img(['assets/img/portfolio/herbal-life-india.jpg', 'assets/img/portfolio/herbal-life.jpg', 'assets/img/shop/shop6.jpg', 'assets/img/product/p6.jpg'], $base),
            'featured' => 0,
            'accent'   => 'linear-gradient(135deg,#16A34A,#06B6D4)'
        ]
    ];
}

// Build Dynamic Category Filter Counts
$cat_counts = [];
foreach ($projects as $p) {
    $c = $p['category'];
    $cat_counts[$c] = ($cat_counts[$c] ?? 0) + 1;
}

// Fetch Dynamic Testimonials
$pf_testimonials = [];
if ($db instanceof mysqli) {
    $t_res = @$db->query("SELECT client_name, client_title, client_company, client_photo, testimonial_text, rating FROM testimonials ORDER BY featured DESC, display_order ASC, id DESC LIMIT 8");
    if ($t_res && $t_res->num_rows > 0) {
        while ($row = $t_res->fetch_assoc()) {
            if (stripos($row['testimonial_text'], 'garden pipe') === false) {
                $pf_testimonials[] = $row;
            }
        }
    }
}
if (empty($pf_testimonials)) {
    $pf_testimonials = [
        ['client_name' => 'Harshit Verma', 'client_title' => 'Director', 'client_company' => 'Dwarka, Delhi', 'client_photo' => 'assets/img/avatar/user-3.jpg', 'testimonial_text' => 'Web design modern, fast aur mobile friendly hai. Exactly wahi deliver kiya jo discuss hua tha. Very satisfied!', 'rating' => 5],
        ['client_name' => 'Priya Verma', 'client_title' => 'CEO', 'client_company' => 'StyleHub Fashion Delhi', 'client_photo' => 'assets/img/about/tst2.jpg', 'testimonial_text' => 'Our e-commerce store redesign + Google Ads grew our sales by 350% in 6 months. Truly reliable team in Delhi.', 'rating' => 5],
        ['client_name' => 'Rohit Dubey', 'client_title' => 'Business Owner', 'client_company' => 'Delhi NCR', 'client_photo' => 'assets/img/avatar/user-1.jpg', 'testimonial_text' => 'Overall experience smooth raha. Web development, SEO aur marketing sab ek hi jagah mil gaya. Value for money.', 'rating' => 5],
        ['client_name' => 'Shalini Jangra', 'client_title' => 'Founder', 'client_company' => 'New Delhi', 'client_photo' => 'assets/img/avatar/user-2.jpg', 'testimonial_text' => 'Kaafi supportive team hai. Har stage pe update dete rahe — from planning to final delivery. Trustworthy service.', 'rating' => 5]
    ];
}

// Handle Inline "Build a Website Like This" Form -> saves to `inquiries` DB
$pf_feedback = '';
$pf_type     = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dwt_pf_quote'])) {
    $hp   = trim($_POST['hp_field'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';
    $n    = trim($_POST['p_name'] ?? '');
    $e    = trim($_POST['p_email'] ?? '');
    $ph   = substr(preg_replace('/\D+/', '', $_POST['p_phone'] ?? ''), -10);
    $ref  = trim($_POST['p_ref'] ?? 'Portfolio Inquiry');

    if ($hp !== '') {
        $pf_type = 'success';
        $pf_feedback = 'Thank you! We received your request.';
    } elseif (!hash_equals($_SESSION['dwt_pf_csrf'], $csrf)) {
        $pf_type = 'error';
        $pf_feedback = 'Session expired. Please refresh and submit again.';
    } elseif ($n === '' || !filter_var($e, FILTER_VALIDATE_EMAIL) || strlen($ph) < 10) {
        $pf_type = 'error';
        $pf_feedback = 'Please enter a valid name, email, and 10-digit phone number.';
    } elseif ($db instanceof mysqli) {
        $subj = mb_strimwidth('Portfolio Project Quote: ' . $ref, 0, 250, '');
        $msg  = "Requested similar project / consultation via Portfolio page.\nReference Project/Type: {$ref}";
        $stmt = $db->prepare("INSERT INTO inquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'new')");
        if ($stmt) {
            $stmt->bind_param('sssss', $n, $e, $ph, $subj, $msg);
            if ($stmt->execute()) {
                $pf_type = 'success';
                $pf_feedback = 'Thank you, ' . htmlspecialchars($n, ENT_QUOTES, 'UTF-8') . '! Our team will call you within 2 hours with live demos & pricing.';
                $_SESSION['dwt_pf_csrf'] = bin2hex(random_bytes(16));
            } else {
                $pf_type = 'error';
                $pf_feedback = 'Unable to submit right now. Please WhatsApp us directly.';
            }
            $stmt->close();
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

    <title>Our Portfolio | Digital Web Trackers - Websites, E-commerce &amp; SEO Case Studies</title>
    <meta name="description" content="Explore live websites, e-commerce portals, B2B catalogs, and digital growth case studies delivered by Digital Web Trackers in Dwarka, Delhi NCR & across India.">
    <meta property="og:title" content="Our Portfolio | Digital Web Trackers Delhi NCR">
    <meta property="og:description" content="500+ projects delivered across e-commerce, B2B manufacturing, healthcare, apparel & startups.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'portfolio/', ENT_QUOTES, 'UTF-8') ?>">

    <?php include __DIR__ . '/links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN DYNAMIC PORTFOLIO PAGE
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
            --dwt-border-dark: rgba(255, 255, 255, 0.11);
            --dwt-gradient: linear-gradient(135deg, #6338F6 0%, #8B5CF6 55%, #06B6D4 100%);
            --dwt-shadow-sm: 0 10px 30px rgba(15, 23, 42, 0.06);
            --dwt-shadow-lg: 0 24px 60px rgba(15, 23, 42, 0.14);
            --dwt-ease: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .dwt-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--dwt-text);
            background: #FFFFFF;
            overflow-x: hidden;
        }
        .dwt-page h1, .dwt-page h2, .dwt-page h3, .dwt-page h4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
            line-height: 1.22;
        }

        .dwt-sec { padding: 86px 0; position: relative; }
        .dwt-sec-soft { background: var(--dwt-light-bg); }
        .dwt-sec-dark { background: var(--dwt-dark); color: #FFFFFF; }

        .dwt-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            background: rgba(99, 56, 246, 0.1);
            color: var(--dwt-primary);
            margin-bottom: 14px;
        }
        .dwt-sec-dark .dwt-eyebrow {
            background: rgba(139, 92, 246, 0.18);
            color: #C4B5FD;
            border: 1px solid rgba(139, 92, 246, 0.32);
        }
        .dwt-eyebrow-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--dwt-accent);
            box-shadow: 0 0 10px var(--dwt-accent);
        }

        .dwt-heading {
            font-size: clamp(1.95rem, 3.5vw, 2.85rem);
            font-weight: 800;
            margin-bottom: 14px;
        }
        .dwt-sec-dark .dwt-heading { color: #FFFFFF; }

        .dwt-grad-text {
            background: var(--dwt-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
            box-shadow: 0 12px 28px rgba(99, 56, 246, 0.34);
        }
        .dwt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(99, 56, 246, 0.5); }
        .dwt-btn-glass {
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.22);
        }
        .dwt-btn-glass:hover { background: rgba(255, 255, 255, 0.16); transform: translateY(-2px); }

        /* Scroll Reveal */
        [data-reveal] {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1), transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        }
        [data-reveal].is-visible { opacity: 1; transform: translate(0, 0); }

        /* 1. HERO */
        .dwt-pf-hero {
            background: radial-gradient(circle at 16% 24%, rgba(99, 56, 246, 0.36), transparent 44%),
                        radial-gradient(circle at 86% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 90px 0 112px;
            color: #FFFFFF;
            position: relative;
            overflow: hidden;
        }
        .dwt-pf-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 46px 46px;
            mask-image: radial-gradient(circle at center, black 35%, transparent 85%);
            pointer-events: none;
        }
        .dwt-breadcrumb-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 7px 16px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.14);
            font-size: 13px;
            color: #CBD5E1;
            margin-bottom: 18px;
        }
        .dwt-breadcrumb-pill a { color: #A5B4FC !important; text-decoration: none !important; font-weight: 600; }

        /* Floating Metrics Strip */
        .dwt-metrics-wrap {
            margin-top: -54px;
            position: relative;
            z-index: 10;
        }
        .dwt-metrics-bar {
            background: #FFFFFF;
            border-radius: 22px;
            padding: 26px 30px;
            box-shadow: 0 22px 60px rgba(15, 23, 42, 0.12);
            border: 1px solid rgba(99, 56, 246, 0.14);
        }
        .dwt-m-stat { text-align: center; }
        .dwt-m-stat strong {
            display: block;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.9rem;
            font-weight: 800;
            color: var(--dwt-text);
            line-height: 1.1;
        }
        .dwt-m-stat span { font-size: 13px; color: var(--dwt-muted); font-weight: 600; }

        /* 2. FILTER TOOLBAR */
        .dwt-pf-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 34px;
        }
        .dwt-filter-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .dwt-filter-btn {
            border: 1.5px solid var(--dwt-border);
            background: #FFFFFF;
            color: var(--dwt-muted);
            padding: 9px 18px;
            border-radius: 999px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--dwt-ease);
        }
        .dwt-filter-btn:hover,
        .dwt-filter-btn.active {
            background: var(--dwt-primary);
            color: #FFFFFF;
            border-color: var(--dwt-primary);
            box-shadow: 0 8px 20px rgba(99, 56, 246, 0.25);
        }

        .dwt-pf-search-box {
            position: relative;
            min-width: 260px;
        }
        .dwt-pf-search-box input {
            width: 100%;
            height: 44px;
            border-radius: 12px;
            border: 1.5px solid #E2E8F0;
            background: #FFFFFF;
            padding: 0 16px 0 40px;
            font-size: 13.5px;
            outline: none;
            transition: var(--dwt-ease);
        }
        .dwt-pf-search-box input:focus { border-color: var(--dwt-primary); box-shadow: 0 0 0 3px rgba(99, 56, 246, 0.12); }
        .dwt-pf-search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
            font-size: 14px;
        }

        /* 3. BROWSER-MOCKUP PORTFOLIO CARDS */
        .dwt-pf-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: var(--dwt-shadow-sm);
            transition: var(--dwt-ease);
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .dwt-pf-card:hover {
            transform: translateY(-8px);
            border-color: rgba(99, 56, 246, 0.42);
            box-shadow: var(--dwt-shadow-lg);
        }

        /* Browser Top Chrome */
        .dwt-browser-bar {
            background: #0F1328;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .dwt-browser-dots { display: flex; gap: 6px; }
        .dwt-browser-dots span {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: block;
        }
        .dwt-browser-url {
            font-size: 11px;
            color: #94A3B8;
            background: rgba(255, 255, 255, 0.07);
            padding: 3px 12px;
            border-radius: 999px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 210px;
        }

        .dwt-pf-preview {
            position: relative;
            height: 245px;
            overflow: hidden;
            background: #11152B;
            cursor: pointer;
        }
        .dwt-pf-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: top center;
            display: block;
            transition: transform 0.7s ease;
        }
        .dwt-pf-card:hover .dwt-pf-preview img { transform: scale(1.06); }

        /* Clean Brand Mockup Fallback when image isn't uploaded yet */
        .dwt-pf-fallback {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 26px;
            text-align: center;
            color: #FFFFFF;
            position: relative;
        }
        .dwt-pf-fallback::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255,255,255,0.18) 1px, transparent 1px);
            background-size: 18px 18px;
            opacity: 0.35;
        }
        .dwt-pf-fallback-badge {
            position: relative;
            width: 64px;
            height: 64px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.32);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.45rem;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .dwt-pf-metric {
            position: absolute;
            bottom: 12px;
            left: 12px;
            background: rgba(9, 11, 22, 0.86);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(74, 222, 128, 0.4);
            color: #86EFAC;
            font-size: 11.5px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
            z-index: 2;
        }

        .dwt-pf-hover-overlay {
            position: absolute;
            inset: 0;
            background: rgba(9, 11, 22, 0.62);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 3;
        }
        .dwt-pf-card:hover .dwt-pf-hover-overlay { opacity: 1; }

        .dwt-pf-body {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .dwt-pf-cat {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--dwt-primary);
            display: block;
            margin-bottom: 6px;
        }
        .dwt-pf-body h3 { font-size: 1.28rem; font-weight: 800; margin-bottom: 8px; }
        .dwt-pf-body p { font-size: 0.91rem; color: var(--dwt-muted); line-height: 1.62; margin-bottom: 16px; }

        .dwt-tech-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 18px;
        }
        .dwt-tech-tags span {
            font-size: 11.5px;
            font-weight: 600;
            color: var(--dwt-muted);
            background: var(--dwt-light-bg);
            border: 1px solid var(--dwt-border);
            padding: 4px 10px;
            border-radius: 8px;
        }

        .dwt-pf-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-top: 14px;
            border-top: 1px solid var(--dwt-border);
        }

        /* 4. TRUST SECTION: PROVEN CLIENT IMPACT (BEFORE vs AFTER) */
        .dwt-impact-card {
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid var(--dwt-border-dark);
            border-radius: 22px;
            padding: 28px 24px;
            height: 100%;
            transition: var(--dwt-ease);
        }
        .dwt-impact-card:hover {
            background: rgba(99, 56, 246, 0.14);
            border-color: rgba(139, 92, 246, 0.5);
            transform: translateY(-5px);
        }
        .dwt-impact-num {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 2.3rem;
            font-weight: 800;
            background: var(--dwt-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 8px;
        }

        /* 5. CLIENT LOGOS MARQUEE */
        .dwt-marquee {
            overflow: hidden;
            position: relative;
            padding: 10px 0;
            mask-image: linear-gradient(90deg, transparent, black 10%, black 90%, transparent);
        }
        .dwt-marquee-track {
            display: flex;
            gap: 20px;
            width: max-content;
            animation: dwtPfMarquee 26s linear infinite;
        }
        .dwt-marquee:hover .dwt-marquee-track { animation-play-state: paused; }
        @keyframes dwtPfMarquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
        .dwt-partner-box {
            width: 175px;
            height: 86px;
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 18px;
            flex-shrink: 0;
        }
        .dwt-partner-box img { max-width: 100%; max-height: 54px; object-fit: contain; filter: grayscale(100%); opacity: 0.78; transition: var(--dwt-ease); }
        .dwt-partner-box:hover img { filter: grayscale(0%); opacity: 1; }

        /* 6. TESTIMONIALS SWIPER (OVERFLOW LOCKED) */
        .dwt-pf-tst-swiper {
            overflow: hidden !important;
            position: relative;
            width: 100%;
            padding: 8px 4px 16px;
        }
        .dwt-pf-tst-swiper .swiper-wrapper { display: flex; box-sizing: content-box; }
        .dwt-pf-tst-swiper .swiper-slide { height: auto; box-sizing: border-box; }

        .dwt-review-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 22px;
            padding: 28px;
            box-shadow: var(--dwt-shadow-sm);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .dwt-tst-avatar {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            font-weight: 800;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .dwt-tst-avatar img { width: 100%; height: 100%; object-fit: cover; }

        /* 7. INLINE PROJECT QUOTE BANNER */
        .dwt-quote-banner {
            background: radial-gradient(circle at 82% 20%, rgba(6, 182, 212, 0.28), transparent 46%),
                        radial-gradient(circle at 18% 80%, rgba(139, 92, 246, 0.34), transparent 46%),
                        linear-gradient(135deg, #0D1024 0%, #1B154A 100%);
            border-radius: 28px;
            padding: 48px 42px;
            color: #FFFFFF;
            box-shadow: var(--dwt-shadow-lg);
        }
        .dwt-q-input {
            width: 100%;
            height: 50px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.09);
            padding: 0 16px;
            color: #FFFFFF;
            font-size: 14px;
            outline: none;
        }
        .dwt-q-input::placeholder { color: #CBD5E1; }
        .dwt-q-input:focus { border-color: #38BDF8; background: rgba(255, 255, 255, 0.14); }

        /* Lightbox Preview Modal */
        .dwt-lightbox {
            position: fixed;
            inset: 0;
            background: rgba(7, 9, 20, 0.9);
            backdrop-filter: blur(8px);
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .dwt-lightbox.open { display: flex; }
        .dwt-lightbox-inner {
            max-width: min(920px, 94vw);
            text-align: center;
        }
        .dwt-lightbox img {
            max-width: 100%;
            max-height: 80vh;
            border-radius: 16px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.6);
        }
        .dwt-lightbox-close {
            position: absolute;
            top: 22px;
            right: 26px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.15);
            color: #FFFFFF;
            border: none;
            font-size: 22px;
            cursor: pointer;
        }

        @media (max-width: 767px) {
            .dwt-sec { padding: 62px 0; }
            .dwt-pf-hero { padding: 70px 0 92px; }
            .dwt-quote-banner { padding: 32px 22px; }
            .dwt-pf-search-box { width: 100%; }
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

            <!-- 1. HERO -->
            <section class="dwt-pf-hero text-center">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill" data-reveal>
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Our Portfolio</span>
                    </div>
                    <h1 class="text-white mb-3" style="font-size:clamp(2.25rem,4.6vw,3.7rem);font-weight:800;" data-reveal>
                        Work That Builds Brands &amp; <span class="dwt-grad-text">Drives Revenue</span>
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:670px;font-size:1.05rem;line-height:1.75;" data-reveal>
                        Explore real e-commerce stores, B2B websites, and custom digital platforms designed and engineered by our Delhi NCR team.
                    </p>
                </div>
            </section>

            <!-- 2. FLOATING PROOF METRICS BAR -->
            <section class="dwt-metrics-wrap">
                <div class="container">
                    <div class="dwt-metrics-bar" data-reveal>
                        <div class="row g-3">
                            <div class="col-lg-3 col-6">
                                <div class="dwt-m-stat">
                                    <strong>500+</strong>
                                    <span>Projects Delivered</span>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="dwt-m-stat">
                                    <strong>300+</strong>
                                    <span>Happy Indian Brands</span>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="dwt-m-stat">
                                    <strong>98%</strong>
                                    <span>Client Retention Rate</span>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="dwt-m-stat">
                                    <strong>4.9/5</strong>
                                    <span>Average Client Rating</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. DYNAMIC PORTFOLIO SHOWCASE GRID -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="dwt-pf-toolbar" data-reveal>
                        <div class="dwt-filter-pills">
                            <button type="button" class="dwt-filter-btn active" data-filter="all">
                                All Work (<?= count($projects) ?>)
                            </button>
                            <?php foreach ($cat_counts as $cname => $cnt): ?>
                                <button type="button" class="dwt-filter-btn" data-filter="<?= htmlspecialchars(strtolower($cname), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?> (<?= $cnt ?>)
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div class="dwt-pf-search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="dwtPfSearch" placeholder="Search project or industry...">
                        </div>
                    </div>

                    <div class="row g-4" id="dwtPfGrid">
                        <?php foreach ($projects as $p):
                            $cat_key = strtolower($p['category']);
                            $search_blob = strtolower($p['title'] . ' ' . $p['category'] . ' ' . $p['industry'] . ' ' . $p['desc'] . ' ' . implode(' ', $p['tech']));
                            $accent = $p['accent'] ?? 'linear-gradient(135deg,#6338F6,#06B6D4)';
                            $slug_url_display = strtolower(preg_replace('/[^a-z0-9]+/i', '', $p['title'])) . '.in';
                        ?>
                            <div class="col-lg-4 col-md-6 dwt-pf-col"
                                 data-cat="<?= htmlspecialchars($cat_key, ENT_QUOTES, 'UTF-8') ?>"
                                 data-search="<?= htmlspecialchars($search_blob, ENT_QUOTES, 'UTF-8') ?>"
                                 data-reveal>
                                <article class="dwt-pf-card">
                                    <!-- Browser Chrome -->
                                    <div class="dwt-browser-bar">
                                        <div class="dwt-browser-dots">
                                            <span style="background:#EF4444;"></span>
                                            <span style="background:#F59E0B;"></span>
                                            <span style="background:#22C55E;"></span>
                                        </div>
                                        <span class="dwt-browser-url"><?= htmlspecialchars($p['live_url'] ? parse_url($p['live_url'], PHP_URL_HOST) : $slug_url_display, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>

                                    <!-- Visual Preview -->
                                    <div class="dwt-pf-preview"
                                         <?php if (!empty($p['img'])): ?>
                                         onclick="dwtPfLightbox('<?= htmlspecialchars($p['img'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?>')"
                                         <?php endif; ?>>
                                        <?php if (!empty($p['img'])): ?>
                                            <img src="<?= htmlspecialchars($p['img'], ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="<?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?> Website by Digital Web Trackers"
                                                 loading="lazy">
                                            <div class="dwt-pf-hover-overlay">
                                                <span class="dwt-btn dwt-btn-primary" style="padding:9px 18px;font-size:13px;">
                                                    <i class="fas fa-expand-alt"></i> Preview
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <div class="dwt-pf-fallback" style="background:<?= $accent ?>;">
                                                <div class="dwt-pf-fallback-badge"><?= dwt_pf_initials($p['title']) ?></div>
                                                <strong style="position:relative;font-size:1.2rem;"><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <small style="position:relative;opacity:0.9;font-size:12.5px;"><?= htmlspecialchars($p['industry'], ENT_QUOTES, 'UTF-8') ?></small>
                                            </div>
                                        <?php endif; ?>

                                        <span class="dwt-pf-metric">
                                            <i class="fas fa-chart-line me-1"></i> <?= htmlspecialchars($p['metric'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>

                                    <!-- Details -->
                                    <div class="dwt-pf-body">
                                        <div>
                                            <span class="dwt-pf-cat"><?= htmlspecialchars($p['category'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($p['industry'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <h3><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                            <p><?= htmlspecialchars($p['desc'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <div class="dwt-tech-tags">
                                                <?php foreach ($p['tech'] as $tk): ?>
                                                    <span><?= htmlspecialchars($tk, ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <div class="dwt-pf-actions">
                                            <a href="#build-similar" class="dwt-prefill-proj"
                                               data-proj="<?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?>"
                                               style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:13.5px;color:var(--dwt-primary);text-decoration:none;">
                                                Build Similar Site <i class="fas fa-arrow-right ms-1"></i>
                                            </a>
                                            <?php if (!empty($p['live_url'])): ?>
                                                <a href="<?= htmlspecialchars($p['live_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                                                   style="font-size:12px;font-weight:700;padding:6px 12px;border-radius:8px;background:#EEF2FF;color:var(--dwt-primary);text-decoration:none;">
                                                    Live Demo <i class="fas fa-external-link-alt ms-1" style="font-size:10px;"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= $base ?>contact.php?service=<?= urlencode('Similar to ' . $p['title']) ?>"
                                                   style="font-size:12px;font-weight:700;padding:6px 12px;border-radius:8px;background:#EEF2FF;color:var(--dwt-primary);text-decoration:none;">
                                                    Request Demo
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="dwtPfEmpty" class="text-center py-5" style="display:none;">
                        <i class="fas fa-folder-open mb-3" style="font-size:32px;color:#94A3B8;"></i>
                        <h4 class="mb-2">No matching projects found</h4>
                        <p class="text-muted mb-3">Ask us on WhatsApp — we have 500+ private B2B &amp; industry case studies we can share live on a call.</p>
                        <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-primary">
                            <i class="fab fa-whatsapp"></i> Request Industry Demos
                        </a>
                    </div>
                </div>
            </section>

            <!-- 4. CUSTOMER TRUST SECTION: PROVEN MEASURABLE IMPACT -->
            <section class="dwt-sec dwt-sec-dark">
                <div class="container">
                    <div class="text-center mx-auto mb-5" style="max-width:680px;" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Real Business Outcomes
                        </div>
                        <h2 class="dwt-heading">Designs That Don't Just Look Good — <span class="dwt-grad-text">They Convert</span></h2>
                        <p style="color:#94A3B8;font-size:1.02rem;">Average before-and-after impact achieved across client redesigns and SEO launches:</p>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-impact-card">
                                <div class="dwt-impact-num">2.8x</div>
                                <h4 class="text-white mb-2" style="font-size:1.08rem;">More Website Leads</h4>
                                <p style="color:#94A3B8;font-size:0.89rem;margin:0;line-height:1.65;">Clear CTA hierarchy, fast WhatsApp hooks, and mobile-first quote forms boost lead conversion.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-impact-card">
                                <div class="dwt-impact-num">&lt;1.8s</div>
                                <h4 class="text-white mb-2" style="font-size:1.08rem;">Page Load Speed</h4>
                                <p style="color:#94A3B8;font-size:0.89rem;margin:0;line-height:1.65;">Clean PHP &amp; optimized assets pass Google Core Web Vitals and cut mobile bounce rates.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-impact-card">
                                <div class="dwt-impact-num">Page #1</div>
                                <h4 class="text-white mb-2" style="font-size:1.08rem;">Local &amp; B2B SEO</h4>
                                <p style="color:#94A3B8;font-size:0.89rem;margin:0;line-height:1.65;">Clean .htaccess slugs, dynamic meta tags, and JSON-LD schema built right into the architecture.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-impact-card">
                                <div class="dwt-impact-num">100%</div>
                                <h4 class="text-white mb-2" style="font-size:1.08rem;">Client Code Ownership</h4>
                                <p style="color:#94A3B8;font-size:0.89rem;margin:0;line-height:1.65;">You own your domain, hosting, database, and custom admin panel with zero hidden lock-in.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. TRUSTED BY INDIAN BRANDS MARQUEE -->
            <section class="dwt-sec" style="padding:68px 0;">
                <div class="container">
                    <div class="text-center mb-4" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Valued Clients
                        </div>
                        <h2 class="dwt-heading" style="font-size:clamp(1.65rem,3vw,2.3rem);">Trusted by Growing <span class="dwt-grad-text">Indian Businesses</span></h2>
                    </div>

                    <div class="dwt-marquee" data-reveal>
                        <div class="dwt-marquee-track">
                            <?php for ($loop = 0; $loop < 2; $loop++): ?>
                                <?php for ($i = 1; $i <= 8; $i++):
                                    if (file_exists(__DIR__ . "/assets/img/sponsor/partner{$i}.jpg")): ?>
                                    <div class="dwt-partner-box">
                                        <img src="<?= $base ?>assets/img/sponsor/partner<?= $i ?>.jpg" alt="Client Logo <?= $i ?>" loading="lazy">
                                    </div>
                                <?php endif; endfor; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 6. DYNAMIC CLIENT TESTIMONIALS (OVERFLOW LOCKED) -->
            <section class="dwt-sec dwt-sec-soft" style="padding:72px 0;">
                <div class="container">
                    <div class="text-center mb-4" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Verified Reviews
                        </div>
                        <h2 class="dwt-heading">What Clients Say About Our <span class="dwt-grad-text">Work</span></h2>
                    </div>

                    <div class="swiper swiper-container dwt-pf-tst-swiper" data-reveal>
                        <div class="swiper-wrapper">
                            <?php foreach ($pf_testimonials as $t):
                                $p_rel = trim($t['client_photo'] ?? '');
                                $p_url = '';
                                if ($p_rel !== '') {
                                    if (strpos($p_rel, 'http') === 0) $p_url = $p_rel;
                                    elseif (file_exists(__DIR__ . '/' . ltrim($p_rel, '/'))) $p_url = $base . dwt_pf_encode_path($p_rel);
                                    elseif (file_exists(__DIR__ . '/admin/assets/img/uploads/' . ltrim($p_rel, '/'))) $p_url = $base . 'admin/assets/img/uploads/' . dwt_pf_encode_path($p_rel);
                                }
                                $stars = max(1, min(5, (int)($t['rating'] ?? 5)));
                                $sub   = trim(($t['client_title'] ?? '') . (!empty($t['client_company']) ? ', ' . $t['client_company'] : ''), ', ');
                            ?>
                                <div class="swiper-slide">
                                    <div class="dwt-review-card">
                                        <div>
                                            <div style="color:#F59E0B;font-size:13.5px;display:flex;gap:3px;margin-bottom:14px;">
                                                <?php for ($s = 0; $s < $stars; $s++): ?><i class="fas fa-star"></i><?php endfor; ?>
                                            </div>
                                            <p style="font-size:0.95rem;line-height:1.75;color:var(--dwt-text);margin-bottom:20px;">
                                                "<?= htmlspecialchars($t['testimonial_text'], ENT_QUOTES, 'UTF-8') ?>"
                                            </p>
                                        </div>
                                        <div class="d-flex align-items-center gap-3 pt-3" style="border-top:1px solid var(--dwt-border);">
                                            <div class="dwt-tst-avatar">
                                                <?php if ($p_url !== ''): ?>
                                                    <img src="<?= htmlspecialchars($p_url, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?php else: ?>
                                                    <?= dwt_pf_initials($t['client_name']) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <strong class="d-block" style="font-size:15px;"><?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <small style="color:var(--dwt-muted);font-size:12.5px;"><?= htmlspecialchars($sub ?: 'Verified Client', ENT_QUOTES, 'UTF-8') ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 7. INLINE "WANT A WEBSITE LIKE THIS?" QUOTE FORM (`inquiries` DB) -->
            <section id="build-similar" class="dwt-sec">
                <div class="container">
                    <div class="dwt-quote-banner" data-reveal>
                        <div class="row align-items-center gy-4">
                            <div class="col-lg-5">
                                <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#38BDF8;">Start Your Project</span>
                                <h2 class="text-white mt-1 mb-2" style="font-size:clamp(1.75rem,3vw,2.35rem);font-weight:800;">
                                    Want a High-Converting Website Like These?
                                </h2>
                                <p class="mb-0" style="color:#CBD5E1;font-size:0.95rem;line-height:1.7;">
                                    Leave your details and get live industry demos + an itemized INR quote within 2 hours.
                                </p>
                            </div>
                            <div class="col-lg-7">
                                <?php if ($pf_feedback !== ''): ?>
                                    <div class="p-3 rounded-3 mb-3" style="background:<?= $pf_type === 'success' ? 'rgba(34,197,94,0.2)' : 'rgba(239,68,68,0.2)' ?>;border:1px solid <?= $pf_type === 'success' ? 'rgba(74,222,128,0.45)' : 'rgba(248,113,113,0.45)' ?>;color:#fff;font-size:14px;font-weight:600;">
                                        <?= $pf_feedback ?>
                                    </div>
                                <?php endif; ?>

                                <form action="#build-similar" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['dwt_pf_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div style="position:absolute;left:-9999px;" aria-hidden="true">
                                        <input type="text" name="hp_field" tabindex="-1" autocomplete="off">
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <input type="text" name="p_name" class="dwt-q-input" placeholder="Your Full Name *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="tel" name="p_phone" class="dwt-q-input" placeholder="Phone / WhatsApp (10 digits) *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="email" name="p_email" class="dwt-q-input" placeholder="Email Address *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" name="p_ref" id="dwtProjRef" class="dwt-q-input" placeholder="Project Type (e.g. E-commerce, B2B)">
                                        </div>
                                        <div class="col-12 d-flex flex-wrap gap-3 pt-1">
                                            <button type="submit" name="dwt_pf_quote" class="dwt-btn dwt-btn-primary">
                                                Get Free Quote &amp; Live Demos <i class="fas fa-arrow-right"></i>
                                            </button>
                                            <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                                                <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:17px;"></i> WhatsApp Us
                                            </a>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <!-- Image Preview Lightbox -->
        <div id="dwtPfLightbox" class="dwt-lightbox" onclick="if(event.target===this) dwtClosePfLightbox()">
            <button type="button" class="dwt-lightbox-close" onclick="dwtClosePfLightbox()" aria-label="Close">&times;</button>
            <div class="dwt-lightbox-inner">
                <img id="dwtPfLbImg" src="" alt="Project Preview">
                <h4 id="dwtPfLbTitle" class="text-white mt-3 mb-0" style="font-weight:700;"></h4>
            </div>
        </div>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Scroll Reveal
            const els = document.querySelectorAll('[data-reveal]');
            if ('IntersectionObserver' in window) {
                const io = new IntersectionObserver((entries, obs) => {
                    entries.forEach(e => {
                        if (e.isIntersecting) {
                            e.target.classList.add('is-visible');
                            obs.unobserve(e.target);
                        }
                    });
                }, { threshold: 0.08 });
                els.forEach(el => io.observe(el));
            } else {
                els.forEach(el => el.classList.add('is-visible'));
            }

            // 2. Category Filter + Search
            const filterBtns = document.querySelectorAll('.dwt-filter-btn');
            const cols = Array.from(document.querySelectorAll('.dwt-pf-col'));
            const searchIn = document.getElementById('dwtPfSearch');
            const emptyBox = document.getElementById('dwtPfEmpty');
            let activeCat = 'all';

            const runFilter = () => {
                const q = (searchIn?.value || '').trim().toLowerCase();
                let shown = 0;
                cols.forEach(col => {
                    const cat = col.getAttribute('data-cat');
                    const blob = col.getAttribute('data-search') || '';
                    const okCat = (activeCat === 'all' || cat === activeCat);
                    const okTxt = (q === '' || blob.includes(q));
                    if (okCat && okTxt) {
                        col.style.display = '';
                        shown++;
                    } else {
                        col.style.display = 'none';
                    }
                });
                if (emptyBox) emptyBox.style.display = shown === 0 ? 'block' : 'none';
            };

            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeCat = btn.getAttribute('data-filter');
                    runFilter();
                });
            });
            searchIn?.addEventListener('input', runFilter);

            // 3. Prefill reference project when clicking "Build Similar Site"
            const refInput = document.getElementById('dwtProjRef');
            document.querySelectorAll('.dwt-prefill-proj').forEach(a => {
                a.addEventListener('click', () => {
                    if (refInput) refInput.value = 'Similar to ' + (a.getAttribute('data-proj') || '');
                });
            });

            // 4. Testimonials Swiper (overflow locked)
            if (typeof Swiper !== 'undefined') {
                new Swiper('.dwt-pf-tst-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 24,
                    loop: true,
                    observer: true,
                    observeParents: true,
                    roundLengths: true,
                    watchOverflow: true,
                    autoplay: { delay: 4600, disableOnInteraction: false },
                    breakpoints: {
                        768: { slidesPerView: 2 },
                        1024: { slidesPerView: 3 }
                    }
                });
            }
        });

        // Lightbox
        function dwtPfLightbox(src, title) {
            document.getElementById('dwtPfLbImg').src = src;
            document.getElementById('dwtPfLbTitle').textContent = title;
            document.getElementById('dwtPfLightbox').classList.add('open');
            document.body.style.overflow = 'hidden';
        }
        function dwtClosePfLightbox() {
            document.getElementById('dwtPfLightbox').classList.remove('open');
            document.body.style.overflow = '';
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') dwtClosePfLightbox();
        });
    </script>
</body>

</html>
