<?php
/**
 * BlogSphere CMS - Admin Manage Comments Page
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_admin();

$db = Database::getInstance();

// Handle Comment Status Change Actions (approve, reject, spam, delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $comment_id = (int)$_GET['id'];
    $act = $_GET['action'];

    if ($act === 'approve') {
        $db->prepare("UPDATE comments SET status = 'approved' WHERE id = :id")->execute([':id' => $comment_id]);
        $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Comment approved!'];
    } elseif ($act === 'reject') {
        $db->prepare("UPDATE comments SET status = 'rejected' WHERE id = :id")->execute([':id' => $comment_id]);
        $_SESSION['flash_message'] = ['type' => 'warning', 'text' => 'Comment rejected!'];
    } elseif ($act === 'spam') {
        $db->prepare("UPDATE comments SET status = 'spam' WHERE id = :id")->execute([':id' => $comment_id]);
        $_SESSION['flash_message'] = ['type' => 'danger', 'text' => 'Comment marked as spam!'];
    } elseif ($act === 'delete') {
        $db->prepare("DELETE FROM comments WHERE id = :id")->execute([':id' => $comment_id]);
        $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Comment deleted permanently!'];
    }
    redirect(BASE_URL . 'admin/comments.php');
}

// Handle Admin Reply Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_admin_reply'])) {
    $token = $_POST['csrf_token'] ?? '';
    $parent_id = (int)($_POST['parent_id'] ?? 0);
    $post_id = (int)($_POST['post_id'] ?? 0);
    $reply_text = sanitize($_POST['reply_text'] ?? '');
    $admin_data = get_current_user_data();

    if (!verify_csrf($token)) {
        $_SESSION['flash_message'] = ['type' => 'danger', 'text' => 'Security token invalid or expired. Please try again.'];
    } elseif ($parent_id <= 0 || $post_id <= 0 || empty($reply_text)) {
        $_SESSION['flash_message'] = ['type' => 'warning', 'text' => 'Reply message cannot be empty.'];
    } else {
        $stmt = $db->prepare("
            INSERT INTO comments (post_id, user_id, parent_id, name, email, comment, status) 
            VALUES (:post_id, :user_id, :parent_id, :name, :email, :comment, 'approved')
        ");
        $stmt->execute([
            ':post_id' => $post_id,
            ':user_id' => $admin_data['id'],
            ':parent_id' => $parent_id,
            ':name' => $admin_data['full_name'],
            ':email' => $admin_data['email'],
            ':comment' => $reply_text
        ]);

        $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Admin reply posted successfully!'];

        // Send Email Notification to Subscribers and Parent Commenter
        $post_stmt = $db->prepare("SELECT title, slug FROM posts WHERE id = :id LIMIT 1");
        $post_stmt->execute([':id' => $post_id]);
        $post_info = $post_stmt->fetch();

        if ($post_info) {
            $article_url = BASE_URL . 'blog.php?slug=' . $post_info['slug'];
            $sub_body = "
                <h2>💬 Admin Replied on Article</h2>
                <p><strong>" . htmlspecialchars($admin_data['full_name']) . " (Admin)</strong> left a reply on <strong>" . htmlspecialchars($post_info['title']) . "</strong>:</p>
                <blockquote style='border-left: 4px solid #6366f1; padding-left: 12px; color: #475569; margin: 15px 0;'>\"" . htmlspecialchars($reply_text) . "\"</blockquote>
                <p><a href='{$article_url}#comments' class='btn'>View Response</a></p>
            ";
            notify_newsletter_subscribers("Admin Reply on: " . $post_info['title'] . " - BlogSphere", $sub_body);

            if ($parent_id > 0) {
                $parent_stmt = $db->prepare("SELECT email, name FROM comments WHERE id = :id LIMIT 1");
                $parent_stmt->execute([':id' => $parent_id]);
                $parent = $parent_stmt->fetch();
                if ($parent && !empty($parent['email'])) {
                    send_email($parent['email'], "Admin replied to your comment on: " . $post_info['title'], "
                        <h2>💬 Admin Replied to Your Comment!</h2>
                        <p>Hi <strong>" . htmlspecialchars($parent['name']) . "</strong>,</p>
                        <p><strong>" . htmlspecialchars($admin_data['full_name']) . " (Admin)</strong> replied to your comment on <strong>" . htmlspecialchars($post_info['title']) . "</strong>:</p>
                        <blockquote style='border-left: 4px solid #6366f1; padding-left: 12px; color: #475569; margin: 15px 0;'>\"" . htmlspecialchars($reply_text) . "\"</blockquote>
                        <p><a href='{$article_url}#comments' class='btn'>View &amp; Reply</a></p>
                    ");
                }
            }
        }
    }
    redirect(BASE_URL . 'admin/comments.php');
}

// Fetch Comments List
$filter_status = sanitize($_GET['status'] ?? 'all');
$where = "1=1";
if (in_array($filter_status, ['pending', 'approved', 'rejected', 'spam'])) {
    $where = "c.status = '$filter_status'";
}

$comments = $db->query("
    SELECT c.*, p.title as post_title, p.slug as post_slug 
    FROM comments c 
    JOIN posts p ON c.post_id = p.id 
    WHERE $where 
    ORDER BY c.created_at DESC
")->fetchAll();

$admin_page_title = "Manage Comments | BlogSphere CMS Admin";
require_once __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-content d-flex flex-column">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="p-4 flex-grow-1">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h3 class="fw-extrabold mb-1">Manage Comments</h3>
                <p class="text-muted small mb-0">Review user comments, approve, flag spam, or reply.</p>
            </div>
            <!-- Status Filter Pills -->
            <div class="btn-group rounded-pill p-1 bg-white shadow-sm" role="group">
                <a href="<?= BASE_URL ?>admin/comments.php" class="btn btn-sm rounded-pill <?= $filter_status === 'all' ? 'btn-primary' : 'btn-light' ?>">All</a>
                <a href="<?= BASE_URL ?>admin/comments.php?status=pending" class="btn btn-sm rounded-pill <?= $filter_status === 'pending' ? 'btn-warning' : 'btn-light' ?>">Pending</a>
                <a href="<?= BASE_URL ?>admin/comments.php?status=approved" class="btn btn-sm rounded-pill <?= $filter_status === 'approved' ? 'btn-success' : 'btn-light' ?>">Approved</a>
                <a href="<?= BASE_URL ?>admin/comments.php?status=spam" class="btn btn-sm rounded-pill <?= $filter_status === 'spam' ? 'btn-danger' : 'btn-light' ?>">Spam</a>
            </div>
        </div>

        <div class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted text-uppercase">
                            <th>Author</th>
                            <th>Comment</th>
                            <th>Blog Post</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($comments)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No comments found under this filter.</td></tr>
                        <?php else: ?>
                            <?php foreach ($comments as $c): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark small"><?= sanitize($c['name']) ?></div>
                                        <small class="text-muted font-monospace"><?= sanitize($c['email']) ?></small>
                                    </td>
                                    <td style="max-width: 300px;">
                                        <p class="small text-secondary mb-0"><?= sanitize($c['comment']) ?></p>
                                    </td>
                                    <td>
                                        <a href="<?= BASE_URL ?>blog.php?slug=<?= sanitize($c['post_slug']) ?>" target="_blank" class="small fw-semibold text-primary text-decoration-none text-truncate d-block" style="max-width: 180px;">
                                            <?= sanitize($c['post_title']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $c['status'] === 'approved' ? 'success' : ($c['status'] === 'pending' ? 'warning text-dark' : 'danger') ?> rounded-pill text-capitalize">
                                            <?= sanitize($c['status']) ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-circle me-1" data-bs-toggle="modal" data-bs-target="#replyModal<?= $c['id'] ?>" title="Reply"><i class="fas fa-reply"></i></button>
                                        <?php if ($c['status'] !== 'approved'): ?>
                                            <a href="<?= BASE_URL ?>admin/comments.php?action=approve&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-success rounded-circle me-1" title="Approve"><i class="fas fa-check"></i></a>
                                        <?php endif; ?>
                                        <?php if ($c['status'] !== 'rejected'): ?>
                                            <a href="<?= BASE_URL ?>admin/comments.php?action=reject&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-warning rounded-circle me-1" title="Reject"><i class="fas fa-ban"></i></a>
                                        <?php endif; ?>
                                        <a href="<?= BASE_URL ?>admin/comments.php?action=delete&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle btn-confirm-delete" title="Delete"><i class="fas fa-trash-alt"></i></a>

                                        <!-- Reply Modal -->
                                        <div class="modal fade text-start" id="replyModal<?= $c['id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4 border-0 shadow-lg">
                                                    <div class="modal-header border-0 pb-0">
                                                        <h5 class="modal-title fw-bold">Reply to <?= sanitize($c['name']) ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form action="<?= BASE_URL ?>admin/comments.php" method="POST">
                                                        <div class="modal-body py-3">
                                                            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                                                            <input type="hidden" name="parent_id" value="<?= $c['id'] ?>">
                                                            <input type="hidden" name="post_id" value="<?= $c['post_id'] ?>">
                                                            <div class="p-3 bg-light rounded-3 mb-3 small">
                                                                <strong>Original Comment:</strong>
                                                                <p class="mb-0 text-muted mt-1"><?= sanitize($c['comment']) ?></p>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Your Admin Reply *</label>
                                                                <textarea name="reply_text" rows="3" class="form-control rounded-3" placeholder="Type your reply here..." required></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-0 pt-0">
                                                            <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="submit_admin_reply" class="btn btn-primary rounded-pill px-4 fw-bold">Submit Reply</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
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
