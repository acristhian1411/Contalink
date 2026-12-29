# Docker deployment on a VPS

This deployment runs Laravel with PHP-FPM, Nginx, and PostgreSQL using Docker Compose. Vite assets are compiled into the image. PostgreSQL and Laravel's storage directory use persistent Docker volumes. The Nginx service is not published on a host port; the reverse proxy must reach it over a shared Docker network.

PostgreSQL is not published to the host.

The [Makefile](Makefile) provides shortcuts for common operations. Its Docker Compose commands read `.env.production`; create that file before using the targets.

## Requirements

- A Linux VPS with Docker Engine and the Docker Compose plugin.
- A DNS name pointing to the VPS and an existing HTTPS reverse proxy.
- Git and OpenSSL on the VPS.

## Initial setup

1. Clone the repository and enter its directory.
2. Create the production environment file and edit it:

   ```sh
   cp .env.production.example .env.production
   ```

   Set `APP_URL` to the public HTTPS URL. Set `SANCTUM_STATEFUL_DOMAINS` to the hostname (without the scheme), and set `CORS_ALLOWED_ORIGINS` to the full HTTPS origin. Replace `DB_PASSWORD` with a unique, long random value; for example, generate one with `openssl rand -base64 36`. Do not commit `.env.production`.

3. Validate the Compose file and build the images:

   ```sh
   make config
   make build
   ```

4. Generate an application key without writing it into the image:

   ```sh
   make key
   ```

   Copy the displayed `base64:...` value into `APP_KEY` in `.env.production`.

5. Start the services and apply schema migrations:

   ```sh
   make up
   make migrate
   ```

6. Configure the HTTPS reverse proxy to route to `contalink-jipapdvyflrija7jqfcdhr02-web:80` over the shared Docker network. It must preserve the public `Host` header, overwrite client-supplied forwarding headers, and set `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Port`, and `X-Forwarded-Proto`. The deployment forwards those headers to Laravel and sets `TRUSTED_PROXIES=*`. Configure the proxy to redirect public HTTP traffic to HTTPS.

The `/up` route is available for health checks. The Nginx container health check uses it.

## Coolify with an external Traefik proxy

The dynamic Traefik configuration for this project is in [docker/traefik/contalink.yml](docker/traefik/contalink.yml). It routes `contalink.daemon-lab.duckdns.org` to the Nginx service over HTTP inside Docker; replace the hostname if you use a different domain. Load this file through Traefik's file provider. The proxy alias is stack-specific (`contalink-jipapdvyflrija7jqfcdhr02-web`) to avoid collisions with stale or unrelated containers; keep the alias in this file and the Coolify Compose file in sync.

Traefik and the `web` service must share a Docker network. In Coolify, set `PROXY_NETWORK_NAME` to the proxy network's name (commonly `coolify`) and `PROXY_NETWORK_EXTERNAL=true`. The Coolify Compose file assigns Nginx the stack-specific proxy network alias used by the dynamic Traefik configuration. Keep `APP_KEY` set to the same persistent Laravel key across redeploys, and keep `APP_URL`, `SANCTUM_STATEFUL_DOMAINS`, and `CORS_ALLOWED_ORIGINS` set to the public domain, with `FORCE_HTTPS=true` and `SESSION_SECURE_COOKIE=true`.

## Existing PostgreSQL volume or authentication errors

The database health check verifies a connection using the configured database name, user, and password. If the `db` service is unhealthy or the app reports `role does not exist` / `password authentication failed`, the existing `postgres_data` volume may have been initialized with different credentials. `POSTGRES_USER` and `POSTGRES_PASSWORD` initialize a new PostgreSQL data directory; changing them does not rename roles or reset passwords in an existing volume. Use the existing database administrator to create/update the configured app role and grant it ownership/permissions, or configure the app to use the existing role. Do not run `docker compose down --volumes` unless you intend to delete the database.

## First-user and seed data warning

The containers do not run seeders automatically. Migrations create the schema but do not create an initial user or the application's reference/catalog data. Do not run `php artisan db:seed` on production as-is: `DatabaseSeeder` invokes `UserSeeder`, which creates `juan@perez.com` with the known password `123456`. Prepare and verify a production-safe process for loading required reference data and creating the first administrator before opening the app to users.

## Operations

View service status and logs:

```sh
make ps
make logs
# Or: make app-logs, make nginx-logs, make db-logs
```

After updating the checked-out code, rebuild and recreate the containers, then apply any new migrations:

```sh
make deploy
```

Back up PostgreSQL before upgrades or other database changes:

```sh
make backup BACKUP_FILE=contalink-backup.sql
```

`make down` stops and removes the containers but preserves the named volumes. Do not use `docker compose down --volumes` unless you intend to delete the database and uploaded files.

Use `make artisan CMD='about'` to run another Artisan command, or `make shell` to open a shell in the app container. `make migrate-fresh` is destructive and requires the explicit `CONFIRM=YES` flag.

## Configuration notes

- Do not add a host port mapping for the `web` service when using the shared Traefik network; Traefik routes directly to the container.
- `DB_SSLMODE=prefer` is appropriate for the private Compose network where PostgreSQL is not configured for TLS. Do not publish the database port; use a separately secured PostgreSQL TLS setup if connecting to a remote database.
- The default session, cache, and queue stores use the database. This Compose setup does not start a queue worker; add one if background jobs are introduced.
- The reverse proxy must run on a shared Docker network to reach the `web` service; this Compose setup intentionally does not expose Nginx on a host port.
