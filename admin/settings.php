<?php
/**
 * BlogSphere CMS - Admin Website Settings Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($token)) {
        $error = 'Security session expired. Refresh and retry.';
    } else {
        $settings_map = [
            'site_title' => sanitize($_POST['site_title'] ?? ''),
            'site_tagline' => sanitize($_POST['site_tagline'] ?? ''),
            'site_description' => sanitize($_POST['site_description'] ?? ''),
            'contact_email' => sanitize($_POST['contact_email'] ?? ''),
            'contact_phone' => sanitize($_POST['contact_phone'] ?? ''),
            'contact_address' => sanitize($_POST['contact_address'] ?? ''),
            'facebook_url' => sanitize($_POST['facebook_url'] ?? ''),
            'twitter_url' => sanitize($_POST['twitter_url'] ?? ''),
            'github_url' => sanitize($_POST['github_url'] ?? ''),
            'linkedin_url' => sanitize($_POST['linkedin_url'] ?? ''),
            'posts_per_page' => (int)($_POST['posts_per_page'] ?? 6),
            'comments_auto_approve' => isset($_POST['comments_auto_approve']) ? '1' : '0'
        ];

        foreach ($settings_map as $key => $val) {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (:key, :val) ON DUPLICATE KEY UPDATE setting_value = :val");
            $stmt->execute([':key' => $key, ':val' => $val]);
        }

        $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Website settings saved successfully!'];
        redirect(BASE_URL . 'admin/settings.php');
    }
}

$admin_page_title = "Website Settings | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-extrabold mb-1">Website Configuration</h3>
                <p class="text-muted small mb-0">Customize site branding, pagination, comments moderation, and social links.</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 mb-4"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>admin/settings.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
            <div class="row g-4">
                <!-- General Settings -->
                <div class="col-lg-6">
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4 h-100">
                        <h5 class="fw-bold mb-3"><i class="fas fa-globe text-primary me-2"></i>General &amp; Branding</h5>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Website Title</label>
                            <input type="text" name="site_title" class="form-control rounded-3" value="<?= sanitize(get_setting('site_title')) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Site Tagline</label>
                            <input type="text" name="site_tagline" class="form-control rounded-3" value="<?= sanitize(get_setting('site_tagline')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Site Meta Description</label>
                            <textarea name="site_description" rows="3" class="form-control rounded-3"><?= sanitize(get_setting('site_description')) ?></textarea>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Articles Per Page</label>
                                <input type="number" name="posts_per_page" class="form-control rounded-3" min="1" max="50" value="<?= sanitize(get_setting('posts_per_page', '6')) ?>">
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="comments_auto_approve" id="autoApprove" <?= get_setting('comments_auto_approve', '1') === '1' ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold" for="autoApprove">Auto Approve Comments</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact & Social Media Settings -->
                <div class="col-lg-6">
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4 h-100">
                        <h5 class="fw-bold mb-3"><i class="fas fa-share-alt text-primary me-2"></i>Contact Info &amp; Social Links</h5>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Contact Email</label>
                            <input type="email" name="contact_email" class="form-control rounded-3" value="<?= sanitize(get_setting('contact_email')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Contact Phone</label>
                            <input type="text" name="contact_phone" class="form-control rounded-3" value="<?= sanitize(get_setting('contact_phone')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Physical Address</label>
                            <input type="text" name="contact_address" class="form-control rounded-3" value="<?= sanitize(get_setting('contact_address')) ?>">
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Facebook URL</label>
                                <input type="text" name="facebook_url" class="form-control rounded-3" value="<?= sanitize(get_setting('facebook_url')) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Twitter URL</label>
                                <input type="text" name="twitter_url" class="form-control rounded-3" value="<?= sanitize(get_setting('twitter_url')) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">GitHub URL</label>
                                <input type="text" name="github_url" class="form-control rounded-3" value="<?= sanitize(get_setting('github_url')) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">LinkedIn URL</label>
                                <input type="text" name="linkedin_url" class="form-control rounded-3" value="<?= sanitize(get_setting('linkedin_url')) ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 text-end">
                    <button type="submit" name="save_settings" class="btn btn-primary rounded-pill px-5 py-3 fw-bold shadow-sm">Save All Settings</button>
                </div>
            </div>
        </form>
    </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
