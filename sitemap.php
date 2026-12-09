<?php
// Start output buffering so any accidental whitespace/warnings from includes cannot corrupt XML
ob_start();

include_once(__DIR__ . '/conn/config.php');
include_once(__DIR__ . '/util/function.php');

// Clear any buffered noise from included config/function files
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Resolve clean Base URL (auto-detects fallback if BASE_URL not set)
if (defined('BASE_URL') && trim(BASE_URL) !== '') {
    $base = rtrim(BASE_URL, '/') . '/';
} else {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $base   = $scheme . '://' . $host . ($dir !== '' ? $dir . '/' : '/');
}

$db = $conn ?? ($con ?? ($mysqli ?? null));

function dwt_xml_escape($str) {
    return htmlspecialchars((string)$str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function dwt_format_lastmod($date_val = null, $fallback_file = null) {
    if (!empty($date_val) && $date_val !== '0000-00-00' && $date_val !== '0000-00-00 00:00:00') {
        $ts = strtotime((string)$date_val);
        if ($ts !== false && $ts > 0) {
            return date('Y-m-d', $ts);
        }
    }
    if ($fallback_file && file_exists($fallback_file)) {
        return date('Y-m-d', filemtime($fallback_file));
    }
    return date('Y-m-d');
}

$urls = [];
$seen = [];

$add_url = function ($loc, $lastmod, $changefreq, $priority) use (&$urls, &$seen) {
    $loc = trim($loc);
    if ($loc === '' || isset($seen[$loc])) {
        return;
    }
    $seen[$loc] = true;
    $urls[] = [
        'loc'        => $loc,
        'lastmod'    => $lastmod,
        'changefreq' => $changefreq,
        'priority'   => $priority
    ];
};

// =========================================================================
// 1. CORE STATIC PAGES (ALL NEW CLEAN EXTENSIONLESS URLS)
// =========================================================================
$core_pages = [
    ['path' => '',                   'file' => 'index.php',              'freq' => 'daily',   'prio' => '1.0'],
    ['path' => 'about',              'file' => 'about.php',              'freq' => 'monthly', 'prio' => '0.9'],
    ['path' => 'services',           'file' => 'our-services.php',       'freq' => 'weekly',  'prio' => '0.95'],
    ['path' => 'portfolio',          'file' => 'portfolio.php',          'freq' => 'weekly',  'prio' => '0.9'],
    ['path' => 'blog',               'file' => 'blog.php',               'freq' => 'daily',   'prio' => '0.9'],
    ['path' => 'contact',            'file' => 'contact.php',            'freq' => 'monthly', 'prio' => '0.9'],
    ['path' => 'why-choose-us',      'file' => 'why-choose-us.php',      'freq' => 'monthly', 'prio' => '0.85'],
    ['path' => 'faq',                'file' => 'faq.php',                'freq' => 'monthly', 'prio' => '0.8'],
    ['path' => 'career',             'file' => 'career.php',             'freq' => 'weekly',  'prio' => '0.8'],
    ['path' => 'job-apply',          'file' => 'job-apply.php',          'freq' => 'monthly', 'prio' => '0.6', 'optional' => true],
    ['path' => 'payment',            'file' => 'payment.php',            'freq' => 'monthly', 'prio' => '0.7'],
    ['path' => 'privacy-policy',     'file' => 'privacy-policy.php',     'freq' => 'yearly',  'prio' => '0.4'],
    ['path' => 'term-and-condition', 'file' => 'term-and-condition.php', 'freq' => 'yearly',  'prio' => '0.4'],
];

foreach ($core_pages as $pg) {
    $disk_file = __DIR__ . '/' . $pg['file'];
    if (!empty($pg['optional']) && !file_exists($disk_file)) {
        continue;
    }
    $loc = $pg['path'] === '' ? $base : ($base . $pg['path']);
    $add_url($loc, dwt_format_lastmod(null, $disk_file), $pg['freq'], $pg['prio']);
}

// =========================================================================
// 2. DYNAMIC SERVICES (/service/{slug}) — FROM `services` TABLE (FALLBACK `products`)
// =========================================================================
$loaded_services = false;

if ($db instanceof mysqli) {
    $chk_s = @$db->query("SHOW TABLES LIKE 'services'");
    if ($chk_s && $chk_s->num_rows > 0) {
        $s_res = @$db->query("SELECT slug_url, updated_at, created_at FROM services WHERE status = 1 AND slug_url IS NOT NULL AND slug_url != '' ORDER BY is_featured DESC, display_order ASC, id ASC");
        if ($s_res && $s_res->num_rows > 0) {
            $loaded_services = true;
            while ($row = $s_res->fetch_assoc()) {
                $slug = trim($row['slug_url'], " \t\n\r\0\x0B/");
                if ($slug === '') continue;
                $lastmod = dwt_format_lastmod($row['updated_at'] ?: $row['created_at'], __DIR__ . '/service-details.php');
                $add_url($base . 'service/' . rawurlencode($slug), $lastmod, 'weekly', '0.85');
            }
        }
    }

    // Fallback to `products` table if `services` table hasn't been imported yet
    if (!$loaded_services) {
        $p_res = @$db->query("SELECT slug_url, added_on FROM products WHERE status = 1 AND slug_url IS NOT NULL AND slug_url != '' ORDER BY trending DESC, id ASC");
        if ($p_res && $p_res->num_rows > 0) {
            while ($row = $p_res->fetch_assoc()) {
                $slug = trim($row['slug_url'], " \t\n\r\0\x0B/");
                if ($slug === '') continue;
                $lastmod = dwt_format_lastmod($row['added_on'] ?? null, __DIR__ . '/service-details.php');
                $add_url($base . 'service/' . rawurlencode($slug), $lastmod, 'weekly', '0.85');
            }
        }
    }
}

// =========================================================================
// 3. DYNAMIC PUBLISHED BLOG POSTS (/blog/{slug}) — FROM `blogs` TABLE
// =========================================================================
if ($db instanceof mysqli) {
    $b_res = @$db->query("SELECT title, slug_url, updated_at, created_at FROM blogs WHERE status = 'published' AND slug_url IS NOT NULL AND slug_url != '' ORDER BY created_at DESC, id DESC");
    if ($b_res && $b_res->num_rows > 0) {
        while ($row = $b_res->fetch_assoc()) {
            if (stripos($row['title'] ?? '', 'garden pipe') !== false) {
                continue;
            }
            $slug = trim($row['slug_url'], " \t\n\r\0\x0B/");
            if ($slug === '') continue;
            $lastmod = dwt_format_lastmod($row['updated_at'] ?: $row['created_at'], __DIR__ . '/blog-single.php');
            $add_url($base . 'blog/' . rawurlencode($slug), $lastmod, 'weekly', '0.80');
        }
    }
}

// =========================================================================
// 4. CAREER ROLE DETAIL PAGES (/career/{role})
// =========================================================================
if (file_exists(__DIR__ . '/career-single.php')) {
    $career_roles = [
        'ui-ux-product-designer',
        'digital-marketer',
        'web-developer',
        'support-engineer',
        'web-designer',
        'app-developer'
    ];
    $career_lastmod = dwt_format_lastmod(null, __DIR__ . '/career-single.php');
    foreach ($career_roles as $role_slug) {
        $add_url($base . 'career/' . $role_slug, $career_lastmod, 'weekly', '0.70');
    }
}

// Send Proper XML Headers
header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex, follow');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
if (file_exists(__DIR__ . '/sitemap-style.xsl')) {
    echo '<?xml-stylesheet type="text/xsl" href="' . dwt_xml_escape($base . 'sitemap-style.xsl') . '"?>' . "\n";
}
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($urls as $u) {
    echo "  <url>\n";
    echo "    <loc>" . dwt_xml_escape($u['loc']) . "</loc>\n";
    echo "    <lastmod>" . dwt_xml_escape($u['lastmod']) . "</lastmod>\n";
    echo "    <changefreq>" . dwt_xml_escape($u['changefreq']) . "</changefreq>\n";
    echo "    <priority>" . dwt_xml_escape($u['priority']) . "</priority>\n";
    echo "  </url>\n";
}

echo "</urlset>\n";
