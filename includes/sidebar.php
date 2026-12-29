<?php
$_isHome      = basename($_SERVER['PHP_SELF']) === 'index.php';
$_sSettings   = isset($settings)   ? $settings   : getAllSettings();
$_sQuickLinks = isset($quickLinks) ? $quickLinks : getQuickLinks();
$_sDownloads  = isset($downloads)  ? $downloads  : getDownloads(5);

// Resolve relative asset paths (root vs /pages/)
$_pfx = (strpos((string)($_SERVER['PHP_SELF'] ?? ''), '/pages/') !== false) ? '../' : '';

// Show / hide switches (a missing key means "visible", "0" means hidden)
$_show = function (string $key) use ($_sSettings): bool {
    return !isset($_sSettings[$key]) || (string)$_sSettings[$key] !== '0';
};

// Cache-busting URL for admin-uploaded images so replacements appear immediately
$_asset = function (string $path) use ($_pfx): string {
    $path = trim($path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $path)) {
        return $path;
    }
    $rel = ltrim($path, '/');
    $abs = __DIR__ . '/../' . $rel;
    $v   = is_file($abs) ? filemtime($abs) : 0;
    return $_pfx . $rel . ($v ? '?v=' . $v : '');
};

// Number of downloads shown in the sidebar
$_dlLimit = (int)($_sSettings['sidebar_downloads_limit'] ?? 5);
if ($_dlLimit < 1 || $_dlLimit > 20) $_dlLimit = 5;
$_sDownloads = array_slice($_sDownloads, 0, $_dlLimit);

// ① Province emblem card
$_emblemImg     = trim($_sSettings['province_emblem_image'] ?? '');
$_emblemTitleSi = trim($_sSettings['province_emblem_title'] ?? '');
if ($_emblemTitleSi === '') $_emblemTitleSi = 'වයඹ පළාත';
$_emblemTitleEn = trim($_sSettings['province_emblem_subtitle'] ?? '');
if ($_emblemTitleEn === '') $_emblemTitleEn = 'North Western Province';
$_emblemTitle   = IS_SI ? $_emblemTitleSi : $_emblemTitleEn;
$_emblemSub     = IS_SI ? $_emblemTitleEn : $_emblemTitleSi;
$_emblemLink    = trim($_sSettings['province_emblem_link'] ?? '');
$_emblemShow    = $_show('province_emblem_show');

// ② Special banner card
$_bannerImg   = trim($_sSettings['special_banner_image'] ?? '');
$_bannerLink  = trim($_sSettings['special_banner_link'] ?? '');
$_bannerTitle = trim(langSetting($_sSettings, 'special_banner_title'));
if ($_bannerTitle === '') $_bannerTitle = IS_SI ? 'විශේෂ නිවේදනය' : 'Special Notice';
$_bannerShow  = $_show('special_banner_show');

// ③ IAU unit card
$_iauLink     = trim($_sSettings['iau_link'] ?? '');
$_iauTitle    = trim(langSetting($_sSettings, 'iau_title'));
$_iauLogo     = trim($_sSettings['iau_logo'] ?? '');
$_iauSubtitle = siteText('sidebar_iau_subtitle', 'Internal Audit Unit');
$_iauCtaText  = siteText('sidebar_iau_cta', 'Submit Your Inquiry');
$_iauMail     = trim($_sSettings['sidebar_iau_email'] ?? '');
if ($_iauMail === '') $_iauMail = trim($_sSettings['email'] ?? '');
if ($_iauMail === '') $_iauMail = 'chiefminnwp@sltnet.lk';
$_iauSubject  = trim(langSetting($_sSettings, 'sidebar_iau_subject'));
if ($_iauSubject === '') $_iauSubject = IS_SI ? 'විමසීම' : 'Inquiry';
$_iauCtaHref  = 'mailto:' . $_iauMail . '?subject=' . rawurlencode($_iauSubject);
$_iauShow     = $_show('sidebar_iau_show');

// ④ QR code card
$_qrImg      = trim($_sSettings['qr_code_image'] ?? '');
$_qrTitle    = trim(langSetting($_sSettings, 'qr_code_title'));
if ($_qrTitle === '') $_qrTitle = t('scan_qr');
$_qrScanText = siteText('sidebar_qr_scan_text', 'Scan to visit our website');
$_qrShow     = $_show('sidebar_qr_show');

// ⑤ / ⑥ Section switches
$_qlShow = $_show('sidebar_quick_links_show');
$_dlShow = $_show('sidebar_downloads_show');

