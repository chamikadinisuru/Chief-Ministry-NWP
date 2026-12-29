<?php
require_once '../includes/functions.php';
$settings   = getAllSettings();
$quickLinks = getQuickLinks();
$downloads  = getDownloads(5);
$officials  = getMinistryOfficials();

$_contactAddress = langSetting($settings, 'address');

// Admin-uploaded official photos (with cache-busting so edits show immediately).
$_officialPhoto = function ($image) {
    $name = basename((string)$image);
    if ($name === '') return '';
    $path = __DIR__ . '/../uploads/officials/' . $name;
    return '../uploads/officials/' . rawurlencode($name)
        . (is_file($path) ? '?v=' . @filemtime($path) : '');
};
?>
<?php include '../includes/header.php'; ?>

<div class="page-banner">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6"><h2><i class="fas fa-envelope me-2"></i><?= clean(siteText('page_contact_title', 'Contact Us')) ?></h2></div>
            <div class="col-md-6 text-md-end">
                <nav><ol class="breadcrumb justify-content-md-end">
                    <li class="breadcrumb-item"><a href="../index.php"><?= clean(t('home')) ?></a></li>
                    <li class="breadcrumb-item active"><?= clean(t('contact')) ?></li>
                </ol></nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-4">
    <div class="row g-4">

        <!-- MAIN CONTENT -->
        <div class="col-lg-9">
            <!-- MINISTRY OFFICIALS (managed in Admin > Ministry Officials) -->
            <?php if (!empty($officials)): ?>
            <section class="officials-section mb-4">
                <h4 class="section-title"><?= clean(siteText('contact_officials_title', 'Ministry Secretary & Senior Officers')) ?></h4>
                <p class="text-muted small mb-3"><?= clean(siteText('contact_officials_subtitle', 'Secretary, additional secretaries and other senior officers')) ?></p>
                <div class="officials-grid">
                    <?php foreach ($officials as $official): ?>
                    <?php
                        $name = lang($official, 'name');
                        $designation = lang($official, 'designation');
                        $photo = $_officialPhoto($official['image'] ?? '');
                        $office = trim((string)($official['office_phone'] ?? ''));
                        $mobile = trim((string)($official['mobile'] ?? ''));
                        $fax    = trim((string)($official['fax'] ?? ''));
                        $email  = trim((string)($official['email'] ?? ''));
                    ?>
                    <article class="official-card">
                        <div class="official-photo-wrap">
                            <?php if ($photo !== ''): ?>
                                <img class="official-photo" src="<?= clean($photo) ?>" alt="<?= clean($name) ?>">
                            <?php else: ?>
                                <div class="official-photo official-photo-empty"><i class="fas fa-user"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="official-info">
                            <h5 class="official-name"><?= clean($name) ?></h5>
                            <?php if ($designation !== ''): ?>
                                <div class="official-designation"><?= clean($designation) ?></div>
                            <?php endif; ?>
                            <div class="official-contact-list">
                                <?php if ($office !== ''): ?>
                                <div class="official-contact-row"><i class="fas fa-phone"></i>
                                    <span><strong><?= clean(siteText('contact_official_office', 'Office')) ?>:</strong> <?= clean($office) ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($mobile !== ''): ?>
                                <div class="official-contact-row"><i class="fas fa-mobile-alt"></i>
                                    <span><strong><?= clean(siteText('contact_official_mobile', 'Mobile')) ?>:</strong> <?= clean($mobile) ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($fax !== ''): ?>
                                <div class="official-contact-row"><i class="fas fa-fax"></i>
                                    <span><strong><?= clean(siteText('contact_official_fax', 'Fax')) ?>:</strong> <?= clean($fax) ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($email !== ''): ?>
                                <div class="official-contact-row"><i class="fas fa-envelope"></i>
                                    <span><strong><?= clean(siteText('contact_official_email', 'Email')) ?>:</strong>
                                        <a href="mailto:<?= clean($email) ?>"><?= clean($email) ?></a>
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <div class="row g-4">

                <!-- Contact Info -->
                <div class="col-md-5">
                    <div class="card card-gov p-4 h-100 contact-info-card">
                        <h4 class="section-title"><?= clean(siteText('contact_info_title', 'Contact Information')) ?></h4>
                        <div class="d-flex gap-3 mb-3">
                            <div style="width:42px;height:42px;background:var(--light-bg);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <i class="fas fa-map-marker-alt" style="color:var(--primary)"></i>
                            </div>
                            <div>
                                <strong class="d-block"><?= clean(t('address')) ?></strong>
                                <span class="text-muted small"><?= clean($_contactAddress) ?></span>
                            </div>
                        </div>
                        <div class="d-flex gap-3 mb-3">
                            <div style="width:42px;height:42px;background:var(--light-bg);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <i class="fas fa-phone" style="color:var(--primary)"></i>
                            </div>
                            <div>
                                <strong class="d-block"><?= clean(t('phone')) ?></strong>
                                <span class="text-muted small"><?= clean($settings['phone'] ?? '') ?></span>
                            </div>
                        </div>
                        <div class="d-flex gap-3 mb-3">
                            <div style="width:42px;height:42px;background:var(--light-bg);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <i class="fas fa-envelope" style="color:var(--primary)"></i>
                            </div>
                            <div>
                                <strong class="d-block"><?= clean(t('email')) ?></strong>
                                <span class="text-muted small"><?= clean($settings['email'] ?? '') ?></span>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <div style="width:42px;height:42px;background:var(--light-bg);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <i class="fas fa-clock" style="color:var(--primary)"></i>
                            </div>
                            <div>
                                <strong class="d-block"><?= clean(t('office_hours')) ?></strong>
                                <span class="text-muted small"><?= clean(t('office_days')) ?><br><?= clean(t('office_time')) ?></span>
                            </div>
                        </div>

                        <hr>
                        <h6 class="fw-bold"><?= clean(t('follow_us')) ?></h6>
                        <div class="d-flex gap-2 align-items-center flex-nowrap">
                            <a href="<?= clean($settings['facebook'] ?? '#') ?>" target="_blank" rel="noopener" title="Facebook" aria-label="Facebook"
                               class="d-inline-flex align-items-center justify-content-center text-decoration-none text-white"
                               style="width:36px;height:36px;background:#1877F2;border-radius:50%;box-shadow:0 3px 10px rgba(24,119,242,0.28);transition:transform 0.2s;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22.675 0h-21.35c-.732 0-1.325.593-1.325 1.325v21.351c0 .731.593 1.324 1.325 1.324h11.495v-9.294h-3.128v-3.622h3.128v-2.671c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12v9.293h6.116c.73 0 1.323-.593 1.323-1.325v-21.35c0-.732-.593-1.325-1.325-1.325z"/></svg>
                            </a>
                            <a href="<?= clean($settings['twitter'] ?? '#') ?>" target="_blank" rel="noopener" title="X (Twitter)" aria-label="X (Twitter)"
                               class="d-inline-flex align-items-center justify-content-center text-decoration-none text-white"
                               style="width:36px;height:36px;background:#0f1419;border-radius:50%;box-shadow:0 3px 10px rgba(15,20,25,0.25);transition:transform 0.2s;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            </a>
                            <a href="<?= clean($settings['youtube'] ?? '#') ?>" target="_blank" rel="noopener" title="YouTube" aria-label="YouTube"
                               class="d-inline-flex align-items-center justify-content-center text-decoration-none text-white"
                               style="width:36px;height:36px;background:#FF0000;border-radius:50%;box-shadow:0 3px 10px rgba(255,0,0,0.25);transition:transform 0.2s;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Map -->
                <div class="col-md-7">
                    <div class="card card-gov overflow-hidden h-100" style="min-height:350px">
                        <div class="p-3 border-bottom">
                            <h5 class="mb-0 fw-bold"><i class="fas fa-map-marked-alt me-2 text-primary"></i><?= clean(siteText('contact_location_title', 'Our Location')) ?></h5>
                        </div>
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31686.32!2d80.36!3d7.49!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae33d09c8614751%3A0x4a8b2b3e4f1a8e1!2sKurunegala%2C%20Sri%20Lanka!5e0!3m2!1sen!2slk!4v1234567890"
                            width="100%" height="100%" style="border:0;min-height:300px" allowfullscreen="" loading="lazy">
                        </iframe>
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
