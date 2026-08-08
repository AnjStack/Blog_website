<?php
/**
 * BlogSphere CMS - Privacy Policy Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = "Privacy Policy | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<section class="py-5 gradient-bg text-white text-center">
    <div class="container">
        <h1 class="display-4 fw-extrabold mb-2">Privacy Policy</h1>
        <p class="fs-5 opacity-90 mb-0">Last updated: August 2026</p>
    </div>
</section>

<div class="container py-5">
    <div class="card border-0 glassmorphism rounded-4 p-4 p-md-5 shadow-sm text-dark dark-text-light">
        <h4 class="fw-bold text-primary mb-3">1. Information We Collect</h4>
        <p class="text-muted leading-relaxed mb-4">When you visit BlogSphere CMS, subscribe to our newsletter, or submit comments and contact requests, we collect personal information such as your name and email address. We also collect non-personal analytics like browser type and IP address for security logging.</p>

        <h4 class="fw-bold text-primary mb-3">2. How We Use Your Data</h4>
        <p class="text-muted leading-relaxed mb-4">Your information is used solely to deliver articles, process newsletter subscriptions, respond to your inquiries, and maintain security on our platform. We never sell or share your personal data with third-party marketers.</p>

        <h4 class="fw-bold text-primary mb-3">3. Cookies &amp; Storage</h4>
        <p class="text-muted leading-relaxed mb-4">We use browser local storage and essential session cookies to remember your Light/Dark mode preference and secure user authentication sessions.</p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
