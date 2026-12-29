<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$pageTitle = 'News & Updates';
$msg = '';
$err = '';

// Ensure Tamil columns exist on news table
$chkTa = @$conn->query("SHOW COLUMNS FROM news LIKE 'title_ta'");
if ($chkTa && $chkTa->num_rows === 0) {
    @$conn->query("ALTER TABLE news ADD COLUMN title_ta VARCHAR(500) NULL AFTER title_si, ADD COLUMN content_ta TEXT NULL AFTER content_si");
}

ensureNewsCategoriesTable();

// Ensure news.category supports any dynamic category slug
$chkCatCol = @$conn->query("SHOW COLUMNS FROM news LIKE 'category'");
if ($chkCatCol && $catColRow = $chkCatCol->fetch_assoc()) {
    if (stripos((string)($catColRow['Type'] ?? ''), 'enum') === 0) {
        @$conn->query("ALTER TABLE news MODIFY COLUMN category VARCHAR(100) NOT NULL DEFAULT 'news'");
    }
}

// Toggle "All" tab visibility on public news page
if (isset($_GET['toggle_all_tab'])) {
    $curAll = '1';
    $existsAll = false;
    if ($r = @$conn->query("SELECT setting_value FROM settings WHERE setting_key='show_news_all_tab' LIMIT 1")) {
        if ($row = $r->fetch_assoc()) {
            $curAll = $row['setting_value'];
            $existsAll = true;
        }
    }
    $nextAll = ($curAll === '1') ? '0' : '1';
    if ($existsAll) {
        $st = $conn->prepare("UPDATE settings SET setting_value=? WHERE setting_key='show_news_all_tab'");
    } else {
        $st = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('show_news_all_tab', ?)");
    }
    $st->bind_param('s', $nextAll);
    $st->execute();
    $st->close();
    $msg = '"All" filter tab visibility updated.';
}

// Handle Category Toggle
if (isset($_GET['toggle_cat'])) {
    $cid = (int)$_GET['toggle_cat'];
    if ($cid > 0) {
        $st = $conn->prepare("UPDATE news_categories SET status = 1 - status WHERE id=?");
        $st->bind_param('i', $cid);
        $st->execute();
        $st->close();
        $msg = 'Category tab visibility updated.';
    }
}

// Handle Category Delete
if (isset($_GET['delete_cat'])) {
    $cid = (int)$_GET['delete_cat'];
    if ($cid > 0) {
        $st = $conn->prepare("DELETE FROM news_categories WHERE id=?");
        $st->bind_param('i', $cid);
        $st->execute();
        $st->close();
        $msg = 'Category deleted.';
    }
}

// Handle Category Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_news_cat'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }
    $catId = (int)($_POST['cat_edit_id'] ?? 0);
    $nameEn = trim((string)($_POST['cat_name_en'] ?? ''));
    $nameSi = trim((string)($_POST['cat_name_si'] ?? ''));
    $nameTa = trim((string)($_POST['cat_name_ta'] ?? ''));
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string)($_POST['cat_slug'] ?? '')), '-'));
    if ($slug === '' && $nameEn !== '') {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $nameEn), '-'));
    }
    $sortOrder = (int)($_POST['cat_sort_order'] ?? 0);
    $catStatus = (int)($_POST['cat_status'] ?? 1) === 1 ? 1 : 0;

    if ($nameEn === '' || $slug === '') {
        $err = 'Please enter a category English name and slug.';
    } else {
        if ($catId > 0) {
            $st = $conn->prepare("UPDATE news_categories SET slug=?, name_en=?, name_si=?, name_ta=?, sort_order=?, status=? WHERE id=?");
            $st->bind_param('ssssiii', $slug, $nameEn, $nameSi, $nameTa, $sortOrder, $catStatus, $catId);
            if ($st->execute()) $msg = 'Category updated successfully!';
            else $err = 'Failed to update category: ' . $conn->error;
            $st->close();
        } else {
            $st = $conn->prepare("INSERT INTO news_categories (slug, name_en, name_si, name_ta, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)");
            $st->bind_param('ssssii', $slug, $nameEn, $nameSi, $nameTa, $sortOrder, $catStatus);
            if ($st->execute()) $msg = 'Category added successfully!';
            else $err = 'Failed to add category (slug must be unique): ' . $conn->error;
            $st->close();
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        if ($r = $conn->query("SELECT image, attachment FROM news WHERE id=$delId")) {
            if ($row = $r->fetch_assoc()) {
                if (!empty($row['image']) && is_file('../uploads/news/' . basename($row['image']))) {
                    @unlink('../uploads/news/' . basename($row['image']));
                }
                if (!empty($row['attachment']) && is_file('../uploads/news/docs/' . basename($row['attachment']))) {
                    @unlink('../uploads/news/docs/' . basename($row['attachment']));
                }
            }
        }
        $st = $conn->prepare("DELETE FROM news WHERE id=?");
        $st->bind_param('i', $delId);
        $st->execute();
        $st->close();
        $msg = 'News item deleted successfully.';
    }
}

