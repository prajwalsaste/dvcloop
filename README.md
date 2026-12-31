# TapLoop Cards

Lightweight, multi-tenant **Digital Visiting Card & NFC Smart Link SaaS** built on **PHP 8.4 + Laravel 13 + MySQL + Blade + Handcrafted CSS + Vanilla JS**.

No Node.js, no `npm`, no `node_modules`, no frontend build pipeline, and no heavy UI frameworks. Assets are served directly from `public/assets/`.

## Features

- **Three Exact-Fidelity Visiting Card Templates**
  - **Prestige** (`/c/aarav-mehta`): Warm cream editorial design with burnt copper accents, serif typography, organic portrait frame, service cards, and minimal footer.
  - **Elite** (`/c/aarav-mehta-elite`): Near-black luxury executive design with full-bleed hero portrait fade, gold borders, 4 compact action tiles, and editorial company block.
  - **Nova** (`/c/aarav-mehta-nova`): Soft blue-white modern layout with deep navy typography, royal blue portrait panel, dual feature tiles, and Work & Insights gallery.
- **Template Switching & Draft/Publish Workflow**: Content is stored independently of templates. Switching templates preserves all contacts, services, gallery images, and social links. Saving drafts on live cards does not alter the public page until published.
- **Permanent NFC / QR Smart Links** (`/t/{code}`): Dynamic temporary `302` redirects (`Cache-Control: no-store`) supporting Digital Card, Google Review, Instagram, WhatsApp, Facebook, LinkedIn, Website, and Custom URLs.
- **On-Demand QR Code Engine**: Crisp SVG and PNG QR codes powered by `chillerlan/php-qrcode` without storing duplicate image files on disk.
- **Multi-Tenant Isolation**: Every tenant-owned record carries `tenant_id`, enforced via Laravel policies and scoped queries.
- **Super Admin Dashboard** (`/admin`): Metrics computed from real database rows, 9-step client onboarding (supporting Google Review stand-only clients without a visiting card), NFC device inventory, smart links, templates, configurable plans/subscriptions, analytics, platform settings, and audit logs.
- **Client Dashboard** (`/client`): Overview, My Digital Cards, split-screen Live Card Editor, Template Gallery, Smart Links, NFC Devices (with smartphone programming instructions), QR Codes, Enquiries Inbox, Analytics, Subscription, and Account Settings.
- **Automatic WebP Optimization**: Uploaded images are validated (MIME, `getimagesize`, GD decode; SVGs rejected), re-encoded to strip metadata, resized, compressed to WebP, and tracked against per-tenant storage quotas.
- **Privacy-Safe Daily Analytics**: Atomic daily counters in `daily_analytics` with zero raw IP or visitor identity storage. Analytics failures never block card views or NFC redirects.
- **vCard Export**: Standards-compliant `.vcf` downloads with RFC escaping and CR/LF injection prevention.

## Local Development Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# Configure MySQL (or SQLite for quick local runs) in .env
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

### Development Demo Accounts (local/testing only — NEVER seed in production)

`DemoSeeder` automatically skips when `APP_ENV=production`.

| Role | Email | Password |
|------|-------|----------|
| Super Admin | `admin@taploop.local` | `TapLoopAdmin!2026` |
| Client (All 3 Templates) | `aarav@taploop.local` | `ClientDemo!2026` |
| Client (Google Review Stand Only) | `kavya@taploop.local` | `ClientDemo!2026` |
| Client (Instagram + Card) | `rohan@taploop.local` | `ClientDemo!2026` |

### Demo Public URLs

- Landing page: `/`
- Prestige Card: `/c/aarav-mehta`
- Elite Card: `/c/aarav-mehta-elite`
- Nova Card: `/c/aarav-mehta-nova`
- NFC Smart Link (Card): `/t/AX82K5Q`
- NFC Smart Link (Google Review): `/t/GR74M9P`
- NFC Smart Link (Instagram): `/t/IG39N2V`

## Running Tests

```bash
php artisan test
```

Tests run against an isolated in-memory SQLite database (`phpunit.xml`).

## Demo Assets & Fonts

- **Fonts**: Self-hosted Latin variable WOFF2 subsets (`Cormorant Garamond`, `Plus Jakarta Sans`, `Inter`) under SIL Open Font License 1.1 (~149 KB total).
- **Demo Photos**: Original replaceable demo editorial images stored as optimized WebP under `public/assets/images/demo/` (~152 KB total). Replace via the Card Editor or directly inside your tenant media folder.

## Shared Hosting Deployment

See [DEPLOYMENT.md](DEPLOYMENT.md) for the step-by-step PHP & MySQL shared hosting checklist.
