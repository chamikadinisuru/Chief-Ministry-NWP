<?php
require_once 'includes/functions.php';
$settings   = getAllSettings();
$sliders    = getSliders();
$latestNews = getLatestNews(6);
$announcements = getLatestNews(4, 'announcement');
$gallery    = getGallery(8);
$downloads  = getDownloads(5);
$quickLinks = getQuickLinks();
$leadership = getLeadership();
?>
<?php include 'includes/header.php'; ?>

<!-- HERO SLIDER -->
<?php
if (IS_SI) {
    $_heroEyebrow = trim((string)($settings['site_subtitle_si'] ?? $settings['site_subtitle'] ?? 'වයඹ පළාත් සභාව'));
    $_heroTitle   = trim((string)($settings['site_title_si'] ?? $settings['site_title'] ?? 'වයඹ පළාත් ප්‍රධාන අමාත්‍යාංශය'));
    $_heroDesc    = trim((string)($settings['mission_text_si'] ?? $settings['mission_text'] ?? 'වයඹ පළාත තුළ යහපාලන සමාජයක් බිහි කිරීම සඳහා ප්‍රඥාව, සංස්කෘතික වටිනාකම් සහ යටිතල පහසුකම් වලින් පෝෂණය වූ ප්‍රතිපත්ති සම්පාදනය හා කළමනාකරණය.'));
} elseif (IS_TA) {
    $_heroEyebrow = trim((string)($settings['site_subtitle_ta'] ?? 'வடமேல் மாகாண சபை'));
    $_heroTitle   = trim((string)($settings['site_title_ta'] ?? 'பிரதம அமைச்சு - வடமேல் மாகாணம்'));
    $_heroDesc    = trim((string)($settings['mission_text_ta'] ?? 'வடமேல் மாகாண மக்களின் வாழ்க்கைத் தரத்தை மேம்படுத்துவதற்காக வினைத்திறனான, வெளிப்படையான மற்றும் மக்கள் நேய பொதுச் சேவைகளை வழங்குதல்.'));
} else {
    $_heroEyebrow = trim((string)($settings['site_subtitle'] ?? $settings['site_subtitle_si'] ?? 'North Western Provincial Council'));
    $_heroTitle   = trim((string)($settings['site_title'] ?? $settings['site_title_si'] ?? 'Chief Ministry - North Western Province'));
    $_heroDesc    = trim((string)($settings['mission_text'] ?? $settings['mission_text_si'] ?? 'Making and Managing policies nourishing with Wisdom, Cultural Values and Infrastructure Facilities, to generate good governance society within the N.W.P.'));
}
?>
<section class="hero-slider">
    <?php if (!empty($sliders)): ?>
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="4000" data-bs-pause="false">
        <div class="carousel-indicators">
            <?php foreach ($sliders as $i => $slide): ?>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>"
                    class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner">
            <?php foreach ($sliders as $i => $slide): ?>
            <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                <img src="<?= clean($slide['image']) ?>" class="d-block w-100" alt="<?= clean($slide['title']) ?>"
                     onerror="this.src='https://via.placeholder.com/1400x520/0a3d6b/ffffff?text=North+Western+Province'">
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="slider-placeholder"></div>
    <?php endif; ?>

    <div class="hero-overlay-bg"></div>
    <div class="hero-center-overlay">
        <div class="container text-center">
            <?php if ($_heroEyebrow !== ''): ?>
            <div class="hero-eyebrow"><?= clean($_heroEyebrow) ?></div>
            <?php endif; ?>
            <h1 class="hero-title"><?= clean($_heroTitle) ?></h1>
            <?php if ($_heroDesc !== ''): ?>
            <p class="hero-subtitle"><?= clean(trim(strip_tags($_heroDesc))) ?></p>
            <?php endif; ?>
            <div class="hero-actions">
                <a href="pages/about.php" class="hero-btn hero-btn-primary">
                    <i class="fas fa-landmark"></i>
                    <span><?= clean(siteText('nav_about', t('about'))) ?></span>
                </a>
                <a href="pages/downloads.php" class="hero-btn hero-btn-glass">
                    <i class="fas fa-download"></i>
                    <span><?= clean(siteText('nav_downloads', t('downloads'))) ?></span>
                </a>
                <a href="pages/contact.php" class="hero-btn hero-btn-glass">
                    <i class="fas fa-phone-alt"></i>
                    <span><?= clean(siteText('nav_contact', t('contact'))) ?></span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- NEWS TICKER -->
