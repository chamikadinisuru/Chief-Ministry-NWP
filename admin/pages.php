<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Page Content';
$msg = '';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_page'])) {
    $title = $conn->real_escape_string($_POST['title'] ?? '');
    $title_si = $conn->real_escape_string($_POST['title_si'] ?? '');
    $content = $conn->real_escape_string($_POST['content'] ?? '');
    $content_si = $conn->real_escape_string($_POST['content_si'] ?? '');
    $status = (int)($_POST['status'] ?? 1);

    if ($id > 0) {
        $conn->query("UPDATE pages SET title='$title',title_si='$title_si',content='$content',content_si='$content_si',status=$status WHERE id=$id");
        $msg = 'success:Page updated successfully!';
    }
    $action = 'list';
}

$editItem = null;
if ($action === 'edit' && $id > 0) {
    $r = $conn->query("SELECT * FROM pages WHERE id=$id");
    if ($r) $editItem = $r->fetch_assoc();
}

$list = $conn->query("SELECT * FROM pages ORDER BY id ASC");

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<?php [$type, $text] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
    <?= htmlspecialchars($text) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'edit' && $editItem): ?>
<div class="admin-form-card">
    <h5 class="fw-bold mb-4">
        <i class="fas fa-edit me-2"></i>Edit: <?= htmlspecialchars($editItem['title']) ?>
    </h5>
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Page Title (English)</label>
                <input type="text" class="form-control" name="title"
                       value="<?= htmlspecialchars($editItem['title']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Page Title (Sinhala)</label>
                <input type="text" class="form-control" name="title_si"
                       value="<?= htmlspecialchars($editItem['title_si']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Content (English)</label>
                <textarea class="form-control" name="content" id="contentEn" rows="10"><?= htmlspecialchars($editItem['content']) ?></textarea>
                <small class="text-muted">Rich text editor — Bold, Images, Tables, Links supported.</small>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Content (Sinhala)</label>
                <textarea class="form-control" name="content_si" id="contentSi" rows="10"><?= htmlspecialchars($editItem['content_si']) ?></textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select class="form-select" name="status">
                    <option value="1" <?= $editItem['status'] == 1 ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= $editItem['status'] == 0 ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" name="save_page" class="btn btn-primary me-2">
                    <i class="fas fa-save me-1"></i>Save Page
                </button>
                <a href="pages.php" class="btn btn-secondary">Cancel</a>
            </div>
        </div>
    </form>
</div>
<?php else: ?>
<div class="admin-form-card">
    <p class="text-muted mb-4">Edit the content of website pages from here.</p>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-dark">
                <tr><th>#</th><th>Page</th><th>Key</th><th>Status</th><th>Last Updated</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($list && $list->num_rows > 0): ?>
                <?php $i=1; while ($row = $list->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><code><?= htmlspecialchars($row['page_key']) ?></code></td>
                    <td><span class="badge badge-status-<?= $row['status'] ?>"><?= $row['status'] ? 'Active' : 'Inactive' ?></span></td>
                    <td><?= date('M j, Y', strtotime($row['updated_at'])) ?></td>
                    <td>
                        <a href="pages.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit me-1"></i>Edit
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if ($action === 'edit' && $editItem): ?>
<?php include 'includes/tinymce.php'; ?>
<script>
initEditor('#contentEn');
initEditorSi('#contentSi');
</script>
<?php endif; ?>

<?php include 'includes/admin-footer.php'; ?>