// Handle Status Toggle
if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    if ($togId > 0) {
        $st = $conn->prepare("UPDATE news SET status = 1 - status WHERE id=?");
        $st->bind_param('i', $togId);
        $st->execute();
        $st->close();
        $msg = 'News visibility updated.';
    }
}

// Handle Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_news_item'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }

    $editId = (int)($_POST['news_edit_id'] ?? 0);
    $title = trim((string)($_POST['news_title'] ?? ''));
    $title_si = trim((string)($_POST['news_title_si'] ?? ''));
    $title_ta = trim((string)($_POST['news_title_ta'] ?? ''));
    $content = trim((string)($_POST['news_content'] ?? ''));
    $content_si = trim((string)($_POST['news_content_si'] ?? ''));
    $content_ta = trim((string)($_POST['news_content_ta'] ?? ''));
    $category = strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string)($_POST['news_category'] ?? 'news')), '-'));
    if ($category === '') $category = 'news';
    $status = (int)($_POST['news_status'] ?? 1) === 1 ? 1 : 0;

    $image = basename((string)($_POST['existing_news_image'] ?? ''));
    if (!empty($_FILES['news_image']['name'])) {
        $imgUp = safe_image_upload($_FILES['news_image'], '../uploads/news', 'news_');
        if ($imgUp['error']) {
            $err = $imgUp['error'];
        } elseif ($imgUp['path']) {
            $image = $imgUp['path'];
        }
    }

    $attachment = trim((string)($_POST['existing_news_attachment'] ?? ''));
    $attachmentName = trim((string)($_POST['existing_news_attachment_name'] ?? ''));
    $attachmentSize = (int)($_POST['existing_news_attachment_size'] ?? 0);
    $docsDir = '../uploads/news/docs/';

    if ($err === '' && !empty($_FILES['news_attachment']['name'])) {
        $docUp = safe_document_upload($_FILES['news_attachment'], $docsDir, 'news_doc_', ['pdf', 'doc', 'docx', 'xls', 'xlsx'], 20 * 1024 * 1024);
        if ($docUp['error']) {
            $err = $docUp['error'];
        } elseif ($docUp['path']) {
            $attachment     = $docUp['path'];
            $attachmentName = $docUp['name'] ?? '';
            $attachmentSize = (int)($_FILES['news_attachment']['size'] ?? 0);
        }
    }

    if ($err === '') {
        if ($title === '' && $title_si === '' && $title_ta === '') {
            $err = 'Please enter a title in at least one language.';
        } else {
            $mainTitle = $title !== '' ? $title : ($title_si !== '' ? $title_si : $title_ta);
            if ($editId > 0) {
                $st = $conn->prepare("UPDATE news SET title=?, title_si=?, title_ta=?, content=?, content_si=?, content_ta=?, category=?, image=?, attachment=?, attachment_name=?, attachment_size=?, status=? WHERE id=?");
                $st->bind_param('ssssssssssiii', $mainTitle, $title_si, $title_ta, $content, $content_si, $content_ta, $category, $image, $attachment, $attachmentName, $attachmentSize, $status, $editId);
                if ($st->execute()) {
                    $msg = 'News item updated successfully!';
                } else {
                    $err = 'Failed to update news: ' . $conn->error;
                }
                $st->close();
            } else {
                $st = $conn->prepare("INSERT INTO news (title, title_si, title_ta, content, content_si, content_ta, category, image, attachment, attachment_name, attachment_size, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $st->bind_param('ssssssssssii', $mainTitle, $title_si, $title_ta, $content, $content_si, $content_ta, $category, $image, $attachment, $attachmentName, $attachmentSize, $status);
                if ($st->execute()) {
                    $msg = 'News item published successfully!';
                } else {
                    $err = 'Failed to add news: ' . $conn->error;
                }
                $st->close();
            }
        }
    }
}

