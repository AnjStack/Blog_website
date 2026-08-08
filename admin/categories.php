<?php
/**
 * BlogSphere CMS - Admin Manage Categories Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();
$error = '';
$success = '';

// Handle Delete Category
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $cat_id = (int)$_GET['id'];
    $db->prepare("DELETE FROM categories WHERE id = :id")->execute([':id' => $cat_id]);
    $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Category deleted successfully!'];
    redirect(BASE_URL . 'admin/categories.php');
}

// Handle Add / Edit Category Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $token = $_POST['csrf_token'] ?? '';
    $cat_id = (int)($_POST['category_id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $slug = slugify($_POST['slug'] ?? $name);
    $description = sanitize($_POST['description'] ?? '');

    if (!verify_csrf($token)) {
        $error = 'Security session expired. Refresh and retry.';
    } elseif (empty($name)) {
        $error = 'Category name is required.';
    } else {
        if ($cat_id > 0) {
            // Update
            $stmt = $db->prepare("UPDATE categories SET name = :name, slug = :slug, description = :description WHERE id = :id");
            $stmt->execute([':name' => $name, ':slug' => $slug, ':description' => $description, ':id' => $cat_id]);
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Category updated successfully!'];
        } else {
            // Insert
            $stmt = $db->prepare("INSERT INTO categories (name, slug, description) VALUES (:name, :slug, :description)");
            $stmt->execute([':name' => $name, ':slug' => $slug, ':description' => $description]);
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'New category created!'];
        }
        redirect(BASE_URL . 'admin/categories.php');
    }
}

// Check if editing specific category
$edit_cat = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $edit_stmt = $db->prepare("SELECT * FROM categories WHERE id = :id LIMIT 1");
    $edit_stmt->execute([':id' => (int)$_GET['id']]);
    $edit_cat = $edit_stmt->fetch();
}

// Fetch All Categories
$categories = $db->query("
    SELECT c.*, COUNT(p.id) as post_count 
    FROM categories c 
    LEFT JOIN posts p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY c.name ASC
")->fetchAll();

$admin_page_title = "Manage Categories | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-extrabold mb-1">Manage Categories</h3>
                <p class="text-muted small mb-0">Organize articles into structured tech &amp; engineering topics.</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 mb-4"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Form: Create/Edit Category -->
            <div class="col-lg-4">
                <div class="card border-0 bg-white rounded-4 shadow-sm p-4">
                    <h5 class="fw-bold mb-3"><?= $edit_cat ? 'Edit Category' : 'Add New Category' ?></h5>
                    <form action="<?= BASE_URL ?>admin/categories.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                        <input type="hidden" name="category_id" value="<?= $edit_cat['id'] ?? 0 ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Category Name *</label>
                            <input type="text" name="name" id="input-title" class="form-control rounded-3" required value="<?= sanitize($edit_cat['name'] ?? '') ?>" placeholder="e.g. Artificial Intelligence">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">URL Slug</label>
                            <input type="text" name="slug" id="input-slug" class="form-control rounded-3 bg-light" value="<?= sanitize($edit_cat['slug'] ?? '') ?>" placeholder="artificial-intelligence">
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Description</label>
                            <textarea name="description" rows="3" class="form-control rounded-3" placeholder="Brief category description..."><?= sanitize($edit_cat['description'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" name="save_category" class="btn btn-primary rounded-pill w-100 fw-bold py-2">
                            <?= $edit_cat ? 'Update Category' : 'Create Category' ?>
                        </button>
                        <?php if ($edit_cat): ?>
                            <a href="<?= BASE_URL ?>admin/categories.php" class="btn btn-light rounded-pill w-100 fw-semibold mt-2">Cancel Edit</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Right Data Table: List Categories -->
            <div class="col-lg-8">
                <div class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-muted text-uppercase">
                                    <th>Category Name</th>
                                    <th>Slug</th>
                                    <th>Articles</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= sanitize($cat['name']) ?></div>
                                            <small class="text-muted"><?= sanitize(truncate_text($cat['description'] ?? '', 45)) ?></small>
                                        </td>
                                        <td><code class="small text-primary"><?= sanitize($cat['slug']) ?></code></td>
                                        <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= $cat['post_count'] ?></span></td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>admin/categories.php?action=edit&id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle me-1" title="Edit"><i class="fas fa-edit"></i></a>
                                            <a href="<?= BASE_URL ?>admin/categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle btn-confirm-delete" title="Delete"><i class="fas fa-trash-alt"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
