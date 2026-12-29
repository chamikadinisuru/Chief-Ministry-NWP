<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$pageTitle = 'Public Downloads';
$msg = '';
$err = '';

// Ensure title_ta & subtitle columns exist on downloads table
$chkDlTa = @$conn->query("SHOW COLUMNS FROM downloads LIKE 'title_ta'");
if ($chkDlTa && $chkDlTa->num_rows === 0) {
    @$conn->query("ALTER TABLE downloads ADD COLUMN title_ta VARCHAR(500) NULL AFTER title_si");
}
$chkDlSub = @$conn->query("SHOW COLUMNS FROM downloads LIKE 'subtitle'");
if ($chkDlSub && $chkDlSub->num_rows === 0) {
    @$conn->query("ALTER TABLE downloads ADD COLUMN subtitle VARCHAR(500) NULL AFTER title_ta, ADD COLUMN subtitle_si VARCHAR(500) NULL AFTER subtitle, ADD COLUMN subtitle_ta VARCHAR(500) NULL AFTER subtitle_si");
}

ensureDownloadCategoriesTable();

// Handle Category Delete
if (isset($_GET['delete_cat'])) {
    $cid = (int)$_GET['delete_cat'];
    if ($cid > 0) {
        $st = $conn->prepare("DELETE FROM download_categories WHERE id=?");
        $st->bind_param('i', $cid);
        $st->execute();
        $st->close();
        $msg = 'Download category deleted.';
    }
}

// Handle Category Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_dl_cat'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }
    $cid = (int)($_POST['dl_cat_id'] ?? 0);
    $nameEn = trim((string)($_POST['dl_cat_en'] ?? ''));
    $nameSi = trim((string)($_POST['dl_cat_si'] ?? ''));
    $nameTa = trim((string)($_POST['dl_cat_ta'] ?? ''));

    if ($nameEn === '') {
        $err = 'Please enter a category name in English.';
    } else {
        if ($cid > 0) {
            $oldName = '';
            if ($r = $conn->query("SELECT name_en FROM download_categories WHERE id=$cid LIMIT 1")) {
                if ($row = $r->fetch_assoc()) $oldName = (string)$row['name_en'];
            }
            $st = $conn->prepare("UPDATE download_categories SET name_en=?, name_si=?, name_ta=? WHERE id=?");
            $st->bind_param('sssi', $nameEn, $nameSi, $nameTa, $cid);
            if ($st->execute()) {
                if ($oldName !== '' && $oldName !== $nameEn) {
                    $st2 = $conn->prepare("UPDATE downloads SET category=? WHERE category=?");
                    $st2->bind_param('ss', $nameEn, $oldName);
                    $st2->execute();
                    $st2->close();
                }
                $msg = 'Download category updated!';
            } else {
                $err = 'Failed to update category: ' . $conn->error;
            }
            $st->close();
        } else {
            $st = $conn->prepare("INSERT INTO download_categories (name_en, name_si, name_ta, sort_order, status) VALUES (?, ?, ?, 0, 1)");
            $st->bind_param('sss', $nameEn, $nameSi, $nameTa);
            if ($st->execute()) {
                $msg = 'New download category added!';
            } else {
                $err = 'Failed to add category: ' . $conn->error;
            }
            $st->close();
        }
    }
}

// Handle Download Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        if ($r = $conn->query("SELECT file_path FROM downloads WHERE id=$delId")) {
            if ($row = $r->fetch_assoc()) {
                $f = '../uploads/downloads/' . basename((string)$row['file_path']);
                if (!empty($row['file_path']) && is_file($f)) {
                    @unlink($f);
                }
            }
        }
        $st = $conn->prepare("DELETE FROM downloads WHERE id=?");
        $st->bind_param('i', $delId);
        $st->execute();
        $st->close();
        $msg = 'Document deleted.';
    }
}

