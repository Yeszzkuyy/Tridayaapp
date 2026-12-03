import assert from 'node:assert/strict';
import test from 'node:test';
import { isAuthPath, tabIdFromPath } from '../../resources/js/workspace-tabs.js';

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
