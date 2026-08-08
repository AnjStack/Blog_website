<?php
/**
 * BlogSphere CMS - Global Header Template
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// Default Meta Properties if not set by individual page
$page_title = $page_title ?? get_setting('site_title', 'BlogSphere CMS') . ' | ' . get_setting('site_tagline', 'Insights & Modern Web Engineering');
$meta_desc  = $meta_desc ?? get_setting('site_description', 'BlogSphere CMS is a premier dynamic blogging platform dedicated to modern web development and software engineering.');
$meta_keys  = $meta_keys ?? get_setting('site_keywords', 'PHP, MySQL, Web Development, Bootstrap 5, AI, Cyber Security');
$og_image   = $og_image ?? BASE_URL . 'assets/images/default-og.jpg';
$og_url     = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($page_title) ?></title>

    <!-- Meta Description & SEO -->
    <meta name="description" content="<?= sanitize($meta_desc) ?>">
    <meta name="keywords" content="<?= sanitize($meta_keys) ?>">
    <meta name="author" content="BlogSphere Team">
    <link rel="canonical" href="<?= sanitize($og_url) ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= sanitize($og_url) ?>">
    <meta property="og:title" content="<?= sanitize($page_title) ?>">
    <meta property="og:description" content="<?= sanitize($meta_desc) ?>">
    <meta property="og:image" content="<?= sanitize($og_image) ?>">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= sanitize($page_title) ?>">
    <meta name="twitter:description" content="<?= sanitize($meta_desc) ?>">
    <meta name="twitter:image" content="<?= sanitize($og_image) ?>">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">

    <!-- AOS Animation CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">

    <!-- Custom Style CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= time() ?>">

    <!-- Global Base URL JS Variable -->
    <script>const BASE_URL = '<?= BASE_URL ?>';</script>

    <!-- Schema.org JSON-LD Markup -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebSite",
      "name": "BlogSphere CMS",
      "url": "<?= BASE_URL ?>",
      "description": "<?= sanitize($meta_desc) ?>",
      "potentialAction": {
        "@type": "SearchAction",
        "target": "<?= BASE_URL ?>search.php?q={search_term_string}",
        "query-input": "required name=search_term_string"
      }
    }
    </script>
</head>
<body>
    <!-- Top Reading Progress Line (Visible on Blog pages) -->
    <div id="reading-progress-bar"></div>

    <!-- Page Loading Animation Overlay -->
    <div id="page-loader">
        <div class="loader-spinner"></div>
    </div>
