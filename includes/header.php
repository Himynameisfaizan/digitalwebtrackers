<?php
include_once(__DIR__ . "/../conn/config.php");
include_once(__DIR__ . "/../util/function.php");

if (!isset($contact) || !is_array($contact)) {
    $contact = get_contact();
}

$dwt_base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

// Sanitize contact values from DB
$dwt_address   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');
$dwt_email     = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$dwt_phone_raw = preg_replace('/\D+/', '', trim($contact['phone'] ?? '8796155448'));
$dwt_phone_10  = substr($dwt_phone_raw, -10);
$dwt_phone_fmt = '+91 ' . $dwt_phone_10;

$dwt_wp_raw    = preg_replace('/\D+/', '', trim($contact['wp_number'] ?? $dwt_phone_10));
$dwt_wp_10     = substr($dwt_wp_raw, -10);
$dwt_wa_url    = 'https://wa.me/91' . $dwt_wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I would like a free consultation.');

$dwt_fb        = trim($contact['facebook'] ?? 'https://www.facebook.com');
$dwt_ig        = trim($contact['instagram'] ?? 'https://www.instagram.com');
$dwt_tw        = trim($contact['twitter'] ?? 'https://x.com/');
$dwt_li        = trim($contact['linkdin'] ?? 'https://in.linkedin.com/');

$dwt_services  = function_exists('get_product') ? get_product() : [];
if (!is_array($dwt_services)) {
    $dwt_services = [];
}

// Active page detection
$dwt_uri = $_SERVER['REQUEST_URI'] ?? '';
$dwt_is_home      = (basename(parse_url($dwt_uri, PHP_URL_PATH)) === '' || basename(parse_url($dwt_uri, PHP_URL_PATH)) === 'index.php');
$dwt_is_about     = (stripos($dwt_uri, 'about') !== false || stripos($dwt_uri, 'why-choose-us') !== false || stripos($dwt_uri, 'faq') !== false || stripos($dwt_uri, 'career') !== false);
$dwt_is_services  = (stripos($dwt_uri, 'service') !== false);
$dwt_is_portfolio = (stripos($dwt_uri, 'portfolio') !== false);
$dwt_is_contact   = (stripos($dwt_uri, 'contact') !== false);
?>

