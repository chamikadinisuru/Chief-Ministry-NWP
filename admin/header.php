<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Header Manager';
$msg = '';

/**
 * Save a setting value (insert or update).
 */
function headerSaveSetting($conn, string $key, string $value): void
{
    $k = $conn->real_escape_string($key);
    $v = $conn->real_escape_string($value);
    $conn->query("INSERT INTO settings (setting_key,setting_value) VALUES ('$k','$v')
                  ON DUPLICATE KEY UPDATE setting_value='$v'");
}

/* A POST larger than post_max_size arrives with empty $_POST/$_FILES */
$postTooLarge = $_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)
    && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;

if ($postTooLarge) {
    $msg = 'danger:The logo could not be uploaded because the file is too large. The server limit is '
         . ini_get('post_max_size') . '. Please use a smaller image.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    // ---- Name + position ----
    $nameEn = trim($_POST['site_title'] ?? '');
    $nameSi = trim($_POST['site_title_si'] ?? '');
    $align  = strtolower(trim($_POST['header_brand_align'] ?? 'center'));
    if (!in_array($align, ['left', 'center', 'right'], true)) {
        $align = 'center';
    }

    if ($nameEn === '' && $nameSi === '') {
        $errors[] = 'The site name cannot be empty in both languages. Please enter at least one name.';
    } else {
        headerSaveSetting($conn, 'site_title', $nameEn);
        headerSaveSetting($conn, 'site_title_si', $nameSi);
    }
    headerSaveSetting($conn, 'header_brand_align', $align);

    // ---- Subtitle under the name (empty = hidden) ----
    headerSaveSetting($conn, 'site_subtitle', trim($_POST['site_subtitle'] ?? ''));
    headerSaveSetting($conn, 'site_subtitle_si', trim($_POST['site_subtitle_si'] ?? ''));

    // ---- Top bar: Site Map link (empty value = hidden on the site) ----
    headerSaveSetting($conn, 'header_sitemap_label', trim($_POST['header_sitemap_label'] ?? ''));
    headerSaveSetting($conn, 'header_sitemap_label_si', trim($_POST['header_sitemap_label_si'] ?? ''));
    $sitemapUrl = trim($_POST['header_sitemap_url'] ?? '');
    if ($sitemapUrl === '') {
        $sitemapUrl = 'pages/sitemap.php';
    }
    headerSaveSetting($conn, 'header_sitemap_url', $sitemapUrl);

    // ---- Office hours block ----
    headerSaveSetting($conn, 'header_show_office', !empty($_POST['header_show_office']) ? '1' : '0');
    headerSaveSetting($conn, 'header_office_label', trim($_POST['header_office_label'] ?? ''));
    headerSaveSetting($conn, 'header_office_label_si', trim($_POST['header_office_label_si'] ?? ''));
    headerSaveSetting($conn, 'header_office_text', trim($_POST['header_office_text'] ?? ''));
    headerSaveSetting($conn, 'header_office_text_si', trim($_POST['header_office_text_si'] ?? ''));

    // ---- Menu bar labels (empty = built-in default) ----
    headerSaveSetting($conn, 'header_menu_label', trim($_POST['header_menu_label'] ?? ''));
    headerSaveSetting($conn, 'header_menu_label_si', trim($_POST['header_menu_label_si'] ?? ''));
    $headerNavKeys = ['home', 'about', 'news', 'announcements', 'gallery', 'downloads', 'contact'];
    foreach ($headerNavKeys as $navKey) {
        headerSaveSetting($conn, 'nav_' . $navKey, trim($_POST['nav_' . $navKey] ?? ''));
        headerSaveSetting($conn, 'nav_' . $navKey . '_si', trim($_POST['nav_' . $navKey . '_si'] ?? ''));
    }

    // ---- Logo ----
    $currentLogo = '';
    if ($row = $conn->query("SELECT setting_value FROM settings WHERE setting_key='logo'")->fetch_assoc()) {
        $currentLogo = trim((string)$row['setting_value']);
    }
    // Show the emblem fallback path so we never delete the emblem file.
    $provinceEmblem = '';
    if ($row = $conn->query("SELECT setting_value FROM settings WHERE setting_key='province_emblem_image'")->fetch_assoc()) {
        $provinceEmblem = trim((string)$row['setting_value']);
    }

    if (!empty($_POST['remove_logo'])) {
        headerSaveSetting($conn, 'logo', '');
    } elseif (!empty($_FILES['logo']['name'])) {
        $up = safe_image_upload($_FILES['logo'], '../assets/images', 'logo_');
        if ($up['error']) {
            $errors[] = 'The logo was not saved: ' . $up['error'];
        } elseif ($up['path']) {
            $newRel = 'assets/images/' . $up['path'];
            headerSaveSetting($conn, 'logo', $newRel);

            // Remove the previous logo file (never the province emblem)
            if ($currentLogo !== ''
                && $currentLogo !== $newRel
                && $currentLogo !== $provinceEmblem
                && strpos($currentLogo, 'assets/images/logo') === 0) {
                $oldAbs = __DIR__ . '/../' . ltrim($currentLogo, '/');
                if (is_file($oldAbs)) {
                    @unlink($oldAbs);
                }
            }
        }
    }

    $msg = $errors
        ? 'danger:' . implode(' ', $errors)
        : 'success:Header settings saved successfully!';
}

