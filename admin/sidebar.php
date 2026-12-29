<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Sidebar Manager';
$msg = '';
$siDefaults = require '../includes/lang-defaults.php';

/**
 * Save a setting value (insert or update).
 */
function saveSetting($conn, string $key, string $value): void
{
    $k = $conn->real_escape_string($key);
    $v = $conn->real_escape_string($value);
    $conn->query("INSERT INTO settings (setting_key,setting_value) VALUES ('$k','$v')
                  ON DUPLICATE KEY UPDATE setting_value='$v'");
}

/**
 * Handle an optional image upload.
 * Returns the stored relative path (uploads/...) when saved, null otherwise.
 * Failures are added to $errors so the admin sees why an image did not change.
 */
function handleSidebarUpload($conn, string $field, string $prefix, array $allowed, string $label = 'Image', array &$errors = []): ?string
{
    if (empty($_FILES[$field]['name'])) {
        return null;
    }

    $up = safe_image_upload($_FILES[$field], '../uploads', $prefix . '_');
    if ($up['error']) {
        $errors[] = $label . ' was not saved: ' . $up['error'];
        return null;
    }
    return $up['path'] ? ('uploads/' . $up['path']) : null;
}

/* A POST larger than post_max_size arrives with empty $_POST/$_FILES; warn instead of wiping settings. */
$postTooLarge = $_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)
    && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;

