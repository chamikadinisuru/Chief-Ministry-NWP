<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Photo Gallery';
$msg = '';
$err = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        if ($r = $conn->query("SELECT image FROM gallery WHERE id=$delId")) {
            if ($row = $r->fetch_assoc()) {
                $file = '../uploads/gallery/' . basename((string)$row['image']);
                if (!empty($row['image']) && is_file($file)) {
                    @unlink($file);
                }
            }
        }
        $st = $conn->prepare("DELETE FROM gallery WHERE id=?");
        $st->bind_param('i', $delId);
        $st->execute();
        $st->close();
        $msg = 'Image deleted.';
    }
}

// Handle Status Toggle
if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    if ($togId > 0) {
        $st = $conn->prepare("UPDATE gallery SET status = 1 - status WHERE id=?");
        $st->bind_param('i', $togId);
        $st->execute();
        $st->close();
        $msg = 'Image visibility updated.';
    }
}

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_gallery'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $title = '';
    $album = 'General';
    $status = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;

    $uploaded = 0;
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['name'] as $k => $fname) {
            if (empty($fname)) continue;
            $singleFile = [
                'name'     => $_FILES['images']['name'][$k] ?? '',
                'type'     => $_FILES['images']['type'][$k] ?? '',
                'tmp_name' => $_FILES['images']['tmp_name'][$k] ?? '',
                'error'    => $_FILES['images']['error'][$k] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $_FILES['images']['size'][$k] ?? 0,
            ];
            $up = safe_image_upload($singleFile, '../uploads/gallery', 'gallery_' . $k . '_');
            if ($up['path']) {
                $st = $conn->prepare("INSERT INTO gallery (title, image, album, status) VALUES (?, ?, ?, ?)");
                $st->bind_param('sssi', $title, $up['path'], $album, $status);
                $st->execute();
                $st->close();
                $uploaded++;
            }
        }
        if ($uploaded > 0) {
            $msg = "$uploaded image(s) uploaded to Photo Gallery!";
        } else {
            $err = 'No valid images were uploaded. Allowed: JPG, PNG, WEBP, GIF.';
        }
    } else {
        $err = 'Please select at least one image to upload.';
    }
}

$gallery = $conn->query("SELECT * FROM gallery ORDER BY created_at DESC");

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if ($err): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($err) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Upload Gallery Images Card -->
<div class="admin-form-card mb-4">
    <div class="mb-3">
        <h4 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-images me-2"></i>Upload Gallery Images</h4>
        <p class="text-muted small mb-0">Select one or more photos to add directly to the Photo Gallery.</p>
    </div>

    <form method="POST" action="gallery.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="save_gallery" value="1">

        <div class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label fw-semibold small">Select Images <small class="text-muted">(Multiple allowed)</small></label>
                <input type="file" class="form-control" name="images[]" accept="image/*" multiple id="galleryInput" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Status</label>
                <select class="form-select" name="status">
                    <option value="1">Active (Visible)</option>
                    <option value="0">Hidden</option>
                </select>
            </div>
            <div class="col-12">
                <div id="galleryPreview" class="d-flex flex-wrap gap-2"></div>
            </div>
            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
                    <i class="fas fa-upload me-2"></i>Upload Images
                </button>
                <span class="small text-muted"><i class="fas fa-bolt text-warning me-1"></i>Updates show immediately in Photo Gallery on the home page</span>
            </div>
        </div>
    </form>
</div>

<!-- Glassmorphic Gallery Table -->
<div class="admin-table">
    <div class="py-3 px-1 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0" style="color:#6b1423;">Published Gallery Photos</h5>
            <span class="badge bg-light text-dark border" id="galCountBadge">0</span>
        </div>
        <select id="galStFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:130px;">
            <option value="all">All Status</option>
            <option value="1">Active</option>
            <option value="0">Hidden</option>
        </select>
    </div>
    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0" id="galTable">
            <thead>
                <tr>
                    <th style="width:65px;">#</th>
                    <th>PHOTO</th>
                    <th style="width:120px;">STATUS</th>
                    <th style="width:140px;">DATE</th>
                    <th style="width:170px;">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($gallery && $gallery->num_rows > 0): ?>
                <?php $i=1; while ($row = $gallery->fetch_assoc()): ?>
                <?php $isActive = (int)($row['status'] ?? 1) === 1; ?>
                <tr class="gal-row" data-status="<?= $isActive ? '1' : '0' ?>">
                    <td class="fw-bold">#<?= $i++ ?></td>
                    <td>
                        <img src="../uploads/gallery/<?= htmlspecialchars((string)$row['image']) ?>"
                             alt=""
                             style="width:110px;height:68px;object-fit:cover;border-radius:10px;border:1px solid rgba(0,0,0,0.08);"
                             onerror="this.style.opacity='0.3'">
                    </td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-semibold <?= $isActive ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>" style="font-size:11px;">
                            <?= $isActive ? 'ACTIVE' : 'HIDDEN' ?>
                        </span>
                    </td>
                    <td class="small"><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="gallery.php?toggle=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:5px 12px;font-size:12px;">
                                <?= $isActive ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="gallery.php?delete=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               onclick="return confirm('Delete this photo?');"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.20);border-radius:8px;padding:5px 12px;font-size:12px;">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No gallery photos uploaded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const galleryInput = document.getElementById('galleryInput');
    const preview = document.getElementById('galleryPreview');
    galleryInput?.addEventListener('change', function () {
        preview.innerHTML = '';
        Array.from(this.files || []).forEach(file => {
            const reader = new FileReader();
            reader.onload = e => {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.cssText = 'height:72px;width:96px;object-fit:cover;border-radius:8px;border:1px solid rgba(107,20,35,0.2);';
                preview.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    });

    const stEl = document.getElementById('galStFilter');
    const rows = Array.from(document.querySelectorAll('#galTable tbody tr.gal-row'));
    const countEl = document.getElementById('galCountBadge');

    function filterGal() {
        const st = stEl?.value || 'all';
        let vis = 0;
        rows.forEach(r => {
            const show = st === 'all' || r.dataset.status === st;
            r.style.display = show ? '' : 'none';
            if (show) vis++;
        });
        if (countEl) countEl.textContent = `${vis} / ${rows.length}`;
    }

    stEl?.addEventListener('change', filterGal);
    filterGal();
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