$newsCategoriesList = getNewsCategories(false);
$allNews = $conn->query("SELECT * FROM news ORDER BY created_at DESC");
$showAllTabSetting = '1';
if ($rAll = @$conn->query("SELECT setting_value FROM settings WHERE setting_key='show_news_all_tab' LIMIT 1")) {
    if ($rowAll = $rAll->fetch_assoc()) $showAllTabSetting = $rowAll['setting_value'];
}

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

<!-- Add / Edit News Section -->
<div class="admin-form-card mb-4" id="newsFormCard">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-plus-circle me-2"></i><span id="newsFormHeading">Add News &amp; Updates</span></h4>
            <p class="text-muted small mb-0">Publish or edit news articles, announcements, and events in 3 languages.</p>
        </div>
        <button type="button" id="btnAutoTranslateNews" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" style="border-radius:10px;">
            <i class="fas fa-sparkles me-1"></i> Auto-Translate Title &amp; Content
        </button>
    </div>

    <div id="newsEditBanner" class="alert alert-warning d-none justify-content-between align-items-center py-2 px-3 mb-3" style="border-radius:10px;">
        <span><i class="fas fa-pen me-2"></i><strong>Editing News #<span id="editNum">0</span></strong></span>
        <button type="button" id="btnCancelNewsEdit" class="btn btn-sm btn-outline-dark" style="border-radius:8px;">Cancel Edit</button>
    </div>

    <form method="POST" action="news-updates.php" enctype="multipart/form-data" id="newsCrudForm">
        <?= csrf_field() ?>
        <input type="hidden" name="save_news_item" value="1">
        <input type="hidden" name="news_edit_id" id="newsEditId" value="0">
        <input type="hidden" name="existing_news_image" id="existingNewsImage" value="">
        <input type="hidden" name="existing_news_attachment" id="existingNewsAtt" value="">
        <input type="hidden" name="existing_news_attachment_name" id="existingNewsAttName" value="">
        <input type="hidden" name="existing_news_attachment_size" id="existingNewsAttSize" value="0">

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Title (English)</label>
                <input type="text" class="form-control" name="news_title" id="newsTitleEn" placeholder="Enter English title...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Title (Sinhala)</label>
                <input type="text" class="form-control" name="news_title_si" id="newsTitleSi" placeholder="සිංහල ශීර්ෂය...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Title (Tamil)</label>
                <input type="text" class="form-control" name="news_title_ta" id="newsTitleTa" placeholder="தமிழ் தலைப்பு...">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (English)</label>
                <textarea class="form-control" name="news_content" id="newsContentEn" rows="3" placeholder="English details..."></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (Sinhala)</label>
                <textarea class="form-control" name="news_content_si" id="newsContentSi" rows="3" placeholder="සිංහල විස්තරය..."></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (Tamil)</label>
                <textarea class="form-control" name="news_content_ta" id="newsContentTa" rows="3" placeholder="தமிழ் விவரம்..."></textarea>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Category</label>
                <select class="form-select" name="news_category" id="newsCategory">
                    <?php foreach ($newsCategoriesList as $nc): ?>
                    <option value="<?= htmlspecialchars($nc['slug']) ?>">
                        <?= htmlspecialchars($nc['name_en']) ?><?= !empty($nc['name_si']) ? ' (' . htmlspecialchars($nc['name_si']) . ')' : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Status</label>
                <select class="form-select" name="news_status" id="newsStatus">
                    <option value="1">Active (Visible)</option>
                    <option value="0">Hidden</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Featured Image</label>
                <input type="file" class="form-control" name="news_image" accept="image/*">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">PDF / Document</label>
                <input type="file" class="form-control" name="news_attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar">
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
                    <i class="fas fa-save me-2"></i><span id="newsSubmitLabel">Publish News</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- All News Glassmorphic CRUD Table -->
