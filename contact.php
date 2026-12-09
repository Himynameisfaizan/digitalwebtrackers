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

// Generate lightweight CSRF token
if (empty($_SESSION['dwt_contact_csrf'])) {
    $_SESSION['dwt_contact_csrf'] = bin2hex(random_bytes(16));
}

// Sanitized Dynamic Contact Details from `contacts` table
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$wa_base_url   = 'https://wa.me/91' . $wp_10;
$wa_chat_link  = $wa_base_url . '?text=' . urlencode('Hi Digital Web Trackers, I would like a free consultation for my project.');

$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$alt_email     = trim($contact['contact_email'] ?? '');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');
$office_addr2  = trim($contact['address2'] ?? '');
$work_hours    = trim($contact['working_hours'] ?? 'Mon – Sat, 10:00 AM – 6:30 PM');
$map_link      = trim($contact['map'] ?? 'https://maps.app.goo.gl/PLfRrejwQurxbFbKA');

$fb_url        = trim($contact['facebook'] ?? 'https://www.facebook.com');
$ig_url        = trim($contact['instagram'] ?? 'https://www.instagram.com');
$tw_url        = trim($contact['twitter'] ?? 'https://x.com/');
$li_url        = trim($contact['linkdin'] ?? 'https://in.linkedin.com/');

// Fetch Dynamic Service List for Inquiry Dropdown from `products` table
$service_options = [];
if ($db instanceof mysqli) {
    $s_res = @$db->query("SELECT pro_name FROM products WHERE status = 1 ORDER BY trending DESC, id ASC");
    if ($s_res && $s_res->num_rows > 0) {
        while ($row = $s_res->fetch_assoc()) {
            $service_options[] = trim($row['pro_name']);
        }
    }
}
if (empty($service_options) && function_exists('get_product')) {
    foreach ((array)get_product() as $sp) {
        if (!empty($sp['pro_name'])) $service_options[] = trim($sp['pro_name']);
    }
}
if (empty($service_options)) {
    $service_options = [
        'Website Design & Development',
        'E-commerce Website Development',
        'Search Engine Optimization (SEO)',
        'Digital Marketing Services',
        'Mobile App Development',
        'Custom Software / CRM Development',
        'UI/UX Design Services'
    ];
}

// Pre-select service if navigated via ?service=...
$selected_service = trim($_GET['service'] ?? ($_POST['c_service'] ?? ''));

