# TapLoop Cards — Shared Hosting Deployment Guide

Designed for standard cPanel / DirectAdmin / Plesk PHP & MySQL shared hosting with **zero Node.js requirements**.

## 1. Server Requirements

- **PHP**: `8.4` (minimum supported by Laravel 13)
- **Required PHP Extensions**: `pdo_mysql`, `mbstring`, `openssl`, `gd` (compiled with WebP support), `fileinfo`, `intl`, `tokenizer`, `xml`, `ctype`, `json`, `zip`, `exif`
- **Database**: MySQL 8.0+ or MariaDB 10.6+ (`utf8mb4_unicode_ci`)
- **Composer**: 2.x (run locally or via SSH)
- **HTTPS**: Mandatory (for secure session cookies, clipboard API, Web Share API, and NFC tap trust)

## 2. Production Install (Excluding Dev Dependencies)

```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

Never upload `tests/`, `.env`, `database/*.sqlite`, `*.zip`, or `*.sql` backups to production.

## 3. Environment Configuration (`.env`)

Copy `.env.example` to `.env` and configure:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://cards.yourdomain.com

LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_cpanel_db
DB_USERNAME=your_cpanel_user
DB_PASSWORD=your_strong_password

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=file
FILESYSTEM_DISK=public
```

Generate the app key once:

```bash
php artisan key:generate --force
```

## 4. Database Migration & Catalog Seed

Seed **only** the catalog (templates, sample plans, settings) in production — **do not run `DemoSeeder`**:

```bash
php artisan migrate --force
php artisan db:seed --class=CoreCatalogSeeder --force
```

Create your real Super Admin user securely via Tinker or a one-time CLI command:

```bash
php artisan tinker
>>> \App\Models\User::create(['name'=>'Owner','email'=>'you@yourdomain.com','role'=>'SUPER_ADMIN','status'=>'ACTIVE','password'=>\Illuminate\Support\Facades\Hash::make('CHANGE_THIS_STRONG_PASSWORD')]);
```

## 5. Document Root & Public Storage

Point your domain/subdomain document root directly to Laravel's **`public/`** directory so `.env`, `app/`, `config/`, `storage/`, and `vendor/` are never web-accessible.

Create the public storage symlink for uploaded WebP media:

```bash
php artisan storage:link
```

If shared hosting disables `symlink()`, copy `public/` cleanly and map `storage/app/public` appropriately — never store executable PHP files inside public upload folders.

## 6. File Permissions

```bash
chmod -R 755 storage bootstrap/cache
```

## 7. Production Caching

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

After updating templates, routes, or `.env`, run:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 8. Compression & Browser Caching (`.htaccess`)

Ensure Apache `mod_deflate` (or Brotli) and `mod_expires` are enabled on shared hosting for `text/css`, `application/javascript`, `image/webp`, `image/svg+xml`, and `font/woff2`.

## 9. Scheduled Maintenance & Backups

- Set a weekly automated MySQL dump (`mysqldump`) stored **outside** the web root.
- Back up `storage/app/public/tenants/` separately on a regular schedule.
- Log rotation is preconfigured to `LOG_CHANNEL=daily` with `LOG_DAILY_DAYS=14`.

## 10. Scaling Path (Future, Not Required for MVP)

When traffic grows beyond single-server file cache/sessions, switch only `.env` values without restructuring code:
- `CACHE_STORE=redis`
- `SESSION_DRIVER=redis`
- `FILESYSTEM_DISK=s3` (Cloudflare R2 / AWS S3 / DigitalOcean Spaces)
- `QUEUE_CONNECTION=redis`
