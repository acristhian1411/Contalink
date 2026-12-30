import { test, expect } from '@playwright/test';
import { login } from './fixtures/auth.js';

test.describe('Ayuda del formulario de Compras', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    test('inicia en la primera visita, recuerda por usuario y permite relanzar la guía', async ({ page }) => {
        await page.goto('/purchases/create');

        const tour = page.locator('.driver-popover');
        await expect(tour).toBeVisible();
        await expect(tour.locator('.driver-popover-title')).toHaveText('Registrar una compra');
        await expect(page.getByTestId('purchases-form')).toBeVisible();

        const userId = await page.evaluate(() => {
            const props = JSON.parse(
                document.querySelector('script[data-page]').textContent,
            ).props;
            return props.user.id;
        });
        const guideKey = `contalink:help:${userId}:purchases-create:v1`;

        await tour.getByRole('button', { name: 'Siguiente' }).click();
        await expect(tour.locator('.driver-popover-title')).toHaveText('Selecciona el proveedor');
        await page.keyboard.press('Escape');
        await expect(tour).toBeHidden();
        await expect
            .poll(() => page.evaluate((key) => localStorage.getItem(key), guideKey))
            .toBe('1');

        await page.reload();
        await expect(page.locator('.driver-popover')).toBeHidden();
        await page.getByTestId('help-button').click();
        await expect(page.locator('.driver-popover')).toBeVisible();
    });

    test('la guía cabe en móvil y ofrece controles utilizables', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/purchases/create');

        const tour = page.locator('.driver-popover');
        await expect(tour).toBeVisible();
        await expect(page.locator('#logo-sidebar')).toHaveClass(/-translate-x-full/);

        const bounds = await tour.boundingBox();
        expect(bounds.x).toBeGreaterThanOrEqual(0);
        expect(bounds.x + bounds.width).toBeLessThanOrEqual(390);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390);

        await tour.getByRole('button', { name: 'Siguiente' }).click();
        await expect(tour.locator('.driver-popover-title')).toHaveText('Selecciona el proveedor');
        await page.keyboard.press('Escape');
        await expect(tour).toBeHidden();
    });

    test('el selector modal agrega un producto al detalle y recalcula el total sin guardar', async ({ page }) => {
        await page.route('**/products*', (route) =>
            route.fulfill({
                contentType: 'application/json',
                body: JSON.stringify({
                    data: [
                        {
                            id: 9901,
                            product_name: 'Producto controlado E2E',
                            product_desc: 'Producto controlado E2E',
                            product_cost_price: 12500,
                            product_quantity: 4,
                            iva_type_percent: 10,
                        },
                    ],
                }),
            }),
        );
        await page.goto('/purchases/create');
        const tour = page.locator('.driver-popover');
        await expect(tour).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(tour).toBeHidden();

        await page.getByTestId('purchases-add-products').click();
        const dialog = page.getByTestId('dialog-modal');
        await expect(dialog).toBeVisible();
        await dialog.getByRole('button', { name: 'Seleccionar' }).click();
        await expect(
            page.getByTestId('purchases-guide-details').getByText('Producto controlado E2E'),
        ).toBeVisible();
        await expect(page.getByTestId('purchases-guide-total')).toContainText('12.500');

        await dialog.locator('form[method="dialog"] button').click();
        await expect(dialog).toBeHidden();
        await page.getByTestId('purchase-quantity-9901').fill('2');
        await expect(page.getByTestId('purchases-guide-total')).toContainText('25.000');
        await page.getByTestId('purchase-cost-9901').fill('15000');
        await expect(page.getByTestId('purchases-guide-total')).toContainText('30.000');
        await page.getByRole('button', { name: 'Quitar Producto controlado E2E' }).click();
        await expect(page.getByTestId('purchases-guide-details')).toContainText('Todavía no hay productos');
        await expect(page.getByTestId('purchases-guide-total')).toContainText('0');
    });
});
