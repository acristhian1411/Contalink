import { test, expect } from '@playwright/test';
import { login } from './fixtures/auth.js';

test.describe('Transferencias de stock', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    // Los resultados del buscador viven en el listbox del combobox.
    const resultados = (page) => page.getByRole('listbox').getByRole('option');

    test('el buscador de productos filtra y agrega una fila a la tabla', async ({ page }) => {
        await page.goto('/transfers/create');

        const buscador = page.locator('#transfer-product');
        await expect(buscador).toBeVisible();

        // La tabla arranca vacía.
        await expect(page.getByText('Todavía no hay productos')).toBeVisible();

        await buscador.fill('tomate');

        // El desplegable muestra resultados.
        const opciones = resultados(page);
        await expect(opciones.first()).toBeVisible();
        await expect(opciones.first()).toContainText('Tomate Perita');

        // Al elegir, se agrega una fila y el buscador se limpia.
        await opciones.first().click();

        await expect(page.getByRole('cell', { name: 'Tomate Perita 1 kg', exact: true })).toBeVisible();
        await expect(buscador).toHaveValue('');
        await expect(page.getByText('Todavía no hay productos')).toHaveCount(0);
    });

    test('buscar por un codigo de barras parcial encuentra el producto', async ({ page }) => {
        await page.goto('/transfers/create');

        const buscador = page.locator('#transfer-product');
        await buscador.fill('700533');

        const opciones = resultados(page);
        await expect(opciones.first()).toBeVisible();
        await expect(opciones.first()).toContainText('Tomate Perita');
    });

    test('un termino sin resultados avisa que no hay coincidencias', async ({ page }) => {
        await page.goto('/transfers/create');

        const buscador = page.locator('#transfer-product');
        await buscador.fill('zzz-producto-inexistente-zzz');

        await expect(page.getByText('Sin resultados para esa búsqueda')).toBeVisible();
    });

    test('elegir el mismo producto dos veces suma la cantidad', async ({ page }) => {
        await page.goto('/transfers/create');

        const buscador = page.locator('#transfer-product');

        await buscador.fill('tomate');
        await resultados(page).first().click();
        await expect(page.getByRole('cell', { name: 'Tomate Perita 1 kg', exact: true })).toBeVisible();

        await buscador.fill('tomate');
        await resultados(page).first().click();

        // Una sola fila, con cantidad 2.
        await expect(page.getByRole('row', { name: /Tomate Perita/ })).toHaveCount(1);
        await expect(page.getByLabel('Cantidad de Tomate Perita 1 kg')).toHaveValue('2');
    });

    test('quitar un producto lo saca de la tabla', async ({ page }) => {
        await page.goto('/transfers/create');

        const buscador = page.locator('#transfer-product');
        await buscador.fill('tomate');
        await resultados(page).first().click();
        await expect(page.getByRole('cell', { name: 'Tomate Perita 1 kg', exact: true })).toBeVisible();

        await page.getByRole('button', { name: 'Quitar Tomate Perita 1 kg' }).click();

        await expect(page.getByRole('cell', { name: 'Tomate Perita 1 kg', exact: true })).toHaveCount(0);
        await expect(page.getByText('Todavía no hay productos')).toBeVisible();
    });

    test('guardar sin productos muestra el error', async ({ page }) => {
        await page.goto('/transfers/create');

        // Con origen y destino cargados, la validacion del navegador deja
        // llegar el submit y se ve el error de "sin productos".
        await page.locator('#transfer-origin').selectOption({ label: 'Local' });
        await page.locator('#transfer-destiny').selectOption({ label: 'Camion 1' });

        await page.getByRole('button', { name: 'Guardar transferencia' }).click();

        await expect(page.getByText('Agregue al menos un producto con cantidad')).toBeVisible();
    });
});

test.describe('PDF de transferencias', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    // Crea una transferencia y devuelve su id. La base de E2E no trae
    // transferencias sembradas y es compartida entre tests, asi que el test
    // se arma la suya: primero asegura el stock del origen y despues transfiere.
    //
    // Usa los depositos 1 y 3 (no el 2), porque el deposito 2 lo manipulan los
    // tests de ajuste de stock y los dos suites corren en paralelo.
    async function createTransfer(page) {
        await page.goto('/transfers/create');
        const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
        const headers = { 'X-CSRF-TOKEN': token };

        // El deposito 1 puede haberse quedado sin stock por otros tests.
        const stock = await page.request.put('/deposits/1/stock', {
            headers,
            data: { product_id: 4, dp_quantity: 1000 },
        });
        expect(stock.status()).toBe(200);

        const response = await page.request.post('/transfers', {
            headers,
            data: {
                origin_id: 1,
                destiny_id: 3,
                t_transfer_date: new Date().toISOString().slice(0, 10),
                transfer_details: [{ product_id: 4, td_qty: 5 }],
            },
        });
        expect(response.status()).toBe(201);
        return (await response.json()).data.id;
    }

    test('el PDF de una transferencia se descarga sin mandarlo al login', async ({ page }) => {
        const id = await createTransfer(page);

        const response = await page.request.get(`/transfers/${id}/pdf`);

        expect(response.status()).toBe(200);
        expect(response.headers()['content-type']).toContain('application/pdf');
        expect(response.url()).not.toContain('/login');
    });

    test('el PDF del reporte de despachos se descarga sin mandarlo al login', async ({ page }) => {
        const response = await page.request.get('/transfers/report/dispatched/pdf?from_view=false');

        expect(response.status()).toBe(200);
        expect(response.headers()['content-type']).toContain('application/pdf');
        expect(response.url()).not.toContain('/login');
    });

    test('el PDF se genera con contenido', async ({ page }) => {
        const id = await createTransfer(page);

        const response = await page.request.get(`/transfers/${id}/pdf`);
        const body = await response.body();

        // response()->stream() antepone las cabeceras HTTP al cuerpo del PDF.
        const pdf = body.subarray(body.indexOf('%PDF'));

        expect(pdf.subarray(0, 8).toString()).toContain('%PDF-');
        expect(pdf.length).toBeGreaterThan(1000);
    });
});

