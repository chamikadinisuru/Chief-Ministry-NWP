<?php
require_once 'db.php';

// Public-site language handling (skipped inside the admin panel).
// Provides LANG / IS_SI, lang(), langContent(), t(), langSetting() and langSwitchUrl().
if (strpos((string)($_SERVER['PHP_SELF'] ?? ''), '/admin/') === false) {
    require_once __DIR__ . '/lang.php';
}

// Get setting value
function getSetting($key) {
    global $conn;
    $key = $conn->real_escape_string($key);
    $result = $conn->query("SELECT setting_value FROM settings WHERE setting_key='$key'");
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['setting_value'];
    }
    return '';
}

// Get all settings as array
function getAllSettings() {
    global $conn;
    $settings = [];
    $result = $conn->query("SELECT setting_key, setting_value FROM settings");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings;
}

// Editable site text/labels (managed in Admin > Site Texts).
// Language-aware: in Sinhala mode the "<key>_si" value is used, then a
// built-in Sinhala default, then the saved English value / passed default.
function siteText($key, $default = '') {
    static $cache = null;
    if ($cache === null) {
        $cache = getAllSettings();
    }

    if (defined('IS_SI') && IS_SI) {
        $si = trim((string)($cache[$key . '_si'] ?? ''));
        if ($si !== '') {
            return $si;
        }
        $siDefault = function_exists('siDefaultText') ? siDefaultText($key) : '';
        if ($siDefault !== '') {
            return $siDefault;
        }
    } elseif (defined('IS_TA') && IS_TA) {
        $ta = trim((string)($cache[$key . '_ta'] ?? ''));
        if ($ta !== '') {
            return $ta;
        }
        $taDefault = function_exists('taDefaultText') ? taDefaultText($key) : '';
        if ($taDefault !== '') {
            return $taDefault;
        }
        if ($default !== '') {
            return $default;
        }
    }

    $val = trim((string)($cache[$key] ?? ''));
    return $val !== '' ? $val : $default;
}

// Get active sliders
function getSliders() {
    global $conn;
    $result = $conn->query("SELECT * FROM sliders WHERE status=1 ORDER BY sort_order ASC");
    $sliders = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $sliders[] = $row;
        }
    }
    return $sliders;
}

// Get latest news
function getLatestNews($limit = 6, $category = '') {
    global $conn;
    $where = "status=1";
    if ($category) {
        $cat = $conn->real_escape_string($category);
        $where .= " AND category='$cat'";
    }
    $limit = (int)$limit;
    $result = $conn->query("SELECT * FROM news WHERE $where ORDER BY created_at DESC LIMIT $limit");
    $news = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $news[] = $row;
        }
    }
    return $news;
}

// Get single news item
function getNewsById($id) {
    global $conn;
    $id = (int)$id;
    $result = $conn->query("SELECT * FROM news WHERE id=$id AND status=1");
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// ── NEWS ATTACHMENTS (PDF / DOC / ...) ───────────────

// Returns attachment details for a news row, or null when it has none.
function newsAttachment(array $row): ?array {
    $file = trim((string)($row['attachment'] ?? ''));
    if ($file === '') {
        return null;
    }

    $name = trim((string)($row['attachment_name'] ?? ''));
    if ($name === '') {
        $name = $file;
    }

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    return [
        'file'   => $file,
        'name'   => $name,
        'ext'    => $ext,
        'size'   => (int)($row['attachment_size'] ?? 0),
        'is_pdf' => $ext === 'pdf',
        'url'    => 'uploads/news/docs/' . $file,
    ];
}

// Icon + colour for a document type (used by public pages and the admin).
function attachmentMeta(string $ext): array {
    $ext = strtolower($ext);
    switch ($ext) {
        case 'pdf':
            return ['icon' => 'fas fa-file-pdf', 'color' => '#c0392b', 'label' => 'PDF'];
        case 'doc':
        case 'docx':
        case 'rtf':
        case 'odt':
            return ['icon' => 'fas fa-file-word', 'color' => '#2b579a', 'label' => strtoupper($ext)];
        case 'xls':
        case 'xlsx':
        case 'csv':
            return ['icon' => 'fas fa-file-excel', 'color' => '#1e7145', 'label' => strtoupper($ext)];
        case 'ppt':
        case 'pptx':
            return ['icon' => 'fas fa-file-powerpoint', 'color' => '#d24726', 'label' => strtoupper($ext)];
        case 'zip':
        case 'rar':
        case '7z':
            return ['icon' => 'fas fa-file-archive', 'color' => '#6b7280', 'label' => strtoupper($ext)];
        case 'txt':
            return ['icon' => 'fas fa-file-alt', 'color' => '#4b5563', 'label' => 'TXT'];
        default:
            return ['icon' => 'fas fa-file-alt', 'color' => '#4b5563', 'label' => strtoupper($ext !== '' ? $ext : 'FILE')];
    }
}

// Human readable file size, e.g. 1.2 MB
function formatFileSize(int $bytes): string {
    if ($bytes <= 0) {
        return '';
    }
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    $value = (float)$bytes;
    while ($value >= 1024 && $i < count($units) - 1) {
        $value /= 1024;
        $i++;
    }
    $decimals = ($i === 0 || $value >= 100) ? 0 : 1;
    return number_format($value, $decimals) . ' ' . $units[$i];
}

// Get page content
function getPage($key) {
    global $conn;
    $key = $conn->real_escape_string($key);
    $result = $conn->query("SELECT * FROM pages WHERE page_key='$key' AND status=1");
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// Get gallery images
function getGallery($limit = 12) {
    global $conn;
    $limit = (int)$limit;
    $result = $conn->query("SELECT * FROM gallery WHERE status=1 ORDER BY created_at DESC LIMIT $limit");
    $gallery = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $gallery[] = $row;
        }
    }
    return $gallery;
}

