<?php
/**
 * BlogSphere CMS - Admin Add Blog Post Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_blog'])) {
    $token = $_POST['csrf_token'] ?? '';
    $title = sanitize($_POST['title'] ?? '');
    $slug = slugify($_POST['slug'] ?? $title);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $short_desc = sanitize($_POST['short_description'] ?? '');
    $content = $_POST['content'] ?? ''; // Raw HTML allowed from rich text input
    $status = $_POST['status'] === 'published' ? 'published' : 'draft';
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_editors_pick = isset($_POST['is_editors_pick']) ? 1 : 0;
    $meta_title = sanitize($_POST['meta_title'] ?? '');
    $meta_desc = sanitize($_POST['meta_description'] ?? '');
    $meta_keywords = sanitize($_POST['meta_keywords'] ?? '');
    $user_id = $_SESSION['user_id'];

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Please resubmit.';
    } elseif (empty($title) || $category_id <= 0 || empty($short_desc) || empty($content)) {
        $error = 'Please fill out all required article fields (Title, Category, Short Description, Content).';
    } else {
        // Check slug uniqueness
        $chk_slug = $db->prepare("SELECT id FROM posts WHERE slug = :slug LIMIT 1");
        $chk_slug->execute([':slug' => $slug]);
        if ($chk_slug->fetch()) {
            $slug .= '-' . time();
        }

        $featured_image = 'default-post.jpg';
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
            $up_res = upload_image($_FILES['featured_image']);
            if ($up_res['success']) {
                $featured_image = $up_res['file_name'];
            } else {
                $error = $up_res['error'];
            }
        }

        if (!$error) {
            $ins_stmt = $db->prepare("
                INSERT INTO posts (user_id, category_id, title, slug, short_description, content, featured_image, status, is_featured, is_editors_pick, meta_title, meta_description, meta_keywords) 
                VALUES (:user_id, :category_id, :title, :slug, :short_description, :content, :featured_image, :status, :is_featured, :is_editors_pick, :meta_title, :meta_description, :meta_keywords)
            ");
            $ins_stmt->execute([
                ':user_id' => $user_id,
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
                ':meta_keywords' => $meta_keywords
            ]);

            if ($status === 'published') {
                $article_url = BASE_URL . 'blog.php?slug=' . $slug;
                $mail_body = "
                    <h2>📰 New Article Published: " . htmlspecialchars($title) . "</h2>
                    <p>" . htmlspecialchars($short_desc) . "</p>
                    <p><a href='{$article_url}' class='btn'>Read Full Article</a></p>
                ";
                notify_newsletter_subscribers("New Article Published: " . $title . " - BlogSphere", $mail_body);
            }

            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'New blog post created successfully!'];
            redirect(BASE_URL . 'admin/blogs.php');
        }
    }
}

$categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$admin_page_title = "Add New Blog | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-extrabold mb-1">Create New Article</h3>
                <p class="text-muted small mb-0">Publish a new blog article with featured images and SEO metadata.</p>
            </div>
            <a href="<?= BASE_URL ?>admin/blogs.php" class="btn btn-outline-secondary rounded-pill px-4">
                <i class="fas fa-arrow-left me-2"></i>Back to Blogs
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 mb-4"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>admin/blog-add.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
            <div class="row g-4">
                <!-- Main Editor Area -->
                <div class="col-lg-8">
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4 mb-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Article Title *</label>
                            <input type="text" name="title" id="input-title" class="form-control rounded-3 py-2" placeholder="e.g. Mastering PHP 8.3 Features" required value="<?= sanitize($_POST['title'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">URL Slug *</label>
                            <input type="text" name="slug" id="input-slug" class="form-control rounded-3 bg-light py-2" placeholder="mastering-php-83-features" value="<?= sanitize($_POST['slug'] ?? '') ?>">
                            <small class="text-muted">Auto-generated from title. Click to manually edit.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Short Summary / Excerpt *</label>
                            <textarea name="short_description" rows="3" class="form-control rounded-3" placeholder="Provide a concise 1-2 sentence overview for cards and meta descriptions..." required><?= sanitize($_POST['short_description'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Article Body Content (HTML / Rich Text) *</label>
                            <textarea name="content" rows="12" class="form-control rounded-3 font-monospace" placeholder="<h2>Section Heading</h2><p>Write your article content here...</p>" required><?= sanitize($_POST['content'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- SEO Meta Settings Card -->
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4">
                        <h5 class="fw-bold mb-3"><i class="fas fa-search text-primary me-2"></i>SEO Metadata</h5>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">SEO Meta Title</label>
                            <input type="text" name="meta_title" class="form-control rounded-3" placeholder="SEO Title tag (defaults to Article Title)">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">SEO Meta Description</label>
                            <textarea name="meta_description" rows="2" class="form-control rounded-3" placeholder="SEO Description tag (defaults to Summary)"></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">SEO Keywords (Comma Separated)</label>
                            <input type="text" name="meta_keywords" class="form-control rounded-3" placeholder="e.g. PHP 8, Web Development, MySQL">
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
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= sanitize($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Status *</label>
                            <select name="status" class="form-select rounded-3">
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="chkFeatured">
                            <label class="form-check-label fw-semibold" for="chkFeatured">Featured on Homepage Hero</label>
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="is_editors_pick" id="chkEditors">
                            <label class="form-check-label fw-semibold" for="chkEditors">Highlight as Editor's Pick</label>
                        </div>
                        <button type="submit" name="submit_blog" class="btn btn-primary rounded-pill w-100 py-3 fw-bold shadow-sm">Save &amp; Publish</button>
                    </div>

                    <!-- Featured Image Upload -->
                    <div class="card border-0 bg-white rounded-4 shadow-sm p-4">
                        <h5 class="fw-bold mb-3">Featured Image</h5>
                        <div class="mb-3 text-center">
                            <img id="image-preview" src="<?= BASE_URL ?>assets/images/default-post.jpg" class="img-fluid rounded-3 border mb-2" style="max-height: 180px; object-fit: cover;">
                        </div>
                        <input type="file" name="featured_image" id="input-featured-image" class="form-control rounded-3" accept="image/*">
                        <small class="text-muted mt-1 d-block">Allowed: JPG, PNG, WEBP, GIF (Max: 5MB)</small>
                    </div>
                </div>
            </div>
        </form>
    </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
