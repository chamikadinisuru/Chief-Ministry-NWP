<?php
// ═══════════════════════════════════════════════════
//  Language System - NWP Chief Ministry Website
//  Supports: Sinhala (si) | Tamil (ta) | English (en)
// ═══════════════════════════════════════════════════

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Remember the language chosen with ?lang=si / ?lang=ta / ?lang=en ──
// The parameter is removed from the address bar afterwards, but every
// other query parameter (page, slug, id, cat, ...) is preserved.
if (isset($_GET['lang'])) {
    $requested = strtolower(trim((string)$_GET['lang']));
    if (in_array($requested, ['en', 'si', 'ta'], true)) {
        $_SESSION['site_lang'] = $requested;

        $params = $_GET;
        unset($params['lang']);
        $path = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?');
        if ($path === false || $path === '') {
            $path = './';
        }
        $query = http_build_query($params);
        header('Location: ' . $path . ($query !== '' ? '?' . $query : ''), true, 302);
        exit();
    }
}

// ── Current language ─────────────────────────────────
if (!defined('LANG')) {
    $__sessLang = $_SESSION['site_lang'] ?? 'en';
    define('LANG', in_array($__sessLang, ['en', 'si', 'ta'], true) ? $__sessLang : 'en');
}
if (!defined('IS_SI')) {
    define('IS_SI', LANG === 'si');
}
if (!defined('IS_TA')) {
    define('IS_TA', LANG === 'ta');
}

// ── Pick the correct database field ──────────────────
// Usage: lang($row, 'title')  → title_si / title_ta / title_en (with fallback)
function lang(array $row, string $field): string {
    if (IS_SI) {
        $value = $row[$field . '_si'] ?? $row[$field . '_en'] ?? $row[$field] ?? '';
        if (trim((string)$value) === '') {
            $value = $row[$field . '_en'] ?? $row[$field] ?? '';
        }
    } elseif (IS_TA) {
        $value = $row[$field . '_ta'] ?? '';
        if (trim((string)$value) === '' && $field === 'title') {
            $enKey = strtolower(trim((string)($row['title_en'] ?? $row['title'] ?? $row['slug'] ?? '')));
            $taMap = [
                'procument'   => 'கொள்முதல்',
                'procurement' => 'கொள்முதல்',
                'iau'         => 'உள்ளகப் பிரிவு',
                'departments' => 'திணைக்களங்கள்',
                'departments & institutions' => 'திணைக்களங்கள் மற்றும் நிறுவனங்கள்',
            ];
            if (isset($taMap[$enKey])) {
                return $taMap[$enKey];
            }
        }
        if (trim((string)$value) === '') {
            $value = $row[$field . '_en'] ?? $row[$field] ?? '';
        }
    } else {
        $value = $row[$field . '_en'] ?? $row[$field] ?? '';
        if (trim((string)$value) === '') {
            $value = $row[$field . '_si'] ?? '';
        }
    }
    return (string)$value;
}

// ── Pick the correct rich-text field, with fallback ──
function langContent(array $row, string $field = 'content'): string {
    if (IS_SI) {
        $value = $row[$field . '_si'] ?? '';
        if (trim((string)$value) !== '') {
            return (string)$value;
        }
        return (string)($row[$field . '_en'] ?? $row[$field] ?? '');
    }
    if (IS_TA) {
        $value = $row[$field . '_ta'] ?? '';
        if (trim((string)$value) !== '') {
            return (string)$value;
        }
        return (string)($row[$field . '_en'] ?? $row[$field] ?? '');
    }
    $value = $row[$field] ?? '';
    if (trim((string)$value) !== '') {
        return (string)$value;
    }
    return (string)($row[$field . '_en'] ?? $row[$field . '_si'] ?? '');
}

