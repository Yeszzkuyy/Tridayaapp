import fs from 'node:fs';
import path from 'node:path';
import { expect, test, type FrameLocator, type Page } from '@playwright/test';

const authFile = path.resolve('tests/e2e/auth.json');
const STEP_TIMEOUT = 30_000;
const RED_ERROR_SELECTOR =
    'p.text-rose-500, p.text-rose-600, p.text-red-500, p.text-red-600, ' +
    'div.bg-rose-50, div.bg-rose-950\\/40, div.bg-red-50, ' +
    '.glide-select-error:not([hidden]), [role="alert"]';
const UNIT_OPTIONS = ['SET', 'PCS', 'LOT', 'UNIT', 'ROLL'];

test.use({
    storageState: authFile,
    actionTimeout: STEP_TIMEOUT,
    navigationTimeout: STEP_TIMEOUT,
});
test.setTimeout(120_000);

async function getActiveWorkspaceFrame(page: Page): Promise<FrameLocator> {
    const iframe = page.locator('iframe[data-workspace-frame]:visible').last();
    await expect(iframe).toBeVisible({ timeout: STEP_TIMEOUT });
    return iframe.contentFrame();
}

async function openCreateQuotation(page: Page): Promise<FrameLocator> {
    await page.goto('/sales/proposals/create', { waitUntil: 'domcontentloaded' });

    if (page.url().includes('/login')) {
        throw new Error('Sesi login tidak valid. Jalankan dulu tests/e2e/save-auth.spec.ts.');
    }

    const frame = await getActiveWorkspaceFrame(page);
    const heading = frame.getByRole('heading', { name: 'Create Quotation' }).first();
    await expect(heading).toBeVisible({ timeout: STEP_TIMEOUT });

    // Halaman pemilih lead: buka baris lead pertama (link ada di dalam iframe tab).
    if ((await frame.locator('input[name="items[0][unit]"]').count()) === 0) {
        const firstLeadLink = frame.locator('a[href*="lead_id="]').first();
        await expect(firstLeadLink).toBeVisible({ timeout: STEP_TIMEOUT });
        await firstLeadLink.click();
        await frame.locator('input[name="items[0][unit]"]').waitFor({
            state: 'attached',
            timeout: STEP_TIMEOUT,
        });
    }

    return frame;
}

async function visibleRedErrors(frame: FrameLocator): Promise<string[]> {
    const main = (await frame.locator('main').count()) > 0
        ? frame.locator('main')
        : frame.locator('body');
    const errorNodes = main.locator(RED_ERROR_SELECTOR);
    const messages: string[] = [];
    const count = await errorNodes.count();

    for (let i = 0; i < count; i++) {
        const node = errorNodes.nth(i);

        if (await node.isVisible()) {
            const text = (await node.innerText()).trim();
            if (text !== '') {
                messages.push(text);
            }
        }
    }

    return messages;
}

test('Create Quotation: dropdown Unit valid, isi data dummy, Save tanpa error merah', async ({ page }) => {
    expect(fs.existsSync(authFile), 'tests/e2e/auth.json belum ada. Jalankan save-auth dulu.').toBeTruthy();

    const frame = await openCreateQuotation(page);

    const unitHidden = frame.locator('input[name="items[0][unit]"]');
    await expect(unitHidden).toHaveCount(1);

    // Verifikasi dropdown Unit memakai komponen glide-select (bukan input bebas).
    const unitRoot = unitHidden.locator('xpath=ancestor::div[contains(@class,"glide-select-root")]');
    const trigger = unitRoot.locator('button.glide-select__trigger');
    await expect(trigger).toBeVisible({ timeout: STEP_TIMEOUT });

    await trigger.click();

    const openMenu = frame.locator('.glide-select__menu[data-state="open"]').last();
    await expect(openMenu).toBeVisible({ timeout: STEP_TIMEOUT });

    const optionNames = (await openMenu.locator('.glide-select__name').allTextContents())
        .map((text) => text.trim())
        .filter(Boolean);

    expect(optionNames).toEqual(UNIT_OPTIONS);

    // Pilih salah satu opsi dari dropdown.
    await openMenu.locator('.glide-select__option').filter({ hasText: /^SET$/ }).click();
    await expect(unitHidden).toHaveValue('SET');

    // Isi data dummy minimal.
    const customerInput = frame.locator('input[name="customer"]').first();
    await customerInput.fill('E2E Dummy Customer');

    const descriptionInput = frame.locator('textarea[name="project_description"]');
    if ((await descriptionInput.count()) > 0) {
        await descriptionInput.fill('E2E Smoke Test Quotation');
    }

    const itemDescription = frame
        .locator('textarea[name="items[0][description]"], input[name="items[0][description]"]')
        .first();
    await itemDescription.fill('E2E Dummy Item');

    const quantityInput = frame.locator('input[name="items[0][quantity]"]');
    if ((await quantityInput.count()) > 0) {
        await quantityInput.fill('1');
    }

    const priceInput = frame.locator('input[name="items[0][unit_price]"]');
    if ((await priceInput.count()) > 0) {
        await priceInput.fill('1000');
    }

    // Klik Save di dalam iframe tab workspace.
    const saveButton = frame.getByRole('button', { name: /^Save( Quotation)?$/i }).first();
    await expect(saveButton).toBeVisible({ timeout: STEP_TIMEOUT });
    await saveButton.click();

    // Tunggu iframe pindah ke halaman detail quotation (sukses) atau menampilkan error merah.
    const outcome = await page
        .waitForFunction(
            (selector) => {
                const frames = Array.from(document.querySelectorAll('iframe[data-workspace-frame]')).filter((el) => {
                    const rect = el.getBoundingClientRect();
                    return rect.width > 0 && rect.height > 0;
                });
                const iframe = frames[frames.length - 1];

                if (!iframe) {
                    return false;
                }

                try {
                    const win = (iframe as HTMLIFrameElement).contentWindow;
                    const doc = (iframe as HTMLIFrameElement).contentDocument;

                    if (!win || !doc) {
                        return false;
                    }

                    const pathName = win.location.pathname;

                    if (
                        !pathName.includes('/sales/proposals/create') &&
                        !pathName.includes('/inside-sales/quotations/create')
                    ) {
                        return 'saved';
                    }

                    const hasVisibleError = Array.from(doc.querySelectorAll(selector)).some((el) => {
                        const node = el as HTMLElement;
                        const style = win.getComputedStyle(node);
                        return (
                            node.offsetParent !== null &&
                            style.display !== 'none' &&
                            style.visibility !== 'hidden' &&
                            (node.innerText || '').trim() !== ''
                        );
                    });

                    return hasVisibleError ? 'error' : false;
                } catch {
                    return false;
                }
            },
            RED_ERROR_SELECTOR,
            { timeout: STEP_TIMEOUT },
        )
        .then((handle) => handle.jsonValue())
        .catch(() => 'timeout');

    await page.waitForTimeout(1000);

    const redErrors = await visibleRedErrors(frame);
    expect(redErrors, `Ada error merah di layar:\n- ${redErrors.join('\n- ')}`).toEqual([]);
    expect(outcome, 'Save tidak mengarah ke halaman detail quotation.').not.toBe('timeout');
    expect(outcome, 'Save memunculkan error merah di layar.').not.toBe('error');
    expect(outcome).toBe('saved');
});
