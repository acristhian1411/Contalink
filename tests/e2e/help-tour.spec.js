import { test, expect } from '@playwright/test';
import { login } from './fixtures/auth.js';

test.describe('Ayudas guiadas', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    test('inicia la guía en la primera visita, recuerda por usuario y permite relanzarla', async ({ page }) => {
        await page.goto('/sales/create');

        const tour = page.locator('.driver-popover');
        await expect(tour).toBeVisible();
        await expect(tour.locator('.driver-popover-title')).toHaveText('Registrar una venta');
        await expect(tour.getByRole('button', { name: 'Siguiente' })).toBeVisible();

        const userId = await page.evaluate(() => {
            const props = JSON.parse(
                document.querySelector('script[data-page]').textContent,
            ).props;
            return props.user.id;
        });
        const currentUserKey = `contalink:help:${userId}:sales-create:v1`;
        const otherUserKey = `contalink:help:other-user:sales-create:v1`;

        await page.evaluate((key) => localStorage.setItem(key, '1'), otherUserKey);
        await page.keyboard.press('Escape');
        await expect(tour).toBeHidden();
        await expect
            .poll(() =>
                page.evaluate((key) => localStorage.getItem(key), currentUserKey),
            )
            .toBe('1');

        await page.reload();
        await expect(page.locator('.driver-popover')).toBeHidden();

        await page.getByTestId('help-button').click();
        await expect(page.locator('.driver-popover')).toBeVisible();
    });

    test('Ayuda muestra respuesta en páginas vacías y permite iniciar manualmente desde el modal', async ({ page }) => {
        await page.goto('/dashboard');
        await page.getByTestId('help-button').click();
        await expect(page.getByTestId('help-message')).toHaveText(
            'No hay ayudas disponibles para esta página.',
        );

        await page.goto('/sales');
        await page.getByRole('button', { name: 'Agregar' }).click();
        const form = page.getByTestId('sales-guide-heading');
        await expect(form).toBeVisible();
        await expect(page.locator('.driver-popover')).toBeHidden();

        await page.getByTestId('help-button-modal').click();
        await expect(page.locator('.driver-popover')).toBeVisible();
        await page.getByRole('button', { name: 'Cerrar recorrido' }).click();
        await expect(page.locator('.driver-popover')).toBeHidden();
        await page.getByTestId('dialog-modal').getByRole('button', { name: 'Cancelar venta' }).click();
        await expect(page.getByTestId('sales-guide-heading')).toBeHidden();

        await page.getByTestId('help-button').click();
        await expect(page.getByTestId('help-message')).toHaveText(
            'No hay ayudas disponibles para esta página.',
        );
    });

    test('otra marca de usuario no suprime el inicio automático del usuario actual', async ({ page }) => {
        await page.reload();
        const userId = await page.evaluate(() => {
            const props = JSON.parse(
                document.querySelector('script[data-page]').textContent,
            ).props;
            return props.user.id;
        });
        await page.evaluate(
            (key) => localStorage.setItem(key, '1'),
            'contalink:help:another-user:sales-create:v1',
        );

        await page.goto('/sales/create');
        const tour = page.locator('.driver-popover');
        await expect(tour).toBeVisible();
        await page.keyboard.press('Escape');
        await expect
            .poll(() =>
                page.evaluate(
                    (key) => localStorage.getItem(key),
                    `contalink:help:${userId}:sales-create:v1`,
                ),
            )
            .toBe('1');
    });

    test('el recorrido cabe en móvil y se puede avanzar y retroceder', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/sales/create');

        const tour = page.locator('.driver-popover');
        await expect(tour).toBeVisible();
        await expect(page.locator('#logo-sidebar')).toHaveClass(/-translate-x-full/);
        await expect.poll(() => tour.evaluate((element) => getComputedStyle(element).opacity)).toBe('1');
        const bounds = await tour.boundingBox();
        expect(bounds.x).toBeGreaterThanOrEqual(0);
        expect(bounds.x + bounds.width).toBeLessThanOrEqual(390);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390);

        await tour.getByRole('button', { name: 'Siguiente' }).click();
        await expect(tour.locator('.driver-popover-title')).toHaveText('Selecciona el cliente');
        await tour.getByRole('button', { name: 'Anterior' }).click();
        await expect(tour.locator('.driver-popover-title')).toHaveText('Registrar una venta');
        await page.keyboard.press('Escape');
        await expect(tour).toBeHidden();
    });
});
