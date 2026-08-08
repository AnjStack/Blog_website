<?php
/**
 * BlogSphere CMS - Admin Manage Users & Roles Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();
$error = '';

// Handle Delete User
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    if ($user_id !== (int)$_SESSION['user_id']) { // Protect deleting self
        $db->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $user_id]);
        $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'User deleted successfully!'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'text' => 'You cannot delete your own logged-in admin account!'];
    }
    redirect(BASE_URL . 'admin/users.php');
}

// Handle Add / Edit User Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $token     = $_POST['csrf_token'] ?? '';
    $user_id   = (int)($_POST['user_id'] ?? 0);
    $full_name = sanitize($_POST['full_name'] ?? '');
    $username  = slugify($_POST['username'] ?? '');
    $email     = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $role      = in_array($_POST['role'], ['admin', 'editor', 'author', 'normal']) ? $_POST['role'] : 'normal';
    $status    = $_POST['status'] === 'inactive' ? 'inactive' : 'active';
    $password  = $_POST['password'] ?? '';

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Refresh and retry.';
    } elseif (empty($full_name) || empty($username) || !$email) {
        $error = 'Full name, username, and valid email are required.';
    } else {
        if ($user_id > 0) {
            // Update User
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare("UPDATE users SET full_name = :fn, username = :un, email = :em, role = :rl, status = :st, password = :pw WHERE id = :id");
                $stmt->execute([':fn' => $full_name, ':un' => $username, ':em' => $email, ':rl' => $role, ':st' => $status, ':pw' => $hash, ':id' => $user_id]);
            } else {
                $stmt = $db->prepare("UPDATE users SET full_name = :fn, username = :un, email = :em, role = :rl, status = :st WHERE id = :id");
                $stmt->execute([':fn' => $full_name, ':un' => $username, ':em' => $email, ':rl' => $role, ':st' => $status, ':id' => $user_id]);
            }
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'User account updated!'];
        } else {
            // Insert New User
            if (empty($password)) {
                $error = 'Password is required when creating a new user.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare("INSERT INTO users (full_name, username, email, password, role, status) VALUES (:fn, :un, :em, :pw, :rl, :st)");
                $stmt->execute([':fn' => $full_name, ':un' => $username, ':em' => $email, ':pw' => $hash, ':rl' => $role, ':st' => $status]);
                $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'New user account created!'];
            }
        }
        if (!$error) redirect(BASE_URL . 'admin/users.php');
    }
}

// Fetch Editing User
$edit_user = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $u_stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $u_stmt->execute([':id' => (int)$_GET['id']]);
    $edit_user = $u_stmt->fetch();
}

// Fetch Users List
$users = $db->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

$admin_page_title = "Manage Users & Roles | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-extrabold mb-1">User &amp; Role Management</h3>
                <p class="text-muted small mb-0">Manage platform users, roles (Admin, Editor, Author, Normal), and status.</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 mb-4"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Form Column -->
            <div class="col-lg-4">
                <div class="card border-0 bg-white rounded-4 shadow-sm p-4">
                    <h5 class="fw-bold mb-3"><?= $edit_user ? 'Edit User Details' : 'Create New User' ?></h5>
                    <form action="<?= BASE_URL ?>admin/users.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                        <input type="hidden" name="user_id" value="<?= $edit_user['id'] ?? 0 ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" name="full_name" class="form-control rounded-3" required value="<?= sanitize($edit_user['full_name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Username *</label>
                            <input type="text" name="username" class="form-control rounded-3" required value="<?= sanitize($edit_user['username'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email Address *</label>
                            <input type="email" name="email" class="form-control rounded-3" required value="<?= sanitize($edit_user['email'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password <?= $edit_user ? '(Leave blank to keep unchanged)' : '*' ?></label>
                            <input type="password" name="password" class="form-control rounded-3" <?= $edit_user ? '' : 'required' ?>>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">User Role *</label>
                            <select name="role" class="form-select rounded-3">
                                <option value="normal" <?= ($edit_user['role'] ?? '') === 'normal' ? 'selected' : '' ?>>Normal User</option>
                                <option value="author" <?= ($edit_user['role'] ?? '') === 'author' ? 'selected' : '' ?>>Author</option>
                                <option value="editor" <?= ($edit_user['role'] ?? '') === 'editor' ? 'selected' : '' ?>>Editor</option>
                                <option value="admin" <?= ($edit_user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Status *</label>
                            <select name="status" class="form-select rounded-3">
                                <option value="active" <?= ($edit_user['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= ($edit_user['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <button type="submit" name="save_user" class="btn btn-primary rounded-pill w-100 fw-bold py-2">
                            <?= $edit_user ? 'Update User' : 'Create User' ?>
                        </button>
                        <?php if ($edit_user): ?>
                            <a href="<?= BASE_URL ?>admin/users.php" class="btn btn-light rounded-pill w-100 fw-semibold mt-2">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Users Table Column -->
            <div class="col-lg-8">
                <div class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-muted text-uppercase">
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($u['avatar']) ?>" class="rounded-circle border" width="36" height="36" style="object-fit: cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-avatar.png';">
                                                <div>
                                                    <span class="fw-bold text-dark d-block small"><?= sanitize($u['full_name']) ?></span>
                                                    <small class="text-muted">@<?= sanitize($u['username']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="small text-muted font-monospace"><?= sanitize($u['email']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $u['role'] === 'admin' ? 'danger' : ($u['role'] === 'editor' ? 'warning text-dark' : ($u['role'] === 'author' ? 'info' : 'secondary')) ?> rounded-pill text-capitalize">
                                                <?= sanitize($u['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?> rounded-pill text-capitalize">
                                                <?= sanitize($u['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>admin/users.php?action=edit&id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle me-1" title="Edit"><i class="fas fa-edit"></i></a>
                                            <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                                <a href="<?= BASE_URL ?>admin/users.php?action=delete&id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle btn-confirm-delete" title="Delete"><i class="fas fa-trash-alt"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
