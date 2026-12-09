<?php
ob_start();
include_once(__DIR__ . '/conn/config.php');
while (ob_get_level() > 0) {
    ob_end_clean();
}

if (defined('BASE_URL') && trim(BASE_URL) !== '') {
    $base = rtrim(BASE_URL, '/') . '/';
} else {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $base   = $scheme . '://' . $host . ($dir !== '' ? $dir . '/' : '/');
}

header('Content-Type: text/plain; charset=UTF-8');

echo "User-agent: *\n";
echo "Disallow: /admin/\n";
echo "Disallow: /conn/\n";
echo "Disallow: /util/\n";
echo "Disallow: /includes/\n";
echo "Disallow: /ajax/\n";
echo "Allow: /\n\n";
echo "Sitemap: " . $base . "sitemap.xml\n";
