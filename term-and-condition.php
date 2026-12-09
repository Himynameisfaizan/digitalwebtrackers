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
$db_terms = null;
if ($db instanceof mysqli) {
    $res = @$db->query("SELECT title, content, version, effective_date, updated_at, meta_description FROM policies WHERE slug = 'terms-conditions' AND is_active = 1 LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if (stripos($row['content'], 'PSARA License') === false && stripos($row['content'], 'psaralicense') === false) {
            $db_terms = $row;
        }
    }
}

$page_title   = $db_terms['title'] ?? 'Terms & Conditions';
$meta_desc    = !empty($db_terms['meta_description']) ? $db_terms['meta_description'] : 'Review the Terms and Conditions governing the use of Digital Web Trackers website, web development, SEO, and IT consulting services.';
$last_updated = !empty($db_terms['updated_at']) ? date('d M, Y', strtotime($db_terms['updated_at'])) : 'November 2026';
$terms_ver    = !empty($db_terms['version']) ? $db_terms['version'] : '2.0';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Digital Web Trackers</title>
    <meta name="description" content="<?= htmlspecialchars($meta_desc, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'term-and-condition.php', ENT_QUOTES, 'UTF-8') ?>">

    <?php include './links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN TERMS & CONDITIONS PAGE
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
            font-size: 1.48rem;
            font-weight: 800;
            color: var(--dwt-text);
            margin: 34px 0 14px;
            padding-top: 22px;
            border-top: 1px solid var(--dwt-border);
            scroll-margin-top: 100px;
        }
        .dwt-doc-card h2:first-child {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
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
            margin: 0 0 26px;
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
                        <span>Terms &amp; Conditions</span>
                    </div>
                    <h1 class="text-white mb-2" style="font-size:clamp(2.1rem,4.3vw,3.4rem);font-weight:800;">
                        Terms &amp; <span class="dwt-grad-text">Conditions</span>
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:630px;font-size:1.02rem;">
                        Clear, fair guidelines governing the use of Digital Web Trackers website, software, and digital marketing services.
                    </p>
                    <div class="dwt-meta-chips">
                        <span><i class="fas fa-calendar-alt"></i> Last Updated: <?= htmlspecialchars($last_updated, ENT_QUOTES, 'UTF-8') ?></span>
                        <span><i class="fas fa-code-branch"></i> Version <?= htmlspecialchars($terms_ver, ENT_QUOTES, 'UTF-8') ?></span>
                        <span><i class="fas fa-balance-scale"></i> Jurisdiction: New Delhi, India</span>
                    </div>
                </div>
            </section>

            <!-- 2. CONTENT + STICKY TOC -->
            <section class="dwt-legal-wrap">
                <div class="container">
                    <div class="row g-4 align-items-start">
                        <!-- Sidebar TOC -->
                        <div class="col-lg-3">
                            <aside class="dwt-toc-card">
                                <h4 style="font-size:1rem;font-weight:800;margin-bottom:4px;">On This Page</h4>
                                <small style="color:var(--dwt-muted);font-size:12px;">Quick section guide</small>
                                <ul class="dwt-toc-list" id="dwtTermsToc">
                                    <li><a href="#acceptance" class="active">1. Acceptance of Terms</a></li>
                                    <li><a href="#terminology">2. Terminology</a></li>
                                    <li><a href="#services-billing">3. Services &amp; Payments</a></li>
                                    <li><a href="#cookies">4. Cookies</a></li>
                                    <li><a href="#license">5. Intellectual Property</a></li>
                                    <li><a href="#comments">6. User Comments</a></li>
                                    <li><a href="#hyperlinking">7. Hyperlinking &amp; iFrames</a></li>
                                    <li><a href="#liability">8. Liability &amp; Rights</a></li>
                                    <li><a href="#disclaimer">9. Disclaimer &amp; Law</a></li>
                                </ul>
                                <button type="button" class="dwt-print-btn" onclick="window.print()">
                                    <i class="fas fa-print"></i> Print / Save as PDF
                                </button>
                            </aside>
                        </div>

                        <!-- Main Terms Document -->
                        <div class="col-lg-9">
                            <article class="dwt-doc-card" id="dwtTermsArticle">
                                <div class="dwt-callout">
                                    Welcome to <strong>Digital Web Trackers</strong>. Please read these terms carefully before using our website or commissioning any IT or digital marketing services.
                                </div>

                                <?php if ($db_terms !== null && !empty($db_terms['content'])): ?>
                                    <?= $db_terms['content'] ?>
                                <?php else: ?>
                                    <h2 id="acceptance">1. Acceptance of Terms</h2>
                                    <p>
                                        These Terms and Conditions outline the rules and regulations for the use of <strong>Digital Web Trackers'</strong> website and professional services. By accessing this website, you accept these terms in full. Do not continue to use our website if you do not agree to all terms stated on this page.
                                    </p>

                                    <h2 id="terminology">2. Terminology</h2>
                                    <p>
                                        The following terminology applies to these Terms and Conditions, our <a href="<?= $base ?>privacy-policy.php" style="color:var(--dwt-primary);font-weight:600;">Privacy Policy</a>, and all project agreements: "Client", "You", and "Your" refer to the individual or organization accessing this website or engaging our services. "The Company", "Ourselves", "We", "Our", and "Us" refer to <strong>Digital Web Trackers</strong>.
                                    </p>

                                    <h2 id="services-billing">3. Project Scope, Payments &amp; Ownership</h2>
                                    <ul>
                                        <li>All web development, app development, CRM, and digital marketing deliverables are governed by the mutually approved written quotation or proposal.</li>
                                        <li>Payments are structured in clear project milestones via Razorpay, UPI, or bank transfer. Third-party fees (such as ad budgets, domain renewals, paid plugins, or SMS/WhatsApp APIs) are billed separately unless explicitly included.</li>
                                        <li>Upon receipt of full final payment, the Client receives 100% ownership of the custom project source code, database, and domain assets developed specifically for them.</li>
                                    </ul>

                                    <h2 id="cookies">4. Cookies</h2>
                                    <p>
                                        We employ the use of cookies to enhance navigation, remember user preferences, and analyze website performance. By accessing Digital Web Trackers, you agree to the use of cookies in accordance with our Privacy Policy.
                                    </p>

                                    <h2 id="license">5. Intellectual Property &amp; License</h2>
                                    <p>
                                        Unless otherwise stated, Digital Web Trackers and/or its licensors own the intellectual property rights for all original content, designs, and brand assets published on this website. All rights are reserved. You must not:
                                    </p>
                                    <ul>
                                        <li>Republish material from Digital Web Trackers without written permission.</li>
                                        <li>Sell, rent, or sub-license proprietary material from this website.</li>
                                        <li>Reproduce, duplicate, or copy website design assets for commercial resale.</li>
                                        <li>Redistribute content from Digital Web Trackers without prior consent.</li>
                                    </ul>

                                    <h2 id="comments">6. User Comments &amp; Submissions</h2>
                                    <p>
                                        Certain areas of this website may allow users to submit inquiries, reviews, or comments. By submitting content, you warrant that:
                                    </p>
                                    <ul>
                                        <li>You are legally entitled to share the submitted content and details.</li>
                                        <li>Your submission does not infringe any third-party intellectual property right.</li>
                                        <li>Your content does not contain unlawful, defamatory, or offensive material.</li>
                                        <li>Your submission will not be used for unauthorized spam or malicious solicitation.</li>
                                    </ul>

                                    <h2 id="hyperlinking">7. Hyperlinking &amp; iFrames</h2>
                                    <p>Government agencies, search engines, news organizations, and verified online directories may link to our website without prior written approval, provided the link is not deceptive or falsely implies endorsement.</p>
                                    <p>Without prior written permission, you may not create frames (iFrames) around our web pages that alter the visual presentation or branding of Digital Web Trackers.</p>

                                    <h2 id="liability">8. Content Liability &amp; Reservation of Rights</h2>
                                    <p>
                                        We shall not be held responsible for content appearing on external third-party websites linked to or from our site. We reserve the right to request removal of any unauthorized link to our website and to amend these terms at any time.
                                    </p>

                                    <h2 id="disclaimer">9. Disclaimer &amp; Governing Law</h2>
                                    <p>
                                        To the maximum extent permitted by applicable law, we exclude all implied representations and warranties relating to website availability or third-party algorithm changes (such as search engine ranking updates). Nothing in this disclaimer limits liability where prohibited by law.
                                    </p>
                                    <p>
                                        These Terms &amp; Conditions are governed by and construed in accordance with the laws of <strong>India</strong>, and any disputes shall be subject to the exclusive jurisdiction of the courts of <strong>New Delhi, India</strong>.
                                    </p>
                                <?php endif; ?>

                                <div class="dwt-contact-box">
                                    <h4 class="text-white mb-2" style="font-weight:800;">Questions About These Terms?</h4>
                                    <p class="mb-3" style="color:#CBD5E1;font-size:0.94rem;">Contact Digital Web Trackers for any clarification before starting your project:</p>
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
            const article = document.getElementById('dwtTermsArticle');
            const tocList = document.getElementById('dwtTermsToc');
            if (article && tocList) {
                const headings = article.querySelectorAll('h2');
                if (headings.length > 0) {
                    tocList.innerHTML = '';
                    headings.forEach((h, i) => {
                        if (!h.id) h.id = 'term-' + (i + 1);
                        const li = document.createElement('li');
                        const a = document.createElement('a');
                        a.href = '#' + h.id;
                        a.textContent = h.textContent.trim();
                        if (i === 0) a.classList.add('active');
                        li.appendChild(a);
                        tocList.appendChild(li);
                    });
                }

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
