<?php
/**
 * BlogSphere CMS - Global Footer Component
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

$site_title = get_setting('site_title', 'BlogSphere CMS');
$site_desc  = get_setting('site_description', 'Insights, Tutorials & Modern Web Engineering');
$email      = get_setting('contact_email', 'contact@blogsphere.com');
$phone      = get_setting('contact_phone', '+1 (800) 555-0199');
$address    = get_setting('contact_address', 'Silicon Valley, CA, United States');

$fb_url     = get_setting('facebook_url', '#');
$tw_url     = get_setting('twitter_url', '#');
$gh_url     = get_setting('github_url', '#');
$li_url     = get_setting('linkedin_url', '#');
?>

<footer class="footer-section bg-secondary text-white pt-5 pb-3 mt-5 position-relative">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary-subtle">
            <!-- Col 1: About -->
            <div class="col-lg-4 col-md-6">
                <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-white fs-4 mb-3" href="<?= BASE_URL ?>">
                    <div class="brand-icon bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fas fa-cubes"></i>
                    </div>
                    <span><?= sanitize($site_title) ?></span>
                </a>
                <p class="text-light opacity-75 small mb-4 pe-lg-3">
                    <?= sanitize($site_desc) ?>
                </p>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= sanitize($fb_url) ?>" class="social-icon rounded-circle bg-dark-subtle text-white d-flex align-items-center justify-content-center" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="<?= sanitize($tw_url) ?>" class="social-icon rounded-circle bg-dark-subtle text-white d-flex align-items-center justify-content-center" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="<?= sanitize($gh_url) ?>" class="social-icon rounded-circle bg-dark-subtle text-white d-flex align-items-center justify-content-center" title="GitHub"><i class="fab fa-github"></i></a>
                    <a href="<?= sanitize($li_url) ?>" class="social-icon rounded-circle bg-dark-subtle text-white d-flex align-items-center justify-content-center" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>

            <!-- Col 2: Quick Links -->
            <div class="col-lg-2 col-md-6">
                <h6 class="fw-bold text-white mb-3 text-uppercase border-bottom border-primary border-2 pb-2 d-inline-block">Quick Links</h6>
                <ul class="list-unstyled d-flex flex-column gap-2 small">
                    <li><a href="<?= BASE_URL ?>" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-angle-right me-2 text-primary"></i>Home</a></li>
                    <li><a href="<?= BASE_URL ?>blogs.php" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-angle-right me-2 text-primary"></i>All Blogs</a></li>
                    <li><a href="<?= BASE_URL ?>about.php" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-angle-right me-2 text-primary"></i>About Us</a></li>
                    <li><a href="<?= BASE_URL ?>contact.php" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-angle-right me-2 text-primary"></i>Contact</a></li>
                    <li><a href="<?= BASE_URL ?>privacy-policy.php" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-angle-right me-2 text-primary"></i>Privacy Policy</a></li>
                    <li><a href="<?= BASE_URL ?>terms.php" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-angle-right me-2 text-primary"></i>Terms & Conditions</a></li>
                    <li><a href="<?= BASE_URL ?>admin/login.php" class="text-warning opacity-90 text-decoration-none hover-white fw-semibold"><i class="fas fa-user-shield me-2"></i>Admin Login</a></li>
                </ul>
            </div>

            <!-- Col 3: Categories -->
            <div class="col-lg-3 col-md-6">
                <h6 class="fw-bold text-white mb-3 text-uppercase border-bottom border-primary border-2 pb-2 d-inline-block">Top Topics</h6>
                <ul class="list-unstyled d-flex flex-column gap-2 small">
                    <li><a href="<?= BASE_URL ?>category.php?slug=php" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-code me-2 text-warning"></i>PHP 8+ Architecture</a></li>
                    <li><a href="<?= BASE_URL ?>category.php?slug=artificial-intelligence" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-robot me-2 text-warning"></i>Artificial Intelligence</a></li>
                    <li><a href="<?= BASE_URL ?>category.php?slug=cyber-security" class="text-light opacity-75 text-decoration-none hover-white"><i class="fas fa-shield-alt me-2 text-warning"></i>Cyber Security & Hardening</a></li>
                    <li><a href="<?= BASE_URL ?>category.php?slug=javascript" class="text-light opacity-75 text-decoration-none hover-white"><i class="fab fa-js me-2 text-warning"></i>Vanilla JavaScript & ES6+</a></li>
                    <li><a href="<?= BASE_URL ?>category.php?slug=bootstrap" class="text-light opacity-75 text-decoration-none hover-white"><i class="fab fa-bootstrap me-2 text-warning"></i>Bootstrap 5 UI Design</a></li>
                </ul>
            </div>

            <!-- Col 4: Contact Info -->
            <div class="col-lg-3 col-md-6">
                <h6 class="fw-bold text-white mb-3 text-uppercase border-bottom border-primary border-2 pb-2 d-inline-block">Contact Info</h6>
                <ul class="list-unstyled d-flex flex-column gap-2 small text-light opacity-75">
                    <li class="d-flex align-items-start gap-2">
                        <i class="fas fa-map-marker-alt text-primary mt-1"></i>
                        <span><?= sanitize($address) ?></span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="fas fa-envelope text-primary"></i>
                        <a href="mailto:<?= sanitize($email) ?>" class="text-light text-decoration-none"><?= sanitize($email) ?></a>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="fas fa-phone-alt text-primary"></i>
                        <span><?= sanitize($phone) ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Copyright & Legal -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 small text-light opacity-75">
            <p class="mb-2 mb-md-0">&copy; <?= date('Y') ?> <strong><?= sanitize($site_title) ?></strong>. All rights reserved.</p>
            <div class="d-flex gap-3 align-items-center">
                <a href="<?= BASE_URL ?>sitemap.php" class="text-light text-decoration-none">XML Sitemap</a>
                <span>•</span>
                <a href="<?= BASE_URL ?>privacy-policy.php" class="text-light text-decoration-none">Privacy</a>
                <span>•</span>
                <a href="<?= BASE_URL ?>terms.php" class="text-light text-decoration-none">Terms</a>
                <span>•</span>
                <a href="<?= BASE_URL ?>admin/login.php" class="text-warning text-decoration-none fw-semibold"><i class="fas fa-user-shield me-1"></i>Admin Portal</a>
            </div>
        </div>
    </div>
</footer>

<!-- Scroll-To-Top Button -->
<button type="button" id="scroll-to-top" class="btn btn-primary rounded-circle shadow-lg position-fixed end-0 bottom-0 me-4 mb-4 d-none align-items-center justify-content-center" style="width: 46px; height: 46px; z-index: 1050;" title="Back to Top">
    <i class="fas fa-arrow-up fs-5"></i>
</button>

<!-- Bootstrap 5 Bundle with Popper -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>

<!-- AOS Animation JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>

<!-- Custom Main JS -->
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
