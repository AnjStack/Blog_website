<?php
/**
 * BlogSphere CMS - About Us Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = "About Us | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<section class="py-5 gradient-bg text-white">
    <div class="container text-center">
        <h1 class="display-4 fw-extrabold mb-2">Empowering Developers Worldwide</h1>
        <p class="fs-5 opacity-90 mb-0">Learn more about BlogSphere CMS mission, technology standards, and team.</p>
    </div>
</section>

<div class="container py-5">
    <div class="row align-items-center g-5 mb-5">
        <div class="col-lg-6" data-aos="fade-right">
            <span class="text-primary fw-bold text-uppercase small tracking-wider">Our Core Mission</span>
            <h2 class="display-6 fw-bold mb-4 text-dark dark-text-light">Delivering High Performance Web Content &amp; Software Engineering Insights</h2>
            <p class="text-muted leading-relaxed mb-4">
                BlogSphere CMS was built to showcase clean, lightweight, highly secure native PHP 8+ architecture combined with modern Bootstrap 5 UI/UX standards. We believe web publishing platforms should be lightning fast, accessible, and enjoyable for both readers and authors.
            </p>
            <div class="row g-3">
                <div class="col-6">
                    <div class="p-3 bg-light-subtle rounded-3 border-start border-4 border-primary">
                        <h3 class="fw-bold mb-0 text-primary">100%</h3>
                        <small class="text-muted fw-semibold">PDO Native Security</small>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 bg-light-subtle rounded-3 border-start border-4 border-warning">
                        <h3 class="fw-bold mb-0 text-warning">0.2s</h3>
                        <small class="text-muted fw-semibold">Average Page Load</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6" data-aos="fade-left">
            <div class="rounded-4 overflow-hidden shadow-xl border border-light-subtle">
                <img src="<?= BASE_URL ?>assets/images/default-post.jpg" alt="About BlogSphere" class="img-fluid w-100 object-fit-cover" style="max-height: 400px;">
            </div>
        </div>
    </div>

    <!-- Features Highlights -->
    <div class="row g-4 mb-5">
        <div class="col-md-4" data-aos="fade-up">
            <div class="card border-0 glassmorphism p-4 rounded-4 shadow-sm text-center h-100">
                <div class="icon-circle bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                    <i class="fas fa-shield-alt fs-4"></i>
                </div>
                <h5 class="fw-bold text-dark dark-text-light">Security First</h5>
                <p class="text-muted small mb-0">Built-in OWASP defenses including PDO prepared statements, XSS HTML escaping, CSRF tokens, and session fixation guards.</p>
            </div>
        </div>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
            <div class="card border-0 glassmorphism p-4 rounded-4 shadow-sm text-center h-100">
                <div class="icon-circle bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                    <i class="fas fa-bolt fs-4"></i>
                </div>
                <h5 class="fw-bold text-dark dark-text-light">Framework-Free Speed</h5>
                <p class="text-muted small mb-0">No heavy framework bloat. Pure native PHP 8+ execution ensures instantaneous rendering and minimal server memory usage.</p>
            </div>
        </div>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
            <div class="card border-0 glassmorphism p-4 rounded-4 shadow-sm text-center h-100">
                <div class="icon-circle bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                    <i class="fas fa-palette fs-4"></i>
                </div>
                <h5 class="fw-bold text-dark dark-text-light">Premium UX &amp; Dark Mode</h5>
                <p class="text-muted small mb-0">Glassmorphism card effects, smooth AOS animations, dynamic reading progress bar, and instant light/dark mode theme persistence.</p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