<div class="news-ticker">
    <div class="ticker-wave" aria-hidden="true">
        <svg viewBox="0 0 1440 24" preserveAspectRatio="none">
            <path d="M0,16 C240,2 480,22 720,12 C960,2 1200,20 1440,8 L1440,24 L0,24 Z" fill="rgba(73,12,22,0.55)"></path>
            <path d="M0,20 C320,6 640,24 960,14 C1200,6 1350,18 1440,12 L1440,24 L0,24 Z" fill="#1a0509"></path>
        </svg>
    </div>
    <div class="container">
        <div class="d-flex align-items-center gap-3">
            <span class="ticker-label"><i class="fas fa-bullhorn me-2"></i><?= clean(siteText('home_ticker_label', 'LATEST NEWS')) ?></span>
            <div class="ticker-wrapper">
                <span class="ticker-content">
                    <?php foreach ($latestNews as $idx => $n): ?>
                    <?php if ($idx > 0): ?><span class="ticker-sep">&bull;</span><?php endif; ?>
                    <i class="fas fa-newspaper text-warning me-1"></i> <span class="ticker-item-text"><?= clean(lang($n, 'title')) ?></span>
                    <?php endforeach; ?>
                    <?php if (empty($latestNews)): ?>
                    <?= clean(t('welcome_site')) ?>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- STATS BAR (compact glass cards right below Hero & News Ticker, above Leadership) -->
<?php
$_statDefaults = [
    'districts'  => ['value' => '2',       'label' => 'Districts',  'icon' => 'fas fa-city'],
    'population' => ['value' => '2477000', 'label' => 'Population', 'icon' => 'fas fa-users'],
    'area'       => ['value' => '7888',    'label' => 'Area (km²)', 'icon' => 'fas fa-map'],
    'ministries' => ['value' => '14',      'label' => 'Ministries', 'icon' => 'fas fa-building'],
];
$_homeStats = [];
foreach ($_statDefaults as $key => $def) {
    $raw     = trim((string)($settings['stat_' . $key] ?? ''));
    $raw     = $raw !== '' ? $raw : $def['value'];
    $digits  = preg_replace('/[^0-9]/', '', $raw);

    $labelEn = trim((string)($settings['stat_' . $key . '_label'] ?? ''));
    $labelSi = trim((string)($settings['stat_' . $key . '_label_si'] ?? ''));
    $labelTa = trim((string)($settings['stat_' . $key . '_label_ta'] ?? ''));
    if (IS_SI) {
        $label = $labelSi !== '' ? $labelSi : t($key);
    } elseif (IS_TA) {
        $label = $labelTa !== '' ? $labelTa : t($key);
    } else {
        $label = $labelEn !== '' ? $labelEn : $def['label'];
    }

    $_homeStats[] = [
        'icon'   => $def['icon'],
        'target' => $digits !== '' ? (int)$digits : 0,
        'text'   => $digits !== '' ? number_format((int)$digits) : $raw,
        'label'  => $label,
    ];
}
?>
<section class="stats-cards-band">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($_homeStats as $_st): ?>
            <div class="col-6 col-lg-3">
                <div class="stat-glass-card">
                    <div class="stat-glass-icon">
                        <i class="<?= clean($_st['icon']) ?>"></i>
                    </div>
                    <div class="stat-glass-body">
                        <span class="stat-glass-number counter-num" data-target="<?= (int)$_st['target'] ?>"><?= clean($_st['text']) ?></span>
                        <span class="stat-glass-label"><?= clean($_st['label']) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<div class="container">
    <div class="section-divider" aria-hidden="true"><span></span></div>
</div>

