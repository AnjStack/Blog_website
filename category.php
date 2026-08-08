<?php
/**
 * BlogSphere CMS - Category Filtered Articles Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pagination.php';

$db = Database::getInstance();
$slug = sanitize($_GET['slug'] ?? '');

if (empty($slug)) redirect(BASE_URL . 'blogs.php');

// Fetch Category Info
$cat_stmt = $db->prepare("SELECT * FROM categories WHERE slug = :slug LIMIT 1");
$cat_stmt->execute([':slug' => $slug]);
$category = $cat_stmt->fetch();

if (!$category) redirect(BASE_URL . '404.php');

$current_page = max(1, (int)($_GET['page'] ?? 1));
$per_page = (int)get_setting('posts_per_page', '6');
$offset = ($current_page - 1) * $per_page;

// Count Posts in Category
$count_stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE category_id = :cat_id AND status = 'published'");
$count_stmt->execute([':cat_id' => $category['id']]);
$total_posts = (int)$count_stmt->fetchColumn();

// Fetch Category Posts
$posts_stmt = $db->prepare("
    SELECT p.*, u.full_name as author_name, u.avatar as author_avatar 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.category_id = :cat_id AND p.status = 'published' 
    ORDER BY p.created_at DESC 
    LIMIT :offset, :per_page
");
$posts_stmt->bindValue(':cat_id', $category['id'], PDO::PARAM_INT);
$posts_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$posts_stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
$posts_stmt->execute();
$posts = $posts_stmt->fetchAll();

$page_title = sanitize($category['name']) . " Articles | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<section class="py-5 gradient-bg text-white">
    <div class="container text-center">
        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold text-uppercase mb-3 shadow-sm">Category</span>
        <h1 class="display-4 fw-extrabold mb-2"><?= sanitize($category['name']) ?></h1>
        <p class="fs-5 opacity-90 mb-0"><?= sanitize($category['description'] ?? 'Explore articles and tutorials in ' . $category['name']) ?></p>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <?php if (empty($posts)): ?>
                <div class="text-center py-5 glassmorphism rounded-4 shadow-sm p-5">
                    <i class="fas fa-folder-open display-1 text-muted opacity-50 mb-3"></i>
                    <h4 class="fw-bold">No Articles in Category</h4>
                    <p class="text-muted">There are currently no published articles under <?= sanitize($category['name']) ?>.</p>
                    <a href="<?= BASE_URL ?>blogs.php" class="btn btn-primary rounded-pill px-4">Explore All Blogs</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($posts as $post): ?>
                        <div class="col-md-6" data-aos="fade-up">
                            <div class="card h-100 border-0 glassmorphism blog-card shadow-sm">
                                <div class="blog-card-img-wrapper">
                                    <span class="badge bg-primary rounded-pill category-badge"><?= sanitize($category['name']) ?></span>
                                    <img src="<?= BASE_URL ?>assets/images/<?= sanitize($post['featured_image']) ?>" alt="<?= sanitize($post['title']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-post.jpg';">
                                </div>
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="d-flex align-items-center gap-2 small text-muted mb-2">
                                        <span><i class="far fa-calendar-alt me-1"></i><?= date('M j, Y', strtotime($post['created_at'])) ?></span>
                                        <span>•</span>
                                        <span><i class="far fa-clock me-1"></i><?= calculate_reading_time($post['content']) ?> min</span>
                                    </div>
                                    <h5 class="card-title fw-bold mb-2">
                                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($post['slug']) ?>" class="text-dark dark-text-light text-decoration-none hover-primary">
                                            <?= sanitize($post['title']) ?>
                                        </a>
                                    </h5>
                                    <p class="card-text text-muted small mb-4 flex-grow-1">
                                        <?= sanitize(truncate_text($post['short_description'], 90)) ?>
                                    </p>
                                    <div class="d-flex align-items-center justify-content-between pt-3 border-top border-light-subtle mt-auto">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= BASE_URL ?>assets/images/<?= sanitize($post['author_avatar']) ?>" alt="Author" class="rounded-circle" width="28" height="28" style="object-fit: cover;">
                                            <span class="small fw-semibold text-muted"><?= sanitize($post['author_name']) ?></span>
                                        </div>
                                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($post['slug']) ?>" class="btn btn-sm btn-light border rounded-pill px-3 hover-primary">Read Post</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php
                $base_link = BASE_URL . 'category.php?slug=' . urlencode($slug);
                echo render_pagination($total_posts, $per_page, $current_page, $base_link);
                ?>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
