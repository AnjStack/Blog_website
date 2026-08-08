<?php
/**
 * BlogSphere CMS - Admin Top Navigation Bar
 */

require_once dirname(__DIR__, 2) . '/includes/config.php';
$user_data = $user_data ?? get_current_user_data() ?? ['avatar' => 'default-avatar.png', 'full_name' => 'Admin User'];
?>

<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom px-4 py-3 sticky-top shadow-sm">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold text-secondary fs-5 mb-0">Control Panel</span>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <a href="<?= BASE_URL ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                <i class="fas fa-external-link-alt me-1"></i>View Live Website
            </a>
            <div class="vr"></div>
            <div class="d-flex align-items-center gap-2">
                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($user_data['avatar']) ?>" class="rounded-circle border" width="34" height="34" style="object-fit: cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-avatar.png';">
                <span class="fw-semibold small text-dark"><?= sanitize($user_data['full_name']) ?></span>
            </div>
        </div>
    </div>
</nav>

<!-- Admin Flash Notification -->
<?php if (isset($_SESSION['flash_message'])): ?>
    <div class="container-fluid px-4 pt-3">
        <div class="alert alert-<?= $_SESSION['flash_message']['type'] ?> alert-dismissible fade show shadow-sm rounded-3 border-0 d-flex align-items-center" role="alert">
            <i class="fas fa-info-circle fs-5 me-2"></i>
            <div><?= sanitize($_SESSION['flash_message']['text']) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
    <?php unset($_SESSION['flash_message']); ?>
<?php endif; ?>
