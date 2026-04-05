# SLIoT Challenge 25/26 Finance Tracker

Finance operations platform for the SLIoT Challenge 25/26 committee.

Built with Laravel + Inertia + Vue to manage budgets, bills/expenses, reimbursements, withdrawals, internal transfers, sponsor inflows, contacts, and role-based user access.

## Tech Stack

- Laravel 12
- Inertia.js 2 + Vue 3
- SQLite (default) / PostgreSQL (optional)
- Vite 7
- Tailwind CSS 4 + DaisyUI + modular custom CSS
- Google OAuth (Socialite)
- Google Drive + Google Sheets APIs

## Main Capabilities

- Dashboard with totals, category breakdown, cash-flow trend, member balances, and budget health
- Budget line management (`/budget-lines`)
- Bills & Expenses with detail lines and budget mapping (`/expenses`)
- Expense Settlements / reimbursements with line allocations (`/payments`)
- Fund Withdrawals (`/cash-advances`)
- Internal Transfers (`/internal-reimbursements`)
- Sponsor Inflows (`/sponsor-inflows`)
- Contacts directory (`/contacts`) and summary view (`/contacts/summary`)
- User and role management (`/users`)
- Audit logging on core finance models
- Google Drive proof-file storage across finance records
- Google Sheets export (`/export/sheets`) and debounced auto-sync via queued jobs

## Authentication and Roles

- Google-only sign-in (`/auth/google`)
- Users are created/updated from Google profile data on login
- Access to app modules is role-gated by `config/permissions.php`

### Current Roles

- `finance_lead` (super admin)
- `lic`
- `chair`
- `co_chair`
- `finance_member`
- `committee_lead`
- `committee_member`
- `vendor` (typically no app actions)

`allowed_roles` and permission sets are configured in `config/permissions.php`.

## Local Setup

### Prerequisites

- PHP 8.2+
- Composer
- Node.js (LTS)
- SQLite (default) or PostgreSQL

### Quick Start

```bash
git clone <repo-url>
cd "SLIOT 25.26 Finance"

# If using default sqlite
touch database/database.sqlite

# One-command setup (installs deps, creates .env if missing,
# generates key, runs migrations, installs npm deps, builds assets)
composer setup

# Run app + queue worker + logs + vite in one terminal
composer dev
```

### Manual Setup

```bash
git clone <repo-url>
cd "SLIOT 25.26 Finance"

composer install
npm install

cp .env.example .env
php artisan key:generate

# Ensure sqlite file exists if using sqlite
touch database/database.sqlite

php artisan migrate

# Development assets
npm run dev

# In another terminal
php artisan serve
php artisan queue:listen --tries=1
```

## Environment Configuration

Base `.env.example` already targets SQLite.

Important keys:

```env
APP_NAME="SLIOT Finance"
APP_URL=http://localhost:8000
SESSION_PATH=/

DB_CONNECTION=sqlite
DB_DATABASE=/absolute/or/project-relative/path/to/database.sqlite

GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...

# Optional sheets auto-sync controls
SHEETS_AUTO_SYNC=true
SHEETS_SYNC_DEBOUNCE_SECONDS=10
SHEETS_ACTIVITY_LOG_LIMIT=5000

# Optional asset base path (defaults to /finance/build/)
VITE_BASE_PATH=/finance/build/
```

Notes:

- Login callback uses `APP_URL + /auth/google/callback`.
- Drive/Sheets settings callback uses `APP_URL + /settings/google/callback`.
- If serving behind a parent path (for example `/finance`), keep `APP_URL` and `SESSION_PATH` aligned (for example `APP_URL=https://example.com/finance` and `SESSION_PATH=/finance`).
- If you do not host under `/finance`, set `VITE_BASE_PATH=/build/` before building assets.

## Google Drive and Sheets Integration

Settings page (`/settings`) supports:

- Connecting/disconnecting Google account used for Drive + Sheets
- Setting Drive root folder ID
- Setting destination Spreadsheet ID
- Triggering manual export to Sheets

Exports include these tabs (if present in the spreadsheet):

- `Expense Details`
- `Payment Lines`
- `Budget Lines`
- `Contacts`
- `Contact Balances`
- `Sponsor Inflows`
- `Bills & Expenses`
- `Expense Settlements`
- `Fund Withdrawals`
- `Internal Transfers`
- `Users`
- `Activity Logs`

## Useful Commands

```bash
# Dev suite (serve + queue + logs + vite)
composer dev

# Build production assets
npm run build

# Run tests
composer test

# Fresh DB + default seed
php artisan migrate:fresh --seed

# Seed UI demo data
php artisan db:seed --class=TestDataSeeder

# Reset finance transactional data (keeps users/contacts/budget lines/settings)
php artisan finance:reset-data
```

## Project Structure (High-Level)

```text
app/
  Http/Controllers/
  Models/
  Services/
  Jobs/
  Observers/
resources/
  js/Pages/
  css/
config/
  permissions.php
  services.php
database/
  migrations/
  seeders/
```

## Deployment

Container deployment details are in `DEPLOYMENT.md`.

Current container image and compose template live in `compose.yml`.

## License

Proprietary - SLIoT Challenge 25/26 Committee
