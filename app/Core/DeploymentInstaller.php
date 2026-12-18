<?php
declare(strict_types=1);
namespace App\Core;

use App\Importer\ExcelMigration;
use PDOException;
use RuntimeException;

/** Idempotent first-use initialization for the pre-existing cPanel database. */
final class DeploymentInstaller {
    private const MARKER='elbiady_acc_initialized_v1';
    private const LOCK='elbiady_acc_first_install_v1';
    private const CHARSET_MARKER='elbiady_acc_charset_utf8mb4_v1';
    private static string $phase='readiness_check';

    public static function phase(): string {return self::$phase;}

    private static function installed(): bool {
        self::$phase='readiness_check';
        try {
            return (string)DB::scalar('SELECT setting_value FROM settings WHERE setting_key=?',[self::MARKER])==='1';
        } catch (PDOException $e) {
            // MySQL and MariaDB report missing tables as SQLSTATE 42S02 / error 1146.
            if ((string)$e->getCode()==='42S02' || (int)($e->errorInfo[1]??0)===1146) return false;
            throw $e;
        }
    }

    private static function charsetReady(): bool {
        try {
            return (string)DB::scalar('SELECT setting_value FROM settings WHERE setting_key=?',[self::CHARSET_MARKER]) === '1';
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '42S02' || (int)($e->errorInfo[1] ?? 0) === 1146) return false;
            throw $e;
        }
    }

    public static function ensureReady(): void {
        $ready = self::installed();
        if ($ready && self::charsetReady()) return;
        self::$phase='lock';
        $acquired=(int)DB::scalar('SELECT GET_LOCK(?, 20)',[self::LOCK]);
        if ($acquired!==1) throw new RuntimeException('ELBIADY_INSTALL_LOCK_UNAVAILABLE');
        try {
            $ready = self::installed();
            if ($ready && self::charsetReady()) return;
            if (!$ready) {
                self::$phase='schema_file';
                $schemaFile=dirname(__DIR__,2).'/database/schema.sql';
                $schema=@file_get_contents($schemaFile);
                if ($schema===false) throw new RuntimeException('ELBIADY_SCHEMA_FILE_MISSING');
                $statements=preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [];
                foreach ($statements as $index=>$sql) {
                    $sql=trim($sql);
                    if ($sql==='') continue;
                    self::$phase='schema_statement_'.($index+1);
                    DB::pdo()->exec($sql);
                }
            }
            if (!self::charsetReady()) {
                self::$phase='charset_migration';
                $summary=DatabaseCharset::ensure(static function(string $phase): void {
                    self::$phase=$phase;
                });
                self::$phase='charset_marker';
                DB::exec('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) '
                    .'ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[self::CHARSET_MARKER,'1']);
                error_log('[ELBIADY ACC] utf8mb4 schema verification completed; tables='
                    .$summary['verified'].' converted='.$summary['converted']);
            }
            if ($ready) { self::$phase='ready'; return; }
            self::$phase='admin_user';
            if ((int)DB::scalar('SELECT COUNT(*) FROM users')===0) {
                $name=Env::get('INSTALL_ADMIN_NAME','System Administrator');
                $email=Env::get('INSTALL_ADMIN_EMAIL');
                $hash=Env::get('INSTALL_ADMIN_PASSWORD_HASH');
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) ||
                    !preg_match('/^\$2[aby]\$\d{2}\$/',$hash)) {
                    throw new RuntimeException('ELBIADY_BOOTSTRAP_ADMIN_CONFIG_INVALID');
                }
                DB::exec("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'admin')",[$name,$email,$hash]);
            }
            if (Env::get('AUTO_IMPORT_EXCEL','false')==='true') {
                self::$phase='excel_import';
                require_once dirname(__DIR__,2).'/scripts/import_library.php';
                ExcelMigration::import();
            }
            self::$phase='finish_marker';
            DB::exec('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[self::MARKER,'1']);
            self::$phase='ready';
            error_log('[ELBIADY ACC] Database initialization completed.');
        } finally {
            try {DB::scalar('SELECT RELEASE_LOCK(?)',[self::LOCK]);}
            catch (\Throwable $releaseError) {
                // Do not discard the actionable original exception on a lock-release failure.
                error_log('[ELBIADY ACC] Advisory lock release failed.');
            }
        }
    }
}
