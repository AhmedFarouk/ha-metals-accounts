# Security policy

Do not open public issues containing customer data, spreadsheets, credentials, session cookies, private URLs, production dumps or identifiable logs. Report suspected vulnerabilities privately via GitHub's private vulnerability reporting if enabled; otherwise contact the repository owner privately. Include version, affected component, a minimal synthetic reproduction and potential impact.

## Operational safeguards
- Use HTTPS, unique DB credentials and a strong administrator password.
- Exclude .env, all deployment credentials, uploads, exports, backup files and customer data from commits and web access.
- Restrict database and filesystem privileges; protect private storage and prevent directory browsing.
- Use role checks, prepared PDO queries, CSRF, secure session cookies under HTTPS and login throttling already provided by the app.
- Configure and monitor backups, PHP logs, quotes freshness and administrative access. Treat CSV and printouts as confidential.
- Rotate credentials that may have been shared in older deployment archives. Removing secrets from a working tree does not remove past Git objects; this public distribution should start from sanitized files only.

No claim of exhaustive security testing or financial regulatory compliance is made. Verify actual hosting, authorization, concurrency, PHP/MySQL and external network behavior before live use.