// Handle Dynamic Form Submission -> saves directly into `inquiries` table
$form_status    = '';
$form_message   = '';
$wa_followup    = '';
$old = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'budget'  => '',
    'message' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dwt_contact_submit'])) {
    $honeypot   = trim($_POST['company_website'] ?? '');
    $csrf_post  = $_POST['csrf_token'] ?? '';

    $c_name     = trim($_POST['c_name'] ?? '');
    $c_email    = trim($_POST['c_email'] ?? '');
    $c_phone_in = trim($_POST['c_phone'] ?? '');
    $c_phone    = substr(preg_replace('/\D+/', '', $c_phone_in), -10); // fits varchar(11) cleanly
    $c_service  = trim($_POST['c_service'] ?? 'General Consultation');
    $c_budget   = trim($_POST['c_budget'] ?? 'Not Specified');
    $c_msg_raw  = trim($_POST['c_message'] ?? '');

    $old = [
        'name'    => $c_name,
        'email'   => $c_email,
        'phone'   => $c_phone_in,
        'budget'  => $c_budget,
        'message' => $c_msg_raw
    ];
    $selected_service = $c_service;

    if ($honeypot !== '') {
        // Silent reject spam bot
        $form_status  = 'success';
        $form_message = 'Thank you! Your inquiry has been received.';
    } elseif (!hash_equals($_SESSION['dwt_contact_csrf'], $csrf_post)) {
        $form_status  = 'error';
        $form_message = 'Session expired. Please refresh and submit the form again.';
    } elseif ($c_name === '' || mb_strlen($c_name) < 2) {
        $form_status  = 'error';
        $form_message = 'Please enter your full name.';
    } elseif (!filter_var($c_email, FILTER_VALIDATE_EMAIL)) {
        $form_status  = 'error';
        $form_message = 'Please enter a valid email address.';
    } elseif (strlen($c_phone) < 10) {
        $form_status  = 'error';
        $form_message = 'Please enter a valid 10-digit Indian phone or WhatsApp number.';
    } elseif ($c_msg_raw === '') {
        $form_status  = 'error';
        $form_message = 'Please share a brief note about your project requirements.';
    } else {
        $db_subject = mb_strimwidth($c_service . ($c_budget !== 'Not Specified' ? ' [' . $c_budget . ']' : ''), 0, 250, '');
        $db_message = "Service: {$c_service}\nEstimated Budget: {$c_budget}\n\nMessage:\n{$c_msg_raw}";

        $saved = false;
        if ($db instanceof mysqli) {
            $stmt = $db->prepare("INSERT INTO inquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'new')");
            if ($stmt) {
                $stmt->bind_param('sssss', $c_name, $c_email, $c_phone, $db_subject, $db_message);
                $saved = $stmt->execute();
                $stmt->close();
            }
        } else {
            $saved = true;
        }

        if ($saved) {
            $form_status  = 'success';
            $form_message = 'Thank you, ' . htmlspecialchars($c_name, ENT_QUOTES, 'UTF-8') . '! Your inquiry has been saved. Our Delhi NCR team will get back to you within 2 working hours.';
            $wa_followup  = $wa_base_url . '?text=' . urlencode("Hi Digital Web Trackers! I just submitted an inquiry on your website.\nName: {$c_name}\nService: {$c_service}\nBudget: {$c_budget}");
            // Reset form fields & rotate CSRF token
            $old = ['name' => '', 'email' => '', 'phone' => '', 'budget' => '', 'message' => ''];
            $_SESSION['dwt_contact_csrf'] = bin2hex(random_bytes(16));
        } else {
            $form_status  = 'error';
            $form_message = 'We could not save your inquiry right now. Please call us at ' . htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') . ' or message on WhatsApp.';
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

    <title>Contact Us | Digital Web Trackers - Dwarka, New Delhi</title>
    <meta name="description" content="Contact Digital Web Trackers in Dwarka Mor, New Delhi for custom website design, e-commerce, SEO, Google Ads, mobile apps, and CRM solutions. Call <?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?>.">
    <meta property="og:title" content="Contact Digital Web Trackers | Free 30-Min Consultation">
    <meta property="og:description" content="Get a tailored quote and project roadmap from our Delhi NCR web development & digital marketing team.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'contact.php', ENT_QUOTES, 'UTF-8') ?>">

    <!-- ContactPage + LocalBusiness JSON-LD Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "ContactPage",
        "name": "Contact Digital Web Trackers",
        "url": "<?= htmlspecialchars($base . 'contact.php', ENT_QUOTES, 'UTF-8') ?>",
        "mainEntity": {
            "@type": "ProfessionalService",
            "name": "Digital Web Trackers",
            "telephone": "<?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?>",
            "email": "<?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?>",
            "openingHours": "<?= htmlspecialchars($work_hours, ENT_QUOTES, 'UTF-8') ?>",
            "address": {
                "@type": "PostalAddress",
                "streetAddress": "<?= htmlspecialchars($office_addr, ENT_QUOTES, 'UTF-8') ?>",
                "addressLocality": "New Delhi",
                "addressRegion": "Delhi",
                "addressCountry": "IN"
            }
        }
    }
    </script>

    <?php include 'links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN DYNAMIC CONTACT PAGE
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
            background: var(--dwt-light-bg);
            overflow-x: hidden;
        }
        .dwt-page h1, .dwt-page h2, .dwt-page h3, .dwt-page h4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
            line-height: 1.22;
        }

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
            gap: 10px;
            padding: 14px 28px;
            border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 14.5px;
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
        .dwt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 18px 40px rgba(99, 56, 246, 0.5); }

        .dwt-btn-wa {
            background: linear-gradient(135deg, #16A34A, #22C55E);
            color: #FFFFFF !important;
            box-shadow: 0 10px 24px rgba(34, 197, 94, 0.3);
        }
        .dwt-btn-wa:hover { transform: translateY(-2px); box-shadow: 0 14px 32px rgba(34, 197, 94, 0.45); }

        /* Scroll Reveal */
        [data-reveal] {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1), transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        }
        [data-reveal].is-visible { opacity: 1; transform: translate(0, 0); }

        /* 1. HERO */
        .dwt-contact-hero {
            background: radial-gradient(circle at 16% 24%, rgba(99, 56, 246, 0.36), transparent 44%),
                        radial-gradient(circle at 86% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 88px 0 122px;
            color: #FFFFFF;
            position: relative;
            overflow: hidden;
        }
        .dwt-contact-hero::before {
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

        /* 2. FLOATING 4-CARD QUICK CONTACT BAR */
        .dwt-quick-wrap {
            margin-top: -66px;
            position: relative;
            z-index: 10;
            margin-bottom: 48px;
        }
        .dwt-qcard {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 20px;
            padding: 24px 22px;
            box-shadow: var(--dwt-shadow-sm);
            height: 100%;
            transition: var(--dwt-ease);
            display: flex;
            align-items: flex-start;
            gap: 15px;
            text-decoration: none !important;
        }
        .dwt-qcard:hover {
            transform: translateY(-6px);
            border-color: rgba(99, 56, 246, 0.38);
            box-shadow: var(--dwt-shadow-lg);
        }
        .dwt-qicon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: rgba(99, 56, 246, 0.1);
            color: var(--dwt-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
            transition: var(--dwt-ease);
        }
        .dwt-qcard:hover .dwt-qicon {
            background: var(--dwt-gradient);
            color: #FFFFFF;
        }
        .dwt-qcard.wa .dwt-qicon { background: #DCFCE7; color: #16A34A; }
        .dwt-qcard.wa:hover .dwt-qicon { background: #16A34A; color: #FFFFFF; }

        .dwt-qcard small {
            display: block;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--dwt-muted);
            margin-bottom: 4px;
        }
        .dwt-qcard strong {
            display: block;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px;
            font-weight: 800;
            color: var(--dwt-text);
            word-break: break-word;
            line-height: 1.35;
        }
        .dwt-qcard span.sub {
            display: block;
            font-size: 12.5px;
            color: var(--dwt-muted);
            margin-top: 4px;
        }

        /* 3. MAIN SPLIT: DARK INFO PANEL + DYNAMIC INQUIRY FORM */
        .dwt-main-shell {
            background: #FFFFFF;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: var(--dwt-shadow-lg);
            border: 1px solid var(--dwt-border);
        }

        .dwt-info-panel {
            background: radial-gradient(circle at 12% 14%, rgba(99, 56, 246, 0.32), transparent 46%),
                        radial-gradient(circle at 88% 88%, rgba(6, 182, 212, 0.22), transparent 44%),
                        #090B16;
            color: #FFFFFF;
            padding: 46px 38px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .dwt-sla-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(34, 197, 94, 0.16);
            border: 1px solid rgba(74, 222, 128, 0.36);
            color: #86EFAC;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .dwt-next-steps {
            list-style: none;
            padding: 0;
            margin: 26px 0 28px;
            display: grid;
            gap: 16px;
        }
        .dwt-next-steps li {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            font-size: 13.8px;
            color: #CBD5E1;
            line-height: 1.6;
        }
        .dwt-step-num {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: rgba(99, 56, 246, 0.26);
            border: 1px solid rgba(139, 92, 246, 0.4);
            color: #C4B5FD;
            font-weight: 800;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .dwt-social-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }
        .dwt-social-row a {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #FFFFFF !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none !important;
            transition: var(--dwt-ease);
        }
        .dwt-social-row a:hover { background: var(--dwt-gradient); border-color: transparent; transform: translateY(-3px); }

        /* Form Panel */
        .dwt-form-panel {
            padding: 46px 44px;
        }
        .dwt-label {
            display: block;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            font-weight: 700;
            color: var(--dwt-text);
            margin-bottom: 7px;
        }
        .dwt-input, .dwt-select, .dwt-textarea {
            width: 100%;
            border-radius: 12px;
            border: 1.5px solid #E2E8F0;
            background: #F8FAFC;
            padding: 13px 16px;
            font-size: 14.5px;
            color: var(--dwt-text);
            outline: none;
            transition: var(--dwt-ease);
        }
        .dwt-input:focus, .dwt-select:focus, .dwt-textarea:focus {
            border-color: var(--dwt-primary);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(99, 56, 246, 0.12);
        }

        .dwt-alert {
            padding: 16px 20px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        .dwt-alert.success { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .dwt-alert.error { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }

        /* 4. MAP & TRUST STRIP */
        .dwt-map-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 26px;
            overflow: hidden;
            box-shadow: var(--dwt-shadow-sm);
            margin-top: 48px;
        }
        .dwt-map-head {
            padding: 24px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            border-bottom: 1px solid var(--dwt-border);
        }
        .dwt-map-frame {
            width: 100%;
            height: 360px;
            border: 0;
            display: block;
        }

        .dwt-mini-faq-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 20px;
            padding: 24px;
            height: 100%;
            box-shadow: var(--dwt-shadow-sm);
        }

        @media (max-width: 991px) {
            .dwt-info-panel, .dwt-form-panel { padding: 34px 26px; }
        }
        @media (max-width: 767px) {
            .dwt-contact-hero { padding: 68px 0 100px; }
            .dwt-map-head { padding: 20px; }
            .dwt-map-frame { height: 280px; }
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
            <section class="dwt-contact-hero text-center">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill" data-reveal>
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Contact Us</span>
                    </div>
                    <h1 class="text-white mb-3" style="font-size:clamp(2.2rem,4.5vw,3.6rem);font-weight:800;" data-reveal>
                        Let's Build Something <span class="dwt-grad-text">Remarkable</span>
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:650px;font-size:1.05rem;line-height:1.75;" data-reveal>
                        Book a free 30-minute consultation with our Dwarka, New Delhi team. Share your project requirements and get a clear roadmap &amp; INR quote within 2 working hours.
                    </p>
                </div>
            </section>

            <!-- 2. FLOATING 4-CARD DYNAMIC CONTACT BAR -->
            <section class="dwt-quick-wrap">
                <div class="container">
                    <div class="row g-3" data-reveal>
                        <div class="col-lg-3 col-sm-6">
                            <a href="tel:+91<?= htmlspecialchars($phone_10, ENT_QUOTES, 'UTF-8') ?>" class="dwt-qcard">
                                <span class="dwt-qicon"><i class="fas fa-phone-alt"></i></span>
                                <div>
                                    <small>Call Anytime</small>
                                    <strong><?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="sub">Direct Delhi NCR Desk</span>
                                </div>
                            </a>
                        </div>

                        <div class="col-lg-3 col-sm-6">
                            <a href="<?= htmlspecialchars($wa_chat_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-qcard wa">
                                <span class="dwt-qicon"><i class="fab fa-whatsapp"></i></span>
                                <div>
                                    <small>Instant WhatsApp</small>
                                    <strong>+91 <?= htmlspecialchars($wp_10, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="sub">Fastest quote &amp; chat</span>
                                </div>
                            </a>
                        </div>

                        <div class="col-lg-3 col-sm-6">
                            <a href="mailto:<?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?>" class="dwt-qcard">
                                <span class="dwt-qicon"><i class="fas fa-envelope"></i></span>
                                <div>
                                    <small>Email Us</small>
                                    <strong><?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="sub">Proposals &amp; RFPs</span>
                                </div>
                            </a>
                        </div>

                        <div class="col-lg-3 col-sm-6">
                            <a href="<?= htmlspecialchars($map_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-qcard">
                                <span class="dwt-qicon"><i class="fas fa-map-marker-alt"></i></span>
                                <div>
                                    <small>Visit Our Office</small>
                                    <strong><?= htmlspecialchars($office_addr, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="sub"><?= htmlspecialchars($work_hours, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. SPLIT: TRUST INFO PANEL + DYNAMIC INQUIRY FORM (`inquiries` DB) -->
            <section id="contact-form" style="padding-bottom:84px;">
                <div class="container">
                    <div class="dwt-main-shell" data-reveal>
                        <div class="row g-0">
                            <!-- Left: Dark Info & Expectation Panel -->
                            <div class="col-lg-5">
                                <div class="dwt-info-panel">
                                    <div>
                                        <span class="dwt-sla-chip">
                                            <i class="fas fa-bolt"></i> Avg. Response Time: Under 2 Hours
                                        </span>
                                        <h2 class="text-white mb-3" style="font-size:clamp(1.65rem,2.6vw,2.15rem);font-weight:800;">
                                            Start Your Project With Confidence
                                        </h2>
                                        <p style="color:#94A3B8;font-size:0.95rem;line-height:1.7;">
                                            Whether you need a fresh corporate website, e-commerce store, SEO growth, or a full redesign — you talk directly with our senior specialists.
                                        </p>

                                        <h4 class="text-white mt-4 mb-1" style="font-size:0.95rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#A78BFA !important;">
                                            What Happens Next?
                                        </h4>
                                        <ul class="dwt-next-steps">
                                            <li>
                                                <span class="dwt-step-num">01</span>
                                                <span>We review your brief and analyze your current site or competitors before calling you.</span>
                                            </li>
                                            <li>
                                                <span class="dwt-step-num">02</span>
                                                <span>Free 30-minute strategy call to align on features, tech stack, and realistic timelines.</span>
                                            </li>
                                            <li>
                                                <span class="dwt-step-num">03</span>
                                                <span>You receive an itemized, transparent INR quotation with zero hidden fees.</span>
                                            </li>
                                        </ul>
                                    </div>

                                    <div>
                                        <div class="p-3 rounded-4 mb-3" style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);font-size:13px;color:#CBD5E1;">
                                            <div class="mb-2"><i class="fas fa-clock me-2" style="color:#38BDF8;"></i> <strong>Working Hours:</strong> <?= htmlspecialchars($work_hours, ENT_QUOTES, 'UTF-8') ?></div>
                                            <div><i class="fab fa-google me-2" style="color:#38BDF8;"></i> <strong>Google Certified Partner</strong> &bull; 300+ Happy Clients</div>
                                        </div>

                                        <div class="dwt-social-row">
                                            <a href="<?= htmlspecialchars($fb_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                                            <a href="<?= htmlspecialchars($ig_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                                            <a href="<?= htmlspecialchars($tw_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                                            <a href="<?= htmlspecialchars($li_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Dynamic Inquiry Form -->
                            <div class="col-lg-7">
                                <div class="dwt-form-panel">
                                    <h2 class="mb-1" style="font-size:1.75rem;font-weight:800;">Send Us a Message</h2>
                                    <p class="mb-4" style="color:var(--dwt-muted);font-size:0.95rem;">Fill out the form below — your inquiry is logged directly into our client desk for immediate follow-up.</p>

                                    <?php if ($form_message !== ''): ?>
                                        <div class="dwt-alert <?= $form_status ?>">
                                            <div>
                                                <i class="fas <?= $form_status === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                                                <?= $form_message ?>
                                            </div>
                                            <?php if ($form_status === 'success' && $wa_followup !== ''): ?>
                                                <div class="mt-3">
                                                    <a href="<?= htmlspecialchars($wa_followup, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-wa" style="padding:10px 18px;font-size:13.5px;">
                                                        <i class="fab fa-whatsapp" style="font-size:17px;"></i> Fast-Track on WhatsApp
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <form action="#contact-form" method="post" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['dwt_contact_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                        <!-- Anti-spam honeypot -->
                                        <div style="position:absolute;left:-9999px;" aria-hidden="true">
                                            <input type="text" name="company_website" tabindex="-1" autocomplete="off">
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="dwt-label" for="c_name">Full Name *</label>
                                                <input type="text" id="c_name" name="c_name" class="dwt-input"
                                                       placeholder="e.g. Rajesh Sharma"
                                                       value="<?= htmlspecialchars($old['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="dwt-label" for="c_phone">Phone / WhatsApp (10 digits) *</label>
                                                <input type="tel" id="c_phone" name="c_phone" class="dwt-input"
                                                       placeholder="e.g. 9876543210"
                                                       value="<?= htmlspecialchars($old['phone'], ENT_QUOTES, 'UTF-8') ?>" required>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="dwt-label" for="c_email">Work / Personal Email *</label>
                                                <input type="email" id="c_email" name="c_email" class="dwt-input"
                                                       placeholder="e.g. name@company.com"
                                                       value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="dwt-label" for="c_service">Service Required *</label>
                                                <select id="c_service" name="c_service" class="dwt-select">
                                                    <option value="General Consultation">General Consultation</option>
                                                    <?php foreach ($service_options as $opt):
                                                        $is_sel = (strcasecmp($selected_service, $opt) === 0);
                                                    ?>
                                                        <option value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>" <?= $is_sel ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                    <option value="Custom Requirement">Other / Custom Requirement</option>
                                                </select>
                                            </div>

                                            <div class="col-12">
                                                <label class="dwt-label" for="c_budget">Estimated Project Budget (Optional)</label>
                                                <select id="c_budget" name="c_budget" class="dwt-select">
                                                    <?php
                                                    $budgets = [
                                                        'Not Specified'        => 'Prefer to discuss on call',
                                                        'Under ₹25,000'        => 'Under ₹25,000',
                                                        '₹25,000 – ₹60,000'    => '₹25,000 – ₹60,000',
                                                        '₹60,000 – ₹1,50,000'  => '₹60,000 – ₹1,50,000',
                                                        '₹1,50,000+'           => '₹1,50,000+ (Enterprise / Custom App)'
                                                    ];
                                                    foreach ($budgets as $bval => $blabel):
                                                    ?>
                                                        <option value="<?= htmlspecialchars($bval, ENT_QUOTES, 'UTF-8') ?>" <?= ($old['budget'] === $bval) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($blabel, ENT_QUOTES, 'UTF-8') ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="col-12">
                                                <label class="dwt-label" for="c_message">Tell Us About Your Project *</label>
                                                <textarea id="c_message" name="c_message" rows="4" class="dwt-textarea"
                                                          placeholder="Share your website URL (if any), business type, goals, or target launch date..." required><?= htmlspecialchars($old['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                            </div>

                                            <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
                                                <button type="submit" name="dwt_contact_submit" class="dwt-btn dwt-btn-primary">
                                                    Send Inquiry <i class="fas fa-paper-plane"></i>
                                                </button>
                                                <span style="font-size:12.5px;color:var(--dwt-muted);">
                                                    <i class="fas fa-lock me-1" style="color:#16A34A;"></i> 100% confidential &bull; Zero spam
                                                </span>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. INTERACTIVE OFFICE MAP CARD -->
                    <div class="dwt-map-card" data-reveal>
                        <div class="dwt-map-head">
                            <div>
                                <h3 class="mb-1" style="font-size:1.35rem;font-weight:800;">Visit Digital Web Trackers</h3>
                                <p class="mb-0" style="color:var(--dwt-muted);font-size:0.93rem;">
                                    <i class="fas fa-map-marker-alt me-1" style="color:var(--dwt-primary);"></i>
                                    <?= htmlspecialchars($office_addr . ($office_addr2 ? ', ' . $office_addr2 : ''), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                            <a href="<?= htmlspecialchars($map_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-primary" style="padding:11px 20px;font-size:13.5px;">
                                Open in Google Maps <i class="fas fa-external-link-alt" style="font-size:12px;"></i>
                            </a>
                        </div>
                        <iframe
                            class="dwt-map-frame"
                            title="Digital Web Trackers Dwarka Mor New Delhi Map"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            src="https://maps.google.com/maps?q=<?= urlencode($office_addr) ?>&t=&z=14&ie=UTF8&iwloc=&output=embed">
                        </iframe>
                    </div>

                    <!-- 5. PRE-CONTACT QUICK TRUST ANSWERS -->
                    <div class="row g-4 mt-4" data-reveal>
                        <div class="col-md-4">
                            <div class="dwt-mini-faq-card">
                                <h4 style="font-size:1.05rem;font-weight:800;margin-bottom:8px;">
                                    <i class="fas fa-check-circle me-2" style="color:var(--dwt-primary);"></i> Is the first consultation free?
                                </h4>
                                <p class="mb-0" style="font-size:0.9rem;color:var(--dwt-muted);line-height:1.65;">
                                    Yes — your 30-minute discovery call and initial website/SEO audit are 100% free with zero obligation.
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="dwt-mini-faq-card">
                                <h4 style="font-size:1.05rem;font-weight:800;margin-bottom:8px;">
                                    <i class="fas fa-check-circle me-2" style="color:var(--dwt-primary);"></i> Do you work outside Delhi NCR?
                                </h4>
                                <p class="mb-0" style="font-size:0.9rem;color:var(--dwt-muted);line-height:1.65;">
                                    Yes! While our office is in Dwarka, New Delhi, we actively serve B2B &amp; e-commerce clients across India and abroad.
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="dwt-mini-faq-card">
                                <h4 style="font-size:1.05rem;font-weight:800;margin-bottom:8px;">
                                    <i class="fas fa-check-circle me-2" style="color:var(--dwt-primary);"></i> Can I meet in person?
                                </h4>
                                <p class="mb-0" style="font-size:0.9rem;color:var(--dwt-muted);line-height:1.65;">
                                    Absolutely — schedule a visit to our Dwarka Mor office during working hours (<?= htmlspecialchars($work_hours, ENT_QUOTES, 'UTF-8') ?>).
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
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
        });
    </script>
</body>

</html>
