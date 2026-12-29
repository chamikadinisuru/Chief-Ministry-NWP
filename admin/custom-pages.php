<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$pageTitle = 'Page Manager';
$msg    = '';
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

// Ensure Tamil columns exist on custom_pages and pages
$chkCpTa = @$conn->query("SHOW COLUMNS FROM custom_pages LIKE 'title_ta'");
if ($chkCpTa && $chkCpTa->num_rows === 0) {
    @$conn->query("ALTER TABLE custom_pages ADD COLUMN title_ta VARCHAR(255) NULL AFTER title_si, ADD COLUMN content_ta LONGTEXT NULL AFTER content_si");
}
$chkPgTa = @$conn->query("SHOW COLUMNS FROM pages LIKE 'title_ta'");
if ($chkPgTa && $chkPgTa->num_rows === 0) {
    @$conn->query("ALTER TABLE pages ADD COLUMN title_ta VARCHAR(255) NULL AFTER title_si, ADD COLUMN content_ta LONGTEXT NULL AFTER content_si");
}

function cpPlain($val) {
    $s = str_ireplace(['<br>', '<br/>', '<br />', '</p>', '</li>'], ["\n", "\n", "\n", "\n", "\n"], (string)$val);
    return trim(html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8'));
}

// ── SAVE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_page'])) {

    $title_en      = $conn->real_escape_string(trim($_POST['title_en'] ?? ''));
    $title_si      = $conn->real_escape_string(trim($_POST['title_si'] ?? ''));
    $title_ta      = $conn->real_escape_string(trim($_POST['title_ta'] ?? ''));
    $content_en    = $conn->real_escape_string($_POST['content_en'] ?? '');
    $content_si    = $conn->real_escape_string($_POST['content_si'] ?? '');
    $content_ta    = $conn->real_escape_string($_POST['content_ta'] ?? '');
    $show_in_menu  = (int)($_POST['show_in_menu'] ?? 1);
    $menu_parent   = $conn->real_escape_string($_POST['menu_parent'] ?? 'none');
    $menu_order    = (int)($_POST['menu_order'] ?? 0);
    $menu_icon     = $conn->real_escape_string($_POST['menu_icon'] ?? 'fas fa-file-alt');
    $status        = (int)($_POST['status'] ?? 1);

    // Slug: use custom if provided, else auto-generate from title
    $slugRaw = trim($_POST['slug'] ?? '');
    $slug    = $slugRaw !== '' ? makeSlug($slugRaw) : makeSlug($title_en);
    $slug    = $conn->real_escape_string($slug);

    // Banner image upload via PHP GD
    $banner_img = $conn->real_escape_string($_POST['existing_banner'] ?? '');
    if (!empty($_FILES['banner_img']['name'])) {
        $up = safe_image_upload($_FILES['banner_img'], '../uploads', 'page_banner_', 8 * 1024 * 1024);
        if ($up['path']) {
            $banner_img = $conn->real_escape_string('uploads/' . $up['path']);
        }
    }

    if ($id > 0) {
        // Update - keep slug unique unless changed
        $existing = getCustomPageById($id);
        if ($existing && $existing['slug'] !== $slug) {
            // check slug not taken by another page
            $chk = $conn->query("SELECT id FROM custom_pages WHERE slug='$slug' AND id!=$id");
            if ($chk && $chk->num_rows > 0) $slug = $slug . '-' . $id;
        }
        $conn->query("UPDATE custom_pages SET
            title_en='$title_en', title_si='$title_si', title_ta='$title_ta', slug='$slug',
            content_en='$content_en', content_si='$content_si', content_ta='$content_ta',
            banner_img='$banner_img',
            show_in_menu=$show_in_menu, menu_parent='$menu_parent',
            menu_order=$menu_order, menu_icon='$menu_icon', status=$status
            WHERE id=$id");
        $msg = 'success:Page updated successfully!';
    } else {
        // ensure slug unique
        $chk = $conn->query("SELECT id FROM custom_pages WHERE slug='$slug'");
        if ($chk && $chk->num_rows > 0) $slug .= '-' . time();
        $conn->query("INSERT INTO custom_pages
            (title_en,title_si,title_ta,slug,content_en,content_si,content_ta,banner_img,
             show_in_menu,menu_parent,menu_order,menu_icon,status)
            VALUES
            ('$title_en','$title_si','$title_ta','$slug','$content_en','$content_si','$content_ta','$banner_img',
             $show_in_menu,'$menu_parent',$menu_order,'$menu_icon',$status)");
        $msg = 'success:Page created! It will appear in the menu automatically.';
    }
    $action = 'list';
}

// ── DELETE ────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    $conn->query("DELETE FROM custom_pages WHERE id=$id");
    $msg = 'success:Page deleted.';
    $action = 'list';
}

// ── TOGGLE STATUS ──────────────────────────────────────
if ($action === 'toggle' && $id > 0) {
    $conn->query("UPDATE custom_pages SET status = 1-status WHERE id=$id");
    $action = 'list';
}
if ($action === 'toggle-menu' && $id > 0) {
    $conn->query("UPDATE custom_pages SET show_in_menu = 1-show_in_menu WHERE id=$id");
    $action = 'list';
}

// ── STATIC PAGE SAVE (About, Vision, CM Message) ─────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_static_page'])) {
    $spId      = (int)($_POST['static_page_id'] ?? 0);
    $title     = $conn->real_escape_string($_POST['title']    ?? '');
    $title_si  = $conn->real_escape_string($_POST['title_si'] ?? '');
    $title_ta  = $conn->real_escape_string($_POST['title_ta'] ?? '');
    $content   = $conn->real_escape_string($_POST['content']  ?? '');
    $content_si= $conn->real_escape_string($_POST['content_si'] ?? '');
    $content_ta= $conn->real_escape_string($_POST['content_ta'] ?? '');
    $status    = (int)($_POST['status'] ?? 1);
    if ($spId > 0) {
        $conn->query("UPDATE pages SET title='$title', title_si='$title_si', title_ta='$title_ta', content='$content', content_si='$content_si', content_ta='$content_ta', status=$status WHERE id=$spId");
        $msg = 'success:Static page updated successfully!';
    }
    $action = 'list';
}

