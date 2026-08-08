<?php
/**
 * BlogSphere CMS - Admin Manage Blogs Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();

// Handle Delete Post Request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    $del_stmt = $db->prepare("DELETE FROM posts WHERE id = :id");
    $del_stmt->execute([':id' => $delete_id]);
    $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Blog post deleted successfully!'];
    redirect(BASE_URL . 'admin/blogs.php');
}

// Handle Status Toggle (Publish/Draft)
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $post_id = (int)$_GET['id'];
    $curr_stmt = $db->prepare("SELECT status FROM posts WHERE id = :id LIMIT 1");
    $curr_stmt->execute([':id' => $post_id]);
    $curr_status = $curr_stmt->fetchColumn();

    $new_status = $curr_status === 'published' ? 'draft' : 'published';
    $db->prepare("UPDATE posts SET status = :status WHERE id = :id")->execute([':status' => $new_status, ':id' => $post_id]);
    $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Post status updated to ' . $new_status . '!'];
    redirect(BASE_URL . 'admin/blogs.php');
}

// Search and Filter logic
$search = sanitize($_GET['q'] ?? '');
$cat_filter = (int)($_GET['category_id'] ?? 0);

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(p.title LIKE :q1 OR p.short_description LIKE :q2)";
    $params[':q1'] = "%$search%";
    $params[':q2'] = "%$search%";
}

if ($cat_filter > 0) {
    $where[] = "p.category_id = :cat_id";
    $params[':cat_id'] = $cat_filter;
}

$where_clause = implode(' AND ', $where);

// Fetch All Posts
$sql = "
    SELECT p.*, c.name as category_name, u.full_name as author_name 
    FROM posts p 
    JOIN categories c ON p.category_id = c.id 
    JOIN users u ON p.user_id = u.id 
    WHERE $where_clause 
    ORDER BY p.created_at DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$blogs = $stmt->fetchAll();

// Categories List for Filter
$categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$admin_page_title = "Manage Blogs | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h3 class="fw-extrabold mb-1">Manage Blog Posts</h3>
                <p class="text-muted small mb-0">Create, edit, search, and manage all website articles.</p>
            </div>
            <a href="<?= BASE_URL ?>admin/blog-add.php" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                <i class="fas fa-plus-circle me-2"></i>Add New Blog
            </a>
        </div>

        <!-- Filter Card -->
        <div class="card border-0 bg-white rounded-4 shadow-sm p-3 mb-4">
            <form action="<?= BASE_URL ?>admin/blogs.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="fas fa-search"></i></span>
                        <input type="text" name="q" class="form-control border-0 bg-light" placeholder="Search by title..." value="<?= sanitize($search) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="category_id" class="form-select border-0 bg-light" onchange="this.form.submit()">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $cat_filter === (int)$cat['id'] ? 'selected' : '' ?>>
                                <?= sanitize($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 text-end">
                    <button type="submit" class="btn btn-secondary rounded-pill px-4 btn-sm w-100">Apply Filters</button>
                </div>
            </form>
        </div>

        <!-- Blogs Data Table -->
        <div class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted text-uppercase">
                            <th>Image &amp; Title</th>
                            <th>Category</th>
                            <th>Author</th>
                            <th>Status</th>
                            <th>Views</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($blogs)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No blog posts found matching your criteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($blogs as $b): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= BASE_URL ?>assets/images/<?= sanitize($b['featured_image']) ?>" class="rounded-3 object-fit-cover flex-shrink-0" width="54" height="54" onerror="this.src='<?= BASE_URL ?>assets/images/default-post.jpg'">
                                            <div>
                                                <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($b['slug']) ?>" target="_blank" class="fw-bold text-dark text-decoration-none hover-primary text-truncate d-block" style="max-width: 240px;">
                                                    <?= sanitize($b['title']) ?>
                                                </a>
                                                <?php if ($b['is_featured']): ?>
                                                    <span class="badge bg-warning text-dark me-1" style="font-size: 0.65rem;">Featured</span>
                                                <?php endif; ?>
                                                <?php if ($b['is_editors_pick']): ?>
                                                    <span class="badge bg-danger me-1" style="font-size: 0.65rem;">Editor Pick</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= sanitize($b['category_name']) ?></span></td>
                                    <td class="small fw-semibold text-muted"><?= sanitize($b['author_name']) ?></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>admin/blogs.php?action=toggle_status&id=<?= $b['id'] ?>" class="badge bg-<?= $b['status'] === 'published' ? 'success' : 'secondary' ?> rounded-pill text-decoration-none text-capitalize" title="Click to toggle status">
                                            <?= sanitize($b['status']) ?>
                                        </a>
                                    </td>
                                    <td class="fw-semibold small text-muted"><i class="far fa-eye me-1"></i><?= number_format($b['views']) ?></td>
                                    <td class="small text-muted"><?= date('M j, Y', strtotime($b['created_at'])) ?></td>
                                    <td class="text-end">
                                        <a href="<?= BASE_URL ?>admin/blog-edit.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle me-1" title="Edit Article"><i class="fas fa-edit"></i></a>
                                        <a href="<?= BASE_URL ?>admin/blogs.php?action=delete&id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle btn-confirm-delete" title="Delete Article"><i class="fas fa-trash-alt"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
