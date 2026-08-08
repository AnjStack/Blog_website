<?php
/**
 * BlogSphere CMS - Sidebar Component
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

$db = Database::getInstance();

// Fetch Categories with Post Count
$sidebar_cats_stmt = $db->query("
    SELECT c.id, c.name, c.slug, COUNT(p.id) as post_count 
    FROM categories c 
    LEFT JOIN posts p ON c.id = p.category_id AND p.status = 'published'
    GROUP BY c.id 
    ORDER BY post_count DESC, c.name ASC 
    LIMIT 8
");
$sidebar_categories = $sidebar_cats_stmt->fetchAll();

// Fetch Popular Posts (by views)
$popular_posts_stmt = $db->query("
    SELECT id, title, slug, featured_image, created_at, views 
    FROM posts 
    WHERE status = 'published' 
    ORDER BY views DESC 
    LIMIT 4
");
$popular_posts = $popular_posts_stmt->fetchAll();

// Fetch Tags Cloud
$tags_stmt = $db->query("SELECT id, name, slug FROM tags ORDER BY name ASC LIMIT 15");
$all_tags = $tags_stmt->fetchAll();
?>

<div class="sidebar-wrapper d-flex flex-column gap-4">

    <!-- Widget 1: Search -->
    <div class="card border-0 glassmorphism shadow-sm rounded-4 p-4">
        <h5 class="fw-bold mb-3 border-start border-4 border-primary ps-3 text-dark dark-text-light">Search Articles</h5>
        <form action="<?= BASE_URL ?>search.php" method="GET" class="position-relative">
            <input type="text" name="q" class="form-control rounded-pill pe-5 ps-4 py-2 border-0 bg-light-subtle shadow-sm" placeholder="Type keyword..." value="<?= sanitize($_GET['q'] ?? '') ?>" required>
            <button type="submit" class="btn btn-primary rounded-circle position-absolute end-0 top-50 translate-middle-y me-1 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                <i class="fas fa-search fs-6"></i>
            </button>
        </form>
    </div>

    <!-- Widget 2: Popular Categories -->
    <div class="card border-0 glassmorphism shadow-sm rounded-4 p-4">
        <h5 class="fw-bold mb-3 border-start border-4 border-primary ps-3 text-dark dark-text-light">Categories</h5>
        <ul class="list-group list-group-flush bg-transparent border-0 gap-2">
            <?php foreach ($sidebar_categories as $cat): ?>
                <li class="list-group-item bg-transparent border-0 p-0">
                    <a href="<?= BASE_URL ?>category.php?slug=<?= sanitize($cat['slug']) ?>" class="d-flex justify-content-between align-items-center text-decoration-none text-secondary dark-text-muted hover-primary py-1">
                        <span><i class="fas fa-folder text-primary opacity-75 me-2"></i><?= sanitize($cat['name']) ?></span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3"><?= $cat['post_count'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Widget 3: Trending / Popular Posts -->
    <div class="card border-0 glassmorphism shadow-sm rounded-4 p-4">
        <h5 class="fw-bold mb-3 border-start border-4 border-primary ps-3 text-dark dark-text-light">Popular Posts</h5>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($popular_posts as $p): ?>
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= BASE_URL ?>assets/images/<?= sanitize($p['featured_image']) ?>" alt="<?= sanitize($p['title']) ?>" class="rounded-3 object-fit-cover flex-shrink-0 shadow-sm" width="70" height="70" onerror="this.src='https://images.unsplash.com/photo-1499750310107-5fef28a66643?auto=format&fit=crop&w=150&q=80'">
                    <div class="overflow-hidden">
                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($p['slug']) ?>" class="fw-bold text-dark dark-text-light text-decoration-none text-truncate d-block small mb-1 hover-primary" title="<?= sanitize($p['title']) ?>">
                            <?= sanitize(truncate_text($p['title'], 45)) ?>
                        </a>
                        <div class="d-flex align-items-center gap-2 small text-muted">
                            <span><i class="far fa-calendar-alt me-1"></i><?= date('M j, Y', strtotime($p['created_at'])) ?></span>
                            <span>•</span>
                            <span><i class="far fa-eye me-1"></i><?= number_format($p['views']) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Widget 4: Tag Cloud -->
    <?php if (!empty($all_tags)): ?>
    <div class="card border-0 glassmorphism shadow-sm rounded-4 p-4">
        <h5 class="fw-bold mb-3 border-start border-4 border-primary ps-3 text-dark dark-text-light">Popular Tags</h5>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($all_tags as $t): ?>
                <a href="<?= BASE_URL ?>search.php?tag=<?= sanitize($t['slug']) ?>" class="btn btn-sm btn-light border rounded-pill px-3 py-1 text-secondary dark-text-light hover-primary">
                    #<?= sanitize($t['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Widget 5: Newsletter Subscription -->
    <div class="card border-0 gradient-bg text-white shadow-lg rounded-4 p-4 text-center position-relative overflow-hidden">
        <div class="position-relative z-1">
            <div class="icon-circle bg-white text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center shadow" style="width: 54px; height: 54px;">
                <i class="fas fa-paper-plane fs-4"></i>
            </div>
            <h5 class="fw-bold mb-2">Subscribe to Newsletter</h5>
            <p class="small opacity-90 mb-3">Get the latest web dev guides and security updates directly in your inbox.</p>
            <form action="<?= BASE_URL ?>index.php" method="POST" class="newsletter-ajax-form">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                <div class="mb-2">
                    <input type="email" name="subscriber_email" class="form-control rounded-pill px-3 py-2 border-0 shadow-sm text-dark" placeholder="Enter your email..." required>
                </div>
                <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold w-100 text-dark shadow-sm">Join Now</button>
            </form>
            <div class="newsletter-message mt-2 small"></div>
        </div>
    </div>

</div>