// ── EDIT STATIC PAGE ──────────────────────────────────
$editStaticPage = null;
if ($action === 'edit-static' && $id > 0) {
    $r = $conn->query("SELECT * FROM pages WHERE id=$id");
    if ($r) $editStaticPage = $r->fetch_assoc();
}

// ── EDIT DATA ─────────────────────────────────────────
$editPage = null;
if (($action === 'edit') && $id > 0) {
    $editPage = getCustomPageById($id);
}

// Get static pages too
$staticPages = [];
$sr = $conn->query("SELECT * FROM pages ORDER BY id ASC");
if ($sr) while ($row = $sr->fetch_assoc()) $staticPages[] = $row;

$allPages = getAllCustomPages();

// Parent options (top-level menu items for nesting)
$parentOptions = [
    'none'          => '— Top Level —',
    'about'         => 'About (dropdown)',
    'custom'        => 'Custom dropdown...',
];

// Icon presets
$iconPresets = [
    'fas fa-file-alt'       => 'Document',
    'fas fa-landmark'       => 'Landmark',
    'fas fa-university'     => 'University',
    'fas fa-leaf'           => 'Nature',
    'fas fa-users'          => 'People',
    'fas fa-gavel'          => 'Legal',
    'fas fa-road'           => 'Roads',
    'fas fa-tractor'        => 'Agriculture',
    'fas fa-heartbeat'      => 'Health',
    'fas fa-graduation-cap' => 'Education',
    'fas fa-chart-bar'      => 'Statistics',
    'fas fa-briefcase'      => 'Business',
    'fas fa-shield-alt'     => 'Security',
    'fas fa-globe'          => 'Global',
    'fas fa-camera'         => 'Camera',
    'fas fa-book'           => 'Book',
    'fas fa-handshake'      => 'Partnership',
    'fas fa-star'           => 'Star',
    'fas fa-map-marked-alt' => 'Map',
    'fas fa-phone'          => 'Phone',
];

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<?php [$type,$text] = explode(':',$msg,2); ?>
<div class="alert alert-<?= $type==='success'?'success':'danger' ?> alert-dismissible fade show">
    <?= htmlspecialchars($text) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- ═══════════════ ADD / EDIT FORM ═══════════════ -->
