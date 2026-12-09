<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$db = $conn ?? ($con ?? ($mysqli ?? null));

// Clean Contact Values
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$wa_hr_link    = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers HR Team, I am interested in current career opportunities.');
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


// Handle Dynamic General Application / Resume Callback Form -> saves to `inquiries` table
$apply_feedback = '';
$apply_type     = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dwt_career_apply'])) {
    $a_name    = trim($_POST['a_name'] ?? '');
    $a_email   = trim($_POST['a_email'] ?? '');
    $a_phone   = substr(preg_replace('/\D+/', '', $_POST['a_phone'] ?? ''), -10);
    $a_role    = trim($_POST['a_role'] ?? 'General Application');
    $a_exp     = trim($_POST['a_exp'] ?? '');
    $a_link    = trim($_POST['a_portfolio'] ?? '');
    $a_note    = trim($_POST['a_message'] ?? '');

    $subject = 'Job Application: ' . $a_role;
    $message = "Role: {$a_role}\nExperience: {$a_exp}\nPortfolio/Resume URL: {$a_link}\nNote: {$a_note}";

    if ($a_name === '' || !filter_var($a_email, FILTER_VALIDATE_EMAIL) || strlen($a_phone) < 10) {
        $apply_type     = 'error';
        $apply_feedback = 'Please enter your valid name, email address, and 10-digit phone number.';
    } elseif ($db instanceof mysqli) {
        $stmt = $db->prepare("INSERT INTO inquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'new')");
        if ($stmt) {
            $stmt->bind_param('sssss', $a_name, $a_email, $a_phone, $subject, $message);
            if ($stmt->execute()) {
                $apply_type     = 'success';
                $apply_feedback = 'Application received, ' . htmlspecialchars($a_name, ENT_QUOTES, 'UTF-8') . '! Our HR team will review your profile and reach out within 48 hours.';
            } else {
                $apply_type     = 'error';
                $apply_feedback = 'Could not submit your application right now. Please email your resume to ' . htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') . '.';
            }
            $stmt->close();
        }
    } else {
        $apply_type     = 'success';
        $apply_feedback = 'Thank you! Your application has been received.';
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Careers at Digital Web Trackers | IT &amp; Digital Marketing Jobs in Delhi NCR</title>
    <meta name="description" content="Explore exciting full-time careers in Web Development, UI/UX Design, Mobile Apps, SEO & Digital Marketing at Digital Web Trackers, Dwarka, New Delhi.">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'career.php', ENT_QUOTES, 'UTF-8') ?>">

    <?php include 'links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN CAREER PAGE (SCOPED)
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
            font-size: clamp(1.95rem, 3.4vw, 2.85rem);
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
            font-size: 1.03rem;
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
            box-shadow: 0 12px 28px rgba(99, 56, 246, 0.32);
        }

        .dwt-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 18px 38px rgba(99, 56, 246, 0.48);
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
        }

        .dwt-btn-glass {
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
        }

        .dwt-btn-glass:hover {
            background: rgba(255, 255, 255, 0.16);
            transform: translateY(-2px);
        }

        /* Scroll Reveal */
        [data-reveal] {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1), transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        }
        [data-reveal].is-visible { opacity: 1; transform: translate(0, 0); }

        /* Page Hero */
        .dwt-page-hero {
            background: radial-gradient(circle at 18% 22%, rgba(99, 56, 246, 0.34), transparent 44%),
                        radial-gradient(circle at 84% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 92px 0 84px;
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
            font-size: clamp(2.3rem, 4.5vw, 3.7rem);
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 16px;
        }

        /* Culture & Trust Perks Strip */
        .dwt-perk-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 20px;
            padding: 26px 22px;
            box-shadow: var(--dwt-shadow-sm);
            height: 100%;
            transition: var(--dwt-ease);
        }

        .dwt-perk-card:hover {
            transform: translateY(-5px);
            border-color: rgba(99, 56, 246, 0.32);
            box-shadow: var(--dwt-shadow-lg);
        }

        .dwt-perk-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: rgba(99, 56, 246, 0.1);
            color: var(--dwt-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 16px;
        }

        .dwt-perk-card h4 { font-size: 1.08rem; font-weight: 800; margin-bottom: 8px; }
        .dwt-perk-card p { font-size: 0.9rem; color: var(--dwt-muted); margin: 0; line-height: 1.65; }

        /* Department Filter Pills */
        .dwt-filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 34px;
        }

        .dwt-filter-btn {
            border: 1.5px solid var(--dwt-border);
            background: #FFFFFF;
            color: var(--dwt-muted);
            padding: 9px 20px;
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
            box-shadow: 0 8px 20px rgba(99, 56, 246, 0.25);
        }

        /* Job Cards */
        .dwt-job-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 22px;
            padding: 30px;
            box-shadow: var(--dwt-shadow-sm);
            transition: var(--dwt-ease);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .dwt-job-card:hover {
            transform: translateY(-6px);
            border-color: rgba(99, 56, 246, 0.4);
            box-shadow: var(--dwt-shadow-lg);
        }

        .dwt-job-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 18px;
        }

        .dwt-job-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
            box-shadow: 0 12px 24px rgba(99, 56, 246, 0.26);
        }

        .dwt-job-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            justify-content: flex-end;
        }

        .dwt-badge-pill {
            font-size: 11.5px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
            background: #EEF2FF;
            color: var(--dwt-primary);
        }

        .dwt-badge-pill.dept {
            background: #ECFEFF;
            color: #0E7490;
        }

        .dwt-job-card h3 {
            font-size: 1.32rem;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .dwt-job-card h3 a {
            color: var(--dwt-text) !important;
            text-decoration: none !important;
            transition: color 0.2s ease;
        }

        .dwt-job-card h3 a:hover { color: var(--dwt-primary) !important; }

        .dwt-job-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            list-style: none;
            padding: 0;
            margin: 0 0 14px;
            font-size: 13px;
            color: var(--dwt-muted);
        }

        .dwt-job-meta li {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .dwt-job-meta i { color: var(--dwt-primary); }

        .dwt-job-skills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin: 14px 0 22px;
        }

        .dwt-job-skills span {
            font-size: 11.5px;
            font-weight: 600;
            color: var(--dwt-muted);
            background: var(--dwt-light-bg);
            border: 1px solid var(--dwt-border);
            padding: 4px 10px;
            border-radius: 8px;
        }

        /* Hiring Process Steps (Dark Section) */
        .dwt-step-card {
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid var(--dwt-border-dark);
            border-radius: 22px;
            padding: 28px 24px;
            height: 100%;
            transition: var(--dwt-ease);
        }

        .dwt-step-card:hover {
            background: rgba(99, 56, 246, 0.14);
            border-color: rgba(139, 92, 246, 0.5);
            transform: translateY(-5px);
        }

        .dwt-step-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 15px;
            margin-bottom: 16px;
        }

        /* Quick Apply Form Card */
        .dwt-form-shell {
            background: #FFFFFF;
            border-radius: 26px;
            padding: 42px;
            box-shadow: var(--dwt-shadow-lg);
            border: 1px solid var(--dwt-border);
        }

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
            margin-bottom: 20px;
        }
        .dwt-alert.success { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .dwt-alert.error { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }

        /* CTA Banner */
        .dwt-cta-box {
            background: radial-gradient(circle at 82% 22%, rgba(6, 182, 212, 0.3), transparent 46%),
                        radial-gradient(circle at 18% 78%, rgba(139, 92, 246, 0.36), transparent 46%),
                        linear-gradient(135deg, #0D1024 0%, #1B154A 100%);
            border-radius: 28px;
            padding: 56px 42px;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 24px;
            box-shadow: 0 28px 65px rgba(15, 23, 42, 0.22);
        }

        @media (max-width: 767px) {
            .dwt-sec { padding: 64px 0; }
            .dwt-page-hero { padding: 68px 0 60px; }
            .dwt-form-shell { padding: 26px 20px; }
            .dwt-cta-box { padding: 38px 24px; }
            .dwt-job-card { padding: 24px 20px; }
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
                        <span>Careers</span>
                    </div>
                    <h1 class="dwt-page-title" data-reveal>
                        Build Your Career at <span class="dwt-grad-text">Digital Web Trackers</span>
                    </h1>
                    <p class="mx-auto mb-4" style="color:#CBD5E1;max-width:670px;font-size:1.06rem;line-height:1.75;" data-reveal>
                        Work with a Google-certified team in Dwarka, New Delhi shipping live websites, mobile apps, CRM software, and high-ROI marketing campaigns for 300+ Indian &amp; global brands.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3" data-reveal>
                        <a href="#open-positions" class="dwt-btn dwt-btn-primary">
                            Explore <?= count($dwt_jobs) ?> Open Roles <i class="fas fa-arrow-down"></i>
                        </a>
                        <a href="#quick-apply" class="dwt-btn dwt-btn-glass">
                            Send Your Resume <i class="fas fa-paper-plane"></i>
                        </a>
                    </div>
                </div>
            </section>

            <!-- 2. LIFE & TRUST CULTURE AT DWT -->
            <section class="dwt-sec" style="padding-bottom:64px;">
                <div class="container">
                    <div class="text-center mx-auto mb-5" style="max-width:660px;" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Why Talent Loves Working Here
                        </div>
                        <h2 class="dwt-heading">A Growth-First <span class="dwt-grad-text">Agency Culture</span></h2>
                        <p class="dwt-lead">No micromanagement or endless corporate loops — real ownership, clean tech stacks, and visible career growth.</p>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-perk-card">
                                <div class="dwt-perk-icon"><i class="fas fa-wallet"></i></div>
                                <h4>On-Time Salary &amp; Bonuses</h4>
                                <p>100% punctual monthly payouts, project performance incentives, and festive bonuses.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-perk-card">
                                <div class="dwt-perk-icon"><i class="fas fa-laptop-code"></i></div>
                                <h4>Live Product Ownership</h4>
                                <p>Ship real B2B, e-commerce, and SaaS builds directly to live users across India.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-perk-card">
                                <div class="dwt-perk-icon"><i class="fas fa-graduation-cap"></i></div>
                                <h4>Fast Skill Acceleration</h4>
                                <p>Learn directly from 12+ year senior architects and Google Certified Ads specialists.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-perk-card">
                                <div class="dwt-perk-icon"><i class="fas fa-subway"></i></div>
                                <h4>Prime Dwarka Location</h4>
                                <p>Easy Metro connectivity at Dwarka Mor, New Delhi with supportive team vibes.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. OPEN POSITIONS WITH INTERACTIVE FILTER -->
            <section id="open-positions" class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="row align-items-end mb-4 gy-3">
                        <div class="col-lg-7" data-reveal>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Open Job Positions
                            </div>
                            <h2 class="dwt-heading mb-0">Your Career Starts <span class="dwt-grad-text">Here</span></h2>
                        </div>
                        <div class="col-lg-5" data-reveal>
                            <p class="dwt-lead">Filter by department, view complete role details, or apply in under 60 seconds.</p>
                        </div>
                    </div>

                    <!-- Department Filter -->
                    <div class="dwt-filter-bar" data-reveal>
                        <button type="button" class="dwt-filter-btn active" data-filter="all">All Roles (<?= count($dwt_jobs) ?>)</button>
                        <button type="button" class="dwt-filter-btn" data-filter="Engineering">Engineering</button>
                        <button type="button" class="dwt-filter-btn" data-filter="Design">Design</button>
                        <button type="button" class="dwt-filter-btn" data-filter="Marketing">Marketing</button>
                        <button type="button" class="dwt-filter-btn" data-filter="Support">Support</button>
                    </div>

                    <!-- Job Cards Grid -->
                    <div class="row g-4" id="dwtJobGrid">
                        <?php foreach ($dwt_jobs as $slug => $job): ?>
                            <div class="col-lg-6 dwt-job-col" data-dept="<?= htmlspecialchars($job['dept'], ENT_QUOTES, 'UTF-8') ?>" data-reveal>
                                <div class="dwt-job-card">
                                    <div>
                                        <div class="dwt-job-top">
                                            <div class="dwt-job-icon">
                                                <i class="<?= htmlspecialchars($job['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                                            </div>
                                            <div class="dwt-job-badges">
                                                <span class="dwt-badge-pill dept"><?= htmlspecialchars($job['dept'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="dwt-badge-pill"><?= htmlspecialchars($job['type'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                        </div>

                                        <h3>
                                            <a href="<?= $base ?>career-single.php?role=<?= urlencode($slug) ?>">
                                                <?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </h3>

                                        <ul class="dwt-job-meta">
                                            <li><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8') ?></li>
                                            <li><i class="fas fa-briefcase"></i> <?= htmlspecialchars($job['experience'], ENT_QUOTES, 'UTF-8') ?></li>
                                            <li><i class="fas fa-rupee-sign"></i> <?= htmlspecialchars($job['salary'], ENT_QUOTES, 'UTF-8') ?></li>
                                        </ul>

                                        <p style="font-size:0.93rem;color:var(--dwt-muted);line-height:1.65;margin-bottom:0;">
                                            <?= htmlspecialchars($job['summary'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>

                                        <div class="dwt-job-skills">
                                            <?php foreach ($job['skills'] as $sk): ?>
                                                <span><?= htmlspecialchars($sk, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3" style="border-top:1px solid var(--dwt-border);">
                                        <a href="<?= $base ?>career-single.php?role=<?= urlencode($slug) ?>" class="dwt-btn dwt-btn-outline" style="padding:10px 18px;font-size:13.5px;">
                                            View Details
                                        </a>
                                        <a href="#quick-apply" class="dwt-btn dwt-btn-primary dwt-prefill-role"
                                           data-role="<?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?>"
                                           style="padding:10px 20px;font-size:13.5px;">
                                            Apply Now <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- 4. TRANSPARENT 4-STEP HIRING PROCESS -->
            <section class="dwt-sec dwt-sec-dark">
                <div class="container">
                    <div class="text-center mx-auto mb-5" style="max-width:650px;" data-reveal>
                        <div class="dwt-eyebrow">
                            <span class="dwt-eyebrow-dot"></span> Fast &amp; Transparent Hiring
                        </div>
                        <h2 class="dwt-heading">From Application to Offer in <span class="dwt-grad-text">4 Simple Steps</span></h2>
                        <p class="dwt-lead">We respect your time — every shortlisted applicant hears back within 48 business hours.</p>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-step-card">
                                <div class="dwt-step-num">01</div>
                                <h4 class="text-white mb-2">Submit Application</h4>
                                <p style="color:#94A3B8;font-size:0.9rem;margin:0;line-height:1.65;">Share your details and portfolio/GitHub/resume link via our quick form below.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-step-card">
                                <div class="dwt-step-num">02</div>
                                <h4 class="text-white mb-2">15-Min Intro Call</h4>
                                <p style="color:#94A3B8;font-size:0.9rem;margin:0;line-height:1.65;">A friendly conversation with our HR lead to align on role expectations and CTC.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-step-card">
                                <div class="dwt-step-num">03</div>
                                <h4 class="text-white mb-2">Practical Review</h4>
                                <p style="color:#94A3B8;font-size:0.9rem;margin:0;line-height:1.65;">Walk through your past live projects or complete a short, practical task with our team lead.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6" data-reveal>
                            <div class="dwt-step-card">
                                <div class="dwt-step-num">04</div>
                                <h4 class="text-white mb-2">Offer &amp; Onboarding</h4>
                                <p style="color:#94A3B8;font-size:0.9rem;margin:0;line-height:1.65;">Receive a clear offer letter and join our Dwarka, New Delhi team smoothly.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. DYNAMIC QUICK APPLY FORM (SAVES TO `inquiries` DB) -->
            <section id="quick-apply" class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="row align-items-center gy-5">
                        <div class="col-lg-5" data-reveal>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Quick Apply
                            </div>
                            <h2 class="dwt-heading">Ready to Join Our <span class="dwt-grad-text">Team?</span></h2>
                            <p class="dwt-lead mb-4">
                                Even if your exact role isn't listed, send us your portfolio or resume link — we are always excited to meet sharp builders and marketers.
                            </p>

                            <div class="p-4 rounded-4 bg-white border" style="border-color:var(--dwt-border) !important;">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <span style="width:42px;height:42px;border-radius:12px;background:#EEF2FF;color:var(--dwt-primary);display:flex;align-items:center;justify-content:center;"><i class="fas fa-envelope"></i></span>
                                    <div>
                                        <small class="d-block text-muted">HR Email</small>
                                        <a href="mailto:<?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?>" style="font-weight:700;color:var(--dwt-text);text-decoration:none;"><?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?></a>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <span style="width:42px;height:42px;border-radius:12px;background:#ECFDF5;color:#16A34A;display:flex;align-items:center;justify-content:center;"><i class="fab fa-whatsapp"></i></span>
                                    <div>
                                        <small class="d-block text-muted">Direct HR WhatsApp</small>
                                        <a href="<?= htmlspecialchars($wa_hr_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="font-weight:700;color:var(--dwt-text);text-decoration:none;"><?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?></a>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span style="width:42px;height:42px;border-radius:12px;background:#EEF2FF;color:var(--dwt-primary);display:flex;align-items:center;justify-content:center;"><i class="fas fa-map-marker-alt"></i></span>
                                    <div>
                                        <small class="d-block text-muted">Office Location</small>
                                        <strong style="font-size:14px;color:var(--dwt-text);"><?= htmlspecialchars($office_addr, ENT_QUOTES, 'UTF-8') ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-7" data-reveal>
                            <div class="dwt-form-shell">
                                <h3 class="mb-1" style="font-weight:800;font-size:1.5rem;">Submit Your Application</h3>
                                <p class="mb-4" style="color:var(--dwt-muted);font-size:0.92rem;">Takes less than 60 seconds. Your details go directly to our hiring leads.</p>

                                <?php if ($apply_feedback !== ''): ?>
                                    <div class="dwt-alert <?= $apply_type ?>">
                                        <i class="fas <?= $apply_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                                        <?= $apply_feedback ?>
                                    </div>
                                <?php endif; ?>

                                <form action="#quick-apply" method="post">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <input type="text" name="a_name" class="dwt-input" placeholder="Full Name *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="tel" name="a_phone" class="dwt-input" placeholder="Phone / WhatsApp (10 digits) *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="email" name="a_email" class="dwt-input" placeholder="Email Address *" required>
                                        </div>
                                        <div class="col-md-6">
                                            <select name="a_role" id="dwtRoleSelect" class="dwt-input">
                                                <?php foreach ($dwt_jobs as $j): ?>
                                                    <option value="<?= htmlspecialchars($j['title'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($j['title'], ENT_QUOTES, 'UTF-8') ?></option>
                                                <?php endforeach; ?>
                                                <option value="Other / General Application">Other / General Application</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" name="a_exp" class="dwt-input" placeholder="Total Experience (e.g. 2.5 Years)">
                                        </div>
                                        <div class="col-md-6">
                                            <input type="url" name="a_portfolio" class="dwt-input" placeholder="Resume Drive / Portfolio / LinkedIn URL">
                                        </div>
                                        <div class="col-12">
                                            <textarea name="a_message" rows="3" class="dwt-textarea" placeholder="Briefly tell us about your key skills or recent work..."></textarea>
                                        </div>
                                        <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3 mt-2">
                                            <button type="submit" name="dwt_career_apply" class="dwt-btn dwt-btn-primary">
                                                Submit Application <i class="fas fa-paper-plane"></i>
                                            </button>
                                            <a href="<?= $base ?>job-apply.php" style="font-size:13.5px;font-weight:700;color:var(--dwt-primary);text-decoration:none;">
                                                Want to upload a PDF resume? Use full form &rarr;
                                            </a>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 6. FINAL CTA -->
            <section class="dwt-sec" style="padding:72px 0 88px;">
                <div class="container">
                    <div class="dwt-cta-box" data-reveal>
                        <div style="max-width:620px;">
                            <h2 class="text-white mb-2" style="font-size:clamp(1.75rem,3.2vw,2.5rem);font-weight:800;">
                                Looking for the Best IT Business Solutions?
                            </h2>
                            <p class="mb-0" style="color:#CBD5E1;">Need a website, SEO campaign, or custom software instead? Talk to our consulting team today.</p>
                        </div>
                        <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">
                            Get a Free Quote <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </section>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Scroll Reveal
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

            // Department Filter
            const filterBtns = document.querySelectorAll('.dwt-filter-btn');
            const jobCols = document.querySelectorAll('.dwt-job-col');
            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    const dept = btn.getAttribute('data-filter');
                    jobCols.forEach(col => {
                        if (dept === 'all' || col.getAttribute('data-dept') === dept) {
                            col.style.display = '';
                        } else {
                            col.style.display = 'none';
                        }
                    });
                });
            });

            // Prefill Role Dropdown on "Apply Now" click
            const roleSelect = document.getElementById('dwtRoleSelect');
            document.querySelectorAll('.dwt-prefill-role').forEach(link => {
                link.addEventListener('click', () => {
                    const role = link.getAttribute('data-role');
                    if (roleSelect && role) {
                        for (let i = 0; i < roleSelect.options.length; i++) {
                            if (roleSelect.options[i].value === role) {
                                roleSelect.selectedIndex = i;
                                break;
                            }
                        }
                    }
                });
            });
        });
    </script>
</body>

</html>
