<?php
/**
 * BlogSphere CMS - Admin Edit Blog Post Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();
$post_id = (int)($_GET['id'] ?? 0);

if ($post_id <= 0) redirect(BASE_URL . 'admin/blogs.php');

$stmt = $db->prepare("SELECT * FROM posts WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $post_id]);
$post = $stmt->fetch();

if (!$post) redirect(BASE_URL . 'admin/blogs.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_blog'])) {
    $token = $_POST['csrf_token'] ?? '';
    $title = sanitize($_POST['title'] ?? '');
    $slug = slugify($_POST['slug'] ?? $title);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $short_desc = sanitize($_POST['short_description'] ?? '');
    $content = $_POST['content'] ?? '';
    $status = $_POST['status'] === 'published' ? 'published' : 'draft';
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_editors_pick = isset($_POST['is_editors_pick']) ? 1 : 0;
    $meta_title = sanitize($_POST['meta_title'] ?? '');
    $meta_desc = sanitize($_POST['meta_description'] ?? '');
    $meta_keywords = sanitize($_POST['meta_keywords'] ?? '');

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Please resubmit.';
    } elseif (empty($title) || $category_id <= 0 || empty($short_desc) || empty($content)) {
        $error = 'Please fill out all required article fields.';
    } else {
        $featured_image = $post['featured_image'];
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
            $up_res = upload_image($_FILES['featured_image']);
            if ($up_res['success']) {
                $featured_image = $up_res['file_name'];
            } else {
                $error = $up_res['error'];
            }
        }

        if (!$error) {
            $up_stmt = $db->prepare("
                UPDATE posts SET 
                    category_id = :category_id, 
                    title = :title, 
                    slug = :slug, 
                    short_description = :short_description, 
                    content = :content, 
                    featured_image = :featured_image, 
                    status = :status, 
                    is_featured = :is_featured, 
                    is_editors_pick = :is_editors_pick, 
                    meta_title = :meta_title, 
                    meta_description = :meta_description, 
                    meta_keywords = :meta_keywords 
                WHERE id = :id
            ");
            $up_stmt->execute([
                ':category_id' => $category_id,
                ':title' => $title,
                ':slug' => $slug,
                ':short_description' => $short_desc,
                ':content' => $content,
                ':featured_image' => $featured_image,
                ':status' => $status,
                ':is_featured' => $is_featured,
                ':is_editors_pick' => $is_editors_pick,
                ':meta_title' => $meta_title,
                ':meta_description' => $meta_desc,
                ':meta_keywords' => $meta_keywords,
                ':id' => $post_id
            ]);

            if ($status === 'published' && $post['status'] !== 'published') {
                $article_url = BASE_URL . 'blog.php?slug=' . $slug;
                $mail_body = "
                    <h2>📰 New Article Published: " . htmlspecialchars($title) . "</h2>
                    <p>" . htmlspecialchars($short_desc) . "</p>
                    <p><a href='{$article_url}' class='btn'>Read Full Article</a></p>
                ";
                notify_newsletter_subscribers("New Article Published: " . $title . " - BlogSphere", $mail_body);
            }

            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Blog article updated successfully!'];
            redirect(BASE_URL . 'admin/blogs.php');
        }
    }
}

$categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$admin_page_title = "Edit Blog | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-extrabold mb-1">Edit Article</h3>
                <p class="text-muted small mb-0">Update article content, metadata, and visibility settings.</p>
            </div>
            <a href="<?= BASE_URL ?>admin/blogs.php" class="btn btn-outline-secondary rounded-pill px-4">
                <i class="fas fa-arrow-left me-2"></i>Back to Blogs
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 mb-4"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>admin/blog-edit.php?id=<?= $post_id ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
            <div class="row g-4">
                <!-- Main Editor Area -->
                <div class="col-lg-8">
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4 mb-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Article Title *</label>
                            <input type="text" name="title" id="input-title" class="form-control rounded-3 py-2" required value="<?= sanitize($post['title']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">URL Slug *</label>
                            <input type="text" name="slug" id="input-slug" class="form-control rounded-3 bg-light py-2" value="<?= sanitize($post['slug']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Short Summary / Excerpt *</label>
                            <textarea name="short_description" rows="3" class="form-control rounded-3" required><?= sanitize($post['short_description']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Article Body Content (HTML / Rich Text) *</label>
                            <textarea name="content" rows="12" class="form-control rounded-3 font-monospace" required><?= sanitize($post['content']) ?></textarea>
                        </div>
                    </div>

                    <!-- SEO Meta Settings Card -->
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4">
                        <h5 class="fw-bold mb-3"><i class="fas fa-search text-primary me-2"></i>SEO Metadata</h5>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">SEO Meta Title</label>
                            <input type="text" name="meta_title" class="form-control rounded-3" value="<?= sanitize($post['meta_title'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">SEO Meta Description</label>
                            <textarea name="meta_description" rows="2" class="form-control rounded-3"><?= sanitize($post['meta_description'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">SEO Keywords</label>
                            <input type="text" name="meta_keywords" class="form-control rounded-3" value="<?= sanitize($post['meta_keywords'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- Right Publishing Controls -->
                <div class="col-lg-4">
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4 mb-4">
                        <h5 class="fw-bold mb-3">Publish Settings</h5>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Category *</label>
                            <select name="category_id" class="form-select rounded-3" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (int)$post['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                                        <?= sanitize($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Status *</label>
                            <select name="status" class="form-select rounded-3">
                                <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                                <option value="draft" <?= $post['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                            </select>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="chkFeatured" <?= $post['is_featured'] ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="chkFeatured">Featured on Homepage Hero</label>
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="is_editors_pick" id="chkEditors" <?= $post['is_editors_pick'] ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="chkEditors">Highlight as Editor's Pick</label>
                        </div>
                        <button type="submit" name="update_blog" class="btn btn-primary rounded-pill w-100 py-3 fw-bold shadow-sm">Update Article</button>
                    </div>

                    <!-- Featured Image Upload -->
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4">
                        <h5 class="fw-bold mb-3">Featured Image</h5>
                        <div class="mb-3 text-center">
                            <img id="image-preview" src="<?= BASE_URL ?>assets/images/<?= sanitize($post['featured_image']) ?>" class="img-fluid rounded-3 border mb-2" style="max-height: 180px; object-fit: cover;" onerror="this.src='<?= BASE_URL ?>assets/images/default-post.jpg'">
                        </div>
                        <input type="file" name="featured_image" id="input-featured-image" class="form-control rounded-3" accept="image/*">
                        <small class="text-muted mt-1 d-block">Upload new file to replace existing image.</small>
                    </div>
                </div>
            </div>
        </form>
    </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
