<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$db = $conn ?? ($con ?? ($mysqli ?? null));

// Clean Contact Values from DB
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');

// Smart Dynamic Fetch from `policies` table (auto-skips old dummy PSARA License rows)
$db_policy = null;
if ($db instanceof mysqli) {
    $res = @$db->query("SELECT title, content, version, effective_date, updated_at, meta_description FROM policies WHERE slug = 'privacy-policy' AND is_active = 1 LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if (stripos($row['content'], 'PSARA License') === false && stripos($row['content'], 'psaralicense') === false) {
            $db_policy = $row;
        }
    }
}

$page_title   = $db_policy['title'] ?? 'Privacy Policy';
$meta_desc    = !empty($db_policy['meta_description']) ? $db_policy['meta_description'] : 'Read the Privacy Policy of Digital Web Trackers to understand how we collect, use, store, and safeguard your personal and business information.';
$last_updated = !empty($db_policy['updated_at']) ? date('d M, Y', strtotime($db_policy['updated_at'])) : 'November 2026';
$policy_ver   = !empty($db_policy['version']) ? $db_policy['version'] : '2.0';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Digital Web Trackers</title>
    <meta name="description" content="<?= htmlspecialchars($meta_desc, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'privacy-policy.php', ENT_QUOTES, 'UTF-8') ?>">

    <?php include './links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN LEGAL / PRIVACY PAGE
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
            --dwt-ease: all 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .dwt-legal-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--dwt-text);
            background: var(--dwt-light-bg);
            overflow-x: hidden;
        }
        .dwt-legal-page h1, .dwt-legal-page h2, .dwt-legal-page h3, .dwt-legal-page h4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
        }
        .dwt-grad-text {
            background: var(--dwt-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Hero */
        .dwt-legal-hero {
            background: radial-gradient(circle at 18% 22%, rgba(99, 56, 246, 0.34), transparent 44%),
                        radial-gradient(circle at 84% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 84px 0 76px;
            color: #FFFFFF;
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

        .dwt-meta-chips {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        .dwt-meta-chips span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            font-size: 12.5px;
            color: #E2E8F0;
        }
        .dwt-meta-chips i { color: #38BDF8; }

        /* Body Layout */
        .dwt-legal-wrap { padding: 64px 0 84px; }

        .dwt-toc-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 22px;
            padding: 26px 22px;
            box-shadow: var(--dwt-shadow-sm);
            position: sticky;
            top: 96px;
        }
        .dwt-toc-list {
            list-style: none;
            padding: 0;
            margin: 16px 0 22px;
            display: grid;
            gap: 6px;
        }
        .dwt-toc-list a {
            display: block;
            padding: 9px 13px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--dwt-muted) !important;
            text-decoration: none !important;
            transition: var(--dwt-ease);
        }
        .dwt-toc-list a:hover,
        .dwt-toc-list a.active {
            background: #EEF2FF;
            color: var(--dwt-primary) !important;
        }

        .dwt-print-btn {
            width: 100%;
            padding: 11px 16px;
            border-radius: 12px;
            background: var(--dwt-light-bg);
            border: 1px solid var(--dwt-border);
            color: var(--dwt-text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: var(--dwt-ease);
        }
        .dwt-print-btn:hover { background: var(--dwt-primary); color: #FFFFFF; border-color: var(--dwt-primary); }

        .dwt-doc-card {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 26px;
            padding: 46px 48px;
            box-shadow: var(--dwt-shadow-sm);
        }
        .dwt-doc-card h2 {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--dwt-text);
            margin: 36px 0 14px;
            padding-top: 22px;
            border-top: 1px solid var(--dwt-border);
            scroll-margin-top: 100px;
        }
        .dwt-doc-card h2:first-child {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
        }
        .dwt-doc-card h3 {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 22px 0 10px;
        }
        .dwt-doc-card p {
            font-size: 0.98rem;
            line-height: 1.82;
            color: var(--dwt-muted);
            margin-bottom: 14px;
        }
        .dwt-doc-card ul {
            margin: 12px 0 20px;
            padding-left: 20px;
            display: grid;
            gap: 8px;
            color: var(--dwt-text);
            font-size: 0.96rem;
            line-height: 1.7;
        }
        .dwt-doc-card li { list-style: disc; }

        .dwt-callout {
            background: linear-gradient(135deg, rgba(99, 56, 246, 0.06), rgba(6, 182, 212, 0.06));
            border-left: 4px solid var(--dwt-primary);
            border-radius: 0 14px 14px 0;
            padding: 18px 22px;
            margin: 22px 0;
            font-size: 0.94rem;
            color: var(--dwt-text);
        }

        .dwt-contact-box {
            margin-top: 34px;
            background: linear-gradient(135deg, #090B16 0%, #171B3B 100%);
            color: #FFFFFF;
            border-radius: 20px;
            padding: 28px 30px;
        }
        .dwt-contact-box a { color: #A5B4FC !important; font-weight: 600; text-decoration: none; }

        @media (max-width: 991px) {
            .dwt-toc-card { position: static; margin-bottom: 24px; }
        }
        @media (max-width: 767px) {
            .dwt-doc-card { padding: 28px 22px; }
        }
        @media print {
            .dwt-topbar, .dwt-header, .dwt-footer, .dwt-float-stack, .dwt-toc-card, .progress-wrap { display: none !important; }
            .dwt-doc-card { box-shadow: none; border: none; padding: 0; }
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

        <main class="dwt-legal-page">

            <!-- 1. HERO -->
            <section class="dwt-legal-hero text-center">
                <div class="container">
                    <div class="dwt-breadcrumb-pill">
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Privacy Policy</span>
                    </div>
                    <h1 class="text-white mb-2" style="font-size:clamp(2.1rem,4.3vw,3.4rem);font-weight:800;">
                        Privacy <span class="dwt-grad-text">Policy</span>
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:620px;font-size:1.02rem;">
                        How Digital Web Trackers collects, uses, protects, and respects your personal and business data.
                    </p>
                    <div class="dwt-meta-chips">
                        <span><i class="fas fa-calendar-alt"></i> Last Updated: <?= htmlspecialchars($last_updated, ENT_QUOTES, 'UTF-8') ?></span>
                        <span><i class="fas fa-code-branch"></i> Version <?= htmlspecialchars($policy_ver, ENT_QUOTES, 'UTF-8') ?></span>
                        <span><i class="fas fa-shield-alt"></i> Transparent Data Practices</span>
                    </div>
                </div>
            </section>

            <!-- 2. CONTENT + STICKY TOC -->
            <section class="dwt-legal-wrap">
                <div class="container">
                    <div class="row g-4 align-items-start">
                        <!-- Sidebar Navigation -->
                        <div class="col-lg-3">
                            <aside class="dwt-toc-card">
                                <h4 style="font-size:1rem;font-weight:800;margin-bottom:4px;">On This Page</h4>
                                <small style="color:var(--dwt-muted);font-size:12px;">Jump to any section</small>
                                <ul class="dwt-toc-list" id="dwtTocList">
                                    <li><a href="#intro" class="active">1. Introduction</a></li>
                                    <li><a href="#info-collect">2. Information We Collect</a></li>
                                    <li><a href="#how-use">3. How We Use Data</a></li>
                                    <li><a href="#sharing">4. Sharing &amp; Disclosure</a></li>
                                    <li><a href="#cookies">5. Cookies &amp; Analytics</a></li>
                                    <li><a href="#security">6. Data Security</a></li>
                                    <li><a href="#children">7. Children's Privacy</a></li>
                                    <li><a href="#rights">8. Your Rights &amp; Contact</a></li>
                                </ul>
                                <button type="button" class="dwt-print-btn" onclick="window.print()">
                                    <i class="fas fa-print"></i> Print / Save as PDF
                                </button>
                            </aside>
                        </div>

                        <!-- Policy Document -->
                        <div class="col-lg-9">
                            <article class="dwt-doc-card" id="dwtPolicyArticle">
                                <?php if ($db_policy !== null && !empty($db_policy['content'])): ?>
                                    <?= $db_policy['content'] ?>
                                <?php else: ?>
                                    <h2 id="intro">1. Introduction</h2>
                                    <p>
                                        <strong>Digital Web Trackers</strong> ("Company", "we", "our", or "us") is committed to lawful, fair, and transparent handling of your personal and business information. This Privacy Policy explains how we collect, use, store, share, and protect information when you visit our website or engage our web development, mobile app, CRM, and digital marketing services (collectively, the "Services").
                                    </p>
                                    <p>
                                        By accessing our website or submitting an inquiry, you agree to the practices described in this policy. We may update this policy periodically to reflect evolving legal standards or service enhancements.
                                    </p>

                                    <h2 id="info-collect">2. Information We Collect</h2>
                                    <p>We collect only the information reasonably necessary to deliver and improve our Services:</p>
                                    <ul>
                                        <li><strong>Contact &amp; Business Details:</strong> Your name, email address, phone/WhatsApp number, company name, and project requirements submitted via quote, contact, or career forms.</li>
                                        <li><strong>Billing &amp; Transaction Metadata:</strong> Invoice references and payment confirmation IDs. Card, UPI, and NetBanking credentials are processed directly by PCI-DSS compliant payment partners (such as Razorpay) and are never stored on our servers.</li>
                                        <li><strong>Technical &amp; Usage Information:</strong> Browser type, device screen size, pages visited, referral source, and anonymized analytics used to improve site speed and user experience.</li>
                                    </ul>

                                    <h2 id="how-use">3. How We Use Your Information</h2>
                                    <p>Your information is used strictly for legitimate business and service delivery purposes:</p>
                                    <ul>
                                        <li>Responding to consultation requests, project quotes, and technical support queries.</li>
                                        <li>Designing, developing, deploying, and maintaining your contracted websites, apps, or marketing campaigns.</li>
                                        <li>Issuing invoices, payment receipts, domain/hosting renewal reminders, and contractual communications.</li>
                                        <li>Improving website performance, security monitoring, and compliance with applicable Indian laws.</li>
                                    </ul>

                                    <h2 id="sharing">4. How We Share Information</h2>
                                    <div class="dwt-callout">
                                        <strong>Zero Data-Selling Guarantee:</strong> Digital Web Trackers never sells, rents, or trades your personal contact data or client databases to third-party brokers or spammers.
                                    </div>
                                    <p>Information may be shared strictly on a need-to-know basis with:</p>
                                    <ul>
                                        <li>Authorized in-house employees, designers, engineers, and project managers working on your project.</li>
                                        <li>Trusted infrastructure partners (domain registrars, hosting providers, payment gateways, or email delivery services) strictly to execute requested services.</li>
                                        <li>Regulatory or legal authorities if required to comply with applicable Indian law or valid court orders.</li>
                                    </ul>

                                    <h2 id="cookies">5. Cookies &amp; Analytics</h2>
                                    <p>
                                        Our website uses essential and analytical cookies to remember preferences, measure site traffic (such as Google Analytics), and optimize loading speeds. You may disable or clear cookies anytime through your browser settings, though some interactive features may behave differently.
                                    </p>

                                    <h2 id="security">6. Data Security &amp; Retention</h2>
                                    <p>
                                        We implement industry-standard safeguards including HTTPS/SSL encryption, parameterized database queries, restricted server access, and periodic backups to protect your information against unauthorized access or disclosure. We retain project and billing data only for as long as needed to fulfill contractual or statutory obligations.
                                    </p>

                                    <h2 id="children">7. Children's Privacy</h2>
                                    <p>
                                        Our Services are intended exclusively for business owners, professionals, and individuals aged 18 or above. We do not knowingly collect personal data from children under 13 years of age. If you believe a minor has submitted personal details through our site, please contact us immediately and we will promptly remove the data.
                                    </p>

                                    <h2 id="rights">8. Your Rights &amp; Grievance Contact</h2>
                                    <p>In alignment with applicable Indian data protection frameworks, you have the right to:</p>
                                    <ul>
                                        <li>Request access to or correction of the personal information we hold about you.</li>
                                        <li>Request deletion of your inquiry or marketing contact details at any time.</li>
                                        <li>Withdraw consent for promotional updates with a single email or WhatsApp message.</li>
                                    </ul>
                                <?php endif; ?>

                                <div class="dwt-contact-box">
                                    <h4 class="text-white mb-2" style="font-weight:800;">Privacy Questions or Data Requests?</h4>
                                    <p class="mb-3" style="color:#CBD5E1;font-size:0.94rem;">Reach our Privacy &amp; Compliance Desk directly:</p>
                                    <div class="d-flex flex-wrap gap-4" style="font-size:14px;">
                                        <span><i class="fas fa-envelope me-2" style="color:#38BDF8;"></i> <a href="mailto:<?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?></a></span>
                                        <span><i class="fas fa-phone-alt me-2" style="color:#38BDF8;"></i> <a href="tel:+91<?= htmlspecialchars($phone_10, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?></a></span>
                                        <span><i class="fas fa-map-marker-alt me-2" style="color:#38BDF8;"></i> <?= htmlspecialchars($office_addr, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Auto-build TOC if dynamic DB content has custom h2 headings
            const article = document.getElementById('dwtPolicyArticle');
            const tocList = document.getElementById('dwtTocList');
            if (article && tocList) {
                const headings = article.querySelectorAll('h2');
                if (headings.length > 0) {
                    tocList.innerHTML = '';
                    headings.forEach((h, i) => {
                        if (!h.id) h.id = 'sec-' + (i + 1);
                        const li = document.createElement('li');
                        const a = document.createElement('a');
                        a.href = '#' + h.id;
                        a.textContent = h.textContent.trim();
                        if (i === 0) a.classList.add('active');
                        li.appendChild(a);
                        tocList.appendChild(li);
                    });
                }

                // Active TOC highlight on scroll
                const links = tocList.querySelectorAll('a');
                window.addEventListener('scroll', () => {
                    let currentId = '';
                    headings.forEach(h => {
                        if (window.scrollY >= h.offsetTop - 160) currentId = h.id;
                    });
                    links.forEach(a => {
                        a.classList.toggle('active', a.getAttribute('href') === '#' + currentId);
                    });
                }, { passive: true });
            }
        });
    </script>
</body>

</html>