<!-- MAIN CONTENT -->
<div class="container my-4">

    <!-- HORIZONTAL PORTAL CARDS (above Leadership) -->
    <?php
    $_wShow = function (string $key) use ($settings): bool {
        return !isset($settings[$key]) || (string)$settings[$key] !== '0';
    };
    $_wAsset = function (string $path): string {
        $path = trim($path);
        if ($path === '') return '';
        if (preg_match('#^(https?:)?//#i', $path)) return $path;
        $rel = ltrim($path, '/');
        $abs = __DIR__ . '/' . $rel;
        $v   = is_file($abs) ? filemtime($abs) : 0;
        return $rel . ($v ? '?v=' . $v : '');
    };
    $_emblemImg     = trim($settings['province_emblem_image'] ?? '');
    $_emblemTitleSi = trim($settings['province_emblem_title'] ?? '') ?: 'වයඹ පළාත';
    $_emblemTitleEn = trim($settings['province_emblem_subtitle'] ?? '') ?: 'North Western Province';
    $_emblemTitle   = IS_SI ? $_emblemTitleSi : $_emblemTitleEn;
    $_emblemSub     = IS_SI ? $_emblemTitleEn : $_emblemTitleSi;
    $_emblemLink    = trim($settings['province_emblem_link'] ?? '');
    $_emblemShow    = $_wShow('province_emblem_show');

    $_bannerImg   = trim($settings['special_banner_image'] ?? '');
    $_bannerLink  = trim($settings['special_banner_link'] ?? '');
    $_bannerTitle = trim(langSetting($settings, 'special_banner_title')) ?: (IS_SI ? 'විශේෂ නිවේදනය' : 'Special Notice');
    $_bannerShow  = $_wShow('special_banner_show');

    $_iauLink     = trim($settings['iau_link'] ?? '') ?: 'pages/page-view.php?slug=iau';
    $_iauTitle    = trim(langSetting($settings, 'iau_title')) ?: t('iau_unit');
    $_iauLogo     = trim($settings['iau_logo'] ?? '');
    $_iauSubtitle = siteText('sidebar_iau_subtitle', 'Internal Audit Unit');
    $_iauCtaText  = siteText('sidebar_iau_cta', 'Submit Your Inquiry');
    $_iauMail     = trim($settings['sidebar_iau_email'] ?? '') ?: (trim($settings['email'] ?? '') ?: 'chiefminnwp@sltnet.lk');
    $_iauSubject  = trim(langSetting($settings, 'sidebar_iau_subject')) ?: (IS_SI ? 'විමසීම' : 'Inquiry');
    $_iauCtaHref  = 'mailto:' . $_iauMail . '?subject=' . rawurlencode($_iauSubject);
    $_iauExternal = (bool)preg_match('#^https?://#i', $_iauLink);
    $_iauShow     = $_wShow('sidebar_iau_show');

    $_qrImg      = trim($settings['qr_code_image'] ?? '');
    $_qrTitle    = trim(langSetting($settings, 'qr_code_title')) ?: t('scan_qr');
    $_qrScanText = siteText('sidebar_qr_scan_text', 'Scan to visit our website');
    $_qrShow     = $_wShow('sidebar_qr_show');
    ?>
    <div class="row g-2 g-md-3 mb-4 mb-md-5 align-items-stretch portal-cards-grid">
        <?php if ($_emblemShow): ?>
        <div class="col-6 col-lg-3">
            <div class="side-media-card h-100 mb-0">
                <div class="side-media-top"></div>
                <?php if (!empty($_emblemLink)): ?><a href="<?= clean($_emblemLink) ?>" target="_blank" class="side-media-link"><?php endif; ?>
                <div class="side-media">
                    <?php if (!empty($_emblemImg)): ?>
                    <img src="<?= clean($_wAsset($_emblemImg)) ?>" alt="<?= clean($_emblemTitle) ?>" class="side-media-img" onerror="this.style.display='none'">
                    <?php endif; ?>
                </div>
                <div class="side-emblem-info">
                    <div class="side-emblem-title"><?= clean($_emblemTitle) ?></div>
                    <div class="side-emblem-sub"><?= clean($_emblemSub) ?></div>
                </div>
                <div class="side-media-bottom"></div>
                <?php if (!empty($_emblemLink)): ?></a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($_bannerShow && !empty($_bannerImg)): ?>
        <div class="col-6 col-lg-3">
            <div class="side-media-card h-100 mb-0">
                <div class="side-media-top"></div>
                <?php if (!empty($_bannerLink)): ?><a href="<?= clean($_bannerLink) ?>" target="_blank" class="side-media-link"><?php endif; ?>
                <div class="side-media">
                    <img src="<?= clean($_wAsset($_bannerImg)) ?>" alt="<?= clean($_bannerTitle) ?>" class="side-media-img" onerror="this.closest('.col-md-6').style.display='none'">
                </div>
                <?php if ($_bannerTitle !== ''): ?>
                <div class="side-emblem-info">
                    <div class="side-emblem-title"><?= clean($_bannerTitle) ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($_bannerLink)): ?></a><?php endif; ?>
                <div class="side-media-bottom"></div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($_iauShow): ?>
        <div class="col-6 col-lg-3">
            <div class="iau-unit card-gov h-100 p-0 overflow-hidden d-flex flex-column justify-content-between" style="background:linear-gradient(145deg,#8b1d2e 0%,#6b1423 55%,#4f0e1a 100%) !important;color:#fff !important;">
                <a class="iau-ribbon" href="<?= clean($_iauCtaHref) ?>" title="<?= clean($_iauCtaText) ?> – <?= clean($_iauMail) ?>">
                    <i class="fas fa-paper-plane"></i>
                    <span><?= clean($_iauCtaText) ?></span>
                </a>
                <a href="<?= clean($_iauLink) ?>" target="<?= $_iauExternal ? '_blank' : '_self' ?>"<?= $_iauExternal ? ' rel="noopener"' : '' ?>
                   class="d-flex align-items-center gap-3 p-3 text-decoration-none text-white flex-grow-1">
                    <div style="width:52px;height:52px;background:rgba(255,255,255,0.14);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden;">
                        <?php if (!empty($_iauLogo)): ?>
                        <img src="<?= clean($_wAsset($_iauLogo)) ?>" alt="IAU" style="width:100%;height:100%;object-fit:contain;padding:4px;" onerror="this.style.display='none'">
                        <?php else: ?>
                        <i class="fas fa-shield-alt" style="font-size:1.5rem;color:#c8a415;"></i>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:0.95rem;"><?= clean($_iauTitle) ?></div>
                        <div style="font-size:0.78rem;color:rgba(255,255,255,0.78);"><?= clean($_iauSubtitle) ?></div>
                    </div>
                    <i class="<?= $_iauExternal ? 'fas fa-external-link-alt' : 'fas fa-arrow-right' ?>" style="font-size:13px;opacity:0.75;"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($_qrShow && !empty($_qrImg)): ?>
        <div class="col-6 col-lg-3">
            <div class="card-gov h-100 p-3 text-center d-flex flex-column justify-content-center align-items-center">
                <div style="font-size:0.85rem;font-weight:700;color:var(--primary);margin-bottom:8px;">
                    <i class="fas fa-qrcode me-1"></i><?= clean($_qrTitle) ?>
                </div>
                <img src="<?= clean($_wAsset($_qrImg)) ?>" alt="QR Code"
                     style="width:120px;height:120px;object-fit:contain;border-radius:8px;border:1px solid rgba(73,12,22,0.14);padding:3px;background:#fff;margin-bottom:6px;"
                     onerror="this.closest('.col-md-6').style.display='none'">
                <div style="font-size:0.76rem;color:var(--text-light);"><?= clean($_qrScanText) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-4">

        <!-- ===== FULL-WIDTH CENTERED CONTENT ===== -->
        <div class="col-12">

            <!-- LEADERSHIP SECTION -->
            <?php if (!empty($leadership)): ?>
            <section class="mb-5">
                <div class="section-header-center mb-4">
                    <div class="section-eyebrow"><?= IS_TA ? 'நிர்வாகத் தலைமைத்துவம்' : (IS_SI ? 'ප්‍රධාන නායකත්වය' : 'EXECUTIVE LEADERSHIP') ?></div>
                    <h2 class="section-title-clean"><?= clean(siteText('home_leadership_title', 'Leadership')) ?></h2>
                </div>
                <div class="row g-4 justify-content-center">
                    <?php foreach ($leadership as $idx => $leader): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="leadership-card <?= $idx === 0 ? 'leadership-card--featured' : '' ?> text-center h-100">
                            <div class="leadership-img-wrap">
                                <img src="<?= !empty($leader['image']) ? 'uploads/leadership/'.clean($leader['image']) : 'https://via.placeholder.com/200x200/490c16/ffffff?text=Leader' ?>"
                                     alt="<?= clean(lang($leader, 'name')) ?>"
                                     onerror="this.src='https://via.placeholder.com/200x200/490c16/ffffff?text=Leader'">
                            </div>
                            <div class="leadership-info">
                                <h6><?= clean(lang($leader, 'name')) ?></h6>
                                <?php $_desig = trim(clean(lang($leader, 'designation'))); ?>
                                <?php if ($_desig !== ''): ?>
                                <div class="leadership-badge"><?= $_desig ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- LATEST NEWS -->
            <section class="mb-5">
                <div class="section-header-center mb-4">
                    <div class="section-eyebrow"><?= IS_TA ? 'செய்திகள் மற்றும் புதுப்பிப்புகள்' : (IS_SI ? 'පුවත් හා යාවත්කාලීන' : 'NEWS &amp; UPDATES') ?></div>
                    <h2 class="section-title-clean"><?= clean(siteText('home_news_title', 'Latest News')) ?></h2>
                    <a href="pages/news.php" class="btn-primary-gov btn-sm section-view-all"><?= clean(siteText('label_view_all', 'View All')) ?> <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
                <?php if (!empty($latestNews)): ?>
                <div class="row g-4 justify-content-center">
                    <?php foreach (array_slice($latestNews, 0, 3) as $news):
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
                                    <a href="pages/news-detail.php?id=<?= $news['id'] ?>" class="news-pill-btn">
                                        <?= clean(siteText('label_read_more', 'Read More')) ?> <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                    <?php $chip = newsAttachment($news); if ($chip): $chipMeta = attachmentMeta($chip['ext']); ?>
                                    <a href="pages/news-detail.php?id=<?= $news['id'] ?>#attachment" class="attach-chip" title="<?= clean($chip['name']) ?>">
                                        <i class="<?= clean($chipMeta['icon']) ?>"></i>
                                        <span class="attach-chip-ext"><?= clean($chipMeta['label']) ?></span>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="alert alert-info"><?= clean(t('no_news')) ?></div>
                <?php endif; ?>
            </section>

        </div><!-- /col-12 -->

    </div><!-- /row -->