// Get downloads
function getDownloads($limit = 10) {
    global $conn;
    $limit = (int)$limit;
    $result = $conn->query("SELECT * FROM downloads WHERE status=1 ORDER BY created_at DESC LIMIT $limit");
    $downloads = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $downloads[] = $row;
        }
    }
    return $downloads;
}

// Get quick links
function getQuickLinks() {
    global $conn;
    $result = $conn->query("SELECT * FROM quick_links WHERE status=1 ORDER BY sort_order ASC");
    $links = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $links[] = $row;
        }
    }
    return $links;
}

// Get leadership members
function getLeadership() {
    global $conn;
    $result = $conn->query("SELECT * FROM leadership WHERE status=1 ORDER BY sort_order ASC");
    $leaders = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $leaders[] = $row;
        }
    }
    return $leaders;
}

// Get active ministry officials (Secretary and senior officers) for the Contact page
function getMinistryOfficials() {
    global $conn;
    $officials = [];
    $stmt = $conn->prepare('SELECT * FROM ministry_officials WHERE status=1 ORDER BY sort_order ASC, id ASC');
    if (!$stmt) return $officials;
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $officials[] = $row;
        }
    }
    $stmt->close();
    return $officials;
}

// ── CUSTOM PAGES ──────────────────────────────────────

// Get all menu-visible custom pages
function getMenuPages() {
    global $conn;
    $result = $conn->query(
        "SELECT id, title_en, title_si, slug, menu_parent, menu_order, menu_icon
         FROM custom_pages
         WHERE status=1 AND show_in_menu=1
         ORDER BY menu_order ASC, id ASC"
    );
    $pages = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $pages[] = $row;
        }
    }
    return $pages;
}

// Get single custom page by slug
function getCustomPageBySlug($slug) {
    global $conn;
    $slug = $conn->real_escape_string($slug);
    $r = $conn->query("SELECT * FROM custom_pages WHERE slug='$slug' AND status=1 LIMIT 1");
    if ($r && $r->num_rows > 0) return $r->fetch_assoc();
    return null;
}

// Get single custom page by id
function getCustomPageById($id) {
    global $conn;
    $id = (int)$id;
    $r = $conn->query("SELECT * FROM custom_pages WHERE id=$id LIMIT 1");
    if ($r && $r->num_rows > 0) return $r->fetch_assoc();
    return null;
}

// All custom pages (admin)
function getAllCustomPages() {
    global $conn;
    $result = $conn->query("SELECT * FROM custom_pages ORDER BY menu_order ASC, id ASC");
    $pages = [];
    if ($result) while ($row = $result->fetch_assoc()) $pages[] = $row;
    return $pages;
}

// Generate slug from title
function makeSlug($str) {
    $str = strtolower(trim($str));
    $str = preg_replace('/[^a-z0-9\-]/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    return trim($str, '-');
}

// Format date - Sinhala month names when the site language is Sinhala
function formatDate($date) {
    $ts = strtotime((string)$date);
    if (!$ts) return (string)$date;

    if (defined('IS_SI') && IS_SI) {
        $months = [
            1 => 'ජනවාරි', 2 => 'පෙබරවාරි', 3 => 'මාර්තු', 4 => 'අප්‍රේල්',
            5 => 'මැයි', 6 => 'ජූනි', 7 => 'ජූලි', 8 => 'අගෝස්තු',
            9 => 'සැප්තැම්බර්', 10 => 'ඔක්තෝබර්', 11 => 'නොවැම්බර්', 12 => 'දෙසැම්බර්',
        ];
        return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }

    if (defined('IS_TA') && IS_TA) {
        $months = [
            1 => 'ஜனவரி', 2 => 'பிப்ரவரி', 3 => 'மார்ச்', 4 => 'ஏப்ரல்',
            5 => 'மே', 6 => 'ஜூன்', 7 => 'ஜூலை', 8 => 'ஆகஸ்ட்',
            9 => 'செப்டம்பர்', 10 => 'அக்டோபர்', 11 => 'நவம்பர்', 12 => 'டிசம்பர்',
        ];
        return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }

    return date('F j, Y', $ts);
}

// Truncate text (multibyte-safe so Sinhala text is not cut mid-character)
function truncateText($text, $length = 150) {
    $text = (string)$text;
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text, 'UTF-8') <= $length) return $text;
        return rtrim(mb_substr($text, 0, $length, 'UTF-8')) . '...';
    }
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