// Handle Download Status Toggle
if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    if ($togId > 0) {
        $st = $conn->prepare("UPDATE downloads SET status = 1 - status WHERE id=?");
        $st->bind_param('i', $togId);
        $st->execute();
        $st->close();
        $msg = 'Document visibility updated.';
    }
}

// Handle Download Upload / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_download'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $editId = (int)($_POST['dl_edit_id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $title_si = trim((string)($_POST['title_si'] ?? ''));
    $title_ta = trim((string)($_POST['title_ta'] ?? ''));
    $subtitle = trim((string)($_POST['subtitle'] ?? ''));
    $subtitle_si = trim((string)($_POST['subtitle_si'] ?? ''));
    $subtitle_ta = trim((string)($_POST['subtitle_ta'] ?? ''));
    $category = trim((string)($_POST['category'] ?? ''));
    $status = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;

    $file_path = basename((string)($_POST['existing_file'] ?? ''));
    $file_type = trim((string)($_POST['existing_type'] ?? ''));

    if (!empty($_FILES['file']['name'])) {
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $up = safe_image_upload($_FILES['file'], '../uploads/downloads', 'dl_');
            if ($up['error']) {
                $err = $up['error'];
            } elseif ($up['path']) {
                $file_path = $up['path'];
                $file_type = strtoupper(pathinfo($up['path'], PATHINFO_EXTENSION));
            }
        } else {
            $up = safe_document_upload($_FILES['file'], '../uploads/downloads', 'dl_', ['pdf', 'doc', 'docx', 'xls', 'xlsx'], 20 * 1024 * 1024);
            if ($up['error']) {
                $err = $up['error'];
            } elseif ($up['path']) {
                $file_path = $up['path'];
                $file_type = strtoupper(pathinfo($up['path'], PATHINFO_EXTENSION));
            }
        }
    }

    if ($err === '') {
        if ($title === '' && $title_si === '' && $title_ta === '') {
            $err = 'Please enter a document title in at least one language.';
        } elseif ($file_path === '') {
            $err = 'Please attach a document file to upload.';
        } else {
            $mainTitle = $title !== '' ? $title : ($title_si !== '' ? $title_si : $title_ta);
            if ($editId > 0) {
                $st = $conn->prepare("UPDATE downloads SET title=?, title_si=?, title_ta=?, subtitle=?, subtitle_si=?, subtitle_ta=?, file_path=?, file_type=?, category=?, status=? WHERE id=?");
                $st->bind_param('sssssssssii', $mainTitle, $title_si, $title_ta, $subtitle, $subtitle_si, $subtitle_ta, $file_path, $file_type, $category, $status, $editId);
                if ($st->execute()) {
                    $msg = 'Document updated successfully!';
                } else {
                    $err = 'Failed to update document: ' . $conn->error;
                }
                $st->close();
            } else {
                $st = $conn->prepare("INSERT INTO downloads (title, title_si, title_ta, subtitle, subtitle_si, subtitle_ta, file_path, file_type, category, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $st->bind_param('sssssssssi', $mainTitle, $title_si, $title_ta, $subtitle, $subtitle_si, $subtitle_ta, $file_path, $file_type, $category, $status);
                if ($st->execute()) {
                    $msg = 'Document published to Public Downloads!';
                } else {
                    $err = 'Failed to publish document: ' . $conn->error;
                }
                $st->close();
            }
        }
    }
}

$dlCategories = getDownloadCategories(false);
$list = $conn->query("SELECT * FROM downloads ORDER BY created_at DESC");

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

