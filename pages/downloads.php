<?php
require_once '../includes/functions.php';
$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$dlCats     = getDownloadCategories(true);
$selCat     = trim((string)($_GET['cat'] ?? ''));

global $conn;
if ($selCat !== '') {
    $st = $conn->prepare("SELECT * FROM downloads WHERE status=1 AND category=? ORDER BY created_at DESC LIMIT 50");
    $st->bind_param('s', $selCat);
    $st->execute();
    $res = $st->get_result();
    $downloads = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
} else {
    $downloads = getDownloads(50);
}
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6"><h2><i class="fas fa-download me-2"></i><?= clean(siteText('page_downloads_title', 'Downloads')) ?></h2></div>
            <div class="col-md-6 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean(t('downloads')) ?></li>
                </ol></nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-4">
    <div class="row g-4">

        <!-- MAIN CONTENT -->
        <div class="col-lg-9">
            <?php if (!empty($dlCats)): ?>
            <div class="mb-4">
                <div class="cat-filter-bar">
                    <a href="downloads.php" class="cat-filter-pill <?= $selCat === '' ? 'active' : '' ?>"><?= clean(t('all')) ?></a>
                    <?php foreach ($dlCats as $dc):
                        $dcLabel = IS_TA ? ($dc['name_ta'] ?: $dc['name_en']) : (IS_SI ? ($dc['name_si'] ?: $dc['name_en']) : $dc['name_en']);
                    ?>
                    <a href="downloads.php?cat=<?= urlencode($dc['name_en']) ?>" class="cat-filter-pill <?= $selCat === $dc['name_en'] ? 'active' : '' ?>"><?= clean($dcLabel) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($downloads)): ?>
            <div class="row g-3">
                <?php foreach ($downloads as $dl): ?>
                <div class="col-md-6">
                    <a href="../uploads/downloads/<?= clean($dl['file_path']) ?>" class="download-item" target="_blank">
                        <div class="download-icon">
                            <i class="fas fa-file-<?= strtolower($dl['file_type'] ?? '') === 'pdf' ? 'pdf' : 'alt' ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div style="font-weight:600;color:var(--primary)"><?= clean(lang($dl, 'title')) ?></div>
                            <?php $subTxt = trim((string)lang($dl, 'subtitle')); if ($subTxt !== ''): ?>
                            <div class="small text-muted" style="line-height:1.35;margin-bottom:2px;"><?= clean($subTxt) ?></div>
                            <?php endif; ?>
                            <small class="text-muted">
                                <?php if ($dl['category']): ?><span class="me-2"><?= clean($dl['category']) ?></span><?php endif; ?>
                                <span><?= formatDate($dl['created_at']) ?></span>
                            </small>
                        </div>
                        <span class="badge bg-danger"><?= clean($dl['file_type'] ?: 'FILE') ?></span>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-file-download fa-4x text-muted mb-3 d-block"></i>
                <p class="text-muted"><?= clean(t('no_downloads')) ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- SIDEBAR -->
        <?php $downloads = getDownloads(5); // reset to 5 for sidebar ?>
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>
<?php include '../includes/footer.php'; ?>
