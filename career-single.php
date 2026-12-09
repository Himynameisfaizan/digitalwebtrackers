<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$db = $conn ?? ($con ?? ($mysqli ?? null));

// Clean Contact Details
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');

$dwt_jobs = [
    'ui-ux-product-designer' => [
        'slug'        => 'ui-ux-product-designer',
        'title'       => 'UI/UX & Product Designer',
        'dept'        => 'Design',
        'icon'        => 'fas fa-bezier-curve',
        'type'        => 'Full Time',
        'mode'        => 'On-site / Hybrid',
        'location'    => 'Dwarka Mor, New Delhi',
        'experience'  => '2 – 5 Years',
        'salary'      => '₹35,000 – ₹60,000 / month',
        'annual_ctc'  => '₹4.2 LPA – ₹7.2 LPA',
        'posted'      => 'Open Now',
        'openings'    => '2 Positions',
        'hours'       => 'Mon – Sat, 10:00 AM – 6:30 PM',
        'summary'     => 'Craft conversion-first web interfaces, mobile apps, and scalable design systems in Figma for B2B & e-commerce brands across India.',
        'overview'    => 'At Digital Web Trackers, design sits at the core of every product we ship. As a UI/UX & Product Designer, you will collaborate closely with our full-stack developers, SEO strategists, and founders to transform business goals into clean, high-converting user journeys for websites, SaaS dashboards, and mobile apps.',
        'skills'      => ['Figma', 'Design Systems', 'Prototyping', 'Wireframing', 'Mobile-First UI', 'CRO'],
        'responsibilities' => [
            'Lead end-to-end UI/UX design for client websites, web apps, and Android/iOS mobile applications.',
            'Translate business requirements into wireframes, interactive Figma prototypes, and clean developer handoffs.',
            'Build reusable component libraries and responsive design systems tailored for fast front-end implementation.',
            'Collaborate with developers and SEO specialists to optimize landing pages for higher lead conversions.',
            'Conduct quick usability audits on existing client websites before redesign sprints.'
        ],
        'qualifications' => [
            '2 to 5 years of hands-on UI/UX design experience (strong portfolio matters more than degrees).',
            'Expert command over Figma, Adobe Illustrator, and modern responsive grid systems.',
            'Clear understanding of typography, spacing, accessibility, and mobile-first conversion UX.',
            'Ability to collaborate with PHP / React / WordPress developers during QA handoff.',
            'Self-motivated with strong time management and attention to micro-interactions.'
        ]
    ],
    'digital-marketer' => [
        'slug'        => 'digital-marketer',
        'title'       => 'Digital Marketing Specialist (SEO & Ads)',
        'dept'        => 'Marketing',
        'icon'        => 'fas fa-bullhorn',
        'type'        => 'Full Time',
        'mode'        => 'On-site',
        'location'    => 'Dwarka Mor, New Delhi',
        'experience'  => '2 – 4 Years',
        'salary'      => '₹28,000 – ₹50,000 / month',
        'annual_ctc'  => '₹3.4 LPA – ₹6.0 LPA',
        'posted'      => 'Open Now',
        'openings'    => '2 Positions',
        'hours'       => 'Mon – Sat, 10:00 AM – 6:30 PM',
        'summary'     => 'Plan and scale high-ROI Google Ads, Meta Ads, and local SEO campaigns for Delhi NCR and pan-India service & e-commerce clients.',
        'overview'    => 'As a Google Certified Partner agency, we pride ourselves on delivering measurable leads rather than vanity metrics. You will own campaign strategy, keyword research, Google Ads optimization, technical SEO audits, and transparent monthly client reporting.',
        'skills'      => ['Google Ads', 'Technical SEO', 'Meta Ads', 'GA4 & GTM', 'Local SEO', 'Search Console'],
        'responsibilities' => [
            'Manage end-to-end SEO (on-page, technical, local GMB) and paid acquisition campaigns across Google & Meta.',
            'Conduct competitor audits, keyword mapping, and landing-page conversion optimization.',
            'Monitor daily ad spend, ROAS, CPL, and negative keyword hygiene for maximum client ROI.',
            'Set up conversion tracking using Google Tag Manager (GTM), GA4, and Meta Pixel.',
            'Prepare concise monthly performance dashboards and strategy recommendations for clients.'
        ],
        'qualifications' => [
            '2+ years managing live SEO and Google/Meta Ads accounts with proven lead-generation results.',
            'Strong command of Google Search Console, GA4, SEMrush/Ahrefs, and Google Ads Editor.',
            'Understanding of schema markup, Core Web Vitals, and local SEO for Delhi NCR businesses.',
            'Google Ads certification is a strong plus.',
            'Clear client communication skills in English and Hindi.'
        ]
    ],
    'web-developer' => [
        'slug'        => 'web-developer',
        'title'       => 'Full-Stack PHP & Web Developer',
        'dept'        => 'Engineering',
        'icon'        => 'fas fa-code',
        'type'        => 'Full Time',
        'mode'        => 'On-site / Hybrid',
        'location'    => 'Dwarka Mor, New Delhi',
        'experience'  => '2 – 5 Years',
        'salary'      => '₹35,000 – ₹65,000 / month',
        'annual_ctc'  => '₹4.2 LPA – ₹7.8 LPA',
        'posted'      => 'Open Now',
        'openings'    => '3 Positions',
        'hours'       => 'Mon – Sat, 10:00 AM – 6:30 PM',
        'summary'     => 'Build dynamic PHP/MySQL websites, custom admin panels, e-commerce platforms, and SEO-friendly WordPress builds.',
        'overview'    => 'Join our core engineering squad in Dwarka, New Delhi. You will architect fast, secure PHP & MySQL web applications, custom CMS dashboards, REST APIs, clean .htaccess routing, and payment gateway integrations for Indian & international B2B clients.',
        'skills'      => ['Core PHP 8+', 'MySQL', 'JavaScript', 'WordPress', 'Bootstrap / CSS3', 'Technical SEO'],
        'responsibilities' => [
            'Develop clean, maintainable PHP & MySQL websites with custom admin panels and CRUD workflows.',
            'Implement technical SEO foundations including clean .htaccess URLs, dynamic sitemaps, and JSON-LD schema.',
            'Integrate third-party APIs, Razorpay/payment gateways, WhatsApp lead hooks, and SMTP mailers.',
            'Optimize database queries, page load speed, and server security on production hosting environments.',
            'Collaborate with UI/UX designers to deliver pixel-accurate responsive front-ends.'
        ],
        'qualifications' => [
            '2+ years of hands-on experience in PHP 8+, MySQL (prepared statements), HTML5, CSS3, and JavaScript.',
            'Solid experience with WordPress customization, cPanel/Hostinger deployments, and Git workflows.',
            'Strong debugging skills and awareness of SQL injection / XSS prevention best practices.',
            'Experience building e-commerce or B2B catalog portals is a big plus.'
        ]
    ],
    'support-engineer' => [
        'slug'        => 'support-engineer',
        'title'       => 'Technical Support & Hosting Engineer',
        'dept'        => 'Support',
        'icon'        => 'fas fa-headset',
        'type'        => 'Full Time',
        'mode'        => 'On-site',
        'location'    => 'Dwarka Mor, New Delhi',
        'experience'  => '1 – 3 Years',
        'salary'      => '₹22,000 – ₹38,000 / month',
        'annual_ctc'  => '₹2.6 LPA – ₹4.5 LPA',
        'posted'      => 'Open Now',
        'openings'    => '2 Positions',
        'hours'       => 'Mon – Sat, 10:00 AM – 6:30 PM',
        'summary'     => 'Handle website maintenance, DNS/SSL setups, cPanel/Hostinger migrations, speed checks, and fast client technical support.',
        'overview'    => 'Clients trust Digital Web Trackers because we stand by them after launch. As a Technical Support Engineer, you will ensure 99.9% uptime across client sites, troubleshoot DNS/email/SSL issues, perform regular backups, and assist clients smoothly.',
        'skills'      => ['cPanel / Hostinger', 'DNS & SSL', 'WordPress Maintenance', 'Basic PHP/SQL', 'Client Support'],
        'responsibilities' => [
            'Manage domain renewals, DNS records (A, MX, SPF/DKIM), SSL certificates, and server migrations.',
            'Resolve client tickets quickly via phone, WhatsApp, and email with clear status updates.',
            'Monitor website uptime, perform scheduled backups, and update WordPress plugins/themes safely.',
            'Assist the dev team with QA testing across desktop and mobile devices before site launches.'
        ],
        'qualifications' => [
            '1 to 3 years in web hosting support, server administration, or website maintenance.',
            'Hands-on knowledge of cPanel, hPanel (Hostinger), phpMyAdmin, Cloudflare, and business email setups.',
            'Basic HTML/CSS/PHP troubleshooting ability.',
            'Polite, solution-oriented communication skills in Hindi and English.'
        ]
    ],
    'web-designer' => [
        'slug'        => 'web-designer',
        'title'       => 'Front-End & Web Designer',
        'dept'        => 'Design',
        'icon'        => 'fas fa-palette',
        'type'        => 'Full Time',
        'mode'        => 'On-site / Hybrid',
        'location'    => 'Dwarka Mor, New Delhi',
        'experience'  => '1 – 4 Years',
        'salary'      => '₹25,000 – ₹45,000 / month',
        'annual_ctc'  => '₹3.0 LPA – ₹5.4 LPA',
        'posted'      => 'Open Now',
        'openings'    => '2 Positions',
        'hours'       => 'Mon – Sat, 10:00 AM – 6:30 PM',
        'summary'     => 'Turn concepts into responsive, animated HTML5, CSS3, Bootstrap, and Tailwind layouts that load fast and look sharp on every screen.',
        'overview'    => 'We are looking for a creative Front-End Web Designer who loves clean typography, smooth CSS animations, and pixel-perfect responsiveness. You will craft modern landing pages, corporate websites, and e-commerce storefronts.',
        'skills'      => ['HTML5 & CSS3', 'Bootstrap 5', 'Tailwind CSS', 'JavaScript', 'Responsive Design', 'Figma'],
        'responsibilities' => [
            'Convert Figma/XD designs into clean, semantic, SEO-friendly HTML/CSS/JS templates.',
            'Ensure flawless responsiveness across mobile, tablet, laptop, and wide desktop screens.',
            'Build smooth micro-animations and lightweight interactive UI components without bloating load speed.',
            'Maintain cross-browser compatibility and high Google PageSpeed / Core Web Vitals scores.'
        ],
        'qualifications' => [
            '1 to 4 years of front-end web design experience with live portfolio links.',
            'Strong mastery of Flexbox, CSS Grid, Bootstrap 5, and vanilla JavaScript.',
            'Good eye for color balance, spacing, and modern B2B/SaaS visual aesthetics.'
        ]
    ],
    'app-developer' => [
        'slug'        => 'app-developer',
        'title'       => 'Mobile App Developer (Flutter / React Native)',
        'dept'        => 'Engineering',
        'icon'        => 'fas fa-mobile-alt',
        'type'        => 'Full Time',
        'mode'        => 'On-site / Hybrid',
        'location'    => 'Dwarka Mor, New Delhi',
        'experience'  => '2 – 5 Years',
        'salary'      => '₹40,000 – ₹75,000 / month',
        'annual_ctc'  => '₹4.8 LPA – ₹9.0 LPA',
        'posted'      => 'Open Now',
        'openings'    => '2 Positions',
        'hours'       => 'Mon – Sat, 10:00 AM – 6:30 PM',
        'summary'     => 'Develop fast, reliable iOS and Android apps with REST API integrations, push notifications, and seamless checkout flows.',
        'overview'    => 'Help Indian startups and enterprises launch reliable mobile applications. You will build cross-platform apps in Flutter or React Native, integrate backend PHP/Node APIs, manage Play Store & App Store releases, and optimize app performance.',
        'skills'      => ['Flutter / React Native', 'REST APIs', 'Firebase', 'Play Store & App Store', 'State Management'],
        'responsibilities' => [
            'Architect and build responsive Android and iOS apps using Flutter or React Native.',
            'Integrate REST APIs, Firebase push notifications, authentication, and payment gateways (Razorpay/UPI).',
            'Ensure smooth 60fps animations, offline resilience, and clean state management.',
            'Manage Google Play Console and Apple App Store build submissions and updates.'
        ],
        'qualifications' => [
            '2+ years shipping production mobile apps with at least 2 live apps on Play Store / App Store.',
            'Strong grasp of Dart/Flutter or TypeScript/React Native and RESTful JSON integration.',
            'Experience with Git, debugging tools, and mobile security best practices.'
        ]
    ]
];

