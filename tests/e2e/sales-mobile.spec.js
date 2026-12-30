import { test, expect } from '@playwright/test';
import { login } from './fixtures/auth.js';

test.describe('Ventas - uso móvil', () => {
    test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    async function openSalesForm(page) {
        await page.goto('/sales/create');
        const tour = page.locator('.driver-popover');
        await expect(tour).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(tour).toBeHidden();
    }

    async function mockProductSearch(page) {
        await page.route('**/products/search?**', (route) =>
            route.fulfill({
                contentType: 'application/json',
                body: JSON.stringify({
                    data: [{
                        id: 901,
                        product_name: 'Producto móvil',
                        product_quantity: 8,
                        product_selling_price: 12500,
                        iva_type_percent: 10,
                        allows_decimals: false,
                        unit_name: 'Unidad',
                    }],
                }),
            }),
        );
    }

    test('el menú móvil abre, cierra con Escape y cierra al navegar', async ({ page }) => {
        await openSalesForm(page);
        const toggle = page.getByTestId('sidebar-toggle');
        const backdrop = page.getByTestId('sidebar-backdrop');
        const sidebar = page.locator('aside[aria-label="Sidebar"]');

        await expect(backdrop).toHaveCount(0);
        await toggle.click();
        await expect(sidebar).toBeInViewport();
        await expect.poll(() =>
            sidebar.evaluate((element) => Math.round(element.getBoundingClientRect().left)),
        ).toBe(0);
        await expect(backdrop).toBeVisible();
        await expect(toggle).toHaveAttribute('aria-expanded', 'true');

        await backdrop.click({ position: { x: 350, y: 400 } });
        await expect(backdrop).toHaveCount(0);
        await expect(toggle).toBeFocused();

        await toggle.click();
        await page.keyboard.press('Escape');
        await expect(backdrop).toHaveCount(0);
        await expect(toggle).toBeFocused();

        await toggle.click();
        await page.getByRole('button', { name: 'Inicio' }).click();
        await expect(page).toHaveURL(/\/dashboard$/);
        await expect(page.getByTestId('sidebar-backdrop')).toHaveCount(0);
    });

    test('mantiene la búsqueda táctil y permite editar y quitar el producto en bloques', async ({ page }) => {
        await mockProductSearch(page);
        await openSalesForm(page);

        const search = page.locator('#sale-product');
        await search.fill('Producto móvil');
        const option = page.getByRole('listbox', { name: 'Resultados de productos' }).getByRole('option');
        await expect(option).toBeVisible();
        await option.tap();

        const quantity = page.getByRole('spinbutton', { name: 'Cantidad de Producto móvil' });
        const price = page.getByRole('spinbutton', { name: 'Precio unitario de Producto móvil' });
        await expect(quantity).toBeVisible();
        await quantity.fill('2');
        await price.fill('15000');
        await expect(page.getByTestId('sales-guide-totals')).toContainText('30.000');
        const paymentSelector = page.locator('[name="paymentTypes"]');
        await paymentSelector.getByRole('button').tap();
        await paymentSelector.locator('label').first().locator('input[type="checkbox"]').check();
        await expect(page.locator('input[id^="payment-"]').first()).toBeVisible();

        for (const width of [320, 360, 390, 640, 768, 1023, 1024]) {
            await page.setViewportSize({ width, height: 844 });
            await expect.poll(() =>
                page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth),
            ).toBe(true);
        }

        await page.getByRole('button', { name: 'Quitar Producto móvil' }).tap();
        await expect(page.getByText('Todavía no hay productos')).toBeVisible();
    });

    test('el buscador conserva selección por teclado en móvil', async ({ page }) => {
        await mockProductSearch(page);
        await openSalesForm(page);

        const search = page.locator('#sale-product');
        await search.fill('Producto móvil');
        await expect(page.getByRole('option', { name: /Producto móvil/ })).toBeVisible();
        await search.press('ArrowDown');
        await search.press('Enter');

        await expect(page.getByRole('spinbutton', { name: 'Cantidad de Producto móvil' })).toBeVisible();
        await expect(search).toHaveValue('');
    });

    test('el formulario del modal Agregar conserva el layout responsive', async ({ page }) => {
        await page.goto('/sales');
        await page.getByRole('button', { name: 'Agregar' }).tap();

        const dialog = page.getByTestId('dialog-modal');
        await expect(dialog).toBeVisible();
        await expect(dialog.locator('#sale-product')).toBeVisible();
        await expect.poll(() =>
            page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth),
        ).toBe(true);
    });
});
