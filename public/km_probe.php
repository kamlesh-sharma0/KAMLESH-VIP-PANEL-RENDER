<?php
/**
 * TEMP: probe an alternate Neon DB (the original, before the wipe) to see
 * whether it still holds the real users/passwords/keys/links.
 */
header('Content-Type: text/plain; charset=utf-8');

$url = 'postgresql://neondb_owner:npg_7ZJdHvekpIw3@ep-polished-meadow-birql2wl.c-5.ap-southeast-1.aws.neon.tech/neondb?sslmode=require';
$p = parse_url($url);
$dsn = 'host=' . $p['host'] . ' port=' . ($p['port'] ?? 5432)
     . ' dbname=' . ltrim($p['path'], '/')
     . ' user=' . $p['user'] . ' password=' . $p['pass'] . ' sslmode=require connect_timeout=10';

$conn = @pg_connect($dsn);
if (! $conn) {
    http_response_code(500);
    echo "connect failed: " . (function_exists('pg_last_error') ? pg_last_error() : 'no pgsql') . "\n";
    exit;
}
echo "CONNECTED to " . $p['host'] . "\n";

foreach (['users', 'telegram_links', 'telegram_link_codes', 'keys_code', 'history'] as $t) {
    $r = @pg_query($conn, "SELECT COUNT(*) AS n FROM $t");
    echo "$t: " . ($r ? pg_fetch_result($r, 0, 'n') : 'n/a (missing?)') . "\n";
}

echo "\nUsers (id | username | level | saldo | password_prefix | email):\n";
$r = @pg_query($conn, 'SELECT id_users, username, level, saldo, left(password, 12) AS pw, email FROM users ORDER BY id_users LIMIT 40');
if ($r) {
    while ($row = pg_fetch_assoc($r)) {
        echo '  ' . implode(' | ', $row) . "\n";
    }
}
