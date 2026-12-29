<?php
require_once '../includes/functions.php';
$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$downloads  = getDownloads(5);
$page       = getPage('cm_message');

// Governor's name follows the selected language, with English fallback
$_govName = IS_SI
    ? (trim($settings['chief_minister_name_si'] ?? '') ?: trim($settings['chief_minister_name'] ?? ''))
    : (trim($settings['chief_minister_name'] ?? '') ?: trim($settings['chief_minister_name_si'] ?? ''));
if ($_govName === '') $_govName = t('hon_governor');

$_message = $page ? langContent($page, 'content') : '';
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6"><h2><?= clean(siteText('page_cm_message_title', "Hon. Governor's Message")) ?></h2></div>
            <div class="col-md-6 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean(t('cm_message')) ?></li>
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
                <div class="row g-4 align-items-start">
                    <div class="col-md-4 text-center">
                        <img src="../<?= clean($settings['cm_photo'] ?? 'assets/images/cm-photo.jpg') ?>"
                             alt="<?= clean(t('hon_governor')) ?>"
                             class="rounded-circle mb-3"
                             style="width:150px;height:150px;object-fit:cover;border:4px solid var(--accent);"
                             onerror="this.src='https://via.placeholder.com/150x150/490c16/fff?text=GOVERNOR'">
                        <h5 style="color:var(--primary);">
                            <?= clean($_govName) ?>
                        </h5>
                        <p class="text-muted small mb-0"><?= clean(t('hon_governor')) ?><br><?= clean(t('nwp')) ?></p>
                    </div>
                    <div class="col-md-8">
                        <h3 class="section-title"><?= clean(siteText('page_cm_message_heading', 'Message from the Hon. Governor')) ?></h3>
                        <?php if (trim((string)$_message) !== ''): ?>
                        <div class="<?= IS_SI ? 'page-content-si' : 'page-content-en' ?>"
                             style="line-height:<?= IS_SI ? '2' : '1.9' ?>;">
                            <?= renderEditorContent($_message) ?>
                        </div>
                        <?php elseif (IS_SI): ?>
                        <p style="line-height:2">අතිගරු ආණ්ඩුකාරවරයා ලෙස වයඹ පළාතේ ජනතාවට සේවය කිරීම මට ලැබී ඇති වටිනා අවස්ථාවකි. අපගේ පළාත උරුමයෙන් හා විශාල විභවයෙන් පොහොසත් ය.</p>
                        <p style="line-height:2">විනිවිදභාවයෙන් යුත් පාලනයක්, තිරසාර සංවර්ධනයක් සහ ගුණාත්මක මහජන සේවාවක් සැපයීමට මගේ පරිපාලනය කැපවී සිටී.</p>
                        <p style="line-height:2">අනාගත පරපුර වෙනුවෙන් සමෘද්ධිමත් වයඹ පළාතක් ගොඩනගමු.</p>
                        <?php else: ?>
                        <p style="line-height:1.9">It is my privilege and honour to serve the people of North Western Province as Hon. Governor. Our province, with its rich heritage and vast potential, stands at an important juncture of development.</p>
                        <p style="line-height:1.9">My administration is committed to delivering transparent governance, sustainable development, and quality public services to all citizens of our province.</p>
                        <p style="line-height:1.9">Together, we shall build a prosperous North Western Province for future generations.</p>
                        <?php endif; ?>
                        <div class="mt-3 pt-3 border-top">
                            <strong style="color:var(--primary)"><?= clean($_govName) ?></strong><br>
                            <small class="text-muted"><?= clean(t('governor_nwp')) ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>
<?php include '../includes/footer.php'; ?>