/* ---- Load settings ---- */
$settings = [];
$r = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($r) {
    while ($row = $r->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$nameEn = trim($settings['site_title'] ?? '');
$nameSi = trim($settings['site_title_si'] ?? '');
$subEn  = trim($settings['site_subtitle'] ?? '');
$subSi  = trim($settings['site_subtitle_si'] ?? '');
$align  = strtolower(trim($settings['header_brand_align'] ?? 'center'));
if (!in_array($align, ['left', 'center', 'right'], true)) {
    $align = 'center';
}

// Top bar / office hours / menu bar values (empty -> public site default)
$sitemapLabelEn = trim($settings['header_sitemap_label'] ?? '');
$sitemapLabelSi = trim($settings['header_sitemap_label_si'] ?? '');
$sitemapUrl     = trim($settings['header_sitemap_url'] ?? '');
if ($sitemapUrl === '') {
    $sitemapUrl = 'pages/sitemap.php';
}
$officeShow    = ($settings['header_show_office'] ?? '1') !== '0';
$officeLabelEn = trim($settings['header_office_label'] ?? '');
$officeLabelSi = trim($settings['header_office_label_si'] ?? '');
$officeTextEn  = trim($settings['header_office_text'] ?? '');
$officeTextSi  = trim($settings['header_office_text_si'] ?? '');

$menuLabelEn = trim($settings['header_menu_label'] ?? '');
$menuLabelSi = trim($settings['header_menu_label_si'] ?? '');

$headerNavFields = [
    'home'          => ['Home',          'මුල් පිටුව'],
    'about'         => ['About',         'අප ගැන'],
    'news'          => ['News',          'පුවත්'],
    'announcements' => ['Announcements', 'නිවේදන'],
    'gallery'       => ['Gallery',       'ගැලරිය'],
    'downloads'     => ['Downloads',     'බාගත කිරීම්'],
    'contact'       => ['Contact Us',    'අප හා සම්බන්ධ වන්න'],
];
$headerNavValues = [];
foreach ($headerNavFields as $navKey => $navMeta) {
    $headerNavValues[$navKey] = [
        'en' => trim($settings['nav_' . $navKey] ?? ''),
        'si' => trim($settings['nav_' . $navKey . '_si'] ?? ''),
    ];
}

// Logo currently used by the header (same fallback chain as the public site)
$logoPath = trim($settings['logo'] ?? '');
$usingFallback = false;
if ($logoPath === '') {
    $logoPath = trim($settings['province_emblem_image'] ?? '');
    $usingFallback = true;
}
if ($logoPath === '') {
    $logoPath = 'assets/images/nwp_council_emblem.png';
}
$logoAbs = __DIR__ . '/../' . ltrim($logoPath, '/');
$logoV   = is_file($logoAbs) ? '?v=' . filemtime($logoAbs) : '';

$previewName = $nameEn !== '' ? $nameEn : ($nameSi !== '' ? $nameSi : 'Site Name');
$previewSub  = $subEn !== '' ? $subEn : $subSi;

include 'includes/admin-header.php';
?>

<?php if ($msg): ?>
<?php [$type, $text] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
    <?= htmlspecialchars($text) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="alert alert-primary d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <i class="fas fa-window-maximize me-2"></i>
        The top bar, site name, subtitle, logo, office hours and menu bar are edited here.
    </div>
    <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-external-link-alt me-1"></i>View Website
    </a>
</div>

<form method="POST" enctype="multipart/form-data">
<div class="row g-4">

    <!-- ===== LEFT COLUMN ===== -->
    <div class="col-lg-8">

        <!-- Top bar / Site Map -->
        <div class="admin-form-card mb-4">
            <h5 class="fw-bold mb-4"><i class="fas fa-sitemap me-2 text-primary"></i>Top Bar</h5>
            <p class="small text-muted mb-3">
                The navy bar above the logo. The phone number and email address come from
                <a href="settings.php">Site Settings</a>.
            </p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_sitemap_label">Site Map Label (English)</label>
                    <input type="text" class="form-control" id="header_sitemap_label" name="header_sitemap_label"
                           maxlength="80"
                           value="<?= htmlspecialchars($sitemapLabelEn) ?>"
                           placeholder="Site Map">
                    <div class="form-text">Leave empty to hide the Site Map link.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_sitemap_label_si">Site Map Label (සිංහල)</label>
                    <input type="text" class="form-control" id="header_sitemap_label_si" name="header_sitemap_label_si"
                           maxlength="80" lang="si"
                           value="<?= htmlspecialchars($sitemapLabelSi) ?>"
                           placeholder="අඩවි සිතියම">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="header_sitemap_url">Site Map Link (URL)</label>
                    <input type="text" class="form-control" id="header_sitemap_url" name="header_sitemap_url"
                           maxlength="255"
                           value="<?= htmlspecialchars($sitemapUrl) ?>"
                           placeholder="pages/sitemap.php">
                    <div class="form-text">
                        A page on this site (for example <code>pages/sitemap.php</code>) or a full address
                        starting with <code>https://</code>.
                    </div>
                </div>
            </div>
        </div>

        <!-- Site name + position -->
        <div class="admin-form-card mb-4">
            <h5 class="fw-bold mb-4"><i class="fas fa-heading me-2 text-primary"></i>Header Site Name</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="site_title">Site Name (English)</label>
                    <input type="text" class="form-control" id="site_title" name="site_title"
                           maxlength="160"
                           value="<?= htmlspecialchars($nameEn) ?>"
                           placeholder="e.g. Chief Ministry - NWP">
                    <div class="form-text">Shown in the header on the English pages.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="site_title_si">Site Name (සිංහල)</label>
                    <input type="text" class="form-control" id="site_title_si" name="site_title_si"
                           maxlength="160" lang="si"
                           value="<?= htmlspecialchars($nameSi) ?>"
                           placeholder="උදා: වයඹ ප්‍රධාන අමාත්‍යාංශය">
                    <div class="form-text">Shown in the header on the Sinhala pages.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_brand_align">Header Name Position</label>
                    <select class="form-select" id="header_brand_align" name="header_brand_align">
                        <option value="left"   <?= $align === 'left'   ? 'selected' : '' ?>>Left</option>
                        <option value="center" <?= $align === 'center' ? 'selected' : '' ?>>Middle (Center)</option>
                        <option value="right"  <?= $align === 'right'  ? 'selected' : '' ?>>Right</option>
                    </select>
                    <div class="form-text">Where the logo + site name appear in the header.</div>
                </div>
            </div>
            <div class="alert alert-info mt-3 mb-0 small">
                <i class="fas fa-info-circle me-1"></i>
                The header shows one name only: <strong>English</strong> on English pages and
                <strong>සිංහල</strong> on Sinhala pages. If one language is left empty, the other name is used as a fallback.
            </div>
        </div>

        <!-- Subtitle -->
        <div class="admin-form-card mb-4">
            <h5 class="fw-bold mb-4"><i class="fas fa-align-left me-2 text-primary"></i>Header Subtitle</h5>
            <p class="small text-muted mb-3">
                An optional line shown below the site name &mdash; for example the ministries.
                Leave both fields empty to hide the subtitle.
            </p>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold" for="site_subtitle">Subtitle (English)</label>
                    <input type="text" class="form-control" id="site_subtitle" name="site_subtitle"
                           maxlength="255"
                           value="<?= htmlspecialchars($subEn) ?>"
                           placeholder="e.g. Ministry of Finance, Agriculture and Women Affairs">
                    <div class="form-text">Shown under the site name on the English pages.</div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="site_subtitle_si">Subtitle (සිංහල)</label>
                    <input type="text" class="form-control" id="site_subtitle_si" name="site_subtitle_si"
                           maxlength="255" lang="si"
                           value="<?= htmlspecialchars($subSi) ?>"
                           placeholder="උදා: මුදල්, කෘෂිකර්ම හා කාන්තා කටයුතු අමාත්‍යාංශය">
                    <div class="form-text">Shown under the site name on the Sinhala pages.</div>
                </div>
            </div>
        </div>

        <!-- Office hours -->
        <div class="admin-form-card mb-4">
            <h5 class="fw-bold mb-4"><i class="far fa-clock me-2 text-primary"></i>Office Hours</h5>
            <p class="small text-muted mb-3">
                The light blue box on the right of the header. Leave the label and hours empty to hide the box.
            </p>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch"
                       id="header_show_office" name="header_show_office" value="1"
                       <?= $officeShow ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="header_show_office">
                    Show the office hours box
                </label>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_office_label">Label (English)</label>
                    <input type="text" class="form-control" id="header_office_label" name="header_office_label"
                           maxlength="80"
                           value="<?= htmlspecialchars($officeLabelEn) ?>"
                           placeholder="Office Hours">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_office_label_si">Label (සිංහල)</label>
                    <input type="text" class="form-control" id="header_office_label_si" name="header_office_label_si"
                           maxlength="80" lang="si"
                           value="<?= htmlspecialchars($officeLabelSi) ?>"
                           placeholder="කාර්යාල වේලාවන්">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_office_text">Hours (English)</label>
                    <input type="text" class="form-control" id="header_office_text" name="header_office_text"
                           maxlength="160"
                           value="<?= htmlspecialchars($officeTextEn) ?>"
                           placeholder="Monday to Friday, 8.30 a.m. – 4.30 p.m.">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_office_text_si">Hours (සිංහල)</label>
                    <input type="text" class="form-control" id="header_office_text_si" name="header_office_text_si"
                           maxlength="160" lang="si"
                           value="<?= htmlspecialchars($officeTextSi) ?>"
                           placeholder="සඳුදා සිට සිකුරාදා දක්වා, පෙ.ව. 8.30 – ප.ව. 4.30">
                </div>
            </div>
        </div>

        <!-- Menu bar -->
        <div class="admin-form-card mb-4">
            <h5 class="fw-bold mb-4"><i class="fas fa-bars me-2 text-primary"></i>Menu Bar</h5>
            <p class="small text-muted mb-3">
                The "Menu" label and the main menu items. Leave a field empty to use the built-in default.
                Menu items added in <a href="pages.php">Pages</a> use their own titles, and the About dropdown
                labels are edited in <a href="site-texts.php">Site Texts</a>.
            </p>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_menu_label">"Menu" Label (English)</label>
                    <input type="text" class="form-control" id="header_menu_label" name="header_menu_label"
                           maxlength="40"
                           value="<?= htmlspecialchars($menuLabelEn) ?>"
                           placeholder="Menu">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="header_menu_label_si">"Menu" Label (සිංහල)</label>
                    <input type="text" class="form-control" id="header_menu_label_si" name="header_menu_label_si"
                           maxlength="40" lang="si"
                           value="<?= htmlspecialchars($menuLabelSi) ?>"
                           placeholder="මෙනුව">
                </div>
            </div>

            <h6 class="fw-bold text-secondary mb-2">Menu Item Labels</h6>
            <div class="row g-3">
                <?php foreach ($headerNavFields as $navKey => $navMeta): ?>
                <div class="col-12">
                    <label class="form-label fw-semibold small mb-1"><?= htmlspecialchars($navMeta[0]) ?></label>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">EN</span>
                                <input type="text" class="form-control"
                                       id="nav_<?= htmlspecialchars($navKey) ?>"
                                       name="nav_<?= htmlspecialchars($navKey) ?>"
                                       maxlength="60"
                                       value="<?= htmlspecialchars($headerNavValues[$navKey]['en']) ?>"
                                       placeholder="<?= htmlspecialchars($navMeta[0]) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">සි</span>
                                <input type="text" class="form-control"
                                       id="nav_<?= htmlspecialchars($navKey) ?>_si"
                                       name="nav_<?= htmlspecialchars($navKey) ?>_si"
                                       maxlength="60" lang="si"
                                       value="<?= htmlspecialchars($headerNavValues[$navKey]['si']) ?>"
                                       placeholder="<?= htmlspecialchars($navMeta[1]) ?>">
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Logo -->
        <div class="admin-form-card mb-4">
            <h5 class="fw-bold mb-4"><i class="fas fa-star me-2 text-warning"></i>Header Logo</h5>
            <p class="small text-muted mb-3">
                The logo is displayed to the left of the site name on the same line.
            </p>

            <div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
                <div style="background:#f4f7fc;border:1px solid #dee2e6;border-radius:10px;padding:10px;">
                    <img src="../<?= htmlspecialchars($logoPath) . $logoV ?>" id="logoPreview"
                         alt="Header logo" style="max-height:80px;max-width:190px;object-fit:contain;display:block;">
                </div>
                <div class="small text-muted">
                    <?php if ($usingFallback): ?>
                        <span class="badge bg-secondary">Fallback</span>
                        No logo uploaded yet &mdash; the Province Emblem is used.
                    <?php else: ?>
                        <span class="badge bg-success">Active</span>
                        Current header logo
                    <?php endif; ?>
                </div>
            </div>

            <label class="form-label fw-semibold">Upload New Logo</label>
            <input type="file" class="form-control mb-1" name="logo" id="logoFile" accept="image/*">
            <div class="form-text mb-3">PNG, JPG, GIF, WEBP, SVG, AVIF or BMP. A new upload replaces the current logo.</div>

            <?php if (!$usingFallback): ?>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remove_logo" id="remove_logo">
                <label class="form-check-label small text-danger" for="remove_logo">
                    Remove the current logo and use the Province Emblem instead
                </label>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- /col-lg-8 -->

    <!-- ===== RIGHT COLUMN ===== -->
    <div class="col-lg-4">

        <!-- Live preview -->
        <div class="admin-form-card mb-4">
            <h5 class="fw-bold mb-3"><i class="fas fa-eye me-2"></i>Header Preview</h5>
            <p class="small text-muted mb-3">Top bar, logo, name, office hours and menu bar in one preview.</p>

            <div style="border:1px solid #D9E3F0;border-radius:10px;overflow:hidden;background:#fff;">
                <div style="background:#071A3D;color:#E7E9EC;font-size:9.5px;padding:5px 10px;display:flex;justify-content:space-between;gap:8px;">
                    <span><i class="fas fa-phone-alt me-1"></i><?= htmlspecialchars($settings['phone'] ?? '') ?></span>
                    <span>English</span>
                </div>

                <div id="headerPreview"
                     style="background:#fff;padding:14px 12px;display:flex;align-items:center;gap:12px;justify-content:<?= $align === 'left' ? 'flex-start' : ($align === 'right' ? 'flex-end' : 'center') ?>;text-align:<?= $align === 'right' ? 'right' : ($align === 'left' ? 'left' : 'center') ?>;min-height:92px;">
                    <img id="headerPreviewLogo" src="../<?= htmlspecialchars($logoPath) . $logoV ?>"
                         alt="" style="height:56px;max-width:84px;object-fit:contain;display:block;flex-shrink:0;">
                    <div style="min-width:0;">
                        <div id="headerPreviewName"
                             style="color:#111;font-weight:700;font-size:1rem;line-height:1.25;overflow-wrap:anywhere;"
                             lang="<?= $nameEn !== '' ? 'en' : 'si' ?>"><?= htmlspecialchars($previewName) ?></div>
                        <div id="headerPreviewSubtitle"
                             style="color:#24324A;font-size:0.72rem;font-weight:500;line-height:1.4;margin-top:4px;overflow-wrap:anywhere;<?= $previewSub === '' ? 'display:none;' : '' ?>"
                             lang="<?= $subEn !== '' ? 'en' : 'si' ?>"><?= htmlspecialchars($previewSub) ?></div>
                    </div>
                </div>

                <div id="headerPreviewOffice"
                     style="background:#F0F7FF;border-radius:8px;margin:0 12px 12px;padding:8px 12px;display:<?= $officeShow ? 'flex' : 'none' ?>;align-items:center;gap:9px;">
                    <i class="far fa-clock" style="color:#0D5DB8;font-size:18px;"></i>
                    <div style="min-width:0;">
                        <div id="headerPreviewOfficeLabel"
                             style="font-size:9px;letter-spacing:1px;text-transform:uppercase;color:#0D5DB8;font-weight:700;line-height:1.3;"><?= htmlspecialchars($officeLabelEn !== '' ? $officeLabelEn : ($officeLabelSi !== '' ? $officeLabelSi : 'Office Hours')) ?></div>
                        <div id="headerPreviewOfficeHours"
                             style="font-size:11px;color:#24324A;font-weight:500;line-height:1.35;"><?= htmlspecialchars($officeTextEn !== '' ? $officeTextEn : ($officeTextSi !== '' ? $officeTextSi : 'Monday to Friday, 8.30 a.m. – 4.30 p.m.')) ?></div>
                    </div>
                </div>

                <div style="border-top:1px solid #D9E3F0;background:#fff;padding:8px 10px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:9.5px;font-weight:600;text-transform:uppercase;color:#26354C;letter-spacing:.4px;">
                    <span style="color:#062B63;white-space:nowrap;"><i class="fas fa-bars me-1" style="color:#0D5DB8;"></i><span id="headerPreviewMenuLabel"><?= htmlspecialchars($menuLabelEn !== '' ? $menuLabelEn : ($menuLabelSi !== '' ? $menuLabelSi : 'Menu')) ?></span></span>
                    <span id="headerPreviewNav" style="display:flex;gap:8px;flex-wrap:wrap;"></span>
                </div>
            </div>

            <div class="small text-muted mt-3">
                <i class="fas fa-mobile-alt me-1"></i>
                On small screens the logo and name stack neatly and stay inside the header.
            </div>
        </div>

        <div class="admin-form-card">
            <h5 class="fw-bold mb-3"><i class="fas fa-link me-2 text-primary"></i>Related Settings</h5>
            <div class="d-grid gap-2">
                <a href="settings.php" class="btn btn-outline-primary">
                    <i class="fas fa-cog me-1"></i>Site Settings
                </a>
                <a href="sidebar.php" class="btn btn-outline-primary">
                    <i class="fas fa-columns me-1"></i>Sidebar Manager
                </a>
                <a href="site-texts.php" class="btn btn-outline-primary">
                    <i class="fas fa-font me-1"></i>Site Texts
                </a>
            </div>
        </div>

    </div><!-- /col-lg-4 -->

    <div class="col-12">
        <button type="submit" class="btn btn-primary btn-lg px-5">
            <i class="fas fa-save me-2"></i>Save Header
        </button>
    </div>
</div>
</form>

<script>
(function () {
    var alignSel    = document.getElementById('header_brand_align');
    var nameEn      = document.getElementById('site_title');
    var nameSi      = document.getElementById('site_title_si');
    var subEn       = document.getElementById('site_subtitle');
    var subSi       = document.getElementById('site_subtitle_si');
    var preview     = document.getElementById('headerPreview');
    var prevName    = document.getElementById('headerPreviewName');
    var prevSub     = document.getElementById('headerPreviewSubtitle');
    var prevLogo    = document.getElementById('headerPreviewLogo');
    var fileInput   = document.getElementById('logoFile');

    var officeShow  = document.getElementById('header_show_office');
    var officeBox   = document.getElementById('headerPreviewOffice');
    var offLabelEn  = document.getElementById('header_office_label');
    var offLabelSi  = document.getElementById('header_office_label_si');
    var offTextEn   = document.getElementById('header_office_text');
    var offTextSi   = document.getElementById('header_office_text_si');
    var prevOffLbl  = document.getElementById('headerPreviewOfficeLabel');
    var prevOffHrs  = document.getElementById('headerPreviewOfficeHours');

    var menuLabelEn = document.getElementById('header_menu_label');
    var menuLabelSi = document.getElementById('header_menu_label_si');
    var prevMenu    = document.getElementById('headerPreviewMenuLabel');
    var prevNav     = document.getElementById('headerPreviewNav');

    var navKeys = ['home', 'about', 'news', 'announcements', 'gallery', 'downloads', 'contact'];

    function val(el) {
        return el ? el.value.trim() : '';
    }

    function updateOffice() {
        var show = !officeShow || officeShow.checked;
        if (officeBox) officeBox.style.display = show ? 'flex' : 'none';
        if (prevOffLbl) prevOffLbl.textContent = val(offLabelEn) || val(offLabelSi) || 'Office Hours';
        if (prevOffHrs) prevOffHrs.textContent = val(offTextEn) || val(offTextSi) || 'Monday to Friday, 8.30 a.m. – 4.30 p.m.';
    }

    function updateMenu() {
        if (prevMenu) prevMenu.textContent = val(menuLabelEn) || val(menuLabelSi) || 'Menu';
        if (!prevNav) return;
        prevNav.innerHTML = '';
        navKeys.forEach(function (key) {
            var en = document.getElementById('nav_' + key);
            var si = document.getElementById('nav_' + key + '_si');
            var label = val(en) || val(si);
            if (!label) return;
            var span = document.createElement('span');
            span.textContent = label;
            prevNav.appendChild(span);
        });
    }

    function updatePreview() {
        var align = alignSel ? alignSel.value : 'center';
        preview.style.justifyContent = align === 'left' ? 'flex-start' : (align === 'right' ? 'flex-end' : 'center');
        preview.style.textAlign      = align === 'left' ? 'left' : (align === 'right' ? 'right' : 'center');

        prevName.textContent = val(nameEn) || val(nameSi) || 'Site Name';
        prevName.setAttribute('lang', val(nameEn) ? 'en' : 'si');

        var sen = val(subEn);
        var ssi = val(subSi);
        prevSub.textContent = sen || ssi || '';
        prevSub.style.display = (sen || ssi) ? '' : 'none';
        prevSub.setAttribute('lang', sen ? 'en' : 'si');

        updateOffice();
        updateMenu();
    }

    [alignSel, nameEn, nameSi, subEn, subSi].forEach(function (el) {
        if (!el) return;
        el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', updatePreview);
    });
    [offLabelEn, offLabelSi, offTextEn, offTextSi].forEach(function (el) {
        if (el) el.addEventListener('input', updateOffice);
    });
    if (officeShow) officeShow.addEventListener('change', updateOffice);
    [menuLabelEn, menuLabelSi].forEach(function (el) {
        if (el) el.addEventListener('input', updateMenu);
    });
    navKeys.forEach(function (key) {
        ['nav_' + key, 'nav_' + key + '_si'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('input', updateMenu);
        });
    });

    updatePreview();

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                prevLogo.src = URL.createObjectURL(this.files[0]);
            }
        });
    }
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
