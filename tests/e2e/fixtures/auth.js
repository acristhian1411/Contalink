// Credenciales del usuario de pruebas E2E, sembrado en la base contalink_e2e
// (database/seeders/UserSeeder.php).
export const E2E_USER = {
    email: 'e2e@contalink.test',
    password: 'password123',
};

/**
 * Inicia sesion en la app mediante el formulario de login.
 * El login es un POST ajax a /login que devuelve { success: true } y luego
 * redirige a /dashboard.
 */
export async function login(page, user = E2E_USER) {
    await page.goto('/login');
    await page.fill('#email', user.email);
    await page.fill('#password', user.password);
    await page.click('button[type="submit"]');
    await page.waitForURL('**/dashboard');
}

/**
 * Devuelve las props de Inertia de la pagina actual.
 *
 * Ojo: el tag <script data-page> solo se escribe en la carga inicial del
 * documento. Tras una navegacion SPA de Inertia conserva los datos de la
 * primera pagina, asi que hay que forzar una recarga para leer las props
 * actuales del servidor.
 */
export async function inertiaProps(page) {
    await page.reload();
    const raw = await page.locator('script[data-page]').first().textContent();
    return JSON.parse(raw).props;
}