</div><!-- /container -->

<!-- FULL-WIDTH ANNOUNCEMENTS -->
<section class="py-4 mb-4">
    <div class="container">
        <div class="section-header-center mb-4">
            <div class="section-eyebrow"><?= IS_TA ? 'பொது அறிவிப்புகள்' : (IS_SI ? 'මහජන නිවේදන' : 'PUBLIC NOTICES') ?></div>
            <h2 class="section-title-clean"><?= clean(siteText('home_announcements_title', 'Announcements')) ?></h2>
            <a href="pages/announcements.php" class="btn-primary-gov btn-sm section-view-all"><?= clean(siteText('label_view_all', 'View All')) ?> <i class="fas fa-arrow-right ms-1"></i></a>
        </div>
        <?php if (!empty($announcements)): ?>
        <div class="row g-3">
            <?php foreach ($announcements as $ann): ?>
            <div class="col-md-4 col-sm-6">
                <div class="card card-gov announcement-glass-card h-100 p-3 d-flex flex-row align-items-start gap-2">
                    <div class="announcement-icon-box">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <h6 class="mb-1 fw-bold" style="font-size:0.86rem;color:var(--primary);line-height:1.4;">
                            <a href="pages/news-detail.php?id=<?= $ann['id'] ?>" class="text-decoration-none" style="color:inherit;">
                                <?= clean(lang($ann, 'title')) ?>
                            </a>
                        </h6>
                        <small class="text-muted d-inline-block" style="font-size:0.75rem;"><i class="fas fa-calendar me-1"></i><?= formatDate($ann['created_at']) ?></small>
                        <?php $chip = newsAttachment($ann); if ($chip): $chipMeta = attachmentMeta($chip['ext']); ?>
                        <div class="mt-1">
                            <a href="pages/news-detail.php?id=<?= $ann['id'] ?>#attachment" class="attach-chip" title="<?= clean($chip['name']) ?>">
                                <i class="<?= clean($chipMeta['icon']) ?>"></i>
                                <span class="attach-chip-label"><?= clean(t('attachment')) ?></span>
                                <span class="attach-chip-ext"><?= clean($chipMeta['label']) ?></span>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="alert alert-info"><?= clean(t('no_announcements')) ?></div>
        <?php endif; ?>
    </div>
