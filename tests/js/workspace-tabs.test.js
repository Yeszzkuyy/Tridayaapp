import assert from 'node:assert/strict';
import test from 'node:test';
import { isAuthPath, broadcastTabChanged, registerWorkspaceStore, sameWorkspaceUrl, tabIdFromPath } from '../../resources/js/workspace-tabs.js';

test('halaman auth dikenali sebagai halaman di luar workspace', () => {
    for (const path of [
        '/login',
        '/login/',
        '/register',
        '/forgot-password',
        '/reset-password/abc123',
        '/verify-email',
        '/confirm-password',
        '/pending-approval',
    ]) {
        assert.equal(isAuthPath(path), true, path);
    }
});

test('halaman aplikasi tidak dianggap halaman auth', () => {
    for (const path of [
        '/',
        '/dashboard',
        '/admin/invoices',
        '/sales/my-leads',
        '/login-activity',
        '',
    ]) {
        assert.equal(isAuthPath(path), false, path);
    }
});

test('pindah tab mengirim sinyal agar menu header tertutup', () => {
    const events = [];
    const previousWindow = globalThis.window;
    globalThis.window = {
        dispatchEvent(event) {
            events.push(event);
            return true;
        },
    };

    try {
        broadcastTabChanged({ id: 'sales/leads', path: '/sales/leads' });
    } finally {
        if (previousWindow === undefined) delete globalThis.window;
        else globalThis.window = previousWindow;
    }

    assert.equal(events.length, 1);
    assert.equal(events[0].type, 'workspace-tab-changed');
    assert.deepEqual(events[0].detail, { id: 'sales/leads', path: '/sales/leads' });
});

test('sinyal pindah tab tetap aman tanpa data tab', () => {
    const events = [];
    const previousWindow = globalThis.window;
    globalThis.window = {
        dispatchEvent(event) {
            events.push(event);
            return true;
        },
    };

    try {
        broadcastTabChanged(null);
    } finally {
        if (previousWindow === undefined) delete globalThis.window;
        else globalThis.window = previousWindow;
    }

    assert.equal(events.length, 1);
    assert.deepEqual(events[0].detail, { id: null, path: null });
});

test('sub-menu inside sales punya id tab workspace sendiri', () => {
    assert.equal(tabIdFromPath('/inside-sales/quotations'), 'inside-sales/quotations');
    assert.equal(tabIdFromPath('/inside-sales/quotations/create'), 'inside-sales/quotations/create');
    assert.equal(tabIdFromPath('/inside-sales/quotations/recap'), 'inside-sales/quotations/recap');
    assert.equal(tabIdFromPath('/inside-sales/projects/documents'), 'inside-sales/projects/documents');
    assert.equal(tabIdFromPath('/inside-sales/projects/archives'), 'inside-sales/projects/archives');
});

test('menu path lain tetap memakai dua segmen', () => {
    assert.equal(tabIdFromPath('/projects'), 'projects');
    assert.equal(tabIdFromPath('/sales/proposals'), 'sales/proposals');
    assert.equal(tabIdFromPath('/sales/proposals/99'), 'sales/proposals');
});

test('URL tab dianggap sama meski parameter embed berbeda', () => {
    assert.equal(
        sameWorkspaceUrl('/sales/requests?tab=inside-sales', 'http://localhost/sales/requests?tab=inside-sales&embed=1'),
        true,
    );
    assert.equal(
        sameWorkspaceUrl('/sales/requests?tab=inside-sales', '/lead-tasks/3'),
        false,
    );
});

test('perbedaan query tetap dianggap halaman berbeda', () => {
    assert.equal(
        sameWorkspaceUrl('/sales/requests?tab=inside-sales', '/sales/requests?tab=price'),
        false,
    );
});

/**
 * Reset tab ke menu rumahnya harus melihat isi iframe, bukan tab.url.
 * Skenario bug: tombol Back di Supplier memindahkan iframe ke Queue, tetapi
 * tab.url tetap /estimator/suppliers. Tanpa reset, tab Suppliers terus
 * menampilkan halaman Queue walau tab lain sudah aktif.
 */
function withWorkspaceGlobals(run) {
    const previous = {
        window: globalThis.window,
        document: globalThis.document,
        sessionStorage: globalThis.sessionStorage,
        localStorage: globalThis.localStorage,
        CSS: globalThis.CSS,
        requestAnimationFrame: globalThis.requestAnimationFrame,
    };

    const replaced = [];
    const frameLocation = {
        href: 'http://localhost/estimator/requests?embed=1',
        replace(url) {
            replaced.push(url);
            this.href = new URL(url, 'http://localhost').toString();
        },
    };
    const frame = { contentWindow: { location: frameLocation } };
    const pane = { querySelector: () => frame };

    globalThis.window = {
        location: { origin: 'http://localhost', pathname: '/estimator/suppliers', search: '', href: 'http://localhost/estimator/suppliers' },
        innerWidth: 1440,
        addEventListener() {},
        dispatchEvent() {},
        history: { pushState() {}, replaceState() {} },
        matchMedia: () => ({ matches: false }),
        __workspaceConfig: { enabled: true, userId: 1 },
    };
    globalThis.document = {
        querySelector: (selector) => (String(selector).includes('data-workspace-pane') ? pane : null),
        querySelectorAll: () => [],
        getElementById: () => null,
        addEventListener() {},
        body: { classList: { add() {}, remove() {} } },
        documentElement: { classList: { toggle() {}, contains: () => false } },
    };
    globalThis.sessionStorage = { getItem: () => null, setItem() {} };
    globalThis.localStorage = { getItem: () => null, setItem() {} };
    globalThis.CSS = { escape: (value) => value };
    globalThis.requestAnimationFrame = (callback) => callback();

    try {
        run({ replaced });
    } finally {
        for (const [key, value] of Object.entries(previous)) {
            if (value === undefined) delete globalThis[key];
            else globalThis[key] = value;
        }
    }
}

function registeredWorkspaceStore() {
    let store = null;
    window.__workspaceTabsBuild = undefined;
    registerWorkspaceStore({
        store(name, value) {
            if (value === undefined) return store;
            store = value;
            return store;
        },
    });
    store.updateOverflowHints = () => {};

    return store;
}

test('reset tab memuat ulang iframe yang masih menampilkan menu lain', () => {
    withWorkspaceGlobals(({ replaced }) => {
        const store = registeredWorkspaceStore();
        const tab = {
            id: 'estimator/suppliers',
            url: '/estimator/suppliers',
            homeUrl: '/estimator/suppliers',
            dirty: false,
        };

        store.resetTabToHome(tab);

        assert.deepEqual(replaced, ['/estimator/suppliers?embed=1']);
        assert.equal(tab.url, '/estimator/suppliers');
    });
});

test('reset tab tidak memuat ulang iframe yang sudah di menu rumah', () => {
    withWorkspaceGlobals(({ replaced }) => {
        const store = registeredWorkspaceStore();
        // Iframe sudah di halaman rumah, meski tab.url sempat berbeda.
        globalThis.document.querySelector = (selector) => ({
            querySelector: () => ({
                contentWindow: {
                    location: { href: 'http://localhost/estimator/suppliers?embed=1', replace: (url) => replaced.push(url) },
                },
            }),
        });
        const tab = {
            id: 'estimator/suppliers',
            url: '/estimator/requests',
            homeUrl: '/estimator/suppliers',
            dirty: true,
        };

        store.resetTabToHome(tab);

        assert.deepEqual(replaced, []);
        assert.equal(tab.url, '/estimator/suppliers');
        assert.equal(tab.dirty, false);
    });
});
