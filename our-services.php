<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$db = $conn ?? ($con ?? ($mysqli ?? null));

function dwt_srv_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

function dwt_srv_initials($name) {
    $words = preg_split('/\s+/', trim($name));
    $init = '';
    foreach ($words as $w) {
        if ($w !== '') $init .= strtoupper(substr($w, 0, 1));
        if (strlen($init) >= 2) break;
    }
    return $init ?: 'DW';
}

// Sanitized Contact Values from DB
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$wa_link       = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I would like to discuss your IT & digital marketing services.');
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');

// 1. Fetch Dynamic Subcategories Map (`sub_categories` table)
$subcat_map = [];
if ($db instanceof mysqli) {
    $sc_res = @$db->query("SELECT cate_id, categories, slug_url FROM sub_categories WHERE status = 1 ORDER BY id ASC");
    if ($sc_res && $sc_res->num_rows > 0) {
        while ($sc = $sc_res->fetch_assoc()) {
            $subcat_map[(int)$sc['cate_id']] = [
                'name' => trim($sc['categories']),
                'slug' => trim($sc['slug_url'])
            ];
        }
    }
}

// 2. Fetch Dynamic Active Services (`products` table, fallback to get_product())
$raw_services = [];
if ($db instanceof mysqli) {
    $p_res = @$db->query("SELECT id, pro_id, pro_name, pro_cate, pro_sub_cate, short_desc, description, trending, new_arrival, pro_img, slug_url, meta_desc FROM products WHERE status = 1 ORDER BY trending DESC, id ASC");
    if ($p_res && $p_res->num_rows > 0) {
        while ($row = $p_res->fetch_assoc()) {
            $raw_services[] = $row;
        }
    }
}
if (empty($raw_services) && function_exists('get_product')) {
    $gp = get_product();
    if (is_array($gp)) $raw_services = $gp;
}

// Normalize Services & Assign Clean Dynamic Filter Categories
$services_list = [];
$filter_groups = []; // slug => ['label' => ..., 'count' => ...]

