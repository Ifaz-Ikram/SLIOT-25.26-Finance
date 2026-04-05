# SLIoT Challenge 25/26 Finance - Deployment Guide

This guide covers production deployment using the container image referenced by `compose.yml`.

## Deployment Model

Current compose setup (`compose.yml`):

- Image: `ghcr.io/ifaz-ikram/sliot-finance:latest`
- Service port: `8080:80`
- Env file: `.env.production`
- Persistent mounts:
- `./storage:/app/storage`
- `./database/database.sqlite:/app/database/database.sqlite`

## Prerequisites

- Podman + `podman-compose` or Docker + `docker compose`
- Git
- A public domain if using Google OAuth in production

Examples below use `podman-compose`.  
If you use Docker, replace `podman-compose` with `docker compose`.

## 1. Clone Project

```bash
git clone https://github.com/Ifaz-Ikram/sliot-25.26-Finance.git
cd sliot-25.26-Finance
```

## 2. Configure Environment File

By default, compose uses `.env.production`.

```bash
cp .env.production .env.production.bak
nano .env.production
```

If you prefer `.env.local`, update `compose.yml`:

```yaml
env_file:
  - .env.local
```

## 3. Set Required Environment Values

At minimum, set these in your env file:

```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...

APP_URL=https://your-domain/finance
SESSION_PATH=/finance

DB_CONNECTION=sqlite
DB_DATABASE=/app/database/database.sqlite

GOOGLE_CLIENT_ID=your-google-client-id
GOOGLE_CLIENT_SECRET=your-google-client-secret
```

Generate an `APP_KEY`:

```bash
podman run --rm php:8.2-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Important notes:

- The prebuilt image assets are built for `/finance/build/` by default.
- Recommended hosting style is under `/finance` path.
- Keep `APP_URL` and `SESSION_PATH` consistent with your public path.
- Google callback routes are derived from `APP_URL`:
- Login callback: `${APP_URL}/auth/google/callback`
- Settings OAuth callback: `${APP_URL}/settings/google/callback`

## 4. Prepare Persistent Data Paths

```bash
mkdir -p storage database
touch database/database.sqlite
```

Optional permission fix (Linux host):

```bash
sudo chown -R 33:33 storage database
sudo chmod -R 775 storage database
```

## 5. Start the Application

```bash
podman-compose pull
podman-compose up -d
podman-compose exec app php artisan migrate --force
```

Check running state:

```bash
podman-compose ps
podman-compose logs -f app
```

## 6. Reverse Proxy (Path-Based `/finance`)

Use a reverse proxy that forwards `/finance` traffic to the app container.

Minimal nginx example:

```nginx
location = /finance { return 301 /finance/; }

location /finance/ {
    proxy_pass http://127.0.0.1:8080/;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_set_header X-Forwarded-Prefix /finance;
}
```

If assets fail with MIME/type or 404 errors, verify your proxy correctly forwards `/finance/build/...` to the app.

## 7. Queue Worker for Auto Sheets Sync

Manual Sheets export works from the UI (`POST /export/sheets`), but debounced auto-sync uses queued jobs.

Run a worker if you need auto-sync:

```bash
podman-compose exec app php artisan queue:work --tries=1
```

For production, run this as a managed background process (systemd, supervisor, or a dedicated worker container).

## 8. Update Procedure

```bash
podman-compose pull
podman-compose down
podman-compose up -d
podman-compose exec app php artisan migrate --force
```

## 9. Backup and Restore

Backup:

```bash
tar -czf backup-$(date +%Y%m%d-%H%M%S).tar.gz storage database
```

Restore:

```bash
tar -xzf backup-YYYYMMDD-HHMMSS.tar.gz
podman-compose restart
```

## 10. Troubleshooting

`No application encryption key has been specified`:

- Set `APP_KEY` in env file and restart container.

`SQLSTATE ... unable to open database file`:

- Ensure `database/database.sqlite` exists.
- Ensure container can write `database/` and `storage/`.

Assets loading from wrong path:

- If using prebuilt image, serve app under `/finance`.
- Ensure `APP_URL` and proxy path match `/finance`.

Google OAuth redirect mismatch:

- In Google Cloud Console, allow both:
- `https://your-domain/finance/auth/google/callback`
- `https://your-domain/finance/settings/google/callback`
- Ensure `APP_URL` exactly matches deployed public base URL.

## Security Checklist

- `APP_DEBUG=false`
- Strong unique `APP_KEY`
- HTTPS at reverse proxy
- Restricted env file permissions (`chmod 600 .env.production`)
- Regular backups for `storage/` and `database/`
