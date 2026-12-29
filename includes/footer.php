<?php
$quickLinks = getQuickLinks();
$settings   = getAllSettings();
// Fix asset path - works from both root and /pages/
$_fpfx = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';

// Footer brand follows the active language, same as the header site name
$_footerPrimary = trim(IS_TA ? ($settings['site_title_ta'] ?? '') : (IS_SI ? ($settings['site_title_si'] ?? '') : ($settings['site_title'] ?? '')));
if ($_footerPrimary === '') {
    $_footerPrimary = trim($settings['site_title'] ?? $settings['site_title_si'] ?? '');
}
$_footerAddress   = langSetting($settings, 'address');
$_footerText      = langSetting($settings, 'footer_text');
?>
<!-- Footer -->
<footer class="main-footer modern-wave-footer mt-5">
    <div class="footer-wave-top" aria-hidden="true">
        <svg class="footer-wave-svg footer-wave-back" viewBox="0 0 2880 70" preserveAspectRatio="none">
            <path d="M0,38 C360,72 1080,4 1440,38 C1800,72 2520,4 2880,38 L2880,70 L0,70 Z" fill="rgba(142,30,49,0.45)"></path>
        </svg>
        <svg class="footer-wave-svg footer-wave-front" viewBox="0 0 2880 70" preserveAspectRatio="none">
            <path d="M0,42 C360,6 1080,74 1440,42 C1800,6 2520,74 2880,42 L2880,70 L0,70 Z" fill="#490c16"></path>
        </svg>
    </div>
    <div class="container">
        <div class="row">

            <!-- Brand & Contact -->
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="footer-brand mb-3">
                    <span class="footer-brand-emblems">
                        <img src="<?= $_fpfx ?>assets/images/sl_emblem.png" alt="Sri Lanka Emblem" width="30" height="30" class="footer-brand-emblem" style="width:30px;height:30px;object-fit:contain;">
                        <img src="<?= $_fpfx ?>assets/images/nwp_emblem.png" alt="North Western Province Emblem" width="30" height="30" class="footer-brand-emblem" style="width:30px;height:30px;object-fit:contain;">
                    </span>
                    <h5 class="mb-0" lang="<?= IS_TA ? 'ta' : (IS_SI ? 'si' : 'en') ?>"><?= clean($_footerPrimary ?: ($settings['site_title_si'] ?? 'වයඹ ප්‍රධාන අමාත්‍යාංශය')) ?></h5>
                </div>
                <p class="small text-white-50 mb-3"><i class="fas fa-map-marker-alt me-2 text-warning"></i><?= clean($_footerAddress ?: "Chief Minister's Office, Kurunegala") ?></p>
                <?php if (!empty($settings['phone'])): ?>
                <div class="mb-2">
                    <a href="tel:<?= clean(preg_replace('/\s+/', '', $settings['phone'])) ?>" class="footer-contact-pill">
                        <i class="fas fa-phone-alt"></i>
                        <span><?= clean($settings['phone']) ?></span>
                    </a>
                </div>
                <?php endif; ?>
                <?php if (!empty($settings['email'])): ?>
                <div class="mb-2">
                    <a href="mailto:<?= clean($settings['email']) ?>" class="footer-contact-pill">
                        <i class="fas fa-envelope"></i>
                        <span><?= clean($settings['email']) ?></span>
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Site Links -->
            <div class="col-lg-2 col-md-6 mb-4">
                <h6 class="footer-title"><?= clean(siteText('footer_quick_links_title', 'Quick Links')) ?></h6>
                <ul class="footer-links">
                    <li><a href="<?= $_fpfx ?>index.php"><i class="fas fa-chevron-right me-1"></i><?= clean(t('home')) ?></a></li>
                    <li><a href="<?= $_fpfx ?>pages/about.php"><i class="fas fa-chevron-right me-1"></i><?= clean(t('about')) ?></a></li>
                    <li><a href="<?= $_fpfx ?>pages/news.php"><i class="fas fa-chevron-right me-1"></i><?= clean(t('news')) ?></a></li>
                    <li><a href="<?= $_fpfx ?>pages/announcements.php"><i class="fas fa-chevron-right me-1"></i><?= clean(t('announcements')) ?></a></li>
                    <li><a href="<?= $_fpfx ?>pages/gallery.php"><i class="fas fa-chevron-right me-1"></i><?= clean(t('gallery')) ?></a></li>
                    <li><a href="<?= $_fpfx ?>pages/downloads.php"><i class="fas fa-chevron-right me-1"></i><?= clean(t('downloads')) ?></a></li>
                    <li><a href="<?= $_fpfx ?>pages/contact.php"><i class="fas fa-chevron-right me-1"></i><?= clean(t('contact')) ?></a></li>
                </ul>
            </div>

            <!-- Quick Links (2-column colorful card buttons) -->
            <div class="col-lg-5 col-md-6 mb-4">
                <h6 class="footer-title"><?= clean(siteText('footer_gov_links_title', 'Quick Links')) ?></h6>
                <div class="footer-ql-grid">
                    <?php
                    $_qlPalette = ['#d94e14', '#089e47', '#b58006', '#2563eb', '#0d8a72', '#7c2ae8', '#b91c1c'];
                    foreach ($quickLinks as $qi => $link):
                        $_qlBg = trim((string)($link['btn_color'] ?? ''));
                        if ($_qlBg === '' || $_qlBg === '#1a6bb5') {
                            $_qlBg = $_qlPalette[$qi % count($_qlPalette)];
                        }
                    ?>
                    <a href="<?= clean($link['url']) ?>" target="_blank" rel="noopener"
                       class="footer-ql-card"
                       style="background:<?= clean($_qlBg) ?>;">
                        <span><?= clean(lang($link, 'title')) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Social -->
            <div class="col-lg-2 col-md-6 mb-4">
                <h6 class="footer-title"><?= clean(siteText('footer_follow_us_title', 'Follow Us')) ?></h6>
                <div class="social-links mb-3">
                    <a href="<?= clean($settings['facebook'] ?? '#') ?>" class="social-btn facebook" target="_blank" rel="noopener" aria-label="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="<?= clean($settings['twitter'] ?? '#') ?>" class="social-btn twitter" target="_blank" rel="noopener" aria-label="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="<?= clean($settings['youtube'] ?? '#') ?>" class="social-btn youtube" target="_blank" rel="noopener" aria-label="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
                <?php if (!empty($settings['qr_code_image'])): ?>
                <?php
                    $_qrPath = trim($settings['qr_code_image']);
                    $_qrV    = '';
                    if (!preg_match('#^(https?:)?//#i', $_qrPath)) {
                        $_qrAbs = __DIR__ . '/../' . ltrim($_qrPath, '/');
                        if (is_file($_qrAbs)) { $_qrV = '?v=' . filemtime($_qrAbs); }
                    }
                ?>
                <div class="text-center mt-2">
                    <img src="<?= $_fpfx . clean($_qrPath) . $_qrV ?>"
                         alt="QR Code" style="width:70px;height:70px;border-radius:6px;background:white;padding:3px;"
                         onerror="this.style.display='none'">
                    <p class="small text-white-50 mt-1" style="font-size:10px;"><?= clean(siteText('footer_scan_text', 'Scan to visit')) ?></p>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom position-relative">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-12 text-center">
                    <p class="mb-0 small"><?= clean($_footerText ?: '© 2024 North Western Provincial Council. All Rights Reserved.') ?></p>
                </div>
            </div>
        </div>
        <a href="<?= $_fpfx ?>admin/login.php"
           class="footer-admin-hidden d-none d-lg-inline-flex"
           title="Admin Login"
           aria-label="Admin Login">
            <i class="fas fa-lock" aria-hidden="true"></i>
            <span>Admin Login</span>
        </a>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $_fpfx ?>assets/js/main.js?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?: time() ?>"></script>
