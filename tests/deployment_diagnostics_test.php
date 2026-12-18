<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\DeploymentDiagnostics;

function check(string $code, Throwable $err, string $phase): void {
    $actual=DeploymentDiagnostics::classify($err,$phase)['code'];
    if($code!==$actual){throw new RuntimeException("Expected {$code}, got {$actual}");}
}
function dbException(int $errCode, string $state): PDOException {
    $e = new PDOException('sanitized test failure', 0);
    $e->errorInfo=[$state,$errCode,'sanitized test failure'];
    return $e;
}
check('ACC-DB-DRIVER',new RuntimeException('ELBIADY_PDO_MYSQL_MISSING'),'readiness_check');
check('ACC-DB-CONFIG',new RuntimeException('ELBIADY_DB_CONFIG_MISSING'),'readiness_check');
check('ACC-DB-AUTH',dbException(1045,'28000'),'readiness_check');
check('ACC-DB-NAME',dbException(1049,'42000'),'readiness_check');
check('ACC-DB-GRANTS',dbException(1142,'42000'),'schema_statement_3');
check('ACC-DB-CONNECT',dbException(2002,'HY000'),'readiness_check');
check('ACC-SCHEMA',dbException(1064,'42000'),'schema_statement_3');
check('ACC-IMPORT',new RuntimeException('sensitive import message'),'excel_import');
check('ACC-DB-LOCK',new RuntimeException('ELBIADY_INSTALL_LOCK_UNAVAILABLE'),'lock');
check('ACC-ADMIN',new RuntimeException('invalid'),'admin_user');
check('ACC-DB-CHARSET',dbException(1366,'22007'),'admin_user');
check('ACC-DB-CHARSET',dbException(1366,'22007'),'excel_import');
check('ACC-DB-CHARSET',dbException(1366,'22007'),'charset_users');
check('ACC-DB-GRANTS',dbException(1142,'42000'),'charset_customers');
$env=tempnam(sys_get_temp_dir(),'acc-env-');
try {
    file_put_contents($env, "DB_USER=qa_database_user\nDB_PASS=\"test#only?\"\n");
    \App\Core\Env::load($env);
    putenv('DB_USER=incorrect-host-default');$_ENV['DB_USER']='incorrect-env-default';
    if(\App\Core\Env::get('DB_USER')!=='qa_database_user'||\App\Core\Env::get('DB_PASS')!=='test#only?')throw new RuntimeException('ENV parser priority or quoting failure');
} finally {unlink($env);}
echo "Deployment diagnostics, charset classification and synthetic .env priority: PASS\n";
