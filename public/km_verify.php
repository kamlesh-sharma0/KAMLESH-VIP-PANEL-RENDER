<?php
// TEMP: verify restored data (original passwords, chat IDs, keys, history).
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

foreach (['users', 'telegram_links', 'telegram_link_codes', 'keys_code', 'history'] as $t) {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS n FROM $t");
    echo "$t: " . ($r ? mysqli_fetch_assoc($r)['n'] : 'ERR') . "\n";
}
echo "\nUsers (id | username | level | saldo | password_prefix | email):\n";
$r = mysqli_query($conn, 'SELECT id_users, username, level, saldo, left(password,18) AS pw, email FROM users ORDER BY id_users LIMIT 40');
while ($row = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', $row) . "\n"; }
echo "\nTelegram links:\n";
$r = mysqli_query($conn, 'SELECT telegram_id, id_users, username, linked_at FROM telegram_links ORDER BY id_users LIMIT 20');
if ($r) { while ($row = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', $row) . "\n"; } }