// ── UI string translation ────────────────────────────
$STRINGS = [
    // Navigation / sections
    'home'             => ['en' => 'Home',                 'si' => 'මුල් පිටුව',          'ta' => 'முகப்பு'],
    'about'            => ['en' => 'About',                'si' => 'අප ගැන',              'ta' => 'எம்மைப் பற்றி'],
    'news'             => ['en' => 'News',                 'si' => 'පුවත්',                'ta' => 'செய்திகள்'],
    'announcements'    => ['en' => 'Announcements',        'si' => 'නිවේදන',              'ta' => 'அறிவிப்புகள்'],
    'announcement'     => ['en' => 'Announcement',         'si' => 'නිවේදනය',             'ta' => 'அறிவிப்பு'],
    'gallery'          => ['en' => 'Gallery',              'si' => 'ගැලරිය',              'ta' => 'புகைப்படங்கள்'],
    'downloads'        => ['en' => 'Downloads',            'si' => 'බාගත කිරීම්',         'ta' => 'பதிவிறக்கங்கள்'],
    'contact'          => ['en' => 'Contact',              'si' => 'සම්බන්ධ වන්න',        'ta' => 'தொடர்பு'],
    'about_ministry'   => ['en' => 'About Chief Ministry', 'si' => 'ප්‍රධාන අමාත්‍යාංශය ගැන', 'ta' => 'பிரதம அமைச்சு பற்றி'],
    'vision'           => ['en' => 'Vision & Mission',     'si' => 'දැක්ම සහ මෙහෙවර',     'ta' => 'தூரநோக்கும் பணியும்'],
    'cm_message'       => ['en' => "Hon. Governor's Message", 'si' => 'අතිගරු ආණ්ඩුකාරවරයාගේ පණිවිඩය', 'ta' => 'மாண்புமிகு ஆளுநரின் செய்தி'],

    // Common labels
    'latest_news'      => ['en' => 'Latest News',          'si' => 'නවතම පුවත්',          'ta' => 'சமீபத்திய செய்திகள்'],
    'read_more'        => ['en' => 'Read More',            'si' => 'තව කියවන්න',          'ta' => 'மேலும் படிக்க'],
    'view_all'         => ['en' => 'View All',             'si' => 'සියල්ල බලන්න',        'ta' => 'அனைத்தையும் பார்க்க'],
    'leadership'       => ['en' => 'Leadership',           'si' => 'නායකත්වය',            'ta' => 'தலைமைத்துவம்'],
    'quick_links'      => ['en' => 'Quick Links',          'si' => 'ඉක්මන් සබැඳි',         'ta' => 'விரைவு இணைப்புகள்'],
    'downloads_lbl'    => ['en' => 'Downloads',            'si' => 'බාගත කිරීම්',         'ta' => 'பதிவிறக்கங்கள்'],
    'all_downloads'    => ['en' => 'All Downloads',        'si' => 'සියලු බාගත කිරීම්',    'ta' => 'அனைத்து பதிவிறக்கங்களும்'],
    'photo_gallery'    => ['en' => 'Photo Gallery',        'si' => 'ඡායාරූප ගැලරිය',      'ta' => 'புகைப்படத் தொகுப்பு'],
    'scan_qr'          => ['en' => 'Scan QR Code',         'si' => 'QR කේතය ස්කෑන් කරන්න', 'ta' => 'QR குறியீட்டை ஸ்கேன் செய்க'],
    'back_home'        => ['en' => 'Back to Home',         'si' => 'මුල් පිටුවට',         'ta' => 'முகப்புக்குத் திரும்பு'],
    'back_news'        => ['en' => 'Back to News',         'si' => 'පුවත් වෙත',           'ta' => 'செய்திகளுக்குத் திரும்பு'],
    'all'              => ['en' => 'All',                  'si' => 'සියල්ල',              'ta' => 'அனைத்தும்'],
    'events'           => ['en' => 'Events',               'si' => 'උත්සව',               'ta' => 'நிகழ்வுகள்'],
    'event'            => ['en' => 'Event',                'si' => 'උත්සවය',              'ta' => 'நிகழ்வு'],
    'detail'           => ['en' => 'Detail',               'si' => 'විස්තර',              'ta' => 'விவரம்'],
    'updated'          => ['en' => 'Updated',              'si' => 'යාවත්කාලීන කළේ',      'ta' => 'புதுப்பிக்கப்பட்டது'],
    'language'         => ['en' => 'Language',             'si' => 'භාෂාව',               'ta' => 'மொழி'],

    // News attachments
    'attachment'       => ['en' => 'Attachment',           'si' => 'ඇමුණුම',              'ta' => 'இணைப்பு'],
    'attachment_hint'  => ['en' => 'Related document',     'si' => 'අදාළ ලේඛනය',          'ta' => 'தொடர்புடைய ஆவணம்'],
    'document'         => ['en' => 'Document',             'si' => 'ලේඛනය',              'ta' => 'ஆவணம்'],
    'view'             => ['en' => 'View',                 'si' => 'බලන්න',               'ta' => 'பார்க்க'],
    'download'         => ['en' => 'Download',             'si' => 'බාගන්න',              'ta' => 'பதிவிறக்குக'],
    'preview'          => ['en' => 'Preview',              'si' => 'පෙරදසුන',             'ta' => 'முன்னோட்டம்'],

    // Stats / contact
    'districts'        => ['en' => 'Districts',            'si' => 'දිස්ත්‍රික්ක',         'ta' => 'மாவட்டங்கள்'],
    'population'       => ['en' => 'Population',           'si' => 'ජනගහනය',              'ta' => 'மக்கள்தொகை'],
    'area'             => ['en' => 'Area (km²)',           'si' => 'වර්ගඵලය (කිමී²)',      'ta' => 'பரப்பளவு (ச.கி.மீ)'],
    'ministries'       => ['en' => 'Ministries',           'si' => 'අමාත්‍යාංශ',          'ta' => 'அமைச்சுக்கள்'],
    'office_hours'     => ['en' => 'Office Hours',         'si' => 'කාර්යාල වේලාවන්',     'ta' => 'அலுவலக நேரம்'],
    'follow_us'        => ['en' => 'Follow Us',            'si' => 'අප අනුගමනය කරන්න',    'ta' => 'எங்களைப் பின்தொடரவும்'],
    'footer_links'     => ['en' => 'Quick Links',          'si' => 'ඉක්මන් සබැඳි',         'ta' => 'விரைவு இணைப்புகள்'],
    'gov_links'        => ['en' => 'Government Links',     'si' => 'රජයේ සබැඳි',          'ta' => 'அரசாங்க இணைப்புகள்'],
    'contact_info'     => ['en' => 'Contact Information',  'si' => 'සම්බන්ධතා තොරතුරු',    'ta' => 'தொடர்பு விவரங்கள்'],
    'address'          => ['en' => 'Address',              'si' => 'ලිපිනය',              'ta' => 'முகவரி'],
    'phone'            => ['en' => 'Phone',                'si' => 'දුරකථන',              'ta' => 'தொலைபேசி'],
    'email'            => ['en' => 'Email',                'si' => 'විද්‍යුත් තැපෑල',      'ta' => 'மின்னஞ்சல்'],
    'office_days'      => ['en' => 'Monday – Friday',      'si' => 'සඳුදා – සිකුරාදා',    'ta' => 'திங்கள் – வெள்ளி'],
    'office_time'      => ['en' => '8:30 AM – 4:30 PM',    'si' => 'පෙ.ව. 8:30 – ප.ව. 4:30', 'ta' => 'மு.ப 8:30 – பி.ப 4:30'],

    // Governor
    'hon_governor'     => ['en' => 'Hon. Governor',        'si' => 'අතිගරු ආණ්ඩුකාරවරයා', 'ta' => 'மாண்புமிகு ஆளுநர்'],
    'nwp'              => ['en' => 'North Western Province', 'si' => 'වයඹ පළාත',          'ta' => 'வடமேல் மாகாணம்'],
    'governor_nwp'     => ['en' => 'Hon. Governor, North Western Province', 'si' => 'අතිගරු ආණ්ඩුකාරවරයා, වයඹ පළාත', 'ta' => 'மாண்புமிகு ஆளுநர், வடமேல் மாகாணம்'],
    'iau_unit'         => ['en' => 'IAU Unit',             'si' => 'අභ්‍යන්තර කටයුතු ඒකකය', 'ta' => 'உள்நாட்டு விவகாரப் பிரிவு'],
    'welcome_site'     => ['en' => 'Welcome to North Western Provincial Council Official Website',
                           'si' => 'වයඹ ප්‍රධාන අමාත්‍යාංශයේ නිල වෙබ් අඩවියට සාදරයෙන් පිළිගනිමු',
                           'ta' => 'வடமேல் மாகாண பிரதம அமைச்சின் உத்தியோகபூர்வ இணையதளத்திற்கு வரவேற்கிறோம்'],
    'content_not_added'=> ['en' => 'Content not added yet.',
                           'si' => 'තවම අන්තර්ගතය එකතු කර නැත.',
                           'ta' => 'உள்ளடக்கம் இன்னும் சேர்க்கப்படவில்லை.'],
    'admin_hint'       => ['en' => 'Please add it from the admin panel.',
                           'si' => 'කරුණාකර පරිපාලන පැනලය හරහා එකතු කරන්න.',
                           'ta' => 'தயவுசெய்து நிர்வாகப் பலகத்தின் மூலம் சேர்க்கவும்.'],

    // Empty states / errors
    'no_news'          => ['en' => 'No news items found.',                 'si' => 'පුවත් සොයාගත නොහැක.',    'ta' => 'செய்திகள் எதுவும் இல்லை.'],
    'no_announcements' => ['en' => 'No announcements available at the moment.', 'si' => 'දැනට නිවේදන නොමැත.', 'ta' => 'தற்போது அறிவிப்புகள் எதுவும் இல்லை.'],
    'no_downloads'     => ['en' => 'No downloads available yet.',          'si' => 'තවම බාගත කිරීම් නොමැත.', 'ta' => 'பதிவிறக்கங்கள் இன்னும் இல்லை.'],
    'no_gallery'       => ['en' => 'No gallery images available yet.',     'si' => 'තවම ගැලරි ඡායාරූප නොමැත.', 'ta' => 'புகைப்படங்கள் இன்னும் இல்லை.'],
    'page_not_found'   => ['en' => 'Page Not Found',                       'si' => 'පිටුව සොයාගත නොහැක',    'ta' => 'பக்கம் காணப்படவில்லை'],
    'page_not_found_msg' => ['en' => 'The page you are looking for does not exist.',
                             'si' => 'ඔබ සොයන පිටුව නොපවතී.',
                             'ta' => 'நீங்கள் தேடும் பக்கம் இல்லை.'],
];

