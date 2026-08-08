<?php
/**
 * BlogSphere CMS - Terms & Conditions Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = "Terms & Conditions | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<section class="py-5 gradient-bg text-white text-center">
    <div class="container">
        <h1 class="display-4 fw-extrabold mb-2">Terms &amp; Conditions</h1>
        <p class="fs-5 opacity-90 mb-0">Last updated: August 2026</p>
    </div>
</section>

<div class="container py-5">
    <div class="card border-0 glassmorphism rounded-4 p-4 p-md-5 shadow-sm text-dark dark-text-light">
        <h4 class="fw-bold text-primary mb-3">1. Acceptable Use</h4>
        <p class="text-muted leading-relaxed mb-4">By accessing BlogSphere CMS, you agree not to submit malicious code, engage in spamming, or attempt unauthorized administrative access to our server or database systems.</p>

        <h4 class="fw-bold text-primary mb-3">2. Intellectual Property</h4>
        <p class="text-muted leading-relaxed mb-4">All content, tutorials, logo designs, and custom scripts published on BlogSphere CMS are protected by copyright law. Code snippets provided in articles may be used for educational and personal projects.</p>

        <h4 class="fw-bold text-primary mb-3">3. User Comments</h4>
        <p class="text-muted leading-relaxed mb-4">Users are responsible for the comments they post. BlogSphere CMS administrators reserve the right to edit, decline, or remove any comment deemed offensive, abusive, or spam.</p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
