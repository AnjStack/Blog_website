<?php
/**
 * BlogSphere CMS - Admin Dashboard
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$admin_page_title = "Dashboard Statistics | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-extrabold mb-1">Dashboard Overview</h3>
                <p class="text-muted small mb-0">System performance, content analytics, and recent activities.</p>
            </div>
            <a href="<?= BASE_URL ?>admin/blog-add.php" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                <i class="fas fa-plus-circle me-2"></i>Create New Blog
            </a>
        </div>

        <?php
        $db = Database::getInstance();

        // 1. Statistics Queries
        $total_blogs      = (int)$db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
        $published_blogs  = (int)$db->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn();
        $draft_blogs      = (int)$db->query("SELECT COUNT(*) FROM posts WHERE status = 'draft'")->fetchColumn();
        $total_categories = (int)$db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        $total_users      = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $total_comments   = (int)$db->query("SELECT COUNT(*) FROM comments")->fetchColumn();
        $pending_comments = (int)$db->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
        $total_views      = (int)$db->query("SELECT SUM(views) FROM posts")->fetchColumn();
        $monthly_visitors = number_format($total_views * 3.2);

        // Recent Posts
        $recent_posts = $db->query("
            SELECT p.*, c.name as category_name, u.full_name as author_name 
            FROM posts p 
            JOIN categories c ON p.category_id = c.id 
            JOIN users u ON p.user_id = u.id 
            ORDER BY p.created_at DESC 
            LIMIT 5
        ")->fetchAll();

        // Recent Comments
        $recent_comments = $db->query("
            SELECT c.*, p.title as post_title, p.slug as post_slug 
            FROM comments c 
            JOIN posts p ON c.post_id = p.id 
            ORDER BY c.created_at DESC 
            LIMIT 5
        ")->fetchAll();
        ?>

        <!-- Stat Cards Grid -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card border-0 bg-white p-4 stat-card border-start border-4 border-primary shadow-sm">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fw-semibold small text-uppercase">Total Blogs</span>
                            <h2 class="fw-extrabold mb-0 mt-1"><?= number_format($total_blogs) ?></h2>
                            <small class="text-success"><i class="fas fa-check-circle me-1"></i><?= $published_blogs ?> Published | <?= $draft_blogs ?> Drafts</small>
                        </div>
                        <div class="stat-icon bg-primary-subtle text-primary">
                            <i class="fas fa-newspaper"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 bg-white p-4 stat-card border-start border-4 border-info shadow-sm">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fw-semibold small text-uppercase">Total Views</span>
                            <h2 class="fw-extrabold mb-0 mt-1"><?= number_format($total_views) ?></h2>
                            <small class="text-muted"><i class="fas fa-chart-line me-1 text-info"></i>~<?= $monthly_visitors ?> Visitors/mo</small>
                        </div>
                        <div class="stat-icon bg-info-subtle text-info">
                            <i class="fas fa-eye"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 bg-white p-4 stat-card border-start border-4 border-warning shadow-sm">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fw-semibold small text-uppercase">Comments</span>
                            <h2 class="fw-extrabold mb-0 mt-1"><?= number_format($total_comments) ?></h2>
                            <small class="text-warning"><i class="fas fa-clock me-1"></i><?= $pending_comments ?> Pending Approval</small>
                        </div>
                        <div class="stat-icon bg-warning-subtle text-warning">
                            <i class="fas fa-comments"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 bg-white p-4 stat-card border-start border-4 border-success shadow-sm">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fw-semibold small text-uppercase">Total Users</span>
                            <h2 class="fw-extrabold mb-0 mt-1"><?= number_format($total_users) ?></h2>
                            <small class="text-muted"><i class="fas fa-folder me-1 text-success"></i><?= $total_categories ?> Categories</small>
                        </div>
                        <div class="stat-icon bg-success-subtle text-success">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Posts & Comments Tables -->
        <div class="row g-4">
            <!-- Recent Blogs Table -->
            <div class="col-lg-7">
                <div class="card border-0 bg-white rounded-4 shadow-sm p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Recent Blog Posts</h5>
                        <a href="<?= BASE_URL ?>admin/blogs.php" class="btn btn-sm btn-link text-primary text-decoration-none">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-muted text-uppercase">
                                    <th>Article</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Views</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_posts as $rp): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= BASE_URL ?>assets/images/<?= sanitize($rp['featured_image']) ?>" class="rounded-3 object-fit-cover" width="45" height="45" onerror="this.src='<?= BASE_URL ?>assets/images/default-post.jpg'">
                                                <div>
                                                    <a href="<?= BASE_URL ?>admin/blog-edit.php?id=<?= $rp['id'] ?>" class="fw-bold text-dark text-decoration-none text-truncate d-block" style="max-width: 220px;">
                                                        <?= sanitize($rp['title']) ?>
                                                    </a>
                                                    <small class="text-muted"><?= date('M j, Y', strtotime($rp['created_at'])) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= sanitize($rp['category_name']) ?></span></td>
                                        <td>
                                            <span class="badge bg-<?= $rp['status'] === 'published' ? 'success' : 'secondary' ?> rounded-pill text-capitalize">
                                                <?= sanitize($rp['status']) ?>
                                            </span>
                                        </td>
                                        <td class="fw-semibold text-muted"><?= number_format($rp['views']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Comments Table -->
            <div class="col-lg-5">
                <div class="card border-0 bg-white rounded-4 shadow-sm p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Recent Comments</h5>
                        <a href="<?= BASE_URL ?>admin/comments.php" class="btn btn-sm btn-link text-primary text-decoration-none">Manage</a>
                    </div>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($recent_comments as $rc): ?>
                            <div class="p-3 bg-light-subtle rounded-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="fw-bold small text-dark"><?= sanitize($rc['name']) ?></span>
                                    <span class="badge bg-<?= $rc['status'] === 'approved' ? 'success' : ($rc['status'] === 'pending' ? 'warning text-dark' : 'danger') ?> rounded-pill small">
                                        <?= sanitize($rc['status']) ?>
                                    </span>
                                </div>
                                <p class="small text-muted mb-1 text-truncate" style="max-width: 320px;"><?= sanitize($rc['comment']) ?></p>
                                <small class="text-primary font-monospace opacity-75">On: <?= sanitize(truncate_text($rc['post_title'], 35)) ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
