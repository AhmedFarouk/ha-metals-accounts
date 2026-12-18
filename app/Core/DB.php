<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class DB {
    private static ?PDO $pdo=null;

    public static function pdo(): PDO {
        if (self::$pdo instanceof PDO) return self::$pdo;
        if (!extension_loaded('pdo_mysql')) throw new RuntimeException('ELBIADY_PDO_MYSQL_MISSING');
        $host=trim(Env::get('DB_HOST','localhost'));
        $port=(int)Env::get('DB_PORT','3306');
        $name=trim(Env::get('DB_NAME',Env::get('DB_DATABASE')));
        $user=trim(Env::get('DB_USER',Env::get('DB_USERNAME')));
        $pass=Env::get('DB_PASS',Env::get('DB_PASSWORD'));
        if ($host==='' || $name==='' || $user==='' || $pass==='' || $port<1 || $port>65535) {
            throw new RuntimeException('ELBIADY_DB_CONFIG_MISSING');
        }
        $options=[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false,
            PDO::ATTR_TIMEOUT=>8
        ];
        // MySQL's "localhost" often uses a Unix socket; retry TCP only on socket-connect failures.
        $hosts=[$host];
        if ($host==='localhost') $hosts[]='127.0.0.1';
        foreach ($hosts as $attempt) {
            try {
                $dsn="mysql:host={$attempt};port={$port};dbname={$name};charset=utf8mb4";
                $pdo=new PDO($dsn,$user,$pass,$options);
                $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
                $pdo->exec("SET time_zone = '".date('P')."'");
                return self::$pdo=$pdo;
            } catch (PDOException $e) {
                $driverCode=(int)($e->errorInfo[1] ?? 0);
                if ($attempt!=='localhost' || !in_array($driverCode,[2002,2003],true)) throw $e;
            }
        }
        throw new RuntimeException('ELBIADY_DB_UNAVAILABLE');
    }

    public static function rows(string $sql,array $params=[]): array {
        $s=self::pdo()->prepare($sql);$s->execute($params);return $s->fetchAll();
    }
    public static function row(string $sql,array $params=[]): ?array {
        $s=self::pdo()->prepare($sql);$s->execute($params);$v=$s->fetch();return $v ?: null;
    }
    public static function scalar(string $sql,array $params=[]): mixed {
        $s=self::pdo()->prepare($sql);$s->execute($params);return $s->fetchColumn();
    }
    public static function exec(string $sql,array $params=[]): int {
        $s=self::pdo()->prepare($sql);$s->execute($params);return $s->rowCount();
    }
}
