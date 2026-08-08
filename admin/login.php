<?php
/**
 * BlogSphere CMS - Admin Specific Login Interface
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (is_logged_in()) {
    $user = get_current_user_data();
    if (in_array($user['role'], ['admin', 'editor'])) {
        redirect(BASE_URL . 'admin/index.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_admin_login'])) {
    $token = $_POST['csrf_token'] ?? '';
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!verify_csrf($token)) {
        $error = 'Security session expired.';
    } elseif (!$email || empty($password)) {
        $error = 'Please enter your administrator email and password.';
    } else {
        $res = login_user($email, $password);
        if ($res['success']) {
            if (in_array($res['user']['role'], ['admin', 'editor'])) {
                $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Welcome to BlogSphere CMS Control Panel!'];
                redirect(BASE_URL . 'admin/index.php');
            } else {
                logout_user();
                $error = 'Access Denied! You do not have Administrator or Editor permissions.';
            }
        } else {
            $error = $res['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign In | BlogSphere CMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0F172A; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 rounded-4 p-4 p-md-5 shadow-2xl bg-white text-dark max-w-md w-100" style="max-width: 440px;">
        <div class="text-center mb-4">
            <div class="bg-primary text-white rounded-3 mx-auto mb-3 d-flex align-items-center justify-content-center shadow" style="width: 54px; height: 54px;">
                <i class="fas fa-user-shield fs-4"></i>
            </div>
            <h3 class="fw-extrabold mb-1">Admin Portal</h3>
            <p class="text-muted small">Sign in to access BlogSphere Control Panel</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 small mb-4"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>admin/login.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
            <div class="mb-3">
                <label class="form-label small fw-semibold text-muted">Admin Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0 text-muted"><i class="fas fa-envelope"></i></span>
                    <input type="email" name="email" class="form-control border-0 bg-light py-2" placeholder="admin@blogsphere.com" required value="<?= sanitize($_POST['email'] ?? 'admin@blogsphere.com') ?>">
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold text-muted">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0 text-muted"><i class="fas fa-key"></i></span>
                    <input type="password" name="password" class="form-control border-0 bg-light py-2" placeholder="••••••••" required value="Admin@123456">
                </div>
            </div>
            <button type="submit" name="submit_admin_login" class="btn btn-primary rounded-pill w-100 py-3 fw-bold shadow-sm mb-3">Sign In to Dashboard</button>
        </form>

        <div class="text-center border-top pt-3">
            <a href="<?= BASE_URL ?>" class="text-muted text-decoration-none small"><i class="fas fa-arrow-left me-1"></i>Back to Live Website</a>
        </div>
    </div>
</body>
</html>
