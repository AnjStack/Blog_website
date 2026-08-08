<?php
/**
 * BlogSphere CMS - Login Authentication Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $user = get_current_user_data();
    if (in_array($user['role'], ['admin', 'editor'])) {
        redirect(BASE_URL . 'admin/index.php');
    } else {
        redirect(BASE_URL . 'index.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_login'])) {
    $token = $_POST['csrf_token'] ?? '';
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Please try submitting again.';
    } elseif (!$email || empty($password)) {
        $error = 'Please fill out all required login fields.';
    } else {
        $res = login_user($email, $password);
        if ($res['success']) {
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Welcome back, ' . $res['user']['full_name'] . '!'];
            if (in_array($res['user']['role'], ['admin', 'editor'])) {
                redirect(BASE_URL . 'admin/index.php');
            } else {
                redirect(BASE_URL . 'index.php');
            }
        } else {
            $error = $res['error'];
        }
    }
}

$page_title = "Sign In | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5" data-aos="zoom-in">
            <div class="card border-0 glassmorphism rounded-4 p-4 p-md-5 shadow-lg">
                <div class="text-center mb-4">
                    <div class="brand-icon bg-primary text-white rounded-3 mx-auto mb-3 d-flex align-items-center justify-content-center shadow" style="width: 50px; height: 50px;">
                        <i class="fas fa-lock fs-4"></i>
                    </div>
                    <h3 class="fw-extrabold text-dark dark-text-light">Welcome Back</h3>
                    <p class="text-muted small">Sign in to your BlogSphere CMS account</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-3 small mb-4"><?= sanitize($error) ?></div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Email Address *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light-subtle border-0 text-muted"><i class="fas fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control border-0 bg-light-subtle py-2" placeholder="admin@blogsphere.com" required value="<?= sanitize($_POST['email'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-muted">Password *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light-subtle border-0 text-muted"><i class="fas fa-key"></i></span>
                            <input type="password" name="password" class="form-control border-0 bg-light-subtle py-2" placeholder="••••••••" required>
                        </div>
                    </div>
                    <button type="submit" name="submit_login" class="btn btn-primary rounded-pill w-100 py-3 fw-bold shadow-sm mb-3">Sign In</button>
                </form>

                <div class="text-center pt-3 border-top small text-muted d-flex justify-content-between align-items-center">
                    <span>Don't have an account? <a href="<?= BASE_URL ?>register.php" class="text-primary fw-bold text-decoration-none">Create One</a></span>
                    <a href="<?= BASE_URL ?>admin/login.php" class="text-dark fw-bold text-decoration-none"><i class="fas fa-user-shield text-warning me-1"></i>Admin Portal</a>
                </div>
            </div>

            <!-- Pre-seeded Admin Credentials Quick Reference for User -->
            <div class="card border-0 bg-primary-subtle text-primary rounded-4 p-3 mt-4 text-center small shadow-sm">
                <strong><i class="fas fa-info-circle me-1"></i> Demo Admin Account:</strong><br>
                Email: <code>admin@blogsphere.com</code> | Password: <code>Admin@123456</code>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
