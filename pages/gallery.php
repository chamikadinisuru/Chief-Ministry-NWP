<?php
require_once '../includes/functions.php';
$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$downloads  = getDownloads(5);
$gallery    = getGallery(50);
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6"><h2><i class="fas fa-images me-2"></i><?= clean(siteText('page_gallery_title', 'Photo Gallery')) ?></h2></div>
            <div class="col-md-6 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean(t('gallery')) ?></li>
                </ol></nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-4">
    <div class="row g-4">

        <!-- MAIN CONTENT -->
        <div class="col-lg-9">
            <?php if (!empty($gallery)): ?>
            <div class="row g-3">
                <?php foreach ($gallery as $img): ?>
                <div class="col-md-4 col-6">
                    <div class="gallery-item" data-bs-toggle="modal" data-bs-target="#imgModal"
                         data-src="../uploads/gallery/<?= clean($img['image']) ?>"
                         data-title="<?= clean(lang($img, 'title')) ?>">
                        <img src="../uploads/gallery/<?= clean($img['image']) ?>" alt="<?= clean(lang($img, 'title')) ?>"
                             onerror="this.src='https://via.placeholder.com/400x300/0a3d6b/fff?text=Gallery'">
                        <div class="gallery-overlay"><i class="fas fa-search-plus"></i></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-images fa-4x text-muted mb-3 d-block"></i>
                <p class="text-muted"><?= clean(t('no_gallery')) ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar.php'; ?>

    </div>
</div>

<!-- Lightbox Modal -->
<div class="modal fade" id="imgModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark">
            <div class="modal-header border-0">
                <h6 class="modal-title text-white" id="imgModalTitle"></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <img src="" id="modalImg" class="img-fluid w-100">
            </div>
        </div>
    </div>
</div>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>

<script>
document.querySelectorAll('[data-bs-target="#imgModal"]').forEach(el => {
    el.addEventListener('click', function() {
        document.getElementById('modalImg').src = this.dataset.src;
        document.getElementById('imgModalTitle').textContent = this.dataset.title;
    });
});
</script>

<?php include '../includes/footer.php'; ?>
