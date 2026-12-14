/**
 * Multi-Tab Workspace (Keep-Alive) — Shell luar.
 *
 * Setiap tab memuat halaman di dalam `<iframe>` same-origin dengan layout
 * embed (tanpa sidebar/header). Karena iframe hanya disembunyikan saat pindah
 * tab, input form, modal, dan posisi scroll tidak hilang.
 *
 * Nama tab SELALU diambil dari label menu sidebar (bukan nama route), supaya
 * tidak pernah muncul nama teknis seperti "Requests.index".
 */

const STORAGE_KEY_PREFIX = 'workspace-tabs:v1:';

/**
 * Penanda build modul tab. Naikkan saat ada perbaikan yang wajib memaksa
 * browser mengambil aset baru: file di public/build di-cache immutable
 * satu tahun, jadi nama file harus berubah agar perbaikan ikut terpakai.
 */
const WORKSPACE_TABS_BUILD = '2026-12-09-tab-back-reset-fix';

/** Identitas tiap divisi: kode badge, nama tampilan, ikon, dan warna badge. */
const DEPT_META = {
    management: { code: 'MGMT', name: 'Management', icon: 'briefcase', color: 'slate' },
    teknisi: { code: 'ENG', name: 'Engineer', icon: 'tools', color: 'indigo' },
    marketing: { code: 'MKT', name: 'Marketing', icon: 'megaphone', color: 'rose' },
    sales: { code: 'SALES', name: 'Sales', icon: 'calendar', color: 'amber' },
    estimator: { code: 'EST', name: 'Estimator', icon: 'tools', color: 'violet' },
    'inside-sales': { code: 'ISD', name: 'Inside Sales', icon: 'handshake', color: 'emerald' },
    admin: { code: 'ADM', name: 'Admin', icon: 'receipt', color: 'sky' },
    'admin-panel': { code: 'PANEL', name: 'Admin Panel', icon: 'settings', color: 'teal' },
    customer: { code: 'CUST', name: 'Customer', icon: 'users', color: 'cyan' },
    documents: { code: 'DOC', name: 'Documents', icon: 'folder', color: 'teal' },
    monitoring: { code: 'MON', name: 'Monitoring', icon: 'activity', color: 'emerald' },
    'ai-assistant': { code: 'AI', name: 'AI Assistant', icon: 'message', color: 'fuchsia' },
    trash: { code: 'SYS', name: 'Trash', icon: 'trash', color: 'slate' },
    'knowledge-base': { code: 'KB', name: 'Knowledge Base', icon: 'book', color: 'slate' },
    'product-knowledge': { code: 'KB', name: 'Product KB', icon: 'cube', color: 'slate' },
    system: { code: 'SYS', name: 'System', icon: 'settings', color: 'slate' },
};

/** Kelas Tailwind lengkap agar ikut ter-compile (content mencakup resources/js). */
const DEPT_CLASSES = {
    indigo: 'bg-indigo-500/15 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300',
    violet: 'bg-violet-500/15 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300',
    rose: 'bg-rose-500/15 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
    amber: 'bg-amber-500/15 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
    sky: 'bg-sky-500/15 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
    teal: 'bg-teal-500/15 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300',
    cyan: 'bg-cyan-500/15 text-cyan-700 dark:bg-cyan-500/20 dark:text-cyan-300',
    emerald: 'bg-emerald-500/15 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
    fuchsia: 'bg-fuchsia-500/15 text-fuchsia-700 dark:bg-fuchsia-500/20 dark:text-fuchsia-300',
    slate: 'bg-slate-500/15 text-slate-600 dark:bg-slate-500/20 dark:text-slate-300',
};

/** Titik warna tab workspace, satu warna per divisi. */
const DOT_CLASSES = {
    indigo: 'bg-indigo-500',
    violet: 'bg-violet-500',
    rose: 'bg-rose-500',
    amber: 'bg-amber-500',
    sky: 'bg-sky-500',
    teal: 'bg-teal-500',
    cyan: 'bg-cyan-500',
    emerald: 'bg-emerald-500',
    fuchsia: 'bg-fuchsia-500',
    slate: 'bg-slate-400 dark:bg-slate-500',
};

/** Ikon kelompok menu (sama dengan ikon sidebar) untuk ditampilkan di tab. */
const ICONS = {
    grid: `<rect x="3" y="3" width="7" height="7" rx="1.5" /><rect x="14" y="3" width="7" height="7" rx="1.5" /><rect x="3" y="14" width="7" height="7" rx="1.5" /><rect x="14" y="14" width="7" height="7" rx="1.5" />`,
    users: `<circle cx="9" cy="8" r="3.25" /><path d="M3.25 20c0-3.6 2.6-6.25 5.75-6.25S14.75 16.4 14.75 20" /><circle cx="17" cy="9" r="2.4" /><path d="M15.6 13.3c2.3.35 4.15 2.5 4.15 6.2" />`,
    inbox: `<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z" />`,
    'file-text': `<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M10 9H8" /><path d="M16 13H8" /><path d="M16 17H8" />`,
    'file-plus': `<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H4.5A2.25 2.25 0 0 0 2.25 4.5v15A2.25 2.25 0 0 0 4.5 21.75h15a2.25 2.25 0 0 0 2.25-2.25v-3.75m-12-3h6m-3-3v6" />`,
    'clipboard-check': `<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9 2 2 4-4" />`,
    'bar-chart': `<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />`,
    'folder-check': `<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" /><path d="m9 13 2 2 4-4" />`,
    archive: `<rect width="20" height="5" x="2" y="3" rx="1" /><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8" /><path d="M10 12h4" />`,
    folder: `<path d="M3 7.5a2 2 0 012-2h3.6l1.6 1.8h7.2a2 2 0 012 2V17a2 2 0 01-2 2H5a2 2 0 01-2-2V7.5z" />`,
    calendar: `<rect x="3.5" y="5" width="17" height="15.5" rx="2" /><path d="M3.5 10h17" /><path d="M8 3v4" /><path d="M16 3v4" />`,
    activity: `<polyline points="3,12.5 7.5,12.5 9.5,6.5 14,18.5 16.2,12.5 21,12.5" />`,
    book: `<path d="M12 6.2C12 4.98 10.98 4 9.75 4H4.5v14h5.25c1.23 0 2.25.98 2.25 2.2" /><path d="M12 6.2C12 4.98 13.02 4 14.25 4h5.25v14h-5.25c-1.23 0-2.25.98-2.25 2.2" />`,
    tools: `<path d="M14.5 6.2a3.6 3.6 0 00-4.9 4.9L4 16.7l3.3 3.3 5.6-5.6a3.6 3.6 0 004.9-4.9l-2.35 2.35-1.8-1.8 2.35-2.35z" />`,
    trash: `<path d="M5 7h14" /><path d="M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2" /><path d="M6.5 7l.8 12a2 2 0 002 1.9h5.4a2 2 0 002-1.9l.8-12" /><path d="M10 11v6" /><path d="M14 11v6" />`,
    settings: `<path d="M12.5 3h-1a1.5 1.5 0 00-1.5 1.5v.5a1.5 1.5 0 01-2.2 1.3l-.4-.2a1.5 1.5 0 00-2.1.6l-.5.9a1.5 1.5 0 00.6 2.1l.4.2a1.5 1.5 0 010 2.6l-.4.2a1.5 1.5 0 00-.6 2.1l.5.9a1.5 1.5 0 002.1.6l.4-.2a1.5 1.5 0 012.2 1.3v.5a1.5 1.5 0 001.5 1.5h1a1.5 1.5 0 001.5-1.5v-.5a1.5 1.5 0 012.2-1.3l.4.2a1.5 1.5 0 002.1-.6l.5-.9a1.5 1.5 0 00-.6-2.1l-.4-.2a1.5 1.5 0 010-2.6l.4-.2a1.5 1.5 0 00.6-2.1l-.5-.9a1.5 1.5 0 00-2.1-.6l-.4.2a1.5 1.5 0 01-2.2-1.3v-.5A1.5 1.5 0 0012.5 3z" /><circle cx="12" cy="12" r="2.5" />`,
    briefcase: `<rect x="3" y="7.5" width="18" height="12" rx="2" /><path d="M9 7.5V6a2 2 0 012-2h2a2 2 0 012 2v1.5" /><path d="M3 12.5h18" />`,
    user: `<circle cx="12" cy="8" r="3.5" /><path d="M5 20c.8-3.2 3.5-5 7-5s6.2 1.8 7 5" />`,
    message: `<path d="M21 12a8.5 8.5 0 01-8.5 8.5H5.5l-2 2V12a8.5 8.5 0 018.5-8.5A8.5 8.5 0 0121 12z" /><path d="M8.5 10.5h7" /><path d="M8.5 13.5h4" />`,
    receipt: `<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" /><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8" /><path d="M12 17.5v-11" />`,
    megaphone: `<path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" />`,
    cube: `<path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />`,
    handshake: `<path d="m11 17 2 2a1 1 0 1 0 3-3" /><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4" /><path d="m21 3 1 11h-2" /><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3" /><path d="M3 4h8" />`,
};

