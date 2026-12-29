<?php
require_once '../includes/functions.php';
$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$downloads  = getDownloads(5);

global $conn;
$showAll  = isset($_GET['all']) && $_GET['all'] === '1';
$perPage  = 9;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $perPage;
$category = $_GET['cat'] ?? '';

$where = "status=1";
if ($category) {
    $cat = $conn->real_escape_string($category);
    $where .= " AND category='$cat'";
}
$total      = (int)$conn->query("SELECT COUNT(*) as c FROM news WHERE $where")->fetch_assoc()['c'];
$totalPages = $showAll ? 1 : (int)ceil($total / $perPage);
$limitSql   = $showAll ? '' : "LIMIT $perPage OFFSET $offset";
$newsList   = $conn->query("SELECT * FROM news WHERE $where ORDER BY created_at DESC $limitSql");
?>
<?php include '../includes/header.php'; ?>

<!-- Page Banner -->
<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2><i class="fas fa-newspaper me-2"></i><?= clean(siteText('page_news_title', 'News & Announcements')) ?></h2>
            </div>
            <div class="col-md-6 text-md-end">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb justify-content-md-end">
                        <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                        <li class="breadcrumb-item active"><?= clean(t('news')) ?></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-4">
    <div class="row g-4">

        <!-- MAIN CONTENT -->
        <div class="col-lg-9">
            <!-- Filter Tabs (Managed from Admin) -->
            <?php
                $newsCats = getNewsCategories(true);
                $showAllTab = ($settings['show_news_all_tab'] ?? '1') === '1';
            ?>
            <div class="mb-4">
                <div class="cat-filter-bar">
                    <?php if ($showAllTab): ?>
                    <a href="news.php" class="cat-filter-pill <?= !$category ? 'active' : '' ?>"><?= clean(t('all')) ?></a>
                    <?php endif; ?>
                    <?php foreach ($newsCats as $nc):
                        $ncLabel = IS_TA ? ($nc['name_ta'] ?: $nc['name_en']) : (IS_SI ? ($nc['name_si'] ?: $nc['name_en']) : $nc['name_en']);
                    ?>
                    <a href="news.php?cat=<?= urlencode($nc['slug']) ?>" class="cat-filter-pill <?= $category === $nc['slug'] ? 'active' : '' ?>"><?= clean($ncLabel) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($newsList && $newsList->num_rows > 0): ?>
            <div class="row g-3">
                <?php while ($news = $newsList->fetch_assoc()):
                    $_nCat = strtolower((string)($news['category'] ?? 'news'));
                    $_nIcon = $_nCat === 'announcement' ? 'fas fa-bullhorn' : ($_nCat === 'event' ? 'fas fa-calendar-check' : 'fas fa-newspaper');
                    $_nExcerpt = trim(strip_tags((string)langContent($news, 'content')));
                ?>
                <div class="col-md-4 col-sm-6">
                    <div class="news-card card h-100">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="news-icon-badge">
                                        <i class="<?= $_nIcon ?>"></i>
                                    </div>
                                    <span class="news-card-date"><i class="far fa-calendar-alt me-1"></i><?= clean(formatDate($news['created_at'])) ?></span>
                                </div>
                                <span class="badge-news"><?= clean(categoryLabel($news['category'])) ?></span>
                            </div>
                            <h5 class="news-card-heading"><?= clean(lang($news, 'title')) ?></h5>
                            <p class="news-card-excerpt flex-grow-1">
                                <?php if ($_nExcerpt !== ''): ?>
                                    <?= clean(truncateText($_nExcerpt, 95)) ?>
                                <?php else: ?>
                                    <i class="fas fa-calendar me-1"></i><?= formatDate($news['created_at']) ?>
                                <?php endif; ?>
                            </p>
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mt-auto pt-2">
                                <a href="news-detail.php?id=<?= $news['id'] ?>" class="news-pill-btn">
                                    <?= clean(siteText('label_read_more', 'Read More')) ?> <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                                <?php $chip = newsAttachment($news); if ($chip): $chipMeta = attachmentMeta($chip['ext']); ?>
                                <a href="news-detail.php?id=<?= $news['id'] ?>#attachment" class="attach-chip" title="<?= clean($chip['name']) ?>">
                                    <i class="<?= clean($chipMeta['icon']) ?>"></i>
                                    <span class="attach-chip-ext"><?= clean($chipMeta['label']) ?></span>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <?php if (!$showAll && $total > $perPage): ?>
            <div class="text-center mt-4">
                <a href="news.php?<?= $category ? 'cat=' . urlencode($category) . '&' : '' ?>all=1" class="btn-primary-gov d-inline-flex align-items-center gap-2">
                    <span><?= IS_TA ? 'அனைத்தையும் பார்க்க' : (IS_SI ? 'සියල්ල බලන්න' : 'See All') ?></span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <?php endif; ?>

            <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="news.php?page=<?= $i ?>&cat=<?= urlencode($category) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>

            <?php else: ?>
            <div class="alert alert-info"><?= clean(t('no_news')) ?></div>
            <?php endif; ?>
        </div>

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>
<?php include '../includes/footer.php'; ?>
