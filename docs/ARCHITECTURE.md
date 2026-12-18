# Architecture

PHP native MVC with a single front controller at public/index.php and literal method/path routing. The root index.php is a shared-hosting bridge.

| Directory | Responsibility |
|---|---|
| app/Core | environment, PDO connection, sessions, roles, ledger derivation, installer, diagnostics, rendering |
| app/Controllers | route handlers, permission checks, validation and responses |
| app/Models | account persistence, financial report queries and organization profile |
| app/Services | HTTPS price validation, synchronization, transaction and advisory-lock orchestration |
| app/Views | server-rendered templates |
| public | front controller and static CSS/JS |
| database | seven-table schema, no seed records |
| scripts | CLI installation, optional private import verification and prices worker |
| storage | private runtime assets (not versioned) |
| tests | standalone PHP regression and validation tests |

## Domain and persistence
Users, customers, entries, settings, rate_history, audit_events, login_attempts. Entries reference customers and actor IDs; an entry may be voided without deletion. Signed weights are converted to 21-karat gold equivalent using weight × karat / 21; silver is retained as weight, cash as EGP. Owed-to is negative, owed-by positive. Stored signed movements are independent of market quotes. Reports exclude voided entries and distinguish period movement and opening/closing balances.

## Pricing
Client sends an authenticated same-origin CSRF POST to /prices/refresh; cron calls the same PriceSync service. PriceFeed validates the response and restricts server-side HTTPS transport. A DB advisory lock prevents racing rate updates. The service saves valid quotes and history while retaining unavailable values; the header labels state. External providers are not guaranteed available.
