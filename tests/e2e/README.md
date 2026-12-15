# Pruebas E2E (Playwright)

Suite de pruebas end-to-end del frontend (Laravel + Inertia + Svelte).

## Requisitos

- Node 20+ y PHP 8.3+
- PostgreSQL accesible con las credenciales de `.env.e2e`
- Chromium instalado para Playwright: `npx playwright install chromium`

## Puesta en marcha (una sola vez)

```bash
# 1. Base de datos dedicada para E2E (no toca contalink ni contalink_test)
createdb -h localhost -p 35432 -U laravel contalink_e2e

# 2. Configuracion del entorno
cp .env.e2e.example .env.e2e
php artisan key:generate --env=e2e

# 3. Migraciones y datos de prueba
php artisan migrate --env=e2e --force
php artisan db:seed --class=E2ESeeder --env=e2e --force
```

## Ejecutar

```bash
npm run test:e2e          # headless
npm run test:e2e:ui       # interfaz grafica de Playwright
npm run test:e2e:report   # abrir el reporte del ultimo run
```

Playwright se encarga solo del servidor: `playwright.config.js` hace el build
de los assets (`npm run build`) y levanta `php artisan serve` en el puerto
**8001** con el entorno `e2e`.

> El puerto 8001 es a proposito: el 8000 lo usa el servidor de desarrollo
> (`php artisan serve` con el `.env` normal) y las pruebas deben usar SIEMPRE
> la base `contalink_e2e`.

## Estructura

```
tests/e2e/
├── fixtures/auth.js     # login() reutilizable y lectura de props de Inertia
├── auth.spec.js        # login ok / login fallido / logout / redirect
├── dashboard.spec.js   # dashboard autenticado y persistencia de sesion
├── deposits.spec.js    # PDF del stock y ajuste de stock en linea
└── navigation.spec.js  # smoke de cada modulo del sidebar
```

## Usuario de pruebas

Lo crea `database/seeders/UserSeeder.php`:

| Campo      | Valor                |
|------------|----------------------|
| Email      | `e2e@contalink.test` |
| Password   | `password123`        |
| Rol        | `Root` (todos los permisos) |

## Notas sobre la app

- El login es un POST ajax a `/login` que responde `{ success: true }`; con
  credenciales invalidas responde 422 y el frontend muestra un `role="alert"`.
- Autenticado, `/` redirige a `/dashboard`.
- Al cerrar sesion se vuelve a `/`, donde el Layout muestra el formulario de
  login incrustado.
- El tag `<script data-page>` solo refleja la carga inicial del documento:
  tras una navegacion SPA de Inertia hay que recargar para leer las props
  actuales del servidor (ver `inertiaProps`).
- Los tests de ajuste de stock usan filas distintas del mismo deposito para
  no pisarse entre si al correr en paralelo.

## Limitaciones

- Solo se cubre Chromium. Para anadir navegadores, editar `projects` en
  `playwright.config.js`.
- Los tests de navegacion comprueban que cada modulo carga y muestra su
  titulo; no validan la logica de negocio de cada CRUD.