function iconMarkup(name) {
    const body = ICONS[name] || ICONS.grid;
    return `<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-3.5 w-3.5" aria-hidden="true">${body}</svg>`;
}

function normalizePath(rawUrl) {
    try {
        const u = new URL(rawUrl, window.location.origin);
        return u.pathname.replace(/\/+$/, '') || '/';
    } catch (e) {
        return '/';
    }
}

function cleanUrl(rawUrl) {
    try {
        const origin = (typeof window !== 'undefined' && window.location?.origin) || 'http://localhost';
        const u = new URL(rawUrl, origin);
        u.searchParams.delete('embed');
        return u.pathname + (u.search || '') + (u.hash || '');
    } catch (e) {
        return rawUrl || '/dashboard';
    }
}

/** Dua URL menunjuk halaman workspace yang sama (parameter embed diabaikan). */
export function sameWorkspaceUrl(a, b) {
    if (!a || !b) return false;
    return cleanUrl(a) === cleanUrl(b);
}

function embedUrl(rawUrl) {
    try {
        const u = new URL(rawUrl, window.location.origin);
        u.searchParams.set('embed', '1');
        return u.pathname + '?' + u.searchParams.toString() + (u.hash || '');
    } catch (e) {
        return rawUrl;
    }
}

export function tabIdFromPath(path) {
    const p = (path || '/').replace(/\/+$/, '') || '/';
    if (p === '/' || p === '/dashboard') return 'dashboard';
    const seg = p.split('/').filter(Boolean);
    if (seg.length === 0) return 'dashboard';

    // Inside Sales punya beberapa sub-menu dengan dua segmen awal yang sama
    // (quotations, projects). Pakai tiga segmen supaya List/Create/Recap dan
    // Documents/Archives masing-masing punya tab sendiri. Halaman detail tetap
    // ikut tab menunya karena resolveMenuForUrl mengembalikan path menu.
    if (seg[0] === 'inside-sales') {
        return seg.slice(0, 3).join('/');
    }

    return seg.slice(0, 2).join('/');
}

/** Buang sisa nama teknis dari judul lama yang tersimpan di sessionStorage. */
function cleanStoredTitle(title) {
    let value = String(title || '').trim();
    if (value.includes(' • ')) value = value.split(' • ').pop();
    if (value.includes('/')) value = value.split('/').pop();
    return value.replace(/\.index$/i, '').trim() || 'Page';
}

/** Halaman auth yang tidak boleh tampil di dalam panel tab workspace. */
const AUTH_PATHS = [
    '/login',
    '/register',
    '/forgot-password',
    '/reset-password',
    '/verify-email',
    '/confirm-password',
    '/pending-approval',
];

export function isAuthPath(path) {
    const p = (path || '/').replace(/\/+$/, '') || '/';
    return AUTH_PATHS.some((base) => p === base || p.startsWith(base + '/'));
}

/**
 * Beri tahu shell bahwa tab aktif berganti. Header memakainya untuk menutup
 * menu akun yang sedang terbuka: klik menu sidebar dihentikan oleh interceptor
 * workspace (capture) sebelum sempat memicu click-away Alpine, dan klik di
 * area isi halaman terjadi di dalam iframe sehingga tak terlihat shell.
 */
export function broadcastTabChanged(tab) {
    try {
        window.dispatchEvent(
            new CustomEvent('workspace-tab-changed', {
                detail: { id: tab?.id || null, path: tab?.path || null },
            }),
        );
    } catch (e) {}
}

function labelFromLink(link) {
    if (!link) return '';
    const spans = [...link.querySelectorAll('span:not([aria-hidden])')].filter(
        (span) => span.textContent.trim() !== '',
    );
    const el = spans[0] || link;
    return (el.textContent || '').replace(/\s+/g, ' ').trim();
}

/** Tebak divisi dari path untuk halaman yang tidak ada di sidebar. */
function inferDeptKey(path) {
    const rules = [
        ['/admin-panel', 'admin-panel'],
        ['/admin', 'admin'],
        ['/teknisi', 'teknisi'],
        ['/technician', 'teknisi'],
        ['/projects', 'teknisi'],
        ['/project-documents', 'documents'],
        ['/sales', 'sales'],
        ['/leads', 'sales'],
        ['/lead-tasks', 'sales'],
        ['/marketing', 'marketing'],
        ['/partners', 'marketing'],
        ['/whatsapp-center', 'marketing'],
        ['/estimator', 'estimator'],
        ['/products', 'estimator'],
        ['/manage-sales', 'management'],
        ['/manage-', 'management'],
        ['/customers', 'customer'],
        ['/customer-contacts', 'customer'],
        ['/documents', 'documents'],
        ['/monitoring', 'monitoring'],
        ['/ai-assistant', 'ai-assistant'],
        ['/trash', 'trash'],
        ['/knowledge-base', 'knowledge-base'],
        ['/product-knowledge', 'product-knowledge'],
        ['/dashboard', 'dashboard'],
    ];
    for (const [prefix, key] of rules) {
        if (path === prefix || path.startsWith(prefix + '/')) return key;
    }
    return null;
}