</section>

<!-- FULL-WIDTH PHOTO GALLERY -->
<section class="full-gallery-band">
    <div class="container">
        <div class="section-header-center mb-4">
            <div class="section-eyebrow"><?= IS_TA ? 'ஊடகம் மற்றும் நிகழ்வுகள்' : (IS_SI ? 'මාධ්‍ය සහ උත්සව' : 'MEDIA &amp; EVENTS') ?></div>
            <h2 class="section-title-clean"><?= clean(siteText('home_gallery_title', 'Photo Gallery')) ?></h2>
            <a href="pages/gallery.php" class="btn-primary-gov btn-sm section-view-all"><?= clean(siteText('label_view_all', 'View All')) ?> <i class="fas fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    <?php
    $_gItems = [];
    if (!empty($gallery)) {
        foreach ($gallery as $gIdx => $img) {
            $_gItems[] = [
                'src'   => 'uploads/gallery/' . clean($img['image']),
                'title' => trim(clean(lang($img, 'title'))) ?: 'Gallery Photo ' . ($gIdx + 1),
            ];
        }
    } else {
        foreach (['490c16','141416','6e1524','2a060c','490c16','141416'] as $i => $col) {
            $_gItems[] = [
                'src'   => 'https://via.placeholder.com/400x260/' . $col . '/ffffff?text=Gallery+' . ($i + 1),
                'title' => 'Gallery ' . ($i + 1),
            ];
        }
    }
    while (count($_gItems) < 6) {
        $_gItems = array_merge($_gItems, $_gItems);
    }
    $_gRow1 = $_gItems;
    $_gRow2 = array_reverse($_gItems);
    ?>
    <div class="gallery-marquee-wrap">
        <div class="gallery-marquee-row">
            <div class="gallery-marquee-track gallery-marquee-left">
                <?php foreach (array_merge($_gRow1, $_gRow1) as $item): ?>
                <a href="pages/gallery.php" class="gallery-marquee-card">
                    <img src="<?= $item['src'] ?>" alt="<?= $item['title'] ?>"
                         onerror="this.src='https://via.placeholder.com/400x260/490c16/ffffff?text=Gallery'">
                    <div class="gallery-marquee-cap"><span><?= $item['title'] ?></span></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="gallery-marquee-row">
            <div class="gallery-marquee-track gallery-marquee-right">
                <?php foreach (array_merge($_gRow2, $_gRow2) as $item): ?>
                <a href="pages/gallery.php" class="gallery-marquee-card">
                    <img src="<?= $item['src'] ?>" alt="<?= $item['title'] ?>"
                         onerror="this.src='https://via.placeholder.com/400x260/490c16/ffffff?text=Gallery'">
                    <div class="gallery-marquee-cap"><span><?= $item['title'] ?></span></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php $_gRow3 = count($_gItems) > 2 ? array_merge(array_slice($_gItems, 2), array_slice($_gItems, 0, 2)) : $_gItems; ?>
        <div class="gallery-marquee-row d-md-none">
            <div class="gallery-marquee-track gallery-marquee-left">
                <?php foreach (array_merge($_gRow3, $_gRow3) as $item): ?>
                <a href="pages/gallery.php" class="gallery-marquee-card">
                    <img src="<?= $item['src'] ?>" alt="<?= $item['title'] ?>"
                         onerror="this.src='https://via.placeholder.com/400x260/490c16/ffffff?text=Gallery'">
                    <div class="gallery-marquee-cap"><span><?= $item['title'] ?></span></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<button id="backToTop" title="Back to Top"><i class="fas fa-chevron-up"></i></button>
<?php include 'includes/footer.php'; ?>
