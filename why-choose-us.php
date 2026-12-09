<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$db = $conn ?? ($con ?? ($mysqli ?? null));

function dwt_wcu_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

function dwt_wcu_initials($name) {
    $words = preg_split('/\s+/', trim($name));
    $init = '';
    foreach ($words as $w) {
        if ($w !== '') $init .= strtoupper(substr($w, 0, 1));
        if (strlen($init) >= 2) break;
    }
    return $init ?: 'DW';
}

// Clean Contact Details
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$wa_link       = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I would like a free website & SEO audit for my business.');
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');

// Dynamic Services count
$db_services = function_exists('get_product') ? get_product() : [];
if (!is_array($db_services)) $db_services = [];

// Dynamic Testimonials from `testimonials` DB table (auto-skips old dummy garden pipe rows)
$wcu_testimonials = [];
if ($db instanceof mysqli) {
    $t_res = @$db->query("SELECT client_name, client_title, client_company, client_photo, testimonial_text, rating FROM testimonials ORDER BY featured DESC, display_order ASC, id DESC LIMIT 8");
    if ($t_res && $t_res->num_rows > 0) {
        while ($row = $t_res->fetch_assoc()) {
            if (stripos($row['testimonial_text'], 'garden pipe') === false) {
                $wcu_testimonials[] = $row;
            }
        }
    }
}
if (empty($wcu_testimonials)) {
    $wcu_testimonials = [
        [
            'client_name'      => 'Rohit Dubey',
            'client_title'     => 'Business Owner',
            'client_company'   => 'Delhi NCR',
            'client_photo'     => 'assets/img/avatar/user-1.jpg',
            'testimonial_text' => 'Overall experience smooth raha. Web development, SEO aur marketing sab ek hi jagah mil gaya. Definitely value for money.',
            'rating'           => 5
        ],
        [
            'client_name'      => 'Shalini Jangra',
            'client_title'     => 'Founder',
            'client_company'   => 'New Delhi',
            'client_photo'     => 'assets/img/avatar/user-2.jpg',
            'testimonial_text' => 'Kaafi supportive team hai. Har stage pe update dete rahe — from planning to final delivery. Trustworthy service.',
            'rating'           => 5
        ],
        [
            'client_name'      => 'Harshit Verma',
            'client_title'     => 'Director',
            'client_company'   => 'Dwarka, Delhi',
            'client_photo'     => 'assets/img/avatar/user-3.jpg',
            'testimonial_text' => 'Web design modern, fast aur mobile friendly hai. Exactly wahi deliver kiya jo discuss hua tha. Very satisfied with their commitment.',
            'rating'           => 5
        ],
        [
            'client_name'      => 'Komal Verma',
            'client_title'     => 'Marketing Head',
            'client_company'   => 'Delhi NCR',
            'client_photo'     => 'assets/img/avatar/user-4.jpg',
            'testimonial_text' => 'They understand business needs properly. Marketing strategy simple but effective thi. Totally satisfied with the service.',
            'rating'           => 5
        ],
        [
            'client_name'      => 'Aadhavan',
            'client_title'     => 'Entrepreneur',
            'client_company'   => 'India',
            'client_photo'     => 'assets/img/avatar/user-5.jpg',
            'testimonial_text' => 'Their digital marketing strategies helped us increase leads and online visibility. A highly skilled and dedicated team.',
            'rating'           => 5
        ]
    ];
}

