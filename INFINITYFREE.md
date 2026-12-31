# Deploying Socialoop / DVCLoop on InfinityFree Hosting

> **Official InfinityFree Laravel Guide:**
> https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578

## 1. Compatibility & Hosting Limits Checked

- **PHP Version:** Laravel 13 requires **PHP 8.3+** (PHP 8.4 recommended). Select PHP 8.3 or 8.4 in **InfinityFree Client Area → Account → Control Panel (VistaPanel) → Select PHP Version**.
- **Required Extensions:** `pdo_mysql`, `gd` (WebP support), `mbstring`, `openssl`, `intl`, `fileinfo`, `xml`, `ctype`, `tokenizer`.
- **File Size Limits:** InfinityFree enforces a **1 MB limit per `.php`/`.html`/`.js` file** and **10 MB max for other files**.
- **Inode Limit:** Free accounts cap total files + folders at **30,000 inodes**.
- **No SSH / Composer / Node / Redis / Cron:** Dependencies are built locally via `composer install --no-dev`; sessions and cache use `file`; queues use `sync`.

## 2. Directory Layout (`htdocs/`)

InfinityFree fixes the document root to `htdocs/`. Upload the prepared deployment folder contents directly into `htdocs/`:

```
htdocs/
├── .htaccess          (routes all requests into public/, blocks private folders & dotfiles)
├── .env               (production config, blocked from HTTP access)
├── app/               (blocked)
├── bootstrap/         (blocked)
├── config/            (blocked)
├── database/          (blocked)
├── resources/         (blocked)
├── routes/            (blocked)
├── storage/           (private storage/framework/logs blocked)
├── vendor/            (production --no-dev packages, blocked)
└── public/
    ├── .htaccess      (front controller, security headers, gzip, caching)
    ├── index.php
    ├── assets/
    └── storage/       (REAL directory — NO symlink needed! holds uploaded WebP images)
```

## 3. Zero-Symlink Image Uploads

`config/filesystems.php` sets the `public` disk root directly to `public_path('storage')`, so InfinityFree serves uploaded profile photos, logos, and service images directly via Apache without requiring `symlink()` or `php artisan storage:link`.

Script execution inside `public/storage/` is blocked by both `public/.htaccess` and `public/storage/.htaccess`.

## 4. Database Setup (phpMyAdmin)

1. Open **InfinityFree Control Panel → MySQL Databases** and confirm your database (`if0_43813397_dvcloop`) exists.
2. Open **phpMyAdmin** for that database.
3. Click **Import**, select the sanitized SQL file (`if0_43813397_dvcloop.sql`), and click **Go**.
   - It contains no `CREATE DATABASE`, `USE`, `DEFINER`, or privileged statements.
   - Transient/private tables (`sessions`, `cache`, `enquiries`, `audit_logs`) are excluded.

## 5. Production `.env` Settings

```env
APP_NAME=Socialoop
APP_ENV=production
APP_KEY=base64:YOUR_PRODUCTION_KEY
APP_DEBUG=false
APP_URL=https://socialoop.infinityfreeapp.com

LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=sql300.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_43813397_dvcloop
DB_USERNAME=if0_43813397
DB_PASSWORD=REPLACE_WITH_INFINITYFREE_DB_PASSWORD

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync
CACHE_STORE=file
MAIL_MAILER=log
```

## 6. Post-Upload Checklist

1. Enable **Free SSL** in InfinityFree for `socialoop.infinityfreeapp.com` so HTTPS, `SESSION_SECURE_COOKIE=true`, Web Share API, and Clipboard API work.
2. Confirm `/ .env`, `/vendor/autoload.php`, and `/storage/logs/laravel.log` return **403 Forbidden**.
3. Confirm `/`, `/c/aarav-mehta`, `/c/prajwal-saste`, and `/login` load cleanly over HTTPS.
4. Change default demo/admin passwords immediately after first login on the live domain.