foreach ($raw_services as $s) {
    $name      = trim($s['pro_name'] ?? 'Digital Service');
    $slug      = trim($s['slug_url'] ?? '');
    $sub_id    = (int)($s['pro_sub_cate'] ?? 0);
    $lowerName = strtolower($name);

    // Determine category label & slug (respects DB sub_categories first, smart fallback for pro_sub_cate = 0)
    if ($sub_id > 0 && isset($subcat_map[$sub_id]) && !in_array(strtolower($subcat_map[$sub_id]['name']), ['all products', 'our services'])) {
        $cat_label = $subcat_map[$sub_id]['name'];
        $cat_slug  = $subcat_map[$sub_id]['slug'] ?: strtolower(preg_replace('/[^a-z0-9]+/i', '-', $cat_label));
    } elseif (strpos($lowerName, 'seo') !== false || strpos($lowerName, 'marketing') !== false || strpos($lowerName, 'social') !== false || strpos($lowerName, 'search engine') !== false) {
        $cat_label = 'Digital Marketing';
        $cat_slug  = 'digital-marketing';
    } elseif (strpos($lowerName, 'app') !== false || strpos($lowerName, 'mobile') !== false) {
        $cat_label = 'Applications';
        $cat_slug  = 'applications';
    } elseif (strpos($lowerName, 'ui/ux') !== false || strpos($lowerName, 'designing') !== false || strpos($lowerName, 'design') !== false) {
        $cat_label = 'Website Designing';
        $cat_slug  = 'website-designing';
    } else {
        $cat_label = 'Website Development';
        $cat_slug  = 'website-development';
    }

    if (!isset($filter_groups[$cat_slug])) {
        $filter_groups[$cat_slug] = ['label' => $cat_label, 'count' => 0];
    }
    $filter_groups[$cat_slug]['count']++;

    // Clean short description excerpt
    $excerpt = trim(strip_tags($s['short_desc'] ?? ''));
    if ($excerpt === '') {
        $excerpt = trim(strip_tags($s['meta_desc'] ?? ''));
    }
    if ($excerpt === '' || strtolower($excerpt) === strtolower($name)) {
        $excerpt = trim(strip_tags($s['description'] ?? ''));
    }
    $excerpt = preg_replace('/\s+/', ' ', html_entity_decode($excerpt, ENT_QUOTES, 'UTF-8'));
    if (mb_strlen($excerpt) > 130) {
        $excerpt = mb_strimwidth($excerpt, 0, 128, '...');
    }
    if ($excerpt === '') {
        $excerpt = 'Result-driven ' . $name . ' crafted by Digital Web Trackers for Delhi NCR & pan-India businesses.';
    }

    // Resolve image safely (handles filenames with spaces + fallback if missing)
    $img_raw = trim($s['pro_img'] ?? '');
    $img_url = '';
    if ($img_raw !== '') {
        if (strpos($img_raw, 'http') === 0) {
            $img_url = $img_raw;
        } elseif (file_exists(__DIR__ . '/admin/assets/img/uploads/' . $img_raw)) {
            $img_url = $base . 'admin/assets/img/uploads/' . dwt_srv_encode_path($img_raw);
        } elseif (file_exists(__DIR__ . '/' . ltrim($img_raw, '/'))) {
            $img_url = $base . dwt_srv_encode_path($img_raw);
        } else {
            // Keep expected URL if running behind remote storage / relative path
            $img_url = $base . 'admin/assets/img/uploads/' . dwt_srv_encode_path($img_raw);
        }
    }

    // Pick crisp category icon
    $icon = 'fas fa-layer-group';
    if ($cat_slug === 'digital-marketing') $icon = 'fas fa-chart-line';
    elseif ($cat_slug === 'applications') $icon = 'fas fa-mobile-alt';
    elseif ($cat_slug === 'website-designing') $icon = 'fas fa-palette';
    elseif ($cat_slug === 'website-development') $icon = 'fas fa-code';

    $services_list[] = [
        'name'      => $name,
        'slug'      => $slug,
        'cat_label' => $cat_label,
        'cat_slug'  => $cat_slug,
        'excerpt'   => $excerpt,
        'img_url'   => $img_url,
        'trending'  => (int)($s['trending'] ?? 0),
        'icon'      => $icon
    ];
}

// 3. Dynamic Testimonials from `testimonials` table (auto-skips legacy dummy garden pipe entries)
$srv_testimonials = [];
if ($db instanceof mysqli) {
    $t_res = @$db->query("SELECT client_name, client_title, client_company, client_photo, testimonial_text, rating FROM testimonials ORDER BY featured DESC, display_order ASC, id DESC LIMIT 8");
    if ($t_res && $t_res->num_rows > 0) {
        while ($row = $t_res->fetch_assoc()) {
            if (stripos($row['testimonial_text'], 'garden pipe') === false) {
                $srv_testimonials[] = $row;
            }
        }
    }
}
if (empty($srv_testimonials)) {
    $srv_testimonials = [
        ['client_name' => 'Harshit Verma', 'client_title' => 'Director', 'client_company' => 'Dwarka, Delhi', 'client_photo' => 'assets/img/avatar/user-3.jpg', 'testimonial_text' => 'Web design modern, fast aur mobile friendly hai. Exactly wahi deliver kiya jo discuss hua tha. Very satisfied with the delivery.', 'rating' => 5],
        ['client_name' => 'Komal Verma', 'client_title' => 'Marketing Head', 'client_company' => 'Delhi NCR', 'client_photo' => 'assets/img/avatar/user-4.jpg', 'testimonial_text' => 'They understand business needs properly. Marketing strategy simple but effective thi. Totally satisfied with the service.', 'rating' => 5],
        ['client_name' => 'Aadhavan', 'client_title' => 'Entrepreneur', 'client_company' => 'India', 'client_photo' => 'assets/img/avatar/user-5.jpg', 'testimonial_text' => 'Their digital marketing strategies helped us increase leads and online visibility. A highly skilled and dedicated team.', 'rating' => 5],
        ['client_name' => 'Rohit Dubey', 'client_title' => 'Business Owner', 'client_company' => 'Delhi NCR', 'client_photo' => 'assets/img/avatar/user-1.jpg', 'testimonial_text' => 'Overall experience smooth raha. Web development, SEO aur marketing sab ek hi jagah mil gaya. Definitely value for money.', 'rating' => 5],
        ['client_name' => 'Shalini Jangra', 'client_title' => 'Founder', 'client_company' => 'New Delhi', 'client_photo' => 'assets/img/avatar/user-2.jpg', 'testimonial_text' => 'Kaafi supportive team hai. Har stage pe update dete rahe — from planning to final delivery. Trustworthy service.', 'rating' => 5]
    ];
}

