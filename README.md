# SRU Asset Tracking

ระบบติดตามและบริหารจัดการครุภัณฑ์คอมพิวเตอร์ห้องปฏิบัติการ — มหาวิทยาลัยราชภัฏสุราษฎร์ธานี (Surat Thani Rajabhat University)

Web application for tracking computer lab assets (case + monitor per desk), room layout dashboards, QR-based field workflows, room inspections, repair ticketing, and admin reporting. Built on Laravel with a Filament admin panel and a mobile-friendly QR portal for staff.

## Features

### Asset & location management

- Hierarchy: **Building → Room → Desk → Asset**
- Fixed constraint: **1 desk = 1 case + 1 monitor** (enforced in the database and UI)
- Desk `0` = instructor station; desks `1–N` = student stations
- Asset statuses: in service, damaged, repairing, spare, disposed
- Movement history and repair history tied to each asset
- **Approval queue** for asset moves and disposal requests (admin approves/rejects)

### Room map dashboard

- Public room map at `/` with traffic-light desk tiles (green / yellow / red / gray)
- Filter by building and room; see aggregate desk status at a glance
- Filament room dashboard per room with the same grid layout

### QR workflows

| QR type | URL | Access |
|---------|-----|--------|
| Desk | `/d/{qr_token}` | Public — anyone can scan to view desk status and report issues |
| Asset | `/a/{qr_token}` | Admin / Staff only (login required) |

Staff and admins can print QR labels from `/print/desks` and `/print/assets`, with per-item print options and customizable **QR print templates** in Filament admin.

### Room inspection (Staff / Admin)

Field workflow for periodic room checks:

1. Start a session from `/inspect/rooms/{room}/start`
2. Walk through desks — verify case/monitor presence and status via QR scan
3. Record facility checks (AC, projector, network, cleanliness, etc.)
4. Complete the session; mismatches and missing assets create **inspection follow-ups**
5. View history in Filament (`/admin/room-inspections`) and resolve follow-ups

### Reports & admin dashboard

- **Desk readiness report** — filter by building/room, export PDF (`/admin/reports/desk-readiness/pdf`)
- Filament dashboard widgets: campus health overview, asset status chart, repair ticket trends, rooms needing attention, open repair tickets
- **Approval queue** — pending movement and disposal requests

### Role-based access

| Role | Filament `/admin` | QR portal `/login` | Desk QR (public) |
|------|-------------------|--------------------|------------------|
| Admin (ผู้ดูแลระบบ) | Full CRUD | Yes | Enhanced view |
| Staff (ช่างเทคนิค) | No | Yes | Enhanced view |
| User (ผู้ใช้ทั่วไป) | No | No | Public view only |

### Authentication

- **Email/password** — QR portal login at `/login` (Admin + Staff)
- **Passkeys (WebAuthn)** — sign in without a password; manage passkeys at `/account/passkeys`
- **UApp OAuth** — institutional SSO via `@sru.ac.th` (optional; configure in `.env`)

### MIS import (optional)

Import asset records from the university PROMIS Oracle database (MIS) into the local asset catalog. Available from the Assets list in Filament admin (`นำเข้าจาก MIS`). Supports preview before import, stock-location filters, and pair/single split modes. Requires Oracle connectivity and the `oci8` PHP extension.

