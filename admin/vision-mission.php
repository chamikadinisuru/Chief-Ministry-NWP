<?php
require_once 'includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Vision & Mission';
$msg = '';

$textFields = [
    'vision_page_title', 'vision_page_title_si', 'vision_page_title_ta',
    'vision_title', 'vision_title_si', 'vision_title_ta',
    'vision_text', 'vision_text_si', 'vision_text_ta',
    'mission_title', 'mission_title_si', 'mission_title_ta',
    'mission_text', 'mission_text_si', 'mission_text_ta',
];

function vmSaveSetting($conn, $key, $value) {
    $st = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $st->bind_param('ss', $key, $value);
    $st->execute();
    $st->close();
}

function vmPlain($val) {
    $s = str_ireplace(['<br>', '<br/>', '<br />', '</p>'], ["\n", "\n", "\n", "\n"], (string)$val);
    return trim(html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail();
    }
    foreach ($textFields as $field) {
        vmSaveSetting($conn, $field, trim((string)($_POST[$field] ?? '')));
    }

    // Logo uploads via PHP GD
    foreach (['vision_logo', 'mission_logo'] as $imgField) {
        if (!empty($_FILES[$imgField]['name'])) {
            $up = safe_image_upload($_FILES[$imgField], '../uploads', $imgField . '_');
            if ($up['path']) {
                vmSaveSetting($conn, $imgField, 'uploads/' . $up['path']);
            }
        }
        if (!empty($_POST['remove_' . $imgField])) {
            vmSaveSetting($conn, $imgField, '');
        }
    }

    $msg = 'success:Vision & Mission page saved successfully!';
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
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($text) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
<div class="row g-4">

    <div class="col-12">
        <div class="admin-form-card">
            <h5 class="fw-bold mb-3" style="color:#6b1423;"><i class="fas fa-flag me-2"></i>Page Title</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Page Title (English)</label>
                    <input type="text" class="form-control" name="vision_page_title"
                           value="<?= htmlspecialchars($settings['vision_page_title'] ?? 'Vision & Mission') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Page Title (Sinhala)</label>
                    <input type="text" class="form-control" name="vision_page_title_si"
                           value="<?= htmlspecialchars($settings['vision_page_title_si'] ?? 'දැක්ම සහ මෙහෙවර') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Page Title (Tamil)</label>
                    <input type="text" class="form-control" name="vision_page_title_ta"
                           value="<?= htmlspecialchars($settings['vision_page_title_ta'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- VISION -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <h5 class="fw-bold mb-3" style="color:#6b1423;"><i class="fas fa-eye me-2"></i>Vision Section</h5>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small">Section Logo</label>
                    <input type="file" class="form-control" name="vision_logo" accept="image/*" id="visionLogoInput">
                    <?php if (!empty($settings['vision_logo'])): ?>
                    <div class="d-flex align-items-center gap-3 mt-2 p-2 border rounded">
                        <img src="../<?= htmlspecialchars($settings['vision_logo']) ?>" height="52"
                             style="object-fit:contain;" onerror="this.style.display='none'">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_vision_logo"
                                   value="1" id="removeVisionLogo">
                            <label class="form-check-label small text-danger" for="removeVisionLogo">Remove logo</label>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div id="visionLogoPreview" class="mt-2"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Heading (English)</label>
                    <input type="text" class="form-control" name="vision_title"
                           value="<?= htmlspecialchars($settings['vision_title'] ?? 'Our Vision') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Heading (Sinhala)</label>
                    <input type="text" class="form-control" name="vision_title_si"
                           value="<?= htmlspecialchars($settings['vision_title_si'] ?? 'අපගේ දැක්ම') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Heading (Tamil)</label>
                    <input type="text" class="form-control" name="vision_title_ta"
                           value="<?= htmlspecialchars($settings['vision_title_ta'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Vision Text (English)</label>
                    <textarea class="form-control js-autogrow" name="vision_text" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars(vmPlain($settings['vision_text'] ?? '')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Vision Text (Sinhala)</label>
                    <textarea class="form-control js-autogrow" name="vision_text_si" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars(vmPlain($settings['vision_text_si'] ?? '')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Vision Text (Tamil)</label>
                    <textarea class="form-control js-autogrow" name="vision_text_ta" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars(vmPlain($settings['vision_text_ta'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- MISSION -->
    <div class="col-lg-6">
        <div class="admin-form-card h-100">
            <h5 class="fw-bold mb-3" style="color:#6b1423;"><i class="fas fa-bullseye me-2"></i>Mission Section</h5>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small">Section Logo</label>
                    <input type="file" class="form-control" name="mission_logo" accept="image/*" id="missionLogoInput">
                    <?php if (!empty($settings['mission_logo'])): ?>
                    <div class="d-flex align-items-center gap-3 mt-2 p-2 border rounded">
                        <img src="../<?= htmlspecialchars($settings['mission_logo']) ?>" height="52"
                             style="object-fit:contain;" onerror="this.style.display='none'">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_mission_logo"
                                   value="1" id="removeMissionLogo">
                            <label class="form-check-label small text-danger" for="removeMissionLogo">Remove logo</label>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div id="missionLogoPreview" class="mt-2"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Heading (English)</label>
                    <input type="text" class="form-control" name="mission_title"
                           value="<?= htmlspecialchars($settings['mission_title'] ?? 'Our Mission') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Heading (Sinhala)</label>
                    <input type="text" class="form-control" name="mission_title_si"
                           value="<?= htmlspecialchars($settings['mission_title_si'] ?? 'අපගේ මෙහෙවර') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Heading (Tamil)</label>
                    <input type="text" class="form-control" name="mission_title_ta"
                           value="<?= htmlspecialchars($settings['mission_title_ta'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Mission Text (English)</label>
                    <textarea class="form-control js-autogrow" name="mission_text" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars(vmPlain($settings['mission_text'] ?? '')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Mission Text (Sinhala)</label>
                    <textarea class="form-control js-autogrow" name="mission_text_si" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars(vmPlain($settings['mission_text_si'] ?? '')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Mission Text (Tamil)</label>
                    <textarea class="form-control js-autogrow" name="mission_text_ta" rows="2" style="overflow:hidden;resize:none;"><?= htmlspecialchars(vmPlain($settings['mission_text_ta'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <button type="submit" class="btn btn-primary px-5 py-2 fw-semibold" style="border-radius:24px;">
            <i class="fas fa-save me-2"></i>Save Vision &amp; Mission
        </button>
        <a href="../pages/vision.php" target="_blank" class="btn btn-outline-primary px-4 py-2 ms-2" style="border-radius:24px;">
            <i class="fas fa-eye me-1"></i>View Page
        </a>
    </div>
</div>
</form>

<script>
function vmPreview(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    if (!input || !preview) return;
    input.addEventListener('change', function () {
        if (this.files[0]) {
            const reader = new FileReader();
            reader.onload = e => {
                preview.innerHTML = '<img src="' + e.target.result + '" style="height:56px;object-fit:contain;border-radius:6px;">';
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
}
vmPreview('visionLogoInput', 'visionLogoPreview');
vmPreview('missionLogoInput', 'missionLogoPreview');

document.querySelectorAll('.js-autogrow').forEach(el => {
    const fit = () => {
        el.style.height = 'auto';
        el.style.height = el.scrollHeight + 'px';
    };
    fit();
    el.addEventListener('input', fit);
});
</script>

<?php include 'includes/admin-footer.php'; ?>