<?php if ($action === 'add' || $action === 'edit'): ?>

<div class="admin-form-card">
    <h5 class="fw-bold mb-4">
        <i class="fas fa-<?= $action==='add'?'plus':'edit' ?> me-2"></i>
        <?= $action==='add' ? 'Create New Page' : 'Edit Page: '.htmlspecialchars($editPage['title_en']??'') ?>
    </h5>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="existing_banner" value="<?= htmlspecialchars($editPage['banner_img']??'') ?>">

        <div class="row g-3">

            <!-- Titles -->
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Page Title (English) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="title_en" required
                       id="titleInput"
                       value="<?= htmlspecialchars($editPage['title_en']??'') ?>"
                       placeholder="e.g. Provincial Administration">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Page Title (Sinhala)</label>
                <input type="text" class="form-control" name="title_si"
                       value="<?= htmlspecialchars($editPage['title_si']??'') ?>"
                       placeholder="පළාත් පරිපාලනය...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Page Title (Tamil)</label>
                <input type="text" class="form-control" name="title_ta"
                       value="<?= htmlspecialchars($editPage['title_ta']??'') ?>"
                       placeholder="மாகாண நிர்வாகம்...">
            </div>

            <!-- Slug -->
            <div class="col-md-6">
                <label class="form-label fw-semibold">
                    URL Slug
                    <small class="text-muted fw-normal">(auto-generated from title)</small>
                </label>
                <div class="input-group">
                    <span class="input-group-text text-muted" style="font-size:12px;">page/</span>
                    <input type="text" class="form-control" name="slug" id="slugInput"
                           value="<?= htmlspecialchars($editPage['slug']??'') ?>"
                           placeholder="provincial-administration">
                </div>
                <small class="text-muted">URL: <code>page-view.php?slug=<span id="slugPreview"><?= htmlspecialchars($editPage['slug']??'your-slug') ?></span></code></small>
            </div>

            <!-- Banner -->
            <div class="col-md-6">
                <label class="form-label fw-semibold">Page Banner Image <small class="text-muted">(optional)</small></label>
                <input type="file" class="form-control" name="banner_img" accept="image/*" id="bannerInput">
                <?php if (!empty($editPage['banner_img'])): ?>
                <div class="mt-1">
                    <img src="../<?= htmlspecialchars($editPage['banner_img']) ?>" height="40" class="rounded"
                         onerror="this.style.display='none'">
                </div>
                <?php endif; ?>
                <div id="bannerPreview" class="mt-1"></div>
            </div>

            <!-- Content EN -->
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (English)</label>
                <textarea class="form-control js-autogrow" name="content_en" id="contentEn"
                          rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars(cpPlain($editPage['content_en']??'')) ?></textarea>
            </div>

            <!-- Content SI -->
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (Sinhala)</label>
                <textarea class="form-control js-autogrow" name="content_si" id="contentSi"
                          rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars(cpPlain($editPage['content_si']??'')) ?></textarea>
            </div>

            <!-- Content TA -->
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (Tamil)</label>
                <textarea class="form-control js-autogrow" name="content_ta" id="contentTa"
                          rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars(cpPlain($editPage['content_ta']??'')) ?></textarea>
            </div>

            <hr class="col-12">
            <h6 class="col-12 fw-bold text-primary mb-0">
                <i class="fas fa-bars me-2"></i>Menu Settings
            </h6>

            <!-- Show in menu -->
            <div class="col-md-3">
                <label class="form-label fw-semibold">Show in Menu?</label>
                <select class="form-select" name="show_in_menu">
                    <option value="1" <?= ($editPage['show_in_menu']??1)==1?'selected':'' ?>>✅ Yes - Show in menu</option>
                    <option value="0" <?= ($editPage['show_in_menu']??1)==0?'selected':'' ?>>❌ No - Hide from menu</option>
                </select>
            </div>

            <!-- Menu parent -->
            <div class="col-md-3">
                <label class="form-label fw-semibold">Menu Position</label>
                <select class="form-select" name="menu_parent">
                    <option value="none"  <?= ($editPage['menu_parent']??'none')==='none'  ?'selected':'' ?>>— Top Level (own button)</option>
                    <option value="about" <?= ($editPage['menu_parent']??'')==='about' ?'selected':'' ?>>Under "About" dropdown</option>
                </select>
                <small class="text-muted">Top Level = own menu button. Under About = inside About dropdown.</small>
            </div>

            <!-- Icon -->
            <div class="col-md-3">
                <label class="form-label fw-semibold">Menu Icon</label>
                <select class="form-select" name="menu_icon" id="iconSelect">
                    <?php foreach($iconPresets as $cls=>$lbl): ?>
                    <option value="<?= $cls ?>" <?= ($editPage['menu_icon']??'fas fa-file-alt')===$cls?'selected':'' ?>>
                        <?= $lbl ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="mt-1">
                    <span id="iconPreview" style="font-size:1.4rem;color:#0a3d6b;">
                        <i class="<?= htmlspecialchars($editPage['menu_icon']??'fas fa-file-alt') ?>"></i>
                    </span>
                    <small class="text-muted ms-2">Preview</small>
                </div>
            </div>

            <!-- Order -->
            <div class="col-md-1">
                <label class="form-label fw-semibold">Order</label>
                <input type="number" class="form-control" name="menu_order" min="0"
                       value="<?= htmlspecialchars($editPage['menu_order']??10) ?>">
                <small class="text-muted">Lower = first</small>
            </div>

            <!-- Status -->
            <div class="col-md-2">
                <label class="form-label fw-semibold">Status</label>
                <select class="form-select" name="status">
                    <option value="1" <?= ($editPage['status']??1)==1?'selected':'' ?>>Active</option>
                    <option value="0" <?= ($editPage['status']??1)==0?'selected':'' ?>>Draft</option>
                </select>
            </div>

            <div class="col-12">
                <button type="submit" name="save_page" class="btn btn-primary px-4">
                    <i class="fas fa-save me-1"></i>
                    <?= $action==='add' ? 'Create Page' : 'Update Page' ?>
                </button>
                <a href="custom-pages.php" class="btn btn-secondary ms-2">Cancel</a>

                <?php if ($action==='edit' && !empty($editPage['slug'])): ?>
                <a href="../pages/page-view.php?slug=<?= urlencode($editPage['slug']) ?>"
                   target="_blank" class="btn btn-outline-success ms-2">
                    <i class="fas fa-eye me-1"></i>Preview Page
                </a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<script>
