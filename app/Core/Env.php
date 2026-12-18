<?php
declare(strict_types=1);
namespace App\Core;
final class Env {
  private static array $values = [];
  public static function load(string $file): void {
    if (!is_file($file)) { return; }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
      $line = trim($line);
      if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
      [$k,$v] = explode('=', $line, 2);
      $k=trim($k); $v=trim($v);
      if ((str_starts_with($v,'"') && str_ends_with($v,'"')) || (str_starts_with($v,"'") && str_ends_with($v,"'"))) $v=substr($v,1,-1);
      if ($k !== '') self::$values[$k]=$v;
    }
  }
  /** The deployment's explicit .env file is authoritative; cPanel environment variables
   * are fallback values only when a setting is absent from .env. */
  public static function get(string $key, string $default=''): string {
    if (array_key_exists($key, self::$values)) return self::$values[$key];
    if (array_key_exists($key, $_ENV)) return (string)$_ENV[$key];
    $system = getenv($key);
    return $system === false ? $default : (string)$system;
  }
}
