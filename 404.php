<?php
/**
 * BlogSphere CMS - Custom 404 Error Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = "404 - Page Not Found | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-lg-6" data-aos="zoom-in">
            <div class="card border-0 glassmorphism rounded-4 p-5 shadow-lg">
                <span class="display-1 fw-extrabold text-primary mb-2">404</span>
                <h2 class="fw-bold mb-3 text-dark dark-text-light">Oops! Page Not Found</h2>
                <p class="text-muted mb-4">The page or article you are looking for might have been removed, renamed, or is temporarily unavailable.</p>
                <form action="<?= BASE_URL ?>search.php" method="GET" class="position-relative mb-4">
                    <input type="text" name="q" class="form-control rounded-pill px-4 py-2 border-0 bg-light-subtle shadow-sm" placeholder="Search for another topic..." required>
                    <button type="submit" class="btn btn-primary rounded-circle position-absolute end-0 top-50 translate-middle-y me-1 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
                <div>
                    <a href="<?= BASE_URL ?>" class="btn btn-primary rounded-pill px-4 py-2 fw-bold"><i class="fas fa-home me-2"></i>Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
