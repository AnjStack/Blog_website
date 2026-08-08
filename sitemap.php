<?php
/**
 * BlogSphere CMS - Dynamic XML Sitemap Generator
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

header("Content-Type: application/xml; charset=utf-8");

$db = Database::getInstance();

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Static Main Pages -->
    <url>
        <loc><?= BASE_URL ?></loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?= BASE_URL ?>blogs.php</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?= BASE_URL ?>about.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>
    <url>
        <loc><?= BASE_URL ?>contact.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>

    <!-- Dynamic Category Pages -->
    <?php
    $categories = $db->query("SELECT slug FROM categories")->fetchAll();
    foreach ($categories as $cat):
    ?>
    <url>
        <loc><?= BASE_URL ?>category.php?slug=<?= urlencode($cat['slug']) ?></loc>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    <?php endforeach; ?>

    <!-- Dynamic Blog Posts -->
    <?php
    $posts = $db->query("SELECT slug, updated_at FROM posts WHERE status = 'published'")->fetchAll();
    foreach ($posts as $p):
    ?>
    <url>
        <loc><?= BASE_URL ?>blog.php?slug=<?= urlencode($p['slug']) ?></loc>
        <lastmod><?= date('Y-m-d', strtotime($p['updated_at'])) ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <?php endforeach; ?>
</urlset>
