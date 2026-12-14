import { test, expect } from '@playwright/test';
import { login } from './fixtures/auth.js';

// Rutas del sidebar (resources/js/components/Commons/MenuItems.js) y su titulo
// visible en la pagina (resources/js/Pages/*/index.svelte).
const MODULES = [
    { path: '/countries', title: 'Paises' },
    { path: '/states', title: 'Departamentos' },
    { path: '/cities', title: 'Ciudades' },
    { path: '/till-types', title: 'Tipos de Caja' },
    { path: '/payment-types', title: 'Tipos de pago' },
    { path: '/contact-types', title: 'Tipo de Contactos' },
    { path: '/measurement-units', title: 'Unidades de medida' },
    { path: '/categories', title: 'Categorias' },
    { path: '/brands', title: 'Marcas' },
    { path: '/products', title: 'Productos' },
    { path: '/deposits', title: 'Depósitos' },
    { path: '/transfers', title: 'Transferencias de Stock' },
    { path: '/tills', title: 'Cajas' },
    { path: '/purchases', title: 'Compras' },
    { path: '/sales', title: 'Ventas' },
    { path: '/refunds', title: 'Devoluciones' },
    { path: '/persons/clients', title: 'Clientes' },
    { path: '/persons/providers', title: 'Proveedores' },
    { path: '/persons/employees', title: 'Empleados' },
    { path: '/roles', title: 'Roles' },
    { path: '/users', title: 'Usuarios' },
    { path: '/reports', title: 'Reportes' },
];

test.describe('Navegacion', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    for (const { path, title } of MODULES) {
        test(`${path} carga y muestra "${title}"`, async ({ page }) => {
            const response = await page.goto(path);

            expect(response.status()).toBe(200);
            await expect(page.getByRole('heading', { name: title, exact: true })).toBeVisible();
        });
    }

    test('la navegacion del sidebar cambia de pagina sin recargar', async ({ page }) => {
        await page.goto('/dashboard');

        // La Sidebar agrupa los links en <details> colapsados: hay que abrir
        // el desplegable "Productos" antes de poder pulsar su enlace.
        const sidebar = page.locator('aside[aria-label="Sidebar"]');
        const group = sidebar.locator('details').filter({ hasText: 'Productos' });
        await group.locator('summary').click();
        await group.locator('a', { hasText: 'Productos' }).click();

        await expect(page).toHaveURL(/\/products/);
        await expect(page.getByRole('heading', { name: 'Productos', exact: true })).toBeVisible();
    });
});