// Check available local assets safely
$has_about_img = file_exists(__DIR__ . '/assets/img/about/aobut_img3.jpg');
$has_video_img = file_exists(__DIR__ . '/assets/img/bg/video_img.jpg');
$has_feat_img  = file_exists(__DIR__ . '/assets/img/bg/feat_bg.jpg');
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Why Choose Us | Digital Web Trackers - Google Certified Agency in Delhi NCR</title>
    <meta name="description" content="Discover why 300+ businesses across Delhi NCR and India trust Digital Web Trackers for custom websites, SEO, Google Ads, mobile apps, and transparent support since 2013.">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'why-choose-us.php', ENT_QUOTES, 'UTF-8') ?>">

    <?php include 'links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — WHY CHOOSE US (TRUST-FIRST REDESIGN)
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
            line-height: 1.2;
        }

        .dwt-sec { padding: 90px 0; position: relative; }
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
            margin-bottom: 16px;
        }

        .dwt-sec-dark .dwt-eyebrow,
        .dwt-page-hero .dwt-eyebrow {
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
            font-size: clamp(1.95rem, 3.5vw, 2.9rem);
            font-weight: 800;
            margin-bottom: 14px;
            color: var(--dwt-text);
        }
        .dwt-sec-dark .dwt-heading { color: #FFFFFF; }

        .dwt-grad-text {
            background: var(--dwt-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .dwt-lead {
            font-size: 1.04rem;
            line-height: 1.75;
            color: var(--dwt-muted);
            margin-bottom: 0;
        }
        .dwt-sec-dark .dwt-lead { color: #94A3B8; }

        /* Buttons */
        .dwt-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 28px;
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
        .dwt-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 18px 40px rgba(99, 56, 246, 0.5);
        }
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

        /* 1. Page Hero */
        .dwt-page-hero {
            background: radial-gradient(circle at 18% 22%, rgba(99, 56, 246, 0.34), transparent 44%),
                        radial-gradient(circle at 84% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 94px 0 108px;
            color: #FFFFFF;
            position: relative;
            overflow: hidden;
        }
        .dwt-page-hero::before {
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

        .dwt-page-title {
            font-size: clamp(2.35rem, 4.5vw, 3.75rem);
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 16px;
        }

        /* 2. Floating Trust Credentials Strip */
        .dwt-trust-strip-wrap {
            margin-top: -54px;
            position: relative;
            z-index: 10;
        }
        .dwt-trust-strip {
            background: #FFFFFF;
            border-radius: 22px;
            padding: 26px 28px;
            box-shadow: 0 22px 60px rgba(15, 23, 42, 0.12);
            border: 1px solid rgba(99, 56, 246, 0.14);
        }
        .dwt-trust-pill {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .dwt-trust-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(99, 56, 246, 0.1);
            color: var(--dwt-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
        }
        .dwt-trust-pill strong { display: block; font-size: 0.98rem; color: var(--dwt-text); line-height: 1.2; }
        .dwt-trust-pill small { color: var(--dwt-muted); font-size: 12.5px; }

        /* 3. Mission / Vision / Values + Visual */
        .dwt-visual-wrap {
            position: relative;
            padding: 0 14px 24px;
        }
        .dwt-visual-wrap img.dwt-main-pic {
            width: 100%;
            height: 470px;
            object-fit: cover;
            border-radius: 24px;
            box-shadow: var(--dwt-shadow-lg);
            display: block;
        }
        .dwt-year-tag {
            position: absolute;
            left: 0;
            bottom: 0;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            padding: 18px 24px;
            border-radius: 18px;
            box-shadow: 0 18px 40px rgba(99, 56, 246, 0.4);
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .dwt-tabs-bar {
            display: inline-flex;
            flex-wrap: wrap;
            background: #EEF2FF;
            padding: 5px;
            border-radius: 14px;
            gap: 6px;
            margin: 24px 0 18px;
        }
        .dwt-tab-btn {
            border: none;
            background: transparent;
            padding: 10px 20px;
            border-radius: 10px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 13.5px;
            color: var(--dwt-muted);
            cursor: pointer;
            transition: var(--dwt-ease);
        }
        .dwt-tab-btn.active {
            background: #FFFFFF;
            color: var(--dwt-primary);
            box-shadow: 0 6px 16px rgba(99, 56, 246, 0.14);
        }
        .dwt-tab-panel { display: none; animation: dwtFade 0.35s ease; }
        .dwt-tab-panel.active { display: block; }
        @keyframes dwtFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        /* 4. TRUST-BUILDING: DWT vs TYPICAL AGENCIES COMPARISON TABLE */
        .dwt-compare-card {
            background: #FFFFFF;
            border-radius: 26px;
            overflow: hidden;
            box-shadow: var(--dwt-shadow-lg);
            border: 1px solid var(--dwt-border);
        }
        .dwt-compare-table {
            width: 100%;
            border-collapse: collapse;
        }
        .dwt-compare-table th {
            padding: 22px 24px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px;
            font-weight: 800;
            text-align: left;
            border-bottom: 1px solid var(--dwt-border);
        }
        .dwt-compare-table th.col-dwt {
            background: linear-gradient(135deg, #0D1024 0%, #1F1754 100%);
            color: #FFFFFF;
        }
        .dwt-compare-table th.col-other {
            background: #F8FAFC;
            color: var(--dwt-muted);
        }
        .dwt-compare-table td {
            padding: 18px 24px;
            font-size: 14.5px;
            border-bottom: 1px solid var(--dwt-border);
            vertical-align: middle;
        }
        .dwt-compare-table tr:last-child td { border-bottom: none; }
        .dwt-compare-table td.col-feature { font-weight: 700; color: var(--dwt-text); }
        .dwt-compare-table td.col-dwt {
            background: rgba(99, 56, 246, 0.045);
            color: var(--dwt-text);
            font-weight: 600;
        }
        .dwt-compare-table td.col-other { color: var(--dwt-muted); }

        /* 5. TRUST-BUILDING: CLIENT GUARANTEES & QUALITY PROMISES (DARK) */
        .dwt-promise-card {
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid var(--dwt-border-dark);
            border-radius: 22px;
            padding: 30px 24px;
            height: 100%;
            transition: var(--dwt-ease);
        }
        .dwt-promise-card:hover {
            transform: translateY(-6px);
            background: rgba(99, 56, 246, 0.14);
            border-color: rgba(139, 92, 246, 0.5);
        }
        .dwt-promise-icon {
            width: 54px;
            height: 54px;
            border-radius: 15px;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            margin-bottom: 18px;
        }

        /* 6. VIDEO + SKILLS SHOWCASE */
        .dwt-video-box {
            position: relative;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--dwt-shadow-lg);
            height: 390px;
            background: #0F172A;
        }
        .dwt-video-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .dwt-video-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(9, 11, 22, 0.58), rgba(99, 56, 246, 0.3));
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .dwt-play-btn {
            width: 78px;
            height: 78px;
            border-radius: 50%;
            background: var(--dwt-gradient);
            color: #FFFFFF !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            text-decoration: none !important;
            box-shadow: 0 0 0 14px rgba(99, 56, 246, 0.28);
            transition: var(--dwt-ease);
        }
        .dwt-play-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 0 0 20px rgba(99, 56, 246, 0.36);
        }

        /* Skill Bars */
        .dwt-skill-row { margin-bottom: 20px; }
        .dwt-skill-head {
            display: flex;
            justify-content: space-between;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 14.5px;
            margin-bottom: 8px;
        }
        .dwt-skill-track {
            height: 10px;
            border-radius: 999px;
            background: #E2E8F0;
            overflow: hidden;
        }
        .dwt-skill-fill {
            height: 100%;
            width: 0;
            border-radius: 999px;
            background: var(--dwt-gradient);
            transition: width 1.2s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* 7. STATS BAND */
        .dwt-stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--dwt-border-dark);
            border-radius: 22px;
            padding: 32px 20px;
            text-align: center;
            height: 100%;
            transition: var(--dwt-ease);
        }
        .dwt-stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(139, 92, 246, 0.5);
        }
        .dwt-stat-num {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 2.5rem;
            font-weight: 800;
            color: #FFFFFF;
            margin: 12px 0 4px;
        }

        /* 8. GOOGLE-VERIFIED STYLE CLIENT REVIEWS (OVERFLOW LOCKED) */
        .dwt-google-badge {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 10px 18px;
            border-radius: 14px;
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            box-shadow: var(--dwt-shadow-sm);
        }
        .dwt-wcu-tst-swiper {
            overflow: hidden !important;
            position: relative;
            width: 100%;
            padding: 8px 4px 16px;
        }
        .dwt-wcu-tst-swiper .swiper-wrapper { display: flex; box-sizing: content-box; }
        .dwt-wcu-tst-swiper .swiper-slide { height: auto; box-sizing: border-box; }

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
            transition: var(--dwt-ease);
        }
        .dwt-review-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--dwt-shadow-lg);
            border-color: rgba(99, 56, 246, 0.3);
        }

        .dwt-verified-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            color: #15803D;
            background: #DCFCE7;
            padding: 3px 9px;
            border-radius: 999px;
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

        .dwt-slider-nav {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            color: var(--dwt-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--dwt-ease);
            box-shadow: var(--dwt-shadow-sm);
        }
        .dwt-slider-nav:hover { background: var(--dwt-primary); color: #FFFFFF; border-color: var(--dwt-primary); }

        /* Certificates Mini Strip */
        .dwt-cert-thumb {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 16px;
            padding: 10px;
            box-shadow: var(--dwt-shadow-sm);
            transition: var(--dwt-ease);
            cursor: pointer;
        }
        .dwt-cert-thumb:hover { transform: translateY(-5px); border-color: var(--dwt-primary); }
        .dwt-cert-thumb img { width: 100%; height: auto; border-radius: 10px; display: block; }

        /* CTA Box */
        .dwt-cta-box {
            background: radial-gradient(circle at 82% 22%, rgba(6, 182, 212, 0.3), transparent 46%),
                        radial-gradient(circle at 18% 78%, rgba(139, 92, 246, 0.36), transparent 46%),
                        linear-gradient(135deg, #0D1024 0%, #1B154A 100%);
            border-radius: 28px;
            padding: 58px 42px;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 24px;
            box-shadow: 0 28px 65px rgba(15, 23, 42, 0.22);
        }

        @media (max-width: 991px) {
            .dwt-sec { padding: 68px 0; }
            .dwt-visual-wrap img.dwt-main-pic { height: 360px; }
        }
        @media (max-width: 767px) {
            .dwt-page-hero { padding: 70px 0 90px; }
            .dwt-compare-table th, .dwt-compare-table td { padding: 14px 14px; font-size: 13px; }
            .dwt-cta-box { padding: 38px 24px; }
            .dwt-year-tag { position: static; margin-top: 14px; }
            .dwt-visual-wrap { padding: 0; }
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
            <section class="dwt-page-hero text-center">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill" data-reveal>
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Why Choose Us</span>
                    </div>
                    <h1 class="dwt-page-title" data-reveal>
                        Why 300+ Brands Trust <span class="dwt-grad-text">Digital Web Trackers</span>
                    </h1>
                    <p class="mx-auto" style="color:#CBD5E1;max-width:680px;font-size:1.06rem;line-height:1.75;" data-reveal>
                        In a market full of recycled templates and vague promises, we deliver custom engineering, Google-certified marketing, full source-code ownership, and dedicated Delhi NCR support since 2013.
                    </p>
                </div>
            </section>

            <!-- 2. FLOATING TRUST CREDENTIALS STRIP -->
            <section class="dwt-trust-strip-wrap">
                <div class="container">
                    <div class="dwt-trust-strip" data-reveal>
                        <div class="row g-4">
                            <div class="col-lg-3 col-sm-6">
                                <div class="dwt-trust-pill">
                                    <span class="dwt-trust-icon"><i class="fab fa-google"></i></span>
                                    <div>
                                        <strong>Google Certified</strong>
                                        <small>Search, AI &amp; Performance Ads</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6">
                                <div class="dwt-trust-pill">
                                    <span class="dwt-trust-icon"><i class="fas fa-shield-alt"></i></span>
                                    <div>
                                        <strong>100% Code Ownership</strong>
                                        <small>No vendor lock-in ever</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6">
                                <div class="dwt-trust-pill">
                                    <span class="dwt-trust-icon"><i class="fas fa-clock"></i></span>
                                    <div>
                                        <strong>On-Time Delivery SLA</strong>
                                        <small>Clear weekly milestones</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6">
                                <div class="dwt-trust-pill">
                                    <span class="dwt-trust-icon"><i class="fas fa-headset"></i></span>
                                    <div>
                                        <strong>Direct Dwarka Team</strong>
                                        <small>Phone, WhatsApp &amp; Office visits</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. MISSION / VISION / VALUES -->
            <section class="dwt-sec">
                <div class="container">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-6" data-reveal>
                            <div class="dwt-visual-wrap">
                                <?php if ($has_about_img): ?>
                                    <img src="<?= $base ?>assets/img/about/aobut_img3.jpg" alt="Digital Web Trackers IT Team Delhi NCR" class="dwt-main-pic">
                                <?php else: ?>
                                    <img src="<?= $base ?>assets/img/about/ab1.jpg" alt="Digital Web Trackers Team" class="dwt-main-pic">
                                <?php endif; ?>
                                <div class="dwt-year-tag">
                                    <i class="fas fa-award" style="font-size:28px;"></i>
                                    <div>
                                        <strong style="display:block;font-size:1.05rem;">Trusted IT Partner Since 2013</strong>
                                        <small style="opacity:0.9;">12+ Years Serving Delhi NCR &amp; Pan-India</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6" data-reveal>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Built On Accountability
                            </div>
                            <h2 class="dwt-heading">Choose The Most Reliable <span class="dwt-grad-text">IT &amp; Digital Partner</span> in Delhi NCR</h2>
                            <p class="dwt-lead">
                                We grew up with India's digital transformation and know exactly what makes a business website rank, convert, and scale — without bloated costs or hidden renewals.
                            </p>

                            <div class="dwt-tabs-bar" role="tablist">
                                <button type="button" class="dwt-tab-btn active" data-tab-target="wcu-mission">Our Mission</button>
                                <button type="button" class="dwt-tab-btn" data-tab-target="wcu-vision">Our Vision</button>
                                <button type="button" class="dwt-tab-btn" data-tab-target="wcu-values">Our Values</button>
                            </div>

                            <div id="wcu-mission" class="dwt-tab-panel active">
                                <p style="color:var(--dwt-muted);line-height:1.78;">
                                    To deliver high-performance web development, mobile apps, and digital marketing solutions that are clean, scalable, and ROI-focused. We deeply understand each client's business model and transform ideas into digital assets that attract, engage, and convert real customers.
                                </p>
                            </div>
                            <div id="wcu-vision" class="dwt-tab-panel">
                                <p style="color:var(--dwt-muted);line-height:1.78;">
                                    To empower Indian startups, SMEs, and enterprises to dominate their niche online through modern engineering, transparent analytics, and long-term partnership — becoming the go-to growth partner across Delhi NCR and India.
                                </p>
                            </div>
                            <div id="wcu-values" class="dwt-tab-panel">
                                <ul style="list-style:none;padding:0;margin:0;display:grid;gap:9px;color:var(--dwt-text);font-size:0.95rem;">
                                    <li><i class="fas fa-check-circle me-2" style="color:var(--dwt-primary);"></i><strong>Client-Centric Approach:</strong> Your business ROI comes first</li>
                                    <li><i class="fas fa-check-circle me-2" style="color:var(--dwt-primary);"></i><strong>Clean Code &amp; Speed:</strong> Built for Core Web Vitals &amp; SEO</li>
                                    <li><i class="fas fa-check-circle me-2" style="color:var(--dwt-primary);"></i><strong>Radical Transparency:</strong> Clear milestones, zero hidden charges</li>
                                    <li><i class="fas fa-check-circle me-2" style="color:var(--dwt-primary);"></i><strong>Post-Launch Reliability:</strong> Always reachable on phone &amp; WhatsApp</li>
                                </ul>
                            </div>

                            <div class="d-flex flex-wrap gap-3 mt-4">
                                <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">
                                    Talk To Our Team <i class="fas fa-arrow-right"></i>
                                </a>
                                <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                                   class="dwt-btn" style="background:#ECFDF5;color:#065F46 !important;border:1px solid #A7F3D0;">
                                    <i class="fab fa-whatsapp" style="color:#16A34A;font-size:18px;"></i> Request Free Audit
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. TRUST-BUILDING SECTION: DWT vs TYPICAL AGENCIES COMPARISON -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="text-center mx-auto mb-5" style="max-width:700px;" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> The DWT Difference
                        </div>
                        <h2 class="dwt-heading">Digital Web Trackers vs <span class="dwt-grad-text">Typical Agencies</span></h2>
                        <p class="dwt-lead">See why clients switch to us and stay for years — clear engineering standards and measurable accountability.</p>
                    </div>

                    <div class="dwt-compare-card" data-reveal>
                        <div class="table-responsive">
                            <table class="dwt-compare-table">
                                <thead>
                                    <tr>
                                        <th style="width:28%;background:#FFFFFF;">What Matters Most</th>
                                        <th class="col-dwt" style="width:38%;"><i class="fas fa-check-circle me-2" style="color:#4ADE80;"></i> Digital Web Trackers</th>
                                        <th class="col-other" style="width:34%;">Typical Freelancers / Agencies</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="col-feature">Design &amp; Mobile UX</td>
                                        <td class="col-dwt"><i class="fas fa-check me-2" style="color:#16A34A;"></i> Custom brand-matched UI, responsive on every device</td>
                                        <td class="col-other"><i class="fas fa-times me-2" style="color:#EF4444;"></i> Recycled generic templates with broken mobile views</td>
                                    </tr>
                                    <tr>
                                        <td class="col-feature">SEO &amp; Google Readiness</td>
                                        <td class="col-dwt"><i class="fas fa-check me-2" style="color:#16A34A;"></i> Clean URLs, JSON-LD schema, dynamic meta &amp; fast load</td>
                                        <td class="col-other"><i class="fas fa-times me-2" style="color:#EF4444;"></i> SEO ignored during build; charged separately later</td>
                                    </tr>
                                    <tr>
                                        <td class="col-feature">Pricing &amp; Ownership</td>
                                        <td class="col-dwt"><i class="fas fa-check me-2" style="color:#16A34A;"></i> Transparent INR quotes + 100% domain &amp; code ownership</td>
                                        <td class="col-other"><i class="fas fa-times me-2" style="color:#EF4444;"></i> Hidden maintenance fees &amp; locked hosting accounts</td>
                                    </tr>
                                    <tr>
                                        <td class="col-feature">Reporting &amp; ROI</td>
                                        <td class="col-dwt"><i class="fas fa-check me-2" style="color:#16A34A;"></i> Live GA4, Search Console &amp; Google Ads lead tracking</td>
                                        <td class="col-other"><i class="fas fa-times me-2" style="color:#EF4444;"></i> Vanity impressions with zero lead accountability</td>
                                    </tr>
                                    <tr>
                                        <td class="col-feature">Post-Launch Support</td>
                                        <td class="col-dwt"><i class="fas fa-check me-2" style="color:#16A34A;"></i> Direct Delhi NCR team on Call, WhatsApp &amp; in-person</td>
                                        <td class="col-other"><i class="fas fa-times me-2" style="color:#EF4444;"></i> Slow ticket queues or ghosting after final payment</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. TRUST-BUILDING SECTION: 6 IRONCLAD CLIENT PROMISES (DARK) -->
            <section class="dwt-sec dwt-sec-dark">
                <div class="container">
                    <div class="text-center mx-auto mb-5" style="max-width:680px;" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Our Trust Guarantee
                        </div>
                        <h2 class="dwt-heading">6 Promises We Make to <span class="dwt-grad-text">Every Client</span></h2>
                        <p class="dwt-lead">Peace of mind built into every contract — whether it's a startup website or an enterprise CRM.</p>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-4 col-md-6" data-reveal>
                            <div class="dwt-promise-card">
                                <div class="dwt-promise-icon"><i class="fas fa-file-signature"></i></div>
                                <h4 class="text-white mb-2">Clear Scope &amp; Fixed Timelines</h4>
                                <p style="color:#94A3B8;font-size:0.92rem;margin:0;line-height:1.7;">Every project starts with a written roadmap, stage-wise demo links, and committed launch dates.</p>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6" data-reveal>
                            <div class="dwt-promise-card">
                                <div class="dwt-promise-icon"><i class="fas fa-lock"></i></div>
                                <h4 class="text-white mb-2">Security &amp; Clean Code</h4>
                                <p style="color:#94A3B8;font-size:0.92rem;margin:0;line-height:1.7;">Prepared SQL statements, SSL hardening, regular backups, and zero pirated plugins or nulled themes.</p>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6" data-reveal>
                            <div class="dwt-promise-card">
                                <div class="dwt-promise-icon"><i class="fas fa-tachometer-alt"></i></div>
                                <h4 class="text-white mb-2">Speed &amp; SEO First</h4>
                                <p style="color:#94A3B8;font-size:0.92rem;margin:0;line-height:1.7;">Optimized images, clean semantic markup, and schema setup so Google indexes and ranks you faster.</p>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6" data-reveal>
                            <div class="dwt-promise-card">
                                <div class="dwt-promise-icon"><i class="fas fa-chart-pie"></i></div>
                                <h4 class="text-white mb-2">Data You Actually Own</h4>
                                <p style="color:#94A3B8;font-size:0.92rem;margin:0;line-height:1.7;">Full admin access to your domain, hosting, Google Ads, Analytics, and database from day one.</p>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6" data-reveal>
                            <div class="dwt-promise-card">
                                <div class="dwt-promise-icon"><i class="fas fa-comments"></i></div>
                                <h4 class="text-white mb-2">Dedicated WhatsApp Group</h4>
                                <p style="color:#94A3B8;font-size:0.92rem;margin:0;line-height:1.7;">Direct communication with your project lead — real-time progress previews, zero middlemen delays.</p>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6" data-reveal>
                            <div class="dwt-promise-card">
                                <div class="dwt-promise-icon"><i class="fas fa-life-ring"></i></div>
                                <h4 class="text-white mb-2">Reliable Post-Launch Care</h4>
                                <p style="color:#94A3B8;font-size:0.92rem;margin:0;line-height:1.7;">Complimentary bug-fix warranty after launch plus affordable AMC plans whenever you need updates.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 6. VIDEO + CORE COMPETENCIES & SKILL BARS -->
            <section class="dwt-sec">
                <div class="container">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-6" data-reveal>
                            <div class="dwt-video-box">
                                <img src="<?= $base . ($has_video_img ? 'assets/img/bg/video_img.jpg' : 'assets/img/about/vp1.jpg') ?>" alt="How Digital Web Trackers Delivers Results">
                                <div class="dwt-video-overlay">
                                    <a class="dwt-play-btn popup-video" href="https://www.youtube.com/watch?v=cRXm1p-CNyk" aria-label="Watch Video">
                                        <i class="fas fa-play" style="margin-left:4px;"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 ps-lg-5" data-reveal>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Proven Expertise
                            </div>
                            <h2 class="dwt-heading">Our Core <span class="dwt-grad-text">Professional Strengths</span></h2>
                            <p class="dwt-lead mb-4">
                                Backed by specialized in-house squads across engineering, design, and paid acquisition so you never have to coordinate multiple vendors.
                            </p>

                            <div class="dwt-skill-row">
                                <div class="dwt-skill-head"><span>Custom Web Development (PHP / WordPress / E-com)</span><span>95%</span></div>
                                <div class="dwt-skill-track"><div class="dwt-skill-fill" data-width="95%"></div></div>
                            </div>
                            <div class="dwt-skill-row">
                                <div class="dwt-skill-head"><span>SEO &amp; Google Ads Performance Marketing</span><span>92%</span></div>
                                <div class="dwt-skill-track"><div class="dwt-skill-fill" data-width="92%"></div></div>
                            </div>
                            <div class="dwt-skill-row">
                                <div class="dwt-skill-head"><span>UI/UX &amp; Conversion-Focused Redesign</span><span>90%</span></div>
                                <div class="dwt-skill-track"><div class="dwt-skill-fill" data-width="90%"></div></div>
                            </div>
                            <div class="dwt-skill-row mb-0">
                                <div class="dwt-skill-head"><span>Mobile App &amp; Custom CRM Development</span><span>88%</span></div>
                                <div class="dwt-skill-track"><div class="dwt-skill-fill" data-width="88%"></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 7. IMPACT COUNTERS & GOOGLE CERTIFICATIONS -->
            <section class="dwt-sec dwt-sec-dark" style="padding:76px 0;">
                <div class="container">
                    <div class="row g-4 mb-5">
                        <div class="col-lg-3 col-6" data-reveal>
                            <div class="dwt-stat-card">
                                <i class="fas fa-smile-beam" style="font-size:28px;color:#38BDF8;"></i>
                                <div class="dwt-stat-num"><span data-count="300">0</span>+</div>
                                <span style="color:#CBD5E1;font-size:0.9rem;">Satisfied Customers</span>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6" data-reveal>
                            <div class="dwt-stat-card">
                                <i class="fas fa-calendar-check" style="font-size:28px;color:#A78BFA;"></i>
                                <div class="dwt-stat-num"><span data-count="12">0</span>+</div>
                                <span style="color:#CBD5E1;font-size:0.9rem;">Years Experience</span>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6" data-reveal>
                            <div class="dwt-stat-card">
                                <i class="fas fa-rocket" style="font-size:28px;color:#38BDF8;"></i>
                                <div class="dwt-stat-num"><span data-count="500">0</span>+</div>
                                <span style="color:#CBD5E1;font-size:0.9rem;">Projects Delivered</span>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6" data-reveal>
                            <div class="dwt-stat-card">
                                <i class="fas fa-trophy" style="font-size:28px;color:#FBBF24;"></i>
                                <div class="dwt-stat-num"><span data-count="98">0</span>%</div>
                                <span style="color:#CBD5E1;font-size:0.9rem;">Client Satisfaction</span>
                            </div>
                        </div>
                    </div>

                    <!-- Google Certified Badges Row -->
                    <div class="text-center mb-4" data-reveal>
                        <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#A78BFA;">Verified Credentials</span>
                        <h3 class="text-white mt-1" style="font-weight:800;">Google Partner Certifications</h3>
                    </div>
                    <div class="row g-3 justify-content-center" data-reveal>
                        <?php
                        $certs = [
                            ['img' => 'assets/img/certificates/google-ads-certified.png', 'alt' => 'Google Ads Search Certified'],
                            ['img' => 'assets/img/certificates/google-analytics.png', 'alt' => 'Google Ads Creative Certified'],
                            ['img' => 'assets/img/certificates/ai-powered.png', 'alt' => 'AI-Powered Shopping Ads Certified'],
                            ['img' => 'assets/img/certificates/ai-ads-performance.png', 'alt' => 'AI-Powered Performance Ads Certified'],
                        ];
                        foreach ($certs as $c):
                            if (file_exists(__DIR__ . '/' . $c['img'])):
                        ?>
                            <div class="col-lg-3 col-md-6 col-6">
                                <div class="dwt-cert-thumb">
                                    <img src="<?= $base . $c['img'] ?>" alt="<?= $c['alt'] ?>" loading="lazy">
                                </div>
                            </div>
                        <?php endif; endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- 8. DYNAMIC GOOGLE-VERIFIED STYLE TESTIMONIALS -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
                        <div data-reveal>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Verified Client Feedback
                            </div>
                            <h2 class="dwt-heading mb-2">Real Reviews From <span class="dwt-grad-text">Happy Clients</span></h2>
                            <div class="dwt-google-badge mt-2">
                                <i class="fab fa-google" style="font-size:22px;color:#4285F4;"></i>
                                <div>
                                    <div style="color:#F59E0B;font-size:13px;line-height:1;">
                                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                        <strong style="color:var(--dwt-text);margin-left:6px;">4.9 / 5.0</strong>
                                    </div>
                                    <small style="color:var(--dwt-muted);font-size:12px;">Based on 300+ verified client engagements</small>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2" data-reveal>
                            <button type="button" class="dwt-slider-nav dwt-wtst-prev" aria-label="Previous Review"><i class="fas fa-arrow-left"></i></button>
                            <button type="button" class="dwt-slider-nav dwt-wtst-next" aria-label="Next Review"><i class="fas fa-arrow-right"></i></button>
                        </div>
                    </div>

                    <div class="swiper swiper-container dwt-wcu-tst-swiper" data-reveal>
                        <div class="swiper-wrapper">
                            <?php foreach ($wcu_testimonials as $t):
                                $photo_rel = trim($t['client_photo'] ?? '');
                                $photo_url = '';
                                if ($photo_rel !== '') {
                                    if (strpos($photo_rel, 'http') === 0) {
                                        $photo_url = $photo_rel;
                                    } elseif (file_exists(__DIR__ . '/' . ltrim($photo_rel, '/'))) {
                                        $photo_url = $base . dwt_wcu_encode_path($photo_rel);
                                    } elseif (file_exists(__DIR__ . '/admin/assets/img/uploads/' . ltrim($photo_rel, '/'))) {
                                        $photo_url = $base . 'admin/assets/img/uploads/' . dwt_wcu_encode_path($photo_rel);
                                    }
                                }
                                $stars = max(1, min(5, (int)($t['rating'] ?? 5)));
                                $subtitle = trim(($t['client_title'] ?? '') . (!empty($t['client_company']) ? ', ' . $t['client_company'] : ''), ', ');
                            ?>
                                <div class="swiper-slide">
                                    <div class="dwt-review-card">
                                        <div>
                                            <div class="d-flex align-items-center justify-content-between mb-3">
                                                <div style="color:#F59E0B;font-size:13.5px;display:flex;gap:3px;">
                                                    <?php for ($s = 0; $s < $stars; $s++): ?><i class="fas fa-star"></i><?php endfor; ?>
                                                </div>
                                                <span class="dwt-verified-chip"><i class="fas fa-check-circle"></i> Verified</span>
                                            </div>
                                            <p style="font-size:0.96rem;line-height:1.75;color:var(--dwt-text);margin-bottom:22px;">
                                                "<?= htmlspecialchars($t['testimonial_text'], ENT_QUOTES, 'UTF-8') ?>"
                                            </p>
                                        </div>
                                        <div class="d-flex align-items-center gap-3 pt-3" style="border-top:1px solid var(--dwt-border);">
                                            <div class="dwt-tst-avatar">
                                                <?php if ($photo_url !== ''): ?>
                                                    <img src="<?= htmlspecialchars($photo_url, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?php else: ?>
                                                    <?= dwt_wcu_initials($t['client_name']) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <strong class="d-block" style="font-size:15px;color:var(--dwt-text);"><?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <small style="color:var(--dwt-muted);font-size:12.5px;"><?= htmlspecialchars($subtitle ?: 'Verified Client', ENT_QUOTES, 'UTF-8') ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 9. FINAL CTA -->
            <section class="dwt-sec" style="padding:72px 0 90px;">
                <div class="container">
                    <div class="dwt-cta-box" data-reveal>
                        <div style="max-width:640px;">
                            <div class="dwt-eyebrow" style="background:rgba(255,255,255,0.12);color:#E0E7FF;">
                                <span class="dwt-eyebrow-dot"></span> Free 30-Minute Consultation
                            </div>
                            <h2 class="text-white mb-2" style="font-size:clamp(1.8rem,3.4vw,2.65rem);font-weight:800;">
                                Ready to Work With a Team You Can Actually Trust?
                            </h2>
                            <p class="mb-0" style="color:#CBD5E1;">Get a transparent roadmap, timeline, and custom quote for your website or marketing goals today.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">
                                Get Free Quote <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                                <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:18px;"></i> WhatsApp Now
                            </a>
                        </div>
                    </div>
                </div>
            </section>

        </main>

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
                }, { threshold: 0.1 });
                els.forEach(el => io.observe(el));
            } else {
                els.forEach(el => el.classList.add('is-visible'));
            }

            // 2. Mission / Vision / Values Tabs
            document.querySelectorAll('[data-tab-target]').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('[data-tab-target]').forEach(b => b.classList.remove('active'));
                    document.querySelectorAll('.dwt-tab-panel').forEach(p => p.classList.remove('active'));
                    btn.classList.add('active');
                    const panel = document.getElementById(btn.getAttribute('data-tab-target'));
                    if (panel) panel.classList.add('active');
                });
            });

            // 3. Animate Skill Bars on Scroll
            const bars = document.querySelectorAll('.dwt-skill-fill');
            const fillBar = (bar) => {
                bar.style.width = bar.getAttribute('data-width') || '85%';
            };
            if ('IntersectionObserver' in window) {
                const bio = new IntersectionObserver((entries, obs) => {
                    entries.forEach(e => {
                        if (e.isIntersecting) {
                            fillBar(e.target);
                            obs.unobserve(e.target);
                        }
                    });
                }, { threshold: 0.25 });
                bars.forEach(b => bio.observe(b));
            } else {
                bars.forEach(fillBar);
            }

            // 4. Animate Counters
            const counters = document.querySelectorAll('[data-count]');
            const runCounter = (el) => {
                const target = parseInt(el.getAttribute('data-count'), 10);
                let current = 0;
                const step = Math.max(1, Math.ceil(target / 45));
                const tick = () => {
                    current += step;
                    if (current >= target) el.textContent = target;
                    else { el.textContent = current; requestAnimationFrame(tick); }
                };
                tick();
            };
            if ('IntersectionObserver' in window) {
                const cio = new IntersectionObserver((entries, obs) => {
                    entries.forEach(e => {
                        if (e.isIntersecting) {
                            runCounter(e.target);
                            obs.unobserve(e.target);
                        }
                    });
                }, { threshold: 0.35 });
                counters.forEach(c => cio.observe(c));
            } else {
                counters.forEach(runCounter);
            }

            // 5. Testimonials Swiper (overflow locked)
            if (typeof Swiper !== 'undefined') {
                new Swiper('.dwt-wcu-tst-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 24,
                    loop: true,
                    observer: true,
                    observeParents: true,
                    roundLengths: true,
                    watchOverflow: true,
                    autoplay: { delay: 4600, disableOnInteraction: false },
                    navigation: {
                        nextEl: '.dwt-wtst-next',
                        prevEl: '.dwt-wtst-prev'
                    },
                    breakpoints: {
                        768: { slidesPerView: 2 },
                        1024: { slidesPerView: 3 }
                    }
                });
            }
        });
    </script>
</body>

</html>
