<?php

/**
 * Opens the panel's database connection.
 *
 * - On Render (Neon Postgres) DATABASE_URL is present, so the MySQLi shim
 *   backed by PostgreSQL is loaded.
 * - On MySQL hosts (phone MariaDB / InfinityFree) DATABASE_URL is absent and
 *   the native mysqli extension is used with the values from .env.
 *
 * Some legacy scripts (public/lib.php, public/dl.php, ...) include conn.php
 * without booting CodeIgniter, so the .env file is parsed here as a fallback.
 */

$GLOBALS['km_file_env'] = [];

$kmEnvFile = dirname(__DIR__, 2) . '/.env';
if (is_readable($kmEnvFile)) {
    foreach (file($kmEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $kmLine) {
        $kmLine = trim($kmLine);
        if ($kmLine === '' || $kmLine[0] === '#' || strpos($kmLine, '=') === false) {
            continue;
        }
        [$kmKey, $kmValue] = explode('=', $kmLine, 2);
        $kmKey   = trim($kmKey);
        $kmValue = trim($kmValue);
        if (strlen($kmValue) > 1) {
            $kmFirst = $kmValue[0];
            if (($kmFirst === "'" || $kmFirst === '"') && substr($kmValue, -1) === $kmFirst) {
                $kmValue = substr($kmValue, 1, -1);
            }
        }
        $GLOBALS['km_file_env'][$kmKey] = $kmValue;
    }
}

if (!function_exists('km_db_env')) {
    function km_db_env(string $name): string
    {
        $value = getenv($name);
        if ($value !== false && $value !== '') {
            return $value;
        }
        if (isset($_ENV[$name]) && $_ENV[$name] !== '') {
            return (string) $_ENV[$name];
        }
        if (isset($_SERVER[$name]) && $_SERVER[$name] !== '') {
            return (string) $_SERVER[$name];
        }
        if (isset($GLOBALS['km_file_env'][$name]) && $GLOBALS['km_file_env'][$name] !== '') {
            return (string) $GLOBALS['km_file_env'][$name];
        }
        return '';
    }
}

$kmDatabaseUrl = km_db_env('DATABASE_URL');

if ($kmDatabaseUrl !== '') {
    require_once __DIR__ . '/mysqli_shim.php';
    $conn = mysqli_connect();
} else {
    $kmHost = km_db_env('database.default.hostname') ?: 'localhost';
    $kmUser = km_db_env('database.default.username');
    $kmPass = km_db_env('database.default.password');
    $kmName = km_db_env('database.default.database');
    $kmPort = km_db_env('database.default.port');

    $conn = @mysqli_connect($kmHost, $kmUser, $kmPass, $kmName, $kmPort !== '' ? (int) $kmPort : null);
}

// Keep the handle reachable from every scope: conn.php is included from
// multiple methods in the same request, but its require_once skips the
// bootstrap the second time, which would otherwise leave $conn undefined.
$GLOBALS['km_conn'] = $conn;
