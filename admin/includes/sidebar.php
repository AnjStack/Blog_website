<?php
/**
 * BlogSphere CMS - Admin Sidebar Component
 */

$current_admin_page = basename($_SERVER['PHP_SELF']);
$user_data = $user_data ?? get_current_user_data() ?? ['avatar' => 'default-avatar.png', 'full_name' => 'Admin User', 'role' => 'admin'];

// Count Pending Comments for Notification Badge
$db = Database::getInstance();
$pending_comments_cnt = (int)$db->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
?>

<aside class="admin-sidebar p-3 d-flex flex-column justify-content-between shadow-lg">
    <div>
        <!-- Brand Title -->
        <a href="<?= BASE_URL ?>admin/index.php" class="d-flex align-items-center gap-2 text-white text-decoration-none px-2 py-3 mb-3 border-bottom border-secondary">
            <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                <i class="fas fa-shield-alt fs-5"></i>
            </div>
            <span class="fw-bold fs-5">Blog<span class="text-primary">Sphere</span> Admin</span>
        </a>

        <!-- Navigation Links -->
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin/index.php" class="nav-link <?= $current_admin_page === 'index.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt me-3"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin/blogs.php" class="nav-link <?= in_array($current_admin_page, ['blogs.php', 'blog-add.php', 'blog-edit.php']) ? 'active' : '' ?>">
                    <i class="fas fa-newspaper me-3"></i>Manage Blogs
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin/categories.php" class="nav-link <?= $current_admin_page === 'categories.php' ? 'active' : '' ?>">
                    <i class="fas fa-folder me-3"></i>Categories
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin/comments.php" class="nav-link <?= $current_admin_page === 'comments.php' ? 'active' : '' ?> d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-comments me-3"></i>Comments</span>
                    <?php if ($pending_comments_cnt > 0): ?>
                        <span class="badge bg-warning text-dark rounded-pill"><?= $pending_comments_cnt ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin/users.php" class="nav-link <?= $current_admin_page === 'users.php' ? 'active' : '' ?>">
                    <i class="fas fa-users me-3"></i>Users &amp; Roles
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin/subscribers.php" class="nav-link <?= $current_admin_page === 'subscribers.php' ? 'active' : '' ?>">
                    <i class="fas fa-paper-plane me-3"></i>Subscribers
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin/settings.php" class="nav-link <?= $current_admin_page === 'settings.php' ? 'active' : '' ?>">
                    <i class="fas fa-cog me-3"></i>Site Settings
                </a>
            </li>
        </ul>
    </div>

    <!-- Admin User Info & Logout -->
    <div class="pt-3 border-top border-secondary">
        <a href="<?= BASE_URL ?>admin/profile.php" class="d-flex align-items-center text-white text-decoration-none mb-3 px-2">
            <img src="<?= BASE_URL ?>assets/images/<?= sanitize($user_data['avatar']) ?>" alt="Admin Avatar" class="rounded-circle me-2 border" width="36" height="36" style="object-fit: cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-avatar.png';">
            <div class="overflow-hidden">
                <span class="d-block fw-bold text-truncate small"><?= sanitize($user_data['full_name']) ?></span>
                <small class="text-muted text-capitalize"><?= sanitize($user_data['role']) ?></small>
            </div>
        </a>
        <a href="<?= BASE_URL ?>admin/logout.php" class="btn btn-outline-danger btn-sm w-100 rounded-pill"><i class="fas fa-sign-out-alt me-2"></i>Sign Out</a>
    </div>
</aside>
