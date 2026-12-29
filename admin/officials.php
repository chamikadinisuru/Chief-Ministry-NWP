<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';
require_once 'includes/upload.php';

$pageTitle = 'Ministry Officials';
$msg = '';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$uploadDir = __DIR__ . '/../uploads/officials/';

function of_input(string $key, int $max = 255): string {
    $v = trim((string)($_POST[$key] ?? ''));
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}
function of_e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail();
    }
    $formAction = $_POST['form_action'] ?? 'save';

    // ── Delete / toggle (POST + CSRF, never GET) ──
    if ($formAction === 'delete' || $formAction === 'toggle') {
        $targetId = (int)($_POST['id'] ?? 0);
        if ($targetId > 0) {
            if ($formAction === 'delete') {
                $st = $conn->prepare('SELECT image FROM ministry_officials WHERE id=? LIMIT 1');
                $st->bind_param('i', $targetId);
                $st->execute();
                $r = $st->get_result();
                if ($r && $row = $r->fetch_assoc()) {
                    $old = basename((string)($row['image'] ?? ''));
                    if ($old !== '' && is_file($uploadDir . $old)) {
                        @unlink($uploadDir . $old);
                    }
                }
                $st->close();

                $st = $conn->prepare('DELETE FROM ministry_officials WHERE id=?');
                $st->bind_param('i', $targetId);
                $st->execute();
                $st->close();
                $msg = 'success:Official deleted.';
            } else {
                $st = $conn->prepare('UPDATE ministry_officials SET status = 1 - status WHERE id=?');
                $st->bind_param('i', $targetId);
                $st->execute();
                $st->close();
            }
        }
        $action = 'list';

    // ── Add / edit ──
    } elseif (isset($_POST['save_official'])) {
        $name        = of_input('name', 200);
        $nameSi      = of_input('name_si', 300);
        $designation = of_input('designation', 250);
        $designationSi = of_input('designation_si', 300);
        $office      = of_input('office_phone', 60);
        $mobile      = of_input('mobile', 60);
        $fax         = of_input('fax', 60);
        $email       = of_input('email', 150);
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $status      = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;
        $existing    = basename((string)($_POST['existing_image'] ?? ''));

        $formData = [
            'id' => $id, 'name' => $name, 'name_si' => $nameSi,
            'designation' => $designation, 'designation_si' => $designationSi,
            'office_phone' => $office, 'mobile' => $mobile, 'fax' => $fax,
            'email' => $email, 'sort_order' => $sortOrder, 'status' => $status,
            'image' => ($existing !== '' && is_file($uploadDir . $existing)) ? $existing : '',
        ];

        $error = '';
        if ($name === '' || $designation === '') {
            $error = 'Name and designation are required.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        }
        foreach (['office_phone' => $office, 'mobile' => $mobile, 'fax' => $fax] as $label => $value) {
            if ($value !== '' && !preg_match('/^[0-9+\-()\s]{4,40}$/u', $value)) {
                $error = 'Invalid characters in the ' . str_replace('_', ' ', $label) . ' field.';
                break;
            }
        }

        if ($error !== '') {
            $msg = 'danger:' . $error;
            $action = $id > 0 ? 'edit' : 'add';
        } else {
            $upload = safe_image_upload($_FILES['image'] ?? null, $uploadDir, 'official_');
            if ($upload['error'] !== null) {
                $msg = 'danger:' . $upload['error'];
                $action = $id > 0 ? 'edit' : 'add';
            } else {
                $image = $upload['path'] ?: $formData['image'];
                if ($id > 0) {
                    $st = $conn->prepare('UPDATE ministry_officials SET name=?, name_si=?, designation=?, designation_si=?, image=?, office_phone=?, mobile=?, fax=?, email=?, sort_order=?, status=? WHERE id=?');
                    $st->bind_param('sssssssssiii', $name, $nameSi, $designation, $designationSi, $image, $office, $mobile, $fax, $email, $sortOrder, $status, $id);
                    $st->execute();
                    $st->close();
                    $msg = 'success:Official updated.';
                } else {
                    $st = $conn->prepare('INSERT INTO ministry_officials (name, name_si, designation, designation_si, image, office_phone, mobile, fax, email, sort_order, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
                    $st->bind_param('sssssssssii', $name, $nameSi, $designation, $designationSi, $image, $office, $mobile, $fax, $email, $sortOrder, $status);
                    $st->execute();
                    $st->close();
                    $msg = 'success:Official added.';
                }
                $action = 'list';
            }
        }
    }
}

$editItem = null;
if (($action === 'edit') && $id > 0) {
    $st = $conn->prepare('SELECT * FROM ministry_officials WHERE id=? LIMIT 1');
    $st->bind_param('i', $id);
    $st->execute();
    $r = $st->get_result();
    if ($r) $editItem = $r->fetch_assoc();
    $st->close();
}
$formData = $formData ?? ($editItem ?? []);

$list = [];
$res = $conn->query('SELECT * FROM ministry_officials ORDER BY sort_order ASC, id ASC');
if ($res) {
    while ($row = $res->fetch_assoc()) $list[] = $row;
}

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<?php [$type, $text] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
    <?= of_e($text) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="admin-form-card">
    <h5 class="fw-bold mb-4">
        <i class="fas fa-<?= $action === 'add' ? 'plus' : 'edit' ?> me-2"></i>
        <?= $action === 'add' ? 'Add Ministry Official' : 'Edit Ministry Official' ?>
    </h5>
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="existing_image" value="<?= of_e($formData['image'] ?? '') ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Full Name (English) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="name" required maxlength="200"
                       placeholder="e.g. Mr. Sunil Wickramasinghe"
                       value="<?= of_e($formData['name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">සම්පූර්ණ නම (සිංහල)</label>
                <input type="text" class="form-control" name="name_si" maxlength="300"
                       placeholder="උදා: මහත්මා සුනිල් වික්‍රමසිංහ"
                       value="<?= of_e($formData['name_si'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Designation (English) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="designation" required maxlength="250"
                       placeholder="e.g. Secretary, Chief Ministry"
                       value="<?= of_e($formData['designation'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">තනතුර (සිංහල)</label>
                <input type="text" class="form-control" name="designation_si" maxlength="300"
                       placeholder="උදා: ප්‍රධාන අමාත්‍යාංශයේ ලේකම්"
                       value="<?= of_e($formData['designation_si'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Office Contact No.</label>
                <input type="text" class="form-control" name="office_phone" maxlength="60"
                       placeholder="035 222 1234" value="<?= of_e($formData['office_phone'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Mobile No.</label>
                <input type="text" class="form-control" name="mobile" maxlength="60"
                       placeholder="077 123 4567" value="<?= of_e($formData['mobile'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Fax No.</label>
                <input type="text" class="form-control" name="fax" maxlength="60"
                       placeholder="035 222 1235" value="<?= of_e($formData['fax'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" class="form-control" name="email" maxlength="150"
                       placeholder="secretary@cmnwp.lk" value="<?= of_e($formData['email'] ?? '') ?>">
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Photo</label>
                <input type="file" class="form-control" name="image" accept="image/jpeg,image/png,image/webp,image/gif" id="imgInput">
                <div class="form-text">
                    Recommended: 400 × 400 px square · JPG / PNG / WEBP / GIF · max 5 MB.
                    The detected file type is checked, not just the filename.
                </div>
                <?php if (!empty($formData['image'])): ?>
                <div class="mt-2">
                    <img src="../uploads/officials/<?= of_e($formData['image']) ?>?v=<?= @filemtime($uploadDir . basename($formData['image'])) ?: time() ?>"
                         width="80" height="80" class="rounded"
                         style="object-fit:cover;border:2px solid #0a3d6b;" alt="Current photo">
                </div>
                <?php endif; ?>
                <div id="imgPreview" class="mt-2"></div>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Sort Order</label>
                <input type="number" class="form-control" name="sort_order"
                       value="<?= of_e($formData['sort_order'] ?? 0) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Status</label>
                <select class="form-select" name="status">
                    <option value="1" <?= (int)($formData['status'] ?? 1) === 1 ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= (int)($formData['status'] ?? 1) === 0 ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" name="save_official" class="btn btn-primary me-2">
                    <i class="fas fa-save me-1"></i>Save Official
                </button>
                <a href="officials.php" class="btn btn-secondary">Cancel</a>
            </div>
        </div>
    </form>
</div>

<?php else: ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Officers shown on the Contact page (photo, name, designation, office / mobile / fax / email).</p>
    <a href="officials.php?action=add" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i>Add Official
    </a>
</div>

<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Photo</th>
                    <th>Name / Designation</th>
                    <th>Contact Details</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list): ?>
                <?php foreach ($list as $row): ?>
                <tr>
                    <td><?= (int)$row['sort_order'] ?></td>
                    <td>
                        <?php if (!empty($row['image']) && is_file($uploadDir . basename($row['image']))): ?>
                        <img src="../uploads/officials/<?= of_e($row['image']) ?>?v=<?= @filemtime($uploadDir . basename($row['image'])) ?: time() ?>"
                             width="52" height="52" class="rounded" style="object-fit:cover;border:2px solid #0a3d6b;" alt="">
                        <?php else: ?>
                        <div style="width:52px;height:52px;background:#e9ecef;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                            <i class="fas fa-user text-muted"></i>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="fw-semibold"><?= of_e($row['name']) ?></div>
                        <?php if (!empty($row['name_si'])): ?><div class="small"><?= of_e($row['name_si']) ?></div><?php endif; ?>
                        <div class="text-muted small"><?= of_e($row['designation']) ?></div>
                        <?php if (!empty($row['designation_si'])): ?><div class="text-muted small"><?= of_e($row['designation_si']) ?></div><?php endif; ?>
                    </td>
                    <td class="small">
                        <?php if (!empty($row['office_phone'])): ?><div><i class="fas fa-phone me-1"></i><?= of_e($row['office_phone']) ?></div><?php endif; ?>
                        <?php if (!empty($row['mobile'])): ?><div><i class="fas fa-mobile-alt me-1"></i><?= of_e($row['mobile']) ?></div><?php endif; ?>
                        <?php if (!empty($row['fax'])): ?><div><i class="fas fa-fax me-1"></i><?= of_e($row['fax']) ?></div><?php endif; ?>
                        <?php if (!empty($row['email'])): ?><div><i class="fas fa-envelope me-1"></i><?= of_e($row['email']) ?></div><?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" class="badge badge-status-<?= (int)$row['status'] ?> border-0">
                                <?= (int)$row['status'] ? 'Active' : 'Inactive' ?>
                            </button>
                        </form>
                    </td>
                    <td class="text-nowrap">
                        <a href="officials.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this official?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">
                        No officials added yet. <a href="officials.php?action=add">Add one now</a>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
document.getElementById('imgInput')?.addEventListener('change', function() {
    const preview = document.getElementById('imgPreview');
    if (!preview) return;
    preview.innerHTML = '';
    if (this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.innerHTML = '<img src="' + e.target.result + '" width="80" height="80" class="rounded" style="object-fit:cover;border:2px solid #0a3d6b;">';
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php include 'includes/admin-footer.php'; ?>
