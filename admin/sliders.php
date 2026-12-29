<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Slider Manager';
$msg = '';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $conn->real_escape_string($_POST['title'] ?? '');
    $subtitle = $conn->real_escape_string($_POST['subtitle'] ?? '');
    $link = $conn->real_escape_string($_POST['link'] ?? '');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $status = (int)($_POST['status'] ?? 1);

    // Handle image upload via PHP GD
    $image = $conn->real_escape_string(basename((string)($_POST['existing_image'] ?? '')));
    if (!empty($_FILES['image']['name'])) {
        $up = safe_image_upload($_FILES['image'], '../uploads/slider', 'slider_', 8 * 1024 * 1024);
        if ($up['path']) {
            $image = 'uploads/slider/' . $up['path'];
        }
    }

    if (isset($_POST['save_slider'])) {
        if ($id > 0) {
            $conn->query("UPDATE sliders SET title='$title', subtitle='$subtitle', image='$image', link='$link', sort_order=$sort_order, status=$status WHERE id=$id");
            $msg = 'success:Slider updated successfully!';
        } else {
            $conn->query("INSERT INTO sliders (title, subtitle, image, link, sort_order, status) VALUES ('$title','$subtitle','$image','$link',$sort_order,$status)");
            $msg = 'success:Slider added successfully!';
        }
        $action = 'list';
    }
}

// Handle delete
if ($action === 'delete' && $id > 0) {
    $conn->query("DELETE FROM sliders WHERE id=$id");
    $msg = 'success:Slider deleted.';
    $action = 'list';
}

// Handle toggle status
if ($action === 'toggle' && $id > 0) {
    $conn->query("UPDATE sliders SET status = 1 - status WHERE id=$id");
    $action = 'list';
}

// Get slider for edit
$editSlider = null;
if ($action === 'edit' && $id > 0) {
    $r = $conn->query("SELECT * FROM sliders WHERE id=$id");
    if ($r) $editSlider = $r->fetch_assoc();
}

$sliders = $conn->query("SELECT * FROM sliders ORDER BY sort_order ASC");

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<?php [$type, $text] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
    <?= htmlspecialchars($text) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Form -->
<div class="admin-form-card">
    <h5 class="fw-bold mb-4">
        <i class="fas fa-<?= $action === 'add' ? 'plus' : 'edit' ?> me-2"></i>
        <?= $action === 'add' ? 'Add New Slider' : 'Edit Slider' ?>
    </h5>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editSlider['image'] ?? '') ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Title</label>
                <input type="text" class="form-control" name="title"
                       value="<?= htmlspecialchars($editSlider['title'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Subtitle</label>
                <input type="text" class="form-control" name="subtitle"
                       value="<?= htmlspecialchars($editSlider['subtitle'] ?? '') ?>">
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Slider Image</label>
                <input type="file" class="form-control" name="image" accept="image/*" id="imgInput">
                <div class="form-text">
                    <strong>Recommended: 1920 × 720 px</strong> (minimum 1400 × 520 px) ·
                    JPG / PNG / WEBP · keep it under 500 KB for fast loading ·
                    the slider is full-width with 520 px height and images are centre-cropped,
                    so keep important content in the middle.
                </div>
                <div class="form-text">
                    <i class="fas fa-info-circle me-1"></i>Accepted formats: JPG, JPEG, PNG, WEBP, GIF.
                </div>
                <?php if (!empty($editSlider['image'])): ?>
                <div class="mt-2">
                    <img src="../<?= htmlspecialchars($editSlider['image']) ?>" height="80" class="rounded"
                         onerror="this.src='https://via.placeholder.com/200x80/0a3d6b/fff?text=Slider'">
                </div>
                <?php endif; ?>
                <div id="imgPreview" class="mt-2"></div>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Button Link</label>
                <input type="url" class="form-control" name="link"
                       value="<?= htmlspecialchars($editSlider['link'] ?? '') ?>" placeholder="https://">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Sort Order</label>
                <input type="number" class="form-control" name="sort_order"
                       value="<?= htmlspecialchars($editSlider['sort_order'] ?? 0) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select class="form-select" name="status">
                    <option value="1" <?= ($editSlider['status'] ?? 1) == 1 ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= ($editSlider['status'] ?? 1) == 0 ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" name="save_slider" class="btn btn-primary me-2">
                    <i class="fas fa-save me-1"></i>Save Slider
                </button>
                <a href="sliders.php" class="btn btn-secondary">
                    <i class="fas fa-times me-1"></i>Cancel
                </a>
            </div>
        </div>
    </form>
</div>
<?php else: ?>
<!-- List -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div></div>
    <a href="sliders.php?action=add" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i>Add New Slider
    </a>
</div>
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($sliders && $sliders->num_rows > 0): ?>
                <?php while ($s = $sliders->fetch_assoc()): ?>
                <tr>
                    <td><?= $s['sort_order'] ?></td>
                    <td>
                        <img src="../<?= htmlspecialchars($s['image']) ?>" height="50" class="rounded"
                             onerror="this.src='https://via.placeholder.com/100x50/0a3d6b/fff?text=Slide'">
                    </td>
                    <td><?= htmlspecialchars($s['title']) ?></td>
                    <td>
                        <a href="sliders.php?action=toggle&id=<?= $s['id'] ?>"
                           class="badge badge-status-<?= $s['status'] ?> text-decoration-none">
                            <?= $s['status'] ? 'Active' : 'Inactive' ?>
                        </a>
                    </td>
                    <td>
                        <a href="sliders.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="sliders.php?action=delete&id=<?= $s['id'] ?>"
                           class="btn btn-sm btn-outline-danger"
                           onclick="return confirm('Delete this slider?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">No sliders added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
// Image preview
document.getElementById('imgInput')?.addEventListener('change', function() {
    const preview = document.getElementById('imgPreview');
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.innerHTML = `<img src="${e.target.result}" height="80" class="rounded">`;
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php include 'includes/admin-footer.php'; ?>
