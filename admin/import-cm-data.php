<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Import Live CM Website Data';
$sqlFile = dirname(__DIR__) . '/import_cm_data.sql';
$done = false;
$errors = [];
$executed = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail();
    }

    if (!is_file($sqlFile)) {
        $errors[] = 'import_cm_data.sql file not found.';
    } else {
        $sql = file_get_contents($sqlFile);
        $conn->set_charset('utf8mb4');
        if ($conn->multi_query($sql)) {
            do {
                if ($res = $conn->store_result()) {
                    $res->free();
                }
                if ($conn->errno) {
                    $errors[] = $conn->error;
                } else {
                    $executed++;
                }
            } while ($conn->more_results() && $conn->next_result());
        } else {
            $errors[] = $conn->error;
        }
        $done = empty($errors);
    }
}

include 'includes/admin-header.php';
?>
<div class="admin-form-card" style="max-width:720px;">
    <h4 class="fw-bold mb-3"><i class="fas fa-database me-2 text-primary"></i>Import Data from cm.nw.gov.lk/chiefmin_nwp/</h4>
    <p class="text-muted">
        This will populate <strong>Settings</strong>, <strong>About &amp; Vision Pages</strong>, <strong>Departments Custom Page</strong>,
        <strong>Leadership</strong>, <strong>Ministry Officials</strong>, <strong>Sliders</strong>, <strong>News &amp; PDFs</strong>,
        <strong>Downloads</strong>, <strong>Gallery</strong>, and <strong>Quick Links</strong> using the content downloaded from
        <code>https://www.cm.nw.gov.lk/chiefmin_nwp/</code>.
    </p>

    <?php if ($done): ?>
        <div class="alert alert-success">
            <strong>✅ Import Complete!</strong> Executed <?= $executed ?> SQL statements successfully.
        </div>
        <div class="d-flex gap-2">
            <a href="../index.php" target="_blank" class="btn btn-primary"><i class="fas fa-globe me-1"></i>View Public Website</a>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    <?php elseif (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong>⚠️ Import encountered errors:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!$done): ?>
        <form method="POST">
            <?php csrf_field(); ?>
            <button type="submit" class="btn btn-success btn-lg">
                <i class="fas fa-file-import me-2"></i>Run One-Click Import
            </button>
        </form>
    <?php endif; ?>
</div>
<?php include 'includes/admin-footer.php'; ?>