if ($postTooLarge) {
    $msg = 'danger:The image could not be uploaded because it is too large. The server limit is '
         . ini_get('post_max_size') . '. Please compress the image and try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* ---- Text fields: key => posted field name ---- */
    $textFields = [
        'province_emblem_title',
        'province_emblem_subtitle',
        'province_emblem_link',

        'special_banner_title',
        'special_banner_title_si',
        'special_banner_link',

        'iau_title',
        'iau_title_si',
        'iau_link',
        'sidebar_iau_subtitle',
        'sidebar_iau_subtitle_si',
        'sidebar_iau_cta',
        'sidebar_iau_cta_si',
        'sidebar_iau_email',
        'sidebar_iau_subject',
        'sidebar_iau_subject_si',

        'qr_code_title',
        'qr_code_title_si',
        'sidebar_qr_scan_text',
        'sidebar_qr_scan_text_si',

        'sidebar_quick_links_title',
        'sidebar_quick_links_title_si',

        'sidebar_downloads_title',
        'sidebar_downloads_title_si',
        'sidebar_all_downloads',
        'sidebar_all_downloads_si',
    ];
    foreach ($textFields as $field) {
        saveSetting($conn, $field, trim((string)($_POST[$field] ?? '')));
    }

    /* ---- Downloads count ---- */
    $limit = (int)($_POST['sidebar_downloads_limit'] ?? 5);
    if ($limit < 1 || $limit > 20) $limit = 5;
    saveSetting($conn, 'sidebar_downloads_limit', (string)$limit);

    /* ---- Visibility toggles (unchecked = 0) ---- */
    $toggles = [
        'province_emblem_show',
        'special_banner_show',
        'sidebar_iau_show',
        'sidebar_qr_show',
        'sidebar_quick_links_show',
        'sidebar_downloads_show',
    ];
    foreach ($toggles as $t) {
        saveSetting($conn, $t, isset($_POST[$t]) ? '1' : '0');
    }

    /* ---- Image uploads ---- */
    $uploadErrors = [];
    $uploads = [
        ['province_emblem_image', 'province_emblem', ['png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'bmp', 'svg'], 'Emblem image'],
        ['special_banner_image',  'special_banner',  ['png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'bmp'], 'Special banner image'],
        ['iau_logo',              'iau_logo',        ['png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'bmp', 'svg'], 'IAU logo'],
        ['qr_code_image',         'qr_code',         ['png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'bmp'], 'QR code image'],
    ];
    foreach ($uploads as [$field, $prefix, $allowed, $label]) {
        // "Remove current image" wins over a new upload in the same request.
        if (!empty($_POST['remove_' . $field])) {
            saveSetting($conn, $field, '');
            continue;
        }
        $saved = handleSidebarUpload($conn, $field, $prefix, $allowed, $label, $uploadErrors);
        if ($saved !== null) {
            saveSetting($conn, $field, $saved);
        }
    }

    $msg = $uploadErrors
        ? 'danger:' . implode(' ', $uploadErrors)
        : 'success:Sidebar updated successfully!';
}

/* ---- Load settings ---- */
$settings = [];
$r = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($r) {
    while ($row = $r->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

/* ---- Quick helpers for the form ---- */
$val = function (string $key, string $default = '') use ($settings): string {
    $v = trim((string)($settings[$key] ?? ''));
    return $v !== '' ? $v : $default;
};
$show = function (string $key) use ($settings): bool {
    return !isset($settings[$key]) || (string)$settings[$key] !== '0';
};
$img = function (string $key) use ($settings): string {
    return trim((string)($settings[$key] ?? ''));
};
/* Cache-busting suffix so a replaced image shows up immediately in the preview */
$imgV = function (string $key) use ($img): string {
    $path = $img($key);
    if ($path === '') {
        return '';
    }
    $abs = '../' . ltrim($path, '/');
    $t = is_file($abs) ? filemtime($abs) : 0;
    return $t ? '?v=' . $t : '';
};

$qlCount = 0;
if ($rq = $conn->query("SELECT COUNT(*) c FROM quick_links WHERE status=1")) {
    $qlCount = (int)$rq->fetch_assoc()['c'];
}
$dlCount = 0;
if ($rd = $conn->query("SELECT COUNT(*) c FROM downloads WHERE status=1")) {
    $dlCount = (int)$rd->fetch_assoc()['c'];
}

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<?php [$type, $text] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
    <?= htmlspecialchars($text) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="alert alert-info">
    <i class="fas fa-info-circle me-1"></i>
    Everything shown in the <strong>right sidebar</strong> of the public website is managed here.
    Each block can be shown or hidden, its text edited in <strong>English</strong> and <strong>සිංහල</strong>, and its image replaced.
    Quick link buttons and download files are managed in their own screens (linked below).
</div>

<form method="POST" enctype="multipart/form-data">
<div class="row g-4">

    <!-- ================= PROVINCE EMBLEM ================= -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-award me-2 text-warning"></i>Province Emblem Card</h5>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="province_emblem_show" id="province_emblem_show"
                           <?= $show('province_emblem_show') ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="province_emblem_show">Show</label>
                </div>
            </div>

            <?php if ($img('province_emblem_image') !== ''): ?>
            <div class="text-center p-3 mb-3" style="background:linear-gradient(135deg,#0a3d6b,#1a6bb5);border-radius:10px;">
                <img src="../<?= htmlspecialchars($img('province_emblem_image')) ?><?= $imgV('province_emblem_image') ?>" height="90"
                     style="object-fit:contain;" onerror="this.style.display='none'">
            </div>
            <?php else: ?>
            <div class="alert alert-light border small mb-3">
                <i class="fas fa-info-circle me-1 text-primary"></i>
                No image uploaded — the default lotus emblem is shown.
            </div>
            <?php endif; ?>

            <label class="form-label fw-semibold">Emblem / Flag Image</label>
            <input type="file" class="form-control mb-1" name="province_emblem_image" accept="image/*">
            <div class="form-text mb-1">PNG, JPG, GIF, WEBP or BMP &middot; uploading a new image replaces the current one.</div>
            <?php if ($img('province_emblem_image') !== ''): ?>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remove_province_emblem_image" id="rm_emblem">
                <label class="form-check-label small text-danger" for="rm_emblem">Remove current image</label>
            </div>
            <?php else: ?>
            <div class="mb-3"></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Sinhala line (සිංහල)</label>
                    <input type="text" class="form-control" name="province_emblem_title" lang="si"
                           value="<?= htmlspecialchars($val('province_emblem_title'))
                           ?>" placeholder="වයඹ පළාත">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">English line</label>
                    <input type="text" class="form-control" name="province_emblem_subtitle"
                           value="<?= htmlspecialchars($val('province_emblem_subtitle')) ?>"
                           placeholder="North Western Province">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Link URL (optional)</label>
                    <input type="url" class="form-control" name="province_emblem_link"
                           value="<?= htmlspecialchars($val('province_emblem_link')) ?>" placeholder="https://...">
                </div>
            </div>
            <small class="text-muted d-block mt-2">The Sinhala and English lines swap automatically with the site language.</small>
        </div>
    </div>

    <!-- ================= SPECIAL BANNER ================= -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-image me-2 text-warning"></i>Special Banner</h5>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="special_banner_show" id="special_banner_show"
                           <?= $show('special_banner_show') ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="special_banner_show">Show</label>
                </div>
            </div>

            <?php if ($img('special_banner_image') !== ''): ?>
            <div class="text-center mb-3">
                <img src="../<?= htmlspecialchars($img('special_banner_image')) ?><?= $imgV('special_banner_image') ?>" style="max-height:90px;border-radius:8px;border:1px solid #dee2e6;"
                     onerror="this.style.display='none'">
            </div>
            <?php endif; ?>

            <label class="form-label fw-semibold">Banner Image</label>
            <input type="file" class="form-control mb-1" name="special_banner_image" accept="image/*">
            <div class="form-text mb-1">PNG, JPG, GIF, WEBP or BMP &middot; uploading a new image replaces the current one.</div>
            <div class="form-text mb-1">The banner title below is shown under the image on the website.</div>
            <?php if ($img('special_banner_image') !== ''): ?>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remove_special_banner_image" id="rm_banner">
                <label class="form-check-label small text-danger" for="rm_banner">Remove current image</label>
            </div>
            <?php else: ?>
            <div class="mb-3"></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Title (English)</label>
                    <input type="text" class="form-control" name="special_banner_title"
                           value="<?= htmlspecialchars($val('special_banner_title')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Title (සිංහල)</label>
                    <input type="text" class="form-control" name="special_banner_title_si" lang="si"
                           value="<?= htmlspecialchars($val('special_banner_title_si')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Link URL (optional)</label>
                    <input type="url" class="form-control" name="special_banner_link"
                           value="<?= htmlspecialchars($val('special_banner_link')) ?>" placeholder="https://...">
                </div>
            </div>
        </div>
    </div>

    <!-- ================= IAU UNIT ================= -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-shield-alt me-2 text-success"></i>IAU Unit Card</h5>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="sidebar_iau_show" id="sidebar_iau_show"
                           <?= $show('sidebar_iau_show') ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="sidebar_iau_show">Show</label>
                </div>
            </div>

            <?php if ($img('iau_logo') !== ''): ?>
            <div class="mb-3">
                <img src="../<?= htmlspecialchars($img('iau_logo')) ?><?= $imgV('iau_logo') ?>" height="50"
                     style="border-radius:8px;border:1px solid #dee2e6;padding:3px;" onerror="this.style.display='none'">
            </div>
            <?php endif; ?>

            <label class="form-label fw-semibold">IAU Logo</label>
            <input type="file" class="form-control mb-1" name="iau_logo" accept="image/*">
            <div class="form-text mb-1">PNG, JPG, GIF, WEBP or BMP &middot; uploading a new image replaces the current one.</div>
            <?php if ($img('iau_logo') !== ''): ?>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remove_iau_logo" id="rm_iau">
                <label class="form-check-label small text-danger" for="rm_iau">Remove current logo</label>
            </div>
            <?php else: ?>
            <div class="mb-3"></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Title (English)</label>
                    <input type="text" class="form-control" name="iau_title"
                           value="<?= htmlspecialchars($val('iau_title', 'IAU Unit')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Title (සිංහල)</label>
                    <input type="text" class="form-control" name="iau_title_si" lang="si"
                           value="<?= htmlspecialchars($val('iau_title_si')) ?>" placeholder="අභ්‍යන්තර කටයුතු ඒකකය">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Subtitle (English)</label>
                    <input type="text" class="form-control" name="sidebar_iau_subtitle"
                           value="<?= htmlspecialchars($val('sidebar_iau_subtitle', 'Internal Audit Unit')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Subtitle (සිංහල)</label>
                    <input type="text" class="form-control" name="sidebar_iau_subtitle_si" lang="si"
                           value="<?= htmlspecialchars($val('sidebar_iau_subtitle_si')) ?>"
                           placeholder="<?= htmlspecialchars($siDefaults['sidebar_iau_subtitle'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Link URL</label>
                    <input type="text" class="form-control" name="iau_link"
                           value="<?= htmlspecialchars($val('iau_link')) ?>"
                           placeholder="Leave empty to link to the IAU page automatically">
                </div>
            </div>

            <hr class="my-3">
            <h6 class="fw-bold mb-2"><i class="fas fa-paper-plane me-1 text-warning"></i>"Submit Your Inquiry" Ribbon</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Ribbon Text (English)</label>
                    <input type="text" class="form-control" name="sidebar_iau_cta"
                           value="<?= htmlspecialchars($val('sidebar_iau_cta', 'Submit Your Inquiry')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Ribbon Text (සිංහල)</label>
                    <input type="text" class="form-control" name="sidebar_iau_cta_si" lang="si"
                           value="<?= htmlspecialchars($val('sidebar_iau_cta_si')) ?>"
                           placeholder="<?= htmlspecialchars($siDefaults['sidebar_iau_cta'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Inquiry Email</label>
                    <input type="email" class="form-control" name="sidebar_iau_email"
                           value="<?= htmlspecialchars($val('sidebar_iau_email')) ?>"
                           placeholder="chiefminnwp@sltnet.lk">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Email Subject (EN)</label>
                    <input type="text" class="form-control" name="sidebar_iau_subject"
                           value="<?= htmlspecialchars($val('sidebar_iau_subject', 'Inquiry')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Email Subject (සි)</label>
                    <input type="text" class="form-control" name="sidebar_iau_subject_si" lang="si"
                           value="<?= htmlspecialchars($val('sidebar_iau_subject_si')) ?>" placeholder="විමසීම">
                </div>
            </div>
        </div>
    </div>

    <!-- ================= QR CODE ================= -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-qrcode me-2 text-dark"></i>QR Code Card</h5>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="sidebar_qr_show" id="sidebar_qr_show"
                           <?= $show('sidebar_qr_show') ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="sidebar_qr_show">Show</label>
                </div>
            </div>

            <?php if ($img('qr_code_image') !== ''): ?>
            <div class="text-center mb-3">
                <img src="../<?= htmlspecialchars($img('qr_code_image')) ?><?= $imgV('qr_code_image') ?>" height="80"
                     style="border-radius:6px;border:1px solid #dee2e6;" onerror="this.style.display='none'">
            </div>
            <?php endif; ?>

            <label class="form-label fw-semibold">QR Code Image</label>
            <input type="file" class="form-control mb-1" name="qr_code_image" accept="image/*">
            <div class="form-text mb-1">PNG, JPG, GIF, WEBP or BMP &middot; uploading a new image replaces the current one.</div>
            <?php if ($img('qr_code_image') !== ''): ?>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remove_qr_code_image" id="rm_qr">
                <label class="form-check-label small text-danger" for="rm_qr">Remove current image</label>
            </div>
            <?php else: ?>
            <div class="mb-3"></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Title (English)</label>
                    <input type="text" class="form-control" name="qr_code_title"
                           value="<?= htmlspecialchars($val('qr_code_title', 'Scan QR Code')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Title (සිංහල)</label>
                    <input type="text" class="form-control" name="qr_code_title_si" lang="si"
                           value="<?= htmlspecialchars($val('qr_code_title_si')) ?>" placeholder="QR කේතය ස්කෑන් කරන්න">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Caption (English)</label>
                    <input type="text" class="form-control" name="sidebar_qr_scan_text"
                           value="<?= htmlspecialchars($val('sidebar_qr_scan_text', 'Scan to visit our website')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Caption (සිංහල)</label>
                    <input type="text" class="form-control" name="sidebar_qr_scan_text_si" lang="si"
                           value="<?= htmlspecialchars($val('sidebar_qr_scan_text_si')) ?>"
                           placeholder="<?= htmlspecialchars($siDefaults['sidebar_qr_scan_text'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- ================= QUICK LINKS ================= -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-link me-2 text-primary"></i>Quick Links Section</h5>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="sidebar_quick_links_show" id="sidebar_quick_links_show"
                           <?= $show('sidebar_quick_links_show') ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="sidebar_quick_links_show">Show</label>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Heading (English)</label>
                    <input type="text" class="form-control" name="sidebar_quick_links_title"
                           value="<?= htmlspecialchars($val('sidebar_quick_links_title', 'Quick Links')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Heading (සිංහල)</label>
                    <input type="text" class="form-control" name="sidebar_quick_links_title_si" lang="si"
                           value="<?= htmlspecialchars($val('sidebar_quick_links_title_si')) ?>"
                           placeholder="<?= htmlspecialchars($siDefaults['sidebar_quick_links_title'] ?? '') ?>">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 p-3 rounded" style="background:#f4f7fc;">
                <div>
                    <div class="fw-semibold"><i class="fas fa-list me-1 text-primary"></i><?= $qlCount ?> active link<?= $qlCount === 1 ? '' : 's' ?></div>
                    <small class="text-muted">Add, reorder, recolor and translate the buttons.</small>
                </div>
                <a href="quick-links.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit me-1"></i>Manage
                </a>
            </div>
        </div>
    </div>

    <!-- ================= DOWNLOADS ================= -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-download me-2 text-primary"></i>Downloads Section</h5>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="sidebar_downloads_show" id="sidebar_downloads_show"
                           <?= $show('sidebar_downloads_show') ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="sidebar_downloads_show">Show</label>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Heading (English)</label>
                    <input type="text" class="form-control" name="sidebar_downloads_title"
                           value="<?= htmlspecialchars($val('sidebar_downloads_title', 'Downloads')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Heading (සිංහල)</label>
                    <input type="text" class="form-control" name="sidebar_downloads_title_si" lang="si"
                           value="<?= htmlspecialchars($val('sidebar_downloads_title_si')) ?>"
                           placeholder="<?= htmlspecialchars($siDefaults['sidebar_downloads_title'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">"All Downloads" Button (English)</label>
                    <input type="text" class="form-control" name="sidebar_all_downloads"
                           value="<?= htmlspecialchars($val('sidebar_all_downloads', 'All Downloads')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">"All Downloads" Button (සිංහල)</label>
                    <input type="text" class="form-control" name="sidebar_all_downloads_si" lang="si"
                           value="<?= htmlspecialchars($val('sidebar_all_downloads_si')) ?>"
                           placeholder="<?= htmlspecialchars($siDefaults['sidebar_all_downloads'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Items to show</label>
                    <input type="number" min="1" max="20" class="form-control" name="sidebar_downloads_limit"
                           value="<?= (int)$val('sidebar_downloads_limit', '5') ?>">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 p-3 rounded" style="background:#f4f7fc;">
                <div>
                    <div class="fw-semibold"><i class="fas fa-file me-1 text-primary"></i><?= $dlCount ?> active file<?= $dlCount === 1 ? '' : 's' ?></div>
                    <small class="text-muted">Upload and translate the downloadable files.</small>
                </div>
                <a href="downloads.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit me-1"></i>Manage
                </a>
            </div>
        </div>
    </div>

    <div class="col-12">
        <button type="submit" class="btn btn-primary btn-lg px-5">
            <i class="fas fa-save me-2"></i>Save Sidebar
        </button>
        <a href="../index.php" target="_blank" class="btn btn-outline-secondary btn-lg ms-2">
            <i class="fas fa-eye me-1"></i>View Website
        </a>
    </div>

</div>
</form>

<?php include 'includes/admin-footer.php'; ?>