## Tech stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 8.3+, Laravel 13 |
| Admin panel | Filament 5 |
| Frontend | Livewire 4, Tailwind CSS 4, DaisyUI |
| QR / PDF | Simple QRCode, DomPDF |
| Passkeys | [spatie/laravel-passkeys](https://github.com/spatie/laravel-passkeys) |
| External DB | Oracle (PROMIS / MIS) via `yajra/laravel-oci8` |

## Requirements

- PHP 8.3+ with extensions: `pdo`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`
- Composer 2
- Node.js 20+ and npm
- SQLite (default for local dev) or MySQL/MariaDB for production
- Oracle Instant Client + `oci8` extension — **only** if using MIS import

## Quick start

### One-command setup

```bash
composer setup
```

This runs `composer install`, copies `.env` if missing, generates an app key, migrates the database, installs npm packages, and builds frontend assets.

Seed demo data separately:

```bash
php artisan migrate --seed
```

### Manual setup

```bash
# 1. Install dependencies
composer install
cp .env.example .env
php artisan key:generate

# 2. Create SQLite database (default)
touch database/database.sqlite

# 3. Migrate and seed demo data
php artisan migrate --seed

# 4. Frontend
npm install
npm run build
```

### Development server

```bash
composer dev
```

Starts Laravel, the queue worker, log tail (`pail`), and Vite concurrently.

Or run separately:

```bash
php artisan serve
npm run dev
```

### Default demo accounts

Password for all accounts: `password`

| Email | Role |
|-------|------|
| `admin@sru.local` | Admin |
| `staff@sru.local` | Staff |
| `user@sru.local` | User |

Demo data includes building `DIPANGKORN` with room `COM-1` (desks 0–42) and fully assigned assets.

## Application URLs

| URL | Description |
|-----|-------------|
| `/` | Public room map |
| `/admin` | Filament admin (Admin only) |
| `/login` | QR portal login (Admin + Staff) |
| `/account/passkeys` | Passkey management (authenticated) |
| `/d/{token}` | Desk QR scan page |
| `/a/{token}` | Asset QR scan page (auth required) |
| `/qr/desk/{token}.svg` | Desk QR image (SVG) |
| `/qr/asset/{token}.svg` | Asset QR image (SVG) |
| `/inspect/rooms/{room}/start` | Start room inspection (auth required) |
| `/inspect/sessions/{id}` | Inspection session overview |
| `/inspect/sessions/{id}/desks/{desk}` | Inspect a single desk |
| `/inspect/sessions/{id}/facilities` | Facility checks |
| `/print/desks`, `/print/assets` | Bulk QR label printing |
| `/print/desk/{desk}`, `/print/asset/{asset}` | Single-item QR print |
| `/admin/reports/desk-readiness/pdf` | Desk readiness PDF export |

## Environment variables

Copy `.env.example` to `.env` and adjust as needed.

### Core

| Variable | Description |
|----------|-------------|
| `APP_URL` | Must match the browser URL. Required for passkeys/WebAuthn (`https://` in production). |
| `DB_CONNECTION` | `sqlite` (default), `mysql`, etc. |

### UApp OAuth (optional)

| Variable | Description |
|----------|-------------|
| `UAPP_OAUTH_CLIENT_ID` | OAuth client ID |
| `UAPP_OAUTH_CLIENT_SECRET` | OAuth client secret |
| `UAPP_OAUTH_REDIRECT_URI` | Callback URL, e.g. `https://your-app.test/auth/uapp/callback` |
| `UAPP_OAUTH_AUTHORIZE_URL` | Authorization endpoint |
| `UAPP_OAUTH_TOKEN_URL` | Token endpoint |
| `UAPP_OAUTH_USERINFO_URL` | User info endpoint |
| `UAPP_EMAIL_DOMAIN` | Allowed email domain (default: `sru.ac.th`) |

### PROMIS Oracle / MIS import (optional)

| Variable | Description |
|----------|-------------|
| `PROMIS_HOST` | Oracle host |
| `PROMIS_PORT` | Port (default: `1521`) |
| `PROMIS_DATABASE` | Database name |
| `PROMIS_SERVICE_NAME` | Service name |
| `PROMIS_USERNAME` | Read-only username |
| `PROMIS_PASSWORD` | Password |

## Testing

```bash
composer test
# or
php artisan test
```

Test suites cover QR flows, passkey routes, Filament admin dashboard, room inspections, desk readiness reports, MIS import, QR print templates, asset movement, and repair ticket completion.

## Project structure

```
app/
├── Filament/
│   ├── Resources/          # Admin CRUD + approval queue, inspections, QR templates
│   ├── Pages/              # Dashboard, MIS import, desk readiness report
│   └── Widgets/            # Campus health, charts, open tickets
├── Livewire/
│   ├── Auth/               # Login, passkey settings
│   ├── Inspection/           # Room inspection session pages
│   └── Qr/                   # Desk/asset scan pages
├── Services/               # Business logic (move asset, repairs, inspections, MIS import)
└── Enums/                  # Roles, asset status, ticket/inspection status

resources/views/
├── pages/                  # Room map (Livewire page component)
├── livewire/               # Auth, QR, and inspection views
├── qr/                     # Print layouts for QR labels
└── reports/                # PDF report partials

docs/
└── database-er.md          # ER diagram, enums, migration order

FEATURES.md                   # Functional specification (Thai)
```

## Documentation

- [Functional specification (Thai)](FEATURES.md) — detailed RBAC, QR flows, and tracking rules
- [Database design](docs/database-er.md) — ER diagram, enums, seed data, and Filament resource overview

## License

MIT