<div class="admin-table">
    <div class="py-3 px-1 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0" style="color:#6b1423;">Published News</h5>
            <span class="badge bg-light text-dark border" id="newsCountBadge">0</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width:240px;">
                <span class="input-group-text bg-white bg-opacity-75"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="newsSearch" class="form-control bg-white bg-opacity-75" placeholder="Search title...">
            </div>
            <select id="newsCatFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:140px;">
                <option value="all">All Categories</option>
                <?php foreach ($newsCategoriesList as $nc): ?>
                <option value="<?= htmlspecialchars($nc['slug']) ?>"><?= htmlspecialchars($nc['name_en']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="newsStFilter" class="form-select form-select-sm bg-white bg-opacity-75" style="width:125px;">
                <option value="all">All Status</option>
                <option value="1">Active</option>
                <option value="0">Hidden</option>
            </select>
        </div>
    </div>
    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0" id="newsCrudTable">
            <thead>
                <tr>
                    <th style="width:55px;">#</th>
                    <th style="width:70px;">IMAGE</th>
                    <th>TITLE</th>
                    <th style="width:125px;">CATEGORY</th>
                    <th style="width:100px;">STATUS</th>
                    <th style="width:115px;">DATE</th>
                    <th style="width:210px;">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($allNews && $allNews->num_rows > 0): ?>
                <?php $i=1; while ($row = $allNews->fetch_assoc()): ?>
                <?php $isActive = (int)($row['status'] ?? 1) === 1; ?>
                <tr class="news-crud-row"
                    data-cat="<?= htmlspecialchars((string)$row['category']) ?>"
                    data-status="<?= $isActive ? '1' : '0' ?>"
                    data-search="<?= htmlspecialchars(mb_strtolower(($row['title'] ?? '') . ' ' . ($row['title_si'] ?? '') . ' ' . ($row['title_ta'] ?? '')), ENT_QUOTES) ?>">
                    <td class="fw-bold">#<?= $i++ ?></td>
                    <td>
                        <?php if (!empty($row['image'])): ?>
                        <img src="../uploads/news/<?= htmlspecialchars($row['image']) ?>" alt="" style="width:46px;height:36px;object-fit:cover;border-radius:8px;border:1px solid rgba(0,0,0,0.08);" onerror="this.style.display='none'">
                        <?php else: ?>
                        <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="line-height:1.45;">
                        <?php
                            $curLang = defined('ADMIN_LANG') ? ADMIN_LANG : 'en';
                            $displayTitle = (string)$row['title'];
                            if ($curLang === 'si' && !empty($row['title_si'])) {
                                $displayTitle = (string)$row['title_si'];
                            } elseif ($curLang === 'ta' && !empty($row['title_ta'])) {
                                $displayTitle = (string)$row['title_ta'];
                            }
                        ?>
                        <div class="fw-semibold text-dark js-news-row-title"><?= htmlspecialchars($displayTitle) ?></div>
                        <?php $att = newsAttachment($row); if ($att): $attMeta = attachmentMeta($att['ext']); ?>
                        <span class="badge bg-light text-dark border mt-1" style="font-size:10.5px;">
                            <i class="<?= htmlspecialchars($attMeta['icon']) ?>" style="color:<?= htmlspecialchars($attMeta['color']) ?>"></i>
                            <?= htmlspecialchars($attMeta['label']) ?>
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge rounded-pill px-2 py-1" style="background:rgba(107,20,35,0.10);color:#6b1423;font-size:11px;text-transform:uppercase;">
                            <?= htmlspecialchars((string)$row['category']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-semibold <?= $isActive ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>" style="font-size:11px;">
                            <?= $isActive ? 'ACTIVE' : 'HIDDEN' ?>
                        </span>
                    </td>
                    <td class="small"><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm fw-semibold js-edit-news"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-title="<?= htmlspecialchars((string)$row['title'], ENT_QUOTES) ?>"
                                    data-title-si="<?= htmlspecialchars((string)($row['title_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-title-ta="<?= htmlspecialchars((string)($row['title_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-content="<?= htmlspecialchars((string)($row['content'] ?? ''), ENT_QUOTES) ?>"
                                    data-content-si="<?= htmlspecialchars((string)($row['content_si'] ?? ''), ENT_QUOTES) ?>"
                                    data-content-ta="<?= htmlspecialchars((string)($row['content_ta'] ?? ''), ENT_QUOTES) ?>"
                                    data-category="<?= htmlspecialchars((string)$row['category'], ENT_QUOTES) ?>"
                                    data-status="<?= (int)$row['status'] ?>"
                                    data-image="<?= htmlspecialchars((string)($row['image'] ?? ''), ENT_QUOTES) ?>"
                                    data-att="<?= htmlspecialchars((string)($row['attachment'] ?? ''), ENT_QUOTES) ?>"
                                    data-att-name="<?= htmlspecialchars((string)($row['attachment_name'] ?? ''), ENT_QUOTES) ?>"
                                    data-att-size="<?= (int)($row['attachment_size'] ?? 0) ?>"
                                    style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Edit
                            </button>
                            <a href="news-updates.php?toggle=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                <?= $isActive ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="news-updates.php?delete=<?= (int)$row['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               onclick="return confirm('Delete this news item?');"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.20);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No news added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Public News Page Category Filter Tabs Manager -->
<div class="admin-form-card mt-4 mb-4" id="newsCatCard">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-tags me-2"></i><span id="catFormHeading">News Page Category Filter Tabs</span></h5>
            <p class="text-muted small mb-0">Manage the category filter buttons shown on the public News &amp; Announcements page (e.g. All / News / Announcements / Events).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="news-updates.php?toggle_all_tab=1" class="btn btn-sm fw-semibold <?= $showAllTabSetting === '1' ? 'btn-outline-success' : 'btn-outline-secondary' ?>" style="border-radius:10px;">
                <i class="fas fa-eye<?= $showAllTabSetting === '1' ? '' : '-slash' ?> me-1"></i>
                "All" Tab: <?= $showAllTabSetting === '1' ? 'Visible' : 'Hidden' ?>
            </a>
            <button type="button" id="btnAutoTranslateCat" class="btn btn-primary btn-sm px-3 fw-semibold" style="border-radius:10px;">
                <i class="fas fa-sparkles me-1"></i> Auto-Translate Category
            </button>
        </div>
    </div>

    <div id="catEditBanner" class="alert alert-warning d-none justify-content-between align-items-center py-2 px-3 mb-3" style="border-radius:10px;">
        <span><i class="fas fa-pen me-2"></i><strong>Editing Category #<span id="catEditNum">0</span></strong></span>
        <button type="button" id="btnCancelCatEdit" class="btn btn-sm btn-outline-dark" style="border-radius:8px;">Cancel Edit</button>
    </div>

    <form method="POST" action="news-updates.php" id="newsCatForm" class="row g-3 mb-4">
        <?= csrf_field() ?>
        <input type="hidden" name="save_news_cat" value="1">
        <input type="hidden" name="cat_edit_id" id="catEditId" value="0">

        <div class="col-md-3">
            <label class="form-label fw-semibold small">Name (English)</label>
            <input type="text" class="form-control" name="cat_name_en" id="catNameEn" placeholder="e.g. News" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold small">Name (Sinhala)</label>
            <input type="text" class="form-control" name="cat_name_si" id="catNameSi" placeholder="උදා: පුවත්">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold small">Name (Tamil)</label>
            <input type="text" class="form-control" name="cat_name_ta" id="catNameTa" placeholder="உதா: செய்திகள்">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold small">Slug (Key)</label>
            <input type="text" class="form-control" name="cat_slug" id="catSlug" placeholder="e.g. news" required>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-semibold small">Order</label>
            <input type="number" class="form-control" name="cat_sort_order" id="catSortOrder" value="1">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold small">Status</label>
            <select class="form-select" name="cat_status" id="catStatus">
                <option value="1">Active (Visible)</option>
                <option value="0">Hidden</option>
            </select>
        </div>
        <div class="col-md-7 d-flex align-items-end">
            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
                <i class="fas fa-save me-2"></i><span id="catSubmitLabel">Save Category</span>
            </button>
        </div>
    </form>

    <div class="table-responsive" style="border:1px solid rgba(107,20,35,0.10);border-radius:14px;">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:55px;">#</th>
                    <th>SLUG</th>
                    <th>ENGLISH</th>
                    <th>SINHALA</th>
                    <th>TAMIL</th>
                    <th style="width:80px;">ORDER</th>
                    <th style="width:100px;">STATUS</th>
                    <th style="width:210px;">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($newsCategoriesList)): ?>
                <?php $ci = 1; foreach ($newsCategoriesList as $cat): ?>
                <?php $catActive = (int)$cat['status'] === 1; ?>
                <tr>
                    <td class="fw-bold">#<?= $ci++ ?></td>
                    <td><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                    <td class="fw-semibold"><?= htmlspecialchars($cat['name_en']) ?></td>
                    <td><?= htmlspecialchars($cat['name_si']) ?></td>
                    <td><?= htmlspecialchars($cat['name_ta']) ?></td>
                    <td><?= (int)$cat['sort_order'] ?></td>
                    <td>
                        <span class="badge rounded-pill px-3 py-2 fw-semibold <?= $catActive ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>" style="font-size:11px;">
                            <?= $catActive ? 'ACTIVE' : 'HIDDEN' ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm fw-semibold js-edit-cat"
                                    data-id="<?= (int)$cat['id'] ?>"
                                    data-slug="<?= htmlspecialchars($cat['slug'], ENT_QUOTES) ?>"
                                    data-en="<?= htmlspecialchars($cat['name_en'], ENT_QUOTES) ?>"
                                    data-si="<?= htmlspecialchars($cat['name_si'], ENT_QUOTES) ?>"
                                    data-ta="<?= htmlspecialchars($cat['name_ta'], ENT_QUOTES) ?>"
                                    data-order="<?= (int)$cat['sort_order'] ?>"
                                    data-status="<?= (int)$cat['status'] ?>"
                                    style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Edit
                            </button>
                            <a href="news-updates.php?toggle_cat=<?= (int)$cat['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               style="background:rgba(107,20,35,0.09);color:#6b1423;border:1px solid rgba(107,20,35,0.16);border-radius:8px;padding:4px 10px;font-size:12px;">
                                <?= $catActive ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="news-updates.php?delete_cat=<?= (int)$cat['id'] ?>"
                               class="btn btn-sm fw-semibold"
                               onclick="return confirm('Delete this category tab?');"
                               style="background:rgba(220,38,38,0.10);color:#b91c1c;border:1px solid rgba(220,38,38,0.20);border-radius:8px;padding:4px 10px;font-size:12px;">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No categories configured.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const editId = document.getElementById('newsEditId');
    const editBanner = document.getElementById('newsEditBanner');
    const editNum = document.getElementById('editNum');
    const heading = document.getElementById('newsFormHeading');
    const submitLbl = document.getElementById('newsSubmitLabel');

    const titleFields = {
        en: document.getElementById('newsTitleEn'),
        si: document.getElementById('newsTitleSi'),
        ta: document.getElementById('newsTitleTa')
    };
    const contentFields = {
        en: document.getElementById('newsContentEn'),
        si: document.getElementById('newsContentSi'),
        ta: document.getElementById('newsContentTa')
    };

    function resetForm() {
        editId.value = '0';
        document.getElementById('newsCrudForm').reset();
        document.getElementById('existingNewsImage').value = '';
        document.getElementById('existingNewsAtt').value = '';
        document.getElementById('existingNewsAttName').value = '';
        document.getElementById('existingNewsAttSize').value = '0';
        editBanner.classList.add('d-none');
        editBanner.classList.remove('d-flex');
        heading.textContent = 'Add News & Updates';
        submitLbl.textContent = 'Publish News';
    }

    document.querySelectorAll('.js-edit-news').forEach(btn => {
        btn.addEventListener('click', () => {
            editId.value = btn.dataset.id;
            titleFields.en.value = btn.dataset.title || '';
            titleFields.si.value = btn.dataset.titleSi || '';
            titleFields.ta.value = btn.dataset.titleTa || '';
            contentFields.en.value = btn.dataset.content || '';
            contentFields.si.value = btn.dataset.contentSi || '';
            contentFields.ta.value = btn.dataset.contentTa || '';
            document.getElementById('newsCategory').value = btn.dataset.category || 'news';
            document.getElementById('newsStatus').value = btn.dataset.status || '1';
            document.getElementById('existingNewsImage').value = btn.dataset.image || '';
            document.getElementById('existingNewsAtt').value = btn.dataset.att || '';
            document.getElementById('existingNewsAttName').value = btn.dataset.attName || '';
            document.getElementById('existingNewsAttSize').value = btn.dataset.attSize || '0';

            editNum.textContent = btn.dataset.id;
            editBanner.classList.remove('d-none');
            editBanner.classList.add('d-flex');
            heading.textContent = 'Edit News & Updates';
            submitLbl.textContent = 'Update News';
            document.getElementById('newsFormCard').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    document.getElementById('btnCancelNewsEdit')?.addEventListener('click', resetForm);

    async function tr(text, sl, tl) {
        if (!text.trim()) return '';
        const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${tl}&dt=t&q=${encodeURIComponent(text)}`;
        const res = await fetch(url);
        if (!res.ok) throw new Error('Translation failed');
        const data = await res.json();
        return Array.isArray(data?.[0]) ? data[0].map(p => p[0] || '').join('') : text;
    }

    document.getElementById('btnAutoTranslateNews')?.addEventListener('click', async function () {
        const srcTitle = ['en', 'si', 'ta'].find(k => (titleFields[k].value || '').trim() !== '');
        const srcContent = ['en', 'si', 'ta'].find(k => (contentFields[k].value || '').trim() !== '');
        if (!srcTitle && !srcContent) {
            alert('Please type a title or content in at least one language first.');
            return;
        }
        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
        try {
            if (srcTitle) {
                const tText = titleFields[srcTitle].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcTitle).map(async k => {
                    titleFields[k].value = await tr(tText, srcTitle, k);
                }));
            }
            if (srcContent) {
                const cText = contentFields[srcContent].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== srcContent).map(async k => {
                    contentFields[k].value = await tr(cText, srcContent, k);
                }));
            }
        } catch (e) {
            alert('Auto-translate requires an active internet connection.');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    // Dynamic Search & Filters
    const searchEl = document.getElementById('newsSearch');
    const catEl = document.getElementById('newsCatFilter');
    const stEl = document.getElementById('newsStFilter');
    const rows = Array.from(document.querySelectorAll('#newsCrudTable tbody tr.news-crud-row'));
    const countEl = document.getElementById('newsCountBadge');

    function filterNews() {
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

    searchEl?.addEventListener('input', filterNews);
    catEl?.addEventListener('change', filterNews);
    stEl?.addEventListener('change', filterNews);
    filterNews();

    // Auto-normalize legacy row titles that don't match selected admin language
    const curAdminLang = <?= json_encode(defined('ADMIN_LANG') ? ADMIN_LANG : 'en') ?>;
    document.querySelectorAll('.js-news-row-title').forEach(async (el) => {
        const txt = (el.textContent || '').trim();
        if (!txt) return;
        const hasSiTa = /[\u0D80-\u0DFF\u0B80-\u0BFF]/.test(txt);
        const hasEn = /[A-Za-z]{3,}/.test(txt);
        let needsTr = false;
        let sl = 'auto';
        if (curAdminLang === 'en' && hasSiTa && !hasEn) { needsTr = true; sl = 'si'; }
        else if (curAdminLang === 'si' && !hasSiTa && hasEn) { needsTr = true; sl = 'en'; }
        else if (curAdminLang === 'ta' && !/[\u0B80-\u0BFF]/.test(txt)) { needsTr = true; sl = 'auto'; }
        if (!needsTr) return;
        try {
            const key = `news_row_tr_${curAdminLang}_${txt}`;
            const cached = sessionStorage.getItem(key);
            if (cached) { el.textContent = cached; return; }
            const translated = await tr(txt, sl, curAdminLang);
            if (translated) {
                sessionStorage.setItem(key, translated);
                el.textContent = translated;
            }
        } catch (e) {}
    });

    // Category Filter Tabs Manager JS
    const catEditId = document.getElementById('catEditId');
    const catBanner = document.getElementById('catEditBanner');
    const catEditNum = document.getElementById('catEditNum');
    const catSubmitLbl = document.getElementById('catSubmitLabel');
    const catFields = {
        en: document.getElementById('catNameEn'),
        si: document.getElementById('catNameSi'),
        ta: document.getElementById('catNameTa')
    };

    document.querySelectorAll('.js-edit-cat').forEach(btn => {
        btn.addEventListener('click', () => {
            catEditId.value = btn.dataset.id;
            catFields.en.value = btn.dataset.en || '';
            catFields.si.value = btn.dataset.si || '';
            catFields.ta.value = btn.dataset.ta || '';
            document.getElementById('catSlug').value = btn.dataset.slug || '';
            document.getElementById('catSortOrder').value = btn.dataset.order || '0';
            document.getElementById('catStatus').value = btn.dataset.status || '1';
            catEditNum.textContent = btn.dataset.id;
            catBanner.classList.remove('d-none');
            catBanner.classList.add('d-flex');
            catSubmitLbl.textContent = 'Update Category';
            document.getElementById('newsCatCard').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    document.getElementById('btnCancelCatEdit')?.addEventListener('click', () => {
        catEditId.value = '0';
        document.getElementById('newsCatForm').reset();
        catBanner.classList.add('d-none');
        catBanner.classList.remove('d-flex');
        catSubmitLbl.textContent = 'Save Category';
    });

    document.getElementById('btnAutoTranslateCat')?.addEventListener('click', async function () {
        const src = ['en', 'si', 'ta'].find(k => (catFields[k].value || '').trim() !== '');
        if (!src) { alert('Enter a category name in at least one language first.'); return; }
        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
        try {
            const text = catFields[src].value.trim();
            await Promise.all(['en', 'si', 'ta'].filter(k => k !== src).map(async k => {
                catFields[k].value = await tr(text, src, k);
            }));
        } catch (e) {
            alert('Auto-translate requires an active internet connection.');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
