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

if (empty($_SESSION['dwt_ja_csrf'])) {
    $_SESSION['dwt_ja_csrf'] = bin2hex(random_bytes(16));
}

// Sanitized Dynamic Contact Details from DB
$raw_phone     = trim($contact['phone'] ?? '8796155448');
$phone_10      = substr(preg_replace('/\D+/', '', $raw_phone), -10);
$display_phone = '+91 ' . $phone_10;

$raw_wp        = trim($contact['wp_number'] ?? $phone_10);
$wp_10         = substr(preg_replace('/\D+/', '', $raw_wp), -10);
$wa_base       = 'https://wa.me/91' . $wp_10;
$email_addr    = trim($contact['email'] ?? 'info@digitalwebtrackers.com');
$office_addr   = trim($contact['address'] ?? 'Dwarka Mor, New Delhi, India');
$work_hours    = trim($contact['working_hours'] ?? 'Mon – Sat, 10:00 AM – 6:30 PM');

// Open Positions Catalog (synced 1:1 with career.php & career-single.php)
$dwt_roles = [
    'ui-ux-product-designer' => [
        'title'      => 'UI/UX & Product Designer',
        'dept'       => 'Design',
        'experience' => '2 – 5 Years',
        'salary'     => '₹35,000 – ₹60,000 / month',
        'mode'       => 'On-site / Hybrid'
    ],
    'digital-marketer' => [
        'title'      => 'Digital Marketing Specialist (SEO & Ads)',
        'dept'       => 'Marketing',
        'experience' => '2 – 4 Years',
        'salary'     => '₹28,000 – ₹50,000 / month',
        'mode'       => 'On-site'
    ],
    'web-developer' => [
        'title'      => 'Full-Stack PHP & Web Developer',
        'dept'       => 'Engineering',
        'experience' => '2 – 5 Years',
        'salary'     => '₹35,000 – ₹65,000 / month',
        'mode'       => 'On-site / Hybrid'
    ],
    'support-engineer' => [
        'title'      => 'Technical Support & Hosting Engineer',
        'dept'       => 'Support',
        'experience' => '1 – 3 Years',
        'salary'     => '₹22,000 – ₹38,000 / month',
        'mode'       => 'On-site'
    ],
    'web-designer' => [
        'title'      => 'Front-End & Web Designer',
        'dept'       => 'Design',
        'experience' => '1 – 4 Years',
        'salary'     => '₹25,000 – ₹45,000 / month',
        'mode'       => 'On-site / Hybrid'
    ],
    'app-developer' => [
        'title'      => 'Mobile App Developer (Flutter / React Native)',
        'dept'       => 'Engineering',
        'experience' => '2 – 5 Years',
        'salary'     => '₹40,000 – ₹75,000 / month',
        'mode'       => 'On-site / Hybrid'
    ],
    'open-application' => [
        'title'      => 'Other / Open Application',
        'dept'       => 'General',
        'experience' => 'Fresher – 8+ Years',
        'salary'     => 'Competitive INR Package',
        'mode'       => 'On-site / Hybrid'
    ]
];

// Detect pre-selected role via ?role=<slug>
$selected_slug = trim($_GET['role'] ?? ($_POST['role_slug'] ?? 'web-developer'));
if (!isset($dwt_roles[$selected_slug])) {
    $selected_slug = 'open-application';
}

// Form state & sticky values
$status_type   = '';
$status_msg    = '';
$wa_confirm    = '';
$app_ref_code  = '';
$old = [
    'full_name'     => '',
    'email'         => '',
    'phone'         => '',
    'city'          => 'Delhi NCR',
    'experience'    => '',
    'current_ctc'   => '',
    'expected_ctc'  => '',
    'notice_period' => 'Immediate / 15 Days',
    'work_mode'     => 'On-site (Dwarka Mor)',
    'portfolio_url' => '',
    'linkedin_url'  => '',
    'cover_letter'  => ''
];

