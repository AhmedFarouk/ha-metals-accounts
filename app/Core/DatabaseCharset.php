<?php
declare(strict_types=1);
namespace App\Core;

use RuntimeException;

/** Repair the legacy tables safely without dropping tables, resetting users or touching entries.
 * MySQL 1366 when saving Arabic names is caused by a legacy column/table character set.
 * All identifiers used in ALTER are from the constant allowlist below (never from user input).
 */
final class DatabaseCharset {
    private const TABLES = [
        'users', 'customers', 'entries', 'settings',
        'rate_history', 'audit_events', 'login_attempts',
    ];
    private const TARGET = 'utf8mb4_unicode_ci';

    /** Pure decision helper, tested without requiring a live MySQL server. */
    public static function conversionRequired(string $tableCollation, int $nonconformingColumns): string {
        if ($nonconformingColumns > 0) return 'convert';
        if (strcasecmp($tableCollation, self::TARGET) !== 0) return 'default';
        return 'none';
    }

    /**
     * Idempotently change legacy latin1/utf8 text columns to utf8mb4, preserving all rows.
     * ALTER TABLE is atomic per table in InnoDB and requires ALTER privilege in cPanel.
     * Only runs with the application's MySQL advisory initialization lock acquired.
     */
    public static function ensure(callable $setPhase): array {
        $summary = ['converted' => 0, 'defaults_fixed' => 0, 'verified' => 0];
        foreach (self::TABLES as $table) {
            $setPhase('charset_'.$table);
            $metadata = DB::row(
                'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND TABLE_TYPE=\'BASE TABLE\'',
                [$table]
            );
            if ($metadata === null) throw new RuntimeException('ELBIADY_CHARSET_TABLE_NOT_FOUND');
            $nonconforming = (int)DB::scalar(
                'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? '
                .'AND CHARACTER_SET_NAME IS NOT NULL AND COLLATION_NAME<>?',
                [$table, self::TARGET]
            );
            $action = self::conversionRequired((string)($metadata['TABLE_COLLATION'] ?? ''), $nonconforming);
            // Some cPanel databases are created with latin1_swedish_ci. SET NAMES by itself
            // does NOT change already-created column encodings. This does.
            if ($action === 'convert') {
                DB::pdo()->exec('ALTER TABLE `'.$table.'` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $summary['converted']++;
            } elseif ($action === 'default') {
                DB::pdo()->exec('ALTER TABLE `'.$table.'` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $summary['defaults_fixed']++;
            }
            $remaining = (int)DB::scalar(
                'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? '
                .'AND CHARACTER_SET_NAME IS NOT NULL AND COLLATION_NAME<>?',
                [$table, self::TARGET]
            );
            if ($remaining !== 0) throw new RuntimeException('ELBIADY_CHARSET_VERIFICATION_FAILED');
            $summary['verified']++;
        }
        return $summary;
    }
}
