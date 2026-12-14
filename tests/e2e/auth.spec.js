import { test, expect } from '@playwright/test';
import { login, E2E_USER } from './fixtures/auth.js';

test.describe('Autenticacion', () => {
    test('el usuario puede iniciar sesion y llega al dashboard', async ({ page }) => {
        await login(page);

        await expect(page).toHaveURL(/\/dashboard/);
        await expect(page.getByRole('heading', { name: /Bienvenido/i })).toBeVisible();
        await expect(page.locator('aside[aria-label="Sidebar"]')).toBeVisible();
    });

    test('un usuario no autenticado es redirigido al login', async ({ page }) => {
        await page.goto('/dashboard');

        await expect(page).toHaveURL(/\/login/);
        await expect(page.locator('#email')).toBeVisible();
        await expect(page.locator('#password')).toBeVisible();
    });

    test('el login falla con credenciales invalidas', async ({ page }) => {
        await page.goto('/login');
        await page.fill('#email', E2E_USER.email);
        await page.fill('#password', 'clave-incorrecta');
        await page.click('button[type="submit"]');

        // El login es ajax: la respuesta 422 se muestra en una alerta, sin navegar.
        await expect(page.getByRole('alert')).toBeVisible();
        await expect(page).toHaveURL(/\/login/);
    });

    test('el login valida el formato del correo', async ({ page }) => {
        await page.goto('/login');
        await page.fill('#email', 'no-es-un-correo');
        await page.fill('#password', E2E_USER.password);
        await page.click('button[type="submit"]');

        await expect(page).toHaveURL(/\/login/);
    });

    test('el usuario puede cerrar sesion', async ({ page }) => {
        await login(page);

        // "Cerrar sesión" vive en la Sidebar, no en el menu del header.
        await page.getByText('Cerrar sesión').click();

        // El logout redirige a "/" y, sin sesion, el Layout muestra el login.
        await expect(page).toHaveURL(/\/$/);
        await expect(page.getByRole('heading', { name: 'Inicia sesión' })).toBeVisible();
        await expect(page.locator('#email')).toBeVisible();
    });
});
