<?php
/**
 * BlogSphere CMS - Admin Newsletter Subscribers Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();

// Handle Export CSV
if (isset($_GET['action']) && $_GET['action'] === 'export_csv') {
    $subs = $db->query("SELECT email, status, subscribed_at FROM newsletter ORDER BY subscribed_at DESC")->fetchAll();
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=blogsphere_subscribers_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Email Address', 'Subscription Status', 'Subscribed Date']);
    foreach ($subs as $row) {
        fputcsv($output, [$row['email'], $row['status'], $row['subscribed_at']]);
    }
    fclose($output);
    exit;
}

// Handle Delete Subscriber
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $sub_id = (int)$_GET['id'];
    $db->prepare("DELETE FROM newsletter WHERE id = :id")->execute([':id' => $sub_id]);
    $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Subscriber removed!'];
    redirect(BASE_URL . 'admin/subscribers.php');
}

$subscribers = $db->query("SELECT * FROM newsletter ORDER BY subscribed_at DESC")->fetchAll();

$admin_page_title = "Newsletter Subscribers | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-extrabold mb-1">Newsletter Subscribers</h3>
                <p class="text-muted small mb-0">View registered email subscribers and export contacts to CSV.</p>
            </div>
            <a href="<?= BASE_URL ?>admin/subscribers.php?action=export_csv" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">
                <i class="fas fa-file-csv me-2"></i>Export to CSV
            </a>
        </div>

        <div class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted text-uppercase">
                            <th>Subscriber Email</th>
                            <th>Status</th>
                            <th>Subscribed Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subscribers)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No newsletter subscribers yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($subscribers as $s): ?>
                                <tr>
                                    <td class="fw-semibold text-dark font-monospace"><?= sanitize($s['email']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $s['status'] === 'active' ? 'success' : 'secondary' ?> rounded-pill text-capitalize">
                                            <?= sanitize($s['status']) ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted"><?= date('M j, Y H:i', strtotime($s['subscribed_at'])) ?></td>
                                    <td class="text-end">
                                        <a href="<?= BASE_URL ?>admin/subscribers.php?action=delete&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle btn-confirm-delete" title="Delete"><i class="fas fa-trash-alt"></i></a>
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
