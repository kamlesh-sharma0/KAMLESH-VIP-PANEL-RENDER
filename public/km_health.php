<?php
/**
 * TEMP health-check endpoint. Shows exactly what the server sees.
 * Remove after diagnosing.
 */
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');

$conn = $GLOBALS['km_conn'] ?? null;
echo "DB: " . ($conn ? "connected" : "FAILED") . "\n";

if ($conn) {
    $r = mysqli_query($conn, 'SELECT COUNT(*) AS n FROM users');
    echo "users count: " . ($r ? mysqli_fetch_assoc($r)['n'] : 'ERR ' . mysqli_error($conn)) . "\n";
    $r = mysqli_query($conn, "SELECT id_users, username, level FROM users ORDER BY id_users");
    while ($row = mysqli_fetch_assoc($r)) {
        echo "  " . implode(' | ', $row) . "\n";
    }
}

if ($conn) {
    $exists = mysqli_query($conn, "SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_name='ci_sessions'");
    if ($exists) {
        echo "ci_sessions table: " . mysqli_fetch_assoc($exists)['n'] . "\n";
    }
}

echo "\nCookies sent by browser:\n";
foreach ($_COOKIE as $k => $v) {
    echo "  $k = " . substr((string) $v, 0, 30) . (strlen((string) $v) > 30 ? '...' : '') . "\n";
}
if (empty($_COOKIE)) {
    echo "  (none)\n";
}

echo "\nRequest URI: " . ($_SERVER['REQUEST_URI'] ?? '') . "\n";
echo "User agent: " . substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120) . "\n";
