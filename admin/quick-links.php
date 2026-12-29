<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Quick Links';
$msg = '';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title      = $conn->real_escape_string($_POST['title'] ?? '');
    $title_si   = $conn->real_escape_string($_POST['title_si'] ?? '');
    $url        = $conn->real_escape_string($_POST['url'] ?? '');
    $icon_class = $conn->real_escape_string($_POST['icon_class'] ?? 'fas fa-link');
    $btn_color  = $conn->real_escape_string($_POST['btn_color'] ?? '#1a6bb5');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $status     = (int)($_POST['status'] ?? 1);

    if (isset($_POST['save_link'])) {
        if ($id > 0) {
            $conn->query("UPDATE quick_links SET title='$title', title_si='$title_si', url='$url', icon_class='$icon_class', btn_color='$btn_color', sort_order=$sort_order, status=$status WHERE id=$id");
            $msg = 'success:Link updated!';
        } else {
            $conn->query("INSERT INTO quick_links (title, title_si, url, icon_class, btn_color, sort_order, status) VALUES ('$title','$title_si','$url','$icon_class','$btn_color',$sort_order,$status)");
            $msg = 'success:Link added!';
        }
        $action = 'list';
    }
}

if ($action === 'delete' && $id > 0) {
    $conn->query("DELETE FROM quick_links WHERE id=$id");
    $msg = 'success:Link deleted.';
    $action = 'list';
}

if ($action === 'toggle' && $id > 0) {
    $conn->query("UPDATE quick_links SET status = 1 - status WHERE id=$id");
    $action = 'list';
}

$editItem = null;
if ($action === 'edit' && $id > 0) {
    $r = $conn->query("SELECT * FROM quick_links WHERE id=$id");
    if ($r) $editItem = $r->fetch_assoc();
}

$list = $conn->query("SELECT * FROM quick_links ORDER BY sort_order ASC");

// Preset icons for easy picking
$presetIcons = [
    'fas fa-building'        => 'Building',
    'fas fa-landmark'        => 'Landmark',
    'fas fa-university'      => 'University',
    'fas fa-coins'           => 'Finance',
    'fas fa-graduation-cap'  => 'Education',
    'fas fa-heartbeat'       => 'Health',
    'fas fa-leaf'            => 'Environment',
    'fas fa-road'            => 'Roads',
    'fas fa-tractor'         => 'Agriculture',
    'fas fa-gavel'           => 'Legal',
    'fas fa-shield-alt'      => 'Security',
    'fas fa-globe'           => 'Website',
    'fas fa-file-alt'        => 'Documents',
    'fas fa-phone'           => 'Contact',
    'fas fa-map-marker-alt'  => 'Location',
    'fas fa-external-link-alt' => 'External Link',
    'fas fa-link'            => 'Generic Link',
];

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<?php [$type, $text] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
    <?= htmlspecialchars($text) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="admin-form-card">
    <h5 class="fw-bold mb-4"><?= $action === 'add' ? 'Add Quick Link' : 'Edit Quick Link' ?></h5>
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Link Title (English)</label>
                <input type="text" class="form-control" name="title" required
                       value="<?= htmlspecialchars($editItem['title'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Link Title (සිංහල)</label>
                <input type="text" class="form-control" name="title_si" lang="si"
                       value="<?= htmlspecialchars($editItem['title_si'] ?? '') ?>"
                       placeholder="Optional Sinhala title">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">URL</label>
                <input type="url" class="form-control" name="url" required
                       value="<?= htmlspecialchars($editItem['url'] ?? '') ?>" placeholder="https://">
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold">Icon</label>
                <select class="form-select" name="icon_class" id="iconSelect">
                    <?php foreach ($presetIcons as $cls => $label): ?>
                    <option value="<?= $cls ?>" <?= ($editItem['icon_class'] ?? '') === $cls ? 'selected' : '' ?>>
                        <?= $label ?> (<?= $cls ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="mt-2">
                    <span id="iconPreview" style="font-size:1.5rem;color:#0a3d6b;">
                        <i class="<?= htmlspecialchars($editItem['icon_class'] ?? 'fas fa-link') ?>"></i>
                    </span>
                    <small class="text-muted ms-2">Preview</small>
                </div>
                <small class="text-muted">Or type custom FontAwesome class in field below</small>
                <input type="text" class="form-control mt-1" id="iconCustom"
                       placeholder="e.g. fas fa-star"
                       value="<?= htmlspecialchars($editItem['icon_class'] ?? 'fas fa-link') ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Button Color</label>
                <div class="d-flex align-items-center gap-2">
                    <input type="color" class="form-control form-control-color" name="btn_color" id="colorPicker"
                           value="<?= htmlspecialchars($editItem['btn_color'] ?? '#1a6bb5') ?>" style="height:42px;width:60px;">
                    <input type="text" class="form-control" id="colorText"
                           value="<?= htmlspecialchars($editItem['btn_color'] ?? '#1a6bb5') ?>" maxlength="7">
                </div>
                <div class="mt-2">
                    <div id="btnPreview" class="d-flex align-items-center gap-2 p-2 rounded"
                         style="background:<?= htmlspecialchars($editItem['btn_color'] ?? '#1a6bb5') ?>;color:white;font-size:13px;width:fit-content;">
                        <i class="<?= htmlspecialchars($editItem['icon_class'] ?? 'fas fa-link') ?>"></i>
                        Preview Button
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Sort Order</label>
                <input type="number" class="form-control" name="sort_order"
                       value="<?= htmlspecialchars($editItem['sort_order'] ?? 0) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select class="form-select" name="status">
                    <option value="1" <?= ($editItem['status'] ?? 1) == 1 ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= ($editItem['status'] ?? 1) == 0 ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div class="col-12">
                <button type="submit" name="save_link" class="btn btn-primary me-2">
                    <i class="fas fa-save me-1"></i>Save
                </button>
                <a href="quick-links.php" class="btn btn-secondary">Cancel</a>
            </div>
        </div>
    </form>
</div>

<script>
// Sync icon select → custom field + preview
const iconSelect = document.getElementById('iconSelect');
const iconCustom = document.getElementById('iconCustom');
const iconPreview = document.getElementById('iconPreview');
const colorPicker = document.getElementById('colorPicker');
const colorText = document.getElementById('colorText');
const btnPreview = document.getElementById('btnPreview');

function updateIconPreview(cls) {
    iconPreview.innerHTML = `<i class="${cls}"></i>`;
    btnPreview.querySelector('i').className = cls;
}

iconSelect.addEventListener('change', function() {
    iconCustom.value = this.value;
    updateIconPreview(this.value);
});

iconCustom.addEventListener('input', function() {
    // Sync the hidden input that gets submitted
    document.querySelector('[name="icon_class"]') || (iconSelect.name = 'icon_class');
    updateIconPreview(this.value);
    // update select to match if possible
    for (let opt of iconSelect.options) {
        if (opt.value === this.value) { iconSelect.value = this.value; break; }
    }
});

// Override form submission to use custom field value
iconCustom.form?.addEventListener('submit', function() {
    iconSelect.value = iconCustom.value;
    iconSelect.name = 'icon_class';
    iconCustom.name = '';
});

// Color sync
colorPicker.addEventListener('input', function() {
    colorText.value = this.value;
    btnPreview.style.background = this.value;
});
colorText.addEventListener('input', function() {
    if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
        colorPicker.value = this.value;
        btnPreview.style.background = this.value;
    }
});
</script>

