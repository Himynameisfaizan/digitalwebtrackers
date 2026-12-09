<?php
include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

$contact = get_contact();

$base = defined('BASE_URL')
    ? rtrim(BASE_URL, '/') . '/'
    : (isset($site) ? rtrim($site, '/') . '/' : '');

// Sanitized Contact Values from DB
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');

$wa_receipt    = 'https://wa.me/91' . $wp_10 . '?text=' . urlencode('Hi Digital Web Trackers, I have just completed an online payment. Sharing the transaction screenshot/reference here:');
$razorpay_url  = 'https://razorpay.me/@digitalwebtrackers';
$upi_id        = 'digitalwebtrackers@payu';
$has_qr_img    = file_exists(__DIR__ . '/assets/img/payment/dwt-qr.jpeg');
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Pay Online | Secure Payment Gateway - Digital Web Trackers</title>
    <meta name="description" content="Pay invoices and project milestones securely online via Razorpay (UPI, Credit/Debit Cards, NetBanking) or UPI QR Code to Digital Web Trackers, New Delhi.">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'payment/', ENT_QUOTES, 'UTF-8') ?>">

    <?php include 'links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN SECURE PAYMENT PAGE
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

        /* Hero */
        .dwt-pay-hero {
            background: radial-gradient(circle at 18% 22%, rgba(99, 56, 246, 0.34), transparent 44%),
                        radial-gradient(circle at 84% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 84px 0 108px;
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

        .dwt-ssl-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 999px;
            background: rgba(34, 197, 94, 0.14);
            border: 1px solid rgba(74, 222, 128, 0.35);
            color: #86EFAC;
            font-size: 12.5px;
            font-weight: 700;
            margin-top: 18px;
        }

        /* Main Payment Container */
        .dwt-pay-shell-wrap {
            margin-top: -64px;
            padding-bottom: 84px;
            position: relative;
            z-index: 10;
        }

        .dwt-pay-card {
            background: #FFFFFF;
            border-radius: 26px;
            padding: 40px;
            box-shadow: var(--dwt-shadow-lg);
            border: 1px solid var(--dwt-border);
        }

        /* Method Switcher Tabs */
        .dwt-pay-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            background: #EEF2FF;
            padding: 6px;
            border-radius: 16px;
            gap: 6px;
            margin-bottom: 32px;
        }
        .dwt-pay-tab {
            border: none;
            background: transparent;
            padding: 12px 24px;
            border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px;
            font-weight: 700;
            color: var(--dwt-muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--dwt-ease);
        }
        .dwt-pay-tab.active {
            background: #FFFFFF;
            color: var(--dwt-primary);
            box-shadow: 0 8px 20px rgba(99, 56, 246, 0.16);
        }

        .dwt-pay-panel { display: none; animation: dwtPayFade 0.35s ease; }
        .dwt-pay-panel.active { display: block; }
        @keyframes dwtPayFade { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

        /* Razorpay Box */
        .dwt-gateway-box {
            background: linear-gradient(160deg, #F8FAFF 0%, #F3F0FF 100%);
            border: 1px solid rgba(99, 56, 246, 0.16);
            border-radius: 22px;
            padding: 36px 28px;
            text-align: center;
        }
        .dwt-gw-icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 18px;
            border-radius: 20px;
            background: var(--dwt-gradient);
            color: #FFFFFF;
            font-size: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 16px 34px rgba(99, 56, 246, 0.34);
        }

        .dwt-pay-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 16px 40px;
            border-radius: 14px;
            background: var(--dwt-gradient);
            color: #FFFFFF !important;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 16px;
            font-weight: 800;
            text-decoration: none !important;
            box-shadow: 0 16px 36px rgba(99, 56, 246, 0.38);
            transition: var(--dwt-ease);
        }
        .dwt-pay-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 22px 44px rgba(99, 56, 246, 0.52);
        }

        .dwt-method-chips {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 24px;
        }
        .dwt-method-chips span {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 10px;
            padding: 6px 13px;
            font-size: 12px;
            font-weight: 700;
            color: var(--dwt-text);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .dwt-method-chips i { color: var(--dwt-primary); }

        /* QR Code Box */
        .dwt-qr-frame {
            background: #FFFFFF;
            border: 2px dashed rgba(99, 56, 246, 0.28);
            border-radius: 20px;
            padding: 18px;
            display: inline-block;
            box-shadow: var(--dwt-shadow-sm);
            margin: 18px 0;
        }
        .dwt-qr-frame img {
            width: 230px;
            height: 230px;
            object-fit: contain;
            display: block;
            border-radius: 12px;
            user-select: none;
            -webkit-user-drag: none;
        }

        .dwt-upi-copy-box {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: #FFFFFF;
            border: 1.5px solid rgba(99, 56, 246, 0.25);
            border-radius: 14px;
            padding: 10px 14px 10px 18px;
            margin-top: 10px;
        }
        .dwt-copy-btn {
            border: none;
            background: var(--dwt-primary);
            color: #FFFFFF;
            padding: 7px 14px;
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--dwt-ease);
        }
        .dwt-copy-btn:hover { background: #4C23D8; }

        /* Right Sidebar Trust Panel */
        .dwt-side-trust {
            background: linear-gradient(160deg, #090B16 0%, #141936 100%);
            color: #FFFFFF;
            border-radius: 26px;
            padding: 34px 28px;
            box-shadow: var(--dwt-shadow-lg);
            height: 100%;
        }

        .dwt-trust-steps {
            list-style: none;
            padding: 0;
            margin: 22px 0 26px;
            display: grid;
            gap: 16px;
        }
        .dwt-trust-steps li {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            font-size: 13.5px;
            color: #CBD5E1;
            line-height: 1.6;
        }
        .dwt-step-badge {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: rgba(99, 56, 246, 0.25);
            color: #C4B5FD;
            font-weight: 800;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .dwt-wa-receipt-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 13px 20px;
            border-radius: 12px;
            background: linear-gradient(135deg, #16A34A, #22C55E);
            color: #FFFFFF !important;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none !important;
            box-shadow: 0 12px 26px rgba(34, 197, 94, 0.3);
            transition: var(--dwt-ease);
        }
        .dwt-wa-receipt-btn:hover { transform: translateY(-2px); box-shadow: 0 16px 32px rgba(34, 197, 94, 0.45); }

        .dwt-guarantee-bar {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 28px;
        }
        .dwt-g-item {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 18px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 13px;
            box-shadow: var(--dwt-shadow-sm);
        }
        .dwt-g-item i {
            font-size: 22px;
            color: var(--dwt-primary);
            flex-shrink: 0;
        }

        @media (max-width: 991px) {
            .dwt-guarantee-bar { grid-template-columns: 1fr; }
        }
        @media (max-width: 767px) {
            .dwt-pay-card { padding: 26px 20px; }
            .dwt-gateway-box { padding: 26px 18px; }
            .dwt-pay-cta { width: 100%; padding: 15px 22px; }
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
            <section class="dwt-pay-hero text-center">
                <div class="container">
                    <div class="dwt-breadcrumb-pill">
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Pay Online</span>
                    </div>
                    <h1 class="text-white mb-2" style="font-size:clamp(2.1rem,4.3vw,3.4rem);font-weight:800;">
                        Secure Online <span class="dwt-grad-text">Payment Portal</span>
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:600px;font-size:1.02rem;">
                        Pay your project invoice, domain/hosting renewal, or retainer safely via Razorpay or instant UPI.
                    </p>
                    <div class="dwt-ssl-chip">
                        <i class="fas fa-shield-alt"></i> 256-Bit SSL Encrypted &bull; Verified Merchant: Digital Web Trackers
                    </div>
                </div>
            </section>

            <!-- 2. PAYMENT INTERFACE + TRUST SIDEBAR -->
            <section class="dwt-pay-shell-wrap">
                <div class="container">
                    <div class="row g-4 align-items-stretch">
                        <!-- Left: Payment Gateway Options -->
                        <div class="col-lg-8">
                            <div class="dwt-pay-card h-100">
                                <div class="text-center">
                                    <div class="dwt-pay-tabs" role="tablist">
                                        <button type="button" class="dwt-pay-tab active" data-pay-tab="tab-razorpay">
                                            <i class="fas fa-credit-card"></i> Razorpay Gateway
                                        </button>
                                        <button type="button" class="dwt-pay-tab" data-pay-tab="tab-upi">
                                            <i class="fas fa-qrcode"></i> UPI / QR Scan
                                        </button>
                                    </div>
                                </div>

                                <!-- Panel 1: Razorpay Gateway -->
                                <div id="tab-razorpay" class="dwt-pay-panel active">
                                    <div class="dwt-gateway-box">
                                        <div class="dwt-gw-icon">
                                            <i class="fas fa-lock"></i>
                                        </div>
                                        <h2 class="mb-2" style="font-size:1.65rem;font-weight:800;">Pay via Razorpay Payment Link</h2>
                                        <p class="mx-auto mb-4" style="color:var(--dwt-muted);max-width:460px;font-size:0.96rem;">
                                            Fast, PCI-DSS compliant checkout supporting all Indian UPI apps, Credit/Debit Cards, NetBanking, and Wallets.
                                        </p>

                                        <a href="<?= htmlspecialchars($razorpay_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-pay-cta">
                                            <i class="fas fa-shield-alt"></i> Pay Now Securely <i class="fas fa-external-link-alt" style="font-size:13px;"></i>
                                        </a>

                                        <div class="mt-3" style="font-size:12.5px;color:var(--dwt-muted);">
                                            <i class="fas fa-check-circle me-1" style="color:#16A34A;"></i> Redirects directly to official <strong>razorpay.me/@digitalwebtrackers</strong>
                                        </div>

                                        <div class="dwt-method-chips">
                                            <span><i class="fas fa-mobile-alt"></i> GPay / PhonePe / Paytm</span>
                                            <span><i class="fab fa-cc-visa"></i> Visa &amp; Mastercard</span>
                                            <span><i class="fas fa-credit-card"></i> RuPay</span>
                                            <span><i class="fas fa-university"></i> NetBanking</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Panel 2: UPI / QR Scan -->
                                <div id="tab-upi" class="dwt-pay-panel">
                                    <div class="dwt-gateway-box">
                                        <h2 class="mb-1" style="font-size:1.55rem;font-weight:800;">Instant UPI Payment</h2>
                                        <p class="mb-2" style="color:var(--dwt-muted);font-size:0.94rem;">Scan with Google Pay, PhonePe, Paytm, BHIM, or any UPI app.</p>

                                        <?php if ($has_qr_img): ?>
                                            <div class="dwt-qr-frame">
                                                <img src="<?= $base ?>assets/img/payment/dwt-qr.jpeg"
                                                     alt="Digital Web Trackers UPI QR Code"
                                                     oncontextmenu="return false;"
                                                     ondragstart="return false;">
                                            </div>
                                        <?php else: ?>
                                            <div class="p-4 my-3 rounded-4 bg-white border d-inline-block">
                                                <i class="fas fa-qrcode mb-2" style="font-size:48px;color:var(--dwt-primary);"></i>
                                                <p class="mb-0 small text-muted">Use the verified UPI ID below or proceed via Razorpay Gateway.</p>
                                            </div>
                                        <?php endif; ?>

                                        <div>
                                            <div class="dwt-upi-copy-box">
                                                <div class="text-start">
                                                    <small class="d-block text-muted" style="font-size:11px;">Verified UPI ID</small>
                                                    <strong id="dwtUpiText" style="font-size:14.5px;color:var(--dwt-text);"><?= htmlspecialchars($upi_id, ENT_QUOTES, 'UTF-8') ?></strong>
                                                </div>
                                                <button type="button" class="dwt-copy-btn" id="dwtCopyUpi">
                                                    <i class="far fa-copy me-1"></i> Copy
                                                </button>
                                            </div>
                                        </div>

                                        <p class="mt-3 mb-0" style="font-size:13px;color:var(--dwt-muted);">
                                            <strong>Merchant Name:</strong> Digital Web Trackers &bull; Please mention your Invoice # or Email in remarks.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Billing Steps & Direct Support -->
                        <div class="col-lg-4">
                            <div class="dwt-side-trust">
                                <span style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#38BDF8;">Billing Helpdesk</span>
                                <h3 class="text-white mt-1 mb-2" style="font-size:1.45rem;font-weight:800;">After You Pay</h3>
                                <p style="color:#94A3B8;font-size:0.9rem;margin:0;">Follow these 3 quick steps for instant invoice confirmation &amp; GST receipt:</p>

                                <ul class="dwt-trust-steps">
                                    <li>
                                        <span class="dwt-step-badge">01</span>
                                        <span>Enter your agreed milestone or invoice amount on Razorpay / UPI.</span>
                                    </li>
                                    <li>
                                        <span class="dwt-step-badge">02</span>
                                        <span>Save the Payment ID or screenshot after transaction completion.</span>
                                    </li>
                                    <li>
                                        <span class="dwt-step-badge">03</span>
                                        <span>Share it on WhatsApp or email to receive your official digital receipt immediately.</span>
                                    </li>
                                </ul>

                                <a href="<?= htmlspecialchars($wa_receipt, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-wa-receipt-btn mb-4">
                                    <i class="fab fa-whatsapp" style="font-size:18px;"></i> Share Receipt on WhatsApp
                                </a>

                                <div class="pt-3" style="border-top:1px solid rgba(255,255,255,0.1);font-size:13px;color:#CBD5E1;display:grid;gap:10px;">
                                    <div>
                                        <i class="fas fa-phone-alt me-2" style="color:#A78BFA;"></i>
                                        <a href="tel:+91<?= htmlspecialchars($phone_10, ENT_QUOTES, 'UTF-8') ?>" style="color:#FFFFFF;font-weight:700;text-decoration:none;"><?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?></a>
                                    </div>
                                    <div>
                                        <i class="fas fa-envelope me-2" style="color:#A78BFA;"></i>
                                        <a href="mailto:<?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?>" style="color:#FFFFFF;text-decoration:none;"><?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?></a>
                                    </div>
                                    <div>
                                        <i class="fas fa-map-marker-alt me-2" style="color:#A78BFA;"></i>
                                        <span><?= htmlspecialchars($office_addr, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Trust & Compliance Strip -->
                    <div class="dwt-guarantee-bar">
                        <div class="dwt-g-item">
                            <i class="fas fa-file-invoice"></i>
                            <div>
                                <strong class="d-block" style="font-size:14.5px;">Official Invoice &amp; Receipt</strong>
                                <small style="color:var(--dwt-muted);">Sent to your email after verification</small>
                            </div>
                        </div>
                        <div class="dwt-g-item">
                            <i class="fas fa-shield-alt"></i>
                            <div>
                                <strong class="d-block" style="font-size:14.5px;">Zero Card Storage</strong>
                                <small style="color:var(--dwt-muted);">Processed 100% on Razorpay servers</small>
                            </div>
                        </div>
                        <div class="dwt-g-item">
                            <i class="fas fa-headset"></i>
                            <div>
                                <strong class="d-block" style="font-size:14.5px;">Dedicated Billing Support</strong>
                                <small style="color:var(--dwt-muted);">Direct Dwarka office assistance</small>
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
            // Switch Payment Tabs (Works cleanly without Bootstrap version mismatch)
            const tabs = document.querySelectorAll('.dwt-pay-tab');
            const panels = document.querySelectorAll('.dwt-pay-panel');
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    tabs.forEach(t => t.classList.remove('active'));
                    panels.forEach(p => p.classList.remove('active'));
                    tab.classList.add('active');
                    const target = document.getElementById(tab.getAttribute('data-pay-tab'));
                    if (target) target.classList.add('active');
                });
            });

            // Copy UPI ID Button
            const copyBtn = document.getElementById('dwtCopyUpi');
            const upiText = document.getElementById('dwtUpiText');
            if (copyBtn && upiText) {
                copyBtn.addEventListener('click', () => {
                    const val = upiText.textContent.trim();
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(val).then(() => {
                            copyBtn.innerHTML = '<i class="fas fa-check me-1"></i> Copied!';
                            setTimeout(() => {
                                copyBtn.innerHTML = '<i class="far fa-copy me-1"></i> Copy';
                            }, 2200);
                        });
                    }
                });
            }
        });
    </script>
</body>

</html>
