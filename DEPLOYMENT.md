# Hostinger VPS deployment

This guide walks through deploying **invoicer** on a Hostinger VPS that already
runs Caddy (SSL), Nginx, and Docker for another project. The deployment is
self-contained — it does **not** touch your existing services or shared system
packages.

## Architecture

```
┌──────────┐    HTTPS    ┌──────────┐    HTTP    ┌─────────────────────────────┐
│  Caddy   │ ──────────► │  Nginx   │ ─────────► │ invoicer-app (Docker)       │
│ (auto SSL)│             │ (reverse │            │  ├─ PHP 8.4 + nginx + FPM   │
└──────────┘             │  proxy)  │            │  ├─ Node 22 + Chromium      │
                          └──────────┘            │  └─ queue worker (later)    │
                                                  └─────────────────────────────┘
                                                          │
                                                          ▼
                                              ┌──────────────────────┐
                                              │ invoicer-pg (Docker) │
                                              │   PostgreSQL 16      │
                                              └──────────────────────┘
```

The app stack runs in its own Docker network — `invoicer-net` — and binds **only
to `127.0.0.1`** on a chosen port (e.g. `8081`). Caddy/Nginx on the host forward
traffic to that port. Nothing else on the box is affected.

## Server prerequisites

Confirm the box already has:

- Docker Engine ≥ 24 + Docker Compose v2 (`docker compose version`)
- Caddy ≥ 2.7 with auto HTTPS
- Nginx ≥ 1.24 (only if you want it between Caddy and the app — see *Proxy
  options* below)
- Git, OpenSSL
- A user with `docker` group membership (e.g. `deploy`)

Nothing else needs to be installed on the host — PHP, Node, Chromium, and
Postgres all run inside containers.

## 1. Create the deploy directory

```bash
sudo mkdir -p /srv/invoicer
sudo chown deploy:deploy /srv/invoicer
cd /srv/invoicer

# Clone (or copy build artifacts via CI)
git clone git@github.com:<your-org>/invoicer.git app
cd app
```

The app code lives at `/srv/invoicer/app`. Data volumes (Postgres, storage,
logs) live at `/srv/invoicer/data` — created automatically by Compose.

## 2. Production `.env`

```bash
cp .env.example .env
nano .env
```

Set at minimum:

```dotenv
APP_NAME=Invoicer
APP_ENV=production
APP_DEBUG=false
APP_URL=https://invoicer.example.com
APP_KEY=                          # generated below

# Database — points at the Postgres container by name
DB_CONNECTION=pgsql
DB_HOST=invoicer-pg
DB_PORT=5432
DB_DATABASE=invoicer
DB_USERNAME=invoicer
DB_PASSWORD=<strong-password>

# Sessions & cache — keep simple
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# PDF — leave at false in prod; chromium is bundled in the app image
PDF_FAKE=false

# Mailer — log driver is fine until you wire SMTP/Postmark
MAIL_MAILER=log

# Trust the proxy chain so APP_URL / signed URLs use HTTPS
TRUSTED_PROXIES=*
```

Generate the app key inside the host (writes to your local file):

```bash
docker run --rm -v "$PWD:/app" -w /app php:8.4-cli php artisan key:generate --force
```

> `APP_KEY` is what signs the magic-link URLs. **Never rotate it** without
> invalidating outstanding portal links.

## 3. App Dockerfile

Create `deploy/Dockerfile` at the repo root:

```dockerfile
# syntax=docker/dockerfile:1.7
FROM php:8.4-fpm-bookworm AS base

# System deps: nginx, supervisor, Node 22, Chromium runtime libs
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx supervisor curl ca-certificates git unzip \
    libpq-dev libzip-dev libicu-dev libpng-dev libonig-dev libxml2-dev \
    # Chromium runtime — needed by Puppeteer's bundled binary
    libnss3 libnspr4 libatk1.0-0 libatk-bridge2.0-0 libcups2 libdrm2 \
    libxkbcommon0 libxcomposite1 libxdamage1 libxfixes3 libxrandr2 \
    libgbm1 libpango-1.0-0 libcairo2 libasound2 fonts-noto-cjk \
    fonts-noto-color-emoji \
  && rm -rf /var/lib/apt/lists/*

# Node 22 (matches dev)
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
  && apt-get install -y nodejs && rm -rf /var/lib/apt/lists/*

# PHP extensions
RUN docker-php-ext-install pdo_pgsql zip intl gd opcache pcntl

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP deps (cached layer)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Install JS deps + Puppeteer's Chromium
COPY package.json package-lock.json ./
ENV PUPPETEER_CACHE_DIR=/var/www/html/.cache/puppeteer
RUN npm ci --omit=dev \
 && npx puppeteer browsers install chrome

# App source
COPY . .

# Final composer + asset build
RUN composer dump-autoload --optimize --no-dev \
 && npm run build \
 && php artisan storage:link \
 && chown -R www-data:www-data /var/www/html

# nginx + supervisor configs
COPY deploy/nginx.conf       /etc/nginx/sites-enabled/default
COPY deploy/supervisord.conf /etc/supervisor/conf.d/app.conf

EXPOSE 8080
CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
```