<?php else: ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Manage sidebar quick links with icons and colors.</p>
    <a href="quick-links.php?action=add" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i>Add Link
    </a>
</div>
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr><th>Order</th><th>Icon</th><th>Title</th><th>Color</th><th>URL</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($list && $list->num_rows > 0): ?>
                <?php while ($row = $list->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['sort_order'] ?></td>
                    <td>
                        <div style="width:34px;height:34px;border-radius:7px;background:<?= htmlspecialchars($row['btn_color'] ?? '#1a6bb5') ?>;display:flex;align-items:center;justify-content:center;color:white;">
                            <i class="<?= htmlspecialchars($row['icon_class'] ?? 'fas fa-link') ?>"></i>
                        </div>
                    </td>
                    <td class="fw-semibold">
                        <?= htmlspecialchars($row['title']) ?>
                        <?php if (!empty($row['title_si'])): ?>
                        <div class="small text-muted" style="font-family:'Noto Sans Sinhala',sans-serif;"><?= htmlspecialchars($row['title_si']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <div style="width:20px;height:20px;border-radius:4px;background:<?= htmlspecialchars($row['btn_color'] ?? '#1a6bb5') ?>;border:1px solid #ddd;"></div>
                            <small><?= htmlspecialchars($row['btn_color'] ?? '') ?></small>
                        </div>
                    </td>
                    <td><a href="<?= htmlspecialchars($row['url']) ?>" target="_blank" class="text-primary" style="font-size:12px;"><?= htmlspecialchars(substr($row['url'],0,35)) ?>...</a></td>
                    <td>
                        <a href="quick-links.php?action=toggle&id=<?= $row['id'] ?>"
                           class="badge badge-status-<?= $row['status'] ?> text-decoration-none">
                            <?= $row['status'] ? 'Active' : 'Inactive' ?>
                        </a>
                    </td>
                    <td>
                        <a href="quick-links.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="quick-links.php?action=delete&id=<?= $row['id'] ?>"
                           class="btn btn-sm btn-outline-danger"
                           onclick="return confirm('Delete?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">No links added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/admin-footer.php'; ?>
