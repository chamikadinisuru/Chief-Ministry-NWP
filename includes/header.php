<?php
require_once __DIR__ . '/functions.php';
$settings    = getAllSettings();
$siteTitleEn = $settings['site_title']    ?? 'North Western Provincial Council';
$siteTitleSi = $settings['site_title_si'] ?? 'වයඹ ප්‍රධාන අමාත්‍යාංශය';

// Fix asset & page paths for both root and /pages/ folders
$_hpfx    = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
$_rootUrl = $_hpfx; // alias for clarity

/**
 * Read an editable header text in the active language.
 * Order: active language -> other language -> language default.
 */
$_hdrText = function (string $key, string $defaultEn, string $defaultSi, string $defaultTa = '') use ($settings): string {
    $base = trim((string)($settings[$key] ?? ''));
    $si   = trim((string)($settings[$key . '_si'] ?? ''));
    $ta   = trim((string)($settings[$key . '_ta'] ?? ''));

    if (IS_SI) {
        return $si !== '' ? $si : ($base !== '' ? $base : $defaultSi);
    }
    if (IS_TA) {
        return $ta !== '' ? $ta : ($defaultTa !== '' ? $defaultTa : ($base !== '' ? $base : $defaultEn));
    }
    return $base !== '' ? $base : ($si !== '' ? $si : $defaultEn);
};

// Header brand: logo + site name (only the active language is shown)
$_headerLogo = trim((string)($settings['logo'] ?? ''));
if ($_headerLogo === '') {
    $_headerLogo = trim((string)($settings['province_emblem_image'] ?? ''));
}
if ($_headerLogo === '') {
    $_headerLogo = 'assets/images/nwp_council_emblem.png';
}
// Cache-busting so a replaced logo shows up immediately
$_headerEmblemV = '';
if (!preg_match('#^(https?:)?//#i', $_headerLogo)) {
    $_emblemAbs = __DIR__ . '/../' . ltrim($_headerLogo, '/');
    if (is_file($_emblemAbs)) {
        $_headerEmblemV = '?v=' . filemtime($_emblemAbs);
    }
}

// Site name in the current language (editable in Admin > Header Manager)
$_siteName = IS_SI ? $siteTitleSi : (IS_TA ? trim((string)($settings['site_title_ta'] ?? 'பிரதம அமைச்சு - வடமேல் மாகாணம்')) : $siteTitleEn);
if (trim($_siteName) === '') {
    $_siteName = $siteTitleEn !== '' ? $siteTitleEn : $siteTitleSi;
}

// Subtitle under the site name (editable in Admin > Header Manager)
$siteSubtitleEn = trim((string)($settings['site_subtitle'] ?? ''));
$siteSubtitleSi = trim((string)($settings['site_subtitle_si'] ?? ''));
$siteSubtitleTa = trim((string)($settings['site_subtitle_ta'] ?? 'வடமேல் மாகாண சபை'));
$_siteSubtitle  = IS_SI ? $siteSubtitleSi : (IS_TA ? $siteSubtitleTa : $siteSubtitleEn);
if ($_siteSubtitle === '') {
    $_siteSubtitle = $siteSubtitleEn !== '' ? $siteSubtitleEn : $siteSubtitleSi;
}

// Brand alignment chosen in Admin > Header Manager: left / center / right
$_brandAlign = strtolower(trim((string)($settings['header_brand_align'] ?? 'center')));
if (!in_array($_brandAlign, ['left', 'center', 'right'], true)) {
    $_brandAlign = 'center';
}

// ── Top bar (all texts editable in Admin > Header Manager / Site Settings) ──
$_phone   = trim((string)($settings['phone'] ?? ''));
$_email   = trim((string)($settings['email'] ?? ''));
$_telHref = 'tel:' . preg_replace('/[^0-9+]/', '', $_phone);

$_sitemapLabelSi = trim((string)($settings['header_sitemap_label_si'] ?? ''));
$_sitemapLabelTa = trim((string)($settings['header_sitemap_label_ta'] ?? ''));
$_sitemapLabelEn = trim((string)($settings['header_sitemap_label'] ?? ''));
$_sitemapLabel = IS_SI
    ? ($_sitemapLabelSi !== '' ? $_sitemapLabelSi : $_sitemapLabelEn)
    : (IS_TA
        ? ($_sitemapLabelTa !== '' ? $_sitemapLabelTa : 'தள வரைபடம்')
        : ($_sitemapLabelEn !== '' ? $_sitemapLabelEn : $_sitemapLabelSi));
