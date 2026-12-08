import assert from 'node:assert/strict';
import test from 'node:test';
import { isAuthPath, broadcastTabChanged, sameWorkspaceUrl, tabIdFromPath } from '../../resources/js/workspace-tabs.js';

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
