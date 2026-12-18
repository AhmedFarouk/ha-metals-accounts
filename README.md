# HA Metals Accounts

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8%2B-4479A1)](https://www.mysql.com/)
[![QA](https://github.com/AhmedFarouk/ha-metals-accounts/actions/workflows/qa.yml/badge.svg)](https://github.com/AhmedFarouk/ha-metals-accounts/actions/workflows/qa.yml)
[![Version](https://img.shields.io/badge/version-1.5.0-CA9B38)](CHANGELOG.md)

**A lightweight, self-hosted customer ledger for precious metals and cash.** Native PHP MVC, MySQL and vanilla JavaScript, designed for Egyptian jewelry businesses. Arabic-first RTL with partial English LTR support and light/dark themes.

[العربية](README.ar.md) · [Architecture](docs/ARCHITECTURE.md) · [Deployment](docs/DEPLOYMENT.md) · [Security](SECURITY.md) · [Changelog](CHANGELOG.md)

## Features

- Customer accounts, archive/restore, search and account statements.
- Metal and cash movements with gold conversion to 21-karat equivalent, silver weight and EGP cash balances.
- Dashboard, period and customer-level reports, sorting, filters, print and CSV.
- Configurable organization profile, logo and report identity.
- Manual rates and automatic gold 21, silver 999 and USD/EGP quotes via a configurable HTTPS API.
- Responsive price header with automatic refresh, rate history and a CLI cron worker.
- Role-based access (administrator, accountant, viewer), audit events, login throttling, CSRF checks and password hashing.
- Idempotent schema setup and utf8mb4 checks; optional import of your own private normalized JSON.

This is a customer balance ledger, **not** a general ledger, certified financial reporting system, tax platform or inventory management engine. Gold equivalent, silver weight and cash are separate balances; reference valuations do not rewrite historical entries.

## Stack

PHP 8.1+ (8.2+ recommended), PDO MySQL, cURL, mbstring, fileinfo, MySQL 8.0+ or a compatible MariaDB release, Apache 2.4 with rewrite (or another correctly configured web server). HTML5, CSS and vanilla JS. No framework or Composer dependencies.

## Quick start

1. Clone this repository. Configure a new empty MySQL database and its dedicated user.
2. Copy `.env.example` to `.env`; set the URL, base path, DB values and initial administrator email. Generate a strong unique administrator password and its bcrypt hash locally (see [Deployment](docs/DEPLOYMENT.md)).
3. Keep `AUTO_IMPORT_EXCEL=false` for a fresh installation. Never copy customer files into Git.
4. Run `php scripts/install.php` from the project root. Ensure the web server can write to `storage/branding`.
5. For local testing, set `APP_BASE_PATH=` and `APP_URL=http://127.0.0.1:8080`, then run:

   ```sh
   php -S 127.0.0.1:8080 -t public public/router.php
   ```

6. Open the login page, use the credentials you created, and change the password if required. Use HTTPS in production.

For cPanel subdirectory deployment (e.g. `/acc`), see [Deployment](docs/DEPLOYMENT.md). Set your own configuration; never publish live credentials.

## Price integration

The default source is the public HA Egypt Metals v5 export endpoint, with gold 21, silver 999, EGP and official USD/EGP. Under Settings → Price API, administrators can enable/disable updates, change the HTTPS URL, select average buy/sell or highest sell, set an interval (60–900 seconds) and refresh manually. Invalid or missing values retain the last valid value; report valuations are snapshots at page load. The source can be unavailable, delayed or incomplete. No quote is a guaranteed execution price.

Use cron for refreshes without an open browser:

```cron
* * * * * /path/to/php /path/to/project/scripts/sync_prices.php
```

## Tests

```sh
find app public scripts tests -name '*.php' -print0 | xargs -0 -n1 php -l
for test in tests/*_test.php; do php "$test" || exit 1; done
node --check public/assets/app.js
```

The tests use synthetic fixtures and mock transport/persistence for selected paths. They do not substitute for production database, network, concurrency or browser testing.

## Data and security

This public source release contains no real customer records, original spreadsheets, live database exports, production environment files or default admin password. Preserve those privately and back up before deployment. See [SECURITY.md](SECURITY.md) for disclosure and operational guidance.

## Project status and licensing

Source baseline: v1.5.0, prepared for public distribution. This repository is publicly readable; no open-source license has been granted pending the owner's explicit choice. Do not assume permission to redistribute or relicense.

## Related HA projects

- [HA Metals](https://github.com/AhmedFarouk/ha-metals) — market intelligence and price export API, including gold, silver and FX observations.
- [HA WhatsApp Price Publisher](https://github.com/AhmedFarouk/ha-whatsapp-price-publisher) — price-feed driven publishing for approved WhatsApp destinations.
- [HA HR](https://github.com/AhmedFarouk/hr) — early human resources management development prototype.
