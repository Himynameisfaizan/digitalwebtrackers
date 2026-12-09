<?php
include_once(__DIR__ . "/../conn/config.php");
include_once(__DIR__ . "/../util/function.php");

if (!isset($contact) || !is_array($contact)) {
    $contact = get_contact();
}

$dwt_base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

$dwt_address   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');
$dwt_email     = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$dwt_phone_raw = preg_replace('/\D+/', '', trim($contact['phone'] ?? '8796155448'));
$dwt_phone_10  = substr($dwt_phone_raw, -10);
$dwt_phone_fmt = '+91 ' . $dwt_phone_10;

$dwt_wp_raw    = preg_replace('/\D+/', '', trim($contact['wp_number'] ?? $dwt_phone_10));
$dwt_wp_10     = substr($dwt_wp_raw, -10);
$dwt_wa_url    = 'https://wa.me/91' . $dwt_wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I would like to discuss a project.');

$dwt_fb        = trim($contact['facebook'] ?? 'https://www.facebook.com');
$dwt_ig        = trim($contact['instagram'] ?? 'https://www.instagram.com');
$dwt_tw        = trim($contact['twitter'] ?? 'https://x.com/');
$dwt_li        = trim($contact['linkdin'] ?? 'https://in.linkedin.com/');

$dwt_footer_services = function_exists('get_product') ? get_product() : [];
if (!is_array($dwt_footer_services)) {
    $dwt_footer_services = [];
}
?>

