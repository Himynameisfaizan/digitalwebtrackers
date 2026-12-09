<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

// Base URL normalization (supports both BASE_URL and $site)
$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

// Detect DB connection variable from config.php
$db = $conn ?? ($con ?? ($mysqli ?? null));

// Helper to safely encode relative image paths (handles spaces in filenames)
function dwt_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

// Clean Contact Values from DB
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$clean_phone   = preg_replace('/\D+/', '', $raw_phone);
$phone_10      = substr($clean_phone, -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $raw_phone);
$clean_wp      = preg_replace('/\D+/', '', $raw_wp);
$wp_10         = substr($clean_wp, -10);
$wa_link       = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I would like a free consultation for my business.');
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');

// Handle Dynamic "Get Free Quote" Form Submission -> saves directly into `inquiries` table
$quote_feedback = '';
$quote_type     = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dwt_quote_submit'])) {
    $q_name    = trim($_POST['q_name'] ?? '');
    $q_email   = trim($_POST['q_email'] ?? '');
    $q_phone   = substr(preg_replace('/\D+/', '', $_POST['q_phone'] ?? ''), -10); // fits varchar(11)
    $q_service = trim($_POST['q_service'] ?? 'Free Consultation Quote');
    $q_message = trim($_POST['q_message'] ?? 'Homepage quick quote inquiry');

    if ($q_name === '' || !filter_var($q_email, FILTER_VALIDATE_EMAIL)) {
        $quote_type     = 'error';
        $quote_feedback = 'Please enter a valid name and email address.';
    } elseif ($db instanceof mysqli) {
        $stmt = $db->prepare("INSERT INTO inquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'new')");
        if ($stmt) {
            $stmt->bind_param('sssss', $q_name, $q_email, $q_phone, $q_service, $q_message);
            if ($stmt->execute()) {
                $quote_type     = 'success';
                $quote_feedback = 'Thank you, ' . htmlspecialchars($q_name, ENT_QUOTES, 'UTF-8') . '! Our team will contact you shortly.';
            } else {
                $quote_type     = 'error';
                $quote_feedback = 'Something went wrong while saving your request. Please call or WhatsApp us directly.';
            }
            $stmt->close();
        }
    } else {
        $quote_type     = 'success';
        $quote_feedback = 'Thank you! Your inquiry has been received.';
    }
}

// Fetch Dynamic Services (reads `services` table first, falls back to `get_product()`)
$ser_pro = [];
if ($db instanceof mysqli) {
    $chk_is = @$db->query("SHOW TABLES LIKE 'services'");
    if ($chk_is && $chk_is->num_rows > 0) {
        $isr = @$db->query("SELECT title AS pro_name, short_desc, image AS pro_img, slug_url FROM services WHERE status = 1 ORDER BY is_featured DESC, display_order ASC, id ASC");
        if ($isr && $isr->num_rows > 0) {
            while ($r = $isr->fetch_assoc()) $ser_pro[] = $r;
        }
    }
}
if (empty($ser_pro) && function_exists('get_product')) {
    $gp = get_product();
    if (is_array($gp)) $ser_pro = $gp;
}

// Fetch Dynamic Testimonials (auto-skips legacy dummy garden pipe rows until DB is updated)
$dynamic_testimonials = [];
if ($db instanceof mysqli) {
    $t_res = @$db->query("SELECT client_name, client_title, client_company, client_photo, testimonial_text, rating FROM testimonials ORDER BY featured DESC, display_order ASC, id DESC LIMIT 6");
    if ($t_res && $t_res->num_rows > 0) {
        while ($row = $t_res->fetch_assoc()) {
            if (stripos($row['testimonial_text'], 'garden pipe') === false) {
                $dynamic_testimonials[] = $row;
            }
        }
    }
}
if (empty($dynamic_testimonials)) {
    $dynamic_testimonials = [
        [
            'client_name'      => 'Rajesh Sharma',
            'client_title'     => 'Owner',
            'client_company'   => 'Spice Route Restaurant, Delhi',
            'client_photo'     => 'assets/img/about/tst1.jpg',
            'testimonial_text' => 'Digital Web Trackers transformed our restaurant\'s online presence in Delhi! Their SEO strategies brought us to page 1 of Google within 3 months. Our reservations increased by 200% and we\'re now top-rated in South Delhi.',
            'rating'           => 5
        ],
        [
            'client_name'      => 'Priya Verma',
            'client_title'     => 'CEO',
            'client_company'   => 'StyleHub Fashion Delhi',
            'client_photo'     => 'assets/img/about/tst2.jpg',
            'testimonial_text' => 'Finding the right digital marketing agency was crucial for our e-commerce brand. Digital Web Trackers grew our online sales by 350% in 6 months through targeted PPC and social media campaigns.',
            'rating'           => 5
        ],
        [
            'client_name'      => 'Arun Mehta',
            'client_title'     => 'Founder',
            'client_company'   => 'TechInnovate Delhi',
            'client_photo'     => 'assets/img/about/tst3.jpg',
            'testimonial_text' => 'They built us a blazing-fast custom website and executed a sharp SEO roadmap for the Delhi NCR market. We secured funding and grew our user base by 500%. Truly unmatched web development expertise.',
            'rating'           => 5
        ],
        [
            'client_name'      => 'Sanjay Kapoor',
            'client_title'     => 'Marketing Director',
            'client_company'   => 'GlobalCorp Delhi',
            'client_photo'     => 'assets/img/about/tst4.jpg',
            'testimonial_text' => 'Working with Digital Web Trackers has been a game-changer for our corporate brand. Their content marketing and local SEO helped us dominate Delhi-NCR search results with transparent reporting.',
            'rating'           => 5
        ]
    ];
}

