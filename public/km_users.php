<?php
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }
$res = mysqli_query($conn, 'SELECT id_users, username, level, saldo, status FROM users ORDER BY id_users');
echo "id_users | username | level | saldo | status\n";
while ($r = mysqli_fetch_assoc($res)) {
    echo implode(' | ', array_map(static fn($v) => (string) $v, $r)) . "\n";
}
