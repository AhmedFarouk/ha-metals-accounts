# Deployment

## Configuration
Use a dedicated DB account; grant SELECT, INSERT, UPDATE, CREATE, ALTER, INDEX and REFERENCES as required by setup/charset migration. Restrict access by host. Configure PHP's display_errors=Off and log_errors=On. Set `.env` readable only by the deployment user/PHP process. No real credentials are provided. Generate a unique strong password in a password manager and generate its bcrypt hash in a trusted local shell without embedding the password in a command line:

```sh
read -rs ADMIN_PASSWORD
printf '%s' "$ADMIN_PASSWORD" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_BCRYPT), PHP_EOL;'
unset ADMIN_PASSWORD
```

Enter the generated hash (not plaintext) into `INSTALL_ADMIN_PASSWORD_HASH`. Set `INSTALL_ADMIN_EMAIL` and your own DB credentials. Do not post the hash, logs or credentials publicly.

## Apache / cPanel
Prefer a document root pointing to `public/` with an appropriately configured rewrite rule, with other directories outside the public document root. The included root `.htaccess` also supports a shared-hosting subdirectory such as `/acc`: deploy only source files (never .git or .github), use `APP_BASE_PATH=/acc`, enable mod_rewrite, AllowOverride and HTTPS. Set the complete APP_URL. The root rules map /assets to public/assets and deny internal directories and hidden paths. Check the actual external URLs for .env, .git, database/schema.sql, storage and scripts (must not be served). If serving public/ directly, use an empty base path for a root mount and adapt server rules to the deployment.

## First run / upgrade
Run `php scripts/install.php`. Create the empty DB first. Existing installed databases retain their records, schema markers and users. Back up database, storage and .env beforehand. On upgrade preserve the live private config and uploads; do not re-import existing data. The public version deliberately disables automatic Excel import by default. Keep all data outside the repository.

## Optional private import
For the first installation only, set `AUTO_IMPORT_EXCEL=true` and optionally `IMPORT_SOURCE_PATH` to a local absolute path outside the document root; the existing private fallback filename is database/source_excel.json (ignored by Git). The importer expects normalized JSON, **not a raw XLSX**. Top-level keys: source_year, rate_snapshot (gold_21_egp_per_gram, silver_999_egp_per_gram, usd_egp), accounts and sheet_summary. Each account has sheet, name, phone, records and expected; each record has excel_row and values. Expected and sheet_summary contain gold21_grams, silver_grams and cash_egp. Values follow the original column order: description, weight, unit price, weight direction, metal, karat, weight notes, cash amount, cash direction, date, cash notes. Verify signed balances using `php scripts/verify.php` privately. This command may print financial totals; never attach output to public issues. Do not import into production without a backup and validation in staging. No source file is included. The source format and import algorithm retain the original business conventions.

## Price updates
Set the API URL, interval, metric and enable flag from Settings. HTTPS and public IPv4 DNS are required, with cURL and CA verification. Schedule `scripts/sync_prices.php` using PHP CLI every minute. Keep cron disabled if not needed. In case of API failure, check settings status and sanitized log messages; retained quotes may not be current.

## QA checklist
- Verify fresh installation, Arabic administrator name and login.
- Add a private test customer and synthetic metal/cash entries; check signed balances, date filters, CSV, archived and voided entries.
- Verify admin/accountant/viewer permissions, logout and password change.
- Check logo validation, theme, mobile navigation and print.
- Check external prices, disable switch, invalid responses, actual cron and concurrent requests.
- Verify denied access to private files and rotate initialization secrets after setup.
