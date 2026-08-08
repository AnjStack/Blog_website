<?php
/**
 * BlogSphere CMS - Single Blog Article View Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$db = Database::getInstance();
$slug = sanitize($_GET['slug'] ?? '');

if (empty($slug)) {
    redirect(BASE_URL . '404.php');
}

// Fetch Article Details
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug, u.id as author_id, u.full_name as author_name, u.avatar as author_avatar, u.bio as author_bio 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    JOIN users u ON p.user_id = u.id 
    WHERE p.slug = :slug AND p.status = 'published' 
    LIMIT 1
");
$stmt->execute([':slug' => $slug]);
$post = $stmt->fetch();

if (!$post) {
    redirect(BASE_URL . '404.php');
}

// Increment View Counter atomically
$db->prepare("UPDATE posts SET views = views + 1 WHERE id = :id")->execute([':id' => $post['id']]);

// Fetch Article Tags
$tags_stmt = $db->prepare("
    SELECT t.name, t.slug 
    FROM tags t 
    JOIN post_tags pt ON t.id = pt.tag_id 
    WHERE pt.post_id = :post_id
");
$tags_stmt->execute([':post_id' => $post['id']]);
$post_tags = $tags_stmt->fetchAll();

// Fetch Related Posts (same category, excluding current)
$related_stmt = $db->prepare("
    SELECT p.title, p.slug, p.featured_image, p.created_at 
    FROM posts p 
    WHERE p.category_id = :cat_id AND p.id != :post_id AND p.status = 'published' 
    ORDER BY p.created_at DESC 
    LIMIT 3
");
$related_stmt->execute([':cat_id' => $post['category_id'], ':post_id' => $post['id']]);
$related_posts = $related_stmt->fetchAll();

// Previous & Next Articles
$prev_stmt = $db->prepare("SELECT title, slug FROM posts WHERE id < :id AND status = 'published' ORDER BY id DESC LIMIT 1");
$prev_stmt->execute([':id' => $post['id']]);
$prev_post = $prev_stmt->fetch();

$next_stmt = $db->prepare("SELECT title, slug FROM posts WHERE id > :id AND status = 'published' ORDER BY id ASC LIMIT 1");
$next_stmt->execute([':id' => $post['id']]);
$next_post = $next_stmt->fetch();

// Handle Comment Form Submission
$comment_error = '';
$comment_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $token = $_POST['csrf_token'] ?? '';
    $name = sanitize($_POST['name'] ?? '');
    $raw_email = trim($_POST['email'] ?? '');
    $email = is_valid_email($raw_email) ? $raw_email : false;
    $comment_body = sanitize($_POST['comment'] ?? '');
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

    if (!verify_csrf($token)) {
        $comment_error = 'Security session expired. Please refresh the page.';
    } elseif (empty($name) || !$email || empty($comment_body)) {
        $comment_error = 'Please fill out all required fields with a valid, existing email address (e.g. user@gmail.com).';
    } else {
        $user_id = is_logged_in() ? $_SESSION['user_id'] : null;
        $auto_approve = get_setting('comments_auto_approve', '1') === '1';
        $status = $auto_approve ? 'approved' : 'pending';

        $ins_stmt = $db->prepare("
            INSERT INTO comments (post_id, user_id, parent_id, name, email, comment, status) 
            VALUES (:post_id, :user_id, :parent_id, :name, :email, :comment, :status)
        ");
        $ins_stmt->execute([
            ':post_id' => $post['id'],
            ':user_id' => $user_id,
            ':parent_id' => $parent_id,
            ':name' => $name,
            ':email' => $email,
            ':comment' => $comment_body,
            ':status' => $status
        ]);

        if ($auto_approve) {
            $comment_success = 'Thank you! Your comment has been posted.';

            // Notify Newsletter Subscribers and Parent Commenter
            $article_url = BASE_URL . 'blog.php?slug=' . $post['slug'];
            $sub_body = "
                <h2>💬 New Comment / Reply Posted</h2>
                <p><strong>" . htmlspecialchars($name) . "</strong> left a comment on <strong>" . htmlspecialchars($post['title']) . "</strong>:</p>
                <blockquote style='border-left: 4px solid #6366f1; padding-left: 12px; color: #475569; margin: 15px 0;'>\"" . htmlspecialchars($comment_body) . "\"</blockquote>
                <p><a href='{$article_url}#comments' class='btn'>Join Discussion</a></p>
            ";
            notify_newsletter_subscribers("New Comment on: " . $post['title'] . " - BlogSphere", $sub_body);

            if ($parent_id) {
                $parent_stmt = $db->prepare("SELECT email, name FROM comments WHERE id = :id LIMIT 1");
                $parent_stmt->execute([':id' => $parent_id]);
                $parent = $parent_stmt->fetch();
                if ($parent && !empty($parent['email']) && $parent['email'] !== $email) {
                    send_email($parent['email'], "New Reply to your comment on: " . $post['title'], "
                        <h2>💬 Someone replied to your comment!</h2>
                        <p>Hi <strong>" . htmlspecialchars($parent['name']) . "</strong>,</p>
                        <p><strong>" . htmlspecialchars($name) . "</strong> replied to your comment on <strong>" . htmlspecialchars($post['title']) . "</strong>:</p>
                        <blockquote style='border-left: 4px solid #6366f1; padding-left: 12px; color: #475569; margin: 15px 0;'>\"" . htmlspecialchars($comment_body) . "\"</blockquote>
                        <p><a href='{$article_url}#comments' class='btn'>View &amp; Reply</a></p>
                    ");
                }
            }
        } else {
            $comment_success = 'Thank you! Your comment has been submitted and is awaiting administrator approval.';
        }
    }
}

// Fetch All Approved Comments for this Post (parents & replies)
$all_comments_stmt = $db->prepare("
    SELECT c.*, u.avatar as user_avatar, u.role as user_role 
    FROM comments c 
    LEFT JOIN users u ON c.user_id = u.id 
    WHERE c.post_id = :post_id AND c.status = 'approved' 
    ORDER BY c.created_at ASC
");
$all_comments_stmt->execute([':post_id' => $post['id']]);
$raw_comments = $all_comments_stmt->fetchAll();

$comments = [];
$replies_map = [];

foreach ($raw_comments as $comm) {
    if (empty($comm['parent_id'])) {
        $comments[] = $comm;
    } else {
        $replies_map[$comm['parent_id']][] = $comm;
    }
}

// Meta & SEO setup
$page_title = sanitize($post['meta_title'] ?: $post['title']) . ' | BlogSphere CMS';
$meta_desc  = sanitize($post['meta_description'] ?: $post['short_description']);
$meta_keys  = sanitize($post['meta_keywords'] ?: 'blog, tutorial, php');
$og_image   = BASE_URL . 'assets/images/' . $post['featured_image'];

$user_id = is_logged_in() ? $_SESSION['user_id'] : 0;
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$has_liked = has_user_liked($post['id'], $ip);
$has_bookmarked = $user_id > 0 ? has_user_bookmarked($user_id, $post['id']) : false;
$likes_count = get_post_likes($post['id']);

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Single Blog Article Header -->
<section class="py-5 bg-light-subtle position-relative border-bottom">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>category.php?slug=<?= sanitize($post['category_slug']) ?>" class="text-decoration-none text-primary"><?= sanitize($post['category_name']) ?></a></li>
                        <li class="breadcrumb-item active text-truncate max-w-xs" aria-current="page"><?= sanitize($post['title']) ?></li>
                    </ol>
                </nav>
                <span class="badge bg-primary px-3 py-2 rounded-pill fw-semibold mb-3"><?= sanitize($post['category_name']) ?></span>
                <h1 class="display-4 fw-extrabold mb-4 text-dark dark-text-light"><?= sanitize($post['title']) ?></h1>
                
                <!-- Author & Meta Details -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 glassmorphism rounded-4 shadow-sm">
                    <div class="d-flex align-items-center gap-3">
                        <a href="<?= BASE_URL ?>author.php?id=<?= $post['author_id'] ?>">
                            <img src="<?= BASE_URL ?>assets/images/<?= sanitize($post['author_avatar']) ?>" alt="Author" class="rounded-circle shadow-sm" width="50" height="50" style="object-fit: cover;">
                        </a>
                        <div>
                            <h6 class="fw-bold mb-0"><a href="<?= BASE_URL ?>author.php?id=<?= $post['author_id'] ?>" class="text-dark dark-text-light text-decoration-none hover-primary"><?= sanitize($post['author_name']) ?></a></h6>
                            <small class="text-muted">Published on <?= date('F j, Y', strtotime($post['created_at'])) ?></small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-4 text-muted small">
                        <span><i class="far fa-clock me-1 text-primary"></i><?= calculate_reading_time($post['content']) ?> min read</span>
                        <span><i class="far fa-eye me-1 text-primary"></i><?= number_format($post['views']) ?> views</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Image Banner -->
<div class="container my-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="rounded-4 overflow-hidden shadow-lg position-relative">
                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($post['featured_image']) ?>" alt="<?= sanitize($post['title']) ?>" class="img-fluid w-100 object-fit-cover" style="max-height: 480px;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-post.jpg';">
            </div>
        </div>
    </div>
</div>

<!-- Article Content & Sidebar Grid -->
<div class="container py-4">
    <div class="row justify-content-center g-5">
        <div class="col-lg-8">

            <!-- Floating / Action Tools (Like, Bookmark, Print, Share) -->
            <div class="d-flex align-items-center justify-content-between p-3 glassmorphism rounded-4 shadow-sm mb-4">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm <?= $has_liked ? 'btn-danger' : 'btn-outline-danger' ?> rounded-pill px-3 fw-semibold" id="btn-like-post" data-post-id="<?= $post['id'] ?>">
                        <i class="fas fa-heart me-1"></i> Like (<span id="like-count"><?= $likes_count ?></span>)
                    </button>
                    <button type="button" class="btn btn-sm <?= $has_bookmarked ? 'btn-primary' : 'btn-outline-primary' ?> rounded-pill px-3 fw-semibold" id="btn-bookmark-post" data-post-id="<?= $post['id'] ?>">
                        <i class="fas fa-bookmark me-1"></i> Bookmark
                    </button>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-light border rounded-circle" onclick="window.print()" title="Print Article"><i class="fas fa-print"></i></button>
                    <button type="button" class="btn btn-sm btn-light border rounded-circle" onclick="copyToClipboard('<?= sanitize($og_url) ?>')" title="Copy Article URL"><i class="fas fa-link"></i></button>
                    <a href="https://twitter.com/intent/tweet?text=<?= urlencode($post['title']) ?>&url=<?= urlencode($og_url) ?>" target="_blank" class="btn btn-sm btn-light border rounded-circle text-info"><i class="fab fa-twitter"></i></a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($og_url) ?>" target="_blank" class="btn btn-sm btn-light border rounded-circle text-primary"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>

            <!-- Table of Contents Auto Box -->
            <div class="card border-0 glassmorphism rounded-4 p-4 mb-4 toc-box" id="table-of-contents-box">
                <h5 class="fw-bold mb-3 text-dark dark-text-light"><i class="fas fa-list-ul me-2 text-primary"></i>Table of Contents</h5>
                <div id="table-of-contents-list"></div>
            </div>

            <!-- Main Article HTML Content -->
            <article class="single-blog-content text-dark dark-text-light mb-5">
                <?= $post['content'] ?>
            </article>

            <!-- Tags Cloud -->
            <?php if (!empty($post_tags)): ?>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-5 pt-3 border-top">
                    <span class="fw-bold me-2 text-muted"><i class="fas fa-tags me-1"></i>Tags:</span>
                    <?php foreach ($post_tags as $t): ?>
                        <a href="<?= BASE_URL ?>search.php?tag=<?= sanitize($t['slug']) ?>" class="btn btn-sm btn-light border rounded-pill px-3 hover-primary">#<?= sanitize($t['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Author Card Widget -->
            <div class="card border-0 glassmorphism rounded-4 p-4 mb-5 shadow-sm">
                <div class="d-flex align-items-start gap-4">
                    <img src="<?= BASE_URL ?>assets/images/<?= sanitize($post['author_avatar']) ?>" alt="Author" class="rounded-circle shadow-sm" width="70" height="70" style="object-fit: cover;">
                    <div>
                        <span class="text-primary fw-bold small text-uppercase">Written By</span>
                        <h5 class="fw-bold mb-1 text-dark dark-text-light"><?= sanitize($post['author_name']) ?></h5>
                        <p class="text-muted small mb-3"><?= sanitize($post['author_bio'] ?? 'Content Lead at BlogSphere CMS.') ?></p>
                        <a href="<?= BASE_URL ?>author.php?id=<?= $post['author_id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">View All Posts by Author</a>
                    </div>
                </div>
            </div>

            <!-- Previous & Next Article Navigation -->
            <div class="row g-3 mb-5">
                <div class="col-6">
                    <?php if ($prev_post): ?>
                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($prev_post['slug']) ?>" class="card border-0 glassmorphism p-3 rounded-4 h-100 text-decoration-none hover-primary">
                            <span class="small text-muted mb-1"><i class="fas fa-arrow-left me-1"></i> Previous Article</span>
                            <h6 class="fw-bold mb-0 text-dark dark-text-light text-truncate"><?= sanitize($prev_post['title']) ?></h6>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="col-6 text-end">
                    <?php if ($next_post): ?>
                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($next_post['slug']) ?>" class="card border-0 glassmorphism p-3 rounded-4 h-100 text-decoration-none hover-primary">
                            <span class="small text-muted mb-1">Next Article <i class="fas fa-arrow-right ms-1"></i></span>
                            <h6 class="fw-bold mb-0 text-dark dark-text-light text-truncate"><?= sanitize($next_post['title']) ?></h6>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Related Posts Grid -->
            <?php if (!empty($related_posts)): ?>
                <div class="mb-5">
                    <h4 class="fw-bold mb-4 border-start border-4 border-primary ps-3 text-dark dark-text-light">Related Articles</h4>
                    <div class="row g-3">
                        <?php foreach ($related_posts as $rp): ?>
                            <div class="col-md-4">
                                <div class="card h-100 border-0 glassmorphism rounded-4 overflow-hidden shadow-sm">
                                    <img src="<?= BASE_URL ?>assets/images/<?= sanitize($rp['featured_image']) ?>" class="card-img-top object-fit-cover" height="140" alt="Related">
                                    <div class="card-body p-3">
                                        <h6 class="fw-bold mb-2">
                                            <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($rp['slug']) ?>" class="text-dark dark-text-light text-decoration-none hover-primary text-truncate d-block">
                                                <?= sanitize($rp['title']) ?>
                                            </a>
                                        </h6>
                                        <small class="text-muted"><i class="far fa-calendar-alt me-1"></i><?= date('M j, Y', strtotime($rp['created_at'])) ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Comment Section -->
            <div id="comments-section" class="card border-0 glassmorphism rounded-4 p-4 shadow-sm">
                <h4 class="fw-bold mb-4 text-dark dark-text-light">Discussion &amp; Comments (<?= count($comments) ?>)</h4>

                <?php if ($comment_error): ?>
                    <div class="alert alert-danger rounded-3 mb-4"><?= sanitize($comment_error) ?></div>
                <?php endif; ?>

                <?php if ($comment_success): ?>
                    <div class="alert alert-success rounded-3 mb-4"><?= sanitize($comment_success) ?></div>
                <?php endif; ?>

                <!-- List Approved Comments -->
                <?php if (empty($comments)): ?>
                    <p class="text-muted py-3">No comments yet. Be the first to start the discussion!</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-4 mb-5">
                        <?php foreach ($comments as $c): ?>
                            <div class="d-flex gap-3">
                                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($c['user_avatar'] ?? 'default-avatar.png') ?>" alt="User" class="rounded-circle shadow-sm flex-shrink-0" width="45" height="45" style="object-fit: cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-avatar.png';">
                                <div class="bg-body-tertiary p-3 rounded-4 flex-grow-1">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <h6 class="fw-bold mb-0 text-dark dark-text-light"><?= sanitize($c['name']) ?></h6>
                                            <?php if (!empty($c['user_role']) && in_array($c['user_role'], ['admin', 'editor', 'author'])): ?>
                                                <span class="badge bg-primary rounded-pill extra-small">Admin</span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted"><?= time_ago($c['created_at']) ?></small>
                                    </div>
                                    <p class="mb-2 text-secondary dark-text-muted small"><?= nl2br(sanitize($c['comment'])) ?></p>

                                    <button type="button" class="btn btn-sm btn-link text-primary text-decoration-none p-0 fw-semibold extra-small" onclick="replyToComment(<?= $c['id'] ?>, '<?= sanitize(addslashes($c['name'])) ?>')">
                                        <i class="fas fa-reply me-1"></i>Reply
                                    </button>

                                    <!-- Render Nested Admin / User Replies -->
                                    <?php if (!empty($replies_map[$c['id']])): ?>
                                        <div class="mt-3 ps-3 border-start border-3 border-primary d-flex flex-column gap-3">
                                            <?php foreach ($replies_map[$c['id']] as $r): ?>
                                                <div class="d-flex gap-3 bg-white p-3 rounded-3 shadow-xs">
                                                    <img src="<?= BASE_URL ?>assets/images/<?= sanitize($r['user_avatar'] ?? 'default-avatar.png') ?>" alt="User" class="rounded-circle shadow-sm flex-shrink-0" width="36" height="36" style="object-fit: cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>assets/images/default-avatar.png';">
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <h6 class="fw-bold mb-0 text-dark small"><?= sanitize($r['name']) ?></h6>
                                                                <?php if (!empty($r['user_role']) && in_array($r['user_role'], ['admin', 'editor', 'author'])): ?>
                                                                    <span class="badge bg-primary rounded-pill extra-small">Admin / Author</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <small class="text-muted extra-small"><?= time_ago($r['created_at']) ?></small>
                                                        </div>
                                                        <p class="mb-0 text-secondary small"><?= nl2br(sanitize($r['comment'])) ?></p>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Add Comment Form -->
                <div class="pt-4 border-top">
                    <h5 class="fw-bold mb-3 text-dark dark-text-light">Leave a Comment</h5>
                    <form action="<?= BASE_URL ?>blog.php?slug=<?= sanitize($post['slug']) ?>#comments-section" method="POST" id="comment-form">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                        <input type="hidden" name="parent_id" id="comment-parent-id" value="">
                        
                        <div id="replying-to-indicator" class="alert alert-info py-2 px-3 small d-none mb-3 justify-content-between align-items-center">
                            <span>Replying to <strong id="replying-to-name"></strong></span>
                            <button type="button" class="btn-close btn-sm" onclick="cancelReply()"></button>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Your Name *</label>
                                <input type="text" name="name" class="form-control rounded-3 border-0 bg-light-subtle" required value="<?= sanitize(get_current_user_data()['full_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Your Email *</label>
                                <input type="email" name="email" class="form-control rounded-3 border-0 bg-light-subtle" required value="<?= sanitize(get_current_user_data()['email'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Comment *</label>
                            <textarea name="comment" rows="4" class="form-control rounded-3 border-0 bg-light-subtle" placeholder="Write your thoughts..." required></textarea>
                        </div>
                        <button type="submit" name="submit_comment" class="btn btn-primary rounded-pill px-4 fw-bold">Post Comment</button>
                    </form>
                </div>
            </div>

        </div>

        <!-- Sidebar Column -->
        <div class="col-lg-4">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
