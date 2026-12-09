<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$db = $conn ?? ($con ?? ($mysqli ?? null));

function dwt_faq_encode_path($path) {
    $parts = explode('/', ltrim($path, '/'));
    return implode('/', array_map('rawurlencode', $parts));
}

function dwt_faq_initials($name) {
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
$wa_link       = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I have a question regarding your services.');
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');

// Structured FAQ Dataset (Used for both UI and Google FAQPage JSON-LD Schema)
$dwt_faqs = [
    [
        'cat'   => 'marketing',
        'label' => 'Marketing & SEO',
        'q'     => 'Why choose Digital Web Trackers as my digital marketing agency in Delhi NCR?',
        'plain' => 'Digital Web Trackers is a premier digital marketing and IT agency in Dwarka, Delhi NCR with 12+ years of experience, Google Partner certifications, customized ROI-focused strategies, transparent live analytics reporting, and end-to-end SEO, PPC, web, and CRM capabilities.',
        'html'  => '<p>Digital Web Trackers is a <strong>premier digital marketing agency in Dwarka, Delhi NCR</strong> with 12+ years of hands-on experience and 500+ successful projects. Clients choose us for:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>Proven ROI Track Record:</strong> Data-driven campaigns built around real leads &amp; sales</li>
                        <li><strong>Customized Roadmaps:</strong> Tailored strategies for your local or pan-India market</li>
                        <li><strong>Transparent Reporting:</strong> Live GA4, Google Search Console &amp; Ad spend visibility</li>
                        <li><strong>Google Certified Team:</strong> Verified specialists in Search, AI Shopping &amp; Performance Ads</li>
                        <li><strong>All-in-One Partner:</strong> Web design, SEO, PPC, social media &amp; CRM under one roof</li>
                    </ul>'
    ],
    [
        'cat'   => 'marketing',
        'label' => 'Marketing & SEO',
        'q'     => 'What digital marketing services do you offer in Delhi NCR?',
        'plain' => 'We provide comprehensive digital marketing services including On-Page, Off-Page & Technical SEO, Google Ads & Meta PPC Management, Social Media Marketing, Local SEO (Google Business Profile), Content Marketing, Email Marketing, and Conversion Analytics.',
        'html'  => '<p>We offer full-funnel digital marketing solutions designed for Delhi NCR and Indian businesses:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>SEO Services:</strong> On-page, Off-page, Technical SEO &amp; Schema implementation</li>
                        <li><strong>PPC Management:</strong> Google Search, Shopping, Display, Facebook &amp; Instagram Ads</li>
                        <li><strong>Social Media Marketing:</strong> Reels strategy, creative calendars &amp; paid lead funnels</li>
                        <li><strong>Local SEO:</strong> Google Business Profile (GMB) ranking for Dwarka &amp; Delhi NCR</li>
                        <li><strong>Content &amp; Email Marketing:</strong> SEO blogs, landing copy &amp; retention flows</li>
                        <li><strong>Conversion Tracking:</strong> GA4, Google Tag Manager &amp; Meta Pixel setup</li>
                    </ul>'
    ],
    [
        'cat'   => 'development',
        'label' => 'Web & App Dev',
        'q'     => 'How much does website development cost with Digital Web Trackers?',
        'plain' => 'Website development costs depend on features and scope: Business Websites range from ₹15,000–₹75,000, E-commerce Stores from ₹45,000–₹2,50,000+, and Custom Web Applications from ₹1,50,000+. All websites are responsive, SEO-ready, and come with complimentary maintenance support.',
        'html'  => '<p>Pricing depends on page count, custom modules, and integrations. Typical ranges include:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>Business / Corporate Website:</strong> ₹15,000 – ₹75,000 (responsive &amp; SEO-ready)</li>
                        <li><strong>E-commerce Store:</strong> ₹45,000 – ₹2,50,000+ (catalog, cart &amp; payment gateway)</li>
                        <li><strong>Custom Web Application / Portal:</strong> ₹1,50,000+ (custom PHP/MySQL or React builds)</li>
                        <li><strong>Enterprise Solutions:</strong> Custom scoped quotation</li>
                    </ul>
                    <p class="mb-0">Every website includes mobile responsiveness, clean SEO structure, and post-launch maintenance support. <a href="' . $base . 'contact.php">Request a free tailored quote</a>.</p>'
    ],
    [
        'cat'   => 'marketing',
        'label' => 'Marketing & SEO',
        'q'     => 'How long does it take to see results from SEO services?',
        'plain' => 'SEO builds compounding organic growth: initial technical and on-page improvements show in 1-3 months, noticeable keyword rankings in 3-6 months, and strong authority rankings for competitive terms in 6-12 months.',
        'html'  => '<p>SEO is a sustainable, compounding growth channel. Typical milestones look like:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>Months 1 – 3:</strong> Technical fixes, Core Web Vitals, schema &amp; local GMB traction</li>
                        <li><strong>Months 3 – 6:</strong> Strong ranking jumps for medium-competition &amp; local keywords</li>
                        <li><strong>Months 6 – 12:</strong> Page-1 dominance across high-intent competitive search terms</li>
                    </ul>
                    <p class="mb-0">Most clients experience a <strong>40% – 60% lift in qualified organic traffic</strong> within the first 6 months with clear monthly progress reports.</p>'
    ],
    [
        'cat'   => 'development',
        'label' => 'Web & App Dev',
        'q'     => 'Do you provide mobile app development services in Delhi NCR?',
        'plain' => 'Yes, we build native Android (Kotlin/Java), iOS (Swift), and cross-platform (Flutter, React Native) mobile apps complete with UI/UX design, backend APIs, payment gateways, and Play Store/App Store deployment.',
        'html'  => '<p>Yes! Our in-house engineering team builds scalable mobile apps for startups and enterprises:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>Cross-Platform Apps:</strong> Flutter &amp; React Native for faster iOS + Android launch</li>
                        <li><strong>Native Apps:</strong> Android (Kotlin/Java) and iOS (Swift)</li>
                        <li><strong>Full Lifecycle:</strong> Wireframing, UI/UX design, REST APIs, QA testing &amp; Store publishing</li>
                        <li><strong>Ongoing Upgrades:</strong> OS compatibility updates &amp; feature iterations</li>
                    </ul>'
    ],
    [
        'cat'   => 'development',
        'label' => 'Web & App Dev',
        'q'     => 'What makes your CRM solutions different from others in Delhi NCR?',
        'plain' => 'We build custom CRM workflows tailored to your exact sales pipeline as well as Salesforce and Zoho CRM implementations, complete with WhatsApp/website lead integration, data migration, and team training.',
        'html'  => '<p>Rather than forcing your sales team into rigid software, we align the CRM to your workflow:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>Custom PHP / Cloud CRM:</strong> Built specifically for your lead &amp; billing pipeline</li>
                        <li><strong>Salesforce &amp; Zoho Customization:</strong> Certified setup, automation &amp; API webhooks</li>
                        <li><strong>Seamless Integrations:</strong> Website forms, WhatsApp, email &amp; accounting sync</li>
                        <li><strong>Team Onboarding:</strong> Staff training, data migration &amp; ongoing tech support</li>
                    </ul>'
    ],
    [
        'cat'   => 'support',
        'label' => 'Process & Support',
        'q'     => 'Do you offer IT consulting services for small businesses in Dwarka?',
        'plain' => 'Yes, we help startups and SMEs in Dwarka and Delhi NCR with affordable IT strategy, right tech-stack selection, hosting/cloud setup, website speed & security hardening, and digital transformation.',
        'html'  => '<p>Absolutely! We actively partner with growing startups and SMEs across Dwarka and Delhi NCR:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>Practical IT Roadmaps:</strong> Avoid overspending on tools you do not need</li>
                        <li><strong>Hosting &amp; Cloud Migration:</strong> Fast, secure Hostinger / AWS / VPS deployments</li>
                        <li><strong>Security &amp; Backups:</strong> SSL hardening, malware cleanup &amp; automated backups</li>
                        <li><strong>Scalable Architecture:</strong> Start lean and expand modules as revenue grows</li>
                    </ul>'
    ],
    [
        'cat'   => 'development',
        'label' => 'Web & App Dev',
        'q'     => 'What is your typical project timeline for web development?',
        'plain' => 'Basic business websites take 10-20 working days, dynamic e-commerce stores take 25-45 working days, custom web applications take 45-90+ working days, and mobile apps take 45-90 working days.',
        'html'  => '<p>We work in agile milestones with live staging previews so you track every stage:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>Business Website (5 – 10 pages):</strong> 10 – 20 working days</li>
                        <li><strong>E-commerce Store:</strong> 25 – 45 working days</li>
                        <li><strong>Custom Web Application / CRM:</strong> 45 – 90+ working days</li>
                        <li><strong>Mobile App (Android / iOS):</strong> 45 – 90 working days</li>
                    </ul>'
    ],
    [
        'cat'   => 'support',
        'label' => 'Process & Support',
        'q'     => 'Do you provide ongoing support after project completion?',
        'plain' => 'Yes, all web development projects include complimentary post-launch maintenance warranty, plus optional monthly/quarterly AMC support packages, security patches, backups, and direct Dwarka team support.',
        'html'  => '<p>Yes — our partnership continues well beyond launch day:</p>
                    <ul class="dwt-faq-bullets">
                        <li><strong>Complimentary Maintenance Warranty:</strong> Free bug fixes &amp; stability care post-launch</li>
                        <li><strong>Flexible AMC Plans:</strong> Monthly or quarterly content updates &amp; backups</li>
                        <li><strong>Security &amp; Speed Checks:</strong> Regular patches, SSL monitoring &amp; uptime tracking</li>
                        <li><strong>Direct Local Access:</strong> Fast phone &amp; WhatsApp response from our Dwarka office</li>
                    </ul>'
    ],
    [
        'cat'   => 'support',
        'label' => 'Process & Support',
        'q'     => 'How can I get started with Digital Web Trackers?',
        'plain' => 'Call us at ' . $display_phone . ', message us on WhatsApp, or fill out our contact form to book a free 30-minute consultation and receive a custom proposal with timelines and pricing.',
        'html'  => '<p>Getting started takes just 4 simple steps:</p>
                    <ol class="dwt-faq-steps">
                        <li><strong>Reach Out:</strong> Call <a href="tel:+91' . htmlspecialchars($phone_10, ENT_QUOTES, 'UTF-8') . '"><strong>' . htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') . '</strong></a> or submit our <a href="' . $base . 'contact.php">contact form</a></li>
                        <li><strong>Free 30-Min Consultation:</strong> We review your goals, audience &amp; competitors</li>
                        <li><strong>Custom Proposal:</strong> Receive clear scope, milestones &amp; transparent INR pricing</li>
                        <li><strong>Project Kickoff:</strong> Dedicated WhatsApp group &amp; immediate sprint start</li>
                    </ol>'
    ],
    [
        'cat'   => 'marketing',
        'label' => 'Marketing & SEO',
        'q'     => 'What industries do you serve in Delhi NCR and across India?',
        'plain' => 'We serve B2B & Export businesses, Real Estate, Healthcare, Education, Retail & E-commerce, Manufacturing, Logistics, Hospitality, Finance, Pet Care, and Startups across Delhi NCR and India.',
        'html'  => '<p>Over 12+ years, we have delivered custom digital solutions across diverse Indian industries:</p>
                    <ul class="dwt-faq-bullets dwt-two-col">
                        <li>B2B Manufacturing &amp; Exports</li>
                        <li>Real Estate &amp; Infrastructure</li>
                        <li>Healthcare &amp; Clinics</li>
                        <li>Education &amp; EdTech</li>
                        <li>Retail, Fashion &amp; E-commerce</li>
                        <li>Hospitality &amp; Restaurants</li>
                        <li>Finance &amp; Professional Services</li>
                        <li>Startups &amp; Growing SMEs</li>
                    </ul>'
    ]
];

