<?php
/**
 * BlogSphere CMS - User Profile & Bookmarks Dashboard
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$db = Database::getInstance();
$user = get_current_user_data();

$error = '';
$success = '';

// Handle Profile Details Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $token = $_POST['csrf_token'] ?? '';
    $full_name = sanitize($_POST['full_name'] ?? '');
    $bio = sanitize($_POST['bio'] ?? '');

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Please refresh.';
    } elseif (empty($full_name)) {
        $error = 'Full name cannot be empty.';
    } else {
        $avatar_filename = $user['avatar'];

        // Handle Avatar Image Upload if provided
        if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
            $up_res = upload_image($_FILES['avatar_file']);
            if ($up_res['success']) {
                $avatar_filename = $up_res['file_name'];
            } else {
                $error = $up_res['error'];
            }
        }

        if (!$error) {
            $stmt = $db->prepare("UPDATE users SET full_name = :full_name, bio = :bio, avatar = :avatar WHERE id = :id");
            $stmt->execute([
                ':full_name' => $full_name,
                ':bio' => $bio,
                ':avatar' => $avatar_filename,
                ':id' => $user['id']
            ]);
            $success = 'Profile details updated successfully!';
            $user = get_current_user_data(); // Refresh
        }
    }
}

// Fetch User Bookmarked Posts
$bm_stmt = $db->prepare("
    SELECT p.id, p.title, p.slug, p.featured_image, p.short_description, p.created_at, c.name as category_name 
    FROM bookmarks b 
    JOIN posts p ON b.post_id = p.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE b.user_id = :user_id 
    ORDER BY b.created_at DESC
");
$bm_stmt->execute([':user_id' => $user['id']]);
$bookmarked_posts = $bm_stmt->fetchAll();

$page_title = "My Profile | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
    <div class="row g-4">
        <!-- Left: Profile Edit Card -->
        <div class="col-lg-4" data-aos="fade-right">
            <div class="card border-0 glassmorphism rounded-4 p-4 shadow-sm text-center">
                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($user['avatar']) ?>" alt="Avatar" class="rounded-circle shadow mb-3 mx-auto" width="100" height="100" style="object-fit: cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-avatar.png';">
                <h4 class="fw-bold text-dark dark-text-light mb-1"><?= sanitize($user['full_name']) ?></h4>
                <p class="text-muted small mb-2">@<?= sanitize($user['username']) ?> • <span class="text-capitalize text-primary fw-semibold"><?= sanitize($user['role']) ?></span></p>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-3 small text-start"><?= sanitize($error) ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success rounded-3 small text-start"><?= sanitize($success) ?></div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>profile.php" method="POST" enctype="multipart/form-data" class="text-start mt-3">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Full Name</label>
                        <input type="text" name="full_name" class="form-control rounded-3 border-0 bg-light-subtle" value="<?= sanitize($user['full_name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Bio / About</label>
                        <textarea name="bio" rows="3" class="form-control rounded-3 border-0 bg-light-subtle"><?= sanitize($user['bio'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-muted">Upload Avatar</label>
                        <input type="file" name="avatar_file" class="form-control rounded-3 border-0 bg-light-subtle" accept="image/*">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary rounded-pill w-100 fw-bold">Update Profile</button>
                </form>
            </div>
        </div>

        <!-- Right: Bookmarked Posts Grid -->
        <div class="col-lg-8" data-aos="fade-left">
            <h4 class="fw-bold mb-4 border-start border-4 border-primary ps-3 text-dark dark-text-light"><i class="fas fa-bookmark text-primary me-2"></i>My Saved Bookmarks</h4>
            
            <?php if (empty($bookmarked_posts)): ?>
                <div class="text-center py-5 glassmorphism rounded-4 shadow-sm p-5">
                    <i class="fas fa-bookmark display-1 text-muted opacity-50 mb-3"></i>
                    <h5 class="fw-bold">No Bookmarks Saved</h5>
                    <p class="text-muted">You haven't bookmarked any articles yet. Click the bookmark button on any blog to save it here.</p>
                    <a href="<?= BASE_URL ?>blogs.php" class="btn btn-outline-primary rounded-pill px-4">Browse Blogs</a>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($bookmarked_posts as $post): ?>
                        <div class="col-md-6">
                            <div class="card border-0 glassmorphism rounded-4 overflow-hidden shadow-sm h-100">
                                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($post['featured_image']) ?>" class="card-img-top object-fit-cover" height="150" alt="Bookmarked" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-post.jpg';">
                                <div class="card-body p-3 d-flex flex-column">
                                    <span class="badge bg-primary-subtle text-primary mb-2 align-self-start"><?= sanitize($post['category_name']) ?></span>
                                    <h6 class="fw-bold mb-2">
                                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($post['slug']) ?>" class="text-dark dark-text-light text-decoration-none hover-primary">
                                            <?= sanitize($post['title']) ?>
                                        </a>
                                    </h6>
                                    <p class="small text-muted mb-3 flex-grow-1"><?= sanitize(truncate_text($post['short_description'], 80)) ?></p>
                                    <div class="d-flex justify-content-between align-items-center mt-auto">
                                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($post['slug']) ?>" class="btn btn-sm btn-primary rounded-pill px-3">Read Now</a>
                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1 btn-remove-bookmark" data-post-id="<?= $post['id'] ?>" title="Remove Bookmark">
                                            <i class="fas fa-trash-alt me-1"></i> Remove
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