$_sitemapUrl   = trim((string)($settings['header_sitemap_url'] ?? ''));
if ($_sitemapUrl === '') {
    $_sitemapUrl = 'pages/sitemap.php';
}
$_sitemapHref = (preg_match('#^(https?:)?//#i', $_sitemapUrl) || str_starts_with($_sitemapUrl, '#') || str_starts_with($_sitemapUrl, 'mailto:'))
    ? $_sitemapUrl
    : $_rootUrl . ltrim($_sitemapUrl, '/');

$_socials = [];
foreach (['facebook' => 'fab fa-facebook-f', 'twitter' => 'fab fa-twitter', 'youtube' => 'fab fa-youtube'] as $sk => $icon) {
    $url = trim((string)($settings[$sk] ?? ''));
    if ($url !== '' && $url !== '#') {
        $socials[$sk] = ['url' => $url, 'icon' => $icon, 'label' => ucfirst($sk)];
    }
}

// ── Office hours block (editable in Admin > Header Manager) ──
$_showOffice = in_array(strtolower(trim((string)($settings['header_show_office'] ?? '1'))), ['1', 'yes', 'on', 'true'], true);
$_officeLabel = $_hdrText('header_office_label', 'Office Hours', 'කාර්යාල වේලාවන්', 'அலுவலக நேரம்');
$_officeText  = $_hdrText('header_office_text', 'Monday to Friday, 8.30 a.m. – 4.30 p.m.', 'සඳුදා සිට සිකුරාදා දක්වා, පෙ.ව. 8.30 – ප.ව. 4.30', 'திங்கள் முதல் வெள்ளி வரை, மு.ப 8.30 – பி.ப 4.30');

// ── Menu bar labels (editable in Admin > Header Manager) ──
$_menuLabel   = $_hdrText('header_menu_label', 'Menu', 'මෙනුව', 'பட்டியல்');
$_navHome     = $_hdrText('nav_home', t('home'), t('home'), t('home'));
$_navAbout    = $_hdrText('nav_about', t('about'), t('about'), t('about'));
$_navNews     = $_hdrText('nav_news', t('news'), t('news'), t('news'));
$_navAnnounce = $_hdrText('nav_announcements', t('announcements'), t('announcements'), t('announcements'));
$_navGallery  = $_hdrText('nav_gallery', t('gallery'), t('gallery'), t('gallery'));
$_navDownloads= $_hdrText('nav_downloads', t('downloads'), t('downloads'), t('downloads'));
$_navContact  = $_hdrText('nav_contact', t('contact'), t('contact'), t('contact'));

// ── Links shown in the "Menu" dropdown panel (desktop) ──
$_menuPages  = getMenuPages();
$_aboutPages = array_values(array_filter($_menuPages, fn($p) => $p['menu_parent'] === 'about'));
$_topPages   = array_values(array_filter($_menuPages, fn($p) => $p['menu_parent'] === 'none'));

$_menuPanelLinks = [
    ['label' => $_navHome,        'url' => $_rootUrl . 'index.php',           'icon' => 'fas fa-home'],
    ['label' => t('about_ministry'), 'url' => $_rootUrl . 'pages/about.php',  'icon' => 'fas fa-building'],
    ['label' => t('vision'),      'url' => $_rootUrl . 'pages/vision.php',     'icon' => 'fas fa-eye'],
    ['label' => t('cm_message'),  'url' => $_rootUrl . 'pages/cm-message.php', 'icon' => 'fas fa-comment-dots'],
];
foreach ($_aboutPages as $dp) {
    $dpTitle = trim(lang($dp, 'title'));
    if ($dpTitle === '') $dpTitle = $dp['title_en'] ?? '';
    $_menuPanelLinks[] = [
        'label' => $dpTitle,
        'url'   => $_rootUrl . 'pages/page-view.php?slug=' . urlencode($dp['slug']),
        'icon'  => trim((string)($dp['menu_icon'] ?? '')) ?: 'fas fa-file-alt',
    ];
}
$_menuPanelLinks[] = ['label' => $_navNews,     'url' => $_rootUrl . 'pages/news.php',         'icon' => 'fas fa-newspaper'];
$_menuPanelLinks[] = ['label' => $_navAnnounce, 'url' => $_rootUrl . 'pages/announcements.php', 'icon' => 'fas fa-bullhorn'];
$_menuPanelLinks[] = ['label' => $_navGallery,  'url' => $_rootUrl . 'pages/gallery.php',       'icon' => 'fas fa-images'];
$_menuPanelLinks[] = ['label' => $_navDownloads,'url' => $_rootUrl . 'pages/downloads.php',     'icon' => 'fas fa-download'];
foreach ($_topPages as $dp) {
    $dpTitle = trim(lang($dp, 'title'));
    if ($dpTitle === '') $dpTitle = $dp['title_en'] ?? '';
    $_menuPanelLinks[] = [
        'label' => $dpTitle,
        'url'   => $_rootUrl . 'pages/page-view.php?slug=' . urlencode($dp['slug']),
        'icon'  => trim((string)($dp['menu_icon'] ?? '')) ?: 'fas fa-file-alt',
    ];
}
$_menuPanelLinks[] = ['label' => $_navContact, 'url' => $_rootUrl . 'pages/contact.php', 'icon' => 'fas fa-envelope'];