// Dynamic Testimonials from DB (auto-skips legacy dummy garden pipe entries)
$faq_testimonials = [];
if ($db instanceof mysqli) {
    $t_res = @$db->query("SELECT client_name, client_title, client_company, client_photo, testimonial_text, rating FROM testimonials ORDER BY featured DESC, display_order ASC, id DESC LIMIT 8");
    if ($t_res && $t_res->num_rows > 0) {
        while ($row = $t_res->fetch_assoc()) {
            if (stripos($row['testimonial_text'], 'garden pipe') === false) {
                $faq_testimonials[] = $row;
            }
        }
    }
}
if (empty($faq_testimonials)) {
    $faq_testimonials = [
        ['client_name' => 'Rohit Dubey', 'client_title' => 'Business Owner', 'client_company' => 'Delhi NCR', 'client_photo' => 'assets/img/avatar/user-1.jpg', 'testimonial_text' => 'Overall experience smooth raha. Web development, SEO aur marketing sab ek hi jagah mil gaya. Definitely value for money.', 'rating' => 5],
        ['client_name' => 'Shalini Jangra', 'client_title' => 'Founder', 'client_company' => 'New Delhi', 'client_photo' => 'assets/img/avatar/user-2.jpg', 'testimonial_text' => 'Kaafi supportive team hai. Har stage pe update dete rahe — from planning to final delivery. Trustworthy service.', 'rating' => 5],
        ['client_name' => 'Harshit Verma', 'client_title' => 'Director', 'client_company' => 'Dwarka, Delhi', 'client_photo' => 'assets/img/avatar/user-3.jpg', 'testimonial_text' => 'Web design modern, fast aur mobile friendly hai. Exactly wahi deliver kiya jo discuss hua tha. Very satisfied.', 'rating' => 5],
        ['client_name' => 'Komal Verma', 'client_title' => 'Marketing Head', 'client_company' => 'Delhi NCR', 'client_photo' => 'assets/img/avatar/user-4.jpg', 'testimonial_text' => 'They understand business needs properly. Marketing strategy simple but effective thi. Totally satisfied with the service.', 'rating' => 5],
        ['client_name' => 'Aadhavan', 'client_title' => 'Entrepreneur', 'client_company' => 'India', 'client_photo' => 'assets/img/avatar/user-5.jpg', 'testimonial_text' => 'Their digital marketing strategies helped us increase leads and online visibility. A highly skilled and dedicated team.', 'rating' => 5]
    ];
}

