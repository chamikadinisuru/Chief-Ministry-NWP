<?php
require_once '../includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
if (!$slug) {
    header('Location: ../index.php');
    exit();
}

// Legacy slug redirects (keeps old bookmarks working)
$legacySlugs = [
    'http-localhost-cmnew-admin-custom-pages-php' => 'iau',
];
if (isset($legacySlugs[$slug])) {
    header('Location: page-view.php?slug=' . urlencode($legacySlugs[$slug]), true, 301);
    exit();
}

$page = getCustomPageBySlug($slug);
if (!$page) {
    // 404 - page not found
    header('HTTP/1.0 404 Not Found');
    $settings   = getAllSettings();
    $quickLinks = getQuickLinks();
    $downloads  = getDownloads(5);
    include '../includes/header.php';
    ?>
    <div class="page-banner">
        <div class="container">
            <h2><i class="fas fa-exclamation-triangle me-2"></i><?= clean(t('page_not_found')) ?></h2>
        </div>
    </div>
    <div class="container my-5 text-center">
        <i class="fas fa-search fa-4x text-muted mb-3 d-block"></i>
        <h4><?= clean(t('page_not_found_msg')) ?></h4>
        <a href="../index.php" class="btn-primary-gov mt-3 d-inline-block">
            <i class="fas fa-home me-1"></i><?= clean(t('back_home')) ?>
        </a>
    </div>
    <?php
    include '../includes/footer.php';
    exit();
}

$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$downloads  = getDownloads(5);

// Selected-language title / content (with fallback to the other language)
$pageTitle = trim(lang($page, 'title'));
if ($pageTitle === '') $pageTitle = (string)($page['title_en'] ?? '');

$pageTitleAlt = IS_SI ? (string)($page['title_en'] ?? '') : (string)($page['title_si'] ?? '');
if ($pageTitleAlt === $pageTitle) $pageTitleAlt = '';

$pageContent = langContent($page, 'content');

// Page-specific class (e.g. slug "iau" -> "page-iau") for tailored styling
$pageSlugClass = 'page-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)($page['slug'] ?? ''))), '-');
$hidePageHead  = ($page['slug'] === 'iau');
?>
<?php include '../includes/header.php'; ?>

<!-- Page Banner -->
<div class="page-banner" <?php if(!empty($page['banner_img'])): ?>
     style="background-image:linear-gradient(rgba(73,12,22,0.78),rgba(20,20,22,0.82)),url('../<?= clean($page['banner_img']) ?>');background-size:cover;background-position:center;"
<?php endif; ?>>
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2><?= clean($pageTitle) ?></h2>
            </div>
            <div class="col-md-4 text-md-end">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb justify-content-md-end mb-0">
                        <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                        <li class="breadcrumb-item active"><?= clean($pageTitle) ?></li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Main Layout -->