// Handle Form Submission + Secure Resume File Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dwt_job_apply_submit'])) {
    $honeypot  = trim($_POST['company_fax'] ?? '');
    $csrf_post = $_POST['csrf_token'] ?? '';

    $full_name     = trim($_POST['full_name'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $phone_in      = trim($_POST['phone'] ?? '');
    $phone_10_in   = substr(preg_replace('/\D+/', '', $phone_in), -10);
    $city          = trim($_POST['city'] ?? '');
    $role_slug     = trim($_POST['role_slug'] ?? 'open-application');
    if (!isset($dwt_roles[$role_slug])) $role_slug = 'open-application';
    $role_title    = $dwt_roles[$role_slug]['title'];
    $experience    = trim($_POST['experience'] ?? '');
    $current_ctc   = trim($_POST['current_ctc'] ?? '');
    $expected_ctc  = trim($_POST['expected_ctc'] ?? '');
    $notice_period = trim($_POST['notice_period'] ?? 'Immediate / 15 Days');
    $work_mode     = trim($_POST['work_mode'] ?? 'On-site (Dwarka Mor)');
    $portfolio_url = trim($_POST['portfolio_url'] ?? '');
    $linkedin_url  = trim($_POST['linkedin_url'] ?? '');
    $cover_letter  = trim($_POST['cover_letter'] ?? '');

    $selected_slug = $role_slug;
    $old = [
        'full_name'     => $full_name,
        'email'         => $email,
        'phone'         => $phone_in,
        'city'          => $city,
        'experience'    => $experience,
        'current_ctc'   => $current_ctc,
        'expected_ctc'  => $expected_ctc,
        'notice_period' => $notice_period,
        'work_mode'     => $work_mode,
        'portfolio_url' => $portfolio_url,
        'linkedin_url'  => $linkedin_url,
        'cover_letter'  => $cover_letter
    ];

    if ($honeypot !== '') {
        $status_type = 'success';
        $status_msg  = 'Thank you! Your job application has been received.';
    } elseif (!hash_equals($_SESSION['dwt_ja_csrf'], $csrf_post)) {
        $status_type = 'error';
        $status_msg  = 'Session expired. Please refresh the page and submit your application again.';
    } elseif ($full_name === '' || mb_strlen($full_name) < 2) {
        $status_type = 'error';
        $status_msg  = 'Please enter your full name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $status_type = 'error';
        $status_msg  = 'Please enter a valid email address.';
    } elseif (strlen($phone_10_in) < 10) {
        $status_type = 'error';
        $status_msg  = 'Please enter a valid 10-digit Indian mobile / WhatsApp number.';
    } elseif ($experience === '') {
        $status_type = 'error';
        $status_msg  = 'Please select or enter your total experience.';
    } else {
        // Validate Resume Upload (Required unless Portfolio/LinkedIn URL is provided, OR if file was uploaded)
        $resume_rel_path = '';
        $upload_error    = '';
        $has_file        = isset($_FILES['resume_file']) && $_FILES['resume_file']['error'] !== UPLOAD_ERR_NO_FILE;

        if (!$has_file && $portfolio_url === '' && $linkedin_url === '') {
            $upload_error = 'Please upload your resume (PDF / DOC / DOCX) or provide your Portfolio / LinkedIn URL.';
        } elseif ($has_file) {
            $f = $_FILES['resume_file'];
            if ($f['error'] !== UPLOAD_ERR_OK) {
                $upload_error = 'File upload failed (error code ' . (int)$f['error'] . '). Please try again with a PDF/DOCX under 5 MB.';
            } elseif ($f['size'] > 5 * 1024 * 1024) {
                $upload_error = 'Resume file is too large. Maximum allowed size is 5 MB.';
            } else {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['pdf', 'doc', 'docx'];
                $allowed_mime = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/octet-stream',
                    'application/zip'
                ];
                $detected_mime = '';
                if (function_exists('finfo_open')) {
                    $fi = finfo_open(FILEINFO_MIME_TYPE);
                    if ($fi) {
                        $detected_mime = (string)finfo_file($fi, $f['tmp_name']);
                        finfo_close($fi);
                    }
                }

                if (!in_array($ext, $allowed_ext, true)) {
                    $upload_error = 'Only PDF, DOC, or DOCX resume files are allowed.';
                } elseif ($detected_mime !== '' && !in_array($detected_mime, $allowed_mime, true)) {
                    $upload_error = 'Invalid resume file format detected. Please upload a valid PDF or Word document.';
                } else {
                    $upload_dir = __DIR__ . '/uploads/resumes';
                    if (!is_dir($upload_dir)) {
                        @mkdir($upload_dir, 0755, true);
                    }
                    // Lock upload directory from executing any uploaded script
                    $dir_ht = $upload_dir . '/.htaccess';
                    if (is_dir($upload_dir) && !file_exists($dir_ht)) {
                        @file_put_contents($dir_ht, "Options -Indexes -ExecCGI\n<FilesMatch \"\\.(php|phtml|php5|phar)$\">\n    Require all denied\n</FilesMatch>\n");
                    }

                    $safe_slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($full_name));
                    $safe_slug = trim(substr($safe_slug, 0, 28), '-') ?: 'candidate';
                    $new_fname = 'resume_' . $safe_slug . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                    $dest_abs  = $upload_dir . '/' . $new_fname;

                    if (move_uploaded_file($f['tmp_name'], $dest_abs)) {
                        $resume_rel_path = 'uploads/resumes/' . $new_fname;
                    } else {
                        $upload_error = 'Could not save uploaded resume on server. Please check folder permissions for uploads/resumes/.';
                    }
                }
            }
        }

        if ($upload_error !== '') {
            $status_type = 'error';
            $status_msg  = $upload_error;
        } else {
            $saved = false;
            $app_ref_code = 'DWT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

            if ($db instanceof mysqli) {
                // Check if dedicated `job_applications` table exists
                $chk_tbl = @$db->query("SHOW TABLES LIKE 'job_applications'");
                if ($chk_tbl && $chk_tbl->num_rows > 0) {
                    $stmt = $db->prepare("INSERT INTO job_applications (app_code, full_name, email, phone, city, role_slug, role_title, experience, current_ctc, expected_ctc, notice_period, work_mode, portfolio_url, linkedin_url, resume_path, cover_letter, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new')");
                    if ($stmt) {
                        $stmt->bind_param(
                            'ssssssssssssssss',
                            $app_ref_code, $full_name, $email, $phone_10_in, $city,
                            $role_slug, $role_title, $experience, $current_ctc, $expected_ctc,
                            $notice_period, $work_mode, $portfolio_url, $linkedin_url,
                            $resume_rel_path, $cover_letter
                        );
                        $saved = $stmt->execute();
                        $stmt->close();
                    }
                }

                // Fallback (or mirror if `job_applications` wasn't created yet) -> save into `inquiries` table
                if (!$saved) {
                    $inq_subj = mb_strimwidth('Job Application [' . $app_ref_code . ']: ' . $role_title, 0, 250, '');
                    $inq_msg  = "Application ID: {$app_ref_code}\n"
                              . "Role: {$role_title}\n"
                              . "City: {$city}\n"
                              . "Experience: {$experience}\n"
                              . "Current CTC: " . ($current_ctc ?: 'N/A') . " | Expected CTC: " . ($expected_ctc ?: 'N/A') . "\n"
                              . "Notice Period: {$notice_period} | Work Mode: {$work_mode}\n"
                              . "Portfolio: " . ($portfolio_url ?: 'N/A') . "\n"
                              . "LinkedIn: " . ($linkedin_url ?: 'N/A') . "\n"
                              . "Resume File: " . ($resume_rel_path ? $base . $resume_rel_path : 'Not attached') . "\n\n"
                              . "Cover Note:\n{$cover_letter}";

                    $stmt2 = $db->prepare("INSERT INTO inquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'new')");
                    if ($stmt2) {
                        $stmt2->bind_param('sssss', $full_name, $email, $phone_10_in, $inq_subj, $inq_msg);
                        $saved = $stmt2->execute();
                        $stmt2->close();
                    }
                }
            } else {
                $saved = true;
            }

            if ($saved) {
                $status_type = 'success';
                $status_msg  = 'Application submitted successfully! Reference ID: <strong>' . htmlspecialchars($app_ref_code, ENT_QUOTES, 'UTF-8') . '</strong>. Our HR team will review your resume and connect within 48 business hours.';
                $wa_confirm  = $wa_base . '?text=' . urlencode("Hi Digital Web Trackers HR Team! I just applied for \"{$role_title}\" (Ref: {$app_ref_code}). Name: {$full_name}, Exp: {$experience}.");
                $old = [
                    'full_name' => '', 'email' => '', 'phone' => '', 'city' => 'Delhi NCR',
                    'experience' => '', 'current_ctc' => '', 'expected_ctc' => '',
                    'notice_period' => 'Immediate / 15 Days', 'work_mode' => 'On-site (Dwarka Mor)',
                    'portfolio_url' => '', 'linkedin_url' => '', 'cover_letter' => ''
                ];
                $_SESSION['dwt_ja_csrf'] = bin2hex(random_bytes(16));
            } else {
                $status_type = 'error';
                $status_msg  = 'Unable to submit your application right now. Please email your resume to ' . htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') . '.';
            }
        }
    }
}

