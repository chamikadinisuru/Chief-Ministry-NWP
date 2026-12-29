<?php
require_once '../includes/functions.php';
$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$downloads  = getDownloads(5);

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: news.php'); exit(); }
$news = getNewsById($id);
if (!$news) { header('Location: news.php'); exit(); }

$newsTitle = lang($news, 'title');
$newsBody  = langContent($news, 'content');
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 style="font-size:1.3rem"><?= clean(truncateText($newsTitle, 90)) ?></h2>
            </div>
            <div class="col-md-4 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item"><a href="news.php"><?= clean(t('news')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean(t('detail')) ?></li>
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
                <?php if ($news['image']): ?>
                <img src="../uploads/news/<?= clean($news['image']) ?>" class="img-fluid rounded mb-4"
                     alt="<?= clean($newsTitle) ?>">
                <?php endif; ?>

                <div class="d-flex gap-3 mb-3 align-items-center flex-wrap">
                    <span class="badge-news"><?= clean(categoryLabel($news['category'])) ?></span>
                    <small class="text-muted"><i class="fas fa-calendar me-1"></i><?= formatDate($news['created_at']) ?></small>
                </div>

                <h3 class="mb-3" style="color:var(--primary);font-size:1.4rem"><?= clean($newsTitle) ?></h3>

                <div class="<?= IS_SI ? 'page-content-si' : 'page-content-en' ?>"
                     style="line-height:<?= IS_SI ? '2' : '1.9' ?>;">
                    <?= renderEditorContent($newsBody) ?>
                </div>

                <?php $attach = newsAttachment($news); if ($attach): $aMeta = attachmentMeta($attach['ext']); ?>
                <div class="news-attachment" id="attachment">
                    <div class="attach-icon" style="color:<?= clean($aMeta['color']) ?>">
                        <i class="<?= clean($aMeta['icon']) ?>"></i>
                    </div>
                    <div class="attach-info">
                        <span class="attach-label"><i class="fas fa-paperclip me-1"></i><?= clean(t('attachment_hint')) ?></span>
                        <span class="attach-name"><?= clean($attach['name']) ?></span>
                        <span class="attach-meta">
                            <?= clean($aMeta['label']) ?><?= $attach['size'] > 0 ? ' &middot; ' . clean(formatFileSize($attach['size'])) : '' ?>
                        </span>
                    </div>
                    <div class="attach-actions">
                        <a href="../<?= clean($attach['url']) ?>" target="_blank" rel="noopener" class="btn-primary-gov btn-sm">
                            <i class="fas fa-eye me-1"></i><?= clean(t('view')) ?>
                        </a>
                        <a href="../<?= clean($attach['url']) ?>" download="<?= clean($attach['name']) ?>" class="btn-outline-gov btn-sm">
                            <i class="fas fa-download me-1"></i><?= clean(t('download')) ?>
                        </a>
                    </div>
                </div>

                <?php if ($attach['is_pdf']): ?>
                <details class="attach-preview">
                    <summary><i class="fas fa-file-pdf me-1"></i><?= clean(t('preview')) ?></summary>
                    <div class="attach-preview-frame">
                        <iframe data-src="../<?= clean($attach['url']) ?>#view=FitH" title="<?= clean($attach['name']) ?>" loading="lazy"></iframe>
                    </div>
                </details>
                <?php endif; ?>
                <?php endif; ?>

                <div class="mt-4 pt-3 border-top">
                    <a href="news.php" class="btn-primary-gov">
                        <i class="fas fa-arrow-left me-1"></i><?= clean(t('back_news')) ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<script>
document.querySelectorAll('.attach-preview').forEach(function (box) {
    box.addEventListener('toggle', function () {
        if (!box.open) { return; }
        var frame = box.querySelector('iframe');
        if (frame && !frame.getAttribute('src')) {
            frame.setAttribute('src', frame.getAttribute('data-src'));
        }
    });
});
</script>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>
<?php include '../includes/footer.php'; ?>
