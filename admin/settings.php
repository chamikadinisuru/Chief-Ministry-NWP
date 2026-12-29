<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Site Settings';
$msg = '';
$err = '';
$activeTab = $_GET['tab'] ?? 'general';
$validTabs = ['general', 'about', 'header', 'home', 'sidebar', 'contact'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'general';
}

// Ensure Tamil columns exist on pages table for About & Governor's Message
$chkPgTa = @$conn->query("SHOW COLUMNS FROM pages LIKE 'title_ta'");
if ($chkPgTa && $chkPgTa->num_rows === 0) {
    @$conn->query("ALTER TABLE pages ADD COLUMN title_ta VARCHAR(255) NULL AFTER title_si, ADD COLUMN content_ta LONGTEXT NULL AFTER content_si");
}

$setPlain = function ($val): string {
    $s = str_ireplace(['<br>', '<br/>', '<br />', '</p>', '</li>'], ["\n", "\n", "\n", "\n", "\n"], (string)$val);
    return trim(html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8'));
};

// Helper to upsert setting safely
$saveSetting = function (string $key, string $val) use ($conn): void {
    $st = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $st->bind_param('ss', $key, $val);
    $st->execute();
    $st->close();
};

// Helper for image upload in settings via PHP GD
$uploadImg = function (string $inputName, string $settingKey, string $prefix, string $dir = '../assets/images/') use ($saveSetting, &$err): void {
    if (!empty($_FILES[$inputName]['name'])) {
        $up = safe_image_upload($_FILES[$inputName], $dir, $prefix . '_');
        if ($up['error']) {
            $err = $up['error'];
        } elseif ($up['path']) {
            $relPath = ltrim(str_replace('../', '', $dir), '/') . $up['path'];
            $saveSetting($settingKey, $relPath);
        }
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings_tab'])) {
    if (!csrf_verify()) {
        csrf_fail();
    }
    $postedTab = $_POST['active_tab'] ?? 'general';
    if (in_array($postedTab, $validTabs, true)) {
        $activeTab = $postedTab;
    }

    if ($activeTab === 'general') {
        foreach (['chief_minister_name', 'chief_minister_name_si', 'chief_minister_name_ta'] as $f) {
            $saveSetting($f, trim((string)($_POST[$f] ?? '')));
        }
        $uploadImg('cm_photo', 'cm_photo', 'cm-photo');
    } elseif ($activeTab === 'header') {
        foreach (['site_title', 'site_title_si', 'site_title_ta', 'site_subtitle', 'site_subtitle_si', 'site_subtitle_ta', 'mission_text', 'mission_text_si', 'mission_text_ta'] as $f) {
            $saveSetting($f, trim((string)($_POST[$f] ?? '')));
        }
        $pos = in_array($_POST['header_position'] ?? 'left', ['left', 'center', 'right'], true) ? $_POST['header_position'] : 'left';
        $saveSetting('header_position', $pos);
        $uploadImg('site_logo', 'site_logo', 'site-logo');
    } elseif ($activeTab === 'home') {
        $textKeys = [
            'stat_districts_label', 'stat_districts_label_si', 'stat_districts_label_ta',
            'stat_population_label', 'stat_population_label_si', 'stat_population_label_ta',
            'stat_area_label', 'stat_area_label_si', 'stat_area_label_ta',
            'stat_ministries_label', 'stat_ministries_label_si', 'stat_ministries_label_ta',
        ];
        foreach ($textKeys as $f) {
            $saveSetting($f, trim((string)($_POST[$f] ?? '')));
        }
        foreach (['stat_districts', 'stat_population', 'stat_area', 'stat_ministries'] as $sf) {
            $saveSetting($sf, preg_replace('/[^0-9]/', '', (string)($_POST[$sf] ?? '')));
        }
    } elseif ($activeTab === 'sidebar') {
        $sbKeys = [
            'province_emblem_title', 'province_emblem_title_si', 'province_emblem_title_ta',
            'province_emblem_subtitle', 'province_emblem_subtitle_si', 'province_emblem_subtitle_ta', 'province_emblem_link',
            'special_banner_title', 'special_banner_title_si', 'special_banner_title_ta', 'special_banner_link',
            'iau_title', 'iau_title_si', 'iau_title_ta', 'iau_link',
            'qr_code_title', 'qr_code_title_si', 'qr_code_title_ta', 'qr_link',
        ];
        foreach ($sbKeys as $f) {
            $saveSetting($f, trim((string)($_POST[$f] ?? '')));
        }
        $uploadImg('province_emblem_image', 'province_emblem_image', 'province-emblem');
        $uploadImg('special_banner_image', 'special_banner_image', 'special-banner');
        $uploadImg('iau_logo', 'iau_logo', 'iau-logo');
        $uploadImg('qr_code_image', 'qr_code_image', 'qr-code');
    } elseif ($activeTab === 'contact') {
        $cKeys = [
            'address', 'address_si', 'address_ta',
            'phone', 'email', 'facebook', 'twitter', 'youtube',
            'footer_text', 'footer_text_si', 'footer_text_ta',
        ];
        foreach ($cKeys as $f) {
            $saveSetting($f, trim((string)($_POST[$f] ?? '')));
        }
    } elseif ($activeTab === 'about') {
        $savePageByKey = function (string $pkey, string $tEn, string $tSi, string $tTa, string $cEn, string $cSi, string $cTa) use ($conn): void {
            $chk = $conn->prepare("SELECT id FROM pages WHERE page_key=? LIMIT 1");
            $chk->bind_param('s', $pkey);
            $chk->execute();
            $res = $chk->get_result();
            $exists = $res && $res->num_rows > 0;
            $chk->close();
            if ($exists) {
                $st = $conn->prepare("UPDATE pages SET title=?, title_si=?, title_ta=?, content=?, content_si=?, content_ta=? WHERE page_key=?");
                $st->bind_param('sssssss', $tEn, $tSi, $tTa, $cEn, $cSi, $cTa, $pkey);
            } else {
                $st = $conn->prepare("INSERT INTO pages (page_key, title, title_si, title_ta, content, content_si, content_ta, status) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                $st->bind_param('sssssss', $pkey, $tEn, $tSi, $tTa, $cEn, $cSi, $cTa);
            }
            $st->execute();
            $st->close();
        };

        $savePageByKey(
            'about',
            trim((string)($_POST['about_title'] ?? '')),
            trim((string)($_POST['about_title_si'] ?? '')),
            trim((string)($_POST['about_title_ta'] ?? '')),
            trim((string)($_POST['about_content'] ?? '')),
            trim((string)($_POST['about_content_si'] ?? '')),
            trim((string)($_POST['about_content_ta'] ?? ''))
        );

        foreach ([
            'vision_title', 'vision_title_si', 'vision_title_ta',
            'vision_text', 'vision_text_si', 'vision_text_ta',
            'mission_title', 'mission_title_si', 'mission_title_ta',
            'mission_text', 'mission_text_si', 'mission_text_ta',
        ] as $vmk) {
            $saveSetting($vmk, trim((string)($_POST[$vmk] ?? '')));
        }

        $savePageByKey(
            'cm_message',
            trim((string)($_POST['cm_msg_title'] ?? '')),
            trim((string)($_POST['cm_msg_title_si'] ?? '')),
            trim((string)($_POST['cm_msg_title_ta'] ?? '')),
            trim((string)($_POST['cm_msg_content'] ?? '')),
            trim((string)($_POST['cm_msg_content_si'] ?? '')),
            trim((string)($_POST['cm_msg_content_ta'] ?? ''))
        );
    }

    if ($err === '') {
        $msg = 'Settings saved successfully for this section!';
    }
}

// Fetch all settings
$settings = [];
$r = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($r) {
    while ($row = $r->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$aboutPages = [];
$pr = @$conn->query("SELECT * FROM pages WHERE page_key IN ('about', 'cm_message')");
if ($pr) {
    while ($prow = $pr->fetch_assoc()) {
        $aboutPages[$prow['page_key']] = $prow;
    }
}

include 'includes/admin-header.php';
?>

<style>
    .settings-nav-panel {
        background: rgba(255, 255, 255, 0.78);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(107, 20, 35, 0.14);
        border-radius: 18px;
        padding: 12px 14px;
        box-shadow: 0 8px 24px rgba(42, 6, 12, 0.06);
        margin-bottom: 22px;
    }
    .settings-tab-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 15px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        color: #475569;
        background: rgba(107, 20, 35, 0.05);
        border: 1px solid rgba(107, 20, 35, 0.10);
        transition: all 0.2s ease;
    }
    .settings-tab-pill:hover {
        background: rgba(107, 20, 35, 0.12);
        color: #6b1423;
    }
    .settings-tab-pill.active {
        background: linear-gradient(135deg, #6b1423 0%, #8e1e31 100%);
        color: #ffffff;
        border-color: #c8a415;
        box-shadow: 0 4px 12px rgba(107, 20, 35, 0.24);
    }
    .settings-sub-divider {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: #8a6d04;
        margin: 10px 0 8px;
    }
    .lang-group-card {
        background: rgba(255, 255, 255, 0.65);
        border: 1px solid rgba(107, 20, 35, 0.12);
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 16px;
    }
</style>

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

<!-- Content Area Section Navigation Panel -->
<div class="settings-nav-panel">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <span class="fw-bold small text-uppercase" style="color:#6b1423;letter-spacing:0.6px;">
            <i class="fas fa-sliders-h me-1"></i> Website Sections &amp; Content Settings
        </span>
        <button type="button" id="btnAutoTranslateSettings" class="btn btn-primary btn-sm px-3 fw-semibold" style="border-radius:10px;">
            <i class="fas fa-sparkles me-1"></i> Auto-Translate All Languages
        </button>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="settings.php?tab=general" class="settings-tab-pill <?= $activeTab === 'general' ? 'active' : '' ?>">
            <i class="fas fa-user-tie"></i> General &amp; Governor
        </a>
        <a href="settings.php?tab=about" class="settings-tab-pill <?= $activeTab === 'about' ? 'active' : '' ?>">
            <i class="fas fa-info-circle"></i> About
        </a>
        <a href="settings.php?tab=header" class="settings-tab-pill <?= $activeTab === 'header' ? 'active' : '' ?>">
            <i class="fas fa-window-maximize"></i> Header &amp; Brand
        </a>
        <a href="settings.php?tab=home" class="settings-tab-pill <?= $activeTab === 'home' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar"></i> Home Statistics
        </a>
        <a href="settings.php?tab=sidebar" class="settings-tab-pill <?= $activeTab === 'sidebar' ? 'active' : '' ?>">
            <i class="fas fa-columns"></i> Sidebar &amp; Banners
        </a>
        <a href="settings.php?tab=contact" class="settings-tab-pill <?= $activeTab === 'contact' ? 'active' : '' ?>">
            <i class="fas fa-address-card"></i> Contact, Social &amp; Footer
        </a>
    </div>

    <div class="settings-sub-divider">Other Dedicated Section Managers</div>
    <div class="d-flex flex-wrap gap-2">
        <a href="sliders.php" class="settings-tab-pill"><i class="fas fa-images"></i> Hero Sliders</a>
        <a href="vision-mission.php" class="settings-tab-pill"><i class="fas fa-bullseye"></i> Vision &amp; Mission</a>
        <a href="officials.php" class="settings-tab-pill"><i class="fas fa-users"></i> Ministry Officials</a>
        <a href="quick-links.php" class="settings-tab-pill"><i class="fas fa-link"></i> Quick Links</a>
        <a href="custom-pages.php" class="settings-tab-pill"><i class="fas fa-file-alt"></i> Custom Pages</a>
        <a href="site-texts.php" class="settings-tab-pill"><i class="fas fa-language"></i> All Site Texts</a>
    </div>
</div>

<form method="POST" action="settings.php?tab=<?= htmlspecialchars($activeTab) ?>" enctype="multipart/form-data" id="settingsForm">
    <?= csrf_field() ?>
    <input type="hidden" name="save_settings_tab" value="1">
    <input type="hidden" name="active_tab" value="<?= htmlspecialchars($activeTab) ?>">

    <?php if ($activeTab === 'general'): ?>
    <div class="admin-form-card">
        <h5 class="fw-bold mb-3" style="color:#6b1423;"><i class="fas fa-user-tie me-2"></i>General &amp; Governor Settings</h5>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="lang-group-card">
                    <h6 class="fw-bold mb-3" style="color:#6b1423;">Governor Name (All 3 Languages)</h6>
                    <div class="row g-3 tr-group">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">English</label>
                            <input type="text" class="form-control tr-en" name="chief_minister_name" value="<?= htmlspecialchars($settings['chief_minister_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Sinhala</label>
                            <input type="text" class="form-control tr-si" name="chief_minister_name_si" value="<?= htmlspecialchars($settings['chief_minister_name_si'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tamil</label>
                            <input type="text" class="form-control tr-ta" name="chief_minister_name_ta" value="<?= htmlspecialchars($settings['chief_minister_name_ta'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="lang-group-card text-center">
                    <h6 class="fw-bold mb-2" style="color:#6b1423;">Governor Photo</h6>
                    <img src="../<?= htmlspecialchars($settings['cm_photo'] ?? 'assets/images/cm-photo.jpg') ?>"
                         alt="Governor" class="rounded-circle mb-3"
                         style="width:120px;height:120px;object-fit:cover;border:3px solid #c8a415;"
                         onerror="this.src='https://via.placeholder.com/120x120/6b1423/fff?text=Photo'">
                    <input type="file" class="form-control form-control-sm" name="cm_photo" accept="image/*">
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
            <i class="fas fa-save me-2"></i>Save General Settings
        </button>
    </div>

    <?php elseif ($activeTab === 'about'):
        $pgAbout = $aboutPages['about'] ?? [];
        $pgCmMsg = $aboutPages['cm_message'] ?? [];
    ?>
    <div class="admin-form-card">
        <h5 class="fw-bold mb-1" style="color:#6b1423;"><i class="fas fa-info-circle me-2"></i>About Sections (All 3 Languages)</h5>
        <p class="text-muted small mb-4">Edit all 3 pages under the public About menu: About Chief Ministry, Vision &amp; Mission, and Hon. Governor's Message.</p>

        <!-- 1. About Chief Ministry -->
        <div class="lang-group-card">
            <h6 class="fw-bold mb-3" style="color:#6b1423;">1. About Chief Ministry</h6>
            <div class="row g-2 tr-group mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Page Title (English)</label>
                    <input type="text" class="form-control tr-en" name="about_title" value="<?= htmlspecialchars((string)($pgAbout['title'] ?? 'About Chief Ministry')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Page Title (Sinhala)</label>
                    <input type="text" class="form-control tr-si" name="about_title_si" value="<?= htmlspecialchars((string)($pgAbout['title_si'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Page Title (Tamil)</label>
                    <input type="text" class="form-control tr-ta" name="about_title_ta" value="<?= htmlspecialchars((string)($pgAbout['title_ta'] ?? '')) ?>">
                </div>
            </div>
            <div class="row g-2 tr-group">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Content (English)</label>
                    <textarea class="form-control js-autogrow tr-en" name="about_content" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($pgAbout['content'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Content (Sinhala)</label>
                    <textarea class="form-control js-autogrow tr-si" name="about_content_si" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($pgAbout['content_si'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Content (Tamil)</label>
                    <textarea class="form-control js-autogrow tr-ta" name="about_content_ta" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($pgAbout['content_ta'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <!-- 2. Vision & Mission -->
        <div class="lang-group-card">
            <h6 class="fw-bold mb-3" style="color:#6b1423;">2. Vision &amp; Mission</h6>
            <div class="row g-2 tr-group mb-2">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Vision Heading (English)</label>
                    <input type="text" class="form-control tr-en" name="vision_title" value="<?= htmlspecialchars($settings['vision_title'] ?? 'Our Vision') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Vision Heading (Sinhala)</label>
                    <input type="text" class="form-control tr-si" name="vision_title_si" value="<?= htmlspecialchars($settings['vision_title_si'] ?? 'අපගේ දැක්ම') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Vision Heading (Tamil)</label>
                    <input type="text" class="form-control tr-ta" name="vision_title_ta" value="<?= htmlspecialchars($settings['vision_title_ta'] ?? '') ?>">
                </div>
            </div>
            <div class="row g-2 tr-group mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Vision Text (English)</label>
                    <textarea class="form-control js-autogrow tr-en" name="vision_text" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($settings['vision_text'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Vision Text (Sinhala)</label>
                    <textarea class="form-control js-autogrow tr-si" name="vision_text_si" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($settings['vision_text_si'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Vision Text (Tamil)</label>
                    <textarea class="form-control js-autogrow tr-ta" name="vision_text_ta" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($settings['vision_text_ta'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="row g-2 tr-group mb-2">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mission Heading (English)</label>
                    <input type="text" class="form-control tr-en" name="mission_title" value="<?= htmlspecialchars($settings['mission_title'] ?? 'Our Mission') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mission Heading (Sinhala)</label>
                    <input type="text" class="form-control tr-si" name="mission_title_si" value="<?= htmlspecialchars($settings['mission_title_si'] ?? 'අපගේ මෙහෙවර') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mission Heading (Tamil)</label>
                    <input type="text" class="form-control tr-ta" name="mission_title_ta" value="<?= htmlspecialchars($settings['mission_title_ta'] ?? '') ?>">
                </div>
            </div>
            <div class="row g-2 tr-group">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mission Text (English)</label>
                    <textarea class="form-control js-autogrow tr-en" name="mission_text" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($settings['mission_text'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mission Text (Sinhala)</label>
                    <textarea class="form-control js-autogrow tr-si" name="mission_text_si" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($settings['mission_text_si'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mission Text (Tamil)</label>
                    <textarea class="form-control js-autogrow tr-ta" name="mission_text_ta" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($settings['mission_text_ta'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <!-- 3. Hon. Governor's Message -->
        <div class="lang-group-card">
            <h6 class="fw-bold mb-3" style="color:#6b1423;">3. Hon. Governor's Message</h6>
            <div class="row g-2 tr-group mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Title (English)</label>
                    <input type="text" class="form-control tr-en" name="cm_msg_title" value="<?= htmlspecialchars((string)($pgCmMsg['title'] ?? "Hon. Governor's Message")) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Title (Sinhala)</label>
                    <input type="text" class="form-control tr-si" name="cm_msg_title_si" value="<?= htmlspecialchars((string)($pgCmMsg['title_si'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Title (Tamil)</label>
                    <input type="text" class="form-control tr-ta" name="cm_msg_title_ta" value="<?= htmlspecialchars((string)($pgCmMsg['title_ta'] ?? '')) ?>">
                </div>
            </div>
            <div class="row g-2 tr-group">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Message Content (English)</label>
                    <textarea class="form-control js-autogrow tr-en" name="cm_msg_content" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($pgCmMsg['content'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Message Content (Sinhala)</label>
                    <textarea class="form-control js-autogrow tr-si" name="cm_msg_content_si" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($pgCmMsg['content_si'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Message Content (Tamil)</label>
                    <textarea class="form-control js-autogrow tr-ta" name="cm_msg_content_ta" rows="4" style="overflow:hidden;resize:none;"><?= htmlspecialchars($setPlain($pgCmMsg['content_ta'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
            <i class="fas fa-save me-2"></i>Save About Sections
        </button>
    </div>

    <?php elseif ($activeTab === 'header'): ?>
    <div class="admin-form-card">
        <h5 class="fw-bold mb-3" style="color:#6b1423;"><i class="fas fa-window-maximize me-2"></i>Header &amp; Brand Settings</h5>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="lang-group-card">
                    <h6 class="fw-bold mb-3" style="color:#6b1423;">Site Title (All 3 Languages)</h6>
                    <div class="row g-3 tr-group">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">English</label>
                            <input type="text" class="form-control tr-en" name="site_title" value="<?= htmlspecialchars($settings['site_title'] ?? 'Chief Ministry') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Sinhala</label>
                            <input type="text" class="form-control tr-si" name="site_title_si" value="<?= htmlspecialchars($settings['site_title_si'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tamil</label>
                            <input type="text" class="form-control tr-ta" name="site_title_ta" value="<?= htmlspecialchars($settings['site_title_ta'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="lang-group-card">
                    <h6 class="fw-bold mb-3" style="color:#6b1423;">Site Subtitle (All 3 Languages)</h6>
                    <div class="row g-3 tr-group">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">English</label>
                            <input type="text" class="form-control tr-en" name="site_subtitle" value="<?= htmlspecialchars($settings['site_subtitle'] ?? 'North Western Province') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Sinhala</label>
                            <input type="text" class="form-control tr-si" name="site_subtitle_si" value="<?= htmlspecialchars($settings['site_subtitle_si'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tamil</label>
                            <input type="text" class="form-control tr-ta" name="site_subtitle_ta" value="<?= htmlspecialchars($settings['site_subtitle_ta'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="lang-group-card">
                    <h6 class="fw-bold mb-3" style="color:#6b1423;">Hero Description / Tagline (All 3 Languages)</h6>
                    <div class="row g-3 tr-group">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">English</label>
                            <textarea rows="3" class="form-control tr-en" name="mission_text"><?= htmlspecialchars($settings['mission_text'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Sinhala</label>
                            <textarea rows="3" class="form-control tr-si" name="mission_text_si"><?= htmlspecialchars($settings['mission_text_si'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tamil</label>
                            <textarea rows="3" class="form-control tr-ta" name="mission_text_ta"><?= htmlspecialchars($settings['mission_text_ta'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="lang-group-card text-center">
                    <h6 class="fw-bold mb-2" style="color:#6b1423;">Header Logo</h6>
                    <?php if (!empty($settings['site_logo'])): ?>
                    <img src="../<?= htmlspecialchars($settings['site_logo']) ?>" alt="Logo" class="mb-2" style="max-height:80px;object-fit:contain;">
                    <?php endif; ?>
                    <input type="file" class="form-control form-control-sm mb-3" name="site_logo" accept="image/*">
                    <label class="form-label fw-semibold small d-block text-start">Logo &amp; Title Position</label>
                    <select class="form-select form-select-sm" name="header_position">
                        <option value="left" <?= ($settings['header_position'] ?? 'left') === 'left' ? 'selected' : '' ?>>Left</option>
                        <option value="center" <?= ($settings['header_position'] ?? '') === 'center' ? 'selected' : '' ?>>Center</option>
                        <option value="right" <?= ($settings['header_position'] ?? '') === 'right' ? 'selected' : '' ?>>Right</option>
                    </select>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
            <i class="fas fa-save me-2"></i>Save Header Settings
        </button>
    </div>

    <?php elseif ($activeTab === 'home'): ?>
    <div class="admin-form-card">
        <h5 class="fw-bold mb-3" style="color:#6b1423;"><i class="fas fa-chart-bar me-2"></i>Home Page Statistics (Numbers &amp; 3-Language Labels)</h5>
        <?php
            $statRows = [
                ['key' => 'stat_districts',  'title' => '1. Districts',  'def' => '2'],
                ['key' => 'stat_population', 'title' => '2. Population', 'def' => '2477000'],
                ['key' => 'stat_area',       'title' => '3. Area (km²)', 'def' => '7888'],
                ['key' => 'stat_ministries', 'title' => '4. Ministries', 'def' => '14'],
            ];
            foreach ($statRows as $sr):
                $k = $sr['key'];
        ?>
        <div class="lang-group-card">
            <h6 class="fw-bold mb-2" style="color:#6b1423;"><?= $sr['title'] ?></h6>
            <div class="row g-3 tr-group">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Value (Number)</label>
                    <input type="text" class="form-control" name="<?= $k ?>" value="<?= htmlspecialchars($settings[$k] ?? $sr['def']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Label (English)</label>
                    <input type="text" class="form-control tr-en" name="<?= $k ?>_label" value="<?= htmlspecialchars($settings[$k . '_label'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Label (Sinhala)</label>
                    <input type="text" class="form-control tr-si" name="<?= $k ?>_label_si" value="<?= htmlspecialchars($settings[$k . '_label_si'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Label (Tamil)</label>
                    <input type="text" class="form-control tr-ta" name="<?= $k ?>_label_ta" value="<?= htmlspecialchars($settings[$k . '_label_ta'] ?? '') ?>">
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
            <i class="fas fa-save me-2"></i>Save Home Statistics
        </button>
    </div>

    <?php elseif ($activeTab === 'sidebar'): ?>
    <div class="admin-form-card">
        <h5 class="fw-bold mb-3" style="color:#6b1423;"><i class="fas fa-columns me-2"></i>Sidebar Cards, Images &amp; Banners (All 3 Languages)</h5>
        <?php
            $sbBlocks = [
                ['prefix' => 'province_emblem', 'title' => 'Province Emblem Card', 'img' => 'province_emblem_image', 'hasSub' => true,  'titlePrefix' => 'province_emblem'],
                ['prefix' => 'special_banner',  'title' => 'Special Banner Card',  'img' => 'special_banner_image',  'hasSub' => false, 'titlePrefix' => 'special_banner'],
                ['prefix' => 'iau',             'title' => 'IAU Unit Card',        'img' => 'iau_logo',              'hasSub' => false, 'titlePrefix' => 'iau'],
                ['prefix' => 'qr',              'title' => 'QR Code Card',         'img' => 'qr_code_image',         'hasSub' => false, 'titlePrefix' => 'qr_code'],
            ];
            foreach ($sbBlocks as $sb):
                $p = $sb['prefix'];
                $tp = $sb['titlePrefix'];
        ?>
        <div class="lang-group-card">
            <h6 class="fw-bold mb-3" style="color:#6b1423;"><?= $sb['title'] ?></h6>
            <div class="row g-3 align-items-center">
                <div class="col-lg-9">
                    <div class="row g-2 tr-group mb-2">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Title (English)</label>
                            <input type="text" class="form-control form-control-sm tr-en" name="<?= $tp ?>_title" value="<?= htmlspecialchars($settings[$tp . '_title'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Title (Sinhala)</label>
                            <input type="text" class="form-control form-control-sm tr-si" name="<?= $tp ?>_title_si" value="<?= htmlspecialchars($settings[$tp . '_title_si'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Title (Tamil)</label>
                            <input type="text" class="form-control form-control-sm tr-ta" name="<?= $tp ?>_title_ta" value="<?= htmlspecialchars($settings[$tp . '_title_ta'] ?? '') ?>">
                        </div>
                    </div>
                    <?php if ($sb['hasSub']): ?>
                    <div class="row g-2 tr-group mb-2">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Subtitle (English)</label>
                            <input type="text" class="form-control form-control-sm tr-en" name="<?= $p ?>_subtitle" value="<?= htmlspecialchars($settings[$p . '_subtitle'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Subtitle (Sinhala)</label>
                            <input type="text" class="form-control form-control-sm tr-si" name="<?= $p ?>_subtitle_si" value="<?= htmlspecialchars($settings[$p . '_subtitle_si'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Subtitle (Tamil)</label>
                            <input type="text" class="form-control form-control-sm tr-ta" name="<?= $p ?>_subtitle_ta" value="<?= htmlspecialchars($settings[$p . '_subtitle_ta'] ?? '') ?>">
                        </div>
                    </div>
                    <?php endif; ?>
                    <div>
                        <label class="form-label fw-semibold small">Target Link (URL)</label>
                        <input type="text" class="form-control form-control-sm" name="<?= $p ?>_link" value="<?= htmlspecialchars($settings[$p . '_link'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-lg-3 text-center">
                    <?php if (!empty($settings[$sb['img']])): ?>
                    <img src="../<?= htmlspecialchars($settings[$sb['img']]) ?>" alt="" class="rounded mb-2" style="max-height:75px;object-fit:contain;">
                    <?php endif; ?>
                    <input type="file" class="form-control form-control-sm" name="<?= $sb['img'] ?>" accept="image/*">
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
            <i class="fas fa-save me-2"></i>Save Sidebar &amp; Banners
        </button>
    </div>

    <?php elseif ($activeTab === 'contact'): ?>
    <div class="admin-form-card">
        <h5 class="fw-bold mb-3" style="color:#6b1423;"><i class="fas fa-address-card me-2"></i>Contact, Social Media &amp; Footer (All 3 Languages)</h5>
        <div class="lang-group-card">
            <h6 class="fw-bold mb-3" style="color:#6b1423;">Office Address</h6>
            <div class="row g-3 tr-group">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Address (English)</label>
                    <textarea class="form-control tr-en" name="address" rows="2"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Address (Sinhala)</label>
                    <textarea class="form-control tr-si" name="address_si" rows="2"><?= htmlspecialchars($settings['address_si'] ?? '') ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Address (Tamil)</label>
                    <textarea class="form-control tr-ta" name="address_ta" rows="2"><?= htmlspecialchars($settings['address_ta'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="lang-group-card">
            <h6 class="fw-bold mb-3" style="color:#6b1423;">Phone, Email &amp; Social Media Links</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Phone</label>
                    <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($settings['email'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Facebook URL</label>
                    <input type="text" class="form-control" name="facebook" value="<?= htmlspecialchars($settings['facebook'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">X / Twitter URL</label>
                    <input type="text" class="form-control" name="twitter" value="<?= htmlspecialchars($settings['twitter'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">YouTube URL</label>
                    <input type="text" class="form-control" name="youtube" value="<?= htmlspecialchars($settings['youtube'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="lang-group-card">
            <h6 class="fw-bold mb-3" style="color:#6b1423;">Footer Copyright Text</h6>
            <div class="row g-3 tr-group">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Footer Text (English)</label>
                    <input type="text" class="form-control tr-en" name="footer_text" value="<?= htmlspecialchars($settings['footer_text'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Footer Text (Sinhala)</label>
                    <input type="text" class="form-control tr-si" name="footer_text_si" value="<?= htmlspecialchars($settings['footer_text_si'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Footer Text (Tamil)</label>
                    <input type="text" class="form-control tr-ta" name="footer_text_ta" value="<?= htmlspecialchars($settings['footer_text_ta'] ?? '') ?>">
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="border-radius:24px;">
            <i class="fas fa-save me-2"></i>Save Contact &amp; Footer
        </button>
    </div>
    <?php endif; ?>
</form>

<script>
(function () {
    async function tr(text, sl, tl) {
        if (!text.trim()) return '';
        try {
            const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${tl}&dt=t&q=${encodeURIComponent(text)}`;
            const res = await fetch(url);
            if (res.ok) {
                const data = await res.json();
                const out = Array.isArray(data?.[0]) ? data[0].map(p => p[0] || '').join('') : '';
                if (out) return out;
            }
        } catch (_) {}
        const mmUrl = `https://api.mymemory.translated.net/get?q=${encodeURIComponent(text)}&langpair=${sl}|${tl}`;
        const mmRes = await fetch(mmUrl);
        if (!mmRes.ok) throw new Error('Translation failed');
        const mmData = await mmRes.json();
        return mmData?.responseData?.translatedText || text;
    }

    document.getElementById('btnAutoTranslateSettings')?.addEventListener('click', async function () {
        const groups = Array.from(document.querySelectorAll('.tr-group'));
        if (!groups.length) return;
        const orig = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
        try {
            for (const g of groups) {
                const map = {
                    en: g.querySelector('.tr-en'),
                    si: g.querySelector('.tr-si'),
                    ta: g.querySelector('.tr-ta')
                };
                const src = ['en', 'si', 'ta'].find(k => map[k] && map[k].value.trim() !== '');
                if (!src) continue;
                const txt = map[src].value.trim();
                await Promise.all(['en', 'si', 'ta'].filter(k => k !== src && map[k]).map(async k => {
                    if (map[k].value.trim() === '') {
                        map[k].value = await tr(txt, src, k);
                    }
                }));
            }
        } catch (e) {
            alert('Auto-translate requires an active internet connection.');
        } finally {
            this.disabled = false;
            this.innerHTML = orig;
        }
    });

    // Add per-section Auto-Translate button inside every .lang-group-card that has .tr-group
    document.querySelectorAll('.lang-group-card').forEach((card, i) => {
        const trGroup = card.querySelector('.tr-group');
        if (!trGroup) return;
        const heading = card.querySelector('h6');
        if (!heading) return;

        const wrap = document.createElement('div');
        wrap.className = 'd-flex flex-wrap justify-content-between align-items-center gap-2 mb-3';
        heading.classList.remove('mb-3', 'mb-2');
        heading.classList.add('mb-0');
        heading.parentNode.insertBefore(wrap, heading);
        wrap.appendChild(heading);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.id = 'btnAutoTrCard_' + i;
        btn.className = 'btn btn-primary btn-sm px-3 fw-semibold js-tr-group-btn';
        btn.style.borderRadius = '10px';
        btn.innerHTML = '<i class="fas fa-sparkles me-1"></i> Auto-Translate';
        wrap.appendChild(btn);

        btn.addEventListener('click', async () => {
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>...';
            try {
                for (const g of card.querySelectorAll('.tr-group')) {
                    const map = {
                        en: g.querySelector('.tr-en'),
                        si: g.querySelector('.tr-si'),
                        ta: g.querySelector('.tr-ta')
                    };
                    const src = ['en', 'si', 'ta'].find(k => map[k] && map[k].value.trim() !== '');
                    if (!src) continue;
                    const txt = map[src].value.trim();
                    const emptyTargets = ['en', 'si', 'ta'].filter(k => k !== src && map[k] && map[k].value.trim() === '');
                    const targets = emptyTargets.length > 0 ? emptyTargets : ['en', 'si', 'ta'].filter(k => k !== src && map[k]);
                    await Promise.all(targets.map(async k => {
                        map[k].value = await tr(txt, src, k);
                    }));
                }
            } catch (e) {
                alert('Auto-translate requires an active internet connection.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        });
    });
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
