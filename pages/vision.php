<?php
require_once '../includes/functions.php';
$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$downloads  = getDownloads(5);
$page       = getPage('vision');

// Page title (admin controlled), selected language + other language subtitle
$_vmPageTitleEn = trim($settings['vision_page_title'] ?? '');
$_vmPageTitleEn = $_vmPageTitleEn !== '' ? $_vmPageTitleEn : ($page['title'] ?? 'Vision & Mission');

$_vmPageTitleSi = trim($settings['vision_page_title_si'] ?? '');
$_vmPageTitleSi = $_vmPageTitleSi !== '' ? $_vmPageTitleSi : ($page['title_si'] ?? '');
if (trim($_vmPageTitleSi) === '') $_vmPageTitleSi = 'දැක්ම සහ මෙහෙවර';

$_vmPageTitleTa = trim($settings['vision_page_title_ta'] ?? '');
if ($_vmPageTitleTa === '') $_vmPageTitleTa = 'தொலைநோக்கு மற்றும் பணி';

$_vmPageTitle    = IS_TA ? $_vmPageTitleTa : (IS_SI ? $_vmPageTitleSi : $_vmPageTitleEn);
$_vmPageTitleAlt = IS_SI ? $_vmPageTitleEn : $_vmPageTitleSi;
if ($_vmPageTitleAlt === $_vmPageTitle) $_vmPageTitleAlt = '';

// Section values with fallback to the old page content
$_vision = [
    'title'    => trim($settings['vision_title'] ?? '') ?: 'Our Vision',
    'title_si' => trim($settings['vision_title_si'] ?? '') ?: 'අපගේ දැක්ම',
    'title_ta' => trim($settings['vision_title_ta'] ?? '') ?: 'எமது தொலைநோக்கு',
    'text'     => array_key_exists('vision_text', $settings) ? $settings['vision_text'] : ($page['content'] ?? ''),
    'text_si'  => array_key_exists('vision_text_si', $settings) ? $settings['vision_text_si'] : ($page['content_si'] ?? ''),
    'text_ta'  => $settings['vision_text_ta'] ?? '',
    'logo'     => trim($settings['vision_logo'] ?? ''),
    'icon'     => 'fas fa-eye',
];
$_mission = [
    'title'    => trim($settings['mission_title'] ?? '') ?: 'Our Mission',
    'title_si' => trim($settings['mission_title_si'] ?? '') ?: 'අපගේ මෙහෙවර',
    'title_ta' => trim($settings['mission_title_ta'] ?? '') ?: 'எமது பணி',
    'text'     => $settings['mission_text'] ?? '',
    'text_si'  => $settings['mission_text_si'] ?? '',
    'text_ta'  => $settings['mission_text_ta'] ?? '',
    'logo'     => trim($settings['mission_logo'] ?? ''),
    'icon'     => 'fas fa-bullseye',
];

// Fallback: when no logo is uploaded, a themed icon is shown
$_vmPfx = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2><?= clean($_vmPageTitle) ?></h2>
            </div>
            <div class="col-md-6 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item"><a href="about.php"><?= clean(t('about')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean(t('vision')) ?></li>
                </ol></nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-4">
    <div class="row g-4">

        <!-- MAIN CONTENT -->
        <div class="col-lg-9">

            <?php foreach ([['vision', $_vision, 'vm-vision'], ['mission', $_mission, 'vm-mission']] as [$key, $sec, $cls]): ?>
            <?php
                $logo = $sec['logo'];

                $title = IS_TA
                    ? ($sec['title_ta'] !== '' ? $sec['title_ta'] : $sec['title'])
                    : (IS_SI
                        ? ($sec['title_si'] !== '' ? $sec['title_si'] : $sec['title'])
                        : ($sec['title'] !== '' ? $sec['title'] : $sec['title_si']));

                $rawText = IS_TA
                    ? ($sec['text_ta'] !== '' ? $sec['text_ta'] : $sec['text'])
                    : (IS_SI
                        ? ($sec['text_si'] !== '' ? $sec['text_si'] : $sec['text'])
                        : ($sec['text'] !== '' ? $sec['text'] : $sec['text_si']));

                $text = renderEditorContent($rawText);
            ?>
            <section class="vm-card <?= $cls ?> mb-4">
                <div class="vm-head">
                    <div class="vm-logo">
                        <?php if ($logo !== ''): ?>
                        <img src="<?= clean($_vmPfx . $logo) ?>" alt="<?= clean($title) ?> logo"
                             onerror="this.parentElement.innerHTML='<i class=&quot;<?= $sec['icon'] ?>&quot;></i>';">
                        <?php else: ?>
                        <i class="<?= $sec['icon'] ?>"></i>
                        <?php endif; ?>
                    </div>
                    <div class="vm-heading">
                        <h3 class="vm-title"><?= clean($title) ?></h3>
                    </div>
                </div>

                <?php if ($text !== ''): ?>
                <div class="vm-text <?= IS_SI ? 'vm-text-si page-content-si' : 'page-content-en' ?>"><?= $text ?></div>
                <?php else: ?>
                <p class="text-muted fst-italic mb-0">
                    <?= clean(t('content_not_added')) ?> <?= clean(t('admin_hint')) ?>
                </p>
                <?php endif; ?>
            </section>
            <?php endforeach; ?>

        </div>

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>
<?php include '../includes/footer.php'; ?>