$dwt_common_benefits = [
    'On-time salary credit every month with transparent appraisal cycles',
    'Performance & project milestone bonuses',
    'Festive bonuses and celebratory team outings',
    'Paid casual, sick & national holiday leaves',
    'Direct mentorship from senior engineers & Google-certified marketers',
    'Real ownership on live client products across India & abroad'
];


// Dynamically resolve requested role from ?role=<slug>
$req_slug = trim($_GET['role'] ?? '');
if ($req_slug === '') {
    $req_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (preg_match('#career/([^/]+)$#i', $req_path, $m)) {
        $req_slug = urldecode($m[1]);
    }
}
if ($req_slug !== '' && !isset($dwt_jobs[$req_slug])) {
    require __DIR__ . '/404.php';
    exit;
}
if ($req_slug === '') {
    $req_slug = 'ui-ux-product-designer';
}
$job      = $dwt_jobs[$req_slug];
$wa_apply = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers HR, I want to apply for the ' . $job['title'] . ' role.');

// Handle Dynamic Application Submission directly on this role page -> saves to `inquiries`
$apply_feedback = '';
$apply_type     = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dwt_role_apply'])) {
    $a_name    = trim($_POST['a_name'] ?? '');
    $a_email   = trim($_POST['a_email'] ?? '');
    $a_phone   = substr(preg_replace('/\D+/', '', $_POST['a_phone'] ?? ''), -10);
    $a_exp     = trim($_POST['a_exp'] ?? '');
    $a_link    = trim($_POST['a_portfolio'] ?? '');
    $a_note    = trim($_POST['a_message'] ?? '');

    $subject = 'Job Application: ' . $job['title'];
    $message = "Applied Role: {$job['title']}\nExperience: {$a_exp}\nPortfolio/Resume URL: {$a_link}\nCover Note: {$a_note}";

    if ($a_name === '' || !filter_var($a_email, FILTER_VALIDATE_EMAIL) || strlen($a_phone) < 10) {
        $apply_type     = 'error';
        $apply_feedback = 'Please enter a valid name, email address, and 10-digit phone number.';
    } elseif ($db instanceof mysqli) {
        $stmt = $db->prepare("INSERT INTO inquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'new')");
        if ($stmt) {
            $stmt->bind_param('sssss', $a_name, $a_email, $a_phone, $subject, $message);
            if ($stmt->execute()) {
                $apply_type     = 'success';
                $apply_feedback = 'Thank you, ' . htmlspecialchars($a_name, ENT_QUOTES, 'UTF-8') . '! Your application for ' . htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') . ' has been submitted.';
            } else {
                $apply_type     = 'error';
                $apply_feedback = 'Could not save your application right now. Please email us at ' . htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') . '.';
            }
            $stmt->close();
        }
    } else {
        $apply_type     = 'success';
        $apply_feedback = 'Thank you! Your application has been received.';
    }
}