<!-- 2-Column Sample-Style Upload & Classification Card -->
<div class="admin-form-card mb-4" id="dlFormCard">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-file-upload me-2"></i><span id="dlFormHeading">Publish New Public Download</span></h4>
            <p class="text-muted small mb-0">Upload circulars, application forms, reports, and official documents to the Downloads portal.</p>
        </div>
        <button type="button" id="btnAutoTranslateDl" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius:10px;">
            <i class="fas fa-sparkles me-1"></i> Auto-Translate Title
        </button>
    </div>

    <div id="dlEditBanner" class="alert alert-warning d-none justify-content-between align-items-center py-2 px-3 mb-3" style="border-radius:10px;">
        <span><i class="fas fa-pen me-2"></i><strong>Editing Document #<span id="dlEditNum">0</span></strong></span>
        <button type="button" id="btnCancelDlEdit" class="btn btn-sm btn-outline-dark" style="border-radius:8px;">Cancel Edit</button>
    </div>

    <form method="POST" action="downloads.php" enctype="multipart/form-data" id="dlCrudForm">
        <?= csrf_field() ?>
        <input type="hidden" name="save_download" value="1">
        <input type="hidden" name="dl_edit_id" id="dlEditId" value="0">
        <input type="hidden" name="existing_file" id="dlExistingFile" value="">
        <input type="hidden" name="existing_type" id="dlExistingType" value="">

        <div class="row g-4">
            <!-- Left Panel: Classification & Details -->
            <div class="col-lg-7">
                <div class="p-3 h-100" style="background:rgba(255,255,255,0.65);border:1px solid rgba(107,20,35,0.12);border-radius:16px;">
                    <h6 class="fw-bold mb-3 pb-2 border-bottom" style="color:#6b1423;">
                        <i class="fas fa-folder-open me-2"></i>Document Classification &amp; Titles
                    </h6>

                    <div class="mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <label class="form-label fw-semibold small mb-0">Document Category</label>
                            <div class="d-flex gap-1">
                                <button type="button" id="btnEditCatModal" class="btn btn-sm fw-semibold" style="background:rgba(200,164,21,0.14);color:#8a6d04;border:1px solid rgba(200,164,21,0.35);border-radius:8px;padding:2px 9px;font-size:11.5px;">
                                    <i class="fas fa-pen me-1"></i>Edit
                                </button>
                                <button type="button" id="btnDeleteCat" class="btn btn-sm fw-semibold" style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.22);border-radius:8px;padding:2px 9px;font-size:11.5px;">
                                    <i class="fas fa-trash me-1"></i>Delete
                                </button>
                                <button type="button" id="btnAddCatModal" class="btn btn-sm fw-semibold" style="background:rgba(107,20,35,0.10);color:#6b1423;border:1px solid rgba(107,20,35,0.22);border-radius:8px;padding:2px 9px;font-size:11.5px;">
                                    <i class="fas fa-plus me-1"></i>Add New
                                </button>
                            </div>
                        </div>
                        <select class="form-select" name="category" id="dlCategorySelect">
                            <?php foreach ($dlCategories as $dc): ?>
                            <option value="<?= htmlspecialchars($dc['name_en']) ?>"
                                    data-cat-id="<?= (int)$dc['id'] ?>"
                                    data-en="<?= htmlspecialchars($dc['name_en'], ENT_QUOTES) ?>"
                                    data-si="<?= htmlspecialchars($dc['name_si'], ENT_QUOTES) ?>"
                                    data-ta="<?= htmlspecialchars($dc['name_ta'], ENT_QUOTES) ?>">
                                <?= htmlspecialchars($dc['name_en']) ?><?= !empty($dc['name_si']) ? ' (' . htmlspecialchars($dc['name_si']) . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Document Title (English)</label>
                        <input type="text" class="form-control" name="title" id="dlTitleEn" placeholder="Official document title in English...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Document Title (Sinhala)</label>
                        <input type="text" class="form-control" name="title_si" id="dlTitleSi" placeholder="සිංහල ලේඛන ශීර්ෂය...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Document Title (Tamil)</label>
                        <input type="text" class="form-control" name="title_ta" id="dlTitleTa" placeholder="தமிழ் ஆவணத் தலைப்பு...">
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Sub Title / Description (EN)</label>
                            <input type="text" class="form-control form-control-sm" name="subtitle" id="dlSubEn" placeholder="Brief summary (Optional)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Sub Title (Sinhala)</label>
                            <input type="text" class="form-control form-control-sm" name="subtitle_si" id="dlSubSi" placeholder="කෙටි විස්තරය (අත්‍යවශ්‍ය නොවේ)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Sub Title (Tamil)</label>
                            <input type="text" class="form-control form-control-sm" name="subtitle_ta" id="dlSubTa" placeholder="சுருக்கமான விளக்கம்">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Panel: Attachment & Publishing -->
            <div class="col-lg-5">
                <div class="p-3 h-100 d-flex flex-column justify-content-between" style="background:rgba(255,255,255,0.65);border:1px solid rgba(107,20,35,0.12);border-radius:16px;">
                    <div>
                        <h6 class="fw-bold mb-3 pb-2 border-bottom" style="color:#6b1423;">
                            <i class="fas fa-paperclip me-2"></i>Document Attachment
                        </h6>

                        <div class="p-3 mb-3 text-center" style="border:2px dashed rgba(107,20,35,0.25);border-radius:14px;background:rgba(107,20,35,0.03);">
                            <label class="form-label fw-semibold small d-block mb-2" style="color:#6b1423;">
                                Attach Document (PDF, DOCX, XLS, ZIP, JPG, PNG)
                            </label>
                            <input type="file" class="form-control" name="file" id="dlFileInput" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar,.jpg,.jpeg,.png">
                            <small id="dlCurrentFileNote" class="text-muted d-block mt-2"></small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Visibility Status</label>
                            <select class="form-select" name="status" id="dlStatus">
                                <option value="1">Active (Visible on Portal)</option>
                                <option value="0">Hidden</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2">
                        <button type="button" id="btnResetDlForm" class="btn btn-light border px-3" style="border-radius:12px;">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:12px;">
                            <i class="fas fa-rocket me-2"></i><span id="dlSubmitLabel">Publish Document</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Glassmorphic Downloads CRUD Table -->