// Build FAQPage JSON-LD Schema for Rich Google Snippets
$faq_schema_entities = [];
foreach ($dwt_faqs as $f) {
    $faq_schema_entities[] = [
        '@type' => 'Question',
        'name'  => $f['q'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text'  => $f['plain']
        ]
    ];
}
$faq_schema_json = json_encode([
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => $faq_schema_entities
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>FAQ | Digital Web Trackers - Digital Marketing &amp; Web Development Delhi NCR</title>
    <meta name="description" content="Find clear answers on website development pricing, SEO timelines, mobile app development, CRM solutions, and post-launch support at Digital Web Trackers, Dwarka, New Delhi.">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'faq.php', ENT_QUOTES, 'UTF-8') ?>">

    <script type="application/ld+json"><?= $faq_schema_json ?></script>

    <?php include 'links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN FAQ PAGE (SCOPED)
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
            line-height: 1.22;
        }

        .dwt-sec { padding: 84px 0; position: relative; }
        .dwt-sec-soft { background: var(--dwt-light-bg); }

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
        .dwt-eyebrow-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--dwt-accent);
            box-shadow: 0 0 10px var(--dwt-accent);
        }
        .dwt-heading {
            font-size: clamp(1.9rem, 3.4vw, 2.8rem);
            font-weight: 800;
            margin-bottom: 14px;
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
        }
        .dwt-btn-glass:hover { background: rgba(255, 255, 255, 0.16); transform: translateY(-2px); }

        /* Hero with Instant Search */
        .dwt-page-hero {
            background: radial-gradient(circle at 18% 22%, rgba(99, 56, 246, 0.34), transparent 44%),
                        radial-gradient(circle at 84% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 90px 0 88px;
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

        .dwt-search-wrap {
            max-width: 600px;
            margin: 28px auto 0;
            position: relative;
        }
        .dwt-search-input {
            width: 100%;
            height: 58px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.09);
            backdrop-filter: blur(12px);
            padding: 0 20px 0 52px;
            color: #FFFFFF;
            font-size: 15px;
            outline: none;
            transition: var(--dwt-ease);
        }
        .dwt-search-input::placeholder { color: #94A3B8; }
        .dwt-search-input:focus {
            background: rgba(255, 255, 255, 0.14);
            border-color: #8B5CF6;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.25);
        }
        .dwt-search-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #A5B4FC;
            font-size: 17px;
        }

        /* Filter Pills */
        .dwt-filter-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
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
            box-shadow: 0 8px 20px rgba(99, 56, 246, 0.25);
        }

        /* FAQ Accordion Items */
        .dwt-faq-list {
            max-width: 960px;
            margin: 0 auto;
            display: grid;
            gap: 14px;
        }
        .dwt-faq-item {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 18px;
            box-shadow: var(--dwt-shadow-sm);
            overflow: hidden;
            transition: var(--dwt-ease);
        }
        .dwt-faq-item.open {
            border-color: rgba(99, 56, 246, 0.4);
            box-shadow: 0 18px 44px rgba(99, 56, 246, 0.1);
        }
        .dwt-faq-trigger {
            width: 100%;
            background: transparent;
            border: none;
            padding: 22px 24px;
            text-align: left;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            cursor: pointer;
        }
        .dwt-faq-q-wrap {
            display: flex;
            align-items: center;
            gap: 14px;
            flex: 1;
        }
        .dwt-faq-num {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #EEF2FF;
            color: var(--dwt-primary);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 12.5px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .dwt-faq-item.open .dwt-faq-num {
            background: var(--dwt-gradient);
            color: #FFFFFF;
        }
        .dwt-faq-q {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--dwt-text);
            line-height: 1.4;
        }
        .dwt-faq-cat {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--dwt-primary);
            background: #F5F3FF;
            padding: 4px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .dwt-faq-chevron {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--dwt-light-bg);
            color: var(--dwt-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: transform 0.3s ease, background 0.3s ease, color 0.3s ease;
        }
        .dwt-faq-item.open .dwt-faq-chevron {
            transform: rotate(180deg);
            background: var(--dwt-primary);
            color: #FFFFFF;
        }
        .dwt-faq-body {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.42s ease;
        }
        .dwt-faq-item.open .dwt-faq-body {
            max-height: 680px;
        }
        .dwt-faq-inner {
            padding: 0 26px 24px 72px;
            font-size: 0.95rem;
            color: var(--dwt-muted);
            line-height: 1.75;
        }
        .dwt-faq-inner a { color: var(--dwt-primary); font-weight: 600; text-decoration: none; }
        .dwt-faq-bullets {
            list-style: none;
            padding: 0;
            margin: 12px 0 12px;
            display: grid;
            gap: 8px;
        }
        .dwt-faq-bullets.dwt-two-col { grid-template-columns: repeat(2, 1fr); }
        .dwt-faq-bullets li {
            position: relative;
            padding-left: 22px;
            color: var(--dwt-text);
        }
        .dwt-faq-bullets li::before {
            content: "\f058";
            font-family: "Font Awesome 5 Free", "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            left: 0;
            top: 2px;
            color: var(--dwt-primary);
            font-size: 13px;
        }
        .dwt-faq-steps {
            padding-left: 20px;
            margin: 10px 0 0;
            display: grid;
            gap: 8px;
            color: var(--dwt-text);
        }

        /* Help Desk Strip */
        .dwt-help-card {
            max-width: 960px;
            margin: 44px auto 0;
            background: linear-gradient(135deg, #0D1024 0%, #1B154A 100%);
            border-radius: 24px;
            padding: 36px 38px;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            box-shadow: var(--dwt-shadow-lg);
        }

        /* Testimonials Swiper (Overflow Locked) */
        .dwt-faq-tst-swiper {
            overflow: hidden !important;
            position: relative;
            width: 100%;
            padding: 8px 4px 16px;
        }
        .dwt-faq-tst-swiper .swiper-wrapper { display: flex; box-sizing: content-box; }
        .dwt-faq-tst-swiper .swiper-slide { height: auto; box-sizing: border-box; }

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

        @media (max-width: 767px) {
            .dwt-sec { padding: 60px 0; }
            .dwt-faq-cat { display: none; }
            .dwt-faq-trigger { padding: 18px 18px; }
            .dwt-faq-inner { padding: 0 18px 20px 20px; }
            .dwt-faq-bullets.dwt-two-col { grid-template-columns: 1fr; }
            .dwt-help-card { padding: 28px 22px; }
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

            <!-- 1. HERO WITH INSTANT SEARCH -->
            <section class="dwt-page-hero text-center">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill">
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>FAQ</span>
                    </div>
                    <h1 class="text-white mb-3" style="font-size:clamp(2.2rem,4.5vw,3.6rem);font-weight:800;">
                        Frequently Asked <span class="dwt-grad-text">Questions</span>
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:650px;font-size:1.04rem;line-height:1.75;">
                        Clear, honest answers on pricing, project timelines, SEO results, mobile apps, CRM development, and post-launch support.
                    </p>

                    <div class="dwt-search-wrap">
                        <i class="fas fa-search dwt-search-icon"></i>
                        <input type="text" id="dwtFaqSearch" class="dwt-search-input" placeholder="Search a question (e.g. cost, SEO, timeline, CRM, support)...">
                    </div>
                </div>
            </section>

            <!-- 2. INTERACTIVE FAQ ACCORDION -->
            <section class="dwt-sec">
                <div class="container">
                    <div class="dwt-filter-bar">
                        <button type="button" class="dwt-filter-btn active" data-cat="all">All Questions (<?= count($dwt_faqs) ?>)</button>
                        <button type="button" class="dwt-filter-btn" data-cat="marketing">Marketing &amp; SEO</button>
                        <button type="button" class="dwt-filter-btn" data-cat="development">Web, App &amp; CRM</button>
                        <button type="button" class="dwt-filter-btn" data-cat="support">Process &amp; Support</button>
                    </div>

                    <div class="dwt-faq-list" id="dwtFaqList">
                        <?php foreach ($dwt_faqs as $idx => $faq): ?>
                            <div class="dwt-faq-item <?= $idx === 0 ? 'open' : '' ?>" data-cat="<?= htmlspecialchars($faq['cat'], ENT_QUOTES, 'UTF-8') ?>">
                                <button type="button" class="dwt-faq-trigger">
                                    <span class="dwt-faq-q-wrap">
                                        <span class="dwt-faq-num"><?= sprintf('%02d', $idx + 1) ?></span>
                                        <span class="dwt-faq-q"><?= htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                    <span class="dwt-faq-cat"><?= htmlspecialchars($faq['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="dwt-faq-chevron"><i class="fas fa-chevron-down"></i></span>
                                </button>
                                <div class="dwt-faq-body">
                                    <div class="dwt-faq-inner">
                                        <?= $faq['html'] ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="dwtFaqEmpty" class="text-center py-5" style="display:none;">
                        <i class="fas fa-search mb-3" style="font-size:32px;color:#94A3B8;"></i>
                        <h4 class="mb-2">No matching questions found</h4>
                        <p class="text-muted mb-3">Try a different keyword or ask our Delhi NCR team directly on WhatsApp.</p>
                        <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-primary">
                            <i class="fab fa-whatsapp"></i> Ask on WhatsApp
                        </a>
                    </div>

                    <!-- Still Have Questions Banner -->
                    <div class="dwt-help-card">
                        <div>
                            <h3 class="text-white mb-2" style="font-size:1.55rem;font-weight:800;">Still have a specific question?</h3>
                            <p class="mb-0" style="color:#CBD5E1;font-size:0.96rem;">Talk directly with our Dwarka, Delhi NCR specialists — zero sales pressure.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="<?= $base ?>contact.php" class="dwt-btn dwt-btn-primary">
                                Free Consultation <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="<?= htmlspecialchars($wa_link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-glass">
                                <i class="fab fa-whatsapp" style="color:#4ADE80;font-size:17px;"></i> WhatsApp Us
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. DYNAMIC CLIENT TESTIMONIALS -->
            <section class="dwt-sec dwt-sec-soft">
                <div class="container">
                    <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
                        <div>
                            <div class="dwt-eyebrow">
                                <span class="dwt-eyebrow-dot"></span> Client Reviews
                            </div>
                            <h2 class="dwt-heading mb-0">Trusted by <span class="dwt-grad-text">300+ Clients</span></h2>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="dwt-slider-nav dwt-ftst-prev" aria-label="Previous Review"><i class="fas fa-arrow-left"></i></button>
                            <button type="button" class="dwt-slider-nav dwt-ftst-next" aria-label="Next Review"><i class="fas fa-arrow-right"></i></button>
                        </div>
                    </div>

                    <div class="swiper swiper-container dwt-faq-tst-swiper">
                        <div class="swiper-wrapper">
                            <?php foreach ($faq_testimonials as $t):
                                $photo_rel = trim($t['client_photo'] ?? '');
                                $photo_url = '';
                                if ($photo_rel !== '') {
                                    if (strpos($photo_rel, 'http') === 0) {
                                        $photo_url = $photo_rel;
                                    } elseif (file_exists(__DIR__ . '/' . ltrim($photo_rel, '/'))) {
                                        $photo_url = $base . dwt_faq_encode_path($photo_rel);
                                    } elseif (file_exists(__DIR__ . '/admin/assets/img/uploads/' . ltrim($photo_rel, '/'))) {
                                        $photo_url = $base . 'admin/assets/img/uploads/' . dwt_faq_encode_path($photo_rel);
                                    }
                                }
                                $stars = max(1, min(5, (int)($t['rating'] ?? 5)));
                                $sub = trim(($t['client_title'] ?? '') . (!empty($t['client_company']) ? ', ' . $t['client_company'] : ''), ', ');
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
                                                    <?= dwt_faq_initials($t['client_name']) ?>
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

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const items = Array.from(document.querySelectorAll('.dwt-faq-item'));
            const filterBtns = document.querySelectorAll('.dwt-filter-btn');
            const searchInput = document.getElementById('dwtFaqSearch');
            const emptyState = document.getElementById('dwtFaqEmpty');
            let activeCat = 'all';

            // Accordion Toggle
            items.forEach(item => {
                const trigger = item.querySelector('.dwt-faq-trigger');
                trigger.addEventListener('click', () => {
                    const isOpen = item.classList.contains('open');
                    items.forEach(i => i.classList.remove('open'));
                    if (!isOpen) item.classList.add('open');
                });
            });

            // Filter + Live Search
            const applyFilter = () => {
                const q = (searchInput?.value || '').trim().toLowerCase();
                let visible = 0;
                items.forEach(item => {
                    const cat = item.getAttribute('data-cat');
                    const text = item.textContent.toLowerCase();
                    const matchesCat = (activeCat === 'all' || cat === activeCat);
                    const matchesText = (q === '' || text.includes(q));
                    if (matchesCat && matchesText) {
                        item.style.display = '';
                        visible++;
                    } else {
                        item.style.display = 'none';
                    }
                });
                if (emptyState) emptyState.style.display = visible === 0 ? 'block' : 'none';
            };

            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeCat = btn.getAttribute('data-cat');
                    applyFilter();
                });
            });

            searchInput?.addEventListener('input', applyFilter);

            // Testimonials Swiper (overflow locked)
            if (typeof Swiper !== 'undefined') {
                new Swiper('.dwt-faq-tst-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 24,
                    loop: true,
                    observer: true,
                    observeParents: true,
                    roundLengths: true,
                    watchOverflow: true,
                    autoplay: { delay: 4600, disableOnInteraction: false },
                    navigation: {
                        nextEl: '.dwt-ftst-next',
                        prevEl: '.dwt-ftst-prev'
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
