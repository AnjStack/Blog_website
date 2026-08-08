<?php
/**
 * BlogSphere CMS - User Registration Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) redirect(BASE_URL . 'index.php');

$db = Database::getInstance();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_register'])) {
    $token     = $_POST['csrf_token'] ?? '';
    $full_name = sanitize($_POST['full_name'] ?? '');
    $raw_email = trim($_POST['email'] ?? '');
    $email     = is_valid_email($raw_email) ? $raw_email : false;
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Please try submitting again.';
    } elseif (empty($full_name) || empty($username) || empty($password)) {
        $error = 'Please complete all required fields.';
    } elseif (!$email) {
        $error = 'Please enter a valid, existing email address (e.g. user@gmail.com). Fake or invalid domain emails are not allowed.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match. Please re-enter your password.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        // Check if email or username already taken
        $check = $db->prepare("SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1");
        $check->execute([':email' => $email, ':username' => $username]);
        if ($check->fetch()) {
            $error = 'An account with that email address or username already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password, full_name, role, status) 
                VALUES (:username, :email, :password, :full_name, 'normal', 'active')
            ");
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hash,
                ':full_name' => $full_name
            ]);

            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Registration successful! You can now sign in to your account.'];
            redirect(BASE_URL . 'login.php');
        }
    }
}

$page_title = "Register Account | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-6" data-aos="zoom-in">
            <div class="card border-0 glassmorphism rounded-4 p-4 p-md-5 shadow-lg">
                <div class="text-center mb-4">
                    <div class="brand-icon bg-primary text-white rounded-3 mx-auto mb-3 d-flex align-items-center justify-content-center shadow" style="width: 50px; height: 50px;">
                        <i class="fas fa-user-plus fs-4"></i>
                    </div>
                    <h3 class="fw-extrabold text-dark dark-text-light">Create Account</h3>
                    <p class="text-muted small">Join BlogSphere CMS community today</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-3 small mb-4"><?= sanitize($error) ?></div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>register.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Full Name *</label>
                        <input type="text" name="full_name" class="form-control border-0 bg-light-subtle py-2" required value="<?= sanitize($_POST['full_name'] ?? '') ?>">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Username *</label>
                            <input type="text" name="username" class="form-control border-0 bg-light-subtle py-2" required value="<?= sanitize($_POST['username'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Email Address *</label>
                            <input type="email" name="email" class="form-control border-0 bg-light-subtle py-2" required value="<?= sanitize($_POST['email'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Password *</label>
                            <input type="password" name="password" class="form-control border-0 bg-light-subtle py-2" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Confirm Password *</label>
                            <input type="password" name="confirm_password" class="form-control border-0 bg-light-subtle py-2" required>
                        </div>
                    </div>
                    <button type="submit" name="submit_register" class="btn btn-primary rounded-pill w-100 py-3 fw-bold shadow-sm mb-3">Register Account</button>
                </form>

                <div class="text-center pt-3 border-top small text-muted">
                    Already have an account? <a href="<?= BASE_URL ?>login.php" class="text-primary fw-bold text-decoration-none">Sign In</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
