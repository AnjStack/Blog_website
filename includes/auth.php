<?php
/**
 * BlogSphere CMS - Authentication & Authorization Guards
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Check if user is logged in
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user details
 */
function get_current_user_data(): ?array {
    if (!is_logged_in()) return null;

    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT id, username, email, full_name, avatar, bio, role, status FROM users WHERE id = :id AND status = 'active' LIMIT 1");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

/**
 * Check if user has admin or editor role
 */
function is_admin(): bool {
    $user = get_current_user_data();
    return $user !== null && in_array($user['role'], ['admin', 'editor']);
}

/**
 * Require user login guard
 */
function require_login(): void {
    if (!is_logged_in()) {
        $_SESSION['flash_message'] = ['type' => 'warning', 'text' => 'Please sign in to access that page.'];
        redirect(BASE_URL . 'login.php');
    }
}

/**
 * Require Admin role guard
 */
function require_admin(): void {
    if (!is_logged_in()) {
        $_SESSION['flash_message'] = ['type' => 'warning', 'text' => 'Please sign in to access the Admin Control Panel.'];
        redirect(BASE_URL . 'admin/login.php');
    }
    $user = get_current_user_data();
    if (!$user || !in_array($user['role'], ['admin', 'editor'])) {
        $_SESSION['flash_message'] = ['type' => 'danger', 'text' => 'Access Denied! Admin or Editor permissions required.'];
        redirect(BASE_URL . 'admin/login.php');
    }
}

/**
 * Authenticate user credentials with strict email existence check
 */
function login_user(string $email, string $password): array {
    $email = trim($email);

    if (!is_valid_email($email)) {
        return ['success' => false, 'error' => 'Please enter a valid, existing email address (e.g., user@example.com).'];
    }

    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'error' => 'No account exists with this email address. Please enter your registered email or sign up.'];
    }

    if ($user['status'] !== 'active') {
        return ['success' => false, 'error' => 'Your account is currently inactive. Please contact support.'];
    }

    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'error' => 'Incorrect password entered. Please try again.'];
    }

    // Secure Session Regeneration to prevent session fixation
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];

    return ['success' => true, 'user' => $user];
}

/**
 * Log out user securely
 */
function logout_user(): void {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