<style>
    /* =========================================================
       DIGITAL WEB TRACKERS — MODERN HEADER & MOBILE DRAWER
       ========================================================= */
    :root {
        --dwt-h-primary: #6338F6;
        --dwt-h-secondary: #8B5CF6;
        --dwt-h-accent: #06B6D4;
        --dwt-h-dark: #090B16;
        --dwt-h-dark-2: #11152B;
        --dwt-h-grad: linear-gradient(135deg, #6338F6 0%, #8B5CF6 55%, #06B6D4 100%);
        --dwt-h-border: rgba(255, 255, 255, 0.1);
        --dwt-h-ease: all 0.3s cubic-bezier(0.22, 1, 0.36, 1);
    }

    /* Top Utility Bar */
    .dwt-topbar {
        background: #060812;
        border-bottom: 1px solid rgba(255, 255, 255, 0.07);
        padding: 9px 0;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        font-size: 13px;
        color: #CBD5E1;
        position: relative;
        z-index: 9992;
    }

    .dwt-topbar-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .dwt-topbar-list {
        display: flex;
        align-items: center;
        gap: 22px;
        list-style: none;
        margin: 0;
        padding: 0;
        flex-wrap: wrap;
    }

    .dwt-topbar-list li {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        color: #CBD5E1;
    }

    .dwt-topbar-list li i {
        color: #A78BFA;
        font-size: 12.5px;
    }

    .dwt-topbar-list a {
        color: #E2E8F0 !important;
        text-decoration: none !important;
        transition: color 0.2s ease;
    }

    .dwt-topbar-list a:hover {
        color: #38BDF8 !important;
    }

    .dwt-pay-pill {
        background: rgba(99, 56, 246, 0.2);
        border: 1px solid rgba(139, 92, 246, 0.4);
        padding: 3px 11px;
        border-radius: 999px;
        font-weight: 600;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .dwt-pay-pill:hover {
        background: var(--dwt-h-primary);
        color: #FFFFFF !important;
    }

    .dwt-top-socials {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .dwt-top-socials a {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.06);
        color: #CBD5E1 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        text-decoration: none !important;
        transition: var(--dwt-h-ease);
    }

    .dwt-top-socials a:hover {
        background: var(--dwt-h-grad);
        color: #FFFFFF !important;
        transform: translateY(-2px);
    }

    /* Main Sticky Navigation Header */
    .dwt-header {
        position: sticky;
        top: 0;
        z-index: 9990;
        background: rgba(9, 11, 22, 0.92);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-bottom: 1px solid var(--dwt-h-border);
        transition: var(--dwt-h-ease);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    .dwt-header.is-scrolled {
        background: rgba(9, 11, 22, 0.97);
        box-shadow: 0 14px 40px rgba(0, 0, 0, 0.38);
        border-bottom-color: rgba(139, 92, 246, 0.25);
    }

    .dwt-nav-wrap {
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 82px;
        gap: 20px;
        transition: height 0.3s ease;
    }

    .dwt-header.is-scrolled .dwt-nav-wrap {
        height: 72px;
    }

    .dwt-brand {
        display: inline-flex;
        align-items: center;
        flex-shrink: 0;
        text-decoration: none !important;
    }

    .dwt-brand img {
        max-height: 52px;
        width: auto;
        display: block;
        transition: transform 0.3s ease;
    }

    .dwt-brand:hover img {
        transform: scale(1.03);
    }

    /* Desktop Menu */
    .dwt-nav-menu {
        display: flex;
        align-items: center;
        list-style: none;
        margin: 0;
        padding: 0;
        gap: 6px;
    }

    .dwt-nav-item {
        position: relative;
    }

    .dwt-nav-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 16px;
        border-radius: 10px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 14.5px;
        font-weight: 600;
        color: #E2E8F0 !important;
        text-decoration: none !important;
        transition: var(--dwt-h-ease);
    }

    .dwt-nav-link i.dwt-caret {
        font-size: 10px;
        opacity: 0.7;
        transition: transform 0.25s ease;
    }

    .dwt-nav-item:hover > .dwt-nav-link,
    .dwt-nav-link.active {
        color: #FFFFFF !important;
        background: rgba(99, 56, 246, 0.16);
    }

    .dwt-nav-item:hover > .dwt-nav-link i.dwt-caret {
        transform: rotate(180deg);
        color: #A78BFA;
    }

    /* Dropdown & Mega Menu */
    .dwt-dropdown {
        position: absolute;
        top: calc(100% + 12px);
        left: 0;
        min-width: 245px;
        background: #0F1328;
        border: 1px solid rgba(139, 92, 246, 0.25);
        border-radius: 16px;
        padding: 10px;
        list-style: none;
        margin: 0;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.5);
        opacity: 0;
        visibility: hidden;
        transform: translateY(10px);
        transition: var(--dwt-h-ease);
        z-index: 9995;
    }

    .dwt-dropdown::before {
        content: "";
        position: absolute;
        top: -14px;
        left: 0;
        right: 0;
        height: 14px;
    }

    .dwt-nav-item:hover > .dwt-dropdown {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .dwt-dropdown-mega {
        min-width: 540px;
        left: 50%;
        transform: translate(-50%, 10px);
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 4px;
        padding: 14px;
        max-height: 72vh;
        overflow-y: auto;
    }

    .dwt-nav-item:hover > .dwt-dropdown-mega {
        transform: translate(-50%, 0);
    }

    .dwt-dropdown li {
        position: relative;
    }

    .dwt-dropdown a {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 500;
        color: #CBD5E1 !important;
        text-decoration: none !important;
        transition: var(--dwt-h-ease);
    }

    .dwt-dropdown a:hover {
        background: rgba(99, 56, 246, 0.2);
        color: #FFFFFF !important;
        padding-left: 18px;
    }

    .dwt-dropdown-mega a::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--dwt-h-accent);
        flex-shrink: 0;
        opacity: 0.7;
    }

    .dwt-dropdown-mega a {
        justify-content: flex-start;
    }

    /* Nested Sub-Dropdown (Career) */
    .dwt-sub-dropdown {
        position: absolute;
        top: 0;
        left: calc(100% + 8px);
        min-width: 200px;
        background: #0F1328;
        border: 1px solid rgba(139, 92, 246, 0.25);
        border-radius: 14px;
        padding: 8px;
        list-style: none;
        margin: 0;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
        opacity: 0;
        visibility: hidden;
        transform: translateX(8px);
        transition: var(--dwt-h-ease);
    }

    .dwt-dropdown li:hover > .dwt-sub-dropdown {
        opacity: 1;
        visibility: visible;
        transform: translateX(0);
    }

    /* Header Right Actions */
    .dwt-header-right {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-shrink: 0;
    }

    .dwt-header-call {
        display: inline-flex;
        align-items: center;
        gap: 11px;
        text-decoration: none !important;
        color: #FFFFFF !important;
    }

    .dwt-call-badge {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(99, 56, 246, 0.2);
        border: 1px solid rgba(139, 92, 246, 0.4);
        color: #C4B5FD;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        transition: var(--dwt-h-ease);
    }

    .dwt-header-call:hover .dwt-call-badge {
        background: var(--dwt-h-grad);
        color: #FFFFFF;
        transform: rotate(-8deg);
    }

    .dwt-call-text small {
        display: block;
        font-size: 11px;
        color: #94A3B8;
        line-height: 1.2;
    }

    .dwt-call-text strong {
        display: block;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 14px;
        font-weight: 700;
        color: #FFFFFF;
        white-space: nowrap;
    }

    .dwt-cta-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 22px;
        border-radius: 12px;
        background: var(--dwt-h-grad);
        color: #FFFFFF !important;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        text-decoration: none !important;
        box-shadow: 0 10px 26px rgba(99, 56, 246, 0.36);
        transition: var(--dwt-h-ease);
        white-space: nowrap;
    }

    .dwt-cta-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 34px rgba(99, 56, 246, 0.55);
    }

    /* Mobile Menu Trigger */
    .dwt-burger-btn {
        display: none;
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        color: #FFFFFF;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        cursor: pointer;
        transition: var(--dwt-h-ease);
    }

    .dwt-burger-btn:hover {
        background: var(--dwt-h-primary);
        border-color: var(--dwt-h-primary);
    }

    /* Mobile Glass Drawer */
    .dwt-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(5, 7, 15, 0.72);
        backdrop-filter: blur(6px);
        z-index: 99990;
        opacity: 0;
        visibility: hidden;
        transition: var(--dwt-h-ease);
    }

    .dwt-drawer-backdrop.open {
        opacity: 1;
        visibility: visible;
    }

    .dwt-drawer {
        position: fixed;
        top: 0;
        right: 0;
        width: min(360px, 88vw);
        height: 100vh;
        background: #0B0E1E;
        border-left: 1px solid rgba(139, 92, 246, 0.25);
        z-index: 99995;
        transform: translateX(100%);
        transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        display: flex;
        flex-direction: column;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    .dwt-drawer.open {
        transform: translateX(0);
    }

    .dwt-drawer-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 22px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .dwt-drawer-head img {
        max-height: 40px;
        width: auto;
    }

    .dwt-drawer-close {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #FFFFFF;
        font-size: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .dwt-drawer-body {
        flex: 1;
        overflow-y: auto;
        padding: 18px 20px 28px;
    }

    .dwt-m-nav {
        list-style: none;
        margin: 0 0 24px;
        padding: 0;
    }

    .dwt-m-nav > li {
        border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    }

    .dwt-m-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .dwt-m-link {
        flex: 1;
        display: block;
        padding: 14px 4px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 15.5px;
        font-weight: 600;
        color: #F1F5F9 !important;
        text-decoration: none !important;
    }

    .dwt-m-toggle {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.06);
        border: none;
        color: #C4B5FD;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.25s ease;
    }

    .dwt-m-item.open > .dwt-m-row .dwt-m-toggle {
        transform: rotate(180deg);
        background: rgba(99, 56, 246, 0.28);
        color: #FFFFFF;
    }

    .dwt-m-sub {
        list-style: none;
        margin: 0;
        padding: 0 0 12px 14px;
        display: none;
    }

    .dwt-m-item.open > .dwt-m-sub {
        display: block;
    }

    .dwt-m-sub a {
        display: block;
        padding: 8px 10px;
        border-radius: 8px;
        font-size: 13.5px;
        color: #94A3B8 !important;
        text-decoration: none !important;
    }

    .dwt-m-sub a:hover {
        color: #FFFFFF !important;
        background: rgba(99, 56, 246, 0.16);
    }

    .dwt-drawer-contact {
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.09);
        border-radius: 16px;
        padding: 16px;
        margin-bottom: 18px;
        font-size: 13px;
        color: #CBD5E1;
        display: grid;
        gap: 10px;
    }

    .dwt-drawer-contact a {
        color: #E2E8F0 !important;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .dwt-drawer-contact i {
        color: #A78BFA;
        width: 16px;
        text-align: center;
    }

    /* Responsive Rules */
    @media (max-width: 1199px) {
        .dwt-header-call {
            display: none;
        }
        .dwt-nav-link {
            padding: 10px 12px;
            font-size: 14px;
        }
    }

    @media (max-width: 991px) {
        .dwt-topbar {
            display: none;
        }
        .dwt-desktop-nav,
        .dwt-cta-btn.dwt-desktop-only {
            display: none !important;
        }
        .dwt-burger-btn {
            display: inline-flex;
        }
        .dwt-nav-wrap {
            height: 70px;
        }
        .dwt-brand img {
            max-height: 44px;
        }
    }
