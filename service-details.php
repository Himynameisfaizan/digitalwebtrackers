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

if (empty($_SESSION['dwt_sd_csrf'])) {
    $_SESSION['dwt_sd_csrf'] = bin2hex(random_bytes(16));
}

function dwt_sd_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

function dwt_sd_initials($name) {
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
$wa_base       = 'https://wa.me/91' . $wp_10;
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');
$work_hours    = trim($contact['working_hours'] ?? 'Mon – Sat, 10:00 AM – 6:30 PM');

// Resolve Slug / ID from GET or clean URL (/service/<slug>)
$slug = '';
foreach (['slug', 'slug_url', 'alias', 'url', 'service'] as $param) {
    if (!empty($_GET[$param])) { $slug = trim((string)$_GET[$param]); break; }
}
$req_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($slug === '' && $req_id === 0) {
    $req_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (preg_match('#(?:service|service-details)/([^/]+)$#i', $req_path, $m)) {
        $slug = urldecode($m[1]);
    }
}
$slug = trim($slug, '/');

// Load from `services` table FIRST, fall back to `products` table seamlessly
$all_services = [];
$service = null;
$using_services_table = false;

if ($db instanceof mysqli) {
    $chk = @$db->query("SHOW TABLES LIKE 'services'");
    if ($chk && $chk->num_rows > 0) {
        $res_all = @$db->query("SELECT * FROM services WHERE status = 1 ORDER BY is_featured DESC, display_order ASC, id ASC");
        if ($res_all && $res_all->num_rows > 0) {
            $using_services_table = true;
            while ($row = $res_all->fetch_assoc()) {
                $item = [
                    'id'            => (int)$row['id'],
                    'name'          => trim($row['title']),
                    'slug'          => trim($row['slug_url']),
                    'category'      => trim($row['category'] ?: 'IT Solutions'),
                    'short_desc'    => trim($row['short_desc'] ?? ''),
                    'description'   => trim($row['description'] ?? ''),
                    'key_features'  => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $row['key_features'] ?? '')))),
                    'starting_price'=> trim($row['starting_price'] ?? ''),
                    'delivery_time' => trim($row['delivery_time'] ?? ''),
                    'image'         => trim($row['image'] ?? ''),
                    'meta_title'    => trim($row['meta_title'] ?? ''),
                    'meta_desc'     => trim($row['meta_desc'] ?? ''),
                    'meta_key'      => trim($row['meta_key'] ?? '')
                ];
                $all_services[] = $item;
                if (($slug !== '' && strcasecmp($item['slug'], $slug) === 0) || ($req_id > 0 && $item['id'] === $req_id)) {
                    $service = $item;
                }
            }
        }
    }

    // Fallback to `products` if `services` table not imported yet OR slug only exists in `products`
    if (!$using_services_table || ($slug !== '' && $service === null)) {
        $p_res = @$db->query("SELECT id, pro_id, pro_name, short_desc, description, pro_img, slug_url, meta_title, meta_desc, meta_key FROM products WHERE status = 1 ORDER BY trending DESC, id ASC");
        if ($p_res && $p_res->num_rows > 0) {
            while ($r = $p_res->fetch_assoc()) {
                $item = [
                    'id'            => (int)$r['id'],
                    'name'          => trim($r['pro_name']),
                    'slug'          => trim($r['slug_url']),
                    'category'      => 'IT & Digital Solutions',
                    'short_desc'    => trim($r['short_desc'] ?? ''),
                    'description'   => trim($r['description'] ?? ''),
                    'key_features'  => [],
                    'starting_price'=> '',
                    'delivery_time' => '',
                    'image'         => trim($r['pro_img'] ?? ''),
                    'meta_title'    => trim($r['meta_title'] ?? ''),
                    'meta_desc'     => trim($r['meta_desc'] ?? ''),
                    'meta_key'      => trim($r['meta_key'] ?? '')
                ];
                if (!$using_services_table) $all_services[] = $item;
                if ($service === null && (($slug !== '' && strcasecmp($item['slug'], $slug) === 0) || ($req_id > 0 && ($item['id'] === $req_id || (int)$r['pro_id'] === $req_id)))) {
                    $service = $item;
                }
            }
        }
    }
}