<div class="container my-4">
    <div class="row g-4">

        <!-- CONTENT -->
        <div class="col-lg-9">
            <div class="card card-gov p-4 <?= clean($pageSlugClass) ?>">

                <?php if (!$hidePageHead): ?>
                <!-- Heading + last updated badge -->
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                    <h3 class="mb-0" style="color:var(--primary);font-size:1.4rem;">
                        <i class="<?= clean($page['menu_icon'] ?? 'fas fa-file-alt') ?> me-2"></i>
                        <?= clean($pageTitle) ?>
                    </h3>
                    <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>
                        <?= clean(t('updated')) ?>: <?= formatDate($page['updated_at']) ?>
                    </small>
                </div>

                <hr class="mb-4">
                <?php endif; ?>

                <!-- Selected-language content -->
                <?php if (trim((string)$pageContent) !== ''): ?>
                <div class="<?= IS_SI ? 'page-content-si' : 'page-content-en' ?>"
                     style="line-height:<?= IS_SI ? '2.1' : '1.9' ?>;font-size:15px;">
                    <?= renderEditorContent($pageContent) ?>
                </div>
                <?php endif; ?>

                <?php if (in_array(strtolower((string)($page['slug'] ?? '')), ['procument', 'procurement'], true)):
                    $procItems = getProcurements(true);
                ?>
                <div class="mt-3">
                    <?php if (!empty($procItems)): ?>
                    <div class="row g-3">
                        <?php foreach ($procItems as $pr):
                            $prTitle = IS_TA ? ($pr['title_ta'] ?: $pr['title']) : (IS_SI ? ($pr['title_si'] ?: $pr['title']) : $pr['title']);
                            $prDesc  = IS_TA ? ($pr['description_ta'] ?: $pr['description']) : (IS_SI ? ($pr['description_si'] ?: $pr['description']) : $pr['description']);
                        ?>
                        <div class="col-12">
                            <div class="p-3 rounded-4 announcement-glass-card js-proc-card"
                                 role="button"
                                 tabindex="0"
                                 style="cursor:pointer;transition:transform 0.2s ease, box-shadow 0.2s ease;"
                                 data-ref="<?= clean($pr['ref_no'] ?? '') ?>"
                                 data-title="<?= clean($prTitle) ?>"
                                 data-desc="<?= clean((string)$prDesc) ?>"
                                 data-date="<?= !empty($pr['closing_date']) ? clean(date('Y-m-d', strtotime($pr['closing_date']))) : '' ?>"
                                 data-doc="<?= !empty($pr['attachment']) ? '../uploads/procurement/' . clean($pr['attachment']) : '' ?>"
                                 data-doc-name="<?= clean($pr['attachment_name'] ?: ($pr['attachment'] ?? 'Document')) ?>">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <?php if (!empty($pr['ref_no'])): ?>
                                        <span class="badge rounded-pill mb-1" style="background:rgba(107,20,35,0.12);color:#6b1423;font-size:11.5px;">
                                            <?= clean($pr['ref_no']) ?>
                                        </span>
                                        <?php endif; ?>
                                        <h5 class="fw-bold mb-1" style="color:var(--primary);"><?= clean($prTitle) ?></h5>
                                    </div>
                                    <?php if (!empty($pr['closing_date'])): ?>
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-2 rounded-pill" style="font-size:12px;">
                                        <i class="fas fa-calendar-alt me-1"></i>
                                        <?= IS_TA ? 'தேதி: ' : (IS_SI ? 'දිනය: ' : 'Date: ') ?><?= clean(date('Y-m-d', strtotime($pr['closing_date']))) ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (trim((string)$prDesc) !== ''): ?>
                                <p class="text-muted small mb-2" style="line-height:1.65;"><?= nl2br(clean($prDesc)) ?></p>
                                <?php endif; ?>
                                <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-primary-gov js-proc-open-btn">
                                        <i class="fas fa-eye me-1"></i>
                                        <?= IS_TA ? 'விவரங்களைப் பார்க்கவும்' : (IS_SI ? 'විස්තර බලන්න' : 'View Details') ?>
                                    </button>
                                    <?php if (!empty($pr['attachment'])): ?>
                                    <a href="../uploads/procurement/<?= clean($pr['attachment']) ?>" download target="_blank" class="btn btn-sm btn-outline-primary js-proc-dl-stop" style="border-radius:20px;">
                                        <i class="fas fa-file-download me-1"></i>
                                        <?= IS_TA ? 'ஆவணத்தைப் பதிவிறக்கவும்' : (IS_SI ? 'ලේඛනය බාගත කරන්න' : 'Download Document') ?>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-light border text-muted mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        <?= IS_TA ? 'தற்போது செயலில் உள்ள ஒப்பந்தப் புள்ளிகள் எதுவும் இல்லை.' : (IS_SI ? 'දැනට ලංසු කැඳවීම් නොමැත.' : 'No active procurement / tender notices at the moment.') ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Back button -->
                <div class="mt-4 pt-3 border-top">
                    <a href="../index.php" class="btn-primary-gov">
                        <i class="fas fa-arrow-left me-1"></i><?= clean(t('back_home')) ?>
                    </a>
                </div>

            </div>
        </div>

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>

