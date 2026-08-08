<?php
/**
 * BlogSphere CMS - All Blogs Directory Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pagination.php';

$db = Database::getInstance();

// Filters & Sorting parameters
$selected_category = sanitize($_GET['category'] ?? '');
$sort = sanitize($_GET['sort'] ?? 'latest');
$current_page = max(1, (int)($_GET['page'] ?? 1));
$per_page = (int)get_setting('posts_per_page', '6');
$offset = ($current_page - 1) * $per_page;

// Build Query Conditions
$where = ["p.status = 'published'"];
$params = [];

if ($selected_category) {
    $where[] = "c.slug = :cat_slug";
    $params[':cat_slug'] = $selected_category;
}

$where_clause = implode(' AND ', $where);

// Determine Order By
$order_by = "p.created_at DESC";
if ($sort === 'popular') $order_by = "p.views DESC";
if ($sort === 'oldest') $order_by = "p.created_at ASC";

// Count Total Items
$count_stmt = $db->prepare("
    SELECT COUNT(*) 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    WHERE $where_clause
");
foreach ($params as $k => $v) {
    $count_stmt->bindValue($k, $v);
}
$count_stmt->execute();
$total_posts = (int)$count_stmt->fetchColumn();

// Fetch Posts
$sql = "
    SELECT p.*, c.name as category_name, c.slug as category_slug, u.full_name as author_name, u.avatar as author_avatar 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    JOIN users u ON p.user_id = u.id 
    WHERE $where_clause 
    ORDER BY $order_by 
    LIMIT :offset, :per_page
";
$stmt = $db->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

// Fetch All Categories for Filter Bar
$all_cats = $db->query("SELECT name, slug FROM categories ORDER BY name ASC")->fetchAll();

$page_title = "All Articles & Tutorials | BlogSphere CMS";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Header Banner -->
<section class="py-5 gradient-bg text-white">
    <div class="container text-center">
        <h1 class="display-4 fw-extrabold mb-2">Explore All Articles</h1>
        <p class="fs-5 opacity-90 mb-0">Browse our comprehensive directory of tutorials, engineering guides, and technology insights.</p>
    </div>
</section>

<!-- Main Directory Content -->
<div class="container py-5">
    <!-- Filter & Sorting Bar -->
    <div class="card border-0 glassmorphism p-3 rounded-4 shadow-sm mb-4">
        <form action="<?= BASE_URL ?>blogs.php" method="GET" class="row g-3 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0 text-muted"><i class="fas fa-filter"></i></span>
                    <select name="category" class="form-select border-0 shadow-none bg-transparent fw-semibold" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($all_cats as $cat): ?>
                            <option value="<?= sanitize($cat['slug']) ?>" <?= $selected_category === $cat['slug'] ? 'selected' : '' ?>>
                                <?= sanitize($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="col-md-5 ms-auto">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0 text-muted"><i class="fas fa-sort-amount-down"></i></span>
                    <select name="sort" class="form-select border-0 shadow-none bg-transparent fw-semibold" onchange="this.form.submit()">
                        <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Sort By: Latest</option>
                        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Sort By: Most Views</option>
                        <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Sort By: Oldest</option>
                    </select>
                </div>
            </div>
        </form>
    </div>

    <!-- Posts Grid -->
    <div class="row g-4">
        <div class="col-lg-8">
            <?php if (empty($posts)): ?>
                <div class="text-center py-5 glassmorphism rounded-4 shadow-sm p-5">
                    <i class="fas fa-folder-open display-1 text-muted opacity-50 mb-3"></i>
                    <h4 class="fw-bold">No Articles Found</h4>
                    <p class="text-muted">There are no articles matching your current filter criteria.</p>
                    <a href="<?= BASE_URL ?>blogs.php" class="btn btn-primary rounded-pill px-4">Reset Filters</a>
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

                <!-- Pagination Component -->
                <?php
                $base_link = BASE_URL . 'blogs.php?category=' . urlencode($selected_category) . '&sort=' . urlencode($sort);
                echo render_pagination($total_posts, $per_page, $current_page, $base_link);
                ?>
            <?php endif; ?>
        </div>

        <!-- Sidebar Column -->
        <div class="col-lg-4">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
