/**
 * Bearsampp Stats Module
 * Fetches stats/dashboard.md from raw.githubusercontent.com and renders in Bootstrap 5 modal
 */

function getCacheKey(slug, branch) {
    return `bearsampp_stats_${slug}_${branch}`;
}

function readCache(key, ttlMinutes) {
    try {
        const raw = localStorage.getItem(key);
        if (!raw) return null;
        const item = JSON.parse(raw);
        if (!item || !item.ts || !item.md) return null;
        const ageMin = (Date.now() - item.ts) / 60000;
        if (ttlMinutes > 0 && ageMin > ttlMinutes) {
            localStorage.removeItem(key);
            return null;
        }
        return item.md;
    } catch (e) {
        return null;
    }
}

function writeCache(key, md) {
    try {
        localStorage.setItem(key, JSON.stringify({ ts: Date.now(), md }));
    } catch (e) {
        // Ignore quota errors
    }
}

function parseMarkdown(md) {
    if (window.marked && typeof window.marked.parse === 'function') {
        try {
            let html = window.marked.parse(md);
            if (window.DOMPurify && typeof window.DOMPurify.sanitize === 'function') {
                html = window.DOMPurify.sanitize(html, { USE_PROFILES: { html: true } });
            }
            return html;
        } catch (e) {
            console.error('Bearsampp Stats markdown parse error:', e);
        }
    }
    // Fallback: escape
    const div = document.createElement('div');
    div.textContent = md;
    return div.innerHTML;
}

function rewriteRelativeUrls(contentEl, rawUrl) {
    const urlAttributes = [
        ['img[src]', 'src'],
        ['source[src]', 'src'],
        ['a[href]', 'href']
    ];

    urlAttributes.forEach(function([selector, attribute]) {
        contentEl.querySelectorAll(selector).forEach(function(element) {
            const value = element.getAttribute(attribute);
            const trimmedValue = value ? value.trim() : '';

            if (!trimmedValue || trimmedValue.startsWith('#') || trimmedValue.startsWith('//') ||
                /^[a-z][a-z\d+.-]*:/i.test(trimmedValue)) {
                return;
            }

            element.setAttribute(attribute, new URL(trimmedValue, rawUrl).href);
        });
    });
}

async function fetchAndRender(container, moduleBase, slug, rawUrl, opts) {
    const loadingEl = container.querySelector('.bearsampp-stats-loading');
    const contentEl = container.querySelector('.bearsampp-stats-content');
    const errorEl = container.querySelector('.bearsampp-stats-error');
    const i18n = opts.i18n || {};

    if (loadingEl) loadingEl.classList.remove('d-none');
    if (contentEl) {
        contentEl.innerHTML = '';
        contentEl.classList.add('d-none');
    }
    if (errorEl) {
        errorEl.textContent = '';
        errorEl.classList.add('d-none');
    }

    try {
        const cacheKey = getCacheKey(moduleBase || slug.replace('module-', ''), opts.branch || 'main');
        let md = readCache(cacheKey, typeof opts.ttl === 'number' ? opts.ttl : 30);

        if (md === null) {
            const res = await fetch(rawUrl, { cache: 'default' });
            if (res.status === 404) {
                throw new Error('NOT_FOUND');
            }
            if (!res.ok) {
                throw new Error('HTTP_' + res.status);
            }
            md = await res.text();
            writeCache(cacheKey, md);
        }

        if (contentEl) {
            contentEl.innerHTML = parseMarkdown(md || '');
            rewriteRelativeUrls(contentEl, rawUrl);
            contentEl.querySelectorAll('a[href^="http"]').forEach(function(a) {
                if (!a.getAttribute('target')) a.setAttribute('target', '_blank');
                if (!a.getAttribute('rel')) a.setAttribute('rel', 'noopener noreferrer');
            });
            contentEl.classList.remove('d-none');
        }
    } catch (err) {
        let msg = i18n.errorFetch || 'Failed to load stats.';
        if (err && err.message === 'NOT_FOUND') {
            msg = i18n.noStats || 'Stats not available yet for this module.';
        }
        console.error('Bearsampp Stats fetch error:', err);
        if (errorEl) {
            errorEl.textContent = msg;
            errorEl.classList.remove('d-none');
        }
    } finally {
        if (loadingEl) loadingEl.classList.add('d-none');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const opts = (window.Joomla && Joomla.getOptions) ? Joomla.getOptions('mod_bearsampp_stats') : (window.mod_bearsampp_stats || {});
    const i18n = opts.i18n || {};

    document.querySelectorAll('.bearsampp-stats-inline').forEach(function(container) {
        const moduleBase = container.dataset.module;
        const slug = container.dataset.slug || ('module-' + moduleBase);
        fetchAndRender(container, moduleBase, slug, container.dataset.rawurl, opts);
    });

    document.querySelectorAll('.bearsampp-stats-card').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            const moduleBase = btn.dataset.module;
            const slug = btn.dataset.slug || ('module-' + moduleBase);
            const display = btn.dataset.display || moduleBase;
            const rawUrl = btn.dataset.rawurl;

            const modalEl = btn.closest('.mod-bearsampp-stats')?.nextElementSibling;
            if (!modalEl || !modalEl.classList.contains('bearsampp-stats-modal')) return;

            const modal = new bootstrap.Modal(modalEl);
            const titleEl = modalEl.querySelector('.modal-title');

            if (titleEl) titleEl.textContent = i18n.statsFor ? (i18n.statsFor + ' ' + display) : ('Stats: ' + display);
            modal.show();
            await fetchAndRender(modalEl, moduleBase, slug, rawUrl, opts);
        });
    });
});
