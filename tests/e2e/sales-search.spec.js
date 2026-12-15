import { test, expect } from '@playwright/test';
import { login } from './fixtures/auth.js';

test.describe('Ventas - buscador de productos', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    // Los resultados del buscador viven en el listbox del combobox.
    const resultados = (page) => page.getByRole('listbox').getByRole('option');

    test('el buscador filtra y agrega el producto a la venta', async ({ page }) => {
        await page.goto('/sales/create');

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
        await page.goto('/sales/create');

        const buscador = page.locator('#sale-product');
        await buscador.fill('700533');

        const opciones = resultados(page);
        await expect(opciones.first()).toBeVisible();
        await expect(opciones.first()).toContainText('Tomate Perita');
    });

    test('un termino sin resultados avisa que no hay coincidencias', async ({ page }) => {
        await page.goto('/sales/create');

        await page.locator('#sale-product').fill('zzz-producto-inexistente-zzz');

        await expect(page.getByText('Sin resultados para esa búsqueda')).toBeVisible();
    });

    test('la tecla F2 enfoca el buscador de productos', async ({ page }) => {
        await page.goto('/sales/create');

        // Se desenfoca el input para comprobar que F2 lo vuelve a enfocar.
        await page.locator('#sale-client').focus();

        await page.keyboard.press('F2');

        await expect(page.locator('#sale-product')).toBeFocused();
    });
});