// If a specific service slug/id was requested and not found in DB -> serve Custom 404 page
if ($service === null && ($slug !== '' || $req_id > 0)) {
    require __DIR__ . '/404.php';
    exit;
}

if ($service === null && !empty($all_services)) {
    $service = $all_services[0];
}

// Extract normalized fields
$srv_id       = (int)($service['id'] ?? 0);
$srv_name     = $service['name'] ?? 'Website Design & Development';
$srv_slug     = $service['slug'] ?? 'digital-web-trackers-website-design-development';
$srv_cat      = $service['category'] ?? 'IT & Digital Solutions';
$srv_short    = $service['short_desc'] ?? '';
$srv_desc     = $service['description'] ?? '';
$srv_features = $service['key_features'] ?? [];
$srv_price    = $service['starting_price'] ?? '';
$srv_time     = $service['delivery_time'] ?? '';

$srv_meta_t   = !empty($service['meta_title']) ? $service['meta_title'] : ($srv_name . ' | Digital Web Trackers Delhi NCR');
$srv_meta_d   = !empty($service['meta_desc']) && strcasecmp($service['meta_desc'], $srv_name) !== 0
    ? $service['meta_desc']
    : mb_strimwidth(preg_replace('/\s+/', ' ', trim(strip_tags($srv_short ?: $srv_desc))), 0, 158, '...');
if ($srv_meta_d === '') $srv_meta_d = $srv_name . ' services in Dwarka, Delhi NCR by Digital Web Trackers.';
$srv_meta_k   = !empty($service['meta_key']) ? $service['meta_key'] : ($srv_name . ', Digital Web Trackers, Delhi NCR');

$img_raw = trim($service['image'] ?? '');
$srv_img_url = $base . 'assets/img/about/ab1.jpg';
if ($img_raw !== '') {
    if (strpos($img_raw, 'http') === 0) $srv_img_url = $img_raw;
    elseif (strpos($img_raw, 'assets/') === 0) $srv_img_url = $base . dwt_sd_encode_path($img_raw);
    else $srv_img_url = $base . 'admin/assets/img/uploads/' . dwt_sd_encode_path($img_raw);
}

$related_services = [];
foreach ($all_services as $as) {
    if ($as['slug'] !== $srv_slug) $related_services[] = $as;
    if (count($related_services) >= 3) break;
}

// Dynamic Testimonials
$sd_testimonials = [];
if ($db instanceof mysqli) {
    $t_res = @$db->query("SELECT client_name, client_title, client_company, client_photo, testimonial_text, rating FROM testimonials ORDER BY featured DESC, display_order ASC, id DESC LIMIT 6");
    if ($t_res && $t_res->num_rows > 0) {
        while ($row = $t_res->fetch_assoc()) {
            if (stripos($row['testimonial_text'], 'garden pipe') === false) $sd_testimonials[] = $row;
        }
    }
}
if (empty($sd_testimonials)) {
    $sd_testimonials = [
        ['client_name' => 'Rajesh Sharma', 'client_title' => 'Owner', 'client_company' => 'Spice Route Restaurant, Delhi', 'client_photo' => 'assets/img/about/tst1.jpg', 'testimonial_text' => 'Digital Web Trackers transformed our online presence in Delhi! Page-1 Google rankings within 3 months.', 'rating' => 5],
        ['client_name' => 'Priya Verma', 'client_title' => 'CEO', 'client_company' => 'StyleHub Fashion Delhi', 'client_photo' => 'assets/img/about/tst2.jpg', 'testimonial_text' => 'Our online sales grew 350% in 6 months through their sharp redesign, SEO, and targeted Google Ads.', 'rating' => 5],
        ['client_name' => 'Arun Mehta', 'client_title' => 'Founder', 'client_company' => 'TechInnovate Delhi', 'client_photo' => 'assets/img/about/tst3.jpg', 'testimonial_text' => 'Fast delivery, clean PHP/MySQL architecture, and super responsive support from their Dwarka team.', 'rating' => 5]
    ];
}

$wa_service_link = $wa_base . '?text=' . urlencode("Hi Digital Web Trackers! I am interested in your \"{$srv_name}\" service. Please share details and pricing.");