// Link/Titles fallbacks
if ($_iauLink === '')  $_iauLink  = $_pfx . 'pages/page-view.php?slug=iau';
if ($_iauTitle === '') $_iauTitle = t('iau_unit');
$_iauExternal = (bool)preg_match('#^https?://#i', $_iauLink);
?>

<!-- ===== SIDEBAR ===== -->
<div class="col-lg-3 col-md-12">
<div class="sidebar-sticky <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'sidebar-sticky--home' : '' ?>">

    <?php if (!$_isHome): ?>
    <div class="row g-2 portal-cards-grid mb-3 align-items-stretch">
    <?php endif; ?>

    <!-- ① PROVINCE EMBLEM CARD -->
    <?php if (!$_isHome && $_emblemShow): ?>
    <div class="col-6 col-lg-12">
    <div class="side-media-card h-100 mb-0">
        <!-- gold top stripe -->
        <div class="side-media-top"></div>

        <?php if (!empty($_emblemLink)): ?>
        <a href="<?= clean($_emblemLink) ?>" target="_blank" class="side-media-link">
        <?php endif; ?>

        <!-- image area: same size as the banner below -->
        <div class="side-media">
            <?php if (!empty($_emblemImg)): ?>
            <img src="<?= clean($_asset($_emblemImg)) ?>"
                 alt="<?= clean($_emblemTitle) ?>"
                 class="side-media-img"
                 onerror="this.style.display='none'">
            <?php else: ?>
            <svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg"
                 style="width:100px;height:100px;flex-shrink:0;">
                <circle cx="60" cy="60" r="58" fill="none" stroke="#c8a415" stroke-width="3"/>
                <circle cx="60" cy="60" r="50" fill="#0a3d6b"/>
                <ellipse cx="60" cy="38" rx="9" ry="18" fill="#c8a415" transform="rotate(0 60 60)"/>
                <ellipse cx="60" cy="38" rx="9" ry="18" fill="#d4af37" transform="rotate(45 60 60)"/>
                <ellipse cx="60" cy="38" rx="9" ry="18" fill="#c8a415" transform="rotate(90 60 60)"/>
                <ellipse cx="60" cy="38" rx="9" ry="18" fill="#d4af37" transform="rotate(135 60 60)"/>
                <ellipse cx="60" cy="38" rx="9" ry="18" fill="#c8a415" transform="rotate(180 60 60)"/>
                <ellipse cx="60" cy="38" rx="9" ry="18" fill="#d4af37" transform="rotate(225 60 60)"/>
                <ellipse cx="60" cy="38" rx="9" ry="18" fill="#c8a415" transform="rotate(270 60 60)"/>
                <ellipse cx="60" cy="38" rx="9" ry="18" fill="#d4af37" transform="rotate(315 60 60)"/>
                <circle cx="60" cy="60" r="16" fill="#0a3d6b" stroke="#c8a415" stroke-width="2"/>
                <text x="60" y="57" text-anchor="middle" fill="#fff" font-size="7" font-weight="bold">NWP</text>
                <text x="60" y="67" text-anchor="middle" fill="#c8a415" font-size="5">වයඹ</text>
            </svg>
            <?php endif; ?>
        </div>

        <!-- text info -->
        <div class="side-emblem-info">
            <div class="side-emblem-title"><?= clean($_emblemTitle) ?></div>
            <div class="side-emblem-sub"><?= clean($_emblemSub) ?></div>
        </div>

        <!-- gold bottom stripe -->
        <div class="side-media-bottom"></div>

        <?php if (!empty($_emblemLink)): ?></a><?php endif; ?>
    </div>
    </div>
    <?php endif; ?>

    <!-- ② SPECIAL BANNER (same frame & image size as the emblem card) -->
    <?php if (!$_isHome && $_bannerShow && !empty($_bannerImg)): ?>
    <div class="col-6 col-lg-12">
    <div class="side-media-card h-100 mb-0">
        <!-- gold top stripe -->
        <div class="side-media-top"></div>
        <?php if (!empty($_bannerLink)): ?><a href="<?= clean($_bannerLink) ?>" target="_blank" class="side-media-link"><?php endif; ?>
        <div class="side-media">
            <img src="<?= clean($_asset($_bannerImg)) ?>"
                 alt="<?= clean($_bannerTitle) ?>"
                 class="side-media-img"
                 onerror="this.closest('.side-media-card').style.display='none'">
        </div>
        <?php if ($_bannerTitle !== ''): ?>
        <div class="side-emblem-info">
            <div class="side-emblem-title"><?= clean($_bannerTitle) ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($_bannerLink)): ?></a><?php endif; ?>
        <!-- gold bottom stripe -->
        <div class="side-media-bottom"></div>
    </div>
    </div>
    <?php endif; ?>

    <!-- ④ IAU UNIT -->
    <?php if (!$_isHome && $_iauShow): ?>
    <div class="col-6 col-lg-12">
    <div class="iau-unit h-100" style="
        background:linear-gradient(145deg,#8b1d2e 0%,#6b1423 55%,#4f0e1a 100%);
        border-radius:14px;
        overflow:hidden;
        box-shadow:0 8px 24px rgba(73,12,22,0.28);
    ">
        <a class="iau-ribbon" href="<?= clean($_iauCtaHref) ?>"
           title="<?= clean($_iauCtaText) ?> &ndash; <?= clean($_iauMail) ?>">
            <i class="fas fa-paper-plane"></i>
            <span><?= clean($_iauCtaText) ?></span>
        </a>
        <a href="<?= clean($_iauLink) ?>" target="<?= $_iauExternal ? '_blank' : '_self' ?>"<?= $_iauExternal ? ' rel="noopener"' : '' ?>
           style="display:flex;align-items:center;gap:12px;padding:13px 14px;text-decoration:none;color:white;">
            <div style="
                width:42px;height:42px;
                background:rgba(255,255,255,0.15);
                border-radius:9px;
                display:flex;align-items:center;justify-content:center;
                flex-shrink:0;overflow:hidden;
            ">
                <?php if (!empty($_iauLogo)): ?>
                <img src="<?= clean($_asset($_iauLogo)) ?>" alt="IAU"
                     style="width:100%;height:100%;object-fit:contain;padding:3px;"
                     onerror="this.style.display='none'">
                <?php else: ?>
                <i class="fas fa-shield-alt" style="font-size:1.3rem;color:#c8a415;"></i>
                <?php endif; ?>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    <?= clean($_iauTitle) ?>
                </div>
                <div style="font-size:11px;color:rgba(255,255,255,0.75);"><?= clean($_iauSubtitle) ?></div>
            </div>
            <i class="<?= $_iauExternal ? 'fas fa-external-link-alt' : 'fas fa-arrow-right' ?>" style="font-size:12px;opacity:0.7;flex-shrink:0;"></i>
        </a>
    </div>
    </div>
    <?php endif; ?>

    <!-- ⑤ QR CODE -->
    <?php if (!$_isHome && $_qrShow && !empty($_qrImg)): ?>
    <div class="col-6 col-lg-12">
    <div class="card-gov h-100" style="
        padding:12px;
        text-align:center;
    ">
        <div style="font-size:12px;font-weight:700;color:#490c16;margin-bottom:8px;">
            <i class="fas fa-qrcode me-1"></i><?= clean($_qrTitle) ?>
        </div>
        <img src="<?= clean($_asset($_qrImg)) ?>" alt="QR Code"
             style="width:100%;max-width:120px;height:auto;border-radius:6px;border:2px solid #f4f7fc;display:block;margin:0 auto 6px;"
             onerror="this.parentElement.style.display='none'">
        <div style="font-size:11px;color:#6c757d;"><?= clean($_qrScanText) ?></div>
    </div>
    </div>
    <?php endif; ?>

    <?php if (!$_isHome): ?>
    </div>
    <?php endif; ?>

    <!-- ⑥ DOWNLOADS -->
    <?php if ($_dlShow && !empty($_sDownloads)): ?>
    <div style="margin-bottom:12px;">
        <h5 class="section-title" style="font-size:0.95rem;"><?= clean(siteText('sidebar_downloads_title', 'Downloads')) ?></h5>
        <?php foreach ($_sDownloads as $dl): ?>
        <a href="<?= $_pfx ?>uploads/downloads/<?= clean($dl['file_path']) ?>"
           class="download-item" target="_blank">
            <div class="download-icon">
                <i class="fas fa-file-pdf"></i>
            </div>
            <div style="min-width:0;">
                <div style="font-size:12px;font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    <?= clean(truncateText(lang($dl, 'title'), 50)) ?>
                </div>
                <small class="text-muted"><?= formatDate($dl['created_at']) ?></small>
            </div>
        </a>
        <?php endforeach; ?>
        <a href="<?= $_pfx ?>pages/downloads.php"
           class="btn-primary-gov w-100 text-center mt-2"
           style="font-size:12px;padding:8px;">
            <?= clean(siteText('sidebar_all_downloads', 'All Downloads')) ?>
        </a>
    </div>
    <?php endif; ?>

</div><!-- /sidebar-sticky -->
</div><!-- /sidebar col -->
