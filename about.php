<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

// Base URL normalization (critical for /about/ clean URL rewriting)
$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

// Detect DB connection variable from config.php
$db = $conn ?? ($con ?? ($mysqli ?? null));

// Helper: safely encode relative image paths
function dwt_about_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

// Helper: generate crisp initials for avatar fallbacks
function dwt_initials($name) {
    $words = preg_split('/\s+/', trim($name));
    $init = '';
    foreach ($words as $w) {
        if ($w !== '') {
            $init .= strtoupper(substr($w, 0, 1));
        }
        if (strlen($init) >= 2) break;
    }
    return $init ?: 'DW';
}

// Sanitized Dynamic Contact Details
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$clean_phone   = preg_replace('/\D+/', '', $raw_phone);
$phone_10      = substr($clean_phone, -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$clean_wp      = preg_replace('/\D+/', '', $raw_wp);
$wp_10         = substr($clean_wp, -10);
$wa_link       = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I saw your About Us page and would like to discuss a project.');

$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');
$fb_url        = trim($contact['facebook'] ?? 'https://www.facebook.com');
$ig_url        = trim($contact['instagram'] ?? 'https://www.instagram.com');
$tw_url        = trim($contact['twitter'] ?? 'https://x.com/');
$li_url        = trim($contact['linkdin'] ?? 'https://in.linkedin.com/');

// 1. Dynamic About Story from `about_us` table (auto-skips old dummy "Rancho International" data)
$about_record = null;
if ($db instanceof mysqli) {
    $ab_res = @$db->query("SELECT title, content, image_url FROM about_us ORDER BY id DESC LIMIT 1");
    if ($ab_res && $ab_res->num_rows > 0) {
        $row = $ab_res->fetch_assoc();
        $haystack = ($row['title'] ?? '') . ' ' . ($row['content'] ?? '');
        if (stripos($haystack, 'Rancho International') === false && stripos($haystack, 'synthetic leather') === false) {
            $about_record = $row;
        }
    }
}

// 2. Dynamic Extra About Sections from `about_sections` table (auto-skips old dummy "Krish Polymers" data)
$extra_about_sections = [];
if ($db instanceof mysqli) {
    $sec_res = @$db->query("SELECT title, content, image_url FROM about_sections ORDER BY section_order ASC, id ASC");
    if ($sec_res && $sec_res->num_rows > 0) {
        while ($row = $sec_res->fetch_assoc()) {
            $haystack = ($row['title'] ?? '') . ' ' . ($row['content'] ?? '');
            if (stripos($haystack, 'Krish Polymers') === false && stripos($haystack, 'garden hoses') === false) {
                $extra_about_sections[] = $row;
            }
        }
    }
}

// 3. Dynamic Services count & lookup from `products` table
$db_services = function_exists('get_product') ? get_product() : [];
if (!is_array($db_services)) {
    $db_services = [];
}

// 4. Dynamic Testimonials from `testimonials` table (auto-skips old dummy "garden pipe" rows)
$about_testimonials = [];
if ($db instanceof mysqli) {
    $t_res = @$db->query("SELECT client_name, client_title, client_company, client_photo, testimonial_text, rating FROM testimonials ORDER BY featured DESC, display_order ASC, id DESC LIMIT 8");
    if ($t_res && $t_res->num_rows > 0) {
        while ($row = $t_res->fetch_assoc()) {
            if (stripos($row['testimonial_text'], 'garden pipe') === false) {
                $about_testimonials[] = $row;
            }
        }
    }
}
if (empty($about_testimonials)) {
    $about_testimonials = [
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
            'testimonial_text' => 'Web design modern, fast aur mobile friendly hai. Exactly wahi deliver kiya jo discuss hua tha. Very satisfied with the outcome.',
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

// Resolve About Hero Image safely
$about_main_img = $base . 'assets/img/about/aobut_img3.jpg';
if (!empty($about_record['image_url'])) {
    $cand = ltrim($about_record['image_url'], '/');
    if (file_exists(__DIR__ . '/' . $cand)) {
        $about_main_img = $base . dwt_about_encode_path($cand);
    } elseif (file_exists(__DIR__ . '/admin/' . $cand)) {
        $about_main_img = $base . 'admin/' . dwt_about_encode_path($cand);
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>About Us - Digital Web Trackers | #1 Digital Marketing &amp; IT Agency in Delhi NCR</title>
    <meta name="description" content="Digital Web Trackers is a leading Digital Marketing & IT Solutions company in Dwarka, Delhi NCR with 12+ years of experience in web development, SEO, mobile apps, and CRM systems.">
    <meta name="keywords" content="digital marketing agency Dwarka, best IT company Delhi NCR, web development company, app developers, CRM solutions, Digital Web Trackers">

    <!-- Open Graph -->
    <meta property="og:title" content="About Digital Web Trackers | Top IT Service Provider in Delhi NCR">
    <meta property="og:description" content="12+ years of digital excellence. Helping 300+ brands across Delhi NCR and India grow with high-converting websites, SEO, apps & custom CRM.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($base . 'about/', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars($base . 'assets/img/og/about-og-image.jpg', ENT_QUOTES, 'UTF-8') ?>">

    <!-- Canonical -->
    <link rel="canonical" href="<?= htmlspecialchars($base . 'about/', ENT_QUOTES, 'UTF-8') ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= $base ?>assets/img/favicon/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $base ?>assets/img/favicon/apple-touch-icon.png">

    <!-- Dynamic JSON-LD Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "Digital Web Trackers",
        "alternateName": "DWT",
        "url": "<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>",
        "logo": "<?= htmlspecialchars($base . 'assets/img/logo/dwt-logo1.png', ENT_QUOTES, 'UTF-8') ?>",
        "description": "Leading Digital Marketing Agency and IT Service Provider in Dwarka, Delhi NCR",
        "email": "<?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?>",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "<?= htmlspecialchars($office_addr, ENT_QUOTES, 'UTF-8') ?>",
            "addressLocality": "Dwarka, New Delhi",
            "addressRegion": "Delhi",
            "postalCode": "110078",
            "addressCountry": "IN"
        },
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "<?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?>",
            "contactType": "Customer Service",
            "areaServed": "IN",
            "availableLanguage": ["English", "Hindi"]
        },
        "sameAs": [
            "<?= htmlspecialchars($fb_url, ENT_QUOTES, 'UTF-8') ?>",
            "<?= htmlspecialchars($tw_url, ENT_QUOTES, 'UTF-8') ?>",
            "<?= htmlspecialchars($li_url, ENT_QUOTES, 'UTF-8') ?>",
            "<?= htmlspecialchars($ig_url, ENT_QUOTES, 'UTF-8') ?>"
        ]
    }
    </script>

    <?php include 'links.php'; ?>

    <!-- Modern Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN ABOUT PAGE (SCOPED)
           ========================================================= */
        :root {
            --dwt-primary: #6338F6;
            --dwt-primary-dark: #4C23D8;
            --dwt-secondary: #8B5CF6;
            --dwt-accent: #06B6D4;
            --dwt-dark: #090B16;
            --dwt-dark-2: #11152B;
            --dwt-dark-card: rgba(255, 255, 255, 0.045);
            --dwt-light-bg: #F6F7FC;
            --dwt-white: #FFFFFF;
            --dwt-text: #0F172A;
            --dwt-muted: #526077;
            --dwt-border: rgba(15, 23, 42, 0.09);
            --dwt-border-dark: rgba(255, 255, 255, 0.11);
            --dwt-gradient: linear-gradient(135deg, #6338F6 0%, #8B5CF6 55%, #06B6D4 100%);
            --dwt-shadow-sm: 0 10px 30px rgba(15, 23, 42, 0.06);
            --dwt-shadow-lg: 0 24px 60px rgba(15, 23, 42, 0.14);
            --dwt-ease: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .dwt-about-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--dwt-text);
            background: var(--dwt-white);
            overflow-x: hidden;
        }

        .dwt-about-page h1,
        .dwt-about-page h2,
        .dwt-about-page h3,
        .dwt-about-page h4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        .dwt-sec {
            padding: 92px 0;
            position: relative;
        }

        .dwt-sec-dark {
            background: var(--dwt-dark);
            color: #FFFFFF;
        }

        .dwt-sec-soft {
            background: var(--dwt-light-bg);
        }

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
            font-size: clamp(2rem, 3.5vw, 2.95rem);
            font-weight: 800;
            margin-bottom: 16px;
            color: var(--dwt-text);
        }

        .dwt-sec-dark .dwt-heading {
            color: #FFFFFF;
        }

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

        .dwt-sec-dark .dwt-lead {
            color: #94A3B8;
        }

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
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
        }

        .dwt-btn-glass:hover {
            background: rgba(255, 255, 255, 0.16);
            transform: translateY(-3px);
        }

        /* Scroll Reveal */
        [data-reveal] {
            opacity: 0;
            transform: translateY(26px);
            transition: opacity 0.7s cubic-bezier(0.22, 1, 0.36, 1), transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
        }

        [data-reveal="left"] { transform: translateX(-28px); }
        [data-reveal="right"] { transform: translateX(28px); }
        [data-reveal].is-visible { opacity: 1; transform: translate(0, 0); }

        /* =========================================================
           1. PAGE HERO / BREADCRUMB
           ========================================================= */
        .dwt-page-hero {
            background: radial-gradient(circle at 18% 22%, rgba(99, 56, 246, 0.34), transparent 44%),
                        radial-gradient(circle at 84% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 96px 0 88px;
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
            margin-bottom: 20px;
        }

        .dwt-breadcrumb-pill a {
            color: #A5B4FC !important;
            text-decoration: none !important;
            font-weight: 600;
        }

        .dwt-breadcrumb-pill a:hover { color: #FFFFFF !important; }

        .dwt-page-title {
            font-size: clamp(2.4rem, 4.6vw, 3.85rem);
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 18px;
        }

        .dwt-page-sub {
            font-size: 1.08rem;
            line-height: 1.75;
            color: #CBD5E1;
            max-width: 680px;
            margin: 0 auto;
        }

        /* =========================================================
           2. WHO WE ARE + MISSION / VISION / VALUES
           ========================================================= */
        .dwt-story-visual {
            position: relative;
            padding: 0 18px 28px 18px;
        }

        .dwt-story-frame {
            position: relative;
            border-radius: 26px;
            overflow: hidden;
            box-shadow: var(--dwt-shadow-lg);
            border: 1px solid var(--dwt-border);
            background: #0F172A;
        }

        .dwt-story-frame img {
            width: 100%;
            height: 510px;
            object-fit: cover;
            display: block;
            transition: transform 0.7s ease;
        }

        .dwt-story-frame:hover img {
            transform: scale(1.04);
        }

        .dwt-rank-badge {
            position: absolute;
            left: 0;
            bottom: 0;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            padding: 18px 24px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 20px 44px rgba(99, 56, 246, 0.42);
            max-width: 310px;
        }

        .dwt-rank-icon {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            background: rgba(255, 255, 255, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .dwt-since-badge {
            position: absolute;
            top: 22px;
            right: 0;
            background: rgba(9, 11, 22, 0.9);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(139, 92, 246, 0.35);
            color: #FFFFFF;
            padding: 14px 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
        }

        .dwt-since-badge strong {
            display: block;
            font-size: 1.5rem;
            font-weight: 800;
            color: #38BDF8;
            line-height: 1.1;
        }

        .dwt-since-badge span {
            font-size: 11.5px;
            color: #CBD5E1;
            font-weight: 600;
        }

        /* Tabs */
        .dwt-tabs-bar {
            display: inline-flex;
            flex-wrap: wrap;
            background: #EEF2FF;
            padding: 5px;
            border-radius: 14px;
            gap: 6px;
            margin: 26px 0 20px;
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
            box-shadow: 0 6px 16px rgba(99, 56, 246, 0.15);
        }

        .dwt-tab-panel {
            display: none;
            animation: dwtFadeTab 0.35s ease;
        }

        .dwt-tab-panel.active { display: block; }

        @keyframes dwtFadeTab {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dwt-checklist {
            list-style: none;
            padding: 0;
            margin: 14px 0 0;
            display: grid;
            gap: 10px;
        }

        .dwt-checklist li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 0.94rem;
            color: var(--dwt-text);
        }

        .dwt-checklist i {
            color: var(--dwt-primary);
            margin-top: 4px;
            flex-shrink: 0;
        }

        .dwt-why-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 26px;
            padding: 20px;
            border-radius: 18px;
            background: var(--dwt-light-bg);
            border: 1px solid var(--dwt-border);
        }

        .dwt-why-item {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--dwt-text);
        }

        .dwt-why-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(99, 56, 246, 0.12);
            color: var(--dwt-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* =========================================================
           3. ACHIEVEMENTS / STATS BAND (DARK)
           ========================================================= */
        .dwt-stats-band {
            background: radial-gradient(circle at 15% 50%, rgba(99, 56, 246, 0.26), transparent 44%),
                        radial-gradient(circle at 85% 50%, rgba(6, 182, 212, 0.2), transparent 44%),
                        #080A16;
            padding: 84px 0;
            color: #FFFFFF;
            position: relative;
        }

        .dwt-stat-card {
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 22px;
            padding: 34px 22px;
            text-align: center;
            transition: var(--dwt-ease);
            height: 100%;
        }

        .dwt-stat-card:hover {
            transform: translateY(-6px);
            background: rgba(99, 56, 246, 0.14);
            border-color: rgba(139, 92, 246, 0.5);
        }

        .dwt-stat-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 18px;
            border-radius: 18px;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            font-size: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 12px 26px rgba(99, 56, 246, 0.35);
        }

        .dwt-stat-num {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 2.55rem;
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 6px;
            line-height: 1;
        }

        .dwt-stat-label {
            font-size: 0.92rem;
            color: #CBD5E1;
            font-weight: 500;
        }

        /* =========================================================
           4. CORE SOLUTIONS VIDEO CARDS
           ========================================================= */
        .dwt-video-card {
            position: relative;
            border-radius: 22px;
            overflow: hidden;
            height: 350px;
            background: #0F172A;
            box-shadow: var(--dwt-shadow-sm);
            transition: var(--dwt-ease);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        .dwt-video-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 26px 56px rgba(15, 23, 42, 0.22);
        }

        .dwt-video-card video {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.7s ease;
        }

        .dwt-video-card:hover video { transform: scale(1.07); }

        .dwt-video-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(9, 11, 22, 0.16) 0%, rgba(9, 11, 22, 0.68) 52%, rgba(9, 11, 22, 0.96) 100%);
            transition: var(--dwt-ease);
        }

        .dwt-video-card:hover .dwt-video-overlay {
            background: linear-gradient(180deg, rgba(76, 35, 216, 0.32) 0%, rgba(9, 11, 22, 0.85) 50%, rgba(9, 11, 22, 0.98) 100%);
        }

        .dwt-video-body {
            position: relative;
            z-index: 2;
            padding: 26px;
            color: #FFFFFF;
        }

        .dwt-card-badge {
            display: inline-flex;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            font-size: 11.5px;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .dwt-video-body h3 {
            font-size: 1.38rem;
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 8px;
        }

        .dwt-video-body p {
            font-size: 0.9rem;
            color: #CBD5E1;
            line-height: 1.6;
            margin-bottom: 14px;
        }

        .dwt-card-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #A5B4FC !important;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none !important;
            transition: var(--dwt-ease);
        }

        .dwt-video-card:hover .dwt-card-link {
            color: #FFFFFF !important;
            gap: 12px;
        }

        /* =========================================================
           5. EXPERT TEAM SECTION (NO BROKEN IMAGES EVER)
           ========================================================= */
        .dwt-team-card {
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid var(--dwt-border-dark);
            border-radius: 24px;
            padding: 30px 26px;
            transition: var(--dwt-ease);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .dwt-team-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--dwt-gradient);
            opacity: 0.7;
            transition: opacity 0.3s ease;
        }

        .dwt-team-card:hover {
            transform: translateY(-7px);
            background: rgba(99, 56, 246, 0.12);
            border-color: rgba(139, 92, 246, 0.5);
        }

        .dwt-team-avatar {
            width: 82px;
            height: 82px;
            border-radius: 20px;
            background: var(--dwt-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.7rem;
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 20px;
            overflow: hidden;
            box-shadow: 0 14px 30px rgba(99, 56, 246, 0.35);
        }

        .dwt-team-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .dwt-team-role {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #38BDF8;
            margin-bottom: 6px;
        }

        .dwt-team-card h3 {
            font-size: 1.35rem;
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 10px;
        }

        .dwt-team-card p {
            font-size: 0.92rem;
            color: #94A3B8;
            line-height: 1.65;
            margin-bottom: 18px;
        }

        .dwt-skill-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 20px;
        }

        .dwt-skill-tags span {
            font-size: 11.5px;
            font-weight: 600;
            color: #E2E8F0;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            padding: 4px 10px;
            border-radius: 999px;
        }

        .dwt-team-socials {
            display: flex;
            gap: 8px;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .dwt-team-socials a {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.07);
            color: #CBD5E1 !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none !important;
            transition: var(--dwt-ease);
        }

        .dwt-team-socials a:hover {
            background: var(--dwt-gradient);
            color: #FFFFFF !important;
            transform: translateY(-2px);
        }

        /* =========================================================
           6. DYNAMIC TESTIMONIALS CAROUSEL (OVERFLOW LOCKED)
           ========================================================= */
        .dwt-about-tst-swiper {
            overflow: hidden !important;
            position: relative;
            width: 100%;
            padding: 8px 4px 16px;
        }

        .dwt-about-tst-swiper .swiper-wrapper {
            display: flex;
            box-sizing: content-box;
        }

        .dwt-about-tst-swiper .swiper-slide {
            height: auto;
            box-sizing: border-box;
        }

        .dwt-tst-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 22px;
            padding: 30px;
            box-shadow: var(--dwt-shadow-sm);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: var(--dwt-ease);
        }

        .dwt-tst-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--dwt-shadow-lg);
            border-color: rgba(99, 56, 246, 0.3);
        }

        .dwt-tst-stars {
            color: #F59E0B;
            font-size: 14px;
            display: flex;
            gap: 4px;
            margin-bottom: 16px;
        }

        .dwt-tst-text {
            font-size: 0.98rem;
            line-height: 1.75;
            color: var(--dwt-text);
            margin-bottom: 24px;
        }

        .dwt-tst-author {
            display: flex;
            align-items: center;
            gap: 13px;
            padding-top: 16px;
            border-top: 1px solid var(--dwt-border);
        }

        .dwt-tst-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .dwt-tst-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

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

        .dwt-slider-nav:hover {
            background: var(--dwt-primary);
            border-color: var(--dwt-primary);
            color: #FFFFFF;
        }

        /* =========================================================
           7. FINAL CTA BANNER
           ========================================================= */
        .dwt-cta-box {
            background: radial-gradient(circle at 82% 22%, rgba(6, 182, 212, 0.3), transparent 46%),
                        radial-gradient(circle at 18% 78%, rgba(139, 92, 246, 0.36), transparent 46%),
                        linear-gradient(135deg, #0D1024 0%, #1B154A 100%);
            border-radius: 28px;
            padding: 60px 44px;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 28px;
            box-shadow: 0 28px 65px rgba(15, 23, 42, 0.22);
        }

        /* Responsive */
        @media (max-width: 991px) {
            .dwt-sec { padding: 70px 0; }
            .dwt-story-frame img { height: 390px; }
            .dwt-cta-box { padding: 44px 28px; }
        }

        @media (max-width: 767px) {
            .dwt-page-hero { padding: 72px 0 64px; }
            .dwt-story-visual { padding: 0 0 24px 0; }
            .dwt-story-frame img { height: 320px; }
            .dwt-why-grid { grid-template-columns: 1fr; }
            .dwt-rank-badge { position: static; margin-top: 14px; max-width: 100%; }
            .dwt-since-badge { top: 14px; right: 14px; padding: 10px 14px; }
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
        <?php include_once 'includes/header.php'; ?>

        <main class="dwt-about-page">

            <!-- ===================================================
                 1. MODERN PAGE HERO & BREADCRUMB
                 =================================================== -->
            <section class="dwt-page-hero text-center">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill" data-reveal>
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>About Us</span>
                    </div>
                    <h1 class="dwt-page-title" data-reveal>
                        About <span class="dwt-grad-text">Digital Web Trackers</span>
                    </h1>
                    <p class="dwt-page-sub" data-reveal>
                        Since 2013, we have been helping ambitious businesses in Dwarka, Delhi NCR &amp; across India build high-performing websites, top-ranking SEO ecosystems, mobile apps, and scalable CRM software.
                    </p>
                </div>
            </section>

            <!-- ===================================================
                 2. COMPANY STORY + MISSION / VISION / VALUES
                 =================================================== -->
            <section class="dwt-sec">
                <div class="container">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-6" data-reveal="left">
                            <div class="dwt-story-visual">
                                <div class="dwt-story-frame">
                                    <img src="<?= htmlspecialchars($about_main_img, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="Digital Web Trackers Team - Best Digital Marketing Agency in Delhi NCR">
                                </div>

                                <div class="dwt-since-badge">
                                    <strong>Est. 2013</strong>
                                    <span>12+ Years Strong</span>
                                </div>

                                <div class="dwt-rank-badge">
                                    <div class="dwt-rank-icon">
                                        <i class="fas fa-award"></i>
                                    </div>
                                    <div>
                                        <strong style="display:block;font-size:1rem;line-height:1.2;">#1 Digital Marketing Agency</strong>
                                        <small style="opacity:0.9;font-size:12.5px;">Trusted IT Partner in Delhi NCR &bull; <?= date('Y') ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6" data-reveal="right">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> We Are Digital Web Trackers &bull; Top IT Agency
                            </div>
                            <h2 class="dwt-heading">
                                <?php if (!empty($about_record['title'])): ?>
                                    <?= htmlspecialchars($about_record['title'], ENT_QUOTES, 'UTF-8') ?>
                                <?php else: ?>
                                    Choose The <span class="dwt-grad-text">#1 Digital Marketing &amp; IT Company</span> in Delhi NCR
                                <?php endif; ?>
                            </h2>

                            <?php if (!empty($about_record['content'])): ?>
                                <div class="dwt-lead mb-3">
                                    <?= $about_record['content'] ?>
                                </div>
                            <?php else: ?>
                                <p class="dwt-lead">
                                    As the leading digital marketing agency in Dwarka and Delhi NCR, we deliver transformative web engineering, SEO, mobile app development, and custom CRM solutions that turn digital visibility into measurable revenue.
                                </p>
                            <?php endif; ?>

                            <!-- Interactive Mission / Vision / Values Tabs -->
                            <div class="dwt-tabs-bar" role="tablist">
                                <button type="button" class="dwt-tab-btn active" data-tab-target="dwt-tab-mission">Our Mission</button>
                                <button type="button" class="dwt-tab-btn" data-tab-target="dwt-tab-vision">Our Vision</button>
                                <button type="button" class="dwt-tab-btn" data-tab-target="dwt-tab-values">Our Values</button>
                            </div>

                            <div id="dwt-tab-mission" class="dwt-tab-panel active">
                                <p style="color:var(--dwt-muted);line-height:1.75;margin-bottom:8px;">
                                    To empower startups, SMEs, and B2B enterprises across Delhi NCR with high-speed websites, ROI-focused digital marketing, and custom software that accelerate sustainable growth.
                                </p>
                                <ul class="dwt-checklist">
                                    <li><i class="fas fa-check-circle"></i> Deliver <strong>result-driven SEO, PPC &amp; Social Media</strong> campaigns</li>
                                    <li><i class="fas fa-check-circle"></i> Build <strong>clean, scalable PHP, WordPress &amp; App</strong> architectures</li>
                                    <li><i class="fas fa-check-circle"></i> Maintain <strong>transparent reporting &amp; long-term client partnerships</strong></li>
                                </ul>
                            </div>

                            <div id="dwt-tab-vision" class="dwt-tab-panel">
                                <p style="color:var(--dwt-muted);line-height:1.75;margin-bottom:8px;">
                                    To be India's most trusted digital growth and IT engineering partner — known for pairing creative clarity with measurable business outcomes.
                                </p>
                                <ul class="dwt-checklist">
                                    <li><i class="fas fa-check-circle"></i> Set the benchmark for <strong>digital excellence nationwide</strong></li>
                                    <li><i class="fas fa-check-circle"></i> Pioneer <strong>AI-assisted performance marketing &amp; automation</strong></li>
                                    <li><i class="fas fa-check-circle"></i> Help traditional Indian businesses <strong>scale smoothly online</strong></li>
                                </ul>
                            </div>

                            <div id="dwt-tab-values" class="dwt-tab-panel">
                                <p style="color:var(--dwt-muted);line-height:1.75;margin-bottom:8px;">
                                    Our culture is built on four non-negotiables that guide every pixel we design and every line of code we deploy:
                                </p>
                                <ul class="dwt-checklist">
                                    <li><i class="fas fa-check-circle"></i> <strong>Innovation First:</strong> Modern stacks, clean UX, zero bloat</li>
                                    <li><i class="fas fa-check-circle"></i> <strong>Total Integrity:</strong> Clear timelines, honest pricing, real metrics</li>
                                    <li><i class="fas fa-check-circle"></i> <strong>ROI Obsession:</strong> Every campaign is measured on leads &amp; revenue</li>
                                    <li><i class="fas fa-check-circle"></i> <strong>Client-Centric Support:</strong> Fast response from our Delhi NCR team</li>
                                </ul>
                            </div>

                            <!-- Why Choose Highlights -->
                            <div class="dwt-why-grid">
                                <div class="dwt-why-item">
                                    <span class="dwt-why-icon"><i class="fas fa-trophy"></i></span>
                                    <span>#1 Agency in Delhi NCR</span>
                                </div>
                                <div class="dwt-why-item">
                                    <span class="dwt-why-icon"><i class="fas fa-users"></i></span>
                                    <span>300+ Happy Clients</span>
                                </div>
                                <div class="dwt-why-item">
                                    <span class="dwt-why-icon"><i class="fas fa-layer-group"></i></span>
                                    <span>500+ Projects Delivered</span>
                                </div>
                                <div class="dwt-why-item">
                                    <span class="dwt-why-icon"><i class="fab fa-google"></i></span>
                                    <span>Google Certified Partner</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-3 mt-4">
                                <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">
                                    Partner With Us <i class="fas fa-arrow-right"></i>
                                </a>
                                <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                                   class="dwt-btn" style="background:#ECFDF5;color:#065F46 !important;border:1px solid #A7F3D0;">
                                    <i class="fab fa-whatsapp" style="color:#16A34A;font-size:17px;"></i> Chat on WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Optional Extra Dynamic Sections from `about_sections` DB table -->
            <?php if (!empty($extra_about_sections)): ?>
                <section class="dwt-sec dwt-sec-soft" style="padding-top:64px;padding-bottom:64px;">
                    <div class="container">
                        <?php foreach ($extra_about_sections as $idx => $sec):
                            $sec_img = '';
                            if (!empty($sec['image_url'])) {
                                $cand = ltrim($sec['image_url'], '/');
                                if (file_exists(__DIR__ . '/' . $cand)) {
                                    $sec_img = $base . dwt_about_encode_path($cand);
                                } elseif (file_exists(__DIR__ . '/admin/' . $cand)) {
                                    $sec_img = $base . 'admin/' . dwt_about_encode_path($cand);
                                }
                            }
                        ?>
                            <div class="row align-items-center gy-4 <?= $idx > 0 ? 'mt-5' : '' ?>">
                                <div class="col-lg-<?= $sec_img ? '7' : '12' ?> <?= ($idx % 2 === 1 && $sec_img) ? 'order-lg-2' : '' ?>" data-reveal>
                                    <h3 class="dwt-heading" style="font-size:clamp(1.6rem,2.6vw,2.2rem);">
                                        <?= htmlspecialchars($sec['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <div class="dwt-lead">
                                        <?= nl2br(htmlspecialchars($sec['content'], ENT_QUOTES, 'UTF-8')) ?>
                                    </div>
                                </div>
                                <?php if ($sec_img): ?>
                                    <div class="col-lg-5 <?= ($idx % 2 === 1) ? 'order-lg-1' : '' ?>" data-reveal>
                                        <img src="<?= htmlspecialchars($sec_img, ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars($sec['title'], ENT_QUOTES, 'UTF-8') ?>"
                                             class="img-fluid rounded-4 shadow-sm">
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- ===================================================
                 3. ACHIEVEMENTS & IMPACT COUNTERS
                 =================================================== -->
            <section class="dwt-stats-band">
                <div class="container">
                    <div class="text-center mx-auto mb-5" style="max-width:650px;" data-reveal>
                        <div class="dwt-eyebrow" style="background:rgba(139,92,246,0.18);color:#C4B5FD;border:1px solid rgba(139,92,246,0.32);">
                            <span class="dwt-eyebrow-dot"></span> Our Track Record
                        </div>
                        <h2 class="dwt-heading text-white">Numbers That Reflect Our <span class="dwt-grad-text">Commitment</span></h2>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-3 col-md-6 col-6" data-reveal>
                            <div class="dwt-stat-card">
                                <div class="dwt-stat-icon"><i class="fas fa-smile-beam"></i></div>
                                <div class="dwt-stat-num"><span data-count="300">0</span>+</div>
                                <div class="dwt-stat-label">Satisfied Customers</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-6" data-reveal>
                            <div class="dwt-stat-card">
                                <div class="dwt-stat-icon"><i class="fas fa-users-cog"></i></div>
                                <div class="dwt-stat-num"><span data-count="12">0</span>+</div>
                                <div class="dwt-stat-label">Years Experience</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-6" data-reveal>
                            <div class="dwt-stat-card">
                                <div class="dwt-stat-icon"><i class="fas fa-rocket"></i></div>
                                <div class="dwt-stat-num"><span data-count="500">0</span>+</div>
                                <div class="dwt-stat-label">Projects Completed</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-6" data-reveal>
                            <div class="dwt-stat-card">
                                <div class="dwt-stat-icon"><i class="fas fa-trophy"></i></div>
                                <div class="dwt-stat-num"><span data-count="6">0</span>+</div>
                                <div class="dwt-stat-label">Industry Awards</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 4. CORE SOLUTIONS (INTERACTIVE VIDEO CARDS)
                 =================================================== -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="row align-items-end mb-5 gy-3">
                        <div class="col-lg-7" data-reveal="left">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> #1 IT Service Provider in Dwarka &amp; Delhi NCR
                            </div>
                            <h2 class="dwt-heading mb-0">What We Do <span class="dwt-grad-text">Best</span></h2>
                        </div>
                        <div class="col-lg-5" data-reveal="right">
                            <p class="dwt-lead">
                                Full-stack web development, mobile apps, CRM engineering, and Google-certified digital marketing — tailored for measurable business growth.
                            </p>
                        </div>
                    </div>

                    <?php
                    $core_solutions = [
                        [
                            'badge' => 'Growth & ROI',
                            'title' => 'Digital Marketing',
                            'desc'  => 'SEO, Google Ads (PPC), Social Media Management & Content Marketing engineered for maximum lead ROI.',
                            'video' => 'assets/img/services/digital_marketing.mp4',
                            'link'  => 'service-details/digital-web-trackers-digital-marketing-services'
                        ],
                        [
                            'badge' => 'Web Engineering',
                            'title' => 'Website Development',
                            'desc'  => 'Responsive, SEO-ready corporate sites, custom PHP/MySQL platforms, and high-converting e-commerce stores.',
                            'video' => 'assets/img/services/web_development2.mp4',
                            'link'  => 'service-details/digital-web-trackers-website-design-development'
                        ],
                        [
                            'badge' => 'iOS & Android',
                            'title' => 'App Development',
                            'desc'  => 'Scalable native and cross-platform mobile applications built for performance and smooth user retention.',
                            'video' => 'assets/img/services/app_development.mp4',
                            'link'  => 'service-details/digital-web-trackers-mobile-app-development'
                        ],
                        [
                            'badge' => 'Automation',
                            'title' => 'CRM Solutions',
                            'desc'  => 'Custom CRM & ERP development, Salesforce setup, and Zoho integrations to streamline operations.',
                            'video' => 'assets/img/services/crm_solutions.mp4',
                            'link'  => 'service-details/digital-web-trackers-custom-software-development'
                        ],
                        [
                            'badge' => 'Product Design',
                            'title' => 'UI/UX Design',
                            'desc'  => 'User-centered interfaces, wireframes, and conversion-first design systems that elevate brand trust.',
                            'video' => 'assets/img/services/v1.mp4',
                            'link'  => 'service-details/digital-web-trackers-ui-ux-design-services'
                        ],
                        [
                            'badge' => 'Infrastructure',
                            'title' => 'IT Consulting',
                            'desc'  => 'Complete IT roadmap planning, server/cloud optimization, security hardening, and technical support.',
                            'video' => 'assets/img/services/it_consulting.mp4',
                            'link'  => 'service-details/digital-web-trackers-digital-marketing-services'
                        ]
                    ];
                    ?>

                    <div class="row g-4">
                        <?php foreach ($core_solutions as $sol): ?>
                            <div class="col-lg-4 col-md-6" data-reveal>
                                <div class="dwt-video-card">
                                    <video autoplay muted loop playsinline preload="metadata">
                                        <source src="<?= $base . $sol['video'] ?>" type="video/mp4">
                                    </video>
                                    <div class="dwt-video-overlay"></div>
                                    <div class="dwt-video-body">
                                        <span class="dwt-card-badge"><?= $sol['badge'] ?></span>
                                        <h3><?= $sol['title'] ?></h3>
                                        <p><?= $sol['desc'] ?></p>
                                        <a href="<?= $base . $sol['link'] ?>" class="dwt-card-link">
                                            Explore Service <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="text-center mt-5" data-reveal>
                        <a href="<?= $base ?>our-services.php" class="dwt-btn dwt-btn-primary">
                            View All <?= count($db_services) > 0 ? count($db_services) . '+' : '' ?> Dynamic Services <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 5. EXPERT LEADERSHIP TEAM (GRACEFUL PHOTO FALLBACK)
                 =================================================== -->
            <section class="dwt-sec dwt-sec-dark">
                <div class="container">
                    <div class="row align-items-end mb-5 gy-3">
                        <div class="col-lg-7" data-reveal="left">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> People Behind The Work
                            </div>
                            <h2 class="dwt-heading mb-0">Meet Our <span class="dwt-grad-text">Expert Team</span></h2>
                        </div>
                        <div class="col-lg-5" data-reveal="right">
                            <p class="dwt-lead">
                                Designers, full-stack engineers, and certified performance marketers collaborating closely to build reliable digital products.
                            </p>
                        </div>
                    </div>

                    <?php
                    $team_members = [
                        [
                            'name'   => 'Rajesh Sharma',
                            'role'   => 'Chief Technology Officer',
                            'bio'    => '12+ years leading enterprise web architecture, custom CRM engineering, and high-availability cloud deployments.',
                            'img'    => 'assets/img/team/team1.png',
                            'skills' => ['System Architecture', 'PHP & MySQL', 'CRM / ERP'],
                            'li'     => $li_url,
                            'tw'     => $tw_url
                        ],
                        [
                            'name'   => 'Priya Patel',
                            'role'   => 'UI/UX Design Lead',
                            'bio'    => 'Specializes in conversion-driven product design, mobile-first design systems, and brand identity refresh.',
                            'img'    => 'assets/img/team/team3.png',
                            'skills' => ['UI/UX Systems', 'Prototyping', 'CRO Design'],
                            'li'     => $li_url,
                            'tw'     => $tw_url
                        ],
                        [
                            'name'   => 'Arjun Kumar',
                            'role'   => 'Senior Full Stack Developer',
                            'bio'    => 'Expert in scalable web applications, REST APIs, performance optimization, and modern front-end frameworks.',
                            'img'    => 'assets/img/team/team2.png',
                            'skills' => ['Full Stack', 'MERN & PHP', 'Core Web Vitals'],
                            'li'     => $li_url,
                            'tw'     => $tw_url
                        ]
                    ];
                    ?>

                    <div class="row g-4">
                        <?php foreach ($team_members as $m):
                            $has_photo = file_exists(__DIR__ . '/' . $m['img']);
                        ?>
                            <div class="col-lg-4 col-md-6" data-reveal>
                                <div class="dwt-team-card">
                                    <div>
                                        <div class="dwt-team-avatar">
                                            <?php if ($has_photo): ?>
                                                <img src="<?= $base . $m['img'] ?>" alt="<?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?php else: ?>
                                                <?= dwt_initials($m['name']) ?>
                                            <?php endif; ?>
                                        </div>
                                        <span class="dwt-team-role"><?= htmlspecialchars($m['role'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <h3><?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <p><?= htmlspecialchars($m['bio'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <div class="dwt-skill-tags">
                                            <?php foreach ($m['skills'] as $sk): ?>
                                                <span><?= htmlspecialchars($sk, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="dwt-team-socials">
                                        <a href="<?= htmlspecialchars($m['li'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                        <a href="<?= htmlspecialchars($m['tw'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                                        <a href="<?= $base ?>contact.php" aria-label="Connect"><i class="fas fa-envelope"></i></a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 6. DYNAMIC CLIENT TESTIMONIALS (OVERFLOW SAFE)
                 =================================================== -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
                        <div data-reveal="left">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Client Reviews
                            </div>
                            <h2 class="dwt-heading mb-0">Trusted by <span class="dwt-grad-text">300+ Happy Clients</span></h2>
                        </div>
                        <div class="d-flex gap-2" data-reveal="right">
                            <button type="button" class="dwt-slider-nav dwt-atst-prev" aria-label="Previous Review">
                                <i class="fas fa-arrow-left"></i>
                            </button>
                            <button type="button" class="dwt-slider-nav dwt-atst-next" aria-label="Next Review">
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <div class="swiper swiper-container dwt-about-tst-swiper" data-reveal>
                        <div class="swiper-wrapper">
                            <?php foreach ($about_testimonials as $t):
                                $photo_rel = trim($t['client_photo'] ?? '');
                                $photo_url = '';
                                if ($photo_rel !== '') {
                                    if (strpos($photo_rel, 'http') === 0) {
                                        $photo_url = $photo_rel;
                                    } elseif (file_exists(__DIR__ . '/' . ltrim($photo_rel, '/'))) {
                                        $photo_url = $base . dwt_about_encode_path($photo_rel);
                                    } elseif (file_exists(__DIR__ . '/admin/assets/img/uploads/' . ltrim($photo_rel, '/'))) {
                                        $photo_url = $base . 'admin/assets/img/uploads/' . dwt_about_encode_path($photo_rel);
                                    }
                                }
                                $stars = max(1, min(5, (int)($t['rating'] ?? 5)));
                                $subtitle = trim(($t['client_title'] ?? '') . (!empty($t['client_company']) ? ', ' . $t['client_company'] : ''), ', ');
                            ?>
                                <div class="swiper-slide">
                                    <div class="dwt-tst-card">
                                        <div>
                                            <div class="dwt-tst-stars">
                                                <?php for ($s = 0; $s < $stars; $s++): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <p class="dwt-tst-text">"<?= htmlspecialchars($t['testimonial_text'], ENT_QUOTES, 'UTF-8') ?>"</p>
                                        </div>
                                        <div class="dwt-tst-author">
                                            <div class="dwt-tst-avatar">
                                                <?php if ($photo_url !== ''): ?>
                                                    <img src="<?= htmlspecialchars($photo_url, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?php else: ?>
                                                    <?= dwt_initials($t['client_name']) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <strong class="d-block" style="color:var(--dwt-text);font-size:15px;">
                                                    <?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?>
                                                </strong>
                                                <small style="color:var(--dwt-muted);font-size:12.5px;">
                                                    <?= htmlspecialchars($subtitle ?: 'Verified Client', ENT_QUOTES, 'UTF-8') ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 7. FINAL CTA BANNER
                 =================================================== -->
            <section class="dwt-sec" style="padding:72px 0 92px;">
                <div class="container">
                    <div class="dwt-cta-box" data-reveal>
                        <div style="max-width:640px;">
                            <div class="dwt-eyebrow" style="background:rgba(255,255,255,0.12);color:#E0E7FF;">
                                <span class="dwt-eyebrow-dot"></span> Ready To Grow?
                            </div>
                            <h2 class="text-white mb-2" style="font-size:clamp(1.8rem,3.4vw,2.65rem);font-weight:800;">
                                Looking for the Best IT &amp; Digital Marketing Partner?
                            </h2>
                            <p class="mb-0" style="color:#CBD5E1;font-size:1.02rem;">
                                Share your goals with our Dwarka, Delhi NCR team and receive a free strategy &amp; quote within 2 hours.
                            </p>
                        </div>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">
                                Get Free Quote <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                                <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:18px;"></i> WhatsApp Us
                            </a>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <?php include_once 'includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Scroll Reveal Animations
            const revealEls = document.querySelectorAll('[data-reveal]');
            if ('IntersectionObserver' in window) {
                const io = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
                revealEls.forEach(el => io.observe(el));
            } else {
                revealEls.forEach(el => el.classList.add('is-visible'));
            }

            // 2. Animated Counters (trigger when visible)
            const counters = document.querySelectorAll('[data-count]');
            const runCounter = (el) => {
                const target = parseInt(el.getAttribute('data-count'), 10);
                let current = 0;
                const step = Math.max(1, Math.ceil(target / 45));
                const tick = () => {
                    current += step;
                    if (current >= target) {
                        el.textContent = target;
                    } else {
                        el.textContent = current;
                        requestAnimationFrame(tick);
                    }
                };
                tick();
            };

            if ('IntersectionObserver' in window) {
                const cio = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            runCounter(entry.target);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.35 });
                counters.forEach(c => cio.observe(c));
            } else {
                counters.forEach(runCounter);
            }

            // 3. Mission / Vision / Values Tabs
            document.querySelectorAll('[data-tab-target]').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('[data-tab-target]').forEach(b => b.classList.remove('active'));
                    document.querySelectorAll('.dwt-tab-panel').forEach(p => p.classList.remove('active'));
                    btn.classList.add('active');
                    const panel = document.getElementById(btn.getAttribute('data-tab-target'));
                    if (panel) panel.classList.add('active');
                });
            });

            // 4. Testimonials Swiper (compatible with legacy swiper.min.js)
            if (typeof Swiper !== 'undefined') {
                new Swiper('.dwt-about-tst-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 24,
                    loop: true,
                    observer: true,
                    observeParents: true,
                    roundLengths: true,
                    watchOverflow: true,
                    autoplay: { delay: 4600, disableOnInteraction: false },
                    navigation: {
                        nextEl: '.dwt-atst-next',
                        prevEl: '.dwt-atst-prev'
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