// Auto-generate slug from title
const titleInput = document.getElementById('titleInput');
const slugInput  = document.getElementById('slugInput');
const slugPrev   = document.getElementById('slugPreview');

<?php if($action==='add'): ?>
titleInput.addEventListener('input', function(){
    const s = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g,'').trim().replace(/\s+/g,'-');
    slugInput.value = s;
    if(slugPrev) slugPrev.textContent = s || 'your-slug';
});
<?php endif; ?>

slugInput.addEventListener('input', function(){
    if(slugPrev) slugPrev.textContent = this.value || 'your-slug';
});

// Icon preview
document.getElementById('iconSelect')?.addEventListener('change', function(){
    document.getElementById('iconPreview').innerHTML = `<i class="${this.value}"></i>`;
});

// Banner preview
document.getElementById('bannerInput')?.addEventListener('change', function(){
    const p = document.getElementById('bannerPreview');
    if(this.files[0]){
        const r=new FileReader();
        r.onload=e=>{ p.innerHTML=`<img src="${e.target.result}" height="50" class="rounded mt-1">`; };
        r.readAsDataURL(this.files[0]);
    }
});
</script>

<!-- ═══════════════ LIST VIEW ═══════════════ -->
<?php else: ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <p class="text-muted mb-0 small">
            <i class="fas fa-info-circle me-1"></i>
            Pages with "Show in Menu = Yes" automatically appear in the website navigation bar.
        </p>
    </div>
    <a href="custom-pages.php?action=add" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i>Create New Page
    </a>