// Document title follows the selected language
$_docTitle = IS_SI
    ? $siteTitleSi . ' | ප්‍රධාන අමාත්‍යාංශය'
    : (IS_TA
        ? 'பிரதம அமைச்சு - வடமேல் மாகாணம் | பிரதம அமைச்சு'
        : $siteTitleEn . ' | Chief Ministry');
?>
<!DOCTYPE html>
<html lang="<?= IS_TA ? 'ta' : (IS_SI ? 'si' : 'en') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= clean($_docTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Sinhala:wght@300;400;500;600;700&family=Noto+Sans+Tamil:wght@300;400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="<?= $_hpfx ?>assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>" rel="stylesheet">
</head>
<body>

<!-- ===== UNIFIED NAVBAR (matching reference layout in CM NWP colors) ===== -->
<nav class="navbar navbar-expand-lg unified-nav sticky-top">
    <div class="container unified-nav-container">

        <!-- Brand: Two Transparent Emblems + Site Name & Subtitle -->
        <a class="navbar-brand unified-brand" href="<?= $_rootUrl ?>index.php">
            <span class="unified-emblem-group">
                <img src="<?= $_hpfx ?>assets/images/sl_emblem.png"
                     alt="Sri Lanka Emblem"
                     class="unified-emblem-img">
                <img src="<?= $_hpfx ?>assets/images/nwp_emblem.png"
                     alt="North Western Province Emblem"
                     class="unified-emblem-img">
            </span>
            <span class="unified-brand-text">
                <?php
                $_brandParts = preg_split('/\s*[-–—]\s*/u', $_siteName, 2);
                $_brandMain  = trim($_brandParts[0] ?? $_siteName);
                $_brandPlace = trim($_brandParts[1] ?? '');
                ?>
                <span class="unified-site-title" lang="<?= IS_TA ? 'ta' : (IS_SI ? 'si' : 'en') ?>">
                    <?= clean($_brandMain) ?>
                    <?php if ($_brandPlace !== ''): ?>
                    <br><span class="unified-site-place"><?= clean($_brandPlace) ?></span>
                    <?php endif; ?>
                </span>
                <?php if ($_siteSubtitle !== ''): ?>
                <span class="unified-site-subtitle" lang="<?= IS_TA ? 'ta' : (IS_SI ? 'si' : 'en') ?>"><?= clean($_siteSubtitle) ?></span>
                <?php endif; ?>
            </span>
        </a>

        <!-- Mobile controls: compact Language pill + Hamburger toggle -->
        <div class="d-flex align-items-center gap-1 ms-auto flex-shrink-0 d-lg-none">
            <div class="dropdown">
                <button class="nav-pill-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        style="font-size:11px;padding:4px 8px;gap:4px;border-radius:16px;background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.28);color:#fff;">
                    <i class="fas fa-globe" style="color:#c8a415;font-size:11px;"></i>
                    <span><?= IS_TA ? 'த' : (IS_SI ? 'සිං' : 'EN') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end mobile-lang-dropdown">
                    <li><a class="dropdown-item <?= (!IS_SI && !IS_TA) ? 'active' : '' ?>" href="<?= clean(langSwitchUrl('en')) ?>">English</a></li>
                    <li><a class="dropdown-item <?= IS_SI ? 'active' : '' ?>" href="<?= clean(langSwitchUrl('si')) ?>">සිංහල</a></li>
                    <li><a class="dropdown-item <?= IS_TA ? 'active' : '' ?>" href="<?= clean(langSwitchUrl('ta')) ?>">தமிழ்</a></li>
                </ul>
            </div>
            <button class="navbar-toggler unified-toggler" type="button"
                    data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"
                    style="padding:4px 8px;font-size:14px;">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </button>
        </div>

        <!-- Nav links + Right controls -->
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto unified-nav-links">

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>"
                       href="<?= $_rootUrl ?>index.php">
                        <i class="fas fa-home"></i>
                        <span><?= clean($_navHome) ?></span>
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= in_array(basename($_SERVER['PHP_SELF']), ['about.php', 'vision.php', 'cm-message.php'], true) ? 'active' : '' ?>"
                       href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-info-circle"></i>
                        <span><?= clean($_navAbout) ?></span>
                    </a>
                    <ul class="dropdown-menu unified-dropdown">
                        <li><a class="dropdown-item" href="<?= $_rootUrl ?>pages/about.php">
                            <i class="fas fa-building me-2"></i><?= clean(t('about_ministry')) ?>
                        </a></li>
                        <li><a class="dropdown-item" href="<?= $_rootUrl ?>pages/vision.php">
                            <i class="fas fa-eye me-2"></i><?= clean(t('vision')) ?>
                        </a></li>
                        <li><a class="dropdown-item" href="<?= $_rootUrl ?>pages/cm-message.php">
                            <i class="fas fa-comment-dots me-2"></i><?= clean(t('cm_message')) ?>
                        </a></li>
                        <?php
                        $aboutPages = $_aboutPages;
                        foreach ($aboutPages as $dp):
                            $dpTitle = trim(lang($dp, 'title'));
                            if ($dpTitle === '') $dpTitle = $dp['title_en'] ?? '';
                        ?>
                        <li><a class="dropdown-item" href="<?= $_rootUrl ?>pages/page-view.php?slug=<?= urlencode($dp['slug']) ?>">
                            <i class="<?= clean($dp['menu_icon']) ?> me-2"></i><?= clean($dpTitle) ?>
                        </a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'news.php' ? 'active' : '' ?>"
                       href="<?= $_rootUrl ?>pages/news.php">
                        <i class="fas fa-newspaper"></i>
                        <span><?= clean($_navNews) ?></span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'announcements.php' ? 'active' : '' ?>"
                       href="<?= $_rootUrl ?>pages/announcements.php">
                        <i class="fas fa-bullhorn"></i>
                        <span><?= clean($_navAnnounce) ?></span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'gallery.php' ? 'active' : '' ?>"
                       href="<?= $_rootUrl ?>pages/gallery.php">
                        <i class="fas fa-images"></i>
                        <span><?= clean($_navGallery) ?></span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'downloads.php' ? 'active' : '' ?>"
                       href="<?= $_rootUrl ?>pages/downloads.php">
                        <i class="fas fa-download"></i>
                        <span><?= clean($_navDownloads) ?></span>
                    </a>
                </li>

                <?php
                $topPages = $_topPages;
                foreach ($topPages as $dp):
                    $isActive = (isset($_GET['slug']) && $_GET['slug'] === $dp['slug']);
                    $dpTitle  = trim(lang($dp, 'title'));
                    if ($dpTitle === '') $dpTitle = $dp['title_en'] ?? '';
                ?>
                <li class="nav-item">
                    <a class="nav-link <?= $isActive ? 'active' : '' ?>"
                       href="<?= $_rootUrl ?>pages/page-view.php?slug=<?= urlencode($dp['slug']) ?>">
                        <i class="<?= clean($dp['menu_icon']) ?>"></i>
                        <span><?= clean($dpTitle) ?></span>
                    </a>
                </li>
                <?php endforeach; ?>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'contact.php' ? 'active' : '' ?>"
                       href="<?= $_rootUrl ?>pages/contact.php">
                        <i class="fas fa-phone-alt"></i>
                        <span><?= clean($_navContact) ?></span>
                    </a>
                </li>

            </ul>

            <!-- Language Switcher Dropdown (Desktop) -->
            <div class="unified-nav-controls d-none d-lg-block">
                <div class="dropdown">
                    <button class="nav-pill-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-globe"></i>
                        <span><?= IS_TA ? 'தமிழ்' : (IS_SI ? 'සිංහල' : 'English') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end unified-dropdown">
                        <li>
                            <a class="dropdown-item <?= IS_SI ? 'active' : '' ?>" href="<?= clean(langSwitchUrl('si')) ?>">
                                <i class="fas fa-check me-2 <?= IS_SI ? '' : 'opacity-0' ?>"></i>සිංහල
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= IS_TA ? 'active' : '' ?>" href="<?= clean(langSwitchUrl('ta')) ?>">
                                <i class="fas fa-check me-2 <?= IS_TA ? '' : 'opacity-0' ?>"></i>தமிழ்
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= (!IS_SI && !IS_TA) ? 'active' : '' ?>" href="<?= clean(langSwitchUrl('en')) ?>">
                                <i class="fas fa-check me-2 <?= (!IS_SI && !IS_TA) ? '' : 'opacity-0' ?>"></i>English
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

        </div><!-- /collapse -->
    </div>
</nav>
