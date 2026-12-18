<?php
// TEMP: inspect referral_code rows.
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

$r = mysqli_query($conn, 'SELECT id_reff, Referral, set_saldo, level, unlimited, used_count, used_by, created_by, acc_expiration FROM referral_code ORDER BY id_reff');
echo "id | Referral | saldo | level | unlimited | used_count | used_by | created_by | expiry\n";
while ($row = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', array_map(static fn($v)=>(string)$v, $row)) . "\n"; }

echo "\nUsers saldo summary:\n";
$r = mysqli_query($conn, 'SELECT COUNT(*) AS n, SUM(CASE WHEN saldo >= 2000000000 THEN 1 ELSE 0 END) AS unlimited_n FROM users');
print_r(mysqli_fetch_assoc($r));
