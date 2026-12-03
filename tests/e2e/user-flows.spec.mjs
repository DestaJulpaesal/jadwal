import { expect, test } from '@playwright/test';

const email = 'playwright@example.test';
const password = 'Password123!';

test.beforeEach(async ({ page }) => {
    await page.goto('/login');
    await page.getByRole('textbox', { name: 'Email' }).fill(email);
    await page.getByRole('textbox', { name: 'Kata sandi' }).fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL(/\/dashboard$/);
});

test('double-clicking completion creates only one recurring task', async ({ page }) => {
    const serverErrors = [];
    page.on('response', (response) => {
        if (response.status() >= 500) {
            serverErrors.push(response.url());
        }
    });

    await page.goto('/dashboard/tasks');
    const task = page.locator('li').filter({ hasText: 'E2E double-click task' });
    await task.getByRole('button', { name: 'Tandai E2E double-click task selesai' }).dblclick({ delay: 25 });
    await expect(task.getByRole('button', { name: 'Tandai E2E double-click task selesai' })).toHaveAttribute('aria-disabled', 'true');

    await page.reload();
    await expect(page.getByRole('heading', { name: 'E2E double-click task', exact: true })).toHaveCount(2);
    expect(serverErrors).toEqual([]);
});

test('browser back returns to the previous authenticated page', async ({ page }) => {
    await page.goto('/dashboard/calendar');
    await page.goto('/dashboard/tasks');
    await page.goBack();

    await expect(page).toHaveURL(/\/dashboard\/calendar$/);
    await expect(page.getByRole('heading', { name: 'Kalender', level: 1 })).toBeVisible();
});

test('task rows share one action sheet and confirmation dialog', async ({ page }) => {
    await page.goto('/dashboard/tasks');
    const task = page.locator('li').filter({ hasText: 'E2E double-click task' }).first();

    await task.getByRole('button', { name: 'Aksi untuk E2E double-click task' }).click();
    const sheet = page.locator('[data-shared-action-sheet]');
    await expect(sheet).toBeVisible();
    await expect(sheet.locator('[data-bottom-sheet-title]')).toHaveText('Aksi tugas: E2E double-click task');
    await expect(page.locator('[data-shared-action-sheet]')).toHaveCount(1);

    await sheet.getByRole('button', { name: 'Hapus hanya tugas ini' }).click();
    await expect(page.getByRole('heading', { name: 'Hapus tugas ini?' })).toBeVisible();
    await expect(page.locator('[data-shared-confirm-form]')).toHaveCount(1);
    await page.getByRole('button', { name: 'Batal' }).click();
    await page.getByRole('button', { name: 'Tutup' }).click();
    await expect(sheet).toBeHidden();
});

test('theme preview changes immediately and form reset restores the saved theme', async ({ page }) => {
    await page.goto('/settings');
    const theme = page.locator('[data-theme-preview]');
    const root = page.locator('html');

    await theme.selectOption('dark');
    await expect(root).toHaveAttribute('data-color-scheme', 'dark');
    await expect(page.locator('[data-theme-preview-status]')).toContainText('Belum disimpan.');

    await page.locator('form[data-dirty-guard][method="POST"]').evaluate((form) => form.reset());
    await expect(root).toHaveAttribute('data-theme', 'light');
    await expect(root).toHaveAttribute('data-color-scheme', 'light');
});

test('bottom-sheet handle closes an untouched sheet with a downward touch swipe', async ({ page }) => {
    await page.goto('/dashboard/money?section=wallets');
    await page.getByRole('button', { name: 'Tambah dompet' }).click();
    const sheet = page.locator('[data-modal-name="wallet-create"]');
    const handle = sheet.locator('[data-bottom-sheet-handle]');

    await expect(sheet).toBeVisible();
    await handle.dispatchEvent('pointerdown', {
        pointerId: 1,
        pointerType: 'touch',
        clientX: 100,
        clientY: 100,
    });
    await page.locator('body').dispatchEvent('pointerup', {
        pointerId: 1,
        pointerType: 'touch',
        clientX: 105,
        clientY: 180,
    });

    await expect(sheet).toBeHidden();
});

test('wallet presets fill the selected provider and wallet type', async ({ page }) => {
    await page.goto('/dashboard/money?section=wallets');
    await page.getByRole('button', { name: 'Tambah dompet' }).click();
    await page.getByText('Dompet digital', { exact: true }).click();
    const ewalletLogos = page.locator('[data-condition-value="ewallet"] [data-wallet-preset] img');
    await expect(ewalletLogos).toHaveCount(6);
    await expect.poll(() => ewalletLogos.evaluateAll((images) => images.every((image) => (
        image.complete && image.naturalWidth > 0 && new URL(image.currentSrc).origin === location.origin
    )))).toBe(true);

    await page.getByText('Bank', { exact: true }).click();
    const bankLogos = page.locator('[data-condition-value="bank"] [data-wallet-preset] img');
    await expect(bankLogos).toHaveCount(11);
    await expect.poll(() => bankLogos.evaluateAll((images) => images.every((image) => (
        image.complete && image.naturalWidth > 0 && new URL(image.currentSrc).origin === location.origin
    )))).toBe(true);

    await page.getByText('Dompet digital', { exact: true }).click();
    const danaPreset = page.getByRole('button', { name: 'DANA', exact: true });
    await expect(danaPreset.locator('img')).toHaveAttribute('src', /\/images\/wallets\/dana\.png$/);
    await expect(danaPreset.locator('img')).toHaveAttribute('alt', '');
    await danaPreset.click();

    await expect(page.locator('#wallet_name')).toHaveValue('DANA');
    await expect(page.getByRole('radio', { name: 'Dompet digital' })).toBeChecked();
});

test('offline navigation shows the cached offline page', async ({ page, context }) => {
    await page.goto('/dashboard');
    await page.waitForFunction(() => navigator.serviceWorker.controller !== null);
    await context.setOffline(true);
    await page.goto('/dashboard/tasks');

    await expect(page.getByRole('heading', { name: 'Kamu sedang offline' })).toBeVisible();
});

test('receipt scanner works under enforced CSP without WebAssembly eval exceptions', async ({ page }) => {
    const consoleMessages = [];
    page.on('console', (message) => consoleMessages.push(message.text()));
    page.on('pageerror', (error) => consoleMessages.push(error.message));

    await page.goto('/dashboard/money?section=transactions&create=transaction');
    await page.getByText('Scan struk (opsional)', { exact: true }).click();
    const scanner = page.locator('[data-receipt-scan]');
    await expect(scanner).toBeVisible();

    const imageDataUrl = await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        canvas.width = 600;
        canvas.height = 180;
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.fillStyle = '#000';
        context.font = '32px sans-serif';
        context.fillText('TOKO UJI  TOTAL 10000', 12, 90);

        return canvas.toDataURL('image/png');
    });
    const image = Buffer.from(imageDataUrl.split(',')[1], 'base64');
    await scanner.locator('[data-receipt-input="camera"]').setInputFiles({
        name: 'synthetic-receipt.png',
        mimeType: 'image/png',
        buffer: image,
    });

    const status = scanner.locator('[data-receipt-status]');
    await expect(status).toContainText(/gagal|cocok|terbaca|mencurigakan|ditemukan/i, { timeout: 60_000 });
    await expect(status).toContainText(/Nominal terbaca|cocok/i);
    await expect(scanner.locator('xpath=ancestor::form').locator('[name="amount"]')).not.toHaveValue('');
    expect(consoleMessages.join('\n')).not.toMatch(/Refused to compile or instantiate WebAssembly/i);
});
