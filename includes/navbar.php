<?php
/**
 * BlogSphere CMS - Navigation Bar Component
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// Fetch Categories for Dropdown Menu
$db = Database::getInstance();
$categories_stmt = $db->query("SELECT id, name, slug FROM categories ORDER BY name ASC LIMIT 10");
$nav_categories = $categories_stmt->fetchAll();

$current_page_name = basename($_SERVER['PHP_SELF']);
$user_data = get_current_user_data();
?>

<nav class="navbar navbar-expand-lg sticky-top main-navbar glassmorphism shadow-sm">
    <div class="container">
        <!-- Brand Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary fs-4" href="<?= BASE_URL ?>">
            <div class="brand-icon bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                <i class="fas fa-cubes"></i>
            </div>
            <span>Blog<span class="text-secondary-emphasis">Sphere</span></span>
        </a>

        <!-- Mobile Toggler -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <i class="fas fa-bars fs-4 text-dark dark-toggle-icon"></i>
        </button>

        <div class="collapse navbar-collapse" id="navbarContent">
            <!-- Left Navigation Links -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 fw-medium ms-lg-4">
                <li class="nav-item">
                    <a class="nav-link <?= $current_page_name === 'index.php' ? 'active text-primary fw-bold' : '' ?>" href="<?= BASE_URL ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page_name === 'blogs.php' ? 'active text-primary fw-bold' : '' ?>" href="<?= BASE_URL ?>blogs.php">All Blogs</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= $current_page_name === 'category.php' ? 'active text-primary fw-bold' : '' ?>" href="#" id="catDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Categories
                    </a>
                    <ul class="dropdown-menu border-0 shadow-lg glassmorphism dropdown-menu-animated" aria-labelledby="catDropdown">
                        <?php foreach ($nav_categories as $cat): ?>
                            <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>category.php?slug=<?= sanitize($cat['slug']) ?>"><i class="fas fa-angle-right me-2 text-primary"></i><?= sanitize($cat['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page_name === 'about.php' ? 'active text-primary fw-bold' : '' ?>" href="<?= BASE_URL ?>about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page_name === 'contact.php' ? 'active text-primary fw-bold' : '' ?>" href="<?= BASE_URL ?>contact.php">Contact</a>
                </li>
            </ul>

            <!-- Right Controls: Search, Theme Toggle, Auth Links -->
            <div class="d-flex align-items-center gap-3">
                <!-- Search Form -->
                <form class="d-flex position-relative nav-search-form my-2 my-lg-0" action="<?= BASE_URL ?>search.php" method="GET">
                    <input class="form-control rounded-pill ps-4 pe-5 border-0 bg-light-subtle shadow-sm" type="search" name="q" placeholder="Search blogs..." aria-label="Search" value="<?= sanitize($_GET['q'] ?? '') ?>">
                    <button class="btn btn-link position-absolute end-0 top-50 translate-middle-y me-2 text-muted p-0 border-0" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <!-- Dark / Light Mode Switcher -->
                <button class="btn btn-icon btn-light rounded-circle shadow-sm border-0" id="theme-toggle" title="Toggle Light/Dark Theme">
                    <i class="fas fa-moon text-warning" id="theme-icon"></i>
                </button>

                <!-- User Account Dropdown or Login Button -->
                <?php if ($user_data): ?>
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle border-0" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?= BASE_URL ?>assets/images/<?= sanitize($user_data['avatar']) ?>" alt="<?= sanitize($user_data['full_name']) ?>" class="rounded-circle shadow-sm me-2 border" width="38" height="38" style="object-fit: cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-avatar.png';">
                            <span class="fw-semibold text-dark d-none d-sm-inline dark-text-light"><?= sanitize($user_data['full_name']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg glassmorphism dropdown-menu-animated" aria-labelledby="userMenu">
                            <li class="px-3 py-2 border-bottom">
                                <span class="d-block fw-bold text-dark dark-text-light"><?= sanitize($user_data['full_name']) ?></span>
                                <small class="text-muted text-capitalize"><?= sanitize($user_data['role']) ?> role</small>
                            </li>
                            <?php if (in_array($user_data['role'], ['admin', 'editor'])): ?>
                                <li><a class="dropdown-item py-2 text-primary fw-medium" href="<?= BASE_URL ?>admin/index.php"><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php else: ?>
                                <li><a class="dropdown-item py-2 text-dark fw-medium" href="<?= BASE_URL ?>admin/login.php"><i class="fas fa-user-shield me-2 text-warning"></i>Admin Login Portal</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>profile.php"><i class="fas fa-user-circle me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item py-2 text-danger" href="<?= BASE_URL ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>login.php" class="btn btn-outline-primary rounded-pill px-3 btn-sm fw-semibold">Sign In</a>
                    <a href="<?= BASE_URL ?>register.php" class="btn btn-primary rounded-pill px-3 btn-sm fw-semibold shadow-sm d-none d-sm-inline-block">Register</a>
                    <a href="<?= BASE_URL ?>admin/login.php" class="btn btn-dark rounded-pill px-3 btn-sm fw-semibold shadow-sm d-inline-flex align-items-center gap-1" title="Admin Portal Login">
                        <i class="fas fa-user-shield text-warning"></i>
                        <span>Admin Login</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- System Flash Message Toast Alert -->
<?php if (isset($_SESSION['flash_message'])): ?>
    <div class="container mt-3">
        <div class="alert alert-<?= $_SESSION['flash_message']['type'] ?> alert-dismissible fade show shadow-sm rounded-4 border-0 d-flex align-items-center" role="alert">
            <i class="fas fa-info-circle fs-4 me-3"></i>
            <div><?= sanitize($_SESSION['flash_message']['text']) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
    <?php unset($_SESSION['flash_message']); ?>
<?php endif; ?>