// ── t() = translate a UI string ───────────────────────
function t(string $key): string {
    global $STRINGS;
    $value = $STRINGS[$key][LANG] ?? $STRINGS[$key]['en'] ?? '';
    return $value !== '' ? $value : $key;
}

// ── Translate a news category slug ("news", "announcement", "event") ──
function categoryLabel(string $category): string {
    global $STRINGS;
    $key = strtolower(trim($category));
    if ($key !== '' && isset($STRINGS[$key])) {
        return t($key);
    }
    return ucfirst($category);
}

// ── langSetting() = get a setting value in current lang ──
function langSetting(array $settings, string $key): string {
    if (IS_SI) {
        $value = trim((string)($settings[$key . '_si'] ?? ''));
        if ($value !== '') return $value;
    } elseif (IS_TA) {
        $value = trim((string)($settings[$key . '_ta'] ?? ''));
        if ($value !== '') return $value;
    }
    return (string)($settings[$key] ?? '');
}

// ── Sinhala default for an editable site-text key ─────
function siDefaultText(string $key): string {
    static $defaults = null;
    if ($defaults === null) {
        $file = __DIR__ . '/lang-defaults.php';
        $defaults = is_file($file) ? require $file : [];
    }
    return (string)($defaults[$key] ?? '');
}

// ── Tamil default for an editable site-text key ───────
function taDefaultText(string $key): string {
    static $defaults = null;
    if ($defaults === null) {
        $file = __DIR__ . '/lang-defaults-ta.php';
        $defaults = is_file($file) ? require $file : [];
    }
    return (string)($defaults[$key] ?? '');
}

// ── URL for the language switch (keeps the current page/query) ──
function langSwitchUrl(string $lang): string {
    $params = $_GET;
    unset($params['lang']);
    $params['lang'] = in_array($lang, ['en', 'si', 'ta'], true) ? $lang : 'en';

    $path = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?');
    if ($path === false || $path === '') {
        $path = './';
    }
    return $path . '?' . http_build_query($params);
}
