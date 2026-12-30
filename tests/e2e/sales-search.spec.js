import { test, expect } from '@playwright/test';
import { login } from './fixtures/auth.js';

async function openSalesForm(page) {
    await page.goto('/sales/create');
    const tour = page.locator('.driver-popover');
    await expect(tour).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(tour).toBeHidden();
}

test.describe('Ventas - buscador de productos', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    // Los resultados del buscador viven en el listbox del combobox.
    const resultados = (page) => page.getByRole('listbox').getByRole('option');

    test('el buscador filtra y agrega el producto a la venta', async ({ page }) => {
        await openSalesForm(page);

        const buscador = page.locator('#sale-product');
        await expect(buscador).toBeVisible();

        await buscador.fill('tomate');

        const opciones = resultados(page);
        await expect(opciones.first()).toBeVisible();
        await expect(opciones.first()).toContainText('Tomate Perita');

        await opciones.first().click();

        // Aparece en la tabla de la venta.
        await expect(page.getByRole('cell', { name: 'Tomate Perita 1 kg Kilogramo' })).toBeVisible();
        await expect(buscador).toHaveValue('');
    });

    test('buscar por un codigo de barras parcial encuentra el producto', async ({ page }) => {
        await openSalesForm(page);

        const buscador = page.locator('#sale-product');
        await buscador.fill('700533');

        const opciones = resultados(page);
        await expect(opciones.first()).toBeVisible();
        await expect(opciones.first()).toContainText('Tomate Perita');
    });

    test('un termino sin resultados avisa que no hay coincidencias', async ({ page }) => {
        await openSalesForm(page);

        await page.locator('#sale-product').fill('zzz-producto-inexistente-zzz');

        await expect(page.getByText('Sin resultados para esa búsqueda')).toBeVisible();
    });

    test('la tecla F2 enfoca el buscador de productos', async ({ page }) => {
        await openSalesForm(page);

        // Se desenfoca el input para comprobar que F2 lo vuelve a enfocar.
        await page.locator('#sale-client').focus();

        await page.keyboard.press('F2');

        await expect(page.locator('#sale-product')).toBeFocused();
    });

    test('el buscador de cliente permite recorrer, elegir y cerrar resultados con teclado', async ({ page }) => {
        await page.route('**/persons/search?**', async (route) => {
            const url = new URL(route.request().url());
            if (url.searchParams.get('type') !== '2') return route.continue();
            await route.fulfill({
                contentType: 'application/json',
                body: JSON.stringify({
                    data: [
                        { id: 901, person_corpname: 'Cliente Alfa', person_ruc: '800001' },
                        { id: 902, person_corpname: 'Cliente Beta', person_ruc: '800002' },
                    ],
                }),
            });
        });
        await openSalesForm(page);

        const client = page.locator('#sale-client');
        await client.fill('cliente');
        const options = page.getByRole('listbox', { name: 'Resultados de clientes' }).getByRole('option');
        await expect(options).toHaveCount(2);

        await client.press('ArrowDown');
        await expect(options.nth(0)).toHaveAttribute('aria-selected', 'true');
        await client.press('ArrowDown');
        await expect(options.nth(1)).toHaveAttribute('aria-selected', 'true');
        await client.press('ArrowUp');
        await expect(options.nth(0)).toHaveAttribute('aria-selected', 'true');
        await client.press('Escape');
        await expect(page.getByRole('listbox', { name: 'Resultados de clientes' })).toBeHidden();

        await client.press('ArrowDown');
        await client.press('Enter');
        await expect(client).toHaveValue('Cliente Alfa');
    });

    test('el alta de cliente abre un modal sin formularios anidados', async ({ page }) => {
        await page.route('**/countries*', (route) =>
            route.fulfill({ contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
        );
        await page.route('**/cities*', (route) =>
            route.fulfill({ contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
        );
        await openSalesForm(page);
        await page.getByRole('button', { name: 'Crear cliente' }).click();

        const dialog = page.getByTestId('dialog-modal');
        await expect(dialog).toBeVisible();
        await expect(dialog.locator('form form')).toHaveCount(0);
        await dialog.locator('form[method="dialog"] button').click();
        await expect(dialog).toBeHidden();
    });

    test('seleccionar tipo de pago muestra sus datos y actualiza el selector', async ({ page }) => {
        await openSalesForm(page);
        await expect(page.locator('footer strong.tabular-nums')).toHaveText('0');

        const paymentSelector = page.locator('[name="paymentTypes"]');
        const button = paymentSelector.getByRole('button');
        await expect(button).toContainText('Seleccione los tipos de pago');
        await button.click();

        const firstOption = paymentSelector.locator('label').first();
        const optionLabel = (await firstOption.innerText()).trim();
        await firstOption.locator('input[type="checkbox"]').check();

        await expect(button).toContainText(optionLabel);
        await expect(page.locator('input[id^="payment-"]')).toHaveCount(1);
    });

    test('el selector de pagos compartido conserva agregar y quitar en Compras', async ({ page }) => {
        await page.goto('/purchases/create');
        const tour = page.locator('.driver-popover');
        await expect(tour).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(tour).toBeHidden();

        const selector = page.locator('[name="paymentTypes"]');
        const button = selector.getByRole('button');
        await button.click();

        const option = selector.locator('label').first();
        const label = (await option.innerText()).trim();
        const checkbox = option.locator('input[type="checkbox"]');
        await checkbox.check();
        await expect(button).toContainText(label);
        await checkbox.uncheck();
        await expect(button).toContainText('Seleccione los tipos de pago');
    });
});
