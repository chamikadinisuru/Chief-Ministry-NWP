<?php
require_once '../includes/functions.php';
$settings      = getAllSettings();
$quickLinks    = getQuickLinks();
$downloads     = getDownloads(5);
$announcements = getLatestNews(30, 'announcement');
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6"><h2><i class="fas fa-bullhorn me-2"></i><?= clean(siteText('page_announcements_title', 'Announcements')) ?></h2></div>
            <div class="col-md-6 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean(t('announcements')) ?></li>
                </ol></nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-4">
    <div class="row g-4">

        <!-- MAIN CONTENT -->
        <div class="col-lg-9">
            <?php if (!empty($announcements)): ?>
            <?php foreach ($announcements as $ann): ?>
            <div class="card card-gov p-3 mb-3">
                <div class="row align-items-center g-3">
                    <div class="col-auto">
                        <div style="width:50px;height:50px;background:var(--light-bg);border-radius:10px;display:flex;align-items:center;justify-content:center;">
                            <i class="fas fa-bullhorn" style="font-size:1.3rem;color:var(--primary)"></i>
                        </div>
                    </div>
                    <div class="col">
                        <h6 class="mb-1" style="color:var(--primary)"><?= clean(lang($ann, 'title')) ?></h6>
                        <small class="text-muted"><i class="fas fa-calendar me-1"></i><?= formatDate($ann['created_at']) ?></small>
                        <?php $chip = newsAttachment($ann); if ($chip): $chipMeta = attachmentMeta($chip['ext']); ?>
                        <a href="news-detail.php?id=<?= $ann['id'] ?>#attachment" class="attach-chip" title="<?= clean($chip['name']) ?>">
                            <i class="<?= clean($chipMeta['icon']) ?>"></i>
                            <span class="attach-chip-label"><?= clean(t('attachment')) ?></span>
                            <span class="attach-chip-ext"><?= clean($chipMeta['label']) ?></span>
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="col-auto">
                        <a href="news-detail.php?id=<?= $ann['id'] ?>" class="btn-primary-gov" style="font-size:13px;padding:7px 15px;">
                            <?= clean(siteText('label_read_more', 'Read More')) ?>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-bullhorn fa-4x text-muted mb-3 d-block"></i>
                <p class="text-muted"><?= clean(t('no_announcements')) ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>
<?php include '../includes/footer.php'; ?>
