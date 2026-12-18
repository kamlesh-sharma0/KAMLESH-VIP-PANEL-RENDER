<?php
// TEMP: diagnose why Meri Keys fails.
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

echo "=== users (id | username | status | expiry) ===\n";
$r = mysqli_query($conn, 'SELECT id_users, username, status, expiration_date FROM users ORDER BY id_users');
while ($row = mysqli_fetch_assoc($r)) {
    $exp = $row['expiration_date'] ?? '';
    $flag = (empty($exp) || strtotime($exp) <= time()) ? ' <<< EXPIRED' : '';
    echo '  ' . implode(' | ', $row) . $flag . "\n";
}
echo "\n=== telegram_links ===\n";
$r = mysqli_query($conn, 'SELECT telegram_id, id_users, username FROM telegram_links ORDER BY id_users');
while ($row = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', $row) . "\n"; }
echo "\n=== keys per user ===\n";
$r = mysqli_query($conn, 'SELECT registrator, COUNT(*) AS n FROM keys_code GROUP BY registrator ORDER BY n DESC');
while ($row = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', $row) . "\n"; }
