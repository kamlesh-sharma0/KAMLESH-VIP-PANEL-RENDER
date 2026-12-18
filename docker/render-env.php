<?php

/**
 * Generates CodeIgniter's .env at container start from DATABASE_URL.
 * Render injects DATABASE_URL and RENDER_EXTERNAL_URL.
 */

$url = getenv('DATABASE_URL') ?: '';
if ($url === '') {
    fwrite(STDERR, "DATABASE_URL is not set\n");
    exit(1);
}

$parts = parse_url($url);
if ($parts === false || empty($parts['host'])) {
    fwrite(STDERR, "DATABASE_URL is not a valid PostgreSQL URL\n");
    exit(1);
}

$host = $parts['host'];
$port = $parts['port'] ?? 5432;
$db   = ltrim($parts['path'] ?? '', '/') ?: 'postgres';
$user = $parts['user'] ?? '';
$pass = $parts['pass'] ?? '';

parse_str($parts['query'] ?? '', $query);
$sslmode = $query['sslmode'] ?? 'require';

$ciEnv = getenv('CI_ENVIRONMENT') ?: 'development';

$baseUrl = getenv('RENDER_EXTERNAL_URL') ?: ('http://localhost:' . (getenv('PORT') ?: '10000'));
$baseUrl = rtrim($baseUrl, '/') . '/';

$passEnv = str_replace("'", "\\'", $pass);
$passDsn = str_replace(['\\', "'"], ['\\\\', "\\'"], $pass);
$dsn = "host={$host} port={$port} dbname={$db} user={$user} password='{$passDsn}' sslmode={$sslmode} connect_timeout=10";

$lines = [
    'CI_ENVIRONMENT = ' . $ciEnv,
    'app.baseURL = "' . $baseUrl . '"',
    "app.indexPage = ''",
    'app.forceGlobalSecureRequests = false',
    'database.default.DBDriver = Postgre',
    'database.default.hostname = ' . $host,
    'database.default.port = ' . $port,
    'database.default.database = ' . $db,
    'database.default.username = ' . $user,
    "database.default.password = '{$passEnv}'",
    'database.default.charset = utf8',
    'database.default.sslmode = require',
    'database.default.DBDebug = true',
    'app.sessionDriver = CodeIgniter\\Session\\Handlers\\FileHandler',
    'app.sessionSavePath = /var/www/html/writable/session',
    'cookie.secure = false',
    'app.csrfProtection = false',
];

file_put_contents('/var/www/html/.env', implode("\n", $lines) . "\n");
