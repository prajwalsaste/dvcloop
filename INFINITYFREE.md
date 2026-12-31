# Deploying TapLoop Cards on InfinityFree Hosting

> **Important Compatibility Check First:**
> Laravel 13 requires **PHP 8.3+ / 8.4** with `pdo_mysql`, `gd` (WebP), `mbstring`, `openssl`, `intl`, `fileinfo`, `xml`, `ctype`, `tokenizer`, and `zip`.
> Before uploading, confirm in your InfinityFree **VistaPanel → Select PHP Version** that your account supports **PHP 8.3/8.4**. If InfinityFree only offers an older PHP version on your account tier, Laravel 13 will not boot on that plan — use a host offering PHP 8.4 (e.g., Hostinger, Namecheap, or a low-cost VPS).

## 1. Build Production `vendor/` Locally (No SSH Needed on InfinityFree)

Run this in a **separate clean deployment folder** (do not commit `vendor/` to Git):

```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

## 2. Database Setup (phpMyAdmin)

1. Create a MySQL database inside InfinityFree **MySQL Databases**.
2. Open **phpMyAdmin** and import the sanitized SQL file generated separately from Git (`taploop_infinityfree_schema_and_catalog.sql`).
   - It creates all required tables (`utf8mb4_unicode_ci`, InnoDB) and seeds **only** the 3 templates (`prestige`, `elite`, `nova`), 3 default plans, and platform settings.
   - It contains **zero demo accounts, zero passwords, and zero private client records**.
3. Create your real Super Admin user securely (generate a bcrypt hash with `php -r "echo password_hash('YOUR_STRONG_PASSWORD', PASSWORD_BCRYPT);"` locally and run one `INSERT` in phpMyAdmin).

## 3. Recommended File Placement

InfinityFree forces web traffic through `htdocs/`. Prefer putting private Laravel files **outside** `htdocs/` if allowed, or keep them strictly protected:

- **Option A (preferred if host allows):** Put `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `vendor/`, `.env` in the parent directory of `htdocs/`, and upload the contents of `public/` into `htdocs/`. Update paths in `htdocs/index.php` (`../vendor/autoload.php`, `../bootstrap/app.php`).
- **Option B (single `htdocs/` only):** Upload project into `htdocs/` and place a root `htdocs/.htaccess` that denies direct access to `.env`, `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `vendor/`, `artisan`, and internally rewrites all traffic to `public/`.

## 4. Production `.env` Settings

```env
APP_NAME="TapLoop Cards"
APP_ENV=production
APP_KEY=base64:GENERATE_WITH_php_artisan_key_generate_show
APP_DEBUG=false
APP_URL=https://yourdomain.infinityfreeapp.com

LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_XXXXXXX_taploop
DB_USERNAME=if0_XXXXXXX
DB_PASSWORD=YOUR_DB_PASSWORD

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=file
FILESYSTEM_DISK=public
```

## 5. Handling Uploaded Images Without `symlink()`

InfinityFree disables PHP `symlink()` / `exec()`. Ensure `htdocs/storage` is writable (`755`) and configure uploads or place `public/storage` as a real directory if symlink is unavailable (update `FILESYSTEM_DISK` root or copy `storage/app/public` cleanly when migrating existing images).

## 6. InfinityFree Limits to Keep in Mind

- Daily hits & inode (file count) limits apply; `vendor/` + Laravel source is lightweight (~25–30 MB without dev deps).
- InfinityFree may block external outbound requests (SMTP / cURL), so keep `MAIL_MAILER=log` or use direct WhatsApp/Email client-side enquiry links (already implemented!).
- Always enable **SSL (HTTPS)** via InfinityFree Free SSL so Clipboard API, Web Share API, and secure session cookies work properly on mobile phones.