</div>

<!-- ① STATIC PAGES (About, Vision, CM Message) -->
<div class="admin-form-card mb-4">
    <h5 class="fw-bold mb-3">
        <i class="fas fa-lock me-2 text-secondary"></i>Built-in Pages
        <small class="text-muted fw-normal fs-6 ms-2">(About, Vision & Mission, Governor's Message)</small>
    </h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background:#f8f9fa;">
                <tr>
                    <th>Page Name</th>
                    <th>Key</th>
                    <th>Status</th>
                    <th>Last Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staticPages as $sp): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($sp['title']) ?></td>
                    <td><code class="text-primary"><?= htmlspecialchars($sp['page_key']) ?></code></td>
                    <td><span class="badge badge-status-<?= $sp['status'] ?>"><?= $sp['status']?'Active':'Inactive' ?></span></td>
                    <td class="text-muted small"><?= date('M j, Y', strtotime($sp['updated_at'])) ?></td>
                    <td>
                        <a href="custom-pages.php?action=edit-static&id=<?= $sp['id'] ?>"
                           class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit me-1"></i>Edit Content
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ② CUSTOM PAGES -->
<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="fw-bold mb-0">
        <i class="fas fa-file-alt me-2 text-primary"></i>Custom Pages
    </h5>
    <a href="custom-pages.php?action=add" class="btn btn-primary btn-sm">
        <i class="fas fa-plus me-1"></i>Add New Page
    </a>
</div>

