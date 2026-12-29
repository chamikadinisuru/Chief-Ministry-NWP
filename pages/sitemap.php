<?php
require_once '../includes/functions.php';
$settings = getAllSettings();

// Same editable labels used in the header (Admin > Header Manager / Site Texts)
$_smText = function (string $key, string $defaultEn, string $defaultSi) use ($settings): string {
    $base = trim((string)($settings[$key] ?? ''));
    $si   = trim((string)($settings[$key . '_si'] ?? ''));
    if (IS_SI) {
        return $si !== '' ? $si : ($base !== '' ? $base : $defaultSi);
    }
    return $base !== '' ? $base : ($si !== '' ? $si : $defaultEn);
};

$_smTitle    = $_smText('header_sitemap_label', 'Site Map', 'අඩවි සිතියම');
$_smTitleAlt = IS_SI
    ? trim((string)($settings['header_sitemap_label'] ?? ''))
    : trim((string)($settings['header_sitemap_label_si'] ?? ''));
if ($_smTitleAlt === $_smTitle) {
    $_smTitleAlt = '';
}

// Core pages (labels match the menu bar)
$smMain = [
    ['label' => $_smText('nav_home', t('home'), t('home')),                       'url' => '../index.php',            'icon' => 'fas fa-home'],
    ['label' => $_smText('nav_news', t('news'), t('news')),                       'url' => 'news.php',                'icon' => 'fas fa-newspaper'],
    ['label' => $_smText('nav_announcements', t('announcements'), t('announcements')), 'url' => 'announcements.php',   'icon' => 'fas fa-bullhorn'],
    ['label' => $_smText('nav_gallery', t('gallery'), t('gallery')),              'url' => 'gallery.php',             'icon' => 'fas fa-images'],
    ['label' => $_smText('nav_downloads', t('downloads'), t('downloads')),        'url' => 'downloads.php',           'icon' => 'fas fa-download'],
    ['label' => $_smText('nav_contact', t('contact'), t('contact')),              'url' => 'contact.php',             'icon' => 'fas fa-envelope'],
];

// About section
$smAbout = [
    ['label' => t('about_ministry'), 'url' => 'about.php',      'icon' => 'fas fa-building'],
    ['label' => t('vision'),         'url' => 'vision.php',     'icon' => 'fas fa-eye'],
    ['label' => t('cm_message'),     'url' => 'cm-message.php', 'icon' => 'fas fa-comment-dots'],
];

// Pages added from Admin > Pages
$smTopPages = [];
$smAboutPages = [];
foreach (getMenuPages() as $p) {
    $pTitle = trim(lang($p, 'title'));
    if ($pTitle === '') {
        $pTitle = $p['title_en'] ?? '';
    }
    $item = [
        'label' => $pTitle,
        'url'   => 'page-view.php?slug=' . urlencode($p['slug']),
        'icon'  => trim((string)($p['menu_icon'] ?? '')) ?: 'fas fa-file-alt',
    ];
    if (($p['menu_parent'] ?? '') === 'about') {
        $smAbout[] = $item;
    } else {
        $smTopPages[] = $item;
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2><?= clean($_smTitle) ?></h2>
            </div>
            <div class="col-md-6 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean($_smTitle) ?></li>
                </ol></nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-4">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="bg-white border rounded-3 p-4 h-100 shadow-sm">
                <h3 class="h5 fw-bold mb-3"><?= clean(t('home')) ?></h3>
                <ul class="list-unstyled mb-0 sitemap-list">
                    <?php foreach ($smMain as $link): ?>
                    <li>
                        <a href="<?= clean($link['url']) ?>">
                            <i class="<?= clean($link['icon']) ?> me-2"></i><?= clean($link['label']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="bg-white border rounded-3 p-4 h-100 shadow-sm">
                <h3 class="h5 fw-bold mb-3"><?= clean(t('about')) ?></h3>
                <ul class="list-unstyled mb-0 sitemap-list">
                    <?php foreach ($smAbout as $link): ?>
                    <li>
                        <a href="<?= clean($link['url']) ?>">
                            <i class="<?= clean($link['icon']) ?> me-2"></i><?= clean($link['label']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <?php if ($smTopPages): ?>
        <div class="col-12">
            <div class="bg-white border rounded-3 p-4 shadow-sm">
                <h3 class="h5 fw-bold mb-3"><?= clean(t('quick_links')) ?></h3>
                <ul class="list-unstyled mb-0 sitemap-list row">
                    <?php foreach ($smTopPages as $link): ?>
                    <li class="col-md-6">
                        <a href="<?= clean($link['url']) ?>">
                            <i class="<?= clean($link['icon']) ?> me-2"></i><?= clean($link['label']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