export function registerWorkspaceStore(Alpine) {
    if (!Alpine || Alpine.store('workspace')) return;

    window.__workspaceTabsBuild = WORKSPACE_TABS_BUILD;

    const cfg = window.__workspaceConfig || {};
    const userKey = STORAGE_KEY_PREFIX + String(cfg.userId || 'guest');
    const appName = cfg.appName || 'Tridaya App';

    Alpine.store('workspace', {
        enabled: Boolean(cfg.enabled),
        tabs: [],
        activeId: 'dashboard',
        maxDesktop: Number(cfg.maxDesktop || 8),
        maxMobile: Number(cfg.maxMobile || 6),
        i18n: cfg.i18n || {},
        initialized: false,
        hintTimer: null,
        desktop: window.innerWidth >= 1024,
        previousActiveId: null,
        splitMode: false,
        leftTabId: null,
        rightTabId: null,
        activePane: 'left',
        splitRatio: 50,
        resizingSplit: false,
        sidebarAutoCollapsed: false,
        draggingTabId: null,
        dragOverTabId: null,
        dragSide: null,
        dragLeftHover: false,
        dragRightHover: false,
        suppressClick: false,

        maxTabs() {
            return window.innerWidth < 1024 ? this.maxMobile : this.maxDesktop;
        },

        iconSvg(name) {
            return iconMarkup(name);
        },

        deptClass(code) {
            if (!code) return DEPT_CLASSES.slate;
            const meta = Object.values(DEPT_META).find((entry) => entry.code === code);
            return DEPT_CLASSES[meta?.color || 'slate'];
        },

        /** Badge kode divisi. Inside Sales memakai emerald dengan border. */
        deptBadge(code) {
            if (code === 'ISD') {
                return 'bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-300 dark:border-emerald-500/30';
            }
            return this.deptClass(code);
        },

        /** Warna titik tab. Sub-menu boleh menimpa lewat data-workspace-dot. */
        tabDot(tab) {
            if (tab?.dot) return tab.dot;
            if (!tab?.dept) return 'bg-accent-500';
            const meta = Object.values(DEPT_META).find((entry) => entry.code === tab.dept);
            return DOT_CLASSES[meta?.color || 'slate'];
        },

        fullTitle(tab) {
            if (!tab) return appName;
            return tab.dept ? `${tab.dept} • ${tab.title}` : tab.title;
        },

        metaFromInitial(initial) {
            const rawLabel = initial.tabLabel || initial.sectionLabel || cleanStoredTitle(initial.tabTitle);
            let title = rawLabel || 'Page';
            if (initial.deptCode && initial.deptCode !== 'DASH' && String(title).toLowerCase() === 'dashboard') {
                title = `Dashboard ${initial.deptName || ''}`.trim();
            }
            return {
                title,
                dept: initial.deptCode || null,
                deptName: initial.deptName || null,
                icon: initial.sectionIcon || 'grid',
                dot: null,
            };
        },

        resolveMetaForPath(rawPath) {
            const path = normalizePath(rawPath);
            const links = [...document.querySelectorAll('#sidebar a[href]')];
            let best = null;
            let bestLen = -1;

            links.forEach((link) => {
                const linkPath = normalizePath(link.href);
                if (path !== linkPath && !path.startsWith(linkPath + '/')) return;
                if (linkPath.length > bestLen) {
                    best = link;
                    bestLen = linkPath.length;
                }
            });

            if (!best) return null;

            // Header grup dan sub-item pertama punya URL yang sama; pakai label
            // sub-item supaya tab menampilkan nama menu, bukan nama divisi.
            let labelLink = best;
            if (best.closest('.sb-head')) {
                const sub = links.find(
                    (link) =>
                        link.closest('.sb-sub-item') &&
                        normalizePath(link.href) === normalizePath(best.href),
                );
                if (sub) labelLink = sub;
            }

            const label = labelFromLink(labelLink) || labelFromLink(best);
            const groupKey =
                best.closest('[data-sb-group]')?.getAttribute('data-sb-group') || inferDeptKey(path);
            const dept = DEPT_META[groupKey] || null;

            let title = label || dept?.name || 'Page';
            if (dept && groupKey !== 'dashboard' && title.toLowerCase() === 'dashboard') {
                title = `Dashboard ${dept.name}`;
            }

            // Sub-menu boleh menandai ikon/titik tab sendiri (mis. Inside Sales).
            const icon =
                labelLink.getAttribute('data-workspace-icon') ||
                best.getAttribute('data-workspace-icon') ||
                dept?.icon ||
                'grid';
            const dot =
                labelLink.getAttribute('data-workspace-dot') ||
                best.getAttribute('data-workspace-dot') ||
                null;

            return {
                title,
                dept: dept?.code || null,
                deptName: dept?.name || null,
                icon,
                dot,
            };
        },

        leftTab() {
            return this.tabs.find((tab) => tab.id === this.leftTabId) || null;
        },

        rightTab() {
            return this.tabs.find((tab) => tab.id === this.rightTabId) || null;
        },

        paneTab(pane) {
            return pane === 'right' ? this.rightTab() : this.leftTab();
        },

        paneTitle(pane) {
            return this.paneTab(pane)?.title || this.i18n.selectTab || 'Select tab';
        },

        paneDept(pane) {
            return this.paneTab(pane)?.dept || null;
        },

        canSplit() {
            return this.desktop && this.tabs.length > 1;
        },

        setSidebarCollapsed(collapsed) {
            if (typeof window.__workspaceSetSidebarCollapsed === 'function') {
                window.__workspaceSetSidebarCollapsed(Boolean(collapsed));
                return;
            }
            document.documentElement.classList.toggle('sidebar-collapsed', Boolean(collapsed));
            try {
                localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
            } catch (e) {}
        },

        collapseForSplit() {
            if (!this.desktop) return;
            if (document.documentElement.classList.contains('sidebar-collapsed')) {
                this.sidebarAutoCollapsed = false;
                return;
            }
            this.sidebarAutoCollapsed = true;
            this.setSidebarCollapsed(true);
        },

        restoreSidebar() {
            if (!this.sidebarAutoCollapsed) return;
            this.sidebarAutoCollapsed = false;
            this.setSidebarCollapsed(false);
        },

        updateActiveUrl(push = true) {
            const tab = this.tabs.find((item) => item.id === this.activeId);
            if (!tab) return;
            try {
                const target = cleanUrl(tab.url);
                if (window.location.pathname + window.location.search === target) return;
                const state = { workspaceTabId: tab.id };
                if (push) window.history.pushState(state, '', target);
                else window.history.replaceState(state, '', target);
            } catch (e) {}
        },

        syncPanes() {
            const stage = document.getElementById('workspace-stage');
            if (!stage) return;
            const split = Boolean(this.splitMode && this.leftTabId && this.rightTabId);
            const ids = split ? [this.leftTabId, this.rightTabId] : [this.activeId];

            ids.forEach((id) => {
                const tab = this.tabs.find((item) => item.id === id);
                if (tab) this.ensureFrame(tab);
            });

            stage.querySelectorAll('[data-workspace-pane]').forEach((pane) => {
                const id = pane.getAttribute('data-workspace-pane');
                const on = ids.includes(id);
                pane.classList.toggle('hidden', !on);

                if (split && on) {
                    const isLeft = id === this.leftTabId;
                    pane.style.order = isLeft ? '1' : '3';
                    pane.style.flex = isLeft
                        ? `0 0 calc(${this.splitRatio}% - 3px)`
                        : '1 1 0';
                    pane.style.minWidth = '0';
                    pane.classList.toggle(
                        'workspace-pane--focused',
                        (isLeft ? 'left' : 'right') === this.activePane,
                    );
                } else {
                    pane.style.order = '';
                    pane.style.flex = '';
                    pane.style.minWidth = '';
                    pane.classList.remove('workspace-pane--focused');
                }
            });

            stage.classList.toggle('workspace-stage--split', split);
            const divider = document.getElementById('workspace-split-divider');
            if (divider) divider.dataset.resizing = this.resizingSplit ? '1' : '0';
        },

        focusPane(pane) {
            if (!this.splitMode) return;
            const tab = this.paneTab(pane);
            if (!tab) return;
            this.activePane = pane;
            this.activeId = tab.id;
            this.syncPanes();
            this.updateActiveUrl(false);
            this.syncSidebar(tab.path || normalizePath(tab.url));
            this.persist();
            broadcastTabChanged(tab);
        },

        assignPane(pane, tabId, options = {}) {
            if (!this.splitMode) return;
            const tab = this.tabs.find((item) => item.id === tabId);
            if (!tab) return;
            const otherId = pane === 'left' ? this.rightTabId : this.leftTabId;
            if (tabId === otherId) {
                this.swapSplit();
                return;
            }
            if (pane === 'left') this.leftTabId = tabId;
            else this.rightTabId = tabId;
            this.activePane = pane;
            this.activeId = tabId;
            this.syncPanes();
            this.updateActiveUrl(options.pushState !== false);
            this.syncSidebar(tab.path || normalizePath(tab.url));
            this.persist();
            this.scrollActiveIntoView(tab);
            this.scheduleOverflowHints();
            broadcastTabChanged(tab);
        },

        openSplit(tabId = null) {
            if (!this.desktop || this.tabs.length < 2) return false;

            if (this.splitMode) {
                if (tabId) this.assignPane('right', tabId);
                return true;
            }

            let left = this.activeId;
            let right = tabId && tabId !== left ? tabId : null;

            if (!right && this.previousActiveId && this.previousActiveId !== left) {
                right = this.previousActiveId;
            }
            if (right && !this.tabs.some((item) => item.id === right)) right = null;
            if (!right) {
                const start = Math.max(0, this.tabs.findIndex((tab) => tab.id === left));
                const ordered = [...this.tabs.slice(start + 1), ...this.tabs.slice(0, start)];
                right = ordered.find((tab) => tab.id !== left)?.id || null;
            }
            if (!right || right === left) return false;

            this.splitMode = true;
            this.leftTabId = left;
            this.rightTabId = right;
            this.activePane = 'left';
            this.activeId = left;
            this.collapseForSplit();
            this.syncPanes();
            this.updateActiveUrl(false);
            this.persist();
            this.scrollActiveIntoView(this.leftTab());
            this.scheduleOverflowHints();
            return true;
        },

        /**
         * Buka split dari tab yang dilepas pada separuh layar.
         * `side` adalah panel tujuan: tab yang dilepas mengisi panel itu,
         * tab yang tadinya aktif pindah ke panel sebelah. Saat split sudah
         * aktif, panel tujuan diganti; bila tab itu sudah menempati panel
         * sebelah, posisinya ditukar supaya kedua panel tidak pernah
         * menampilkan tab yang sama.
         */
        openSplitFromDrag(tabId, side = 'right') {
            if (!this.desktop || !tabId) return;
            const target = side === 'left' ? 'left' : 'right';

            if (this.splitMode) {
                this.assignPane(target, tabId);
                // assignPane menukar posisi bila tab sudah ada di panel
                // sebelah; fokus tetap diarahkan ke tab yang barusan dilepas.
                if (this.activeId !== tabId) {
                    this.focusPane(this.leftTabId === tabId ? 'left' : 'right');
                }
                return;
            }

            if (this.tabs.length < 2) return;

            const dropped = tabId;
            let other = this.activeId;
            if (other === dropped) {
                other =
                    this.previousActiveId && this.previousActiveId !== dropped
                        ? this.previousActiveId
                        : this.tabs.find((tab) => tab.id !== dropped)?.id;
            }
            if (!other || other === dropped) return;

            const left = target === 'left' ? dropped : other;
            const right = target === 'left' ? other : dropped;

            this.splitMode = true;
            this.leftTabId = left;
            this.rightTabId = right;
            this.activePane = target;
            this.activeId = dropped;
            this.collapseForSplit();
            this.syncPanes();
            this.updateActiveUrl(true);
            const focused = this.paneTab(target);
            this.syncSidebar(focused?.path || '/');
            this.persist();
            this.scrollActiveIntoView(focused);
            this.scheduleOverflowHints();
        },

        closeSplit() {
            if (!this.splitMode) return;
            const keep = this.leftTabId;
            this.splitMode = false;
            this.leftTabId = null;
            this.rightTabId = null;
            this.activePane = 'left';
            if (keep && this.tabs.some((tab) => tab.id === keep)) this.activeId = keep;
            this.restoreSidebar();
            this.syncPanes();
            this.updateActiveUrl(false);
            const tab = this.tabs.find((item) => item.id === this.activeId);
            if (tab) {
                this.syncSidebar(tab.path || normalizePath(tab.url));
            }
            this.persist();
            this.scheduleOverflowHints();
        },

        swapSplit() {
            if (!this.splitMode) return;
            [this.leftTabId, this.rightTabId] = [this.rightTabId, this.leftTabId];
            this.activePane = this.activePane === 'left' ? 'right' : 'left';
            this.activeId = this.activePane === 'left' ? this.leftTabId : this.rightTabId;
            this.syncPanes();
            this.updateActiveUrl(false);
            const tab = this.tabs.find((item) => item.id === this.activeId);
            if (tab) {
                this.syncSidebar(tab.path || normalizePath(tab.url));
            }
            this.persist();
            this.scrollActiveIntoView(tab);
            this.scheduleOverflowHints();
        },

        startSplitResize(event) {
            if (!this.splitMode || !this.desktop) return;
            event.preventDefault();
            const stage = document.getElementById('workspace-stage');
            if (!stage) return;
            this.resizingSplit = true;
            this.syncPanes();
            document.body.classList.add('workspace-resizing');

            const onMove = (moveEvent) => {
                const rect = stage.getBoundingClientRect();
                if (rect.width <= 0) return;
                const ratio = ((moveEvent.clientX - rect.left) / rect.width) * 100;
                this.splitRatio = Math.round(Math.min(70, Math.max(30, ratio)) * 10) / 10;
                this.syncPanes();
            };
            const onUp = () => {
                window.removeEventListener('pointermove', onMove);
                window.removeEventListener('pointerup', onUp);
                this.resizingSplit = false;
                this.syncPanes();
                document.body.classList.remove('workspace-resizing');
                this.persist();
            };
            window.addEventListener('pointermove', onMove);
            window.addEventListener('pointerup', onUp);
        },

        onDragStart(event, tab) {
            if (tab.pinned || !this.desktop) {
                event.preventDefault();
                return;
            }
            this.draggingTabId = tab.id;
            this.dragOverTabId = null;
            this.dragSide = null;
            this.clearDropHover();
            this.suppressClick = true;
            try {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', tab.id);
            } catch (e) {}
            document.body.classList.add('workspace-dragging');
        },

        onDragOverTab(event, tab) {
            if (!this.draggingTabId || tab.pinned) return;
            event.preventDefault();
            const rect = event.currentTarget.getBoundingClientRect();
            this.dragOverTabId = tab.id;
            this.dragSide = event.clientX < rect.left + rect.width / 2 ? 'left' : 'right';
            try {
                event.dataTransfer.dropEffect = 'move';
            } catch (e) {}
        },

        onDropTab(event, tab) {
            if (!this.draggingTabId) return;
            event.preventDefault();
            const draggedId = this.draggingTabId;
            if (draggedId === tab.id) {
                this.onDragEnd();
                return;
            }
            const from = this.tabs.findIndex((item) => item.id === draggedId);
            if (from < 0) {
                this.onDragEnd();
                return;
            }
            const [moved] = this.tabs.splice(from, 1);
            let to = this.tabs.findIndex((item) => item.id === tab.id);
            if (to < 0) {
                this.tabs.push(moved);
            } else {
                if (this.dragSide === 'right') to += 1;
                this.tabs.splice(Math.max(1, to), 0, moved);
            }
            this.onDragEnd();
            this.persist();
            this.scheduleOverflowHints();
        },

        onDragEnd() {
            this.draggingTabId = null;
            this.dragOverTabId = null;
            this.dragSide = null;
            this.clearDropHover();
            document.body.classList.remove('workspace-dragging');
            setTimeout(() => {
                this.suppressClick = false;
            }, 200);
        },

        /** Sorot salah satu separuh layar sebagai tujuan split saat tab ditarik. */
        setDropSide(side) {
            this.dragLeftHover = side === 'left';
            this.dragRightHover = side === 'right';
        },

        clearDropHover() {
            this.dragLeftHover = false;
            this.dragRightHover = false;
        },

        dropToLeft() {
            const id = this.draggingTabId;
            this.onDragEnd();
            if (id) this.openSplitFromDrag(id, 'left');
        },

        dropToRight() {
            const id = this.draggingTabId;
            this.onDragEnd();
            if (id) this.openSplitFromDrag(id, 'right');
        },

        /**
         * Cari menu sidebar yang paling cocok untuk sebuah URL.
         * Link yang benar-benar memuat URL (exact atau prefix) selalu menang.
         * Fallback child-link/header grup hanya dipakai untuk URL induk yang
         * tidak punya link persis, mis. /estimator -> /estimator/requests.
         *
         * Penting: /admin-panel harus tetap User Management, bukan Audit Log,
         * meskipun /admin-panel/audit-log juga berawalan /admin-panel dan
         * posisinya lebih dulu di DOM.
         */
        resolveMenuForUrl(rawUrl) {
            const path = normalizePath(rawUrl);
            const links = [...document.querySelectorAll('#sidebar a[href]')];
            let best = null;
            let bestLen = -1;
            let groupHead = null;
            let groupHeadLen = -1;

            links.forEach((link) => {
                const linkPath = normalizePath(link.href);
                if ((path === linkPath || path.startsWith(linkPath + '/')) && linkPath.length > bestLen) {
                    best = link;
                    bestLen = linkPath.length;
                }
            });

            if (!best) {
                links.forEach((link) => {
                    const linkPath = normalizePath(link.href);
                    if (path === '/' || !linkPath.startsWith(path + '/')) return;

                    if (link.closest('.sb-head') && (groupHead === null || linkPath.length < groupHeadLen)) {
                        groupHead = link;
                        groupHeadLen = linkPath.length;
                    }
                    if (best === null || linkPath.length < bestLen) {
                        best = link;
                        bestLen = linkPath.length;
                    }
                });
            }

            const chosen = groupHead || best;
            if (!chosen) return null;

            const menuPath = normalizePath(chosen.href);
            const menuKey = chosen.getAttribute('data-workspace-key') || tabIdFromPath(menuPath);
            const meta = this.resolveMetaForPath(menuPath);

            return {
                menuPath,
                id: menuKey,
                title: meta?.title || 'Page',
                dept: meta?.dept || null,
                deptName: meta?.deptName || null,
                icon: meta?.icon || 'grid',
                dot: meta?.dot || null,
            };
        },

        /** Pindahkan iframe tab ke URL tertentu tanpa membuat tab baru. */
        navigateTab(tab, rawUrl) {
            if (!tab || !rawUrl) return;
            const url = cleanUrl(rawUrl);
            tab.url = url;
            tab.path = normalizePath(url);
            tab.dirty = false;

            const pane = document.querySelector(`[data-workspace-pane="${CSS.escape(tab.id)}"]`);
            const frame = pane?.querySelector('iframe');
            if (frame) {
                try {
                    // Jangan muat ulang bila iframe memang sudah di URL tujuan.
                    // Tanpa penjagaan ini, reset tab yang berulang memicu
                    // halaman yang sama dimuat terus-menerus.
                    if (sameWorkspaceUrl(frame.contentWindow.location.href, url)) {
                        this.persist();
                        return;
                    }
                    frame.contentWindow.location.replace(embedUrl(url));
                } catch (e) {
                    frame.src = embedUrl(url);
                }
            }

            this.persist();
            this.scheduleOverflowHints();
        },

        /** Samakan identitas tab dengan menu yang sedang ditampilkan. */
        renameTab(tab, menu) {
            if (!tab || !menu || tab.id === menu.id) return;

            const oldId = tab.id;
            const escape = typeof CSS !== 'undefined' && CSS.escape ? CSS.escape(oldId) : oldId;
            const pane = document.querySelector(`[data-workspace-pane="${escape}"]`);
            if (pane) {
                pane.setAttribute('data-workspace-pane', menu.id);
                pane.querySelector('iframe')?.setAttribute('data-workspace-frame', menu.id);
            }

            tab.id = menu.id;
            if (menu.menuPath) tab.homeUrl = menu.menuPath;
            if (menu.title) tab.title = menu.title;
            if (menu.dept) tab.dept = menu.dept;
            if (menu.deptName) tab.deptName = menu.deptName;
            if (menu.icon) tab.icon = menu.icon;
            if (menu.dot) tab.dot = menu.dot;

            if (this.activeId === oldId) this.activeId = menu.id;
            if (this.leftTabId === oldId) this.leftTabId = menu.id;
            if (this.rightTabId === oldId) this.rightTabId = menu.id;
        },

        /** Kembalikan iframe tab ke halaman menu asalnya. */
        resetTabToHome(tab) {
            const home = tab.homeUrl || tab.url;
            if (!home) return;

            const pane = document.querySelector(`[data-workspace-pane="${CSS.escape(tab.id)}"]`);
            const frame = pane?.querySelector('iframe');

            if (frame) {
                let frameAtHome = false;
                try {
                    frameAtHome = sameWorkspaceUrl(frame.contentWindow.location.href, home);
                } catch (e) {}

                // Iframe masih menampilkan menu lain (mis. tab ini dipakai
                // menekan Back ke Queue/Dashboard): wajib dimuat ulang ke menu
                // rumahnya. Jangan hanya melihat tab.url, karena URL tab
                // sengaja tidak diubah saat iframe pindah menu.
                if (!frameAtHome) {
                    this.navigateTab(tab, home);
                    return;
                }
            }

            // Iframe sudah di menu rumah (atau belum dimuat): samakan state tab.
            if (!sameWorkspaceUrl(tab.url, home)) {
                tab.url = cleanUrl(home);
                tab.path = normalizePath(home);
                tab.dirty = false;
                this.persist();
                this.scheduleOverflowHints();
            }
        },

        /**
         * Iframe pindah ke menu lain (mis. tombol Back ke Queue/Dashboard):
         * tab asal dikembalikan ke menu rumahnya, lalu tab tujuan diaktifkan
         * atau dibuka. Tab asal tidak boleh berubah jadi menu lain.
         */
        reconcileMenuNavigation(tab, targetMenu, targetUrl = null) {
            if (!targetMenu) return;
            if (targetMenu.id === tab.id) return;

            const wasActive = this.activeId === tab.id;
            const targetTab = this.tabs.find((item) => item.id === targetMenu.id);
            const destination = targetUrl || targetMenu.menuPath;

            this.resetTabToHome(tab);

            if (targetTab) {
                // Jangan buang URL tujuan: link ke halaman create/detail harus
                // membuka halaman itu, bukan hanya tab menu induknya.
                if (targetUrl && !sameWorkspaceUrl(targetTab.url, targetUrl)) {
                    this.navigateTab(targetTab, targetUrl);
                }
                if (wasActive) this.activate(targetTab.id);
                return;
            }

            this.openByUrl(
                destination,
                {
                    title: targetMenu.title,
                    dept: targetMenu.dept,
                    deptName: targetMenu.deptName,
                    icon: targetMenu.icon,
                    dot: targetMenu.dot,
                },
                { activate: wasActive, home: !targetUrl },
            );
        },

        init() {
            // Layout penuh tidak boleh membuat workspace baru saat dimuat
            // di dalam iframe (pemicu iframe bersarang).
            if (window.self !== window.top) return;
            if (this.initialized || !this.enabled) return;
            if (!document.getElementById('workspace-stage')) return;
            this.initialized = true;

            const initial = cfg.initialPage || {};
            const dashUrl = cfg.dashboardUrl || '/dashboard';
            const dashTab = {
                id: 'dashboard',
                title: this.i18n.dashboard || 'Dashboard',
                dept: null,
                deptName: null,
                url: dashUrl,
                path: normalizePath(dashUrl),
                homeUrl: dashUrl,
                icon: 'grid',
                dot: 'bg-accent-500',
                pinned: true,
                dirty: false,
                loaded: false,
            };

            let restored = [];
            let restoredSplit = null;
            try {
                const raw = sessionStorage.getItem(userKey);
                const parsed = raw ? JSON.parse(raw) : null;
                const currentBuild = parsed?.build === WORKSPACE_TABS_BUILD;
                restoredSplit = currentBuild ? (parsed?.split || null) : null;
                if (currentBuild && Array.isArray(parsed?.tabs)) {
                    const seenIds = new Set(['dashboard']);
                    restored = parsed.tabs
                        .filter(
                            (tab) =>
                                tab &&
                                typeof tab.id === 'string' &&
                                typeof tab.url === 'string' &&
                                tab.id !== 'dashboard',
                        )
                        .map((tab) => {
                            const url = cleanUrl(tab.url);
                            const path = normalizePath(url);
                            // Id & home dipulihkan dari URL, bukan dari id lama.
                            // Tab User Management pernah tersimpan dengan id/home
                            // Audit Log sehingga tombol Edit user terlempar ke
                            // Audit Log. Normalisasi ini menyembuhkannya.
                            const menu = this.resolveMenuForUrl(url);
                            const resolved = this.resolveMetaForPath(url);
                            return {
                                id: menu?.id || tabIdFromPath(path),
                                title: resolved?.title || cleanStoredTitle(tab.title),
                                dept: resolved?.dept || tab.dept || null,
                                deptName: resolved?.deptName || tab.deptName || null,
                                url,
                                path,
                                homeUrl: menu?.menuPath || tab.homeUrl || url,
                                icon: resolved?.icon || String(tab.icon || 'grid'),
                                dot: resolved?.dot || tab.dot || null,
                                pinned: false,
                                dirty: false,
                                loaded: false,
                            };
                        })
                        .filter((tab) => {
                            if (seenIds.has(tab.id)) return false;
                            seenIds.add(tab.id);
                            return true;
                        })
                        .slice(0, this.maxDesktop - 1);
                }
            } catch (e) {
                restored = [];
            }

            this.tabs = [dashTab, ...restored];

            // Pulihkan mode split bila kedua tab masih ada dan layar cukup lebar.
            if (restoredSplit?.leftTabId && restoredSplit?.rightTabId) {
                const ids = new Set(this.tabs.map((tab) => tab.id));
                const left = restoredSplit.leftTabId;
                const right = restoredSplit.rightTabId;
                if (this.desktop && left !== right && ids.has(left) && ids.has(right)) {
                    this.splitMode = true;
                    this.leftTabId = left;
                    this.rightTabId = right;
                    this.splitRatio = Math.min(
                        70,
                        Math.max(30, Number(restoredSplit.ratio) || 50),
                    );
                    this.activePane = restoredSplit.activePane === 'right' ? 'right' : 'left';
                    this.activeId = this.activePane === 'left' ? left : right;
                    this.collapseForSplit();
                }
            }

            const currentUrl = cleanUrl(initial.url || window.location.pathname + window.location.search);
            const currentPath = normalizePath(currentUrl);
            const currentId = tabIdFromPath(currentPath);

            if (currentId === 'dashboard') {
                dashTab.url = currentUrl;
                dashTab.path = currentPath;
                this.activate('dashboard', { pushState: false });
            } else {
                const resolved = this.resolveMetaForPath(currentPath);
                const homeMenu = this.resolveMenuForUrl(currentUrl);
                const canonicalId = homeMenu?.id || currentId;
                const fallback = this.metaFromInitial(initial);
                const existing = this.tabs.find(
                    (tab) =>
                        tab.id === canonicalId ||
                        tab.id === currentId ||
                        tab.path === currentPath,
                );

                if (existing) {
                    existing.url = currentUrl;
                    existing.path = currentPath;
                    if (homeMenu && existing.id !== homeMenu.id) {
                        this.renameTab(existing, homeMenu);
                    }
                    if (!existing.homeUrl) {
                        existing.homeUrl =
                            this.resolveMenuForUrl(existing.id)?.menuPath ||
                            homeMenu?.menuPath ||
                            currentUrl;
                    }
                    if (resolved) {
                        existing.title = resolved.title;
                        existing.dept = resolved.dept;
                        existing.deptName = resolved.deptName;
                        existing.icon = resolved.icon;
                        existing.dot = resolved.dot;
                    }
                    this.activate(existing.id, { pushState: false });
                } else {
                    if (this.tabs.length >= this.maxTabs()) {
                        this.tabs.splice(1, 1);
                    }
                    const tab = {
                        id: canonicalId,
                        title: resolved?.title || fallback.title,
                        dept: resolved?.dept || fallback.dept,
                        deptName: resolved?.deptName || fallback.deptName,
                        url: currentUrl,
                        path: currentPath,
                        homeUrl: homeMenu?.menuPath || currentUrl,
                        icon: resolved?.icon || fallback.icon,
                        dot: resolved?.dot || fallback.dot || null,
                        pinned: false,
                        dirty: false,
                        loaded: false,
                    };
                    this.tabs.push(tab);
                    this.activate(tab.id, { pushState: false });
                }
            }

            this.bindSidebarInterceptor();
            this.bindPopState();
            this.bindEmbedMessages();
            this.bindAppearanceBroadcast();
            this.bindTabsScroll();
        },

        persist() {
            try {
                const slim = this.tabs.map((tab) => ({
                    id: tab.id,
                    title: tab.title,
                    dept: tab.dept,
                    deptName: tab.deptName,
                    url: tab.url,
                    homeUrl: tab.homeUrl || tab.url,
                    icon: tab.icon,
                    dot: tab.dot || null,
                    pinned: Boolean(tab.pinned),
                }));
                sessionStorage.setItem(
                    userKey,
                    JSON.stringify({
                        build: WORKSPACE_TABS_BUILD,
                        activeId: this.activeId,
                        tabs: slim,
                        split: this.splitMode
                            ? {
                                  leftTabId: this.leftTabId,
                                  rightTabId: this.rightTabId,
                                  ratio: this.splitRatio,
                                  activePane: this.activePane,
                              }
                            : null,
                    }),
                );
            } catch (e) {}
        },

        ensureFrame(tab) {
            const stage = document.getElementById('workspace-stage');
            if (!stage || !tab) return null;
            let wrap = stage.querySelector(`[data-workspace-pane="${CSS.escape(tab.id)}"]`);
            if (!wrap) {
                wrap = document.createElement('div');
                wrap.setAttribute('data-workspace-pane', tab.id);
                wrap.className = 'workspace-pane hidden h-full w-full flex-1';
                const frame = document.createElement('iframe');
                frame.setAttribute('data-workspace-frame', tab.id);
                frame.setAttribute('title', this.fullTitle(tab) || 'Workspace tab');
                frame.className = 'w-full h-full border-0 block';
                frame.src = embedUrl(tab.url);
                frame.addEventListener('load', () => {
                    // Sesi habis / butuh verifikasi: jangan biarkan halaman auth
                    // hidup di dalam panel (login kecil + sidebar induk ikut
                    // terlihat). Pindahkan seluruh aplikasi ke halaman penuh.
                    try {
                        const win = frame.contentWindow;
                        if (win && isAuthPath(win.location.pathname)) {
                            this.breakOutOfWorkspace(win.location.href);
                        }
                    } catch (e) {}
                });
                wrap.appendChild(frame);
                stage.appendChild(wrap);
                tab.loaded = true;
            }
            return wrap;
        },

        activate(id, options = {}) {
            const tab = this.tabs.find((item) => item.id === id);
            if (!tab) return;

            if (this.splitMode && this.leftTabId && this.rightTabId) {
                if (id === this.leftTabId) {
                    this.activePane = 'left';
                } else if (id === this.rightTabId) {
                    this.activePane = 'right';
                } else {
                    // Tab ketiga: ganti panel yang sedang fokus, split tetap aktif.
                    this.assignPane(this.activePane, id, options);
                    return;
                }
            }

            if (this.activeId !== tab.id) this.previousActiveId = this.activeId;
            this.activeId = tab.id;
            this.syncPanes();

            if (options.pushState !== false) {
                try {
                    const target = cleanUrl(tab.url);
                    if (window.location.pathname + window.location.search !== target) {
                        window.history.pushState({ workspaceTabId: tab.id }, '', target);
                    }
                } catch (e) {}
            }

            this.syncSidebar(tab.path || normalizePath(tab.url));
            this.persist();
            this.scrollActiveIntoView(tab);
            this.scheduleOverflowHints();
            broadcastTabChanged(tab);
        },

        openByUrl(rawUrl, meta = {}, options = {}) {
            const url = cleanUrl(rawUrl);
            const path = normalizePath(url);
            const targetMenu = this.resolveMenuForUrl(url);
            const id = targetMenu?.id || tabIdFromPath(path);

            const existing = this.tabs.find((tab) => tab.id === id || tab.path === path);
            if (existing) {
                // Tab lama bisa ber-id beda dari menu karena riwayat/versi
                // sebelumnya. Samakan identitasnya sebelum diaktifkan agar
                // tidak memicu reset-ke-home berulang.
                if (existing.id !== id && targetMenu) {
                    const duplicate = this.tabs.find((tab) => tab !== existing && tab.id === id);
                    if (duplicate) {
                        document.querySelector(`[data-workspace-pane="${CSS.escape(existing.id)}"]`)?.remove();
                        this.tabs = this.tabs.filter((tab) => tab !== existing);
                        if (this.activeId === existing.id) this.activeId = duplicate.id;
                        if (this.leftTabId === existing.id) this.leftTabId = duplicate.id;
                        if (this.rightTabId === existing.id) this.rightTabId = duplicate.id;
                        duplicate.homeUrl = targetMenu.menuPath || duplicate.homeUrl;
                        this.activate(duplicate.id);
                        return duplicate;
                    }

                    this.renameTab(existing, targetMenu);
                }

                const resolved = this.resolveMetaForPath(path);
                if (resolved) {
                    existing.title = resolved.title;
                    existing.dept = resolved.dept;
                    existing.deptName = resolved.deptName;
                    existing.icon = resolved.icon;
                    existing.dot = resolved.dot;
                }

                if (!existing.homeUrl) {
                    existing.homeUrl =
                        this.resolveMenuForUrl(existing.url)?.menuPath || existing.url;
                }

                if (options.home) {
                    // Klik menu sidebar: pastikan tab kembali ke halaman menu
                    // yang diklik, bukan tertahan di halaman detail sebelumnya.
                    if (targetMenu?.menuPath) existing.homeUrl = targetMenu.menuPath;
                    if (existing.url !== url) this.navigateTab(existing, url);
                } else {
                    // Tab lama yang sempat berpindah menu dikembalikan dulu.
                    const homeMenu = this.resolveMenuForUrl(existing.homeUrl);
                    const currentMenu = this.resolveMenuForUrl(existing.url);
                    if (homeMenu && (!currentMenu || currentMenu.id !== homeMenu.id)) {
                        this.resetTabToHome(existing);
                    }
                }

                if (options.activate !== false) this.activate(existing.id);
                else this.persist();

                return existing;
            }

            if (this.tabs.length >= this.maxTabs()) {
                const msg =
                    this.i18n.limitReached ||
                    `Maximum ${this.maxTabs()} tabs open. Please close an unused tab first.`;
                if (typeof window.pushToast === 'function') {
                    window.pushToast({ variant: 'warning', message: msg });
                } else if (typeof window.toast === 'function') {
                    window.toast(msg, false);
                }
                return null;
            }

            const resolved = this.resolveMetaForPath(path) || targetMenu;
            const tab = {
                id,
                title: resolved?.title || meta.title || 'Page',
                dept: resolved?.dept || meta.dept || null,
                deptName: resolved?.deptName || meta.deptName || null,
                url,
                path,
                homeUrl: targetMenu?.menuPath || url,
                icon: resolved?.icon || meta.icon || 'grid',
                dot: resolved?.dot || meta.dot || null,
                pinned: false,
                dirty: false,
                loaded: false,
            };
            this.tabs.push(tab);
            if (options.activate !== false) this.activate(tab.id);
            else this.persist();
            return tab;
        },

        async close(id) {
            const idx = this.tabs.findIndex((tab) => tab.id === id);
            if (idx === -1) return;
            const tab = this.tabs[idx];
            if (tab.pinned) return;

            if (tab.dirty && typeof window.askConfirm === 'function') {
                const ok = await window.askConfirm({
                    title: this.i18n.unsavedTitle || 'Close this tab?',
                    message:
                        this.i18n.unsavedMessage ||
                        'This tab has unsaved input. Closing it will discard your changes.',
                    tone: 'warning',
                    confirmLabel: this.i18n.closeAnyway || 'Close tab',
                });
                if (!ok) return;
            }

            const wasSplitPane =
                this.splitMode && (id === this.leftTabId || id === this.rightTabId);
            const survivor = wasSplitPane
                ? id === this.rightTabId
                    ? this.leftTabId
                    : this.rightTabId
                : null;

            this.destroyFrame(tab.id);
            this.tabs.splice(idx, 1);

            if (wasSplitPane) {
                // Tutup panel kiri/kanan: kembali ke layar penuh dengan panel
                // yang masih hidup, tidak pernah menyisakan layar kosong.
                this.splitMode = false;
                this.leftTabId = null;
                this.rightTabId = null;
                this.activePane = 'left';
                this.restoreSidebar();
                const nextId =
                    survivor && this.tabs.some((item) => item.id === survivor)
                        ? survivor
                        : (this.tabs[idx] || this.tabs[idx - 1] || this.tabs[0])?.id;
                if (nextId) this.activate(nextId);
            } else if (
                this.activeId === id ||
                !this.tabs.some((item) => item.id === this.activeId)
            ) {
                // Seperti browser: pindah ke tab kanan, lalu kiri bila sudah habis.
                const next = this.tabs[idx] || this.tabs[idx - 1] || this.tabs[0];
                if (next) this.activate(next.id);
            } else {
                this.persist();
            }

            this.syncPanes();
            this.scheduleOverflowHints();
        },

        async closeOthers() {
            const keep = new Set(['dashboard', this.activeId]);
            if (this.splitMode) {
                if (this.leftTabId) keep.add(this.leftTabId);
                if (this.rightTabId) keep.add(this.rightTabId);
            }
            const dirtyTargets = this.tabs.filter((tab) => !keep.has(tab.id) && tab.dirty);
            if (dirtyTargets.length > 0 && typeof window.askConfirm === 'function') {
                const ok = await window.askConfirm({
                    title: this.i18n.unsavedTitle || 'Close other tabs?',
                    message:
                        this.i18n.unsavedMessage ||
                        'Some tabs have unsaved input. Closing them will discard your changes.',
                    tone: 'warning',
                    confirmLabel: this.i18n.closeAnyway || 'Close tabs',
                });
                if (!ok) return;
            }
            this.tabs.forEach((tab) => {
                if (!keep.has(tab.id)) this.destroyFrame(tab.id);
            });
            this.tabs = this.tabs.filter((tab) => keep.has(tab.id));
            if (this.splitMode && (!this.leftTabId || !this.rightTabId)) {
                this.splitMode = false;
                this.leftTabId = null;
                this.rightTabId = null;
                this.restoreSidebar();
            }
            this.syncPanes();
            this.persist();
            this.scheduleOverflowHints();
        },

        async closeAll() {
            const dirtyTargets = this.tabs.filter((tab) => !tab.pinned && tab.dirty);
            if (dirtyTargets.length > 0 && typeof window.askConfirm === 'function') {
                const ok = await window.askConfirm({
                    title: this.i18n.unsavedTitle || 'Close all tabs?',
                    message:
                        this.i18n.unsavedMessage ||
                        'Some tabs have unsaved input. Closing them will discard your changes.',
                    tone: 'warning',
                    confirmLabel: this.i18n.closeAnyway || 'Close tabs',
                });
                if (!ok) return;
            }
            this.splitMode = false;
            this.leftTabId = null;
            this.rightTabId = null;
            this.activePane = 'left';
            this.restoreSidebar();

            this.tabs.forEach((tab) => {
                if (!tab.pinned) this.destroyFrame(tab.id);
            });
            this.tabs = this.tabs.filter((tab) => tab.pinned);
            this.activate('dashboard');
            this.syncPanes();
            this.scheduleOverflowHints();
        },

        destroyFrame(id) {
            const stage = document.getElementById('workspace-stage');
            const pane = stage?.querySelector(`[data-workspace-pane="${CSS.escape(id)}"]`);
            if (!pane) return;
            const frame = pane.querySelector('iframe');
            if (frame) {
                try {
                    frame.src = 'about:blank';
                } catch (e) {}
            }
            pane.remove();
        },

        /**
         * Halaman auth muncul di dalam panel tab (sesi habis, email belum
         * diverifikasi, atau butuh konfirmasi password): pindahkan seluruh
         * aplikasi ke halaman itu sebagai halaman penuh.
         */
        breakOutOfWorkspace(rawUrl) {
            if (this.breakingOut) return;
            this.breakingOut = true;

            let target = '/login';
            try {
                const url = new URL(rawUrl || '/login', window.location.origin);
                if (url.origin === window.location.origin) {
                    url.searchParams.delete('embed');
                    target = url.pathname + (url.search || '') + (url.hash || '');
                }
            } catch (e) {}

            window.location.replace(target);
        },

        syncSidebar(targetPath) {
            if (typeof window.__syncSidebarPath === 'function') {
                window.__syncSidebarPath(targetPath);
            }
        },

        bindSidebarInterceptor() {
            if (document.__workspaceSidebarBound) return;
            document.__workspaceSidebarBound = true;

            // Livewire tidak boleh menavigasi halaman induk saat link sidebar
            // diklik; jika tidak, seluruh iframe tab ikut hancur.
            document.querySelectorAll('#sidebar a').forEach((link) => {
                [...link.attributes].forEach((attr) => {
                    if (attr.name === 'wire:navigate' || attr.name.startsWith('wire:navigate.')) {
                        link.removeAttribute(attr.name);
                    }
                });
            });

            const stopNavBar = () =>
                document.getElementById('navigate-progress')?.removeAttribute('data-run');

            window.addEventListener(
                'click',
                (event) => {
                    if (!this.enabled) return;
                    if (
                        event.defaultPrevented ||
                        event.button !== 0 ||
                        event.metaKey ||
                        event.ctrlKey ||
                        event.shiftKey ||
                        event.altKey
                    ) {
                        return;
                    }
                    const link = event.target?.closest?.('#sidebar a[href]');
                    if (!link) return;
                    if (
                        link.target ||
                        link.hasAttribute('download') ||
                        link.hasAttribute('data-workspace-bypass')
                    ) {
                        return;
                    }
                    const href = link.getAttribute('href') || '';
                    if (
                        !href ||
                        href.startsWith('#') ||
                        href.startsWith('mailto:') ||
                        href.startsWith('tel:')
                    ) {
                        return;
                    }
                    let url;
                    try {
                        url = new URL(link.href, window.location.origin);
                    } catch (err) {
                        return;
                    }
                    if (url.origin !== window.location.origin) return;
                    if (url.pathname.startsWith('/ai-assistant')) return;

                    event.preventDefault();
                    event.stopPropagation();
                    stopNavBar();

                    this.openByUrl(url.pathname + url.search, {}, { home: true });

                    if (window.innerWidth < 1024) {
                        document.getElementById('sidebarOverlay')?.click();
                    }
                },
                true,
            );
        },

        bindPopState() {
            document.addEventListener(
                'livewire:navigating',
                (event) => {
                    if (this.enabled && document.getElementById('workspace-stage')) {
                        event.preventDefault();
                    }
                },
                true,
            );

            window.addEventListener('popstate', () => {
                if (!this.enabled) return;
                const path = normalizePath(window.location.href);
                const id = tabIdFromPath(path);
                const found = this.tabs.find((tab) => tab.id === id || tab.path === path);
                if (found) {
                    this.activate(found.id, { pushState: false });
                } else {
                    this.openByUrl(window.location.pathname + window.location.search, {});
                }
            });
        },

        bindEmbedMessages() {
            window.addEventListener('message', (event) => {
                if (event.origin !== window.location.origin) return;
                const data = event.data || {};
                if (data.source !== '3dy-workspace') return;

                if (data.type === 'login') {
                    this.breakOutOfWorkspace(data.url || '/login');
                    return;
                }

                if (data.type === 'toast') {
                    if (typeof window.pushToast === 'function') {
                        window.pushToast({
                            variant: data.variant || 'success',
                            message: data.message || '',
                            action: data.action || null,
                            ...(Number.isFinite(data.duration) ? { duration: data.duration } : {}),
                        });
                    } else if (typeof window.toast === 'function') {
                        window.toast(data.message || '', data.variant !== 'error', data.action || null);
                    }
                    return;
                }

                if (data.type === 'appearance') {
                    // Tema diubah dari dalam tab: terapkan ke shell (sidebar,
                    // navbar, tab bar), lalu teruskan ke semua tab lain.
                    const mode = data.mode || 'system';
                    const accent = data.accent || 'ocean';
                    const root = document.documentElement;
                    root.setAttribute('data-mode', mode);
                    root.setAttribute('data-theme', accent);

                    if (typeof window.__applyAppearance === 'function') {
                        window.__applyAppearance();
                    }

                    const store = window.Alpine?.store?.('appearance');
                    if (store) {
                        store.mode = mode;
                        store.accent = accent;
                    }

                    window.dispatchEvent(new CustomEvent('appearance:change'));
                    return;
                }

                const stage = document.getElementById('workspace-stage');
                if (!stage) return;
                let ownerId = null;
                stage.querySelectorAll('iframe[data-workspace-frame]').forEach((frame) => {
                    if (frame.contentWindow === event.source) {
                        ownerId = frame.getAttribute('data-workspace-frame');
                    }
                });
                const tab = ownerId ? this.tabs.find((item) => item.id === ownerId) : null;
                if (!tab) return;

                if (data.type === 'focus') {
                    if (!this.splitMode) return;
                    if (tab.id === this.leftTabId) this.focusPane('left');
                    else if (tab.id === this.rightTabId) this.focusPane('right');
                    return;
                }

                if (data.type === 'dirty') {
                    tab.dirty = Boolean(data.dirty);
                    return;
                }

                if (data.type === 'meta') {
                    if (data.url) {
                        const nextUrl = cleanUrl(data.url);
                        const nextPath = normalizePath(nextUrl);
                        const nextMenu = this.resolveMenuForUrl(nextUrl);

                        // Navigasi ke menu lain: jangan bajak tab ini.
                        if (nextMenu && nextMenu.id !== tab.id) {
                            // URL yang dilaporkan sama dengan URL tab berarti
                            // hanya identitas tab yang basi (mis. sisa versi
                            // lama). Perbaiki identitasnya, jangan reset iframe
                            // ke home karena itu memicu reload berulang.
                            if (sameWorkspaceUrl(nextUrl, tab.url)) {
                                const duplicate = this.tabs.find(
                                    (item) => item !== tab && item.id === nextMenu.id,
                                );
                                if (duplicate) {
                                    if (this.activeId === tab.id) this.activate(duplicate.id);
                                    return;
                                }
                                this.renameTab(tab, nextMenu);
                            } else {
                                this.reconcileMenuNavigation(tab, nextMenu, nextUrl);
                                return;
                            }
                        }

                        tab.url = nextUrl;
                        tab.path = nextPath;

                        if (!tab.homeUrl) {
                            tab.homeUrl =
                                this.resolveMenuForUrl(tab.id)?.menuPath || nextUrl;
                        }
                    }
                    tab.dirty = Boolean(data.dirty);

                    // Judul, badge, dan ikon sengaja TIDAK diambil dari iframe:
                    // identitas tab harus tetap sama dengan menu sidebar.
                    if (this.activeId === tab.id) {
                        try {
                            const target = cleanUrl(tab.url);
                            if (window.location.pathname + window.location.search !== target) {
                                window.history.replaceState(
                                    { workspaceTabId: tab.id },
                                    '',
                                    target,
                                );
                            }
                        } catch (e) {}
                        this.syncSidebar(tab.path);
                    }
                    this.persist();
                    this.scheduleOverflowHints();
                }
            });
        },

        bindAppearanceBroadcast() {
            window.addEventListener('appearance:change', () => {
                const stage = document.getElementById('workspace-stage');
                if (!stage) return;
                const payload = {
                    source: '3dy-workspace-host',
                    type: 'appearance',
                    mode: window.__appearanceMode,
                    accent: window.__appearanceAccent,
                };
                stage.querySelectorAll('iframe[data-workspace-frame]').forEach((frame) => {
                    try {
                        frame.contentWindow?.postMessage(payload, window.location.origin);
                    } catch (e) {}
                });
            });
        },

        bindTabsScroll() {
            const bar = document.getElementById('workspace-tabbar');
            const list = document.getElementById('workspace-tablist');
            if (!bar || !list) return;

            if (!document.__workspaceScrollBound) {
                document.__workspaceScrollBound = true;

                list.addEventListener('scroll', () => this.updateOverflowHints(), { passive: true });
                window.addEventListener('resize', () => {
                    const desktop = window.innerWidth >= 1024;
                    if (desktop !== this.desktop) {
                        this.desktop = desktop;
                        if (!desktop && this.splitMode) this.closeSplit();
                    }
                    this.updateOverflowHints();
                });

                // Roda mouse vertikal di atas barisan tab = geser horizontal.
                list.addEventListener(
                    'wheel',
                    (event) => {
                        if (event.ctrlKey || event.metaKey) return;
                        const max = list.scrollWidth - list.clientWidth;
                        if (max <= 2) return;
                        const delta =
                            Math.abs(event.deltaY) >= Math.abs(event.deltaX)
                                ? event.deltaY
                                : event.deltaX;
                        if (Math.abs(delta) < 1) return;
                        const next = Math.max(0, Math.min(max, list.scrollLeft + delta));
                        if (next === list.scrollLeft) return;
                        event.preventDefault();
                        list.scrollLeft = next;
                    },
                    { passive: false },
                );

                bar.querySelectorAll('[data-ws-scroll]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const direction = button.getAttribute('data-ws-scroll') === 'left' ? -1 : 1;
                        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        list.scrollBy({
                            left: direction * Math.max(180, Math.round(list.clientWidth * 0.6)),
                            behavior: reduce ? 'auto' : 'smooth',
                        });
                    });
                });

                if (typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(() => this.updateOverflowHints()).observe(list);
                }
                if (typeof MutationObserver !== 'undefined') {
                    new MutationObserver(() => this.scheduleOverflowHints()).observe(list, {
                        childList: true,
                        subtree: true,
                    });
                }
            }

            this.updateOverflowHints();
        },

        updateOverflowHints() {
            const bar = document.getElementById('workspace-tabbar');
            const list = document.getElementById('workspace-tablist');
            if (!bar || !list) return;
            const max = list.scrollWidth - list.clientWidth;
            const left = list.scrollLeft > 2;
            const right = max - list.scrollLeft > 2;
            bar.dataset.overflow =
                max <= 2 ? 'none' : left && right ? 'both' : left ? 'left' : right ? 'right' : 'none';
        },

        scheduleOverflowHints() {
            if (this.hintTimer) clearTimeout(this.hintTimer);
            this.hintTimer = setTimeout(() => this.updateOverflowHints(), 60);
        },

        scrollActiveIntoView(tab) {
            const run = () => {
                const el = document.querySelector(
                    `[data-workspace-tab="${CSS.escape(tab.id)}"]`,
                );
                if (!el) return;
                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                el.scrollIntoView({
                    behavior: reduce ? 'auto' : 'smooth',
                    block: 'nearest',
                    inline: 'center',
                });
                setTimeout(() => this.updateOverflowHints(), 400);
            };
            requestAnimationFrame(() => requestAnimationFrame(run));
            setTimeout(run, 180);
        },

        onTabKeydown(event, currentId) {
            const keys = ['ArrowRight', 'ArrowLeft', 'Home', 'End', 'Delete'];
            if (!keys.includes(event.key)) return;
            const idx = this.tabs.findIndex((tab) => tab.id === currentId);
            if (idx === -1) return;

            if (event.key === 'Delete') {
                if (!this.tabs[idx].pinned) {
                    event.preventDefault();
                    this.close(currentId);
                }
                return;
            }

            event.preventDefault();
            let nextIdx = idx;
            if (event.key === 'ArrowRight') nextIdx = (idx + 1) % this.tabs.length;
            else if (event.key === 'ArrowLeft') nextIdx = (idx - 1 + this.tabs.length) % this.tabs.length;
            else if (event.key === 'Home') nextIdx = 0;
            else if (event.key === 'End') nextIdx = this.tabs.length - 1;

            const next = this.tabs[nextIdx];
            if (!next) return;
            this.activate(next.id);
            requestAnimationFrame(() => {
                document
                    .querySelector(`[data-workspace-tab="${CSS.escape(next.id)}"]`)
                    ?.focus();
            });
        },
    });
}

