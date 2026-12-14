import { test, expect } from '@playwright/test';
import { login, inertiaProps } from './fixtures/auth.js';

test.describe('Dashboard', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    test('muestra el saludo y las metricas al iniciar sesion', async ({ page }) => {
        await expect(page.getByRole('heading', { name: /Bienvenido E2E Test/i })).toBeVisible();
    });

    test('el servidor envia el usuario y sus permisos', async ({ page }) => {
        const props = await inertiaProps(page);

        expect(props.user).not.toBeNull();
        expect(props.user.id).toBeDefined();
        expect(props.user.roles).toContain('Root');
        // El usuario Root tiene todos los permisos, por eso puede ver la Sidebar.
        expect(props.user.permissions).toContain('products.index');
    });

    test('la sesion persiste entre recargas', async ({ page }) => {
        await page.reload();

        await expect(page).toHaveURL(/\/dashboard/);
        await expect(page.getByRole('heading', { name: /Bienvenido/i })).toBeVisible();
    });
});
