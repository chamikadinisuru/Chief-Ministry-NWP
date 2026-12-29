<?php
require_once '../includes/functions.php';
$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$downloads  = getDownloads(5);
$page       = getPage('about');

$aboutTitle    = $page ? lang($page, 'title') : t('about_ministry');
if (trim($aboutTitle) === '') $aboutTitle = t('about_ministry');

$aboutTitleAlt = '';
if ($page) {
    $aboutTitleAlt = IS_SI
        ? (string)($page['title'] ?? '')
        : (string)($page['title_si'] ?? '');
    if ($aboutTitleAlt === $aboutTitle) $aboutTitleAlt = '';
}

$aboutContent = $page ? langContent($page, 'content') : '';
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2><?= clean($aboutTitle) ?></h2>
            </div>
            <div class="col-md-6 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item"><a href="about.php"><?= clean(t('about')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean(t('about_ministry')) ?></li>
                </ol></nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-4">
    <div class="row g-4">

        <!-- MAIN CONTENT -->
        <div class="col-lg-9">
            <div class="card card-gov p-4">
                <h3 class="section-title"><?= clean($aboutTitle) ?></h3>
                <div class="<?= IS_SI ? 'page-content-si' : 'page-content-en' ?>"
                     style="line-height:<?= IS_SI ? '2' : '1.9' ?>;">
                    <?= renderEditorContent($aboutContent) ?>
                </div>
            </div>
        </div>

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>
<?php include '../includes/footer.php'; ?>
