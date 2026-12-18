# Public distribution QA

Baseline: v1.5.0; publication preparation, not a new accounting engine.

## Verified on the prepared files
- Allow-listed application source, schema, tests, docs, static assets and empty storage; excluded original workbook, normalized customer JSON, old deployment reports, manifests and .env.
- Compared known customer name/phone/sheet strings from private input against the tracked text; no matches. No known hosting domain/account strings, production totals or recognizable token/private-key/bcrypt patterns found in tracked text.
- Replaced ledger example amounts with independently chosen synthetic amounts. No source data used by default on installation.
- Retained original tables, routing, installer markers and optional private import format; no live database changed.
- JavaScript syntax checked with Node; Git diff whitespace check performed.

## Not verified in this environment
PHP CLI/MySQL/cURL are not installed in the current preparation environment. The PHP test suite and live database, price transport, permissions, security headers, real browser, Apache and cron need execution in CI/staging. The CI workflow is supplied but cannot be marked passing before it actually runs. Pattern matching is not a guarantee that any codebase is free of all secrets. No penetration test was carried out.