<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Icon</th>
                    <th>Title</th>
                    <th>Slug / URL</th>
                    <th>Menu</th>
                    <th>Position</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($allPages)): ?>
                <?php foreach ($allPages as $pg): ?>
                <tr>
                    <td class="text-muted"><?= $pg['menu_order'] ?></td>
                    <td>
                        <div style="width:32px;height:32px;background:#0a3d6b;border-radius:6px;display:flex;align-items:center;justify-content:center;color:white;font-size:14px;">
                            <i class="<?= htmlspecialchars($pg['menu_icon']) ?>"></i>
                        </div>
                    </td>
                    <td>
                        <div class="fw-semibold"><?= htmlspecialchars($pg['title_en']) ?></div>
                        <?php if($pg['title_si']): ?>
                        <small class="text-muted" style="font-family:'Noto Sans Sinhala',sans-serif"><?= htmlspecialchars($pg['title_si']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="../pages/page-view.php?slug=<?= urlencode($pg['slug']) ?>"
                           target="_blank" class="text-primary" style="font-size:12px;">
                            <i class="fas fa-external-link-alt me-1"></i><?= htmlspecialchars($pg['slug']) ?>
                        </a>
                    </td>
                    <td>
                        <a href="custom-pages.php?action=toggle-menu&id=<?= $pg['id'] ?>"
                           class="badge text-decoration-none <?= $pg['show_in_menu'] ? 'bg-success' : 'bg-secondary' ?>"
                           title="Click to toggle">
                            <?= $pg['show_in_menu'] ? '✅ In Menu' : '❌ Hidden' ?>
                        </a>
                    </td>
                    <td>
                        <span class="badge bg-info text-dark" style="font-size:11px;">
                            <?= $pg['menu_parent']==='none' ? 'Top Level' : 'Under: '.htmlspecialchars(ucfirst($pg['menu_parent'])) ?>
                        </span>
                    </td>
                    <td>
                        <a href="custom-pages.php?action=toggle&id=<?= $pg['id'] ?>"
                           class="badge text-decoration-none badge-status-<?= $pg['status'] ?>">
                            <?= $pg['status'] ? 'Active' : 'Draft' ?>
                        </a>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="../pages/page-view.php?slug=<?= urlencode($pg['slug']) ?>"
                               target="_blank"
                               class="btn btn-sm btn-outline-success"
                               title="Preview">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="custom-pages.php?action=edit&id=<?= $pg['id'] ?>"
                               class="btn btn-sm btn-outline-primary"
                               title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="custom-pages.php?action=delete&id=<?= $pg['id'] ?>"
                               class="btn btn-sm btn-outline-danger"
                               title="Delete"
                               onclick="return confirm('Delete this page? This cannot be undone.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="fas fa-file-alt fa-3x mb-3 d-block"></i>
                        No custom pages yet. <a href="custom-pages.php?action=add">Create your first page</a>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

<!-- ═══════ EDIT STATIC PAGE FORM ═══════ -->
<?php if ($action === 'edit-static' && $editStaticPage): ?>
<div class="admin-form-card mt-4">
    <h5 class="fw-bold mb-4">
        <i class="fas fa-edit me-2"></i>
        Edit Static Page: <span class="text-primary"><?= htmlspecialchars($editStaticPage['title']) ?></span>
    </h5>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="static_page_id" value="<?= $editStaticPage['id'] ?>">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Page Title (English)</label>
                <input type="text" class="form-control" name="title"
                       value="<?= htmlspecialchars($editStaticPage['title']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Page Title (Sinhala)</label>
                <input type="text" class="form-control" name="title_si"
                       value="<?= htmlspecialchars($editStaticPage['title_si'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Page Title (Tamil)</label>
                <input type="text" class="form-control" name="title_ta"
                       value="<?= htmlspecialchars($editStaticPage['title_ta'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (English)</label>
                <textarea class="form-control js-autogrow" name="content" id="staticContentEn" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars(cpPlain($editStaticPage['content'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (Sinhala)</label>
                <textarea class="form-control js-autogrow" name="content_si" id="staticContentSi" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars(cpPlain($editStaticPage['content_si'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Content (Tamil)</label>
                <textarea class="form-control js-autogrow" name="content_ta" id="staticContentTa" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars(cpPlain($editStaticPage['content_ta'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Status</label>
                <select class="form-select" name="status">
                    <option value="1" <?= $editStaticPage['status']==1?'selected':'' ?>>Active</option>
                    <option value="0" <?= $editStaticPage['status']==0?'selected':'' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" name="save_static_page" class="btn btn-primary px-4">
                    <i class="fas fa-save me-1"></i>Save Changes
                </button>
                <a href="custom-pages.php" class="btn btn-secondary ms-2">Cancel</a>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>

<?php if ($action==='add' || $action==='edit'): ?>
<script>

// Auto-generate slug from title
const titleInput = document.getElementById('titleInput');
const slugInput  = document.getElementById('slugInput');
const slugPrev   = document.getElementById('slugPreview');

<?php if($action==='add'): ?>
titleInput?.addEventListener('input', function(){
    const s = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g,'').trim().replace(/\s+/g,'-');
    slugInput.value = s;
    if(slugPrev) slugPrev.textContent = s || 'your-slug';
});
<?php endif; ?>
slugInput?.addEventListener('input', function(){
    if(slugPrev) slugPrev.textContent = this.value || 'your-slug';
});
document.getElementById('iconSelect')?.addEventListener('change', function(){
    document.getElementById('iconPreview').innerHTML = `<i class="${this.value}"></i>`;
});
document.getElementById('bannerInput')?.addEventListener('change', function(){
    const p = document.getElementById('bannerPreview');
    if(this.files[0]){
        const r=new FileReader();
        r.onload=e=>{ p.innerHTML=`<img src="${e.target.result}" height="50" class="rounded mt-1">`; };
        r.readAsDataURL(this.files[0]);
    }
});
</script>
<?php endif; ?>

<?php include 'includes/admin-footer.php'; ?>
