    </div><!-- /.admin-content -->
</div><!-- /.admin-main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar toggle for mobile
const sidebarToggle = document.getElementById('sidebarToggle');
const adminSidebar = document.getElementById('adminSidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');

if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function() {
        adminSidebar.classList.toggle('show');
        sidebarOverlay.classList.toggle('show');
    });
}
if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', function() {
        adminSidebar.classList.remove('show');
        sidebarOverlay.classList.remove('show');
    });
}

// Auto-dismiss alerts
setTimeout(function() {
    document.querySelectorAll('.alert-dismissible').forEach(function(el) {
        el.style.transition = 'opacity 0.5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    });
}, 3000);

// Admin UI Language Translator (when si or ta is selected)
const adminLang = <?= json_encode(defined('ADMIN_LANG') ? ADMIN_LANG : 'en') ?>;
if (adminLang === 'si' || adminLang === 'ta') {
    const hasNative = (t) => /[\u0D80-\u0DFF\u0B80-\u0BFF]/.test(t);
    const hasAscii  = (t) => /[A-Za-z]{2,}/.test(t);
    const els = document.querySelectorAll(
        '.admin-sidebar .nav-section, .admin-sidebar .sidebar-link, .admin-topbar .page-title, ' +
        '.dash-hero-title, .dash-hero-sub, .dash-hero-btn, .mini-metric-label, .mini-metric-sub, ' +
        '.admin-form-card h4, .admin-form-card h5, .admin-form-card h6, .admin-form-card p, ' +
        '.admin-form-card small, .admin-form-card label, .admin-form-card button, .admin-form-card a.btn, ' +
        '.admin-table h5, .admin-table h6, .admin-table th, .admin-table td .badge, ' +
        '.admin-table td a.btn, .admin-table td button.btn'
    );
    const translateAdmin = async (txt) => {
        const key = `adm_tr_${adminLang}_${txt}`;
        const cached = sessionStorage.getItem(key);
        if (cached) return cached;
        const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=${encodeURIComponent(adminLang)}&dt=t&q=${encodeURIComponent(txt)}`;
        const r = await fetch(url);
        if (!r.ok) return txt;
        const d = await r.json();
        const out = Array.isArray(d?.[0]) ? d[0].map(p => p[0] || '').join('') : txt;
        if (out) sessionStorage.setItem(key, out);
        return out || txt;
    };
    els.forEach(el => {
        el.childNodes.forEach(node => {
            if (node.nodeType === 3) {
                const raw = node.textContent.trim();
                if (raw && raw.length < 180 && !hasNative(raw) && hasAscii(raw)) {
                    translateAdmin(raw).then(tr => {
                        if (tr && tr !== raw) node.textContent = ' ' + tr + ' ';
                    }).catch(() => {});
                }
            }
        });
    });
}

// Universal Auto-Translate button for every admin section form card with multilingual fields
(function () {
    const trApi = async (text, sl, tl) => {
        if (!text.trim()) return '';
        const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=${sl}&tl=${tl}&dt=t&q=${encodeURIComponent(text)}`;
        const r = await fetch(url);
        if (!r.ok) throw new Error('Translation failed');
        const d = await r.json();
        return Array.isArray(d?.[0]) ? d[0].map(p => p[0] || '').join('') : text;
    };

    document.querySelectorAll('.admin-form-card').forEach((card, idx) => {
        if (card.querySelector('[id^="btnAutoTr"], [id^="btnAutoTranslate"], .js-tr-group-btn')) return;
        const inputs = Array.from(card.querySelectorAll('input[type="text"], textarea'));
        const hasMulti = inputs.some(el => /(_si|_ta|_en)$/i.test(el.name || '') || /^(si|ta|en)\[/i.test(el.name || ''));
        if (!hasMulti) return;

        const bar = document.createElement('div');
        bar.className = 'd-flex justify-content-end mb-3';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.id = 'btnAutoTranslateSec_' + idx;
        btn.className = 'btn btn-primary btn-sm px-3 py-2 fw-semibold';
        btn.style.borderRadius = '10px';
        btn.innerHTML = '<i class="fas fa-sparkles me-1"></i> Auto-Translate All Languages';
        bar.appendChild(btn);
        card.insertBefore(bar, card.firstChild);

        btn.addEventListener('click', async () => {
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Translating...';
            try {
                // Group inputs by base field name (e.g. title / title_si / title_ta or text_en / text_si / text_ta)
                const groups = {};
                inputs.forEach(el => {
                    const n = el.name || '';
                    if (!n) return;
                    let base = n, lang = 'en';
                    if (/_si$/i.test(n)) { base = n.replace(/_si$/i, ''); lang = 'si'; }
                    else if (/_ta$/i.test(n)) { base = n.replace(/_ta$/i, ''); lang = 'ta'; }
                    else if (/_en$/i.test(n)) { base = n.replace(/_en$/i, ''); lang = 'en'; }
                    else if (/^si\[(.+)\]$/i.test(n)) { base = n.replace(/^si\[(.+)\]$/i, '$1'); lang = 'si'; }
                    else if (/^ta\[(.+)\]$/i.test(n)) { base = n.replace(/^ta\[(.+)\]$/i, '$1'); lang = 'ta'; }
                    else if (/^en\[(.+)\]$/i.test(n)) { base = n.replace(/^en\[(.+)\]$/i, '$1'); lang = 'en'; }
                    groups[base] = groups[base] || {};
                    groups[base][lang] = el;
                });

                for (const base of Object.keys(groups)) {
                    const g = groups[base];
                    const langs = ['en', 'si', 'ta'].filter(k => g[k]);
                    if (langs.length < 2) continue;
                    const src = langs.find(k => (g[k].value || '').trim() !== '');
                    if (!src) continue;
                    const txt = g[src].value.trim();
                    await Promise.all(langs.filter(k => k !== src).map(async k => {
                        if ((g[k].value || '').trim() === '') {
                            g[k].value = await trApi(txt, src, k);
                        }
                    }));
                }
            } catch (e) {
                alert('Auto-translate requires an active internet connection.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        });
    });
})();

document.querySelectorAll('.js-autogrow').forEach(el => {
    const fit = () => {
        el.style.height = 'auto';
        el.style.height = el.scrollHeight + 'px';
    };
    fit();
    el.addEventListener('input', fit);
});
</script>
</body>
</html>