/* === Modal chrome dimming =================================================
 * Modal (konfirmasi & lightbox dokumen) berada di dalam iframe, jadi latar
 * gelapnya hanya menutup pane konten. Saat modal terbuka, gelapkan juga
 * header/sidebar shell luar supaya latar terlihat penuh sampai atas layar.
 */
(function () {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;

    const visibleModal = (frame) => {
        try {
            const doc = frame.contentDocument;
            const win = frame.contentWindow;
            if (!doc || !win) return false;

            return ['doc-lightbox', 'gs-confirm-dialog', 'gs-submit-overlay'].some((id) => {
                const el = doc.getElementById(id);
                if (!el || el.hasAttribute('x-cloak')) return false;

                const style = win.getComputedStyle(el);
                return style.display !== 'none' && style.visibility !== 'hidden';
            });
        } catch (e) {
            return false;
        }
    };

    let scheduled = false;
    const refresh = () => {
        if (scheduled) return;
        scheduled = true;

        requestAnimationFrame(() => {
            scheduled = false;

            let open = false;
            document.querySelectorAll('.workspace-pane:not(.hidden) iframe').forEach((frame) => {
                if (!open && visibleModal(frame)) open = true;
            });

            document.body.classList.toggle('workspace-chrome-dimmed', open);
        });
    };

    window.addEventListener('message', (event) => {
        if (event.origin !== location.origin) return;
        if (event.data && event.data.type === 'workspace:chrome-dim') refresh();
    });

    const stage = document.getElementById('workspace-stage');
    if (stage) {
        new MutationObserver(refresh).observe(stage, {
            attributes: true,
            subtree: true,
            attributeFilter: ['class'],
        });
    }
})();