// Check local showcase image
$has_video_img = file_exists(__DIR__ . '/assets/img/bg/video_img.jpg');

// Build Service ItemList JSON-LD Schema dynamically
$schema_items = [];
foreach ($services_list as $idx => $srv) {
    $schema_items[] = [
        '@type'    => 'ListItem',
        'position' => $idx + 1,
        'name'     => $srv['name'],
        'url'      => $base . 'service-details/' . $srv['slug']
    ];
}
$services_schema = json_encode([
    '@context'        => 'https://schema.org',
    '@type'           => 'ItemList',
    'name'            => 'Digital Web Trackers IT & Digital Marketing Services',
    'itemListElement' => $schema_items
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Our Services | Digital Web Trackers - Web Development, SEO &amp; IT Solutions Delhi NCR</title>
    <meta name="description" content="Explore <?= count($services_list) ?>+ dynamic IT & digital marketing services by Digital Web Trackers in Dwarka, New Delhi — custom websites, e-commerce, mobile apps, SEO, PPC, and CRM.">
    <meta property="og:title" content="Our Services | Digital Web Trackers - Delhi NCR">
    <meta property="og:description" content="Custom PHP/WordPress web design, e-commerce stores, mobile apps, SEO & Google Ads engineered for business growth.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'our-services.php', ENT_QUOTES, 'UTF-8') ?>">

    <script type="application/ld+json"><?= $services_schema ?></script>

    <?php include 'links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN DYNAMIC SERVICES PAGE
           ========================================================= */
        :root {
            --dwt-primary: #6338F6;
            --dwt-primary-dark: #4C23D8;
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

        .dwt-sec { padding: 88px 0; position: relative; }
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
        .dwt-btn-primary:hover { transform: translateY(-3px); box-shadow: 0 18px 40px rgba(99, 56, 246, 0.5); }

        .dwt-btn-glass {
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(10px);
        }
        .dwt-btn-glass:hover { background: rgba(255, 255, 255, 0.16); transform: translateY(-2px); }

        .dwt-btn-outline {
            background: transparent;
            color: var(--dwt-primary) !important;
            border: 1.5px solid rgba(99, 56, 246, 0.32);
        }
        .dwt-btn-outline:hover { background: var(--dwt-primary); color: #FFFFFF !important; border-color: var(--dwt-primary); }

        /* Scroll Reveal */
        [data-reveal] {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1), transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        }
        [data-reveal].is-visible { opacity: 1; transform: translate(0, 0); }

        /* 1. HERO */
        .dwt-page-hero {
            background: radial-gradient(circle at 16% 24%, rgba(99, 56, 246, 0.36), transparent 44%),
                        radial-gradient(circle at 86% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 92px 0 92px;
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

        .dwt-hero-search {
            max-width: 580px;
            margin: 28px auto 0;
            position: relative;
        }
        .dwt-hero-search input {
            width: 100%;
            height: 56px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.09);
            backdrop-filter: blur(12px);
            padding: 0 20px 0 50px;
            color: #FFFFFF;
            font-size: 15px;
            outline: none;
            transition: var(--dwt-ease);
        }
        .dwt-hero-search input::placeholder { color: #94A3B8; }
        .dwt-hero-search input:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #8B5CF6;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.25);
        }
        .dwt-hero-search i {
            position: absolute;
            left: 19px;
            top: 50%;
            transform: translateY(-50%);
            color: #A5B4FC;
            font-size: 16px;
        }

        /* 2. FILTER BAR & DYNAMIC SERVICE CARDS */
        .dwt-filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 36px;
        }
        .dwt-filter-btn {
            border: 1.5px solid var(--dwt-border);
            background: #FFFFFF;
            color: var(--dwt-muted);
            padding: 10px 20px;
            border-radius: 999px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--dwt-ease);
        }
        .dwt-filter-btn:hover,
        .dwt-filter-btn.active {
            background: var(--dwt-primary);
            color: #FFFFFF;
            border-color: var(--dwt-primary);
            box-shadow: 0 8px 22px rgba(99, 56, 246, 0.28);
        }

        .dwt-srv-card {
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
        .dwt-srv-card:hover {
            transform: translateY(-7px);
            border-color: rgba(99, 56, 246, 0.4);
            box-shadow: var(--dwt-shadow-lg);
        }

        .dwt-srv-thumb {
            position: relative;
            height: 225px;
            background: linear-gradient(135deg, #0D1024 0%, #1F1754 100%);
            overflow: hidden;
        }
        .dwt-srv-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.65s ease;
        }
        .dwt-srv-card:hover .dwt-srv-thumb img { transform: scale(1.08); }

        .dwt-srv-thumb::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(9, 11, 22, 0.08) 0%, rgba(9, 11, 22, 0.62) 100%);
            pointer-events: none;
        }

        .dwt-srv-badges {
            position: absolute;
            top: 14px;
            left: 14px;
            right: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            z-index: 2;
        }
        .dwt-srv-cat-pill {
            background: rgba(9, 11, 22, 0.78);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 5px 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .dwt-srv-cat-pill i { color: #38BDF8; }

        .dwt-srv-hot-pill {
            background: var(--dwt-gradient);
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 999px;
            box-shadow: 0 6px 14px rgba(99, 56, 246, 0.4);
        }

        .dwt-srv-body {
            padding: 24px 24px 26px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .dwt-srv-body h3 {
            font-size: 1.24rem;
            font-weight: 800;
            margin-bottom: 10px;
        }
        .dwt-srv-body h3 a {
            color: var(--dwt-text) !important;
            text-decoration: none !important;
            transition: color 0.2s ease;
        }
        .dwt-srv-body h3 a:hover { color: var(--dwt-primary) !important; }

        .dwt-srv-body p {
            font-size: 0.92rem;
            color: var(--dwt-muted);
            line-height: 1.65;
            margin-bottom: 20px;
        }

        .dwt-srv-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-top: 16px;
            border-top: 1px solid var(--dwt-border);
        }
        .dwt-srv-details-link {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13.5px;
            font-weight: 800;
            color: var(--dwt-primary) !important;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: gap 0.25s ease;
        }
        .dwt-srv-card:hover .dwt-srv-details-link { gap: 11px; }

        .dwt-srv-quote-chip {
            font-size: 12px;
            font-weight: 700;
            padding: 6px 13px;
            border-radius: 9px;
            background: #EEF2FF;
            color: var(--dwt-primary) !important;
            text-decoration: none !important;
            transition: var(--dwt-ease);
        }
        .dwt-srv-quote-chip:hover { background: var(--dwt-primary); color: #FFFFFF !important; }

        /* 3. WHY CHOOSE DWT + VIDEO SECTION (DARK) */
        .dwt-video-box {
            position: relative;
            border-radius: 24px;
            overflow: hidden;
            height: 410px;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.45);
            border: 1px solid var(--dwt-border-dark);
        }
        .dwt-video-box img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .dwt-video-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(9, 11, 22, 0.56), rgba(99, 56, 246, 0.28));
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .dwt-play-btn {
            width: 80px;
            height: 80px;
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
        .dwt-play-btn:hover { transform: scale(1.08); box-shadow: 0 0 0 22px rgba(99, 56, 246, 0.36); }

        .dwt-feature-pill-list {
            list-style: none;
            padding: 0;
            margin: 26px 0 30px;
            display: grid;
            gap: 14px;
        }
        .dwt-feature-pill-list li {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            padding: 14px 18px;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid var(--dwt-border-dark);
            font-size: 0.95rem;
            color: #E2E8F0;
        }
        .dwt-feature-pill-list i { color: #38BDF8; margin-top: 4px; font-size: 16px; flex-shrink: 0; }

        /* 4. 4-STEP DELIVERY PROCESS */
        .dwt-proc-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 22px;
            padding: 28px 24px;
            box-shadow: var(--dwt-shadow-sm);
            height: 100%;
            transition: var(--dwt-ease);
        }
        .dwt-proc-card:hover { transform: translateY(-5px); border-color: rgba(99, 56, 246, 0.35); box-shadow: var(--dwt-shadow-lg); }
        .dwt-proc-num {
            width: 44px;
            height: 44px;
            border-radius: 13px;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }

        /* 5. TESTIMONIALS SWIPER (OVERFLOW LOCKED) */
        .dwt-srv-tst-swiper {
            overflow: hidden !important;
            position: relative;
            width: 100%;
            padding: 8px 4px 16px;
        }
        .dwt-srv-tst-swiper .swiper-wrapper { display: flex; box-sizing: content-box; }
        .dwt-srv-tst-swiper .swiper-slide { height: auto; box-sizing: border-box; }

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
        .dwt-review-card:hover { transform: translateY(-5px); box-shadow: var(--dwt-shadow-lg); border-color: rgba(99, 56, 246, 0.3); }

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

        /* 6. CTA BANNER */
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
            .dwt-video-box { height: 320px; }
        }
        @media (max-width: 767px) {
            .dwt-page-hero { padding: 70px 0 68px; }
            .dwt-cta-box { padding: 38px 24px; }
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

            <!-- 1. HERO WITH INSTANT SERVICE SEARCH -->
            <section class="dwt-page-hero text-center">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill" data-reveal>
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Our Services</span>
                    </div>
                    <h1 class="text-white mb-3" style="font-size:clamp(2.25rem,4.6vw,3.7rem);font-weight:800;" data-reveal>
                        IT &amp; Digital <span class="dwt-grad-text">Services</span> Built to Scale
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:670px;font-size:1.05rem;line-height:1.75;" data-reveal>
                        We combine sharp strategy, clean full-stack engineering, and Google-certified marketing to help Delhi NCR &amp; Indian brands grow faster online.
                    </p>

                    <div class="dwt-hero-search" data-reveal>
                        <i class="fas fa-search"></i>
                        <input type="text" id="dwtSrvSearch" placeholder="Search services (e.g. Website, E-commerce, SEO, App, UI/UX, Redesign)...">
                    </div>
                </div>
            </section>

            <!-- 2. DYNAMIC SERVICES CATALOG (`products` + `sub_categories` DB) -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="row align-items-end mb-4 gy-3">
                        <div class="col-lg-7" data-reveal>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> <?= count($services_list) ?> Dynamic Solutions Available
                            </div>
                            <h2 class="dwt-heading mb-0">We Combine Strategy With <span class="dwt-grad-text">Execution</span></h2>
                        </div>
                        <div class="col-lg-5" data-reveal>
                            <p class="dwt-lead">
                                Every service below is managed dynamically and customized for your exact business model, audience, and budget.
                            </p>
                        </div>
                    </div>

                    <!-- Dynamic Category Filter Pills -->
                    <div class="dwt-filter-bar" data-reveal>
                        <button type="button" class="dwt-filter-btn active" data-filter="all">
                            All Services (<?= count($services_list) ?>)
                        </button>
                        <?php foreach ($filter_groups as $f_slug => $f_data): ?>
                            <button type="button" class="dwt-filter-btn" data-filter="<?= htmlspecialchars($f_slug, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($f_data['label'], ENT_QUOTES, 'UTF-8') ?> (<?= $f_data['count'] ?>)
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Dynamic Service Cards Grid -->
                    <div class="row g-4" id="dwtSrvGrid">
                        <?php foreach ($services_list as $srv):
                            $detail_url = $base . 'service-details/' . $srv['slug'];
                            $quote_url  = $base . 'contact.php?service=' . urlencode($srv['name']);
                        ?>
                            <div class="col-lg-4 col-md-6 dwt-srv-col"
                                 data-cat="<?= htmlspecialchars($srv['cat_slug'], ENT_QUOTES, 'UTF-8') ?>"
                                 data-search="<?= htmlspecialchars(strtolower($srv['name'] . ' ' . $srv['cat_label'] . ' ' . $srv['excerpt']), ENT_QUOTES, 'UTF-8') ?>"
                                 data-reveal>
                                <article class="dwt-srv-card">
                                    <div class="dwt-srv-thumb">
                                        <a href="<?= htmlspecialchars($detail_url, ENT_QUOTES, 'UTF-8') ?>">
                                            <?php if ($srv['img_url'] !== ''): ?>
                                                <img src="<?= htmlspecialchars($srv['img_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                     alt="<?= htmlspecialchars($srv['name'], ENT_QUOTES, 'UTF-8') ?>"
                                                     loading="lazy"
                                                     onerror="this.onerror=null;this.src='<?= $base ?>assets/img/about/ab1.jpg';">
                                            <?php else: ?>
                                                <img src="<?= $base ?>assets/img/about/ab1.jpg" alt="<?= htmlspecialchars($srv['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                            <?php endif; ?>
                                        </a>
                                        <div class="dwt-srv-badges">
                                            <span class="dwt-srv-cat-pill">
                                                <i class="<?= htmlspecialchars($srv['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                                                <?= htmlspecialchars($srv['cat_label'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <?php if ($srv['trending'] === 1): ?>
                                                <span class="dwt-srv-hot-pill"><i class="fas fa-fire me-1"></i> Popular</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="dwt-srv-body">
                                        <div>
                                            <h3>
                                                <a href="<?= htmlspecialchars($detail_url, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars($srv['name'], ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                            </h3>
                                            <p><?= htmlspecialchars($srv['excerpt'], ENT_QUOTES, 'UTF-8') ?></p>
                                        </div>
                                        <div class="dwt-srv-footer">
                                            <a href="<?= htmlspecialchars($detail_url, ENT_QUOTES, 'UTF-8') ?>" class="dwt-srv-details-link">
                                                View Details <i class="fas fa-arrow-right"></i>
                                            </a>
                                            <a href="<?= htmlspecialchars($quote_url, ENT_QUOTES, 'UTF-8') ?>" class="dwt-srv-quote-chip">
                                                Get Quote
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="dwtSrvEmpty" class="text-center py-5" style="display:none;">
                        <i class="fas fa-search mb-3" style="font-size:32px;color:#94A3B8;"></i>
                        <h4 class="mb-2">No matching service found</h4>
                        <p class="text-muted mb-3">Need a custom solution? Tell us your requirement directly on WhatsApp or our contact form.</p>
                        <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">Request Custom Solution</a>
                    </div>
                </div>
            </section>

            <!-- 3. WHY CHOOSE DIGITAL WEB TRACKERS (UPGRADED VIDEO SHOWCASE) -->
            <section class="dwt-sec dwt-sec-dark">
                <div class="container">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-6" data-reveal>
                            <div class="dwt-video-box">
                                <img src="<?= $base . ($has_video_img ? 'assets/img/bg/video_img.jpg' : 'assets/img/about/vp1.jpg') ?>"
                                     alt="Why Choose Digital Web Trackers Delhi NCR" loading="lazy">
                                <div class="dwt-video-overlay">
                                    <a class="dwt-play-btn popup-video" href="https://www.youtube.com/watch?v=cRXm1p-CNyk" aria-label="Watch Agency Overview">
                                        <i class="fas fa-play" style="margin-left:4px;"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 ps-lg-5" data-reveal>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Why Choose Digital Web Trackers?
                            </div>
                            <h2 class="dwt-heading">Engineered for Speed, Rankings &amp; <span class="dwt-grad-text">Real Leads</span></h2>
                            <p class="dwt-lead">
                                Over 12+ years in Dwarka, New Delhi, we have perfected a repeatable system that turns websites and ad budgets into predictable client inquiries.
                            </p>

                            <ul class="dwt-feature-pill-list">
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <div><strong class="text-white">Full Custom Admin &amp; Dynamic Control:</strong> Update products, blogs, SEO meta &amp; banners yourself anytime.</div>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <div><strong class="text-white">SEO-Ready From Day One:</strong> Clean URLs, fast mobile Core Web Vitals, Open Graph &amp; JSON-LD schema baked in.</div>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <div><strong class="text-white">Google Certified Marketing Team:</strong> Transparent GA4 &amp; Google Ads dashboards with zero hidden charges.</div>
                                </li>
                            </ul>

                            <div class="d-flex flex-wrap gap-3">
                                <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">
                                    Book Free Consultation <i class="fas fa-arrow-right"></i>
                                </a>
                                <a href="<?= $base ?>why-choose-us.php" class="dwt-btn dwt-btn-glass">
                                    Why Trust Us
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. HOW WE DELIVER (4-STEP WORKFLOW) -->
            <section class="dwt-sec">
                <div class="container">
                    <div class="text-center mx-auto mb-5" style="max-width:650px;" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Our Delivery Process
                        </div>
                        <h2 class="dwt-heading">From Brief to Launch in <span class="dwt-grad-text">4 Clear Steps</span></h2>
                        <p class="dwt-lead">No guesswork, no disappearing developers — live staging previews at every milestone.</p>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-proc-card">
                                <div class="dwt-proc-num">01</div>
                                <h4 style="font-size:1.1rem;font-weight:800;margin-bottom:8px;">Discovery &amp; Audit</h4>
                                <p style="font-size:0.9rem;color:var(--dwt-muted);margin:0;line-height:1.65;">We map your business goals, target Delhi NCR / pan-India keywords, and competitor benchmarks.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-proc-card">
                                <div class="dwt-proc-num">02</div>
                                <h4 style="font-size:1.1rem;font-weight:800;margin-bottom:8px;">UI/UX Architecture</h4>
                                <p style="font-size:0.9rem;color:var(--dwt-muted);margin:0;line-height:1.65;">Mobile-first layouts designed specifically to build instant trust and maximize WhatsApp/form leads.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-proc-card">
                                <div class="dwt-proc-num">03</div>
                                <h4 style="font-size:1.1rem;font-weight:800;margin-bottom:8px;">Dynamic Build &amp; QA</h4>
                                <p style="font-size:0.9rem;color:var(--dwt-muted);margin:0;line-height:1.65;">Clean PHP/MySQL/WordPress coding, technical SEO setup, and rigorous mobile + desktop testing.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-proc-card">
                                <div class="dwt-proc-num">04</div>
                                <h4 style="font-size:1.1rem;font-weight:800;margin-bottom:8px;">Launch &amp; Growth</h4>
                                <p style="font-size:0.9rem;color:var(--dwt-muted);margin:0;line-height:1.65;">Smooth server deployment, SSL/sitemap indexing, and continuous SEO/Ads scaling support.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. DYNAMIC CLIENT TESTIMONIALS (OVERFLOW LOCKED) -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
                        <div data-reveal>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Client Reviews
                            </div>
                            <h2 class="dwt-heading mb-0">Trusted by <span class="dwt-grad-text">300+ Happy Clients</span></h2>
                        </div>
                        <div class="d-flex gap-2" data-reveal>
                            <button type="button" class="dwt-slider-nav dwt-stst-prev" aria-label="Previous Review"><i class="fas fa-arrow-left"></i></button>
                            <button type="button" class="dwt-slider-nav dwt-stst-next" aria-label="Next Review"><i class="fas fa-arrow-right"></i></button>
                        </div>
                    </div>

                    <div class="swiper swiper-container dwt-srv-tst-swiper" data-reveal>
                        <div class="swiper-wrapper">
                            <?php foreach ($srv_testimonials as $t):
                                $photo_rel = trim($t['client_photo'] ?? '');
                                $photo_url = '';
                                if ($photo_rel !== '') {
                                    if (strpos($photo_rel, 'http') === 0) {
                                        $photo_url = $photo_rel;
                                    } elseif (file_exists(__DIR__ . '/' . ltrim($photo_rel, '/'))) {
                                        $photo_url = $base . dwt_srv_encode_path($photo_rel);
                                    } elseif (file_exists(__DIR__ . '/admin/assets/img/uploads/' . ltrim($photo_rel, '/'))) {
                                        $photo_url = $base . 'admin/assets/img/uploads/' . dwt_srv_encode_path($photo_rel);
                                    }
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
                                            <p style="font-size:0.96rem;line-height:1.75;color:var(--dwt-text);margin-bottom:20px;">
                                                "<?= htmlspecialchars($t['testimonial_text'], ENT_QUOTES, 'UTF-8') ?>"
                                            </p>
                                        </div>
                                        <div class="d-flex align-items-center gap-3 pt-3" style="border-top:1px solid var(--dwt-border);">
                                            <div class="dwt-tst-avatar">
                                                <?php if ($photo_url !== ''): ?>
                                                    <img src="<?= htmlspecialchars($photo_url, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($t['client_name'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?php else: ?>
                                                    <?= dwt_srv_initials($t['client_name']) ?>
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

            <!-- 6. FINAL CTA BANNER -->
            <section class="dwt-sec" style="padding:72px 0 90px;">
                <div class="container">
                    <div class="dwt-cta-box" data-reveal>
                        <div style="max-width:640px;">
                            <div class="dwt-eyebrow" style="background:rgba(255,255,255,0.12);color:#E0E7FF;">
                                <span class="dwt-eyebrow-dot"></span> Let's Start Building
                            </div>
                            <h2 class="text-white mb-2" style="font-size:clamp(1.8rem,3.4vw,2.6rem);font-weight:800;">
                                Looking for the Best IT Business Solutions?
                            </h2>
                            <p class="mb-0" style="color:#CBD5E1;">Tell us what you want to build or promote — get a clear proposal and timeline within 2 hours.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">
                                Get a Free Quote <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                                <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:18px;"></i> WhatsApp Us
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
            const revealEls = document.querySelectorAll('[data-reveal]');
            if ('IntersectionObserver' in window) {
                const io = new IntersectionObserver((entries, obs) => {
                    entries.forEach(e => {
                        if (e.isIntersecting) {
                            e.target.classList.add('is-visible');
                            obs.unobserve(e.target);
                        }
                    });
                }, { threshold: 0.08 });
                revealEls.forEach(el => io.observe(el));
            } else {
                revealEls.forEach(el => el.classList.add('is-visible'));
            }

            // 2. Dynamic Category Filter + Live Search
            const filterBtns = document.querySelectorAll('.dwt-filter-btn');
            const cards = Array.from(document.querySelectorAll('.dwt-srv-col'));
            const searchInput = document.getElementById('dwtSrvSearch');
            const emptyBox = document.getElementById('dwtSrvEmpty');
            let activeCat = 'all';

            const applyFilter = () => {
                const q = (searchInput?.value || '').trim().toLowerCase();
                let visibleCount = 0;
                cards.forEach(card => {
                    const cCat = card.getAttribute('data-cat');
                    const cText = card.getAttribute('data-search') || '';
                    const matchCat = (activeCat === 'all' || cCat === activeCat);
                    const matchText = (q === '' || cText.includes(q));
                    if (matchCat && matchText) {
                        card.style.display = '';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });
                if (emptyBox) emptyBox.style.display = visibleCount === 0 ? 'block' : 'none';
            };

            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeCat = btn.getAttribute('data-filter');
                    applyFilter();
                });
            });

            searchInput?.addEventListener('input', applyFilter);

            // 3. Testimonials Swiper (overflow locked)
            if (typeof Swiper !== 'undefined') {
                new Swiper('.dwt-srv-tst-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 24,
                    loop: true,
                    observer: true,
                    observeParents: true,
                    roundLengths: true,
                    watchOverflow: true,
                    autoplay: { delay: 4600, disableOnInteraction: false },
                    navigation: {
                        nextEl: '.dwt-stst-next',
                        prevEl: '.dwt-stst-prev'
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
