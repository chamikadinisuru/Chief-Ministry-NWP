// NWP Chief Ministry - Main JavaScript

document.addEventListener('DOMContentLoaded', function () {

    // ---- Back to Top Button ----
    const backToTop = document.getElementById('backToTop');
    if (backToTop) {
        window.addEventListener('scroll', function () {
            if (window.scrollY > 300) {
                backToTop.style.display = 'block';
            } else {
                backToTop.style.display = 'none';
            }
        });
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // ---- Active Nav Link (handled server-side in header.php) ----

    // ---- Smooth Scroll for anchor links ----
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // ---- Auto close mobile nav on link click ----
    const navbarCollapse = document.getElementById('mainNav');
    if (navbarCollapse) {
        document.querySelectorAll('.main-nav .nav-link:not(.dropdown-toggle)').forEach(link => {
            link.addEventListener('click', function () {
                if (navbarCollapse.classList.contains('show')) {
                    const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
                    if (bsCollapse) bsCollapse.hide();
                }
            });
        });
    }

    // ---- Image error fallback ----
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('error', function () {
            if (!this.dataset.fallback) {
                this.dataset.fallback = '1';
                const w = this.width || 400;
                const h = this.height || 300;
                this.src = `https://via.placeholder.com/${w}x${h}/0a3d6b/ffffff?text=NWP`;
            }
        });
    });

    // ---- Interactive Accordion Gallery ----
    const galleryAccordion = document.getElementById('homeGalleryAccordion');
    if (galleryAccordion) {
        const spines = galleryAccordion.querySelectorAll('.gallery-spine');
        const activateSpine = (target) => {
            spines.forEach(s => s.classList.remove('active'));
            target.classList.add('active');
        };
        spines.forEach(spine => {
            spine.addEventListener('mouseenter', () => activateSpine(spine));
            spine.addEventListener('click', () => activateSpine(spine));
            spine.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    activateSpine(spine);
                }
            });
        });
    }

    // ---- Counter Animation for stats ----
    const counters = document.querySelectorAll('.counter-num');
    if (counters.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    const target = parseInt(el.getAttribute('data-target'));
                    const duration = 2000;
                    const step = target / (duration / 16);
                    let current = 0;
                    const timer = setInterval(() => {
                        current += step;
                        if (current >= target) {
                            el.textContent = target.toLocaleString();
                            clearInterval(timer);
                        } else {
                            el.textContent = Math.floor(current).toLocaleString();
                        }
                    }, 16);
                    observer.unobserve(el);
                }
            });
        }, { threshold: 0.5 });

        counters.forEach(c => observer.observe(c));
    }

    // ---- Auto-Translate English-only DB Content when Sinhala/Tamil is active ----
    const pageLang = (document.documentElement.getAttribute('lang') || '').toLowerCase();
    if (pageLang === 'si' || pageLang === 'ta') {
        const hasNativeScript = (txt) => /[\u0D80-\u0DFF\u0B80-\u0BFF]/.test(txt);
        const hasLetters = (txt) => /[A-Za-z]{2,}/.test(txt);
        const selectors = [
            '.page-content-si', '.page-content-si p', '.page-content-si li', '.page-content-si h1, .page-content-si h2, .page-content-si h3, .page-content-si h4',
            '.page-content-en', '.page-content-en p', '.page-content-en li', '.page-content-en h1, .page-content-en h2, .page-content-en h3, .page-content-en h4',
            '.page-banner h2', '.card-gov h3', '.news-card .card-title', '.news-card-heading', '.news-card-excerpt',
            '.announcement-glass-card h6 a', '.leadership-info h6', '.leadership-badge',
            '.ql-text', '.download-item > div > div:first-child', '.ticker-content',
            '.side-emblem-title', '.side-emblem-sub', '.gallery-marquee-cap span'
        ];
        const targets = document.querySelectorAll(selectors.join(','));
        const translateText = async (text) => {
            const cacheKey = `tr_${pageLang}_${text}`;
            const cached = sessionStorage.getItem(cacheKey);
            if (cached) return cached;
            const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=${encodeURIComponent(pageLang)}&dt=t&q=${encodeURIComponent(text)}`;
            const res = await fetch(url);
            if (!res.ok) return text;
            const data = await res.json();
            const translated = Array.isArray(data?.[0]) ? data[0].map(p => p[0] || '').join('') : text;
            if (translated) sessionStorage.setItem(cacheKey, translated);
            return translated || text;
        };

        targets.forEach(el => {
            if (el.children.length > 0 && !el.matches('.ticker-content')) return;
            const raw = (el.textContent || '').trim();
            if (!raw || raw.length > 1500 || hasNativeScript(raw) || !hasLetters(raw)) return;
            translateText(raw).then(tr => {
                if (tr && tr !== raw) {
                    el.textContent = tr;
                }
            }).catch(() => {});
        });
    }

    // ---- Smooth Content Scroll-Reveal Animations (Web & Mobile) ----
    const revealSelectors = [
        '.card-gov',
        '.news-card',
        '.stat-glass-card',
        '.announcement-glass-card',
        '.vm-card',
        '.leadership-card',
        '.official-card',
        '.download-item',
        '.side-media-card',
        '.gallery-card',
        '.section-title',
        '.section-title-clean',
        '.page-iau blockquote',
        '.page-iau ul > li'
    ];
    const revealEls = Array.from(document.querySelectorAll(revealSelectors.join(',')))
        .filter(el => !el.closest('.modal') && !el.closest('.carousel-item:not(.active)'));

    if (revealEls.length > 0) {
        if ('IntersectionObserver' in window) {
            revealEls.forEach((el, idx) => {
                el.classList.add('reveal-anim');
                el.style.transitionDelay = ((idx % 5) * 55) + 'ms';
            });

            const revealObs = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        revealObs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.05, rootMargin: '0px 0px -15px 0px' });

            revealEls.forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight * 0.95) {
                    requestAnimationFrame(() => el.classList.add('is-visible'));
                } else {
                    revealObs.observe(el);
                }
            });

            // Safety fallback so no element ever remains hidden
            setTimeout(() => {
                revealEls.forEach(el => el.classList.add('is-visible'));
            }, 2500);
        }
    }
});