</style>

<!-- Top Info Bar -->
<div class="dwt-topbar">
    <div class="container">
        <div class="dwt-topbar-inner">
            <ul class="dwt-topbar-list">
                <li>
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?= htmlspecialchars($dwt_address, ENT_QUOTES, 'UTF-8') ?></span>
                </li>
                <li>
                    <i class="fas fa-envelope"></i>
                    <a href="mailto:<?= htmlspecialchars($dwt_email, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($dwt_email, ENT_QUOTES, 'UTF-8') ?></a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= $dwt_base ?>payment/" class="dwt-pay-pill text-white text-decoration-none">
                    <i class="fas fa-landmark"></i> Pay Online
                </a>
                <div class="dwt-top-socials">
                    <a href="<?= htmlspecialchars($dwt_fb, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="<?= htmlspecialchars($dwt_ig, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="<?= htmlspecialchars($dwt_tw, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="<?= htmlspecialchars($dwt_li, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Sticky Navigation Header -->
<header id="dwtHeader" class="dwt-header">
    <div class="container">
        <div class="dwt-nav-wrap">
            <!-- Brand Logo -->
            <a href="<?= $dwt_base ?>" class="dwt-brand">
                <img src="<?= $dwt_base ?>assets/img/logo/dwt-logo1.png" alt="Digital Web Trackers">
            </a>

            <!-- Desktop Navigation -->
            <nav class="dwt-desktop-nav" aria-label="Main Navigation">
                <ul class="dwt-nav-menu">
                    <li class="dwt-nav-item">
                        <a href="<?= $dwt_base ?>" class="dwt-nav-link <?= $dwt_is_home ? 'active' : '' ?>">Home</a>
                    </li>

                    <li class="dwt-nav-item">
                        <a href="<?= $dwt_base ?>about/" class="dwt-nav-link <?= $dwt_is_about ? 'active' : '' ?>">
                            About <i class="fas fa-chevron-down dwt-caret"></i>
                        </a>
                        <ul class="dwt-dropdown">
                            <li><a href="<?= $dwt_base ?>about/">About Company</a></li>
                            <li><a href="<?= $dwt_base ?>why-choose-us.php">Why Choose Us</a></li>
                            <li><a href="<?= $dwt_base ?>faq.php">FAQ</a></li>
                            <li>
                                <a href="<?= $dwt_base ?>career.php">
                                    Career <i class="fas fa-chevron-right" style="font-size:10px;"></i>
                                </a>
                                <ul class="dwt-sub-dropdown">
                                    <li><a href="<?= $dwt_base ?>career-single.php">Career Details</a></li>
                                    <li><a href="<?= $dwt_base ?>job-apply.php">Job Apply</a></li>
                                </ul>
                            </li>
                            <li><a href="<?= $dwt_base ?>payment/">Pay Online</a></li>
                            <li><a href="<?= $dwt_base ?>term-and-condition.php">Terms &amp; Conditions</a></li>
                            <li><a href="<?= $dwt_base ?>privacy-policy.php">Privacy Policy</a></li>
                        </ul>
                    </li>

                    <li class="dwt-nav-item">
                        <a href="<?= $dwt_base ?>our-services.php" class="dwt-nav-link <?= $dwt_is_services ? 'active' : '' ?>">
                            Services <i class="fas fa-chevron-down dwt-caret"></i>
                        </a>
                        <ul class="dwt-dropdown dwt-dropdown-mega">
                            <?php foreach ($dwt_services as $serv): ?>
                                <li>
                                    <a href="<?= $dwt_base ?>service-details/<?= htmlspecialchars($serv['slug_url'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($serv['pro_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>

                    <li class="dwt-nav-item">
                        <a href="<?= $dwt_base ?>portfolio/" class="dwt-nav-link <?= $dwt_is_portfolio ? 'active' : '' ?>">Portfolio</a>
                    </li>

                    <li class="dwt-nav-item">
                        <a href="<?= $dwt_base ?>contact.php" class="dwt-nav-link <?= $dwt_is_contact ? 'active' : '' ?>">Contact</a>
                    </li>
                </ul>
            </nav>

            <!-- Right CTA & Mobile Trigger -->
            <div class="dwt-header-right">
                <a href="tel:+91<?= htmlspecialchars($dwt_phone_10, ENT_QUOTES, 'UTF-8') ?>" class="dwt-header-call">
                    <span class="dwt-call-badge"><i class="fas fa-phone-alt"></i></span>
                    <span class="dwt-call-text">
                        <small>Call Anytime</small>
                        <strong><?= htmlspecialchars($dwt_phone_fmt, ENT_QUOTES, 'UTF-8') ?></strong>
                    </span>
                </a>

                <a href="<?= $dwt_base ?>contact.php" class="dwt-cta-btn dwt-desktop-only">
                    Consulting Now <i class="fas fa-arrow-right"></i>
                </a>

                <button type="button" class="dwt-burger-btn" id="dwtOpenDrawer" aria-label="Open Navigation Menu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </div>
</header>

<!-- Mobile Slide-Over Drawer -->
<div class="dwt-drawer-backdrop" id="dwtDrawerBackdrop"></div>
<aside class="dwt-drawer" id="dwtMobileDrawer" aria-label="Mobile Navigation">
    <div class="dwt-drawer-head">
        <a href="<?= $dwt_base ?>">
            <img src="<?= $dwt_base ?>assets/img/logo/dwt-white-logo.png" alt="Digital Web Trackers">
        </a>
        <button type="button" class="dwt-drawer-close" id="dwtCloseDrawer" aria-label="Close Menu">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="dwt-drawer-body">
        <ul class="dwt-m-nav">
            <li>
                <div class="dwt-m-row">
                    <a href="<?= $dwt_base ?>" class="dwt-m-link">Home</a>
                </div>
            </li>

            <li class="dwt-m-item">
                <div class="dwt-m-row">
                    <a href="<?= $dwt_base ?>about/" class="dwt-m-link">About</a>
                    <button type="button" class="dwt-m-toggle" aria-label="Toggle About Menu"><i class="fas fa-chevron-down"></i></button>
                </div>
                <ul class="dwt-m-sub">
                    <li><a href="<?= $dwt_base ?>about/">About Company</a></li>
                    <li><a href="<?= $dwt_base ?>why-choose-us.php">Why Choose Us</a></li>
                    <li><a href="<?= $dwt_base ?>faq.php">FAQ</a></li>
                    <li><a href="<?= $dwt_base ?>career.php">Career</a></li>
                    <li><a href="<?= $dwt_base ?>job-apply.php">Job Apply</a></li>
                    <li><a href="<?= $dwt_base ?>payment/">Pay Online</a></li>
                    <li><a href="<?= $dwt_base ?>term-and-condition.php">Terms &amp; Conditions</a></li>
                    <li><a href="<?= $dwt_base ?>privacy-policy.php">Privacy Policy</a></li>
                </ul>
            </li>

            <li class="dwt-m-item">
                <div class="dwt-m-row">
                    <a href="<?= $dwt_base ?>our-services.php" class="dwt-m-link">Services</a>
                    <button type="button" class="dwt-m-toggle" aria-label="Toggle Services Menu"><i class="fas fa-chevron-down"></i></button>
                </div>
                <ul class="dwt-m-sub">
                    <li><a href="<?= $dwt_base ?>our-services.php"><strong>All Services</strong></a></li>
                    <?php foreach ($dwt_services as $serv): ?>
                        <li>
                            <a href="<?= $dwt_base ?>service-details/<?= htmlspecialchars($serv['slug_url'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($serv['pro_name'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </li>

            <li>
                <div class="dwt-m-row">
                    <a href="<?= $dwt_base ?>portfolio/" class="dwt-m-link">Portfolio</a>
                </div>
            </li>

            <li>
                <div class="dwt-m-row">
                    <a href="<?= $dwt_base ?>contact.php" class="dwt-m-link">Contact</a>
                </div>
            </li>
        </ul>

        <div class="dwt-drawer-contact">
            <div><i class="fas fa-map-marker-alt me-2"></i><?= htmlspecialchars($dwt_address, ENT_QUOTES, 'UTF-8') ?></div>
            <a href="tel:+91<?= htmlspecialchars($dwt_phone_10, ENT_QUOTES, 'UTF-8') ?>">
                <i class="fas fa-phone-alt"></i> <?= htmlspecialchars($dwt_phone_fmt, ENT_QUOTES, 'UTF-8') ?>
            </a>
            <a href="mailto:<?= htmlspecialchars($dwt_email, ENT_QUOTES, 'UTF-8') ?>">
                <i class="fas fa-envelope"></i> <?= htmlspecialchars($dwt_email, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>

        <div class="d-grid gap-2">
            <a href="<?= $dwt_base ?>contact.php" class="dwt-cta-btn justify-content-center">
                Consulting Now <i class="fas fa-arrow-right"></i>
            </a>
            <a href="<?= htmlspecialchars($dwt_wa_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
               class="dwt-cta-btn justify-content-center" style="background:linear-gradient(135deg,#16A34A,#22C55E);box-shadow:0 10px 24px rgba(34,197,94,0.3);">
                <i class="fab fa-whatsapp" style="font-size:16px;"></i> WhatsApp Us
            </a>
        </div>
    </div>
</aside>

<script>
    (function () {
        const header = document.getElementById('dwtHeader');
        const openBtn = document.getElementById('dwtOpenDrawer');
        const closeBtn = document.getElementById('dwtCloseDrawer');
        const drawer = document.getElementById('dwtMobileDrawer');
        const backdrop = document.getElementById('dwtDrawerBackdrop');

        // Sticky scroll shadow
        const onScroll = () => {
            if (!header) return;
            header.classList.toggle('is-scrolled', window.scrollY > 36);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        // Mobile Drawer Controls
        const openDrawer = () => {
            drawer?.classList.add('open');
            backdrop?.classList.add('open');
            document.body.style.overflow = 'hidden';
        };
        const closeDrawer = () => {
            drawer?.classList.remove('open');
            backdrop?.classList.remove('open');
            document.body.style.overflow = '';
        };

        openBtn?.addEventListener('click', openDrawer);
        closeBtn?.addEventListener('click', closeDrawer);
        backdrop?.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeDrawer();
        });

        // Mobile Accordion Submenus
        document.querySelectorAll('.dwt-m-toggle').forEach(btn => {
            btn.addEventListener('click', () => {
                const parent = btn.closest('.dwt-m-item');
                if (parent) parent.classList.toggle('open');
            });
        });
    })();
</script>
