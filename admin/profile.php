<?php
/**
 * BlogSphere CMS - Admin Profile Settings Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();
$admin_user = get_current_user_data();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_admin_profile'])) {
    $token = $_POST['csrf_token'] ?? '';
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $bio = sanitize($_POST['bio'] ?? '');
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Refresh and retry.';
    } elseif (empty($full_name) || !$email) {
        $error = 'Full name and valid email address are required.';
    } else {
        $avatar_filename = $admin_user['avatar'];
        if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
            $up_res = upload_image($_FILES['avatar_file']);
            if ($up_res['success']) {
                $avatar_filename = $up_res['file_name'];
            } else {
                $error = $up_res['error'];
            }
        }

        // Handle Password Change if requested
        if (!empty($new_pass)) {
            $pass_check_stmt = $db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
            $pass_check_stmt->execute([':id' => $admin_user['id']]);
            $current_hash = $pass_check_stmt->fetchColumn();

            if (!password_verify($old_pass, $current_hash)) {
                $error = 'Current password entered is incorrect.';
            } elseif (strlen($new_pass) < 6) {
                $error = 'New password must be at least 6 characters long.';
            } else {
                $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $db->prepare("UPDATE users SET password = :pw WHERE id = :id")->execute([':pw' => $new_hash, ':id' => $admin_user['id']]);
            }
        }

        if (!$error) {
            $up_stmt = $db->prepare("UPDATE users SET full_name = :fn, email = :em, bio = :bio, avatar = :av WHERE id = :id");
            $up_stmt->execute([':fn' => $full_name, ':em' => $email, ':bio' => $bio, ':av' => $avatar_filename, ':id' => $admin_user['id']]);

            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Admin profile details updated successfully!'];
            redirect(BASE_URL . 'admin/profile.php');
        }
    }
}

$admin_page_title = "Admin Profile | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-extrabold mb-1">Admin Profile Settings</h3>
                <p class="text-muted small mb-0">Update account info, profile bio, avatar image, and security password.</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 mb-4"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 bg-white rounded-4 shadow-sm p-4">
                    <form action="<?= BASE_URL ?>admin/profile.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Full Name *</label>
                                <input type="text" name="full_name" class="form-control rounded-3" value="<?= sanitize($admin_user['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email Address *</label>
                                <input type="email" name="email" class="form-control rounded-3" value="<?= sanitize($admin_user['email']) ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Author Bio</label>
                            <textarea name="bio" rows="3" class="form-control rounded-3"><?= sanitize($admin_user['bio'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Change Avatar</label>
                            <input type="file" name="avatar_file" class="form-control rounded-3" accept="image/*">
                        </div>

                        <hr class="my-4">
                        <h5 class="fw-bold mb-3"><i class="fas fa-key text-warning me-2"></i>Change Security Password</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Current Password</label>
                                <input type="password" name="old_password" class="form-control rounded-3" placeholder="••••••••">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">New Password</label>
                                <input type="password" name="new_password" class="form-control rounded-3" placeholder="••••••••">
                            </div>
                        </div>

                        <button type="submit" name="update_admin_profile" class="btn btn-primary rounded-pill px-5 py-3 fw-bold shadow-sm">Save Changes</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 bg-white rounded-4 shadow-sm p-4 text-center">
                    <img src="<?= BASE_URL ?>assets/images/<?= sanitize($admin_user['avatar']) ?>" class="rounded-circle shadow mb-3 mx-auto" width="110" height="110" style="object-fit: cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-avatar.png';">
                    <h5 class="fw-bold mb-1"><?= sanitize($admin_user['full_name']) ?></h5>
                    <p class="text-muted small mb-2">@<?= sanitize($admin_user['username']) ?></p>
                    <span class="badge bg-danger rounded-pill px-3 py-1 text-uppercase align-self-center mb-3"><?= sanitize($admin_user['role']) ?></span>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