// Fetch Dynamic Blogs (auto-skips legacy dummy garden pipe rows until DB is updated)
$dynamic_blogs = [];
if ($db instanceof mysqli) {
    $b_res = @$db->query("SELECT id, title, content, slug_url, image, author, created_at FROM blogs WHERE status = 'published' ORDER BY id DESC LIMIT 3");
    if ($b_res && $b_res->num_rows > 0) {
        while ($row = $b_res->fetch_assoc()) {
            if (stripos($row['title'], 'garden pipe') === false) {
                $dynamic_blogs[] = $row;
            }
        }
    }
}
if (empty($dynamic_blogs)) {
    $dynamic_blogs = [
        [
            'title'      => 'How Local SEO Helps Delhi NCR Businesses Rank #1 on Google Maps',
            'slug_url'   => '',
            'image'      => 'assets/img/blog/post_01.jpg',
            'author'     => 'Digital Web Trackers',
            'created_at' => '2026-11-15',
            'excerpt'    => 'Actionable steps to optimize your Google Business Profile, local citations, and landing pages for high-intent local leads.'
        ],
        [
            'title'      => 'Custom PHP vs WordPress: Choosing the Right Stack for Your Business Website',
            'slug_url'   => '',
            'image'      => 'assets/img/blog/post_02.jpg',
            'author'     => 'Digital Web Trackers',
            'created_at' => '2026-11-08',
            'excerpt'    => 'Compare performance, scalability, security, and SEO control to pick the ideal web architecture for long-term growth.'
        ],
        [
            'title'      => 'High-ROI Google Ads Strategies for Indian Startups & Service Brands',
            'slug_url'   => '',
            'image'      => 'assets/img/blog/post_04.jpg',
            'author'     => 'Digital Web Trackers',
            'created_at' => '2026-10-28',
            'excerpt'    => 'Stop burning ad budget—learn how AI-powered bidding, landing page speed, and negative keywords double your conversion rate.'
        ]
    ];
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Digital Web Trackers | Best Digital Marketing & Web Development Agency in Delhi NCR</title>
    <meta name="description" content="Digital Web Trackers is a Google Partner digital marketing, web development, mobile app, and CRM solutions company in Dwarka, Delhi NCR with 12+ years of excellence.">
    <meta property="og:title" content="Digital Web Trackers | Best Digital Marketing & IT Agency in Delhi NCR">
    <meta property="og:description" content="Empowering 300+ brands across India with high-converting websites, SEO, PPC, mobile apps, and custom CRM solutions.">
    <meta property="og:type" content="website">
    <meta name="google-site-verification" content="Pd7PWWPO88Vq3GnS9DfUFgCvohNT60n52bqBNzEl9h0" />

    <?php include 'links.php'; ?>

    <!-- Modern Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Structured Data (LocalBusiness / Agency SEO Schema) -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "ProfessionalService",
        "name": "Digital Web Trackers",
        "url": "<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>",
        "telephone": "<?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?>",
        "email": "<?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?>",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "<?= htmlspecialchars($office_addr, ENT_QUOTES, 'UTF-8') ?>",
            "addressLocality": "New Delhi",
            "addressRegion": "Delhi",
            "addressCountry": "IN"
        }
    }
    </script>

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN REDESIGN SYSTEM (SCOPED)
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
            --dwt-radius: 20px;
            --dwt-transition: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .dwt-main {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--dwt-text);
            overflow-x: hidden;
            background: var(--dwt-white);
        }

        .dwt-main h1, .dwt-main h2, .dwt-main h3, .dwt-main h4, .dwt-main h5 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        .dwt-section {
            padding: 96px 0;
            position: relative;
        }

        .dwt-section-dark {
            background: var(--dwt-dark);
            color: #fff;
        }

        .dwt-section-soft {
            background: var(--dwt-light-bg);
        }

        /* Section Headings */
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

        .dwt-section-dark .dwt-eyebrow {
            background: rgba(139, 92, 246, 0.16);
            color: #C4B5FD;
            border: 1px solid rgba(139, 92, 246, 0.3);
        }

        .dwt-eyebrow-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--dwt-accent);
            box-shadow: 0 0 10px var(--dwt-accent);
        }

        .dwt-heading {
            font-size: clamp(2rem, 3.6vw, 3rem);
            font-weight: 800;
            margin-bottom: 16px;
            color: var(--dwt-text);
        }

        .dwt-section-dark .dwt-heading {
            color: #FFFFFF;
        }

        .dwt-gradient-text {
            background: var(--dwt-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .dwt-lead {
            font-size: 1.05rem;
            line-height: 1.75;
            color: var(--dwt-muted);
            margin-bottom: 0;
        }

        .dwt-section-dark .dwt-lead {
            color: #94A3B8;
        }

        /* Modern Buttons */
        .dwt-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 28px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.02em;
            text-decoration: none !important;
            border: none;
            cursor: pointer;
            transition: var(--dwt-transition);
            position: relative;
            overflow: hidden;
        }

        .dwt-btn-primary {
            background: var(--dwt-gradient);
            color: #FFFFFF !important;
            box-shadow: 0 12px 30px rgba(99, 56, 246, 0.34);
        }

        .dwt-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 18px 40px rgba(99, 56, 246, 0.48);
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

        .dwt-btn-outline {
            background: transparent;
            color: var(--dwt-primary) !important;
            border: 1.5px solid rgba(99, 56, 246, 0.35);
        }

        .dwt-btn-outline:hover {
            background: var(--dwt-primary);
            color: #FFFFFF !important;
            border-color: var(--dwt-primary);
            transform: translateY(-2px);
        }

        /* Scroll Reveal Animation */
        [data-reveal] {
            opacity: 0;
            transform: translateY(28px);
            transition: opacity 0.75s cubic-bezier(0.22, 1, 0.36, 1), transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
        }

        [data-reveal="left"] {
            transform: translateX(-30px);
        }

        [data-reveal="right"] {
            transform: translateX(30px);
        }

        [data-reveal].is-visible {
            opacity: 1;
            transform: translate(0, 0);
        }

        /* =========================================================
           1. HERO SECTION
           ========================================================= */
        .dwt-hero {
            background: radial-gradient(circle at 12% 20%, rgba(99, 56, 246, 0.32), transparent 42%),
                        radial-gradient(circle at 86% 24%, rgba(6, 182, 212, 0.22), transparent 40%),
                        linear-gradient(160deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 135px 0 130px;
            position: relative;
            overflow: hidden;
            color: #FFFFFF;
        }

        .dwt-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: radial-gradient(circle at center, black 40%, transparent 85%);
            pointer-events: none;
        }

        .dwt-hero-title {
            font-size: clamp(2.5rem, 5vw, 4.25rem);
            font-weight: 800;
            color: #FFFFFF;
            line-height: 1.08;
            margin-bottom: 22px;
        }

        .dwt-hero-desc {
            font-size: 1.12rem;
            line-height: 1.75;
            color: #CBD5E1;
            max-width: 580px;
            margin-bottom: 32px;
        }

        .dwt-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 42px;
        }

        .dwt-hero-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 32px;
            padding-top: 28px;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
        }

        .dwt-stat-item h4 {
            font-size: 1.85rem;
            font-weight: 800;
            color: #FFFFFF;
            margin: 0;
        }

        .dwt-stat-item span {
            font-size: 0.85rem;
            color: #94A3B8;
        }

        /* Hero Right Visual */
        .dwt-hero-visual {
            position: relative;
            z-index: 2;
        }

        .dwt-hero-frame {
            position: relative;
            border-radius: 26px;
            padding: 12px;
            background: linear-gradient(145deg, rgba(255,255,255,0.14), rgba(255,255,255,0.02));
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 35px 80px rgba(0, 0, 0, 0.48);
            backdrop-filter: blur(12px);
        }

        .dwt-hero-frame img {
            width: 100%;
            height: 440px;
            object-fit: cover;
            border-radius: 18px;
            display: block;
        }

        .dwt-float-card {
            position: absolute;
            background: rgba(15, 20, 42, 0.88);
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 16px;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.35);
            animation: dwtFloat 5s ease-in-out infinite;
        }

        .dwt-float-card.card-top {
            top: 28px;
            left: -26px;
        }

        .dwt-float-card.card-bottom {
            bottom: 28px;
            right: -20px;
            animation-delay: 2.2s;
        }

        .dwt-float-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--dwt-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 18px;
            flex-shrink: 0;
        }

        .dwt-float-card strong {
            display: block;
            color: #FFFFFF;
            font-size: 0.95rem;
            line-height: 1.2;
        }

        .dwt-float-card small {
            color: #94A3B8;
            font-size: 0.78rem;
        }

        @keyframes dwtFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        /* =========================================================
           2. FLOATING QUOTE BAR
           ========================================================= */
        .dwt-quote-wrap {
            margin-top: -64px;
            position: relative;
            z-index: 10;
        }

        .dwt-quote-card {
            background: #FFFFFF;
            border-radius: 22px;
            padding: 30px 34px;
            box-shadow: 0 25px 70px rgba(15, 23, 42, 0.13);
            border: 1px solid rgba(99, 56, 246, 0.12);
        }

        .dwt-quote-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr) auto;
            gap: 12px;
            align-items: center;
        }

        .dwt-input {
            width: 100%;
            height: 52px;
            border-radius: 12px;
            border: 1.5px solid #E2E8F0;
            background: #F8FAFC;
            padding: 0 16px;
            font-size: 14px;
            color: var(--dwt-text);
            transition: var(--dwt-transition);
            outline: none;
        }

        .dwt-input:focus {
            border-color: var(--dwt-primary);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(99, 56, 246, 0.12);
        }

        .dwt-alert {
            margin-top: 14px;
            padding: 12px 18px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
        }

        .dwt-alert.success {
            background: #ECFDF5;
            color: #065F46;
            border: 1px solid #A7F3D0;
        }

        .dwt-alert.error {
            background: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        /* =========================================================
           3. ABOUT SECTION
           ========================================================= */
        .dwt-about-collage {
            position: relative;
            padding: 14px 20px 30px 0;
        }

        .dwt-about-main-img {
            width: 82%;
            height: 430px;
            object-fit: cover;
            border-radius: 24px;
            box-shadow: var(--dwt-shadow-lg);
        }

        .dwt-about-sub-img {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 52%;
            height: 250px;
            object-fit: cover;
            border-radius: 20px;
            border: 6px solid #FFFFFF;
            box-shadow: var(--dwt-shadow-lg);
        }

        .dwt-exp-pill {
            position: absolute;
            top: 26px;
            right: 16px;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            padding: 20px 24px;
            border-radius: 20px;
            box-shadow: 0 18px 40px rgba(99, 56, 246, 0.35);
            text-align: center;
        }

        .dwt-exp-pill h3 {
            font-size: 2.2rem;
            font-weight: 800;
            color: #FFFFFF;
            margin: 0;
        }

        .dwt-exp-pill span {
            font-size: 12px;
            font-weight: 600;
            opacity: 0.92;
            display: block;
            max-width: 110px;
        }

        .dwt-client-pill {
            position: absolute;
            left: 18px;
            bottom: 24px;
            background: #FFFFFF;
            padding: 12px 18px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.14);
        }

        .dwt-client-pill img {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
        }

        .dwt-tabs-nav {
            display: inline-flex;
            background: #EEF2FF;
            padding: 5px;
            border-radius: 14px;
            gap: 6px;
            margin: 26px 0 20px;
        }

        .dwt-tab-btn {
            border: none;
            background: transparent;
            padding: 10px 22px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            color: var(--dwt-muted);
            cursor: pointer;
            transition: var(--dwt-transition);
        }

        .dwt-tab-btn.active {
            background: #FFFFFF;
            color: var(--dwt-primary);
            box-shadow: 0 6px 16px rgba(99, 56, 246, 0.14);
        }

        .dwt-tab-panel {
            display: none;
            animation: dwtFadeIn 0.4s ease;
        }

        .dwt-tab-panel.active {
            display: block;
        }

        @keyframes dwtFadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dwt-step-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 14px;
        }

        .dwt-step-box {
            background: var(--dwt-light-bg);
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 13.5px;
            border: 1px solid var(--dwt-border);
        }

        .dwt-phone-link {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none !important;
            color: var(--dwt-text);
            font-weight: 700;
        }

        .dwt-phone-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(99, 56, 246, 0.1);
            color: var(--dwt-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--dwt-transition);
        }

        .dwt-phone-link:hover .dwt-phone-icon {
            background: var(--dwt-primary);
            color: #FFFFFF;
        }

        /* =========================================================
           4. CORE SOLUTIONS VIDEO CARDS
           ========================================================= */
        .dwt-video-card {
            position: relative;
            border-radius: 22px;
            overflow: hidden;
            height: 360px;
            background: #0F172A;
            box-shadow: var(--dwt-shadow-sm);
            transition: var(--dwt-transition);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        .dwt-video-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 28px 60px rgba(15, 23, 42, 0.22);
        }

        .dwt-video-card video {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.7s ease;
        }

        .dwt-video-card:hover video {
            transform: scale(1.07);
        }

        .dwt-video-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(9, 11, 22, 0.15) 0%, rgba(9, 11, 22, 0.65) 52%, rgba(9, 11, 22, 0.96) 100%);
            transition: var(--dwt-transition);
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
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.14);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #FFFFFF;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 14px;
        }

        .dwt-video-body h3 {
            font-size: 1.4rem;
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 8px;
        }

        .dwt-video-body p {
            font-size: 0.92rem;
            color: #CBD5E1;
            line-height: 1.6;
            margin-bottom: 16px;
        }

        .dwt-card-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #A5B4FC !important;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none !important;
            transition: var(--dwt-transition);
        }

        .dwt-video-card:hover .dwt-card-link {
            color: #FFFFFF !important;
            gap: 12px;
        }

        /* Mid CTA Banner */
        .dwt-mid-cta {
            margin-top: 56px;
            background: var(--dwt-gradient);
            border-radius: 24px;
            padding: 40px 44px;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 24px;
            box-shadow: 0 24px 55px rgba(99, 56, 246, 0.3);
        }

        /* =========================================================
           5. DYNAMIC SERVICES CAROUSEL (FROM `products` TABLE)
           ========================================================= */
        .dwt-dyn-service-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--dwt-border-dark);
            border-radius: 22px;
            overflow: hidden;
            transition: var(--dwt-transition);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .dwt-dyn-service-card:hover {
            transform: translateY(-6px);
            border-color: rgba(139, 92, 246, 0.55);
            background: rgba(255, 255, 255, 0.07);
        }

        .dwt-dyn-service-thumb {
            height: 220px;
            overflow: hidden;
            position: relative;
            background: #141933;
        }

        .dwt-dyn-service-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .dwt-dyn-service-card:hover .dwt-dyn-service-thumb img {
            transform: scale(1.08);
        }

        .dwt-dyn-service-body {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .dwt-dyn-service-body h3 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .dwt-dyn-service-body h3 a {
            color: #FFFFFF !important;
            text-decoration: none;
        }

        .dwt-dyn-service-body p {
            color: #94A3B8;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 18px;
        }

        .dwt-slider-controls {
            display: flex;
            gap: 12px;
        }

        .dwt-slider-nav {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--dwt-transition);
        }

        .dwt-slider-nav:hover {
            background: var(--dwt-primary);
            border-color: var(--dwt-primary);
        }

        /* =========================================================
           6. CAMPAIGN PLANS SECTION
           ========================================================= */
        .dwt-plan-shell {
            background: #FFFFFF;
            border-radius: 28px;
            padding: 48px;
            box-shadow: var(--dwt-shadow-lg);
            border: 1px solid var(--dwt-border);
            position: relative;
            overflow: hidden;
        }

        .dwt-save-badge {
            background: #DCFCE7;
            color: #166534;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 9px;
            border-radius: 999px;
            margin-left: 6px;
        }

        .dwt-checklist {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 12px;
        }

        .dwt-checklist li {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            font-size: 0.96rem;
            color: var(--dwt-text);
            font-weight: 500;
        }

        .dwt-checklist i {
            color: var(--dwt-primary);
            margin-top: 4px;
            font-size: 15px;
        }

        .dwt-plan-img {
            width: 100%;
            height: 360px;
            object-fit: cover;
            border-radius: 20px;
            box-shadow: var(--dwt-shadow-sm);
        }

        /* =========================================================
           7. GOOGLE PARTNER CERTIFICATES
           ========================================================= */
        .dwt-cert-card {
            background: #FFFFFF;
            border-radius: 18px;
            padding: 14px;
            border: 1px solid var(--dwt-border);
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
            transition: var(--dwt-transition);
            cursor: pointer;
            height: 100%;
        }

        .dwt-cert-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 22px 48px rgba(99, 56, 246, 0.16);
            border-color: rgba(99, 56, 246, 0.35);
        }

        .dwt-cert-card img {
            width: 100%;
            height: auto;
            border-radius: 12px;
            display: block;
        }

        /* Certificate Lightbox */
        .dwt-lightbox {
            position: fixed;
            inset: 0;
            background: rgba(9, 11, 22, 0.88);
            backdrop-filter: blur(8px);
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .dwt-lightbox.open {
            display: flex;
        }

        .dwt-lightbox img {
            max-width: min(900px, 94vw);
            max-height: 86vh;
            border-radius: 14px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.6);
        }

        .dwt-lightbox-close {
            position: absolute;
            top: 24px;
            right: 28px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.15);
            color: #FFFFFF;
            border: none;
            font-size: 20px;
            cursor: pointer;
        }

        /* =========================================================
           8. GROWTH CAPABILITIES (DARK BENTO)
           ========================================================= */
        .dwt-cap-card {
            background: var(--dwt-dark-card);
            border: 1px solid var(--dwt-border-dark);
            border-radius: 20px;
            padding: 28px 22px;
            text-align: center;
            transition: var(--dwt-transition);
            height: 100%;
        }

        .dwt-cap-card:hover {
            background: rgba(99, 56, 246, 0.14);
            border-color: rgba(139, 92, 246, 0.55);
            transform: translateY(-5px);
        }

        .dwt-cap-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 16px;
            border-radius: 16px;
            background: rgba(99, 56, 246, 0.18);
            color: #A78BFA;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .dwt-cap-card h4 {
            color: #FFFFFF;
            font-size: 1rem;
            font-weight: 700;
            margin: 0;
        }

        /* =========================================================
           9. CLIENT LOGOS MARQUEE
           ========================================================= */
        .dwt-marquee {
            overflow: hidden;
            position: relative;
            padding: 14px 0;
            mask-image: linear-gradient(90deg, transparent, black 10%, black 90%, transparent);
        }

        .dwt-marquee-track {
            display: flex;
            gap: 24px;
            width: max-content;
            animation: dwtMarquee 26s linear infinite;
        }

        .dwt-marquee:hover .dwt-marquee-track {
            animation-play-state: paused;
        }

        @keyframes dwtMarquee {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        .dwt-partner-box {
            width: 190px;
            height: 92px;
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 14px 20px;
            flex-shrink: 0;
            transition: var(--dwt-transition);
        }

        .dwt-partner-box img {
            max-width: 100%;
            max-height: 60px;
            object-fit: contain;
            filter: grayscale(100%);
            opacity: 0.75;
            transition: var(--dwt-transition);
        }

        .dwt-partner-box:hover {
            border-color: rgba(99, 56, 246, 0.35);
            box-shadow: var(--dwt-shadow-sm);
        }

        .dwt-partner-box:hover img {
            filter: grayscale(0%);
            opacity: 1;
        }

        /* =========================================================
           10. TESTIMONIALS + FAQ SPLIT
           ========================================================= */
        .dwt-testimonial-shell {
            background: linear-gradient(155deg, #090B16 0%, #151A36 100%);
            color: #FFFFFF;
            box-shadow: var(--dwt-shadow-lg);
            border-radius: 24px;
            padding: 36px 30px;
            overflow: hidden;
            position: relative;
        }

        .dwt-testimonial-swiper,
        .dwt-services-swiper {
            overflow: hidden !important;
            position: relative;
            width: 100%;
            margin-left: auto;
            margin-right: auto;
        }

        .dwt-testimonial-swiper .swiper-wrapper,
        .dwt-services-swiper .swiper-wrapper {
            display: flex;
            box-sizing: content-box;
        }

        .dwt-testimonial-swiper .swiper-slide {
            width: 100%;
            flex-shrink: 0;
            box-sizing: border-box;
        }

        .dwt-review-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--dwt-border-dark);
            border-radius: 20px;
            padding: 28px;
            height: 100%;
            box-sizing: border-box;
        }

        .dwt-stars {
            color: #FBBF24;
            font-size: 15px;
            margin-bottom: 18px;
            display: flex;
            gap: 4px;
        }

        .dwt-review-quote {
            font-size: 1.08rem;
            line-height: 1.8;
            color: #E2E8F0;
            margin-bottom: 26px;
        }

        .dwt-reviewer {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .dwt-reviewer img {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--dwt-secondary);
        }

        .dwt-faq-item {
            background: #FFFFFF;
            border-radius: 16px;
            margin-bottom: 14px;
            border: 1px solid var(--dwt-border);
            overflow: hidden;
            transition: var(--dwt-transition);
        }

        .dwt-faq-trigger {
            width: 100%;
            text-align: left;
            background: transparent;
            border: none;
            padding: 20px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            color: var(--dwt-text);
            cursor: pointer;
        }

        .dwt-faq-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #EEF2FF;
            color: var(--dwt-primary);
            font-size: 12px;
            font-weight: 800;
            flex-shrink: 0;
            margin-right: 10px;
        }

        .dwt-faq-body {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease;
        }

        .dwt-faq-item.open .dwt-faq-body {
            max-height: 450px;
        }

        .dwt-faq-item.open .dwt-faq-chevron {
            transform: rotate(180deg);
            color: var(--dwt-primary);
        }

        .dwt-faq-chevron {
            transition: transform 0.3s ease;
            color: var(--dwt-muted);
        }

        .dwt-faq-inner {
            padding: 0 22px 20px 62px;
            font-size: 0.94rem;
            color: var(--dwt-muted);
            line-height: 1.7;
        }

        /* =========================================================
           11. VIDEO SHOWCASE
           ========================================================= */
        .dwt-media-card {
            position: relative;
            border-radius: 22px;
            overflow: hidden;
            height: 250px;
            box-shadow: var(--dwt-shadow-sm);
            margin-bottom: 20px;
        }

        .dwt-media-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .dwt-media-card:hover img {
            transform: scale(1.06);
        }

        .dwt-media-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(9, 11, 22, 0.72), rgba(99, 56, 246, 0.32));
            display: flex;
            align-items: flex-end;
            padding: 24px;
        }

        .dwt-play-pill {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            text-decoration: none !important;
            color: #FFFFFF !important;
        }

        .dwt-play-circle {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: var(--dwt-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #FFFFFF;
            box-shadow: 0 0 0 10px rgba(99, 56, 246, 0.25);
            transition: var(--dwt-transition);
        }

        .dwt-play-pill:hover .dwt-play-circle {
            transform: scale(1.08);
            box-shadow: 0 0 0 16px rgba(99, 56, 246, 0.35);
        }

        /* =========================================================
           12. BLOG CARDS
           ========================================================= */
        .dwt-blog-card {
            background: #FFFFFF;
            border-radius: 22px;
            overflow: hidden;
            border: 1px solid var(--dwt-border);
            box-shadow: var(--dwt-shadow-sm);
            transition: var(--dwt-transition);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .dwt-blog-card:hover {
            transform: translateY(-7px);
            box-shadow: var(--dwt-shadow-lg);
        }

        .dwt-blog-thumb {
            height: 220px;
            overflow: hidden;
        }

        .dwt-blog-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .dwt-blog-card:hover .dwt-blog-thumb img {
            transform: scale(1.07);
        }

        .dwt-blog-body {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .dwt-blog-meta {
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 12.5px;
            color: var(--dwt-muted);
            margin-bottom: 12px;
        }

        .dwt-blog-body h3 {
            font-size: 1.18rem;
            font-weight: 700;
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .dwt-blog-body h3 a {
            color: var(--dwt-text) !important;
            text-decoration: none;
            transition: color 0.25s ease;
        }

        .dwt-blog-body h3 a:hover {
            color: var(--dwt-primary) !important;
        }

        /* =========================================================
           13. FINAL CTA BANNER
           ========================================================= */
        .dwt-final-cta {
            background: radial-gradient(circle at 80% 20%, rgba(6, 182, 212, 0.3), transparent 45%),
                        radial-gradient(circle at 20% 80%, rgba(139, 92, 246, 0.35), transparent 45%),
                        linear-gradient(135deg, #0D1024 0%, #1B154A 100%);
            border-radius: 30px;
            padding: 68px 40px;
            text-align: center;
            color: #FFFFFF;
            position: relative;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(15, 23, 42, 0.25);
        }

        /* =========================================================
           RESPONSIVE BREAKPOINTS
           ========================================================= */
        @media (max-width: 1199px) {
            .dwt-quote-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .dwt-quote-grid .dwt-btn {
                grid-column: span 2;
            }
        }

        @media (max-width: 991px) {
            .dwt-section { padding: 72px 0; }
            .dwt-hero { padding: 110px 0 110px; }
            .dwt-hero-frame img { height: 340px; }
            .dwt-float-card.card-top { left: 12px; top: 14px; }
            .dwt-float-card.card-bottom { right: 12px; bottom: 14px; }
            .dwt-plan-shell { padding: 30px 24px; }
            .dwt-about-collage { margin-bottom: 36px; }
        }

        @media (max-width: 767px) {
            .dwt-quote-grid {
                grid-template-columns: 1fr;
            }
            .dwt-quote-grid .dwt-btn {
                grid-column: span 1;
                width: 100%;
            }
            .dwt-step-list { grid-template-columns: 1fr; }
            .dwt-about-main-img { width: 100%; height: 320px; }
            .dwt-about-sub-img { display: none; }
            .dwt-mid-cta { padding: 28px 24px; }
            .dwt-final-cta { padding: 48px 22px; }
            .dwt-faq-inner { padding: 0 18px 18px 22px; }
            .dwt-testimonial-shell { padding: 26px 20px; }
            .dwt-review-card { padding: 22px; }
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

        <main class="dwt-main">

            <!-- ===================================================
                 1. MODERN HERO SECTION
                 =================================================== -->
            <section class="dwt-hero">
                <div class="container position-relative">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-6" data-reveal="left">
                            <div class="dwt-eyebrow" style="background:rgba(139,92,246,0.18);color:#C4B5FD;border:1px solid rgba(139,92,246,0.35);">
                                <span class="dwt-eyebrow-dot"></span>
                                #1 Digital Marketing &amp; IT Agency in Delhi NCR
                            </div>
                            <h1 class="dwt-hero-title">
                                Digital <span class="dwt-gradient-text">Web Trackers</span>
                            </h1>
                            <p class="dwt-hero-desc">
                                High-converting websites, data-driven SEO, mobile apps, and custom CRM software. We partner with ambitious businesses in Dwarka, Delhi NCR &amp; across India to turn digital presence into predictable revenue.
                            </p>
                            <div class="dwt-hero-actions">
                                <a href="<?= $base ?>contact" class="dwt-btn dwt-btn-primary">
                                    Consulting Now <i class="fas fa-arrow-right"></i>
                                </a>
                                <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                                    <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:18px;"></i> WhatsApp Us
                                </a>
                            </div>
                            <div class="dwt-hero-stats">
                                <div class="dwt-stat-item">
                                    <h4><span data-count="12">0</span>+</h4>
                                    <span>Years Excellence</span>
                                </div>
                                <div class="dwt-stat-item">
                                    <h4><span data-count="300">0</span>+</h4>
                                    <span>Happy Clients</span>
                                </div>
                                <div class="dwt-stat-item">
                                    <h4><span data-count="500">0</span>+</h4>
                                    <span>Projects Delivered</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6" data-reveal="right">
                            <div class="dwt-hero-visual">
                                <div class="dwt-hero-frame">
                                    <img src="<?= $base ?>assets/img/slider/slider_4.jpg" alt="Digital Web Trackers Agency Team">
                                    <div class="dwt-float-card card-top">
                                        <div class="dwt-float-icon"><i class="fab fa-google"></i></div>
                                        <div>
                                            <strong>Google Certified Partner</strong>
                                            <small>Verified Ads &amp; AI Performance</small>
                                        </div>
                                    </div>
                                    <div class="dwt-float-card card-bottom">
                                        <div class="dwt-float-icon"><i class="fas fa-chart-line"></i></div>
                                        <div>
                                            <strong>+240% Avg. Lead Growth</strong>
                                            <small>SEO, PPC &amp; Conversion Design</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 2. DYNAMIC FREE QUOTE BAR (SAVES TO `inquiries` DB)
                 =================================================== -->
            <section id="dwt-quote" class="dwt-quote-wrap">
                <div class="container">
                    <div class="dwt-quote-card" data-reveal>
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                            <div>
                                <h3 class="mb-1" style="font-size:1.35rem;font-weight:800;">Get a Free Project Quote</h3>
                                <p class="mb-0" style="font-size:0.9rem;color:var(--dwt-muted);">Tell us what you need — get a tailored roadmap &amp; pricing within 2 hours.</p>
                            </div>
                            <span style="font-size:12.5px;font-weight:700;color:var(--dwt-primary);background:#EEF2FF;padding:6px 14px;border-radius:999px;">
                                <i class="fas fa-bolt me-1"></i> 30-Min Free Consultation
                            </span>
                        </div>

                        <form action="#dwt-quote" method="post" class="dwt-quote-grid">
                            <input type="text" name="q_name" class="dwt-input" placeholder="Your Full Name *" required>
                            <input type="tel" name="q_phone" class="dwt-input" placeholder="Phone / WhatsApp *" required>
                            <input type="email" name="q_email" class="dwt-input" placeholder="Work Email *" required>
                            <select name="q_service" class="dwt-input">
                                <option value="Website Design & Development">Website Design &amp; Dev</option>
                                <option value="SEO & Digital Marketing">SEO &amp; Digital Marketing</option>
                                <option value="E-commerce Website">E-commerce Store</option>
                                <option value="Mobile App Development">Mobile App (iOS/Android)</option>
                                <option value="Custom CRM / Software">Custom CRM / Software</option>
                            </select>
                            <button type="submit" name="dwt_quote_submit" class="dwt-btn dwt-btn-primary" style="height:52px;white-space:nowrap;">
                                Get Quote <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>

                        <?php if ($quote_feedback !== ''): ?>
                            <div class="dwt-alert <?= $quote_type ?>">
                                <i class="fas <?= $quote_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                                <?= $quote_feedback ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 3. ABOUT SECTION
                 =================================================== -->
            <section id="inv-about" class="dwt-section">
                <div class="container">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-6" data-reveal="left">
                            <div class="dwt-about-collage">
                                <img src="<?= $base ?>assets/img/about/ab1.jpg" alt="Digital Web Trackers Team" class="dwt-about-main-img">
                                <img src="<?= $base ?>assets/img/about/ab2.jpg" alt="Client Consultation Dwarka" class="dwt-about-sub-img">
                                <div class="dwt-exp-pill">
                                    <h3>12+</h3>
                                    <span>Years of Digital Excellence</span>
                                </div>
                                <div class="dwt-client-pill">
                                    <img src="<?= $base ?>assets/img/about/aba1.jpg" alt="Happy Clients">
                                    <div>
                                        <strong style="display:block;font-size:1.15rem;color:var(--dwt-text);">300+ Clients</strong>
                                        <small style="color:var(--dwt-muted);">Served Across India</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6" data-reveal="right">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> #1 Digital Marketing Agency in Delhi NCR
                            </div>
                            <h2 class="dwt-heading">Empowering Brand Growth with <span class="dwt-gradient-text">Digital Excellence</span></h2>
                            <p class="dwt-lead">
                                Digital Web Trackers is the premier IT solutions company in Dwarka, specializing in <strong>digital marketing, custom web development, mobile apps, and CRM solutions</strong>. With over 12 years of experience, we help brands scale faster online.
                            </p>

                            <!-- Interactive Mission / Approach Tabs -->
                            <div class="dwt-tabs-nav" role="tablist">
                                <button type="button" class="dwt-tab-btn active" data-tab-target="dwt-mission">Our Mission</button>
                                <button type="button" class="dwt-tab-btn" data-tab-target="dwt-approach">Our 4-Step Approach</button>
                            </div>

                            <div id="dwt-mission" class="dwt-tab-panel active">
                                <p style="color:var(--dwt-muted);line-height:1.75;margin-bottom:24px;">
                                    To be the most trusted digital marketing and web engineering partner in Delhi NCR — delivering measurable ROI through clean code, SEO-first architecture, and high-impact performance campaigns.
                                </p>
                            </div>

                            <div id="dwt-approach" class="dwt-tab-panel">
                                <div class="dwt-step-list mb-4">
                                    <div class="dwt-step-box"><strong>01. Strategic Analysis</strong><br><small class="text-muted">Deep dive into goals &amp; competitors</small></div>
                                    <div class="dwt-step-box"><strong>02. Custom Architecture</strong><br><small class="text-muted">Tailored UI/UX &amp; SEO blueprint</small></div>
                                    <div class="dwt-step-box"><strong>03. Agile Execution</strong><br><small class="text-muted">Fast builds with live milestones</small></div>
                                    <div class="dwt-step-box"><strong>04. Scale &amp; Optimize</strong><br><small class="text-muted">Continuous tracking &amp; growth</small></div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-4 mt-2">
                                <a href="<?= $base ?>contact" class="dwt-btn dwt-btn-primary">
                                    Get Free Consultation <i class="fas fa-arrow-right"></i>
                                </a>
                                <a href="tel:<?= htmlspecialchars($phone_10, ENT_QUOTES, 'UTF-8') ?>" class="dwt-phone-link">
                                    <span class="dwt-phone-icon"><i class="fas fa-phone-alt"></i></span>
                                    <span>
                                        <small style="display:block;font-size:12px;color:var(--dwt-muted);font-weight:500;">Call Anytime</small>
                                        <?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 4. CORE SOLUTIONS (INTERACTIVE VIDEO CARDS)
                 =================================================== -->
            <section class="dwt-section dwt-section-soft">
                <div class="container">
                    <div class="row align-items-end mb-5 gy-3">
                        <div class="col-lg-7" data-reveal="left">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> #1 IT Service Provider in Dwarka &amp; Delhi NCR
                            </div>
                            <h2 class="dwt-heading mb-0">Best Digital Marketing &amp; <span class="dwt-gradient-text">IT Solutions</span></h2>
                        </div>
                        <div class="col-lg-5" data-reveal="right">
                            <p class="dwt-lead">
                                From high-ranking SEO campaigns to custom websites, mobile applications, and enterprise CRM setups — everything your business needs under one roof.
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
                            'link'  => 'service/digital-web-trackers-digital-marketing-services'
                        ],
                        [
                            'badge' => 'Web Engineering',
                            'title' => 'Website Development',
                            'desc'  => 'Blazing-fast, responsive, SEO-ready corporate websites, custom PHP platforms & e-commerce stores.',
                            'video' => 'assets/img/services/web_development2.mp4',
                            'link'  => 'service/digital-web-trackers-website-design-development'
                        ],
                        [
                            'badge' => 'iOS & Android',
                            'title' => 'App Development',
                            'desc'  => 'Scalable native and cross-platform mobile apps designed for smooth performance and high retention.',
                            'video' => 'assets/img/services/app_development.mp4',
                            'link'  => 'service/digital-web-trackers-mobile-app-development'
                        ],
                        [
                            'badge' => 'Automation',
                            'title' => 'CRM Solutions',
                            'desc'  => 'Custom CRM development, ERP systems, and Salesforce/Zoho integrations to streamline operations.',
                            'video' => 'assets/img/services/crm_solutions.mp4',
                            'link'  => 'service/digital-web-trackers-custom-software-development'
                        ],
                        [
                            'badge' => 'Product Design',
                            'title' => 'UI/UX Design',
                            'desc'  => 'User-centered interfaces, wireframes, and conversion-focused design systems that elevate your brand.',
                            'video' => 'assets/img/services/v1.mp4',
                            'link'  => 'service/digital-web-trackers-ui-ux-design-services'
                        ],
                        [
                            'badge' => 'Infrastructure',
                            'title' => 'IT Consulting',
                            'desc'  => 'End-to-end IT strategy, cloud setup, website optimization, and dedicated technical support.',
                            'video' => 'assets/img/services/it_consulting.mp4',
                            'link'  => 'service/digital-web-trackers-digital-marketing-services'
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

                    <div class="dwt-mid-cta" data-reveal>
                        <div>
                            <h3 class="mb-2 text-white" style="font-size:1.65rem;font-weight:800;">Looking for the Best Digital Agency in Dwarka &amp; Delhi NCR?</h3>
                            <p class="mb-0" style="color:rgba(255,255,255,0.88);">Book a free 30-minute strategy session with our senior developers &amp; marketers.</p>
                        </div>
                        <a href="<?= $base ?>contact" class="dwt-btn" style="background:#FFFFFF;color:var(--dwt-primary) !important;">
                            Get Free Consultation <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 5. DYNAMIC IT SOLUTIONS & SERVICES SLIDER (`products`)
                 =================================================== -->
            <section id="inv-service" class="dwt-section dwt-section-dark">
                <div class="container">
                    <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
                        <div data-reveal="left">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Offering to Our Clients
                            </div>
                            <h2 class="dwt-heading mb-0">IT Solutions &amp; <span class="dwt-gradient-text">Services</span></h2>
                        </div>
                        <div class="dwt-slider-controls" data-reveal="right">
                            <button type="button" class="dwt-slider-nav dwt-svc-prev" aria-label="Previous Service">
                                <i class="fas fa-arrow-left"></i>
                            </button>
                            <button type="button" class="dwt-slider-nav dwt-svc-next" aria-label="Next Service">
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <div class="swiper swiper-container dwt-services-swiper" data-reveal>
                        <div class="swiper-wrapper">
                            <?php foreach ($ser_pro as $sp):
                                $img_file = !empty($sp['pro_img'])
                                    ? $base . 'admin/assets/img/uploads/' . dwt_encode_path($sp['pro_img'])
                                    : $base . 'assets/img/about/ab1.jpg';
                                $short = trim(strip_tags($sp['short_desc'] ?? ''));
                                if ($short === '') {
                                    $short = 'Tailored, high-performance digital solution crafted by Digital Web Trackers for Delhi NCR businesses.';
                                } else {
                                    $short = mb_strimwidth($short, 0, 110, '...');
                                }
                            ?>
                                <div class="swiper-slide h-auto">
                                    <div class="dwt-dyn-service-card">
                                        <div class="dwt-dyn-service-thumb">
                                            <img src="<?= htmlspecialchars($img_file, ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="<?= htmlspecialchars($sp['pro_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                 loading="lazy">
                                        </div>
                                        <div class="dwt-dyn-service-body">
                                            <div>
                                                <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#A78BFA;">Growth &bull; Focus</span>
                                                <h3 class="mt-2">
                                                    <a href="<?= $base ?>service/<?= htmlspecialchars($sp['slug_url'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($sp['pro_name'], ENT_QUOTES, 'UTF-8') ?>
                                                    </a>
                                                </h3>
                                                <p><?= htmlspecialchars($short, ENT_QUOTES, 'UTF-8') ?></p>
                                            </div>
                                            <a href="<?= $base ?>service/<?= htmlspecialchars($sp['slug_url'], ENT_QUOTES, 'UTF-8') ?>" class="dwt-card-link">
                                                View Details <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="text-center mt-5" data-reveal>
                        <p class="mb-2" style="color:#CBD5E1;">Ready to take your business to the next level? <a href="<?= $base ?>contact" style="color:#A78BFA;font-weight:700;">Don't hesitate to contact us.</a></p>
                        <h3 class="text-white mb-4" style="font-weight:800;">30 Minutes Free Consultation</h3>
                        <a href="<?= $base ?>services" class="dwt-btn dwt-btn-primary">
                            View All Services <i class="fas fa-th-large"></i>
                        </a>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 6. CAMPAIGN PLANS (MONTHLY / YEARLY TOGGLE)
                 =================================================== -->
            <section id="inv-pricing" class="dwt-section dwt-section-soft">
                <div class="container">
                    <div class="dwt-plan-shell" data-reveal>
                        <div class="row align-items-center gy-4">
                            <div class="col-lg-7">
                                <div class="dwt-tabs-nav mt-0 mb-4" role="tablist">
                                    <button type="button" class="dwt-tab-btn active" data-plan-target="plan-monthly">Monthly</button>
                                    <button type="button" class="dwt-tab-btn" data-plan-target="plan-yearly">
                                        Yearly <span class="dwt-save-badge">Save 20%</span>
                                    </button>
                                </div>

                                <!-- Monthly Plan -->
                                <div id="plan-monthly" class="dwt-plan-panel active">
                                    <h2 class="dwt-heading" style="font-size:clamp(1.8rem,3vw,2.5rem);">Digital Marketing Agency <span class="dwt-gradient-text">Delhi</span></h2>
                                    <p class="dwt-lead mb-4">
                                        Flexible monthly growth retainers for Delhi businesses looking to scale leads quickly with transparent weekly reporting.
                                    </p>
                                    <ul class="dwt-checklist mb-4">
                                        <li><i class="fas fa-check-circle"></i> Local &amp; Technical SEO Optimization Delhi</li>
                                        <li><i class="fas fa-check-circle"></i> Performance Social Media Marketing (Meta &amp; Instagram)</li>
                                        <li><i class="fas fa-check-circle"></i> Google Search &amp; AI-Powered Ads Management</li>
                                        <li><i class="fas fa-check-circle"></i> Monthly Conversion &amp; Analytics Dashboard</li>
                                    </ul>
                                    <a href="<?= $base ?>contact" class="dwt-btn dwt-btn-primary">
                                        Start Campaign Now <i class="fas fa-rocket"></i>
                                    </a>
                                </div>

                                <!-- Yearly Plan -->
                                <div id="plan-yearly" class="dwt-plan-panel" style="display:none;">
                                    <h2 class="dwt-heading" style="font-size:clamp(1.8rem,3vw,2.5rem);">Annual Growth Partner <span class="dwt-gradient-text">Delhi NCR</span></h2>
                                    <p class="dwt-lead mb-4">
                                        Complete 360&deg; digital marketing + website care package with 20% annual savings and priority Delhi NCR support.
                                    </p>
                                    <ul class="dwt-checklist mb-4">
                                        <li><i class="fas fa-check-circle"></i> Complete Full-Funnel Digital Marketing (SEO + PPC + SMM)</li>
                                        <li><i class="fas fa-check-circle"></i> Dedicated Website Maintenance, Speed &amp; Security Updates</li>
                                        <li><i class="fas fa-check-circle"></i> Priority Delhi NCR Account Manager &amp; Strategy Calls</li>
                                        <li><i class="fas fa-check-circle"></i> Quarterly Conversion Rate Optimization (CRO) Audits</li>
                                    </ul>
                                    <a href="<?= $base ?>contact" class="dwt-btn dwt-btn-primary">
                                        Lock Annual Plan (Save 20%) <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="col-lg-5">
                                <img src="<?= $base ?>assets/img/about/abp.jpg" alt="Digital Marketing Campaign Strategy" class="dwt-plan-img">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 7. CERTIFIED GOOGLE PARTNER SECTION
                 =================================================== -->
            <section id="inv-certificates" class="dwt-section">
                <div class="container">
                    <div class="text-center mx-auto mb-5" style="max-width:680px;" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Google Partner Certifications
                        </div>
                        <h2 class="dwt-heading">Certified Google Partner Agency in <span class="dwt-gradient-text">Delhi</span></h2>
                        <p class="dwt-lead">Recognized across Google Search, Creative, AI-Powered Shopping, and Performance Ads — click any certificate to inspect.</p>
                    </div>

                    <div class="row g-4 justify-content-center">
                        <?php
                        $certs = [
                            ['img' => 'assets/img/certificates/google-ads-certified.png', 'alt' => 'Google Ads Search Certification'],
                            ['img' => 'assets/img/certificates/google-analytics.png', 'alt' => 'Google Ads Creative Certification'],
                            ['img' => 'assets/img/certificates/ai-powered.png', 'alt' => 'AI-Powered Shopping Ads Certification'],
                            ['img' => 'assets/img/certificates/ai-ads-performance.png', 'alt' => 'AI-Powered Performance Ads Certification'],
                        ];
                        foreach ($certs as $c): ?>
                            <div class="col-lg-3 col-md-6 col-6" data-reveal>
                                <div class="dwt-cert-card" onclick="dwtOpenLightbox('<?= $base . $c['img'] ?>')">
                                    <img src="<?= $base . $c['img'] ?>" alt="<?= $c['alt'] ?>" loading="lazy">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 8. GROWTH CAPABILITIES (DARK BENTO)
                 =================================================== -->
            <section id="inv-growth" class="dwt-section dwt-section-dark">
                <div class="container">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-5" data-reveal="left">
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="dwt-cap-card">
                                        <div class="dwt-cap-icon"><i class="fas fa-briefcase"></i></div>
                                        <h4>Business Consulting</h4>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="dwt-cap-card">
                                        <div class="dwt-cap-icon"><i class="fas fa-users"></i></div>
                                        <h4>Human Resource</h4>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="dwt-cap-card">
                                        <div class="dwt-cap-icon"><i class="fas fa-laptop-code"></i></div>
                                        <h4>Consulting Services</h4>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="dwt-cap-card">
                                        <div class="dwt-cap-icon"><i class="fas fa-chart-bar"></i></div>
                                        <h4>Audit Marketing</h4>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-7 ps-lg-5" data-reveal="right">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Who We Are
                            </div>
                            <h2 class="dwt-heading">Empowering Brand Growth <span class="dwt-gradient-text">Together</span></h2>
                            <p class="dwt-lead mb-4">
                                We combine IT consulting, custom software engineering, and performance marketing to help both startups and established enterprises operate smarter and sell faster.
                            </p>

                            <div class="row g-3 mb-4">
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:rgba(255,255,255,0.04);border:1px solid var(--dwt-border-dark);">
                                        <i class="fas fa-check-circle" style="color:var(--dwt-accent);"></i>
                                        <span style="font-size:0.95rem;font-weight:600;">Tailored Business Solutions</span>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:rgba(255,255,255,0.04);border:1px solid var(--dwt-border-dark);">
                                        <i class="fas fa-check-circle" style="color:var(--dwt-accent);"></i>
                                        <span style="font-size:0.95rem;font-weight:600;">Transparent Reporting</span>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:rgba(255,255,255,0.04);border:1px solid var(--dwt-border-dark);">
                                        <i class="fas fa-check-circle" style="color:var(--dwt-accent);"></i>
                                        <span style="font-size:0.95rem;font-weight:600;">Finest Engineering Quality</span>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:rgba(255,255,255,0.04);border:1px solid var(--dwt-border-dark);">
                                        <i class="fas fa-check-circle" style="color:var(--dwt-accent);"></i>
                                        <span style="font-size:0.95rem;font-weight:600;">Long-Term Strategic Planning</span>
                                    </div>
                                </div>
                            </div>

                            <a href="<?= $base ?>services" class="dwt-btn dwt-btn-primary">
                                Explore More Services <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 9. VALUED CLIENTS & PARTNERS MARQUEE
                 =================================================== -->
            <section id="inv-sponsor" class="dwt-section" style="padding:72px 0;">
                <div class="container">
                    <div class="text-center mb-4" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Our Valued Partners
                        </div>
                        <h2 class="dwt-heading" style="font-size:clamp(1.7rem,3vw,2.4rem);">Trusted by Leading <span class="dwt-gradient-text">Indian Brands</span></h2>
                    </div>

                    <div class="dwt-marquee" data-reveal>
                        <div class="dwt-marquee-track">
                            <?php for ($loop = 0; $loop < 2; $loop++): ?>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                    <div class="dwt-partner-box">
                                        <img src="<?= $base ?>assets/img/sponsor/partner<?= $i ?>.jpg" alt="Client Partner <?= $i ?>" loading="lazy">
                                    </div>
                                <?php endfor; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 10. TESTIMONIALS & INTERACTIVE FAQ SPLIT
                 =================================================== -->
            <section id="inv-testimonial-faq" class="dwt-section dwt-section-soft">
                <div class="container">
                    <div class="row g-5 align-items-start">
                        <!-- Testimonials Column -->
                        <div class="col-lg-5" data-reveal="left">
                            <div class="dwt-testimonial-shell">
                                <div class="dwt-eyebrow" style="background:rgba(139,92,246,0.18);color:#C4B5FD;">
                                    <span class="dwt-eyebrow-dot"></span> Client Stories
                                </div>
                                <h3 class="text-white mb-4" style="font-weight:800;font-size:1.75rem;">What Delhi NCR Clients Say</h3>

                                <div class="swiper swiper-container dwt-testimonial-swiper">
                                    <div class="swiper-wrapper">
                                        <?php foreach ($dynamic_testimonials as $t):
                                            $photo = trim($t['client_photo'] ?? '');
                                            if ($photo !== '' && strpos($photo, 'assets/') === false && strpos($photo, 'http') === false) {
                                                $photo = $base . 'admin/assets/img/uploads/' . dwt_encode_path($photo);
                                            } elseif ($photo !== '' && strpos($photo, 'http') === false) {
                                                $photo = $base . dwt_encode_path($photo);
                                            } else {
                                                $photo = $base . 'assets/img/about/tst1.jpg';
                                            }
                                            $stars = max(1, min(5, (int)($t['rating'] ?? 5)));
                                        ?>
                                            <div class="swiper-slide">
                                                <div class="dwt-review-card">
                                                    <div class="dwt-stars">
                                                        <?php for ($s = 0; $s < $stars; $s++): ?>
                                                            <i class="fas fa-star"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                    <p class="dwt-review-quote">"<?= htmlspecialchars($t['testimonial_text'], ENT_QUOTES, 'UTF-8') ?>"</p>
                                                    <div class="dwt-reviewer">
                                                        <img src="<?= htmlspecialchars($photo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <div>
                                                            <strong class="d-block text-white"><?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                            <small style="color:#94A3B8;">
                                                                <?= htmlspecialchars(trim(($t['client_title'] ?? '') . (!empty($t['client_company']) ? ', ' . $t['client_company'] : ''), ', '), ENT_QUOTES, 'UTF-8') ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 mt-4">
                                    <button type="button" class="dwt-slider-nav dwt-tst-prev" aria-label="Previous Review"><i class="fas fa-arrow-left"></i></button>
                                    <button type="button" class="dwt-slider-nav dwt-tst-next" aria-label="Next Review"><i class="fas fa-arrow-right"></i></button>
                                </div>
                            </div>
                        </div>

                        <!-- FAQ Column -->
                        <div class="col-lg-7" data-reveal="right">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Frequently Asked Questions
                            </div>
                            <h2 class="dwt-heading mb-4">Everything You Need to <span class="dwt-gradient-text">Know</span></h2>

                            <?php
                            $faqs = [
                                [
                                    'q' => 'Why choose Digital Web Trackers for SEO in Delhi?',
                                    'a' => 'We deliver measurable page-1 Google rankings using hyper-local keyword targeting, Google Business Profile optimization, technical Core Web Vitals fixes, and clean white-hat authority building tailored for Delhi NCR competition.'
                                ],
                                [
                                    'q' => 'What makes your digital marketing services unique in Delhi?',
                                    'a' => 'Every campaign is built around real ROI — combining Delhi NCR audience targeting, Hindi/English creatives, competitor analysis, conversion-ready landing pages, and live analytics tracking.'
                                ],
                                [
                                    'q' => 'How long does it take to launch a website with you?',
                                    'a' => 'Basic business websites launch in 7–10 days, dynamic e-commerce stores take 15–25 days, and custom PHP/CRM web applications take 30–60 days depending on modules and integrations.'
                                ],
                                [
                                    'q' => 'Do you offer social media marketing specifically for local Delhi businesses?',
                                    'a' => 'Yes! We run geotargeted Meta & Instagram campaigns, local festival creatives, reel strategies, and lead-generation funnels built specifically to drive calls, WhatsApp inquiries, and walk-ins across Delhi NCR.'
                                ]
                            ];
                            foreach ($faqs as $idx => $f): ?>
                                <div class="dwt-faq-item <?= $idx === 0 ? 'open' : '' ?>">
                                    <button type="button" class="dwt-faq-trigger">
                                        <span class="d-flex align-items-center">
                                            <span class="dwt-faq-num">0<?= $idx + 1 ?></span>
                                            <?= $f['q'] ?>
                                        </span>
                                        <i class="fas fa-chevron-down dwt-faq-chevron"></i>
                                    </button>
                                    <div class="dwt-faq-body">
                                        <div class="dwt-faq-inner"><?= $f['a'] ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 11. VIDEO SHOWCASE & TRUSTED PARTNER
                 =================================================== -->
            <section id="inv-video" class="dwt-section">
                <div class="container">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-6" data-reveal="left">
                            <div class="dwt-media-card">
                                <img src="<?= $base ?>assets/img/about/vp1.jpg" alt="Digital Web Trackers Showcase 1" loading="lazy">
                                <div class="dwt-media-overlay">
                                    <a class="popup-video dwt-play-pill" href="https://www.youtube.com/watch?v=cRXm1p-CNyk">
                                        <span class="dwt-play-circle"><i class="fas fa-play"></i></span>
                                        <div>
                                            <small style="display:block;color:#CBD5E1;font-size:12px;">Digital Engagement</small>
                                            <strong style="font-size:1.15rem;">Watch Agency Reel</strong>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <div class="dwt-media-card mb-0">
                                <img src="<?= $base ?>assets/img/about/vp2.jpg" alt="Digital Web Trackers Showcase 2" loading="lazy">
                                <div class="dwt-media-overlay">
                                    <a class="popup-video dwt-play-pill" href="https://www.youtube.com/watch?v=cRXm1p-CNyk">
                                        <span class="dwt-play-circle"><i class="fas fa-play"></i></span>
                                        <div>
                                            <small style="display:block;color:#CBD5E1;font-size:12px;">Client Growth Stories</small>
                                            <strong style="font-size:1.15rem;">See How We Scale Brands</strong>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 ps-lg-5" data-reveal="right">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Leading Digital Agency in Delhi
                            </div>
                            <h2 class="dwt-heading">Your Trusted <span class="dwt-gradient-text">Digital Partner</span> in Delhi NCR</h2>
                            <p class="dwt-lead mb-4">
                                Whether you are launching a startup or modernizing an established enterprise, our Dwarka-based engineering and marketing teams deliver clean execution with full accountability.
                            </p>

                            <ul class="dwt-checklist mb-4">
                                <li><i class="fas fa-check-circle"></i> <span><strong>Website Design &amp; Development</strong> — Custom, responsive, fast-loading builds</span></li>
                                <li><i class="fas fa-check-circle"></i> <span><strong>SEO Services Delhi</strong> — Sustainable page-1 rankings &amp; organic leads</span></li>
                                <li><i class="fas fa-check-circle"></i> <span><strong>Social Media Marketing</strong> — High-engagement reels &amp; paid funnels</span></li>
                                <li><i class="fas fa-check-circle"></i> <span><strong>E-commerce Solutions</strong> — Secure payment gateways &amp; scalable catalogs</span></li>
                                <li><i class="fas fa-check-circle"></i> <span><strong>Google Ads Management</strong> — Cost-effective PPC built for ROI</span></li>
                            </ul>

                            <a href="<?= $base ?>contact" class="dwt-btn dwt-btn-primary">
                                Get Free Consultation Now <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 12. DYNAMIC BLOG & ARTICLES (`blogs` TABLE)
                 =================================================== -->
            <section id="inv-blog" class="dwt-section dwt-section-soft">
                <div class="container">
                    <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
                        <div data-reveal="left">
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Insights &amp; Playbooks
                            </div>
                            <h2 class="dwt-heading mb-0">Explore Blog &amp; <span class="dwt-gradient-text">Articles</span></h2>
                        </div>
                        <a href="<?= $base ?>blog" class="dwt-btn dwt-btn-outline" data-reveal="right">
                            All Articles <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <div class="row g-4">
                        <?php foreach ($dynamic_blogs as $b):
                            $b_img = trim($b['image'] ?? '');
                            if ($b_img !== '' && strpos($b_img, 'assets/') === false && strpos($b_img, 'http') === false) {
                                $b_img = $base . 'admin/assets/img/uploads/' . dwt_encode_path($b_img);
                            } elseif ($b_img !== '' && strpos($b_img, 'http') === false) {
                                $b_img = $base . dwt_encode_path($b_img);
                            } else {
                                $b_img = $base . 'assets/img/blog/post_01.jpg';
                            }
                            $b_url  = !empty($b['slug_url']) ? $base . 'blog/' . urlencode($b['slug_url']) : $base . 'blog';
                            $b_date = !empty($b['created_at']) ? date('d M, Y', strtotime($b['created_at'])) : date('d M, Y');
                            $b_desc = $b['excerpt'] ?? mb_strimwidth(trim(strip_tags($b['content'] ?? '')), 0, 115, '...');
                        ?>
                            <div class="col-lg-4 col-md-6" data-reveal>
                                <article class="dwt-blog-card">
                                    <div class="dwt-blog-thumb">
                                        <a href="<?= htmlspecialchars($b_url, ENT_QUOTES, 'UTF-8') ?>">
                                            <img src="<?= htmlspecialchars($b_img, ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="<?= htmlspecialchars($b['title'], ENT_QUOTES, 'UTF-8') ?>"
                                                 loading="lazy">
                                        </a>
                                    </div>
                                    <div class="dwt-blog-body">
                                        <div>
                                            <div class="dwt-blog-meta">
                                                <span><i class="far fa-user me-1"></i> <?= htmlspecialchars($b['author'] ?: 'Digital Web Trackers', ENT_QUOTES, 'UTF-8') ?></span>
                                                <span><i class="far fa-calendar-alt me-1"></i> <?= $b_date ?></span>
                                            </div>
                                            <h3>
                                                <a href="<?= htmlspecialchars($b_url, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars($b['title'], ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                            </h3>
                                            <p style="font-size:0.92rem;color:var(--dwt-muted);line-height:1.65;margin-bottom:18px;">
                                                <?= htmlspecialchars($b_desc, ENT_QUOTES, 'UTF-8') ?>
                                            </p>
                                        </div>
                                        <a href="<?= htmlspecialchars($b_url, ENT_QUOTES, 'UTF-8') ?>" style="font-weight:700;font-size:14px;color:var(--dwt-primary);text-decoration:none;">
                                            Read Article <i class="fas fa-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- ===================================================
                 13. FINAL CTA BANNER
                 =================================================== -->
            <section class="dwt-section" style="padding:72px 0 90px;">
                <div class="container">
                    <div class="dwt-final-cta" data-reveal>
                        <div class="dwt-eyebrow mx-auto" style="background:rgba(255,255,255,0.12);color:#E0E7FF;">
                            <span class="dwt-eyebrow-dot"></span> Let's Build Something Remarkable
                        </div>
                        <h2 class="text-white mx-auto mb-3" style="font-size:clamp(2rem,4vw,3.1rem);font-weight:800;max-width:740px;">
                            Professional Digital Solutions Built For Your Business Growth
                        </h2>
                        <p class="mx-auto mb-4" style="color:#CBD5E1;max-width:600px;font-size:1.05rem;">
                            Get a custom website, high-ROI ad campaigns, or a complete digital transformation with Digital Web Trackers.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center gap-3">
                            <a href="<?= $base ?>contact" class="dwt-btn dwt-btn-primary">
                                Consulting Now <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                                <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:18px;"></i> Chat on WhatsApp
                            </a>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <!-- Certificate Lightbox Modal -->
        <div id="dwtLightbox" class="dwt-lightbox" onclick="if(event.target===this) dwtCloseLightbox()">
            <button type="button" class="dwt-lightbox-close" onclick="dwtCloseLightbox()" aria-label="Close">&times;</button>
            <img id="dwtLightboxImg" src="" alt="Google Partner Certificate">
        </div>

        <?php include_once 'includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Smooth Scroll Reveal (IntersectionObserver)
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

            // 2. Smooth Number Counters
            document.querySelectorAll('[data-count]').forEach(counter => {
                const target = parseInt(counter.getAttribute('data-count'), 10);
                let current = 0;
                const step = Math.max(1, Math.ceil(target / 40));
                const tick = () => {
                    current += step;
                    if (current >= target) {
                        counter.textContent = target;
                    } else {
                        counter.textContent = current;
                        requestAnimationFrame(tick);
                    }
                };
                tick();
            });

            // 3. About Tabs
            document.querySelectorAll('[data-tab-target]').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('[data-tab-target]').forEach(b => b.classList.remove('active'));
                    document.querySelectorAll('.dwt-tab-panel').forEach(p => p.classList.remove('active'));
                    btn.classList.add('active');
                    const panel = document.getElementById(btn.getAttribute('data-tab-target'));
                    if (panel) panel.classList.add('active');
                });
            });

            // 4. Monthly / Yearly Plan Toggle
            document.querySelectorAll('[data-plan-target]').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('[data-plan-target]').forEach(b => b.classList.remove('active'));
                    document.querySelectorAll('.dwt-plan-panel').forEach(p => p.style.display = 'none');
                    btn.classList.add('active');
                    const panel = document.getElementById(btn.getAttribute('data-plan-target'));
                    if (panel) panel.style.display = 'block';
                });
            });

            // 5. FAQ Accordion
            document.querySelectorAll('.dwt-faq-trigger').forEach(trigger => {
                trigger.addEventListener('click', () => {
                    const item = trigger.closest('.dwt-faq-item');
                    const isOpen = item.classList.contains('open');
                    document.querySelectorAll('.dwt-faq-item').forEach(i => i.classList.remove('open'));
                    if (!isOpen) item.classList.add('open');
                });
            });

            // 6. Initialize Swiper Carousels (uses Swiper loaded in links.php / footer.php)
            if (typeof Swiper !== 'undefined') {
                new Swiper('.dwt-services-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 24,
                    loop: true,
                    observer: true,
                    observeParents: true,
                    roundLengths: true,
                    watchOverflow: true,
                    autoplay: { delay: 4200, disableOnInteraction: false },
                    navigation: {
                        nextEl: '.dwt-svc-next',
                        prevEl: '.dwt-svc-prev'
                    },
                    breakpoints: {
                        640: { slidesPerView: 2 },
                        1024: { slidesPerView: 3 }
                    }
                });

                new Swiper('.dwt-testimonial-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 24,
                    loop: true,
                    observer: true,
                    observeParents: true,
                    roundLengths: true,
                    watchOverflow: true,
                    autoplay: { delay: 5000, disableOnInteraction: false },
                    navigation: {
                        nextEl: '.dwt-tst-next',
                        prevEl: '.dwt-tst-prev'
                    }
                });
            }
        });

        // 7. Certificate Lightbox
        function dwtOpenLightbox(src) {
            document.getElementById('dwtLightboxImg').src = src;
            document.getElementById('dwtLightbox').classList.add('open');
            document.body.style.overflow = 'hidden';
        }
        function dwtCloseLightbox() {
            document.getElementById('dwtLightbox').classList.remove('open');
            document.body.style.overflow = '';
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') dwtCloseLightbox();
        });
    </script>
</body>

</html>