// Render rich text saved from the admin editor.
// HTML is output as-is (trusted admin content); plain text is escaped and keeps line breaks.
function renderEditorContent($html) {
    $html = (string)$html;
    if (trim($html) === '') return '';
    return strip_tags($html) === $html ? nl2br(clean($html)) : $html;
}

// Check if image exists, return placeholder if not
function getImageSrc($path, $placeholder = 'assets/images/placeholder.jpg') {
    if (!empty($path) && file_exists($path)) {
        return $path;
    }
    return $placeholder;
}

// Ensure news_categories table exists and has default categories
function ensureNewsCategoriesTable(): void {
    global $conn;
    static $checked = false;
    if ($checked || !$conn) return;
    $checked = true;

    @$conn->query("CREATE TABLE IF NOT EXISTS news_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(100) NOT NULL UNIQUE,
        name_en VARCHAR(150) NOT NULL,
        name_si VARCHAR(150) NOT NULL DEFAULT '',
        name_ta VARCHAR(150) NOT NULL DEFAULT '',
        sort_order INT NOT NULL DEFAULT 0,
        status TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $res = @$conn->query("SELECT COUNT(*) AS c FROM news_categories");
    $cnt = ($res && $row = $res->fetch_assoc()) ? (int)$row['c'] : 0;
    if ($cnt === 0) {
        @$conn->query("INSERT IGNORE INTO news_categories (slug, name_en, name_si, name_ta, sort_order, status) VALUES
            ('news', 'News', 'පුවත්', 'செய்திகள்', 1, 1),
            ('announcement', 'Announcements', 'නිවේදන', 'அறிவிப்புகள்', 2, 1),
            ('event', 'Events', 'උත්සව', 'நிகழ்வுகள்', 3, 1)");
    }
}

function getNewsCategories(bool $onlyActive = true): array {
    global $conn;
    ensureNewsCategoriesTable();
    $where = $onlyActive ? "WHERE status = 1" : "";
    $res = @$conn->query("SELECT * FROM news_categories $where ORDER BY sort_order ASC, id ASC");
    $out = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    return $out;
}

// Ensure download_categories table exists and has default categories
function ensureDownloadCategoriesTable(): void {
    global $conn;
    static $checked = false;
    if ($checked || !$conn) return;
    $checked = true;

    @$conn->query("CREATE TABLE IF NOT EXISTS download_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name_en VARCHAR(150) NOT NULL,
        name_si VARCHAR(150) NOT NULL DEFAULT '',
        name_ta VARCHAR(150) NOT NULL DEFAULT '',
        sort_order INT NOT NULL DEFAULT 0,
        status TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $res = @$conn->query("SELECT COUNT(*) AS c FROM download_categories");
    $cnt = ($res && $row = $res->fetch_assoc()) ? (int)$row['c'] : 0;
    if ($cnt === 0) {
        @$conn->query("INSERT INTO download_categories (name_en, name_si, name_ta, sort_order, status) VALUES
            ('Circulars', 'චක්‍රලේඛ', 'சுற்றறிக்கைகள்', 1, 1),
            ('Application Forms', 'අයදුම්පත්', 'விண்ணப்பப் படிவங்கள்', 2, 1),
            ('Reports & Guidelines', 'වාර්තා සහ මාර්ගෝපදේශ', 'அறிக்கைகள் மற்றும் வழிகாட்டிகள்', 3, 1),
            ('Gazettes & Notices', 'ගැසට් සහ නිවේදන', 'வர்த்தமானிகள் மற்றும் அறிவிப்புகள்', 4, 1)");
    }
}

function getDownloadCategories(bool $onlyActive = true): array {
    global $conn;
    ensureDownloadCategoriesTable();
    $where = $onlyActive ? "WHERE status = 1" : "";
    $res = @$conn->query("SELECT * FROM download_categories $where ORDER BY sort_order ASC, id ASC");
    $out = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    return $out;
}

// Ensure procurements table exists
function ensureProcurementsTable(): void {
    global $conn;
    static $checked = false;
    if ($checked || !$conn) return;
    $checked = true;

    @$conn->query("CREATE TABLE IF NOT EXISTS procurements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ref_no VARCHAR(100) NOT NULL DEFAULT '',
        title VARCHAR(500) NOT NULL,
        title_si VARCHAR(500) NOT NULL DEFAULT '',
        title_ta VARCHAR(500) NOT NULL DEFAULT '',
        description TEXT NULL,
        description_si TEXT NULL,
        description_ta TEXT NULL,
        closing_date DATE NULL,
        attachment VARCHAR(255) NOT NULL DEFAULT '',
        attachment_name VARCHAR(255) NOT NULL DEFAULT '',
        status TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function getProcurements(bool $onlyActive = true): array {
    global $conn;
    ensureProcurementsTable();
    $where = $onlyActive ? "WHERE status = 1" : "";
    $res = @$conn->query("SELECT * FROM procurements $where ORDER BY created_at DESC, id DESC");
    $out = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    return $out;
}

// Clean output
function clean($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