<div class="admin-table">
    <div class="py-3 px-1 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0" style="color:#6b1423;">Published Public Downloads</h5>
            <span class="badge bg-light text-dark border" id="dlCountBadge">0</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width:220px;">
                <span class="input-group-text bg-white bg-opacity-75"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="dlSearch" class="form-control bg-white bg-opacity-75" placeholder="Search document...">
            </div>
            <select id="dlCatFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:155px;">
                <option value="all">All Categories</option>
                <?php foreach ($dlCategories as $dc): ?>
                <option value="<?= htmlspecialchars(mb_strtolower($dc['name_en'])) ?>"><?= htmlspecialchars($dc['name_en']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="dlStFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:115px;">
                <option value="all">All Status</option>
                <option value="1">Active</option>
                <option value="0">Hidden</option>
            </select>
        </div>
    </div>
    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0" id="dlCrudTable">
            <thead>
                <tr>
                    <th style="width:55px;">#</th>
                    <th>TITLE</th>
                    <th style="width:170px;">CATEGORY</th>
                    <th style="width:90px;">TYPE</th>
                    <th style="width:100px;">STATUS</th>
                    <th style="width:115px;">DATE</th>
                    <th style="width:210px;">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list && $list->num_rows > 0): ?>
                <?php $i=1; while ($row = $list->fetch_assoc()): ?>
                <?php
                    $isActive = (int)($row['status'] ?? 1) === 1;
                    $curLang = defined('ADMIN_LANG') ? ADMIN_LANG : 'en';
                    $displayTitle = (string)$row['title'];
                    $displaySub = (string)($row['subtitle'] ?? '');
                    if ($curLang === 'si' && !empty($row['title_si'])) $displayTitle = (string)$row['title_si'];
                    elseif ($curLang === 'ta' && !empty($row['title_ta'])) $displayTitle = (string)$row['title_ta'];
                    if ($curLang === 'si' && !empty($row['subtitle_si'])) $displaySub = (string)$row['subtitle_si'];
                    elseif ($curLang === 'ta' && !empty($row['subtitle_ta'])) $displaySub = (string)$row['subtitle_ta'];
                ?>
                <tr class="dl-crud-row"
                    data-cat="<?= htmlspecialchars(mb_strtolower((string)($row['category'] ?? '')), ENT_QUOTES) ?>"
                    data-status="<?= $isActive ? '1' : '0' ?>"
                    data-search="<?= htmlspecialchars(mb_strtolower(($row['title'] ?? '') . ' ' . ($row['title_si'] ?? '') . ' ' . ($row['title_ta'] ?? '') . ' ' . ($row['subtitle'] ?? '') . ' ' . ($row['category'] ?? '')), ENT_QUOTES) ?>">
                    <td class="fw-bold">#<?= $i++ ?></td>
                    <td class="fw-semibold text-dark">
                        <div><?= htmlspecialchars($displayTitle) ?></div>
                        <?php if ($displaySub !== ''): ?>
                        <div class="small text-muted fw-normal"><?= htmlspecialchars($displaySub) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($row['file_path'])): ?>
                        <div>
                            <a href="../uploads/downloads/<?= htmlspecialchars($row['file_path']) ?>" target="_blank" class="small text-decoration-none" style="color:#6b1423;">
                                <i class="fas fa-external-link-alt me-1"></i>Preview File
                            </a>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge rounded-pill px-2 py-1" style="background:rgba(107,20,35,0.10);color:#6b1423;font-size:11px;">
                            <?= htmlspecialchars((string)($row['category'] ?: 'General')) ?>
                        </span>
                    </td>
                    <td><span class="badge bg-danger"><?= htmlspecialchars((string)($row['file_type'] ?: 'FILE')) ?></span></td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-semibold <?= $isActive ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>" style="font-size:11px;">
                            <?= $isActive ? 'ACTIVE' : 'HIDDEN' ?>
                        </span>
                    </td>
                    <td class="small"><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm fw-semibold js-edit-dl"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-title="<?= htmlspecialchars((string)$row['title'], ENT_QUOTES) ?>"
                                    data-title-si="<?= htmlspecialchars((string)($row['title_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-title-ta="<?= htmlspecialchars((string)($row['title_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-sub="<?= htmlspecialchars((string)($row['subtitle'] ?? ''), ENT_QUOTES) ?>"
                                    data-sub-si="<?= htmlspecialchars((string)($row['subtitle_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-sub-ta="<?= htmlspecialchars((string)($row['subtitle_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-category="<?= htmlspecialchars((string)($row['category'] ?? ''), ENT_QUOTES) ?>"
                                    data-status="<?= (int)$row['status'] ?>"
                                    data-file="<?= htmlspecialchars((string)($row['file_path'] ?? ''), ENT_QUOTES) ?>"
                                    data-type="<?= htmlspecialchars((string)($row['file_type'] ?? ''), ENT_QUOTES) ?>"
                                    style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Edit
                            </button>
                            <a href="downloads.php?toggle=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                <?= $isActive ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="downloads.php?delete=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               onclick="return confirm('Delete this document?');"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.20);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No documents uploaded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add / Edit Category Modal -->
<div class="modal fade" id="dlCatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:18px;border:1px solid rgba(107,20,35,0.16);">
            <div class="modal-header" style="background:rgba(107,20,35,0.06);">
                <h6 class="modal-title fw-bold" style="color:#6b1423;" id="dlCatModalTitle">Add New Category</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="downloads.php">
                <?= csrf_field() ?>
                <input type="hidden" name="save_dl_cat" value="1">
                <input type="hidden" name="dl_cat_id" id="modalCatId" value="0">
                <div class="modal-body">
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" id="btnAutoTrCatModal" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-sparkles me-1"></i>Auto-Translate
                        </button>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Category Name (English)</label>
                        <input type="text" class="form-control" name="dl_cat_en" id="modalCatEn" required placeholder="e.g. Circulars">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Category Name (Sinhala)</label>
                        <input type="text" class="form-control" name="dl_cat_si" id="modalCatSi" placeholder="උදා: චක්‍රලේඛ">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Category Name (Tamil)</label>
                        <input type="text" class="form-control" name="dl_cat_ta" id="modalCatTa" placeholder="உதா: சுற்றறிக்கைகள்">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const editId = document.getElementById('dlEditId');
    const banner = document.getElementById('dlEditBanner');
    const editNum = document.getElementById('dlEditNum');
    const heading = document.getElementById('dlFormHeading');
    const submitLbl = document.getElementById('dlSubmitLabel');
    const fileNote = document.getElementById('dlCurrentFileNote');
    const titleFields = {
        en: document.getElementById('dlTitleEn'),
        si: document.getElementById('dlTitleSi'),
        ta: document.getElementById('dlTitleTa')
    };
    const subFields = {
        en: document.getElementById('dlSubEn'),
        si: document.getElementById('dlSubSi'),
        ta: document.getElementById('dlSubTa')
    };

    function resetDlForm() {
        editId.value = '0';
        document.getElementById('dlCrudForm').reset();
        document.getElementById('dlExistingFile').value = '';
        document.getElementById('dlExistingType').value = '';
        fileNote.textContent = '';
        banner.classList.add('d-none');
        banner.classList.remove('d-flex');
        heading.textContent = 'Publish New Public Download';
        submitLbl.textContent = 'Publish Document';
    }

    document.querySelectorAll('.js-edit-dl').forEach(btn => {
        btn.addEventListener('click', () => {
            editId.value = btn.dataset.id;
            titleFields.en.value = btn.dataset.title || '';
            titleFields.si.value = btn.dataset.titleSi || '';
            titleFields.ta.value = btn.dataset.titleTa || '';
            subFields.en.value = btn.dataset.sub || '';
            subFields.si.value = btn.dataset.subSi || '';
            subFields.ta.value = btn.dataset.subTa || '';
            document.getElementById('dlCategorySelect').value = btn.dataset.category || '';
            document.getElementById('dlStatus').value = btn.dataset.status || '1';
            document.getElementById('dlExistingFile').value = btn.dataset.file || '';
            document.getElementById('dlExistingType').value = btn.dataset.type || '';
            fileNote.textContent = btn.dataset.file ? ('Current file: ' + btn.dataset.file + ' (leave empty to keep)') : '';

            editNum.textContent = btn.dataset.id;
            banner.classList.remove('d-none');
            banner.classList.add('d-flex');
            heading.textContent = 'Edit Public Download';
            submitLbl.textContent = 'Update Document';
            document.getElementById('dlFormCard').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    document.getElementById('btnCancelDlEdit')?.addEventListener('click', resetDlForm);
    document.getElementById('btnResetDlForm')?.addEventListener('click', resetDlForm);

    async function tr(text, sl, tl) {
        if (!text.trim()) return '';
        const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${tl}&dt=t&q=${encodeURIComponent(text)}`;
        const res = await fetch(url);
        if (!res.ok) throw new Error('Translation failed');
        const data = await res.json();
        return Array.isArray(data?.[0]) ? data[0].map(p => p[0] || '').join('') : text;
    }

    document.getElementById('btnAutoTranslateDl')?.addEventListener('click', async function () {
        const src = ['en', 'si', 'ta'].find(k => (titleFields[k].value || '').trim() !== '');
        const srcSub = ['en', 'si', 'ta'].find(k => (subFields[k].value || '').trim() !== '');
        if (!src && !srcSub) { alert('Please type a title or subtitle in at least one language first.'); return; }
        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
        try {
            if (src) {
                const txt = titleFields[src].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== src).map(async k => {
                    titleFields[k].value = await tr(txt, src, k);
                }));
            }
            if (srcSub) {
                const stxt = subFields[srcSub].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcSub).map(async k => {
                    subFields[k].value = await tr(stxt, srcSub, k);
                }));
            }
        } catch (e) {
            alert('Auto-translate requires an active internet connection.');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    // Category Modal Controls
    const catModalEl = document.getElementById('dlCatModal');
    const catSelect = document.getElementById('dlCategorySelect');
    const getModal = () => bootstrap.Modal.getOrCreateInstance(catModalEl);

    document.getElementById('btnAddCatModal')?.addEventListener('click', () => {
        document.getElementById('dlCatModalTitle').textContent = 'Add New Download Category';
        document.getElementById('modalCatId').value = '0';
        document.getElementById('modalCatEn').value = '';
        document.getElementById('modalCatSi').value = '';
        document.getElementById('modalCatTa').value = '';
        getModal().show();
    });

    document.getElementById('btnEditCatModal')?.addEventListener('click', () => {
        const opt = catSelect.options[catSelect.selectedIndex];
        if (!opt) return;
        document.getElementById('dlCatModalTitle').textContent = 'Edit Download Category';
        document.getElementById('modalCatId').value = opt.dataset.catId || '0';
        document.getElementById('modalCatEn').value = opt.dataset.en || '';
        document.getElementById('modalCatSi').value = opt.dataset.si || '';
        document.getElementById('modalCatTa').value = opt.dataset.ta || '';
        getModal().show();
    });

    document.getElementById('btnDeleteCat')?.addEventListener('click', () => {
        const opt = catSelect.options[catSelect.selectedIndex];
        if (!opt || !opt.dataset.catId) return;
        if (confirm(`Delete category "${opt.dataset.en}"?`)) {
            window.location.href = 'downloads.php?delete_cat=' + opt.dataset.catId;
        }
    });

    document.getElementById('btnAutoTrCatModal')?.addEventListener('click', async function () {
        const f = {
            en: document.getElementById('modalCatEn'),
            si: document.getElementById('modalCatSi'),
            ta: document.getElementById('modalCatTa')
        };
        const src = ['en', 'si', 'ta'].find(k => (f[k].value || '').trim() !== '');
        if (!src) { alert('Enter a category name first.'); return; }
        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>...';
        try {
            const txt = f[src].value.trim();
            await Promise.all(['en', 'si', 'ta'].filter(k => k !== src).map(async k => {
                f[k].value = await tr(txt, src, k);
            }));
        } catch (e) {} finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    // Dynamic Search & Filters
    const searchEl = document.getElementById('dlSearch');
    const catEl = document.getElementById('dlCatFilter');
    const stEl = document.getElementById('dlStFilter');
    const rows = Array.from(document.querySelectorAll('#dlCrudTable tbody tr.dl-crud-row'));
    const countEl = document.getElementById('dlCountBadge');

    function filterDl() {
        const q = (searchEl?.value || '').trim().toLowerCase();
        const cat = catEl?.value || 'all';
        const st = stEl?.value || 'all';
        let vis = 0;
        rows.forEach(r => {
            const okQ = !q || (r.dataset.search || '').includes(q);
            const okCat = cat === 'all' || r.dataset.cat === cat;
            const okSt = st === 'all' || r.dataset.status === st;
            const show = okQ && okCat && okSt;
            r.style.display = show ? '' : 'none';
            if (show) vis++;
        });
        if (countEl) countEl.textContent = `${vis} / ${rows.length}`;
    }

    searchEl?.addEventListener('input', filterDl);
    catEl?.addEventListener('change', filterDl);
    stEl?.addEventListener('change', filterDl);
    filterDl();
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