Create `deploy/nginx.conf`:

```nginx
server {
    listen 8080 default_server;
    root /var/www/html/public;
    index index.php;

    add_header X-Frame-Options "SAMEORIGIN";
    client_max_body_size 16M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 120;  # PDF rendering can take a few seconds
    }

    location ~ /\.(?!well-known) { deny all; }
}
```

Create `deploy/supervisord.conf`:

```ini
[program:php-fpm]
command=/usr/local/sbin/php-fpm --nodaemonize
autostart=true
autorestart=true
stdout_logfile=/dev/stdout
stdout_logfile_maxbytes=0
stderr_logfile=/dev/stderr
stderr_logfile_maxbytes=0

[program:nginx]
command=/usr/sbin/nginx -g "daemon off;"
autostart=true
autorestart=true
stdout_logfile=/dev/stdout
stdout_logfile_maxbytes=0
stderr_logfile=/dev/stderr
stderr_logfile_maxbytes=0

# Optional: enable when you use queued mail / jobs
;[program:queue-worker]
;command=php /var/www/html/artisan queue:work --tries=3 --sleep=3
;autostart=true
;autorestart=true
;user=www-data
;numprocs=1
;stdout_logfile=/dev/stdout
;stderr_logfile=/dev/stderr
```

Create `deploy/Dockerfile.dockerignore` (so the build context stays small):

```
.git
node_modules
vendor
storage/logs
storage/framework/cache
storage/framework/sessions
storage/framework/views
public/build
.env
.env.*
tests
*.md
```

## 4. Compose file

Create `deploy/docker-compose.yml`:

```yaml
name: invoicer

services:
  app:
    container_name: invoicer-app
    build:
      context: ..
      dockerfile: deploy/Dockerfile
    restart: unless-stopped
    env_file: ../.env
    networks: [invoicer-net]
    ports:
      - "127.0.0.1:8081:8080"
    volumes:
      - ../storage:/var/www/html/storage
      - ../bootstrap/cache:/var/www/html/bootstrap/cache
    depends_on:
      - db

  db:
    image: postgres:16-alpine
    container_name: invoicer-pg
    restart: unless-stopped
    environment:
      POSTGRES_DB:       ${DB_DATABASE}
      POSTGRES_USER:     ${DB_USERNAME}
      POSTGRES_PASSWORD: ${DB_PASSWORD}
    networks: [invoicer-net]
    volumes:
      - /srv/invoicer/data/pg:/var/lib/postgresql/data
    # No host port exposure — db is only reachable from `app`.

networks:
  invoicer-net:
    driver: bridge
    name: invoicer-net
```

Bring it up:

```bash
cd /srv/invoicer/app/deploy
docker compose --env-file ../.env up -d --build
```

