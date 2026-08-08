<?php
/**
 * BlogSphere CMS - AJAX Endpoints Handler
 */

header('Content-Type: application/json');

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$db = Database::getInstance();

switch ($action) {
    case 'like':
        $post_id = (int)($_GET['post_id'] ?? 0);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        if ($post_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid post ID.']);
            exit;
        }

        if (has_user_liked($post_id, $ip)) {
            // Unlike
            $stmt = $db->prepare("DELETE FROM post_likes WHERE post_id = :post_id AND ip_address = :ip");
            $stmt->execute([':post_id' => $post_id, ':ip' => $ip]);
            $liked = false;
        } else {
            // Like
            $stmt = $db->prepare("INSERT INTO post_likes (post_id, ip_address) VALUES (:post_id, :ip)");
            $stmt->execute([':post_id' => $post_id, ':ip' => $ip]);
            $liked = true;
        }

        $likes_count = get_post_likes($post_id);
        echo json_encode(['success' => true, 'liked' => $liked, 'likes_count' => $likes_count]);
        exit;

    case 'bookmark':
        if (!is_logged_in()) {
            echo json_encode(['success' => false, 'redirect' => BASE_URL . 'login.php']);
            exit;
        }

        $user_id = (int)$_SESSION['user_id'];
        $post_id = (int)($_GET['post_id'] ?? 0);

        if ($post_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid post ID.']);
            exit;
        }

        if (has_user_bookmarked($user_id, $post_id)) {
            // Remove Bookmark
            $stmt = $db->prepare("DELETE FROM bookmarks WHERE user_id = :user_id AND post_id = :post_id");
            $stmt->execute([':user_id' => $user_id, ':post_id' => $post_id]);
            $bookmarked = false;
        } else {
            // Add Bookmark
            $stmt = $db->prepare("INSERT INTO bookmarks (user_id, post_id) VALUES (:user_id, :post_id)");
            $stmt->execute([':user_id' => $user_id, ':post_id' => $post_id]);
            $bookmarked = true;
        }

        echo json_encode(['success' => true, 'bookmarked' => $bookmarked]);
        exit;

    case 'subscribe':
        $raw_email = trim($_POST['subscriber_email'] ?? '');
        $email = is_valid_email($raw_email) ? $raw_email : false;
        $token = $_POST['csrf_token'] ?? '';

        if (!$email) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid, existing email address (e.g., user@example.com).']);
            exit;
        }

        if (!verify_csrf($token)) {
            echo json_encode(['success' => false, 'message' => 'Security token invalid. Please refresh the page.']);
            exit;
        }

        // Check if already subscribed
        $check = $db->prepare("SELECT id FROM newsletter WHERE email = :email LIMIT 1");
        $check->execute([':email' => $email]);
        if ($check->fetch()) {
            echo json_encode(['success' => true, 'message' => 'You are already subscribed to our newsletter!']);
            exit;
        }

        $stmt = $db->prepare("INSERT INTO newsletter (email, status) VALUES (:email, 'active')");
        $stmt->execute([':email' => $email]);

        // Send Welcome Email Notification to subscriber
        $welcome_body = "
            <h2>Welcome to BlogSphere Newsletter! 🎉</h2>
            <p>Thank you for subscribing to <strong>BlogSphere CMS</strong>.</p>
            <p>You will now automatically receive email notifications whenever a <strong>new article is published</strong> or when a <strong>comment reply</strong> is posted on our blog.</p>
            <p><a href='" . BASE_URL . "' class='btn'>Explore Latest Articles</a></p>
        ";
        send_email($email, "Welcome to BlogSphere Newsletter! 🎉", $welcome_body);

        echo json_encode(['success' => true, 'message' => 'Thank you for subscribing! A welcome email has been sent to ' . htmlspecialchars($email) . '.']);
        exit;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action API parameter.']);
        exit;
}