// Sidebar Quick Quote Form -> saves into `inquiries` DB table
$inq_status = '';
$inq_msg    = '';
$wa_confirm = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dwt_srv_inquiry'])) {
    $hp   = trim($_POST['website_url'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';
    $u_n  = trim($_POST['u_name'] ?? '');
    $u_e  = trim($_POST['u_email'] ?? '');
    $u_p  = substr(preg_replace('/\D+/', '', $_POST['u_phone'] ?? ''), -10);
    $u_m  = trim($_POST['u_note'] ?? '');

    if ($hp !== '') {
        $inq_status = 'success'; $inq_msg = 'Thank you! Your inquiry has been received.';
    } elseif (!hash_equals($_SESSION['dwt_sd_csrf'], $csrf)) {
        $inq_status = 'error'; $inq_msg = 'Session expired. Please refresh and try again.';
    } elseif ($u_n === '' || !filter_var($u_e, FILTER_VALIDATE_EMAIL) || strlen($u_p) < 10) {
        $inq_status = 'error'; $inq_msg = 'Please enter a valid name, email, and 10-digit phone number.';
    } else {
        $subj = mb_strimwidth('Service Inquiry: ' . $srv_name, 0, 250, '');
        $msg  = "Service: {$srv_name}\nRequirement:\n" . ($u_m ?: 'Requested pricing & consultation');
        $ok = false;
        if ($db instanceof mysqli) {
            $stmt = $db->prepare("INSERT INTO inquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'new')");
            if ($stmt) {
                $stmt->bind_param('sssss', $u_n, $u_e, $u_p, $subj, $msg);
                $ok = $stmt->execute();
                $stmt->close();
            }
        } else { $ok = true; }

        if ($ok) {
            $inq_status = 'success';
            $inq_msg    = 'Thank you, ' . htmlspecialchars($u_n, ENT_QUOTES, 'UTF-8') . '! Our specialist will call you within 2 hours.';
            $wa_confirm = $wa_base . '?text=' . urlencode("Hi Digital Web Trackers! I just submitted a quote request for \"{$srv_name}\". Name: {$u_n}");
            $_SESSION['dwt_sd_csrf'] = bin2hex(random_bytes(16));
        } else {
            $inq_status = 'error'; $inq_msg = 'Could not save your inquiry right now. Please WhatsApp us directly.';
        }
    }
}

$canonical_url = $base . 'service/' . $srv_slug;
$service_schema = json_encode([
    '@context' => 'https://schema.org',
    '@type'    => 'Service',
    'name'     => $srv_name,
    'description' => $srv_meta_d,
    'url'      => $canonical_url,
    'image'    => $srv_img_url,
    'provider' => ['@type' => 'ProfessionalService', 'name' => 'Digital Web Trackers', 'telephone' => $display_phone, 'email' => $email_addr],
    'areaServed' => 'India'
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title><?= htmlspecialchars($srv_meta_t, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($srv_meta_d, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="keywords" content="<?= htmlspecialchars($srv_meta_k, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8') ?>">
    <script type="application/ld+json"><?= $service_schema ?></script>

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

        .dwt-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; padding: 13px 26px; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700; font-size: 14px; text-decoration: none !important; border: none; cursor: pointer; transition: var(--dwt-ease); }
        .dwt-btn-primary { background: var(--dwt-gradient); color: #FFFFFF !important; box-shadow: 0 12px 28px rgba(99, 56, 246, 0.34); }
        .dwt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(99, 56, 246, 0.5); }
        .dwt-btn-glass { background: rgba(255, 255, 255, 0.08); color: #FFFFFF !important; border: 1px solid rgba(255, 255, 255, 0.22); }
        .dwt-btn-glass:hover { background: rgba(255, 255, 255, 0.16); }
        .dwt-btn-wa { background: linear-gradient(135deg, #16A34A, #22C55E); color: #FFFFFF !important; box-shadow: 0 10px 24px rgba(34, 197, 94, 0.3); }

        .dwt-sd-hero {
            background: radial-gradient(circle at 16% 24%, rgba(99, 56, 246, 0.36), transparent 44%),
                        radial-gradient(circle at 86% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 84px 0 80px; color: #FFFFFF; position: relative; overflow: hidden;
        }
        .dwt-breadcrumb-pill { display: inline-flex; align-items: center; flex-wrap: wrap; gap: 9px; padding: 7px 16px; border-radius: 999px; background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.14); font-size: 13px; color: #CBD5E1; margin-bottom: 18px; }
        .dwt-breadcrumb-pill a { color: #A5B4FC !important; text-decoration: none !important; font-weight: 600; }

        .dwt-hero-meta-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 22px; }
        .dwt-hero-chip { display: inline-flex; align-items: center; gap: 7px; padding: 7px 14px; border-radius: 999px; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15); font-size: 12.5px; color: #E2E8F0; font-weight: 600; }
        .dwt-hero-chip i { color: #38BDF8; }

        .dwt-sd-wrap { padding: 64px 0 80px; }
        .dwt-card-box { background: #FFFFFF; border: 1px solid var(--dwt-border); border-radius: 24px; padding: 36px; box-shadow: var(--dwt-shadow-sm); margin-bottom: 28px; }

        .dwt-featured-img-wrap { border-radius: 18px; overflow: hidden; background: #0F172A; margin-bottom: 26px; position: relative; }
        .dwt-featured-img-wrap img { width: 100%; max-height: 420px; object-fit: cover; display: block; }
        .dwt-cat-ribbon { position: absolute; top: 16px; left: 16px; background: rgba(9, 11, 22, 0.84); border: 1px solid rgba(255, 255, 255, 0.2); color: #FFFFFF; padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; }

        .dwt-short-callout { background: linear-gradient(135deg, rgba(99, 56, 246, 0.06), rgba(6, 182, 212, 0.06)); border-left: 4px solid var(--dwt-primary); border-radius: 0 14px 14px 0; padding: 18px 22px; margin-bottom: 24px; font-size: 1rem; line-height: 1.7; }

        .dwt-prose h2 { font-size: 1.5rem; font-weight: 800; color: var(--dwt-text); margin: 26px 0 12px; }
        .dwt-prose h2:first-child { margin-top: 0; }
        .dwt-prose h3 { font-size: 1.22rem; font-weight: 700; color: var(--dwt-text); margin: 20px 0 10px; }
        .dwt-prose p { font-size: 0.98rem; line-height: 1.82; color: var(--dwt-muted); margin-bottom: 14px; }
        .dwt-prose ul { margin: 14px 0 20px; padding-left: 22px; display: grid; gap: 9px; color: var(--dwt-text); font-size: 0.96rem; line-height: 1.72; }
        .dwt-prose li { list-style: disc; }

        .dwt-deliverables-list { list-style: none; padding: 0; margin: 18px 0 0; display: grid; gap: 11px; }
        .dwt-deliverables-list li { display: flex; align-items: flex-start; gap: 12px; padding: 13px 16px; border-radius: 14px; background: var(--dwt-light-bg); border: 1px solid var(--dwt-border); font-size: 0.95rem; font-weight: 600; color: var(--dwt-text); }
        .dwt-deliverables-list i { color: #16A34A; margin-top: 3px; flex-shrink: 0; }

        .dwt-guarantee-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-top: 18px; }
        .dwt-g-tile { background: var(--dwt-light-bg); border: 1px solid var(--dwt-border); border-radius: 16px; padding: 20px; display: flex; align-items: flex-start; gap: 14px; transition: var(--dwt-ease); }
        .dwt-g-tile:hover { background: #FFFFFF; border-color: rgba(99, 56, 246, 0.35); box-shadow: var(--dwt-shadow-sm); transform: translateY(-3px); }
        .dwt-g-icon { width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 56, 246, 0.12); color: var(--dwt-primary); display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .dwt-g-tile h4 { font-size: 1rem; font-weight: 800; margin-bottom: 4px; }
        .dwt-g-tile p { font-size: 0.87rem; color: var(--dwt-muted); margin: 0; line-height: 1.55; }

        .dwt-sticky-col { position: sticky; top: 96px; }
        .dwt-side-quote { background: linear-gradient(160deg, #090B16 0%, #151A38 100%); color: #FFFFFF; border-radius: 24px; padding: 30px 26px; box-shadow: var(--dwt-shadow-lg); margin-bottom: 24px; }
        .dwt-side-input, .dwt-side-textarea { width: 100%; border-radius: 11px; border: 1px solid rgba(255, 255, 255, 0.16); background: rgba(255, 255, 255, 0.07); padding: 12px 14px; font-size: 13.5px; color: #FFFFFF; outline: none; }
        .dwt-side-input::placeholder, .dwt-side-textarea::placeholder { color: #94A3B8; }
        .dwt-side-input:focus, .dwt-side-textarea:focus { border-color: #8B5CF6; background: rgba(255, 255, 255, 0.12); }

        .dwt-side-alert { padding: 12px 14px; border-radius: 11px; font-size: 13px; font-weight: 600; margin-bottom: 14px; }
        .dwt-side-alert.success { background: rgba(34, 197, 94, 0.18); border: 1px solid rgba(74, 222, 128, 0.4); color: #BBF7D0; }
        .dwt-side-alert.error { background: rgba(239, 68, 68, 0.18); border: 1px solid rgba(248, 113, 113, 0.4); color: #FECACA; }

        .dwt-side-menu-card { background: #FFFFFF; border: 1px solid var(--dwt-border); border-radius: 24px; padding: 26px 22px; box-shadow: var(--dwt-shadow-sm); margin-bottom: 24px; }
        .dwt-side-nav { list-style: none; padding: 0; margin: 16px 0 0; display: grid; gap: 6px; max-height: 360px; overflow-y: auto; }
        .dwt-side-nav a { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 14px; border-radius: 11px; font-size: 13.5px; font-weight: 600; color: var(--dwt-text) !important; background: var(--dwt-light-bg); text-decoration: none !important; transition: var(--dwt-ease); }
        .dwt-side-nav a:hover, .dwt-side-nav a.active { background: var(--dwt-gradient); color: #FFFFFF !important; }

        .dwt-rel-card { background: #FFFFFF; border: 1px solid var(--dwt-border); border-radius: 20px; overflow: hidden; box-shadow: var(--dwt-shadow-sm); height: 100%; display: flex; flex-direction: column; transition: var(--dwt-ease); }
        .dwt-rel-card:hover { transform: translateY(-6px); box-shadow: var(--dwt-shadow-lg); border-color: rgba(99, 56, 246, 0.35); }
        .dwt-rel-card img { width: 100%; height: 185px; object-fit: cover; display: block; }

        @media (max-width: 991px) { .dwt-sticky-col { position: static; } }
        @media (max-width: 767px) { .dwt-sd-hero { padding: 66px 0 64px; } .dwt-card-box { padding: 24px 20px; } .dwt-guarantee-grid { grid-template-columns: 1fr; } }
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
            <section class="dwt-sd-hero">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill">
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <a href="<?= $base ?>services">Services</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span><?= htmlspecialchars($srv_name, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="row align-items-end gy-4">
                        <div class="col-lg-8">
                            <h1 class="text-white mb-3" style="font-size:clamp(2.1rem,4.2vw,3.35rem);font-weight:800;">
                                <?= htmlspecialchars($srv_name, ENT_QUOTES, 'UTF-8') ?>
                            </h1>
                            <p class="mb-0" style="color:#CBD5E1;font-size:1.05rem;line-height:1.72;max-width:680px;">
                                <?= htmlspecialchars($srv_meta_d, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <div class="dwt-hero-meta-row">
                                <?php if ($srv_price !== ''): ?>
                                    <span class="dwt-hero-chip"><i class="fas fa-rupee-sign"></i> Starting <?= htmlspecialchars($srv_price, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <?php if ($srv_time !== ''): ?>
                                    <span class="dwt-hero-chip"><i class="fas fa-clock"></i> <?= htmlspecialchars($srv_time, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <span class="dwt-hero-chip"><i class="fab fa-google"></i> Google Certified Agency</span>
                                <span class="dwt-hero-chip"><i class="fas fa-shield-alt"></i> 100% Ownership</span>
                            </div>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                                <a href="#service-quote-box" class="dwt-btn dwt-btn-primary">Get Free Quote <i class="fas fa-arrow-right"></i></a>
                                <a href="<?= htmlspecialchars($wa_service_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                                    <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:17px;"></i> WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. DYNAMIC CONTENT + SIDEBAR -->
            <section class="dwt-sd-wrap">
                <div class="container">
                    <div class="row g-4 align-items-start">
                        <div class="col-lg-8">
                            <article class="dwt-card-box">
                                <div class="dwt-featured-img-wrap">
                                    <img src="<?= htmlspecialchars($srv_img_url, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($srv_name, ENT_QUOTES, 'UTF-8') ?>"
                                         onerror="this.onerror=null;this.src='<?= $base ?>assets/img/about/ab1.jpg';">
                                    <span class="dwt-cat-ribbon"><i class="fas fa-layer-group me-1" style="color:#38BDF8;"></i> <?= htmlspecialchars($srv_cat, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>

                                <?php if ($srv_short !== ''): ?>
                                    <div class="dwt-short-callout"><?= $srv_short ?></div>
                                <?php endif; ?>

                                <div class="dwt-prose">
                                    <?= $srv_desc !== '' ? $srv_desc : ('<h2>Overview</h2><p>Digital Web Trackers delivers reliable ' . htmlspecialchars($srv_name, ENT_QUOTES, 'UTF-8') . ' tailored for Delhi NCR &amp; Indian brands.</p>') ?>
                                </div>

                                <?php if (!empty($srv_features)): ?>
                                    <div class="mt-4 pt-4" style="border-top:1px solid var(--dwt-border);">
                                        <h3 style="font-size:1.3rem;font-weight:800;margin-bottom:6px;">Key Deliverables Included</h3>
                                        <p style="color:var(--dwt-muted);font-size:0.92rem;margin-bottom:0;">Everything you receive with this service:</p>
                                        <ul class="dwt-deliverables-list">
                                            <?php foreach ($srv_features as $feat): ?>
                                                <li><i class="fas fa-check-circle"></i> <span><?= htmlspecialchars($feat, ENT_QUOTES, 'UTF-8') ?></span></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </article>

                            <!-- TRUST GUARANTEES -->
                            <div class="dwt-card-box mb-0">
                                <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--dwt-primary);">Our Commitment</span>
                                <h2 class="mt-1 mb-2" style="font-size:1.55rem;font-weight:800;">Built-In Trust &amp; <span class="dwt-grad-text">Quality Guarantees</span></h2>
                                <div class="dwt-guarantee-grid">
                                    <div class="dwt-g-tile">
                                        <span class="dwt-g-icon"><i class="fas fa-mobile-alt"></i></span>
                                        <div><h4>Mobile-First &amp; Fast</h4><p>Tested across iPhone, Android &amp; desktops for zero layout breaks.</p></div>
                                    </div>
                                    <div class="dwt-g-tile">
                                        <span class="dwt-g-icon"><i class="fas fa-search"></i></span>
                                        <div><h4>Technical SEO Baked In</h4><p>Clean URLs, meta tags, Open Graph &amp; JSON-LD schema from day one.</p></div>
                                    </div>
                                    <div class="dwt-g-tile">
                                        <span class="dwt-g-icon"><i class="fas fa-lock"></i></span>
                                        <div><h4>100% Ownership</h4><p>Full source code, database &amp; domain control stay in your name.</p></div>
                                    </div>
                                    <div class="dwt-g-tile">
                                        <span class="dwt-g-icon"><i class="fas fa-headset"></i></span>
                                        <div><h4>Direct Dwarka Support</h4><p>Dedicated WhatsApp project group &amp; post-launch care warranty.</p></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Sticky Sidebar -->
                        <aside class="col-lg-4">
                            <div class="dwt-sticky-col">
                                <div id="service-quote-box" class="dwt-side-quote">
                                    <span style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#38BDF8;">Free Consultation</span>
                                    <h3 class="text-white mt-1 mb-2" style="font-size:1.4rem;font-weight:800;">Request a Custom Quote</h3>
                                    <p style="color:#94A3B8;font-size:0.88rem;margin-bottom:18px;">For <strong class="text-white"><?= htmlspecialchars($srv_name, ENT_QUOTES, 'UTF-8') ?></strong> — response within 2 hours.</p>

                                    <?php if ($inq_msg !== ''): ?>
                                        <div class="dwt-side-alert <?= $inq_status ?>">
                                            <?= $inq_msg ?>
                                            <?php if ($inq_status === 'success' && $wa_confirm !== ''): ?>
                                                <div class="mt-2">
                                                    <a href="<?= htmlspecialchars($wa_confirm, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-wa w-100" style="padding:9px 14px;font-size:13px;">
                                                        <i class="fab fa-whatsapp"></i> Fast-Track on WhatsApp
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <form action="#service-quote-box" method="post" class="d-grid gap-3">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['dwt_sd_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                        <div style="position:absolute;left:-9999px;" aria-hidden="true"><input type="text" name="website_url" tabindex="-1" autocomplete="off"></div>
                                        <input type="text" name="u_name" class="dwt-side-input" placeholder="Your Full Name *" required>
                                        <input type="tel" name="u_phone" class="dwt-side-input" placeholder="Phone / WhatsApp (10 digits) *" required>
                                        <input type="email" name="u_email" class="dwt-side-input" placeholder="Work Email *" required>
                                        <textarea name="u_note" rows="3" class="dwt-side-textarea" placeholder="Brief project requirement..."></textarea>
                                        <button type="submit" name="dwt_srv_inquiry" class="dwt-btn dwt-btn-primary w-100">Get Quote Now <i class="fas fa-paper-plane"></i></button>
                                    </form>
                                </div>

                                <div class="dwt-side-menu-card mb-0">
                                    <h4 style="font-size:1.1rem;font-weight:800;margin-bottom:4px;">All Services</h4>
                                    <small style="color:var(--dwt-muted);font-size:12.5px;">Loaded dynamically from database</small>
                                    <ul class="dwt-side-nav">
                                        <?php foreach ($all_services as $as): ?>
                                            <li>
                                                <a href="<?= $base ?>service/<?= htmlspecialchars($as['slug'], ENT_QUOTES, 'UTF-8') ?>" class="<?= ($as['slug'] === $srv_slug) ? 'active' : '' ?>">
                                                    <span><?= htmlspecialchars($as['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <i class="fas fa-arrow-right" style="font-size:11px;"></i>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

            <!-- 3. RELATED SERVICES -->
            <?php if (!empty($related_services)): ?>
                <section style="padding:64px 0 80px;background:#FFFFFF;border-top:1px solid var(--dwt-border);">
                    <div class="container">
                        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
                            <div>
                                <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--dwt-primary);">Explore More</span>
                                <h2 class="mt-1 mb-0" style="font-size:clamp(1.65rem,3vw,2.2rem);font-weight:800;">Related <span class="dwt-grad-text">Services</span></h2>
                            </div>
                            <a href="<?= $base ?>services" style="font-weight:700;color:var(--dwt-primary);text-decoration:none;">View All Services &rarr;</a>
                        </div>
                        <div class="row g-4">
                            <?php foreach ($related_services as $rs):
                                $r_img = !empty($rs['image']) ? (strpos($rs['image'], 'assets/') === 0 ? $base . dwt_sd_encode_path($rs['image']) : $base . 'admin/assets/img/uploads/' . dwt_sd_encode_path($rs['image'])) : ($base . 'assets/img/about/ab1.jpg');
                                $r_txt = mb_strimwidth(preg_replace('/\s+/', ' ', trim(strip_tags($rs['short_desc'] ?: $rs['description']))), 0, 105, '...');
                            ?>
                                <div class="col-lg-4 col-md-6">
                                    <div class="dwt-rel-card">
                                        <a href="<?= $base ?>service/<?= htmlspecialchars($rs['slug'], ENT_QUOTES, 'UTF-8') ?>">
                                            <img src="<?= htmlspecialchars($r_img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($rs['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= $base ?>assets/img/about/ab1.jpg';">
                                        </a>
                                        <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                                            <div>
                                                <h4 style="font-size:1.12rem;font-weight:800;margin-bottom:8px;">
                                                    <a href="<?= $base ?>service/<?= htmlspecialchars($rs['slug'], ENT_QUOTES, 'UTF-8') ?>" style="color:var(--dwt-text);text-decoration:none;"><?= htmlspecialchars($rs['name'], ENT_QUOTES, 'UTF-8') ?></a>
                                                </h4>
                                                <p style="font-size:0.89rem;color:var(--dwt-muted);line-height:1.6;margin-bottom:16px;"><?= htmlspecialchars($r_txt, ENT_QUOTES, 'UTF-8') ?></p>
                                            </div>
                                            <a href="<?= $base ?>service/<?= htmlspecialchars($rs['slug'], ENT_QUOTES, 'UTF-8') ?>" style="font-weight:700;font-size:13.5px;color:var(--dwt-primary);text-decoration:none;">Explore Service &rarr;</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>
</body>

</html>
