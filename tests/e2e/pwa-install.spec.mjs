import { expect, test } from '@playwright/test';

test('public landing can launch the browser install prompt', async ({ page }) => {
    await page.goto('/');

    const installButton = page.getByRole('button', { name: 'Pasang aplikasi' });
    await expect(installButton).toBeHidden();

    await page.evaluate(() => {
        const event = new Event('beforeinstallprompt', { cancelable: true });
        Object.defineProperties(event, {
            prompt: { value: async () => {} },
            userChoice: { value: Promise.resolve({ outcome: 'accepted' }) },
        });
        window.dispatchEvent(event);
    });

    await expect(installButton).toBeVisible();
    await installButton.click();
    await expect(page.locator('#pwa-install-status')).toHaveText('Jadwal Harian berhasil dipasang.');
    await expect(installButton).toBeHidden();
});