$active_role_info = $dwt_roles[$selected_slug];
$wa_hr_help = $wa_base . '?text=' . urlencode('Hi Digital Web Trackers HR Team, I have a question about applying for a job.');
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Apply for a Job | Careers at Digital Web Trackers - Delhi NCR</title>
    <meta name="description" content="Submit your resume and apply online for Web Developer, UI/UX Designer, Digital Marketer, Mobile App Developer & Support roles at Digital Web Trackers, Dwarka, New Delhi.">
    <link rel="canonical" href="<?= htmlspecialchars($base . 'job-apply', ENT_QUOTES, 'UTF-8') ?>">

    <?php include __DIR__ . '/links.php'; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* =========================================================
           DIGITAL WEB TRACKERS — MODERN JOB APPLICATION PAGE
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
            line-height: 1.24;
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
        .dwt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(99, 56, 246, 0.5); }
        .dwt-btn-wa {
            background: linear-gradient(135deg, #16A34A, #22C55E);
            color: #FFFFFF !important;
            box-shadow: 0 10px 24px rgba(34, 197, 94, 0.3);
        }
        .dwt-btn-wa:hover { transform: translateY(-2px); box-shadow: 0 14px 32px rgba(34, 197, 94, 0.45); }

        /* 1. HERO */
        .dwt-ja-hero {
            background: radial-gradient(circle at 16% 24%, rgba(99, 56, 246, 0.36), transparent 44%),
                        radial-gradient(circle at 86% 72%, rgba(6, 182, 212, 0.24), transparent 42%),
                        linear-gradient(155deg, #070913 0%, #10142B 58%, #090C1C 100%);
            padding: 84px 0 112px;
            color: #FFFFFF;
            position: relative;
            overflow: hidden;
        }
        .dwt-ja-hero::before {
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
            flex-wrap: wrap;
            gap: 9px;
            padding: 7px 16px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.14);
            font-size: 13px;
            color: #CBD5E1;
            margin-bottom: 18px;
        }
        .dwt-breadcrumb-pill a { color: #A5B4FC !important; text-decoration: none !important; font-weight: 600; }

        /* 2. MAIN FORM + SIDEBAR SHELL */
        .dwt-ja-wrap {
            margin-top: -62px;
            padding-bottom: 88px;
            position: relative;
            z-index: 10;
        }

        .dwt-form-card {
            background: #FFFFFF;
            border-radius: 26px;
            padding: 42px 40px;
            box-shadow: var(--dwt-shadow-lg);
            border: 1px solid var(--dwt-border);
        }

        .dwt-sec-divider {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: var(--dwt-primary);
            margin: 28px 0 16px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--dwt-border);
        }
        .dwt-sec-divider:first-of-type { margin-top: 8px; }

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
            font-size: 14px;
            color: var(--dwt-text);
            outline: none;
            transition: var(--dwt-ease);
        }
        .dwt-input:focus, .dwt-select:focus, .dwt-textarea:focus {
            border-color: var(--dwt-primary);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(99, 56, 246, 0.12);
        }

        /* Drag & Drop Resume Uploader */
        .dwt-dropzone {
            border: 2px dashed rgba(99, 56, 246, 0.35);
            border-radius: 18px;
            background: linear-gradient(145deg, #FAF9FF 0%, #F4F7FF 100%);
            padding: 28px 22px;
            text-align: center;
            cursor: pointer;
            transition: var(--dwt-ease);
            position: relative;
        }
        .dwt-dropzone:hover,
        .dwt-dropzone.is-dragover {
            border-color: var(--dwt-primary);
            background: #EEF2FF;
            box-shadow: 0 10px 28px rgba(99, 56, 246, 0.12);
        }
        .dwt-dropzone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .dwt-dz-icon {
            width: 54px;
            height: 54px;
            margin: 0 auto 12px;
            border-radius: 15px;
            background: rgba(99, 56, 246, 0.12);
            color: var(--dwt-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }
        .dwt-file-pill {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 12px;
            padding: 12px 16px;
            border-radius: 12px;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
            font-size: 13.5px;
            font-weight: 600;
        }
        .dwt-file-pill.show { display: flex; }
        .dwt-file-clear {
            background: transparent;
            border: none;
            color: #DC2626;
            font-weight: 700;
            cursor: pointer;
            font-size: 13px;
        }

        /* Alerts */
        .dwt-alert {
            padding: 16px 20px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
            line-height: 1.65;
        }
        .dwt-alert.success { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .dwt-alert.error { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }

        /* Right Sticky Sidebar */
        .dwt-sticky { position: sticky; top: 96px; }
        .dwt-role-preview {
            background: linear-gradient(160deg, #090B16 0%, #151A38 100%);
            color: #FFFFFF;
            border-radius: 24px;
            padding: 30px 26px;
            box-shadow: var(--dwt-shadow-lg);
            margin-bottom: 22px;
        }
        .dwt-rp-list {
            list-style: none;
            padding: 0;
            margin: 18px 0 0;
            display: grid;
            gap: 12px;
            font-size: 13.5px;
            color: #CBD5E1;
        }
        .dwt-rp-list li { display: flex; align-items: center; gap: 10px; }
        .dwt-rp-list i { color: #38BDF8; width: 18px; text-align: center; }

        .dwt-trust-box {
            background: #FFFFFF;
            border: 1px solid var(--dwt-border);
            border-radius: 24px;
            padding: 28px 24px;
            box-shadow: var(--dwt-shadow-sm);
            margin-bottom: 22px;
        }
        .dwt-trust-list {
            list-style: none;
            padding: 0;
            margin: 14px 0 0;
            display: grid;
            gap: 11px;
            font-size: 13.5px;
            color: var(--dwt-text);
        }
        .dwt-trust-list li { display: flex; align-items: flex-start; gap: 10px; }
        .dwt-trust-list i { color: #16A34A; margin-top: 3px; flex-shrink: 0; }

        @media (max-width: 991px) { .dwt-sticky { position: static; } }
        @media (max-width: 767px) {
            .dwt-ja-hero { padding: 68px 0 92px; }
            .dwt-form-card { padding: 26px 20px; }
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
            <section class="dwt-ja-hero text-center">
                <div class="container position-relative">
                    <div class="dwt-breadcrumb-pill">
                        <a href="<?= $base ?>"><i class="fas fa-home me-1"></i> Home</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <a href="<?= $base ?>career">Careers</a>
                        <i class="fas fa-chevron-right" style="font-size:10px;opacity:0.6;"></i>
                        <span>Apply Online</span>
                    </div>
                    <h1 class="text-white mb-3" style="font-size:clamp(2.1rem,4.4vw,3.45rem);font-weight:800;">
                        Job <span class="dwt-grad-text">Application Form</span>
                    </h1>
                    <p class="mx-auto mb-0" style="color:#CBD5E1;max-width:640px;font-size:1.03rem;line-height:1.72;">
                        Upload your resume and share your portfolio with Digital Web Trackers, Dwarka Mor, New Delhi. Every shortlisted candidate hears back within 48 business hours.
                    </p>
                </div>
            </section>

            <!-- 2. APPLICATION FORM + STICKY ROLE/TRUST SIDEBAR -->
            <section id="apply-form" class="dwt-ja-wrap">
                <div class="container">
                    <div class="row g-4 align-items-start">

                        <!-- Main Form Column -->
                        <div class="col-lg-8">
                            <div class="dwt-form-card">
                                <h2 class="mb-1" style="font-size:1.7rem;font-weight:800;">Complete Your Application</h2>
                                <p class="mb-4" style="color:var(--dwt-muted);font-size:0.93rem;">Fields marked with <strong>*</strong> are required. PDF, DOC, or DOCX resumes up to 5 MB are supported.</p>

                                <?php if ($status_msg !== ''): ?>
                                    <div class="dwt-alert <?= $status_type ?>">
                                        <div>
                                            <i class="fas <?= $status_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                                            <?= $status_msg ?>
                                        </div>
                                        <?php if ($status_type === 'success' && $wa_confirm !== ''): ?>
                                            <div class="mt-3 d-flex flex-wrap gap-2">
                                                <a href="<?= htmlspecialchars($wa_confirm, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-wa" style="padding:10px 18px;font-size:13.5px;">
                                                    <i class="fab fa-whatsapp" style="font-size:17px;"></i> Notify HR on WhatsApp
                                                </a>
                                                <a href="<?= $base ?>career" class="dwt-btn" style="padding:10px 18px;font-size:13.5px;background:#FFFFFF;border:1px solid #A7F3D0;color:#065F46 !important;">
                                                    Browse More Roles
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <form action="#apply-form" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['dwt_ja_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div style="position:absolute;left:-9999px;" aria-hidden="true">
                                        <input type="text" name="company_fax" tabindex="-1" autocomplete="off">
                                    </div>

                                    <!-- Section 1: Role & Personal Info -->
                                    <div class="dwt-sec-divider">
                                        <i class="fas fa-user-circle"></i> 1. Position &amp; Personal Details
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="dwt-label" for="dwtRolePicker">Applying For Position *</label>
                                            <select id="dwtRolePicker" name="role_slug" class="dwt-select" required>
                                                <?php foreach ($dwt_roles as $rslug => $rdata): ?>
                                                    <option value="<?= htmlspecialchars($rslug, ENT_QUOTES, 'UTF-8') ?>"
                                                            data-dept="<?= htmlspecialchars($rdata['dept'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-exp="<?= htmlspecialchars($rdata['experience'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-sal="<?= htmlspecialchars($rdata['salary'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-mode="<?= htmlspecialchars($rdata['mode'], ENT_QUOTES, 'UTF-8') ?>"
                                                            <?= $selected_slug === $rslug ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($rdata['title'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($rdata['dept'], ENT_QUOTES, 'UTF-8') ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="dwt-label" for="full_name">Full Name *</label>
                                            <input type="text" id="full_name" name="full_name" class="dwt-input"
                                                   placeholder="e.g. Rohan Sharma"
                                                   value="<?= htmlspecialchars($old['full_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="dwt-label" for="email">Email Address *</label>
                                            <input type="email" id="email" name="email" class="dwt-input"
                                                   placeholder="e.g. rohan@gmail.com"
                                                   value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="dwt-label" for="phone">Phone / WhatsApp (10 digits) *</label>
                                            <input type="tel" id="phone" name="phone" class="dwt-input"
                                                   placeholder="e.g. 9876543210"
                                                   value="<?= htmlspecialchars($old['phone'], ENT_QUOTES, 'UTF-8') ?>" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="dwt-label" for="city">Current City / Location</label>
                                            <input type="text" id="city" name="city" class="dwt-input"
                                                   placeholder="e.g. Dwarka, New Delhi"
                                                   value="<?= htmlspecialchars($old['city'], ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                    </div>

                                    <!-- Section 2: Experience & Compensation -->
                                    <div class="dwt-sec-divider">
                                        <i class="fas fa-briefcase"></i> 2. Experience &amp; Expectations
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="dwt-label" for="experience">Total Experience *</label>
                                            <select id="experience" name="experience" class="dwt-select" required>
                                                <option value="">Select experience...</option>
                                                <?php
                                                $exp_opts = ['Fresher (0 – 6 Months)', '6 Months – 1 Year', '1 – 2 Years', '2 – 4 Years', '4 – 6 Years', '6+ Years'];
                                                foreach ($exp_opts as $eo):
                                                ?>
                                                    <option value="<?= htmlspecialchars($eo, ENT_QUOTES, 'UTF-8') ?>" <?= $old['experience'] === $eo ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($eo, ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="dwt-label" for="current_ctc">Current Salary (Monthly / LPA)</label>
                                            <input type="text" id="current_ctc" name="current_ctc" class="dwt-input"
                                                   placeholder="e.g. ₹32,000 / mo or Fresher"
                                                   value="<?= htmlspecialchars($old['current_ctc'], ENT_QUOTES, 'UTF-8') ?>">
                                        </div>

                                        <div class="col-md-4">
                                            <label class="dwt-label" for="expected_ctc">Expected Salary (Monthly / LPA)</label>
                                            <input type="text" id="expected_ctc" name="expected_ctc" class="dwt-input"
                                                   placeholder="e.g. ₹45,000 / mo"
                                                   value="<?= htmlspecialchars($old['expected_ctc'], ENT_QUOTES, 'UTF-8') ?>">
                                        </div>

                                        <div class="col-md-6">
                                            <label class="dwt-label" for="notice_period">Notice Period / Availability</label>
                                            <select id="notice_period" name="notice_period" class="dwt-select">
                                                <?php
                                                $np_opts = ['Immediate / 15 Days', '30 Days', '60 Days', 'Currently Serving Notice'];
                                                foreach ($np_opts as $no):
                                                ?>
                                                    <option value="<?= htmlspecialchars($no, ENT_QUOTES, 'UTF-8') ?>" <?= $old['notice_period'] === $no ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($no, ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="dwt-label" for="work_mode">Preferred Work Mode</label>
                                            <select id="work_mode" name="work_mode" class="dwt-select">
                                                <?php
                                                $wm_opts = ['On-site (Dwarka Mor)', 'Hybrid (Delhi NCR)', 'Open to Discuss'];
                                                foreach ($wm_opts as $wo):
                                                ?>
                                                    <option value="<?= htmlspecialchars($wo, ENT_QUOTES, 'UTF-8') ?>" <?= $old['work_mode'] === $wo ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($wo, ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Section 3: Resume Upload & Portfolio Links -->
                                    <div class="dwt-sec-divider">
                                        <i class="fas fa-file-upload"></i> 3. Resume &amp; Portfolio Links
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="dwt-label">Upload Resume (PDF, DOC, DOCX — Max 5 MB) *</label>
                                            <div class="dwt-dropzone" id="dwtDropzone">
                                                <input type="file" name="resume_file" id="dwtResumeInput" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                                                <div class="dwt-dz-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                                                <strong class="d-block" style="font-size:15px;color:var(--dwt-text);">Click to upload or drag &amp; drop your resume</strong>
                                                <small style="color:var(--dwt-muted);font-size:12.5px;">Accepted formats: PDF, DOC, DOCX (up to 5 MB)</small>
                                            </div>
                                            <div class="dwt-file-pill" id="dwtFilePill">
                                                <span><i class="fas fa-file-pdf me-2"></i><span id="dwtFileName"></span></span>
                                                <button type="button" class="dwt-file-clear" id="dwtFileClear">Remove &times;</button>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="dwt-label" for="portfolio_url">Portfolio / GitHub / Live Work URL</label>
                                            <input type="url" id="portfolio_url" name="portfolio_url" class="dwt-input"
                                                   placeholder="https://github.com/username or live site"
                                                   value="<?= htmlspecialchars($old['portfolio_url'], ENT_QUOTES, 'UTF-8') ?>">
                                        </div>

                                        <div class="col-md-6">
                                            <label class="dwt-label" for="linkedin_url">LinkedIn Profile URL</label>
                                            <input type="url" id="linkedin_url" name="linkedin_url" class="dwt-input"
                                                   placeholder="https://linkedin.com/in/username"
                                                   value="<?= htmlspecialchars($old['linkedin_url'], ENT_QUOTES, 'UTF-8') ?>">
                                        </div>

                                        <div class="col-12">
                                            <label class="dwt-label" for="cover_letter">Brief Introduction / Key Projects</label>
                                            <textarea id="cover_letter" name="cover_letter" rows="4" class="dwt-textarea"
                                                      placeholder="Tell us about your key skills, tools you work with, or links to 2–3 recent projects you are proud of..."><?= htmlspecialchars($old['cover_letter'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                        </div>

                                        <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
                                            <button type="submit" name="dwt_job_apply_submit" class="dwt-btn dwt-btn-primary">
                                                Submit Application <i class="fas fa-paper-plane"></i>
                                            </button>
                                            <span style="font-size:12.5px;color:var(--dwt-muted);">
                                                <i class="fas fa-lock me-1" style="color:#16A34A;"></i> Your resume stays 100% confidential with our HR team.
                                            </span>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Right Sticky Role Summary & HR Trust Panel -->
                        <aside class="col-lg-4">
                            <div class="dwt-sticky">
                                <!-- Live Selected Role Card -->
                                <div class="dwt-role-preview">
                                    <span style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#38BDF8;" id="dwtPreviewDept">
                                        <?= htmlspecialchars($active_role_info['dept'], ENT_QUOTES, 'UTF-8') ?> Team
                                    </span>
                                    <h3 class="text-white mt-1 mb-2" style="font-size:1.35rem;font-weight:800;" id="dwtPreviewTitle">
                                        <?= htmlspecialchars($active_role_info['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>

                                    <ul class="dwt-rp-list">
                                        <li><i class="fas fa-map-marker-alt"></i> <span><?= htmlspecialchars($office_addr, ENT_QUOTES, 'UTF-8') ?></span></li>
                                        <li><i class="fas fa-briefcase"></i> <span id="dwtPreviewExp"><?= htmlspecialchars($active_role_info['experience'], ENT_QUOTES, 'UTF-8') ?></span></li>
                                        <li><i class="fas fa-rupee-sign"></i> <span id="dwtPreviewSal"><?= htmlspecialchars($active_role_info['salary'], ENT_QUOTES, 'UTF-8') ?></span></li>
                                        <li><i class="fas fa-laptop-house"></i> <span id="dwtPreviewMode"><?= htmlspecialchars($active_role_info['mode'], ENT_QUOTES, 'UTF-8') ?></span></li>
                                    </ul>

                                    <div class="mt-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.1);">
                                        <a href="<?= $base ?>career" style="font-size:13.5px;font-weight:700;color:#A5B4FC;text-decoration:none;">
                                            <i class="fas fa-arrow-left me-1"></i> View All Open Roles
                                        </a>
                                    </div>
                                </div>

                                <!-- Why Join DWT -->
                                <div class="dwt-trust-box">
                                    <h4 style="font-size:1.08rem;font-weight:800;margin-bottom:4px;">Why Build Your Career Here?</h4>
                                    <small style="color:var(--dwt-muted);font-size:12.5px;">Trusted Delhi NCR agency since 2013</small>
                                    <ul class="dwt-trust-list">
                                        <li><i class="fas fa-check-circle"></i> <span>100% on-time salary credit + performance bonuses</span></li>
                                        <li><i class="fas fa-check-circle"></i> <span>Hands-on ownership of real live client builds</span></li>
                                        <li><i class="fas fa-check-circle"></i> <span>Fast 48-hour HR screening &amp; transparent interview feedback</span></li>
                                        <li><i class="fas fa-check-circle"></i> <span>Convenient Dwarka Mor Metro connectivity</span></li>
                                    </ul>
                                </div>

                                <!-- Direct HR Helpdesk -->
                                <div class="dwt-trust-box mb-0" style="background:linear-gradient(135deg,#F8FAFF,#EEF2FF);border-color:rgba(99,56,246,0.2);">
                                    <h4 style="font-size:1.05rem;font-weight:800;margin-bottom:10px;">HR Helpdesk</h4>
                                    <div style="font-size:13.5px;color:var(--dwt-muted);display:grid;gap:8px;margin-bottom:16px;">
                                        <div><i class="fas fa-phone-alt me-2" style="color:var(--dwt-primary);"></i> <a href="tel:+91<?= htmlspecialchars($phone_10, ENT_QUOTES, 'UTF-8') ?>" style="color:var(--dwt-text);font-weight:700;text-decoration:none;"><?= htmlspecialchars($display_phone, ENT_QUOTES, 'UTF-8') ?></a></div>
                                        <div><i class="fas fa-envelope me-2" style="color:var(--dwt-primary);"></i> <a href="mailto:<?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?>" style="color:var(--dwt-text);font-weight:600;text-decoration:none;"><?= htmlspecialchars($email_addr, ENT_QUOTES, 'UTF-8') ?></a></div>
                                        <div><i class="fas fa-clock me-2" style="color:var(--dwt-primary);"></i> <?= htmlspecialchars($work_hours, ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                    <a href="<?= htmlspecialchars($wa_hr_help, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="dwt-btn dwt-btn-wa w-100" style="padding:11px 16px;font-size:13.5px;">
                                        <i class="fab fa-whatsapp" style="font-size:17px;"></i> Message HR on WhatsApp
                                    </a>
                                </div>
                            </div>
                        </aside>

                    </div>
                </div>
            </section>

        </main>

        <?php include_once __DIR__ . '/includes/footer.php'; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Live Role Summary Sync when user changes dropdown
            const rolePicker = document.getElementById('dwtRolePicker');
            const pDept = document.getElementById('dwtPreviewDept');
            const pTitle = document.getElementById('dwtPreviewTitle');
            const pExp = document.getElementById('dwtPreviewExp');
            const pSal = document.getElementById('dwtPreviewSal');
            const pMode = document.getElementById('dwtPreviewMode');

            rolePicker?.addEventListener('change', () => {
                const opt = rolePicker.options[rolePicker.selectedIndex];
                if (!opt) return;
                if (pDept) pDept.textContent = (opt.getAttribute('data-dept') || 'General') + ' Team';
                if (pTitle) pTitle.textContent = opt.textContent.replace(/\s*\([^)]*\)\s*$/, '');
                if (pExp) pExp.textContent = opt.getAttribute('data-exp') || '';
                if (pSal) pSal.textContent = opt.getAttribute('data-sal') || '';
                if (pMode) pMode.textContent = opt.getAttribute('data-mode') || '';
            });

            // 2. Drag & Drop Resume Picker Preview
            const dropzone = document.getElementById('dwtDropzone');
            const fileInput = document.getElementById('dwtResumeInput');
            const filePill = document.getElementById('dwtFilePill');
            const fileName = document.getElementById('dwtFileName');
            const fileClear = document.getElementById('dwtFileClear');

            const showFile = (file) => {
                if (!file) return;
                const sizeKB = (file.size / 1024).toFixed(0);
                const sizeText = file.size >= 1048576 ? (file.size / 1048576).toFixed(2) + ' MB' : sizeKB + ' KB';
                if (fileName) fileName.textContent = file.name + ' (' + sizeText + ')';
                filePill?.classList.add('show');
            };

            fileInput?.addEventListener('change', () => {
                if (fileInput.files && fileInput.files[0]) {
                    showFile(fileInput.files[0]);
                }
            });

            fileClear?.addEventListener('click', () => {
                if (fileInput) fileInput.value = '';
                filePill?.classList.remove('show');
            });

            ['dragenter', 'dragover'].forEach(evt => {
                dropzone?.addEventListener(evt, (e) => {
                    e.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(evt => {
                dropzone?.addEventListener(evt, () => {
                    dropzone.classList.remove('is-dragover');
                });
            });
        });
    </script>
</body>

</html>