First boot — run migrations and link storage **inside the container**:

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan storage:link
docker compose exec app php artisan config:cache route:cache view:cache
```

## 5. Proxy options

Pick **one** of the two options below depending on how your existing setup is
structured.

### Option A — Caddy direct to app (recommended if Caddy is the only TLS edge)

Add a new site block to your Caddy config (commonly
`/etc/caddy/Caddyfile.d/invoicer.caddy`):

```caddyfile
invoicer.example.com {
    reverse_proxy 127.0.0.1:8081
    encode zstd gzip
    header {
        Strict-Transport-Security "max-age=63072000"
        X-Content-Type-Options "nosniff"
    }
}
```

Reload Caddy:

```bash
sudo caddy reload --config /etc/caddy/Caddyfile
```

### Option B — Caddy → Nginx → app (if your other project already has Nginx as the L7 hop)

Add a new server block in `/etc/nginx/sites-available/invoicer` and symlink it:

```nginx
server {
    listen 127.0.0.1:8090;
    server_name invoicer.example.com;

    client_max_body_size 16M;
    location / {
        proxy_pass http://127.0.0.1:8081;
        proxy_set_header Host              $host;
        proxy_set_header X-Real-IP         $remote_addr;
        proxy_set_header X-Forwarded-For   $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto https;
        proxy_read_timeout 120;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/invoicer /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

And in Caddy:

```caddyfile
invoicer.example.com {
    reverse_proxy 127.0.0.1:8090
}
```

## 6. DNS

Point `invoicer.example.com` (or your chosen subdomain) to the VPS public IP
with an **A record**. Caddy will provision the cert automatically on first
request.

## 7. Deploying a new version

```bash
cd /srv/invoicer/app
git pull
cd deploy
docker compose --env-file ../.env build app
docker compose --env-file ../.env up -d app

# Migrations + cache flush
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan config:cache route:cache view:cache
```

No need to touch `db` unless the Postgres image is bumped.

## 8. Backups

```bash
# Manual snapshot — runs as the `postgres` user inside the db container
docker compose exec -T db pg_dump -U $DB_USERNAME $DB_DATABASE \
  | gzip > /srv/invoicer/data/backups/$(date +%F-%H%M).sql.gz
```

Wire that into cron:

```cron
# /etc/cron.d/invoicer-backups
0 3 * * * deploy cd /srv/invoicer/app/deploy && docker compose exec -T db pg_dump -U invoicer invoicer | gzip > /srv/invoicer/data/backups/$(date +\%F).sql.gz
```

Keep at least 14 days; rotate older with `find ... -mtime +14 -delete`.

## 9. Logs

```bash
# App stdout/stderr (php-fpm + nginx)
docker compose logs -f app

# Laravel application log
docker compose exec app tail -f storage/logs/laravel.log

# Postgres
docker compose logs -f db
```

## 10. Common pitfalls

| Symptom | Cause | Fix |
|---|---|---|
| `Could not find Chrome (ver. X)` on PDF download | Puppeteer cache lives outside the container or version mismatch after image rebuild | Rebuild the `app` image — Chrome install happens in the Dockerfile. If it persists, set `BROWSERSHOT_CHROME_PATH=/var/www/html/.cache/puppeteer/chrome/.../Google Chrome for Testing` in `.env`. |
| 502 from Caddy | App container down or wrong port | `docker compose ps`, check `127.0.0.1:8081` is exposed |
| Sessions don't stick | `SESSION_DRIVER=database` but `sessions` table missing | `php artisan migrate --force` (Laravel ships the sessions migration) |
| Magic-link URLs fail with 403 after deploy | `APP_KEY` was regenerated | Use the original key. **Do not rotate without invalidating outstanding portal links** — `APP_KEY` signs them. |
| PDF generation OOMs | Chromium needs ~512 MB headroom | Bump VPS RAM or set Docker memory limit and add `--no-sandbox` to Browsershot (already implicit in our `BrowsershotFactory`). For very large projects, queue PDF generation. |
| Inertia 419 on form submit | CSRF token expired | Cookies cleared / wrong domain — make sure `APP_URL` matches the hostname Caddy serves on |

## 11. Optional — queue worker

Uncomment the `queue-worker` block in [`deploy/supervisord.conf`](#3-app-dockerfile)
once you add queued jobs (e.g. for mail or PDF pre-generation). Restart the
container so supervisor picks it up:

```bash
docker compose restart app
```

## 12. Optional — separate `chrome-headless-shell`

If PDF generation memory pressure is high, swap to the lighter
`chrome-headless-shell` binary:

1. In `deploy/Dockerfile`, replace `npx puppeteer browsers install chrome` with
   `npx puppeteer browsers install chrome-headless-shell`
2. In `.env` set `BROWSERSHOT_CHROME_PATH=/var/www/html/.cache/puppeteer/chrome-headless-shell/.../chrome-headless-shell`

## 13. Rollback

```bash
cd /srv/invoicer/app
git checkout <previous-sha>
cd deploy
docker compose --env-file ../.env build app
docker compose --env-file ../.env up -d app
docker compose exec app php artisan migrate:rollback --step=1   # if schema changed
```

If a deploy poisons something irrecoverable, restore from the latest Postgres
dump:

```bash
gunzip -c /srv/invoicer/data/backups/2026-05-12.sql.gz \
  | docker compose exec -T db psql -U invoicer -d invoicer
```

---

## Checklist for first deploy

- [ ] Repo cloned to `/srv/invoicer/app`
- [ ] `.env` written, `APP_KEY` set, `APP_DEBUG=false`
- [ ] `deploy/Dockerfile`, `deploy/nginx.conf`, `deploy/supervisord.conf`, `deploy/docker-compose.yml` in place
- [ ] `docker compose up -d --build` succeeds; `docker compose ps` shows both containers `running`
- [ ] `curl -I http://127.0.0.1:8081/up` returns `200 OK` (Laravel health route)
- [ ] DNS A record points at the VPS
- [ ] Caddy site added & reloaded; `curl -I https://invoicer.example.com/up` returns `200 OK` over TLS
- [ ] Migrations run; can register the first admin account
- [ ] Backup cron installed
