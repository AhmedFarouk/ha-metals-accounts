<?php
declare(strict_types=1);
// CLI-only fallback; uses the SAME safe, charset-aware installer as the HTTP entry point.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
require dirname(__DIR__).'/app/bootstrap.php';

use App\Core\DeploymentInstaller;

if (!is_file(dirname(__DIR__).'/.env')) {
    fwrite(STDERR, "Missing .env: configure database settings before installation.\n");
    exit(1);
}
try {
    DeploymentInstaller::ensureReady();
    fwrite(STDOUT, "Installation/migration completed.\n");
} catch (Throwable $error) {
    $diagnostic = \App\Core\DeploymentDiagnostics::classify($error, DeploymentInstaller::phase());
    fwrite(STDERR, "Installation failed: {$diagnostic['code']} phase=".DeploymentInstaller::phase()."\n");
    exit(1);
}
