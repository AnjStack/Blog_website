<?php
/**
 * BlogSphere CMS - Author Profile & Posts Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pagination.php';

$db = Database::getInstance();
$author_id = (int)($_GET['id'] ?? 0);

if ($author_id <= 0) redirect(BASE_URL . 'blogs.php');

// Fetch Author Details
$author_stmt = $db->prepare("SELECT id, username, full_name, avatar, bio, role, created_at FROM users WHERE id = :id AND status = 'active' LIMIT 1");
$author_stmt->execute([':id' => $author_id]);
$author = $author_stmt->fetch();

if (!$author) redirect(BASE_URL . '404.php');

$current_page = max(1, (int)($_GET['page'] ?? 1));
$per_page = (int)get_setting('posts_per_page', '6');
$offset = ($current_page - 1) * $per_page;

// Count Posts by Author
$count_stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = :user_id AND status = 'published'");
$count_stmt->execute([':user_id' => $author_id]);
$total_posts = (int)$count_stmt->fetchColumn();

// Fetch Author Posts
$posts_stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.user_id = :user_id AND p.status = 'published' 
    ORDER BY p.created_at DESC 
    LIMIT :offset, :per_page
");
$posts_stmt->bindValue(':user_id', $author_id, PDO::PARAM_INT);
$posts_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$posts_stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
$posts_stmt->execute();
$posts = $posts_stmt->fetchAll();

$page_title = sanitize($author['full_name']) . " Profile | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Author Profile Header -->
<section class="py-5 bg-light-subtle border-bottom">
    <div class="container">
        <div class="card border-0 glassmorphism rounded-4 p-4 shadow-sm">
            <div class="d-flex flex-column flex-md-row align-items-center gap-4 text-center text-md-start">
                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($author['avatar']) ?>" alt="Author" class="rounded-circle shadow" width="110" height="110" style="object-fit: cover;">
                <div>
                    <span class="badge bg-primary text-uppercase px-3 py-1 rounded-pill mb-2"><?= sanitize($author['role']) ?></span>
                    <h2 class="fw-extrabold mb-1 text-dark dark-text-light"><?= sanitize($author['full_name']) ?></h2>
                    <p class="text-muted mb-3 max-w-xl"><?= sanitize($author['bio'] ?? 'Writer and contributor at BlogSphere CMS.') ?></p>
                    <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-md-start text-muted small">
                        <span><i class="fas fa-newspaper text-primary me-1"></i><?= $total_posts ?> Published Articles</span>
                        <span>•</span>
                        <span><i class="fas fa-calendar-alt text-primary me-1"></i>Joined <?= date('M Y', strtotime($author['created_at'])) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Author Posts Grid -->
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <h4 class="fw-bold mb-4 border-start border-4 border-primary ps-3 text-dark dark-text-light">Articles by <?= sanitize($author['full_name']) ?></h4>
            <?php if (empty($posts)): ?>
                <div class="text-center py-5 glassmorphism rounded-4 shadow-sm p-5">
                    <p class="text-muted">This author has not published any articles yet.</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($posts as $post): ?>
                        <div class="col-md-6" data-aos="fade-up">
                            <div class="card h-100 border-0 glassmorphism blog-card shadow-sm">
                                <div class="blog-card-img-wrapper">
                                    <span class="badge bg-primary rounded-pill category-badge"><?= sanitize($post['category_name']) ?></span>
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
                                    <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($post['slug']) ?>" class="btn btn-sm btn-light border rounded-pill px-3 hover-primary align-self-start mt-auto">Read Article</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php
                $base_link = BASE_URL . 'author.php?id=' . $author_id;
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
