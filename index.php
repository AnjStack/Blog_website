<?php
/**
 * BlogSphere CMS - Home Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$db = Database::getInstance();

// 1. Fetch Featured Blog Posts
$featured_stmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug, u.full_name as author_name, u.avatar as author_avatar 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    JOIN users u ON p.user_id = u.id 
    WHERE p.status = 'published' AND p.is_featured = 1 
    ORDER BY p.created_at DESC 
    LIMIT 3
");
$featured_posts = $featured_stmt->fetchAll();

// 2. Fetch Latest Blogs
$latest_stmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug, u.full_name as author_name, u.avatar as author_avatar 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    JOIN users u ON p.user_id = u.id 
    WHERE p.status = 'published' 
    ORDER BY p.created_at DESC 
    LIMIT 6
");
$latest_posts = $latest_stmt->fetchAll();

// 3. Fetch Trending Posts (by views)
$trending_stmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug, u.full_name as author_name 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    JOIN users u ON p.user_id = u.id 
    WHERE p.status = 'published' 
    ORDER BY p.views DESC 
    LIMIT 4
");
$trending_posts = $trending_stmt->fetchAll();

// 4. Fetch Editor's Pick Post
$editors_stmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug, u.full_name as author_name, u.avatar as author_avatar, u.bio as author_bio 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    JOIN users u ON p.user_id = u.id 
    WHERE p.status = 'published' AND p.is_editors_pick = 1 
    ORDER BY p.updated_at DESC 
    LIMIT 1
");
$editors_pick = $editors_stmt->fetch();

// 5. Fetch Categories
$cat_stmt = $db->query("
    SELECT c.*, COUNT(p.id) as post_count 
    FROM categories c 
    LEFT JOIN posts p ON c.id = p.category_id AND p.status = 'published' 
    GROUP BY c.id 
    ORDER BY post_count DESC 
    LIMIT 6
");
$popular_categories = $cat_stmt->fetchAll();

$page_title = "BlogSphere CMS | Premium Tech & Web Development Blog";
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Section 1: Hero Section -->
<section class="hero-section gradient-bg text-white position-relative">
    <div class="hero-shape-1"></div>
    <div class="hero-shape-2"></div>
    <div class="container position-relative z-1 py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-7" data-aos="fade-right">
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold text-uppercase tracking-wider mb-3 shadow-sm">
                    <i class="fas fa-sparkles me-1"></i> Knowledge Hub 2026
                </span>
                <h1 class="display-3 fw-extrabold mb-4 leading-tight">
                    Explore Modern Engineering, AI &amp; Web Architectures.
                </h1>
                <p class="fs-5 opacity-90 mb-4 pe-lg-4">
                    Stay ahead in technology with curated tutorials, deep-dive articles, security practices, and PHP 8+ engineering strategies.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= BASE_URL ?>blogs.php" class="btn btn-warning rounded-pill px-4 py-3 fw-bold text-dark shadow-lg">
                        <i class="fas fa-compass me-2"></i>Explore Articles
                    </a>
                    <a href="#newsletter-section" class="btn btn-outline-light rounded-pill px-4 py-3 fw-semibold">
                        <i class="far fa-envelope me-2"></i>Subscribe Free
                    </a>
                </div>
            </div>
            <div class="col-lg-5" data-aos="fade-left">
                <!-- Hero Featured Banner Card -->
                <?php if (!empty($featured_posts[0])): $fp = $featured_posts[0]; ?>
                <div class="card border-0 rounded-4 overflow-hidden shadow-2xl glassmorphism bg-white text-dark p-2">
                    <div class="position-relative rounded-4 overflow-hidden">
                        <img src="<?= BASE_URL ?>assets/images/<?= sanitize($fp['featured_image']) ?>" alt="<?= sanitize($fp['title']) ?>" class="img-fluid w-100" style="height: 260px; object-fit: cover;">
                        <span class="badge bg-primary position-absolute top-0 start-0 m-3 px-3 py-2 rounded-pill shadow-sm">Featured</span>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-2 small text-muted mb-2">
                            <span class="text-primary fw-bold"><?= sanitize($fp['category_name']) ?></span>
                            <span>•</span>
                            <span><?= calculate_reading_time($fp['content']) ?> min read</span>
                        </div>
                        <h4 class="card-title fw-bold mb-3">
                            <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($fp['slug']) ?>" class="text-dark text-decoration-none hover-primary">
                                <?= sanitize($fp['title']) ?>
                            </a>
                        </h4>
                        <p class="text-muted small mb-3"><?= sanitize(truncate_text($fp['short_description'], 110)) ?></p>
                        <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($fp['author_avatar']) ?>" alt="Author" class="rounded-circle" width="32" height="32" style="object-fit: cover;">
                                <span class="small fw-semibold"><?= sanitize($fp['author_name']) ?></span>
                            </div>
                            <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($fp['slug']) ?>" class="btn btn-sm btn-primary rounded-pill px-3">Read <i class="fas fa-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Section 2: Popular Categories Pills -->
<section class="py-5 bg-body">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4" data-aos="fade-up">
            <div>
                <span class="text-primary fw-bold text-uppercase small tracking-wider">Discover Topics</span>
                <h2 class="fw-bold m-0 dark-text-light">Popular Categories</h2>
            </div>
            <a href="<?= BASE_URL ?>blogs.php" class="btn btn-link text-primary fw-semibold text-decoration-none">View All <i class="fas fa-arrow-right ms-1"></i></a>
        </div>
        <div class="row g-3" data-aos="fade-up" data-aos-delay="100">
            <?php foreach ($popular_categories as $cat): ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="<?= BASE_URL ?>category.php?slug=<?= sanitize($cat['slug']) ?>" class="card border-0 glassmorphism text-center p-3 h-100 text-decoration-none hover-primary rounded-4 shadow-sm">
                        <div class="icon-box bg-primary-subtle text-primary rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="fas fa-folder-open fs-5"></i>
                        </div>
                        <h6 class="fw-bold mb-1 text-dark dark-text-light small"><?= sanitize($cat['name']) ?></h6>
                        <span class="small text-muted"><?= $cat['post_count'] ?> Articles</span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Section 3: Latest Blogs Grid -->
<section class="py-5 bg-light-subtle">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4" data-aos="fade-up">
            <div>
                <span class="text-primary fw-bold text-uppercase small tracking-wider">Fresh Contents</span>
                <h2 class="fw-bold m-0 dark-text-light">Latest Articles</h2>
            </div>
            <a href="<?= BASE_URL ?>blogs.php" class="btn btn-outline-primary rounded-pill px-4 btn-sm fw-semibold">Browse All</a>
        </div>
        <div class="row g-4">
            <?php foreach ($latest_posts as $post): ?>
                <div class="col-md-6 col-lg-4" data-aos="fade-up">
                    <div class="card h-100 border-0 glassmorphism blog-card shadow-sm">
                        <div class="blog-card-img-wrapper">
                            <span class="badge bg-primary rounded-pill category-badge"><?= sanitize($post['category_name']) ?></span>
                            <img src="<?= BASE_URL ?>assets/images/<?= sanitize($post['featured_image']) ?>" alt="<?= sanitize($post['title']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-post.jpg';">
                        </div>
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex align-items-center gap-3 small text-muted mb-2">
                                <span><i class="far fa-calendar-alt me-1"></i><?= date('M j, Y', strtotime($post['created_at'])) ?></span>
                                <span><i class="far fa-clock me-1"></i><?= calculate_reading_time($post['content']) ?> min</span>
                                <span><i class="far fa-eye me-1"></i><?= number_format($post['views']) ?></span>
                            </div>
                            <h5 class="card-title fw-bold mb-2">
                                <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($post['slug']) ?>" class="text-dark dark-text-light text-decoration-none hover-primary">
                                    <?= sanitize($post['title']) ?>
                                </a>
                            </h5>
                            <p class="card-text text-muted small mb-4 flex-grow-1">
                                <?= sanitize(truncate_text($post['short_description'], 100)) ?>
                            </p>
                            <div class="d-flex align-items-center justify-content-between pt-3 border-top border-light-subtle mt-auto">
                                <a href="<?= BASE_URL ?>author.php?id=<?= $post['user_id'] ?>" class="d-flex align-items-center gap-2 text-decoration-none text-muted hover-primary">
                                    <img src="<?= BASE_URL ?>assets/images/<?= sanitize($post['author_avatar']) ?>" alt="Author" class="rounded-circle" width="30" height="30" style="object-fit: cover;">
                                    <span class="small fw-semibold"><?= sanitize($post['author_name']) ?></span>
                                </a>
                                <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($post['slug']) ?>" class="btn btn-sm btn-light border rounded-pill px-3 hover-primary">Read <i class="fas fa-arrow-right ms-1 fs-7"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Section 4: Trending Posts & Editor's Pick Split -->
<section class="py-5 bg-body">
    <div class="container">
        <div class="row g-5">
            <!-- Left: Editor's Pick Highlight -->
            <div class="col-lg-6" data-aos="fade-right">
                <div class="d-flex align-items-center gap-2 mb-4">
                    <i class="fas fa-crown text-warning fs-4"></i>
                    <h3 class="fw-bold m-0 dark-text-light">Editor's Pick</h3>
                </div>
                <?php if ($editors_pick): ?>
                    <div class="card border-0 glassmorphism rounded-4 overflow-hidden shadow-lg p-3">
                        <img src="<?= BASE_URL ?>assets/images/<?= sanitize($editors_pick['featured_image']) ?>" class="card-img-top rounded-4 object-fit-cover" height="280" alt="Editor Pick">
                        <div class="card-body p-4">
                            <span class="badge bg-warning text-dark px-3 py-1 rounded-pill mb-2 fw-semibold"><?= sanitize($editors_pick['category_name']) ?></span>
                            <h3 class="fw-bold mb-3">
                                <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($editors_pick['slug']) ?>" class="text-dark dark-text-light text-decoration-none hover-primary">
                                    <?= sanitize($editors_pick['title']) ?>
                                </a>
                            </h3>
                            <p class="text-muted mb-4"><?= sanitize($editors_pick['short_description']) ?></p>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($editors_pick['author_avatar']) ?>" alt="Author" class="rounded-circle" width="45" height="45" style="object-fit: cover;">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark dark-text-light"><?= sanitize($editors_pick['author_name']) ?></h6>
                                    <small class="text-muted"><?= sanitize($editors_pick['author_bio'] ?? 'Senior Editor') ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Trending List with Numeric Counter -->
            <div class="col-lg-6" data-aos="fade-left">
                <div class="d-flex align-items-center gap-2 mb-4">
                    <i class="fas fa-fire text-danger fs-4"></i>
                    <h3 class="fw-bold m-0 dark-text-light">Trending Topics</h3>
                </div>
                <div class="d-flex flex-column gap-3">
                    <?php $rank = 1; foreach ($trending_posts as $tp): ?>
                        <div class="card border-0 glassmorphism p-3 rounded-4 shadow-sm">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rank-number text-primary fw-extrabold fs-2 opacity-50 pe-2">
                                    0<?= $rank++ ?>
                                </div>
                                <div class="overflow-hidden flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 small text-muted mb-1">
                                        <span class="badge bg-primary-subtle text-primary rounded-pill"><?= sanitize($tp['category_name']) ?></span>
                                        <span>•</span>
                                        <span><?= number_format($tp['views']) ?> views</span>
                                    </div>
                                    <h6 class="fw-bold mb-1">
                                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($tp['slug']) ?>" class="text-dark dark-text-light text-decoration-none hover-primary">
                                            <?= sanitize($tp['title']) ?>
                                        </a>
                                    </h6>
                                    <small class="text-muted">By <?= sanitize($tp['author_name']) ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 5: Newsletter Banner -->
<section id="newsletter-section" class="py-5">
    <div class="container">
        <div class="card border-0 gradient-bg text-white rounded-5 p-5 shadow-2xl position-relative overflow-hidden" data-aos="zoom-in">
            <div class="row align-items-center position-relative z-1">
                <div class="col-lg-7 mb-4 mb-lg-0">
                    <h2 class="display-6 fw-bold mb-2">Never Miss a Byte of Knowledge</h2>
                    <p class="fs-5 opacity-90 mb-0">Join over 15,000+ developers receiving weekly PHP updates, security tips, and UI insights.</p>
                </div>
                <div class="col-lg-5">
                    <form action="<?= BASE_URL ?>index.php" method="POST" class="newsletter-ajax-form">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                        <div class="input-group input-group-lg bg-white p-1 rounded-pill shadow-lg">
                            <input type="email" name="subscriber_email" class="form-control border-0 rounded-pill px-4 text-dark shadow-none" placeholder="Enter your email..." required>
                            <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold text-dark">Subscribe</button>
                        </div>
                    </form>
                    <div class="newsletter-message mt-2 text-center"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 6: FAQ Accordion -->
<section class="py-5 bg-light-subtle">
    <div class="container">
        <div class="text-center max-w-2xl mx-auto mb-5" data-aos="fade-up">
            <span class="text-primary fw-bold text-uppercase small tracking-wider">Got Questions?</span>
            <h2 class="fw-bold dark-text-light">Frequently Asked Questions</h2>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-8" data-aos="fade-up">
                <div class="accordion accordion-flush glassmorphism rounded-4 p-3 shadow-sm" id="faqAccordion">
                    <div class="accordion-item bg-transparent border-bottom">
                        <h2 class="accordion-header" id="headingOne">
                            <button class="accordion-button bg-transparent fw-bold text-dark dark-text-light shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                Is BlogSphere CMS completely free and open source?
                            </button>
                        </h2>
                        <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Yes! BlogSphere CMS is built with native PHP 8+, MySQL, and Bootstrap 5 without external framework lock-in, making it lightweight, fast, and easy to deploy on any server host.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item bg-transparent border-bottom">
                        <h2 class="accordion-header" id="headingTwo">
                            <button class="accordion-button collapsed bg-transparent fw-bold text-dark dark-text-light shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                How can I submit articles as an Author?
                            </button>
                        </h2>
                        <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Register a user account on BlogSphere. Once approved as an Author or Editor by the site Administrator, you gain access to the Admin CMS dashboard to write, manage drafts, and publish articles.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item bg-transparent border-0">
                        <h2 class="accordion-header" id="headingThree">
                            <button class="accordion-button collapsed bg-transparent fw-bold text-dark dark-text-light shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                How does security & XSS protection work?
                            </button>
                        </h2>
                        <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                All database transactions utilize PDO prepared statements with parameter binding to eliminate SQL Injection risk. All HTML output is escaped using <code>htmlspecialchars()</code>, and POST forms are validated against CSRF tokens.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