<script>
(function () {
    const siteLang = <?= json_encode(defined('LANG') ? LANG : 'en') ?>;
    if (siteLang !== 'en' && siteLang !== 'ta') return;
    const hasSi = (t) => /[\u0D80-\u0DFF]/.test(t);
    const hasTa = (t) => /[\u0B80-\u0BFF]/.test(t);
    const els = document.querySelectorAll('.news-card-heading, .news-card-excerpt, .ticker-item-text, .ticker-item a, .announcement-glass-card h6 a');
    els.forEach(async (el) => {
        const raw = (el.textContent || '').trim();
        if (!raw) return;
        const needs = (siteLang === 'en' && (hasSi(raw) || hasTa(raw))) || (siteLang === 'ta' && !hasTa(raw));
        if (!needs) return;
        const sl = hasSi(raw) ? 'si' : (hasTa(raw) ? 'ta' : 'en');
        const key = `pub_tr_${siteLang}_${raw}`;
        const cached = sessionStorage.getItem(key);
        if (cached) { el.textContent = cached; return; }
        try {
            const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${siteLang}&dt=t&q=${encodeURIComponent(raw)}`;
            const r = await fetch(url);
            if (!r.ok) return;
            const d = await r.json();
            const out = Array.isArray(d?.[0]) ? d[0].map(p => p[0] || '').join('') : '';
            if (out) {
                sessionStorage.setItem(key, out);
                el.textContent = out;
            }
        } catch (e) {}
    });
})();
</script>
</body>
</html>