<!-- Procurement Detail Popup Modal -->
<div class="modal fade" id="procDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:20px;overflow:hidden;background:rgba(255,255,255,0.96);backdrop-filter:blur(16px);">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#490c16 0%,#6b1423 100%);border-bottom:2px solid #c8a415;padding:18px 24px;">
                <div>
                    <span id="pmRefBadge" class="badge rounded-pill mb-1 d-none" style="background:rgba(200,164,21,0.22);color:#fde68a;border:1px solid rgba(200,164,21,0.45);font-size:11.5px;"></span>
                    <h5 class="modal-title fw-bold mb-0" id="pmTitle"></h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3 d-none" id="pmDateWrap">
                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-2 rounded-pill" style="font-size:12.5px;">
                        <i class="fas fa-calendar-alt me-1"></i>
                        <?= IS_TA ? 'தேதி: ' : (IS_SI ? 'දිනය: ' : 'Date: ') ?><span id="pmDate"></span>
                    </span>
                </div>
                <div id="pmDesc" class="text-dark mb-4" style="line-height:1.85;font-size:15px;white-space:pre-line;"></div>
                <div id="pmDocBox" class="p-3 rounded-3 d-none justify-content-between align-items-center flex-wrap gap-2" style="background:rgba(107,20,35,0.06);border:1px solid rgba(107,20,35,0.16);">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-file-pdf fa-2x" style="color:#6b1423;"></i>
                        <div>
                            <div class="fw-semibold small text-dark" id="pmDocName"></div>
                            <div class="text-muted" style="font-size:11.5px;"><?= IS_TA ? 'அதிகாரப்பூர்வ ஆவணம்' : (IS_SI ? 'නිල ලේඛනය' : 'Official Tender Document') ?></div>
                        </div>
                    </div>
                    <a href="#" id="pmDocLink" download target="_blank" class="btn btn-sm btn-primary-gov">
                        <i class="fas fa-download me-1"></i>
                        <?= IS_TA ? 'ஆவணத்தைப் பதிவிறக்கவும்' : (IS_SI ? 'ලේඛනය බාගත කරන්න' : 'Download Document') ?>
                    </a>
                </div>
            </div>
            <div class="modal-footer border-top" style="background:rgba(107,20,35,0.02);">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal" style="border-radius:20px;">
                    <?= IS_TA ? 'மூடு' : (IS_SI ? 'වසන්න' : 'Close') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('procDetailModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

    document.querySelectorAll('.js-proc-dl-stop').forEach(a => {
        a.addEventListener('click', e => e.stopPropagation());
    });

    function openProcModal(card) {
        const ref = card.dataset.ref || '';
        const title = card.dataset.title || '';
        const desc = card.dataset.desc || '';
        const dt = card.dataset.date || '';
        const doc = card.dataset.doc || '';
        const docName = card.dataset.docName || 'Document';

        const refEl = document.getElementById('pmRefBadge');
        refEl.textContent = ref;
        refEl.classList.toggle('d-none', !ref);

        document.getElementById('pmTitle').textContent = title;
        document.getElementById('pmDesc').textContent = desc || (<?= json_encode(IS_SI ? 'වැඩි විස්තර සඳහා පහත ලේඛනය බාගත කරන්න.' : 'Please download the attached document for full details.') ?>);

        const dateWrap = document.getElementById('pmDateWrap');
        document.getElementById('pmDate').textContent = dt;
        dateWrap.classList.toggle('d-none', !dt);

        const docBox = document.getElementById('pmDocBox');
        if (doc) {
            document.getElementById('pmDocName').textContent = docName;
            document.getElementById('pmDocLink').href = doc;
            docBox.classList.remove('d-none');
            docBox.classList.add('d-flex');
        } else {
            docBox.classList.add('d-none');
            docBox.classList.remove('d-flex');
        }
        modal.show();
    }

    document.querySelectorAll('.js-proc-card').forEach(card => {
        card.addEventListener('click', () => openProcModal(card));
        card.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openProcModal(card);
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