// Other open positions for cross-browsing
$other_jobs = array_filter($dwt_jobs, function ($k) use ($job) {
    return $k !== $job['slug'];
}, ARRAY_FILTER_USE_KEY);
$other_jobs = array_slice($other_jobs, 0, 3, true);

$banner_img_exists = file_exists(__DIR__ . '/assets/img/bg/cr_img.jpg');
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?> | Careers - Digital Web Trackers</title>
    <meta name="description" content="<?= htmlspecialchars($job['summary'], ENT_QUOTES, 'UTF-8') ?> Apply now at Digital Web Trackers, Dwarka, New Delhi.">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'career/' . urlencode($job['slug']), ENT_QUOTES, 'UTF-8') ?>">

    <?php include './links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — CAREER DETAIL PAGE (SCOPED)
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

        .dwt-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--dwt-text);
            background: #FFFFFF;
            overflow-x: hidden;
        }

        .dwt-page h1, .dwt-page h2, .dwt-page h3, .dwt-page h4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
            line-height: 1.25;
        }

        .dwt-sec { padding: 80px 0; position: relative; }
        .dwt-sec-soft { background: var(--dwt-light-bg); }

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
            box-shadow: 0 12px 28px rgba(99, 56, 246, 0.32);
        }

        .dwt-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 36px rgba(99, 56, 246, 0.48);
        }

        .dwt-btn-glass {
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.22);
        }

        .dwt-btn-glass:hover { background: rgba(255, 255, 255, 0.16); }

        /* Hero */
        .dwt-role-hero {
            background: radial-gradient(circle at 18% 22%, rgba(99, 56, 246, 0.34), transparent 44%),
                        radial-gradient(circle at 84% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 84px 0 76px;
            color: #FFFFFF;
            position: relative;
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

        .dwt-role-meta-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .dwt-role-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #E2E8F0;
            font-size: 13px;
            font-weight: 500;
        }
        .dwt-role-pill i { color: #38BDF8; }

        /* Content Card */
        .dwt-detail-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 24px;
            padding: 36px;
            box-shadow: var(--dwt-shadow-sm);
        }

        .dwt-detail-banner {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 18px;
            margin-bottom: 28px;
            display: block;
        }

        .dwt-detail-card h3 {
            font-size: 1.45rem;
            font-weight: 800;
            margin: 28px 0 14px;
            color: var(--dwt-text);
        }

        .dwt-detail-card p {
            font-size: 0.98rem;
            line-height: 1.8;
            color: var(--dwt-muted);
        }

        .dwt-check-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 11px;
        }

        .dwt-check-list li {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            font-size: 0.96rem;
            line-height: 1.65;
            color: var(--dwt-text);
        }

        .dwt-check-list i {
            color: var(--dwt-primary);
            margin-top: 5px;
            flex-shrink: 0;
        }

        .dwt-salary-box {
            margin-top: 26px;
            padding: 20px 24px;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(99, 56, 246, 0.08), rgba(6, 182, 212, 0.08));
            border: 1px solid rgba(99, 56, 246, 0.2);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        /* Sticky Summary Widget */
        .dwt-summary-card {
            background: linear-gradient(160deg, #090B16 0%, #141936 100%);
            color: #FFFFFF;
            border-radius: 24px;
            padding: 32px 28px;
            box-shadow: var(--dwt-shadow-lg);
            position: sticky;
            top: 96px;
        }

        .dwt-summary-list {
            list-style: none;
            padding: 0;
            margin: 22px 0 26px;
            display: grid;
            gap: 16px;
        }

        .dwt-summary-list li {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .dwt-summary-list li:last-child { border-bottom: none; padding-bottom: 0; }

        .dwt-sum-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(99, 56, 246, 0.22);
            color: #C4B5FD;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .dwt-summary-list small { display: block; color: #94A3B8; font-size: 12px; }
        .dwt-summary-list strong { display: block; color: #FFFFFF; font-size: 14px; font-weight: 700; }

        /* Form Inputs */
        .dwt-input, .dwt-textarea {
            width: 100%;
            border-radius: 12px;
            border: 1.5px solid #E2E8F0;
            background: #F8FAFC;
            padding: 13px 16px;
            font-size: 14px;
            color: var(--dwt-text);
            outline: none;
            transition: var(--dwt-ease);
        }
        .dwt-input:focus, .dwt-textarea:focus {
            border-color: var(--dwt-primary);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(99, 56, 246, 0.12);
        }

        .dwt-alert {
            padding: 14px 18px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .dwt-alert.success { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .dwt-alert.error { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }

        .dwt-mini-job {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 18px;
            padding: 22px;
            height: 100%;
            transition: var(--dwt-ease);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .dwt-mini-job:hover {
            transform: translateY(-5px);
            box-shadow: var(--dwt-shadow-sm);
            border-color: rgba(99, 56, 246, 0.35);
        }

        @media (max-width: 991px) {
            .dwt-summary-card { position: static; }
        }
        @media (max-width: 767px) {
            .dwt-sec { padding: 56px 0; }
            .dwt-detail-card { padding: 24px 20px; }
            .dwt-detail-banner { height: 210px; }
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

            <!-- 1. ROLE HERO -->
            <section class="dwt-role-hero">
                <div class="container">
                    <div class="dwt-breadcrumb-pill">
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <a href="<?= $base ?>career">Careers</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="row align-items-end gy-4">
                        <div class="col-lg-8">
                            <h1 class="text-white mb-2" style="font-size:clamp(2rem,4vw,3.2rem);font-weight:800;">
                                <?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?>
                            </h1>
                            <p class="mb-0" style="color:#CBD5E1;font-size:1.05rem;max-width:650px;">
                                <?= htmlspecialchars($job['summary'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <div class="dwt-role-meta-pills">
                                <span class="dwt-role-pill"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="dwt-role-pill"><i class="fas fa-briefcase"></i> <?= htmlspecialchars($job['type'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($job['mode'], ENT_QUOTES, 'UTF-8') ?>)</span>
                                <span class="dwt-role-pill"><i class="fas fa-rupee-sign"></i> <?= htmlspecialchars($job['salary'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <a href="#apply-this-role" class="dwt-btn dwt-btn-primary">
                                Apply For This Role <i class="fas fa-arrow-down"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. ROLE DESCRIPTION + STICKY SUMMARY -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="row g-4 align-items-start">
                        <!-- Left Details -->
                        <div class="col-lg-8">
                            <div class="dwt-detail-card mb-4">
                                <?php if ($banner_img_exists): ?>
                                    <img src="<?= $base ?>assets/img/bg/cr_img.jpg" alt="<?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?>" class="dwt-detail-banner">
                                <?php endif; ?>

                                <h3 class="mt-0">About The Role</h3>
                                <p><?= htmlspecialchars($job['overview'], ENT_QUOTES, 'UTF-8') ?></p>

                                <h3>Key Responsibilities</h3>
                                <ul class="dwt-check-list">
                                    <?php foreach ($job['responsibilities'] as $item): ?>
                                        <li><i class="fas fa-check-circle"></i> <span><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></span></li>
                                    <?php endforeach; ?>
                                </ul>

                                <h3>Skills &amp; Qualifications</h3>
                                <ul class="dwt-check-list">
                                    <?php foreach ($job['qualifications'] as $item): ?>
                                        <li><i class="fas fa-check-circle"></i> <span><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></span></li>
                                    <?php endforeach; ?>
                                </ul>

                                <h3>Perks &amp; Benefits at Digital Web Trackers</h3>
                                <ul class="dwt-check-list">
                                    <?php foreach ($dwt_common_benefits as $item): ?>
                                        <li><i class="fas fa-check-circle"></i> <span><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></span></li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="dwt-salary-box">
                                    <div>
                                        <small style="display:block;color:var(--dwt-muted);font-weight:600;">Compensation Range (Based on Skill &amp; Experience)</small>
                                        <strong style="font-size:1.25rem;color:var(--dwt-primary);"><?= htmlspecialchars($job['salary'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span style="font-size:13px;color:var(--dwt-muted);margin-left:8px;">(<?= htmlspecialchars($job['annual_ctc'], ENT_QUOTES, 'UTF-8') ?>)</span>
                                    </div>
                                    <a href="#apply-this-role" class="dwt-btn dwt-btn-primary" style="padding:10px 20px;">Apply Now</a>
                                </div>
                            </div>

                            <!-- Inline Dynamic Application Form -->
                            <div id="apply-this-role" class="dwt-detail-card">
                                <h3 class="mt-0 mb-1">Apply for <?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="mb-4" style="font-size:0.92rem;">Submit your details directly — our hiring manager responds within 48 hours.</p>

                                <?php if ($apply_feedback !== ''): ?>
                                    <div class="dwt-alert <?= $apply_type ?>">
                                        <i class="fas <?= $apply_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                                        <?= $apply_feedback ?>
                                    </div>
                                <?php endif; ?>

                                <form action="#apply-this-role" method="post">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <input type="text" name="a_name" class="dwt-input" placeholder="Your Full Name *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="tel" name="a_phone" class="dwt-input" placeholder="Phone / WhatsApp (10 digits) *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="email" name="a_email" class="dwt-input" placeholder="Email Address *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" name="a_exp" class="dwt-input" placeholder="Relevant Experience (e.g. 3 Years)">
                                        </div>
                                        <div class="col-12">
                                            <input type="url" name="a_portfolio" class="dwt-input" placeholder="Google Drive Resume / Portfolio / GitHub / LinkedIn URL">
                                        </div>
                                        <div class="col-12">
                                            <textarea name="a_message" rows="3" class="dwt-textarea" placeholder="Tell us why you are a great fit for this role..."></textarea>
                                        </div>
                                        <div class="col-12 d-flex flex-wrap align-items-center gap-3 mt-2">
                                            <button type="submit" name="dwt_role_apply" class="dwt-btn dwt-btn-primary">
                                                Submit Application <i class="fas fa-paper-plane"></i>
                                            </button>
                                            <a href="<?= htmlspecialchars($wa_apply, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                                               class="dwt-btn" style="background:#ECFDF5;color:#065F46 !important;border:1px solid #A7F3D0;">
                                                <i class="fab fa-whatsapp" style="color:#16A34A;font-size:17px;"></i> Apply via WhatsApp
                                            </a>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Right Sticky Job Summary -->
                        <div class="col-lg-4">
                            <div class="dwt-summary-card">
                                <h3 class="text-white mb-1" style="font-size:1.35rem;font-weight:800;">Job Summary</h3>
                                <small style="color:#94A3B8;">Verified Role &bull; Digital Web Trackers</small>

                                <ul class="dwt-summary-list">
                                    <li>
                                        <span class="dwt-sum-icon"><i class="fas fa-map-marker-alt"></i></span>
                                        <div><small>Location</small><strong><?= htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                    </li>
                                    <li>
                                        <span class="dwt-sum-icon"><i class="fas fa-briefcase"></i></span>
                                        <div><small>Job Type</small><strong><?= htmlspecialchars($job['type'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($job['mode'], ENT_QUOTES, 'UTF-8') ?>)</strong></div>
                                    </li>
                                    <li>
                                        <span class="dwt-sum-icon"><i class="fas fa-chart-line"></i></span>
                                        <div><small>Experience</small><strong><?= htmlspecialchars($job['experience'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                    </li>
                                    <li>
                                        <span class="dwt-sum-icon"><i class="fas fa-users"></i></span>
                                        <div><small>Openings</small><strong><?= htmlspecialchars($job['openings'], ENT_QUOTES, 'UTF-8') ?> &bull; Equal Opportunity</strong></div>
                                    </li>
                                    <li>
                                        <span class="dwt-sum-icon"><i class="fas fa-clock"></i></span>
                                        <div><small>Working Hours</small><strong><?= htmlspecialchars($job['hours'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                    </li>
                                    <li>
                                        <span class="dwt-sum-icon"><i class="fas fa-wallet"></i></span>
                                        <div><small>Salary Package</small><strong><?= htmlspecialchars($job['salary'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                    </li>
                                </ul>

                                <div class="d-grid gap-2">
                                    <a href="#apply-this-role" class="dwt-btn dwt-btn-primary">
                                        Apply For Job <i class="fas fa-arrow-right"></i>
                                    </a>
                                    <a href="<?= $base ?>job-apply?role=<?= urlencode($job['slug']) ?>" class="dwt-btn dwt-btn-glass">
                                        Upload Resume PDF <i class="fas fa-file-upload"></i>
                                    </a>
                                </div>

                                <div class="mt-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.08);font-size:13px;color:#94A3B8;">
                                    Questions about this role? Call HR at
                                    <a href="tel:+91<?= htmlspecialchars($phone_10, ENT_QUOTES, 'UTF-8') ?>" style="color:#FFFFFF;font-weight:700;text-decoration:none;"><?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. OTHER OPEN POSITIONS -->
            <section class="dwt-sec">
                <div class="container">
                    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
                        <div>
                            <h2 style="font-size:clamp(1.6rem,3vw,2.2rem);font-weight:800;margin-bottom:4px;">Other Open <span class="dwt-grad-text">Positions</span></h2>
                            <p class="mb-0" style="color:var(--dwt-muted);">Explore more roles currently hiring at our Dwarka, New Delhi office.</p>
                        </div>
                        <a href="<?= $base ?>career" style="font-weight:700;color:var(--dwt-primary);text-decoration:none;">
                            View All Roles <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>

                    <div class="row g-4">
                        <?php foreach ($other_jobs as $oslug => $oj): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="dwt-mini-job">
                                    <div>
                                        <span style="font-size:11.5px;font-weight:700;color:var(--dwt-primary);background:#EEF2FF;padding:4px 10px;border-radius:999px;"><?= htmlspecialchars($oj['dept'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <h4 class="mt-3 mb-2" style="font-size:1.15rem;font-weight:800;">
                                            <a href="<?= $base ?>career/<?= urlencode($oslug) ?>" style="color:var(--dwt-text);text-decoration:none;">
                                                <?= htmlspecialchars($oj['title'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </h4>
                                        <p style="font-size:0.88rem;color:var(--dwt-muted);margin-bottom:16px;"><?= htmlspecialchars($oj['salary'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($oj['experience'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <a href="<?= $base ?>career/<?= urlencode($oslug) ?>" style="font-weight:700;font-size:13.5px;color:var(--dwt-primary);text-decoration:none;">
                                        View Role Details <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>
</body>

</html>
