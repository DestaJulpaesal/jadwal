import { expect, test } from '@playwright/test';

test('landing footer opens public help and contact pages', async ({ page }) => {
    await page.goto('/');

    await expect(page.getByRole('link', { name: 'Kebijakan privasi' })).toHaveAttribute('href', /\/kebijakan-privasi$/);
    await expect(page.getByRole('link', { name: 'Syarat penggunaan' })).toHaveAttribute('href', /\/syarat-penggunaan$/);
    await expect(page.getByRole('link', { name: 'Kontak' })).toHaveAttribute('href', /\/kontak$/);

    await page.getByRole('link', { name: 'Bantuan & FAQ' }).click();
    await expect(page).toHaveURL(/\/bantuan$/);
    await expect(page.getByRole('heading', { name: 'Bantuan & FAQ', level: 1 })).toBeVisible();

    await page.getByRole('link', { name: 'Kontak' }).last().click();
    await expect(page).toHaveURL(/\/kontak$/);
    await expect(page.locator('a[href^="mailto:"]')).toBeVisible();
});
