import { test, expect } from '@playwright/test';
import { login } from './fixtures/auth.js';

test.describe('Depositos', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    test('la pagina del deposito muestra el boton de imprimir PDF', async ({ page }) => {
        await page.goto('/deposits/2');

        await expect(page.getByRole('heading', { name: 'Stock del depósito' })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Imprimir PDF' })).toBeVisible();
    });

    test('el endpoint del reporte devuelve un PDF', async ({ page }) => {
        const response = await page.request.get('/deposits/2/stock/pdf');

        expect(response.status()).toBe(200);
        expect(response.headers()['content-type']).toBe('application/pdf');
        expect(response.headers()['content-disposition']).toContain('stock_deposito_2.pdf');
    });

    test('el PDF contiene el stock del deposito', async ({ page }) => {
        const response = await page.request.get('/deposits/2/stock/pdf');
        const body = await response.body();

        // response()->stream() antepone las cabeceras HTTP al cuerpo del PDF.
        const pdf = body.subarray(body.indexOf('%PDF'));

        expect(pdf.subarray(0, 8).toString()).toContain('%PDF-');
        expect(pdf.length).toBeGreaterThan(1000);
    });

    test('un deposito inexistente responde con error', async ({ page }) => {
        const response = await page.request.get('/deposits/999999/stock/pdf');

        // El controller captura la excepcion y responde un error JSON.
        expect(response.status()).toBe(500);
        expect(response.headers()['content-type']).toContain('application/json');
    });
});

test.describe('Ajuste de stock', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
        await page.goto('/deposits/2');
    });

    test('el modo edicion convierte la cantidad en un campo editable por fila', async ({ page }) => {
        await expect(page.getByRole('button', { name: 'Ajustar stock' })).toBeVisible();

        await page.getByRole('button', { name: 'Ajustar stock' }).click();

        const inputs = page.locator('input[type="number"]');
        await expect(inputs).toHaveCount(54);
        await expect(page.getByRole('button', { name: /^Guardar Cantidad de/ })).toHaveCount(54);
    });

    test('el boton guardar todo cuenta las filas modificadas', async ({ page }) => {
        await page.getByRole('button', { name: 'Ajustar stock' }).click();

        const saveAll = page.getByRole('button', { name: /Guardar todo/ });
        await expect(saveAll).toHaveText('Guardar todo (0)');
        await expect(saveAll).toBeDisabled();

        const first = page.locator('input[type="number"]').nth(20);
        await first.fill('123');
        await first.blur();

        await expect(saveAll).toHaveText('Guardar todo (1)');
        await expect(saveAll).toBeEnabled();
    });

    test('guardar una fila persiste la cantidad', async ({ page }) => {
        await page.getByRole('button', { name: 'Ajustar stock' }).click();

        // Cada test usa una fila distinta para no chocar con los demas.
        const first = page.locator('input[type="number"]').nth(2);
        const original = await first.inputValue();

        const nueva = String(Number(original) + 5);
        await first.fill(nueva);
        await first.blur();

        await page.getByRole('button', { name: /^Guardar Cantidad de/ }).nth(2).click();

        // El servidor responde 200 y la tabla se recarga con el valor nuevo.
        await expect(page.getByRole('button', { name: /Guardar todo \(0\)/ })).toBeVisible();
        await expect(page.locator('input[type="number"]').nth(2)).toHaveValue(nueva);
    });

    test('guardar todo persiste varias filas a la vez', async ({ page }) => {
        await page.getByRole('button', { name: 'Ajustar stock' }).click();

        const inputs = page.locator('input[type="number"]');
        const originales = [await inputs.nth(10).inputValue(), await inputs.nth(11).inputValue()];
        const nuevos = [String(Number(originales[0]) + 3), String(Number(originales[1]) + 7)];

        await inputs.nth(10).fill(nuevos[0]);
        await inputs.nth(10).blur();
        await inputs.nth(11).fill(nuevos[1]);
        await inputs.nth(11).blur();

        await expect(page.getByRole('button', { name: /Guardar todo \(2\)/ })).toBeVisible();

        await page.getByRole('button', { name: /Guardar todo/ }).click();

        await expect(page.getByRole('button', { name: /Guardar todo \(0\)/ })).toBeVisible();
        await expect(page.locator('input[type="number"]').nth(10)).toHaveValue(nuevos[0]);
        await expect(page.locator('input[type="number"]').nth(11)).toHaveValue(nuevos[1]);
    });

    test('una cantidad invalida muestra el error en esa fila', async ({ page }) => {
        await page.getByRole('button', { name: 'Ajustar stock' }).click();

        // Se busca una fila cuya unidad no permite decimales.
        const inputs = page.locator('input[type="number"]');
        const total = await inputs.count();
        let indice = -1;
        for (let i = 0; i < total; i++) {
            if ((await inputs.nth(i).getAttribute('step')) === '1') {
                indice = i;
                break;
            }
        }
        expect(indice).toBeGreaterThanOrEqual(0);

        const input = inputs.nth(indice);
        await input.fill('1.5');
        await input.blur();

        await page.getByRole('button', { name: /^Guardar Cantidad de/ }).nth(indice).click();

        await expect(page.getByText(/no permite decimales/i)).toBeVisible();
    });

    test('se puede dejar un producto en cantidad cero', async ({ page }) => {
        await page.getByRole('button', { name: 'Ajustar stock' }).click();

        const target = page.locator('input[type="number"]').nth(14);
        await target.fill('0');
        await target.blur();

        await page.getByRole('button', { name: /^Guardar Cantidad de/ }).nth(14).click();

        await expect(page.getByRole('button', { name: /Guardar todo \(0\)/ })).toBeVisible();
        await expect(page.locator('input[type="number"]').nth(14)).toHaveValue('0');
    });

    test('cancelar sale del modo edicion', async ({ page }) => {
        await page.getByRole('button', { name: 'Ajustar stock' }).click();
        await expect(page.locator('input[type="number"]')).toHaveCount(54);

        await page.getByRole('button', { name: 'Cancelar' }).click();

        await expect(page.locator('input[type="number"]')).toHaveCount(0);
        await expect(page.getByRole('button', { name: 'Ajustar stock' })).toBeVisible();
    });
});
