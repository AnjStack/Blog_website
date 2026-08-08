<?php
/**
 * BlogSphere CMS - Global Helper & Security Functions
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

/**
 * Sanitize string output for XSS protection
 */
function sanitize(?string $data): string {
    if ($data === null) return '';
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Strict Email Format & Domain Validation Helper
 */
function is_valid_email(?string $email): bool {
    if (empty($email)) return false;
    $email = trim($email);
    
    // 1. Basic PHP Email Validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // 2. Domain structure & TLD check
    $domain = substr(strrchr($email, "@"), 1);
    if (empty($domain) || !str_contains($domain, '.')) {
        return false;
    }

    $tld = pathinfo($domain, PATHINFO_EXTENSION);
    if (strlen($tld) < 2) {
        return false;
    }

    // 3. Check DNS MX / A records if function exists
    if (function_exists('checkdnsrr')) {
        $has_mx = @checkdnsrr($domain, 'MX');
        $has_a  = @checkdnsrr($domain, 'A');
        if (!$has_mx && !$has_a) {
            return false;
        }
    }
    
    return true;
}

/**
 * Send HTML Email Notification & Log to System Mail Log
 */
function send_email(string $to, string $subject, string $body_html): bool {
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: BlogSphere CMS <noreply@blogsphere.local>',
        'Reply-To: support@blogsphere.local',
        'X-Mailer: PHP/' . phpversion()
    ];

    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; color: #333; }
            .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
            .header { background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); padding: 25px; text-align: center; color: white; }
            .header h1 { margin: 0; font-size: 24px; font-weight: 700; }
            .content { padding: 30px; line-height: 1.6; }
            .btn { display: inline-block; background: #6366f1; color: white !important; text-decoration: none; padding: 12px 28px; border-radius: 30px; font-weight: 600; margin-top: 15px; }
            .footer { background: #f8fafc; padding: 15px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>BlogSphere CMS</h1>
            </div>
            <div class='content'>
                {$body_html}
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " BlogSphere CMS. Newsletter &amp; Article Updates Notification System.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    // Attempt PHP native mail
    @mail($to, $subject, $html, implode("\r\n", $headers));

    // Log email to logs/sent_emails.log for local environment verification
    $log_dir = SITE_ROOT . 'logs';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }

    $log_entry = "[" . date('Y-m-d H:i:s') . "] TO: {$to} | SUBJECT: {$subject}\n" . strip_tags($body_html) . "\n--------------------------------------------------\n";
    @file_put_contents($log_dir . '/sent_emails.log', $log_entry, FILE_APPEND);

    return true;
}

/**
 * Broadcast HTML email to all active newsletter subscribers
 */
function notify_newsletter_subscribers(string $subject, string $body_html): int {
    try {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT email FROM newsletter WHERE status = 'active'");
        $subscribers = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $sent_count = 0;
        foreach ($subscribers as $email) {
            if (send_email($email, $subject, $body_html)) {
                $sent_count++;
            }
        }
        return $sent_count;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Convert string into clean URL slug
 */
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

/**
 * Human-readable time ago format
 */
function time_ago(string $datetime): string {
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' mins ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    if ($diff < 2419200) return floor($diff / 604800) . ' weeks ago';
    return date('M j, Y', $time);
}

/**
 * Calculate estimated reading time in minutes
 */
function calculate_reading_time(string $content): int {
    $word_count = str_word_count(strip_tags($content));
    $minutes = ceil($word_count / 200); // 200 words per minute average
    return max(1, (int)$minutes);
}

/**
 * Generate CSRF Token for Forms
 */
function generate_csrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verify_csrf(?string $token): bool {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/**
 * Get setting value from database
 */
function get_setting(string $key, string $default = ''): string {
    try {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1");
        $stmt->execute([':key' => $key]);
        $res = $stmt->fetchColumn();
        return $res !== false ? $res : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Truncate text with ellipsis
 */
function truncate_text(string $text, int $length = 120): string {
    $clean = strip_tags($text);
    if (mb_strlen($clean) <= $length) return $clean;
    return mb_substr($clean, 0, $length) . '...';
}

/**
 * Secure HTTP Redirect helper
 */
function redirect(string $url): void {
    header("Location: " . $url);
    exit;
}

/**
 * Handle File Upload (Images) securely
 */
function upload_image(array $file, string $target_subfolder = ''): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload error code: ' . $file['error']];
    }

    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB limit

    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File size exceeds maximum allowed limit of 5MB.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed_mimes)) {
        return ['success' => false, 'error' => 'Invalid file format. Only JPG, PNG, WEBP, and GIF are allowed.'];
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $unique_name = uniqid('img_', true) . '.' . strtolower($ext);

    $destination_dir = UPLOAD_DIR . ($target_subfolder ? trim($target_subfolder, '/\\') . '/' : '');
    if (!is_dir($destination_dir)) {
        mkdir($destination_dir, 0755, true);
    }

    $destination_path = $destination_dir . $unique_name;

    if (move_uploaded_file($file['tmp_name'], $destination_path)) {
        $relative_url = ($target_subfolder ? trim($target_subfolder, '/\\') . '/' : '') . $unique_name;
        return ['success' => true, 'file_name' => $relative_url];
    } else {
        return ['success' => false, 'error' => 'Failed to move uploaded file. Check folder permissions.'];
    }
}

/**
 * Get total likes count for a post
 */
function get_post_likes(int $post_id): int {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) FROM post_likes WHERE post_id = :id");
    $stmt->execute([':id' => $post_id]);
    return (int)$stmt->fetchColumn();
}

/**
 * Check if IP address has liked a post
 */
function has_user_liked(int $post_id, string $ip): bool {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) FROM post_likes WHERE post_id = :id AND ip_address = :ip");
    $stmt->execute([':id' => $post_id, ':ip' => $ip]);
    return (int)$stmt->fetchColumn() > 0;
}

/**
 * Check if user has bookmarked a post
 */
function has_user_bookmarked(int $user_id, int $post_id): bool {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) FROM bookmarks WHERE user_id = :user_id AND post_id = :post_id");
    $stmt->execute([':user_id' => $user_id, ':post_id' => $post_id]);
    return (int)$stmt->fetchColumn() > 0;
}
