<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Site Texts';
$msg = '';
$siDefaults = require '../includes/lang-defaults.php';
$taDefaults = is_file('../includes/lang-defaults-ta.php') ? require '../includes/lang-defaults-ta.php' : [];

/**
 * All editable labels / headings used across the public site.
 * key => [label, default]
 */
$textGroups = [
    'Home Page' => [
        'home_ticker_label'         => ['News Ticker Label', 'LATEST NEWS'],
        'home_leadership_title'     => ['Leadership Section Title', 'Leadership'],
        'home_news_title'           => ['Latest News Section Title', 'Latest News'],
        'home_announcements_title'  => ['Announcements Section Title', 'Announcements'],
        'home_gallery_title'        => ['Photo Gallery Section Title', 'Photo Gallery'],
        'label_view_all'            => ['"View All" Button Text', 'View All'],
        'label_read_more'           => ['"Read More" Button Text', 'Read More'],
    ],
    'Sidebar' => [
        'sidebar_quick_links_title' => ['Quick Links Title', 'Quick Links'],
        'sidebar_downloads_title'   => ['Downloads Title', 'Downloads'],
        'sidebar_all_downloads'     => ['"All Downloads" Button Text', 'All Downloads'],
        'sidebar_iau_subtitle'      => ['IAU Unit Subtitle', 'Internal Audit Unit'],
        'sidebar_iau_cta'           => ['IAU Inquiry Ribbon Text', 'Submit Your Inquiry'],
        'sidebar_qr_scan_text'      => ['QR Code Caption', 'Scan to visit our website'],
    ],
    'Footer' => [
        'footer_quick_links_title' => ['Footer Quick Links Title', 'Quick Links'],
        'footer_gov_links_title'   => ['Footer Government Links Title', 'Government Links'],
        'footer_follow_us_title'   => ['Footer Follow Us Title', 'Follow Us'],
        'footer_scan_text'         => ['Footer QR Caption', 'Scan to visit'],
    ],
    'Page Headings' => [
        'page_news_title'          => ['News Page Title', 'News & Announcements'],
        'page_announcements_title' => ['Announcements Page Title', 'Announcements'],
        'page_gallery_title'       => ['Gallery Page Title', 'Photo Gallery'],
        'page_downloads_title'     => ['Downloads Page Title', 'Downloads'],
        'page_contact_title'       => ['Contact Page Title', 'Contact Us'],
        'contact_info_title'       => ['Contact Page - Info Section Title', 'Contact Information'],
        'contact_location_title'   => ['Contact Page - Location Title', 'Our Location'],
        'contact_officials_title'     => ['Contact Page - Officials Section Title', 'Ministry Secretary & Senior Officers'],
        'contact_officials_subtitle'  => ['Contact Page - Officials Subtitle', 'Secretary, additional secretaries and other senior officers'],
        'contact_official_office'     => ['Officials - "Office" Label', 'Office'],
        'contact_official_mobile'     => ['Officials - "Mobile" Label', 'Mobile'],
        'contact_official_fax'        => ['Officials - "Fax" Label', 'Fax'],
        'contact_official_email'      => ['Officials - "Email" Label', 'Email'],
        'page_cm_message_title'    => ['Governor Message Page Title', "Hon. Governor's Message"],
        'page_cm_message_heading'  => ['Governor Message Section Heading', 'Message from the Hon. Governor'],
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($textGroups as $group) {
        foreach ($group as $key => $meta) {
            $val = $conn->real_escape_string(trim($_POST[$key] ?? ''));
            $conn->query("INSERT INTO settings (setting_key,setting_value) VALUES ('$key','$val')
                          ON DUPLICATE KEY UPDATE setting_value='$val'");

            $valSi = $conn->real_escape_string(trim($_POST[$key . '_si'] ?? ''));
            $keySi = $conn->real_escape_string($key . '_si');
            $conn->query("INSERT INTO settings (setting_key,setting_value) VALUES ('$keySi','$valSi')
                          ON DUPLICATE KEY UPDATE setting_value='$valSi'");

            $valTa = $conn->real_escape_string(trim($_POST[$key . '_ta'] ?? ''));
            $keyTa = $conn->real_escape_string($key . '_ta');
            $conn->query("INSERT INTO settings (setting_key,setting_value) VALUES ('$keyTa','$valTa')
                          ON DUPLICATE KEY UPDATE setting_value='$valTa'");
        }
    }
    $msg = 'success:Site texts saved successfully!';
}

$settings = [];
$r = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($r) {
    while ($row = $r->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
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
    Edit the headings, labels and button texts shown on the public website across English, Sinhala and Tamil.
    Leave a field empty to use the default text shown in grey.
</div>

<form method="POST">
    <div class="row g-4">
        <?php foreach ($textGroups as $groupName => $group): ?>
        <div class="col-lg-6">
            <div class="admin-form-card h-100">
                <h5 class="fw-bold mb-4">
                    <i class="fas fa-font me-2 text-primary"></i><?= htmlspecialchars($groupName) ?>
                </h5>
                <div class="row g-3">
                    <?php foreach ($group as $key => $meta): ?>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="txt_<?= htmlspecialchars($key) ?>">
                            <?= htmlspecialchars($meta[0]) ?>
                        </label>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">EN</span>
                                    <input type="text" class="form-control"
                                           id="txt_<?= htmlspecialchars($key) ?>"
                                           name="<?= htmlspecialchars($key) ?>"
                                           value="<?= htmlspecialchars($settings[$key] ?? '') ?>"
                                           placeholder="<?= htmlspecialchars($meta[1]) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">SI</span>
                                    <input type="text" class="form-control"
                                           id="txt_<?= htmlspecialchars($key) ?>_si"
                                           name="<?= htmlspecialchars($key) ?>_si"
                                           lang="si"
                                           value="<?= htmlspecialchars($settings[$key . '_si'] ?? '') ?>"
                                           placeholder="<?= htmlspecialchars($siDefaults[$key] ?? $meta[1]) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">TA</span>
                                    <input type="text" class="form-control"
                                           id="txt_<?= htmlspecialchars($key) ?>_ta"
                                           name="<?= htmlspecialchars($key) ?>_ta"
                                           lang="ta"
                                           value="<?= htmlspecialchars($settings[$key . '_ta'] ?? '') ?>"
                                           placeholder="<?= htmlspecialchars($taDefaults[$key] ?? $meta[1]) ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="col-12 d-flex justify-content-end align-items-center gap-2">
            <a href="../index.php" target="_blank" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold" style="font-size:13px;border-radius:20px;">
                <i class="fas fa-eye me-1"></i>View Website
            </a>
            <button type="submit" class="btn btn-primary btn-sm px-4 py-2 fw-semibold" style="font-size:13px;border-radius:20px;">
                <i class="fas fa-save me-1"></i>Save Site Texts
            </button>
        </div>
    </div>
</form>

<?php include 'includes/admin-footer.php'; ?>