<style>
    /* =========================================================
       DIGITAL WEB TRACKERS — MODERN FOOTER & FLOATING CTAS
       ========================================================= */
    .dwt-footer {
        background: radial-gradient(circle at 12% 15%, rgba(99, 56, 246, 0.2), transparent 38%),
                    radial-gradient(circle at 88% 82%, rgba(6, 182, 212, 0.14), transparent 36%),
                    #070914;
        color: #CBD5E1;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        position: relative;
        overflow: hidden;
        border-top: 1px solid rgba(139, 92, 246, 0.22);
    }

    .dwt-footer-top {
        padding: 76px 0 54px;
        position: relative;
        z-index: 2;
    }

    .dwt-footer-logo img {
        max-height: 52px;
        width: auto;
        margin-bottom: 18px;
        display: block;
    }

    .dwt-footer-desc {
        font-size: 14px;
        line-height: 1.75;
        color: #94A3B8;
        margin-bottom: 22px;
    }

    .dwt-footer-contact-list {
        list-style: none;
        padding: 0;
        margin: 0 0 22px;
        display: grid;
        gap: 12px;
    }

    .dwt-footer-contact-list li {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        font-size: 13.5px;
        color: #CBD5E1;
    }

    .dwt-footer-contact-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: rgba(99, 56, 246, 0.18);
        border: 1px solid rgba(139, 92, 246, 0.35);
        color: #C4B5FD;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        flex-shrink: 0;
    }

    .dwt-footer-contact-list a {
        color: #E2E8F0 !important;
        text-decoration: none !important;
        transition: color 0.2s ease;
    }

    .dwt-footer-contact-list a:hover {
        color: #38BDF8 !important;
    }

    .dwt-footer-pay-btn {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 11px 22px;
        border-radius: 12px;
        background: linear-gradient(135deg, #6338F6 0%, #8B5CF6 55%, #06B6D4 100%);
        color: #FFFFFF !important;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        text-decoration: none !important;
        box-shadow: 0 10px 26px rgba(99, 56, 246, 0.34);
        transition: all 0.3s ease;
    }

    .dwt-footer-pay-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 34px rgba(99, 56, 246, 0.5);
    }

    /* Footer Column Titles */
    .dwt-f-eyebrow {
        display: inline-block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: #A78BFA;
        margin-bottom: 6px;
    }

    .dwt-f-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 1.2rem;
        font-weight: 800;
        color: #FFFFFF;
        margin-bottom: 20px;
        position: relative;
        padding-bottom: 12px;
    }

    .dwt-f-title::after {
        content: "";
        position: absolute;
        left: 0;
        bottom: 0;
        width: 36px;
        height: 3px;
        border-radius: 4px;
        background: linear-gradient(90deg, #6338F6, #06B6D4);
    }

    /* Footer Link Lists */
    .dwt-f-links {
        list-style: none;
        padding: 0;
        margin: 0;
        display: grid;
        gap: 10px;
    }

    .dwt-f-links a {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        color: #94A3B8 !important;
        text-decoration: none !important;
        transition: all 0.25s ease;
    }

    .dwt-f-links a i {
        font-size: 10px;
        color: #8B5CF6;
        transition: transform 0.25s ease;
    }

    .dwt-f-links a:hover {
        color: #FFFFFF !important;
        transform: translateX(4px);
    }

    .dwt-f-links a:hover i {
        color: #06B6D4;
    }

    /* Instagram Gallery Grid */
    .dwt-insta-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        margin-bottom: 16px;
    }

    .dwt-insta-tile {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        aspect-ratio: 1 / 1;
        display: block;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .dwt-insta-tile img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.45s ease;
    }

    .dwt-insta-tile::after {
        content: "\f16d";
        font-family: "Font Awesome 5 Brands", "Font Awesome 6 Brands";
        position: absolute;
        inset: 0;
        background: rgba(99, 56, 246, 0.58);
        color: #FFFFFF;
        font-size: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .dwt-insta-tile:hover img {
        transform: scale(1.1);
    }

    .dwt-insta-tile:hover::after {
        opacity: 1;
    }

    .dwt-f-socials {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 16px;
    }

    .dwt-f-socials a {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: #CBD5E1 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none !important;
        transition: all 0.3s ease;
    }

    .dwt-f-socials a:hover {
        background: linear-gradient(135deg, #6338F6, #06B6D4);
        border-color: transparent;
        color: #FFFFFF !important;
        transform: translateY(-3px);
    }

    /* Footer Bottom Bar */
    .dwt-footer-bottom {
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        padding: 22px 0;
        background: rgba(0, 0, 0, 0.25);
        font-size: 13.5px;
        color: #94A3B8;
    }

    .dwt-footer-bottom-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .dwt-footer-bottom a {
        color: #A78BFA !important;
        font-weight: 600;
        text-decoration: none !important;
    }

    .dwt-footer-bottom a:hover {
        color: #FFFFFF !important;
    }

    .dwt-bottom-links {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
    }

    .dwt-bottom-links a {
        color: #94A3B8 !important;
        font-weight: 500;
        font-size: 13px;
    }

    /* Floating WhatsApp & Call Buttons */
    .dwt-float-stack {
        position: fixed;
        bottom: 86px;
        right: 22px;
        z-index: 9985;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .dwt-fab {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        color: #FFFFFF !important;
        font-size: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none !important;
        box-shadow: 0 10px 26px rgba(0, 0, 0, 0.32);
        transition: all 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        position: relative;
    }

    .dwt-fab:hover {
        transform: translateY(-3px) scale(1.07);
        box-shadow: 0 14px 32px rgba(0, 0, 0, 0.42);
    }

    .dwt-fab-wa {
        background: linear-gradient(135deg, #16A34A, #25D366);
        animation: dwtPulseWa 2.6s infinite;
    }

    .dwt-fab-call {
        background: linear-gradient(135deg, #6338F6, #8B5CF6);
        font-size: 20px;
    }

    @keyframes dwtPulseWa {
        0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.55); }
        70% { box-shadow: 0 0 0 14px rgba(37, 211, 102, 0); }
        100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); }
    }

    @media (max-width: 767px) {
        .dwt-footer-top {
            padding: 56px 0 38px;
        }
        .dwt-footer-bottom-inner {
            justify-content: center;
            text-align: center;
        }
        .dwt-float-stack {
            bottom: 74px;
            right: 16px;
        }
        .dwt-fab {
            width: 48px;
            height: 48px;
            font-size: 21px;
        }
    }
</style>

<!-- Modern Footer Section -->
<footer id="inv-footer" class="dwt-footer">
    <div class="dwt-footer-top">
        <div class="container">
            <div class="row gy-5">
                <!-- Col 1: Brand & Contact -->
                <div class="col-lg-3 col-md-6">
                    <div class="dwt-footer-logo">
                        <a href="<?= $dwt_base ?>">
                            <img src="<?= $dwt_base ?>assets/img/logo/dwt-white-logo.png" alt="Digital Web Trackers">
                        </a>
                    </div>
                    <p class="dwt-footer-desc">
                        Started in 2013, Digital Web Trackers empowers businesses across Delhi NCR and India with high-converting websites, SEO, apps, and custom CRM platforms.
                    </p>
                    <ul class="dwt-footer-contact-list">
                        <li>
                            <span class="dwt-footer-contact-icon"><i class="fas fa-map-marker-alt"></i></span>
                            <span><?= htmlspecialchars($dwt_address, ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                        <li>
                            <span class="dwt-footer-contact-icon"><i class="fas fa-envelope"></i></span>
                            <a href="mailto:<?= htmlspecialchars($dwt_email, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($dwt_email, ENT_QUOTES, 'UTF-8') ?></a>
                        </li>
                        <li>
                            <span class="dwt-footer-contact-icon"><i class="fas fa-phone-alt"></i></span>
                            <a href="tel:+91<?= htmlspecialchars($dwt_phone_10, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($dwt_phone_fmt, ENT_QUOTES, 'UTF-8') ?></a>
                        </li>
                    </ul>
                    <a href="<?= $dwt_base ?>payment/" class="dwt-footer-pay-btn">
                        <i class="fas fa-landmark"></i> Pay Online
                    </a>
                </div>

                <!-- Col 2: Quick Links -->
                <div class="col-lg-2 col-md-6">
                    <span class="dwt-f-eyebrow">Explore</span>
                    <h3 class="dwt-f-title">Get To Know Us</h3>
                    <ul class="dwt-f-links">
                        <li><a href="<?= $dwt_base ?>"><i class="fas fa-chevron-right"></i> Home</a></li>
                        <li><a href="<?= $dwt_base ?>about/"><i class="fas fa-chevron-right"></i> About Company</a></li>
                        <li><a href="<?= $dwt_base ?>our-services.php"><i class="fas fa-chevron-right"></i> Services</a></li>
                        <li><a href="<?= $dwt_base ?>portfolio/"><i class="fas fa-chevron-right"></i> Portfolio</a></li>
                        <li><a href="<?= $dwt_base ?>faq.php"><i class="fas fa-chevron-right"></i> FAQ</a></li>
                        <li><a href="<?= $dwt_base ?>career.php"><i class="fas fa-chevron-right"></i> Career</a></li>
                        <li><a href="<?= $dwt_base ?>contact.php"><i class="fas fa-chevron-right"></i> Contact Us</a></li>
                    </ul>
                </div>

                <!-- Col 3: Dynamic Services -->
                <div class="col-lg-4 col-md-6">
                    <span class="dwt-f-eyebrow">What We Build</span>
                    <h3 class="dwt-f-title">Our Services</h3>
                    <div class="row g-2">
                        <?php
                        $shown_services = array_slice($dwt_footer_services, 0, 12);
                        $half = (int)ceil(count($shown_services) / 2);
                        $col_a = array_slice($shown_services, 0, $half);
                        $col_b = array_slice($shown_services, $half);
                        ?>
                        <div class="col-sm-6">
                            <ul class="dwt-f-links">
                                <?php foreach ($col_a as $serv): ?>
                                    <li>
                                        <a href="<?= $dwt_base ?>service-details/<?= htmlspecialchars($serv['slug_url'], ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="fas fa-chevron-right"></i>
                                            <?= htmlspecialchars($serv['pro_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="col-sm-6">
                            <ul class="dwt-f-links">
                                <?php foreach ($col_b as $serv): ?>
                                    <li>
                                        <a href="<?= $dwt_base ?>service-details/<?= htmlspecialchars($serv['slug_url'], ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="fas fa-chevron-right"></i>
                                            <?= htmlspecialchars($serv['pro_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                                <li>
                                    <a href="<?= $dwt_base ?>our-services.php" style="color:#A78BFA !important;font-weight:700;">
                                        <i class="fas fa-arrow-right"></i> View All Services
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Col 4: Instagram & Socials -->
                <div class="col-lg-3 col-md-6">
                    <span class="dwt-f-eyebrow">Stay Connected</span>
                    <h3 class="dwt-f-title">Instagram</h3>
                    <div class="dwt-insta-grid">
                        <?php for ($g = 1; $g <= 6; $g++): ?>
                            <a class="popup-image dwt-insta-tile" href="<?= $dwt_base ?>assets/img/gallery/g<?= $g ?>.jpg">
                                <img src="<?= $dwt_base ?>assets/img/gallery/g<?= $g ?>.jpg" alt="Digital Web Trackers Gallery <?= $g ?>" loading="lazy">
                            </a>
                        <?php endfor; ?>
                    </div>
                    <a href="<?= htmlspecialchars($dwt_ig, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                       style="font-size:13.5px;font-weight:700;color:#C4B5FD;text-decoration:none;">
                        @digitalwebtrackers <i class="fas fa-arrow-right ms-1"></i>
                    </a>

                    <div class="dwt-f-socials">
                        <a href="<?= htmlspecialchars($dwt_fb, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?= htmlspecialchars($dwt_ig, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="<?= htmlspecialchars($dwt_tw, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="<?= htmlspecialchars($dwt_li, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Bottom Copyright -->
    <div class="dwt-footer-bottom">
        <div class="container">
            <div class="dwt-footer-bottom-inner">
                <div>
                    &copy; <?= date('Y') ?> Designed &amp; Developed by <a href="<?= $dwt_base ?>">Digital Web Trackers</a>. All Rights Reserved.
                </div>
                <div class="dwt-bottom-links">
                    <a href="<?= $dwt_base ?>privacy-policy.php">Privacy Policy</a>
                    <a href="<?= $dwt_base ?>term-and-condition.php">Terms &amp; Conditions</a>
                    <a href="<?= $dwt_base ?>payment/">Pay Online</a>
                </div>
            </div>
        </div>
    </div>
</footer>

</div><!-- /.body_wrap -->

<!-- Floating WhatsApp & Call Buttons -->
<div class="dwt-float-stack">
    <a href="<?= htmlspecialchars($dwt_wa_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-fab dwt-fab-wa" title="Chat on WhatsApp" aria-label="Chat on WhatsApp">
        <i class="fab fa-whatsapp"></i>
    </a>
    <a href="tel:+91<?= htmlspecialchars($dwt_phone_10, ENT_QUOTES, 'UTF-8') ?>" class="dwt-fab dwt-fab-call" title="Call Now" aria-label="Call Now">
        <i class="fas fa-phone-alt"></i>
    </a>
</div>

<!-- Core Scripts (Preserved for full inner-page compatibility) -->
<script src="<?= $dwt_base ?>assets/js/jquery-3.5.1.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-meanmenu@2.0.8/jquery.meanmenu.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/swiper.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/wow.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/appear.js"></script>
<script src="<?= $dwt_base ?>assets/js/jquery.magnific-popup.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/countdown.js"></script>
<script src="<?= $dwt_base ?>assets/js/odometer.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/sticky-header.js"></script>
<script src="<?= $dwt_base ?>assets/js/metisMenu.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/jqueryui.js"></script>
<script src="<?= $dwt_base ?>assets/js/touchspin.js"></script>
<script src="<?= $dwt_base ?>assets/js/parallax-scroll.js"></script>
<script src="<?= $dwt_base ?>assets/js/jarallax.js"></script>
<script src="<?= $dwt_base ?>assets/js/gsap.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/scroll-trigger.js"></script>
<script src="<?= $dwt_base ?>assets/js/split-text.js"></script>
<script src="<?= $dwt_base ?>assets/js/cursor.js"></script>
<script src="<?= $dwt_base ?>assets/js/isotope.pkgd.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/imagesloaded.pkgd.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/tilt.jquery.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/twin.js"></script>
<script src="<?= $dwt_base ?>assets/js/rbtools.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/rs6.min.js"></script>
<script src="<?= $dwt_base ?>assets/js/rev-slider.js"></script>
<script src="<?= $dwt_base ?>assets/js/main.js"></script>
<script src="<?= $dwt_base ?>assets/js/custom.js"></script>
